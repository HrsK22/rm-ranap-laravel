<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cppts', function (Blueprint $table) {
            $table->id('id_cppt');

            $table->unsignedBigInteger('id_pendaftaran');
            $table->unsignedBigInteger('id_user');

            $table->dateTime('waktu_catatan');

            // Format SOAP
            $table->text('subjektif')->nullable();
            $table->text('objektif')->nullable();
            $table->text('asesmen')->nullable();
            $table->text('plan')->nullable();
            $table->text('instruksi')->nullable();

            // Data IPFS dan Blockchain saat Perawat submit CPPT
            $table->string('cid_ipfs')->nullable();
            $table->string('tx_hash', 66)->nullable()->unique();
            $table->string('wallet_address_perawat', 42)->nullable();

            // Index CPPT di array smart contract
            // Dipakai saat DPJP memanggil verifyCPPTByDPJP(noRegistrasi, cpptIndex)
            $table->unsignedInteger('blockchain_cppt_index')->nullable();

            // Data verifikasi DPJP di MySQL
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();

            // Cache status verifikasi dari blockchain
            // Sumber kebenaran tetap smart contract, bukan kolom ini
            $table->boolean('is_verified_dpjp')->default(false);

            // Data transaksi verifikasi DPJP di blockchain
            $table->string('wallet_address_dpjp', 42)->nullable();
            $table->string('tx_hash_verif_dpjp', 66)->nullable()->unique();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_pendaftaran')
                ->references('id_pendaftaran')
                ->on('pendaftarans');

            $table->foreign('id_user')
                ->references('id_user')
                ->on('users');

            $table->foreign('verified_by')
                ->references('id_user')
                ->on('users');

            $table->unique(
                ['id_pendaftaran', 'blockchain_cppt_index'],
                'cppts_pendaftaran_blockchain_index_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cppts');
    }
};