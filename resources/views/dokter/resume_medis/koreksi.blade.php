<x-layouts.app title="Koreksi Resume Medis">

    @php
        $pendaftaran = $pendaftaran ?? $resume->pendaftaran;
        $statusBlockchain = $pendaftaran->rekamMedisBlockchain?->status_blockchain;

        $selectedDiagnosesPayload = $resume->diagnosis
            ->map(fn ($diag) => [
                'id' => (string) $diag->id_diagnosis,
                'code' => $diag->kode,
                'name' => $diag->nama_diagnosis,
            ])
            ->values()
            ->toArray();

        $selectedTindakansPayload = $resume->tindakan
            ->map(fn ($tindak) => [
                'id' => (string) $tindak->id_tindakan,
                'code' => $tindak->kode,
                'name' => $tindak->nama_tindakan,
            ])
            ->values()
            ->toArray();
    @endphp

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

    <div class="w-full space-y-6">

        <x-ui.card title="Informasi Resume Medis Asal">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                <div>
                    <p class="text-gray-500">Pasien</p>
                    <p class="font-semibold text-gray-800">
                        {{ $pendaftaran->pasien->nama_lengkap ?? '-' }}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        RM: {{ $pendaftaran->pasien->no_rm ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-gray-500">No. Registrasi</p>
                    <p class="font-mono font-semibold text-gray-800">
                        {{ $pendaftaran->no_registrasi }}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        Status Blockchain:
                        <span class="font-semibold uppercase">
                            {{ $statusBlockchain ?? 'ACTIVE' }}
                        </span>
                    </p>
                </div>

                <div>
                    <p class="text-gray-500">CID IPFS Resume Asal</p>
                    <p class="font-mono text-xs break-all text-gray-700">
                        {{ $resume->cid_ipfs ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-gray-500">Tx Hash Resume Asal</p>
                    <p class="font-mono text-xs break-all text-gray-700">
                        {{ $resume->tx_hash ?? '-' }}
                    </p>
                </div>
            </div>

            <div class="mt-5 p-4 bg-yellow-50 text-yellow-800 rounded-lg border border-yellow-200 text-sm leading-relaxed">
                Koreksi Resume Medis akan membuat dokumen Resume baru di IPFS dan mencatat transaksi koreksi ke blockchain.
                Resume lama tetap disimpan sebagai riwayat audit dan tidak dihapus.
                @if($statusBlockchain === 'pending_krm')
                    Karena dokumen sudah pernah divalidasi Kepala Ruangan, koreksi ini akan mengembalikan status validasi ke tahap aktif sehingga validasi Kepala Ruangan perlu dilakukan ulang.
                @endif
            </div>
        </x-ui.card>

        <x-ui.card
            title="Form Koreksi Resume Medis"
            description="Ubah data Resume Medis yang perlu dikoreksi. Data lama tetap menjadi riwayat."
        >
            <form
                id="formKoreksiResumeMedis"
                action="{{ route('dokter.resume-medis.koreksi.store', $resume->id_resume) }}"
                method="POST"
                class="space-y-6"
            >
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-5">
                        <div>
                            <label for="indikasi_dirawat" class="block text-sm font-medium text-gray-700 mb-1">
                                Indikasi Dirawat
                            </label>
                            <textarea
                                id="indikasi_dirawat"
                                name="indikasi_dirawat"
                                rows="3"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                            >{{ old('indikasi_dirawat', $resume->indikasi_dirawat) }}</textarea>
                        </div>

                        <div>
                            <label for="diagnosa_masuk" class="block text-sm font-medium text-gray-700 mb-1">
                                Diagnosa Masuk
                            </label>
                            <textarea
                                id="diagnosa_masuk"
                                name="diagnosa_masuk"
                                rows="3"
                                class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >{{ old('diagnosa_masuk', $resume->diagnosa_masuk) }}</textarea>
                        </div>

                        <div>
                            <label for="ringkasan_riwayat_penyakit" class="block text-sm font-medium text-gray-700 mb-1">
                                Ringkasan Riwayat Penyakit
                            </label>
                            <textarea
                                id="ringkasan_riwayat_penyakit"
                                name="ringkasan_riwayat_penyakit"
                                rows="4"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                            >{{ old('ringkasan_riwayat_penyakit', $resume->ringkasan_riwayat_penyakit) }}</textarea>
                        </div>

                        <div>
                            <label for="pemeriksaan_fisik" class="block text-sm font-medium text-gray-700 mb-1">
                                Pemeriksaan Fisik
                            </label>
                            <textarea
                                id="pemeriksaan_fisik"
                                name="pemeriksaan_fisik"
                                rows="4"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                            >{{ old('pemeriksaan_fisik', $resume->pemeriksaan_fisik) }}</textarea>
                        </div>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label for="lab_usg_ekg_ctg" class="block text-sm font-medium text-gray-700 mb-1">
                                Hasil Lab / USG / EKG
                            </label>
                            <textarea
                                id="lab_usg_ekg_ctg"
                                name="lab_usg_ekg_ctg"
                                rows="3"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                            >{{ old('lab_usg_ekg_ctg', $resume->lab_usg_ekg_ctg) }}</textarea>
                        </div>

                        <div>
                            <label for="alergi" class="block text-sm font-medium text-gray-700 mb-1">
                                Riwayat Alergi
                            </label>
                            <textarea
                                id="alergi"
                                name="alergi"
                                rows="3"
                                class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >{{ old('alergi', $resume->alergi) }}</textarea>
                        </div>

                        <div>
                            <label for="diet" class="block text-sm font-medium text-gray-700 mb-1">
                                Diet / Nutrisi
                            </label>
                            <textarea
                                id="diet"
                                name="diet"
                                rows="3"
                                class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >{{ old('diet', $resume->diet) }}</textarea>
                        </div>

                        <div>
                            <label for="terapi_selama_dirawat" class="block text-sm font-medium text-gray-700 mb-1">
                                Terapi Selama Dirawat
                            </label>
                            <textarea
                                id="terapi_selama_dirawat"
                                name="terapi_selama_dirawat"
                                rows="4"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                            >{{ old('terapi_selama_dirawat', $resume->terapi_selama_dirawat) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="space-y-5">
                    <div>
                        <label for="instruksi_edukasi" class="block text-sm font-medium text-gray-700 mb-1">
                            Instruksi / Edukasi Saat Pulang
                        </label>
                        <textarea
                            id="instruksi_edukasi"
                            name="instruksi_edukasi"
                            rows="3"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                        >{{ old('instruksi_edukasi', $resume->instruksi_edukasi) }}</textarea>
                    </div>

                    <div class="w-full md:w-1/3">
                        <label for="cara_pulang" class="block text-sm font-medium text-gray-700 mb-1">
                            Cara Pulang
                        </label>
                        <select
                            id="cara_pulang"
                            name="cara_pulang"
                            required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                        >
                            <option value="">-- Pilih Cara Pulang --</option>
                            @foreach(['Sembuh', 'Membaik', 'Pulang atas permintaan sendiri', 'Pindah rumah sakit', 'Meninggal'] as $cara)
                                <option value="{{ $cara }}" @selected(old('cara_pulang', $resume->cara_pulang) === $cara)>
                                    {{ $cara }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <hr class="border-gray-200 my-8">

                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="block text-sm font-medium text-gray-700">
                            Diagnosis Akhir (ICD-10)
                        </label>

                        <x-ui.button
                            type="button"
                            variant="secondary"
                            onclick="openSelectModal('modalDiagnosis', 'searchDiagnosis')"
                            class="py-1.5 text-xs"
                        >
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 4v16m8-8H4"></path>
                            </svg>
                            Tambah Diagnosis
                        </x-ui.button>
                    </div>

                    <div class="border border-gray-200 rounded-lg bg-gray-50 p-4">
                        <div id="selectedDiagnosisContainer" class="space-y-2">
                            <p id="emptyDiagnosisMsg" class="text-sm text-gray-500 italic">
                                Belum ada diagnosis yang dipilih.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="space-y-3 mt-6">
                    <div class="flex items-center justify-between">
                        <label class="block text-sm font-medium text-gray-700">
                            Tindakan Medis (ICD-9)
                        </label>

                        <x-ui.button
                            type="button"
                            variant="secondary"
                            onclick="openSelectModal('modalTindakan', 'searchTindakan')"
                            class="py-1.5 text-xs"
                        >
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 4v16m8-8H4"></path>
                            </svg>
                            Tambah Tindakan
                        </x-ui.button>
                    </div>

                    <div class="border border-gray-200 rounded-lg bg-gray-50 p-4">
                        <div id="selectedTindakanContainer" class="space-y-2">
                            <p id="emptyTindakanMsg" class="text-sm text-gray-500 italic">
                                Belum ada tindakan yang dipilih.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end space-x-3 pt-6 mt-6 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('dokter.resume-medis.index') }}" variant="secondary">
                        Batal
                    </x-ui.button>

                    <x-ui.button type="submit" variant="primary" id="btnSubmitKoreksiResume">
                        Simpan Koreksi Resume
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

    <x-ui.modal id="modalDiagnosis" title="Pilih Diagnosis (ICD-10)">
        <div class="mb-4 relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
            </div>

            <input
                type="text"
                id="searchDiagnosis"
                onkeyup="filterList('searchDiagnosis', 'listDiagnosis', 'item-diagnosis', 'noResultDiagnosis')"
                placeholder="Ketik kode atau nama diagnosis..."
                class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 outline-none text-sm transition-colors"
            >
        </div>

        <div class="border border-gray-200 rounded-lg overflow-hidden">
            <ul id="listDiagnosis" class="max-h-60 overflow-y-auto divide-y divide-gray-100 bg-white">
                @forelse($diagnoses as $diag)
                    <li
                        class="item-diagnosis p-3 hover:bg-blue-50 cursor-pointer transition-colors group flex items-center justify-between select-diagnosis-item"
                        data-id="{{ $diag->id_diagnosis }}"
                        data-code="{{ $diag->kode }}"
                        data-name="{{ $diag->nama_diagnosis }}"
                    >
                        <div>
                            <div class="font-bold text-gray-800 group-hover:text-blue-700 text-sm transition-colors">
                                {{ $diag->kode }} - {{ $diag->nama_diagnosis }}
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="p-6 text-center text-gray-500 text-sm">
                        Tidak ada data diagnosis master.
                    </li>
                @endforelse

                <li id="noResultDiagnosis" class="p-6 text-center text-gray-500 text-sm hidden">
                    Diagnosis tidak ditemukan.
                </li>
            </ul>
        </div>
    </x-ui.modal>

    <x-ui.modal id="modalTindakan" title="Pilih Tindakan (ICD-9)">
        <div class="mb-4 relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
            </div>

            <input
                type="text"
                id="searchTindakan"
                onkeyup="filterList('searchTindakan', 'listTindakan', 'item-tindakan', 'noResultTindakan')"
                placeholder="Ketik kode atau nama tindakan..."
                class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 outline-none text-sm transition-colors"
            >
        </div>

        <div class="border border-gray-200 rounded-lg overflow-hidden">
            <ul id="listTindakan" class="max-h-60 overflow-y-auto divide-y divide-gray-100 bg-white">
                @forelse($tindakans as $tindak)
                    <li
                        class="item-tindakan p-3 hover:bg-blue-50 cursor-pointer transition-colors group flex items-center justify-between select-tindakan-item"
                        data-id="{{ $tindak->id_tindakan }}"
                        data-code="{{ $tindak->kode }}"
                        data-name="{{ $tindak->nama_tindakan }}"
                    >
                        <div>
                            <div class="font-bold text-gray-800 group-hover:text-blue-700 text-sm transition-colors">
                                {{ $tindak->kode }} - {{ $tindak->nama_tindakan }}
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="p-6 text-center text-gray-500 text-sm">
                        Tidak ada data tindakan master.
                    </li>
                @endforelse

                <li id="noResultTindakan" class="p-6 text-center text-gray-500 text-sm hidden">
                    Tindakan tidak ditemukan.
                </li>
            </ul>
        </div>
    </x-ui.modal>

    <div id="modalLoading" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900 bg-opacity-70 backdrop-blur-sm">
        <div class="bg-white p-8 rounded-xl shadow-2xl text-center flex flex-col items-center max-w-sm w-full mx-4">
            <svg class="animate-spin h-12 w-12 text-blue-600 mb-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor"
                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>

            <h3 class="text-lg font-bold text-gray-900 mb-2" id="loadingTitle">
                Memproses Koreksi Resume Medis
            </h3>

            <p class="text-sm text-gray-500 leading-relaxed" id="loadingDesc">
                Mohon tunggu sebentar...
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
                    Dompet MetaMask yang sedang aktif tidak sesuai dengan wallet address yang terdaftar pada akun Anda.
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
            Harap buka MetaMask, ganti ke akun DPJP yang benar, lalu coba simpan koreksi Resume Medis kembali.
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
            let selectedDiagnoses = [];
            let selectedTindakans = [];

            const INITIAL_DIAGNOSES = @json($selectedDiagnosesPayload);
            const INITIAL_TINDAKANS = @json($selectedTindakansPayload);

            const CONTRACT_ADDRESS = "{{ env('SMART_CONTRACT_ADDRESS') }}";
            const NO_REGISTRASI = "{{ $pendaftaran->no_registrasi }}";
            const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            const REGISTERED_WALLET = "{{ Auth::user()->wallet_address ? strtolower(Auth::user()->wallet_address) : '' }}";

            const RESUME_KOREKSI_PREPARE_IPFS_URL = "{{ route('dokter.resume-medis.koreksi.prepare-ipfs', $resume->id_resume) }}";
            const RESUME_KOREKSI_STORE_URL = "{{ route('dokter.resume-medis.koreksi.store', $resume->id_resume) }}";
            const RESUME_INDEX_URL = "{{ route('dokter.resume-medis.index') }}";

            const formKoreksiResumeMedis = document.getElementById('formKoreksiResumeMedis');
            const btnSubmitKoreksiResume = document.getElementById('btnSubmitKoreksiResume');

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
                    showErrorModal('Akun Anda belum memiliki Wallet Address yang terdaftar. Hubungi Admin.');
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
                    showErrorModal('Gagal memuat ABI Smart Contract. Pastikan file RekamMedis.json tersedia di public/contracts.');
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
                    errorMsg = 'Transaksi dibatalkan oleh Anda melalui MetaMask.';
                }

                showErrorModal(errorMsg);
            }

            function pastikanTransaksiBlockchainBerhasil(receipt) {
                if (!receipt || Number(receipt.status) !== 1) {
                    throw new Error('Transaksi blockchain gagal. Koreksi Resume Medis tidak disimpan ke database.');
                }
            }

            async function prepareKoreksiResumeIpfs(walletAddress) {
                const formData = new FormData(formKoreksiResumeMedis);
                formData.append('wallet_address_dpjp', walletAddress);

                const response = await fetch(RESUME_KOREKSI_PREPARE_IPFS_URL, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Gagal upload koreksi Resume Medis ke IPFS.');
                }

                if (!data.data || !data.data.cid_ipfs) {
                    throw new Error('CID IPFS koreksi Resume Medis tidak ditemukan. Data tidak disimpan.');
                }

                return data.data;
            }

            async function simpanKoreksiResumeFinalKeBackend(payload) {
                const formData = new FormData(formKoreksiResumeMedis);

                formData.append('cid_ipfs', payload.cid_ipfs);
                formData.append('tx_hash', payload.tx_hash);
                formData.append('wallet_address_dpjp', payload.wallet_address_dpjp);

                const response = await fetch(RESUME_KOREKSI_STORE_URL, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Gagal menyimpan koreksi Resume Medis ke database.');
                }

                return data.data;
            }

            formKoreksiResumeMedis.addEventListener('submit', async function (event) {
                event.preventDefault();

                if (!window.ethereum) {
                    showErrorModal('MetaMask tidak terdeteksi di browser Anda.');
                    return;
                }

                btnSubmitKoreksiResume.disabled = true;

                try {
                    showLoading('Menghubungkan MetaMask', 'Memverifikasi identitas wallet DPJP...');

                    const provider = new ethers.BrowserProvider(window.ethereum);
                    const signer = await provider.getSigner();
                    const walletAddress = await signer.getAddress();

                    const isWalletValid = await validateWalletIdentity(walletAddress);
                    if (!isWalletValid) {
                        btnSubmitKoreksiResume.disabled = false;
                        return;
                    }

                    const abi = await fetchContractABI();
                    if (!abi) {
                        btnSubmitKoreksiResume.disabled = false;
                        return;
                    }

                    const contract = new ethers.Contract(CONTRACT_ADDRESS, abi, signer);

                    showLoading(
                        'Langkah 1/3: Upload Koreksi Resume ke IPFS',
                        'Sistem sedang membuat CID IPFS baru untuk dokumen koreksi.'
                    );

                    const preparedData = await prepareKoreksiResumeIpfs(walletAddress);

                    const noRegistrasi = preparedData.no_registrasi || NO_REGISTRASI;

                    if (!noRegistrasi) {
                        throw new Error('Nomor registrasi tidak ditemukan. Transaksi blockchain tidak dapat diproses.');
                    }

                    showLoading(
                        'Langkah 2/3: Konfirmasi Blockchain',
                        'Mohon setujui transaksi koreksiResume() di MetaMask...'
                    );

                    const tx = await contract.koreksiResume(
                        noRegistrasi,
                        preparedData.cid_ipfs
                    );

                    showLoading(
                        'Menunggu Konfirmasi Jaringan',
                        'Transaksi koreksi Resume Medis sedang diproses oleh blockchain...'
                    );

                    const receipt = await tx.wait();

                    pastikanTransaksiBlockchainBerhasil(receipt);

                    showLoading(
                        'Langkah 3/3: Simpan Koreksi ke Database',
                        'Menyimpan koreksi Resume Medis setelah transaksi blockchain dikonfirmasi...'
                    );

                    await simpanKoreksiResumeFinalKeBackend({
                        cid_ipfs: preparedData.cid_ipfs,
                        tx_hash: receipt.hash || tx.hash,
                        wallet_address_dpjp: walletAddress,
                    });

                    window.location.href = RESUME_INDEX_URL;
                } catch (error) {
                    btnSubmitKoreksiResume.disabled = false;
                    handleBlockchainError(error);
                }
            });

            function openSelectModal(modalId, searchInputId) {
                const modal = document.getElementById(modalId);
                const searchInput = document.getElementById(searchInputId);

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';

                searchInput.value = '';
                searchInput.dispatchEvent(new Event('keyup'));

                setTimeout(() => searchInput.focus(), 100);
            }

            function filterList(inputId, listContainerId, itemClassName, noResultId) {
                const input = document.getElementById(inputId);
                const filter = input.value.toLowerCase();
                const ul = document.getElementById(listContainerId);
                const li = ul.getElementsByClassName(itemClassName);
                let hasVisibleItem = false;

                for (let i = 0; i < li.length; i++) {
                    const txtValue = li[i].textContent || li[i].innerText;

                    if (txtValue.toLowerCase().indexOf(filter) > -1) {
                        li[i].style.display = 'flex';
                        hasVisibleItem = true;
                    } else {
                        li[i].style.display = 'none';
                    }
                }

                const noResultEl = document.getElementById(noResultId);

                if (noResultEl) {
                    noResultEl.style.display = hasVisibleItem ? 'none' : 'block';
                }
            }

            function addToList(type, id, code, name) {
                id = String(id);

                const arrayState = type === 'Diagnosis' ? selectedDiagnoses : selectedTindakans;
                const containerId = type === 'Diagnosis' ? 'selectedDiagnosisContainer' : 'selectedTindakanContainer';
                const emptyMsgId = type === 'Diagnosis' ? 'emptyDiagnosisMsg' : 'emptyTindakanMsg';
                const inputName = type === 'Diagnosis' ? 'diagnosis_ids[]' : 'tindakan_ids[]';

                if (arrayState.includes(id)) {
                    alert(type + ' ini sudah dipilih.');
                    return;
                }

                arrayState.push(id);

                const emptyMsg = document.getElementById(emptyMsgId);

                if (emptyMsg) {
                    emptyMsg.style.display = 'none';
                }

                const wrapper = document.createElement('div');
                wrapper.className = 'flex items-center justify-between p-3 bg-white border border-gray-200 rounded-lg shadow-sm';
                wrapper.id = `item_${type}_${id}`;

                wrapper.innerHTML = `
                    <div class="flex items-center">
                        <span class="inline-block px-2 py-1 text-xs font-semibold text-blue-800 bg-blue-100 rounded mr-3">${escapeHtml(code)}</span>
                        <span class="text-sm text-gray-700">${escapeHtml(name)}</span>
                    </div>
                    <input type="hidden" name="${inputName}" value="${escapeHtml(id)}">
                    <button type="button" onclick="removeFromList('${type}', '${escapeHtml(id)}')" class="text-red-500 hover:text-red-700 focus:outline-none p-1 bg-red-50 hover:bg-red-100 rounded transition-colors" title="Hapus">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                    </button>
                `;

                document.getElementById(containerId).appendChild(wrapper);

                const modalId = type === 'Diagnosis' ? 'modalDiagnosis' : 'modalTindakan';
                closeModal(modalId);
            }

            function removeFromList(type, id) {
                id = String(id);

                const arrayState = type === 'Diagnosis' ? selectedDiagnoses : selectedTindakans;
                const emptyMsgId = type === 'Diagnosis' ? 'emptyDiagnosisMsg' : 'emptyTindakanMsg';

                const index = arrayState.indexOf(id);

                if (index > -1) {
                    arrayState.splice(index, 1);
                }

                const elementToRemove = document.getElementById(`item_${type}_${id}`);

                if (elementToRemove) {
                    elementToRemove.remove();
                }

                if (arrayState.length === 0) {
                    const emptyMsg = document.getElementById(emptyMsgId);

                    if (emptyMsg) {
                        emptyMsg.style.display = 'block';
                    }
                }
            }

            function escapeHtml(value) {
                return String(value)
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }

            function preloadSelectedItems() {
                INITIAL_DIAGNOSES.forEach(function (item) {
                    addToList('Diagnosis', item.id, item.code, item.name);
                });

                INITIAL_TINDAKANS.forEach(function (item) {
                    addToList('Tindakan', item.id, item.code, item.name);
                });
            }

            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('.select-diagnosis-item').forEach(function (item) {
                    item.addEventListener('click', function () {
                        addToList(
                            'Diagnosis',
                            this.dataset.id,
                            this.dataset.code,
                            this.dataset.name
                        );
                    });
                });

                document.querySelectorAll('.select-tindakan-item').forEach(function (item) {
                    item.addEventListener('click', function () {
                        addToList(
                            'Tindakan',
                            this.dataset.id,
                            this.dataset.code,
                            this.dataset.name
                        );
                    });
                });

                preloadSelectedItems();
            });
        </script>
    @endpush
</x-layouts.app>