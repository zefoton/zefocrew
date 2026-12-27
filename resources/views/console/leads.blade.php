@extends('layouts.console')

@section('title', 'Leads & Klien - ZefoCrew')
@section('page_title', 'Manajemen Leads & Klien')

@section('content')
@php
    $canEdit = auth()->user()->canEditFeature('leads');
    $statusFilterOpts = [
        'all' => 'Semua Status',
        'new' => 'Baru',
        'contacted' => 'Dihubungi',
        'follow_up_h3' => 'Follow-up H+3',
        'follow_up_h7' => 'Follow-up H+7',
        'qualified' => 'Qualified',
        'won' => 'Won',
        'lost' => 'Lost',
    ];
    $formStatusOpts = collect($statusFilterOpts)->except('all')->all();
    $perPageOpts = ['15' => '15 baris', '30' => '30 baris', '50' => '50 baris', '100' => '100 baris'];
@endphp

<div x-data="{ addLeadOpen: false }" class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-[17px] text-white">Daftar Prospek & Klien ({{ $leads->total() }})</h2>
            <p class="text-[12px] text-[var(--zf-muted)]">Pantau prospek, jadwal follow-up H+3/H+7, dan profil bisnis klien.</p>
        </div>
        @if ($canEdit)
            <button type="button" @click="addLeadOpen = true"
                    class="px-5 py-2.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium shadow-[0_0_24px_-6px_rgba(59,91,255,0.7)] transition">
                + Tambah Lead
            </button>
        @endif
    </div>

    @if ($canEdit)
        <!-- Add Lead Popup Modal -->
        <div x-show="addLeadOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
            <div @click.away="addLeadOpen = false" class="w-full max-w-[540px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-5 shadow-2xl">
                <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                    <h3 class="font-display font-bold text-[18px] text-white">Tambah Prospek / Lead Baru</h3>
                    <button type="button" @click="addLeadOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
                </div>
                <form method="POST" action="{{ route('console.leads.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Nama Kontak / PIC</label>
                            <input type="text" name="name" required placeholder="Nama Kontak"
                                   class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Perusahaan (Opsional)</label>
                            <input type="text" name="company" placeholder="Nama Perusahaan"
                                   class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Kontak (WA / Email)</label>
                            <input type="text" name="contact" required placeholder="628123456789"
                                   class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Status</label>
                            <x-zf-select name="status" :options="$formStatusOpts" value="new" />
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Jadwal Follow-up</label>
                        <input type="datetime-local" name="next_follow_up_at"
                               class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2 text-[13px] text-white">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Profil Bisnis / Catatan</label>
                        <textarea name="business_profile" rows="2" placeholder="Ringkasan kebutuhan atau profil bisnis..."
                                  class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addLeadOpen = false" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)]">Batal</button>
                        <button type="submit" class="px-6 py-2 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium">Simpan Lead</button>
                    </div>
                </form>
            </div>
        </div>
    @else
        <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-4 py-3 text-[13px] text-[var(--zf-muted)]">
            Mode Read-Only: Anda dapat melihat daftar leads & klien, namun tidak memiliki izin mengubah data.
        </div>
    @endif

<div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <h2 class="font-display font-bold text-[16px] text-white">Daftar Prospek & Klien</h2>
        <form method="GET" action="{{ route('console.leads') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, perusahaan, kontak..."
                   class="rounded-[10px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] text-white w-52">
            <div class="w-40"><x-zf-select name="status" :options="$statusFilterOpts" :value="$status" :compact="true" /></div>
            <div class="w-32"><x-zf-select name="per_page" :options="$perPageOpts" :value="(string) $perPage" :compact="true" /></div>
            <button type="submit" class="px-4 py-1.5 rounded-full bg-[var(--zf-subtle)] hover:bg-[var(--zf-accent)] border border-[var(--zf-border)] text-[12px] text-white transition">
                Filter
            </button>
        </form>
    </div>

    <div class="space-y-3">
        @forelse ($leads as $lead)
            <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-3" x-data="{ editing: false }">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-[#3B5BFF]/20 text-[#9EB2FF] font-mono text-[10px] uppercase">{{ $formStatusOpts[$lead->status] ?? $lead->status }}</span>
                            <h3 class="font-medium text-[14px] text-white">{{ $lead->name }}</h3>
                            @if ($lead->company)
                                <span class="text-[12px] text-[var(--zf-muted)]">({{ $lead->company }})</span>
                            @endif
                        </div>
                        <p class="mt-1 text-[12px] font-mono text-[var(--zf-dim)]">
                            Kontak: {{ $lead->contact }}
                            @if ($lead->next_follow_up_at)
                                • Follow-up: {{ $lead->next_follow_up_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                            @endif
                        </p>
                        @if ($lead->business_profile)
                            <p class="mt-1 text-[12px] text-[var(--zf-muted)]">{{ $lead->business_profile }}</p>
                        @endif
                    </div>
                    @if ($canEdit)
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="editing = !editing"
                                    class="px-3 py-1 rounded-full bg-[var(--zf-subtle)] border border-[var(--zf-border)] text-[11px] text-white hover:border-[var(--zf-accent)]">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('console.leads.destroy', $lead) }}"
                                  @submit.prevent="zfConfirmSubmit($el, 'Hapus Lead', 'Hapus prospek {{ $lead->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1 rounded-full bg-[#EF4444]/20 text-[#FCA5A5] text-[11px]">Hapus</button>
                            </form>
                        </div>
                    @endif
                </div>

                @if ($canEdit)
                    <form x-show="editing" x-cloak method="POST" action="{{ route('console.leads.update', $lead) }}" class="pt-3 border-t border-[var(--zf-border)] grid grid-cols-1 md:grid-cols-12 gap-3">
                        @csrf
                        @method('PATCH')
                        <div class="md:col-span-3"><input type="text" name="name" value="{{ $lead->name }}" required class="w-full rounded-[10px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] text-white"></div>
                        <div class="md:col-span-3"><input type="text" name="company" value="{{ $lead->company }}" placeholder="Perusahaan" class="w-full rounded-[10px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] text-white"></div>
                        <div class="md:col-span-3"><input type="text" name="contact" value="{{ $lead->contact }}" required class="w-full rounded-[10px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] text-white"></div>
                        <div class="md:col-span-3"><x-zf-select name="status" :options="$formStatusOpts" :value="$lead->status" :compact="true" /></div>
                        <div class="md:col-span-4"><input type="datetime-local" name="next_follow_up_at" value="{{ $lead->next_follow_up_at?->format('Y-m-d\TH:i') }}" class="w-full rounded-[10px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] text-white"></div>
                        <div class="md:col-span-6"><input type="text" name="business_profile" value="{{ $lead->business_profile }}" placeholder="Profil bisnis" class="w-full rounded-[10px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] text-white"></div>
                        <div class="md:col-span-2"><button type="submit" class="w-full rounded-full bg-[var(--zf-accent)] text-white text-[12px] py-2">Simpan</button></div>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-[13px] text-[var(--zf-dim)]">Belum ada prospek atau klien.</p>
        @endforelse
    </div>

    <div>{{ $leads->links() }}</div>
</div>
</div>
@endsection
