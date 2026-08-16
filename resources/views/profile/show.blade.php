<x-layouts.app title="Profil Saya">

    @php
        $rawRole = $user->getRawRole();
        $isAdmin = $rawRole === 'Admin';
        $isKaru = $rawRole === 'Kepala Ruangan';
    @endphp

    <div class="w-full">
        {{-- Pesan berhasil --}}
        @if(session('success'))
            <div
                class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
                role="alert"
            >
                {{ session('success') }}
            </div>
        @endif

        <x-ui.card
            title="Profil Saya"
            description="Informasi akun yang sedang digunakan untuk mengakses sistem."
        >
            <x-slot:headerActions>
                <x-ui.button
                    as="a"
                    href="{{ route('profile.edit') }}"
                    variant="primary"
                >
                    Edit Profil
                </x-ui.button>
            </x-slot:headerActions>

            <div class="space-y-8">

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
                        <div>
                            <p class="text-sm font-medium text-on-surface-variant">
                                NIP
                            </p>

                            <p class="mt-1 text-sm font-semibold text-on-surface">
                                {{ $user->nip }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-on-surface-variant">
                                Nama Lengkap
                            </p>

                            <p class="mt-1 text-sm font-semibold text-on-surface">
                                {{ $user->nama_lengkap }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-on-surface-variant">
                                Email
                            </p>

                            <p class="mt-1 break-all text-sm font-semibold text-on-surface">
                                {{ $user->email }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-on-surface-variant">
                                Role
                            </p>

                            <p class="mt-1 text-sm font-semibold text-on-surface">
                                {{ $rawRole }}
                            </p>
                        </div>
                    </div>
                </section>

                {{-- Informasi Blockchain hanya untuk Admin dan Kepala Ruangan --}}
                @if($isAdmin || $isKaru)
                    <section aria-labelledby="informasi-blockchain-title">
                        <div class="mb-6 flex items-center gap-3">
                            <span
                                class="h-1 w-12 shrink-0 rounded-full bg-primary"
                                aria-hidden="true"
                            ></span>

                            <h3
                                id="informasi-blockchain-title"
                                class="shrink-0 text-sm font-bold uppercase tracking-wider text-on-surface"
                            >
                                Informasi Blockchain
                            </h3>

                            <div
                                class="h-px flex-1 bg-outline-variant/20"
                                aria-hidden="true"
                            ></div>
                        </div>

                        {{-- Admin --}}
                        @if($isAdmin)
                            <div>
                                <p class="text-sm font-medium text-on-surface-variant">
                                    Wallet Owner Smart Contract
                                </p>

                                <p class="mt-1 break-all text-sm font-semibold text-on-surface">
                                    {{ $user->wallet_address ?: 'Belum diatur' }}
                                </p>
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
                                    Wallet Admin digunakan sebagai owner Smart Contract
                                    untuk mengelola otorisasi wallet Kepala Ruangan.
                                </p>
                            </div>
                        @endif

                        {{-- Kepala Ruangan --}}
                        @if($isKaru)
                            <div class="space-y-6">
                                <div>
                                    <p class="text-sm font-medium text-on-surface-variant">
                                        Wallet Aktif
                                    </p>

                                    <p class="mt-1 break-all text-sm font-semibold text-on-surface">
                                        {{ $user->wallet_address ?: 'Belum ada wallet aktif' }}
                                    </p>
                                </div>

                                @if($pengajuanWalletPending)
                                    <div>
                                        <p class="text-sm font-medium text-on-surface-variant">
                                            Wallet Sedang Diajukan
                                        </p>

                                        <p class="mt-1 break-all text-sm font-semibold text-on-surface">
                                            {{ $pengajuanWalletPending->wallet_baru }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-sm font-medium text-on-surface-variant">
                                            Status Pengajuan
                                        </p>

                                        <p class="mt-1 text-sm font-semibold text-on-surface">
                                            Menunggu Persetujuan Admin
                                        </p>
                                    </div>
                                @endif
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
                                    @if($pengajuanWalletPending)
                                        Pengajuan wallet sedang menunggu diproses oleh Admin.
                                        @if($user->wallet_address)
                                            Wallet aktif saat ini tetap digunakan sampai
                                            penggantian wallet berhasil disetujui.
                                        @endif
                                    @elseif($user->wallet_address)
                                        Wallet aktif digunakan untuk melakukan finalisasi
                                        Rekam Medis pada blockchain.
                                    @else
                                        Belum terdapat wallet aktif. Ajukan wallet melalui
                                        halaman Edit Profil untuk diproses oleh Admin.
                                    @endif
                                </p>
                            </div>
                        @endif
                    </section>
                @endif

            </div>
        </x-ui.card>
    </div>

</x-layouts.app>