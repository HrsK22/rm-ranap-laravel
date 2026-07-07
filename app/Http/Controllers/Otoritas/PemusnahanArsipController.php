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
     */
    public function store(
        StorePemusnahanArsipRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse|RedirectResponse {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $validated = $request->validated();

            $result = $this->pemusnahanArsipService->simpanPemusnahanSetelahBlockchain(
                $pendaftaran,
                $user,
                (string) $validated['tx_hash_pemusnahan'],
                (string) $validated['wallet_krm'],
                (string) $validated['alasan']
            );

            $pemusnahanArsip = $result['pemusnahan_arsip'];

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
                        'unpinned_cids' => $result['unpinned_cids'] ?? [],
                        'failed_cids' => $result['failed_cids'] ?? [],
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