<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cppt\VerifyCpptRequest;
use App\Models\Cppt;
use App\Models\Pendaftaran;
use App\Services\Cppt\CpptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class CpptController extends Controller
{
    public function __construct(
        private readonly CpptService $cpptService
    ) {}

    public function index(
        Request $request
    ): View {
        /** @var \App\Models\User|null $user */
        $user = $request->user();

        if (!$user) {
            throw new RuntimeException(
                'Pengguna tidak terautentikasi.'
            );
        }

        $search = trim(
            (string) $request->query(
                'search',
                ''
            )
        );

        $pendaftarans =
            $this->cpptService
                ->getPatientsForDpjp(
                    idDpjp:
                        (int) $user->getKey(),

                    perPage:
                        10,

                    search:
                        $search !== ''
                            ? $search
                            : null
                );

        return view(
            'dokter.cppt.index',
            compact(
                'pendaftarans',
                'search'
            )
        );
    }

    public function show(
        Request $request,
        Pendaftaran $pendaftaran
    ): View {
        try {
            /** @var \App\Models\User|null $user */
            $user = $request->user();

            if (!$user) {
                throw new RuntimeException(
                    'Pengguna tidak terautentikasi.'
                );
            }

            $data =
                $this->cpptService
                    ->getDpjpCpptDetail(
                        pendaftaran:
                            $pendaftaran,

                        idDpjp:
                            (int) $user->getKey()
                    );

            return view(
                'dokter.cppt.show',
                $data
            );
        } catch (\Throwable $e) {
            abort(
                403,
                $e->getMessage()
            );
        }
    }

    /**
     * Memverifikasi versi CPPT aktif oleh DPJP
     * langsung di MySQL.
     */
    public function verify(
        VerifyCpptRequest $request,
        Pendaftaran $pendaftaran,
        Cppt $cppt
    ): RedirectResponse {
        try {
            /** @var \App\Models\User|null $user */
            $user = $request->user();

            if (!$user) {
                throw new RuntimeException(
                    'Pengguna tidak terautentikasi.'
                );
            }

            $this->cpptService
                ->verifyByDpjp(
                    pendaftaran:
                        $pendaftaran,

                    cppt:
                        $cppt,

                    idDpjp:
                        (int) $user->getKey()
                );

            return redirect()
                ->route(
                    'dokter.cppt.show',
                    $pendaftaran->id_pendaftaran
                )
                ->with(
                    'success',
                    'Catatan CPPT berhasil diverifikasi oleh DPJP.'
                );
        } catch (\Throwable $e) {
            return redirect()
                ->route(
                    'dokter.cppt.show',
                    $pendaftaran->id_pendaftaran
                )
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }
}