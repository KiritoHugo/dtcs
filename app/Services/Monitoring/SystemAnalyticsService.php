<?php

namespace App\Services\Monitoring;

use App\Models\ActivityLog;
use App\Models\DietRequest;
use App\Models\LabRequest;
use App\Models\PharmacyOrderRequest;
use App\Models\Prescription;
use App\Models\RadiologyRequest;
use App\Models\SubsystemHealthCheck;
use App\Models\SurgeryRequest;
use App\Models\SystemRequestMetric;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Centralized database-backed System Analytics service for Super Admin.
 * Answers: "How is the DTCS platform performing?"
 *
 * Zero fabricated or hardcoded demonstration values. Every metric is derived from
 * real database records or live monitoring services, with explicit date range filtering.
 */
class SystemAnalyticsService
{
    public function __construct(
        protected SubsystemHealthService $healthService,
        protected DatabaseMonitoringService $databaseService,
        protected IntegrationMonitoringService $integrationService
    ) {}

    /**
     * Resolve selectable reporting date window (today, 7d, 30d, custom).
     *
     * @return array{range: string, start: Carbon, end: Carbon, label: string}
     */
    public function resolveDateRange(string $range, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $end = now()->endOfDay();

        return match ($range) {
            'today' => [
                'range' => 'today',
                'start' => now()->startOfDay(),
                'end'   => $end,
                'label' => 'Today (' . now()->format('M d, Y') . ')',
            ],
            '30d' => [
                'range' => '30d',
                'start' => now()->subDays(29)->startOfDay(),
                'end'   => $end,
                'label' => 'Last 30 Days',
            ],
            'custom' => [
                'range' => 'custom',
                'start' => $dateFrom ? Carbon::parse($dateFrom)->startOfDay() : now()->subDays(6)->startOfDay(),
                'end'   => $dateTo ? Carbon::parse($dateTo)->endOfDay() : $end,
                'label' => ($dateFrom ?: now()->subDays(6)->toDateString()) . ' to ' . ($dateTo ?: now()->toDateString()),
            ],
            default => [
                'range' => '7d',
                'start' => now()->subDays(6)->startOfDay(),
                'end'   => $end,
                'label' => 'Last 7 Days',
            ],
        };
    }

    /**
     * Build complete System Analytics payload for the selected window.
     *
     * @return array<string, mixed>
     */
    public function buildAnalytics(string $range = '7d', ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $window = $this->resolveDateRange($range, $dateFrom, $dateTo);
        $start  = $window['start'];
        $end    = $window['end'];

        // A. System Overview Cards
        $totalRegisteredAccounts = User::count();
        $activeSessionsNow       = User::whereNotNull('active_session_id')
            ->where('last_activity_at', '>=', now()->subMinutes(15))
            ->count();
        $uniqueActiveUsersWindow = ActivityLog::whereBetween('logged_at', [$start, $end])
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->count('user_id');

        $healthOverview = $this->healthService->getHealthOverview(false);
        $subsystemsOperational = (int) ($healthOverview['summary']['operational'] ?? 0);
        $subsystemsTotal       = (int) ($healthOverview['summary']['total'] ?? 5);

        $httpErrorsCount = Schema::hasTable('system_request_metrics')
            ? SystemRequestMetric::whereBetween('recorded_at', [$start, $end])->where('is_error', true)->count()
            : 0;
        $auditErrorsCount = ActivityLog::whereBetween('logged_at', [$start, $end])
            ->where(function ($q) {
                $q->where('severity', ActivityLog::SEVERITY_CRITICAL)
                  ->orWhere('result', ActivityLog::RESULT_FAILED);
            })
            ->count();
        $systemErrorsTotal = $httpErrorsCount + $auditErrorsCount;

        // B. Login Activity Statistics
        $loginStats = $this->buildLoginActivityStats($start, $end);

        // C. Subsystem Usage & Availability
        $subsystemUsage = $this->buildSubsystemUsageAndAvailability($healthOverview, $start, $end);

        // D. API Integration Statistics (real integrations only)
        $integrationOverview = $this->integrationService->getOverview();
        $integrationStats    = $this->buildApiIntegrationStats($integrationOverview, $start, $end);

        // E. System Error Statistics
        $errorStats = $this->buildSystemErrorStats($start, $end);

        // F. Summarized Database Indicators
        $dbOverview = $this->databaseService->getOverview(false);
        $dbSummary  = [
            'connected'      => $dbOverview['connected'],
            'status'         => $dbOverview['status'],
            'engine'         => $dbOverview['engine'],
            'server_version' => $dbOverview['server_version'],
            'size_mb'        => $dbOverview['size_mb'],
            'table_count'    => $dbOverview['table_count'],
            'latency_ms'     => $dbOverview['latency_ms'],
        ];

        return [
            'window' => [
                'range'     => $window['range'],
                'label'     => $window['label'],
                'date_from' => $start->toDateString(),
                'date_to'   => $end->toDateString(),
            ],
            'overview' => [
                'total_accounts'        => $totalRegisteredAccounts,
                'active_users_period'   => $uniqueActiveUsersWindow,
                'active_sessions_now'   => $activeSessionsNow,
                'subsystems_operational'=> $subsystemsOperational,
                'subsystems_total'      => $subsystemsTotal,
                'system_errors'         => $systemErrorsTotal,
                'http_errors'           => $httpErrorsCount,
                'audit_failures'        => $auditErrorsCount,
            ],
            'login'        => $loginStats,
            'subsystems'   => $subsystemUsage,
            'integrations' => $integrationStats,
            'errors'       => $errorStats,
            'database'     => $dbSummary,
            'collected_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildLoginActivityStats(Carbon $start, Carbon $end): array
    {
        $baseQuery = ActivityLog::whereBetween('logged_at', [$start, $end]);

        $successfulLogins = (clone $baseQuery)
            ->where('action', 'Login')
            ->where('result', ActivityLog::RESULT_SUCCESS)
            ->count();

        $failedLogins = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('action', 'Failed Login')
                  ->orWhere('action', 'OTP Failed');
            })
            ->count();

        $logouts = (clone $baseQuery)
            ->where('action', 'Logout')
            ->count();

        $accountLocks = (clone $baseQuery)
            ->whereIn('action', ['Account Locked', 'Session Logout After Failed Unlock'])
            ->count();

        // Build daily trend buckets (capped cleanly to avoid excessive loops)
        $days = min(60, max(1, (int) $start->diffInDays($end) + 1));
        $trend = [];
        for ($i = 0; $i < $days; $i++) {
            $day    = $start->copy()->addDays($i);
            $dayStr = $day->toDateString();

            $sCount = ActivityLog::whereDate('logged_at', $dayStr)
                ->where('action', 'Login')
                ->where('result', ActivityLog::RESULT_SUCCESS)
                ->count();
            $fCount = ActivityLog::whereDate('logged_at', $dayStr)
                ->whereIn('action', ['Failed Login', 'OTP Failed'])
                ->count();
            $lCount = ActivityLog::whereDate('logged_at', $dayStr)
                ->where('action', 'Logout')
                ->count();

            $trend[] = [
                'label'   => $day->format('M d'),
                'success' => $sCount,
                'failed'  => $fCount,
                'logout'  => $lCount,
            ];
        }

        return [
            'successful'    => $successfulLogins,
            'failed'        => $failedLogins,
            'logouts'       => $logouts,
            'account_locks' => $accountLocks,
            'trend'         => $trend,
        ];
    }

    /**
     * @param  array<string, mixed>  $healthOverview
     * @return array<string, mixed>
     */
    protected function buildSubsystemUsageAndAvailability(array $healthOverview, Carbon $start, Carbon $end): array
    {
        $healthMap = collect($healthOverview['subsystems'] ?? [])->keyBy('code');

        $counts = [
            'LIS'  => Schema::hasTable('lab_requests') ? LabRequest::whereBetween('created_at', [$start, $end])->count() : 0,
            'RIS'  => Schema::hasTable('radiology_requests') ? RadiologyRequest::whereBetween('created_at', [$start, $end])->count() : 0,
            'PMS'  => Schema::hasTable('prescriptions') ? Prescription::whereBetween('created_at', [$start, $end])->count() : 0,
            'SORS' => Schema::hasTable('surgery_requests') ? SurgeryRequest::whereBetween('created_at', [$start, $end])->count() : 0,
            'DNMS' => Schema::hasTable('diet_requests') ? DietRequest::whereBetween('created_at', [$start, $end])->count() : 0,
        ];

        $items = [];
        foreach (['LIS', 'RIS', 'PMS', 'SORS', 'DNMS'] as $code) {
            $h = $healthMap->get($code, []);

            // Historical check availability ratio within window
            $availabilityPct = null;
            if (Schema::hasTable('subsystem_health_checks')) {
                $totalChecks = SubsystemHealthCheck::where('subsystem_code', $code)
                    ->whereBetween('checked_at', [$start, $end])
                    ->count();
                if ($totalChecks > 0) {
                    $okChecks = SubsystemHealthCheck::where('subsystem_code', $code)
                        ->whereBetween('checked_at', [$start, $end])
                        ->where('status', SubsystemHealthCheck::STATUS_OPERATIONAL)
                        ->count();
                    $availabilityPct = round(($okChecks / $totalChecks) * 100, 1);
                }
            }

            $items[] = [
                'code'             => $code,
                'name'             => $h['name'] ?? $code,
                'status'           => $h['status'] ?? SubsystemHealthCheck::STATUS_UNKNOWN,
                'availability_pct' => $availabilityPct,
                'activity_count'   => $counts[$code],
                'response_time_ms' => $h['response_time_ms'] ?? null,
            ];
        }

        return [
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $integrationOverview
     * @return array<string, mixed>
     */
    protected function buildApiIntegrationStats(array $integrationOverview, Carbon $start, Carbon $end): array
    {
        $successfulApi = 0;
        $failedApi     = 0;
        $syncFailures  = 0;
        $lastSyncAt    = null;

        if (Schema::hasTable('pharmacy_order_requests')) {
            $successfulApi = PharmacyOrderRequest::whereNotNull('integration_acknowledged_at')
                ->whereBetween('integration_acknowledged_at', [$start, $end])
                ->count();
            $failedApi = PharmacyOrderRequest::whereIn('integration_status', [
                    PharmacyOrderRequest::INTEGRATION_FAILED,
                    PharmacyOrderRequest::INTEGRATION_INCOMPLETE_ACK,
                    PharmacyOrderRequest::INTEGRATION_STALE_UNCERTAIN,
                ])
                ->whereBetween('last_integration_attempt_at', [$start, $end])
                ->count();
            $syncFailures = ActivityLog::whereBetween('logged_at', [$start, $end])
                ->where('module', ActivityLog::MODULE_INTEGRATIONS)
                ->where('result', ActivityLog::RESULT_FAILED)
                ->count();
            $lastSyncAt = PharmacyOrderRequest::max('external_status_synced_at')
                ?? PharmacyOrderRequest::max('integration_acknowledged_at');
        }

        return [
            'successful_requests' => $successfulApi,
            'failed_requests'     => $failedApi,
            'integration_errors'  => count($integrationOverview['recent_errors'] ?? []),
            'sync_failures'       => $syncFailures,
            'last_sync_at'        => $lastSyncAt,
            'configured_list'     => $integrationOverview['integrations'] ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildSystemErrorStats(Carbon $start, Carbon $end): array
    {
        $http4xx     = 0;
        $http5xx     = 0;
        $categories  = [];
        $recent      = [];
        $dailyTrend  = [];

        if (Schema::hasTable('system_request_metrics')) {
            $http4xx = SystemRequestMetric::whereBetween('recorded_at', [$start, $end])
                ->whereBetween('status_code', [400, 499])
                ->count();
            $http5xx = SystemRequestMetric::whereBetween('recorded_at', [$start, $end])
                ->where('status_code', '>=', 500)
                ->count();

            $categories = SystemRequestMetric::whereBetween('recorded_at', [$start, $end])
                ->where('is_error', true)
                ->selectRaw("COALESCE(error_category, 'Other Error') as category, COUNT(*) as total")
                ->groupBy('category')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($r) => ['category' => (string) $r->category, 'count' => (int) $r->total])
                ->all();

            $recent = SystemRequestMetric::whereBetween('recorded_at', [$start, $end])
                ->where('is_error', true)
                ->orderByDesc('recorded_at')
                ->limit(10)
                ->get()
                ->map(fn (SystemRequestMetric $m) => [
                    'source'      => 'HTTP',
                    'category'    => $m->error_category ?? ('HTTP ' . $m->status_code),
                    'status_code' => $m->status_code,
                    'message'     => $m->error_message,
                    'recorded_at' => $m->recorded_at?->toIso8601String(),
                ])
                ->all();
        }

        $days = min(30, max(1, (int) $start->diffInDays($end) + 1));
        for ($i = 0; $i < $days; $i++) {
            $day    = $start->copy()->addDays($i);
            $dayStr = $day->toDateString();

            $c4 = Schema::hasTable('system_request_metrics')
                ? SystemRequestMetric::whereDate('recorded_at', $dayStr)->whereBetween('status_code', [400, 499])->count()
                : 0;
            $c5 = Schema::hasTable('system_request_metrics')
                ? SystemRequestMetric::whereDate('recorded_at', $dayStr)->where('status_code', '>=', 500)->count()
                : 0;
            $auditFail = ActivityLog::whereDate('logged_at', $dayStr)
                ->whereIn('result', [ActivityLog::RESULT_FAILED, ActivityLog::RESULT_BLOCKED])
                ->count();

            $dailyTrend[] = [
                'label'       => $day->format('M d'),
                'http_4xx'    => $c4,
                'http_5xx'    => $c5,
                'audit_fails' => $auditFail,
            ];
        }

        return [
            'http_4xx'    => $http4xx,
            'http_5xx'    => $http5xx,
            'total_http'  => $http4xx + $http5xx,
            'categories'  => $categories,
            'recent'      => $recent,
            'trend'       => $dailyTrend,
        ];
    }
}
