<x-layouts.app title="Edit Tindakan Medis">

    <div class="w-full">
        <x-ui.card
            title="Form Edit Tindakan"
            description="Perbarui detail kode ICD-9-CM atau nama tindakan medis."
        >
            <form
                action="{{ route('admin.tindakan.update', $tindakan->id_tindakan) }}"
                method="POST"
                class="space-y-10"
            >
                @csrf
                @method('PUT')

                {{-- Informasi Tindakan --}}
                <section aria-labelledby="informasi-tindakan-title">
                    <div class="mb-6 flex items-center gap-3">
                        <span
                            class="h-1 w-12 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></span>

                        <h3
                            id="informasi-tindakan-title"
                            class="shrink-0 text-sm font-bold uppercase tracking-wider text-on-surface"
                        >
                            Informasi Tindakan
                        </h3>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <x-forms.input
                            name="kode"
                            label="Kode ICD-9-CM"
                            :value="$tindakan->kode"
                            placeholder="Contoh: 89.52"
                        />

                        <x-forms.input
                            name="nama_tindakan"
                            label="Nama Tindakan Medis"
                            :value="$tindakan->nama_tindakan"
                            placeholder="Contoh: Electrocardiogram (ECG)"
                        />
                    </div>
                </section>

                {{-- Aksi form --}}
                <div
                    class="flex flex-col-reverse gap-3 border-t border-outline-variant/20 pt-6 sm:flex-row sm:items-center sm:justify-end"
                >
                    <x-ui.button
                        as="a"
                        href="{{ route('admin.tindakan.index') }}"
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