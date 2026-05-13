<?php

namespace App\Services\Ruangan;

use App\Models\Ruangan;
use App\DTOs\Ruangan\RuanganDTO;
use Illuminate\Pagination\LengthAwarePaginator;

class RuanganService
{
    /**
     * Mengambil semua data ruangan dengan relasi kelas, ber-pagination.
     */
    public function getAllPaginated(int $perPage = 10): LengthAwarePaginator
    {
        // Eager loading relasi 'kelas' agar tidak terjadi N+1 Query Problem
        return Ruangan::with('kelas')->latest('id_ruangan')->paginate($perPage);
    }

    public function create(RuanganDTO $dto): Ruangan
    {
        return Ruangan::create([
            'nama_ruangan' => $dto->nama_ruangan,
            'id_kelas' => $dto->id_kelas,
        ]);
    }

    public function update(Ruangan $ruangan, RuanganDTO $dto): bool
    {
        return $ruangan->update([
            'nama_ruangan' => $dto->nama_ruangan,
            'id_kelas' => $dto->id_kelas,
        ]);
    }

    public function delete(Ruangan $ruangan): bool
    {
        return $ruangan->delete();
    }
}