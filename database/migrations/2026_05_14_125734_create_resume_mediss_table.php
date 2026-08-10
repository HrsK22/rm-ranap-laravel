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

            // Satu pendaftaran dapat memiliki beberapa versi Resume Medis
            // karena koreksi disimpan sebagai dokumen baru.
            $table->unsignedBigInteger('id_pendaftaran');

            // Identitas versi Resume Medis.
            // V1 = dokumen asli
            // V2, V3, dst. = hasil koreksi
            $table->unsignedInteger('versi')->default(1);

            // Hanya versi Resume terbaru yang aktif.
            $table->boolean('is_active')->default(true);

            // Data klinis Resume Medis
            $table->text('indikasi_dirawat')->nullable();
            $table->text('diagnosa_masuk')->nullable();
            $table->text('ringkasan_riwayat_penyakit')->nullable();
            $table->text('pemeriksaan_fisik')->nullable();
            $table->text('lab_usg_ekg_ctg')->nullable();
            $table->text('alergi')->nullable();
            $table->text('diet')->nullable();
            $table->text('instruksi_edukasi')->nullable();
            $table->text('terapi_selama_dirawat')->nullable();

            $table->enum('cara_pulang', [
                'Sembuh',
                'Membaik',
                'Pulang atas permintaan sendiri',
                'Meninggal',
                'Pindah rumah sakit'
            ])->nullable();

            // Penanda koreksi Resume Medis.
            // false = versi asli
            // true  = versi hasil koreksi
            $table->boolean('is_koreksi')->default(false);

            // Referensi ke versi Resume sebelumnya yang dikoreksi.
            // Null untuk Resume versi pertama.
            $table->unsignedBigInteger('resume_id_asal')->nullable();

            // Data pengesahan Resume oleh DPJP di MySQL.
            // Submit/koreksi Resume ke blockchain sekaligus menjadi
            // pengesahan Resume oleh DPJP.
            $table->unsignedBigInteger('verified_by_dpjp')->nullable();
            $table->timestamp('verified_at_dpjp')->nullable();

            // Bukti transaksi blockchain.
            // V1: tx_hash dari submitResume()
            // V2+: tx_hash dari koreksiResume()
            $table->string('tx_hash', 66)->nullable()->unique();
            $table->string('wallet_address_dpjp', 42)->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Foreign key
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

            // Setiap versi Resume dalam satu pendaftaran harus unik.
            $table->unique(
                ['id_pendaftaran', 'versi'],
                'resume_mediss_pendaftaran_versi_unique'
            );

            // Mempermudah pengambilan Resume aktif suatu pendaftaran.
            $table->index(
                ['id_pendaftaran', 'is_active'],
                'resume_mediss_pendaftaran_is_active_index'
            );

            $table->index(
                'resume_id_asal',
                'resume_mediss_resume_id_asal_index'
            );

            $table->index(
                'is_koreksi',
                'resume_mediss_is_koreksi_index'
            );
        });

        // Tabel Pivot Diagnosis
        // Nama tabel dipertahankan sesuai struktur sistem saat ini.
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