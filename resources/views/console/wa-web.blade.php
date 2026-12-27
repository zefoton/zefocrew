@extends('layouts.console')

@section('title', 'WA Web - ZefoCrew')
@section('page_title', 'WhatsApp Web · ZefoCore')

@section('content')
<div x-data="{
        paneMode: 'chats',
        chats: @js($initialChats),
        contacts: [],
        contactsLoaded: false,
        loadingContacts: false,
        search: '',
        chatFilter: 'all',
        activeChat: null,
        activeInfo: null,
        messages: [],
        msgLimit: 50,
        loadingChats: false,
        loadingMessages: false,
        sending: false,
        draft: '',
        errorMsg: '',
        autoRefresh: true,
        newChatOpen: false,
        newPhone: '',
        canSend: @js($canSend),
        timer: null,
        avatarBaseUrl: '{{ route('console.wa.web.avatar') }}',

        init() {
            this.timer = setInterval(() => {
                if (this.autoRefresh && this.activeChat) {
                    this.fetchMessages(this.activeChat.jid, true);
                }
            }, 5000);
        },

        avatarUrl(jid) {
            return this.avatarBaseUrl + '?jid=' + encodeURIComponent(jid || '');
        },

        get filteredChats() {
            const q = this.search.trim().toLowerCase();
            return this.chats.filter(c => {
                if (this.chatFilter === 'group' && !c.is_group) return false;
                if (this.chatFilter === 'personal' && c.is_group) return false;
                if (!q) return true;
                return (c.name || '').toLowerCase().includes(q) || (c.jid || '').toLowerCase().includes(q);
            });
        },

        get filteredContacts() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.contacts;
            return this.contacts.filter(c =>
                (c.name || '').toLowerCase().includes(q) || (c.jid || '').toLowerCase().includes(q)
            );
        },

        async switchPane(mode) {
            this.paneMode = mode;
            if (mode === 'contacts' && !this.contactsLoaded) {
                await this.loadContacts();
            }
        },

        async loadContacts() {
            this.loadingContacts = true;
            this.errorMsg = '';
            try {
                const res = await fetch('{{ route('console.wa.web.contacts') }}', { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (res.ok && data.ok) {
                    this.contacts = data.contacts || [];
                    this.contactsLoaded = true;
                } else {
                    this.errorMsg = data.message || 'Gagal memuat daftar kontak.';
                }
            } catch (e) {
                this.errorMsg = 'Koneksi ke ZefoCore WhatsApp gagal saat memuat kontak.';
            } finally {
                this.loadingContacts = false;
            }
        },

        async refreshChats() {
            this.loadingChats = true;
            this.errorMsg = '';
            try {
                const res = await fetch('{{ route('console.wa.web.chats') }}?limit=50&q=' + encodeURIComponent(this.search), {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    this.chats = data.chats || [];
                } else {
                    this.errorMsg = data.message || 'Gagal memuat daftar chat.';
                }
            } catch (e) {
                this.errorMsg = 'Koneksi ke ZefoCore WhatsApp gagal.';
            } finally {
                this.loadingChats = false;
            }
        },

        async selectChat(chat) {
            this.activeChat = chat;
            this.activeInfo = null;
            this.msgLimit = 50;
            await this.fetchMessages(chat.jid, false);
            if (!chat.is_group) {
                this.fetchUserInfo(chat.jid);
            }
        },

        openContactChat(contact) {
            const existing = this.chats.find(c => c.jid === contact.jid);
            const chat = existing || { jid: contact.jid, name: contact.name, is_group: false, last_message_time: '' };
            if (!existing) this.chats.unshift(chat);
            this.paneMode = 'chats';
            this.selectChat(chat);
        },

        async fetchUserInfo(jid) {
            try {
                const res = await fetch('{{ route('console.wa.web.info') }}?jid=' + encodeURIComponent(jid), {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    this.activeInfo = data;
                }
            } catch (e) {}
        },

        startNewChat() {
            const clean = this.newPhone.replace(/\D+/g, '');
            if (!clean) return;
            const norm = clean.startsWith('0') ? '62' + clean.slice(1) : clean;
            const jid = norm + '@s.whatsapp.net';
            const existing = this.chats.find(c => c.jid === jid);
            const chat = existing || { jid, name: norm, is_group: false, last_message_time: '' };
            if (!existing) this.chats.unshift(chat);
            this.newPhone = '';
            this.newChatOpen = false;
            this.selectChat(chat);
        },

        async fetchMessages(jid, silent = false) {
            if (!silent) this.loadingMessages = true;
            try {
                const res = await fetch('{{ route('console.wa.web.messages') }}?limit=' + this.msgLimit + '&jid=' + encodeURIComponent(jid), {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    const prevLast = this.messages.length ? this.messages[this.messages.length - 1].id : null;
                    this.messages = data.messages || [];
                    const newLast = this.messages.length ? this.messages[this.messages.length - 1].id : null;
                    if (!silent || prevLast !== newLast) {
                        this.$nextTick(() => {
                            const box = this.$refs.msgBox;
                            if (box) box.scrollTop = box.scrollHeight;
                        });
                    }
                } else if (!silent) {
                    this.errorMsg = data.message || 'Gagal memuat pesan.';
                }
            } catch (e) {
                if (!silent) this.errorMsg = 'Gagal mengambil riwayat pesan.';
            } finally {
                this.loadingMessages = false;
            }
        },

        async sendReply() {
            if (!this.canSend || !this.activeChat || !this.draft.trim() || this.sending) return;
            this.sending = true;
            this.errorMsg = '';
            const text = this.draft.trim();
            try {
                const res = await fetch('{{ route('console.wa.web.send') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ jid: this.activeChat.jid, message: text })
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    this.draft = '';
                    await this.fetchMessages(this.activeChat.jid, false);
                } else {
                    this.errorMsg = data.message || 'Gagal mengirim pesan.';
                }
            } catch (e) {
                this.errorMsg = 'Koneksi gagal saat mengirim pesan.';
            } finally {
                this.sending = false;
            }
        },

        formatTime(iso) {
            if (!iso) return '';
            const d = new Date(iso);
            if (isNaN(d.getTime())) return iso;
            return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        },

        formatChatDate(iso) {
            if (!iso) return '';
            const d = new Date(iso);
            if (isNaN(d.getTime())) return '';
            const now = new Date();
            if (d.toDateString() === now.toDateString()) {
                return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            }
            return d.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: '2-digit' });
        }
    }"
    class="flex-1 min-h-0 flex flex-col gap-2 overflow-hidden">

    @if (($deviceStatus['state'] ?? '') !== 'logged_in')
        <div class="shrink-0 rounded-[12px] bg-[#F6B94E]/10 border border-[#F6B94E]/30 px-4 py-2 flex flex-wrap items-center justify-between gap-2 text-[12px] text-[#F6B94E]">
            <span>Perangkat ZefoCore WhatsApp belum terhubung ({{ $deviceStatus['state'] ?? 'disconnected' }}). Hubungkan via QR Code di Pengaturan → Channels.</span>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('console.settings', ['tab' => 'channels']) }}" class="px-3 py-1 rounded-full bg-[#F6B94E] text-black text-[11px] font-semibold">Hubungkan Perangkat</a>
            @endif
        </div>
    @endif

    <div x-show="errorMsg" x-text="errorMsg" style="display: none;"
         class="shrink-0 rounded-[12px] bg-[#EF4444]/15 border border-[#EF4444]/40 px-4 py-2 text-[12px] text-[#FCA5A5]"></div>

    <!-- WhatsApp Web Main Split Frame (Viewport Locked, Only Chat/Contact List & Messages Scroll) -->
    <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12 rounded-[18px] bg-[#111B21] border border-[var(--zf-border)] overflow-hidden shadow-2xl">

        <!-- LEFT PANE: Chat & Contact List -->
        <aside class="lg:col-span-4 min-h-0 flex flex-col bg-[#111B21] border-b lg:border-b-0 lg:border-r border-[#222E35] overflow-hidden">
            <!-- Top Toolbar -->
            <div class="shrink-0 px-4 py-2.5 bg-[#202C33] border-b border-[#222E35] flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full {{ ($deviceStatus['state'] ?? '') === 'logged_in' ? 'bg-[#00A884]' : 'bg-[#F6B94E]' }}"></span>
                    <div class="flex rounded-full bg-[#111B21] p-0.5 border border-[#2A3942] text-[11px] font-medium">
                        <button type="button" @click="switchPane('chats')"
                                :class="paneMode === 'chats' ? 'bg-[#00A884] text-[#111B21] font-bold' : 'text-[#AEBAC1] hover:text-white'"
                                class="px-3 py-1 rounded-full transition">Chat</button>
                        <button type="button" @click="switchPane('contacts')"
                                :class="paneMode === 'contacts' ? 'bg-[#00A884] text-[#111B21] font-bold' : 'text-[#AEBAC1] hover:text-white'"
                                class="px-3 py-1 rounded-full transition">Kontak</button>
                    </div>
                </div>
                <div class="flex items-center gap-1">
                    @if ($canSend)
                        <button type="button" @click="newChatOpen = !newChatOpen" title="Chat Baru"
                                class="p-2 rounded-full hover:bg-[#2A3942] text-[#AEBAC1] hover:text-white transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                        </button>
                    @endif
                    <button type="button" @click="paneMode === 'contacts' ? loadContacts() : refreshChats()" :disabled="loadingChats || loadingContacts" title="Refresh"
                            class="p-2 rounded-full hover:bg-[#2A3942] text-[#AEBAC1] hover:text-white transition">
                        <svg class="w-4 h-4" :class="(loadingChats || loadingContacts) ? 'animate-spin' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- New Chat Inline Bar -->
            <div x-show="newChatOpen" x-cloak class="shrink-0 px-3 py-2.5 bg-[#182229] border-b border-[#222E35] flex gap-2">
                <input type="text" x-model="newPhone" @keydown.enter.prevent="startNewChat()"
                       placeholder="Nomor WA (mis. 628123456789)"
                       class="flex-1 rounded-[8px] bg-[#202C33] border border-[#2A3942] px-3 py-1.5 text-[12px] font-mono text-white placeholder-[#8696A0] focus:outline-none focus:border-[#00A884]">
                <button type="button" @click="startNewChat()"
                        class="px-3.5 py-1.5 rounded-full bg-[#00A884] hover:bg-[#029072] text-[#111B21] text-[11px] font-bold">Mulai</button>
            </div>

            <!-- Search & Filter Pills -->
            <div class="shrink-0 p-2.5 space-y-2 border-b border-[#222E35] bg-[#111B21]">
                <div class="relative">
                    <svg class="w-4 h-4 text-[#8696A0] absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text" x-model="search" :placeholder="paneMode === 'contacts' ? 'Cari kontak...' : 'Cari chat atau nomor...'"
                           class="w-full rounded-[10px] bg-[#202C33] pl-9 pr-3 py-1.5 text-[12.5px] text-white placeholder-[#8696A0] focus:outline-none">
                </div>
                <div x-show="paneMode === 'chats'" class="flex items-center gap-1.5 text-[11px]">
                    <button type="button" @click="chatFilter = 'all'"
                            :class="chatFilter === 'all' ? 'bg-[#00A884]/20 text-[#00A884]' : 'bg-[#202C33] text-[#8696A0] hover:text-white'"
                            class="px-3 py-1 rounded-full font-medium transition">Semua</button>
                    <button type="button" @click="chatFilter = 'personal'"
                            :class="chatFilter === 'personal' ? 'bg-[#00A884]/20 text-[#00A884]' : 'bg-[#202C33] text-[#8696A0] hover:text-white'"
                            class="px-3 py-1 rounded-full font-medium transition">Personal</button>
                    <button type="button" @click="chatFilter = 'group'"
                            :class="chatFilter === 'group' ? 'bg-[#00A884]/20 text-[#00A884]' : 'bg-[#202C33] text-[#8696A0] hover:text-white'"
                            class="px-3 py-1 rounded-full font-medium transition">Grup</button>
                </div>
            </div>

            <!-- Scrollable Chat List -->
            <div x-show="paneMode === 'chats'" class="flex-1 min-h-0 overflow-y-auto divide-y divide-[#222E35]/70">
                <template x-for="c in filteredChats" :key="c.jid">
                    <button type="button" @click="selectChat(c)"
                            :class="activeChat && activeChat.jid === c.jid ? 'bg-[#2A3942]' : 'hover:bg-[#202C33]'"
                            class="w-full text-left px-3.5 py-3 flex items-center gap-3 transition">
                        <div class="relative h-11 w-11 rounded-full shrink-0 overflow-hidden flex items-center justify-center font-display font-bold text-[14px]"
                             :class="c.is_group ? 'bg-[#3B5BFF]/25 text-[#9EB2FF]' : 'bg-[#00A884]/20 text-[#00A884]'">
                            <span x-text="(c.name || '?').slice(0, 2).toUpperCase()"></span>
                            <img :src="avatarUrl(c.jid)" loading="lazy" alt=""
                                 x-on:error="$el.style.display='none'"
                                 class="absolute inset-0 h-full w-full object-cover">
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[14px] font-medium text-[#E9EDEF] truncate" x-text="c.name || c.jid"></p>
                                <span class="text-[11px] font-mono text-[#8696A0] shrink-0" x-text="formatChatDate(c.last_message_time)"></span>
                            </div>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <span x-show="c.is_group" class="rounded px-1.5 py-0.2 bg-[#3B5BFF]/20 text-[#9EB2FF] font-mono text-[9px] shrink-0">GRUP</span>
                                <p class="text-[12px] font-mono text-[#8696A0] truncate" x-text="c.jid"></p>
                            </div>
                        </div>
                    </button>
                </template>
                <div x-show="filteredChats.length === 0" class="p-8 text-center text-[12px] text-[#8696A0]">
                    Tidak ada percakapan ditemukan.
                </div>
            </div>

            <!-- Scrollable Contacts List -->
            <div x-show="paneMode === 'contacts'" x-cloak class="flex-1 min-h-0 overflow-y-auto divide-y divide-[#222E35]/70">
                <div x-show="loadingContacts" class="p-6 text-center text-[12px] text-[#8696A0]">Memuat kontak WhatsApp...</div>
                <template x-for="ct in filteredContacts" :key="ct.jid">
                    <button type="button" @click="openContactChat(ct)"
                            class="w-full text-left px-3.5 py-2.5 flex items-center gap-3 hover:bg-[#202C33] transition">
                        <div class="relative h-10 w-10 rounded-full shrink-0 overflow-hidden flex items-center justify-center font-display font-bold text-[13px] bg-[#00A884]/20 text-[#00A884]">
                            <span x-text="(ct.name || '?').slice(0, 2).toUpperCase()"></span>
                            <img :src="avatarUrl(ct.jid)" loading="lazy" alt=""
                                 x-on:error="$el.style.display='none'"
                                 class="absolute inset-0 h-full w-full object-cover">
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[13.5px] font-medium text-[#E9EDEF] truncate" x-text="ct.name || ct.jid"></p>
                            <p class="text-[11px] font-mono text-[#8696A0] truncate" x-text="ct.jid"></p>
                        </div>
                    </button>
                </template>
                <div x-show="!loadingContacts && filteredContacts.length === 0" class="p-8 text-center text-[12px] text-[#8696A0]">
                    Tidak ada kontak ditemukan.
                </div>
            </div>
        </aside>

        <!-- RIGHT PANE: Conversation Area -->
        <section class="lg:col-span-8 min-h-0 flex flex-col bg-[#0B141A] overflow-hidden"
                 style="background-image: radial-gradient(rgba(255,255,255,0.035) 1px, transparent 0); background-size: 22px 22px;">
            <template x-if="!activeChat">
                <div class="flex-1 min-h-0 flex flex-col items-center justify-center p-8 text-center space-y-3">
                    <div class="h-16 w-16 rounded-full bg-[#202C33] border border-[#2A3942] flex items-center justify-center text-[#00A884]">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                        </svg>
                    </div>
                    <h2 class="font-display font-bold text-[18px] text-[#E9EDEF]">ZefoCore WhatsApp Web</h2>
                    <p class="text-[13px] text-[#8696A0] max-w-md">Pilih percakapan atau buka tab Kontak di sebelah kiri untuk membaca riwayat pesan dan membalas langsung dari web.</p>
                </div>
            </template>

            <template x-if="activeChat">
                <div class="flex-1 min-h-0 flex flex-col overflow-hidden">
                    <!-- Conversation Header -->
                    <div class="shrink-0 px-4 py-2.5 bg-[#202C33] border-b border-[#222E35] flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="relative h-10 w-10 rounded-full shrink-0 overflow-hidden flex items-center justify-center font-display font-bold text-[13px]"
                                 :class="activeChat.is_group ? 'bg-[#3B5BFF]/25 text-[#9EB2FF]' : 'bg-[#00A884]/20 text-[#00A884]'">
                                <span x-text="(activeChat.name || '?').slice(0, 2).toUpperCase()"></span>
                                <img :src="avatarUrl(activeChat.jid)" alt=""
                                     x-on:error="$el.style.display='none'"
                                     class="absolute inset-0 h-full w-full object-cover">
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <h3 class="font-display font-bold text-[14.5px] text-[#E9EDEF] truncate" x-text="activeChat.name || (activeInfo?.name || activeChat.jid)"></h3>
                                    <span x-show="activeChat.is_group" class="rounded-full bg-[#3B5BFF]/20 px-2 py-0.5 font-mono text-[9.5px] text-[#9EB2FF]">GRUP</span>
                                </div>
                                <p class="text-[11px] font-mono text-[#8696A0] truncate"
                                   x-text="(activeInfo && activeInfo.status) ? (activeChat.jid + ' · ' + activeInfo.status) : activeChat.jid"></p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <label class="inline-flex items-center gap-1.5 text-[11px] font-mono text-[#8696A0] cursor-pointer">
                                <input type="checkbox" x-model="autoRefresh" class="accent-[#00A884]">
                                <span>Live 5d</span>
                            </label>
                            <button type="button" @click="msgLimit = Math.min(100, msgLimit + 25); fetchMessages(activeChat.jid, false)"
                                    class="px-2.5 py-1 rounded-full bg-[#2A3942] hover:bg-[#354650] text-[11px] text-[#AEBAC1] transition">
                                +25 Pesan
                            </button>
                            <button type="button" @click="fetchMessages(activeChat.jid, false)" :disabled="loadingMessages"
                                    class="px-3 py-1 rounded-full bg-[#2A3942] hover:bg-[#354650] text-[11px] text-[#E9EDEF] transition">
                                <span x-text="loadingMessages ? 'Memuat...' : 'Muat Ulang'"></span>
                            </button>
                        </div>
                    </div>

                    <!-- Scrollable Message Bubbles -->
                    <div x-ref="msgBox" class="flex-1 min-h-0 overflow-y-auto px-4 sm:px-8 py-4 space-y-2">
                        <template x-for="m in messages" :key="m.id">
                            <div class="flex" :class="m.is_from_me ? 'justify-end' : 'justify-start'">
                                <div class="max-w-[76%] rounded-[12px] px-3.5 py-2 shadow-sm relative"
                                     :class="m.is_from_me
                                        ? 'bg-[#005C4B] text-[#E9EDEF] rounded-tr-none'
                                        : 'bg-[#202C33] text-[#E9EDEF] rounded-tl-none'">
                                    <p x-show="!m.is_from_me && activeChat.is_group && m.sender_name"
                                       class="text-[11.5px] font-semibold text-[#53BDEB] mb-0.5" x-text="m.sender_name"></p>
                                    <p x-show="m.media_type" class="text-[11px] font-mono text-[#F6B94E] mb-0.5"
                                       x-text="'[' + m.media_type.toUpperCase() + (m.filename ? ': ' + m.filename : '') + ']'"></p>
                                    <div class="flex flex-wrap items-end gap-2">
                                        <p class="text-[13.5px] leading-[1.45] whitespace-pre-wrap break-words" x-text="m.content || '(Pesan media/kosong)'"></p>
                                        <span class="ml-auto inline-flex items-center gap-1 text-[10px] font-mono text-[#8696A0]/90 shrink-0 pt-1">
                                            <span x-text="formatTime(m.timestamp)"></span>
                                            <svg x-show="m.is_from_me" class="w-3.5 h-3.5 text-[#53BDEB]" viewBox="0 0 16 11" fill="none">
                                                <path d="M11.071.653a.457.457 0 0 0-.304-.102.493.493 0 0 0-.381.178l-6.19 7.636-2.405-2.272a.463.463 0 0 0-.336-.146.47.47 0 0 0-.343.146l-.311.31a.445.445 0 0 0-.14.337c0 .136.047.25.14.343l2.996 2.996a.724.724 0 0 0 .501.203.697.697 0 0 0 .546-.266l6.672-8.417a.497.497 0 0 0 .108-.299.441.441 0 0 0-.19-.374l-.363-.273zm3.621 0a.457.457 0 0 0-.304-.102.493.493 0 0 0-.381.178l-6.19 7.636-1.2-1.134-.635.781 1.498 1.498a.724.724 0 0 0 .501.203.697.697 0 0 0 .546-.266l6.672-8.417a.497.497 0 0 0 .108-.299.441.441 0 0 0-.19-.374l-.363-.273z" fill="currentColor"/>
                                            </svg>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </template>
                        <div x-show="!loadingMessages && messages.length === 0" class="py-12 text-center text-[12px] text-[#8696A0]">
                            Belum ada pesan di percakapan ini.
                        </div>
                    </div>

                    <!-- Fixed Bottom Reply Composer -->
                    <div class="shrink-0 px-4 py-2.5 bg-[#202C33] border-t border-[#222E35]">
                        @if ($canSend)
                            <div class="flex items-end gap-2.5">
                                <textarea x-model="draft" rows="1"
                                          @keydown.enter.exact.prevent="sendReply()"
                                          placeholder="Ketik pesan..."
                                          class="flex-1 rounded-[12px] bg-[#2A3942] px-4 py-2.5 text-[13.5px] text-[#E9EDEF] placeholder-[#8696A0] focus:outline-none resize-none max-h-28"></textarea>
                                <button type="button" @click="sendReply()" :disabled="sending || !draft.trim()" title="Kirim"
                                        class="h-10 w-10 shrink-0 rounded-full bg-[#00A884] hover:bg-[#029072] text-[#111B21] flex items-center justify-center transition disabled:opacity-40">
                                    <svg class="w-5 h-5 translate-x-0.5" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z" />
                                    </svg>
                                </button>
                            </div>
                        @else
                            <p class="text-center text-[12px] text-[#8696A0] py-1">
                                Mode Read-Only: Anda hanya dapat membaca percakapan. Hubungi Admin untuk izin kirim pesan WA Web.
                            </p>
                        @endif
                    </div>
                </div>
            </template>
        </section>
    </div>
</div>
@endsection
