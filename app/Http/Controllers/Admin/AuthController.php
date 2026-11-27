<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\AdminActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.overview');
        }

        return view('admin.auth.login', [
            'mailConfigured' => config('mail.default') !== 'log',
        ]);
    }

    public function login(Request $request, AdminActivityLogger $logger): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = $this->throttleKey($credentials['email'], (string) $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $logger->log(null, 'admin.login_throttled', Admin::class, null, [
                'email' => Str::lower($credentials['email']),
                'retry_after' => $seconds,
            ], $request);

            throw ValidationException::withMessages([
                'email' => "Too many sign-in attempts. Try again in {$seconds} seconds.",
            ]);
        }

        $remember = $request->boolean('remember');

        if (! Auth::guard('admin')->attempt([
            'email' => Str::lower($credentials['email']),
            'password' => $credentials['password'],
            'is_active' => true,
        ], $remember)) {
            RateLimiter::hit($throttleKey, 60);

            $logger->log(null, 'admin.login_failed', Admin::class, null, [
                'email' => Str::lower($credentials['email']),
            ], $request);

            throw ValidationException::withMessages([
                'email' => 'The provided credentials are incorrect or your account is inactive.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $admin->forceFill([
            'last_login_at' => now('UTC'),
            'last_login_ip' => $request->ip(),
        ])->save();

        $logger->log($admin, 'admin.login', Admin::class, $admin->id, [], $request);

        return redirect()->intended(route('admin.overview'));
    }

    public function logout(Request $request, AdminActivityLogger $logger): RedirectResponse
    {
        /** @var Admin|null $admin */
        $admin = Auth::guard('admin')->user();

        if ($admin) {
            $logger->log($admin, 'admin.logout', Admin::class, $admin->id, [], $request);
        }

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function throttleKey(string $email, string $ip): string
    {
        return Str::transliterate(Str::lower(trim($email)).'|'.$ip);
    }
}
