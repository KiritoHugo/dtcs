<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\OperatingRoom;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\RadiologyReport;
use App\Models\RadiologyRequest;
use App\Models\Role;
use App\Models\SurgeryRequest;
use App\Models\SurgerySchedule;
use App\Models\SurgicalTeam;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminSidebarAndSorsApprovalTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $superAdmin;
    private User $doctor;
    private User $orCoordinator;
    private User $orStaff;
    private User $radiology;
    private User $pharmacist;
    private User $medTech;
    private User $dietitian;
    private Patient $patient;
    private OperatingRoom $room;
    private SurgicalTeam $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin         = $this->createUserWithRole('admin', 'Admin Operations');
        $this->superAdmin    = $this->createUserWithRole('super_admin', 'Super Admin Platform');
        $this->doctor        = $this->createUserWithRole('doctor', 'Dr. Clinical Surgeon');
        $this->orCoordinator = $this->createUserWithRole('or-coordinator', 'OR Coordinator');
        $this->orStaff       = $this->createUserWithRole('or-staff', 'OR Scrub Nurse');
        $this->radiology     = $this->createUserWithRole('radiology', 'Dr. Ana Radiology');
        $this->pharmacist    = $this->createUserWithRole('pharmacist', 'Pharmacist Primary');
        $this->medTech       = $this->createUserWithRole('med-tech', 'Med Tech Primary');
        $this->dietitian     = $this->createUserWithRole('dietitian', 'Dietitian Primary');

        $this->patient = Patient::create([
            'patient_no'          => 'PAT-ADM-' . strtoupper(uniqid()),
            'first_name'          => 'Mateo',
            'last_name'           => 'Salazar',
            'date_of_birth'       => '1984-03-18',
            'gender'              => 'Male',
            'patient_type'        => 'Inpatient',
            'attending_doctor_id' => $this->doctor->id,
            'is_active'           => true,
        ]);

        $this->room = OperatingRoom::create([
            'name'      => 'OR-Suite-' . strtoupper(uniqid()),
            'location'  => '4th Floor Surgical Pavilion',
            'status'    => 'Available',
            'is_active' => true,
        ]);

        $this->team = SurgicalTeam::create([
            'name'       => 'Surgical Team Ops ' . strtoupper(uniqid()),
            'surgeon_id' => $this->doctor->id,
            'is_active'  => true,
        ]);
    }

    private function createUserWithRole(string $slug, string $name): User
    {
        $role = Role::where('slug', $slug)->firstOrFail();

        $user = User::create([
            'name'        => $name,
            'email'       => $slug . '_' . uniqid() . '@dtcs.test',
            'password'    => bcrypt('Secr3t!Pass2026'),
            'employee_id' => 'EMP-' . random_int(100000, 999999),
            'is_active'   => true,
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    private function createSchedule(string $approvalStatus = 'Pending Approval', string $urgency = 'Elective'): array
    {
        $req = SurgeryRequest::create([
            'request_no'     => 'SR-ADM-' . strtoupper(uniqid()),
            'patient_id'     => $this->patient->id,
            'doctor_id'      => $this->doctor->id,
            'procedure_name' => 'Laparoscopic Cholecystectomy',
            'diagnosis'      => 'Symptomatic Cholelithiasis',
            'urgency'        => $urgency,
            'status'         => 'Accepted',
            'requested_at'   => now(),
        ]);

        $schedule = SurgerySchedule::create([
            'surgery_request_id' => $req->id,
            'operating_room_id'  => $this->room->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_by'       => $this->orCoordinator->id,
            'scheduled_at'       => now()->addDays(2)->setTime(10, 0),
            'duration_minutes'   => 90,
            'status'             => 'Scheduled',
            'readiness_status'   => 'Pending Prep',
            'approval_status'    => $approvalStatus,
        ]);

        return [$req, $schedule];
    }

    // ════════════════════════════════════════════════════════════════════════
    // 1. ADMIN SIDEBAR STRUCTURE, ZERO DUPLICATES & ROUTE RESOLUTION
    // ════════════════════════════════════════════════════════════════════════

    public function test_admin_sidebar_renders_restructured_hospital_operations_groups_without_super_admin_or_duplicates(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();

        // Required group headers
        $this->assertStringContainsString('>MAIN</div>', $html);
        $this->assertStringContainsString('>HOSPITAL OPERATIONS</div>', $html);
        $this->assertStringContainsString('>PERSONNEL &amp; DEPARTMENTS</div>', $html);
        $this->assertStringContainsString('>CATALOG &amp; CONFIGURATION</div>', $html);
        $this->assertStringContainsString('>OVERSIGHT &amp; REPORTS</div>', $html);

        // Required links exist exactly once in sidebar
        $this->actingAs($this->admin);
        $sidebar = view('partials._sidebar')->render();

        $expectedLinks = [
            route('admin.dashboard'),
            route('admin.operations.index'),
            route('admin.appointments.index'),
            route('patients.index'),
            route('admin.patients.intake'),
            route('admin.sors-approvals.index'),
            route('admin.users.index'),
            route('admin.doctors.index'),
            route('admin.staff.index'),
            route('admin.pricing.diagnostics.index'),
            route('admin.hospital-settings.index'),
            route('lab.dashboard'),
            route('radiology.dashboard'),
            route('pharmacy.dashboard'),
            route('surgery.dashboard'),
            route('diet.dashboard'),
            route('reports.index'),
            route('admin.audit-logs.index'),
            route('admin.roles.index'),
        ];

        foreach ($expectedLinks as $url) {
            $this->assertSame(
                1,
                substr_count($sidebar, 'href="' . $url . '"'),
                "Expected Admin sidebar to contain [{$url}] exactly once."
            );
        }

        // Must NOT contain Super Admin technical tools or old clinical-module header
        $this->assertStringNotContainsString('DTCS CLINICAL MODULES', $sidebar);
        $this->assertStringNotContainsString('Backup &amp; Recovery', $sidebar);
        $this->assertStringNotContainsString('Security Settings', $sidebar);
        $this->assertStringNotContainsString('System Settings', $sidebar);
        $this->assertStringNotContainsString('Subsystem Health Monitoring', $sidebar);
        $this->assertStringNotContainsString('Database Monitoring', $sidebar);
        $this->assertStringNotContainsString('Integration Monitoring', $sidebar);
        $this->assertStringNotContainsString('Department Management', $sidebar);
    }

    public function test_all_admin_sidebar_routes_resolve_cleanly_and_highlight_active_state(): void
    {
        $routes = [
            'admin.dashboard',
            'admin.operations.index',
            'admin.appointments.index',
            'patients.index',
            'admin.patients.intake',
            'admin.sors-approvals.index',
            'admin.users.index',
            'admin.doctors.index',
            'admin.staff.index',
            'admin.pricing.diagnostics.index',
            'admin.hospital-settings.index',
            'lab.dashboard',
            'radiology.dashboard',
            'pharmacy.dashboard',
            'surgery.dashboard',
            'diet.dashboard',
            'reports.index',
            'admin.audit-logs.index',
            'admin.roles.index',
        ];

        foreach ($routes as $routeName) {
            $this->actingAs($this->admin)
                ->get(route($routeName))
                ->assertOk();
        }

        // Verify active state on SORS Schedule Approvals
        $approvalsUrl = route('admin.sors-approvals.index');
        $approvalsHtml = $this->actingAs($this->admin)->get($approvalsUrl)->assertOk()->getContent();
        $this->assertMatchesRegularExpression(
            '/<a href="' . preg_quote($approvalsUrl, '/') . '" class="nav-link active">/',
            $approvalsHtml
        );
    }

    // ════════════════════════════════════════════════════════════════════════
    // 2. SORS SCHEDULE APPROVAL QUEUE, PERMISSIONS & DUPLICATE PREVENTION
    // ════════════════════════════════════════════════════════════════════════

    public function test_admin_with_permission_sees_pending_schedules_and_can_approve_with_duplicate_block(): void
    {
        [$req, $schedule] = $this->createSchedule('Pending Approval', 'Elective');

        // Dashboard shows pending SORS approval count & quick link
        $dash = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
        $this->assertGreaterThanOrEqual(1, $dash->viewData('stats')['pending_sors_approvals']);
        $dash->assertSee(route('admin.sors-approvals.index'));

        // Dedicated SORS Approvals queue displays schedule metadata & action buttons
        $this->actingAs($this->admin)
            ->get(route('admin.sors-approvals.index'))
            ->assertOk()
            ->assertSee('SORS Schedule Approvals')
            ->assertSee($schedule->schedule_no)
            ->assertSee($req->request_no)
            ->assertSee($this->patient->full_name)
            ->assertSee($req->procedure_name)
            ->assertSee($this->room->name)
            ->assertSee(route('surgery.schedules.show', $schedule));

        // Approve via existing SORS approval endpoint
        $this->actingAs($this->admin)
            ->patch(route('surgery.schedules.approve', $schedule), [
                'approval_status' => 'Approved',
                'approval_notes'  => 'Cleared for surgical suite operations.',
            ])
            ->assertRedirect();

        $fresh = $schedule->fresh();
        $this->assertSame('Approved', $fresh->approval_status);
        $this->assertSame($this->admin->id, (int) $fresh->approved_by);
        $this->assertNotNull($fresh->approved_at);
        $this->assertSame('Cleared for surgical suite operations.', $fresh->approval_notes);

        // Audit trail preserved
        $this->assertTrue(
            ActivityLog::where('action', 'OR Schedule Approved')
                ->where('loggable_type', SurgerySchedule::class)
                ->where('loggable_id', $schedule->id)
                ->where('user_id', $this->admin->id)
                ->exists()
        );

        // Duplicate approval of already Approved schedule is blocked server-side (422)
        $this->actingAs($this->admin)
            ->patch(route('surgery.schedules.approve', $schedule), [
                'approval_status' => 'Approved',
                'approval_notes'  => 'Attempting duplicate approval.',
            ])
            ->assertStatus(422);

        // Schedule details page hides the approval form once Approved and displays locked notice
        $this->actingAs($this->admin)
            ->get(route('surgery.schedules.show', $schedule))
            ->assertOk()
            ->assertSee('locked against duplicate approval')
            ->assertDontSee('Save Approval Decision');

        // Clinical SORS workflow remains intact: OR Coordinator can now start & complete approved schedule
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $schedule))
            ->assertRedirect();
        $this->assertSame('In Progress', $schedule->fresh()->status);

        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.complete', $schedule))
            ->assertRedirect();
        $this->assertSame('Completed', $schedule->fresh()->status);
    }

    public function test_admin_without_sors_approve_permission_cannot_see_link_or_approve(): void
    {
        [, $schedule] = $this->createSchedule('Pending Approval');

        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $perm = Permission::where('slug', 'sors.schedules.approve')->firstOrFail();
        $adminRole->permissions()->detach($perm->id);

        // Freshly loaded user without sors.schedules.approve
        $adminNoPerm = $this->admin->fresh();
        $this->assertFalse($adminNoPerm->hasPermission('sors.schedules.approve'));

        $this->actingAs($adminNoPerm);
        $sidebar = view('partials._sidebar')->render();
        $this->assertStringNotContainsString(route('admin.sors-approvals.index'), $sidebar);

        $this->actingAs($adminNoPerm)->get(route('admin.sors-approvals.index'))->assertStatus(403);
        $this->actingAs($adminNoPerm)->patch(route('surgery.schedules.approve', $schedule), [
            'approval_status' => 'Approved',
        ])->assertStatus(403);
    }

    public function test_unauthorized_roles_cannot_access_sors_approvals_queue_or_self_approve(): void
    {
        [, $schedule] = $this->createSchedule('Pending Approval');

        $blockedUsers = [
            $this->superAdmin,
            $this->doctor,
            $this->orCoordinator,
            $this->orStaff,
            $this->radiology,
            $this->pharmacist,
            $this->medTech,
            $this->dietitian,
        ];

        foreach ($blockedUsers as $user) {
            $this->actingAs($user)
                ->get(route('admin.sors-approvals.index'))
                ->assertStatus(403);

            $this->actingAs($user)
                ->patch(route('surgery.schedules.approve', $schedule), [
                    'approval_status' => 'Approved',
                    'approval_notes'  => 'Unauthorized self-approval attempt',
                ])
                ->assertStatus(403);
        }

        $this->assertSame('Pending Approval', $schedule->fresh()->approval_status);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 3. STRICT AUTHORITY BOUNDARIES: RIS, PMS, PATIENT DIRECTORY, AUDIT LOGS
    // ════════════════════════════════════════════════════════════════════════

    public function test_admin_cannot_author_edit_delete_approve_or_release_radiology_reports(): void
    {
        $radReq = RadiologyRequest::create([
            'request_no'   => 'RR-ADM-' . strtoupper(uniqid()),
            'patient_id'   => $this->patient->id,
            'doctor_id'    => $this->doctor->id,
            'modality'     => 'X-Ray',
            'body_part'    => 'Chest PA',
            'priority'     => 'Routine',
            'status'       => 'Completed',
            'requested_at' => now(),
            'completed_at' => now(),
        ]);

        $report = RadiologyReport::create([
            'radiology_request_id' => $radReq->id,
            'radiologist_id'       => $this->radiology->id,
            'findings'             => 'Clear lung fields bilaterally.',
            'impression'           => 'Normal chest radiograph.',
            'status'               => 'Draft',
        ]);

        // Admin can view reports read-only, but CANNOT author, edit, delete, approve, or release
        $this->actingAs($this->admin)->get(route('radiology.reports.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('radiology.reports.show', $report))->assertOk();

        $this->actingAs($this->admin)->get(route('radiology.reports.create', ['request_id' => $radReq->id]))->assertStatus(403);
        $this->actingAs($this->admin)->post(route('radiology.reports.store'), [
            'radiology_request_id' => $radReq->id,
            'findings'             => 'Unauthorized Admin report',
            'impression'           => 'Unauthorized',
        ])->assertStatus(403);
        $this->actingAs($this->admin)->get(route('radiology.reports.edit', $report))->assertStatus(403);
        $this->actingAs($this->admin)->put(route('radiology.reports.update', $report), [
            'findings'   => 'Tampered by Admin',
            'impression' => 'Tampered',
        ])->assertStatus(403);
        $this->actingAs($this->admin)->delete(route('radiology.reports.destroy', $report))->assertStatus(403);
        $this->actingAs($this->admin)->patch(route('radiology.reports.approve', $report))->assertStatus(403);
        $this->actingAs($this->admin)->patch(route('radiology.reports.release', $report))->assertStatus(403);

        // Radiology role still retains full clinical authority
        $this->actingAs($this->radiology)->get(route('radiology.reports.edit', $report))->assertOk();
    }

    public function test_admin_pms_write_permissions_are_revoked_while_read_only_monitoring_and_pharmacist_remain_intact(): void
    {
        // Admin has zero PMS write permissions
        $revoked = [
            'pms.products.create',
            'pms.products.edit',
            'pms.pricing.manage',
            'pms.pricing.approve',
            'pms.counts.perform',
            'pms.counts.review',
            'pms.adjustments.create',
            'pms.adjustments.approve',
            'pms.orders.create',
            'pms.orders.submit',
            'pms.orders.approve',
            'pms.orders.cancel',
            'pms.orders.fulfill',
            'pms.orders.manage',
            'pms.supply_requests.create',
            'pms.supply_requests.submit',
            'pms.receiving.record',
            'pms.receiving.confirm',
            'pms.billing.forward',
            'pms.discounts.custom_override',
            'pms.discounts.institutional',
        ];

        foreach ($revoked as $slug) {
            $this->assertFalse($this->admin->hasPermission($slug), "Admin must NOT hold PMS write permission [{$slug}].");
        }

        // Admin retains read-only PMS monitoring permissions
        $this->assertTrue($this->admin->hasPermission('pms.inventory.view'));
        $this->assertTrue($this->admin->hasPermission('pms.prescriptions.view'));
        $this->assertTrue($this->admin->hasPermission('pms.reports.view'));

        // PMS write endpoints return 403 for Admin
        $this->actingAs($this->admin)->post(route('pharmacy.products.store'), [])->assertStatus(403);
        $this->actingAs($this->admin)->post(route('pharmacy.pricing.adjust'), [])->assertStatus(403);
        $this->actingAs($this->admin)->post(route('pharmacy.inventory.adjustments.store'), [])->assertStatus(403);
        $this->actingAs($this->admin)->post(route('pharmacy.inventory.counts.store'), [])->assertStatus(403);
        $this->actingAs($this->admin)->post(route('pharmacy.orders.store'), [])->assertStatus(403);

        // Pharmacist operational access remains untouched
        $this->assertTrue($this->pharmacist->hasPermission('pms.products.create'));
        $this->assertTrue($this->pharmacist->hasPermission('pms.pricing.manage'));
        $this->actingAs($this->pharmacist)->get(route('pharmacy.products.create'))->assertOk();
    }

    public function test_admin_audit_logs_exclude_super_admin_security_and_vault_modules(): void
    {
        $securityLog = ActivityLog::create([
            'user_id'     => $this->superAdmin->id,
            'action'      => 'Platform Security Policy Updated',
            'module'      => ActivityLog::MODULE_SECURITY,
            'severity'    => ActivityLog::SEVERITY_CRITICAL,
            'result'      => ActivityLog::RESULT_SUCCESS,
            'description' => 'SUPER_ADMIN_ONLY_SECURITY_SECRET_MARKER',
            'logged_at'   => now(),
        ]);

        $operationalLog = ActivityLog::create([
            'user_id'     => $this->admin->id,
            'action'      => 'OR Schedule Approved',
            'module'      => 'Surgery',
            'severity'    => ActivityLog::SEVERITY_INFO,
            'result'      => ActivityLog::RESULT_SUCCESS,
            'description' => 'OPERATIONAL_VISIBLE_AUDIT_MARKER',
            'logged_at'   => now(),
        ]);

        // Index hides Super Admin security log & shows operational log
        $indexResponse = $this->actingAs($this->admin)
            ->get(route('admin.audit-logs.index'))
            ->assertOk();

        $indexResponse->assertSee('Operational Audit Logs');
        $indexResponse->assertDontSee('Platform Security Policy Updated');
        $indexResponse->assertSee('OR Schedule Approved');

        // Direct show on Super Admin security log is 403 Forbidden for Admin
        $this->actingAs($this->admin)
            ->get(route('admin.audit-logs.show', $securityLog))
            ->assertStatus(403);

        // Direct show on operational log is 200 OK
        $this->actingAs($this->admin)
            ->get(route('admin.audit-logs.show', $operationalLog))
            ->assertOk();

        // Super Admin Audit Vault still sees the Security log untouched
        $this->actingAs($this->superAdmin)
            ->get(route('super-admin.audit-vault.show', $securityLog))
            ->assertOk();
    }

    public function test_admin_cannot_restore_or_inspect_archived_super_admin_account(): void
    {
        $archivedSuperAdmin = $this->createUserWithRole('super_admin', 'Archived Super Admin');
        $archivedSuperAdmin->delete();

        $this->actingAs($this->admin)
            ->get(route('admin.users.archived', $archivedSuperAdmin->id))
            ->assertStatus(403);

        $this->actingAs($this->admin)
            ->post(route('admin.users.restore', $archivedSuperAdmin->id), [
                'comment' => 'Unauthorized restore attempt by ordinary admin',
            ])
            ->assertStatus(403);

        $this->assertSoftDeleted('users', ['id' => $archivedSuperAdmin->id]);
    }
}
