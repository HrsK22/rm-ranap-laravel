<?php

namespace App\Services\Arsip;

use App\Models\Pendaftaran;
use App\Services\Blockchain\RekamMedisFinalizationVerifierService;
use RuntimeException;
use Throwable;

class IntegritasArsipRekamMedisService
{
    public function __construct(
        private readonly RekamMedisFinalizationVerifierService $blockchainReader
    ) {}

    /**
     * Memvalidasi integritas Arsip Rekam Medis
     * dengan membandingkan snapshot final MySQL
     * terhadap state final yang tersimpan di blockchain.
     *
     * Status hasil:
     *
     * - valid:
     *   MySQL dan blockchain sesuai. Data klinis blockchain
     *   boleh ditampilkan.
     *
     * - mismatch:
     *   MySQL dan blockchain berbeda. Data klinis tidak
     *   boleh ditampilkan.
     *
     * - unavailable:
     *   blockchain/RPC tidak dapat dibaca atau divalidasi.
     *   Data klinis juga tidak boleh ditampilkan.
     */
    public function validate(
        Pendaftaran $pendaftaran
    ): array {
        $this->ensureRelationsLoaded(
            $pendaftaran
        );

        $mysqlSnapshot =
            $this->buildMysqlSnapshot(
                $pendaftaran
            );

        try {
            $blockchainSnapshot =
                $this->blockchainReader
                    ->readFinalizedSnapshotForArchive(
                        $pendaftaran->no_registrasi
                    );
        } catch (RuntimeException $exception) {
            /*
             * Apabila database menyatakan finalized tetapi
             * Smart Contract menyatakan belum finalized,
             * kondisi tersebut merupakan ketidaksesuaian
             * integritas, bukan sekadar gangguan RPC.
             */
            if (
                $exception->getMessage()
                ===
                'Rekam Medis belum berstatus finalized pada Smart Contract.'
            ) {
                return [
                    'status' =>
                        'mismatch',

                    'is_valid' =>
                        false,

                    'message' =>
                        'Data Arsip Rekam Medis pada database tidak sesuai dengan arsip final yang tercatat pada blockchain.',

                    'data' =>
                        null,
                ];
            }

            return [
                'status' =>
                    'unavailable',

                'is_valid' =>
                    false,

                'message' =>
                    'Validasi integritas belum dapat dilakukan karena data blockchain tidak dapat dibaca saat ini.',

                'data' =>
                    null,
            ];
        } catch (Throwable) {
            return [
                'status' =>
                    'unavailable',

                'is_valid' =>
                    false,

                'message' =>
                    'Validasi integritas belum dapat dilakukan karena data blockchain tidak dapat dibaca saat ini.',

                'data' =>
                    null,
            ];
        }

        if (
            !$this->snapshotsAreEqual(
                $mysqlSnapshot,
                $blockchainSnapshot
            )
        ) {
            return [
                'status' =>
                    'mismatch',

                'is_valid' =>
                    false,

                'message' =>
                    'Data Arsip Rekam Medis pada database tidak sesuai dengan arsip final yang tercatat pada blockchain.',

                'data' =>
                    null,
            ];
        }

        return [
            'status' =>
                'valid',

            'is_valid' =>
                true,

            'message' =>
                'Integritas Arsip Rekam Medis terverifikasi.',

            /*
             * Data klinis yang boleh disajikan kepada
             * Kepala Rekam Medis berasal dari blockchain.
             */
            'data' =>
                $blockchainSnapshot,
        ];
    }

    /**
     * Memastikan seluruh relasi pembentuk snapshot
     * MySQL telah tersedia.
     */
    private function ensureRelationsLoaded(
        Pendaftaran $pendaftaran
    ): void {
        $pendaftaran->loadMissing([
            'rekamMedisBlockchain',
            'cpptsAktif' => function ($query) {
                $query
                    ->orderBy(
                        'cppt_ke'
                    )
                    ->orderBy(
                        'versi'
                    );
            },
            'resumeMedis.diagnosis',
            'resumeMedis.tindakan',
        ]);

        $rekamMedis =
            $pendaftaran
                ->rekamMedisBlockchain;

        if (!$rekamMedis) {
            throw new RuntimeException(
                'Data finalisasi Rekam Medis tidak ditemukan.'
            );
        }

        if (
            $rekamMedis
                ->status_finalisasi
            !== 'finalized'
        ) {
            throw new RuntimeException(
                'Rekam Medis belum berstatus finalized.'
            );
        }

        if (
            $rekamMedis
                ->verified_at_dpjp
            === null
        ) {
            throw new RuntimeException(
                'Waktu verifikasi Rekam Medis oleh DPJP tidak tersedia.'
            );
        }

        if (
            empty(
                $rekamMedis
                    ->wallet_karu
            )
        ) {
            throw new RuntimeException(
                'Wallet Kepala Ruangan pada arsip tidak tersedia.'
            );
        }

        if (
            $rekamMedis
                ->finalized_at
            === null
        ) {
            throw new RuntimeException(
                'Waktu finalisasi Rekam Medis tidak tersedia.'
            );
        }

        if (
            $pendaftaran
                ->cpptsAktif
                ->isEmpty()
        ) {
            throw new RuntimeException(
                'CPPT aktif pada Arsip Rekam Medis tidak tersedia.'
            );
        }

        if (
            !$pendaftaran
                ->resumeMedis
        ) {
            throw new RuntimeException(
                'Resume Medis aktif pada arsip tidak tersedia.'
            );
        }
    }

    /**
     * Membentuk snapshot MySQL menggunakan struktur
     * yang sama dengan snapshot saat finalisasi
     * Rekam Medis oleh Kepala Ruangan.
     */
    private function buildMysqlSnapshot(
        Pendaftaran $pendaftaran
    ): array {
        $rekamMedis =
            $pendaftaran
                ->rekamMedisBlockchain;

        $resume =
            $pendaftaran
                ->resumeMedis;

        return [
            'noRegistrasi' =>
                (string) $pendaftaran
                    ->no_registrasi,

            'metadata' => [
                'waktuVerifikasiRekamMedisDpjp' =>
                    $rekamMedis
                        ->verified_at_dpjp
                        ->getTimestamp(),

                'walletKaru' =>
                    strtolower(
                        trim(
                            (string) $rekamMedis
                                ->wallet_karu
                        )
                    ),

                'waktuFinalisasi' =>
                    $rekamMedis
                        ->finalized_at
                        ->getTimestamp(),
            ],

            'cppts' =>
                $pendaftaran
                    ->cpptsAktif
                    ->sortBy([
                        ['cppt_ke', 'asc'],
                        ['versi', 'asc'],
                    ])
                    ->map(
                        function ($cppt) {
                            if (
                                $cppt
                                    ->waktu_catatan
                                === null
                                ||
                                $cppt
                                    ->verified_at_dpjp
                                === null
                            ) {
                                throw new RuntimeException(
                                    'Timestamp CPPT pada arsip tidak lengkap.'
                                );
                            }

                            return [
                                'cpptKe' =>
                                    (int) $cppt
                                        ->cppt_ke,

                                'versi' =>
                                    (int) $cppt
                                        ->versi,

                                'waktuCatatan' =>
                                    $cppt
                                        ->waktu_catatan
                                        ->getTimestamp(),

                                'subjektif' =>
                                    $this->stringValue(
                                        $cppt->subjektif
                                    ),

                                'objektif' =>
                                    $this->stringValue(
                                        $cppt->objektif
                                    ),

                                'asesmen' =>
                                    $this->stringValue(
                                        $cppt->asesmen
                                    ),

                                'plan' =>
                                    $this->stringValue(
                                        $cppt->plan
                                    ),

                                'instruksi' =>
                                    $this->stringValue(
                                        $cppt->instruksi
                                    ),

                                'waktuVerifikasiDpjp' =>
                                    $cppt
                                        ->verified_at_dpjp
                                        ->getTimestamp(),
                            ];
                        }
                    )
                    ->values()
                    ->all(),

            'resume' => [
                'versi' =>
                    (int) $resume
                        ->versi,

                'indikasiDirawat' =>
                    $this->stringValue(
                        $resume
                            ->indikasi_dirawat
                    ),

                'diagnosaMasuk' =>
                    $this->stringValue(
                        $resume
                            ->diagnosa_masuk
                    ),

                'ringkasanRiwayatPenyakit' =>
                    $this->stringValue(
                        $resume
                            ->ringkasan_riwayat_penyakit
                    ),

                'pemeriksaanFisik' =>
                    $this->stringValue(
                        $resume
                            ->pemeriksaan_fisik
                    ),

                'labUsgEkgCtg' =>
                    $this->stringValue(
                        $resume
                            ->lab_usg_ekg_ctg
                    ),

                'alergi' =>
                    $this->stringValue(
                        $resume
                            ->alergi
                    ),

                'diet' =>
                    $this->stringValue(
                        $resume
                            ->diet
                    ),

                'instruksiEdukasi' =>
                    $this->stringValue(
                        $resume
                            ->instruksi_edukasi
                    ),

                'terapiSelamaDirawat' =>
                    $this->stringValue(
                        $resume
                            ->terapi_selama_dirawat
                    ),

                'caraPulang' =>
                    $this->stringValue(
                        $resume
                            ->cara_pulang
                    ),
            ],

            'diagnosis' =>
                $resume
                    ->diagnosis
                    ->sortBy(
                        function ($diagnosis) {
                            return
                                $this->stringValue(
                                    $diagnosis
                                        ->kode
                                )
                                . "\0"
                                . $this->stringValue(
                                    $diagnosis
                                        ->nama_diagnosis
                                );
                        }
                    )
                    ->map(
                        function ($diagnosis) {
                            return [
                                'kode' =>
                                    $this->stringValue(
                                        $diagnosis
                                            ->kode
                                    ),

                                'nama' =>
                                    $this->stringValue(
                                        $diagnosis
                                            ->nama_diagnosis
                                    ),
                            ];
                        }
                    )
                    ->values()
                    ->all(),

            'tindakan' =>
                $resume
                    ->tindakan
                    ->sortBy(
                        function ($tindakan) {
                            return
                                $this->stringValue(
                                    $tindakan
                                        ->kode
                                )
                                . "\0"
                                . $this->stringValue(
                                    $tindakan
                                        ->nama_tindakan
                                );
                        }
                    )
                    ->map(
                        function ($tindakan) {
                            return [
                                'kode' =>
                                    $this->stringValue(
                                        $tindakan
                                            ->kode
                                    ),

                                'nama' =>
                                    $this->stringValue(
                                        $tindakan
                                            ->nama_tindakan
                                    ),
                            ];
                        }
                    )
                    ->values()
                    ->all(),
        ];
    }

    /**
     * Membandingkan seluruh snapshot final MySQL
     * dengan snapshot final blockchain.
     */
    private function snapshotsAreEqual(
        array $mysql,
        array $blockchain
    ): bool {
        if (
            $mysql['noRegistrasi']
            !==
            ($blockchain['noRegistrasi'] ?? null)
        ) {
            return false;
        }

        if (
            $mysql['metadata']
            !==
            ($blockchain['metadata'] ?? null)
        ) {
            return false;
        }

        if (
            $mysql['cppts']
            !==
            ($blockchain['cppts'] ?? null)
        ) {
            return false;
        }

        if (
            $mysql['resume']
            !==
            ($blockchain['resume'] ?? null)
        ) {
            return false;
        }

        if (
            $mysql['diagnosis']
            !==
            ($blockchain['diagnosis'] ?? null)
        ) {
            return false;
        }

        if (
            $mysql['tindakan']
            !==
            ($blockchain['tindakan'] ?? null)
        ) {
            return false;
        }

        return true;
    }

    /**
     * Nilai klinis dipertahankan apa adanya
     * agar identik dengan snapshot finalisasi.
     */
    private function stringValue(
        mixed $value
    ): string {
        return $value === null
            ? ''
            : (string) $value;
    }
}