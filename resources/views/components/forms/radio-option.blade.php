@props([
    'id' => null,
    'name',
    'value' => '',
    'label',
    'checked' => false,
    'disabled' => false,
])

@php
    $inputId = $id
        ?: $name . '-' . (
            (string) $value === ''
                ? 'semua'
                : \Illuminate\Support\Str::slug((string) $value)
        );
@endphp

<label
    for="{{ $inputId }}"
    class="
        group flex w-full cursor-pointer items-center gap-3
        rounded-lg border px-4 py-3
        transition-colors duration-200
        hover:border-primary/40
        hover:bg-surface-container-low
        focus-within:ring-2
        focus-within:ring-primary/30
        {{ $checked
            ? 'border-primary bg-primary/5'
            : 'border-outline-variant/30 bg-surface-container-lowest'
        }}
        {{ $disabled ? 'cursor-not-allowed opacity-50' : '' }}
    "
>
    <input
        type="radio"
        id="{{ $inputId }}"
        name="{{ $name }}"
        value="{{ $value }}"
        @checked($checked)
        @disabled($disabled)
        {{ $attributes->merge([
            'class' => '
                h-4 w-4 shrink-0
                border-outline-variant
                text-primary
                focus:ring-primary/30
                disabled:cursor-not-allowed
            '
        ]) }}
    >

    <span class="text-sm font-medium text-on-surface">
        {{ $label }}
    </span>
</label>