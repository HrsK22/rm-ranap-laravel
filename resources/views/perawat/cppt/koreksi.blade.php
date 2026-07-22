<x-layouts.app title="Koreksi CPPT">
    @php
        $pendaftaran = $pendaftaran ?? $cppt->pendaftaran;
    @endphp

    <div class="w-full">
        <x-ui.card
            title="Form Koreksi CPPT"
            description="Pasien: {{ $pendaftaran->pasien->nama_lengkap }} (RM: {{ $pendaftaran->pasien->no_rm }})"
        >
            <div class="mb-6 p-4 bg-yellow-50 border border-yellow-200 rounded-lg text-sm text-yellow-800">
                <p class="font-semibold mb-1">Perhatian</p>
                <p>
                    Koreksi CPPT tidak akan menghapus atau menimpa CPPT lama. Sistem akan membuat dokumen CPPT baru,
                    mengunggahnya ke IPFS, mencatat transaksi koreksi di blockchain, dan CPPT koreksi harus diverifikasi ulang oleh DPJP.
                </p>
            </div>

            <div class="mb-6 p-4 bg-gray-50 border border-gray-200 rounded-lg">
                <h3 class="text-sm font-bold text-gray-800 mb-3">Data CPPT Asal</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-gray-500">Tanggal/Jam Catatan</p>
                        <p class="font-medium text-gray-800">
                            {{ $cppt->waktu_catatan?->format('d/m/Y H:i') }} WIB
                        </p>
                    </div>

                    <div>
                        <p class="text-gray-500">Pembuat</p>
                        <p class="font-medium text-gray-800">
                            {{ $cppt->pembuat->nama_lengkap ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-gray-500">CID IPFS Asal</p>
                        <p class="font-mono text-xs break-all text-gray-700">
                            {{ $cppt->cid_ipfs ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-gray-500">Index Blockchain Asal</p>
                        <p class="font-mono text-xs text-gray-700">
                            {{ $cppt->blockchain_cppt_index ?? '-' }}
                        </p>
                    </div>
                </div>
            </div>

            <form
                id="formKoreksiCppt"
                action="{{ route('perawat.cppt.koreksi.store', $cppt->id_cppt) }}"
                method="POST"
                class="space-y-6"
            >
                @csrf

                <div class="w-full md:w-1/3">
                    <x-forms.input
                        type="datetime-local"
                        name="waktu_catatan"
                        label="Waktu Pemeriksaan"
                        value="{{ old('waktu_catatan', $cppt->waktu_catatan?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}"
                        required
                    />
                </div>

                <hr class="border-gray-100">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.textarea
                        name="subjektif"
                        label="Subjektif (S)"
                        rows="4"
                        placeholder="Keluhan pasien saat ini..."
                        value="{{ old('subjektif', $cppt->subjektif) }}"
                    />

                    <x-forms.textarea
                        name="objektif"
                        label="Objektif (O)"
                        rows="4"
                        placeholder="Hasil pemeriksaan fisik, vital sign..."
                        value="{{ old('objektif', $cppt->objektif) }}"
                    />

                    <x-forms.textarea
                        name="asesmen"
                        label="Asesmen (A)"
                        rows="4"
                        placeholder="Diagnosis atau masalah medis saat ini..."
                        value="{{ old('asesmen', $cppt->asesmen) }}"
                    />

                    <x-forms.textarea
                        name="plan"
                        label="Plan (P)"
                        rows="4"
                        placeholder="Rencana tindakan, terapi, diet..."
                        value="{{ old('plan', $cppt->plan) }}"
                    />
                </div>

                <div class="mt-4">
                    <x-forms.textarea
                        name="instruksi"
                        label="Instruksi (Opsional)"
                        rows="3"
                        placeholder="Instruksi khusus kepada perawat/tenaga medis lain..."
                        value="{{ old('instruksi', $cppt->instruksi) }}"
                    />
                </div>

                <div class="flex justify-end space-x-3 pt-6 mt-6 border-t border-gray-100">
                    <x-ui.button
                        as="a"
                        href="{{ route('perawat.cppt.show', $pendaftaran->id_pendaftaran) }}"
                        variant="secondary"
                    >
                        Batal
                    </x-ui.button>

                    <x-ui.button type="submit" variant="primary" id="btnSubmitKoreksiCppt">
                        Simpan Koreksi CPPT
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

    <!-- Modal Loading -->
    <div id="modalLoading" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900 bg-opacity-70 backdrop-blur-sm">
        <div class="bg-white p-8 rounded-xl shadow-2xl text-center flex flex-col items-center max-w-sm w-full mx-4">
            <svg class="animate-spin h-12 w-12 text-blue-600 mb-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <h3 class="text-lg font-bold text-gray-900 mb-2" id="loadingTitle">Memproses Koreksi CPPT</h3>
            <p class="text-sm text-gray-500 leading-relaxed" id="loadingDesc">Mohon tunggu sebentar...</p>
        </div>
    </div>

    <!-- Modal Wallet Tidak Cocok -->
    <x-ui.modal id="modalWalletMismatch" title="Akses Ditolak: Identitas Tidak Cocok">
        <div class="flex items-start space-x-4 mb-4">
            <div class="shrink-0">
                <svg class="h-8 w-8 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div>
                <h4 class="text-base font-semibold text-gray-900 mb-1">Keamanan Sistem Diaktifkan</h4>
                <p class="text-sm text-gray-600">
                    Dompet MetaMask yang sedang aktif tidak sesuai dengan wallet address yang terdaftar pada akun Anda.
                </p>
            </div>
        </div>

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

        <p class="text-sm text-gray-600 mt-4">
            Harap buka MetaMask, ganti ke akun yang benar, lalu coba simpan koreksi CPPT kembali.
        </p>

        <x-slot name="footer">
            <x-ui.button type="button" variant="secondary" onclick="closeModal('modalWalletMismatch')">
                Mengerti
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

    <!-- Modal Error -->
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
            const CPPT_INDEX_ASAL_RAW = @json($cppt->blockchain_cppt_index);
            const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            const REGISTERED_WALLET = "{{ Auth::user()->wallet_address ? strtolower(Auth::user()->wallet_address) : '' }}";

            const CPPT_KOREKSI_PREPARE_IPFS_URL = "{{ route('perawat.cppt.koreksi.prepare-ipfs', $cppt->id_cppt) }}";
            const CPPT_KOREKSI_STORE_URL = "{{ route('perawat.cppt.koreksi.store', $cppt->id_cppt) }}";
            const CPPT_SHOW_URL = "{{ route('perawat.cppt.show', $pendaftaran->id_pendaftaran) }}";

            const formKoreksiCppt = document.getElementById('formKoreksiCppt');
            const btnSubmitKoreksiCppt = document.getElementById('btnSubmitKoreksiCppt');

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
                document.getElementById(id).classList.remove('hidden');
                document.getElementById(id).classList.add('flex');
                document.body.style.overflow = 'hidden';
            }

            function closeModal(id) {
                document.getElementById(id).classList.replace('flex', 'hidden');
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
                    throw new Error('Transaksi blockchain gagal. Data koreksi CPPT tidak disimpan ke database.');
                }
            }

            function extractCpptKoreksiIndexFromReceipt(receipt, contract) {
                for (const log of receipt.logs) {
                    try {
                        const parsed = contract.interface.parseLog(log);

                        if (parsed && parsed.name === 'CpptDikoreksi') {
                            if (parsed.args.newIndex !== undefined) {
                                return Number(parsed.args.newIndex);
                            }

                            if (parsed.args.cpptIndexBaru !== undefined) {
                                return Number(parsed.args.cpptIndexBaru);
                            }

                            if (parsed.args[2] !== undefined) {
                                return Number(parsed.args[2]);
                            }
                        }
                    } catch (error) {
                        continue;
                    }
                }

                return null;
            }

            async function prepareKoreksiCpptIpfs(walletAddress) {
                const formData = new FormData(formKoreksiCppt);
                formData.append('wallet_address_perawat', walletAddress);

                const response = await fetch(CPPT_KOREKSI_PREPARE_IPFS_URL, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Gagal upload dokumen koreksi CPPT ke IPFS.');
                }

                if (!data.data) {
                    throw new Error('Response IPFS koreksi CPPT tidak valid.');
                }

                return data.data;
            }

            async function simpanKoreksiCpptFinalKeBackend(payload) {
                const formData = new FormData(formKoreksiCppt);

                formData.append('cid_ipfs', payload.cid_ipfs);
                formData.append('tx_hash', payload.tx_hash);
                formData.append('wallet_address_perawat', payload.wallet_address_perawat);
                formData.append('blockchain_cppt_index', payload.blockchain_cppt_index);

                const response = await fetch(CPPT_KOREKSI_STORE_URL, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Gagal menyimpan koreksi CPPT ke database.');
                }

                return data.data;
            }

            formKoreksiCppt.addEventListener('submit', async function (event) {
                event.preventDefault();

                if (!window.ethereum) {
                    showErrorModal('MetaMask tidak terdeteksi di browser Anda.');
                    return;
                }

                if (CPPT_INDEX_ASAL_RAW === null || CPPT_INDEX_ASAL_RAW === '') {
                    showErrorModal('Index blockchain CPPT asal tidak tersedia.');
                    return;
                }

                const cpptIndexAsalDefault = Number(CPPT_INDEX_ASAL_RAW);

                if (Number.isNaN(cpptIndexAsalDefault)) {
                    showErrorModal('Index blockchain CPPT asal tidak valid.');
                    return;
                }

                btnSubmitKoreksiCppt.disabled = true;

                try {
                    showLoading('Menghubungkan MetaMask', 'Memverifikasi identitas wallet Perawat...');

                    const provider = new ethers.BrowserProvider(window.ethereum);
                    const signer = await provider.getSigner();
                    const walletAddress = await signer.getAddress();

                    const isWalletValid = await validateWalletIdentity(walletAddress);
                    if (!isWalletValid) {
                        btnSubmitKoreksiCppt.disabled = false;
                        return;
                    }

                    const abi = await fetchContractABI();
                    if (!abi) {
                        btnSubmitKoreksiCppt.disabled = false;
                        return;
                    }

                    const contract = new ethers.Contract(CONTRACT_ADDRESS, abi, signer);

                    showLoading(
                        'Langkah 1/3: Upload Koreksi CPPT ke IPFS',
                        'Sistem sedang membuat CID IPFS baru untuk dokumen koreksi.'
                    );

                    const preparedData = await prepareKoreksiCpptIpfs(walletAddress);

                    const noRegistrasi = preparedData.no_registrasi || NO_REGISTRASI;
                    const cidIpfsBaru = preparedData.cid_ipfs_baru || preparedData.cid_ipfs;
                    const cpptIndexAsal = preparedData.cppt_index_asal !== undefined
                        ? Number(preparedData.cppt_index_asal)
                        : cpptIndexAsalDefault;

                    if (!noRegistrasi) {
                        throw new Error('Nomor registrasi tidak ditemukan. Transaksi blockchain tidak dapat diproses.');
                    }

                    if (!cidIpfsBaru) {
                        throw new Error('CID IPFS koreksi tidak ditemukan dari response backend.');
                    }

                    if (Number.isNaN(cpptIndexAsal)) {
                        throw new Error('Index CPPT asal tidak valid.');
                    }

                    showLoading(
                        'Langkah 2/3: Konfirmasi Blockchain',
                        'Mohon setujui transaksi koreksiCPPT() di MetaMask.'
                    );

                    const tx = await contract.koreksiCPPT(
                        noRegistrasi,
                        cpptIndexAsal,
                        cidIpfsBaru
                    );

                    showLoading(
                        'Menunggu Konfirmasi Jaringan',
                        'Transaksi koreksi CPPT sedang diproses oleh blockchain.'
                    );

                    const receipt = await tx.wait();

                    pastikanTransaksiBlockchainBerhasil(receipt);

                    let cpptIndexBaru = extractCpptKoreksiIndexFromReceipt(receipt, contract);

                    if (cpptIndexBaru === null) {
                        const countAfter = await contract.getCpptCount(noRegistrasi);
                        cpptIndexBaru = Number(countAfter) - 1;
                    }

                    if (cpptIndexBaru < 0 || Number.isNaN(cpptIndexBaru)) {
                        throw new Error('Index CPPT koreksi dari blockchain tidak valid. Data tidak disimpan ke database.');
                    }

                    showLoading(
                        'Langkah 3/3: Simpan Koreksi CPPT ke Database',
                        'Menyimpan dokumen koreksi setelah transaksi blockchain dikonfirmasi.'
                    );

                    await simpanKoreksiCpptFinalKeBackend({
                        cid_ipfs: cidIpfsBaru,
                        tx_hash: receipt.hash || tx.hash,
                        wallet_address_perawat: walletAddress,
                        blockchain_cppt_index: cpptIndexBaru,
                    });

                    window.location.href = CPPT_SHOW_URL;
                } catch (error) {
                    btnSubmitKoreksiCppt.disabled = false;
                    handleBlockchainError(error);
                }
            });
        </script>
    @endpush
</x-layouts.app>