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

            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_pendaftaran')->references('id_pendaftaran')->on('pendaftarans');
            $table->foreign('id_user')->references('id_user')->on('users');
            $table->foreign('verified_by')->references('id_user')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cppts');
    }
};