<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemusnahan_arsips', function (Blueprint $table) {
            $table->id('id_pemusnahan_arsip');

            $table->unsignedBigInteger('id_pendaftaran')
                ->comment('Relasi ke pendaftaran rawat inap yang arsipnya dimusnahkan');

            // Data transaksi pemusnahan pada smart contract
            $table->string('tx_hash_pemusnahan', 66)
                ->unique()
                ->comment('Transaction hash dari fungsi musnahkanArsip() pada smart contract');

            $table->string('wallet_krm', 42)
                ->comment('Wallet Kepala Rekam Medis yang melakukan pemusnahan arsip');

            $table->timestamp('waktu_pemusnahan')
                ->comment('Waktu pemusnahan arsip berdasarkan proses sistem');

            $table->text('alasan')
                ->comment('Alasan pemusnahan arsip rekam medis');

            // Penanda bahwa proses unpin dari Pinata telah dilakukan.
            // Sumber utama status pemusnahan tetap smart contract.
            $table->boolean('is_unpinned_from_pinata')
                ->default(false);

            $table->timestamp('unpinned_at')
                ->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_pendaftaran')
                ->references('id_pendaftaran')
                ->on('pendaftarans');

            $table->index('id_pendaftaran', 'pemusnahan_arsips_id_pendaftaran_index');
            $table->index('wallet_krm', 'pemusnahan_arsips_wallet_krm_index');
            $table->index('waktu_pemusnahan', 'pemusnahan_arsips_waktu_pemusnahan_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemusnahan_arsips');
    }
};