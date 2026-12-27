@extends('layouts.console')

@section('title', 'Tasks & Reviews - ZefoCrew')
@section('page_title', 'Tasks, Reviews, Memories & Leads')

@section('content')
@php
    $perPageOpts = ['15' => '15 baris', '30' => '30 baris', '50' => '50 baris', '100' => '100 baris'];
    $statusOpts = [
        'all' => 'Semua Status',
        'queued' => 'Queued',
        'running' => 'Running',
        'in_review' => 'In Review',
        'completed' => 'Completed',
        'failed' => 'Failed',
    ];
@endphp

<div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <h2 class="font-display font-bold text-[16px] text-white">Daftar Tugas & Cross-Review</h2>
        <form method="GET" action="{{ route('console.tasks') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nomor / judul tugas..."
                   class="rounded-[10px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] text-white w-48">
            <div class="w-36"><x-zf-select name="status" :options="$statusOpts" :value="$status" :compact="true" /></div>
            <div class="w-32"><x-zf-select name="per_page" :options="$perPageOpts" :value="(string) $perPage" :compact="true" /></div>
            <button type="submit" class="px-4 py-1.5 rounded-full bg-[var(--zf-subtle)] hover:bg-[var(--zf-accent)] border border-[var(--zf-border)] text-[12px] text-white transition">
                Terapkan
            </button>
        </form>
    </div>
    <div class="space-y-3">
        @forelse ($tasks as $t)
            <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-mono text-[13px] text-[#9EB2FF]">{{ $t->task_number }} · {{ $t->command_type }} [{{ $t->division }}]</span>
                    <span class="rounded-full bg-[var(--zf-subtle)] px-3 py-0.5 font-mono text-[11px] text-white">{{ $t->status }}</span>
                </div>
                <p class="font-medium text-[14px] text-white">{{ $t->title }}</p>
                @if ($t->result)
                    <pre class="rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] p-3 text-[12px] font-mono text-[var(--zf-muted)] whitespace-pre-wrap overflow-x-auto">{{ Str::limit($t->result, 600) }}</pre>
                @endif
                @if ($t->reviews->isNotEmpty())
                    <div class="flex flex-wrap gap-2 pt-1">
                        @foreach ($t->reviews as $rev)
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-mono {{ $rev->verdict === 'LOLOS' ? 'bg-[#00B67A]/15 text-[var(--zf-ok)]' : 'bg-[#F6B94E]/15 text-[var(--zf-warn)]' }}">
                                Putaran {{ $rev->round }} ({{ $rev->reviewer_division }}): {{ $rev->verdict }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <p class="text-[13px] text-[var(--zf-dim)]">Belum ada tugas.</p>
        @endforelse
    </div>
    <div>{{ $tasks->links() }}</div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-3">
        <h2 class="font-display font-bold text-[16px] text-white">Memori Jangka Panjang</h2>
        @forelse ($memories as $m)
            <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3">
                <p class="font-mono text-[11px] text-[#9EB2FF]">[{{ $m->category }}] {{ $m->key }}</p>
                <p class="text-[13px] text-[var(--zf-muted)] mt-0.5">{{ $m->content }}</p>
            </div>
        @empty
            <p class="text-[13px] text-[var(--zf-dim)]">Belum ada memori.</p>
        @endforelse
    </div>

    <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-3">
        <h2 class="font-display font-bold text-[16px] text-white">Leads & Klien</h2>
        @forelse ($leads as $l)
            <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3 flex items-center justify-between">
                <div>
                    <p class="text-[13px] font-medium text-white">{{ $l->name }} {{ $l->company ? "({$l->company})" : '' }}</p>
                    <p class="text-[11px] font-mono text-[var(--zf-dim)]">Follow-up: {{ $l->next_follow_up_at?->format('d M Y') ?? '-' }}</p>
                </div>
                <span class="rounded-full bg-[var(--zf-subtle)] px-2.5 py-0.5 font-mono text-[11px] text-[#9EB2FF]">{{ $l->status }}</span>
            </div>
        @empty
            <p class="text-[13px] text-[var(--zf-dim)]">Belum ada data lead.</p>
        @endforelse
    </div>
</div>
@endsection
