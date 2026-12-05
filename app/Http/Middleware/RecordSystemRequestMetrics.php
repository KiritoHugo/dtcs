<?php

namespace App\Http\Middleware;

use App\Models\SystemRequestMetric;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lightweight fail-safe telemetry recorder for real application response time,
 * request volume, and HTTP 4xx/5xx error rate tracking.
 *
 * Never blocks requests, never stores secrets or stack traces.
 */
class RecordSystemRequestMetrics
{
    private static ?bool $tableAvailable = null;

    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);

        /** @var Response $response */
        $response = $next($request);

        try {
            if ($this->shouldSkip($request)) {
                return $response;
            }

            if (self::$tableAvailable === null) {
                self::$tableAvailable = Schema::hasTable('system_request_metrics');
            }
            if (! self::$tableAvailable) {
                return $response;
            }

            $durationMs = (int) max(1, round((microtime(true) - $start) * 1000));
            $statusCode = $response->getStatusCode();
            $isError    = $statusCode >= 400;

            $errorCategory = null;
            $errorMessage  = null;
            if ($isError) {
                $errorCategory = match (true) {
                    $statusCode === 401 => 'Authentication (401)',
                    $statusCode === 403 => 'Authorization (403)',
                    $statusCode === 404 => 'Not Found (404)',
                    $statusCode === 419 => 'CSRF / Session Expired (419)',
                    $statusCode === 422 => 'Validation Error (422)',
                    $statusCode === 423 => 'Session Locked (423)',
                    $statusCode === 429 => 'Rate Limited (429)',
                    $statusCode >= 500  => 'Server Error (5xx)',
                    default             => 'Client Error (4xx)',
                };
                $errorMessage = sprintf(
                    'HTTP %d on %s /%s',
                    $statusCode,
                    strtoupper($request->method()),
                    ltrim($request->path(), '/')
                );
            }

            SystemRequestMetric::create([
                'method'         => substr(strtoupper($request->method()), 0, 10),
                'path'           => substr('/' . ltrim($request->path(), '/'), 0, 255),
                'route_name'     => $request->route()?->getName() ? substr((string) $request->route()->getName(), 0, 150) : null,
                'status_code'    => $statusCode,
                'duration_ms'    => $durationMs,
                'is_error'       => $isError,
                'error_category' => $errorCategory,
                'error_message'  => $errorMessage,
                'user_id'        => Auth::id(),
                'ip_address'     => $request->ip(),
                'recorded_at'    => now(),
            ]);
        } catch (\Throwable $e) {
            // Never impact the user response if telemetry storage fails.
        }

        return $response;
    }

    protected function shouldSkip(Request $request): bool
    {
        if ($request->routeIs(
            'notifications.unread-count',
            'notifications.recent',
            'messages.recent',
            'session.lock-status',
            'branding.logo'
        )) {
            return true;
        }

        $path = ltrim($request->path(), '/');
        if (str_starts_with($path, 'build/') || str_starts_with($path, 'assets/') || str_starts_with($path, 'css/') || str_starts_with($path, 'js/')) {
            return true;
        }

        return false;
    }
}
