@extends('layouts.console')

@section('title', $assistant->name . ' - Assistant Detail')
@section('page_title', 'Assistant: ' . $assistant->name)

@section('content')
@php
    $isAdmin = auth()->user()?->hasRole('admin');
    $canEditAssistant = auth()->user()?->canEditAssistant($assistant);
    $channelOpts = ['whatsapp' => 'ZefoCore WhatsApp (Grup)', 'telegram' => 'Telegram Bot (Grup)'];
    $modelOpts = ['' => '-- Pilih Model --'] + $models->mapWithKeys(fn ($m) => [$m->id => $m->display_name . ' (' . ($m->provider?->name ?? '-') . ')'])->toArray();
    $dirOpts = ['all' => 'Semua Arah', 'in' => 'Pesan Masuk (IN)', 'out' => 'Pesan Keluar (OUT)'];
    $limitOpts = ['15' => '15 baris', '30' => '30 baris', '50' => '50 baris', '100' => '100 baris'];
@endphp

<!-- Header & Tabs -->
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-3">
        <a href="{{ route('console.assistants') }}" class="px-3.5 py-1.5 rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)] hover:text-white transition">
            ← Semua Assistants
        </a>
        <span class="rounded-full px-2.5 py-0.5 font-mono text-[11px] {{ $assistant->is_active ? 'bg-[#00B67A]/15 text-[var(--zf-ok)]' : 'bg-[#6E737D]/20 text-[var(--zf-dim)]' }}">
            {{ $assistant->is_active ? 'ON' : 'OFF' }}
        </span>
        <span class="rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] px-2.5 py-0.5 font-mono text-[11px] uppercase text-[#9EB2FF]">
            {{ $assistant->channel }} · GRUP ONLY
        </span>
    </div>
</div>

<div class="flex flex-wrap items-center gap-2 border-b border-[var(--zf-divider)] pb-4">
    <a href="{{ route('console.assistants.show', ['assistant' => $assistant, 'tab' => 'overview']) }}"
       class="px-5 py-2 rounded-full text-[13px] font-medium transition {{ $tab === 'overview' ? 'bg-[var(--zf-accent)] text-white' : 'bg-[var(--zf-surface)] border border-[var(--zf-border)] text-[var(--zf-muted)] hover:text-white' }}">
        Ringkasan
    </a>
    <a href="{{ route('console.assistants.show', ['assistant' => $assistant, 'tab' => 'logs']) }}"
       class="px-5 py-2 rounded-full text-[13px] font-medium transition {{ $tab === 'logs' ? 'bg-[var(--zf-accent)] text-white' : 'bg-[var(--zf-surface)] border border-[var(--zf-border)] text-[var(--zf-muted)] hover:text-white' }}">
        Log Pesan ({{ $inCount + $outCount }})
    </a>
    @if ($canEditAssistant)
        <a href="{{ route('console.assistants.show', ['assistant' => $assistant, 'tab' => 'settings']) }}"
           class="px-5 py-2 rounded-full text-[13px] font-medium transition {{ $tab === 'settings' ? 'bg-[var(--zf-accent)] text-white' : 'bg-[var(--zf-surface)] border border-[var(--zf-border)] text-[var(--zf-muted)] hover:text-white' }}">
            Pengaturan Assistant
        </a>
    @endif
</div>

@if ($tab === 'overview')
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="zf-bento-card p-5 space-y-1">
            <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Peran</p>
            <p class="font-display font-bold text-[16px] text-white">{{ $assistant->role_title }}</p>
            <p class="text-[11px] font-mono text-[#9EB2FF]">Tag: @{{ $assistant->name }}</p>
        </div>
        <div class="zf-bento-card p-5 space-y-1">
            <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Model AI</p>
            <p class="font-mono font-bold text-[15px] text-white">{{ $assistant->aiModel?->display_name ?? 'Belum dipilih' }}</p>
            <p class="text-[11px] font-mono text-[var(--zf-muted)]">{{ $assistant->aiModel?->provider?->name ?? '-' }}</p>
        </div>
        <div class="zf-bento-card p-5 space-y-1">
            <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Pesan Masuk (Grup)</p>
            <p class="font-mono font-bold text-[24px] tabular-nums text-[#9EB2FF]">{{ number_format($inCount) }}</p>
        </div>
        <div class="zf-bento-card p-5 space-y-1">
            <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Balasan Terkirim</p>
            <p class="font-mono font-bold text-[24px] tabular-nums text-[var(--zf-ok)]">{{ number_format($outCount) }}</p>
        </div>
    </div>

    <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
        <h3 class="font-display font-bold text-[16px] text-white">Konfigurasi Whitelist & Karakter</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-[13px]">
            <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-1">
                <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">1. Whitelist Group ID</p>
                <p class="font-mono text-[#9EB2FF] break-all">{{ $assistant->whitelist_targets ?: '-' }}</p>
            </div>
            <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-1">
                <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">2. Whitelist Nomor / User Anggota</p>
                <p class="font-mono text-[#00B67A] break-all">{{ $assistant->whitelist_senders ?: 'Semua anggota grup' }}</p>
            </div>
            <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-1">
                <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Aturan Trigger di Grup</p>
                <p class="text-white">{{ $assistant->require_tag_in_group ? 'Hanya membalas saat di-tag (@' . $assistant->name . ')' : 'Membalas semua pesan di grup whitelist' }}</p>
            </div>
        </div>
        <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-1">
            <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Sifat & Karakter</p>
            <p class="text-[13px] text-[var(--zf-muted)] whitespace-pre-wrap">{{ $assistant->personality ?: 'Belum diatur.' }}</p>
        </div>
    </div>

@elseif ($tab === 'logs')
    <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-5">
        <form method="GET" action="{{ route('console.assistants.show', $assistant) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-center">
            <input type="hidden" name="tab" value="logs">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari ID pesan, Group ID, atau isi..."
                   class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white placeholder-[var(--zf-dim)]">
            <x-zf-select name="direction" :options="$dirOpts" :value="$direction" />
            <x-zf-select name="per_page" :options="$limitOpts" :value="(string) $perPage" />
            <button type="submit" class="rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium py-2.5 px-5 transition">
                Terapkan
            </button>
        </form>
    </div>

    <div x-data="{
            detailOpen: false,
            detail: {},
            openDetail(d) {
                this.detail = d;
                this.detailOpen = true;
            }
         }"
         class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
        <h3 class="font-display font-bold text-[16px] text-white">Log Pesan Grup & Aktivitas {{ $assistant->name }} ({{ $logs->total() }} total · {{ $perPage }}/halaman)</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-[12px]">
                <thead class="border-b border-[var(--zf-divider)] text-[11px] font-mono uppercase text-[var(--zf-dim)]">
                    <tr>
                        <th class="py-2.5 pr-3">Waktu (WIB)</th>
                        <th class="py-2.5 pr-3">Group ID</th>
                        <th class="py-2.5 pr-3">Arah</th>
                        <th class="py-2.5 pr-3">Status</th>
                        <th class="py-2.5 pr-3">Isi Pesan</th>
                        <th class="py-2.5 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--zf-divider)] font-mono">
                    @forelse ($logs as $log)
                        @php
                            $groupId = $log->metadata['group_id'] ?? ($log->direction === 'in' ? $log->sender_number : $log->recipient_number);
                            $member = $log->metadata['sender_member'] ?? '-';
                            $replyStatus = $log->metadata['reply_status'] ?? (($log->metadata['triggered'] ?? true) ? 'replied' : 'ignored_not_tagged');
                            $replyReason = $log->metadata['reply_reason'] ?? ($log->direction === 'out' ? 'Pesan balasan terkirim' : 'Pesan diterima');

                            $badgeClass = match ($replyStatus) {
                                'replied', 'sent' => 'bg-[#00B67A]/15 text-[var(--zf-ok)]',
                                'ignored_not_whitelisted', 'ignored_sender_not_whitelisted' => 'bg-[#F6B94E]/15 text-[var(--zf-warn)]',
                                default => 'bg-[#6E737D]/20 text-[var(--zf-dim)]',
                            };
                            $badgeLabel = match ($replyStatus) {
                                'replied' => 'DIJAWAB',
                                'sent' => 'TERKIRIM',
                                'ignored_not_whitelisted' => 'TIDAK WHITELIST GRUP',
                                'ignored_sender_not_whitelisted' => 'TIDAK WHITELIST NOMOR',
                                'ignored_not_tagged' => 'TIDAK DI-TAG',
                                default => strtoupper($replyStatus),
                            };
                            $detailPayload = [
                                'id' => $log->wa_message_id,
                                'time' => $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i:s') . ' WIB',
                                'group_id' => $groupId,
                                'member' => $member,
                                'direction' => $log->direction === 'in' ? 'MASUK' : 'KELUAR',
                                'status' => $badgeLabel,
                                'reason' => $replyReason,
                                'body' => $log->body,
                            ];
                        @endphp
                        <tr>
                            <td class="py-2.5 pr-3 text-[var(--zf-muted)] whitespace-nowrap">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d M H:i:s') }}</td>
                            <td class="py-2.5 pr-3 text-white whitespace-nowrap">{{ $groupId }}</td>
                            <td class="py-2.5 pr-3">
                                <span class="rounded-full px-2 py-0.5 text-[10px] {{ $log->direction === 'in' ? 'bg-[#3B5BFF]/20 text-[#9EB2FF]' : 'bg-[#00B67A]/20 text-[var(--zf-ok)]' }}">
                                    {{ strtoupper($log->direction) }}
                                </span>
                            </td>
                            <td class="py-2.5 pr-3 whitespace-nowrap">
                                <span class="rounded-full px-2 py-0.5 text-[10px] {{ $badgeClass }}">{{ $badgeLabel }}</span>
                            </td>
                            <td class="py-2.5 pr-3 font-sans text-[13px] text-[var(--zf-muted)] max-w-[260px]">
                                <div class="truncate" title="{{ $log->body }}">{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', (string) $log->body), 75, '...') }}</div>
                            </td>
                            <td class="py-2.5 text-right whitespace-nowrap">
                                <button type="button" @click="openDetail(@js($detailPayload))"
                                        class="px-3 py-1 rounded-full bg-[var(--zf-surface)] hover:bg-[var(--zf-accent)] border border-[var(--zf-border)] text-[11px] text-white transition">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-[var(--zf-dim)]">Belum ada log pesan untuk assistant ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $logs->links() }}</div>

        <!-- Detail Log Modal -->
        <div x-show="detailOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
            <div @click.away="detailOpen = false" class="w-full max-w-[540px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                    <h3 class="font-display font-bold text-[17px] text-white">Detail Pesan</h3>
                    <button type="button" @click="detailOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
                </div>
                <div class="space-y-2.5 text-[12px] font-mono">
                    <p class="text-[var(--zf-dim)]">Message ID: <span class="text-[#9EB2FF] break-all" x-text="detail.id"></span></p>
                    <p class="text-[var(--zf-dim)]">Waktu: <span class="text-white" x-text="detail.time"></span></p>
                    <p class="text-[var(--zf-dim)]">Group ID: <span class="text-white select-all" x-text="detail.group_id"></span></p>
                    <p class="text-[var(--zf-dim)]">Pengirim Anggota: <span class="text-white" x-text="detail.member"></span></p>
                    <p class="text-[var(--zf-dim)]">Status: <span class="text-white" x-text="detail.status + ' — ' + detail.reason"></span></p>
                </div>
                <div class="rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] p-3.5 text-[13px] text-white whitespace-pre-wrap max-h-60 overflow-y-auto" x-text="detail.body"></div>
                <div class="flex justify-end">
                    <button type="button" @click="detailOpen = false" class="px-5 py-2 rounded-full bg-[var(--zf-accent)] text-white text-[12px]">Tutup</button>
                </div>
            </div>
        </div>
    </div>

@elseif ($tab === 'settings' && $canEditAssistant)
    <div x-data="{ channel: '{{ $assistant->channel }}' }"
         @zf-change.window="if ($event.detail.name === 'channel') channel = $event.detail.value"
         class="max-w-[820px] rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-5">
        <h3 class="font-display font-bold text-[17px] text-white">Pengaturan {{ $assistant->name }}</h3>

        <form method="POST" action="{{ route('console.assistants.update', $assistant) }}" class="space-y-4">
            @csrf
            @method('PATCH')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Nama Assistant</label>
                    <input type="text" name="name" value="{{ $assistant->name }}" required
                           class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Sebagai Apa (Peran)</label>
                    <input type="text" name="role_title" value="{{ $assistant->role_title }}" required
                           class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Model AI</label>
                    <x-zf-select name="ai_model_id" :options="$modelOpts" :value="$assistant->ai_model_id ?? ''" />
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Channel (Khusus Grup)</label>
                    <x-zf-select name="channel" :options="$channelOpts" :value="$assistant->channel" />
                </div>
            </div>

            <div x-show="channel === 'whatsapp'"
                 x-data="{
                    loadingGroups: false,
                    groups: [],
                    groupError: '',
                    async fetchGroups() {
                        this.loadingGroups = true;
                        this.groupError = '';
                        try {
                            const res = await fetch('{{ route('console.channels.whatsapp.groups') }}', { headers: { 'Accept': 'application/json' } });
                            const data = await res.json();
                            if (!res.ok || !data.ok) {
                                this.groupError = data.message || 'Gagal memuat daftar grup WhatsApp.';
                                this.groups = [];
                            } else {
                                this.groups = data.groups || [];
                            }
                        } catch (e) {
                            this.groupError = 'Tidak dapat terhubung ke ZefoCore WhatsApp.';
                        } finally {
                            this.loadingGroups = false;
                        }
                    },
                    addGroup(jid) {
                        const input = this.$refs.waGroupInput;
                        const parts = input.value.split(',').map(s => s.trim()).filter(Boolean);
                        if (!parts.includes(jid)) {
                            parts.push(jid);
                            input.value = parts.join(', ');
                        }
                    }
                 }"
                 class="space-y-2 rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Whitelist Group ID WhatsApp (Khusus Grup)</label>
                    <button type="button" @click="fetchGroups()" :disabled="loadingGroups"
                            class="px-3.5 py-1 rounded-full bg-[#3B5BFF]/20 hover:bg-[#3B5BFF]/30 border border-[#3B5BFF]/40 text-[11px] font-medium text-[#9EB2FF] transition disabled:opacity-50">
                        <span x-text="loadingGroups ? 'Memuat Grup...' : 'Muat Daftar Grup'"></span>
                    </button>
                </div>
                <input type="text" x-ref="waGroupInput" name="whitelist_groups" value="{{ $assistant->channel === 'whatsapp' ? $assistant->whitelist_targets : '' }}" placeholder="120363xxx@g.us (pisahkan koma)"
                       class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                <p x-show="groupError" x-text="groupError" class="text-[11px] text-[#FCA5A5]"></p>
                <div x-show="groups.length > 0" class="flex flex-wrap gap-1.5 pt-1">
                    <template x-for="g in groups" :key="g.jid">
                        <button type="button" @click="addGroup(g.jid)"
                                class="px-2.5 py-1 rounded-full bg-[var(--zf-card)] hover:bg-[var(--zf-accent)] border border-[var(--zf-border)] text-[11px] text-white transition">
                            + <span x-text="g.name"></span> (<span class="font-mono text-[10px] text-[var(--zf-muted)]" x-text="g.jid"></span>)
                        </button>
                    </template>
                </div>
                <p class="text-[11px] text-[var(--zf-dim)]">Assistant tidak melayani chat personal. Chat personal hanya mengikuti pengaturan channel utama.</p>
            </div>

            <div x-show="channel === 'telegram'" class="space-y-1.5 rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4" style="display: none;">
                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Whitelist Group Chat ID Telegram (Terbatas di Dalam Bot)</label>
                <input type="text" name="whitelist_telegram" value="{{ $assistant->channel === 'telegram' ? $assistant->whitelist_targets : '' }}" placeholder="-100123456789 (pisahkan koma)"
                       class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
            </div>

            <div class="space-y-1.5 rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4">
                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Whitelist Nomor / User ID Anggota Grup</label>
                <input type="text" name="whitelist_senders" value="{{ $assistant->whitelist_senders }}" placeholder="6281234567890, 628987654321 (kosongkan = semua anggota grup)"
                       class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                <p class="text-[11px] text-[var(--zf-dim)]">Jika diisi, hanya nomor/user ini yang akan dijawab meski anggota lain ikut nge-tag di grup.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Rate Limit per Menit (Kosong / 0 = Unlimited)</label>
                    <input type="number" name="rate_limit_per_minute" min="0" max="1000" value="{{ $assistant->rate_limit_per_minute }}" placeholder="Kosong = Unlimited"
                           class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Memori Konteks Grup (Pesan Terakhir, 0 = Stateless)</label>
                    <input type="number" name="context_window_messages" min="0" max="50" value="{{ $assistant->context_window_messages ?? 6 }}"
                           class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Sifat & Karakter</label>
                <textarea name="personality" rows="4" class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">{{ $assistant->personality }}</textarea>
            </div>

            <div class="flex flex-wrap gap-4">
                <div x-show="channel === 'whatsapp'" x-data="{ on: {{ $assistant->require_tag_in_group ? 'true' : 'false' }} }" class="flex items-center gap-3 rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2">
                    <div>
                        <p class="text-[12px] text-white">Wajib di-tag di Grup</p>
                        <p class="text-[10px] font-mono" :class="on ? 'text-[var(--zf-ok)]' : 'text-[var(--zf-dim)]'" x-text="on ? 'ON' : 'OFF'"></p>
                    </div>
                    <input type="hidden" name="require_tag_in_group" :value="on ? 1 : 0">
                    <button type="button" @click="on = !on" :class="on ? 'bg-[#00B67A] border-[#00B67A]' : 'bg-[#2E3136] border-[#4A4E57]'"
                            class="relative inline-flex h-6 w-12 items-center rounded-full border transition-colors">
                        <span :class="on ? 'translate-x-6' : 'translate-x-1'" class="inline-block h-4 w-4 rounded-full bg-white transition-transform"></span>
                    </button>
                </div>

                <div x-data="{ on: {{ $assistant->only_log_tagged ? 'true' : 'false' }} }" class="flex items-center gap-3 rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2">
                    <div>
                        <p class="text-[12px] text-white">Hanya Catat yang Di-Tag</p>
                        <p class="text-[10px] font-mono" :class="on ? 'text-[var(--zf-ok)]' : 'text-[var(--zf-dim)]'" x-text="on ? 'ON (Hanya Tag)' : 'OFF (Semua Pesan)'"></p>
                    </div>
                    <input type="hidden" name="only_log_tagged" :value="on ? 1 : 0">
                    <button type="button" @click="on = !on" :class="on ? 'bg-[#00B67A] border-[#00B67A]' : 'bg-[#2E3136] border-[#4A4E57]'"
                            class="relative inline-flex h-6 w-12 items-center rounded-full border transition-colors">
                        <span :class="on ? 'translate-x-6' : 'translate-x-1'" class="inline-block h-4 w-4 rounded-full bg-white transition-transform"></span>
                    </button>
                </div>

                <div x-data="{ on: {{ $assistant->is_active ? 'true' : 'false' }} }" class="flex items-center gap-3 rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2">
                    <div>
                        <p class="text-[12px] text-white">Status Assistant</p>
                        <p class="text-[10px] font-mono" :class="on ? 'text-[var(--zf-ok)]' : 'text-[var(--zf-dim)]'" x-text="on ? 'ON' : 'OFF'"></p>
                    </div>
                    <input type="hidden" name="is_active" :value="on ? 1 : 0">
                    <button type="button" @click="on = !on" :class="on ? 'bg-[#00B67A] border-[#00B67A]' : 'bg-[#2E3136] border-[#4A4E57]'"
                            class="relative inline-flex h-6 w-12 items-center rounded-full border transition-colors">
                        <span :class="on ? 'translate-x-6' : 'translate-x-1'" class="inline-block h-4 w-4 rounded-full bg-white transition-transform"></span>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between pt-2">
                <button type="submit" class="px-6 py-2.5 rounded-full bg-[#00B67A] hover:bg-[#009E69] text-white text-[13px] font-medium transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>

        @if ($isAdmin)
            <div class="pt-4 border-t border-[var(--zf-divider)]">
                <form method="POST" action="{{ route('console.assistants.destroy', $assistant) }}"
                      @submit.prevent="zfConfirmSubmit($el, 'Hapus Assistant', 'Hapus assistant {{ $assistant->name }} secara permanen?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 rounded-full bg-[#EF4444]/20 text-[#FCA5A5] text-[12px]">Hapus Assistant Ini</button>
                </form>
            </div>
        @endif
    </div>
@endif
@endsection
