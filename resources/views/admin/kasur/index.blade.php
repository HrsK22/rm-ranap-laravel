<x-layouts.app title="Master Data Kasur">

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
            Daftar Kasur
        </h2>

        <p class="mt-1 text-sm leading-relaxed text-on-surface-variant sm:text-base">
            Kelola master data ketersediaan tempat tidur berdasarkan ruangan.
        </p>
    </section>

    {{-- Pencarian, filter, dan tombol tambah --}}
    <section class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

        <div class="flex w-full flex-col gap-3 sm:flex-row lg:max-w-2xl">

            {{-- Form pencarian --}}
            <form
                method="GET"
                action="{{ route('admin.kasur.index') }}"
                class="w-full flex-1"
            >
                {{-- Pertahankan filter kelas --}}
                @if((int) $kelasId > 0)
                    <input
                        type="hidden"
                        name="kelas"
                        value="{{ $kelasId }}"
                    >
                @endif

                {{-- Pertahankan filter ruangan --}}
                @if((int) $ruanganId > 0)
                    <input
                        type="hidden"
                        name="ruangan"
                        value="{{ $ruanganId }}"
                    >
                @endif

                {{-- Pertahankan filter status --}}
                @if(filled($status))
                    <input
                        type="hidden"
                        name="status"
                        value="{{ $status }}"
                    >
                @endif

                <x-ui.search-bar
                    name="search"
                    :value="$search"
                    placeholder="Cari nomor kasur atau nama ruangan..."
                />
            </form>

            {{-- Tombol filter --}}
            <x-ui.filter-button
                targetId="filterKasurModal"
                :activeCount="
                    ((int) $kelasId > 0 ? 1 : 0)
                    + ((int) $ruanganId > 0 ? 1 : 0)
                    + (filled($status) ? 1 : 0)
                "
            />
        </div>

        {{-- Tombol tambah kasur --}}
        <x-ui.button
            variant="primary"
            as="a"
            href="{{ route('admin.kasur.create') }}"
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

            <span>Tambah Kasur</span>
        </x-ui.button>
    </section>

    {{-- Tabel kasur --}}
    <x-ui.card :noPadding="true">
        <x-ui.table
            :headers="[
                ['label' => 'No', 'classes' => 'w-20 text-center'],
                'Nomor Kasur',
                'Ruangan',
                'Kelas',
                'Status',
                ['label' => 'Aksi', 'classes' => 'text-center']
            ]"
        >
            @forelse($kasurs as $index => $k)
                <tr
                    class="transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Nomor urut --}}
                    <td class="whitespace-nowrap px-6 py-5 text-center text-sm text-on-surface-variant">
                        {{ $kasurs->firstItem() + $index }}
                    </td>

                    {{-- Nomor kasur --}}
                    <td class="whitespace-nowrap px-6 py-5 font-semibold text-on-surface">
                        {{ $k->nomor_kasur }}
                    </td>

                    {{-- Ruangan --}}
                    <td class="px-6 py-5 font-medium text-on-surface">
                        {{ $k->ruangan->nama_ruangan ?? '-' }}
                    </td>

                    {{-- Kelas --}}
                    <td class="px-6 py-5">
                        <x-ui.badge color="blue">
                            {{ $k->ruangan?->kelas?->nama_kelas ?? 'Tanpa Kelas' }}
                        </x-ui.badge>
                    </td>

                    {{-- Status --}}
                    <td class="px-6 py-5">
                        @if($k->status === 'Tersedia')
                            <x-ui.badge color="green">
                                Tersedia
                            </x-ui.badge>
                        @else
                            <x-ui.badge color="red">
                                Terisi
                            </x-ui.badge>
                        @endif
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center gap-2">
                            <x-ui.action-button
                                href="{{ route('admin.kasur.edit', $k->id_kasur) }}"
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
                                action="{{ route('admin.kasur.destroy', $k->id_kasur) }}"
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
                            @if(
                                filled($search)
                                || (int) $kelasId > 0
                                || (int) $ruanganId > 0
                                || filled($status)
                            )
                                Kasur tidak ditemukan
                            @else
                                Belum ada data kasur
                            @endif
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            @if(
                                filled($search)
                                || (int) $kelasId > 0
                                || (int) $ruanganId > 0
                                || filled($status)
                            )
                                Tidak ada kasur yang sesuai dengan pencarian atau filter yang dipilih.
                            @else
                                Data kasur yang ditambahkan akan ditampilkan di sini.
                            @endif
                        </p>
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-slot:footer>
            {{ $kasurs->links('components.ui.pagination') }}
        </x-slot:footer>
    </x-ui.card>

    {{-- Modal filter kasur --}}
    <x-ui.modal
        id="filterKasurModal"
        title="Filter Kasur"
    >
        <form
            id="filterKasurForm"
            method="GET"
            action="{{ route('admin.kasur.index') }}"
        >
            {{-- Pertahankan pencarian --}}
            @if(filled($search))
                <input
                    type="hidden"
                    name="search"
                    value="{{ $search }}"
                >
            @endif

            <div class="space-y-5">

                {{-- Filter kelas --}}
                <x-forms.select
                    name="kelas"
                    label="Kelas Perawatan"
                >
                    <option value="">
                        Semua Kelas
                    </option>

                    @foreach($kelasOptions as $kelasOption)
                        <option
                            value="{{ $kelasOption->id_kelas }}"
                            {{ (int) $kelasId === (int) $kelasOption->id_kelas ? 'selected' : '' }}
                        >
                            {{ $kelasOption->nama_kelas }}
                        </option>
                    @endforeach
                </x-forms.select>

                {{-- Filter ruangan --}}
                <x-forms.select
                    name="ruangan"
                    label="Ruangan"
                >
                    <option value="">
                        Semua Ruangan
                    </option>

                    @foreach($ruanganOptions as $ruanganOption)
                        <option
                            value="{{ $ruanganOption->id_ruangan }}"
                            data-kelas-id="{{ $ruanganOption->id_kelas }}"
                            {{ (int) $ruanganId === (int) $ruanganOption->id_ruangan ? 'selected' : '' }}
                        >
                            {{ $ruanganOption->nama_ruangan }}
                        </option>
                    @endforeach
                </x-forms.select>

                {{-- Filter status --}}
                <x-forms.select
                    name="status"
                    label="Status Kasur"
                >
                    <option value="">
                        Semua Status
                    </option>

                    @foreach($statusOptions as $statusOption)
                        <option
                            value="{{ $statusOption }}"
                            {{ $status === $statusOption ? 'selected' : '' }}
                        >
                            {{ $statusOption }}
                        </option>
                    @endforeach
                </x-forms.select>
            </div>
        </form>

        <x-slot:footer>
            {{-- Reset hanya filter, pencarian tetap dipertahankan --}}
            <a
                href="{{ route('admin.kasur.index', array_filter([
                    'search' => $search
                ])) }}"
                class="inline-flex w-full items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-2.5 text-sm font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-high focus:outline-none focus-visible:ring-2 focus-visible:ring-outline-variant/50 sm:w-auto"
            >
                Reset Filter
            </a>

            <button
                type="submit"
                form="filterKasurForm"
                class="inline-flex w-full items-center justify-center rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary transition-colors hover:bg-on-primary-fixed-variant focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 sm:w-auto"
            >
                Terapkan Filter
            </button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Modal konfirmasi hapus --}}
    <x-ui.modal-delete />

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const kelasSelect = document.getElementById('kelas');
            const ruanganSelect = document.getElementById('ruangan');

            if (!kelasSelect || !ruanganSelect) {
                return;
            }

            /*
            * Simpan seluruh pilihan ruangan sebelum select disaring.
            * Data ini tetap tersedia ketika pengguna mengganti kelas.
            */
            const semuaRuangan = Array.from(ruanganSelect.options).map(function (option) {
                return {
                    value: option.value,
                    label: option.textContent.trim(),
                    kelasId: option.dataset.kelasId ?? '',
                };
            });

            function tampilkanRuanganSesuaiKelas(resetRuangan = false) {
                const kelasTerpilih = kelasSelect.value;
                const ruanganSebelumnya = resetRuangan
                    ? ''
                    : ruanganSelect.value;

                const ruanganTersaring = semuaRuangan.filter(function (ruangan) {
                    /*
                    * Option kosong adalah "Semua Ruangan".
                    * Jika kelas kosong, tampilkan seluruh ruangan.
                    */
                    return ruangan.value === ''
                        || kelasTerpilih === ''
                        || ruangan.kelasId === kelasTerpilih;
                });

                ruanganSelect.innerHTML = '';

                ruanganTersaring.forEach(function (ruangan) {
                    const option = document.createElement('option');

                    option.value = ruangan.value;
                    option.textContent = ruangan.label;

                    if (ruangan.kelasId !== '') {
                        option.dataset.kelasId = ruangan.kelasId;
                    }

                    ruanganSelect.appendChild(option);
                });

                /*
                * Pertahankan pilihan ketika halaman dimuat dari hasil filter.
                * Saat kelas diubah pengguna, ruangan di-reset.
                */
                const pilihanMasihTersedia = ruanganTersaring.some(function (ruangan) {
                    return ruangan.value === ruanganSebelumnya;
                });

                ruanganSelect.value = pilihanMasihTersedia
                    ? ruanganSebelumnya
                    : '';
            }

            /*
            * Jalankan saat halaman pertama kali dimuat.
            * Pilihan ruangan dari query filter tetap dipertahankan.
            */
            tampilkanRuanganSesuaiKelas(false);

            /*
            * Saat kelas berubah, tampilkan hanya ruangan kelas tersebut
            * dan kembalikan pilihan ke "Semua Ruangan".
            */
            kelasSelect.addEventListener('change', function () {
                tampilkanRuanganSesuaiKelas(true);
            });
        });
    </script>

</x-layouts.app>