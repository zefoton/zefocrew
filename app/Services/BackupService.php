<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use RuntimeException;

class BackupService
{
    private const FILENAME_REGEX = '/^[a-zA-Z0-9_.-]+\.zfbackup$/';
    private const SETTING_KEY = 'backup_settings';

    public function getBackupDirectory(): string
    {
        $dir = storage_path('app/backups');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0750, true);
        }

        return $dir;
    }

    public function getMaxBackups(): int
    {
        $settings = AppSetting::getValue(self::SETTING_KEY, []);
        $max = (int) ($settings['max_backups'] ?? 7);

        return max(1, min(100, $max));
    }

    public function setMaxBackups(int $max): void
    {
        $max = max(1, min(100, $max));
        $settings = AppSetting::getValue(self::SETTING_KEY, []);
        $settings['max_backups'] = $max;
        AppSetting::setValue(self::SETTING_KEY, $settings);
        $this->pruneOldBackups();
    }

    public function listBackups(): array
    {
        $dir = $this->getBackupDirectory();
        $files = File::files($dir);
        $items = [];

        foreach ($files as $file) {
            $name = $file->getFilename();
            if (! preg_match(self::FILENAME_REGEX, $name)) {
                continue;
            }
            $items[] = [
                'filename' => $name,
                'size_bytes' => $file->getSize(),
                'created_at' => date('Y-m-d H:i:s', $file->getMTime()),
                'timestamp' => $file->getMTime(),
            ];
        }

        usort($items, fn (array $a, array $b) => $b['timestamp'] <=> $a['timestamp']);

        return $items;
    }

    public function createBackup(): array
    {
        $sql = $this->dumpDatabase();
        $gz = gzencode($sql, 9);
        if ($gz === false) {
            throw new RuntimeException('Gagal mengompresi dump database.');
        }

        $envelope = $this->encryptAndSign($gz);
        $filename = 'zefocrew-backup-' . now()->format('Ymd-His') . '-' . substr(bin2hex(random_bytes(3)), 0, 6) . '.zfbackup';
        $path = $this->getBackupDirectory() . DIRECTORY_SEPARATOR . $filename;

        File::put($path, $envelope);
        @chmod($path, 0640);

        $this->pruneOldBackups();

        return [
            'filename' => $filename,
            'size_bytes' => File::size($path),
            'created_at' => now()->format('Y-m-d H:i:s'),
        ];
    }

    public function getBackupPath(string $filename): string
    {
        if (! preg_match(self::FILENAME_REGEX, $filename)) {
            throw new RuntimeException('Nama file backup tidak valid.');
        }

        $path = $this->getBackupDirectory() . DIRECTORY_SEPARATOR . $filename;
        if (! File::exists($path)) {
            throw new RuntimeException('File backup tidak ditemukan.');
        }

        return $path;
    }

    public function verifyAndDecrypt(string $filename): string
    {
        $path = $this->getBackupPath($filename);
        $raw = File::get($path);

        return $this->verifyAndDecryptRaw($raw);
    }

    public function verifyAndDecryptRaw(string $rawEnvelope): string
    {
        $data = json_decode($rawEnvelope, true);
        if (! is_array($data) || ($data['v'] ?? null) !== 1 || ($data['alg'] ?? null) !== 'aes-256-gcm') {
            throw new RuntimeException('Format file backup tidak valid.');
        }

        $ivB64 = (string) ($data['iv'] ?? '');
        $tagB64 = (string) ($data['tag'] ?? '');
        $ctB64 = (string) ($data['ct'] ?? '');
        $macHex = (string) ($data['mac'] ?? '');

        if ($ivB64 === '' || $tagB64 === '' || $ctB64 === '' || $macHex === '') {
            throw new RuntimeException('Metadata enkripsi/signature backup tidak lengkap.');
        }

        [$encKey, $macKey] = $this->deriveKeys();

        // Verify HMAC-SHA256 BEFORE attempting decryption
        $payloadToSign = "v1|{$ivB64}|{$tagB64}|{$ctB64}";
        $expectedMac = hash_hmac('sha256', $payloadToSign, $macKey);
        if (! hash_equals($expectedMac, $macHex)) {
            throw new RuntimeException('Signature HMAC-SHA256 backup tidak valid atau file telah dimodifikasi.');
        }

        $iv = base64_decode($ivB64, true);
        $tag = base64_decode($tagB64, true);
        $ct = base64_decode($ctB64, true);

        if ($iv === false || $tag === false || $ct === false) {
            throw new RuntimeException('Payload base64 backup korup.');
        }

        $gz = openssl_decrypt($ct, 'aes-256-gcm', $encKey, OPENSSL_RAW_DATA, $iv, $tag);
        if ($gz === false) {
            throw new RuntimeException('Dekripsi AES-256-GCM gagal.');
        }

        $sql = @gzdecode($gz);
        if ($sql === false) {
            throw new RuntimeException('Dekompresi data backup gagal.');
        }

        return $sql;
    }

    public function restoreBackup(string $filename): void
    {
        $sql = $this->verifyAndDecrypt($filename);
        $this->executeSqlRestore($sql);
    }

    public function storeUploadedBackup(UploadedFile $file): array
    {
        $raw = $file->get();
        if (! is_string($raw) || $raw === '') {
            throw new RuntimeException('File backup kosong.');
        }

        // Validate signature and encryption before persisting
        $this->verifyAndDecryptRaw($raw);

        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeBase = preg_replace('/[^a-zA-Z0-9_.-]/', '-', (string) $original) ?: 'uploaded-backup';
        $filename = $safeBase . '-' . now()->format('Ymd-His') . '.zfbackup';
        $path = $this->getBackupDirectory() . DIRECTORY_SEPARATOR . $filename;

        File::put($path, $raw);
        @chmod($path, 0640);
        $this->pruneOldBackups();

        return [
            'filename' => $filename,
            'size_bytes' => File::size($path),
        ];
    }

    public function deleteBackup(string $filename): void
    {
        $path = $this->getBackupPath($filename);
        File::delete($path);
    }

    public function pruneOldBackups(): int
    {
        $max = $this->getMaxBackups();
        $list = $this->listBackups();
        $deleted = 0;

        if (count($list) <= $max) {
            return 0;
        }

        $toDelete = array_slice($list, $max);
        foreach ($toDelete as $item) {
            $path = $this->getBackupDirectory() . DIRECTORY_SEPARATOR . $item['filename'];
            if (File::exists($path)) {
                File::delete($path);
                $deleted++;
            }
        }

        return $deleted;
    }

    private function encryptAndSign(string $plaintext): string
    {
        [$encKey, $macKey] = $this->deriveKeys();
        $iv = random_bytes(12);
        $tag = '';
        $ct = openssl_encrypt($plaintext, 'aes-256-gcm', $encKey, OPENSSL_RAW_DATA, $iv, $tag, '', 16);

        if ($ct === false || strlen($tag) !== 16) {
            throw new RuntimeException('Enkripsi AES-256-GCM gagal.');
        }

        $ivB64 = base64_encode($iv);
        $tagB64 = base64_encode($tag);
        $ctB64 = base64_encode($ct);
        $mac = hash_hmac('sha256', "v1|{$ivB64}|{$tagB64}|{$ctB64}", $macKey);

        return json_encode([
            'v' => 1,
            'alg' => 'aes-256-gcm',
            'iv' => $ivB64,
            'tag' => $tagB64,
            'ct' => $ctB64,
            'mac' => $mac,
        ], JSON_UNESCAPED_SLASHES);
    }

    private function deriveKeys(): array
    {
        $appKey = (string) config('app.key');
        if (str_starts_with($appKey, 'base64:')) {
            $decoded = base64_decode(substr($appKey, 7), true);
            $master = $decoded !== false ? $decoded : $appKey;
        } else {
            $master = $appKey;
        }

        if ($master === '') {
            throw new RuntimeException('APP_KEY tidak dikonfigurasi.');
        }

        $encKey = hash_hkdf('sha256', $master, 32, 'zefocrew-backup-enc');
        $macKey = hash_hkdf('sha256', $master, 32, 'zefocrew-backup-mac');

        return [$encKey, $macKey];
    }

    private function dumpDatabase(): string
    {
        $conn = config('database.default');
        $cfg = config("database.connections.{$conn}");

        if (($cfg['driver'] ?? '') !== 'pgsql') {
            throw new RuntimeException('Backup otomatis hanya mendukung PostgreSQL.');
        }

        $cmd = sprintf(
            'pg_dump -h %s -p %s -U %s -d %s --clean --if-exists --no-owner --no-privileges',
            escapeshellarg((string) ($cfg['host'] ?? 'postgres')),
            escapeshellarg((string) ($cfg['port'] ?? '5432')),
            escapeshellarg((string) ($cfg['username'] ?? 'zefocrew')),
            escapeshellarg((string) ($cfg['database'] ?? 'zefocrew'))
        );

        $env = array_merge($_ENV, ['PGPASSWORD' => (string) ($cfg['password'] ?? '')]);
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $proc = proc_open($cmd, $descriptors, $pipes, null, $env);
        if (! is_resource($proc)) {
            throw new RuntimeException('Gagal menjalankan pg_dump.');
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($proc);

        if ($exitCode !== 0 || ! is_string($stdout) || $stdout === '') {
            throw new RuntimeException('pg_dump gagal: ' . trim((string) $stderr));
        }

        return $stdout;
    }

    private function executeSqlRestore(string $sql): void
    {
        $conn = config('database.default');
        $cfg = config("database.connections.{$conn}");

        if (($cfg['driver'] ?? '') !== 'pgsql') {
            throw new RuntimeException('Restore hanya mendukung PostgreSQL.');
        }

        // Strip PostgreSQL 17+ pg_dump parameter unsupported on PostgreSQL 16 server
        $cleanSql = preg_replace('/^SET\s+transaction_timeout\s*=.*;\r?\n?/mi', '', $sql) ?? $sql;

        $tmpFile = tempnam(sys_get_temp_dir(), 'zf_restore_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk restore.');
        }

        try {
            File::put($tmpFile, $cleanSql);
            @chmod($tmpFile, 0600);

            $cmd = sprintf(
                'psql -h %s -p %s -U %s -d %s -v ON_ERROR_STOP=1 -f %s',
                escapeshellarg((string) ($cfg['host'] ?? 'postgres')),
                escapeshellarg((string) ($cfg['port'] ?? '5432')),
                escapeshellarg((string) ($cfg['username'] ?? 'zefocrew')),
                escapeshellarg((string) ($cfg['database'] ?? 'zefocrew')),
                escapeshellarg($tmpFile)
            );

            $env = array_merge($_ENV, ['PGPASSWORD' => (string) ($cfg['password'] ?? '')]);
            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $proc = proc_open($cmd, $descriptors, $pipes, null, $env);
            if (! is_resource($proc)) {
                throw new RuntimeException('Gagal menjalankan psql untuk restore.');
            }

            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exitCode = proc_close($proc);

            if ($exitCode !== 0) {
                throw new RuntimeException('Restore database gagal: ' . trim((string) $stderr . ' ' . (string) $stdout));
            }
        } finally {
            @unlink($tmpFile);
        }
    }
}
