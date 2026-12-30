<?php

namespace App\Services;

use App\Exceptions\TokenBudgetExceededException;
use App\Models\Agent;
use App\Models\AiModel;
use App\Models\AiProvider;
use App\Models\AppSetting;
use App\Models\Task;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiClientService
{
    public function __construct(
        private readonly TokenBudgetService $tokenBudget,
        private readonly SecretScrubberService $scrubber,
        private readonly ProviderService $providers,
    ) {}

    public function chat(Task $task, string $division, array $messages, bool $jsonMode = false): string
    {
        if (! $this->tokenBudget->canSpend()) {
            throw new TokenBudgetExceededException(
                sprintf(
                    'Batas token harian tercapai (%s / %s). Tugas baru dihentikan sementara.',
                    number_format($this->tokenBudget->getDailyUsage()),
                    number_format($this->tokenBudget->getDailyLimit())
                )
            );
        }

        $scrubbedMessages = array_map(fn (array $msg) => [
            'role' => $msg['role'],
            'content' => $this->scrubber->scrub((string) ($msg['content'] ?? '')),
        ], $messages);

        $temperature = $division === 'router' ? 0.2 : 0.5;

        // Prefer active Agent model assignment, then fallback to active Provider/Model in Pengaturan
        $resolved = $this->resolveProviderAndModel($division);
        if ($resolved !== null) {
            [$provider, $model] = $resolved;
            $startedAt = hrtime(true);
            try {
                $res = $this->providers->chatWithProvider($provider, $model, $scrubbedMessages, $temperature, $jsonMode);
                $this->tokenBudget->recordRun(
                    $task,
                    $division,
                    $model,
                    $res['prompt_tokens'],
                    $res['completion_tokens'],
                    $res['duration_ms'],
                    'success',
                    null,
                    $provider->id
                );

                return $res['content'];
            } catch (\Throwable $e) {
                $durationMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);
                $this->tokenBudget->recordRun($task, $division, $model, 0, 0, $durationMs, 'failed', mb_substr($e->getMessage(), 0, 300), $provider->id);
                throw new RuntimeException('Provider error: ' . $e->getMessage(), 0, $e);
            }
        }

        // Fallback to .env reseller settings
        $apiKey = (string) config('zefocrew.ai.api_key');
        if ($apiKey === '') {
            throw new RuntimeException('AI Provider belum dikonfigurasi di Pengaturan atau .env.');
        }

        $baseUrl = rtrim((string) config('zefocrew.ai.base_url'), '/');
        $model = (string) config("zefocrew.ai.models.{$division}", config('zefocrew.ai.models.router'));
        $timeout = (int) config('zefocrew.ai.timeout_seconds', 90);

        $payload = [
            'model' => $model,
            'messages' => $scrubbedMessages,
            'temperature' => $temperature,
        ];
        if ($jsonMode) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $startedAt = hrtime(true);

        try {
            $response = Http::withToken($apiKey)
                ->timeout($timeout)
                ->retry(2, 1000, throw: false)
                ->post("{$baseUrl}/chat/completions", $payload);

            $durationMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);

            if (! $response->successful()) {
                $errMsg = "HTTP {$response->status()}: " . mb_substr($response->body(), 0, 300);
                $this->tokenBudget->recordRun($task, $division, $model, 0, 0, $durationMs, 'failed', $errMsg);
                throw new RuntimeException("AI Reseller error: {$errMsg}");
            }

            $data = $response->json();
            $content = (string) data_get($data, 'choices.0.message.content', '');
            $promptTokens = (int) data_get($data, 'usage.prompt_tokens', 0);
            $completionTokens = (int) data_get($data, 'usage.completion_tokens', 0);

            $this->tokenBudget->recordRun($task, $division, $model, $promptTokens, $completionTokens, $durationMs, 'success');

            return trim($content);
        } catch (TokenBudgetExceededException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $durationMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);
            if ($e instanceof RuntimeException && str_starts_with($e->getMessage(), 'AI Reseller error:')) {
                throw $e;
            }
            $this->tokenBudget->recordRun($task, $division, $model, 0, 0, $durationMs, 'failed', mb_substr($e->getMessage(), 0, 300));
            throw new RuntimeException('Koneksi ke AI Reseller gagal: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Resolve an active AiProvider and model_id from the Agents catalog or Pengaturan.
     *
     * @return array{0: AiProvider, 1: string}|null
     */
    private function resolveProviderAndModel(string $division): ?array
    {
        $agent = Agent::with('aiModel.provider')
            ->where('division', $division)
            ->where('is_active', true)
            ->first();

        if ($agent?->aiModel && $agent->aiModel->is_active && $agent->aiModel->provider?->is_active) {
            return [$agent->aiModel->provider, $agent->aiModel->model_id];
        }

        $activeProviders = AiProvider::where('is_active', true)->orderBy('id')->get();
        foreach ($activeProviders as $provider) {
            if (! empty($provider->default_model)) {
                $matchingModel = AiModel::where('provider_id', $provider->id)
                    ->where('model_id', $provider->default_model)
                    ->where('is_active', true)
                    ->first();
                if ($matchingModel) {
                    return [$provider, $matchingModel->model_id];
                }
            }
        }

        $fallbackModel = AiModel::with('provider')
            ->where('is_active', true)
            ->whereHas('provider', fn ($q) => $q->where('is_active', true))
            ->orderBy('id')
            ->first();

        if ($fallbackModel?->provider) {
            return [$fallbackModel->provider, $fallbackModel->model_id];
        }

        $firstProvider = $activeProviders->first();
        if ($firstProvider) {
            $modelId = (string) ($firstProvider->default_model ?: data_get($firstProvider->available_models, '0', ''));
            if ($modelId !== '') {
                return [$firstProvider, $modelId];
            }
        }

        return null;
    }
}
