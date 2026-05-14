<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cppt extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'cppts';
    protected $primaryKey = 'id_cppt';

    // PASTIKAN FIELD INI SEMUA TERCANTUM
    protected $fillable = [
        'id_pendaftaran',
        'id_user',
        'waktu_catatan',
        'subjektif',
        'objektif',
        'asesmen',
        'plan',
        'instruksi',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'waktu_catatan' => 'datetime',
        'verified_at' => 'datetime',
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
}