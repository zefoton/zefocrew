<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeDocument;
use App\Services\AuditLogService;
use App\Services\KnowledgeBaseService;
use App\Services\MediaProcessorService;
use App\Services\WebResearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KnowledgeController extends Controller
{
    public function index(Request $request, KnowledgeBaseService $kb): View
    {
        $query = trim((string) $request->query('q', ''));
        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [15, 30, 50, 100], true)) {
            $perPage = 15;
        }

        $docsQuery = KnowledgeDocument::with('creator')->latest();
        $searchHits = [];
        if ($query !== '') {
            $searchHits = $kb->search($query, 5);
        }

        return view('console.knowledge', [
            'documents' => $docsQuery->paginate($perPage)->withQueryString(),
            'searchHits' => $searchHits,
            'query' => $query,
            'perPage' => $perPage,
        ]);
    }

    public function store(Request $request, KnowledgeBaseService $kb, MediaProcessorService $media, WebResearchService $web): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('knowledge'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'source_type' => ['required', 'in:text,markdown,file,url'],
            'content' => ['nullable', 'string', 'max:100000'],
            'url' => ['nullable', 'url', 'max:500'],
            'document_file' => ['nullable', 'file', 'max:20480'],
        ]);

        $finalContent = trim((string) ($validated['content'] ?? ''));
        $sourceType = $validated['source_type'];
        $filename = null;

        if ($sourceType === 'file' && $request->hasFile('document_file')) {
            $file = $request->file('document_file');
            $filename = $file->getClientOriginalName();
            $ext = strtolower((string) $file->getClientOriginalExtension());
            $raw = (string) $file->get();

            if ($ext === 'pdf' || str_contains($raw, '%PDF')) {
                $finalContent = $media->extractPdfText($raw, 80000);
                $sourceType = 'pdf';
            } else {
                $finalContent = $raw;
                $sourceType = $ext === 'md' ? 'markdown' : 'text';
            }
        } elseif ($sourceType === 'url' && ! empty($validated['url'])) {
            try {
                $page = $web->readUrl($validated['url'], 40000);
                $finalContent = $page['content'];
                $filename = $page['url'];
            } catch (\Throwable $e) {
                return back()->withErrors(['knowledge' => 'Gagal membaca URL: ' . $e->getMessage()])->withInput();
            }
        }

        if (trim($finalContent) === '') {
            return back()->withErrors(['knowledge' => 'Konten dokumen kosong atau tidak dapat diekstrak.'])->withInput();
        }

        $doc = $kb->ingestDocument($validated['title'], $finalContent, $sourceType, $filename, $request->user()->id);
        AuditLogService::record('knowledge_ingested', ['document_id' => $doc->id, 'title' => $doc->title, 'chunks' => $doc->chunk_count]);

        return back()->with('status', "Dokumen '{$doc->title}' berhasil diindeks ({$doc->chunk_count} chunks RAG).");
    }

    public function toggle(Request $request, KnowledgeDocument $document): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('knowledge'), 403);

        $document->update(['is_active' => ! $document->is_active]);

        return back()->with('status', "Status dokumen '{$document->title}' diperbarui.");
    }

    public function destroy(Request $request, KnowledgeDocument $document): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('knowledge'), 403);

        $title = $document->title;
        $id = $document->id;
        $document->delete();
        AuditLogService::record('knowledge_deleted', ['document_id' => $id, 'title' => $title]);

        return back()->with('status', "Dokumen '{$title}' dihapus.");
    }
}
