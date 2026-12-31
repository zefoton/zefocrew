<?php

namespace App\Services;

use App\Models\ChannelConfig;
use App\Models\Message;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GowaService
{
    private const DEFAULT_DEVICE_ID = 'zefocrew';

    public function getSettings(): array
    {
        $row = ChannelConfig::where('channel', 'whatsapp')->first();
        $cfg = $row?->config ?? [];

        return [
            'gowa_base_url' => (string) ($cfg['gowa_base_url'] ?? config('zefocrew.whatsapp.gowa_base_url')),
            'gowa_basic_auth' => (string) ($cfg['gowa_basic_auth'] ?? config('zefocrew.whatsapp.gowa_basic_auth')),
            'webhook_secret' => (string) ($cfg['webhook_secret'] ?? config('zefocrew.whatsapp.webhook_secret')),
            'owner_number' => (string) ($cfg['owner_number'] ?? config('zefocrew.whatsapp.owner_number')),
            'allowed_group_ids' => (string) ($cfg['allowed_group_ids'] ?? ''),
            'device_id' => (string) ($cfg['device_id'] ?? self::DEFAULT_DEVICE_ID),
        ];
    }

    public function sendToOwner(string $text, array $metadata = []): bool
    {
        $settings = $this->getSettings();
        $owner = $this->normalizeNumber($settings['owner_number']);
        if ($owner === '') {
            Log::warning('WHATSAPP_OWNER_NUMBER not set; skipping outbound WA message.');

            return false;
        }

        return $this->sendMessage($owner, $text, $metadata);
    }

    public function sendMessage(string $recipient, string $text, array $metadata = []): bool
    {
        $trimmedText = ltrim($text);
        if ($trimmedText !== '' && ! str_starts_with(mb_strtolower($trimmedText), 'zefocrew massage')) {
            $text = "zefocrew massage\n\n{$trimmedText}";
        }

        $settings = $this->getSettings();
        $isGroup = str_ends_with($recipient, '@g.us');
        $targetJid = $isGroup || str_contains($recipient, '@')
            ? $recipient
            : $this->normalizeNumber($recipient) . '@s.whatsapp.net';
        $storedRecipient = $isGroup ? $recipient : $this->normalizeNumber($recipient);

        $baseUrl = rtrim($settings['gowa_base_url'], '/');
        $deviceId = $settings['device_id'] ?: self::DEFAULT_DEVICE_ID;

        $waMessageId = 'out_' . Str::uuid()->toString();
        $delivered = false;

        try {
            $response = $this->client($settings)
                ->withHeaders(['X-Device-Id' => $deviceId])
                ->post("{$baseUrl}/send/message", [
                    'phone' => $targetJid,
                    'message' => $text,
                ]);

            $delivered = $response->successful();
        } catch (\Throwable $e) {
            Log::warning('WhatsApp gateway connection error: ' . $e->getMessage());
        }

        Message::create([
            'wa_message_id' => $waMessageId,
            'channel' => 'whatsapp',
            'direction' => 'out',
            'sender_number' => 'zefocrew',
            'recipient_number' => $storedRecipient,
            'body' => $text,
            'metadata' => array_merge($metadata, ['delivered' => $delivered, 'is_group' => $isGroup]),
            'processed_at' => now(),
        ]);

        return $delivered;
    }

    public function getDeviceStatus(): array
    {
        $settings = $this->getSettings();
        $baseUrl = rtrim($settings['gowa_base_url'], '/');
        $deviceId = $settings['device_id'] ?: self::DEFAULT_DEVICE_ID;

        try {
            $res = $this->client($settings)->get("{$baseUrl}/devices");
            if (! $res->successful()) {
                return ['ok' => false, 'state' => 'error', 'message' => 'HTTP ' . $res->status()];
            }

            $devices = $res->json('results.data') ?? [];
            foreach ($devices as $dev) {
                if (($dev['id'] ?? '') === $deviceId) {
                    return [
                        'ok' => true,
                        'state' => (string) ($dev['state'] ?? 'disconnected'),
                        'jid' => (string) ($dev['jid'] ?? ''),
                        'display_name' => (string) ($dev['display_name'] ?? ''),
                        'device_id' => $deviceId,
                    ];
                }
            }

            return ['ok' => true, 'state' => 'disconnected', 'jid' => '', 'display_name' => '', 'device_id' => $deviceId];
        } catch (\Throwable $e) {
            return ['ok' => false, 'state' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function loginQr(): array
    {
        $settings = $this->getSettings();
        $baseUrl = rtrim($settings['gowa_base_url'], '/');
        $deviceId = $settings['device_id'] ?: self::DEFAULT_DEVICE_ID;

        $status = $this->getDeviceStatus();
        if (($status['state'] ?? '') === 'logged_in') {
            return ['ok' => true, 'already_connected' => true, 'jid' => $status['jid'] ?? ''];
        }

        // Ensure device exists on gateway
        $listRes = $this->client($settings)->get("{$baseUrl}/devices");
        $exists = collect($listRes->json('results.data') ?? [])->contains(fn ($d) => ($d['id'] ?? '') === $deviceId);
        if (! $exists) {
            $this->client($settings)->post("{$baseUrl}/devices", ['device_id' => $deviceId]);
        }

        $loginRes = $this->client($settings)->get("{$baseUrl}/devices/{$deviceId}/login");
        if (! $loginRes->successful()) {
            return ['ok' => false, 'message' => (string) ($loginRes->json('message') ?? 'Gagal membuat QR code.')];
        }

        $qrLink = (string) $loginRes->json('results.qr_link', '');
        $qrDuration = (int) $loginRes->json('results.qr_duration', 30);

        if ($qrLink === '') {
            return ['ok' => false, 'message' => 'QR link kosong dari WhatsApp Gateway.'];
        }

        // Fetch internal QR PNG and convert to data URI so browser doesn't need direct access to gowa:3000
        $imgRes = $this->client($settings)->get($qrLink);
        if (! $imgRes->successful()) {
            return ['ok' => false, 'message' => 'Gagal mengunduh gambar QR code.'];
        }

        $base64 = base64_encode($imgRes->body());

        return [
            'ok' => true,
            'already_connected' => false,
            'qr_data_uri' => "data:image/png;base64,{$base64}",
            'qr_duration' => $qrDuration,
        ];
    }

    public function logoutDevice(): array
    {
        $settings = $this->getSettings();
        $baseUrl = rtrim($settings['gowa_base_url'], '/');
        $deviceId = $settings['device_id'] ?: self::DEFAULT_DEVICE_ID;

        $res = $this->client($settings)->post("{$baseUrl}/devices/{$deviceId}/logout");

        return $res->successful()
            ? ['ok' => true, 'message' => 'Perangkat WhatsApp berhasil diputuskan.']
            : ['ok' => false, 'message' => 'Gagal memutuskan perangkat: ' . ($res->json('message') ?? 'HTTP ' . $res->status())];
    }

    public function listGroups(): array
    {
        try {
            $settings = $this->getSettings();
            $baseUrl = rtrim($settings['gowa_base_url'], '/');
            $deviceId = $settings['device_id'] ?: self::DEFAULT_DEVICE_ID;

            $res = $this->client($settings)
                ->withHeaders(['X-Device-Id' => $deviceId])
                ->get("{$baseUrl}/user/my/groups");

            if (! $res->successful()) {
                return ['ok' => false, 'groups' => [], 'message' => 'HTTP ' . $res->status()];
            }

            $data = $res->json('results.data') ?? [];
            $groups = collect($data)->map(fn ($g) => [
                'jid' => (string) ($g['jid'] ?? ''),
                'name' => (string) ($g['name'] ?? ($g['jid'] ?? 'Grup')),
                'participant_count' => (int) ($g['participant_count'] ?? 0),
            ])->filter(fn ($g) => $g['jid'] !== '')->values()->all();

            return ['ok' => true, 'groups' => $groups];
        } catch (\Throwable $e) {
            return ['ok' => false, 'groups' => [], 'message' => $e->getMessage()];
        }
    }

    public function listChats(int $limit = 50, string $search = ''): array
    {
        try {
            $settings = $this->getSettings();
            $baseUrl = rtrim($settings['gowa_base_url'], '/');
            $deviceId = $settings['device_id'] ?: self::DEFAULT_DEVICE_ID;
            $limit = max(1, min(100, $limit));

            $query = ['limit' => $limit];
            if (trim($search) !== '') {
                $query['search'] = trim($search);
            }

            $res = $this->client($settings)
                ->withHeaders(['X-Device-Id' => $deviceId])
                ->get("{$baseUrl}/chats", $query);

            if (! $res->successful()) {
                return ['ok' => false, 'chats' => [], 'message' => 'HTTP ' . $res->status()];
            }

            $data = $res->json('results.data') ?? [];
            $chats = collect($data)->map(fn ($c) => [
                'jid' => (string) ($c['jid'] ?? ''),
                'name' => (string) ($c['name'] ?? ($c['jid'] ?? 'Unknown')),
                'is_group' => str_ends_with((string) ($c['jid'] ?? ''), '@g.us'),
                'last_message_time' => (string) ($c['last_message_time'] ?? ''),
            ])->filter(fn ($c) => $c['jid'] !== '')->values()->all();

            return ['ok' => true, 'chats' => $chats];
        } catch (\Throwable $e) {
            return ['ok' => false, 'chats' => [], 'message' => $e->getMessage()];
        }
    }

    public function getChatMessages(string $jid, int $limit = 50): array
    {
        try {
            $settings = $this->getSettings();
            $baseUrl = rtrim($settings['gowa_base_url'], '/');
            $deviceId = $settings['device_id'] ?: self::DEFAULT_DEVICE_ID;
            $limit = max(1, min(100, $limit));

            $res = $this->client($settings)
                ->withHeaders(['X-Device-Id' => $deviceId])
                ->get("{$baseUrl}/chat/" . rawurlencode($jid) . '/messages', ['limit' => $limit]);

            if (! $res->successful()) {
                return ['ok' => false, 'messages' => [], 'message' => 'HTTP ' . $res->status()];
            }

            $data = $res->json('results.data') ?? [];
            $messages = collect($data)->map(fn ($m) => [
                'id' => (string) ($m['id'] ?? ''),
                'chat_jid' => (string) ($m['chat_jid'] ?? $jid),
                'sender_jid' => (string) ($m['sender_jid'] ?? ''),
                'sender_name' => (string) ($m['sender_display_name'] ?? ($m['sender_jid'] ?? '')),
                'content' => (string) ($m['content'] ?? ''),
                'timestamp' => (string) ($m['timestamp'] ?? ''),
                'is_from_me' => (bool) ($m['is_from_me'] ?? false),
                'media_type' => (string) ($m['media_type'] ?? ''),
                'filename' => (string) ($m['filename'] ?? ''),
            ])->reverse()->values()->all();

            return ['ok' => true, 'messages' => $messages];
        } catch (\Throwable $e) {
            return ['ok' => false, 'messages' => [], 'message' => $e->getMessage()];
        }
    }

    public function listContacts(): array
    {
        try {
            $settings = $this->getSettings();
            $baseUrl = rtrim($settings['gowa_base_url'], '/');
            $deviceId = $settings['device_id'] ?: self::DEFAULT_DEVICE_ID;

            $res = $this->client($settings)
                ->withHeaders(['X-Device-Id' => $deviceId])
                ->get("{$baseUrl}/user/my/contacts");

            if (! $res->successful()) {
                return ['ok' => false, 'contacts' => [], 'message' => 'HTTP ' . $res->status()];
            }

            $data = $res->json('results.data') ?? [];
            $contacts = collect($data)->map(fn ($c) => [
                'jid' => (string) ($c['jid'] ?? ''),
                'name' => (string) ($c['name'] ?? ($c['jid'] ?? '')),
                'is_group' => false,
            ])->filter(fn ($c) => $c['jid'] !== '')->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();

            return ['ok' => true, 'contacts' => $contacts];
        } catch (\Throwable $e) {
            return ['ok' => false, 'contacts' => [], 'message' => $e->getMessage()];
        }
    }

    public function getAvatarImage(string $jid): ?array
    {
        return \Illuminate\Support\Facades\Cache::remember('wa_avatar:' . hash('sha256', $jid), 900, function () use ($jid) {
            try {
                $settings = $this->getSettings();
                $baseUrl = rtrim($settings['gowa_base_url'], '/');
                $deviceId = $settings['device_id'] ?: self::DEFAULT_DEVICE_ID;

                $res = $this->client($settings)
                    ->withHeaders(['X-Device-Id' => $deviceId])
                    ->get("{$baseUrl}/user/avatar", ['phone' => $jid, 'is_preview' => 'true']);

                $url = (string) $res->json('results.url', '');
                if (! $res->successful() || $url === '') {
                    return null;
                }

                $host = strtolower((string) parse_url($url, PHP_URL_HOST));
                if (! str_ends_with($host, '.whatsapp.net') && ! str_ends_with($host, '.fbcdn.net')) {
                    return null;
                }

                $imgRes = Http::timeout(5)->get($url);
                if (! $imgRes->successful() || $imgRes->body() === '') {
                    return null;
                }

                return [
                    'body' => base64_encode($imgRes->body()),
                    'mime' => $imgRes->header('Content-Type') ?: 'image/jpeg',
                ];
            } catch (\Throwable) {
                return null;
            }
        });
    }

    public function getUserInfo(string $jid): array
    {
        try {
            $settings = $this->getSettings();
            $baseUrl = rtrim($settings['gowa_base_url'], '/');
            $deviceId = $settings['device_id'] ?: self::DEFAULT_DEVICE_ID;

            $res = $this->client($settings)
                ->withHeaders(['X-Device-Id' => $deviceId])
                ->get("{$baseUrl}/user/info", ['phone' => $jid]);

            if (! $res->successful()) {
                return ['ok' => false];
            }

            $first = ($res->json('results.data') ?? [])[0] ?? [];

            return [
                'ok' => true,
                'name' => (string) ($first['name'] ?? ''),
                'verified_name' => (string) ($first['verified_name'] ?? ''),
                'status' => trim((string) ($first['status'] ?? '')),
            ];
        } catch (\Throwable) {
            return ['ok' => false];
        }
    }

    public function testConnection(): array
    {
        $status = $this->getDeviceStatus();
        if (! $status['ok']) {
            return ['ok' => false, 'message' => 'Gagal terhubung ke WhatsApp Gateway: ' . ($status['message'] ?? '')];
        }

        $stateLabel = ($status['state'] ?? '') === 'logged_in'
            ? 'Terhubung (' . ($status['jid'] ?: $status['device_id']) . ')'
            : 'Gateway aktif, perangkat belum scan QR';

        return ['ok' => true, 'message' => $stateLabel];
    }

    public function normalizeNumber(string $number): string
    {
        $digits = preg_replace('/\D+/', '', $number) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return $digits;
    }

    private function client(array $settings): PendingRequest
    {
        $request = Http::timeout(15)->acceptJson();
        $basicAuth = (string) ($settings['gowa_basic_auth'] ?? '');
        if ($basicAuth !== '' && str_contains($basicAuth, ':')) {
            [$user, $pass] = explode(':', $basicAuth, 2);
            $request = $request->withBasicAuth($user, $pass);
        }

        return $request;
    }
}
