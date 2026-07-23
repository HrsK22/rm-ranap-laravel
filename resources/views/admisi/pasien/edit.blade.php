<x-layouts.app title="Edit Data Pasien">

    <div class="w-full">
        <x-ui.card
            title="Form Edit Data Pasien"
            description="Perbarui data demografi dan identitas pasien."
        >
            <form
                action="{{ route('admisi.pasien.update', $pasien->id_pasien) }}"
                method="POST"
                class="space-y-10"
            >
                @csrf
                @method('PUT')

                {{-- Identitas Utama --}}
                <section aria-labelledby="identitas-utama-title">
                    <div class="mb-6 flex items-center gap-3">
                        <span
                            class="h-1 w-12 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></span>

                        <h3
                            id="identitas-utama-title"
                            class="shrink-0 text-sm font-bold uppercase tracking-wider text-on-surface"
                        >
                            Identitas Utama
                        </h3>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <x-forms.input
                            name="no_rm_display"
                            label="Nomor Rekam Medis (No. RM)"
                            :value="$pasien->no_rm"
                            :disabled="true"
                        />

                        <x-forms.input
                            name="nik"
                            label="Nomor Induk Kependudukan (NIK)"
                            :value="$pasien->nik"
                            placeholder="16 digit NIK KTP"
                        />
                    </div>
                </section>

                {{-- Data Personal --}}
                <section aria-labelledby="data-personal-title">
                    <div class="mb-6 flex items-center gap-3">
                        <span
                            class="h-1 w-12 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></span>

                        <h3
                            id="data-personal-title"
                            class="shrink-0 text-sm font-bold uppercase tracking-wider text-on-surface"
                        >
                            Data Personal
                        </h3>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <x-forms.input
                            name="nama_lengkap"
                            label="Nama Lengkap Pasien"
                            :value="$pasien->nama_lengkap"
                            placeholder="Sesuai KTP"
                        />

                        <x-forms.input
                            type="date"
                            name="tanggal_lahir"
                            label="Tanggal Lahir"
                            :value="$pasien->tanggal_lahir
                                ? $pasien->tanggal_lahir->format('Y-m-d')
                                : ''"
                        />

                        <x-forms.select
                            name="jenis_kelamin"
                            label="Jenis Kelamin"
                        >
                            <option value="">
                                -- Pilih Jenis Kelamin --
                            </option>

                            <option
                                value="L"
                                {{ old('jenis_kelamin', $pasien->jenis_kelamin) == 'L' ? 'selected' : '' }}
                            >
                                Laki-Laki
                            </option>

                            <option
                                value="P"
                                {{ old('jenis_kelamin', $pasien->jenis_kelamin) == 'P' ? 'selected' : '' }}
                            >
                                Perempuan
                            </option>
                        </x-forms.select>

                        <x-forms.select
                            name="agama"
                            label="Agama"
                        >
                            <option value="">
                                -- Pilih Agama --
                            </option>

                            @foreach([
                                'Islam',
                                'Katholik',
                                'Kristen',
                                'Hindu',
                                'Budha',
                                'Lainnya'
                            ] as $agm)
                                <option
                                    value="{{ $agm }}"
                                    {{ old('agama', $pasien->agama) == $agm ? 'selected' : '' }}
                                >
                                    {{ $agm }}
                                </option>
                            @endforeach
                        </x-forms.select>
                    </div>
                </section>

                {{-- Informasi Kontak --}}
                <section aria-labelledby="informasi-kontak-title">
                    <div class="mb-6 flex items-center gap-3">
                        <span
                            class="h-1 w-12 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></span>

                        <h3
                            id="informasi-kontak-title"
                            class="shrink-0 text-sm font-bold uppercase tracking-wider text-on-surface"
                        >
                            Informasi Kontak
                        </h3>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <x-forms.textarea
                                name="alamat"
                                label="Alamat Domisili"
                                :value="$pasien->alamat"
                                placeholder="Jalan, RT/RW, kelurahan, kecamatan, dan kota"
                            />
                        </div>

                        <div class="md:col-span-2">
                            <x-forms.input
                                name="no_telepon"
                                label="Nomor WhatsApp / Telepon Aktif"
                                :value="$pasien->no_telepon"
                                placeholder="Contoh: 081234567890"
                            />
                        </div>
                    </div>
                </section>

                {{-- Aksi form --}}
                <div
                    class="flex flex-col-reverse gap-3 border-t border-outline-variant/20 pt-6 sm:flex-row sm:items-center sm:justify-end"
                >
                    <x-ui.button
                        as="a"
                        href="{{ route('admisi.pasien.index') }}"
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