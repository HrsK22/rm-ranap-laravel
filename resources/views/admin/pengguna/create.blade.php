<x-layouts.app title="Tambah Akun Pengguna">

    <div class="w-full">
        <x-ui.card
            title="Form Pendaftaran Akun"
            description="Masukkan data identitas pegawai dan tentukan hak akses sistem."
        >
            <form
                action="{{ route('admin.pengguna.store') }}"
                method="POST"
                class="space-y-10"
            >
                @csrf

                {{-- Informasi Profil --}}
                <section aria-labelledby="informasi-profil-title">
                    <div class="mb-6 flex items-center gap-3">
                        <span
                            class="h-1 w-12 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></span>

                        <h3
                            id="informasi-profil-title"
                            class="shrink-0 text-sm font-bold uppercase tracking-wider text-on-surface"
                        >
                            Informasi Profil
                        </h3>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <x-forms.input
                            name="nip"
                            label="NIP Pegawai"
                            placeholder="Contoh: PRW-002, DOK-005"
                            :required="true"
                        />

                        <x-forms.input
                            name="nama_lengkap"
                            label="Nama Lengkap & Gelar"
                            placeholder="Contoh: dr. Budi Santoso, Sp.PD"
                            :required="true"
                        />
                    </div>
                </section>

                {{-- Kredensial Login --}}
                <section aria-labelledby="kredensial-login-title">
                    <div class="mb-6 flex items-center gap-3">
                        <span
                            class="h-1 w-12 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></span>

                        <h3
                            id="kredensial-login-title"
                            class="shrink-0 text-sm font-bold uppercase tracking-wider text-on-surface"
                        >
                            Kredensial Login
                        </h3>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <x-forms.input
                            name="email"
                            type="email"
                            label="Alamat Email"
                            placeholder="email@rsx.com"
                            :required="true"
                            icon="email"
                        />

                        <x-forms.input
                            name="password"
                            type="password"
                            label="Kata Sandi Awal"
                            placeholder="Minimal 8 karakter"
                            :required="true"
                            icon="lock"
                        />
                    </div>
                </section>

                {{-- Hak Akses dan Otoritas --}}
                <section aria-labelledby="hak-akses-title">
                    <div class="mb-6 flex items-center gap-3">
                        <span
                            class="h-1 w-12 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></span>

                        <h3
                            id="hak-akses-title"
                            class="shrink-0 text-sm font-bold uppercase tracking-wider text-on-surface"
                        >
                            Hak Akses & Otoritas
                        </h3>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <x-forms.select
                            name="role"
                            label="Role Akses Sistem"
                            :required="true"
                        >
                            <option value="">
                                -- Pilih Hak Akses --
                            </option>

                            @foreach($roles as $role)
                                <option
                                    value="{{ $role }}"
                                    {{ old('role') == $role ? 'selected' : '' }}
                                >
                                    {{ $role }}
                                </option>
                            @endforeach
                        </x-forms.select>

                        <x-forms.input
                            name="wallet_address"
                            label="Wallet Address"
                            placeholder="0x..."
                        />
                    </div>

                    <div
                        class="mt-4 flex items-start gap-2 rounded-lg border border-primary/10 bg-primary/5 px-4 py-3"
                    >
                        <span
                            class="material-symbols-outlined mt-0.5 shrink-0 text-[18px] text-primary"
                            aria-hidden="true"
                        >
                            info
                        </span>

                        <p class="text-xs leading-relaxed text-on-surface-variant">
                            Wallet Address hanya diperlukan bagi role Kepala Ruangan
                            dan Kepala Rekam Medis untuk penandatanganan Blockchain.
                        </p>
                    </div>
                </section>

                {{-- Aksi form --}}
                <div
                    class="flex flex-col-reverse gap-3 border-t border-outline-variant/20 pt-6 sm:flex-row sm:items-center sm:justify-end"
                >
                    <x-ui.button
                        as="a"
                        href="{{ route('admin.pengguna.index') }}"
                        variant="secondary"
                        class="w-full sm:w-auto"
                    >
                        Batal
                    </x-ui.button>

                    <x-ui.button
                        variant="primary"
                        type="submit"
                        class="w-full sm:w-auto"
                    >
                        Simpan Data Pengguna
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

</x-layouts.app>