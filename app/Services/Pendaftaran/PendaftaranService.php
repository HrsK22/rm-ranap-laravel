<?php

namespace App\Services\Pendaftaran;

use App\Models\Pendaftaran;
use App\Models\Kasur;
use App\DTOs\Pendaftaran\PendaftaranDTO;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class PendaftaranService
{
    public function getPaginated(
        int $perPage = 10,
        ?string $search = null,
        ?string $status = null
    ): LengthAwarePaginator {
        return Pendaftaran::query()
            ->with([
                'pasien',
                'kasur.ruangan',
                'dpjp',
            ])
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query
                        ->where('no_registrasi', 'like', "%{$search}%")
                        ->orWhereHas('pasien', function ($query) use ($search) {
                            $query
                                ->where('nama_lengkap', 'like', "%{$search}%")
                                ->orWhere('no_rm', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, function ($query, $status) {
                $query->where('status_perawatan', $status);
            })
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }
    
    public function create(PendaftaranDTO $dto): Pendaftaran
    {
        return DB::transaction(function () use ($dto): Pendaftaran {
            // Cegah satu pasien memiliki dua pendaftaran aktif.
            $pasienMasihDirawat = Pendaftaran::query()
                ->where('id_pasien', $dto->id_pasien)
                ->where('status_perawatan', 'Dirawat')
                ->exists();

            if ($pasienMasihDirawat) {
                throw ValidationException::withMessages([
                    'id_pasien' => 'Pasien ini masih memiliki pendaftaran rawat inap aktif.',
                ]);
            }

            // Generate nomor registrasi.
            $date = Carbon::now();

            $countToday = Pendaftaran::query()
                ->whereDate('created_at', $date->toDateString())
                ->count();

            $noReg = 'REG-'
                . $date->format('Ymd')
                . '-'
                . str_pad($countToday + 1, 4, '0', STR_PAD_LEFT);

            // Simpan pendaftaran.
            $pendaftaran = Pendaftaran::create([
                'no_registrasi' => $noReg,
                'id_pasien' => $dto->id_pasien,
                'id_kasur' => $dto->id_kasur,
                'id_dpjp' => $dto->id_dpjp,
                'tanggal_masuk' => $dto->tanggal_masuk,
                'status_perawatan' => 'Dirawat',
            ]);

            // Ubah status kasur menjadi Terisi.
            Kasur::query()
                ->where('id_kasur', $dto->id_kasur)
                ->update([
                    'status' => 'Terisi',
                ]);

            return $pendaftaran;
        });
    }

    public function update(int $id, PendaftaranDTO $dto): Pendaftaran
    {
        return DB::transaction(function () use ($id, $dto): Pendaftaran {
            $pendaftaran = Pendaftaran::query()
                ->lockForUpdate()
                ->findOrFail($id);

            // Pendaftaran historis tidak boleh diedit.
            if ($pendaftaran->status_perawatan !== 'Dirawat') {
                throw ValidationException::withMessages([
                    'pendaftaran' => 'Pendaftaran yang sudah selesai atau dibatalkan tidak dapat diubah.',
                ]);
            }

            $kasurLama = Kasur::query()
                ->lockForUpdate()
                ->findOrFail($pendaftaran->id_kasur);

            $kasurBaru = Kasur::query()
                ->lockForUpdate()
                ->findOrFail($dto->id_kasur);

            $berpindahKasur =
                (int) $pendaftaran->id_kasur !== (int) $dto->id_kasur;

            // Kasur baru harus masih tersedia.
            if ($berpindahKasur && $kasurBaru->status !== 'Tersedia') {
                throw ValidationException::withMessages([
                    'id_kasur' => 'Kasur yang dipilih sudah tidak tersedia. Silakan pilih kasur lain.',
                ]);
            }

            if ($berpindahKasur) {
                $kasurLama->update([
                    'status' => 'Tersedia',
                ]);

                $kasurBaru->update([
                    'status' => 'Terisi',
                ]);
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