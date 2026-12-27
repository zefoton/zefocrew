<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Memory;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemoriesController extends Controller
{
    public function index(Request $request): View
    {
        $category = (string) $request->query('category', 'all');
        $search = trim((string) $request->query('q', ''));
        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [15, 30, 50, 100], true)) {
            $perPage = 15;
        }

        $query = Memory::query()->latest('updated_at');
        if ($category !== 'all' && $category !== '') {
            $query->where('category', $category);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('key', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhere('source', 'like', "%{$search}%");
            });
        }

        return view('console.memories', [
            'memories' => $query->paginate($perPage)->withQueryString(),
            'categories' => ['fact', 'preference', 'decision', 'context'],
            'category' => $category,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('memories'), 403);

        $validated = $request->validate([
            'category' => ['required', 'in:fact,preference,decision,context'],
            'key' => ['required', 'string', 'max:160'],
            'content' => ['required', 'string', 'max:5000'],
            'source' => ['nullable', 'string', 'max:120'],
        ]);

        $memory = Memory::create([
            'category' => $validated['category'],
            'key' => $validated['key'],
            'content' => $validated['content'],
            'source' => ($validated['source'] ?? null) ?: 'console',
        ]);

        AuditLogService::record('memory_created', ['memory_id' => $memory->id, 'key' => $memory->key]);

        return back()->with('status', "Memori '{$memory->key}' ditambahkan.");
    }

    public function update(Request $request, Memory $memory): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('memories'), 403);

        $validated = $request->validate([
            'category' => ['required', 'in:fact,preference,decision,context'],
            'key' => ['required', 'string', 'max:160'],
            'content' => ['required', 'string', 'max:5000'],
            'source' => ['nullable', 'string', 'max:120'],
        ]);

        $memory->update([
            'category' => $validated['category'],
            'key' => $validated['key'],
            'content' => $validated['content'],
            'source' => ($validated['source'] ?? null) ?: $memory->source,
        ]);

        AuditLogService::record('memory_updated', ['memory_id' => $memory->id, 'key' => $memory->key]);

        return back()->with('status', "Memori '{$memory->key}' diperbarui.");
    }

    public function destroy(Request $request, Memory $memory): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('memories'), 403);

        $key = $memory->key;
        $id = $memory->id;
        $memory->delete();

        AuditLogService::record('memory_deleted', ['memory_id' => $id, 'key' => $key]);

        return back()->with('status', "Memori '{$key}' dihapus.");
    }
}
