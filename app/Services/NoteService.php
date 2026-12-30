<?php

namespace App\Services;

use App\Models\Note;

class NoteService
{
    /**
     * Normalize checklist items from string lines or array payloads.
     *
     * @param  array<int, mixed>|string|null  $rawItems
     * @return array<int, array{text: string, done: bool}>
     */
    public function normalizeItems(array|string|null $rawItems): array
    {
        if (is_string($rawItems)) {
            $lines = preg_split('/\r\n|\r|\n|;/', $rawItems) ?: [];
            $rawItems = array_map(fn ($line) => ['text' => trim((string) $line), 'done' => false], $lines);
        }

        if (! is_array($rawItems)) {
            return [];
        }

        $normalized = [];
        foreach ($rawItems as $item) {
            if (is_string($item)) {
                $text = trim($item);
                $done = false;
                if (preg_match('/^\[([xX ])\]\s*(.+)$/', $text, $m)) {
                    $done = strtolower($m[1]) === 'x';
                    $text = trim($m[2]);
                }
                if ($text !== '') {
                    $normalized[] = ['text' => mb_substr($text, 0, 500), 'done' => $done];
                }
                continue;
            }

            if (is_array($item)) {
                $text = trim((string) ($item['text'] ?? $item['label'] ?? ''));
                if ($text !== '') {
                    $normalized[] = [
                        'text' => mb_substr($text, 0, 500),
                        'done' => (bool) ($item['done'] ?? $item['checked'] ?? false),
                    ];
                }
            }
        }

        return array_values($normalized);
    }

    public function create(array $data): Note
    {
        $type = ($data['type'] ?? 'note') === 'checklist' ? 'checklist' : 'note';
        $colorRaw = (string) ($data['color'] ?? 'default');
        $color = in_array($colorRaw, Note::COLORS, true) ? $colorRaw : 'default';
        $items = $type === 'checklist' ? $this->normalizeItems($data['items'] ?? $data['content'] ?? []) : null;

        return Note::create([
            'title' => isset($data['title']) && trim((string) $data['title']) !== '' ? mb_substr(trim((string) $data['title']), 0, 180) : null,
            'type' => $type,
            'content' => $type === 'note' ? trim((string) ($data['content'] ?? '')) : null,
            'items' => $items,
            'color' => $color,
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
            'is_archived' => (bool) ($data['is_archived'] ?? false),
            'source' => mb_substr((string) ($data['source'] ?? 'web'), 0, 60),
            'created_by' => $data['created_by'] ?? null,
        ]);
    }

    public function update(Note $note, array $data): Note
    {
        $type = array_key_exists('type', $data)
            ? (($data['type'] === 'checklist') ? 'checklist' : 'note')
            : $note->type;

        $updates = ['type' => $type];

        if (array_key_exists('title', $data)) {
            $title = trim((string) ($data['title'] ?? ''));
            $updates['title'] = $title !== '' ? mb_substr($title, 0, 180) : null;
        }

        if ($type === 'checklist') {
            $updates['content'] = null;
            if (array_key_exists('items', $data)) {
                $updates['items'] = $this->normalizeItems($data['items']);
            } elseif ($note->type !== 'checklist' && array_key_exists('content', $data)) {
                $updates['items'] = $this->normalizeItems($data['content']);
            }
        } else {
            $updates['items'] = null;
            if (array_key_exists('content', $data)) {
                $updates['content'] = trim((string) ($data['content'] ?? ''));
            } elseif ($note->type === 'checklist' && is_array($note->items)) {
                $updates['content'] = collect($note->items)->pluck('text')->implode("\n");
            }
        }

        if (array_key_exists('color', $data) && in_array($data['color'], Note::COLORS, true)) {
            $updates['color'] = $data['color'];
        }
        if (array_key_exists('is_pinned', $data)) {
            $updates['is_pinned'] = (bool) $data['is_pinned'];
        }
        if (array_key_exists('is_archived', $data)) {
            $updates['is_archived'] = (bool) $data['is_archived'];
            if ($updates['is_archived']) {
                $updates['is_pinned'] = false;
            }
        }

        $note->update($updates);

        return $note->fresh();
    }

    public function toggleChecklistItem(Note $note, int $index, ?bool $done = null): Note
    {
        if ($note->type !== 'checklist') {
            return $note;
        }

        $items = $note->items ?? [];
        if (! isset($items[$index])) {
            return $note;
        }

        $items[$index]['done'] = $done ?? ! (bool) ($items[$index]['done'] ?? false);
        $note->update(['items' => array_values($items)]);

        return $note->fresh();
    }

    public function findByIdOrTitle(string $identifier): ?Note
    {
        $clean = trim($identifier);
        if ($clean === '') {
            return null;
        }

        if (preg_match('/^#?(\d+)$/', $clean, $m)) {
            return Note::find((int) $m[1]);
        }

        $needle = mb_strtolower($clean);
        $exact = Note::whereRaw('LOWER(COALESCE(title, \'\')) = ?', [$needle])->orderByDesc('id')->first();
        if ($exact) {
            return $exact;
        }

        return Note::whereRaw('LOWER(COALESCE(title, \'\')) LIKE ?', ['%' . $needle . '%'])->orderByDesc('id')->first();
    }

    public function formatListForChannel(bool $includeArchived = false, ?string $search = null, int $limit = 15): string
    {
        $query = Note::query()
            ->where('is_archived', $includeArchived)
            ->orderByDesc('is_pinned')
            ->orderByDesc('updated_at');

        if ($search !== null && trim($search) !== '') {
            $term = '%' . mb_strtolower(trim($search)) . '%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(COALESCE(title, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(content, \'\')) LIKE ?', [$term]);
            });
        }

        $notes = $query->limit($limit)->get();
        if ($notes->isEmpty()) {
            return $includeArchived ? 'Belum ada catatan di arsip.' : 'Belum ada catatan tersimpan.';
        }

        $lines = [$includeArchived ? 'Arsip Catatan:' : 'Daftar Catatan:'];
        foreach ($notes as $note) {
            $pin = $note->is_pinned ? '[PIN] ' : '';
            $title = $note->displayTitle();
            if ($note->type === 'checklist') {
                $items = $note->items ?? [];
                $doneCount = count(array_filter($items, fn ($i) => ! empty($i['done'])));
                $preview = collect($items)->take(4)->map(fn ($i, $idx) => ($idx + 1) . '. ' . (! empty($i['done']) ? '[x]' : '[ ]') . ' ' . $i['text'])->implode(' | ');
                $lines[] = "- #{$note->id} {$pin}[Checklist {$doneCount}/" . count($items) . "] {$title}" . ($preview !== '' ? "\n  {$preview}" : '');
            } else {
                $body = mb_substr(preg_replace('/\s+/', ' ', (string) $note->content) ?? '', 0, 100);
                $lines[] = "- #{$note->id} {$pin}{$title}" . ($body !== '' ? ": {$body}" : '');
            }
        }

        return implode("\n", $lines);
    }

    public function handleSlashCommand(string $arg, string $source = 'whatsapp'): string
    {
        $trimmed = trim($arg);
        $lower = mb_strtolower($trimmed);

        if ($trimmed === '' || $lower === 'list') {
            return $this->formatListForChannel(false);
        }

        if ($lower === 'arsip') {
            return $this->formatListForChannel(true);
        }

        if (preg_match('/^cari\s+(.+)$/is', $trimmed, $m)) {
            return $this->formatListForChannel(false, trim($m[1]));
        }

        if (preg_match('/^(?:checklist|list-baru)\s+(.+)$/is', $trimmed, $m)) {
            $body = trim($m[1]);
            $title = null;
            $rawItems = $body;
            if (str_contains($body, '|')) {
                [$t, $rest] = explode('|', $body, 2);
                $title = trim($t);
                $rawItems = trim($rest);
            }
            $items = $this->normalizeItems($rawItems);
            if ($items === []) {
                return 'Format: /catatan checklist <judul> | item 1; item 2; item 3';
            }
            $note = $this->create([
                'title' => $title,
                'type' => 'checklist',
                'items' => $items,
                'source' => $source,
            ]);

            return "Checklist #{$note->id} ({$note->displayTitle()}) dibuat dengan " . count($items) . ' item.';
        }

        if (preg_match('/^tambah\s+(.+)$/is', $trimmed, $m)) {
            $body = trim($m[1]);
            $title = null;
            $content = $body;
            if (str_contains($body, '|')) {
                [$t, $rest] = explode('|', $body, 2);
                $title = trim($t);
                $content = trim($rest);
            }
            $note = $this->create([
                'title' => $title,
                'type' => 'note',
                'content' => $content,
                'source' => $source,
            ]);

            return "Catatan #{$note->id} ({$note->displayTitle()}) tersimpan.";
        }

        if (preg_match('/^centang\s+(.+?)\s*(?:\||\s)\s*(\d+)$/is', $trimmed, $m)) {
            $note = $this->findByIdOrTitle(trim($m[1]));
            if (! $note) {
                return "Catatan \"{$m[1]}\" tidak ditemukan.";
            }
            if ($note->type !== 'checklist') {
                return "Catatan #{$note->id} ({$note->displayTitle()}) bukan bertipe checklist.";
            }
            $idx = (int) $m[2] - 1;
            $items = $note->items ?? [];
            if (! isset($items[$idx])) {
                return "Item #{$m[2]} tidak ada pada catatan #{$note->id}.";
            }
            $updated = $this->toggleChecklistItem($note, $idx);
            $state = ! empty($updated->items[$idx]['done']) ? 'SELESAI [x]' : 'BELUM [ ]';

            return "Item #{$m[2]} ({$updated->items[$idx]['text']}) pada #{$note->id} sekarang {$state}.";
        }

        if (preg_match('/^pin\s+(.+)$/is', $trimmed, $m)) {
            $note = $this->findByIdOrTitle(trim($m[1]));
            if (! $note) {
                return "Catatan \"{$m[1]}\" tidak ditemukan.";
            }
            $note->update(['is_pinned' => ! $note->is_pinned, 'is_archived' => false]);

            return "Catatan #{$note->id} ({$note->displayTitle()}) " . ($note->is_pinned ? 'disematkan (PIN).' : 'dilepas sematannya.');
        }

        if (preg_match('/^arsipkan\s+(.+)$/is', $trimmed, $m)) {
            $note = $this->findByIdOrTitle(trim($m[1]));
            if (! $note) {
                return "Catatan \"{$m[1]}\" tidak ditemukan.";
            }
            $archived = ! $note->is_archived;
            $note->update(['is_archived' => $archived, 'is_pinned' => $archived ? false : $note->is_pinned]);

            return "Catatan #{$note->id} ({$note->displayTitle()}) " . ($archived ? 'diarsipkan.' : 'dikembalikan dari arsip.');
        }

        if (preg_match('/^hapus\s+(.+)$/is', $trimmed, $m)) {
            $note = $this->findByIdOrTitle(trim($m[1]));
            if (! $note) {
                return "Catatan \"{$m[1]}\" tidak ditemukan.";
            }
            $id = $note->id;
            $title = $note->displayTitle();
            $note->delete();

            return "Catatan #{$id} ({$title}) dihapus.";
        }

        return "Format /catatan:\n"
            . "- /catatan list | arsip | cari <kata>\n"
            . "- /catatan tambah <judul> | <isi>\n"
            . "- /catatan checklist <judul> | item1; item2\n"
            . "- /catatan centang <id|judul> | <no_item>\n"
            . '- /catatan pin <id|judul> | arsipkan <id|judul> | hapus <id|judul>';
    }
}
