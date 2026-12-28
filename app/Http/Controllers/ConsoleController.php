<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\AiModel;
use App\Models\AiProvider;
use App\Models\Approval;
use App\Models\Assistant;
use App\Models\KnowledgeDocument;
use App\Models\Lead;
use App\Models\McpServer;
use App\Models\Memory;
use App\Models\Message;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\TaskRun;
use App\Services\ServerActionService;
use App\Services\TokenBudgetService;
use App\Services\WhatsAppCommandService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ConsoleController extends Controller
{
    public function index(TokenBudgetService $tokenBudget): View
    {
        $nowWib = Carbon::now('Asia/Jakarta');
        $start30d = $nowWib->copy()->subDays(29)->startOfDay();
        $start7d = $nowWib->copy()->subDays(6)->startOfDay();

        // 30-day interactive usage series (Asia/Jakarta)
        $dailyUsageMap = [];
        for ($c = $start30d->copy(); $c->lte($nowWib); $c->addDay()) {
            $k = $c->format('Y-m-d');
            $dailyUsageMap[$k] = [
                'date' => $k,
                'label' => $c->format('d M'),
                'prompt' => 0,
                'completion' => 0,
                'total' => 0,
                'calls' => 0,
                'duration_sum' => 0,
                'avg_ms' => 0,
            ];
        }

        $runs30d = TaskRun::where('created_at', '>=', $start30d->copy()->utc())
            ->get(['prompt_tokens', 'completion_tokens', 'total_tokens', 'duration_ms', 'division', 'model', 'status', 'created_at']);

        $totalCalls30d = $runs30d->count();
        $successCalls30d = 0;
        $totalTokens30d = 0;
        $durationSum30d = 0;
        $todayStr = $nowWib->format('Y-m-d');
        $hourlyTokensToday = array_fill(0, 24, 0);
        $callsHistogramMap = array_fill_keys(array_keys($dailyUsageMap), ['success' => 0, 'failed' => 0]);

        foreach ($runs30d as $run) {
            $totalTokens30d += (int) $run->total_tokens;
            $durationSum30d += (int) $run->duration_ms;
            if ($run->status === 'success') {
                $successCalls30d++;
            }

            $runWib = $run->created_at?->timezone('Asia/Jakarta');
            $day = $runWib?->format('Y-m-d');
            if ($day && isset($dailyUsageMap[$day])) {
                $dailyUsageMap[$day]['prompt'] += (int) $run->prompt_tokens;
                $dailyUsageMap[$day]['completion'] += (int) $run->completion_tokens;
                $dailyUsageMap[$day]['total'] += (int) $run->total_tokens;
                $dailyUsageMap[$day]['calls'] += 1;
                $dailyUsageMap[$day]['duration_sum'] += (int) $run->duration_ms;

                if ($run->status === 'success') {
                    $callsHistogramMap[$day]['success']++;
                } else {
                    $callsHistogramMap[$day]['failed']++;
                }
            }
            if ($day === $todayStr && $runWib) {
                $hourlyTokensToday[(int) $runWib->format('G')] += (int) $run->total_tokens;
            }
        }

        foreach ($dailyUsageMap as $k => $row) {
            if ($row['calls'] > 0) {
                $dailyUsageMap[$k]['avg_ms'] = (int) round($row['duration_sum'] / $row['calls']);
            }
            unset($dailyUsageMap[$k]['duration_sum']);
        }

        // Breakdown by Model & by Division (30d)
        $byModel = $runs30d->groupBy('model')->map(function ($group, $modelName) {
            $calls = $group->count();
            return [
                'name' => $modelName ?: 'unknown',
                'tokens' => (int) $group->sum('total_tokens'),
                'calls' => $calls,
                'avg_ms' => $calls > 0 ? (int) round($group->avg('duration_ms')) : 0,
            ];
        })->sortByDesc('tokens')->values()->take(6)->all();

        $byDivision = $runs30d->groupBy('division')->map(function ($group, $divName) {
            $calls = $group->count();
            return [
                'name' => $divName ?: 'custom',
                'tokens' => (int) $group->sum('total_tokens'),
                'calls' => $calls,
                'avg_ms' => $calls > 0 ? (int) round($group->avg('duration_ms')) : 0,
            ];
        })->sortByDesc('tokens')->values()->all();

        // 7-day Message Traffic (WhatsApp & Telegram)
        $msgMap = [];
        for ($c = $start7d->copy(); $c->lte($nowWib); $c->addDay()) {
            $k = $c->format('Y-m-d');
            $msgMap[$k] = [
                'date' => $k,
                'label' => $c->format('d M'),
                'wa_in' => 0,
                'wa_out' => 0,
                'tg_in' => 0,
                'tg_out' => 0,
            ];
        }

        $messages30d = Message::where('created_at', '>=', $start30d->copy()->utc())
            ->get(['channel', 'direction', 'created_at']);

        $messages7d = $messages30d->filter(fn ($m) => $m->created_at && $m->created_at->gte($start7d->copy()->utc()));

        $msgSparkMap = array_fill_keys(array_keys($dailyUsageMap), 0);
        $msgHistogramMap = array_fill_keys(array_keys($dailyUsageMap), ['in' => 0, 'out' => 0]);
        foreach ($messages30d as $msg) {
            $day = $msg->created_at?->timezone('Asia/Jakarta')->format('Y-m-d');
            $isOut = $msg->direction === 'outbound';
            if ($day && isset($msgSparkMap[$day])) {
                $msgSparkMap[$day]++;
                $msgHistogramMap[$day][$isOut ? 'out' : 'in']++;
            }
            if ($day && isset($msgMap[$day])) {
                if ($msg->channel === 'telegram') {
                    $msgMap[$day][$isOut ? 'tg_out' : 'tg_in']++;
                } else {
                    $msgMap[$day][$isOut ? 'wa_out' : 'wa_in']++;
                }
            }
        }

        // 30-day sparklines for Tasks, Distinct Models per day, and Approvals
        $taskSparkMap = array_fill_keys(array_keys($dailyUsageMap), 0);
        foreach (Task::where('created_at', '>=', $start30d->copy()->utc())->get(['created_at']) as $t) {
            $day = $t->created_at?->timezone('Asia/Jakarta')->format('Y-m-d');
            if ($day && isset($taskSparkMap[$day])) {
                $taskSparkMap[$day]++;
            }
        }

        $approvalSparkMap = array_fill_keys(array_keys($dailyUsageMap), 0);
        foreach (Approval::where('created_at', '>=', $start30d->copy()->utc())->get(['created_at']) as $ap) {
            $day = $ap->created_at?->timezone('Asia/Jakarta')->format('Y-m-d');
            if ($day && isset($approvalSparkMap[$day])) {
                $approvalSparkMap[$day]++;
            }
        }

        $modelDaySets = [];
        foreach ($runs30d as $run) {
            $day = $run->created_at?->timezone('Asia/Jakarta')->format('Y-m-d');
            if ($day && isset($dailyUsageMap[$day])) {
                $modelDaySets[$day][$run->model ?: 'unknown'] = true;
            }
        }
        $modelSpark = [];
        foreach (array_keys($dailyUsageMap) as $dayKey) {
            $modelSpark[] = isset($modelDaySets[$dayKey]) ? count($modelDaySets[$dayKey]) : 0;
        }

        $knowledgeSparkMap = array_fill_keys(array_keys($dailyUsageMap), 0);
        foreach (KnowledgeDocument::where('created_at', '>=', $start30d->copy()->utc())->get(['created_at']) as $kd) {
            $day = $kd->created_at?->timezone('Asia/Jakarta')->format('Y-m-d');
            if ($day && isset($knowledgeSparkMap[$day])) {
                $knowledgeSparkMap[$day]++;
            }
        }

        $leadsSparkMap = array_fill_keys(array_keys($dailyUsageMap), 0);
        foreach (Lead::where('created_at', '>=', $start30d->copy()->utc())->get(['created_at']) as $ld) {
            $day = $ld->created_at?->timezone('Asia/Jakarta')->format('Y-m-d');
            if ($day && isset($leadsSparkMap[$day])) {
                $leadsSparkMap[$day]++;
            }
        }

        $sparklines = [
            'tasks' => array_values($taskSparkMap),
            'models' => $modelSpark,
            'tokens' => array_map(fn ($r) => $r['total'], array_values($dailyUsageMap)),
            'calls' => array_map(fn ($r) => $r['calls'], array_values($dailyUsageMap)),
            'messages' => array_values($msgSparkMap),
            'approvals' => array_values($approvalSparkMap),
            'knowledge' => array_values($knowledgeSparkMap),
            'leads' => array_values($leadsSparkMap),
        ];

        $modelsByProvider = AiProvider::where('is_active', true)
            ->withCount(['models' => fn ($q) => $q->where('is_active', true)])
            ->get()
            ->map(fn ($p) => ['name' => $p->name, 'count' => (int) $p->models_count])
            ->values()
            ->all();

        $mcpTotalCount = McpServer::count();
        $schedulesTotalCount = Schedule::count();

        // Task status breakdown
        $taskStatusCounts = [
            'completed' => Task::where('status', 'completed')->count(),
            'running' => Task::where('status', 'running')->count(),
            'in_review' => Task::where('status', 'in_review')->count(),
            'queued' => Task::where('status', 'queued')->count(),
            'failed' => Task::where('status', 'failed')->count(),
        ];

        return view('console.index', [
            'dailyUsage' => $tokenBudget->getDailyUsage(),
            'dailyLimit' => $tokenBudget->getDailyLimit(),
            'usagePercent' => $tokenBudget->getUsagePercent(),
            'tasks' => Task::with(['reviews', 'runs'])->latest()->limit(4)->get(),
            'approvals' => Approval::where('status', 'pending')->latest()->limit(5)->get(),
            'schedulesCount' => Schedule::where('is_active', true)->count(),
            'providersCount' => AiProvider::where('is_active', true)->count(),
            'modelsCount' => AiModel::where('is_active', true)->count(),
            'agentsCount' => Agent::where('is_active', true)->count(),
            'assistantsCount' => Assistant::where('is_active', true)->count(),
            'knowledgeCount' => KnowledgeDocument::where('is_active', true)->count(),
            'mcpCount' => McpServer::where('is_active', true)->count(),
            'mcpTotalCount' => $mcpTotalCount,
            'leadsCount' => Lead::count(),
            'memoriesCount' => Memory::count(),
            'schedulesTotalCount' => $schedulesTotalCount,
            'totalCalls30d' => $totalCalls30d,
            'successRate30d' => $totalCalls30d > 0 ? round(($successCalls30d / $totalCalls30d) * 100, 1) : 100,
            'avgLatency30d' => $totalCalls30d > 0 ? (int) round($durationSum30d / $totalCalls30d) : 0,
            'totalTokens30d' => $totalTokens30d,
            'messages7dTotal' => $messages7d->count(),
            'messages30dTotal' => $messages30d->count(),
            'usageSeries30d' => array_values($dailyUsageMap),
            'byModel' => $byModel,
            'byDivision' => $byDivision,
            'messageSeries7d' => array_values($msgMap),
            'taskStatusCounts' => $taskStatusCounts,
            'sparklines' => $sparklines,
            'hourlyTokensToday' => $hourlyTokensToday,
            'callsHistogram30d' => array_values($callsHistogramMap),
            'msgHistogram30d' => array_values($msgHistogramMap),
            'modelsByProvider' => $modelsByProvider,
        ]);
    }

    public function tasks(Request $request): View
    {
        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [15, 30, 50, 100], true)) {
            $perPage = 15;
        }

        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = Task::with(['reviews', 'runs'])->latest();
        if (in_array($status, ['queued', 'running', 'in_review', 'completed', 'failed'], true)) {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('task_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('command_type', 'like', "%{$search}%");
            });
        }

        return view('console.tasks', [
            'tasks' => $query->paginate($perPage)->withQueryString(),
            'memories' => Memory::latest('updated_at')->limit($perPage)->get(),
            'leads' => Lead::latest()->limit($perPage)->get(),
            'perPage' => $perPage,
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function inbox(): View
    {
        return view('console.inbox', [
            'approvals' => Approval::latest()->limit(30)->get(),
        ]);
    }

    public function org(): View
    {
        $agents = Agent::with(['aiModel.provider', 'parent'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (Agent $a) {
                return [
                    'id' => $a->id,
                    'name' => $a->name,
                    'role_title' => $a->role_title,
                    'division' => $a->division,
                    'parent_id' => $a->parent_id,
                    'model_name' => $a->aiModel?->display_name ?? 'Belum dipilih',
                    'provider_name' => $a->aiModel?->provider?->name ?? '-',
                    'runs' => TaskRun::where('division', $a->division)->count(),
                    'tokens' => (int) TaskRun::where('division', $a->division)->sum('total_tokens'),
                    'is_active' => $a->is_active,
                ];
            });

        return view('console.org', [
            'agents' => $agents,
        ]);
    }

    public function sendCommand(Request $request, WhatsAppCommandService $commands): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('tasks'), 403);

        $validated = $request->validate([
            'command' => ['required', 'string', 'max:2000'],
        ]);

        $reply = $commands->handleOwnerMessage($validated['command']);

        return back()->with('command_reply', $reply);
    }

    public function decideApproval(Request $request, Approval $approval, ServerActionService $serverActions): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('approvals'), 403);

        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
        ]);

        if ($approval->status !== 'pending') {
            return back()->withErrors(['approval' => "Approval {$approval->approval_code} sudah berstatus {$approval->status}."]);
        }

        if ($validated['decision'] === 'reject') {
            $approval->update(['status' => 'rejected', 'decided_at' => now()]);

            return back()->with('status', "Approval {$approval->approval_code} dibatalkan.");
        }

        $approval->update(['status' => 'approved', 'decided_at' => now()]);

        try {
            $output = $serverActions->executeApproved($approval);

            return back()->with('status', "Approval {$approval->approval_code} dieksekusi: {$output}");
        } catch (\Throwable $e) {
            return back()->withErrors(['approval' => "Gagal eksekusi: {$e->getMessage()}"]);
        }
    }
}
