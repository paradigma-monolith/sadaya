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
        Schema::create('skrining_terintegrasis', function (Blueprint $table) {
            $table->id();
            $table->string('registration_no', 64)->unique()->index();
            $table->string('wilker', 120)->nullable()->index();
            $table->string('tempat', 255)->index();
            $table->date('tanggal_periksa')->index();

            // I. DATA UMUM
            $table->string('no_ktp', 32)->nullable()->index();
            $table->string('nama_lengkap', 255)->index();
            $table->date('tanggal_lahir')->nullable();
            $table->string('usia', 40)->nullable();
            $table->string('jenis_kelamin', 24)->nullable();
            $table->string('pekerjaan', 255)->nullable();
            $table->boolean('is_penjamah_makanan')->default(false)->index();
            $table->string('pendidikan', 80)->nullable();
            $table->text('alamat')->nullable();
            $table->string('status_pernikahan', 40)->nullable();
            $table->string('no_telepon', 32)->nullable();

            // II. ANAMNESA DAN PEMERIKSAAN
            $table->text('riwayat_kesehatan_sekarang')->nullable();
            $table->text('riwayat_kesehatan_dahulu')->nullable();
            $table->text('riwayat_penyakit_keluarga')->nullable();
            $table->text('obat_rutin')->nullable();

            // A - F Questionnaires (structured JSON)
            $table->json('penjamah_makanan')->nullable();
            $table->json('faktor_risiko_ptm')->nullable();
            $table->json('skrining_tb')->nullable();
            $table->json('skrining_hiv')->nullable();
            $table->json('skrining_jiwa')->nullable();
            $table->json('faktor_resiko_hati')->nullable();

            // G. PEMERIKSAAN FISIK & LAB
            $table->string('tekanan_darah', 32)->nullable();
            $table->string('suhu', 32)->nullable();
            $table->string('tinggi_badan', 32)->nullable();
            $table->string('berat_badan', 32)->nullable();
            $table->string('lingkar_perut', 32)->nullable();
            $table->string('gula_darah', 32)->nullable();
            $table->string('asam_urat', 32)->nullable();
            $table->string('kolesterol', 32)->nullable();
            $table->string('rapid_hiv', 32)->nullable()->index();
            $table->json('personal_hygiene')->nullable();
            $table->json('pemeriksaan_fisik_detail')->nullable();

            // DIAGNOSA, KESIMPULAN, RUJUKAN, RESEP & TTD
            $table->string('icd_10', 120)->nullable();
            $table->text('diagnosa_medis')->nullable();
            $table->string('kesimpulan', 32)->nullable()->index();
            $table->string('rujukan_status', 16)->nullable();
            $table->string('rujukan_keterangan', 255)->nullable();
            $table->json('resep_obat')->nullable();
            $table->string('dokter_pemeriksa', 255)->nullable();
            $table->longText('ttd_dokter')->nullable();
            $table->longText('ttd_yang_diperiksa')->nullable();

            // Geotagging & Field Photos
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('lokasi_geotag', 255)->nullable();
            $table->json('foto_dokumentasi')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skrining_terintegrasis');
    }
};
