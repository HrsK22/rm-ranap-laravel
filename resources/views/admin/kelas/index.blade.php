<x-layouts.app title="Master Data Kelas">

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
            Daftar Kelas Perawatan
        </h2>

        <p class="mt-1 text-sm leading-relaxed text-on-surface-variant sm:text-base">
            Kelola master data tingkat kelas perawatan di rumah sakit.
        </p>
    </section>

    {{-- Pencarian dan tombol tambah --}}
    <section
        class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
    >
        <form
            method="GET"
            action="{{ route('admin.kelas.index') }}"
            class="w-full sm:max-w-md"
        >
            <x-ui.search-bar
                name="search"
                :value="$search"
                placeholder="Cari nama kelas..."
            />
        </form>

        <x-ui.button
            variant="primary"
            as="a"
            href="{{ route('admin.kelas.create') }}"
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

            <span>Tambah Kelas</span>
        </x-ui.button>
    </section>

    {{-- Tabel kelas --}}
    <x-ui.card :noPadding="true">
        <x-ui.table
            :headers="[
                ['label' => 'No', 'classes' => 'w-20 text-center'],
                'Nama Kelas',
                ['label' => 'Aksi', 'classes' => 'text-center']
            ]"
        >
            @forelse($kelass as $index => $k)
                <tr
                    class="transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    <td class="whitespace-nowrap px-6 py-5 text-center text-sm text-on-surface-variant">
                        {{ $kelass->firstItem() + $index }}
                    </td>

                    <td class="px-6 py-5 font-semibold text-on-surface">
                        {{ $k->nama_kelas }}
                    </td>

                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center gap-2">
                            <x-ui.action-button
                                href="{{ route('admin.kelas.edit', $k->id_kelas) }}"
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
                                action="{{ route('admin.kelas.destroy', $k->id_kelas) }}"
                            />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td
                        colspan="3"
                        class="px-6 py-12 text-center"
                    >
                        <div class="flex flex-col items-center">
                            <div
                                class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-surface-container text-outline"
                                aria-hidden="true"
                            >
                                <span class="material-symbols-outlined">
                                    search_off
                                </span>
                            </div>

                            <p class="text-sm font-medium text-on-surface">
                                @if(filled($search))
                                    Kelas tidak ditemukan
                                @else
                                    Belum ada data kelas
                                @endif
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                @if(filled($search))
                                    Tidak ada kelas yang sesuai dengan pencarian
                                    “{{ $search }}”.
                                @else
                                    Data kelas yang ditambahkan akan ditampilkan di sini.
                                @endif
                            </p>
                        </div>
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-slot:footer>
            {{ $kelass->links('components.ui.pagination') }}
        </x-slot:footer>
    </x-ui.card>

    {{-- Modal konfirmasi hapus --}}
    <x-ui.modal-delete />

</x-layouts.app>