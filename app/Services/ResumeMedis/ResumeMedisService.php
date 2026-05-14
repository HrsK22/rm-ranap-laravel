<?php

namespace App\Services\ResumeMedis;

use App\Models\ResumeMedis;
use App\Models\Pendaftaran;
use App\Models\Kasur;
use App\DTOs\ResumeMedis\ResumeMedisDTO;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ResumeMedisService
{
    public function create(ResumeMedisDTO $dto): ResumeMedis
    {
        return DB::transaction(function () use ($dto) {
            $now = Carbon::now();

            // 1. Simpan Data Resume Medis Utama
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
                
                // DPJP Otomatis Terverifikasi Saat Menyimpan
                'verified_by_dpjp' => Auth::id(),
                'verified_at_dpjp' => $now,
            ]);

            // 2. Simpan Data Pivot Diagnosis (Sync)
            if (!empty($dto->diagnosis_ids)) {
                $resume->diagnosis()->sync($dto->diagnosis_ids);
            }

            // 3. Simpan Data Pivot Tindakan (Sync)
            if (!empty($dto->tindakan_ids)) {
                $resume->tindakan()->sync($dto->tindakan_ids);
            }

            // 4. Update Status Pasien Menjadi Pulang (Berdasarkan Activity Diagram)
            $pendaftaran = Pendaftaran::findOrFail($dto->id_pendaftaran);
            $pendaftaran->update([
                'status_perawatan' => 'Pulang',
                'tanggal_keluar' => $now,
            ]);

            // 5. Kosongkan Kasur
            Kasur::where('id_kasur', $pendaftaran->id_kasur)->update([
                'status' => 'Tersedia'
            ]);

            return $resume;
        });
    }
}