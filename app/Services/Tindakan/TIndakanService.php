<?php

namespace App\Services\Tindakan;

use App\Models\Tindakan;
use App\DTOs\Tindakan\TindakanDTO;
use Illuminate\Pagination\LengthAwarePaginator;

class TindakanService
{
    public function getAllPaginated(int $perPage = 10): LengthAwarePaginator
    {
        // Mengurutkan berdasarkan kode ICD secara alfabetis
        return Tindakan::orderBy('kode', 'asc')->paginate($perPage);
    }

    public function create(TindakanDTO $dto): Tindakan
    {
        return Tindakan::create([
            'kode' => $dto->kode,
            'nama_tindakan' => $dto->nama_tindakan,
        ]);
    }

    public function update(Tindakan $tindakan, TindakanDTO $dto): bool
    {
        return $tindakan->update([
            'kode' => $dto->kode,
            'nama_tindakan' => $dto->nama_tindakan,
        ]);
    }

    public function delete(Tindakan $tindakan): bool
    {
        return $tindakan->delete();
    }
}