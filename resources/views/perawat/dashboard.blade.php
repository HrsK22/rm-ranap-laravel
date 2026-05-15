<x-layouts.app title="Dashboard Perawat">

    <!-- 1. Ucapan Selamat Datang -->
    <x-ui.card>
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Selamat Datang, {{ Auth::user()->nama_lengkap }}!</h2>
            </div>
            <!-- Ilustrasi/Icon Tambahan (Sembunyi di Mobile) -->
            <div class="hidden md:block p-4 bg-teal-50 rounded-full">
                <!-- Icon Document Add untuk Perawat (CPPT) -->
                <svg class="w-12 h-12 text-teal-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </div>
        </div>
    </x-ui.card>

    <!-- 2. Grid Statistik Utama -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        
        <!-- Pasien Aktif Rawat Inap -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-4 rounded-full bg-blue-100 text-blue-600">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                </div>
                <div class="ml-5">
                    <p class="mb-1 text-sm font-medium text-gray-600">Total Pasien Rawat Inap</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $pasienDirawat }} <span class="text-sm font-normal text-gray-500">pasien aktif</span></p>
                </div>
            </div>
            <a href="{{ route('perawat.cppt.index') }}" class="px-6 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-blue-600 transition-colors border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Lihat daftar pasien & CPPT
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

        <!-- Produktivitas CPPT Hari Ini -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-4 rounded-full bg-green-100 text-green-600">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </div>
                <div class="ml-5">
                    <p class="mb-1 text-sm font-medium text-gray-600">CPPT Saya Hari Ini</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $cpptHariIni }} <span class="text-sm font-normal text-gray-500">catatan dibuat</span></p>
                </div>
            </div>
            <div class="px-6 py-3 bg-gray-50 text-sm font-medium text-gray-500 border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Statistik produktivitas harian
                <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>

    </div>

    <!-- 3. Tabel Ringkasan Pasien Masuk Terbaru -->
    <x-ui.card title="5 Pasien Masuk Terbaru" description="Daftar pasien rawat inap yang paling baru diregistrasikan. Segera lakukan asesmen awal." noPadding>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left whitespace-nowrap">
                <thead>
                    <tr class="bg-gray-50 text-gray-600 text-sm border-b border-gray-200">
                        <th class="py-3 px-6 font-semibold">No. Registrasi</th>
                        <th class="py-3 px-6 font-semibold">Pasien (No. RM)</th>
                        <th class="py-3 px-6 font-semibold">Ruangan / Kasur</th>
                        <th class="py-3 px-6 font-semibold">Waktu Masuk</th>
                        <th class="py-3 px-6 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-gray-600 divide-y divide-gray-100">
                    @forelse($pasienTerbaru as $item)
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
                            <td class="py-3 px-6 flex justify-end">
                                <!-- Tombol langsung menuju form isi CPPT -->
                                <x-ui.action-button href="{{ route('perawat.cppt.show', $item->id_pendaftaran) }}" color="blue" title="Isi CPPT Pasien">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </x-ui.action-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 px-6 text-center text-gray-500">Belum ada pasien yang sedang dirawat saat ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="px-6 py-3 bg-gray-50 border-t border-gray-100 text-center">
            <a href="{{ route('perawat.cppt.index') }}" class="text-sm text-blue-600 hover:text-blue-800 font-medium hover:underline">
                Lihat Seluruh Pasien &rarr;
            </a>
        </div>
    </x-ui.card>

</x-layouts.app>