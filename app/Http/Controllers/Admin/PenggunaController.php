<?php

namespace App\Http\Controllers\Admin;

use App\DTOs\Pengguna\PenggunaDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengguna\StorePenggunaRequest;
use App\Http\Requests\Pengguna\UpdatePenggunaRequest;
use App\Models\User;
use App\Services\Pengguna\PenggunaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PenggunaController extends Controller
{
    public function __construct(
        private readonly PenggunaService $penggunaService
    ) {}

    public function index(Request $request): View
    {
        $roles = [
            'Admin',
            'Admisi',
            'Perawat',
            'DPJP',
            'Kepala Ruangan',
            'Kepala Rekam Medis',
        ];

        $search = trim(
            (string) $request->query(
                'search',
                ''
            )
        );

        $role = trim(
            (string) $request->query(
                'role',
                ''
            )
        );

        /*
         * Abaikan filter role yang tidak tersedia.
         */
        if (!in_array($role, $roles, true)) {
            $role = '';
        }

        $penggunas =
            $this->penggunaService
                ->getAllPaginated(
                    perPage: 10,
                    search:
                        $search !== ''
                            ? $search
                            : null,
                    role:
                        $role !== ''
                            ? $role
                            : null
                );

        return view(
            'admin.pengguna.index',
            compact(
                'penggunas',
                'search',
                'role',
                'roles'
            )
        );
    }

    public function create(): View
    {
        $roles = [
            'Admin',
            'Admisi',
            'Perawat',
            'DPJP',
            'Kepala Ruangan',
            'Kepala Rekam Medis',
        ];

        return view(
            'admin.pengguna.create',
            compact('roles')
        );
    }

    public function store(
        StorePenggunaRequest $request
    ): RedirectResponse {
        $dto =
            PenggunaDTO::fromRequest(
                $request
            );

        $this->penggunaService
            ->create($dto);

        return redirect()
            ->route(
                'admin.pengguna.index'
            )
            ->with(
                'success',
                'Akun Pengguna berhasil ditambahkan.'
            );
    }

    public function edit(
        User $pengguna
    ): View {
        $roles = [
            'Admin',
            'Admisi',
            'Perawat',
            'DPJP',
            'Kepala Ruangan',
            'Kepala Rekam Medis',
        ];

        return view(
            'admin.pengguna.edit',
            compact(
                'pengguna',
                'roles'
            )
        );
    }

    public function update(
        UpdatePenggunaRequest $request,
        User $pengguna
    ): RedirectResponse {
        $dto =
            PenggunaDTO::fromRequest(
                $request
            );

        /*
         * Proteksi perubahan role berada di PenggunaService.
         *
         * Jika service melempar ValidationException,
         * Laravel otomatis mengembalikan pengguna ke form
         * dengan pesan validasi yang sesuai.
         */
        $this->penggunaService
            ->update(
                $pengguna,
                $dto
            );

        return redirect()
            ->route(
                'admin.pengguna.index'
            )
            ->with(
                'success',
                'Akun Pengguna berhasil diperbarui.'
            );
    }

    public function destroy(
        User $pengguna
    ): RedirectResponse {
        /*
         * Admin tidak boleh menghapus akun
         * yang sedang digunakannya sendiri.
         */
        if (
            Auth::id()
            === $pengguna->id_user
        ) {
            return redirect()
                ->route(
                    'admin.pengguna.index'
                )
                ->withErrors(
                    'Anda tidak dapat menghapus akun Anda sendiri saat sedang aktif.'
                );
        }

        try {
            $this->penggunaService
                ->delete($pengguna);

            return redirect()
                ->route(
                    'admin.pengguna.index'
                )
                ->with(
                    'success',
                    'Akun Pengguna berhasil dihapus.'
                );

        } catch (ValidationException $e) {
            /*
             * Tampilkan pesan business rule sebenarnya,
             * misalnya wallet masih aktif atau masih ada
             * pengajuan wallet pending.
             */
            $message =
                collect($e->errors())
                    ->flatten()
                    ->first()
                ?? 'Akun pengguna tidak dapat dihapus.';

            return redirect()
                ->route(
                    'admin.pengguna.index'
                )
                ->withErrors(
                    $message
                );

        } catch (Throwable $e) {
            /*
             * Error database/relasi lainnya.
             */
            return redirect()
                ->route(
                    'admin.pengguna.index'
                )
                ->withErrors(
                    'Akun tidak dapat dihapus karena masih terkait dengan data rekam medis pasien.'
                );
        }
    }
}