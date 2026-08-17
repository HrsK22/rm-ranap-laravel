<x-layouts.app title="Otorisasi Wallet">

    {{-- Notifikasi berhasil --}}
    @if(session('success'))
        <div
            class="mb-6 flex items-start gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-700"
            role="alert"
        >
            <svg
                class="mt-0.5 h-5 w-5 shrink-0"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M5 13l4 4L19 7"
                />
            </svg>

            <p class="text-sm font-medium leading-relaxed">
                {{ session('success') }}
            </p>
        </div>
    @endif

    {{-- Notifikasi gagal --}}
    @if($errors->any())
        <div
            class="mb-6 flex items-start gap-3 rounded-lg border border-error/20 bg-error-container px-4 py-3 text-error"
            role="alert"
        >
            <svg
                class="mt-0.5 h-5 w-5 shrink-0"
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

            <p class="text-sm font-medium leading-relaxed">
                {{ $errors->first() }}
            </p>
        </div>
    @endif

    {{-- Judul halaman --}}
    <section class="mb-6">
        <h2 class="text-2xl font-semibold leading-tight text-on-surface sm:text-[28px]">
            Otorisasi Wallet
        </h2>

        <p class="mt-1 text-sm leading-relaxed text-on-surface-variant sm:text-base">
            Kelola otorisasi wallet Kepala Ruangan untuk proses finalisasi
            rekam medis pada blockchain.
        </p>
    </section>

    {{-- Pencarian --}}
    <section class="mb-6">
        <form
            method="GET"
            action="{{ route('admin.otorisasi-wallet.index') }}"
            class="w-full lg:max-w-2xl"
        >
            <x-ui.search-bar
                name="search"
                :value="$search"
                placeholder="Cari nama, NIP, email, atau wallet..."
            />
        </form>
    </section>

    {{-- Tabel Otorisasi Wallet --}}
    <x-ui.card :noPadding="true">
        <x-ui.table
            :headers="[
                ['label' => 'No.', 'classes' => 'w-16 text-center'],
                'Kepala Ruangan',
                'Wallet Aktif',
                'Pengajuan Wallet',
                'Status',
                ['label' => 'Aksi', 'classes' => 'text-center']
            ]"
        >
            @forelse($karus as $karu)
                @php
                    $pengajuanPending = $karu->pengajuanWallet->first();

                    if ($pengajuanPending) {
                        $status = 'Menunggu Persetujuan';
                        $statusColor = 'yellow';
                    } elseif ($karu->wallet_address) {
                        $status = 'Aktif';
                        $statusColor = 'green';
                    } else {
                        $status = 'Belum Ada Wallet';
                        $statusColor = 'gray';
                    }
                @endphp

                <tr
                    class="transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- No. --}}
                    <td class="px-6 py-5 text-center text-sm text-on-surface-variant">
                        {{ $karus->firstItem() + $loop->index }}
                    </td>

                    {{-- Kepala Ruangan --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 font-bold uppercase text-primary"
                            >
                                {{ substr($karu->nama_lengkap, 0, 1) }}
                            </div>

                            <div class="min-w-0">
                                <p class="font-semibold text-on-surface">
                                    {{ $karu->nama_lengkap }}
                                </p>

                                <p class="mt-0.5 text-xs text-on-surface-variant">
                                    NIP: {{ $karu->nip }}
                                </p>

                                <p class="mt-0.5 text-xs text-on-surface-variant">
                                    {{ $karu->email }}
                                </p>
                            </div>
                        </div>
                    </td>

                    {{-- Wallet Aktif --}}
                    <td class="px-6 py-5">
                        @if($karu->wallet_address)
                            <p
                                class="max-w-65 break-all font-mono text-xs text-on-surface"
                                title="{{ $karu->wallet_address }}"
                            >
                                {{ $karu->wallet_address }}
                            </p>
                        @else
                            <span class="text-sm text-on-surface-variant">
                                Belum ada
                            </span>
                        @endif
                    </td>

                    {{-- Pengajuan Wallet --}}
                    <td class="px-6 py-5">
                        @if($pengajuanPending)
                            <div class="space-y-2">
                                <p
                                    class="max-w-65 break-all font-mono text-xs text-on-surface"
                                    title="{{ $pengajuanPending->wallet_baru }}"
                                >
                                    {{ $pengajuanPending->wallet_baru }}
                                </p>

                                <x-ui.badge
                                    :color="$pengajuanPending->jenis === 'authorize'
                                        ? 'blue'
                                        : 'purple'"
                                >
                                    {{ $pengajuanPending->jenis === 'authorize'
                                        ? 'Otorisasi Baru'
                                        : 'Penggantian'
                                    }}
                                </x-ui.badge>
                            </div>
                        @else
                            <span class="text-sm text-on-surface-variant">
                                Tidak ada pengajuan
                            </span>
                        @endif
                    </td>

                    {{-- Status --}}
                    <td class="px-6 py-5">
                        <x-ui.badge :color="$statusColor">
                            {{ $status }}
                        </x-ui.badge>
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center gap-2">

                            @if($pengajuanPending)

                                {{-- Setujui / Sinkronkan --}}
                                <x-ui.action-button
                                    type="button"
                                    color="green"
                                    title="Setujui Pengajuan"
                                    aria-label="Setujui Pengajuan Wallet"
                                    class="btn-wallet-approve disabled:cursor-not-allowed disabled:opacity-50"
                                    data-pengajuan-id="{{ $pengajuanPending->id_pengajuan_wallet }}"
                                    data-jenis="{{ $pengajuanPending->jenis }}"
                                    data-wallet-lama="{{ $pengajuanPending->wallet_lama ?? '' }}"
                                    data-wallet-baru="{{ $pengajuanPending->wallet_baru }}"
                                    data-approve-url="{{ route(
                                        'admin.otorisasi-wallet.approve',
                                        $pengajuanPending->id_pengajuan_wallet
                                    ) }}"
                                    onclick="openApproveWalletModal(this)"
                                >
                                    <svg
                                        class="h-4 w-4"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M5 13l4 4L19 7"
                                        />
                                    </svg>
                                </x-ui.action-button>

                                {{-- Tolak --}}
                                <x-ui.action-button
                                    type="button"
                                    color="red"
                                    title="Tolak Pengajuan"
                                    aria-label="Tolak Pengajuan Wallet"
                                    class="btn-wallet-reject disabled:cursor-not-allowed disabled:opacity-50"
                                    data-pengajuan-id="{{ $pengajuanPending->id_pengajuan_wallet }}"
                                    data-reject-url="{{ route(
                                        'admin.otorisasi-wallet.reject',
                                        $pengajuanPending->id_pengajuan_wallet
                                    ) }}"
                                    onclick="openRejectWalletModal(this)"
                                >
                                    <svg
                                        class="h-4 w-4"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M6 18L18 6M6 6l12 12"
                                        />
                                    </svg>
                                </x-ui.action-button>

                            @elseif($karu->wallet_address)

                                {{-- Cabut Otorisasi / Sinkronkan Revoke --}}
                                <x-ui.action-button
                                    type="button"
                                    color="red"
                                    title="Cabut Otorisasi Wallet"
                                    aria-label="Cabut Otorisasi Wallet"
                                    class="btn-wallet-revoke disabled:cursor-not-allowed disabled:opacity-50"
                                    data-karu-id="{{ $karu->id_user }}"
                                    data-wallet="{{ $karu->wallet_address }}"
                                    data-revoke-url="{{ route(
                                        'admin.otorisasi-wallet.revoke',
                                        $karu->id_user
                                    ) }}"
                                    onclick="openRevokeWalletModal(this)"
                                >
                                    <span
                                        class="material-symbols-outlined text-[18px]"
                                        aria-hidden="true"
                                    >
                                        link_off
                                    </span>
                                </x-ui.action-button>

                            @else
                                <span class="text-sm text-on-surface-variant">
                                    -
                                </span>
                            @endif
                        </div>
                    </td>
                </tr>

            @empty
                <tr>
                    <td
                        colspan="6"
                        class="px-6 py-12 text-center text-sm text-on-surface-variant"
                    >
                        @if(filled($search))
                            Tidak ada Kepala Ruangan yang sesuai dengan pencarian.
                        @else
                            Belum ada akun Kepala Ruangan.
                        @endif
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-slot:footer>
            {{ $karus->links('components.ui.pagination') }}
        </x-slot:footer>
    </x-ui.card>


    {{-- Modal Setujui / Sinkronkan Approval --}}
    <x-ui.modal
        id="approveWalletModal"
        title="Setujui Pengajuan Wallet"
    >
        <div class="flex items-start gap-4">
            <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-green-50 text-green-700"
                aria-hidden="true"
            >
                <svg
                    class="h-6 w-6"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M5 13l4 4L19 7"
                    />
                </svg>
            </div>

            <div>
                <h4
                    id="approveWalletHeading"
                    class="text-base font-semibold text-on-surface"
                >
                    Konfirmasi Otorisasi Wallet
                </h4>

                <p
                    id="approveWalletMessage"
                    class="mt-1 text-sm leading-relaxed text-on-surface-variant"
                >
                    Pengajuan wallet akan diproses melalui Smart Contract
                    menggunakan MetaMask Admin.
                </p>
            </div>
        </div>

        <div
            class="mt-5 space-y-4 rounded-xl border border-outline-variant/20 bg-surface-container-low p-4"
        >
            <div
                id="approveWalletOldContainer"
                class="hidden"
            >
                <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                    Wallet Aktif Saat Ini
                </p>

                <p
                    id="approveWalletOld"
                    class="break-all rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-2 font-mono text-xs text-on-surface"
                ></p>
            </div>

            <div>
                <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                    Wallet yang Diajukan
                </p>

                <p
                    id="approveWalletNew"
                    class="break-all rounded-lg border border-primary/20 bg-primary/5 px-3 py-2 font-mono text-xs text-primary"
                ></p>
            </div>
        </div>

        <div
            class="mt-4 flex items-start gap-2 rounded-lg border border-primary/10 bg-primary/5 px-4 py-3"
        >
            <span
                class="material-symbols-outlined mt-0.5 shrink-0 text-[18px] text-primary"
                aria-hidden="true"
            >
                info
            </span>

            <p
                id="approveWalletBlockchainNoteText"
                class="text-xs leading-relaxed text-on-surface-variant"
            >
                Setelah dikonfirmasi, MetaMask akan meminta persetujuan
                transaksi blockchain.
            </p>
        </div>

        <x-slot name="footer">
            <x-ui.button
                type="button"
                variant="secondary"
                onclick="closeApproveWalletModal()"
            >
                Batal
            </x-ui.button>

            <x-ui.button
                type="button"
                variant="primary"
                id="approveWalletConfirmButton"
                onclick="confirmWalletApproval()"
            >
                Ya, Setujui
            </x-ui.button>
        </x-slot>
    </x-ui.modal>


    {{-- Modal konfirmasi Tolak --}}
    <x-ui.modal-confirmation
        id="rejectWalletModal"
    />


    {{-- Modal Cabut / Sinkronkan Revoke --}}
    <x-ui.modal
        id="revokeWalletModal"
        title="Cabut Otorisasi Wallet"
    >
        <div class="flex items-start gap-4">
            <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-error-container text-error"
                aria-hidden="true"
            >
                <span class="material-symbols-outlined text-[24px]">
                    link_off
                </span>
            </div>

            <div>
                <h4
                    id="revokeWalletHeading"
                    class="text-base font-semibold text-on-surface"
                >
                    Konfirmasi Pencabutan Otorisasi
                </h4>

                <p
                    id="revokeWalletMessage"
                    class="mt-1 text-sm leading-relaxed text-on-surface-variant"
                >
                    Wallet Kepala Ruangan akan kehilangan hak untuk melakukan
                    finalisasi rekam medis pada Smart Contract.
                </p>
            </div>
        </div>

        <div
            class="mt-5 rounded-xl border border-outline-variant/20 bg-surface-container-low p-4"
        >
            <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                Wallet yang Akan Dicabut
            </p>

            <p
                id="revokeWalletAddress"
                class="break-all rounded-lg border border-error/20 bg-error-container/20 px-3 py-2 font-mono text-xs text-on-surface"
            ></p>
        </div>

        <div
            class="mt-4 flex items-start gap-2 rounded-lg border border-error/20 bg-error-container/20 px-4 py-3"
        >
            <span
                class="material-symbols-outlined mt-0.5 shrink-0 text-[18px] text-error"
                aria-hidden="true"
            >
                warning
            </span>

            <p
                id="revokeWalletBlockchainNoteText"
                class="text-xs leading-relaxed text-on-surface-variant"
            >
                Setelah dikonfirmasi, MetaMask akan meminta persetujuan
                transaksi pencabutan otorisasi pada blockchain.
            </p>
        </div>

        <x-slot name="footer">
            <x-ui.button
                type="button"
                variant="secondary"
                onclick="closeRevokeWalletModal()"
            >
                Batal
            </x-ui.button>

            <x-ui.button
                type="button"
                variant="primary"
                id="revokeWalletConfirmButton"
                onclick="confirmWalletRevoke()"
            >
                Ya, Cabut
            </x-ui.button>
        </x-slot>
    </x-ui.modal>


    {{-- Modal loading --}}
    <x-ui.modal-loading
        id="walletLoadingModal"
        title="Memproses Otorisasi Wallet"
        description="Mohon tunggu sebentar..."
        note="Jangan menutup halaman atau mengganti akun MetaMask selama transaksi sedang diproses."
    />


    {{-- Modal error --}}
    <x-ui.modal
        id="walletErrorModal"
        title="Otorisasi Wallet Gagal"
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
                id="walletErrorMessage"
                class="text-sm font-medium leading-relaxed"
            ></p>
        </div>

        <x-slot name="footer">
            <x-ui.button
                type="button"
                variant="secondary"
                onclick="closeWalletErrorModal()"
            >
                Tutup
            </x-ui.button>
        </x-slot>
    </x-ui.modal>


    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/ethers/6.7.0/ethers.umd.min.js"></script>

        <script>
            const WALLET_CONTRACT_ADDRESS =
                @json(config('blockchain.contract_address'));

            const WALLET_EXPECTED_CHAIN_ID =
                BigInt(@json(config('blockchain.chain_id')));

            const WALLET_ADMIN_ADDRESS =
                @json(
                    Auth::user()->wallet_address
                        ? strtolower(Auth::user()->wallet_address)
                        : ''
                );

            const WALLET_INDEX_URL =
                @json(route('admin.otorisasi-wallet.index'));

            const WALLET_CSRF_TOKEN =
                @json(csrf_token());

            const WALLET_APPROVAL_STORAGE_PREFIX =
                'otorisasi_wallet_tx_';

            const WALLET_REVOKE_STORAGE_PREFIX =
                'otorisasi_wallet_revoke_tx_';

            let selectedApprovalButton = null;
            let selectedRevokeButton = null;


            /*
            |--------------------------------------------------------------------------
            | Modal Helpers
            |--------------------------------------------------------------------------
            */

            function openWalletModal(id) {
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


            function closeWalletModal(id) {
                const modal =
                    document.getElementById(id);

                if (!modal) {
                    return;
                }

                modal.classList.remove('flex');
                modal.classList.add('hidden');

                document.body.style.overflow = '';
            }


            /*
            |--------------------------------------------------------------------------
            | Modal Approval
            |--------------------------------------------------------------------------
            */

            function openApproveWalletModal(button) {
                selectedApprovalButton = button;

                const approvalData =
                    getApprovalData(button);

                const recovered =
                    getPendingWalletTransaction(
                        approvalData.pengajuanId
                    );

                const titleElement =
                    document.getElementById(
                        'approveWalletModal_title'
                    );

                const headingElement =
                    document.getElementById(
                        'approveWalletHeading'
                    );

                const messageElement =
                    document.getElementById(
                        'approveWalletMessage'
                    );

                const confirmButton =
                    document.getElementById(
                        'approveWalletConfirmButton'
                    );

                const oldContainer =
                    document.getElementById(
                        'approveWalletOldContainer'
                    );

                const oldWallet =
                    document.getElementById(
                        'approveWalletOld'
                    );

                const newWallet =
                    document.getElementById(
                        'approveWalletNew'
                    );

                const noteText =
                    document.getElementById(
                        'approveWalletBlockchainNoteText'
                    );

                newWallet.textContent =
                    approvalData.walletBaru;

                if (approvalData.walletLama) {
                    oldContainer.classList.remove(
                        'hidden'
                    );

                    oldWallet.textContent =
                        approvalData.walletLama;
                } else {
                    oldContainer.classList.add(
                        'hidden'
                    );

                    oldWallet.textContent = '';
                }

                if (
                    recovered
                    && recovered.txHash
                ) {
                    titleElement.textContent =
                        'Sinkronkan Transaksi Blockchain';

                    headingElement.textContent =
                        'Transaksi Blockchain Ditemukan';

                    messageElement.textContent =
                        'Transaksi blockchain sebelumnya sudah dikirim, tetapi belum berhasil disinkronkan dengan database.';

                    confirmButton.textContent =
                        'Ya, Sinkronkan';

                    noteText.textContent =
                        'Sistem tidak akan mengirim transaksi blockchain baru. Transaction hash sebelumnya akan diverifikasi kembali oleh Laravel.';

                    openWalletModal(
                        'approveWalletModal'
                    );

                    return;
                }

                titleElement.textContent =
                    'Setujui Pengajuan Wallet';

                headingElement.textContent =
                    approvalData.jenis === 'authorize'
                        ? 'Konfirmasi Otorisasi Wallet'
                        : 'Konfirmasi Penggantian Wallet';

                messageElement.textContent =
                    approvalData.jenis === 'authorize'
                        ? 'Wallet baru akan diotorisasi sebagai wallet Kepala Ruangan pada Smart Contract.'
                        : 'Wallet aktif saat ini akan diganti dengan wallet baru pada Smart Contract.';

                confirmButton.textContent =
                    'Ya, Setujui';

                noteText.textContent =
                    'Setelah dikonfirmasi, MetaMask akan meminta persetujuan transaksi blockchain menggunakan wallet Admin.';

                openWalletModal(
                    'approveWalletModal'
                );
            }


            function closeApproveWalletModal() {
                closeWalletModal(
                    'approveWalletModal'
                );

                selectedApprovalButton = null;
            }


            function confirmWalletApproval() {
                if (!selectedApprovalButton) {
                    closeWalletModal(
                        'approveWalletModal'
                    );

                    showWalletError(
                        'Data pengajuan wallet tidak tersedia.'
                    );

                    return;
                }

                const button =
                    selectedApprovalButton;

                selectedApprovalButton = null;

                closeWalletModal(
                    'approveWalletModal'
                );

                processWalletApproval(button);
            }


            /*
            |--------------------------------------------------------------------------
            | Modal Reject
            |--------------------------------------------------------------------------
            */

            function openRejectWalletModal(button) {
                const rejectUrl =
                    button.dataset.rejectUrl;

                if (!rejectUrl) {
                    showWalletError(
                        'URL penolakan pengajuan wallet tidak tersedia.'
                    );

                    return;
                }

                openConfirmationModal({
                    actionUrl: rejectUrl,
                    method: 'PATCH',
                    title: 'Tolak Pengajuan Wallet',
                    message:
                        'Apakah Anda yakin ingin menolak pengajuan wallet ini?',
                    confirmText: 'Ya, Tolak',
                    modalId: 'rejectWalletModal'
                });
            }


            /*
            |--------------------------------------------------------------------------
            | Modal Revoke
            |--------------------------------------------------------------------------
            */

            function openRevokeWalletModal(button) {
                selectedRevokeButton = button;

                const revokeData =
                    getRevokeData(button);

                const recovered =
                    getPendingRevokeTransaction(
                        revokeData.karuId
                    );

                const titleElement =
                    document.getElementById(
                        'revokeWalletModal_title'
                    );

                const headingElement =
                    document.getElementById(
                        'revokeWalletHeading'
                    );

                const messageElement =
                    document.getElementById(
                        'revokeWalletMessage'
                    );

                const walletElement =
                    document.getElementById(
                        'revokeWalletAddress'
                    );

                const confirmButton =
                    document.getElementById(
                        'revokeWalletConfirmButton'
                    );

                const noteText =
                    document.getElementById(
                        'revokeWalletBlockchainNoteText'
                    );

                walletElement.textContent =
                    revokeData.wallet;

                if (
                    recovered
                    && recovered.txHash
                ) {
                    titleElement.textContent =
                        'Sinkronkan Pencabutan Wallet';

                    headingElement.textContent =
                        'Transaksi Blockchain Ditemukan';

                    messageElement.textContent =
                        'Transaksi pencabutan sebelumnya sudah dikirim ke blockchain, tetapi belum berhasil disinkronkan dengan database.';

                    confirmButton.textContent =
                        'Ya, Sinkronkan';

                    noteText.textContent =
                        'Sistem tidak akan mengirim transaksi revoke baru. Transaction hash sebelumnya akan diverifikasi kembali oleh Laravel.';

                    openWalletModal(
                        'revokeWalletModal'
                    );

                    return;
                }

                titleElement.textContent =
                    'Cabut Otorisasi Wallet';

                headingElement.textContent =
                    'Konfirmasi Pencabutan Otorisasi';

                messageElement.textContent =
                    'Wallet Kepala Ruangan akan kehilangan hak untuk melakukan finalisasi rekam medis pada Smart Contract.';

                confirmButton.textContent =
                    'Ya, Cabut';

                noteText.textContent =
                    'Setelah dikonfirmasi, MetaMask akan meminta persetujuan transaksi revokeFinalizer() menggunakan wallet Admin.';

                openWalletModal(
                    'revokeWalletModal'
                );
            }


            function closeRevokeWalletModal() {
                closeWalletModal(
                    'revokeWalletModal'
                );

                selectedRevokeButton = null;
            }


            function confirmWalletRevoke() {
                if (!selectedRevokeButton) {
                    closeWalletModal(
                        'revokeWalletModal'
                    );

                    showWalletError(
                        'Data pencabutan wallet tidak tersedia.',
                        'Pencabutan Otorisasi Gagal'
                    );

                    return;
                }

                const button =
                    selectedRevokeButton;

                selectedRevokeButton = null;

                closeWalletModal(
                    'revokeWalletModal'
                );

                processWalletRevoke(button);
            }


            /*
            |--------------------------------------------------------------------------
            | Modal Loading
            |--------------------------------------------------------------------------
            */

            function showWalletLoading(
                title,
                description
            ) {
                document.getElementById(
                    'walletLoadingModal_title'
                ).textContent = title;

                document.getElementById(
                    'walletLoadingModal_description'
                ).textContent = description;

                openWalletModal(
                    'walletLoadingModal'
                );
            }


            function hideWalletLoading() {
                closeWalletModal(
                    'walletLoadingModal'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Modal Error
            |--------------------------------------------------------------------------
            */

            function showWalletError(
                message,
                title = 'Otorisasi Wallet Gagal'
            ) {
                hideWalletLoading();

                document.getElementById(
                    'walletErrorModal_title'
                ).textContent = title;

                document.getElementById(
                    'walletErrorMessage'
                ).textContent = message;

                openWalletModal(
                    'walletErrorModal'
                );
            }


            function closeWalletErrorModal() {
                closeWalletModal(
                    'walletErrorModal'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Approval Recovery Storage
            |--------------------------------------------------------------------------
            */

            function getWalletStorageKey(
                pengajuanId
            ) {
                return WALLET_APPROVAL_STORAGE_PREFIX
                    + pengajuanId;
            }


            function savePendingWalletTransaction(
                approvalData,
                txHash
            ) {
                localStorage.setItem(
                    getWalletStorageKey(
                        approvalData.pengajuanId
                    ),
                    JSON.stringify({
                        txHash: txHash,
                        jenis:
                            approvalData.jenis,
                        walletLama:
                            approvalData.walletLama,
                        walletBaru:
                            approvalData.walletBaru,
                        approveUrl:
                            approvalData.approveUrl
                    })
                );
            }


            function getPendingWalletTransaction(
                pengajuanId
            ) {
                const raw =
                    localStorage.getItem(
                        getWalletStorageKey(
                            pengajuanId
                        )
                    );

                if (!raw) {
                    return null;
                }

                try {
                    return JSON.parse(raw);
                } catch (error) {
                    localStorage.removeItem(
                        getWalletStorageKey(
                            pengajuanId
                        )
                    );

                    return null;
                }
            }


            function clearPendingWalletTransaction(
                pengajuanId
            ) {
                localStorage.removeItem(
                    getWalletStorageKey(
                        pengajuanId
                    )
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Revoke Recovery Storage
            |--------------------------------------------------------------------------
            */

            function getRevokeStorageKey(
                karuId
            ) {
                return WALLET_REVOKE_STORAGE_PREFIX
                    + karuId;
            }


            function savePendingRevokeTransaction(
                revokeData,
                txHash
            ) {
                localStorage.setItem(
                    getRevokeStorageKey(
                        revokeData.karuId
                    ),
                    JSON.stringify({
                        txHash: txHash,
                        wallet:
                            revokeData.wallet,
                        revokeUrl:
                            revokeData.revokeUrl
                    })
                );
            }


            function getPendingRevokeTransaction(
                karuId
            ) {
                const raw =
                    localStorage.getItem(
                        getRevokeStorageKey(
                            karuId
                        )
                    );

                if (!raw) {
                    return null;
                }

                try {
                    return JSON.parse(raw);
                } catch (error) {
                    localStorage.removeItem(
                        getRevokeStorageKey(
                            karuId
                        )
                    );

                    return null;
                }
            }


            function clearPendingRevokeTransaction(
                karuId
            ) {
                localStorage.removeItem(
                    getRevokeStorageKey(
                        karuId
                    )
                );
            }


            /*
            |--------------------------------------------------------------------------
            | General Blockchain Helpers
            |--------------------------------------------------------------------------
            */

            async function fetchWalletContractAbi() {
                const response =
                    await fetch(
                        '/contracts/RekamMedis.json'
                    );

                if (!response.ok) {
                    throw new Error(
                        'Gagal memuat ABI Smart Contract.'
                    );
                }

                const artifact =
                    await response.json();

                if (
                    !artifact.abi
                    || !Array.isArray(
                        artifact.abi
                    )
                ) {
                    throw new Error(
                        'ABI Smart Contract tidak valid.'
                    );
                }

                return artifact.abi;
            }


            function getApprovalData(button) {
                return {
                    pengajuanId:
                        button.dataset.pengajuanId,

                    jenis:
                        button.dataset.jenis,

                    walletLama:
                        button.dataset.walletLama || '',

                    walletBaru:
                        button.dataset.walletBaru,

                    approveUrl:
                        button.dataset.approveUrl
                };
            }


            function getRevokeData(button) {
                return {
                    karuId:
                        button.dataset.karuId,

                    wallet:
                        button.dataset.wallet,

                    revokeUrl:
                        button.dataset.revokeUrl
                };
            }


            async function syncWalletApprovalToBackend(
                approveUrl,
                txHash
            ) {
                return sendWalletTransactionToBackend(
                    approveUrl,
                    txHash,
                    'Backend gagal memverifikasi transaksi blockchain.'
                );
            }


            async function syncWalletRevokeToBackend(
                revokeUrl,
                txHash
            ) {
                return sendWalletTransactionToBackend(
                    revokeUrl,
                    txHash,
                    'Backend gagal memverifikasi transaksi pencabutan wallet.'
                );
            }


            async function sendWalletTransactionToBackend(
                url,
                txHash,
                fallbackMessage
            ) {
                const response =
                    await fetch(
                        url,
                        {
                            method: 'PATCH',

                            headers: {
                                'Content-Type':
                                    'application/json',

                                'Accept':
                                    'application/json',

                                'X-CSRF-TOKEN':
                                    WALLET_CSRF_TOKEN
                            },

                            body: JSON.stringify({
                                tx_hash: txHash
                            })
                        }
                    );

                let data = null;

                try {
                    data =
                        await response.json();
                } catch (error) {
                    throw new Error(
                        'Respons backend tidak valid.'
                    );
                }

                if (
                    !response.ok
                    || !data.success
                ) {
                    throw new Error(
                        data.message
                        || fallbackMessage
                    );
                }

                return data;
            }


            /*
            |--------------------------------------------------------------------------
            | Approval Preflight
            |--------------------------------------------------------------------------
            */

            async function validateApprovalPreflight(
                contract,
                approvalData
            ) {
                if (
                    !ethers.isAddress(
                        approvalData.walletBaru
                    )
                ) {
                    throw new Error(
                        'Wallet baru pada pengajuan tidak valid.'
                    );
                }

                if (
                    approvalData.jenis
                    === 'authorize'
                ) {
                    const sudahAuthorized =
                        await contract
                            .authorizedFinalizers(
                                approvalData.walletBaru
                            );

                    if (sudahAuthorized) {
                        throw new Error(
                            'Wallet baru sudah terotorisasi pada Smart Contract.'
                        );
                    }

                    return;
                }

                if (
                    approvalData.jenis
                    === 'replace'
                ) {
                    if (
                        !ethers.isAddress(
                            approvalData.walletLama
                        )
                    ) {
                        throw new Error(
                            'Wallet lama pada pengajuan tidak valid.'
                        );
                    }

                    const walletLamaAktif =
                        await contract
                            .authorizedFinalizers(
                                approvalData.walletLama
                            );

                    if (!walletLamaAktif) {
                        throw new Error(
                            'Wallet lama sudah tidak terotorisasi pada Smart Contract.'
                        );
                    }

                    const walletBaruAktif =
                        await contract
                            .authorizedFinalizers(
                                approvalData.walletBaru
                            );

                    if (walletBaruAktif) {
                        throw new Error(
                            'Wallet baru sudah terotorisasi pada Smart Contract.'
                        );
                    }

                    return;
                }

                throw new Error(
                    'Jenis pengajuan wallet tidak valid.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Connect Admin Contract
            |--------------------------------------------------------------------------
            */

            async function getAdminWalletContract() {
                if (
                    typeof ethers
                    === 'undefined'
                ) {
                    throw new Error(
                        'Library Ethers.js gagal dimuat.'
                    );
                }

                if (!window.ethereum) {
                    throw new Error(
                        'MetaMask tidak terdeteksi pada browser.'
                    );
                }

                if (!WALLET_ADMIN_ADDRESS) {
                    throw new Error(
                        'Wallet Admin belum terdaftar pada sistem.'
                    );
                }

                if (
                    !ethers.isAddress(
                        WALLET_CONTRACT_ADDRESS
                    )
                ) {
                    throw new Error(
                        'Alamat Smart Contract RekamMedis tidak valid.'
                    );
                }

                const provider =
                    new ethers.BrowserProvider(
                        window.ethereum
                    );

                await provider.send(
                    'eth_requestAccounts',
                    []
                );

                const network =
                    await provider.getNetwork();

                if (
                    network.chainId
                    !== WALLET_EXPECTED_CHAIN_ID
                ) {
                    throw new Error(
                        'MetaMask harus menggunakan jaringan Ethereum Sepolia.'
                    );
                }

                const signer =
                    await provider.getSigner();

                const signerAddress =
                    await signer.getAddress();

                if (
                    signerAddress.toLowerCase()
                    !== WALLET_ADMIN_ADDRESS
                ) {
                    throw new Error(
                        'Wallet MetaMask yang aktif tidak sesuai dengan wallet Admin.'
                    );
                }

                const abi =
                    await fetchWalletContractAbi();

                const contract =
                    new ethers.Contract(
                        WALLET_CONTRACT_ADDRESS,
                        abi,
                        signer
                    );

                const ownerAddress =
                    await contract.owner();

                if (
                    ownerAddress.toLowerCase()
                    !== signerAddress.toLowerCase()
                ) {
                    throw new Error(
                        'Wallet MetaMask yang aktif bukan owner Smart Contract RekamMedis.'
                    );
                }

                return contract;
            }


            /*
            |--------------------------------------------------------------------------
            | Process Approval
            |--------------------------------------------------------------------------
            */

            async function processWalletApproval(
                button
            ) {
                const approvalData =
                    getApprovalData(button);

                const recoveredTransaction =
                    getPendingWalletTransaction(
                        approvalData.pengajuanId
                    );

                if (
                    recoveredTransaction
                    && recoveredTransaction.txHash
                ) {
                    button.disabled = true;

                    try {
                        showWalletLoading(
                            'Memulihkan Transaksi',
                            'Sistem sedang memverifikasi transaksi blockchain sebelumnya dan menyinkronkannya dengan database...'
                        );

                        await syncWalletApprovalToBackend(
                            approvalData.approveUrl,
                            recoveredTransaction.txHash
                        );

                        clearPendingWalletTransaction(
                            approvalData.pengajuanId
                        );

                        window.location.href =
                            WALLET_INDEX_URL;

                    } catch (error) {
                        button.disabled = false;

                        handleWalletApprovalError(
                            error,
                            approvalData
                        );
                    }

                    return;
                }

                button.disabled = true;

                try {
                    showWalletLoading(
                        'Memverifikasi Wallet Admin',
                        'Menghubungkan MetaMask dan memverifikasi wallet owner Smart Contract...'
                    );

                    const contract =
                        await getAdminWalletContract();

                    await validateApprovalPreflight(
                        contract,
                        approvalData
                    );

                    showWalletLoading(
                        'Konfirmasi MetaMask',
                        approvalData.jenis === 'authorize'
                            ? 'Setujui transaksi authorizeFinalizer() melalui MetaMask.'
                            : 'Setujui transaksi replaceFinalizer() melalui MetaMask.'
                    );

                    let transaction;

                    if (
                        approvalData.jenis
                        === 'authorize'
                    ) {
                        transaction =
                            await contract
                                .authorizeFinalizer(
                                    approvalData.walletBaru
                                );
                    } else {
                        transaction =
                            await contract
                                .replaceFinalizer(
                                    approvalData.walletLama,
                                    approvalData.walletBaru
                                );
                    }

                    savePendingWalletTransaction(
                        approvalData,
                        transaction.hash
                    );

                    showWalletLoading(
                        'Menunggu Konfirmasi Jaringan',
                        'Transaksi otorisasi wallet sedang dikonfirmasi pada jaringan Sepolia...'
                    );

                    const receipt =
                        await transaction.wait();

                    if (
                        !receipt
                        || Number(
                            receipt.status
                        ) !== 1
                    ) {
                        clearPendingWalletTransaction(
                            approvalData.pengajuanId
                        );

                        throw new Error(
                            'Transaksi blockchain gagal atau mengalami revert.'
                        );
                    }

                    showWalletLoading(
                        'Memverifikasi Transaksi',
                        'Blockchain berhasil. Laravel sedang memverifikasi transaksi dan memperbarui wallet aktif Kepala Ruangan...'
                    );

                    await syncWalletApprovalToBackend(
                        approvalData.approveUrl,
                        transaction.hash
                    );

                    clearPendingWalletTransaction(
                        approvalData.pengajuanId
                    );

                    window.location.href =
                        WALLET_INDEX_URL;

                } catch (error) {
                    button.disabled = false;

                    if (
                        error?.receipt
                        && Number(
                            error.receipt.status
                        ) === 0
                    ) {
                        clearPendingWalletTransaction(
                            approvalData.pengajuanId
                        );
                    }

                    handleWalletApprovalError(
                        error,
                        approvalData
                    );
                }
            }


            function handleWalletApprovalError(
                error,
                approvalData
            ) {
                console.error(
                    'Wallet Authorization Error:',
                    error
                );

                let message =
                    getWalletErrorMessage(
                        error,
                        'Transaksi dibatalkan melalui MetaMask. Pengajuan wallet tetap menunggu persetujuan.'
                    );

                if (
                    message
                        .toLowerCase()
                        .includes(
                            'gagal atau mengalami revert'
                        )
                ) {
                    clearPendingWalletTransaction(
                        approvalData.pengajuanId
                    );
                }

                showWalletError(
                    message,
                    'Otorisasi Wallet Gagal'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Process Revoke
            |--------------------------------------------------------------------------
            */

            async function processWalletRevoke(
                button
            ) {
                const revokeData =
                    getRevokeData(button);

                const recoveredTransaction =
                    getPendingRevokeTransaction(
                        revokeData.karuId
                    );

                if (
                    recoveredTransaction
                    && recoveredTransaction.txHash
                ) {
                    button.disabled = true;

                    try {
                        showWalletLoading(
                            'Memulihkan Transaksi',
                            'Sistem sedang memverifikasi transaksi pencabutan sebelumnya dan menyinkronkannya dengan database...'
                        );

                        await syncWalletRevokeToBackend(
                            revokeData.revokeUrl,
                            recoveredTransaction.txHash
                        );

                        clearPendingRevokeTransaction(
                            revokeData.karuId
                        );

                        window.location.href =
                            WALLET_INDEX_URL;

                    } catch (error) {
                        button.disabled = false;

                        handleWalletRevokeError(
                            error,
                            revokeData
                        );
                    }

                    return;
                }

                button.disabled = true;

                try {
                    if (
                        !ethers.isAddress(
                            revokeData.wallet
                        )
                    ) {
                        throw new Error(
                            'Wallet aktif Kepala Ruangan tidak valid.'
                        );
                    }

                    showWalletLoading(
                        'Memverifikasi Wallet Admin',
                        'Menghubungkan MetaMask dan memverifikasi wallet owner Smart Contract...'
                    );

                    const contract =
                        await getAdminWalletContract();

                    const masihAuthorized =
                        await contract
                            .authorizedFinalizers(
                                revokeData.wallet
                            );

                    if (!masihAuthorized) {
                        throw new Error(
                            'Wallet Kepala Ruangan sudah tidak terotorisasi pada Smart Contract.'
                        );
                    }

                    showWalletLoading(
                        'Konfirmasi MetaMask',
                        'Setujui transaksi revokeFinalizer() melalui MetaMask.'
                    );

                    const transaction =
                        await contract
                            .revokeFinalizer(
                                revokeData.wallet
                            );

                    savePendingRevokeTransaction(
                        revokeData,
                        transaction.hash
                    );

                    showWalletLoading(
                        'Menunggu Konfirmasi Jaringan',
                        'Transaksi pencabutan otorisasi sedang dikonfirmasi pada jaringan Sepolia...'
                    );

                    const receipt =
                        await transaction.wait();

                    if (
                        !receipt
                        || Number(
                            receipt.status
                        ) !== 1
                    ) {
                        clearPendingRevokeTransaction(
                            revokeData.karuId
                        );

                        throw new Error(
                            'Transaksi blockchain gagal atau mengalami revert.'
                        );
                    }

                    showWalletLoading(
                        'Memverifikasi Transaksi',
                        'Blockchain berhasil. Laravel sedang memverifikasi transaksi dan mencabut wallet aktif Kepala Ruangan...'
                    );

                    await syncWalletRevokeToBackend(
                        revokeData.revokeUrl,
                        transaction.hash
                    );

                    clearPendingRevokeTransaction(
                        revokeData.karuId
                    );

                    window.location.href =
                        WALLET_INDEX_URL;

                } catch (error) {
                    button.disabled = false;

                    if (
                        error?.receipt
                        && Number(
                            error.receipt.status
                        ) === 0
                    ) {
                        clearPendingRevokeTransaction(
                            revokeData.karuId
                        );
                    }

                    handleWalletRevokeError(
                        error,
                        revokeData
                    );
                }
            }


            function handleWalletRevokeError(
                error,
                revokeData
            ) {
                console.error(
                    'Wallet Revoke Error:',
                    error
                );

                const message =
                    getWalletErrorMessage(
                        error,
                        'Transaksi pencabutan dibatalkan melalui MetaMask. Wallet Kepala Ruangan tetap aktif.'
                    );

                if (
                    message
                        .toLowerCase()
                        .includes(
                            'gagal atau mengalami revert'
                        )
                ) {
                    clearPendingRevokeTransaction(
                        revokeData.karuId
                    );
                }

                showWalletError(
                    message,
                    'Pencabutan Otorisasi Gagal'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Error Message Helper
            |--------------------------------------------------------------------------
            */

            function getWalletErrorMessage(
                error,
                rejectedMessage
            ) {
                if (
                    error?.code ===
                        'ACTION_REJECTED'
                    || error?.code === 4001
                ) {
                    return rejectedMessage;
                }

                if (error?.reason) {
                    return error.reason;
                }

                if (error?.shortMessage) {
                    return error.shortMessage;
                }

                if (error?.message) {
                    return error.message;
                }

                return 'Terjadi kesalahan saat memproses transaksi wallet.';
            }


            /*
            |--------------------------------------------------------------------------
            | Recovery Indicators
            |--------------------------------------------------------------------------
            */

            document.addEventListener(
                'DOMContentLoaded',
                function () {

                    /*
                     * Approval recovery:
                     * ✓ → ↻
                     */
                    document
                        .querySelectorAll(
                            '.btn-wallet-approve'
                        )
                        .forEach(function (button) {
                            const pengajuanId =
                                button.dataset.pengajuanId;

                            const recovered =
                                getPendingWalletTransaction(
                                    pengajuanId
                                );

                            if (
                                !recovered
                                || !recovered.txHash
                            ) {
                                return;
                            }

                            setSyncIcon(button);

                            button.title =
                                'Sinkronkan Transaksi Blockchain';

                            button.setAttribute(
                                'aria-label',
                                'Sinkronkan Transaksi Blockchain'
                            );

                            const rejectButton =
                                document.querySelector(
                                    `.btn-wallet-reject[data-pengajuan-id="${pengajuanId}"]`
                                );

                            if (rejectButton) {
                                rejectButton.disabled =
                                    true;

                                rejectButton.title =
                                    'Pengajuan tidak dapat ditolak karena terdapat transaksi blockchain yang perlu disinkronkan.';
                            }
                        });


                    /*
                     * Revoke recovery:
                     * link_off → ↻
                     */
                    document
                        .querySelectorAll(
                            '.btn-wallet-revoke'
                        )
                        .forEach(function (button) {
                            const karuId =
                                button.dataset.karuId;

                            const recovered =
                                getPendingRevokeTransaction(
                                    karuId
                                );

                            if (
                                !recovered
                                || !recovered.txHash
                            ) {
                                return;
                            }

                            setSyncIcon(button);

                            button.title =
                                'Sinkronkan Pencabutan Wallet';

                            button.setAttribute(
                                'aria-label',
                                'Sinkronkan Pencabutan Wallet'
                            );
                        });
                }
            );


            function setSyncIcon(button) {
                button.innerHTML = `
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M4 4v6h6M20 20v-6h-6M5.5 15a7 7 0 0011.5 2M18.5 9A7 7 0 007 7"
                        />
                    </svg>
                `;
            }
        </script>
    @endpush

</x-layouts.app>