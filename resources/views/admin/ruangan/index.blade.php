<x-layouts.app title="Master Data Ruangan">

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
            Daftar Ruangan
        </h2>

        <p class="mt-1 text-sm leading-relaxed text-on-surface-variant sm:text-base">
            Kelola master data ruangan berdasarkan kelas perawatan.
        </p>
    </section>

    {{-- Pencarian, filter, dan tombol tambah --}}
    <section
        class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
    >
        <div class="flex w-full flex-col gap-3 sm:flex-row lg:max-w-2xl">

            {{-- Form pencarian --}}
            <form
                method="GET"
                action="{{ route('admin.ruangan.index') }}"
                class="w-full flex-1"
            >
                {{-- Pertahankan filter kelas saat pencarian dijalankan --}}
                @if((int) $kelasId > 0)
                    <input
                        type="hidden"
                        name="kelas"
                        value="{{ $kelasId }}"
                    >
                @endif

                <x-ui.search-bar
                    name="search"
                    :value="$search"
                    placeholder="Cari nama ruangan..."
                />
            </form>

            {{-- Tombol filter --}}
            <x-ui.filter-button
                targetId="filterRuanganModal"
                :activeCount="(int) $kelasId > 0 ? 1 : 0"
                class="w-full shrink-0 sm:w-auto"
            />
        </div>

        {{-- Tombol tambah --}}
        <x-ui.button
            variant="primary"
            as="a"
            href="{{ route('admin.ruangan.create') }}"
            class="w-full shrink-0 lg:w-auto"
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

            <span>Tambah Ruangan</span>
        </x-ui.button>
    </section>

    {{-- Tabel ruangan --}}
    <x-ui.card :noPadding="true">
        <x-ui.table
            :headers="[
                ['label' => 'No', 'classes' => 'w-20 text-center'],
                'Nama Ruangan',
                'Kelas Perawatan',
                ['label' => 'Aksi', 'classes' => 'text-center']
            ]"
        >
            @forelse($ruangans as $index => $r)
                <tr
                    class="transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Nomor urut --}}
                    <td class="whitespace-nowrap px-6 py-5 text-center text-sm text-on-surface-variant">
                        {{ $ruangans->firstItem() + $index }}
                    </td>

                    {{-- Nama ruangan --}}
                    <td class="px-6 py-5 font-semibold text-on-surface">
                        {{ $r->nama_ruangan }}
                    </td>

                    {{-- Kelas perawatan --}}
                    <td class="px-6 py-5">
                        <x-ui.badge color="blue">
                            {{ $r->kelas->nama_kelas ?? 'Tanpa Kelas' }}
                        </x-ui.badge>
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center gap-2">
                            <x-ui.action-button
                                href="{{ route('admin.ruangan.edit', $r->id_ruangan) }}"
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
                                action="{{ route('admin.ruangan.destroy', $r->id_ruangan) }}"
                            />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td
                        colspan="4"
                        class="px-6 py-12 text-center"
                    >
                        <p class="text-sm font-medium text-on-surface">
                            @if(filled($search) || (int) $kelasId > 0)
                                Ruangan tidak ditemukan
                            @else
                                Belum ada data ruangan
                            @endif
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            @if(filled($search) || (int) $kelasId > 0)
                                Tidak ada ruangan yang sesuai dengan pencarian atau filter yang dipilih.
                            @else
                                Data ruangan yang ditambahkan akan ditampilkan di sini.
                            @endif
                        </p>
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-slot:footer>
            {{ $ruangans->links('components.ui.pagination') }}
        </x-slot:footer>
    </x-ui.card>

    {{-- Modal filter ruangan --}}
    <x-ui.modal
        id="filterRuanganModal"
        title="Filter Ruangan"
    >
        <form
            id="filterRuanganForm"
            method="GET"
            action="{{ route('admin.ruangan.index') }}"
        >
            {{-- Pertahankan pencarian saat filter diterapkan --}}
            @if(filled($search))
                <input
                    type="hidden"
                    name="search"
                    value="{{ $search }}"
                >
            @endif

            <fieldset>
                <legend class="mb-3 text-sm font-semibold text-on-surface">
                    Kelas Perawatan
                </legend>

                <div class="space-y-2">
                    <x-forms.radio-option
                        id="kelas-semua"
                        name="kelas"
                        value=""
                        label="Semua Kelas"
                        :checked="(int) $kelasId === 0"
                    />

                    @foreach($kelasOptions as $kelasOption)
                        <x-forms.radio-option
                            name="kelas"
                            :value="$kelasOption->id_kelas"
                            :label="$kelasOption->nama_kelas"
                            :checked="(int) $kelasId === (int) $kelasOption->id_kelas"
                        />
                    @endforeach
                </div>
            </fieldset>
        </form>

        <x-slot:footer>
            {{-- Reset hanya filter kelas --}}
            <a
                href="{{ route('admin.ruangan.index', array_filter([
                    'search' => $search
                ])) }}"
                class="inline-flex w-full items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-2.5 text-sm font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-high focus:outline-none focus-visible:ring-2 focus-visible:ring-outline-variant/50 sm:w-auto"
            >
                Reset Filter
            </a>

            <button
                type="submit"
                form="filterRuanganForm"
                class="inline-flex w-full items-center justify-center rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary transition-colors hover:bg-on-primary-fixed-variant focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 sm:w-auto"
            >
                Terapkan Filter
            </button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Modal konfirmasi hapus --}}
    <x-ui.modal-delete />

</x-layouts.app>