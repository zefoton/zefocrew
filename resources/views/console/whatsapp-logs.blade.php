@extends('layouts.console')

@section('title', 'Log WhatsApp - ZefoCrew')
@section('page_title', 'Log WhatsApp (Masuk & Keluar)')

@section('content')
@php
    $dirOpts = ['all' => 'Semua Arah', 'in' => 'Pesan Masuk (IN)', 'out' => 'Pesan Keluar (OUT)'];
    $limitOpts = ['15' => '15 baris', '30' => '30 baris', '50' => '50 baris', '100' => '100 baris'];
@endphp

<div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-5">
    <form method="GET" action="{{ route('console.whatsapp.logs') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-center">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari ID pesan, nomor, grup, atau isi..."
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
    <div class="flex items-center justify-between">
        <h2 class="font-display font-bold text-[16px] text-white">Riwayat Pesan WhatsApp ({{ $logs->total() }} total · menampilkan {{ $perPage }}/halaman)</h2>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-[12px]">
            <thead class="border-b border-[var(--zf-divider)] text-[11px] font-mono uppercase text-[var(--zf-dim)]">
                <tr>
                    <th class="py-2.5 pr-3">Waktu (WIB)</th>
                    <th class="py-2.5 pr-3">Message ID</th>
                    <th class="py-2.5 pr-3">Arah</th>
                    <th class="py-2.5 pr-3">Status</th>
                    <th class="py-2.5 pr-3">Pengirim / Tujuan</th>
                    <th class="py-2.5 pr-3">Isi Pesan</th>
                    <th class="py-2.5 text-right">Detail</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--zf-divider)] font-mono">
                @forelse ($logs as $log)
                    @php
                        $replyStatus = $log->metadata['reply_status'] ?? ($log->direction === 'out' ? 'sent' : (($log->metadata['ignored'] ?? false) ? 'ignored_not_whitelisted' : 'replied'));
                        $replyReason = $log->metadata['reply_reason'] ?? ($log->direction === 'out' ? 'Pesan keluar' : 'Pesan masuk');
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
                            'target' => $log->direction === 'in' ? $log->sender_number : $log->recipient_number,
                            'member' => $log->metadata['sender_member'] ?? '-',
                            'status' => $badgeLabel,
                            'reason' => $replyReason,
                            'body' => $log->body,
                        ];
                    @endphp
                    <tr>
                        <td class="py-2.5 pr-3 text-[var(--zf-muted)] whitespace-nowrap">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d M H:i:s') }}</td>
                        <td class="py-2.5 pr-3 text-[#9EB2FF] whitespace-nowrap">{{ $log->wa_message_id }}</td>
                        <td class="py-2.5 pr-3">
                            <span class="rounded-full px-2 py-0.5 text-[10px] {{ $log->direction === 'in' ? 'bg-[#3B5BFF]/20 text-[#9EB2FF]' : 'bg-[#00B67A]/20 text-[var(--zf-ok)]' }}">
                                {{ strtoupper($log->direction) }}
                            </span>
                        </td>
                        <td class="py-2.5 pr-3 whitespace-nowrap">
                            <span class="rounded-full px-2 py-0.5 text-[10px] {{ $badgeClass }}">{{ $badgeLabel }}</span>
                        </td>
                        <td class="py-2.5 pr-3 text-white whitespace-nowrap">{{ $log->direction === 'in' ? $log->sender_number : $log->recipient_number }}</td>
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
                    <tr><td colspan="7" class="py-6 text-center text-[var(--zf-dim)]">Belum ada log pesan WhatsApp.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $logs->links() }}</div>

    <!-- Detail Modal -->
    <div x-show="detailOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
        <div @click.away="detailOpen = false" class="w-full max-w-[540px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                <h3 class="font-display font-bold text-[17px] text-white">Detail Pesan WhatsApp</h3>
                <button type="button" @click="detailOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
            </div>
            <div class="space-y-2 text-[12px] font-mono">
                <p class="text-[var(--zf-dim)]">Message ID: <span class="text-[#9EB2FF] break-all" x-text="detail.id"></span></p>
                <p class="text-[var(--zf-dim)]">Waktu: <span class="text-white" x-text="detail.time"></span></p>
                <p class="text-[var(--zf-dim)]">Nomor / Group ID: <span class="text-white select-all" x-text="detail.target"></span></p>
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
@endsection
