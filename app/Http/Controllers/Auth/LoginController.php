<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use App\Services\TwoFactorOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        // Verify password without establishing an authenticated session yet
        if (!Auth::validate($credentials)) {
            AuditService::log('login_failed', null, null, [], ['email' => $request->email], 'Failed login attempt');
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !$user->is_active) {
            AuditService::log('login_blocked', User::class, $user?->id, [], ['email' => $request->email], 'Deactivated account login blocked');
            throw ValidationException::withMessages([
                'email' => 'Your account has been deactivated. Contact the administrator.',
            ]);
        }

        // Enforce 6-digit email Two-Factor Authentication for every user login
        if (config('security.email_2fa_enabled', true)) {
            $delivery = TwoFactorOtpService::issueAndSend($user, $request);

            $request->session()->regenerate();
            $request->session()->put([
                '2fa_pending_user_id'    => $user->id,
                '2fa_pending_remember'   => $request->boolean('remember'),
                '2fa_pending_started_at' => time(),
                '2fa_last_sent_at'       => time(),
            ]);

            if (!$delivery['sent']) {
                $warning = app()->environment('local')
                    ? 'SMTP could not deliver to this mailbox in local mode. For local testing, the 6-digit code was recorded in storage/logs/laravel.log.'
                    : 'We could not deliver the verification email right now. Please click "Resend Code" or contact the System Administrator.';
                $request->session()->put('2fa_delivery_warning', $warning);
            } else {
                $request->session()->forget('2fa_delivery_warning');
            }

            AuditService::log(
                '2fa_code_sent',
                User::class,
                $user->id,
                [],
                ['email' => $user->email, 'sent' => $delivery['sent']],
                "Issued 6-digit email verification code for {$user->name}"
            );

            return redirect()->route('2fa.challenge');
        }

        // Direct login fallback only when EMAIL_2FA_ENABLED=false
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        AuditService::log('login', User::class, $user->id, [], [], "User logged in: {$user->name}");

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        AuditService::log('logout', User::class, auth()->id(), [], [], "User logged out: " . auth()->user()?->name);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
