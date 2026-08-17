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
        | Status verifikasi Rekam Medis
        |--------------------------------------------------------------------------
        */
        $statusFinalisasi =
            $rmb?->status_finalisasi
            ?? 'idle';

        $sudahDiverifikasi =
            $rmb?->verified_by_dpjp !== null
            && $rmb?->verified_at_dpjp !== null;

        $sedangFinalisasi =
            $rmb?->locked_at !== null
            || in_array(
                $statusFinalisasi,
                [
                    'processing',
                    'submitted',
                ],
                true
            );

        $sudahFinalized =
            $statusFinalisasi === 'finalized';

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
        | Kesiapan verifikasi keseluruhan
        |--------------------------------------------------------------------------
        */
        $siapDiverifikasi =
            !$sudahDiverifikasi
            && !$sedangFinalisasi
            && !$sudahFinalized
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
        | Field Resume Medis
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
                Periksa CPPT, Resume Medis, dan riwayat koreksi sebelum
                melakukan verifikasi Rekam Medis keseluruhan.
            </p>
        </div>

        <x-ui.button
            variant="secondary"
            as="a"
            href="{{ route('dokter.verifikasi-rekam-medis.index') }}"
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

            {{-- Identitas pasien dan status dokumen --}}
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

                    @elseif($sedangFinalisasi)
                        <x-ui.badge color="yellow">
                            Proses Finalisasi
                        </x-ui.badge>

                    @elseif($sudahDiverifikasi)
                        <x-ui.badge color="green">
                            Terverifikasi DPJP
                        </x-ui.badge>

                    @elseif($siapDiverifikasi)
                        <x-ui.badge color="blue">
                            Siap Diverifikasi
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

                {{-- Nomor registrasi --}}
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Nomor Registrasi
                    </p>

                    <p class="mt-1 font-mono text-sm font-semibold text-on-surface">
                        {{ $pendaftaran->no_registrasi }}
                    </p>
                </div>

                {{-- DPJP --}}
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Dokter Penanggung Jawab
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->dpjp->nama_lengkap ?? '-' }}
                    </p>
                </div>

                {{-- Tanggal masuk --}}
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

                {{-- Tanggal keluar --}}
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

                {{-- Tahap 1 - DPJP --}}
                <div
                    class="rounded-xl border p-5 {{ $sudahDiverifikasi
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

                        @if($sudahDiverifikasi)
                            <x-ui.badge color="green">
                                Terverifikasi
                            </x-ui.badge>
                        @elseif($siapDiverifikasi)
                            <x-ui.badge color="blue">
                                Siap
                            </x-ui.badge>
                        @else
                            <x-ui.badge color="gray">
                                Menunggu
                            </x-ui.badge>
                        @endif
                    </div>

                    <p class="mt-4 text-sm text-on-surface-variant">
                        @if($sudahDiverifikasi)
                            Rekam Medis telah diverifikasi secara keseluruhan oleh DPJP.
                        @elseif($siapDiverifikasi)
                            Rekam Medis telah memenuhi syarat dan siap diverifikasi oleh DPJP.
                        @else
                            Verifikasi DPJP menunggu kelengkapan seluruh dokumen aktif.
                        @endif
                    </p>

                    <div class="mt-4 space-y-3 border-t border-outline-variant/20 pt-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Verifikator
                            </p>

                            <p class="mt-1 text-sm font-medium text-on-surface">
                                {{ $sudahDiverifikasi
                                    ? ($rmb?->verifikatorDpjp?->nama_lengkap ?? '-')
                                    : '-' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Waktu Verifikasi
                            </p>

                            <p class="mt-1 text-sm font-medium text-on-surface">
                                @if($sudahDiverifikasi && $rmb?->verified_at_dpjp)
                                    {{ $rmb->verified_at_dpjp->format('d M Y, H:i:s') }}
                                    WIB
                                @else
                                    -
                                @endif
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Tahap 2 - Kepala Ruangan --}}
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
                        @elseif($sedangFinalisasi)
                            <x-ui.badge color="yellow">
                                Proses Finalisasi
                            </x-ui.badge>
                        @elseif($sudahDiverifikasi)
                            <x-ui.badge color="gray">
                                Menunggu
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
                            finalisasi oleh Kepala Ruangan.
                        @elseif($sedangFinalisasi)
                            Rekam Medis sedang diproses untuk finalisasi oleh
                            Kepala Ruangan.
                        @elseif($sudahDiverifikasi)
                            Verifikasi DPJP telah selesai. Rekam Medis menunggu
                            verifikasi akhir oleh Kepala Ruangan.
                        @else
                            Verifikasi akhir Kepala Ruangan menunggu verifikasi
                            Rekam Medis oleh DPJP.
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
                        {{-- Waktu dan petugas --}}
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

                        {{-- SOAP --}}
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
                    Verifikasi Rekam Medis belum dapat dilakukan.
                </p>
            </div>
        @endif
    </x-ui.card>

    {{-- Riwayat Resume lengkap --}}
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

    {{-- Riwayat verifikasi Rekam Medis --}}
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

    {{-- Tindakan verifikasi --}}
    <x-ui.card
        title="Tindakan Verifikasi"
        description="Tindakan tersedia apabila Rekam Medis telah memenuhi seluruh persyaratan."
    >
        <div
            id="actionContainer"
            class="flex min-h-24 items-center justify-center rounded-xl border border-outline-variant/20 bg-surface-container-low p-5 text-center"
        >
            @if(!$resumeAktif)
                <div>
                    <p class="text-sm font-medium text-on-surface">
                        Verifikasi belum tersedia
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        Resume Medis aktif belum tersedia.
                    </p>
                </div>

            @elseif($cpptsAktif->isEmpty())
                <div>
                    <p class="text-sm font-medium text-on-surface">
                        Verifikasi belum tersedia
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        CPPT aktif belum tersedia.
                    </p>
                </div>

            @elseif($cpptBelumDiverifikasi)
                <div>
                    <p class="text-sm font-medium text-on-surface">
                        Verifikasi belum tersedia
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        Masih terdapat CPPT aktif yang belum diverifikasi
                        secara individual.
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
                        Verifikasi tidak dapat dilakukan kembali.
                    </p>
                </div>

            @elseif($sedangFinalisasi)
                <div>
                    <p class="text-sm font-medium text-on-surface">
                        Rekam Medis sedang dalam proses finalisasi
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        Tidak dapat melakukan verifikasi ulang selama proses berlangsung.
                    </p>
                </div>

            @elseif($sudahDiverifikasi)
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
                        Verifikasi Rekam Medis telah selesai
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        Rekam Medis telah diverifikasi secara keseluruhan oleh DPJP.
                    </p>
                </div>

            @elseif($siapDiverifikasi)
                <div>
                    <p class="mb-4 text-sm text-on-surface-variant">
                        Seluruh dokumen telah diperiksa dan Rekam Medis siap
                        diverifikasi secara keseluruhan.
                    </p>

                    <x-ui.button
                        type="button"
                        variant="primary"
                        id="btnVerifikasiRekamMedis"
                        onclick="openModal('modalVerifikasiRekamMedis')"
                    >
                        Verifikasi Rekam Medis
                    </x-ui.button>
                </div>

            @else
                <div>
                    <p class="text-sm font-medium text-on-surface">
                        Rekam Medis belum siap diverifikasi
                    </p>
                </div>
            @endif
        </div>
    </x-ui.card>

    {{-- Modal konfirmasi verifikasi --}}
    <x-ui.modal
        id="modalVerifikasiRekamMedis"
        title="Verifikasi Rekam Medis"
    >
        <div class="space-y-4">
            <p class="text-sm leading-relaxed text-on-surface-variant">
                Pastikan seluruh CPPT aktif dan Resume Medis aktif telah
                diperiksa sebelum melanjutkan verifikasi Rekam Medis.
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

            <p class="text-sm leading-relaxed text-on-surface-variant">
                Verifikasi ini disimpan pada sistem dan tidak memerlukan
                wallet atau transaksi eksternal.
            </p>
        </div>

        <x-slot name="footer">
            <x-ui.button
                type="button"
                variant="secondary"
                onclick="closeModal('modalVerifikasiRekamMedis')"
            >
                Batal
            </x-ui.button>

            <form
                id="formVerifikasiRekamMedis"
                method="POST"
                action="{{ route(
                    'dokter.verifikasi-rekam-medis.verify',
                    $pendaftaran
                ) }}"
            >
                @csrf

                <x-ui.button
                    type="submit"
                    variant="primary"
                    id="btnSubmitVerifikasiRekamMedis"
                >
                    Ya, Verifikasi
                </x-ui.button>
            </form>
        </x-slot>
    </x-ui.modal>

    @push('scripts')
        <script>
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

                document.body.style.overflow =
                    '';
            }

            const formVerifikasi =
                document.getElementById(
                    'formVerifikasiRekamMedis'
                );

            if (formVerifikasi) {
                formVerifikasi.addEventListener(
                    'submit',
                    function () {
                        const button =
                            document.getElementById(
                                'btnSubmitVerifikasiRekamMedis'
                            );

                        if (button) {
                            button.disabled = true;
                        }
                    }
                );
            }
        </script>
    @endpush

</x-layouts.app>