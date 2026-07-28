<x-layouts.app title="Tambah CPPT">

    <div class="w-full">
        <x-ui.card
            title="Form Tambah CPPT"
            description="Lengkapi Catatan Perkembangan Pasien Terintegrasi sesuai hasil pemeriksaan pasien."
        >
            {{-- Informasi pasien --}}
            <div
                class="mb-8 rounded-xl border border-primary/20 bg-primary/5 px-5 py-4"
            >
                <p class="text-xs font-semibold uppercase tracking-wide text-primary">
                    Pasien
                </p>

                <p class="mt-1 text-base font-semibold text-on-surface">
                    {{ $pendaftaran->pasien->nama_lengkap }}
                </p>

                <p class="mt-1 text-sm text-on-surface-variant">
                    No. RM:
                    <span class="font-medium text-on-surface">
                        {{ $pendaftaran->pasien->no_rm }}
                    </span>
                </p>
            </div>

            <form
                id="formCppt"
                action="{{ route('perawat.cppt.store', $pendaftaran->id_pendaftaran) }}"
                method="POST"
                class="space-y-10"
            >
                @csrf

                {{-- Waktu pemeriksaan --}}
                <section>
                    <div class="mb-6 flex items-center gap-3">
                        <div
                            class="h-6 w-1 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></div>

                        <div class="shrink-0">
                            <h2 class="text-base font-semibold text-on-surface">
                                Waktu Pemeriksaan
                            </h2>

                            <p class="mt-0.5 text-sm text-on-surface-variant">
                                Tentukan tanggal dan waktu pencatatan CPPT.
                            </p>
                        </div>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="w-full">
                        <x-forms.input
                            type="datetime-local"
                            name="waktu_catatan"
                            label="Tanggal dan Waktu Pemeriksaan"
                            value="{{ old('waktu_catatan', now()->format('Y-m-d\TH:i')) }}"
                            required
                        />
                    </div>
                </section>

                {{-- Data SOAP --}}
                <section>
                    <div class="mb-6 flex items-center gap-3">
                        <div
                            class="h-6 w-1 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></div>

                        <div class="shrink-0">
                            <h2 class="text-base font-semibold text-on-surface">
                                Catatan SOAP
                            </h2>

                            <p class="mt-0.5 text-sm text-on-surface-variant">
                                Isi hasil pemeriksaan dan rencana perawatan pasien.
                            </p>
                        </div>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <x-forms.textarea
                            name="subjektif"
                            label="Subjektif (S)"
                            rows="4"
                            placeholder="Keluhan pasien saat ini..."
                            value="{{ old('subjektif') }}"
                        />

                        <x-forms.textarea
                            name="objektif"
                            label="Objektif (O)"
                            rows="4"
                            placeholder="Hasil pemeriksaan fisik, vital sign..."
                            value="{{ old('objektif') }}"
                        />

                        <x-forms.textarea
                            name="asesmen"
                            label="Asesmen (A)"
                            rows="4"
                            placeholder="Diagnosis atau masalah medis saat ini..."
                            value="{{ old('asesmen') }}"
                        />

                        <x-forms.textarea
                            name="plan"
                            label="Plan (P)"
                            rows="4"
                            placeholder="Rencana tindakan, terapi, diet..."
                            value="{{ old('plan') }}"
                        />

                        <div class="md:col-span-2">
                            <x-forms.textarea
                                name="instruksi"
                                label="Instruksi (Opsional)"
                                rows="3"
                                placeholder="Instruksi khusus kepada perawat atau tenaga medis lain..."
                                value="{{ old('instruksi') }}"
                            />
                        </div>
                    </div>
                </section>

                {{-- Tombol aksi --}}
                <div
                    class="flex flex-col-reverse gap-3 border-t border-outline-variant/20 pt-6 sm:flex-row sm:items-center sm:justify-end"
                >
                    <x-ui.button
                        as="a"
                        href="{{ route('perawat.cppt.show', $pendaftaran->id_pendaftaran) }}"
                        variant="secondary"
                        class="w-full sm:w-auto"
                    >
                        Batal
                    </x-ui.button>

                    <x-ui.button
                        type="submit"
                        variant="primary"
                        id="btnSubmitCppt"
                        class="w-full sm:w-auto"
                    >
                        Simpan CPPT
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

    {{-- Modal loading --}}
    <div
        id="modalLoading"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 px-4 backdrop-blur-sm"
    >
        <div
            class="flex w-full max-w-sm flex-col items-center rounded-2xl border border-outline-variant/20 bg-surface-container-lowest p-8 text-center shadow-2xl"
        >
            <div
                class="mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-primary/10"
            >
                <svg
                    class="h-10 w-10 animate-spin text-primary"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <circle
                        class="opacity-25"
                        cx="12"
                        cy="12"
                        r="10"
                        stroke="currentColor"
                        stroke-width="4"
                    ></circle>

                    <path
                        class="opacity-75"
                        fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                    ></path>
                </svg>
            </div>

            <h3
                id="loadingTitle"
                class="text-lg font-bold text-on-surface"
            >
                Memproses CPPT
            </h3>

            <p
                id="loadingDesc"
                class="mt-2 text-sm leading-relaxed text-on-surface-variant"
            >
                Mohon tunggu sebentar...
            </p>

            <div class="mt-5 w-full rounded-lg bg-surface-container-low px-4 py-3">
                <p class="text-xs leading-relaxed text-on-surface-variant">
                    Jangan menutup halaman atau mengganti akun MetaMask selama
                    proses berlangsung.
                </p>
            </div>
        </div>
    </div>

    {{-- Modal wallet tidak cocok --}}
    <x-ui.modal
        id="modalWalletMismatch"
        title="Akses Ditolak: Identitas Tidak Cocok"
    >
        <div class="flex items-start gap-4">
            <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-error-container/40"
            >
                <svg
                    class="h-6 w-6 text-error"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                    />
                </svg>
            </div>

            <div>
                <h4 class="text-base font-semibold text-on-surface">
                    Keamanan Sistem Diaktifkan
                </h4>

                <p class="mt-1 text-sm leading-relaxed text-on-surface-variant">
                    Dompet MetaMask yang sedang aktif tidak sesuai dengan
                    wallet address yang terdaftar pada akun Anda.
                </p>
            </div>
        </div>

        <div
            class="mt-5 space-y-4 rounded-xl border border-outline-variant/20 bg-surface-container-low p-4"
        >
            <div>
                <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                    MetaMask yang Aktif
                </p>

                <p
                    id="mismatchActiveWallet"
                    class="break-all rounded-lg border border-error/20 bg-error-container/30 px-3 py-2 font-mono text-xs text-error"
                ></p>
            </div>

            <div>
                <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                    Dompet yang Terdaftar
                </p>

                <p
                    class="break-all rounded-lg border border-primary/20 bg-primary/10 px-3 py-2 font-mono text-xs text-primary"
                >
                    {{ Auth::user()->wallet_address ?: 'Belum Ada Data' }}
                </p>
            </div>
        </div>

        <p class="mt-4 text-sm leading-relaxed text-on-surface-variant">
            Buka MetaMask, ganti ke akun yang benar, kemudian lakukan
            penyimpanan CPPT kembali.
        </p>

        <x-slot name="footer">
            <x-ui.button
                type="button"
                variant="secondary"
                onclick="closeModal('modalWalletMismatch')"
            >
                Mengerti
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

    {{-- Modal kesalahan umum --}}
    <x-ui.modal
        id="modalGeneralError"
        title="Terjadi Kesalahan"
    >
        <div
            class="flex items-start gap-3 rounded-xl border border-error/20 bg-error-container/30 p-4 text-error"
        >
            <svg
                class="mt-0.5 h-6 w-6 shrink-0"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                />
            </svg>

            <p
                id="generalErrorMessage"
                class="text-sm font-medium leading-relaxed"
            ></p>
        </div>

        <x-slot name="footer">
            <x-ui.button
                type="button"
                variant="secondary"
                onclick="closeModal('modalGeneralError')"
            >
                Tutup
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/ethers/6.7.0/ethers.umd.min.js"></script>

        <script>
            const CONTRACT_ADDRESS = "{{ env('SMART_CONTRACT_ADDRESS') }}";
            const NO_REGISTRASI = "{{ $pendaftaran->no_registrasi }}";

            const CSRF_TOKEN = document
                .querySelector('meta[name="csrf-token"]')
                .getAttribute('content');

            const REGISTERED_WALLET =
                "{{ Auth::user()->wallet_address ? strtolower(Auth::user()->wallet_address) : '' }}";

            const CPPT_PREPARE_IPFS_URL =
                "{{ route('perawat.cppt.prepare-ipfs', $pendaftaran->id_pendaftaran) }}";

            const CPPT_CLEANUP_IPFS_URL =
                "{{ route('perawat.cppt.cleanup-ipfs', $pendaftaran->id_pendaftaran) }}";

            const CPPT_STORE_URL =
                "{{ route('perawat.cppt.store', $pendaftaran->id_pendaftaran) }}";

            const CPPT_SHOW_URL =
                "{{ route('perawat.cppt.show', $pendaftaran->id_pendaftaran) }}";

            const formCppt = document.getElementById('formCppt');
            const btnSubmitCppt = document.getElementById('btnSubmitCppt');

            function showLoading(title, desc) {
                document.getElementById('loadingTitle').innerText = title;
                document.getElementById('loadingDesc').innerText = desc;

                document
                    .getElementById('modalLoading')
                    .classList.remove('hidden');

                document
                    .getElementById('modalLoading')
                    .classList.add('flex');

                document.body.style.overflow = 'hidden';
            }

            function hideLoading() {
                document
                    .getElementById('modalLoading')
                    .classList.replace('flex', 'hidden');

                document.body.style.overflow = '';
            }

            function openModal(id) {
                document.getElementById(id).classList.remove('hidden');
                document.getElementById(id).classList.add('flex');
                document.body.style.overflow = 'hidden';
            }

            function closeModal(id) {
                document
                    .getElementById(id)
                    .classList.replace('flex', 'hidden');

                document.body.style.overflow = '';
            }

            function showErrorModal(message) {
                hideLoading();

                document
                    .getElementById('generalErrorMessage')
                    .innerText = message;

                openModal('modalGeneralError');
            }

            async function validateWalletIdentity(signerAddress) {
                if (!REGISTERED_WALLET) {
                    showErrorModal(
                        'Akun Anda belum memiliki Wallet Address yang terdaftar. Hubungi Admin.'
                    );

                    return false;
                }

                if (
                    signerAddress.toLowerCase()
                    !== REGISTERED_WALLET
                ) {
                    hideLoading();

                    document
                        .getElementById('mismatchActiveWallet')
                        .innerText = signerAddress;

                    openModal('modalWalletMismatch');

                    return false;
                }

                return true;
            }

            async function fetchContractABI() {
                try {
                    const response = await fetch(
                        '/contracts/RekamMedis.json'
                    );

                    if (!response.ok) {
                        throw new Error(
                            'Gagal mengambil ABI dari /contracts/RekamMedis.json'
                        );
                    }

                    const data = await response.json();

                    return data.abi;
                } catch (error) {
                    console.error(error);

                    showErrorModal(
                        'Gagal memuat ABI Smart Contract. Pastikan file RekamMedis.json tersedia di public/contracts.'
                    );

                    return null;
                }
            }

            function handleBlockchainError(error) {
                console.error('Blockchain Error:', error);

                let errorMsg =
                    'Terjadi kesalahan yang tidak terduga.';

                if (error.reason) {
                    errorMsg = error.reason;
                } else if (
                    error.info
                    && error.info.error
                    && error.info.error.message
                ) {
                    errorMsg = error.info.error.message;
                } else if (error.message) {
                    errorMsg = error.message;
                }

                if (
                    error.code === 'ACTION_REJECTED'
                    || error.code === 4001
                ) {
                    errorMsg =
                        'Transaksi dibatalkan oleh Anda melalui MetaMask.';
                }

                showErrorModal(errorMsg);
            }

            function pastikanTransaksiBlockchainBerhasil(receipt) {
                if (
                    !receipt
                    || Number(receipt.status) !== 1
                ) {
                    throw new Error(
                        'Transaksi blockchain gagal. Data CPPT tidak disimpan ke database.'
                    );
                }
            }

            function extractCpptIndexFromReceipt(
                receipt,
                contract
            ) {
                for (const log of receipt.logs) {
                    try {
                        const parsed =
                            contract.interface.parseLog(log);

                        if (
                            parsed
                            && parsed.name === 'CpptDitambahkan'
                        ) {
                            return Number(
                                parsed.args.cpptIndex
                            );
                        }
                    } catch (error) {
                        continue;
                    }
                }

                return null;
            }

            async function prepareCpptIpfs(walletAddress) {
                const formData = new FormData(formCppt);

                formData.append(
                    'wallet_address_perawat',
                    walletAddress
                );

                const response = await fetch(
                    CPPT_PREPARE_IPFS_URL,
                    {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'Accept': 'application/json',
                        },
                        body: formData,
                    }
                );

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(
                        data.message
                        || 'Gagal upload CPPT ke IPFS.'
                    );
                }

                if (
                    !data.data
                    || !data.data.cid_ipfs
                    || !data.data.cleanup_token
                ) {
                    throw new Error(
                        'CID atau token cleanup IPFS tidak ditemukan. Data tidak dilanjutkan.'
                    );
                }

                return data.data;
            }

            /**
             * Melakukan unpin terhadap upload IPFS sementara.
             *
             * Hanya dipanggil jika transaksi belum berhasil
             * dicatat di blockchain.
             */
            async function cleanupPreparedCpptIpfs(
                preparedData
            ) {
                if (
                    !preparedData
                    || !preparedData.cid_ipfs
                    || !preparedData.cleanup_token
                ) {
                    return;
                }

                const formData = new FormData();

                formData.append(
                    'cid_ipfs',
                    preparedData.cid_ipfs
                );

                formData.append(
                    'cleanup_token',
                    preparedData.cleanup_token
                );

                const response = await fetch(
                    CPPT_CLEANUP_IPFS_URL,
                    {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'Accept': 'application/json',
                        },
                        body: formData,
                    }
                );

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(
                        data.message
                        || 'Gagal membersihkan upload sementara CPPT dari Pinata.'
                    );
                }
            }

            async function simpanCpptFinalKeBackend(payload) {
                const formData = new FormData(formCppt);

                formData.append(
                    'cid_ipfs',
                    payload.cid_ipfs
                );

                formData.append(
                    'tx_hash',
                    payload.tx_hash
                );

                formData.append(
                    'wallet_address_perawat',
                    payload.wallet_address_perawat
                );

                formData.append(
                    'blockchain_cppt_index',
                    payload.blockchain_cppt_index
                );

                const response = await fetch(
                    CPPT_STORE_URL,
                    {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'Accept': 'application/json',
                        },
                        body: formData,
                    }
                );

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(
                        data.message
                        || 'Gagal menyimpan CPPT ke database.'
                    );
                }

                return data.data;
            }

            formCppt.addEventListener(
                'submit',
                async function (event) {
                    event.preventDefault();

                    if (!window.ethereum) {
                        showErrorModal(
                            'MetaMask tidak terdeteksi di browser Anda.'
                        );

                        return;
                    }

                    btnSubmitCppt.disabled = true;

                    /*
                     * Menyimpan status proses agar CID hanya
                     * di-unpin pada kondisi yang aman.
                     */
                    let preparedData = null;
                    let transactionSubmitted = false;
                    let blockchainConfirmed = false;
                    let blockchainFailed = false;

                    try {
                        showLoading(
                            'Menghubungkan MetaMask',
                            'Memverifikasi identitas wallet Perawat...'
                        );

                        const provider =
                            new ethers.BrowserProvider(
                                window.ethereum
                            );

                        const signer =
                            await provider.getSigner();

                        const walletAddress =
                            await signer.getAddress();

                        const isWalletValid =
                            await validateWalletIdentity(
                                walletAddress
                            );

                        if (!isWalletValid) {
                            btnSubmitCppt.disabled = false;
                            return;
                        }

                        const abi = await fetchContractABI();

                        if (!abi) {
                            btnSubmitCppt.disabled = false;
                            return;
                        }

                        const contract =
                            new ethers.Contract(
                                CONTRACT_ADDRESS,
                                abi,
                                signer
                            );

                        showLoading(
                            'Langkah 1/3: Upload CPPT ke IPFS',
                            'Sistem sedang menghasilkan CID IPFS. Data belum disimpan ke database.'
                        );

                        preparedData =
                            await prepareCpptIpfs(
                                walletAddress
                            );

                        showLoading(
                            'Langkah 2/3: Konfirmasi Blockchain',
                            'Mohon setujui transaksi submitCPPT() di MetaMask...'
                        );

                        const tx =
                            await contract.submitCPPT(
                                preparedData.no_registrasi
                                    || NO_REGISTRASI,
                                preparedData.cid_ipfs
                            );

                        /*
                         * Transaksi sudah dikirim ke jaringan.
                         * Pada error jaringan yang statusnya belum
                         * pasti, sistem tidak langsung melakukan unpin.
                         */
                        transactionSubmitted = true;

                        showLoading(
                            'Menunggu Konfirmasi Jaringan',
                            'Transaksi CPPT sedang diproses oleh blockchain...'
                        );

                        const receipt = await tx.wait();

                        if (
                            !receipt
                            || Number(receipt.status) !== 1
                        ) {
                            blockchainFailed = true;
                        }

                        pastikanTransaksiBlockchainBerhasil(
                            receipt
                        );

                        /*
                         * Mulai titik ini CID sudah tercatat
                         * di blockchain dan tidak boleh di-unpin.
                         */
                        blockchainConfirmed = true;

                        let cpptIndex =
                            extractCpptIndexFromReceipt(
                                receipt,
                                contract
                            );

                        if (cpptIndex === null) {
                            const countAfter =
                                await contract.getCpptCount(
                                    preparedData.no_registrasi
                                        || NO_REGISTRASI
                                );

                            cpptIndex =
                                Number(countAfter) - 1;
                        }

                        if (
                            cpptIndex < 0
                            || Number.isNaN(cpptIndex)
                        ) {
                            throw new Error(
                                'Index CPPT dari blockchain tidak valid. Data tidak disimpan ke database.'
                            );
                        }

                        showLoading(
                            'Langkah 3/3: Simpan CPPT ke Database',
                            'Menyimpan CPPT setelah transaksi blockchain dikonfirmasi...'
                        );

                        await simpanCpptFinalKeBackend({
                            cid_ipfs:
                                preparedData.cid_ipfs,

                            tx_hash:
                                receipt.hash || tx.hash,

                            wallet_address_perawat:
                                walletAddress,

                            blockchain_cppt_index:
                                cpptIndex,
                        });

                        window.location.href =
                            CPPT_SHOW_URL;
                    } catch (error) {
                        btnSubmitCppt.disabled = false;

                        const failedReceipt =
                            error
                            && error.receipt
                            && Number(
                                error.receipt.status
                            ) !== 1;

                        /*
                         * Cleanup hanya aman apabila:
                         * - CID sudah diunggah;
                         * - blockchain belum berhasil; dan
                         * - transaksi belum dikirim, atau transaksi
                         *   telah dipastikan gagal/revert.
                         *
                         * Jika transaksi sudah dikirim tetapi statusnya
                         * belum pasti karena gangguan jaringan, CID tidak
                         * langsung di-unpin.
                         */
                        const bolehCleanup =
                            preparedData
                            && preparedData.cid_ipfs
                            && preparedData.cleanup_token
                            && !blockchainConfirmed
                            && (
                                !transactionSubmitted
                                || blockchainFailed
                                || failedReceipt
                            );

                        if (bolehCleanup) {
                            try {
                                showLoading(
                                    'Membersihkan Upload Sementara',
                                    'Transaksi tidak berhasil. Sistem sedang melakukan unpin CID dari Pinata...'
                                );

                                await cleanupPreparedCpptIpfs(
                                    preparedData
                                );
                            } catch (cleanupError) {
                                console.error(
                                    'IPFS Cleanup Error:',
                                    cleanupError
                                );
                            }
                        }

                        handleBlockchainError(error);
                    }
                }
            );
        </script>
    @endpush
</x-layouts.app>