<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekamMedisBlockchain extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'rekam_medis_blockchains';
    protected $primaryKey = 'id_rm_blockchain';

    protected $fillable = [
        'id_pendaftaran',

        // Cache status validasi blockchain
        'status_blockchain',

        // Jejak validasi Kepala Ruangan / Tahap 1
        'wallet_karu',
        'tx_hash_karu',
        'verified_at_karu',

        // Jejak validasi Kepala Rekam Medis / Tahap 2
        'wallet_krm',
        'tx_hash_krm',
        'verified_at_krm',
    ];

    protected $casts = [
        'verified_at_karu' => 'datetime',
        'verified_at_krm' => 'datetime',
    ];

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'id_pendaftaran', 'id_pendaftaran');
    }
}