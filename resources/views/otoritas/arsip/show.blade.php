<x-layouts.app title="Audit Arsip Rekam Medis">

    @php
        $rmb = $pendaftaran->rekamMedisBlockchain;
        $resumeAktif = $pendaftaran->resumeMedis;
        $resumeRiwayat = $pendaftaran->resumeMedisRiwayat ?? collect();

        $statusDatabase = $rmb?->status_blockchain;
        $isFinalizedDatabase = $statusDatabase === 'finalized';

        $ringkasanResumeFields = [
            'indikasi_dirawat' => 'Indikasi Dirawat',
            'diagnosa_masuk' => 'Diagnosa Masuk',
            'ringkasan_riwayat_penyakit' => 'Ringkasan Riwayat Penyakit',
            'pemeriksaan_fisik' => 'Pemeriksaan Fisik',
        ];

        $hasilPerawatanFields = [
            'lab_usg_ekg_ctg' => 'Hasil Lab / USG / EKG / CTG',
            'alergi' => 'Riwayat Alergi',
            'diet' => 'Diet / Nutrisi',
            'terapi_selama_dirawat' => 'Terapi Selama Dirawat',
        ];

        $kepulanganFields = [
            'instruksi_edukasi' => 'Instruksi / Edukasi Saat Pulang',
            'cara_pulang' => 'Cara Pulang',
        ];

        $resumeRiwayatLama = $resumeRiwayat
            ->reject(function ($resumeItem) use ($resumeAktif) {
                return $resumeAktif
                    && (int) $resumeItem->id_resume === (int) $resumeAktif->id_resume;
            })
            ->sortBy('versi')
            ->values();

        $allResumeItems = $resumeRiwayat;

        if (
            $resumeAktif
            && !$allResumeItems->contains(
                fn ($item) => (int) $item->id_resume === (int) $resumeAktif->id_resume
            )
        ) {
            $allResumeItems = $allResumeItems->push($resumeAktif);
        }

        $resumeItems = $allResumeItems
            ->sortBy('versi')
            ->map(function ($resumeItem) {
                return [
                    'id_resume' => (int) $resumeItem->id_resume,
                    'versi' => (int) $resumeItem->versi,
                    'indikasi_dirawat' => (string) ($resumeItem->indikasi_dirawat ?? ''),
                    'diagnosa_masuk' => (string) ($resumeItem->diagnosa_masuk ?? ''),
                    'ringkasan_riwayat_penyakit' => (string) ($resumeItem->ringkasan_riwayat_penyakit ?? ''),
                    'pemeriksaan_fisik' => (string) ($resumeItem->pemeriksaan_fisik ?? ''),
                    'lab_usg_ekg_ctg' => (string) ($resumeItem->lab_usg_ekg_ctg ?? ''),
                    'alergi' => (string) ($resumeItem->alergi ?? ''),
                    'diet' => (string) ($resumeItem->diet ?? ''),
                    'instruksi_edukasi' => (string) ($resumeItem->instruksi_edukasi ?? ''),
                    'terapi_selama_dirawat' => (string) ($resumeItem->terapi_selama_dirawat ?? ''),
                    'cara_pulang' => (string) ($resumeItem->cara_pulang ?? ''),
                    'diagnosis' => $resumeItem->diagnosis
                        ->map(fn ($diag) => trim(($diag->kode ?? '') . ' - ' . ($diag->nama_diagnosis ?? '')))
                        ->values()
                        ->toArray(),
                    'tindakan' => $resumeItem->tindakan
                        ->map(fn ($tindak) => trim(($tindak->kode ?? '') . ' - ' . ($tindak->nama_tindakan ?? '')))
                        ->values()
                        ->toArray(),
                    'wallet_address_dpjp' => (string) ($resumeItem->wallet_address_dpjp ?? ''),
                    'tx_hash' => (string) ($resumeItem->tx_hash ?? ''),
                    'is_koreksi' => (bool) $resumeItem->is_koreksi,
                    'is_active' => (bool) $resumeItem->is_active,
                    'resume_id_asal' => $resumeItem->resume_id_asal,
                ];
            })
            ->values();

        $cpptItems = $pendaftaran->cppts
            ->sort(function ($a, $b) {
                $cmp = ((int) $a->cppt_ke) <=> ((int) $b->cppt_ke);

                return $cmp !== 0
                    ? $cmp
                    : ((int) $a->versi) <=> ((int) $b->versi);
            })
            ->map(function ($cppt) {
                return [
                    'id_cppt' => (int) $cppt->id_cppt,
                    'cppt_ke' => (int) $cppt->cppt_ke,
                    'versi' => (int) $cppt->versi,
                    'waktu_catatan' => optional($cppt->waktu_catatan)->format('Y-m-d H:i:s'),
                    'subjektif' => (string) ($cppt->subjektif ?? ''),
                    'objektif' => (string) ($cppt->objektif ?? ''),
                    'asesmen' => (string) ($cppt->asesmen ?? ''),
                    'plan' => (string) ($cppt->plan ?? ''),
                    'instruksi' => (string) ($cppt->instruksi ?? ''),
                    'wallet_address_perawat' => (string) ($cppt->wallet_address_perawat ?? ''),
                    'tx_hash' => (string) ($cppt->tx_hash ?? ''),
                    'wallet_address_dpjp' => (string) ($cppt->wallet_address_dpjp ?? ''),
                    'tx_hash_verif_dpjp' => (string) ($cppt->tx_hash_verif_dpjp ?? ''),
                    'is_verified_dpjp' => (bool) $cppt->is_verified_dpjp,
                    'is_koreksi' => (bool) $cppt->is_koreksi,
                    'is_active' => (bool) $cppt->is_active,
                    'cppt_id_asal' => $cppt->cppt_id_asal,
                    'cppt_asal_ke' => $cppt->cpptAsal?->cppt_ke,
                    'cppt_asal_versi' => $cppt->cpptAsal?->versi,
                ];
            })
            ->values();

        $cpptAktifDb = $cpptItems
            ->filter(fn ($item) => (bool) $item['is_active'])
            ->sortBy('cppt_ke')
            ->map(fn ($item) => [
                'cppt_ke' => (int) $item['cppt_ke'],
                'versi' => (int) $item['versi'],
            ])
            ->values();

        $explorerBase = rtrim((string) config('services.blockchain.explorer_url'), '/');
    @endphp

    {{-- Notifikasi --}}
    @if(session('success'))
        <div
            class="mb-6 flex items-start gap-3 rounded-lg border border-primary/20 bg-primary/10 px-4 py-3 text-sm font-medium text-primary"
            role="alert"
        >
            <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>

            <p>{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div
            class="mb-6 flex items-start gap-3 rounded-lg border border-error/20 bg-error-container/30 px-4 py-3 text-sm font-medium text-error"
            role="alert"
        >
            <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>

            <p>{{ session('error') }}</p>
        </div>
    @endif

    @if($errors->any())
        <div
            class="mb-6 flex items-start gap-3 rounded-lg border border-error/20 bg-error-container/30 px-4 py-3 text-sm font-medium text-error"
            role="alert"
        >
            <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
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
                Menampilkan rekam medis final dari database dan memeriksa kesesuaiannya
                dengan data serta jejak otorisasi yang tercatat pada blockchain.
            </p>
        </div>

        <x-ui.button
            variant="secondary"
            as="a"
            href="{{ route('otoritas.arsip.riwayat', $pendaftaran->id_pasien) }}"
            class="w-full sm:w-auto"
        >
            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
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
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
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
                        {{ strtoupper($statusDatabase ?? '-') }}
                    </x-ui.badge>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 border-t border-outline-variant/20 pt-5 sm:grid-cols-2 xl:grid-cols-3">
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

    {{-- Status audit global. Dokumen MySQL tetap dapat dibaca selama audit berjalan/gagal. --}}
    <div
        id="statusForensik"
        class="mb-6 flex items-start gap-4 rounded-xl border border-outline-variant/30 bg-surface-container-lowest p-5 shadow-sm"
    >
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-surface-container-high text-on-surface-variant">
            <svg class="h-5 w-5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </div>

        <div class="min-w-0 text-left">
            <h3 class="text-sm font-bold text-on-surface">
                Memverifikasi Integritas Arsip
            </h3>
            <p class="mt-1 text-sm leading-relaxed text-on-surface-variant">
                Sistem sedang membandingkan data MySQL dengan catatan pada smart contract.
            </p>
        </div>
    </div>

    {{-- Data utama selalu berasal dari MySQL dan tetap ditampilkan. --}}
    <div id="dokumenContainer" class="space-y-6">

        {{-- Resume Medis aktif --}}
        <x-ui.card
            title="Resume Medis Aktif"
            description="Versi Resume Medis yang berlaku pada arsip final. Isi utama ditampilkan dari database dan diperiksa terhadap blockchain."
        >
            @if($resumeAktif)
                <div
                    id="resume-card-{{ $resumeAktif->versi }}"
                    data-resume-versi="{{ $resumeAktif->versi }}"
                >
                    <div class="mb-6 flex flex-col gap-3 border-b border-outline-variant/20 pb-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-wrap gap-2">
                            <span class="inline-flex rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">
                                {{ $resumeAktif->is_koreksi ? 'Resume Koreksi' : 'Resume Awal' }}
                            </span>

                            <span class="inline-flex rounded-full bg-surface-container-high px-3 py-1 text-xs font-semibold text-on-surface-variant">
                                Versi {{ $resumeAktif->versi }}
                            </span>

                            <span class="inline-flex rounded-full bg-surface-container-high px-3 py-1 text-xs font-semibold text-on-surface-variant">
                                Aktif
                            </span>

                            <span
                                id="resume-card-warning-badge-{{ $resumeAktif->versi }}"
                                class="hidden rounded-full bg-error-container/40 px-3 py-1 text-xs font-semibold text-error"
                            >
                                Integritas Tidak Sesuai
                            </span>
                        </div>

                        <p class="text-xs text-on-surface-variant">
                            DPJP:
                            <span class="font-medium text-on-surface">
                                {{ $pendaftaran->dpjp?->nama_lengkap ?? '-' }}
                            </span>
                        </p>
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
                                <div
                                    id="resume-{{ $resumeAktif->versi }}-field-{{ $field }}"
                                    class="audit-field rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                                >
                                    <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                        {{ $label }}
                                    </p>
                                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeAktif->{$field} ?: '-') }}</p>
                                    <p class="audit-field-error mt-2 hidden text-xs font-semibold text-error">
                                        Tidak sesuai dengan blockchain.
                                    </p>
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
                                <div
                                    id="resume-{{ $resumeAktif->versi }}-field-{{ $field }}"
                                    class="audit-field rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                                >
                                    <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                        {{ $label }}
                                    </p>
                                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeAktif->{$field} ?: '-') }}</p>
                                    <p class="audit-field-error mt-2 hidden text-xs font-semibold text-error">
                                        Tidak sesuai dengan blockchain.
                                    </p>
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
                                <div
                                    id="resume-{{ $resumeAktif->versi }}-field-{{ $field }}"
                                    class="audit-field rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                                >
                                    <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                        {{ $label }}
                                    </p>
                                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeAktif->{$field} ?: '-') }}</p>
                                    <p class="audit-field-error mt-2 hidden text-xs font-semibold text-error">
                                        Tidak sesuai dengan blockchain.
                                    </p>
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
                            <div
                                id="resume-{{ $resumeAktif->versi }}-field-diagnosis"
                                class="audit-field rounded-xl border border-outline-variant/20 bg-surface-container-low p-5"
                            >
                                <p class="text-sm font-semibold text-on-surface">
                                    Diagnosis Akhir (ICD-10)
                                </p>

                                <div class="mt-4 space-y-2">
                                    @forelse($resumeAktif->diagnosis as $diag)
                                        <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3">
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

                                <p class="audit-field-error mt-3 hidden text-xs font-semibold text-error">
                                    Tidak sesuai dengan blockchain.
                                </p>
                            </div>

                            <div
                                id="resume-{{ $resumeAktif->versi }}-field-tindakan"
                                class="audit-field rounded-xl border border-outline-variant/20 bg-surface-container-low p-5"
                            >
                                <p class="text-sm font-semibold text-on-surface">
                                    Tindakan Medis (ICD-9-CM)
                                </p>

                                <div class="mt-4 space-y-2">
                                    @forelse($resumeAktif->tindakan as $tindak)
                                        <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3">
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

                                <p class="audit-field-error mt-3 hidden text-xs font-semibold text-error">
                                    Tidak sesuai dengan blockchain.
                                </p>
                            </div>
                        </div>
                    </section>

                    {{-- Bukti integritas Resume menyatu dengan card Resume --}}
                    <details class="group mt-8 overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-lowest">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 bg-surface-container-low px-5 py-4 transition-colors hover:bg-primary/5">
                            <div>
                                <p class="font-semibold text-on-surface">
                                    Bukti Integritas Resume Aktif
                                </p>
                                <p class="mt-1 text-sm text-on-surface-variant">
                                    Bukti pencatatan DPJP dan hasil pemeriksaan terhadap smart contract.
                                </p>
                            </div>

                            <svg class="h-5 w-5 shrink-0 text-on-surface-variant transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </summary>

                        <div class="border-t border-outline-variant/20 p-5">
                            <div
                                id="resume-{{ $resumeAktif->versi }}-audit-warning"
                                class="mb-4 hidden rounded-lg border border-error/30 bg-error-container/30 p-4"
                            >
                                <p class="text-sm font-semibold text-error">
                                    Integritas Resume tidak sesuai dengan blockchain.
                                </p>
                                <ul class="audit-warning-list mt-2 list-disc space-y-1 pl-5 text-xs text-error"></ul>
                            </div>

                            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                                <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                        Versi Resume
                                    </p>
                                    <p class="mt-2 text-sm font-semibold text-on-surface">
                                        {{ $resumeAktif->versi }}
                                    </p>
                                </div>

                                <div class="min-w-0 rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                        Wallet DPJP
                                    </p>
                                    <p class="mt-2 break-all font-mono text-xs text-on-surface">
                                        {{ $resumeAktif->wallet_address_dpjp ?? '-' }}
                                    </p>
                                </div>

                                <div class="min-w-0 rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                        Transaction Hash
                                    </p>
                                    <p class="mt-2 break-all font-mono text-xs text-on-surface">
                                        {{ $resumeAktif->tx_hash ?? '-' }}
                                    </p>
                                </div>
                            </div>

                            @if($resumeAktif->tx_hash && $explorerBase)
                                <div class="mt-5 flex justify-end border-t border-outline-variant/20 pt-5">
                                    <a
                                        href="{{ $explorerBase }}/{{ $resumeAktif->tx_hash }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary transition hover:opacity-90 sm:w-auto"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 3h7m0 0v7m0-7L10 14M5 5h5M5 5a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2v-5" />
                                        </svg>
                                        Lihat Bukti Blockchain
                                    </a>
                                </div>
                            @endif
                        </div>
                    </details>
                </div>
            @else
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <p class="text-sm font-medium text-amber-900">
                        Resume Medis aktif tidak tersedia.
                    </p>
                </div>
            @endif
        </x-ui.card>

        {{-- Riwayat Resume terdahulu --}}
        @if($resumeRiwayatLama->isNotEmpty())
            <x-ui.card
                title="Riwayat Perubahan Resume Medis"
                description="Versi Resume terdahulu tetap ditampilkan sebagai audit trail dan masing-masing diperiksa terhadap blockchain."
            >
                <div class="space-y-4">
                    @foreach($resumeRiwayatLama as $resumeItem)
                        <details
                            id="resume-card-{{ $resumeItem->versi }}"
                            data-resume-versi="{{ $resumeItem->versi }}"
                            class="group overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-lowest"
                        >
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 bg-surface-container-low px-5 py-4 transition-colors hover:bg-primary/5">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex rounded-full bg-surface-container-high px-3 py-1 text-xs font-semibold text-on-surface-variant">
                                            Resume Versi {{ $resumeItem->versi }}
                                        </span>

                                        <span class="inline-flex rounded-full bg-surface-container-high px-3 py-1 text-xs font-semibold text-on-surface-variant">
                                            Riwayat
                                        </span>

                                        @if($resumeItem->is_koreksi)
                                            <span class="inline-flex rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">
                                                Koreksi
                                            </span>
                                        @endif

                                        <span
                                            id="resume-card-warning-badge-{{ $resumeItem->versi }}"
                                            class="hidden rounded-full bg-error-container/40 px-3 py-1 text-xs font-semibold text-error"
                                        >
                                            Integritas Tidak Sesuai
                                        </span>
                                    </div>

                                    <p class="mt-2 text-xs text-on-surface-variant">
                                        Dibuat {{ $resumeItem->created_at?->format('d M Y, H:i') ?? '-' }} WIB
                                    </p>
                                </div>

                                <svg class="h-5 w-5 shrink-0 text-on-surface-variant transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </summary>

                            <div class="border-t border-outline-variant/20 p-5">
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                    @foreach($ringkasanResumeFields + $hasilPerawatanFields + $kepulanganFields as $field => $label)
                                        <div
                                            id="resume-{{ $resumeItem->versi }}-field-{{ $field }}"
                                            class="audit-field rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                                        >
                                            <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                                {{ $label }}
                                            </p>
                                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeItem->{$field} ?: '-') }}</p>
                                            <p class="audit-field-error mt-2 hidden text-xs font-semibold text-error">
                                                Tidak sesuai dengan blockchain.
                                            </p>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-2">
                                    <div
                                        id="resume-{{ $resumeItem->versi }}-field-diagnosis"
                                        class="audit-field rounded-xl border border-outline-variant/20 bg-surface-container-low p-4"
                                    >
                                        <p class="text-sm font-semibold text-on-surface">
                                            Diagnosis Akhir (ICD-10)
                                        </p>
                                        <div class="mt-3 space-y-2">
                                            @forelse($resumeItem->diagnosis as $diag)
                                                <div class="rounded-lg bg-surface-container-lowest p-3">
                                                    <p class="text-xs font-bold text-primary">{{ $diag->kode }}</p>
                                                    <p class="mt-1 text-sm text-on-surface">{{ $diag->nama_diagnosis }}</p>
                                                </div>
                                            @empty
                                                <p class="text-sm italic text-on-surface-variant">Tidak ada diagnosis.</p>
                                            @endforelse
                                        </div>
                                        <p class="audit-field-error mt-3 hidden text-xs font-semibold text-error">
                                            Tidak sesuai dengan blockchain.
                                        </p>
                                    </div>

                                    <div
                                        id="resume-{{ $resumeItem->versi }}-field-tindakan"
                                        class="audit-field rounded-xl border border-outline-variant/20 bg-surface-container-low p-4"
                                    >
                                        <p class="text-sm font-semibold text-on-surface">
                                            Tindakan Medis (ICD-9-CM)
                                        </p>
                                        <div class="mt-3 space-y-2">
                                            @forelse($resumeItem->tindakan as $tindak)
                                                <div class="rounded-lg bg-surface-container-lowest p-3">
                                                    <p class="text-xs font-bold text-primary">{{ $tindak->kode }}</p>
                                                    <p class="mt-1 text-sm text-on-surface">{{ $tindak->nama_tindakan }}</p>
                                                </div>
                                            @empty
                                                <p class="text-sm italic text-on-surface-variant">Tidak ada tindakan.</p>
                                            @endforelse
                                        </div>
                                        <p class="audit-field-error mt-3 hidden text-xs font-semibold text-error">
                                            Tidak sesuai dengan blockchain.
                                        </p>
                                    </div>
                                </div>

                                <details class="group/proof mt-6 overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-low">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-4 py-3 transition-colors hover:bg-primary/5">
                                        <div>
                                            <p class="text-sm font-semibold text-on-surface">
                                                Bukti Integritas Resume
                                            </p>
                                            <p class="mt-1 text-xs text-on-surface-variant">
                                                Bukti pencatatan DPJP untuk versi ini.
                                            </p>
                                        </div>

                                        <svg class="h-5 w-5 shrink-0 text-on-surface-variant transition-transform group-open/proof:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </summary>

                                    <div class="border-t border-outline-variant/20 p-4">
                                        <div
                                            id="resume-{{ $resumeItem->versi }}-audit-warning"
                                            class="mb-4 hidden rounded-lg border border-error/30 bg-error-container/30 p-4"
                                        >
                                            <p class="text-sm font-semibold text-error">
                                                Integritas Resume tidak sesuai dengan blockchain.
                                            </p>
                                            <ul class="audit-warning-list mt-2 list-disc space-y-1 pl-5 text-xs text-error"></ul>
                                        </div>

                                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                                            <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-4">
                                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">Versi</p>
                                                <p class="mt-2 text-sm font-semibold text-on-surface">{{ $resumeItem->versi }}</p>
                                            </div>

                                            <div class="min-w-0 rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-4">
                                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">Wallet DPJP</p>
                                                <p class="mt-2 break-all font-mono text-xs text-on-surface">{{ $resumeItem->wallet_address_dpjp ?? '-' }}</p>
                                            </div>

                                            <div class="min-w-0 rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-4">
                                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">Transaction Hash</p>
                                                <p class="mt-2 break-all font-mono text-xs text-on-surface">{{ $resumeItem->tx_hash ?? '-' }}</p>
                                            </div>
                                        </div>

                                        @if($resumeItem->tx_hash && $explorerBase)
                                            <div class="mt-5 flex justify-end border-t border-outline-variant/20 pt-5">
                                                <a
                                                    href="{{ $explorerBase }}/{{ $resumeItem->tx_hash }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex w-full items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary transition hover:opacity-90 sm:w-auto"
                                                >
                                                    Lihat Bukti Blockchain
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                </details>
                            </div>
                        </details>
                    @endforeach
                </div>
            </x-ui.card>
        @endif

        {{-- Riwayat CPPT --}}
        <x-ui.card
            title="Riwayat Catatan Perkembangan Pasien Terintegrasi (CPPT)"
            description="Seluruh CPPT asli dan koreksi ditampilkan dari database. Setiap versi diperiksa terhadap smart contract."
            :noPadding="true"
        >
            <div class="bg-surface-container-lowest p-5 sm:p-6">
                <div class="space-y-4">
                    @forelse($pendaftaran->cppts->sort(function ($a, $b) {
                        $cmp = ((int) $a->cppt_ke) <=> ((int) $b->cppt_ke);
                        return $cmp !== 0 ? $cmp : ((int) $a->versi) <=> ((int) $b->versi);
                    }) as $cppt)
                        @php
                            $cpptKey = $cppt->cppt_ke . '-' . $cppt->versi;
                        @endphp

                        <details
                            id="cppt-card-{{ $cpptKey }}"
                            data-cppt-ke="{{ $cppt->cppt_ke }}"
                            data-cppt-versi="{{ $cppt->versi }}"
                            class="group/cppt overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-lowest"
                        >
                            <summary class="cursor-pointer list-none px-5 py-4 transition-colors hover:bg-primary/5">
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap gap-2">
                                            <span class="inline-flex rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">
                                                CPPT {{ $cppt->cppt_ke }}
                                            </span>

                                            <span class="inline-flex rounded-full bg-surface-container-high px-3 py-1 text-xs font-semibold text-on-surface-variant">
                                                Versi {{ $cppt->versi }}
                                            </span>

                                            @if($cppt->is_koreksi)
                                                <span class="inline-flex rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">
                                                    Koreksi
                                                </span>
                                            @endif

                                            <span class="inline-flex rounded-full bg-surface-container-high px-3 py-1 text-xs font-semibold text-on-surface-variant">
                                                {{ $cppt->is_active ? 'Aktif' : 'Riwayat' }}
                                            </span>

                                            @if($cppt->is_verified_dpjp)
                                                <span class="inline-flex rounded-full bg-surface-container-high px-3 py-1 text-xs font-semibold text-on-surface-variant">
                                                    Terverifikasi DPJP
                                                </span>
                                            @endif

                                            <span
                                                id="cppt-card-warning-badge-{{ $cpptKey }}"
                                                class="hidden rounded-full bg-error-container/40 px-3 py-1 text-xs font-semibold text-error"
                                            >
                                                Integritas Tidak Sesuai
                                            </span>
                                        </div>

                                        <p class="mt-3 text-sm font-semibold text-on-surface">
                                            {{ $cppt->waktu_catatan?->format('d M Y, H:i') ?? '-' }} WIB
                                        </p>

                                        <p class="mt-1 text-xs text-on-surface-variant">
                                            Pembuat:
                                            <span class="font-medium text-on-surface">
                                                {{ $cppt->pembuat?->nama_lengkap ?? '-' }}
                                            </span>
                                        </p>

                                        @if($cppt->is_koreksi && $cppt->cpptAsal)
                                            <p class="mt-2 text-xs text-on-surface-variant">
                                                Koreksi dari
                                                <span class="font-semibold text-on-surface">
                                                    CPPT {{ $cppt->cpptAsal->cppt_ke }} Versi {{ $cppt->cpptAsal->versi }}
                                                </span>
                                            </p>
                                        @endif
                                    </div>

                                    <svg class="h-5 w-5 shrink-0 text-on-surface-variant transition-transform group-open/cppt:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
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
                                        <div
                                            id="cppt-{{ $cpptKey }}-field-{{ $field }}"
                                            class="audit-field rounded-lg border border-outline-variant/20 bg-surface-container-low p-4"
                                        >
                                            <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                                {{ $label }}
                                            </p>
                                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($cppt->{$field} ?: '-') }}</p>
                                            <p class="audit-field-error mt-2 hidden text-xs font-semibold text-error">
                                                Tidak sesuai dengan blockchain.
                                            </p>
                                        </div>
                                    @endforeach

                                    @if($cppt->instruksi)
                                        <div
                                            id="cppt-{{ $cpptKey }}-field-instruksi"
                                            class="audit-field rounded-lg border border-amber-200 bg-amber-50 p-4 lg:col-span-2"
                                        >
                                            <p class="text-xs font-bold uppercase tracking-wide text-amber-800">
                                                Instruksi Medis
                                            </p>
                                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-amber-900">{{ trim($cppt->instruksi) }}</p>
                                            <p class="audit-field-error mt-2 hidden text-xs font-semibold text-error">
                                                Tidak sesuai dengan blockchain.
                                            </p>
                                        </div>
                                    @else
                                        <div
                                            id="cppt-{{ $cpptKey }}-field-instruksi"
                                            class="audit-field hidden"
                                        >
                                            <p class="audit-field-error hidden"></p>
                                        </div>
                                    @endif
                                </div>

                                {{-- Audit pencatatan Perawat + verifikasi DPJP menyatu dengan CPPT --}}
                                <details class="group/proof mt-5 overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-low">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-4 py-3 transition-colors hover:bg-primary/5">
                                        <div>
                                            <p class="text-sm font-semibold text-on-surface">
                                                Bukti Integritas CPPT
                                            </p>
                                            <p class="mt-1 text-xs text-on-surface-variant">
                                                Bukti pencatatan Perawat dan verifikasi DPJP pada CPPT ini.
                                            </p>
                                        </div>

                                        <svg class="h-5 w-5 shrink-0 text-on-surface-variant transition-transform group-open/proof:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </summary>

                                    <div class="border-t border-outline-variant/20 p-4">
                                        <div
                                            id="cppt-{{ $cpptKey }}-audit-warning"
                                            class="mb-4 hidden rounded-lg border border-error/30 bg-error-container/30 p-4"
                                        >
                                            <p class="text-sm font-semibold text-error">
                                                Integritas CPPT tidak sesuai dengan blockchain.
                                            </p>
                                            <ul class="audit-warning-list mt-2 list-disc space-y-1 pl-5 text-xs text-error"></ul>
                                        </div>

                                        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                            <div
                                                id="cppt-{{ $cpptKey }}-audit-perawat"
                                                class="audit-section rounded-xl border border-outline-variant/20 bg-surface-container-lowest p-4"
                                            >
                                                <p class="text-sm font-semibold text-on-surface">
                                                    Pencatatan Perawat
                                                </p>
                                                <p class="audit-section-error mt-2 hidden text-xs font-semibold text-error">
                                                    Tidak sesuai dengan blockchain.
                                                </p>

                                                <div class="mt-4 space-y-3">
                                                    <div>
                                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">Wallet</p>
                                                        <p class="mt-1 break-all font-mono text-xs text-on-surface">{{ $cppt->wallet_address_perawat ?? '-' }}</p>
                                                    </div>
                                                    <div>
                                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">Transaction Hash</p>
                                                        <p class="mt-1 break-all font-mono text-xs text-on-surface">{{ $cppt->tx_hash ?? '-' }}</p>
                                                    </div>
                                                </div>

                                                @if($cppt->tx_hash && $explorerBase)
                                                    <div class="mt-4 border-t border-outline-variant/20 pt-4">
                                                        <a
                                                            href="{{ $explorerBase }}/{{ $cppt->tx_hash }}"
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            class="inline-flex w-full items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary transition hover:opacity-90"
                                                        >
                                                            Lihat Bukti Blockchain
                                                        </a>
                                                    </div>
                                                @endif
                                            </div>

                                            <div
                                                id="cppt-{{ $cpptKey }}-audit-dpjp"
                                                class="audit-section rounded-xl border border-outline-variant/20 bg-surface-container-lowest p-4"
                                            >
                                                <p class="text-sm font-semibold text-on-surface">
                                                    Verifikasi DPJP
                                                </p>
                                                <p class="audit-section-error mt-2 hidden text-xs font-semibold text-error">
                                                    Tidak sesuai dengan blockchain.
                                                </p>

                                                <div class="mt-4 space-y-3">
                                                    <div>
                                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">Status</p>
                                                        <p class="mt-1 text-sm text-on-surface">
                                                            {{ $cppt->is_verified_dpjp ? 'Terverifikasi' : 'Belum Terverifikasi' }}
                                                        </p>
                                                    </div>
                                                    <div>
                                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">Wallet</p>
                                                        <p class="mt-1 break-all font-mono text-xs text-on-surface">{{ $cppt->wallet_address_dpjp ?? '-' }}</p>
                                                    </div>
                                                    <div>
                                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">Transaction Hash</p>
                                                        <p class="mt-1 break-all font-mono text-xs text-on-surface">{{ $cppt->tx_hash_verif_dpjp ?? '-' }}</p>
                                                    </div>
                                                </div>

                                                @if($cppt->tx_hash_verif_dpjp && $explorerBase)
                                                    <div class="mt-4 border-t border-outline-variant/20 pt-4">
                                                        <a
                                                            href="{{ $explorerBase }}/{{ $cppt->tx_hash_verif_dpjp }}"
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            class="inline-flex w-full items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary transition hover:opacity-90"
                                                        >
                                                            Lihat Bukti Blockchain
                                                        </a>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </details>
                            </div>
                        </details>
                    @empty
                        <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5 text-center">
                            <p class="text-sm italic text-on-surface-variant">
                                Tidak ada data CPPT yang dapat ditampilkan.
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>
        </x-ui.card>

        {{-- Audit tingkat pendaftaran: Karu dan KRM tetap terpisah karena mengesahkan snapshot keseluruhan --}}
        <x-ui.card>
            <details class="group overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-lowest">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 bg-surface-container-low px-5 py-4 transition-colors hover:bg-primary/5">
                    <div>
                        <p class="font-semibold text-on-surface">
                            Detail Audit Blockchain
                        </p>
                        <p class="mt-1 text-sm text-on-surface-variant">
                            Status kontrak serta jejak validasi Kepala Ruangan dan Kepala Rekam Medis.
                        </p>
                    </div>

                    <svg class="h-5 w-5 shrink-0 text-on-surface-variant transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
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

                        <div
                            id="audit-summary-warning"
                            class="mb-4 hidden rounded-lg border border-error/30 bg-error-container/30 p-4"
                        >
                            <p class="text-sm font-semibold text-error">
                                Ditemukan ketidaksesuaian pada state rekam medis.
                            </p>
                            <ul class="audit-warning-list mt-2 list-disc space-y-1 pl-5 text-xs text-error"></ul>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4 sm:col-span-2 xl:col-span-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                    Alamat Smart Contract
                                </p>
                                <p class="mt-2 break-all font-mono text-xs leading-relaxed text-on-surface">
                                    {{ env('SMART_CONTRACT_ADDRESS') }}
                                </p>
                            </div>

                            <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                    Status Database
                                </p>
                                <p class="mt-2 text-sm font-bold uppercase text-on-surface">
                                    {{ strtoupper($statusDatabase ?? '-') }}
                                </p>
                            </div>

                            <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                    Status Smart Contract
                                </p>
                                <p id="statusBlockchainText" class="mt-2 text-sm font-bold uppercase text-on-surface">
                                    -
                                </p>
                            </div>

                            <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                    Jumlah Versi Resume
                                </p>
                                <p id="auditResumeCountText" class="mt-2 text-sm font-bold text-on-surface">
                                    {{ $resumeItems->count() }} versi
                                </p>
                            </div>

                            <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                    Jumlah Versi CPPT
                                </p>
                                <p id="auditCpptCountText" class="mt-2 text-sm font-bold text-on-surface">
                                    {{ $cpptItems->count() }} versi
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
                                id="audit-karu-card"
                                class="audit-section rounded-xl border border-outline-variant/20 bg-surface-container-low p-5"
                            >
                                <p class="text-sm font-semibold text-on-surface">
                                    Validasi Kepala Ruangan
                                </p>
                                <p class="audit-section-error mt-2 hidden text-xs font-semibold text-error">
                                    Tidak sesuai dengan blockchain.
                                </p>

                                <div class="mt-4 space-y-4">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">Wallet</p>
                                        <p class="mt-1 break-all font-mono text-xs text-on-surface">{{ $rmb?->wallet_karu ?? '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">Transaction Hash</p>
                                        <p class="mt-1 break-all font-mono text-xs text-on-surface">{{ $rmb?->tx_hash_karu ?? '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">Waktu Validasi</p>
                                        <p class="mt-1 text-sm text-on-surface">{{ optional($rmb?->verified_at_karu)->format('d M Y, H:i') ?? '-' }} WIB</p>
                                    </div>
                                </div>

                                @if($rmb?->tx_hash_karu && $explorerBase)
                                    <div class="mt-4 border-t border-outline-variant/20 pt-4">
                                        <a
                                            href="{{ $explorerBase }}/{{ $rmb->tx_hash_karu }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex w-full items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary transition hover:opacity-90"
                                        >
                                            Lihat Bukti Blockchain
                                        </a>
                                    </div>
                                @endif
                            </div>

                            <div
                                id="audit-krm-card"
                                class="audit-section rounded-xl border border-outline-variant/20 bg-surface-container-low p-5"
                            >
                                <p class="text-sm font-semibold text-on-surface">
                                    Finalisasi Kepala Rekam Medis
                                </p>
                                <p class="audit-section-error mt-2 hidden text-xs font-semibold text-error">
                                    Tidak sesuai dengan blockchain.
                                </p>

                                <div class="mt-4 space-y-4">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">Wallet</p>
                                        <p class="mt-1 break-all font-mono text-xs text-on-surface">{{ $rmb?->wallet_krm ?? '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">Transaction Hash</p>
                                        <p class="mt-1 break-all font-mono text-xs text-on-surface">{{ $rmb?->tx_hash_krm ?? '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">Waktu Finalisasi</p>
                                        <p class="mt-1 text-sm text-on-surface">{{ optional($rmb?->verified_at_krm)->format('d M Y, H:i') ?? '-' }} WIB</p>
                                    </div>
                                </div>

                                @if($rmb?->tx_hash_krm && $explorerBase)
                                    <div class="mt-4 border-t border-outline-variant/20 pt-4">
                                        <a
                                            href="{{ $explorerBase }}/{{ $rmb->tx_hash_krm }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex w-full items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary transition hover:opacity-90"
                                        >
                                            Lihat Bukti Blockchain
                                        </a>
                                    </div>
                                @endif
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
            const CONTRACT_ADDRESS = @json(env('SMART_CONTRACT_ADDRESS'));
            const NO_REGISTRASI = @json($pendaftaran->no_registrasi);
            const STATUS_DATABASE = @json($statusDatabase);
            const RESUME_ACTIVE_VERSION_DB = @json($resumeAktif?->versi);
            const RESUME_ITEMS_DB = @json($resumeItems);
            const CPPT_ITEMS_DB = @json($cpptItems);
            const CPPT_ACTIVE_DB = @json($cpptAktifDb);

            const RMB_DB = {
                wallet_karu: @json($rmb?->wallet_karu),
                tx_hash_karu: @json($rmb?->tx_hash_karu),
                wallet_krm: @json($rmb?->wallet_krm),
                tx_hash_krm: @json($rmb?->tx_hash_krm),
            };

            const STATUS_MAP = [
                'ACTIVE',
                'PENDING_KRM',
                'FINALIZED',
            ];

            const auditState = {
                mismatchCount: 0,
                mismatchMessages: [],
            };

            document.addEventListener('DOMContentLoaded', async function () {
                try {
                    if (!window.ethereum) {
                        renderAuditUnavailable(
                            'MetaMask tidak terdeteksi. Data arsip dari MySQL tetap dapat dibaca, tetapi pemeriksaan blockchain belum dapat dilakukan.'
                        );
                        return;
                    }

                    if (!CONTRACT_ADDRESS) {
                        renderAuditUnavailable(
                            'Alamat smart contract belum dikonfigurasi. Data arsip dari MySQL tetap dapat dibaca.'
                        );
                        return;
                    }

                    const provider = new ethers.BrowserProvider(window.ethereum);
                    const abi = await fetchContractABI();
                    const contract = new ethers.Contract(CONTRACT_ADDRESS, abi, provider);

                    setAuditProgress(
                        'Memeriksa state rekam medis',
                        'Sistem sedang membaca status, snapshot aktif, Resume, CPPT, dan bukti transaksi dari blockchain.'
                    );

                    const [
                        statusRaw,
                        pendaftaranRaw,
                        resumeHistoryCountRaw,
                        cpptHistoryCountRaw,
                        activeCpptRefsRaw,
                    ] = await Promise.all([
                        contract.getStatus(NO_REGISTRASI),
                        contract.pendaftarans(NO_REGISTRASI),
                        contract.getResumeHistoryCount(NO_REGISTRASI),
                        contract.getCpptHistoryCount(NO_REGISTRASI),
                        contract.getDokumenCpptAktif(NO_REGISTRASI),
                    ]);

                    const statusNumber = Number(statusRaw);
                    const statusText = STATUS_MAP[statusNumber] || 'UNKNOWN';
                    const chainState = parsePendaftaran(pendaftaranRaw);

                    setText('statusBlockchainText', statusText);

                    compareCurrentState(
                        statusNumber,
                        chainState,
                        Array.from(activeCpptRefsRaw).map(parseCpptRef)
                    );

                    const resumeHistoryCount = Number(resumeHistoryCountRaw);
                    const cpptHistoryCount = Number(cpptHistoryCountRaw);

                    if (resumeHistoryCount !== RESUME_ITEMS_DB.length) {
                        addGlobalMismatch(
                            `Jumlah versi Resume berbeda. Database ${RESUME_ITEMS_DB.length}, blockchain ${resumeHistoryCount}.`
                        );
                    }

                    if (cpptHistoryCount !== CPPT_ITEMS_DB.length) {
                        addGlobalMismatch(
                            `Jumlah versi CPPT berbeda. Database ${CPPT_ITEMS_DB.length}, blockchain ${cpptHistoryCount}.`
                        );
                    }

                    setAuditProgress(
                        'Memeriksa Resume Medis',
                        'Sistem sedang mencocokkan setiap versi Resume Medis.'
                    );

                    const resumeChainRows = await Promise.all(
                        Array.from(
                            { length: resumeHistoryCount },
                            (_, index) => contract.getResumeHistoryByIndex(NO_REGISTRASI, index)
                        )
                    );

                    compareResumeHistory(resumeChainRows.map(parseResume));

                    setAuditProgress(
                        'Memeriksa CPPT',
                        'Sistem sedang mencocokkan setiap versi CPPT beserta pencatatan Perawat dan verifikasi DPJP.'
                    );

                    const cpptChainRows = await Promise.all(
                        Array.from(
                            { length: cpptHistoryCount },
                            (_, index) => contract.getCpptHistoryByIndex(NO_REGISTRASI, index)
                        )
                    );

                    compareCpptHistory(cpptChainRows.map(parseCppt));

                    setAuditProgress(
                        'Memeriksa bukti transaksi',
                        'Sistem sedang memastikan transaction hash mengarah ke smart contract, fungsi, identitas dokumen, dan wallet yang sesuai.'
                    );

                    await validateAllTransactions(provider, contract);

                    renderFinalAuditStatus();
                } catch (error) {
                    console.error('Archive audit error:', error);

                    renderAuditUnavailable(
                        error?.shortMessage
                        || error?.reason
                        || error?.message
                        || 'Pemeriksaan blockchain tidak dapat diselesaikan.'
                    );
                }
            });

            async function fetchContractABI() {
                const response = await fetch('/contracts/RekamMedis.json');

                if (!response.ok) {
                    throw new Error(
                        'Gagal mengambil ABI Smart Contract dari public/contracts/RekamMedis.json.'
                    );
                }

                const data = await response.json();

                if (!data.abi || !Array.isArray(data.abi)) {
                    throw new Error('ABI Smart Contract tidak valid.');
                }

                return data.abi;
            }

            function parsePendaftaran(raw) {
                return {
                    noRegistrasi: String(raw.noRegistrasi ?? raw[0] ?? ''),
                    jumlahCppt: Number(raw.jumlahCppt ?? raw[1] ?? 0),
                    hasResume: Boolean(raw.hasResume ?? raw[2]),
                    activeResumeVersion: Number(raw.activeResumeVersion ?? raw[3] ?? 0),
                    walletKaru: String(raw.walletKaru ?? raw[4] ?? ''),
                    timestampKaru: raw.timestampKaru ?? raw[5] ?? 0,
                    walletKRM: String(raw.walletKRM ?? raw[6] ?? ''),
                    timestampKRM: raw.timestampKRM ?? raw[7] ?? 0,
                    status: Number(raw.status ?? raw[8] ?? 0),
                    isInitialized: Boolean(raw.isInitialized ?? raw[9]),
                };
            }

            function parseCpptRef(raw) {
                return {
                    cpptKe: Number(raw.cpptKe ?? raw[0] ?? 0),
                    versi: Number(raw.versi ?? raw[1] ?? 0),
                };
            }

            function parseResume(raw) {
                return {
                    versi: Number(raw.versi ?? raw[0] ?? 0),
                    indikasiDirawat: String(raw.indikasiDirawat ?? raw[1] ?? ''),
                    diagnosaMasuk: String(raw.diagnosaMasuk ?? raw[2] ?? ''),
                    ringkasanRiwayatPenyakit: String(raw.ringkasanRiwayatPenyakit ?? raw[3] ?? ''),
                    pemeriksaanFisik: String(raw.pemeriksaanFisik ?? raw[4] ?? ''),
                    labUsgEkgCtg: String(raw.labUsgEkgCtg ?? raw[5] ?? ''),
                    alergi: String(raw.alergi ?? raw[6] ?? ''),
                    diet: String(raw.diet ?? raw[7] ?? ''),
                    instruksiEdukasi: String(raw.instruksiEdukasi ?? raw[8] ?? ''),
                    terapiSelamaDirawat: String(raw.terapiSelamaDirawat ?? raw[9] ?? ''),
                    caraPulang: String(raw.caraPulang ?? raw[10] ?? ''),
                    diagnosis: Array.from(raw.diagnosis ?? raw[11] ?? []).map(String),
                    tindakan: Array.from(raw.tindakan ?? raw[12] ?? []).map(String),
                    walletDPJP: String(raw.walletDPJP ?? raw[13] ?? ''),
                    timestampDPJP: raw.timestampDPJP ?? raw[14] ?? 0,
                    isActive: Boolean(raw.isActive ?? raw[15]),
                };
            }

            function parseCppt(raw) {
                return {
                    cpptKe: Number(raw.cpptKe ?? raw[0] ?? 0),
                    versi: Number(raw.versi ?? raw[1] ?? 0),
                    waktuCatatan: String(raw.waktuCatatan ?? raw[2] ?? ''),
                    subjektif: String(raw.subjektif ?? raw[3] ?? ''),
                    objektif: String(raw.objektif ?? raw[4] ?? ''),
                    asesmen: String(raw.asesmen ?? raw[5] ?? ''),
                    plan: String(raw.plan ?? raw[6] ?? ''),
                    instruksi: String(raw.instruksi ?? raw[7] ?? ''),
                    walletPerawat: String(raw.walletPerawat ?? raw[8] ?? ''),
                    timestampPerawat: raw.timestampPerawat ?? raw[9] ?? 0,
                    walletDPJP: String(raw.walletDPJP ?? raw[10] ?? ''),
                    timestampDPJP: raw.timestampDPJP ?? raw[11] ?? 0,
                    isVerified: Boolean(raw.isVerified ?? raw[12]),
                    isActive: Boolean(raw.isActive ?? raw[13]),
                };
            }

            function compareCurrentState(statusNumber, chainState, activeRefs) {
                if (!chainState.isInitialized) {
                    addGlobalMismatch('Pendaftaran tidak terinisialisasi pada smart contract.');
                }

                if (normalizeText(chainState.noRegistrasi) !== normalizeText(NO_REGISTRASI)) {
                    addGlobalMismatch('Nomor registrasi database berbeda dengan smart contract.');
                }

                if (STATUS_DATABASE !== 'finalized' || statusNumber !== 2 || chainState.status !== 2) {
                    addGlobalMismatch('Status FINALIZED database dan smart contract tidak sesuai.');
                }

                if (!chainState.hasResume) {
                    addGlobalMismatch('Smart contract tidak memiliki Resume Medis aktif.');
                    markResumeVersionMismatch(RESUME_ACTIVE_VERSION_DB, 'Status Resume aktif tidak sesuai.');
                }

                if (
                    Number(RESUME_ACTIVE_VERSION_DB || 0)
                    !== Number(chainState.activeResumeVersion || 0)
                ) {
                    addGlobalMismatch('Versi Resume aktif database berbeda dengan smart contract.');
                    markResumeVersionMismatch(
                        RESUME_ACTIVE_VERSION_DB,
                        'Versi aktif berbeda dengan current state blockchain.'
                    );
                }

                if (normalizeAddress(RMB_DB.wallet_karu) !== normalizeAddress(chainState.walletKaru)) {
                    markAuthorityMismatch(
                        'karu',
                        'Wallet Kepala Ruangan pada database berbeda dengan blockchain.'
                    );
                }

                if (normalizeAddress(RMB_DB.wallet_krm) !== normalizeAddress(chainState.walletKRM)) {
                    markAuthorityMismatch(
                        'krm',
                        'Wallet Kepala Rekam Medis pada database berbeda dengan blockchain.'
                    );
                }

                const dbRefs = [...CPPT_ACTIVE_DB]
                    .map(item => ({
                        cpptKe: Number(item.cppt_ke),
                        versi: Number(item.versi),
                    }))
                    .sort((a, b) => a.cpptKe - b.cpptKe);

                const chainRefs = [...activeRefs].sort((a, b) => a.cpptKe - b.cpptKe);

                if (JSON.stringify(dbRefs) !== JSON.stringify(chainRefs)) {
                    addGlobalMismatch('Snapshot CPPT aktif database berbeda dengan smart contract.');
                }
            }

            function compareResumeHistory(chainRows) {
                const chainByVersion = new Map(
                    chainRows.map(item => [Number(item.versi), item])
                );

                RESUME_ITEMS_DB.forEach(db => {
                    const version = Number(db.versi);
                    const chain = chainByVersion.get(version);

                    if (!chain) {
                        markResumeVersionMismatch(
                            version,
                            `Resume Versi ${version} tidak ditemukan pada blockchain.`
                        );
                        return;
                    }

                    const fieldMap = {
                        indikasi_dirawat: 'indikasiDirawat',
                        diagnosa_masuk: 'diagnosaMasuk',
                        ringkasan_riwayat_penyakit: 'ringkasanRiwayatPenyakit',
                        pemeriksaan_fisik: 'pemeriksaanFisik',
                        lab_usg_ekg_ctg: 'labUsgEkgCtg',
                        alergi: 'alergi',
                        diet: 'diet',
                        instruksi_edukasi: 'instruksiEdukasi',
                        terapi_selama_dirawat: 'terapiSelamaDirawat',
                        cara_pulang: 'caraPulang',
                    };

                    Object.entries(fieldMap).forEach(([dbField, chainField]) => {
                        if (!textEqual(db[dbField], chain[chainField])) {
                            markResumeFieldMismatch(version, dbField);
                            addResumeWarning(
                                version,
                                `Field ${resumeFieldLabel(dbField)} berbeda dengan blockchain.`
                            );
                        }
                    });

                    if (!unorderedArrayEqual(db.diagnosis, chain.diagnosis)) {
                        markResumeFieldMismatch(version, 'diagnosis');
                        addResumeWarning(version, 'Daftar diagnosis berbeda dengan blockchain.');
                    }

                    if (!unorderedArrayEqual(db.tindakan, chain.tindakan)) {
                        markResumeFieldMismatch(version, 'tindakan');
                        addResumeWarning(version, 'Daftar tindakan berbeda dengan blockchain.');
                    }

                    if (normalizeAddress(db.wallet_address_dpjp) !== normalizeAddress(chain.walletDPJP)) {
                        addResumeWarning(version, 'Wallet DPJP berbeda dengan blockchain.');
                    }

                    if (Boolean(db.is_active) !== Boolean(chain.isActive)) {
                        addResumeWarning(version, 'Status aktif Resume berbeda dengan blockchain.');
                    }
                });
            }

            function compareCpptHistory(chainRows) {
                const chainByKey = new Map(
                    chainRows.map(item => [cpptKey(item.cpptKe, item.versi), item])
                );

                CPPT_ITEMS_DB.forEach(db => {
                    const key = cpptKey(db.cppt_ke, db.versi);
                    const chain = chainByKey.get(key);

                    if (!chain) {
                        addCpptWarning(
                            db.cppt_ke,
                            db.versi,
                            `CPPT ${db.cppt_ke} Versi ${db.versi} tidak ditemukan pada blockchain.`
                        );
                        return;
                    }

                    ['subjektif', 'objektif', 'asesmen', 'plan', 'instruksi'].forEach(field => {
                        if (!textEqual(db[field], chain[field])) {
                            markCpptFieldMismatch(db.cppt_ke, db.versi, field);
                            addCpptWarning(
                                db.cppt_ke,
                                db.versi,
                                `Field ${cpptFieldLabel(field)} berbeda dengan blockchain.`
                            );
                        }
                    });

                    if (normalizeAddress(db.wallet_address_perawat) !== normalizeAddress(chain.walletPerawat)) {
                        markCpptAuditSectionMismatch(
                            db.cppt_ke,
                            db.versi,
                            'perawat',
                            'Wallet Perawat berbeda dengan blockchain.'
                        );
                    }

                    if (Boolean(db.is_verified_dpjp) !== Boolean(chain.isVerified)) {
                        markCpptAuditSectionMismatch(
                            db.cppt_ke,
                            db.versi,
                            'dpjp',
                            'Status verifikasi DPJP berbeda dengan blockchain.'
                        );
                    }

                    if (
                        Boolean(chain.isVerified)
                        && normalizeAddress(db.wallet_address_dpjp) !== normalizeAddress(chain.walletDPJP)
                    ) {
                        markCpptAuditSectionMismatch(
                            db.cppt_ke,
                            db.versi,
                            'dpjp',
                            'Wallet DPJP berbeda dengan blockchain.'
                        );
                    }

                    if (Boolean(db.is_active) !== Boolean(chain.isActive)) {
                        addCpptWarning(
                            db.cppt_ke,
                            db.versi,
                            'Status aktif CPPT berbeda dengan blockchain.'
                        );
                    }
                });
            }

            async function validateAllTransactions(provider, contract) {
                const tasks = [];

                RESUME_ITEMS_DB.forEach(db => {
                    tasks.push(
                        validateResumeTransaction(provider, contract, db)
                    );
                });

                CPPT_ITEMS_DB.forEach(db => {
                    tasks.push(
                        validateCpptSubmitTransaction(provider, contract, db)
                    );

                    if (db.tx_hash_verif_dpjp) {
                        tasks.push(
                            validateCpptDpjpTransaction(provider, contract, db)
                        );
                    }
                });

                tasks.push(validateKaruTransaction(provider, contract));
                tasks.push(validateKrmTransaction(provider, contract));

                await Promise.all(tasks);
            }

            async function validateResumeTransaction(provider, contract, db) {
                const version = Number(db.versi);
                const expectedFunction = version === 1 ? 'submitResume' : 'koreksiResume';

                const result = await inspectTransaction(
                    provider,
                    contract,
                    db.tx_hash,
                    db.wallet_address_dpjp,
                    expectedFunction
                );

                const issues = [...result.issues];

                if (result.parsed) {
                    const args = result.parsed.args;

                    if (normalizeText(args[0]) !== normalizeText(NO_REGISTRASI)) {
                        issues.push('Nomor registrasi pada transaksi Resume berbeda.');
                    }

                    if (expectedFunction === 'submitResume') {
                        if (Number(args[1]) !== version) {
                            issues.push('Versi Resume pada transaksi berbeda.');
                        }
                    } else {
                        if (Number(args[2]) !== version) {
                            issues.push('Versi koreksi Resume pada transaksi berbeda.');
                        }
                    }
                }

                issues.forEach(issue => addResumeWarning(version, issue));
            }

            async function validateCpptSubmitTransaction(provider, contract, db) {
                const cpptKe = Number(db.cppt_ke);
                const version = Number(db.versi);
                const expectedFunction = version === 1 ? 'catatCPPT' : 'koreksiCPPT';

                const result = await inspectTransaction(
                    provider,
                    contract,
                    db.tx_hash,
                    db.wallet_address_perawat,
                    expectedFunction
                );

                const issues = [...result.issues];

                if (result.parsed) {
                    const args = result.parsed.args;

                    if (normalizeText(args[0]) !== normalizeText(NO_REGISTRASI)) {
                        issues.push('Nomor registrasi pada transaksi pencatatan CPPT berbeda.');
                    }

                    if (Number(args[1]) !== cpptKe) {
                        issues.push('Nomor CPPT pada transaksi pencatatan berbeda.');
                    }

                    if (expectedFunction === 'catatCPPT') {
                        if (Number(args[2]) !== version) {
                            issues.push('Versi CPPT pada transaksi pencatatan berbeda.');
                        }
                    } else {
                        if (Number(args[3]) !== version) {
                            issues.push('Versi koreksi CPPT pada transaksi berbeda.');
                        }
                    }
                }

                issues.forEach(issue => {
                    markCpptAuditSectionMismatch(cpptKe, version, 'perawat', issue);
                });
            }

            async function validateCpptDpjpTransaction(provider, contract, db) {
                const cpptKe = Number(db.cppt_ke);
                const version = Number(db.versi);

                const result = await inspectTransaction(
                    provider,
                    contract,
                    db.tx_hash_verif_dpjp,
                    db.wallet_address_dpjp,
                    'verifyCPPTByDPJP'
                );

                const issues = [...result.issues];

                if (result.parsed) {
                    const args = result.parsed.args;

                    if (normalizeText(args[0]) !== normalizeText(NO_REGISTRASI)) {
                        issues.push('Nomor registrasi pada transaksi verifikasi DPJP berbeda.');
                    }

                    if (Number(args[1]) !== cpptKe || Number(args[2]) !== version) {
                        issues.push('Identitas CPPT pada transaksi verifikasi DPJP berbeda.');
                    }

                    if (
                        db.tx_hash
                        && normalizeHash(args[3]) !== normalizeHash(db.tx_hash)
                    ) {
                        issues.push('Referensi transaction hash pencatatan CPPT berbeda.');
                    }
                }

                issues.forEach(issue => {
                    markCpptAuditSectionMismatch(cpptKe, version, 'dpjp', issue);
                });
            }

            async function validateKaruTransaction(provider, contract) {
                const result = await inspectTransaction(
                    provider,
                    contract,
                    RMB_DB.tx_hash_karu,
                    RMB_DB.wallet_karu,
                    'validasiKaru'
                );

                const issues = [...result.issues];

                if (result.parsed) {
                    const args = result.parsed.args;

                    if (normalizeText(args[0]) !== normalizeText(NO_REGISTRASI)) {
                        issues.push('Nomor registrasi pada transaksi Karu berbeda.');
                    }

                    const refs = Array.from(args[1] ?? []).map(parseCpptRef);

                    if (!cpptRefArrayEqual(refs, CPPT_ACTIVE_DB)) {
                        issues.push('Snapshot CPPT pada transaksi Karu berbeda dengan database.');
                    }

                    if (Number(args[2]) !== Number(RESUME_ACTIVE_VERSION_DB || 0)) {
                        issues.push('Versi Resume aktif pada transaksi Karu berbeda.');
                    }
                }

                issues.forEach(issue => markAuthorityMismatch('karu', issue));
            }

            async function validateKrmTransaction(provider, contract) {
                const result = await inspectTransaction(
                    provider,
                    contract,
                    RMB_DB.tx_hash_krm,
                    RMB_DB.wallet_krm,
                    'validasiKRM'
                );

                const issues = [...result.issues];

                if (result.parsed) {
                    const args = result.parsed.args;

                    if (normalizeText(args[0]) !== normalizeText(NO_REGISTRASI)) {
                        issues.push('Nomor registrasi pada transaksi KRM berbeda.');
                    }

                    const refs = Array.from(args[1] ?? []).map(parseCpptRef);

                    if (!cpptRefArrayEqual(refs, CPPT_ACTIVE_DB)) {
                        issues.push('Snapshot CPPT pada transaksi KRM berbeda dengan database.');
                    }

                    if (Number(args[2]) !== Number(RESUME_ACTIVE_VERSION_DB || 0)) {
                        issues.push('Versi Resume aktif pada transaksi KRM berbeda.');
                    }

                    if (
                        RMB_DB.tx_hash_karu
                        && normalizeHash(args[3]) !== normalizeHash(RMB_DB.tx_hash_karu)
                    ) {
                        issues.push('Referensi transaction hash Karu pada transaksi KRM berbeda.');
                    }
                }

                issues.forEach(issue => markAuthorityMismatch('krm', issue));
            }

            async function inspectTransaction(
                provider,
                contract,
                txHash,
                expectedWallet,
                expectedFunction
            ) {
                const issues = [];
                const normalizedHash = String(txHash ?? '').trim();

                if (!normalizedHash) {
                    issues.push('Transaction hash tidak tersedia di database.');
                    return { issues, parsed: null };
                }

                if (!ethers.isHexString(normalizedHash, 32)) {
                    issues.push('Format transaction hash tidak valid.');
                    return { issues, parsed: null };
                }

                const tx = await provider.getTransaction(normalizedHash);

                if (!tx) {
                    issues.push('Transaction hash tidak ditemukan pada jaringan blockchain.');
                    return { issues, parsed: null };
                }

                if (normalizeAddress(tx.to) !== normalizeAddress(CONTRACT_ADDRESS)) {
                    issues.push('Transaksi tidak ditujukan ke smart contract rekam medis.');
                }

                if (
                    expectedWallet
                    && normalizeAddress(tx.from) !== normalizeAddress(expectedWallet)
                ) {
                    issues.push('Wallet pengirim transaksi berbeda dengan database.');
                }

                let parsed = null;

                try {
                    parsed = contract.interface.parseTransaction({
                        data: tx.data,
                        value: tx.value,
                    });
                } catch (error) {
                    issues.push('Input transaksi tidak dapat didekode menggunakan ABI smart contract.');
                }

                if (parsed && parsed.name !== expectedFunction) {
                    issues.push(
                        `Fungsi transaksi seharusnya ${expectedFunction}(), tetapi ditemukan ${parsed.name}().`
                    );
                }

                return { issues, parsed };
            }

            function markResumeFieldMismatch(version, field) {
                markFieldMismatch(`resume-${version}-field-${field}`);
                showWarningBadge(`resume-card-warning-badge-${version}`);
            }

            function markResumeVersionMismatch(version, message) {
                if (version) {
                    addResumeWarning(version, message);
                } else {
                    addGlobalMismatch(message);
                }
            }

            function addResumeWarning(version, message) {
                addWarningToBox(`resume-${version}-audit-warning`, message);
                showWarningBadge(`resume-card-warning-badge-${version}`);
                registerMismatch(`Resume V${version}: ${message}`);
            }

            function markCpptFieldMismatch(cpptKe, version, field) {
                markFieldMismatch(`cppt-${cpptKe}-${version}-field-${field}`);
                showWarningBadge(`cppt-card-warning-badge-${cpptKe}-${version}`);
            }

            function addCpptWarning(cpptKe, version, message) {
                addWarningToBox(`cppt-${cpptKe}-${version}-audit-warning`, message);
                showWarningBadge(`cppt-card-warning-badge-${cpptKe}-${version}`);
                registerMismatch(`CPPT ${cpptKe} V${version}: ${message}`);
            }

            function markCpptAuditSectionMismatch(cpptKe, version, section, message) {
                markSectionMismatch(`cppt-${cpptKe}-${version}-audit-${section}`);
                addCpptWarning(cpptKe, version, message);
            }

            function markAuthorityMismatch(type, message) {
                markSectionMismatch(`audit-${type}-card`);
                addGlobalMismatch(
                    `${type === 'karu' ? 'Kepala Ruangan' : 'Kepala Rekam Medis'}: ${message}`
                );
            }

            function addGlobalMismatch(message) {
                addWarningToBox('audit-summary-warning', message);
                registerMismatch(message);
            }

            function registerMismatch(message) {
                if (auditState.mismatchMessages.includes(message)) {
                    return;
                }

                auditState.mismatchMessages.push(message);
                auditState.mismatchCount = auditState.mismatchMessages.length;
            }

            function markFieldMismatch(id) {
                const element = document.getElementById(id);
                if (!element) return;

                element.classList.remove(
                    'border-outline-variant/20',
                    'bg-surface-container-low',
                    'border-amber-200',
                    'bg-amber-50'
                );
                element.classList.add('border-error/40', 'bg-error-container/20');

                const error = element.querySelector('.audit-field-error');
                if (error) error.classList.remove('hidden');
            }

            function markSectionMismatch(id) {
                const element = document.getElementById(id);
                if (!element) return;

                element.classList.remove(
                    'border-outline-variant/20',
                    'bg-surface-container-low',
                    'bg-surface-container-lowest'
                );
                element.classList.add('border-error/40', 'bg-error-container/20');

                const error = element.querySelector('.audit-section-error');
                if (error) error.classList.remove('hidden');
            }

            function addWarningToBox(id, message) {
                const box = document.getElementById(id);
                if (!box) return;

                box.classList.remove('hidden');

                const list = box.querySelector('.audit-warning-list');
                if (!list) return;

                const alreadyExists = Array.from(list.children).some(
                    item => item.textContent === message
                );

                if (!alreadyExists) {
                    const li = document.createElement('li');
                    li.textContent = message;
                    list.appendChild(li);
                }
            }

            function showWarningBadge(id) {
                const badge = document.getElementById(id);
                if (badge) badge.classList.remove('hidden');
            }

            function renderFinalAuditStatus() {
                const statusDiv = document.getElementById('statusForensik');

                if (auditState.mismatchCount === 0) {
                    statusDiv.className =
                        'mb-6 flex items-start gap-4 rounded-xl border border-outline-variant/30 bg-surface-container-lowest p-5 shadow-sm';

                    statusDiv.innerHTML = `
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-surface-container-high text-on-surface-variant">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>

                        <div class="min-w-0 text-left">
                            <h3 class="text-sm font-bold text-on-surface">
                                Integritas Arsip Terverifikasi
                            </h3>
                            <p class="mt-1 text-sm leading-relaxed text-on-surface-variant">
                                Data CPPT, Resume Medis, dan current state otorisasi pada MySQL sesuai dengan catatan blockchain.
                            </p>
                        </div>
                    `;
                    return;
                }

                statusDiv.className =
                    'mb-6 flex items-start gap-4 rounded-xl border border-error/30 bg-error-container/30 p-5 shadow-sm';

                statusDiv.innerHTML = `
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-error-container/60 text-error">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>

                    <div class="min-w-0 text-left">
                        <h3 class="text-sm font-bold text-error">
                            Integritas Data Tidak Sesuai
                        </h3>
                        <p class="mt-1 text-sm leading-relaxed text-error">
                            Ditemukan ${auditState.mismatchCount} ketidaksesuaian. Bagian yang berbeda ditandai merah pada dokumen di bawah.
                        </p>
                    </div>
                `;
            }

            function renderAuditUnavailable(message) {
                const statusDiv = document.getElementById('statusForensik');

                statusDiv.className =
                    'mb-6 flex items-start gap-4 rounded-xl border border-amber-200 bg-amber-50 p-5 shadow-sm';

                statusDiv.innerHTML = `
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"></path>
                        </svg>
                    </div>

                    <div class="min-w-0 text-left">
                        <h3 class="text-sm font-bold text-amber-900">
                            Integritas Belum Dapat Diverifikasi
                        </h3>
                        <p class="mt-1 text-sm leading-relaxed text-amber-800">
                            ${escapeHtml(message)}
                        </p>
                    </div>
                `;
            }

            function setAuditProgress(title, description) {
                const statusDiv = document.getElementById('statusForensik');

                statusDiv.className =
                    'mb-6 flex items-start gap-4 rounded-xl border border-outline-variant/30 bg-surface-container-lowest p-5 shadow-sm';

                statusDiv.innerHTML = `
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-surface-container-high text-on-surface-variant">
                        <svg class="h-5 w-5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>

                    <div class="min-w-0 text-left">
                        <h3 class="text-sm font-bold text-on-surface">
                            ${escapeHtml(title)}
                        </h3>
                        <p class="mt-1 text-sm leading-relaxed text-on-surface-variant">
                            ${escapeHtml(description)}
                        </p>
                    </div>
                `;
            }

            function cpptRefArrayEqual(chainRefs, dbRefs) {
                const left = [...chainRefs]
                    .map(item => ({
                        cpptKe: Number(item.cpptKe ?? item.cppt_ke),
                        versi: Number(item.versi),
                    }))
                    .sort((a, b) => a.cpptKe - b.cpptKe);

                const right = [...dbRefs]
                    .map(item => ({
                        cpptKe: Number(item.cpptKe ?? item.cppt_ke),
                        versi: Number(item.versi),
                    }))
                    .sort((a, b) => a.cpptKe - b.cpptKe);

                return JSON.stringify(left) === JSON.stringify(right);
            }

            function unorderedArrayEqual(left, right) {
                const a = Array.from(left ?? [])
                    .map(normalizeText)
                    .filter(Boolean)
                    .sort();

                const b = Array.from(right ?? [])
                    .map(normalizeText)
                    .filter(Boolean)
                    .sort();

                return JSON.stringify(a) === JSON.stringify(b);
            }

            function cpptKey(cpptKe, versi) {
                return `${Number(cpptKe)}:${Number(versi)}`;
            }

            function textEqual(left, right) {
                return normalizeText(left) === normalizeText(right);
            }

            function normalizeText(value) {
                return String(value ?? '')
                    .replaceAll('\r\n', '\n')
                    .trim();
            }

            function normalizeAddress(value) {
                return String(value ?? '').trim().toLowerCase();
            }

            function normalizeHash(value) {
                return String(value ?? '').trim().toLowerCase();
            }

            function resumeFieldLabel(field) {
                const labels = {
                    indikasi_dirawat: 'Indikasi Dirawat',
                    diagnosa_masuk: 'Diagnosa Masuk',
                    ringkasan_riwayat_penyakit: 'Ringkasan Riwayat Penyakit',
                    pemeriksaan_fisik: 'Pemeriksaan Fisik',
                    lab_usg_ekg_ctg: 'Hasil Lab / USG / EKG / CTG',
                    alergi: 'Riwayat Alergi',
                    diet: 'Diet / Nutrisi',
                    instruksi_edukasi: 'Instruksi / Edukasi',
                    terapi_selama_dirawat: 'Terapi Selama Dirawat',
                    cara_pulang: 'Cara Pulang',
                };

                return labels[field] || field;
            }

            function cpptFieldLabel(field) {
                const labels = {
                    subjektif: 'Subjektif',
                    objektif: 'Objektif',
                    asesmen: 'Asesmen',
                    plan: 'Plan',
                    instruksi: 'Instruksi',
                };

                return labels[field] || field;
            }

            function setText(id, value) {
                const element = document.getElementById(id);
                if (element) element.innerText = value || '-';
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