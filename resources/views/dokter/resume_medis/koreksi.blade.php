<x-layouts.app title="Koreksi Resume Medis">

    @php
        $pendaftaran = $pendaftaran ?? $resume->pendaftaran;
        $statusBlockchain = $pendaftaran
            ->rekamMedisBlockchain
            ?->status_blockchain;

        $selectedDiagnosesPayload = $resume->diagnosis
            ->map(fn ($diag) => [
                'id' => (string) $diag->id_diagnosis,
                'code' => $diag->kode,
                'name' => $diag->nama_diagnosis,
            ])
            ->values()
            ->toArray();

        $selectedTindakansPayload = $resume->tindakan
            ->map(fn ($tindak) => [
                'id' => (string) $tindak->id_tindakan,
                'code' => $tindak->kode,
                'name' => $tindak->nama_tindakan,
            ])
            ->values()
            ->toArray();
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
            description="Dokumen asal tetap disimpan sebagai riwayat audit setelah koreksi dibuat."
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
                        Status Blockchain:
                        <span class="font-semibold uppercase text-on-surface">
                            {{ $statusBlockchain ?? 'ACTIVE' }}
                        </span>
                    </p>
                </div>

                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        CID IPFS Resume Asal
                    </p>

                    <p class="mt-2 break-all rounded-lg border border-outline-variant/20 bg-surface-container-low px-3 py-2 font-mono text-xs text-on-surface-variant">
                        {{ $resume->cid_ipfs ?? '-' }}
                    </p>
                </div>

                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Transaction Hash Resume Asal
                    </p>

                    <p class="mt-2 break-all rounded-lg border border-outline-variant/20 bg-surface-container-low px-3 py-2 font-mono text-xs text-on-surface-variant">
                        {{ $resume->tx_hash ?? '-' }}
                    </p>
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
                            Koreksi akan membuat dokumen Resume Medis baru di
                            IPFS dan mencatat transaksi koreksi ke blockchain.
                            Resume lama tetap disimpan sebagai riwayat audit dan
                            tidak dihapus.
                        </p>

                        @if($statusBlockchain === 'pending_krm')
                            <p class="mt-2 text-sm leading-relaxed text-amber-900">
                                Karena dokumen sudah pernah divalidasi Kepala
                                Ruangan, koreksi ini akan mengembalikan status
                                validasi ke tahap aktif. Validasi Kepala Ruangan
                                perlu dilakukan kembali.
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </x-ui.card>

        {{-- Form koreksi --}}
        <x-ui.card
            title="Form Koreksi Resume Medis"
            description="Perbarui data yang perlu dikoreksi. Data Resume Medis sebelumnya tetap menjadi riwayat."
        >
            <form
                id="formKoreksiResumeMedis"
                action="{{ route('dokter.resume-medis.koreksi.store', $resume->id_resume) }}"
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
                                Perbarui informasi utama selama pasien menjalani
                                rawat inap.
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
                            >{{ old('indikasi_dirawat', $resume->indikasi_dirawat) }}</textarea>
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
                            >{{ old('diagnosa_masuk', $resume->diagnosa_masuk) }}</textarea>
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
                            >{{ old('ringkasan_riwayat_penyakit', $resume->ringkasan_riwayat_penyakit) }}</textarea>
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
                            >{{ old('pemeriksaan_fisik', $resume->pemeriksaan_fisik) }}</textarea>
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
                            >{{ old('lab_usg_ekg_ctg', $resume->lab_usg_ekg_ctg) }}</textarea>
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
                            >{{ old('alergi', $resume->alergi) }}</textarea>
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
                            >{{ old('diet', $resume->diet) }}</textarea>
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
                            >{{ old('terapi_selama_dirawat', $resume->terapi_selama_dirawat) }}</textarea>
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
                            >{{ old('instruksi_edukasi', $resume->instruksi_edukasi) }}</textarea>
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
                                required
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
                                    onclick="openSelectModal('modalDiagnosis', 'searchDiagnosis')"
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
                                    >
                                        Belum ada diagnosis yang dipilih.
                                    </p>
                                </div>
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
                                    onclick="openSelectModal('modalTindakan', 'searchTindakan')"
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
                                    >
                                        Belum ada tindakan yang dipilih.
                                    </p>
                                </div>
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
                onkeyup="filterList('searchDiagnosis', 'listDiagnosis', 'item-diagnosis', 'noResultDiagnosis')"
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
                onkeyup="filterList('searchTindakan', 'listTindakan', 'item-tindakan', 'noResultTindakan')"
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
                Memproses Koreksi Resume Medis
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
            Buka MetaMask, ganti ke akun DPJP yang benar, kemudian simpan
            koreksi Resume Medis kembali.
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

    {{-- Modal kesalahan --}}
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
            let selectedDiagnoses = [];
            let selectedTindakans = [];

            const INITIAL_DIAGNOSES =
                @json($selectedDiagnosesPayload);

            const INITIAL_TINDAKANS =
                @json($selectedTindakansPayload);

            const CONTRACT_ADDRESS =
                "{{ env('SMART_CONTRACT_ADDRESS') }}";

            const NO_REGISTRASI =
                "{{ $pendaftaran->no_registrasi }}";

            const CSRF_TOKEN = document
                .querySelector('meta[name="csrf-token"]')
                .getAttribute('content');

            const REGISTERED_WALLET =
                "{{ Auth::user()->wallet_address ? strtolower(Auth::user()->wallet_address) : '' }}";

            const RESUME_KOREKSI_PREPARE_IPFS_URL =
                "{{ route('dokter.resume-medis.koreksi.prepare-ipfs', $resume->id_resume) }}";

            const RESUME_KOREKSI_CLEANUP_IPFS_URL =
                "{{ route('dokter.resume-medis.koreksi.cleanup-ipfs', $resume->id_resume) }}";

            const RESUME_KOREKSI_STORE_URL =
                "{{ route('dokter.resume-medis.koreksi.store', $resume->id_resume) }}";

            const RESUME_INDEX_URL =
                "{{ route('dokter.resume-medis.index') }}";

            const formKoreksiResumeMedis =
                document.getElementById(
                    'formKoreksiResumeMedis'
                );

            const btnSubmitKoreksiResume =
                document.getElementById(
                    'btnSubmitKoreksiResume'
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

                openModal('modalGeneralError');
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

                    return data.abi;
                } catch (error) {
                    console.error(
                        'ABI Error:',
                        error
                    );

                    showErrorModal(
                        'Gagal memuat ABI Smart Contract. Pastikan file RekamMedis.json tersedia di public/contracts.'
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

                if (error.reason) {
                    errorMsg = error.reason;
                } else if (
                    error.info
                    && error.info.error
                    && error.info.error.message
                ) {
                    errorMsg =
                        error.info.error.message;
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

            function pastikanTransaksiBlockchainBerhasil(
                receipt
            ) {
                if (
                    !receipt
                    || Number(receipt.status) !== 1
                ) {
                    throw new Error(
                        'Transaksi blockchain gagal. Koreksi Resume Medis tidak disimpan ke database.'
                    );
                }
            }

            /**
             * Membuat payload koreksi dan mengunggah
             * CID koreksi baru ke IPFS.
             */
            async function prepareKoreksiResumeIpfs(
                walletAddress
            ) {
                const formData =
                    new FormData(
                        formKoreksiResumeMedis
                    );

                formData.append(
                    'wallet_address_dpjp',
                    walletAddress
                );

                const response = await fetch(
                    RESUME_KOREKSI_PREPARE_IPFS_URL,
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
                        || 'Gagal mengunggah koreksi Resume Medis ke IPFS.'
                    );
                }

                if (
                    !data.data
                    || !data.data.cid_ipfs
                    || !data.data.cleanup_token
                ) {
                    throw new Error(
                        'CID atau token cleanup koreksi Resume Medis tidak ditemukan. Proses tidak dilanjutkan.'
                    );
                }

                return data.data;
            }

            /**
             * Membersihkan CID koreksi baru yang masih
             * berstatus upload sementara.
             *
             * CID Resume Medis asal tidak pernah dikirim
             * ke endpoint cleanup ini.
             */
            async function cleanupPreparedKoreksiResumeIpfs(
                preparedData
            ) {
                if (
                    !preparedData
                    || !preparedData.cid_ipfs
                    || !preparedData.cleanup_token
                ) {
                    return;
                }

                const formData =
                    new FormData();

                formData.append(
                    'cid_ipfs',
                    preparedData.cid_ipfs
                );

                formData.append(
                    'cleanup_token',
                    preparedData.cleanup_token
                );

                const response = await fetch(
                    RESUME_KOREKSI_CLEANUP_IPFS_URL,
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
                        || 'Gagal membersihkan upload sementara koreksi Resume Medis dari Pinata.'
                    );
                }
            }

            /**
             * Menyimpan Resume koreksi ke MySQL setelah
             * transaksi blockchain berhasil.
             */
            async function simpanKoreksiResumeFinalKeBackend(
                payload
            ) {
                const formData =
                    new FormData(
                        formKoreksiResumeMedis
                    );

                formData.append(
                    'cid_ipfs',
                    payload.cid_ipfs
                );

                formData.append(
                    'tx_hash',
                    payload.tx_hash
                );

                formData.append(
                    'wallet_address_dpjp',
                    payload.wallet_address_dpjp
                );

                const response = await fetch(
                    RESUME_KOREKSI_STORE_URL,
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
                        || 'Gagal menyimpan koreksi Resume Medis ke database.'
                    );
                }

                return data.data;
            }

            formKoreksiResumeMedis.addEventListener(
                'submit',
                async function (event) {
                    event.preventDefault();

                    if (!window.ethereum) {
                        showErrorModal(
                            'MetaMask tidak terdeteksi di browser Anda.'
                        );

                        return;
                    }

                    btnSubmitKoreksiResume.disabled =
                        true;

                    /*
                    * Digunakan untuk menentukan apakah CID
                    * koreksi baru aman untuk di-unpin.
                    */
                    let preparedData = null;
                    let transactionSubmitted = false;
                    let blockchainConfirmed = false;
                    let blockchainFailed = false;

                    try {
                        showLoading(
                            'Menghubungkan MetaMask',
                            'Memverifikasi identitas wallet DPJP...'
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
                            btnSubmitKoreksiResume.disabled =
                                false;

                            return;
                        }

                        const abi =
                            await fetchContractABI();

                        if (!abi) {
                            btnSubmitKoreksiResume.disabled =
                                false;

                            return;
                        }

                        const contract =
                            new ethers.Contract(
                                CONTRACT_ADDRESS,
                                abi,
                                signer
                            );

                        showLoading(
                            'Langkah 1/3: Upload Koreksi Resume ke IPFS',
                            'Sistem sedang membuat CID IPFS baru untuk dokumen koreksi.'
                        );

                        preparedData =
                            await prepareKoreksiResumeIpfs(
                                walletAddress
                            );

                        const noRegistrasi =
                            preparedData.no_registrasi
                            || NO_REGISTRASI;

                        if (!noRegistrasi) {
                            throw new Error(
                                'Nomor registrasi tidak ditemukan. Transaksi blockchain tidak dapat diproses.'
                            );
                        }

                        showLoading(
                            'Langkah 2/3: Konfirmasi Blockchain',
                            'Mohon setujui transaksi koreksiResume() di MetaMask...'
                        );

                        const tx =
                            await contract.koreksiResume(
                                noRegistrasi,
                                preparedData.cid_ipfs
                            );

                        /*
                        * Transaksi telah disetujui MetaMask
                        * dan dikirim ke jaringan blockchain.
                        */
                        transactionSubmitted = true;

                        showLoading(
                            'Menunggu Konfirmasi Jaringan',
                            'Transaksi koreksi Resume Medis sedang diproses oleh blockchain...'
                        );

                        const receipt =
                            await tx.wait();

                        if (
                            !receipt
                            || Number(
                                receipt.status
                            ) !== 1
                        ) {
                            blockchainFailed = true;
                        }

                        pastikanTransaksiBlockchainBerhasil(
                            receipt
                        );

                        /*
                        * Mulai titik ini CID koreksi baru
                        * sudah tercatat pada blockchain.
                        * CID tidak boleh di-unpin walaupun
                        * penyimpanan MySQL berikutnya gagal.
                        */
                        blockchainConfirmed = true;

                        showLoading(
                            'Langkah 3/3: Simpan Koreksi ke Database',
                            'Menyimpan koreksi Resume Medis setelah transaksi blockchain dikonfirmasi...'
                        );

                        await simpanKoreksiResumeFinalKeBackend({
                            cid_ipfs:
                                preparedData.cid_ipfs,

                            tx_hash:
                                receipt.hash
                                || tx.hash,

                            wallet_address_dpjp:
                                walletAddress,
                        });

                        window.location.href =
                            RESUME_INDEX_URL;
                    } catch (error) {
                        btnSubmitKoreksiResume.disabled =
                            false;

                        /*
                        * Pada ethers, transaksi revert dapat
                        * menghasilkan error yang memiliki receipt.
                        */
                        const failedReceipt =
                            error
                            && error.receipt
                            && Number(
                                error.receipt.status
                            ) !== 1;

                        /*
                        * Cleanup hanya diizinkan ketika:
                        * - CID koreksi baru sudah dibuat;
                        * - blockchain belum berhasil;
                        * - transaksi belum dikirim, atau transaksi
                        *   telah dipastikan gagal/revert.
                        *
                        * Jika transaksi sudah dikirim tetapi status
                        * belum diketahui, CID tidak di-unpin.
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
                                    'Transaksi koreksi tidak berhasil. Sistem sedang melakukan unpin CID koreksi baru dari Pinata...'
                                );

                                await cleanupPreparedKoreksiResumeIpfs(
                                    preparedData
                                );
                            } catch (cleanupError) {
                                console.error(
                                    'Koreksi Resume IPFS Cleanup Error:',
                                    cleanupError
                                );
                            }
                        }

                        handleBlockchainError(error);
                    }
                }
            );

            function openSelectModal(
                modalId,
                searchInputId
            ) {
                const modal =
                    document.getElementById(modalId);

                const searchInput =
                    document.getElementById(
                        searchInputId
                    );

                modal.classList.remove('hidden');
                modal.classList.add('flex');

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

            function filterList(
                inputId,
                listContainerId,
                itemClassName,
                noResultId
            ) {
                const input =
                    document.getElementById(inputId);

                const filter =
                    input.value.toLowerCase();

                const ul =
                    document.getElementById(
                        listContainerId
                    );

                const li =
                    ul.getElementsByClassName(
                        itemClassName
                    );

                let hasVisibleItem = false;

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
                            .indexOf(filter) > -1
                    ) {
                        li[i].style.display =
                            'flex';

                        hasVisibleItem = true;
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
                id = String(id);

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

                if (arrayState.includes(id)) {
                    alert(
                        type + ' ini sudah dipilih.'
                    );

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
                    document.createElement('div');

                wrapper.className =
                    'flex items-center justify-between p-3 bg-white border border-gray-200 rounded-lg shadow-sm';

                wrapper.id =
                    `item_${type}_${id}`;

                wrapper.innerHTML = `
                    <div class="flex items-center">
                        <span class="inline-block px-2 py-1 text-xs font-semibold text-blue-800 bg-blue-100 rounded mr-3">
                            ${escapeHtml(code)}
                        </span>

                        <span class="text-sm text-gray-700">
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
                        onclick="removeFromList('${type}', '${escapeHtml(id)}')"
                        class="text-red-500 hover:text-red-700 focus:outline-none p-1 bg-red-50 hover:bg-red-100 rounded transition-colors"
                        title="Hapus"
                    >
                        <svg
                            class="w-4 h-4"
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

                document
                    .getElementById(containerId)
                    .appendChild(wrapper);

                const modalId =
                    type === 'Diagnosis'
                        ? 'modalDiagnosis'
                        : 'modalTindakan';

                closeModal(modalId);
            }

            function removeFromList(
                type,
                id
            ) {
                id = String(id);

                const arrayState =
                    type === 'Diagnosis'
                        ? selectedDiagnoses
                        : selectedTindakans;

                const emptyMsgId =
                    type === 'Diagnosis'
                        ? 'emptyDiagnosisMsg'
                        : 'emptyTindakanMsg';

                const index =
                    arrayState.indexOf(id);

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

                if (arrayState.length === 0) {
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

            function preloadSelectedItems() {
                INITIAL_DIAGNOSES.forEach(
                    function (item) {
                        addToList(
                            'Diagnosis',
                            item.id,
                            item.code,
                            item.name
                        );
                    }
                );

                INITIAL_TINDAKANS.forEach(
                    function (item) {
                        addToList(
                            'Tindakan',
                            item.id,
                            item.code,
                            item.name
                        );
                    }
                );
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

                    preloadSelectedItems();
                }
            );
        </script>
    @endpush
</x-layouts.app>