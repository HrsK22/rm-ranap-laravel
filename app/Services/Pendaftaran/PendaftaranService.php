<?php

namespace App\Services\Pendaftaran;

use App\DTOs\Pendaftaran\PendaftaranDTO;
use App\Models\Kasur;
use App\Models\Pendaftaran;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PendaftaranService
{
    /**
     * Mengambil daftar pendaftaran.
     */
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
            ->when(
                $search,
                function ($query, $search) {
                    $query->where(
                        function ($query) use ($search) {
                            $query
                                ->where(
                                    'no_registrasi',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhereHas(
                                    'pasien',
                                    function ($query) use ($search) {
                                        $query
                                            ->where(
                                                'nama_lengkap',
                                                'like',
                                                "%{$search}%"
                                            )
                                            ->orWhere(
                                                'no_rm',
                                                'like',
                                                "%{$search}%"
                                            );
                                    }
                                );
                        }
                    );
                }
            )
            ->when(
                $status,
                function ($query, $status) {
                    $query->where(
                        'status_perawatan',
                        $status
                    );
                }
            )
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Membuat pendaftaran rawat inap baru.
     */
    public function create(
        PendaftaranDTO $dto
    ): Pendaftaran {
        return DB::transaction(
            function () use ($dto): Pendaftaran {
                /*
                 * Cegah satu pasien memiliki dua
                 * pendaftaran rawat inap aktif.
                 */
                $pasienMasihDirawat =
                    Pendaftaran::query()
                        ->where(
                            'id_pasien',
                            $dto->id_pasien
                        )
                        ->where(
                            'status_perawatan',
                            'Dirawat'
                        )
                        ->exists();

                if ($pasienMasihDirawat) {
                    throw ValidationException::withMessages([
                        'id_pasien' =>
                            'Pasien ini masih memiliki pendaftaran rawat inap aktif.',
                    ]);
                }

                /*
                 * Membentuk nomor registrasi:
                 *
                 * REG-20260810-0001
                 *
                 * REG       = registrasi
                 * 20260810  = tanggal registrasi
                 * 0001      = urutan registrasi pada tanggal tersebut
                 */
                $noRegistrasi =
                    $this->generateNoRegistrasi();

                /*
                 * Simpan pendaftaran.
                 */
                $pendaftaran =
                    Pendaftaran::create([
                        'no_registrasi' =>
                            $noRegistrasi,

                        'id_pasien' =>
                            $dto->id_pasien,

                        'id_kasur' =>
                            $dto->id_kasur,

                        'id_dpjp' =>
                            $dto->id_dpjp,

                        'tanggal_masuk' =>
                            $dto->tanggal_masuk,

                        'status_perawatan' =>
                            'Dirawat',
                    ]);

                /*
                 * Kasur mulai digunakan pasien.
                 */
                Kasur::query()
                    ->where(
                        'id_kasur',
                        $dto->id_kasur
                    )
                    ->update([
                        'status' =>
                            'Terisi',
                    ]);

                return $pendaftaran;
            }
        );
    }

    /**
     * Memperbarui pendaftaran.
     */
    public function update(
        int $id,
        PendaftaranDTO $dto
    ): Pendaftaran {
        return DB::transaction(
            function () use (
                $id,
                $dto
            ): Pendaftaran {
                $pendaftaran =
                    Pendaftaran::query()
                        ->lockForUpdate()
                        ->findOrFail($id);

                /*
                 * Pendaftaran historis tidak boleh diedit.
                 */
                if (
                    $pendaftaran->status_perawatan
                    !== 'Dirawat'
                ) {
                    throw ValidationException::withMessages([
                        'pendaftaran' =>
                            'Pendaftaran yang sudah selesai atau dibatalkan tidak dapat diubah.',
                    ]);
                }

                $kasurLama =
                    Kasur::query()
                        ->lockForUpdate()
                        ->findOrFail(
                            $pendaftaran->id_kasur
                        );

                $kasurBaru =
                    Kasur::query()
                        ->lockForUpdate()
                        ->findOrFail(
                            $dto->id_kasur
                        );

                $berpindahKasur =
                    (int) $pendaftaran->id_kasur
                    !== (int) $dto->id_kasur;

                /*
                 * Jika berpindah kasur, kasur tujuan
                 * harus masih tersedia.
                 */
                if (
                    $berpindahKasur
                    && $kasurBaru->status !== 'Tersedia'
                ) {
                    throw ValidationException::withMessages([
                        'id_kasur' =>
                            'Kasur yang dipilih sudah tidak tersedia. Silakan pilih kasur lain.',
                    ]);
                }

                if ($berpindahKasur) {
                    /*
                     * Kasur lama kembali tersedia.
                     */
                    $kasurLama->update([
                        'status' =>
                            'Tersedia',
                    ]);

                    /*
                     * Kasur baru menjadi terisi.
                     */
                    $kasurBaru->update([
                        'status' =>
                            'Terisi',
                    ]);
                }

                $pendaftaran->update([
                    'id_pasien' =>
                        $dto->id_pasien,

                    'id_kasur' =>
                        $dto->id_kasur,

                    'id_dpjp' =>
                        $dto->id_dpjp,

                    'tanggal_masuk' =>
                        $dto->tanggal_masuk,
                ]);

                return $pendaftaran;
            }
        );
    }

    /**
     * Membatalkan pendaftaran.
     */
    public function cancelRegistration(
        int $id
    ): bool {
        return DB::transaction(
            function () use ($id): bool {
                $pendaftaran =
                    Pendaftaran::query()
                        ->lockForUpdate()
                        ->findOrFail($id);

                /*
                 * Hanya pendaftaran yang masih Dirawat
                 * yang dapat dibatalkan.
                 */
                if (
                    $pendaftaran->status_perawatan
                    !== 'Dirawat'
                ) {
                    return false;
                }

                $pendaftaran->update([
                    'status_perawatan' =>
                        'Dibatalkan',
                ]);

                /*
                 * Kasur kembali tersedia.
                 */
                Kasur::query()
                    ->where(
                        'id_kasur',
                        $pendaftaran->id_kasur
                    )
                    ->update([
                        'status' =>
                            'Tersedia',
                    ]);

                return true;
            }
        );
    }

    /**
     * Membentuk nomor registrasi berdasarkan tanggal
     * dan urutan pendaftaran pada tanggal tersebut.
     *
     * Contoh:
     * REG-20260810-0001
     * REG-20260810-0002
     */
    private function generateNoRegistrasi(): string
    {
        $tanggal = Carbon::now();

        /*
         * withTrashed() digunakan agar nomor registrasi
         * yang pernah dibuat tidak digunakan ulang jika
         * datanya terkena soft delete.
         */
        $jumlahHariIni =
            Pendaftaran::withTrashed()
                ->whereDate(
                    'created_at',
                    $tanggal->toDateString()
                )
                ->count();

        return 'REG-'
            . $tanggal->format('Ymd')
            . '-'
            . str_pad(
                $jumlahHariIni + 1,
                4,
                '0',
                STR_PAD_LEFT
            );
    }
}