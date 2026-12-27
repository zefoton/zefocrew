<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use App\Models\Task;
use App\Services\ProviderService;
use App\Services\TokenBudgetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PlaygroundController extends Controller
{
    public function index(): View
    {
        $models = AiModel::with('provider')
            ->where('is_active', true)
            ->whereHas('provider', fn ($q) => $q->where('is_active', true))
            ->orderBy('display_name')
            ->get();

        return view('console.playground', [
            'models' => $models,
        ]);
    }

    /**
     * Ephemeral chat endpoint: never persists chat history to the database.
     */
    public function chat(Request $request, ProviderService $providerService, TokenBudgetService $tokenBudget): JsonResponse
    {
        abort_unless($request->user()->canEditFeature('playground'), 403);

        if (! $tokenBudget->canUserSpend($request->user())) {
            return response()->json(['error' => 'Batas penggunaan token harian Anda telah tercapai.'], 429);
        }

        $validated = $request->validate([
            'ai_model_id' => ['required', 'integer', 'exists:ai_models,id'],
            'system_prompt' => ['nullable', 'string', 'max:4000'],
            'temperature' => ['nullable', 'numeric', 'min:0', 'max:2'],
            'messages' => ['required', 'array', 'min:1', 'max:30'],
            'messages.*.role' => ['required', 'in:user,assistant'],
            'messages.*.content' => ['required', 'string', 'max:16000'],
        ]);

        $aiModel = AiModel::with('provider')->where('id', $validated['ai_model_id'])->where('is_active', true)->firstOrFail();
        $provider = $aiModel->provider;
        if (! $provider || ! $provider->is_active) {
            return response()->json(['error' => 'Provider untuk model ini tidak aktif.'], 422);
        }

        $payloadMessages = [];
        if (! empty($validated['system_prompt'])) {
            $payloadMessages[] = ['role' => 'system', 'content' => $validated['system_prompt']];
        }
        foreach ($validated['messages'] as $msg) {
            $payloadMessages[] = ['role' => $msg['role'], 'content' => $msg['content']];
        }

        try {
            $result = $providerService->chatWithProvider(
                $provider,
                $aiModel->model_id,
                $payloadMessages,
                (float) ($validated['temperature'] ?? 0.5),
                false,
                30
            );

            $task = Task::create([
                'task_number' => 'PG-' . strtoupper(Str::random(5)),
                'command_type' => 'playground',
                'division' => 'playground',
                'title' => 'Playground Ephemeral',
                'prompt' => '[ephemeral]',
                'status' => 'completed',
                'max_steps' => 1,
            ]);

            $tokenBudget->recordRun(
                $task,
                'playground',
                $aiModel->model_id,
                (int) $result['prompt_tokens'],
                (int) $result['completion_tokens'],
                (int) $result['duration_ms'],
                'success',
                null,
                $provider->id,
                $request->user()->id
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
}
