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
        Schema::create('berhias_inspections', function (Blueprint $table) {
            $table->id();
            $table->string('registration_no', 64)->unique()->index();

            // Bagian A — Identitas Pemeriksaan
            $table->string('nama_instansi');
            $table->string('gedung_area')->index();
            $table->date('tanggal_pemeriksaan')->index();
            $table->string('pukul_pemeriksaan', 20)->nullable();
            $table->string('nama_pemeriksa');
            $table->string('jabatan_pemeriksa')->nullable();
            $table->string('periode_triwulan', 64)->index();
            $table->unsignedInteger('pemeriksaan_ke')->default(1);

            // Bagian B — Checklist 10 Kriteria Pemeriksaan
            $table->json('checklist');

            // Bagian C — Rekapitulasi Nilai Otomatis
            $table->unsignedInteger('kriteria_berlaku')->default(10);
            $table->unsignedInteger('skor_diperoleh')->default(20);
            $table->unsignedInteger('skor_maksimum')->default(20);
            $table->decimal('nilai_persen', 5, 2)->default(100.00)->index();
            $table->boolean('target_tercapai')->default(true)->index();

            // Bagian D — Rencana Tindak Lanjut Temuan
            $table->json('follow_ups')->nullable();

            // Bagian E — Catatan dan Dokumentasi
            $table->text('catatan_pemeriksa')->nullable();
            $table->string('dokumentasi_terlampir', 16)->default('Tidak');
            $table->string('temuan_keselamatan', 32)->default('Tidak ada');
            $table->json('foto_dokumentasi')->nullable();

            // Bagian F — Pernyataan dan Pengesahan
            $table->string('ttd_pemeriksa_nama')->nullable();
            $table->date('ttd_pemeriksa_tanggal')->nullable();
            $table->longText('ttd_pemeriksa_data')->nullable();

            $table->string('nama_koordinator')->nullable();
            $table->date('ttd_koordinator_tanggal')->nullable();
            $table->longText('ttd_koordinator_data')->nullable();

            $table->string('nama_atasan')->nullable();
            $table->date('ttd_atasan_tanggal')->nullable();
            $table->longText('ttd_atasan_data')->nullable();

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
        Schema::dropIfExists('berhias_inspections');
    }
};
