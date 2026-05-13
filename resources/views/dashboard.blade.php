<!-- Memanggil layout utama -->
<x-layouts.app title="Dashboard">
    
    <!-- Memanggil komponen Card -->
    <x-ui.card title="Selamat Datang, {{ Auth::user()->nama_lengkap }}!" description="Anda berhasil masuk ke Sistem Manajemen Informasi Terpadu.">
        
        <div class="mb-6">
            <p class="text-gray-600 mb-2">Anda login dengan hak akses sebagai: 
                <x-ui.badge color="blue">{{ Auth::user()->getRawRole() }}</x-ui.badge>
            </p>
            <p class="text-sm text-gray-500">
                Gunakan menu navigasi di sebelah kiri untuk mengelola data sesuai dengan wewenang Anda.
            </p>
        </div>

    </x-ui.card>

</x-layouts.app>