<?php

namespace App\Services\Kelas;

use App\Models\Kelas;
use App\DTOs\Kelas\KelasDTO;
use Illuminate\Pagination\LengthAwarePaginator;

class KelasService
{
    /**
     * Mengambil semua data kelas dengan pagination.
     */
    public function getAllPaginated(int $perPage = 10): LengthAwarePaginator
    {
        return Kelas::latest('id_kelas')->paginate($perPage);
    }

    /**
     * Menyimpan data kelas baru ke database.
     */
    public function create(KelasDTO $dto): Kelas
    {
        return Kelas::create([
            'nama_kelas' => $dto->nama_kelas,
        ]);
    }

    /**
     * Memperbarui data kelas yang sudah ada.
     */
    public function update(Kelas $kelas, KelasDTO $dto): bool
    {
        return $kelas->update([
            'nama_kelas' => $dto->nama_kelas,
        ]);
    }

    /**
     * Menghapus data kelas (Soft Delete).
     */
    public function delete(Kelas $kelas): bool
    {
        return $kelas->delete();
    }
}