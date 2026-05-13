@props(['id', 'title'])

<div id="{{ $id }}" class="fixed inset-0 z-60 hidden items-center justify-center bg-gray-900/50 backdrop-blur-sm transition-opacity">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md mx-4 overflow-hidden transform transition-all">
        
        <!-- Header Modal -->
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-medium text-gray-900">{{ $title }}</h3>
            <!-- Tombol Close Modal (Otomatis menutup berdasarkan ID) -->
            <button type="button" onclick="document.getElementById('{{ $id }}').classList.replace('flex', 'hidden'); document.body.style.overflow = '';" class="text-gray-400 hover:text-gray-500 focus:outline-none">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <!-- Body Modal -->
        <div class="px-6 py-4 space-y-4">
            {{ $slot }}
        </div>

        <!-- Footer Modal (Opsional, untuk tombol Batal/Simpan) -->
        @if(isset($footer))
        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end space-x-3">
            {{ $footer }}
        </div>
        @endif
        
    </div>
</div>