@extends('layouts.console')

@section('title', 'Catatan - ZefoCrew')
@section('page_title', 'Catatan')

@section('content')
@php
    $canEdit = auth()->user()->canEditFeature('notes');
    $colorStyles = [
        'default' => ['bg' => 'bg-[var(--zf-surface)]', 'border' => 'border-[var(--zf-border)]', 'dot' => 'bg-slate-400', 'label' => 'Default'],
        'amber' => ['bg' => 'bg-amber-500/10', 'border' => 'border-amber-500/35', 'dot' => 'bg-amber-400', 'label' => 'Kuning'],
        'emerald' => ['bg' => 'bg-emerald-500/10', 'border' => 'border-emerald-500/35', 'dot' => 'bg-emerald-400', 'label' => 'Hijau'],
        'sky' => ['bg' => 'bg-sky-500/10', 'border' => 'border-sky-500/35', 'dot' => 'bg-sky-400', 'label' => 'Biru'],
        'indigo' => ['bg' => 'bg-indigo-500/10', 'border' => 'border-indigo-500/35', 'dot' => 'bg-indigo-400', 'label' => 'Indigo'],
        'rose' => ['bg' => 'bg-rose-500/10', 'border' => 'border-rose-500/35', 'dot' => 'bg-rose-400', 'label' => 'Merah'],
    ];
    $csrf = csrf_token();
@endphp

<div x-data="notesBoard()" class="space-y-6">
    <!-- Top Search & Filter Bar -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach ([
                ['key' => 'all', 'label' => 'Semua', 'count' => $counts['active']],
                ['key' => 'pinned', 'label' => 'Disematkan', 'count' => $counts['pinned']],
                ['key' => 'checklist', 'label' => 'Checklist', 'count' => $counts['checklist']],
                ['key' => 'archived', 'label' => 'Arsip', 'count' => $counts['archived']],
            ] as $tab)
                <a href="{{ route('console.notes', array_filter(['filter' => $tab['key'], 'q' => $search])) }}"
                   class="px-3.5 py-1.5 rounded-full text-[12px] font-medium border transition {{ $filter === $tab['key'] ? 'bg-[var(--zf-accent)] border-[var(--zf-accent)] text-white' : 'bg-[var(--zf-surface)] border-[var(--zf-border)] text-[var(--zf-muted)] hover:text-white' }}">
                    {{ $tab['label'] }} <span class="opacity-70 font-mono text-[11px]">({{ $tab['count'] }})</span>
                </a>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
            <form method="GET" action="{{ route('console.notes') }}" class="flex items-center gap-2 flex-1 lg:flex-initial">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <div class="relative flex-1 lg:w-64">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari catatan atau checklist..."
                           class="w-full rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] pl-4 pr-9 py-2 text-[13px] text-white placeholder-[var(--zf-dim)] focus:outline-none focus:border-[var(--zf-accent)]">
                    @if ($search !== '')
                        <a href="{{ route('console.notes', ['filter' => $filter]) }}"
                           class="absolute right-3 top-1/2 -translate-y-1/2 text-[var(--zf-dim)] hover:text-white text-[12px]">✕</a>
                    @endif
                </div>
                <button type="submit" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)] hover:text-white">
                    Cari
                </button>
            </form>
            @if ($canEdit)
                <button type="button" @click="globalPermOpen = true"
                        title="Pengaturan izin pembuatan catatan dari Assistant/WhatsApp"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)] hover:text-white transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Izin Buat</span>
                </button>
            @endif
        </div>
    </div>

    @if (! $canEdit)
        <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-4 py-3 text-[13px] text-[var(--zf-muted)]">
            Mode Read-Only: Anda dapat melihat catatan, namun tidak memiliki izin untuk membuat atau mengubahnya.
        </div>
    @endif

    @if ($canEdit && $filter !== 'archived')
        <!-- Google Keep-style Quick Composer -->
        <div class="max-w-[640px] mx-auto">
            <div class="rounded-[18px] border shadow-lg transition-colors"
                 :class="composerCardClass()">
                <!-- Collapsed bar -->
                <div x-show="!composerOpen" class="flex items-center justify-between px-4 py-3 gap-3">
                    <button type="button" @click="openComposer('note')" class="flex-1 text-left text-[14px] text-[var(--zf-muted)] hover:text-white">
                        Tulis catatan...
                    </button>
                    <button type="button" @click="openComposer('checklist')"
                            title="Buat daftar centang (Checklist)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)] hover:text-white">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2m-6 9l2 2 4-4" />
                        </svg>
                        <span>List</span>
                    </button>
                </div>

                <!-- Expanded composer -->
                <form x-show="composerOpen" method="POST" action="{{ route('console.notes.store') }}" class="p-4 space-y-3" style="display: none;">
                    @csrf
                    <input type="hidden" name="type" :value="newNote.type">
                    <input type="hidden" name="color" :value="newNote.color">
                    <input type="hidden" name="is_pinned" :value="newNote.is_pinned ? 1 : 0">
                    <input type="hidden" name="items_json" :value="JSON.stringify(newNote.items)">

                    <div class="flex items-center justify-between gap-2">
                        <input type="text" name="title" x-model="newNote.title" placeholder="Judul"
                               class="w-full bg-transparent text-[15px] font-semibold text-white placeholder-[var(--zf-dim)] focus:outline-none">
                        <button type="button" @click="newNote.is_pinned = !newNote.is_pinned"
                                :class="newNote.is_pinned ? 'text-amber-300 bg-amber-500/15 border-amber-500/40' : 'text-[var(--zf-dim)] border-transparent hover:text-white'"
                                class="p-1.5 rounded-full border transition shrink-0" title="Sematkan catatan">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.966a1 1 0 00.95.69h4.17c.969 0 1.371 1.24.588 1.81l-3.374 2.452a1 1 0 00-.364 1.118l1.286 3.966c.3.921-.755 1.688-1.539 1.118l-3.374-2.452a1 1 0 00-1.175 0l-3.374 2.452c-.784.57-1.838-.197-1.539-1.118l1.286-3.966a1 1 0 00-.364-1.118L2.055 9.393c-.783-.57-.38-1.81.588-1.81h4.17a1 1 0 00.95-.69l1.286-3.966z"/>
                            </svg>
                        </button>
                    </div>

                    <div x-show="newNote.type === 'note'">
                        <textarea name="content" x-model="newNote.content" rows="3" placeholder="Tulis catatan..."
                                  class="w-full bg-transparent text-[13px] text-[var(--zf-text)] placeholder-[var(--zf-dim)] focus:outline-none resize-y"></textarea>
                    </div>

                    <div x-show="newNote.type === 'checklist'" class="space-y-2" data-checklist-box>
                        <template x-for="(item, idx) in newNote.items" :key="idx">
                            <div class="flex items-center gap-2">
                                <input type="checkbox" x-model="item.done" class="rounded border-[var(--zf-border)] bg-[var(--zf-canvas)] text-[var(--zf-accent)]">
                                <input type="text" data-check-item x-model="item.text" @keydown.enter.prevent="addNewItem(idx, $el)"
                                       placeholder="Item daftar..."
                                       class="flex-1 bg-transparent text-[13px] text-white placeholder-[var(--zf-dim)] focus:outline-none border-b border-transparent focus:border-[var(--zf-border)] py-0.5"
                                       :class="item.done ? 'line-through opacity-60' : ''">
                                <button type="button" @click="newNote.items.splice(idx, 1)" class="text-[var(--zf-dim)] hover:text-rose-400 text-[12px] px-1">✕</button>
                            </div>
                        </template>
                        <button type="button" @click="addNewItem(null, $el)" class="text-[12px] text-[var(--zf-accent)] hover:underline">+ Tambah item</button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/10">
                        <div class="flex items-center gap-2">
                            <button type="button" @click="toggleComposerType()"
                                    class="px-2.5 py-1 rounded-full bg-black/25 text-[11px] text-[var(--zf-muted)] hover:text-white">
                                <span x-text="newNote.type === 'checklist' ? 'Ubah ke Teks' : 'Ubah ke List'"></span>
                            </button>
                            <div class="flex items-center gap-1.5">
                                @foreach ($colorStyles as $cKey => $cMeta)
                                    <button type="button" @click="newNote.color = '{{ $cKey }}'"
                                            title="{{ $cMeta['label'] }}"
                                            class="w-4 h-4 rounded-full {{ $cMeta['dot'] }} transition ring-offset-2 ring-offset-[var(--zf-surface)]"
                                            :class="newNote.color === '{{ $cKey }}' ? 'ring-2 ring-white scale-110' : 'opacity-65 hover:opacity-100'"></button>
                                @endforeach
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="composerOpen = false" class="px-3.5 py-1.5 rounded-full text-[12px] text-[var(--zf-muted)] hover:text-white">Tutup</button>
                            <button type="submit" class="px-4 py-1.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[12px] font-medium">Simpan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($pinnedNotes->isEmpty() && $otherNotes->isEmpty())
        <div class="rounded-[18px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-10 text-center space-y-2">
            <p class="text-[14px] text-white font-medium">Belum ada catatan</p>
            <p class="text-[12px] text-[var(--zf-muted)]">Buat catatan atau daftar centang di atas, atau kirim perintah <code class="font-mono text-[var(--zf-accent)]">/catatan</code> lewat WhatsApp whitelist global.</p>
        </div>
    @endif

    <!-- Pinned Notes -->
    @if ($pinnedNotes->isNotEmpty())
        <div class="space-y-2.5">
            <h3 class="text-[11px] font-mono uppercase tracking-[0.14em] text-[var(--zf-dim)] px-1">Disematkan</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 items-start">
                @foreach ($pinnedNotes as $note)
                    @include('console.partials.note-card', ['note' => $note, 'colorStyles' => $colorStyles, 'canEdit' => $canEdit, 'csrf' => $csrf])
                @endforeach
            </div>
        </div>
    @endif

    <!-- Other / Archived Notes -->
    @if ($otherNotes->isNotEmpty())
        <div class="space-y-2.5">
            @if ($pinnedNotes->isNotEmpty())
                <h3 class="text-[11px] font-mono uppercase tracking-[0.14em] text-[var(--zf-dim)] px-1">Lainnya</h3>
            @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 items-start">
                @foreach ($otherNotes as $note)
                    @include('console.partials.note-card', ['note' => $note, 'colorStyles' => $colorStyles, 'canEdit' => $canEdit, 'csrf' => $csrf])
                @endforeach
            </div>
        </div>
    @endif

    @if ($canEdit)
        <!-- Edit Note Modal -->
        <div x-show="editOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
            <div @click.away="editOpen = false" class="w-full max-w-[560px] rounded-[20px] border p-5 space-y-4 shadow-2xl" :class="editCardClass()">
                <form method="POST" :action="editAction()" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="type" :value="editNote.type">
                    <input type="hidden" name="color" :value="editNote.color">
                    <input type="hidden" name="is_pinned" :value="editNote.is_pinned ? 1 : 0">
                    <input type="hidden" name="is_archived" :value="editNote.is_archived ? 1 : 0">
                    <input type="hidden" name="items_json" :value="JSON.stringify(editNote.items)">

                    <div class="flex items-center justify-between gap-2">
                        <input type="text" name="title" x-model="editNote.title" placeholder="Judul"
                               class="w-full bg-transparent text-[17px] font-display font-bold text-white placeholder-[var(--zf-dim)] focus:outline-none">
                        <button type="button" @click="editNote.is_pinned = !editNote.is_pinned; editNote.is_archived = false"
                                :class="editNote.is_pinned ? 'text-amber-300 bg-amber-500/15 border-amber-500/40' : 'text-[var(--zf-dim)] border-transparent hover:text-white'"
                                class="p-1.5 rounded-full border transition shrink-0" title="Sematkan">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.966a1 1 0 00.95.69h4.17c.969 0 1.371 1.24.588 1.81l-3.374 2.452a1 1 0 00-.364 1.118l1.286 3.966c.3.921-.755 1.688-1.539 1.118l-3.374-2.452a1 1 0 00-1.175 0l-3.374 2.452c-.784.57-1.838-.197-1.539-1.118l1.286-3.966a1 1 0 00-.364-1.118L2.055 9.393c-.783-.57-.38-1.81.588-1.81h4.17a1 1 0 00.95-.69l1.286-3.966z"/>
                            </svg>
                        </button>
                    </div>

                    <div x-show="editNote.type === 'note'">
                        <textarea name="content" x-model="editNote.content" rows="6" placeholder="Isi catatan..."
                                  class="w-full bg-transparent text-[13px] text-[var(--zf-text)] placeholder-[var(--zf-dim)] focus:outline-none resize-y"></textarea>
                    </div>

                    <div x-show="editNote.type === 'checklist'" class="space-y-2 max-h-64 overflow-y-auto pr-1" data-checklist-box>
                        <template x-for="(item, idx) in editNote.items" :key="idx">
                            <div class="flex items-center gap-2">
                                <input type="checkbox" x-model="item.done" class="rounded border-[var(--zf-border)] bg-[var(--zf-canvas)] text-[var(--zf-accent)]">
                                <input type="text" data-check-item x-model="item.text" @keydown.enter.prevent="addEditItem(idx, $el)"
                                       placeholder="Item daftar..."
                                       class="flex-1 bg-transparent text-[13px] text-white placeholder-[var(--zf-dim)] focus:outline-none border-b border-transparent focus:border-[var(--zf-border)] py-0.5"
                                       :class="item.done ? 'line-through opacity-60' : ''">
                                <button type="button" @click="editNote.items.splice(idx, 1)" class="text-[var(--zf-dim)] hover:text-rose-400 text-[12px] px-1">✕</button>
                            </div>
                        </template>
                        <button type="button" @click="addEditItem(null, $el)" class="text-[12px] text-[var(--zf-accent)] hover:underline">+ Tambah item</button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-white/10">
                        <div class="flex items-center gap-2">
                            <button type="button" @click="toggleEditType()"
                                    class="px-2.5 py-1 rounded-full bg-black/25 text-[11px] text-[var(--zf-muted)] hover:text-white">
                                <span x-text="editNote.type === 'checklist' ? 'Ubah ke Teks' : 'Ubah ke List'"></span>
                            </button>
                            <div class="flex items-center gap-1.5">
                                @foreach ($colorStyles as $cKey => $cMeta)
                                    <button type="button" @click="editNote.color = '{{ $cKey }}'"
                                            title="{{ $cMeta['label'] }}"
                                            class="w-4 h-4 rounded-full {{ $cMeta['dot'] }} transition ring-offset-2 ring-offset-[var(--zf-surface)]"
                                            :class="editNote.color === '{{ $cKey }}' ? 'ring-2 ring-white scale-110' : 'opacity-65 hover:opacity-100'"></button>
                                @endforeach
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="editOpen = false" class="px-3.5 py-1.5 rounded-full text-[12px] text-[var(--zf-muted)] hover:text-white">Batal</button>
                            <button type="submit" class="px-5 py-1.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[12px] font-medium">Simpan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Global Notes Create Permission Modal -->
        <div x-show="globalPermOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
            <div @click.away="globalPermOpen = false" class="w-full max-w-[560px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-5 space-y-4 shadow-2xl max-h-[88vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                    <div>
                        <h3 class="font-display font-bold text-[17px] text-white">Izin Pembuatan Catatan (Channel/AI)</h3>
                        <p class="text-[11px] text-[var(--zf-muted)]">Pilih Assistant atau kontak whitelist yang boleh membuat catatan baru.</p>
                    </div>
                    <button type="button" @click="globalPermOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
                </div>
                <form method="POST" action="{{ route('console.notes.permissions') }}" class="space-y-4">
                    @csrf
                    <div class="rounded-[12px] bg-emerald-500/10 border border-emerald-500/35 px-3.5 py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <p class="text-[12px] font-semibold text-white">Whitelist Pengaturan Global</p>
                            <p class="text-[11px] text-[var(--zf-muted)]">Default &amp; terkunci: selalu bisa buat, lihat, ubah, dan hapus semua catatan.</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-[10px] font-mono text-emerald-300 shrink-0">DEFAULT</span>
                    </div>

                    <div class="space-y-2">
                        <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Berdasarkan Whitelist Assistant</p>
                        @forelse ($accessOptions['assistants'] as $asst)
                            <label class="flex items-center justify-between gap-3 rounded-[12px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3.5 py-2.5 cursor-pointer">
                                <div class="min-w-0">
                                    <span class="block text-[13px] font-medium text-white truncate">{{ $asst['name'] }}</span>
                                    <span class="block text-[11px] font-mono text-[var(--zf-dim)]">{{ strtoupper($asst['channel']) }} · {{ $asst['member_count'] }} anggota whitelist</span>
                                </div>
                                <input type="checkbox" name="assistants[]" value="{{ $asst['id'] }}"
                                       {{ in_array($asst['id'], $globalCreatePerms['assistants'], true) ? 'checked' : '' }}
                                       class="rounded border-[var(--zf-border)] bg-[var(--zf-canvas)] text-[var(--zf-accent)]">
                            </label>
                        @empty
                            <p class="text-[12px] text-[var(--zf-dim)]">Belum ada Assistant aktif.</p>
                        @endforelse
                    </div>

                    @if (! empty($accessOptions['contacts']))
                        <div class="space-y-2">
                            <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Berdasarkan Kontak Whitelist Assistant</p>
                            <div class="max-h-44 overflow-y-auto space-y-1.5 pr-1">
                                @foreach ($accessOptions['contacts'] as $c)
                                    <label class="flex items-center justify-between gap-3 rounded-[12px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3.5 py-2 cursor-pointer">
                                        <div class="min-w-0">
                                            <span class="block text-[12px] font-mono text-white truncate">{{ $c['id'] }}</span>
                                            <span class="block text-[10px] text-[var(--zf-dim)] truncate">{{ strtoupper($c['channel']) }} · {{ implode(', ', $c['assistants']) }}</span>
                                        </div>
                                        <input type="checkbox" name="contacts[]" value="{{ $c['key'] }}"
                                               {{ in_array($c['key'], $globalCreatePerms['contacts'], true) ? 'checked' : '' }}
                                               class="rounded border-[var(--zf-border)] bg-[var(--zf-canvas)] text-[var(--zf-accent)]">
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="flex justify-end gap-2 pt-2 border-t border-[var(--zf-divider)]">
                        <button type="button" @click="globalPermOpen = false" class="px-4 py-1.5 rounded-full text-[12px] text-[var(--zf-muted)] hover:text-white">Batal</button>
                        <button type="submit" class="px-5 py-1.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[12px] font-medium">Simpan Izin</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Per-Card Access Permission Modal -->
        <div x-show="accessOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
            <div @click.away="accessOpen = false" class="w-full max-w-[620px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-5 space-y-4 shadow-2xl max-h-[88vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                    <div class="min-w-0">
                        <h3 class="font-display font-bold text-[17px] text-white truncate">Izin Akses Catatan: <span x-text="accessNote.title || ('#' + accessNote.id)"></span></h3>
                        <p class="text-[11px] text-[var(--zf-muted)]">Atur siapa yang boleh melihat, mengubah, atau menghapus catatan ini.</p>
                    </div>
                    <button type="button" @click="accessOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
                </div>

                <form method="POST" :action="accessAction()" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <div class="rounded-[12px] bg-emerald-500/10 border border-emerald-500/35 px-3.5 py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <p class="text-[12px] font-semibold text-white">Whitelist Pengaturan Global</p>
                            <p class="text-[11px] text-[var(--zf-muted)]">Lihat · Ubah · Hapus (Default &amp; tidak bisa diubah)</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-[10px] font-mono text-emerald-300 shrink-0">TERKUNCI</span>
                    </div>

                    <div class="space-y-2">
                        <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Per Assistant (Semua Anggota Whitelist)</p>
                        @forelse ($accessOptions['assistants'] as $asst)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-[12px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3.5 py-2.5">
                                <div class="min-w-0">
                                    <span class="block text-[13px] font-medium text-white truncate">{{ $asst['name'] }}</span>
                                    <span class="block text-[10px] font-mono text-[var(--zf-dim)]">{{ strtoupper($asst['channel']) }} · {{ $asst['member_count'] }} anggota</span>
                                </div>
                                <div class="flex items-center gap-3 text-[12px] text-[var(--zf-muted)] shrink-0">
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="checkbox" name="assistants[{{ $asst['id'] }}][view]" value="1"
                                               :checked="hasRule('assistants', '{{ $asst['id'] }}', 'view')"
                                               class="rounded border-[var(--zf-border)] bg-[var(--zf-canvas)] text-[var(--zf-accent)]">
                                        <span>Lihat</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="checkbox" name="assistants[{{ $asst['id'] }}][edit]" value="1"
                                               :checked="hasRule('assistants', '{{ $asst['id'] }}', 'edit')"
                                               class="rounded border-[var(--zf-border)] bg-[var(--zf-canvas)] text-[var(--zf-accent)]">
                                        <span>Ubah</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="checkbox" name="assistants[{{ $asst['id'] }}][delete]" value="1"
                                               :checked="hasRule('assistants', '{{ $asst['id'] }}', 'delete')"
                                               class="rounded border-[var(--zf-border)] bg-[var(--zf-canvas)] text-[var(--zf-accent)]">
                                        <span>Hapus</span>
                                    </label>
                                </div>
                            </div>
                        @empty
                            <p class="text-[12px] text-[var(--zf-dim)]">Belum ada Assistant.</p>
                        @endforelse
                    </div>

                    @if (! empty($accessOptions['contacts']))
                        <div class="space-y-2">
                            <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Per Kontak (Dari Whitelist Assistant)</p>
                            <div class="max-h-48 overflow-y-auto space-y-1.5 pr-1">
                                @foreach ($accessOptions['contacts'] as $c)
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-[12px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3.5 py-2">
                                        <div class="min-w-0">
                                            <span class="block text-[12px] font-mono text-white truncate">{{ $c['id'] }}</span>
                                            <span class="block text-[10px] text-[var(--zf-dim)] truncate">{{ strtoupper($c['channel']) }} · {{ implode(', ', $c['assistants']) }}</span>
                                        </div>
                                        <div class="flex items-center gap-3 text-[12px] text-[var(--zf-muted)] shrink-0">
                                            <label class="inline-flex items-center gap-1 cursor-pointer">
                                                <input type="checkbox" name="contacts[{{ $c['key'] }}][view]" value="1"
                                                       :checked="hasRule('contacts', '{{ $c['key'] }}', 'view')"
                                                       class="rounded border-[var(--zf-border)] bg-[var(--zf-canvas)] text-[var(--zf-accent)]">
                                                <span>Lihat</span>
                                            </label>
                                            <label class="inline-flex items-center gap-1 cursor-pointer">
                                                <input type="checkbox" name="contacts[{{ $c['key'] }}][edit]" value="1"
                                                       :checked="hasRule('contacts', '{{ $c['key'] }}', 'edit')"
                                                       class="rounded border-[var(--zf-border)] bg-[var(--zf-canvas)] text-[var(--zf-accent)]">
                                                <span>Ubah</span>
                                            </label>
                                            <label class="inline-flex items-center gap-1 cursor-pointer">
                                                <input type="checkbox" name="contacts[{{ $c['key'] }}][delete]" value="1"
                                                       :checked="hasRule('contacts', '{{ $c['key'] }}', 'delete')"
                                                       class="rounded border-[var(--zf-border)] bg-[var(--zf-canvas)] text-[var(--zf-accent)]">
                                                <span>Hapus</span>
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="flex justify-end gap-2 pt-2 border-t border-[var(--zf-divider)]">
                        <button type="button" @click="accessOpen = false" class="px-4 py-1.5 rounded-full text-[12px] text-[var(--zf-muted)] hover:text-white">Batal</button>
                        <button type="submit" class="px-5 py-1.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[12px] font-medium">Simpan Akses</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

<script>
function notesBoard() {
    const colorMap = {
        default: 'bg-[var(--zf-surface)] border-[var(--zf-border)]',
        amber: 'bg-[var(--zf-surface)] border-amber-500/50',
        emerald: 'bg-[var(--zf-surface)] border-emerald-500/50',
        sky: 'bg-[var(--zf-surface)] border-sky-500/50',
        indigo: 'bg-[var(--zf-surface)] border-indigo-500/50',
        rose: 'bg-[var(--zf-surface)] border-rose-500/50',
    };
    return {
        composerOpen: false,
        globalPermOpen: false,
        accessOpen: false,
        accessNote: { id: null, title: '', access_rules: { assistants: {}, contacts: {} } },
        newNote: { title: '', type: 'note', content: '', items: [{ text: '', done: false }], color: 'default', is_pinned: false },
        editOpen: false,
        editNote: { id: null, title: '', type: 'note', content: '', items: [], color: 'default', is_pinned: false, is_archived: false },
        openAccess(note) {
            this.accessNote = {
                id: note.id,
                title: note.title || '',
                access_rules: note.access_rules || { assistants: {}, contacts: {} },
            };
            this.accessOpen = true;
        },
        hasRule(group, key, ability) {
            const rules = this.accessNote.access_rules && this.accessNote.access_rules[group] ? this.accessNote.access_rules[group] : {};
            return Boolean(rules[key] && rules[key][ability]);
        },
        accessAction() {
            return '{{ route('console.notes') }}/' + this.accessNote.id + '/permissions';
        },
        openComposer(type) {
            this.newNote = {
                title: '',
                type: type,
                content: '',
                items: type === 'checklist' ? [{ text: '', done: false }] : [],
                color: 'default',
                is_pinned: false,
            };
            this.composerOpen = true;
        },
        addNewItem(afterIdx = null, el = null) {
            const targetIdx = afterIdx !== null ? afterIdx + 1 : this.newNote.items.length;
            this.newNote.items.splice(targetIdx, 0, { text: '', done: false });
            this.$nextTick(() => {
                const box = el ? el.closest('[data-checklist-box]') : null;
                const inputs = box ? box.querySelectorAll('input[data-check-item]') : [];
                if (inputs[targetIdx]) inputs[targetIdx].focus();
            });
        },
        toggleComposerType() {
            if (this.newNote.type === 'note') {
                const lines = (this.newNote.content || '').split(/\r?\n/).map(s => s.trim()).filter(Boolean);
                this.newNote.items = lines.length ? lines.map(t => ({ text: t, done: false })) : [{ text: '', done: false }];
                this.newNote.type = 'checklist';
            } else {
                this.newNote.content = this.newNote.items.map(i => i.text).filter(Boolean).join('\n');
                this.newNote.type = 'note';
            }
        },
        composerCardClass() {
            return colorMap[this.newNote.color] || colorMap.default;
        },
        openEdit(note) {
            this.editNote = {
                id: note.id,
                title: note.title || '',
                type: note.type || 'note',
                content: note.content || '',
                items: Array.isArray(note.items) && note.items.length ? note.items.map(i => ({ text: i.text || '', done: !!i.done })) : [],
                color: note.color || 'default',
                is_pinned: !!note.is_pinned,
                is_archived: !!note.is_archived,
            };
            this.editOpen = true;
        },
        addEditItem(afterIdx = null, el = null) {
            const targetIdx = afterIdx !== null ? afterIdx + 1 : this.editNote.items.length;
            this.editNote.items.splice(targetIdx, 0, { text: '', done: false });
            this.$nextTick(() => {
                const box = el ? el.closest('[data-checklist-box]') : null;
                const inputs = box ? box.querySelectorAll('input[data-check-item]') : [];
                if (inputs[targetIdx]) inputs[targetIdx].focus();
            });
        },
        toggleEditType() {
            if (this.editNote.type === 'note') {
                const lines = (this.editNote.content || '').split(/\r?\n/).map(s => s.trim()).filter(Boolean);
                this.editNote.items = lines.length ? lines.map(t => ({ text: t, done: false })) : [{ text: '', done: false }];
                this.editNote.type = 'checklist';
            } else {
                this.editNote.content = this.editNote.items.map(i => i.text).filter(Boolean).join('\n');
                this.editNote.type = 'note';
            }
        },
        editCardClass() {
            return colorMap[this.editNote.color] || colorMap.default;
        },
        editAction() {
            return '{{ route('console.notes') }}/' + this.editNote.id;
        },
        async toggleCardCheck(noteId, index, event) {
            const label = event.target.closest('label');
            const span = label ? label.querySelector('span') : null;
            if (span) {
                span.classList.toggle('line-through', event.target.checked);
                span.classList.toggle('opacity-55', event.target.checked);
            }
            await fetch('{{ route('console.notes') }}/' + noteId + '/check/' + index, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ $csrf }}',
                    'Accept': 'application/json',
                },
            });
        },
    };
}
</script>
@endsection
