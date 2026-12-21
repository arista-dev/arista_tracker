<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Support\AppContext;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Username + password login. After login the first company the user belongs to is
 * selected (it can be switched from the navbar). No "remember me": the users table
 * has no remember_token.
 */
class AuthController extends Controller
{
    /** Failed attempts allowed per username + IP before waiting. */
    private const MAX_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    public function showLogin(Request $request, AppContext $context)
    {
        if (Auth::check()) {
            if ($context->check()) {
                return redirect('/');
            }

            // Logged in, but deactivated / no company / role or company deleted since then:
            // end the session here. Redirecting to / would bounce straight back (loop).
            $userId = Auth::id();
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            AccessLog::record($request, 'logout.no_access', 403, $userId);

            return redirect()->route('login')->withErrors([
                'username' => 'Sesi berakhir: akun tidak aktif atau tidak punya akses ke perusahaan mana pun.',
            ]);
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $key = 'login:' . Str::lower(trim($data['username'])) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            AccessLog::record($request, 'login.throttled', 429);
            $this->fail('Terlalu banyak percobaan login. Coba lagi dalam ' . RateLimiter::availableIn($key) . ' detik.');
        }

        $user = User::findByCredentials($data['username'], $data['password']);
        if (! $user) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
            AccessLog::record($request, 'login.failed', 401);
            $this->fail('Username atau password salah.');
        }

        // Password is right from here on, so a specific reason is safe to show
        if (! $user->is_active) {
            AccessLog::record($request, 'login.inactive', 403, $user->id);
            $this->fail('Akun Anda tidak aktif. Hubungi administrator.');
        }
        $companyId = $user->firstCompanyId();
        if (! $companyId) {
            AccessLog::record($request, 'login.no_company', 403, $user->id);
            $this->fail('Akun Anda belum terdaftar di perusahaan mana pun.');
        }

        RateLimiter::clear($key);
        Auth::login($user);
        $request->session()->regenerate();          // new session id (no session fixation)
        $request->session()->put('company_id', $companyId);
        $user->markLoggedIn();
        AccessLog::record($request, 'login', 200, $user->id);

        return redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        $userId = Auth::id();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if ($userId) {
            AccessLog::record($request, 'logout', 200, $userId);
        }

        return redirect()->route('login')->with('success', 'Anda sudah logout.');
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['username' => $message]);
    }
}
