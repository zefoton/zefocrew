@extends('layouts.console')

@section('title', 'Tambah Assistant - ZefoCrew')
@section('page_title', 'Tambah Assistant Baru (Khusus Grup)')

@section('content')
@php
    $channelOpts = ['whatsapp' => 'ZefoCore WhatsApp (Grup)', 'telegram' => 'Telegram Bot (Grup)'];
    $modelOpts = ['' => '-- Pilih Model --'] + $models->mapWithKeys(fn ($m) => [$m->id => $m->display_name . ' (' . ($m->provider?->name ?? '-') . ')'])->toArray();
@endphp

<div x-data="{ channel: 'whatsapp' }"
     @zf-change.window="if ($event.detail.name === 'channel') channel = $event.detail.value"
     class="max-w-[820px] rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-5">
    <div class="flex items-center justify-between gap-4 border-b border-[var(--zf-divider)] pb-4">
        <div>
            <h2 class="font-display font-bold text-[17px] text-white">Konfigurasi Assistant Baru</h2>
            <p class="text-[12px] text-[var(--zf-muted)]">Assistant hanya bekerja di dalam grup yang masuk whitelist. Chat personal ditangani pengaturan channel.</p>
        </div>
        <a href="{{ route('console.assistants') }}" class="shrink-0 px-4 py-2 rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)] hover:text-white transition">
            ← Kembali
        </a>
    </div>

    <form method="POST" action="{{ route('console.assistants.store') }}" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Nama Assistant</label>
                <input type="text" name="name" required placeholder="mis. ZefoCS"
                       class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
            </div>
            <div class="space-y-1.5">
                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Sebagai Apa (Peran)</label>
                <input type="text" name="role_title" required placeholder="mis. Customer Support Grup"
                       class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Model AI</label>
                <x-zf-select name="ai_model_id" :options="$modelOpts" value="" placeholder="Pilih Model AI..." />
            </div>
            <div class="space-y-1.5">
                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Channel</label>
                <x-zf-select name="channel" :options="$channelOpts" value="whatsapp" />
            </div>
        </div>

        <!-- WhatsApp Group Whitelist ONLY -->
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
             class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Whitelist Group ID WhatsApp</label>
                <button type="button" @click="fetchGroups()" :disabled="loadingGroups"
                        class="px-3.5 py-1 rounded-full bg-[#3B5BFF]/20 hover:bg-[#3B5BFF]/30 border border-[#3B5BFF]/40 text-[11px] font-medium text-[#9EB2FF] transition disabled:opacity-50">
                    <span x-text="loadingGroups ? 'Memuat Grup...' : 'Muat Daftar Grup'"></span>
                </button>
            </div>
            <input type="text" x-ref="waGroupInput" name="whitelist_groups" placeholder="120363xxx@g.us (pisahkan koma jika lebih dari satu)"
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
            <p class="text-[11px] text-[var(--zf-dim)]">Khusus grup. Pesan personal/DM tidak akan dibalas oleh Assistant.</p>
        </div>

        <!-- Telegram Group Whitelist ONLY -->
        <div x-show="channel === 'telegram'" class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-1.5" style="display: none;">
            <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Whitelist Group Chat ID Telegram (Terbatas di Dalam Bot)</label>
            <input type="text" name="whitelist_telegram" placeholder="-100123456789 (pisahkan koma)"
                   class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
        </div>

        <!-- 2nd Whitelist: Allowed Member Numbers / User IDs inside those Groups -->
        <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-1.5">
            <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Whitelist Nomor / User ID Anggota Grup</label>
            <input type="text" name="whitelist_senders" placeholder="mis. 6281234567890, 628987654321 (atau User ID Telegram)"
                   class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
            <p class="text-[11px] text-[var(--zf-dim)]">Jika diisi, hanya nomor/user ini yang akan dijawab meski orang lain ikut nge-tag di grup.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Rate Limit per Menit (Kosong / 0 = Unlimited)</label>
                <input type="number" name="rate_limit_per_minute" min="0" max="1000" placeholder="Kosong = Unlimited"
                       class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
            </div>
            <div class="space-y-1.5">
                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Memori Konteks Grup (Jumlah Pesan Terakhir, 0 = Stateless)</label>
                <input type="number" name="context_window_messages" min="0" max="50" value="6"
                       class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
            </div>
        </div>

        <div class="space-y-1.5">
            <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Sifat & Karakter (System Prompt)</label>
            <textarea name="personality" rows="4" placeholder="mis. Ramah, ringkas maksimal 3 kalimat, gunakan bahasa Indonesia santai tapi sopan..."
                      class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white placeholder-[var(--zf-dim)]"></textarea>
        </div>

        <div class="flex flex-wrap items-center gap-4 pt-1">
            <div x-show="channel === 'whatsapp'" x-data="{ on: true }" class="flex items-center gap-3 rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2">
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
            <div x-data="{ on: false }" class="flex items-center gap-3 rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2">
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
            <div x-data="{ on: true }" class="flex items-center gap-3 rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2">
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

        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('console.assistants') }}" class="px-5 py-2.5 rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] text-[13px] text-[var(--zf-muted)] hover:text-white transition">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium transition">
                Simpan Assistant
            </button>
        </div>
    </form>
</div>
@endsection
