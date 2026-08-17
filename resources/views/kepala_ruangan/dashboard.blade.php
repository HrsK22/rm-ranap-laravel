<x-layouts.app title="Dashboard Kepala Ruangan">

    {{-- Identitas halaman --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-on-surface">
            Dashboard Kepala Ruangan
        </h1>

        <p class="mt-1 text-sm text-on-surface-variant">
            Pantau antrean dan proses finalisasi Rekam Medis.
        </p>
    </div>

    {{-- Status wallet --}}
    <div
        class="mb-8 rounded-2xl border px-5 py-4
            {{ $walletAktif
                ? 'border-green-200 bg-green-50'
                : 'border-amber-200 bg-amber-50' }}"
    >
        <div class="flex items-start gap-3">
            <div
                class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full
                    {{ $walletAktif
                        ? 'bg-green-100 text-green-700'
                        : 'bg-amber-100 text-amber-700' }}"
                aria-hidden="true"
            >
                @if($walletAktif)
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
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                        />
                    </svg>
                @else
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
                @endif
            </div>

            <div class="min-w-0">
                <p
                    class="text-sm font-semibold
                        {{ $walletAktif
                            ? 'text-green-800'
                            : 'text-amber-800' }}"
                >
                    @if($walletAktif)
                        Wallet Kepala Ruangan Aktif
                    @else
                        Wallet Kepala Ruangan Belum Aktif
                    @endif
                </p>

                @if($walletAktif)
                    <p class="mt-1 break-all font-mono text-xs text-green-700">
                        {{ $walletAddress }}
                    </p>

                    <p class="mt-2 text-sm leading-relaxed text-green-700">
                        Wallet ini digunakan untuk transaksi finalisasi Rekam Medis
                        melalui MetaMask.
                    </p>
                @else
                    <p class="mt-1 text-sm leading-relaxed text-amber-700">
                        Finalisasi blockchain belum dapat dilakukan sampai wallet
                        Kepala Ruangan telah diotorisasi oleh Admin.
                    </p>
                @endif
            </div>
        </div>
    </div>

    {{-- Statistik utama --}}
    <section
        class="grid grid-cols-1 gap-6 sm:grid-cols-2"
        aria-label="Ringkasan proses finalisasi Rekam Medis"
    >
        {{-- Antrean finalisasi --}}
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
                    Antrean Finalisasi
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $antreanFinalisasi }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        dokumen
                    </span>
                </div>

                <p class="mt-3 text-sm leading-relaxed text-on-surface-variant">
                    Rekam Medis yang telah diverifikasi DPJP dan siap
                    diverifikasi akhir oleh Kepala Ruangan.
                </p>
            </div>

            <a
                href="{{ route('kepala-ruangan.verifikasi-rekam-medis.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-amber-700 transition-colors hover:bg-amber-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
            >
                <span>Proses antrean finalisasi</span>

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

        {{-- Sedang diproses --}}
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
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    Sedang Diproses
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $sedangDiproses }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        dokumen
                    </span>
                </div>

                <p class="mt-3 text-sm leading-relaxed text-on-surface-variant">
                    Snapshot final sudah disiapkan dan sedang menunggu
                    transaksi melalui MetaMask.
                </p>
            </div>

            <a
                href="{{ route('kepala-ruangan.verifikasi-rekam-medis.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-primary transition-colors hover:bg-primary/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            >
                <span>Lihat proses finalisasi</span>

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

        {{-- Menunggu blockchain --}}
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
                            d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m10 0V5a2 2 0 00-2-2H9a2 2 0 00-2 2v2m10 0H7"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    Menunggu Blockchain
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $menungguBlockchain }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        dokumen
                    </span>
                </div>

                <p class="mt-3 text-sm leading-relaxed text-on-surface-variant">
                    Transaksi sudah dibroadcast dan menunggu konfirmasi
                    atau penyelesaian finalisasi.
                </p>
            </div>

            <a
                href="{{ route('kepala-ruangan.verifikasi-rekam-medis.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-violet-700 transition-colors hover:bg-violet-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-300"
            >
                <span>Periksa transaksi berjalan</span>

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

        {{-- Finalisasi bulan ini --}}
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
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    Finalisasi Bulan Ini
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $finalisasiBulanIni }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        dokumen
                    </span>
                </div>

                <p class="mt-3 text-sm leading-relaxed text-on-surface-variant">
                    Rekam Medis yang berhasil Anda finalisasi dan tercatat
                    pada blockchain selama bulan berjalan.
                </p>
            </div>

            <div
                class="flex items-center border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-green-700"
            >
                Finalisasi berhasil tercatat
            </div>
        </div>
    </section>

</x-layouts.app>