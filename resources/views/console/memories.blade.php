@extends('layouts.console')

@section('title', 'Memori Jangka Panjang - ZefoCrew')
@section('page_title', 'Memori Jangka Panjang')

@section('content')
@php
    $canEdit = auth()->user()->canEditFeature('memories');
    $catOpts = ['all' => 'Semua Kategori', 'fact' => 'Fakta', 'preference' => 'Preferensi', 'decision' => 'Keputusan', 'context' => 'Konteks'];
    $formCatOpts = ['fact' => 'Fakta', 'preference' => 'Preferensi', 'decision' => 'Keputusan', 'context' => 'Konteks'];
    $perPageOpts = ['15' => '15 baris', '30' => '30 baris', '50' => '50 baris', '100' => '100 baris'];
@endphp

<div x-data="{ addOpen: false }" class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-[17px] text-white">Memori Jangka Panjang ({{ $memories->total() }})</h2>
            <p class="text-[12px] text-[var(--zf-muted)]">Fakta, preferensi, keputusan, dan konteks Zefoton yang diingat oleh AI.</p>
        </div>
        @if ($canEdit)
            <button type="button" @click="addOpen = true"
                    class="px-5 py-2.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium shadow-[0_0_24px_-6px_rgba(59,91,255,0.7)] transition">
                + Tambah Memori
            </button>
        @endif
    </div>

    @if ($canEdit)
        <!-- Add Memory Popup Modal -->
        <div x-show="addOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
            <div @click.away="addOpen = false" class="w-full max-w-[520px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-5 shadow-2xl">
                <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                    <h3 class="font-display font-bold text-[18px] text-white">Tambah Memori Baru</h3>
                    <button type="button" @click="addOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
                </div>
                <form method="POST" action="{{ route('console.memories.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Kategori</label>
                            <x-zf-select name="category" :options="$formCatOpts" value="fact" />
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Sumber (Opsional)</label>
                            <input type="text" name="source" placeholder="mis. Pemilik / Admin"
                                   class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Kunci / Topik</label>
                        <input type="text" name="key" required placeholder="mis. gaya_bahasa_wa"
                               class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Isi Memori</label>
                        <textarea name="content" rows="3" required placeholder="Isi memori / fakta / preferensi yang harus diingat agen..."
                                  class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addOpen = false" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)]">Batal</button>
                        <button type="submit" class="px-6 py-2 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @else
        <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-4 py-3 text-[13px] text-[var(--zf-muted)]">
            Mode Read-Only: Anda dapat melihat daftar memori, namun tidak memiliki izin untuk menambah, mengubah, atau menghapus.
        </div>
    @endif

<div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <h2 class="font-display font-bold text-[16px] text-white">Daftar Memori Tersimpan</h2>
        <form method="GET" action="{{ route('console.memories') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari kunci atau isi..."
                   class="rounded-[10px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] text-white w-48">
            <div class="w-40"><x-zf-select name="category" :options="$catOpts" :value="$category" :compact="true" /></div>
            <div class="w-32"><x-zf-select name="per_page" :options="$perPageOpts" :value="(string) $perPage" :compact="true" /></div>
            <button type="submit" class="px-4 py-1.5 rounded-full bg-[var(--zf-subtle)] hover:bg-[var(--zf-accent)] border border-[var(--zf-border)] text-[12px] text-white transition">
                Filter
            </button>
        </form>
    </div>

    <div class="space-y-3">
        @forelse ($memories as $mem)
            <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-3" x-data="{ editing: false }">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full bg-[#3B5BFF]/20 text-[#9EB2FF] font-mono text-[10px] uppercase">{{ $mem->category }}</span>
                            <h3 class="font-mono text-[13px] font-semibold text-white">{{ $mem->key }}</h3>
                            @if ($mem->source)
                                <span class="text-[11px] font-mono text-[var(--zf-dim)]">• {{ $mem->source }}</span>
                            @endif
                        </div>
                        <p class="mt-1.5 text-[13px] text-[var(--zf-muted)] whitespace-pre-wrap">{{ $mem->content }}</p>
                    </div>
                    @if ($canEdit)
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="editing = !editing"
                                    class="px-3 py-1 rounded-full bg-[var(--zf-subtle)] border border-[var(--zf-border)] text-[11px] text-white hover:border-[var(--zf-accent)]">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('console.memories.destroy', $mem) }}"
                                  @submit.prevent="zfConfirmSubmit($el, 'Hapus Memori', 'Hapus memori {{ $mem->key }} secara permanen?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1 rounded-full bg-[#EF4444]/20 text-[#FCA5A5] text-[11px]">Hapus</button>
                            </form>
                        </div>
                    @endif
                </div>

                @if ($canEdit)
                    <form x-show="editing" x-cloak method="POST" action="{{ route('console.memories.update', $mem) }}" class="pt-3 border-t border-[var(--zf-border)] grid grid-cols-1 md:grid-cols-12 gap-3">
                        @csrf
                        @method('PATCH')
                        <div class="md:col-span-3"><x-zf-select name="category" :options="$formCatOpts" :value="$mem->category" :compact="true" /></div>
                        <div class="md:col-span-5">
                            <input type="text" name="key" value="{{ $mem->key }}" required class="w-full rounded-[10px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] text-white">
                        </div>
                        <div class="md:col-span-4">
                            <input type="text" name="source" value="{{ $mem->source }}" placeholder="Sumber" class="w-full rounded-[10px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] text-white">
                        </div>
                        <div class="md:col-span-10">
                            <textarea name="content" rows="2" required class="w-full rounded-[10px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] text-white">{{ $mem->content }}</textarea>
                        </div>
                        <div class="md:col-span-2 flex items-end">
                            <button type="submit" class="w-full rounded-full bg-[var(--zf-accent)] text-white text-[12px] py-2">Simpan</button>
                        </div>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-[13px] text-[var(--zf-dim)]">Belum ada memori yang tercatat.</p>
        @endforelse
    </div>

    <div>{{ $memories->links() }}</div>
</div>
</div>
@endsection
