<x-layouts.app title="Data Pasien Rekam Medis">

    {{-- Notifikasi berhasil --}}
    @if(session('success'))
        <div
            class="mb-6 flex items-start gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-700"
            role="alert"
        >
            <svg
                class="mt-0.5 h-5 w-5 shrink-0"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M5 13l4 4L19 7"
                />
            </svg>

            <p class="text-sm font-medium leading-relaxed">
                {{ session('success') }}
            </p>
        </div>
    @endif

    {{-- Notifikasi gagal --}}
    @if($errors->any())
        <div
            class="mb-6 flex items-start gap-3 rounded-lg border border-error/20 bg-error-container px-4 py-3 text-error"
            role="alert"
        >
            <svg
                class="mt-0.5 h-5 w-5 shrink-0"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                />
            </svg>

            <p class="text-sm font-medium leading-relaxed">
                {{ $errors->first() }}
            </p>
        </div>
    @endif

    {{-- Judul halaman --}}
    <section class="mb-6">
        <h2 class="text-2xl font-semibold leading-tight text-on-surface sm:text-[28px]">
            Daftar Pasien
        </h2>

        <p class="mt-1 text-sm leading-relaxed text-on-surface-variant sm:text-base">
            Kelola data demografi dan identitas pasien rumah sakit.
        </p>
    </section>

    {{-- Pencarian dan tombol tambah --}}
    <section class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        {{-- Form pencarian --}}
        <form
            method="GET"
            action="{{ route('admisi.pasien.index') }}"
            class="w-full sm:max-w-md"
        >
            <x-ui.search-bar
                name="search"
                :value="request('search')"
                placeholder="Cari nomor RM, NIK, atau nama pasien..."
            />
        </form>

        {{-- Tombol tambah pasien --}}
        <x-ui.button
            variant="primary"
            as="a"
            href="{{ route('admisi.pasien.create') }}"
            class="w-full shrink-0 sm:w-auto"
        >
            <svg
                class="h-5 w-5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M12 4v16m8-8H4"
                />
            </svg>

            <span>Tambah Pasien</span>
        </x-ui.button>
    </section>

    {{-- Tabel pasien --}}
    <x-ui.card :noPadding="true">
        <x-ui.table
            :headers="[
                ['label' => 'No', 'classes' => 'w-20 text-center'],
                'No. RM',
                'Identitas',
                'Jenis Kelamin',
                'Kontak',
                ['label' => 'Aksi', 'classes' => 'text-center']
            ]"
        >
            @forelse($pasiens as $index => $p)
                <tr
                    class="transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Nomor urut --}}
                    <td class="whitespace-nowrap px-6 py-5 text-center text-sm text-on-surface-variant">
                        {{ $pasiens->firstItem() + $index }}
                    </td>

                    {{-- Nomor rekam medis --}}
                    <td class="whitespace-nowrap px-6 py-5 font-semibold text-on-surface">
                        {{ $p->no_rm }}
                    </td>

                    {{-- Identitas pasien --}}
                    <td class="px-6 py-5">
                        <p class="font-medium text-on-surface">
                            {{ $p->nama_lengkap }}
                        </p>

                        <p class="mt-1 text-xs text-on-surface-variant">
                            NIK: {{ $p->nik }}
                        </p>
                    </td>

                    {{-- Jenis kelamin --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        @if($p->jenis_kelamin === 'L')
                            <x-ui.badge color="blue">
                                Laki-Laki
                            </x-ui.badge>
                        @elseif($p->jenis_kelamin === 'P')
                            <x-ui.badge color="pink">
                                Perempuan
                            </x-ui.badge>
                        @else
                            <span class="text-sm text-on-surface-variant">
                                -
                            </span>
                        @endif
                    </td>

                    {{-- Kontak --}}
                    <td class="whitespace-nowrap px-6 py-5 text-sm text-on-surface-variant">
                        {{ $p->no_telepon ?? '-' }}
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center gap-2">
                            <x-ui.action-button
                                href="{{ route('admisi.pasien.edit', $p->id_pasien) }}"
                                color="yellow"
                                title="Edit Data"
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
                                        d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"
                                    />
                                </svg>
                            </x-ui.action-button>

                            <x-ui.delete-button
                                action="{{ route('admisi.pasien.destroy', $p->id_pasien) }}"
                            />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td
                        colspan="6"
                        class="px-6 py-12 text-center"
                    >
                        <p class="text-sm font-medium text-on-surface">
                            @if(filled(request('search')))
                                Pasien tidak ditemukan
                            @else
                                Belum ada data pasien
                            @endif
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            @if(filled(request('search')))
                                Tidak ada pasien yang sesuai dengan pencarian.
                            @else
                                Data pasien yang ditambahkan akan ditampilkan di sini.
                            @endif
                        </p>
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-slot:footer>
            {{ $pasiens->links('components.ui.pagination') }}
        </x-slot:footer>
    </x-ui.card>

    {{-- Modal konfirmasi hapus --}}
    <x-ui.modal-delete />

</x-layouts.app>