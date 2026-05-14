<?php

namespace App\Services\Cppt;

use App\Models\Cppt;
use App\Models\Pendaftaran;
use App\DTOs\Cppt\CpptDTO;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class CpptService
{
    // --- FUNGSI UNTUK PERAWAT ---
    public function getActivePatients(int $perPage = 10, ?string $search = null): LengthAwarePaginator
    {
        $query = Pendaftaran::with(['pasien', 'kasur.ruangan', 'dpjp'])
            ->where('status_perawatan', 'Dirawat')
            ->orderBy('tanggal_masuk', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_registrasi', 'like', "%{$search}%")
                  ->orWhereHas('pasien', function ($pq) use ($search) {
                      $pq->where('nama_lengkap', 'like', "%{$search}%")
                         ->orWhere('no_rm', 'like', "%{$search}%");
                  });
            });
        }

        return $query->paginate($perPage);
    }

    // --- FUNGSI BARU UNTUK DOKTER DPJP ---
    public function getPatientsForDpjp(int $idDpjp, int $perPage = 10, ?string $search = null): LengthAwarePaginator
    {
        $query = Pendaftaran::with(['pasien', 'kasur.ruangan'])
            ->where('id_dpjp', $idDpjp) // Filter khusus pasien milik Dokter ini
            ->where('status_perawatan', 'Dirawat')
            ->orderBy('tanggal_masuk', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_registrasi', 'like', "%{$search}%")
                  ->orWhereHas('pasien', function ($pq) use ($search) {
                      $pq->where('nama_lengkap', 'like', "%{$search}%")
                         ->orWhere('no_rm', 'like', "%{$search}%");
                  });
            });
        }

        return $query->paginate($perPage);
    }

    // --- FUNGSI GLOBAL (DIGUNAKAN BERSAMA) ---
    public function getHistoryByPendaftaran(int $idPendaftaran)
    {
        return Cppt::with(['pembuat', 'verifikator'])
            ->where('id_pendaftaran', $idPendaftaran)
            ->orderBy('waktu_catatan', 'desc')
            ->get();
    }

    public function create(CpptDTO $dto): Cppt
    {
        return Cppt::create([
            'id_pendaftaran' => $dto->id_pendaftaran,
            'id_user' => $dto->id_user,
            'waktu_catatan' => $dto->waktu_catatan,
            'subjektif' => $dto->subjektif,
            'objektif' => $dto->objektif,
            'asesmen' => $dto->asesmen,
            'plan' => $dto->plan,
            'instruksi' => $dto->instruksi,
        ]);
    }

    public function update(int $id, CpptDTO $dto): Cppt
    {
        $cppt = Cppt::findOrFail($id);
        
        $cppt->update([
            'waktu_catatan' => $dto->waktu_catatan,
            'subjektif' => $dto->subjektif,
            'objektif' => $dto->objektif,
            'asesmen' => $dto->asesmen,
            'plan' => $dto->plan,
            'instruksi' => $dto->instruksi,
        ]);

        return $cppt;
    }

    // --- FUNGSI BARU UNTUK VERIFIKASI ---
    public function verify(int $idCppt, int $idVerifikator): bool
    {
        $cppt = Cppt::findOrFail($idCppt);
        
        // Cek jika sudah diverifikasi agar tidak diverifikasi dua kali
        if ($cppt->verified_by !== null) {
            return false; 
        }

        return $cppt->update([
            'verified_by' => $idVerifikator,
            'verified_at' => Carbon::now(),
        ]);
    }
}