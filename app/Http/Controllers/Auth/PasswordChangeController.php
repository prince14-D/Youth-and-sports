<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordChangeController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $isForced = $user->mustChangePassword();
        $isExpired = $user->isPasswordExpired();
        $expiryDays = (int) config('security.password_expiry_days', 90);
        $daysRemaining = $user->daysUntilPasswordExpiry();

        return view('auth.change-password', compact('user', 'isForced', 'isExpired', 'expiryDays', 'daysRemaining'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => [
                'required',
                'string',
                'confirmed',
                'different:current_password',
                Password::min(10)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'password.different' => 'Your new password must be different from your current password.',
        ]);

        if (!Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        $wasExpired = $user->isPasswordExpired();
        $wasForced = (bool) $user->force_password_change;

        $user->forceFill([
            'password'              => Hash::make($request->input('password')),
            'password_changed_at'   => now(),
            'force_password_change' => false,
        ])->save();

        AuditService::log(
            'password_changed',
            User::class,
            $user->id,
            [],
            ['was_forced' => $wasForced, 'was_expired' => $wasExpired],
            "User updated password ({$user->name})" . ($wasExpired ? ' [90-day rotation]' : ($wasForced ? ' [First-login change]' : ''))
        );

        return redirect()->route('dashboard')
            ->with('success', 'Your password has been updated securely! Next scheduled rotation is in ' . config('security.password_expiry_days', 90) . ' days.');
    }
}
