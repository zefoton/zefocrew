<?php

namespace App\Services;

use App\Models\AiProvider;
use Illuminate\Support\Facades\Http;

class MediaProcessorService
{
    public function __construct(
        private GowaService $gowa,
        private SecretScrubberService $scrubber
    ) {}

    public function downloadGatewayMedia(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        $settings = $this->gowa->getSettings();
        $baseUrl = rtrim($settings['gowa_base_url'], '/');
        $fullUrl = str_starts_with($url, 'http') ? $url : "{$baseUrl}/" . ltrim($url, '/');

        try {
            $req = Http::timeout(20)->withHeaders([
                'X-Device-Id' => $settings['device_id'] ?: 'zefocrew',
            ]);

            if ($settings['gowa_basic_auth'] !== '') {
                [$user, $pass] = array_pad(explode(':', $settings['gowa_basic_auth'], 2), 2, '');
                $req = $req->withBasicAuth($user, $pass);
            }

            $res = $req->get($fullUrl);

            return $res->successful() ? $res->body() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function extractPdfText(string $binary, int $maxChars = 15000): string
    {
        if ($binary === '' || ! str_contains($binary, '%PDF')) {
            return '';
        }

        $chunks = [];
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/is', $binary, $matches)) {
            foreach ($matches[1] as $rawStream) {
                $decoded = @gzuncompress($rawStream);
                if ($decoded === false) {
                    $decoded = @gzinflate($rawStream);
                }
                $data = $decoded !== false ? $decoded : $rawStream;

                if (preg_match_all('/\(([^()\\\\]*(?:\\\\.[^()\\\\]*)*)\)\s*Tj/s', $data, $tj)) {
                    foreach ($tj[1] as $t) {
                        $chunks[] = $this->unescapePdfString($t);
                    }
                }
                if (preg_match_all('/\[(.*?)\]\s*TJ/s', $data, $tjArr)) {
                    foreach ($tjArr[1] as $arrBody) {
                        if (preg_match_all('/\(([^()\\\\]*(?:\\\\.[^()\\\\]*)*)\)/s', $arrBody, $sub)) {
                            $chunks[] = implode('', array_map(fn ($s) => $this->unescapePdfString($s), $sub[1]));
                        }
                    }
                }
            }
        }

        $text = trim(preg_replace('/\s+/', ' ', implode(' ', $chunks)) ?? '');
        if ($text === '') {
            // Fallback: extract printable ASCII runs if PDF uses uncompressed plain text
            if (preg_match_all('/[A-Za-z0-9.,;:!?\-\/() ]{8,}/', $binary, $ascii)) {
                $text = implode(' ', array_slice($ascii[0], 0, 80));
            }
        }

        return mb_substr($this->scrubber->scrub($text), 0, $maxChars);
    }

    public function transcribeAudio(string $binary, string $filename = 'voice.ogg'): ?string
    {
        $provider = AiProvider::where('is_active', true)->orderBy('id')->first();
        if (! $provider || $binary === '') {
            return null;
        }

        try {
            $base = rtrim($provider->base_url, '/');
            $res = Http::timeout(45)
                ->withToken($provider->api_key)
                ->attach('file', $binary, $filename)
                ->post("{$base}/audio/transcriptions", [
                    'model' => 'whisper-1',
                    'language' => 'id',
                ]);

            if (! $res->successful()) {
                return null;
            }

            $text = trim((string) $res->json('text', ''));

            return $text !== '' ? $this->scrubber->scrub($text) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function describeImage(string $binary, string $mime = 'image/jpeg', string $caption = ''): ?string
    {
        $provider = AiProvider::where('is_active', true)->orderBy('id')->first();
        if (! $provider || $binary === '') {
            return null;
        }

        $model = $provider->default_model ?: config('zefocrew.ai.models.router');
        if (! $model) {
            return null;
        }

        $dataUri = "data:{$mime};base64," . base64_encode($binary);
        $prompt = $caption !== ''
            ? "Jelaskan isi gambar ini dan jawab pesan pengguna: {$caption}"
            : 'Ekstrak seluruh teks dan jelaskan isi gambar ini secara ringkas dalam bahasa Indonesia.';

        try {
            $base = rtrim($provider->base_url, '/');
            $res = Http::timeout(45)
                ->withToken($provider->api_key)
                ->post("{$base}/chat/completions", [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => [
                                ['type' => 'text', 'text' => $prompt],
                                ['type' => 'image_url', 'image_url' => ['url' => $dataUri]],
                            ],
                        ],
                    ],
                    'temperature' => 0.3,
                ]);

            if (! $res->successful()) {
                return null;
            }

            $content = trim((string) $res->json('choices.0.message.content', ''));

            return $content !== '' ? $this->scrubber->scrub($content) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function unescapePdfString(string $str): string
    {
        return str_replace(['\\n', '\\r', '\\t', '\\(', '\\)', '\\\\'], ["\n", ' ', ' ', '(', ')', '\\'], $str);
    }
}
