<?php

namespace App\Http\Controllers\Auth;

use App\Enums\LogKategori;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(SettingService $settingService): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.login', [
            'settings' => $settingService->all(),
        ]);
    }

    public function attempt(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $username = strtolower(trim($validated['username']));
        $throttleKey = $username.'|'.$request->ip();
        $maxAttempts = (int) config('sorga.login_max_attempts', 5);
        $lockoutSeconds = (int) config('sorga.login_lockout_seconds', 60);

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput(['username' => $validated['username']])
                ->withErrors([
                    'username' => "Terlalu banyak percobaan login gagal. Coba lagi dalam {$seconds} detik.",
                ]);
        }

        $user = User::query()->where('username', $username)->first();

        if (! $user instanceof User || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, $lockoutSeconds);
            $remaining = max(0, $maxAttempts - RateLimiter::attempts($throttleKey));

            $message = $remaining === 0
                ? "Terlalu banyak percobaan login gagal. Coba lagi dalam {$lockoutSeconds} detik."
                : "Username atau kata sandi salah. (Sisa {$remaining} percobaan)";

            return back()
                ->withInput(['username' => $validated['username']])
                ->withErrors(['username' => $message]);
        }

        if (! $user->isAktif()) {
            return back()
                ->withInput(['username' => $validated['username']])
                ->withErrors([
                    'username' => 'Akun Anda dinonaktifkan. Silakan hubungi Super Admin.',
                ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        ActivityLogger::log(
            'Login Admin',
            "Staf {$user->nama} ({$user->username}) masuk ke dashboard.",
            LogKategori::Auth,
            $user
        );

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
