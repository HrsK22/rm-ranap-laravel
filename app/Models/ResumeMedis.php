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

        // Penanda lokal koreksi Resume Medis
        // Sumber validasi utama tetap smart contract dan transaction hash blockchain
        'is_koreksi',
        'resume_id_asal',

        // Data DPJP di MySQL
        'verified_by_dpjp',
        'verified_at_dpjp',

        // Data IPFS dan Blockchain saat DPJP submit Resume Medis
        // Untuk Resume koreksi, tx_hash menyimpan transaction hash dari fungsi koreksiResume()
        'cid_ipfs',
        'tx_hash',
        'wallet_address_dpjp',
    ];

    protected $casts = [
        'verified_at_dpjp' => 'datetime',
        'is_koreksi' => 'boolean',
        'resume_id_asal' => 'integer',
    ];

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    public function dpjp(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_dpjp', 'id_user');
    }

    public function resumeAsal(): BelongsTo
    {
        return $this->belongsTo(ResumeMedis::class, 'resume_id_asal', 'id_resume');
    }

    public function koreksi(): HasOne
    {
        return $this->hasOne(ResumeMedis::class, 'resume_id_asal', 'id_resume');
    }

    public function isAktif(): bool
    {
        return !$this->koreksi()->exists();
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