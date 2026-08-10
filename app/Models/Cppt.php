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

        // Identitas CPPT
        'cppt_ke',
        'versi',
        'is_active',

        'waktu_catatan',

        // Format SOAP
        'subjektif',
        'objektif',
        'asesmen',
        'plan',
        'instruksi',

        // Penanda koreksi CPPT
        'is_koreksi',
        'cppt_id_asal',

        // Bukti transaksi pencatatan CPPT di blockchain
        'tx_hash',
        'wallet_address_perawat',

        // Data verifikasi DPJP di MySQL
        'verified_by',
        'verified_at',

        // Cache status verifikasi DPJP
        'is_verified_dpjp',

        // Bukti transaksi verifikasi DPJP di blockchain
        'wallet_address_dpjp',
        'tx_hash_verif_dpjp',
    ];

    protected $casts = [
        'cppt_ke' => 'integer',
        'versi' => 'integer',
        'is_active' => 'boolean',

        'waktu_catatan' => 'datetime',

        'is_koreksi' => 'boolean',
        'cppt_id_asal' => 'integer',

        'verified_at' => 'datetime',
        'is_verified_dpjp' => 'boolean',
    ];

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(
            Pendaftaran::class,
            'id_pendaftaran',
            'id_pendaftaran'
        );
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'id_user',
            'id_user'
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

    /**
     * Versi CPPT sebelumnya yang menjadi asal koreksi.
     *
     * Contoh:
     * CPPT 1 V2 -> cppt_id_asal menunjuk CPPT 1 V1
     */
    public function cpptAsal(): BelongsTo
    {
        return $this->belongsTo(
            Cppt::class,
            'cppt_id_asal',
            'id_cppt'
        );
    }

    /**
     * Versi koreksi langsung dari CPPT ini.
     *
     * Contoh:
     * CPPT 1 V1 -> memiliki koreksi CPPT 1 V2
     */
    public function koreksi(): HasOne
    {
        return $this->hasOne(
            Cppt::class,
            'cppt_id_asal',
            'id_cppt'
        );
    }

    /**
     * Mengecek apakah CPPT ini merupakan versi aktif.
     *
     * Sumber status aktif menggunakan kolom is_active,
     * bukan lagi keberadaan relasi koreksi.
     */
    public function isAktif(): bool
    {
        return (bool) $this->is_active;
    }
}