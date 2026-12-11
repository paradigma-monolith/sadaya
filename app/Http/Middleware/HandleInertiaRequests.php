<?php

namespace App\Http\Middleware;

use App\Services\LiveChatSettingService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        if ($user) {
            app(LiveChatSettingService::class)->touchUserPresence($user);
        }

        return [
            ...parent::share($request),
            'appName' => config('app.name', 'SADAYA'),
            'csrfToken' => csrf_token(),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'username' => $request->user()->username,
                    'nip' => $request->user()->nip,
                    'tim_kerja' => $request->user()->tim_kerja,
                    'lokasi_penempatan' => $request->user()->lokasi_penempatan,
                    'jabatan' => $request->user()->jabatan,
                    'golongan' => $request->user()->golongan,
                    'status_pegawai_aktif' => $request->user()->status_pegawai_aktif,
                    'email' => $request->user()->email,
                    'avatar_url' => $request->user()->avatar_url,
                    'is_super_admin' => $request->user()->isSuperAdmin(),
                    'roles' => $request->user()->getRoleNames(),
                    'permissions' => $request->user()->getAllPermissions()->pluck('name'),
                    'allowed_modules' => $request->user()->getAllowedModules(),
                    'module_access' => $request->user()->getModuleAccessMap(),
                    'is_impersonating' => app('impersonate')->isImpersonating(),
                ] : null,
            ],
            'liveChat' => fn () => $request->user()
                ? app(LiveChatSettingService::class)->forClient($request->user())
                : null,
            'architecture' => [
                'current' => 'Inertia.js Bridge',
                'description' => 'Server-driven SPA state via Laravel routes with direct Eloquent props',
            ],
        ];
    }
}
