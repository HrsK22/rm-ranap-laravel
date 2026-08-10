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

            // Tahap verifikasi rekam medis.
            // karu = verifikasi Kepala Ruangan
            // krm  = verifikasi Kepala Rekam Medis / finalisasi
            $table->enum('tahap_verifikasi', [
                'karu',
                'krm',
            ]);

            // User Laravel yang melakukan transaksi.
            // Nullable agar histori tetap tersimpan jika user dihapus.
            $table->unsignedBigInteger('verified_by')->nullable();

            // Wallet yang menandatangani transaksi blockchain.
            $table->string('wallet_address', 42);

            // Transaction hash sebagai bukti transaksi blockchain.
            $table->string('tx_hash', 66)->unique();

            // Waktu transaksi/verifikasi berhasil.
            $table->timestamp('verified_at');

            $table->timestamps();

            // Foreign key
            $table->foreign('id_pendaftaran')
                ->references('id_pendaftaran')
                ->on('pendaftarans');

            $table->foreign('verified_by')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete();

            // Mempermudah pengambilan seluruh histori verifikasi
            // berdasarkan pendaftaran dan tahap.
            $table->index(
                ['id_pendaftaran', 'tahap_verifikasi'],
                'riwayat_verifikasi_pendaftaran_tahap_index'
            );

            // Mempermudah pengurutan histori berdasarkan waktu.
            $table->index(
                ['id_pendaftaran', 'verified_at'],
                'riwayat_verifikasi_pendaftaran_waktu_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_verifikasi_rekam_medis');
    }
};