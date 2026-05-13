<?php

namespace App\DTOs\Pasien;

use Illuminate\Http\Request;

readonly class PasienDTO
{
    public function __construct(
        public string $nik,
        public string $nama_lengkap,
        public ?string $jenis_kelamin,
        public ?string $tanggal_lahir,
        public ?string $agama,
        public ?string $alamat,
        public ?string $no_telepon,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            nik: $request->validated('nik'),
            nama_lengkap: $request->validated('nama_lengkap'),
            jenis_kelamin: $request->validated('jenis_kelamin'),
            tanggal_lahir: $request->validated('tanggal_lahir'),
            agama: $request->validated('agama'),
            alamat: $request->validated('alamat'),
            no_telepon: $request->validated('no_telepon'),
        );
    }
}