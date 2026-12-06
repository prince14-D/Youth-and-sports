<?php

namespace App\Services;

use App\Mail\LoginOtpMail;
use App\Models\LoginOtpCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class TwoFactorOtpService
{
    /**
     * Generate a cryptographically secure 6-digit OTP, persist its hash,
     * invalidate prior active codes for the user, and send the approval email.
     *
     * @return array{sent: bool, fallback_logged: bool, error: ?string, expires_in_minutes: int}
     */
    public static function issueAndSend(User $user, Request $request): array
    {
        $ttlMinutes = max(1, (int) config('security.otp_ttl_minutes', 10));
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Invalidate any previous unconsumed login OTPs for this user
        LoginOtpCode::where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        LoginOtpCode::create([
            'user_id'    => $user->id,
            'code_hash'  => Hash::make($code),
            'expires_at' => now()->addMinutes($ttlMinutes),
            'attempts'   => 0,
            'ip_address' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
        ]);

        // In local development only, write the OTP to laravel.log to aid testing demo @mys.gov.lr accounts
        if (app()->environment('local')) {
            Log::info('[MYS HRMS LOCAL 2FA OTP]', [
                'email'      => $user->email,
                'code'       => $code,
                'expires_at' => now()->addMinutes($ttlMinutes)->toDateTimeString(),
            ]);
        }

        try {
            Mail::to($user->email)->send(new LoginOtpMail(
                user: $user,
                code: $code,
                ttlMinutes: $ttlMinutes,
                ipAddress: (string) $request->ip(),
                userAgent: (string) $request->userAgent(),
                requestedAt: now()->format('d M Y, h:i:s A'),
            ));

            return [
                'sent'               => true,
                'fallback_logged'    => app()->environment('local'),
                'error'              => null,
                'expires_in_minutes' => $ttlMinutes,
            ];
        } catch (\Throwable $e) {
            Log::error('Failed to send 2FA login verification email.', [
                'user_id' => $user->id,
                'email'   => $user->email,
                'error'   => $e->getMessage(),
            ]);

            return [
                'sent'               => false,
                'fallback_logged'    => app()->environment('local'),
                'error'              => $e->getMessage(),
                'expires_in_minutes' => $ttlMinutes,
            ];
        }
    }

    /**
     * Verify a submitted 6-digit OTP for the pending user.
     *
     * @return array{valid: bool, message: string, locked: bool}
     */
    public static function verify(User $user, string $submittedCode): array
    {
        $cleanCode = preg_replace('/\D+/', '', $submittedCode) ?? '';
        $maxAttempts = max(1, (int) config('security.otp_max_attempts', 5));

        $otp = LoginOtpCode::where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if (!$otp) {
            return [
                'valid'   => false,
                'message' => 'No active verification code found. Please click "Resend Code" to receive a new 6-digit code.',
                'locked'  => true,
            ];
        }

        if ($otp->isExpired()) {
            $otp->update(['consumed_at' => now()]);
            return [
                'valid'   => false,
                'message' => 'This 6-digit verification code has expired. Please request a new code.',
                'locked'  => true,
            ];
        }

        if ($otp->attempts >= $maxAttempts) {
            $otp->update(['consumed_at' => now()]);
            return [
                'valid'   => false,
                'message' => 'Too many invalid attempts. This code has been invalidated — please request a new code.',
                'locked'  => true,
            ];
        }

        if (strlen($cleanCode) !== 6 || !Hash::check($cleanCode, $otp->code_hash)) {
            $otp->increment('attempts');
            $remaining = max(0, $maxAttempts - $otp->attempts);

            if ($remaining === 0) {
                $otp->update(['consumed_at' => now()]);
                return [
                    'valid'   => false,
                    'message' => 'Too many incorrect codes entered. Please click "Resend Code" to get a new 6-digit code.',
                    'locked'  => true,
                ];
            }

            return [
                'valid'   => false,
                'message' => "Invalid 6-digit verification code. You have {$remaining} attempt" . ($remaining === 1 ? '' : 's') . ' remaining.',
                'locked'  => false,
            ];
        }

        // Valid code — consume immediately (single-use)
        $otp->update(['consumed_at' => now()]);

        return [
            'valid'   => true,
            'message' => 'Verification successful.',
            'locked'  => false,
        ];
    }

    /**
     * Mask an email address for display on the 2FA screen (e.g. ad***@mys.gov.lr).
     */
    public static function maskEmail(string $email): string
    {
        if (!str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);
        $len = strlen($local);

        if ($len <= 2) {
            $maskedLocal = substr($local, 0, 1) . '***';
        } else {
            $maskedLocal = substr($local, 0, 2) . str_repeat('*', min(5, $len - 2)) . substr($local, -1);
        }

        return "{$maskedLocal}@{$domain}";
    }
}
