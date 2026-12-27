@extends('layouts.console')

@section('title', 'MCP Servers - ZefoCrew')
@section('page_title', 'Daftar MCP Servers & Distribusi Tools')

@section('content')
@php
    $canEdit = auth()->user()->canEditFeature('mcp');
@endphp

<div x-data="{
        addMcpOpen: false,
        testOpen: false,
        testUrl: '',
        testServerName: '',
        testToolName: '',
        testArgs: '{}',
        testResult: '',
        testing: false,
        openTest(url, serverName, toolName) {
            this.testUrl = url;
            this.testServerName = serverName;
            this.testToolName = toolName;
            this.testArgs = '{}';
            this.testResult = '';
            this.testOpen = true;
        },
        async runTest() {
            this.testing = true;
            this.testResult = '';
            try {
                const res = await fetch(this.testUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ tool_name: this.testToolName, arguments_json: this.testArgs })
                });
                const data = await res.json();
                this.testResult = JSON.stringify(data, null, 2);
            } catch (e) {
                this.testResult = 'Error: ' + e.message;
            } finally {
                this.testing = false;
            }
        }
    }"
    class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-[17px] text-white">MCP Servers Terdaftar ({{ $servers->count() }})</h2>
            <p class="text-[12px] text-[var(--zf-muted)]">Hubungkan endpoint MCP eksternal/internal untuk dibaca tools-nya dan dibagikan ke Agent maupun Assistant.</p>
        </div>
        @if ($canEdit)
            <button type="button" @click="addMcpOpen = true"
                    class="px-5 py-2.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium shadow-[0_0_24px_-6px_rgba(59,91,255,0.7)] transition">
                + Tambah MCP Server
            </button>
        @endif
    </div>

    @if ($canEdit)
        <!-- Add MCP Server Popup Modal -->
        <div x-show="addMcpOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
            <div @click.away="addMcpOpen = false" class="w-full max-w-[580px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-5 shadow-2xl">
                <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                    <h3 class="font-display font-bold text-[18px] text-white">Tambah MCP Server Baru (HTTP JSON-RPC)</h3>
                    <button type="button" @click="addMcpOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
                </div>
                <form method="POST" action="{{ route('console.mcp.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Nama MCP</label>
                            <input type="text" name="name" required placeholder="mis. GitHub MCP"
                                   class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Bearer Token (Opsional)</label>
                            <input type="password" name="auth_token" placeholder="Opsional"
                                   class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Endpoint URL</label>
                        <input type="url" name="endpoint_url" required placeholder="https://mcp.contoh.com/rpc"
                               class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] p-3 space-y-2">
                            <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Bagikan ke Agents</p>
                            <div class="flex flex-wrap gap-1.5 max-h-28 overflow-y-auto">
                                @foreach ($agents as $ag)
                                    <label class="inline-flex items-center gap-1.5 rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] px-2.5 py-1 text-[11px] text-white cursor-pointer">
                                        <input type="checkbox" name="assigned_agent_ids[]" value="{{ $ag->id }}" class="accent-[#3B5BFF]">
                                        <span>{{ $ag->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] p-3 space-y-2">
                            <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Bagikan ke Assistants</p>
                            <div class="flex flex-wrap gap-1.5 max-h-28 overflow-y-auto">
                                @foreach ($assistants as $ast)
                                    <label class="inline-flex items-center gap-1.5 rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] px-2.5 py-1 text-[11px] text-white cursor-pointer">
                                        <input type="checkbox" name="assigned_assistant_ids[]" value="{{ $ast->id }}" class="accent-[#00B67A]">
                                        <span>{{ $ast->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addMcpOpen = false" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)]">Batal</button>
                        <button type="submit" class="px-6 py-2 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium">Simpan & Muat Tools</button>
                    </div>
                </form>
            </div>
        </div>
    @else
        <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-4 py-3 text-[13px] text-[var(--zf-muted)]">
            Mode Read-Only: Anda dapat melihat daftar MCP Servers dan tools-nya, namun tidak memiliki izin mengubah konfigurasi.
        </div>
    @endif

    <div class="space-y-4">
        @forelse ($servers as $srv)
            @php
                $srvAgents = array_map('intval', $srv->assigned_agent_ids ?? []);
                $srvAssistants = array_map('intval', $srv->assigned_assistant_ids ?? []);
                $tools = $srv->tools ?? [];
            @endphp
            <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4" x-data="{ editOpen: false }">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-display font-bold text-[16px] text-white">{{ $srv->name }}</h3>
                            <span class="rounded-full px-2.5 py-0.5 font-mono text-[10px] {{ $srv->is_active ? 'bg-[#00B67A]/15 text-[#00B67A]' : 'bg-[#6E737D]/20 text-[var(--zf-dim)]' }}">
                                {{ $srv->is_active ? 'AKTIF' : 'NONAKTIF' }}
                            </span>
                            @if ($srv->last_status)
                                <span class="rounded-full bg-[#3B5BFF]/20 px-2.5 py-0.5 font-mono text-[10px] text-[#9EB2FF]">{{ $srv->last_status }}</span>
                            @endif
                        </div>
                        <p class="text-[12px] font-mono text-[var(--zf-dim)] mt-1">{{ $srv->endpoint_url }}</p>
                    </div>

                    @if ($canEdit)
                        <div class="flex flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('console.mcp.discover', $srv) }}">
                                @csrf
                                <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#3B5BFF]/20 border border-[#3B5BFF]/40 text-[12px] text-[#9EB2FF] hover:bg-[#3B5BFF]/30">
                                    Sync Tools
                                </button>
                            </form>
                            <button type="button" @click="editOpen = !editOpen"
                                    class="px-3.5 py-1.5 rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] text-[12px] text-white">
                                Edit & Penugasan
                            </button>
                            <form method="POST" action="{{ route('console.mcp.destroy', $srv) }}"
                                  @submit.prevent="zfConfirmSubmit($el, 'Hapus MCP Server', 'Hapus MCP Server {{ $srv->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#EF4444]/20 text-[#FCA5A5] text-[12px]">Hapus</button>
                            </form>
                        </div>
                    @endif
                </div>

                <!-- Discovered Tools -->
                <div class="space-y-2">
                    <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Tools Tersedia ({{ count($tools) }})</p>
                    <div class="flex flex-wrap gap-2">
                        @forelse ($tools as $tool)
                            <div class="inline-flex items-center gap-2 rounded-[10px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3 py-1.5">
                                <span class="font-mono text-[12px] text-white">{{ $tool['name'] }}</span>
                                @if ($canEdit)
                                    <button type="button"
                                            @click="openTest('{{ route('console.mcp.call', $srv) }}', @js($srv->name), @js($tool['name']))"
                                            class="text-[10px] font-mono text-[#00B67A] hover:underline">
                                        Tes
                                    </button>
                                @endif
                            </div>
                        @empty
                            <p class="text-[12px] text-[var(--zf-dim)]">Belum ada tools terdeteksi. Klik Sync Tools.</p>
                        @endforelse
                    </div>
                </div>

                @if ($canEdit)
                    <form x-show="editOpen" x-cloak method="POST" action="{{ route('console.mcp.update', $srv) }}" class="pt-4 border-t border-[var(--zf-divider)] space-y-3">
                        @csrf
                        @method('PATCH')
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <input type="text" name="name" value="{{ $srv->name }}" required class="rounded-[10px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3 py-2 text-[12px] text-white">
                            <input type="url" name="endpoint_url" value="{{ $srv->endpoint_url }}" required class="rounded-[10px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3 py-2 text-[12px] font-mono text-white">
                            <input type="password" name="auth_token" placeholder="Token baru (kosongkan = tetap)" class="rounded-[10px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3 py-2 text-[12px] text-white">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3 space-y-2">
                                <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Agent yang Diberi Akses</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($agents as $ag)
                                        <label class="inline-flex items-center gap-1.5 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] px-3 py-1 text-[12px] text-white cursor-pointer">
                                            <input type="checkbox" name="assigned_agent_ids[]" value="{{ $ag->id }}" {{ in_array($ag->id, $srvAgents, true) ? 'checked' : '' }} class="accent-[#3B5BFF]">
                                            <span>{{ $ag->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3 space-y-2">
                                <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Assistant yang Diberi Akses</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($assistants as $ast)
                                        <label class="inline-flex items-center gap-1.5 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] px-3 py-1 text-[12px] text-white cursor-pointer">
                                            <input type="checkbox" name="assigned_assistant_ids[]" value="{{ $ast->id }}" {{ in_array($ast->id, $srvAssistants, true) ? 'checked' : '' }} class="accent-[#00B67A]">
                                            <span>{{ $ast->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between">
                            <label class="inline-flex items-center gap-2 text-[12px] text-white cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" {{ $srv->is_active ? 'checked' : '' }} class="accent-[#00B67A]">
                                <span>Aktifkan MCP Server ini</span>
                            </label>
                            <button type="submit" class="px-5 py-2 rounded-full bg-[var(--zf-accent)] text-white text-[12px] font-medium">Simpan Penugasan</button>
                        </div>
                    </form>
                @endif
            </div>
        @empty
            <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 text-[13px] text-[var(--zf-dim)]">
                Belum ada MCP Server terdaftar.
            </div>
        @endforelse
    </div>

    <!-- Test MCP Tool Modal -->
    <div x-show="testOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
        <div @click.away="testOpen = false" class="w-full max-w-[540px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                <h3 class="font-display font-bold text-[16px] text-white">Tes MCP Tool: <span class="font-mono text-[#9EB2FF]" x-text="testToolName"></span></h3>
                <button type="button" @click="testOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
            </div>
            <div class="space-y-2">
                <label class="block text-[11px] font-mono text-[var(--zf-dim)]">Arguments (JSON)</label>
                <textarea x-model="testArgs" rows="4" class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] p-3 text-[12px] font-mono text-white"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="runTest()" :disabled="testing" class="px-5 py-2 rounded-full bg-[#00B67A] text-white text-[12px] font-semibold">
                    <span x-text="testing ? 'Menjalankan...' : 'Jalankan Tool'"></span>
                </button>
            </div>
            <pre x-show="testResult" x-text="testResult" class="rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] p-3 text-[11px] font-mono text-[var(--zf-muted)] max-h-56 overflow-y-auto whitespace-pre-wrap"></pre>
        </div>
    </div>
</div>
@endsection
