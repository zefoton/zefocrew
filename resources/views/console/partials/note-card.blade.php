@php
    $style = $colorStyles[$note->color] ?? $colorStyles['default'];
    $notePayload = [
        'id' => $note->id,
        'title' => $note->title,
        'type' => $note->type,
        'content' => $note->content,
        'items' => $note->items ?? [],
        'color' => $note->color,
        'is_pinned' => $note->is_pinned,
        'is_archived' => $note->is_archived,
        'access_rules' => $note->access_rules ?? ['assistants' => [], 'contacts' => []],
    ];
    $ruleCount = count((array) data_get($note->access_rules, 'assistants', [])) + count((array) data_get($note->access_rules, 'contacts', []));
@endphp

<div class="min-w-0 overflow-hidden rounded-[16px] border p-4 space-y-3 transition hover:border-[var(--zf-accent)]/60 {{ $style['bg'] }} {{ $style['border'] }}">
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0 flex-1 {{ $canEdit ? 'cursor-pointer' : '' }}"
             @if ($canEdit) @click='openEdit(@json($notePayload))' @endif>
            @if ($note->title)
                <h4 class="font-display font-semibold text-[15px] text-white break-words">{{ $note->title }}</h4>
            @endif
        </div>
        @if ($canEdit)
            <form method="POST" action="{{ route('console.notes.pin', $note) }}">
                @csrf
                <button type="submit" title="{{ $note->is_pinned ? 'Lepas sematan' : 'Sematkan' }}"
                        class="p-1 rounded-full transition {{ $note->is_pinned ? 'text-amber-300 bg-amber-500/15' : 'text-[var(--zf-dim)] hover:text-white' }}">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.966a1 1 0 00.95.69h4.17c.969 0 1.371 1.24.588 1.81l-3.374 2.452a1 1 0 00-.364 1.118l1.286 3.966c.3.921-.755 1.688-1.539 1.118l-3.374-2.452a1 1 0 00-1.175 0l-3.374 2.452c-.784.57-1.838-.197-1.539-1.118l1.286-3.966a1 1 0 00-.364-1.118L2.055 9.393c-.783-.57-.38-1.81.588-1.81h4.17a1 1 0 00.95-.69l1.286-3.966z"/>
                    </svg>
                </button>
            </form>
        @elseif ($note->is_pinned)
            <span class="text-amber-300 text-[11px]">★</span>
        @endif
    </div>

    @if ($note->type === 'checklist')
        @php $items = $note->items ?? []; @endphp
        <div class="space-y-1.5">
            @foreach ($items as $idx => $item)
                <label class="flex items-start gap-2 text-[13px] text-[var(--zf-text)] {{ $canEdit ? 'cursor-pointer' : '' }}">
                    <input type="checkbox"
                           {{ ! empty($item['done']) ? 'checked' : '' }}
                           {{ $canEdit ? '' : 'disabled' }}
                           @if ($canEdit) @change="toggleCardCheck({{ $note->id }}, {{ $idx }}, $event)" @endif
                           class="mt-0.5 rounded border-[var(--zf-border)] bg-[var(--zf-canvas)] text-[var(--zf-accent)]">
                    <span class="break-words {{ ! empty($item['done']) ? 'line-through opacity-55' : '' }}">{{ $item['text'] ?? '' }}</span>
                </label>
            @endforeach
        </div>
    @else
        <div class="{{ $canEdit ? 'cursor-pointer' : '' }}"
             @if ($canEdit) @click='openEdit(@json($notePayload))' @endif>
            <p class="text-[13px] text-[var(--zf-text)] whitespace-pre-line break-words leading-relaxed">{{ $note->content }}</p>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-[var(--zf-divider)] text-[11px]">
        <div class="flex items-center gap-1.5 font-mono text-[var(--zf-dim)]">
            <span>#{{ $note->id }}</span>
            @if ($note->source && $note->source !== 'web')
                <span class="px-1.5 py-0.5 rounded bg-black/25 text-[10px]">{{ $note->source }}</span>
            @endif
            @if ($ruleCount > 0)
                <span class="px-1.5 py-0.5 rounded bg-[var(--zf-accent)]/15 text-[#9EB2FF] text-[10px]">{{ $ruleCount }} akses</span>
            @endif
        </div>

        @if ($canEdit)
            <div class="flex items-center gap-1.5">
                <button type="button" @click='openAccess(@json($notePayload))'
                        title="Atur akses catatan"
                        class="p-1 rounded-full bg-black/25 text-[var(--zf-muted)] hover:text-white">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </button>
                <button type="button" @click='openEdit(@json($notePayload))'
                        class="px-2 py-0.5 rounded-full bg-black/25 text-[var(--zf-muted)] hover:text-white">
                    Edit
                </button>
                <form method="POST" action="{{ route('console.notes.archive', $note) }}">
                    @csrf
                    <button type="submit" class="px-2 py-0.5 rounded-full bg-black/25 text-[var(--zf-muted)] hover:text-white">
                        {{ $note->is_archived ? 'Pulihkan' : 'Arsip' }}
                    </button>
                </form>
                <form method="POST" action="{{ route('console.notes.destroy', $note) }}" onsubmit="return confirm('Hapus catatan ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-2 py-0.5 rounded-full bg-rose-500/15 text-rose-300 hover:bg-rose-500/25">
                        Hapus
                    </button>
                </form>
            </div>
        @endif
    </div>
</div>
