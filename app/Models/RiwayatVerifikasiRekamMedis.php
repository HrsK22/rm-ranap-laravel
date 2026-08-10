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
        'tahap_verifikasi',
        'verified_by',
        'wallet_address',
        'tx_hash',
        'verified_at',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(
            Pendaftaran::class,
            'id_pendaftaran',
            'id_pendaftaran'
        );
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'verified_by',
            'id_user'
        );
    }
}