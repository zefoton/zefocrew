<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\AiModel;
use App\Models\Task;
use App\Models\TaskRun;
use App\Services\AuditLogService;
use App\Services\GoogleWorkspaceService;
use App\Services\KnowledgeBaseService;
use App\Services\McpService;
use App\Services\ProviderService;
use App\Services\TokenBudgetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AgentsController extends Controller
{
    public function index(GoogleWorkspaceService $google): View
    {
        return view('console.agents', [
            'agents' => Agent::with(['parent', 'aiModel.provider'])->orderBy('sort_order')->orderBy('id')->get(),
            'models' => AiModel::with('provider')->where('is_active', true)->orderBy('display_name')->get(),
            'googleConfigured' => $google->isConfigured(),
        ]);
    }

    public function show(Request $request, Agent $agent, McpService $mcp, GoogleWorkspaceService $google): View
    {
        $agent->load(['parent', 'children', 'aiModel.provider']);
        $mcpServers = $mcp->getServersForAgent($agent);
        $canChat = $request->user()->isAdmin()
            || $request->user()->canEditFeature('playground')
            || $request->user()->canEditAgent($agent);

        return view('console.agents-show', [
            'agent' => $agent,
            'mcpServers' => $mcpServers,
            'runsCount' => TaskRun::where('division', $agent->division)->count(),
            'totalTokens' => (int) TaskRun::where('division', $agent->division)->sum('total_tokens'),
            'canChat' => $canChat,
            'fallbackModel' => AiModel::with('provider')->where('is_active', true)->first(),
            'googleConfigured' => $google->isConfigured(),
        ]);
    }

    /**
     * Ephemeral direct chat with a specific Agent: never persists chat history.
     */
    public function chat(
        Request $request,
        Agent $agent,
        ProviderService $providerService,
        TokenBudgetService $tokenBudget,
        KnowledgeBaseService $kb,
        McpService $mcp
    ): JsonResponse {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->canEditFeature('playground') || $user->canEditAgent($agent), 403);

        if (! $tokenBudget->canUserSpend($user)) {
            return response()->json(['error' => 'Batas penggunaan token harian Anda telah tercapai.'], 429);
        }

        $validated = $request->validate([
            'messages' => ['required', 'array', 'min:1', 'max:30'],
            'messages.*.role' => ['required', 'in:user,assistant'],
            'messages.*.content' => ['required', 'string', 'max:16000'],
        ]);

        $aiModel = ($agent->aiModel && $agent->aiModel->is_active)
            ? $agent->aiModel->load('provider')
            : AiModel::with('provider')->where('is_active', true)->whereHas('provider', fn ($q) => $q->where('is_active', true))->first();

        $provider = $aiModel?->provider;
        if (! $aiModel || ! $provider || ! $provider->is_active) {
            return response()->json(['error' => 'Agent ini belum memiliki model/provider aktif.'], 422);
        }

        $lastUserMsg = collect($validated['messages'])->reverse()->firstWhere('role', 'user')['content'] ?? '';
        $ragContext = $lastUserMsg !== '' ? $kb->formatContext((string) $lastUserMsg, 3) : '';
        $mcpContext = $mcp->summarizeToolsForPrompt($mcp->getServersForAgent($agent));

        $googleContext = '';
        $google = app(GoogleWorkspaceService::class);
        if ($agent->can_access_google && $google->isConfigured()) {
            $gParts = [];
            if (preg_match('/\b(agenda|jadwal|kalender|calendar|meeting|rapat|besok|hari ini)\b/iu', (string) $lastUserMsg)) {
                $evs = $google->getUpcomingEvents(3);
                if (! empty($evs)) {
                    $gParts[] = "Agenda Google Calendar:\n" . collect($evs)->map(fn ($e) => "- {$e['start']}: {$e['summary']}")->implode("\n");
                }
            }
            if (preg_match('/\b(email|gmail|inbox|surat|pesan masuk)\b/iu', (string) $lastUserMsg)) {
                $ems = $google->getRecentEmailsDigest(6);
                if (! empty($ems)) {
                    $gParts[] = "Email Masuk Terbaru:\n" . collect($ems)->map(fn ($e) => "- [{$e['from']}] {$e['subject']}")->implode("\n");
                }
            }
            $googleContext = implode("\n\n", $gParts);
        }

        $systemPrompt = "Kamu adalah {$agent->name}, berperan sebagai {$agent->role_title} (divisi: {$agent->division}).\n"
            . ($agent->system_prompt ? "Instruksi Khususmu:\n{$agent->system_prompt}\n" : '')
            . ($ragContext !== '' ? "\nReferensi Knowledge Base Internal:\n{$ragContext}\n" : '')
            . ($mcpContext !== '' ? "\n{$mcpContext}\n" : '')
            . ($googleContext !== '' ? "\nData Google Pribadi Pemilik:\n{$googleContext}\n" : '');

        $payloadMessages = [['role' => 'system', 'content' => $systemPrompt]];
        foreach ($validated['messages'] as $msg) {
            $payloadMessages[] = ['role' => $msg['role'], 'content' => $msg['content']];
        }

        try {
            $result = $providerService->chatWithProvider(
                $provider,
                $aiModel->model_id,
                $payloadMessages,
                0.5,
                false,
                30
            );

            $task = Task::create([
                'task_number' => 'AG-' . strtoupper(Str::random(5)),
                'command_type' => 'agent_chat',
                'division' => $agent->division,
                'title' => "Chat {$agent->name} (Ephemeral)",
                'prompt' => '[ephemeral]',
                'status' => 'completed',
                'max_steps' => 1,
            ]);

            $tokenBudget->recordRun(
                $task,
                $agent->division,
                $aiModel->model_id,
                (int) $result['prompt_tokens'],
                (int) $result['completion_tokens'],
                (int) $result['duration_ms'],
                'success',
                null,
                $provider->id,
                $user->id
            );

            return response()->json([
                'reply' => $result['content'],
                'prompt_tokens' => $result['prompt_tokens'],
                'completion_tokens' => $result['completion_tokens'],
                'total_tokens' => $result['total_tokens'],
                'duration_ms' => $result['duration_ms'],
                'model' => $aiModel->display_name,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }

    public function store(Request $request, GoogleWorkspaceService $google): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role_title' => ['required', 'string', 'max:160'],
            'division' => ['required', 'in:router,research,ops,custom'],
            'parent_id' => ['nullable', 'integer', 'exists:agents,id'],
            'ai_model_id' => ['nullable', 'integer', 'exists:ai_models,id'],
            'system_prompt' => ['nullable', 'string', 'max:4000'],
            'can_access_google' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug($validated['name']);
        while (Agent::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::random(3);
        }

        Agent::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'role_title' => $validated['role_title'],
            'division' => $validated['division'],
            'parent_id' => $validated['parent_id'] ?? null,
            'ai_model_id' => $validated['ai_model_id'] ?? null,
            'system_prompt' => $validated['system_prompt'] ?? null,
            'sort_order' => Agent::max('sort_order') + 1,
            'is_active' => true,
            'can_access_google' => $google->isConfigured() ? $request->boolean('can_access_google', false) : false,
        ]);

        return back()->with('status', "Agent '{$validated['name']}' berhasil dibuat.");
    }

    public function update(Request $request, Agent $agent, GoogleWorkspaceService $google): RedirectResponse
    {
        abort_unless($request->user()->canEditAgent($agent), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role_title' => ['required', 'string', 'max:160'],
            'division' => ['required', 'in:router,research,ops,custom'],
            'parent_id' => ['nullable', 'integer', 'exists:agents,id'],
            'ai_model_id' => ['nullable', 'integer', 'exists:ai_models,id'],
            'system_prompt' => ['nullable', 'string', 'max:4000'],
            'is_active' => ['required', 'boolean'],
            'can_access_google' => ['nullable', 'boolean'],
        ]);

        if ((int) ($validated['parent_id'] ?? 0) === $agent->id) {
            return back()->withErrors(['agent' => 'Agent tidak bisa menjadi atasan dirinya sendiri.']);
        }

        $validated['can_access_google'] = $google->isConfigured()
            ? $request->boolean('can_access_google')
            : false;

        $agent->update($validated);
        AuditLogService::record('agent_updated', ['agent_id' => $agent->id, 'name' => $agent->name]);

        return back()->with('status', "Agent '{$agent->name}' diperbarui.");
    }

    public function destroy(Request $request, Agent $agent): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $name = $agent->name;
        $id = $agent->id;
        $agent->delete();
        AuditLogService::record('agent_deleted', ['agent_id' => $id, 'name' => $name]);

        return back()->with('status', "Agent '{$name}' dihapus.");
    }

    public function reorder(Request $request): JsonResponse
    {
        abort_unless($request->user()->canEditFeature('org_reorder'), 403);

        $validated = $request->validate([
            'agent_id' => ['required', 'integer', 'exists:agents,id'],
            'parent_id' => ['nullable', 'integer', 'exists:agents,id'],
        ]);

        $agent = Agent::findOrFail($validated['agent_id']);
        $newParentId = $validated['parent_id'] ?? null;

        if ($newParentId === $agent->id) {
            return response()->json(['error' => 'Agent tidak dapat ditempatkan di bawah dirinya sendiri.'], 422);
        }

        // Prevent circular hierarchy
        $cursor = $newParentId ? Agent::find($newParentId) : null;
        while ($cursor) {
            if ($cursor->id === $agent->id) {
                return response()->json(['error' => 'Hierarki melingkar tidak diizinkan.'], 422);
            }
            $cursor = $cursor->parent;
        }

        $agent->update(['parent_id' => $newParentId]);

        return response()->json(['status' => 'ok', 'agent_id' => $agent->id, 'parent_id' => $newParentId]);
    }
}
