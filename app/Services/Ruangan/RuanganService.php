<?php

namespace App\Services\Ruangan;

use App\Models\Ruangan;
use App\Models\Kelas;
use Illuminate\Database\Eloquent\Collection;
use App\DTOs\Ruangan\RuanganDTO;
use Illuminate\Pagination\LengthAwarePaginator;

class RuanganService
{
    /**
     * Mengambil semua data ruangan dengan relasi kelas, ber-pagination.
     */
    public function getAllPaginated(
        int $perPage = 10,
        ?string $search = null,
        ?int $kelasId = null
    ): LengthAwarePaginator {
        return Ruangan::query()
            ->with('kelas')
            ->when($search, function ($query, $search) {
                $query->where('nama_ruangan', 'like', "%{$search}%");
            })
            ->when($kelasId, function ($query, $kelasId) {
                $query->where('id_kelas', $kelasId);
            })
            ->latest('id_ruangan')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getKelasOptions(): Collection
    {
        return Kelas::query()
            ->orderBy('nama_kelas')
            ->get([
                'id_kelas',
                'nama_kelas',
            ]);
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