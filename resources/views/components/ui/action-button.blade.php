@props([
    'href' => null,
    'color' => 'blue',
    'title' => '',
    'type' => 'button'
])

@php
    $colorClasses = match($color) {
        'blue' => '
            bg-primary/10
            text-primary
            hover:bg-primary/20
            focus-visible:ring-primary/30
        ',

        'yellow' => '
            bg-amber-50
            text-amber-700
            hover:bg-amber-100
            focus-visible:ring-amber-300
        ',

        'red' => '
            bg-error-container
            text-error
            hover:bg-error/10
            focus-visible:ring-error/30
        ',

        'green' => '
            bg-green-50
            text-green-700
            hover:bg-green-100
            focus-visible:ring-green-300
        ',

        default => '
            bg-surface-container
            text-on-surface-variant
            hover:bg-surface-container-high
            focus-visible:ring-outline-variant
        ',
    };

    $baseClasses = "
        inline-flex h-9 w-9
        items-center justify-center
        rounded-lg
        transition-colors duration-200
        focus:outline-none
        focus-visible:ring-2
        {$colorClasses}
    ";
@endphp

@if($href)
    <a
        href="{{ $href }}"
        title="{{ $title }}"
        {{ $attributes->merge(['class' => $baseClasses]) }}
    >
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        title="{{ $title }}"
        {{ $attributes->merge(['class' => $baseClasses]) }}
    >
        {{ $slot }}
    </button>
@endif