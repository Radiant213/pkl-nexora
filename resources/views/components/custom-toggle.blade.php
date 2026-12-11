@props([
    'name',
    'id' => null,
    'label' => '',
    'description' => null,
    'checked' => false,
    'value' => '1',
])

@php
    $inputId = $id ?? 'tgl-' . $name . '-' . \Illuminate\Support\Str::random(4);
    $isChecked = (bool) old($name, $checked);
@endphp

<label for="{{ $inputId }}" {{ $attributes->merge(['class' => 'flex items-center justify-between gap-3 cursor-pointer select-none group rounded-xl border border-nexora-border bg-nexora-surface-alt/50 px-3.5 py-2.5 transition-colors hover:border-nexora-primary/40']) }}>
    <div class="min-w-0">
        <div class="text-sm font-medium text-nexora-text">{{ $label ?: $slot }}</div>
        @if ($description)
            <div class="text-xs text-nexora-muted mt-0.5">{{ $description }}</div>
        @endif
    </div>
    <span class="relative inline-flex items-center shrink-0">
        <input
            type="checkbox"
            id="{{ $inputId }}"
            name="{{ $name }}"
            value="{{ $value }}"
            class="sr-only peer"
            @checked($isChecked)
        >
        <span class="w-10 h-5.5 rounded-full bg-nexora-border transition-colors duration-200 peer-checked:bg-nexora-primary peer-focus-visible:ring-3 peer-focus-visible:ring-nexora-primary/25"></span>
        <span class="absolute left-0.5 top-0.5 w-4.5 h-4.5 rounded-full bg-white shadow-xs transition-transform duration-200 peer-checked:translate-x-4.5"></span>
    </span>
</label>
