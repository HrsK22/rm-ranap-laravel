<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengajuanWallet;
use App\Models\User;
use App\Services\Wallet\OtorisasiWalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class OtorisasiWalletController extends Controller
{
    public function __construct(
        private readonly OtorisasiWalletService $otorisasiWalletService
    ) {}

    public function index(Request $request): View
    {
        $search = trim(
            (string) $request->query('search', '')
        );

        $karus = User::query()
            ->where('role', 'Kepala Ruangan')
            ->with([
                'pengajuanWallet' => function ($query) {
                    $query
                        ->where('status', 'pending')
                        ->latest('id_pengajuan_wallet');
                },
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query
                        ->where(
                            'nama_lengkap',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'nip',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'email',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'wallet_address',
                            'like',
                            "%{$search}%"
                        );
                });
            })
            ->orderBy('nama_lengkap')
            ->paginate(10)
            ->withQueryString();

        return view(
            'admin.otorisasi_wallet.index',
            compact(
                'karus',
                'search'
            )
        );
    }

    public function reject(
        PengajuanWallet $pengajuanWallet
    ): RedirectResponse {
        /** @var User $admin */
        $admin = Auth::user();

        $this->otorisasiWalletService->reject(
            $pengajuanWallet,
            $admin
        );

        return redirect()
            ->route('admin.otorisasi-wallet.index')
            ->with(
                'success',
                'Pengajuan wallet berhasil ditolak.'
            );
    }

    public function approve(
        Request $request,
        PengajuanWallet $pengajuanWallet
    ): JsonResponse {
        $validated = $request->validate([
            'tx_hash' => [
                'required',
                'string',
                'regex:/^0x[a-fA-F0-9]{64}$/',
                'unique:pengajuan_wallet,tx_hash',
            ],
        ]);

        /** @var User $admin */
        $admin = Auth::user();

        try {
            $this->otorisasiWalletService->approve(
                $pengajuanWallet,
                $admin,
                $validated['tx_hash']
            );

            $request->session()->flash(
                'success',
                'Wallet Kepala Ruangan berhasil diotorisasi.'
            );

            return response()->json([
                'success' => true,
                'message' =>
                    'Wallet Kepala Ruangan berhasil diotorisasi.',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' =>
                    collect($e->errors())
                        ->flatten()
                        ->first()
                    ?? 'Data pengajuan wallet tidak valid.',
            ], 422);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' =>
                    $e->getMessage(),
            ], 422);
        }
    }

    public function revoke(
        Request $request,
        User $karu
    ): JsonResponse {
        $validated = $request->validate([
            'tx_hash' => [
                'required',
                'string',
                'regex:/^0x[a-fA-F0-9]{64}$/',
                'unique:pengajuan_wallet,tx_hash',
            ],
        ]);

        /** @var User $admin */
        $admin = Auth::user();

        try {
            $this->otorisasiWalletService->revoke(
                $karu,
                $admin,
                $validated['tx_hash']
            );

            $request->session()->flash(
                'success',
                'Otorisasi wallet Kepala Ruangan berhasil dicabut.'
            );

            return response()->json([
                'success' => true,
                'message' =>
                    'Otorisasi wallet Kepala Ruangan berhasil dicabut.',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' =>
                    collect($e->errors())
                        ->flatten()
                        ->first()
                    ?? 'Data pencabutan wallet tidak valid.',
            ], 422);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' =>
                    $e->getMessage(),
            ], 422);
        }
    }
}