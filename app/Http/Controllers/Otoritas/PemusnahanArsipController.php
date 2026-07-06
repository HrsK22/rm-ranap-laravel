<?php

namespace App\Http\Controllers\Otoritas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Arsip\StorePemusnahanArsipRequest;
use App\Models\Pendaftaran;
use App\Services\Arsip\PemusnahanArsipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class PemusnahanArsipController extends Controller
{
    public function __construct(
        private readonly PemusnahanArsipService $pemusnahanArsipService
    ) {}

    /**
     * Menyimpan data pemusnahan arsip setelah transaksi musnahkanArsip()
     * berhasil dijalankan melalui MetaMask.
     *
     * Alur:
     * 1. Frontend menjalankan musnahkanArsip(noRegistrasi, alasan) di smart contract.
     * 2. MetaMask menghasilkan transaction hash.
     * 3. Frontend mengirim tx_hash_pemusnahan, wallet_krm, dan alasan ke endpoint ini.
     * 4. Laravel mencatat pemusnahan, mengubah status lokal menjadi destroyed,
     *    mengosongkan isi klinis MySQL, dan melakukan unpin CID dari Pinata.
     */
    public function store(
        StorePemusnahanArsipRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse|RedirectResponse {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $pemusnahanArsip = $this->pemusnahanArsipService->simpanPemusnahanSetelahBlockchain(
                pendaftaran: $pendaftaran,
                idKrm: (int) $user->getKey(),
                txHashPemusnahan: (string) $request->validated('tx_hash_pemusnahan'),
                walletKrm: (string) $request->validated('wallet_krm'),
                alasan: (string) $request->validated('alasan')
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Pemusnahan arsip rekam medis berhasil dicatat.',
                    'data' => [
                        'id_pemusnahan_arsip' => $pemusnahanArsip->id_pemusnahan_arsip,
                        'id_pendaftaran' => $pemusnahanArsip->id_pendaftaran,
                        'tx_hash_pemusnahan' => $pemusnahanArsip->tx_hash_pemusnahan,
                        'wallet_krm' => $pemusnahanArsip->wallet_krm,
                        'waktu_pemusnahan' => $pemusnahanArsip->waktu_pemusnahan?->toDateTimeString(),
                        'is_unpinned_from_pinata' => $pemusnahanArsip->is_unpinned_from_pinata,
                        'unpinned_at' => $pemusnahanArsip->unpinned_at?->toDateTimeString(),
                    ],
                ]);
            }

            return redirect()
                ->back()
                ->with('success', 'Pemusnahan arsip rekam medis berhasil dicatat.');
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
                ->with('error', $e->getMessage());
        }
    }
}