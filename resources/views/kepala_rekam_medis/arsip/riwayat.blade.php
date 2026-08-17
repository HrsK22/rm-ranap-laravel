<x-layouts.app title="Riwayat Rawat Inap">

    {{-- Judul halaman --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">
                Riwayat Rawat Inap
            </h1>

            <p class="mt-1 text-sm text-on-surface-variant">
                Pilih riwayat perawatan untuk membuka dokumen rekam medis
                final dan bukti finalisasi blockchain.
            </p>
        </div>

        <x-ui.button
            variant="secondary"
            as="a"
            href="{{ route('kepala-rekam-medis.arsip.index') }}"
            class="w-full sm:w-auto"
        >
            <svg
                class="mr-2 h-4 w-4"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M15 19l-7-7 7-7"
                />
            </svg>

            Kembali
        </x-ui.button>
    </div>

    {{-- Informasi pasien --}}
    <x-ui.card>
        <div class="flex flex-col gap-5">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-primary/10 text-primary"
                        aria-hidden="true"
                    >
                        <svg
                            class="h-6 w-6"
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
                        <h2 class="wrap-break-words text-xl font-bold text-on-surface">
                            {{ $pasien->nama_lengkap }}
                        </h2>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            No. RM:
                            <span class="font-semibold text-on-surface">
                                {{ $pasien->no_rm }}
                            </span>
                        </p>
                    </div>
                </div>

                <x-ui.badge color="green">
                    Memiliki Arsip Final
                </x-ui.badge>
            </div>

            <div class="grid grid-cols-1 gap-5 border-t border-outline-variant/20 pt-5 sm:grid-cols-2 lg:grid-cols-3">
                {{-- NIK --}}
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Nomor Induk Kependudukan
                    </p>

                    <p class="mt-1 font-mono text-sm font-medium text-on-surface">
                        {{ $pasien->nik ?? '-' }}
                    </p>
                </div>

                {{-- Tanggal lahir --}}
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Tanggal Lahir
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pasien->tanggal_lahir
                            ? \Carbon\Carbon::parse($pasien->tanggal_lahir)->format('d M Y')
                            : '-' }}
                    </p>
                </div>

                {{-- Jenis kelamin --}}
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Jenis Kelamin
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pasien->jenis_kelamin === 'L'
                            ? 'Laki-laki'
                            : 'Perempuan' }}
                    </p>
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- Judul daftar dan filter --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-lg font-semibold text-on-surface">
                Daftar Dokumen Rawat Inap
            </h2>

            <p class="mt-1 text-sm text-on-surface-variant">
                Menampilkan riwayat rawat inap yang telah difinalisasi
                di blockchain.
            </p>
        </div>

        <form
            method="GET"
            action="{{ route(
                'kepala-rekam-medis.arsip.riwayat',
                $pasien->id_pasien
            ) }}"
            class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:items-end"
        >
            <div class="w-full sm:w-56">
                <label
                    for="tahun"
                    class="mb-2 block text-sm font-medium text-on-surface"
                >
                    Tahun Perawatan
                </label>

                <select
                    id="tahun"
                    name="tahun"
                    class="block w-full rounded-lg border border-outline-variant/40 bg-surface-container-lowest px-3 py-2.5 text-sm text-on-surface shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                >
                    <option value="">
                        Semua Tahun
                    </option>

                    @foreach($tahunTersedia as $tahunItem)
                        <option
                            value="{{ $tahunItem }}"
                            @selected($tahun === $tahunItem)
                        >
                            {{ $tahunItem }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-col gap-2 sm:flex-row">
                <x-ui.button
                    type="submit"
                    variant="primary"
                    class="w-full sm:w-auto"
                >
                    Terapkan
                </x-ui.button>

                @if($tahun !== null)
                    <x-ui.button
                        variant="secondary"
                        as="a"
                        href="{{ route(
                            'kepala-rekam-medis.arsip.riwayat',
                            $pasien->id_pasien
                        ) }}"
                        class="w-full sm:w-auto"
                    >
                        Reset
                    </x-ui.button>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel riwayat --}}
    <x-ui.card :noPadding="true">
        <x-ui.table
            :headers="[
                [
                    'label' => 'No.',
                    'classes' => 'w-16 text-center',
                ],
                [
                    'label' => 'No. Registrasi',
                    'classes' => 'w-44',
                ],
                [
                    'label' => 'Tanggal Masuk',
                    'classes' => 'w-44',
                ],
                [
                    'label' => 'Tanggal Keluar',
                    'classes' => 'w-44',
                ],
                'Ruangan / Bed',
                'DPJP',
                [
                    'label' => 'Aksi',
                    'classes' => 'w-24 text-center',
                ],
            ]"
        >
            @forelse($riwayats as $index => $item)
                <tr
                    class="align-middle transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Nomor urut --}}
                    <td class="whitespace-nowrap px-6 py-5 text-center text-sm text-on-surface-variant">
                        {{ $index + 1 }}
                    </td>

                    {{-- Nomor registrasi --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        <p class="font-semibold text-on-surface">
                            {{ $item->no_registrasi }}
                        </p>
                    </td>

                    {{-- Tanggal masuk --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        <p class="text-sm font-medium text-on-surface">
                            {{ $item->tanggal_masuk?->format('d M Y') ?? '-' }}
                        </p>

                        @if($item->tanggal_masuk)
                            <p class="mt-1 text-xs text-on-surface-variant">
                                {{ $item->tanggal_masuk->format('H:i') }} WIB
                            </p>
                        @endif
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

                    {{-- Ruangan dan bed --}}
                    <td class="whitespace-normal px-6 py-5">
                        <p class="text-sm font-medium text-on-surface">
                            {{ $item->kasur?->ruangan?->nama_ruangan ?? '-' }}
                        </p>

                        <p class="mt-1 text-xs text-on-surface-variant">
                            Bed {{ $item->kasur?->nomor_kasur ?? '-' }}
                        </p>
                    </td>

                    {{-- DPJP --}}
                    <td class="whitespace-normal px-6 py-5">
                        <p class="text-sm font-medium text-on-surface">
                            {{ $item->dpjp?->nama_lengkap ?? '-' }}
                        </p>
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center">
                            <x-ui.action-button
                                href="{{ route(
                                    'kepala-rekam-medis.arsip.show',
                                    $item->id_pendaftaran
                                ) }}"
                                color="blue"
                                title="Buka Dokumen dan Audit"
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
                                        d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"
                                    />
                                </svg>
                            </x-ui.action-button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center">
                        @if($tahun !== null)
                            <p class="text-sm font-medium text-on-surface">
                                Riwayat tidak ditemukan
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Tidak ada rekam medis final pada tahun
                                {{ $tahun }}.
                            </p>
                        @else
                            <p class="text-sm font-medium text-on-surface">
                                Belum ada riwayat rawat inap
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Pasien belum memiliki rekam medis rawat inap
                                yang berstatus final.
                            </p>
                        @endif
                    </td>
                </tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>

</x-layouts.app>