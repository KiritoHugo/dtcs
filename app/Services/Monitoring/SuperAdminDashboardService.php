<?php

namespace App\Services\Monitoring;

use App\Models\ActivityLog;
use App\Models\BackupRestoration;
use App\Models\BackupRun;
use App\Models\SubsystemHealthCheck;
use App\Models\User;
use App\Services\Settings\SettingsService;
use Carbon\Carbon;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Centralized, database-backed Super Admin System Administration & Analytics Dashboard service.
 *
 * Principles:
 * - Zero fabricated metrics, uptime percentages, or server resource values.
 * - Reuses existing SubsystemHealthService (cached), SystemPerformanceService (cached),
 *   DatabaseMonitoringService (cached), SettingsService, ActivityLog, BackupRun, and BackupRestoration.
 * - Uses single SQL GROUP BY queries instead of per-day loops to prevent N+1 / excessive queries.
 * - Never exposes passwords, OTP codes, API keys, private backup file paths, or clinical patient PII.
 */
class SuperAdminDashboardService
{
    public const MAX_CUSTOM_RANGE_DAYS = 90;

    /**
     * Authoritative mapping from DTCS subsystem code to ActivityLog module name.
     */
    public const SUBSYSTEM_MODULES = [
        'LIS'  => ['module' => 'Laboratory', 'name' => 'Laboratory Information System'],
        'RIS'  => ['module' => 'Radiology',  'name' => 'Radiology Information System'],
        'PMS'  => ['module' => 'Pharmacy',   'name' => 'Pharmacy Management System'],
        'SORS' => ['module' => 'Surgery',    'name' => 'Surgery and Operating Room System'],
        'DNMS' => ['module' => 'Diet',       'name' => 'Dietary and Nutrition Management System'],
    ];

    /**
     * Platform/governance audit modules surfaced in Section H (Recent System Activities).
     * Strictly excludes clinical patient modules (Patient, Laboratory, Radiology, Pharmacy, Surgery, Diet).
     */
    public const PLATFORM_ACTIVITY_MODULES = [
        ActivityLog::MODULE_AUTH,
        ActivityLog::MODULE_SECURITY,
        'User Management',
        'Roles & Permissions',
        ActivityLog::MODULE_SYSTEM_SETTINGS,
        ActivityLog::MODULE_BACKUP,
        ActivityLog::MODULE_AUDIT_VAULT,
        ActivityLog::MODULE_MONITORING,
        ActivityLog::MODULE_INTEGRATIONS,
        'System Administration',
    ];

    /**
     * Security event action classifications (strictly distinct from ordinary HTTP app errors).
     */
    public const SECURITY_EVENT_ACTIONS = [
        'Failed Login',
        'OTP Failed',
        'Account Locked',
        'Session Logout After Failed Unlock',
        'Privilege Escalation Blocked',
    ];

    public const FAILED_LOGIN_ACTIONS = [
        'Failed Login',
        'OTP Failed',
    ];

    public const LOCKOUT_ACTIONS = [
        'Account Locked',
        'Session Logout After Failed Unlock',
    ];

    public function __construct(
        protected SubsystemHealthService $healthService,
        protected SystemPerformanceService $performanceService,
        protected DatabaseMonitoringService $databaseService,
        protected SettingsService $settings
    ) {}

    /**
     * Resolve configured display timezone (defaulting to Asia/Manila per DTCS System Settings).
     */
    public function resolveDisplayTimezone(): string
    {
        $configured = (string) $this->settings->get('system.timezone', 'Asia/Manila');
        if ($configured !== '' && in_array($configured, DateTimeZone::listIdentifiers(), true)) {
            return $configured;
        }

        return 'Asia/Manila';
    }

    /**
     * Resolve selectable reporting date window (today, 7d, 30d, custom) plus equal-length previous window.
     *
     * @return array{
     *   range: string,
     *   label: string,
     *   timezone: string,
     *   date_from: string,
     *   date_to: string,
     *   days: int,
     *   local_start: Carbon,
     *   local_end: Carbon,
     *   db_start: Carbon,
     *   db_end: Carbon,
     *   prev_db_start: Carbon,
     *   prev_db_end: Carbon
     * }
     */
    public function resolveDateWindow(string $range = '7d', ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $displayTz = $this->resolveDisplayTimezone();
        $appTz     = (string) config('app.timezone', 'UTC');
        $nowLocal  = Carbon::now($displayTz);

        if (! in_array($range, ['today', '7d', '30d', 'custom'], true)) {
            $range = '7d';
        }

        if ($range === 'today') {
            $localStart = $nowLocal->copy()->startOfDay();
            $localEnd   = $nowLocal->copy()->endOfDay();
            $label      = 'Today (' . $nowLocal->format('M d, Y') . ')';
        } elseif ($range === '30d') {
            $localStart = $nowLocal->copy()->subDays(29)->startOfDay();
            $localEnd   = $nowLocal->copy()->endOfDay();
            $label      = 'Last 30 Days';
        } elseif ($range === 'custom' && $dateFrom && $dateTo) {
            $localStart = Carbon::parse($dateFrom, $displayTz)->startOfDay();
            $localEnd   = Carbon::parse($dateTo, $displayTz)->endOfDay();
            if ($localEnd->lt($localStart)) {
                [$localStart, $localEnd] = [$localEnd->copy()->startOfDay(), $localStart->copy()->endOfDay()];
            }
            // Defensively enforce max custom range cap
            if ($localStart->diffInDays($localEnd) + 1 > self::MAX_CUSTOM_RANGE_DAYS) {
                $localStart = $localEnd->copy()->subDays(self::MAX_CUSTOM_RANGE_DAYS - 1)->startOfDay();
            }
            $label = $localStart->format('M d, Y') . ' – ' . $localEnd->format('M d, Y');
        } else {
            $range      = '7d';
            $localStart = $nowLocal->copy()->subDays(6)->startOfDay();
            $localEnd   = $nowLocal->copy()->endOfDay();
            $label      = 'Last 7 Days';
        }

        $days = max(1, (int) $localStart->copy()->startOfDay()->diffInDays($localEnd->copy()->startOfDay()) + 1);

        $prevLocalStart = $localStart->copy()->subDays($days)->startOfDay();
        $prevLocalEnd   = $localStart->copy()->subSecond();

        return [
            'range'         => $range,
            'label'         => $label,
            'timezone'      => $displayTz,
            'date_from'     => $localStart->toDateString(),
            'date_to'       => $localEnd->toDateString(),
            'days'          => $days,
            'local_start'   => $localStart,
            'local_end'     => $localEnd,
            'db_start'      => $localStart->copy()->timezone($appTz),
            'db_end'        => $localEnd->copy()->timezone($appTz),
            'prev_db_start' => $prevLocalStart->copy()->timezone($appTz),
            'prev_db_end'   => $prevLocalEnd->copy()->timezone($appTz),
        ];
    }

    /**
     * Build the full Super Admin Dashboard payload (Sections A through H).
     *
     * @return array<string, mixed>
     */
    public function buildDashboardPayload(string $range = '7d', ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $window     = $this->resolveDateWindow($range, $dateFrom, $dateTo);
        $displayTz  = $window['timezone'];

        // Reuse cached monitoring services (never triggers expensive uncached probes on page load)
        $healthOverview = $this->healthService->getHealthOverview(false);
        $perfOverview   = $this->performanceService->getPerformanceOverview(false);
        $dbOverview     = $this->databaseService->getOverview(false);

        // Account summary counts (single lightweight aggregate query — excludes soft-deleted & patients table)
        $accountStats = $this->buildAccountStats($window);

        // Section B: System Usage Trends (Daily Active Users vs Login Events)
        $usageTrends = $this->buildUsageTrends($window);

        // Section C: Security Activity Analytics (Successful Logins, Failed Logins, Account Lockouts)
        $securityAnalytics = $this->buildSecurityAnalytics($window);

        // Section D: Subsystem Activity Analytics (LIS, RIS, PMS, SORS, DNMS)
        $subsystemActivity = $this->buildSubsystemActivity($window, $healthOverview);

        // Section E: Subsystem Health Monitoring (5 cards with cached status + historical availability)
        $subsystemHealth = $this->buildSubsystemHealthCards($window, $healthOverview);

        // Section F: Performance Analytics (honest available vs host-unavailable metrics)
        $performance = $this->buildPerformanceSection($perfOverview, $dbOverview);

        // Section G: Backup & Recovery Status (read-only; never leaks private paths or credentials)
        $backupStatus = $this->buildBackupAndRecoverySection($displayTz);

        // Section A: 6 System Scorecards
        $scorecards = $this->buildScorecards(
            $window,
            $accountStats,
            $securityAnalytics,
            $subsystemHealth,
            $dbOverview,
            $perfOverview,
            $backupStatus
        );

        // Section H: Recent System Activities (platform/security events only — no clinical/patient PII)
        $recentSystemActivities = $this->buildRecentSystemActivities($displayTz);

        return [
            'window' => [
                'range'     => $window['range'],
                'label'     => $window['label'],
                'timezone'  => $displayTz,
                'date_from' => $window['date_from'],
                'date_to'   => $window['date_to'],
                'days'      => $window['days'],
            ],
            'accountStats'           => $accountStats,
            'scorecards'             => $scorecards,
            'usageTrends'            => $usageTrends,
            'securityAnalytics'      => $securityAnalytics,
            'subsystemActivity'      => $subsystemActivity,
            'subsystemHealth'        => $subsystemHealth,
            'performance'            => $performance,
            'backupStatus'           => $backupStatus,
            'recentSystemActivities' => $recentSystemActivities,
            'generated_at'           => Carbon::now($displayTz)->format('M d, Y h:i A T'),
        ];
    }

    /**
     * Build the lightweight filterable analytics slice (for AJAX / skeleton filter refresh).
     *
     * @return array<string, mixed>
     */
    public function buildAnalyticsSlice(string $range = '7d', ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $full = $this->buildDashboardPayload($range, $dateFrom, $dateTo);

        return [
            'window'            => $full['window'],
            'scorecards'        => $full['scorecards'],
            'usageTrends'       => $full['usageTrends'],
            'securityAnalytics' => $full['securityAnalytics'],
            'subsystemActivity' => $full['subsystemActivity'],
            'subsystemHealth'   => $full['subsystemHealth'],
            'generated_at'      => $full['generated_at'],
        ];
    }

    /**
     * Account counts strictly from authenticated users table (excludes soft-deleted users and non-account patients).
     *
     * @param  array<string, mixed>  $window
     * @return array<string, mixed>
     */
    protected function buildAccountStats(array $window): array
    {
        $agg = User::selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN is_active = 1 AND locked_at IS NULL THEN 1 ELSE 0 END) as active_count')
            ->selectRaw('SUM(CASE WHEN is_active = 0 AND locked_at IS NULL THEN 1 ELSE 0 END) as inactive_count')
            ->selectRaw('SUM(CASE WHEN locked_at IS NOT NULL THEN 1 ELSE 0 END) as locked_count')
            ->selectRaw('SUM(CASE WHEN active_session_id IS NOT NULL AND last_activity_at >= ? THEN 1 ELSE 0 END) as online_now', [now()->subMinutes(15)])
            ->first();

        $total    = (int) ($agg->total ?? 0);
        $active   = (int) ($agg->active_count ?? 0);
        $inactive = (int) ($agg->inactive_count ?? 0);
        $locked   = (int) ($agg->locked_count ?? 0);
        $online   = (int) ($agg->online_now ?? 0);

        $newInWindow = User::whereBetween('created_at', [$window['db_start'], $window['db_end']])->count();
        $newInPrev   = User::whereBetween('created_at', [$window['prev_db_start'], $window['prev_db_end']])->count();

        // Role tier summary (used for governance visibility & compatibility)
        $roleCounts = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->join('users', 'users.id', '=', 'role_user.user_id')
            ->whereNull('users.deleted_at')
            ->selectRaw('roles.slug, COUNT(DISTINCT users.id) as cnt')
            ->groupBy('roles.slug')
            ->pluck('cnt', 'slug');

        $staffSlugs = ['med-tech', 'radiology', 'rad-tech', 'radiologist', 'pharmacist', 'dietitian', 'or-coordinator', 'or-staff'];
        $staffCount = User::whereHas('roles', fn ($q) => $q->whereIn('slug', $staffSlugs))->count();

        return [
            'total_accounts' => $total,
            'active'         => $active,
            'inactive'       => $inactive,
            'locked'         => $locked,
            'online_now'     => $online,
            'new_in_window'  => $newInWindow,
            'new_trend'      => $this->computeTrend($newInWindow, $newInPrev, 'new accounts'),
            'active_pct'     => $total > 0 ? round(($active / $total) * 100, 1) : 0.0,
            'super_admin'    => (int) ($roleCounts['super_admin'] ?? 0),
            'admin'          => (int) ($roleCounts['admin'] ?? 0),
            'doctor'         => (int) ($roleCounts['doctor'] ?? 0),
            'staff'          => $staffCount,
            'patient_portal' => (int) ($roleCounts['patient'] ?? 0),
        ];
    }

    /**
     * Section A — Build the 6 System Scorecards from real data sources.
     *
     * @param  array<string, mixed>  $window
     * @param  array<string, mixed>  $accountStats
     * @param  array<string, mixed>  $securityAnalytics
     * @param  array<string, mixed>  $subsystemHealth
     * @param  array<string, mixed>  $dbOverview
     * @param  array<string, mixed>  $perfOverview
     * @param  array<string, mixed>  $backupStatus
     * @return array<string, array<string, mixed>>
     */
    protected function buildScorecards(
        array $window,
        array $accountStats,
        array $securityAnalytics,
        array $subsystemHealth,
        array $dbOverview,
        array $perfOverview,
        array $backupStatus
    ): array {
        // 3. System Availability: historical check ratio if checks exist in window; otherwise honest live health state
        $totalChecksInWindow = (int) ($subsystemHealth['window_checks_total'] ?? 0);
        $okChecksInWindow    = (int) ($subsystemHealth['window_checks_ok'] ?? 0);
        $dbConnected         = (bool) ($dbOverview['connected'] ?? false);
        $http5xx             = (int) ($perfOverview['http']['error_5xx_count'] ?? 0);

        if ($totalChecksInWindow > 0) {
            $availPct    = round(($okChecksInWindow / $totalChecksInWindow) * 100, 1);
            $availValue  = number_format($availPct, 1) . '%';
            $availTone   = $availPct >= 99.0 ? 'healthy' : ($availPct >= 90.0 ? 'warning' : 'critical');
            $availDesc   = "Based on {$okChecksInWindow}/{$totalChecksInWindow} recorded health checks in period";
            $availTrend  = $dbConnected
                ? 'DB online (' . ($dbOverview['latency_ms'] ?? '—') . ' ms)'
                : 'Database connection issue';
            $availMode   = 'historical';
        } else {
            $liveStatus  = ! $dbConnected ? 'Unavailable' : ($http5xx > 0 ? 'Degraded' : 'Healthy');
            $availValue  = $liveStatus;
            $availTone   = $liveStatus === 'Healthy' ? 'healthy' : ($liveStatus === 'Degraded' ? 'warning' : 'critical');
            $availDesc   = $dbConnected
                ? 'Live app & DB health check (no historical checks in period)'
                : 'Database connectivity probe failed';
            $availTrend  = $dbConnected
                ? 'DB probe: ' . ($dbOverview['latency_ms'] ?? '—') . ' ms'
                : 'Action required';
            $availMode   = 'live_check';
        }

        // 4. Security Events in selected window
        $secTotal = (int) ($securityAnalytics['security_events_total'] ?? 0);
        $secTrend = $securityAnalytics['security_events_trend'] ?? ['label' => 'No prior period data', 'direction' => 'flat'];

        // 5. Subsystem Availability (confirmed operational only)
        $subOp    = (int) ($subsystemHealth['summary']['operational'] ?? 0);
        $subTotal = (int) ($subsystemHealth['summary']['total'] ?? 5);
        $subDeg   = (int) ($subsystemHealth['summary']['degraded'] ?? 0);
        $subUnav  = (int) ($subsystemHealth['summary']['unavailable'] ?? 0);
        $subUnk   = (int) ($subsystemHealth['summary']['unknown'] ?? 0);

        $subTone = ($subUnav > 0) ? 'critical' : (($subDeg > 0 || $subUnk > 0) ? 'warning' : 'healthy');
        $subParts = [];
        if ($subDeg > 0) {
            $subParts[] = "{$subDeg} degraded";
        }
        if ($subUnav > 0) {
            $subParts[] = "{$subUnav} unavailable";
        }
        if ($subUnk > 0) {
            $subParts[] = "{$subUnk} unknown";
        }
        $subDetail = empty($subParts) ? 'All monitored subsystems confirmed operational' : implode(', ', $subParts);

        // 6. Backup Status (latest verified or completed backup)
        $latestBackup = $backupStatus['latest'] ?? null;
        if (! $latestBackup) {
            $backupValue = 'No Backups';
            $backupTone  = 'warning';
            $backupDesc  = 'No verified database backup runs recorded yet';
            $backupTrend = $backupStatus['schedule_summary'];
        } elseif ($latestBackup['status'] === 'success') {
            $isVerified  = ($latestBackup['verification_status'] === 'verified');
            $backupValue = $isVerified ? 'Verified' : 'Completed';
            $backupTone  = 'healthy';
            $backupDesc  = 'Last backup: ' . ($latestBackup['finished_at_display'] ?? 'Completed') . ' (' . $latestBackup['formatted_size'] . ')';
            $backupTrend = $isVerified ? 'SHA-256 integrity verified' : 'Awaiting verification';
        } elseif ($latestBackup['status'] === 'running') {
            $backupValue = 'Running';
            $backupTone  = 'neutral';
            $backupDesc  = 'Backup run #' . $latestBackup['id'] . ' is currently in progress';
            $backupTrend = $backupStatus['schedule_summary'];
        } else {
            $backupValue = 'Failed';
            $backupTone  = 'critical';
            $backupDesc  = 'Latest backup #' . $latestBackup['id'] . ' failed on ' . ($latestBackup['finished_at_display'] ?? 'recent run');
            $backupTrend = $backupStatus['failed_count'] . ' failed run(s) recorded';
        }

        return [
            'total_accounts' => [
                'label'       => 'Total Registered Accounts',
                'value'       => $accountStats['total_accounts'],
                'display'     => number_format($accountStats['total_accounts']),
                'description' => "{$accountStats['inactive']} inactive · {$accountStats['locked']} locked (deleted excluded)",
                'trend'       => $accountStats['new_trend']['label'],
                'direction'   => $accountStats['new_trend']['direction'],
                'tone'        => 'navy',
                'icon'        => 'bi-people-fill',
                'route'       => route('super-admin.users.index'),
            ],
            'active_accounts' => [
                'label'       => 'Active Accounts',
                'value'       => $accountStats['active'],
                'display'     => number_format($accountStats['active']),
                'description' => "{$accountStats['active_pct']}% enabled & unlocked · {$accountStats['online_now']} active session(s) (15m)",
                'trend'       => 'Status-based account count',
                'direction'   => 'flat',
                'tone'        => 'healthy',
                'icon'        => 'bi-person-check-fill',
                'route'       => route('super-admin.users.index', ['status' => 'active']),
            ],
            'system_availability' => [
                'label'       => 'System Availability',
                'value'       => $availValue,
                'display'     => $availValue,
                'description' => $availDesc,
                'trend'       => $availTrend,
                'direction'   => $availTone === 'healthy' ? 'up' : ($availTone === 'critical' ? 'down' : 'flat'),
                'tone'        => $availTone,
                'mode'        => $availMode,
                'icon'        => 'bi-activity',
                'route'       => route('super-admin.monitoring.performance'),
            ],
            'security_events' => [
                'label'       => 'Security Events',
                'value'       => $secTotal,
                'display'     => number_format($secTotal),
                'description' => 'Failed logins, OTP failures, lockouts & blocked security events',
                'trend'       => $secTrend['label'],
                'direction'   => $secTrend['direction'],
                'tone'        => $secTotal > 0 ? ($securityAnalytics['totals']['account_lockouts'] > 0 ? 'critical' : 'warning') : 'healthy',
                'icon'        => 'bi-shield-exclamation',
                'route'       => route('super-admin.audit-vault.index'),
            ],
            'subsystem_availability' => [
                'label'       => 'Subsystem Availability',
                'value'       => "{$subOp}/{$subTotal}",
                'display'     => "{$subOp} / {$subTotal}",
                'operational' => $subOp,
                'total'       => $subTotal,
                'description' => $subDetail,
                'trend'       => $subsystemHealth['from_cache'] ? 'Cached health status (60s TTL)' : 'Fresh health probe',
                'direction'   => $subOp === $subTotal ? 'up' : 'down',
                'tone'        => $subTone,
                'icon'        => 'bi-hdd-network-fill',
                'route'       => route('super-admin.monitoring.subsystems'),
            ],
            'backup_status' => [
                'label'       => 'Backup Status',
                'value'       => $backupValue,
                'display'     => $backupValue,
                'description' => $backupDesc,
                'trend'       => $backupTrend,
                'direction'   => $backupTone === 'healthy' ? 'up' : ($backupTone === 'critical' ? 'down' : 'flat'),
                'tone'        => $backupTone,
                'icon'        => 'bi-database-check',
                'route'       => route('super-admin.backup.index'),
            ],
        ];
    }

    /**
     * Section B — System Usage Trends (Daily Active Users [unique accounts] vs Login Events).
     *
     * @param  array<string, mixed>  $window
     * @return array<string, mixed>
     */
    protected function buildUsageTrends(array $window): array
    {
        [$dateExpr, $bindings] = $this->localDateSqlExpression('logged_at', $window['timezone']);

        $dauRows = ActivityLog::whereBetween('logged_at', [$window['db_start'], $window['db_end']])
            ->whereNotNull('user_id')
            ->selectRaw("{$dateExpr} as day_bucket, COUNT(DISTINCT user_id) as unique_users", $bindings)
            ->groupBy('day_bucket')
            ->pluck('unique_users', 'day_bucket');

        $loginRows = ActivityLog::whereBetween('logged_at', [$window['db_start'], $window['db_end']])
            ->where('action', 'Login')
            ->where('result', ActivityLog::RESULT_SUCCESS)
            ->selectRaw("{$dateExpr} as day_bucket, COUNT(*) as login_count", $bindings)
            ->groupBy('day_bucket')
            ->pluck('login_count', 'day_bucket');

        $uniquePeriodUsers = (int) ActivityLog::whereBetween('logged_at', [$window['db_start'], $window['db_end']])
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->count('user_id');

        $series       = [];
        $totalLogins  = 0;
        $peakDau      = 0;
        $totalDauHits = 0;

        for ($i = 0; $i < $window['days']; $i++) {
            $day    = $window['local_start']->copy()->addDays($i);
            $dayKey = $day->toDateString();
            $dau    = (int) ($dauRows[$dayKey] ?? 0);
            $logins = (int) ($loginRows[$dayKey] ?? 0);

            $totalLogins  += $logins;
            $totalDauHits += $dau;
            if ($dau > $peakDau) {
                $peakDau = $dau;
            }

            $series[] = [
                'date'               => $dayKey,
                'label'              => $window['days'] > 14 ? $day->format('M d') : $day->format('M d'),
                'daily_active_users' => $dau,
                'login_events'       => $logins,
            ];
        }

        return [
            'series'  => $series,
            'summary' => [
                'unique_active_users'     => $uniquePeriodUsers,
                'total_login_events'      => $totalLogins,
                'peak_daily_active_users' => $peakDau,
            ],
            'has_data' => ($totalLogins > 0 || $totalDauHits > 0),
            'source'   => 'ActivityLog authentication & user activity records (unique user_id vs successful Login events)',
        ];
    }

    /**
     * Section C — Security Activity Analytics (Successful Logins, Failed Logins, Account Lockouts + deltas).
     * Strictly excludes ordinary HTTP application errors.
     *
     * @param  array<string, mixed>  $window
     * @return array<string, mixed>
     */
    protected function buildSecurityAnalytics(array $window): array
    {
        [$dateExpr, $bindings] = $this->localDateSqlExpression('logged_at', $window['timezone']);

        $dailyRows = ActivityLog::whereBetween('logged_at', [$window['db_start'], $window['db_end']])
            ->selectRaw("{$dateExpr} as day_bucket", $bindings)
            ->selectRaw("SUM(CASE WHEN action = 'Login' AND result = ? THEN 1 ELSE 0 END) as successful_logins", [ActivityLog::RESULT_SUCCESS])
            ->selectRaw("SUM(CASE WHEN action IN ('Failed Login', 'OTP Failed') THEN 1 ELSE 0 END) as failed_logins")
            ->selectRaw("SUM(CASE WHEN action IN ('Account Locked', 'Session Logout After Failed Unlock') THEN 1 ELSE 0 END) as account_lockouts")
            ->groupBy('day_bucket')
            ->get()
            ->keyBy('day_bucket');

        $series            = [];
        $totalSuccess      = 0;
        $totalFailed       = 0;
        $totalLockouts     = 0;

        for ($i = 0; $i < $window['days']; $i++) {
            $day    = $window['local_start']->copy()->addDays($i);
            $dayKey = $day->toDateString();
            $row    = $dailyRows->get($dayKey);

            $s = (int) ($row->successful_logins ?? 0);
            $f = (int) ($row->failed_logins ?? 0);
            $l = (int) ($row->account_lockouts ?? 0);

            $totalSuccess  += $s;
            $totalFailed   += $f;
            $totalLockouts += $l;

            $series[] = [
                'date'              => $dayKey,
                'label'             => $day->format('M d'),
                'successful_logins' => $s,
                'failed_logins'     => $f,
                'account_lockouts'  => $l,
            ];
        }

        // Previous equivalent period aggregates (single SQL query)
        $prevAgg = ActivityLog::whereBetween('logged_at', [$window['prev_db_start'], $window['prev_db_end']])
            ->selectRaw("SUM(CASE WHEN action = 'Login' AND result = ? THEN 1 ELSE 0 END) as successful_logins", [ActivityLog::RESULT_SUCCESS])
            ->selectRaw("SUM(CASE WHEN action IN ('Failed Login', 'OTP Failed') THEN 1 ELSE 0 END) as failed_logins")
            ->selectRaw("SUM(CASE WHEN action IN ('Account Locked', 'Session Logout After Failed Unlock') THEN 1 ELSE 0 END) as account_lockouts")
            ->first();

        $prevSuccess  = (int) ($prevAgg->successful_logins ?? 0);
        $prevFailed   = (int) ($prevAgg->failed_logins ?? 0);
        $prevLockouts = (int) ($prevAgg->account_lockouts ?? 0);

        // Total Security Events count (for Scorecard #4 — strictly security-classified audit events)
        $securityEventsCurrent = $this->countSecurityEvents($window['db_start'], $window['db_end']);
        $securityEventsPrev    = $this->countSecurityEvents($window['prev_db_start'], $window['prev_db_end']);

        return [
            'series' => $series,
            'totals' => [
                'successful_logins' => $totalSuccess,
                'failed_logins'     => $totalFailed,
                'account_lockouts'  => $totalLockouts,
            ],
            'comparisons' => [
                'successful_logins' => $this->computeTrend($totalSuccess, $prevSuccess, 'vs prior period'),
                'failed_logins'     => $this->computeTrend($totalFailed, $prevFailed, 'vs prior period'),
                'account_lockouts'  => $this->computeTrend($totalLockouts, $prevLockouts, 'vs prior period'),
            ],
            'security_events_total' => $securityEventsCurrent,
            'security_events_trend' => $this->computeTrend($securityEventsCurrent, $securityEventsPrev, 'vs prior period'),
            'included_categories'   => [
                'Failed Login',
                'OTP Failed',
                'Account Locked',
                'Session Logout After Failed Unlock',
                'Privilege Escalation Blocked',
                'Critical / Failed / Blocked Security Module Events',
            ],
            'has_data' => ($totalSuccess > 0 || $totalFailed > 0 || $totalLockouts > 0),
        ];
    }

    /**
     * Count strictly classified security events in a window (excludes ordinary HTTP errors).
     */
    protected function countSecurityEvents(Carbon $start, Carbon $end): int
    {
        return ActivityLog::whereBetween('logged_at', [$start, $end])
            ->where(function ($q) {
                $q->whereIn('action', self::SECURITY_EVENT_ACTIONS)
                  ->orWhere(function ($sq) {
                      $sq->where('module', ActivityLog::MODULE_SECURITY)
                         ->where(function ($mq) {
                             $mq->whereIn('result', [ActivityLog::RESULT_FAILED, ActivityLog::RESULT_BLOCKED])
                                ->orWhere('severity', ActivityLog::SEVERITY_CRITICAL);
                         });
                  });
            })
            ->count();
    }

    /**
     * Section D — Subsystem Activity Analytics (LIS, RIS, PMS, SORS, DNMS).
     * Counts strictly subsystem-module ActivityLog events (excluding platform/auth/security modules).
     *
     * @param  array<string, mixed>  $window
     * @param  array<string, mixed>  $healthOverview
     * @return array<string, mixed>
     */
    protected function buildSubsystemActivity(array $window, array $healthOverview): array
    {
        $moduleNames = array_column(self::SUBSYSTEM_MODULES, 'module');

        $countsByModule = ActivityLog::whereBetween('logged_at', [$window['db_start'], $window['db_end']])
            ->whereIn('module', $moduleNames)
            ->selectRaw('module, COUNT(*) as total')
            ->groupBy('module')
            ->pluck('total', 'module');

        $healthMap = collect($healthOverview['subsystems'] ?? [])->keyBy('code');

        $items      = [];
        $totalCount = 0;

        foreach (self::SUBSYSTEM_MODULES as $code => $meta) {
            $count  = (int) ($countsByModule[$meta['module']] ?? 0);
            $health = $healthMap->get($code, []);
            $status = (string) ($health['status'] ?? SubsystemHealthCheck::STATUS_UNKNOWN);

            $totalCount += $count;

            $items[] = [
                'code'                  => $code,
                'name'                  => $meta['name'],
                'module'                => $meta['module'],
                'events_count'          => $count,
                'health_status'         => $status,
                'monitoring_available'  => $status !== SubsystemHealthCheck::STATUS_UNKNOWN,
            ];
        }

        return [
            'items'       => $items,
            'total_events'=> $totalCount,
            'has_data'    => $totalCount > 0,
            'source'      => 'ActivityLog subsystem audit events grouped strictly by module (Laboratory, Radiology, Pharmacy, Surgery, Diet)',
        ];
    }

    /**
     * Section E — Subsystem Health Monitoring (5 Cards) using cached health probes + single aggregated history query.
     *
     * @param  array<string, mixed>  $window
     * @param  array<string, mixed>  $healthOverview
     * @return array<string, mixed>
     */
    protected function buildSubsystemHealthCards(array $window, array $healthOverview): array
    {
        $displayTz = $window['timezone'];
        $healthMap = collect($healthOverview['subsystems'] ?? [])->keyBy('code');

        // Single grouped SQL query for historical check stats within window
        $historyAgg = collect();
        $latestErrors = collect();
        if (Schema::hasTable('subsystem_health_checks')) {
            $historyAgg = SubsystemHealthCheck::whereBetween('checked_at', [$window['db_start'], $window['db_end']])
                ->selectRaw('subsystem_code')
                ->selectRaw('COUNT(*) as total_checks')
                ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as ok_checks', [SubsystemHealthCheck::STATUS_OPERATIONAL])
                ->selectRaw('SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as error_checks', [
                    SubsystemHealthCheck::STATUS_DEGRADED,
                    SubsystemHealthCheck::STATUS_UNAVAILABLE,
                ])
                ->selectRaw('MAX(CASE WHEN status = ? THEN checked_at ELSE NULL END) as last_ok_at', [SubsystemHealthCheck::STATUS_OPERATIONAL])
                ->selectRaw('MAX(checked_at) as last_checked_at')
                ->groupBy('subsystem_code')
                ->get()
                ->keyBy('subsystem_code');

            $latestErrors = SubsystemHealthCheck::whereIn('status', [
                    SubsystemHealthCheck::STATUS_DEGRADED,
                    SubsystemHealthCheck::STATUS_UNAVAILABLE,
                ])
                ->whereNotNull('error_message')
                ->orderByDesc('checked_at')
                ->limit(25)
                ->get()
                ->groupBy('subsystem_code');
        }

        $cards              = [];
        $summary            = ['total' => 0, 'operational' => 0, 'degraded' => 0, 'unavailable' => 0, 'unknown' => 0];
        $windowChecksTotal  = 0;
        $windowChecksOk     = 0;

        foreach (self::SUBSYSTEM_MODULES as $code => $meta) {
            $probe = $healthMap->get($code);
            $hist  = $historyAgg->get($code);

            // Never fabricate Operational when no probe result is present
            $status = is_array($probe) && ! empty($probe['status'])
                ? (string) $probe['status']
                : SubsystemHealthCheck::STATUS_UNKNOWN;

            $summary['total']++;
            match ($status) {
                SubsystemHealthCheck::STATUS_OPERATIONAL => $summary['operational']++,
                SubsystemHealthCheck::STATUS_DEGRADED    => $summary['degraded']++,
                SubsystemHealthCheck::STATUS_UNAVAILABLE => $summary['unavailable']++,
                default                                  => $summary['unknown']++,
            };

            $checksTotal = (int) ($hist->total_checks ?? 0);
            $checksOk    = (int) ($hist->ok_checks ?? 0);
            $errorChecks = (int) ($hist->error_checks ?? 0);
            $windowChecksTotal += $checksTotal;
            $windowChecksOk    += $checksOk;

            $availPct = $checksTotal > 0 ? round(($checksOk / $checksTotal) * 100, 1) : null;

            $lastSuccessRaw = $probe['last_successful_check'] ?? ($hist->last_ok_at ?? null);
            $lastCheckedRaw = $probe['checked_at'] ?? ($hist->last_checked_at ?? null);
            $recentErrRow   = $latestErrors->get($code)?->first();

            $cards[] = [
                'code'                   => $code,
                'name'                   => $meta['name'],
                'status'                 => $status,
                'response_time_ms'       => $probe['response_time_ms'] ?? null,
                'last_successful_check'  => $this->formatTimestamp($lastSuccessRaw, $displayTz),
                'last_health_check'      => $this->formatTimestamp($lastCheckedRaw, $displayTz),
                'recent_errors_count'    => $errorChecks,
                'latest_error_message'   => $probe['error_message'] ?? $recentErrRow?->error_message,
                'availability_pct'       => $availPct,
                'checks_in_window'       => $checksTotal,
                'monitoring_note'        => $code === 'PMS'
                    ? 'Route, controller, DB probe & external Supply API config check'
                    : ($code === 'RIS'
                        ? 'Route, controller, DB probe & imaging storage writability check'
                        : 'Route, controller & read-only DB schema/query probe'),
            ];
        }

        return [
            'cards'               => $cards,
            'summary'             => $summary,
            'from_cache'          => (bool) ($healthOverview['from_cache'] ?? false),
            'collected_at'        => $this->formatTimestamp($healthOverview['collected_at'] ?? null, $displayTz),
            'window_checks_total' => $windowChecksTotal,
            'window_checks_ok'    => $windowChecksOk,
        ];
    }

    /**
     * Section F — Performance Analytics (reusing cached SystemPerformanceService & DatabaseMonitoringService).
     *
     * @param  array<string, mixed>  $perfOverview
     * @param  array<string, mixed>  $dbOverview
     * @return array<string, mixed>
     */
    protected function buildPerformanceSection(array $perfOverview, array $dbOverview): array
    {
        $http    = $perfOverview['http'] ?? [];
        $cpu     = $perfOverview['cpu'] ?? [];
        $memory  = $perfOverview['memory'] ?? [];
        $storage = $perfOverview['storage'] ?? [];
        $queue   = $perfOverview['queue'] ?? [];

        $hourlyTrend = $http['hourly_trend'] ?? [];
        $hasHttpData = (int) ($http['request_count'] ?? 0) > 0;

        return [
            'http' => [
                'available'       => (bool) ($http['available'] ?? false),
                'has_data'        => $hasHttpData,
                'request_count'   => (int) ($http['request_count'] ?? 0),
                'avg_response_ms' => $http['avg_response_ms'] ?? null,
                'max_response_ms' => $http['max_response_ms'] ?? null,
                'error_count'     => (int) ($http['error_count'] ?? 0),
                'error_4xx_count' => (int) ($http['error_4xx_count'] ?? 0),
                'error_5xx_count' => (int) ($http['error_5xx_count'] ?? 0),
                'error_rate_pct'  => $hasHttpData ? ($http['error_rate_pct'] ?? 0.0) : null,
                'hourly_trend'    => $hourlyTrend,
                'source'          => (string) ($http['source'] ?? 'HTTP Request Telemetry'),
            ],
            'database' => [
                'connected'          => (bool) ($dbOverview['connected'] ?? false),
                'status'             => (string) ($dbOverview['status'] ?? 'Unknown'),
                'latency_ms'         => $dbOverview['latency_ms'] ?? null,
                'engine'             => (string) ($dbOverview['engine'] ?? 'Unavailable'),
                'active_connections' => $dbOverview['active_connections'] ?? null,
                'size_mb'            => $dbOverview['size_mb'] ?? null,
                'table_count'        => $dbOverview['table_count'] ?? null,
            ],
            'queue' => [
                'available'    => (bool) ($queue['available'] ?? false),
                'driver'       => (string) ($queue['driver'] ?? 'sync'),
                'mode_label'   => (string) ($queue['mode_label'] ?? 'Synchronous'),
                'pending_jobs' => $queue['pending_jobs'] ?? null,
                'failed_jobs'  => $queue['failed_jobs'] ?? null,
            ],
            'resources' => [
                'cpu' => [
                    'available' => (bool) ($cpu['available'] ?? false),
                    'load_1m'   => $cpu['load_1m'] ?? null,
                    'load_5m'   => $cpu['load_5m'] ?? null,
                    'load_15m'  => $cpu['load_15m'] ?? null,
                    'note'      => (string) ($cpu['note'] ?? 'Unavailable on this host runtime.'),
                ],
                'memory' => [
                    'available' => (bool) ($memory['available'] ?? false),
                    'used_mb'   => $memory['used_mb'] ?? null,
                    'peak_mb'   => $memory['peak_mb'] ?? null,
                    'limit_mb'  => $memory['limit_mb'] ?? null,
                    'percent'   => $memory['percent'] ?? null,
                ],
                'storage' => [
                    'available' => (bool) ($storage['available'] ?? false),
                    'used_gb'   => $storage['used_gb'] ?? null,
                    'total_gb'  => $storage['total_gb'] ?? null,
                    'free_gb'   => $storage['free_gb'] ?? null,
                    'percent'   => $storage['percent'] ?? null,
                ],
            ],
        ];
    }

    /**
     * Section G — Backup & Recovery Status (strictly read-only, sanitized — no file paths or credentials).
     *
     * @return array<string, mixed>
     */
    protected function buildBackupAndRecoverySection(string $displayTz): array
    {
        $scheduleEnabled = (bool) $this->settings->get('backup.enabled', false);
        $scheduleTime    = (string) $this->settings->get('backup.time', '02:00');
        $retentionDays   = (int) $this->settings->get('backup.retention_days', 30);

        $scheduleSummary = $scheduleEnabled
            ? "Daily at {$scheduleTime} · {$retentionDays}-day retention"
            : "Manual only (scheduled backups disabled) · {$retentionDays}-day retention";

        $hasBackupTable  = Schema::hasTable('backup_runs');
        $hasRestoreTable = Schema::hasTable('backup_restorations');

        $latest      = null;
        $history     = [];
        $failedRuns  = [];
        $failedCount = 0;
        $totalRuns   = 0;

        if ($hasBackupTable) {
            $totalRuns   = BackupRun::count();
            $failedCount = BackupRun::where('status', 'failed')->count();

            $recentModels = BackupRun::with('triggeredBy')
                ->orderByDesc('id')
                ->limit(6)
                ->get();

            $mapRun = function (BackupRun $run) use ($displayTz): array {
                return [
                    'id'                  => $run->id,
                    'status'              => (string) $run->status,
                    'verification_status' => (string) ($run->verification_status ?? 'unverified'),
                    'trigger_type'        => (string) ($run->trigger_type ?? 'manual'),
                    'backup_scope'        => (string) ($run->backup_scope ?? 'database'),
                    'is_encrypted'        => (bool) $run->is_encrypted,
                    'formatted_size'      => $run->formatted_size,
                    'triggered_by'        => $run->triggeredBy?->name ?? 'System Scheduler',
                    'finished_at_display' => $this->formatTimestamp($run->finished_at ?? $run->started_at ?? $run->created_at, $displayTz),
                    'error_summary'       => $run->error_summary ? mb_substr($run->error_summary, 0, 140) : null,
                ];
            };

            if ($recentModels->isNotEmpty()) {
                $latest  = $mapRun($recentModels->first());
                $history = $recentModels->take(5)->map($mapRun)->values()->all();
            }

            if ($failedCount > 0) {
                $failedRuns = BackupRun::with('triggeredBy')
                    ->where('status', 'failed')
                    ->orderByDesc('id')
                    ->limit(3)
                    ->get()
                    ->map($mapRun)
                    ->values()
                    ->all();
            }
        }

        $recoveries = [];
        if ($hasRestoreTable) {
            $recoveries = BackupRestoration::with('confirmedBy')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(fn (BackupRestoration $r) => [
                    'id'              => $r->id,
                    'backup_run_id'   => $r->backup_run_id,
                    'status'          => (string) $r->status,
                    'confirmed_by'    => $r->confirmedBy?->name ?? 'Super Admin',
                    'checksum_valid'  => (bool) $r->pre_restore_checksum_valid,
                    'timestamp'       => $this->formatTimestamp($r->finished_at ?? $r->started_at ?? $r->created_at, $displayTz),
                    'error_summary'   => $r->error_summary ? mb_substr($r->error_summary, 0, 140) : null,
                ])
                ->all();
        }

        return [
            'available'        => $hasBackupTable,
            'schedule_enabled' => $scheduleEnabled,
            'schedule_time'    => $scheduleTime,
            'retention_days'   => $retentionDays,
            'schedule_summary' => $scheduleSummary,
            'total_runs'       => $totalRuns,
            'failed_count'     => $failedCount,
            'latest'           => $latest,
            'history'          => $history,
            'failed_runs'      => $failedRuns,
            'recoveries'       => $recoveries,
        ];
    }

    /**
     * Section H — Recent System Activities (compact platform/governance event table).
     * Excludes clinical records and unnecessary patient details.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildRecentSystemActivities(string $displayTz): array
    {
        return ActivityLog::with(['user.roles'])
            ->whereIn('module', self::PLATFORM_ACTIVITY_MODULES)
            ->orderByDesc('logged_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(function (ActivityLog $log) use ($displayTz): array {
                $resource = $log->module ?: 'Platform';
                if ($log->loggable_type && $log->loggable_id) {
                    $resource .= ' · ' . class_basename($log->loggable_type) . ' #' . $log->loggable_id;
                }

                return [
                    'id'                => $log->id,
                    'timestamp'         => $this->formatTimestamp($log->logged_at ?? $log->created_at, $displayTz),
                    'account_name'      => $log->user?->name ?? 'System',
                    'account_role'      => $log->actor_role ?? $log->user?->role_name ?? 'Platform',
                    'action'            => (string) $log->action,
                    'affected_resource' => $resource,
                    'result'            => (string) ($log->result ?? ActivityLog::RESULT_SUCCESS),
                    'severity'          => (string) ($log->severity ?? ActivityLog::SEVERITY_INFO),
                ];
            })
            ->all();
    }

    /**
     * Build SQL date bucket expression respecting numeric timezone offset safely on MySQL/MariaDB.
     *
     * @return array{0: string, 1: array<int, string>}
     */
    protected function localDateSqlExpression(string $column, string $displayTz): array
    {
        $appTz      = (string) config('app.timezone', 'UTC');
        $appOffset  = Carbon::now($appTz)->format('P');
        $dispOffset = Carbon::now($displayTz)->format('P');

        if ($appOffset === $dispOffset) {
            return ["DATE({$column})", []];
        }

        return ["DATE(CONVERT_TZ({$column}, ?, ?))", [$appOffset, $dispOffset]];
    }

    /**
     * Compute honest comparison delta vs previous period.
     *
     * @return array{previous: int, delta: int, percent: float|null, direction: string, label: string}
     */
    protected function computeTrend(int $current, int $previous, string $suffix = 'vs prior'): array
    {
        $delta = $current - $previous;

        if ($previous === 0 && $current === 0) {
            return [
                'previous'  => 0,
                'delta'     => 0,
                'percent'   => null,
                'direction' => 'flat',
                'label'     => "0 {$suffix}",
            ];
        }

        if ($previous === 0) {
            return [
                'previous'  => 0,
                'delta'     => $delta,
                'percent'   => null,
                'direction' => 'up',
                'label'     => "+{$current} ({$suffix})",
            ];
        }

        $pct = round(($delta / $previous) * 100, 1);
        $sign = $delta > 0 ? '+' : '';
        $dir  = $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat');

        return [
            'previous'  => $previous,
            'delta'     => $delta,
            'percent'   => $pct,
            'direction' => $dir,
            'label'     => "{$sign}{$pct}% {$suffix}",
        ];
    }

    protected function formatTimestamp(mixed $value, string $displayTz): ?string
    {
        if (! $value) {
            return null;
        }

        try {
            $dt = $value instanceof Carbon ? $value->copy() : Carbon::parse((string) $value);
            return $dt->timezone($displayTz)->format('M d, Y h:i A');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
