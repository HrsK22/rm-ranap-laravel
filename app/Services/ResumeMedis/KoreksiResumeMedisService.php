<?php

namespace App\Services\ResumeMedis;

use App\DTOs\ResumeMedis\ResumeMedisDTO;
use App\Models\Diagnosis;
use App\Models\Pendaftaran;
use App\Models\ResumeMedis;
use App\Models\Tindakan;
use App\Models\User;
use App\Services\Ipfs\IpfsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class KoreksiResumeMedisService
{
    private const PENDING_IPFS_TTL_MINUTES = 60;

    public function __construct(
        private readonly IpfsService $ipfsService,
        private readonly ResumeMedisIpfsPayloadService $resumeMedisIpfsPayloadService
    ) {}

    /**
     * Memastikan Resume Medis masih dapat dikoreksi.
     */
    public function pastikanResumeSiapDikoreksi(
        ResumeMedis $resume
    ): void {
        if (empty($resume->cid_ipfs)) {
            throw new RuntimeException(
                'Resume Medis belum memiliki CID IPFS sehingga belum dapat dikoreksi.'
            );
        }

        if (empty($resume->tx_hash)) {
            throw new RuntimeException(
                'Resume Medis belum memiliki transaction hash sehingga belum dapat dikoreksi.'
            );
        }

        if (!$resume->isAktif()) {
            throw new RuntimeException(
                'Resume Medis ini sudah tidak aktif karena sudah memiliki dokumen koreksi.'
            );
        }

        $this->pastikanPendaftaranBelumFinal(
            $resume->id_pendaftaran
        );
    }

    /**
     * Tahap 1 koreksi Resume Medis:
     * membentuk payload koreksi dan mengunggahnya
     * sementara ke IPFS.
     *
     * Method ini belum menyimpan Resume koreksi
     * ke database.
     */
    public function buatDokumenKoreksiIpfs(
        ResumeMedis $resumeAsal,
        ResumeMedisDTO $dto,
        User $user
    ): array {
        $this->pastikanResumeSiapDikoreksi(
            $resumeAsal
        );

        $resumeAsal->loadMissing([
            'pendaftaran.pasien',
            'pendaftaran.dpjp',
            'pendaftaran.kasur.ruangan',
            'diagnosis',
            'tindakan',
        ]);

        $pendaftaran = $resumeAsal->pendaftaran;

        if (!$pendaftaran) {
            throw new RuntimeException(
                'Data pendaftaran Resume Medis asal tidak ditemukan.'
            );
        }

        $this->ensureDpjpCanAccessPendaftaran(
            pendaftaran: $pendaftaran,
            idDpjp: (int) $user->getKey()
        );

        $this->ensureWalletMatchesUser(
            idUser: (int) $user->getKey(),
            walletAddress: $dto->wallet_address_dpjp,
            required: true
        );

        $diagnosisPayload = $this->buildDiagnosisPayload(
            $dto->diagnosis_ids
        );

        $tindakanPayload = $this->buildTindakanPayload(
            $dto->tindakan_ids
        );

        $payload = $this->resumeMedisIpfsPayloadService
            ->buatPayloadKoreksi(
                resumeAsal: $resumeAsal,
                resumeDataKoreksi:
                    $this->toResumePayloadData($dto),
                diagnosisKoreksi: $diagnosisPayload,
                tindakanKoreksi: $tindakanPayload,
                walletAddressDpjp:
                    $dto->wallet_address_dpjp
            );

        /*
         * Ini adalah CID koreksi baru.
         * CID Resume Medis asal tidak dikirim ke proses unpin.
         */
        $cid = $this->ipfsService->uploadJson(
            $payload,
            'RESUME_KOREKSI_' .
                $pendaftaran->no_registrasi .
                '_' .
                now()->format('YmdHis')
        );

        try {
            $cleanupToken = $this->storePendingIpfsMarker(
                idUser: (int) $user->getKey(),
                idResumeAsal:
                    (int) $resumeAsal->id_resume,
                cid: $cid
            );
        } catch (Throwable $exception) {
            /*
             * Apabila marker gagal dibuat, CID baru
             * tidak boleh dibiarkan menjadi upload yatim.
             */
            try {
                $this->ipfsService->unpin($cid);
            } catch (Throwable $cleanupException) {
                report($cleanupException);
            }

            throw $exception;
        }

        return [
            'cid_ipfs' => $cid,
            'cleanup_token' => $cleanupToken,
            'payload' => $payload,
        ];
    }

    /**
     * Membersihkan CID koreksi Resume Medis yang masih
     * berstatus upload sementara.
     *
     * Method ini hanya digunakan jika transaksi MetaMask
     * dibatalkan atau blockchain dipastikan gagal.
     */
    public function cleanupPreparedIpfs(
        int $idUser,
        int $idResumeAsal,
        string $cid,
        string $cleanupToken
    ): void {
        $cid = trim($cid);
        $cleanupToken = trim($cleanupToken);

        if ($cid === '') {
            throw new RuntimeException(
                'CID IPFS koreksi Resume Medis wajib tersedia untuk proses cleanup.'
            );
        }

        if ($cleanupToken === '') {
            throw new RuntimeException(
                'Token cleanup koreksi Resume Medis wajib tersedia.'
            );
        }

        $cacheKey = $this->pendingIpfsCacheKey(
            idUser: $idUser,
            idResumeAsal: $idResumeAsal,
            cid: $cid
        );

        $pending = Cache::get($cacheKey);

        if (!is_array($pending)) {
            throw new RuntimeException(
                'Upload sementara koreksi Resume Medis tidak ditemukan atau sudah kedaluwarsa.'
            );
        }

        if (
            (int) ($pending['id_user'] ?? 0)
                !== $idUser
            || (int) ($pending['id_resume_asal'] ?? 0)
                !== $idResumeAsal
        ) {
            throw new RuntimeException(
                'Upload sementara tidak sesuai dengan DPJP atau Resume Medis asal.'
            );
        }

        $pendingCid = (string) (
            $pending['cid_ipfs'] ?? ''
        );

        $pendingToken = (string) (
            $pending['cleanup_token'] ?? ''
        );

        if (
            $pendingCid === ''
            || !hash_equals($pendingCid, $cid)
        ) {
            throw new RuntimeException(
                'CID IPFS koreksi tidak sesuai dengan upload sementara.'
            );
        }

        if (
            $pendingToken === ''
            || !hash_equals(
                $pendingToken,
                $cleanupToken
            )
        ) {
            throw new RuntimeException(
                'Token cleanup koreksi Resume Medis tidak valid.'
            );
        }

        /*
         * Perlindungan khusus:
         * CID Resume Medis asal tidak boleh di-unpin.
         */
        $cidResumeAsal = ResumeMedis::query()
            ->where(
                'id_resume',
                $idResumeAsal
            )
            ->value('cid_ipfs');

        $cidResumeAsal = is_string($cidResumeAsal)
            ? trim($cidResumeAsal)
            : '';

        if (
            $cidResumeAsal !== ''
            && hash_equals(
                $cidResumeAsal,
                $cid
            )
        ) {
            Cache::forget($cacheKey);

            throw new RuntimeException(
                'CID Resume Medis asal tidak boleh di-unpin.'
            );
        }

        /*
         * CID yang sudah tersimpan sebagai Resume Medis
         * resmi tidak boleh di-unpin.
         */
        $cidSudahTersimpan = ResumeMedis::query()
            ->where('cid_ipfs', $cid)
            ->exists();

        if ($cidSudahTersimpan) {
            Cache::forget($cacheKey);

            throw new RuntimeException(
                'CID IPFS sudah digunakan oleh dokumen Resume Medis dan tidak boleh di-unpin.'
            );
        }

        /*
         * Yang di-unpin hanya CID koreksi baru yang
         * tercatat dalam marker pending.
         */
        $this->ipfsService->unpin($cid);

        /*
         * Marker dihapus setelah unpin berhasil.
         */
        Cache::forget($cacheKey);
    }

    /**
     * Tahap 2 koreksi Resume Medis:
     * menyimpan Resume koreksi ke database setelah
     * transaksi blockchain berhasil.
     */
    public function simpanSetelahBlockchain(
        ResumeMedis $resumeAsal,
        ResumeMedisDTO $dto,
        string $cidIpfs,
        string $txHash
    ): ResumeMedis {
        $this->pastikanResumeSiapDikoreksi(
            $resumeAsal
        );

        if ($dto->verified_by_dpjp === null) {
            throw new RuntimeException(
                'DPJP pembuat koreksi Resume Medis tidak ditemukan.'
            );
        }

        if (empty($cidIpfs)) {
            throw new RuntimeException(
                'CID IPFS koreksi Resume Medis wajib tersedia.'
            );
        }

        if (empty($txHash)) {
            throw new RuntimeException(
                'Transaction hash koreksi Resume Medis wajib tersedia.'
            );
        }

        if (empty($dto->wallet_address_dpjp)) {
            throw new RuntimeException(
                'Wallet address DPJP wajib tersedia.'
            );
        }

        /*
         * CID koreksi harus berbeda dari CID Resume asal.
         */
        if (
            !empty($resumeAsal->cid_ipfs)
            && hash_equals(
                trim((string) $resumeAsal->cid_ipfs),
                trim($cidIpfs)
            )
        ) {
            throw new RuntimeException(
                'CID koreksi Resume Medis tidak boleh sama dengan CID Resume Medis asal.'
            );
        }

        $pendaftaran = Pendaftaran::findOrFail(
            $resumeAsal->id_pendaftaran
        );

        $this->ensureDpjpCanAccessPendaftaran(
            pendaftaran: $pendaftaran,
            idDpjp:
                (int) $dto->verified_by_dpjp
        );

        $this->ensureWalletMatchesUser(
            idUser:
                (int) $dto->verified_by_dpjp,
            walletAddress:
                $dto->wallet_address_dpjp,
            required: true
        );

        $resumeKoreksi = DB::transaction(
            function () use (
                $resumeAsal,
                $dto,
                $cidIpfs,
                $txHash
            ) {
                $now = Carbon::now();

                $resumeKoreksi = ResumeMedis::create([
                    'id_pendaftaran' =>
                        $resumeAsal->id_pendaftaran,

                    'indikasi_dirawat' =>
                        $dto->indikasi_dirawat,

                    'diagnosa_masuk' =>
                        $dto->diagnosa_masuk,

                    'ringkasan_riwayat_penyakit' =>
                        $dto->ringkasan_riwayat_penyakit,

                    'pemeriksaan_fisik' =>
                        $dto->pemeriksaan_fisik,

                    'lab_usg_ekg_ctg' =>
                        $dto->lab_usg_ekg_ctg,

                    'alergi' =>
                        $dto->alergi,

                    'diet' =>
                        $dto->diet,

                    'instruksi_edukasi' =>
                        $dto->instruksi_edukasi,

                    'terapi_selama_dirawat' =>
                        $dto->terapi_selama_dirawat,

                    'cara_pulang' =>
                        $dto->cara_pulang,

                    'is_koreksi' =>
                        true,

                    'resume_id_asal' =>
                        $resumeAsal->id_resume,

                    'verified_by_dpjp' =>
                        $dto->verified_by_dpjp,

                    'verified_at_dpjp' =>
                        $now,

                    'cid_ipfs' =>
                        $cidIpfs,

                    'tx_hash' =>
                        $txHash,

                    'wallet_address_dpjp' =>
                        $dto->wallet_address_dpjp,
                ]);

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

                $this->resetValidasiKaruJikaSudahPending(
                    $resumeAsal->id_pendaftaran
                );

                return $resumeKoreksi;
            }
        );

        /*
         * Blockchain dan MySQL sudah berhasil.
         * Marker dihapus, tetapi CID koreksi tetap dipin.
         */
        $this->forgetPendingIpfsMarkerSafely(
            idUser:
                (int) $dto->verified_by_dpjp,

            idResumeAsal:
                (int) $resumeAsal->id_resume,

            cid:
                $cidIpfs
        );

        return $resumeKoreksi;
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
            ->whereNull('deleted_at')
            ->value('status_blockchain');

        if ($statusBlockchain === 'finalized') {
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
            ->whereNull('deleted_at')
            ->value('status_blockchain');

        if ($statusBlockchain !== 'pending_krm') {
            return;
        }

        DB::table('rekam_medis_blockchains')
            ->where(
                'id_pendaftaran',
                $idPendaftaran
            )
            ->whereNull('deleted_at')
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

    private function buildDiagnosisPayload(
        array $diagnosisIds
    ): array {
        return Diagnosis::whereIn(
            'id_diagnosis',
            $diagnosisIds
        )
            ->orderBy('kode')
            ->get()
            ->map(
                fn (Diagnosis $diagnosis) => [
                    'kode' =>
                        $diagnosis->kode,

                    'nama' =>
                        $diagnosis->nama_diagnosis,
                ]
            )
            ->values()
            ->all();
    }

    private function buildTindakanPayload(
        array $tindakanIds
    ): array {
        return Tindakan::whereIn(
            'id_tindakan',
            $tindakanIds
        )
            ->orderBy('kode')
            ->get()
            ->map(
                fn (Tindakan $tindakan) => [
                    'kode' =>
                        $tindakan->kode,

                    'nama' =>
                        $tindakan->nama_tindakan,
                ]
            )
            ->values()
            ->all();
    }

    private function toResumePayloadData(
        ResumeMedisDTO $dto
    ): array {
        return [
            'indikasi_dirawat' =>
                $dto->indikasi_dirawat,

            'diagnosa_masuk' =>
                $dto->diagnosa_masuk,

            'ringkasan_riwayat_penyakit' =>
                $dto->ringkasan_riwayat_penyakit,

            'pemeriksaan_fisik' =>
                $dto->pemeriksaan_fisik,

            'lab_usg_ekg_ctg' =>
                $dto->lab_usg_ekg_ctg,

            'alergi' =>
                $dto->alergi,

            'diet' =>
                $dto->diet,

            'instruksi_edukasi' =>
                $dto->instruksi_edukasi,

            'terapi_selama_dirawat' =>
                $dto->terapi_selama_dirawat,

            'cara_pulang' =>
                $dto->cara_pulang,
        ];
    }

    /**
     * Menyimpan marker CID koreksi baru sebagai
     * upload sementara.
     */
    private function storePendingIpfsMarker(
        int $idUser,
        int $idResumeAsal,
        string $cid
    ): string {
        $cleanupToken = Str::random(64);

        Cache::put(
            $this->pendingIpfsCacheKey(
                idUser: $idUser,
                idResumeAsal: $idResumeAsal,
                cid: $cid
            ),
            [
                'id_user' =>
                    $idUser,

                'id_resume_asal' =>
                    $idResumeAsal,

                'cid_ipfs' =>
                    $cid,

                'cleanup_token' =>
                    $cleanupToken,

                'created_at' =>
                    now()->toIso8601String(),
            ],
            now()->addMinutes(
                self::PENDING_IPFS_TTL_MINUTES
            )
        );

        return $cleanupToken;
    }

    /**
     * Membentuk key cache khusus koreksi
     * Resume Medis.
     */
    private function pendingIpfsCacheKey(
        int $idUser,
        int $idResumeAsal,
        string $cid
    ): string {
        return sprintf(
            'pending_ipfs:resume_medis_koreksi:%d:%d:%s',
            $idUser,
            $idResumeAsal,
            hash(
                'sha256',
                trim($cid)
            )
        );
    }

    /**
     * Menghapus marker pending setelah penyimpanan
     * berhasil tanpa menggagalkan proses utama.
     */
    private function forgetPendingIpfsMarkerSafely(
        int $idUser,
        int $idResumeAsal,
        string $cid
    ): void {
        try {
            Cache::forget(
                $this->pendingIpfsCacheKey(
                    idUser: $idUser,
                    idResumeAsal: $idResumeAsal,
                    cid: $cid
                )
            );
        } catch (Throwable $exception) {
            report($exception);
        }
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
        ?string $walletAddress,
        bool $required = true
    ): void {
        $user = User::findOrFail(
            $idUser
        );

        if (
            $required
            && empty($walletAddress)
        ) {
            throw new RuntimeException(
                'Wallet address wajib dikirim.'
            );
        }

        if (
            $required
            && empty($user->wallet_address)
        ) {
            throw new RuntimeException(
                'User belum memiliki wallet address terdaftar.'
            );
        }

        if (
            $walletAddress
            && $user->wallet_address
            && strtolower($walletAddress)
                !== strtolower($user->wallet_address)
        ) {
            throw new RuntimeException(
                'Wallet address tidak sesuai dengan akun DPJP.'
            );
        }
    }
}