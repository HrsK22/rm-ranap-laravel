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
use App\Services\Verifikasi\VerifikasiRekamMedisService;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ResumeMedisService
{
    public function __construct(
        private readonly IpfsService $ipfsService,
        private readonly VerifikasiRekamMedisService $verifikasiService
    ) {}

    /**
     * Mengambil daftar pasien yang dapat dibuatkan Resume Medis oleh DPJP.
     */
    public function getPatientsForResume(
        int $idDpjp,
        int $perPage = 10,
        ?string $search = null
    ): LengthAwarePaginator {
        $query = Pendaftaran::with(['pasien', 'kasur.ruangan', 'cppts'])
            ->where('id_dpjp', $idDpjp)
            ->where('status_perawatan', 'Dirawat')
            ->doesntHave('resumeMedis')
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

    /**
     * Menyiapkan data untuk halaman create Resume Medis.
     */
    public function getCreateData(Pendaftaran $pendaftaran, int $idDpjp): array
    {
        $this->ensureCanCreateResume($pendaftaran, $idDpjp);

        $pendaftaran->load([
            'pasien',
            'kasur.ruangan',
            'cppts.pembuat',
            'cppts.verifikator',
        ]);

        return [
            'pendaftaran' => $pendaftaran,
            'diagnoses' => Diagnosis::orderBy('kode')->get(),
            'tindakans' => Tindakan::orderBy('kode')->get(),
        ];
    }

    /**
     * Membuat Resume Medis, generate payload, upload ke IPFS, lalu simpan ke MySQL.
     *
     * Catatan:
     * - Pada tahap ini pasien belum diubah menjadi Pulang.
     * - Kasur juga belum dikosongkan.
     * - Status Pulang dan kasur Tersedia baru diproses setelah submitResume()
     *   berhasil dicatat melalui storeBlockchainData().
     */
    public function createWithIpfs(ResumeMedisDTO $dto): ResumeMedis
    {
        if ($dto->verified_by_dpjp === null) {
            throw new RuntimeException('DPJP pembuat Resume Medis tidak ditemukan.');
        }

        $pendaftaran = Pendaftaran::with([
            'pasien',
            'dpjp',
            'kasur.ruangan',
            'cppts',
            'resumeMedis',
        ])->findOrFail($dto->id_pendaftaran);

        $this->ensureCanCreateResume($pendaftaran, $dto->verified_by_dpjp);

        $this->ensureWalletMatchesUser(
            idUser: $dto->verified_by_dpjp,
            walletAddress: $dto->wallet_address_dpjp,
            required: false
        );

        $diagnosisPayload = $this->buildDiagnosisPayload($dto->diagnosis_ids);
        $tindakanPayload = $this->buildTindakanPayload($dto->tindakan_ids);

        $payload = $this->verifikasiService->generateResumeIpfs(
            pendaftaran: $pendaftaran,
            resumeData: $this->toResumePayloadData($dto),
            diagnosis: $diagnosisPayload,
            tindakan: $tindakanPayload,
            walletAddressDpjp: $dto->wallet_address_dpjp
        );

        $cid = $this->ipfsService->uploadJson(
            $payload,
            'RESUME_' . $pendaftaran->no_registrasi . '_' . now()->format('YmdHis')
        );

        $dtoWithCid = $this->withCid($dto, $cid);

        return $this->create($dtoWithCid);
    }

    /**
     * Menyimpan hasil transaksi submitResume() dari smart contract ke MySQL.
     *
     * Setelah transaksi blockchain berhasil:
     * - tx_hash disimpan ke resume_mediss.
     * - status pasien diubah menjadi Pulang.
     * - tanggal_keluar diisi.
     * - kasur dikosongkan menjadi Tersedia.
     */
    public function storeBlockchainData(
        Pendaftaran $pendaftaran,
        ResumeMedis $resume,
        int $idDpjp,
        string $walletAddressDpjp,
        string $txHash
    ): ResumeMedis {
        if ((int) $pendaftaran->id_dpjp !== $idDpjp) {
            throw new RuntimeException('Akses ditolak. Anda bukan DPJP untuk pasien ini.');
        }

        if ((int) $resume->id_pendaftaran !== (int) $pendaftaran->id_pendaftaran) {
            throw new RuntimeException('Data Resume Medis tidak sesuai dengan pendaftaran.');
        }

        if (empty($resume->cid_ipfs)) {
            throw new RuntimeException('Resume Medis belum memiliki CID IPFS.');
        }

        if (! empty($resume->tx_hash)) {
            throw new RuntimeException('Transaksi blockchain Resume Medis sudah tercatat.');
        }

        $this->ensureWalletMatchesUser(
            idUser: $idDpjp,
            walletAddress: $walletAddressDpjp,
            required: true
        );

        return DB::transaction(function () use (
            $pendaftaran,
            $resume,
            $walletAddressDpjp,
            $txHash
        ) {
            $now = Carbon::now();

            $resume->update([
                'wallet_address_dpjp' => $walletAddressDpjp,
                'tx_hash' => $txHash,
            ]);

            $pendaftaran->update([
                'status_perawatan' => 'Pulang',
                'tanggal_keluar' => $now,
            ]);

            if ($pendaftaran->id_kasur) {
                Kasur::where('id_kasur', $pendaftaran->id_kasur)->update([
                    'status' => 'Tersedia',
                ]);
            }

            return $resume->refresh();
        });
    }

    /**
     * Validasi aturan bisnis sebelum Resume Medis dibuat.
     */
    private function ensureCanCreateResume(Pendaftaran $pendaftaran, int $idDpjp): void
    {
        if ((int) $pendaftaran->id_dpjp !== $idDpjp) {
            throw new RuntimeException('Akses ditolak. Anda bukan DPJP untuk pasien ini.');
        }

        if ($pendaftaran->resumeMedis()->exists()) {
            throw new RuntimeException('Resume Medis untuk pasien ini sudah dibuat.');
        }

        if (! $pendaftaran->cppts()->exists()) {
            throw new RuntimeException('Resume Medis belum dapat dibuat karena pasien belum memiliki CPPT.');
        }

        if ($pendaftaran->cppts()->whereNull('cid_ipfs')->exists()) {
            throw new RuntimeException('Masih terdapat CPPT yang belum memiliki CID IPFS.');
        }

        if ($pendaftaran->cppts()->whereNull('tx_hash')->exists()) {
            throw new RuntimeException('Masih terdapat CPPT yang belum tercatat di blockchain oleh Perawat.');
        }

        if ($pendaftaran->cppts()->whereNull('blockchain_cppt_index')->exists()) {
            throw new RuntimeException('Masih terdapat CPPT yang belum memiliki index blockchain.');
        }

        if (
            $pendaftaran->cppts()
                ->where(function ($query) {
                    $query->where('is_verified_dpjp', false)
                        ->orWhereNull('verified_by')
                        ->orWhereNull('verified_at')
                        ->orWhereNull('wallet_address_dpjp')
                        ->orWhereNull('tx_hash_verif_dpjp');
                })
                ->exists()
        ) {
            throw new RuntimeException('Masih terdapat CPPT yang belum diverifikasi DPJP.');
        }
    }

    /**
     * Simpan data Resume Medis ke database.
     *
     * Catatan:
     * - Tidak mengubah status pasien menjadi Pulang di sini.
     * - Tidak mengosongkan kasur di sini.
     */
    private function create(ResumeMedisDTO $dto): ResumeMedis
    {
        return DB::transaction(function () use ($dto) {
            $now = Carbon::now();

            $resume = ResumeMedis::create([
                'id_pendaftaran' => $dto->id_pendaftaran,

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

                'verified_by_dpjp' => $dto->verified_by_dpjp,
                'verified_at_dpjp' => $now,

                'cid_ipfs' => $dto->cid_ipfs,
                'tx_hash' => $dto->tx_hash,
                'wallet_address_dpjp' => $dto->wallet_address_dpjp,
            ]);

            $resume->diagnosis()->sync($dto->diagnosis_ids);
            $resume->tindakan()->sync($dto->tindakan_ids);

            return $resume;
        });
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

    private function toResumePayloadData(ResumeMedisDTO $dto): array
    {
        return [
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
        ];
    }

    private function withCid(ResumeMedisDTO $dto, string $cid): ResumeMedisDTO
    {
        return new ResumeMedisDTO(
            id_pendaftaran: $dto->id_pendaftaran,
            indikasi_dirawat: $dto->indikasi_dirawat,
            diagnosa_masuk: $dto->diagnosa_masuk,
            ringkasan_riwayat_penyakit: $dto->ringkasan_riwayat_penyakit,
            pemeriksaan_fisik: $dto->pemeriksaan_fisik,
            lab_usg_ekg_ctg: $dto->lab_usg_ekg_ctg,
            alergi: $dto->alergi,
            diet: $dto->diet,
            instruksi_edukasi: $dto->instruksi_edukasi,
            terapi_selama_dirawat: $dto->terapi_selama_dirawat,
            cara_pulang: $dto->cara_pulang,
            diagnosis_ids: $dto->diagnosis_ids,
            tindakan_ids: $dto->tindakan_ids,
            verified_by_dpjp: $dto->verified_by_dpjp,
            cid_ipfs: $cid,
            tx_hash: $dto->tx_hash,
            wallet_address_dpjp: $dto->wallet_address_dpjp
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
                throw new RuntimeException('Wallet address tidak sesuai dengan akun DPJP.');
            }
        }
    }
}