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

            $table->unsignedBigInteger('id_pendaftaran')
                ->unique()
                ->comment('Relasi ke pendaftaran rawat inap');

            // Status cache dari proses validasi blockchain.
            // Sumber kebenaran tetap smart contract.
            // Mapping smart contract:
            // 0 = ACTIVE
            // 1 = PENDING_KRM
            // 2 = FINALIZED
            // 3 = DESTROYED
            $table->enum('status_blockchain', [
                'active',
                'pending_krm',
                'finalized',
                'destroyed'
            ])->default('active');

            // Jejak Validasi Kepala Ruangan / Tahap 1
            $table->string('wallet_karu', 42)->nullable();
            $table->string('tx_hash_karu', 66)->nullable()->unique();
            $table->timestamp('verified_at_karu')->nullable();

            // Jejak Validasi Kepala Rekam Medis / Tahap 2 / Finalisasi
            $table->string('wallet_krm', 42)->nullable();
            $table->string('tx_hash_krm', 66)->nullable()->unique();
            $table->timestamp('verified_at_krm')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_pendaftaran')
                ->references('id_pendaftaran')
                ->on('pendaftarans');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekam_medis_blockchains');
    }
};