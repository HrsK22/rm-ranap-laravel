<?php

namespace App\Http\Controllers\Perawat;

use App\Http\Controllers\Controller;
use App\Services\Cppt\CpptService;
use App\Http\Requests\Cppt\StoreCpptRequest;
use App\Http\Requests\Cppt\UpdateCpptRequest;
use App\DTOs\Cppt\CpptDTO;
use App\Models\Pendaftaran;
use App\Models\Cppt;
use Illuminate\Http\Request;

class CpptController extends Controller
{
    public function __construct(
        private CpptService $service
    ) {}

    public function index(Request $request)
    {
        $search = $request->query('search');
        $pendaftarans = $this->service->getActivePatients(10, $search);
        
        return view('perawat.cppt.index', compact('pendaftarans', 'search'));
    }

    public function show(Pendaftaran $pendaftaran)
    {
        $pendaftaran->load(['pasien', 'dpjp', 'kasur.ruangan']);
        $cppts = $this->service->getHistoryByPendaftaran($pendaftaran->id_pendaftaran);

        return view('perawat.cppt.show', compact('pendaftaran', 'cppts'));
    }

    public function create(Pendaftaran $pendaftaran)
    {
        $pendaftaran->load('pasien');
        return view('perawat.cppt.create', compact('pendaftaran'));
    }

    public function store(StoreCpptRequest $request, Pendaftaran $pendaftaran)
    {
        // Menyisipkan id_pendaftaran ke request agar StoreCpptRequest valid
        $request->merge(['id_pendaftaran' => $pendaftaran->id_pendaftaran]);
        
        $dto = CpptDTO::fromRequest($request);
        $this->service->create($dto);

        return redirect()->route('perawat.cppt.show', $pendaftaran->id_pendaftaran)
                         ->with('success', 'Catatan CPPT berhasil ditambahkan.');
    }

    public function edit(Pendaftaran $pendaftaran, Cppt $cppt)
    {
        $pendaftaran->load('pasien');
        return view('perawat.cppt.edit', compact('pendaftaran', 'cppt'));
    }

    public function update(UpdateCpptRequest $request, Pendaftaran $pendaftaran, Cppt $cppt)
    {
        // Instansiasi DTO manual karena id_pendaftaran dan id_user tetap
        $dto = new CpptDTO(
            id_pendaftaran: $cppt->id_pendaftaran,
            id_user: $cppt->id_user,
            waktu_catatan: $request->validated('waktu_catatan'),
            subjektif: $request->validated('subjektif'),
            objektif: $request->validated('objektif'),
            asesmen: $request->validated('asesmen'),
            plan: $request->validated('plan'),
            instruksi: $request->validated('instruksi')
        );

        $this->service->update($cppt->id_cppt, $dto);

        return redirect()->route('perawat.cppt.show', $pendaftaran->id_pendaftaran)
                         ->with('success', 'Catatan CPPT berhasil diperbarui.');
    }
}