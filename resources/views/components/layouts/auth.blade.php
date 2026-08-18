<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>{{ $title ?? 'Login' }} - Rumah Sakit Umum Muhammadiyah Kota Cirebon</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
</head>

<body class="min-h-app overflow-x-hidden bg-surface font-sans text-on-surface antialiased">
    <main class="flex min-h-app">

        {{-- Panel kiri: identitas sistem --}}
        <section
            class="relative hidden min-h-app overflow-hidden lg:flex lg:w-3/5 lg:shrink-0"
            aria-label="Informasi sistem"
        >
            {{-- Gambar latar belakang --}}
            <img
                src="{{ asset('assets/images/bg-login-rsumc.webp') }}"
                alt="Rumah Sakit Umum Muhammadiyah Kota Cirebon"
                class="absolute inset-0 h-full w-full object-cover object-center"
            >

            {{-- Overlay teal --}}
            <div
                class="auth-hero-gradient absolute inset-0 opacity-60"
                aria-hidden="true"
            ></div>

            {{-- Konten panel --}}
            <div
                class="relative z-10 flex w-full flex-col justify-center px-10 py-12 text-on-primary-container xl:px-14 2xl:px-16"
            >
                <div
                    class="mb-6 flex h-20 w-20 items-center justify-center rounded-xl border border-white/20 bg-white/10 p-2 backdrop-blur-md"
                >
                    <img
                        src="{{ asset('assets/images/logo-rsumc.png') }}"
                        alt="Logo Rumah Sakit Umum Muhammadiyah Kota Cirebon"
                        class="h-full w-full object-contain"
                    >
                </div>

                <h1
                    class="max-w-xl text-4xl font-bold leading-[1.2] tracking-[-0.02em] text-white xl:text-5xl"
                >
                    Sistem Hybrid Rekam Medis Rawat Inap
                </h1>

                <p
                    class="mt-4 max-w-xl text-base leading-relaxed text-white/90 xl:text-lg"
                >
                    Sistem berbasis web dengan dukungan teknologi blockchain untuk mengelola dan menjaga integritas data rekam medis rawat inap.
                </p>

                {{-- Elemen dekoratif --}}
                <div
                    class="mt-8 flex items-center gap-2"
                    aria-hidden="true"
                >
                    <span class="h-1 w-12 rounded-full bg-white/80"></span>
                    <span class="h-1 w-4 rounded-full bg-white/40"></span>
                    <span class="h-1 w-4 rounded-full bg-white/40"></span>
                </div>
            </div>
        </section>

        {{-- Panel kanan: konten autentikasi --}}
        <section
            class="flex min-h-app w-full flex-col bg-surface-container-lowest lg:w-2/5"
        >
            {{-- Branding mobile dan tablet --}}
            <header
                class="flex items-center justify-center gap-2 px-4 pt-6 sm:px-8 sm:pt-8 lg:hidden"
            >
                <img
                    src="{{ asset('assets/images/logo-rsumc.png') }}"
                    alt="Logo Rumah Sakit Umum Muhammadiyah Kota Cirebon"
                    class="h-10 w-10 object-contain sm:h-12 sm:w-12"
                >

                <span class="text-center text-lg font-bold leading-tight text-primary sm:text-xl">
                    Rumah Sakit Umum Muhammadiyah Kota Cirebon
                </span>
            </header>

            {{-- Area slot --}}
            <div
                class="flex flex-1 items-center justify-center px-4 py-8 sm:px-8 sm:py-10 lg:px-12 xl:px-16"
            >
                <div class="w-full max-w-md">
                    {{ $slot }}
                </div>
            </div>

            {{-- Footer --}}
            <footer class="px-4 pb-6 text-center sm:px-8 sm:pb-8">
                <p class="text-xs font-semibold tracking-wide text-outline">
                    © 2026 Rumah Sakit Umum Muhammadiyah Kota Cirebon
                </p>
            </footer>
        </section>

    </main>
</body>
</html>