<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\AiModel;
use App\Models\AiProvider;
use App\Models\Approval;
use App\Models\Lead;
use App\Models\Memory;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\TaskRun;
use App\Services\ServerActionService;
use App\Services\TokenBudgetService;
use App\Services\WhatsAppCommandService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConsoleController extends Controller
{
    public function index(TokenBudgetService $tokenBudget): View
    {
        return view('console.index', [
            'dailyUsage' => $tokenBudget->getDailyUsage(),
            'dailyLimit' => $tokenBudget->getDailyLimit(),
            'usagePercent' => $tokenBudget->getUsagePercent(),
            'tasks' => Task::with(['reviews', 'runs'])->latest()->limit(8)->get(),
            'approvals' => Approval::where('status', 'pending')->latest()->limit(5)->get(),
            'schedulesCount' => Schedule::where('is_active', true)->count(),
            'providersCount' => AiProvider::where('is_active', true)->count(),
            'modelsCount' => AiModel::where('is_active', true)->count(),
            'agentsCount' => Agent::where('is_active', true)->count(),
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
