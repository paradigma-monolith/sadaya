<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelatuk_komorbids', function (Blueprint $table) {
            $table->id();
            $table->string('registration_no', 50)->unique();
            $table->string('source', 20)->default('internal')->index();
            $table->string('wilker', 120)->index();
            $table->date('tanggal')->index();
            $table->string('bulan', 7)->nullable()->index();

            $table->string('nama', 180)->index();
            $table->string('nama_petugas_pendaftar', 180)->nullable();
            $table->string('jenis_kelamin', 20)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->decimal('umur', 6, 1)->nullable();
            $table->string('satuan_umur', 20)->default('Tahun');

            $table->string('jenis_vaksin', 200)->nullable();
            $table->string('tujuan_negara', 120)->nullable();

            $table->boolean('suhu_gt_37_5')->default(false);
            $table->boolean('asma')->default(false);
            $table->boolean('ht')->default(false);
            $table->boolean('dm')->default(false);
            $table->boolean('jantung')->default(false);
            $table->boolean('autoimun')->default(false);
            $table->boolean('ginjal')->default(false);
            $table->boolean('tb')->default(false);

            $table->text('riwayat_penyakit_lainnya')->nullable();
            $table->text('terapi_obat_dikonsumsi')->nullable();

            $table->unsignedSmallInteger('sistol')->nullable();
            $table->unsignedSmallInteger('diastol')->nullable();
            $table->unsignedSmallInteger('heart_rate')->nullable();
            $table->unsignedSmallInteger('rr')->nullable();
            $table->unsignedTinyInteger('spo2')->nullable();
            $table->string('gds', 60)->nullable();
            $table->text('pemeriksaan_lainnya')->nullable();

            $table->boolean('edukasi')->default(false);
            $table->text('pemberian_obat')->nullable();
            $table->text('keterangan_lainnya')->nullable();
            $table->boolean('rujukan')->default(false);

            $table->string('status_vaksin', 50)->nullable()->index();
            $table->string('dokter_penanggung_jawab', 160)->nullable();
            $table->text('catatan_verifikasi')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelatuk_komorbids');
    }
};
