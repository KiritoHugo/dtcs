<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\BackupRestoration;
use App\Models\BackupRun;
use App\Models\Patient;
use App\Models\Role;
use App\Models\SubsystemHealthCheck;
use App\Models\SystemRequestMetric;
use App\Models\User;
use App\Services\Monitoring\SubsystemHealthService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminDashboardAnalyticsAndUserCreationRemovalTest extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;
    private User $admin;
    private User $doctor;
    private User $pharmacist;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $this->superAdmin = $this->createUser('super_admin', 'Super Admin Analytics');
        $this->admin      = $this->createUser('admin', 'Hospital Admin Ops');
        $this->doctor     = $this->createUser('doctor', 'Dr. Analytics Clinician');
        $this->pharmacist = $this->createUser('pharmacist', 'Pharmacist Analytics');
    }

    private function createUser(string $roleSlug, string $name, array $overrides = []): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        $user = User::create(array_merge([
            'name'              => $name,
            'email'             => $roleSlug . '_sad_' . uniqid() . '@dtcs.test',
            'password'          => Hash::make('Secr3t!Pass2026'),
            'employee_id'       => 'EMP-' . random_int(100000, 999999),
            'department'        => 'Administration',
            'is_active'         => true,
            'email_verified_at' => now(),
        ], $overrides));

        $user->roles()->attach($role->id);

        return $user;
    }

    // ════════════════════════════════════════════════════════════════════════
    // 1. USER CREATION REMOVAL FROM SUPER ADMIN + ADMIN ONBOARDING INTACT
    // ════════════════════════════════════════════════════════════════════════

    public function test_create_new_user_is_completely_removed_from_super_admin_while_admin_onboarding_works(): void
    {
        // Sidebar & User Management page have zero Create New User buttons/links
        $this->actingAs($this->superAdmin);
        $sidebar = view('partials._sidebar')->render();
        $this->assertStringNotContainsString('Create New User', $sidebar);
        $this->assertStringNotContainsString('/super-admin/users/create', $sidebar);

        $this->actingAs($this->superAdmin)
            ->get(route('super-admin.users.index'))
            ->assertOk()
            ->assertDontSee('Create New User')
            ->assertDontSee('/super-admin/users/create');

        // Direct GET /super-admin/users/create and POST /super-admin/users are strictly blocked (403)
        $this->actingAs($this->superAdmin)->get('/super-admin/users/create')->assertStatus(403);
        $blockedEmail = 'blocked_sa_create_' . uniqid() . '@dtcs.test';
        $this->actingAs($this->superAdmin)->post('/super-admin/users', [
            'role_slug'     => 'med-tech',
            'name'          => 'Blocked Super Admin Created User',
            'email'         => $blockedEmail,
            'password_mode' => 'manual',
            'password'      => 'Secr3t!Pass2026',
            'reason'        => 'Unauthorized creation path',
        ])->assertStatus(403);

        $this->assertDatabaseMissing('users', ['email' => $blockedEmail]);

        // Super Admin retains View Account, Details, Status Governance & Roles/Permissions
        $this->actingAs($this->superAdmin)->get(route('super-admin.users.show', $this->doctor))->assertOk();
        $this->actingAs($this->superAdmin)->get(route('admin.roles.index'))->assertOk();

        // Admin personnel onboarding (Staff creation & Doctor provisioning request) remains 100% functional
        $staffEmail = 'admin_onboarded_staff_' . uniqid() . '@dtcs.test';
        $this->actingAs($this->admin)->post(route('admin.staff.store'), [
            'name'        => 'Onboarded Med Tech',
            'email'       => $staffEmail,
            'role_slug'   => 'med-tech',
            'department'  => 'Laboratory',
            'employee_id' => 'EMP-STF-' . random_int(10000, 99999),
            'reason'      => 'New laboratory staff onboarding by Hospital Admin.',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => $staffEmail]);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 2. DASHBOARD SCORECARDS ACCURACY, UNKNOWN SUBSYSTEMS & BACKUP STATUS
    // ════════════════════════════════════════════════════════════════════════

    public function test_dashboard_scorecards_reflect_real_accounts_security_events_unknown_subsystem_and_backup_status(): void
    {
        // Create a deleted user and an unauthenticated patient record — neither should inflate Total Registered Accounts
        $deletedUser = $this->createUser('med-tech', 'Deleted Tech');
        $deletedUser->delete();

        $inactiveUser = $this->createUser('med-tech', 'Inactive Tech', ['is_active' => false]);
        $lockedUser   = $this->createUser('med-tech', 'Locked Tech', ['locked_at' => now()]);

        Patient::create([
            'patient_no'    => 'PAT-NOACCT-' . strtoupper(uniqid()),
            'first_name'    => 'Unauthenticated',
            'last_name'     => 'PatientOnly',
            'date_of_birth' => '1991-01-01',
            'gender'        => 'Female',
            'patient_type'  => 'Outpatient',
        ]);

        $expectedTotal  = User::count();
        $expectedActive = User::where('is_active', true)->whereNull('locked_at')->count();

        // Seed 1 Failed Login (security event) and 1 HTTP 404 (ordinary app error, NOT a security event)
        ActivityLog::create([
            'user_id'     => $this->doctor->id,
            'action'      => 'Failed Login',
            'module'      => ActivityLog::MODULE_AUTH,
            'severity'    => ActivityLog::SEVERITY_WARNING,
            'result'      => ActivityLog::RESULT_FAILED,
            'description' => 'Invalid password attempt',
            'logged_at'   => now(),
        ]);
        SystemRequestMetric::create([
            'method'         => 'GET',
            'path'           => '/nonexistent-page-test',
            'status_code'    => 404,
            'duration_ms'    => 15,
            'is_error'       => true,
            'error_category' => 'Not Found (404)',
            'error_message'  => 'HTTP 404',
            'recorded_at'    => now(),
        ]);

        // Seed a verified BackupRun with a private file_path that MUST NEVER be exposed
        $backup = BackupRun::create([
            'trigger_type'        => 'manual',
            'backup_scope'        => 'database',
            'is_encrypted'        => true,
            'status'              => 'success',
            'file_path'           => 'backups/PRIVATE_SECRET_BACKUP_PATH_DO_NOT_LEAK.sql.enc',
            'file_size'           => 204800,
            'verification_status' => 'verified',
            'verified_at'         => now(),
            'started_at'          => now()->subMinutes(2),
            'finished_at'         => now()->subMinute(),
            'triggered_by'        => $this->superAdmin->id,
        ]);

        // Seed a cached SubsystemHealthService overview where DNMS is explicitly Unknown
        Cache::put(SubsystemHealthService::CACHE_KEY, [
            'subsystems' => [
                ['code' => 'LIS',  'name' => 'LIS',  'status' => SubsystemHealthCheck::STATUS_OPERATIONAL, 'response_time_ms' => 10, 'checked_at' => now()->toIso8601String()],
                ['code' => 'RIS',  'name' => 'RIS',  'status' => SubsystemHealthCheck::STATUS_OPERATIONAL, 'response_time_ms' => 12, 'checked_at' => now()->toIso8601String()],
                ['code' => 'PMS',  'name' => 'PMS',  'status' => SubsystemHealthCheck::STATUS_OPERATIONAL, 'response_time_ms' => 14, 'checked_at' => now()->toIso8601String()],
                ['code' => 'SORS', 'name' => 'SORS', 'status' => SubsystemHealthCheck::STATUS_OPERATIONAL, 'response_time_ms' => 11, 'checked_at' => now()->toIso8601String()],
                ['code' => 'DNMS', 'name' => 'DNMS', 'status' => SubsystemHealthCheck::STATUS_UNKNOWN,     'response_time_ms' => null, 'checked_at' => now()->toIso8601String()],
            ],
            'summary'      => ['total' => 5, 'operational' => 4, 'degraded' => 0, 'unavailable' => 0, 'unknown' => 1],
            'collected_at' => now()->toIso8601String(),
            'from_cache'   => true,
        ], 60);

        $resp = $this->actingAs($this->superAdmin)
            ->get(route('super-admin.dashboard', ['range' => 'today']))
            ->assertOk();

        $dashboard = $resp->viewData('dashboard');

        // Exact account scorecard assertions
        $this->assertSame($expectedTotal, $dashboard['scorecards']['total_accounts']['value']);
        $this->assertSame($expectedActive, $dashboard['scorecards']['active_accounts']['value']);

        // Unknown subsystem MUST NOT be counted as Operational (4/5, not 5/5)
        $this->assertSame(4, $dashboard['scorecards']['subsystem_availability']['operational']);
        $this->assertSame(5, $dashboard['scorecards']['subsystem_availability']['total']);
        $this->assertSame('4 / 5', $dashboard['scorecards']['subsystem_availability']['display']);

        // Backup status reflects verified backup and never exposes private file path
        $this->assertSame('Verified', $dashboard['scorecards']['backup_status']['value']);
        $resp->assertDontSee('PRIVATE_SECRET_BACKUP_PATH_DO_NOT_LEAK');

        // All 8 dashboard section headings render cleanly
        $resp->assertSee('Total Registered Accounts')
            ->assertSee('Active Accounts')
            ->assertSee('System Availability')
            ->assertSee('Security Events')
            ->assertSee('Subsystem Availability')
            ->assertSee('Backup Status')
            ->assertSee('System Usage Trends')
            ->assertSee('Security Activity Analytics')
            ->assertSee('Subsystem Activity Analytics')
            ->assertSee('Subsystem Health Monitoring')
            ->assertSee('Performance Analytics')
            ->assertSee('Backup &amp; Recovery Status', false)
            ->assertSee('Recent System Activities');

        // Keep PHPStan/IDE happy on unused locals
        $this->assertNotNull($inactiveUser->id);
        $this->assertNotNull($lockedUser->id);
        $this->assertNotNull($backup->id);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 3. ANALYTICS LOGIC: UNIQUE DAU VS LOGINS, SECURITY, SUBSYSTEMS, FILTERS
    // ════════════════════════════════════════════════════════════════════════

    public function test_analytics_distinguishes_unique_dau_from_login_events_and_filters_subsystems_and_custom_ranges(): void
    {
        // Use an isolated custom date window in the past (2025-05-10) so no seeded data interferes
        $targetDate = '2025-05-10';
        $ts         = \Carbon\Carbon::parse($targetDate . ' 10:00:00', 'Asia/Manila')->timezone(config('app.timezone', 'UTC'));

        // Same user logs in 3 times -> Unique DAU = 1, Login Events = 3
        for ($i = 0; $i < 3; $i++) {
            ActivityLog::create([
                'user_id'     => $this->doctor->id,
                'action'      => 'Login',
                'module'      => ActivityLog::MODULE_AUTH,
                'severity'    => ActivityLog::SEVERITY_INFO,
                'result'      => ActivityLog::RESULT_SUCCESS,
                'description' => 'Doctor login #' . ($i + 1),
                'logged_at'   => $ts->copy()->addMinutes($i * 5),
            ]);
        }

        // Security events: 2 failed logins + 1 account lockout
        ActivityLog::create([
            'user_id'     => $this->pharmacist->id,
            'action'      => 'Failed Login',
            'module'      => ActivityLog::MODULE_AUTH,
            'severity'    => ActivityLog::SEVERITY_WARNING,
            'result'      => ActivityLog::RESULT_FAILED,
            'description' => 'Wrong password',
            'logged_at'   => $ts->copy()->addMinutes(20),
        ]);
        ActivityLog::create([
            'user_id'     => $this->pharmacist->id,
            'action'      => 'OTP Failed',
            'module'      => ActivityLog::MODULE_AUTH,
            'severity'    => ActivityLog::SEVERITY_WARNING,
            'result'      => ActivityLog::RESULT_FAILED,
            'description' => 'Invalid OTP',
            'logged_at'   => $ts->copy()->addMinutes(21),
        ]);
        ActivityLog::create([
            'user_id'     => $this->pharmacist->id,
            'action'      => 'Account Locked',
            'module'      => ActivityLog::MODULE_SECURITY,
            'severity'    => ActivityLog::SEVERITY_CRITICAL,
            'result'      => ActivityLog::RESULT_BLOCKED,
            'description' => 'Account locked after retries',
            'logged_at'   => $ts->copy()->addMinutes(22),
        ]);

        // Subsystem activity: 2 Laboratory (LIS) events, 1 Surgery (SORS) event, plus 1 unrelated System Settings event (excluded from subsystems!)
        ActivityLog::create([
            'user_id'     => $this->doctor->id,
            'action'      => 'Lab Request Created',
            'module'      => 'Laboratory',
            'severity'    => ActivityLog::SEVERITY_INFO,
            'result'      => ActivityLog::RESULT_SUCCESS,
            'description' => 'LIS event 1',
            'logged_at'   => $ts->copy()->addMinutes(30),
        ]);
        ActivityLog::create([
            'user_id'     => $this->doctor->id,
            'action'      => 'Lab Result Viewed',
            'module'      => 'Laboratory',
            'severity'    => ActivityLog::SEVERITY_INFO,
            'result'      => ActivityLog::RESULT_SUCCESS,
            'description' => 'LIS event 2',
            'logged_at'   => $ts->copy()->addMinutes(31),
        ]);
        ActivityLog::create([
            'user_id'     => $this->admin->id,
            'action'      => 'OR Schedule Approved',
            'module'      => 'Surgery',
            'severity'    => ActivityLog::SEVERITY_INFO,
            'result'      => ActivityLog::RESULT_SUCCESS,
            'description' => 'SORS event 1',
            'logged_at'   => $ts->copy()->addMinutes(32),
        ]);
        ActivityLog::create([
            'user_id'     => $this->superAdmin->id,
            'action'      => 'System Settings Updated',
            'module'      => ActivityLog::MODULE_SYSTEM_SETTINGS,
            'severity'    => ActivityLog::SEVERITY_INFO,
            'result'      => ActivityLog::RESULT_SUCCESS,
            'description' => 'Platform event must not count as subsystem activity',
            'logged_at'   => $ts->copy()->addMinutes(33),
        ]);

        // Query JSON analytics endpoint for exact custom date
        $json = $this->actingAs($this->superAdmin)
            ->getJson(route('super-admin.dashboard.analytics', [
                'range'     => 'custom',
                'date_from' => $targetDate,
                'date_to'   => $targetDate,
            ]))
            ->assertOk()
            ->json();

        // Unique active users on that day: doctor + pharmacist + admin + superAdmin = 4 unique users, while login_events = 3
        $this->assertSame(4, $json['usageTrends']['summary']['unique_active_users']);
        $this->assertSame(3, $json['usageTrends']['summary']['total_login_events']);
        $this->assertSame(4, $json['usageTrends']['series'][0]['daily_active_users']);
        $this->assertSame(3, $json['usageTrends']['series'][0]['login_events']);

        // Security analytics breakdown
        $this->assertSame(3, $json['securityAnalytics']['totals']['successful_logins']);
        $this->assertSame(2, $json['securityAnalytics']['totals']['failed_logins']);
        $this->assertSame(1, $json['securityAnalytics']['totals']['account_lockouts']);

        // Subsystem activity excludes unrelated System Settings event (total = 3: LIS 2 + SORS 1)
        $subMap = collect($json['subsystemActivity']['items'])->keyBy('code');
        $this->assertSame(2, $subMap['LIS']['events_count']);
        $this->assertSame(0, $subMap['RIS']['events_count']);
        $this->assertSame(0, $subMap['PMS']['events_count']);
        $this->assertSame(1, $subMap['SORS']['events_count']);
        $this->assertSame(0, $subMap['DNMS']['events_count']);
        $this->assertSame(3, $json['subsystemActivity']['total_events']);

        // Empty dataset window renders cleanly with has_data = false
        $emptyJson = $this->actingAs($this->superAdmin)
            ->getJson(route('super-admin.dashboard.analytics', [
                'range'     => 'custom',
                'date_from' => '2020-01-01',
                'date_to'   => '2020-01-02',
            ]))
            ->assertOk()
            ->json();
        $this->assertFalse($emptyJson['usageTrends']['has_data']);
        $this->assertFalse($emptyJson['securityAnalytics']['has_data']);
        $this->assertFalse($emptyJson['subsystemActivity']['has_data']);

        // Invalid custom date ranges rejected cleanly with 422 on JSON endpoint
        $this->actingAs($this->superAdmin)
            ->getJson(route('super-admin.dashboard.analytics', [
                'range'     => 'custom',
                'date_from' => '2025-05-15',
                'date_to'   => '2025-05-10',
            ]))
            ->assertStatus(422);

        // Excessively large custom range (> 90 days) rejected cleanly with 422
        $this->actingAs($this->superAdmin)
            ->getJson(route('super-admin.dashboard.analytics', [
                'range'     => 'custom',
                'date_from' => '2025-01-01',
                'date_to'   => '2025-06-01',
            ]))
            ->assertStatus(422);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 4. AUTHORIZATION, SECRET SAFETY & SIDEBAR ROUTE RESOLUTION
    // ════════════════════════════════════════════════════════════════════════

    public function test_dashboard_authorization_secret_safety_and_all_super_admin_sidebar_routes(): void
    {
        // Non-Super-Admin roles blocked on dashboard and JSON analytics endpoint
        foreach ([$this->admin, $this->doctor, $this->pharmacist] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('super-admin.dashboard'))->assertStatus(403);
            $this->actingAs($unauthorized)->getJson(route('super-admin.dashboard.analytics'))->assertStatus(403);
        }

        // All 12 Super Admin sidebar routes resolve cleanly (200 OK)
        $sidebarRoutes = [
            'super-admin.dashboard',
            'super-admin.users.index',
            'admin.roles.index',
            'super-admin.monitoring.subsystems',
            'super-admin.monitoring.performance',
            'super-admin.monitoring.database',
            'super-admin.monitoring.integrations',
            'super-admin.analytics.index',
            'super-admin.audit-vault.index',
            'super-admin.settings.index',
            'super-admin.backup.index',
            'super-admin.system-settings.index',
        ];

        foreach ($sidebarRoutes as $routeName) {
            $this->actingAs($this->superAdmin)->get(route($routeName))->assertOk();
        }

        // Dashboard never leaks database password
        $dbPass = (string) config('database.connections.mysql.password');
        $html = $this->actingAs($this->superAdmin)->get(route('super-admin.dashboard'))->assertOk()->getContent();
        if ($dbPass !== '') {
            $this->assertStringNotContainsString($dbPass, $html);
        }
    }
}
