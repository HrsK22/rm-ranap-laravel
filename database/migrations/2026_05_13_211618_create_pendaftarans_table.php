<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftarans', function (Blueprint $table) {
            $table->id('id_pendaftaran');

            $table->string('no_registrasi')->unique();

            $table->unsignedBigInteger('id_pasien');
            $table->unsignedBigInteger('id_kasur');
            $table->unsignedBigInteger('id_dpjp');

            $table->dateTime('tanggal_masuk');
            $table->dateTime('tanggal_keluar')->nullable();

            $table->enum('status_perawatan', [
                'Dirawat',
                'Selesai',
                'Dibatalkan'
            ])->default('Dirawat');

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_pasien')
                ->references('id_pasien')
                ->on('pasiens');

            $table->foreign('id_kasur')
                ->references('id_kasur')
                ->on('kasurs');

            $table->foreign('id_dpjp')
                ->references('id_user')
                ->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftarans');
    }
};