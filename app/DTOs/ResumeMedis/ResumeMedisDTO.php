<?php

namespace App\DTOs\ResumeMedis;

use App\Models\ResumeMedis;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ResumeMedisDTO
{
    public function __construct(
        public readonly int $id_pendaftaran,

        // DPJP yang sedang mengelola Resume Medis
        public readonly int $id_dpjp,

        // Data Resume Medis
        public readonly ?string $indikasi_dirawat = null,
        public readonly ?string $diagnosa_masuk = null,
        public readonly ?string $ringkasan_riwayat_penyakit = null,
        public readonly ?string $pemeriksaan_fisik = null,
        public readonly ?string $lab_usg_ekg_ctg = null,
        public readonly ?string $alergi = null,
        public readonly ?string $diet = null,
        public readonly ?string $instruksi_edukasi = null,
        public readonly ?string $terapi_selama_dirawat = null,
        public readonly ?string $cara_pulang = null,

        // Relasi diagnosis dan tindakan
        public readonly array $diagnosis_ids = [],
        public readonly array $tindakan_ids = [],

        // Penanda koreksi Resume Medis
        public readonly bool $is_koreksi = false,
        public readonly ?int $resume_id_asal = null,
    ) {}

    /**
     * Membentuk DTO untuk Resume Medis awal.
     *
     * Versi dan is_active tidak berasal dari request.
     * Nilai tersebut ditentukan oleh ResumeMedisService.
     */
    public static function fromRequest(
        Request $request
    ): self {
        $validated =
            self::validatedData(
                $request
            );

        $pendaftaran =
            $request->route(
                'pendaftaran'
            );

        $idPendaftaran =
            $request->input(
                'id_pendaftaran'
            )
            ?? $pendaftaran?->id_pendaftaran;

        if (empty($idPendaftaran)) {
            throw new InvalidArgumentException(
                'ID pendaftaran tidak ditemukan.'
            );
        }

        $idDpjp =
            $request->user()?->getKey();

        if (empty($idDpjp)) {
            throw new InvalidArgumentException(
                'ID DPJP tidak ditemukan.'
            );
        }

        return new self(
            id_pendaftaran:
                (int) $idPendaftaran,

            id_dpjp:
                (int) $idDpjp,

            indikasi_dirawat:
                data_get(
                    $validated,
                    'indikasi_dirawat'
                ),

            diagnosa_masuk:
                data_get(
                    $validated,
                    'diagnosa_masuk'
                ),

            ringkasan_riwayat_penyakit:
                data_get(
                    $validated,
                    'ringkasan_riwayat_penyakit'
                ),

            pemeriksaan_fisik:
                data_get(
                    $validated,
                    'pemeriksaan_fisik'
                ),

            lab_usg_ekg_ctg:
                data_get(
                    $validated,
                    'lab_usg_ekg_ctg'
                ),

            alergi:
                data_get(
                    $validated,
                    'alergi'
                ),

            diet:
                data_get(
                    $validated,
                    'diet'
                ),

            instruksi_edukasi:
                data_get(
                    $validated,
                    'instruksi_edukasi'
                ),

            terapi_selama_dirawat:
                data_get(
                    $validated,
                    'terapi_selama_dirawat'
                ),

            cara_pulang:
                data_get(
                    $validated,
                    'cara_pulang'
                ),

            diagnosis_ids:
                data_get(
                    $validated,
                    'diagnosis_ids',
                    []
                ),

            tindakan_ids:
                data_get(
                    $validated,
                    'tindakan_ids',
                    []
                ),

            is_koreksi:
                false,

            resume_id_asal:
                null,
        );
    }

    /**
     * Membentuk DTO untuk koreksi Resume Medis.
     *
     * Resume asal berasal dari route/model binding,
     * bukan dari input client.
     */
    public static function fromKoreksiRequest(
        Request $request,
        ResumeMedis $resumeAsal
    ): self {
        $validated =
            self::validatedData(
                $request
            );

        $idDpjp =
            $request->user()?->getKey();

        if (empty($idDpjp)) {
            throw new InvalidArgumentException(
                'ID DPJP tidak ditemukan.'
            );
        }

        return new self(
            id_pendaftaran:
                (int) $resumeAsal
                    ->id_pendaftaran,

            id_dpjp:
                (int) $idDpjp,

            indikasi_dirawat:
                data_get(
                    $validated,
                    'indikasi_dirawat'
                ),

            diagnosa_masuk:
                data_get(
                    $validated,
                    'diagnosa_masuk'
                ),

            ringkasan_riwayat_penyakit:
                data_get(
                    $validated,
                    'ringkasan_riwayat_penyakit'
                ),

            pemeriksaan_fisik:
                data_get(
                    $validated,
                    'pemeriksaan_fisik'
                ),

            lab_usg_ekg_ctg:
                data_get(
                    $validated,
                    'lab_usg_ekg_ctg'
                ),

            alergi:
                data_get(
                    $validated,
                    'alergi'
                ),

            diet:
                data_get(
                    $validated,
                    'diet'
                ),

            instruksi_edukasi:
                data_get(
                    $validated,
                    'instruksi_edukasi'
                ),

            terapi_selama_dirawat:
                data_get(
                    $validated,
                    'terapi_selama_dirawat'
                ),

            cara_pulang:
                data_get(
                    $validated,
                    'cara_pulang'
                ),

            diagnosis_ids:
                data_get(
                    $validated,
                    'diagnosis_ids',
                    []
                ),

            tindakan_ids:
                data_get(
                    $validated,
                    'tindakan_ids',
                    []
                ),

            is_koreksi:
                true,

            resume_id_asal:
                (int) $resumeAsal
                    ->id_resume,
        );
    }

    public function toArray(): array
    {
        return [
            'id_pendaftaran' =>
                $this->id_pendaftaran,

            'id_dpjp' =>
                $this->id_dpjp,

            'indikasi_dirawat' =>
                $this->indikasi_dirawat,

            'diagnosa_masuk' =>
                $this->diagnosa_masuk,

            'ringkasan_riwayat_penyakit' =>
                $this->ringkasan_riwayat_penyakit,

            'pemeriksaan_fisik' =>
                $this->pemeriksaan_fisik,

            'lab_usg_ekg_ctg' =>
                $this->lab_usg_ekg_ctg,

            'alergi' =>
                $this->alergi,

            'diet' =>
                $this->diet,

            'instruksi_edukasi' =>
                $this->instruksi_edukasi,

            'terapi_selama_dirawat' =>
                $this->terapi_selama_dirawat,

            'cara_pulang' =>
                $this->cara_pulang,

            'diagnosis_ids' =>
                $this->diagnosis_ids,

            'tindakan_ids' =>
                $this->tindakan_ids,

            'is_koreksi' =>
                $this->is_koreksi,

            'resume_id_asal' =>
                $this->resume_id_asal,
        ];
    }

    private static function validatedData(
        Request $request
    ): array {
        if (
            method_exists(
                $request,
                'validated'
            )
        ) {
            return $request->validated();
        }

        return $request->all();
    }
}