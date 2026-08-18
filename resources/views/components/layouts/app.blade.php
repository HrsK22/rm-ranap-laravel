<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    <title>{{ $title ?? 'Dashboard' }} - Rumah Sakit Umum Muhammadiyah Kota Cirebon</title>

    {{-- Tailwind CSS dan JavaScript melalui Vite --}}
    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    {{-- Chart.js --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body.sidebar-open {
            overflow: hidden;
        }
    </style>
</head>

<body class="bg-surface font-sans text-on-surface antialiased">
    <div class="flex h-screen overflow-hidden">

        {{-- Sidebar --}}
        <x-partials.sidebar />

        {{-- Area utama --}}
        <div class="flex h-full min-w-0 flex-1 flex-col">

            {{-- Header --}}
            <x-partials.header :title="$title ?? 'Dashboard'" />

            {{-- Konten halaman --}}
            <main
                class="flex-1 overflow-x-hidden overflow-y-auto bg-surface px-4 py-6 sm:px-6 lg:px-8 lg:py-8"
            >
                {{ $slot }}
            </main>

            {{-- Footer --}}
            <x-partials.footer />
        </div>
    </div>

    {{-- JavaScript utama untuk sidebar --}}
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

    {{-- Script tambahan dari halaman tertentu --}}
    @stack('scripts')
</body>
</html>