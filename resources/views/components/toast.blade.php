@props([
    'type' => 'success',
    'message' => '',
])

@if ($message)
    @php
        $isError = $type === 'error';
        $boxClass = $isError
            ? 'border-[#ECC9CE] dark:border-[#5D333C] bg-[#FFF5F6] dark:bg-[#2E1A1F] text-[#9A3B48] dark:text-[#F09EA9]'
            : 'border-[#CFE3D6] dark:border-[#2C5340] bg-[#F4FAF6] dark:bg-[#192B22] text-[#2F684A] dark:text-[#8CD3AD]';
    @endphp
    <div
        x-data="{
            show: true,
            timer: null,
            startTimer() { this.timer = setTimeout(() => this.show = false, 5000); },
            pauseTimer() { clearTimeout(this.timer); }
        }"
        x-init="startTimer()"
        @mouseenter="pauseTimer()"
        @mouseleave="startTimer()"
        x-show="show"
        x-transition:enter="transition ease-out duration-250"
        x-transition:enter-start="opacity-0 translate-y-2 sm:translate-x-4 sm:translate-y-0"
        x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        role="alert"
        class="pointer-events-auto flex items-start gap-3 rounded-2xl border px-4 py-3.5 shadow-lg backdrop-blur-xs {{ $boxClass }}"
    >
        <x-icon :name="$isError ? 'alert-circle' : 'check-circle'" class="w-5 h-5 shrink-0 mt-0.5" />
        <div class="text-sm font-medium leading-snug flex-1">{{ $message }}</div>
        <button
            type="button"
            @click="show = false"
            aria-label="Tutup notifikasi"
            class="rounded-lg p-1 opacity-70 hover:opacity-100 transition-opacity cursor-pointer"
        >
            <x-icon name="x" class="w-4 h-4" />
        </button>
    </div>
@endif
