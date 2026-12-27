<?php

namespace App\Services;

use App\Models\AiModel;
use App\Models\AiProvider;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class ProviderService
{
    public static function templates(): array
    {
        return [
            'openai' => [
                'label' => 'OpenAI',
                'base_url' => 'https://api.openai.com/v1',
                'hint' => 'Standar OpenAI API (GPT-4o, o3, dll)',
            ],
            'google' => [
                'label' => 'Google Gemini',
                'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
                'hint' => 'Google AI Studio / Gemini OpenAI-compatible endpoint',
            ],
            'anthropic' => [
                'label' => 'Anthropic Claude',
                'base_url' => 'https://api.anthropic.com/v1',
                'hint' => 'Anthropic Messages API (x-api-key)',
            ],
            'deepseek' => [
                'label' => 'DeepSeek',
                'base_url' => 'https://api.deepseek.com/v1',
                'hint' => 'DeepSeek API (V4-Pro, V4.1-Flash, R1)',
            ],
            'openrouter' => [
                'label' => 'OpenRouter',
                'base_url' => 'https://openrouter.ai/api/v1',
                'hint' => 'Multi-model gateway via OpenRouter',
            ],
            'custom' => [
                'label' => 'Custom OpenAI-Compatible',
                'base_url' => '',
                'hint' => 'Reseller / vLLM / LiteLLM / endpoint OpenAI-compatible lainnya',
            ],
        ];
    }

    public function validateSafeBaseUrl(string $url): string
    {
        $clean = rtrim(trim($url), '/');
        $parts = parse_url($clean);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('Base URL tidak valid.');
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['https', 'http'], true)) {
            throw new InvalidArgumentException('Base URL harus menggunakan skema https atau http.');
        }

        $host = strtolower($parts['host']);
        if ($host === '169.254.169.254' || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException('Host Base URL tidak diizinkan.');
        }

        return $clean;
    }

    /**
     * Probe provider credentials & load available models BEFORE saving to database.
     */
    public function probeCredentials(string $template, string $baseUrl, string $apiKey): array
    {
        $safeUrl = $this->validateSafeBaseUrl($baseUrl);
        if (trim($apiKey) === '') {
            throw new RuntimeException('API key wajib diisi.');
        }

        $models = $template === 'anthropic'
            ? $this->fetchAnthropicModels($safeUrl, $apiKey)
            : $this->fetchOpenAiCompatModels($safeUrl, $apiKey);

        sort($models);
        $models = array_values(array_unique(array_filter($models)));

        if ($models === []) {
            throw new RuntimeException('Koneksi berhasil, namun tidak ada model yang tersedia pada API key ini.');
        }

        return $models;
    }

    public function loadModels(AiProvider $provider): array
    {
        try {
            $models = $this->probeCredentials($provider->template, $provider->base_url, (string) $provider->api_key);

            $provider->update([
                'available_models' => $models,
                'default_model' => $provider->default_model && in_array($provider->default_model, $models, true)
                    ? $provider->default_model
                    : ($models[0] ?? null),
                'last_tested_at' => now(),
                'last_test_status' => 'ok',
                'last_test_message' => count($models) . ' model berhasil dimuat.',
            ]);

            $this->syncModelsToCatalog($provider, $models);

            return $models;
        } catch (\Throwable $e) {
            $provider->update([
                'last_tested_at' => now(),
                'last_test_status' => 'error',
                'last_test_message' => mb_substr($e->getMessage(), 0, 300),
            ]);

            throw $e;
        }
    }

    public function syncModelsToCatalog(AiProvider $provider, array $models): void
    {
        foreach ($models as $mId) {
            AiModel::firstOrCreate(
                ['provider_id' => $provider->id, 'model_id' => $mId],
                ['display_name' => $mId, 'category' => 'general', 'is_active' => true]
            );
        }
    }

    public function chatWithProvider(
        AiProvider $provider,
        string $model,
        array $messages,
        float $temperature = 0.5,
        bool $jsonMode = false,
        int $timeoutSeconds = 45
    ): array {
        $baseUrl = $this->validateSafeBaseUrl($provider->base_url);
        $apiKey = (string) $provider->api_key;
        $startedAt = hrtime(true);

        if ($provider->template === 'anthropic') {
            return $this->callAnthropic($baseUrl, $apiKey, $model, $messages, $temperature, $startedAt, $timeoutSeconds);
        }

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $temperature,
        ];
        if ($jsonMode) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $response = Http::withToken($apiKey)
            ->timeout($timeoutSeconds)
            ->connectTimeout(10)
            ->post("{$baseUrl}/chat/completions", $payload);

        $durationMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);
        if (! $response->successful()) {
            $errDetail = (string) ($response->json('error.message') ?? mb_substr($response->body(), 0, 250));
            throw new RuntimeException("HTTP {$response->status()}: {$errDetail}");
        }

        $data = $response->json();
        $promptTokens = (int) data_get($data, 'usage.prompt_tokens', 0);
        $completionTokens = (int) data_get($data, 'usage.completion_tokens', 0);

        return [
            'content' => trim((string) data_get($data, 'choices.0.message.content', '')),
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'total_tokens' => $promptTokens + $completionTokens,
            'duration_ms' => $durationMs,
        ];
    }

    private function fetchOpenAiCompatModels(string $baseUrl, string $apiKey): array
    {
        $response = Http::withToken($apiKey)
            ->timeout(15)
            ->connectTimeout(8)
            ->acceptJson()
            ->get("{$baseUrl}/models");

        if (! $response->successful()) {
            $errDetail = (string) ($response->json('error.message') ?? mb_substr($response->body(), 0, 200));
            throw new RuntimeException("Gagal memuat model (HTTP {$response->status()}): {$errDetail}");
        }

        $data = $response->json('data');
        if (! is_array($data)) {
            $data = $response->json('models');
        }

        if (! is_array($data)) {
            throw new RuntimeException('Format daftar model dari provider tidak dikenali.');
        }

        return array_map(fn ($item) => (string) ($item['id'] ?? $item['name'] ?? ''), $data);
    }

    private function fetchAnthropicModels(string $baseUrl, string $apiKey): array
    {
        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
        ])->timeout(15)->connectTimeout(8)->acceptJson()->get("{$baseUrl}/models");

        if (! $response->successful()) {
            $errDetail = (string) ($response->json('error.message') ?? mb_substr($response->body(), 0, 200));
            throw new RuntimeException("Gagal memuat model Anthropic (HTTP {$response->status()}): {$errDetail}");
        }

        $data = $response->json('data') ?? [];

        return array_map(fn ($item) => (string) ($item['id'] ?? ''), $data);
    }

    private function callAnthropic(
        string $baseUrl,
        string $apiKey,
        string $model,
        array $messages,
        float $temperature,
        int $startedAt,
        int $timeoutSeconds
    ): array {
        $system = '';
        $filtered = [];
        foreach ($messages as $msg) {
            if (($msg['role'] ?? '') === 'system') {
                $system .= ($system !== '' ? "\n\n" : '') . ($msg['content'] ?? '');
            } else {
                $filtered[] = ['role' => $msg['role'], 'content' => (string) ($msg['content'] ?? '')];
            }
        }

        $payload = [
            'model' => $model,
            'max_tokens' => 4096,
            'temperature' => $temperature,
            'messages' => $filtered,
        ];
        if ($system !== '') {
            $payload['system'] = $system;
        }

        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
        ])->timeout($timeoutSeconds)->connectTimeout(10)->post("{$baseUrl}/messages", $payload);

        $durationMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);
        if (! $response->successful()) {
            $errDetail = (string) ($response->json('error.message') ?? mb_substr($response->body(), 0, 250));
            throw new RuntimeException("Anthropic HTTP {$response->status()}: {$errDetail}");
        }

        $data = $response->json();
        $promptTokens = (int) data_get($data, 'usage.input_tokens', 0);
        $completionTokens = (int) data_get($data, 'usage.output_tokens', 0);

        return [
            'content' => trim((string) data_get($data, 'content.0.text', '')),
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'total_tokens' => $promptTokens + $completionTokens,
            'duration_ms' => $durationMs,
        ];
    }
}
