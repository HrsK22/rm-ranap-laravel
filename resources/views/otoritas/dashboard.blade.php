<x-layouts.app title="Dashboard Otoritas Rekam Medis">

    {{-- Identitas halaman --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-on-surface">
            Dashboard Otoritas Rekam Medis
        </h1>

        <p class="mt-1 text-sm text-on-surface-variant">
            Pantau antrean verifikasi dan status pengesahan dokumen rekam medis.
        </p>
    </div>

    {{-- Statistik utama --}}
    <section
        class="grid grid-cols-1 gap-6 md:grid-cols-2"
        aria-label="Ringkasan tugas otoritas rekam medis"
    >
        {{-- Antrean verifikasi --}}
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
                            d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    @if($role === 'Kepala Ruangan')
                        Antrean Verifikasi Kepala Ruangan
                    @else
                        Antrean Verifikasi Kepala Rekam Medis
                    @endif
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $antreanVerifikasi }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        dokumen
                    </span>
                </div>

                <p class="mt-3 text-sm leading-relaxed text-on-surface-variant">
                    @if($role === 'Kepala Ruangan')
                        Resume Medis yang menunggu pemeriksaan dan pengesahan
                        tahap Kepala Ruangan.
                    @else
                        Resume Medis yang sudah disahkan Kepala Ruangan dan
                        menunggu pengesahan akhir.
                    @endif
                </p>
            </div>

            <a
                href="{{ route('otoritas.verifikasi-resume.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-amber-700 transition-colors hover:bg-amber-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
            >
                <span>Proses antrean verifikasi</span>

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

        {{-- Dokumen terkunci --}}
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
                            d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    Dokumen Terkunci Bulan Ini
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $dokumenTerkunci }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        dokumen
                    </span>
                </div>

                <p class="mt-3 text-sm leading-relaxed text-on-surface-variant">
                    Dokumen yang telah memperoleh pengesahan Kepala Rekam Medis
                    pada bulan berjalan.
                </p>
            </div>

            <a
                href="{{ route('otoritas.verifikasi-resume.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-primary transition-colors hover:bg-primary/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            >
                <span>Lihat dokumen terverifikasi</span>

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

</x-layouts.app>