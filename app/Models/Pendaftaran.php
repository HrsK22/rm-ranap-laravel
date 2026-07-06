<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pendaftaran extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pendaftarans';
    protected $primaryKey = 'id_pendaftaran';

    protected $fillable = [
        'no_registrasi',
        'id_pasien',
        'id_kasur',
        'id_dpjp',
        'tanggal_masuk',
        'tanggal_keluar',
        'status_perawatan',
    ];

    protected $casts = [
        'tanggal_masuk' => 'datetime',
        'tanggal_keluar' => 'datetime',
    ];

    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class, 'id_pasien', 'id_pasien');
    }

    public function kasur(): BelongsTo
    {
        return $this->belongsTo(Kasur::class, 'id_kasur', 'id_kasur');
    }

    public function dpjp(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_dpjp', 'id_user');
    }

    /**
     * Resume Medis aktif.
     *
     * Jika Resume Medis sudah dikoreksi, maka resume lama tidak dianggap aktif.
     * Relasi ini mengambil Resume Medis yang belum memiliki koreksi lanjutan.
     */
    public function resumeMedis(): HasOne
    {
        return $this->hasOne(ResumeMedis::class, 'id_pendaftaran', 'id_pendaftaran')
            ->whereDoesntHave('koreksi')
            ->latestOfMany('id_resume');
    }

    /**
     * Seluruh riwayat Resume Medis, termasuk resume awal dan seluruh koreksinya.
     */
    public function resumeMedisRiwayat(): HasMany
    {
        return $this->hasMany(ResumeMedis::class, 'id_pendaftaran', 'id_pendaftaran')
            ->orderBy('id_resume');
    }

    public function cppts(): HasMany
    {
        return $this->hasMany(Cppt::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /**
     * CPPT aktif.
     *
     * CPPT lama yang sudah memiliki koreksi tidak ditampilkan sebagai CPPT aktif.
     */
    public function cpptsAktif(): HasMany
    {
        return $this->hasMany(Cppt::class, 'id_pendaftaran', 'id_pendaftaran')
            ->whereDoesntHave('koreksi')
            ->orderBy('waktu_catatan');
    }

    public function rekamMedisBlockchain(): HasOne
    {
        return $this->hasOne(RekamMedisBlockchain::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    public function pemusnahanArsip(): HasOne
    {
        return $this->hasOne(PemusnahanArsip::class, 'id_pendaftaran', 'id_pendaftaran');
    }
}