@extends('layouts.console')

@section('title', 'Pengaturan - ZefoCrew')
@section('page_title', 'Pengaturan Sistem')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Internal Settings Sidebar -->
    <aside class="lg:col-span-3 rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-3 h-fit space-y-1">
        @php
            $settingsTabs = [
                'security' => ['label' => 'Keamanan & Token', 'icon' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
                'appearance' => ['label' => 'Tampilan', 'icon' => 'M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z'],
                'providers' => ['label' => 'AI Providers', 'icon' => 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                'channels' => ['label' => 'Channels & Default', 'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
                'notifications' => ['label' => 'Notifikasi & Silent', 'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
                'google' => ['label' => 'Google Calendar & Email', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                'backup' => ['label' => 'Backup & Restore', 'icon' => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12'],
                'audit' => ['label' => 'Audit Log', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ];
        @endphp
        @foreach ($settingsTabs as $key => $meta)
            <a href="{{ route('console.settings', ['tab' => $key]) }}"
               class="flex items-center gap-2.5 px-4 py-2.5 rounded-[12px] text-[13px] font-medium transition {{ $tab === $key ? 'bg-[var(--zf-accent)] text-white' : 'text-[var(--zf-muted)] hover:bg-[var(--zf-surface)] hover:text-white' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $meta['icon'] }}" />
                </svg>
                <span>{{ $meta['label'] }}</span>
            </a>
        @endforeach
    </aside>

    <!-- Settings Content -->
    <div class="lg:col-span-9 space-y-6">
        @if ($tab === 'security')
            <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-5">
                <h2 class="font-display font-bold text-[17px] text-white">Keamanan & Kontrol Token</h2>
                <form method="POST" action="{{ route('console.settings.security') }}" class="space-y-4 max-w-[540px]">
                    @csrf
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Batas Token Harian</label>
                        <input type="number" name="daily_token_limit" value="{{ $securitySettings['daily_token_limit'] ?? 2000000 }}" required
                               class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Zona Waktu Sistem (Default UTC+7 Asia/Jakarta)</label>
                        <x-zf-select name="timezone" :options="$timezones" :value="$currentTimezone" />
                        <p class="text-[11px] text-[var(--zf-dim)]">Dipakai untuk jam realtime di navbar, eksekusi Jobs/Cron, dan briefing otomatis.</p>
                    </div>
                    @foreach ([['require_manual_approval', 'Wajib Approval Manual untuk Aksi AI'], ['scrub_secrets', 'Sensor Otomatis API Key & Password sebelum dikirim ke AI']] as [$k, $lbl])
                        @php $on = (bool) ($securitySettings[$k] ?? true); @endphp
                        <div x-data="{ on: {{ $on ? 'true' : 'false' }} }" class="flex items-center justify-between rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4">
                            <span class="text-[13px] text-white">{{ $lbl }}</span>
                            <input type="hidden" name="{{ $k }}" :value="on ? 1 : 0">
                            <button type="button" @click="on = !on" :class="on ? 'bg-[#00B67A]' : 'bg-[#2E3136]'"
                                    class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors duration-200">
                                <span :class="on ? 'translate-x-5' : 'translate-x-0.5'" class="inline-block h-5 w-5 mt-0.5 rounded-full bg-white transition-transform duration-200"></span>
                            </button>
                        </div>
                    @endforeach
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-[var(--zf-accent)] text-white text-[13px] font-medium">Simpan Keamanan</button>
                </form>
            </div>
        @elseif ($tab === 'appearance')
            <div x-data="{ theme: window.getZefoTheme ? window.getZefoTheme() : 'system' }"
                 class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-5 sm:p-6 space-y-5">
                <div>
                    <h2 class="font-display font-bold text-[17px] text-white">Tema Tampilan</h2>
                    <p class="text-[12px] text-[var(--zf-muted)]">Pilih mode gelap, terang, atau otomatis mengikuti pengaturan device Anda.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 max-w-[600px]">
                    @foreach ([
                        ['key' => 'system', 'label' => 'Ikuti Device', 'desc' => 'Otomatis', 'icon' => 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                        ['key' => 'dark', 'label' => 'Mode Gelap', 'desc' => 'Dark', 'icon' => 'M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z'],
                        ['key' => 'light', 'label' => 'Mode Terang', 'desc' => 'Light', 'icon' => 'M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z'],
                    ] as $opt)
                        <button type="button"
                                @click="theme = '{{ $opt['key'] }}'; window.setZefoTheme('{{ $opt['key'] }}')"
                                :class="theme === '{{ $opt['key'] }}' ? 'bg-[var(--zf-accent)] border-[var(--zf-accent)] text-white' : 'bg-[var(--zf-surface)] border-[var(--zf-border)] text-[var(--zf-muted)] hover:text-white'"
                                class="flex items-center gap-3 rounded-[14px] border px-4 py-3.5 text-left transition">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $opt['icon'] }}" />
                            </svg>
                            <div class="min-w-0">
                                <span class="block text-[13px] font-semibold leading-tight">{{ $opt['label'] }}</span>
                                <span class="block text-[11px] font-mono opacity-75">{{ $opt['desc'] }}</span>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>
        @elseif ($tab === 'providers')
            <!-- Test & Load Models BEFORE Save -->
            <div x-data="providerProbeApp(@js($templates))" class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-5">
                <div>
                    <h2 class="font-display font-bold text-[17px] text-white">Tambah AI Provider (Test & Load Dulu)</h2>
                    <p class="text-[12px] text-[var(--zf-muted)]">Isi Nama Provider, Base URL, dan API Key, lalu klik <strong>Test & Load Models</strong>. Provider hanya bisa disimpan setelah tes koneksi berhasil.</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    @foreach ($templates as $key => $tpl)
                        <button type="button" @click="pick('{{ $key }}')"
                                :class="selected === '{{ $key }}' ? 'bg-[var(--zf-accent)] text-white border-[var(--zf-accent)]' : 'bg-[var(--zf-surface)] text-[var(--zf-muted)] border-[var(--zf-border)] hover:text-white'"
                                class="px-3.5 py-1.5 rounded-full border text-[12px] font-mono transition">
                            {{ $tpl['label'] }}
                        </button>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('console.settings.providers.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="template" x-model="selected">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <input type="text" name="name" x-model="name" required placeholder="Nama Provider (mis. DeepSeek Reseller)"
                               class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                        <input type="url" name="base_url" x-model="baseUrl" @input="verified = false" required placeholder="https://api.example.com/v1"
                               class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                        <input type="password" name="api_key" x-model="apiKey" @input="verified = false" required placeholder="API Key (sk-...)"
                               class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button" @click="probe()" :disabled="probing"
                                class="px-5 py-2.5 rounded-full bg-[var(--zf-surface)] hover:bg-[var(--zf-subtle)] border border-[var(--zf-border)] text-[13px] text-white transition">
                            <span x-text="probing ? 'Mengetes...' : '1. Test & Load Models'"></span>
                        </button>

                        <button type="submit" x-show="verified"
                                class="px-6 py-2.5 rounded-full bg-[#00B67A] hover:bg-[#009E69] text-white text-[13px] font-medium transition" style="display: none;">
                            2. Simpan Provider & Models
                        </button>
                    </div>

                    <div x-show="probeMessage" :class="verified ? 'bg-[#00B67A]/15 border-[#00B67A]/40 text-[#6EE7B7]' : 'bg-[#EF4444]/15 border-[#EF4444]/40 text-[#FCA5A5]'"
                         class="rounded-[12px] border px-4 py-2.5 text-[12px] font-mono" style="display: none;" x-text="probeMessage"></div>

                    <div x-show="probedModels.length > 0" class="max-h-28 overflow-y-auto rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3 flex flex-wrap gap-1.5" style="display: none;">
                        <template x-for="m in probedModels" :key="m">
                            <span class="rounded-full bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-2.5 py-0.5 font-mono text-[10px] text-[#9EB2FF]" x-text="m"></span>
                        </template>
                    </div>
                </form>
            </div>

            <!-- Saved Providers -->
            @php
                $tplOpts = collect($templates)->mapWithKeys(fn ($t, $k) => [$k => $t['label']])->toArray();
            @endphp
            <div x-data="{
                    editOpen: false,
                    editAction: '',
                    editName: '',
                    editTemplate: 'openai',
                    editBaseUrl: '',
                    editActive: true,
                    openEdit(p) {
                        this.editAction = p.action;
                        this.editName = p.name;
                        this.editTemplate = p.template;
                        this.editBaseUrl = p.base_url;
                        this.editActive = !!p.is_active;
                        this.editOpen = true;
                        this.$nextTick(() => {
                            window.dispatchEvent(new CustomEvent('zf-set-select', { detail: { name: 'template', value: p.template } }));
                        });
                    }
                }">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    @foreach ($providers as $p)
                        @php
                            $pPayload = [
                                'action' => route('console.settings.providers.update', $p),
                                'name' => $p->name,
                                'template' => $p->template,
                                'base_url' => $p->base_url,
                                'is_active' => (bool) $p->is_active,
                            ];
                        @endphp
                        <div class="zf-bento-card p-5 space-y-3">
                            <div class="flex items-start justify-between">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="font-display font-bold text-[16px] text-white">{{ $p->name }}</h3>
                                        <span class="rounded-full px-2 py-0.5 font-mono text-[10px] {{ $p->is_active ? 'bg-[#00B67A]/15 text-[var(--zf-ok)]' : 'bg-[#6E737D]/20 text-[var(--zf-dim)]' }}">
                                            {{ $p->is_active ? 'ON' : 'OFF' }}
                                        </span>
                                    </div>
                                    <p class="font-mono text-[11px] text-[var(--zf-muted)] mt-0.5">{{ $p->base_url }}</p>
                                    <p class="font-mono text-[11px] text-[var(--zf-dim)]">Key: {{ $p->maskedKey() }}</p>
                                </div>
                                <span class="rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] px-2.5 py-0.5 font-mono text-[10px] text-[#9EB2FF]">{{ count($p->available_models ?? []) }} models</span>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <button type="button" @click="openEdit(@js($pPayload))" class="px-3.5 py-1.5 rounded-full bg-[var(--zf-surface)] hover:bg-[var(--zf-subtle)] border border-[var(--zf-border)] text-white text-[12px] transition">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('console.settings.providers.load', $p) }}">
                                    @csrf
                                    <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[var(--zf-accent)] text-white text-[12px]">Sync Models</button>
                                </form>
                                <form method="POST" action="{{ route('console.settings.providers.destroy', $p) }}"
                                      @submit.prevent="zfConfirmSubmit($el, 'Hapus Provider', 'Hapus provider {{ $p->name }} beserta seluruh modelnya?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#EF4444]/20 text-[#FCA5A5] text-[12px]">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Edit Provider Popup Modal -->
                <div x-show="editOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
                    <div @click.away="editOpen = false" class="w-full max-w-[520px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-5 shadow-2xl">
                        <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                            <h3 class="font-display font-bold text-[18px] text-white">Edit AI Provider</h3>
                            <button type="button" @click="editOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
                        </div>

                        <form method="POST" :action="editAction" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <div class="space-y-1.5">
                                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Nama Provider</label>
                                <input type="text" name="name" x-model="editName" required
                                       class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Template</label>
                                <x-zf-select name="template" :options="$tplOpts" value="openai" />
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Base URL</label>
                                <input type="url" name="base_url" x-model="editBaseUrl" required
                                       class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">API Key Baru (opsional)</label>
                                <input type="password" name="api_key" placeholder="Kosongkan jika tidak ingin mengubah API key"
                                       class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                            </div>

                            <div class="flex items-center justify-between rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-4 py-3">
                                <div>
                                    <p class="text-[13px] font-medium text-white">Status Provider</p>
                                    <p class="text-[11px] font-mono" :class="editActive ? 'text-[var(--zf-ok)]' : 'text-[var(--zf-dim)]'" x-text="editActive ? 'ON (Aktif)' : 'OFF (Nonaktif)'"></p>
                                </div>
                                <input type="hidden" name="is_active" :value="editActive ? 1 : 0">
                                <button type="button" @click="editActive = !editActive"
                                        :class="editActive ? 'bg-[#00B67A] border-[#00B67A]' : 'bg-[#2E3136] border-[#4A4E57]'"
                                        class="relative inline-flex h-6 w-12 items-center rounded-full border transition-colors duration-200 cursor-pointer">
                                    <span :class="editActive ? 'translate-x-6' : 'translate-x-1'"
                                          class="inline-block h-4 w-4 rounded-full bg-white shadow transition-transform duration-200"></span>
                                </button>
                            </div>

                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" @click="editOpen = false" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[13px] text-[var(--zf-muted)]">Batal</button>
                                <button type="submit" class="px-5 py-2 rounded-full bg-[#00B67A] hover:bg-[#009E69] text-white text-[13px] font-medium transition">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <script>
            function providerProbeApp(templates) {
                return {
                    templates,
                    selected: 'openai',
                    name: 'OpenAI',
                    baseUrl: 'https://api.openai.com/v1',
                    apiKey: '',
                    probing: false,
                    verified: false,
                    probeMessage: '',
                    probedModels: [],
                    pick(key) {
                        this.selected = key;
                        this.name = this.templates[key].label;
                        this.baseUrl = this.templates[key].base_url;
                        this.verified = false;
                        this.probedModels = [];
                        this.probeMessage = '';
                    },
                    async probe() {
                        this.probing = true;
                        this.verified = false;
                        this.probeMessage = '';
                        try {
                            const res = await fetch('{{ route('console.settings.providers.probe') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                    'Accept': 'application/json',
                                },
                                body: JSON.stringify({ template: this.selected, base_url: this.baseUrl, api_key: this.apiKey }),
                            });
                            const data = await res.json();
                            this.verified = !!data.ok;
                            this.probeMessage = data.message || 'Gagal mengetes koneksi.';
                            this.probedModels = data.models || [];
                        } catch (e) {
                            this.probeMessage = 'Gagal menghubungi server.';
                        } finally {
                            this.probing = false;
                        }
                    }
                };
            }
            </script>
        @elseif ($tab === 'channels')
            @php $channelOpts = ['whatsapp' => 'ZefoCore WhatsApp', 'telegram' => 'Telegram Bot']; @endphp
            <!-- Default Active Channel -->
            <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-3">
                <h2 class="font-display font-bold text-[16px] text-white">Channel Default untuk Approval & Notifikasi</h2>
                <form method="POST" action="{{ route('console.settings.channels.default') }}" class="flex flex-col sm:flex-row gap-3 items-center max-w-[520px]">
                    @csrf
                    <x-zf-select name="default_channel" :options="$channelOpts" :value="$defaultChannel" />
                    <button type="submit" class="shrink-0 px-6 py-2.5 rounded-full bg-[var(--zf-accent)] text-white text-[13px] font-medium">Jadikan Default</button>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6"
                 x-data="{
                    qrOpen: false,
                    qrLoading: false,
                    qrImage: '',
                    qrMessage: '',
                    waState: '{{ $waDeviceStatus['state'] ?? 'disconnected' }}',
                    waJid: '{{ $waDeviceStatus['jid'] ?? '' }}',
                    pollTimer: null,
                    async openQrModal() {
                        this.qrOpen = true;
                        this.qrLoading = true;
                        this.qrImage = '';
                        this.qrMessage = '';
                        try {
                            const res = await fetch('{{ route('console.settings.channels.whatsapp.qr') }}', {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                    'Accept': 'application/json',
                                }
                            });
                            const data = await res.json();
                            if (data.already_connected) {
                                this.waState = 'logged_in';
                                this.waJid = data.jid || '';
                                this.qrMessage = 'Perangkat sudah terhubung.';
                            } else if (data.ok && data.qr_data_uri) {
                                this.qrImage = data.qr_data_uri;
                                this.startPolling();
                            } else {
                                this.qrMessage = data.message || 'Gagal memuat QR code.';
                            }
                        } catch (e) {
                            this.qrMessage = 'Gagal menghubungi server.';
                        } finally {
                            this.qrLoading = false;
                        }
                    },
                    startPolling() {
                        this.stopPolling();
                        this.pollTimer = setInterval(async () => {
                            if (!this.qrOpen) { this.stopPolling(); return; }
                            try {
                                const res = await fetch('{{ route('console.settings.channels.whatsapp.status') }}');
                                const st = await res.json();
                                if (st.state === 'logged_in') {
                                    this.waState = 'logged_in';
                                    this.waJid = st.jid || '';
                                    this.qrImage = '';
                                    this.qrMessage = 'WhatsApp berhasil terhubung!';
                                    this.stopPolling();
                                }
                            } catch (e) {}
                        }, 3000);
                    },
                    stopPolling() {
                        if (this.pollTimer) { clearInterval(this.pollTimer); this.pollTimer = null; }
                    }
                 }">
                <!-- ZefoCore WhatsApp (Linked Device QR) -->
                <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-display font-bold text-[17px] text-white">WhatsApp Linked Device</h2>
                        <span class="rounded-full px-2.5 py-0.5 font-mono text-[10px]"
                              :class="waState === 'logged_in' ? 'bg-[#00B67A]/15 text-[var(--zf-ok)]' : 'bg-[#F6B94E]/15 text-[var(--zf-warn)]'"
                              x-text="waState === 'logged_in' ? 'TERHUBUNG' : 'BELUM SCAN QR'"></span>
                    </div>

                    <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3.5 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-[12px]">
                            <p class="text-white font-medium" x-text="waState === 'logged_in' ? ('Perangkat: ' + (waJid || 'Aktif')) : 'Scan QR untuk menautkan WhatsApp'"></p>
                            <p class="text-[11px] font-mono text-[var(--zf-dim)]">Buka WhatsApp → Perangkat Tertaut → Tautkan</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="openQrModal()"
                                    class="px-4 py-1.5 rounded-full bg-[#00B67A] hover:bg-[#009E69] text-white text-[12px] font-medium transition">
                                Scan QR
                            </button>
                            <form x-show="waState === 'logged_in'" method="POST" action="{{ route('console.settings.channels.whatsapp.logout') }}"
                                  @submit.prevent="zfConfirmSubmit($el, 'Putuskan Perangkat', 'Putuskan tautan perangkat WhatsApp ini?', 'Ya, Putuskan')" style="display: none;">
                                @csrf
                                <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#EF4444]/20 text-[#FCA5A5] text-[12px]">Putuskan</button>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('console.settings.channels.whatsapp') }}" class="space-y-3">
                        @csrf
                        <div x-data="{ on: {{ ($waChannel?->is_active ?? true) ? 'true' : 'false' }} }" class="flex items-center justify-between rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5">
                            <span class="text-[13px] text-white">Aktifkan WhatsApp</span>
                            <input type="hidden" name="is_active" :value="on ? 1 : 0">
                            <button type="button" @click="on = !on" :class="on ? 'bg-[#00B67A]' : 'bg-[#2E3136]'" class="relative inline-flex h-6 w-11 rounded-full transition-colors">
                                <span :class="on ? 'translate-x-5' : 'translate-x-0.5'" class="inline-block h-5 w-5 mt-0.5 rounded-full bg-white transition-transform"></span>
                            </button>
                        </div>
                        <input type="hidden" name="gowa_base_url" value="{{ $waSettings['gowa_base_url'] }}">
                        <div class="space-y-1">
                            <label class="block text-[11px] font-mono text-[var(--zf-dim)]">Nomor Pemilik</label>
                            <input type="text" name="owner_number" value="{{ $waSettings['owner_number'] }}" required placeholder="628..."
                                   class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-mono text-[var(--zf-dim)]">Whitelist ID Grup (opsional)</label>
                            <input type="text" name="allowed_group_ids" value="{{ $waSettings['allowed_group_ids'] ?? '' }}" placeholder="120363xxx@g.us, pisahkan koma"
                                   class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                        </div>
                        <button type="submit" class="px-5 py-2 rounded-full bg-[var(--zf-accent)] text-white text-[13px] font-medium">Simpan WhatsApp</button>
                    </form>
                </div>

                <!-- Telegram Bot (Hanya Bot Token & Whitelist User/Chat ID) -->
                <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display font-bold text-[17px] text-white">Telegram Bot</h2>
                        <span class="rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] px-2.5 py-0.5 font-mono text-[10px] text-[#9EB2FF]">TOKEN + USER ID</span>
                    </div>
                    <p class="text-[12px] text-[var(--zf-muted)]">Cukup masukkan <strong>Bot Token</strong> dari @BotFather dan <strong>Whitelist User / Chat ID</strong>. Webhook dipasang otomatis saat disimpan.</p>

                    <form method="POST" action="{{ route('console.settings.channels.telegram') }}" class="space-y-3">
                        @csrf
                        <div x-data="{ on: {{ ($tgChannel?->is_active ?? false) ? 'true' : 'false' }} }" class="flex items-center justify-between rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5">
                            <span class="text-[13px] text-white">Aktifkan Telegram</span>
                            <input type="hidden" name="is_active" :value="on ? 1 : 0">
                            <button type="button" @click="on = !on" :class="on ? 'bg-[#00B67A]' : 'bg-[#2E3136]'" class="relative inline-flex h-6 w-11 rounded-full transition-colors">
                                <span :class="on ? 'translate-x-5' : 'translate-x-0.5'" class="inline-block h-5 w-5 mt-0.5 rounded-full bg-white transition-transform"></span>
                            </button>
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-mono text-[var(--zf-dim)]">Bot Token</label>
                            <input type="password" name="bot_token" placeholder="123456:ABC... (kosongkan jika tidak diubah)"
                                   class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-mono text-[var(--zf-dim)]">Whitelist User / Chat ID</label>
                            <input type="text" name="allowed_chat_ids" value="{{ $tgSettings['allowed_chat_ids'] ?? '' }}" required placeholder="123456789, -100xxx (pisahkan koma)"
                                   class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                        </div>
                        <button type="submit" class="px-5 py-2 rounded-full bg-[var(--zf-accent)] text-white text-[13px] font-medium">Simpan & Pasang Webhook</button>
                    </form>
                    <form method="POST" action="{{ route('console.settings.channels.telegram.test') }}">
                        @csrf
                        <button type="submit" class="px-4 py-1.5 rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] text-[12px] text-white">Test Bot Telegram</button>
                    </form>
                </div>

                <!-- QR Code Scan Modal -->
                <div x-show="qrOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
                    <div @click.away="qrOpen = false; stopPolling()" class="w-full max-w-[380px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-4 text-center shadow-2xl">
                        <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                            <h3 class="font-display font-bold text-[17px] text-white">Scan QR WhatsApp</h3>
                            <button type="button" @click="qrOpen = false; stopPolling()" class="text-[var(--zf-muted)] hover:text-white">✕</button>
                        </div>

                        <div x-show="qrLoading" class="py-12 text-[13px] font-mono text-[#9EB2FF]">Membuat QR code...</div>

                        <template x-if="qrImage">
                            <div class="space-y-3">
                                <div class="inline-block rounded-[16px] bg-white p-3">
                                    <img :src="qrImage" alt="QR Code WhatsApp" class="w-56 h-56 mx-auto">
                                </div>
                                <p class="text-[12px] text-[var(--zf-muted)]">Scan QR dari menu <strong>Perangkat Tertaut</strong> di WhatsApp Anda. Status akan terupdate otomatis.</p>
                            </div>
                        </template>

                        <div x-show="qrMessage" class="rounded-[12px] bg-[#00B67A]/15 border border-[#00B67A]/40 px-4 py-3 text-[13px] text-[#6EE7B7]" x-text="qrMessage" style="display: none;"></div>

                        <div class="flex justify-center gap-2 pt-1">
                            <button type="button" @click="openQrModal()" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[12px] text-white">Refresh QR</button>
                            <button type="button" @click="qrOpen = false; stopPolling()" class="px-4 py-2 rounded-full bg-[var(--zf-accent)] text-[12px] text-white">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        @elseif ($tab === 'notifications')
            @php $notifChannelOpts = ['default' => 'Channel Default', 'whatsapp' => 'ZefoCore WhatsApp', 'telegram' => 'Telegram Bot']; @endphp
            <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-5">
                <div>
                    <h2 class="font-display font-bold text-[17px] text-white">Notifikasi, Tujuan Pengiriman & Silent Mode</h2>
                    <p class="text-[12px] text-[var(--zf-muted)]">Atur ke channel mana dan nomor/grup/chat ID mana setiap notifikasi dikirim. Matikan toggle (OFF) untuk mode silent.</p>
                </div>
                <form method="POST" action="{{ route('console.settings.notifications') }}" class="space-y-3">
                    @csrf
                    @foreach ([
                        'approval_alert' => 'Notifikasi Approval Baru (OK / BATAL)',
                        'morning_briefing' => 'Briefing Pagi Otomatis (07.00 WIB)',
                        'evening_summary' => 'Rangkuman Malam Otomatis (21.00 WIB)',
                        'server_alert' => 'Alert Threshold Server (Disk/CPU/RAM/SSL)',
                        'job_error' => 'Notifikasi Kegagalan Job / Antrean',
                    ] as $k => $lbl)
                        @php
                            $entry = $notifications[$k] ?? ['enabled' => true, 'channel' => 'default', 'target' => ''];
                            $on = is_bool($entry) ? $entry : (bool) ($entry['enabled'] ?? true);
                            $ch = is_array($entry) ? (string) ($entry['channel'] ?? 'default') : 'default';
                            $tgt = is_array($entry) ? (string) ($entry['target'] ?? '') : '';
                        @endphp
                        <div x-data="{ on: {{ $on ? 'true' : 'false' }} }" class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-[13px] font-medium text-white">{{ $lbl }}</p>
                                    <p class="text-[11px] font-mono" :class="on ? 'text-[var(--zf-ok)]' : 'text-[var(--zf-dim)]'" x-text="on ? 'ON (Aktif)' : 'OFF (Silent)'"></p>
                                </div>
                                <input type="hidden" name="notif_{{ $k }}_enabled" :value="on ? 1 : 0">
                                <button type="button" @click="on = !on" :class="on ? 'bg-[#00B67A]' : 'bg-[#2E3136]'"
                                        class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors duration-200">
                                    <span :class="on ? 'translate-x-5' : 'translate-x-0.5'" class="inline-block h-5 w-5 mt-0.5 rounded-full bg-white transition-transform duration-200"></span>
                                </button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" x-show="on">
                                <x-zf-select name="notif_{{ $k }}_channel" :options="$notifChannelOpts" :value="$ch" :compact="true" />
                                <input type="text" name="notif_{{ $k }}_target" value="{{ $tgt }}" placeholder="Nomor WA / ID Grup @g.us / Chat ID (kosong = default)"
                                       class="rounded-[10px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3 py-1.5 text-[12px] font-mono text-white placeholder-[var(--zf-dim)]">
                            </div>
                        </div>
                    @endforeach
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-[var(--zf-accent)] text-white text-[13px] font-medium">Simpan Pengaturan Notifikasi</button>
                </form>
            </div>
        @elseif ($tab === 'google')
            @php
                $selectedScopes = $googleConfig['selected_scopes'] ?? [];
                $grantedScopes = $googleConn?->granted_scopes ?? [];
            @endphp
            <div class="space-y-6" x-data="{ showOAuth: false }">
                <!-- Simple Setup: Private iCal URL + IMAP App Password -->
                <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-display font-bold text-[17px] text-white">Google Calendar & Email (Setup Cepat Tanpa Google Cloud)</h2>
                            <p class="text-[12px] text-[var(--zf-muted)] mt-1">Cukup tempel Private iCal URL untuk Google Calendar dan Email + App Password (16 huruf) untuk Gmail/IMAP. Terenkripsi di database.</p>
                        </div>
                        <span class="rounded-full px-3 py-1 font-mono text-[11px] {{ $googleConfigured ? 'bg-[#00B67A]/20 text-[#00B67A]' : 'bg-[#6E737D]/20 text-[var(--zf-dim)]' }}">
                            {{ $googleConfigured ? 'TERKONFIGURASI' : 'BELUM DISETUP' }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('console.settings.google.simple') }}" class="space-y-4">
                        @csrf
                        <div class="space-y-1.5">
                            <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Google Calendar — Secret / Private Address in iCal format (.ics)</label>
                            <input type="url" name="ical_url" value="{{ $googleSimple['ical_url'] ?? '' }}" placeholder="https://calendar.google.com/calendar/ical/.../private-.../basic.ics"
                                   class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                            <p class="text-[11px] text-[var(--zf-dim)]">Buka Google Calendar → Settings → pilih kalendermu → Integrate calendar → salin "Secret address in iCal format".</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Email (Gmail / Custom IMAP)</label>
                                <input type="email" name="imap_email" value="{{ $googleSimple['imap_email'] ?? '' }}" placeholder="nama@gmail.com"
                                       class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                            </div>
                            <div class="space-y-1.5">
                                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">App Password (16 huruf dari myaccount.google.com/apppasswords)</label>
                                <input type="password" name="imap_password" placeholder="{{ ! empty($googleSimple['has_imap_password']) ? 'Tersimpan terenkripsi (kosongkan jika tidak diubah)' : 'xxxx xxxx xxxx xxxx' }}"
                                       class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">IMAP Host</label>
                                <input type="text" name="imap_host" value="{{ $googleSimple['imap_host'] ?? 'imap.gmail.com' }}"
                                       class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                            </div>
                            <div class="space-y-1.5">
                                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">IMAP Port (SSL)</label>
                                <input type="number" name="imap_port" value="{{ $googleSimple['imap_port'] ?? 993 }}" min="1" max="65535"
                                       class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                            <button type="submit" class="px-6 py-2.5 rounded-full bg-[#00B67A] hover:bg-[#009E69] text-white text-[13px] font-semibold transition">
                                Simpan Kalender & Email
                            </button>
                            <button type="button" @click="showOAuth = !showOAuth" class="text-[12px] font-mono text-[#9EB2FF] hover:underline">
                                <span x-text="showOAuth ? 'Sembunyikan Opsi OAuth Lanjutan' : 'Opsi Lanjutan: Google Cloud OAuth 2.0 →'"></span>
                            </button>
                        </div>
                    </form>

                    @if ($googleConfigured)
                        <div class="pt-4 border-t border-[var(--zf-divider)] flex items-center justify-between gap-3">
                            <p class="text-[12px] text-[var(--zf-muted)]">Uji apakah Google Calendar iCal dan Email IMAP bisa terbaca sekarang.</p>
                            <form method="POST" action="{{ route('console.settings.google.test') }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-full bg-[var(--zf-surface)] hover:bg-[var(--zf-accent)] border border-[var(--zf-border)] text-[12px] text-white transition">
                                    Tes Koneksi Kalender & Email
                                </button>
                            </form>
                        </div>
                    @endif
                </div>

                <!-- Optional Advanced: Google Cloud OAuth 2.0 -->
                <div x-show="showOAuth" x-cloak class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-display font-bold text-[17px] text-white">Integrasi Google Workspace (OAuth 2.0 Gratis)</h2>
                            <p class="text-[12px] text-[var(--zf-muted)] mt-1">Pilih akses (scopes) yang dibutuhkan saja. Jika Anda mengubah pilihan akses di bawah setelah terhubung, sistem akan meminta OAuth ulang secara otomatis.</p>
                        </div>
                        @if ($googleConn)
                            <span class="rounded-full px-3 py-1 font-mono text-[11px] {{ $googleConn->needs_reauth ? 'bg-[#F6B94E]/20 text-[#F6B94E]' : 'bg-[#00B67A]/20 text-[#00B67A]' }}">
                                {{ $googleConn->needs_reauth ? 'PERLU OAUTH ULANG' : 'TERHUBUNG: ' . ($googleConn->email ?? 'Google') }}
                            </span>
                        @else
                            <span class="rounded-full bg-[#6E737D]/20 px-3 py-1 font-mono text-[11px] text-[var(--zf-dim)]">BELUM TERHUBUNG</span>
                        @endif
                    </div>

                    <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3.5 text-[12px] space-y-1">
                        <p class="font-mono text-[11px] text-[var(--zf-dim)]">Authorized Redirect URI (salin ke Google Cloud Console → OAuth 2.0 Client):</p>
                        <p class="font-mono text-[#9EB2FF] select-all break-all">{{ $googleRedirectUri }}</p>
                    </div>

                    <form method="POST" action="{{ route('console.settings.google.save') }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Google Client ID</label>
                                <input type="text" name="client_id" value="{{ $googleConfig['client_id'] ?? '' }}" required placeholder="xxxx.apps.googleusercontent.com"
                                       class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                            </div>
                            <div class="space-y-1.5">
                                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Google Client Secret</label>
                                <input type="password" name="client_secret" placeholder="{{ ! empty($googleConfig['client_secret']) ? 'Tersimpan (kosongkan jika tidak diubah)' : 'GOCSPX-...' }}"
                                       class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            <p class="text-[12px] font-mono text-[var(--zf-muted)]">Pilih Akses Google yang Diminta (Scopes)</p>
                            <div class="space-y-2">
                                @foreach ($googleScopes as $scopeUrl => $meta)
                                    @php $checked = in_array($scopeUrl, $selectedScopes, true); @endphp
                                    <label class="flex items-center justify-between gap-4 rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3.5 cursor-pointer"
                                           x-data="{ on: {{ $checked ? 'true' : 'false' }} }">
                                        <div>
                                            <p class="text-[13px] font-medium text-white">{{ $meta['label'] }}</p>
                                            <p class="text-[11px] text-[var(--zf-muted)]">{{ $meta['desc'] }}</p>
                                        </div>
                                        <input type="checkbox" name="scopes[]" value="{{ $scopeUrl }}" class="sr-only" x-model="on">
                                        <span class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition" :class="on ? 'bg-[#00B67A]' : 'bg-[#2E3136]'">
                                            <span class="inline-block h-5 w-5 transform rounded-full bg-white transition mt-0.5" :class="on ? 'translate-x-5 ml-0.5' : 'translate-x-0.5'"></span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                            <button type="submit" class="px-5 py-2.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium transition">
                                Simpan Konfigurasi & Scopes
                            </button>

                            <div class="flex flex-wrap items-center gap-2">
                                @if (! empty($googleConfig['client_id']))
                                    <a href="{{ route('console.settings.google.connect') }}"
                                       class="px-5 py-2.5 rounded-full {{ $googleConn?->needs_reauth ? 'bg-[#F6B94E] text-black font-semibold' : 'bg-[#00B67A] hover:bg-[#009E69] text-white font-semibold' }} text-[13px] transition">
                                        {{ $googleConn ? ($googleConn->needs_reauth ? 'OAuth Ulang (Scope Berubah)' : 'Hubungkan Ulang Google') : 'Connect Google Account' }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>

                    @if ($googleConn)
                        <div class="pt-4 border-t border-[var(--zf-divider)] flex flex-wrap items-center justify-between gap-3">
                            <div class="text-[12px] font-mono text-[var(--zf-muted)]">
                                Scope aktif saat ini: {{ count($grantedScopes) }} izin diberikan
                            </div>
                            <form method="POST" action="{{ route('console.settings.google.disconnect') }}"
                                  @submit.prevent="zfConfirmSubmit($el, 'Putuskan Google OAuth', 'Putuskan koneksi akun Google ({{ $googleConn->email }})?')">
                                @csrf
                                <button type="submit" class="px-4 py-1.5 rounded-full bg-[#EF4444]/20 text-[#FCA5A5] text-[12px]">Putuskan Koneksi</button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>

        @elseif ($tab === 'backup')
            <div class="space-y-6">
                <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <h2 class="font-display font-bold text-[17px] text-white">Backup Terenkripsi & Restore (AES-256-GCM + HMAC-SHA256)</h2>
                            <p class="text-[12px] text-[var(--zf-muted)] mt-1">Setiap file <span class="font-mono text-white">.zfbackup</span> dikompresi, dienkripsi AES-256-GCM, dan ditandatangani HMAC-SHA256 menggunakan APP_KEY. File yang dimodifikasi akan otomatis ditolak.</p>
                        </div>
                        <form method="POST" action="{{ route('console.settings.backup.create') }}">
                            @csrf
                            <button type="submit" class="px-5 py-2.5 rounded-full bg-[#00B67A] hover:bg-[#009E69] text-white text-[13px] font-semibold transition">
                                + Buat Backup Sekarang
                            </button>
                        </form>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-[var(--zf-divider)]">
                        <form method="POST" action="{{ route('console.settings.backup.settings') }}" class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-3">
                            @csrf
                            <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Retensi Maksimal File Backup (Auto-Prune Terlama)</label>
                            <div class="flex items-center gap-2">
                                <input type="number" name="max_backups" min="1" max="100" value="{{ $maxBackups }}" required
                                       class="w-28 rounded-[10px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3 py-2 text-[13px] font-mono text-white">
                                <button type="submit" class="px-4 py-2 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[12px] font-medium">Simpan Retensi</button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('console.settings.backup.upload') }}" enctype="multipart/form-data" class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-3">
                            @csrf
                            <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Upload File Backup (.zfbackup)</label>
                            <div class="flex items-center gap-2">
                                <input type="file" name="backup_file" accept=".zfbackup" required
                                       class="flex-1 text-[12px] text-[var(--zf-muted)] file:mr-3 file:rounded-full file:border-0 file:bg-[var(--zf-card)] file:px-3 file:py-1.5 file:text-[12px] file:text-white">
                                <button type="submit" class="px-4 py-2 rounded-full bg-[var(--zf-subtle)] hover:bg-[var(--zf-accent)] border border-[var(--zf-border)] text-white text-[12px]">Upload</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-3">
                    <h3 class="font-display font-bold text-[15px] text-white">Daftar File Backup Tersimpan ({{ count($backups) }} / {{ $maxBackups }})</h3>
                    @forelse ($backups as $bk)
                        <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                            <div>
                                <p class="font-mono text-[13px] text-white">{{ $bk['filename'] }}</p>
                                <p class="text-[11px] font-mono text-[var(--zf-dim)]">{{ number_format($bk['size_bytes'] / 1024, 1) }} KB • {{ $bk['created_at'] }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('console.settings.backup.download', ['filename' => $bk['filename']]) }}"
                                   class="px-3.5 py-1.5 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[12px] text-white hover:border-[var(--zf-accent)]">
                                    Download
                                </a>
                                <form method="POST" action="{{ route('console.settings.backup.restore', ['filename' => $bk['filename']]) }}"
                                      @submit.prevent="zfConfirmSubmit($el, 'Restore Database', 'Restore database dari {{ $bk['filename'] }}? Data saat ini akan ditimpa sesuai isi backup.')">
                                    @csrf
                                    <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#F6B94E]/20 text-[#F6B94E] text-[12px]">Restore</button>
                                </form>
                                <form method="POST" action="{{ route('console.settings.backup.delete', ['filename' => $bk['filename']]) }}"
                                      @submit.prevent="zfConfirmSubmit($el, 'Hapus Backup', 'Hapus file backup {{ $bk['filename'] }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#EF4444]/20 text-[#FCA5A5] text-[12px]">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-[13px] text-[var(--zf-dim)]">Belum ada file backup.</p>
                    @endforelse
                </div>
            </div>

        @elseif ($tab === 'audit')
            @php
                $perPageOpts = ['15' => '15 baris', '30' => '30 baris', '50' => '50 baris', '100' => '100 baris'];
            @endphp
            <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display font-bold text-[17px] text-white">Security Audit Log</h2>
                        <p class="text-[12px] text-[var(--zf-muted)]">Catatan aktivitas login, perubahan izin pengguna, provider, assistant, dan backup/restore.</p>
                    </div>
                    <form method="GET" action="{{ route('console.settings') }}" class="flex items-center gap-2">
                        <input type="hidden" name="tab" value="audit">
                        <div class="w-32"><x-zf-select name="per_page" :options="$perPageOpts" :value="(string) $perPage" :compact="true" /></div>
                        <button type="submit" class="px-4 py-1.5 rounded-full bg-[var(--zf-subtle)] border border-[var(--zf-border)] text-[12px] text-white">Terapkan</button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-[12px]">
                        <thead>
                            <tr class="border-b border-[var(--zf-divider)] text-[var(--zf-dim)] font-mono uppercase text-[10px]">
                                <th class="py-2 pr-3">Waktu</th>
                                <th class="py-2 pr-3">User</th>
                                <th class="py-2 pr-3">Event</th>
                                <th class="py-2 pr-3">IP Address</th>
                                <th class="py-2">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--zf-divider)]">
                            @forelse ($auditLogs ?? [] as $log)
                                <tr>
                                    <td class="py-2.5 pr-3 font-mono text-[var(--zf-dim)] whitespace-nowrap">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i:s') }}</td>
                                    <td class="py-2.5 pr-3 text-white">{{ $log->user?->email ?? 'system/guest' }}</td>
                                    <td class="py-2.5 pr-3 font-mono text-[#9EB2FF]">{{ $log->event }}</td>
                                    <td class="py-2.5 pr-3 font-mono text-[var(--zf-muted)]">{{ $log->ip_address ?? '-' }}</td>
                                    <td class="py-2.5 font-mono text-[11px] text-[var(--zf-muted)] max-w-[300px] truncate">{{ json_encode($log->details ?? []) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-6 text-center text-[var(--zf-dim)]">Belum ada audit log tercatat.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($auditLogs)
                    <div>{{ $auditLogs->links() }}</div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
