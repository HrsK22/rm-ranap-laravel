<x-layouts.app title="Koreksi Resume Medis">

    @php
        $pendaftaran =
            $pendaftaran
            ?? $resume->pendaftaran;

        /*
        |--------------------------------------------------------------------------
        | Diagnosis yang dipilih
        |--------------------------------------------------------------------------
        |
        | Jika form sebelumnya gagal divalidasi, gunakan old input.
        | Jika tidak, gunakan diagnosis dari Resume aktif.
        */
        $selectedDiagnosisIds = collect(
            old(
                'diagnosis_ids',
                $resume
                    ->diagnosis
                    ->pluck('id_diagnosis')
                    ->all()
            )
        )
            ->map(
                fn ($id) => (string) $id
            )
            ->unique()
            ->values();

        $selectedDiagnosisModels =
            $diagnoses->filter(
                fn ($diagnosis) =>
                    $selectedDiagnosisIds->contains(
                        (string) $diagnosis->id_diagnosis
                    )
            );

        /*
        |--------------------------------------------------------------------------
        | Tindakan yang dipilih
        |--------------------------------------------------------------------------
        */
        $selectedTindakanIds = collect(
            old(
                'tindakan_ids',
                $resume
                    ->tindakan
                    ->pluck('id_tindakan')
                    ->all()
            )
        )
            ->map(
                fn ($id) => (string) $id
            )
            ->unique()
            ->values();

        $selectedTindakanModels =
            $tindakans->filter(
                fn ($tindakan) =>
                    $selectedTindakanIds->contains(
                        (string) $tindakan->id_tindakan
                    )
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

    <div class="w-full space-y-6">

        {{-- Informasi Resume asal --}}
        <x-ui.card
            title="Informasi Resume Medis Asal"
            description="Versi sebelumnya tetap disimpan sebagai riwayat setelah koreksi dibuat."
        >
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Pasien
                    </p>

                    <p class="mt-1 font-semibold text-on-surface">
                        {{ $pendaftaran->pasien->nama_lengkap ?? '-' }}
                    </p>

                    <p class="mt-1 text-xs text-on-surface-variant">
                        No. RM:
                        <span class="font-medium text-on-surface">
                            {{ $pendaftaran->pasien->no_rm ?? '-' }}
                        </span>
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Nomor Registrasi
                    </p>

                    <p class="mt-1 font-mono font-semibold text-on-surface">
                        {{ $pendaftaran->no_registrasi }}
                    </p>

                    <p class="mt-1 text-xs text-on-surface-variant">
                        Status Perawatan:
                        <span class="font-semibold text-on-surface">
                            {{ $pendaftaran->status_perawatan }}
                        </span>
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Versi Resume
                    </p>

                    <p class="mt-2 text-sm font-semibold text-on-surface">
                        Versi {{ $resume->versi }}
                    </p>

                    <p class="mt-1 text-xs text-on-surface-variant">
                        {{ $resume->is_active
                            ? 'Versi aktif'
                            : 'Versi tidak aktif' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Jenis Resume
                    </p>

                    <p class="mt-2 text-sm font-semibold text-on-surface">
                        {{ $resume->is_koreksi
                            ? 'Resume Koreksi'
                            : 'Resume Awal' }}
                    </p>

                    @if($resume->resumeAsal)
                        <p class="mt-1 text-xs text-on-surface-variant">
                            Koreksi dari Versi
                            {{ $resume->resumeAsal->versi }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4">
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
                                d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"
                            />
                        </svg>
                    </div>

                    <div>
                        <p class="text-sm font-semibold text-amber-900">
                            Informasi proses koreksi
                        </p>

                        <p class="mt-1 text-sm leading-relaxed text-amber-900">
                            Koreksi akan membuat versi Resume Medis baru.
                            Versi saat ini tetap disimpan sebagai riwayat,
                            tetapi tidak lagi menjadi versi aktif.
                        </p>

                        <p class="mt-2 text-sm leading-relaxed text-amber-900">
                            Jika rekam medis sebelumnya sudah diverifikasi
                            secara keseluruhan oleh DPJP, koreksi Resume akan
                            membatalkan verifikasi tersebut sehingga
                            verifikasi keseluruhan harus dilakukan kembali.
                        </p>
                    </div>
                </div>
            </div>
        </x-ui.card>

        {{-- Form koreksi --}}
        <x-ui.card
            title="Form Koreksi Resume Medis"
            description="Perbarui data yang perlu dikoreksi. Versi sebelumnya tetap menjadi riwayat."
        >
            <form
                id="formKoreksiResumeMedis"
                action="{{ route(
                    'dokter.resume-medis.koreksi.store',
                    $resume->id_resume
                ) }}"
                method="POST"
                class="space-y-10"
            >
                @csrf

                {{-- Ringkasan perawatan --}}
                <section>
                    <div class="mb-6 flex items-center gap-3">
                        <div
                            class="h-6 w-1 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></div>

                        <div class="shrink-0">
                            <h2 class="text-base font-semibold text-on-surface">
                                Ringkasan Perawatan
                            </h2>

                            <p class="mt-0.5 text-sm text-on-surface-variant">
                                Perbarui informasi utama selama pasien
                                menjalani rawat inap.
                            </p>
                        </div>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label
                                for="indikasi_dirawat"
                                class="mb-2 block text-sm font-medium text-on-surface"
                            >
                                Indikasi Dirawat
                            </label>

                            <textarea
                                id="indikasi_dirawat"
                                name="indikasi_dirawat"
                                rows="3"
                                class="block w-full resize-y rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2.5 text-sm text-on-surface outline-none transition placeholder:text-outline/60 focus:border-primary focus:ring-2 focus:ring-primary/20"
                            >{{ old(
                                'indikasi_dirawat',
                                $resume->indikasi_dirawat
                            ) }}</textarea>

                            @error('indikasi_dirawat')
                                <p class="mt-1 text-xs text-error">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label
                                for="diagnosa_masuk"
                                class="mb-2 block text-sm font-medium text-on-surface"
                            >
                                Diagnosa Masuk
                            </label>

                            <textarea
                                id="diagnosa_masuk"
                                name="diagnosa_masuk"
                                rows="3"
                                class="block w-full resize-y rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2.5 text-sm text-on-surface outline-none transition placeholder:text-outline/60 focus:border-primary focus:ring-2 focus:ring-primary/20"
                            >{{ old(
                                'diagnosa_masuk',
                                $resume->diagnosa_masuk
                            ) }}</textarea>

                            @error('diagnosa_masuk')
                                <p class="mt-1 text-xs text-error">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label
                                for="ringkasan_riwayat_penyakit"
                                class="mb-2 block text-sm font-medium text-on-surface"
                            >
                                Ringkasan Riwayat Penyakit
                            </label>

                            <textarea
                                id="ringkasan_riwayat_penyakit"
                                name="ringkasan_riwayat_penyakit"
                                rows="4"
                                class="block w-full resize-y rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2.5 text-sm text-on-surface outline-none transition placeholder:text-outline/60 focus:border-primary focus:ring-2 focus:ring-primary/20"
                            >{{ old(
                                'ringkasan_riwayat_penyakit',
                                $resume->ringkasan_riwayat_penyakit
                            ) }}</textarea>

                            @error('ringkasan_riwayat_penyakit')
                                <p class="mt-1 text-xs text-error">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label
                                for="pemeriksaan_fisik"
                                class="mb-2 block text-sm font-medium text-on-surface"
                            >
                                Pemeriksaan Fisik
                            </label>

                            <textarea
                                id="pemeriksaan_fisik"
                                name="pemeriksaan_fisik"
                                rows="4"
                                class="block w-full resize-y rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2.5 text-sm text-on-surface outline-none transition placeholder:text-outline/60 focus:border-primary focus:ring-2 focus:ring-primary/20"
                            >{{ old(
                                'pemeriksaan_fisik',
                                $resume->pemeriksaan_fisik
                            ) }}</textarea>

                            @error('pemeriksaan_fisik')
                                <p class="mt-1 text-xs text-error">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label
                                for="lab_usg_ekg_ctg"
                                class="mb-2 block text-sm font-medium text-on-surface"
                            >
                                Hasil Lab / USG / EKG
                            </label>

                            <textarea
                                id="lab_usg_ekg_ctg"
                                name="lab_usg_ekg_ctg"
                                rows="3"
                                class="block w-full resize-y rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2.5 text-sm text-on-surface outline-none transition placeholder:text-outline/60 focus:border-primary focus:ring-2 focus:ring-primary/20"
                            >{{ old(
                                'lab_usg_ekg_ctg',
                                $resume->lab_usg_ekg_ctg
                            ) }}</textarea>

                            @error('lab_usg_ekg_ctg')
                                <p class="mt-1 text-xs text-error">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label
                                for="alergi"
                                class="mb-2 block text-sm font-medium text-on-surface"
                            >
                                Riwayat Alergi
                            </label>

                            <textarea
                                id="alergi"
                                name="alergi"
                                rows="3"
                                class="block w-full resize-y rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2.5 text-sm text-on-surface outline-none transition placeholder:text-outline/60 focus:border-primary focus:ring-2 focus:ring-primary/20"
                            >{{ old(
                                'alergi',
                                $resume->alergi
                            ) }}</textarea>

                            @error('alergi')
                                <p class="mt-1 text-xs text-error">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label
                                for="diet"
                                class="mb-2 block text-sm font-medium text-on-surface"
                            >
                                Diet / Nutrisi
                            </label>

                            <textarea
                                id="diet"
                                name="diet"
                                rows="3"
                                class="block w-full resize-y rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2.5 text-sm text-on-surface outline-none transition placeholder:text-outline/60 focus:border-primary focus:ring-2 focus:ring-primary/20"
                            >{{ old(
                                'diet',
                                $resume->diet
                            ) }}</textarea>

                            @error('diet')
                                <p class="mt-1 text-xs text-error">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label
                                for="terapi_selama_dirawat"
                                class="mb-2 block text-sm font-medium text-on-surface"
                            >
                                Terapi Selama Dirawat
                            </label>

                            <textarea
                                id="terapi_selama_dirawat"
                                name="terapi_selama_dirawat"
                                rows="3"
                                class="block w-full resize-y rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2.5 text-sm text-on-surface outline-none transition placeholder:text-outline/60 focus:border-primary focus:ring-2 focus:ring-primary/20"
                            >{{ old(
                                'terapi_selama_dirawat',
                                $resume->terapi_selama_dirawat
                            ) }}</textarea>

                            @error('terapi_selama_dirawat')
                                <p class="mt-1 text-xs text-error">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                    </div>
                </section>

                {{-- Informasi kepulangan --}}
                <section>
                    <div class="mb-6 flex items-center gap-3">
                        <div
                            class="h-6 w-1 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></div>

                        <div class="shrink-0">
                            <h2 class="text-base font-semibold text-on-surface">
                                Informasi Kepulangan
                            </h2>

                            <p class="mt-0.5 text-sm text-on-surface-variant">
                                Perbarui edukasi dan kondisi pasien saat
                                meninggalkan rumah sakit.
                            </p>
                        </div>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6">
                        <div>
                            <label
                                for="instruksi_edukasi"
                                class="mb-2 block text-sm font-medium text-on-surface"
                            >
                                Instruksi / Edukasi Saat Pulang
                            </label>

                            <textarea
                                id="instruksi_edukasi"
                                name="instruksi_edukasi"
                                rows="3"
                                class="block w-full resize-y rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2.5 text-sm text-on-surface outline-none transition placeholder:text-outline/60 focus:border-primary focus:ring-2 focus:ring-primary/20"
                            >{{ old(
                                'instruksi_edukasi',
                                $resume->instruksi_edukasi
                            ) }}</textarea>

                            @error('instruksi_edukasi')
                                <p class="mt-1 text-xs text-error">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div class="w-full">
                            <label
                                for="cara_pulang"
                                class="mb-2 block text-sm font-medium text-on-surface"
                            >
                                Cara Pulang
                            </label>

                            <select
                                id="cara_pulang"
                                name="cara_pulang"
                                class="block w-full rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2.5 text-sm text-on-surface outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                            >
                                <option value="">
                                    -- Pilih Cara Pulang --
                                </option>

                                @foreach([
                                    'Sembuh',
                                    'Membaik',
                                    'Pulang atas permintaan sendiri',
                                    'Pindah rumah sakit',
                                    'Meninggal'
                                ] as $cara)
                                    <option
                                        value="{{ $cara }}"
                                        @selected(
                                            old(
                                                'cara_pulang',
                                                $resume->cara_pulang
                                            ) === $cara
                                        )
                                    >
                                        {{ $cara }}
                                    </option>
                                @endforeach
                            </select>

                            @error('cara_pulang')
                                <p class="mt-1 text-xs text-error">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                    </div>
                </section>

                {{-- Diagnosis dan tindakan --}}
                <section>
                    <div class="mb-6 flex items-center gap-3">
                        <div
                            class="h-6 w-1 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></div>

                        <div class="shrink-0">
                            <h2 class="text-base font-semibold text-on-surface">
                                Diagnosis dan Tindakan
                            </h2>

                            <p class="mt-0.5 text-sm text-on-surface-variant">
                                Perbarui diagnosis akhir ICD-10 dan tindakan
                                medis ICD-9 yang sesuai.
                            </p>
                        </div>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                        {{-- Diagnosis akhir --}}
                        <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-on-surface">
                                        Diagnosis Akhir
                                    </h3>

                                    <p class="mt-1 text-xs text-on-surface-variant">
                                        Klasifikasi diagnosis berdasarkan
                                        ICD-10.
                                    </p>
                                </div>

                                <x-ui.button
                                    type="button"
                                    variant="secondary"
                                    onclick="openSelectModal(
                                        'modalDiagnosis',
                                        'searchDiagnosis'
                                    )"
                                    class="w-full px-3 py-2 text-xs sm:w-auto"
                                >
                                    <svg
                                        class="mr-1.5 h-4 w-4"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 4v16m8-8H4"
                                        />
                                    </svg>

                                    Tambah Diagnosis
                                </x-ui.button>
                            </div>

                            <div class="mt-4 rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-4">
                                <div
                                    id="selectedDiagnosisContainer"
                                    class="space-y-2"
                                >
                                    <p
                                        id="emptyDiagnosisMsg"
                                        class="text-sm italic text-on-surface-variant"
                                        @if($selectedDiagnosisIds->isNotEmpty())
                                            style="display: none;"
                                        @endif
                                    >
                                        Belum ada diagnosis yang dipilih.
                                    </p>

                                    @foreach($selectedDiagnosisModels as $diagnosis)
                                        <div
                                            id="item_Diagnosis_{{ $diagnosis->id_diagnosis }}"
                                            class="flex items-center justify-between rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3"
                                        >
                                            <div class="flex min-w-0 items-center">
                                                <span class="mr-3 inline-block rounded bg-primary/10 px-2 py-1 text-xs font-semibold text-primary">
                                                    {{ $diagnosis->kode }}
                                                </span>

                                                <span class="text-sm text-on-surface-variant">
                                                    {{ $diagnosis->nama_diagnosis }}
                                                </span>
                                            </div>

                                            <input
                                                type="hidden"
                                                name="diagnosis_ids[]"
                                                value="{{ $diagnosis->id_diagnosis }}"
                                            >

                                            <button
                                                type="button"
                                                onclick="removeFromList(
                                                    'Diagnosis',
                                                    '{{ $diagnosis->id_diagnosis }}'
                                                )"
                                                class="ml-3 rounded p-1 text-error transition-colors hover:bg-error-container/30"
                                                title="Hapus"
                                            >
                                                <svg
                                                    class="h-4 w-4"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                                    />
                                                </svg>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>

                                @error('diagnosis_ids')
                                    <p class="mt-2 text-xs text-error">
                                        {{ $message }}
                                    </p>
                                @enderror

                                @error('diagnosis_ids.*')
                                    <p class="mt-2 text-xs text-error">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </div>

                        {{-- Tindakan medis --}}
                        <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-on-surface">
                                        Tindakan Medis
                                    </h3>

                                    <p class="mt-1 text-xs text-on-surface-variant">
                                        Klasifikasi tindakan berdasarkan
                                        ICD-9.
                                    </p>
                                </div>

                                <x-ui.button
                                    type="button"
                                    variant="secondary"
                                    onclick="openSelectModal(
                                        'modalTindakan',
                                        'searchTindakan'
                                    )"
                                    class="w-full px-3 py-2 text-xs sm:w-auto"
                                >
                                    <svg
                                        class="mr-1.5 h-4 w-4"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 4v16m8-8H4"
                                        />
                                    </svg>

                                    Tambah Tindakan
                                </x-ui.button>
                            </div>

                            <div class="mt-4 rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-4">
                                <div
                                    id="selectedTindakanContainer"
                                    class="space-y-2"
                                >
                                    <p
                                        id="emptyTindakanMsg"
                                        class="text-sm italic text-on-surface-variant"
                                        @if($selectedTindakanIds->isNotEmpty())
                                            style="display: none;"
                                        @endif
                                    >
                                        Belum ada tindakan yang dipilih.
                                    </p>

                                    @foreach($selectedTindakanModels as $tindakan)
                                        <div
                                            id="item_Tindakan_{{ $tindakan->id_tindakan }}"
                                            class="flex items-center justify-between rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3"
                                        >
                                            <div class="flex min-w-0 items-center">
                                                <span class="mr-3 inline-block rounded bg-primary/10 px-2 py-1 text-xs font-semibold text-primary">
                                                    {{ $tindakan->kode }}
                                                </span>

                                                <span class="text-sm text-on-surface-variant">
                                                    {{ $tindakan->nama_tindakan }}
                                                </span>
                                            </div>

                                            <input
                                                type="hidden"
                                                name="tindakan_ids[]"
                                                value="{{ $tindakan->id_tindakan }}"
                                            >

                                            <button
                                                type="button"
                                                onclick="removeFromList(
                                                    'Tindakan',
                                                    '{{ $tindakan->id_tindakan }}'
                                                )"
                                                class="ml-3 rounded p-1 text-error transition-colors hover:bg-error-container/30"
                                                title="Hapus"
                                            >
                                                <svg
                                                    class="h-4 w-4"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                                    />
                                                </svg>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>

                                @error('tindakan_ids')
                                    <p class="mt-2 text-xs text-error">
                                        {{ $message }}
                                    </p>
                                @enderror

                                @error('tindakan_ids.*')
                                    <p class="mt-2 text-xs text-error">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Tombol aksi --}}
                <div class="flex flex-col-reverse gap-3 border-t border-outline-variant/20 pt-6 sm:flex-row sm:items-center sm:justify-end">
                    <x-ui.button
                        as="a"
                        href="{{ route('dokter.resume-medis.index') }}"
                        variant="secondary"
                        class="w-full sm:w-auto"
                    >
                        Batal
                    </x-ui.button>

                    <x-ui.button
                        type="submit"
                        variant="primary"
                        id="btnSubmitKoreksiResume"
                        class="w-full sm:w-auto"
                    >
                        Simpan Koreksi Resume
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

    {{-- Modal diagnosis --}}
    <x-ui.modal
        id="modalDiagnosis"
        title="Pilih Diagnosis (ICD-10)"
    >
        <div class="relative mb-4">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-outline">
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
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                    />
                </svg>
            </div>

            <input
                type="text"
                id="searchDiagnosis"
                onkeyup="filterList(
                    'searchDiagnosis',
                    'listDiagnosis',
                    'item-diagnosis',
                    'noResultDiagnosis'
                )"
                placeholder="Ketik kode atau nama diagnosis..."
                class="w-full rounded-lg border border-outline-variant bg-surface-container-lowest py-3 pl-11 pr-4 text-sm text-on-surface outline-none transition placeholder:text-outline/60 focus:border-primary focus:ring-2 focus:ring-primary/20"
            >
        </div>

        <div class="overflow-hidden rounded-lg border border-outline-variant/20">
            <ul
                id="listDiagnosis"
                class="max-h-72 divide-y divide-outline-variant/20 overflow-y-auto bg-surface-container-lowest"
            >
                @forelse($diagnoses as $diag)
                    <li
                        class="item-diagnosis select-diagnosis-item flex cursor-pointer items-center justify-between p-3 transition-colors hover:bg-primary/5"
                        data-id="{{ $diag->id_diagnosis }}"
                        data-code="{{ $diag->kode }}"
                        data-name="{{ $diag->nama_diagnosis }}"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-on-surface">
                                {{ $diag->kode }}
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                {{ $diag->nama_diagnosis }}
                            </p>
                        </div>
                    </li>
                @empty
                    <li class="p-8 text-center">
                        <p class="text-sm font-medium text-on-surface">
                            Diagnosis belum tersedia
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            Belum ada data diagnosis pada master data.
                        </p>
                    </li>
                @endforelse

                <li
                    id="noResultDiagnosis"
                    class="hidden p-8 text-center"
                >
                    <p class="text-sm font-medium text-on-surface">
                        Diagnosis tidak ditemukan
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        Gunakan kode atau nama diagnosis yang berbeda.
                    </p>
                </li>
            </ul>
        </div>
    </x-ui.modal>

    {{-- Modal tindakan --}}
    <x-ui.modal
        id="modalTindakan"
        title="Pilih Tindakan (ICD-9)"
    >
        <div class="relative mb-4">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-outline">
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
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                    />
                </svg>
            </div>

            <input
                type="text"
                id="searchTindakan"
                onkeyup="filterList(
                    'searchTindakan',
                    'listTindakan',
                    'item-tindakan',
                    'noResultTindakan'
                )"
                placeholder="Ketik kode atau nama tindakan..."
                class="w-full rounded-lg border border-outline-variant bg-surface-container-lowest py-3 pl-11 pr-4 text-sm text-on-surface outline-none transition placeholder:text-outline/60 focus:border-primary focus:ring-2 focus:ring-primary/20"
            >
        </div>

        <div class="overflow-hidden rounded-lg border border-outline-variant/20">
            <ul
                id="listTindakan"
                class="max-h-72 divide-y divide-outline-variant/20 overflow-y-auto bg-surface-container-lowest"
            >
                @forelse($tindakans as $tindak)
                    <li
                        class="item-tindakan select-tindakan-item flex cursor-pointer items-center justify-between p-3 transition-colors hover:bg-primary/5"
                        data-id="{{ $tindak->id_tindakan }}"
                        data-code="{{ $tindak->kode }}"
                        data-name="{{ $tindak->nama_tindakan }}"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-on-surface">
                                {{ $tindak->kode }}
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                {{ $tindak->nama_tindakan }}
                            </p>
                        </div>
                    </li>
                @empty
                    <li class="p-8 text-center">
                        <p class="text-sm font-medium text-on-surface">
                            Tindakan belum tersedia
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            Belum ada data tindakan pada master data.
                        </p>
                    </li>
                @endforelse

                <li
                    id="noResultTindakan"
                    class="hidden p-8 text-center"
                >
                    <p class="text-sm font-medium text-on-surface">
                        Tindakan tidak ditemukan
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        Gunakan kode atau nama tindakan yang berbeda.
                    </p>
                </li>
            </ul>
        </div>
    </x-ui.modal>

    @push('scripts')
        <script>
            let selectedDiagnoses =
                @json($selectedDiagnosisIds->values());

            let selectedTindakans =
                @json($selectedTindakanIds->values());

            function openSelectModal(
                modalId,
                searchInputId
            ) {
                const modal =
                    document.getElementById(
                        modalId
                    );

                const searchInput =
                    document.getElementById(
                        searchInputId
                    );

                if (!modal || !searchInput) {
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

                searchInput.value = '';

                searchInput.dispatchEvent(
                    new Event('keyup')
                );

                setTimeout(
                    () => searchInput.focus(),
                    100
                );
            }

            function closeModal(id) {
                const modal =
                    document.getElementById(
                        id
                    );

                if (!modal) {
                    return;
                }

                modal.classList.remove(
                    'flex'
                );

                modal.classList.add(
                    'hidden'
                );

                document.body.style.overflow =
                    '';
            }

            function filterList(
                inputId,
                listContainerId,
                itemClassName,
                noResultId
            ) {
                const input =
                    document.getElementById(
                        inputId
                    );

                const ul =
                    document.getElementById(
                        listContainerId
                    );

                if (!input || !ul) {
                    return;
                }

                const filter =
                    input.value.toLowerCase();

                const li =
                    ul.getElementsByClassName(
                        itemClassName
                    );

                let hasVisibleItem =
                    false;

                for (
                    let i = 0;
                    i < li.length;
                    i++
                ) {
                    const txtValue =
                        li[i].textContent
                        || li[i].innerText;

                    if (
                        txtValue
                            .toLowerCase()
                            .includes(filter)
                    ) {
                        li[i].style.display =
                            'flex';

                        hasVisibleItem =
                            true;

                    } else {
                        li[i].style.display =
                            'none';
                    }
                }

                const noResultEl =
                    document.getElementById(
                        noResultId
                    );

                if (noResultEl) {
                    noResultEl.style.display =
                        hasVisibleItem
                            ? 'none'
                            : 'block';
                }
            }

            function addToList(
                type,
                id,
                code,
                name
            ) {
                id =
                    String(id);

                const arrayState =
                    type === 'Diagnosis'
                        ? selectedDiagnoses
                        : selectedTindakans;

                const containerId =
                    type === 'Diagnosis'
                        ? 'selectedDiagnosisContainer'
                        : 'selectedTindakanContainer';

                const emptyMsgId =
                    type === 'Diagnosis'
                        ? 'emptyDiagnosisMsg'
                        : 'emptyTindakanMsg';

                const inputName =
                    type === 'Diagnosis'
                        ? 'diagnosis_ids[]'
                        : 'tindakan_ids[]';

                if (
                    arrayState.includes(id)
                ) {
                    return;
                }

                arrayState.push(id);

                const emptyMsg =
                    document.getElementById(
                        emptyMsgId
                    );

                if (emptyMsg) {
                    emptyMsg.style.display =
                        'none';
                }

                const wrapper =
                    document.createElement(
                        'div'
                    );

                wrapper.className =
                    'flex items-center justify-between rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3';

                wrapper.id =
                    `item_${type}_${id}`;

                wrapper.innerHTML = `
                    <div class="flex min-w-0 items-center">
                        <span class="mr-3 inline-block rounded bg-primary/10 px-2 py-1 text-xs font-semibold text-primary">
                            ${escapeHtml(code)}
                        </span>

                        <span class="text-sm text-on-surface-variant">
                            ${escapeHtml(name)}
                        </span>
                    </div>

                    <input
                        type="hidden"
                        name="${inputName}"
                        value="${escapeHtml(id)}"
                    >

                    <button
                        type="button"
                        onclick="removeFromList(
                            '${type}',
                            '${escapeHtml(id)}'
                        )"
                        class="ml-3 rounded p-1 text-error transition-colors hover:bg-error-container/30"
                        title="Hapus"
                    >
                        <svg
                            class="h-4 w-4"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                            ></path>
                        </svg>
                    </button>
                `;

                const container =
                    document.getElementById(
                        containerId
                    );

                if (container) {
                    container.appendChild(
                        wrapper
                    );
                }

                closeModal(
                    type === 'Diagnosis'
                        ? 'modalDiagnosis'
                        : 'modalTindakan'
                );
            }

            function removeFromList(
                type,
                id
            ) {
                id =
                    String(id);

                const arrayState =
                    type === 'Diagnosis'
                        ? selectedDiagnoses
                        : selectedTindakans;

                const emptyMsgId =
                    type === 'Diagnosis'
                        ? 'emptyDiagnosisMsg'
                        : 'emptyTindakanMsg';

                const index =
                    arrayState.indexOf(
                        id
                    );

                if (index > -1) {
                    arrayState.splice(
                        index,
                        1
                    );
                }

                const elementToRemove =
                    document.getElementById(
                        `item_${type}_${id}`
                    );

                if (elementToRemove) {
                    elementToRemove.remove();
                }

                if (
                    arrayState.length === 0
                ) {
                    const emptyMsg =
                        document.getElementById(
                            emptyMsgId
                        );

                    if (emptyMsg) {
                        emptyMsg.style.display =
                            'block';
                    }
                }
            }

            function escapeHtml(value) {
                return String(value)
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }

            document.addEventListener(
                'DOMContentLoaded',
                function () {
                    document
                        .querySelectorAll(
                            '.select-diagnosis-item'
                        )
                        .forEach(
                            function (item) {
                                item.addEventListener(
                                    'click',
                                    function () {
                                        addToList(
                                            'Diagnosis',
                                            this.dataset.id,
                                            this.dataset.code,
                                            this.dataset.name
                                        );
                                    }
                                );
                            }
                        );

                    document
                        .querySelectorAll(
                            '.select-tindakan-item'
                        )
                        .forEach(
                            function (item) {
                                item.addEventListener(
                                    'click',
                                    function () {
                                        addToList(
                                            'Tindakan',
                                            this.dataset.id,
                                            this.dataset.code,
                                            this.dataset.name
                                        );
                                    }
                                );
                            }
                        );

                    /*
                     * Mencegah klik ganda saat koreksi
                     * sedang dikirim ke server.
                     */
                    const form =
                        document.getElementById(
                            'formKoreksiResumeMedis'
                        );

                    const submitButton =
                        document.getElementById(
                            'btnSubmitKoreksiResume'
                        );

                    if (
                        form
                        && submitButton
                    ) {
                        form.addEventListener(
                            'submit',
                            function () {
                                submitButton.disabled =
                                    true;
                            }
                        );
                    }
                }
            );
        </script>
    @endpush
</x-layouts.app>