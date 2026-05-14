<?php

namespace App\DTOs\ResumeMedis;

use Illuminate\Http\Request;

class ResumeMedisDTO
{
    public function __construct(
        public readonly int $id_pendaftaran,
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
        public readonly array $diagnosis_ids = [],
        public readonly array $tindakan_ids = []
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            id_pendaftaran: $request->validated('id_pendaftaran') ?? $request->route('pendaftaran')->id_pendaftaran,
            indikasi_dirawat: $request->validated('indikasi_dirawat'),
            diagnosa_masuk: $request->validated('diagnosa_masuk'),
            ringkasan_riwayat_penyakit: $request->validated('ringkasan_riwayat_penyakit'),
            pemeriksaan_fisik: $request->validated('pemeriksaan_fisik'),
            lab_usg_ekg_ctg: $request->validated('lab_usg_ekg_ctg'),
            alergi: $request->validated('alergi'),
            diet: $request->validated('diet'),
            instruksi_edukasi: $request->validated('instruksi_edukasi'),
            terapi_selama_dirawat: $request->validated('terapi_selama_dirawat'),
            cara_pulang: $request->validated('cara_pulang'),
            diagnosis_ids: $request->validated('diagnosis_ids') ?? [],
            tindakan_ids: $request->validated('tindakan_ids') ?? []
        );
    }
}