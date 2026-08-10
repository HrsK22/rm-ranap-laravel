<x-layouts.app title="Audit Rekam Medis & Blockchain">

    @php
        $rmb = $pendaftaran->rekamMedisBlockchain;
        $resumeAktif = $pendaftaran->resumeMedis;
        $resumeRiwayat = $pendaftaran->resumeMedisRiwayat ?? collect();

        /*
        |--------------------------------------------------------------------------
        | Status blockchain lokal
        |--------------------------------------------------------------------------
        | Utamakan kolom status_blockchain karena setelah koreksi Resume/CPPT,
        | backend dapat mereset status dari pending_krm kembali menjadi active.
        */
        $statusBlockchain = $rmb?->status_blockchain;

        if ($statusBlockchain) {
            $statusChain = match ($statusBlockchain) {
                'pending_krm' => 'PENDING_KRM',
                'finalized' => 'FINALIZED',
                default => 'ACTIVE',
            };
        } else {
            /*
            |--------------------------------------------------------------------------
            | Fallback untuk data lama
            |--------------------------------------------------------------------------
            | Jika status_blockchain belum ada tetapi tx_hash sudah ada,
            | status tetap bisa dibaca dari tx hash.
            */
            if ($rmb && $rmb->tx_hash_karu && !$rmb->tx_hash_krm) {
                $statusChain = 'PENDING_KRM';
            } elseif ($rmb && $rmb->tx_hash_karu && $rmb->tx_hash_krm) {
                $statusChain = 'FINALIZED';
            } else {
                $statusChain = 'ACTIVE';
            }
        }

        $role = Auth::user()->getRawRole();
        $isKaru = $role === 'Kepala Ruangan';
        $isKRM = $role === 'Kepala Rekam Medis';

        $karuSudahValidasi = in_array(
            $statusChain,
            ['PENDING_KRM', 'FINALIZED'],
            true
        );

        $krmSudahFinalisasi = $statusChain === 'FINALIZED';

        /*
        |--------------------------------------------------------------------------
        | Resume versi terdahulu
        |--------------------------------------------------------------------------
        | Resume aktif ditampilkan lengkap pada bagian utama. Versi lainnya
        | ditampilkan sebagai riwayat yang dapat dibuka untuk audit lengkap.
        */
        $resumeRiwayatLama = $resumeRiwayat
            ->reject(function ($resumeItem) use ($resumeAktif) {
                return $resumeAktif
                    && $resumeItem->id_resume === $resumeAktif->id_resume;
            })
            ->values();

        $ringkasanResumeFields = [
            'indikasi_dirawat' => 'Indikasi Dirawat',
            'diagnosa_masuk' => 'Diagnosa Masuk',
            'ringkasan_riwayat_penyakit' => 'Ringkasan Riwayat Penyakit',
            'pemeriksaan_fisik' => 'Pemeriksaan Fisik',
        ];

        $hasilPerawatanFields = [
            'lab_usg_ekg_ctg' => 'Hasil Lab / USG / EKG',
            'alergi' => 'Riwayat Alergi',
            'diet' => 'Diet / Nutrisi',
            'terapi_selama_dirawat' => 'Terapi Selama Dirawat',
        ];

        $kepulanganFields = [
            'instruksi_edukasi' => 'Instruksi / Edukasi Saat Pulang',
            'cara_pulang' => 'Cara Pulang',
        ];
    @endphp

    {{-- Notifikasi --}}
    @if(session('success'))
        <div
            role="alert"
            class="mb-6 flex items-start gap-3 rounded-lg border border-primary/20 bg-primary/10 px-4 py-3 text-sm font-medium text-primary"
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
                    d="M5 13l4 4L19 7"
                />
            </svg>

            <p>{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div
            role="alert"
            class="mb-6 flex items-start gap-3 rounded-lg border border-error/20 bg-error-container/30 px-4 py-3 text-sm font-medium text-error"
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

            <p>{{ session('error') }}</p>
        </div>
    @endif

    @if($errors->any())
        <div
            role="alert"
            class="mb-6 flex items-start gap-3 rounded-lg border border-error/20 bg-error-container/30 px-4 py-3 text-sm font-medium text-error"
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

            <p>{{ $errors->first() }}</p>
        </div>
    @endif

    {{-- Header halaman --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">
                Audit dan Verifikasi Rekam Medis
            </h1>

            <p class="mt-1 text-sm text-on-surface-variant">
                Periksa CPPT, Resume Medis, jejak koreksi, dan bukti integritas
                sebelum melakukan otorisasi blockchain.
            </p>
        </div>

        <x-ui.button
            variant="secondary"
            as="a"
            href="{{ route('otoritas.verifikasi-resume.index') }}"
            class="w-full sm:w-auto"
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

    {{-- Ringkasan pasien dan dokumen --}}
    <x-ui.card>
        <div class="flex flex-col gap-5">

            {{-- Identitas pasien dan status dokumen --}}
            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">

            {{-- Identitas pasien --}}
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
                    <h2 class="wrap-break-words text-xl font-bold text-on-surface">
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

                {{-- Status dokumen --}}
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.badge color="gray">
                        {{ $pendaftaran->status_perawatan }}
                    </x-ui.badge>

                    @if($statusChain === 'ACTIVE')
                        <x-ui.badge color="gray">
                            Blockchain: Active
                        </x-ui.badge>
                    @elseif($statusChain === 'PENDING_KRM')
                        <x-ui.badge color="yellow">
                            Blockchain: Pending KRM
                        </x-ui.badge>
                    @elseif($statusChain === 'FINALIZED')
                        <x-ui.badge color="green">
                            Blockchain: Finalized
                        </x-ui.badge>
                    @endif

                    @if($resumeAktif)
                        @if($resumeAktif->is_koreksi)
                            <x-ui.badge color="blue">
                                Resume Aktif: Koreksi
                            </x-ui.badge>
                        @else
                            <x-ui.badge color="gray">
                                Resume Aktif: Awal
                            </x-ui.badge>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Detail registrasi --}}
            <div class="grid grid-cols-1 gap-5 border-t border-outline-variant/20 pt-5 sm:grid-cols-2 lg:grid-cols-3">

                {{-- Nomor registrasi --}}
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Nomor Registrasi
                    </p>

                    <p class="mt-1 font-mono text-sm font-semibold text-on-surface">
                        {{ $pendaftaran->no_registrasi }}
                    </p>
                </div>

                {{-- DPJP --}}
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Dokter Penanggung Jawab
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $pendaftaran->dpjp->nama_lengkap ?? '-' }}
                    </p>
                </div>

                {{-- Jumlah riwayat Resume --}}
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        Versi Resume Terdahulu
                    </p>

                    <p class="mt-1 text-sm font-medium text-on-surface">
                        {{ $resumeRiwayatLama->count() }} dokumen
                    </p>
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- Progres otorisasi blockchain --}}
    <x-ui.card
        title="Progres Otorisasi Blockchain"
        description="Dokumen melewati validasi Kepala Ruangan sebelum difinalisasi Kepala Rekam Medis."
    >
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            {{-- Tahap Karu --}}
            <div
                class="rounded-xl border p-5 {{ $karuSudahValidasi
                    ? 'border-primary/20 bg-primary/5'
                    : 'border-outline-variant/30 bg-surface-container-low' }}"
            >
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Tahap 1
                        </p>

                        <h3 class="mt-1 font-semibold text-on-surface">
                            Validasi Kepala Ruangan
                        </h3>
                    </div>

                    @if($karuSudahValidasi)
                        <x-ui.badge color="blue">
                            Terkonfirmasi
                        </x-ui.badge>
                    @else
                        <x-ui.badge color="gray">
                            Menunggu
                        </x-ui.badge>
                    @endif
                </div>

                <p class="mt-4 text-sm text-on-surface-variant">
                    {{ $karuSudahValidasi
                        ? 'Dokumen telah divalidasi oleh Kepala Ruangan.'
                        : 'Dokumen belum memperoleh validasi Kepala Ruangan.' }}
                </p>

                <div class="mt-4 space-y-3 border-t border-outline-variant/20 pt-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Wallet Karu
                        </p>

                        <p class="mt-1 break-all font-mono text-xs text-on-surface">
                            {{ $karuSudahValidasi
                                ? ($rmb?->wallet_karu ?? '-')
                                : '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Transaction Hash
                        </p>

                        <p class="mt-1 break-all font-mono text-xs text-on-surface">
                            {{ $karuSudahValidasi
                                ? ($rmb?->tx_hash_karu ?? '-')
                                : '-' }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Tahap KRM --}}
            <div
                class="rounded-xl border p-5 {{ $krmSudahFinalisasi
                    ? 'border-primary/20 bg-primary/5'
                    : 'border-outline-variant/30 bg-surface-container-low' }}"
            >
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Tahap 2
                        </p>

                        <h3 class="mt-1 font-semibold text-on-surface">
                            Finalisasi Kepala Rekam Medis
                        </h3>
                    </div>

                    @if($krmSudahFinalisasi)
                        <x-ui.badge color="green">
                            Finalized
                        </x-ui.badge>
                    @else
                        <x-ui.badge color="gray">
                            Menunggu
                        </x-ui.badge>
                    @endif
                </div>

                <p class="mt-4 text-sm text-on-surface-variant">
                    {{ $krmSudahFinalisasi
                        ? 'Dokumen telah difinalisasi dan dikunci.'
                        : 'Dokumen belum memperoleh finalisasi Kepala Rekam Medis.' }}
                </p>

                <div class="mt-4 space-y-3 border-t border-outline-variant/20 pt-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Wallet KRM
                        </p>

                        <p class="mt-1 break-all font-mono text-xs text-on-surface">
                            {{ $krmSudahFinalisasi
                                ? ($rmb?->wallet_krm ?? '-')
                                : '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            Transaction Hash
                        </p>

                        <p class="mt-1 break-all font-mono text-xs text-on-surface">
                            {{ $krmSudahFinalisasi
                                ? ($rmb?->tx_hash_krm ?? '-')
                                : '-' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- Seluruh riwayat CPPT --}}
    <x-ui.card
        title="Riwayat CPPT Lengkap"
        description="Menampilkan CPPT asli, CPPT koreksi, status aktif, dan jejak verifikasi DPJP."
        :noPadding="true"
    >
        <div class="max-h-160 overflow-auto">
            <x-ui.table
                :headers="[
                    [
                        'label' => 'Waktu dan Petugas',
                        'classes' => 'w-60',
                    ],
                    'SOAP, Instruksi, dan Bukti Integritas',
                ]"
            >
                @forelse($pendaftaran->cppts as $cppt)
                    @php
                        $isCpptAktif = (bool) $cppt->is_active;
                    @endphp

                    <tr
                        class="align-top transition-colors odd:bg-surface-container-lowest even:bg-surface hover:bg-primary/5"
                    >
                        {{-- Waktu dan petugas --}}
                        <td class="whitespace-normal px-6 py-5">
                            <p class="font-semibold text-on-surface">
                                {{ $cppt->waktu_catatan?->format('d M Y') ?? '-' }}
                            </p>

                            <p class="mt-1 text-sm font-medium text-primary">
                                {{ $cppt->waktu_catatan?->format('H:i') ?? '-' }}
                                WIB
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
                                <x-ui.badge color="gray">
                                    CPPT {{ $cppt->cppt_ke }}
                                </x-ui.badge>

                                <x-ui.badge color="gray">
                                    Versi {{ $cppt->versi }}
                                </x-ui.badge>

                                @if($cppt->is_koreksi)
                                    <x-ui.badge color="blue">
                                        Koreksi
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge color="gray">
                                        Versi Awal
                                    </x-ui.badge>
                                @endif

                                @if($isCpptAktif)
                                    <x-ui.badge color="green">
                                        Aktif
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge color="yellow">
                                        Tidak Aktif
                                    </x-ui.badge>
                                @endif

                                @if($cppt->is_verified_dpjp)
                                    <x-ui.badge color="green">
                                        Terverifikasi DPJP
                                    </x-ui.badge>
                                @elseif($isCpptAktif)
                                    <x-ui.badge color="red">
                                        Belum Verifikasi DPJP
                                    </x-ui.badge>
                                @endif
                            </div>

                            @if($cppt->is_koreksi && $cppt->cpptAsal)
                                <div class="mt-3 rounded-lg border border-primary/15 bg-primary/5 px-3 py-2">
                                    <p class="text-xs text-on-surface-variant">
                                        Koreksi dari
                                        <span class="font-semibold text-on-surface">
                                            CPPT {{ $cppt->cpptAsal->cppt_ke }}
                                            Versi {{ $cppt->cpptAsal->versi }}
                                        </span>
                                    </p>

                                    @if($cppt->cpptAsal->pembuat)
                                        <p class="mt-1 text-xs text-on-surface-variant">
                                            Dibuat oleh
                                            <span class="font-medium text-on-surface">
                                                {{ $cppt->cpptAsal->pembuat->nama_lengkap ?? '-' }}
                                            </span>
                                        </p>
                                    @endif
                                </div>
                            @endif
                        </td>

                        {{-- SOAP dan integritas --}}
                        <td class="min-w-180 whitespace-normal px-6 py-5">
                            <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                                <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3">
                                    <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                        Subjektif
                                    </p>

                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($cppt->subjektif ?: '-') }}</p>
                                </div>

                                <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3">
                                    <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                        Objektif
                                    </p>

                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($cppt->objektif ?: '-') }}</p>
                                </div>

                                <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3">
                                    <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                        Asesmen
                                    </p>

                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($cppt->asesmen ?: '-') }}</p>
                                </div>

                                <div class="rounded-lg border border-outline-variant/20 bg-surface-container-lowest p-3">
                                    <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                        Plan
                                    </p>

                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($cppt->plan ?: '-') }}</p>
                                </div>

                                @if($cppt->instruksi)
                                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 lg:col-span-2">
                                        <p class="text-xs font-bold uppercase tracking-wide text-amber-800">
                                            Instruksi Medis
                                        </p>

                                        <p class="mt-1 whitespace-pre-line text-sm leading-6 text-amber-900">{{ trim($cppt->instruksi) }}</p>
                                    </div>
                                @endif

                                @if($cppt->tx_hash || $cppt->tx_hash_verif_dpjp)
                                    <div
                                        class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-3 lg:col-span-2"
                                    >
                                        <p class="mb-3 text-xs font-bold uppercase tracking-wide text-on-surface-variant">
                                            Bukti Blockchain
                                        </p>

                                        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                                            <div>
                                                <p class="text-xs font-semibold text-on-surface">
                                                    Identitas CPPT
                                                </p>

                                                <p class="mt-1 text-xs text-on-surface-variant">
                                                    CPPT
                                                    <span class="font-semibold">
                                                        {{ $cppt->cppt_ke }}
                                                    </span>
                                                    —
                                                    Versi
                                                    <span class="font-semibold">
                                                        {{ $cppt->versi }}
                                                    </span>
                                                </p>
                                            </div>

                                            @if($cppt->wallet_address_perawat)
                                                <div class="min-w-0">
                                                    <p class="text-xs font-semibold text-on-surface">
                                                        Wallet Perawat
                                                    </p>

                                                    <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                                                        {{ $cppt->wallet_address_perawat }}
                                                    </p>
                                                </div>
                                            @endif

                                            @if($cppt->tx_hash)
                                                <div class="min-w-0">
                                                    <p class="text-xs font-semibold text-on-surface">
                                                        Tx Pencatatan CPPT
                                                    </p>

                                                    <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                                                        {{ $cppt->tx_hash }}
                                                    </p>
                                                </div>
                                            @endif

                                            @if($cppt->tx_hash_verif_dpjp)
                                                <div class="min-w-0">
                                                    <p class="text-xs font-semibold text-on-surface">
                                                        Tx Verifikasi DPJP
                                                    </p>

                                                    <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                                                        {{ $cppt->tx_hash_verif_dpjp }}
                                                    </p>
                                                </div>
                                            @endif

                                            @if($cppt->wallet_address_dpjp)
                                                <div class="min-w-0">
                                                    <p class="text-xs font-semibold text-on-surface">
                                                        Wallet DPJP
                                                    </p>

                                                    <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                                                        {{ $cppt->wallet_address_dpjp }}
                                                    </p>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="px-6 py-12 text-center">
                            <p class="text-sm font-medium text-on-surface">
                                Belum ada riwayat CPPT
                            </p>

                            <p class="mt-1 text-sm text-on-surface-variant">
                                Catatan perkembangan pasien belum tersedia.
                            </p>
                        </td>
                    </tr>
                @endforelse
            </x-ui.table>
        </div>
    </x-ui.card>

    {{-- Resume Medis aktif --}}
    <x-ui.card
        title="Resume Medis Aktif"
        description="Versi Resume Medis terbaru yang menjadi dasar proses otorisasi."
    >
        @if($resumeAktif)
            <div class="mb-6 flex flex-wrap gap-2">
                @if($resumeAktif->is_koreksi)
                    <x-ui.badge color="blue">
                        Resume Koreksi
                    </x-ui.badge>
                @else
                    <x-ui.badge color="gray">
                        Resume Awal
                    </x-ui.badge>
                @endif

                <x-ui.badge color="green">
                    Resume Aktif
                </x-ui.badge>

                <x-ui.badge color="gray">
                    Versi {{ $resumeAktif->versi }}
                </x-ui.badge>

                <x-ui.badge color="gray">
                    Versi Terdahulu: {{ $resumeRiwayatLama->count() }}
                </x-ui.badge>
            </div>

            {{-- Ringkasan klinis --}}
            <section>
                <div class="mb-4 flex items-center gap-3">
                    <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                    <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                        Ringkasan Klinis
                    </h3>

                    <div class="h-px flex-1 bg-outline-variant/20"></div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach($ringkasanResumeFields as $field => $label)
                        <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                {{ $label }}
                            </p>

                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeAktif->{$field} ?: '-') }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Hasil perawatan --}}
            <section class="mt-8">
                <div class="mb-4 flex items-center gap-3">
                    <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                    <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                        Hasil Perawatan
                    </h3>

                    <div class="h-px flex-1 bg-outline-variant/20"></div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach($hasilPerawatanFields as $field => $label)
                        <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                {{ $label }}
                            </p>

                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeAktif->{$field} ?: '-') }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Informasi kepulangan --}}
            <section class="mt-8">
                <div class="mb-4 flex items-center gap-3">
                    <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                    <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                        Informasi Kepulangan
                    </h3>

                    <div class="h-px flex-1 bg-outline-variant/20"></div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach($kepulanganFields as $field => $label)
                        <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                {{ $label }}
                            </p>

                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeAktif->{$field} ?: '-') }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Diagnosis dan tindakan --}}
            <section class="mt-8">
                <div class="mb-4 flex items-center gap-3">
                    <div class="h-5 w-1 shrink-0 rounded-full bg-primary"></div>

                    <h3 class="shrink-0 text-sm font-semibold text-on-surface">
                        Diagnosis dan Tindakan
                    </h3>

                    <div class="h-px flex-1 bg-outline-variant/20"></div>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5">
                        <p class="text-sm font-semibold text-on-surface">
                            Diagnosis Akhir (ICD-10)
                        </p>

                        <div class="mt-4 space-y-2">
                            @forelse($resumeAktif->diagnosis as $diag)
                                <div class="rounded-lg border border-primary/15 bg-surface-container-lowest p-3">
                                    <p class="text-xs font-bold text-primary">
                                        {{ $diag->kode }}
                                    </p>

                                    <p class="mt-1 text-sm text-on-surface">
                                        {{ $diag->nama_diagnosis }}
                                    </p>
                                </div>
                            @empty
                                <p class="text-sm italic text-on-surface-variant">
                                    Tidak ada diagnosis.
                                </p>
                            @endforelse
                        </div>
                    </div>

                    <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-5">
                        <p class="text-sm font-semibold text-on-surface">
                            Tindakan Medis (ICD-9)
                        </p>

                        <div class="mt-4 space-y-2">
                            @forelse($resumeAktif->tindakan as $tindak)
                                <div class="rounded-lg border border-primary/15 bg-surface-container-lowest p-3">
                                    <p class="text-xs font-bold text-primary">
                                        {{ $tindak->kode }}
                                    </p>

                                    <p class="mt-1 text-sm text-on-surface">
                                        {{ $tindak->nama_tindakan }}
                                    </p>
                                </div>
                            @empty
                                <p class="text-sm italic text-on-surface-variant">
                                    Tidak ada tindakan.
                                </p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </section>

            {{-- Bukti integritas Resume aktif --}}
            <section class="mt-8 rounded-xl border border-outline-variant/20 bg-surface-container-low p-5">
                <p class="text-xs font-bold uppercase tracking-wide text-on-surface-variant">
                    Bukti Pencatatan Blockchain Resume Aktif
                </p>

                <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <div>
                        <p class="text-xs font-semibold text-on-surface">
                            Versi Resume
                        </p>

                        <p class="mt-1 text-sm font-semibold text-on-surface-variant">
                            Versi {{ $resumeAktif->versi }}
                        </p>
                    </div>

                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-on-surface">
                            Transaction Hash
                        </p>

                        <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                            {{ $resumeAktif->tx_hash ?? '-' }}
                        </p>
                    </div>

                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-on-surface">
                            Wallet DPJP
                        </p>

                        <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                            {{ $resumeAktif->wallet_address_dpjp ?? '-' }}
                        </p>
                    </div>
                </div>
            </section>
        @else
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                <p class="text-sm font-medium text-amber-900">
                    Resume Medis belum tersedia
                </p>

                <p class="mt-1 text-sm text-amber-800">
                    Validasi Kepala Ruangan atau Kepala Rekam Medis belum dapat
                    dilakukan.
                </p>
            </div>
        @endif
    </x-ui.card>

    {{-- Riwayat Resume lengkap --}}
    @if($resumeRiwayatLama->isNotEmpty())
        <x-ui.card
            title="Riwayat Resume Medis"
            description="Buka setiap versi untuk membandingkan isi Resume Medis sebelum dan sesudah koreksi."
        >
            <div class="space-y-4">
                @foreach($resumeRiwayatLama as $resumeItem)
                    <details
                        class="group overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container-lowest"
                    >
                        <summary
                            class="flex cursor-pointer list-none items-center justify-between gap-4 bg-surface-container-low px-5 py-4 transition-colors hover:bg-primary/5"
                        >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-semibold text-on-surface">
                                        @if($resumeItem->is_koreksi)
                                            Resume Versi {{ $resumeItem->versi }} — Koreksi
                                        @else
                                            Resume Versi {{ $resumeItem->versi }} — Awal
                                        @endif
                                    </p>

                                    <x-ui.badge color="gray">
                                        Riwayat
                                    </x-ui.badge>
                                </div>

                                @if($resumeItem->created_at)
                                    <p class="mt-2 text-xs text-on-surface-variant">
                                        Dibuat
                                        <span class="font-medium text-on-surface">
                                            {{ $resumeItem->created_at->format('d M Y, H:i') }} WIB
                                        </span>
                                    </p>
                                @endif

                                <div class="mt-2 flex flex-wrap gap-3 text-xs text-on-surface-variant">
                                    <span>
                                        Versi
                                        <span class="font-semibold text-on-surface">
                                            {{ $resumeItem->versi }}
                                        </span>
                                    </span>

                                    @if($resumeItem->tx_hash)
                                        <span class="break-all font-mono">
                                            Tx: {{ $resumeItem->tx_hash }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <svg
                                class="h-5 w-5 shrink-0 text-on-surface-variant transition-transform group-open:rotate-180"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M19 9l-7 7-7-7"
                                />
                            </svg>
                        </summary>

                        <div class="border-t border-outline-variant/20 p-5">
                            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                @foreach($ringkasanResumeFields as $field => $label)
                                    <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                            {{ $label }}
                                        </p>

                                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeItem->{$field} ?: '-') }}</p>
                                    </div>
                                @endforeach

                                @foreach($hasilPerawatanFields as $field => $label)
                                    <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                            {{ $label }}
                                        </p>

                                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeItem->{$field} ?: '-') }}</p>
                                    </div>
                                @endforeach

                                @foreach($kepulanganFields as $field => $label)
                                    <div class="rounded-lg border border-outline-variant/20 bg-surface-container-low p-4">
                                        <p class="text-xs font-bold uppercase tracking-wide text-primary">
                                            {{ $label }}
                                        </p>

                                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-on-surface">{{ trim($resumeItem->{$field} ?: '-') }}</p>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-2">
                                <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-4">
                                    <p class="text-sm font-semibold text-on-surface">
                                        Diagnosis Akhir (ICD-10)
                                    </p>

                                    <div class="mt-3 space-y-2">
                                        @forelse($resumeItem->diagnosis as $diag)
                                            <div class="rounded-lg bg-surface-container-lowest p-3">
                                                <p class="text-xs font-bold text-primary">
                                                    {{ $diag->kode }}
                                                </p>

                                                <p class="mt-1 text-sm text-on-surface">
                                                    {{ $diag->nama_diagnosis }}
                                                </p>
                                            </div>
                                        @empty
                                            <p class="text-sm italic text-on-surface-variant">
                                                Tidak ada diagnosis.
                                            </p>
                                        @endforelse
                                    </div>
                                </div>

                                <div class="rounded-xl border border-outline-variant/20 bg-surface-container-low p-4">
                                    <p class="text-sm font-semibold text-on-surface">
                                        Tindakan Medis (ICD-9)
                                    </p>

                                    <div class="mt-3 space-y-2">
                                        @forelse($resumeItem->tindakan as $tindak)
                                            <div class="rounded-lg bg-surface-container-lowest p-3">
                                                <p class="text-xs font-bold text-primary">
                                                    {{ $tindak->kode }}
                                                </p>

                                                <p class="mt-1 text-sm text-on-surface">
                                                    {{ $tindak->nama_tindakan }}
                                                </p>
                                            </div>
                                        @empty
                                            <p class="text-sm italic text-on-surface-variant">
                                                Tidak ada tindakan.
                                            </p>
                                        @endforelse
                                    </div>
                                </div>
                            </div>

                            <div class="mt-6 rounded-xl border border-outline-variant/20 bg-surface-container-low p-4">
                                <p class="text-xs font-bold uppercase tracking-wide text-on-surface-variant">
                                    Bukti Blockchain Versi Ini
                                </p>

                                <div class="mt-3 grid grid-cols-1 gap-4 lg:grid-cols-3">
                                    <div>
                                        <p class="text-xs font-semibold text-on-surface">
                                            Versi Resume
                                        </p>

                                        <p class="mt-1 text-sm font-semibold text-on-surface-variant">
                                            {{ $resumeItem->versi }}
                                        </p>
                                    </div>

                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-on-surface">
                                            Transaction Hash
                                        </p>

                                        <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                                            {{ $resumeItem->tx_hash ?? '-' }}
                                        </p>
                                    </div>

                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-on-surface">
                                            Wallet DPJP
                                        </p>

                                        <p class="mt-1 break-all font-mono text-xs text-on-surface-variant">
                                            {{ $resumeItem->wallet_address_dpjp ?? '-' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </details>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    {{-- Tindakan otorisasi --}}
    <x-ui.card
        title="Tindakan Otorisasi"
        description="Tindakan yang tersedia mengikuti peran pengguna dan status blockchain dokumen."
    >
        <div
            id="actionContainer"
            class="flex min-h-24 items-center justify-center rounded-xl border border-outline-variant/20 bg-surface-container-low p-5 text-center"
        >
            @if(!$resumeAktif)
                <div>
                    <p class="text-sm font-medium text-on-surface">
                        Otorisasi belum tersedia
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        Resume Medis belum tersedia sehingga validasi blockchain
                        belum dapat dilakukan.
                    </p>
                </div>

            @elseif($statusChain === 'ACTIVE')
                @if($isKaru)
                    <div>
                        <p class="mb-4 text-sm text-on-surface-variant">
                            Dokumen telah siap untuk memperoleh validasi Kepala
                            Ruangan.
                        </p>

                        <x-ui.button
                            type="button"
                            variant="primary"
                            id="btnKaru"
                            onclick="eksekusiKaru()"
                        >
                            Validasi Tahap 1 Karu
                        </x-ui.button>
                    </div>
                @else
                    <div>
                        <p class="text-sm font-medium text-on-surface">
                            Menunggu validasi Kepala Ruangan
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            Kepala Ruangan harus menyelesaikan validasi Tahap 1
                            sebelum finalisasi KRM dapat dilakukan.
                        </p>
                    </div>
                @endif

            @elseif($statusChain === 'PENDING_KRM')
                @if($isKRM)
                    <div>
                        <p class="mb-4 text-sm text-on-surface-variant">
                            Validasi Kepala Ruangan telah selesai. Dokumen siap
                            memperoleh finalisasi Kepala Rekam Medis.
                        </p>

                        <x-ui.button
                            type="button"
                            variant="primary"
                            id="btnKRM"
                            onclick="eksekusiKRM()"
                        >
                            Finalisasi Tahap 2 KRM
                        </x-ui.button>
                    </div>
                @else
                    <div>
                        <p class="text-sm font-medium text-on-surface">
                            Menunggu finalisasi Kepala Rekam Medis
                        </p>

                        <p class="mt-1 text-sm text-on-surface-variant">
                            Dokumen telah melewati validasi Kepala Ruangan dan
                            menunggu finalisasi Tahap 2.
                        </p>
                    </div>
                @endif

            @elseif($statusChain === 'FINALIZED')
                <div class="flex flex-col items-center">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-primary/10 text-primary">
                        <svg
                            class="h-6 w-6"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                            />
                        </svg>
                    </div>

                    <p class="mt-3 text-sm font-semibold text-primary">
                        Dokumen telah dikunci di blockchain
                    </p>

                    <p class="mt-1 text-sm text-on-surface-variant">
                        Seluruh tahapan otorisasi telah selesai.
                    </p>
                </div>
            @endif
        </div>
    </x-ui.card>

    {{-- Modal loading --}}
    <div
        id="modalLoading"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 px-4 backdrop-blur-sm"
    >
        <div class="flex w-full max-w-sm flex-col items-center rounded-2xl border border-outline-variant/20 bg-surface-container-lowest p-8 text-center shadow-2xl">
            <div class="mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-primary/10">
                <svg
                    class="h-10 w-10 animate-spin text-primary"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <circle
                        class="opacity-25"
                        cx="12"
                        cy="12"
                        r="10"
                        stroke="currentColor"
                        stroke-width="4"
                    ></circle>

                    <path
                        class="opacity-75"
                        fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                    ></path>
                </svg>
            </div>

            <h3
                id="loadingTitle"
                class="text-lg font-bold text-on-surface"
            >
                Memproses Transaksi
            </h3>

            <p
                id="loadingDesc"
                class="mt-2 text-sm leading-relaxed text-on-surface-variant"
            >
                Mohon setujui transaksi di MetaMask...
            </p>

            <div class="mt-5 w-full rounded-lg bg-surface-container-low px-4 py-3">
                <p class="text-xs leading-relaxed text-on-surface-variant">
                    Jangan menutup halaman atau mengganti akun MetaMask selama
                    transaksi berlangsung.
                </p>
            </div>
        </div>
    </div>

    {{-- Modal wallet tidak cocok --}}
    <x-ui.modal
        id="modalWalletMismatch"
        title="Akses Ditolak: Identitas Tidak Cocok"
    >
        <div class="flex items-start gap-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-error-container/40">
                <svg
                    class="h-6 w-6 text-error"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    aria-hidden="true"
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
                <h4 class="text-base font-semibold text-on-surface">
                    Keamanan Sistem Diaktifkan
                </h4>

                <p class="mt-1 text-sm leading-relaxed text-on-surface-variant">
                    Dompet MetaMask yang sedang aktif tidak sesuai dengan wallet
                    address yang terdaftar pada profil Anda.
                </p>
            </div>
        </div>

        <div class="mt-5 space-y-4 rounded-xl border border-outline-variant/20 bg-surface-container-low p-4">
            <div>
                <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                    MetaMask yang Aktif
                </p>

                <p
                    id="mismatchActiveWallet"
                    class="break-all rounded-lg border border-error/20 bg-error-container/30 px-3 py-2 font-mono text-xs text-error"
                ></p>
            </div>

            <div>
                <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                    Dompet yang Terdaftar
                </p>

                <p class="break-all rounded-lg border border-primary/20 bg-primary/10 px-3 py-2 font-mono text-xs text-primary">
                    {{ Auth::user()->wallet_address ?: 'Belum Ada Data' }}
                </p>
            </div>
        </div>

        <p class="mt-4 text-sm leading-relaxed text-on-surface-variant">
            Buka MetaMask, ganti ke akun yang benar, kemudian lakukan proses
            otorisasi kembali.
        </p>

        <x-slot name="footer">
            <x-ui.button
                type="button"
                variant="secondary"
                onclick="closeModal('modalWalletMismatch')"
            >
                Mengerti
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

    {{-- Modal kesalahan --}}
    <x-ui.modal
        id="modalGeneralError"
        title="Terjadi Kesalahan"
    >
        <div class="flex items-start gap-3 rounded-xl border border-error/20 bg-error-container/30 p-4 text-error">
            <svg
                class="mt-0.5 h-6 w-6 shrink-0"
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

            <p
                id="generalErrorMessage"
                class="text-sm font-medium leading-relaxed"
            ></p>
        </div>

        <x-slot name="footer">
            <x-ui.button
                type="button"
                variant="secondary"
                onclick="closeModal('modalGeneralError')"
            >
                Tutup
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/ethers/6.7.0/ethers.umd.min.js"></script>

        <script>
            const CONTRACT_ADDRESS =
                @json(env('SMART_CONTRACT_ADDRESS'));

            const NO_REGISTRASI =
                @json($pendaftaran->no_registrasi);

            const CSRF_TOKEN = document
                .querySelector('meta[name="csrf-token"]')
                .getAttribute('content');

            const PREPARE_VERIFIKASI_URL =
                @json(
                    route(
                        'otoritas.verifikasi-resume.prepare-blockchain',
                        $pendaftaran->id_pendaftaran
                    )
                );

            const STORE_VERIFIKASI_URL =
                @json(
                    route(
                        'otoritas.verifikasi-resume.store',
                        $pendaftaran->id_pendaftaran
                    )
                );

            const REGISTERED_WALLET =
                @json(
                    Auth::user()->wallet_address
                        ? strtolower(Auth::user()->wallet_address)
                        : ''
                );

            const USER_ROLE =
                @json($role);

            function showLoading(
                title,
                desc
            ) {
                document
                    .getElementById('loadingTitle')
                    .innerText = title;

                document
                    .getElementById('loadingDesc')
                    .innerText = desc;

                document
                    .getElementById('modalLoading')
                    .classList.remove('hidden');

                document
                    .getElementById('modalLoading')
                    .classList.add('flex');

                document.body.style.overflow =
                    'hidden';
            }

            function hideLoading() {
                document
                    .getElementById('modalLoading')
                    .classList.replace(
                        'flex',
                        'hidden'
                    );

                document.body.style.overflow = '';
            }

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

            function showErrorModal(message) {
                hideLoading();

                document
                    .getElementById(
                        'generalErrorMessage'
                    )
                    .innerText = message;

                openModal(
                    'modalGeneralError'
                );
            }

            async function validateWalletIdentity(
                signerAddress
            ) {
                if (!REGISTERED_WALLET) {
                    showErrorModal(
                        `Akun Anda (${USER_ROLE}) belum memiliki Wallet Address yang terdaftar. Hubungi Admin IT.`
                    );

                    return false;
                }

                if (
                    signerAddress.toLowerCase()
                    !== REGISTERED_WALLET
                ) {
                    hideLoading();

                    document
                        .getElementById(
                            'mismatchActiveWallet'
                        )
                        .innerText =
                            signerAddress;

                    openModal(
                        'modalWalletMismatch'
                    );

                    return false;
                }

                return true;
            }

            async function fetchContractABI() {
                try {
                    const response =
                        await fetch(
                            '/contracts/RekamMedis.json'
                        );

                    if (!response.ok) {
                        throw new Error(
                            'Gagal mengambil ABI Smart Contract.'
                        );
                    }

                    const data =
                        await response.json();

                    if (
                        !data.abi
                        || !Array.isArray(data.abi)
                    ) {
                        throw new Error(
                            'ABI Smart Contract tidak valid.'
                        );
                    }

                    return data.abi;

                } catch (error) {
                    console.error(
                        'ABI Error:',
                        error
                    );

                    showErrorModal(
                        'Gagal memuat ABI Smart Contract. Pastikan RekamMedis.json terbaru tersedia di public/contracts.'
                    );

                    return null;
                }
            }

            function handleBlockchainError(error) {
                console.error(
                    'Blockchain Error:',
                    error
                );

                let errorMsg =
                    'Terjadi kesalahan yang tidak terduga.';

                if (error?.reason) {
                    errorMsg =
                        error.reason;

                } else if (
                    error?.info?.error?.message
                ) {
                    errorMsg =
                        error.info.error.message;

                } else if (
                    error?.shortMessage
                ) {
                    errorMsg =
                        error.shortMessage;

                } else if (
                    error?.message
                ) {
                    errorMsg =
                        error.message;
                }

                if (
                    error?.code === 'ACTION_REJECTED'
                    || error?.code === 4001
                ) {
                    errorMsg =
                        'Transaksi dibatalkan oleh Anda melalui MetaMask.';
                }

                showErrorModal(errorMsg);
            }

            function pastikanTransaksiBlockchainBerhasil(
                receipt,
                pesanGagal
            ) {
                if (
                    !receipt
                    || Number(receipt.status) !== 1
                ) {
                    throw new Error(
                        pesanGagal
                    );
                }
            }

            /**
             * Membuka koneksi MetaMask sekaligus
             * memastikan wallet aktif sesuai akun login.
             */
            async function getBlockchainContract() {
                if (!window.ethereum) {
                    showErrorModal(
                        'MetaMask tidak terdeteksi di browser Anda.'
                    );

                    return null;
                }

                if (!CONTRACT_ADDRESS) {
                    showErrorModal(
                        'Alamat Smart Contract belum dikonfigurasi.'
                    );

                    return null;
                }

                showLoading(
                    'Menghubungkan MetaMask',
                    'Memverifikasi identitas wallet Anda...'
                );

                const provider =
                    new ethers.BrowserProvider(
                        window.ethereum
                    );

                const signer =
                    await provider.getSigner();

                const walletAddress =
                    await signer.getAddress();

                const isWalletValid =
                    await validateWalletIdentity(
                        walletAddress
                    );

                if (!isWalletValid) {
                    return null;
                }

                const abi =
                    await fetchContractABI();

                if (!abi) {
                    return null;
                }

                const contract =
                    new ethers.Contract(
                        CONTRACT_ADDRESS,
                        abi,
                        signer
                    );

                return {
                    contract,
                    walletAddress,
                };
            }

            /**
             * Laravel menentukan snapshot dokumen
             * yang sah untuk tahap Karu / KRM.
             *
             * Frontend tidak menyusun snapshot sendiri
             * dari tabel HTML.
             */
            async function prepareVerifikasiBlockchain(
                tahap,
                walletAddress
            ) {
                const response =
                    await fetch(
                        PREPARE_VERIFIKASI_URL,
                        {
                            method: 'POST',

                            headers: {
                                'X-CSRF-TOKEN':
                                    CSRF_TOKEN,

                                'Content-Type':
                                    'application/json',

                                'Accept':
                                    'application/json',
                            },

                            body: JSON.stringify({
                                tahap: tahap,
                                wallet: walletAddress,
                            }),
                        }
                    );

                const data =
                    await response
                        .json()
                        .catch(() => ({}));

                if (
                    !response.ok
                    || !data.success
                ) {
                    throw new Error(
                        data.message
                        || data.error
                        || 'Gagal menyiapkan dokumen untuk transaksi blockchain.'
                    );
                }

                const prepared =
                    data.data;

                if (
                    !prepared
                    || !prepared.no_registrasi
                    || !Array.isArray(
                        prepared
                            .dokumen_cppt_aktif
                    )
                    || prepared
                        .versi_resume_aktif
                        === undefined
                ) {
                    throw new Error(
                        'Data snapshot verifikasi dari backend tidak lengkap.'
                    );
                }

                if (
                    prepared.no_registrasi
                    !== NO_REGISTRASI
                ) {
                    throw new Error(
                        'Nomor registrasi hasil prepare tidak sesuai dengan dokumen yang sedang dibuka.'
                    );
                }

                if (
                    prepared
                        .dokumen_cppt_aktif
                        .length === 0
                ) {
                    throw new Error(
                        'Snapshot CPPT aktif tidak tersedia.'
                    );
                }

                const versiResume =
                    Number(
                        prepared
                            .versi_resume_aktif
                    );

                if (
                    !Number.isInteger(
                        versiResume
                    )
                    || versiResume <= 0
                ) {
                    throw new Error(
                        'Versi Resume aktif tidak valid.'
                    );
                }

                if (
                    tahap === 'krm'
                    && (
                        !prepared
                            .tx_hash_verifikasi_karu
                        || !ethers.isHexString(
                            prepared
                                .tx_hash_verifikasi_karu,
                            32
                        )
                    )
                ) {
                    throw new Error(
                        'Transaction hash validasi Kepala Ruangan tidak valid.'
                    );
                }

                return prepared;
            }

            /**
             * ReferensiCppt[] Solidity.
             *
             * Format tuple:
             * [
             *     [cpptKe, versi],
             *     [cpptKe, versi],
             * ]
             */
            function buildSnapshotCppt(
                dokumenCpptAktif
            ) {
                return dokumenCpptAktif.map(
                    function (item) {
                        const cpptKe =
                            Number(
                                item.cppt_ke
                            );

                        const versi =
                            Number(
                                item.versi
                            );

                        if (
                            !Number.isInteger(
                                cpptKe
                            )
                            || cpptKe <= 0
                        ) {
                            throw new Error(
                                'Nomor CPPT pada snapshot tidak valid.'
                            );
                        }

                        if (
                            !Number.isInteger(
                                versi
                            )
                            || versi <= 0
                        ) {
                            throw new Error(
                                'Versi CPPT pada snapshot tidak valid.'
                            );
                        }

                        return [
                            BigInt(cpptKe),
                            BigInt(versi),
                        ];
                    }
                );
            }

            async function simpanVerifikasiKeDatabase(
                tahap,
                txHash,
                walletAddress
            ) {
                const response =
                    await fetch(
                        STORE_VERIFIKASI_URL,
                        {
                            method: 'POST',

                            headers: {
                                'X-CSRF-TOKEN':
                                    CSRF_TOKEN,

                                'Content-Type':
                                    'application/json',

                                'Accept':
                                    'application/json',
                            },

                            body: JSON.stringify({
                                tahap: tahap,
                                tx_hash: txHash,
                                wallet: walletAddress,
                            }),
                        }
                    );

                const data =
                    await response
                        .json()
                        .catch(() => ({}));

                if (
                    !response.ok
                    || !data.success
                ) {
                    throw new Error(
                        data.message
                        || data.error
                        || 'Transaksi blockchain berhasil, tetapi riwayat verifikasi gagal disimpan ke database.'
                    );
                }

                return data;
            }

            /**
             * Tahap 1 - Kepala Ruangan
             */
            async function eksekusiKaru() {
                const btnKaru =
                    document.getElementById(
                        'btnKaru'
                    );

                if (btnKaru) {
                    btnKaru.disabled = true;
                }

                try {
                    const blockchain =
                        await getBlockchainContract();

                    if (!blockchain) {
                        if (btnKaru) {
                            btnKaru.disabled =
                                false;
                        }

                        return;
                    }

                    /*
                    * Backend mengambil snapshot CPPT aktif
                    * dan Resume aktif yang akan divalidasi.
                    */
                    showLoading(
                        'Menyiapkan Validasi Karu',
                        'Sistem sedang memeriksa snapshot CPPT dan Resume Medis aktif...'
                    );

                    const prepared =
                        await prepareVerifikasiBlockchain(
                            'karu',
                            blockchain.walletAddress
                        );

                    const snapshotCppt =
                        buildSnapshotCppt(
                            prepared
                                .dokumen_cppt_aktif
                        );

                    /*
                    * Smart Contract kembali memvalidasi
                    * bahwa snapshot tersebut memang current.
                    */
                    showLoading(
                        'Validasi Tahap 1 Karu',
                        'Mohon setujui transaksi validasiKaru() melalui MetaMask...'
                    );

                    const tx =
                        await blockchain
                            .contract
                            .validasiKaru(
                                prepared
                                    .no_registrasi,

                                snapshotCppt,

                                BigInt(
                                    prepared
                                        .versi_resume_aktif
                                )
                            );

                    showLoading(
                        'Menunggu Konfirmasi Jaringan',
                        'Validasi Kepala Ruangan sedang diproses oleh blockchain...'
                    );

                    const receipt =
                        await tx.wait();

                    pastikanTransaksiBlockchainBerhasil(
                        receipt,
                        'Transaksi blockchain gagal. Validasi Kepala Ruangan tidak disimpan ke database.'
                    );

                    showLoading(
                        'Sinkronisasi Database',
                        'Blockchain berhasil. Sistem sedang menyimpan bukti validasi Kepala Ruangan...'
                    );

                    await simpanVerifikasiKeDatabase(
                        'karu',
                        tx.hash,
                        blockchain.walletAddress
                    );

                    window.location.reload();

                } catch (error) {
                    if (btnKaru) {
                        btnKaru.disabled =
                            false;
                    }

                    handleBlockchainError(
                        error
                    );
                }
            }

            /**
             * Tahap 2 - Kepala Rekam Medis
             */
            async function eksekusiKRM() {
                const btnKRM =
                    document.getElementById(
                        'btnKRM'
                    );

                if (btnKRM) {
                    btnKRM.disabled = true;
                }

                try {
                    const blockchain =
                        await getBlockchainContract();

                    if (!blockchain) {
                        if (btnKRM) {
                            btnKRM.disabled =
                                false;
                        }

                        return;
                    }

                    /*
                    * Laravel memberikan snapshot current
                    * serta tx hash validasi Karu.
                    */
                    showLoading(
                        'Menyiapkan Finalisasi KRM',
                        'Sistem sedang memeriksa snapshot dokumen dan bukti validasi Kepala Ruangan...'
                    );

                    const prepared =
                        await prepareVerifikasiBlockchain(
                            'krm',
                            blockchain.walletAddress
                        );

                    const snapshotCppt =
                        buildSnapshotCppt(
                            prepared
                                .dokumen_cppt_aktif
                        );

                    showLoading(
                        'Finalisasi Tahap 2 KRM',
                        'Mohon setujui transaksi validasiKRM() melalui MetaMask...'
                    );

                    const tx =
                        await blockchain
                            .contract
                            .validasiKRM(
                                prepared
                                    .no_registrasi,

                                snapshotCppt,

                                BigInt(
                                    prepared
                                        .versi_resume_aktif
                                ),

                                prepared
                                    .tx_hash_verifikasi_karu
                            );

                    showLoading(
                        'Menunggu Konfirmasi Jaringan',
                        'Finalisasi Kepala Rekam Medis sedang diproses oleh blockchain...'
                    );

                    const receipt =
                        await tx.wait();

                    pastikanTransaksiBlockchainBerhasil(
                        receipt,
                        'Transaksi blockchain gagal. Finalisasi Kepala Rekam Medis tidak disimpan ke database.'
                    );

                    showLoading(
                        'Sinkronisasi Database',
                        'Blockchain berhasil. Sistem sedang menyimpan bukti finalisasi Kepala Rekam Medis...'
                    );

                    await simpanVerifikasiKeDatabase(
                        'krm',
                        tx.hash,
                        blockchain.walletAddress
                    );

                    window.location.reload();

                } catch (error) {
                    if (btnKRM) {
                        btnKRM.disabled =
                            false;
                    }

                    handleBlockchainError(
                        error
                    );
                }
            }
        </script>
    @endpush

</x-layouts.app>