<?php

namespace App\Services\Cppt;

use App\DTOs\Cppt\CpptDTO;
use App\Models\Cppt;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Services\Ipfs\IpfsService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class CpptService
{
    private const PENDING_IPFS_TTL_MINUTES = 60;

    public function __construct(
        private readonly IpfsService $ipfsService,
        private readonly CpptIpfsPayloadService $cpptIpfsPayloadService
    ) {}

    public function getActivePatients(
        int $perPage = 10,
        ?string $search = null
    ): LengthAwarePaginator {
        $query = Pendaftaran::with([
                'pasien',
                'kasur.ruangan',
                'dpjp',
                'resumeMedis',
                'rekamMedisBlockchain',
            ])
            ->whereIn('status_perawatan', ['Dirawat', 'Pulang'])
            ->where(function ($query) {
                $query
                    ->where('status_perawatan', 'Dirawat')
                    ->orWhere(function ($q) {
                        $q->where('status_perawatan', 'Pulang')
                            ->whereHas('cppts');
                    });
            })
            ->where(function ($query) {
                $query
                    ->whereDoesntHave('rekamMedisBlockchain')
                    ->orWhereHas('rekamMedisBlockchain', function ($q) {
                        $q->whereIn('status_blockchain', [
                            'active',
                            'pending_krm',
                            'finalized',
                        ]);
                    });
            })
            ->orderByRaw(
                "FIELD(status_perawatan, 'Dirawat', 'Pulang')"
            )
            ->orderBy('tanggal_masuk', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where(
                    'no_registrasi',
                    'like',
                    "%{$search}%"
                )
                ->orWhereHas('pasien', function ($pq) use ($search) {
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
                });
            });
        }

        return $query
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getPatientsForDpjp(
        int $idDpjp,
        int $perPage = 10,
        ?string $search = null
    ): LengthAwarePaginator {
        $query = Pendaftaran::with([
                'pasien',
                'kasur.ruangan',
            ])
            ->where('id_dpjp', $idDpjp)
            ->where('status_perawatan', 'Dirawat')
            ->orderBy('tanggal_masuk', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where(
                    'no_registrasi',
                    'like',
                    "%{$search}%"
                )
                ->orWhereHas('pasien', function ($pq) use ($search) {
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
                });
            });
        }

        return $query
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getHistoryByPendaftaran(
        int $idPendaftaran
    ): Collection {
        return Cppt::with([
                'pembuat',
                'verifikator',
                'cpptAsal',
                'koreksi',
            ])
            ->where('id_pendaftaran', $idPendaftaran)
            ->orderByDesc('waktu_catatan')
            ->orderByDesc('id_cppt')
            ->get();
    }

    public function getCreateData(
        Pendaftaran $pendaftaran
    ): array {
        $pendaftaran->load([
            'pasien',
            'dpjp',
            'kasur.ruangan',
            'resumeMedis',
        ]);

        $this->ensureCanCreateCppt($pendaftaran);

        return [
            'pendaftaran' => $pendaftaran,
        ];
    }

    /**
     * Tahap 1:
     * Membentuk payload CPPT dan mengunggahnya ke IPFS.
     *
     * CID yang dihasilkan ditandai sebagai upload sementara.
     * Penanda tersebut digunakan untuk proses unpin ketika
     * transaksi MetaMask dibatalkan atau blockchain gagal.
     */
    public function prepareIpfs(CpptDTO $dto): array
    {
        if ($dto->is_koreksi) {
            throw new RuntimeException(
                'Alur koreksi CPPT harus menggunakan KoreksiCpptService.'
            );
        }

        $pendaftaran = Pendaftaran::with([
            'pasien',
            'dpjp',
            'kasur.ruangan',
            'resumeMedis',
        ])->findOrFail($dto->id_pendaftaran);

        $this->ensureCanCreateCppt($pendaftaran);

        $this->ensureWalletMatchesUser(
            idUser: $dto->id_user,
            walletAddress: $dto->wallet_address_perawat,
            required: true
        );

        $payload = $this->cpptIpfsPayloadService
            ->buatPayloadAwal(
                pendaftaran: $pendaftaran,
                cpptData: $this->toCpptPayloadData($dto),
                walletAddressPerawat:
                    $dto->wallet_address_perawat
            );

        $cid = $this->ipfsService->uploadJson(
            $payload,
            'CPPT_' .
                $pendaftaran->no_registrasi .
                '_' .
                now()->format('YmdHis')
        );

        $cleanupToken = $this->storePendingIpfsMarker(
            idUser: $dto->id_user,
            idPendaftaran: $pendaftaran->id_pendaftaran,
            cid: $cid
        );

        return [
            'no_registrasi' => $pendaftaran->no_registrasi,
            'cid_ipfs' => $cid,
            'cleanup_token' => $cleanupToken,
        ];
    }

    /**
     * Membersihkan upload IPFS sementara.
     *
     * Hanya boleh dipanggil apabila transaksi blockchain
     * belum berhasil.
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
                'CID IPFS wajib tersedia untuk proses cleanup.'
            );
        }

        if ($cleanupToken === '') {
            throw new RuntimeException(
                'Token cleanup IPFS wajib tersedia.'
            );
        }

        $cacheKey = $this->pendingIpfsCacheKey(
            idUser: $idUser,
            idPendaftaran: $idPendaftaran,
            cid: $cid
        );

        $pending = Cache::get($cacheKey);

        if (!is_array($pending)) {
            throw new RuntimeException(
                'Upload sementara tidak ditemukan atau sudah kedaluwarsa.'
            );
        }

        if (
            (int) ($pending['id_user'] ?? 0) !== $idUser
            || (int) ($pending['id_pendaftaran'] ?? 0)
                !== $idPendaftaran
        ) {
            throw new RuntimeException(
                'Upload sementara tidak sesuai dengan pengguna atau pendaftaran.'
            );
        }

        $pendingCid = (string) ($pending['cid_ipfs'] ?? '');
        $pendingToken = (string) ($pending['cleanup_token'] ?? '');

        if (
            $pendingCid === ''
            || !hash_equals($pendingCid, $cid)
        ) {
            throw new RuntimeException(
                'CID IPFS tidak sesuai dengan upload sementara.'
            );
        }

        if (
            $pendingToken === ''
            || !hash_equals($pendingToken, $cleanupToken)
        ) {
            throw new RuntimeException(
                'Token cleanup IPFS tidak valid.'
            );
        }

        /*
         * CID yang sudah tersimpan di MySQL tidak boleh di-unpin.
         */
        $cidSudahTersimpan = Cppt::query()
            ->where('cid_ipfs', $cid)
            ->exists();

        if ($cidSudahTersimpan) {
            Cache::forget($cacheKey);

            throw new RuntimeException(
                'CID IPFS sudah digunakan oleh dokumen CPPT dan tidak boleh di-unpin.'
            );
        }

        /*
         * Cache hanya dihapus setelah unpin berhasil.
         * Jika Pinata gagal, cleanup masih dapat dicoba kembali.
         */
        $this->ipfsService->unpin($cid);

        Cache::forget($cacheKey);
    }

    /**
     * Tahap 2:
     * Menyimpan CPPT ke database setelah submitCPPT()
     * berhasil melalui MetaMask.
     */
    public function createAfterBlockchain(
        CpptDTO $dto
    ): Cppt {
        if ($dto->is_koreksi) {
            throw new RuntimeException(
                'Alur koreksi CPPT harus menggunakan KoreksiCpptService.'
            );
        }

        $pendaftaran = Pendaftaran::with([
            'resumeMedis',
        ])->findOrFail($dto->id_pendaftaran);

        $this->ensureCanCreateCppt($pendaftaran);

        if (empty($dto->cid_ipfs)) {
            throw new RuntimeException(
                'CID IPFS wajib tersedia sebelum CPPT disimpan.'
            );
        }

        if (empty($dto->tx_hash)) {
            throw new RuntimeException(
                'Transaction hash wajib tersedia sebelum CPPT disimpan.'
            );
        }

        if ($dto->blockchain_cppt_index === null) {
            throw new RuntimeException(
                'Index CPPT blockchain wajib tersedia sebelum CPPT disimpan.'
            );
        }

        $this->ensureWalletMatchesUser(
            idUser: $dto->id_user,
            walletAddress: $dto->wallet_address_perawat,
            required: true
        );

        $cppt = $this->create($dto);

        /*
         * CID sudah resmi tersimpan di blockchain dan MySQL.
         * Penanda pending dihapus, tetapi CID tidak di-unpin.
         */
        $this->forgetPendingIpfsMarkerSafely(
            idUser: $dto->id_user,
            idPendaftaran: $dto->id_pendaftaran,
            cid: (string) $dto->cid_ipfs
        );

        return $cppt;
    }

    public function getDpjpCpptDetail(
        Pendaftaran $pendaftaran,
        int $idDpjp
    ): array {
        $this->ensureDpjpCanAccessPendaftaran(
            $pendaftaran,
            $idDpjp
        );

        $pendaftaran->load([
            'pasien',
            'kasur.ruangan',
        ]);

        $cppts = $this->getHistoryByPendaftaran(
            $pendaftaran->id_pendaftaran
        );

        return [
            'pendaftaran' => $pendaftaran,
            'cppts' => $cppts,
        ];
    }

    public function verifyByDpjpBlockchain(
        Pendaftaran $pendaftaran,
        Cppt $cppt,
        int $idDpjp,
        string $walletAddressDpjp,
        string $txHashVerifDpjp
    ): Cppt {
        $this->ensureDpjpCanAccessPendaftaran(
            $pendaftaran,
            $idDpjp
        );

        $this->ensureBlockchainStatusActiveOrEmpty(
            idPendaftaran: $pendaftaran->id_pendaftaran,
            message:
                'CPPT tidak dapat diverifikasi karena dokumen sudah divalidasi atau dikunci.'
        );

        if (
            (int) $cppt->id_pendaftaran
            !== (int) $pendaftaran->id_pendaftaran
        ) {
            throw new RuntimeException(
                'Data CPPT tidak sesuai dengan pendaftaran.'
            );
        }

        if (!$cppt->isAktif()) {
            throw new RuntimeException(
                'CPPT ini sudah tidak aktif karena sudah memiliki dokumen koreksi.'
            );
        }

        if (empty($cppt->cid_ipfs)) {
            throw new RuntimeException(
                'CPPT belum memiliki CID IPFS.'
            );
        }

        if (
            empty($cppt->tx_hash)
            || $cppt->blockchain_cppt_index === null
        ) {
            throw new RuntimeException(
                'CPPT belum tercatat di blockchain oleh Perawat.'
            );
        }

        if (
            $cppt->is_verified_dpjp
            || $cppt->verified_by !== null
        ) {
            throw new RuntimeException(
                'Catatan CPPT sudah diverifikasi sebelumnya.'
            );
        }

        $this->ensureWalletMatchesUser(
            idUser: $idDpjp,
            walletAddress: $walletAddressDpjp,
            required: true
        );

        if (
            !empty($cppt->wallet_address_perawat)
            && strtolower($cppt->wallet_address_perawat)
                === strtolower($walletAddressDpjp)
        ) {
            throw new RuntimeException(
                'Perawat pembuat CPPT tidak boleh memverifikasi CPPT sendiri.'
            );
        }

        $cppt->update([
            'verified_by' => $idDpjp,
            'verified_at' => Carbon::now(),
            'is_verified_dpjp' => true,
            'wallet_address_dpjp' => $walletAddressDpjp,
            'tx_hash_verif_dpjp' => $txHashVerifDpjp,
        ]);

        return $cppt;
    }

    private function create(CpptDTO $dto): Cppt
    {
        return Cppt::create([
            'id_pendaftaran' => $dto->id_pendaftaran,
            'id_user' => $dto->id_user,
            'waktu_catatan' => $dto->waktu_catatan,

            'subjektif' => $dto->subjektif,
            'objektif' => $dto->objektif,
            'asesmen' => $dto->asesmen,
            'plan' => $dto->plan,
            'instruksi' => $dto->instruksi,

            'is_koreksi' => $dto->is_koreksi,
            'cppt_id_asal' => $dto->cppt_id_asal,

            'cid_ipfs' => $dto->cid_ipfs,
            'tx_hash' => $dto->tx_hash,
            'wallet_address_perawat' =>
                $dto->wallet_address_perawat,
            'blockchain_cppt_index' =>
                $dto->blockchain_cppt_index,

            'verified_by' => null,
            'verified_at' => null,
            'is_verified_dpjp' => false,
            'wallet_address_dpjp' => null,
            'tx_hash_verif_dpjp' => null,
        ]);
    }

    private function ensureCanCreateCppt(
        Pendaftaran $pendaftaran
    ): void {
        $this->ensureBlockchainStatusActiveOrEmpty(
            idPendaftaran: $pendaftaran->id_pendaftaran,
            message:
                'CPPT tidak dapat ditambahkan karena dokumen sudah divalidasi atau dikunci.'
        );

        if ($pendaftaran->resumeMedis()->exists()) {
            throw new RuntimeException(
                'CPPT tidak dapat ditambahkan karena Resume Medis sudah dibuat.'
            );
        }
    }

    private function ensureBlockchainStatusActiveOrEmpty(
        int $idPendaftaran,
        string $message
    ): void {
        $statusBlockchain = DB::table(
            'rekam_medis_blockchains'
        )
            ->where('id_pendaftaran', $idPendaftaran)
            ->whereNull('deleted_at')
            ->value('status_blockchain');

        if (
            $statusBlockchain !== null
            && $statusBlockchain !== 'active'
        ) {
            throw new RuntimeException($message);
        }
    }

    private function toCpptPayloadData(
        CpptDTO $dto
    ): array {
        return [
            'waktu_catatan' => $dto->waktu_catatan,
            'subjektif' => $dto->subjektif,
            'objektif' => $dto->objektif,
            'asesmen' => $dto->asesmen,
            'plan' => $dto->plan,
            'instruksi' => $dto->instruksi,
        ];
    }

    /**
     * Menyimpan penanda upload IPFS sementara.
     */
    private function storePendingIpfsMarker(
        int $idUser,
        int $idPendaftaran,
        string $cid
    ): string {
        $cleanupToken = Str::random(64);

        $cacheKey = $this->pendingIpfsCacheKey(
            idUser: $idUser,
            idPendaftaran: $idPendaftaran,
            cid: $cid
        );

        Cache::put(
            $cacheKey,
            [
                'id_user' => $idUser,
                'id_pendaftaran' => $idPendaftaran,
                'cid_ipfs' => $cid,
                'cleanup_token' => $cleanupToken,
                'created_at' => now()->toIso8601String(),
            ],
            now()->addMinutes(
                self::PENDING_IPFS_TTL_MINUTES
            )
        );

        return $cleanupToken;
    }

    /**
     * Membentuk key cache berdasarkan pengguna,
     * pendaftaran, dan CID.
     */
    private function pendingIpfsCacheKey(
        int $idUser,
        int $idPendaftaran,
        string $cid
    ): string {
        return sprintf(
            'pending_ipfs:cppt:%d:%d:%s',
            $idUser,
            $idPendaftaran,
            hash('sha256', trim($cid))
        );
    }

    /**
     * Menghapus penanda pending tanpa mengganggu
     * penyimpanan CPPT apabila cache bermasalah.
     */
    private function forgetPendingIpfsMarkerSafely(
        int $idUser,
        int $idPendaftaran,
        string $cid
    ): void {
        try {
            Cache::forget(
                $this->pendingIpfsCacheKey(
                    idUser: $idUser,
                    idPendaftaran: $idPendaftaran,
                    cid: $cid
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
        $user = User::findOrFail($idUser);

        if ($required && empty($walletAddress)) {
            throw new RuntimeException(
                'Wallet address wajib dikirim.'
            );
        }

        if ($required && empty($user->wallet_address)) {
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
                'Wallet address tidak sesuai dengan akun pengguna.'
            );
        }
    }

    private function ensureDpjpCanAccessPendaftaran(
        Pendaftaran $pendaftaran,
        int $idDpjp
    ): void {
        if ((int) $pendaftaran->id_dpjp !== $idDpjp) {
            throw new RuntimeException(
                'Akses ditolak. Anda bukan DPJP untuk pasien ini.'
            );
        }
    }
}