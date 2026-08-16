<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekamMedisBlockchain extends Model
{
    use HasFactory;

    protected $table = 'rekam_medis_blockchains';
    protected $primaryKey = 'id_rm_blockchain';

    protected $fillable = [
        'id_pendaftaran',

        // Verifikasi Rekam Medis keseluruhan oleh DPJP
        'verified_by_dpjp',
        'verified_at_dpjp',

        // Status proses finalisasi blockchain
        'status_finalisasi',
        'locked_at',
        'lock_token',

        // Data finalisasi oleh Kepala Ruangan
        'finalized_by_karu',
        'wallet_karu',
        'tx_hash',
        'tx_submitted_at',
        'finalized_at',
    ];

    protected $casts = [
        'verified_at_dpjp' => 'datetime',
        'locked_at' => 'datetime',
        'tx_submitted_at' => 'datetime',
        'finalized_at' => 'datetime',
    ];

    /**
     * Pendaftaran yang memiliki proses finalisasi Rekam Medis ini.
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
     * Kepala Ruangan yang melakukan finalisasi Rekam Medis.
     */
    public function finalizerKaru(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'finalized_by_karu',
            'id_user'
        );
    }

    /**
     * Mengecek apakah Rekam Medis telah selesai difinalisasi.
     */
    public function isFinalized(): bool
    {
        return $this->status_finalisasi === 'finalized';
    }

    /**
     * Mengecek apakah Rekam Medis sedang terkunci
     * karena proses finalisasi blockchain.
     */
    public function isLocked(): bool
    {
        return in_array(
            $this->status_finalisasi,
            ['processing', 'submitted'],
            true
        );
    }
}