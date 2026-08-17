<x-layouts.app title="Verifikasi Rekam Medis">

    {{-- Judul halaman --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-on-surface">
            Verifikasi Rekam Medis
        </h1>

        <p class="mt-1 text-sm text-on-surface-variant">
            Periksa kelengkapan CPPT dan Resume Medis pasien yang telah
            menyelesaikan rawat inap sebelum melakukan verifikasi Rekam Medis.
        </p>
    </div>

    {{-- Pencarian --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form
            method="GET"
            action="{{ route('dokter.verifikasi-rekam-medis.index') }}"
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
                'Status Verifikasi',
                ['label' => 'Aksi', 'classes' => 'w-24 text-center'],
            ]"
        >
            @forelse($pendaftarans as $index => $item)
                @php
                    $rmb = $item->rekamMedisBlockchain;

                    $statusFinalisasi =
                        $rmb?->status_finalisasi ?? 'idle';

                    $sudahDiverifikasi =
                        $rmb?->verified_by_dpjp !== null
                        && $rmb?->verified_at_dpjp !== null;

                    $sedangFinalisasi =
                        $rmb?->locked_at !== null
                        || in_array(
                            $statusFinalisasi,
                            ['processing', 'submitted'],
                            true
                        );

                    $sudahFinalized =
                        $statusFinalisasi === 'finalized';

                    $cpptsAktif =
                        $item->cpptsAktif ?? collect();

                    $jumlahCpptAktif =
                        $cpptsAktif->count();

                    $cpptBelumDiverifikasi =
                        $cpptsAktif->contains(
                            fn ($cppt) =>
                                $cppt->verified_by_dpjp === null
                                || $cppt->verified_at_dpjp === null
                        );

                    $siapDiverifikasi =
                        !$sudahDiverifikasi
                        && !$sedangFinalisasi
                        && !$sudahFinalized
                        && $jumlahCpptAktif > 0
                        && !$cpptBelumDiverifikasi;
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
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.badge color="green">
                                    Tersedia
                                </x-ui.badge>

                                <x-ui.badge color="gray">
                                    Versi {{ $item->resumeMedis->versi }}
                                </x-ui.badge>

                                @if($item->resumeMedis->is_koreksi)
                                    <x-ui.badge color="blue">
                                        Koreksi
                                    </x-ui.badge>
                                @endif
                            </div>
                        @else
                            <x-ui.badge color="red">
                                Belum Tersedia
                            </x-ui.badge>
                        @endif
                    </td>

                    {{-- Status verifikasi --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        @if($sudahFinalized)
                            <div>
                                <x-ui.badge color="green">
                                    Finalized
                                </x-ui.badge>

                                <p class="mt-2 text-xs text-on-surface-variant">
                                    Rekam Medis telah difinalisasi.
                                </p>
                            </div>

                        @elseif($sedangFinalisasi)
                            <div>
                                <x-ui.badge color="yellow">
                                    Proses Finalisasi
                                </x-ui.badge>

                                <p class="mt-2 text-xs text-on-surface-variant">
                                    Rekam Medis sedang diproses Kepala Ruangan.
                                </p>
                            </div>

                        @elseif($sudahDiverifikasi)
                            <div>
                                <x-ui.badge color="green">
                                    Terverifikasi DPJP
                                </x-ui.badge>

                                @if($rmb?->verified_at_dpjp)
                                    <p class="mt-2 text-xs text-on-surface-variant">
                                        {{ $rmb->verified_at_dpjp->format('d M Y, H:i') }}
                                        WIB
                                    </p>
                                @endif
                            </div>

                        @elseif($siapDiverifikasi)
                            <div>
                                <x-ui.badge color="blue">
                                    Siap Diverifikasi
                                </x-ui.badge>

                                <p class="mt-2 text-xs text-on-surface-variant">
                                    Seluruh CPPT aktif telah diverifikasi.
                                </p>
                            </div>

                        @elseif($jumlahCpptAktif === 0)
                            <div>
                                <x-ui.badge color="yellow">
                                    Belum Siap
                                </x-ui.badge>

                                <p class="mt-2 text-xs text-on-surface-variant">
                                    CPPT aktif tidak ditemukan.
                                </p>
                            </div>

                        @elseif($cpptBelumDiverifikasi)
                            <div>
                                <x-ui.badge color="yellow">
                                    Belum Siap
                                </x-ui.badge>

                                <p class="mt-2 text-xs text-on-surface-variant">
                                    Masih ada CPPT aktif yang belum diverifikasi.
                                </p>
                            </div>

                        @else
                            <x-ui.badge color="gray">
                                Belum Siap
                            </x-ui.badge>
                        @endif
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center">
                            <x-ui.action-button
                                href="{{ route(
                                    'dokter.verifikasi-rekam-medis.show',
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
                        colspan="7"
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
                                Belum ada Rekam Medis
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Rekam Medis pasien yang telah menyelesaikan
                                rawat inap dan memiliki Resume Medis akan
                                ditampilkan di sini.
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