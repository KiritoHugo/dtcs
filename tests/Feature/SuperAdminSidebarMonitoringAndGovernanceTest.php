<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\BackupRestoration;
use App\Models\BackupRun;
use App\Models\OtpVerification;
use App\Models\Role;
use App\Models\SubsystemHealthCheck;
use App\Models\SystemRequestMetric;
use App\Models\User;
use App\Services\Backup\BackupRestoreRunnerInterface;
use App\Services\Backup\BackupRunnerInterface;
use App\Services\Monitoring\SubsystemHealthService;
use App\Services\Settings\SettingsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SuperAdminSidebarMonitoringAndGovernanceTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected User $admin;
    protected User $doctor;
    protected User $pharmacist;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $this->superAdmin = $this->makeUser('super_admin');
        $this->admin      = $this->makeUser('admin');
        $this->doctor     = $this->makeUser('doctor');
        $this->pharmacist = $this->makeUser('pharmacist');
    }

    protected function makeUser(string $roleSlug): User
    {
        $uniq = uniqid();
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        $user = User::create([
            'name'        => 'Test ' . strtoupper($roleSlug) . ' ' . substr($uniq, -4),
            'email'       => "{$roleSlug}_gov_{$uniq}@dtcs.test",
            'password'    => Hash::make('Secr3t!Pass2026'),
            'employee_id' => 'EMP-' . strtoupper(substr(md5($uniq . $roleSlug), 0, 7)),
            'department'  => 'Administration',
            'is_active'   => true,
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    /* ════════════════════════════════════════════════════════════════════════
       1. SIDEBAR STRUCTURE, ACTIVE HIGHLIGHTING & AUTHORIZATION
       ════════════════════════════════════════════════════════════════════════ */

    public function test_super_admin_sidebar_structure_active_states_and_authorization(): void
    {
        $resp = $this->actingAs($this->superAdmin)->get(route('super-admin.monitoring.subsystems'));
        $resp->assertOk()
            ->assertSeeText('MAIN')
            ->assertSeeText('ACCESS & GOVERNANCE')
            ->assertSeeText('SYSTEM MONITORING')
            ->assertSeeText('MONITORING & AUDIT')
            ->assertSeeText('SYSTEM & SECURITY')
            ->assertSeeText('Subsystem Health Monitoring')
            ->assertSeeText('System Performance')
            ->assertSeeText('Database Monitoring')
            ->assertSeeText('Integration Monitoring')
            ->assertSeeText('System Analytics')
            ->assertSeeText('Audit Logs')
            ->assertSeeText('Security Settings')
            ->assertSeeText('Backup & Recovery')
            ->assertSeeText('System Settings')
            ->assertDontSeeText('Department Management')
            ->assertDontSeeText('SORS Monitoring')
            ->assertDontSeeText('DNMS Monitoring');

        // Active highlighting check on Subsystem Health Monitoring link
        $this->assertMatchesRegularExpression(
            '/href="[^"]*\/super-admin\/monitoring\/subsystems"\s+class="nav-link\s+active"/',
            $resp->getContent()
        );

        // Non-Super-Admin roles are blocked with 403 across all new endpoints
        $protectedRoutes = [
            route('super-admin.monitoring.subsystems'),
            route('super-admin.monitoring.performance'),
            route('super-admin.monitoring.database'),
            route('super-admin.monitoring.integrations'),
            route('super-admin.analytics.index'),
            route('super-admin.system-settings.index'),
            route('super-admin.backup.index'),
            route('super-admin.audit-vault.index'),
        ];

        foreach ([$this->admin, $this->doctor, $this->pharmacist] as $unauthorized) {
            foreach ($protectedRoutes as $url) {
                $this->actingAs($unauthorized)->get($url)->assertStatus(403);
            }
        }
    }

    /* ════════════════════════════════════════════════════════════════════════
       2. SYSTEM MONITORING (SUBSYSTEM HEALTH, PERFORMANCE, DATABASE, INTEGRATIONS)
       ════════════════════════════════════════════════════════════════════════ */

    public function test_subsystem_health_monitoring_probes_all_five_subsystems_and_handles_unavailable(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.monitoring.subsystems.refresh'))
            ->assertRedirect(route('super-admin.monitoring.subsystems'))
            ->assertSessionHas('success');

        foreach (['LIS', 'RIS', 'PMS', 'SORS', 'DNMS'] as $code) {
            $this->assertDatabaseHas('subsystem_health_checks', [
                'subsystem_code' => $code,
                'app_connected'  => true,
                'db_connected'   => true,
            ]);
        }

        // Verify unavailable subsystem handling when a required table or route is missing
        /** @var SubsystemHealthService $svc */
        $svc   = app(SubsystemHealthService::class);
        $probe = $svc->probeSubsystem([
            'code'            => 'TEST_SUB',
            'name'            => 'Unavailable Probe Test',
            'route_name'      => 'nonexistent.subsystem.route',
            'controller'      => 'App\\Http\\Controllers\\NonExistentController',
            'required_tables' => ['nonexistent_table_xyz'],
            'probe_table'     => 'nonexistent_table_xyz',
        ], $this->superAdmin->id);

        $this->assertEquals(SubsystemHealthCheck::STATUS_UNAVAILABLE, $probe['status']);
        $this->assertFalse($probe['app_connected']);
        $this->assertFalse($probe['db_connected']);
        $this->assertNotEmpty($probe['error_message']);

        // Critical failure logged in Audit Logs
        $this->assertDatabaseHas('activity_logs', [
            'action'   => 'Subsystem Health Failure Detected',
            'module'   => 'Monitoring',
            'severity' => ActivityLog::SEVERITY_CRITICAL,
            'result'   => ActivityLog::RESULT_FAILED,
        ]);
    }

    public function test_performance_database_and_integration_monitoring_expose_real_data_without_secrets(): void
    {
        config([
            'pharmacy.supply_request_api.enabled'  => true,
            'pharmacy.supply_request_api.base_url' => 'https://supply.djnrmhs.com/api/v1/integrations/pharmacy',
            'pharmacy.supply_request_api.api_key'  => 'SUPER-SECRET-API-KEY-DO-NOT-LEAK-999',
        ]);

        // System Performance page
        $perfResp = $this->actingAs($this->superAdmin)
            ->get(route('super-admin.monitoring.performance', ['refresh' => 1]));
        $perfResp->assertOk()
            ->assertSeeText('Application Performance')
            ->assertSeeText('PHP Process Memory')
            ->assertSeeText('Storage & Queue Status');

        // Database Monitoring page (strictly read-only, no DB password leaked)
        $dbPassword = (string) config('database.connections.mysql.password');
        $dbResp = $this->actingAs($this->superAdmin)
            ->get(route('super-admin.monitoring.database', ['refresh' => 1]));
        $dbResp->assertOk()
            ->assertSeeText('Connected')
            ->assertSeeText((string) config('database.connections.mysql.database'))
            ->assertDontSeeText('DROP TABLE')
            ->assertDontSeeText('TRUNCATE');
        if ($dbPassword !== '') {
            $dbResp->assertDontSee($dbPassword);
        }

        // Integration Monitoring page + read-only probe (no API key leaked!)
        $intResp = $this->actingAs($this->superAdmin)
            ->get(route('super-admin.monitoring.integrations'));
        $intResp->assertOk()
            ->assertSeeText('PMS Supply Request REST API')
            ->assertSeeText('supply.djnrmhs.com')
            ->assertDontSee('SUPER-SECRET-API-KEY-DO-NOT-LEAK-999');

        Http::fake([
            'https://supply.djnrmhs.com/api/v1/integrations/pharmacy/catalog*' => Http::response([
                'data' => [['code' => 'MED-01', 'name' => 'Mask']],
            ], 200),
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.monitoring.integrations.pms-probe'))
            ->assertRedirect(route('super-admin.monitoring.integrations'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'Integration Connectivity Probe Succeeded',
            'module' => ActivityLog::MODULE_INTEGRATIONS,
        ]);
    }

    /* ════════════════════════════════════════════════════════════════════════
       3. SYSTEM ANALYTICS (REAL DB COUNTS & DATE FILTERS)
       ════════════════════════════════════════════════════════════════════════ */

    public function test_system_analytics_reports_accurate_counts_and_supports_date_filters(): void
    {
        // Seed real auth & error telemetry rows
        ActivityLog::create([
            'user_id'     => $this->doctor->id,
            'action'      => 'Login',
            'module'      => ActivityLog::MODULE_AUTH,
            'description' => 'Doctor logged in for analytics check.',
            'severity'    => ActivityLog::SEVERITY_INFO,
            'result'      => ActivityLog::RESULT_SUCCESS,
            'logged_at'   => now(),
        ]);
        ActivityLog::create([
            'user_id'     => $this->doctor->id,
            'action'      => 'Failed Login',
            'module'      => ActivityLog::MODULE_AUTH,
            'description' => 'Failed password attempt for analytics check.',
            'severity'    => ActivityLog::SEVERITY_WARNING,
            'result'      => ActivityLog::RESULT_FAILED,
            'logged_at'   => now(),
        ]);
        SystemRequestMetric::create([
            'method'         => 'GET',
            'path'           => '/test-missing-endpoint',
            'route_name'     => null,
            'status_code'    => 404,
            'duration_ms'    => 18,
            'is_error'       => true,
            'error_category' => 'Not Found (404)',
            'error_message'  => 'HTTP 404 on GET /test-missing-endpoint',
            'recorded_at'    => now(),
        ]);

        foreach (['today', '7d', '30d'] as $range) {
            $resp = $this->actingAs($this->superAdmin)
                ->get(route('super-admin.analytics.index', ['range' => $range]));
            $resp->assertOk()
                ->assertSeeText('Total Registered System Accounts')
                ->assertSeeText('Subsystem Availability')
                ->assertSeeText('Login Activity Trends')
                ->assertSeeText('API Integration Statistics');
        }

        $customResp = $this->actingAs($this->superAdmin)->get(route('super-admin.analytics.index', [
            'range'     => 'custom',
            'date_from' => now()->subDays(3)->toDateString(),
            'date_to'   => now()->toDateString(),
        ]));
        $customResp->assertOk()
            ->assertSeeText('HTTP 404 on GET /test-missing-endpoint');
    }

    /* ════════════════════════════════════════════════════════════════════════
       4. AUDIT LOGS (REDACTION, FILTERS, DETAILS, IMMUTABILITY)
       ════════════════════════════════════════════════════════════════════════ */

    public function test_audit_logs_capture_role_redact_secrets_filter_and_enforce_immutability(): void
    {
        $log = ActivityLog::create([
            'user_id'        => $this->superAdmin->id,
            'action'         => 'Security Config Test Event',
            'module'         => ActivityLog::MODULE_SECURITY,
            'description'    => 'Testing secret redaction and metadata.',
            'previous_value' => ['password' => 'OldPlainSecret!', 'api_key' => 'ABC-123', 'title' => 'Old DTCS'],
            'new_value'      => ['otp' => '123456', 'token' => 'tok_xyz', 'title' => 'New DTCS'],
            'ip_address'     => '10.10.0.55',
            'severity'       => ActivityLog::SEVERITY_WARNING,
            'result'         => ActivityLog::RESULT_SUCCESS,
            'logged_at'      => now(),
        ]);

        $log->refresh();
        $this->assertEquals('user', $log->actor_type);
        $this->assertNotEmpty($log->actor_role);
        $this->assertEquals('[REDACTED]', $log->previous_value['password']);
        $this->assertEquals('[REDACTED]', $log->previous_value['api_key']);
        $this->assertEquals('Old DTCS', $log->previous_value['title']);
        $this->assertEquals('[REDACTED]', $log->new_value['otp']);
        $this->assertEquals('[REDACTED]', $log->new_value['token']);

        // Filter on Audit Logs index
        $this->actingAs($this->superAdmin)
            ->get(route('super-admin.audit-vault.index', [
                'user_id'  => $this->superAdmin->id,
                'category' => 'Security',
                'result'   => 'SUCCESS',
                'search'   => 'Security Config Test Event',
            ]))
            ->assertOk()
            ->assertSeeText('Security Config Test Event');

        // Inspect detail view does NOT leak redacted secrets
        $this->actingAs($this->superAdmin)
            ->get(route('super-admin.audit-vault.show', $log))
            ->assertOk()
            ->assertSeeText('New DTCS')
            ->assertSeeText('[REDACTED]')
            ->assertDontSee('OldPlainSecret!')
            ->assertDontSee('ABC-123')
            ->assertDontSee('123456');

        // Immutability check: delete throws RuntimeException
        $this->expectException(\RuntimeException::class);
        $log->delete();
    }

    /* ════════════════════════════════════════════════════════════════════════
       5. SYSTEM SETTINGS & SECURITY SETTINGS SEPARATION AND RUNTIME EFFECT
       ════════════════════════════════════════════════════════════════════════ */

    public function test_system_settings_persist_enforce_confirmation_and_apply_at_runtime(): void
    {
        // Attempt to disable OTP without explicit confirmation checkbox -> validation error
        $this->actingAs($this->superAdmin)
            ->from(route('super-admin.system-settings.index'))
            ->post(route('super-admin.system-settings.update'), [
                'system_title'                          => 'DTCS Clinical Platform',
                'system_abbreviation'                   => 'DTCS',
                'system_description'                    => 'Hospital Clinical Platform',
                'system_login_heading'                  => 'Authorized Hospital Login',
                'system_login_subtitle'                 => 'Enter your DTCS credentials.',
                'system_session_lock_enabled'           => 1,
                'system_session_lock_minutes'           => 5,
                'system_otp_every_login_enabled'        => 0, // Disabling OTP without confirmation!
                'security_otp_expires_minutes'          => 4,
                'system_otp_max_attempts'               => 3,
                'system_single_session_enabled'         => 1,
                'system_password_reset_expire_minutes'  => 10,
                'system_timezone'                       => 'Asia/Manila',
                'system_date_format'                    => 'Y-m-d',
                'system_time_format'                    => '24h',
                'maintenance_enabled'                   => 0,
                'maintenance_message'                   => 'Maintenance window.',
                'system_notifications_enabled'          => 1,
                'system_security_alert_notifications'   => 1,
                'system_monitoring_alert_notifications' => 1,
                'reason'                                => 'Testing missing security confirmation gate',
            ])
            ->assertSessionHasErrors('confirm_security_change');

        // Now submit valid System Settings update (keeping OTP enabled, updating branding, lock timer, OTP attempts)
        $this->actingAs($this->superAdmin)
            ->from(route('super-admin.system-settings.index'))
            ->post(route('super-admin.system-settings.update'), [
                'system_title'                          => 'DTCS Hospital Core Platform',
                'system_abbreviation'                   => 'DTCS',
                'system_description'                    => 'Centralized Diagnostic & Treatment Platform',
                'system_login_heading'                  => 'Hospital Staff Portal',
                'system_login_subtitle'                 => 'Sign in with your verified hospital account.',
                'system_session_lock_enabled'           => 1,
                'system_session_lock_minutes'           => 6,
                'system_otp_every_login_enabled'        => 1,
                'security_otp_expires_minutes'          => 4,
                'system_otp_max_attempts'               => 3,
                'system_single_session_enabled'         => 1,
                'system_password_reset_expire_minutes'  => 10,
                'system_timezone'                       => 'Asia/Manila',
                'system_date_format'                    => 'Y-m-d',
                'system_time_format'                    => '24h',
                'maintenance_enabled'                   => 0,
                'maintenance_message'                   => 'Scheduled hospital maintenance.',
                'system_notifications_enabled'          => 1,
                'system_security_alert_notifications'   => 1,
                'system_monitoring_alert_notifications' => 1,
                'reason'                                => 'Standardizing DTCS 2026 platform branding and OTP limits',
            ])
            ->assertRedirect(route('super-admin.system-settings.index'))
            ->assertSessionHas('success');

        /** @var SettingsService $settings */
        $settings = app(SettingsService::class);
        $this->assertEquals('DTCS Hospital Core Platform', $settings->get('system.title'));
        $this->assertEquals(6, $settings->get('system.session_lock_minutes'));
        $this->assertEquals(4, $settings->get('security.otp_expires_minutes'));
        $this->assertEquals(3, $settings->get('system.otp_max_attempts'));
        $this->assertEquals(10, $settings->get('system.password_reset_expire_minutes'));

        // Verify runtime enforcement: OtpVerification uses configured max_attempts (3)
        $otp = OtpVerification::create([
            'user_id'      => $this->doctor->id,
            'purpose'      => 'login',
            'otp_hash'     => Hash::make('654321'),
            'attempts'     => 3,
            'last_sent_at' => now(),
            'expires_at'   => now()->addMinutes(4),
        ]);
        $this->assertTrue($otp->isExhausted());

        // Verify session lock config attribute reflects 6 minutes = 360 seconds
        $this->actingAs($this->superAdmin)
            ->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSee('data-lock-seconds="360"', false);

        // Verify unauthenticated login page reflects persisted branding
        auth()->logout();
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('Hospital Staff Portal');
    }

    /* ════════════════════════════════════════════════════════════════════════
       6. BACKUP & RECOVERY (CREATE, VERIFY, DOWNLOAD, RESTORE, FAILURE HANDLING)
       ════════════════════════════════════════════════════════════════════════ */

    public function test_backup_creation_integrity_verification_download_and_restoration_workflow(): void
    {
        // Bind safe deterministic dump & restore runners for testing (no live DB overwrite)
        $this->app->bind(BackupRunnerInterface::class, fn () => new class implements BackupRunnerInterface {
            public function dump(string $destinationAbsolutePath): array
            {
                $sql = "-- DTCS Verified Test SQL Snapshot\nSELECT 1;\n";
                file_put_contents($destinationAbsolutePath, $sql);
                return [
                    'success'   => true,
                    'error'     => null,
                    'file_size' => strlen($sql),
                    'checksum'  => hash('sha256', $sql),
                ];
            }
        });

        $this->app->bind(BackupRestoreRunnerInterface::class, fn () => new class implements BackupRestoreRunnerInterface {
            public function restore(string $sqlAbsolutePath): array
            {
                $contents = is_file($sqlAbsolutePath) ? (string) file_get_contents($sqlAbsolutePath) : '';
                if (! str_contains($contents, 'DTCS Verified Test SQL Snapshot')) {
                    return ['success' => false, 'error' => 'Invalid decrypted SQL payload.'];
                }
                return ['success' => true, 'error' => null];
            }
        });

        // 1. Trigger encrypted manual backup
        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.backup.trigger'), ['encrypt' => 1])
            ->assertRedirect()
            ->assertSessionHas('success');

        $run = BackupRun::orderByDesc('id')->firstOrFail();
        $this->assertEquals('success', $run->status);
        $this->assertTrue($run->is_encrypted);
        $this->assertNotNull($run->checksum_sha256);

        $fullPath = storage_path('app/' . $run->file_path);
        $this->assertFileExists($fullPath);

        try {
            // 2. Verify SHA-256 integrity
            $this->actingAs($this->superAdmin)
                ->post(route('super-admin.backup.verify', $run))
                ->assertRedirect()
                ->assertSessionHas('success');
            $this->assertEquals('verified', $run->fresh()->verification_status);

            // 3. Authorized download (Admin forbidden; Super Admin allowed & audited)
            $this->actingAs($this->admin)
                ->get(route('super-admin.backup.download', $run))
                ->assertStatus(403);

            $this->actingAs($this->superAdmin)
                ->get(route('super-admin.backup.download', $run))
                ->assertOk();
            $this->assertEquals(1, $run->fresh()->download_count);
            $this->assertDatabaseHas('activity_logs', [
                'action' => 'Backup File Downloaded',
                'module' => ActivityLog::MODULE_BACKUP,
            ]);

            // 4. Restoration blocked when confirmation phrase does not match
            $this->actingAs($this->superAdmin)
                ->post(route('super-admin.backup.restore', $run), [
                    'confirmation_phrase' => 'WRONG PHRASE',
                    'reason'              => 'Testing invalid confirmation phrase blocking',
                ])
                ->assertRedirect()
                ->assertSessionHas('error');

            $this->assertDatabaseHas('backup_restorations', [
                'backup_run_id' => $run->id,
                'status'        => BackupRestoration::STATUS_BLOCKED,
            ]);

            // 5. Confirmed restoration succeeds and records history + audit log
            $this->actingAs($this->superAdmin)
                ->post(route('super-admin.backup.restore', $run), [
                    'confirmation_phrase' => 'RESTORE #' . $run->id,
                    'reason'              => 'Approved disaster recovery drill ticket DR-2026-01',
                ])
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->assertDatabaseHas('backup_restorations', [
                'backup_run_id'              => $run->id,
                'status'                     => BackupRestoration::STATUS_COMPLETED,
                'pre_restore_checksum_valid' => true,
            ]);
            $this->assertDatabaseHas('activity_logs', [
                'action' => 'Database Restoration Completed',
                'module' => ActivityLog::MODULE_BACKUP,
            ]);

            // 6. Tampered archive fails integrity verification and blocks restoration
            file_put_contents($fullPath, 'CORRUPTED-BYTES');
            $this->actingAs($this->superAdmin)
                ->post(route('super-admin.backup.restore', $run), [
                    'confirmation_phrase' => 'RESTORE #' . $run->id,
                    'reason'              => 'Attempting restore on corrupted archive',
                ])
                ->assertRedirect()
                ->assertSessionHas('error');
            $this->assertEquals('mismatch', $run->fresh()->verification_status);
        } finally {
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
    }
}
