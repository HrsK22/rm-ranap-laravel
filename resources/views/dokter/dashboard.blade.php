<x-layouts.app title="Dashboard Dokter DPJP">

    <!-- 1. Ucapan Selamat Datang -->
    <x-ui.card>
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Selamat Datang, dr. {{ Auth::user()->nama_lengkap }}!</h2>
            </div>
            <!-- Ilustrasi/Icon Tambahan (Sembunyi di Mobile) -->
            <div class="hidden md:block p-4 bg-blue-50 rounded-full">
                <!-- Icon Dokter/Stetoskop -->
                    <svg class="w-12 h-12 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V10a2 2 0 012-2z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 8V6a2 2 0 012-2h4a2 2 0 012 2v2"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 12v6m-3-3h6"></path>
                </svg>
            </div>
        </div>
    </x-ui.card>

    <!-- 2. Grid Statistik Utama (To-Do List Dokter) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        
        <!-- Total Pasien Saya (Aktif) -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-4 rounded-full bg-blue-100 text-blue-600">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                </div>
                <div class="ml-5">
                    <p class="mb-1 text-sm font-medium text-gray-600">Pasien Rawat Inap Aktif</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $totalPasien }} <span class="text-sm font-normal text-gray-500">pasien</span></p>
                </div>
            </div>
            <a href="{{ route('dokter.cppt.index') }}" class="px-6 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-blue-600 transition-colors border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Lihat daftar pasien saya
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

        <!-- CPPT Menunggu Verifikasi -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-4 rounded-full bg-yellow-100 text-yellow-600">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" class="text-yellow-500" transform="translate(8, -8) scale(0.5)"></path></svg>
                </div>
                <div class="ml-5">
                    <p class="mb-1 text-sm font-medium text-gray-600">CPPT Menunggu Verifikasi</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $cpptMenunggu }} <span class="text-sm font-normal text-gray-500">catatan</span></p>
                </div>
            </div>
            <a href="{{ route('dokter.cppt.index') }}" class="px-6 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-yellow-600 transition-colors border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Segera lakukan verifikasi
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

        <!-- Resume Perlu Dibuat -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-4 rounded-full bg-red-100 text-red-600">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                </div>
                <div class="ml-5">
                    <p class="mb-1 text-sm font-medium text-gray-600">Resume Perlu Dibuat</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $resumePerluDibuat }} <span class="text-sm font-normal text-gray-500">pasien</span></p>
                </div>
            </div>
            <a href="{{ route('dokter.resume-medis.index') }}" class="px-6 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-red-600 transition-colors border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Buat resume medis akhir
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

    </div>

    <!-- 3. Tabel Ringkasan CPPT Prioritas -->
    <x-ui.card title="Daftar CPPT Perlu Diverifikasi" description="Ini adalah 5 catatan perkembangan terbaru dari perawat yang membutuhkan verifikasi Anda segera." noPadding>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left whitespace-nowrap">
                <thead>
                    <tr class="bg-gray-50 text-gray-600 text-sm border-b border-gray-200">
                        <th class="py-3 px-6 font-semibold">Waktu Pencatatan</th>
                        <th class="py-3 px-6 font-semibold">Pasien & Ruangan</th>
                        <th class="py-3 px-6 font-semibold">Perawat</th>
                        <th class="py-3 px-6 font-semibold">Preview CPPT</th>
                        <th class="py-3 px-6 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-gray-600 divide-y divide-gray-100">
                    @forelse($cpptTerbaru as $cppt)
                        <tr class="hover:bg-gray-50 transition-colors align-top">
                            <td class="py-3 px-6">
                                <span class="block font-medium text-gray-900">{{ $cppt->waktu_catatan->format('d M Y') }}</span>
                                <span class="block text-xs text-blue-600 font-semibold">{{ $cppt->waktu_catatan->format('H:i') }} WIB</span>
                            </td>
                            <td class="py-3 px-6 whitespace-normal">
                                <span class="block font-medium text-gray-900">{{ $cppt->pendaftaran->pasien->nama_lengkap }}</span>
                                <span class="block text-xs text-gray-500">RM: {{ $cppt->pendaftaran->pasien->no_rm }} | Bed {{ $cppt->pendaftaran->kasur->nomor_kasur }}</span>
                            </td>
                            <td class="py-3 px-6">
                                {{ $cppt->pembuat->nama_lengkap }}
                            </td>
                            <td class="py-3 px-6 max-w-xs truncate" title="{{ $cppt->subjektif }}">
                                <span class="bg-gray-100 text-gray-600 px-2 py-0.5 rounded text-xs font-bold mr-1">S</span> 
                                {{ $cppt->subjektif ?: '(Kosong)' }}
                            </td>
                            <td class="py-3 px-6 flex justify-end">
                                <!-- Tombol langsung menuju detail CPPT untuk diverifikasi -->
                                <x-ui.action-button href="{{ route('dokter.cppt.show', $cppt->pendaftaran->id_pendaftaran) }}" color="yellow" title="Verifikasi CPPT">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                </x-ui.action-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 px-6 text-center text-gray-500 flex flex-col items-center justify-center">
                                <svg class="w-12 h-12 text-green-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <p class="text-gray-500 font-medium">Bagus sekali! Semua CPPT sudah Anda verifikasi.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="px-6 py-3 bg-gray-50 border-t border-gray-100 text-center">
            <a href="{{ route('dokter.cppt.index') }}" class="text-sm text-blue-600 hover:text-blue-800 font-medium hover:underline">
                Buka Direktori Pasien Saya &rarr;
            </a>
        </div>
    </x-ui.card>

</x-layouts.app>