<x-layouts.app title="Dashboard Otoritas Rekam Medis">

    <!-- 1. Ucapan Selamat Datang & Info Role -->
    <x-ui.card>
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Selamat Datang, {{ $user->nama_lengkap }}!</h2>
                <p class="text-gray-600 mt-2">
                    Hak Akses Keamanan Anda: <span class="font-bold text-indigo-600">{{ $role }}</span>
                </p>
            </div>
            <!-- Ilustrasi/Icon Tambahan (Sembunyi di Mobile) -->
            <div class="hidden md:block p-4 bg-indigo-50 rounded-full">
                <!-- Icon Keamanan/Shield -->
                <svg class="w-12 h-12 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
            </div>
        </div>
    </x-ui.card>

    <!-- 2. Status Dompet MetaMask (Sangat Krusial untuk Otoritas) -->
    @if($user->wallet_address)
        <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg flex items-center shadow-sm">
            <svg class="w-8 h-8 text-green-500 mr-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <div>
                <p class="text-sm font-bold text-green-800">Status Identitas Web3: Aktif & Terlindungi</p>
                <p class="text-xs text-green-700 mt-1">Dompet kripto Anda terhubung: <span class="font-mono bg-green-100 px-1 rounded">{{ $user->wallet_address }}</span></p>
            </div>
        </div>
    @else
        <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg flex items-center shadow-sm">
            <svg class="w-8 h-8 text-red-500 mr-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <div>
                <p class="text-sm font-bold text-red-800">Status Identitas Web3: Belum Terdaftar!</p>
                <p class="text-xs text-red-700 mt-1">Anda tidak dapat melakukan tanda tangan digital di Blockchain. Silakan hubungi Admin IT untuk mendaftarkan alamat MetaMask Anda.</p>
            </div>
        </div>
    @endif

    <!-- 3. Grid Statistik Utama -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        
        <!-- Antrean Verifikasi (Menyesuaikan Role) -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-4 rounded-full bg-yellow-100 text-yellow-600">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div class="ml-5">
                    <p class="mb-1 text-sm font-medium text-gray-600">Antrean Verifikasi {{ $role === 'Kepala Ruangan' ? 'Tahap 1' : 'Final' }}</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $antreanVerifikasi }} <span class="text-sm font-normal text-gray-500">dokumen menunggu</span></p>
                </div>
            </div>
            <a href="{{ route('otoritas.verifikasi-resume.index') }}" class="px-6 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-yellow-600 transition-colors border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Proses dokumen sekarang
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

        <!-- Total Dokumen Finalized -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-4 rounded-full bg-green-100 text-green-600">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                </div>
                <div class="ml-5">
                    <p class="mb-1 text-sm font-medium text-gray-600">Dokumen Terkunci (Bulan Ini)</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $dokumenTerkunci }} <span class="text-sm font-normal text-gray-500">berhasil disahkan</span></p>
                </div>
            </div>
            <a href="{{ route('otoritas.verifikasi-resume.index') }}" class="px-6 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-green-600 transition-colors border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Lihat riwayat blockchain
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

    </div>

</x-layouts.app>