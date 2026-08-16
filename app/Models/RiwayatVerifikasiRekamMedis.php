<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatVerifikasiRekamMedis extends Model
{
    use HasFactory;

    protected $table = 'riwayat_verifikasi_rekam_medis';
    protected $primaryKey = 'id_riwayat_verifikasi';

    protected $fillable = [
        'id_pendaftaran',
        'verified_by_dpjp',
        'verified_at_dpjp',
        'invalidated_at',
    ];

    protected $casts = [
        'verified_at_dpjp' => 'datetime',
        'invalidated_at' => 'datetime',
    ];

    /**
     * Pendaftaran yang diverifikasi.
     */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(
            Pendaftaran::class,
            'id_pendaftaran',
            'id_pendaftaran'
        );
    }

    /**
     * DPJP yang melakukan verifikasi Rekam Medis keseluruhan.
     */
    public function verifikatorDpjp(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'verified_by_dpjp',
            'id_user'
        );
    }

    /**
     * Mengecek apakah verifikasi ini masih berlaku.
     */
    public function isValid(): bool
    {
        return $this->invalidated_at === null;
    }
}