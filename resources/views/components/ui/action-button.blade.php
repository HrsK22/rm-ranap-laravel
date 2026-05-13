@props([
    'href' => null, 
    'color' => 'blue', 
    'title' => '', 
    'type' => 'button'
])

@php
    // Menentukan warna tombol berdasarkan prop 'color'
    $colorClasses = match($color) {
        'blue'   => 'bg-blue-50 text-blue-600 hover:bg-blue-100 focus:ring-blue-500',
        'yellow' => 'bg-yellow-50 text-yellow-600 hover:bg-yellow-100 focus:ring-yellow-500',
        'red'    => 'bg-red-50 text-red-600 hover:bg-red-100 focus:ring-red-500',
        'green'  => 'bg-green-50 text-green-600 hover:bg-green-100 focus:ring-green-500',
        default  => 'bg-gray-50 text-gray-600 hover:bg-gray-100 focus:ring-gray-500',
    };
    
    // Class dasar yang sama untuk semua tombol aksi (w-8 h-8, rounded)
    $baseClasses = "w-8 h-8 rounded-md flex items-center justify-center transition focus:outline-none focus:ring-2 {$colorClasses}";
@endphp

<!-- Jika href dikirim, render sebagai tautan (<a>) -->
@if($href)
    <a href="{{ $href }}" title="{{ $title }}" {{ $attributes->merge(['class' => $baseClasses]) }}>
        {{ $slot }}
    </a>
<!-- Jika tidak ada href, render sebagai tombol (<button>) -->
@else
    <button type="{{ $type }}" title="{{ $title }}" {{ $attributes->merge(['class' => $baseClasses]) }}>
        {{ $slot }}
    </button>
@endif