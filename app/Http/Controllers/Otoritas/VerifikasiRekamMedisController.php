<?php

namespace App\Http\Controllers\Otoritas;

use App\DTOs\Verifikasi\VerifikasiRekamMedisDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Verifikasi\PrepareVerifikasiBlockchainRequest;
use App\Http\Requests\Verifikasi\StoreVerifikasiRequest;
use App\Models\Pendaftaran;
use App\Services\Verifikasi\VerifikasiRekamMedisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class VerifikasiRekamMedisController extends Controller
{
    public function __construct(
        private readonly VerifikasiRekamMedisService $verifikasiService
    ) {}

    /**
     * Menampilkan daftar rekam medis yang dapat
     * diverifikasi oleh Karu atau KRM.
     */
    public function index(
        Request $request
    ): View {
        $user = $request->user();

        if (!$user) {
            throw new RuntimeException(
                'Pengguna tidak terautentikasi.'
            );
        }

        if (
            !in_array(
                $user->getRawRole(),
                [
                    'Kepala Ruangan',
                    'Kepala Rekam Medis',
                ],
                true
            )
        ) {
            abort(
                403,
                'Akses ditolak.'
            );
        }

        $search = trim(
            (string) $request->query(
                'search',
                ''
            )
        );

        $pendaftarans =
            $this->verifikasiService
                ->getPaginatedList(
                    10,
                    $search !== ''
                        ? $search
                        : null
                );

        return view(
            'otoritas.verifikasi_resume.index',
            compact(
                'pendaftarans',
                'search'
            )
        );
    }

    /**
     * Menampilkan detail rekam medis yang akan
     * diverifikasi.
     */
    public function show(
        Request $request,
        Pendaftaran $pendaftaran
    ): View {
        $user = $request->user();

        if (!$user) {
            throw new RuntimeException(
                'Pengguna tidak terautentikasi.'
            );
        }

        if (
            !in_array(
                $user->getRawRole(),
                [
                    'Kepala Ruangan',
                    'Kepala Rekam Medis',
                ],
                true
            )
        ) {
            abort(
                403,
                'Akses ditolak.'
            );
        }

        $pendaftaran->load([
            'pasien',
            'dpjp',
            'kasur.ruangan',

            // Seluruh versi CPPT.
            'cppts.pembuat',
            'cppts.verifikator',
            'cppts.cpptAsal',
            'cppts.koreksi',

            // CPPT yang saat ini aktif.
            'cpptsAktif.pembuat',
            'cpptsAktif.verifikator',

            // Resume Medis aktif.
            'resumeMedis.diagnosis',
            'resumeMedis.tindakan',
            'resumeMedis.resumeAsal',
            'resumeMedis.koreksi',

            // Seluruh versi Resume Medis.
            'resumeMedisRiwayat.diagnosis',
            'resumeMedisRiwayat.tindakan',
            'resumeMedisRiwayat.resumeAsal',
            'resumeMedisRiwayat.koreksi',

            // Current-state blockchain.
            'rekamMedisBlockchain',

            // Histori verifikasi Karu dan KRM.
            'riwayatVerifikasiRekamMedis.verifikator',
        ]);

        return view(
            'otoritas.verifikasi_resume.show',
            compact(
                'pendaftaran'
            )
        );
    }

    /**
     * Tahap 1:
     * menyiapkan current snapshot yang akan dikirim
     * ke validasiKaru() atau validasiKRM().
     *
     * Belum menyimpan hasil verifikasi ke MySQL.
     */
    public function prepareBlockchain(
        PrepareVerifikasiBlockchainRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse {
        try {
            $user = $request->user();

            if (!$user) {
                throw new RuntimeException(
                    'Pengguna tidak terautentikasi.'
                );
            }

            $tahap =
                (string) $request->validated(
                    'tahap'
                );

            $walletAddress =
                (string) $request->validated(
                    'wallet'
                );

            $data =
                $this->verifikasiService
                    ->prepareBlockchain(
                        pendaftaran:
                            $pendaftaran,

                        tahap:
                            $tahap,

                        idVerifikator:
                            (int) $user->getKey(),

                        walletAddress:
                            $walletAddress
                    );

            return response()->json([
                'success' => true,

                'message' =>
                    'Data verifikasi siap dikirim ke blockchain.',

                'data' =>
                    $data,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Tahap 2:
     * menyimpan hasil transaksi validasi Karu/KRM
     * setelah transaksi MetaMask berhasil.
     */
    public function storeBlockchain(
        StoreVerifikasiRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse {
        try {
            $user = $request->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' =>
                        'Pengguna tidak terautentikasi.',
                ], 401);
            }

            $dto =
                VerifikasiRekamMedisDTO::fromRequest(
                    $request
                );

            $rekamMedisBlockchain =
                $this->verifikasiService
                    ->storeBlockchainData(
                        $dto
                    );

            $message =
                $dto->tahap_verifikasi === 'karu'
                    ? 'Validasi oleh Kepala Ruangan berhasil dicatat.'
                    : 'Finalisasi oleh Kepala Rekam Medis berhasil dicatat.';

            session()->flash(
                'success',
                $message
            );

            return response()->json([
                'success' => true,
                'message' => $message,

                'data' => [
                    'id_pendaftaran' =>
                        $rekamMedisBlockchain
                            ->id_pendaftaran,

                    'status_blockchain' =>
                        $rekamMedisBlockchain
                            ->status_blockchain,

                    'tahap_verifikasi' =>
                        $dto->tahap_verifikasi,

                    'tx_hash' =>
                        $dto->tx_hash,

                    'wallet_address' =>
                        $dto->wallet_address,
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