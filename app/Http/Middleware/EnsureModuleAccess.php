<?php

namespace App\Http\Middleware;

use App\Support\ModuleAccessCatalog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleAccess
{
    /**
     * Enforce per-module Role & Tim Kerja permissions while preserving Super Admin override.
     */
    public function handle(Request $request, Closure $next, string $moduleKey, string $mode = 'auto'): Response
    {
        $user = $request->user();
        if (!$user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        if ($user->status_pegawai_aktif === 'Nonaktif') {
            abort(403, 'Akun Anda sedang berstatus Nonaktif. Hubungi Super Admin untuk aktivasi kembali.');
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $effectiveMode = $mode;
        if ($effectiveMode === 'auto') {
            $effectiveMode = in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)
                ? 'view'
                : 'manage';
        }

        $accessMap = ModuleAccessCatalog::accessMapForUser($user);
        $caps = $accessMap[$moduleKey] ?? ['view' => false, 'manage' => false];

        $hasAccess = $effectiveMode === 'manage'
            ? (bool) ($caps['manage'] ?? false)
            : (bool) ($caps['view'] ?? false);

        if (!$hasAccess) {
            $actionLabel = $effectiveMode === 'manage' ? 'mengelola/mengubah data pada' : 'mengakses';
            abort(403, "Akses ditolak: Anda tidak memiliki izin untuk {$actionLabel} modul ini ({$moduleKey}).");
        }

        return $next($request);
    }
}
