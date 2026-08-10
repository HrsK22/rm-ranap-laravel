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

            // Identitas CPPT dalam satu pendaftaran.
            // Contoh:
            // CPPT 1 V1 = dokumen asli
            // CPPT 1 V2 = koreksi dari CPPT 1 V1
            $table->unsignedInteger('cppt_ke');
            $table->unsignedInteger('versi')->default(1);

            // Hanya versi terbaru dari setiap nomor CPPT yang aktif.
            $table->boolean('is_active')->default(true);

            $table->dateTime('waktu_catatan');

            // Format SOAP
            $table->text('subjektif')->nullable();
            $table->text('objektif')->nullable();
            $table->text('asesmen')->nullable();
            $table->text('plan')->nullable();
            $table->text('instruksi')->nullable();

            // Penanda koreksi CPPT.
            // false = versi asli
            // true  = versi hasil koreksi
            $table->boolean('is_koreksi')->default(false);

            // Referensi ke versi CPPT sebelumnya yang dikoreksi.
            // Null untuk CPPT versi pertama.
            $table->unsignedBigInteger('cppt_id_asal')->nullable();

            // Bukti transaksi pencatatan CPPT pada blockchain.
            // Untuk versi asli berasal dari catatCPPT().
            // Untuk versi koreksi berasal dari koreksiCPPT().
            $table->string('tx_hash', 66)->nullable()->unique();
            $table->string('wallet_address_perawat', 42)->nullable();

            // Data verifikasi DPJP di MySQL.
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();

            // Cache status verifikasi DPJP dari blockchain.
            // Sumber kebenaran utama tetap smart contract.
            $table->boolean('is_verified_dpjp')->default(false);

            // Bukti transaksi verifikasi DPJP pada blockchain.
            $table->string('wallet_address_dpjp', 42)->nullable();
            $table->string('tx_hash_verif_dpjp', 66)->nullable()->unique();

            $table->timestamps();
            $table->softDeletes();

            // Foreign key
            $table->foreign('id_pendaftaran')
                ->references('id_pendaftaran')
                ->on('pendaftarans');

            $table->foreign('id_user')
                ->references('id_user')
                ->on('users');

            $table->foreign('verified_by')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('cppt_id_asal')
                ->references('id_cppt')
                ->on('cppts')
                ->nullOnDelete();

            // Setiap versi CPPT dalam satu pendaftaran harus unik.
            $table->unique(
                ['id_pendaftaran', 'cppt_ke', 'versi'],
                'cppts_pendaftaran_cppt_ke_versi_unique'
            );

            // Index untuk pencarian histori dan versi aktif.
            $table->index(
                ['id_pendaftaran', 'cppt_ke'],
                'cppts_pendaftaran_cppt_ke_index'
            );

            $table->index(
                ['id_pendaftaran', 'is_active'],
                'cppts_pendaftaran_is_active_index'
            );

            $table->index(
                'cppt_id_asal',
                'cppts_cppt_id_asal_index'
            );

            $table->index(
                'is_koreksi',
                'cppts_is_koreksi_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cppts');
    }
};