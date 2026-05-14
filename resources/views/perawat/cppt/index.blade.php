<x-layouts.app title="Kelola CPPT">
    
    <x-ui.card title="Pilih Pasien Rawat Inap" description="Daftar pasien yang sedang dirawat untuk pengisian CPPT." noPadding>
        
        <x-slot:headerActions>
            <form method="GET" action="{{ route('perawat.cppt.index') }}" class="w-full sm:w-auto m-0 p-0">
                <x-ui.search-bar 
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari No Reg / RM / Nama..." 
                />
            </form>
        </x-slot:headerActions>

        <x-ui.table :headers="['No. Registrasi', 'Pasien', 'Ruangan / Bed', 'DPJP', 'Tgl Masuk', ['label' => 'Aksi', 'classes' => 'text-right w-32']]">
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
                    <td class="py-3 px-6">{{ $item->dpjp->nama_lengkap ?? '-' }}</td>
                    <td class="py-3 px-6">{{ $item->tanggal_masuk->format('d M Y, H:i') }}</td>
                    <td class="py-3 px-6 flex justify-end">
                        <!-- Tombol untuk melihat riwayat CPPT -->
                        <x-ui.action-button href="{{ route('perawat.cppt.show', $item->id_pendaftaran) }}" color="blue" title="Buka CPPT">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                        </x-ui.action-button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="py-8 px-6 text-center text-gray-500">Tidak ada data pasien yang sedang dirawat.</td>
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