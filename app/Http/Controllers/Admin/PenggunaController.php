<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Http\Requests\Pengguna\StorePenggunaRequest;
use App\Http\Requests\Pengguna\UpdatePenggunaRequest;
use App\DTOs\Pengguna\PenggunaDTO;
use App\Services\Pengguna\PenggunaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function __construct(
        private readonly PenggunaService $penggunaService
    ) {}

    public function index(): View
    {
        $penggunas = $this->penggunaService->getAllPaginated(10);
        return view('admin.pengguna.index', compact('penggunas'));
    }

    public function create(): View
    {
        // Enum Roles untuk Dropdown
        $roles = ['Admin', 'Admisi', 'Perawat', 'DPJP', 'Kepala Ruangan', 'Kepala Rekam Medis'];
        return view('admin.pengguna.create', compact('roles'));
    }

    public function store(StorePenggunaRequest $request): RedirectResponse
    {
        $dto = PenggunaDTO::fromRequest($request);
        $this->penggunaService->create($dto);

        return redirect()->route('admin.pengguna.index')
            ->with('success', 'Akun Pengguna berhasil ditambahkan.');
    }

    public function edit(User $pengguna): View
    {
        $roles = ['Admin', 'Admisi', 'Perawat', 'DPJP', 'Kepala Ruangan', 'Kepala Rekam Medis'];
        return view('admin.pengguna.edit', compact('pengguna', 'roles'));
    }

    public function update(UpdatePenggunaRequest $request, User $pengguna): RedirectResponse
    {
        $dto = PenggunaDTO::fromRequest($request);
        $this->penggunaService->update($pengguna, $dto);

        return redirect()->route('admin.pengguna.index')
            ->with('success', 'Akun Pengguna berhasil diperbarui.');
    }

    public function destroy(User $pengguna): RedirectResponse
    {
        // Proteksi: Mencegah admin menghapus dirinya sendiri
        if (Auth::id() === $pengguna->id_user) {
            return redirect()->route('admin.pengguna.index')
                ->withErrors('Anda tidak dapat menghapus akun Anda sendiri saat sedang aktif.');
        }

        try {
            $this->penggunaService->delete($pengguna);
            return redirect()->route('admin.pengguna.index')
                ->with('success', 'Akun Pengguna berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->route('admin.pengguna.index')
                ->withErrors('Akun tidak dapat dihapus karena masih terkait dengan data rekam medis pasien.');
        }
    }
}