<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $primaryKey = 'id_user';

    protected $fillable = [
        'nip',
        'nama_lengkap',
        'email',
        'password',
        'role',
        'wallet_address',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Jembatan role database dengan role yang digunakan
     * pada komponen aplikasi saat ini.
     */
    public function getRoleAttribute($value)
    {
        return match ($value) {
            'Admin' => 'admin',
            'Admisi' => 'admisi',
            'Perawat' => 'perawat',
            'DPJP' => 'dokter',
            'Kepala Ruangan', 'Kepala Rekam Medis' => 'otoritas',
            default => strtolower($value),
        };
    }

    /**
     * Mendapatkan nilai role asli dari database.
     */
    public function getRawRole()
    {
        return $this->attributes['role'] ?? null;
    }

    /**
     * Histori verifikasi Rekam Medis keseluruhan
     * yang dilakukan user sebagai DPJP.
     */
    public function riwayatVerifikasiRekamMedis(): HasMany
    {
        return $this->hasMany(
            RiwayatVerifikasiRekamMedis::class,
            'verified_by_dpjp',
            'id_user'
        );
    }

    /**
     * Rekam Medis yang diverifikasi keseluruhan
     * oleh user sebagai DPJP.
     */
    public function rekamMedisDiverifikasiDpjp(): HasMany
    {
        return $this->hasMany(
            RekamMedisBlockchain::class,
            'verified_by_dpjp',
            'id_user'
        );
    }

    /**
     * Rekam Medis yang difinalisasi
     * oleh user sebagai Kepala Ruangan.
     */
    public function rekamMedisDifinalisasiKaru(): HasMany
    {
        return $this->hasMany(
            RekamMedisBlockchain::class,
            'finalized_by_karu',
            'id_user'
        );
    }

    /**
     * Seluruh pengajuan wallet milik user.
     */
    public function pengajuanWallet(): HasMany
    {
        return $this->hasMany(
            PengajuanWallet::class,
            'id_user',
            'id_user'
        );
    }

    /**
     * Seluruh pengajuan wallet yang diproses
     * oleh user sebagai Admin.
     */
    public function pengajuanWalletDiproses(): HasMany
    {
        return $this->hasMany(
            PengajuanWallet::class,
            'processed_by',
            'id_user'
        );
    }
}