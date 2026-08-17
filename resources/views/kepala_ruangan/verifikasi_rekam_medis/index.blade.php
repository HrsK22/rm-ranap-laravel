<x-layouts.app title="Verifikasi Rekam Medis">

    {{-- Judul halaman --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-on-surface">
            Verifikasi Rekam Medis
        </h1>

        <p class="mt-1 text-sm text-on-surface-variant">
            Periksa Rekam Medis yang telah diverifikasi oleh DPJP
            sebelum melakukan verifikasi akhir dan finalisasi ke blockchain.
        </p>
    </div>

    {{-- Notifikasi berhasil --}}
    @if(session('success'))
        <div
            class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
            role="alert"
        >
            {{ session('success') }}
        </div>
    @endif

    {{-- Notifikasi gagal --}}
    @if(session('error'))
        <div
            class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            role="alert"
        >
            {{ session('error') }}
        </div>
    @endif

    {{-- Pencarian --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form
            method="GET"
            action="{{ route('kepala-ruangan.verifikasi-rekam-medis.index') }}"
            class="w-full sm:max-w-md"
        >
            <x-ui.search-bar
                name="search"
                value="{{ $search }}"
                placeholder="Cari No. Registrasi, No. RM, atau nama pasien..."
            />
        </form>
    </div>

    {{-- Daftar Rekam Medis --}}
    <x-ui.card :noPadding="true">
        <x-ui.table
            :headers="[
                ['label' => 'No.', 'classes' => 'w-16 text-center'],
                'No. Registrasi',
                'Pasien',
                'Tanggal Keluar',
                'Resume',
                'Verifikasi DPJP',
                'Status Finalisasi',
                ['label' => 'Aksi', 'classes' => 'w-24 text-center'],
            ]"
        >
            @forelse($pendaftarans as $index => $item)
                @php
                    $rmb = $item->rekamMedisBlockchain;

                    $statusFinalisasi =
                        $rmb?->status_finalisasi ?? 'idle';
                @endphp

                <tr
                    class="align-middle transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Nomor --}}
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

                    {{-- Tanggal keluar --}}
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

                    {{-- Resume --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        @if($item->resumeMedis)
                            <div>
                                <x-ui.badge color="green">
                                    Tersedia
                                </x-ui.badge>

                                <p class="mt-2 text-xs text-on-surface-variant">
                                    Versi {{ $item->resumeMedis->versi }}

                                    @if($item->resumeMedis->is_koreksi)
                                        <span class="mx-1">•</span>
                                        Koreksi
                                    @endif
                                </p>
                            </div>
                        @else
                            <x-ui.badge color="red">
                                Belum Tersedia
                            </x-ui.badge>
                        @endif
                    </td>

                    {{-- Verifikasi DPJP --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        @if(
                            $rmb?->verified_by_dpjp !== null
                            && $rmb?->verified_at_dpjp !== null
                        )
                            <div>
                                <x-ui.badge color="green">
                                    Terverifikasi
                                </x-ui.badge>

                                <p class="mt-2 text-xs text-on-surface-variant">
                                    {{ $rmb->verified_at_dpjp->format('d M Y, H:i') }}
                                    WIB
                                </p>
                            </div>
                        @else
                            <x-ui.badge color="yellow">
                                Belum Diverifikasi
                            </x-ui.badge>
                        @endif
                    </td>

                    {{-- Status finalisasi --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        @switch($statusFinalisasi)

                            @case('idle')
                                <div>
                                    <x-ui.badge color="blue">
                                        Siap Finalisasi
                                    </x-ui.badge>

                                    <p class="mt-2 text-xs text-on-surface-variant">
                                        Menunggu verifikasi akhir Kepala Ruangan.
                                    </p>
                                </div>
                                @break

                            @case('processing')
                                <div>
                                    <x-ui.badge color="yellow">
                                        Sedang Diproses
                                    </x-ui.badge>

                                    <p class="mt-2 text-xs text-on-surface-variant">
                                        Finalisasi telah disiapkan dan menunggu transaksi.
                                    </p>
                                </div>
                                @break

                            @case('submitted')
                                <div>
                                    <x-ui.badge color="yellow">
                                        Menunggu Blockchain
                                    </x-ui.badge>

                                    <p class="mt-2 text-xs text-on-surface-variant">
                                        Transaksi telah dikirim dan menunggu penyelesaian.
                                    </p>
                                </div>
                                @break

                            @case('finalized')
                                <div>
                                    <x-ui.badge color="green">
                                        Finalized
                                    </x-ui.badge>

                                    @if($rmb?->finalized_at)
                                        <p class="mt-2 text-xs text-on-surface-variant">
                                            {{ $rmb->finalized_at->format('d M Y, H:i') }}
                                            WIB
                                        </p>
                                    @else
                                        <p class="mt-2 text-xs text-on-surface-variant">
                                            Finalisasi blockchain telah selesai.
                                        </p>
                                    @endif
                                </div>
                                @break

                            @default
                                <x-ui.badge color="gray">
                                    {{ ucfirst($statusFinalisasi) }}
                                </x-ui.badge>

                        @endswitch
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center">
                            <x-ui.action-button
                                href="{{ route(
                                    'kepala-ruangan.verifikasi-rekam-medis.show',
                                    $item->id_pendaftaran
                                ) }}"
                                color="blue"
                                title="Periksa Rekam Medis"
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
                    <td
                        colspan="8"
                        class="px-6 py-12 text-center"
                    >
                        @if(filled($search))
                            <p class="text-sm font-medium text-on-surface">
                                Rekam Medis tidak ditemukan
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Tidak ada Rekam Medis yang sesuai dengan
                                pencarian “{{ $search }}”.
                            </p>
                        @else
                            <p class="text-sm font-medium text-on-surface">
                                Tidak ada antrean finalisasi
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Rekam Medis yang telah diverifikasi oleh DPJP
                                dan menunggu verifikasi akhir Kepala Ruangan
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