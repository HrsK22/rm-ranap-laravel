<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Cppt extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'cppts';
    protected $primaryKey = 'id_cppt';

    protected $fillable = [
        'id_pendaftaran',
        'id_user',
        'waktu_catatan',

        // Format SOAP
        'subjektif',
        'objektif',
        'asesmen',
        'plan',
        'instruksi',

        // Penanda lokal koreksi CPPT
        // Sumber validasi utama tetap smart contract dan transaction hash blockchain
        'is_koreksi',
        'cppt_id_asal',

        // Data IPFS dan Blockchain saat Perawat submit CPPT
        'cid_ipfs',
        'tx_hash',
        'wallet_address_perawat',
        'blockchain_cppt_index',

        // Data verifikasi DPJP di MySQL
        'verified_by',
        'verified_at',

        // Cache status verifikasi dari blockchain
        'is_verified_dpjp',

        // Data transaksi verifikasi DPJP di blockchain
        'wallet_address_dpjp',
        'tx_hash_verif_dpjp',
    ];

    protected $casts = [
        'waktu_catatan' => 'datetime',
        'verified_at' => 'datetime',
        'is_verified_dpjp' => 'boolean',
        'blockchain_cppt_index' => 'integer',
        'is_koreksi' => 'boolean',
        'cppt_id_asal' => 'integer',
    ];

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by', 'id_user');
    }

    public function cpptAsal(): BelongsTo
    {
        return $this->belongsTo(Cppt::class, 'cppt_id_asal', 'id_cppt');
    }

    public function koreksi(): HasOne
    {
        return $this->hasOne(Cppt::class, 'cppt_id_asal', 'id_cppt');
    }

    public function isAktif(): bool
    {
        return !$this->koreksi()->exists();
    }
}