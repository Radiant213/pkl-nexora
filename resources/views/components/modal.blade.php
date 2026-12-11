@props([
    'name',
    'title' => '',
    'subtitle' => null,
    'maxWidth' => 'lg',
])

@php
    $widthClass = match ($maxWidth) {
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        '2xl' => 'max-w-2xl',
        '3xl' => 'max-w-3xl',
        default => 'max-w-lg',
    };
@endphp

<div
    x-data="{
        open: false,
        modalTitle: @js($title),
        modalSubtitle: @js($subtitle),
        payload: {}
    }"
    x-init="$watch('open', value => { if (!value) $dispatch('stop-camera', { name: @js($name) }); })"
    @open-modal.window="
        if ($event.detail === @js($name) || ($event.detail && $event.detail.name === @js($name))) {
            payload = (typeof $event.detail === 'object' && $event.detail !== null) ? $event.detail : {};
            if (payload.title) modalTitle = payload.title;
            if (payload.subtitle !== undefined) modalSubtitle = payload.subtitle;
            open = true;
        }
    "
    @close-modal.window="if (!$event.detail || $event.detail === @js($name)) open = false"
    @keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
>
    {{-- Backdrop --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="open = false"
        class="fixed inset-0 bg-[#161113]/55 dark:bg-black/75 backdrop-blur-xs"
    ></div>

    {{-- Dialog --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="relative z-10 w-full {{ $widthClass }} rounded-2xl border border-nexora-border bg-nexora-surface shadow-2xl overflow-hidden"
    >
        <div class="flex items-start justify-between gap-3 px-5 py-4 border-b border-nexora-border">
            <div class="min-w-0">
                <h3 class="text-base font-bold text-nexora-text leading-snug" x-text="modalTitle"></h3>
                <p x-show="modalSubtitle" x-text="modalSubtitle" class="text-xs text-nexora-muted mt-0.5"></p>
            </div>
            <button
                type="button"
                @click="open = false"
                aria-label="Tutup"
                class="rounded-xl p-1.5 text-nexora-muted hover:text-nexora-text hover:bg-nexora-tint/60 transition-colors cursor-pointer"
            >
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>

        <div class="p-5">
            {{ $slot }}
        </div>
    </div>
</div>
