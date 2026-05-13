<?php

namespace App\Http\Controllers\Admisi;

use App\Http\Controllers\Controller;
use App\Models\Pasien;
use App\Http\Requests\Pasien\StorePasienRequest;
use App\Http\Requests\Pasien\UpdatePasienRequest;
use App\DTOs\Pasien\PasienDTO;
use App\Services\Pasien\PasienService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PasienController extends Controller
{
    public function __construct(
        private readonly PasienService $pasienService
    ) {}

    public function index(Request $request): View
    {
        $search = $request->input('search');
        
        $pasiens = $this->pasienService->getAllPaginated($search, 10);
        return view('admisi.pasien.index', compact('pasiens'));
    }

    public function create(): View
    {
        return view('admisi.pasien.create');
    }

    public function store(StorePasienRequest $request): RedirectResponse
    {
        $dto = PasienDTO::fromRequest($request);
        $this->pasienService->create($dto);

        return redirect()->route('admisi.pasien.index')
            ->with('success', 'Data Pasien berhasil didaftarkan.');
    }

    public function edit(Pasien $pasien): View
    {
        return view('admisi.pasien.edit', compact('pasien'));
    }

    public function update(UpdatePasienRequest $request, Pasien $pasien): RedirectResponse
    {
        $dto = PasienDTO::fromRequest($request);
        $this->pasienService->update($pasien, $dto);

        return redirect()->route('admisi.pasien.index')
            ->with('success', 'Data Pasien berhasil diperbarui.');
    }

    public function destroy(Pasien $pasien): RedirectResponse
    {
        try {
            $this->pasienService->delete($pasien);
            return redirect()->route('admisi.pasien.index')
                ->with('success', 'Data Pasien berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->route('admisi.pasien.index')
                ->withErrors('Data Pasien tidak dapat dihapus karena sudah memiliki riwayat pendaftaran.');
        }
    }
}