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
        Schema::create('ship_boarding_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ship_health_surveillance_id')
                ->nullable()
                ->constrained('ship_health_surveillances')
                ->nullOnDelete();
            $table->string('registration_no', 64)->unique()->index();
            $table->string('form_type', 40)->index(); // dokumen_kesehatan | hygiene_sanitasi | obat_p3k | kutu_busuk

            // Identitas Umum Kapal
            $table->string('nama_kapal');
            $table->string('bendera', 120)->nullable();
            $table->unsignedBigInteger('besar_kapal_grt')->nullable();
            $table->string('tanda_pendaftaran_imo', 100)->nullable();
            $table->string('pemilik_kapal')->nullable();
            $table->string('agen_kapal')->nullable();
            $table->string('nama_kapten')->nullable();
            $table->string('pelabuhan_asal')->nullable();
            $table->string('pelabuhan_tujuan')->nullable();
            $table->string('pelabuhan_pemeriksaan')->nullable()->index();
            $table->date('tanggal_tiba')->nullable();
            $table->date('tanggal_tujuan')->nullable();
            $table->date('tanggal_diperiksa')->index();
            $table->string('jam_diperiksa', 20)->nullable();
            $table->unsignedInteger('abk_asing')->default(0);
            $table->unsignedInteger('abk_ri')->default(0);
            $table->unsignedInteger('penumpang_asing')->default(0);
            $table->unsignedInteger('penumpang_ri')->default(0);

            // Struktur Isian Spesifik Form (JSON)
            $table->json('payload')->nullable();
            $table->string('hasil_ringkas', 120)->nullable()->index();
            $table->string('kota_pemeriksaan', 120)->default('Indramayu');

            // Tanda Tangan & Petugas
            $table->string('nama_pemeriksa');
            $table->string('nip_pemeriksa', 64)->nullable();
            $table->longText('ttd_pemeriksa')->nullable();
            $table->longText('ttd_nahkoda')->nullable();

            // Geotagging & Dokumentasi Foto Opsional
            $table->decimal('latitude', 11, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->string('lokasi_geotag')->nullable();
            $table->json('foto_dokumentasi')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ship_boarding_inspections');
    }
};
