<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use App\Services\Settings\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionUnlocked
{
    public function __construct(
        protected SettingsService $settings
    ) {}

    /**
     * Handle an incoming request.
     *
     * Enforces server-side session lock both when already locked AND when the
     * configured `system.session_lock_minutes` inactivity duration has elapsed
     * (whenever `system.session_lock_enabled` is true). Does not rely on JS alone.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        // Exclude lock lifecycle endpoints and logout from being blocked
        if ($request->routeIs('session.lock', 'session.unlock', 'session.lock-status', 'session.locked', 'logout')) {
            return $next($request);
        }

        // 1. Already locked -> enforce immediately
        if ($request->session()->get('hims_session_locked', false) === true) {
            return $this->lockedResponse($request);
        }

        // 2. Server-side automatic inactivity lock enforcement
        $lockEnabled = (bool) $this->settings->get('system.session_lock_enabled', true);

        if ($lockEnabled) {
            $isPassivePolling = $request->routeIs(
                'notifications.unread-count',
                'notifications.recent',
                'messages.recent'
            );

            $lockMinutes  = max(1, (int) $this->settings->get('system.session_lock_minutes', 3));
            $lastActiveTs = $request->session()->get('hims_last_activity_ts');

            if ($lastActiveTs !== null && (now()->timestamp - (int) $lastActiveTs) >= ($lockMinutes * 60)) {
                /** @var \App\Models\User $user */
                $user = Auth::user();

                $request->session()->put('hims_session_locked', true);
                $request->session()->put('hims_unlock_attempts', 0);

                try {
                    ActivityLog::create([
                        'user_id'     => $user->id,
                        'action'      => 'Session Locked',
                        'module'      => ActivityLog::MODULE_AUTH,
                        'severity'    => ActivityLog::SEVERITY_WARNING,
                        'result'      => ActivityLog::RESULT_SUCCESS,
                        'description' => "User session automatically locked server-side after {$lockMinutes} minute(s) of inactivity for account [{$user->email}].",
                        'ip_address'  => $request->ip(),
                        'logged_at'   => now(),
                    ]);
                } catch (\Throwable $e) {}

                return $this->lockedResponse($request);
            }

            if (! $isPassivePolling) {
                $request->session()->put('hims_last_activity_ts', now()->timestamp);
            }
        }

        return $next($request);
    }

    protected function lockedResponse(Request $request): Response
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'locked'   => true,
                'message'  => 'Session is locked due to inactivity.',
                'redirect' => route('session.locked'),
            ], 423);
        }

        return redirect()->route('session.locked');
    }
}
