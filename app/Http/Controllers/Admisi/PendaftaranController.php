<?php

namespace App\Http\Controllers\Admisi;

use App\Http\Controllers\Controller;
use App\Services\Pendaftaran\PendaftaranService;
use App\Http\Requests\Pendaftaran\StorePendaftaranRequest;
use App\Http\Requests\Pendaftaran\UpdatePendaftaranRequest;
use App\DTOs\Pendaftaran\PendaftaranDTO;
use App\Models\Pendaftaran;
use App\Models\Pasien;
use App\Models\Kasur;
use App\Models\User;
use Illuminate\Http\Request;

class PendaftaranController extends Controller
{
    public function __construct(
        private PendaftaranService $service
    ) {}

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $statusOptions = [
            'Dirawat',
            'Pulang',
            'Dibatalkan',
        ];

        $status = trim((string) $request->query('status', ''));

        // Abaikan nilai status yang tidak sesuai pilihan sistem.
        if (!in_array($status, $statusOptions, true)) {
            $status = null;
        }

        $pendaftarans = $this->service->getPaginated(
            perPage: 10,
            search: $search !== '' ? $search : null,
            status: $status
        );

        return view('admisi.pendaftaran.index', compact(
            'pendaftarans',
            'search',
            'status',
            'statusOptions'
        ));
    }

    public function create()
    {
        $pasienAktifIds = Pendaftaran::query()
            ->where('status_perawatan', 'Dirawat')
            ->pluck('id_pasien');

        $pasiens = Pasien::query()
            ->whereNotIn('id_pasien', $pasienAktifIds)
            ->orderBy('nama_lengkap')
            ->get();

        $kasurs = Kasur::with('ruangan')
            ->where('status', 'Tersedia')
            ->get();

        $dpjps = User::where('role', 'DPJP')->get();

        return view('admisi.pendaftaran.create', compact(
            'pasiens',
            'kasurs',
            'dpjps'
        ));
    }

    public function store(StorePendaftaranRequest $request)
    {
        $dto = PendaftaranDTO::fromRequest($request);
        $this->service->create($dto);

        return redirect()->route('admisi.pendaftaran.index')->with('success', 'Pendaftaran berhasil dibuat.');
    }

    public function edit(int $id)
    {
        $pendaftaran = Pendaftaran::with('pasien')->findOrFail($id);
        $dpjps = User::where('role', 'DPJP')->get();
        
        // Ambil kasur tersedia + kasur yang sedang dipakai pasien ini saat ini
        $kasurs = Kasur::with('ruangan')
            ->where('status', 'Tersedia')
            ->orWhere('id_kasur', $pendaftaran->id_kasur)
            ->get();

        return view('admisi.pendaftaran.edit', compact('pendaftaran', 'kasurs', 'dpjps'));
    }

    public function update(UpdatePendaftaranRequest $request, int $id)
    {
        $pendaftaran = Pendaftaran::findOrFail($id);

        // Instansiasi DTO secara manual, gabungkan data lama (pasien & tgl) dengan data baru (kasur & dpjp)
        $dto = new PendaftaranDTO(
            id_pasien: $pendaftaran->id_pasien,
            id_kasur: $request->validated('id_kasur'),
            id_dpjp: $request->validated('id_dpjp'),
            tanggal_masuk: $pendaftaran->tanggal_masuk->toDateTimeString(),
            status_perawatan: $pendaftaran->status_perawatan
        );

        $this->service->update($id, $dto);

        return redirect()->route('admisi.pendaftaran.index')->with('success', 'Data Pendaftaran berhasil diperbarui.');
    }

    public function cancel(int $id)
    {
        $success = $this->service->cancelRegistration($id);
        
        if ($success) {
            return redirect()->route('admisi.pendaftaran.index')->with('success', 'Pendaftaran berhasil dibatalkan. Kasur telah tersedia kembali.');
        }

        return redirect()->route('admisi.pendaftaran.index')->with('error', 'Pendaftaran tidak dapat dibatalkan.');
    }
}