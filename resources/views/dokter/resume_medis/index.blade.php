<x-layouts.app title="Kelola Resume Medis">

    {{-- Notifikasi --}}
    @if(session('success'))
        <div
            role="alert"
            class="mb-6 rounded-lg border border-primary/20 bg-primary/10 px-4 py-3 text-sm font-medium text-primary"
        >
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div
            role="alert"
            class="mb-6 rounded-lg border border-error/20 bg-error-container/30 px-4 py-3 text-sm font-medium text-error"
        >
            {{ session('error') }}
        </div>
    @endif

    {{-- Judul halaman --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-on-surface">
            Kelola Resume Medis
        </h1>

        <p class="mt-1 text-sm text-on-surface-variant">
            Buat Resume Medis akhir atau lakukan koreksi sebelum dokumen
            rekam medis dikunci secara final.
        </p>
    </div>

    {{-- Pencarian --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form
            method="GET"
            action="{{ route('dokter.resume-medis.index') }}"
            class="w-full sm:max-w-md"
        >
            <x-ui.search-bar
                name="search"
                value="{{ $search }}"
                placeholder="Cari No. Registrasi, No. RM, atau nama pasien..."
            />
        </form>
    </div>

    {{-- Daftar pasien --}}
    <x-ui.card :noPadding="true">
        <x-ui.table
            :headers="[
                ['label' => 'No.', 'classes' => 'w-16 text-center'],
                'Registrasi dan Status',
                'Pasien dan Resume',
                'Ruangan / Bed',
                'Periode Perawatan',
                ['label' => 'Aksi', 'classes' => 'w-48 text-center'],
            ]"
        >
            @forelse($pendaftarans as $index => $item)
                @php
                    /*
                    |--------------------------------------------------------------------------
                    | Status Rekam Medis
                    |--------------------------------------------------------------------------
                    */
                    $rekamMedis =
                        $item->rekamMedisBlockchain;

                    $statusFinalisasi =
                        $rekamMedis?->status_finalisasi
                        ?? 'idle';

                    $lockedAt =
                        $rekamMedis?->locked_at;

                    $sudahDiverifikasiRekamMedisDpjp =
                        $rekamMedis
                        && (
                            $rekamMedis->verified_by_dpjp !== null
                            || $rekamMedis->verified_at_dpjp !== null
                        );

                    $sedangAtauSudahFinalisasi =
                        $statusFinalisasi !== 'idle'
                        || $lockedAt !== null;

                    /*
                    |--------------------------------------------------------------------------
                    | Resume aktif
                    |--------------------------------------------------------------------------
                    */
                    $resumeAktif =
                        $item->resumeMedis;

                    $sudahAdaResume =
                        $resumeAktif !== null;

                    /*
                    |--------------------------------------------------------------------------
                    | CPPT aktif
                    |--------------------------------------------------------------------------
                    */
                    $cpptsAktif =
                        $item
                            ->cppts
                            ->filter(
                                fn ($cppt) =>
                                    (bool) $cppt->is_active
                            );

                    $jumlahCpptAktif =
                        $cpptsAktif->count();

                    /*
                    |--------------------------------------------------------------------------
                    | CPPT aktif yang belum diverifikasi DPJP
                    |--------------------------------------------------------------------------
                    */
                    $cpptBelumDiverifikasi =
                        $cpptsAktif
                            ->filter(function ($cppt) {
                                return
                                    $cppt->verified_by_dpjp === null
                                    || $cppt->verified_at_dpjp === null;
                            })
                            ->count();

                    /*
                    |--------------------------------------------------------------------------
                    | Aturan pembuatan Resume
                    |--------------------------------------------------------------------------
                    |
                    | Resume V1 dapat dibuat apabila:
                    | - pasien masih Dirawat;
                    | - belum memiliki Resume;
                    | - terdapat minimal satu CPPT aktif;
                    | - seluruh CPPT aktif telah diverifikasi DPJP;
                    | - rekam medis belum diverifikasi keseluruhan oleh DPJP;
                    | - rekam medis belum memasuki proses finalisasi.
                    */
                    $bolehBuatResume =
                        $item->status_perawatan === 'Dirawat'
                        && !$sudahAdaResume
                        && !$sedangAtauSudahFinalisasi
                        && !$sudahDiverifikasiRekamMedisDpjp
                        && $jumlahCpptAktif > 0
                        && $cpptBelumDiverifikasi === 0;

                    $alasanTidakBisaBuat =
                        'Resume Medis belum dapat dibuat karena syarat pembuatan Resume belum terpenuhi.';

                    if ($sudahAdaResume) {
                        $alasanTidakBisaBuat =
                            'Resume Medis untuk pasien ini sudah dibuat. Gunakan menu Koreksi Resume apabila masih diperlukan perbaikan.';

                    } elseif (
                        $item->status_perawatan !== 'Dirawat'
                    ) {
                        $alasanTidakBisaBuat =
                            'Resume Medis hanya dapat dibuat ketika pasien masih berstatus Dirawat.';

                    } elseif (
                        $statusFinalisasi === 'finalized'
                    ) {
                        $alasanTidakBisaBuat =
                            'Resume Medis tidak dapat dibuat karena rekam medis sudah final.';

                    } elseif ($sedangAtauSudahFinalisasi) {
                        $alasanTidakBisaBuat =
                            'Resume Medis tidak dapat dibuat karena rekam medis sedang dalam proses finalisasi.';

                    } elseif ($sudahDiverifikasiRekamMedisDpjp) {
                        $alasanTidakBisaBuat =
                            'Resume Medis tidak dapat dibuat karena rekam medis sudah diverifikasi keseluruhan oleh DPJP.';

                    } elseif ($jumlahCpptAktif === 0) {
                        $alasanTidakBisaBuat =
                            'Resume Medis belum dapat dibuat karena belum ada CPPT aktif pada pasien ini.';

                    } elseif ($cpptBelumDiverifikasi > 0) {
                        $alasanTidakBisaBuat =
                            'Resume Medis belum dapat dibuat karena masih terdapat '
                            . $cpptBelumDiverifikasi
                            . ' CPPT aktif yang belum diverifikasi oleh DPJP.';
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Aturan koreksi Resume
                    |--------------------------------------------------------------------------
                    |
                    | Resume aktif dapat dikoreksi selama rekam medis belum
                    | memasuki proses finalisasi.
                    |
                    | Jika sebelumnya verifikasi keseluruhan DPJP sudah dilakukan,
                    | koreksi akan membatalkan current-state verifikasi tersebut.
                    */
                    $bolehKoreksiResume =
                        $sudahAdaResume
                        && $item->status_perawatan === 'Selesai'
                        && (bool) $resumeAktif->is_active
                        && !$sedangAtauSudahFinalisasi;

                    $alasanTidakBisaKoreksi =
                        'Resume Medis belum dapat dikoreksi karena syarat koreksi belum terpenuhi.';

                    if (!$sudahAdaResume) {
                        $alasanTidakBisaKoreksi =
                            'Resume Medis belum tersedia. Buat Resume Medis terlebih dahulu sebelum melakukan koreksi.';

                    } elseif (
                        $item->status_perawatan !== 'Selesai'
                    ) {
                        $alasanTidakBisaKoreksi =
                            'Resume Medis hanya dapat dikoreksi setelah proses rawat inap selesai.';

                    } elseif (
                        $statusFinalisasi === 'finalized'
                    ) {
                        $alasanTidakBisaKoreksi =
                            'Resume Medis tidak dapat dikoreksi karena rekam medis sudah final.';

                    } elseif ($sedangAtauSudahFinalisasi) {
                        $alasanTidakBisaKoreksi =
                            'Resume Medis tidak dapat dikoreksi karena rekam medis sedang dalam proses finalisasi.';

                    } elseif (!$resumeAktif->is_active) {
                        $alasanTidakBisaKoreksi =
                            'Versi Resume Medis ini sudah tidak aktif.';
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Jumlah riwayat versi Resume
                    |--------------------------------------------------------------------------
                    */
                    $jumlahRiwayatResume =
                        $item->relationLoaded(
                            'resumeMedisRiwayat'
                        )
                            ? $item
                                ->resumeMedisRiwayat
                                ->count()
                            : 0;
                @endphp

                <tr
                    class="align-top transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Nomor urut --}}
                    <td class="whitespace-nowrap px-6 py-5 text-center text-sm text-on-surface-variant">
                        {{ $pendaftarans->firstItem() + $index }}
                    </td>

                    {{-- Nomor registrasi dan status --}}
                    <td class="whitespace-normal px-6 py-5">
                        <p class="font-semibold text-on-surface">
                            {{ $item->no_registrasi }}
                        </p>

                        <div class="mt-3 flex flex-wrap gap-2">
                            @if($item->status_perawatan === 'Dirawat')
                                <span class="inline-flex rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
                                    Dirawat
                                </span>
                            @else
                                <span class="inline-flex rounded-full bg-surface-container-high px-2.5 py-1 text-xs font-semibold text-on-surface-variant">
                                    {{ $item->status_perawatan }}
                                </span>
                            @endif

                            @if($statusFinalisasi === 'finalized')
                                <span class="inline-flex rounded-full bg-error-container/30 px-2.5 py-1 text-xs font-semibold text-error">
                                    Final
                                </span>

                            @elseif($sedangAtauSudahFinalisasi)
                                <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                    Proses Finalisasi
                                </span>

                            @elseif($sudahDiverifikasiRekamMedisDpjp)
                                <span class="inline-flex rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
                                    Terverifikasi DPJP
                                </span>

                            @else
                                <span class="inline-flex rounded-full bg-surface-container-high px-2.5 py-1 text-xs font-semibold text-on-surface-variant">
                                    Operasional
                                </span>
                            @endif
                        </div>
                    </td>

                    {{-- Pasien dan status Resume --}}
                    <td class="whitespace-normal px-6 py-5">
                        <div class="min-w-0">
                            <p class="font-medium text-on-surface">
                                {{ $item->pasien->nama_lengkap ?? '-' }}
                            </p>

                            <p class="mt-1 text-xs text-on-surface-variant">
                                RM: {{ $item->pasien->no_rm ?? '-' }}
                            </p>

                            <div class="mt-3 flex flex-wrap gap-2">
                                @if($sudahAdaResume)
                                    <span
                                        class="inline-flex rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary"
                                    >
                                        Resume tersedia
                                    </span>

                                    <span
                                        class="inline-flex rounded-full bg-surface-container-high px-2.5 py-1 text-xs font-semibold text-on-surface-variant"
                                    >
                                        Versi {{ $resumeAktif->versi }}
                                    </span>

                                    @if($resumeAktif->is_koreksi)
                                        <span
                                            class="inline-flex rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary"
                                        >
                                            Resume koreksi
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex rounded-full bg-surface-container-high px-2.5 py-1 text-xs font-semibold text-on-surface-variant"
                                        >
                                            Resume awal
                                        </span>
                                    @endif
                                @else
                                    <span
                                        class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700"
                                    >
                                        Belum ada Resume
                                    </span>
                                @endif
                            </div>
                        </div>
                    </td>

                    {{-- Ruangan dan bed --}}
                    <td class="whitespace-normal px-6 py-5">
                        <p class="font-medium text-on-surface">
                            {{ $item->kasur?->ruangan?->nama_ruangan ?? '-' }}
                        </p>

                        <p class="mt-1 text-xs text-on-surface-variant">
                            Bed: {{ $item->kasur?->nomor_kasur ?? '-' }}
                        </p>
                    </td>

                    {{-- Periode perawatan --}}
                    <td class="whitespace-normal px-6 py-5">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                Masuk
                            </p>

                            <p class="mt-1 whitespace-nowrap text-sm font-medium text-on-surface">
                                {{ $item->tanggal_masuk?->format('d M Y, H:i') ?? '-' }}
                            </p>
                        </div>

                        @if($item->tanggal_keluar)
                            <div class="mt-3">
                                <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                    Keluar
                                </p>

                                <p class="mt-1 whitespace-nowrap text-sm text-on-surface">
                                    {{ $item->tanggal_keluar->format('d M Y, H:i') }}
                                </p>
                            </div>
                        @endif

                        @if($sudahAdaResume)
                            <p class="mt-3 text-xs text-on-surface-variant">
                                Riwayat Resume:
                                <span class="font-semibold text-on-surface">
                                    {{ $jumlahRiwayatResume }}
                                </span>
                            </p>
                        @endif
                    </td>

                    {{-- Aksi --}}
                    <td class="px-6 py-5">
                        <div class="flex justify-center">
                            @if(!$sudahAdaResume)
                                @if($bolehBuatResume)
                                    <x-ui.button
                                        variant="primary"
                                        as="a"
                                        href="{{ route(
                                            'dokter.resume-medis.create',
                                            $item->id_pendaftaran
                                        ) }}"
                                        class="w-full px-3 py-2 text-xs"
                                    >
                                        <svg
                                            class="mr-1.5 h-3.5 w-3.5"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            aria-hidden="true"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                            />
                                        </svg>

                                        Buat Resume
                                    </x-ui.button>
                                @else
                                    <x-ui.button
                                        type="button"
                                        variant="primary"
                                        class="btn-open-resume-info w-full px-3 py-2 text-xs"
                                        data-title="Resume Medis Belum Dapat Dibuat"
                                        data-message="{{ $alasanTidakBisaBuat }}"
                                        data-pasien="{{ $item->pasien->nama_lengkap ?? '-' }}"
                                        data-no-registrasi="{{ $item->no_registrasi }}"
                                    >
                                        <svg
                                            class="mr-1.5 h-3.5 w-3.5"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            aria-hidden="true"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                            />
                                        </svg>

                                        Buat Resume
                                    </x-ui.button>
                                @endif
                            @else
                                @if($bolehKoreksiResume)
                                    <x-ui.button
                                        variant="primary"
                                        as="a"
                                        href="{{ route(
                                            'dokter.resume-medis.koreksi',
                                            $resumeAktif->id_resume
                                        ) }}"
                                        class="w-full px-3 py-2 text-xs"
                                    >
                                        <svg
                                            class="mr-1.5 h-3.5 w-3.5"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            aria-hidden="true"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                            />
                                        </svg>

                                        Koreksi Resume
                                    </x-ui.button>
                                @else
                                    <x-ui.button
                                        type="button"
                                        variant="primary"
                                        class="btn-open-resume-info w-full px-3 py-2 text-xs"
                                        data-title="Resume Medis Tidak Dapat Dikoreksi"
                                        data-message="{{ $alasanTidakBisaKoreksi }}"
                                        data-pasien="{{ $item->pasien->nama_lengkap ?? '-' }}"
                                        data-no-registrasi="{{ $item->no_registrasi }}"
                                    >
                                        <svg
                                            class="mr-1.5 h-3.5 w-3.5"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            aria-hidden="true"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                            />
                                        </svg>

                                        Koreksi Resume
                                    </x-ui.button>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center">
                        @if(filled($search))
                            <p class="text-sm font-medium text-on-surface">
                                Pasien tidak ditemukan
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Tidak ada pasien yang sesuai dengan pencarian
                                “{{ $search }}”.
                            </p>
                        @else
                            <p class="text-sm font-medium text-on-surface">
                                Belum ada Resume Medis yang dapat dikelola
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Pasien yang memenuhi proses pembuatan atau
                                koreksi Resume Medis akan ditampilkan di sini.
                            </p>
                        @endif
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        {{-- Pagination --}}
        @if($pendaftarans->hasPages())
            <div class="border-t border-outline-variant/20 bg-surface-container-low px-6 py-4">
                {{ $pendaftarans->links('components.ui.pagination') }}
            </div>
        @endif
    </x-ui.card>

    {{-- Modal informasi Resume Medis --}}
    <x-ui.modal
        id="modalResumeInfo"
        title="Informasi Resume Medis"
    >
        <div class="space-y-5">
            <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-4">
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-primary/10 text-primary"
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
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                            />
                        </svg>
                    </div>

                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Pasien
                        </p>

                        <p
                            id="resumeInfoPatient"
                            class="mt-1 font-semibold text-on-surface"
                        >
                            -
                        </p>

                        <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Nomor Registrasi
                        </p>

                        <p
                            id="resumeInfoRegistration"
                            class="mt-1 font-mono text-sm text-on-surface"
                        >
                            -
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex items-start gap-3">
                <div
                    class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700"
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
                            d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"
                        />
                    </svg>
                </div>

                <div>
                    <h4
                        id="resumeInfoTitle"
                        class="text-sm font-semibold text-on-surface"
                    >
                        Informasi Resume Medis
                    </h4>

                    <p
                        id="resumeInfoMessage"
                        class="mt-1 text-sm leading-relaxed text-on-surface-variant"
                    >
                        Proses Resume Medis belum dapat dilakukan.
                    </p>
                </div>
            </div>

            <div class="rounded-xl border border-primary/20 bg-primary/10 p-4">
                <p class="text-sm leading-relaxed text-primary">
                    Sistem membatasi proses berdasarkan kesiapan CPPT,
                    status Resume Medis, serta tahapan verifikasi dan
                    finalisasi rekam medis.
                </p>
            </div>
        </div>

        <x-slot name="footer">
            <button
                type="button"
                id="btnCloseResumeInfoModal"
                class="inline-flex items-center justify-center rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-medium text-on-surface-variant transition-colors hover:bg-surface-container-low focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            >
                Mengerti
            </button>
        </x-slot>
    </x-ui.modal>

    @push('scripts')
        <script>
            function openResumeInfoModal(title, message, pasien, noRegistrasi) {
                const modal = document.getElementById('modalResumeInfo');
                const titleElement = document.getElementById('resumeInfoTitle');
                const messageElement = document.getElementById('resumeInfoMessage');
                const patientElement = document.getElementById('resumeInfoPatient');
                const registrationElement = document.getElementById('resumeInfoRegistration');

                if (!modal) {
                    console.error('Modal modalResumeInfo tidak ditemukan.');
                    return;
                }

                if (titleElement) {
                    titleElement.innerText =
                        title || 'Informasi Resume Medis';
                }

                if (messageElement) {
                    messageElement.innerText =
                        message
                        || 'Proses Resume Medis belum dapat dilakukan karena syarat belum terpenuhi.';
                }

                if (patientElement) {
                    patientElement.innerText =
                        pasien || '-';
                }

                if (registrationElement) {
                    registrationElement.innerText =
                        noRegistrasi || '-';
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }

            function closeResumeInfoModal() {
                const modal =
                    document.getElementById('modalResumeInfo');

                if (!modal) {
                    return;
                }

                modal.classList.remove('flex');
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }

            document.addEventListener(
                'DOMContentLoaded',
                function () {
                    document
                        .querySelectorAll(
                            '.btn-open-resume-info'
                        )
                        .forEach(
                            function (button) {
                                button.addEventListener(
                                    'click',
                                    function () {
                                        openResumeInfoModal(
                                            this.dataset.title,
                                            this.dataset.message,
                                            this.dataset.pasien,
                                            this.dataset.noRegistrasi
                                        );
                                    }
                                );
                            }
                        );

                    const btnClose =
                        document.getElementById(
                            'btnCloseResumeInfoModal'
                        );

                    if (btnClose) {
                        btnClose.addEventListener(
                            'click',
                            closeResumeInfoModal
                        );
                    }
                }
            );
        </script>
    @endpush
</x-layouts.app>