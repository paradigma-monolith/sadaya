<?php

namespace Database\Seeders;

use App\Support\ModuleAccessCatalog;
use Illuminate\Database\Seeder;

class DukUserAccessSeeder extends Seeder
{
    /**
     * Run DUK Desember 2026 employee roster sync & Tim Kerja role mapping.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
        ModuleAccessCatalog::syncFromDukJson(null, false);
    }
}
