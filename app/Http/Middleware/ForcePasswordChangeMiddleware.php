<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChangeMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->mustChangePassword()) {
            if (!$request->routeIs('password.change.form', 'password.change.update', 'logout')) {
                $reason = $user->force_password_change
                    ? 'For your security, please set a new permanent password on your first sign-in.'
                    : 'Your password has expired after ' . config('security.password_expiry_days', 90) . ' days. Ministry security policy requires updating your password every ' . config('security.password_expiry_days', 90) . ' days.';

                return redirect()->route('password.change.form')->with('warning', $reason);
            }
        }

        return $next($request);
    }
}
