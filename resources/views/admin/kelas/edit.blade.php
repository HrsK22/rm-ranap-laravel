<x-layouts.app title="Edit Kelas Perawatan">

    <div class="w-full">
        <x-ui.card
            title="Form Edit Kelas"
            description="Perbarui nama kelas perawatan."
        >
            <form
                action="{{ route('admin.kelas.update', $kelas->id_kelas) }}"
                method="POST"
                class="space-y-10"
            >
                @csrf
                @method('PUT')

                {{-- Informasi Kelas --}}
                <section aria-labelledby="informasi-kelas-title">
                    <div class="mb-6 flex items-center gap-3">
                        <span
                            class="h-1 w-12 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></span>

                        <h3
                            id="informasi-kelas-title"
                            class="shrink-0 text-sm font-bold uppercase tracking-wider text-on-surface"
                        >
                            Informasi Kelas
                        </h3>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="w-full">
                        <x-forms.input
                            name="nama_kelas"
                            label="Nama Kelas"
                            :value="$kelas->nama_kelas"
                            placeholder="Contoh: Kelas 1, Kelas VIP, Kelas VVIP"
                            :required="true"
                        />
                    </div>
                </section>

                {{-- Aksi form --}}
                <div
                    class="flex flex-col-reverse gap-3 border-t border-outline-variant/20 pt-6 sm:flex-row sm:items-center sm:justify-end"
                >
                    <x-ui.button
                        as="a"
                        href="{{ route('admin.kelas.index') }}"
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