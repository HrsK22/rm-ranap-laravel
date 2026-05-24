<x-layouts.app title="Direktori Arsip Rekam Medis">

    <x-ui.card title="Direktori Pasien" description="Daftar seluruh pasien yang memiliki arsip rekam medis berstatus Finalized di Blockchain." noPadding>
        
        <x-slot:headerActions>
            <form method="GET" action="{{ route('otoritas.arsip.index') }}" class="w-full sm:w-auto m-0 p-0">
                <x-ui.search-bar 
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari No RM / NIK / Nama..." 
                />
            </form>
        </x-slot:headerActions>

        <div class="overflow-x-auto">
            <table class="w-full text-left whitespace-nowrap">
                <thead>
                    <tr class="bg-gray-50 text-gray-600 text-sm border-b border-gray-200">
                        <th class="py-3 px-6 font-semibold">No. Rekam Medis</th>
                        <th class="py-3 px-6 font-semibold">Nama Pasien</th>
                        <th class="py-3 px-6 font-semibold">NIK</th>
                        <th class="py-3 px-6 font-semibold">Jenis Kelamin</th>
                        <th class="py-3 px-6 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-gray-600 divide-y divide-gray-100">
                    @forelse($pasiens as $pasien)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="py-3 px-6 font-medium text-gray-900">{{ $pasien->no_rm }}</td>
                            <td class="py-3 px-6 font-bold text-gray-800">{{ $pasien->nama_lengkap }}</td>
                            <td class="py-3 px-6">{{ $pasien->nik }}</td>
                            <td class="py-3 px-6">{{ $pasien->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                            <td class="py-3 px-6 flex justify-end">
                                <x-ui.button variant="primary" as="a" href="{{ route('otoritas.arsip.riwayat', $pasien->id_pasien) }}" class="py-1.5 px-3 text-xs">
                                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                                    Lihat Riwayat
                                </x-ui.button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 px-6 text-center text-gray-500">Belum ada arsip rekam medis pasien yang tersimpan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-slot name="footer">
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100">
                {{ $pasiens->links('components.ui.pagination') }}
            </div>
        </x-slot>

    </x-ui.card>

</x-layouts.app>