@props([
    'variant' => 'primary',
    'type' => 'submit',
    'as' => 'button',
    'href' => null
])

@php
    $baseClasses = '
        inline-flex items-center justify-center gap-2
        rounded-lg px-4 py-3
        text-sm font-semibold leading-5
        shadow-sm
        transition-all duration-200
        focus:outline-none
        focus-visible:ring-2
        focus-visible:ring-offset-2
        active:scale-[0.98]
        disabled:cursor-not-allowed
        disabled:opacity-60
    ';

    $variantClasses = match($variant) {
        'primary' => '
            bg-primary
            text-on-primary
            hover:bg-on-primary-fixed-variant
            focus-visible:ring-primary/40
        ',

        'secondary' => '
            border border-primary
            bg-transparent
            text-primary
            hover:bg-primary/10
            focus-visible:ring-primary/30
        ',

        'danger' => '
            bg-error
            text-on-error
            hover:bg-on-error-container
            focus-visible:ring-error/40
        ',

        default => '
            bg-primary
            text-on-primary
            hover:bg-on-primary-fixed-variant
            focus-visible:ring-primary/40
        '
    };

    $classes = $baseClasses . ' ' . $variantClasses;
@endphp

@if($as === 'a' || $href)
    <a
        href="{{ $href }}"
        {{ $attributes->merge(['class' => $classes]) }}
    >
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        {{ $attributes->merge(['class' => $classes]) }}
    >
        {{ $slot }}
    </button>
@endif