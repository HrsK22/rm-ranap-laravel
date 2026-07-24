<x-layouts.app title="Verifikasi CPPT">

    {{-- Judul halaman --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-on-surface">
            CPPT Pasien
        </h1>

        <p class="mt-1 text-sm text-on-surface-variant">
            Pilih pasien rawat inap yang menjadi tanggung jawab Anda untuk
            melihat dan memverifikasi catatan CPPT.
        </p>
    </div>

    {{-- Pencarian --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form
            method="GET"
            action="{{ route('dokter.cppt.index') }}"
            class="w-full sm:max-w-md"
        >
            <x-ui.search-bar
                name="search"
                value="{{ $search }}"
                placeholder="Cari No. Registrasi, No. RM, atau nama pasien..."
            />
        </form>
    </div>

    {{-- Daftar pasien --}}
    <x-ui.card :noPadding="true">
        <x-ui.table
            :headers="[
                ['label' => 'No.', 'classes' => 'w-16 text-center'],
                'No. Registrasi',
                'Pasien',
                'Ruangan / Bed',
                'Tanggal Masuk',
                ['label' => 'Aksi', 'classes' => 'w-24 text-center'],
            ]"
        >
            @forelse($pendaftarans as $index => $item)
                <tr
                    class="transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Nomor urut --}}
                    <td class="whitespace-nowrap px-6 py-5 text-center text-sm text-on-surface-variant">
                        {{ $pendaftarans->firstItem() + $index }}
                    </td>

                    {{-- Nomor registrasi --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        <p class="font-semibold text-on-surface">
                            {{ $item->no_registrasi }}
                        </p>
                    </td>

                    {{-- Pasien --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-primary/10 text-primary"
                                aria-hidden="true"
                            >
                                <svg
                                    class="h-5 w-5"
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

                            <div class="min-w-0">
                                <p class="font-medium text-on-surface">
                                    {{ $item->pasien->nama_lengkap ?? '-' }}
                                </p>

                                <p class="mt-1 text-xs text-on-surface-variant">
                                    RM: {{ $item->pasien->no_rm ?? '-' }}
                                </p>
                            </div>
                        </div>
                    </td>

                    {{-- Ruangan dan bed --}}
                    <td class="px-6 py-5">
                        <p class="font-medium text-on-surface">
                            {{ $item->kasur?->ruangan?->nama_ruangan ?? '-' }}
                        </p>

                        <p class="mt-1 text-xs text-on-surface-variant">
                            Bed: {{ $item->kasur?->nomor_kasur ?? '-' }}
                        </p>
                    </td>

                    {{-- Tanggal masuk --}}
                    <td class="whitespace-nowrap px-6 py-5 text-sm text-on-surface-variant">
                        {{ $item->tanggal_masuk->format('d M Y, H:i') }}
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center">
                            <x-ui.action-button
                                href="{{ route(
                                    'dokter.cppt.show',
                                    $item->id_pendaftaran
                                ) }}"
                                color="blue"
                                title="Buka Detail CPPT"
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
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                    />

                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                    />
                                </svg>
                            </x-ui.action-button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center">
                        @if(filled($search))
                            <p class="text-sm font-medium text-on-surface">
                                Pasien tidak ditemukan
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Tidak ada pasien yang sesuai dengan pencarian
                                “{{ $search }}”.
                            </p>
                        @else
                            <p class="text-sm font-medium text-on-surface">
                                Belum ada pasien rawat inap
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Belum ada pasien aktif yang ditugaskan kepada
                                Anda saat ini.
                            </p>
                        @endif
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        {{-- Pagination --}}
        @if($pendaftarans->hasPages())
            <div class="border-t border-outline-variant/20 bg-surface-container-low px-6 py-4">
                {{ $pendaftarans->links('components.ui.pagination') }}
            </div>
        @endif
    </x-ui.card>

</x-layouts.app>