@extends('layouts.console')

@section('title', 'Dashboard - ZefoCrew')
@section('page_title', 'Workspace Overview')

@section('content')
@if (session('command_reply'))
    <div class="rounded-[14px] bg-[#3B5BFF]/15 border border-[#3B5BFF]/40 px-4 py-3 text-[13px] font-mono whitespace-pre-wrap text-white">{{ session('command_reply') }}</div>
@endif

@php
    $budgetBarColor = $usagePercent >= 100 ? 'bg-[#EF4444]' : ($usagePercent >= 80 ? 'bg-[#F6B94E]' : 'bg-[#00B67A]');
    $totalTasksAll = array_sum($taskStatusCounts);
@endphp

<!-- 6-Card KPI Strip (3x2 Grid with Tailored Micro-Charts) -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    <!-- Card 1: Agents & Assistants (Stacked Horizontal Bar) -->
    @php
        $aaTotal = max(1, $agentsCount + $assistantsCount);
        $agentPct = round(($agentsCount / $aaTotal) * 100);
        $astPct = 100 - $agentPct;
    @endphp
    <div class="zf-bento-card p-5 flex flex-col justify-between gap-3">
        <div>
            <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Agents &amp; Assistants</p>
            <p class="font-mono font-bold text-[24px] tabular-nums text-white mt-1">
                {{ $agentsCount }} <span class="text-[13px] font-normal text-[var(--zf-muted)]">agent · {{ $assistantsCount }} assistant</span>
            </p>
        </div>
        <div class="space-y-2">
            <div class="w-full h-2 rounded-full bg-[var(--zf-surface)] overflow-hidden flex">
                <div class="h-full bg-[#3B5BFF]" style="width: {{ $agentPct }}%" title="Agents: {{ $agentsCount }}"></div>
                <div class="h-full bg-[#00B67A]" style="width: {{ $astPct }}%" title="Assistants: {{ $assistantsCount }}"></div>
            </div>
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('console.org') }}" class="text-[12px] font-mono text-[#9EB2FF] hover:underline whitespace-nowrap">Buka Org Chart →</a>
                <span class="text-[11px] font-mono text-[var(--zf-dim)] whitespace-nowrap">{{ $agentPct }}% / {{ $astPct }}%</span>
            </div>
        </div>
    </div>

    <!-- Card 2: Models & Providers (Mini Donut >= 2 providers, Dot Matrix for 1 provider) -->
    <div class="zf-bento-card p-5 flex flex-col justify-between gap-3">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Models &amp; Providers</p>
                <p class="font-mono font-bold text-[24px] tabular-nums text-white mt-1">
                    {{ $modelsCount }} <span class="text-[13px] font-normal text-[var(--zf-muted)]">model · {{ $providersCount }} prov</span>
                </p>
            </div>
            @if (count($modelsByProvider) >= 2 && $modelsCount > 0)
                @php
                    $circ = 2 * M_PI * 16;
                    $offset = 0;
                    $pColors = ['#3B5BFF', '#00B67A', '#F6B94E', '#9EB2FF', '#8B5CF6'];
                @endphp
                <svg width="44" height="44" viewBox="0 0 44 44" class="w-11 h-11 -rotate-90 shrink-0" aria-hidden="true">
                    <circle cx="22" cy="22" r="16" fill="none" stroke="var(--zf-surface)" stroke-width="6" />
                    @foreach ($modelsByProvider as $pi => $provItem)
                        @php
                            $len = ($provItem['count'] / max(1, $modelsCount)) * $circ;
                        @endphp
                        <circle cx="22" cy="22" r="16" fill="none"
                                stroke="{{ $pColors[$pi % count($pColors)] }}"
                                stroke-width="6"
                                stroke-dasharray="{{ round($len, 2) }} {{ round($circ, 2) }}"
                                stroke-dashoffset="{{ round(-$offset, 2) }}" />
                        @php $offset += $len; @endphp
                    @endforeach
                </svg>
            @else
                @php $dotSlots = max(9, min(12, $modelsCount)); @endphp
                <div class="grid grid-cols-4 gap-1.5 pt-1 shrink-0" title="{{ $modelsCount }} model aktif">
                    @for ($d = 1; $d <= $dotSlots; $d++)
                        <span class="w-2 h-2 rounded-full {{ $d <= $modelsCount ? 'bg-[#9EB2FF] shadow-[0_0_6px_rgba(158,178,255,0.65)]' : 'bg-[var(--zf-surface)] border border-[var(--zf-border)]' }}"></span>
                    @endfor
                </div>
            @endif
        </div>
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('console.models') }}" class="text-[12px] font-mono text-[#9EB2FF] hover:underline whitespace-nowrap">Kelola Models →</a>
            <span class="text-[11px] font-mono text-[var(--zf-dim)] whitespace-nowrap">{{ $providersCount }} aktif</span>
        </div>
    </div>

    <!-- Card 3: Token Budget Hari Ini (Progress line + Hourly Today Area Sparkline below) -->
    <div class="zf-bento-card p-5 flex flex-col justify-between gap-2.5">
        <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Token Hari Ini</p>
                <span class="font-mono text-[11px] text-white">{{ $usagePercent }}%</span>
            </div>
            <p class="font-mono font-bold text-[24px] tabular-nums text-white leading-none">{{ number_format($dailyUsage) }}</p>
            <div class="w-full h-1.5 rounded-full bg-[var(--zf-surface)] overflow-hidden">
                <div class="h-full {{ $budgetBarColor }} transition-all" style="width: {{ min(100, $usagePercent) }}%"></div>
            </div>
        </div>
        <div class="flex items-end justify-between gap-3 pt-0.5">
            <p class="text-[11px] font-mono text-[var(--zf-dim)] whitespace-nowrap">Limit {{ number_format($dailyLimit) }} · Per Jam</p>
            <x-zf-sparkline :values="$hourlyTokensToday" color="#00B67A" id="sp-tokens-hourly" />
        </div>
    </div>

    <!-- Card 4: AI Calls (30 Hari) (Bar Sparkline / Mini Histogram green=ok, red=failed) -->
    @php
        $maxCallsDay = 1;
        foreach ($callsHistogram30d as $ch) {
            $t = $ch['success'] + $ch['failed'];
            if ($t > $maxCallsDay) $maxCallsDay = $t;
        }
    @endphp
    <div class="zf-bento-card p-5 flex flex-col justify-between gap-3">
        <div>
            <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">AI Calls (30 Hari)</p>
            <p class="font-mono font-bold text-[24px] tabular-nums text-white mt-1">{{ number_format($totalCalls30d) }}</p>
        </div>
        <div class="flex items-end justify-between gap-3">
            <p class="text-[11px] font-mono text-[#00B67A] whitespace-nowrap">Success {{ $successRate30d }}% · {{ number_format($avgLatency30d) }} ms</p>
            <div class="w-24 h-8 flex items-end gap-[2px] shrink-0" aria-hidden="true">
                @foreach ($callsHistogram30d as $ch)
                    @php
                        $tot = $ch['success'] + $ch['failed'];
                        $hPct = $tot > 0 ? max(18, round(($tot / $maxCallsDay) * 100)) : 8;
                        $barCls = $ch['failed'] > 0 ? 'bg-[#EF4444]' : ($tot > 0 ? 'bg-[#00B67A]' : 'bg-[var(--zf-border)]/40');
                    @endphp
                    <div class="flex-1 rounded-t-[2px] {{ $barCls }}" style="height: {{ $hPct }}%"></div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Card 5: Pesan Channel (30 Hari) (Stacked Bar Sparkline Inbound vs Outbound) -->
    @php
        $maxMsgDay = 1;
        foreach ($msgHistogram30d as $mh) {
            $t = $mh['in'] + $mh['out'];
            if ($t > $maxMsgDay) $maxMsgDay = $t;
        }
    @endphp
    <div class="zf-bento-card p-5 flex flex-col justify-between gap-3">
        <div>
            <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Pesan Channel (30 Hari)</p>
            <p class="font-mono font-bold text-[24px] tabular-nums text-white mt-1">{{ number_format($messages30dTotal) }}</p>
        </div>
        <div class="flex items-end justify-between gap-3">
            <a href="{{ route('console.whatsapp.logs') }}" class="text-[12px] font-mono text-[#9EB2FF] hover:underline whitespace-nowrap">Log Pesan →</a>
            <div class="w-24 h-8 flex items-end gap-[2px] shrink-0" aria-hidden="true">
                @foreach ($msgHistogram30d as $mh)
                    @php
                        $tot = $mh['in'] + $mh['out'];
                        $hPct = $tot > 0 ? max(18, round(($tot / $maxMsgDay) * 100)) : 8;
                        $inPct = $tot > 0 ? round(($mh['in'] / $tot) * 100) : 0;
                        $outPct = $tot > 0 ? (100 - $inPct) : 0;
                    @endphp
                    <div class="flex-1 flex flex-col justify-end rounded-t-[2px] overflow-hidden" style="height: {{ $hPct }}%">
                        @if ($tot > 0)
                            @if ($mh['out'] > 0)
                                <div class="w-full bg-[#00B67A]" style="height: {{ $outPct }}%"></div>
                            @endif
                            @if ($mh['in'] > 0)
                                <div class="w-full bg-[#3B5BFF]" style="height: {{ $inPct }}%"></div>
                            @endif
                        @else
                            <div class="w-full h-full bg-[var(--zf-border)]/40"></div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Card 6: Pending Approvals (Dynamic Status Indicator) -->
    @php $pendingCount = $approvals->count(); @endphp
    <div class="zf-bento-card p-5 flex flex-col justify-between gap-3">
        <div class="flex items-start justify-between gap-2">
            <div>
                <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Pending Approvals</p>
                <p class="font-mono font-bold text-[24px] tabular-nums mt-1 {{ $pendingCount > 0 ? 'text-[var(--zf-warn)]' : 'text-white' }}">{{ $pendingCount }}</p>
            </div>
            @if ($pendingCount === 0)
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#00B67A]/15 border border-[#00B67A]/30 px-2.5 py-1 font-mono text-[10px] text-[#00B67A] whitespace-nowrap">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#00B67A]"></span>
                    All clear
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F6B94E]/15 border border-[#F6B94E]/40 px-2.5 py-1 font-mono text-[10px] text-[#F6B94E] whitespace-nowrap">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#F6B94E] animate-pulse"></span>
                    Butuh Aksi
                </span>
            @endif
        </div>
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('console.inbox') }}" class="text-[12px] font-mono text-[var(--zf-muted)] hover:text-white whitespace-nowrap">Proses Approvals →</a>
            <span class="text-[11px] font-mono text-[var(--zf-dim)] whitespace-nowrap">{{ $pendingCount > 0 ? 'OK / BATAL' : 'Antrean kosong' }}</span>
        </div>
    </div>
</div>

<!-- Row 2: ONLY Interactive Token Usage Chart + Model/Division Donut as 2 Columns -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
    <!-- Interactive Usage Bar Chart -->
    <div class="lg:col-span-8 min-w-0 overflow-hidden rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-5 sm:p-6 flex flex-col justify-between space-y-4"
         x-data='{
            allDays: @json($usageSeries30d),
            windowDays: 14,
            showPrompt: true,
            showCompletion: true,
            hoveredIdx: null,
            get visibleDays() {
                return this.allDays.slice(-this.windowDays);
            },
            get maxVal() {
                let m = 1;
                for (const d of this.visibleDays) {
                    const v = (this.showPrompt ? d.prompt : 0) + (this.showCompletion ? d.completion : 0);
                    if (v > m) m = v;
                }
                return m;
            },
            get periodTotals() {
                let tokens = 0, prompt = 0, completion = 0, calls = 0;
                for (const d of this.visibleDays) {
                    prompt += d.prompt;
                    completion += d.completion;
                    tokens += d.total;
                    calls += d.calls;
                }
                return { tokens, prompt, completion, calls };
            },
            fmt(n) {
                return new Intl.NumberFormat("id-ID").format(n || 0);
            }
         }'>
        <div class="space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-[17px] text-white">Pemakaian Token AI Interaktif</h2>
                    <p class="text-[12px] font-mono text-[var(--zf-muted)] mt-0.5">
                        Total <span class="text-white" x-text="fmt(periodTotals.tokens)"></span> token ·
                        <span class="text-white" x-text="fmt(periodTotals.calls)"></span> eksekusi
                    </p>
                </div>

                <div class="inline-flex rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] p-0.5 text-[11px] font-mono">
                    <template x-for="w in [7, 14, 30]" :key="w">
                        <button type="button" @click="windowDays = w; hoveredIdx = null"
                                :class="windowDays === w ? 'bg-[var(--zf-accent)] text-white' : 'text-[var(--zf-muted)] hover:text-white'"
                                class="px-3 py-1 rounded-full transition cursor-pointer"
                                x-text="w + 'H'"></button>
                    </template>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 text-[12px]">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="showPrompt = !showPrompt"
                            :class="showPrompt ? 'opacity-100 border-[var(--zf-accent)]/50 bg-[var(--zf-accent)]/15' : 'opacity-45 border-[var(--zf-border)] bg-[var(--zf-surface)]'"
                            class="inline-flex items-center gap-2 px-3 py-1 rounded-full border text-white font-mono text-[11px] transition cursor-pointer">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#3B5BFF]"></span>
                        <span>Prompt (<span x-text="fmt(periodTotals.prompt)"></span>)</span>
                    </button>
                    <button type="button" @click="showCompletion = !showCompletion"
                            :class="showCompletion ? 'opacity-100 border-[#00B67A]/50 bg-[#00B67A]/15' : 'opacity-45 border-[var(--zf-border)] bg-[var(--zf-surface)]'"
                            class="inline-flex items-center gap-2 px-3 py-1 rounded-full border text-white font-mono text-[11px] transition cursor-pointer">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#00B67A]"></span>
                        <span>Completion (<span x-text="fmt(periodTotals.completion)"></span>)</span>
                    </button>
                </div>

                <a href="{{ route('console.usage') }}" class="text-[12px] font-mono text-[#9EB2FF] hover:underline">Detail Usage &amp; Filter →</a>
            </div>

            <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-[12px] font-mono min-h-[42px]">
                <template x-if="hoveredIdx !== null && visibleDays[hoveredIdx]">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-white w-full justify-between">
                        <span class="text-[#9EB2FF] font-semibold" x-text="visibleDays[hoveredIdx].date"></span>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px]">
                            <span>Prompt: <strong class="text-white" x-text="fmt(visibleDays[hoveredIdx].prompt)"></strong></span>
                            <span>Completion: <strong class="text-[#00B67A]" x-text="fmt(visibleDays[hoveredIdx].completion)"></strong></span>
                            <span>Calls: <strong class="text-[#F6B94E]" x-text="fmt(visibleDays[hoveredIdx].calls)"></strong></span>
                            <span>Avg: <strong class="text-white" x-text="fmt(visibleDays[hoveredIdx].avg_ms) + ' ms'"></strong></span>
                        </div>
                    </div>
                </template>
                <template x-if="hoveredIdx === null">
                    <span class="text-[11px] text-[var(--zf-dim)]">Arahkan kursor ke batang grafik untuk melihat rincian token, jumlah eksekusi, dan latensi per hari.</span>
                </template>
            </div>
        </div>

        <div class="space-y-2">
            <div class="h-48 flex items-end gap-1.5 sm:gap-2 pt-2 pb-1 border-b border-[var(--zf-divider)]"
                 @mouseleave="hoveredIdx = null">
                <template x-for="(day, idx) in visibleDays" :key="day.date">
                    <div class="flex-1 h-full flex flex-col justify-end items-center cursor-pointer"
                         @mouseenter="hoveredIdx = idx"
                         @click="hoveredIdx = idx">
                        <div class="w-full max-w-[28px] flex flex-col justify-end rounded-t-[6px] overflow-hidden transition-all duration-150"
                             :class="hoveredIdx === idx ? 'ring-2 ring-white/60 scale-x-105' : 'opacity-90 hover:opacity-100'"
                             :style="'height: ' + Math.max(4, Math.round((((showPrompt ? day.prompt : 0) + (showCompletion ? day.completion : 0)) / maxVal) * 100)) + '%'">
                            <div x-show="showCompletion && day.completion > 0"
                                 class="w-full bg-[#00B67A]"
                                 :style="'height: ' + Math.round((day.completion / Math.max(1, (showPrompt ? day.prompt : 0) + (showCompletion ? day.completion : 0))) * 100) + '%'"></div>
                            <div x-show="showPrompt && day.prompt > 0"
                                 class="w-full bg-[#3B5BFF]"
                                 :style="'height: ' + Math.round((day.prompt / Math.max(1, (showPrompt ? day.prompt : 0) + (showCompletion ? day.completion : 0))) * 100) + '%'"></div>
                            <div x-show="(showPrompt ? day.prompt : 0) + (showCompletion ? day.completion : 0) === 0"
                                 class="w-full h-full bg-[var(--zf-border)]/40"></div>
                        </div>
                    </div>
                </template>
            </div>
            <div class="flex justify-between text-[10px] font-mono text-[var(--zf-dim)]">
                <span x-text="visibleDays[0]?.label || ''"></span>
                <span x-text="visibleDays[Math.floor(visibleDays.length / 2)]?.label || ''"></span>
                <span x-text="visibleDays[visibleDays.length - 1]?.label || ''"></span>
            </div>
        </div>
    </div>

    <!-- Interactive Donut Chart: Per Model & Per Division -->
    <div class="lg:col-span-4 min-w-0 overflow-hidden rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-5 sm:p-6 flex flex-col justify-between space-y-4"
         x-data='{
            tab: "model",
            models: @json($byModel),
            divisions: @json($byDivision),
            palette: ["#3B5BFF", "#00B67A", "#F6B94E", "#9EB2FF", "#EF4444", "#8B5CF6"],
            activeIdx: 0,
            get items() {
                return this.tab === "model" ? this.models : this.divisions;
            },
            get totalTokens() {
                return this.items.reduce((acc, i) => acc + i.tokens, 0);
            },
            get slices() {
                const total = Math.max(1, this.totalTokens);
                const circ = 2 * Math.PI * 52;
                let offset = 0;
                return this.items.map((item, idx) => {
                    const pct = this.totalTokens > 0 ? (item.tokens / total) : 0;
                    const len = pct * circ;
                    const slice = {
                        ...item,
                        pct: Math.round(pct * 1000) / 10,
                        color: this.palette[idx % this.palette.length],
                        dasharray: `${len} ${circ}`,
                        dashoffset: -offset,
                    };
                    offset += len;
                    return slice;
                });
            },
            fmt(n) {
                return new Intl.NumberFormat("id-ID").format(n || 0);
            }
         }'>
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-display font-bold text-[17px] text-white">Distribusi Token (30H)</h2>
            <div class="inline-flex rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] p-0.5 text-[11px] font-mono">
                <button type="button" @click="tab = 'model'; activeIdx = 0"
                        :class="tab === 'model' ? 'bg-[var(--zf-accent)] text-white' : 'text-[var(--zf-muted)]'"
                        class="px-2.5 py-1 rounded-full transition cursor-pointer">Model</button>
                <button type="button" @click="tab = 'division'; activeIdx = 0"
                        :class="tab === 'division' ? 'bg-[var(--zf-accent)] text-white' : 'text-[var(--zf-muted)]'"
                        class="px-2.5 py-1 rounded-full transition cursor-pointer">Divisi</button>
            </div>
        </div>

        <template x-if="items.length > 0 && totalTokens > 0">
            <div class="space-y-4">
                <div class="relative flex items-center justify-center py-2">
                    <svg viewBox="0 0 140 140" class="w-40 h-40 -rotate-90">
                        <circle cx="70" cy="70" r="52" fill="none" stroke="var(--zf-surface)" stroke-width="18" />
                        <template x-for="(s, idx) in slices" :key="s.name">
                            <circle cx="70" cy="70" r="52" fill="none"
                                    :stroke="s.color"
                                    :stroke-width="activeIdx === idx ? 22 : 17"
                                    :stroke-dasharray="s.dasharray"
                                    :stroke-dashoffset="s.dashoffset"
                                    class="transition-all duration-200 cursor-pointer"
                                    @mouseenter="activeIdx = idx"
                                    @click="activeIdx = idx" />
                        </template>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none px-8">
                        <span class="font-mono text-[10px] uppercase text-[var(--zf-dim)] truncate max-w-[90px]" x-text="slices[activeIdx]?.name || '-'"></span>
                        <span class="font-display font-bold text-[18px] text-white tabular-nums" x-text="(slices[activeIdx]?.pct || 0) + '%'"></span>
                        <span class="font-mono text-[10px] text-[var(--zf-muted)]" x-text="fmt(slices[activeIdx]?.tokens) + ' tok'"></span>
                    </div>
                </div>

                <div class="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                    <template x-for="(s, idx) in slices" :key="s.name">
                        <button type="button" @mouseenter="activeIdx = idx" @click="activeIdx = idx"
                                :class="activeIdx === idx ? 'bg-[var(--zf-surface)] border-[var(--zf-border)]' : 'border-transparent hover:bg-[var(--zf-surface)]/50'"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-[10px] border text-left transition cursor-pointer">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="'background:' + s.color"></span>
                                <span class="font-mono text-[11px] text-white truncate" x-text="s.name"></span>
                            </div>
                            <span class="font-mono text-[11px] text-[var(--zf-muted)] shrink-0" x-text="fmt(s.tokens)"></span>
                        </button>
                    </template>
                </div>
            </div>
        </template>

        <template x-if="items.length === 0 || totalTokens === 0">
            <div class="py-12 text-center text-[13px] text-[var(--zf-dim)]">
                Belum ada catatan pemakaian token 30 hari terakhir.
            </div>
        </template>
    </div>
</div>

<!-- Row 3: Channel Traffic + Task Status & Ecosystem (Full-Width Clean Stack) -->
<div class="grid grid-cols-1 gap-6">
    <!-- Channel Traffic Chart (7 Days) -->
    <div class="min-w-0 overflow-hidden rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-5 sm:p-6 flex flex-col justify-between space-y-4"
         x-data='{
            days: @json($messageSeries7d),
            channel: "all",
            hovered: null,
            valIn(d) {
                if (this.channel === "whatsapp") return d.wa_in;
                if (this.channel === "telegram") return d.tg_in;
                return d.wa_in + d.tg_in;
            },
            valOut(d) {
                if (this.channel === "whatsapp") return d.wa_out;
                if (this.channel === "telegram") return d.tg_out;
                return d.wa_out + d.tg_out;
            },
            get maxMsg() {
                let m = 1;
                for (const d of this.days) {
                    m = Math.max(m, this.valIn(d), this.valOut(d));
                }
                return m;
            }
         }'>
        <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-[17px] text-white">Trafik Pesan Channel (7 Hari)</h2>
                    <p class="text-[12px] text-[var(--zf-muted)]">Klik atau sorot hari untuk detail inbound vs outbound.</p>
                </div>
                <div class="inline-flex rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] p-0.5 text-[11px] font-mono">
                    <button type="button" @click="channel = 'all'" :class="channel === 'all' ? 'bg-[var(--zf-accent)] text-white' : 'text-[var(--zf-muted)]'" class="px-2.5 py-1 rounded-full cursor-pointer">Semua</button>
                    <button type="button" @click="channel = 'whatsapp'" :class="channel === 'whatsapp' ? 'bg-[#00B67A] text-white' : 'text-[var(--zf-muted)]'" class="px-2.5 py-1 rounded-full cursor-pointer">WA</button>
                    <button type="button" @click="channel = 'telegram'" :class="channel === 'telegram' ? 'bg-[#3B5BFF] text-white' : 'text-[var(--zf-muted)]'" class="px-2.5 py-1 rounded-full cursor-pointer">TG</button>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono">
                <div class="flex items-center gap-4">
                    <span class="inline-flex items-center gap-1.5 text-[var(--zf-muted)]"><span class="w-2.5 h-2.5 rounded-sm bg-[#3B5BFF]"></span> Inbound</span>
                    <span class="inline-flex items-center gap-1.5 text-[var(--zf-muted)]"><span class="w-2.5 h-2.5 rounded-sm bg-[#00B67A]"></span> Outbound</span>
                </div>
                <span class="text-white" x-text="hovered !== null && days[hovered] ? (days[hovered].label + ': ' + valIn(days[hovered]) + ' masuk / ' + valOut(days[hovered]) + ' keluar') : '7 hari terakhir'"></span>
            </div>
        </div>

        <div class="overflow-x-auto pb-1">
            <div class="min-w-[300px] space-y-2">
                <div class="h-44 flex items-end gap-2 sm:gap-3 pt-2 border-b border-[var(--zf-divider)]" @mouseleave="hovered = null">
                    <template x-for="(d, idx) in days" :key="d.date">
                        <div class="flex-1 h-full flex flex-col justify-end items-center cursor-pointer"
                             @mouseenter="hovered = idx" @click="hovered = idx">
                            <div class="w-full h-full flex items-end justify-center gap-1">
                                <div class="w-2.5 sm:w-3 rounded-t-[4px] bg-[#3B5BFF] transition-all"
                                     :style="'height: ' + Math.max(4, Math.round((valIn(d) / maxMsg) * 100)) + '%'"></div>
                                <div class="w-2.5 sm:w-3 rounded-t-[4px] bg-[#00B67A] transition-all"
                                     :style="'height: ' + Math.max(4, Math.round((valOut(d) / maxMsg) * 100)) + '%'"></div>
                            </div>
                        </div>
                    </template>
                </div>
                <div class="grid grid-cols-7 text-center text-[10px] font-mono text-[var(--zf-dim)] whitespace-nowrap">
                    <template x-for="d in days" :key="d.date">
                        <span class="px-0.5" x-text="d.label"></span>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- Task Status & Workspace Inventory -->
    <div class="min-w-0 overflow-hidden rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-5 sm:p-6 flex flex-col justify-between space-y-5">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-display font-bold text-[17px] text-white">Status Tugas &amp; Ekosistem</h2>
                <span class="font-mono text-[12px] text-[var(--zf-dim)] whitespace-nowrap">Total {{ $totalTasksAll }} tugas</span>
            </div>

            <div class="space-y-3">
                @foreach ([
                    ['key' => 'completed', 'label' => 'Completed', 'color' => 'bg-[#00B67A]'],
                    ['key' => 'running', 'label' => 'Running', 'color' => 'bg-[#3B5BFF]'],
                    ['key' => 'in_review', 'label' => 'In Review', 'color' => 'bg-[#9EB2FF]'],
                    ['key' => 'queued', 'label' => 'Queued', 'color' => 'bg-[#F6B94E]'],
                    ['key' => 'failed', 'label' => 'Failed', 'color' => 'bg-[#EF4444]'],
                ] as $st)
                    @php
                        $cnt = $taskStatusCounts[$st['key']] ?? 0;
                        $pct = $totalTasksAll > 0 ? round(($cnt / $totalTasksAll) * 100) : 0;
                    @endphp
                    <div class="space-y-1">
                        <div class="flex items-center justify-between gap-3 text-[12px] font-mono">
                            <span class="text-[var(--zf-muted)] truncate">{{ $st['label'] }}</span>
                            <span class="text-white whitespace-nowrap shrink-0">{{ $cnt }} <span class="text-[var(--zf-dim)]">({{ $pct }}%)</span></span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-[var(--zf-surface)] overflow-hidden">
                            <div class="h-full {{ $st['color'] }} rounded-full transition-all" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-[var(--zf-divider)]">
            <a href="{{ route('console.knowledge') }}" class="min-w-0 overflow-hidden rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] hover:border-[var(--zf-accent)]/50 p-3.5 flex items-end justify-between gap-2 transition">
                <div class="min-w-0">
                    <p class="font-mono text-[10px] uppercase text-[var(--zf-dim)] truncate">RAG Docs</p>
                    <p class="font-mono font-bold text-[18px] text-white mt-0.5 tabular-nums">{{ $knowledgeCount }}</p>
                    <span class="inline-block font-mono text-[10px] text-[#9EB2FF]">{{ $knowledgeCount > 0 ? 'Terindeks' : 'Kosong' }}</span>
                </div>
                <x-zf-sparkline :values="$sparklines['knowledge']" color="#9EB2FF" id="sp-eco-rag" />
            </a>

            @php $mcpPct = $mcpTotalCount > 0 ? round(($mcpCount / $mcpTotalCount) * 100) : 0; @endphp
            <a href="{{ route('console.mcp') }}" class="min-w-0 overflow-hidden rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] hover:border-[var(--zf-accent)]/50 p-3.5 flex flex-col justify-between gap-2 transition">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-mono text-[10px] uppercase text-[var(--zf-dim)] truncate">MCP Aktif</p>
                    <span class="rounded-full px-2 py-0.5 font-mono text-[10px] {{ $mcpCount > 0 ? 'bg-[#00B67A]/15 text-[#00B67A]' : 'bg-[var(--zf-card)] text-[var(--zf-dim)]' }}">
                        {{ $mcpCount > 0 ? 'Online' : 'Off' }}
                    </span>
                </div>
                <p class="font-mono font-bold text-[18px] text-white tabular-nums">{{ $mcpCount }} <span class="text-[11px] font-normal text-[var(--zf-dim)]">/ {{ $mcpTotalCount }}</span></p>
                <div class="w-full h-1.5 rounded-full bg-[var(--zf-card)] overflow-hidden">
                    <div class="h-full bg-[#00B67A] rounded-full" style="width: {{ $mcpPct }}%"></div>
                </div>
            </a>

            <a href="{{ route('console.leads') }}" class="min-w-0 overflow-hidden rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] hover:border-[var(--zf-accent)]/50 p-3.5 flex items-end justify-between gap-2 transition">
                <div class="min-w-0">
                    <p class="font-mono text-[10px] uppercase text-[var(--zf-dim)] truncate">Leads CRM</p>
                    <p class="font-mono font-bold text-[18px] text-white mt-0.5 tabular-nums">{{ $leadsCount }}</p>
                    <span class="inline-block font-mono text-[10px] text-[#00B67A]">Tren 30H</span>
                </div>
                <x-zf-sparkline :values="$sparklines['leads']" color="#00B67A" id="sp-eco-leads" />
            </a>

            @php $schedPct = $schedulesTotalCount > 0 ? round(($schedulesCount / $schedulesTotalCount) * 100) : 0; @endphp
            <a href="{{ route('console.jobs') }}" class="min-w-0 overflow-hidden rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] hover:border-[var(--zf-accent)]/50 p-3.5 flex flex-col justify-between gap-2 transition">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-mono text-[10px] uppercase text-[var(--zf-dim)] truncate">Routines</p>
                    <span class="rounded-full px-2 py-0.5 font-mono text-[10px] {{ $schedulesCount > 0 ? 'bg-[#3B5BFF]/20 text-[#9EB2FF]' : 'bg-[var(--zf-card)] text-[var(--zf-dim)]' }}">
                        {{ $schedulesCount > 0 ? 'Terjadwal' : 'Standby' }}
                    </span>
                </div>
                <p class="font-mono font-bold text-[18px] text-white tabular-nums">{{ $schedulesCount }} <span class="text-[11px] font-normal text-[var(--zf-dim)]">/ {{ $schedulesTotalCount }}</span></p>
                <div class="w-full h-1.5 rounded-full bg-[var(--zf-card)] overflow-hidden">
                    <div class="h-full bg-[#3B5BFF] rounded-full" style="width: {{ $schedPct }}%"></div>
                </div>
            </a>
        </div>
    </div>
</div>

<!-- Row 4: Quick Command Bar -->
@if (auth()->user()->canEditFeature('tasks'))
    <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-5">
        <form method="POST" action="{{ route('console.command') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            @csrf
            <input type="text" name="command" required placeholder="Kirim perintah cepat ke Workspace (misal: /status, /tugas buat ringkasan, /riset tren AI)..."
                   class="flex-1 min-w-0 rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-4 py-2.5 text-[13px] text-white placeholder-[var(--zf-dim)] focus:border-[var(--zf-accent)] focus:outline-none">
            <button type="submit" class="shrink-0 px-6 py-2.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium transition">
                Jalankan Perintah
            </button>
        </form>
    </div>
@endif

<!-- Row 5: Live Tasks (Ringkas) & Pending Approvals (Full-Width Clean Stack) -->
<div class="grid grid-cols-1 gap-6">
    <div class="min-w-0 overflow-hidden rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-5 sm:p-6 flex flex-col space-y-4"
         x-data="{ statusFilter: 'all' }">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-display font-bold text-[16px] text-white">Live Tasks &amp; Cross-Review (Terbaru)</h2>
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach (['all' => 'Semua', 'completed' => 'Selesai', 'running' => 'Berjalan', 'failed' => 'Gagal'] as $fKey => $fLabel)
                    <button type="button" @click="statusFilter = '{{ $fKey }}'"
                            :class="statusFilter === '{{ $fKey }}' ? 'bg-[var(--zf-accent)] text-white' : 'bg-[var(--zf-surface)] text-[var(--zf-muted)]'"
                            class="px-2.5 py-1 rounded-full font-mono text-[10px] transition cursor-pointer">{{ $fLabel }}</button>
                @endforeach
            </div>
        </div>
        <div class="space-y-2.5 flex-1">
            @forelse ($tasks as $t)
                <div x-show="statusFilter === 'all' || statusFilter === '{{ $t->status }}'"
                     class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3.5 flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-mono text-[11px] text-[#9EB2FF] truncate">{{ $t->task_number }} · {{ $t->division }}</p>
                        <p class="truncate text-[13px] text-white mt-0.5">{{ $t->title }}</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-[var(--zf-subtle)] px-2.5 py-0.5 font-mono text-[11px] text-white">{{ $t->status }}</span>
                </div>
            @empty
                <div class="rounded-[12px] bg-[var(--zf-surface)] border border-dashed border-[var(--zf-border)] p-6 text-center text-[13px] text-[var(--zf-dim)]">
                    Belum ada tugas. Kirim perintah di atas atau melalui WhatsApp/Telegram.
                </div>
            @endforelse
        </div>
        <div class="pt-2 border-t border-[var(--zf-divider)] flex justify-end">
            <a href="{{ route('console.tasks') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[var(--zf-surface)] hover:bg-[var(--zf-subtle)] border border-[var(--zf-border)] text-[12px] font-mono text-[#9EB2FF] hover:text-white transition">
                <span>Lihat Halaman Tugas &amp; Review Lengkap →</span>
            </a>
        </div>
    </div>

    <div class="min-w-0 overflow-hidden rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-5 sm:p-6 flex flex-col space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-[16px] text-white">Persetujuan Tertunda</h2>
            <a href="{{ route('console.inbox') }}" class="text-[12px] font-mono text-[#9EB2FF] hover:underline">Semua →</a>
        </div>
        <div class="space-y-2.5 flex-1">
            @forelse ($approvals as $a)
                <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3.5 flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-mono text-[12px] text-white truncate">Kode {{ $a->approval_code }} · {{ $a->action_type }}</p>
                        <p class="text-[11px] font-mono text-[var(--zf-muted)] truncate mt-0.5">Target: {{ $a->target }}</p>
                    </div>
                    @if (auth()->user()->canEditFeature('approvals'))
                        <div class="flex gap-1.5 shrink-0">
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
                <div class="rounded-[12px] bg-[var(--zf-surface)] border border-dashed border-[var(--zf-border)] p-6 text-center text-[13px] text-[var(--zf-dim)]">
                    Tidak ada approval tertunda.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
