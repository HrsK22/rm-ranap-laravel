<x-layouts.app title="Dashboard Kepala Rekam Medis">

    {{-- Identitas halaman --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-on-surface">
            Dashboard Kepala Rekam Medis
        </h1>

        <p class="mt-1 text-sm text-on-surface-variant">
            Pantau Arsip Rekam Medis yang telah difinalisasi dan tercatat pada blockchain.
        </p>
    </div>

    {{-- Statistik utama --}}
    <section
        class="grid grid-cols-1 gap-6 sm:grid-cols-2"
        aria-label="Ringkasan Arsip Rekam Medis"
    >
        {{-- Total Arsip --}}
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
                    Total Arsip
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $totalArsip }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        dokumen
                    </span>
                </div>

                <p class="mt-3 text-sm leading-relaxed text-on-surface-variant">
                    Seluruh Rekam Medis yang telah berhasil difinalisasi
                    oleh Kepala Ruangan.
                </p>
            </div>

            <a
                href="{{ route('kepala-rekam-medis.arsip.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-primary transition-colors hover:bg-primary/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            >
                <span>Lihat Arsip Rekam Medis</span>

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

        {{-- Arsip Bulan Ini --}}
        <div
            class="flex flex-col overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-container-lowest shadow-sm transition-colors hover:border-primary/40"
        >
            <div class="flex flex-1 flex-col p-6">
                <div
                    class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-green-100 text-green-700"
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
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    Arsip Bulan Ini
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $arsipBulanIni }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        dokumen
                    </span>
                </div>

                <p class="mt-3 text-sm leading-relaxed text-on-surface-variant">
                    Rekam Medis yang berhasil difinalisasi dan masuk
                    ke dalam arsip pada bulan berjalan.
                </p>
            </div>

            <a
                href="{{ route('kepala-rekam-medis.arsip.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-green-700 transition-colors hover:bg-green-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-300"
            >
                <span>Lihat arsip bulan ini</span>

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

        {{-- Arsip Hari Ini --}}
        <div
            class="flex flex-col overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-container-lowest shadow-sm transition-colors hover:border-primary/40"
        >
            <div class="flex flex-1 flex-col p-6">
                <div
                    class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-violet-100 text-violet-700"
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
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    Arsip Hari Ini
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $arsipHariIni }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        dokumen
                    </span>
                </div>

                <p class="mt-3 text-sm leading-relaxed text-on-surface-variant">
                    Rekam Medis yang berhasil difinalisasi dan masuk
                    ke dalam arsip pada hari ini.
                </p>
            </div>

            <a
                href="{{ route('kepala-rekam-medis.arsip.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-violet-700 transition-colors hover:bg-violet-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-300"
            >
                <span>Lihat Arsip Rekam Medis</span>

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

        {{-- Pasien Terarsip --}}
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
                            d="M17 20h5v-2a4 4 0 00-4-4h-1M9 20H4v-2a4 4 0 014-4h1m4-4a4 4 0 100-8 4 4 0 000 8zm6 2a3 3 0 100-6"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    Pasien Terarsip
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $pasienTerarsip }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        pasien
                    </span>
                </div>

                <p class="mt-3 text-sm leading-relaxed text-on-surface-variant">
                    Jumlah pasien yang telah memiliki sedikitnya satu
                    Rekam Medis yang berhasil difinalisasi.
                </p>
            </div>

            <a
                href="{{ route('kepala-rekam-medis.arsip.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-amber-700 transition-colors hover:bg-amber-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
            >
                <span>Lihat data arsip pasien</span>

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