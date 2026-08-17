<x-layouts.app title="Verifikasi Rekam Medis">

    @php
        $rmb = $pendaftaran->rekamMedisBlockchain;

        $resumeAktif = $pendaftaran->resumeMedis;

        $resumeRiwayat =
            $pendaftaran->resumeMedisRiwayat
            ?? collect();

        $cpptsAktif =
            $pendaftaran->cpptsAktif
            ?? collect();

        $riwayatVerifikasi =
            $pendaftaran->riwayatVerifikasiRekamMedis
            ?? collect();

        /*
        |--------------------------------------------------------------------------
        | Status finalisasi
        |--------------------------------------------------------------------------
        */

        $statusFinalisasi =
            $rmb?->status_finalisasi
            ?? 'idle';

        $sudahDiverifikasiDpjp =
            $rmb?->verified_by_dpjp !== null
            && $rmb?->verified_at_dpjp !== null;

        $sudahFinalized =
            $statusFinalisasi === 'finalized';

        $sedangProcessing =
            $statusFinalisasi === 'processing';

        $sudahSubmitted =
            $statusFinalisasi === 'submitted';

        /*
        |--------------------------------------------------------------------------
        | Kesiapan CPPT aktif
        |--------------------------------------------------------------------------
        */

        $jumlahCpptAktif =
            $cpptsAktif->count();

        $cpptBelumDiverifikasi =
            $cpptsAktif->contains(
                fn ($cppt) =>
                    $cppt->verified_by_dpjp === null
                    || $cppt->verified_at_dpjp === null
            );

        $seluruhCpptSiap =
            $jumlahCpptAktif > 0
            && !$cpptBelumDiverifikasi;

        /*
        |--------------------------------------------------------------------------
        | Kesiapan finalisasi Kepala Ruangan
        |--------------------------------------------------------------------------
        */

        $siapFinalisasi =
            $statusFinalisasi === 'idle'
            && $rmb?->locked_at === null
            && $rmb?->lock_token === null
            && $sudahDiverifikasiDpjp
            && $resumeAktif !== null
            && $seluruhCpptSiap;

        /*
        |--------------------------------------------------------------------------
        | Resume versi terdahulu
        |--------------------------------------------------------------------------
        */

        $resumeRiwayatLama =
            $resumeRiwayat
                ->reject(
                    function ($resumeItem) use (
                        $resumeAktif
                    ) {
                        return $resumeAktif
                            && $resumeItem->id_resume
                                === $resumeAktif->id_resume;
                    }
                )
                ->values();

        /*
        |--------------------------------------------------------------------------
        | Field Resume
        |--------------------------------------------------------------------------
        */

        $ringkasanResumeFields = [
            'indikasi_dirawat' =>
                'Indikasi Dirawat',

            'diagnosa_masuk' =>
                'Diagnosa Masuk',

            'ringkasan_riwayat_penyakit' =>
                'Ringkasan Riwayat Penyakit',

            'pemeriksaan_fisik' =>
                'Pemeriksaan Fisik',
        ];

        $hasilPerawatanFields = [
            'lab_usg_ekg_ctg' =>
                'Hasil Lab / USG / EKG',

            'alergi' =>
                'Riwayat Alergi',

            'diet' =>
                'Diet / Nutrisi',

            'terapi_selama_dirawat' =>
                'Terapi Selama Dirawat',
        ];

        $kepulanganFields = [
            'instruksi_edukasi' =>
                'Instruksi / Edukasi Saat Pulang',

            'cara_pulang' =>
                'Cara Pulang',
        ];
    @endphp

    {{-- Notifikasi berhasil --}}
    @if(session('success'))
        <div
            role="alert"
            class="mb-6 flex items-start gap-3 rounded-lg border border-primary/20 bg-primary/10 px-4 py-3 text-sm font-medium text-primary"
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

    {{-- Notifikasi gagal --}}
    @if(session('error'))
        <div
            role="alert"
            class="mb-6 flex items-start gap-3 rounded-lg border border-error/20 bg-error-container/30 px-4 py-3 text-sm font-medium text-error"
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
            role="alert"
            class="mb-6 flex items-start gap-3 rounded-lg border border-error/20 bg-error-container/30 px-4 py-3 text-sm font-medium text-error"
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
                Verifikasi Rekam Medis
            </h1>

            <p class="mt-1 text-sm text-on-surface-variant">
                Periksa CPPT, Resume Medis, riwayat koreksi, dan verifikasi DPJP
                sebelum melakukan verifikasi akhir Rekam Medis.
            </p>
        </div>

        <x-ui.button
            variant="secondary"
            as="a"
            href="{{ route('kepala-ruangan.verifikasi-rekam-medis.index') }}"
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

            Kembali
        </x-ui.button>
    </div>

    {{-- Ringkasan pasien dan dokumen --}}
    <x-ui.card>
        <div class="flex flex-col gap-5">

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">

                {{-- Identitas pasien --}}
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
                            {{ $pendaftaran->pasien->nama_lengkap ?? '-' }}
                        </h2>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            No. RM:
                            <span class="font-semibold text-on-surface">
                                {{ $pendaftaran->pasien->no_rm ?? '-' }}
                            </span>
                        </p>
                    </div>
                </div>

                {{-- Status dokumen --}}
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.badge color="gray">
                        {{ $pendaftaran->status_perawatan }}
                    </x-ui.badge>

                    @if($sudahFinalized)
                        <x-ui.badge color="green">
                            Finalized
                        </x-ui.badge>

                    @elseif($sudahSubmitted)
                        <x-ui.badge color="yellow">
                            Menunggu Blockchain
                        </x-ui.badge>

                    @elseif($sedangProcessing)
                        <x-ui.badge color="yellow">
                            Sedang Diproses
                        </x-ui.badge>

                    @elseif($siapFinalisasi)
                        <x-ui.badge color="blue">
                            Siap Finalisasi
                        </x-ui.badge>

                    @else
                        <x-ui.badge color="yellow">
                            Belum Siap
                        </x-ui.badge>
                    @endif

                    @if($resumeAktif)
                        @if($resumeAktif->is_koreksi)
                            <x-ui.badge color="blue">
                                Resume Aktif: Koreksi
                            </x-ui.badge>
                        @else
                            <x-ui.badge color="gray">
                                Resume Aktif: Awal
                            </x-ui.badge>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Detail registrasi --}}
            <div class="grid grid-cols-1 gap-5 border-t border-outline-variant/20 pt-5 sm:grid-cols-2 lg:grid-cols-4">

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
                        {{ $pendaftaran->dpjp->nama_lengkap ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Tanggal Masuk
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->tanggal_masuk?->format('d M Y, H:i') ?? '-' }}
                        @if($pendaftaran->tanggal_masuk)
                            WIB
                        @endif
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Tanggal Keluar
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->tanggal_keluar?->format('d M Y, H:i') ?? '-' }}
                        @if($pendaftaran->tanggal_keluar)
                            WIB
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- Progres verifikasi Rekam Medis --}}
    <x-ui.card
        title="Progres Verifikasi Rekam Medis"
        description="Rekam Medis melalui verifikasi DPJP sebelum verifikasi akhir dan finalisasi oleh Kepala Ruangan."
    >
        <div class="space-y-5">

            {{-- Kesiapan dokumen --}}
            <div
                class="rounded-xl border p-5 {{ $seluruhCpptSiap && $resumeAktif
                    ? 'border-primary/20 bg-primary/5'
                    : 'border-outline-variant/30 bg-surface-container-low' }}"
            >
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="font-semibold text-on-surface">
                            Kesiapan Dokumen
                        </h3>

                        <p class="mt-2 text-sm text-on-surface-variant">
                            @if($seluruhCpptSiap && $resumeAktif)
                                Seluruh dokumen aktif telah memenuhi persyaratan
                                untuk proses verifikasi Rekam Medis.
                            @elseif($cpptsAktif->isEmpty())
                                CPPT aktif belum tersedia.
                            @elseif($cpptBelumDiverifikasi)
                                Masih terdapat CPPT aktif yang belum diverifikasi
                                secara individual oleh DPJP.
                            @elseif(!$resumeAktif)
                                Resume Medis aktif belum tersedia.
                            @else
                                Dokumen belum memenuhi seluruh persyaratan.
                            @endif
                        </p>
                    </div>

                    @if($seluruhCpptSiap && $resumeAktif)
                        <x-ui.badge color="green">
                            Lengkap
                        </x-ui.badge>
                    @else
                        <x-ui.badge color="yellow">
                            Belum Lengkap
                        </x-ui.badge>
                    @endif
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 border-t border-outline-variant/20 pt-4 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            CPPT Aktif
                        </p>

                        <p class="mt-1 text-sm font-medium text-on-surface">
                            {{ $jumlahCpptAktif }} dokumen
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Resume Medis Aktif
                        </p>

                        <p class="mt-1 text-sm font-medium text-on-surface">
                            @if($resumeAktif)
                                Versi {{ $resumeAktif->versi }}
                            @else
                                -
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            {{-- Tahapan verifikasi --}}
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">

                {{-- Tahap 1 DPJP --}}
                <div
                    class="rounded-xl border p-5 {{ $sudahDiverifikasiDpjp
                        ? 'border-primary/20 bg-primary/5'
                        : 'border-outline-variant/30 bg-surface-container-low' }}"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Tahap 1
                            </p>

                            <h3 class="mt-1 font-semibold text-on-surface">
                                Verifikasi Rekam Medis oleh DPJP
                            </h3>
                        </div>

                        @if($sudahDiverifikasiDpjp)
                            <x-ui.badge color="green">
                                Terverifikasi
                            </x-ui.badge>
                        @else
                            <x-ui.badge color="gray">
                                Menunggu
                            </x-ui.badge>
                        @endif
                    </div>

                    <p class="mt-4 text-sm text-on-surface-variant">
                        @if($sudahDiverifikasiDpjp)
                            Rekam Medis telah diverifikasi secara keseluruhan oleh DPJP.
                        @else
                            Rekam Medis belum memperoleh verifikasi keseluruhan oleh DPJP.
                        @endif
                    </p>

                    <div class="mt-4 space-y-3 border-t border-outline-variant/20 pt-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Verifikator
                            </p>

                            <p class="mt-1 text-sm font-medium text-on-surface">
                                {{ $sudahDiverifikasiDpjp
                                    ? ($rmb?->verifikatorDpjp?->nama_lengkap ?? '-')
                                    : '-' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Waktu Verifikasi
                            </p>

                            <p class="mt-1 text-sm font-medium text-on-surface">
                                @if($sudahDiverifikasiDpjp && $rmb?->verified_at_dpjp)
                                    {{ $rmb->verified_at_dpjp->format('d M Y, H:i:s') }}
                                    WIB
                                @else
                                    -
                                @endif
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Tahap 2 Kepala Ruangan --}}
                <div
                    class="rounded-xl border p-5 {{ $sudahFinalized
                        ? 'border-primary/20 bg-primary/5'
                        : 'border-outline-variant/30 bg-surface-container-low' }}"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Tahap 2
                            </p>

                            <h3 class="mt-1 font-semibold text-on-surface">
                                Verifikasi Akhir oleh Kepala Ruangan
                            </h3>
                        </div>

                        @if($sudahFinalized)
                            <x-ui.badge color="green">
                                Finalized
                            </x-ui.badge>

                        @elseif($sudahSubmitted)
                            <x-ui.badge color="yellow">
                                Menunggu Blockchain
                            </x-ui.badge>

                        @elseif($sedangProcessing)
                            <x-ui.badge color="yellow">
                                Sedang Diproses
                            </x-ui.badge>

                        @elseif($siapFinalisasi)
                            <x-ui.badge color="blue">
                                Siap Finalisasi
                            </x-ui.badge>

                        @else
                            <x-ui.badge color="gray">
                                Belum Siap
                            </x-ui.badge>
                        @endif
                    </div>

                    <p class="mt-4 text-sm text-on-surface-variant">
                        @if($sudahFinalized)
                            Rekam Medis telah melalui verifikasi akhir dan
                            berhasil difinalisasi ke blockchain.

                        @elseif($sudahSubmitted)
                            Transaksi finalisasi telah dikirim ke blockchain
                            dan sedang menunggu penyelesaian.

                        @elseif($sedangProcessing)
                            Snapshot final telah disiapkan dan proses finalisasi
                            sedang berlangsung.

                        @elseif($siapFinalisasi)
                            Verifikasi DPJP telah selesai. Rekam Medis siap
                            memperoleh verifikasi akhir Kepala Ruangan.

                        @else
                            Verifikasi akhir belum dapat dilakukan.
                        @endif
                    </p>

                    <div class="mt-4 space-y-3 border-t border-outline-variant/20 pt-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Verifikator
                            </p>

                            <p class="mt-1 text-sm font-medium text-on-surface">
                                @if($sudahFinalized)
                                    {{ $rmb?->finalizerKaru?->nama_lengkap ?? '-' }}
                                @else
                                    -
                                @endif
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Waktu Finalisasi
                            </p>

                            <p class="mt-1 text-sm font-medium text-on-surface">
                                @if($sudahFinalized && $rmb?->finalized_at)
                                    {{ $rmb->finalized_at->format('d M Y, H:i:s') }}
                                    WIB
                                @else
                                    -
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- Seluruh riwayat CPPT --}}
    <x-ui.card
        title="Riwayat CPPT Lengkap"
        description="Menampilkan CPPT awal, CPPT koreksi, status aktif, dan status verifikasi DPJP."
        :noPadding="true"
    >
        <div class="max-h-160 overflow-auto">
            <x-ui.table
                :headers="[
                    [
                        'label' => 'Waktu dan Petugas',
                        'classes' => 'w-60',
                    ],
                    'SOAP dan Instruksi',
                ]"
            >
                @forelse($pendaftaran->cppts as $cppt)
                    @php
                        $isCpptAktif =
                            (bool) $cppt->is_active;

                        $cpptTerverifikasi =
                            $cppt->verified_by_dpjp !== null
                            && $cppt->verified_at_dpjp !== null;
                    @endphp

                    <tr
                        class="align-top transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                    >
                        <td class="whitespace-normal px-6 py-5">
                            <p class="font-semibold text-on-surface">
                                {{ $cppt->waktu_catatan?->format('d M Y') ?? '-' }}
                            </p>

                            <p class="mt-1 text-sm font-medium text-primary">
                                {{ $cppt->waktu_catatan?->format('H:i') ?? '-' }}
                                WIB
                            </p>

                            <div class="mt-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                    Petugas
                                </p>

                                <p class="mt-1 text-sm font-medium text-on-surface">
                                    {{ $cppt->pembuat->nama_lengkap ?? '-' }}
                                </p>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-2">
                                <x-ui.badge color="gray">
                                    CPPT {{ $cppt->cppt_ke }}
                                </x-ui.badge>

                                <x-ui.badge color="gray">
                                    Versi {{ $cppt->versi }}
                                </x-ui.badge>

                                @if($cppt->is_koreksi)
                                    <x-ui.badge color="blue">
                                        Koreksi
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge color="gray">
                                        Versi Awal
                                    </x-ui.badge>
                                @endif

                                @if($isCpptAktif)
                                    <x-ui.badge color="green">
                                        Aktif
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge color="yellow">
                                        Tidak Aktif
                                    </x-ui.badge>
                                @endif

                                @if($cpptTerverifikasi)
                                    <x-ui.badge color="green">
                                        Terverifikasi DPJP
                                    </x-ui.badge>
                                @elseif($isCpptAktif)
                                    <x-ui.badge color="red">
                                        Belum Verifikasi DPJP
                                    </x-ui.badge>
                                @endif
                            </div>

                            @if($cppt->is_koreksi && $cppt->cpptAsal)
                                <div class="mt-3 rounded-lg border border-primary/15 bg-primary/5 px-3 py-2">
                                    <p class="text-xs text-on-surface-variant">
                                        Koreksi dari
                                        <span class="font-semibold text-on-surface">
                                            CPPT {{ $cppt->cpptAsal->cppt_ke }}
                                            Versi {{ $cppt->cpptAsal->versi }}
                                        </span>
                                    </p>

                                    @if($cppt->cpptAsal->pembuat)
                                        <p class="mt-1 text-xs text-on-surface-variant">
                                            Dibuat oleh
                                            <span class="font-medium text-on-surface">
                                                {{ $cppt->cpptAsal->pembuat->nama_lengkap ?? '-' }}
                                            </span>
                                        </p>
                                    @endif
                                </div>
                            @endif

                            @if($cpptTerverifikasi)
                                <div class="mt-3 rounded-lg border border-outline-variant/20 bg-surface-container-low px-3 py-2">
                                    <p class="text-xs font-semibold text-on-surface">
                                        Verifikasi DPJP
                                    </p>

                                    <p class="mt-1 text-xs text-on-surface-variant">
                                        {{ $cppt->verifikator->nama_lengkap ?? '-' }}
                                    </p>

                                    <p class="mt-1 text-xs text-on-surface-variant">
                                        {{ $cppt->verified_at_dpjp?->format('d M Y, H:i') ?? '-' }}
                                        WIB
                                    </p>
                                </div>
                            @endif
                        </td>

                        <td class="min-w-180 whitespace-normal px-6 py-5">
                            <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">

                                <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3">
                                    <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                        Subjektif
                                    </p>

                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($cppt->subjektif ?: '-') }}</p>
                                </div>

                                <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3">
                                    <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                        Objektif
                                    </p>

                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($cppt->objektif ?: '-') }}</p>
                                </div>

                                <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3">
                                    <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                        Asesmen
                                    </p>

                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($cppt->asesmen ?: '-') }}</p>
                                </div>

                                <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3">
                                    <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                        Plan
                                    </p>

                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($cppt->plan ?: '-') }}</p>
                                </div>

                                @if($cppt->instruksi)
                                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 lg:col-span-2">
                                        <p class="text-xs font-bold uppercase tracking-wide text-amber-800">
                                            Instruksi Medis
                                        </p>

                                        <p class="mt-1 whitespace-pre-line text-sm leading-6 text-amber-900">{{ trim($cppt->instruksi) }}</p>
                                    </div>
                                @endif
                            </div>
                        </td>
                    </tr>

                @empty
                    <tr>
                        <td colspan="2" class="px-6 py-12 text-center">
                            <p class="text-sm font-medium text-on-surface">
                                Belum ada riwayat CPPT
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Catatan perkembangan pasien belum tersedia.
                            </p>
                        </td>
                    </tr>
                @endforelse
            </x-ui.table>
        </div>
    </x-ui.card>

    {{-- Resume Medis aktif --}}
    <x-ui.card
        title="Resume Medis Aktif"
        description="Versi Resume Medis terbaru yang menjadi bagian dari Rekam Medis saat ini."
    >
        @if($resumeAktif)
            <div class="mb-6 flex flex-wrap gap-2">
                @if($resumeAktif->is_koreksi)
                    <x-ui.badge color="blue">
                        Resume Koreksi
                    </x-ui.badge>
                @else
                    <x-ui.badge color="gray">
                        Resume Awal
                    </x-ui.badge>
                @endif

                <x-ui.badge color="green">
                    Resume Aktif
                </x-ui.badge>

                <x-ui.badge color="gray">
                    Versi {{ $resumeAktif->versi }}
                </x-ui.badge>

                <x-ui.badge color="gray">
                    Versi Terdahulu: {{ $resumeRiwayatLama->count() }}
                </x-ui.badge>
            </div>

            {{-- Ringkasan klinis --}}
            <section>
                <div class="mb-4 flex items-center gap-3">
                    <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                    <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                        Ringkasan Klinis
                    </h3>

                    <div class="h-px flex-1 bg-outline-variant/20"></div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach($ringkasanResumeFields as $field => $label)
                        <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                {{ $label }}
                            </p>

                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeAktif->{$field} ?: '-') }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Hasil perawatan --}}
            <section class="mt-8">
                <div class="mb-4 flex items-center gap-3">
                    <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                    <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                        Hasil Perawatan
                    </h3>

                    <div class="h-px flex-1 bg-outline-variant/20"></div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach($hasilPerawatanFields as $field => $label)
                        <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                {{ $label }}
                            </p>

                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeAktif->{$field} ?: '-') }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Informasi kepulangan --}}
            <section class="mt-8">
                <div class="mb-4 flex items-center gap-3">
                    <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                    <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                        Informasi Kepulangan
                    </h3>

                    <div class="h-px flex-1 bg-outline-variant/20"></div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach($kepulanganFields as $field => $label)
                        <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                {{ $label }}
                            </p>

                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeAktif->{$field} ?: '-') }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Diagnosis dan tindakan --}}
            <section class="mt-8">
                <div class="mb-4 flex items-center gap-3">
                    <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                    <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                        Diagnosis dan Tindakan
                    </h3>

                    <div class="h-px flex-1 bg-outline-variant/20"></div>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5">
                        <p class="text-sm font-semibold text-on-surface">
                            Diagnosis Akhir (ICD-10)
                        </p>

                        <div class="mt-4 space-y-2">
                            @forelse($resumeAktif->diagnosis as $diag)
                                <div class="rounded-lg border border-primary/15 bg-surface-container-lowest p-3">
                                    <p class="text-xs font-bold text-primary">
                                        {{ $diag->kode }}
                                    </p>

                                    <p class="mt-1 text-sm text-on-surface">
                                        {{ $diag->nama_diagnosis }}
                                    </p>
                                </div>
                            @empty
                                <p class="text-sm italic text-on-surface-variant">
                                    Tidak ada diagnosis.
                                </p>
                            @endforelse
                        </div>
                    </div>

                    <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5">
                        <p class="text-sm font-semibold text-on-surface">
                            Tindakan Medis (ICD-9)
                        </p>

                        <div class="mt-4 space-y-2">
                            @forelse($resumeAktif->tindakan as $tindak)
                                <div class="rounded-lg border border-primary/15 bg-surface-container-lowest p-3">
                                    <p class="text-xs font-bold text-primary">
                                        {{ $tindak->kode }}
                                    </p>

                                    <p class="mt-1 text-sm text-on-surface">
                                        {{ $tindak->nama_tindakan }}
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

        @else
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                <p class="text-sm font-medium text-amber-900">
                    Resume Medis belum tersedia
                </p>

                <p class="mt-1 text-sm text-amber-800">
                    Verifikasi akhir belum dapat dilakukan.
                </p>
            </div>
        @endif
    </x-ui.card>

    {{-- Riwayat Resume --}}
    @if($resumeRiwayatLama->isNotEmpty())
        <x-ui.card
            title="Riwayat Resume Medis"
            description="Buka setiap versi untuk membandingkan isi Resume Medis sebelum dan sesudah koreksi."
        >
            <div class="space-y-4">
                @foreach($resumeRiwayatLama as $resumeItem)
                    <details
                        class="group overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-lowest"
                    >
                        <summary
                            class="flex cursor-pointer list-none items-center justify-between gap-4 bg-surface-container-low px-5 py-4 transition-colors hover:bg-primary/5"
                        >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-semibold text-on-surface">
                                        @if($resumeItem->is_koreksi)
                                            Resume Versi {{ $resumeItem->versi }} — Koreksi
                                        @else
                                            Resume Versi {{ $resumeItem->versi }} — Awal
                                        @endif
                                    </p>

                                    <x-ui.badge color="gray">
                                        Riwayat
                                    </x-ui.badge>
                                </div>

                                @if($resumeItem->created_at)
                                    <p class="mt-2 text-xs text-on-surface-variant">
                                        Dibuat
                                        <span class="font-medium text-on-surface">
                                            {{ $resumeItem->created_at->format('d M Y, H:i') }}
                                            WIB
                                        </span>
                                    </p>
                                @endif

                                <div class="mt-2 flex flex-wrap gap-3 text-xs text-on-surface-variant">
                                    <span>
                                        Versi
                                        <span class="font-semibold text-on-surface">
                                            {{ $resumeItem->versi }}
                                        </span>
                                    </span>
                                </div>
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
                                @foreach($ringkasanResumeFields as $field => $label)
                                    <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                            {{ $label }}
                                        </p>

                                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeItem->{$field} ?: '-') }}</p>
                                    </div>
                                @endforeach

                                @foreach($hasilPerawatanFields as $field => $label)
                                    <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                            {{ $label }}
                                        </p>

                                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeItem->{$field} ?: '-') }}</p>
                                    </div>
                                @endforeach

                                @foreach($kepulanganFields as $field => $label)
                                    <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                            {{ $label }}
                                        </p>

                                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeItem->{$field} ?: '-') }}</p>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-2">
                                <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-4">
                                    <p class="text-sm font-semibold text-on-surface">
                                        Diagnosis Akhir (ICD-10)
                                    </p>

                                    <div class="mt-3 space-y-2">
                                        @forelse($resumeItem->diagnosis as $diag)
                                            <div class="rounded-lg bg-surface-container-lowest p-3">
                                                <p class="text-xs font-bold text-primary">
                                                    {{ $diag->kode }}
                                                </p>

                                                <p class="mt-1 text-sm text-on-surface">
                                                    {{ $diag->nama_diagnosis }}
                                                </p>
                                            </div>
                                        @empty
                                            <p class="text-sm italic text-on-surface-variant">
                                                Tidak ada diagnosis.
                                            </p>
                                        @endforelse
                                    </div>
                                </div>

                                <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-4">
                                    <p class="text-sm font-semibold text-on-surface">
                                        Tindakan Medis (ICD-9)
                                    </p>

                                    <div class="mt-3 space-y-2">
                                        @forelse($resumeItem->tindakan as $tindak)
                                            <div class="rounded-lg bg-surface-container-lowest p-3">
                                                <p class="text-xs font-bold text-primary">
                                                    {{ $tindak->kode }}
                                                </p>

                                                <p class="mt-1 text-sm text-on-surface">
                                                    {{ $tindak->nama_tindakan }}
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
                        </div>
                    </details>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    {{-- Riwayat verifikasi DPJP --}}
    @if($riwayatVerifikasi->isNotEmpty())
        <x-ui.card
            title="Riwayat Verifikasi Rekam Medis"
            description="Menampilkan riwayat verifikasi Rekam Medis keseluruhan oleh DPJP."
        >
            <div class="space-y-3">
                @foreach($riwayatVerifikasi as $riwayat)
                    <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-on-surface">
                                    {{ $riwayat->verifikatorDpjp->nama_lengkap ?? '-' }}
                                </p>

                                <p class="mt-1 text-xs text-on-surface-variant">
                                    Diverifikasi:
                                    {{ $riwayat->verified_at_dpjp?->format('d M Y, H:i:s') ?? '-' }}
                                    WIB
                                </p>
                            </div>

                            @if($riwayat->invalidated_at)
                                <div class="text-right">
                                    <x-ui.badge color="yellow">
                                        Tidak Berlaku
                                    </x-ui.badge>

                                    <p class="mt-2 text-xs text-on-surface-variant">
                                        Dibatalkan:
                                        {{ $riwayat->invalidated_at->format('d M Y, H:i:s') }}
                                        WIB
                                    </p>
                                </div>
                            @else
                                <x-ui.badge color="green">
                                    Berlaku
                                </x-ui.badge>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    {{-- Tindakan finalisasi --}}
    <x-ui.card
        title="Tindakan Verifikasi"
        description="Verifikasi akhir tersedia setelah seluruh dokumen dan verifikasi DPJP memenuhi persyaratan."
    >
        <div
            id="actionContainer"
            class="flex min-h-24 items-center justify-center rounded-xl border border-outline-variant/20 bg-surface-container-low p-5 text-center"
        >
            @if(!$resumeAktif)
                <div>
                    <p class="text-sm font-medium text-on-surface">
                        Verifikasi akhir belum tersedia
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        Resume Medis aktif belum tersedia.
                    </p>
                </div>

            @elseif($cpptsAktif->isEmpty())
                <div>
                    <p class="text-sm font-medium text-on-surface">
                        Verifikasi akhir belum tersedia
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        CPPT aktif belum tersedia.
                    </p>
                </div>

            @elseif($cpptBelumDiverifikasi)
                <div>
                    <p class="text-sm font-medium text-on-surface">
                        Verifikasi akhir belum tersedia
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        Masih terdapat CPPT aktif yang belum diverifikasi DPJP.
                    </p>
                </div>

            @elseif(!$sudahDiverifikasiDpjp)
                <div>
                    <p class="text-sm font-medium text-on-surface">
                        Menunggu verifikasi DPJP
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        Rekam Medis belum diverifikasi secara keseluruhan oleh DPJP.
                    </p>
                </div>

            @elseif($sudahFinalized)
                <div class="flex flex-col items-center">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-primary/10 text-primary">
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
                            />
                        </svg>
                    </div>

                    <p class="mt-3 text-sm font-semibold text-primary">
                        Rekam Medis telah difinalisasi
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        Data final telah berhasil dicatat ke blockchain.
                    </p>
                </div>

            @elseif($sudahSubmitted)
                <div>
                    <p class="text-sm font-medium text-on-surface">
                        Transaksi finalisasi telah dikirim
                    </p>

                    @if($rmb?->tx_hash)
                        <p class="mt-2 break-all font-mono text-xs text-on-surface-variant">
                            {{ $rmb->tx_hash }}
                        </p>
                    @endif

                    <p class="mt-2 text-sm text-on-surface-variant">
                        Periksa status transaksi untuk menyelesaikan proses finalisasi.
                    </p>

                    <div class="mt-4">
                        <x-ui.button
                            type="button"
                            variant="primary"
                            id="btnPeriksaTransaksi"
                            onclick="periksaTransaksiBerjalan()"
                        >
                            Periksa Status Transaksi
                        </x-ui.button>
                    </div>
                </div>

            @elseif($sedangProcessing)
                <div>
                    <p class="text-sm font-medium text-on-surface">
                        Proses finalisasi belum selesai
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        Sistem telah menyiapkan snapshot final.
                        Lanjutkan proses menggunakan data recovery pada browser.
                    </p>

                    <div class="mt-4">
                        <x-ui.button
                            type="button"
                            variant="primary"
                            id="btnLanjutFinalisasi"
                            onclick="lanjutkanFinalisasiDariRecovery()"
                        >
                            Lanjutkan Finalisasi
                        </x-ui.button>
                    </div>
                </div>

            @elseif($siapFinalisasi)
                <div>
                    <p class="mb-4 text-sm text-on-surface-variant">
                        Seluruh dokumen telah diperiksa dan Rekam Medis siap
                        memperoleh verifikasi akhir Kepala Ruangan.
                    </p>

                    <x-ui.button
                        type="button"
                        variant="primary"
                        id="btnFinalisasi"
                        onclick="openModal('modalFinalisasiRekamMedis')"
                    >
                        Verifikasi Akhir Rekam Medis
                    </x-ui.button>
                </div>

            @else
                <div>
                    <p class="text-sm font-medium text-on-surface">
                        Rekam Medis belum siap difinalisasi
                    </p>
                </div>
            @endif
        </div>
    </x-ui.card>

    {{-- Modal konfirmasi --}}
    <x-ui.modal
        id="modalFinalisasiRekamMedis"
        title="Verifikasi Akhir Rekam Medis"
    >
        <div class="space-y-4">
            <p class="text-sm leading-relaxed text-on-surface-variant">
                Pastikan seluruh CPPT aktif dan Resume Medis aktif telah
                diperiksa sebelum melakukan verifikasi akhir.
            </p>

            <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                    Pasien
                </p>

                <p class="mt-1 text-sm font-semibold text-on-surface">
                    {{ $pendaftaran->pasien->nama_lengkap ?? '-' }}
                </p>

                <p class="mt-1 font-mono text-xs text-on-surface-variant">
                    {{ $pendaftaran->no_registrasi }}
                </p>

                <div class="mt-4 flex flex-wrap gap-2">
                    <x-ui.badge color="gray">
                        {{ $jumlahCpptAktif }} CPPT Aktif
                    </x-ui.badge>

                    @if($resumeAktif)
                        <x-ui.badge color="gray">
                            Resume Versi {{ $resumeAktif->versi }}
                        </x-ui.badge>
                    @endif
                </div>
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                <p class="text-sm font-semibold text-amber-900">
                    Finalisasi Blockchain
                </p>

                <p class="mt-1 text-sm leading-relaxed text-amber-800">
                    Setelah transaksi finalisasi berhasil, Rekam Medis menjadi
                    arsip final dan tidak dapat dikoreksi kembali melalui proses
                    operasional.
                </p>
            </div>

            <p class="text-sm leading-relaxed text-on-surface-variant">
                MetaMask akan meminta persetujuan untuk satu transaksi
                finalisasi Rekam Medis.
            </p>
        </div>

        <x-slot name="footer">
            <x-ui.button
                type="button"
                variant="secondary"
                onclick="closeModal('modalFinalisasiRekamMedis')"
            >
                Batal
            </x-ui.button>

            <x-ui.button
                type="button"
                variant="primary"
                id="btnKonfirmasiFinalisasi"
                onclick="mulaiFinalisasiBaru()"
            >
                Ya, Verifikasi Akhir
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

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
                Memproses Finalisasi
            </h3>

            <p
                id="loadingDesc"
                class="mt-2 text-sm leading-relaxed text-on-surface-variant"
            >
                Sistem sedang memproses data...
            </p>

            <div class="mt-5 w-full rounded-lg bg-surface-container-low px-4 py-3">
                <p class="text-xs leading-relaxed text-on-surface-variant">
                    Jangan menutup halaman atau mengganti akun MetaMask selama
                    proses transaksi berlangsung.
                </p>
            </div>
        </div>
    </div>

    {{-- Modal wallet tidak cocok --}}
    <x-ui.modal
        id="modalWalletMismatch"
        title="Wallet MetaMask Tidak Sesuai"
    >
        <div class="space-y-4">
            <p class="text-sm leading-relaxed text-on-surface-variant">
                Wallet MetaMask yang sedang aktif tidak sesuai dengan wallet
                Kepala Ruangan yang telah diotorisasi.
            </p>

            <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        MetaMask Aktif
                    </p>

                    <p
                        id="mismatchActiveWallet"
                        class="mt-1 break-all font-mono text-xs text-error"
                    ></p>
                </div>

                <div class="mt-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Wallet Terdaftar
                    </p>

                    <p
                        id="mismatchRegisteredWallet"
                        class="mt-1 break-all font-mono text-xs text-primary"
                    ></p>
                </div>
            </div>
        </div>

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

    {{-- Modal error --}}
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
            const NO_REGISTRASI =
                @json($pendaftaran->no_registrasi);

            const STATUS_FINALISASI =
                @json($statusFinalisasi);

            const DATABASE_TX_HASH =
                @json($rmb?->tx_hash);

            const USER_ID =
                @json(Auth::id());

            const CSRF_TOKEN = document
                .querySelector(
                    'meta[name="csrf-token"]'
                )
                .getAttribute(
                    'content'
                );

            const INDEX_URL =
                @json(
                    route(
                        'kepala-ruangan.verifikasi-rekam-medis.index'
                    )
                );

            const PREPARE_URL =
                @json(
                    route(
                        'kepala-ruangan.verifikasi-rekam-medis.prepare',
                        $pendaftaran
                    )
                );

            const SUBMITTED_URL =
                @json(
                    route(
                        'kepala-ruangan.verifikasi-rekam-medis.submitted',
                        $pendaftaran
                    )
                );

            const FINALIZE_URL =
                @json(
                    route(
                        'kepala-ruangan.verifikasi-rekam-medis.finalize',
                        $pendaftaran
                    )
                );

            const CANCEL_URL =
                @json(
                    route(
                        'kepala-ruangan.verifikasi-rekam-medis.cancel',
                        $pendaftaran
                    )
                );

            const RELEASE_FAILED_URL =
                @json(
                    route(
                        'kepala-ruangan.verifikasi-rekam-medis.release-failed',
                        $pendaftaran
                    )
                );

            const RECOVERY_KEY =
                `rm-finalisasi:${USER_ID}:${NO_REGISTRASI}`;

            /*
            |--------------------------------------------------------------------------
            | Modal helpers
            |--------------------------------------------------------------------------
            */

            function openModal(id) {
                const modal =
                    document.getElementById(
                        id
                    );

                if (!modal) {
                    return;
                }

                modal.classList.remove(
                    'hidden'
                );

                modal.classList.add(
                    'flex'
                );

                document.body.style.overflow =
                    'hidden';
            }

            function closeModal(id) {
                const modal =
                    document.getElementById(
                        id
                    );

                if (!modal) {
                    return;
                }

                modal.classList.replace(
                    'flex',
                    'hidden'
                );

                document.body.style.overflow =
                    '';
            }

            function showLoading(
                title,
                description
            ) {
                document
                    .getElementById(
                        'loadingTitle'
                    )
                    .innerText =
                        title;

                document
                    .getElementById(
                        'loadingDesc'
                    )
                    .innerText =
                        description;

                const modal =
                    document.getElementById(
                        'modalLoading'
                    );

                modal.classList.remove(
                    'hidden'
                );

                modal.classList.add(
                    'flex'
                );

                document.body.style.overflow =
                    'hidden';
            }

            function hideLoading() {
                const modal =
                    document.getElementById(
                        'modalLoading'
                    );

                if (!modal) {
                    return;
                }

                modal.classList.replace(
                    'flex',
                    'hidden'
                );

                document.body.style.overflow =
                    '';
            }

            function showErrorModal(message) {
                hideLoading();

                document
                    .getElementById(
                        'generalErrorMessage'
                    )
                    .innerText =
                        message;

                openModal(
                    'modalGeneralError'
                );
            }

            function showWalletMismatch(
                activeWallet,
                registeredWallet
            ) {
                hideLoading();

                document
                    .getElementById(
                        'mismatchActiveWallet'
                    )
                    .innerText =
                        activeWallet;

                document
                    .getElementById(
                        'mismatchRegisteredWallet'
                    )
                    .innerText =
                        registeredWallet;

                openModal(
                    'modalWalletMismatch'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Recovery storage
            |--------------------------------------------------------------------------
            */

            function saveRecovery(data) {
                localStorage.setItem(
                    RECOVERY_KEY,
                    JSON.stringify(
                        data
                    )
                );
            }

            function loadRecovery() {
                const raw =
                    localStorage.getItem(
                        RECOVERY_KEY
                    );

                if (!raw) {
                    return null;
                }

                try {
                    return JSON.parse(
                        raw
                    );
                } catch (error) {
                    console.error(
                        'Recovery parse error:',
                        error
                    );

                    return null;
                }
            }

            function clearRecovery() {
                localStorage.removeItem(
                    RECOVERY_KEY
                );
            }

            /*
            |--------------------------------------------------------------------------
            | HTTP helper
            |--------------------------------------------------------------------------
            */

            async function postJson(
                url,
                body = {}
            ) {
                const response =
                    await fetch(
                        url,
                        {
                            method:
                                'POST',

                            headers: {
                                'X-CSRF-TOKEN':
                                    CSRF_TOKEN,

                                'Content-Type':
                                    'application/json',

                                'Accept':
                                    'application/json',
                            },

                            body:
                                JSON.stringify(
                                    body
                                ),
                        }
                    );

                const data =
                    await response
                        .json()
                        .catch(
                            () => ({})
                        );

                if (
                    !response.ok
                    || !data.success
                ) {
                    throw new Error(
                        data.message
                        || 'Permintaan ke server gagal diproses.'
                    );
                }

                return data;
            }

            /*
            |--------------------------------------------------------------------------
            | ABI
            |--------------------------------------------------------------------------
            */

            async function fetchContractABI() {
                const response =
                    await fetch(
                        '/contracts/RekamMedis.json'
                    );

                if (!response.ok) {
                    throw safePreBroadcastError(
                        'Gagal mengambil ABI Smart Contract.'
                    );
                }

                const data =
                    await response.json();

                if (
                    !data.abi
                    || !Array.isArray(
                        data.abi
                    )
                ) {
                    throw safePreBroadcastError(
                        'ABI Smart Contract tidak valid.'
                    );
                }

                return data.abi;
            }

            /*
            |--------------------------------------------------------------------------
            | Error helpers
            |--------------------------------------------------------------------------
            */

            function safePreBroadcastError(
                message
            ) {
                const error =
                    new Error(
                        message
                    );

                error.safeToCancel =
                    true;

                return error;
            }

            function isUserRejected(
                error
            ) {
                return (
                    error?.code
                        === 'ACTION_REJECTED'
                    ||
                    error?.code
                        === 4001
                    ||
                    error?.info
                        ?.error
                        ?.code
                        === 4001
                );
            }

            function readableError(
                error
            ) {
                if (
                    isUserRejected(
                        error
                    )
                ) {
                    return 'Transaksi dibatalkan melalui MetaMask.';
                }

                return (
                    error?.reason
                    || error?.shortMessage
                    || error?.info
                        ?.error
                        ?.message
                    || error?.message
                    || 'Terjadi kesalahan yang tidak terduga.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Prepare
            |--------------------------------------------------------------------------
            */

            async function prepareFinalization() {
                showLoading(
                    'Menyiapkan Finalisasi',
                    'Sistem sedang memvalidasi dokumen dan membentuk snapshot final...'
                );

                const response =
                    await postJson(
                        PREPARE_URL
                    );

                const prepared =
                    response.data;

                validatePreparedData(
                    prepared
                );

                saveRecovery({
                    ...prepared,
                    tx_hash: null,
                });

                return prepared;
            }

            function validatePreparedData(
                prepared
            ) {
                if (
                    !prepared
                    || !prepared.lock_token
                    || !prepared.wallet_karu
                    || !prepared.contract_address
                    || !prepared.chain_id
                    || !prepared.snapshot
                ) {
                    throw safePreBroadcastError(
                        'Data finalisasi dari backend tidak lengkap.'
                    );
                }

                if (
                    prepared.snapshot
                        .noRegistrasi
                    !== NO_REGISTRASI
                ) {
                    throw safePreBroadcastError(
                        'Nomor registrasi snapshot tidak sesuai.'
                    );
                }

                if (
                    !Array.isArray(
                        prepared.snapshot
                            .cppts
                    )
                    ||
                    prepared.snapshot
                        .cppts
                        .length === 0
                ) {
                    throw safePreBroadcastError(
                        'Snapshot CPPT final tidak tersedia.'
                    );
                }

                if (
                    !prepared.snapshot
                        .resume
                ) {
                    throw safePreBroadcastError(
                        'Snapshot Resume Medis tidak tersedia.'
                    );
                }

                if (
                    !Array.isArray(
                        prepared.snapshot
                            .diagnosis
                    )
                    ||
                    !Array.isArray(
                        prepared.snapshot
                            .tindakan
                    )
                ) {
                    throw safePreBroadcastError(
                        'Snapshot diagnosis atau tindakan tidak valid.'
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Payload kontrak
            |--------------------------------------------------------------------------
            */

            function buildContractPayload(
                snapshot
            ) {
                return {
                    noRegistrasi:
                        String(
                            snapshot
                                .noRegistrasi
                        ),

                    waktuVerifikasiRekamMedisDpjp:
                        BigInt(
                            snapshot
                                .waktuVerifikasiRekamMedisDpjp
                        ),

                    cppts:
                        snapshot.cppts.map(
                            item => ({
                                cpptKe:
                                    BigInt(
                                        item.cpptKe
                                    ),

                                versi:
                                    BigInt(
                                        item.versi
                                    ),

                                waktuCatatan:
                                    BigInt(
                                        item.waktuCatatan
                                    ),

                                subjektif:
                                    String(
                                        item.subjektif
                                        ?? ''
                                    ),

                                objektif:
                                    String(
                                        item.objektif
                                        ?? ''
                                    ),

                                asesmen:
                                    String(
                                        item.asesmen
                                        ?? ''
                                    ),

                                plan:
                                    String(
                                        item.plan
                                        ?? ''
                                    ),

                                instruksi:
                                    String(
                                        item.instruksi
                                        ?? ''
                                    ),

                                waktuVerifikasiDpjp:
                                    BigInt(
                                        item
                                            .waktuVerifikasiDpjp
                                    ),
                            })
                        ),

                    resume: {
                        versi:
                            BigInt(
                                snapshot
                                    .resume
                                    .versi
                            ),

                        indikasiDirawat:
                            String(
                                snapshot
                                    .resume
                                    .indikasiDirawat
                                ?? ''
                            ),

                        diagnosaMasuk:
                            String(
                                snapshot
                                    .resume
                                    .diagnosaMasuk
                                ?? ''
                            ),

                        ringkasanRiwayatPenyakit:
                            String(
                                snapshot
                                    .resume
                                    .ringkasanRiwayatPenyakit
                                ?? ''
                            ),

                        pemeriksaanFisik:
                            String(
                                snapshot
                                    .resume
                                    .pemeriksaanFisik
                                ?? ''
                            ),

                        labUsgEkgCtg:
                            String(
                                snapshot
                                    .resume
                                    .labUsgEkgCtg
                                ?? ''
                            ),

                        alergi:
                            String(
                                snapshot
                                    .resume
                                    .alergi
                                ?? ''
                            ),

                        diet:
                            String(
                                snapshot
                                    .resume
                                    .diet
                                ?? ''
                            ),

                        instruksiEdukasi:
                            String(
                                snapshot
                                    .resume
                                    .instruksiEdukasi
                                ?? ''
                            ),

                        terapiSelamaDirawat:
                            String(
                                snapshot
                                    .resume
                                    .terapiSelamaDirawat
                                ?? ''
                            ),

                        caraPulang:
                            String(
                                snapshot
                                    .resume
                                    .caraPulang
                                ?? ''
                            ),
                    },

                    diagnosis:
                        snapshot.diagnosis.map(
                            item => ({
                                kode:
                                    String(
                                        item.kode
                                        ?? ''
                                    ),

                                nama:
                                    String(
                                        item.nama
                                        ?? ''
                                    ),
                            })
                        ),

                    tindakan:
                        snapshot.tindakan.map(
                            item => ({
                                kode:
                                    String(
                                        item.kode
                                        ?? ''
                                    ),

                                nama:
                                    String(
                                        item.nama
                                        ?? ''
                                    ),
                            })
                        ),
                };
            }

            /*
            |--------------------------------------------------------------------------
            | MetaMask / contract
            |--------------------------------------------------------------------------
            */

            async function getBlockchainContext(
                prepared
            ) {
                if (
                    !window.ethereum
                ) {
                    throw safePreBroadcastError(
                        'MetaMask tidak terdeteksi di browser.'
                    );
                }

                showLoading(
                    'Menghubungkan MetaMask',
                    'Sistem sedang memeriksa jaringan dan identitas wallet...'
                );

                const provider =
                    new ethers.BrowserProvider(
                        window.ethereum
                    );

                await provider.send(
                    'eth_requestAccounts',
                    []
                );

                const network =
                    await provider
                        .getNetwork();

                if (
                    network.chainId
                    !== BigInt(
                        prepared.chain_id
                    )
                ) {
                    throw safePreBroadcastError(
                        `Jaringan MetaMask tidak sesuai. Gunakan jaringan dengan Chain ID ${prepared.chain_id}.`
                    );
                }

                const signer =
                    await provider
                        .getSigner();

                const signerAddress =
                    (
                        await signer
                            .getAddress()
                    )
                        .toLowerCase();

                const expectedWallet =
                    String(
                        prepared
                            .wallet_karu
                    )
                        .toLowerCase();

                if (
                    signerAddress
                    !== expectedWallet
                ) {
                    const error =
                        safePreBroadcastError(
                            'Wallet MetaMask tidak sesuai.'
                        );

                    error.walletMismatch =
                        true;

                    error.activeWallet =
                        signerAddress;

                    error.expectedWallet =
                        expectedWallet;

                    throw error;
                }

                const abi =
                    await fetchContractABI();

                const contract =
                    new ethers.Contract(
                        prepared
                            .contract_address,
                        abi,
                        signer
                    );

                const authorized =
                    await contract
                        .authorizedFinalizers(
                            signerAddress
                        );

                if (!authorized) {
                    throw safePreBroadcastError(
                        'Wallet Kepala Ruangan belum diotorisasi sebagai finalizer pada Smart Contract.'
                    );
                }

                const alreadyFinalized =
                    await contract
                        .isFinalized(
                            NO_REGISTRASI
                        );

                if (
                    alreadyFinalized
                ) {
                    throw safePreBroadcastError(
                        'Rekam Medis sudah tercatat sebagai finalized pada blockchain.'
                    );
                }

                return {
                    provider,
                    signer,
                    contract,
                    signerAddress,
                };
            }

            /*
            |--------------------------------------------------------------------------
            | Lifecycle backend
            |--------------------------------------------------------------------------
            */

            async function registerSubmitted(
                lockToken,
                txHash
            ) {
                await postJson(
                    SUBMITTED_URL,
                    {
                        lock_token:
                            lockToken,

                        tx_hash:
                            txHash,
                    }
                );
            }

            async function finalizeSubmitted(
                lockToken
            ) {
                showLoading(
                    'Memverifikasi Blockchain',
                    'Backend sedang memeriksa receipt, pengirim, kontrak, dan snapshot blockchain...'
                );

                await postJson(
                    FINALIZE_URL,
                    {
                        lock_token:
                            lockToken,
                    }
                );

                clearRecovery();

                window.location.href =
                    INDEX_URL;
            }

            async function releaseFailed(
                lockToken
            ) {
                showLoading(
                    'Memeriksa Transaksi Gagal',
                    'Backend sedang memastikan transaksi benar-benar mengalami revert...'
                );

                await postJson(
                    RELEASE_FAILED_URL,
                    {
                        lock_token:
                            lockToken,
                    }
                );

                clearRecovery();
            }

            async function cancelProcessing(
                lockToken
            ) {
                await postJson(
                    CANCEL_URL,
                    {
                        lock_token:
                            lockToken,
                    }
                );

                clearRecovery();
            }

            /*
            |--------------------------------------------------------------------------
            | Eksekusi transaksi
            |--------------------------------------------------------------------------
            */

            async function executePreparedFinalization(
                prepared
            ) {
                let tx = null;

                try {
                    validatePreparedData(
                        prepared
                    );

                    const blockchain =
                        await getBlockchainContext(
                            prepared
                        );

                    const payload =
                        buildContractPayload(
                            prepared.snapshot
                        );

                    showLoading(
                        'Verifikasi Akhir Rekam Medis',
                        'Mohon periksa dan setujui transaksi finalisasi melalui MetaMask...'
                    );

                    tx =
                        await blockchain
                            .contract
                            .finalisasiRekamMedis(
                                payload
                                    .noRegistrasi,

                                payload
                                    .waktuVerifikasiRekamMedisDpjp,

                                payload
                                    .cppts,

                                payload
                                    .resume,

                                payload
                                    .diagnosis,

                                payload
                                    .tindakan
                            );

                    /*
                     * Tx hash disimpan di browser seketika
                     * setelah transaksi berhasil dibroadcast.
                     */
                    saveRecovery({
                        ...prepared,
                        tx_hash:
                            tx.hash,
                    });

                    showLoading(
                        'Mencatat Transaction Hash',
                        'Transaksi telah dibroadcast. Sistem sedang menyimpan transaction hash...'
                    );

                    await registerSubmitted(
                        prepared
                            .lock_token,

                        tx.hash
                    );

                    showLoading(
                        'Menunggu Konfirmasi Blockchain',
                        'Transaksi finalisasi sedang menunggu konfirmasi jaringan...'
                    );

                    let receipt;

                    try {
                        receipt =
                            await tx.wait(
                                1
                            );
                    } catch (
                        waitError
                    ) {
                        const failedReceipt =
                            waitError?.receipt;

                        if (
                            failedReceipt
                            &&
                            Number(
                                failedReceipt
                                    .status
                            ) === 0
                        ) {
                            await releaseFailed(
                                prepared
                                    .lock_token
                            );

                            throw new Error(
                                'Transaksi finalisasi mengalami revert. Status finalisasi telah dikembalikan agar dapat dicoba kembali.'
                            );
                        }

                        throw waitError;
                    }

                    if (!receipt) {
                        throw new Error(
                            'Receipt transaksi belum tersedia. Transaction hash tetap disimpan dan dapat diperiksa kembali.'
                        );
                    }

                    if (
                        Number(
                            receipt.status
                        ) !== 1
                    ) {
                        await releaseFailed(
                            prepared
                                .lock_token
                        );

                        throw new Error(
                            'Transaksi finalisasi gagal pada blockchain.'
                        );
                    }

                    await finalizeSubmitted(
                        prepared
                            .lock_token
                    );

                } catch (error) {
                    console.error(
                        'Finalisasi error:',
                        error
                    );

                    /*
                     * Hanya batalkan processing bila benar-benar
                     * belum ada transaction hash.
                     */
                    if (!tx) {
                        if (
                            isUserRejected(
                                error
                            )
                            ||
                            error
                                ?.safeToCancel
                        ) {
                            try {
                                await cancelProcessing(
                                    prepared
                                        .lock_token
                                );
                            } catch (
                                cancelError
                            ) {
                                console.error(
                                    'Cancel processing error:',
                                    cancelError
                                );
                            }
                        }
                    }

                    if (
                        error
                            ?.walletMismatch
                    ) {
                        showWalletMismatch(
                            error
                                .activeWallet,

                            error
                                .expectedWallet
                        );

                        return;
                    }

                    showErrorModal(
                        readableError(
                            error
                        )
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Mulai transaksi baru
            |--------------------------------------------------------------------------
            */

            async function mulaiFinalisasiBaru() {
                const button =
                    document.getElementById(
                        'btnKonfirmasiFinalisasi'
                    );

                if (button) {
                    button.disabled =
                        true;
                }

                closeModal(
                    'modalFinalisasiRekamMedis'
                );

                try {
                    const prepared =
                        await prepareFinalization();

                    await executePreparedFinalization(
                        prepared
                    );

                } catch (error) {
                    console.error(
                        'Prepare finalisasi error:',
                        error
                    );

                    showErrorModal(
                        readableError(
                            error
                        )
                    );

                } finally {
                    if (button) {
                        button.disabled =
                            false;
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Recovery processing
            |--------------------------------------------------------------------------
            */

            async function lanjutkanFinalisasiDariRecovery() {
                const recovery =
                    loadRecovery();

                if (
                    !recovery
                    ||
                    !recovery
                        .lock_token
                    ||
                    !recovery
                        .snapshot
                ) {
                    showErrorModal(
                        'Data recovery finalisasi tidak ditemukan pada browser ini. Jangan memulai transaksi baru untuk Rekam Medis yang masih berstatus processing.'
                    );

                    return;
                }

                if (
                    recovery
                        .tx_hash
                ) {
                    await periksaTransaksiBerjalan();

                    return;
                }

                await executePreparedFinalization(
                    recovery
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Recovery submitted
            |--------------------------------------------------------------------------
            */

            async function periksaTransaksiBerjalan() {
                const recovery =
                    loadRecovery();

                if (
                    !recovery
                    ||
                    !recovery
                        .lock_token
                ) {
                    showErrorModal(
                        'Lock token recovery tidak ditemukan pada browser ini.'
                    );

                    return;
                }

                const txHash =
                    recovery
                        .tx_hash
                    || DATABASE_TX_HASH;

                if (
                    !txHash
                    ||
                    !ethers
                        .isHexString(
                            txHash,
                            32
                        )
                ) {
                    showErrorModal(
                        'Transaction hash finalisasi tidak tersedia atau tidak valid.'
                    );

                    return;
                }

                try {
                    if (
                        !window.ethereum
                    ) {
                        throw new Error(
                            'MetaMask tidak terdeteksi sehingga status blockchain belum dapat diperiksa dari browser.'
                        );
                    }

                    showLoading(
                        'Memeriksa Transaksi',
                        'Sistem sedang membaca status transaction hash dari blockchain...'
                    );

                    /*
                     * Pastikan backend sudah mengenali tx hash.
                     * Endpoint bersifat idempotent.
                     */
                    await registerSubmitted(
                        recovery
                            .lock_token,
                        txHash
                    );

                    const provider =
                        new ethers.BrowserProvider(
                            window.ethereum
                        );

                    const receipt =
                        await provider
                            .getTransactionReceipt(
                                txHash
                            );

                    if (!receipt) {
                        showErrorModal(
                            'Transaksi masih menunggu konfirmasi blockchain. Silakan periksa kembali beberapa saat lagi.'
                        );

                        return;
                    }

                    if (
                        Number(
                            receipt.status
                        ) === 1
                    ) {
                        await finalizeSubmitted(
                            recovery
                                .lock_token
                        );

                        return;
                    }

                    if (
                        Number(
                            receipt.status
                        ) === 0
                    ) {
                        await releaseFailed(
                            recovery
                                .lock_token
                        );

                        showErrorModal(
                            'Transaksi finalisasi mengalami revert. Status Rekam Medis telah dikembalikan dan finalisasi dapat dicoba kembali.'
                        );

                        return;
                    }

                    throw new Error(
                        'Status receipt blockchain tidak dikenali.'
                    );

                } catch (error) {
                    console.error(
                        'Recovery submitted error:',
                        error
                    );

                    showErrorModal(
                        readableError(
                            error
                        )
                    );
                }
            }
        </script>
    @endpush

</x-layouts.app>