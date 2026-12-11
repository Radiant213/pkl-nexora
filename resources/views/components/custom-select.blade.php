@props([
    'name',
    'options' => [],
    'selected' => null,
    'placeholder' => 'Pilih opsi...',
    'searchable' => false,
    'size' => 'md',
    'id' => null,
    'hasError' => false,
    'allowEmpty' => true,
])

@php
    $componentId = $id ?? 'select-' . str_replace(['[', ']', '.'], '-', $name) . '-' . \Illuminate\Support\Str::random(4);
    $currentValue = (string) old($name, $selected ?? '');
    $items = [];
    if ($allowEmpty) {
        $items[] = ['value' => '', 'label' => $placeholder];
    }
    foreach ($options as $optValue => $optLabel) {
        $items[] = ['value' => (string) $optValue, 'label' => (string) $optLabel];
    }
    $paddingClass = $size === 'sm' ? 'px-3 py-2 text-sm' : 'px-3.5 py-2.5 text-sm';
@endphp

<div
    x-data="{
        open: false,
        search: '',
        value: @js($currentValue),
        options: @js($items),
        activeIndex: -1,
        get filteredOptions() {
            if (!this.search.trim()) return this.options;
            const q = this.search.toLowerCase();
            return this.options.filter(o => o.label.toLowerCase().includes(q));
        },
        get selectedLabel() {
            const found = this.options.find(o => o.value === this.value);
            return found ? found.label : @js($placeholder);
        },
        selectOption(opt) {
            this.value = opt.value;
            this.open = false;
            this.search = '';
        },
        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.activeIndex = this.filteredOptions.findIndex(o => o.value === this.value);
                this.$nextTick(() => {
                    if (this.$refs.searchInput) this.$refs.searchInput.focus();
                });
            }
        },
        moveDown() {
            if (!this.open) { this.toggle(); return; }
            if (this.activeIndex < this.filteredOptions.length - 1) this.activeIndex++;
        },
        moveUp() {
            if (this.activeIndex > 0) this.activeIndex--;
        },
        chooseActive() {
            if (this.open && this.activeIndex >= 0 && this.filteredOptions[this.activeIndex]) {
                this.selectOption(this.filteredOptions[this.activeIndex]);
            }
        }
    }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
    class="relative"
>
    <input type="hidden" id="{{ $componentId }}" name="{{ $name }}" :value="value">

    <button
        type="button"
        @click="toggle()"
        @keydown.arrow-down.prevent="moveDown()"
        @keydown.arrow-up.prevent="moveUp()"
        @keydown.enter.prevent="open ? chooseActive() : toggle()"
        aria-haspopup="listbox"
        :aria-expanded="open"
        class="w-full flex items-center justify-between gap-2 rounded-xl border {{ $hasError ? 'border-[#9A3B48] dark:border-[#F09EA9]' : 'border-nexora-border' }} bg-nexora-surface {{ $paddingClass }} text-left transition-all duration-150 focus:outline-none focus:border-nexora-primary focus:ring-3 focus:ring-nexora-primary/15 cursor-pointer"
    >
        <span class="truncate" :class="value === '' ? 'text-nexora-muted' : 'text-nexora-text font-medium'" x-text="selectedLabel"></span>
        <x-icon name="chevron-down" class="w-4 h-4 text-nexora-muted shrink-0 transition-transform duration-200" ::class="open ? 'rotate-180 text-nexora-primary' : ''" />
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.98]"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 -translate-y-1 scale-[0.98]"
        class="absolute left-0 right-0 z-40 mt-1.5 rounded-xl border border-nexora-border bg-nexora-surface shadow-lg overflow-hidden"
        role="listbox"
    >
        @if ($searchable || count($items) > 6)
            <div class="p-2 border-b border-nexora-border bg-nexora-surface-alt/60">
                <div class="relative">
                    <x-icon name="search" class="w-3.5 h-3.5 text-nexora-muted absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                        type="text"
                        x-ref="searchInput"
                        x-model="search"
                        @keydown.arrow-down.prevent="moveDown()"
                        @keydown.arrow-up.prevent="moveUp()"
                        @keydown.enter.prevent="chooseActive()"
                        placeholder="Cari..."
                        class="w-full rounded-lg border border-nexora-border bg-nexora-surface pl-8 pr-2.5 py-1.5 text-xs text-nexora-text placeholder:text-nexora-muted focus:outline-none focus:border-nexora-primary"
                    >
                </div>
            </div>
        @endif

        <ul class="max-h-56 overflow-y-auto py-1">
            <template x-for="(opt, idx) in filteredOptions" :key="opt.value + '-' + idx">
                <li>
                    <button
                        type="button"
                        @click="selectOption(opt)"
                        @mouseenter="activeIndex = idx"
                        :class="{
                            'bg-nexora-tint text-nexora-primary font-semibold': value === opt.value,
                            'bg-nexora-surface-alt/70': value !== opt.value && activeIndex === idx,
                            'text-nexora-text': value !== opt.value && activeIndex !== idx
                        }"
                        class="w-full flex items-center justify-between gap-2 px-3.5 py-2 text-sm text-left transition-colors cursor-pointer"
                        role="option"
                        :aria-selected="value === opt.value"
                    >
                        <span class="truncate" x-text="opt.label"></span>
                        <x-icon x-show="value === opt.value" name="check" class="w-4 h-4 text-nexora-primary shrink-0" />
                    </button>
                </li>
            </template>
            <li x-show="filteredOptions.length === 0" class="px-3.5 py-2.5 text-xs text-nexora-muted text-center">
                Tidak ada opsi yang cocok.
            </li>
        </ul>
    </div>
</div>
