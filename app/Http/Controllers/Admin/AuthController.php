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
    public function showLogin(Request $request): View|RedirectResponse
    {
        $this->enforceOptionalAccessKey($request);

        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.overview');
        }

        return view('admin.auth.login', [
            'mailConfigured' => config('mail.default') !== 'log',
            'challengePrompt' => $this->generateChallenge($request),
        ]);
    }

    public function login(Request $request, AdminActivityLogger $logger): RedirectResponse
    {
        $this->enforceOptionalAccessKey($request);

        // Honeypot field: real users never see or fill this hidden field
        if (filled($request->input('company_website'))) {
            $logger->log(null, 'admin.login_honeypot_triggered', Admin::class, null, [], $request);

            throw ValidationException::withMessages([
                'email' => 'Unable to process sign-in request.',
            ]);
        }

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'verification_answer' => ['required', 'integer'],
        ]);

        $expectedAnswer = $request->session()->pull('admin_login_challenge_answer');
        $request->session()->forget('admin_login_challenge_prompt');

        if ($expectedAnswer === null || (int) $credentials['verification_answer'] !== (int) $expectedAnswer) {
            $this->generateChallenge($request);
            $logger->log(null, 'admin.login_verification_failed', Admin::class, null, [
                'email' => Str::lower($credentials['email']),
            ], $request);

            throw ValidationException::withMessages([
                'verification_answer' => 'Verification answer is incorrect. Please solve the new challenge.',
            ]);
        }

        $ipKey = 'admin_login_ip:'.(string) $request->ip();
        if (RateLimiter::tooManyAttempts($ipKey, 15)) {
            $seconds = RateLimiter::availableIn($ipKey);
            $logger->log(null, 'admin.login_ip_throttled', Admin::class, null, [
                'retry_after' => $seconds,
            ], $request);

            throw ValidationException::withMessages([
                'email' => "Too many sign-in attempts from this network. Try again in {$seconds} seconds.",
            ]);
        }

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
            RateLimiter::hit($ipKey, 600);

            $logger->log(null, 'admin.login_failed', Admin::class, null, [
                'email' => Str::lower($credentials['email']),
            ], $request);

            throw ValidationException::withMessages([
                'email' => 'The provided credentials are incorrect or your account is inactive.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        RateLimiter::clear($ipKey);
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

    private function enforceOptionalAccessKey(Request $request): void
    {
        $expectedKey = (string) config('security.admin_login_access_key', '');
        if ($expectedKey === '') {
            return;
        }

        $provided = (string) $request->query('access', '');
        if ($provided !== '' && hash_equals($expectedKey, $provided)) {
            $request->session()->put('admin_access_verified', true);

            return;
        }

        if ($request->session()->get('admin_access_verified') === true) {
            return;
        }

        abort(404);
    }

    private function throttleKey(string $email, string $ip): string
    {
        return Str::transliterate(Str::lower(trim($email)).'|'.$ip);
    }

    private function generateChallenge(Request $request): string
    {
        $a = random_int(2, 15);
        $b = random_int(2, 15);
        $prompt = "{$a} + {$b}";

        $request->session()->put('admin_login_challenge_answer', $a + $b);
        $request->session()->put('admin_login_challenge_prompt', $prompt);

        return $prompt;
    }
}
