<?php

namespace App\Services\Diagnosis;

use App\Models\Diagnosis;
use App\DTOs\Diagnosis\DiagnosisDTO;
use Illuminate\Pagination\LengthAwarePaginator;

class DiagnosisService
{
    public function getAllPaginated(int $perPage = 10): LengthAwarePaginator
    {
        // Mengurutkan berdasarkan kode ICD secara alfabetis (A-Z)
        return Diagnosis::orderBy('kode', 'asc')->paginate($perPage);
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