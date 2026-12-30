<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Assistant;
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
            'owner_sender_id' => $data['owner_sender_id'] ?? null,
            'access_rules' => isset($data['access_rules']) && is_array($data['access_rules']) ? $this->normalizeAccessRules($data['access_rules']) : null,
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

    public function normalizeSenderId(string $channel, ?string $senderId): string
    {
        $raw = trim((string) $senderId);
        if ($raw === '') {
            return '';
        }

        if ($channel === 'telegram') {
            return $raw;
        }

        $base = explode('@', $raw)[0];
        $digits = preg_replace('/\D+/', '', $base) ?? '';
        if ($digits !== '') {
            return str_starts_with($digits, '0') ? '62' . substr($digits, 1) : $digits;
        }

        return strtolower($raw);
    }

    public function makeSenderKey(string $channel, ?string $senderId): string
    {
        $norm = $this->normalizeSenderId($channel, $senderId);

        return $norm !== '' ? strtolower($channel) . ':' . $norm : '';
    }

    public function getAvailableAccessOptions(): array
    {
        $assistants = Assistant::orderBy('name')->get(['id', 'name', 'channel', 'whitelist_targets', 'whitelist_senders', 'is_active']);
        $assistantList = [];
        $contactsMap = [];

        foreach ($assistants as $assistant) {
            $members = array_values(array_unique(array_merge(
                $assistant->parsedSenderWhitelist(),
                array_filter($assistant->parsedWhitelist(), fn (string $t) => ! str_contains($t, '@g.us'))
            )));
            $assistantList[] = [
                'id' => $assistant->id,
                'name' => $assistant->name,
                'channel' => $assistant->channel,
                'is_active' => (bool) $assistant->is_active,
                'member_count' => count($members),
            ];

            foreach ($members as $member) {
                $norm = $this->normalizeSenderId($assistant->channel, $member);
                if ($norm === '') {
                    continue;
                }
                $key = strtolower($assistant->channel) . ':' . $norm;
                if (! isset($contactsMap[$key])) {
                    $contactsMap[$key] = [
                        'key' => $key,
                        'channel' => $assistant->channel,
                        'id' => $norm,
                        'assistants' => [],
                    ];
                }
                if (! in_array($assistant->name, $contactsMap[$key]['assistants'], true)) {
                    $contactsMap[$key]['assistants'][] = $assistant->name;
                }
            }
        }

        return [
            'assistants' => $assistantList,
            'contacts' => array_values($contactsMap),
        ];
    }

    public function getGlobalCreatePermissions(): array
    {
        $raw = AppSetting::getValue('notes_permissions', ['assistants' => [], 'contacts' => []]);
        if (is_string($raw)) {
            $raw = json_decode($raw, true) ?: [];
        }
        $raw = is_array($raw) ? $raw : [];

        return [
            'assistants' => array_values(array_unique(array_map('intval', (array) ($raw['assistants'] ?? [])))),
            'contacts' => array_values(array_unique(array_filter(array_map('strval', (array) ($raw['contacts'] ?? []))))),
        ];
    }

    public function saveGlobalCreatePermissions(array $assistants, array $contacts): void
    {
        AppSetting::setValue('notes_permissions', [
            'assistants' => array_values(array_unique(array_map('intval', $assistants))),
            'contacts' => array_values(array_unique(array_filter(array_map('strval', $contacts)))),
        ]);
    }

    public function normalizeAccessRules(array $raw): array
    {
        $assistants = [];
        foreach ((array) ($raw['assistants'] ?? []) as $aid => $perms) {
            $id = (int) $aid;
            if ($id <= 0 || ! is_array($perms)) {
                continue;
            }
            $edit = ! empty($perms['edit']);
            $delete = ! empty($perms['delete']);
            $view = ! empty($perms['view']) || $edit || $delete;
            if ($view) {
                $assistants[(string) $id] = ['view' => true, 'edit' => $edit, 'delete' => $delete];
            }
        }

        $contacts = [];
        foreach ((array) ($raw['contacts'] ?? []) as $key => $perms) {
            $cleanKey = trim((string) $key);
            if ($cleanKey === '' || ! is_array($perms)) {
                continue;
            }
            $edit = ! empty($perms['edit']);
            $delete = ! empty($perms['delete']);
            $view = ! empty($perms['view']) || $edit || $delete;
            if ($view) {
                $contacts[$cleanKey] = ['view' => true, 'edit' => $edit, 'delete' => $delete];
            }
        }

        return ['assistants' => $assistants, 'contacts' => $contacts];
    }

    public function senderInAssistantWhitelist(Assistant $assistant, string $channel, ?string $senderId): bool
    {
        if (strtolower($assistant->channel) !== strtolower($channel)) {
            return false;
        }
        $normSender = $this->normalizeSenderId($channel, $senderId);
        if ($normSender === '') {
            return false;
        }
        $members = array_merge(
            $assistant->parsedSenderWhitelist(),
            array_filter($assistant->parsedWhitelist(), fn (string $t) => ! str_contains($t, '@g.us'))
        );
        foreach ($members as $entry) {
            if ($this->normalizeSenderId($channel, (string) $entry) === $normSender) {
                return true;
            }
        }

        return false;
    }

    public function canCreateFromChannel(?Assistant $assistant, string $channel, ?string $senderId, bool $isGlobalAllowed): bool
    {
        if ($isGlobalAllowed) {
            return true;
        }

        $perms = $this->getGlobalCreatePermissions();
        $senderKey = $this->makeSenderKey($channel, $senderId);
        if ($senderKey !== '' && in_array($senderKey, $perms['contacts'], true)) {
            return true;
        }

        if ($assistant && in_array((int) $assistant->id, $perms['assistants'], true) && $this->senderInAssistantWhitelist($assistant, $channel, $senderId)) {
            return true;
        }

        return false;
    }

    public function canAccessNote(Note $note, string $ability, ?Assistant $assistant, string $channel, ?string $senderId, bool $isGlobalAllowed): bool
    {
        if ($isGlobalAllowed) {
            return true;
        }

        $senderKey = $this->makeSenderKey($channel, $senderId);
        if ($senderKey === '') {
            return false;
        }

        if ($note->owner_sender_id && hash_equals($note->owner_sender_id, $senderKey)) {
            return true;
        }

        $rules = (array) ($note->access_rules ?? []);
        $checkPerm = function (array $p) use ($ability): bool {
            if ($ability === 'view') {
                return ! empty($p['view']) || ! empty($p['edit']) || ! empty($p['delete']);
            }

            return ! empty($p[$ability]);
        };

        $contactPerm = $rules['contacts'][$senderKey] ?? null;
        if (is_array($contactPerm) && $checkPerm($contactPerm)) {
            return true;
        }

        if ($assistant) {
            $asstPerm = $rules['assistants'][(string) $assistant->id] ?? null;
            if (is_array($asstPerm) && $checkPerm($asstPerm) && $this->senderInAssistantWhitelist($assistant, $channel, $senderId)) {
                return true;
            }
        }

        return false;
    }

    public function formatListForChannel(bool $includeArchived = false, ?string $search = null, int $limit = 15, ?array $accessCtx = null): string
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

        $notes = $query->limit(100)->get();
        if ($accessCtx !== null) {
            $notes = $notes->filter(fn (Note $n) => $this->canAccessNote(
                $n,
                'view',
                $accessCtx['assistant'] ?? null,
                (string) ($accessCtx['channel'] ?? 'whatsapp'),
                $accessCtx['sender_id'] ?? null,
                (bool) ($accessCtx['is_global'] ?? false)
            ));
        }
        $notes = $notes->take($limit)->values();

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

    public function handleSlashCommand(string $arg, string $source = 'whatsapp', ?array $accessCtx = null): string
    {
        $trimmed = trim($arg);
        $lower = mb_strtolower($trimmed);
        $isGlobal = $accessCtx === null ? true : (bool) ($accessCtx['is_global'] ?? false);
        $assistant = $accessCtx['assistant'] ?? null;
        $channel = (string) ($accessCtx['channel'] ?? 'whatsapp');
        $senderId = $accessCtx['sender_id'] ?? null;
        $ownerKey = $senderId ? $this->makeSenderKey($channel, (string) $senderId) : null;

        if ($trimmed === '' || $lower === 'list') {
            return $this->formatListForChannel(false, null, 15, $accessCtx);
        }

        if ($lower === 'arsip') {
            return $this->formatListForChannel(true, null, 15, $accessCtx);
        }

        if (preg_match('/^cari\s+(.+)$/is', $trimmed, $m)) {
            return $this->formatListForChannel(false, trim($m[1]), 15, $accessCtx);
        }

        if (preg_match('/^(?:checklist|list-baru)\s+(.+)$/is', $trimmed, $m)) {
            if (! $this->canCreateFromChannel($assistant, $channel, $senderId, $isGlobal)) {
                return 'Akses ditolak: Anda tidak memiliki izin untuk membuat catatan baru.';
            }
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
                'owner_sender_id' => $ownerKey,
            ]);

            return "Checklist #{$note->id} ({$note->displayTitle()}) dibuat dengan " . count($items) . ' item.';
        }

        if (preg_match('/^tambah\s+(.+)$/is', $trimmed, $m)) {
            if (! $this->canCreateFromChannel($assistant, $channel, $senderId, $isGlobal)) {
                return 'Akses ditolak: Anda tidak memiliki izin untuk membuat catatan baru.';
            }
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
                'owner_sender_id' => $ownerKey,
            ]);

            return "Catatan #{$note->id} ({$note->displayTitle()}) tersimpan.";
        }

        if (preg_match('/^centang\s+(.+?)\s*(?:\||\s)\s*(\d+)$/is', $trimmed, $m)) {
            $note = $this->findByIdOrTitle(trim($m[1]));
            if (! $note || ! $this->canAccessNote($note, 'view', $assistant, $channel, $senderId, $isGlobal)) {
                return "Catatan \"{$m[1]}\" tidak ditemukan.";
            }
            if (! $this->canAccessNote($note, 'edit', $assistant, $channel, $senderId, $isGlobal)) {
                return "Akses ditolak: Anda tidak memiliki izin mengubah catatan #{$note->id}.";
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
            if (! $note || ! $this->canAccessNote($note, 'view', $assistant, $channel, $senderId, $isGlobal)) {
                return "Catatan \"{$m[1]}\" tidak ditemukan.";
            }
            if (! $this->canAccessNote($note, 'edit', $assistant, $channel, $senderId, $isGlobal)) {
                return "Akses ditolak: Anda tidak memiliki izin mengubah catatan #{$note->id}.";
            }
            $note->update(['is_pinned' => ! $note->is_pinned, 'is_archived' => false]);

            return "Catatan #{$note->id} ({$note->displayTitle()}) " . ($note->is_pinned ? 'disematkan (PIN).' : 'dilepas sematannya.');
        }

        if (preg_match('/^arsipkan\s+(.+)$/is', $trimmed, $m)) {
            $note = $this->findByIdOrTitle(trim($m[1]));
            if (! $note || ! $this->canAccessNote($note, 'view', $assistant, $channel, $senderId, $isGlobal)) {
                return "Catatan \"{$m[1]}\" tidak ditemukan.";
            }
            if (! $this->canAccessNote($note, 'edit', $assistant, $channel, $senderId, $isGlobal)) {
                return "Akses ditolak: Anda tidak memiliki izin mengubah catatan #{$note->id}.";
            }
            $archived = ! $note->is_archived;
            $note->update(['is_archived' => $archived, 'is_pinned' => $archived ? false : $note->is_pinned]);

            return "Catatan #{$note->id} ({$note->displayTitle()}) " . ($archived ? 'diarsipkan.' : 'dikembalikan dari arsip.');
        }

        if (preg_match('/^hapus\s+(.+)$/is', $trimmed, $m)) {
            $note = $this->findByIdOrTitle(trim($m[1]));
            if (! $note || ! $this->canAccessNote($note, 'view', $assistant, $channel, $senderId, $isGlobal)) {
                return "Catatan \"{$m[1]}\" tidak ditemukan.";
            }
            if (! $this->canAccessNote($note, 'delete', $assistant, $channel, $senderId, $isGlobal)) {
                return "Akses ditolak: Anda tidak memiliki izin menghapus catatan #{$note->id}.";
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
