@extends('layouts.console')

@section('title', 'Agents - ZefoCrew')
@section('page_title', 'Manajemen Agents')

@section('content')
@php
    $isAdmin = auth()->user()->isAdmin();
    $divisionOpts = ['router' => 'Manager / Router', 'research' => 'Riset & Penulisan', 'ops' => 'Eksekutor & Ops', 'custom' => 'Custom Agent'];
    $parentOpts = ['' => '-- Root / Top Level --'] + $agents->pluck('name', 'id')->toArray();
    $modelOpts = ['' => '-- Gunakan Default .env --'] + $models->mapWithKeys(fn ($m) => [$m->id => $m->display_name . ' (' . ($m->provider?->name ?? '-') . ')'])->toArray();
    $statusOpts = ['1' => 'AKTIF', '0' => 'NONAKTIF'];
@endphp

<div x-data="{ addAgentOpen: false }" class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-[17px] text-white">Daftar Agents ({{ $agents->count() }})</h2>
            <p class="text-[12px] text-[var(--zf-muted)]">
                Kelola agen AI beserta atasan struktural dan model masing-masing.
                <a href="{{ route('console.org') }}" class="font-mono text-[#9EB2FF] hover:underline ml-1">Lihat Org Chart →</a>
            </p>
        </div>
        @if ($isAdmin)
            <button type="button" @click="addAgentOpen = true"
                    class="px-5 py-2.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium shadow-[0_0_24px_-6px_rgba(59,91,255,0.7)] transition">
                + Tambah Agent
            </button>
        @endif
    </div>

    @if ($isAdmin)
    <!-- Add Agent Popup Modal -->
    <div x-show="addAgentOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
        <div @click.away="addAgentOpen = false" class="w-full max-w-[560px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-5 shadow-2xl">
            <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                <h3 class="font-display font-bold text-[18px] text-white">Tambah Agent Baru</h3>
                <button type="button" @click="addAgentOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
            </div>
            <form method="POST" action="{{ route('console.agents.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Nama Agent</label>
                        <input type="text" name="name" required placeholder="mis. Copywriter AI"
                               class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Peran / Jabatan</label>
                        <input type="text" name="role_title" required placeholder="mis. Spesialis Konten WA"
                               class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Divisi</label>
                        <x-zf-select name="division" :options="$divisionOpts" value="custom" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Atasan Struktural</label>
                        <x-zf-select name="parent_id" :options="$parentOpts" value="" placeholder="Pilih Atasan..." />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Model AI</label>
                        <x-zf-select name="ai_model_id" :options="$modelOpts" value="" placeholder="Pilih Model..." />
                    </div>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">System Prompt</label>
                    <textarea name="system_prompt" rows="3" placeholder="System prompt / instruksi khusus agent ini..."
                              class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white placeholder-[var(--zf-dim)]"></textarea>
                </div>
                <div x-data="{ on: false }"
                     class="flex items-center justify-between gap-3 rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 {{ ! $googleConfigured ? 'opacity-50 cursor-not-allowed' : '' }}">
                    <div>
                        <p class="text-[12px] text-white">Akses Google (Calendar & Email)</p>
                        <p class="text-[10px] font-mono {{ ! $googleConfigured ? 'text-[#F6B94E]' : 'text-[var(--zf-dim)]' }}">
                            {{ ! $googleConfigured ? 'Nonaktif — Setup Google di Pengaturan terlebih dahulu' : 'Izinkan agent membaca agenda & email' }}
                        </p>
                    </div>
                    <input type="hidden" name="can_access_google" :value="on ? 1 : 0">
                    <button type="button"
                            @if ($googleConfigured) @click="on = !on" @else disabled @endif
                            :class="on ? 'bg-[#00B67A] border-[#00B67A]' : 'bg-[#2E3136] border-[#4A4E57]'"
                            class="relative inline-flex h-6 w-11 items-center rounded-full border transition-colors {{ ! $googleConfigured ? 'cursor-not-allowed' : '' }}">
                        <span :class="on ? 'translate-x-5' : 'translate-x-1'" class="inline-block h-4 w-4 rounded-full bg-white transition-transform"></span>
                    </button>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addAgentOpen = false" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)]">Batal</button>
                    <button type="submit" class="px-6 py-2 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium transition">
                        Simpan Agent
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

<div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
    <div class="space-y-4">
        @foreach ($agents as $ag)
            @php $canEditAgent = auth()->user()->canEditAgent($ag); @endphp
            <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-3">
                @if ($canEditAgent)
                <form method="POST" action="{{ route('console.agents.update', $ag) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-cols-1 md:grid-cols-6 gap-2.5 items-center">
                        <input type="text" name="name" value="{{ $ag->name }}" required
                               class="rounded-[10px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3 py-2 text-[13px] font-semibold text-white">
                        <input type="text" name="role_title" value="{{ $ag->role_title }}" required
                               class="rounded-[10px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3 py-2 text-[12px] text-[var(--zf-muted)]">
                        <x-zf-select name="division" :options="$divisionOpts" :value="$ag->division" :compact="true" />
                        <x-zf-select name="parent_id" :options="$parentOpts" :value="$ag->parent_id ?? ''" :compact="true" />
                        <x-zf-select name="ai_model_id" :options="$modelOpts" :value="$ag->ai_model_id ?? ''" :compact="true" />
                        <x-zf-select name="is_active" :options="$statusOpts" :value="$ag->is_active ? '1' : '0'" :compact="true" />
                    </div>
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                        <input type="text" name="system_prompt" value="{{ $ag->system_prompt }}" placeholder="System prompt..."
                               class="flex-1 rounded-[10px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] text-[var(--zf-muted)]">
                        <div x-data="{ gOn: {{ ($googleConfigured && $ag->can_access_google) ? 'true' : 'false' }} }"
                             title="{{ $googleConfigured ? 'Izinkan akses Google Calendar & Email' : 'Google belum disetup di Pengaturan' }}"
                             class="flex items-center gap-2 rounded-full bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3 py-1 {{ ! $googleConfigured ? 'opacity-50 cursor-not-allowed' : '' }}">
                            <span class="text-[11px] font-mono {{ ! $googleConfigured ? 'text-[var(--zf-dim)]' : 'text-[var(--zf-muted)]' }}">Google</span>
                            <input type="hidden" name="can_access_google" :value="gOn ? 1 : 0">
                            <button type="button"
                                    @if ($googleConfigured) @click="gOn = !gOn" @else disabled @endif
                                    :class="gOn ? 'bg-[#00B67A] border-[#00B67A]' : 'bg-[#2E3136] border-[#4A4E57]'"
                                    class="relative inline-flex h-5 w-9 items-center rounded-full border transition-colors {{ ! $googleConfigured ? 'cursor-not-allowed' : '' }}">
                                <span :class="gOn ? 'translate-x-4' : 'translate-x-0.5'" class="inline-block h-3.5 w-3.5 rounded-full bg-white transition-transform"></span>
                            </button>
                        </div>
                        <a href="{{ route('console.agents.show', $ag) }}"
                           class="px-4 py-1.5 rounded-full bg-[#00B67A]/20 hover:bg-[#00B67A]/30 border border-[#00B67A]/40 text-[#6EE7B7] text-[12px] font-medium text-center transition">
                            Detail & Chat
                        </a>
                        <button type="submit" class="px-4 py-1.5 rounded-full bg-[var(--zf-accent)] text-white text-[12px] font-medium">Simpan</button>
                    </div>
                </form>
                @if ($isAdmin)
                    <div class="flex justify-end">
                        <form method="POST" action="{{ route('console.agents.destroy', $ag) }}"
                              @submit.prevent="zfConfirmSubmit($el, 'Hapus Agent', 'Hapus agent {{ $ag->name }} dari organisasi?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-[11px] font-mono text-[#FCA5A5] hover:underline">Hapus Agent</button>
                        </form>
                    </div>
                @endif
                @else
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-semibold text-[14px] text-white">{{ $ag->name }} <span class="text-[11px] font-mono text-[#9EB2FF]">({{ $ag->division }})</span></p>
                            <p class="text-[12px] text-[var(--zf-muted)]">{{ $ag->role_title }} • Model: {{ $ag->aiModel?->display_name ?? 'Default .env' }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('console.agents.show', $ag) }}"
                               class="px-3.5 py-1 rounded-full bg-[#3B5BFF]/20 border border-[#3B5BFF]/40 text-[11px] font-medium text-[#9EB2FF]">
                                Detail & Chat
                            </a>
                            <span class="rounded-full px-2.5 py-0.5 font-mono text-[10px] {{ $ag->is_active ? 'bg-[#00B67A]/15 text-[var(--zf-ok)]' : 'bg-[#6E737D]/20 text-[var(--zf-dim)]' }}">
                            {{ $ag->is_active ? 'AKTIF (Read-Only)' : 'NONAKTIF (Read-Only)' }}
                        </span>
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
</div>
@endsection
