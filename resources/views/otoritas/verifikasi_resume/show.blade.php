<x-layouts.app title="Audit Rekam Medis & Blockchain">

    @if(session('success'))
        <div class="mb-4 bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            {{ $errors->first() }}
        </div>
    @endif

    @php
        $rmb = $pendaftaran->rekamMedisBlockchain;
        $resumeAktif = $pendaftaran->resumeMedis;
        $resumeRiwayat = $pendaftaran->resumeMedisRiwayat ?? collect();

        /*
        |--------------------------------------------------------------------------
        | Status blockchain lokal
        |--------------------------------------------------------------------------
        | Utamakan kolom status_blockchain karena setelah koreksi Resume/CPPT,
        | backend dapat mereset status dari pending_krm kembali menjadi active.
        */
        $statusBlockchain = $rmb?->status_blockchain;

        if ($statusBlockchain) {
            $statusChain = match ($statusBlockchain) {
                'pending_krm' => 'PENDING_KRM',
                'finalized' => 'FINALIZED',
                'destroyed' => 'DESTROYED',
                default => 'NONE',
            };
        } else {
            /*
            |--------------------------------------------------------------------------
            | Fallback untuk data lama
            |--------------------------------------------------------------------------
            | Jika status_blockchain belum ada tetapi tx_hash sudah ada,
            | status tetap bisa dibaca dari tx hash.
            */
            if ($rmb && $rmb->tx_hash_karu && !$rmb->tx_hash_krm) {
                $statusChain = 'PENDING_KRM';
            } elseif ($rmb && $rmb->tx_hash_karu && $rmb->tx_hash_krm) {
                $statusChain = 'FINALIZED';
            } else {
                $statusChain = 'NONE';
            }
        }

        $statusLabel = match ($statusChain) {
            'PENDING_KRM' => 'PENDING_KRM',
            'FINALIZED' => 'FINALIZED',
            'DESTROYED' => 'DESTROYED',
            default => 'ACTIVE',
        };

        $role = Auth::user()->getRawRole();
        $isKaru = $role === 'Kepala Ruangan';
        $isKRM = $role === 'Kepala Rekam Medis';

        $karuSudahValidasi = in_array($statusChain, ['PENDING_KRM', 'FINALIZED', 'DESTROYED'], true);
        $krmSudahFinalisasi = in_array($statusChain, ['FINALIZED', 'DESTROYED'], true);
    @endphp

    <x-ui.card>
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-800">
                    {{ $pendaftaran->pasien->nama_lengkap }}
                    <span class="text-gray-500 font-normal text-base">
                        (RM: {{ $pendaftaran->pasien->no_rm }})
                    </span>
                </h2>

                <p class="text-sm text-gray-600 mt-1">
                    No. Reg:
                    <span class="font-medium">{{ $pendaftaran->no_registrasi }}</span>
                    |
                    DPJP:
                    <span class="font-medium">{{ $pendaftaran->dpjp->nama_lengkap ?? '-' }}</span>
                </p>

                <div class="mt-3 flex flex-wrap gap-2">
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200">
                        Perawatan: {{ $pendaftaran->status_perawatan }}
                    </span>

                    @if($statusChain === 'NONE')
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200">
                            Blockchain: ACTIVE
                        </span>
                    @elseif($statusChain === 'PENDING_KRM')
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                            Blockchain: PENDING_KRM
                        </span>
                    @elseif($statusChain === 'FINALIZED')
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200">
                            Blockchain: FINALIZED
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200">
                            Blockchain: DESTROYED
                        </span>
                    @endif

                    @if($resumeAktif)
                        @if($resumeAktif->is_koreksi)
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                Resume Aktif: Koreksi
                            </span>
                        @else
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200">
                                Resume Aktif: Awal
                            </span>
                        @endif
                    @endif
                </div>
            </div>

            <x-ui.button variant="secondary" as="a" href="{{ route('otoritas.verifikasi-resume.index') }}">
                Kembali
            </x-ui.button>
        </div>
    </x-ui.card>

    <x-ui.card title="1. Riwayat CPPT Lengkap" noPadding>
        <div class="overflow-x-auto max-h-96 overflow-y-auto">
            <table class="w-full text-left whitespace-nowrap">
                <thead class="sticky top-0 bg-white">
                    <tr class="bg-gray-50 text-gray-600 text-sm border-b border-gray-200">
                        <th class="py-2 px-6 font-semibold w-52">Waktu & Profesi</th>
                        <th class="py-2 px-6 font-semibold">SOAP, Instruksi, dan Status</th>
                    </tr>
                </thead>

                <tbody class="text-sm text-gray-600 divide-y divide-gray-100">
                    @forelse($pendaftaran->cppts as $cppt)
                        @php
                            $isCpptAktif = $cppt->relationLoaded('koreksi')
                                ? $cppt->koreksi === null
                                : (method_exists($cppt, 'isAktif') ? $cppt->isAktif() : true);
                        @endphp

                        <tr class="align-top hover:bg-gray-50">
                            <td class="py-3 px-6">
                                <p class="font-bold text-gray-800">
                                    {{ $cppt->waktu_catatan?->format('d M Y, H:i') ?? '-' }}
                                </p>

                                <p class="text-xs text-gray-500 mt-1">
                                    {{ $cppt->pembuat->role ?? '-' }} - {{ $cppt->pembuat->nama_lengkap ?? '-' }}
                                </p>

                                <div class="mt-3 space-y-1">
                                    @if($cppt->is_koreksi)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                            CPPT Koreksi
                                        </span>

                                        @if($cppt->cpptAsal)
                                            <p class="text-xs text-gray-500">
                                                Koreksi dari CPPT #{{ $cppt->cpptAsal->id_cppt }}
                                            </p>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200">
                                            CPPT Asli
                                        </span>
                                    @endif

                                    @if($isCpptAktif)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-50 text-yellow-700 border border-yellow-200">
                                            Sudah Dikoreksi
                                        </span>
                                    @endif

                                    @if($cppt->is_verified_dpjp)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200">
                                            Terverifikasi DPJP
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200">
                                            Belum Verifikasi DPJP
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="py-3 px-6 whitespace-normal">
                                <div class="space-y-1">
                                    <p><strong>S:</strong> {{ $cppt->subjektif ?: '-' }}</p>
                                    <p><strong>O:</strong> {{ $cppt->objektif ?: '-' }}</p>
                                    <p><strong>A:</strong> {{ $cppt->asesmen ?: '-' }}</p>
                                    <p><strong>P:</strong> {{ $cppt->plan ?: '-' }}</p>
                                </div>

                                @if($cppt->instruksi)
                                    <div class="mt-2 p-2 bg-yellow-50 rounded border border-yellow-100 text-yellow-800 text-xs">
                                        <span class="font-bold block mb-1">Instruksi:</span>
                                        {{ $cppt->instruksi }}
                                    </div>
                                @endif

                                <div class="mt-3 text-xs text-gray-500 space-y-1">
                                    @if($cppt->cid_ipfs)
                                        <p>
                                            <span class="font-semibold">CID IPFS:</span>
                                            <span class="font-mono break-all">{{ $cppt->cid_ipfs }}</span>
                                        </p>
                                    @endif

                                    @if($cppt->tx_hash)
                                        <p>
                                            <span class="font-semibold">Tx Submit:</span>
                                            <span class="font-mono break-all">{{ $cppt->tx_hash }}</span>
                                        </p>
                                    @endif

                                    @if($cppt->tx_hash_verif_dpjp)
                                        <p>
                                            <span class="font-semibold">Tx Verifikasi DPJP:</span>
                                            <span class="font-mono break-all">{{ $cppt->tx_hash_verif_dpjp }}</span>
                                        </p>
                                    @endif

                                    @if($cppt->blockchain_cppt_index !== null)
                                        <p>
                                            <span class="font-semibold">Index Blockchain:</span>
                                            <span class="font-mono">{{ $cppt->blockchain_cppt_index }}</span>
                                        </p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="py-6 text-center text-gray-500">
                                Tidak ada riwayat CPPT.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    <x-ui.card title="2. Resume Medis Aktif">
        @if($resumeAktif)
            <div class="mb-5 flex flex-wrap gap-2">
                @if($resumeAktif->is_koreksi)
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                        Resume Koreksi
                    </span>

                    @if($resumeAktif->resumeAsal)
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200">
                            Koreksi dari Resume #{{ $resumeAktif->resumeAsal->id_resume }}
                        </span>
                    @endif
                @else
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200">
                        Resume Awal
                    </span>
                @endif

                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200">
                    Resume Aktif
                </span>

                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200">
                    Riwayat Resume: {{ $resumeRiwayat->count() }}
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm text-gray-700">
                <div>
                    <p class="font-semibold text-gray-900 mb-1">Indikasi Dirawat</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">
                        {{ $resumeAktif->indikasi_dirawat ?: '-' }}
                    </p>

                    <p class="font-semibold text-gray-900 mb-1">Diagnosa Masuk</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">
                        {{ $resumeAktif->diagnosa_masuk ?: '-' }}
                    </p>

                    <p class="font-semibold text-gray-900 mb-1">Ringkasan Riwayat Penyakit</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">
                        {{ $resumeAktif->ringkasan_riwayat_penyakit ?: '-' }}
                    </p>

                    <p class="font-semibold text-gray-900 mb-1">Pemeriksaan Fisik</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">
                        {{ $resumeAktif->pemeriksaan_fisik ?: '-' }}
                    </p>

                    <p class="font-semibold text-gray-900 mb-1">Diagnosis Akhir (ICD-10)</p>
                    <ul class="list-disc pl-5 mb-4 bg-blue-50 p-3 rounded border border-blue-100">
                        @forelse($resumeAktif->diagnosis as $diag)
                            <li><b>{{ $diag->kode }}</b> - {{ $diag->nama_diagnosis }}</li>
                        @empty
                            <li class="list-none text-gray-500 italic text-xs">
                                Tidak ada diagnosis
                            </li>
                        @endforelse
                    </ul>
                </div>

                <div>
                    <p class="font-semibold text-gray-900 mb-1">Hasil Lab / USG / EKG</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">
                        {{ $resumeAktif->lab_usg_ekg_ctg ?: '-' }}
                    </p>

                    <p class="font-semibold text-gray-900 mb-1">Riwayat Alergi</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">
                        {{ $resumeAktif->alergi ?: '-' }}
                    </p>

                    <p class="font-semibold text-gray-900 mb-1">Diet / Nutrisi</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">
                        {{ $resumeAktif->diet ?: '-' }}
                    </p>

                    <p class="font-semibold text-gray-900 mb-1">Terapi Selama Dirawat</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">
                        {{ $resumeAktif->terapi_selama_dirawat ?: '-' }}
                    </p>

                    <p class="font-semibold text-gray-900 mb-1">Instruksi / Edukasi Saat Pulang</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">
                        {{ $resumeAktif->instruksi_edukasi ?: '-' }}
                    </p>

                    <p class="font-semibold text-gray-900 mb-1">Cara Pulang</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">
                        {{ $resumeAktif->cara_pulang ?: '-' }}
                    </p>

                    <p class="font-semibold text-gray-900 mb-1">Tindakan Medis (ICD-9)</p>
                    <ul class="list-disc pl-5 mb-4 bg-green-50 p-3 rounded border border-green-100">
                        @forelse($resumeAktif->tindakan as $tindak)
                            <li><b>{{ $tindak->kode }}</b> - {{ $tindak->nama_tindakan }}</li>
                        @empty
                            <li class="list-none text-gray-500 italic text-xs">
                                Tidak ada tindakan
                            </li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <div class="mt-4 p-4 bg-gray-50 border border-gray-200 rounded-lg text-xs text-gray-600 space-y-2">
                <p>
                    <span class="font-semibold">CID IPFS Resume Aktif:</span>
                    <span class="font-mono break-all">{{ $resumeAktif->cid_ipfs ?? '-' }}</span>
                </p>

                <p>
                    <span class="font-semibold">Tx Hash Resume Aktif:</span>
                    <span class="font-mono break-all">{{ $resumeAktif->tx_hash ?? '-' }}</span>
                </p>

                <p>
                    <span class="font-semibold">Wallet DPJP:</span>
                    <span class="font-mono break-all">{{ $resumeAktif->wallet_address_dpjp ?? '-' }}</span>
                </p>
            </div>
        @else
            <div class="p-4 bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-lg text-sm">
                Resume Medis belum tersedia. Validasi Karu/KRM belum dapat dilakukan.
            </div>
        @endif
    </x-ui.card>

    @if($resumeRiwayat->count() > 1)
        <x-ui.card title="3. Riwayat Resume Medis" noPadding>
            <div class="overflow-x-auto">
                <table class="w-full text-left whitespace-nowrap">
                    <thead>
                        <tr class="bg-gray-50 text-gray-600 text-sm border-b border-gray-200">
                            <th class="py-2 px-6 font-semibold">ID Resume</th>
                            <th class="py-2 px-6 font-semibold">Jenis</th>
                            <th class="py-2 px-6 font-semibold">CID IPFS</th>
                            <th class="py-2 px-6 font-semibold">Tx Hash</th>
                            <th class="py-2 px-6 font-semibold">Status</th>
                        </tr>
                    </thead>

                    <tbody class="text-sm text-gray-600 divide-y divide-gray-100">
                        @foreach($resumeRiwayat as $resumeItem)
                            @php
                                $isResumeAktif = $resumeAktif && $resumeAktif->id_resume === $resumeItem->id_resume;
                            @endphp

                            <tr class="hover:bg-gray-50">
                                <td class="py-3 px-6 font-mono">
                                    #{{ $resumeItem->id_resume }}
                                </td>

                                <td class="py-3 px-6">
                                    @if($resumeItem->is_koreksi)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                            Resume Koreksi
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200">
                                            Resume Awal
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3 px-6 font-mono text-xs break-all">
                                    {{ $resumeItem->cid_ipfs ?? '-' }}
                                </td>

                                <td class="py-3 px-6 font-mono text-xs break-all">
                                    {{ $resumeItem->tx_hash ?? '-' }}
                                </td>

                                <td class="py-3 px-6">
                                    @if($isResumeAktif)
                                        <x-ui.badge color="green">Aktif</x-ui.badge>
                                    @else
                                        <x-ui.badge color="gray">Riwayat</x-ui.badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif

    <x-ui.card title="{{ $resumeRiwayat->count() > 1 ? '4' : '3' }}. Otorisasi Keamanan Blockchain">

        <div class="flex flex-col space-y-4 mb-6">
            <div class="flex items-center justify-between p-4 rounded-lg border {{ $karuSudahValidasi ? 'bg-blue-50 border-blue-200' : 'bg-gray-50 border-gray-200' }}">
                <div>
                    <h4 class="font-bold text-gray-800">
                        Tahap 1: Validasi Kepala Ruangan
                    </h4>

                    <p class="text-sm text-gray-600">
                        Status:
                        <span class="font-medium">
                            {{ $karuSudahValidasi ? 'Sudah divalidasi Karu' : 'Menunggu validasi Karu' }}
                        </span>
                    </p>

                    <p class="text-sm text-gray-600">
                        Wallet Karu:
                        <span class="font-mono text-xs break-all">
                            {{ $karuSudahValidasi ? ($rmb->wallet_karu ?? '-') : '-' }}
                        </span>
                    </p>

                    <p class="text-sm text-gray-600">
                        Tx Hash:
                        <span class="font-mono text-xs break-all">
                            {{ $karuSudahValidasi ? ($rmb->tx_hash_karu ?? '-') : '-' }}
                        </span>
                    </p>
                </div>

                <div>
                    @if($karuSudahValidasi)
                        <x-ui.badge color="blue">Terkonfirmasi</x-ui.badge>
                    @else
                        <x-ui.badge color="gray">Menunggu</x-ui.badge>
                    @endif
                </div>
            </div>

            <div class="flex items-center justify-between p-4 rounded-lg border {{ $krmSudahFinalisasi ? 'bg-green-50 border-green-200' : 'bg-gray-50 border-gray-200' }}">
                <div>
                    <h4 class="font-bold text-gray-800">
                        Tahap 2: Finalisasi Kepala Rekam Medis
                    </h4>

                    <p class="text-sm text-gray-600">
                        Status:
                        <span class="font-medium">
                            {{ $krmSudahFinalisasi ? 'Finalized / Locked' : 'Menunggu finalisasi KRM' }}
                        </span>
                    </p>

                    <p class="text-sm text-gray-600">
                        Wallet KRM:
                        <span class="font-mono text-xs break-all">
                            {{ $krmSudahFinalisasi ? ($rmb->wallet_krm ?? '-') : '-' }}
                        </span>
                    </p>

                    <p class="text-sm text-gray-600">
                        Tx Hash:
                        <span class="font-mono text-xs break-all">
                            {{ $krmSudahFinalisasi ? ($rmb->tx_hash_krm ?? '-') : '-' }}
                        </span>
                    </p>
                </div>

                <div>
                    @if($krmSudahFinalisasi)
                        <x-ui.badge color="green">Finalized</x-ui.badge>
                    @else
                        <x-ui.badge color="gray">Menunggu</x-ui.badge>
                    @endif
                </div>
            </div>
        </div>

        <div id="actionContainer" class="flex justify-center border-t border-gray-100 pt-6">
            @if(!$resumeAktif)
                <p class="text-gray-500 italic">
                    Resume Medis belum tersedia sehingga validasi blockchain belum dapat dilakukan.
                </p>

            @elseif($statusChain === 'NONE')
                @if($isKaru)
                    <x-ui.button type="button" variant="primary" id="btnKaru" onclick="eksekusiKaru()">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                        Validasi Tahap 1 Karu
                    </x-ui.button>
                @else
                    <p class="text-gray-500 italic">
                        Menunggu Kepala Ruangan melakukan validasi Tahap 1.
                    </p>
                @endif

            @elseif($statusChain === 'PENDING_KRM')
                @if($isKRM)
                    <x-ui.button type="button" variant="primary" id="btnKRM" class="bg-green-600 hover:bg-green-700" onclick="eksekusiKRM()">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                        Finalisasi Tahap 2 KRM
                    </x-ui.button>
                @else
                    <p class="text-gray-500 italic">
                        Menunggu Kepala Rekam Medis melakukan finalisasi Tahap 2.
                    </p>
                @endif

            @elseif($statusChain === 'FINALIZED')
                <p class="text-green-600 font-bold flex items-center">
                    <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Dokumen Rekam Medis telah terkunci aman di blockchain.
                </p>

            @elseif($statusChain === 'DESTROYED')
                <p class="text-red-600 font-bold flex items-center">
                    <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M4 7h16"></path>
                    </svg>
                    Dokumen rekam medis telah dimusnahkan.
                </p>
            @endif
        </div>
    </x-ui.card>

    <div id="modalLoading" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900 bg-opacity-70 backdrop-blur-sm">
        <div class="bg-white p-8 rounded-xl shadow-2xl text-center flex flex-col items-center max-w-sm w-full mx-4">
            <svg class="animate-spin h-12 w-12 text-blue-600 mb-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor"
                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>

            <h3 class="text-lg font-bold text-gray-900 mb-2" id="loadingTitle">
                Memproses Transaksi
            </h3>

            <p class="text-sm text-gray-500 leading-relaxed" id="loadingDesc">
                Mohon setujui transaksi di MetaMask...
            </p>
        </div>
    </div>

    <x-ui.modal id="modalWalletMismatch" title="Akses Ditolak: Identitas Tidak Cocok">
        <div class="flex items-start space-x-4 mb-4">
            <div class="shrink-0">
                <svg class="h-8 w-8 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>

            <div>
                <h4 class="text-base font-semibold text-gray-900 mb-1">
                    Keamanan Sistem Diaktifkan
                </h4>
                <p class="text-sm text-gray-600">
                    Sistem mendeteksi bahwa dompet MetaMask yang sedang Anda gunakan tidak sesuai dengan dompet yang terdaftar pada profil Anda.
                </p>
            </div>
        </div>

        <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 space-y-3 font-mono text-xs">
            <div>
                <p class="text-gray-500 font-sans font-medium mb-1">
                    MetaMask yang Aktif:
                </p>
                <p id="mismatchActiveWallet" class="text-red-600 break-all bg-red-50 px-2 py-1 rounded border border-red-100"></p>
            </div>

            <div>
                <p class="text-gray-500 font-sans font-medium mb-1">
                    Dompet yang Terdaftar:
                </p>
                <p class="text-green-600 break-all bg-green-50 px-2 py-1 rounded border border-green-100">
                    {{ Auth::user()->wallet_address ?: 'Belum Ada Data' }}
                </p>
            </div>
        </div>

        <p class="text-sm text-gray-600 mt-4">
            Harap buka ekstensi MetaMask di browser Anda, ganti ke akun yang benar, lalu muat ulang halaman ini.
        </p>

        <x-slot name="footer">
            <x-ui.button type="button" variant="secondary" onclick="closeModal('modalWalletMismatch')">
                Mengerti
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

    <x-ui.modal id="modalGeneralError" title="Terjadi Kesalahan">
        <div class="flex items-center space-x-3 text-red-600 bg-red-50 p-4 rounded-lg border border-red-100">
            <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <p id="generalErrorMessage" class="text-sm font-medium"></p>
        </div>

        <x-slot name="footer">
            <x-ui.button type="button" variant="secondary" onclick="closeModal('modalGeneralError')">
                Tutup
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/ethers/6.7.0/ethers.umd.min.js"></script>
        <script>
            const CONTRACT_ADDRESS = "{{ env('SMART_CONTRACT_ADDRESS') }}";
            const NO_REGISTRASI = "{{ $pendaftaran->no_registrasi }}";
            const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            const STORE_VERIFIKASI_URL = "{{ route('otoritas.verifikasi-resume.store', $pendaftaran->id_pendaftaran) }}";

            const REGISTERED_WALLET = "{{ Auth::user()->wallet_address ? strtolower(Auth::user()->wallet_address) : '' }}";
            const USER_ROLE = "{{ $role }}";

            function showLoading(title, desc) {
                document.getElementById('loadingTitle').innerText = title;
                document.getElementById('loadingDesc').innerText = desc;
                document.getElementById('modalLoading').classList.remove('hidden');
                document.getElementById('modalLoading').classList.add('flex');
                document.body.style.overflow = 'hidden';
            }

            function hideLoading() {
                document.getElementById('modalLoading').classList.replace('flex', 'hidden');
                document.body.style.overflow = '';
            }

            function openModal(id) {
                const modal = document.getElementById(id);

                if (!modal) {
                    return;
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }

            function closeModal(id) {
                const modal = document.getElementById(id);

                if (!modal) {
                    return;
                }

                modal.classList.replace('flex', 'hidden');
                document.body.style.overflow = '';
            }

            function showErrorModal(message) {
                hideLoading();
                document.getElementById('generalErrorMessage').innerText = message;
                openModal('modalGeneralError');
            }

            async function validateWalletIdentity(signerAddress) {
                if (!REGISTERED_WALLET) {
                    showErrorModal(`Akun Anda (${USER_ROLE}) belum memiliki Wallet Address yang terdaftar. Hubungi Admin IT.`);
                    return false;
                }

                if (signerAddress.toLowerCase() !== REGISTERED_WALLET) {
                    hideLoading();
                    document.getElementById('mismatchActiveWallet').innerText = signerAddress;
                    openModal('modalWalletMismatch');
                    return false;
                }

                return true;
            }

            async function fetchContractABI() {
                try {
                    const response = await fetch('/contracts/RekamMedis.json');

                    if (!response.ok) {
                        throw new Error('Gagal mengambil ABI dari /contracts/RekamMedis.json');
                    }

                    const data = await response.json();
                    return data.abi;
                } catch (error) {
                    console.error(error);
                    showErrorModal('Gagal memuat ABI Smart Contract. Pastikan file JSON ada di folder public/contracts.');
                    return null;
                }
            }

            function handleBlockchainError(error) {
                console.error('Blockchain Error:', error);

                let errorMsg = 'Terjadi kesalahan yang tidak terduga.';

                if (error.reason) {
                    errorMsg = error.reason;
                } else if (error.info && error.info.error && error.info.error.message) {
                    errorMsg = error.info.error.message;
                } else if (error.message) {
                    errorMsg = error.message;
                }

                if (error.code === 'ACTION_REJECTED' || error.code === 4001) {
                    errorMsg = 'Transaksi dibatalkan secara manual oleh Anda melalui MetaMask.';
                }

                showErrorModal(errorMsg);
            }

            async function getBlockchainContract() {
                if (!window.ethereum) {
                    showErrorModal('MetaMask tidak terdeteksi di browser Anda.');
                    return null;
                }

                showLoading('Menghubungkan MetaMask', 'Memverifikasi identitas wallet Anda...');

                const provider = new ethers.BrowserProvider(window.ethereum);
                const signer = await provider.getSigner();
                const walletAddress = await signer.getAddress();

                const isWalletValid = await validateWalletIdentity(walletAddress);
                if (!isWalletValid) {
                    return null;
                }

                const abi = await fetchContractABI();
                if (!abi) {
                    return null;
                }

                const contract = new ethers.Contract(CONTRACT_ADDRESS, abi, signer);

                return {
                    contract,
                    walletAddress,
                };
            }

            async function simpanVerifikasiKeDatabase(tahap, txHash, walletAddress) {
                const responseDb = await fetch(STORE_VERIFIKASI_URL, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        tahap: tahap,
                        tx_hash: txHash,
                        wallet: walletAddress,
                    }),
                });

                const dataDb = await responseDb.json();

                if (!responseDb.ok || !dataDb.success) {
                    throw new Error(dataDb.message || dataDb.error || 'Transaksi blockchain berhasil, tetapi gagal menyimpan riwayat ke database lokal.');
                }

                return dataDb;
            }

            async function eksekusiKaru() {
                const btnKaru = document.getElementById('btnKaru');

                if (btnKaru) {
                    btnKaru.disabled = true;
                }

                try {
                    const blockchain = await getBlockchainContract();

                    if (!blockchain) {
                        if (btnKaru) {
                            btnKaru.disabled = false;
                        }
                        return;
                    }

                    showLoading('Validasi Tahap 1 Karu', 'Mohon konfirmasi transaksi validasiKaru() di MetaMask...');

                    const tx = await blockchain.contract.validasiKaru(NO_REGISTRASI);

                    showLoading('Menunggu Konfirmasi Jaringan', 'Transaksi validasi Karu sedang diproses oleh blockchain...');

                    const receipt = await tx.wait();

                    showLoading('Sinkronisasi Database', 'Menyimpan transaction hash validasi Karu ke database...');

                    await simpanVerifikasiKeDatabase(
                        'karu',
                        receipt.hash || tx.hash,
                        blockchain.walletAddress
                    );

                    window.location.reload();
                } catch (error) {
                    if (btnKaru) {
                        btnKaru.disabled = false;
                    }

                    handleBlockchainError(error);
                }
            }

            async function eksekusiKRM() {
                const btnKRM = document.getElementById('btnKRM');

                if (btnKRM) {
                    btnKRM.disabled = true;
                }

                try {
                    const blockchain = await getBlockchainContract();

                    if (!blockchain) {
                        if (btnKRM) {
                            btnKRM.disabled = false;
                        }
                        return;
                    }

                    showLoading('Finalisasi Tahap 2 KRM', 'Mohon konfirmasi transaksi validasiKRM() di MetaMask...');

                    const tx = await blockchain.contract.validasiKRM(NO_REGISTRASI);

                    showLoading('Menunggu Konfirmasi Jaringan', 'Transaksi finalisasi KRM sedang diproses oleh blockchain...');

                    const receipt = await tx.wait();

                    showLoading('Sinkronisasi Database', 'Menyimpan transaction hash finalisasi KRM ke database...');

                    await simpanVerifikasiKeDatabase(
                        'krm',
                        receipt.hash || tx.hash,
                        blockchain.walletAddress
                    );

                    window.location.reload();
                } catch (error) {
                    if (btnKRM) {
                        btnKRM.disabled = false;
                    }

                    handleBlockchainError(error);
                }
            }
        </script>
    @endpush

</x-layouts.app>