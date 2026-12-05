<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * EnsureOtpVerified — Prevents authenticated users from accessing protected routes
 * while their OTP verification is still pending.
 *
 * This is the primary OTP bypass-prevention mechanism.
 *
 * After a successful password login, the controller stores 'otp_pending_user_id'
 * in the session WITHOUT calling Auth::login(). This middleware checks for that
 * marker on fully-authenticated sessions (which should not occur in normal flow,
 * but is a safety net against edge cases).
 *
 * The middleware only takes action when:
 *   - The user IS fully authenticated (Auth::check() === true)
 *   - AND session has 'otp_pending_user_id' still set
 *
 * In practice, Auth::login() is only called AFTER OTP verification, so this
 * middleware primarily catches any edge case where those two states coexist.
 */
class EnsureOtpVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        // Only intercept fully-authenticated sessions
        if (Auth::check()) {
            // 1. If an OTP pending marker still exists on this session, redirect back to OTP verification.
            if ($request->session()->has('otp_pending_user_id')) {
                return redirect()->route('otp.verify');
            }

            // 2. Reject remember-me recaller authentication whenever OTP verification is required.
            if (Auth::guard('web')->viaRemember() && app(\App\Services\OtpService::class)->isOtpRequiredOnLogin()) {
                $user = Auth::user();
                if ($user) {
                    $user->update(['remember_token' => null]);
                }

                cookie()->queue(cookie()->forget(Auth::guard('web')->getRecallerName()));
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Please sign in and complete OTP verification to continue.',
                ]);
            }
        }

        return $next($request);
    }
}
