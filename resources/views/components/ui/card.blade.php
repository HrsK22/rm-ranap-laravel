@props(['title' => '', 'description' => '', 'noPadding' => false])

<div class="bg-white rounded-lg shadow-sm border border-gray-100 mb-8 overflow-hidden">
    
    <!-- Area Header Card -->
    @if($title || isset($headerActions))
        <div class="px-6 py-4 border-b border-gray-100 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            
            <!-- Judul dan Deskripsi -->
            @if($title)
                <div>
                    <h2 class="text-lg font-semibold text-gray-800">{{ $title }}</h2>
                    @if($description)
                        <p class="text-sm text-gray-500 mt-1">{{ $description }}</p>
                    @endif
                </div>
            @endif
            
            <!-- Area Aksi (Tombol, Form Search, dll) -->
            @if(isset($headerActions))
                <div class="flex flex-col sm:flex-row items-center space-y-3 sm:space-y-0 sm:space-x-3 w-full md:w-auto">
                    {{ $headerActions }}
                </div>
            @endif

        </div>
    @endif

    <!-- Area Konten Utama -->
    <div class="{{ $noPadding ? '' : 'p-6' }}">
        {{ $slot }}
    </div>

    <!-- Area Footer (Opsional, jika ada) -->
    @if(isset($footer))
        {{ $footer }}
    @endif

</div>