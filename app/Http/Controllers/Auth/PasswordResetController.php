<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function request(): View { return view('auth.forgot-password'); }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => 'required|email']);

        try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            Log::error('Password reset email failed via SMTP.', [
                'email' => $request->input('email'),
                'error' => $e->getMessage(),
            ]);
            return back()->withInput()->withErrors([
                'email' => 'Unable to send reset email via SMTP (' . config('mail.mailers.smtp.host') . '): ' . $e->getMessage(),
            ]);
        }

        if ($status === Password::RESET_LINK_SENT) {
            AuditService::log('password_reset_requested', null, null, [], ['email' => $request->input('email')], 'Sent password reset link via Hostinger SMTP');
            return back()->with('status', __($status));
        }

        return back()->withInput()->withErrors(['email' => __($status)]);
    }

    public function form(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->email]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => 'required', 'email' => 'required|email',
            'password' => 'required|string|min:12|confirmed',
        ]);
        $status = Password::reset($data, function ($user, $password) {
            $user->forceFill([
                'password'              => Hash::make($password),
                'password_changed_at'   => now(),
                'remember_token'        => Str::random(60),
                'force_password_change' => false,
            ])->save();
            event(new PasswordReset($user));
            AuditService::log('password_reset_completed', get_class($user), $user->id, [], [], "Password reset completed for {$user->name}");
        });
        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Your password has been reset. You can now sign in.')
            : back()->withErrors(['email' => __($status)]);
    }
}
