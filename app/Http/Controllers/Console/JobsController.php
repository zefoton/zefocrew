<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessAiTaskJob;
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
            'schedules' => Schedule::orderBy('id')->get(),
            'queuedTasks' => Task::whereIn('status', ['queued', 'running', 'in_review'])->latest()->limit(15)->get(),
            'failedJobs' => DB::table('failed_jobs')->orderByDesc('failed_at')->limit(15)->get(),
        ]);
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('jobs'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'frequency' => ['required', 'in:hourly,daily,weekly,monthly'],
            'time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'day_of_week' => ['nullable', 'integer', 'min:0', 'max:6'],
            'day_of_month' => ['nullable', 'integer', 'min:1', 'max:28'],
            'prompt' => ['required', 'string', 'max:4000'],
        ]);

        [$hour, $minute] = explode(':', $validated['time'] ?? '08:00');
        $h = (int) $hour;
        $m = (int) $minute;

        $cron = match ($validated['frequency']) {
            'hourly' => "{$m} * * * *",
            'daily' => "{$m} {$h} * * *",
            'weekly' => "{$m} {$h} * * " . (int) ($validated['day_of_week'] ?? 1),
            'monthly' => "{$m} {$h} " . (int) ($validated['day_of_month'] ?? 1) . ' * *',
        };

        Schedule::create([
            'name' => $validated['name'],
            'type' => $validated['frequency'],
            'cron_expression' => $cron,
            'prompt' => $validated['prompt'],
            'is_active' => true,
        ]);

        return back()->with('status', "Jadwal '{$validated['name']}' ditambahkan ({$cron}).");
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
