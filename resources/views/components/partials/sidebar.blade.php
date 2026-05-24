<!-- Overlay untuk Mobile -->
<div id="sidebarOverlay" class="fixed inset-0 bg-gray-900 bg-opacity-50 z-40 hidden md:hidden transition-opacity" aria-hidden="true"></div>

<!-- Sidebar -->
<aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-gray-900 text-white transform -translate-x-full md:relative md:translate-x-0 transition-all duration-300 ease-in-out flex flex-col">
    
    <!-- Logo / Branding Sidebar -->
    <div class="flex items-center justify-center h-16 bg-gray-900 border-b border-gray-800 relative">
        <a href="#" class="flex items-center gap-3 group">
            <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center group-hover:bg-blue-500 transition-colors shadow-sm">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                </svg>
            </div>
            <span class="text-xl font-bold tracking-wider text-white">RS<span class="text-blue-500">X</span></span>
        </a>

        <!-- Tombol tutup sidebar (Hanya muncul di mobile) -->
        <button id="closeSidebarBtn" class="md:hidden absolute right-4 text-gray-400 hover:text-white focus:outline-none">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>

    <!-- Navigasi Menu -->
    <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
        
        <!-- MENU KHUSUS ADMIN IT -->
        @if(Auth::user()->role === 'admin')
            <x-ui.nav-link href="{{ route('admin.dashboard') }}" :active="request()->is('admin/dashboard')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                Dashboard
            </x-ui.nav-link>

            <div class="pt-4 pb-1">
                <p class="px-4 text-xs font-semibold text-gray-400 uppercase tracking-wider">Manajemen Akses</p>
            </div>

            <x-ui.nav-link href="{{ route('admin.pengguna.index') }}" :active="request()->is('admin/pengguna*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                Kelola Pengguna
            </x-ui.nav-link>

            <div class="pt-4 pb-1">
                <p class="px-4 text-xs font-semibold text-gray-400 uppercase tracking-wider">Fasilitas RS</p>
            </div>

            <x-ui.nav-link href="{{ route('admin.kelas.index') }}" :active="request()->is('admin/kelas*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                Kelas
            </x-ui.nav-link>

            <x-ui.nav-link href="{{ route('admin.ruangan.index') }}" :active="request()->is('admin/ruangan*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                Ruangan
            </x-ui.nav-link>

            <x-ui.nav-link href="{{ route('admin.kasur.index') }}" :active="request()->is('admin/kasur*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8v10M21 8v10M3 14h18M5 10h4v4H5zM11 10h8v4h-8z"></path></svg>
                Kasur
            </x-ui.nav-link>

            <div class="pt-4 pb-1">
                <p class="px-4 text-xs font-semibold text-gray-400 uppercase tracking-wider">Katalog Medis</p>
            </div>

            <x-ui.nav-link href="{{ route('admin.diagnosis.index') }}" :active="request()->is('admin/diagnosis*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12h4l3-9 5 18 3-9h4"></path></svg>
                Diagnosis (ICD-10)
            </x-ui.nav-link>

            <x-ui.nav-link href="{{ route('admin.tindakan.index') }}" :active="request()->is('admin/tindakan*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                Tindakan (ICD-9)
            </x-ui.nav-link>

        <!-- MENU KHUSUS PETUGAS ADMISI -->
        @elseif(Auth::user()->role === 'admisi')
            <x-ui.nav-link href="{{ route('admisi.dashboard') }}" :active="request()->is('admisi/dashboard')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                Dashboard
            </x-ui.nav-link>

            <!-- Menu Baru: Data Pasien -->
            <x-ui.nav-link href="{{ route('admisi.pasien.index') }}" :active="request()->is('admisi/pasien*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                Data Pasien
            </x-ui.nav-link>

            <!-- Menu Baru: Rawat Inap -->
            <x-ui.nav-link href="{{ route('admisi.pendaftaran.index') }}" :active="request()->is('admisi/pendaftaran*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8v10M21 8v10M3 14h18M5 10h4v4H5zM11 10h8v4h-8z"></path></svg>
                Pendaftaran
            </x-ui.nav-link>

                <!-- MENU KHUSUS PERAWAT -->
        @elseif(Auth::user()->role === 'perawat')
            <x-ui.nav-link href="{{ route('perawat.dashboard') }}" :active="request()->is('perawat/dashboard')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                Dashboard
            </x-ui.nav-link>

            <x-ui.nav-link href="{{ route('perawat.cppt.index') }}" :active="request()->is('perawat/cppt*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                Kelola CPPT
            </x-ui.nav-link>

        <!-- MENU KHUSUS DOKTER DPJP -->
        @elseif(Auth::user()->role === 'dokter')
            <x-ui.nav-link href="{{ route('dokter.dashboard') }}" :active="request()->is('dokter/dashboard')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                Dashboard
            </x-ui.nav-link>
            
            <x-ui.nav-link href="{{ route('dokter.cppt.index') }}" :active="request()->is('dokter/cppt*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                CPPT Pasien
            </x-ui.nav-link>

            <x-ui.nav-link href="{{ route('dokter.resume-medis.index') }}" :active="request()->is('dokter/resume-medis*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                Resume Medis
            </x-ui.nav-link>

        <!-- MENU KHUSUS KEPALA RUANGAN & KEPALA RM (VERIFIKATOR) -->
        @elseif(Auth::user()->getRawRole() === 'Kepala Ruangan' || Auth::user()->getRawRole() === 'Kepala Rekam Medis')
            <x-ui.nav-link href="{{ route('otoritas.dashboard') }}" :active="request()->is('otoritas/dashboard')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                Dashboard
            </x-ui.nav-link>
            
            <x-ui.nav-link href="{{ route('otoritas.verifikasi-resume.index') }}" :active="request()->is('otoritas/verifikasi-resume*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                Verifikasi Rekam Medis
            </x-ui.nav-link>

            <!-- HANYA MUNCUL UNTUK KEPALA REKAM MEDIS -->
            @if(Auth::user()->getRawRole() === 'Kepala Rekam Medis')
            <x-ui.nav-link href="{{ route('otoritas.arsip.index') }}" :active="request()->is('otoritas/arsip*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                Arsip Rekam Medis
            </x-ui.nav-link>
            @endif
        @endif

        <!-- Tombol Logout Menggunakan Form POST Laravel -->
        <div class="pt-4 mt-4 border-t border-gray-800">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center px-4 py-3 rounded-lg text-red-400 hover:bg-red-500 hover:text-white transition-colors group">
                    <svg class="w-5 h-5 mr-3 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    Logout
                </button>
            </form>
        </div>
    </nav>

    <!-- Profil Singkat Sidebar Bawah (Data Dinamis dari Auth) -->
    <div class="p-4 border-t border-gray-800">
        <div class="flex items-center">
            <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-white font-bold uppercase">
                {{ substr(Auth::user()->name ?? 'A', 0, 1) }}
            </div>
            <div class="ml-3">
                <p class="text-sm font-medium text-white truncate w-40">{{ Auth::user()->nama_lengkap ?? 'User' }}</p>
                <p class="text-xs text-gray-400 uppercase">{{ Auth::user()->getRawRole()  ?? 'Admin' }}</p>
            </div>
        </div>
    </div>
</aside>