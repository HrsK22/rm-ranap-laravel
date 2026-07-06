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
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KoreksiResumeMedisService
{
    public function __construct(
        private readonly IpfsService $ipfsService
    ) {}

    public function pastikanResumeSiapDikoreksi(ResumeMedis $resume): void
    {
        if (empty($resume->cid_ipfs)) {
            throw new RuntimeException('Resume Medis belum memiliki CID IPFS sehingga belum dapat dikoreksi.');
        }

        if (empty($resume->tx_hash)) {
            throw new RuntimeException('Resume Medis belum memiliki transaction hash sehingga belum dapat dikoreksi.');
        }

        if (!$resume->isAktif()) {
            throw new RuntimeException('Resume Medis ini sudah tidak aktif karena sudah memiliki dokumen koreksi.');
        }

        $this->pastikanBelumLockedAtauDimusnahkan($resume->id_pendaftaran);
    }

    public function buatDokumenKoreksiIpfs(
        ResumeMedis $resumeAsal,
        ResumeMedisDTO $dto,
        User $user
    ): array {
        $this->pastikanResumeSiapDikoreksi($resumeAsal);

        $resumeAsal->loadMissing([
            'pendaftaran.pasien',
            'pendaftaran.dpjp',
            'pendaftaran.kasur.ruangan',
            'diagnosis',
            'tindakan',
        ]);

        $this->ensureDpjpCanAccessPendaftaran(
            pendaftaran: $resumeAsal->pendaftaran,
            idDpjp: (int) $user->getKey()
        );

        $this->ensureWalletMatchesUser(
            idUser: (int) $user->getKey(),
            walletAddress: $dto->wallet_address_dpjp,
            required: true
        );

        $diagnosisPayload = $this->buildDiagnosisPayload($dto->diagnosis_ids);
        $tindakanPayload = $this->buildTindakanPayload($dto->tindakan_ids);

        $payload = [
            'jenis_dokumen' => 'RESUME_MEDIS_KOREKSI',
            'id_pendaftaran' => $resumeAsal->id_pendaftaran,
            'no_registrasi' => $resumeAsal->pendaftaran?->no_registrasi,

            'id_resume_asal' => $resumeAsal->id_resume,
            'cid_resume_asal' => $resumeAsal->cid_ipfs,

            'waktu_koreksi' => now()->toIso8601String(),

            'pengoreksi' => [
                'id_user' => $user->getKey(),
                'nama' => $user->nama ?? $user->name ?? null,
                'wallet_address' => $dto->wallet_address_dpjp,
            ],

            'data_lama' => [
                'indikasi_dirawat' => $resumeAsal->indikasi_dirawat,
                'diagnosa_masuk' => $resumeAsal->diagnosa_masuk,
                'ringkasan_riwayat_penyakit' => $resumeAsal->ringkasan_riwayat_penyakit,
                'pemeriksaan_fisik' => $resumeAsal->pemeriksaan_fisik,
                'lab_usg_ekg_ctg' => $resumeAsal->lab_usg_ekg_ctg,
                'alergi' => $resumeAsal->alergi,
                'diet' => $resumeAsal->diet,
                'instruksi_edukasi' => $resumeAsal->instruksi_edukasi,
                'terapi_selama_dirawat' => $resumeAsal->terapi_selama_dirawat,
                'cara_pulang' => $resumeAsal->cara_pulang,
                'diagnosis' => $resumeAsal->diagnosis
                    ->map(fn (Diagnosis $diagnosis) => [
                        'id_diagnosis' => $diagnosis->id_diagnosis,
                        'kode' => $diagnosis->kode,
                        'nama' => $diagnosis->nama_diagnosis,
                    ])
                    ->values()
                    ->all(),
                'tindakan' => $resumeAsal->tindakan
                    ->map(fn (Tindakan $tindakan) => [
                        'id_tindakan' => $tindakan->id_tindakan,
                        'kode' => $tindakan->kode,
                        'nama' => $tindakan->nama_tindakan,
                    ])
                    ->values()
                    ->all(),
            ],

            'data_koreksi' => [
                'indikasi_dirawat' => $dto->indikasi_dirawat,
                'diagnosa_masuk' => $dto->diagnosa_masuk,
                'ringkasan_riwayat_penyakit' => $dto->ringkasan_riwayat_penyakit,
                'pemeriksaan_fisik' => $dto->pemeriksaan_fisik,
                'lab_usg_ekg_ctg' => $dto->lab_usg_ekg_ctg,
                'alergi' => $dto->alergi,
                'diet' => $dto->diet,
                'instruksi_edukasi' => $dto->instruksi_edukasi,
                'terapi_selama_dirawat' => $dto->terapi_selama_dirawat,
                'cara_pulang' => $dto->cara_pulang,
                'diagnosis' => $diagnosisPayload,
                'tindakan' => $tindakanPayload,
            ],
        ];

        $cid = $this->ipfsService->uploadJson(
            $payload,
            'RESUME_KOREKSI_' . $resumeAsal->pendaftaran?->no_registrasi . '_' . now()->format('YmdHis')
        );

        return [
            'cid_ipfs' => $cid,
            'payload' => $payload,
        ];
    }

    public function simpanSetelahBlockchain(
        ResumeMedis $resumeAsal,
        ResumeMedisDTO $dto,
        string $cidIpfs,
        string $txHash
    ): ResumeMedis {
        $this->pastikanResumeSiapDikoreksi($resumeAsal);

        $pendaftaran = Pendaftaran::findOrFail($resumeAsal->id_pendaftaran);

        $this->ensureDpjpCanAccessPendaftaran(
            pendaftaran: $pendaftaran,
            idDpjp: (int) $dto->verified_by_dpjp
        );

        $this->ensureWalletMatchesUser(
            idUser: (int) $dto->verified_by_dpjp,
            walletAddress: $dto->wallet_address_dpjp,
            required: true
        );

        return DB::transaction(function () use ($resumeAsal, $dto, $cidIpfs, $txHash) {
            $now = Carbon::now();

            $resumeKoreksi = ResumeMedis::create([
                'id_pendaftaran' => $resumeAsal->id_pendaftaran,

                'indikasi_dirawat' => $dto->indikasi_dirawat,
                'diagnosa_masuk' => $dto->diagnosa_masuk,
                'ringkasan_riwayat_penyakit' => $dto->ringkasan_riwayat_penyakit,
                'pemeriksaan_fisik' => $dto->pemeriksaan_fisik,
                'lab_usg_ekg_ctg' => $dto->lab_usg_ekg_ctg,
                'alergi' => $dto->alergi,
                'diet' => $dto->diet,
                'instruksi_edukasi' => $dto->instruksi_edukasi,
                'terapi_selama_dirawat' => $dto->terapi_selama_dirawat,
                'cara_pulang' => $dto->cara_pulang,

                'is_koreksi' => true,
                'resume_id_asal' => $resumeAsal->id_resume,

                'verified_by_dpjp' => $dto->verified_by_dpjp,
                'verified_at_dpjp' => $now,

                'cid_ipfs' => $cidIpfs,
                'tx_hash' => $txHash,
                'wallet_address_dpjp' => $dto->wallet_address_dpjp,
            ]);

            $resumeKoreksi->diagnosis()->sync($dto->diagnosis_ids);
            $resumeKoreksi->tindakan()->sync($dto->tindakan_ids);

            $this->resetValidasiKaruJikaSudahPending($resumeAsal->id_pendaftaran);

            return $resumeKoreksi;
        });
    }

    private function pastikanBelumLockedAtauDimusnahkan(int $idPendaftaran): void
    {
        $statusBlockchain = DB::table('rekam_medis_blockchains')
            ->where('id_pendaftaran', $idPendaftaran)
            ->whereNull('deleted_at')
            ->value('status_blockchain');

        if (in_array($statusBlockchain, ['finalized', 'destroyed'], true)) {
            throw new RuntimeException('Resume Medis tidak dapat dikoreksi karena dokumen sudah final atau sudah dimusnahkan.');
        }
    }

    private function resetValidasiKaruJikaSudahPending(int $idPendaftaran): void
    {
        $statusBlockchain = DB::table('rekam_medis_blockchains')
            ->where('id_pendaftaran', $idPendaftaran)
            ->whereNull('deleted_at')
            ->value('status_blockchain');

        if ($statusBlockchain !== 'pending_krm') {
            return;
        }

        DB::table('rekam_medis_blockchains')
            ->where('id_pendaftaran', $idPendaftaran)
            ->whereNull('deleted_at')
            ->update([
                'status_blockchain' => 'active',
                'wallet_karu' => null,
                'tx_hash_karu' => null,
                'verified_at_karu' => null,
                'updated_at' => now(),
            ]);
    }

    private function buildDiagnosisPayload(array $diagnosisIds): array
    {
        return Diagnosis::whereIn('id_diagnosis', $diagnosisIds)
            ->orderBy('kode')
            ->get()
            ->map(fn (Diagnosis $diagnosis) => [
                'kode' => $diagnosis->kode,
                'nama' => $diagnosis->nama_diagnosis,
            ])
            ->toArray();
    }

    private function buildTindakanPayload(array $tindakanIds): array
    {
        return Tindakan::whereIn('id_tindakan', $tindakanIds)
            ->orderBy('kode')
            ->get()
            ->map(fn (Tindakan $tindakan) => [
                'kode' => $tindakan->kode,
                'nama' => $tindakan->nama_tindakan,
            ])
            ->toArray();
    }

    private function ensureDpjpCanAccessPendaftaran(Pendaftaran $pendaftaran, int $idDpjp): void
    {
        if ((int) $pendaftaran->id_dpjp !== $idDpjp) {
            throw new RuntimeException('Akses ditolak. Anda bukan DPJP untuk pasien ini.');
        }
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
                throw new RuntimeException('Wallet address tidak sesuai dengan akun DPJP.');
            }
        }
    }
}