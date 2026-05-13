@props(['active' => false])

@php
    // Menentukan class Tailwind berdasarkan status 'active'
    $classes = $active
                ? 'flex items-center px-4 py-3 bg-gray-800 rounded-lg text-white hover:bg-gray-700 transition-colors'
                : 'flex items-center px-4 py-3 rounded-lg text-gray-400 hover:bg-gray-800 hover:text-white transition-colors';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>