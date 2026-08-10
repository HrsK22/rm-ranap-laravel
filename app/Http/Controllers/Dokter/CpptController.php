<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cppt\VerifyCpptBlockchainRequest;
use App\Models\Cppt;
use App\Models\Pendaftaran;
use App\Services\Cppt\CpptService;
use Illuminate\Http\JsonResponse;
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
     * Menyimpan hasil transaksi
     * verifyCPPTByDPJP() ke MySQL.
     */
    public function verify(
        VerifyCpptBlockchainRequest $request,
        Pendaftaran $pendaftaran,
        Cppt $cppt
    ): JsonResponse {
        try {
            /** @var \App\Models\User|null $user */
            $user = $request->user();

            if (!$user) {
                throw new RuntimeException(
                    'Pengguna tidak terautentikasi.'
                );
            }

            $cppt =
                $this->cpptService
                    ->verifyByDpjpBlockchain(
                        pendaftaran:
                            $pendaftaran,

                        cppt:
                            $cppt,

                        idDpjp:
                            (int) $user->getKey(),

                        walletAddressDpjp:
                            (string) $request->validated(
                                'wallet_address_dpjp'
                            ),

                        txHashVerifDpjp:
                            (string) $request->validated(
                                'tx_hash_verif_dpjp'
                            )
                    );

            return response()->json([
                'success' => true,

                'message' =>
                    'Catatan CPPT berhasil diverifikasi oleh DPJP.',

                'data' => [
                    'id_cppt' =>
                        $cppt->id_cppt,

                    'cppt_ke' =>
                        $cppt->cppt_ke,

                    'versi' =>
                        $cppt->versi,

                    'is_verified_dpjp' =>
                        $cppt->is_verified_dpjp,

                    'wallet_address_dpjp' =>
                        $cppt->wallet_address_dpjp,

                    'tx_hash_verif_dpjp' =>
                        $cppt->tx_hash_verif_dpjp,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}