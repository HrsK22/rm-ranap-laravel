<x-layouts.app title="Dashboard Perawat">

    {{-- Ringkasan data utama --}}
    <section
        class="mb-8 grid grid-cols-1 gap-6 md:grid-cols-2"
        aria-label="Ringkasan data perawat"
    >
        {{-- Total pasien rawat inap --}}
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
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    Total Pasien Rawat Inap
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $pasienDirawat }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        pasien aktif
                    </span>
                </div>
            </div>

            <a
                href="{{ route('perawat.cppt.index') }}"
                class="flex items-center justify-between border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-semibold text-primary transition-colors hover:bg-primary/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            >
                <span>Lihat daftar pasien dan CPPT</span>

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

        {{-- CPPT hari ini --}}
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
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-on-surface-variant">
                    CPPT Saya Hari Ini
                </p>

                <div class="mt-1 flex items-end gap-2">
                    <p class="text-4xl font-bold leading-tight text-on-surface">
                        {{ $cpptHariIni }}
                    </p>

                    <span class="pb-1 text-sm text-on-surface-variant">
                        catatan dibuat
                    </span>
                </div>
            </div>

            <div
                class="border-t border-outline-variant/20 bg-surface-container-low px-6 py-4 text-sm font-medium text-on-surface-variant"
            >
                Statistik produktivitas harian
            </div>
        </div>
    </section>

    {{-- Pasien terbaru --}}
    <x-ui.card
        title="5 Pasien Masuk Terbaru"
        description="Daftar pasien rawat inap yang paling baru diregistrasikan. Segera lakukan asesmen awal."
        :noPadding="true"
    >
        <x-ui.table
            :headers="[
                'No. Registrasi',
                'Pasien (No. RM)',
                'Ruangan / Kasur',
                'Waktu Masuk',
                ['label' => 'Aksi', 'classes' => 'text-center']
            ]"
        >
            @forelse($pasienTerbaru as $item)
                <tr
                    class="transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Nomor registrasi --}}
                    <td class="whitespace-nowrap px-6 py-5 font-semibold text-on-surface">
                        {{ $item->no_registrasi }}
                    </td>

                    {{-- Pasien --}}
                    <td class="px-6 py-5">
                        <p class="font-medium text-on-surface">
                            {{ $item->pasien->nama_lengkap ?? '-' }}
                        </p>

                        <p class="mt-1 text-xs text-on-surface-variant">
                            RM: {{ $item->pasien->no_rm ?? '-' }}
                        </p>
                    </td>

                    {{-- Ruangan dan kasur --}}
                    <td class="px-6 py-5">
                        <p class="font-medium text-on-surface">
                            {{ $item->kasur->ruangan->nama_ruangan ?? '-' }}
                        </p>

                        <p class="mt-1 text-xs text-on-surface-variant">
                            Bed: {{ $item->kasur->nomor_kasur ?? '-' }}
                        </p>
                    </td>

                    {{-- Waktu masuk --}}
                    <td class="whitespace-nowrap px-6 py-5 text-sm text-on-surface-variant">
                        {{ $item->tanggal_masuk->format('d M Y, H:i') }}
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center">
                            <x-ui.action-button
                                href="{{ route('perawat.cppt.show', $item->id_pendaftaran) }}"
                                color="blue"
                                title="Isi CPPT Pasien"
                            >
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
                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                    />
                                </svg>
                            </x-ui.action-button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td
                        colspan="5"
                        class="px-6 py-12 text-center"
                    >
                        <p class="text-sm font-medium text-on-surface">
                            Belum ada pasien rawat inap
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            Pasien yang sedang menjalani rawat inap akan ditampilkan di sini.
                        </p>
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <div
            class="flex justify-center border-t border-outline-variant/20 bg-surface-container-low px-6 py-4"
        >
            <a
                href="{{ route('perawat.cppt.index') }}"
                class="inline-flex items-center gap-2 text-sm font-semibold text-primary transition-colors hover:text-primary-container focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            >
                <span>Lihat seluruh pasien</span>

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