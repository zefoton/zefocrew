<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\Task;
use Illuminate\Support\Facades\Process;
use InvalidArgumentException;

class ServerActionService
{
    public function __construct(
        private readonly ?ChannelNotificationService $notifications = null,
    ) {}

    public function createApproval(string $actionType, string $target, array $payload = [], ?Task $task = null): Approval
    {
        $allowedActions = config('zefocrew.server_actions.allowed_actions', []);
        if (! in_array($actionType, $allowedActions, true)) {
            throw new InvalidArgumentException("Aksi server '{$actionType}' tidak ada di daftar yang diizinkan.");
        }

        $safeTarget = $this->validateTarget($actionType, $target);
        $code = (string) random_int(1000, 9999);
        while (Approval::where('approval_code', $code)->exists()) {
            $code = (string) random_int(1000, 9999);
        }

        $ttlHours = (int) config('zefocrew.server_actions.approval_ttl_hours', 24);

        $approval = Approval::create([
            'approval_code' => $code,
            'task_id' => $task?->id,
            'action_type' => $actionType,
            'target' => $safeTarget,
            'payload' => $payload,
            'payload_hash' => Approval::computePayloadHash($actionType, $safeTarget, $payload),
            'status' => 'pending',
            'expires_at' => now()->addHours($ttlHours),
        ]);

        if ($this->notifications) {
            $this->notifications->notify(
                'approval_alert',
                "PERSETUJUAN BARU [{$approval->approval_code}]\nAksi: {$approval->action_type}\nTarget: {$approval->target}\nBalas OK {$approval->approval_code} atau BATAL {$approval->approval_code}",
                ['approval_code' => $approval->approval_code]
            );
        }

        return $approval;
    }

    public function executeApproved(Approval $approval): string
    {
        if ($approval->status !== 'approved') {
            throw new InvalidArgumentException('Approval belum berstatus approved.');
        }

        if ($approval->isExpired()) {
            $approval->update(['status' => 'expired']);
            throw new InvalidArgumentException('Approval sudah kedaluwarsa (>24 jam).');
        }

        $expectedHash = Approval::computePayloadHash(
            $approval->action_type,
            $approval->target,
            $approval->payload ?? []
        );

        if (! hash_equals($expectedHash, $approval->payload_hash)) {
            $approval->update(['status' => 'failed', 'execution_output' => 'Payload hash mismatch!']);
            throw new InvalidArgumentException('Integritas payload approval gagal diverifikasi.');
        }

        $output = match ($approval->action_type) {
            'restart_container' => $this->restartContainer($approval->target),
            'check_logs' => $this->checkLogs($approval->target),
            'backup' => $this->runBackup(),
            default => throw new InvalidArgumentException("Aksi tidak didukung: {$approval->action_type}"),
        };

        $approval->update([
            'status' => 'executed',
            'executed_at' => now(),
            'execution_output' => mb_substr($output, 0, 4000),
        ]);

        return $output;
    }

    private function validateTarget(string $actionType, string $target): string
    {
        $clean = trim($target);
        if ($actionType === 'backup') {
            return 'postgres';
        }

        $allowedContainers = config('zefocrew.server_actions.allowed_containers', []);
        if (! preg_match('/^[a-zA-Z0-9_-]{2,64}$/', $clean) || ! in_array($clean, $allowedContainers, true)) {
            throw new InvalidArgumentException("Target container '{$clean}' tidak ada di allowlist.");
        }

        return $clean;
    }

    private function restartContainer(string $container): string
    {
        $result = Process::timeout(30)->run(['docker', 'restart', $container]);

        return $result->successful()
            ? "Container {$container} berhasil di-restart."
            : 'Gagal restart: ' . mb_substr($result->errorOutput(), 0, 500);
    }

    private function checkLogs(string $container): string
    {
        $result = Process::timeout(15)->run(['docker', 'logs', '--tail', '40', $container]);

        return $result->successful()
            ? ($result->output() ?: '(log kosong)')
            : 'Gagal ambil log: ' . mb_substr($result->errorOutput(), 0, 500);
    }

    private function runBackup(): string
    {
        $script = base_path('scripts/backup.sh');
        $result = Process::timeout(120)->run(['bash', $script]);

        return $result->successful()
            ? ($result->output() ?: 'Backup selesai.')
            : 'Backup gagal: ' . mb_substr($result->errorOutput(), 0, 500);
    }
}
