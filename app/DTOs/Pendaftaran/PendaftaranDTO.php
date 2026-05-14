<?php

namespace App\DTOs\Pendaftaran;

use Illuminate\Http\Request;

class PendaftaranDTO
{
    public function __construct(
        public readonly int $id_pasien,
        public readonly int $id_kasur,
        public readonly int $id_dpjp,
        public readonly string $tanggal_masuk,
        public readonly ?string $status_perawatan = null
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            id_pasien: $request->validated('id_pasien'),
            id_kasur: $request->validated('id_kasur'),
            id_dpjp: $request->validated('id_dpjp'),
            tanggal_masuk: $request->validated('tanggal_masuk'),
            status_perawatan: $request->validated('status_perawatan')
        );
    }
}