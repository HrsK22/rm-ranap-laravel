<?php

namespace App\Http\Controllers\Dokter;

use App\DTOs\ResumeMedis\ResumeMedisDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResumeMedis\StoreKoreksiResumeMedisRequest;
use App\Http\Requests\ResumeMedis\StoreResumeMedisRequest;
use App\Models\Diagnosis;
use App\Models\Pendaftaran;
use App\Models\ResumeMedis;
use App\Models\Tindakan;
use App\Services\ResumeMedis\KoreksiResumeMedisService;
use App\Services\ResumeMedis\ResumeMedisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ResumeMedisController extends Controller
{
    public function __construct(
        private readonly ResumeMedisService $resumeMedisService,
        private readonly KoreksiResumeMedisService $koreksiResumeMedisService
    ) {}

    /**
     * Menampilkan daftar pasien yang dikelola DPJP
     * pada modul Resume Medis.
     */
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
            $this->resumeMedisService
                ->getPatientsForResume(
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
            'dokter.resume_medis.index',
            compact(
                'pendaftarans',
                'search'
            )
        );
    }

    /**
     * Menampilkan form pembuatan Resume Medis.
     */
    public function create(
        Request $request,
        Pendaftaran $pendaftaran
    ): View|RedirectResponse {
        try {
            /** @var \App\Models\User|null $user */
            $user = $request->user();

            if (!$user) {
                throw new RuntimeException(
                    'Pengguna tidak terautentikasi.'
                );
            }

            $data =
                $this->resumeMedisService
                    ->getCreateData(
                        pendaftaran:
                            $pendaftaran,

                        idDpjp:
                            (int) $user->getKey()
                    );

            return view(
                'dokter.resume_medis.create',
                $data
            );
        } catch (\Throwable $e) {
            return redirect()
                ->route(
                    'dokter.resume-medis.index'
                )
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }

    /**
     * Menyimpan Resume Medis V1 ke MySQL.
     *
     * Penyimpanan Resume sekaligus menyelesaikan
     * proses rawat inap melalui ResumeMedisService.
     */
    public function store(
        StoreResumeMedisRequest $request,
        Pendaftaran $pendaftaran
    ): RedirectResponse {
        try {
            $dto =
                ResumeMedisDTO::fromRequest(
                    $request
                );

            $this->resumeMedisService
                ->create(
                    $dto
                );

            return redirect()
                ->route(
                    'dokter.resume-medis.index'
                )
                ->with(
                    'success',
                    'Resume Medis berhasil disimpan dan proses rawat inap telah selesai.'
                );
        } catch (\Throwable $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }

    /**
     * Menampilkan form koreksi Resume Medis.
     */
    public function koreksi(
        Request $request,
        ResumeMedis $resume
    ): View|RedirectResponse {
        try {
            /** @var \App\Models\User|null $user */
            $user = $request->user();

            if (!$user) {
                throw new RuntimeException(
                    'Pengguna tidak terautentikasi.'
                );
            }

            $resume->load([
                'pendaftaran.pasien',
                'pendaftaran.dpjp',
                'pendaftaran.kasur.ruangan',
                'diagnosis',
                'tindakan',
                'resumeAsal',
                'koreksi',
            ]);

            if (!$resume->pendaftaran) {
                throw new RuntimeException(
                    'Data pendaftaran Resume Medis tidak ditemukan.'
                );
            }

            if (
                (int) $resume
                    ->pendaftaran
                    ->id_dpjp
                !== (int) $user->getKey()
            ) {
                throw new RuntimeException(
                    'Akses ditolak. Anda bukan DPJP untuk pasien ini.'
                );
            }

            $this->koreksiResumeMedisService
                ->pastikanResumeSiapDikoreksi(
                    $resume
                );

            return view(
                'dokter.resume_medis.koreksi',
                [
                    'resume' =>
                        $resume,

                    'pendaftaran' =>
                        $resume->pendaftaran,

                    'diagnoses' =>
                        Diagnosis::orderBy(
                            'kode'
                        )->get(),

                    'tindakans' =>
                        Tindakan::orderBy(
                            'kode'
                        )->get(),
                ]
            );
        } catch (\Throwable $e) {
            return redirect()
                ->route(
                    'dokter.resume-medis.index'
                )
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }

    /**
     * Menyimpan koreksi Resume Medis sebagai
     * versi baru di MySQL.
     */
    public function storeKoreksi(
        StoreKoreksiResumeMedisRequest $request,
        ResumeMedis $resume
    ): RedirectResponse {
        try {
            $dto =
                ResumeMedisDTO::fromKoreksiRequest(
                    $request,
                    $resume
                );

            $this->koreksiResumeMedisService
                ->koreksi(
                    resumeAsal:
                        $resume,

                    dto:
                        $dto
                );

            return redirect()
                ->route(
                    'dokter.resume-medis.index'
                )
                ->with(
                    'success',
                    'Koreksi Resume Medis berhasil disimpan.'
                );
        } catch (\Throwable $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }
}