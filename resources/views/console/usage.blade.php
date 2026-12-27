@extends('layouts.console')

@section('title', 'Usage & Costs - ZefoCrew')
@section('page_title', 'Usage & Analytics Detail')

@section('content')
@php
    $rangeOpts = ['today' => 'Hari Ini', '7d' => '7 Hari Terakhir', '30d' => '30 Hari Terakhir', 'all' => 'Semua Waktu', 'custom' => 'Rentang Tanggal Custom'];
    $divOpts = ['all' => 'Semua Divisi', 'router' => 'Manager / Router', 'research' => 'Riset & Penulisan', 'ops' => 'Eksekutor & Ops'];
    $modelOpts = ['all' => 'Semua Model'] + $availableModels->mapWithKeys(fn ($m) => [$m => $m])->toArray();
    $statusOpts = ['all' => 'Semua Status', 'success' => 'Success', 'failed' => 'Failed'];
    $limitOpts = ['15' => '15 baris', '30' => '30 baris', '50' => '50 baris', '100' => '100 baris'];
@endphp

<div x-data="{ filterOpen: false, limitOpen: false }">
    <!-- Quick Period Switcher & Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 text-[12px]">
            @foreach ([
                'today' => 'Harian (Hari Ini)',
                '7d' => 'Mingguan (7 Hari)',
                '30d' => 'Bulanan (30 Hari)',
                'all' => 'Semua Waktu',
            ] as $rKey => $rLabel)
                <a href="{{ route('console.usage', array_merge(request()->query(), ['range' => $rKey])) }}"
                   class="px-3.5 py-1.5 rounded-full font-medium transition {{ $filters['range'] === $rKey ? 'bg-[var(--zf-accent)] text-white shadow-[0_0_20px_-6px_rgba(59,91,255,0.7)]' : 'bg-[var(--zf-card)] border border-[var(--zf-border)] text-[var(--zf-muted)] hover:text-white' }}">
                    {{ $rLabel }}
                </a>
            @endforeach
            <button type="button" @click="filterOpen = true"
                    class="px-3.5 py-1.5 rounded-full font-medium transition {{ $filters['range'] === 'custom' ? 'bg-[var(--zf-accent)] text-white' : 'bg-[var(--zf-card)] border border-[var(--zf-border)] text-[var(--zf-muted)] hover:text-white' }}">
                {{ $filters['range'] === 'custom' && $filters['from'] ? ($filters['from'] . ' → ' . ($filters['to'] ?: 'Sekarang')) : 'Rentang Kustom' }}
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('console.usage') }}" class="px-4 py-2 rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] text-[12px] font-mono text-[var(--zf-muted)] hover:text-white">Reset</a>
            @if (auth()->user()->isAdmin())
                <button type="button" @click="limitOpen = true"
                        class="px-4 py-2 rounded-full bg-[var(--zf-surface)] hover:bg-[var(--zf-card)] border border-[var(--zf-border)] text-white text-[13px] font-medium transition">
                    Atur Limit Harian
                </button>
            @endif
            <button type="button" @click="filterOpen = true"
                    class="inline-flex items-center gap-2 px-5 py-2 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                </svg>
                Filter Usage
            </button>
        </div>
    </div>

    <!-- Daily Token Limit Modal -->
    <div x-show="limitOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
        <div @click.away="limitOpen = false" class="w-full max-w-[440px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                <h2 class="font-display font-bold text-[18px] text-white">Atur Batas Token Harian</h2>
                <button type="button" @click="limitOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
            </div>
            <form method="POST" action="{{ route('console.usage.limit') }}" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Limit Token Harian (WIB)</label>
                    <input type="number" name="daily_token_limit" value="{{ $dailyLimit }}" min="1000" max="500000000" required
                           class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[14px] font-mono text-white">
                    <p class="text-[11px] text-[var(--zf-dim)]">Peringatan dikirim di 80%, eksekusi baru dihentikan di 100%.</p>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="limitOpen = false" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[13px] text-[var(--zf-muted)]">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-full bg-[#00B67A] hover:bg-[#009E69] text-white text-[13px] font-medium">Simpan Limit</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Filter Popup Modal -->
    <div x-show="filterOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
        <div @click.away="filterOpen = false" class="w-full max-w-[520px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-5 shadow-2xl">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-bold text-[18px] text-white">Filter Data Usage & Token</h2>
                <button type="button" @click="filterOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
            </div>

            <form method="GET" action="{{ route('console.usage') }}" class="space-y-4">
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Rentang Waktu</label>
                    <x-zf-select name="range" :options="$rangeOpts" :value="$filters['range']" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Dari Tanggal</label>
                        <input type="date" name="from" value="{{ $filters['from'] }}"
                               class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3 py-2 text-[13px] text-white">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Sampai Tanggal</label>
                        <input type="date" name="to" value="{{ $filters['to'] }}"
                               class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3 py-2 text-[13px] text-white">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Divisi</label>
                    <x-zf-select name="division" :options="$divOpts" :value="$filters['division']" />
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Model</label>
                    <x-zf-select name="model" :options="$modelOpts" :value="$filters['model']" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Status Eksekusi</label>
                        <x-zf-select name="status" :options="$statusOpts" :value="$filters['status']" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Batas Baris</label>
                        <x-zf-select name="per_page" :options="$limitOpts" :value="(string) $filters['perPage']" />
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="filterOpen = false" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[13px] text-[var(--zf-muted)]">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium">Terapkan Filter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- KPI Summary -->
@php
    $totalCalls = (int) ($stats->total_calls ?? 0);
    $successCalls = (int) ($stats->success_calls ?? 0);
    $successRate = $totalCalls > 0 ? round(($successCalls / $totalCalls) * 100, 1) : 100;
@endphp
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
    <div class="zf-bento-card p-5 space-y-1">
        <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Total Token (Filter)</p>
        <p class="font-mono font-bold text-[22px] tabular-nums text-white">{{ number_format((int) ($stats->sum_total ?? 0)) }}</p>
        <p class="text-[11px] font-mono text-[var(--zf-muted)]">In: {{ number_format((int) ($stats->sum_prompt ?? 0)) }} · Out: {{ number_format((int) ($stats->sum_completion ?? 0)) }}</p>
    </div>
    <div class="zf-bento-card p-5 space-y-1">
        <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Total Panggilan</p>
        <p class="font-mono font-bold text-[22px] tabular-nums text-white">{{ number_format($totalCalls) }}</p>
        <p class="text-[11px] font-mono text-[var(--zf-ok)]">Success Rate: {{ $successRate }}%</p>
    </div>
    <div class="zf-bento-card p-5 space-y-1">
        <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Rata-rata Latensi</p>
        <p class="font-mono font-bold text-[22px] tabular-nums text-[#9EB2FF]">{{ number_format((int) ($stats->avg_duration ?? 0)) }} ms</p>
        <p class="text-[11px] text-[var(--zf-muted)]">Per eksekusi model</p>
    </div>
    <div class="zf-bento-card p-5 space-y-1 sm:col-span-2">
        <div class="flex justify-between text-[11px] font-mono text-[var(--zf-dim)]">
            <span>KUOTA HARIAN (WIB)</span>
            <span class="text-white">{{ number_format($dailyUsage) }} / {{ number_format($dailyLimit) }} ({{ $usagePercent }}%)</span>
        </div>
        <div class="h-3 rounded-full bg-[var(--zf-surface)] overflow-hidden mt-3">
            <div class="h-full bg-gradient-to-r from-[#3B5BFF] to-[#00B67A]" style="width: {{ min(100, $usagePercent) }}%"></div>
        </div>
        <p class="text-[11px] text-[var(--zf-muted)] pt-1">Peringatan otomatis di 80%, penghentian tugas baru di 100%.</p>
    </div>
</div>

<!-- Daily Token Usage Chart -->
@php
    $maxDailyTokens = max(1, collect($dailySeries)->max('tokens') ?? 1);
@endphp
<div x-data="{ hovered: null }" class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-[16px] text-white">Grafik Pemakaian Token Harian (WIB)</h2>
            <p class="text-[12px] text-[var(--zf-muted)]">Arahkan kursor ke batang grafik untuk melihat detail prompt, completion, dan jumlah panggilan per hari.</p>
        </div>
        <div class="flex items-center gap-4 text-[11px] font-mono">
            <span class="inline-flex items-center gap-1.5 text-[#9EB2FF]"><span class="h-2.5 w-2.5 rounded-sm bg-[#3B5BFF]"></span> Prompt</span>
            <span class="inline-flex items-center gap-1.5 text-[#6EE7B7]"><span class="h-2.5 w-2.5 rounded-sm bg-[#00B67A]"></span> Completion</span>
        </div>
    </div>

    <div class="min-h-[36px] rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-4 py-2 flex flex-wrap items-center justify-between gap-2 text-[12px] font-mono">
        <template x-if="hovered">
            <div class="flex flex-wrap items-center gap-4 w-full justify-between">
                <span class="text-white font-semibold" x-text="hovered.date + ' (' + hovered.label + ')'"></span>
                <span class="text-[#9EB2FF]" x-text="'Prompt: ' + hovered.prompt.toLocaleString()"></span>
                <span class="text-[#6EE7B7]" x-text="'Completion: ' + hovered.completion.toLocaleString()"></span>
                <span class="text-white font-bold" x-text="'Total: ' + hovered.tokens.toLocaleString() + ' token (' + hovered.calls + ' calls)'"></span>
            </div>
        </template>
        <template x-if="!hovered">
            <span class="text-[var(--zf-dim)]">Puncak periode ini: {{ number_format($maxDailyTokens) }} token/hari across {{ count($dailySeries) }} hari.</span>
        </template>
    </div>

    @if (count($dailySeries) > 0)
        <div class="overflow-x-auto pb-2">
            <div class="h-48 flex items-end gap-1.5 min-w-[420px] pt-4 border-b border-[var(--zf-divider)]">
                @foreach ($dailySeries as $idx => $d)
                    @php
                        $pctTotal = round(($d['tokens'] / $maxDailyTokens) * 100, 2);
                        $pctPrompt = $d['tokens'] > 0 ? round(($d['prompt'] / $d['tokens']) * 100, 2) : 0;
                        $pctComp = $d['tokens'] > 0 ? round(100 - $pctPrompt, 2) : 0;
                    @endphp
                    <div @mouseenter="hovered = @js($d)" @mouseleave="hovered = null"
                         class="flex-1 min-w-[16px] h-full flex flex-col justify-end items-center group cursor-pointer">
                        <div class="w-full max-w-[28px] rounded-t-[6px] overflow-hidden flex flex-col justify-end bg-[var(--zf-surface)]/40 transition-all group-hover:ring-1 group-hover:ring-[#9EB2FF]"
                             style="height: {{ max(3, $pctTotal) }}%;">
                            @if ($d['tokens'] > 0)
                                <div class="w-full bg-[#00B67A]" style="height: {{ $pctComp }}%;"></div>
                                <div class="w-full bg-[#3B5BFF]" style="height: {{ $pctPrompt }}%;"></div>
                            @endif
                        </div>
                        <span class="mt-1.5 text-[9px] font-mono text-[var(--zf-dim)] group-hover:text-white truncate max-w-full">
                            {{ count($dailySeries) <= 14 || $idx % 3 === 0 ? $d['label'] : '' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <p class="text-[13px] text-[var(--zf-dim)] py-6 text-center">Belum ada data pemakaian pada periode ini.</p>
    @endif
</div>

<!-- Breakdown per Model -->
<div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
    <h2 class="font-display font-bold text-[16px] text-white">Breakdown per Model & Divisi</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-[13px]">
            <thead class="border-b border-[var(--zf-divider)] text-[11px] font-mono uppercase text-[var(--zf-dim)]">
                <tr>
                    <th class="py-2.5 pr-4">Model</th>
                    <th class="py-2.5 pr-4">Divisi</th>
                    <th class="py-2.5 pr-4">Calls</th>
                    <th class="py-2.5 pr-4">Total Token</th>
                    <th class="py-2.5">Avg Latensi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--zf-divider)] font-mono">
                @forelse ($byModel as $row)
                    <tr>
                        <td class="py-2.5 pr-4 text-white">{{ $row->model }}</td>
                        <td class="py-2.5 pr-4 text-[#9EB2FF]">{{ $row->division }}</td>
                        <td class="py-2.5 pr-4 text-[var(--zf-muted)]">{{ number_format($row->calls) }}</td>
                        <td class="py-2.5 pr-4 text-white">{{ number_format($row->tokens) }}</td>
                        <td class="py-2.5 text-[var(--zf-muted)]">{{ number_format((int) $row->avg_ms) }} ms</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-4 text-center text-[var(--zf-dim)]">Belum ada data pemakaian pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Detailed Log Table -->
<div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
    <h2 class="font-display font-bold text-[16px] text-white">Log Eksekusi Model (Detail)</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-[12px]">
            <thead class="border-b border-[var(--zf-divider)] text-[11px] font-mono uppercase text-[var(--zf-dim)]">
                <tr>
                    <th class="py-2.5 pr-3">Waktu (WIB)</th>
                    <th class="py-2.5 pr-3">Tugas</th>
                    <th class="py-2.5 pr-3">Divisi / Model</th>
                    <th class="py-2.5 pr-3">Prompt</th>
                    <th class="py-2.5 pr-3">Completion</th>
                    <th class="py-2.5 pr-3">Total</th>
                    <th class="py-2.5 pr-3">Latensi</th>
                    <th class="py-2.5">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--zf-divider)] font-mono">
                @forelse ($runs as $run)
                    <tr>
                        <td class="py-2.5 pr-3 text-[var(--zf-muted)] whitespace-nowrap">{{ $run->created_at?->timezone('Asia/Jakarta')->format('d M H:i:s') }}</td>
                        <td class="py-2.5 pr-3 text-[#9EB2FF]">{{ $run->task?->task_number ?? '-' }}</td>
                        <td class="py-2.5 pr-3 text-white">{{ $run->division }} · {{ $run->model }}</td>
                        <td class="py-2.5 pr-3 text-[var(--zf-muted)]">{{ number_format($run->prompt_tokens) }}</td>
                        <td class="py-2.5 pr-3 text-[var(--zf-muted)]">{{ number_format($run->completion_tokens) }}</td>
                        <td class="py-2.5 pr-3 text-white font-semibold">{{ number_format($run->total_tokens) }}</td>
                        <td class="py-2.5 pr-3 text-[var(--zf-muted)]">{{ $run->duration_ms }} ms</td>
                        <td class="py-2.5">
                            <span class="rounded-full px-2 py-0.5 text-[10px] {{ $run->status === 'success' ? 'bg-[#00B67A]/15 text-[var(--zf-ok)]' : 'bg-[#EF4444]/15 text-[var(--zf-crit)]' }}">
                                {{ $run->status }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-6 text-center text-[var(--zf-dim)]">Belum ada log eksekusi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $runs->links() }}</div>
</div>
@endsection
