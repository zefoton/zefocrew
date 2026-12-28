<?php

namespace App\Jobs;

use App\Exceptions\TokenBudgetExceededException;
use App\Models\Assistant;
use App\Models\Task;
use App\Services\AgentOrchestratorService;
use App\Services\GowaService;
use App\Services\TelegramService;
use App\Services\TokenBudgetService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessAiTaskJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public array $backoff = [15, 60, 180];

    public int $timeout = 180;

    public function __construct(public readonly int $taskId)
    {
    }

    public function handle(
        AgentOrchestratorService $orchestrator,
        TokenBudgetService $tokenBudget,
        GowaService $gowa
    ): void {
        $task = Task::find($this->taskId);
        if (! $task || $task->status === 'cancelled') {
            return;
        }

        if (! $tokenBudget->canSpend()) {
            $task->update([
                'status' => 'failed',
                'result' => 'Tugas dihentikan: batas token harian telah tercapai.',
            ]);
            $gowa->sendToOwner("[{$task->task_number}] Dihentikan karena batas token harian (100%) tercapai.");

            return;
        }

        try {
            if ($task->command_type === 'general') {
                $classification = $orchestrator->classifyFreeText($task, $task->prompt);
                $task->update([
                    'command_type' => $classification['command_type'],
                    'division' => $classification['division'],
                    'title' => $classification['title'],
                ]);
            }

            $completed = $orchestrator->executeTask($task);

            $message = "[{$completed->task_number}] {$completed->title}\n\n{$completed->result}";
            if ($completed->review_notes) {
                $message .= "\n\n---\nCatatan Review: {$completed->review_notes}";
            }

            $this->deliverResult($completed, $message, $gowa);

            if ($tokenBudget->claimDailyWarningIfNeeded()) {
                $gowa->sendToOwner(sprintf(
                    'PERINGATAN TOKEN: Pemakaian token hari ini telah mencapai %.1f%% (%s / %s).',
                    $tokenBudget->getUsagePercent(),
                    number_format($tokenBudget->getDailyUsage()),
                    number_format($tokenBudget->getDailyLimit())
                ));
            }
        } catch (TokenBudgetExceededException $e) {
            $task->update(['status' => 'failed', 'result' => $e->getMessage()]);
            $gowa->sendToOwner("[{$task->task_number}] {$e->getMessage()}");
        } catch (\Throwable $e) {
            if ($this->attempts() >= $this->tries) {
                $task->update(['status' => 'failed', 'result' => 'Gagal diproses: ' . $e->getMessage()]);
                $gowa->sendToOwner("[{$task->task_number}] Gagal setelah 3 percobaan: {$e->getMessage()}");
            }

            throw $e;
        }
    }

    private function deliverResult(Task $task, string $message, GowaService $gowa): void
    {
        if (! empty($task->target_id)) {
            $channel = $task->target_channel ?: 'whatsapp';
            $allowed = true;

            if ($task->assistant_id) {
                $assistant = Assistant::find($task->assistant_id);
                if ($assistant && $assistant->parsedWhitelist() !== []) {
                    $normalizedTarget = strtolower(trim((string) $task->target_id));
                    $allowed = collect($assistant->parsedWhitelist())
                        ->contains(fn ($entry) => strtolower(trim((string) $entry)) === $normalizedTarget);
                }
            }

            if ($allowed) {
                if ($channel === 'telegram') {
                    app(TelegramService::class)->sendMessage($task->target_id, $message, [
                        'task_number' => $task->task_number,
                        'assistant_id' => $task->assistant_id,
                        'group_id' => $task->target_id,
                    ]);
                    return;
                }

                $gowa->sendMessage($task->target_id, $message, [
                    'task_number' => $task->task_number,
                    'assistant_id' => $task->assistant_id,
                    'group_id' => $task->target_id,
                ]);
                return;
            }
        }

        $gowa->sendToOwner($message, ['task_number' => $task->task_number]);
    }
}
