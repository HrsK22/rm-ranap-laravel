<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tindakan;
use App\Http\Requests\Tindakan\StoreTindakanRequest;
use App\Http\Requests\Tindakan\UpdateTindakanRequest;
use App\DTOs\Tindakan\TindakanDTO;
use App\Services\Tindakan\TindakanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;

class TindakanController extends Controller
{
    public function __construct(
        private readonly TindakanService $tindakanService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $tindakans = $this->tindakanService->getAllPaginated(
            perPage: 10,
            search: $search !== '' ? $search : null
        );

        return view('admin.tindakan.index', compact(
            'tindakans',
            'search'
        ));
    }

    public function create(): View
    {
        return view('admin.tindakan.create');
    }

    public function store(StoreTindakanRequest $request): RedirectResponse
    {
        $dto = TindakanDTO::fromRequest($request);
        $this->tindakanService->create($dto);

        return redirect()->route('admin.tindakan.index')
            ->with('success', 'Data Kode Tindakan berhasil ditambahkan.');
    }

    public function edit(Tindakan $tindakan): View
    {
        return view('admin.tindakan.edit', compact('tindakan'));
    }

    public function update(UpdateTindakanRequest $request, Tindakan $tindakan): RedirectResponse
    {
        $dto = TindakanDTO::fromRequest($request);
        $this->tindakanService->update($tindakan, $dto);

        return redirect()->route('admin.tindakan.index')
            ->with('success', 'Data Kode Tindakan berhasil diperbarui.');
    }

    public function destroy(Tindakan $tindakan): RedirectResponse
    {
        try {
            $this->tindakanService->delete($tindakan);
            return redirect()->route('admin.tindakan.index')
                ->with('success', 'Data Kode Tindakan berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->route('admin.tindakan.index')
                ->withErrors('Data tidak dapat dihapus karena masih terkait dengan rekam medis pasien.');
        }
    }
}