<x-layouts.app title="Verifikasi Rekam Medis">

    {{-- Judul halaman --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-on-surface">
            Verifikasi Rekam Medis
        </h1>

        <p class="mt-1 text-sm text-on-surface-variant">
            Periksa Resume Medis pasien yang telah menyelesaikan rawat inap
            dan lakukan verifikasi sesuai kewenangan Anda.
        </p>
    </div>

    {{-- Pencarian --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form
            method="GET"
            action="{{ route('otoritas.verifikasi-resume.index') }}"
            class="w-full sm:max-w-md"
        >
            <x-ui.search-bar
                name="search"
                value="{{ $search }}"
                placeholder="Cari No. Registrasi atau nama pasien..."
            />
        </form>
    </div>

    {{-- Daftar rekam medis --}}
    <x-ui.card :noPadding="true">
        <x-ui.table
            :headers="[
                ['label' => 'No.', 'classes' => 'w-16 text-center'],
                'No. Registrasi',
                'Pasien',
                'Tanggal Keluar',
                'DPJP',
                'Status Blockchain',
                ['label' => 'Aksi', 'classes' => 'w-24 text-center'],
            ]"
        >
            @forelse($pendaftarans as $index => $item)
                @php
                    $rmb = $item->rekamMedisBlockchain;
                    $status = $rmb?->status_blockchain ?? 'active';
                @endphp

                <tr
                    class="align-middle transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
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
                    <td class="whitespace-normal px-6 py-5">
                        <p class="font-medium text-on-surface">
                            {{ $item->pasien->nama_lengkap ?? '-' }}
                        </p>

                        <p class="mt-1 text-xs text-on-surface-variant">
                            RM: {{ $item->pasien->no_rm ?? '-' }}
                        </p>
                    </td>

                    {{-- Tanggal pulang --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        <p class="text-sm font-medium text-on-surface">
                            {{ $item->tanggal_keluar?->format('d M Y') ?? '-' }}
                        </p>

                        @if($item->tanggal_keluar)
                            <p class="mt-1 text-xs text-on-surface-variant">
                                {{ $item->tanggal_keluar->format('H:i') }} WIB
                            </p>
                        @endif
                    </td>

                    {{-- DPJP --}}
                    <td class="whitespace-normal px-6 py-5">
                        <p class="text-sm font-medium text-on-surface">
                            {{ $item->dpjp->nama_lengkap ?? '-' }}
                        </p>
                    </td>

                    {{-- Status blockchain --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        @if($status === 'active')
                            <x-ui.badge color="gray">
                                Menunggu Karu
                            </x-ui.badge>
                        @elseif($status === 'pending_krm')
                            <x-ui.badge color="yellow">
                                Menunggu KRM
                            </x-ui.badge>
                        @elseif($status === 'finalized')
                            <x-ui.badge color="green">
                                Finalized
                            </x-ui.badge>
                        @else
                            <x-ui.badge color="gray">
                                Tidak Diketahui
                            </x-ui.badge>
                        @endif
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center">
                            <x-ui.action-button
                                href="{{ route(
                                    'otoritas.verifikasi-resume.show',
                                    $item->id_pendaftaran
                                ) }}"
                                color="blue"
                                title="Audit dan Verifikasi Dokumen"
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
                                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
                                    />
                                </svg>
                            </x-ui.action-button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center">
                        @if(filled($search))
                            <p class="text-sm font-medium text-on-surface">
                                Dokumen tidak ditemukan
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Tidak ada rekam medis yang sesuai dengan
                                pencarian “{{ $search }}”.
                            </p>
                        @else
                            <p class="text-sm font-medium text-on-surface">
                                Belum ada rekam medis
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Rekam medis pasien yang telah memiliki Resume Medis
                                akan ditampilkan di sini.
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