<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use App\Services\TwoFactorOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->resolvePendingUser($request);
        if (!$user) {
            return redirect()->route('login')
                ->with('error', 'Your verification session has expired. Please sign in again.');
        }

        $cooldown = (int) config('security.otp_resend_cooldown_seconds', 60);
        $lastSent = (int) $request->session()->get('2fa_last_sent_at', 0);
        $secondsRemaining = max(0, ($lastSent + $cooldown) - time());

        return view('auth.two-factor-challenge', [
            'maskedEmail'      => TwoFactorOtpService::maskEmail($user->email),
            'ttlMinutes'       => (int) config('security.otp_ttl_minutes', 10),
            'secondsRemaining' => $secondsRemaining,
            'deliveryWarning'  => $request->session()->get('2fa_delivery_warning'),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->resolvePendingUser($request);
        if (!$user) {
            return redirect()->route('login')
                ->with('error', 'Your verification session has expired. Please sign in again.');
        }

        $request->validate([
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'code.required' => 'Please enter the 6-digit verification code sent to your email.',
            'code.regex'    => 'The verification code must be exactly 6 numeric digits.',
        ]);

        $result = TwoFactorOtpService::verify($user, (string) $request->input('code'));

        if (!$result['valid']) {
            AuditService::log(
                '2fa_failed',
                User::class,
                $user->id,
                [],
                ['email' => $user->email],
                "Failed 6-digit email 2FA attempt for {$user->name} ({$user->email})"
            );

            return back()->withErrors(['code' => $result['message']]);
        }

        $remember = (bool) $request->session()->get('2fa_pending_remember', false);

        // Clear all temporary 2FA session keys before establishing authenticated session
        $this->clearPendingSession($request);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        AuditService::log(
            'login',
            User::class,
            $user->id,
            [],
            ['2fa_method' => 'email_otp'],
            "User verified 6-digit email 2FA and logged in: {$user->name}"
        );

        return redirect()->intended(route('dashboard'));
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->resolvePendingUser($request);
        if (!$user) {
            return redirect()->route('login')
                ->with('error', 'Your verification session has expired. Please sign in again.');
        }

        $cooldown = (int) config('security.otp_resend_cooldown_seconds', 60);
        $lastSent = (int) $request->session()->get('2fa_last_sent_at', 0);
        $wait = ($lastSent + $cooldown) - time();

        if ($wait > 0) {
            return back()->with('error', "Please wait {$wait} seconds before requesting another 6-digit code.");
        }

        $delivery = TwoFactorOtpService::issueAndSend($user, $request);
        $request->session()->put('2fa_last_sent_at', time());

        if (!$delivery['sent']) {
            $warning = app()->environment('local')
                ? 'SMTP could not deliver to this mailbox in local mode. For local testing, the 6-digit code was recorded in storage/logs/laravel.log.'
                : 'We could not deliver the verification email right now. Please check your mail configuration or try again shortly.';
            $request->session()->put('2fa_delivery_warning', $warning);
        } else {
            $request->session()->forget('2fa_delivery_warning');
        }

        AuditService::log(
            '2fa_code_resent',
            User::class,
            $user->id,
            [],
            ['email' => $user->email, 'sent' => $delivery['sent']],
            "Resent 6-digit email verification code for {$user->name}"
        );

        return back()->with('status', 'A new 6-digit verification code has been sent to ' . TwoFactorOtpService::maskEmail($user->email) . '.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->clearPendingSession($request);
        return redirect()->route('login')->with('status', 'Sign-in verification cancelled.');
    }

    private function resolvePendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('2fa_pending_user_id');
        $startedAt = (int) $request->session()->get('2fa_pending_started_at', 0);

        if (!$userId || (time() - $startedAt) > 900) { // 15-minute challenge window
            $this->clearPendingSession($request);
            return null;
        }

        $user = User::find($userId);
        if (!$user || !$user->is_active) {
            $this->clearPendingSession($request);
            return null;
        }

        return $user;
    }

    private function clearPendingSession(Request $request): void
    {
        $request->session()->forget([
            '2fa_pending_user_id',
            '2fa_pending_remember',
            '2fa_pending_started_at',
            '2fa_last_sent_at',
            '2fa_delivery_warning',
        ]);
    }
}
