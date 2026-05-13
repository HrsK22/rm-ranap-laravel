@props(['color' => 'blue'])

@php
    // Menentukan skema warna untuk label badge
    $colors = [
        'blue'   => 'bg-blue-100 text-blue-600',
        'green'  => 'bg-green-100 text-green-600',
        'red'    => 'bg-red-100 text-red-600',
        'yellow' => 'bg-yellow-100 text-yellow-600',
        'gray'   => 'bg-gray-100 text-gray-600',
        'purple' => 'bg-purple-100 text-purple-600',
        'pink'   => 'bg-pink-100 text-pink-600',
        'orange' => 'bg-orange-100 text-orange-600',
    ];
    $colorClass = $colors[$color] ?? $colors['blue'];
@endphp

<span {{ $attributes->merge(['class' => "py-1 px-3 rounded-full text-xs font-semibold {$colorClass}"]) }}>
    {{ $slot }}
</span>