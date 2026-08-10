<x-layouts.app title="Kelola CPPT">

    {{-- Judul halaman --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-on-surface">
            Kelola CPPT
        </h1>

        <p class="mt-1 text-sm text-on-surface-variant">
            Pilih pasien rawat inap untuk melihat riwayat atau menambahkan
            Catatan Perkembangan Pasien Terintegrasi.
        </p>
    </div>

    {{-- Pencarian --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form
            method="GET"
            action="{{ route('perawat.cppt.index') }}"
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
                'DPJP',
                'Tanggal Masuk',
                'Status',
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
                        <p class="font-medium text-on-surface">
                            {{ $item->pasien->nama_lengkap ?? '-' }}
                        </p>

                        <p class="mt-1 text-xs text-on-surface-variant">
                            RM: {{ $item->pasien->no_rm ?? '-' }}
                        </p>
                    </td>

                    {{-- Ruangan dan bed --}}
                    <td class="px-6 py-5">
                        <p class="font-medium text-on-surface">
                            {{ $item->kasur->ruangan->nama_ruangan ?? '-' }}
                        </p>

                        <p class="mt-1 text-xs text-on-surface-variant">
                            Bed: {{ $item->kasur->nomor_kasur ?? '-' }}
                        </p>
                    </td>

                    {{-- DPJP --}}
                    <td class="px-6 py-5 text-sm text-on-surface">
                        {{ $item->dpjp->nama_lengkap ?? '-' }}
                    </td>

                    {{-- Tanggal masuk --}}
                    <td class="whitespace-nowrap px-6 py-5 text-sm text-on-surface-variant">
                        {{ $item->tanggal_masuk->format('d M Y, H:i') }}
                    </td>

                    {{-- Status perawatan --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        @if($item->status_perawatan === 'Dirawat')
                            <span
                                class="inline-flex items-center rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary"
                            >
                                Dirawat
                            </span>

                        @elseif($item->status_perawatan === 'Selesai')
                            <span
                                class="inline-flex items-center rounded-full bg-surface-container-high px-3 py-1 text-xs font-semibold text-on-surface-variant"
                            >
                                Selesai
                            </span>

                        @elseif($item->status_perawatan === 'Dibatalkan')
                            <span
                                class="inline-flex items-center rounded-full bg-surface-container-high px-3 py-1 text-xs font-semibold text-on-surface-variant"
                            >
                                Dibatalkan
                            </span>

                        @else
                            <span
                                class="inline-flex items-center rounded-full bg-surface-container-high px-3 py-1 text-xs font-semibold text-on-surface-variant"
                            >
                                {{ $item->status_perawatan }}
                            </span>
                        @endif
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center">
                            <x-ui.action-button
                                href="{{ route('perawat.cppt.show', $item->id_pendaftaran) }}"
                                color="blue"
                                title="Buka CPPT"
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
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"
                                    />
                                </svg>
                            </x-ui.action-button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-6 py-12 text-center">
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
                                Belum ada pasien yang dapat dikelola
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Pasien aktif atau riwayat pasien yang memiliki
                                CPPT akan ditampilkan di sini.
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