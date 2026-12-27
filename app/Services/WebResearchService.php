<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class WebResearchService
{
    public function __construct(
        private SecretScrubberService $scrubber
    ) {}

    public function search(string $query, int $limit = 5): array
    {
        $cleanQuery = $this->simplifySearchQuery($query);
        if ($cleanQuery === '') {
            return [];
        }

        $results = $this->searchDuckDuckGo($cleanQuery, $limit);
        if (! empty($results)) {
            return $results;
        }

        if (! app()->runningUnitTests()) {
            return $this->searchViaPlaywrightMcp($cleanQuery, $limit);
        }

        return [];
    }

    public function simplifySearchQuery(string $query): string
    {
        $q = trim((string) preg_replace('/@\S+/u', '', $query));
        $q = preg_replace('/\b(coba|kamu|tolong|carikan|cari|berita|tentang|di\s*internet|diinternet|lalu|dan|sertakan|sumbernya|sumber|linknya|link|dong|ya|please)\b/iu', ' ', $q) ?? $q;
        $q = trim(preg_replace('/\s+/', ' ', $q) ?? $q, " ,.?!:\t\n\r");

        return $q !== '' ? mb_substr($q, 0, 140) : trim($query);
    }

    private function searchViaPlaywrightMcp(string $query, int $limit): array
    {
        try {
            $srv = \App\Models\McpServer::where('slug', 'playwright-browser-mcp')->where('is_active', true)->first();
            if (! $srv) {
                return [];
            }

            $mcp = app(McpService::class);
            $encoded = urlencode($query);
            $nav = $mcp->callTool($srv, 'browser_navigate', ['url' => "https://www.bing.com/search?q={$encoded}"]);
            $snap = $mcp->callTool($srv, 'browser_snapshot', [], $nav['session_id'] ?? null);
            $text = collect($snap['result']['content'] ?? [])->pluck('text')->implode("\n");

            if (trim($text) === '') {
                return [];
            }

            // Extract result links + titles from Playwright accessibility snapshot
            $results = [];
            if (preg_match_all('/- link "([^"]+)"[^\n]*\n\s+- \/url: (https?:\/\/[^\s]+)/i', $text, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $m) {
                    $title = trim($m[1]);
                    $url = trim($m[2]);
                    if (str_contains($url, 'bing.com') || str_contains($url, 'microsoft.com') || str_contains($url, 'go.microsoft')) {
                        continue;
                    }
                    $results[] = [
                        'title' => $title,
                        'url' => $url,
                        'snippet' => '',
                    ];
                    if (count($results) >= $limit) {
                        break;
                    }
                }
            }

            if (empty($results)) {
                $results[] = [
                    'title' => "Hasil Pencarian Browser: {$query}",
                    'url' => "https://www.bing.com/search?q={$encoded}",
                    'snippet' => mb_substr($text, 0, 2500),
                ];
            }

            return $results;
        } catch (\Throwable) {
            return [];
        }
    }

    private function searchDuckDuckGo(string $query, int $limit): array
    {

        try {
            $res = Http::timeout(10)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
                    'Accept-Language' => 'id-ID,id;q=0.9,en-US;q=0.8',
                ])
                ->get('https://html.duckduckgo.com/html/', ['q' => $query]);

            if (! $res->successful()) {
                return [];
            }

            $html = (string) $res->body();
            $results = [];

            if (preg_match_all('/<a[^>]+class="result__a"[^>]+href="([^"]+)"[^>]*>(.*?)<\/a>/is', $html, $matches, PREG_SET_ORDER)) {
                preg_match_all('/<a[^>]+class="result__snippet"[^>]*>(.*?)<\/a>|<div[^>]+class="result__snippet"[^>]*>(.*?)<\/div>/is', $html, $snippets);

                foreach ($matches as $idx => $m) {
                    if (count($results) >= $limit) {
                        break;
                    }
                    $rawHref = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
                    $url = $this->extractTargetUrl($rawHref);
                    $title = trim(strip_tags(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5)));
                    $snippetRaw = $snippets[1][$idx] ?? $snippets[2][$idx] ?? '';
                    $snippet = trim(strip_tags(html_entity_decode((string) $snippetRaw, ENT_QUOTES | ENT_HTML5)));

                    if ($url !== '' && $title !== '') {
                        $results[] = [
                            'title' => $title,
                            'url' => $url,
                            'snippet' => $snippet,
                        ];
                    }
                }
            }

            return $results;
        } catch (\Throwable) {
            return [];
        }
    }

    public function readUrl(string $url, int $maxChars = 6000): array
    {
        $safeUrl = $this->validatePublicUrl($url);

        $res = Http::timeout(15)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; ZefoCrewReader/1.0)'])
            ->get($safeUrl);

        if (! $res->successful()) {
            throw new RuntimeException("Gagal membaca URL (HTTP {$res->status()}).");
        }

        $body = (string) $res->body();
        $title = '';
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $body, $tm)) {
            $title = trim(html_entity_decode(strip_tags($tm[1]), ENT_QUOTES | ENT_HTML5));
        }

        $clean = preg_replace('/<(script|style|noscript|svg|nav|footer|header)[^>]*>.*?<\/\1>/is', ' ', $body) ?? $body;
        $clean = strip_tags($clean);
        $clean = html_entity_decode($clean, ENT_QUOTES | ENT_HTML5);
        $clean = preg_replace('/\s+/', ' ', $clean) ?? $clean;
        $clean = mb_substr(trim($clean), 0, $maxChars);

        return [
            'url' => $safeUrl,
            'title' => $title ?: $safeUrl,
            'content' => $clean,
            'wrapped' => $this->scrubber->wrapUntrustedData("web:{$safeUrl}", $clean),
        ];
    }

    public function validatePublicUrl(string $url): string
    {
        $url = trim($url);
        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new RuntimeException('URL tidak valid.');
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException('Hanya protokol http/https yang diizinkan.');
        }

        $host = strtolower($parts['host']);
        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0', '169.254.169.254'], true)
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')) {
            throw new RuntimeException('Akses ke host internal/lokal ditolak.');
        }

        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        if ($ip !== $host && filter_var($ip, FILTER_VALIDATE_IP)) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('Akses ke IP privat atau reserved ditolak.');
            }
        } elseif (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('Akses ke IP privat atau reserved ditolak.');
            }
        }

        return $url;
    }

    private function extractTargetUrl(string $href): string
    {
        if (str_contains($href, 'uddg=')) {
            parse_str((string) parse_url($href, PHP_URL_QUERY), $q);
            if (! empty($q['uddg'])) {
                return (string) $q['uddg'];
            }
        }

        return str_starts_with($href, 'http') ? $href : '';
    }
}
