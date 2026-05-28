<?php

namespace App\Services\Cppt;

use App\Models\Cppt;
use App\Models\Pendaftaran;
use App\DTOs\Cppt\CpptDTO;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class CpptService
{
    // --- FUNGSI UNTUK PERAWAT ---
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

    // --- FUNGSI UNTUK DOKTER DPJP ---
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

    // --- FUNGSI GLOBAL ---
    public function getHistoryByPendaftaran(int $idPendaftaran)
    {
        return Cppt::with(['pembuat', 'verifikator'])
            ->where('id_pendaftaran', $idPendaftaran)
            ->orderBy('waktu_catatan', 'desc')
            ->get();
    }

    /**
     * Membuat CPPT baru.
     *
     * Catatan:
     * - cid_ipfs sudah dibuat sebelum method ini dipanggil.
     * - tx_hash dan blockchain_cppt_index masih nullable karena baru didapat
     *   setelah MetaMask berhasil memanggil submitCPPT().
     */
    public function create(CpptDTO $dto): Cppt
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

            // Data IPFS dan blockchain submit CPPT
            'cid_ipfs' => $dto->cid_ipfs,
            'tx_hash' => $dto->tx_hash,
            'wallet_address_perawat' => $dto->wallet_address_perawat,
            'blockchain_cppt_index' => $dto->blockchain_cppt_index,

            // Default verifikasi DPJP
            'is_verified_dpjp' => false,
        ]);
    }

    /**
     * Menyimpan hasil verifikasi DPJP.
     *
     * Method ini dipanggil setelah MetaMask berhasil menjalankan:
     * verifyCPPTByDPJP(noRegistrasi, blockchainCpptIndex)
     */
    public function verify(
        int $idCppt,
        int $idVerifikator,
        string $walletAddressDpjp,
        string $txHashVerifDpjp
    ): bool {
        $cppt = Cppt::findOrFail($idCppt);

        // Tidak boleh verifikasi dua kali
        if ($cppt->is_verified_dpjp || $cppt->verified_by !== null) {
            return false;
        }

        // CPPT harus sudah tersimpan di IPFS
        if (empty($cppt->cid_ipfs)) {
            return false;
        }

        // CPPT harus sudah tercatat di blockchain dari sisi Perawat
        if (empty($cppt->tx_hash) || $cppt->blockchain_cppt_index === null) {
            return false;
        }

        return $cppt->update([
            // Data verifikasi DPJP di MySQL
            'verified_by' => $idVerifikator,
            'verified_at' => Carbon::now(),

            // Cache status verifikasi dari blockchain
            'is_verified_dpjp' => true,

            // Data transaksi verifikasi DPJP di blockchain
            'wallet_address_dpjp' => $walletAddressDpjp,
            'tx_hash_verif_dpjp' => $txHashVerifDpjp,
        ]);
    }
}