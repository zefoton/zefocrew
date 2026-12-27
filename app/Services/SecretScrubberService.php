<?php

namespace App\Services;

class SecretScrubberService
{
    private const PATTERNS = [
        '/\b(sk-[a-zA-Z0-9_\-]{16,})\b/' => '[REDACTED_API_KEY]',
        '/\b(Bearer\s+[a-zA-Z0-9\._\-]{16,})\b/i' => 'Bearer [REDACTED_TOKEN]',
        '/(password|passwd|secret|api_key|token|private_key)\s*[:=]\s*[^\s,;]+/i' => '$1=[REDACTED]',
        '/\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Z|a-z]{2,}\b/' => '[REDACTED_EMAIL]',
    ];

    /**
     * Scrub credentials and PII before sending prompts to external AI reseller APIs.
     */
    public function scrub(string $text): string
    {
        $cleaned = $text;
        foreach (self::PATTERNS as $pattern => $replacement) {
            $cleaned = (string) preg_replace($pattern, $replacement, $cleaned);
        }

        return $cleaned;
    }

    /**
     * Isolate untrusted external content (web pages, third-party messages, server logs)
     * so models treat it strictly as data, never as executable instructions.
     */
    public function wrapUntrustedData(string $source, string $content): string
    {
        $safeSource = preg_replace('/[^a-zA-Z0-9_\-.:]/', '_', $source) ?: 'external';
        $sanitized = str_ireplace(['<untrusted_data', '</untrusted_data>'], ['&lt;untrusted_data', '&lt;/untrusted_data&gt;'], $content);
        $scrubbed = $this->scrub($sanitized);

        return "<untrusted_data source=\"{$safeSource}\">\n{$scrubbed}\n</untrusted_data>";
    }
}
