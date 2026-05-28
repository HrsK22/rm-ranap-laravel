<?php

namespace App\DTOs\ResumeMedis;

use Illuminate\Http\Request;

class ResumeMedisDTO
{
    public function __construct(
        public readonly int $id_pendaftaran,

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

        // Data DPJP di MySQL
        public readonly ?int $verified_by_dpjp = null,

        // Data IPFS dan Blockchain
        public readonly ?string $cid_ipfs = null,
        public readonly ?string $tx_hash = null,
        public readonly ?string $wallet_address_dpjp = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            id_pendaftaran: $request->input('id_pendaftaran')
                ?? $request->route('pendaftaran')->id_pendaftaran,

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
            tindakan_ids: $request->validated('tindakan_ids') ?? [],

            verified_by_dpjp: $request->input('verified_by_dpjp'),

            cid_ipfs: $request->input('cid_ipfs'),
            tx_hash: $request->input('tx_hash'),
            wallet_address_dpjp: $request->input('wallet_address_dpjp'),
        );
    }
}