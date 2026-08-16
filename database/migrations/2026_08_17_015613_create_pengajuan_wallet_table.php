<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_wallet', function (Blueprint $table) {
            $table->id('id_pengajuan_wallet');

            // Kepala Ruangan yang mengajukan/pernah memiliki wallet.
            $table->unsignedBigInteger('id_user');

            // Jenis perubahan wallet pada smart contract.
            $table->enum('jenis', [
                'authorize',
                'replace',
                'revoke',
            ]);

            // Snapshot wallet sebelum dan sesudah pengajuan.
            $table->string('wallet_lama', 42)->nullable();
            $table->string('wallet_baru', 42)->nullable();

            // Status proses pengajuan.
            $table->enum('status', [
                'pending',
                'success',
                'rejected',
                'failed',
            ])->default('pending');

            // Admin yang memproses pengajuan.
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();

            // Transaction hash hanya ada jika terdapat
            // transaksi blockchain yang berhasil dikirim.
            $table->string('tx_hash', 66)->nullable()->unique();

            $table->timestamps();

            // Foreign key
            $table->foreign('id_user')
                ->references('id_user')
                ->on('users');

            $table->foreign('processed_by')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete();

            // Mempermudah pencarian pengajuan berdasarkan user dan status.
            $table->index(
                ['id_user', 'status'],
                'pengajuan_wallet_user_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_wallet');
    }
};