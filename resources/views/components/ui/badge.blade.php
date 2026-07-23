@props([
    'color' => 'blue'
])

@php
    $colors = [
        'blue' => '
            bg-primary/10
            text-primary
            border-primary/10
        ',

        'green' => '
            bg-green-100
            text-green-700
            border-green-200
        ',

        'red' => '
            bg-error-container
            text-error
            border-error/10
        ',

        'yellow' => '
            bg-amber-100
            text-amber-700
            border-amber-200
        ',

        'gray' => '
            bg-surface-container-high
            text-on-surface-variant
            border-outline-variant/20
        ',

        'purple' => '
            bg-purple-100
            text-purple-700
            border-purple-200
        ',

        'pink' => '
            bg-pink-100
            text-pink-700
            border-pink-200
        ',

        'orange' => '
            bg-orange-100
            text-orange-700
            border-orange-200
        ',
    ];

    $colorClass = $colors[$color] ?? $colors['blue'];
@endphp

<span
    {{ $attributes->merge([
        'class' => "
            inline-flex items-center
            rounded-full border
            px-3 py-1
            text-xs font-semibold leading-4
            {$colorClass}
        "
    ]) }}
>
    {{ $slot }}
</span>