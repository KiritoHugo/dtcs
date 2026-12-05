<?php

namespace App\Services\Monitoring;

use App\Models\SystemRequestMetric;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Collects real application performance and server resource utilization metrics.
 *
 * Rules:
 * - Never invents measurements.
 * - Explicitly identifies metric source and collection timestamp.
 * - Clearly marks platform-unavailable metrics (e.g., OS CPU load on Windows).
 * - Uses short caching (30s) to avoid heavy queries on every page load.
 */
class SystemPerformanceService
{
    public const CACHE_KEY = 'dtcs_super_admin_system_performance_v1';
    public const CACHE_TTL_SECONDS = 30;

    /**
     * @return array<string, mixed>
     */
    public function getPerformanceOverview(bool $forceRefresh = false): array
    {
        if (! $forceRefresh) {
            $cached = Cache::get(self::CACHE_KEY);
            if (is_array($cached)) {
                $cached['from_cache'] = true;
                return $cached;
            }
        }

        $collectedAt = now()->toIso8601String();
        $windowStart = now()->subHours(24);

        // 1. Application HTTP Response Time, Request Volume & Error Rate (24h window)
        $requestMetrics = $this->collectRequestMetrics($windowStart);

        // 2. Server CPU Utilization (POSIX sys_getloadavg where available)
        $cpu = $this->collectCpuMetrics();

        // 3. PHP Process Memory Utilization
        $memory = $this->collectMemoryMetrics();

        // 4. Server Disk / Storage Utilization
        $storage = $this->collectStorageMetrics();

        // 5. Application / Database Uptime
        $uptime = $this->collectUptimeMetrics();

        // 6. Queue & Background Job Status
        $queue = $this->collectQueueMetrics();

        $payload = [
            'collected_at' => $collectedAt,
            'from_cache'   => false,
            'window_label' => 'Last 24 Hours',
            'http'         => $requestMetrics,
            'cpu'          => $cpu,
            'memory'       => $memory,
            'storage'      => $storage,
            'uptime'       => $uptime,
            'queue'        => $queue,
            'environment'  => [
                'php_version'     => PHP_VERSION,
                'laravel_version' => app()->version(),
                'os'              => PHP_OS_FAMILY . ' (' . php_uname('s') . ')',
                'app_env'         => (string) config('app.env'),
                'cache_driver'    => (string) config('cache.default'),
                'session_driver'  => (string) config('session.driver'),
            ],
        ];

        Cache::put(self::CACHE_KEY, $payload, self::CACHE_TTL_SECONDS);

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    protected function collectRequestMetrics(\Carbon\Carbon $since): array
    {
        if (! Schema::hasTable('system_request_metrics')) {
            return [
                'available'       => false,
                'source'          => 'system_request_metrics table (unavailable)',
                'request_count'   => 0,
                'avg_response_ms' => null,
                'max_response_ms' => null,
                'error_count'     => 0,
                'error_4xx_count' => 0,
                'error_5xx_count' => 0,
                'error_rate_pct'  => null,
                'hourly_trend'    => [],
                'slowest_routes'  => [],
            ];
        }

        $agg = SystemRequestMetric::where('recorded_at', '>=', $since)
            ->selectRaw('COUNT(*) as total_requests')
            ->selectRaw('AVG(duration_ms) as avg_ms')
            ->selectRaw('MAX(duration_ms) as max_ms')
            ->selectRaw('SUM(CASE WHEN is_error = 1 THEN 1 ELSE 0 END) as error_count')
            ->selectRaw('SUM(CASE WHEN status_code >= 400 AND status_code < 500 THEN 1 ELSE 0 END) as error_4xx')
            ->selectRaw('SUM(CASE WHEN status_code >= 500 THEN 1 ELSE 0 END) as error_5xx')
            ->first();

        $totalRequests = (int) ($agg->total_requests ?? 0);
        $errorCount    = (int) ($agg->error_count ?? 0);
        $errorRatePct  = $totalRequests > 0 ? round(($errorCount / $totalRequests) * 100, 2) : 0.0;

        $slowestRoutes = SystemRequestMetric::where('recorded_at', '>=', $since)
            ->selectRaw('COALESCE(route_name, path) as endpoint')
            ->selectRaw('COUNT(*) as hits')
            ->selectRaw('ROUND(AVG(duration_ms), 1) as avg_ms')
            ->selectRaw('MAX(duration_ms) as max_ms')
            ->selectRaw('SUM(CASE WHEN is_error = 1 THEN 1 ELSE 0 END) as errors')
            ->groupByRaw('COALESCE(route_name, path)')
            ->orderByDesc('avg_ms')
            ->limit(8)
            ->get()
            ->map(fn ($r) => [
                'endpoint' => (string) $r->endpoint,
                'hits'     => (int) $r->hits,
                'avg_ms'   => (float) $r->avg_ms,
                'max_ms'   => (int) $r->max_ms,
                'errors'   => (int) $r->errors,
            ])
            ->all();

        $hourlyRaw = SystemRequestMetric::where('recorded_at', '>=', now()->subHours(12))
            ->selectRaw("DATE_FORMAT(recorded_at, '%H:00') as hour_bucket")
            ->selectRaw('COUNT(*) as hits')
            ->selectRaw('ROUND(AVG(duration_ms), 1) as avg_ms')
            ->selectRaw('SUM(CASE WHEN is_error = 1 THEN 1 ELSE 0 END) as errors')
            ->groupBy('hour_bucket')
            ->orderBy('hour_bucket')
            ->get()
            ->keyBy('hour_bucket');

        $hourlyTrend = [];
        for ($i = 11; $i >= 0; $i--) {
            $bucket = now()->subHours($i)->format('H:00');
            $row    = $hourlyRaw->get($bucket);
            $hourlyTrend[] = [
                'label'  => $bucket,
                'hits'   => (int) ($row->hits ?? 0),
                'avg_ms' => (float) ($row->avg_ms ?? 0),
                'errors' => (int) ($row->errors ?? 0),
            ];
        }

        return [
            'available'       => true,
            'source'          => 'DTCS HTTP Telemetry Middleware (system_request_metrics, 24h)',
            'request_count'   => $totalRequests,
            'avg_response_ms' => $totalRequests > 0 ? round((float) $agg->avg_ms, 1) : null,
            'max_response_ms' => $totalRequests > 0 ? (int) $agg->max_ms : null,
            'error_count'     => $errorCount,
            'error_4xx_count' => (int) ($agg->error_4xx ?? 0),
            'error_5xx_count' => (int) ($agg->error_5xx ?? 0),
            'error_rate_pct'  => $errorRatePct,
            'hourly_trend'    => $hourlyTrend,
            'slowest_routes'  => $slowestRoutes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function collectCpuMetrics(): array
    {
        if (function_exists('sys_getloadavg')) {
            $load = @sys_getloadavg();
            if (is_array($load) && count($load) >= 3) {
                return [
                    'available' => true,
                    'source'    => 'PHP sys_getloadavg() (POSIX OS Load Average)',
                    'load_1m'   => round((float) $load[0], 2),
                    'load_5m'   => round((float) $load[1], 2),
                    'load_15m'  => round((float) $load[2], 2),
                    'note'      => '1m / 5m / 15m load averages reported by OS kernel.',
                ];
            }
        }

        return [
            'available' => false,
            'source'    => 'OS CPU Telemetry (Unavailable on ' . PHP_OS_FAMILY . ' PHP runtime)',
            'load_1m'   => null,
            'load_5m'   => null,
            'load_15m'  => null,
            'note'      => 'POSIX sys_getloadavg() is not supported by this host OS runtime. Host-level APM/OS agent required for live CPU percentage.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function collectMemoryMetrics(): array
    {
        $usedBytes = memory_get_usage(true);
        $peakBytes = memory_get_peak_usage(true);
        $limitRaw  = (string) ini_get('memory_limit');
        $limitBytes = $this->parseIniBytes($limitRaw);

        $pct = ($limitBytes > 0) ? round(($usedBytes / $limitBytes) * 100, 1) : null;

        return [
            'available'   => true,
            'source'      => 'PHP Runtime (memory_get_usage / memory_limit)',
            'used_mb'     => round($usedBytes / 1048576, 2),
            'peak_mb'     => round($peakBytes / 1048576, 2),
            'limit_raw'   => $limitRaw,
            'limit_mb'    => $limitBytes > 0 ? round($limitBytes / 1048576, 1) : null,
            'percent'     => $pct,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function collectStorageMetrics(): array
    {
        $path  = storage_path();
        $total = @disk_total_space($path);
        $free  = @disk_free_space($path);

        if ($total === false || $free === false || $total <= 0) {
            return [
                'available' => false,
                'source'    => 'PHP disk_total_space / disk_free_space (Unavailable)',
                'total_gb'  => null,
                'used_gb'   => null,
                'free_gb'   => null,
                'percent'   => null,
            ];
        }

        $used = max(0, $total - $free);

        return [
            'available' => true,
            'source'    => 'Server Filesystem (storage_path volume)',
            'total_gb'  => round($total / 1073741824, 2),
            'used_gb'   => round($used / 1073741824, 2),
            'free_gb'   => round($free / 1073741824, 2),
            'percent'   => round(($used / $total) * 100, 1),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function collectUptimeMetrics(): array
    {
        // Primary honest source: MySQL server Uptime status (real server-level counter)
        try {
            $row = DB::selectOne("SHOW GLOBAL STATUS LIKE 'Uptime'");
            if ($row && isset($row->Value)) {
                $seconds = (int) $row->Value;
                return [
                    'available' => true,
                    'source'    => 'Database Server Uptime (SHOW GLOBAL STATUS LIKE Uptime)',
                    'seconds'   => $seconds,
                    'formatted' => $this->formatSeconds($seconds),
                    'note'      => 'Host OS / web daemon uptime requires OS-level monitoring; database engine uptime is reported directly.',
                ];
            }
        } catch (\Throwable $e) {}

        return [
            'available' => false,
            'source'    => 'Runtime Uptime (Unavailable)',
            'seconds'   => null,
            'formatted' => 'Unavailable',
            'note'      => 'Server uptime could not be queried from the current runtime environment.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function collectQueueMetrics(): array
    {
        $driver = (string) config('queue.default', 'sync');
        $pendingJobs = null;
        $failedJobs  = null;

        try {
            if (Schema::hasTable('jobs')) {
                $pendingJobs = DB::table('jobs')->count();
            }
            if (Schema::hasTable('failed_jobs')) {
                $failedJobs = DB::table('failed_jobs')->count();
            }
        } catch (\Throwable $e) {}

        return [
            'available'    => true,
            'source'       => 'Laravel Queue Config & jobs/failed_jobs Tables',
            'driver'       => $driver,
            'mode_label'   => $driver === 'sync' ? 'Synchronous (Inline Execution)' : 'Asynchronous (' . $driver . ')',
            'pending_jobs' => $pendingJobs,
            'failed_jobs'  => $failedJobs,
        ];
    }

    protected function parseIniBytes(string $val): int
    {
        $val = trim($val);
        if ($val === '' || $val === '-1') {
            return 0;
        }
        $last = strtolower($val[strlen($val) - 1]);
        $num  = (int) $val;

        return match ($last) {
            'g' => $num * 1073741824,
            'm' => $num * 1048576,
            'k' => $num * 1024,
            default => $num,
        };
    }

    protected function formatSeconds(int $seconds): string
    {
        $days    = intdiv($seconds, 86400);
        $hours   = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        $parts = [];
        if ($days > 0) {
            $parts[] = "{$days}d";
        }
        if ($hours > 0 || $days > 0) {
            $parts[] = "{$hours}h";
        }
        $parts[] = "{$minutes}m";

        return implode(' ', $parts);
    }
}
