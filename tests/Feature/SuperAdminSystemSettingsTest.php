<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\OtpVerification;
use App\Models\Role;
use App\Models\User;
use App\Services\OtpService;
use App\Services\Settings\SettingsRegistry;
use App\Services\Settings\SettingsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SuperAdminSystemSettingsTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected User $admin;
    protected User $doctor;
    protected User $medTech;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $this->superAdmin = $this->makeUser('super_admin', 'SuperPass!2026');
        $this->admin      = $this->makeUser('admin', 'AdminPass!2026');
        $this->doctor     = $this->makeUser('doctor', 'DoctorPass!2026');
        $this->medTech    = $this->makeUser('med-tech', 'MedTechPass!2026');
    }

    protected function makeUser(string $roleSlug, string $plainPassword): User
    {
        $uniq = uniqid();
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        $user = User::create([
            'name'        => 'Settings Test ' . strtoupper($roleSlug),
            'email'       => "sysset_{$roleSlug}_{$uniq}@dtcs.test",
            'password'    => Hash::make($plainPassword),
            'employee_id' => 'SS-' . strtoupper(substr(md5($uniq . $roleSlug), 0, 7)),
            'department'  => 'Administration',
            'is_active'   => true,
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    /**
     * Build a complete valid System Settings POST payload with overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'system_title'                          => 'Diagnostics, Treatment & Clinical Services',
            'system_abbreviation'                   => 'DTCS',
            'system_description'                    => 'Hospital Information Management System',
            'system_login_heading'                  => 'Staff Sign In',
            'system_login_subtitle'                 => 'Use your hospital email to continue.',
            'system_session_lock_enabled'           => 1,
            'system_session_lock_minutes'           => 3,
            'system_otp_every_login_enabled'        => 1,
            'security_otp_expires_minutes'          => 3,
            'system_otp_max_attempts'               => 5,
            'system_single_session_enabled'         => 1,
            'system_password_reset_expire_minutes'  => 5,
            'system_timezone'                       => 'Asia/Manila',
            'system_date_format'                    => 'M d, Y',
            'system_time_format'                    => '12h',
            'maintenance_enabled'                   => 0,
            'maintenance_message'                   => 'The hospital system is currently undergoing scheduled maintenance.',
            'maintenance_expected_back'             => null,
            'system_notifications_enabled'          => 1,
            'system_security_alert_notifications'   => 1,
            'system_monitoring_alert_notifications' => 1,
            'confirm_security_change'               => 1,
            'reason'                                => 'Automated verification of DTCS System Settings',
        ], $overrides);
    }

    public function test_system_title_abbreviation_and_login_branding_persist_and_display_across_views(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.system-settings.update'), $this->validPayload([
                'system_title'          => 'St. Jude Regional DTCS Suite',
                'system_abbreviation'   => 'SJDTCS',
                'system_description'    => 'Regional Clinical & Diagnostic Operations Suite',
                'system_login_heading'  => 'Regional Staff Access',
                'system_login_subtitle' => 'Authorized St. Jude medical personnel only.',
                'reason'                => 'Updating hospital branding configuration',
            ]))
            ->assertRedirect()
            ->assertSessionHas('success');

        // Verify sidebar, browser title, and authenticated layout show updated title & abbreviation
        $this->actingAs($this->superAdmin)
            ->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSeeText('SJDTCS - Master')
            ->assertSeeText('St. Jude Regional DTCS Suite');

        // Verify login page reflects updated branding & login header
        auth()->logout();
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('SJDTCS HIMS')
            ->assertSeeText('St. Jude Regional DTCS Suite')
            ->assertSeeText('Regional Clinical & Diagnostic Operations Suite')
            ->assertSeeText('Regional Staff Access')
            ->assertSeeText('Authorized St. Jude medical personnel only.');
    }

    public function test_session_lock_enabled_disabled_and_duration_enforced_server_side(): void
    {
        // Configure lock enabled with 2-minute duration
        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.system-settings.update'), $this->validPayload([
                'system_session_lock_enabled' => 1,
                'system_session_lock_minutes' => 2,
                'reason'                      => 'Setting automatic lock duration to 2 minutes',
            ]))
            ->assertSessionHas('success');

        // Simulate a user whose last activity was 130 seconds ago (> 2 min = 120s) without any JS firing
        $this->actingAs($this->admin)
            ->withSession(['hims_last_activity_ts' => now()->subSeconds(130)->timestamp])
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('session.locked'));

        $this->assertTrue((bool) session('hims_session_locked'));

        // Now disable automatic session lock (with explicit confirmation)
        $this->actingAs($this->superAdmin)
            ->withSession(['hims_session_locked' => false, 'hims_last_activity_ts' => now()->timestamp])
            ->post(route('super-admin.system-settings.update'), $this->validPayload([
                'system_session_lock_enabled' => 0,
                'system_session_lock_minutes' => 2,
                'confirm_security_change'     => 1,
                'reason'                      => 'Temporarily disabling auto lock for kiosk test',
            ]))
            ->assertSessionHas('success');

        // With auto-lock disabled, elapsed inactivity does NOT trigger automatic server-side screen lock
        $this->actingAs($this->admin)
            ->withSession([
                'hims_session_locked'   => false,
                'hims_last_activity_ts' => now()->subMinutes(10)->timestamp,
            ])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-lock-enabled="0"', false);
    }

    public function test_otp_enabled_vs_disabled_login_behavior_preserves_password_auth(): void
    {
        Mail::fake();
        config(['otp.policy' => 'every_login']);

        // 1. Default Enabled -> valid password redirects to OTP verification (not authenticated yet)
        $this->post(route('login'), [
            'email'    => $this->doctor->email,
            'password' => 'DoctorPass!2026',
        ])->assertRedirect(route('otp.verify'));
        $this->assertGuest();

        // 2. Disable OTP on Every Login via System Settings (fresh Super Admin session)
        $this->flushSession();
        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.system-settings.update'), $this->validPayload([
                'system_otp_every_login_enabled' => 0,
                'confirm_security_change'        => 1,
                'reason'                         => 'Bypassing OTP for verified controlled maintenance window',
            ]))
            ->assertSessionHas('success');

        auth()->logout();

        // Wrong password must STILL be rejected when OTP is disabled!
        $this->post(route('login'), [
            'email'    => $this->doctor->email,
            'password' => 'WrongPassword!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Valid password now completes authentication directly without OTP redirect
        $this->post(route('login'), [
            'email'    => $this->doctor->email,
            'password' => 'DoctorPass!2026',
        ])->assertRedirect(route('doctor.dashboard'));
        $this->assertAuthenticatedAs($this->doctor);
    }

    public function test_otp_expiration_and_maximum_attempts_settings_take_effect(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.system-settings.update'), $this->validPayload([
                'security_otp_expires_minutes' => 7,
                'system_otp_max_attempts'      => 2,
                'reason'                       => 'Adjusting OTP lifetime to 7m and max attempts to 2',
            ]))
            ->assertSessionHas('success');

        /** @var OtpService $otpService */
        $otpService = app(OtpService::class);
        $plainOtp   = $otpService->generate($this->doctor, 'login');

        $record = OtpVerification::where('user_id', $this->doctor->id)->latest('id')->firstOrFail();

        // 6-digit OTP & bcrypt hash preserved
        $this->assertMatchesRegularExpression('/^\d{6}$/', $plainOtp);
        $this->assertTrue(Hash::check($plainOtp, $record->otp_hash));

        // Expiration reflects configured 7 minutes (within +/- 15s tolerance)
        $diffMinutes = now()->diffInSeconds($record->expires_at) / 60;
        $this->assertGreaterThan(6.5, $diffMinutes);
        $this->assertLessThanOrEqual(7.2, $diffMinutes);

        // Max attempts = 2: 1st wrong -> invalid, 2nd wrong -> exhausted
        $this->assertEquals('invalid', $otpService->verify($this->doctor, '000000'));
        $this->assertEquals('exhausted', $otpService->verify($this->doctor, '999999'));
        $this->assertTrue($record->fresh()->isExhausted());
    }

    public function test_single_session_enabled_vs_disabled_enforcement(): void
    {
        // Enable single session (default)
        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.system-settings.update'), $this->validPayload([
                'system_single_session_enabled' => 1,
                'reason'                        => 'Confirming single session enforcement active',
            ]))
            ->assertSessionHas('success');

        // User has another active_session_id -> middleware logs out mismatched session
        $this->doctor->update(['active_session_id' => 'different-device-session-id']);
        $this->actingAs($this->doctor)
            ->get(route('doctor.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('session_replaced', true);

        // Now disable single session
        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.system-settings.update'), $this->validPayload([
                'system_single_session_enabled' => 0,
                'confirm_security_change'       => 1,
                'reason'                        => 'Allowing concurrent workstation sessions',
            ]))
            ->assertSessionHas('success');

        // Mismatched active_session_id is now allowed without kickout
        $this->doctor->update(['active_session_id' => 'different-device-session-id-2']);
        $this->actingAs($this->doctor)
            ->get(route('doctor.dashboard'))
            ->assertOk();
    }

    public function test_password_reset_expiration_and_reset_to_defaults_and_persistence_across_restart(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.system-settings.update'), $this->validPayload([
                'system_title'                         => 'Persistent Hospital System',
                'system_password_reset_expire_minutes' => 12,
                'system_timezone'                      => 'Asia/Singapore',
                'system_date_format'                   => 'Y-m-d',
                'system_time_format'                   => '24h',
                'reason'                               => 'Testing password reset expiry & persistence',
            ]))
            ->assertSessionHas('success');

        $this->assertEquals(12, config('auth.passwords.users.expire'));

        // Audit log records previous value, new value, user, and timestamp
        $audit = ActivityLog::where('action', 'Setting Updated')
            ->where('user_id', $this->superAdmin->id)
            ->where('description', 'like', '%system.password_reset_expire_minutes%')
            ->latest('id')
            ->firstOrFail();

        $this->assertEquals(['system.password_reset_expire_minutes' => 12], $audit->new_value);
        $this->assertNotNull($audit->logged_at);

        // Simulate logout + full cache flush + fresh SettingsService instance (application restart)
        auth()->logout();
        Cache::flush();
        $freshSettings = new SettingsService();
        $this->assertEquals('Persistent Hospital System', $freshSettings->get('system.title'));
        $this->assertEquals(12, $freshSettings->get('system.password_reset_expire_minutes'));
        $this->assertEquals('Asia/Singapore', $freshSettings->get('system.timezone'));
        $this->assertEquals('24h', $freshSettings->get('system.time_format'));

        // Reset to Defaults restores registry defaults and logs audit entries
        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.system-settings.reset'), [
                'confirm_reset' => 1,
                'reason'        => 'Restoring baseline hospital defaults after test',
            ])
            ->assertRedirect(route('super-admin.system-settings.index'))
            ->assertSessionHas('success');

        Cache::flush();
        $afterReset = new SettingsService();
        $this->assertEquals(SettingsRegistry::getDefault('system.title'), $afterReset->get('system.title'));
        $this->assertEquals(3, $afterReset->get('system.session_lock_minutes'));
        $this->assertEquals(5, $afterReset->get('system.password_reset_expire_minutes'));
        $this->assertEquals('Asia/Manila', $afterReset->get('system.timezone'));
        $this->assertTrue((bool) $afterReset->get('system.otp_every_login_enabled'));
    }

    public function test_unauthorized_users_cannot_view_modify_or_reset_system_settings(): void
    {
        // Guest redirected to login
        $this->get(route('super-admin.system-settings.index'))->assertRedirect(route('login'));
        $this->post(route('super-admin.system-settings.update'), $this->validPayload())->assertRedirect(route('login'));

        // Admin, Doctor, and Med-Tech blocked with 403
        foreach ([$this->admin, $this->doctor, $this->medTech] as $unauth) {
            $this->actingAs($unauth)->get(route('super-admin.system-settings.index'))->assertStatus(403);
            $this->actingAs($unauth)->post(route('super-admin.system-settings.update'), $this->validPayload())->assertStatus(403);
            $this->actingAs($unauth)->post(route('super-admin.system-settings.reset'), [
                'confirm_reset' => 1,
                'reason'        => 'Unauthorized reset attempt',
            ])->assertStatus(403);
        }
    }
}
