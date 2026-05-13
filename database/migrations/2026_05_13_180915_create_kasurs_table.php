<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kasurs', function (Blueprint $table) {
            $table->id('id_kasur');
            $table->string('nomor_kasur');
            $table->unsignedBigInteger('id_ruangan');
            $table->enum('status', ['Tersedia', 'Terisi'])->default('Tersedia');
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('id_ruangan')
                  ->references('id_ruangan')
                  ->on('ruangans')
                  ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kasurs');
    }
};
