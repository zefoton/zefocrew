@extends('layouts.console')

@section('title', 'Models - ZefoCrew')
@section('page_title', 'Katalog Models (CRUD & Batch Action)')

@section('content')
@php
    $canEdit = auth()->user()->canEditFeature('models');
    $providerOpts = $providers->pluck('name', 'id')->toArray();
    $catOpts = ['general' => 'General', 'chat' => 'Chat', 'reasoning' => 'Reasoning', 'coding' => 'Coding'];
    $statusOpts = ['1' => 'AKTIF', '0' => 'NONAKTIF'];
    $allIds = $models->pluck('id')->values()->all();
@endphp

<div x-data="{
        addModelOpen: false,
        allIds: @js($allIds),
        selectedIds: [],
        get allSelected() {
            return this.allIds.length > 0 && this.selectedIds.length === this.allIds.length;
        },
        toggleAll() {
            this.selectedIds = this.allSelected ? [] : [...this.allIds];
        },
        toggleOne(id) {
            if (this.selectedIds.includes(id)) {
                this.selectedIds = this.selectedIds.filter(x => x !== id);
            } else {
                this.selectedIds.push(id);
            }
        }
    }"
    class="space-y-4">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-[17px] text-white">Daftar Model Tersedia ({{ $models->count() }})</h2>
            <p class="text-[12px] text-[var(--zf-muted)]">Model di halaman ini otomatis menjadi pilihan di Agents, Assistants, dan Playground.</p>
        </div>
        @if ($canEdit)
            <button type="button" @click="addModelOpen = true"
                    class="px-5 py-2.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium shadow-[0_0_24px_-6px_rgba(59,91,255,0.7)] transition">
                + Tambah Model
            </button>
        @endif
    </div>

    <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
        @if ($canEdit)
            <div class="flex flex-wrap items-center justify-between gap-3">
            <label class="inline-flex items-center gap-2 cursor-pointer text-[13px] text-[var(--zf-muted)] hover:text-white">
                <input type="checkbox" :checked="allSelected" @change="toggleAll()"
                       class="h-4 w-4 rounded border-[var(--zf-border)] bg-[var(--zf-surface)] accent-[#3B5BFF]">
                <span>Pilih Semua</span>
            </label>

            <!-- Batch Action Bar -->
            <div x-show="selectedIds.length > 0" x-transition.opacity class="flex flex-wrap items-center gap-2" style="display: none;">
                <span class="rounded-full bg-[#3B5BFF]/20 border border-[#3B5BFF]/40 px-3 py-1 font-mono text-[11px] text-[#9EB2FF]"
                      x-text="selectedIds.length + ' dipilih'"></span>

                <form method="POST" action="{{ route('console.models.batch') }}" class="inline">
                    @csrf
                    <input type="hidden" name="action" value="activate">
                    <template x-for="id in selectedIds" :key="'act-'+id"><input type="hidden" name="ids[]" :value="id"></template>
                    <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#00B67A]/20 hover:bg-[#00B67A]/30 border border-[#00B67A]/40 text-[12px] text-[var(--zf-ok)] transition">Aktifkan</button>
                </form>

                <form method="POST" action="{{ route('console.models.batch') }}" class="inline">
                    @csrf
                    <input type="hidden" name="action" value="deactivate">
                    <template x-for="id in selectedIds" :key="'deact-'+id"><input type="hidden" name="ids[]" :value="id"></template>
                    <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[var(--zf-surface)] hover:bg-[var(--zf-subtle)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)] transition">Nonaktifkan</button>
                </form>

                <form method="POST" action="{{ route('console.models.batch') }}" class="inline-flex items-center gap-1.5">
                    @csrf
                    <input type="hidden" name="action" value="category">
                    <template x-for="id in selectedIds" :key="'cat-'+id"><input type="hidden" name="ids[]" :value="id"></template>
                    <div class="w-32"><x-zf-select name="category" :options="$catOpts" value="general" :compact="true" /></div>
                    <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[var(--zf-surface)] hover:bg-[var(--zf-accent)] border border-[var(--zf-border)] text-[12px] text-white transition">Set Kategori</button>
                </form>

                <form method="POST" action="{{ route('console.models.batch') }}"
                      @submit.prevent="zfConfirmSubmit($el, 'Hapus Model Terpilih', 'Hapus ' + selectedIds.length + ' model yang dipilih secara permanen?')"
                      class="inline">
                    @csrf
                    <input type="hidden" name="action" value="delete">
                    <template x-for="id in selectedIds" :key="'del-'+id"><input type="hidden" name="ids[]" :value="id"></template>
                    <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#EF4444]/20 hover:bg-[#EF4444]/35 border border-[#EF4444]/40 text-[12px] text-[#FCA5A5] transition">Hapus Terpilih</button>
                </form>
            </div>
        </div>
        @endif

        <div class="space-y-3">
            @forelse ($models as $m)
                <div :class="selectedIds.includes({{ $m->id }}) ? 'border-[#3B5BFF] bg-[#3B5BFF]/5' : 'border-[var(--zf-border)] bg-[var(--zf-surface)]'"
                     class="rounded-[14px] border p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3 transition">
                    @if ($canEdit)
                        <div class="flex items-center gap-3 flex-1">
                            <input type="checkbox" :checked="selectedIds.includes({{ $m->id }})" @change="toggleOne({{ $m->id }})"
                                   class="h-4 w-4 shrink-0 rounded border-[var(--zf-border)] bg-[var(--zf-canvas)] accent-[#3B5BFF]">
                            <form method="POST" action="{{ route('console.models.update', $m) }}" class="flex-1 grid grid-cols-1 sm:grid-cols-4 gap-2.5 items-center">
                                @csrf
                                @method('PATCH')
                                <div>
                                    <p class="text-[10px] font-mono uppercase text-[var(--zf-dim)]">{{ $m->provider?->name ?? 'Manual' }}</p>
                                    <input type="text" name="display_name" value="{{ $m->display_name }}" required
                                           class="w-full mt-1 rounded-[10px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] text-white">
                                </div>
                                <input type="text" name="model_id" value="{{ $m->model_id }}" required
                                       class="rounded-[10px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] font-mono text-[#9EB2FF]">
                                <x-zf-select name="category" :options="$catOpts" :value="$m->category" :compact="true" />
                                <div class="flex items-center gap-2">
                                    <x-zf-select name="is_active" :options="$statusOpts" :value="$m->is_active ? '1' : '0'" :compact="true" />
                                    <button type="submit" class="shrink-0 px-3.5 py-1.5 rounded-full bg-[var(--zf-subtle)] hover:bg-[var(--zf-accent)] border border-[var(--zf-border)] text-[12px] text-white transition">
                                        Simpan
                                    </button>
                                </div>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('console.models.destroy', $m) }}"
                              @submit.prevent="zfConfirmSubmit($el, 'Hapus Model', 'Hapus model {{ $m->display_name }} dari katalog?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#EF4444]/20 text-[#FCA5A5] text-[12px]">Hapus</button>
                        </form>
                    @else
                        <div class="flex-1 grid grid-cols-1 sm:grid-cols-4 gap-2.5 items-center">
                            <div>
                                <p class="text-[10px] font-mono uppercase text-[var(--zf-dim)]">{{ $m->provider?->name ?? 'Manual' }}</p>
                                <p class="text-[13px] font-medium text-white">{{ $m->display_name }}</p>
                            </div>
                            <p class="text-[12px] font-mono text-[#9EB2FF]">{{ $m->model_id }}</p>
                            <span class="text-[12px] font-mono text-[var(--zf-muted)] uppercase">{{ $m->category }}</span>
                            <span class="text-[11px] font-mono {{ $m->is_active ? 'text-[var(--zf-ok)]' : 'text-[var(--zf-dim)]' }}">{{ $m->is_active ? 'AKTIF' : 'NONAKTIF' }}</span>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-[13px] text-[var(--zf-dim)]">Belum ada model. Klik "+ Tambah Model" atau Sync Models dari provider.</p>
            @endforelse
        </div>
    </div>

    <!-- Add Model Popup Modal -->
    <div x-show="addModelOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
        <div @click.away="addModelOpen = false" class="w-full max-w-[480px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-5 shadow-2xl">
            <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                <h3 class="font-display font-bold text-[18px] text-white">Tambah Model Manual</h3>
                <button type="button" @click="addModelOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
            </div>

            <form method="POST" action="{{ route('console.models.store') }}" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Provider</label>
                    <x-zf-select name="provider_id" :options="$providerOpts" :value="array_key_first($providerOpts) ?? ''" placeholder="Pilih Provider..." />
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Model ID</label>
                    <input type="text" name="model_id" required placeholder="mis. gpt-4o atau deepseek-v4-pro"
                           class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Nama Tampilan</label>
                    <input type="text" name="display_name" required placeholder="mis. GPT-4o Production"
                           class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Kategori</label>
                    <x-zf-select name="category" :options="$catOpts" value="general" />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModelOpen = false" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[13px] text-[var(--zf-muted)]">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium transition">Simpan Model</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
