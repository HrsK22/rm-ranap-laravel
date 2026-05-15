<?php

namespace App\Services\Verifikasi;

use App\Models\Pendaftaran;
use App\Models\RekamMedisBlockchain;
use App\DTOs\Verifikasi\VerifikasiRekamMedisDTO;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;

class VerifikasiRekamMedisService
{
    // Mengambil daftar pasien untuk di-index
    public function getPaginatedList(int $perPage = 10, ?string $search = null): LengthAwarePaginator
    {
        $query = Pendaftaran::with(['pasien', 'dpjp', 'rekamMedisBlockchain'])
            ->where('status_perawatan', 'Pulang')
            ->has('resumeMedis')
            ->orderBy('tanggal_keluar', 'desc');

        if ($search) {
            $query->where('no_registrasi', 'like', "%{$search}%")
                  ->orWhereHas('pasien', function ($pq) use ($search) {
                      $pq->where('nama_lengkap', 'like', "%{$search}%");
                  });
        }

        return $query->paginate($perPage);
    }

    // Merakit array payload lengkap untuk dikirim ke IPFS Pinata
    public function generateIpfsPayload(Pendaftaran $pendaftaran): array
    {
        $pendaftaran->load(['pasien', 'dpjp', 'kasur.ruangan', 'cppts', 'resumeMedis.diagnosis', 'resumeMedis.tindakan']);

        return [
            'identitas_pasien' => [
                'no_rm' => $pendaftaran->pasien->no_rm,
                'nik' => $pendaftaran->pasien->nik,
                'nama_lengkap' => $pendaftaran->pasien->nama_lengkap,
                'jenis_kelamin' => $pendaftaran->pasien->jenis_kelamin,
                'tanggal_lahir' => $pendaftaran->pasien->tanggal_lahir->toDateString(),
            ],
            'informasi_pendaftaran' => [
                'no_registrasi' => $pendaftaran->no_registrasi,
                'tanggal_masuk' => $pendaftaran->tanggal_masuk->toIso8601String(),
                'tanggal_keluar' => $pendaftaran->tanggal_keluar->toIso8601String(),
                'dpjp' => $pendaftaran->dpjp->nama_lengkap,
                'ruangan' => $pendaftaran->kasur->ruangan->nama_ruangan . ' - Bed ' . $pendaftaran->kasur->nomor_kasur,
            ],
            'cppt' => $pendaftaran->cppts->map(function($cppt) {
                return [
                    'waktu' => $cppt->waktu_catatan->toIso8601String(),
                    'subjektif' => $cppt->subjektif,
                    'objektif' => $cppt->objektif,
                    'asesmen' => $cppt->asesmen,
                    'plan' => $cppt->plan,
                    'instruksi' => $cppt->instruksi,
                ];
            })->toArray(),
            'resume_medis' => [
                'indikasi_dirawat' => $pendaftaran->resumeMedis->indikasi_dirawat,
                'diagnosa_masuk' => $pendaftaran->resumeMedis->diagnosa_masuk,
                'pemeriksaan_fisik' => $pendaftaran->resumeMedis->pemeriksaan_fisik,
                'terapi_selama_dirawat' => $pendaftaran->resumeMedis->terapi_selama_dirawat,
                'cara_pulang' => $pendaftaran->resumeMedis->cara_pulang,
                'diagnosis_akhir' => $pendaftaran->resumeMedis->diagnosis->map(fn($d) => ['kode' => $d->kode, 'nama' => $d->nama_diagnosis])->toArray(),
                'tindakan_medis' => $pendaftaran->resumeMedis->tindakan->map(fn($t) => ['kode' => $t->kode, 'nama' => $t->nama_tindakan])->toArray(),
            ]
        ];
    }

    // Menyimpan hasil transaksi Blockchain ke database MySQL
    public function storeBlockchainData(VerifikasiRekamMedisDTO $dto): RekamMedisBlockchain
    {
        $rmb = RekamMedisBlockchain::firstOrNew(['id_pendaftaran' => $dto->id_pendaftaran]);

        if ($dto->tahap === 'karu') {
            $rmb->cid_ipfs = $dto->cid_ipfs;
            $rmb->wallet_karu = $dto->wallet;
            $rmb->tx_hash_karu = $dto->tx_hash;
            $rmb->verified_at_karu = Carbon::now();
        } else if ($dto->tahap === 'krm') {
            $rmb->wallet_krm = $dto->wallet;
            $rmb->tx_hash_krm = $dto->tx_hash;
            $rmb->verified_at_krm = Carbon::now();
        }

        $rmb->save();

        return $rmb;
    }
}