<?php

namespace App\Services\Cppt;

use App\DTOs\Cppt\CpptDTO;
use App\Models\Cppt;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Services\Ipfs\IpfsService;
use App\Services\Verifikasi\VerifikasiRekamMedisService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use RuntimeException;

class CpptService
{
    public function __construct(
        private readonly IpfsService $ipfsService,
        private readonly VerifikasiRekamMedisService $verifikasiService
    ) {}

    public function getActivePatients(int $perPage = 10, ?string $search = null): LengthAwarePaginator
    {
        $query = Pendaftaran::with(['pasien', 'kasur.ruangan', 'dpjp'])
            ->where('status_perawatan', 'Dirawat')
            ->orderBy('tanggal_masuk', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_registrasi', 'like', "%{$search}%")
                    ->orWhereHas('pasien', function ($pq) use ($search) {
                        $pq->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('no_rm', 'like', "%{$search}%");
                    });
            });
        }

        return $query->paginate($perPage);
    }

    public function getPatientsForDpjp(int $idDpjp, int $perPage = 10, ?string $search = null): LengthAwarePaginator
    {
        $query = Pendaftaran::with(['pasien', 'kasur.ruangan'])
            ->where('id_dpjp', $idDpjp)
            ->where('status_perawatan', 'Dirawat')
            ->orderBy('tanggal_masuk', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_registrasi', 'like', "%{$search}%")
                    ->orWhereHas('pasien', function ($pq) use ($search) {
                        $pq->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('no_rm', 'like', "%{$search}%");
                    });
            });
        }

        return $query->paginate($perPage);
    }

    public function getHistoryByPendaftaran(int $idPendaftaran)
    {
        return Cppt::with(['pembuat', 'verifikator'])
            ->where('id_pendaftaran', $idPendaftaran)
            ->orderBy('waktu_catatan', 'desc')
            ->get();
    }

    public function getCreateData(Pendaftaran $pendaftaran): array
    {
        $pendaftaran->load(['pasien', 'dpjp', 'kasur.ruangan', 'resumeMedis']);

        if ($pendaftaran->resumeMedis) {
            throw new RuntimeException('CPPT tidak dapat ditambahkan karena Resume Medis sudah dibuat.');
        }

        return [
            'pendaftaran' => $pendaftaran,
        ];
    }

    public function createWithIpfs(CpptDTO $dto): Cppt
    {
        $pendaftaran = Pendaftaran::with(['pasien', 'dpjp', 'kasur.ruangan', 'resumeMedis'])
            ->findOrFail($dto->id_pendaftaran);

        $this->ensureCanCreateCppt($pendaftaran);

        $this->ensureWalletMatchesUser(
            idUser: $dto->id_user,
            walletAddress: $dto->wallet_address_perawat,
            required: false
        );

        $payload = $this->verifikasiService->generateCpptIpfs(
            pendaftaran: $pendaftaran,
            cpptData: $this->toCpptPayloadData($dto),
            walletAddressPerawat: $dto->wallet_address_perawat
        );

        $cid = $this->ipfsService->uploadJson(
            $payload,
            'CPPT_' . $pendaftaran->no_registrasi . '_' . now()->format('YmdHis')
        );

        $dtoWithCid = $this->withCid($dto, $cid);

        return $this->create($dtoWithCid);
    }

    public function storeSubmitBlockchainData(
        Pendaftaran $pendaftaran,
        Cppt $cppt,
        int $idPerawat,
        string $walletAddressPerawat,
        string $txHash,
        int $blockchainCpptIndex
    ): Cppt {
        if ((int) $cppt->id_pendaftaran !== (int) $pendaftaran->id_pendaftaran) {
            throw new RuntimeException('Data CPPT tidak sesuai dengan pendaftaran.');
        }

        if ((int) $cppt->id_user !== $idPerawat) {
            throw new RuntimeException('Akses ditolak. Anda bukan pembuat CPPT ini.');
        }

        if (empty($cppt->cid_ipfs)) {
            throw new RuntimeException('CPPT belum memiliki CID IPFS.');
        }

        if (! empty($cppt->tx_hash)) {
            throw new RuntimeException('Transaksi blockchain CPPT sudah tercatat.');
        }

        $this->ensureWalletMatchesUser(
            idUser: $idPerawat,
            walletAddress: $walletAddressPerawat,
            required: true
        );

        $cppt->update([
            'tx_hash' => $txHash,
            'wallet_address_perawat' => $walletAddressPerawat,
            'blockchain_cppt_index' => $blockchainCpptIndex,
        ]);

        return $cppt;
    }

    public function verify(
        int $idCppt,
        int $idVerifikator,
        string $walletAddressDpjp,
        string $txHashVerifDpjp
    ): bool {
        $cppt = Cppt::findOrFail($idCppt);

        if ($cppt->is_verified_dpjp || $cppt->verified_by !== null) {
            return false;
        }

        if (empty($cppt->cid_ipfs)) {
            return false;
        }

        if (empty($cppt->tx_hash) || $cppt->blockchain_cppt_index === null) {
            return false;
        }

        $this->ensureWalletMatchesUser(
            idUser: $idVerifikator,
            walletAddress: $walletAddressDpjp,
            required: true
        );

        return $cppt->update([
            'verified_by' => $idVerifikator,
            'verified_at' => Carbon::now(),
            'is_verified_dpjp' => true,
            'wallet_address_dpjp' => $walletAddressDpjp,
            'tx_hash_verif_dpjp' => $txHashVerifDpjp,
        ]);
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

            'cid_ipfs' => $dto->cid_ipfs,
            'tx_hash' => $dto->tx_hash,
            'wallet_address_perawat' => $dto->wallet_address_perawat,
            'blockchain_cppt_index' => $dto->blockchain_cppt_index,

            'is_verified_dpjp' => false,
        ]);
    }

    private function ensureCanCreateCppt(Pendaftaran $pendaftaran): void
    {
        if ($pendaftaran->resumeMedis()->exists()) {
            throw new RuntimeException('CPPT tidak dapat ditambahkan karena Resume Medis sudah dibuat.');
        }
    }

    private function toCpptPayloadData(CpptDTO $dto): array
    {
        return [
            'waktu_catatan' => $dto->waktu_catatan,
            'subjektif' => $dto->subjektif,
            'objektif' => $dto->objektif,
            'asesmen' => $dto->asesmen,
            'plan' => $dto->plan,
            'instruksi' => $dto->instruksi,
        ];
    }

    private function withCid(CpptDTO $dto, string $cid): CpptDTO
    {
        return new CpptDTO(
            id_pendaftaran: $dto->id_pendaftaran,
            id_user: $dto->id_user,
            waktu_catatan: $dto->waktu_catatan,
            subjektif: $dto->subjektif,
            objektif: $dto->objektif,
            asesmen: $dto->asesmen,
            plan: $dto->plan,
            instruksi: $dto->instruksi,
            cid_ipfs: $cid,
            tx_hash: $dto->tx_hash,
            wallet_address_perawat: $dto->wallet_address_perawat,
            blockchain_cppt_index: $dto->blockchain_cppt_index
        );
    }

    private function ensureWalletMatchesUser(
        int $idUser,
        ?string $walletAddress,
        bool $required = true
    ): void {
        $user = User::findOrFail($idUser);

        if ($required && empty($walletAddress)) {
            throw new RuntimeException('Wallet address wajib dikirim.');
        }

        if ($required && empty($user->wallet_address)) {
            throw new RuntimeException('User belum memiliki wallet address terdaftar.');
        }

        if ($walletAddress && $user->wallet_address) {
            if (strtolower($walletAddress) !== strtolower($user->wallet_address)) {
                throw new RuntimeException('Wallet address tidak sesuai dengan akun pengguna.');
            }
        }
    }

    public function getDpjpCpptDetail(Pendaftaran $pendaftaran, int $idDpjp): array
    {
        $this->ensureDpjpCanAccessPendaftaran($pendaftaran, $idDpjp);

        $pendaftaran->load(['pasien', 'kasur.ruangan']);

        $cppts = $this->getHistoryByPendaftaran($pendaftaran->id_pendaftaran);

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
        $this->ensureDpjpCanAccessPendaftaran($pendaftaran, $idDpjp);

        if ((int) $cppt->id_pendaftaran !== (int) $pendaftaran->id_pendaftaran) {
            throw new RuntimeException('Data CPPT tidak sesuai dengan pendaftaran.');
        }

        if (empty($cppt->cid_ipfs)) {
            throw new RuntimeException('CPPT belum memiliki CID IPFS.');
        }

        if (empty($cppt->tx_hash) || $cppt->blockchain_cppt_index === null) {
            throw new RuntimeException('CPPT belum tercatat di blockchain oleh Perawat.');
        }

        if ($cppt->is_verified_dpjp || $cppt->verified_by !== null) {
            throw new RuntimeException('Catatan CPPT sudah diverifikasi sebelumnya.');
        }

        $this->ensureWalletMatchesUser(
            idUser: $idDpjp,
            walletAddress: $walletAddressDpjp,
            required: true
        );

        $cppt->update([
            'verified_by' => $idDpjp,
            'verified_at' => Carbon::now(),
            'is_verified_dpjp' => true,
            'wallet_address_dpjp' => $walletAddressDpjp,
            'tx_hash_verif_dpjp' => $txHashVerifDpjp,
        ]);

        return $cppt;
    }

    private function ensureDpjpCanAccessPendaftaran(Pendaftaran $pendaftaran, int $idDpjp): void
    {
        if ((int) $pendaftaran->id_dpjp !== $idDpjp) {
            throw new RuntimeException('Akses ditolak. Anda bukan DPJP untuk pasien ini.');
        }
    }
}