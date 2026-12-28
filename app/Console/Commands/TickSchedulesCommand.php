<?php

namespace App\Console\Commands;

use App\Jobs\ProcessAiTaskJob;
use App\Models\AppSetting;
use App\Models\Approval;
use App\Models\Lead;
use App\Models\Schedule as ScheduleModel;
use App\Models\ServerMetric;
use App\Models\Task;
use App\Services\GowaService;
use Cron\CronExpression;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class TickSchedulesCommand extends Command
{
    protected $signature = 'zefocrew:tick';

    protected $description = 'Evaluate custom cron schedules, expire old approvals, and check lead/deadline reminders.';

    public function handle(GowaService $gowa): int
    {
        $tz = AppSetting::getSystemTimezone();
        $now = Carbon::now($tz);

        // 1. Expire pending approvals past 24h
        Approval::where('status', 'pending')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);

        // 2. Evaluate active custom schedules
        $schedules = ScheduleModel::where('is_active', true)->get();
        foreach ($schedules as $schedule) {
            if (! CronExpression::isValidExpression($schedule->cron_expression)) {
                continue;
            }

            $cron = new CronExpression($schedule->cron_expression);
            $lastRun = $schedule->last_run_at?->timezone($tz);
            if ($cron->isDue($now) && (! $lastRun || $lastRun->format('Y-m-d H:i') !== $now->format('Y-m-d H:i'))) {
                $task = Task::create([
                    'task_number' => 'ZF-' . strtoupper(Str::random(5)),
                    'command_type' => 'jadwal',
                    'division' => 'router',
                    'assistant_id' => $schedule->assistant_id,
                    'target_channel' => $schedule->target_channel,
                    'target_id' => $schedule->target_id,
                    'title' => $schedule->name,
                    'prompt' => $schedule->prompt,
                    'status' => 'queued',
                    'max_steps' => (int) config('zefocrew.ai.max_steps', 15),
                ]);

                ProcessAiTaskJob::dispatch($task->id);
                $updates = ['last_run_at' => now()];
                if ($schedule->run_once) {
                    $updates['is_active'] = false;
                }
                $schedule->update($updates);
            }
        }

        // 3. Prune metrics older than 30 days (once at 02:00 WIB)
        if ($now->format('H:i') === '02:00') {
            $days = (int) config('zefocrew.monitoring.retention_days', 30);
            ServerMetric::where('recorded_at', '<', now()->subDays($days))->delete();
        }

        // 4. Lead follow-up reminders at 09:00 WIB
        if ($now->format('H:i') === '09:00') {
            $dueLeads = Lead::whereIn('status', ['new', 'contacted', 'follow_up_h3', 'follow_up_h7'])
                ->whereNotNull('next_follow_up_at')
                ->where('next_follow_up_at', '<=', now())
                ->get();

            if ($dueLeads->isNotEmpty()) {
                $lines = $dueLeads->map(fn ($l) => "- #{$l->id} {$l->name}" . ($l->company ? " ({$l->company})" : '') . " [{$l->status}]")->implode("\n");
                $gowa->sendToOwner("Pengingat Follow-up Lead Hari Ini:\n{$lines}");
            }
        }

        return self::SUCCESS;
    }
}
