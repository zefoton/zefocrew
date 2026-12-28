<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessAiTaskJob;
use App\Models\AppSetting;
use App\Models\Assistant;
use App\Models\Schedule;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class JobsController extends Controller
{
    public function index(): View
    {
        return view('console.jobs', [
            'schedules' => Schedule::with('assistant')->where('is_active', true)->orderBy('id')->get(),
            'assistants' => Assistant::where('is_active', true)->orderBy('name')->get(),
            'sysTz' => AppSetting::getSystemTimezone(),
            'historyCount' => Schedule::where(function ($q) {
                $q->where('run_once', true)->orWhere('is_active', false);
            })->count(),
            'queuedTasks' => Task::whereIn('status', ['queued', 'running', 'in_review'])->latest()->limit(15)->get(),
            'failedJobs' => DB::table('failed_jobs')->orderByDesc('failed_at')->limit(15)->get(),
        ]);
    }

    public function history(Request $request): View
    {
        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [15, 30, 50, 100], true)) {
            $perPage = 15;
        }

        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');

        $query = Schedule::with('assistant');
        if ($filter === 'once') {
            $query->where('run_once', true);
        } elseif ($filter === 'inactive') {
            $query->where('is_active', false);
        } else {
            $query->where(function ($q) {
                $q->where('run_once', true)->orWhere('is_active', false);
            });
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('prompt', 'like', "%{$search}%")
                    ->orWhere('cron_expression', 'like', "%{$search}%");
            });
        }

        return view('console.jobs-history', [
            'schedules' => $query->orderByDesc('updated_at')->orderByDesc('id')->paginate($perPage)->withQueryString(),
            'sysTz' => AppSetting::getSystemTimezone(),
            'perPage' => $perPage,
            'search' => $search,
            'filter' => $filter,
        ]);
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('jobs'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'run_once' => ['nullable', 'boolean'],
            'frequency' => ['nullable', 'in:hourly,daily,weekly,monthly'],
            'time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'day_of_week' => ['nullable', 'integer', 'min:0', 'max:6'],
            'day_of_month' => ['nullable', 'integer', 'min:1', 'max:28'],
            'target_assistant_id' => ['nullable', 'integer', 'exists:assistants,id'],
            'prompt' => ['required', 'string', 'max:4000'],
        ]);

        $runOnce = (bool) ($validated['run_once'] ?? false);

        if ($runOnce) {
            $cron = '* * * * *';
        } else {
            $freq = $validated['frequency'] ?? 'daily';
            [$hour, $minute] = explode(':', $validated['time'] ?? '08:00');
            $h = (int) $hour;
            $m = (int) $minute;

            $cron = match ($freq) {
                'hourly' => "{$m} * * * *",
                'daily' => "{$m} {$h} * * *",
                'weekly' => "{$m} {$h} * * " . (int) ($validated['day_of_week'] ?? 1),
                'monthly' => "{$m} {$h} " . (int) ($validated['day_of_month'] ?? 1) . ' * *',
            };
        }

        $targetAssistant = ! empty($validated['target_assistant_id'])
            ? Assistant::find((int) $validated['target_assistant_id'])
            : null;
        $targetGroup = $targetAssistant ? ($targetAssistant->parsedWhitelist()[0] ?? null) : null;

        Schedule::create([
            'name' => $validated['name'],
            'type' => $runOnce ? 'once' : ($validated['frequency'] ?? 'daily'),
            'cron_expression' => $cron,
            'prompt' => $validated['prompt'],
            'assistant_id' => $targetAssistant && $targetGroup ? $targetAssistant->id : null,
            'target_channel' => $targetAssistant && $targetGroup ? $targetAssistant->channel : null,
            'target_id' => $targetGroup,
            'run_once' => $runOnce,
            'is_active' => true,
        ]);

        $modeLabel = $runOnce ? 'Sekali Jalan 1x' : 'Berulang';

        return back()->with('status', "Jadwal '{$validated['name']}' ditambahkan ({$cron} · {$modeLabel}).");
    }

    public function toggleSchedule(Request $request, Schedule $schedule): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('jobs'), 403);

        $schedule->update(['is_active' => ! $schedule->is_active]);

        return back()->with('status', "Jadwal '{$schedule->name}' diperbarui.");
    }

    public function runNow(Request $request, Schedule $schedule): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('jobs'), 403);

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
        $schedule->update(['last_run_at' => now()]);

        return back()->with('status', "Jadwal '{$schedule->name}' dijalankan manual ({$task->task_number}).");
    }

    public function destroySchedule(Request $request, Schedule $schedule): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('jobs'), 403);

        $name = $schedule->name;
        $schedule->delete();

        return back()->with('status', "Jadwal '{$name}' dihapus.");
    }
}
