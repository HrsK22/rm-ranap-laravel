<x-layouts.app title="Kelola Akun Pengguna">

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
            Daftar Pengguna Sistem
        </h2>

        <p class="mt-1 text-sm leading-relaxed text-on-surface-variant sm:text-base">
            Kelola hak akses dan identitas tenaga kesehatan serta petugas.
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
                action="{{ route('admin.pengguna.index') }}"
                class="w-full flex-1"
            >
                {{-- Pertahankan filter role ketika melakukan pencarian --}}
                @if(filled($role))
                    <input
                        type="hidden"
                        name="role"
                        value="{{ $role }}"
                    >
                @endif

                <x-ui.search-bar
                    name="search"
                    :value="$search"
                    placeholder="Cari nama, NIP, atau email..."
                />
            </form>

            {{-- Tombol pembuka modal filter --}}
            <x-ui.filter-button
                targetId="filterPenggunaModal"
                :activeCount="filled($role) ? 1 : 0"
                class="w-full shrink-0 sm:w-auto"
            />
        </div>

        {{-- Tombol tambah pengguna --}}
        <x-ui.button
            variant="primary"
            as="a"
            href="{{ route('admin.pengguna.create') }}"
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
                    d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"
                />
            </svg>

            <span>Tambah Pengguna</span>
        </x-ui.button>
    </section>

    {{-- Tabel pengguna --}}
    <x-ui.card :noPadding="true">
        <x-ui.table
            :headers="[
                'Pegawai',
                'Kontak',
                'Hak Akses',
                ['label' => 'Aksi', 'classes' => 'text-center']
            ]"
        >
            @forelse($penggunas as $p)
                <tr
                    class="transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Identitas pegawai --}}
                    <td class="whitespace-nowrap px-6 py-5">
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 font-bold uppercase text-primary"
                            >
                                {{ substr($p->nama_lengkap, 0, 1) }}
                            </div>

                            <div class="min-w-0">
                                <p class="font-semibold text-on-surface">
                                    {{ $p->nama_lengkap }}
                                </p>

                                <p class="mt-0.5 text-xs text-on-surface-variant">
                                    NIP: {{ $p->nip }}
                                </p>
                            </div>
                        </div>
                    </td>

                    {{-- Email --}}
                    <td class="px-6 py-5 text-sm text-on-surface-variant">
                        {{ $p->email }}
                    </td>

                    {{-- Hak akses --}}
                    <td class="px-6 py-5">
                        @php
                            $badgeColor = match($p->getRawRole()) {
                                'Admin' => 'red',
                                'DPJP' => 'blue',
                                'Perawat' => 'green',
                                'Admisi' => 'yellow',
                                default => 'purple'
                            };
                        @endphp

                        <x-ui.badge :color="$badgeColor">
                            {{ $p->getRawRole() }}
                        </x-ui.badge>
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex items-center justify-center gap-2">
                            <x-ui.action-button
                                href="{{ route('admin.pengguna.edit', $p->id_user) }}"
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

                            {{-- Pengguna tidak dapat menghapus akun sendiri --}}
                            @if(Auth::id() !== $p->id_user)
                                <x-ui.delete-button
                                    action="{{ route('admin.pengguna.destroy', $p->id_user) }}"
                                />
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td
                        colspan="4"
                        class="px-6 py-12 text-center text-sm text-on-surface-variant"
                    >
                        @if(filled($search) || filled($role))
                            Tidak ada pengguna yang sesuai dengan pencarian atau filter yang dipilih.
                        @else
                            Belum ada data pengguna.
                        @endif
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-slot:footer>
            {{ $penggunas->links('components.ui.pagination') }}
        </x-slot:footer>
    </x-ui.card>

    {{-- Modal filter pengguna --}}
    <x-ui.modal
        id="filterPenggunaModal"
        title="Filter Pengguna"
    >
        <form
            id="filterPenggunaForm"
            method="GET"
            action="{{ route('admin.pengguna.index') }}"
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
                    Hak Akses
                </legend>

                <div class="space-y-2">
                    {{-- Semua role --}}
                    <label
                        class="flex cursor-pointer items-center gap-3 rounded-lg border border-outline-variant/30 px-4 py-3 transition-colors hover:bg-surface-container-low"
                    >
                        <input
                            type="radio"
                            name="role"
                            value=""
                            @checked(blank($role))
                            class="h-4 w-4 border-outline-variant text-primary focus:ring-primary/30"
                        >

                        <span class="text-sm text-on-surface">
                            Semua Hak Akses
                        </span>
                    </label>

                    {{-- Daftar role --}}
                    @foreach($roles as $roleOption)
                        <label
                            class="flex cursor-pointer items-center gap-3 rounded-lg border border-outline-variant/30 px-4 py-3 transition-colors hover:bg-surface-container-low"
                        >
                            <input
                                type="radio"
                                name="role"
                                value="{{ $roleOption }}"
                                @checked($role === $roleOption)
                                class="h-4 w-4 border-outline-variant text-primary focus:ring-primary/30"
                            >

                            <span class="text-sm text-on-surface">
                                {{ $roleOption }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </form>

        <x-slot:footer>
            {{-- Reset hanya filter, pencarian tetap dipertahankan --}}
            <a
                href="{{ route('admin.pengguna.index', array_filter([
                    'search' => $search
                ])) }}"
                class="inline-flex w-full items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-5 py-2.5 text-sm font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-high focus:outline-none focus-visible:ring-2 focus-visible:ring-outline-variant/50 sm:w-auto"
            >
                Reset Filter
            </a>

            <button
                type="submit"
                form="filterPenggunaForm"
                class="inline-flex w-full items-center justify-center rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary transition-colors hover:bg-on-primary-fixed-variant focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 sm:w-auto"
            >
                Terapkan Filter
            </button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal-delete />

</x-layouts.app>