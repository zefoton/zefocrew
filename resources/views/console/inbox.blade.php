@extends('layouts.console')

@section('title', 'Approvals - ZefoCrew')
@section('page_title', 'Approvals (Persetujuan Manual)')

@section('content')
<div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-[17px] text-white">Antrean Persetujuan Aksi AI</h2>
            <p class="text-[13px] text-[var(--zf-muted)]">Setiap approval baru otomatis dikirim ke channel default yang aktif (kecuali jika di-silent).</p>
        </div>
        <span class="rounded-full bg-[#F6B94E]/15 px-3 py-1 font-mono text-[11px] text-[var(--zf-warn)]">
            {{ $approvals->where('status', 'pending')->count() }} pending
        </span>
    </div>

    <div class="space-y-3">
        @forelse ($approvals as $a)
            <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2.5">
                        <span class="font-mono text-[13px] font-semibold text-white">Kode {{ $a->approval_code }}</span>
                        <span class="rounded-full bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-2.5 py-0.5 font-mono text-[10px] text-[#9EB2FF]">{{ $a->status }}</span>
                    </div>
                    <p class="text-[13px] text-[var(--zf-muted)]">Aksi: <span class="font-mono text-white">{{ $a->action_type }}</span> → Target: <span class="font-mono text-white">{{ $a->target }}</span></p>
                    <p class="text-[11px] font-mono text-[var(--zf-dim)]">Kedaluwarsa: {{ $a->expires_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
                    @if ($a->execution_output)
                        <pre class="mt-2 rounded-[10px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] p-2.5 text-[11px] font-mono text-[var(--zf-muted)] whitespace-pre-wrap">{{ $a->execution_output }}</pre>
                    @endif
                </div>

                @if ($a->status === 'pending' && auth()->user()->canEditFeature('approvals'))
                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('console.approvals.decide', $a) }}">
                            @csrf
                            <input type="hidden" name="decision" value="approve">
                            <button type="submit" class="px-5 py-2 rounded-full bg-[#00B67A] hover:bg-[#009E69] text-white text-[12px] font-medium transition">OK Setujui</button>
                        </form>
                        <form method="POST" action="{{ route('console.approvals.decide', $a) }}">
                            @csrf
                            <input type="hidden" name="decision" value="reject">
                            <button type="submit" class="px-5 py-2 rounded-full bg-[#EF4444]/80 hover:bg-[#EF4444] text-white text-[12px] font-medium transition">BATAL</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <p class="text-[13px] text-[var(--zf-dim)]">Belum ada permintaan persetujuan.</p>
        @endforelse
    </div>
</div>
@endsection
