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
        Schema::create('pelatuk_rujukans', function (Blueprint $table) {
            $table->id();
            $table->string('registration_no', 64)->unique()->index();
            $table->string('jenis_formulir', 32)->default('rujukan')->index(); // rujukan | penolakan
            $table->foreignId('kesehatan_orang_record_id')
                ->nullable()
                ->constrained('kesehatan_orang_records')
                ->nullOnDelete();

            $table->string('wilker', 120)->index();
            $table->string('kode_faskes', 32)->default('32731200001');
            $table->string('nomor_surat', 120)->nullable()->index();
            $table->string('tempat_surat', 100)->default('Bandung');
            $table->date('tanggal_surat')->index();

            // Tujuan Rujukan (untuk jenis_formulir = rujukan)
            $table->string('faskes_tujuan', 255)->nullable();

            // Identitas Pasien
            $table->string('nama_pasien', 255)->index();
            $table->string('nik', 32)->nullable()->index();
            $table->date('tanggal_lahir')->nullable();
            $table->string('usia', 40)->nullable();
            $table->string('jenis_kelamin', 16)->nullable(); // L | P
            $table->string('pekerjaan', 255)->nullable();
            $table->text('alamat')->nullable();
            $table->string('no_hp', 32)->nullable();

            // Klinis & Penunjang
            $table->text('hasil_pemeriksaan')->nullable();
            $table->text('permintaan_bantuan')->nullable();
            $table->string('icd_10', 120)->nullable();
            $table->text('diagnosa_kerja')->nullable();
            $table->text('terapi_diberikan')->nullable();

            // Khusus Penolakan Rujukan (Sheet 2)
            $table->string('hubungan_pernyataan', 64)->nullable();
            $table->string('nama_penandatangan', 255)->nullable();
            $table->longText('ttd_pembuat_pernyataan')->nullable();

            // Dokter Pemeriksa
            $table->string('dokter_pemeriksa', 255)->nullable();
            $table->string('nip_dokter', 64)->nullable();
            $table->longText('ttd_dokter')->nullable();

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
        Schema::dropIfExists('pelatuk_rujukans');
    }
};
