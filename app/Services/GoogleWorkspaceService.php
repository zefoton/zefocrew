<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\GoogleConnection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleWorkspaceService
{
    public const AVAILABLE_SCOPES = [
        'https://www.googleapis.com/auth/calendar.readonly' => [
            'label' => 'Google Calendar (Baca Agenda)',
            'desc' => 'Menampilkan jadwal & meeting hari ini/besok di Briefing Pagi dan perintah /agenda.',
        ],
        'https://www.googleapis.com/auth/calendar.events' => [
            'label' => 'Google Calendar (Buat & Edit Event)',
            'desc' => 'Mengizinkan asisten membuat atau memperbarui jadwal meeting di kalender.',
        ],
        'https://www.googleapis.com/auth/gmail.readonly' => [
            'label' => 'Gmail (Baca & Ringkas Email)',
            'desc' => 'Mengambil ringkasan email masuk penting ke Briefing Pagi dan perintah /email.',
        ],
        'https://www.googleapis.com/auth/gmail.compose' => [
            'label' => 'Gmail (Buat Draf Balasan)',
            'desc' => 'Menyiapkan draf balasan email di Gmail tanpa mengirim langsung.',
        ],
        'https://www.googleapis.com/auth/drive.readonly' => [
            'label' => 'Google Drive (Baca File)',
            'desc' => 'Membaca daftar dan isi file dokumen dari Google Drive.',
        ],
    ];

    public function getOAuthConfig(): array
    {
        $cfg = AppSetting::getValue('google_oauth_config', []);

        return [
            'client_id' => (string) ($cfg['client_id'] ?? ''),
            'client_secret' => (string) ($cfg['client_secret'] ?? ''),
            'selected_scopes' => (array) ($cfg['selected_scopes'] ?? [
                'https://www.googleapis.com/auth/calendar.readonly',
                'https://www.googleapis.com/auth/gmail.readonly',
            ]),
        ];
    }

    public function saveOAuthConfig(string $clientId, ?string $clientSecret, array $selectedScopes): void
    {
        $existing = $this->getOAuthConfig();
        $validScopes = array_values(array_intersect($selectedScopes, array_keys(self::AVAILABLE_SCOPES)));

        AppSetting::setValue('google_oauth_config', [
            'client_id' => trim($clientId),
            'client_secret' => ($clientSecret !== null && trim($clientSecret) !== '') ? trim($clientSecret) : $existing['client_secret'],
            'selected_scopes' => $validScopes,
        ]);

        // Detect scope change vs granted_scopes on active connection -> require re-auth
        $conn = $this->getConnection();
        if ($conn) {
            $granted = $conn->granted_scopes ?? [];
            sort($validScopes);
            $sortedGranted = $granted;
            sort($sortedGranted);

            $conn->update([
                'selected_scopes' => $validScopes,
                'needs_reauth' => $validScopes !== $sortedGranted,
            ]);
        }
    }

    public function getConnection(): ?GoogleConnection
    {
        return GoogleConnection::latest('id')->first();
    }

    public function getSimpleConfig(): array
    {
        $cfg = AppSetting::getValue('google_simple_config', []);
        $ical = '';
        $pass = '';

        try {
            if (! empty($cfg['ical_url_enc'])) {
                $ical = Crypt::decryptString((string) $cfg['ical_url_enc']);
            }
        } catch (\Throwable) {
            $ical = '';
        }

        try {
            if (! empty($cfg['imap_password_enc'])) {
                $pass = Crypt::decryptString((string) $cfg['imap_password_enc']);
            }
        } catch (\Throwable) {
            $pass = '';
        }

        return [
            'ical_url' => $ical,
            'imap_host' => (string) ($cfg['imap_host'] ?? 'imap.gmail.com'),
            'imap_port' => (int) ($cfg['imap_port'] ?? 993),
            'imap_email' => (string) ($cfg['imap_email'] ?? ''),
            'imap_password' => $pass,
            'has_ical' => $ical !== '',
            'has_imap_password' => $pass !== '',
        ];
    }

    public function saveSimpleConfig(?string $icalUrl, string $imapHost, int $imapPort, ?string $imapEmail, ?string $imapPassword): void
    {
        $existing = $this->getSimpleConfig();

        $finalIcal = $icalUrl !== null ? trim($icalUrl) : $existing['ical_url'];
        $finalPass = ($imapPassword !== null && trim($imapPassword) !== '') ? trim($imapPassword) : $existing['imap_password'];

        if ($finalIcal !== '') {
            app(WebResearchService::class)->validatePublicUrl($finalIcal);
        }

        AppSetting::setValue('google_simple_config', [
            'ical_url_enc' => $finalIcal !== '' ? Crypt::encryptString($finalIcal) : '',
            'imap_host' => trim($imapHost) ?: 'imap.gmail.com',
            'imap_port' => max(1, min(65535, $imapPort)),
            'imap_email' => trim((string) $imapEmail),
            'imap_password_enc' => $finalPass !== '' ? Crypt::encryptString($finalPass) : '',
        ]);
    }

    public function isConfigured(): bool
    {
        $simple = $this->getSimpleConfig();
        if ($simple['ical_url'] !== '' || ($simple['imap_email'] !== '' && $simple['imap_password'] !== '')) {
            return true;
        }

        return $this->getConnection() !== null;
    }

    public function testSimpleConnection(): array
    {
        $simple = $this->getSimpleConfig();
        $calOk = null;
        $calCount = 0;
        $mailOk = null;
        $mailCount = 0;
        $errors = [];

        if ($simple['ical_url'] !== '') {
            try {
                $events = $this->fetchIcalEvents($simple['ical_url'], 7);
                $calOk = true;
                $calCount = count($events);
            } catch (\Throwable $e) {
                $calOk = false;
                $errors[] = 'Kalender iCal: ' . $e->getMessage();
            }
        }

        if ($simple['imap_email'] !== '' && $simple['imap_password'] !== '') {
            try {
                $emails = $this->fetchImapEmails($simple, 5);
                $mailOk = true;
                $mailCount = count($emails);
            } catch (\Throwable $e) {
                $mailOk = false;
                $errors[] = 'Email IMAP: ' . $e->getMessage();
            }
        }

        if ($calOk === null && $mailOk === null) {
            return ['ok' => false, 'message' => 'Belum ada Private iCal URL atau Email IMAP yang diisi.'];
        }

        if (! empty($errors)) {
            return ['ok' => false, 'message' => implode(' | ', $errors)];
        }

        $parts = [];
        if ($calOk) {
            $parts[] = "Google Calendar aktif ({$calCount} agenda 7 hari ke depan)";
        }
        if ($mailOk) {
            $parts[] = "Email IMAP aktif ({$mailCount} email terbaru terbaca)";
        }

        return ['ok' => true, 'message' => 'Koneksi berhasil: ' . implode(', ', $parts) . '.'];
    }

    public function buildAuthUrl(string $redirectUri, string $state, array $scopes): string
    {
        $cfg = $this->getOAuthConfig();
        if ($cfg['client_id'] === '' || $cfg['client_secret'] === '') {
            throw new RuntimeException('Google Client ID dan Client Secret belum diisi.');
        }

        $requested = array_values(array_unique(array_merge(
            ['openid', 'email'],
            array_intersect($scopes, array_keys(self::AVAILABLE_SCOPES))
        )));

        $params = http_build_query([
            'client_id' => $cfg['client_id'],
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => implode(' ', $requested),
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);

        return "https://accounts.google.com/o/oauth2/v2/auth?{$params}";
    }

    public function exchangeCode(string $code, string $redirectUri, ?int $userId = null): GoogleConnection
    {
        $cfg = $this->getOAuthConfig();
        $res = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('Gagal menukar OAuth code dengan token Google: ' . ($res->json('error_description') ?? $res->body()));
        }

        $data = $res->json();
        $accessToken = (string) ($data['access_token'] ?? '');
        $refreshToken = (string) ($data['refresh_token'] ?? '');
        $expiresIn = (int) ($data['expires_in'] ?? 3600);
        $rawScopes = explode(' ', (string) ($data['scope'] ?? ''));
        $grantedScopes = array_values(array_intersect($rawScopes, array_keys(self::AVAILABLE_SCOPES)));

        $email = null;
        if ($accessToken !== '') {
            $userRes = Http::timeout(10)->withToken($accessToken)->get('https://www.googleapis.com/oauth2/v2/userinfo');
            if ($userRes->successful()) {
                $email = (string) $userRes->json('email', '');
            }
        }

        $existing = $this->getConnection();
        if ($existing) {
            $existing->update([
                'user_id' => $userId ?? $existing->user_id,
                'email' => $email ?: $existing->email,
                'selected_scopes' => $cfg['selected_scopes'],
                'granted_scopes' => $grantedScopes ?: $cfg['selected_scopes'],
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken !== '' ? $refreshToken : $existing->refresh_token,
                'expires_at' => now()->addSeconds(max(60, $expiresIn - 60)),
                'needs_reauth' => false,
            ]);

            return $existing->fresh();
        }

        return GoogleConnection::create([
            'user_id' => $userId,
            'email' => $email,
            'selected_scopes' => $cfg['selected_scopes'],
            'granted_scopes' => $grantedScopes ?: $cfg['selected_scopes'],
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_at' => now()->addSeconds(max(60, $expiresIn - 60)),
            'needs_reauth' => false,
        ]);
    }

    public function getValidAccessToken(?GoogleConnection $conn = null): ?string
    {
        $conn = $conn ?? $this->getConnection();
        if (! $conn || ! $conn->access_token) {
            return null;
        }

        if ($conn->expires_at && $conn->expires_at->isFuture()) {
            return $conn->access_token;
        }

        if (! $conn->refresh_token) {
            return null;
        }

        $cfg = $this->getOAuthConfig();
        if ($cfg['client_id'] === '' || $cfg['client_secret'] === '') {
            return null;
        }

        $res = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'refresh_token' => $conn->refresh_token,
            'grant_type' => 'refresh_token',
        ]);

        if (! $res->successful()) {
            return null;
        }

        $newToken = (string) $res->json('access_token', '');
        $expiresIn = (int) $res->json('expires_in', 3600);
        if ($newToken === '') {
            return null;
        }

        $conn->update([
            'access_token' => $newToken,
            'expires_at' => now()->addSeconds(max(60, $expiresIn - 60)),
        ]);

        return $newToken;
    }

    public function getUpcomingEvents(int $days = 2): array
    {
        $simple = $this->getSimpleConfig();
        if ($simple['ical_url'] !== '') {
            try {
                return $this->fetchIcalEvents($simple['ical_url'], $days);
            } catch (\Throwable) {
                return [];
            }
        }

        $conn = $this->getConnection();
        if (! $conn) {
            return [];
        }
        $granted = $conn->granted_scopes ?? [];
        if (! in_array('https://www.googleapis.com/auth/calendar.readonly', $granted, true)
            && ! in_array('https://www.googleapis.com/auth/calendar.events', $granted, true)) {
            return [];
        }

        $token = $this->getValidAccessToken($conn);
        if (! $token) {
            return [];
        }

        try {
            $now = Carbon::now('Asia/Jakarta');
            $res = Http::timeout(10)->withToken($token)->get('https://www.googleapis.com/calendar/v3/calendars/primary/events', [
                'timeMin' => $now->copy()->startOfDay()->toRfc3339String(),
                'timeMax' => $now->copy()->addDays($days)->endOfDay()->toRfc3339String(),
                'singleEvents' => 'true',
                'orderBy' => 'startTime',
                'maxResults' => 15,
            ]);

            if (! $res->successful()) {
                return [];
            }

            return collect($res->json('items') ?? [])->map(fn ($ev) => [
                'summary' => (string) ($ev['summary'] ?? '(Tanpa Judul)'),
                'start' => (string) ($ev['start']['dateTime'] ?? $ev['start']['date'] ?? ''),
                'location' => (string) ($ev['location'] ?? ''),
            ])->all();
        } catch (\Throwable) {
            return [];
        }
    }

    public function getRecentEmailsDigest(int $max = 6): array
    {
        $simple = $this->getSimpleConfig();
        if ($simple['imap_email'] !== '' && $simple['imap_password'] !== '') {
            try {
                return $this->fetchImapEmails($simple, $max);
            } catch (\Throwable) {
                return [];
            }
        }

        $conn = $this->getConnection();
        if (! $conn) {
            return [];
        }
        $granted = $conn->granted_scopes ?? [];
        if (! in_array('https://www.googleapis.com/auth/gmail.readonly', $granted, true)) {
            return [];
        }

        $token = $this->getValidAccessToken($conn);
        if (! $token) {
            return [];
        }

        try {
            $listRes = Http::timeout(10)->withToken($token)->get('https://gmail.googleapis.com/gmail/v1/users/me/messages', [
                'q' => 'in:inbox newer_than:2d',
                'maxResults' => $max,
            ]);

            if (! $listRes->successful()) {
                return [];
            }

            $items = [];
            foreach ($listRes->json('messages') ?? [] as $msgRef) {
                $id = (string) ($msgRef['id'] ?? '');
                if ($id === '') {
                    continue;
                }
                $msgRes = Http::timeout(8)->withToken($token)->get("https://gmail.googleapis.com/gmail/v1/users/me/messages/{$id}", [
                    'format' => 'metadata',
                    'metadataHeaders' => ['From', 'Subject'],
                ]);
                if (! $msgRes->successful()) {
                    continue;
                }
                $headers = collect($msgRes->json('payload.headers') ?? [])->pluck('value', 'name');
                $items[] = [
                    'from' => (string) ($headers['From'] ?? 'Unknown'),
                    'subject' => (string) ($headers['Subject'] ?? '(Tanpa Subjek)'),
                    'snippet' => (string) ($msgRes->json('snippet') ?? ''),
                ];
            }

            return $items;
        } catch (\Throwable) {
            return [];
        }
    }

    private function fetchIcalEvents(string $url, int $days): array
    {
        $safeUrl = app(WebResearchService::class)->validatePublicUrl($url);
        $res = Http::timeout(10)->get($safeUrl);
        if (! $res->successful()) {
            throw new RuntimeException("HTTP {$res->status()}");
        }

        $raw = str_replace(["\r\n ", "\r\n\t", "\n ", "\n\t"], '', (string) $res->body());
        $lines = preg_split('/\r?\n/', $raw) ?: [];

        $now = Carbon::now('Asia/Jakarta')->startOfDay();
        $end = $now->copy()->addDays($days)->endOfDay();

        $events = [];
        $inEvent = false;
        $cur = [];

        foreach ($lines as $line) {
            if (trim($line) === 'BEGIN:VEVENT') {
                $inEvent = true;
                $cur = ['summary' => '', 'start' => '', 'location' => ''];
                continue;
            }
            if (trim($line) === 'END:VEVENT') {
                $inEvent = false;
                if ($cur['summary'] !== '' && $cur['start'] !== '') {
                    try {
                        $dt = Carbon::parse($cur['start'])->timezone('Asia/Jakarta');
                        if ($dt->between($now, $end)) {
                            $events[] = [
                                'summary' => $cur['summary'],
                                'start' => $dt->format('d M Y H:i') . ' WIB',
                                'location' => $cur['location'],
                                '_ts' => $dt->timestamp,
                            ];
                        }
                    } catch (\Throwable) {
                    }
                }
                continue;
            }
            if (! $inEvent) {
                continue;
            }

            if (preg_match('/^SUMMARY(?:;[^:]*)?:(.*)$/i', $line, $m)) {
                $cur['summary'] = stripcslashes(trim($m[1]));
            } elseif (preg_match('/^DTSTART(?:;[^:]*)?:(.*)$/i', $line, $m)) {
                $cur['start'] = trim($m[1]);
            } elseif (preg_match('/^LOCATION(?:;[^:]*)?:(.*)$/i', $line, $m)) {
                $cur['location'] = stripcslashes(trim($m[1]));
            }
        }

        usort($events, fn ($a, $b) => $a['_ts'] <=> $b['_ts']);

        return array_map(fn ($e) => ['summary' => $e['summary'], 'start' => $e['start'], 'location' => $e['location']], array_slice($events, 0, 15));
    }

    private function fetchImapEmails(array $cfg, int $max): array
    {
        $host = trim((string) $cfg['imap_host']);
        $port = (int) $cfg['imap_port'];
        $email = (string) $cfg['imap_email'];
        $pass = (string) $cfg['imap_password'];

        $sock = @stream_socket_client("ssl://{$host}:{$port}", $errno, $errstr, 8);
        if (! $sock) {
            throw new RuntimeException("Koneksi IMAP gagal: {$errstr} ({$errno})");
        }
        stream_set_timeout($sock, 8);

        try {
            fgets($sock, 4096); // server greeting
            $this->imapCmd($sock, 'A1', 'LOGIN "' . addcslashes($email, '"\\') . '" "' . addcslashes($pass, '"\\') . '"');
            $selectOut = $this->imapCmd($sock, 'A2', 'EXAMINE INBOX');

            $exists = 0;
            if (preg_match('/\*\s+(\d+)\s+EXISTS/i', $selectOut, $m)) {
                $exists = (int) $m[1];
            }
            if ($exists === 0) {
                $this->imapCmd($sock, 'A9', 'LOGOUT');

                return [];
            }

            $start = max(1, $exists - $max + 1);
            $fetchOut = $this->imapCmd($sock, 'A3', "FETCH {$start}:{$exists} (BODY.PEEK[HEADER.FIELDS (FROM SUBJECT DATE)])");
            $this->imapCmd($sock, 'A9', 'LOGOUT');

            $items = [];
            $blocks = preg_split('/\*\s+\d+\s+FETCH/i', $fetchOut) ?: [];
            foreach (array_reverse($blocks) as $blk) {
                $from = '';
                $subject = '';
                $date = '';
                if (preg_match('/^From:\s*(.+)$/mi', $blk, $fm)) {
                    $from = trim(mb_decode_mimeheader($fm[1]));
                }
                if (preg_match('/^Subject:\s*(.+)$/mi', $blk, $sm)) {
                    $subject = trim(mb_decode_mimeheader($sm[1]));
                }
                if (preg_match('/^Date:\s*(.+)$/mi', $blk, $dm)) {
                    $date = trim($dm[1]);
                }
                if ($from !== '' || $subject !== '') {
                    $items[] = [
                        'from' => $from ?: 'Unknown',
                        'subject' => $subject ?: '(Tanpa Subjek)',
                        'snippet' => $date,
                    ];
                }
            }

            return array_slice($items, 0, $max);
        } finally {
            @fclose($sock);
        }
    }

    private function imapCmd($sock, string $tag, string $cmd): string
    {
        fwrite($sock, "{$tag} {$cmd}\r\n");
        $buf = '';
        while (! feof($sock)) {
            $line = fgets($sock, 8192);
            if ($line === false) {
                break;
            }
            $buf .= $line;
            if (str_starts_with($line, "{$tag} ")) {
                if (preg_match("/^{$tag}\s+(NO|BAD)/i", $line)) {
                    throw new RuntimeException(trim($line));
                }
                break;
            }
        }

        return $buf;
    }
}
