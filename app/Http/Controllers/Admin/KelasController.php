<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Http\Requests\Kelas\StoreKelasRequest;
use App\Http\Requests\Kelas\UpdateKelasRequest;
use App\DTOs\Kelas\KelasDTO;
use App\Services\Kelas\KelasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;

class KelasController extends Controller
{
    public function __construct(
        private readonly KelasService $kelasService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $kelass = $this->kelasService->getAllPaginated(
            perPage: 10,
            search: $search !== '' ? $search : null
        );

        return view('admin.kelas.index', compact(
            'kelass',
            'search'
        ));
    }

    public function create(): View
    {
        return view('admin.kelas.create');
    }

    public function store(StoreKelasRequest $request): RedirectResponse
    {
        $dto = KelasDTO::fromRequest($request);
        $this->kelasService->create($dto);

        return redirect()->route('admin.kelas.index')
            ->with('success', 'Data Kelas berhasil ditambahkan.');
    }

    public function edit(Kelas $kelas): View
    {
        return view('admin.kelas.edit', compact('kelas'));
    }

    public function update(UpdateKelasRequest $request, Kelas $kelas): RedirectResponse
    {
        $dto = KelasDTO::fromRequest($request);
        $this->kelasService->update($kelas, $dto);

        return redirect()->route('admin.kelas.index')
            ->with('success', 'Data Kelas berhasil diperbarui.');
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        $this->kelasService->delete($kelas);

        return redirect()->route('admin.kelas.index')
            ->with('success', 'Data Kelas berhasil dihapus.');
    }
}