<?php

namespace App\Console\Commands;

use App\Services\AuditLogService;
use App\Services\BackupService;
use Illuminate\Console\Command;

class RunBackupCommand extends Command
{
    protected $signature = 'zefocrew:backup';
    protected $description = 'Create an encrypted and signed PostgreSQL backup and enforce retention';

    public function handle(BackupService $backups): int
    {
        try {
            $result = $backups->createBackup();
            AuditLogService::record('backup_created_scheduled', ['filename' => $result['filename'], 'size_bytes' => $result['size_bytes']]);
            $this->info("Backup created: {$result['filename']} ({$result['size_bytes']} bytes)");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Backup failed: ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}
