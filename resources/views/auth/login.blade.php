<x-layouts.auth title="Login Sistem">

    <div class="mb-8 text-center sm:text-left">
        <h1 class="mb-2 text-2xl font-semibold leading-snug text-on-surface sm:text-3xl">
            Selamat Datang Kembali
        </h1>

        <p class="text-sm leading-relaxed text-on-surface-variant sm:text-base">
            Silakan masukkan alamat email dan kata sandi Anda untuk
            mengakses sistem Rumah Sakit Umum Muhammadiyah Kota Cirebon.
        </p>
    </div>

    <form
        method="POST"
        action="{{ route('login.process') }}"
        class="space-y-6"
    >
        @csrf

        <x-forms.input
            name="email"
            type="email"
            label="Alamat Email"
            placeholder="nama@rsx.com"
            icon="email"
            :required="true"
        />

        <x-forms.input
            name="password"
            type="password"
            label="Kata Sandi"
            placeholder="••••••••"
            icon="lock"
            :required="true"
        />

        <div class="pt-1">
            <x-ui.button
                variant="primary"
                type="submit"
                class="w-full"
            >
                <span>Masuk ke Sistem</span>

                <span
                    class="material-symbols-outlined text-[18px]"
                    aria-hidden="true"
                >
                    login
                </span>
            </x-ui.button>
        </div>
    </form>

</x-layouts.auth>