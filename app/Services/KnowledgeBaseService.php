<?php

namespace App\Services;

use App\Models\AiProvider;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use Illuminate\Support\Facades\Http;

class KnowledgeBaseService
{
    private const VECTOR_DIM = 64;

    public function ingestDocument(
        string $title,
        string $content,
        string $sourceType = 'text',
        ?string $originalFilename = null,
        ?int $userId = null
    ): KnowledgeDocument {
        $cleanContent = trim($content);
        $chunks = $this->splitChunks($cleanContent, 800, 120);

        $doc = KnowledgeDocument::create([
            'title' => $title,
            'source_type' => $sourceType,
            'original_filename' => $originalFilename,
            'content' => $cleanContent,
            'chunk_count' => count($chunks),
            'is_active' => true,
            'created_by' => $userId,
        ]);

        foreach ($chunks as $idx => $chunkText) {
            KnowledgeChunk::create([
                'document_id' => $doc->id,
                'chunk_index' => $idx,
                'content' => $chunkText,
                'embedding' => $this->embed($chunkText),
                'token_estimate' => (int) ceil(mb_strlen($chunkText) / 4),
            ]);
        }

        return $doc;
    }

    public function search(string $query, int $topK = 4): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $chunks = KnowledgeChunk::with('document')
            ->whereHas('document', fn ($q) => $q->where('is_active', true))
            ->get();

        if ($chunks->isEmpty()) {
            return [];
        }

        $queryVec = $this->embed($query);
        $queryTokens = $this->tokenize($query);

        $scored = [];
        foreach ($chunks as $chunk) {
            $vecScore = $this->cosineSimilarity($queryVec, (array) ($chunk->embedding ?? []));
            $kwScore = $this->keywordOverlapScore($queryTokens, $chunk->content);
            $combined = ($vecScore * 0.65) + ($kwScore * 0.35);

            if ($combined > 0.05) {
                $scored[] = [
                    'chunk_id' => $chunk->id,
                    'document_id' => $chunk->document_id,
                    'title' => $chunk->document?->title ?? 'Dokumen',
                    'source_type' => $chunk->document?->source_type ?? 'text',
                    'content' => $chunk->content,
                    'score' => round($combined, 4),
                ];
            }
        }

        usort($scored, fn (array $a, array $b) => $b['score'] <=> $a['score']);

        return array_slice($scored, 0, $topK);
    }

    public function formatContext(string $query, int $topK = 3): string
    {
        $hits = $this->search($query, $topK);
        if (empty($hits)) {
            return '';
        }

        $lines = [];
        foreach ($hits as $h) {
            $lines[] = "[{$h['title']} | skor {$h['score']}]\n{$h['content']}";
        }

        return implode("\n\n---\n\n", $lines);
    }

    public function embed(string $text): array
    {
        $provider = AiProvider::where('is_active', true)->orderBy('id')->first();
        if ($provider && ! app()->runningUnitTests()) {
            try {
                $base = rtrim($provider->base_url, '/');
                $res = Http::timeout(8)
                    ->withToken($provider->api_key)
                    ->post("{$base}/embeddings", [
                        'model' => 'text-embedding-3-small',
                        'input' => mb_substr($text, 0, 2000),
                    ]);

                $vec = $res->json('data.0.embedding');
                if ($res->successful() && is_array($vec) && count($vec) > 0) {
                    return array_map('floatval', $vec);
                }
            } catch (\Throwable) {
                // Fall back to deterministic local hash vector
            }
        }

        return $this->localHashEmbedding($text);
    }

    private function localHashEmbedding(string $text): array
    {
        $vec = array_fill(0, self::VECTOR_DIM, 0.0);
        $tokens = $this->tokenize($text);

        foreach ($tokens as $tok) {
            $h = crc32($tok);
            $idx = abs($h) % self::VECTOR_DIM;
            $vec[$idx] += 1.0;

            // Character 3-grams for fuzzy matching
            $len = mb_strlen($tok);
            for ($i = 0; $i <= $len - 3; $i++) {
                $gram = mb_substr($tok, $i, 3);
                $gIdx = abs(crc32($gram)) % self::VECTOR_DIM;
                $vec[$gIdx] += 0.35;
            }
        }

        $norm = sqrt(array_sum(array_map(fn ($v) => $v * $v, $vec)));
        if ($norm > 0) {
            foreach ($vec as $i => $v) {
                $vec[$i] = round($v / $norm, 6);
            }
        }

        return $vec;
    }

    private function cosineSimilarity(array $a, array $b): float
    {
        $len = min(count($a), count($b));
        if ($len === 0) {
            return 0.0;
        }

        $dot = 0.0;
        $na = 0.0;
        $nb = 0.0;
        for ($i = 0; $i < $len; $i++) {
            $va = (float) $a[$i];
            $vb = (float) $b[$i];
            $dot += $va * $vb;
            $na += $va * $va;
            $nb += $vb * $vb;
        }

        $denom = sqrt($na) * sqrt($nb);

        return $denom > 0 ? max(0.0, $dot / $denom) : 0.0;
    }

    private function keywordOverlapScore(array $queryTokens, string $content): float
    {
        if (empty($queryTokens)) {
            return 0.0;
        }
        $lower = mb_strtolower($content);
        $hits = 0;
        foreach ($queryTokens as $tok) {
            if (str_contains($lower, $tok)) {
                $hits++;
            }
        }

        return $hits / count($queryTokens);
    }

    private function tokenize(string $text): array
    {
        $clean = mb_strtolower($text);
        $parts = preg_split('/[^\p{L}\p{N}]+/u', $clean, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter($parts, fn ($w) => mb_strlen($w) >= 2)));
    }

    private function splitChunks(string $text, int $size = 800, int $overlap = 120): array
    {
        $text = trim(preg_replace('/\r\n?/', "\n", $text) ?? $text);
        if ($text === '') {
            return [];
        }
        if (mb_strlen($text) <= $size) {
            return [$text];
        }

        $chunks = [];
        $offset = 0;
        $total = mb_strlen($text);

        while ($offset < $total) {
            $slice = mb_substr($text, $offset, $size);
            $chunks[] = trim($slice);
            if ($offset + $size >= $total) {
                break;
            }
            $offset += max(100, $size - $overlap);
        }

        return array_values(array_filter($chunks));
    }
}
