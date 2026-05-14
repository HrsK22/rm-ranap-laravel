<x-layouts.app title="Verifikasi Data CPPT">

    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg shadow-sm border border-green-200">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg shadow-sm border border-red-200">
            {{ session('error') }}
        </div>
    @endif

    <x-ui.card>
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-800">{{ $pendaftaran->pasien->nama_lengkap }} <span class="text-gray-500 font-normal text-base">(RM: {{ $pendaftaran->pasien->no_rm }})</span></h2>
                <p class="text-sm text-gray-600 mt-1">
                    No. Reg: <span class="font-medium">{{ $pendaftaran->no_registrasi }}</span> | 
                    Ruangan: <span class="font-medium">{{ $pendaftaran->kasur->ruangan->nama_ruangan }} (Bed {{ $pendaftaran->kasur->nomor_kasur }})</span>
                </p>
            </div>
            <x-ui.button variant="secondary" as="a" href="{{ route('dokter.cppt.index') }}">
                Kembali
            </x-ui.button>
        </div>
    </x-ui.card>

    <x-ui.card title="Riwayat Catatan Perkembangan Pasien Terintegrasi" noPadding>
        <div class="overflow-x-auto">
            <table class="w-full text-left whitespace-nowrap">
                <thead>
                    <tr class="bg-gray-50 text-gray-600 text-sm leading-normal border-b border-gray-200">
                        <th class="py-3 px-6 font-semibold w-48">Tgl/Jam & Profesi</th>
                        <th class="py-3 px-6 font-semibold">SOAP & Instruksi</th>
                        <th class="py-3 px-6 font-semibold text-right w-40">Status Verifikasi</th>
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
                            <td class="py-4 px-6 text-right">
                                @if($cppt->verified_by)
                                    <x-ui.badge color="green">Terverifikasi</x-ui.badge>
                                    <p class="text-xs text-gray-500 mt-2">{{ $cppt->verifikator->nama_lengkap ?? '' }}</p>
                                    <p class="text-xs text-gray-400">{{ $cppt->verified_at->format('d/m/Y H:i') }}</p>
                                @else
                                    <x-ui.button type="button" variant="primary" onclick="openVerifyModal('{{ route('dokter.cppt.verify', ['pendaftaran' => $pendaftaran->id_pendaftaran, 'cppt' => $cppt->id_cppt]) }}')" class="py-1 px-3 text-xs w-full">
                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        Verifikasi
                                    </x-ui.button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-12 px-6 text-center text-gray-500">Belum ada catatan perkembangan (CPPT) dari Perawat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    <!-- Modal Konfirmasi Verifikasi -->
    <x-ui.modal id="modalVerify" title="Konfirmasi Verifikasi CPPT">
        <div class="text-center sm:text-left">
            <p class="text-gray-600 mb-2">Apakah Anda yakin catatan CPPT ini sudah benar dan valid?</p>
            <p class="text-sm text-blue-600 font-medium bg-blue-50 p-3 rounded-lg border border-blue-100">
                Dengan menekan Verifikasi, Anda (DPJP) menyetujui catatan SOAP dan instruksi dari Perawat. Catatan ini tidak akan bisa diedit kembali.
            </p>
        </div>

        <form id="formVerify" method="POST" action="">
            @csrf
            @method('PATCH')
        </form>

        <x-slot name="footer">
            <x-ui.button type="button" variant="secondary" onclick="document.getElementById('modalVerify').classList.replace('flex', 'hidden'); document.body.style.overflow = '';">
                Batal
            </x-ui.button>
            <x-ui.button type="submit" variant="primary" form="formVerify">
                Ya, Verifikasi
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

    @push('scripts')
    <script>
        function openVerifyModal(url) {
            document.getElementById('formVerify').action = url;
            const modal = document.getElementById('modalVerify');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    </script>
    @endpush

</x-layouts.app>