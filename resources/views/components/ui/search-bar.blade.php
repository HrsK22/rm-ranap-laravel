@props([
    'placeholder' => 'Cari data...', 
    'filterTargetId' => null,
    'name' => 'search',
    'value' => ''
])

<div class="flex items-center w-full sm:w-auto">
    <!-- Tombol Filter (Hanya muncul jika parameter filterTargetId diisi) -->
    @if($filterTargetId)
    <button type="button" onclick="document.getElementById('{{ $filterTargetId }}').classList.replace('hidden', 'flex'); document.body.style.overflow = 'hidden';" class="p-2 border border-gray-300 text-gray-500 bg-gray-50 rounded-l-lg hover:bg-gray-100 transition focus:outline-none border-r-0" title="Filter Data">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
    </button>
    @endif
    
    <!-- Input Pencarian -->
    <div class="relative w-full {{ $filterTargetId ? 'sm:w-56' : 'sm:w-64' }}">
        <input 
            type="text" 
            name="{{ $name }}"
            value="{{ $value }}"
            placeholder="{{ $placeholder }}" 
            {{ $attributes->merge(['class' => 'w-full pl-3 pr-10 py-2 border border-gray-300 ' . ($filterTargetId ? 'rounded-r-lg' : 'rounded-lg') . ' focus:ring-blue-500 focus:border-blue-500 outline-none text-sm transition-colors']) }}
        >
        
        <!-- Logika Penampilan Icon -->
        @if($value)
            <!-- Tombol X (Clear Search) - Kembali ke URL asli tanpa parameter -->
            <a href="{{ request()->url() }}" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-red-500 transition-colors focus:outline-none cursor-pointer" title="Reset Pencarian">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </a>
        @else
            <!-- Icon Kaca Pembesar Default -->
            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
        @endif
    </div>
</div>