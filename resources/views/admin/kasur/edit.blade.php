<x-layouts.app title="Edit Kasur">

    <div class="w-full">
        <x-ui.card
            title="Form Edit Kasur"
            description="Perbarui nomor kasur dan lokasi ruangannya."
        >
            <form
                action="{{ route('admin.kasur.update', $kasur->id_kasur) }}"
                method="POST"
                class="space-y-10"
            >
                @csrf
                @method('PUT')

                {{-- Informasi Kasur --}}
                <section aria-labelledby="informasi-kasur-title">
                    <div class="mb-6 flex items-center gap-3">
                        <span
                            class="h-1 w-12 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></span>

                        <h3
                            id="informasi-kasur-title"
                            class="shrink-0 text-sm font-bold uppercase tracking-wider text-on-surface"
                        >
                            Informasi Kasur
                        </h3>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <x-forms.input
                            name="nomor_kasur"
                            label="Nomor Kasur"
                            :value="$kasur->nomor_kasur"
                            placeholder="Contoh: Bed 01, Bed 02A"
                        />

                        <x-forms.select
                            name="id_ruangan"
                            label="Lokasi Ruangan"
                        >
                            <option value="">
                                -- Pilih Ruangan --
                            </option>

                            @foreach($ruangans as $ruangan)
                                <option
                                    value="{{ $ruangan->id_ruangan }}"
                                    {{ old('id_ruangan', $kasur->id_ruangan) == $ruangan->id_ruangan ? 'selected' : '' }}
                                >
                                    {{ $ruangan->nama_ruangan }}
                                    ({{ $ruangan->kelas->nama_kelas ?? 'Tanpa Kelas' }})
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
                        href="{{ route('admin.kasur.index') }}"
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