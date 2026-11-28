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
        Schema::create('jenazah_transport_inspections', function (Blueprint $table) {
            $table->id();
            $table->string('registration_no', 64)->unique()->index();
            $table->string('jenis_muatan', 30)->default('jenazah')->index(); // jenazah | abu_jenazah | kerangka_jenazah
            $table->string('wilker', 150)->nullable();

            // DATA UMUM JENAZAH / ABU JENAZAH / KERANGKA JENAZAH
            $table->string('nama');
            $table->string('nik', 64)->nullable()->index();
            $table->date('tanggal_lahir')->nullable();
            $table->string('jenis_kelamin', 5)->default('L'); // L | P
            $table->string('sebab_kematian', 40)->default('bukan_penyakit_menular')->index(); // penyakit_menular | bukan_penyakit_menular
            $table->string('sebab_kematian_keterangan', 500)->nullable();
            $table->string('kebangsaan', 100)->default('Indonesia');
            $table->text('alamat_terakhir')->nullable();
            $table->string('tempat_meninggal')->nullable();
            $table->string('berangkat_dari')->default('Bandung, Husein Sastranegara');
            $table->string('tujuan_ke');

            // KELENGKAPAN DOKUMEN (5 persyaratan + status ada/tidak_ada + tanggal_dokumen)
            $table->json('kelengkapan_dokumen')->nullable();

            // PEMETIAN JENAZAH
            $table->string('pemetian_memenuhi_syarat', 10)->default('ya')->index(); // ya | tidak

            // TEMPAT, TANGGAL & PETUGAS PEMERIKSA
            $table->string('kota_pemeriksaan', 100)->default('Bandung');
            $table->date('tanggal_pemeriksaan')->index();
            $table->string('petugas_pemeriksa_nama');
            $table->string('petugas_pemeriksa_nip', 64)->nullable();
            $table->longText('petugas_pemeriksa_ttd')->nullable();

            // DOKUMENTASI FOTO GEOTAGGING OPSIONAL
            $table->decimal('latitude', 11, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->string('lokasi_geotag')->nullable();
            $table->json('foto_dokumentasi')->nullable();

            // WORKFLOW VERIFIKASI INTERNAL
            $table->string('status', 30)->default('submitted')->index();
            $table->text('catatan_rekomendasi')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jenazah_transport_inspections');
    }
};
