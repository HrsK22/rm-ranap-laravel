<x-layouts.app title="Verifikasi Rekam Medis (Blockchain)">
    <x-ui.card title="Daftar Rekam Medis Akhir" description="Validasi dokumen rekam medis pasien pulang dan kunci ke jaringan Blockchain." noPadding>
        
        <x-slot:headerActions>
            <form method="GET" action="{{ route('otoritas.verifikasi-resume.index') }}" class="w-full sm:w-auto m-0 p-0">
                <x-ui.search-bar name="search" value="{{ request('search') }}" placeholder="Cari No Reg / Nama..." />
            </form>
        </x-slot:headerActions>

        <x-ui.table :headers="['No. Registrasi', 'Pasien', 'Tgl Pulang', 'DPJP', 'Status Blockchain', ['label' => 'Aksi', 'classes' => 'text-right w-32']]">
            @forelse($pendaftarans as $item)
                <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                    <td class="py-3 px-6 font-medium text-gray-900">{{ $item->no_registrasi }}</td>
                    <td class="py-3 px-6">
                        <p class="font-medium text-gray-800">{{ $item->pasien->nama_lengkap ?? '-' }}</p>
                        <p class="text-xs text-gray-500">RM: {{ $item->pasien->no_rm ?? '-' }}</p>
                    </td>
                    <td class="py-3 px-6">{{ $item->tanggal_keluar->format('d M Y, H:i') }}</td>
                    <td class="py-3 px-6">{{ $item->dpjp->nama_lengkap ?? '-' }}</td>
                    <td class="py-3 px-6">
                    @php 
                        $rmb = $item->rekamMedisBlockchain;
                        $status = $rmb?->status_blockchain ?? 'active';
                    @endphp

                    @if($status === 'active')
                        <x-ui.badge color="gray">Menunggu Karu</x-ui.badge>
                    @elseif($status === 'pending_krm')
                        <x-ui.badge color="yellow">Menunggu KRM</x-ui.badge>
                    @elseif($status === 'finalized')
                        <x-ui.badge color="green">Finalized (Secured)</x-ui.badge>
                    @else
                        <x-ui.badge color="gray">Tidak Diketahui</x-ui.badge>
                    @endif
                    </td>
                    <td class="py-3 px-6 flex justify-end">
                        <x-ui.action-button href="{{ route('otoritas.verifikasi-resume.show', $item->id_pendaftaran) }}" color="blue" title="Audit & Verifikasi Dokumen">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                        </x-ui.action-button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 px-6 text-center text-gray-500">Belum ada dokumen rekam medis pasien yang perlu diverifikasi.</td></tr>
            @endforelse
        </x-ui.table>
        
        <x-slot name="footer">
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100">
                {{ $pendaftarans->links('components.ui.pagination') }}
            </div>
        </x-slot>
    </x-ui.card>
</x-layouts.app>