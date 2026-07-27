<?php

namespace App\Http\Controllers\Otoritas;

use App\Http\Controllers\Controller;
use App\Models\Pasien;
use App\Services\Arsip\ArsipRekamMedisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArsipRekamMedisController extends Controller
{
    public function __construct(
        private readonly ArsipRekamMedisService $arsipService
    ) {}

    /**
     * Menampilkan halaman daftar pasien yang memiliki arsip rekam medis finalized.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->getRawRole() !== 'Kepala Rekam Medis') {
            abort(403, 'Akses Ditolak: Hanya Kepala Rekam Medis yang dapat mengakses Arsip.');
        }

        $search = $request->query('search');

        $pasiens = $this->arsipService->getPaginatedPasienWithArsip(
            perPage: 10,
            search: $search
        );

        return view('otoritas.arsip.index', compact('pasiens', 'search'));
    }

    /**
     * Menampilkan daftar riwayat rawat inap finalized milik satu pasien.
     */
    public function riwayat(Request $request, Pasien $pasien): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->getRawRole() !== 'Kepala Rekam Medis') {
            abort(403, 'Akses Ditolak.');
        }

        $tahunQuery = $request->query('tahun');

        $tahun = is_string($tahunQuery)
            && preg_match('/^\d{4}$/', $tahunQuery)
                ? (int) $tahunQuery
                : null;

        $tahunTersedia = $this->arsipService
            ->getTahunRiwayatFinalByPasien($pasien->id_pasien);

        $riwayats = $this->arsipService->getRiwayatFinalByPasien(
            idPasien: $pasien->id_pasien,
            tahun: $tahun
        );

        return view(
            'otoritas.arsip.riwayat',
            compact(
                'pasien',
                'riwayats',
                'tahun',
                'tahunTersedia'
            )
        );
    }

    /**
     * Menampilkan detail arsip rekam medis final.
     *
     * Isi arsip diverifikasi melalui smart contract dan ditampilkan dari IPFS
     * berdasarkan CID yang telah tercatat pada blockchain.
     */
    public function show(Request $request, int $idPendaftaran): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->getRawRole() !== 'Kepala Rekam Medis') {
            abort(403, 'Akses Ditolak.');
        }

        $pendaftaran = $this->arsipService->getDetailPendaftaranFinal($idPendaftaran);

        return view('otoritas.arsip.show', compact('pendaftaran'));
    }
}