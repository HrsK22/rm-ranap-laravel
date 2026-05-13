@props(['id' => 'modalDelete'])

<div id="{{ $id }}" class="fixed inset-0 z-70 hidden items-center justify-center bg-gray-900/50 backdrop-blur-sm transition-opacity">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-sm mx-4 overflow-hidden transform transition-all p-6 text-center">
        
        <!-- Ikon Peringatan -->
        <svg class="mx-auto mb-4 text-red-500 w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
        </svg>
        
        <h3 class="mb-5 text-lg font-normal text-gray-500">Apakah Anda yakin ingin menghapus data ini? Data yang dihapus tidak dapat dikembalikan.</h3>
        
        <!-- Form Delete dinamis -->
        <form id="{{ $id }}_form" method="POST" action="">
            @csrf
            @method('DELETE')
            
            <button type="button" onclick="document.getElementById('{{ $id }}').classList.replace('flex', 'hidden'); document.body.style.overflow = '';" class="text-gray-500 bg-white hover:bg-gray-100 focus:ring-4 focus:outline-none focus:ring-gray-200 rounded-lg border border-gray-200 text-sm font-medium px-5 py-2.5 hover:text-gray-900 focus:z-10 transition-colors">
                Batal
            </button>
            <button type="submit" class="text-white bg-red-600 hover:bg-red-800 focus:ring-4 focus:outline-none focus:ring-red-300 font-medium rounded-lg text-sm inline-flex items-center px-5 py-2.5 text-center mr-2 transition-colors">
                Ya, Hapus
            </button>
        </form>
    </div>
</div>

<!-- Menyelipkan Script ke Layout Utama -->
@push('scripts')
<script>
    // Fungsi ini hanya dirender satu kali di halaman
    if (typeof openDeleteModal !== 'function') {
        function openDeleteModal(actionUrl, modalId = 'modalDelete') {
            const modal = document.getElementById(modalId);
            const form = document.getElementById(modalId + '_form');
            
            // Set tujuan action form ke URL rute data yang akan dihapus
            form.action = actionUrl;
            
            // Tampilkan Modal
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    }
</script>
@endpush