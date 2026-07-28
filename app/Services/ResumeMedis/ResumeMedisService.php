<?php

namespace App\Services\ResumeMedis;

use App\DTOs\ResumeMedis\ResumeMedisDTO;
use App\Models\Diagnosis;
use App\Models\Kasur;
use App\Models\Pendaftaran;
use App\Models\ResumeMedis;
use App\Models\Tindakan;
use App\Models\User;
use App\Services\Ipfs\IpfsService;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ResumeMedisService
{
    private const PENDING_IPFS_TTL_MINUTES = 60;

    public function __construct(
        private readonly IpfsService $ipfsService,
        private readonly ResumeMedisIpfsPayloadService $resumeMedisIpfsPayloadService
    ) {}

    /**
     * Mengambil daftar pasien DPJP untuk pengelolaan
     * Resume Medis.
     *
     * Data yang ditampilkan:
     * - pasien Dirawat yang belum memiliki Resume Medis;
     * - pasien Pulang yang sudah memiliki Resume Medis.
     */
    public function getPatientsForResume(
        int $idDpjp,
        int $perPage = 10,
        ?string $search = null
    ): LengthAwarePaginator {
        $query = Pendaftaran::with([
            'pasien',
            'kasur.ruangan',
            'rekamMedisBlockchain',

            'cppts.koreksi',

            'resumeMedis',
            'resumeMedis.koreksi',
            'resumeMedis.resumeAsal',
            'resumeMedisRiwayat',
        ])
            ->where('id_dpjp', $idDpjp)
            ->whereIn(
                'status_perawatan',
                ['Dirawat', 'Pulang']
            )
            ->where(function ($query) {
                $query
                    ->where(function ($q) {
                        $q->where(
                            'status_perawatan',
                            'Dirawat'
                        )
                            ->whereDoesntHave(
                                'resumeMedis'
                            );
                    })
                    ->orWhere(function ($q) {
                        $q->where(
                            'status_perawatan',
                            'Pulang'
                        )
                            ->whereHas(
                                'resumeMedis'
                            );
                    });
            })
            ->orderByRaw(
                "FIELD(status_perawatan, 'Dirawat', 'Pulang')"
            )
            ->orderBy(
                'tanggal_masuk',
                'desc'
            );

        if ($search) {
            $query->where(
                function ($q) use ($search) {
                    $q->where(
                        'no_registrasi',
                        'like',
                        "%{$search}%"
                    )
                        ->orWhereHas(
                            'pasien',
                            function ($pq) use ($search) {
                                $pq->where(
                                    'nama_lengkap',
                                    'like',
                                    "%{$search}%"
                                )
                                    ->orWhere(
                                        'no_rm',
                                        'like',
                                        "%{$search}%"
                                    );
                            }
                        );
                }
            );
        }

        return $query
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Menyiapkan data untuk halaman create
     * Resume Medis.
     */
    public function getCreateData(
        Pendaftaran $pendaftaran,
        int $idDpjp
    ): array {
        $this->ensureCanCreateResume(
            $pendaftaran,
            $idDpjp
        );

        $pendaftaran->load([
            'pasien',
            'kasur.ruangan',
            'cppts.pembuat',
            'cppts.verifikator',
            'cppts.cpptAsal',
            'cppts.koreksi',
        ]);

        return [
            'pendaftaran' =>
                $pendaftaran,

            'diagnoses' =>
                Diagnosis::orderBy('kode')->get(),

            'tindakans' =>
                Tindakan::orderBy('kode')->get(),
        ];
    }

    /**
     * Tahap 1:
     * membentuk payload Resume Medis dan mengunggahnya
     * sementara ke IPFS.
     *
     * Method ini belum menyimpan Resume Medis, status
     * pasien, maupun tanggal keluar ke database.
     */
    public function prepareIpfs(
        ResumeMedisDTO $dto
    ): array {
        if ($dto->is_koreksi) {
            throw new RuntimeException(
                'Alur koreksi Resume Medis harus menggunakan KoreksiResumeMedisService.'
            );
        }

        if ($dto->verified_by_dpjp === null) {
            throw new RuntimeException(
                'DPJP pembuat Resume Medis tidak ditemukan.'
            );
        }

        $pendaftaran = Pendaftaran::with([
            'pasien',
            'dpjp',
            'kasur.ruangan',
            'cppts',
            'resumeMedis',
        ])->findOrFail(
            $dto->id_pendaftaran
        );

        $this->ensureCanCreateResume(
            $pendaftaran,
            $dto->verified_by_dpjp
        );

        $this->ensureWalletMatchesUser(
            idUser:
                $dto->verified_by_dpjp,

            walletAddress:
                $dto->wallet_address_dpjp,

            required:
                true
        );

        $diagnosisPayload =
            $this->buildDiagnosisPayload(
                $dto->diagnosis_ids
            );

        $tindakanPayload =
            $this->buildTindakanPayload(
                $dto->tindakan_ids
            );

        /*
         * Tanggal keluar ditentukan saat payload dibuat.
         *
         * Nilai ini hanya dipasang pada instance model
         * dalam memori dan belum disimpan ke database.
         */
        $tanggalKeluar = Carbon::now();

        $pendaftaran->setAttribute(
            'tanggal_keluar',
            $tanggalKeluar
        );

        $payload = $this
            ->resumeMedisIpfsPayloadService
            ->buatPayloadAwal(
                pendaftaran:
                    $pendaftaran,

                resumeData:
                    $this->toResumePayloadData($dto),

                diagnosis:
                    $diagnosisPayload,

                tindakan:
                    $tindakanPayload,

                walletAddressDpjp:
                    $dto->wallet_address_dpjp
            );

        $cid = $this->ipfsService->uploadJson(
            $payload,
            'RESUME_' .
                $pendaftaran->no_registrasi .
                '_' .
                now()->format('YmdHis')
        );

        /*
         * Marker menyimpan CID sementara, token cleanup,
         * dan tanggal keluar yang sudah dimasukkan ke IPFS.
         */
        try {
            $cleanupToken =
                $this->storePendingIpfsMarker(
                    idUser:
                        $dto->verified_by_dpjp,

                    idPendaftaran:
                        $pendaftaran->id_pendaftaran,

                    cid:
                        $cid,

                    tanggalKeluar:
                        $tanggalKeluar
                );
        } catch (Throwable $exception) {
            /*
             * Jika marker gagal disimpan, CID tidak boleh
             * dibiarkan menjadi upload yatim.
             */
            try {
                $this->ipfsService->unpin($cid);
            } catch (Throwable $cleanupException) {
                report($cleanupException);
            }

            throw $exception;
        }

        return [
            'no_registrasi' =>
                $pendaftaran->no_registrasi,

            'cid_ipfs' =>
                $cid,

            'cleanup_token' =>
                $cleanupToken,

            'tanggal_keluar' =>
                $tanggalKeluar->toIso8601String(),
        ];
    }

    /**
     * Membersihkan CID Resume Medis awal yang masih
     * berstatus upload sementara.
     *
     * Cleanup digunakan ketika MetaMask dibatalkan atau
     * transaksi blockchain dipastikan gagal.
     */
    public function cleanupPreparedIpfs(
        int $idUser,
        int $idPendaftaran,
        string $cid,
        string $cleanupToken
    ): void {
        $cid = trim($cid);
        $cleanupToken = trim($cleanupToken);

        if ($cid === '') {
            throw new RuntimeException(
                'CID IPFS Resume Medis wajib tersedia untuk proses cleanup.'
            );
        }

        if ($cleanupToken === '') {
            throw new RuntimeException(
                'Token cleanup Resume Medis wajib tersedia.'
            );
        }

        $cacheKey =
            $this->pendingIpfsCacheKey(
                idUser:
                    $idUser,

                idPendaftaran:
                    $idPendaftaran,

                cid:
                    $cid
            );

        $pending = Cache::get($cacheKey);

        if (!is_array($pending)) {
            throw new RuntimeException(
                'Upload sementara Resume Medis tidak ditemukan atau sudah kedaluwarsa.'
            );
        }

        if (
            (int) ($pending['id_user'] ?? 0)
                !== $idUser
            || (int) (
                $pending['id_pendaftaran'] ?? 0
            ) !== $idPendaftaran
        ) {
            throw new RuntimeException(
                'Upload sementara tidak sesuai dengan pengguna atau pendaftaran.'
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
            || !hash_equals(
                $pendingCid,
                $cid
            )
        ) {
            throw new RuntimeException(
                'CID IPFS Resume Medis tidak sesuai dengan upload sementara.'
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
                'Token cleanup Resume Medis tidak valid.'
            );
        }

        /*
         * CID yang sudah menjadi dokumen resmi
         * tidak boleh di-unpin.
         */
        $cidSudahTersimpan =
            ResumeMedis::query()
                ->where(
                    'cid_ipfs',
                    $cid
                )
                ->exists();

        if ($cidSudahTersimpan) {
            Cache::forget($cacheKey);

            throw new RuntimeException(
                'CID IPFS sudah digunakan oleh Resume Medis dan tidak boleh di-unpin.'
            );
        }

        $this->ipfsService->unpin($cid);

        /*
         * Marker hanya dihapus setelah unpin berhasil.
         */
        Cache::forget($cacheKey);
    }

    /**
     * Tahap 2:
     * menyimpan Resume Medis setelah submitResume()
     * berhasil melalui MetaMask.
     */
    public function createAfterBlockchain(
        ResumeMedisDTO $dto
    ): ResumeMedis {
        if ($dto->is_koreksi) {
            throw new RuntimeException(
                'Alur koreksi Resume Medis harus menggunakan KoreksiResumeMedisService.'
            );
        }

        if ($dto->verified_by_dpjp === null) {
            throw new RuntimeException(
                'DPJP pembuat Resume Medis tidak ditemukan.'
            );
        }

        if (empty($dto->cid_ipfs)) {
            throw new RuntimeException(
                'CID IPFS wajib tersedia sebelum Resume Medis disimpan.'
            );
        }

        if (empty($dto->tx_hash)) {
            throw new RuntimeException(
                'Transaction hash wajib tersedia sebelum Resume Medis disimpan.'
            );
        }

        if (empty($dto->wallet_address_dpjp)) {
            throw new RuntimeException(
                'Wallet address DPJP wajib tersedia sebelum Resume Medis disimpan.'
            );
        }

        $pendaftaran = Pendaftaran::with([
            'pasien',
            'dpjp',
            'kasur.ruangan',
            'cppts',
            'resumeMedis',
        ])->findOrFail(
            $dto->id_pendaftaran
        );

        $this->ensureCanCreateResume(
            $pendaftaran,
            $dto->verified_by_dpjp
        );

        $this->ensureWalletMatchesUser(
            idUser:
                $dto->verified_by_dpjp,

            walletAddress:
                $dto->wallet_address_dpjp,

            required:
                true
        );

        /*
         * Mengambil tanggal keluar yang sebelumnya
         * dimasukkan ke payload IPFS.
         */
        $pending =
            $this->getPendingIpfsMarkerForStore(
                idUser:
                    $dto->verified_by_dpjp,

                idPendaftaran:
                    $dto->id_pendaftaran,

                cid:
                    (string) $dto->cid_ipfs
            );

        $tanggalKeluarRaw = (string) (
            $pending['tanggal_keluar'] ?? ''
        );

        if ($tanggalKeluarRaw === '') {
            throw new RuntimeException(
                'Tanggal keluar pada upload sementara Resume Medis tidak ditemukan.'
            );
        }

        try {
            $tanggalKeluar =
                Carbon::parse($tanggalKeluarRaw);
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Tanggal keluar pada upload sementara Resume Medis tidak valid.',
                previous: $exception
            );
        }

        $resume = $this->create(
            dto:
                $dto,

            pendaftaran:
                $pendaftaran,

            tanggalKeluar:
                $tanggalKeluar
        );

        /*
         * Blockchain dan MySQL sudah berhasil.
         * Marker dihapus, tetapi CID tetap dipin.
         */
        $this->forgetPendingIpfsMarkerSafely(
            idUser:
                $dto->verified_by_dpjp,

            idPendaftaran:
                $dto->id_pendaftaran,

            cid:
                (string) $dto->cid_ipfs
        );

        return $resume;
    }

    /**
     * Validasi aturan bisnis sebelum Resume Medis
     * awal dibuat.
     */
    private function ensureCanCreateResume(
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

        $this->ensureBlockchainStatusActiveOrEmpty(
            idPendaftaran:
                $pendaftaran->id_pendaftaran,

            message:
                'Resume Medis tidak dapat dibuat karena dokumen sudah divalidasi atau dikunci.'
        );

        if (
            $pendaftaran
                ->resumeMedis()
                ->exists()
        ) {
            throw new RuntimeException(
                'Resume Medis untuk pasien ini sudah dibuat.'
            );
        }

        if (
            !$this
                ->activeCpptQuery($pendaftaran)
                ->exists()
        ) {
            throw new RuntimeException(
                'Resume Medis belum dapat dibuat karena pasien belum memiliki CPPT aktif.'
            );
        }

        if (
            $this
                ->activeCpptQuery($pendaftaran)
                ->whereNull('cid_ipfs')
                ->exists()
        ) {
            throw new RuntimeException(
                'Masih terdapat CPPT aktif yang belum memiliki CID IPFS.'
            );
        }

        if (
            $this
                ->activeCpptQuery($pendaftaran)
                ->whereNull('tx_hash')
                ->exists()
        ) {
            throw new RuntimeException(
                'Masih terdapat CPPT aktif yang belum tercatat di blockchain oleh Perawat.'
            );
        }

        if (
            $this
                ->activeCpptQuery($pendaftaran)
                ->whereNull(
                    'blockchain_cppt_index'
                )
                ->exists()
        ) {
            throw new RuntimeException(
                'Masih terdapat CPPT aktif yang belum memiliki index blockchain.'
            );
        }

        if (
            $this
                ->activeCpptQuery($pendaftaran)
                ->where(function ($query) {
                    $query
                        ->where(
                            'is_verified_dpjp',
                            false
                        )
                        ->orWhereNull(
                            'verified_by'
                        )
                        ->orWhereNull(
                            'verified_at'
                        )
                        ->orWhereNull(
                            'wallet_address_dpjp'
                        )
                        ->orWhereNull(
                            'tx_hash_verif_dpjp'
                        );
                })
                ->exists()
        ) {
            throw new RuntimeException(
                'Masih terdapat CPPT aktif yang belum diverifikasi DPJP.'
            );
        }
    }

    /**
     * Query CPPT aktif.
     *
     * CPPT lama yang sudah memiliki koreksi tidak dihitung
     * sebagai CPPT aktif.
     */
    private function activeCpptQuery(
        Pendaftaran $pendaftaran
    ) {
        return $pendaftaran
            ->cppts()
            ->whereDoesntHave('koreksi');
    }

    /**
     * Menyimpan Resume Medis awal ke database.
     */
    private function create(
        ResumeMedisDTO $dto,
        Pendaftaran $pendaftaran,
        Carbon $tanggalKeluar
    ): ResumeMedis {
        return DB::transaction(
            function () use (
                $dto,
                $pendaftaran,
                $tanggalKeluar
            ) {
                $waktuVerifikasiDpjp =
                    Carbon::now();

                $resume = ResumeMedis::create([
                    'id_pendaftaran' =>
                        $dto->id_pendaftaran,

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
                        false,

                    'resume_id_asal' =>
                        null,

                    'verified_by_dpjp' =>
                        $dto->verified_by_dpjp,

                    'verified_at_dpjp' =>
                        $waktuVerifikasiDpjp,

                    'cid_ipfs' =>
                        $dto->cid_ipfs,

                    'tx_hash' =>
                        $dto->tx_hash,

                    'wallet_address_dpjp' =>
                        $dto->wallet_address_dpjp,
                ]);

                $resume
                    ->diagnosis()
                    ->sync(
                        $dto->diagnosis_ids
                    );

                $resume
                    ->tindakan()
                    ->sync(
                        $dto->tindakan_ids
                    );

                /*
                 * Menggunakan tanggal keluar yang sama
                 * dengan payload IPFS.
                 */
                $pendaftaran->update([
                    'status_perawatan' =>
                        'Pulang',

                    'tanggal_keluar' =>
                        $tanggalKeluar,
                ]);

                if ($pendaftaran->id_kasur) {
                    Kasur::where(
                        'id_kasur',
                        $pendaftaran->id_kasur
                    )->update([
                        'status' =>
                            'Tersedia',
                    ]);
                }

                return $resume;
            }
        );
    }

    private function ensureBlockchainStatusActiveOrEmpty(
        int $idPendaftaran,
        string $message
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

        if (
            $statusBlockchain !== null
            && $statusBlockchain !== 'active'
        ) {
            throw new RuntimeException($message);
        }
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
     * Menyimpan marker CID Resume Medis awal yang masih
     * berstatus upload sementara.
     */
    private function storePendingIpfsMarker(
        int $idUser,
        int $idPendaftaran,
        string $cid,
        Carbon $tanggalKeluar
    ): string {
        $cleanupToken = Str::random(64);

        Cache::put(
            $this->pendingIpfsCacheKey(
                idUser:
                    $idUser,

                idPendaftaran:
                    $idPendaftaran,

                cid:
                    $cid
            ),
            [
                'id_user' =>
                    $idUser,

                'id_pendaftaran' =>
                    $idPendaftaran,

                'cid_ipfs' =>
                    $cid,

                'cleanup_token' =>
                    $cleanupToken,

                'tanggal_keluar' =>
                    $tanggalKeluar
                        ->toIso8601String(),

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
     * Mengambil marker pending untuk penyimpanan setelah
     * transaksi blockchain berhasil.
     */
    private function getPendingIpfsMarkerForStore(
        int $idUser,
        int $idPendaftaran,
        string $cid
    ): array {
        $pending = Cache::get(
            $this->pendingIpfsCacheKey(
                idUser:
                    $idUser,

                idPendaftaran:
                    $idPendaftaran,

                cid:
                    $cid
            )
        );

        if (!is_array($pending)) {
            throw new RuntimeException(
                'Upload sementara Resume Medis tidak ditemukan atau sudah kedaluwarsa.'
            );
        }

        if (
            (int) ($pending['id_user'] ?? 0)
                !== $idUser
            || (int) (
                $pending['id_pendaftaran'] ?? 0
            ) !== $idPendaftaran
        ) {
            throw new RuntimeException(
                'Upload sementara tidak sesuai dengan DPJP atau pendaftaran.'
            );
        }

        $pendingCid = (string) (
            $pending['cid_ipfs'] ?? ''
        );

        if (
            $pendingCid === ''
            || !hash_equals(
                $pendingCid,
                trim($cid)
            )
        ) {
            throw new RuntimeException(
                'CID IPFS tidak sesuai dengan upload sementara Resume Medis.'
            );
        }

        return $pending;
    }

    private function pendingIpfsCacheKey(
        int $idUser,
        int $idPendaftaran,
        string $cid
    ): string {
        return sprintf(
            'pending_ipfs:resume_medis:%d:%d:%s',
            $idUser,
            $idPendaftaran,
            hash(
                'sha256',
                trim($cid)
            )
        );
    }

    private function forgetPendingIpfsMarkerSafely(
        int $idUser,
        int $idPendaftaran,
        string $cid
    ): void {
        try {
            Cache::forget(
                $this->pendingIpfsCacheKey(
                    idUser:
                        $idUser,

                    idPendaftaran:
                        $idPendaftaran,

                    cid:
                        $cid
                )
            );
        } catch (Throwable $exception) {
            report($exception);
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