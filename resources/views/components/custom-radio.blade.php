@props([
    'name',
    'options' => [],
    'selected' => null,
    'columns' => 'auto',
    'required' => false,
    'size' => 'md',
])

@php
    $currentValue = (string) old($name, $selected ?? '');
    $gridClass = match ($columns) {
        '2' => 'grid grid-cols-1 sm:grid-cols-2 gap-2.5',
        '3' => 'grid grid-cols-1 sm:grid-cols-3 gap-2.5',
        '4' => 'grid grid-cols-2 sm:grid-cols-4 gap-2.5',
        default => 'flex flex-wrap gap-2',
    };
    $padClass = $size === 'sm' ? 'px-3 py-2 text-xs' : 'px-3.5 py-2.5 text-sm';
@endphp

<div class="{{ $gridClass }}" role="radiogroup">
    @foreach ($options as $optValue => $optLabel)
        @php
            $val = (string) $optValue;
            $label = is_array($optLabel) ? ($optLabel['label'] ?? $val) : (string) $optLabel;
            $desc = is_array($optLabel) ? ($optLabel['desc'] ?? null) : null;
            $inputId = 'radio-' . $name . '-' . \Illuminate\Support\Str::slug($val ?: 'empty') . '-' . $loop->index;
        @endphp
        <label for="{{ $inputId }}" class="cursor-pointer group {{ $columns === 'auto' ? 'flex-1 min-w-[90px]' : '' }}">
            <input
                type="radio"
                id="{{ $inputId }}"
                name="{{ $name }}"
                value="{{ $val }}"
                class="sr-only peer"
                @checked($currentValue === $val)
                @required($required && $loop->first)
            >
            <div class="{{ $padClass }} rounded-xl border border-nexora-border bg-nexora-surface transition-all duration-150 flex items-center gap-2.5 peer-checked:border-nexora-primary peer-checked:bg-nexora-tint peer-checked:text-nexora-primary peer-focus-visible:ring-3 peer-focus-visible:ring-nexora-primary/20 group-hover:border-nexora-primary/45">
                <span class="w-4 h-4 rounded-full border-2 border-nexora-border bg-nexora-surface flex items-center justify-center shrink-0 transition-colors peer-checked:border-nexora-primary group-has-[:checked]:border-nexora-primary">
                    <span class="w-2 h-2 rounded-full bg-nexora-primary scale-0 transition-transform duration-150 group-has-[:checked]:scale-100"></span>
                </span>
                <div class="min-w-0">
                    <div class="font-medium leading-tight truncate">{{ $label }}</div>
                    @if ($desc)
                        <div class="text-xs text-nexora-muted mt-0.5">{{ $desc }}</div>
                    @endif
                </div>
            </div>
        </label>
    @endforeach
</div>
