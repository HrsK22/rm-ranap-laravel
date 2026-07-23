<?php

namespace App\Services\Kasur;

use App\Models\Kasur;
use App\Models\Kelas;
use App\DTOs\Kasur\KasurDTO;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\Ruangan;
use Illuminate\Database\Eloquent\Collection;

class KasurService
{
    /**
     * Mengambil semua data kasur dengan relasi bertingkat (Kasur -> Ruangan -> Kelas).
     */
    public function getAllPaginated(
        int $perPage = 10,
        ?string $search = null,
        ?int $kelasId = null,
        ?int $ruanganId = null,
        ?string $status = null
    ): LengthAwarePaginator {
        return Kasur::query()
            ->with('ruangan.kelas')
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nomor_kasur', 'like', "%{$search}%")
                        ->orWhereHas('ruangan', function ($query) use ($search) {
                            $query->where('nama_ruangan', 'like', "%{$search}%");
                        });
                });
            })
            ->when($kelasId, function ($query, $kelasId) {
                $query->whereHas('ruangan', function ($query) use ($kelasId) {
                    $query->where('id_kelas', $kelasId);
                });
            })
            ->when($ruanganId, function ($query, $ruanganId) {
                $query->where('id_ruangan', $ruanganId);
            })
            ->when($status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->latest('id_kasur')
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

    public function getRuanganOptions(): Collection
    {
        return Ruangan::query()
            ->with('kelas')
            ->orderBy('nama_ruangan')
            ->get([
                'id_ruangan',
                'id_kelas',
                'nama_ruangan',
            ]);
    }

    public function create(KasurDTO $dto): Kasur
    {
        return Kasur::create([
            'nomor_kasur' => $dto->nomor_kasur,
            'id_ruangan' => $dto->id_ruangan,
            'status' => 'Tersedia',
        ]);
    }

    public function update(Kasur $kasur, KasurDTO $dto): bool
    {
        return $kasur->update([
            'nomor_kasur' => $dto->nomor_kasur,
            'id_ruangan' => $dto->id_ruangan,
        ]);
    }

    public function delete(Kasur $kasur): bool
    {
        return $kasur->delete();
    }
}