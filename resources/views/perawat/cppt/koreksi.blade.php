<x-layouts.app title="Koreksi CPPT">
    @php
        $pendaftaran = $pendaftaran ?? $cppt->pendaftaran;
    @endphp

    <div class="w-full">
        <x-ui.card
            title="Form Koreksi CPPT"
            description="Buat dokumen koreksi berdasarkan CPPT sebelumnya tanpa menghapus catatan asli."
        >
            {{-- Informasi pasien --}}
            <div class="mb-6 rounded-xl border border-primary/20 bg-primary/5 px-5 py-4">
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

            {{-- Peringatan koreksi --}}
            <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-5 py-4">
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700"
                        aria-hidden="true"
                    >
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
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
                        <p class="text-sm font-semibold text-amber-900">
                            Perhatian
                        </p>

                        <p class="mt-1 text-sm leading-relaxed text-amber-800">
                            Koreksi CPPT tidak akan menghapus atau menimpa
                            CPPT lama. Sistem akan membuat versi CPPT baru,
                            mencatat data koreksi pada blockchain, dan versi
                            koreksi harus diverifikasi ulang oleh DPJP.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Data CPPT asal --}}
            <section class="mb-8 rounded-xl border border-outline-variant/20 bg-surface-container-low p-5">
                <div class="mb-5 flex items-center gap-3">
                    <div
                        class="h-6 w-1 shrink-0 rounded-full bg-primary"
                        aria-hidden="true"
                    ></div>

                    <div>
                        <h2 class="text-base font-semibold text-on-surface">
                            Data CPPT Asal
                        </h2>

                        <p class="mt-0.5 text-sm text-on-surface-variant">
                            Informasi catatan yang akan dijadikan dasar koreksi.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Tanggal dan Waktu
                        </p>

                        <p class="mt-1 text-sm font-medium text-on-surface">
                            {{ $cppt->waktu_catatan?->format('d/m/Y H:i') }} WIB
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Pembuat
                        </p>

                        <p class="mt-1 text-sm font-medium text-on-surface">
                            {{ $cppt->pembuat->nama_lengkap ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Nomor CPPT
                        </p>

                        <p class="mt-1 font-mono text-sm font-medium text-on-surface">
                            CPPT {{ $cppt->cppt_ke }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Versi
                        </p>

                        <p class="mt-1 font-mono text-sm font-medium text-on-surface">
                            V{{ $cppt->versi }}
                        </p>
                    </div>

                    <div class="min-w-0 sm:col-span-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Transaction Hash Pencatatan
                        </p>

                        <p class="mt-1 break-all font-mono text-xs leading-relaxed text-on-surface">
                            {{ $cppt->tx_hash ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Index Blockchain Asal
                        </p>

                        <p class="mt-1 font-mono text-xs text-on-surface">
                            {{ $cppt->blockchain_cppt_index ?? '-' }}
                        </p>
                    </div>
                </div>
            </section>

            <form
                id="formKoreksiCppt"
                action="{{ route('perawat.cppt.koreksi.store', $cppt->id_cppt) }}"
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
                                Tentukan tanggal dan waktu untuk dokumen koreksi.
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
                            value="{{ old('waktu_catatan', $cppt->waktu_catatan?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}"
                            required
                        />
                    </div>
                </section>

                {{-- Data SOAP koreksi --}}
                <section>
                    <div class="mb-6 flex items-center gap-3">
                        <div
                            class="h-6 w-1 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></div>

                        <div class="shrink-0">
                            <h2 class="text-base font-semibold text-on-surface">
                                Catatan SOAP Koreksi
                            </h2>

                            <p class="mt-0.5 text-sm text-on-surface-variant">
                                Perbarui isi catatan berdasarkan hasil koreksi.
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

                        <div class="md:col-span-2">
                            <x-forms.textarea
                                name="instruksi"
                                label="Instruksi (Opsional)"
                                rows="3"
                                placeholder="Instruksi khusus kepada perawat atau tenaga medis lain..."
                                value="{{ old('instruksi', $cppt->instruksi) }}"
                            />
                        </div>
                    </div>
                </section>

                {{-- Tombol aksi --}}
                <div class="flex flex-col-reverse gap-3 border-t border-outline-variant/20 pt-6 sm:flex-row sm:items-center sm:justify-end">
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
                        id="btnSubmitKoreksiCppt"
                        class="w-full sm:w-auto"
                    >
                        Simpan Koreksi CPPT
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
        <div class="flex w-full max-w-sm flex-col items-center rounded-2xl border border-outline-variant/20 bg-surface-container-lowest p-8 text-center shadow-2xl">
            <div class="mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-primary/10">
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
                Memproses Koreksi CPPT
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
                    proses koreksi berlangsung.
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
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-error-container/40">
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

        <div class="mt-5 space-y-4 rounded-xl border border-outline-variant/20 bg-surface-container-low p-4">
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

                <p class="break-all rounded-lg border border-primary/20 bg-primary/10 px-3 py-2 font-mono text-xs text-primary">
                    {{ Auth::user()->wallet_address ?: 'Belum Ada Data' }}
                </p>
            </div>
        </div>

        <p class="mt-4 text-sm leading-relaxed text-on-surface-variant">
            Buka MetaMask, ganti ke akun yang benar, kemudian lakukan
            penyimpanan koreksi CPPT kembali.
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
        <div class="flex items-start gap-3 rounded-xl border border-error/20 bg-error-container/30 p-4 text-error">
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
            const CONTRACT_ADDRESS =
                "{{ env('SMART_CONTRACT_ADDRESS') }}";

            const NO_REGISTRASI =
                @json($pendaftaran->no_registrasi);

            const CSRF_TOKEN = document
                .querySelector('meta[name="csrf-token"]')
                .getAttribute('content');

            const REGISTERED_WALLET =
                @json(
                    Auth::user()->wallet_address
                        ? strtolower(Auth::user()->wallet_address)
                        : ''
                );

            const CPPT_KOREKSI_PREPARE_BLOCKCHAIN_URL =
                "{{ route('perawat.cppt.koreksi.prepare-blockchain', $cppt->id_cppt) }}";

            const CPPT_KOREKSI_STORE_URL =
                "{{ route('perawat.cppt.koreksi.store', $cppt->id_cppt) }}";

            const CPPT_SHOW_URL =
                "{{ route('perawat.cppt.show', $pendaftaran->id_pendaftaran) }}";

            const formKoreksiCppt =
                document.getElementById(
                    'formKoreksiCppt'
                );

            const btnSubmitKoreksiCppt =
                document.getElementById(
                    'btnSubmitKoreksiCppt'
                );

            function showLoading(title, desc) {
                document
                    .getElementById('loadingTitle')
                    .innerText = title;

                document
                    .getElementById('loadingDesc')
                    .innerText = desc;

                document
                    .getElementById('modalLoading')
                    .classList.remove('hidden');

                document
                    .getElementById('modalLoading')
                    .classList.add('flex');

                document.body.style.overflow =
                    'hidden';
            }

            function hideLoading() {
                document
                    .getElementById('modalLoading')
                    .classList.replace(
                        'flex',
                        'hidden'
                    );

                document.body.style.overflow = '';
            }

            function openModal(id) {
                const modal =
                    document.getElementById(id);

                if (!modal) {
                    return;
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');

                document.body.style.overflow =
                    'hidden';
            }

            function closeModal(id) {
                const modal =
                    document.getElementById(id);

                if (!modal) {
                    return;
                }

                modal.classList.replace(
                    'flex',
                    'hidden'
                );

                document.body.style.overflow = '';
            }

            function showErrorModal(message) {
                hideLoading();

                document
                    .getElementById(
                        'generalErrorMessage'
                    )
                    .innerText = message;

                openModal(
                    'modalGeneralError'
                );
            }

            async function validateWalletIdentity(
                signerAddress
            ) {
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
                        .getElementById(
                            'mismatchActiveWallet'
                        )
                        .innerText = signerAddress;

                    openModal(
                        'modalWalletMismatch'
                    );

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

                    const data =
                        await response.json();

                    if (
                        !data.abi
                        || !Array.isArray(data.abi)
                    ) {
                        throw new Error(
                            'ABI Smart Contract tidak valid.'
                        );
                    }

                    return data.abi;
                } catch (error) {
                    console.error(
                        'ABI Error:',
                        error
                    );

                    showErrorModal(
                        'Gagal memuat ABI Smart Contract. Pastikan RekamMedis.json terbaru tersedia di public/contracts.'
                    );

                    return null;
                }
            }

            function handleBlockchainError(error) {
                console.error(
                    'Blockchain Error:',
                    error
                );

                let errorMsg =
                    'Terjadi kesalahan yang tidak terduga.';

                if (error?.reason) {
                    errorMsg =
                        error.reason;
                } else if (
                    error?.info?.error?.message
                ) {
                    errorMsg =
                        error.info.error.message;
                } else if (
                    error?.shortMessage
                ) {
                    errorMsg =
                        error.shortMessage;
                } else if (
                    error?.message
                ) {
                    errorMsg =
                        error.message;
                }

                if (
                    error?.code === 'ACTION_REJECTED'
                    || error?.code === 4001
                ) {
                    errorMsg =
                        'Transaksi dibatalkan oleh Anda melalui MetaMask.';
                }

                showErrorModal(
                    errorMsg
                );
            }

            function pastikanTransaksiBlockchainBerhasil(
                receipt
            ) {
                if (
                    !receipt
                    || Number(receipt.status) !== 1
                ) {
                    throw new Error(
                        'Transaksi blockchain gagal. Data koreksi CPPT tidak disimpan ke database.'
                    );
                }
            }

            /**
             * Laravel menyiapkan full snapshot CPPT
             * versi baru untuk koreksiCPPT().
             */
            async function prepareKoreksiCpptBlockchain(
                walletAddress
            ) {
                const formData =
                    new FormData(
                        formKoreksiCppt
                    );

                formData.set(
                    'wallet_address_perawat',
                    walletAddress
                );

                const response = await fetch(
                    CPPT_KOREKSI_PREPARE_BLOCKCHAIN_URL,
                    {
                        method: 'POST',

                        headers: {
                            'X-CSRF-TOKEN':
                                CSRF_TOKEN,

                            'Accept':
                                'application/json',
                        },

                        body: formData,
                    }
                );

                const data =
                    await response.json();

                if (
                    !response.ok
                    || !data.success
                ) {
                    throw new Error(
                        data.message
                        || 'Gagal menyiapkan koreksi CPPT untuk blockchain.'
                    );
                }

                const prepared =
                    data.data;

                if (
                    !prepared
                    || !prepared.no_registrasi
                    || prepared.cppt_ke === undefined
                    || prepared.versi_sebelumnya === undefined
                    || prepared.versi_baru === undefined
                    || !prepared.tx_hash_versi_sebelumnya
                ) {
                    throw new Error(
                        'Parameter koreksi CPPT dari backend tidak lengkap.'
                    );
                }

                if (
                    prepared.no_registrasi
                    !== NO_REGISTRASI
                ) {
                    throw new Error(
                        'Nomor registrasi koreksi tidak sesuai dengan pendaftaran yang sedang dibuka.'
                    );
                }

                if (
                    !ethers.isHexString(
                        prepared
                            .tx_hash_versi_sebelumnya,
                        32
                    )
                ) {
                    throw new Error(
                        'Transaction hash CPPT versi sebelumnya tidak valid.'
                    );
                }

                return prepared;
            }

            /**
             * Struct DataCppt Solidity.
             */
            function buildDataCppt(
                preparedData
            ) {
                return {
                    waktuCatatan:
                        preparedData.waktu_catatan
                        ?? '',

                    subjektif:
                        preparedData.subjektif
                        ?? '',

                    objektif:
                        preparedData.objektif
                        ?? '',

                    asesmen:
                        preparedData.asesmen
                        ?? '',

                    plan:
                        preparedData.plan
                        ?? '',

                    instruksi:
                        preparedData.instruksi
                        ?? '',
                };
            }

            /**
             * Simpan versi koreksi ke MySQL setelah
             * transaksi blockchain berhasil.
             */
            async function simpanKoreksiCpptKeBackend(
                txHash,
                walletAddress
            ) {
                const formData =
                    new FormData(
                        formKoreksiCppt
                    );

                formData.set(
                    'tx_hash',
                    txHash
                );

                formData.set(
                    'wallet_address_perawat',
                    walletAddress
                );

                const response = await fetch(
                    CPPT_KOREKSI_STORE_URL,
                    {
                        method: 'POST',

                        headers: {
                            'X-CSRF-TOKEN':
                                CSRF_TOKEN,

                            'Accept':
                                'application/json',
                        },

                        body: formData,
                    }
                );

                const data =
                    await response.json();

                if (
                    !response.ok
                    || !data.success
                ) {
                    throw new Error(
                        data.message
                        || 'Transaksi blockchain berhasil, tetapi koreksi CPPT gagal disimpan ke database.'
                    );
                }

                return data.data;
            }

            formKoreksiCppt.addEventListener(
                'submit',
                async function (event) {
                    event.preventDefault();

                    if (!window.ethereum) {
                        showErrorModal(
                            'MetaMask tidak terdeteksi di browser Anda.'
                        );

                        return;
                    }

                    btnSubmitKoreksiCppt.disabled =
                        true;

                    try {
                        /*
                        * LANGKAH 1
                        */
                        showLoading(
                            'Langkah 1/4: Memverifikasi Wallet',
                            'Menghubungkan MetaMask dan memverifikasi identitas Perawat...'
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
                            btnSubmitKoreksiCppt.disabled =
                                false;

                            return;
                        }

                        /*
                        * LANGKAH 2
                        */
                        showLoading(
                            'Langkah 2/4: Menyiapkan Koreksi',
                            'Sistem sedang menyiapkan full snapshot CPPT versi baru...'
                        );

                        const preparedData =
                            await prepareKoreksiCpptBlockchain(
                                walletAddress
                            );

                        const abi =
                            await fetchContractABI();

                        if (!abi) {
                            btnSubmitKoreksiCppt.disabled =
                                false;

                            return;
                        }

                        const contract =
                            new ethers.Contract(
                                CONTRACT_ADDRESS,
                                abi,
                                signer
                            );

                        const dataCppt =
                            buildDataCppt(
                                preparedData
                            );

                        /*
                        * LANGKAH 3
                        */
                        showLoading(
                            'Langkah 3/4: Konfirmasi Blockchain',
                            'Mohon setujui transaksi koreksiCPPT() melalui MetaMask...'
                        );

                        const tx =
                            await contract.koreksiCPPT(
                                preparedData
                                    .no_registrasi,

                                BigInt(
                                    preparedData.cppt_ke
                                ),

                                BigInt(
                                    preparedData
                                        .versi_sebelumnya
                                ),

                                BigInt(
                                    preparedData
                                        .versi_baru
                                ),

                                preparedData
                                    .tx_hash_versi_sebelumnya,

                                dataCppt
                            );

                        showLoading(
                            'Menunggu Konfirmasi Jaringan',
                            'Koreksi CPPT sedang dicatat pada blockchain...'
                        );

                        const receipt =
                            await tx.wait();

                        pastikanTransaksiBlockchainBerhasil(
                            receipt
                        );

                        /*
                        * LANGKAH 4
                        */
                        showLoading(
                            'Langkah 4/4: Menyimpan ke Database',
                            'Blockchain berhasil. Sistem sedang menyimpan versi koreksi dan transaction hash ke database...'
                        );

                        await simpanKoreksiCpptKeBackend(
                            tx.hash,
                            walletAddress
                        );

                        window.location.href =
                            CPPT_SHOW_URL;
                    } catch (error) {
                        btnSubmitKoreksiCppt.disabled =
                            false;

                        handleBlockchainError(
                            error
                        );
                    }
                }
            );
        </script>
    @endpush
</x-layouts.app>