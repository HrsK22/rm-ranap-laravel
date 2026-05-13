<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Login' }} - RS X</title>
    <!-- Memuat Tailwind CSS & JS via Vite bawaan Laravel -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-800 font-sans antialiased flex h-screen overflow-hidden">

    <!-- Sisi Kiri: Hero Image / Branding Instansi -->
    <div class="hidden md:flex md:w-1/2 lg:w-2/3 relative bg-blue-900 items-center justify-center">
        <!-- Gambar Latar Belakang -->
        <img src="https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?ixlib=rb-1.2.1&auto=format&fit=crop&w=2000&q=80" alt="Gedung Instansi" class="absolute inset-0 w-full h-full object-cover">
        
        <!-- Overlay Gelap -->
        <div class="absolute inset-0 bg-blue-900 bg-opacity-75 mix-blend-multiply"></div>
        <div class="absolute inset-0 bg-linear-to-t from-blue-900 via-transparent to-transparent opacity-80"></div>

        <!-- Teks Informasi Instansi -->
        <div class="relative z-10 p-12 w-full max-w-3xl">
            <div class="w-16 h-16 bg-white/10 rounded-2xl flex items-center justify-center mb-8 backdrop-blur-sm border border-white/20">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                </svg>
            </div>
            
            <h2 class="text-4xl lg:text-5xl font-bold text-white mb-6 leading-tight">
                Sistem Manajemen <br>Informasi Terpadu
            </h2>
            <p class="text-lg text-blue-100 leading-relaxed max-w-xl">
                Solusi digital terpusat untuk memantau, mengelola, dan mengamankan seluruh data aktivitas instansi Anda secara efisien, transparan, dan terpercaya.
            </p>
        </div>
    </div>

    <!-- Sisi Kanan: Area Slot Dinamis (Bisa diisi Form Login, Register, dll) -->
    <div class="w-full md:w-1/2 lg:w-1/3 flex items-center justify-center bg-white shadow-[-10px_0_30px_rgba(0,0,0,0.05)] z-10 overflow-y-auto">
        <div class="w-full max-w-md p-8 sm:p-10">
            {{ $slot }}
        </div>
    </div>

</body>
</html>