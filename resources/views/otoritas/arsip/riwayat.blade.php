<x-layouts.app title="Riwayat Rawat Inap">

    <x-ui.card>
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-800">{{ $pasien->nama_lengkap }} <span class="text-gray-500 font-normal text-base">(RM: {{ $pasien->no_rm }})</span></h2>
                <p class="text-sm text-gray-600 mt-1">
                    NIK: <span class="font-medium">{{ $pasien->nik }}</span> | 
                    Tgl Lahir: <span class="font-medium">{{ \Carbon\Carbon::parse($pasien->tanggal_lahir)->format('d M Y') }}</span>
                </p>
            </div>
            <x-ui.button variant="secondary" as="a" href="{{ route('otoritas.arsip.index') }}">
                Kembali
            </x-ui.button>
        </div>
    </x-ui.card>

    <x-ui.card title="Daftar Dokumen Rawat Inap" description="Pilih salah satu riwayat pendaftaran di bawah ini untuk melihat detail dan bukti keamanan Blockchain." noPadding>
        <div class="overflow-x-auto">
            <table class="w-full text-left whitespace-nowrap">
                <thead>
                    <tr class="bg-gray-50 text-gray-600 text-sm border-b border-gray-200">
                        <th class="py-3 px-6 font-semibold">No. Registrasi</th>
                        <th class="py-3 px-6 font-semibold">Tanggal Masuk</th>
                        <th class="py-3 px-6 font-semibold">Tanggal Keluar</th>
                        <th class="py-3 px-6 font-semibold">Ruangan Rawat</th>
                        <th class="py-3 px-6 font-semibold">DPJP</th>
                        <th class="py-3 px-6 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-gray-600 divide-y divide-gray-100">
                    @forelse($riwayats as $item)
                        <tr class="hover:bg-gray-50 transition-colors align-top">
                            <td class="py-4 px-6 font-medium text-gray-900">{{ $item->no_registrasi }}</td>
                            <td class="py-4 px-6">{{ $item->tanggal_masuk->format('d/m/Y H:i') }}</td>
                            <td class="py-4 px-6">{{ $item->tanggal_keluar ? $item->tanggal_keluar->format('d/m/Y H:i') : '-' }}</td>
                            <td class="py-4 px-6">
                                {{ $item->kasur->ruangan->nama_ruangan ?? '-' }} (Bed {{ $item->kasur->nomor_kasur ?? '-' }})
                            </td>
                            <td class="py-4 px-6">{{ $item->dpjp->nama_lengkap ?? '-' }}</td>
                            <td class="py-4 px-6 flex justify-end">
                                <x-ui.button variant="primary" as="a" href="{{ route('otoritas.arsip.show', $item->id_pendaftaran) }}" class="py-1.5 px-3 text-xs bg-indigo-600 hover:bg-indigo-700">
                                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"></path></svg>
                                    Buka Dokumen & Audit
                                </x-ui.button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 px-6 text-center text-gray-500">Tidak ada riwayat rawat inap dengan status Finalized.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

</x-layouts.app>