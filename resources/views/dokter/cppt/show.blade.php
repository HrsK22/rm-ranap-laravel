<x-layouts.app title="Verifikasi Data CPPT">

    @php
        $statusBlockchain = $pendaftaran
            ->rekamMedisBlockchain
            ?->status_blockchain;

        $bolehVerifikasiCppt = !in_array(
            $statusBlockchain,
            [
                'pending_krm',
                'finalized',
            ],
            true
        );
    @endphp

    {{-- Notifikasi --}}
    @if(session('success'))
        <div
            role="alert"
            class="mb-6 rounded-lg border border-primary/20 bg-primary/10 px-4 py-3 text-sm font-medium text-primary"
        >
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div
            role="alert"
            class="mb-6 rounded-lg border border-error/20 bg-error-container/30 px-4 py-3 text-sm font-medium text-error"
        >
            {{ session('error') }}
        </div>
    @endif

    {{-- Judul halaman --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">
                Verifikasi CPPT
            </h1>

            <p class="mt-1 text-sm text-on-surface-variant">
                Periksa isi catatan SOAP dan lakukan verifikasi CPPT menggunakan
                wallet DPJP yang terdaftar.
            </p>
        </div>

        <x-ui.button
            variant="secondary"
            as="a"
            href="{{ route('dokter.cppt.index') }}"
        >
            <svg
                class="mr-2 h-4 w-4"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M15 19l-7-7 7-7"
                />
            </svg>

            Kembali
        </x-ui.button>
    </div>

    {{-- Informasi pasien --}}
    <x-ui.card>
        <div class="flex flex-col gap-5">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-primary/10 text-primary"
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
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                            />
                        </svg>
                    </div>

                    <div class="min-w-0">
                        <h2 class="text-xl font-bold text-on-surface">
                            {{ $pendaftaran->pasien->nama_lengkap }}
                        </h2>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            No. RM:
                            <span class="font-semibold text-on-surface">
                                {{ $pendaftaran->pasien->no_rm }}
                            </span>
                        </p>
                    </div>
                </div>

                <span
                    class="inline-flex w-fit items-center rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary"
                >
                    {{ $pendaftaran->status_perawatan }}
                </span>
            </div>

            <div class="grid grid-cols-1 gap-5 border-t border-outline-variant/20 pt-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Nomor Registrasi
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->no_registrasi }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Ruangan / Bed
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->kasur?->ruangan?->nama_ruangan ?? '-' }}
                    </p>

                    <p class="mt-0.5 text-xs text-on-surface-variant">
                        Bed {{ $pendaftaran->kasur?->nomor_kasur ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Status Blockchain
                    </p>

                    <p class="mt-1 text-sm font-semibold uppercase text-on-surface">
                        {{ $statusBlockchain ?? 'Belum tersedia' }}
                    </p>
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- Informasi dokumen terkunci --}}
    @if(!$bolehVerifikasiCppt)
        <div
            class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
        >
            Verifikasi CPPT tidak tersedia karena rekam medis sudah berada
            pada status

            <span class="font-semibold uppercase">
                {{ $statusBlockchain }}
            </span>.
        </div>
    @endif

    {{-- Riwayat CPPT --}}
    <x-ui.card
        title="Riwayat Catatan Perkembangan Pasien Terintegrasi"
        description="Periksa SOAP, versi dokumen, bukti pencatatan blockchain, dan status verifikasi setiap CPPT."
        :noPadding="true"
    >
        <x-ui.table
            :headers="[
                [
                    'label' => 'Catatan dan Petugas',
                    'classes' => 'w-64'
                ],
                'SOAP dan Instruksi',
                [
                    'label' => 'Status Verifikasi',
                    'classes' => 'w-56 text-center'
                ],
            ]"
        >
            @forelse($cppts as $cppt)
                @php
                    /*
                     * Status versi CPPT sekarang ditentukan
                     * langsung oleh field is_active.
                     */
                    $isCpptAktif =
                        (bool) $cppt->is_active;

                    /*
                     * CPPT siap diverifikasi blockchain apabila
                     * versi tersebut sudah memiliki transaction hash
                     * pencatatan.
                     */
                    $siapBlockchain =
                        !empty($cppt->tx_hash);

                    $bisaDiverifikasi =
                        $bolehVerifikasiCppt &&
                        $isCpptAktif &&
                        !$cppt->is_verified_dpjp &&
                        $siapBlockchain;
                @endphp

                <tr
                    class="align-top transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Catatan dan pembuat --}}
                    <td class="whitespace-normal px-6 py-5">

                        <div class="flex flex-wrap gap-2">
                            <span
                                class="inline-flex items-center rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary"
                            >
                                CPPT {{ $cppt->cppt_ke }}
                            </span>

                            <span
                                class="inline-flex items-center rounded-full bg-surface-container-high px-2.5 py-1 text-xs font-semibold text-on-surface-variant"
                            >
                                Versi {{ $cppt->versi }}
                            </span>
                        </div>

                        <p class="mt-4 font-semibold text-on-surface">
                            {{ $cppt->waktu_catatan->format('d M Y') }}
                        </p>

                        <p class="mt-1 text-sm font-medium text-primary">
                            {{ $cppt->waktu_catatan->format('H:i') }} WIB
                        </p>

                        <div class="mt-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                {{ $cppt->pembuat->role ?? '-' }}
                            </p>

                            <p class="mt-1 text-sm font-medium text-on-surface">
                                {{ $cppt->pembuat->nama_lengkap ?? '-' }}
                            </p>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            @if($cppt->is_koreksi)
                                <span
                                    class="inline-flex items-center rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary"
                                >
                                    Koreksi
                                </span>
                            @else
                                <span
                                    class="inline-flex items-center rounded-full bg-surface-container-high px-2.5 py-1 text-xs font-semibold text-on-surface-variant"
                                >
                                    Versi Awal
                                </span>
                            @endif

                            @if($isCpptAktif)
                                <span
                                    class="inline-flex items-center rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary"
                                >
                                    Aktif
                                </span>
                            @else
                                <span
                                    class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700"
                                >
                                    Tidak Aktif
                                </span>
                            @endif
                        </div>

                        @if($cppt->is_koreksi && $cppt->cpptAsal)
                            <div
                                class="mt-3 rounded-lg border border-primary/15 bg-primary/5 px-3 py-2"
                            >
                                <p class="text-xs leading-relaxed text-on-surface-variant">
                                    Koreksi dari

                                    <span class="font-semibold text-on-surface">
                                        CPPT {{ $cppt->cpptAsal->cppt_ke }}
                                        Versi {{ $cppt->cpptAsal->versi }}
                                    </span>
                                </p>

                                <p class="mt-1 text-xs leading-relaxed text-on-surface-variant">
                                    {{ $cppt->cpptAsal->waktu_catatan?->format('d M Y, H:i') ?? '-' }}
                                    WIB
                                </p>

                                @if($cppt->cpptAsal->pembuat)
                                    <p class="mt-1 text-xs leading-relaxed text-on-surface-variant">
                                        Dibuat oleh

                                        <span class="font-medium text-on-surface">
                                            {{ $cppt->cpptAsal->pembuat->nama_lengkap ?? '-' }}
                                        </span>
                                    </p>
                                @endif
                            </div>
                        @endif
                    </td>

                    {{-- SOAP, instruksi, bukti blockchain --}}
                    <td class="min-w-130 whitespace-normal px-6 py-4">
                        <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">

                            {{-- Subjektif --}}
                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-2.5"
                            >
                                <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                    Subjektif
                                </p>

                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">
                                    {{ trim($cppt->subjektif ?: '-') }}
                                </p>
                            </div>

                            {{-- Objektif --}}
                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-2.5"
                            >
                                <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                    Objektif
                                </p>

                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">
                                    {{ trim($cppt->objektif ?: '-') }}
                                </p>
                            </div>

                            {{-- Asesmen --}}
                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-2.5"
                            >
                                <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                    Asesmen
                                </p>

                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">
                                    {{ trim($cppt->asesmen ?: '-') }}
                                </p>
                            </div>

                            {{-- Plan --}}
                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-2.5"
                            >
                                <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                    Plan
                                </p>

                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">
                                    {{ trim($cppt->plan ?: '-') }}
                                </p>
                            </div>

                            {{-- Instruksi medis --}}
                            @if($cppt->instruksi)
                                <div
                                    class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 lg:col-span-2"
                                >
                                    <p class="text-xs font-bold uppercase tracking-wide text-amber-800">
                                        Instruksi Medis
                                    </p>

                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-amber-900">
                                        {{ trim($cppt->instruksi) }}
                                    </p>
                                </div>
                            @endif

                            {{-- Bukti pencatatan blockchain --}}
                            @if($cppt->tx_hash)
                                <div
                                    class="rounded-lg border border-outline-variant/20 bg-surface-container-low px-3 py-2.5 lg:col-span-2"
                                >
                                    <p
                                        class="mb-3 text-xs font-bold uppercase tracking-wide text-on-surface-variant"
                                    >
                                        Bukti Pencatatan Blockchain
                                    </p>

                                    <div class="grid grid-cols-1 gap-3 xl:grid-cols-3">
                                        <div>
                                            <p class="text-xs font-semibold text-on-surface">
                                                Nomor CPPT
                                            </p>

                                            <p class="mt-1 font-mono text-xs text-on-surface-variant">
                                                {{ $cppt->cppt_ke }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-xs font-semibold text-on-surface">
                                                Versi
                                            </p>

                                            <p class="mt-1 font-mono text-xs text-on-surface-variant">
                                                {{ $cppt->versi }}
                                            </p>
                                        </div>

                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold text-on-surface">
                                                Tx Pencatatan
                                            </p>

                                            <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                                                {{ $cppt->tx_hash }}
                                            </p>
                                        </div>
                                    </div>

                                    @if($cppt->wallet_address_perawat)
                                        <div class="mt-3 border-t border-outline-variant/20 pt-3">
                                            <p class="text-xs font-semibold text-on-surface">
                                                Wallet Perawat
                                            </p>

                                            <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                                                {{ $cppt->wallet_address_perawat }}
                                            </p>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </td>

                    {{-- Status verifikasi --}}
                    <td class="whitespace-normal px-6 py-5">
                        <div class="flex flex-col items-center text-center">

                            @if($cppt->is_verified_dpjp)

                                <x-ui.badge color="green">
                                    Terverifikasi
                                </x-ui.badge>

                                <p class="mt-2 text-xs font-medium text-on-surface">
                                    {{ $cppt->verifikator->nama_lengkap ?? '-' }}
                                </p>

                                @if($cppt->verified_at)
                                    <p class="mt-1 text-xs text-on-surface-variant">
                                        {{ $cppt->verified_at->format('d/m/Y H:i') }}
                                    </p>
                                @endif

                                @if($cppt->wallet_address_dpjp)
                                    <div class="mt-3 w-full">
                                        <p class="text-xs font-semibold text-on-surface">
                                            Wallet DPJP
                                        </p>

                                        <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                                            {{ $cppt->wallet_address_dpjp }}
                                        </p>
                                    </div>
                                @endif

                                @if($cppt->tx_hash_verif_dpjp)
                                    <div class="mt-3 w-full">
                                        <p class="text-xs font-semibold text-on-surface">
                                            Tx Verifikasi
                                        </p>

                                        <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                                            {{ $cppt->tx_hash_verif_dpjp }}
                                        </p>
                                    </div>
                                @endif

                            @elseif(!$isCpptAktif)

                                <x-ui.badge color="gray">
                                    Tidak Aktif
                                </x-ui.badge>

                                <p class="mt-2 text-xs leading-relaxed text-on-surface-variant">
                                    Versi ini telah digantikan oleh versi koreksi.
                                </p>

                            @elseif(!$siapBlockchain)

                                <x-ui.badge color="gray">
                                    Belum Siap
                                </x-ui.badge>

                                <p class="mt-2 text-xs leading-relaxed text-on-surface-variant">
                                    CPPT belum memiliki bukti transaksi
                                    pencatatan blockchain.
                                </p>

                            @elseif(!$bolehVerifikasiCppt)

                                <x-ui.badge color="gray">
                                    Terkunci
                                </x-ui.badge>

                                <p class="mt-2 text-xs leading-relaxed text-on-surface-variant">
                                    CPPT tidak dapat diverifikasi pada status
                                    rekam medis saat ini.
                                </p>

                            @elseif($bisaDiverifikasi)

                                <x-ui.button
                                    type="button"
                                    variant="primary"
                                    class="w-full px-3 py-2 text-xs"

                                    data-url="{{ route('dokter.cppt.verify', [
                                        'pendaftaran' => $pendaftaran->id_pendaftaran,
                                        'cppt' => $cppt->id_cppt,
                                    ]) }}"

                                    data-cppt-ke="{{ $cppt->cppt_ke }}"
                                    data-versi="{{ $cppt->versi }}"
                                    data-tx-hash="{{ $cppt->tx_hash }}"

                                    onclick="openVerifyModal(this)"
                                >
                                    Verifikasi
                                </x-ui.button>

                            @endif
                        </div>
                    </td>
                </tr>

            @empty
                <tr>
                    <td colspan="3" class="px-6 py-12 text-center">
                        <p class="text-sm font-medium text-on-surface">
                            Belum ada CPPT
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            Catatan perkembangan dari Perawat akan ditampilkan
                            di sini.
                        </p>
                    </td>
                </tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>

    {{-- Modal konfirmasi verifikasi --}}
    <x-ui.modal
        id="modalVerify"
        title="Konfirmasi Verifikasi CPPT"
    >
        <div>
            <p class="text-sm leading-relaxed text-on-surface-variant">
                Pastikan catatan SOAP dan instruksi medis sudah diperiksa
                sebelum melakukan verifikasi.
            </p>

            <div
                class="mt-4 rounded-xl border border-primary/20 bg-primary/10 p-4"
            >
                <p class="text-sm font-medium leading-relaxed text-primary">
                    Dengan menekan tombol verifikasi, Anda sebagai DPJP
                    menyetujui versi CPPT aktif menggunakan wallet pribadi
                    melalui MetaMask.
                </p>
            </div>

            <div
                class="mt-4 grid grid-cols-2 gap-3 rounded-xl border border-outline-variant/20 bg-surface-container-low p-4"
            >
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Nomor CPPT
                    </p>

                    <p
                        id="verifyCpptKeDisplay"
                        class="mt-1 text-sm font-semibold text-on-surface"
                    >
                        -
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Versi
                    </p>

                    <p
                        id="verifyVersiDisplay"
                        class="mt-1 text-sm font-semibold text-on-surface"
                    >
                        -
                    </p>
                </div>
            </div>
        </div>

        <input
            type="hidden"
            id="verifyUrl"
        >

        <input
            type="hidden"
            id="verifyCpptKe"
        >

        <input
            type="hidden"
            id="verifyVersi"
        >

        <input
            type="hidden"
            id="verifyTxHashPencatatan"
        >

        <x-slot name="footer">
            <x-ui.button
                type="button"
                variant="secondary"
                onclick="closeModal('modalVerify')"
            >
                Batal
            </x-ui.button>

            <x-ui.button
                type="button"
                variant="primary"
                id="btnConfirmVerify"
                onclick="eksekusiVerifikasiCppt()"
            >
                Ya, Verifikasi
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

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
                Memproses Verifikasi
            </h3>

            <p
                id="loadingDesc"
                class="mt-2 text-sm leading-relaxed text-on-surface-variant"
            >
                Mohon tunggu sebentar...
            </p>

            <div
                class="mt-5 w-full rounded-lg bg-surface-container-low px-4 py-3"
            >
                <p class="text-xs leading-relaxed text-on-surface-variant">
                    Jangan menutup halaman atau mengganti akun MetaMask selama
                    proses verifikasi berlangsung.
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
            Buka MetaMask, ganti ke akun DPJP yang benar, kemudian lakukan
            verifikasi kembali.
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

            function showLoading(
                title,
                desc
            ) {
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

            /**
             * Menyimpan identitas versi CPPT yang
             * dipilih ke modal verifikasi.
             */
            function openVerifyModal(button) {
                document
                    .getElementById('verifyUrl')
                    .value =
                        button.dataset.url;

                document
                    .getElementById('verifyCpptKe')
                    .value =
                        button.dataset.cpptKe;

                document
                    .getElementById('verifyVersi')
                    .value =
                        button.dataset.versi;

                document
                    .getElementById(
                        'verifyTxHashPencatatan'
                    )
                    .value =
                        button.dataset.txHash;

                document
                    .getElementById(
                        'verifyCpptKeDisplay'
                    )
                    .innerText =
                        button.dataset.cpptKe;

                document
                    .getElementById(
                        'verifyVersiDisplay'
                    )
                    .innerText =
                        'V' + button.dataset.versi;

                openModal(
                    'modalVerify'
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
                        .innerText =
                            signerAddress;

                    openModal(
                        'modalWalletMismatch'
                    );

                    return false;
                }

                return true;
            }

            async function fetchContractABI() {
                try {
                    const response =
                        await fetch(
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
                    error?.code ===
                        'ACTION_REJECTED'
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
                        'Transaksi blockchain gagal. Verifikasi CPPT tidak disimpan ke database.'
                    );
                }
            }

            /**
             * Menyimpan bukti hasil transaksi
             * verifyCPPTByDPJP() ke MySQL.
             */
            async function simpanVerifikasiKeBackend(
                url,
                walletAddress,
                txHash
            ) {
                const response =
                    await fetch(
                        url,
                        {
                            method: 'POST',

                            headers: {
                                'X-CSRF-TOKEN':
                                    CSRF_TOKEN,

                                'Content-Type':
                                    'application/json',

                                'Accept':
                                    'application/json',
                            },

                            body: JSON.stringify({
                                wallet_address_dpjp:
                                    walletAddress,

                                tx_hash_verif_dpjp:
                                    txHash,
                            }),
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
                        || 'Transaksi blockchain berhasil, tetapi verifikasi CPPT gagal disimpan ke database.'
                    );
                }

                return data;
            }

            async function eksekusiVerifikasiCppt() {
                const verifyUrl =
                    document
                        .getElementById(
                            'verifyUrl'
                        )
                        .value;

                const cpptKe =
                    document
                        .getElementById(
                            'verifyCpptKe'
                        )
                        .value;

                const versi =
                    document
                        .getElementById(
                            'verifyVersi'
                        )
                        .value;

                const txHashPencatatan =
                    document
                        .getElementById(
                            'verifyTxHashPencatatan'
                        )
                        .value;

                const btnConfirmVerify =
                    document
                        .getElementById(
                            'btnConfirmVerify'
                        );

                /*
                 * Validasi data identitas CPPT.
                 */
                if (
                    !verifyUrl
                    || cpptKe === ''
                    || versi === ''
                    || !txHashPencatatan
                ) {
                    showErrorModal(
                        'Data CPPT tidak lengkap untuk diverifikasi.'
                    );

                    return;
                }

                const cpptKeNumber =
                    Number(cpptKe);

                const versiNumber =
                    Number(versi);

                if (
                    !Number.isInteger(
                        cpptKeNumber
                    )
                    || cpptKeNumber <= 0
                ) {
                    showErrorModal(
                        'Nomor CPPT tidak valid.'
                    );

                    return;
                }

                if (
                    !Number.isInteger(
                        versiNumber
                    )
                    || versiNumber <= 0
                ) {
                    showErrorModal(
                        'Versi CPPT tidak valid.'
                    );

                    return;
                }

                /*
                 * Parameter Solidity adalah bytes32.
                 */
                if (
                    !ethers.isHexString(
                        txHashPencatatan,
                        32
                    )
                ) {
                    showErrorModal(
                        'Transaction hash pencatatan CPPT tidak valid.'
                    );

                    return;
                }

                if (!window.ethereum) {
                    showErrorModal(
                        'MetaMask tidak terdeteksi di browser Anda.'
                    );

                    return;
                }

                btnConfirmVerify.disabled =
                    true;

                closeModal(
                    'modalVerify'
                );

                try {
                    /*
                     * LANGKAH 1
                     * Verifikasi wallet DPJP.
                     */
                    showLoading(
                        'Langkah 1/3: Memverifikasi Wallet',
                        'Menghubungkan MetaMask dan memverifikasi identitas DPJP...'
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
                        btnConfirmVerify.disabled =
                            false;

                        return;
                    }

                    const abi =
                        await fetchContractABI();

                    if (!abi) {
                        btnConfirmVerify.disabled =
                            false;

                        return;
                    }

                    const contract =
                        new ethers.Contract(
                            CONTRACT_ADDRESS,
                            abi,
                            signer
                        );

                    /*
                     * LANGKAH 2
                     * Verifikasi versi CPPT aktif
                     * langsung pada smart contract.
                     */
                    showLoading(
                        'Langkah 2/3: Konfirmasi Blockchain',
                        'Mohon setujui transaksi verifyCPPTByDPJP() melalui MetaMask...'
                    );

                    const tx =
                        await contract
                            .verifyCPPTByDPJP(
                                NO_REGISTRASI,

                                BigInt(
                                    cpptKeNumber
                                ),

                                BigInt(
                                    versiNumber
                                ),

                                txHashPencatatan
                            );

                    showLoading(
                        'Menunggu Konfirmasi Jaringan',
                        'Verifikasi CPPT sedang diproses oleh blockchain...'
                    );

                    const receipt =
                        await tx.wait();

                    pastikanTransaksiBlockchainBerhasil(
                        receipt
                    );

                    /*
                     * LANGKAH 3
                     * Simpan tx hash verifikasi DPJP
                     * ke MySQL.
                     */
                    showLoading(
                        'Langkah 3/3: Sinkronisasi Database',
                        'Blockchain berhasil. Sistem sedang menyimpan bukti verifikasi DPJP ke database...'
                    );

                    await simpanVerifikasiKeBackend(
                        verifyUrl,
                        walletAddress,
                        tx.hash
                    );

                    window.location.reload();

                } catch (error) {
                    btnConfirmVerify.disabled =
                        false;

                    handleBlockchainError(
                        error
                    );
                }
            }
        </script>
    @endpush

</x-layouts.app>