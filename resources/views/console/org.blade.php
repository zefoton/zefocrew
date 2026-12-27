@extends('layouts.console')

@section('title', 'Org Chart - ZefoCrew')
@section('page_title', 'Org Chart (Drag & Drop Hierarki Agent)')

@section('content')
<div x-data="orgChartApp(@js($agents))" class="space-y-6">
    <div class="rounded-[16px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-[13px] text-[var(--zf-muted)]">
            <strong class="text-white">Drag & Drop:</strong> Tarik kartu agent dan jatuhkan ke atas kartu agent lain untuk menjadikannya bawahan struktural, atau jatuhkan ke zona <strong>Top Level (Utama)</strong>.
        </p>
        <div class="flex items-center gap-2">
            <span x-show="saving" class="font-mono text-[11px] text-[#9EB2FF]">Menyimpan struktur...</span>
            <a href="{{ route('console.agents') }}" class="px-4 py-1.5 rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] text-[12px] text-white">+ Kelola Agents</a>
        </div>
    </div>

    <!-- Root / CEO Dropzone -->
    <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-6">
        <div @dragover.prevent="dropTarget = 'root'"
             @dragleave="dropTarget = null"
             @drop.prevent="onDrop(null)"
             :class="dropTarget === 'root' ? 'border-[#3B5BFF] bg-[#3B5BFF]/10' : 'border-[#3B5BFF]/60 bg-[var(--zf-surface)]'"
             class="max-w-[380px] mx-auto rounded-[16px] border-2 p-4 text-center space-y-1 transition">
            <span class="rounded-full bg-[#3B5BFF]/20 px-2.5 py-0.5 font-mono text-[10px] text-[#9EB2FF]">TOP LEVEL DROPZONE</span>
            <h2 class="font-display font-bold text-[16px] text-white">{{ auth()->user()->name }}</h2>
            <p class="text-[11px] text-[var(--zf-muted)]">Jatuhkan agent di sini untuk menjadi langsung di level teratas</p>
        </div>

        <!-- Tree Levels -->
        <div class="space-y-6">
            <template x-for="level in levels" :key="level.depth">
                <div class="space-y-2">
                    <p class="text-[10px] font-mono uppercase tracking-[0.14em] text-[var(--zf-dim)]" x-text="'Level ' + (level.depth + 1)"></p>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <template x-for="ag in level.items" :key="ag.id">
                            <div draggable="true"
                                 @dragstart="dragId = ag.id"
                                 @dragend="dragId = null; dropTarget = null"
                                 @dragover.prevent="if (dragId !== ag.id) dropTarget = ag.id"
                                 @dragleave="if (dropTarget === ag.id) dropTarget = null"
                                 @drop.prevent="onDrop(ag.id)"
                                 :class="dropTarget === ag.id ? 'border-[#00B67A] bg-[#00B67A]/10' : 'border-[var(--zf-border)] bg-[var(--zf-surface)]'"
                                 class="cursor-grab active:cursor-grabbing rounded-[16px] border p-4 space-y-2 transition hover:border-[#3B5BFF]">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-2 font-display font-bold text-[15px] text-white">
                                        <span class="h-2 w-2 rounded-full" :class="ag.is_active ? 'bg-[#00B67A]' : 'bg-[#6E737D]'"></span>
                                        <span x-text="ag.name"></span>
                                    </span>
                                    <span class="rounded-full bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-2 py-0.5 font-mono text-[10px] text-[#9EB2FF]" x-text="ag.division"></span>
                                </div>
                                <p class="text-[12px] text-[var(--zf-muted)]" x-text="ag.role_title"></p>
                                <div class="text-[11px] font-mono text-[var(--zf-dim)] space-y-0.5 pt-1 border-t border-[var(--zf-divider)]">
                                    <p>Melapor ke: <span class="text-white" x-text="parentName(ag.parent_id)"></span></p>
                                    <p>Model: <span class="text-[#9EB2FF]" x-text="ag.model_name"></span></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

<script>
function orgChartApp(initialAgents) {
    return {
        agents: initialAgents,
        dragId: null,
        dropTarget: null,
        saving: false,
        parentName(pid) {
            if (!pid) return 'Top Level';
            const p = this.agents.find(a => a.id === pid);
            return p ? p.name : 'Top Level';
        },
        get levels() {
            const depthOf = (ag, seen = new Set()) => {
                if (!ag.parent_id || seen.has(ag.id)) return 0;
                seen.add(ag.id);
                const parent = this.agents.find(a => a.id === ag.parent_id);
                return parent ? 1 + depthOf(parent, seen) : 0;
            };
            const map = {};
            this.agents.forEach(ag => {
                const d = depthOf(ag);
                if (!map[d]) map[d] = [];
                map[d].push(ag);
            });
            return Object.keys(map).sort((a, b) => a - b).map(d => ({ depth: Number(d), items: map[d] }));
        },
        async onDrop(newParentId) {
            if (!this.dragId || this.dragId === newParentId) return;
            const targetId = this.dragId;
            this.dragId = null;
            this.dropTarget = null;
            this.saving = true;
            try {
                const res = await fetch('{{ route('console.org.reorder') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ agent_id: targetId, parent_id: newParentId }),
                });
                const data = await res.json();
                if (res.ok) {
                    const idx = this.agents.findIndex(a => a.id === targetId);
                    if (idx !== -1) this.agents[idx].parent_id = newParentId;
                } else {
                    alert(data.error || 'Gagal memperbarui hierarki.');
                }
            } catch (e) {
                alert('Koneksi gagal saat menyimpan struktur.');
            } finally {
                this.saving = false;
            }
        }
    };
}
</script>
@endsection
