<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel Utama Resume Medis
        Schema::create('resume_mediss', function (Blueprint $table) {
            $table->id('id_resume');

            // Satu pendaftaran hanya memiliki satu Resume Medis
            $table->unsignedBigInteger('id_pendaftaran')->unique();

            $table->text('indikasi_dirawat')->nullable();
            $table->string('diagnosa_masuk', 255)->nullable();
            $table->text('ringkasan_riwayat_penyakit')->nullable();
            $table->text('pemeriksaan_fisik')->nullable();
            $table->text('lab_usg_ekg_ctg')->nullable();
            $table->string('alergi', 255)->nullable();
            $table->string('diet', 255)->nullable();
            $table->text('instruksi_edukasi')->nullable();
            $table->text('terapi_selama_dirawat')->nullable();

            $table->enum('cara_pulang', [
                'Sembuh',
                'Membaik',
                'Pulang atas permintaan sendiri',
                'Meninggal',
                'Pindah rumah sakit'
            ])->nullable();

            // Data DPJP di MySQL
            $table->unsignedBigInteger('verified_by_dpjp')->nullable();
            $table->timestamp('verified_at_dpjp')->nullable();

            // Data IPFS dan Blockchain saat DPJP submit Resume Medis
            $table->string('cid_ipfs')->nullable();
            $table->string('tx_hash', 66)->nullable()->unique();
            $table->string('wallet_address_dpjp', 42)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_pendaftaran')
                ->references('id_pendaftaran')
                ->on('pendaftarans');

            $table->foreign('verified_by_dpjp')
                ->references('id_user')
                ->on('users');
        });

        // Tabel Pivot Diagnosis (Mengikuti ejaan 'dianosis' dari dbdiagram Anda)
        Schema::create('resume_medis_dianosis', function (Blueprint $table) {
            $table->id('id_resume_dianosis');

            $table->unsignedBigInteger('id_resume');
            $table->unsignedBigInteger('id_diagnosis');

            $table->timestamps();

            $table->foreign('id_resume')
                ->references('id_resume')
                ->on('resume_mediss')
                ->onDelete('cascade');

            $table->foreign('id_diagnosis')
                ->references('id_diagnosis')
                ->on('diagnosis');
        });

        // Tabel Pivot Tindakan
        Schema::create('resume_medis_tindakan', function (Blueprint $table) {
            $table->id('id_resume_tindakan');

            $table->unsignedBigInteger('id_resume');
            $table->unsignedBigInteger('id_tindakan');

            $table->timestamps();

            $table->foreign('id_resume')
                ->references('id_resume')
                ->on('resume_mediss')
                ->onDelete('cascade');

            $table->foreign('id_tindakan')
                ->references('id_tindakan')
                ->on('tindakans');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resume_medis_tindakan');
        Schema::dropIfExists('resume_medis_dianosis');
        Schema::dropIfExists('resume_mediss');
    }
};