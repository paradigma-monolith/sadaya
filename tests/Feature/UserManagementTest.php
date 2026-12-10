<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ModuleAccessCatalog;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::where('nip', ModuleAccessCatalog::DESIGNATED_SUPER_ADMIN_NIP)
            ->orWhere('username', ModuleAccessCatalog::DESIGNATED_SUPER_ADMIN_NIP)
            ->firstOrFail();

        $this->staff = User::where('email', 'staff@hybrid.local')->firstOrFail();
    }

    public function test_designated_super_admin_mohamad_dahlan_fazhry_is_seeded_with_full_access(): void
    {
        $this->assertSame('MOHAMAD DAHLAN FAZHRY', $this->superAdmin->name);
        $this->assertSame('199404082022031001', $this->superAdmin->nip);
        $this->assertTrue($this->superAdmin->hasRole('Super Admin'));
        $this->assertTrue($this->superAdmin->isSuperAdmin());
        $this->assertSame(
            count(ModuleAccessCatalog::moduleKeys()),
            count($this->superAdmin->getAllowedModules())
        );

        $this->actingAs($this->superAdmin)
            ->get('/manajemen-user')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/UserManagementIndex')
                ->where('designated_super_admin.nip', '199404082022031001')
                ->where('designated_super_admin.active', true)
            );
    }

    public function test_guest_and_unauthorized_staff_cannot_access_user_management(): void
    {
        $this->get('/manajemen-user')->assertRedirect('/login');
        $this->actingAs($this->staff)->get('/manajemen-user')->assertStatus(403);
        $this->actingAs($this->staff)->post('/manajemen-user/sync-duk')->assertStatus(403);
    }

    public function test_duk_sync_imports_all_96_employees_and_assigns_tim_kerja_roles(): void
    {
        $response = $this->actingAs($this->superAdmin)->post('/manajemen-user/sync-duk', [
            'overwrite_existing_roles' => true,
            'prune_non_duk' => true,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Only the 96 DUK employees remain in database (non-DUK demo/legacy users removed)
        $this->assertSame(96, User::count());
        $this->assertDatabaseMissing('users', ['email' => 'staff@hybrid.local']);
        $this->assertDatabaseMissing('users', ['email' => 'admin@hybrid.local']);

        $this->assertDatabaseHas('users', [
            'nip' => '199404082022031001',
            'tim_kerja' => 'Tim Kerja Dukungan Manajemen',
            'lokasi_penempatan' => 'Induk BKK Bandung',
        ]);

        // Kepala BKK Bandung
        $kepala = User::where('nip', '196901042002121003')->first();
        $this->assertNotNull($kepala);
        $this->assertTrue($kepala->hasRole('Kepala BKK Bandung'));

        // Tim Kerja Surveilans & Penindakan -> SINKARKES & Rekap Harian
        $rifi = User::where('nip', '198509082010121002')->firstOrFail();
        $this->assertTrue($rifi->hasRole('Tim Kerja Surveilans dan Penindakan Pelanggaran Kekarantinaan Kesehatan'));
        $this->assertEqualsCanonicalizing(['dashboard', 'sinkarkes', 'sinkarkes-daily'], $rifi->getAllowedModules());

        // Tim Kerja Alat Angkut & Barang -> TANGKAP (Pesawat, Kapal, Barang), Rekap Harian, SINKARKES, BERHIAS
        $yani = User::where('nip', '197107301993032001')->firstOrFail();
        $this->assertTrue($yani->hasRole('Tim Kerja Pengawasan Faktor Risiko Kesehatan Alat Angkut dan Barang'));
        $this->assertEqualsCanonicalizing(
            ['dashboard', 'travel-consent', 'ship-surveillance', 'barang', 'sinkarkes-daily', 'sinkarkes', 'berhias'],
            $yani->getAllowedModules()
        );

        // Tim Kerja Kesehatan Lingkungan -> KESEHATAN LINGKUNGAN (sanitasi-lingkungan, sivera)
        $boyke = User::where('nip', '196610121988031005')->firstOrFail();
        $this->assertTrue($boyke->hasRole('Tim Kerja Pengawasan Faktor Risiko Kesehatan Lingkungan'));
        $this->assertEqualsCanonicalizing(['dashboard', 'sanitasi-lingkungan', 'sivera'], $boyke->getAllowedModules());

        // Tim Kerja Kesehatan Orang -> KESEHATAN ORANG (pelatuk, skrining-terintegrasi, stok-vaksin)
        $amriyah = User::where('nip', '197605202005012003')->firstOrFail();
        $this->assertTrue($amriyah->hasRole('Tim Kerja Pengawasan Faktor Risiko Kesehatan Orang'));
        $this->assertEqualsCanonicalizing(['dashboard', 'pelatuk', 'skrining-terintegrasi', 'stok-vaksin'], $amriyah->getAllowedModules());

        // Tim Kerja Layanan Publik & ZI -> LAYANAN PUBLIK & ZI (skm, ipak)
        $fitri = User::where('nip', '197111191998032001')->firstOrFail();
        $this->assertTrue($fitri->hasRole('Tim Kerja Layanan Publik dan Zona Integritas'));
        $this->assertEqualsCanonicalizing(['dashboard', 'skm', 'ipak'], $fitri->getAllowedModules());

        // Mohamad Dahlan Fazhry remains Super Admin after overwrite sync
        $this->superAdmin->refresh();
        $this->assertTrue($this->superAdmin->hasRole('Super Admin'));
        $this->assertSame(
            count(ModuleAccessCatalog::moduleKeys()),
            count($this->superAdmin->getAllowedModules())
        );
    }

    public function test_tim_kerja_role_enforces_per_module_access_and_blocks_other_modules(): void
    {
        $kesehatanOrangUser = User::factory()->create([
            'name' => 'Petugas Kesorg Test',
            'nip' => '199001012020011001',
            'username' => '199001012020011001',
            'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Orang',
            'lokasi_penempatan' => 'Induk BKK Bandung',
            'status_pegawai_aktif' => 'Aktif',
        ]);
        $kesehatanOrangUser->assignRole('Tim Kerja Pengawasan Faktor Risiko Kesehatan Orang');

        // Allowed modules for Kesehatan Orang
        $this->actingAs($kesehatanOrangUser)->get('/kesehatan-orang/pelatuk')->assertStatus(200);
        $this->actingAs($kesehatanOrangUser)->get('/kesehatan-orang/skrining-terintegrasi')->assertStatus(200);
        $this->actingAs($kesehatanOrangUser)->get('/kesehatan-orang/stok-vaksin')->assertStatus(200);

        // Unauthorized modules must return 403
        $this->actingAs($kesehatanOrangUser)->get('/sinkarkes')->assertStatus(403);
        $this->actingAs($kesehatanOrangUser)->get('/ship-surveillance')->assertStatus(403);
        $this->actingAs($kesehatanOrangUser)->get('/sanitasi-lingkungan')->assertStatus(403);
        $this->actingAs($kesehatanOrangUser)->get('/manajemen-user')->assertStatus(403);

        // Shared auth props reflect exact allowed_modules for sidebar filtering
        $this->actingAs($kesehatanOrangUser)
            ->get('/kesehatan-orang/pelatuk')
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.tim_kerja', 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Orang')
                ->where('auth.user.allowed_modules', ['dashboard', 'pelatuk', 'skrining-terintegrasi', 'stok-vaksin'])
            );
    }

    public function test_role_matrix_view_only_allows_get_and_blocks_mutations(): void
    {
        $role = Role::where('name', 'Tim Kerja Layanan Publik dan Zona Integritas')->firstOrFail();

        // Restrict role to view-only on berhias
        $this->actingAs($this->superAdmin)
            ->put("/manajemen-user/roles/{$role->id}", [
                'modules_view' => ['dashboard', 'berhias'],
                'modules_manage' => ['dashboard'],
            ])
            ->assertRedirect();

        $viewer = User::factory()->create([
            'status_pegawai_aktif' => 'Aktif',
        ]);
        $viewer->assignRole($role);

        $this->actingAs($viewer)->get('/layanan-publik/berhias')->assertStatus(200);
        $this->actingAs($viewer)->post('/layanan-publik/berhias', [])->assertStatus(403);

        // Super admin can reset back to default
        $this->actingAs($this->superAdmin)
            ->post("/manajemen-user/roles/{$role->id}/reset-defaults")
            ->assertRedirect();
    }

    public function test_super_admin_can_create_update_toggle_and_export_users_and_protect_primary_admin(): void
    {
        $createRes = $this->actingAs($this->superAdmin)->post('/manajemen-user/users', [
            'name' => 'Budi Santoso',
            'nip' => '199205122021011002',
            'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Lingkungan',
            'lokasi_penempatan' => 'Wilker Cirebon',
            'jabatan' => 'Sanitarian Ahli Pertama',
            'status_pegawai_aktif' => 'Aktif',
        ]);
        $createRes->assertRedirect();

        $created = User::where('nip', '199205122021011002')->firstOrFail();
        $this->assertTrue($created->hasRole('Tim Kerja Pengawasan Faktor Risiko Kesehatan Lingkungan'));

        // Can access kesling, blocked from pelatuk
        $this->actingAs($created)->get('/sanitasi-lingkungan')->assertStatus(200);
        $this->actingAs($created)->get('/kesehatan-orang/pelatuk')->assertStatus(403);

        // Toggle inactive blocks all module access
        $this->actingAs($this->superAdmin)
            ->patch("/manajemen-user/users/{$created->id}/toggle-status")
            ->assertRedirect();
        $created->refresh();
        $this->assertSame('Nonaktif', $created->status_pegawai_aktif);
        $this->actingAs($created)->get('/sanitasi-lingkungan')->assertStatus(403);

        // Protected Super Admin (Mohamad Dahlan Fazhry) cannot be deactivated or deleted
        $otherSuperAdmin = User::where('email', 'admin@hybrid.local')->firstOrFail();
        $this->actingAs($otherSuperAdmin)
            ->patch("/manajemen-user/users/{$this->superAdmin->id}/toggle-status")
            ->assertSessionHas('error');
        $this->actingAs($otherSuperAdmin)
            ->delete("/manajemen-user/users/{$this->superAdmin->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->superAdmin->id, 'status_pegawai_aktif' => 'Aktif']);

        // Export Excel works
        $exportRes = $this->actingAs($this->superAdmin)->get('/manajemen-user/export');
        $exportRes->assertStatus(200);
        $this->assertStringContainsString(
            'manajemen-user-tim-kerja-',
            (string) $exportRes->headers->get('content-disposition')
        );
    }
}
