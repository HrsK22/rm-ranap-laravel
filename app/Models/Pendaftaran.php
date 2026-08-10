<?php

namespace App\Models;

use App\Models\RiwayatVerifikasiRekamMedis;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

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

    /**
     * Pasien pada pendaftaran rawat inap.
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(
            Pasien::class,
            'id_pasien',
            'id_pasien'
        );
    }

    /**
     * Kasur yang digunakan pada pendaftaran rawat inap.
     */
    public function kasur(): BelongsTo
    {
        return $this->belongsTo(
            Kasur::class,
            'id_kasur',
            'id_kasur'
        );
    }

    /**
     * DPJP yang bertanggung jawab pada pendaftaran rawat inap.
     */
    public function dpjp(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'id_dpjp',
            'id_user'
        );
    }

    /**
     * Resume Medis aktif pada pendaftaran.
     *
     * Hanya Resume dengan is_active = true
     * yang dianggap sebagai versi saat ini.
     */
    public function resumeMedis(): HasOne
    {
        return $this->hasOne(
            ResumeMedis::class,
            'id_pendaftaran',
            'id_pendaftaran'
        )
            ->where('is_active', true)
            ->latestOfMany('id_resume');
    }

    /**
     * Seluruh versi Resume Medis pada pendaftaran,
     * termasuk versi asli dan seluruh koreksinya.
     */
    public function resumeMedisRiwayat(): HasMany
    {
        return $this->hasMany(
            ResumeMedis::class,
            'id_pendaftaran',
            'id_pendaftaran'
        )
            ->orderBy('versi');
    }

    /**
     * Seluruh CPPT pada pendaftaran,
     * termasuk versi aktif maupun versi lama.
     */
    public function cppts(): HasMany
    {
        return $this->hasMany(
            Cppt::class,
            'id_pendaftaran',
            'id_pendaftaran'
        );
    }

    /**
     * Seluruh CPPT aktif pada pendaftaran.
     *
     * Setiap nomor CPPT hanya menggunakan
     * versi yang memiliki is_active = true.
     */
    public function cpptsAktif(): HasMany
    {
        return $this->hasMany(
            Cppt::class,
            'id_pendaftaran',
            'id_pendaftaran'
        )
            ->where('is_active', true)
            ->orderBy('cppt_ke');
    }

    /**
     * Current state verifikasi blockchain
     * pada satu pendaftaran.
     */
    public function rekamMedisBlockchain(): HasOne
    {
        return $this->hasOne(
            RekamMedisBlockchain::class,
            'id_pendaftaran',
            'id_pendaftaran'
        );
    }

    /**
     * Seluruh histori verifikasi Karu dan KRM
     * pada pendaftaran.
     */
    public function riwayatVerifikasiRekamMedis(): HasMany
    {
        return $this->hasMany(
            RiwayatVerifikasiRekamMedis::class,
            'id_pendaftaran',
            'id_pendaftaran'
        )
            ->orderBy('verified_at');
    }
}