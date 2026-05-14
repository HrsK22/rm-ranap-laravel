<x-layouts.app title="Verifikasi CPPT">
    
    <x-ui.card title="Daftar Pasien Saya" description="Pilih pasien untuk melihat dan memverifikasi catatan CPPT dari Perawat." noPadding>
        
        <x-slot:headerActions>
            <form method="GET" action="{{ route('dokter.cppt.index') }}" class="w-full sm:w-auto m-0 p-0">
                <x-ui.search-bar 
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari No Reg / RM / Nama..." 
                />
            </form>
        </x-slot:headerActions>

        <x-ui.table :headers="['No. Registrasi', 'Pasien', 'Ruangan / Bed', 'Tgl Masuk', ['label' => 'Aksi', 'classes' => 'text-right w-32']]">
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
                        <x-ui.action-button href="{{ route('dokter.cppt.show', $item->id_pendaftaran) }}" color="blue" title="Buka Detail CPPT">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        </x-ui.action-button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-8 px-6 text-center text-gray-500">Belum ada pasien rawat inap yang ditugaskan kepada Anda saat ini.</td>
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