@props([
    'name',
    'id' => null,
    'label' => '',
    'checked' => false,
    'value' => '1',
    'danger' => false,
])

@php
    $inputId = $id ?? 'chk-' . $name . '-' . \Illuminate\Support\Str::random(4);
    $isChecked = (bool) old($name, $checked);
@endphp

<label for="{{ $inputId }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 cursor-pointer select-none group']) }}>
    <input
        type="checkbox"
        id="{{ $inputId }}"
        name="{{ $name }}"
        value="{{ $value }}"
        class="sr-only peer"
        @checked($isChecked)
    >
    <span class="w-[18px] h-[18px] rounded-md border border-nexora-border bg-nexora-surface flex items-center justify-center shrink-0 transition-all duration-150 peer-focus-visible:ring-3 peer-focus-visible:ring-nexora-primary/20 {{ $danger ? 'peer-checked:bg-[#9A3B48] peer-checked:border-[#9A3B48] dark:peer-checked:bg-[#F09EA9] dark:peer-checked:border-[#F09EA9]' : 'peer-checked:bg-nexora-primary peer-checked:border-nexora-primary' }} group-hover:border-nexora-primary/60">
        <svg class="w-3 h-3 opacity-0 scale-75 transition-all duration-150 group-has-[:checked]:opacity-100 group-has-[:checked]:scale-100 {{ $danger ? 'text-white dark:text-[#1E1417]' : 'text-nexora-on-primary' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="20 6 9 17 4 12" />
        </svg>
    </span>
    @if ($label !== '')
        <span class="text-sm {{ $danger ? 'text-[#9A3B48] dark:text-[#F09EA9] font-medium' : 'text-nexora-text' }}">{{ $label }}</span>
    @else
        {{ $slot }}
    @endif
</label>
