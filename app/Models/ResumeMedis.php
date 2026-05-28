<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ResumeMedis extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'resume_mediss';
    protected $primaryKey = 'id_resume';

    protected $fillable = [
        'id_pendaftaran',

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

        // Data DPJP di MySQL
        'verified_by_dpjp',
        'verified_at_dpjp',

        // Data IPFS dan Blockchain saat DPJP submit Resume Medis
        'cid_ipfs',
        'tx_hash',
        'wallet_address_dpjp',
    ];

    protected $casts = [
        'verified_at_dpjp' => 'datetime',
    ];

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    public function dpjp(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_dpjp', 'id_user');
    }

    // Relasi Many-to-Many ke Diagnosis via tabel pivot custom
    public function diagnosis(): BelongsToMany
    {
        return $this->belongsToMany(
            Diagnosis::class,
            'resume_medis_dianosis', // Sesuai ejaan dbdiagram
            'id_resume',
            'id_diagnosis'
        );
    }

    // Relasi Many-to-Many ke Tindakan via tabel pivot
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