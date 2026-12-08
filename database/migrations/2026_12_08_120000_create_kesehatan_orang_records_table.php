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
        Schema::create('kesehatan_orang_records', function (Blueprint $table) {
            $table->id();
            $table->string('registration_no', 64)->unique()->index();
            $table->string('kategori', 40)->index();
            $table->string('wilker', 120)->index();
            $table->date('tanggal')->index();

            // Identitas & Jenis Pasien
            $table->string('nama_kapal', 255)->nullable()->index();
            $table->string('nama', 255)->index();
            $table->string('usia', 40)->nullable();
            $table->string('jenis_kelamin', 24)->nullable();
            $table->text('alamat')->nullable();
            $table->string('jenis_pasien', 64)->nullable()->index();
            $table->string('penumpang_rute', 120)->nullable();
            $table->string('maskapai', 120)->nullable();
            $table->string('sinkarkes_url', 500)->nullable();

            // Pemeriksaan (Tanda Vital)
            $table->string('td', 32)->nullable();
            $table->string('nadi', 32)->nullable();
            $table->string('rr', 32)->nullable();
            $table->string('spo2', 32)->nullable();
            $table->string('suhu', 32)->nullable();

            // Keluhan & Diagnosis
            $table->text('keluhan')->nullable();
            $table->text('diagnosis')->nullable();
            $table->string('icd_10', 120)->nullable();

            // Faktor Resiko yang Ditemukan (13 flags structured in JSON)
            $table->json('faktor_resiko')->nullable();

            // Pengendalian Faktor Resiko
            $table->text('terapi')->nullable();
            $table->boolean('edukasi')->default(false);
            $table->boolean('vaksin_yf')->default(false);
            $table->boolean('vaksin_mm')->default(false);
            $table->string('rujuk', 255)->nullable();
            $table->boolean('sks')->default(false)->index();
            $table->boolean('sklt')->default(false)->index();
            $table->boolean('sktlt')->default(false)->index();
            $table->boolean('siaos')->default(false)->index();
            $table->boolean('ambulans')->default(false)->index();
            $table->text('keterangan')->nullable();

            // Petugas Pemeriksa
            $table->string('dokter', 255)->nullable();
            $table->string('perawat', 255)->nullable();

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
        Schema::dropIfExists('kesehatan_orang_records');
    }
};
