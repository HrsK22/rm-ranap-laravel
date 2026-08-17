<x-layouts.app title="Koreksi CPPT">

    @php
        $pendaftaran = $pendaftaran ?? $cppt->pendaftaran;
    @endphp

    <div class="w-full">

        {{-- Notifikasi gagal dari service --}}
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

        {{-- Error validasi koreksi umum --}}
        @if($errors->has('cppt'))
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
                    {{ $errors->first('cppt') }}
                </p>
            </div>
        @endif

        <x-ui.card
            title="Form Koreksi CPPT"
            description="Buat dokumen koreksi berdasarkan CPPT sebelumnya tanpa menghapus catatan asli."
        >
            {{-- Informasi pasien --}}
            <div
                class="mb-6 rounded-xl border border-primary/20 bg-primary/5 px-5 py-4"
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

            {{-- Peringatan koreksi --}}
            <div
                class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-5 py-4"
            >
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700"
                        aria-hidden="true"
                    >
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                            />
                        </svg>
                    </div>

                    <div>
                        <p class="text-sm font-semibold text-amber-900">
                            Perhatian
                        </p>

                        <p class="mt-1 text-sm leading-relaxed text-amber-800">
                            Koreksi CPPT tidak akan menghapus atau menimpa
                            CPPT lama. Sistem akan membuat versi CPPT baru
                            dan versi koreksi harus diverifikasi ulang oleh DPJP.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Data CPPT asal --}}
            <section
                class="mb-8 rounded-xl border border-outline-variant/20 bg-surface-container-low p-5"
            >
                <div class="mb-5 flex items-center gap-3">
                    <div
                        class="h-6 w-1 shrink-0 rounded-full bg-primary"
                        aria-hidden="true"
                    ></div>

                    <div>
                        <h2 class="text-base font-semibold text-on-surface">
                            Data CPPT Asal
                        </h2>

                        <p class="mt-0.5 text-sm text-on-surface-variant">
                            Informasi catatan yang akan dijadikan dasar koreksi.
                        </p>
                    </div>
                </div>

                <div
                    class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <div>
                        <p
                            class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant"
                        >
                            Tanggal dan Waktu
                        </p>

                        <p class="mt-1 text-sm font-medium text-on-surface">
                            {{ $cppt->waktu_catatan?->format('d/m/Y H:i') }} WIB
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant"
                        >
                            Pembuat
                        </p>

                        <p class="mt-1 text-sm font-medium text-on-surface">
                            {{ $cppt->pembuat->nama_lengkap ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant"
                        >
                            Nomor CPPT
                        </p>

                        <p
                            class="mt-1 font-mono text-sm font-medium text-on-surface"
                        >
                            CPPT {{ $cppt->cppt_ke }}
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant"
                        >
                            Versi
                        </p>

                        <p
                            class="mt-1 font-mono text-sm font-medium text-on-surface"
                        >
                            V{{ $cppt->versi }}
                        </p>
                    </div>
                </div>
            </section>

            <form
                action="{{ route('perawat.cppt.koreksi.store', $cppt->id_cppt) }}"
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
                                Tentukan tanggal dan waktu untuk dokumen koreksi.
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
                            value="{{ old('waktu_catatan', $cppt->waktu_catatan?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}"
                        />
                    </div>
                </section>

                {{-- Data SOAP koreksi --}}
                <section>
                    <div class="mb-6 flex items-center gap-3">
                        <div
                            class="h-6 w-1 shrink-0 rounded-full bg-primary"
                            aria-hidden="true"
                        ></div>

                        <div class="shrink-0">
                            <h2 class="text-base font-semibold text-on-surface">
                                Catatan SOAP Koreksi
                            </h2>

                            <p class="mt-0.5 text-sm text-on-surface-variant">
                                Perbarui isi catatan berdasarkan hasil koreksi.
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
                            value="{{ old('subjektif', $cppt->subjektif) }}"
                        />

                        <x-forms.textarea
                            name="objektif"
                            label="Objektif (O)"
                            rows="4"
                            placeholder="Hasil pemeriksaan fisik, vital sign..."
                            value="{{ old('objektif', $cppt->objektif) }}"
                        />

                        <x-forms.textarea
                            name="asesmen"
                            label="Asesmen (A)"
                            rows="4"
                            placeholder="Diagnosis atau masalah medis saat ini..."
                            value="{{ old('asesmen', $cppt->asesmen) }}"
                        />

                        <x-forms.textarea
                            name="plan"
                            label="Plan (P)"
                            rows="4"
                            placeholder="Rencana tindakan, terapi, diet..."
                            value="{{ old('plan', $cppt->plan) }}"
                        />

                        <div class="md:col-span-2">
                            <x-forms.textarea
                                name="instruksi"
                                label="Instruksi (Opsional)"
                                rows="3"
                                placeholder="Instruksi khusus kepada perawat atau tenaga medis lain..."
                                value="{{ old('instruksi', $cppt->instruksi) }}"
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
                        Simpan Koreksi CPPT
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

</x-layouts.app>