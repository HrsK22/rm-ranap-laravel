<x-layouts.app title="Tambah CPPT">

    <div class="w-full">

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

        <x-ui.card
            title="Form Tambah CPPT"
            description="Lengkapi Catatan Perkembangan Pasien Terintegrasi sesuai hasil pemeriksaan pasien."
        >
            {{-- Informasi pasien --}}
            <div
                class="mb-8 rounded-xl border border-primary/20 bg-primary/5 px-5 py-4"
            >
                <p class="text-xs font-semibold uppercase tracking-wide text-primary">
                    Pasien
                </p>

                <p class="mt-1 text-base font-semibold text-on-surface">
                    {{ $pendaftaran->pasien->nama_lengkap }}
                </p>

                <p class="mt-1 text-sm text-on-surface-variant">
                    No. RM:
                    <span class="font-medium text-on-surface">
                        {{ $pendaftaran->pasien->no_rm }}
                    </span>
                </p>
            </div>

            <form
                action="{{ route('perawat.cppt.store', $pendaftaran->id_pendaftaran) }}"
                method="POST"
                class="space-y-10"
            >
                @csrf

                {{-- Waktu pemeriksaan --}}
                <section>
                    <div class="mb-6 flex items-center gap-3">
                        <div
                            class="h-6 w-1 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></div>

                        <div class="shrink-0">
                            <h2 class="text-base font-semibold text-on-surface">
                                Waktu Pemeriksaan
                            </h2>

                            <p class="mt-0.5 text-sm text-on-surface-variant">
                                Tentukan tanggal dan waktu pencatatan CPPT.
                            </p>
                        </div>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="w-full">
                        <x-forms.input
                            type="datetime-local"
                            name="waktu_catatan"
                            label="Tanggal dan Waktu Pemeriksaan"
                            value="{{ old('waktu_catatan', now()->format('Y-m-d\TH:i')) }}"
                        />
                    </div>
                </section>

                {{-- Data SOAP --}}
                <section>
                    <div class="mb-6 flex items-center gap-3">
                        <div
                            class="h-6 w-1 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></div>

                        <div class="shrink-0">
                            <h2 class="text-base font-semibold text-on-surface">
                                Catatan SOAP
                            </h2>

                            <p class="mt-0.5 text-sm text-on-surface-variant">
                                Isi hasil pemeriksaan dan rencana perawatan pasien.
                            </p>
                        </div>

                        <div
                            class="h-px flex-1 bg-outline-variant/20"
                            aria-hidden="true"
                        ></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <x-forms.textarea
                            name="subjektif"
                            label="Subjektif (S)"
                            rows="4"
                            placeholder="Keluhan pasien saat ini..."
                            value="{{ old('subjektif') }}"
                        />

                        <x-forms.textarea
                            name="objektif"
                            label="Objektif (O)"
                            rows="4"
                            placeholder="Hasil pemeriksaan fisik, vital sign..."
                            value="{{ old('objektif') }}"
                        />

                        <x-forms.textarea
                            name="asesmen"
                            label="Asesmen (A)"
                            rows="4"
                            placeholder="Diagnosis atau masalah medis saat ini..."
                            value="{{ old('asesmen') }}"
                        />

                        <x-forms.textarea
                            name="plan"
                            label="Plan (P)"
                            rows="4"
                            placeholder="Rencana tindakan, terapi, diet..."
                            value="{{ old('plan') }}"
                        />

                        <div class="md:col-span-2">
                            <x-forms.textarea
                                name="instruksi"
                                label="Instruksi (Opsional)"
                                rows="3"
                                placeholder="Instruksi khusus kepada perawat atau tenaga medis lain..."
                                value="{{ old('instruksi') }}"
                            />
                        </div>
                    </div>
                </section>

                {{-- Tombol aksi --}}
                <div
                    class="flex flex-col-reverse gap-3 border-t border-outline-variant/20 pt-6 sm:flex-row sm:items-center sm:justify-end"
                >
                    <x-ui.button
                        as="a"
                        href="{{ route('perawat.cppt.show', $pendaftaran->id_pendaftaran) }}"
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
                        Simpan CPPT
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

</x-layouts.app>