<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanWallet extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_wallet';
    protected $primaryKey = 'id_pengajuan_wallet';

    protected $fillable = [
        'id_user',
        'jenis',
        'wallet_lama',
        'wallet_baru',
        'status',
        'processed_by',
        'processed_at',
        'tx_hash',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
    ];

    /**
     * User/Kepala Ruangan yang memiliki pengajuan wallet.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'id_user',
            'id_user'
        );
    }

    /**
     * Admin yang memproses pengajuan wallet.
     */
    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'processed_by',
            'id_user'
        );
    }

    /**
     * Mengecek apakah pengajuan masih menunggu diproses.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Mengecek apakah proses pengajuan berhasil.
     */
    public function isSuccess(): bool
    {
        return $this->status === 'success';
    }
}