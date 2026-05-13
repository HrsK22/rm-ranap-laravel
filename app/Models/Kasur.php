<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kasur extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kasurs';
    protected $primaryKey = 'id_kasur';

    protected $fillable = [
        'nomor_kasur',
        'id_ruangan',
        'status',
    ];

    /**
     * Relasi: Sebuah Kasur berada di dalam satu Ruangan
     */
    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan', 'id_ruangan');
    }
}