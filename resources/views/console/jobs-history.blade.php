@extends('layouts.console')

@section('title', 'Riwayat Jadwal 1x & Nonaktif - ZefoCrew')
@section('page_title', 'Riwayat Jadwal 1x & Nonaktif')

@section('content')
@php
    $canEdit = auth()->user()->canEditFeature('jobs');
    $filterOpts = ['all' => 'Semua (1x & Nonaktif)', 'once' => 'Khusus Sekali Jalan (1x)', 'inactive' => 'Khusus Nonaktif'];
    $limitOpts = ['15' => '15 baris', '30' => '30 baris', '50' => '50 baris', '100' => '100 baris'];
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-[17px] text-white">Arsip Jadwal Sekali Jalan (1x) &amp; Jadwal Nonaktif</h2>
            <p class="text-[12px] text-[var(--zf-muted)]">Jadwal 1x yang selesai otomatis dinonaktifkan di sini. Aktifkan kembali kapan saja jika ingin dipakai ulang.</p>
        </div>
        <a href="{{ route('console.jobs') }}"
           class="px-4 py-2 rounded-full bg-[var(--zf-surface)] hover:bg-[var(--zf-card)] border border-[var(--zf-border)] text-[13px] text-white transition">
            ← Kembali ke Jobs &amp; Routines
        </a>
    </div>

    <!-- Search, Filter & Row Limit -->
    <form method="GET" action="{{ route('console.jobs.history') }}" class="rounded-[18px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
        <div class="sm:col-span-5">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama jadwal, prompt, atau cron..."
                   class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white placeholder-[var(--zf-dim)] focus:border-[var(--zf-accent)] focus:outline-none">
        </div>
        <div class="sm:col-span-3">
            <x-zf-select name="filter" :options="$filterOpts" :value="$filter" />
        </div>
        <div class="sm:col-span-2">
            <x-zf-select name="per_page" :options="$limitOpts" :value="(string) $perPage" />
        </div>
        <div class="sm:col-span-2 flex gap-2">
            <button type="submit" class="w-full px-4 py-2.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium transition">
                Terapkan
            </button>
        </div>
    </form>

    <!-- Paginated List -->
    <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-3">
        @forelse ($schedules as $s)
            <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-display font-bold text-[14px] text-white">{{ $s->name }}</span>
                        <span class="rounded-full bg-[var(--zf-subtle)] border border-[var(--zf-border)] px-2.5 py-0.5 font-mono text-[11px] text-[#9EB2FF]">{{ $s->cron_expression }}</span>
                        <span class="rounded-full px-2.5 py-0.5 font-mono text-[10px] {{ $s->run_once ? 'bg-[#F6B94E]/15 text-[#F6B94E]' : 'bg-[#3B5BFF]/15 text-[#9EB2FF]' }}">
                            {{ $s->run_once ? 'SEKALI JALAN (1X)' : 'BERULANG' }}
                        </span>
                        <span class="rounded-full px-2.5 py-0.5 font-mono text-[10px] {{ $s->is_active ? 'bg-[#00B67A]/15 text-[var(--zf-ok)]' : 'bg-[#6E737D]/20 text-[var(--zf-dim)]' }}">
                            {{ $s->is_active ? 'AKTIF' : 'NONAKTIF' }}
                        </span>
                        @if ($s->target_id)
                            <span class="rounded-full bg-[#3B5BFF]/10 border border-[#3B5BFF]/30 px-2.5 py-0.5 font-mono text-[10px] text-[#9EB2FF]">
                                Grup: {{ $s->target_id }}{{ $s->assistant ? ' · ' . $s->assistant->name : '' }}
                            </span>
                        @endif
                    </div>
                    <p class="text-[12px] text-[var(--zf-muted)] break-words">{{ $s->prompt }}</p>
                    <p class="text-[11px] font-mono text-[var(--zf-dim)]">
                        Terakhir jalan: {{ $s->last_run_at?->timezone($sysTz)->format('d M Y H:i') ?? 'Belum pernah' }}
                    </p>
                </div>

                @if ($canEdit)
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('console.jobs.schedules.run', $s) }}">
                            @csrf
                            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[var(--zf-accent)] text-white text-[12px] font-medium">
                                Run Now
                            </button>
                        </form>
                        <form method="POST" action="{{ route('console.jobs.schedules.toggle', $s) }}">
                            @csrf
                            <button type="submit" class="px-3.5 py-1.5 rounded-full {{ $s->is_active ? 'bg-[var(--zf-card)] border border-[var(--zf-border)] text-white' : 'bg-[#00B67A] text-white' }} text-[12px] font-medium">
                                {{ $s->is_active ? 'Nonaktifkan' : 'Aktifkan Lagi' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('console.jobs.schedules.destroy', $s) }}"
                              @submit.prevent="zfConfirmSubmit($el, 'Hapus Jadwal', 'Hapus jadwal {{ $s->name }} secara permanen?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#EF4444]/20 text-[#FCA5A5] text-[12px]">
                                Hapus
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <p class="text-[13px] text-[var(--zf-dim)] py-6 text-center">
                Tidak ada jadwal sekali jalan atau nonaktif yang cocok dengan pencarian.
            </p>
        @endforelse

        @if ($schedules->hasPages())
            <div class="pt-4 border-t border-[var(--zf-divider)]">
                {{ $schedules->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
