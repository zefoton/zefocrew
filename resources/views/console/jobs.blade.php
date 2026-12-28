@extends('layouts.console')

@section('title', 'Jobs & Routines - ZefoCrew')
@section('page_title', 'Jobs, Antrean & Jadwal Otomatis')

@section('content')
@php
    $canEdit = auth()->user()->canEditFeature('jobs');
    $freqOpts = ['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'hourly' => 'Setiap Jam'];
    $modeOpts = ['0' => 'Berulang (Recurring)', '1' => 'Sekali Jalan (1x)'];
    $targetOpts = ['' => 'Chat Pribadi Pemilik (Default)'];
    foreach ($assistants as $ast) {
        $grp = $ast->parsedWhitelist()[0] ?? null;
        if ($grp) {
            $targetOpts[(string) $ast->id] = "Grup {$ast->name} ({$grp})";
        }
    }
    $dayOpts = ['1' => 'Senin', '2' => 'Selasa', '3' => 'Rabu', '4' => 'Kamis', '5' => 'Jumat', '6' => 'Sabtu', '0' => 'Minggu'];
    $dateOpts = collect(range(1, 28))->mapWithKeys(fn ($d) => [(string) $d => "Tanggal {$d}"])->toArray();
@endphp

<div x-data="{ addJobOpen: false, freq: 'daily', runOnce: '0' }"
     @zf-change.window="if ($event.detail.name === 'frequency') freq = $event.detail.value; if ($event.detail.name === 'run_once') runOnce = $event.detail.value;"
     class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-[17px] text-white">Daftar Jadwal Aktif ({{ $schedules->count() }})</h2>
            <p class="text-[12px] text-[var(--zf-muted)]">Atur rutinitas harian, mingguan, bulanan, atau per jam (WIB) tanpa sintaks cron manual.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('console.jobs.history') }}"
               class="px-4 py-2.5 rounded-full bg-[var(--zf-surface)] hover:bg-[var(--zf-card)] border border-[var(--zf-border)] text-[13px] font-medium text-[var(--zf-muted)] hover:text-white transition">
                Riwayat 1x &amp; Nonaktif ({{ $historyCount }})
            </a>
            @if ($canEdit)
                <button type="button" @click="addJobOpen = true"
                        class="px-5 py-2.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium shadow-[0_0_24px_-6px_rgba(59,91,255,0.7)] transition">
                    + Buat Jadwal
                </button>
            @endif
        </div>
    </div>

    @if ($canEdit)
    <!-- Add Schedule Popup Modal -->
    <div x-show="addJobOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
        <div @click.away="addJobOpen = false" class="w-full max-w-[520px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-5 shadow-2xl">
            <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                <h3 class="font-display font-bold text-[18px] text-white">Buat Jadwal Baru (Otomatis)</h3>
                <button type="button" @click="addJobOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
            </div>
            <form method="POST" action="{{ route('console.jobs.schedules.store') }}" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Nama Jadwal</label>
                    <input type="text" name="name" required placeholder="mis. Audit Mingguan"
                           class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Mode Eksekusi</label>
                    <x-zf-select name="run_once" :options="$modeOpts" value="0" />
                    <p x-show="runOnce === '1'" style="display: none;" class="text-[11px] text-[var(--zf-dim)]">
                        Tugas akan berjalan otomatis 1 kali lalu dinonaktifkan dan masuk ke halaman Riwayat 1x &amp; Nonaktif.
                    </p>
                </div>
                <div x-show="runOnce === '0'" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Frekuensi</label>
                            <x-zf-select name="frequency" :options="$freqOpts" value="daily" />
                        </div>
                        <div x-show="freq !== 'hourly'" class="space-y-1.5">
                            <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Jam Eksekusi (WIB)</label>
                            <input type="time" name="time" value="08:00"
                                   class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                        </div>
                    </div>
                    <div x-show="freq === 'weekly'" style="display: none;" class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Hari</label>
                        <x-zf-select name="day_of_week" :options="$dayOpts" value="1" />
                    </div>
                    <div x-show="freq === 'monthly'" style="display: none;" class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Tanggal</label>
                        <x-zf-select name="day_of_month" :options="$dateOpts" value="1" />
                    </div>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Kirim Hasil Ke</label>
                    <x-zf-select name="target_assistant_id" :options="$targetOpts" value="" />
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Instruksi Prompt</label>
                    <textarea name="prompt" rows="3" required placeholder="Instruksi prompt yang dijalankan..."
                              class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addJobOpen = false" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)]">Batal</button>
                    <button type="submit" class="px-6 py-2 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>
    @endif

<div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
    <div class="space-y-3">
        @forelse ($schedules as $s)
            <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-display font-bold text-[14px] text-white">{{ $s->name }}</span>
                        <span class="rounded-full bg-[var(--zf-subtle)] border border-[var(--zf-border)] px-2.5 py-0.5 font-mono text-[11px] text-[#9EB2FF]">{{ $s->cron_expression }}</span>
                        <span class="rounded-full px-2.5 py-0.5 font-mono text-[10px] {{ $s->run_once ? 'bg-[#F6B94E]/15 text-[#F6B94E]' : 'bg-[#3B5BFF]/15 text-[#9EB2FF]' }}">
                            {{ $s->run_once ? '1X' : 'BERULANG' }}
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
                    <p class="text-[12px] text-[var(--zf-muted)]">{{ $s->prompt }}</p>
                    <p class="text-[11px] font-mono text-[var(--zf-dim)]">Terakhir jalan: {{ $s->last_run_at?->timezone($sysTz)->format('d M Y H:i') ?? 'Belum pernah' }}</p>
                </div>
                @if ($canEdit)
                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('console.jobs.schedules.run', $s) }}">
                            @csrf
                            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[var(--zf-accent)] text-white text-[12px] font-medium">Run Now</button>
                        </form>
                        <form method="POST" action="{{ route('console.jobs.schedules.toggle', $s) }}">
                            @csrf
                            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[var(--zf-subtle)] border border-[var(--zf-border)] text-white text-[12px]">
                                {{ $s->is_active ? 'Matikan' : 'Aktifkan' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('console.jobs.schedules.destroy', $s) }}"
                              @submit.prevent="zfConfirmSubmit($el, 'Hapus Jadwal', 'Hapus jadwal {{ $s->name }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#EF4444]/20 text-[#FCA5A5] text-[12px]">Hapus</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <p class="text-[13px] text-[var(--zf-dim)]">Belum ada jadwal.</p>
        @endforelse
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-3">
        <h2 class="font-display font-bold text-[16px] text-white">Antrean Tugas Aktif</h2>
        @forelse ($queuedTasks as $qt)
            <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3 flex justify-between items-center text-[13px]">
                <span class="font-mono text-[#9EB2FF]">{{ $qt->task_number }} · {{ $qt->title }}</span>
                <span class="font-mono text-[11px] text-[var(--zf-warn)]">{{ $qt->status }}</span>
            </div>
        @empty
            <p class="text-[13px] text-[var(--zf-dim)]">Tidak ada job dalam antrean.</p>
        @endforelse
    </div>

    <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-3">
        <h2 class="font-display font-bold text-[16px] text-white">Failed Jobs ({{ $failedJobs->count() }})</h2>
        @forelse ($failedJobs as $fj)
            <div class="rounded-[12px] bg-[#EF4444]/10 border border-[#EF4444]/30 p-3 text-[12px] font-mono text-[#FCA5A5]">
                <p>{{ $fj->queue }} · {{ $fj->failed_at }}</p>
                <p class="truncate text-[11px] opacity-80">{{ Str::limit($fj->exception, 140) }}</p>
            </div>
        @empty
            <p class="text-[13px] text-[var(--zf-dim)]">Tidak ada failed jobs.</p>
        @endforelse
    </div>
</div>
</div>
@endsection
