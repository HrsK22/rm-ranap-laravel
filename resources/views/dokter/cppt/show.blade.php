<x-layouts.app title="Verifikasi Data CPPT">

    @php
        $rekamMedis =
            $pendaftaran->rekamMedisBlockchain;

        $statusFinalisasi =
            $rekamMedis?->status_finalisasi;

        $terkunci =
            $rekamMedis?->locked_at !== null;

        $sedangAtauSudahFinalisasi =
            $terkunci ||
            in_array(
                $statusFinalisasi,
                [
                    'processing',
                    'submitted',
                    'finalized',
                ],
                true
            );

        $statusDokumen = match (true) {
            $statusFinalisasi === 'finalized'
                => 'Final',

            $terkunci ||
            in_array(
                $statusFinalisasi,
                ['processing', 'submitted'],
                true
            )
                => 'Proses Finalisasi',

            default
                => 'Operasional',
        };
    @endphp

    {{-- Notifikasi berhasil --}}
    @if(session('success'))
        <div
            role="alert"
            class="mb-6 rounded-lg border border-primary/20 bg-primary/10 px-4 py-3 text-sm font-medium text-primary"
        >
            {{ session('success') }}
        </div>
    @endif

    {{-- Notifikasi gagal --}}
    @if(session('error'))
        <div
            role="alert"
            class="mb-6 rounded-lg border border-error/20 bg-error-container/30 px-4 py-3 text-sm font-medium text-error"
        >
            {{ session('error') }}
        </div>
    @endif

    {{-- Judul halaman --}}
    <div
        class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
    >
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">
                Verifikasi CPPT
            </h1>

            <p class="mt-1 text-sm text-on-surface-variant">
                Periksa isi catatan SOAP dan lakukan verifikasi terhadap
                versi CPPT aktif pasien.
            </p>
        </div>

        <x-ui.button
            variant="secondary"
            as="a"
            href="{{ route('dokter.cppt.index') }}"
        >
            <svg
                class="mr-2 h-4 w-4"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M15 19l-7-7 7-7"
                />
            </svg>

            Kembali
        </x-ui.button>
    </div>

    {{-- Informasi pasien --}}
    <x-ui.card>
        <div class="flex flex-col gap-5">
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-primary/10 text-primary"
                        aria-hidden="true"
                    >
                        <svg
                            class="h-6 w-6"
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

                    <div class="min-w-0">
                        <h2 class="text-xl font-bold text-on-surface">
                            {{ $pendaftaran->pasien->nama_lengkap }}
                        </h2>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            No. RM:
                            <span class="font-semibold text-on-surface">
                                {{ $pendaftaran->pasien->no_rm }}
                            </span>
                        </p>
                    </div>
                </div>

                <span
                    class="inline-flex w-fit items-center rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary"
                >
                    {{ $pendaftaran->status_perawatan }}
                </span>
            </div>

            <div
                class="grid grid-cols-1 gap-5 border-t border-outline-variant/20 pt-5 sm:grid-cols-2 lg:grid-cols-3"
            >
                <div>
                    <p
                        class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant"
                    >
                        Nomor Registrasi
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->no_registrasi }}
                    </p>
                </div>

                <div>
                    <p
                        class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant"
                    >
                        Ruangan / Bed
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->kasur?->ruangan?->nama_ruangan ?? '-' }}
                    </p>

                    <p class="mt-0.5 text-xs text-on-surface-variant">
                        Bed {{ $pendaftaran->kasur?->nomor_kasur ?? '-' }}
                    </p>
                </div>

                <div>
                    <p
                        class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant"
                    >
                        Status Rekam Medis
                    </p>

                    <p class="mt-1 text-sm font-semibold text-on-surface">
                        {{ $statusDokumen }}
                    </p>
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- Informasi dokumen terkunci --}}
    @if($statusFinalisasi === 'finalized')
        <div
            class="mb-6 rounded-lg border border-error/20 bg-error-container/30 px-4 py-3 text-sm text-error"
        >
            Verifikasi CPPT tidak tersedia karena rekam medis sudah
            difinalisasi.
        </div>
    @elseif(
        $terkunci ||
        in_array(
            $statusFinalisasi,
            ['processing', 'submitted'],
            true
        )
    )
        <div
            class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
        >
            Verifikasi CPPT tidak tersedia karena rekam medis sedang dalam
            proses finalisasi.
        </div>
    @endif

    {{-- Riwayat CPPT --}}
    <x-ui.card
        title="Riwayat Catatan Perkembangan Pasien Terintegrasi"
        description="Periksa SOAP, versi dokumen, dan status verifikasi setiap CPPT."
        :noPadding="true"
    >
        <x-ui.table
            :headers="[
                [
                    'label' => 'Catatan dan Petugas',
                    'classes' => 'w-64'
                ],
                'SOAP dan Instruksi',
                [
                    'label' => 'Status Verifikasi',
                    'classes' => 'w-56 text-center'
                ],
            ]"
        >
            @forelse($cppts as $cppt)
                @php
                    $isCpptAktif =
                        (bool) $cppt->is_active;

                    $sudahDiverifikasiDpjp =
                        $cppt->verified_by_dpjp !== null &&
                        $cppt->verified_at_dpjp !== null;

                    $bisaDiverifikasi =
                        !$sedangAtauSudahFinalisasi &&
                        $isCpptAktif &&
                        !$sudahDiverifikasiDpjp;
                @endphp

                <tr
                    class="align-top transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Catatan dan pembuat --}}
                    <td class="whitespace-normal px-6 py-5">
                        <div class="flex flex-wrap gap-2">
                            <span
                                class="inline-flex items-center rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary"
                            >
                                CPPT {{ $cppt->cppt_ke }}
                            </span>

                            <span
                                class="inline-flex items-center rounded-full bg-surface-container-high px-2.5 py-1 text-xs font-semibold text-on-surface-variant"
                            >
                                Versi {{ $cppt->versi }}
                            </span>
                        </div>

                        <p class="mt-4 font-semibold text-on-surface">
                            {{ $cppt->waktu_catatan->format('d M Y') }}
                        </p>

                        <p class="mt-1 text-sm font-medium text-primary">
                            {{ $cppt->waktu_catatan->format('H:i') }} WIB
                        </p>

                        <div class="mt-4">
                            <p
                                class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant"
                            >
                                {{ $cppt->pembuat->role ?? '-' }}
                            </p>

                            <p class="mt-1 text-sm font-medium text-on-surface">
                                {{ $cppt->pembuat->nama_lengkap ?? '-' }}
                            </p>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            @if($cppt->is_koreksi)
                                <span
                                    class="inline-flex items-center rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary"
                                >
                                    Koreksi
                                </span>
                            @else
                                <span
                                    class="inline-flex items-center rounded-full bg-surface-container-high px-2.5 py-1 text-xs font-semibold text-on-surface-variant"
                                >
                                    Versi Awal
                                </span>
                            @endif

                            @if($isCpptAktif)
                                <span
                                    class="inline-flex items-center rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary"
                                >
                                    Aktif
                                </span>
                            @else
                                <span
                                    class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700"
                                >
                                    Tidak Aktif
                                </span>
                            @endif
                        </div>

                        @if(
                            $cppt->is_koreksi &&
                            $cppt->cpptAsal
                        )
                            <div
                                class="mt-3 rounded-lg border border-primary/15 bg-primary/5 px-3 py-2"
                            >
                                <p
                                    class="text-xs leading-relaxed text-on-surface-variant"
                                >
                                    Koreksi dari

                                    <span class="font-semibold text-on-surface">
                                        CPPT {{ $cppt->cpptAsal->cppt_ke }}
                                        Versi {{ $cppt->cpptAsal->versi }}
                                    </span>
                                </p>

                                <p
                                    class="mt-1 text-xs leading-relaxed text-on-surface-variant"
                                >
                                    {{ $cppt->cpptAsal->waktu_catatan?->format('d M Y, H:i') ?? '-' }}
                                    WIB
                                </p>

                                @if($cppt->cpptAsal->pembuat)
                                    <p
                                        class="mt-1 text-xs leading-relaxed text-on-surface-variant"
                                    >
                                        Dibuat oleh

                                        <span class="font-medium text-on-surface">
                                            {{ $cppt->cpptAsal->pembuat->nama_lengkap ?? '-' }}
                                        </span>
                                    </p>
                                @endif
                            </div>
                        @endif
                    </td>

                    {{-- SOAP dan instruksi --}}
                    <td class="min-w-130 whitespace-normal px-6 py-4">
                        <div
                            class="grid grid-cols-1 gap-3 lg:grid-cols-2"
                        >
                            {{-- Subjektif --}}
                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-2.5"
                            >
                                <p
                                    class="text-xs font-bold uppercase tracking-wide text-primary"
                                >
                                    Subjektif
                                </p>

                                <p
                                    class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface"
                                >
                                    {{ trim($cppt->subjektif ?: '-') }}
                                </p>
                            </div>

                            {{-- Objektif --}}
                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-2.5"
                            >
                                <p
                                    class="text-xs font-bold uppercase tracking-wide text-primary"
                                >
                                    Objektif
                                </p>

                                <p
                                    class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface"
                                >
                                    {{ trim($cppt->objektif ?: '-') }}
                                </p>
                            </div>

                            {{-- Asesmen --}}
                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-2.5"
                            >
                                <p
                                    class="text-xs font-bold uppercase tracking-wide text-primary"
                                >
                                    Asesmen
                                </p>

                                <p
                                    class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface"
                                >
                                    {{ trim($cppt->asesmen ?: '-') }}
                                </p>
                            </div>

                            {{-- Plan --}}
                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-2.5"
                            >
                                <p
                                    class="text-xs font-bold uppercase tracking-wide text-primary"
                                >
                                    Plan
                                </p>

                                <p
                                    class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface"
                                >
                                    {{ trim($cppt->plan ?: '-') }}
                                </p>
                            </div>

                            {{-- Instruksi medis --}}
                            @if($cppt->instruksi)
                                <div
                                    class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 lg:col-span-2"
                                >
                                    <p
                                        class="text-xs font-bold uppercase tracking-wide text-amber-800"
                                    >
                                        Instruksi Medis
                                    </p>

                                    <p
                                        class="mt-1 whitespace-pre-line text-sm leading-6 text-amber-900"
                                    >
                                        {{ trim($cppt->instruksi) }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    </td>

                    {{-- Status verifikasi --}}
                    <td class="whitespace-normal px-6 py-5">
                        <div class="flex flex-col items-center text-center">

                            @if($sudahDiverifikasiDpjp)
                                <x-ui.badge color="green">
                                    Terverifikasi
                                </x-ui.badge>

                                <p
                                    class="mt-2 text-xs font-medium text-on-surface"
                                >
                                    {{ $cppt->verifikator->nama_lengkap ?? '-' }}
                                </p>

                                <p
                                    class="mt-1 text-xs text-on-surface-variant"
                                >
                                    {{ $cppt->verified_at_dpjp->format('d/m/Y H:i') }}
                                </p>

                                @if(!$isCpptAktif)
                                    <p
                                        class="mt-2 text-xs leading-relaxed text-on-surface-variant"
                                    >
                                        Versi ini telah digantikan oleh
                                        versi koreksi.
                                    </p>
                                @endif

                            @elseif(!$isCpptAktif)
                                <x-ui.badge color="gray">
                                    Tidak Aktif
                                </x-ui.badge>

                                <p
                                    class="mt-2 text-xs leading-relaxed text-on-surface-variant"
                                >
                                    Versi ini telah digantikan oleh
                                    versi koreksi.
                                </p>

                            @elseif($sedangAtauSudahFinalisasi)
                                <x-ui.badge color="gray">
                                    Terkunci
                                </x-ui.badge>

                                <p
                                    class="mt-2 text-xs leading-relaxed text-on-surface-variant"
                                >
                                    CPPT tidak dapat diverifikasi pada
                                    status rekam medis saat ini.
                                </p>

                            @elseif($bisaDiverifikasi)
                                <x-ui.button
                                    type="button"
                                    variant="primary"
                                    class="w-full px-3 py-2 text-xs"
                                    data-url="{{ route('dokter.cppt.verify', [
                                        'pendaftaran' => $pendaftaran->id_pendaftaran,
                                        'cppt' => $cppt->id_cppt,
                                    ]) }}"
                                    data-cppt-ke="{{ $cppt->cppt_ke }}"
                                    data-versi="{{ $cppt->versi }}"
                                    onclick="openVerifyModal(this)"
                                >
                                    Verifikasi
                                </x-ui.button>
                            @endif
                        </div>
                    </td>
                </tr>

            @empty
                <tr>
                    <td
                        colspan="3"
                        class="px-6 py-12 text-center"
                    >
                        <p class="text-sm font-medium text-on-surface">
                            Belum ada CPPT
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            Catatan perkembangan dari Perawat akan ditampilkan
                            di sini.
                        </p>
                    </td>
                </tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>

    {{-- Modal konfirmasi verifikasi --}}
    <x-ui.modal
        id="modalVerify"
        title="Konfirmasi Verifikasi CPPT"
    >
        <div>
            <p class="text-sm leading-relaxed text-on-surface-variant">
                Pastikan catatan SOAP dan instruksi medis sudah diperiksa
                sebelum melakukan verifikasi.
            </p>

            <div
                class="mt-4 rounded-xl border border-primary/20 bg-primary/10 p-4"
            >
                <p
                    class="text-sm font-medium leading-relaxed text-primary"
                >
                    Dengan melakukan verifikasi, Anda sebagai DPJP menyatakan
                    bahwa versi CPPT aktif telah diperiksa.
                </p>
            </div>

            <div
                class="mt-4 grid grid-cols-2 gap-3 rounded-xl border border-outline-variant/20 bg-surface-container-low p-4"
            >
                <div>
                    <p
                        class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant"
                    >
                        Nomor CPPT
                    </p>

                    <p
                        id="verifyCpptKeDisplay"
                        class="mt-1 text-sm font-semibold text-on-surface"
                    >
                        -
                    </p>
                </div>

                <div>
                    <p
                        class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant"
                    >
                        Versi
                    </p>

                    <p
                        id="verifyVersiDisplay"
                        class="mt-1 text-sm font-semibold text-on-surface"
                    >
                        -
                    </p>
                </div>
            </div>
        </div>

        <form
            id="formVerifyCppt"
            method="POST"
            action=""
        >
            @csrf
        </form>

        <x-slot name="footer">
            <x-ui.button
                type="button"
                variant="secondary"
                onclick="closeModal('modalVerify')"
            >
                Batal
            </x-ui.button>

            <x-ui.button
                type="submit"
                variant="primary"
                form="formVerifyCppt"
            >
                Ya, Verifikasi
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

    @push('scripts')
        <script>
            function openModal(id) {
                const modal =
                    document.getElementById(id);

                if (!modal) {
                    return;
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');

                document.body.style.overflow =
                    'hidden';
            }

            function closeModal(id) {
                const modal =
                    document.getElementById(id);

                if (!modal) {
                    return;
                }

                modal.classList.replace(
                    'flex',
                    'hidden'
                );

                document.body.style.overflow = '';
            }

            function openVerifyModal(button) {
                const form =
                    document.getElementById(
                        'formVerifyCppt'
                    );

                form.action =
                    button.dataset.url;

                document
                    .getElementById(
                        'verifyCpptKeDisplay'
                    )
                    .innerText =
                        button.dataset.cpptKe;

                document
                    .getElementById(
                        'verifyVersiDisplay'
                    )
                    .innerText =
                        'V' + button.dataset.versi;

                openModal(
                    'modalVerify'
                );
            }
        </script>
    @endpush

</x-layouts.app>