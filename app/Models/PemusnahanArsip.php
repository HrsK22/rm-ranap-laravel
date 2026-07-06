<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemusnahanArsip extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pemusnahan_arsips';
    protected $primaryKey = 'id_pemusnahan_arsip';

    protected $fillable = [
        'id_pendaftaran',

        // Data transaksi pemusnahan pada smart contract
        'tx_hash_pemusnahan',
        'wallet_krm',
        'waktu_pemusnahan',
        'alasan',

        // Status proses unpin dari Pinata
        // Sumber utama status pemusnahan tetap smart contract
        'is_unpinned_from_pinata',
        'unpinned_at',
    ];

    protected $casts = [
        'waktu_pemusnahan' => 'datetime',
        'is_unpinned_from_pinata' => 'boolean',
        'unpinned_at' => 'datetime',
    ];

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'id_pendaftaran', 'id_pendaftaran');
    }
}