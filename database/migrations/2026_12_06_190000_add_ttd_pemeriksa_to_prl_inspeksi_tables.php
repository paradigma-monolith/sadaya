<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['prl_inspeksi_tpp', 'prl_inspeksi_sab', 'prl_inspeksi_hsbu'] as $tableName) {
            if (! Schema::hasColumn($tableName, 'ttd_pemeriksa')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->json('ttd_pemeriksa')->nullable()->after('nama_pemeriksa');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['prl_inspeksi_tpp', 'prl_inspeksi_sab', 'prl_inspeksi_hsbu'] as $tableName) {
            if (Schema::hasColumn($tableName, 'ttd_pemeriksa')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('ttd_pemeriksa');
                });
            }
        }
    }
};
