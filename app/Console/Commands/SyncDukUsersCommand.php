<?php

namespace App\Console\Commands;

use App\Support\ModuleAccessCatalog;
use Illuminate\Console\Command;

class SyncDukUsersCommand extends Command
{
    protected $signature = 'sadaya:sync-duk-users
        {--reset-roles : Overwrite existing role assignments with Tim Kerja defaults from DUK}
        {--reset-matrix : Reset Tim Kerja role permissions back to default module presets}
        {--keep-non-duk : Do not remove non-DUK accounts during synchronization}';

    protected $description = 'Sinkronisasi akun pegawai DUK 2026 (hanya DUK) & atur Super Admin Mohamad Dahlan Fazhry (199404082022031001)';

    public function handle(): int
    {
        ModuleAccessCatalog::syncRolesAndPermissions((bool) $this->option('reset-matrix'));
        $stats = ModuleAccessCatalog::syncFromDukJson(
            null,
            (bool) $this->option('reset-roles'),
            !$this->option('keep-non-duk')
        );

        $this->info(
            "Sinkronisasi DUK selesai: {$stats['total']} data pegawai diproses ({$stats['created']} user baru, {$stats['updated']} diperbarui, {$stats['roles_assigned']} role diset, {$stats['pruned']} akun non-DUK dihapus)."
        );
        $this->info('Super Admin utama terverifikasi: MOHAMAD DAHLAN FAZHRY (NIP ' . ModuleAccessCatalog::DESIGNATED_SUPER_ADMIN_NIP . ').');

        return self::SUCCESS;
    }
}
