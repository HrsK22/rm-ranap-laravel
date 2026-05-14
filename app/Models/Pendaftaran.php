<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pendaftaran extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pendaftarans';
    protected $primaryKey = 'id_pendaftaran';

    protected $fillable = [
        'no_registrasi',
        'id_pasien',
        'id_kasur',
        'id_dpjp',
        'tanggal_masuk',
        'tanggal_keluar',
        'status_perawatan',
    ];

    protected $casts = [
        'tanggal_masuk' => 'datetime',
        'tanggal_keluar' => 'datetime',
    ];

    // Relasi
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class, 'id_pasien', 'id_pasien');
    }

    public function kasur(): BelongsTo
    {
        return $this->belongsTo(Kasur::class, 'id_kasur', 'id_kasur');
    }

    public function dpjp(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_dpjp', 'id_user');
    }
}