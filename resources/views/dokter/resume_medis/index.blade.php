<x-layouts.app title="Kelola Resume Medis">
    
    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg shadow-sm border border-green-200">
            {{ session('success') }}
        </div>
    @endif
    
    <!-- Tambahan untuk menangkap pesan error dari Controller -->
    @if(session('error'))
        <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg shadow-sm border border-red-200">
            {{ session('error') }}
        </div>
    @endif

    <x-ui.card title="Daftar Pasien Aktif (Belum Ada Resume)" description="Buat Resume Medis Akhir untuk memulangkan pasien." noPadding>
        
        <x-slot:headerActions>
            <form method="GET" action="{{ route('dokter.resume-medis.index') }}" class="w-full sm:w-auto m-0 p-0">
                <x-ui.search-bar 
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari No Reg / RM / Nama..." 
                />
            </form>
        </x-slot:headerActions>

        <x-ui.table :headers="['No. Registrasi', 'Pasien', 'Ruangan / Bed', 'Tgl Masuk', ['label' => 'Aksi', 'classes' => 'text-right w-40']]">
            @forelse($pendaftarans as $item)
                <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                    <td class="py-3 px-6 font-medium text-gray-900">{{ $item->no_registrasi }}</td>
                    <td class="py-3 px-6">
                        <p class="font-medium text-gray-800">{{ $item->pasien->nama_lengkap ?? '-' }}</p>
                        <p class="text-xs text-gray-500">RM: {{ $item->pasien->no_rm ?? '-' }}</p>
                    </td>
                    <td class="py-3 px-6">
                        <p class="font-medium text-gray-800">{{ $item->kasur->ruangan->nama_ruangan ?? '-' }}</p>
                        <p class="text-xs text-gray-500">Bed: {{ $item->kasur->nomor_kasur ?? '-' }}</p>
                    </td>
                    <td class="py-3 px-6">{{ $item->tanggal_masuk->format('d M Y, H:i') }}</td>
                    <td class="py-3 px-6 flex justify-end">
                        
                        @php
                            // Menghitung berapa banyak CPPT yang belum diverifikasi
                            $unverifiedCount = $item->cppts->whereNull('verified_by')->count();
                        @endphp

                        @if($unverifiedCount > 0)
                            <!-- Tombol Disabled Jika Ada CPPT Belum Terverifikasi -->
                            <div class="text-right">
                                <span class="text-xs text-red-500 font-medium mb-1 block">{{ $unverifiedCount }} CPPT Belum Verif</span>
                                <x-ui.button type="button" variant="secondary" class="py-1 px-3 text-xs w-full opacity-50 cursor-not-allowed" title="Selesaikan verifikasi CPPT terlebih dahulu">
                                    <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                    Terkunci
                                </x-ui.button>
                            </div>
                        @else
                            <!-- Tombol Normal Jika Semua CPPT Sudah Terverifikasi -->
                            <x-ui.button variant="primary" as="a" href="{{ route('dokter.resume-medis.create', $item->id_pendaftaran) }}" class="py-1 px-3 text-xs w-full">
                                <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                Buat Resume
                            </x-ui.button>
                        @endif

                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-8 px-6 text-center text-gray-500">Semua pasien Anda telah memiliki Resume Medis atau belum ada pasien aktif saat ini.</td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-slot name="footer">
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100">
                {{ $pendaftarans->links('components.ui.pagination') }}
            </div>
        </x-slot>

    </x-ui.card>
</x-layouts.app>