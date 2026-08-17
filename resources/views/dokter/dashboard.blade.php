<x-layouts.app title="Dashboard Dokter DPJP">

    {{-- Ringkasan utama --}}
    <section
        class="mb-8 grid grid-cols-1 gap-6 sm:grid-cols-2"
        aria-label="Ringkasan tugas Dokter DPJP"
    >
        {{-- Pasien rawat inap aktif --}}
        <div
            class="flex flex-col overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-container-lowest shadow-sm transition-colors hover:border-primary/40"
        >
            <div class="flex flex-1 flex-col p-6">
                <div
                    class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 text-primary"
                    aria-hidden="true"
                >
                    <svg
                        class="h-7 w-7"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    Pasien Rawat Inap Aktif
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $totalPasien }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        pasien
                    </span>
                </div>
            </div>

            <a
                href="{{ route('dokter.cppt.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-primary transition-colors hover:bg-primary/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            >
                <span>Lihat daftar pasien saya</span>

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
                        d="M9 5l7 7-7 7"
                    />
                </svg>
            </a>
        </div>

        {{-- CPPT menunggu verifikasi --}}
        <div
            class="flex flex-col overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-container-lowest shadow-sm transition-colors hover:border-primary/40"
        >
            <div class="flex flex-1 flex-col p-6">
                <div
                    class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-amber-100 text-amber-700"
                    aria-hidden="true"
                >
                    <svg
                        class="h-7 w-7"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    CPPT Menunggu Verifikasi
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $cpptMenunggu }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        catatan
                    </span>
                </div>
            </div>

            <a
                href="{{ route('dokter.cppt.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-amber-700 transition-colors hover:bg-amber-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
            >
                <span>Lakukan verifikasi CPPT</span>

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
                        d="M9 5l7 7-7 7"
                    />
                </svg>
            </a>
        </div>

        {{-- Resume Medis perlu dibuat --}}
        <div
            class="flex flex-col overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-container-lowest shadow-sm transition-colors hover:border-primary/40"
        >
            <div class="flex flex-1 flex-col p-6">
                <div
                    class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-error-container/30 text-error"
                    aria-hidden="true"
                >
                    <svg
                        class="h-7 w-7"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    Resume Perlu Dibuat
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $resumePerluDibuat }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        pasien
                    </span>
                </div>
            </div>

            <a
                href="{{ route('dokter.resume-medis.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-error transition-colors hover:bg-error-container/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-error/30"
            >
                <span>Buat resume medis akhir</span>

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
                        d="M9 5l7 7-7 7"
                    />
                </svg>
            </a>
        </div>

        {{-- Rekam Medis perlu diverifikasi --}}
        <div
            class="flex flex-col overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-container-lowest shadow-sm transition-colors hover:border-primary/40"
        >
            <div class="flex flex-1 flex-col p-6">
                <div
                    class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 text-primary"
                    aria-hidden="true"
                >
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
                            d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    Rekam Medis Perlu Diverifikasi
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $rekamMedisPerluDiverifikasi }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        pasien
                    </span>
                </div>
            </div>

            <a
                href="{{ route('dokter.verifikasi-rekam-medis.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-primary transition-colors hover:bg-primary/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            >
                <span>Verifikasi rekam medis</span>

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
                        d="M9 5l7 7-7 7"
                    />
                </svg>
            </a>
        </div>
    </section>

    {{-- Daftar CPPT prioritas --}}
    <x-ui.card
        title="Daftar CPPT Perlu Diverifikasi"
        description="Lima catatan perkembangan terbaru dari perawat yang membutuhkan verifikasi DPJP."
        :noPadding="true"
    >
        <x-ui.table
            :headers="[
                'Waktu Pencatatan',
                'Pasien dan Ruangan',
                'Perawat',
                'Preview CPPT',
                ['label' => 'Aksi', 'classes' => 'w-24 text-center'],
            ]"
        >
            @forelse($cpptTerbaru as $cppt)
                <tr
                    class="align-top transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Waktu pencatatan --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        <p class="font-semibold text-on-surface">
                            {{ $cppt->waktu_catatan->format('d M Y') }}
                        </p>

                        <p class="mt-1 text-xs font-semibold text-primary">
                            {{ $cppt->waktu_catatan->format('H:i') }} WIB
                        </p>
                    </td>

                    {{-- Pasien dan ruangan --}}
                    <td class="whitespace-normal px-6 py-5">
                        <p class="font-medium text-on-surface">
                            {{ $cppt->pendaftaran->pasien->nama_lengkap }}
                        </p>

                        <p class="mt-1 text-xs text-on-surface-variant">
                            RM:
                            {{ $cppt->pendaftaran->pasien->no_rm }}
                        </p>

                        <p class="mt-1 text-xs text-on-surface-variant">
                            {{ $cppt->pendaftaran->kasur?->ruangan?->nama_ruangan ?? '-' }}
                            · Bed
                            {{ $cppt->pendaftaran->kasur?->nomor_kasur ?? '-' }}
                        </p>
                    </td>

                    {{-- Pembuat --}}
                    <td class="px-6 py-5">
                        <p class="text-sm font-medium text-on-surface">
                            {{ $cppt->pembuat->nama_lengkap ?? '-' }}
                        </p>

                        <p class="mt-1 text-xs uppercase tracking-wide text-on-surface-variant">
                            {{ $cppt->pembuat->role ?? 'Perawat' }}
                        </p>
                    </td>

                    {{-- Preview subjektif --}}
                    <td class="max-w-sm whitespace-normal px-6 py-5">
                        <div class="flex items-start gap-2">
                            <span
                                class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-primary/10 text-xs font-bold text-primary"
                            >
                                S
                            </span>

                            <p
                                class="line-clamp-2 text-sm leading-relaxed text-on-surface-variant"
                                title="{{ $cppt->subjektif }}"
                            >
                                {{ $cppt->subjektif ?: '(Kosong)' }}
                            </p>
                        </div>
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center">
                            <x-ui.action-button
                                href="{{ route(
                                    'dokter.cppt.show',
                                    $cppt->pendaftaran->id_pendaftaran
                                ) }}"
                                color="yellow"
                                title="Verifikasi CPPT"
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
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                    />
                                </svg>
                            </x-ui.action-button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-6 py-12 text-center">
                        <div class="flex flex-col items-center">
                            <div
                                class="flex h-12 w-12 items-center justify-center rounded-full bg-primary/10 text-primary"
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
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                    />
                                </svg>
                            </div>

                            <p class="mt-3 text-sm font-medium text-on-surface">
                                Semua CPPT sudah diverifikasi
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Belum ada catatan baru yang memerlukan verifikasi Anda.
                            </p>
                        </div>
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <div
            class="flex justify-center border-t border-outline-variant/20 bg-surface-container-low px-6 py-4"
        >
            <a
                href="{{ route('dokter.cppt.index') }}"
                class="inline-flex items-center gap-2 text-sm font-semibold text-primary transition-colors hover:text-primary-container focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            >
                <span>Buka direktori pasien saya</span>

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
                        d="M5 12h14m-6-6 6 6-6 6"
                    />
                </svg>
            </a>
        </div>
    </x-ui.card>

</x-layouts.app>