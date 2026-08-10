<?php

namespace App\Services\Cppt;

use App\DTOs\Cppt\CpptDTO;
use App\Models\Cppt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KoreksiCpptService
{
    public function pastikanCpptSiapDikoreksi(
        Cppt $cppt
    ): void {
        if (empty($cppt->tx_hash)) {
            throw new RuntimeException(
                'CPPT belum tercatat di blockchain sehingga belum dapat dikoreksi.'
            );
        }

        if (!$cppt->isAktif()) {
            throw new RuntimeException(
                'Versi CPPT ini sudah tidak aktif.'
            );
        }

        $this->pastikanPendaftaranBelumFinal(
            $cppt->id_pendaftaran
        );
    }

    /**
     * Menyiapkan full snapshot CPPT versi baru
     * untuk transaksi koreksiCPPT().
     */
    public function prepareBlockchain(
        Cppt $cpptAsal,
        CpptDTO $dto,
        User $user,
        string $walletAddressPerawat
    ): array {
        $this->pastikanCpptSiapDikoreksi(
            $cpptAsal
        );

        $this->ensureWalletMatchesUser(
            idUser:
                (int) $user->getKey(),

            walletAddress:
                $walletAddressPerawat
        );

        $cpptAsal->loadMissing([
            'pendaftaran',
        ]);

        if (!$cpptAsal->pendaftaran) {
            throw new RuntimeException(
                'Data pendaftaran CPPT asal tidak ditemukan.'
            );
        }

        $versiSebelumnya =
            (int) $cpptAsal->versi;

        $versiBaru =
            $versiSebelumnya + 1;

        /*
         * Contract menyimpan full snapshot.
         * Jika suatu nilai tidak diberikan pada DTO,
         * gunakan nilai dari versi sebelumnya.
         */
        return [
            'no_registrasi' =>
                $cpptAsal
                    ->pendaftaran
                    ->no_registrasi,

            'cppt_ke' =>
                (int) $cpptAsal->cppt_ke,

            'versi_sebelumnya' =>
                $versiSebelumnya,

            'versi_baru' =>
                $versiBaru,

            'tx_hash_versi_sebelumnya' =>
                $cpptAsal->tx_hash,

            'waktu_catatan' =>
                $dto->waktu_catatan,

            'subjektif' =>
                $dto->subjektif
                    ?? $cpptAsal->subjektif
                    ?? '',

            'objektif' =>
                $dto->objektif
                    ?? $cpptAsal->objektif
                    ?? '',

            'asesmen' =>
                $dto->asesmen
                    ?? $cpptAsal->asesmen
                    ?? '',

            'plan' =>
                $dto->plan
                    ?? $cpptAsal->plan
                    ?? '',

            'instruksi' =>
                $dto->instruksi
                    ?? $cpptAsal->instruksi
                    ?? '',
        ];
    }

    /**
     * Menyimpan versi koreksi setelah transaksi
     * koreksiCPPT() berhasil di blockchain.
     */
    public function simpanSetelahBlockchain(
        Cppt $cpptAsal,
        CpptDTO $dto,
        string $walletAddressPerawat,
        string $txHash
    ): Cppt {
        if (trim($txHash) === '') {
            throw new RuntimeException(
                'Transaction hash koreksi wajib tersedia.'
            );
        }

        $this->ensureWalletMatchesUser(
            idUser:
                $dto->id_user,

            walletAddress:
                $walletAddressPerawat
        );

        return DB::transaction(
            function () use (
                $cpptAsal,
                $dto,
                $walletAddressPerawat,
                $txHash
            ) {
                /*
                 * Ambil ulang row dan lock supaya versi yang
                 * dikoreksi benar-benar masih merupakan
                 * versi aktif ketika penyimpanan dilakukan.
                 */
                $cpptAktif = Cppt::query()
                    ->where(
                        'id_cppt',
                        $cpptAsal->id_cppt
                    )
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->pastikanCpptSiapDikoreksi(
                    $cpptAktif
                );

                $versiBaru =
                    ((int) $cpptAktif->versi) + 1;

                $cpptAktif->update([
                    'is_active' => false,
                ]);

                $cpptKoreksi = Cppt::create([
                    'id_pendaftaran' =>
                        $cpptAktif->id_pendaftaran,

                    'id_user' =>
                        $dto->id_user,

                    'cppt_ke' =>
                        $cpptAktif->cppt_ke,

                    'versi' =>
                        $versiBaru,

                    'is_active' =>
                        true,

                    'waktu_catatan' =>
                        $dto->waktu_catatan,

                    /*
                     * Setiap versi merupakan full snapshot.
                     */
                    'subjektif' =>
                        $dto->subjektif
                            ?? $cpptAktif->subjektif,

                    'objektif' =>
                        $dto->objektif
                            ?? $cpptAktif->objektif,

                    'asesmen' =>
                        $dto->asesmen
                            ?? $cpptAktif->asesmen,

                    'plan' =>
                        $dto->plan
                            ?? $cpptAktif->plan,

                    'instruksi' =>
                        $dto->instruksi
                            ?? $cpptAktif->instruksi,

                    'is_koreksi' =>
                        true,

                    'cppt_id_asal' =>
                        $cpptAktif->id_cppt,

                    'tx_hash' =>
                        $txHash,

                    'wallet_address_perawat' =>
                        $walletAddressPerawat,

                    /*
                     * Versi koreksi wajib diverifikasi
                     * ulang oleh DPJP.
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

                /*
                 * Jika sebelumnya sudah diverifikasi Karu,
                 * koreksi mengembalikan current state ke ACTIVE.
                 *
                 * Histori verifikasi Karu tetap berada pada
                 * riwayat_verifikasi_rekam_medis.
                 */
                $this->resetValidasiKaruJikaSudahPending(
                    $cpptAktif->id_pendaftaran
                );

                return $cpptKoreksi;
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
                'Wallet address tidak sesuai dengan akun Perawat.'
            );
        }
    }
}