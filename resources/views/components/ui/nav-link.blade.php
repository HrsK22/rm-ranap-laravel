@props(['active' => false])

@php
    $classes = $active
        ? 'flex items-center px-4 py-3 bg-white/10 text-white border-l-4 border-primary rounded-r-lg transition-colors duration-200'
        : 'flex items-center px-4 py-3 rounded-lg text-teal-100/70 hover:bg-white/10 hover:text-white transition-colors duration-200';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>