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

            // Satu pendaftaran dapat memiliki lebih dari satu Resume Medis
            // karena koreksi Resume disimpan sebagai dokumen baru, bukan menimpa data lama.
            $table->unsignedBigInteger('id_pendaftaran');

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

            // Penanda lokal untuk kebutuhan tampilan Laravel.
            // Sumber validasi utama tetap smart contract dan transaction hash blockchain.
            $table->boolean('is_koreksi')->default(false);

            // Referensi ke Resume Medis lama yang dikoreksi.
            // Null berarti Resume ini bukan hasil koreksi dari Resume lain.
            $table->unsignedBigInteger('resume_id_asal')->nullable();

            // Data DPJP di MySQL
            $table->unsignedBigInteger('verified_by_dpjp')->nullable();
            $table->timestamp('verified_at_dpjp')->nullable();

            // Data IPFS dan Blockchain saat DPJP submit Resume Medis
            // Untuk Resume koreksi, tx_hash menyimpan transaction hash dari fungsi koreksiResume().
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
                ->on('users')
                ->nullOnDelete();

            $table->foreign('resume_id_asal')
                ->references('id_resume')
                ->on('resume_mediss')
                ->nullOnDelete();

            $table->index('id_pendaftaran', 'resume_mediss_id_pendaftaran_index');
            $table->index('is_koreksi', 'resume_mediss_is_koreksi_index');
            $table->index('resume_id_asal', 'resume_mediss_resume_id_asal_index');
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