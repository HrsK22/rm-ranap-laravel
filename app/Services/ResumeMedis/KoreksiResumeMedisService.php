<?php

namespace App\Services\ResumeMedis;

use App\DTOs\ResumeMedis\ResumeMedisDTO;
use App\Models\Diagnosis;
use App\Models\Pendaftaran;
use App\Models\ResumeMedis;
use App\Models\Tindakan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KoreksiResumeMedisService
{
    /**
     * Memastikan Resume Medis masih dapat dikoreksi.
     */
    public function pastikanResumeSiapDikoreksi(
        ResumeMedis $resume
    ): void {
        if (empty($resume->tx_hash)) {
            throw new RuntimeException(
                'Resume Medis belum tercatat di blockchain sehingga belum dapat dikoreksi.'
            );
        }

        if (!$resume->isAktif()) {
            throw new RuntimeException(
                'Versi Resume Medis ini sudah tidak aktif.'
            );
        }

        $this->pastikanPendaftaranBelumFinal(
            $resume->id_pendaftaran
        );
    }

    /**
     * Menyiapkan full snapshot Resume versi baru
     * untuk transaksi koreksiResume().
     */
    public function prepareBlockchain(
        ResumeMedis $resumeAsal,
        ResumeMedisDTO $dto,
        User $user,
        string $walletAddressDpjp
    ): array {
        $this->pastikanResumeSiapDikoreksi(
            $resumeAsal
        );

        $resumeAsal->loadMissing([
            'pendaftaran',
            'diagnosis',
            'tindakan',
        ]);

        $pendaftaran =
            $resumeAsal->pendaftaran;

        if (!$pendaftaran) {
            throw new RuntimeException(
                'Data pendaftaran Resume Medis asal tidak ditemukan.'
            );
        }

        $this->ensureDpjpCanAccessPendaftaran(
            pendaftaran:
                $pendaftaran,

            idDpjp:
                (int) $user->getKey()
        );

        $this->ensureWalletMatchesUser(
            idUser:
                (int) $user->getKey(),

            walletAddress:
                $walletAddressDpjp
        );

        $versiSebelumnya =
            (int) $resumeAsal->versi;

        $versiBaru =
            $versiSebelumnya + 1;

        return [
            'no_registrasi' =>
                $pendaftaran->no_registrasi,

            'versi_sebelumnya' =>
                $versiSebelumnya,

            'versi_baru' =>
                $versiBaru,

            /*
             * Digunakan contract sebagai referensi audit
             * transaksi Resume versi sebelumnya.
             */
            'tx_hash_versi_sebelumnya' =>
                $resumeAsal->tx_hash,

            /*
             * Koreksi disimpan sebagai full snapshot.
             */
            'indikasi_dirawat' =>
                $dto->indikasi_dirawat
                    ?? $resumeAsal->indikasi_dirawat
                    ?? '',

            'diagnosa_masuk' =>
                $dto->diagnosa_masuk
                    ?? $resumeAsal->diagnosa_masuk
                    ?? '',

            'ringkasan_riwayat_penyakit' =>
                $dto->ringkasan_riwayat_penyakit
                    ?? $resumeAsal->ringkasan_riwayat_penyakit
                    ?? '',

            'pemeriksaan_fisik' =>
                $dto->pemeriksaan_fisik
                    ?? $resumeAsal->pemeriksaan_fisik
                    ?? '',

            'lab_usg_ekg_ctg' =>
                $dto->lab_usg_ekg_ctg
                    ?? $resumeAsal->lab_usg_ekg_ctg
                    ?? '',

            'alergi' =>
                $dto->alergi
                    ?? $resumeAsal->alergi
                    ?? '',

            'diet' =>
                $dto->diet
                    ?? $resumeAsal->diet
                    ?? '',

            'instruksi_edukasi' =>
                $dto->instruksi_edukasi
                    ?? $resumeAsal->instruksi_edukasi
                    ?? '',

            'terapi_selama_dirawat' =>
                $dto->terapi_selama_dirawat
                    ?? $resumeAsal->terapi_selama_dirawat
                    ?? '',

            'cara_pulang' =>
                $dto->cara_pulang
                    ?? $resumeAsal->cara_pulang
                    ?? '',

            'diagnosis' =>
                $this->buildDiagnosisBlockchainData(
                    $dto->diagnosis_ids
                ),

            'tindakan' =>
                $this->buildTindakanBlockchainData(
                    $dto->tindakan_ids
                ),
        ];
    }

    /**
     * Menyimpan Resume versi koreksi setelah transaksi
     * koreksiResume() berhasil.
     */
    public function simpanSetelahBlockchain(
        ResumeMedis $resumeAsal,
        ResumeMedisDTO $dto,
        string $walletAddressDpjp,
        string $txHash
    ): ResumeMedis {
        if (trim($txHash) === '') {
            throw new RuntimeException(
                'Transaction hash koreksi Resume Medis wajib tersedia.'
            );
        }

        $pendaftaran = Pendaftaran::findOrFail(
            $resumeAsal->id_pendaftaran
        );

        $this->ensureDpjpCanAccessPendaftaran(
            pendaftaran:
                $pendaftaran,

            idDpjp:
                $dto->verified_by_dpjp
        );

        $this->ensureWalletMatchesUser(
            idUser:
                $dto->verified_by_dpjp,

            walletAddress:
                $walletAddressDpjp
        );

        return DB::transaction(
            function () use (
                $resumeAsal,
                $dto,
                $walletAddressDpjp,
                $txHash
            ) {
                /*
                 * Lock Resume asal dan pastikan saat store
                 * dilakukan versi tersebut masih aktif.
                 */
                $resumeAktif = ResumeMedis::query()
                    ->where(
                        'id_resume',
                        $resumeAsal->id_resume
                    )
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->pastikanResumeSiapDikoreksi(
                    $resumeAktif
                );

                $versiBaru =
                    ((int) $resumeAktif->versi) + 1;

                $resumeAktif->update([
                    'is_active' =>
                        false,
                ]);

                $now = Carbon::now();

                $resumeKoreksi =
                    ResumeMedis::create([
                        'id_pendaftaran' =>
                            $resumeAktif->id_pendaftaran,

                        'versi' =>
                            $versiBaru,

                        'is_active' =>
                            true,

                        /*
                         * Full snapshot.
                         */
                        'indikasi_dirawat' =>
                            $dto->indikasi_dirawat
                                ?? $resumeAktif->indikasi_dirawat,

                        'diagnosa_masuk' =>
                            $dto->diagnosa_masuk
                                ?? $resumeAktif->diagnosa_masuk,

                        'ringkasan_riwayat_penyakit' =>
                            $dto->ringkasan_riwayat_penyakit
                                ?? $resumeAktif->ringkasan_riwayat_penyakit,

                        'pemeriksaan_fisik' =>
                            $dto->pemeriksaan_fisik
                                ?? $resumeAktif->pemeriksaan_fisik,

                        'lab_usg_ekg_ctg' =>
                            $dto->lab_usg_ekg_ctg
                                ?? $resumeAktif->lab_usg_ekg_ctg,

                        'alergi' =>
                            $dto->alergi
                                ?? $resumeAktif->alergi,

                        'diet' =>
                            $dto->diet
                                ?? $resumeAktif->diet,

                        'instruksi_edukasi' =>
                            $dto->instruksi_edukasi
                                ?? $resumeAktif->instruksi_edukasi,

                        'terapi_selama_dirawat' =>
                            $dto->terapi_selama_dirawat
                                ?? $resumeAktif->terapi_selama_dirawat,

                        'cara_pulang' =>
                            $dto->cara_pulang
                                ?? $resumeAktif->cara_pulang,

                        'is_koreksi' =>
                            true,

                        'resume_id_asal' =>
                            $resumeAktif->id_resume,

                        /*
                         * Koreksi Resume oleh DPJP sekaligus
                         * merupakan pengesahan versi baru.
                         */
                        'verified_by_dpjp' =>
                            $dto->verified_by_dpjp,

                        'verified_at_dpjp' =>
                            $now,

                        'tx_hash' =>
                            $txHash,

                        'wallet_address_dpjp' =>
                            $walletAddressDpjp,
                    ]);

                /*
                 * Setiap Resume versi baru memiliki pivot
                 * diagnosis dan tindakan miliknya sendiri.
                 */
                $resumeKoreksi
                    ->diagnosis()
                    ->sync(
                        $dto->diagnosis_ids
                    );

                $resumeKoreksi
                    ->tindakan()
                    ->sync(
                        $dto->tindakan_ids
                    );

                /*
                 * Bila sebelumnya Karu sudah memvalidasi,
                 * koreksi membatalkan current-state Karu.
                 *
                 * Histori transaksi Karu lama tetap disimpan
                 * di riwayat_verifikasi_rekam_medis.
                 */
                $this->resetValidasiKaruJikaSudahPending(
                    $resumeAktif->id_pendaftaran
                );

                return $resumeKoreksi;
            }
        );
    }

    private function pastikanPendaftaranBelumFinal(
        int $idPendaftaran
    ): void {
        $statusBlockchain = DB::table(
            'rekam_medis_blockchains'
        )
            ->where(
                'id_pendaftaran',
                $idPendaftaran
            )
            ->whereNull(
                'deleted_at'
            )
            ->value(
                'status_blockchain'
            );

        if (
            $statusBlockchain === 'finalized'
        ) {
            throw new RuntimeException(
                'Resume Medis tidak dapat dikoreksi karena dokumen sudah difinalisasi.'
            );
        }
    }

    private function resetValidasiKaruJikaSudahPending(
        int $idPendaftaran
    ): void {
        $statusBlockchain = DB::table(
            'rekam_medis_blockchains'
        )
            ->where(
                'id_pendaftaran',
                $idPendaftaran
            )
            ->whereNull(
                'deleted_at'
            )
            ->value(
                'status_blockchain'
            );

        if (
            $statusBlockchain !== 'pending_krm'
        ) {
            return;
        }

        DB::table(
            'rekam_medis_blockchains'
        )
            ->where(
                'id_pendaftaran',
                $idPendaftaran
            )
            ->whereNull(
                'deleted_at'
            )
            ->update([
                'status_blockchain' =>
                    'active',

                'wallet_karu' =>
                    null,

                'tx_hash_karu' =>
                    null,

                'verified_at_karu' =>
                    null,

                'updated_at' =>
                    now(),
            ]);
    }

    private function buildDiagnosisBlockchainData(
        array $diagnosisIds
    ): array {
        return Diagnosis::whereIn(
            'id_diagnosis',
            $diagnosisIds
        )
            ->orderBy('kode')
            ->get()
            ->map(
                fn (Diagnosis $diagnosis) =>
                    trim(
                        $diagnosis->kode .
                        ' - ' .
                        $diagnosis->nama_diagnosis
                    )
            )
            ->values()
            ->all();
    }

    private function buildTindakanBlockchainData(
        array $tindakanIds
    ): array {
        return Tindakan::whereIn(
            'id_tindakan',
            $tindakanIds
        )
            ->orderBy('kode')
            ->get()
            ->map(
                fn (Tindakan $tindakan) =>
                    trim(
                        $tindakan->kode .
                        ' - ' .
                        $tindakan->nama_tindakan
                    )
            )
            ->values()
            ->all();
    }

    private function ensureDpjpCanAccessPendaftaran(
        Pendaftaran $pendaftaran,
        int $idDpjp
    ): void {
        if (
            (int) $pendaftaran->id_dpjp
            !== $idDpjp
        ) {
            throw new RuntimeException(
                'Akses ditolak. Anda bukan DPJP untuk pasien ini.'
            );
        }
    }

    private function ensureWalletMatchesUser(
        int $idUser,
        ?string $walletAddress
    ): void {
        $user = User::findOrFail(
            $idUser
        );

        if (empty($walletAddress)) {
            throw new RuntimeException(
                'Wallet address wajib dikirim.'
            );
        }

        if (empty($user->wallet_address)) {
            throw new RuntimeException(
                'User belum memiliki wallet address terdaftar.'
            );
        }

        if (
            strtolower($walletAddress)
            !== strtolower(
                $user->wallet_address
            )
        ) {
            throw new RuntimeException(
                'Wallet address tidak sesuai dengan akun DPJP.'
            );
        }
    }
}