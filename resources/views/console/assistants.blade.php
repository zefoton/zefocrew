@extends('layouts.console')

@section('title', 'Assistants - ZefoCrew')
@section('page_title', 'Manajemen Assistants (Khusus Grup)')

@section('content')
@php
    $isAdmin = auth()->user()?->hasRole('admin');
@endphp

<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <h2 class="font-display font-bold text-[17px] text-white">Daftar Assistants ({{ $assistants->count() }})</h2>
        <p class="text-[12px] text-[var(--zf-muted)]">Assistant hanya beroperasi di grup yang masuk whitelist-nya. Klik Assistant untuk melihat log pesan & pengaturan.</p>
    </div>
    @if ($isAdmin)
        <a href="{{ route('console.assistants.create') }}"
           class="px-5 py-2.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium shadow-[0_0_24px_-6px_rgba(59,91,255,0.7)] transition">
            + Tambah Assistant
        </a>
    @endif
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    @forelse ($assistants as $ast)
        <div class="zf-bento-card p-5 space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('console.assistants.show', $ast) }}" class="font-display font-bold text-[16px] text-white hover:text-[#9EB2FF] transition">
                            {{ $ast->name }}
                        </a>
                        <span class="rounded-full px-2 py-0.5 font-mono text-[10px] {{ $ast->is_active ? 'bg-[#00B67A]/15 text-[var(--zf-ok)]' : 'bg-[#6E737D]/20 text-[var(--zf-dim)]' }}">
                            {{ $ast->is_active ? 'ON' : 'OFF' }}
                        </span>
                    </div>
                    <p class="text-[12px] text-[var(--zf-muted)]">{{ $ast->role_title }}</p>
                </div>
                <span class="rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] px-2.5 py-0.5 font-mono text-[10px] uppercase text-[#9EB2FF]">
                    {{ $ast->channel }} · GRUP
                </span>
            </div>

            <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3 space-y-1 text-[11px] font-mono">
                <p class="text-[var(--zf-dim)]">Model: <span class="text-white">{{ $ast->aiModel?->display_name ?? 'Belum dipilih' }}</span></p>
                <p class="text-[var(--zf-dim)]">Group Whitelist: <span class="text-[#9EB2FF] break-all">{{ $ast->whitelist_targets ?: '-' }}</span></p>
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-1">
                <a href="{{ route('console.assistants.show', ['assistant' => $ast, 'tab' => 'overview']) }}"
                   class="px-4 py-1.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[12px] font-medium transition">
                    Buka Detail
                </a>
                <a href="{{ route('console.assistants.show', ['assistant' => $ast, 'tab' => 'logs']) }}"
                   class="px-3.5 py-1.5 rounded-full bg-[var(--zf-surface)] hover:bg-[var(--zf-subtle)] border border-[var(--zf-border)] text-white text-[12px] transition">
                    Log Pesan
                </a>
                @if ($isAdmin)
                    <a href="{{ route('console.assistants.show', ['assistant' => $ast, 'tab' => 'settings']) }}"
                       class="px-3.5 py-1.5 rounded-full bg-[var(--zf-surface)] hover:bg-[var(--zf-subtle)] border border-[var(--zf-border)] text-[var(--zf-muted)] hover:text-white text-[12px] transition">
                        Pengaturan
                    </a>
                @endif
            </div>
        </div>
    @empty
        <div class="md:col-span-2 rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-8 text-center space-y-3">
            <p class="text-[14px] text-[var(--zf-muted)]">Belum ada Assistant yang terdaftar.</p>
            @if ($isAdmin)
                <a href="{{ route('console.assistants.create') }}" class="inline-block px-5 py-2 rounded-full bg-[var(--zf-accent)] text-white text-[13px] font-medium">+ Tambah Assistant Pertama</a>
            @endif
        </div>
    @endforelse
</div>
@endsection
