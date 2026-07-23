<header class="relative z-30 shrink-0 border-b border-outline-variant/30 bg-surface-container-lowest">
    <div class="flex h-16 items-center justify-between px-4 sm:px-6 lg:px-8">

        {{-- Bagian kiri header --}}
        <div class="flex min-w-0 items-center gap-3 sm:gap-4">

            {{-- Tombol buka/tutup sidebar --}}
            <button
                id="toggleSidebarBtn"
                type="button"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                aria-label="Buka atau tutup menu navigasi"
            >
                <span
                    class="material-symbols-outlined text-[24px]"
                    aria-hidden="true"
                >
                    menu
                </span>
            </button>

            {{-- Judul halaman dinamis --}}
            <h1 class="truncate text-lg font-semibold leading-tight text-on-surface sm:text-xl">
                {{ $title ?? 'Dashboard' }}
            </h1>
        </div>

        {{-- Bagian kanan header --}}
        <div class="flex shrink-0 items-center gap-2 sm:gap-4">

            {{-- Notifikasi --}}
            <button
                type="button"
                class="relative flex h-10 w-10 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                aria-label="Notifikasi"
            >
                <span
                    class="material-symbols-outlined text-[23px]"
                    aria-hidden="true"
                >
                    notifications
                </span>

                <span
                    class="absolute right-2.5 top-2.5 h-2 w-2 rounded-full border-2 border-white bg-error"
                    aria-hidden="true"
                ></span>
            </button>
        </div>
    </div>
</header>