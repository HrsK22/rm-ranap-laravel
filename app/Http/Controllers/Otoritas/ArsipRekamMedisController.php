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
     *
     * Arsip dengan status destroyed tidak ditampilkan sebagai arsip aktif.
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
     *
     * Riwayat destroyed tidak ditampilkan sebagai arsip aktif jika service memang memfilter destroyed.
     */
    public function riwayat(Request $request, Pasien $pasien): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->getRawRole() !== 'Kepala Rekam Medis') {
            abort(403, 'Akses Ditolak.');
        }

        $riwayats = $this->arsipService->getRiwayatFinalByPasien($pasien->id_pasien);

        return view('otoritas.arsip.riwayat', compact('pasien', 'riwayats'));
    }

    /**
     * Menampilkan detail arsip rekam medis.
     *
     * Jika status masih finalized, isi arsip diverifikasi ke smart contract dan IPFS.
     * Jika status sudah destroyed, halaman tetap dibuka untuk menampilkan audit pemusnahan,
     * bukan menampilkan isi klinis.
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