<?php

namespace App\Http\Controllers\Admisi;

use App\DTOs\Pendaftaran\PendaftaranDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pendaftaran\StorePendaftaranRequest;
use App\Http\Requests\Pendaftaran\UpdatePendaftaranRequest;
use App\Models\Kasur;
use App\Models\Pasien;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Services\Pendaftaran\PendaftaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PendaftaranController extends Controller
{
    public function __construct(
        private readonly PendaftaranService $service
    ) {}

    /**
     * Menampilkan daftar pendaftaran rawat inap.
     */
    public function index(
        Request $request
    ): View {
        $search = trim(
            (string) $request->query(
                'search',
                ''
            )
        );

        $statusOptions = [
            'Dirawat',
            'Selesai',
            'Dibatalkan',
        ];

        $status = trim(
            (string) $request->query(
                'status',
                ''
            )
        );

        /*
         * Abaikan filter status yang tidak sesuai
         * dengan pilihan status sistem.
         */
        if (
            !in_array(
                $status,
                $statusOptions,
                true
            )
        ) {
            $status = null;
        }

        $pendaftarans =
            $this->service
                ->getPaginated(
                    perPage: 10,

                    search:
                        $search !== ''
                            ? $search
                            : null,

                    status:
                        $status
                );

        return view(
            'admisi.pendaftaran.index',
            compact(
                'pendaftarans',
                'search',
                'status',
                'statusOptions'
            )
        );
    }

    /**
     * Menampilkan form pendaftaran rawat inap.
     */
    public function create(): View
    {
        /*
         * Pasien yang masih Dirawat tidak dapat
         * dibuatkan pendaftaran rawat inap baru.
         */
        $pasienAktifIds =
            Pendaftaran::query()
                ->where(
                    'status_perawatan',
                    'Dirawat'
                )
                ->pluck(
                    'id_pasien'
                );

        $pasiens =
            Pasien::query()
                ->whereNotIn(
                    'id_pasien',
                    $pasienAktifIds
                )
                ->orderBy(
                    'nama_lengkap'
                )
                ->get();

        $kasurs =
            Kasur::with(
                'ruangan'
            )
                ->where(
                    'status',
                    'Tersedia'
                )
                ->get();

        $dpjps =
            User::query()
                ->where(
                    'role',
                    'DPJP'
                )
                ->get();

        return view(
            'admisi.pendaftaran.create',
            compact(
                'pasiens',
                'kasurs',
                'dpjps'
            )
        );
    }

    /**
     * Menyimpan pendaftaran rawat inap baru.
     */
    public function store(
        StorePendaftaranRequest $request
    ): RedirectResponse {
        $dto =
            PendaftaranDTO::fromRequest(
                $request
            );

        $this->service
            ->create(
                $dto
            );

        return redirect()
            ->route(
                'admisi.pendaftaran.index'
            )
            ->with(
                'success',
                'Pendaftaran berhasil dibuat.'
            );
    }

    /**
     * Menampilkan form perubahan pendaftaran.
     *
     * Hanya pendaftaran berstatus Dirawat
     * yang dapat diubah.
     */
    public function edit(
        int $id
    ): View|RedirectResponse {
        $pendaftaran =
            Pendaftaran::with(
                'pasien'
            )
                ->findOrFail(
                    $id
                );

        if (
            $pendaftaran->status_perawatan
            !== 'Dirawat'
        ) {
            return redirect()
                ->route(
                    'admisi.pendaftaran.index'
                )
                ->with(
                    'error',
                    'Pendaftaran yang sudah selesai atau dibatalkan tidak dapat diubah.'
                );
        }

        $dpjps =
            User::query()
                ->where(
                    'role',
                    'DPJP'
                )
                ->get();

        /*
         * Tampilkan kasur yang tersedia dan kasur
         * yang sedang digunakan pasien saat ini.
         */
        $kasurs =
            Kasur::with(
                'ruangan'
            )
                ->where(
                    function ($query) use ($pendaftaran) {
                        $query
                            ->where(
                                'status',
                                'Tersedia'
                            )
                            ->orWhere(
                                'id_kasur',
                                $pendaftaran->id_kasur
                            );
                    }
                )
                ->get();

        return view(
            'admisi.pendaftaran.edit',
            compact(
                'pendaftaran',
                'kasurs',
                'dpjps'
            )
        );
    }

    /**
     * Memperbarui kasur dan DPJP pendaftaran
     * yang masih berstatus Dirawat.
     */
    public function update(
        UpdatePendaftaranRequest $request,
        int $id
    ): RedirectResponse {
        $pendaftaran =
            Pendaftaran::findOrFail(
                $id
            );

        /*
         * Data pasien dan tanggal masuk tidak diubah.
         * Update hanya menggunakan kasur dan DPJP baru.
         */
        $dto =
            new PendaftaranDTO(
                id_pasien:
                    $pendaftaran->id_pasien,

                id_kasur:
                    $request->validated(
                        'id_kasur'
                    ),

                id_dpjp:
                    $request->validated(
                        'id_dpjp'
                    ),

                tanggal_masuk:
                    $pendaftaran
                        ->tanggal_masuk
                        ->toDateTimeString(),

                status_perawatan:
                    $pendaftaran
                        ->status_perawatan
            );

        $this->service
            ->update(
                $id,
                $dto
            );

        return redirect()
            ->route(
                'admisi.pendaftaran.index'
            )
            ->with(
                'success',
                'Data pendaftaran berhasil diperbarui.'
            );
    }

    /**
     * Membatalkan pendaftaran rawat inap.
     */
    public function cancel(
        int $id
    ): RedirectResponse {
        $success =
            $this->service
                ->cancelRegistration(
                    $id
                );

        if ($success) {
            return redirect()
                ->route(
                    'admisi.pendaftaran.index'
                )
                ->with(
                    'success',
                    'Pendaftaran berhasil dibatalkan. Kasur telah tersedia kembali.'
                );
        }

        return redirect()
            ->route(
                'admisi.pendaftaran.index'
            )
            ->with(
                'error',
                'Pendaftaran tidak dapat dibatalkan.'
            );
    }
}