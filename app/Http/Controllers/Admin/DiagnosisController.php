<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Diagnosis;
use App\Http\Requests\Diagnosis\StoreDiagnosisRequest;
use App\Http\Requests\Diagnosis\UpdateDiagnosisRequest;
use App\DTOs\Diagnosis\DiagnosisDTO;
use App\Services\Diagnosis\DiagnosisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;

class DiagnosisController extends Controller
{
    public function __construct(
        private readonly DiagnosisService $diagnosisService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $diagnosis_data = $this->diagnosisService->getAllPaginated(
            perPage: 10,
            search: $search !== '' ? $search : null
        );

        return view('admin.diagnosis.index', compact(
            'diagnosis_data',
            'search'
        ));
    }

    public function create(): View
    {
        return view('admin.diagnosis.create');
    }

    public function store(StoreDiagnosisRequest $request): RedirectResponse
    {
        $dto = DiagnosisDTO::fromRequest($request);
        $this->diagnosisService->create($dto);

        return redirect()->route('admin.diagnosis.index')
            ->with('success', 'Data Kode Diagnosis berhasil ditambahkan.');
    }

    public function edit(Diagnosis $diagnosis): View
    {
        return view('admin.diagnosis.edit', compact('diagnosis'));
    }

    public function update(UpdateDiagnosisRequest $request, Diagnosis $diagnosis): RedirectResponse
    {
        $dto = DiagnosisDTO::fromRequest($request);
        $this->diagnosisService->update($diagnosis, $dto);

        return redirect()->route('admin.diagnosis.index')
            ->with('success', 'Data Kode Diagnosis berhasil diperbarui.');
    }

    public function destroy(Diagnosis $diagnosis): RedirectResponse
    {
        try {
            $this->diagnosisService->delete($diagnosis);
            return redirect()->route('admin.diagnosis.index')
                ->with('success', 'Data Kode Diagnosis berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->route('admin.diagnosis.index')
                ->withErrors('Data tidak dapat dihapus karena masih terkait dengan rekam medis pasien.');
        }
    }
}