<x-layouts.app title="Riwayat CPPT">

    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg shadow-sm border border-green-200">
            {{ session('success') }}
        </div>
    @endif

    <x-ui.card>
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-800">{{ $pendaftaran->pasien->nama_lengkap }} <span class="text-gray-500 font-normal text-base">(RM: {{ $pendaftaran->pasien->no_rm }})</span></h2>
                <p class="text-sm text-gray-600 mt-1">
                    No. Reg: <span class="font-medium">{{ $pendaftaran->no_registrasi }}</span> | 
                    Ruangan: <span class="font-medium">{{ $pendaftaran->kasur->ruangan->nama_ruangan }} (Bed {{ $pendaftaran->kasur->nomor_kasur }})</span> |
                    DPJP: <span class="font-medium">{{ $pendaftaran->dpjp->nama_lengkap }}</span>
                </p>
            </div>
            <x-ui.button variant="secondary" as="a" href="{{ route('perawat.cppt.index') }}">
                Kembali
            </x-ui.button>
        </div>
    </x-ui.card>

    <x-ui.card title="Catatan Perkembangan Pasien Terintegrasi (CPPT)" noPadding>
        <x-slot:headerActions>
            <x-ui.button variant="primary" as="a" href="{{ route('perawat.cppt.create', $pendaftaran->id_pendaftaran) }}">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah CPPT
            </x-ui.button>
        </x-slot:headerActions>

        <div class="overflow-x-auto">
            <table class="w-full text-left whitespace-nowrap">
                <thead>
                    <tr class="bg-gray-50 text-gray-600 text-sm leading-normal border-b border-gray-200">
                        <th class="py-3 px-6 font-semibold w-48">Tgl/Jam & Profesi</th>
                        <th class="py-3 px-6 font-semibold">SOAP & Instruksi</th>
                        <th class="py-3 px-6 font-semibold w-32">Verifikasi</th>
                        <th class="py-3 px-6 font-semibold text-right w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-gray-600 divide-y divide-gray-100">
                    @forelse($cppts as $cppt)
                        <tr class="hover:bg-gray-50 transition-colors align-top">
                            <td class="py-4 px-6">
                                <p class="font-bold text-gray-800">{{ $cppt->waktu_catatan->format('d M Y') }}</p>
                                <p class="text-blue-600 font-medium mb-2">{{ $cppt->waktu_catatan->format('H:i') }} WIB</p>
                                <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">{{ $cppt->pembuat->role }}</p>
                                <p class="text-sm font-medium text-gray-700">{{ $cppt->pembuat->nama_lengkap }}</p>
                            </td>
                            <td class="py-4 px-6 whitespace-normal">
                                <div class="space-y-2">
                                    <p><strong>S:</strong> {{ $cppt->subjektif ?: '-' }}</p>
                                    <p><strong>O:</strong> {{ $cppt->objektif ?: '-' }}</p>
                                    <p><strong>A:</strong> {{ $cppt->asesmen ?: '-' }}</p>
                                    <p><strong>P:</strong> {{ $cppt->plan ?: '-' }}</p>
                                    @if($cppt->instruksi)
                                        <div class="mt-2 p-3 bg-yellow-50 rounded border border-yellow-100 text-yellow-800">
                                            <span class="font-bold block mb-1">Instruksi Medis:</span>
                                            {{ $cppt->instruksi }}
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                @if($cppt->verified_by)
                                    <x-ui.badge color="green">Terverifikasi</x-ui.badge>
                                    <p class="text-xs text-gray-500 mt-1">{{ $cppt->verifikator->nama_lengkap ?? '' }}</p>
                                    <p class="text-xs text-gray-400">{{ $cppt->verified_at->format('d/m/Y H:i') }}</p>
                                @else
                                    <x-ui.badge color="yellow">Belum Verif</x-ui.badge>
                                @endif
                            </td>
                            <td class="py-4 px-6 flex justify-end space-x-2">
                                <!-- Hanya bisa edit jika belum diverifikasi DPJP -->
                                @if(!$cppt->verified_by)
                                    <x-ui.action-button href="{{ route('perawat.cppt.edit', ['pendaftaran' => $pendaftaran->id_pendaftaran, 'cppt' => $cppt->id_cppt]) }}" color="yellow" title="Edit CPPT">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                    </x-ui.action-button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 px-6 text-center text-gray-500">Belum ada catatan perkembangan (CPPT) untuk pasien ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</x-layouts.app>