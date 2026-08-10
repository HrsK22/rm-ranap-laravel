<x-layouts.app title="Dashboard Admisi">

    {{-- Ringkasan data utama --}}
    <section
        class="mb-8 grid grid-cols-1 gap-6 md:grid-cols-2"
        aria-label="Ringkasan data admisi"
    >
        {{-- Total Pasien Terdaftar --}}
        <div
            class="flex flex-col overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-container-lowest shadow-sm transition-colors hover:border-primary/40"
        >
            <div class="flex flex-1 flex-col p-6">
                <div
                    class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-blue-700"
                    aria-hidden="true"
                >
                    <svg
                        class="h-7 w-7"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    Total Pasien Terdaftar
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $totalPasien }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        orang
                    </span>
                </div>
            </div>

            <a
                href="{{ route('admisi.pasien.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-primary transition-colors hover:bg-primary/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            >
                <span>Lihat direktori pasien</span>

                <svg
                    class="h-4 w-4"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M9 5l7 7-7 7"
                    />
                </svg>
            </a>
        </div>

        {{-- Pasien Aktif Rawat Inap --}}
        <div
            class="flex flex-col overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-container-lowest shadow-sm transition-colors hover:border-primary/40"
        >
            <div class="flex flex-1 flex-col p-6">
                <div
                    class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-teal-100 text-teal-700"
                    aria-hidden="true"
                >
                    <svg
                        class="h-7 w-7"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M3 8v10M21 8v10M3 14h18M5 10h4v4H5zM11 10h8v4h-8z"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    Pasien Aktif Rawat Inap
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $pasienDirawat }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        pasien
                    </span>
                </div>
            </div>

            <a
                href="{{ route('admisi.pendaftaran.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-primary transition-colors hover:bg-primary/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            >
                <span>Kelola pendaftaran dan ruangan</span>

                <svg
                    class="h-4 w-4"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M9 5l7 7-7 7"
                    />
                </svg>
            </a>
        </div>
    </section>

    {{-- Pendaftaran terbaru --}}
    <x-ui.card
        title="5 Pendaftaran Rawat Inap Terakhir"
        description="Daftar pasien yang paling baru diregistrasikan ke fasilitas rawat inap."
        noPadding
    >
        <x-ui.table
            :headers="[
                'No. Registrasi',
                'Pasien (No. RM)',
                'Ruangan / Kasur',
                'Waktu Masuk',
                'Status'
            ]"
        >
            @forelse($pendaftaranTerbaru as $item)
                <tr class="border-b border-outline-variant/20 transition-colors hover:bg-surface-container-low/60">
                    <td class="whitespace-nowrap px-6 py-4 font-semibold text-on-surface">
                        {{ $item->no_registrasi }}
                    </td>

                    <td class="px-6 py-4 text-on-surface">
                        <span class="block font-medium">
                            {{ $item->pasien->nama_lengkap ?? '-' }}
                        </span>

                        <span class="mt-1 block text-xs text-on-surface-variant">
                            RM: {{ $item->pasien->no_rm ?? '-' }}
                        </span>
                    </td>

                    <td class="px-6 py-4 text-on-surface">
                        <span class="block font-medium">
                            {{ $item->kasur->ruangan->nama_ruangan ?? '-' }}
                        </span>

                        <span class="mt-1 block text-xs text-on-surface-variant">
                            Bed: {{ $item->kasur->nomor_kasur ?? '-' }}
                        </span>
                    </td>

                    <td class="whitespace-nowrap px-6 py-4 text-on-surface-variant">
                        {{ $item->tanggal_masuk->format('d M Y, H:i') }}
                    </td>

                    <td class="px-6 py-4">
                        @if($item->status_perawatan === 'Dirawat')
                            <x-ui.badge color="blue">
                                Dirawat
                            </x-ui.badge>
                        @elseif($item->status_perawatan === 'Selesai')
                            <x-ui.badge color="green">
                                Selesai
                            </x-ui.badge>
                        @elseif($item->status_perawatan === 'Dibatalkan')
                            <x-ui.badge color="red">
                                Dibatalkan
                            </x-ui.badge>
                        @else
                            <x-ui.badge color="gray">
                                {{ $item->status_perawatan }}
                            </x-ui.badge>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td
                        colspan="5"
                        class="px-6 py-12 text-center text-sm text-on-surface-variant"
                    >
                        Belum ada data pendaftaran terbaru.
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <div
            class="flex justify-center border-t border-outline-variant/20 bg-surface-container-low px-6 py-4"
        >
            <a
                href="{{ route('admisi.pendaftaran.index') }}"
                class="inline-flex items-center gap-2 text-sm font-semibold text-primary transition-colors hover:text-primary-container focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            >
                <span>Lihat seluruh data pendaftaran</span>

                <svg
                    class="h-4 w-4"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M5 12h14m-6-6 6 6-6 6"
                    />
                </svg>
            </a>
        </div>
    </x-ui.card>

</x-layouts.app>