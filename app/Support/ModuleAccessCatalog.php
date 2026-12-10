<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ModuleAccessCatalog
{
    public const DESIGNATED_SUPER_ADMIN_NIP = '199404082022031001';

    public const SUPER_ADMIN_USERNAMES = [
        'admin',
        'superadmin',
        'hadianzm',
        self::DESIGNATED_SUPER_ADMIN_NIP,
    ];

    public const LEGACY_PERMISSIONS = [
        'view products',
        'manage products',
        'export data',
        'manage users',
        'manage roles',
        'view audit logs',
        'send chat',
    ];

    public const TIM_KERJA_LIST = [
        'Kepala BKK Bandung',
        'Tim Kerja Surveilans dan Penindakan Pelanggaran Kekarantinaan Kesehatan',
        'Tim Kerja Pengawasan Faktor Risiko Kesehatan Alat Angkut dan Barang',
        'Tim Kerja Pengawasan Faktor Risiko Kesehatan Lingkungan',
        'Tim Kerja Pengawasan Faktor Risiko Kesehatan Orang',
        'Tim Kerja Layanan Publik dan Zona Integritas',
        'Tim Kerja Dukungan Manajemen',
    ];

    public const LOKASI_PENEMPATAN_LIST = [
        'Induk BKK Bandung',
        'Wilker Cirebon',
        'Wilker Husen',
        'Wilker Kertajati',
        'Wilker Indramayu',
        'Wilker Patimban',
        'Wilker Pelabuhanratu',
    ];

    /**
     * Single source of truth for all SADAYA application modules mapped to Tim Kerja sections.
     *
     * @return list<array<string, mixed>>
     */
    public static function modules(): array
    {
        return [
            [
                'key' => 'dashboard',
                'label' => 'Dashboard & Radar Lalu Lintas',
                'tim_kerja' => 'Kepala BKK Bandung',
                'section' => 'Menu Utama',
                'description' => 'Dashboard eksekutif SADAYA, Flight Radar Jawa Barat, dan Vessel AIS Radar.',
                'route' => '/dashboard',
                'governance' => false,
            ],
            [
                'key' => 'travel-consent',
                'label' => 'Travel Consent Hub (Pesawat, P3K, Obat)',
                'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Alat Angkut dan Barang',
                'section' => 'Tim Kerja Alat Angkut & Barang',
                'description' => 'Inspeksi sanitasi pesawat udara, pemakaian alkes P3K, dan pemakaian obat penerbangan.',
                'route' => '/travel-consent',
                'governance' => false,
            ],
            [
                'key' => 'ship-surveillance',
                'label' => 'TANGKAP • Pengawasan Kapal & SSCC/SSCEC',
                'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Alat Angkut dan Barang',
                'section' => 'Tim Kerja Alat Angkut & Barang',
                'description' => 'Pengawasan kedatangan kapal MDH, boarding inspection, zona merah WHO, dan SSCC/SSCEC.',
                'route' => '/ship-surveillance',
                'governance' => false,
            ],
            [
                'key' => 'barang',
                'label' => 'TANGKAP • Pengawasan Barang & Jenazah',
                'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Alat Angkut dan Barang',
                'section' => 'Tim Kerja Alat Angkut & Barang',
                'description' => 'Verifikasi dokumen izin angkut jenazah, abu jenazah, dan barang berisiko.',
                'route' => '/barang',
                'governance' => false,
            ],
            [
                'key' => 'sinkarkes-daily',
                'label' => 'Rekap Harian Kapal & Pesawat',
                'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Alat Angkut dan Barang',
                'section' => 'Tim Kerja Alat Angkut & Barang',
                'description' => 'Input harian trafik kapal dan pesawat yang terakumulasi otomatis ke SINKARKES.',
                'route' => '/sinkarkes-daily',
                'governance' => false,
            ],
            [
                'key' => 'sinkarkes',
                'label' => 'Form Input & Dashboard SINKARKES',
                'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Alat Angkut dan Barang',
                'section' => 'Tim Kerja Alat Angkut & Barang',
                'description' => 'Rekapitulasi data laporan terpadu kekarantinaan kesehatan BKK Kelas I Bandung.',
                'route' => '/sinkarkes',
                'governance' => false,
            ],
            [
                'key' => 'berhias',
                'label' => 'Pemeriksaan Kebersihan Kantor (BERHIAS)',
                'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Alat Angkut dan Barang',
                'section' => 'Tim Kerja Alat Angkut & Barang',
                'description' => 'Instrumen 10 kriteria pemeriksaan BERHIAS, dokumentasi foto, dan tindak lanjut temuan.',
                'route' => '/layanan-publik/berhias',
                'governance' => false,
            ],
            [
                'key' => 'sanitasi-lingkungan',
                'label' => 'Sanitasi Lingkungan (TPP, SAB, HSBU)',
                'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Lingkungan',
                'section' => 'Tim Kerja Kesehatan Lingkungan',
                'description' => 'Pengawasan Tempat Pengelolaan Pangan, Sarana Air Bersih, dan Hygiene Sanitasi Bangunan.',
                'route' => '/sanitasi-lingkungan',
                'governance' => false,
            ],
            [
                'key' => 'sivera',
                'label' => 'SIVERA (Surveilans Vektor & Reservoar)',
                'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Lingkungan',
                'section' => 'Tim Kerja Kesehatan Lingkungan',
                'description' => 'Pemantauan nyamuk, jentik Aedes, lalat, dan tikus/pinjal di wilayah kerja.',
                'route' => '/sivera',
                'governance' => false,
            ],
            [
                'key' => 'pelatuk',
                'label' => 'PELATUK (ABK, Penumpang, Rujukan, Komorbid)',
                'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Orang',
                'section' => 'Tim Kerja Kesehatan Orang',
                'description' => 'Pemeriksaan kesehatan ABK, berobat penumpang/non-penumpang, rujukan, dan skrining komorbid.',
                'route' => '/kesehatan-orang/pelatuk',
                'governance' => false,
            ],
            [
                'key' => 'skrining-terintegrasi',
                'label' => 'Skrining Kesehatan Terintegrasi',
                'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Orang',
                'section' => 'Tim Kerja Kesehatan Orang',
                'description' => 'Formulir terpadu skrining kesehatan PTM, keswa, TBC, dan faktor risiko petugas/masyarakat.',
                'route' => '/kesehatan-orang/skrining-terintegrasi',
                'governance' => false,
            ],
            [
                'key' => 'stok-vaksin',
                'label' => 'Stok Vaksin Meningitis & Polio',
                'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Orang',
                'section' => 'Tim Kerja Kesehatan Orang',
                'description' => 'Pemantauan ketersediaan dan distribusi stok vaksin internasional per wilayah kerja.',
                'route' => '/kesehatan-orang/stok-vaksin',
                'governance' => false,
            ],
            [
                'key' => 'skm',
                'label' => 'SKM (Survei Kepuasan Masyarakat)',
                'tim_kerja' => 'Tim Kerja Layanan Publik dan Zona Integritas',
                'section' => 'Tim Kerja Layanan Publik & ZI',
                'description' => 'Indeks kepuasan masyarakat dan rekapitulasi survei pelayanan publik.',
                'route' => '/layanan-publik/skm',
                'governance' => false,
            ],
            [
                'key' => 'ipak',
                'label' => 'IPAK (Indeks Persepsi Anti Korupsi)',
                'tim_kerja' => 'Tim Kerja Layanan Publik dan Zona Integritas',
                'section' => 'Tim Kerja Layanan Publik & ZI',
                'description' => 'Evaluasi integritas dan indeks persepsi anti korupsi unit pelayanan.',
                'route' => '/layanan-publik/ipak',
                'governance' => false,
            ],
            [
                'key' => 'user-management',
                'label' => 'Manajemen User & Role Tim Kerja',
                'tim_kerja' => 'Tim Kerja Dukungan Manajemen',
                'section' => 'Tata Kelola & Keamanan',
                'description' => 'Kelola akun pegawai, assignment role per Tim Kerja, dan matriks akses modul.',
                'route' => '/manajemen-user',
                'governance' => true,
            ],
            [
                'key' => 'audit-logs',
                'label' => 'Jejak Audit Sistem',
                'tim_kerja' => 'Tim Kerja Dukungan Manajemen',
                'section' => 'Tata Kelola & Keamanan',
                'description' => 'Log aktivitas pengguna, riwayat login, dan ekspor audit keamanan.',
                'route' => '/audit-logs',
                'governance' => true,
            ],
            [
                'key' => 'database-import',
                'label' => 'Pusat Import Database',
                'tim_kerja' => 'Tim Kerja Dukungan Manajemen',
                'section' => 'Tata Kelola & Keamanan',
                'description' => 'Sinkronisasi dan migrasi data historis aplikasi Simply & COP.',
                'route' => '/database-import',
                'governance' => true,
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function moduleKeys(): array
    {
        return array_column(self::modules(), 'key');
    }

    /**
     * @return list<string>
     */
    public static function governanceModuleKeys(): array
    {
        return array_values(array_map(
            fn (array $m) => $m['key'],
            array_filter(self::modules(), fn (array $m) => (bool) ($m['governance'] ?? false))
        ));
    }

    /**
     * @return list<string>
     */
    public static function operationalModuleKeys(): array
    {
        return array_values(array_map(
            fn (array $m) => $m['key'],
            array_filter(self::modules(), fn (array $m) => !($m['governance'] ?? false))
        ));
    }

    public static function viewPermission(string $moduleKey): string
    {
        return "module.{$moduleKey}.view";
    }

    public static function managePermission(string $moduleKey): string
    {
        return "module.{$moduleKey}.manage";
    }

    /**
     * All module + legacy permissions created in Spatie permission table.
     *
     * @return list<string>
     */
    public static function allPermissionNames(): array
    {
        $names = self::LEGACY_PERMISSIONS;

        foreach (self::moduleKeys() as $key) {
            $names[] = self::viewPermission($key);
            $names[] = self::managePermission($key);
        }

        return array_values(array_unique($names));
    }

    /**
     * Role templates keyed by official Role name.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function roleDefinitions(): array
    {
        $allKeys = self::moduleKeys();
        $operationalKeys = self::operationalModuleKeys();

        return [
            'Super Admin' => [
                'label' => 'Super Admin (Akses Penuh Sistem)',
                'tim_kerja' => 'Tim Kerja Dukungan Manajemen',
                'description' => 'Akses tak terbatas ke seluruh modul operasional, manajemen user, role akses, dan tata kelola sistem.',
                'is_system' => true,
                'modules_view' => $allKeys,
                'modules_manage' => $allKeys,
                'legacy_permissions' => self::LEGACY_PERMISSIONS,
            ],
            'Kepala BKK Bandung' => [
                'label' => 'Kepala BKK Bandung',
                'tim_kerja' => 'Kepala BKK Bandung',
                'description' => 'Pimpinan Balai: akses pemantauan & operasional seluruh tim kerja serta jejak audit.',
                'is_system' => true,
                'modules_view' => array_merge($operationalKeys, ['audit-logs']),
                'modules_manage' => $operationalKeys,
                'legacy_permissions' => ['view products', 'manage products', 'export data', 'view audit logs', 'send chat'],
            ],
            'Admin' => [
                'label' => 'Admin Operasional & Migrasi',
                'tim_kerja' => 'Tim Kerja Dukungan Manajemen',
                'description' => 'Administrator operasional dengan akses seluruh modul layanan, jejak audit, dan pusat import database.',
                'is_system' => true,
                'modules_view' => array_merge($operationalKeys, ['audit-logs', 'database-import']),
                'modules_manage' => array_merge($operationalKeys, ['audit-logs', 'database-import']),
                'legacy_permissions' => ['view products', 'manage products', 'export data', 'view audit logs', 'send chat'],
            ],
            'Tim Kerja Surveilans dan Penindakan Pelanggaran Kekarantinaan Kesehatan' => [
                'label' => 'Tim Kerja Surveilans & Penindakan',
                'tim_kerja' => 'Tim Kerja Surveilans dan Penindakan Pelanggaran Kekarantinaan Kesehatan',
                'description' => 'Akses modul Dashboard serta SINKARKES dan Rekap Harian SINKARKES.',
                'is_system' => true,
                'modules_view' => ['dashboard', 'sinkarkes', 'sinkarkes-daily'],
                'modules_manage' => ['dashboard', 'sinkarkes', 'sinkarkes-daily'],
                'legacy_permissions' => ['export data', 'send chat'],
            ],
            'Tim Kerja Pengawasan Faktor Risiko Kesehatan Alat Angkut dan Barang' => [
                'label' => 'Tim Kerja Alat Angkut & Barang',
                'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Alat Angkut dan Barang',
                'description' => 'Akses modul Dashboard, Travel Consent, TANGKAP Kapal & Barang, Rekap Harian, SINKARKES, dan BERHIAS.',
                'is_system' => true,
                'modules_view' => ['dashboard', 'travel-consent', 'ship-surveillance', 'barang', 'sinkarkes-daily', 'sinkarkes', 'berhias'],
                'modules_manage' => ['dashboard', 'travel-consent', 'ship-surveillance', 'barang', 'sinkarkes-daily', 'sinkarkes', 'berhias'],
                'legacy_permissions' => ['export data', 'send chat'],
            ],
            'Tim Kerja Pengawasan Faktor Risiko Kesehatan Lingkungan' => [
                'label' => 'Tim Kerja Kesehatan Lingkungan',
                'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Lingkungan',
                'description' => 'Akses modul Dashboard, Sanitasi Lingkungan (TPP, SAB, HSBU), dan SIVERA.',
                'is_system' => true,
                'modules_view' => ['dashboard', 'sanitasi-lingkungan', 'sivera'],
                'modules_manage' => ['dashboard', 'sanitasi-lingkungan', 'sivera'],
                'legacy_permissions' => ['export data', 'send chat'],
            ],
            'Tim Kerja Pengawasan Faktor Risiko Kesehatan Orang' => [
                'label' => 'Tim Kerja Kesehatan Orang',
                'tim_kerja' => 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Orang',
                'description' => 'Akses modul Dashboard, PELATUK (ABK, Penumpang, Rujukan, Komorbid), Skrining Terintegrasi, dan Stok Vaksin.',
                'is_system' => true,
                'modules_view' => ['dashboard', 'pelatuk', 'skrining-terintegrasi', 'stok-vaksin'],
                'modules_manage' => ['dashboard', 'pelatuk', 'skrining-terintegrasi', 'stok-vaksin'],
                'legacy_permissions' => ['export data', 'send chat'],
            ],
            'Tim Kerja Layanan Publik dan Zona Integritas' => [
                'label' => 'Tim Kerja Layanan Publik & ZI',
                'tim_kerja' => 'Tim Kerja Layanan Publik dan Zona Integritas',
                'description' => 'Akses modul Dashboard, SKM (Survei Kepuasan Masyarakat), dan IPAK.',
                'is_system' => true,
                'modules_view' => ['dashboard', 'skm', 'ipak'],
                'modules_manage' => ['dashboard', 'skm', 'ipak'],
                'legacy_permissions' => ['export data', 'send chat'],
            ],
            'Tim Kerja Dukungan Manajemen' => [
                'label' => 'Tim Kerja Dukungan Manajemen',
                'tim_kerja' => 'Tim Kerja Dukungan Manajemen',
                'description' => 'Akses modul Dashboard, Jejak Audit Sistem, dan Pusat Import Database.',
                'is_system' => true,
                'modules_view' => ['dashboard', 'audit-logs', 'database-import'],
                'modules_manage' => ['dashboard', 'audit-logs', 'database-import'],
                'legacy_permissions' => ['export data', 'view audit logs', 'send chat'],
            ],
            'Staff' => [
                'label' => 'Staff (Kompatibilitas Umum)',
                'tim_kerja' => null,
                'description' => 'Role dasar pegawai tanpa akses administratif tata kelola (audit, import, manajemen user).',
                'is_system' => true,
                'modules_view' => $operationalKeys,
                'modules_manage' => $operationalKeys,
                'legacy_permissions' => ['view products', 'export data', 'send chat'],
            ],
        ];
    }

    /**
     * Compute default permission list for a defined role name.
     *
     * @return list<string>
     */
    public static function defaultPermissionsForRole(string $roleName): array
    {
        $defs = self::roleDefinitions();
        if (!isset($defs[$roleName])) {
            return ['module.dashboard.view'];
        }

        $def = $defs[$roleName];
        $perms = $def['legacy_permissions'] ?? [];

        foreach ($def['modules_view'] ?? [] as $m) {
            $perms[] = self::viewPermission($m);
        }
        foreach ($def['modules_manage'] ?? [] as $m) {
            $perms[] = self::managePermission($m);
            $perms[] = self::viewPermission($m);
        }

        return array_values(array_unique($perms));
    }

    public static function normalizeTimKerja(?string $raw): string
    {
        $cleaned = preg_replace('/\s+/', ' ', trim((string) $raw));
        if ($cleaned === '') {
            return '';
        }

        return str_ireplace('Intergritas', 'Integritas', $cleaned);
    }

    public static function normalizeLokasi(?string $raw): string
    {
        $cleaned = preg_replace('/\s+/', ' ', trim((string) $raw));
        if ($cleaned === '') {
            return '';
        }
        if (strcasecmp($cleaned, 'Wilker indramayu') === 0) {
            return 'Wilker Indramayu';
        }

        return $cleaned;
    }

    public static function roleNameForTimKerja(?string $timKerja): ?string
    {
        $normalized = self::normalizeTimKerja($timKerja);
        if ($normalized === '') {
            return null;
        }

        $defs = self::roleDefinitions();
        if (isset($defs[$normalized])) {
            return $normalized;
        }

        foreach ($defs as $roleName => $def) {
            if (!empty($def['tim_kerja']) && strcasecmp($def['tim_kerja'], $normalized) === 0) {
                return $roleName;
            }
        }

        return null;
    }

    public static function isProtectedSuperAdminIdentifier(?string $identifier): bool
    {
        $clean = strtolower(preg_replace('/\s+/', '', trim((string) $identifier)));
        if ($clean === '') {
            return false;
        }

        return in_array($clean, array_map('strtolower', self::SUPER_ADMIN_USERNAMES), true);
    }

    /**
     * Create/sync all roles & permissions in Spatie tables.
     */
    public static function syncRolesAndPermissions(bool $overwriteExistingRolePermissions = false): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::allPermissionNames() as $permissionName) {
            Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
        }

        foreach (self::roleDefinitions() as $roleName => $def) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $targetPermissions = self::defaultPermissionsForRole($roleName);

            if ($roleName === 'Super Admin') {
                $role->syncPermissions(Permission::all());
                continue;
            }

            // Preserve custom admin edits on existing roles unless forced to reset,
            // EXCEPT when an existing role lacks any module.* permissions (legacy upgrade).
            $hasModulePerms = $role->permissions()->where('name', 'like', 'module.%')->exists();
            if ($overwriteExistingRolePermissions || !$hasModulePerms) {
                $role->syncPermissions($targetPermissions);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Ensure Mohamad Dahlan Fazhry (199404082022031001) exists and is assigned Super Admin.
     */
    public static function ensureDesignatedSuperAdmins(): User
    {
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);

        $fazhry = User::query()
            ->where('username', self::DESIGNATED_SUPER_ADMIN_NIP)
            ->when(Schema::hasColumn('users', 'nip'), fn ($q) => $q->orWhere('nip', self::DESIGNATED_SUPER_ADMIN_NIP))
            ->orWhere('email', 'fazhry94@gmail.com')
            ->orWhere('email', 'mohamad.dfazhry@kemkes.go.id')
            ->first();

        if (!$fazhry) {
            $fazhry = new User();
            $fazhry->password = Hash::make(self::DESIGNATED_SUPER_ADMIN_NIP);
        }

        $fazhry->name = $fazhry->name ?: 'MOHAMAD DAHLAN FAZHRY';
        $fazhry->username = $fazhry->username ?: self::DESIGNATED_SUPER_ADMIN_NIP;
        $fazhry->email = $fazhry->email ?: 'fazhry94@gmail.com';
        $fazhry->phone = $fazhry->phone ?: '0811219940';
        $fazhry->status_pegawai_aktif = $fazhry->status_pegawai_aktif ?: 'Aktif';

        if (Schema::hasColumn('users', 'nip')) {
            $fazhry->nip = self::DESIGNATED_SUPER_ADMIN_NIP;
            $fazhry->tim_kerja = $fazhry->tim_kerja ?: 'Tim Kerja Dukungan Manajemen';
            $fazhry->lokasi_penempatan = $fazhry->lokasi_penempatan ?: 'Induk BKK Bandung';
            $fazhry->jabatan = $fazhry->jabatan ?: 'Pranata Komputer Terampil (JFT)';
            $fazhry->golongan = $fazhry->golongan ?: 'II/d';
        }

        $fazhry->save();
        $fazhry->syncRoles([$superAdminRole]);

        return $fazhry;
    }

    /**
     * List of authoritative NIPs from DUK Desember 2026.
     *
     * @return list<string>
     */
    public static function dukNips(?string $customPath = null): array
    {
        $path = $customPath ?: database_path('seeders/data/duk_pegawai_2026.json');
        if (!is_file($path)) {
            return [];
        }

        $rows = json_decode((string) file_get_contents($path), true);
        if (!is_array($rows)) {
            return [];
        }

        $nips = [];
        foreach ($rows as $row) {
            $nip = preg_replace('/\D+/', '', (string) ($row['nip'] ?? ''));
            if ($nip !== '') {
                $nips[] = $nip;
            }
        }

        return array_values(array_unique($nips));
    }

    public static function isDukRegistered(?string $identifier): bool
    {
        $clean = preg_replace('/\D+/', '', trim((string) $identifier));
        if ($clean === '') {
            return false;
        }

        return in_array($clean, self::dukNips(), true);
    }

    /**
     * Sync employees from DUK 2026 JSON roster into users & assign Tim Kerja roles.
     *
     * @return array{total: int, created: int, updated: int, roles_assigned: int, pruned: int}
     */
    public static function syncFromDukJson(
        ?string $customPath = null,
        bool $overwriteExistingRoles = false,
        bool $pruneNonDuk = true
    ): array {
        $path = $customPath ?: database_path('seeders/data/duk_pegawai_2026.json');
        if (!is_file($path)) {
            return ['total' => 0, 'created' => 0, 'updated' => 0, 'roles_assigned' => 0, 'pruned' => 0];
        }

        $rows = json_decode((string) file_get_contents($path), true);
        if (!is_array($rows)) {
            return ['total' => 0, 'created' => 0, 'updated' => 0, 'roles_assigned' => 0, 'pruned' => 0];
        }

        self::syncRolesAndPermissions(false);

        $hasOrgColumns = Schema::hasColumn('users', 'nip');
        $created = 0;
        $updated = 0;
        $rolesAssigned = 0;
        $syncedUserIds = [];

        foreach ($rows as $row) {
            $nip = preg_replace('/\D+/', '', (string) ($row['nip'] ?? ''));
            $nama = trim((string) ($row['nama'] ?? ''));
            if ($nip === '' || $nama === '') {
                continue;
            }

            $timKerja = self::normalizeTimKerja($row['tim_kerja'] ?? '');
            $lokasi = self::normalizeLokasi($row['lokasi_penempatan'] ?? '');
            $emailPribadi = !empty($row['email_pribadi']) ? strtolower(trim((string) $row['email_pribadi'])) : null;
            $emailKemenkes = !empty($row['email_kemenkes']) ? strtolower(trim((string) $row['email_kemenkes'])) : null;
            $preferredEmail = $emailKemenkes ?: ($emailPribadi ?: "{$nip}@bkkbandung.net");

            $user = User::query()
                ->where('username', $nip)
                ->when($hasOrgColumns, fn ($q) => $q->orWhere('nip', $nip))
                ->when($emailPribadi, fn ($q) => $q->orWhere('email', $emailPribadi))
                ->when($emailKemenkes && $emailKemenkes !== 'kkpbandung@gmail.com', fn ($q) => $q->orWhere('email', $emailKemenkes))
                ->first();

            $isNew = false;
            if (!$user) {
                $isNew = true;
                $user = new User();
                $user->password = Hash::make($nip);
                $user->status_pegawai_aktif = 'Aktif';
            }

            $user->name = $nama;
            $user->username = $user->username ?: $nip;
            if (!$user->email) {
                $emailInUse = User::where('email', $preferredEmail)
                    ->when($user->exists, fn ($q) => $q->where('id', '!=', $user->id))
                    ->exists();
                $user->email = $emailInUse ? "{$nip}@bkkbandung.net" : $preferredEmail;
            }
            if (!$user->phone && !empty($row['telp'])) {
                $user->phone = trim((string) $row['telp']);
            }
            if (!$user->status_pegawai_aktif) {
                $user->status_pegawai_aktif = 'Aktif';
            }

            if ($hasOrgColumns) {
                $user->nip = $nip;
                $user->tim_kerja = $timKerja ?: $user->tim_kerja;
                $user->lokasi_penempatan = $lokasi ?: $user->lokasi_penempatan;
                $user->jabatan = trim((string) ($row['jabatan'] ?? '')) ?: $user->jabatan;
                $user->golongan = trim((string) ($row['golongan'] ?? '')) ?: $user->golongan;
            }

            $user->save();
            $syncedUserIds[] = $user->id;
            $isNew ? $created++ : $updated++;

            // Designated Super Admin always retains Super Admin role
            if (self::isProtectedSuperAdminIdentifier($nip) || self::isProtectedSuperAdminIdentifier($user->username)) {
                $user->syncRoles(['Super Admin']);
                $rolesAssigned++;
                continue;
            }

            $targetRole = self::roleNameForTimKerja($timKerja) ?: 'Staff';
            $currentRoles = $user->getRoleNames()->all();
            $shouldAssign = $overwriteExistingRoles
                || empty($currentRoles)
                || ($currentRoles === ['Staff']);

            // Do not accidentally demote existing Super Admin accounts
            if (in_array('Super Admin', $currentRoles, true)) {
                $shouldAssign = false;
            }

            if ($shouldAssign) {
                $user->syncRoles([$targetRole]);
                $rolesAssigned++;
            }
        }

        $fazhry = self::ensureDesignatedSuperAdmins();
        $syncedUserIds[] = $fazhry->id;
        $syncedUserIds = array_values(array_unique($syncedUserIds));

        $pruned = 0;
        if ($pruneNonDuk && !empty($syncedUserIds)) {
            $nonDukUsers = User::whereNotIn('id', $syncedUserIds)->get();
            foreach ($nonDukUsers as $oldUser) {
                $oldUser->delete();
                $pruned++;
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return [
            'total' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'roles_assigned' => $rolesAssigned,
            'pruned' => $pruned,
        ];
    }

    /**
     * Compute allowed module keys for a given User (for UI visibility + route checks).
     *
     * @return list<string>
     */
    public static function allowedModulesForUser(?User $user): array
    {
        if (!$user) {
            return [];
        }

        if ($user->status_pegawai_aktif === 'Nonaktif') {
            return [];
        }

        if ($user->isSuperAdmin()) {
            return self::moduleKeys();
        }

        // If module.* permissions have not been seeded yet (e.g. unseeded unit tests), allow operational modules
        $modulePermissionsSeeded = Permission::where('name', 'like', 'module.%')->exists();
        if (!$modulePermissionsSeeded) {
            return self::operationalModuleKeys();
        }

        $allowed = [];
        foreach (self::moduleKeys() as $key) {
            if ($user->can(self::viewPermission($key)) || $user->can(self::managePermission($key))) {
                $allowed[] = $key;
            }
        }

        // Preserve legacy Admin compatibility if role lacks module permissions
        if ($user->hasRole('Admin')) {
            $allowed = array_values(array_unique(array_merge($allowed, ['audit-logs', 'database-import'])));
        }

        return $allowed;
    }

    /**
     * Compute per-module {view, manage} map for a user.
     *
     * @return array<string, array{view: bool, manage: bool}>
     */
    public static function accessMapForUser(?User $user): array
    {
        $map = [];
        $allKeys = self::moduleKeys();

        if (!$user || $user->status_pegawai_aktif === 'Nonaktif') {
            foreach ($allKeys as $key) {
                $map[$key] = ['view' => false, 'manage' => false];
            }
            return $map;
        }

        if ($user->isSuperAdmin()) {
            foreach ($allKeys as $key) {
                $map[$key] = ['view' => true, 'manage' => true];
            }
            return $map;
        }

        $modulePermissionsSeeded = Permission::where('name', 'like', 'module.%')->exists();
        foreach (self::modules() as $mod) {
            $key = $mod['key'];
            $isGov = (bool) ($mod['governance'] ?? false);

            if (!$modulePermissionsSeeded) {
                $allowOp = !$isGov;
                $canView = $allowOp;
                $canManage = $allowOp;

                if ($key === 'database-import' && $user->hasRole('Admin')) {
                    $canView = true;
                    $canManage = true;
                } elseif ($key === 'audit-logs' && ($user->hasRole('Admin') || $user->can('view audit logs'))) {
                    $canView = true;
                    $canManage = $user->hasRole('Admin');
                } elseif ($key === 'user-management' && ($user->can('manage users') || $user->can('manage roles'))) {
                    $canView = true;
                    $canManage = true;
                }

                $map[$key] = ['view' => $canView, 'manage' => $canManage];
                continue;
            }

            $canManage = $user->can(self::managePermission($key));
            $canView = $canManage || $user->can(self::viewPermission($key));

            if ($key === 'user-management' && ($user->can('manage users') || $user->can('manage roles'))) {
                $canView = true;
                $canManage = true;
            }
            if ($key === 'audit-logs' && ($user->can('view audit logs') || $user->hasRole('Admin'))) {
                $canView = true;
            }
            if ($key === 'database-import' && $user->hasRole('Admin')) {
                $canView = true;
                $canManage = true;
            }

            $map[$key] = ['view' => $canView, 'manage' => $canManage];
        }

        return $map;
    }
}
