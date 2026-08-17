{{-- Overlay sidebar pada mobile --}}
<div
    id="sidebarOverlay"
    class="fixed inset-0 z-40 hidden bg-gray-950/50 backdrop-blur-[1px] transition-opacity md:hidden"
    aria-hidden="true"
></div>

{{-- Sidebar --}}
<aside
    id="sidebar"
    class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full transform flex-col bg-deep-teal text-white shadow-xl transition-all duration-300 ease-in-out md:relative md:translate-x-0"
>
    {{-- Logo dan branding --}}
    <div class="relative flex h-20 shrink-0 items-center border-b border-white/10 px-5">
        <a href="#" class="group flex items-center gap-3">
            <div
                class="flex h-10 w-10 items-center justify-center rounded-lg border border-white/15 bg-white/10 transition-colors group-hover:bg-white/15"
            >
                <span
                    class="material-symbols-outlined text-[24px] text-white"
                    aria-hidden="true"
                >
                    health_and_safety
                </span>
            </div>

            <div>
                <p class="text-xl font-extrabold leading-none tracking-tight text-white">
                    RSX
                </p>

                <p class="mt-1 text-[10px] font-bold uppercase tracking-[0.16em] text-teal-100/50">
                    Healthcare Mgmt
                </p>
            </div>
        </a>

        {{-- Tombol tutup sidebar pada mobile --}}
        <button
            id="closeSidebarBtn"
            type="button"
            class="absolute right-4 rounded-lg p-2 text-teal-100/60 transition-colors hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white/30 md:hidden"
            aria-label="Tutup menu navigasi"
        >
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
                    d="M6 18L18 6M6 6l12 12"
                />
            </svg>
        </button>
    </div>

    {{-- Navigasi --}}
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5">

        {{-- Menu Admin --}}
        @if(Auth::user()->role === 'admin')
            <div class="pb-1">
                <p class="px-4 py-2 text-[10px] font-bold uppercase tracking-[0.16em] text-teal-100/40">
                    Utama
                </p>
            </div>

            <x-ui.nav-link
                href="{{ route('admin.dashboard') }}"
                :active="request()->is('admin/dashboard')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"
                    />
                </svg>

                <span class="text-sm">Dashboard</span>
            </x-ui.nav-link>

            <div class="pb-1 pt-4">
                <p class="px-4 py-2 text-[10px] font-bold uppercase tracking-[0.16em] text-teal-100/40">
                    Manajemen Akses
                </p>
            </div>

            <x-ui.nav-link
                href="{{ route('admin.pengguna.index') }}"
                :active="request()->is('admin/pengguna*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"
                    />
                </svg>

                <span class="text-sm">Kelola Pengguna</span>
            </x-ui.nav-link>

            <x-ui.nav-link
                href="{{ route('admin.otorisasi-wallet.index') }}"
                :active="request()->is('admin/otorisasi-wallet*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M12 11c0-1.105.895-2 2-2h5a2 2 0 012 2v6a2 2 0 01-2 2h-5a2 2 0 01-2-2v-6zm2-2V7a3 3 0 10-6 0v4m0 0H5a2 2 0 00-2 2v6a2 2 0 002 2h7"
                    />
                </svg>

                <span class="text-sm">Otorisasi Wallet</span>
            </x-ui.nav-link>

            <div class="pb-1 pt-4">
                <p class="px-4 py-2 text-[10px] font-bold uppercase tracking-[0.16em] text-teal-100/40">
                    Fasilitas RS
                </p>
            </div>

            <x-ui.nav-link
                href="{{ route('admin.kelas.index') }}"
                :active="request()->is('admin/kelas*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"
                    />
                </svg>

                <span class="text-sm">Kelas</span>
            </x-ui.nav-link>

            <x-ui.nav-link
                href="{{ route('admin.ruangan.index') }}"
                :active="request()->is('admin/ruangan*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
                    />
                </svg>

                <span class="text-sm">Ruangan</span>
            </x-ui.nav-link>

            <x-ui.nav-link
                href="{{ route('admin.kasur.index') }}"
                :active="request()->is('admin/kasur*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M3 8v10M21 8v10M3 14h18M5 10h4v4H5zM11 10h8v4h-8z"
                    />
                </svg>

                <span class="text-sm">Kasur</span>
            </x-ui.nav-link>

            <div class="pb-1 pt-4">
                <p class="px-4 py-2 text-[10px] font-bold uppercase tracking-[0.16em] text-teal-100/40">
                    Katalog Medis
                </p>
            </div>

            <x-ui.nav-link
                href="{{ route('admin.diagnosis.index') }}"
                :active="request()->is('admin/diagnosis*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M3 12h4l3-9 5 18 3-9h4"
                    />
                </svg>

                <span class="text-sm">Diagnosis (ICD-10)</span>
            </x-ui.nav-link>

            <x-ui.nav-link
                href="{{ route('admin.tindakan.index') }}"
                :active="request()->is('admin/tindakan*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"
                    />
                </svg>

                <span class="text-sm">Tindakan (ICD-9)</span>
            </x-ui.nav-link>

        {{-- Menu Admisi --}}
        @elseif(Auth::user()->role === 'admisi')
            <div class="pb-1">
                <p class="px-4 py-2 text-[10px] font-bold uppercase tracking-[0.16em] text-teal-100/40">
                    Utama
                </p>
            </div>

            <x-ui.nav-link
                href="{{ route('admisi.dashboard') }}"
                :active="request()->is('admisi/dashboard')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"
                    />
                </svg>

                <span class="text-sm">Dashboard</span>
            </x-ui.nav-link>

            <x-ui.nav-link
                href="{{ route('admisi.pasien.index') }}"
                :active="request()->is('admisi/pasien*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                    />
                </svg>

                <span class="text-sm">Data Pasien</span>
            </x-ui.nav-link>

            <x-ui.nav-link
                href="{{ route('admisi.pendaftaran.index') }}"
                :active="request()->is('admisi/pendaftaran*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M3 8v10M21 8v10M3 14h18M5 10h4v4H5zM11 10h8v4h-8z"
                    />
                </svg>

                <span class="text-sm">Pendaftaran</span>
            </x-ui.nav-link>

        {{-- Menu Perawat --}}
        @elseif(Auth::user()->role === 'perawat')
            <div class="pb-1">
                <p class="px-4 py-2 text-[10px] font-bold uppercase tracking-[0.16em] text-teal-100/40">
                    Utama
                </p>
            </div>

            <x-ui.nav-link
                href="{{ route('perawat.dashboard') }}"
                :active="request()->is('perawat/dashboard')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"
                    />
                </svg>

                <span class="text-sm">Dashboard</span>
            </x-ui.nav-link>

            <x-ui.nav-link
                href="{{ route('perawat.cppt.index') }}"
                :active="request()->is('perawat/cppt*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                    />
                </svg>

                <span class="text-sm">Kelola CPPT</span>
            </x-ui.nav-link>

        {{-- Menu Dokter --}}
        @elseif(Auth::user()->role === 'dokter')
            <div class="pb-1">
                <p class="px-4 py-2 text-[10px] font-bold uppercase tracking-[0.16em] text-teal-100/40">
                    Utama
                </p>
            </div>

            <x-ui.nav-link
                href="{{ route('dokter.dashboard') }}"
                :active="request()->is('dokter/dashboard')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"
                    />
                </svg>

                <span class="text-sm">Dashboard</span>
            </x-ui.nav-link>

            <x-ui.nav-link
                href="{{ route('dokter.cppt.index') }}"
                :active="request()->is('dokter/cppt*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                    />
                </svg>

                <span class="text-sm">Verifikasi CPPT</span>
            </x-ui.nav-link>

            <x-ui.nav-link
                href="{{ route('dokter.resume-medis.index') }}"
                :active="request()->is('dokter/resume-medis*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"
                    />
                </svg>

                <span class="text-sm">Resume Medis</span>
            </x-ui.nav-link>

            <x-ui.nav-link
                href="{{ route('dokter.verifikasi-rekam-medis.index') }}"
                :active="request()->is('dokter/verifikasi-rekam-medis*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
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

                <span class="text-sm">Verifikasi Rekam Medis</span>
            </x-ui.nav-link>

        {{-- Menu Kepala Ruangan --}}
        @elseif(Auth::user()->getRawRole() === 'Kepala Ruangan')
            <div class="pb-1">
                <p class="px-4 py-2 text-[10px] font-bold uppercase tracking-[0.16em] text-teal-100/40">
                    Utama
                </p>
            </div>

            <x-ui.nav-link
                href="{{ route('kepala-ruangan.dashboard') }}"
                :active="request()->is('kepala-ruangan/dashboard')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"
                    />
                </svg>

                <span class="text-sm">Dashboard</span>
            </x-ui.nav-link>

            <x-ui.nav-link
                href="{{ route('kepala-ruangan.verifikasi-rekam-medis.index') }}"
                :active="request()->is('kepala-ruangan/verifikasi-rekam-medis*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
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

                <span class="text-sm">Verifikasi Rekam Medis</span>
            </x-ui.nav-link>

        {{-- Menu Kepala Rekam Medis --}}
        @elseif(Auth::user()->getRawRole() === 'Kepala Rekam Medis')
            <div class="pb-1">
                <p class="px-4 py-2 text-[10px] font-bold uppercase tracking-[0.16em] text-teal-100/40">
                    Utama
                </p>
            </div>

            <x-ui.nav-link
                href="{{ route('otoritas.dashboard') }}"
                :active="request()->is('otoritas/dashboard')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"
                    />
                </svg>

                <span class="text-sm">Dashboard</span>
            </x-ui.nav-link>

            <x-ui.nav-link
                href="{{ route('otoritas.verifikasi-resume.index') }}"
                :active="request()->is('otoritas/verifikasi-resume*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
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

                <span class="text-sm">Verifikasi Rekam Medis</span>
            </x-ui.nav-link>

            <x-ui.nav-link
                href="{{ route('otoritas.arsip.index') }}"
                :active="request()->is('otoritas/arsip*')"
            >
                <svg
                    class="mr-3 h-5 w-5 shrink-0"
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

                <span class="text-sm">Arsip Rekam Medis</span>
            </x-ui.nav-link>
        @endif

        {{-- Logout --}}
        <div class="mt-5 border-t border-white/10 pt-5">
            <form action="{{ route('logout') }}" method="POST">
                @csrf

                <button
                    type="submit"
                    class="group flex w-full items-center rounded-lg px-4 py-3 text-sm text-red-200 transition-colors hover:bg-red-500/10 hover:text-red-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-300/30"
                >
                    <svg
                        class="mr-3 h-5 w-5 shrink-0"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"
                        />
                    </svg>

                    Logout
                </button>
            </form>
        </div>
    </nav>

    {{-- Profil pengguna --}}
    <div class="shrink-0 border-t border-white/10 p-4">
        <a
            href="{{ route('profile.show') }}"
            class="group flex items-center gap-3 rounded-xl px-3 py-3 transition-colors
                {{ request()->routeIs('profile.*')
                    ? 'bg-white/10'
                    : 'bg-white/5 hover:bg-white/10'
                }}"
            aria-label="Buka profil saya"
        >
            <div
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/20 text-xs font-bold uppercase text-primary-fixed-dim"
            >
                {{ substr(Auth::user()->nama_lengkap ?? 'A', 0, 1) }}
            </div>

            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-white">
                    {{ Auth::user()->nama_lengkap ?? 'User' }}
                </p>

                <p class="mt-0.5 truncate text-[11px] uppercase tracking-wide text-teal-100/40">
                    {{ Auth::user()->getRawRole() ?? 'Admin' }}
                </p>
            </div>

            <span
                class="material-symbols-outlined shrink-0 text-[18px] text-teal-100/40 transition-colors group-hover:text-white"
                aria-hidden="true"
            >
                chevron_right
            </span>
        </a>
    </div>
</aside>