<x-layouts.app title="Audit Arsip Rekam Medis">

    @php
        $isValid = ($integritas['status'] ?? null) === 'valid';
        $isMismatch = ($integritas['status'] ?? null) === 'mismatch';
        $isUnavailable = ($integritas['status'] ?? null) === 'unavailable';

        $explorerBase = rtrim(
            (string) config('services.blockchain.explorer_url'),
            '/'
        );

        $contractAddress = (string) config(
            'blockchain.contract_address'
        );

        $formatBlockchainTime = function ($timestamp) {
            if (!$timestamp) {
                return '-';
            }

            return \Carbon\Carbon::createFromTimestamp(
                (int) $timestamp
            )
                ->setTimezone(config('app.timezone'))
                ->format('d M Y, H:i') . ' WIB';
        };

        $resumeFields = [
            'indikasiDirawat' => 'Indikasi Dirawat',
            'diagnosaMasuk' => 'Diagnosa Masuk',
            'ringkasanRiwayatPenyakit' => 'Ringkasan Riwayat Penyakit',
            'pemeriksaanFisik' => 'Pemeriksaan Fisik',
            'labUsgEkgCtg' => 'Hasil Lab / USG / EKG / CTG',
            'alergi' => 'Riwayat Alergi',
            'diet' => 'Diet / Nutrisi',
            'instruksiEdukasi' => 'Instruksi / Edukasi Saat Pulang',
            'terapiSelamaDirawat' => 'Terapi Selama Dirawat',
            'caraPulang' => 'Cara Pulang',
        ];
    @endphp

    {{-- Header halaman --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">
                Audit Arsip Rekam Medis
            </h1>

            <p class="mt-1 max-w-3xl text-sm leading-relaxed text-on-surface-variant">
                Sistem memvalidasi kesesuaian arsip final pada database
                dengan data yang tercatat pada blockchain sebelum
                dokumen klinis dapat ditampilkan.
            </p>
        </div>

        <x-ui.button
            variant="secondary"
            as="a"
            href="{{ route(
                'kepala-rekam-medis.arsip.riwayat',
                $pendaftaran->id_pasien
            ) }}"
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

    {{-- Pesan gagal download PDF --}}
    @if(session('error'))
        <div
            class="mb-6 flex items-start gap-4 rounded-xl border border-error/30 bg-error-container/30 p-5 shadow-sm"
            role="alert"
        >
            <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-error-container/60 text-error"
            >
                <svg
                    class="h-5 w-5"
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
                    />
                </svg>
            </div>

            <div class="min-w-0">
                <h3 class="text-sm font-bold text-error">
                    Download PDF Gagal
                </h3>

                <p class="mt-1 text-sm leading-relaxed text-error">
                    {{ session('error') }}
                </p>
            </div>
        </div>
    @endif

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
                    <x-ui.badge color="green">
                        Arsip Final
                    </x-ui.badge>

                    @if($isValid)
                        <x-ui.badge color="green">
                            Integritas Valid
                        </x-ui.badge>
                    @elseif($isMismatch)
                        <x-ui.badge color="red">
                            Integritas Tidak Sesuai
                        </x-ui.badge>
                    @else
                        <x-ui.badge color="yellow">
                            Belum Dapat Diverifikasi
                        </x-ui.badge>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 border-t border-outline-variant/20 pt-5 sm:grid-cols-2 xl:grid-cols-3">

                {{-- No. Registrasi --}}
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Nomor Registrasi
                    </p>

                    <p class="mt-1 font-mono text-sm font-semibold text-on-surface">
                        {{ $pendaftaran->no_registrasi }}
                    </p>
                </div>

                {{-- NIK --}}
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        NIK
                    </p>

                    <p class="mt-1 font-mono text-sm font-medium text-on-surface">
                        {{ $pendaftaran->pasien->nik ?? '-' }}
                    </p>
                </div>

                {{-- DPJP --}}
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Dokter Penanggung Jawab
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->dpjp?->nama_lengkap ?? '-' }}
                    </p>
                </div>

                {{-- Ruangan --}}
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

                {{-- Tanggal masuk --}}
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

                {{-- Tanggal keluar --}}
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
            </div>
        </div>
    </x-ui.card>

    {{-- Status integritas --}}
    @if($isValid)
        <div
            class="mb-6 flex items-start gap-4 rounded-xl border border-green-200 bg-green-50 p-5 shadow-sm"
            role="status"
        >
            <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-green-100 text-green-700"
            >
                <svg
                    class="h-5 w-5"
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
            </div>

            <div class="min-w-0">
                <h3 class="text-sm font-bold text-green-900">
                    Integritas Arsip Terverifikasi
                </h3>

                <p class="mt-1 text-sm leading-relaxed text-green-800">
                    Data final pada MySQL sesuai dengan data final yang
                    tercatat pada blockchain. Dokumen klinis di bawah
                    ditampilkan langsung dari blockchain.
                </p>
            </div>
        </div>
    @elseif($isMismatch)
        <div
            class="mb-6 flex items-start gap-4 rounded-xl border border-error/30 bg-error-container/30 p-5 shadow-sm"
            role="alert"
        >
            <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-error-container/60 text-error"
            >
                <svg
                    class="h-5 w-5"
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
                    />
                </svg>
            </div>

            <div class="min-w-0">
                <h3 class="text-sm font-bold text-error">
                    Integritas Arsip Tidak Sesuai
                </h3>

                <p class="mt-1 text-sm leading-relaxed text-error">
                    {{ $integritas['message'] }}
                    Data klinis tidak ditampilkan untuk mencegah penggunaan
                    arsip yang tidak konsisten.
                </p>
            </div>
        </div>
    @else
        <div
            class="mb-6 flex items-start gap-4 rounded-xl border border-amber-200 bg-amber-50 p-5 shadow-sm"
            role="alert"
        >
            <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700"
            >
                <svg
                    class="h-5 w-5"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"
                    />
                </svg>
            </div>

            <div class="min-w-0">
                <h3 class="text-sm font-bold text-amber-900">
                    Integritas Belum Dapat Diverifikasi
                </h3>

                <p class="mt-1 text-sm leading-relaxed text-amber-800">
                    {{ $integritas['message'] }}
                    Data klinis tidak ditampilkan sampai validasi blockchain
                    dapat dilakukan kembali.
                </p>
            </div>
        </div>
    @endif

    {{-- Bukti finalisasi blockchain --}}
    <x-ui.card
        title="Bukti Finalisasi Blockchain"
        description="Referensi transaksi finalisasi Rekam Medis pada jaringan blockchain."
    >
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

            {{-- Wallet Karu --}}
            <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                    Wallet Kepala Ruangan
                </p>

                <p class="mt-2 break-all font-mono text-xs text-on-surface">
                    {{ $rekamMedisBlockchain->wallet_karu ?? '-' }}
                </p>
            </div>

            {{-- Tx hash --}}
            <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                    Transaction Hash
                </p>

                <p class="mt-2 break-all font-mono text-xs text-on-surface">
                    {{ $rekamMedisBlockchain->tx_hash ?? '-' }}
                </p>
            </div>

            {{-- DPJP final verification --}}
            <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                    Verifikasi Rekam Medis DPJP
                </p>

                <p class="mt-2 text-sm font-medium text-on-surface">
                    {{ $rekamMedisBlockchain->verifikatorDpjp?->nama_lengkap ?? '-' }}
                </p>

                <p class="mt-1 text-xs text-on-surface-variant">
                    {{ $rekamMedisBlockchain->verified_at_dpjp?->format('d M Y, H:i') ?? '-' }}
                    WIB
                </p>
            </div>

            {{-- Finalisasi Karu --}}
            <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                    Finalisasi Kepala Ruangan
                </p>

                <p class="mt-2 text-sm font-medium text-on-surface">
                    {{ $rekamMedisBlockchain->finalizerKaru?->nama_lengkap ?? '-' }}
                </p>

                <p class="mt-1 text-xs text-on-surface-variant">
                    {{ $rekamMedisBlockchain->finalized_at?->format('d M Y, H:i') ?? '-' }}
                    WIB
                </p>
            </div>

            {{-- Contract --}}
            <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4 lg:col-span-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                    Smart Contract
                </p>

                <p class="mt-2 break-all font-mono text-xs text-on-surface">
                    {{ $contractAddress ?: '-' }}
                </p>
            </div>
        </div>

        {{-- Aksi Arsip --}}
        @if(
            ($isValid && $arsipData)
            ||
            ($rekamMedisBlockchain->tx_hash && $explorerBase)
        )
            <div
                class="mt-5 flex flex-col gap-3 border-t border-outline-variant/20 pt-5 sm:flex-row sm:items-center sm:justify-end"
            >
                {{-- Download PDF hanya jika integritas valid --}}
                @if($isValid && $arsipData)
                    <a
                        href="{{ route(
                            'kepala-rekam-medis.arsip.download',
                            $pendaftaran->id_pendaftaran
                        ) }}"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-primary bg-surface-container-lowest px-4 py-2.5 text-sm font-semibold text-primary transition hover:bg-primary/5 sm:w-auto"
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
                                d="M12 10v6m0 0l-3-3m3 3l3-3M6 20h12a2 2 0 002-2V8l-6-6H6a2 2 0 00-2 2v14a2 2 0 002 2z"
                            />
                        </svg>

                        Download PDF
                    </a>
                @endif

                {{-- Bukti blockchain tetap dapat dilihat --}}
                @if($rekamMedisBlockchain->tx_hash && $explorerBase)
                    <a
                        href="{{ $explorerBase }}/{{ $rekamMedisBlockchain->tx_hash }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary transition hover:opacity-90 sm:w-auto"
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
                                d="M14 3h7m0 0v7m0-7L10 14M5 5h5M5 5a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2v-5"
                            />
                        </svg>

                        Lihat Bukti Blockchain
                    </a>
                @endif
            </div>
        @endif
    </x-ui.card>

    {{--
        Data klinis hanya boleh dirender ketika backend telah
        memverifikasi bahwa snapshot MySQL dan blockchain sama.
    --}}
    @if($isValid && $arsipData)

        {{-- Metadata blockchain --}}
        <x-ui.card
            title="Metadata Arsip Blockchain"
            description="Metadata final yang dibaca langsung dari Smart Contract."
        >
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Verifikasi Rekam Medis DPJP
                    </p>

                    <p class="mt-2 text-sm font-medium text-on-surface">
                        {{ $formatBlockchainTime(
                            $arsipData['metadata']['waktuVerifikasiRekamMedisDpjp']
                        ) }}
                    </p>
                </div>

                <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Wallet Finalisasi
                    </p>

                    <p class="mt-2 break-all font-mono text-xs text-on-surface">
                        {{ $arsipData['metadata']['walletKaru'] }}
                    </p>
                </div>

                <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Waktu Finalisasi
                    </p>

                    <p class="mt-2 text-sm font-medium text-on-surface">
                        {{ $formatBlockchainTime(
                            $arsipData['metadata']['waktuFinalisasi']
                        ) }}
                    </p>
                </div>
            </div>
        </x-ui.card>

        {{-- Resume Medis dari blockchain --}}
        <x-ui.card
            title="Resume Medis"
            description="Data Resume Medis final yang dibaca langsung dari blockchain."
        >
            <div class="mb-6 flex flex-wrap gap-2">
                <x-ui.badge color="green">
                    Sumber: Blockchain
                </x-ui.badge>

                <x-ui.badge color="gray">
                    Versi {{ $arsipData['resume']['versi'] }}
                </x-ui.badge>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach($resumeFields as $field => $label)
                    <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                            {{ $label }}
                        </p>

                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">
                            {{ filled($arsipData['resume'][$field] ?? null)
                                ? $arsipData['resume'][$field]
                                : '-' }}
                        </p>
                    </div>
                @endforeach
            </div>

            {{-- Diagnosis dan Tindakan --}}
            <section class="mt-8">
                <div class="mb-4 flex items-center gap-3">
                    <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                    <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                        Diagnosis dan Tindakan
                    </h3>

                    <div class="h-px flex-1 bg-outline-variant/20"></div>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">

                    {{-- Diagnosis --}}
                    <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5">
                        <p class="text-sm font-semibold text-on-surface">
                            Diagnosis Akhir (ICD-10)
                        </p>

                        <div class="mt-4 space-y-2">
                            @forelse($arsipData['diagnosis'] as $diagnosis)
                                <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3">
                                    <p class="text-xs font-bold text-primary">
                                        {{ $diagnosis['kode'] }}
                                    </p>

                                    <p class="mt-1 text-sm text-on-surface">
                                        {{ $diagnosis['nama'] }}
                                    </p>
                                </div>
                            @empty
                                <p class="text-sm italic text-on-surface-variant">
                                    Tidak ada diagnosis.
                                </p>
                            @endforelse
                        </div>
                    </div>

                    {{-- Tindakan --}}
                    <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5">
                        <p class="text-sm font-semibold text-on-surface">
                            Tindakan Medis (ICD-9-CM)
                        </p>

                        <div class="mt-4 space-y-2">
                            @forelse($arsipData['tindakan'] as $tindakan)
                                <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3">
                                    <p class="text-xs font-bold text-primary">
                                        {{ $tindakan['kode'] }}
                                    </p>

                                    <p class="mt-1 text-sm text-on-surface">
                                        {{ $tindakan['nama'] }}
                                    </p>
                                </div>
                            @empty
                                <p class="text-sm italic text-on-surface-variant">
                                    Tidak ada tindakan.
                                </p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </section>
        </x-ui.card>

        {{-- CPPT dari blockchain --}}
        <x-ui.card
            title="Catatan Perkembangan Pasien Terintegrasi (CPPT)"
            description="Seluruh CPPT final yang ditampilkan berasal langsung dari blockchain."
            :noPadding="true"
        >
            <div class="bg-surface-container-lowest p-5 sm:p-6">
                <div class="space-y-4">
                    @forelse($arsipData['cppts'] as $cppt)
                        <details
                            class="group overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-lowest"
                        >
                            <summary
                                class="cursor-pointer list-none px-5 py-4 transition-colors hover:bg-primary/5"
                            >
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <div class="flex flex-wrap gap-2">
                                            <x-ui.badge color="green">
                                                Blockchain
                                            </x-ui.badge>

                                            <x-ui.badge color="blue">
                                                CPPT {{ $cppt['cpptKe'] }}
                                            </x-ui.badge>

                                            <x-ui.badge color="gray">
                                                Versi {{ $cppt['versi'] }}
                                            </x-ui.badge>
                                        </div>

                                        <p class="mt-3 text-sm font-semibold text-on-surface">
                                            {{ $formatBlockchainTime(
                                                $cppt['waktuCatatan']
                                            ) }}
                                        </p>

                                        <p class="mt-1 text-xs text-on-surface-variant">
                                            Verifikasi DPJP:
                                            {{ $formatBlockchainTime(
                                                $cppt['waktuVerifikasiDpjp']
                                            ) }}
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
                                </div>
                            </summary>

                            <div class="border-t border-outline-variant/20 p-5">
                                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

                                    @foreach([
                                        'subjektif' => 'Subjektif',
                                        'objektif' => 'Objektif',
                                        'asesmen' => 'Asesmen',
                                        'plan' => 'Plan',
                                    ] as $field => $label)
                                        <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                                            <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                                {{ $label }}
                                            </p>

                                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">
                                                {{ filled($cppt[$field] ?? null)
                                                    ? $cppt[$field]
                                                    : '-' }}
                                            </p>
                                        </div>
                                    @endforeach

                                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 lg:col-span-2">
                                        <p class="text-xs font-bold uppercase tracking-wide text-amber-800">
                                            Instruksi Medis
                                        </p>

                                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-amber-900">
                                            {{ filled($cppt['instruksi'] ?? null)
                                                ? $cppt['instruksi']
                                                : '-' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </details>
                    @empty
                        <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5 text-center">
                            <p class="text-sm italic text-on-surface-variant">
                                Tidak ada CPPT pada arsip blockchain.
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>
        </x-ui.card>

    @else
        {{-- Clinical content intentionally blocked --}}
        <x-ui.card>
            <div class="py-6 text-center">
                <div
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-surface-container-high text-on-surface-variant"
                >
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
                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2h-1V7a5 5 0 00-10 0v4H6a2 2 0 00-2 2v6a2 2 0 002 2z"
                        />
                    </svg>
                </div>

                <h3 class="mt-4 text-base font-semibold text-on-surface">
                    Data Klinis Tidak Dapat Ditampilkan
                </h3>

                <p class="mx-auto mt-2 max-w-2xl text-sm leading-relaxed text-on-surface-variant">
                    Dokumen CPPT dan Resume Medis hanya dapat dibuka setelah
                    integritas arsip berhasil diverifikasi terhadap blockchain.
                </p>
            </div>
        </x-ui.card>
    @endif

</x-layouts.app>