<x-layouts.app title="Tambah Pendaftaran">

    <div class="w-full">
        <x-ui.card
            title="Form Pendaftaran Rawat Inap"
            description="Pilih pasien, kasur yang tersedia, dokter DPJP, dan waktu masuk rawat inap."
        >
            <form
                action="{{ route('admisi.pendaftaran.store') }}"
                method="POST"
                class="space-y-10"
            >
                @csrf

                {{-- Identitas Pasien dan Penempatan --}}
                <section aria-labelledby="identitas-penempatan-title">
                    <div class="mb-6 flex items-center gap-3">
                        <span
                            class="h-1 w-12 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></span>

                        <h3
                            id="identitas-penempatan-title"
                            class="shrink-0 text-sm font-bold uppercase tracking-wider text-on-surface"
                        >
                            Identitas & Penempatan
                        </h3>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                        {{-- Pilihan pasien --}}
                        <div>
                            <label
                                for="pasien_display"
                                class="mb-2 block text-sm font-semibold text-on-surface"
                            >
                                Pasien
                            </label>

                            <div class="flex flex-col gap-2 sm:flex-row">
                                <div class="relative min-w-0 flex-1">
                                    <div
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                                        aria-hidden="true"
                                    >
                                        <svg
                                            class="h-5 w-5 text-outline"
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

                                    <input
                                        type="hidden"
                                        name="id_pasien"
                                        id="id_pasien"
                                        value="{{ old('id_pasien') }}"
                                    >

                                    @php
                                        $oldPasien = old('id_pasien')
                                            ? $pasiens->firstWhere('id_pasien', old('id_pasien'))
                                            : null;

                                        $oldPasienText = $oldPasien
                                            ? $oldPasien->no_rm . ' - ' . $oldPasien->nama_lengkap
                                            : '';
                                    @endphp

                                    <input
                                        type="text"
                                        id="pasien_display"
                                        value="{{ $oldPasienText }}"
                                        placeholder="Klik tombol cari untuk memilih pasien..."
                                        readonly
                                        class="w-full cursor-not-allowed rounded-lg border py-2.5 pl-10 pr-4 text-sm text-on-surface outline-none transition-colors
                                            {{ $errors->has('id_pasien')
                                                ? 'border-error bg-error-container/30'
                                                : 'border-outline-variant bg-surface-container-low'
                                            }}"
                                    >
                                </div>

                                <x-ui.button
                                    type="button"
                                    variant="secondary"
                                    onclick="openSelectModal('modalPasien', 'searchPasien')"
                                    class="w-full shrink-0 whitespace-nowrap sm:w-auto"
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
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                        />
                                    </svg>

                                    <span>Cari</span>
                                </x-ui.button>
                            </div>

                            @error('id_pasien')
                                <p class="mt-1.5 text-sm text-error">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Pilihan ruangan dan kasur --}}
                        <div>
                            <label
                                for="kasur_display"
                                class="mb-2 block text-sm font-semibold text-on-surface"
                            >
                                Ruangan & Kasur
                            </label>

                            <div class="flex flex-col gap-2 sm:flex-row">
                                <div class="relative min-w-0 flex-1">
                                    <div
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                                        aria-hidden="true"
                                    >
                                        <svg
                                            class="h-5 w-5 text-outline"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M3 8v10M21 8v10M3 14h18M5 10h4v4H5zM11 10h8v4h-8z"
                                            />
                                        </svg>
                                    </div>

                                    <input
                                        type="hidden"
                                        name="id_kasur"
                                        id="id_kasur"
                                        value="{{ old('id_kasur') }}"
                                    >

                                    @php
                                        $oldKasur = old('id_kasur')
                                            ? $kasurs->firstWhere('id_kasur', old('id_kasur'))
                                            : null;

                                        $oldKasurText = $oldKasur
                                            ? ($oldKasur->ruangan->nama_ruangan ?? '')
                                                . ' - Bed '
                                                . $oldKasur->nomor_kasur
                                            : '';
                                    @endphp

                                    <input
                                        type="text"
                                        id="kasur_display"
                                        value="{{ $oldKasurText }}"
                                        placeholder="Klik tombol cari untuk memilih kasur..."
                                        readonly
                                        class="w-full cursor-not-allowed rounded-lg border py-2.5 pl-10 pr-4 text-sm text-on-surface outline-none transition-colors
                                            {{ $errors->has('id_kasur')
                                                ? 'border-error bg-error-container/30'
                                                : 'border-outline-variant bg-surface-container-low'
                                            }}"
                                    >
                                </div>

                                <x-ui.button
                                    type="button"
                                    variant="secondary"
                                    onclick="openSelectModal('modalKasur', 'searchKasur')"
                                    class="w-full shrink-0 whitespace-nowrap sm:w-auto"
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
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                        />
                                    </svg>

                                    <span>Cari</span>
                                </x-ui.button>
                            </div>

                            @error('id_kasur')
                                <p class="mt-1.5 text-sm text-error">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                    </div>
                </section>

                {{-- Penanggung Jawab dan Waktu Masuk --}}
                <section aria-labelledby="penanggung-jawab-title">
                    <div class="mb-6 flex items-center gap-3">
                        <span
                            class="h-1 w-12 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></span>

                        <h3
                            id="penanggung-jawab-title"
                            class="shrink-0 text-sm font-bold uppercase tracking-wider text-on-surface"
                        >
                            Penanggung Jawab & Waktu Masuk
                        </h3>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                        {{-- Pilihan DPJP --}}
                        <div>
                            <label
                                for="dpjp_display"
                                class="mb-2 block text-sm font-semibold text-on-surface"
                            >
                                Dokter DPJP
                            </label>

                            <div class="flex flex-col gap-2 sm:flex-row">
                                <div class="relative min-w-0 flex-1">
                                    <div
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                                        aria-hidden="true"
                                    >
                                        <svg
                                            class="h-5 w-5 text-outline"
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

                                    <input
                                        type="hidden"
                                        name="id_dpjp"
                                        id="id_dpjp"
                                        value="{{ old('id_dpjp') }}"
                                    >

                                    @php
                                        $oldDpjp = old('id_dpjp')
                                            ? $dpjps->firstWhere('id_user', old('id_dpjp'))
                                            : null;

                                        $oldDpjpText = $oldDpjp
                                            ? $oldDpjp->nama_lengkap
                                            : '';
                                    @endphp

                                    <input
                                        type="text"
                                        id="dpjp_display"
                                        value="{{ $oldDpjpText }}"
                                        placeholder="Klik tombol cari untuk memilih dokter..."
                                        readonly
                                        class="w-full cursor-not-allowed rounded-lg border py-2.5 pl-10 pr-4 text-sm text-on-surface outline-none transition-colors
                                            {{ $errors->has('id_dpjp')
                                                ? 'border-error bg-error-container/30'
                                                : 'border-outline-variant bg-surface-container-low'
                                            }}"
                                    >
                                </div>

                                <x-ui.button
                                    type="button"
                                    variant="secondary"
                                    onclick="openSelectModal('modalDpjp', 'searchDpjp')"
                                    class="w-full shrink-0 whitespace-nowrap sm:w-auto"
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
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                        />
                                    </svg>

                                    <span>Cari</span>
                                </x-ui.button>
                            </div>

                            @error('id_dpjp')
                                <p class="mt-1.5 text-sm text-error">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Waktu masuk --}}
                        <x-forms.input
                            type="datetime-local"
                            name="tanggal_masuk"
                            label="Waktu Masuk Rawat Inap"
                            value="{{ old('tanggal_masuk', now()->format('Y-m-d\TH:i')) }}"
                        />
                    </div>
                </section>

                {{-- Aksi form --}}
                <div
                    class="flex flex-col-reverse gap-3 border-t border-outline-variant/20 pt-6 sm:flex-row sm:items-center sm:justify-end"
                >
                    <x-ui.button
                        as="a"
                        href="{{ route('admisi.pendaftaran.index') }}"
                        variant="secondary"
                        class="w-full sm:w-auto"
                    >
                        Batal
                    </x-ui.button>

                    <x-ui.button
                        type="submit"
                        variant="primary"
                        class="w-full sm:w-auto"
                    >
                        Simpan Pendaftaran
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

    {{-- Modal pemilihan pasien --}}
    <x-ui.modal
        id="modalPasien"
        title="Pilih Pasien"
    >
        <div class="relative mb-4">
            <div
                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                aria-hidden="true"
            >
                <svg
                    class="h-5 w-5 text-outline"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                    />
                </svg>
            </div>

            <input
                type="text"
                id="searchPasien"
                onkeyup="filterList('searchPasien', 'listPasien', 'item-pasien', 'noResultPasien')"
                placeholder="Ketik nama, RM, atau NIK..."
                class="w-full rounded-lg border border-outline-variant bg-surface-container-lowest py-2.5 pl-10 pr-4 text-sm text-on-surface outline-none transition-colors placeholder:text-outline focus:border-primary focus:ring-2 focus:ring-primary/20"
            >
        </div>

        <div class="overflow-hidden rounded-lg border border-outline-variant/40">
            <ul
                id="listPasien"
                class="max-h-60 divide-y divide-outline-variant/20 overflow-y-auto bg-surface-container-lowest"
            >
                @forelse($pasiens as $pasien)
                    <li
                        class="item-pasien group flex cursor-pointer items-center justify-between p-3 transition-colors hover:bg-primary/5"
                        onclick="selectData(
                            'id_pasien',
                            'pasien_display',
                            '{{ $pasien->id_pasien }}',
                            '{{ $pasien->no_rm }} - {{ addslashes($pasien->nama_lengkap) }}',
                            'modalPasien'
                        )"
                    >
                        <div>
                            <div class="text-sm font-semibold text-on-surface transition-colors group-hover:text-primary">
                                {{ $pasien->nama_lengkap }}
                            </div>

                            <div class="mt-1 text-xs text-on-surface-variant">
                                RM:
                                <span class="font-medium">
                                    {{ $pasien->no_rm }}
                                </span>
                                |
                                NIK: {{ $pasien->nik }}
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="p-6 text-center text-sm text-on-surface-variant">
                        Tidak ada data pasien.
                    </li>
                @endforelse

                @if($pasiens->isNotEmpty())
                    <li
                        id="noResultPasien"
                        class="hidden p-6 text-center text-sm text-on-surface-variant"
                    >
                        Pasien tidak ditemukan.
                    </li>
                @endif
            </ul>
        </div>
    </x-ui.modal>

    {{-- Modal pemilihan kasur --}}
    <x-ui.modal
        id="modalKasur"
        title="Pilih Ruangan & Kasur"
    >
        <div class="relative mb-4">
            <div
                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                aria-hidden="true"
            >
                <svg
                    class="h-5 w-5 text-outline"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                    />
                </svg>
            </div>

            <input
                type="text"
                id="searchKasur"
                onkeyup="filterList('searchKasur', 'listKasur', 'item-kasur', 'noResultKasur')"
                placeholder="Ketik nama ruangan atau nomor bed..."
                class="w-full rounded-lg border border-outline-variant bg-surface-container-lowest py-2.5 pl-10 pr-4 text-sm text-on-surface outline-none transition-colors placeholder:text-outline focus:border-primary focus:ring-2 focus:ring-primary/20"
            >
        </div>

        <div class="overflow-hidden rounded-lg border border-outline-variant/40">
            <ul
                id="listKasur"
                class="max-h-60 divide-y divide-outline-variant/20 overflow-y-auto bg-surface-container-lowest"
            >
                @forelse($kasurs as $kasur)
                    <li
                        class="item-kasur group flex cursor-pointer items-center justify-between p-3 transition-colors hover:bg-primary/5"
                        onclick="selectData(
                            'id_kasur',
                            'kasur_display',
                            '{{ $kasur->id_kasur }}',
                            '{{ addslashes($kasur->ruangan->nama_ruangan ?? '') }} - Bed {{ $kasur->nomor_kasur }}',
                            'modalKasur'
                        )"
                    >
                        <div>
                            <div class="text-sm font-semibold text-on-surface transition-colors group-hover:text-primary">
                                Bed {{ $kasur->nomor_kasur }}
                            </div>

                            <div class="mt-1 text-xs text-on-surface-variant">
                                Ruangan:
                                <span class="font-medium">
                                    {{ $kasur->ruangan->nama_ruangan ?? '-' }}
                                </span>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="p-6 text-center text-sm text-on-surface-variant">
                        Tidak ada kasur tersedia saat ini.
                    </li>
                @endforelse

                @if($kasurs->isNotEmpty())
                    <li
                        id="noResultKasur"
                        class="hidden p-6 text-center text-sm text-on-surface-variant"
                    >
                        Kasur tidak ditemukan.
                    </li>
                @endif
            </ul>
        </div>
    </x-ui.modal>

    {{-- Modal pemilihan DPJP --}}
    <x-ui.modal
        id="modalDpjp"
        title="Pilih Dokter DPJP"
    >
        <div class="relative mb-4">
            <div
                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                aria-hidden="true"
            >
                <svg
                    class="h-5 w-5 text-outline"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                    />
                </svg>
            </div>

            <input
                type="text"
                id="searchDpjp"
                onkeyup="filterList('searchDpjp', 'listDpjp', 'item-dpjp', 'noResultDpjp')"
                placeholder="Ketik nama dokter atau NIP..."
                class="w-full rounded-lg border border-outline-variant bg-surface-container-lowest py-2.5 pl-10 pr-4 text-sm text-on-surface outline-none transition-colors placeholder:text-outline focus:border-primary focus:ring-2 focus:ring-primary/20"
            >
        </div>

        <div class="overflow-hidden rounded-lg border border-outline-variant/40">
            <ul
                id="listDpjp"
                class="max-h-60 divide-y divide-outline-variant/20 overflow-y-auto bg-surface-container-lowest"
            >
                @forelse($dpjps as $dpjp)
                    <li
                        class="item-dpjp group flex cursor-pointer items-center justify-between p-3 transition-colors hover:bg-primary/5"
                        onclick="selectData(
                            'id_dpjp',
                            'dpjp_display',
                            '{{ $dpjp->id_user }}',
                            '{{ addslashes($dpjp->nama_lengkap) }}',
                            'modalDpjp'
                        )"
                    >
                        <div>
                            <div class="text-sm font-semibold text-on-surface transition-colors group-hover:text-primary">
                                {{ $dpjp->nama_lengkap }}
                            </div>

                            <div class="mt-1 text-xs text-on-surface-variant">
                                NIP: {{ $dpjp->nip ?? '-' }}
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="p-6 text-center text-sm text-on-surface-variant">
                        Tidak ada data Dokter/DPJP.
                    </li>
                @endforelse

                @if($dpjps->isNotEmpty())
                    <li
                        id="noResultDpjp"
                        class="hidden p-6 text-center text-sm text-on-surface-variant"
                    >
                        Dokter tidak ditemukan.
                    </li>
                @endif
            </ul>
        </div>
    </x-ui.modal>

    @push('scripts')
        <script>
            /**
             * Membuka modal pemilihan data dan memfokuskan input pencarian.
             */
            function openSelectModal(modalId, searchInputId) {
                const modal = document.getElementById(modalId);
                const searchInput = document.getElementById(searchInputId);

                if (!modal || !searchInput) {
                    return;
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';

                searchInput.value = '';
                searchInput.dispatchEvent(new Event('keyup'));

                setTimeout(function () {
                    searchInput.focus();
                }, 100);
            }

            /**
             * Mengisi hidden input dan input tampilan dari data yang dipilih.
             */
            function selectData(
                hiddenInputId,
                displayInputId,
                value,
                text,
                modalId
            ) {
                const hiddenInput = document.getElementById(hiddenInputId);
                const displayInput = document.getElementById(displayInputId);
                const modal = document.getElementById(modalId);

                if (!hiddenInput || !displayInput || !modal) {
                    return;
                }

                hiddenInput.value = value;
                displayInput.value = text;

                modal.classList.remove('flex');
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }

            /**
             * Menyaring daftar pilihan berdasarkan teks pencarian.
             */
            function filterList(
                inputId,
                listContainerId,
                itemClassName,
                noResultId
            ) {
                const input = document.getElementById(inputId);
                const list = document.getElementById(listContainerId);
                const noResult = document.getElementById(noResultId);

                if (!input || !list) {
                    return;
                }

                const keyword = input.value.toLowerCase();
                const items = list.getElementsByClassName(itemClassName);
                let hasVisibleItem = false;

                for (let index = 0; index < items.length; index++) {
                    const item = items[index];
                    const text = item.textContent || item.innerText;
                    const isVisible = text.toLowerCase().includes(keyword);

                    item.style.display = isVisible ? 'flex' : 'none';

                    if (isVisible) {
                        hasVisibleItem = true;
                    }
                }

                if (noResult) {
                    noResult.style.display = hasVisibleItem
                        ? 'none'
                        : 'block';
                }
            }
        </script>
    @endpush

</x-layouts.app>