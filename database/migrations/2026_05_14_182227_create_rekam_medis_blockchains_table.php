<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekam_medis_blockchains', function (Blueprint $table) {
            $table->id('id_rm_blockchain');

            // Satu pendaftaran hanya memiliki satu proses
            // finalisasi Rekam Medis.
            $table->unsignedBigInteger('id_pendaftaran')->unique();

            // Verifikasi Rekam Medis keseluruhan oleh DPJP.
            // Dilakukan di MySQL sebelum finalisasi oleh Kepala Ruangan.
            $table->unsignedBigInteger('verified_by_dpjp')->nullable();
            $table->timestamp('verified_at_dpjp')->nullable();

            // Status proses finalisasi blockchain.
            $table->enum('status_finalisasi', [
                'idle',
                'processing',
                'submitted',
                'finalized',
            ])->default('idle');

            // Temporary lock selama proses finalisasi berlangsung.
            $table->timestamp('locked_at')->nullable();
            $table->uuid('lock_token')->nullable()->unique();

            // Data finalisasi oleh Kepala Ruangan.
            $table->unsignedBigInteger('finalized_by_karu')->nullable();
            $table->string('wallet_karu', 42)->nullable();

            // Bukti transaksi finalisasi Rekam Medis.
            $table->string('tx_hash', 66)->nullable()->unique();
            $table->timestamp('tx_submitted_at')->nullable();

            // Waktu finalisasi berdasarkan waktu blockchain.
            $table->timestamp('finalized_at')->nullable();

            $table->timestamps();

            // Foreign key
            $table->foreign('id_pendaftaran')
                ->references('id_pendaftaran')
                ->on('pendaftarans');

            $table->foreign('verified_by_dpjp')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('finalized_by_karu')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete();

            // Index untuk pencarian berdasarkan status finalisasi.
            $table->index(
                'status_finalisasi',
                'rekam_medis_blockchains_status_finalisasi_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekam_medis_blockchains');
    }
};