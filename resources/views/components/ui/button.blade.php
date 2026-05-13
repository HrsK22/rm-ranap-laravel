@props([
    'variant' => 'primary', 
    'type' => 'submit', 
    'as' => 'button', 
    'href' => null
])

@php
    $baseClasses = 'flex items-center justify-center px-4 py-2 rounded-lg transition shadow-sm text-sm font-medium w-full sm:w-auto focus:outline-none';
    
    $variantClasses = match($variant) {
        'primary' => 'bg-blue-600 text-white hover:bg-blue-700',
        'secondary' => 'bg-gray-100 text-gray-700 border border-gray-200 hover:bg-gray-200',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        default => 'bg-blue-600 text-white hover:bg-blue-700'
    };

    $classes = $baseClasses . ' ' . $variantClasses;
@endphp

@if($as === 'a' || $href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif