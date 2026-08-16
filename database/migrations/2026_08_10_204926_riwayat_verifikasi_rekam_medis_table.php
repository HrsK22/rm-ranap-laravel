<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_verifikasi_rekam_medis', function (Blueprint $table) {
            $table->id('id_riwayat_verifikasi');

            // Pendaftaran/rawat inap yang diverifikasi.
            $table->unsignedBigInteger('id_pendaftaran');

            // DPJP yang melakukan verifikasi Rekam Medis keseluruhan.
            $table->unsignedBigInteger('verified_by_dpjp')->nullable();

            // Waktu verifikasi Rekam Medis oleh DPJP.
            $table->timestamp('verified_at_dpjp');

            // Diisi jika verifikasi ini menjadi tidak berlaku,
            // misalnya karena terjadi koreksi CPPT atau Resume.
            $table->timestamp('invalidated_at')->nullable();

            $table->timestamps();

            // Foreign key
            $table->foreign('id_pendaftaran')
                ->references('id_pendaftaran')
                ->on('pendaftarans');

            $table->foreign('verified_by_dpjp')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete();

            // Mempermudah pengambilan histori verifikasi per pendaftaran.
            $table->index(
                ['id_pendaftaran', 'verified_at_dpjp'],
                'riwayat_verifikasi_pendaftaran_waktu_index'
            );

            // Mempermudah pencarian verifikasi yang masih valid.
            $table->index(
                ['id_pendaftaran', 'invalidated_at'],
                'riwayat_verifikasi_pendaftaran_invalidated_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_verifikasi_rekam_medis');
    }
};