<?php

namespace Tests\Feature;

use App\Events\SessionReplaced;
use App\Mail\OtpNotificationMail;
use App\Models\ActivityLog;
use App\Models\OtpVerification;
use App\Models\Patient;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\OtpService;
use App\Services\Settings\SettingsRegistry;
use App\Services\Settings\SettingsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class OtpSecurityRemediationTest extends TestCase
{
    use DatabaseTransactions;

    private OtpService $otpService;
    private SettingsService $settingsService;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->otpService      = app(OtpService::class);
        $this->settingsService = app(SettingsService::class);
        $this->settingsService->flushCache();
        Mail::fake();
    }

    private function makeUser(string $roleSlug, string $plainPassword = 'SecurePass!2026'): User
    {
        $dashboards = [
            'super_admin'    => 'super-admin.dashboard',
            'admin'          => 'admin.dashboard',
            'doctor'         => 'doctor.dashboard',
            'med-tech'       => 'lab.dashboard',
            'radiology'      => 'radiology.dashboard',
            'pharmacist'     => 'pharmacy.dashboard',
            'dietitian'      => 'diet.dashboard',
            'or-coordinator' => 'surgery.dashboard',
            'or-staff'       => 'surgery.dashboard',
            'patient'        => 'patient.dashboard',
        ];

        $role = Role::firstOrCreate(
            ['slug' => $roleSlug],
            [
                'name'            => ucwords(str_replace(['_', '-'], ' ', $roleSlug)),
                'slug'            => $roleSlug,
                'dashboard_route' => $dashboards[$roleSlug] ?? 'dashboard',
            ]
        );

        $uniq = str_replace('.', '', uniqid('', true));
        $user = User::create([
            'name'        => 'OTP Rem ' . strtoupper($roleSlug),
            'email'       => "otprem_{$roleSlug}_{$uniq}@dtcs.test",
            'password'    => Hash::make($plainPassword),
            'employee_id' => 'OR-' . substr($uniq, -7),
            'department'  => 'Clinical Operations',
            'is_active'   => true,
        ]);

        $user->roles()->attach($role->id);

        if ($roleSlug === 'patient') {
            $patient = Patient::create([
                'patient_no'    => 'PAT-OTP-' . substr($uniq, -5),
                'first_name'    => 'Portal',
                'last_name'     => 'Member',
                'date_of_birth' => '1992-03-10',
                'gender'        => 'Female',
                'patient_type'  => 'Outpatient',
            ]);
            $user->update(['patient_id' => $patient->id]);
        }

        return $user->fresh();
    }

    private function extractOtpFromSentMail(): string
    {
        $sent = null;
        Mail::assertSent(OtpNotificationMail::class, function ($mail) use (&$sent) {
            $sent = $mail;
            return true;
        });

        $ref = new \ReflectionProperty($sent, 'otpCode');
        $ref->setAccessible(true);

        return (string) $ref->getValue($sent);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. AUTHORITATIVE POLICY PRECEDENCE & FAIL-CLOSED
    // ─────────────────────────────────────────────────────────────────────────

    public function test_super_admin_database_setting_takes_precedence_over_env_disabled_fallback(): void
    {
        $superAdmin = $this->makeUser('super_admin');
        $doctor     = $this->makeUser('doctor');

        // Environment fallback is valid 'disabled', but Super Admin explicitly enables OTP in DB
        config(['otp.policy' => 'disabled']);
        $this->settingsService->set(
            'system.otp_every_login_enabled',
            true,
            SettingsRegistry::SCOPE_SUPER_ADMIN,
            $superAdmin->id,
            'Enabling OTP as authoritative security policy'
        );

        $resolved = $this->otpService->resolveLoginPolicy();
        $this->assertSame('every_login', $resolved['policy']);
        $this->assertSame('database', $resolved['source']);

        // Login MUST require OTP despite OTP_LOGIN_POLICY=disabled
        $res = $this->post(route('login'), [
            'email'    => $doctor->email,
            'password' => 'SecurePass!2026',
        ]);

        $res->assertRedirect(route('otp.verify'));
        $this->assertGuest();
        Mail::assertSent(OtpNotificationMail::class);
    }

    public function test_super_admin_disable_and_reenable_otp_controls_next_login_and_logs_warning_on_downgrade(): void
    {
        $superAdmin = $this->makeUser('super_admin');
        $doctor     = $this->makeUser('doctor');
        config(['otp.policy' => 'every_login']);

        // Ensure initial DB state is enabled
        $this->settingsService->set(
            'system.otp_every_login_enabled',
            true,
            SettingsRegistry::SCOPE_SUPER_ADMIN,
            $superAdmin->id,
            'Baseline OTP enabled'
        );

        // Disable OTP via Super Admin setting -> downgrade must log SEVERITY_WARNING
        $this->settingsService->set(
            'system.otp_every_login_enabled',
            false,
            SettingsRegistry::SCOPE_SUPER_ADMIN,
            $superAdmin->id,
            'Controlled maintenance window'
        );

        $downgradeLog = ActivityLog::where('action', 'Setting Updated')
            ->where('user_id', $superAdmin->id)
            ->where('description', 'like', '%system.otp_every_login_enabled%')
            ->latest('id')
            ->first();
        $this->assertNotNull($downgradeLog);
        $this->assertSame(ActivityLog::SEVERITY_WARNING, $downgradeLog->severity);

        // Wrong password still rejected when OTP disabled
        $this->post(route('login'), [
            'email'    => $doctor->email,
            'password' => 'WrongPass!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Valid password authenticates directly with accurate audit description
        $this->post(route('login'), [
            'email'    => $doctor->email,
            'password' => 'SecurePass!2026',
        ])->assertRedirect(route('doctor.dashboard'));
        $this->assertAuthenticatedAs($doctor);

        $loginLog = ActivityLog::where('user_id', $doctor->id)->where('action', 'Login')->latest('id')->first();
        $this->assertNotNull($loginLog);
        $this->assertStringContainsString('OTP disabled via Super Admin System Settings', (string) $loginLog->description);

        // Logout & re-enable OTP -> next login MUST require OTP again
        $this->post(route('logout'));
        $this->assertGuest();

        $this->settingsService->set(
            'system.otp_every_login_enabled',
            true,
            SettingsRegistry::SCOPE_SUPER_ADMIN,
            $superAdmin->id,
            'Re-enabling mandatory OTP verification'
        );

        $this->post(route('login'), [
            'email'    => $doctor->email,
            'password' => 'SecurePass!2026',
        ])->assertRedirect(route('otp.verify'));
        $this->assertGuest();
    }

    public function test_env_fallback_is_used_when_no_database_override_exists(): void
    {
        $doctor = $this->makeUser('doctor');
        SystemSetting::where('setting_key', 'system.otp_every_login_enabled')->delete();
        $this->settingsService->flushCache();

        config(['otp.policy' => 'disabled']);
        $resolved = $this->otpService->resolveLoginPolicy();
        $this->assertSame('disabled', $resolved['policy']);
        $this->assertSame('environment', $resolved['source']);

        $this->post(route('login'), [
            'email'    => $doctor->email,
            'password' => 'SecurePass!2026',
        ])->assertRedirect(route('doctor.dashboard'));
        $this->assertAuthenticatedAs($doctor);
    }

    public function test_invalid_environment_policy_fails_closed_under_both_db_states_and_warns_super_admin(): void
    {
        $superAdmin = $this->makeUser('super_admin');
        $doctor     = $this->makeUser('doctor');

        config(['otp.policy' => 'corrupted_policy']);

        foreach ([true, false] as $dbEnabled) {
            $this->settingsService->set(
                'system.otp_every_login_enabled',
                $dbEnabled,
                SettingsRegistry::SCOPE_SUPER_ADMIN,
                $superAdmin->id,
                'Testing fail-closed under DB=' . ($dbEnabled ? 'true' : 'false')
            );

            $res = $this->post(route('login'), [
                'email'    => $doctor->email,
                'password' => 'SecurePass!2026',
            ]);

            $res->assertSessionHasErrors(['email' => 'The login verification policy is not configured correctly.']);
            $this->assertGuest();
        }

        // Super Admin System Settings page displays warning for invalid environment configuration
        $this->actingAs($superAdmin)
            ->get(route('super-admin.system-settings.index'))
            ->assertOk()
            ->assertSee('Invalid Environment Configuration')
            ->assertSee('corrupted_policy');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. RESEND COOLDOWN, INVALIDATION, RATE LIMIT, EMAIL FAILURE & REMAINING TIME
    // ─────────────────────────────────────────────────────────────────────────

    public function test_resend_works_after_cooldown_invalidates_old_otp_and_enforces_five_send_limit(): void
    {
        $doctor = $this->makeUser('doctor');
        config(['otp.policy' => 'every_login']);

        // 1. Initial OTP
        $oldOtp = $this->otpService->generate($doctor);
        $this->assertFalse($this->otpService->canResend($doctor));
        $this->assertGreaterThan(0, $this->otpService->resendCooldownRemaining($doctor));
        $this->assertLessThanOrEqual(60, $this->otpService->resendCooldownRemaining($doctor));

        // 2. Backdate last_sent_at by 61 seconds -> resend MUST now be allowed (verifies C-2 fix!)
        OtpVerification::where('user_id', $doctor->id)->update([
            'last_sent_at' => now()->subSeconds(61),
        ]);

        $this->assertTrue($this->otpService->canResend($doctor));
        $this->assertSame(0, $this->otpService->resendCooldownRemaining($doctor));

        $resendRes = $this->withSession(['otp_pending_user_id' => $doctor->id])
            ->post(route('otp.resend'));
        $resendRes->assertRedirect(route('otp.verify'))
            ->assertSessionHas('resend_success');

        $newOtp = $this->extractOtpFromSentMail();
        $this->assertNotSame($oldOtp, $newOtp);

        // Old OTP MUST fail verification; new OTP MUST succeed
        $this->assertSame('invalid', $this->otpService->verify($doctor, $oldOtp));
        $this->assertSame('verified', $this->otpService->verify($doctor, $newOtp));

        // 3. Exhaust remaining send quota (we already have 2 records; create 3 more = 5 in 15 min)
        for ($i = 0; $i < 3; $i++) {
            $this->otpService->generate($doctor);
        }
        OtpVerification::where('user_id', $doctor->id)->update(['last_sent_at' => now()->subSeconds(65)]);

        $this->assertTrue($this->otpService->isRateLimited($doctor));

        $blockedResend = $this->withSession(['otp_pending_user_id' => $doctor->id])
            ->post(route('otp.resend'));
        $blockedResend->assertRedirect(route('otp.verify'))
            ->assertSessionHas('resend_error');
    }

    public function test_email_delivery_failure_discards_otp_record_and_does_not_consume_quota(): void
    {
        $doctor = $this->makeUser('doctor');
        config(['otp.policy' => 'every_login']);

        // Force Mail::to()->send() to throw SMTP error
        Mail::shouldReceive('to')
            ->once()
            ->with($doctor->email)
            ->andThrow(new \RuntimeException('Simulated SMTP connection refused'));

        $res = $this->post(route('login'), [
            'email'    => $doctor->email,
            'password' => 'SecurePass!2026',
        ]);

        $res->assertSessionHasErrors(['email' => 'Failed to send verification code. Please try again.']);
        $this->assertGuest();

        // Undelivered OTP MUST be discarded — 0 rows in otp_verifications, quota untouched
        $this->assertSame(0, OtpVerification::where('user_id', $doctor->id)->count());
        $this->assertFalse($this->otpService->isRateLimited($doctor));
    }

    public function test_atomic_verification_prevents_replay_enforces_five_attempts_and_shows_actual_remaining_seconds(): void
    {
        $doctor = $this->makeUser('doctor');
        config(['otp.policy' => 'every_login']);

        $plainOtp = $this->otpService->generate($doctor);

        // Backdate expires_at to 75 seconds from now and check otp.verify displays actual remaining seconds (~75, not 180)
        OtpVerification::where('user_id', $doctor->id)->update([
            'expires_at' => now()->addSeconds(75),
        ]);

        $viewRes = $this->withSession(['otp_pending_user_id' => $doctor->id])
            ->get(route('otp.verify'));
        $viewRes->assertOk();
        $remaining = $this->otpService->remainingExpirySeconds($doctor);
        $this->assertGreaterThanOrEqual(70, $remaining);
        $this->assertLessThanOrEqual(76, $remaining);
        $viewRes->assertSee('data-remaining-seconds="', false);

        // Replay check: 1st verify succeeds, immediate 2nd verify with same OTP fails ('not_found')
        $this->assertSame('verified', $this->otpService->verify($doctor, $plainOtp));
        $this->assertSame('not_found', $this->otpService->verify($doctor, $plainOtp));

        // Strict 5-attempt cap: 4 invalid, 5th returns exhausted and expires OTP so even correct code fails after
        $plainOtp2 = $this->otpService->generate($doctor);
        $wrongCode = $plainOtp2 === '000000' ? '999999' : '000000';
        for ($i = 1; $i <= 4; $i++) {
            $this->assertSame('invalid', $this->otpService->verify($doctor, $wrongCode));
        }
        $this->assertSame('exhausted', $this->otpService->verify($doctor, $wrongCode));
        // Even supplying the exact valid OTP on attempt 6 must NOT authenticate
        $this->assertNotSame('verified', $this->otpService->verify($doctor, $plainOtp2));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. PUBLIC REGISTRATION DISABLED & ADMIN WORKFLOWS PRESERVED
    // ─────────────────────────────────────────────────────────────────────────

    public function test_public_self_registration_is_disabled_and_admin_onboarding_workflows_remain_functional(): void
    {
        $initialCount = User::count();

        $this->get('/register')->assertStatus(403);
        $this->post('/register', [
            'name'                  => 'Rogue Visitor',
            'email'                 => 'rogue_' . uniqid() . '@external.test',
            'password'              => 'RoguePass!2026',
            'password_confirmation' => 'RoguePass!2026',
        ])->assertStatus(403);

        $this->assertGuest();
        $this->assertSame($initialCount, User::count());

        // Verify Admin onboarding & Patient Portal Linking routes remain accessible
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->get(route('admin.staff.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.doctors.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.patients.intake'))->assertOk();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. SESSION & TOKEN SECURITY (HIDDEN TOKEN, REMEMBER-ME, SESSION DESTROY)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_login_token_is_hidden_pending_session_regenerates_and_remember_me_cannot_bypass_otp(): void
    {
        $doctor = $this->makeUser('doctor');
        config(['otp.policy' => 'every_login']);
        $doctor->update(['login_token' => encrypt('secret-token-value')]);

        $this->assertArrayNotHasKey('login_token', $doctor->fresh()->toArray());

        // Start session before login to capture pre-auth session ID
        $this->get(route('login'))->assertOk();
        $preLoginSessionId = Session::getId();

        $res = $this->post(route('login'), [
            'email'    => $doctor->email,
            'password' => 'SecurePass!2026',
            'remember' => '1',
        ]);

        $res->assertRedirect(route('otp.verify'));
        $this->assertGuest();
        $this->assertNotSame($preLoginSessionId, Session::getId(), 'Session ID must regenerate on entering pending OTP state.');

        // No Laravel remember-me recaller cookie issued
        $recallerName = Auth::guard('web')->getRecallerName();
        $res->assertCookieMissing($recallerName);

        // Pending OTP session cannot access auth.php protected endpoints
        $this->withSession(['otp_pending_user_id' => $doctor->id])
            ->get(route('password.confirm'))
            ->assertRedirect(route('login'));

        // Remember-me recaller authentication is rejected when OTP is required
        $doctor->update(['remember_token' => 'stale-remember-token']);
        $this->actingAs($doctor);

        $guard = Auth::guard('web');
        $prop  = new \ReflectionProperty($guard, 'viaRemember');
        $prop->setAccessible(true);
        $prop->setValue($guard, true);
        $this->assertTrue($guard->viaRemember(), 'viaRemember flag not set on guard');

        $req = \Illuminate\Http\Request::create('/doctor/dashboard', 'GET');
        $store = app('session.store');
        $store->forget('otp_pending_user_id');
        $req->setLaravelSession($store);

        $mwResponse = (new \App\Http\Middleware\EnsureOtpVerified())->handle($req, fn () => response('OK'));
        $this->assertTrue($mwResponse->isRedirection(), 'middleware did not redirect; status=' . $mwResponse->getStatusCode());
        $this->assertStringContainsString('/login', (string) $mwResponse->headers->get('Location'));
        $this->assertNull($doctor->fresh()->remember_token);
    }

    public function test_session_replacement_immediately_destroys_previous_server_side_session(): void
    {
        Event::fake([SessionReplaced::class]);
        $doctor = $this->makeUser('doctor');
        config(['otp.policy' => 'every_login']);

        // Seed a simulated previous session in the configured session handler
        $oldSessionId = 'prev_session_' . str_replace('.', '', uniqid('', true));
        $handler      = Session::getHandler();
        $handler->write($oldSessionId, serialize(['_token' => 'old', 'login_web' => $doctor->id]));
        $this->assertNotSame('', (string) $handler->read($oldSessionId));

        $doctor->setActiveSession($oldSessionId);

        // Complete OTP verification in a fresh session
        $plainOtp = $this->otpService->generate($doctor);
        $this->withSession(['otp_pending_user_id' => $doctor->id])
            ->post(route('otp.verify.submit'), ['otp' => $plainOtp])
            ->assertRedirect(route('doctor.dashboard'));

        $this->assertAuthenticatedAs($doctor);
        $newSessionId = Session::getId();
        $this->assertNotSame($oldSessionId, $newSessionId);
        $this->assertSame($newSessionId, $doctor->fresh()->active_session_id);

        // Previous session entry must be immediately destroyed in the session handler
        $this->assertSame('', (string) $handler->read($oldSessionId));
        Event::assertDispatched(SessionReplaced::class);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 5. ALL ACTIVE DTCS ROLES COMPLETE OTP LOGIN TO THEIR ASSIGNED DASHBOARD
    // ─────────────────────────────────────────────────────────────────────────

    public function test_all_active_dtcs_roles_complete_otp_login_and_reach_assigned_dashboard(): void
    {
        config(['otp.policy' => 'every_login']);

        $roleDashboardMap = [
            'super_admin'    => 'super-admin.dashboard',
            'admin'          => 'admin.dashboard',
            'doctor'         => 'doctor.dashboard',
            'med-tech'       => 'lab.dashboard',
            'radiology'      => 'radiology.dashboard',
            'pharmacist'     => 'pharmacy.dashboard',
            'dietitian'      => 'diet.dashboard',
            'or-coordinator' => 'surgery.dashboard',
            'or-staff'       => 'surgery.dashboard',
            'patient'        => 'patient.dashboard',
        ];

        foreach ($roleDashboardMap as $roleSlug => $expectedRoute) {
            Mail::fake();
            Auth::logout();
            $this->flushSession();

            $user = $this->makeUser($roleSlug);

            $loginRes = $this->post(route('login'), [
                'email'    => $user->email,
                'password' => 'SecurePass!2026',
            ]);
            $loginRes->assertRedirect(route('otp.verify'));
            $this->assertGuest();

            $otp = $this->extractOtpFromSentMail();

            $verifyRes = $this->withSession(['otp_pending_user_id' => $user->id])
                ->post(route('otp.verify.submit'), ['otp' => $otp]);

            $verifyRes->assertRedirect(route($expectedRoute));
            $this->assertAuthenticatedAs($user);
        }
    }
}
