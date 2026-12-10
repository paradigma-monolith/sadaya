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
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'nip')) {
                $table->string('nip', 32)->nullable()->index()->after('username');
            }
            if (!Schema::hasColumn('users', 'tim_kerja')) {
                $table->string('tim_kerja', 160)->nullable()->index()->after('nip');
            }
            if (!Schema::hasColumn('users', 'lokasi_penempatan')) {
                $table->string('lokasi_penempatan', 100)->nullable()->index()->after('tim_kerja');
            }
            if (!Schema::hasColumn('users', 'jabatan')) {
                $table->string('jabatan', 160)->nullable()->after('lokasi_penempatan');
            }
            if (!Schema::hasColumn('users', 'golongan')) {
                $table->string('golongan', 30)->nullable()->after('jabatan');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('users', 'nip') ? 'nip' : null,
                Schema::hasColumn('users', 'tim_kerja') ? 'tim_kerja' : null,
                Schema::hasColumn('users', 'lokasi_penempatan') ? 'lokasi_penempatan' : null,
                Schema::hasColumn('users', 'jabatan') ? 'jabatan' : null,
                Schema::hasColumn('users', 'golongan') ? 'golongan' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
