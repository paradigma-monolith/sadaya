<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\User;
use App\Services\LiveChatSettingService;
use App\Support\ModuleAccessCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserManagementController extends Controller
{
    public function index(Request $request, LiveChatSettingService $chatSettings): Response
    {
        ModuleAccessCatalog::syncRolesAndPermissions(false);

        $search = trim((string) $request->input('search', ''));
        $timKerjaFilter = trim((string) $request->input('tim_kerja', ''));
        $roleFilter = trim((string) $request->input('role', ''));
        $lokasiFilter = trim((string) $request->input('lokasi_penempatan', ''));
        $statusFilter = trim((string) $request->input('status', ''));
        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 25;
        }

        $query = User::query()->with(['roles', 'permissions']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = "%{$search}%";
                $q->where('name', 'like', $like)
                    ->orWhere('username', 'like', $like)
                    ->orWhere('nip', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('jabatan', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        if ($timKerjaFilter !== '') {
            if ($timKerjaFilter === '__unassigned__') {
                $query->where(fn ($q) => $q->whereNull('tim_kerja')->orWhere('tim_kerja', ''));
            } else {
                $query->where('tim_kerja', $timKerjaFilter);
            }
        }

        if ($lokasiFilter !== '') {
            $query->where('lokasi_penempatan', $lokasiFilter);
        }

        if ($statusFilter !== '') {
            $query->where('status_pegawai_aktif', $statusFilter);
        }

        if ($roleFilter !== '') {
            $query->whereHas('roles', fn ($q) => $q->where('name', $roleFilter));
        }

        $users = $query
            ->orderByRaw("CASE WHEN nip = ? OR username = ? THEN 0 ELSE 1 END", [
                ModuleAccessCatalog::DESIGNATED_SUPER_ADMIN_NIP,
                ModuleAccessCatalog::DESIGNATED_SUPER_ADMIN_NIP,
            ])
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString()
            ->through(function (User $u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'username' => $u->username,
                    'nip' => $u->nip,
                    'tim_kerja' => $u->tim_kerja,
                    'lokasi_penempatan' => $u->lokasi_penempatan,
                    'jabatan' => $u->jabatan,
                    'golongan' => $u->golongan,
                    'email' => $u->email,
                    'phone' => $u->phone,
                    'status_pegawai_aktif' => $u->status_pegawai_aktif ?: 'Aktif',
                    'avatar_url' => $u->avatar_url,
                    'roles' => $u->roles->pluck('name')->values()->all(),
                    'direct_permissions' => $u->getDirectPermissions()->pluck('name')->values()->all(),
                    'allowed_modules' => $u->getAllowedModules(),
                    'module_access' => $u->getModuleAccessMap(),
                    'is_super_admin' => $u->isSuperAdmin(),
                    'is_protected_super_admin' => ModuleAccessCatalog::isProtectedSuperAdminIdentifier($u->nip ?: $u->username),
                ];
            });

        $roleDefs = ModuleAccessCatalog::roleDefinitions();
        $roles = Role::query()
            ->with('permissions')
            ->withCount('users')
            ->get()
            ->sortBy(function (Role $role) {
                $order = array_flip(array_keys(ModuleAccessCatalog::roleDefinitions()));
                return $order[$role->name] ?? 999;
            })
            ->values()
            ->map(function (Role $role) use ($roleDefs) {
                $def = $roleDefs[$role->name] ?? null;
                $permNames = $role->permissions->pluck('name')->values()->all();

                $modulesView = [];
                $modulesManage = [];
                foreach (ModuleAccessCatalog::moduleKeys() as $key) {
                    if ($role->name === 'Super Admin' || in_array(ModuleAccessCatalog::viewPermission($key), $permNames, true)) {
                        $modulesView[] = $key;
                    }
                    if ($role->name === 'Super Admin' || in_array(ModuleAccessCatalog::managePermission($key), $permNames, true)) {
                        $modulesManage[] = $key;
                    }
                }

                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'label' => $def['label'] ?? $role->name,
                    'tim_kerja' => $def['tim_kerja'] ?? null,
                    'description' => $def['description'] ?? 'Role kustom yang dibuat oleh Super Admin.',
                    'is_system' => (bool) ($def['is_system'] ?? false),
                    'users_count' => $role->users_count,
                    'permissions' => $permNames,
                    'modules_view' => $modulesView,
                    'modules_manage' => $modulesManage,
                ];
            });

        $timCountsRaw = User::query()
            ->selectRaw('COALESCE(NULLIF(tim_kerja, ""), "Belum Ditetapkan") as tim_label, COUNT(*) as total')
            ->groupBy('tim_label')
            ->pluck('total', 'tim_label')
            ->all();

        $designatedSuperAdmin = User::query()
            ->where('nip', ModuleAccessCatalog::DESIGNATED_SUPER_ADMIN_NIP)
            ->orWhere('username', ModuleAccessCatalog::DESIGNATED_SUPER_ADMIN_NIP)
            ->first();

        $totalUsers = User::count();
        $activeUsers = User::where(fn ($q) => $q->whereNull('status_pegawai_aktif')->orWhere('status_pegawai_aktif', '!=', 'Nonaktif'))->count();
        $superAdminCount = User::role('Super Admin')->count();
        $timMappedCount = User::whereNotNull('tim_kerja')->where('tim_kerja', '!=', '')->count();

        $lastChatMsg = ChatMessage::latest()->first();
        $initialTab = in_array($request->query('tab'), ['users', 'roles', 'modules', 'live-chat'], true)
            ? (string) $request->query('tab')
            : 'users';

        return Inertia::render('Admin/UserManagementIndex', [
            'users' => $users,
            'roles' => $roles,
            'modules_catalog' => ModuleAccessCatalog::modules(),
            'tim_kerja_options' => ModuleAccessCatalog::TIM_KERJA_LIST,
            'lokasi_options' => ModuleAccessCatalog::LOKASI_PENEMPATAN_LIST,
            'tim_counts' => $timCountsRaw,
            'live_chat_settings' => $chatSettings->getSettings(),
            'live_chat_stats' => [
                'total_messages' => ChatMessage::count(),
                'last_message_at' => $lastChatMsg?->created_at
                    ? $lastChatMsg->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB'
                    : null,
            ],
            'initial_tab' => $initialTab,
            'designated_super_admin' => [
                'name' => $designatedSuperAdmin?->name ?? 'MOHAMAD DAHLAN FAZHRY',
                'nip' => ModuleAccessCatalog::DESIGNATED_SUPER_ADMIN_NIP,
                'email' => $designatedSuperAdmin?->email ?? 'fazhry94@gmail.com',
                'tim_kerja' => $designatedSuperAdmin?->tim_kerja ?? 'Tim Kerja Dukungan Manajemen',
                'active' => (bool) $designatedSuperAdmin?->hasRole('Super Admin'),
            ],
            'stats' => [
                'total_users' => $totalUsers,
                'active_users' => $activeUsers,
                'inactive_users' => max(0, $totalUsers - $activeUsers),
                'super_admins' => $superAdminCount,
                'tim_mapped' => $timMappedCount,
                'roles_count' => $roles->count(),
                'modules_count' => count(ModuleAccessCatalog::modules()),
            ],
            'filters' => [
                'search' => $search,
                'tim_kerja' => $timKerjaFilter,
                'role' => $roleFilter,
                'lokasi_penempatan' => $lokasiFilter,
                'status' => $statusFilter,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        ModuleAccessCatalog::syncRolesAndPermissions(false);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:32'],
            'username' => ['nullable', 'string', 'max:100', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'tim_kerja' => ['nullable', 'string', 'max:160'],
            'lokasi_penempatan' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:160'],
            'golongan' => ['nullable', 'string', 'max:30'],
            'status_pegawai_aktif' => ['nullable', Rule::in(['Aktif', 'Nonaktif'])],
            'password' => ['nullable', 'string', 'min:6'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'direct_permissions' => ['nullable', 'array'],
            'direct_permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $nip = preg_replace('/\D+/', '', (string) ($validated['nip'] ?? ''));
        $username = trim((string) ($validated['username'] ?? '')) ?: ($nip ?: null);
        $timKerja = ModuleAccessCatalog::normalizeTimKerja($validated['tim_kerja'] ?? '');
        $lokasi = ModuleAccessCatalog::normalizeLokasi($validated['lokasi_penempatan'] ?? '');

        $rawPassword = $validated['password'] ?? ($nip ?: 'bkkbandung2026');

        $user = User::create([
            'name' => trim($validated['name']),
            'username' => $username,
            'nip' => $nip ?: null,
            'tim_kerja' => $timKerja ?: null,
            'lokasi_penempatan' => $lokasi ?: null,
            'jabatan' => trim((string) ($validated['jabatan'] ?? '')) ?: null,
            'golongan' => trim((string) ($validated['golongan'] ?? '')) ?: null,
            'email' => $validated['email'] ?? ($username ? "{$username}@bkkbandung.net" : null),
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'status_pegawai_aktif' => $validated['status_pegawai_aktif'] ?? 'Aktif',
            'password' => Hash::make($rawPassword),
        ]);

        $roles = array_values(array_unique($validated['roles'] ?? []));
        if (empty($roles)) {
            $defaultRole = ModuleAccessCatalog::roleNameForTimKerja($timKerja) ?: 'Staff';
            $roles = [$defaultRole];
        }

        if (ModuleAccessCatalog::isProtectedSuperAdminIdentifier($nip ?: $username)) {
            $roles = ['Super Admin'];
        }

        $user->syncRoles($roles);
        $user->syncPermissions($validated['direct_permissions'] ?? []);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return back()->with('success', "Akun {$user->name} berhasil dibuat dengan role: " . implode(', ', $roles));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        ModuleAccessCatalog::syncRolesAndPermissions(false);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:32'],
            'username' => ['nullable', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'tim_kerja' => ['nullable', 'string', 'max:160'],
            'lokasi_penempatan' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:160'],
            'golongan' => ['nullable', 'string', 'max:30'],
            'status_pegawai_aktif' => ['nullable', Rule::in(['Aktif', 'Nonaktif'])],
            'password' => ['nullable', 'string', 'min:6'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'direct_permissions' => ['nullable', 'array'],
            'direct_permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $nip = preg_replace('/\D+/', '', (string) ($validated['nip'] ?? ''));
        $username = trim((string) ($validated['username'] ?? '')) ?: ($nip ?: $user->username);
        $timKerja = ModuleAccessCatalog::normalizeTimKerja($validated['tim_kerja'] ?? '');
        $lokasi = ModuleAccessCatalog::normalizeLokasi($validated['lokasi_penempatan'] ?? '');

        $isProtected = ModuleAccessCatalog::isProtectedSuperAdminIdentifier($user->nip ?: $user->username)
            || ModuleAccessCatalog::isProtectedSuperAdminIdentifier($nip ?: $username);

        $user->fill([
            'name' => trim($validated['name']),
            'username' => $username,
            'nip' => $nip ?: null,
            'tim_kerja' => $timKerja ?: null,
            'lokasi_penempatan' => $lokasi ?: null,
            'jabatan' => trim((string) ($validated['jabatan'] ?? '')) ?: null,
            'golongan' => trim((string) ($validated['golongan'] ?? '')) ?: null,
            'email' => $validated['email'] ?: $user->email,
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'status_pegawai_aktif' => $isProtected ? 'Aktif' : ($validated['status_pegawai_aktif'] ?? 'Aktif'),
        ]);

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        $user->save();

        $roles = array_values(array_unique($validated['roles'] ?? []));
        if (empty($roles)) {
            $roles = [ModuleAccessCatalog::roleNameForTimKerja($timKerja) ?: 'Staff'];
        }
        if ($isProtected && !in_array('Super Admin', $roles, true)) {
            $roles[] = 'Super Admin';
        }

        $user->syncRoles($roles);
        $user->syncPermissions($validated['direct_permissions'] ?? []);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return back()->with('success', "Akses & profil {$user->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }
        if (ModuleAccessCatalog::isProtectedSuperAdminIdentifier($user->nip ?: $user->username)) {
            return back()->with('error', 'Super Admin utama (Mohamad Dahlan Fazhry) tidak dapat dinonaktifkan.');
        }

        $next = $user->status_pegawai_aktif === 'Nonaktif' ? 'Aktif' : 'Nonaktif';
        $user->update(['status_pegawai_aktif' => $next]);

        return back()->with('success', "Status akun {$user->name} diubah menjadi {$next}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang login.');
        }
        if (ModuleAccessCatalog::isProtectedSuperAdminIdentifier($user->nip ?: $user->username)) {
            return back()->with('error', 'Super Admin utama (Mohamad Dahlan Fazhry) dilindungi sistem dan tidak dapat dihapus.');
        }

        $name = $user->name;
        $user->delete();

        return back()->with('success', "Akun {$name} berhasil dihapus.");
    }

    public function storeRole(Request $request): RedirectResponse
    {
        ModuleAccessCatalog::syncRolesAndPermissions(false);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:roles,name'],
            'modules_view' => ['nullable', 'array'],
            'modules_view.*' => ['string', Rule::in(ModuleAccessCatalog::moduleKeys())],
            'modules_manage' => ['nullable', 'array'],
            'modules_manage.*' => ['string', Rule::in(ModuleAccessCatalog::moduleKeys())],
        ]);

        $role = Role::create([
            'name' => trim($validated['name']),
            'guard_name' => 'web',
        ]);

        $perms = ['send chat'];
        foreach ($validated['modules_view'] ?? [] as $m) {
            $perms[] = ModuleAccessCatalog::viewPermission($m);
        }
        foreach ($validated['modules_manage'] ?? [] as $m) {
            $perms[] = ModuleAccessCatalog::viewPermission($m);
            $perms[] = ModuleAccessCatalog::managePermission($m);
        }

        $role->syncPermissions(array_values(array_unique($perms)));
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return back()->with('success', "Role {$role->name} berhasil dibuat.");
    }

    public function updateRolePermissions(Request $request, Role $role): RedirectResponse
    {
        ModuleAccessCatalog::syncRolesAndPermissions(false);

        if ($role->name === 'Super Admin') {
            $role->syncPermissions(Permission::all());
            return back()->with('success', 'Role Super Admin selalu memiliki akses penuh ke seluruh modul.');
        }

        $validated = $request->validate([
            'modules_view' => ['nullable', 'array'],
            'modules_view.*' => ['string', Rule::in(ModuleAccessCatalog::moduleKeys())],
            'modules_manage' => ['nullable', 'array'],
            'modules_manage.*' => ['string', Rule::in(ModuleAccessCatalog::moduleKeys())],
            'legacy_permissions' => ['nullable', 'array'],
            'legacy_permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $perms = $validated['legacy_permissions'] ?? ['export data', 'send chat'];
        foreach ($validated['modules_view'] ?? [] as $m) {
            $perms[] = ModuleAccessCatalog::viewPermission($m);
        }
        foreach ($validated['modules_manage'] ?? [] as $m) {
            $perms[] = ModuleAccessCatalog::viewPermission($m);
            $perms[] = ModuleAccessCatalog::managePermission($m);
        }

        if (in_array('audit-logs', $validated['modules_view'] ?? [], true) || in_array('audit-logs', $validated['modules_manage'] ?? [], true)) {
            $perms[] = 'view audit logs';
        }
        if (in_array('user-management', $validated['modules_manage'] ?? [], true)) {
            $perms[] = 'manage users';
            $perms[] = 'manage roles';
        }

        $role->syncPermissions(array_values(array_unique($perms)));
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return back()->with('success', "Matriks hak akses modul untuk role {$role->name} berhasil disimpan.");
    }

    public function resetRoleDefaults(Role $role): RedirectResponse
    {
        ModuleAccessCatalog::syncRolesAndPermissions(false);

        if ($role->name === 'Super Admin') {
            $role->syncPermissions(Permission::all());
        } else {
            $role->syncPermissions(ModuleAccessCatalog::defaultPermissionsForRole($role->name));
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return back()->with('success', "Hak akses default untuk role {$role->name} telah dipulihkan.");
    }

    public function destroyRole(Role $role): RedirectResponse
    {
        $defs = ModuleAccessCatalog::roleDefinitions();
        if (isset($defs[$role->name])) {
            return back()->with('error', "Role sistem ({$role->name}) tidak dapat dihapus.");
        }

        $name = $role->name;
        $role->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return back()->with('success', "Role kustom {$name} berhasil dihapus.");
    }

    public function syncDuk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'overwrite_existing_roles' => ['nullable', 'boolean'],
            'prune_non_duk' => ['nullable', 'boolean'],
            'duk_file' => ['nullable', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ]);

        $overwrite = (bool) ($validated['overwrite_existing_roles'] ?? false);
        $pruneNonDuk = array_key_exists('prune_non_duk', $validated)
            ? (bool) $validated['prune_non_duk']
            : true;

        if ($request->hasFile('duk_file')) {
            $uploaded = $request->file('duk_file');
            $spreadsheet = IOFactory::load($uploaded->getRealPath());
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

            $parsed = [];
            foreach ($rows as $rowIndex => $r) {
                if ($rowIndex < 8) {
                    continue;
                }
                $rawName = trim((string) ($r['B'] ?? ''));
                $rawNip = preg_replace('/\D+/', '', (string) ($r['E'] ?? ''));
                if ($rawName === '' || strlen($rawNip) < 8) {
                    continue;
                }
                $parts = preg_split("/\r\n|\n|\r/", $rawName);
                $emailPribadi = strtolower(trim((string) ($r['X'] ?? '')));
                $emailKemenkes = strtolower(trim((string) ($r['Y'] ?? '')));

                $parsed[] = [
                    'nip' => $rawNip,
                    'nama' => trim((string) ($parts[0] ?? '')),
                    'tim_kerja' => ModuleAccessCatalog::normalizeTimKerja((string) ($r['C'] ?? '')),
                    'lokasi_penempatan' => ModuleAccessCatalog::normalizeLokasi((string) ($r['D'] ?? '')),
                    'golongan' => trim((string) ($r['F'] ?? '')),
                    'jabatan' => trim((string) ($r['H'] ?? '')),
                    'telp' => preg_replace('/\s+/', '', trim((string) ($r['W'] ?? ''))),
                    'email_pribadi' => filter_var($emailPribadi, FILTER_VALIDATE_EMAIL) ? $emailPribadi : null,
                    'email_kemenkes' => filter_var($emailKemenkes, FILTER_VALIDATE_EMAIL) ? $emailKemenkes : null,
                ];
            }

            $tempJson = storage_path('app/duk_sync_' . uniqid() . '.json');
            file_put_contents($tempJson, json_encode($parsed, JSON_UNESCAPED_UNICODE));
            try {
                $stats = ModuleAccessCatalog::syncFromDukJson($tempJson, $overwrite, $pruneNonDuk);
            } finally {
                @unlink($tempJson);
            }
        } else {
            $stats = ModuleAccessCatalog::syncFromDukJson(null, $overwrite, $pruneNonDuk);
        }

        return back()->with(
            'success',
            "Sinkronisasi DUK selesai: {$stats['total']} pegawai diproses ({$stats['created']} baru, {$stats['updated']} diperbarui, {$stats['roles_assigned']} role Tim Kerja diset, {$stats['pruned']} akun non-DUK dihapus)."
        );
    }

    public function export(Request $request): StreamedResponse
    {
        $search = trim((string) $request->input('search', ''));
        $timKerjaFilter = trim((string) $request->input('tim_kerja', ''));
        $roleFilter = trim((string) $request->input('role', ''));

        $query = User::query()->with('roles');
        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('nip', 'like', $like)->orWhere('username', 'like', $like));
        }
        if ($timKerjaFilter !== '') {
            $query->where('tim_kerja', $timKerjaFilter);
        }
        if ($roleFilter !== '') {
            $query->whereHas('roles', fn ($q) => $q->where('name', $roleFilter));
        }

        $users = $query->orderBy('name')->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Manajemen User & Role');

        $headers = ['No', 'Nama Pegawai', 'NIP / Username', 'Tim Kerja', 'Lokasi Penempatan', 'Jabatan', 'Golongan', 'Email', 'Telepon', 'Status', 'Role Akses', 'Modul Diizinkan'];
        $sheet->fromArray([$headers], null, 'A1');

        $rowNum = 2;
        foreach ($users as $idx => $u) {
            $sheet->fromArray([[
                $idx + 1,
                $u->name,
                $u->nip ?: $u->username,
                $u->tim_kerja ?: '-',
                $u->lokasi_penempatan ?: '-',
                $u->jabatan ?: '-',
                $u->golongan ?: '-',
                $u->email ?: '-',
                $u->phone ?: '-',
                $u->status_pegawai_aktif ?: 'Aktif',
                $u->roles->pluck('name')->implode(', '),
                implode(', ', $u->getAllowedModules()),
            ]], null, "A{$rowNum}");
            $rowNum++;
        }

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'manajemen-user-tim-kerja-' . date('Y-m-d') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
