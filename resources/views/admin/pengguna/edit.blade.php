<x-layouts.app title="Edit Akun Pengguna">

    <div class="w-full">
        <x-ui.card
            title="Form Edit Akun"
            description="Perbarui profil, kredensial, atau hak akses pengguna."
        >
            <form
                action="{{ route('admin.pengguna.update', $pengguna->id_user) }}"
                method="POST"
                class="space-y-10"
            >
                @csrf
                @method('PUT')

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
                            :value="$pengguna->nip"
                            :required="true"
                        />

                        <x-forms.input
                            name="nama_lengkap"
                            label="Nama Lengkap & Gelar"
                            :value="$pengguna->nama_lengkap"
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
                            :value="$pengguna->email"
                            :required="true"
                            icon="email"
                        />

                        <x-forms.input
                            name="password"
                            type="password"
                            label="Kata Sandi Baru (Opsional)"
                            placeholder="Kosongkan jika tidak ingin mengubah sandi"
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
                            @foreach($roles as $role)
                                <option
                                    value="{{ $role }}"
                                    {{ old('role', $pengguna->getRawRole()) === $role ? 'selected' : '' }}
                                >
                                    {{ $role }}
                                </option>
                            @endforeach
                        </x-forms.select>

                        <x-forms.input
                            name="wallet_address"
                            label="Wallet Address"
                            :value="$pengguna->wallet_address"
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
                        Simpan Perubahan
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

</x-layouts.app>