<?php

namespace App\Services\Pendaftaran;

use App\Models\Pendaftaran;
use App\Models\Kasur;
use App\DTOs\Pendaftaran\PendaftaranDTO;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;

class PendaftaranService
{
    public function getPaginated(int $perPage = 10, ?string $search = null): LengthAwarePaginator
    {
        $query = Pendaftaran::with(['pasien', 'kasur.ruangan', 'dpjp'])->orderBy('created_at', 'desc');

        if ($search) {
            $query->where('no_registrasi', 'like', "%{$search}%")
                  ->orWhereHas('pasien', function ($q) use ($search) {
                      $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('no_rm', 'like', "%{$search}%");
                  });
        }

        return $query->paginate($perPage);
    }

    public function create(PendaftaranDTO $dto): Pendaftaran
    {
        return DB::transaction(function () use ($dto) {
            // Generate No Registrasi (Misal: REG-20260514-0001)
            $date = Carbon::now();
            $countToday = Pendaftaran::whereDate('created_at', $date->toDateString())->count();
            $noReg = 'REG-' . $date->format('Ymd') . '-' . str_pad($countToday + 1, 4, '0', STR_PAD_LEFT);

            $pendaftaran = Pendaftaran::create([
                'no_registrasi' => $noReg,
                'id_pasien' => $dto->id_pasien,
                'id_kasur' => $dto->id_kasur,
                'id_dpjp' => $dto->id_dpjp,
                'tanggal_masuk' => $dto->tanggal_masuk,
                'status_perawatan' => 'Dirawat',
            ]);

            // Update status kasur menjadi terisi
            Kasur::where('id_kasur', $dto->id_kasur)->update(['status' => 'Terisi']);

            return $pendaftaran;
        });
    }

    public function update(int $id, PendaftaranDTO $dto): Pendaftaran
    {
        return DB::transaction(function () use ($id, $dto) {
            $pendaftaran = Pendaftaran::findOrFail($id);

            // Logika perpindahan kasur
            if ($pendaftaran->id_kasur != $dto->id_kasur) {
                // Kasur lama dikosongkan
                Kasur::where('id_kasur', $pendaftaran->id_kasur)->update(['status' => 'Tersedia']);
                // Kasur baru diisi
                Kasur::where('id_kasur', $dto->id_kasur)->update(['status' => 'Terisi']);
            }

            $pendaftaran->update([
                'id_pasien' => $dto->id_pasien,
                'id_kasur' => $dto->id_kasur,
                'id_dpjp' => $dto->id_dpjp,
                'tanggal_masuk' => $dto->tanggal_masuk,
            ]);

            return $pendaftaran;
        });
    }

    public function cancelRegistration(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $pendaftaran = Pendaftaran::findOrFail($id);
            
            if ($pendaftaran->status_perawatan === 'Dirawat') {
                $pendaftaran->update(['status_perawatan' => 'Dibatalkan']);
                
                // Kosongkan kasur
                Kasur::where('id_kasur', $pendaftaran->id_kasur)->update(['status' => 'Tersedia']);
                return true;
            }
            
            return false;
        });
    }
}