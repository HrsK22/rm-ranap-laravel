<?php

namespace App\Services\Kasur;

use App\Models\Kasur;
use App\DTOs\Kasur\KasurDTO;
use Illuminate\Pagination\LengthAwarePaginator;

class KasurService
{
    /**
     * Mengambil semua data kasur dengan relasi bertingkat (Kasur -> Ruangan -> Kelas).
     */
    public function getAllPaginated(int $perPage = 10): LengthAwarePaginator
    {
        // Eager loading nested untuk mencegah N+1 Query (Memuat Ruangan sekaligus Kelasnya)
        return Kasur::with('ruangan.kelas')->latest('id_kasur')->paginate($perPage);
    }

    public function create(KasurDTO $dto): Kasur
    {
        return Kasur::create([
            'nomor_kasur' => $dto->nomor_kasur,
            'id_ruangan' => $dto->id_ruangan,
            'status' => $dto->status,
        ]);
    }

    public function update(Kasur $kasur, KasurDTO $dto): bool
    {
        return $kasur->update([
            'nomor_kasur' => $dto->nomor_kasur,
            'id_ruangan' => $dto->id_ruangan,
            'status' => $dto->status,
        ]);
    }

    public function delete(Kasur $kasur): bool
    {
        return $kasur->delete();
    }
}