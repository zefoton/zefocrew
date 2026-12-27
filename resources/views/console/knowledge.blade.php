@extends('layouts.console')

@section('title', 'Knowledge Base (RAG) - ZefoCrew')
@section('page_title', 'Knowledge Base & Dokumen RAG')

@section('content')
@php
    $canEdit = auth()->user()->canEditFeature('knowledge');
    $sourceOpts = ['text' => 'Teks / SOP', 'markdown' => 'Markdown', 'file' => 'Upload File (.pdf / .txt / .md)', 'url' => 'Ambil dari URL Publik'];
    $perPageOpts = ['15' => '15 baris', '30' => '30 baris', '50' => '50 baris', '100' => '100 baris'];
@endphp

<!-- RAG Semantic Search Tester -->
<div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-[16px] text-white">Uji Pencarian Knowledge Base (RAG)</h2>
            <p class="text-[12px] text-[var(--zf-muted)]">Asisten dan perintah `/riset` / `/cari` otomatis mengambil potongan dokumen paling relevan dari sini.</p>
        </div>
        <form method="GET" action="{{ route('console.knowledge') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $query }}" placeholder="Tanyakan atau cari topik..."
                   class="rounded-[10px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2 text-[13px] text-white w-64">
            <div class="w-32"><x-zf-select name="per_page" :options="$perPageOpts" :value="(string) $perPage" :compact="true" /></div>
            <button type="submit" class="px-5 py-2 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[12px] font-medium transition">
                Cari RAG
            </button>
        </form>
    </div>

    @if ($query !== '')
        <div class="space-y-2.5 pt-2 border-t border-[var(--zf-divider)]">
            <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Hasil Retrieval untuk "{{ $query }}" ({{ count($searchHits) }})</p>
            @forelse ($searchHits as $hit)
                <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3.5 space-y-1">
                    <div class="flex items-center justify-between text-[11px] font-mono">
                        <span class="text-[#9EB2FF]">{{ $hit['title'] }} ({{ strtoupper($hit['source_type']) }})</span>
                        <span class="text-[#00B67A]">Skor: {{ $hit['score'] }}</span>
                    </div>
                    <p class="text-[13px] text-[var(--zf-muted)] whitespace-pre-wrap">{{ $hit['content'] }}</p>
                </div>
            @empty
                <p class="text-[13px] text-[var(--zf-dim)]">Tidak ditemukan chunk dokumen yang cocok.</p>
            @endforelse
        </div>
    @endif
</div>

@if ($canEdit)
<div x-data="{ addDocOpen: false, src: 'text' }"
     @zf-change.window="if ($event.detail.name === 'source_type') src = $event.detail.value">
    <div class="flex justify-end">
        <button type="button" @click="addDocOpen = true"
                class="px-5 py-2.5 rounded-full bg-[#00B67A] hover:bg-[#009E69] text-white text-[13px] font-semibold shadow-[0_0_24px_-6px_rgba(0,182,122,0.6)] transition">
            + Tambah Dokumen RAG
        </button>
    </div>

    <!-- Add Document Popup Modal -->
    <div x-show="addDocOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
        <div @click.away="addDocOpen = false" class="w-full max-w-[560px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-5 shadow-2xl">
            <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                <h3 class="font-display font-bold text-[18px] text-white">Tambah Dokumen Knowledge Base</h3>
                <button type="button" @click="addDocOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
            </div>
            <form method="POST" action="{{ route('console.knowledge.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Judul Dokumen</label>
                        <input type="text" name="title" required placeholder="mis. SOP Layanan Zefoton"
                               class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Sumber</label>
                        <x-zf-select name="source_type" :options="$sourceOpts" value="text" />
                    </div>
                </div>

                <div x-show="src === 'file'" x-cloak class="rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] p-4">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)] mb-2">Upload File (.pdf, .txt, .md, .csv maks 20 MB)</label>
                    <input type="file" name="document_file" accept=".pdf,.txt,.md,.csv"
                           class="text-[12px] text-[var(--zf-muted)] file:mr-3 file:rounded-full file:border-0 file:bg-[var(--zf-surface)] file:px-4 file:py-1.5 file:text-[12px] file:text-white">
                </div>

                <div x-show="src === 'url'" x-cloak class="space-y-1.5">
                    <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">URL Publik</label>
                    <input type="url" name="url" placeholder="https://contoh.com/dokumentasi"
                           class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                </div>

                <div x-show="src === 'text' || src === 'markdown'" class="space-y-1.5">
                    <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Isi Dokumen</label>
                    <textarea name="content" rows="5" placeholder="Tempel teks SOP, FAQ, profil bisnis, atau materi produk di sini..."
                              class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addDocOpen = false" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)]">Batal</button>
                    <button type="submit" class="px-6 py-2 rounded-full bg-[#00B67A] hover:bg-[#009E69] text-white text-[13px] font-semibold">Indeks RAG</button>
                </div>
            </form>
        </div>
    </div>
</div>
@else
<div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-4 py-3 text-[13px] text-[var(--zf-muted)]">
    Mode Read-Only: Anda dapat mencari dan membaca Knowledge Base, namun tidak memiliki izin menambah atau menghapus dokumen.
</div>
@endif

<div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
    <h2 class="font-display font-bold text-[16px] text-white">Dokumen Terindeks ({{ $documents->total() }})</h2>
    <div class="space-y-3">
        @forelse ($documents as $doc)
            <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full bg-[#3B5BFF]/20 text-[#9EB2FF] font-mono text-[10px] uppercase">{{ $doc->source_type }}</span>
                        <h3 class="font-medium text-[14px] text-white">{{ $doc->title }}</h3>
                        <span class="px-2 py-0.5 rounded-full font-mono text-[10px] {{ $doc->is_active ? 'bg-[#00B67A]/15 text-[#00B67A]' : 'bg-[#6E737D]/20 text-[var(--zf-dim)]' }}">
                            {{ $doc->is_active ? 'AKTIF' : 'NONAKTIF' }}
                        </span>
                    </div>
                    <p class="mt-1 text-[11px] font-mono text-[var(--zf-dim)]">
                        {{ $doc->chunk_count }} chunks • {{ number_format(mb_strlen($doc->content)) }} karakter
                        @if ($doc->original_filename) • {{ $doc->original_filename }} @endif
                    </p>
                </div>

                @if ($canEdit)
                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('console.knowledge.toggle', $doc) }}">
                            @csrf
                            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[12px] text-white hover:border-[var(--zf-accent)]">
                                {{ $doc->is_active ? 'Matikan' : 'Aktifkan' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('console.knowledge.destroy', $doc) }}"
                              @submit.prevent="zfConfirmSubmit($el, 'Hapus Dokumen', 'Hapus dokumen {{ $doc->title }} dan seluruh chunk RAG-nya?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#EF4444]/20 text-[#FCA5A5] text-[12px]">Hapus</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <p class="text-[13px] text-[var(--zf-dim)]">Belum ada dokumen di Knowledge Base.</p>
        @endforelse
    </div>
    <div>{{ $documents->links() }}</div>
</div>
@endsection
