<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ResumeMedis extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'resume_mediss';
    protected $primaryKey = 'id_resume';

    protected $fillable = [
        'id_pendaftaran',

        // Identitas versi Resume Medis
        'versi',
        'is_active',

        // Data Resume Medis
        'indikasi_dirawat',
        'diagnosa_masuk',
        'ringkasan_riwayat_penyakit',
        'pemeriksaan_fisik',
        'lab_usg_ekg_ctg',
        'alergi',
        'diet',
        'instruksi_edukasi',
        'terapi_selama_dirawat',
        'cara_pulang',

        // Penanda koreksi Resume Medis
        'is_koreksi',
        'resume_id_asal',

        // Data pengesahan DPJP di MySQL
        'verified_by_dpjp',
        'verified_at_dpjp',

        // Bukti transaksi blockchain
        'tx_hash',
        'wallet_address_dpjp',
    ];

    protected $casts = [
        'versi' => 'integer',
        'is_active' => 'boolean',

        'is_koreksi' => 'boolean',
        'resume_id_asal' => 'integer',

        'verified_at_dpjp' => 'datetime',
    ];

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(
            Pendaftaran::class,
            'id_pendaftaran',
            'id_pendaftaran'
        );
    }

    /**
     * DPJP yang membuat/mengesahkan Resume Medis.
     */
    public function dpjp(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'verified_by_dpjp',
            'id_user'
        );
    }

    /**
     * Versi Resume sebelumnya yang menjadi asal koreksi.
     *
     * Contoh:
     * Resume V2 -> resume_id_asal menunjuk Resume V1.
     */
    public function resumeAsal(): BelongsTo
    {
        return $this->belongsTo(
            ResumeMedis::class,
            'resume_id_asal',
            'id_resume'
        );
    }

    /**
     * Versi koreksi langsung dari Resume ini.
     *
     * Contoh:
     * Resume V1 -> memiliki koreksi Resume V2.
     */
    public function koreksi(): HasOne
    {
        return $this->hasOne(
            ResumeMedis::class,
            'resume_id_asal',
            'id_resume'
        );
    }

    /**
     * Mengecek apakah Resume Medis ini merupakan versi aktif.
     *
     * Sumber status aktif menggunakan kolom is_active.
     */
    public function isAktif(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Diagnosis yang tercatat pada versi Resume Medis ini.
     */
    public function diagnosis(): BelongsToMany
    {
        return $this->belongsToMany(
            Diagnosis::class,
            'resume_medis_dianosis',
            'id_resume',
            'id_diagnosis'
        );
    }

    /**
     * Tindakan yang tercatat pada versi Resume Medis ini.
     */
    public function tindakan(): BelongsToMany
    {
        return $this->belongsToMany(
            Tindakan::class,
            'resume_medis_tindakan',
            'id_resume',
            'id_tindakan'
        );
    }
}