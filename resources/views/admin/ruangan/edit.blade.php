<x-layouts.app title="Edit Ruangan">

    <div class="w-full">
        <x-ui.card
            title="Form Edit Ruangan"
            description="Perbarui data ruangan dan kelas perawatannya."
        >
            <form
                action="{{ route('admin.ruangan.update', $ruangan->id_ruangan) }}"
                method="POST"
                class="space-y-10"
            >
                @csrf
                @method('PUT')

                {{-- Informasi Ruangan --}}
                <section aria-labelledby="informasi-ruangan-title">
                    <div class="mb-6 flex items-center gap-3">
                        <span
                            class="h-1 w-12 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></span>

                        <h3
                            id="informasi-ruangan-title"
                            class="shrink-0 text-sm font-bold uppercase tracking-wider text-on-surface"
                        >
                            Informasi Ruangan
                        </h3>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <x-forms.input
                            name="nama_ruangan"
                            label="Nama Ruangan"
                            :value="$ruangan->nama_ruangan"
                            placeholder="Contoh: Mawar, Melati, Anggrek"
                        />

                        <x-forms.select
                            name="id_kelas"
                            label="Kelas Perawatan"
                        >
                            <option value="">
                                -- Pilih Kelas Perawatan --
                            </option>

                            @foreach($kelass as $kelas)
                                <option
                                    value="{{ $kelas->id_kelas }}"
                                    {{ old('id_kelas', $ruangan->id_kelas) == $kelas->id_kelas ? 'selected' : '' }}
                                >
                                    {{ $kelas->nama_kelas }}
                                </option>
                            @endforeach
                        </x-forms.select>
                    </div>
                </section>

                {{-- Aksi form --}}
                <div
                    class="flex flex-col-reverse gap-3 border-t border-outline-variant/20 pt-6 sm:flex-row sm:items-center sm:justify-end"
                >
                    <x-ui.button
                        as="a"
                        href="{{ route('admin.ruangan.index') }}"
                        variant="secondary"
                        class="w-full sm:w-auto"
                    >
                        Batal
                    </x-ui.button>

                    <x-ui.button
                        variant="primary"
                        type="submit"
                        class="w-full sm:w-auto"
                    >
                        Simpan Perubahan
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

</x-layouts.app>