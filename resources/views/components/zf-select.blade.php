@props([
    'name',
    'options' => [],
    'value' => '',
    'placeholder' => 'Pilih opsi...',
    'xModel' => null,
    'compact' => false,
])

@php
    $normalized = collect($options)->map(function ($label, $key) {
        if (is_array($label) && isset($label['value'], $label['label'])) {
            return ['value' => (string) $label['value'], 'label' => (string) $label['label']];
        }
        return ['value' => (string) $key, 'label' => (string) $label];
    })->values()->all();
@endphp

<div x-data="{
        open: false,
        options: @js($normalized),
        selected: @js((string) $value),
        init() {
            @if ($xModel)
                this.$watch('selected', val => { {{ $xModel }} = val; });
            @endif
        },
        get selectedLabel() {
            const found = this.options.find(o => String(o.value) === String(this.selected));
            return found ? found.label : @js($placeholder);
        },
        choose(val) {
            this.selected = String(val);
            this.open = false;
            this.$dispatch('zf-change', { name: @js($name), value: this.selected });
        }
    }"
     @click.outside="open = false"
     @zf-set-select.window="if ($event.detail.name === @js($name)) selected = String($event.detail.value)"
     class="relative w-full">
    <input type="hidden" name="{{ $name }}" :value="selected">

    <button type="button" @click="open = !open"
            class="w-full flex items-center justify-between gap-2 rounded-[12px] bg-[var(--zf-surface)] hover:bg-[var(--zf-subtle)] border border-[var(--zf-border)] {{ $compact ? 'px-3 py-1.5 text-[12px]' : 'px-3.5 py-2.5 text-[13px]' }} text-left text-white transition focus:border-[var(--zf-accent)] focus:outline-none">
        <span class="truncate" :class="selected === '' ? 'text-[var(--zf-dim)]' : 'text-white'" x-text="selectedLabel"></span>
        <svg class="w-4 h-4 shrink-0 text-[var(--zf-muted)] transition-transform duration-150" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    <div x-show="open" x-transition.opacity.duration.150ms
         class="absolute left-0 right-0 z-50 mt-1.5 max-h-60 overflow-y-auto rounded-[14px] bg-[#181A1F] border border-[var(--zf-border)] p-1.5 shadow-2xl"
         style="display: none;">
        <template x-for="opt in options" :key="opt.value">
            <button type="button" @click="choose(opt.value)"
                    :class="String(selected) === String(opt.value) ? 'bg-[var(--zf-accent)] text-white' : 'text-[var(--zf-muted)] hover:bg-[var(--zf-subtle)] hover:text-white'"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-[10px] text-[12px] text-left transition">
                <span class="truncate" x-text="opt.label"></span>
                <span x-show="String(selected) === String(opt.value)" class="font-mono text-[10px]">✓</span>
            </button>
        </template>
    </div>
</div>
