<x-layouts.app title="Dashboard Admisi">

    <!-- 1. Ucapan Selamat Datang -->
    <x-ui.card>
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Selamat Datang, {{ Auth::user()->nama_lengkap }}!</h2>
            </div>
            <!-- Ilustrasi/Icon Tambahan (Sembunyi di Mobile) -->
            <div class="hidden md:block p-4 bg-green-50 rounded-full">
                <svg class="w-12 h-12 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
            </div>
        </div>
    </x-ui.card>

    <!-- 2. Grid Statistik Utama -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        
        <!-- Total Pasien Terdaftar -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-4 rounded-full bg-blue-100 text-blue-600">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                </div>
                <div class="ml-5">
                    <p class="mb-1 text-sm font-medium text-gray-600">Total Pasien Terdaftar</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $totalPasien }} <span class="text-sm font-normal text-gray-500">orang</span></p>
                </div>
            </div>
            <a href="{{ route('admisi.pasien.index') }}" class="px-6 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-blue-600 transition-colors border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Lihat direktori pasien
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

        <!-- Pasien Aktif Rawat Inap -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-4 rounded-full bg-green-100 text-green-600">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8v10M21 8v10M3 14h18M5 10h4v4H5zM11 10h8v4h-8z"></path></svg>
                </div>
                <div class="ml-5">
                    <p class="mb-1 text-sm font-medium text-gray-600">Pasien Aktif Rawat Inap</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $pasienDirawat }} <span class="text-sm font-normal text-gray-500">pasien</span></p>
                </div>
            </div>
            <a href="{{ route('admisi.pendaftaran.index') }}" class="px-6 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-green-600 transition-colors border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Kelola pendaftaran & ruangan
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

    </div>

    <!-- 3. Tabel Ringkasan Pendaftaran Terakhir -->
    <x-ui.card title="5 Pendaftaran Rawat Inap Terakhir" description="Daftar pasien yang paling baru diregistrasikan ke fasilitas rawat inap." noPadding>

        <div class="overflow-x-auto">
            <table class="w-full text-left whitespace-nowrap">
                <thead>
                    <tr class="bg-gray-50 text-gray-600 text-sm border-b border-gray-200">
                        <th class="py-3 px-6 font-semibold">No. Registrasi</th>
                        <th class="py-3 px-6 font-semibold">Pasien (No. RM)</th>
                        <th class="py-3 px-6 font-semibold">Ruangan / Kasur</th>
                        <th class="py-3 px-6 font-semibold">Waktu Masuk</th>
                        <th class="py-3 px-6 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-gray-600 divide-y divide-gray-100">
                    @forelse($pendaftaranTerbaru as $item)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="py-3 px-6 font-medium text-gray-900">{{ $item->no_registrasi }}</td>
                            <td class="py-3 px-6">
                                {{ $item->pasien->nama_lengkap ?? '-' }} 
                                <span class="text-xs text-gray-500 block">RM: {{ $item->pasien->no_rm ?? '-' }}</span>
                            </td>
                            <td class="py-3 px-6">
                                {{ $item->kasur->ruangan->nama_ruangan ?? '-' }}
                                <span class="text-xs text-gray-500 block">Bed: {{ $item->kasur->nomor_kasur ?? '-' }}</span>
                            </td>
                            <td class="py-3 px-6">{{ $item->tanggal_masuk->format('d M Y, H:i') }}</td>
                            <td class="py-3 px-6">
                                @if($item->status_perawatan === 'Dirawat')
                                    <x-ui.badge color="blue">Dirawat</x-ui.badge>
                                @elseif($item->status_perawatan === 'Pulang')
                                    <x-ui.badge color="green">Pulang</x-ui.badge>
                                @else
                                    <x-ui.badge color="red">Dibatalkan</x-ui.badge>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 px-6 text-center text-gray-500">Belum ada data pendaftaran terbaru.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Link lihat semua jika data lebih dari 5 -->
        <div class="px-6 py-3 bg-gray-50 border-t border-gray-100 text-center">
            <a href="{{ route('admisi.pendaftaran.index') }}" class="text-sm text-blue-600 hover:text-blue-800 font-medium hover:underline">
                Lihat Seluruh Data Pendaftaran &rarr;
            </a>
        </div>
    </x-ui.card>

</x-layouts.app>