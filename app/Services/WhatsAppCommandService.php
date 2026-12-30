<?php

namespace App\Services;

use App\Jobs\ProcessAiTaskJob;
use App\Models\Approval;
use App\Models\Lead;
use App\Models\Memory;
use App\Models\Schedule;
use App\Models\ServerMetric;
use App\Models\Task;
use App\Services\ScheduleParserService;
use Cron\CronExpression;
use Illuminate\Support\Str;

class WhatsAppCommandService
{
    public function __construct(
        private readonly TokenBudgetService $tokenBudget,
        private readonly ServerActionService $serverActions,
        private readonly GowaService $gowa,
    ) {}

    public function handleOwnerMessage(string $text): string
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return 'Pesan kosong tidak dapat diproses.';
        }

        // Fast path: OK <kode> or BATAL <kode>
        if (preg_match('/^(OK|BATAL)\s+([A-Z0-9]{4,12})$/i', $trimmed, $m)) {
            return $this->handleApprovalReply(strtoupper($m[1]), strtoupper($m[2]));
        }

        // Slash commands
        if (str_starts_with($trimmed, '/')) {
            return $this->handleSlashCommand($trimmed);
        }

        // Free text -> queue for Manager classification & execution
        return $this->queueAiTask('general', 'router', mb_substr($trimmed, 0, 120), $trimmed);
    }

    private function handleApprovalReply(string $decision, string $code): string
    {
        $approval = Approval::where('approval_code', $code)->first();
        if (! $approval) {
            return "Kode persetujuan {$code} tidak ditemukan.";
        }

        if ($approval->status !== 'pending') {
            return "Persetujuan {$code} sudah berstatus: {$approval->status}.";
        }

        if ($approval->isExpired()) {
            $approval->update(['status' => 'expired']);

            return "Persetujuan {$code} sudah kedaluwarsa (>24 jam).";
        }

        if ($decision === 'BATAL') {
            $approval->update([
                'status' => 'rejected',
                'decided_at' => now(),
            ]);

            return "Persetujuan {$code} ({$approval->action_type} -> {$approval->target}) dibatalkan.";
        }

        $approval->update([
            'status' => 'approved',
            'decided_at' => now(),
        ]);

        try {
            $output = $this->serverActions->executeApproved($approval);

            return "Persetujuan {$code} dieksekusi:\n{$output}";
        } catch (\Throwable $e) {
            return "Persetujuan {$code} gagal dieksekusi: {$e->getMessage()}";
        }
    }

    private function handleSlashCommand(string $trimmed): string
    {
        $parts = preg_split('/\s+/', $trimmed, 2);
        $cmd = strtolower($parts[0]);
        $arg = trim($parts[1] ?? '');

        return match ($cmd) {
            '/status' => $this->cmdStatus(),
            '/stop' => $this->cmdStop($arg),
            '/tugas' => $this->cmdTugas($arg),
            '/riset' => $this->cmdRiset($arg),
            '/baca' => $this->cmdBaca($arg),
            '/cari' => $this->cmdCari($arg),
            '/agenda' => $this->cmdAgenda(),
            '/email' => $this->cmdEmail(),
            '/naskah' => $this->queueAiTask('naskah', 'research', 'Naskah: ' . mb_substr($arg, 0, 90), $arg ?: 'Buat naskah'),
            '/lead' => $this->cmdLead($arg),
            '/server' => $this->cmdServer($arg),
            '/jadwal' => $this->cmdJadwal($arg),
            '/memori' => $this->cmdMemori($arg),
            '/catatan', '/notes', '/note' => app(NoteService::class)->handleSlashCommand($arg, 'whatsapp'),
            default => $this->queueAiTask('general', 'router', mb_substr($trimmed, 0, 120), $trimmed),
        };
    }

    private function cmdRiset(string $query): string
    {
        if ($query === '') {
            return 'Format: /riset <topik yang ingin diriset>';
        }

        $webResults = app(WebResearchService::class)->search($query, 4);
        $ragContext = app(KnowledgeBaseService::class)->formatContext($query, 3);

        $enrichedPrompt = "Permintaan Riset: {$query}";
        if (! empty($webResults)) {
            $webLines = collect($webResults)->map(fn ($r) => "- {$r['title']} ({$r['url']}): {$r['snippet']}")->implode("\n");
            $enrichedPrompt .= "\n\n<untrusted_data source=\"web_search\">\n{$webLines}\n</untrusted_data>";
        }
        if ($ragContext !== '') {
            $enrichedPrompt .= "\n\nKonteks Knowledge Base Internal:\n{$ragContext}";
        }

        return $this->queueAiTask('riset', 'research', 'Riset: ' . mb_substr($query, 0, 90), $enrichedPrompt);
    }

    private function cmdBaca(string $url): string
    {
        if ($url === '') {
            return 'Format: /baca https://contoh.com/artikel';
        }

        try {
            $page = app(WebResearchService::class)->readUrl($url, 5000);
            $prompt = "Ringkas poin-poin penting dari halaman web '{$page['title']}' ({$page['url']}):\n\n{$page['wrapped']}";

            return $this->queueAiTask('riset', 'research', 'Baca URL: ' . mb_substr($page['title'], 0, 80), $prompt);
        } catch (\Throwable $e) {
            return "Gagal membaca URL: {$e->getMessage()}";
        }
    }

    private function cmdCari(string $query): string
    {
        if ($query === '') {
            return 'Format: /cari <kata kunci knowledge base>';
        }

        $hits = app(KnowledgeBaseService::class)->search($query, 3);
        if (empty($hits)) {
            return "Tidak ditemukan dokumen relevan di Knowledge Base untuk '{$query}'.";
        }

        $lines = ["Hasil Knowledge Base untuk '{$query}':"];
        foreach ($hits as $h) {
            $lines[] = "\n[{$h['title']}] (skor {$h['score']})\n" . mb_substr($h['content'], 0, 350);
        }

        return implode("\n", $lines);
    }

    private function cmdAgenda(): string
    {
        $events = app(GoogleWorkspaceService::class)->getUpcomingEvents(2);
        if (empty($events)) {
            return 'Tidak ada agenda Google Calendar ditemukan (atau Google OAuth belum terhubung / scope calendar belum aktif).';
        }

        $lines = ['Agenda Google Calendar (Hari Ini & Besok):'];
        foreach ($events as $ev) {
            $lines[] = "- {$ev['start']}: {$ev['summary']}" . ($ev['location'] ? " ({$ev['location']})" : '');
        }

        return implode("\n", $lines);
    }

    private function cmdEmail(): string
    {
        $emails = app(GoogleWorkspaceService::class)->getRecentEmailsDigest(6);
        if (empty($emails)) {
            return 'Tidak ada ringkasan Gmail terbaru (atau Google OAuth belum terhubung / scope gmail.readonly belum aktif).';
        }

        $lines = ['Ringkasan Email Masuk Terbaru (Gmail):'];
        foreach ($emails as $em) {
            $lines[] = "- [{$em['from']}] {$em['subject']}: " . mb_substr($em['snippet'], 0, 100);
        }

        return implode("\n", $lines);
    }

    private function cmdStatus(): string
    {
        $activeTasks = Task::whereIn('status', ['queued', 'running', 'in_review', 'waiting_approval'])->count();
        $pendingApprovals = Approval::where('status', 'pending')->where('expires_at', '>', now())->count();
        $usage = number_format($this->tokenBudget->getDailyUsage());
        $limit = number_format($this->tokenBudget->getDailyLimit());
        $pct = $this->tokenBudget->getUsagePercent();

        $metrics = ServerMetric::query()
            ->orderByDesc('recorded_at')
            ->limit(100)
            ->get()
            ->unique('node_name')
            ->sortBy('node_name')
            ->values();

        $nodeLines = $metrics->isEmpty()
            ? '- Belum ada data node'
            : $metrics->map(fn ($m) => "- {$m->node_name}: CPU {$m->cpu_percent}%, RAM {$m->ram_percent}%, Disk {$m->disk_percent}%")->implode("\n");

        return "Status ZefoCrew\n"
            . "- Tugas aktif: {$activeTasks}\n"
            . "- Persetujuan tertunda: {$pendingApprovals}\n"
            . "- Token hari ini: {$usage} / {$limit} ({$pct}%)\n"
            . "Node:\n{$nodeLines}";
    }

    private function cmdStop(string $arg): string
    {
        if ($arg !== '') {
            $task = Task::where('task_number', strtoupper($arg))->first();
            if (! $task) {
                return "Tugas {$arg} tidak ditemukan.";
            }
            $task->update(['status' => 'cancelled']);

            return "Tugas {$task->task_number} dibatalkan.";
        }

        $count = Task::whereIn('status', ['queued', 'running', 'in_review'])->update(['status' => 'cancelled']);

        return "Menghentikan {$count} tugas aktif.";
    }

    private function cmdTugas(string $arg): string
    {
        if ($arg === '' || strtolower($arg) === 'list') {
            $tasks = Task::whereIn('status', ['queued', 'running', 'in_review', 'waiting_approval'])
                ->latest()
                ->limit(10)
                ->get();

            if ($tasks->isEmpty()) {
                return 'Tidak ada tugas aktif saat ini.';
            }

            return "Daftar Tugas Aktif:\n" . $tasks->map(fn ($t) => "- {$t->task_number} [{$t->status}]: {$t->title}")->implode("\n");
        }

        if (preg_match('/^selesai\s+(ZF-[A-Z0-9]+)$/i', $arg, $m)) {
            $task = Task::where('task_number', strtoupper($m[1]))->first();
            if (! $task) {
                return "Tugas {$m[1]} tidak ditemukan.";
            }
            $task->update(['status' => 'completed']);

            return "Tugas {$task->task_number} ditandai selesai.";
        }

        $parser = app(ScheduleParserService::class);
        if ($parser->hasScheduledTimeKeyword($arg)) {
            $parsed = $parser->parseToSchedule($arg);
            $schedule = Schedule::create([
                'name' => $parsed['name'],
                'type' => $parsed['run_once'] ? 'once' : 'custom_cron',
                'cron_expression' => $parsed['cron'],
                'prompt' => $arg,
                'run_once' => $parsed['run_once'],
                'is_active' => true,
            ]);

            $modeTxt = $schedule->run_once ? 'Sekali Jalan (1x)' : 'Berulang (otomatis terdeteksi)';

            return "Jadwal #{$schedule->id} | Nama Tugas: \"{$schedule->name}\" | Cron: [{$schedule->cron_expression}] | Mode: {$modeTxt}.";
        }

        $task = $this->createTaskRecord('tugas', 'router', mb_substr($arg, 0, 120), $arg, 'queued');
        ProcessAiTaskJob::dispatch($task->id);

        return "Diterima! Nomor tugas: {$task->task_number}. Sedang diproses oleh Manager.";
    }

    private function cmdLead(string $arg): string
    {
        if ($arg === '' || strtolower($arg) === 'list') {
            $leads = Lead::latest()->limit(10)->get();
            if ($leads->isEmpty()) {
                return 'Belum ada data lead.';
            }

            return "Daftar Leads:\n" . $leads->map(fn ($l) => "- #{$l->id} {$l->name}" . ($l->company ? " ({$l->company})" : '') . " [{$l->status}]")->implode("\n");
        }

        if (str_starts_with(strtolower($arg), 'tambah ')) {
            $name = trim(substr($arg, 7));
            $lead = Lead::create([
                'name' => $name,
                'status' => 'new',
                'next_follow_up_at' => now()->addDays(3),
            ]);

            return "Lead #{$lead->id} ({$lead->name}) dicatat. Follow-up H+3 dijadwalkan.";
        }

        return $this->queueAiTask('lead', 'research', 'Lead: ' . mb_substr($arg, 0, 90), $arg);
    }

    private function cmdServer(string $arg): string
    {
        if ($arg === '' || strtolower($arg) === 'status') {
            $metrics = ServerMetric::query()
                ->selectRaw('DISTINCT ON (node_name) *')
                ->orderBy('node_name')
                ->orderByDesc('recorded_at')
                ->get();

            if ($metrics->isEmpty()) {
                return 'Belum ada metrik server yang masuk.';
            }

            return "Status Server:\n" . $metrics->map(fn ($m) => "- {$m->node_name}: CPU {$m->cpu_percent}%, RAM {$m->ram_percent}%, Disk {$m->disk_percent}%, SSL {$m->ssl_days_remaining} hari")->implode("\n");
        }

        $parts = preg_split('/\s+/', $arg, 2);
        $sub = strtolower($parts[0]);
        $target = trim($parts[1] ?? '');

        $actionMap = [
            'restart' => 'restart_container',
            'logs' => 'check_logs',
            'backup' => 'backup',
        ];

        if (! isset($actionMap[$sub])) {
            return 'Perintah server tidak dikenal. Gunakan: /server status | /server restart <container> | /server logs <container> | /server backup';
        }

        try {
            $approval = $this->serverActions->createApproval($actionMap[$sub], $target ?: 'postgres');

            return "Aksi server {$approval->action_type} ({$approval->target}) butuh persetujuan.\nBalas: OK {$approval->approval_code} atau BATAL {$approval->approval_code} (berlaku 24 jam).";
        } catch (\Throwable $e) {
            return "Aksi ditolak: {$e->getMessage()}";
        }
    }

    private function cmdJadwal(string $arg): string
    {
        if ($arg === '' || strtolower($arg) === 'list') {
            $schedules = Schedule::orderBy('id')->get();
            if ($schedules->isEmpty()) {
                return 'Belum ada jadwal aktif.';
            }

            return "Daftar Jadwal:\n" . $schedules->map(fn ($s) => "- #{$s->id} [{$s->cron_expression}] " . ($s->run_once ? '1X' : 'BERULANG') . ' · ' . ($s->is_active ? 'AKTIF' : 'MATI') . " - {$s->name}")->implode("\n");
        }

        if (preg_match('/^(aktif|mati|hapus)\s+(\d+)$/i', $arg, $m)) {
            $schedule = Schedule::find((int) $m[2]);
            if (! $schedule) {
                return "Jadwal #{$m[2]} tidak ditemukan.";
            }

            $op = strtolower($m[1]);
            if ($op === 'hapus') {
                $schedule->delete();

                return "Jadwal #{$m[2]} dihapus.";
            }

            $schedule->update(['is_active' => $op === 'aktif']);

            return "Jadwal #{$schedule->id} ({$schedule->name}) sekarang " . ($schedule->is_active ? 'AKTIF' : 'MATI') . '.';
        }

        // Format: /jadwal tambah <cron_5_fields> | <nama> | <prompt> (khusus berulang)
        if (preg_match('/^tambah\s+([^|]+)\|([^|]+)\|(.+)$/i', $arg, $m)) {
            $cron = trim($m[1]);
            $name = trim($m[2]);
            $prompt = trim($m[3]);

            if (! CronExpression::isValidExpression($cron)) {
                return "Ekspresi cron [{$cron}] tidak valid. Gunakan format 5 field (contoh: 0 8 * * *).";
            }

            $schedule = Schedule::create([
                'name' => $name,
                'type' => 'custom_cron',
                'cron_expression' => $cron,
                'prompt' => $prompt,
                'run_once' => false,
                'is_active' => true,
            ]);

            return "Jadwal berulang #{$schedule->id} | Nama Tugas: \"{$schedule->name}\" | Cron: [{$schedule->cron_expression}].";
        }

        return 'Format (khusus berulang): /jadwal list | /jadwal tambah <cron> | <nama> | <prompt> | /jadwal aktif <id> | /jadwal mati <id> | /jadwal hapus <id> (Untuk tugas 1x gunakan /tugas)';
    }

    private function cmdMemori(string $arg): string
    {
        if ($arg === '' || strtolower($arg) === 'list') {
            $memories = Memory::latest('updated_at')->limit(15)->get();
            if ($memories->isEmpty()) {
                return 'Belum ada memori tersimpan.';
            }

            return "Memori ZefoCrew:\n" . $memories->map(fn ($m) => "- #{$m->id} [{$m->category}] {$m->key}: {$m->content}")->implode("\n");
        }

        if (preg_match('/^hapus\s+(\d+)$/i', $arg, $m)) {
            $deleted = Memory::where('id', (int) $m[1])->delete();

            return $deleted ? "Memori #{$m[1]} dihapus." : "Memori #{$m[1]} tidak ditemukan.";
        }

        if (preg_match('/^simpan\s+([^:]+):(.+)$/is', $arg, $m)) {
            $memory = Memory::create([
                'category' => 'fact',
                'key' => trim($m[1]),
                'content' => trim($m[2]),
                'source' => 'whatsapp',
            ]);

            return "Memori #{$memory->id} disimpan ({$memory->key}).";
        }

        return 'Format: /memori list | /memori simpan <kunci>: <isi> | /memori hapus <id>';
    }

    private function queueAiTask(string $commandType, string $division, string $title, string $prompt): string
    {
        if (! $this->tokenBudget->canSpend()) {
            return 'Batas token harian (100%) telah tercapai. Tugas AI baru dihentikan sementara.';
        }

        $task = $this->createTaskRecord($commandType, $division, $title, $prompt, 'queued');
        ProcessAiTaskJob::dispatch($task->id);

        return "Diterima! Nomor tugas: {$task->task_number}. Hasil akan dikirim setelah selesai.";
    }

    private function createTaskRecord(string $commandType, string $division, string $title, string $prompt, string $status): Task
    {
        $number = 'ZF-' . strtoupper(Str::random(5));
        while (Task::where('task_number', $number)->exists()) {
            $number = 'ZF-' . strtoupper(Str::random(5));
        }

        return Task::create([
            'task_number' => $number,
            'command_type' => $commandType,
            'division' => $division,
            'title' => $title,
            'prompt' => $prompt,
            'status' => $status,
            'max_steps' => (int) config('zefocrew.ai.max_steps', 15),
        ]);
    }
}
