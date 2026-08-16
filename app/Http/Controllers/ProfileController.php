<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\Profile\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use App\Models\User;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService
    ) {}

    public function show(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $pengajuanWalletPending = null;

        if ($user->getRawRole() === 'Kepala Ruangan') {
            $pengajuanWalletPending = $user->pengajuanWallet()
                ->where('status', 'pending')
                ->latest('id_pengajuan_wallet')
                ->first();
        }

        return view(
            'profile.show',
            compact(
                'user',
                'pengajuanWalletPending'
            )
        );
    }

    public function edit(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $pengajuanWalletPending = null;

        if ($user->getRawRole() === 'Kepala Ruangan') {
            $pengajuanWalletPending = $user->pengajuanWallet()
                ->where('status', 'pending')
                ->latest('id_pengajuan_wallet')
                ->first();
        }

        return view(
            'profile.edit',
            compact(
                'user',
                'pengajuanWalletPending'
            )
        );
    }

    public function update(
        UpdateProfileRequest $request
    ): RedirectResponse {
        /** @var User $user */
        $user = Auth::user();

        $data = $request->validated();

        $this->profileService->update(
            $user,
            $data
        );

        $message = (
            $user->getRawRole() === 'Kepala Ruangan' &&
            !empty($data['wallet_address'])
        )
            ? 'Profil berhasil diperbarui dan pengajuan wallet telah dikirim kepada Admin.'
            : 'Profil berhasil diperbarui.';

        return redirect()
            ->route('profile.show')
            ->with('success', $message);
    }
}