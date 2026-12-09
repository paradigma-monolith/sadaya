<?php

use App\Models\PelatukKomorbidMedicine;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelatuk_komorbid_medicines', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 180)->unique();
            $table->string('kategori', 100)->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(100)->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        $now = now();
        $rows = array_map(fn (array $item) => [
            'nama' => $item['nama'],
            'kategori' => $item['kategori'],
            'is_active' => true,
            'sort_order' => $item['sort_order'],
            'created_at' => $now,
            'updated_at' => $now,
        ], PelatukKomorbidMedicine::DEFAULT_MEDICINES);

        DB::table('pelatuk_komorbid_medicines')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('pelatuk_komorbid_medicines');
    }
};
