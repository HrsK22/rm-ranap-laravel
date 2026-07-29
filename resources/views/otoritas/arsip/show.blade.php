<x-layouts.app title="Audit Arsip Rekam Medis">

    @php
        $rmb = $pendaftaran->rekamMedisBlockchain;
        $resume = $pendaftaran->resumeMedis;
        $resumeRiwayat = $pendaftaran->resumeMedisRiwayat ?? collect();

        $statusDatabase = $rmb?->status_blockchain;

        $isFinalizedDatabase =
            $statusDatabase === 'finalized'
            || (
                empty($statusDatabase)
                && $rmb
                && !empty($rmb->tx_hash_karu)
                && !empty($rmb->tx_hash_krm)
            );

        $resumeItems = $resumeRiwayat->map(function ($resumeItem) use ($resume, $pendaftaran) {
            $isAktif = $resume
                && (int) $resumeItem->id_resume === (int) $resume->id_resume;

            return [
                'id_resume' => $resumeItem->id_resume,
                'cid_ipfs' => $resumeItem->cid_ipfs,
                'tx_hash' => $resumeItem->tx_hash,
                'wallet_address_dpjp' => $resumeItem->wallet_address_dpjp,
                'is_koreksi' => (bool) $resumeItem->is_koreksi,
                'is_aktif' => (bool) $isAktif,
                'resume_id_asal' => $resumeItem->resume_id_asal,
                'verified_at' => optional($resumeItem->verified_at_dpjp)->format('d M Y, H:i'),
                'created_at' => optional($resumeItem->created_at)->format('d M Y, H:i'),
                'dpjp' => optional($pendaftaran->dpjp)->nama_lengkap,
            ];
        })->values();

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
                'verified_at' => optional($cppt->verified_at)->format('d M Y, H:i'),
                'pembuat' => optional($cppt->pembuat)->nama_lengkap,
                'verifikator' => optional($cppt->verifikator)->nama_lengkap,
                'cppt_asal_waktu' => optional($cppt->cpptAsal?->waktu_catatan)->format('d M Y, H:i'),
                'cppt_asal_pembuat' => optional($cppt->cpptAsal?->pembuat)->nama_lengkap,
            ];
        })->values();
    @endphp

    @if(session('success'))
        <div
            class="mb-6 flex items-start gap-3 rounded-lg border border-primary/20 bg-primary/10 px-4 py-3 text-sm font-medium text-primary"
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

            <p>{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div
            class="mb-6 flex items-start gap-3 rounded-lg border border-error/20 bg-error-container/30 px-4 py-3 text-sm font-medium text-error"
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

            <p>{{ session('error') }}</p>
        </div>
    @endif

    @if($errors->any())
        <div
            class="mb-6 flex items-start gap-3 rounded-lg border border-error/20 bg-error-container/30 px-4 py-3 text-sm font-medium text-error"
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

            <p>{{ $errors->first() }}</p>
        </div>
    @endif

    {{-- Header halaman --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">
                Audit Arsip Rekam Medis
            </h1>

            <p class="mt-1 max-w-3xl text-sm leading-relaxed text-on-surface-variant">
                Menampilkan dokumen rekam medis final setelah status dan integritas
                setiap dokumen diverifikasi melalui smart contract dan IPFS.
            </p>
        </div>

        <x-ui.button
            variant="secondary"
            as="a"
            href="{{ route('otoritas.arsip.riwayat', $pendaftaran->id_pasien) }}"
            class="w-full sm:w-auto"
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

            Kembali ke Riwayat
        </x-ui.button>
    </div>

    {{-- Informasi pasien dan rawat inap --}}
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
                        <h2 class="wrap-break-words text-xl font-bold text-on-surface">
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

                <div class="flex flex-wrap gap-2">
                    @if($isFinalizedDatabase)
                        <x-ui.badge color="green">
                            Arsip Final
                        </x-ui.badge>
                    @else
                        <x-ui.badge color="yellow">
                            Belum Final
                        </x-ui.badge>
                    @endif

                    <x-ui.badge color="gray">
                        {{ strtoupper($rmb?->status_blockchain ?? '-') }}
                    </x-ui.badge>
                </div>
            </div>

            <div
                class="grid grid-cols-1 gap-5 border-t border-outline-variant/20 pt-5 sm:grid-cols-2 xl:grid-cols-3"
            >
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Nomor Registrasi
                    </p>

                    <p class="mt-1 font-mono text-sm font-semibold text-on-surface">
                        {{ $pendaftaran->no_registrasi }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Dokter Penanggung Jawab
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->dpjp?->nama_lengkap ?? '-' }}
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
                        Tanggal Masuk
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->tanggal_masuk?->format('d M Y') ?? '-' }}
                    </p>

                    @if($pendaftaran->tanggal_masuk)
                        <p class="mt-0.5 text-xs text-on-surface-variant">
                            {{ $pendaftaran->tanggal_masuk->format('H:i') }} WIB
                        </p>
                    @endif
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Tanggal Keluar
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->tanggal_keluar?->format('d M Y') ?? '-' }}
                    </p>

                    @if($pendaftaran->tanggal_keluar)
                        <p class="mt-0.5 text-xs text-on-surface-variant">
                            {{ $pendaftaran->tanggal_keluar->format('H:i') }} WIB
                        </p>
                    @endif
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Status Perawatan
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->status_perawatan ?? '-' }}
                    </p>
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- Gerbang validasi integritas --}}
    <div
        id="statusForensik"
        class="mb-6 flex flex-col items-center justify-center rounded-xl border border-outline-variant/30 bg-surface-container-lowest p-6 text-center shadow-sm"
    >
        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-primary/10">
            <svg
                class="h-8 w-8 animate-spin text-primary"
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

        <h3 class="text-lg font-bold text-on-surface">
            Memverifikasi Integritas Arsip
        </h3>

        <p class="mt-2 max-w-xl text-sm leading-relaxed text-on-surface-variant">
            Sistem sedang mencocokkan status, seluruh versi Resume Medis, dan
            seluruh CPPT dengan data yang tersimpan pada smart contract.
        </p>
    </div>

    {{-- Seluruh dokumen tetap tersembunyi sampai validasi berhasil --}}
    <div id="dokumenContainer" class="hidden space-y-6">

        {{-- Resume Medis aktif --}}
        <x-ui.card
            title="Resume Medis Aktif"
            description="Dokumen Resume Medis yang saat ini berlaku dan telah dicocokkan dengan riwayat aktif pada smart contract."
        >
            <div
                class="mb-6 flex flex-col gap-3 border-b border-outline-variant/20 pb-5 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex flex-wrap gap-2">
                    <span
                        class="inline-flex rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary"
                    >
                        {{ optional($resume)->is_koreksi ? 'Resume Koreksi' : 'Resume Awal' }}
                    </span>

                    <span
                        class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700"
                    >
                        Aktif
                    </span>

                    <span
                        class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700"
                    >
                        Tervalidasi Blockchain
                    </span>
                </div>

                <p class="text-xs text-on-surface-variant">
                    Diverifikasi DPJP:
                    <span class="font-medium text-on-surface">
                        {{ optional($resume?->verified_at_dpjp)->format('d M Y, H:i') ?? '-' }}
                        WIB
                    </span>
                </p>
            </div>

            <section>
                <div class="mb-4 flex items-center gap-3">
                    <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                    <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                        Ringkasan Klinis
                    </h3>

                    <div class="h-px flex-1 bg-outline-variant/20"></div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div
                        class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                    >
                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                            Indikasi Dirawat
                        </p>

                        <p
                            id="resIndikasi"
                            class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface"
                        >
                            -
                        </p>
                    </div>

                    <div
                        class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                    >
                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                            Diagnosa Masuk
                        </p>

                        <p
                            id="resDiagnosaMasuk"
                            class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface"
                        >
                            -
                        </p>
                    </div>

                    <div
                        class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                    >
                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                            Ringkasan Riwayat Penyakit
                        </p>

                        <p
                            id="resRiwayat"
                            class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface"
                        >
                            -
                        </p>
                    </div>

                    <div
                        class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                    >
                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                            Pemeriksaan Fisik
                        </p>

                        <p
                            id="resFisik"
                            class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface"
                        >
                            -
                        </p>
                    </div>
                </div>
            </section>

            <section class="mt-8">
                <div class="mb-4 flex items-center gap-3">
                    <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                    <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                        Hasil Perawatan
                    </h3>

                    <div class="h-px flex-1 bg-outline-variant/20"></div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div
                        class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                    >
                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                            Hasil Lab / USG / EKG
                        </p>

                        <p
                            id="resLab"
                            class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface"
                        >
                            -
                        </p>
                    </div>

                    <div
                        class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                    >
                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                            Riwayat Alergi
                        </p>

                        <p
                            id="resAlergi"
                            class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface"
                        >
                            -
                        </p>
                    </div>

                    <div
                        class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                    >
                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                            Diet / Nutrisi
                        </p>

                        <p
                            id="resDiet"
                            class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface"
                        >
                            -
                        </p>
                    </div>

                    <div
                        class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                    >
                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                            Terapi Selama Dirawat
                        </p>

                        <p
                            id="resTerapi"
                            class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface"
                        >
                            -
                        </p>
                    </div>
                </div>
            </section>

            <section class="mt-8">
                <div class="mb-4 flex items-center gap-3">
                    <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                    <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                        Informasi Kepulangan
                    </h3>

                    <div class="h-px flex-1 bg-outline-variant/20"></div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div
                        class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                    >
                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                            Instruksi / Edukasi Saat Pulang
                        </p>

                        <p
                            id="resInstruksi"
                            class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface"
                        >
                            -
                        </p>
                    </div>

                    <div
                        class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                    >
                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                            Cara Pulang
                        </p>

                        <p
                            id="resPulang"
                            class="mt-2 whitespace-pre-line text-sm font-semibold leading-6 text-on-surface"
                        >
                            -
                        </p>
                    </div>
                </div>
            </section>

            <section class="mt-8">
                <div class="mb-4 flex items-center gap-3">
                    <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                    <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                        Diagnosis dan Tindakan
                    </h3>

                    <div class="h-px flex-1 bg-outline-variant/20"></div>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <div
                        class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5"
                    >
                        <p class="text-sm font-semibold text-on-surface">
                            Diagnosis Akhir (ICD-10)
                        </p>

                        <ul
                            id="resDiagnosis"
                            class="mt-4 space-y-2 text-sm text-on-surface"
                        ></ul>
                    </div>

                    <div
                        class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5"
                    >
                        <p class="text-sm font-semibold text-on-surface">
                            Tindakan Medis (ICD-9)
                        </p>

                        <ul
                            id="resTindakan"
                            class="mt-4 space-y-2 text-sm text-on-surface"
                        ></ul>
                    </div>
                </div>
            </section>

            <details
                class="group mt-8 overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-lowest"
            >
                <summary
                    class="flex cursor-pointer list-none items-center justify-between gap-4 bg-surface-container-low px-5 py-4 transition-colors hover:bg-primary/5"
                >
                    <div>
                        <p class="font-semibold text-on-surface">
                            Bukti Integritas Resume Aktif
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            CID, transaksi, wallet, dan posisi Resume pada riwayat
                            smart contract.
                        </p>
                    </div>

                    <svg
                        class="h-5 w-5 shrink-0 text-on-surface-variant transition-transform group-open:rotate-180"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M19 9l-7 7-7-7"
                        />
                    </svg>
                </summary>

                <div class="border-t border-outline-variant/20 p-5">
                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div
                            class="min-w-0 rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                        >
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                CID Database
                            </p>

                            <p
                                class="mt-2 break-all font-mono text-xs leading-relaxed text-on-surface"
                            >
                                {{ optional($resume)->cid_ipfs ?? '-' }}
                            </p>
                        </div>

                        <div
                            class="min-w-0 rounded-lg border border-primary/20 bg-primary/5 p-4"
                        >
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                CID Smart Contract
                            </p>

                            <p
                                id="resumeCidBlockchainText"
                                class="mt-2 break-all font-mono text-xs font-semibold leading-relaxed text-primary"
                            >
                                -
                            </p>
                        </div>

                        <div
                            class="min-w-0 rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                        >
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Transaction Hash
                            </p>

                            <p
                                class="mt-2 break-all font-mono text-xs leading-relaxed text-on-surface"
                            >
                                {{ optional($resume)->tx_hash ?? '-' }}
                            </p>
                        </div>

                        <div
                            class="min-w-0 rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                        >
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Wallet DPJP Database
                            </p>

                            <p
                                class="mt-2 break-all font-mono text-xs leading-relaxed text-on-surface"
                            >
                                {{ optional($resume)->wallet_address_dpjp ?? '-' }}
                            </p>
                        </div>

                        <div
                            class="min-w-0 rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                        >
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Wallet DPJP Smart Contract
                            </p>

                            <p
                                id="resumeActiveWalletBlockchainText"
                                class="mt-2 break-all font-mono text-xs leading-relaxed text-on-surface"
                            >
                                -
                            </p>
                        </div>

                        <div
                            class="min-w-0 rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                        >
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Index Blockchain
                            </p>

                            <p
                                id="resumeActiveIndexText"
                                class="mt-2 font-mono text-xs font-semibold text-on-surface"
                            >
                                -
                            </p>
                        </div>

                        <div
                            class="min-w-0 rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                        >
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Waktu Submit Blockchain
                            </p>

                            <p
                                id="resumeActiveTimestampBlockchainText"
                                class="mt-2 text-xs font-medium text-on-surface"
                            >
                                -
                            </p>
                        </div>

                        <div
                            class="min-w-0 rounded-lg border border-primary/20 bg-primary/5 p-4"
                        >
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Hasil Pemeriksaan
                            </p>

                            <p class="mt-2 text-xs font-bold text-primary">
                                CID Sesuai
                            </p>
                        </div>
                    </div>

                    <div id="resumeActiveEvidenceActions"></div>
                </div>
            </details>
        </x-ui.card>

        {{-- Riwayat Resume terdahulu --}}
        <div id="resumeHistorySection" class="hidden">
            <x-ui.card
                title="Riwayat Perubahan Resume Medis"
                description="Versi Resume terdahulu tetap tersimpan, dapat dibaca, dan dicocokkan dengan riwayat smart contract."
            >
                <div id="resumeHistoryContainer" class="space-y-4"></div>
            </x-ui.card>
        </div>

        {{-- Riwayat CPPT --}}
        <x-ui.card
            title="Riwayat Catatan Perkembangan Pasien Terintegrasi (CPPT)"
            description="Seluruh CPPT asli dan koreksi telah divalidasi. Klik setiap catatan untuk melihat isi SOAP dan bukti integritasnya."
            :noPadding="true"
        >
            <div class="bg-surface-container-lowest p-5 sm:p-6">
                <div id="cpptContainer" class="space-y-4"></div>
            </div>
        </x-ui.card>

        {{-- Audit tingkat pendaftaran --}}
        <x-ui.card>
            <details
                class="group overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-lowest"
            >
                <summary
                    class="flex cursor-pointer list-none items-center justify-between gap-4 bg-surface-container-low px-5 py-4 transition-colors hover:bg-primary/5"
                >
                    <div>
                        <p class="font-semibold text-on-surface">
                            Detail Audit Blockchain
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            Status kontrak serta jejak validasi Kepala Ruangan dan
                            Kepala Rekam Medis.
                        </p>
                    </div>

                    <svg
                        class="h-5 w-5 shrink-0 text-on-surface-variant transition-transform group-open:rotate-180"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M19 9l-7 7-7-7"
                        />
                    </svg>
                </summary>

                <div class="border-t border-outline-variant/20 p-5">
                    <section>
                        <div class="mb-4 flex items-center gap-3">
                            <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                            <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                                Ringkasan Kontrak
                            </h3>

                            <div class="h-px flex-1 bg-outline-variant/20"></div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4 sm:col-span-2 xl:col-span-4"
                            >
                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                    Alamat Smart Contract
                                </p>

                                <p
                                    class="mt-2 break-all font-mono text-xs leading-relaxed text-on-surface"
                                >
                                    {{ env('SMART_CONTRACT_ADDRESS') }}
                                </p>
                            </div>

                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                            >
                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                    Status Database
                                </p>

                                <p class="mt-2 text-sm font-bold uppercase text-primary">
                                    {{ strtoupper($rmb?->status_blockchain ?? '-') }}
                                </p>
                            </div>

                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                            >
                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                    Status Smart Contract
                                </p>

                                <p
                                    id="statusBlockchainText"
                                    class="mt-2 text-sm font-bold uppercase text-primary"
                                >
                                    -
                                </p>
                            </div>

                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                            >
                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                    Jumlah Versi Resume
                                </p>

                                <p
                                    id="auditResumeCountText"
                                    class="mt-2 text-sm font-bold text-on-surface"
                                >
                                    -
                                </p>
                            </div>

                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                            >
                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                    Jumlah CPPT
                                </p>

                                <p
                                    id="auditCpptCountText"
                                    class="mt-2 text-sm font-bold text-on-surface"
                                >
                                    -
                                </p>
                            </div>
                        </div>
                    </section>

                    <section class="mt-8">
                        <div class="mb-4 flex items-center gap-3">
                            <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                            <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                                Validasi Otoritas
                            </h3>

                            <div class="h-px flex-1 bg-outline-variant/20"></div>
                        </div>

                        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                            <div
                                class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5"
                            >
                                <p class="text-sm font-semibold text-on-surface">
                                    Validasi Kepala Ruangan
                                </p>

                                <div class="mt-4 space-y-4">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                            Wallet
                                        </p>

                                        <p class="mt-1 break-all font-mono text-xs text-on-surface">
                                            {{ $rmb?->wallet_karu ?? '-' }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                            Transaction Hash
                                        </p>

                                        <p class="mt-1 break-all font-mono text-xs text-on-surface">
                                            {{ $rmb?->tx_hash_karu ?? '-' }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                            Waktu Validasi
                                        </p>

                                        <p class="mt-1 text-sm text-on-surface">
                                            {{ optional($rmb?->verified_at_karu)->format('d M Y, H:i') ?? '-' }}
                                            WIB
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5"
                            >
                                <p class="text-sm font-semibold text-on-surface">
                                    Finalisasi Kepala Rekam Medis
                                </p>

                                <div class="mt-4 space-y-4">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                            Wallet
                                        </p>

                                        <p class="mt-1 break-all font-mono text-xs text-on-surface">
                                            {{ $rmb?->wallet_krm ?? '-' }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                            Transaction Hash
                                        </p>

                                        <p class="mt-1 break-all font-mono text-xs text-on-surface">
                                            {{ $rmb?->tx_hash_krm ?? '-' }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                            Waktu Finalisasi
                                        </p>

                                        <p class="mt-1 text-sm text-on-surface">
                                            {{ optional($rmb?->verified_at_krm)->format('d M Y, H:i') ?? '-' }}
                                            WIB
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </details>
        </x-ui.card>
    </div>

    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/ethers/6.7.0/ethers.umd.min.js"></script>

        <script>
            const IPFS_GATEWAY = @json(
                rtrim((string) config('services.ipfs.gateway_url'), '/') . '/'
            );

            const BLOCKCHAIN_EXPLORER_URL = @json(
                rtrim((string) config('services.blockchain.explorer_url'), '/')
            );

            const CONTRACT_ADDRESS = @json(env('SMART_CONTRACT_ADDRESS'));
            const NO_REGISTRASI = @json($pendaftaran->no_registrasi);

            const RESUME_CID_DB = @json(optional($resume)->cid_ipfs);
            const RESUME_ACTIVE_ID_DB = @json(optional($resume)->id_resume);
            const RESUME_ITEMS_DB = @json($resumeItems);
            const CPPT_ITEMS_DB = @json($cpptItems);

            const STATUS_MAP = [
                'ACTIVE',
                'PENDING_KRM',
                'FINALIZED',
            ];

            document.addEventListener('DOMContentLoaded', async () => {
                const statusDiv = document.getElementById('statusForensik');
                const dokumenDiv = document.getElementById('dokumenContainer');

                try {
                    if (!window.ethereum) {
                        throw new Error(
                            'MetaMask tidak terdeteksi. Sistem membutuhkan MetaMask untuk membaca data dari smart contract.'
                        );
                    }

                    showStatusProgress(
                        'Menghubungkan ke Smart Contract...',
                        'Sistem sedang membaca status arsip, riwayat Resume Medis, dan CID CPPT dari blockchain.'
                    );

                    const contract = await getReadOnlyContract();

                    const statusRaw = await contract.getStatus(NO_REGISTRASI);
                    const statusNumber = Number(statusRaw);
                    const statusText = STATUS_MAP[statusNumber] || 'UNKNOWN';

                    if (!RESUME_CID_DB) {
                        throw new Error(
                            'CID Resume Medis di database tidak ditemukan.'
                        );
                    }

                    if (!RESUME_ITEMS_DB.length) {
                        throw new Error(
                            'Riwayat Resume Medis di database tidak ditemukan.'
                        );
                    }

                    if (!CPPT_ITEMS_DB.length) {
                        throw new Error(
                            'Data CPPT di database tidak ditemukan.'
                        );
                    }

                    if (statusNumber !== 2) {
                        throw new Error(
                            `Status smart contract belum FINALIZED. Status saat ini: ${statusText}.`
                        );
                    }

                    const resumeCidBlockchain =
                        await contract.getResumeCid(NO_REGISTRASI);

                    const cpptCidsBlockchain =
                        await contract.getAllCpptCids(NO_REGISTRASI);

                    document.getElementById('statusBlockchainText').innerText =
                        statusText;

                    document.getElementById('resumeCidBlockchainText').innerText =
                        resumeCidBlockchain;

                    validateResumeCid(
                        RESUME_CID_DB,
                        resumeCidBlockchain
                    );

                    const validatedResumeItems =
                        await validateAndMergeResumeHistory(
                            contract,
                            RESUME_ITEMS_DB
                        );

                    const activeResumeItem = validatedResumeItems.find(
                        item => item.is_active_blockchain
                    );

                    if (!activeResumeItem) {
                        throw new Error(
                            'Resume Medis aktif tidak ditemukan pada riwayat smart contract.'
                        );
                    }

                    if (
                        Number(activeResumeItem.id_resume)
                        !== Number(RESUME_ACTIVE_ID_DB)
                    ) {
                        throw new Error(
                            'PERINGATAN FORENSIK: Resume Medis aktif di database tidak sesuai dengan Resume aktif pada smart contract.'
                        );
                    }

                    if (
                        normalizeCid(activeResumeItem.cid_ipfs_blockchain)
                        !== normalizeCid(resumeCidBlockchain)
                    ) {
                        throw new Error(
                            'PERINGATAN FORENSIK: CID Resume aktif tidak sesuai dengan CID aktif pada smart contract.'
                        );
                    }

                    const validatedCpptItems = validateAndMergeCpptCids(
                        CPPT_ITEMS_DB,
                        cpptCidsBlockchain
                    );

                    showStatusProgress(
                        'Integritas Dokumen Sesuai',
                        'Seluruh CID database cocok dengan riwayat smart contract. Sistem mulai mengambil dokumen dari IPFS.'
                    );

                    const resumeJson =
                        await fetchIpfsJson(resumeCidBlockchain);

                    const historicalResumePayloads = await Promise.all(
                        validatedResumeItems
                            .filter(item => !item.is_active_blockchain)
                            .map(async item => ({
                                meta: item,
                                data: await fetchIpfsJson(
                                    item.cid_ipfs_blockchain
                                ),
                            }))
                    );

                    const cpptPayloads = await Promise.all(
                        validatedCpptItems.map(async item => ({
                            meta: item,
                            data: await fetchIpfsJson(
                                item.cid_ipfs_blockchain
                            ),
                        }))
                    );

                    renderResume(resumeJson);
                    renderActiveResumeAudit(activeResumeItem);

                    renderResumeHistory(
                        historicalResumePayloads,
                        validatedResumeItems
                    );

                    renderCppts(cpptPayloads);

                    renderAuditSummary(
                        validatedResumeItems,
                        validatedCpptItems
                    );

                    statusDiv.className =
                        'mb-6 flex items-start gap-4 rounded-xl border border-primary/20 bg-primary/10 p-5 shadow-sm';

                    statusDiv.innerHTML = `
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary/15 text-primary">
                            <svg
                                class="h-6 w-6"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                ></path>
                            </svg>
                        </div>

                        <div class="min-w-0 text-left">
                            <h3 class="text-sm font-bold text-primary">
                                Integritas Arsip Tervalidasi
                            </h3>

                            <p class="mt-1 text-sm leading-relaxed text-on-surface-variant">
                                Status smart contract FINALIZED.
                                ${validatedResumeItems.length} versi Resume Medis
                                dan ${validatedCpptItems.length} CPPT sesuai dengan
                                blockchain. Dokumen ditampilkan dari IPFS.
                            </p>
                        </div>
                    `;

                    dokumenDiv.classList.remove('hidden');
                } catch (error) {
                    console.error(error);

                    statusDiv.className =
                        'mb-6 rounded-xl border border-error/20 bg-error-container/30 p-6 text-center shadow-sm';

                    statusDiv.innerHTML = `
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-error-container/60 text-error">
                            <svg
                                class="h-7 w-7"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                                ></path>
                            </svg>
                        </div>

                        <h3 class="mt-4 text-lg font-bold text-error">
                            Arsip Tidak Dapat Ditampilkan
                        </h3>

                        <p class="mt-2 text-sm font-medium text-error">
                            ${escapeHtml(error.message)}
                        </p>

                        <p class="mt-2 text-xs leading-relaxed text-on-surface-variant">
                            Seluruh dokumen tetap ditutup karena validasi smart
                            contract, kecocokan CID, atau pengambilan IPFS tidak
                            terpenuhi.
                        </p>
                    `;
                }
            });

            function showStatusProgress(title, description) {
                const statusDiv = document.getElementById('statusForensik');

                statusDiv.innerHTML = `
                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-primary/10">
                        <svg
                            class="h-8 w-8 animate-spin text-primary"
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

                    <h3 class="text-lg font-bold text-on-surface">
                        ${escapeHtml(title)}
                    </h3>

                    <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-on-surface-variant">
                        ${escapeHtml(description)}
                    </p>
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

            async function fetchContractABI() {
                const response = await fetch(
                    '/contracts/RekamMedis.json'
                );

                if (!response.ok) {
                    throw new Error(
                        'Gagal mengambil ABI Smart Contract dari public/contracts/RekamMedis.json.'
                    );
                }

                const contractData = await response.json();

                return contractData.abi;
            }

            function normalizeCid(cid) {
                return String(cid ?? '').trim();
            }

            function validateResumeCid(cidDatabase, cidBlockchain) {
                if (
                    normalizeCid(cidDatabase)
                    !== normalizeCid(cidBlockchain)
                ) {
                    throw new Error(
                        'PERINGATAN FORENSIK: CID Resume Medis di database tidak cocok dengan CID di smart contract.'
                    );
                }
            }

            async function validateAndMergeResumeHistory(
                contract,
                resumeItemsDatabase
            ) {
                const historyCountRaw =
                    await contract.getResumeHistoryCount(NO_REGISTRASI);

                const historyCount = Number(historyCountRaw);

                if (resumeItemsDatabase.length !== historyCount) {
                    throw new Error(
                        `Jumlah riwayat Resume database (${resumeItemsDatabase.length}) tidak cocok dengan jumlah riwayat Resume smart contract (${historyCount}).`
                    );
                }

                const blockchainHistories = await Promise.all(
                    Array.from(
                        { length: historyCount },
                        (_, index) =>
                            contract.getResumeHistoryDetails(
                                NO_REGISTRASI,
                                index
                            )
                    )
                );

                return blockchainHistories.map((detail, index) => {
                    const dbItem = resumeItemsDatabase[index];

                    const cidBlockchain = String(
                        detail.cidIPFS
                        ?? detail[0]
                        ?? ''
                    );

                    if (!dbItem) {
                        throw new Error(
                            `Resume index ${index} ada di smart contract, tetapi tidak ditemukan di database.`
                        );
                    }

                    if (
                        normalizeCid(dbItem.cid_ipfs)
                        !== normalizeCid(cidBlockchain)
                    ) {
                        throw new Error(
                            `PERINGATAN FORENSIK: CID Resume index ${index} di database tidak cocok dengan smart contract.`
                        );
                    }

                    return {
                        ...dbItem,
                        blockchain_resume_index: index,
                        cid_ipfs_blockchain: cidBlockchain,
                        wallet_dpjp_blockchain: String(
                            detail.walletDPJP
                            ?? detail[1]
                            ?? ''
                        ),
                        timestamp_dpjp_blockchain:
                            detail.timestampDPJP
                            ?? detail[2]
                            ?? 0,
                        is_submitted_blockchain: Boolean(
                            detail.isSubmitted
                            ?? detail[3]
                        ),
                        is_correction_blockchain: Boolean(
                            detail.isCorrection
                            ?? detail[4]
                        ),
                        is_active_blockchain: Boolean(
                            detail.isActive
                            ?? detail[5]
                        ),
                        has_correction_blockchain: Boolean(
                            detail.hasCorrection
                            ?? detail[6]
                        ),
                        original_resume_index_blockchain: Number(
                            detail.originalResumeIndex
                            ?? detail[7]
                            ?? 0
                        ),
                        corrected_by_index_blockchain: Number(
                            detail.correctedByIndex
                            ?? detail[8]
                            ?? 0
                        ),
                        corrected_from_cid_blockchain: String(
                            detail.correctedFromCid
                            ?? detail[9]
                            ?? ''
                        ),
                    };
                });
            }

            function validateAndMergeCpptCids(
                cpptItemsDatabase,
                cpptCidsBlockchain
            ) {
                const blockchainCids = Array.from(
                    cpptCidsBlockchain
                ).map(cid => String(cid));

                if (
                    cpptItemsDatabase.length
                    !== blockchainCids.length
                ) {
                    throw new Error(
                        `Jumlah CPPT database (${cpptItemsDatabase.length}) tidak cocok dengan jumlah CPPT smart contract (${blockchainCids.length}).`
                    );
                }

                const dbByIndex = new Map();

                cpptItemsDatabase.forEach(item => {
                    const index = Number(
                        item.blockchain_cppt_index
                    );

                    if (
                        !Number.isInteger(index)
                        || index < 0
                    ) {
                        throw new Error(
                            `Index blockchain CPPT tidak valid pada data CPPT ID ${item.id_cppt}.`
                        );
                    }

                    if (dbByIndex.has(index)) {
                        throw new Error(
                            `Index blockchain CPPT ${index} digunakan oleh lebih dari satu data CPPT di database.`
                        );
                    }

                    dbByIndex.set(index, item);
                });

                const merged = [];

                blockchainCids.forEach(
                    (cidBlockchain, index) => {
                        const dbItem = dbByIndex.get(index);

                        if (!dbItem) {
                            throw new Error(
                                `CPPT index ${index} ada di smart contract, tetapi tidak ditemukan di database.`
                            );
                        }

                        if (
                            normalizeCid(dbItem.cid_ipfs)
                            !== normalizeCid(cidBlockchain)
                        ) {
                            throw new Error(
                                `PERINGATAN FORENSIK: CID CPPT index ${index} di database tidak cocok dengan smart contract.`
                            );
                        }

                        merged.push({
                            ...dbItem,
                            cid_ipfs_blockchain:
                                cidBlockchain,
                        });
                    }
                );

                return merged;
            }

            async function fetchIpfsJson(cid) {
                const normalizedCid = normalizeCid(cid);

                if (!normalizedCid) {
                    throw new Error(
                        'CID IPFS tidak tersedia.'
                    );
                }

                const response = await fetch(
                    `${IPFS_GATEWAY}${encodeURIComponent(normalizedCid)}`
                );

                if (!response.ok) {
                    throw new Error(
                        `Gagal mengambil data IPFS untuk CID: ${normalizedCid}`
                    );
                }

                return await response.json();
            }

            function renderResume(data) {
                const content = extractResumeContent(data);
                const res = content.resume;

                setText(
                    'resIndikasi',
                    res.indikasi_dirawat
                );

                setText(
                    'resDiagnosaMasuk',
                    res.diagnosa_masuk
                );

                setText(
                    'resRiwayat',
                    res.ringkasan_riwayat_penyakit
                );

                setText(
                    'resFisik',
                    res.pemeriksaan_fisik
                );

                setText(
                    'resLab',
                    res.lab_usg_ekg_ctg
                );

                setText(
                    'resAlergi',
                    res.alergi
                );

                setText(
                    'resDiet',
                    res.diet
                );

                setText(
                    'resTerapi',
                    res.terapi_selama_dirawat
                );

                setText(
                    'resInstruksi',
                    res.instruksi_edukasi
                );

                setText(
                    'resPulang',
                    res.cara_pulang
                );

                renderList(
                    'resDiagnosis',
                    content.diagnosis,
                    'nama'
                );

                renderList(
                    'resTindakan',
                    content.tindakan,
                    'nama'
                );
            }

            function renderActiveResumeAudit(item) {
                document.getElementById(
                    'resumeActiveWalletBlockchainText'
                ).innerText =
                    item.wallet_dpjp_blockchain || '-';

                document.getElementById(
                    'resumeActiveIndexText'
                ).innerText =
                    String(
                        item.blockchain_resume_index
                        ?? '-'
                    );

                document.getElementById(
                    'resumeActiveTimestampBlockchainText'
                ).innerText =
                    formatBlockchainTimestamp(
                        item.timestamp_dpjp_blockchain
                    );

                document.getElementById(
                    'resumeActiveEvidenceActions'
                ).innerHTML =
                    buildEvidenceActionsHtml(
                        item.tx_hash,
                        item.cid_ipfs_blockchain
                    );
            }

            function renderResumeHistory(
                payloads,
                allResumeItems
            ) {
                const section = document.getElementById(
                    'resumeHistorySection'
                );

                const container = document.getElementById(
                    'resumeHistoryContainer'
                );

                container.innerHTML = '';

                if (!payloads.length) {
                    section.classList.add('hidden');
                    return;
                }

                payloads.forEach(({ meta, data }) => {
                    const content =
                        extractResumeContent(data);

                    const res = content.resume;

                    const jenis = meta.is_koreksi
                        ? 'Resume Koreksi Sebelumnya'
                        : 'Resume Awal';

                    const parent = meta.resume_id_asal
                        ? allResumeItems.find(
                            item =>
                                Number(item.id_resume)
                                === Number(meta.resume_id_asal)
                        )
                        : null;

                    const hubungan = parent
                        ? `Mengoreksi versi yang dibuat pada ${escapeHtml(
                            parent.verified_at
                            || parent.created_at
                            || '-'
                        )}`
                        : 'Versi awal Resume Medis';

                    container.innerHTML += `
                        <details class="group overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-lowest">
                            <summary class="flex cursor-pointer list-none flex-col gap-4 px-5 py-4 transition-colors hover:bg-primary/5 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap gap-2">
                                        <span class="inline-flex rounded-full bg-surface-container-high px-3 py-1 text-xs font-semibold text-on-surface-variant">
                                            ${escapeHtml(jenis)}
                                        </span>

                                        <span class="inline-flex rounded-full bg-yellow-100 px-3 py-1 text-xs font-semibold text-yellow-700">
                                            Riwayat
                                        </span>

                                        <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                            CID Tervalidasi
                                        </span>
                                    </div>

                                    <p class="mt-3 text-sm font-semibold text-on-surface">
                                        ${escapeHtml(
                                            meta.verified_at
                                            || meta.created_at
                                            || '-'
                                        )}
                                        ${
                                            meta.verified_at
                                            || meta.created_at
                                                ? ' WIB'
                                                : ''
                                        }
                                    </p>

                                    <p class="mt-1 text-sm text-on-surface-variant">
                                        DPJP:
                                        <span class="font-medium text-on-surface">
                                            ${escapeHtml(meta.dpjp || '-')}
                                        </span>
                                    </p>

                                    <p class="mt-1 text-xs text-on-surface-variant">
                                        ${hubungan}
                                    </p>
                                </div>

                                <svg
                                    class="h-5 w-5 shrink-0 text-on-surface-variant transition-transform group-open:rotate-180"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M19 9l-7 7-7-7"
                                    ></path>
                                </svg>
                            </summary>

                            <div class="border-t border-outline-variant/20 p-5">
                                ${buildResumeClinicalHtml(
                                    res,
                                    content.diagnosis,
                                    content.tindakan
                                )}

                                <details class="group/proof mt-6 overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-low">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-4 py-3 transition-colors hover:bg-primary/5">
                                        <div>
                                            <p class="text-sm font-semibold text-on-surface">
                                                Bukti Integritas Resume
                                            </p>

                                            <p class="mt-1 text-xs text-on-surface-variant">
                                                Data teknis versi Resume ini.
                                            </p>
                                        </div>

                                        <svg
                                            class="h-5 w-5 shrink-0 text-on-surface-variant transition-transform group-open/proof:rotate-180"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            aria-hidden="true"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M19 9l-7 7-7-7"
                                            ></path>
                                        </svg>
                                    </summary>

                                    <div class="border-t border-outline-variant/20 p-4">
                                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                            ${buildAuditFieldHtml(
                                                'CID Database',
                                                meta.cid_ipfs,
                                                true
                                            )}

                                            ${buildAuditFieldHtml(
                                                'CID Smart Contract',
                                                meta.cid_ipfs_blockchain,
                                                true,
                                                true
                                            )}

                                            ${buildAuditFieldHtml(
                                                'Transaction Hash',
                                                meta.tx_hash,
                                                true
                                            )}

                                            ${buildAuditFieldHtml(
                                                'Wallet DPJP Database',
                                                meta.wallet_address_dpjp,
                                                true
                                            )}

                                            ${buildAuditFieldHtml(
                                                'Wallet DPJP Smart Contract',
                                                meta.wallet_dpjp_blockchain,
                                                true
                                            )}

                                            ${buildAuditFieldHtml(
                                                'Index Blockchain',
                                                String(
                                                    meta.blockchain_resume_index
                                                    ?? '-'
                                                )
                                            )}

                                            ${buildAuditFieldHtml(
                                                'Waktu Submit Blockchain',
                                                formatBlockchainTimestamp(
                                                    meta.timestamp_dpjp_blockchain
                                                )
                                            )}

                                            ${buildAuditFieldHtml(
                                                'Hasil Pemeriksaan',
                                                'CID Sesuai',
                                                false,
                                                true
                                            )}
                                        </div>

                                        ${buildEvidenceActionsHtml(
                                            meta.tx_hash,
                                            meta.cid_ipfs_blockchain
                                        )}
                                    </div>
                                </details>
                            </div>
                        </details>
                    `;
                });

                section.classList.remove('hidden');
            }

            function renderCppts(payloads) {
                const cpptDiv = document.getElementById(
                    'cpptContainer'
                );

                cpptDiv.innerHTML = '';

                if (
                    !Array.isArray(payloads)
                    || !payloads.length
                ) {
                    cpptDiv.innerHTML = `
                        <div class="rounded-xl border border-outline-variant/20 bg-surface-container-lowest p-5 text-center">
                            <p class="text-sm italic text-on-surface-variant">
                                Tidak ada data CPPT yang dapat ditampilkan.
                            </p>
                        </div>
                    `;

                    return;
                }

                payloads.forEach(({ meta, data }) => {
                    const c = data.cppt || {};

                    const waktu = formatDateTimeWib(
                        c.waktu_catatan
                    );

                    const jenisClass = meta.is_koreksi
                        ? 'bg-primary/10 text-primary'
                        : 'bg-surface-container-high text-on-surface-variant';

                    const jenisText = meta.is_koreksi
                        ? 'CPPT Koreksi'
                        : 'CPPT Asli';

                    const aktifClass = meta.is_aktif
                        ? 'bg-green-100 text-green-700'
                        : 'bg-yellow-100 text-yellow-700';

                    const aktifText = meta.is_aktif
                        ? 'Aktif'
                        : 'Riwayat';

                    const koreksiHtml =
                        meta.is_koreksi
                        && meta.cppt_asal_waktu
                            ? `
                                <div class="mt-4 rounded-lg border border-primary/15 bg-primary/5 px-4 py-3">
                                    <p class="text-xs leading-relaxed text-on-surface-variant">
                                        Mengoreksi catatan
                                        <span class="font-semibold text-on-surface">
                                            ${escapeHtml(
                                                meta.cppt_asal_waktu
                                            )} WIB
                                        </span>
                                        ${
                                            meta.cppt_asal_pembuat
                                                ? `yang dibuat oleh <span class="font-medium text-on-surface">${escapeHtml(
                                                    String(
                                                        meta.cppt_asal_pembuat
                                                    ).trim()
                                                )}</span>.`
                                                : '.'
                                        }
                                    </p>
                                </div>
                            `
                            : '';

                    const instruksiHtml = c.instruksi
                        ? `
                            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 lg:col-span-2">
                                <p class="text-xs font-bold uppercase tracking-wide text-amber-800">
                                    Instruksi Medis
                                </p>

                                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-amber-900">
                                    ${escapeHtml(c.instruksi)}
                                </p>
                            </div>
                        `
                        : '';

                    cpptDiv.innerHTML += `
                        <details class="group/cppt overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-lowest">
                            <summary class="cursor-pointer list-none px-5 py-4 transition-colors hover:bg-primary/5">
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-on-surface">
                                            ${escapeHtml(waktu)}
                                        </p>

                                        <p class="mt-1 text-xs text-on-surface-variant">
                                            Pembuat:
                                            <span class="font-medium text-on-surface">
                                                ${escapeHtml(
                                                    meta.pembuat || '-'
                                                )}
                                            </span>
                                        </p>

                                        <p class="mt-2 text-xs text-on-surface-variant">
                                            Klik untuk melihat detail SOAP dan
                                            bukti integritas.
                                        </p>
                                    </div>

                                    <div class="flex items-start justify-between gap-3 sm:justify-end">
                                        <div class="flex flex-wrap gap-2 sm:justify-end">
                                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold ${jenisClass}">
                                                ${escapeHtml(jenisText)}
                                            </span>

                                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold ${aktifClass}">
                                                ${escapeHtml(aktifText)}
                                            </span>

                                            ${
                                                meta.is_verified_dpjp
                                                    ? `
                                                        <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                                            Terverifikasi DPJP
                                                        </span>
                                                    `
                                                    : ''
                                            }

                                            <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                                CID Tervalidasi
                                            </span>
                                        </div>

                                        <svg
                                            class="mt-0.5 h-5 w-5 shrink-0 text-on-surface-variant transition-transform group-open/cppt:rotate-180"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            aria-hidden="true"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M19 9l-7 7-7-7"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>

                                ${koreksiHtml}
                            </summary>

                            <div class="border-t border-outline-variant/20 p-5">
                                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                    ${buildClinicalFieldHtml(
                                        'Subjektif',
                                        c.subjektif
                                    )}

                                    ${buildClinicalFieldHtml(
                                        'Objektif',
                                        c.objektif
                                    )}

                                    ${buildClinicalFieldHtml(
                                        'Asesmen',
                                        c.asesmen
                                    )}

                                    ${buildClinicalFieldHtml(
                                        'Plan',
                                        c.plan
                                    )}

                                    ${instruksiHtml}
                                </div>

                                <details class="group/proof mt-5 overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-low">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-4 py-3 transition-colors hover:bg-primary/5">
                                        <div>
                                            <p class="text-sm font-semibold text-on-surface">
                                                Bukti Integritas CPPT
                                            </p>

                                            <p class="mt-1 text-xs text-on-surface-variant">
                                                CID, transaksi, wallet, dan
                                                index blockchain catatan ini.
                                            </p>
                                        </div>

                                        <svg
                                            class="h-5 w-5 shrink-0 text-on-surface-variant transition-transform group-open/proof:rotate-180"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            aria-hidden="true"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M19 9l-7 7-7-7"
                                            ></path>
                                        </svg>
                                    </summary>

                                    <div class="border-t border-outline-variant/20 p-4">
                                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                            ${buildAuditFieldHtml(
                                                'CID Database',
                                                meta.cid_ipfs,
                                                true
                                            )}

                                            ${buildAuditFieldHtml(
                                                'CID Smart Contract',
                                                meta.cid_ipfs_blockchain,
                                                true,
                                                true
                                            )}

                                            ${buildAuditFieldHtml(
                                                'Tx Submit Perawat',
                                                meta.tx_hash_perawat,
                                                true
                                            )}

                                            ${buildAuditFieldHtml(
                                                'Tx Verifikasi DPJP',
                                                meta.tx_hash_verif_dpjp,
                                                true
                                            )}

                                            ${buildAuditFieldHtml(
                                                'Wallet Perawat',
                                                meta.wallet_address_perawat,
                                                true
                                            )}

                                            ${buildAuditFieldHtml(
                                                'Wallet DPJP',
                                                meta.wallet_address_dpjp,
                                                true
                                            )}

                                            ${buildAuditFieldHtml(
                                                'Index Blockchain',
                                                String(
                                                    meta.blockchain_cppt_index
                                                    ?? '-'
                                                )
                                            )}

                                            ${buildAuditFieldHtml(
                                                'Hasil Pemeriksaan',
                                                'CID Sesuai',
                                                false,
                                                true
                                            )}
                                        </div>

                                        ${buildEvidenceActionsHtml(
                                            meta.tx_hash_perawat,
                                            meta.cid_ipfs_blockchain
                                        )}
                                    </div>
                                </details>
                            </div>
                        </details>
                    `;
                });
            }

            function renderAuditSummary(
                resumeItems,
                cpptItems
            ) {
                document.getElementById(
                    'auditResumeCountText'
                ).innerText =
                    `${resumeItems.length} versi`;

                document.getElementById(
                    'auditCpptCountText'
                ).innerText =
                    `${cpptItems.length} catatan`;
            }

            function extractResumeContent(data) {
                const resume = findResumeObjectDeep(data);

                const diagnosis = findArrayDeep(
                    resume,
                    [
                        'diagnosis_akhir',
                        'diagnosis',
                        'diagnoses',
                        'icd10',
                    ]
                );

                const tindakan = findArrayDeep(
                    resume,
                    [
                        'tindakan_medis',
                        'tindakan',
                        'tindakans',
                        'icd9',
                    ]
                );

                return {
                    resume,
                    diagnosis: diagnosis.length
                        ? diagnosis
                        : findArrayDeep(
                            data,
                            [
                                'diagnosis_akhir',
                                'diagnosis',
                                'diagnoses',
                                'icd10',
                            ]
                        ),
                    tindakan: tindakan.length
                        ? tindakan
                        : findArrayDeep(
                            data,
                            [
                                'tindakan_medis',
                                'tindakan',
                                'tindakans',
                                'icd9',
                            ]
                        ),
                };
            }

            function buildResumeClinicalHtml(
                res,
                diagnosisItems,
                tindakanItems
            ) {
                return `
                    <div class="space-y-7">
                        <section>
                            <div class="mb-4 flex items-center gap-3">
                                <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                                <h4 class="shrink-0 text-sm font-semibold text-on-surface">
                                    Ringkasan Klinis
                                </h4>

                                <div class="h-px flex-1 bg-outline-variant/20"></div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                ${buildClinicalFieldHtml(
                                    'Indikasi Dirawat',
                                    res.indikasi_dirawat
                                )}

                                ${buildClinicalFieldHtml(
                                    'Diagnosa Masuk',
                                    res.diagnosa_masuk
                                )}

                                ${buildClinicalFieldHtml(
                                    'Ringkasan Riwayat Penyakit',
                                    res.ringkasan_riwayat_penyakit
                                )}

                                ${buildClinicalFieldHtml(
                                    'Pemeriksaan Fisik',
                                    res.pemeriksaan_fisik
                                )}
                            </div>
                        </section>

                        <section>
                            <div class="mb-4 flex items-center gap-3">
                                <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                                <h4 class="shrink-0 text-sm font-semibold text-on-surface">
                                    Hasil Perawatan
                                </h4>

                                <div class="h-px flex-1 bg-outline-variant/20"></div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                ${buildClinicalFieldHtml(
                                    'Hasil Lab / USG / EKG',
                                    res.lab_usg_ekg_ctg
                                )}

                                ${buildClinicalFieldHtml(
                                    'Riwayat Alergi',
                                    res.alergi
                                )}

                                ${buildClinicalFieldHtml(
                                    'Diet / Nutrisi',
                                    res.diet
                                )}

                                ${buildClinicalFieldHtml(
                                    'Terapi Selama Dirawat',
                                    res.terapi_selama_dirawat
                                )}
                            </div>
                        </section>

                        <section>
                            <div class="mb-4 flex items-center gap-3">
                                <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                                <h4 class="shrink-0 text-sm font-semibold text-on-surface">
                                    Informasi Kepulangan
                                </h4>

                                <div class="h-px flex-1 bg-outline-variant/20"></div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                ${buildClinicalFieldHtml(
                                    'Instruksi / Edukasi Saat Pulang',
                                    res.instruksi_edukasi
                                )}

                                ${buildClinicalFieldHtml(
                                    'Cara Pulang',
                                    res.cara_pulang
                                )}
                            </div>
                        </section>

                        <section>
                            <div class="mb-4 flex items-center gap-3">
                                <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                                <h4 class="shrink-0 text-sm font-semibold text-on-surface">
                                    Diagnosis dan Tindakan
                                </h4>

                                <div class="h-px flex-1 bg-outline-variant/20"></div>
                            </div>

                            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                ${buildListSectionHtml(
                                    'Diagnosis Akhir (ICD-10)',
                                    diagnosisItems,
                                    'nama'
                                )}

                                ${buildListSectionHtml(
                                    'Tindakan Medis (ICD-9)',
                                    tindakanItems,
                                    'nama'
                                )}
                            </div>
                        </section>
                    </div>
                `;
            }

            function buildClinicalFieldHtml(
                label,
                value
            ) {
                return `
                    <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                            ${escapeHtml(label)}
                        </p>

                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">
                            ${escapeHtml(value || '-')}
                        </p>
                    </div>
                `;
            }

            function buildListSectionHtml(
                title,
                items,
                nameKey
            ) {
                const content = buildListItemsHtml(
                    items,
                    nameKey
                );

                return `
                    <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5">
                        <p class="text-sm font-semibold text-on-surface">
                            ${escapeHtml(title)}
                        </p>

                        <div class="mt-4 space-y-2">
                            ${content}
                        </div>
                    </div>
                `;
            }

            function buildListItemsHtml(
                items,
                nameKey
            ) {
                if (
                    !Array.isArray(items)
                    || !items.length
                ) {
                    return `
                        <p class="text-sm italic text-on-surface-variant">
                            Tidak ada data
                        </p>
                    `;
                }

                return items.map(item => {
                    if (typeof item === 'string') {
                        return `
                            <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-3 text-sm text-on-surface">
                                ${escapeHtml(item)}
                            </div>
                        `;
                    }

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

                    return `
                        <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-3">
                            <p class="font-mono text-xs font-bold text-primary">
                                ${escapeHtml(kode)}
                            </p>

                            <p class="mt-1 text-sm leading-relaxed text-on-surface">
                                ${escapeHtml(nama)}
                            </p>
                        </div>
                    `;
                }).join('');
            }

            function buildAuditFieldHtml(
                label,
                value,
                monospace = false,
                highlighted = false
            ) {
                const wrapperClass = highlighted
                    ? 'border-primary/20 bg-primary/5'
                    : 'border-outline-variant/20 bg-surface-container-lowest';

                const valueClass = highlighted
                    ? 'text-primary font-semibold'
                    : 'text-on-surface';

                const fontClass = monospace
                    ? 'font-mono break-all'
                    : '';

                return `
                    <div class="min-w-0 rounded-lg border p-4 ${wrapperClass}">
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            ${escapeHtml(label)}
                        </p>

                        <p class="mt-2 text-xs leading-relaxed ${fontClass} ${valueClass}">
                            ${escapeHtml(value || '-')}
                        </p>
                    </div>
                `;
            }

            function buildEvidenceActionsHtml(
                txHash,
                cid
            ) {
                const normalizedTxHash =
                    String(txHash ?? '').trim();

                const normalizedCid =
                    normalizeCid(cid);

                if (
                    !normalizedTxHash
                    && !normalizedCid
                ) {
                    return '';
                }

                const blockchainUrl =
                    normalizedTxHash
                        ? `${BLOCKCHAIN_EXPLORER_URL}/${encodeURIComponent(
                            normalizedTxHash
                        )}`
                        : '';

                const ipfsUrl =
                    normalizedCid
                        ? `${IPFS_GATEWAY}${encodeURIComponent(
                            normalizedCid
                        )}`
                        : '';

                const blockchainButton =
                    normalizedTxHash
                        ? `
                            <a
                                href="${escapeHtml(blockchainUrl)}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary transition hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-primary/30 sm:w-auto"
                            >
                                <svg
                                    class="h-4 w-4 shrink-0"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M14 3h7m0 0v7m0-7L10 14M5 5h5M5 5a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2v-5"
                                    ></path>
                                </svg>

                                Lihat Bukti Blockchain
                            </a>
                        `
                        : '';

                const ipfsButton =
                    normalizedCid
                        ? `
                            <a
                                href="${escapeHtml(ipfsUrl)}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-primary/30 bg-surface-container-lowest px-4 py-2.5 text-sm font-semibold text-primary transition hover:bg-primary/5 focus:outline-none focus:ring-2 focus:ring-primary/20 sm:w-auto"
                            >
                                <svg
                                    class="h-4 w-4 shrink-0"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3zm0 0v9m8-4.5l-8 4.5m-8-4.5l8 4.5"
                                    ></path>
                                </svg>

                                Lihat Bukti IPFS
                            </a>
                        `
                        : '';

                return `
                    <div class="mt-5 flex flex-col gap-3 border-t border-outline-variant/20 pt-5 sm:flex-row sm:flex-wrap sm:justify-end">
                        ${blockchainButton}
                        ${ipfsButton}
                    </div>
                `;
            }

            function findResumeObjectDeep(payload) {
                if (
                    !payload
                    || typeof payload !== 'object'
                ) {
                    return {};
                }

                const found = deepFindObject(
                    payload,
                    isResumeObject
                );

                return found || {};
            }

            function deepFindObject(
                value,
                predicate,
                visited = new WeakSet()
            ) {
                if (
                    !value
                    || typeof value !== 'object'
                ) {
                    return null;
                }

                if (visited.has(value)) {
                    return null;
                }

                visited.add(value);

                if (
                    !Array.isArray(value)
                    && predicate(value)
                ) {
                    return value;
                }

                if (Array.isArray(value)) {
                    for (const item of value) {
                        const found = deepFindObject(
                            item,
                            predicate,
                            visited
                        );

                        if (found) {
                            return found;
                        }
                    }

                    return null;
                }

                const priorityKeys = [
                    'resume_medis',
                    'resume',
                    'resume_data',
                    'resumeData',
                    'resume_medis_baru',
                    'resume_baru',
                    'data_resume',
                    'data_resume_medis',
                    'data_koreksi',
                    'data_baru',
                    'dokumen_koreksi',
                    'dokumen_baru',
                    'data',
                    'dokumen',
                ];

                for (const key of priorityKeys) {
                    if (
                        Object.prototype.hasOwnProperty.call(
                            value,
                            key
                        )
                    ) {
                        const found = deepFindObject(
                            value[key],
                            predicate,
                            visited
                        );

                        if (found) {
                            return found;
                        }
                    }
                }

                for (const key of Object.keys(value)) {
                    if (priorityKeys.includes(key)) {
                        continue;
                    }

                    const found = deepFindObject(
                        value[key],
                        predicate,
                        visited
                    );

                    if (found) {
                        return found;
                    }
                }

                return null;
            }

            function isResumeObject(value) {
                if (
                    !value
                    || typeof value !== 'object'
                    || Array.isArray(value)
                ) {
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

                return resumeKeys.some(
                    key =>
                        Object.prototype.hasOwnProperty.call(
                            value,
                            key
                        )
                );
            }

            function findArrayDeep(
                payload,
                possibleKeys
            ) {
                const found = deepFindArrayByKeys(
                    payload,
                    possibleKeys
                );

                return Array.isArray(found)
                    ? found
                    : [];
            }

            function deepFindArrayByKeys(
                value,
                possibleKeys,
                visited = new WeakSet()
            ) {
                if (
                    !value
                    || typeof value !== 'object'
                ) {
                    return null;
                }

                if (visited.has(value)) {
                    return null;
                }

                visited.add(value);

                if (!Array.isArray(value)) {
                    for (const key of possibleKeys) {
                        if (
                            Object.prototype.hasOwnProperty.call(
                                value,
                                key
                            )
                            && Array.isArray(value[key])
                        ) {
                            return value[key];
                        }
                    }
                }

                if (Array.isArray(value)) {
                    for (const item of value) {
                        const found =
                            deepFindArrayByKeys(
                                item,
                                possibleKeys,
                                visited
                            );

                        if (found) {
                            return found;
                        }
                    }

                    return null;
                }

                for (const key of Object.keys(value)) {
                    const found = deepFindArrayByKeys(
                        value[key],
                        possibleKeys,
                        visited
                    );

                    if (found) {
                        return found;
                    }
                }

                return null;
            }

            function renderList(
                elementId,
                items,
                nameKey
            ) {
                const list = document.getElementById(
                    elementId
                );

                list.innerHTML = '';

                if (
                    !Array.isArray(items)
                    || !items.length
                ) {
                    list.innerHTML = `
                        <li class="list-none text-sm italic text-on-surface-variant">
                            Tidak ada data
                        </li>
                    `;

                    return;
                }

                items.forEach(item => {
                    const li = document.createElement('li');

                    li.className =
                        'rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-3';

                    if (typeof item === 'string') {
                        li.innerHTML = `
                            <p class="text-sm text-on-surface">
                                ${escapeHtml(item)}
                            </p>
                        `;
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

                        li.innerHTML = `
                            <p class="font-mono text-xs font-bold text-primary">
                                ${escapeHtml(kode)}
                            </p>

                            <p class="mt-1 text-sm leading-relaxed text-on-surface">
                                ${escapeHtml(nama)}
                            </p>
                        `;
                    }

                    list.appendChild(li);
                });
            }

            function formatDateTimeWib(value) {
                if (!value) {
                    return '-';
                }

                const date = new Date(value);

                if (Number.isNaN(date.getTime())) {
                    return '-';
                }

                return date.toLocaleString(
                    'id-ID',
                    {
                        timeZone: 'Asia/Jakarta',
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false,
                    }
                );
            }

            function formatBlockchainTimestamp(value) {
                const timestamp = Number(value ?? 0);

                if (
                    !Number.isFinite(timestamp)
                    || timestamp <= 0
                ) {
                    return '-';
                }

                return new Date(
                    timestamp * 1000
                ).toLocaleString(
                    'id-ID',
                    {
                        timeZone: 'Asia/Jakarta',
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false,
                    }
                ) + ' WIB';
            }

            function setText(id, value) {
                const element = document.getElementById(id);

                if (!element) {
                    return;
                }

                element.innerText = value || '-';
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