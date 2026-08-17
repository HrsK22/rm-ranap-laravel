<x-layouts.app title="Arsip Rekam Medis">

    {{-- Judul halaman --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-on-surface">
            Arsip Rekam Medis
        </h1>

        <p class="mt-1 text-sm text-on-surface-variant">
            Telusuri pasien yang memiliki rekam medis rawat inap
            yang telah difinalisasi di blockchain.
        </p>
    </div>

    {{-- Pencarian --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form
            method="GET"
            action="{{ route('kepala-rekam-medis.arsip.index') }}"
            class="w-full sm:max-w-md"
        >
            <x-ui.search-bar
                name="search"
                value="{{ $search }}"
                placeholder="Cari No. RM, NIK, atau nama pasien..."
            />
        </form>
    </div>

    {{-- Direktori pasien --}}
    <x-ui.card :noPadding="true">
        <x-ui.table
            :headers="[
                [
                    'label' => 'No.',
                    'classes' => 'w-16 text-center',
                ],
                [
                    'label' => 'No. Rekam Medis',
                    'classes' => 'w-44',
                ],
                'Nama Pasien',
                'NIK',
                [
                    'label' => 'Jenis Kelamin',
                    'classes' => 'w-40',
                ],
                [
                    'label' => 'Aksi',
                    'classes' => 'w-24 text-center',
                ],
            ]"
        >
            @forelse($pasiens as $index => $pasien)
                <tr
                    class="align-middle transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Nomor urut --}}
                    <td class="whitespace-nowrap px-6 py-5 text-center text-sm text-on-surface-variant">
                        {{ $pasiens->firstItem() + $index }}
                    </td>

                    {{-- Nomor rekam medis --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        <p class="font-semibold text-on-surface">
                            {{ $pasien->no_rm }}
                        </p>
                    </td>

                    {{-- Nama pasien --}}
                    <td class="whitespace-normal px-6 py-5">
                        <p class="font-medium text-on-surface">
                            {{ $pasien->nama_lengkap }}
                        </p>
                    </td>

                    {{-- NIK --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        <p class="font-mono text-sm text-on-surface">
                            {{ $pasien->nik }}
                        </p>
                    </td>

                    {{-- Jenis kelamin --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        @if($pasien->jenis_kelamin === 'L')
                            <x-ui.badge color="blue">
                                Laki-laki
                            </x-ui.badge>
                        @else
                            <x-ui.badge color="gray">
                                Perempuan
                            </x-ui.badge>
                        @endif
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center">
                            <x-ui.action-button
                                href="{{ route(
                                    'kepala-rekam-medis.arsip.riwayat',
                                    $pasien->id_pasien
                                ) }}"
                                color="blue"
                                title="Lihat Riwayat Arsip"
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
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"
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
                                Belum ada arsip rekam medis
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Pasien akan ditampilkan setelah rekam medisnya
                                selesai difinalisasi di blockchain.
                            </p>
                        @endif
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        {{-- Pagination --}}
        @if($pasiens->hasPages())
            <div class="border-t border-outline-variant/20 bg-surface-container-low px-6 py-4">
                {{ $pasiens->links('components.ui.pagination') }}
            </div>
        @endif
    </x-ui.card>

</x-layouts.app>