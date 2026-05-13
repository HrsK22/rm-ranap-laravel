<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} - RS X</title>
    
    <!-- Memuat Tailwind CSS & JS via Vite bawaan Laravel -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Memuat Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body.sidebar-open { overflow: hidden; }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 font-sans antialiased">

    <div class="flex h-screen overflow-hidden">
        
        <!-- Memanggil Komponen Sidebar -->
        <x-partials.sidebar />

        <!-- Area Konten Utama -->
        <div class="flex-1 flex flex-col w-full h-full">
            
            <!-- Memanggil Komponen Header dengan mengirim prop title -->
            <x-partials.header :title="$title ?? 'Dashboard'" />

            <!-- Main Content Area -->
            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
                <!-- Disinilah konten dari halaman spesifik akan dirender -->
                {{ $slot }}
            </main>

            <!-- Memanggil Komponen Footer -->
            <x-partials.footer />
        </div>
    </div>

    <!-- Script Master untuk Sidebar -->
    <script>
        const sidebar = document.getElementById('sidebar');
        const toggleSidebarBtn = document.getElementById('toggleSidebarBtn');
        const closeSidebarBtn = document.getElementById('closeSidebarBtn');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        const toggleSidebar = () => {
            if (window.innerWidth >= 768) {
                sidebar.classList.toggle('md:-ml-64');
            } else {
                sidebar.classList.toggle('-translate-x-full');
                sidebarOverlay.classList.toggle('hidden');
                document.body.classList.toggle('sidebar-open');
            }
        };

        const closeSidebarMobile = () => {
            if (window.innerWidth < 768) {
                sidebar.classList.add('-translate-x-full');
                sidebarOverlay.classList.add('hidden');
                document.body.classList.remove('sidebar-open');
            }
        };

        toggleSidebarBtn?.addEventListener('click', toggleSidebar);
        closeSidebarBtn?.addEventListener('click', closeSidebarMobile);
        sidebarOverlay?.addEventListener('click', closeSidebarMobile);
    </script>

    <!-- Stack khusus untuk script tambahan per halaman (seperti Chart.js) -->
    @stack('scripts')

</body>
</html>