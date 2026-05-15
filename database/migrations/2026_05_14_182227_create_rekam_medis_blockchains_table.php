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
            $table->unsignedBigInteger('id_pendaftaran')->unique()->comment('Kunci relasi ke seluruh data pasien');

            // -- Jejak Verifikasi Karu (Maker / Verifikator 1) --
            $table->string('cid_ipfs', 255)->nullable();
            $table->string('wallet_karu', 255)->nullable();
            $table->string('tx_hash_karu', 255)->nullable();
            $table->timestamp('verified_at_karu')->nullable();

            // -- Jejak Verifikasi KRM (Checker / Verifikator 2) --
            $table->string('wallet_krm', 255)->nullable();
            $table->string('tx_hash_krm', 255)->nullable();
            $table->timestamp('verified_at_krm')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_pendaftaran')->references('id_pendaftaran')->on('pendaftarans');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekam_medis_blockchains');
    }
};