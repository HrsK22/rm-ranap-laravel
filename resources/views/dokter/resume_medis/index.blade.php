<x-layouts.app title="Kelola Resume Medis">
    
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

    <x-ui.card
        title="Kelola Resume Medis Pasien"
        description="Buat Resume Medis akhir atau lakukan koreksi Resume Medis sebelum dokumen dikunci final."
        noPadding
    >
        <x-slot:headerActions>
            <form method="GET" action="{{ route('dokter.resume-medis.index') }}" class="w-full sm:w-auto m-0 p-0">
                <x-ui.search-bar 
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari No Reg / RM / Nama..." 
                />
            </form>
        </x-slot:headerActions>

        <x-ui.table :headers="['No. Registrasi', 'Pasien', 'Ruangan / Bed', 'Tgl Masuk', ['label' => 'Aksi', 'classes' => 'text-right w-48']]">
            @forelse($pendaftarans as $item)
                @php
                    $statusBlockchain = $item->rekamMedisBlockchain?->status_blockchain;

                    $resumeAktif = $item->resumeMedis;
                    $sudahAdaResume = $resumeAktif !== null;

                    /*
                    |--------------------------------------------------------------------------
                    | CPPT aktif
                    |--------------------------------------------------------------------------
                    | CPPT lama yang sudah dikoreksi tidak dihitung sebagai CPPT aktif.
                    */
                    $cpptsAktif = $item->cppts->filter(function ($cppt) {
                        return $cppt->relationLoaded('koreksi')
                            ? $cppt->koreksi === null
                            : $cppt->isAktif();
                    });

                    $jumlahCpptAktif = $cpptsAktif->count();

                    $cpptBelumSiapBlockchain = $cpptsAktif->filter(function ($cppt) {
                        return empty($cppt->cid_ipfs)
                            || empty($cppt->tx_hash)
                            || $cppt->blockchain_cppt_index === null;
                    })->count();

                    $cpptBelumDiverifikasi = $cpptsAktif->filter(function ($cppt) {
                        return !$cppt->is_verified_dpjp
                            || empty($cppt->verified_by)
                            || empty($cppt->verified_at)
                            || empty($cppt->wallet_address_dpjp)
                            || empty($cppt->tx_hash_verif_dpjp);
                    })->count();

                    /*
                    |--------------------------------------------------------------------------
                    | Aturan buat Resume
                    |--------------------------------------------------------------------------
                    | Resume awal hanya boleh dibuat jika:
                    | - belum ada Resume
                    | - status blockchain belum pending/final/destroyed
                    | - ada CPPT aktif
                    | - semua CPPT aktif sudah sinkron blockchain
                    | - semua CPPT aktif sudah diverifikasi DPJP
                    */
                    $dokumenTerkunciUntukBuatResume = in_array($statusBlockchain, [
                        'pending_krm',
                        'finalized',
                        'destroyed',
                    ], true);

                    $bolehBuatResume =
                        !$sudahAdaResume
                        && !$dokumenTerkunciUntukBuatResume
                        && $jumlahCpptAktif > 0
                        && $cpptBelumSiapBlockchain === 0
                        && $cpptBelumDiverifikasi === 0;

                    $alasanTidakBisaBuat = 'Resume Medis belum dapat dibuat karena syarat pembuatan Resume belum terpenuhi.';

                    if ($sudahAdaResume) {
                        $alasanTidakBisaBuat = 'Resume Medis untuk pasien ini sudah dibuat. Gunakan menu Koreksi Resume apabila masih diperlukan perbaikan.';
                    } elseif ($dokumenTerkunciUntukBuatResume) {
                        $alasanTidakBisaBuat = 'Resume Medis tidak dapat dibuat karena dokumen rekam medis sudah berada pada status ' . strtoupper($statusBlockchain) . '.';
                    } elseif ($jumlahCpptAktif === 0) {
                        $alasanTidakBisaBuat = 'Resume Medis belum dapat dibuat karena belum ada CPPT aktif pada pasien ini.';
                    } elseif ($cpptBelumSiapBlockchain > 0) {
                        $alasanTidakBisaBuat = 'Resume Medis belum dapat dibuat karena masih terdapat ' . $cpptBelumSiapBlockchain . ' CPPT aktif yang belum tercatat lengkap pada IPFS/blockchain.';
                    } elseif ($cpptBelumDiverifikasi > 0) {
                        $alasanTidakBisaBuat = 'Resume Medis belum dapat dibuat karena masih terdapat ' . $cpptBelumDiverifikasi . ' CPPT aktif yang belum diverifikasi oleh DPJP.';
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Aturan koreksi Resume
                    |--------------------------------------------------------------------------
                    | Koreksi boleh dilakukan selama belum finalized/destroyed.
                    | Jika status pending_krm, backend akan mereset validasi Karu menjadi active
                    | setelah koreksi disimpan.
                    */
                    $resumeTerkunciUntukKoreksi = in_array($statusBlockchain, [
                        'finalized',
                        'destroyed',
                    ], true);

                    $bolehKoreksiResume =
                        $sudahAdaResume
                        && !$resumeTerkunciUntukKoreksi
                        && !empty($resumeAktif->cid_ipfs)
                        && !empty($resumeAktif->tx_hash);

                    $alasanTidakBisaKoreksi = 'Resume Medis belum dapat dikoreksi karena syarat koreksi belum terpenuhi.';

                    if (!$sudahAdaResume) {
                        $alasanTidakBisaKoreksi = 'Resume Medis belum tersedia. Buat Resume Medis terlebih dahulu sebelum melakukan koreksi.';
                    } elseif ($resumeTerkunciUntukKoreksi) {
                        $alasanTidakBisaKoreksi = 'Resume Medis tidak dapat dikoreksi karena dokumen sudah berada pada status ' . strtoupper($statusBlockchain) . '.';
                    } elseif (empty($resumeAktif->cid_ipfs) || empty($resumeAktif->tx_hash)) {
                        $alasanTidakBisaKoreksi = 'Resume Medis belum dapat dikoreksi karena data CID IPFS atau transaction hash belum lengkap.';
                    }

                    $jumlahRiwayatResume = $item->relationLoaded('resumeMedisRiwayat')
                        ? $item->resumeMedisRiwayat->count()
                        : 0;
                @endphp

                <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                    <td class="py-3 px-6 font-medium text-gray-900">
                        {{ $item->no_registrasi }}

                        <div class="mt-2 space-y-1">
                            <p class="text-xs text-gray-500">
                                Perawatan:
                                <span class="font-semibold">
                                    {{ $item->status_perawatan }}
                                </span>
                            </p>

                            @if($statusBlockchain)
                                <p class="text-xs text-gray-500">
                                    Blockchain:
                                    <span class="font-semibold uppercase">
                                        {{ $statusBlockchain }}
                                    </span>
                                </p>
                            @else
                                <p class="text-xs text-gray-400">
                                    Blockchain: belum ada status
                                </p>
                            @endif
                        </div>
                    </td>

                    <td class="py-3 px-6">
                        <p class="font-medium text-gray-800">
                            {{ $item->pasien->nama_lengkap ?? '-' }}
                        </p>

                        <p class="text-xs text-gray-500">
                            RM: {{ $item->pasien->no_rm ?? '-' }}
                        </p>

                        <div class="mt-2">
                            @if($sudahAdaResume)
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200">
                                    Resume tersedia
                                </span>

                                @if($resumeAktif->is_koreksi)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200 ml-1">
                                        Resume koreksi
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200 ml-1">
                                        Resume awal
                                    </span>
                                @endif
                            @else
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-50 text-yellow-700 border border-yellow-200">
                                    Belum ada Resume
                                </span>
                            @endif
                        </div>
                    </td>

                    <td class="py-3 px-6">
                        <p class="font-medium text-gray-800">
                            {{ $item->kasur?->ruangan?->nama_ruangan ?? '-' }}
                        </p>
                        <p class="text-xs text-gray-500">
                            Bed: {{ $item->kasur?->nomor_kasur ?? '-' }}
                        </p>
                    </td>

                    <td class="py-3 px-6">
                        <p>
                            {{ $item->tanggal_masuk?->format('d M Y, H:i') ?? '-' }}
                        </p>

                        @if($item->tanggal_keluar)
                            <p class="text-xs text-gray-500 mt-1">
                                Keluar: {{ $item->tanggal_keluar->format('d M Y, H:i') }}
                            </p>
                        @endif

                        @if($sudahAdaResume)
                            <p class="text-xs text-gray-500 mt-1">
                                Riwayat Resume: {{ $jumlahRiwayatResume }}
                            </p>
                        @endif
                    </td>

                    <td class="py-3 px-6">
                        <div class="flex justify-end">
                            @if(!$sudahAdaResume)
                                @if($bolehBuatResume)
                                    <x-ui.button
                                        variant="primary"
                                        as="a"
                                        href="{{ route('dokter.resume-medis.create', $item->id_pendaftaran) }}"
                                        class="py-1 px-3 text-xs w-full"
                                    >
                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                        Buat Resume
                                    </x-ui.button>
                                @else
                                    <x-ui.button
                                        type="button"
                                        variant="primary"
                                        class="btn-open-resume-info py-1 px-3 text-xs w-full"
                                        data-title="Resume Medis Belum Dapat Dibuat"
                                        data-message="{{ $alasanTidakBisaBuat }}"
                                        data-pasien="{{ $item->pasien->nama_lengkap ?? '-' }}"
                                        data-no-registrasi="{{ $item->no_registrasi }}"
                                    >
                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                        Buat Resume
                                    </x-ui.button>
                                @endif
                            @else
                                @if($bolehKoreksiResume)
                                    <x-ui.button
                                        variant="primary"
                                        as="a"
                                        href="{{ route('dokter.resume-medis.koreksi', $resumeAktif->id_resume) }}"
                                        class="py-1 px-3 text-xs w-full"
                                    >
                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                        Koreksi Resume
                                    </x-ui.button>
                                @else
                                    <x-ui.button
                                        type="button"
                                        variant="primary"
                                        class="btn-open-resume-info py-1 px-3 text-xs w-full"
                                        data-title="Resume Medis Tidak Dapat Dikoreksi"
                                        data-message="{{ $alasanTidakBisaKoreksi }}"
                                        data-pasien="{{ $item->pasien->nama_lengkap ?? '-' }}"
                                        data-no-registrasi="{{ $item->no_registrasi }}"
                                    >
                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                        Koreksi Resume
                                    </x-ui.button>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-8 px-6 text-center text-gray-500">
                        Belum ada data pasien yang dapat dikelola Resume Medisnya.
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-slot name="footer">
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100">
                {{ $pendaftarans->links('components.ui.pagination') }}
            </div>
        </x-slot>
    </x-ui.card>

    <x-ui.modal id="modalResumeInfo" title="Informasi Resume Medis">
        <div class="space-y-4">
            <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 text-sm">
                <p class="text-gray-500">Pasien</p>
                <p class="font-semibold text-gray-800" id="resumeInfoPatient">-</p>

                <p class="text-gray-500 mt-2">No. Registrasi</p>
                <p class="font-mono text-gray-800" id="resumeInfoRegistration">-</p>
            </div>

            <div class="flex items-start space-x-3">
                <div class="shrink-0 mt-0.5">
                    <svg class="w-6 h-6 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"></path>
                    </svg>
                </div>

                <div>
                    <h4 class="text-sm font-semibold text-gray-800 mb-1" id="resumeInfoTitle">
                        Informasi Resume Medis
                    </h4>
                    <p class="text-sm text-gray-700 leading-relaxed" id="resumeInfoMessage">
                        Proses Resume Medis belum dapat dilakukan.
                    </p>
                </div>
            </div>

            <div class="bg-blue-50 border border-blue-200 text-blue-700 rounded-lg p-3 text-sm leading-relaxed">
                Sistem tetap membatasi proses berdasarkan status CPPT, status Resume Medis, dan status validasi blockchain.
            </div>
        </div>

        <x-slot name="footer">
            <button
                type="button"
                class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50"
                id="btnCloseResumeInfoModal"
            >
                Mengerti
            </button>
        </x-slot>
    </x-ui.modal>

    @push('scripts')
        <script>
            function openResumeInfoModal(title, message, pasien, noRegistrasi) {
                const modal = document.getElementById('modalResumeInfo');
                const titleElement = document.getElementById('resumeInfoTitle');
                const messageElement = document.getElementById('resumeInfoMessage');
                const patientElement = document.getElementById('resumeInfoPatient');
                const registrationElement = document.getElementById('resumeInfoRegistration');

                if (!modal) {
                    console.error('Modal modalResumeInfo tidak ditemukan.');
                    return;
                }

                if (titleElement) {
                    titleElement.innerText = title || 'Informasi Resume Medis';
                }

                if (messageElement) {
                    messageElement.innerText = message || 'Proses Resume Medis belum dapat dilakukan karena syarat belum terpenuhi.';
                }

                if (patientElement) {
                    patientElement.innerText = pasien || '-';
                }

                if (registrationElement) {
                    registrationElement.innerText = noRegistrasi || '-';
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }

            function closeResumeInfoModal() {
                const modal = document.getElementById('modalResumeInfo');

                if (!modal) {
                    return;
                }

                modal.classList.remove('flex');
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }

            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('.btn-open-resume-info').forEach(function (button) {
                    button.addEventListener('click', function () {
                        openResumeInfoModal(
                            this.dataset.title,
                            this.dataset.message,
                            this.dataset.pasien,
                            this.dataset.noRegistrasi
                        );
                    });
                });

                const btnClose = document.getElementById('btnCloseResumeInfoModal');

                if (btnClose) {
                    btnClose.addEventListener('click', closeResumeInfoModal);
                }
            });
        </script>
    @endpush
</x-layouts.app>