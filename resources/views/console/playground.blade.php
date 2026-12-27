@extends('layouts.console')

@section('title', 'Playground - ZefoCrew')
@section('page_title', 'Model Playground (Ephemeral - Tidak Tersimpan)')

@section('content')
@php
    $modelOptions = $models->mapWithKeys(fn ($m) => [$m->id => $m->display_name . ' (' . ($m->provider?->name ?? '-') . ')'])->toArray();
    $firstModelId = $models->first()?->id ?? '';
@endphp

<div x-data="playgroundApp(@js($models->map(fn($m) => ['id' => $m->id, 'name' => $m->display_name])), '{{ $firstModelId }}')"
     @zf-change.window="if ($event.detail.name === 'ai_model_id') aiModelId = $event.detail.value"
     class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Left Settings Panel -->
    <div class="lg:col-span-4 rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-5 space-y-4 h-fit">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-[16px] text-white">Konfigurasi Tes</h2>
            <span class="rounded-full bg-[#F6B94E]/15 border border-[#F6B94E]/30 px-2.5 py-0.5 font-mono text-[10px] text-[var(--zf-warn)]">NO HISTORY SAVED</span>
        </div>

        @if ($models->isEmpty())
            <div class="rounded-[14px] bg-[#EF4444]/10 border border-[#EF4444]/30 p-4 text-[13px] text-[#FCA5A5] space-y-2">
                <p>Belum ada model aktif di katalog Models.</p>
                <a href="{{ route('console.models') }}" class="inline-block font-mono text-[12px] text-[#9EB2FF] underline">Buka Halaman Models →</a>
            </div>
        @else
            <div class="space-y-1.5">
                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Pilih Model (dari Halaman Models)</label>
                <x-zf-select name="ai_model_id" :options="$modelOptions" :value="$firstModelId" placeholder="Pilih Model..." />
            </div>

            <div class="space-y-1.5">
                <div class="flex justify-between text-[12px] font-mono text-[var(--zf-muted)]">
                    <label>Temperature</label>
                    <span x-text="temperature"></span>
                </div>
                <input type="range" min="0" max="1.5" step="0.1" x-model="temperature" class="w-full accent-[#3B5BFF]">
            </div>

            <div class="space-y-1.5">
                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">System Prompt</label>
                <textarea x-model="systemPrompt" rows="4" placeholder="Opsional: instruksi sistem..."
                    class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white placeholder-[var(--zf-dim)] focus:border-[var(--zf-accent)] focus:outline-none"></textarea>
            </div>

            <button type="button" @click="messages = []" class="w-full py-2 rounded-full bg-[var(--zf-surface)] hover:bg-[var(--zf-subtle)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)] hover:text-white transition">
                Bersihkan Chat
            </button>
        @endif
    </div>

    <!-- Chat Area -->
    <div class="lg:col-span-8 rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] flex flex-col h-[72vh]">
        <div class="px-5 py-3.5 border-b border-[var(--zf-divider)] flex items-center justify-between text-[12px] font-mono text-[var(--zf-muted)]">
            <span>Sesi Sementara (hilang saat refresh)</span>
            <span x-text="'Model: ' + selectedModelName" class="text-[#9EB2FF]"></span>
        </div>

        <div class="flex-1 overflow-y-auto p-5 space-y-4">
            <template x-if="messages.length === 0">
                <div class="h-full flex items-center justify-center text-center text-[13px] text-[var(--zf-dim)]">
                    Kirim pesan untuk menguji respons, token, dan latensi model secara langsung.
                </div>
            </template>

            <template x-for="(msg, idx) in messages" :key="idx">
                <div :class="msg.role === 'user' ? 'ml-auto bg-[#3B5BFF]/20 border-[#3B5BFF]/40' : 'mr-auto bg-[var(--zf-surface)] border-[var(--zf-border)]'"
                     class="max-w-[85%] rounded-[16px] border p-4 space-y-1.5">
                    <div class="flex items-center justify-between gap-4 text-[11px] font-mono text-[var(--zf-dim)]">
                        <span x-text="msg.role === 'user' ? 'ANDA' : (msg.model || 'MODEL')"></span>
                        <span x-show="msg.meta" x-text="msg.meta"></span>
                    </div>
                    <p class="text-[14px] text-white whitespace-pre-wrap leading-relaxed" x-text="msg.content"></p>
                </div>
            </template>

            <div x-show="loading" class="mr-auto rounded-[16px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-4 py-3 text-[12px] font-mono text-[#9EB2FF]">
                Menunggu respons model...
            </div>
        </div>

        <form @submit.prevent="send()" class="p-4 border-t border-[var(--zf-divider)] flex gap-3">
            <input type="text" x-model="input" :disabled="loading || models.length === 0" required placeholder="Ketik pesan tes di sini..."
                class="flex-1 rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-4 py-3 text-[14px] text-white placeholder-[var(--zf-dim)] focus:border-[var(--zf-accent)] focus:outline-none">
            <button type="submit" :disabled="loading || models.length === 0"
                class="px-6 py-3 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] disabled:opacity-50 text-white text-[13px] font-medium transition">
                Kirim
            </button>
        </form>
    </div>
</div>

<script>
function playgroundApp(models, initialId) {
    return {
        models,
        aiModelId: initialId,
        temperature: 0.5,
        systemPrompt: '',
        input: '',
        messages: [],
        loading: false,
        get selectedModelName() {
            const m = this.models.find(x => String(x.id) === String(this.aiModelId));
            return m ? m.name : '-';
        },
        async send() {
            if (!this.input.trim() || !this.aiModelId || this.loading) return;
            const userText = this.input.trim();
            this.input = '';
            this.messages.push({ role: 'user', content: userText });
            this.loading = true;
            try {
                const res = await fetch('{{ route('console.playground.chat') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        ai_model_id: this.aiModelId,
                        system_prompt: this.systemPrompt,
                        temperature: parseFloat(this.temperature),
                        messages: this.messages.map(m => ({ role: m.role, content: m.content })),
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.messages.push({ role: 'assistant', model: 'ERROR', content: data.error || 'Terjadi kesalahan.' });
                } else {
                    this.messages.push({
                        role: 'assistant',
                        model: data.model,
                        content: data.reply,
                        meta: `${data.total_tokens} tok (${data.prompt_tokens}+${data.completion_tokens}) · ${data.duration_ms}ms`,
                    });
                }
            } catch (e) {
                this.messages.push({ role: 'assistant', model: 'ERROR', content: 'Koneksi gagal.' });
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endsection
