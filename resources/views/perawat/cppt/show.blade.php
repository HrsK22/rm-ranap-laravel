<x-layouts.app title="Riwayat CPPT">

    @php
        $statusBlockchain = $pendaftaran
            ->rekamMedisBlockchain
            ?->status_blockchain;

        $sudahAdaResume =
            $pendaftaran->resumeMedis !== null;

        $masihDirawat =
            $pendaftaran->status_perawatan === 'Dirawat';

        $bolehTambahCppt =
            $masihDirawat &&
            !$sudahAdaResume &&
            !in_array(
                $statusBlockchain,
                ['pending_krm', 'finalized'],
                true
            );
    @endphp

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
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">
                Riwayat CPPT
            </h1>

            <p class="mt-1 text-sm text-on-surface-variant">
                Lihat catatan perkembangan, versi dokumen, status verifikasi,
                dan riwayat koreksi CPPT pasien.
            </p>
        </div>

        <x-ui.button
            variant="secondary"
            as="a"
            href="{{ route('perawat.cppt.index') }}"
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
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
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

                @if($pendaftaran->status_perawatan === 'Dirawat')
                    <span
                        class="inline-flex w-fit items-center rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary"
                    >
                        Dirawat
                    </span>
                @else
                    <span
                        class="inline-flex w-fit items-center rounded-full bg-surface-container-high px-3 py-1 text-xs font-semibold text-on-surface-variant"
                    >
                        {{ $pendaftaran->status_perawatan }}
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-5 border-t border-outline-variant/20 pt-5 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Nomor Registrasi
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->no_registrasi }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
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
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Dokter DPJP
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->dpjp->nama_lengkap ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Status Blockchain
                    </p>

                    <p class="mt-1 text-sm font-semibold uppercase text-on-surface">
                        {{ $statusBlockchain ?? 'Belum tersedia' }}
                    </p>
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- Informasi pembatasan --}}
    @if($sudahAdaResume)
        <div
            class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
        >
            CPPT baru tidak dapat ditambahkan karena Resume Medis untuk
            pendaftaran ini sudah dibuat.
        </div>
    @endif

    @if($statusBlockchain === 'finalized')
        <div
            class="mb-6 rounded-lg border border-error/20 bg-error-container/30 px-4 py-3 text-sm text-error"
        >
            CPPT tidak dapat ditambah atau dikoreksi karena rekam medis
            sudah difinalisasi.
        </div>
    @endif

    @if(!$masihDirawat && !$sudahAdaResume && $statusBlockchain !== 'finalized')
        <div
            class="mb-6 rounded-lg border border-outline-variant/30 bg-surface-container-low px-4 py-3 text-sm text-on-surface-variant"
        >
            Pasien sudah tidak menjalani rawat inap. Riwayat CPPT tetap
            dapat dilihat, tetapi CPPT baru tidak dapat ditambahkan.
        </div>
    @endif

    {{-- Riwayat CPPT --}}
    <x-ui.card
        title="Catatan Perkembangan Pasien Terintegrasi (CPPT)"
        description="Riwayat SOAP, versi dokumen, verifikasi DPJP, dan koreksi CPPT pasien."
        :noPadding="true"
    >
        <x-slot:headerActions>
            @if($bolehTambahCppt)
                <x-ui.button
                    variant="primary"
                    as="a"
                    href="{{ route(
                        'perawat.cppt.create',
                        $pendaftaran->id_pendaftaran
                    ) }}"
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
                            d="M12 4v16m8-8H4"
                        />
                    </svg>

                    Tambah CPPT
                </x-ui.button>
            @else
                <x-ui.button
                    variant="secondary"
                    type="button"
                    disabled
                >
                    Tambah CPPT Tidak Tersedia
                </x-ui.button>
            @endif
        </x-slot:headerActions>

        <x-ui.table
            :headers="[
                [
                    'label' => 'Catatan dan Petugas',
                    'classes' => 'w-64'
                ],
                'SOAP dan Instruksi',
                [
                    'label' => 'Verifikasi',
                    'classes' => 'w-48'
                ],
                [
                    'label' => 'Aksi',
                    'classes' => 'w-40 text-center'
                ],
            ]"
        >
            @forelse($cppts as $cppt)
                @php
                    /*
                     * Sumber kebenaran status versi sekarang
                     * adalah field is_active.
                     */
                    $isCpptAktif =
                        (bool) $cppt->is_active;

                    /*
                     * Koreksi hanya boleh dilakukan terhadap
                     * versi aktif yang sudah tercatat di
                     * blockchain dan belum FINALIZED.
                     */
                    $bolehKoreksiCppt =
                        $isCpptAktif &&
                        $statusBlockchain !== 'finalized' &&
                        !empty($cppt->tx_hash);
                @endphp

                <tr
                    class="align-top transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                >
                    {{-- Catatan dan pembuat --}}
                    <td class="whitespace-normal px-6 py-5">
                        <div class="flex flex-wrap gap-2">
                            <span
                                class="inline-flex rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary"
                            >
                                CPPT {{ $cppt->cppt_ke }}
                            </span>

                            <span
                                class="inline-flex rounded-full bg-surface-container-high px-2.5 py-1 text-xs font-semibold text-on-surface-variant"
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
                            <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                {{ $cppt->pembuat->role ?? '-' }}
                            </p>

                            <p class="mt-1 text-sm font-medium text-on-surface">
                                {{ $cppt->pembuat->nama_lengkap ?? '-' }}
                            </p>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            @if($cppt->is_koreksi)
                                <span
                                    class="inline-flex rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary"
                                >
                                    Koreksi
                                </span>
                            @else
                                <span
                                    class="inline-flex rounded-full bg-surface-container-high px-2.5 py-1 text-xs font-semibold text-on-surface-variant"
                                >
                                    Versi Awal
                                </span>
                            @endif

                            @if($isCpptAktif)
                                <span
                                    class="inline-flex rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary"
                                >
                                    Aktif
                                </span>
                            @else
                                <span
                                    class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700"
                                >
                                    Tidak Aktif
                                </span>
                            @endif
                        </div>

                        @if($cppt->is_koreksi && $cppt->cpptAsal)
                            <div
                                class="mt-3 rounded-lg border border-primary/15 bg-primary/5 px-3 py-2"
                            >
                                <p class="text-xs leading-relaxed text-on-surface-variant">
                                    Koreksi dari
                                    <span class="font-semibold text-on-surface">
                                        CPPT {{ $cppt->cpptAsal->cppt_ke }}
                                        Versi {{ $cppt->cpptAsal->versi }}
                                    </span>
                                </p>

                                <p class="mt-1 text-xs leading-relaxed text-on-surface-variant">
                                    {{ $cppt->cpptAsal->waktu_catatan?->format('d M Y, H:i') ?? '-' }}
                                    WIB
                                </p>

                                @if($cppt->cpptAsal->pembuat)
                                    <p class="mt-1 text-xs leading-relaxed text-on-surface-variant">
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
                        <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                            {{-- Subjektif --}}
                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-2.5"
                            >
                                <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                    Subjektif
                                </p>

                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">
                                    {{ $cppt->subjektif ?: '-' }}
                                </p>
                            </div>

                            {{-- Objektif --}}
                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-2.5"
                            >
                                <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                    Objektif
                                </p>

                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">
                                    {{ $cppt->objektif ?: '-' }}
                                </p>
                            </div>

                            {{-- Asesmen --}}
                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-2.5"
                            >
                                <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                    Asesmen
                                </p>

                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">
                                    {{ $cppt->asesmen ?: '-' }}
                                </p>
                            </div>

                            {{-- Plan --}}
                            <div
                                class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest px-3 py-2.5"
                            >
                                <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                    Plan
                                </p>

                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">
                                    {{ $cppt->plan ?: '-' }}
                                </p>
                            </div>

                            {{-- Instruksi --}}
                            @if($cppt->instruksi)
                                <div
                                    class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 lg:col-span-2"
                                >
                                    <p class="text-xs font-bold uppercase tracking-wide text-amber-800">
                                        Instruksi Medis
                                    </p>

                                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-amber-900">
                                        {{ $cppt->instruksi }}
                                    </p>
                                </div>
                            @endif

                            {{-- Bukti blockchain pencatatan --}}
                            @if($cppt->tx_hash)
                                <div
                                    class="rounded-lg border border-outline-variant/20 bg-surface-container-low px-3 py-2.5 lg:col-span-2"
                                >
                                    <p
                                        class="mb-2 text-xs font-bold uppercase tracking-wide text-on-surface-variant"
                                    >
                                        Bukti Pencatatan Blockchain
                                    </p>

                                    <div class="grid grid-cols-1 gap-3 xl:grid-cols-3">
                                        <div>
                                            <p class="text-xs font-semibold text-on-surface">
                                                Nomor CPPT
                                            </p>

                                            <p class="mt-1 font-mono text-xs text-on-surface-variant">
                                                {{ $cppt->cppt_ke }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-xs font-semibold text-on-surface">
                                                Versi
                                            </p>

                                            <p class="mt-1 font-mono text-xs text-on-surface-variant">
                                                {{ $cppt->versi }}
                                            </p>
                                        </div>

                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold text-on-surface">
                                                Transaction Hash
                                            </p>

                                            <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                                                {{ $cppt->tx_hash }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </td>

                    {{-- Verifikasi DPJP --}}
                    <td class="whitespace-normal px-6 py-5">
                        @if($cppt->is_verified_dpjp)
                            <x-ui.badge color="green">
                                Terverifikasi
                            </x-ui.badge>

                            <p class="mt-2 text-xs font-medium text-on-surface">
                                {{ $cppt->verifikator->nama_lengkap ?? '-' }}
                            </p>

                            @if($cppt->verified_at)
                                <p class="mt-1 text-xs text-on-surface-variant">
                                    {{ $cppt->verified_at->format('d/m/Y H:i') }}
                                </p>
                            @endif

                            @if($cppt->wallet_address_dpjp)
                                <div class="mt-3">
                                    <p class="text-xs font-semibold text-on-surface">
                                        Wallet DPJP
                                    </p>

                                    <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                                        {{ $cppt->wallet_address_dpjp }}
                                    </p>
                                </div>
                            @endif

                            @if($cppt->tx_hash_verif_dpjp)
                                <div class="mt-3">
                                    <p class="text-xs font-semibold text-on-surface">
                                        Tx Verifikasi
                                    </p>

                                    <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                                        {{ $cppt->tx_hash_verif_dpjp }}
                                    </p>
                                </div>
                            @endif

                        @elseif(!$isCpptAktif)
                            <x-ui.badge color="gray">
                                Tidak Aktif
                            </x-ui.badge>

                            <p class="mt-2 text-xs leading-relaxed text-on-surface-variant">
                                Versi ini telah digantikan oleh versi koreksi.
                            </p>

                        @elseif($cppt->tx_hash)
                            <x-ui.badge color="yellow">
                                Menunggu DPJP
                            </x-ui.badge>

                            <p class="mt-2 text-xs leading-relaxed text-on-surface-variant">
                                Versi aktif sudah tercatat di blockchain dan
                                menunggu verifikasi DPJP.
                            </p>

                        @else
                            <x-ui.badge color="yellow">
                                Belum Sinkron
                            </x-ui.badge>

                            <p class="mt-2 text-xs leading-relaxed text-on-surface-variant">
                                CPPT belum memiliki bukti transaksi blockchain.
                            </p>
                        @endif
                    </td>

                    {{-- Aksi --}}
                    <td class="whitespace-normal px-6 py-5">
                        <div class="flex flex-col items-center">
                            @if($bolehKoreksiCppt)
                                <x-ui.button
                                    variant="secondary"
                                    as="a"
                                    href="{{ route(
                                        'perawat.cppt.koreksi',
                                        $cppt->id_cppt
                                    ) }}"
                                >
                                    Koreksi
                                </x-ui.button>

                                @if($statusBlockchain === 'pending_krm')
                                    <p class="mt-2 text-center text-xs leading-relaxed text-amber-700">
                                        Jika dikoreksi, validasi Kepala Ruangan
                                        harus dilakukan ulang.
                                    </p>
                                @endif
                            @else
                                <span class="text-xs text-on-surface-variant">
                                    Tidak tersedia
                                </span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-6 py-12 text-center">
                        <p class="text-sm font-medium text-on-surface">
                            Belum ada CPPT
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            Catatan perkembangan pasien akan ditampilkan
                            setelah CPPT pertama dibuat.
                        </p>
                    </td>
                </tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>

</x-layouts.app>