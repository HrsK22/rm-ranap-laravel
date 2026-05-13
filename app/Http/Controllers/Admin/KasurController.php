<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kasur;
use App\Models\Ruangan;
use App\Http\Requests\Kasur\StoreKasurRequest;
use App\Http\Requests\Kasur\UpdateKasurRequest;
use App\DTOs\Kasur\KasurDTO;
use App\Services\Kasur\KasurService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KasurController extends Controller
{
    public function __construct(
        private readonly KasurService $kasurService
    ) {}

    public function index(): View
    {
        $kasurs = $this->kasurService->getAllPaginated(10);
        return view('admin.kasur.index', compact('kasurs'));
    }

    public function create(): View
    {
        // Mengambil data ruangan beserta kelasnya untuk memperjelas opsi dropdown
        $ruangans = Ruangan::with('kelas')->orderBy('nama_ruangan')->get();
        return view('admin.kasur.create', compact('ruangans'));
    }

    public function store(StoreKasurRequest $request): RedirectResponse
    {
        $dto = KasurDTO::fromRequest($request);
        $this->kasurService->create($dto);

        return redirect()->route('admin.kasur.index')
            ->with('success', 'Data Kasur berhasil ditambahkan.');
    }

    public function edit(Kasur $kasur): View
    {
        $ruangans = Ruangan::with('kelas')->orderBy('nama_ruangan')->get();
        return view('admin.kasur.edit', compact('kasur', 'ruangans'));
    }

    public function update(UpdateKasurRequest $request, Kasur $kasur): RedirectResponse
    {
        $dto = KasurDTO::fromRequest($request);
        $this->kasurService->update($kasur, $dto);

        return redirect()->route('admin.kasur.index')
            ->with('success', 'Data Kasur berhasil diperbarui.');
    }

    public function destroy(Kasur $kasur): RedirectResponse
    {
        try {
            $this->kasurService->delete($kasur);
            return redirect()->route('admin.kasur.index')
                ->with('success', 'Data Kasur berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->route('admin.kasur.index')
                ->withErrors('Data Kasur tidak dapat dihapus karena masih terkait dengan data Pendaftaran.');
        }
    }
}