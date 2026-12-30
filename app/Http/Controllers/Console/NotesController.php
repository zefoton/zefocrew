<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Note;
use App\Services\AuditLogService;
use App\Services\NoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotesController extends Controller
{
    public function __construct(
        private readonly NoteService $notes,
    ) {}

    public function index(Request $request): View
    {
        $filter = (string) $request->query('filter', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = Note::query()->orderByDesc('is_pinned')->orderByDesc('updated_at');

        if ($filter === 'archived') {
            $query->where('is_archived', true);
        } else {
            $query->where('is_archived', false);
            if ($filter === 'pinned') {
                $query->where('is_pinned', true);
            } elseif ($filter === 'checklist') {
                $query->where('type', 'checklist');
            }
        }

        if ($search !== '') {
            $term = '%' . mb_strtolower($search) . '%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw("LOWER(COALESCE(title, '')) LIKE ?", [$term])
                    ->orWhereRaw("LOWER(COALESCE(content, '')) LIKE ?", [$term]);
            });
        }

        $allNotes = $query->limit(120)->get();

        return view('console.notes', [
            'pinnedNotes' => $filter === 'archived' ? collect() : $allNotes->where('is_pinned', true)->values(),
            'otherNotes' => $filter === 'archived' ? $allNotes : $allNotes->where('is_pinned', false)->values(),
            'filter' => $filter,
            'search' => $search,
            'counts' => [
                'active' => Note::where('is_archived', false)->count(),
                'pinned' => Note::where('is_archived', false)->where('is_pinned', true)->count(),
                'checklist' => Note::where('is_archived', false)->where('type', 'checklist')->count(),
                'archived' => Note::where('is_archived', true)->count(),
            ],
            'accessOptions' => $this->notes->getAvailableAccessOptions(),
            'globalCreatePerms' => $this->notes->getGlobalCreatePermissions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('notes'), 403);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:180'],
            'type' => ['required', 'in:note,checklist'],
            'content' => ['nullable', 'string', 'max:10000'],
            'items_json' => ['nullable', 'string', 'max:20000'],
            'color' => ['nullable', 'in:' . implode(',', Note::COLORS)],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $items = null;
        if ($validated['type'] === 'checklist') {
            $decoded = json_decode((string) ($validated['items_json'] ?? '[]'), true);
            $items = is_array($decoded) ? $decoded : (string) ($validated['content'] ?? '');
        }

        if (
            trim((string) ($validated['title'] ?? '')) === ''
            && trim((string) ($validated['content'] ?? '')) === ''
            && empty($items)
        ) {
            return back()->withErrors(['note' => 'Catatan tidak boleh kosong.']);
        }

        $note = $this->notes->create([
            'title' => $validated['title'] ?? null,
            'type' => $validated['type'],
            'content' => $validated['content'] ?? null,
            'items' => $items,
            'color' => $validated['color'] ?? 'default',
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
            'source' => 'web',
            'created_by' => $request->user()->id,
        ]);

        AuditLogService::record('note_created', ['note_id' => $note->id, 'type' => $note->type]);

        return back()->with('status', 'Catatan disimpan.');
    }

    public function update(Request $request, Note $note): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('notes'), 403);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:180'],
            'type' => ['required', 'in:note,checklist'],
            'content' => ['nullable', 'string', 'max:10000'],
            'items_json' => ['nullable', 'string', 'max:20000'],
            'color' => ['nullable', 'in:' . implode(',', Note::COLORS)],
            'is_pinned' => ['nullable', 'boolean'],
            'is_archived' => ['nullable', 'boolean'],
        ]);

        $items = null;
        if ($validated['type'] === 'checklist') {
            $decoded = json_decode((string) ($validated['items_json'] ?? '[]'), true);
            $items = is_array($decoded) ? $decoded : (string) ($validated['content'] ?? '');
        }

        $this->notes->update($note, [
            'title' => $validated['title'] ?? null,
            'type' => $validated['type'],
            'content' => $validated['content'] ?? null,
            'items' => $items,
            'color' => $validated['color'] ?? $note->color,
            'is_pinned' => $request->boolean('is_pinned'),
            'is_archived' => $request->boolean('is_archived'),
        ]);

        AuditLogService::record('note_updated', ['note_id' => $note->id]);

        return back()->with('status', 'Catatan diperbarui.');
    }

    public function togglePin(Request $request, Note $note): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('notes'), 403);

        $note->update([
            'is_pinned' => ! $note->is_pinned,
            'is_archived' => false,
        ]);

        return back();
    }

    public function toggleArchive(Request $request, Note $note): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('notes'), 403);

        $archived = ! $note->is_archived;
        $note->update([
            'is_archived' => $archived,
            'is_pinned' => $archived ? false : $note->is_pinned,
        ]);

        return back()->with('status', $archived ? 'Catatan diarsipkan.' : 'Catatan dikembalikan dari arsip.');
    }

    public function toggleCheck(Request $request, Note $note, int $index): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('notes'), 403);

        $updated = $this->notes->toggleChecklistItem($note, $index);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'items' => $updated->items]);
        }

        return back();
    }

    public function destroy(Request $request, Note $note): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('notes'), 403);

        $noteId = $note->id;
        $note->delete();
        AuditLogService::record('note_deleted', ['note_id' => $noteId]);

        return back()->with('status', 'Catatan dihapus.');
    }

    public function updateGlobalPermissions(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('notes'), 403);

        $assistants = (array) $request->input('assistants', []);
        $contacts = (array) $request->input('contacts', []);
        $this->notes->saveGlobalCreatePermissions($assistants, $contacts);

        AuditLogService::record('notes_global_permissions_updated', [
            'assistants' => $assistants,
            'contacts_count' => count($contacts),
        ]);

        return back()->with('status', 'Izin pembuatan catatan diperbarui.');
    }

    public function updateCardPermissions(Request $request, Note $note): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('notes'), 403);

        $normalized = $this->notes->normalizeAccessRules([
            'assistants' => (array) $request->input('assistants', []),
            'contacts' => (array) $request->input('contacts', []),
        ]);

        $note->update(['access_rules' => $normalized]);
        AuditLogService::record('note_permissions_updated', ['note_id' => $note->id]);

        return back()->with('status', "Izin akses catatan #{$note->id} diperbarui.");
    }
}
