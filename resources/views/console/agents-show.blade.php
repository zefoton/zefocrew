@extends('layouts.console')

@section('title', $agent->name . ' - Detail & Chat Agent')
@section('page_title', 'Agent: ' . $agent->name)

@section('content')
<div class="flex-1 min-h-0 flex flex-col gap-3 overflow-hidden">
    <div class="shrink-0 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <a href="{{ route('console.agents') }}" class="px-3.5 py-1.5 rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)] hover:text-white transition">
                ← Semua Agents
            </a>
            <span class="rounded-full px-2.5 py-0.5 font-mono text-[11px] {{ $agent->is_active ? 'bg-[#00B67A]/15 text-[#00B67A]' : 'bg-[#6E737D]/20 text-[var(--zf-dim)]' }}">
                {{ $agent->is_active ? 'AKTIF' : 'NONAKTIF' }}
            </span>
            <span class="rounded-full bg-[#3B5BFF]/20 px-2.5 py-0.5 font-mono text-[11px] text-[#9EB2FF]">{{ strtoupper($agent->division) }}</span>
            <span class="rounded-full px-2.5 py-0.5 font-mono text-[11px] {{ ($googleConfigured && $agent->can_access_google) ? 'bg-[#00B67A]/15 text-[#00B67A]' : 'bg-[#6E737D]/20 text-[var(--zf-dim)]' }}">
                Google: {{ ($googleConfigured && $agent->can_access_google) ? 'ON' : 'OFF' }}
            </span>
        </div>
    </div>

    <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12 gap-5 overflow-hidden">
        <!-- Left: Agent Detail Profile (Compact, fits without outer scroll) -->
        <div class="lg:col-span-5 min-h-0 flex flex-col overflow-hidden">
            <div class="flex-1 min-h-0 rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-5 flex flex-col gap-4 overflow-hidden">
                <div class="shrink-0">
                    <h2 class="font-display font-bold text-[18px] text-white">{{ $agent->name }}</h2>
                    <p class="text-[13px] text-[var(--zf-muted)]">{{ $agent->role_title }}</p>
                </div>

                <div class="shrink-0 grid grid-cols-2 gap-2.5 text-[12px]">
                    <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3">
                        <p class="font-mono text-[10px] uppercase text-[var(--zf-dim)]">Model AI</p>
                        <p class="font-mono text-white mt-0.5 truncate">{{ $agent->aiModel?->display_name ?? ($fallbackModel?->display_name ? $fallbackModel->display_name . ' (Fallback)' : 'Default .env') }}</p>
                    </div>
                    <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3">
                        <p class="font-mono text-[10px] uppercase text-[var(--zf-dim)]">Atasan Struktural</p>
                        <p class="text-white mt-0.5 truncate">{{ $agent->parent?->name ?? 'Top Level (Utama)' }}</p>
                    </div>
                    <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3">
                        <p class="font-mono text-[10px] uppercase text-[var(--zf-dim)]">Eksekusi Divisi</p>
                        <p class="font-mono text-white mt-0.5">{{ number_format($runsCount) }} runs</p>
                    </div>
                    <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3">
                        <p class="font-mono text-[10px] uppercase text-[var(--zf-dim)]">Total Token</p>
                        <p class="font-mono text-[#9EB2FF] mt-0.5">{{ number_format($totalTokens) }}</p>
                    </div>
                </div>

                <div class="flex-1 min-h-0 flex flex-col gap-1.5 overflow-hidden">
                    <p class="shrink-0 text-[11px] font-mono uppercase text-[var(--zf-dim)]">System Prompt / Instruksi</p>
                    <div class="flex-1 min-h-0 overflow-y-auto rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3.5 text-[12.5px] text-[var(--zf-muted)] whitespace-pre-wrap">{{ $agent->system_prompt ?: 'Belum ada system prompt khusus.' }}</div>
                </div>

                <div class="shrink-0 space-y-1.5">
                    <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">MCP Servers ({{ count($mcpServers) }})</p>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse ($mcpServers as $srv)
                            <span class="rounded-full bg-[#3B5BFF]/15 border border-[#3B5BFF]/30 px-2.5 py-0.5 font-mono text-[11px] text-[#9EB2FF]">
                                {{ $srv->name }} ({{ count($srv->tools ?? []) }})
                            </span>
                        @empty
                            <span class="text-[12px] text-[var(--zf-dim)]">Tidak ada MCP Server khusus.</span>
                        @endforelse
                    </div>
                </div>

                @if ($agent->children->isNotEmpty())
                    <div class="shrink-0 space-y-1.5">
                        <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Bawahan Langsung</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($agent->children as $child)
                                <a href="{{ route('console.agents.show', $child) }}" class="rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3 py-1 text-[11px] text-white hover:border-[var(--zf-accent)]">
                                    {{ $child->name }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Right: Ephemeral Direct Agent Chat (ONLY messages scroll) -->
        <div class="lg:col-span-7 min-h-0 flex flex-col overflow-hidden">
            <div x-data="{
                    messages: [],
                    draft: '',
                    loading: false,
                    errorMsg: '',
                    meta: '',
                    async send() {
                        if (!this.draft.trim() || this.loading) return;
                        this.errorMsg = '';
                        const text = this.draft.trim();
                        this.messages.push({ role: 'user', content: text });
                        this.draft = '';
                        this.loading = true;
                        this.$nextTick(() => {
                            const box = this.$refs.chatBox;
                            if (box) box.scrollTop = box.scrollHeight;
                        });
                        try {
                            const res = await fetch('{{ route('console.agents.chat', $agent) }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({ messages: this.messages })
                            });
                            const data = await res.json();
                            if (!res.ok) {
                                this.errorMsg = data.error || 'Gagal menghubungi agent.';
                            } else {
                                this.messages.push({ role: 'assistant', content: data.reply });
                                this.meta = data.model + ' · ' + data.total_tokens + ' token · ' + data.duration_ms + ' ms';
                            }
                        } catch (e) {
                            this.errorMsg = 'Koneksi gagal.';
                        } finally {
                            this.loading = false;
                            this.$nextTick(() => {
                                const box = this.$refs.chatBox;
                                if (box) box.scrollTop = box.scrollHeight;
                            });
                        }
                    },
                    clearChat() {
                        this.messages = [];
                        this.meta = '';
                        this.errorMsg = '';
                    }
                }"
                class="flex-1 min-h-0 rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] flex flex-col overflow-hidden">
                <div class="shrink-0 px-5 py-3.5 bg-[var(--zf-surface)] border-b border-[var(--zf-divider)] flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display font-bold text-[15px] text-white">Chat Khusus: {{ $agent->name }}</h3>
                        <p class="text-[11px] font-mono text-[var(--zf-dim)]">Sesi ephemeral — riwayat chat TIDAK disimpan ke database.</p>
                    </div>
                    <button type="button" @click="clearChat()" class="px-3 py-1 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[11px] text-[var(--zf-muted)] hover:text-white">
                        Reset Chat
                    </button>
                </div>

                <!-- ONLY THIS AREA SCROLLS -->
                <div x-ref="chatBox" class="flex-1 min-h-0 overflow-y-auto p-5 space-y-3">
                    <div x-show="messages.length === 0" class="h-full flex flex-col items-center justify-center text-center text-[13px] text-[var(--zf-dim)]">
                        <p>Mulai percakapan langsung dengan <span class="text-white font-medium">{{ $agent->name }}</span>.</p>
                        <p class="text-[11px] mt-1">Agent memakai system prompt, Knowledge Base RAG, dan MCP tools yang ditugaskan padanya.</p>
                    </div>
                    <template x-for="(m, idx) in messages" :key="idx">
                        <div class="flex" :class="m.role === 'user' ? 'justify-end' : 'justify-start'">
                            <div class="max-w-[82%] rounded-[14px] px-4 py-2.5 text-[13.5px] whitespace-pre-wrap"
                                 :class="m.role === 'user' ? 'bg-[var(--zf-accent)] text-white' : 'bg-[var(--zf-surface)] border border-[var(--zf-border)] text-white'"
                                 x-text="m.content"></div>
                        </div>
                    </template>
                    <div x-show="loading" class="text-[12px] font-mono text-[#9EB2FF]">{{ $agent->name }} sedang mengetik...</div>
                </div>

                <div x-show="errorMsg" x-text="errorMsg" class="shrink-0 px-5 py-2 bg-[#EF4444]/15 text-[12px] text-[#FCA5A5]"></div>
                <div x-show="meta" x-text="meta" class="shrink-0 px-5 py-1.5 bg-[var(--zf-surface)]/50 text-[10px] font-mono text-[var(--zf-dim)]"></div>

                <div class="shrink-0 p-3.5 bg-[var(--zf-surface)] border-t border-[var(--zf-divider)]">
                    @if ($canChat)
                        <div class="flex items-end gap-2.5">
                            <textarea x-model="draft" rows="2" @keydown.enter.exact.prevent="send()"
                                      placeholder="Tulis pesan untuk {{ $agent->name }}... (Enter untuk kirim)"
                                      class="flex-1 rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white placeholder-[var(--zf-dim)] focus:outline-none focus:border-[var(--zf-accent)] resize-none"></textarea>
                            <button type="button" @click="send()" :disabled="loading || !draft.trim()"
                                    class="px-5 py-2.5 rounded-full bg-[#00B67A] hover:bg-[#009E69] text-white text-[13px] font-semibold transition disabled:opacity-40">
                                Kirim
                            </button>
                        </div>
                    @else
                        <p class="text-center text-[12px] text-[var(--zf-dim)]">Mode Read-Only: Anda tidak memiliki izin chat langsung dengan agent ini.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
