<?php

namespace App\Services;

use App\Models\ChannelConfig;
use App\Models\Message;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class TelegramService
{
    public function getConfig(): array
    {
        $row = ChannelConfig::where('channel', 'telegram')->first();

        return $row?->config ?? [];
    }

    public function sendMessage(string $chatId, string $text, array $metadata = []): bool
    {
        $cfg = $this->getConfig();
        $token = (string) ($cfg['bot_token'] ?? '');
        if ($token === '') {
            return false;
        }

        $delivered = false;
        try {
            $response = Http::timeout(15)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
            ]);
            $delivered = $response->successful();
        } catch (\Throwable) {
            $delivered = false;
        }

        Message::create([
            'wa_message_id' => 'tg_out_' . Str::uuid()->toString(),
            'channel' => 'telegram',
            'direction' => 'out',
            'sender_number' => 'zefocrew',
            'recipient_number' => $chatId,
            'body' => $text,
            'metadata' => array_merge($metadata, ['delivered' => $delivered]),
            'processed_at' => now(),
        ]);

        return $delivered;
    }

    public function testConnection(string $token): array
    {
        $response = Http::timeout(10)->get("https://api.telegram.org/bot{$token}/getMe");
        if (! $response->successful() || ! $response->json('ok')) {
            return ['ok' => false, 'message' => 'Token Telegram tidak valid atau gagal terhubung.'];
        }

        $username = (string) $response->json('result.username', 'bot');

        return ['ok' => true, 'message' => "Terhubung ke bot @{$username}."];
    }

    public function setWebhook(string $token, string $webhookUrl, string $secretToken): array
    {
        $response = Http::timeout(10)->post("https://api.telegram.org/bot{$token}/setWebhook", [
            'url' => $webhookUrl,
            'secret_token' => $secretToken,
        ]);

        if (! $response->successful() || ! $response->json('ok')) {
            return ['ok' => false, 'message' => (string) $response->json('description', 'Gagal set webhook.')];
        }

        return ['ok' => true, 'message' => 'Webhook Telegram berhasil dipasang.'];
    }
}
