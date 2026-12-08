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
        Schema::table('kesehatan_orang_records', function (Blueprint $table) {
            $table->date('tanggal_lahir')->nullable()->after('nama');
            $table->json('pemeriksaan_fisik')->nullable()->after('icd_10');
            $table->decimal('latitude', 10, 7)->nullable()->after('perawat');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('lokasi_geotag', 255)->nullable()->after('longitude');
            $table->json('foto_dokumentasi')->nullable()->after('lokasi_geotag');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kesehatan_orang_records', function (Blueprint $table) {
            $table->dropColumn([
                'tanggal_lahir',
                'pemeriksaan_fisik',
                'latitude',
                'longitude',
                'lokasi_geotag',
                'foto_dokumentasi',
            ]);
        });
    }
};
