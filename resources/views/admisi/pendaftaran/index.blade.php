<x-layouts.app title="Data Pendaftaran Rawat Inap">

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
    @if(session('error'))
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
                {{ session('error') }}
            </p>
        </div>
    @endif

    {{-- Judul halaman --}}
    <section class="mb-6">
        <h2 class="text-2xl font-semibold leading-tight text-on-surface sm:text-[28px]">
            Daftar Pendaftaran Rawat Inap
        </h2>

        <p class="mt-1 text-sm leading-relaxed text-on-surface-variant sm:text-base">
            Kelola pendaftaran pasien, penempatan ruangan, kasur, dan dokter penanggung jawab.
        </p>
    </section>

    {{-- Pencarian, filter, dan tombol tambah --}}
    <section class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

        <div class="flex w-full flex-col gap-3 sm:flex-row lg:max-w-2xl">

            {{-- Form pencarian --}}
            <form
                method="GET"
                action="{{ route('admisi.pendaftaran.index') }}"
                class="w-full flex-1"
            >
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
                    placeholder="Cari nomor registrasi, RM, atau nama pasien..."
                />
            </form>

            {{-- Tombol filter --}}
            <x-ui.filter-button
                targetId="filterPendaftaranModal"
                :activeCount="filled($status) ? 1 : 0"
            />
        </div>

        {{-- Tombol pendaftaran baru --}}
        <x-ui.button
            variant="primary"
            as="a"
            href="{{ route('admisi.pendaftaran.create') }}"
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

            <span>Pendaftaran Baru</span>
        </x-ui.button>
    </section>

    {{-- Tabel pendaftaran --}}
    <x-ui.card :noPadding="true">
        <x-ui.table
            :headers="[
                ['label' => 'No', 'classes' => 'w-20 text-center'],
                'No. Registrasi',
                'Pasien',
                'Ruangan / Kasur',
                'DPJP',
                'Tanggal Masuk',
                'Status',
                ['label' => 'Aksi', 'classes' => 'text-center']
            ]"
        >
            @forelse($pendaftarans as $index => $item)
                <tr
                    class="transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Nomor urut --}}
                    <td class="whitespace-nowrap px-6 py-5 text-center text-sm text-on-surface-variant">
                        {{ $pendaftarans->firstItem() + $index }}
                    </td>

                    {{-- Nomor registrasi --}}
                    <td class="whitespace-nowrap px-6 py-5 font-semibold text-on-surface">
                        {{ $item->no_registrasi }}
                    </td>

                    {{-- Pasien --}}
                    <td class="px-6 py-5">
                        <p class="font-medium text-on-surface">
                            {{ $item->pasien->nama_lengkap ?? '-' }}
                        </p>

                        <p class="mt-1 text-xs text-on-surface-variant">
                            RM: {{ $item->pasien->no_rm ?? '-' }}
                        </p>
                    </td>

                    {{-- Ruangan dan kasur --}}
                    <td class="px-6 py-5">
                        <p class="font-medium text-on-surface">
                            {{ $item->kasur->ruangan->nama_ruangan ?? '-' }}
                        </p>

                        <p class="mt-1 text-xs text-on-surface-variant">
                            Bed: {{ $item->kasur->nomor_kasur ?? '-' }}
                        </p>
                    </td>

                    {{-- DPJP --}}
                    <td class="px-6 py-5 font-medium text-on-surface">
                        {{ $item->dpjp->nama_lengkap ?? '-' }}
                    </td>

                    {{-- Tanggal masuk --}}
                    <td class="whitespace-nowrap px-6 py-5 text-sm text-on-surface-variant">
                        {{ $item->tanggal_masuk->format('d M Y, H:i') }}
                    </td>

                    {{-- Status perawatan --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        @if($item->status_perawatan === 'Dirawat')
                            <x-ui.badge color="blue">
                                Dirawat
                            </x-ui.badge>
                        @elseif($item->status_perawatan === 'Selesai')
                            <x-ui.badge color="green">
                                Selesai
                            </x-ui.badge>
                        @elseif($item->status_perawatan === 'Dibatalkan')
                            <x-ui.badge color="red">
                                Dibatalkan
                            </x-ui.badge>
                        @else
                            <x-ui.badge color="gray">
                                {{ $item->status_perawatan }}
                            </x-ui.badge>
                        @endif
                    </td>
                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center gap-2">
                            @if($item->status_perawatan === 'Dirawat')
                                {{-- Edit pendaftaran --}}
                                <x-ui.action-button
                                    href="{{ route('admisi.pendaftaran.edit', $item->id_pendaftaran) }}"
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

                                {{-- Batalkan pendaftaran --}}
                                <x-ui.action-button
                                    type="button"
                                    color="red"
                                    title="Batalkan Pendaftaran"
                                    onclick="openCancelModal('{{ route('admisi.pendaftaran.cancel', $item->id_pendaftaran) }}')"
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
                                            d="M10 14l2-2m0 0l2-2m-2 2-2-2m2 2 2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"
                                        />
                                    </svg>
                                </x-ui.action-button>
                            @else
                                <span class="text-sm text-on-surface-variant">
                                    -
                                </span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td
                        colspan="8"
                        class="px-6 py-12 text-center"
                    >
                        <p class="text-sm font-medium text-on-surface">
                            @if(filled($search) || filled($status))
                                Pendaftaran tidak ditemukan
                            @else
                                Belum ada data pendaftaran
                            @endif
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            @if(filled($search) || filled($status))
                                Tidak ada pendaftaran yang sesuai dengan pencarian atau filter yang dipilih.
                            @else
                                Data pendaftaran pasien yang dibuat akan ditampilkan di sini.
                            @endif
                        </p>
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-slot:footer>
            {{ $pendaftarans->links('components.ui.pagination') }}
        </x-slot:footer>
    </x-ui.card>

    {{-- Modal filter pendaftaran --}}
    <x-ui.modal
        id="filterPendaftaranModal"
        title="Filter Pendaftaran"
    >
        <form
            id="filterPendaftaranForm"
            method="GET"
            action="{{ route('admisi.pendaftaran.index') }}"
        >
            {{-- Pertahankan pencarian --}}
            @if(filled($search))
                <input
                    type="hidden"
                    name="search"
                    value="{{ $search }}"
                >
            @endif

            <div>
                <p class="mb-3 text-sm font-semibold text-on-surface">
                    Status Perawatan
                </p>

                <div class="space-y-3">
                    <x-forms.radio-option
                        id="status-semua"
                        name="status"
                        value=""
                        label="Semua Status"
                        :checked="blank($status)"
                    />

                    @foreach($statusOptions as $statusOption)
                        <x-forms.radio-option
                            id="status-{{ strtolower($statusOption) }}"
                            name="status"
                            value="{{ $statusOption }}"
                            label="{{ $statusOption }}"
                            :checked="$status === $statusOption"
                        />
                    @endforeach
                </div>
            </div>
        </form>

        <x-slot:footer>
            {{-- Reset filter dan pertahankan pencarian --}}
            <a
                href="{{ route('admisi.pendaftaran.index', array_filter([
                    'search' => $search
                ])) }}"
                class="inline-flex w-full items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-2.5 text-sm font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-high focus:outline-none focus-visible:ring-2 focus-visible:ring-outline-variant/50 sm:w-auto"
            >
                Reset Filter
            </a>

            <button
                type="submit"
                form="filterPendaftaranForm"
                class="inline-flex w-full items-center justify-center rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary transition-colors hover:bg-on-primary-fixed-variant focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 sm:w-auto"
            >
                Terapkan Filter
            </button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Modal konfirmasi pembatalan --}}
    <x-ui.modal
        id="modalCancel"
        title="Konfirmasi Pembatalan"
    >
        <div class="space-y-4">
            <p class="text-sm leading-relaxed text-on-surface-variant">
                Apakah Anda yakin ingin membatalkan pendaftaran ini?
            </p>

            <div
                class="flex items-start gap-3 rounded-lg border border-error/20 bg-error-container px-4 py-3"
            >
                <svg
                    class="mt-0.5 h-5 w-5 shrink-0 text-error"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M12 9v2m0 4h.01M5.07 19h13.86a2 2 0 001.74-2.98L13.74 4a2 2 0 00-3.48 0L3.33 16.02A2 2 0 005.07 19z"
                    />
                </svg>

                <p class="text-sm font-medium leading-relaxed text-error">
                    Pasien akan dibatalkan perawatannya dan kasur akan dikembalikan
                    ke status Tersedia. Data rekam jejak tidak akan dihapus permanen.
                </p>
            </div>
        </div>

        {{-- Form pembatalan --}}
        <form
            id="formCancel"
            method="POST"
            action=""
        >
            @csrf
            @method('PATCH')
        </form>

        <x-slot:footer>
            <x-ui.button
                type="button"
                variant="secondary"
                onclick="closeCancelModal()"
                class="w-full sm:w-auto"
            >
                Tutup
            </x-ui.button>

            <x-ui.button
                type="submit"
                variant="danger"
                form="formCancel"
                class="w-full sm:w-auto"
            >
                Ya, Batalkan
            </x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    @push('scripts')
        <script>
            function openCancelModal(url) {
                const form = document.getElementById('formCancel');
                const modal = document.getElementById('modalCancel');

                if (!form || !modal) {
                    return;
                }

                form.action = url;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }

            function closeCancelModal() {
                const modal = document.getElementById('modalCancel');

                if (!modal) {
                    return;
                }

                modal.classList.remove('flex');
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }
        </script>
    @endpush

</x-layouts.app>