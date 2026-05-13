<?php

namespace App\Services\Pasien;

use App\Models\Pasien;
use App\DTOs\Pasien\PasienDTO;
use Illuminate\Pagination\LengthAwarePaginator;

class PasienService
{
    /**
     * Men-generate No RM secara otomatis (Contoh: RM-000001)
     */
    private function generateNoRM(): string
    {
        $lastPasien = Pasien::orderBy('id_pasien', 'desc')->first();
        
        if (!$lastPasien) {
            return 'RM-000001'; // Data pertama
        }

        // Mengambil angka dari RM terakhir (menghapus prefix 'RM-')
        $lastNumber = (int) str_replace('RM-', '', $lastPasien->no_rm);
        $nextNumber = $lastNumber + 1;

        // Memformat kembali dengan padding 0 di kiri
        return 'RM-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    public function getAllPaginated(?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
       $query = Pasien::latest('id_pasien');

        // Jika ada input pencarian, terapkan filter
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('no_rm', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('nama_lengkap', 'like', "%{$search}%");
            });
        }

        // withQueryString() berguna agar saat pindah page 2, parameter ?search tetap terbawa
        return $query->paginate($perPage)->withQueryString();
    }

    public function create(PasienDTO $dto): Pasien
    {
        return Pasien::create([
            'no_rm' => $this->generateNoRM(), // Generate otomatis saat create
            'nik' => $dto->nik,
            'nama_lengkap' => $dto->nama_lengkap,
            'jenis_kelamin' => $dto->jenis_kelamin,
            'tanggal_lahir' => $dto->tanggal_lahir,
            'agama' => $dto->agama,
            'alamat' => $dto->alamat,
            'no_telepon' => $dto->no_telepon,
        ]);
    }

    public function update(Pasien $pasien, PasienDTO $dto): bool
    {
        // no_rm sengaja tidak diikutkan agar tidak bisa diubah (Immutable)
        return $pasien->update([
            'nik' => $dto->nik,
            'nama_lengkap' => $dto->nama_lengkap,
            'jenis_kelamin' => $dto->jenis_kelamin,
            'tanggal_lahir' => $dto->tanggal_lahir,
            'agama' => $dto->agama,
            'alamat' => $dto->alamat,
            'no_telepon' => $dto->no_telepon,
        ]);
    }

    public function delete(Pasien $pasien): bool
    {
        return $pasien->delete();
    }
}