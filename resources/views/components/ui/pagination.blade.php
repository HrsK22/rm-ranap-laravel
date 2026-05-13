@if ($paginator->hasPages())
    <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex flex-col sm:flex-row items-center justify-between text-sm gap-4">
        
        <!-- Info Teks Kiri -->
        <span class="text-gray-500">
            Menampilkan {{ $paginator->firstItem() }} hingga {{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </span>
        
        <!-- Tombol Paginasi Kanan -->
        <div class="flex space-x-1">
            
            {{-- Tombol Sebelumnya (Previous) --}}
            @if ($paginator->onFirstPage())
                <span class="px-3 py-1 rounded border border-gray-200 text-gray-400 bg-gray-100 cursor-not-allowed select-none">&lsaquo;</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="px-3 py-1 rounded border border-gray-200 text-gray-500 hover:bg-white bg-transparent transition focus:outline-none">&lsaquo;</a>
            @endif

            {{-- Angka-angka Halaman --}}
            @foreach ($elements as $element)
                {{-- Jika Ada Titik-titik (Pemisah halaman sangat banyak) --}}
                @if (is_string($element))
                    <span class="px-2 py-1 text-gray-400">{{ $element }}</span>
                @endif

                {{-- Link Halaman Berupa Angka --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            {{-- Halaman Aktif (Warna Biru) --}}
                            <span class="px-3 py-1 rounded bg-blue-600 text-white shadow-sm focus:outline-none">{{ $page }}</span>
                        @else
                            {{-- Halaman Tidak Aktif --}}
                            <a href="{{ $url }}" class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-white bg-transparent transition focus:outline-none">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Tombol Selanjutnya (Next) --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="px-3 py-1 rounded border border-gray-200 text-gray-500 hover:bg-white bg-transparent transition focus:outline-none">&rsaquo;</a>
            @else
                <span class="px-3 py-1 rounded border border-gray-200 text-gray-400 bg-gray-100 cursor-not-allowed select-none">&rsaquo;</span>
            @endif
            
        </div>
    </div>
@endif