<?php

namespace App\Http\Controllers\Dokter;

use App\DTOs\ResumeMedis\ResumeMedisDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResumeMedis\PrepareKoreksiResumeIpfsRequest;
use App\Http\Requests\ResumeMedis\PrepareResumeIpfsRequest;
use App\Http\Requests\ResumeMedis\StoreKoreksiResumeBlockchainRequest;
use App\Http\Requests\ResumeMedis\StoreResumeMedisRequest;
use App\Models\Diagnosis;
use App\Models\Pendaftaran;
use App\Models\ResumeMedis;
use App\Models\Tindakan;
use App\Services\ResumeMedis\KoreksiResumeMedisService;
use App\Services\ResumeMedis\ResumeMedisService;
use Illuminate\Http\JsonResponse;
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

    public function index(
        Request $request
    ): View {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $search = $request->query('search');
        $idDpjp = (int) $user->getKey();

        $pendaftarans = $this->resumeMedisService
            ->getPatientsForResume(
                idDpjp: $idDpjp,
                perPage: 10,
                search: $search
            );

        return view(
            'dokter.resume_medis.index',
            compact(
                'pendaftarans',
                'search'
            )
        );
    }

    public function create(
        Request $request,
        Pendaftaran $pendaftaran
    ): View|RedirectResponse {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $data = $this->resumeMedisService
                ->getCreateData(
                    pendaftaran: $pendaftaran,
                    idDpjp: (int) $user->getKey()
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
     * Tahap 1 Resume Medis awal:
     * membentuk payload dan mengunggahnya sementara
     * ke IPFS.
     *
     * Belum menyimpan Resume Medis, status pasien,
     * maupun tanggal keluar ke database.
     */
    public function prepareIpfs(
        PrepareResumeIpfsRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse {
        try {
            $dto = ResumeMedisDTO::fromRequest(
                $request
            );

            $data = $this->resumeMedisService
                ->prepareIpfs($dto);

            return response()->json([
                'success' => true,
                'message' =>
                    'Payload Resume Medis berhasil diunggah sementara ke IPFS.',

                'data' => [
                    'no_registrasi' =>
                        $data['no_registrasi'],

                    'cid_ipfs' =>
                        $data['cid_ipfs'],

                    /*
                     * Digunakan untuk cleanup apabila
                     * transaksi MetaMask dibatalkan
                     * atau blockchain dipastikan gagal.
                     */
                    'cleanup_token' =>
                        $data['cleanup_token'],

                    /*
                     * Tanggal keluar yang telah dimasukkan
                     * ke payload IPFS dan akan digunakan
                     * kembali ketika menyimpan ke MySQL.
                     */
                    'tanggal_keluar' =>
                        $data['tanggal_keluar'],

                    'wallet_address_dpjp' =>
                        $request->validated(
                            'wallet_address_dpjp'
                        ),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Membersihkan CID Resume Medis awal yang masih
     * berstatus upload sementara.
     *
     * Endpoint ini digunakan apabila MetaMask dibatalkan
     * atau transaksi blockchain dipastikan gagal.
     */
    public function cleanupPreparedIpfs(
        Request $request,
        Pendaftaran $pendaftaran
    ): JsonResponse {
        /*
         * Validasi berada di luar try agar kesalahan input
         * tetap menghasilkan HTTP 422 dari Laravel.
         */
        $validated = $request->validate([
            'cid_ipfs' => [
                'required',
                'string',
                'max:255',
            ],

            'cleanup_token' => [
                'required',
                'string',
                'size:64',
            ],
        ]);

        try {
            $user = $request->user();

            if (!$user) {
                throw new RuntimeException(
                    'Pengguna tidak terautentikasi.'
                );
            }

            $this->resumeMedisService
                ->cleanupPreparedIpfs(
                    idUser:
                        (int) $user->getKey(),

                    idPendaftaran:
                        (int) $pendaftaran
                            ->id_pendaftaran,

                    cid:
                        (string) $validated[
                            'cid_ipfs'
                        ],

                    cleanupToken:
                        (string) $validated[
                            'cleanup_token'
                        ]
                );

            return response()->json([
                'success' => true,
                'message' =>
                    'Upload sementara Resume Medis berhasil dibersihkan dari Pinata.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Tahap 2 Resume Medis awal:
     * menyimpan Resume Medis ke database setelah
     * submitResume() berhasil melalui MetaMask.
     */
    public function store(
        StoreResumeMedisRequest $request,
        Pendaftaran $pendaftaran
    ): RedirectResponse|JsonResponse {
        try {
            $dto = ResumeMedisDTO::fromRequest(
                $request
            );

            $resume = $this->resumeMedisService
                ->createAfterBlockchain($dto);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' =>
                        'Resume Medis berhasil disimpan setelah transaksi blockchain berhasil.',

                    'data' => [
                        'id_resume' =>
                            $resume->id_resume,

                        'no_registrasi' =>
                            $pendaftaran
                                ->no_registrasi,

                        'cid_ipfs' =>
                            $resume->cid_ipfs,

                        'tx_hash' =>
                            $resume->tx_hash,

                        'wallet_address_dpjp' =>
                            $resume
                                ->wallet_address_dpjp,

                        'tanggal_keluar' =>
                            $pendaftaran
                                ->fresh()
                                ?->tanggal_keluar
                                ?->toIso8601String(),
                    ],
                ]);
            }

            return redirect()
                ->route(
                    'dokter.resume-medis.index'
                )
                ->with(
                    'success',
                    'Resume Medis berhasil disimpan dan pasien telah dipulangkan.'
                );
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 500);
            }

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
     *
     * Resume lama tidak diubah. Koreksi disimpan sebagai
     * Resume Medis baru dengan resume_id_asal.
     */
    public function koreksi(
        Request $request,
        ResumeMedis $resume
    ): View|RedirectResponse {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $resume->load([
                'pendaftaran.pasien',
                'pendaftaran.dpjp',
                'pendaftaran.kasur.ruangan',
                'diagnosis',
                'tindakan',
                'resumeAsal',
                'koreksi',
            ]);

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
     * Tahap 1 koreksi Resume Medis:
     * membentuk payload koreksi dan mengunggahnya
     * sementara ke IPFS.
     *
     * Belum menyimpan Resume koreksi ke database.
     */
    public function prepareKoreksiIpfs(
        PrepareKoreksiResumeIpfsRequest $request,
        ResumeMedis $resume
    ): JsonResponse {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            if (!$user) {
                throw new RuntimeException(
                    'Pengguna tidak terautentikasi.'
                );
            }

            $dto = ResumeMedisDTO::fromKoreksiRequest(
                $request,
                $resume
            );

            $data = $this
                ->koreksiResumeMedisService
                ->buatDokumenKoreksiIpfs(
                    resumeAsal: $resume,
                    dto: $dto,
                    user: $user
                );

            $resume->loadMissing(
                'pendaftaran'
            );

            return response()->json([
                'success' => true,
                'message' =>
                    'Payload koreksi Resume Medis berhasil diunggah sementara ke IPFS.',

                'data' => [
                    'id_resume_asal' =>
                        $resume->id_resume,

                    'no_registrasi' =>
                        $resume
                            ->pendaftaran
                            ?->no_registrasi,

                    /*
                     * Hanya sebagai referensi.
                     * CID asal tidak digunakan untuk cleanup.
                     */
                    'cid_ipfs_asal' =>
                        $resume->cid_ipfs,

                    /*
                     * CID baru hasil koreksi.
                     */
                    'cid_ipfs' =>
                        $data['cid_ipfs'],

                    'cleanup_token' =>
                        $data['cleanup_token'],

                    'wallet_address_dpjp' =>
                        $request->validated(
                            'wallet_address_dpjp'
                        ),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Membersihkan CID koreksi Resume Medis yang masih
     * berstatus upload sementara.
     *
     * CID Resume Medis asal tidak disentuh.
     */
    public function cleanupPreparedKoreksiIpfs(
        Request $request,
        ResumeMedis $resume
    ): JsonResponse {
        $validated = $request->validate([
            'cid_ipfs' => [
                'required',
                'string',
                'max:255',
            ],

            'cleanup_token' => [
                'required',
                'string',
                'size:64',
            ],
        ]);

        try {
            $user = $request->user();

            if (!$user) {
                throw new RuntimeException(
                    'Pengguna tidak terautentikasi.'
                );
            }

            $this->koreksiResumeMedisService
                ->cleanupPreparedIpfs(
                    idUser:
                        (int) $user->getKey(),

                    idResumeAsal:
                        (int) $resume->id_resume,

                    /*
                     * CID yang diterima adalah CID koreksi
                     * baru, bukan CID Resume asal.
                     */
                    cid:
                        (string) $validated[
                            'cid_ipfs'
                        ],

                    cleanupToken:
                        (string) $validated[
                            'cleanup_token'
                        ]
                );

            return response()->json([
                'success' => true,
                'message' =>
                    'Upload sementara koreksi Resume Medis berhasil dibersihkan dari Pinata.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Tahap 2 koreksi Resume Medis:
     * menyimpan Resume koreksi ke database setelah
     * transaksi koreksiResume() berhasil melalui MetaMask.
     */
    public function storeKoreksi(
        StoreKoreksiResumeBlockchainRequest $request,
        ResumeMedis $resume
    ): RedirectResponse|JsonResponse {
        try {
            $dto = ResumeMedisDTO::fromKoreksiRequest(
                $request,
                $resume
            );

            $resumeKoreksi = $this
                ->koreksiResumeMedisService
                ->simpanSetelahBlockchain(
                    resumeAsal: $resume,
                    dto: $dto,
                    cidIpfs:
                        (string) $dto->cid_ipfs,
                    txHash:
                        (string) $dto->tx_hash
                );

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' =>
                        'Koreksi Resume Medis berhasil disimpan setelah transaksi blockchain berhasil.',

                    'data' => [
                        'id_resume' =>
                            $resumeKoreksi
                                ->id_resume,

                        'id_resume_asal' =>
                            $resume->id_resume,

                        'id_pendaftaran' =>
                            $resumeKoreksi
                                ->id_pendaftaran,

                        'cid_ipfs' =>
                            $resumeKoreksi
                                ->cid_ipfs,

                        'tx_hash' =>
                            $resumeKoreksi
                                ->tx_hash,

                        'wallet_address_dpjp' =>
                            $resumeKoreksi
                                ->wallet_address_dpjp,
                    ],
                ]);
            }

            return redirect()
                ->route(
                    'dokter.resume-medis.index'
                )
                ->with(
                    'success',
                    'Koreksi Resume Medis berhasil disimpan.'
                );
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 500);
            }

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