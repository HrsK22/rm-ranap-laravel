<x-layouts.app title="Verifikasi Data CPPT">

    @php
        $statusBlockchain = $pendaftaran->rekamMedisBlockchain?->status_blockchain;

        $bolehVerifikasiCppt = !in_array($statusBlockchain, [
            'pending_krm',
            'finalized',
        ], true);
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
                    <span class="font-medium">{{ $pendaftaran->no_registrasi }}</span> |

                    Ruangan:
                    <span class="font-medium">
                        {{ $pendaftaran->kasur?->ruangan?->nama_ruangan ?? '-' }}
                        @if($pendaftaran->kasur)
                            (Bed {{ $pendaftaran->kasur->nomor_kasur }})
                        @endif
                    </span>
                </p>

                @if($statusBlockchain)
                    <p class="text-xs text-gray-500 mt-2">
                        Status blockchain:
                        <span class="font-semibold uppercase">{{ $statusBlockchain }}</span>
                    </p>
                @endif
            </div>

            <x-ui.button variant="secondary" as="a" href="{{ route('dokter.cppt.index') }}">
                Kembali
            </x-ui.button>
        </div>
    </x-ui.card>

    @if(!$bolehVerifikasiCppt)
        <div class="mb-4 p-4 bg-yellow-50 text-yellow-800 rounded-lg border border-yellow-200 text-sm">
            Verifikasi CPPT tidak tersedia karena dokumen rekam medis sudah berada pada status
            <span class="font-semibold uppercase">{{ $statusBlockchain }}</span>.
        </div>
    @endif

    <x-ui.card title="Riwayat Catatan Perkembangan Pasien Terintegrasi" noPadding>
        <div class="overflow-x-auto">
            <table class="w-full text-left whitespace-nowrap">
                <thead>
                    <tr class="bg-gray-50 text-gray-600 text-sm leading-normal border-b border-gray-200">
                        <th class="py-3 px-6 font-semibold w-48">Tgl/Jam & Profesi</th>
                        <th class="py-3 px-6 font-semibold">SOAP & Instruksi</th>
                        <th class="py-3 px-6 font-semibold text-right w-44">Status Verifikasi</th>
                    </tr>
                </thead>

                <tbody class="text-sm text-gray-600 divide-y divide-gray-100">
                    @forelse($cppts as $cppt)
                        @php
                            $isCpptAktif = $cppt->relationLoaded('koreksi')
                                ? $cppt->koreksi === null
                                : $cppt->isAktif();

                            $siapBlockchain =
                                !empty($cppt->cid_ipfs) &&
                                !empty($cppt->tx_hash) &&
                                $cppt->blockchain_cppt_index !== null;

                            $bisaDiverifikasi =
                                $bolehVerifikasiCppt &&
                                $isCpptAktif &&
                                !$cppt->is_verified_dpjp &&
                                $siapBlockchain;
                        @endphp

                        <tr class="hover:bg-gray-50 transition-colors align-top">
                            <td class="py-4 px-6">
                                <p class="font-bold text-gray-800">
                                    {{ $cppt->waktu_catatan->format('d M Y') }}
                                </p>

                                <p class="text-blue-600 font-medium mb-2">
                                    {{ $cppt->waktu_catatan->format('H:i') }} WIB
                                </p>

                                <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">
                                    {{ $cppt->pembuat->role ?? '-' }}
                                </p>

                                <p class="text-sm font-medium text-gray-700">
                                    {{ $cppt->pembuat->nama_lengkap ?? '-' }}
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
                                </div>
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

                                    @if($cppt->cid_ipfs || $cppt->tx_hash)
                                        <div class="mt-3 text-xs text-gray-500 space-y-1">
                                            @if($cppt->cid_ipfs)
                                                <p>
                                                    <span class="font-semibold">CID IPFS:</span>
                                                    <span class="font-mono break-all">{{ $cppt->cid_ipfs }}</span>
                                                </p>
                                            @endif

                                            @if($cppt->tx_hash)
                                                <p>
                                                    <span class="font-semibold">Tx Submit Perawat:</span>
                                                    <span class="font-mono break-all">{{ $cppt->tx_hash }}</span>
                                                </p>
                                            @endif

                                            @if($cppt->blockchain_cppt_index !== null)
                                                <p>
                                                    <span class="font-semibold">Index Blockchain:</span>
                                                    <span class="font-mono">{{ $cppt->blockchain_cppt_index }}</span>
                                                </p>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <td class="py-4 px-6 text-right">
                                @if($cppt->is_verified_dpjp)
                                    <x-ui.badge color="green">Terverifikasi</x-ui.badge>

                                    <p class="text-xs text-gray-500 mt-2">
                                        {{ $cppt->verifikator->nama_lengkap ?? '' }}
                                    </p>

                                    @if($cppt->verified_at)
                                        <p class="text-xs text-gray-400">
                                            {{ $cppt->verified_at->format('d/m/Y H:i') }}
                                        </p>
                                    @endif

                                    @if($cppt->tx_hash_verif_dpjp)
                                        <p class="text-xs text-gray-400 font-mono break-all mt-1">
                                            {{ $cppt->tx_hash_verif_dpjp }}
                                        </p>
                                    @endif
                                @elseif(!$isCpptAktif)
                                    <x-ui.badge color="gray">Tidak Aktif</x-ui.badge>
                                    <p class="text-xs text-gray-400 mt-2">
                                        CPPT ini sudah digantikan oleh dokumen koreksi.
                                    </p>
                                @elseif(!$siapBlockchain)
                                    <x-ui.badge color="gray">Belum Siap</x-ui.badge>
                                    <p class="text-xs text-gray-400 mt-2">
                                        CPPT belum lengkap di IPFS/blockchain.
                                    </p>
                                @elseif(!$bolehVerifikasiCppt)
                                    <x-ui.badge color="gray">Terkunci</x-ui.badge>
                                    <p class="text-xs text-gray-400 mt-2">
                                        Dokumen tidak dapat diverifikasi pada status ini.
                                    </p>
                                @else
                                    <x-ui.button
                                        type="button"
                                        variant="primary"
                                        class="py-1 px-3 text-xs w-full"
                                        data-url="{{ route('dokter.cppt.verify', ['pendaftaran' => $pendaftaran->id_pendaftaran, 'cppt' => $cppt->id_cppt]) }}"
                                        data-index="{{ $cppt->blockchain_cppt_index }}"
                                        onclick="openVerifyModal(this)"
                                    >
                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Verifikasi
                                    </x-ui.button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-12 px-6 text-center text-gray-500">
                                Belum ada catatan perkembangan (CPPT) dari Perawat.
                            </td>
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
                Dengan menekan Verifikasi, Anda sebagai DPJP menyetujui catatan SOAP dan instruksi dari Perawat menggunakan tanda tangan wallet pribadi melalui MetaMask.
            </p>
        </div>

        <input type="hidden" id="verifyUrl">
        <input type="hidden" id="verifyCpptIndex">

        <x-slot name="footer">
            <x-ui.button type="button" variant="secondary" onclick="closeModal('modalVerify')">
                Batal
            </x-ui.button>
            <x-ui.button type="button" variant="primary" id="btnConfirmVerify" onclick="eksekusiVerifikasiCppt()">
                Ya, Verifikasi
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

    <!-- Modal Loading -->
    <div id="modalLoading" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900 bg-opacity-70 backdrop-blur-sm">
        <div class="bg-white p-8 rounded-xl shadow-2xl text-center flex flex-col items-center max-w-sm w-full mx-4">
            <svg class="animate-spin h-12 w-12 text-blue-600 mb-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <h3 class="text-lg font-bold text-gray-900 mb-2" id="loadingTitle">Memproses Verifikasi</h3>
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
            Harap buka MetaMask, ganti ke akun DPJP yang benar, lalu coba verifikasi kembali.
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
            const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            const REGISTERED_WALLET = "{{ Auth::user()->wallet_address ? strtolower(Auth::user()->wallet_address) : '' }}";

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

            function openVerifyModal(button) {
                document.getElementById('verifyUrl').value = button.dataset.url;
                document.getElementById('verifyCpptIndex').value = button.dataset.index;
                openModal('modalVerify');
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
                    throw new Error('Transaksi blockchain gagal. Verifikasi CPPT tidak disimpan ke database.');
                }
            }

            async function simpanVerifikasiKeBackend(url, payload) {
                const response = await fetch(url, {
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
                    throw new Error(data.message || 'Gagal menyimpan verifikasi CPPT ke database.');
                }

                return data;
            }

            async function eksekusiVerifikasiCppt() {
                const verifyUrl = document.getElementById('verifyUrl').value;
                const cpptIndex = document.getElementById('verifyCpptIndex').value;
                const btnConfirmVerify = document.getElementById('btnConfirmVerify');

                if (!verifyUrl || cpptIndex === '') {
                    showErrorModal('Data CPPT tidak lengkap untuk diverifikasi.');
                    return;
                }

                const cpptIndexNumber = Number(cpptIndex);

                if (Number.isNaN(cpptIndexNumber) || cpptIndexNumber < 0) {
                    showErrorModal('Index blockchain CPPT tidak valid.');
                    return;
                }

                if (!window.ethereum) {
                    showErrorModal('MetaMask tidak terdeteksi di browser Anda.');
                    return;
                }

                btnConfirmVerify.disabled = true;
                closeModal('modalVerify');

                try {
                    showLoading('Menghubungkan MetaMask', 'Memverifikasi identitas wallet DPJP...');

                    const provider = new ethers.BrowserProvider(window.ethereum);
                    const signer = await provider.getSigner();
                    const walletAddress = await signer.getAddress();

                    const isWalletValid = await validateWalletIdentity(walletAddress);
                    if (!isWalletValid) {
                        btnConfirmVerify.disabled = false;
                        return;
                    }

                    const abi = await fetchContractABI();
                    if (!abi) {
                        btnConfirmVerify.disabled = false;
                        return;
                    }

                    const contract = new ethers.Contract(CONTRACT_ADDRESS, abi, signer);

                    showLoading('Konfirmasi Verifikasi CPPT', 'Mohon setujui transaksi verifyCPPTByDPJP() di MetaMask...');

                    const tx = await contract.verifyCPPTByDPJP(
                        NO_REGISTRASI,
                        cpptIndexNumber
                    );

                    showLoading('Menunggu Konfirmasi Jaringan', 'Transaksi verifikasi CPPT sedang diproses oleh blockchain...');

                    const receipt = await tx.wait();

                    pastikanTransaksiBlockchainBerhasil(receipt);

                    showLoading('Sinkronisasi Database', 'Menyimpan transaction hash verifikasi DPJP ke database...');

                    await simpanVerifikasiKeBackend(verifyUrl, {
                        wallet_address_dpjp: walletAddress,
                        tx_hash_verif_dpjp: receipt.hash || tx.hash,
                    });

                    window.location.reload();
                } catch (error) {
                    btnConfirmVerify.disabled = false;
                    handleBlockchainError(error);
                }
            }
        </script>
    @endpush
</x-layouts.app>