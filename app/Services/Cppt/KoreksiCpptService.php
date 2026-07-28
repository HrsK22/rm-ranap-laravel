<?php

namespace App\Services\Cppt;

use App\DTOs\Cppt\CpptDTO;
use App\Models\Cppt;
use App\Models\User;
use App\Services\Ipfs\IpfsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class KoreksiCpptService
{
    private const PENDING_IPFS_TTL_MINUTES = 60;

    public function __construct(
        private readonly CpptIpfsPayloadService $cpptIpfsPayloadService,
        private readonly IpfsService $ipfsService
    ) {}

    public function pastikanCpptSiapDikoreksi(
        Cppt $cppt
    ): void {
        if (empty($cppt->cid_ipfs)) {
            throw new RuntimeException(
                'CPPT belum memiliki CID IPFS sehingga belum dapat dikoreksi.'
            );
        }

        if (empty($cppt->tx_hash)) {
            throw new RuntimeException(
                'CPPT belum memiliki transaction hash submit sehingga belum dapat dikoreksi.'
            );
        }

        if ($cppt->blockchain_cppt_index === null) {
            throw new RuntimeException(
                'CPPT belum memiliki index blockchain sehingga belum dapat dikoreksi.'
            );
        }

        if (!$cppt->isAktif()) {
            throw new RuntimeException(
                'CPPT ini sudah tidak aktif karena sudah memiliki dokumen koreksi.'
            );
        }

        $this->pastikanPendaftaranBelumFinal(
            $cppt->id_pendaftaran
        );
    }

    /**
     * Tahap 1 koreksi CPPT:
     * membentuk payload koreksi dan mengunggahnya ke IPFS.
     *
     * CID yang dihasilkan ditandai sebagai upload sementara.
     * Marker digunakan untuk unpin apabila transaksi MetaMask
     * dibatalkan atau transaksi blockchain dipastikan gagal.
     */
    public function buatDokumenKoreksiIpfs(
        Cppt $cpptAsal,
        CpptDTO $dto,
        User $user
    ): array {
        $this->pastikanCpptSiapDikoreksi(
            $cpptAsal
        );

        $this->ensureWalletMatchesUser(
            idUser: (int) $user->getKey(),
            walletAddress: $dto->wallet_address_perawat,
            required: true
        );

        $cpptAsal->loadMissing([
            'pendaftaran.pasien',
            'pendaftaran.dpjp',
            'pendaftaran.kasur.ruangan',
        ]);

        if (!$cpptAsal->pendaftaran) {
            throw new RuntimeException(
                'Data pendaftaran CPPT asal tidak ditemukan.'
            );
        }

        $cpptDataKoreksi = [
            'waktu_catatan' =>
                $dto->waktu_catatan,

            'subjektif' =>
                $dto->subjektif,

            'objektif' =>
                $dto->objektif,

            'asesmen' =>
                $dto->asesmen,

            'plan' =>
                $dto->plan,

            'instruksi' =>
                $dto->instruksi,
        ];

        /*
         * Identitas korektor tidak lagi disimpan sebagai
         * objek terpisah dalam payload.
         *
         * Wallet pembuat koreksi direpresentasikan melalui
         * pembuat_cppt.wallet_address_perawat.
         */
        $payload = $this->cpptIpfsPayloadService
            ->buatPayloadKoreksi(
                cpptAsal: $cpptAsal,
                cpptDataKoreksi: $cpptDataKoreksi,
                walletAddressPerawat:
                    $dto->wallet_address_perawat
            );

        /*
         * Ini merupakan CID koreksi baru.
         * CID CPPT asal tidak pernah dikirim ke proses unpin.
         */
        $cidIpfs = $this->ipfsService->uploadJson(
            $payload,
            'CPPT_KOREKSI_' .
                $cpptAsal
                    ->pendaftaran
                    ->no_registrasi .
                '_' .
                now()->format('YmdHis')
        );

        /*
         * Jika marker pending gagal dibuat setelah upload IPFS
         * berhasil, CID baru harus langsung di-unpin agar tidak
         * menjadi upload yatim.
         */
        try {
            $cleanupToken =
                $this->storePendingIpfsMarker(
                    idUser:
                        (int) $user->getKey(),

                    idCpptAsal:
                        (int) $cpptAsal->id_cppt,

                    cid:
                        $cidIpfs
                );
        } catch (Throwable $exception) {
            try {
                $this->ipfsService->unpin(
                    $cidIpfs
                );
            } catch (Throwable $cleanupException) {
                report($cleanupException);
            }

            throw $exception;
        }

        return [
            'cid_ipfs' =>
                $cidIpfs,

            'cleanup_token' =>
                $cleanupToken,

            'payload' =>
                $payload,
        ];
    }

    /**
     * Membersihkan CID koreksi baru yang masih sementara.
     *
     * Method ini tidak boleh digunakan untuk CID CPPT asal
     * maupun CID koreksi yang sudah tersimpan secara resmi.
     */
    public function cleanupPreparedIpfs(
        int $idUser,
        int $idCpptAsal,
        string $cid,
        string $cleanupToken
    ): void {
        $cid = trim($cid);
        $cleanupToken = trim($cleanupToken);

        if ($cid === '') {
            throw new RuntimeException(
                'CID IPFS koreksi wajib tersedia untuk proses cleanup.'
            );
        }

        if ($cleanupToken === '') {
            throw new RuntimeException(
                'Token cleanup IPFS koreksi wajib tersedia.'
            );
        }

        $cacheKey =
            $this->pendingIpfsCacheKey(
                idUser:
                    $idUser,

                idCpptAsal:
                    $idCpptAsal,

                cid:
                    $cid
            );

        $pending = Cache::get(
            $cacheKey
        );

        if (!is_array($pending)) {
            throw new RuntimeException(
                'Upload sementara koreksi CPPT tidak ditemukan atau sudah kedaluwarsa.'
            );
        }

        if (
            (int) ($pending['id_user'] ?? 0)
                !== $idUser
            || (int) (
                $pending['id_cppt_asal'] ?? 0
            ) !== $idCpptAsal
        ) {
            throw new RuntimeException(
                'Upload sementara tidak sesuai dengan pengguna atau CPPT asal.'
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
                'Token cleanup IPFS koreksi tidak valid.'
            );
        }

        /*
         * Perlindungan tambahan:
         * CID CPPT asal tidak boleh pernah di-unpin.
         */
        $cidCpptAsal = Cppt::query()
            ->where(
                'id_cppt',
                $idCpptAsal
            )
            ->value('cid_ipfs');

        $cidCpptAsal = is_string(
            $cidCpptAsal
        )
            ? trim($cidCpptAsal)
            : '';

        if (
            $cidCpptAsal !== ''
            && hash_equals(
                $cidCpptAsal,
                $cid
            )
        ) {
            Cache::forget(
                $cacheKey
            );

            throw new RuntimeException(
                'CID CPPT asal tidak boleh di-unpin.'
            );
        }

        /*
         * CID yang sudah tersimpan pada dokumen CPPT apa pun
         * tidak boleh di-unpin.
         */
        $cidSudahTersimpan =
            Cppt::query()
                ->where(
                    'cid_ipfs',
                    $cid
                )
                ->exists();

        if ($cidSudahTersimpan) {
            Cache::forget(
                $cacheKey
            );

            throw new RuntimeException(
                'CID IPFS sudah digunakan oleh dokumen CPPT dan tidak boleh di-unpin.'
            );
        }

        /*
         * Yang di-unpin hanya CID koreksi baru yang tercatat
         * pada marker pending tersebut.
         */
        $this->ipfsService->unpin(
            $cid
        );

        /*
         * Marker dihapus setelah unpin berhasil.
         * Jika Pinata gagal, cleanup masih dapat dicoba ulang.
         */
        Cache::forget(
            $cacheKey
        );
    }

    /**
     * Tahap 2 koreksi CPPT:
     * menyimpan CPPT koreksi ke database setelah transaksi
     * koreksiCPPT() berhasil melalui MetaMask.
     */
    public function simpanSetelahBlockchain(
        Cppt $cpptAsal,
        CpptDTO $dto,
        string $cidIpfs,
        string $txHash
    ): Cppt {
        $this->pastikanCpptSiapDikoreksi(
            $cpptAsal
        );

        $this->ensureWalletMatchesUser(
            idUser:
                $dto->id_user,

            walletAddress:
                $dto->wallet_address_perawat,

            required:
                true
        );

        $cpptKoreksi = DB::transaction(
            function () use (
                $cpptAsal,
                $dto,
                $cidIpfs,
                $txHash
            ) {
                $cpptKoreksi = Cppt::create([
                    'id_pendaftaran' =>
                        $cpptAsal->id_pendaftaran,

                    'id_user' =>
                        $dto->id_user,

                    'waktu_catatan' =>
                        $dto->waktu_catatan,

                    'subjektif' =>
                        $dto->subjektif,

                    'objektif' =>
                        $dto->objektif,

                    'asesmen' =>
                        $dto->asesmen,

                    'plan' =>
                        $dto->plan,

                    'instruksi' =>
                        $dto->instruksi,

                    'is_koreksi' =>
                        true,

                    'cppt_id_asal' =>
                        $cpptAsal->id_cppt,

                    'cid_ipfs' =>
                        $cidIpfs,

                    'tx_hash' =>
                        $txHash,

                    'wallet_address_perawat' =>
                        $dto->wallet_address_perawat,

                    'blockchain_cppt_index' =>
                        $dto->blockchain_cppt_index,

                    /*
                     * CPPT koreksi wajib diverifikasi ulang
                     * oleh DPJP.
                     */
                    'verified_by' =>
                        null,

                    'verified_at' =>
                        null,

                    'is_verified_dpjp' =>
                        false,

                    'wallet_address_dpjp' =>
                        null,

                    'tx_hash_verif_dpjp' =>
                        null,
                ]);

                $this->resetValidasiKaruJikaSudahPending(
                    $cpptAsal->id_pendaftaran
                );

                return $cpptKoreksi;
            }
        );

        /*
         * Blockchain dan MySQL sudah berhasil.
         * Marker pending dihapus, tetapi CID tidak di-unpin.
         */
        $this->forgetPendingIpfsMarkerSafely(
            idUser:
                $dto->id_user,

            idCpptAsal:
                (int) $cpptAsal->id_cppt,

            cid:
                $cidIpfs
        );

        return $cpptKoreksi;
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
                'Dokumen sudah difinalisasi, koreksi tidak dapat dilakukan.'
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

    /**
     * Menyimpan marker CID koreksi baru sebagai
     * upload sementara.
     */
    private function storePendingIpfsMarker(
        int $idUser,
        int $idCpptAsal,
        string $cid
    ): string {
        $cleanupToken =
            Str::random(64);

        $cacheKey =
            $this->pendingIpfsCacheKey(
                idUser:
                    $idUser,

                idCpptAsal:
                    $idCpptAsal,

                cid:
                    $cid
            );

        Cache::put(
            $cacheKey,
            [
                'id_user' =>
                    $idUser,

                'id_cppt_asal' =>
                    $idCpptAsal,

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
     * Membentuk cache key khusus koreksi CPPT.
     */
    private function pendingIpfsCacheKey(
        int $idUser,
        int $idCpptAsal,
        string $cid
    ): string {
        return sprintf(
            'pending_ipfs:cppt_koreksi:%d:%d:%s',
            $idUser,
            $idCpptAsal,
            hash(
                'sha256',
                trim($cid)
            )
        );
    }

    /**
     * Menghapus marker pending tanpa mengganggu hasil
     * penyimpanan apabila cache mengalami masalah.
     */
    private function forgetPendingIpfsMarkerSafely(
        int $idUser,
        int $idCpptAsal,
        string $cid
    ): void {
        try {
            Cache::forget(
                $this->pendingIpfsCacheKey(
                    idUser:
                        $idUser,

                    idCpptAsal:
                        $idCpptAsal,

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
                !== strtolower(
                    $user->wallet_address
                )
        ) {
            throw new RuntimeException(
                'Wallet address tidak sesuai dengan akun Perawat.'
            );
        }
    }
}