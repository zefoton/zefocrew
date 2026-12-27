@extends('layouts.console')

@section('title', 'Dashboard - ZefoCrew')
@section('page_title', 'Company Overview')

@section('content')
@if (session('command_reply'))
    <div class="rounded-[14px] bg-[#3B5BFF]/15 border border-[#3B5BFF]/40 px-4 py-3 text-[13px] font-mono whitespace-pre-wrap text-white">{{ session('command_reply') }}</div>
@endif

<!-- 4-Card KPI Strip (No Node Infrastruktur) -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="zf-bento-card p-5 space-y-1">
        <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Agents Aktif</p>
        <p class="font-mono font-bold text-[24px] tabular-nums text-white">{{ $agentsCount }}</p>
        <a href="{{ route('console.org') }}" class="text-[12px] font-mono text-[#9EB2FF] hover:underline">Buka Org Chart →</a>
    </div>
    <div class="zf-bento-card p-5 space-y-1">
        <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Models & Providers</p>
        <p class="font-mono font-bold text-[24px] tabular-nums text-white">{{ $modelsCount }} <span class="text-[13px] font-normal text-[var(--zf-muted)]">model · {{ $providersCount }} provider</span></p>
        <a href="{{ route('console.models') }}" class="text-[12px] font-mono text-[#9EB2FF] hover:underline">Kelola Models →</a>
    </div>
    <div class="zf-bento-card p-5 space-y-1">
        <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Token Budget Hari Ini</p>
        <p class="font-mono font-bold text-[24px] tabular-nums text-white">{{ number_format($dailyUsage) }}</p>
        <p class="text-[12px] font-mono text-[var(--zf-muted)]">{{ $usagePercent }}% dari {{ number_format($dailyLimit) }}</p>
    </div>
    <div class="zf-bento-card p-5 space-y-1">
        <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Pending Approvals</p>
        <p class="font-mono font-bold text-[24px] tabular-nums text-[var(--zf-warn)]">{{ $approvals->count() }}</p>
        <a href="{{ route('console.inbox') }}" class="text-[12px] font-mono text-[var(--zf-muted)] hover:text-white">Proses Approvals →</a>
    </div>
</div>

<!-- Live Tasks & Pending Approvals -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-7 rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-[16px] text-white">Live Tasks & Cross-Review</h2>
            <a href="{{ route('console.tasks') }}" class="text-[12px] font-mono text-[#9EB2FF] hover:underline">Semua tugas →</a>
        </div>
        <div class="space-y-2.5">
            @forelse ($tasks as $t)
                <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3.5 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-mono text-[11px] text-[#9EB2FF]">{{ $t->task_number }} · {{ $t->division }}</p>
                        <p class="truncate text-[13px] text-white">{{ $t->title }}</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-[var(--zf-subtle)] px-2.5 py-0.5 font-mono text-[11px] text-white">{{ $t->status }}</span>
                </div>
            @empty
                <p class="text-[13px] text-[var(--zf-dim)]">Belum ada tugas. Klik "+ Tugas Baru" di sidebar.</p>
            @endforelse
        </div>
    </div>

    <div class="lg:col-span-5 rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-[16px] text-white">Persetujuan Tertunda</h2>
            <a href="{{ route('console.inbox') }}" class="text-[12px] font-mono text-[#9EB2FF] hover:underline">Semua →</a>
        </div>
        <div class="space-y-2.5">
            @forelse ($approvals as $a)
                <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3.5 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-mono text-[12px] text-white">Kode {{ $a->approval_code }} · {{ $a->action_type }}</p>
                        <p class="text-[11px] font-mono text-[var(--zf-muted)]">Target: {{ $a->target }}</p>
                    </div>
                    @if (auth()->user()->canEditFeature('approvals'))
                        <div class="flex gap-1.5">
                            <form method="POST" action="{{ route('console.approvals.decide', $a) }}">
                                @csrf
                                <input type="hidden" name="decision" value="approve">
                                <button type="submit" class="px-3 py-1 rounded-full bg-[#00B67A] text-white text-[11px] font-medium">OK</button>
                            </form>
                            <form method="POST" action="{{ route('console.approvals.decide', $a) }}">
                                @csrf
                                <input type="hidden" name="decision" value="reject">
                                <button type="submit" class="px-3 py-1 rounded-full bg-[#EF4444]/80 text-white text-[11px] font-medium">BATAL</button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-[13px] text-[var(--zf-dim)]">Tidak ada approval tertunda.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
