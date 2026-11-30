<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\OtpVerification;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * DTCS HIMS – Complete Logout, Total Session Termination & Back/Forward Protection Test Suite
 *
 * Verifies scenarios LOG-01 through LOG-14 as specified in the DTCS HIMS Security Requirements:
 * - Total server-side session termination on logout
 * - Clearing of active_session_id, remember_token, login_token, and session keys
 * - Invalidation of pending OTP states and /otp/verify redirect to login
 * - Back button protection (single and multiple clicks)
 * - Forward button protection (single and multiple clicks)
 * - Invalidation of reused old session identifiers
 * - Preservation of fresh login, OTP, single-session, screen-lock, and RBAC across all 10 roles
 */
class SecureLogoutBackHistoryTest extends TestCase
{
    use DatabaseTransactions;

    private User $adminUser;
    private Role $adminRole;
    private OtpService $otpService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            [
                'name'            => 'System Administrator',
                'slug'            => 'admin',
                'dashboard_route' => 'admin.dashboard',
            ]
        );

        $this->adminUser = User::create([
            'name'        => 'Security Test Admin',
            'email'       => 'sec_admin_' . uniqid() . '@dtcs.test',
            'password'    => 'SecPass12345!',
            'is_active'   => true,
            'employee_id' => 'SEC-' . rand(10000, 99999),
        ]);

        $this->adminUser->roles()->attach($this->adminRole);
        $this->otpService = app(OtpService::class);
        Mail::fake();
    }

    /**
     * Helper to assert strict anti-caching HTTP headers are present on a response.
     */
    private function assertAntiCacheHeaders($response): void
    {
        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertNotNull($cacheControl, 'Expected Cache-Control header to be present');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);

        $pragma = $response->headers->get('Pragma');
        $this->assertEquals('no-cache', $pragma);

        $expires = $response->headers->get('Expires');
        $this->assertTrue($expires === '0' || $expires === 'Fri, 01 Jan 1990 00:00:00 GMT');
    }

    /**
     * LOG-01: Normal logout -> Entire current authentication session terminated.
     */
    public function test_log_01_normal_logout_terminates_entire_current_session(): void
    {
        $this->adminUser->setActiveSession('active_session_' . uniqid());
        $this->adminUser->update([
            'remember_token' => 'remember_token_test',
            'login_token'    => 'login_token_test',
        ]);

        // Generate a pending OTP record to verify it gets invalidated on logout
        $this->otpService->generate($this->adminUser);

        $response = $this->actingAs($this->adminUser)
            ->withSession([
                'otp_pending_user_id'  => $this->adminUser->id,
                'hims_session_locked'  => false,
                'hims_last_request_at' => now()->timestamp,
            ])
            ->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertAntiCacheHeaders($response);

        // Verify user database state cleared
        $fresh = $this->adminUser->fresh();
        $this->assertNull($fresh->active_session_id);
        $this->assertNull($fresh->remember_token);
        $this->assertNull($fresh->login_token);

        // Verify pending OTP invalidated
        $pendingOtp = OtpVerification::where('user_id', $this->adminUser->id)
            ->where('purpose', 'login')
            ->whereNull('verified_at')
            ->latest()
            ->first();
        $this->assertTrue($pendingOtp->isExpired());

        // Verify audit log
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->adminUser->id,
            'action'  => 'Logout',
            'result'  => ActivityLog::RESULT_SUCCESS,
        ]);
    }

    /**
     * LOG-02: Back once -> Previous protected page inaccessible.
     */
    public function test_log_02_back_once_previous_protected_page_inaccessible(): void
    {
        // 1. Authenticated visit
        $authResponse = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));
        $authResponse->assertOk();
        $this->assertAntiCacheHeaders($authResponse);

        // 2. Perform logout
        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();

        // 3. User clicks Back arrow to return to dashboard
        $backResponse = $this->get(route('admin.dashboard'));
        $backResponse->assertRedirect(route('login'));
        $this->assertAntiCacheHeaders($backResponse);
    }

    /**
     * LOG-03: Back multiple times -> No previous protected page accessible.
     */
    public function test_log_03_back_multiple_times_no_previous_protected_page_accessible(): void
    {
        // Simulate visits while authenticated
        $this->actingAs($this->adminUser)->get(route('admin.dashboard'));
        $this->actingAs($this->adminUser)->get(route('profile.edit'));
        $this->actingAs($this->adminUser)->get(route('admin.roles.index'));

        // Perform logout
        $this->post(route('logout'));
        $this->assertGuest();

        // Simulate stepping backward through history multiple times
        $historyRoutes = [
            route('admin.roles.index'),
            route('profile.edit'),
            route('admin.dashboard'),
            route('otp.verify'),
        ];

        foreach ($historyRoutes as $routeUrl) {
            $response = $this->get($routeUrl);
            $response->assertRedirect(route('login'));
            $this->assertAntiCacheHeaders($response);
        }

        // Verify BFCache guard is rendered in layouts
        $freshAuthResponse = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));
        $html = $freshAuthResponse->getContent();
        $this->assertStringContainsString('pageshow', $html);
        $this->assertStringContainsString('event.persisted', $html);
        $this->assertStringContainsString('window.location.reload()', $html);
    }

    /**
     * LOG-04: Forward multiple times -> No previous authenticated session restored.
     */
    public function test_log_04_forward_multiple_times_no_previous_authenticated_session_restored(): void
    {
        $this->actingAs($this->adminUser);
        $this->post(route('logout'));
        $this->assertGuest();

        // Simulate stepping forward through history multiple times
        $forwardRoutes = [
            route('admin.dashboard'),
            route('profile.edit'),
            route('dashboard'),
        ];

        foreach ($forwardRoutes as $routeUrl) {
            $response = $this->get($routeUrl);
            $response->assertRedirect(route('login'));
            $this->assertAntiCacheHeaders($response);
        }

        $this->assertGuest();
    }

    /**
     * LOG-05: Return to OTP page -> Redirect to login.
     */
    public function test_log_05_return_to_otp_page_redirects_to_login(): void
    {
        // User logged out
        $this->actingAs($this->adminUser)->post(route('logout'));
        $this->assertGuest();

        // Attempt to return to OTP verify page via Back button
        $response = $this->get(route('otp.verify'));
        $response->assertRedirect(route('login'));
        $this->assertAntiCacheHeaders($response);
    }

    /**
     * LOG-06: Direct OTP URL access -> Redirect to login.
     */
    public function test_log_06_direct_otp_url_access_redirects_to_login(): void
    {
        $this->assertGuest();

        $response = $this->get(route('otp.verify'));
        $response->assertRedirect(route('login'));
        $this->assertAntiCacheHeaders($response);
    }

    /**
     * LOG-07: Direct dashboard URL access -> Redirect to login.
     */
    public function test_log_07_direct_dashboard_url_access_redirects_to_login(): void
    {
        $this->assertGuest();

        $dashboards = [
            route('admin.dashboard'),
            route('doctor.dashboard'),
            route('super-admin.dashboard'),
            route('dashboard'),
        ];

        foreach ($dashboards as $url) {
            $response = $this->get($url);
            $response->assertRedirect(route('login'));
            $this->assertAntiCacheHeaders($response);
        }
    }

    /**
     * LOG-08: Refresh old protected page -> Redirect to login.
     */
    public function test_log_08_refresh_old_protected_page_redirects_to_login(): void
    {
        $this->actingAs($this->adminUser);
        $this->post(route('logout'));
        $this->assertGuest();

        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
        $this->assertAntiCacheHeaders($response);
    }

    /**
     * LOG-09: Reuse old session identifier -> Authentication rejected.
     */
    public function test_log_09_reuse_old_session_identifier_authentication_rejected(): void
    {
        $oldSessionId = 'stale_session_token_' . uniqid();
        $this->adminUser->setActiveSession($oldSessionId);

        // Perform logout
        $this->actingAs($this->adminUser)->post(route('logout'));
        $this->assertGuest();

        // Attempt to access protected dashboard using old session ID
        $response = $this->withSession(['_token' => 'dummy', 'id' => $oldSessionId])
            ->get(route('admin.dashboard'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * LOG-10: New login -> Fresh authentication works.
     */
    public function test_log_10_new_login_fresh_authentication_works(): void
    {
        // 1. Logout existing session
        $this->actingAs($this->adminUser)->post(route('logout'));
        $this->assertGuest();

        // 2. Establish fresh authenticated session
        $freshResponse = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));
        $freshResponse->assertOk();
        $this->assertAuthenticatedAs($this->adminUser);
        $this->assertAntiCacheHeaders($freshResponse);
    }

    /**
     * LOG-11: OTP verification -> Normal OTP workflow works.
     */
    public function test_log_11_otp_verification_normal_workflow_works(): void
    {
        // 1. Submit valid credentials
        $loginResponse = $this->post(route('login'), [
            'email'    => $this->adminUser->email,
            'password' => 'SecPass12345!',
        ]);

        $loginResponse->assertRedirect(route('otp.verify'));
        $this->assertGuest();
        $loginResponse->assertSessionHas('otp_pending_user_id', $this->adminUser->id);

        // 2. Verify OTP form receives anti-cache headers
        $otpFormResponse = $this->withSession(['otp_pending_user_id' => $this->adminUser->id])
            ->get(route('otp.verify'));
        $otpFormResponse->assertOk();
        $this->assertAntiCacheHeaders($otpFormResponse);

        // 3. Extract the plaintext OTP from the dispatched notification email
        $sentMail = null;
        Mail::assertSent(\App\Mail\OtpNotificationMail::class, function ($mail) use (&$sentMail) {
            $sentMail = $mail;
            return true;
        });
        $ref = new \ReflectionProperty($sentMail, 'otpCode');
        $ref->setAccessible(true);
        $plainOtp = $ref->getValue($sentMail);

        // 4. Complete OTP verification
        $verifyResponse = $this->withSession(['otp_pending_user_id' => $this->adminUser->id])
            ->post(route('otp.verify.submit'), ['otp' => $plainOtp]);

        $verifyResponse->assertRedirect();
        $this->assertAuthenticatedAs($this->adminUser);
    }

    /**
     * LOG-12: Single-session enforcement -> Existing protection works.
     */
    public function test_log_12_single_session_enforcement_remains_functional(): void
    {
        $this->adminUser->setActiveSession('session_active_primary');

        // Request with secondary/mismatched session ID
        $response = $this->actingAs($this->adminUser)
            ->withSession(['_token' => 'dummy', 'id' => 'session_mismatched_secondary'])
            ->get(route('admin.dashboard'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * LOG-13: Screen lock -> Existing functionality works.
     */
    public function test_log_13_screen_lock_behavior_remains_functional(): void
    {
        $lockResponse = $this->actingAs($this->adminUser)
            ->postJson(route('session.lock'));
        $lockResponse->assertOk()->assertJson(['success' => true]);

        // Access while locked redirects to session.locked
        $blockedResponse = $this->actingAs($this->adminUser)
            ->withSession(['hims_session_locked' => true])
            ->get(route('admin.dashboard'));
        $blockedResponse->assertRedirect(route('session.locked'));

        // Unlock with password restores access
        $unlockResponse = $this->actingAs($this->adminUser)
            ->withSession(['hims_session_locked' => true])
            ->postJson(route('session.unlock'), ['password' => 'SecPass12345!']);
        $unlockResponse->assertOk()->assertJson(['success' => true]);
    }

    /**
     * LOG-14: All DTCS roles -> Logout protection applies consistently across all 10 roles.
     */
    public function test_log_14_all_dtcs_roles_logout_protection_applies_consistently(): void
    {
        $rolesToTest = [
            'super_admin'    => 'super-admin.dashboard',
            'admin'          => 'admin.dashboard',
            'doctor'         => 'doctor.dashboard',
            'med-tech'       => 'lab.dashboard',
            'rad-tech'       => 'radiology.dashboard',
            'radiologist'    => 'radiology.dashboard',
            'pharmacist'     => 'pharmacy.dashboard',
            'dietitian'      => 'diet.dashboard',
            'or-coordinator' => 'surgery.dashboard',
            'patient'        => 'patient.dashboard',
        ];

        foreach ($rolesToTest as $roleSlug => $routeName) {
            Auth::logout();

            // 1. Unauthenticated access must redirect to login with anti-cache headers
            $unauthResponse = $this->get(route($routeName));
            $unauthResponse->assertRedirect(route('login'));
            $this->assertAntiCacheHeaders($unauthResponse);

            // 2. Authenticated role access must receive anti-cache headers
            $role = Role::firstOrCreate(
                ['slug' => $roleSlug],
                ['name' => ucfirst($roleSlug), 'slug' => $roleSlug, 'dashboard_route' => $routeName]
            );

            $user = User::create([
                'name'        => "User {$roleSlug}",
                'email'       => "role_{$roleSlug}_" . uniqid() . '@dtcs.test',
                'password'    => 'Pass123!',
                'is_active'   => true,
                'employee_id' => 'EMP-' . rand(10000, 99999),
            ]);
            $user->roles()->attach($role);

            if ($roleSlug === 'patient') {
                $patient = Patient::create([
                    'patient_no'    => 'PAT-' . rand(10000, 99999),
                    'first_name'    => 'Portal',
                    'last_name'     => 'Patient',
                    'date_of_birth' => '1995-05-15',
                    'gender'        => 'Male',
                    'status'        => 'Active',
                ]);
                $user->update(['patient_id' => $patient->id]);
            }

            $authResponse = $this->actingAs($user)->get(route($routeName));
            $this->assertTrue(
                $authResponse->isOk() || $authResponse->isRedirect(),
                "Role {$roleSlug} on route {$routeName} should respond OK or Redirect"
            );
            $this->assertAntiCacheHeaders($authResponse);

            // 3. Logout as that role terminates session
            $roleLogout = $this->actingAs($user)->post(route('logout'));
            $roleLogout->assertRedirect(route('login'));
            $this->assertGuest();
            $this->assertNull($user->fresh()->active_session_id);

            // 4. Back button navigation to the role dashboard after logout redirects to login
            $backResponse = $this->get(route($routeName));
            $backResponse->assertRedirect(route('login'));
            $this->assertAntiCacheHeaders($backResponse);

            Auth::logout();
        }
    }

    /**
     * LOG-15: Public assets retain cacheability (e.g. branding logo has public caching, not no-store).
     */
    public function test_log_15_public_asset_preserves_public_caching(): void
    {
        $response = $this->get(route('branding.logo'));
        $response->assertOk();

        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertNotNull($cacheControl);
        $this->assertStringContainsString('public', $cacheControl);
        $this->assertStringNotContainsString('no-store', $cacheControl);
        $this->assertStringNotContainsString('no-cache', $cacheControl);
    }

    /**
     * LOG-16: Frontend views contain client-side security and UI preference preservation logic.
     */
    public function test_log_16_frontend_views_contain_storage_cleanup_and_bfcache_guards(): void
    {
        // 1. Login view contains BFCache and storage clearing logic preserving hims_theme and sidebar_collapsed
        $loginResponse = $this->get(route('login'));
        $this->assertEquals(200, $loginResponse->getStatusCode(), 'Login status check');
        $loginContent = $loginResponse->getContent();
        $this->assertStringContainsString('sessionStorage.clear()', $loginContent);
        $this->assertStringContainsString('hims_theme', $loginContent);
        $this->assertStringContainsString('sidebar_collapsed', $loginContent);
        $this->assertStringContainsString('pageshow', $loginContent);

        // 2. OTP view contains sensitive storage clearing and BFCache reload
        $otpResponse = $this->withSession(['otp_pending_user_id' => $this->adminUser->id])
            ->get(route('otp.verify'));
        $this->assertEquals(200, $otpResponse->getStatusCode(), 'OTP verify status check. Redirect target: ' . $otpResponse->headers->get('Location'));
        $otpContent = $otpResponse->getContent();
        $this->assertStringContainsString('sessionStorage.clear()', $otpContent);
        $this->assertStringContainsString('pageshow', $otpContent);

        // 3. App layout contains clearSensitiveClientStorage and logout interceptors (clearing pending OTP from test session)
        $this->flushSession();
        $appResponse = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));
        $this->assertEquals(200, $appResponse->getStatusCode(), 'App layout status check');
        $appContent = $appResponse->getContent();
        $this->assertStringContainsString('clearSensitiveClientStorage', $appContent);
        $this->assertStringContainsString('hims_theme', $appContent);
        $this->assertStringContainsString('sidebar_collapsed', $appContent);
        $this->assertStringContainsString('sessionStorage.clear()', $appContent);
    }
}
