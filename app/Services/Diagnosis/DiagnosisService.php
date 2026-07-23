<?php

namespace App\Services\Diagnosis;

use App\Models\Diagnosis;
use App\DTOs\Diagnosis\DiagnosisDTO;
use Illuminate\Pagination\LengthAwarePaginator;

class DiagnosisService
{
    public function getAllPaginated(
        int $perPage = 10,
        ?string $search = null
    ): LengthAwarePaginator {
        return Diagnosis::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('kode', 'like', "%{$search}%")
                        ->orWhere('nama_diagnosis', 'like', "%{$search}%");
                });
            })
            ->orderBy('kode', 'asc')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(DiagnosisDTO $dto): Diagnosis
    {
        return Diagnosis::create([
            'kode' => $dto->kode,
            'nama_diagnosis' => $dto->nama_diagnosis,
        ]);
    }

    public function update(Diagnosis $diagnosis, DiagnosisDTO $dto): bool
    {
        return $diagnosis->update([
            'kode' => $dto->kode,
            'nama_diagnosis' => $dto->nama_diagnosis,
        ]);
    }

    public function delete(Diagnosis $diagnosis): bool
    {
        return $diagnosis->delete();
    }
}