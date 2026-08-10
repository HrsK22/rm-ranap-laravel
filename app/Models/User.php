<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\RiwayatVerifikasiRekamMedis;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Primary key dari tabel (Sesuai dbdiagram)
     */
    protected $primaryKey = 'id_user';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nip',
        'nama_lengkap',
        'email',
        'password',
        'role',
        'wallet_address',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * ACCESSSOR: Jembatan Web2 Role dengan Komponen Sidebar.
     * Tabel DB menggunakan format "DPJP", "Kepala Ruangan" (sesuai dbdiagram),
     * Namun komponen Sidebar memanggil Auth::user()->role === 'dokter'/'otoritas'.
     * Accessor ini mengkonversi nilai saat dibaca oleh view Blade.
     */
    public function getRoleAttribute($value)
    {
        // Hanya memanipulasi string saat diakses agar tidak merusak proses insert ke DB Enum
        $mappedRole = match($value) {
            'Admin' => 'admin',
            'Admisi' => 'admisi',
            'Perawat' => 'perawat',
            'DPJP' => 'dokter',
            'Kepala Ruangan', 'Kepala Rekam Medis' => 'otoritas',
            default => strtolower($value)
        };

        return $mappedRole;
    }

    /**
     * Mendapatkan raw value role (jika dibutuhkan untuk verifikasi DB/Web3)
     */
    public function getRawRole()
    {
        return $this->attributes['role'] ?? null;
    }

    /**
     * Seluruh riwayat verifikasi rekam medis
     * yang dilakukan oleh user sebagai Karu atau KRM.
     */
    public function riwayatVerifikasiRekamMedis(): HasMany
    {
        return $this->hasMany(
            RiwayatVerifikasiRekamMedis::class,
            'verified_by',
            'id_user'
        );
    }
}