@props([
    'name',
    'options' => [],
    'value' => '',
    'placeholder' => 'Ketik nama untuk mencari...',
    'required' => false,
    'emptyText' => 'Data tidak ditemukan.',
    'syncEvent' => null,
    'compact' => false,
])

@php
    $normalizedOptions = collect($options)->map(fn ($opt) => [
        'value' => (string) ($opt['value'] ?? ''),
        'label' => (string) ($opt['label'] ?? ''),
        'meta' => (string) ($opt['meta'] ?? ''),
        'search' => mb_strtolower((string) ($opt['search'] ?? (($opt['label'] ?? '').' '.($opt['meta'] ?? '')))),
    ])->values()->all();

    $initialValue = (string) old($name, $value ?? '');
    $initialMatch = collect($normalizedOptions)->firstWhere('value', $initialValue);
    $initialQuery = $initialMatch['label'] ?? '';
@endphp

<div
    x-data="{
        options: @js($normalizedOptions),
        selectedValue: @js($initialValue),
        selectedLabel: @js($initialQuery),
        query: @js($initialQuery),
        open: false,
        highlighted: 0,
        errorMsg: '',
        required: @js((bool) $required),
        init() {
            if (this.required) {
                const form = this.$el.closest('form');
                if (form) {
                    form.addEventListener('submit', (e) => {
                        if (!this.selectedValue) {
                            e.preventDefault();
                            this.errorMsg = 'Silakan pilih data dari daftar terlebih dahulu.';
                            this.open = true;
                            this.$nextTick(() => this.$refs.searchInput?.focus());
                        }
                    });
                }
            }
        },
        get filtered() {
            const q = this.query.trim().toLowerCase();
            if (!q || (this.selectedValue && this.query === this.selectedLabel)) {
                return this.options;
            }
            return this.options.filter(o => o.search.includes(q));
        },
        get visibleOptions() {
            return this.filtered.slice(0, 50);
        },
        select(opt) {
            this.selectedValue = opt.value;
            this.selectedLabel = opt.label;
            this.query = opt.label;
            this.open = false;
            this.errorMsg = '';
            this.highlighted = 0;
        },
        clear() {
            this.selectedValue = '';
            this.selectedLabel = '';
            this.query = '';
            this.errorMsg = '';
            this.highlighted = 0;
            this.open = true;
            this.$nextTick(() => this.$refs.searchInput?.focus());
        },
        onInput() {
            this.open = true;
            this.highlighted = 0;
            this.errorMsg = '';
            if (this.query !== this.selectedLabel) {
                this.selectedValue = '';
            }
        },
        syncFromValue(val) {
            const strVal = val ? String(val) : '';
            const found = this.options.find(o => o.value === strVal);
            if (found) {
                this.selectedValue = found.value;
                this.selectedLabel = found.label;
                this.query = found.label;
            } else {
                this.selectedValue = '';
                this.selectedLabel = '';
                this.query = '';
            }
            this.errorMsg = '';
            this.open = false;
            this.highlighted = 0;
        },
        moveDown() {
            if (!this.open) {
                this.open = true;
                return;
            }
            if (this.visibleOptions.length > 0) {
                this.highlighted = (this.highlighted + 1) % this.visibleOptions.length;
            }
        },
        moveUp() {
            if (!this.open) {
                this.open = true;
                return;
            }
            if (this.visibleOptions.length > 0) {
                this.highlighted = (this.highlighted - 1 + this.visibleOptions.length) % this.visibleOptions.length;
            }
        },
        pickHighlighted() {
            if (this.open && this.visibleOptions[this.highlighted]) {
                this.select(this.visibleOptions[this.highlighted]);
            }
        }
    }"
    @if($syncEvent)
        x-on:{{ $syncEvent }}.window="syncFromValue($event.detail?.value ?? '')"
    @endif
    @click.outside="open = false"
    class="relative w-full"
>
    <input type="hidden" name="{{ $name }}" :value="selectedValue">

    <div class="relative">
        <input
            x-ref="searchInput"
            type="text"
            x-model="query"
            @focus="open = true"
            @input="onInput()"
            @keydown.arrow-down.prevent="moveDown()"
            @keydown.arrow-up.prevent="moveUp()"
            @keydown.enter.prevent="pickHighlighted()"
            @keydown.escape="open = false"
            autocomplete="off"
            placeholder="{{ $placeholder }}"
            class="w-full rounded-xl border bg-white pr-14 text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none {{ $compact ? 'px-3 py-2 text-xs' : 'px-3.5 py-2 text-sm' }}"
            :class="errorMsg ? 'border-rose-400 ring-1 ring-rose-200' : 'border-slate-300'"
        >

        <div class="absolute inset-y-0 right-0 flex items-center gap-0.5 pr-2">
            <button
                type="button"
                x-show="query.length > 0"
                x-cloak
                @click="clear()"
                class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 cursor-pointer"
                title="Hapus pencarian"
                aria-label="Hapus pencarian"
            >
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                </svg>
            </button>
            <button
                type="button"
                @click="open = !open; if (open) $nextTick(() => $refs.searchInput?.focus())"
                class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 cursor-pointer"
                aria-label="Buka daftar"
            >
                <svg class="h-4 w-4 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                </svg>
            </button>
        </div>
    </div>

    <p x-show="errorMsg" x-cloak x-text="errorMsg" class="mt-1 text-xs font-medium text-rose-600"></p>

    <div
        x-show="open"
        x-cloak
        class="absolute left-0 right-0 z-40 mt-1.5 max-h-56 overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-xl"
    >
        <template x-for="(opt, idx) in visibleOptions" :key="opt.value">
            <button
                type="button"
                @mousedown.prevent="select(opt)"
                @mouseenter="highlighted = idx"
                class="flex w-full items-start justify-between gap-2 px-3.5 py-2 text-left transition cursor-pointer"
                :class="{
                    'bg-blue-50 text-slate-900': idx === highlighted || opt.value === selectedValue,
                    'text-slate-700 hover:bg-slate-50': idx !== highlighted && opt.value !== selectedValue
                }"
            >
                <div class="min-w-0">
                    <div class="truncate font-semibold {{ $compact ? 'text-xs' : 'text-sm' }}" x-text="opt.label"></div>
                    <div x-show="opt.meta" class="truncate text-xs text-slate-500" x-text="opt.meta"></div>
                </div>
                <svg x-show="opt.value === selectedValue" class="h-4 w-4 shrink-0 text-brand mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                </svg>
            </button>
        </template>

        <div x-show="filtered.length === 0" class="px-3.5 py-3 text-center text-xs text-slate-400">
            {{ $emptyText }}
        </div>

        <div x-show="filtered.length > 50" class="border-t border-slate-100 bg-slate-50 px-3.5 py-1.5 text-center text-xs text-slate-500"
             x-text="'Menampilkan 50 dari ' + filtered.length + ' hasil. Ketik lebih spesifik untuk mempersempit.'">
        </div>
    </div>
</div>
