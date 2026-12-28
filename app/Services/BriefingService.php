<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\Lead;
use App\Models\ServerMetric;
use App\Models\Task;
use Illuminate\Support\Carbon;

class BriefingService
{
    public function __construct(
        private readonly AiClientService $ai,
        private readonly TokenBudgetService $tokenBudget,
    ) {}

    public function buildMorningBriefing(): string
    {
        $now = Carbon::now('Asia/Jakarta');
        $todayEnd = $now->copy()->endOfDay()->utc();

        $latestMetrics = ServerMetric::query()
            ->orderByDesc('recorded_at')
            ->limit(100)
            ->get()
            ->unique('node_name')
            ->sortBy('node_name')
            ->values();

        $dueTasks = Task::query()
            ->whereIn('status', ['queued', 'running', 'in_review', 'waiting_approval'])
            ->where(function ($q) use ($todayEnd) {
                $q->whereNull('deadline_at')->orWhere('deadline_at', '<=', $todayEnd);
            })
            ->orderBy('deadline_at')
            ->limit(10)
            ->get(['task_number', 'title', 'status', 'deadline_at']);

        $followUpLeads = Lead::query()
            ->whereIn('status', ['new', 'contacted', 'follow_up_h3', 'follow_up_h7', 'negotiation'])
            ->where(function ($q) use ($todayEnd) {
                $q->whereNull('next_follow_up_at')->orWhere('next_follow_up_at', '<=', $todayEnd);
            })
            ->limit(10)
            ->get(['name', 'company', 'status', 'next_follow_up_at']);

        $pendingApprovals = Approval::query()
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->get(['approval_code', 'action_type', 'target', 'expires_at']);

        $rawData = $this->formatRawMorningData($now, $latestMetrics, $dueTasks, $followUpLeads, $pendingApprovals);

        return $this->summarizeWithFallback('briefing', 'Briefing Pagi ZefoCrew', $rawData);
    }

    public function buildEveningSummary(): string
    {
        $now = Carbon::now('Asia/Jakarta');
        $startOfDay = $now->copy()->startOfDay()->utc();

        $completed = Task::query()
            ->where('status', 'completed')
            ->where('updated_at', '>=', $startOfDay)
            ->get(['task_number', 'title']);

        $failed = Task::query()
            ->where('status', 'failed')
            ->where('updated_at', '>=', $startOfDay)
            ->get(['task_number', 'title']);

        $carryOver = Task::query()
            ->whereIn('status', ['queued', 'running', 'in_review', 'waiting_approval'])
            ->limit(10)
            ->get(['task_number', 'title', 'status']);

        $usage = $this->tokenBudget->getDailyUsage();
        $limit = $this->tokenBudget->getDailyLimit();
        $pct = $this->tokenBudget->getUsagePercent();

        $rawData = "Rangkuman Malam ({$now->format('d M Y H:i')} WIB)\n\n"
            . "Selesai hari ini (" . $completed->count() . "):\n"
            . ($completed->isEmpty() ? "- Tidak ada\n" : $completed->map(fn ($t) => "- {$t->task_number}: {$t->title}")->implode("\n") . "\n")
            . "\nGagal hari ini (" . $failed->count() . "):\n"
            . ($failed->isEmpty() ? "- Tidak ada\n" : $failed->map(fn ($t) => "- {$t->task_number}: {$t->title}")->implode("\n") . "\n")
            . "\nDibawa ke besok (" . $carryOver->count() . "):\n"
            . ($carryOver->isEmpty() ? "- Tidak ada\n" : $carryOver->map(fn ($t) => "- {$t->task_number} [{$t->status}]: {$t->title}")->implode("\n") . "\n")
            . "\nPemakaian Token Hari Ini: " . number_format($usage) . ' / ' . number_format($limit) . " ({$pct}%)";

        return $this->summarizeWithFallback('summary', 'Rangkuman Malam ZefoCrew', $rawData);
    }

    private function summarizeWithFallback(string $type, string $title, string $rawData): string
    {
        if ((string) config('zefocrew.ai.api_key') === '') {
            return $rawData;
        }

        $dummyTask = Task::create([
            'task_number' => 'ZF-' . strtoupper(substr(uniqid(), -5)),
            'command_type' => $type,
            'division' => 'router',
            'title' => $title,
            'prompt' => $rawData,
            'status' => 'running',
            'max_steps' => 1,
        ]);

        try {
            $summary = $this->ai->chat($dummyTask, 'router', [
                [
                    'role' => 'system',
                    'content' => 'Rangkum data berikut untuk pesan WhatsApp CEO Zefoton. DILARANG menambah angka, status, atau fakta baru di luar data yang diberikan.',
                ],
                ['role' => 'user', 'content' => $rawData],
            ]);

            $dummyTask->update(['status' => 'completed', 'result' => $summary]);

            return $summary !== '' ? $summary : $rawData;
        } catch (\Throwable) {
            $dummyTask->update(['status' => 'completed', 'result' => $rawData]);

            return $rawData;
        }
    }

    private function formatRawMorningData($now, $metrics, $tasks, $leads, $approvals): string
    {
        $lines = ["Briefing Pagi ZefoCrew ({$now->format('d M Y H:i')} WIB)", ''];

        $lines[] = 'Status Server:';
        if ($metrics->isEmpty()) {
            $lines[] = '- Belum ada metrik node masuk.';
        } else {
            foreach ($metrics as $m) {
                $lines[] = "- {$m->node_name}: CPU {$m->cpu_percent}%, RAM {$m->ram_percent}%, Disk {$m->disk_percent}%, SSL {$m->ssl_days_remaining}h";
            }
        }

        $lines[] = '';
        $lines[] = 'Tugas & Deadline (' . $tasks->count() . '):';
        $lines[] = $tasks->isEmpty()
            ? '- Tidak ada tugas tertunda.'
            : $tasks->map(fn ($t) => "- {$t->task_number} [{$t->status}]: {$t->title}")->implode("\n");

        $lines[] = '';
        $lines[] = 'Leads Perlu Follow-up (' . $leads->count() . '):';
        $lines[] = $leads->isEmpty()
            ? '- Tidak ada lead jatuh tempo.'
            : $leads->map(fn ($l) => "- {$l->name}" . ($l->company ? " ({$l->company})" : '') . " [{$l->status}]")->implode("\n");

        $lines[] = '';
        $lines[] = 'Persetujuan Tertunda (' . $approvals->count() . '):';
        $lines[] = $approvals->isEmpty()
            ? '- Tidak ada persetujuan tertunda.'
            : $approvals->map(fn ($a) => "- Kode {$a->approval_code}: {$a->action_type} ({$a->target}) - balas OK {$a->approval_code} atau BATAL {$a->approval_code}")->implode("\n");

        $google = app(GoogleWorkspaceService::class);
        $events = $google->getUpcomingEvents(1);
        if (! empty($events)) {
            $lines[] = '';
            $lines[] = 'Agenda Google Calendar Hari Ini (' . count($events) . '):';
            foreach ($events as $ev) {
                $lines[] = "- {$ev['start']}: {$ev['summary']}";
            }
        }

        $emails = $google->getRecentEmailsDigest(5);
        if (! empty($emails)) {
            $lines[] = '';
            $lines[] = 'Ringkasan Gmail Terbaru (' . count($emails) . '):';
            foreach ($emails as $em) {
                $lines[] = "- {$em['subject']} (dari {$em['from']})";
            }
        }

        return implode("\n", $lines);
    }
}
