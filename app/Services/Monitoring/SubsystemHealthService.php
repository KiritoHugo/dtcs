<?php

namespace App\Services\Monitoring;

use App\Models\ActivityLog;
use App\Models\SubsystemHealthCheck;
use App\Services\Audit\AuditLogger;
use App\Services\Pharmacy\Clients\SupplyRequestApiClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Real technical health monitoring for the 5 DTCS clinical subsystems:
 *   LIS, RIS, PMS, SORS, DNMS.
 *
 * Rules:
 * - Never marks a subsystem Operational just because a dashboard URL exists.
 * - Verifies route & controller resolution, core database tables, read-only query connectivity,
 *   and subsystem-specific runtime dependencies (e.g., storage writability for RIS imaging,
 *   config/API health for PMS supply subsystem).
 * - Never exposes API credentials, database passwords, or internal secrets.
 * - Uses 60-second caching by default to avoid excessive health-check queries.
 */
class SubsystemHealthService
{
    public const CACHE_KEY = 'dtcs_super_admin_subsystem_health_v1';
    public const CACHE_TTL_SECONDS = 60;

    /**
     * Authoritative definition of the 5 DTCS subsystems and their technical probes.
     *
     * @return array<string, array<string, mixed>>
     */
    public function definitions(): array
    {
        return [
            'LIS' => [
                'code'            => 'LIS',
                'name'            => 'Laboratory Information System (LIS)',
                'route_name'      => 'lab.dashboard',
                'controller'      => \App\Http\Controllers\Lab\LabRequestController::class,
                'required_tables' => ['lab_tests', 'lab_requests', 'lab_request_items', 'lab_results'],
                'probe_table'     => 'lab_tests',
            ],
            'RIS' => [
                'code'            => 'RIS',
                'name'            => 'Radiology Information System (RIS)',
                'route_name'      => 'radiology.dashboard',
                'controller'      => \App\Http\Controllers\Radiology\RadiologyRequestController::class,
                'required_tables' => ['radiology_requests', 'radiology_reports', 'catalog_services'],
                'probe_table'     => 'radiology_requests',
                'storage_dir'     => storage_path('app/public'),
            ],
            'PMS' => [
                'code'            => 'PMS',
                'name'            => 'Pharmacy Management System (PMS)',
                'route_name'      => 'pharmacy.dashboard',
                'controller'      => \App\Http\Controllers\Pharmacy\PrescriptionController::class,
                'required_tables' => ['pharmacy_products', 'prescriptions', 'pharmacy_order_requests'],
                'probe_table'     => 'pharmacy_products',
            ],
            'SORS' => [
                'code'            => 'SORS',
                'name'            => 'Surgical Operations and Scheduling System (SORS)',
                'route_name'      => 'surgery.dashboard',
                'controller'      => \App\Http\Controllers\Surgery\SurgeryRequestController::class,
                'required_tables' => ['surgery_requests', 'surgery_schedules'],
                'probe_table'     => 'surgery_requests',
            ],
            'DNMS' => [
                'code'            => 'DNMS',
                'name'            => 'Dietary and Nutrition Management System (DNMS)',
                'route_name'      => 'diet.dashboard',
                'controller'      => \App\Http\Controllers\Diet\DietRequestController::class,
                'required_tables' => ['diet_requests', 'diet_plans'],
                'probe_table'     => 'diet_requests',
            ],
        ];
    }

    /**
     * Get cached subsystem health overview, or force a fresh probe.
     *
     * @return array{
     *   subsystems: array<int, array<string, mixed>>,
     *   summary: array{total: int, operational: int, degraded: int, unavailable: int, unknown: int},
     *   collected_at: string,
     *   from_cache: bool
     * }
     */
    public function getHealthOverview(bool $forceRefresh = false, ?int $triggeredBy = null): array
    {
        if (! $forceRefresh) {
            $cached = Cache::get(self::CACHE_KEY);
            if (is_array($cached) && ! empty($cached['subsystems'])) {
                $cached['from_cache'] = true;
                return $cached;
            }
        }

        $results = [];
        $summary = [
            'total'       => 0,
            'operational' => 0,
            'degraded'    => 0,
            'unavailable' => 0,
            'unknown'     => 0,
        ];

        foreach ($this->definitions() as $code => $def) {
            $probe = $this->probeSubsystem($def, $triggeredBy);
            $results[] = $probe;
            $summary['total']++;

            match ($probe['status']) {
                SubsystemHealthCheck::STATUS_OPERATIONAL => $summary['operational']++,
                SubsystemHealthCheck::STATUS_DEGRADED    => $summary['degraded']++,
                SubsystemHealthCheck::STATUS_UNAVAILABLE => $summary['unavailable']++,
                default                                  => $summary['unknown']++,
            };
        }

        $payload = [
            'subsystems'   => $results,
            'summary'      => $summary,
            'collected_at' => now()->toIso8601String(),
            'from_cache'   => false,
        ];

        Cache::put(self::CACHE_KEY, $payload, self::CACHE_TTL_SECONDS);

        return $payload;
    }

    /**
     * Execute a real technical health probe against a single subsystem.
     *
     * @param  array<string, mixed>  $def
     * @return array<string, mixed>
     */
    public function probeSubsystem(array $def, ?int $triggeredBy = null): array
    {
        $code      = (string) $def['code'];
        $name      = (string) $def['name'];
        $startedAt = microtime(true);

        $appConnected   = false;
        $dbConnected    = false;
        $missingTables  = [];
        $warnings       = [];
        $errors         = [];
        $status         = SubsystemHealthCheck::STATUS_UNKNOWN;

        // 1. Application layer check: route exists AND controller resolves cleanly
        try {
            $routeExists      = Route::has($def['route_name']);
            $controllerExists = class_exists($def['controller']);
            $appConnected     = $routeExists && $controllerExists;

            if (! $routeExists) {
                $errors[] = "Subsystem entry route [{$def['route_name']}] is not registered.";
            }
            if (! $controllerExists) {
                $errors[] = 'Primary subsystem controller class could not be resolved.';
            }
        } catch (\Throwable $e) {
            $appConnected = false;
            $errors[] = 'Application layer verification error: ' . $this->sanitizeError($e->getMessage());
        }

        // 2. Database layer check: live SELECT 1 + required schema presence + read-only count check
        try {
            DB::selectOne('SELECT 1 AS alive');

            foreach ($def['required_tables'] as $tbl) {
                if (! Schema::hasTable($tbl)) {
                    $missingTables[] = $tbl;
                }
            }

            if (empty($missingTables)) {
                DB::table($def['probe_table'])->limit(1)->count();
                $dbConnected = true;
            } else {
                $dbConnected = false;
                $errors[] = 'Missing required database table(s): ' . implode(', ', $missingTables) . '.';
            }
        } catch (\Throwable $e) {
            $dbConnected = false;
            $errors[] = 'Database connectivity check failed: ' . $this->sanitizeError($e->getMessage());
        }

        // 3. Subsystem-specific operational checks (strictly technical, no clinical mutations)
        if ($code === 'RIS' && ! empty($def['storage_dir'])) {
            if (! is_dir($def['storage_dir']) || ! is_writable($def['storage_dir'])) {
                $warnings[] = 'Radiology imaging storage directory is not writable.';
            }
        }

        if ($code === 'PMS') {
            try {
                /** @var SupplyRequestApiClient $apiClient */
                $apiClient = app(SupplyRequestApiClient::class);
                if ($apiClient->isEnabled() && ($configErr = $apiClient->validateConfiguration())) {
                    $warnings[] = 'External Supply API configuration warning: ' . $this->sanitizeError($configErr);
                }
            } catch (\Throwable $e) {
                $warnings[] = 'Supply API client inspection warning.';
            }
        }

        // 4. Determine honest status
        if (! $appConnected || ! $dbConnected) {
            $status = SubsystemHealthCheck::STATUS_UNAVAILABLE;
        } elseif (! empty($warnings)) {
            $status = SubsystemHealthCheck::STATUS_DEGRADED;
        } else {
            $status = SubsystemHealthCheck::STATUS_OPERATIONAL;
        }

        $responseTimeMs = (int) max(1, round((microtime(true) - $startedAt) * 1000));
        $errorMessage   = ! empty($errors)
            ? implode(' ', $errors)
            : (! empty($warnings) ? implode(' ', $warnings) : null);

        $checkedAt = now();

        // 5. Persist check record (non-blocking)
        try {
            if (Schema::hasTable('subsystem_health_checks')) {
                SubsystemHealthCheck::create([
                    'subsystem_code'   => $code,
                    'subsystem_name'   => $name,
                    'status'           => $status,
                    'app_connected'    => $appConnected,
                    'db_connected'     => $dbConnected,
                    'response_time_ms' => $responseTimeMs,
                    'error_message'    => $errorMessage,
                    'details'          => [
                        'required_tables_checked' => count($def['required_tables']),
                        'missing_tables'          => $missingTables,
                        'warnings'                => $warnings,
                    ],
                    'checked_at'       => $checkedAt,
                    'checked_by'       => $triggeredBy,
                ]);
            }
        } catch (\Throwable $e) {
            // Do not fail health view if history persistence fails
        }

        // 6. Log critical outage to Audit Logs (deduplicated per 10 min window per subsystem)
        if ($status === SubsystemHealthCheck::STATUS_UNAVAILABLE) {
            $dedupKey = "dtcs_health_audit_outage_{$code}";
            if (! Cache::has($dedupKey)) {
                Cache::put($dedupKey, true, 600);
                AuditLogger::log(
                    action: 'Subsystem Health Failure Detected',
                    module: 'Monitoring',
                    description: "Subsystem [{$code}] reported Unavailable during health check. Error: " . ($errorMessage ?: 'Unknown failure'),
                    severity: ActivityLog::SEVERITY_CRITICAL,
                    result: ActivityLog::RESULT_FAILED,
                    userId: $triggeredBy,
                    extra: [
                        'actor_type'        => $triggeredBy ? 'user' : 'system',
                        'activity_category' => 'Monitoring',
                    ]
                );
            }
        }

        // 7. Retrieve last successful check & last failure timestamps
        $lastSuccess = null;
        $lastFailure = null;
        try {
            if (Schema::hasTable('subsystem_health_checks')) {
                $lastSuccess = SubsystemHealthCheck::where('subsystem_code', $code)
                    ->where('status', SubsystemHealthCheck::STATUS_OPERATIONAL)
                    ->max('checked_at');

                $lastFailure = SubsystemHealthCheck::where('subsystem_code', $code)
                    ->whereIn('status', [SubsystemHealthCheck::STATUS_DEGRADED, SubsystemHealthCheck::STATUS_UNAVAILABLE])
                    ->max('checked_at');
            }
        } catch (\Throwable $e) {}

        return [
            'code'                  => $code,
            'name'                  => $name,
            'status'                => $status,
            'app_connected'         => $appConnected,
            'db_connected'          => $dbConnected,
            'response_time_ms'      => $responseTimeMs,
            'last_successful_check' => $lastSuccess,
            'last_detected_failure' => $lastFailure,
            'checked_at'            => $checkedAt->toIso8601String(),
            'error_message'         => $errorMessage,
            'warnings'              => $warnings,
            'tables_verified'       => count($def['required_tables']) - count($missingTables),
            'tables_required'       => count($def['required_tables']),
        ];
    }

    protected function sanitizeError(string $message): string
    {
        // Strip potential connection passwords or credentials
        $sanitized = preg_replace('/(password|pwd|api[_-]?key|token|secret)\s*[:=]\s*[^\s;,]+/i', '$1=[REDACTED]', $message) ?? $message;
        return mb_substr(trim($sanitized), 0, 350);
    }
}
