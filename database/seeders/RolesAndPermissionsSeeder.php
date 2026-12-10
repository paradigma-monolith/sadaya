<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\ModuleAccessCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Seed all module + legacy permissions and Tim Kerja roles
        ModuleAccessCatalog::syncRolesAndPermissions(true);

        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $staffRole = Role::firstOrCreate(['name' => 'Staff', 'guard_name' => 'web']);

        // 2. Preserve standard seeded Demo Admin & Staff accounts (expected by EnterpriseModulesTest & ErrorPageTest)
        $admin = User::firstOrCreate(
            ['email' => 'admin@hybrid.local'],
            [
                'name' => 'Demo Admin',
                'password' => Hash::make('password'),
            ]
        );
        $admin->syncRoles([$superAdminRole]);

        $staff = User::firstOrCreate(
            ['email' => 'staff@hybrid.local'],
            [
                'name' => 'Demo Staff',
                'password' => Hash::make('password'),
            ]
        );
        $staff->syncRoles([$staffRole]);

        // 3. Ensure designated Super Admin (Mohamad Dahlan Fazhry - 199404082022031001) exists with Super Admin access
        ModuleAccessCatalog::ensureDesignatedSuperAdmins();
    }
}
