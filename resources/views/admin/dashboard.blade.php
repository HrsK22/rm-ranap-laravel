<x-layouts.app title="Dashboard Admin">

    <!-- 1. Ucapan Selamat Datang -->
    <x-ui.card>
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Selamat Datang, {{ Auth::user()->nama_lengkap }}!</h2>
            </div>
            <!-- Ilustrasi/Icon Tambahan (Sembunyi di Mobile) -->
            <div class="hidden md:block p-4 bg-blue-50 rounded-full">
                <svg class="w-12 h-12 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            </div>
        </div>
    </x-ui.card>

    <!-- 2. Grid Statistik Utama & Navigasi -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        
        <!-- Total Pengguna (Icon: Group Users) -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                </div>
                <div class="ml-4">
                    <p class="mb-1 text-sm font-medium text-gray-600">Total Pengguna</p>
                    <p class="text-2xl font-semibold text-gray-800">{{ $totalUsers }}</p>
                </div>
            </div>
            <a href="{{ route('admin.pengguna.index') }}" class="px-6 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-blue-600 transition-colors border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Lihat detail pengguna
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

        <!-- Total Kelas Ruangan (Icon: Tag/Category) -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-3 rounded-full bg-green-100 text-green-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                </div>
                <div class="ml-4">
                    <p class="mb-1 text-sm font-medium text-gray-600">Total Kelas Ruangan</p>
                    <p class="text-2xl font-semibold text-gray-800">{{ $totalKelas }}</p>
                </div>
            </div>
            <a href="{{ route('admin.kelas.index') }}" class="px-6 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-green-600 transition-colors border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Lihat detail kelas
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

        <!-- Total Ruangan (Icon: Office Building) -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                </div>
                <div class="ml-4">
                    <p class="mb-1 text-sm font-medium text-gray-600">Total Ruangan</p>
                    <p class="text-2xl font-semibold text-gray-800">{{ $totalRuangan }}</p>
                </div>
            </div>
            <a href="{{ route('admin.ruangan.index') }}" class="px-6 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-purple-600 transition-colors border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Lihat detail ruangan
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

        <!-- Total Kasur (Icon: Custom Bed) -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8v10M21 8v10M3 14h18M5 10h4v4H5zM11 10h8v4h-8z"></path></svg>
                </div>
                <div class="ml-4">
                    <p class="mb-1 text-sm font-medium text-gray-600">Total Kasur (Bed)</p>
                    <p class="text-2xl font-semibold text-gray-800">{{ $totalKasur }}</p>
                </div>
            </div>
            <a href="{{ route('admin.kasur.index') }}" class="px-6 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-yellow-600 transition-colors border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Lihat detail kasur
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

        <!-- Katalog Diagnosis (Icon: EKG/Heartbeat) -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-3 rounded-full bg-red-100 text-red-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12h4l3-9 5 18 3-9h4"></path></svg>
                </div>
                <div class="ml-4">
                    <p class="mb-1 text-sm font-medium text-gray-600">Katalog Diagnosis (ICD-10)</p>
                    <p class="text-2xl font-semibold text-gray-800">{{ $totalDiagnosis }}</p>
                </div>
            </div>
            <a href="{{ route('admin.diagnosis.index') }}" class="px-6 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-red-600 transition-colors border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Lihat katalog diagnosis
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

        <!-- Katalog Tindakan (Icon: Clipboard Check) -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col">
            <div class="p-6 flex items-center flex-1">
                <div class="p-3 rounded-full bg-indigo-100 text-indigo-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                </div>
                <div class="ml-4">
                    <p class="mb-1 text-sm font-medium text-gray-600">Katalog Tindakan (ICD-9)</p>
                    <p class="text-2xl font-semibold text-gray-800">{{ $totalTindakan }}</p>
                </div>
            </div>
            <a href="{{ route('admin.tindakan.index') }}" class="px-6 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-indigo-600 transition-colors border-t border-gray-100 flex justify-between items-center rounded-b-lg">
                Lihat katalog tindakan
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

    </div>

</x-layouts.app>