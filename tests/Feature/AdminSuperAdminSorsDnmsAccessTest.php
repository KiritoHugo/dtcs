<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\DietPlan;
use App\Models\DietRequest;
use App\Models\MealSchedule;
use App\Models\OperatingRoom;
use App\Models\Patient;
use App\Models\Role;
use App\Models\SurgeryRequest;
use App\Models\SurgerySchedule;
use App\Models\SurgicalTeam;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminSuperAdminSorsDnmsAccessTest extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;
    private User $admin;
    private User $doctor;
    private User $orCoordinator;
    private User $orStaff;
    private User $dietitian;
    private Patient $patient;
    private OperatingRoom $room;
    private SurgicalTeam $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin    = $this->createUserWithRole('super_admin', 'Super Admin Test');
        $this->admin         = $this->createUserWithRole('admin', 'Admin Test');
        $this->doctor        = $this->createUserWithRole('doctor', 'Doctor Test');
        $this->orCoordinator = $this->createUserWithRole('or-coordinator', 'OR Coordinator Test');
        $this->orStaff       = $this->createUserWithRole('or-staff', 'OR Staff Test');
        $this->dietitian     = $this->createUserWithRole('dietitian', 'Dietitian Test');

        $this->patient = Patient::create([
            'patient_no'      => 'PAT-ASA-' . strtoupper(uniqid()),
            'first_name'      => 'Elena',
            'last_name'       => 'Navarro',
            'date_of_birth'   => '1988-06-14',
            'gender'          => 'Female',
            'patient_type'    => 'inpatient',
            'attending_doctor_id' => $this->doctor->id,
            'is_active'       => true,
        ]);

        $this->room = OperatingRoom::create([
            'name'      => 'OR-ASA-' . strtoupper(uniqid()),
            'location'  => '3rd Floor Surgical Wing',
            'status'    => 'Available',
            'is_active' => true,
        ]);

        $this->team = SurgicalTeam::create([
            'name'       => 'Surgical Team ASA ' . strtoupper(uniqid()),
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

    private function createProposedSurgerySchedule(string $urgency = 'Elective'): array
    {
        $req = SurgeryRequest::create([
            'request_no'     => 'SR-ASA-' . strtoupper(uniqid()),
            'patient_id'     => $this->patient->id,
            'doctor_id'      => $this->doctor->id,
            'procedure_name' => 'Laparoscopic Appendectomy',
            'diagnosis'      => 'Acute Appendicitis',
            'urgency'        => $urgency,
            'status'         => 'Scheduled',
            'requested_at'   => now(),
        ]);

        $schedule = SurgerySchedule::create([
            'surgery_request_id' => $req->id,
            'operating_room_id'  => $this->room->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_by'       => $this->orCoordinator->id,
            'scheduled_at'       => now()->addDays(3)->setTime(9, 0),
            'duration_minutes'   => 90,
            'status'             => 'Scheduled',
            'readiness_status'   => 'Pending Prep',
            'approval_status'    => 'Pending Approval',
        ]);

        return [$req, $schedule];
    }

    private function createDietPlanWithMeals(): array
    {
        $req = DietRequest::create([
            'request_no'        => 'DR-ASA-' . strtoupper(uniqid()),
            'patient_id'        => $this->patient->id,
            'doctor_id'         => $this->doctor->id,
            'diet_type'         => 'Diabetic',
            'allergies'         => 'Peanuts',
            'food_restrictions' => 'No refined sugars',
            'clinical_notes'    => 'Strict glycemic control',
            'status'            => 'Active',
            'requested_at'      => now(),
        ]);

        $plan = DietPlan::create([
            'diet_request_id' => $req->id,
            'dietitian_id'    => $this->dietitian->id,
            'created_by'      => $this->dietitian->id,
            'plan_details'    => 'Controlled carbohydrate diabetic meal schedule.',
            'total_calories'  => 1800,
            'start_date'      => now()->subDay()->toDateString(),
            'status'          => 'Active',
        ]);

        $deliveredMeal = MealSchedule::create([
            'diet_plan_id'    => $plan->id,
            'meal_type'       => 'Breakfast',
            'meal_date'       => now()->toDateString(),
            'menu'            => 'Oatmeal with berries and boiled egg',
            'calories'        => 420,
            'is_served'       => true,
            'delivery_status' => 'Delivered',
            'prepared_by'     => $this->dietitian->id,
            'delivered_by'    => $this->dietitian->id,
            'delivered_at'    => now(),
        ]);

        $delayedMeal = MealSchedule::create([
            'diet_plan_id'    => $plan->id,
            'meal_type'       => 'Dinner',
            'meal_date'       => now()->subDay()->toDateString(),
            'menu'            => 'Steamed fish with vegetables',
            'calories'        => 510,
            'is_served'       => false,
            'delivery_status' => 'Preparing',
            'prepared_by'     => $this->dietitian->id,
        ]);

        return [$req, $plan, $deliveredMeal, $delayedMeal];
    }

    // ════════════════════════════════════════════════════════════════════════
    // PART 1A: ADMIN SORS — OVERVIEW, REQUESTS, APPROVAL LIFECYCLE, RESTRICTIONS
    // ════════════════════════════════════════════════════════════════════════

    public function test_admin_can_access_sors_overview_requests_schedules_calendar_and_pending_approvals(): void
    {
        [$req, $schedule] = $this->createProposedSurgerySchedule();

        $this->actingAs($this->admin)
            ->get(route('surgery.dashboard'))
            ->assertOk()
            ->assertSee('SORS Operational Administration');

        $this->actingAs($this->admin)
            ->get(route('surgery.requests.index'))
            ->assertOk()
            ->assertSee($req->request_no);

        $this->actingAs($this->admin)
            ->get(route('surgery.requests.show', $req))
            ->assertOk()
            ->assertSee($req->procedure_name);

        $this->actingAs($this->admin)
            ->get(route('surgery.schedules.index', ['approval_status' => 'Pending Approval']))
            ->assertOk()
            ->assertSee($req->procedure_name)
            ->assertSee('Pending Approval');

        $this->actingAs($this->admin)
            ->get(route('surgery.calendar'))
            ->assertOk()
            ->assertDontSee(route('surgery.schedules.create'));

        $this->actingAs($this->admin)
            ->getJson(route('surgery.calendar.events', ['approval_status' => 'Pending Approval']))
            ->assertOk()
            ->assertJsonFragment(['approval_status' => 'Pending Approval']);
    }

    public function test_admin_can_approve_proposed_schedule_and_approval_history_is_recorded(): void
    {
        [, $schedule] = $this->createProposedSurgerySchedule();

        $this->actingAs($this->admin)
            ->patch(route('surgery.schedules.approve', $schedule), [
                'approval_status' => 'Approved',
                'approval_notes'  => 'OR allocation cleared by hospital administration.',
            ])
            ->assertRedirect();

        $fresh = $schedule->fresh();
        $this->assertSame('Approved', $fresh->approval_status);
        $this->assertSame($this->admin->id, (int) $fresh->approved_by);
        $this->assertNotNull($fresh->approved_at);
        $this->assertSame('OR allocation cleared by hospital administration.', $fresh->approval_notes);

        $this->assertTrue(
            ActivityLog::where('action', 'OR Schedule Approved')
                ->where('loggable_type', SurgerySchedule::class)
                ->where('loggable_id', $schedule->id)
                ->where('user_id', $this->admin->id)
                ->exists()
        );

        // Approval history and reviewer details render on the schedule details page
        $this->actingAs($this->admin)
            ->get(route('surgery.schedules.show', $schedule))
            ->assertOk()
            ->assertSee('Approval History')
            ->assertSee('OR Schedule Approved')
            ->assertSee($this->admin->name);
    }

    public function test_admin_can_request_revision_with_required_reason_and_or_coordinator_can_resubmit(): void
    {
        [, $schedule] = $this->createProposedSurgerySchedule();

        // Revision Requested without reason fails validation
        $this->actingAs($this->admin)
            ->patch(route('surgery.schedules.approve', $schedule), [
                'approval_status' => 'Revision Requested',
                'approval_notes'  => '',
            ])
            ->assertSessionHasErrors('approval_notes');

        // Revision Requested with reason succeeds
        $this->actingAs($this->admin)
            ->patch(route('surgery.schedules.approve', $schedule), [
                'approval_status' => 'Revision Requested',
                'approval_notes'  => 'Please move surgery 2 hours later due to room turnover.',
            ])
            ->assertRedirect();

        $this->assertSame('Revision Requested', $schedule->fresh()->approval_status);
        $this->assertTrue(
            ActivityLog::where('action', 'OR Schedule Revision Requested')
                ->where('loggable_id', $schedule->id)
                ->exists()
        );

        // OR Coordinator updates & resubmits -> resets back to Pending Approval
        $this->actingAs($this->orCoordinator)
            ->put(route('surgery.schedules.update', $schedule), [
                'surgery_request_id' => $schedule->surgery_request_id,
                'operating_room_id'  => $this->room->id,
                'surgical_team_id'   => $this->team->id,
                'scheduled_at'       => now()->addDays(3)->setTime(11, 30)->format('Y-m-d H:i:s'),
                'duration_minutes'   => 90,
                'status'             => 'Scheduled',
            ])
            ->assertRedirect(route('surgery.schedules.show', $schedule));

        $this->assertSame('Pending Approval', $schedule->fresh()->approval_status);
        $this->assertTrue(
            ActivityLog::where('action', 'OR Schedule Resubmitted for Approval')
                ->where('loggable_id', $schedule->id)
                ->exists()
        );
    }

    public function test_admin_can_reject_schedule_with_required_reason_and_cannot_approve_rejected_schedule_without_resubmission(): void
    {
        [, $schedule] = $this->createProposedSurgerySchedule();

        // Reject without reason fails validation
        $this->actingAs($this->admin)
            ->patch(route('surgery.schedules.approve', $schedule), [
                'approval_status' => 'Rejected',
                'approval_notes'  => '',
            ])
            ->assertSessionHasErrors('approval_notes');

        // Reject with reason succeeds
        $this->actingAs($this->admin)
            ->patch(route('surgery.schedules.approve', $schedule), [
                'approval_status' => 'Rejected',
                'approval_notes'  => 'OR suite reserved for accredited maintenance audit.',
            ])
            ->assertRedirect();

        $this->assertSame('Rejected', $schedule->fresh()->approval_status);
        $this->assertTrue(
            ActivityLog::where('action', 'OR Schedule Rejected')
                ->where('loggable_id', $schedule->id)
                ->exists()
        );

        // Admin cannot approve an already rejected schedule without explicit OR Coordinator resubmission
        $this->actingAs($this->admin)
            ->patch(route('surgery.schedules.approve', $schedule), [
                'approval_status' => 'Approved',
                'approval_notes'  => 'Attempting to bypass rejection.',
            ])
            ->assertStatus(422);
    }

    public function test_admin_cannot_assign_operating_rooms_manage_preop_checklist_or_modify_clinical_requests(): void
    {
        [$req, $schedule] = $this->createProposedSurgerySchedule();

        // Cannot assign OR or create/edit/delete/cancel schedules
        $this->actingAs($this->admin)->get(route('surgery.schedules.create'))->assertStatus(403);
        $this->actingAs($this->admin)->post(route('surgery.schedules.store'), [
            'surgery_request_id' => $req->id,
            'operating_room_id'  => $this->room->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_at'       => now()->addDays(5)->format('Y-m-d H:i:s'),
            'duration_minutes'   => 60,
        ])->assertStatus(403);
        $this->actingAs($this->admin)->get(route('surgery.schedules.edit', $schedule))->assertStatus(403);
        $this->actingAs($this->admin)->patch(route('surgery.schedules.cancel', $schedule))->assertStatus(403);

        // Cannot manage pre-op checklist / OR readiness or execute surgery
        $this->actingAs($this->admin)->patch(route('surgery.schedules.readiness', $schedule), [
            'readiness_status' => 'Ready',
            'preop_checklist'  => ['patient_identity_consent'],
        ])->assertStatus(403);
        $this->actingAs($this->admin)->patch(route('surgery.schedules.start', $schedule))->assertStatus(403);
        $this->actingAs($this->admin)->patch(route('surgery.schedules.complete', $schedule))->assertStatus(403);

        // Cannot modify Doctor clinical surgery request
        $this->actingAs($this->admin)->get(route('surgery.requests.create'))->assertStatus(403);
        $this->actingAs($this->admin)->get(route('surgery.requests.edit', $req))->assertStatus(403);
        $this->actingAs($this->admin)->patch(route('surgery.requests.cancel', $req))->assertStatus(403);
    }

    public function test_emergency_surgery_workflow_is_not_blocked_by_routine_approval_delay(): void
    {
        [, $emergencySchedule] = $this->createProposedSurgerySchedule('Emergency');

        // Even while approval_status is Pending Approval, SORS staff can start an Emergency surgery with justification
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $emergencySchedule), [
                'emergency_justification' => 'Life-threatening acute hemorrhage requiring immediate surgical control.',
            ])
            ->assertRedirect();

        $fresh = $emergencySchedule->fresh();
        $this->assertSame('In Progress', $fresh->status);
        $this->assertSame('Pending Approval', $fresh->approval_status);
        $this->assertTrue((bool) $fresh->emergency_override_used);
    }

    // ════════════════════════════════════════════════════════════════════════
    // PART 1B: ADMIN DNMS — MONITORING ONLY, NO PLAN OR MEAL MUTATIONS
    // ════════════════════════════════════════════════════════════════════════

    public function test_admin_can_monitor_dnms_overview_plans_meal_delivery_and_reports_but_cannot_mutate(): void
    {
        [$req, $plan, , $delayedMeal] = $this->createDietPlanWithMeals();

        // Read-only monitoring allowed
        $this->actingAs($this->admin)
            ->get(route('diet.dashboard'))
            ->assertOk()
            ->assertSee('Diet &amp; Nutrition Dashboard', false)
            ->assertSee('Dietary Coordination Overview')
            ->assertSee('Scheduled Meals');

        $this->actingAs($this->admin)
            ->get(route('diet.plans.index'))
            ->assertOk()
            ->assertSee('2 Scheduled Meals')
            ->assertDontSee('1/2 Delivered');

        $this->actingAs($this->admin)
            ->get(route('diet.plans.show', $plan))
            ->assertOk()
            ->assertSee('Prescribed Meal Schedule')
            ->assertSee('2 Meals')
            ->assertSee('Diet Plan Information')
            ->assertDontSee('name="delivery_status"', false)
            ->assertDontSee('>Delivered</span>', false)
            ->assertDontSee('>Served</span>', false);

        $this->actingAs($this->admin)
            ->get(route('reports.diet.activity'))
            ->assertOk();

        // All DNMS clinical & operational mutations blocked (403)
        $this->actingAs($this->admin)->get(route('diet.requests.create'))->assertStatus(403);
        $this->actingAs($this->admin)->post(route('diet.requests.store'), [
            'patient_id' => $this->patient->id,
            'diet_type'  => 'Regular',
        ])->assertStatus(403);
        $this->actingAs($this->admin)->get(route('diet.requests.edit', $req))->assertStatus(403);

        $this->actingAs($this->admin)->get(route('diet.plans.create'))->assertStatus(403);
        $this->actingAs($this->admin)->get(route('diet.plans.edit', $plan))->assertStatus(403);
        $this->actingAs($this->admin)->patch(route('diet.plans.complete', $plan))->assertStatus(403);
        $this->actingAs($this->admin)->delete(route('diet.plans.destroy', $plan))->assertStatus(403);

        $this->actingAs($this->admin)->post(route('diet.plans.meals.store', $plan), [
            'meal_type' => 'Lunch',
            'meal_date' => now()->toDateString(),
            'menu'      => 'Unauthorized Admin Meal',
        ])->assertStatus(403);

        $this->actingAs($this->admin)->patch(route('diet.plans.meals.delivery', [$plan, $delayedMeal]), [
            'delivery_status' => 'Delivered',
        ])->assertStatus(403);
    }

    // ════════════════════════════════════════════════════════════════════════
    // PART 2: SUPER ADMIN — READ-ONLY SORS & DNMS MONITORING, ZERO APPROVAL/MUTATIONS
    // ════════════════════════════════════════════════════════════════════════

    public function test_super_admin_sidebar_has_subsystem_monitoring_without_admin_operational_duplication(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('super-admin.dashboard'));
        $response->assertOk();

        $response->assertSeeText('SUBSYSTEM MONITORING');
        $response->assertSeeText('SORS Monitoring');
        $response->assertSeeText('DNMS Monitoring');
        $response->assertSee(route('surgery.dashboard'), false);
        $response->assertSee(route('diet.dashboard'), false);
    }

    public function test_super_admin_has_read_only_sors_monitoring_and_cannot_approve_or_mutate(): void
    {
        [$req, $schedule] = $this->createProposedSurgerySchedule();

        // Read-only SORS monitoring allowed
        $this->actingAs($this->superAdmin)
            ->get(route('surgery.dashboard'))
            ->assertOk()
            ->assertSee('SORS Subsystem Monitoring (Read-Only)');

        $this->actingAs($this->superAdmin)
            ->get(route('surgery.requests.index'))
            ->assertOk()
            ->assertSee($req->request_no);

        $this->actingAs($this->superAdmin)
            ->get(route('surgery.schedules.index'))
            ->assertOk()
            ->assertSee('Pending Approval');

        $this->actingAs($this->superAdmin)
            ->get(route('surgery.schedules.show', $schedule))
            ->assertOk()
            ->assertSee('Administrative Approval')
            ->assertDontSee('Save Approval Decision')
            ->assertDontSee('Save OR Readiness');

        $this->actingAs($this->superAdmin)
            ->get(route('surgery.calendar'))
            ->assertOk();

        $this->actingAs($this->superAdmin)
            ->get(route('reports.surgery.activity'))
            ->assertOk();

        // Super Admin CANNOT approve, request revision, or reject OR schedules
        $this->actingAs($this->superAdmin)
            ->patch(route('surgery.schedules.approve', $schedule), [
                'approval_status' => 'Approved',
                'approval_notes'  => 'Unauthorized super admin approval.',
            ])
            ->assertStatus(403);

        $this->actingAs($this->superAdmin)
            ->patch(route('surgery.schedules.approve', $schedule), [
                'approval_status' => 'Rejected',
                'approval_notes'  => 'Unauthorized super admin rejection.',
            ])
            ->assertStatus(403);

        // Super Admin CANNOT perform any SORS operational or clinical mutations
        $this->actingAs($this->superAdmin)->get(route('surgery.requests.create'))->assertStatus(403);
        $this->actingAs($this->superAdmin)->post(route('surgery.requests.store'), [
            'patient_id'     => $this->patient->id,
            'procedure_name' => 'Unauthorized Super Admin Surgery',
            'urgency'        => 'Elective',
        ])->assertStatus(403);
        $this->actingAs($this->superAdmin)->get(route('surgery.schedules.create'))->assertStatus(403);
        $this->actingAs($this->superAdmin)->get(route('surgery.schedules.edit', $schedule))->assertStatus(403);
        $this->actingAs($this->superAdmin)->patch(route('surgery.schedules.cancel', $schedule))->assertStatus(403);
        $this->actingAs($this->superAdmin)->patch(route('surgery.schedules.readiness', $schedule), [
            'readiness_status' => 'Ready',
        ])->assertStatus(403);
        $this->actingAs($this->superAdmin)->patch(route('surgery.schedules.start', $schedule))->assertStatus(403);
        $this->actingAs($this->superAdmin)->patch(route('surgery.schedules.complete', $schedule))->assertStatus(403);

        // Confirm Super Admin permission_role does not contain SORS mutation or approval permissions
        $this->assertFalse($this->superAdmin->hasPermission('sors.schedules.approve'));
        $this->assertFalse($this->superAdmin->hasPermission('sors.schedules.manage'));
        $this->assertFalse($this->superAdmin->hasPermission('sors.readiness.update'));
        $this->assertFalse($this->superAdmin->hasPermission('sors.procedures.execute'));
        $this->assertTrue($this->admin->hasPermission('sors.schedules.approve'));
    }

    public function test_super_admin_has_read_only_dnms_monitoring_and_cannot_mutate_plans_or_meals(): void
    {
        [$req, $plan, , $delayedMeal] = $this->createDietPlanWithMeals();

        // Read-only DNMS monitoring allowed
        $this->actingAs($this->superAdmin)
            ->get(route('diet.dashboard'))
            ->assertOk()
            ->assertSee('Diet &amp; Nutrition Dashboard', false)
            ->assertSee('Dietary Coordination Overview');

        $this->actingAs($this->superAdmin)
            ->get(route('diet.requests.index'))
            ->assertOk()
            ->assertSee($req->request_no);

        $this->actingAs($this->superAdmin)
            ->get(route('diet.plans.index'))
            ->assertOk()
            ->assertSee('2 Scheduled Meals')
            ->assertDontSee('1/2 Delivered');

        $this->actingAs($this->superAdmin)
            ->get(route('diet.plans.show', $plan))
            ->assertOk()
            ->assertSee('Prescribed Meal Schedule')
            ->assertSee('2 Meals')
            ->assertDontSee('>Delivered</span>', false)
            ->assertDontSee('>Served</span>', false)
            ->assertDontSee('Complete Diet Plan');

        $this->actingAs($this->superAdmin)
            ->get(route('reports.diet.activity'))
            ->assertOk();

        // Super Admin CANNOT perform any DNMS clinical or operational mutations
        $this->actingAs($this->superAdmin)->get(route('diet.requests.create'))->assertStatus(403);
        $this->actingAs($this->superAdmin)->post(route('diet.requests.store'), [
            'patient_id' => $this->patient->id,
            'diet_type'  => 'Regular',
        ])->assertStatus(403);
        $this->actingAs($this->superAdmin)->get(route('diet.plans.create'))->assertStatus(403);
        $this->actingAs($this->superAdmin)->get(route('diet.plans.edit', $plan))->assertStatus(403);
        $this->actingAs($this->superAdmin)->patch(route('diet.plans.complete', $plan))->assertStatus(403);
        $this->actingAs($this->superAdmin)->delete(route('diet.plans.destroy', $plan))->assertStatus(403);
        $this->actingAs($this->superAdmin)->post(route('diet.plans.meals.store', $plan), [
            'meal_type' => 'Snack',
            'meal_date' => now()->toDateString(),
            'menu'      => 'Unauthorized Super Admin Meal',
        ])->assertStatus(403);
        $this->actingAs($this->superAdmin)->patch(route('diet.plans.meals.delivery', [$plan, $delayedMeal]), [
            'delivery_status' => 'Delivered',
        ])->assertStatus(403);

        // Confirm Super Admin permission_role does not contain DNMS mutation permissions
        $this->assertFalse($this->superAdmin->hasPermission('dnms.plans.create'));
        $this->assertFalse($this->superAdmin->hasPermission('dnms.meals.manage'));
    }
}
