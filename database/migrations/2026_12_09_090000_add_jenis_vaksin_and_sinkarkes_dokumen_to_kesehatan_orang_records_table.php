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
            if (! Schema::hasColumn('kesehatan_orang_records', 'jenis_vaksin')) {
                $table->string('jenis_vaksin', 120)->nullable()->after('vaksin_mm');
            }
            if (! Schema::hasColumn('kesehatan_orang_records', 'sinkarkes_dokumen')) {
                $table->json('sinkarkes_dokumen')->nullable()->after('sinkarkes_url');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kesehatan_orang_records', function (Blueprint $table) {
            foreach (['jenis_vaksin', 'sinkarkes_dokumen'] as $col) {
                if (Schema::hasColumn('kesehatan_orang_records', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
