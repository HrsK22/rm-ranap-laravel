@props(['title', 'value', 'color' => 'blue'])

@php
    // Menentukan kelas warna berdasarkan property 'color' yang dikirim
    $colorClasses = match($color) {
        'blue'   => 'bg-blue-100 text-blue-600',
        'green'  => 'bg-green-100 text-green-600',
        'yellow' => 'bg-yellow-100 text-yellow-600',
        'red'    => 'bg-red-100 text-red-600',
        'purple' => 'bg-purple-100 text-purple-600',
        default  => 'bg-gray-100 text-gray-600',
    };
@endphp

<div class="bg-white rounded-lg shadow-sm p-6 border border-gray-100">
    <div class="flex items-center">
        <div class="p-3 rounded-full {{ $colorClasses }}">
            <!-- Slot ini akan diisi oleh icon SVG dari luar -->
            {{ $slot }}
        </div>
        <div class="ml-4">
            <p class="mb-2 text-sm font-medium text-gray-600">{{ $title }}</p>
            <p class="text-2xl font-semibold text-gray-800">{{ $value }}</p>
        </div>
    </div>
</div>