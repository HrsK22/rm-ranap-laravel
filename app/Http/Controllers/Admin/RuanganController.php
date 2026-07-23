<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ruangan;
use App\Models\Kelas;
use App\Http\Requests\Ruangan\StoreRuanganRequest;
use App\Http\Requests\Ruangan\UpdateRuanganRequest;
use App\DTOs\Ruangan\RuanganDTO;
use App\Services\Ruangan\RuanganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;

class RuanganController extends Controller
{
    public function __construct(
        private readonly RuanganService $ruanganService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $kelasId = $request->integer('kelas');

        $kelasOptions = $this->ruanganService->getKelasOptions();

        // Abaikan nilai filter yang tidak terdapat pada data kelas.
        if (
            $kelasId > 0
            && !$kelasOptions->contains('id_kelas', $kelasId)
        ) {
            $kelasId = 0;
        }

        $ruangans = $this->ruanganService->getAllPaginated(
            perPage: 10,
            search: $search !== '' ? $search : null,
            kelasId: $kelasId > 0 ? $kelasId : null
        );

        return view('admin.ruangan.index', compact(
            'ruangans',
            'search',
            'kelasId',
            'kelasOptions'
        ));
    }

    public function create(): View
    {
        // Mengambil master data kelas untuk dropdown
        $kelass = Kelas::orderBy('nama_kelas')->get();
        return view('admin.ruangan.create', compact('kelass'));
    }

    public function store(StoreRuanganRequest $request): RedirectResponse
    {
        $dto = RuanganDTO::fromRequest($request);
        $this->ruanganService->create($dto);

        return redirect()->route('admin.ruangan.index')
            ->with('success', 'Data Ruangan berhasil ditambahkan.');
    }

    public function edit(Ruangan $ruangan): View
    {
        $kelass = Kelas::orderBy('nama_kelas')->get();
        return view('admin.ruangan.edit', compact('ruangan', 'kelass'));
    }

    public function update(UpdateRuanganRequest $request, Ruangan $ruangan): RedirectResponse
    {
        $dto = RuanganDTO::fromRequest($request);
        $this->ruanganService->update($ruangan, $dto);

        return redirect()->route('admin.ruangan.index')
            ->with('success', 'Data Ruangan berhasil diperbarui.');
    }

    public function destroy(Ruangan $ruangan): RedirectResponse
    {
        // Mencegah error jika masih ada relasi dengan tabel kasur
        try {
            $this->ruanganService->delete($ruangan);
            return redirect()->route('admin.ruangan.index')
                ->with('success', 'Data Ruangan berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->route('admin.ruangan.index')
                ->withErrors('Data Ruangan tidak dapat dihapus karena masih digunakan.');
        }
    }
}