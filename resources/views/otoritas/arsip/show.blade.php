<x-layouts.app title="Audit Integritas Rekam Medis">

    @php
        $rmb = $pendaftaran->rekamMedisBlockchain;
        $resume = $pendaftaran->resumeMedis;
        $pemusnahan = $pendaftaran->pemusnahanArsip;

        $role = Auth::user()->getRawRole();
        $isKRM = $role === 'Kepala Rekam Medis';

        $statusDatabase = $rmb?->status_blockchain;

        $isFinalizedDatabase =
            $statusDatabase === 'finalized'
            || (
                empty($statusDatabase)
                && $rmb
                && !empty($rmb->tx_hash_karu)
                && !empty($rmb->tx_hash_krm)
            );

        $isDestroyedDatabase =
            $statusDatabase === 'destroyed'
            || $pemusnahan !== null;

        $bolehMusnahkan =
            $isKRM
            && $isFinalizedDatabase
            && !$isDestroyedDatabase;

        $cpptItems = $pendaftaran->cppts->map(function ($cppt) {
            $isAktif = $cppt->relationLoaded('koreksi')
                ? $cppt->koreksi === null
                : (method_exists($cppt, 'isAktif') ? $cppt->isAktif() : true);

            return [
                'id_cppt' => $cppt->id_cppt,
                'cid_ipfs' => $cppt->cid_ipfs,
                'tx_hash_perawat' => $cppt->tx_hash,
                'wallet_address_perawat' => $cppt->wallet_address_perawat,
                'blockchain_cppt_index' => $cppt->blockchain_cppt_index,
                'tx_hash_verif_dpjp' => $cppt->tx_hash_verif_dpjp,
                'wallet_address_dpjp' => $cppt->wallet_address_dpjp,
                'is_verified_dpjp' => (bool) $cppt->is_verified_dpjp,
                'is_koreksi' => (bool) $cppt->is_koreksi,
                'is_aktif' => (bool) $isAktif,
                'cppt_id_asal' => $cppt->cppt_id_asal,
                'verified_at' => optional($cppt->verified_at)->format('d/m/Y H:i'),
                'pembuat' => optional($cppt->pembuat)->nama_lengkap,
                'verifikator' => optional($cppt->verifikator)->nama_lengkap,
            ];
        })->values();
    @endphp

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
                    No. Registrasi:
                    <span class="font-medium text-indigo-600">
                        {{ $pendaftaran->no_registrasi }}
                    </span>
                </p>

                <div class="mt-3 flex flex-wrap gap-2">
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200">
                        Status Database: {{ strtoupper($rmb->status_blockchain ?? '-') }}
                    </span>

                    @if($isDestroyedDatabase)
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200">
                            Arsip Dimusnahkan
                        </span>
                    @elseif($isFinalizedDatabase)
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200">
                            Arsip Final
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-50 text-yellow-700 border border-yellow-200">
                            Belum Final
                        </span>
                    @endif
                </div>
            </div>

            <x-ui.button variant="secondary" as="a" href="{{ route('otoritas.arsip.riwayat', $pendaftaran->id_pasien) }}">
                Kembali ke Riwayat
            </x-ui.button>
        </div>
    </x-ui.card>

    @if($isDestroyedDatabase && $pemusnahan)
        <x-ui.card title="Status Pemusnahan Arsip">
            <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg mb-5">
                <p class="font-semibold">Arsip rekam medis ini telah dimusnahkan.</p>
                <p class="text-sm mt-1">
                    Isi klinis pada penyimpanan sistem telah dikosongkan dan dokumen IPFS telah dilepaskan sesuai proses pemusnahan arsip.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="bg-gray-50 p-3 rounded border border-gray-200">
                    <p class="text-gray-500 text-xs uppercase tracking-wider font-semibold mb-1">Waktu Pemusnahan</p>
                    <p class="text-gray-800">
                        {{ optional($pemusnahan->waktu_pemusnahan)->format('d M Y, H:i') ?? '-' }}
                    </p>
                </div>

                <div class="bg-gray-50 p-3 rounded border border-gray-200">
                    <p class="text-gray-500 text-xs uppercase tracking-wider font-semibold mb-1">Wallet KRM</p>
                    <p class="text-gray-800 font-mono text-xs break-all">
                        {{ $pemusnahan->wallet_krm ?? '-' }}
                    </p>
                </div>

                <div class="bg-gray-50 p-3 rounded border border-gray-200 md:col-span-2">
                    <p class="text-gray-500 text-xs uppercase tracking-wider font-semibold mb-1">Tx Hash Pemusnahan</p>
                    <p class="text-gray-800 font-mono text-xs break-all">
                        {{ $pemusnahan->tx_hash_pemusnahan ?? '-' }}
                    </p>
                </div>

                <div class="bg-gray-50 p-3 rounded border border-gray-200 md:col-span-2">
                    <p class="text-gray-500 text-xs uppercase tracking-wider font-semibold mb-1">Alasan Pemusnahan</p>
                    <p class="text-gray-800">
                        {{ $pemusnahan->alasan ?? '-' }}
                    </p>
                </div>

                <div class="bg-gray-50 p-3 rounded border border-gray-200">
                    <p class="text-gray-500 text-xs uppercase tracking-wider font-semibold mb-1">Status Unpin Pinata</p>
                    @if($pemusnahan->is_unpinned_from_pinata)
                        <p class="text-green-700 font-semibold">Berhasil dilepaskan dari Pinata</p>
                    @else
                        <p class="text-yellow-700 font-semibold">Belum seluruhnya terkonfirmasi</p>
                    @endif
                </div>

                <div class="bg-gray-50 p-3 rounded border border-gray-200">
                    <p class="text-gray-500 text-xs uppercase tracking-wider font-semibold mb-1">Waktu Unpin</p>
                    <p class="text-gray-800">
                        {{ optional($pemusnahan->unpinned_at)->format('d M Y, H:i') ?? '-' }}
                    </p>
                </div>
            </div>
        </x-ui.card>
    @endif

    <div id="statusForensik" class="mb-6 p-6 rounded-xl border border-gray-200 bg-white shadow-sm flex flex-col items-center justify-center text-center">
        <svg class="animate-spin h-10 w-10 text-indigo-600 mb-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <h3 class="text-lg font-bold text-gray-900 mb-2">Memverifikasi Arsip ke Smart Contract...</h3>
        <p class="text-sm text-gray-500 max-w-lg">
            Sistem sedang membaca status, CID Resume Medis, dan seluruh CID CPPT langsung dari smart contract.
        </p>
    </div>

    <div id="dokumenContainer" class="hidden space-y-6">

        <x-ui.card title="Bukti Keaslian Digital (Cryptographic Proof)">
            <div class="space-y-3 font-mono text-xs">
                <div class="bg-gray-50 p-3 rounded border border-gray-200">
                    <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                        Alamat Smart Contract
                    </p>
                    <p class="text-gray-800 break-all">{{ env('SMART_CONTRACT_ADDRESS') }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="bg-green-50 p-3 rounded border border-green-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Status Database
                        </p>
                        <p class="text-green-700 break-all font-bold">
                            {{ strtoupper($rmb->status_blockchain ?? '-') }}
                        </p>
                    </div>

                    <div class="bg-green-50 p-3 rounded border border-green-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Status Smart Contract
                        </p>
                        <p class="text-green-700 break-all font-bold" id="statusBlockchainText">
                            -
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="bg-blue-50 p-3 rounded border border-blue-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            CID Resume Medis Database
                        </p>
                        <p class="text-blue-700 break-all font-bold">
                            {{ optional($resume)->cid_ipfs ?? '-' }}
                        </p>
                    </div>

                    <div class="bg-blue-50 p-3 rounded border border-blue-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            CID Resume Medis Smart Contract
                        </p>
                        <p class="text-blue-700 break-all font-bold" id="resumeCidBlockchainText">
                            -
                        </p>
                    </div>
                </div>

                <div class="bg-indigo-50 p-3 rounded border border-indigo-200">
                    <p class="text-gray-500 font-sans font-medium uppercase tracking-wider text-[10px] mb-2">
                        Perbandingan CID CPPT Database vs Smart Contract
                    </p>

                    <div class="space-y-2 max-h-72 overflow-y-auto pr-2" id="cpptCidComparisonContainer">
                        <p class="text-gray-500">Memuat data CID CPPT...</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="bg-gray-50 p-3 rounded border border-gray-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Tx Hash Resume DPJP
                        </p>
                        <p class="text-gray-800 break-all">{{ optional($resume)->tx_hash ?? '-' }}</p>
                    </div>

                    <div class="bg-gray-50 p-3 rounded border border-gray-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Wallet DPJP
                        </p>
                        <p class="text-gray-800 break-all">{{ optional($resume)->wallet_address_dpjp ?? '-' }}</p>
                    </div>

                    <div class="bg-gray-50 p-3 rounded border border-gray-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Tx Hash Validasi Karu
                        </p>
                        <p class="text-gray-800 break-all">{{ $rmb->tx_hash_karu ?? '-' }}</p>
                    </div>

                    <div class="bg-gray-50 p-3 rounded border border-gray-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Tx Hash Finalisasi KRM
                        </p>
                        <p class="text-gray-800 break-all">{{ $rmb->tx_hash_krm ?? '-' }}</p>
                    </div>

                    <div class="bg-gray-50 p-3 rounded border border-gray-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Wallet Karu
                        </p>
                        <p class="text-gray-800 break-all">{{ $rmb->wallet_karu ?? '-' }}</p>
                    </div>

                    <div class="bg-gray-50 p-3 rounded border border-gray-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Wallet KRM
                        </p>
                        <p class="text-gray-800 break-all">{{ $rmb->wallet_krm ?? '-' }}</p>
                    </div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Resume Medis Akhir (Diambil dari IPFS berdasarkan CID Smart Contract)">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm text-gray-700">
                <div>
                    <p class="font-semibold text-gray-900 mb-1">Indikasi Dirawat</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resIndikasi">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Diagnosa Masuk</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resDiagnosaMasuk">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Ringkasan Riwayat Penyakit</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resRiwayat">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Pemeriksaan Fisik</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resFisik">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Diagnosis Akhir (ICD-10)</p>
                    <ul class="list-disc pl-5 mb-4 bg-blue-50 p-3 rounded border border-blue-100" id="resDiagnosis"></ul>
                </div>

                <div>
                    <p class="font-semibold text-gray-900 mb-1">Hasil Lab / USG / EKG</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resLab">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Alergi</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resAlergi">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Diet</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resDiet">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Terapi Selama Dirawat</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resTerapi">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Instruksi / Edukasi</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resInstruksi">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Cara Pulang</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100 font-bold" id="resPulang">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Tindakan Medis (ICD-9)</p>
                    <ul class="list-disc pl-5 mb-4 bg-green-50 p-3 rounded border border-green-100" id="resTindakan"></ul>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Riwayat Catatan Perkembangan Pasien Terintegrasi (CPPT)" noPadding>
            <div class="overflow-x-auto max-h-96 overflow-y-auto p-6 bg-gray-50">
                <div class="space-y-4" id="cpptContainer"></div>
            </div>
        </x-ui.card>

        <x-ui.card title="Pemusnahan Arsip Rekam Medis">
            @if($isDestroyedDatabase)
                <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm">
                    Arsip ini sudah dimusnahkan. Aksi pemusnahan tidak dapat dijalankan ulang.
                </div>
            @elseif(!$isKRM)
                <div class="p-4 bg-gray-50 border border-gray-200 text-gray-700 rounded-lg text-sm">
                    Pemusnahan arsip hanya dapat dilakukan oleh Kepala Rekam Medis setelah dokumen berada pada status final.
                </div>
            @elseif(!$isFinalizedDatabase)
                <div class="p-4 bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-lg text-sm">
                    Pemusnahan belum tersedia karena arsip belum berada pada status FINALIZED.
                </div>
            @else
                <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm mb-4">
                    <p class="font-semibold">Perhatian</p>
                    <p class="mt-1">
                        Pemusnahan arsip akan mencatat status DESTROYED pada smart contract, mengosongkan isi klinis pada database, dan melepas dokumen IPFS dari Pinata.
                    </p>
                </div>

                <div class="flex justify-end">
                    <x-ui.button type="button" variant="danger" onclick="openModal('modalPemusnahanArsip')">
                        Musnahkan Arsip
                    </x-ui.button>
                </div>
            @endif
        </x-ui.card>
    </div>

    <x-ui.modal id="modalPemusnahanArsip" title="Konfirmasi Pemusnahan Arsip">
        <div class="space-y-4">
            <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm">
                <p class="font-semibold">Aksi ini bersifat final.</p>
                <p class="mt-1">
                    Setelah pemusnahan berhasil, isi klinis rekam medis akan dikosongkan dari sistem, dokumen IPFS akan dilepaskan, dan status blockchain menjadi DESTROYED.
                </p>
            </div>

            <div>
                <label for="alasanPemusnahan" class="block text-sm font-medium text-gray-700 mb-1">
                    Alasan Pemusnahan
                </label>
                <textarea
                    id="alasanPemusnahan"
                    rows="4"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-red-500 focus:border-red-500"
                    placeholder="Tuliskan alasan pemusnahan arsip..."
                ></textarea>
                <p class="text-xs text-gray-500 mt-1">
                    Minimal 10 karakter.
                </p>
            </div>
        </div>

        <x-slot name="footer">
            <x-ui.button type="button" variant="secondary" onclick="closeModal('modalPemusnahanArsip')">
                Batal
            </x-ui.button>

            <x-ui.button type="button" variant="danger" id="btnKonfirmasiPemusnahan" onclick="eksekusiPemusnahanArsip()">
                Ya, Musnahkan
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

    <div id="modalLoadingAction" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900 bg-opacity-70 backdrop-blur-sm">
        <div class="bg-white p-8 rounded-xl shadow-2xl text-center flex flex-col items-center max-w-sm w-full mx-4">
            <svg class="animate-spin h-12 w-12 text-red-600 mb-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor"
                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>

            <h3 class="text-lg font-bold text-gray-900 mb-2" id="loadingActionTitle">
                Memproses Pemusnahan Arsip
            </h3>

            <p class="text-sm text-gray-500 leading-relaxed" id="loadingActionDesc">
                Mohon tunggu sebentar...
            </p>
        </div>
    </div>

    <x-ui.modal id="modalWalletMismatch" title="Akses Ditolak: Identitas Tidak Cocok">
        <div class="space-y-4">
            <p class="text-sm text-gray-600">
                Dompet MetaMask yang sedang aktif tidak sesuai dengan wallet address yang terdaftar pada akun Anda.
            </p>

            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 space-y-3 font-mono text-xs">
                <div>
                    <p class="text-gray-500 font-sans font-medium mb-1">MetaMask yang Aktif:</p>
                    <p id="mismatchActiveWallet" class="text-red-600 break-all bg-red-50 px-2 py-1 rounded border border-red-100"></p>
                </div>

                <div>
                    <p class="text-gray-500 font-sans font-medium mb-1">Dompet yang Terdaftar:</p>
                    <p class="text-green-600 break-all bg-green-50 px-2 py-1 rounded border border-green-100">
                        {{ Auth::user()->wallet_address ?: 'Belum Ada Data' }}
                    </p>
                </div>
            </div>
        </div>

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
            const IPFS_GATEWAY = 'https://gateway.pinata.cloud/ipfs/';

            const CONTRACT_ADDRESS = "{{ env('SMART_CONTRACT_ADDRESS') }}";
            const NO_REGISTRASI = "{{ $pendaftaran->no_registrasi }}";
            const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            const RESUME_CID_DB = @json(optional($resume)->cid_ipfs);
            const CPPT_ITEMS_DB = @json($cpptItems);

            const PEMUSNAHAN_STORE_URL = "{{ route('otoritas.arsip.pemusnahan.store', $pendaftaran->id_pendaftaran) }}";

            const REGISTERED_WALLET = "{{ Auth::user()->wallet_address ? strtolower(Auth::user()->wallet_address) : '' }}";
            const IS_KRM = @json($isKRM);
            const PEMUSNAHAN_SUDAH_ADA = @json($pemusnahan !== null);

            const STATUS_MAP = ['ACTIVE', 'PENDING_KRM', 'FINALIZED', 'DESTROYED'];

            document.addEventListener('DOMContentLoaded', async () => {
                const statusDiv = document.getElementById('statusForensik');
                const dokumenDiv = document.getElementById('dokumenContainer');

                try {
                    if (!window.ethereum) {
                        throw new Error('MetaMask tidak terdeteksi. Sistem membutuhkan MetaMask untuk membaca data dari smart contract.');
                    }

                    showStatusProgress(
                        'Menghubungkan ke Smart Contract...',
                        'Sistem sedang membaca status arsip, CID Resume, dan CID CPPT dari blockchain.'
                    );

                    const contract = await getReadOnlyContract();

                    const statusRaw = await contract.getStatus(NO_REGISTRASI);
                    const statusNumber = Number(statusRaw);
                    const statusText = STATUS_MAP[statusNumber] || 'UNKNOWN';

                    if (statusNumber === 3) {
                        statusDiv.className = "mb-6 p-4 rounded-xl border border-red-200 bg-red-50 flex items-center shadow-sm";
                        statusDiv.innerHTML = `
                            <svg class="w-8 h-8 text-red-500 mr-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M4 7h16"></path>
                            </svg>
                            <div class="text-left">
                                <h3 class="text-sm font-bold text-red-800">Arsip Berstatus DESTROYED di Smart Contract</h3>
                                <p class="text-xs text-red-700 mt-0.5">
                                    Dokumen klinis tidak ditampilkan karena arsip telah dimusnahkan.
                                </p>
                            </div>
                        `;
                        return;
                    }

                    if (!RESUME_CID_DB) {
                        throw new Error('CID Resume Medis di database tidak ditemukan.');
                    }

                    if (!CPPT_ITEMS_DB.length) {
                        throw new Error('Data CPPT di database tidak ditemukan.');
                    }

                    if (statusNumber !== 2) {
                        throw new Error(`Status smart contract belum FINALIZED. Status saat ini: ${statusText}.`);
                    }

                    const resumeCidBlockchain = await contract.getResumeCid(NO_REGISTRASI);
                    const cpptCidsBlockchain = await contract.getAllCpptCids(NO_REGISTRASI);

                    document.getElementById('statusBlockchainText').innerText = statusText;
                    document.getElementById('resumeCidBlockchainText').innerText = resumeCidBlockchain;

                    validateResumeCid(RESUME_CID_DB, resumeCidBlockchain);

                    const validatedCpptItems = validateAndMergeCpptCids(
                        CPPT_ITEMS_DB,
                        cpptCidsBlockchain
                    );

                    renderCpptCidComparison(validatedCpptItems);

                    showStatusProgress(
                        'CID Smart Contract Valid',
                        'CID database cocok dengan CID smart contract. Sistem mulai mengambil dokumen dari IPFS.'
                    );

                    const resumeJson = await fetchIpfsJson(resumeCidBlockchain);

                    const cpptPayloads = await Promise.all(
                        validatedCpptItems.map(async (item) => {
                            return {
                                meta: item,
                                data: await fetchIpfsJson(item.cid_ipfs_blockchain),
                            };
                        })
                    );

                    renderResume(resumeJson);
                    renderCppts(cpptPayloads);

                    statusDiv.className = "mb-6 p-4 rounded-xl border border-green-200 bg-green-50 flex items-center shadow-sm";
                    statusDiv.innerHTML = `
                        <svg class="w-8 h-8 text-green-500 mr-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div class="text-left">
                            <h3 class="text-sm font-bold text-green-800">Integritas Arsip Tervalidasi Smart Contract</h3>
                            <p class="text-xs text-green-700 mt-0.5">
                                Status smart contract FINALIZED. CID Resume dan ${validatedCpptItems.length} CID CPPT cocok dengan database. Dokumen ditampilkan dari IPFS berdasarkan CID smart contract.
                            </p>
                        </div>
                    `;

                    dokumenDiv.classList.remove('hidden');
                } catch (error) {
                    console.error(error);

                    statusDiv.className = "mb-6 p-6 rounded-xl border border-red-200 bg-red-50 text-center shadow-sm";
                    statusDiv.innerHTML = `
                        <svg class="w-12 h-12 text-red-500 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <h3 class="text-lg font-bold text-red-800 mb-2">Akses Arsip Ditolak</h3>
                        <p class="text-sm text-red-600 font-medium">${escapeHtml(error.message)}</p>
                        <p class="text-xs text-red-500 mt-2">
                            Arsip tidak ditampilkan karena validasi smart contract atau integritas CID tidak terpenuhi.
                        </p>
                    `;
                }
            });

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

            function showLoadingAction(title, desc) {
                document.getElementById('loadingActionTitle').innerText = title;
                document.getElementById('loadingActionDesc').innerText = desc;
                document.getElementById('modalLoadingAction').classList.remove('hidden');
                document.getElementById('modalLoadingAction').classList.add('flex');
                document.body.style.overflow = 'hidden';
            }

            function hideLoadingAction() {
                document.getElementById('modalLoadingAction').classList.replace('flex', 'hidden');
                document.body.style.overflow = '';
            }

            function showErrorModal(message) {
                hideLoadingAction();
                document.getElementById('generalErrorMessage').innerText = message;
                openModal('modalGeneralError');
            }

            function showStatusProgress(title, desc) {
                const statusDiv = document.getElementById('statusForensik');

                statusDiv.innerHTML = `
                    <svg class="animate-spin h-10 w-10 text-indigo-600 mb-4 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor"
                              d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">${escapeHtml(title)}</h3>
                    <p class="text-sm text-gray-500 max-w-lg mx-auto">${escapeHtml(desc)}</p>
                `;
            }

            async function getReadOnlyContract() {
                const provider = new ethers.BrowserProvider(window.ethereum);
                const abi = await fetchContractABI();

                return new ethers.Contract(
                    CONTRACT_ADDRESS,
                    abi,
                    provider
                );
            }

            async function getSignedContract() {
                if (!window.ethereum) {
                    showErrorModal('MetaMask tidak terdeteksi di browser Anda.');
                    return null;
                }

                showLoadingAction('Menghubungkan MetaMask', 'Memverifikasi identitas wallet Kepala Rekam Medis...');

                const provider = new ethers.BrowserProvider(window.ethereum);
                const signer = await provider.getSigner();
                const walletAddress = await signer.getAddress();

                const isWalletValid = await validateWalletIdentity(walletAddress);

                if (!isWalletValid) {
                    return null;
                }

                const abi = await fetchContractABI();
                const contract = new ethers.Contract(CONTRACT_ADDRESS, abi, signer);

                return {
                    contract,
                    walletAddress,
                };
            }

            async function fetchContractABI() {
                const response = await fetch('/contracts/RekamMedis.json');

                if (!response.ok) {
                    throw new Error('Gagal mengambil ABI Smart Contract dari public/contracts/RekamMedis.json.');
                }

                const contractData = await response.json();

                return contractData.abi;
            }

            async function validateWalletIdentity(signerAddress) {
                if (!REGISTERED_WALLET) {
                    showErrorModal('Akun Anda belum memiliki Wallet Address yang terdaftar. Hubungi Admin.');
                    return false;
                }

                if (signerAddress.toLowerCase() !== REGISTERED_WALLET) {
                    hideLoadingAction();
                    document.getElementById('mismatchActiveWallet').innerText = signerAddress;
                    openModal('modalWalletMismatch');
                    return false;
                }

                return true;
            }

            function normalizeCid(cid) {
                return String(cid ?? '').trim();
            }

            function validateResumeCid(cidDatabase, cidBlockchain) {
                if (normalizeCid(cidDatabase) !== normalizeCid(cidBlockchain)) {
                    throw new Error('PERINGATAN FORENSIK: CID Resume Medis di database tidak cocok dengan CID di smart contract.');
                }
            }

            function validateAndMergeCpptCids(cpptItemsDatabase, cpptCidsBlockchain) {
                const blockchainCids = Array.from(cpptCidsBlockchain).map(cid => String(cid));

                if (cpptItemsDatabase.length !== blockchainCids.length) {
                    throw new Error(`Jumlah CPPT database (${cpptItemsDatabase.length}) tidak cocok dengan jumlah CPPT smart contract (${blockchainCids.length}).`);
                }

                const dbByIndex = new Map();

                cpptItemsDatabase.forEach((item) => {
                    const index = Number(item.blockchain_cppt_index);

                    if (!Number.isInteger(index) || index < 0) {
                        throw new Error(`Index blockchain CPPT tidak valid pada data CPPT ID ${item.id_cppt}.`);
                    }

                    dbByIndex.set(index, item);
                });

                const merged = [];

                blockchainCids.forEach((cidBlockchain, index) => {
                    const dbItem = dbByIndex.get(index);

                    if (!dbItem) {
                        throw new Error(`CPPT index ${index} ada di smart contract, tetapi tidak ditemukan di database.`);
                    }

                    if (normalizeCid(dbItem.cid_ipfs) !== normalizeCid(cidBlockchain)) {
                        throw new Error(`PERINGATAN FORENSIK: CID CPPT index ${index} di database tidak cocok dengan smart contract.`);
                    }

                    merged.push({
                        ...dbItem,
                        cid_ipfs_blockchain: cidBlockchain,
                    });
                });

                return merged;
            }

            function renderCpptCidComparison(items) {
                const container = document.getElementById('cpptCidComparisonContainer');
                container.innerHTML = '';

                items.forEach((item) => {
                    const jenis = item.is_koreksi ? 'CPPT Koreksi' : 'CPPT Asli';
                    const statusAktif = item.is_aktif ? 'Aktif' : 'Riwayat';

                    container.innerHTML += `
                        <div class="bg-white border border-indigo-100 rounded p-2">
                            <p class="text-indigo-800 font-sans font-semibold text-[11px] mb-1">
                                CPPT Index #${escapeHtml(String(item.blockchain_cppt_index ?? '-'))}
                                · ${escapeHtml(jenis)}
                                · ${escapeHtml(statusAktif)}
                            </p>
                            <p class="text-gray-500 font-sans text-[10px]">Database:</p>
                            <p class="text-indigo-700 break-all mb-1">${escapeHtml(item.cid_ipfs || '-')}</p>
                            <p class="text-gray-500 font-sans text-[10px]">Smart Contract:</p>
                            <p class="text-indigo-700 break-all font-bold">${escapeHtml(item.cid_ipfs_blockchain || '-')}</p>
                        </div>
                    `;
                });
            }

            async function fetchIpfsJson(cid) {
                const response = await fetch(`${IPFS_GATEWAY}${cid}`);

                if (!response.ok) {
                    throw new Error(`Gagal mengambil data IPFS untuk CID: ${cid}`);
                }

                return await response.json();
            }




            function renderResume(data) {
                console.log('RESUME IPFS JSON:', data);

                const res = findResumeObjectDeep(data);

                console.log('RESUME OBJECT FOUND:', res);

                setText('resIndikasi', res.indikasi_dirawat);
                setText('resDiagnosaMasuk', res.diagnosa_masuk);
                setText('resRiwayat', res.ringkasan_riwayat_penyakit);
                setText('resFisik', res.pemeriksaan_fisik);
                setText('resLab', res.lab_usg_ekg_ctg);
                setText('resAlergi', res.alergi);
                setText('resDiet', res.diet);
                setText('resTerapi', res.terapi_selama_dirawat);
                setText('resInstruksi', res.instruksi_edukasi);
                setText('resPulang', res.cara_pulang);

                const diagnosisItems = findArrayDeep(data, [
                    'diagnosis_akhir',
                    'diagnosis',
                    'diagnoses',
                    'icd10',
                ]);

                const tindakanItems = findArrayDeep(data, [
                    'tindakan_medis',
                    'tindakan',
                    'tindakans',
                    'icd9',
                ]);

                renderList('resDiagnosis', diagnosisItems, 'nama');
                renderList('resTindakan', tindakanItems, 'nama');
            }

            function findResumeObjectDeep(payload) {
                if (!payload || typeof payload !== 'object') {
                    return {};
                }

                const found = deepFindObject(payload, isResumeObject);

                return found || {};
            }

            function deepFindObject(value, predicate, visited = new WeakSet()) {
                if (!value || typeof value !== 'object') {
                    return null;
                }

                if (visited.has(value)) {
                    return null;
                }

                visited.add(value);

                if (!Array.isArray(value) && predicate(value)) {
                    return value;
                }

                if (Array.isArray(value)) {
                    for (const item of value) {
                        const found = deepFindObject(item, predicate, visited);

                        if (found) {
                            return found;
                        }
                    }

                    return null;
                }

                /*
                |--------------------------------------------------------------------------
                | Prioritaskan key yang paling mungkin menyimpan data klinis Resume
                |--------------------------------------------------------------------------
                */
                const priorityKeys = [
                    'resume_medis',
                    'resume',
                    'resume_data',
                    'resumeData',
                    'resume_medis_baru',
                    'resume_baru',
                    'data_resume',
                    'data_resume_medis',
                    'data',
                    'data_baru',
                    'data_koreksi',
                    'dokumen',
                    'dokumen_baru',
                    'dokumen_koreksi',
                ];

                for (const key of priorityKeys) {
                    if (Object.prototype.hasOwnProperty.call(value, key)) {
                        const found = deepFindObject(value[key], predicate, visited);

                        if (found) {
                            return found;
                        }
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Fallback: cari ke semua object lain
                |--------------------------------------------------------------------------
                */
                for (const key of Object.keys(value)) {
                    if (priorityKeys.includes(key)) {
                        continue;
                    }

                    const found = deepFindObject(value[key], predicate, visited);

                    if (found) {
                        return found;
                    }
                }

                return null;
            }

            function isResumeObject(value) {
                if (!value || typeof value !== 'object' || Array.isArray(value)) {
                    return false;
                }

                const resumeKeys = [
                    'indikasi_dirawat',
                    'diagnosa_masuk',
                    'ringkasan_riwayat_penyakit',
                    'pemeriksaan_fisik',
                    'lab_usg_ekg_ctg',
                    'alergi',
                    'diet',
                    'terapi_selama_dirawat',
                    'instruksi_edukasi',
                    'cara_pulang',
                ];

                return resumeKeys.some(key => Object.prototype.hasOwnProperty.call(value, key));
            }

            function findArrayDeep(payload, possibleKeys) {
                const found = deepFindArrayByKeys(payload, possibleKeys);

                return Array.isArray(found) ? found : [];
            }

            function deepFindArrayByKeys(value, possibleKeys, visited = new WeakSet()) {
                if (!value || typeof value !== 'object') {
                    return null;
                }

                if (visited.has(value)) {
                    return null;
                }

                visited.add(value);

                if (!Array.isArray(value)) {
                    for (const key of possibleKeys) {
                        if (
                            Object.prototype.hasOwnProperty.call(value, key)
                            && Array.isArray(value[key])
                        ) {
                            return value[key];
                        }
                    }
                }

                if (Array.isArray(value)) {
                    for (const item of value) {
                        const found = deepFindArrayByKeys(item, possibleKeys, visited);

                        if (found) {
                            return found;
                        }
                    }

                    return null;
                }

                for (const key of Object.keys(value)) {
                    const found = deepFindArrayByKeys(value[key], possibleKeys, visited);

                    if (found) {
                        return found;
                    }
                }

                return null;
            }

            function renderList(elementId, items, nameKey) {
                const list = document.getElementById(elementId);
                list.innerHTML = '';

                if (!Array.isArray(items) || !items.length) {
                    list.innerHTML = '<li class="list-none text-gray-500 italic text-xs">Tidak ada data</li>';
                    return;
                }

                items.forEach(item => {
                    const li = document.createElement('li');

                    if (typeof item === 'string') {
                        li.innerHTML = escapeHtml(item);
                    } else {
                        const kode =
                            item.kode
                            || item.kode_diagnosis
                            || item.kode_tindakan
                            || item.code
                            || '-';

                        const nama =
                            item[nameKey]
                            || item.nama
                            || item.nama_diagnosis
                            || item.nama_tindakan
                            || item.name
                            || item.deskripsi
                            || '-';

                        li.innerHTML = `<b>${escapeHtml(kode)}</b> - ${escapeHtml(nama)}`;
                    }

                    list.appendChild(li);
                });
            }




            function renderCppts(payloads) {
                const cpptDiv = document.getElementById('cpptContainer');
                cpptDiv.innerHTML = '';

                payloads.forEach(({ meta, data }) => {
                    const c = data.cppt || {};
                    const waktu = c.waktu_catatan
                        ? new Date(c.waktu_catatan).toLocaleString('id-ID')
                        : '-';

                    const badgeJenis = meta.is_koreksi
                        ? '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">CPPT Koreksi</span>'
                        : '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200">CPPT Asli</span>';

                    const badgeAktif = meta.is_aktif
                        ? '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200">Aktif</span>'
                        : '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-50 text-yellow-700 border border-yellow-200">Riwayat</span>';

                    cpptDiv.innerHTML += `
                        <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm">
                            <div class="border-b border-gray-100 pb-2 mb-3">
                                <div class="flex flex-wrap gap-2 mb-2">
                                    ${badgeJenis}
                                    ${badgeAktif}
                                </div>

                                <p class="text-xs text-gray-500 font-bold">${escapeHtml(waktu)}</p>
                                <p class="text-xs text-gray-500">Pembuat: ${escapeHtml(meta.pembuat || '-')}</p>
                                <p class="text-xs text-gray-500">Index Blockchain: ${escapeHtml(String(meta.blockchain_cppt_index ?? '-'))}</p>
                            </div>

                            <p class="text-sm mb-1"><strong>S:</strong> ${escapeHtml(c.subjektif || '-')}</p>
                            <p class="text-sm mb-1"><strong>O:</strong> ${escapeHtml(c.objektif || '-')}</p>
                            <p class="text-sm mb-1"><strong>A:</strong> ${escapeHtml(c.asesmen || '-')}</p>
                            <p class="text-sm mb-1"><strong>P:</strong> ${escapeHtml(c.plan || '-')}</p>

                            ${c.instruksi ? `
                                <p class="text-xs mt-2 bg-yellow-50 text-yellow-800 p-2 rounded">
                                    <b>Instruksi:</b> ${escapeHtml(c.instruksi)}
                                </p>
                            ` : ''}

                            <div class="mt-3 pt-3 border-t border-gray-100 space-y-1 font-mono text-[11px] text-gray-500">
                                <p><span class="font-sans font-semibold">CID IPFS Database:</span> ${escapeHtml(meta.cid_ipfs || '-')}</p>
                                <p><span class="font-sans font-semibold">CID IPFS Smart Contract:</span> ${escapeHtml(meta.cid_ipfs_blockchain || '-')}</p>
                                <p><span class="font-sans font-semibold">Tx Submit Perawat:</span> ${escapeHtml(meta.tx_hash_perawat || '-')}</p>
                                <p><span class="font-sans font-semibold">Tx Verifikasi DPJP:</span> ${escapeHtml(meta.tx_hash_verif_dpjp || '-')}</p>
                                <p><span class="font-sans font-semibold">Wallet Perawat:</span> ${escapeHtml(meta.wallet_address_perawat || '-')}</p>
                                <p><span class="font-sans font-semibold">Wallet DPJP:</span> ${escapeHtml(meta.wallet_address_dpjp || '-')}</p>
                            </div>
                        </div>
                    `;
                });
            }

            async function eksekusiPemusnahanArsip() {
                const alasanInput = document.getElementById('alasanPemusnahan');
                const btn = document.getElementById('btnKonfirmasiPemusnahan');

                const alasan = alasanInput ? alasanInput.value.trim() : '';

                if (!IS_KRM) {
                    showErrorModal('Pemusnahan arsip hanya dapat dilakukan oleh Kepala Rekam Medis.');
                    return;
                }

                if (PEMUSNAHAN_SUDAH_ADA) {
                    showErrorModal('Arsip ini sudah pernah dimusnahkan.');
                    return;
                }

                if (alasan.length < 10) {
                    showErrorModal('Alasan pemusnahan wajib diisi minimal 10 karakter.');
                    return;
                }

                if (btn) {
                    btn.disabled = true;
                }

                closeModal('modalPemusnahanArsip');

                try {
                    const blockchain = await getSignedContract();

                    if (!blockchain) {
                        if (btn) {
                            btn.disabled = false;
                        }
                        return;
                    }

                    showLoadingAction('Konfirmasi Pemusnahan Arsip', 'Mohon setujui transaksi musnahkanArsip() di MetaMask...');

                    const tx = await blockchain.contract.musnahkanArsip(
                        NO_REGISTRASI,
                        alasan
                    );

                    showLoadingAction('Menunggu Konfirmasi Jaringan', 'Transaksi pemusnahan arsip sedang diproses oleh blockchain...');

                    const receipt = await tx.wait();

                    showLoadingAction('Sinkronisasi Database', 'Menyimpan bukti pemusnahan dan mengosongkan isi klinis rekam medis...');

                    await simpanPemusnahanKeBackend({
                        alasan: alasan,
                        tx_hash_pemusnahan: receipt.hash || tx.hash,
                        wallet_krm: blockchain.walletAddress,
                    });

                    window.location.reload();
                } catch (error) {
                    if (btn) {
                        btn.disabled = false;
                    }

                    handleBlockchainError(error);
                }
            }

            async function simpanPemusnahanKeBackend(payload) {
                const response = await fetch(PEMUSNAHAN_STORE_URL, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Transaksi blockchain berhasil, tetapi pemusnahan gagal disimpan ke database.');
                }

                return data.data;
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
                    errorMsg = 'Transaksi dibatalkan oleh Anda melalui MetaMask.';
                }

                showErrorModal(errorMsg);
            }

            function setText(id, value) {
                document.getElementById(id).innerText = value || '-';
            }

            function escapeHtml(value) {
                return String(value ?? '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }
        </script>
    @endpush

</x-layouts.app>