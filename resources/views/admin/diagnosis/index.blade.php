<x-layouts.app title="Master Kode ICD-10">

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
            Katalog Diagnosis
        </h2>

        <p class="mt-1 text-sm leading-relaxed text-on-surface-variant sm:text-base">
            Kelola master data klasifikasi penyakit berdasarkan standar ICD-10.
        </p>
    </section>

    {{-- Pencarian dan tombol tambah --}}
    <section
        class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
    >
        <form
            method="GET"
            action="{{ route('admin.diagnosis.index') }}"
            class="w-full sm:max-w-md"
        >
            <x-ui.search-bar
                name="search"
                :value="$search"
                placeholder="Cari kode atau nama diagnosis..."
            />
        </form>

        <x-ui.button
            variant="primary"
            as="a"
            href="{{ route('admin.diagnosis.create') }}"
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

            <span>Tambah Diagnosis</span>
        </x-ui.button>
    </section>

    {{-- Tabel diagnosis --}}
    <x-ui.card :noPadding="true">
        <x-ui.table
            :headers="[
                ['label' => 'No', 'classes' => 'w-20 text-center'],
                'Kode ICD',
                'Nama Penyakit / Diagnosis',
                ['label' => 'Aksi', 'classes' => 'text-center']
            ]"
        >
            @forelse($diagnosis_data as $index => $d)
                <tr
                    class="transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Nomor urut --}}
                    <td class="whitespace-nowrap px-6 py-5 text-center text-sm text-on-surface-variant">
                        {{ $diagnosis_data->firstItem() + $index }}
                    </td>

                    {{-- Kode ICD --}}
                    <td class="whitespace-nowrap px-6 py-5 font-semibold text-primary">
                        {{ $d->kode }}
                    </td>

                    {{-- Nama diagnosis --}}
                    <td class="px-6 py-5 text-sm text-on-surface">
                        {{ $d->nama_diagnosis }}
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center gap-2">
                            <x-ui.action-button
                                href="{{ route('admin.diagnosis.edit', $d->id_diagnosis) }}"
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
                                action="{{ route('admin.diagnosis.destroy', $d->id_diagnosis) }}"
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
                            @if(filled($search))
                                Diagnosis tidak ditemukan
                            @else
                                Belum ada data diagnosis
                            @endif
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            @if(filled($search))
                                Tidak ada diagnosis yang sesuai dengan pencarian
                                “{{ $search }}”.
                            @else
                                Data diagnosis yang ditambahkan akan ditampilkan di sini.
                            @endif
                        </p>
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-slot:footer>
            {{ $diagnosis_data->links('components.ui.pagination') }}
        </x-slot:footer>
    </x-ui.card>

    {{-- Modal konfirmasi hapus --}}
    <x-ui.modal-delete />

</x-layouts.app>