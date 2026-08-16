<x-layouts.app title="Edit Profil">

    @php
        $rawRole = $user->getRawRole();
        $isAdmin = $rawRole === 'Admin';
        $isKaru = $rawRole === 'Kepala Ruangan';
    @endphp

    <div class="w-full">
        <x-ui.card
            title="Edit Profil"
            description="Perbarui informasi profil dan kredensial akun Anda."
        >
            <form
                action="{{ route('profile.update') }}"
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
                            :value="$user->nip"
                            disabled
                        />

                        <x-forms.input
                            name="nama_lengkap"
                            label="Nama Lengkap & Gelar"
                            :value="old('nama_lengkap', $user->nama_lengkap)"
                            required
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

                    <div class="space-y-6">
                        <x-forms.input
                            name="email"
                            type="email"
                            label="Alamat Email"
                            :value="old('email', $user->email)"
                            icon="email"
                            required
                        />

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <x-forms.input
                                name="password"
                                type="password"
                                label="Password Baru (Opsional)"
                                placeholder="Kosongkan jika tidak ingin mengubah password"
                                icon="lock"
                            />

                            <x-forms.input
                                name="password_confirmation"
                                type="password"
                                label="Konfirmasi Password Baru"
                                placeholder="Ketik ulang password baru"
                                icon="lock"
                            />
                        </div>
                    </div>
                </section>

                {{-- Akses Sistem / Blockchain --}}
                <section aria-labelledby="akses-sistem-title">
                    <div class="mb-6 flex items-center gap-3">
                        <span
                            class="h-1 w-12 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></span>

                        <h3
                            id="akses-sistem-title"
                            class="shrink-0 text-sm font-bold uppercase tracking-wider text-on-surface"
                        >
                            {{ ($isAdmin || $isKaru) ? 'Akses & Blockchain' : 'Akses Sistem' }}
                        </h3>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <x-forms.input
                            name="role"
                            label="Role Akses Sistem"
                            :value="$rawRole"
                            disabled
                        />

                        {{-- Admin: wallet owner hanya ditampilkan --}}
                        @if($isAdmin)
                            <x-forms.input
                                name="wallet_address_active"
                                label="Wallet Owner Smart Contract"
                                :value="$user->wallet_address"
                                placeholder="Belum diatur"
                                disabled
                            />
                        @endif

                        {{-- Kepala Ruangan --}}
                        @if($isKaru)
                            <x-forms.input
                                name="wallet_address_active"
                                label="Wallet Aktif"
                                :value="$user->wallet_address"
                                placeholder="Belum ada wallet aktif"
                                disabled
                            />

                            @if($pengajuanWalletPending)
                                <x-forms.input
                                    name="wallet_address_pending"
                                    label="Wallet Sedang Diajukan"
                                    :value="$pengajuanWalletPending->wallet_baru"
                                    disabled
                                />
                            @else
                                <x-forms.input
                                    name="wallet_address"
                                    label="{{ $user->wallet_address ? 'Wallet Baru' : 'Wallet yang Diajukan' }}"
                                    :value="old('wallet_address')"
                                    placeholder="0x..."
                                />
                            @endif
                        @endif
                    </div>

                    {{-- Informasi Admin --}}
                    @if($isAdmin)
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
                                Wallet Admin merupakan wallet owner Smart Contract
                                dan tidak dapat diubah melalui halaman Profil.
                            </p>
                        </div>
                    @endif

                    {{-- Informasi Kepala Ruangan --}}
                    @if($isKaru)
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
                                @if($pengajuanWalletPending)
                                    Pengajuan wallet sedang menunggu diproses oleh Admin.
                                    @if($user->wallet_address)
                                        Wallet aktif saat ini tetap digunakan sampai
                                        pengajuan wallet baru berhasil disetujui.
                                    @endif
                                @elseif($user->wallet_address)
                                    Wallet baru yang dimasukkan akan diajukan kepada Admin.
                                    Wallet aktif saat ini tetap digunakan sampai proses
                                    penggantian berhasil dilakukan pada blockchain.
                                @else
                                    Wallet yang dimasukkan akan diajukan kepada Admin
                                    dan baru menjadi aktif setelah proses otorisasi
                                    pada blockchain berhasil.
                                @endif
                            </p>
                        </div>
                    @endif
                </section>

                {{-- Aksi form --}}
                <div
                    class="flex flex-col-reverse gap-3 border-t border-outline-variant/20 pt-6 sm:flex-row sm:items-center sm:justify-end"
                >
                    <x-ui.button
                        as="a"
                        href="{{ route('profile.show') }}"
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