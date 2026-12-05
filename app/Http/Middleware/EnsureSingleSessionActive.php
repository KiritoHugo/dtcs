<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSingleSessionActive
{
    /**
     * Handle an incoming request.
     *
     * Verifies that the authenticated user's current session matches the single registered
     * active_session_id for their account. Updates last_activity_at timestamp on valid requests.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            // Exclude logout endpoint so controller cleanup and audit logging execute properly
            if ($request->routeIs('logout')) {
                return $next($request);
            }

            /** @var \App\Models\User $user */
            $user             = Auth::user();
            $currentSessionId = $request->session()->getId();
            $singleSessionOn  = (bool) app(\App\Services\Settings\SettingsService::class)->get('system.single_session_enabled', true);

            // If single-session enforcement is enabled and registered active_session_id does not match
            if ($singleSessionOn && $user->active_session_id !== null && $user->active_session_id !== $currentSessionId) {
                Auth::guard('web')->logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('session_replaced', true);
            }

            // Update activity timestamp for active session
            $user->touchLastActivity($currentSessionId);
        }

        return $next($request);
    }
}
