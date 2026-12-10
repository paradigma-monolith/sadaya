<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\LoginHistoryService;
use App\Services\SimplyDataMigrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    /**
     * Display the authentication login view.
     */
    public function showLogin(): Response|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return Inertia::render('Auth/Login', [
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     * Supports login via Simply Username (NIP/Handle) or Email, with automatic Simply credential sync.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        $loginInput = (string) $request->input('login');
        $password = (string) $request->input('password');
        $remember = $request->boolean('remember');

        // 1. Try local Sadaya database first (matched by username OR email)
        $user = User::where('username', $loginInput)
            ->orWhere('email', $loginInput)
            ->first();

        if ($user && Hash::check($password, $user->password)) {
            return $this->completeLogin($user, $request, $remember);
        }

        // 2. Fallback: Authenticate directly against Simply database (restricted to DUK active employees)
        $simplyUser = SimplyDataMigrationService::findAndVerifySimplyUser($loginInput, $password);
        if ($simplyUser) {
            $simplyUsername = trim((string) ($simplyUser['username'] ?? ''));
            if (!\App\Support\ModuleAccessCatalog::isDukRegistered($simplyUsername)) {
                return back()->withErrors([
                    'login' => 'Akun Anda tidak tercantum pada DUK aktif BKK Kelas I Bandung. Hubungi Super Admin.',
                    'email' => 'Akun Anda tidak tercantum pada DUK aktif BKK Kelas I Bandung. Hubungi Super Admin.',
                ])->onlyInput('login', 'email');
            }

            $syncedUser = SimplyDataMigrationService::syncUserFromSimplyData($simplyUser);

            return $this->completeLogin($syncedUser, $request, $remember);
        }

        // 3. Record failed login attempt and enforce progressive brute-force throttling
        $request->hitRateLimiter();
        LoginHistoryService::recordFailed($loginInput, $request);

        return back()->withErrors([
            'login' => 'Username / Email atau Kata Sandi yang Anda masukkan salah.',
            'email' => 'Username / Email atau Kata Sandi yang Anda masukkan salah.',
        ])->onlyInput('login', 'email');
    }

    /**
     * Finalize authenticated session, regenerate CSRF/session, record login audit, and flash welcome feedback.
     */
    protected function completeLogin(User $user, LoginRequest $request, bool $remember): RedirectResponse
    {
        if ($user->status_pegawai_aktif === 'Nonaktif') {
            return back()->withErrors([
                'login' => 'Akun Anda berstatus Nonaktif. Silakan hubungi Super Admin untuk pengaktifan.',
                'email' => 'Akun Anda berstatus Nonaktif. Silakan hubungi Super Admin untuk pengaktifan.',
            ])->onlyInput('login', 'email');
        }

        $request->clearRateLimiter();
        Auth::login($user, $remember);
        $request->session()->regenerate();

        // Record login success with IP, User-Agent, Device, Platform
        LoginHistoryService::recordSuccess($user, $request);

        $firstName = trim((string) strtok(trim((string) ($user->name ?? '')), ' ')) ?: 'Petugas';

        return redirect()
            ->intended(route('home'))
            ->with('success', "Selamat datang kembali, {$firstName}. Sesi aktif dan terenkripsi.");
    }

    /**
     * Destroy an authenticated session and redirect to the login page.
     */
    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->header('X-Inertia')) {
            return Inertia::location(route('login'));
        }

        return redirect()->route('login')->with('status', 'Anda telah berhasil keluar dari sistem.');
    }
}
