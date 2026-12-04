<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * EnsureUserIsActive — globally terminates any existing authenticated web session
 * belonging to a deactivated user (is_active = false), preventing access to both
 * role-protected and non-role-protected routes (e.g. /notifications, /settings, /messages, /dashboard).
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            if ($request->routeIs('logout') || $request->routeIs('login') || $request->is('login') || $request->is('logout')) {
                return $next($request);
            }

            /** @var User|null $user */
            $user = Auth::user();

            if ($user && $user->is_active === false) {
                try {
                    User::where('id', $user->id)->update(['active_session_id' => null]);
                } catch (\Throwable $e) {
                    // Do not block forced logout if DB write fails
                }

                Auth::guard('web')->logout();

                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Your account has been deactivated. Please contact your System Administrator.',
                    ], 403);
                }

                return redirect()->route('login')->withErrors([
                    'email' => 'Your account has been deactivated. Please contact your System Administrator.',
                ]);
            }
        }

        return $next($request);
    }
}
