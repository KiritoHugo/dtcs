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
use App\Models\SurgicalTeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SorsDnmsDoctorSeparationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $doctor;
    protected User $orCoordinator;
    protected User $orStaff;
    protected User $dietitian;
    protected User $admin;
    protected User $superAdmin;
    protected User $medTech;
    protected User $radTech;
    protected User $pharmacist;
    protected Patient $patient;
    protected OperatingRoom $room;
    protected SurgicalTeam $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureRolesExist();

        $u = uniqid();
        $this->doctor        = $this->makeUser('doctor', "sep_doc_{$u}@dtcs.test", 'Dr. Clinical');
        $this->orCoordinator = $this->makeUser('or-coordinator', "sep_orcoord_{$u}@dtcs.test", 'Carlos SORS');
        $this->orStaff       = $this->makeUser('or-staff', "sep_orstaff_{$u}@dtcs.test", 'Sam OR Staff');
        $this->dietitian     = $this->makeUser('dietitian', "sep_diet_{$u}@dtcs.test", 'Rosa DNMS');
        $this->admin         = $this->makeUser('admin', "sep_admin_{$u}@dtcs.test", 'System Admin');
        $this->superAdmin    = $this->makeUser('super_admin', "sep_sadmin_{$u}@dtcs.test", 'Super Admin');
        $this->medTech       = $this->makeUser('med-tech', "sep_lis_{$u}@dtcs.test", 'Maria LIS');
        $this->radTech       = $this->makeUser('rad-tech', "sep_ris_{$u}@dtcs.test", 'Jose RIS');
        $this->pharmacist    = $this->makeUser('pharmacist', "sep_pms_{$u}@dtcs.test", 'Pedro PMS');

        $this->patient = Patient::create([
            'patient_no'    => 'PAT-SEP-' . rand(10000, 99999),
            'first_name'    => 'Elena',
            'last_name'     => 'Cruz',
            'date_of_birth' => '1988-05-14',
            'gender'        => 'Female',
            'patient_type'  => 'Inpatient',
        ]);

        $this->room = OperatingRoom::create([
            'name'      => 'OR-Sep-' . $u,
            'location'  => '3rd Floor Surgical Wing',
            'status'    => 'Available',
            'is_active' => true,
        ]);

        $this->team = SurgicalTeam::create([
            'name'       => 'Surgical Team Sep ' . $u,
            'surgeon_id' => $this->doctor->id,
            'is_active'  => true,
        ]);

        SurgicalTeamMember::create([
            'surgical_team_id' => $this->team->id,
            'user_id'          => $this->orStaff->id,
            'role_in_team'     => 'Scrub Nurse',
        ]);
    }

    private function ensureRolesExist(): void
    {
        foreach ([
            ['slug' => 'super_admin',    'name' => 'Super Administrator',     'dashboard_route' => 'super-admin.dashboard'],
            ['slug' => 'admin',          'name' => 'System Administrator',    'dashboard_route' => 'admin.dashboard'],
            ['slug' => 'doctor',         'name' => 'Doctor',                  'dashboard_route' => 'doctor.dashboard'],
            ['slug' => 'or-coordinator', 'name' => 'OR Coordinator',          'dashboard_route' => 'surgery.dashboard'],
            ['slug' => 'or-staff',       'name' => 'OR Staff',                'dashboard_route' => 'surgery.dashboard'],
            ['slug' => 'dietitian',      'name' => 'Dietitian / Nutritionist','dashboard_route' => 'diet.dashboard'],
            ['slug' => 'med-tech',       'name' => 'Medical Technologist',    'dashboard_route' => 'lab.dashboard'],
            ['slug' => 'rad-tech',       'name' => 'Radiologic Technologist', 'dashboard_route' => 'radiology.dashboard'],
            ['slug' => 'pharmacist',     'name' => 'Pharmacist',              'dashboard_route' => 'pharmacy.dashboard'],
        ] as $r) {
            Role::firstOrCreate(['slug' => $r['slug']], $r);
        }
    }

    private function makeUser(string $roleSlug, string $email, string $name): User
    {
        $user = User::create([
            'name'        => $name,
            'email'       => $email,
            'password'    => bcrypt('Secr3t!P@ssword2026'),
            'employee_id' => 'EMP-' . rand(10000, 99999),
            'department'  => 'Clinical',
            'is_active'   => true,
        ]);
        $user->roles()->attach(Role::where('slug', $roleSlug)->firstOrFail()->id);

        return $user;
    }

    // ════════════════════════════════════════════════════════════════════════
    // 1. DOCTOR ACCOUNT — SEPARATION & CLINICAL ORDERING PRESERVATION
    // ════════════════════════════════════════════════════════════════════════

    public function test_doctor_sidebar_includes_clinical_orders_and_excludes_sors_dnms_operational_sections(): void
    {
        $this->actingAs($this->doctor)->get(route('doctor.dashboard'))->assertOk();
        $sidebar = view('partials._sidebar')->render();

        // New CLINICAL ORDERS section with Doctor-facing clinical order links
        $this->assertStringContainsString('CLINICAL ORDERS', $sidebar);
        $this->assertStringContainsString('Surgery Requests <span class="sb-badge">SORS</span>', $sidebar);
        $this->assertStringContainsString('Diet / Nutrition Orders <span class="sb-badge">DNMS</span>', $sidebar);
        $this->assertStringContainsString(route('surgery.requests.index'), $sidebar);
        $this->assertStringContainsString(route('diet.requests.index'), $sidebar);

        // SORS & DNMS operational sections remain removed from Doctor sidebar
        $this->assertStringNotContainsString('Surgery <span class="sb-badge">SORS</span>', $sidebar);
        $this->assertStringNotContainsString('Nutrition <span class="sb-badge">DNMS</span>', $sidebar);
        $this->assertStringNotContainsString(route('surgery.dashboard'), $sidebar);
        $this->assertStringNotContainsString(route('surgery.schedules.index'), $sidebar);
        $this->assertStringNotContainsString(route('surgery.calendar'), $sidebar);
        $this->assertStringNotContainsString(route('diet.dashboard'), $sidebar);
        $this->assertStringNotContainsString(route('diet.plans.index'), $sidebar);
        $this->assertStringNotContainsString(route('reports.diet.activity'), $sidebar);

        // Retained clinical sections
        $this->assertStringContainsString(route('doctor.dashboard'), $sidebar);
        $this->assertStringContainsString(route('medisense.index'), $sidebar);
        $this->assertStringContainsString(route('lab.dashboard'), $sidebar);
        $this->assertStringContainsString(route('radiology.dashboard'), $sidebar);
        $this->assertStringContainsString(route('pharmacy.dashboard'), $sidebar);
        $this->assertStringContainsString(route('patients.index'), $sidebar);
        $this->assertStringContainsString(route('reports.index'), $sidebar);
    }

    public function test_doctor_is_blocked_from_sors_and_dnms_operational_urls_and_mutations(): void
    {
        $sr = SurgeryRequest::create([
            'request_no'     => 'SR-SEP-' . strtoupper(uniqid()),
            'patient_id'     => $this->patient->id,
            'doctor_id'      => $this->doctor->id,
            'procedure_name' => 'Appendectomy',
            'urgency'        => 'Urgent',
            'status'         => 'Scheduled',
            'requested_at'   => now(),
        ]);

        $schedule = SurgerySchedule::create([
            'surgery_request_id' => $sr->id,
            'operating_room_id'  => $this->room->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_by'       => $this->orCoordinator->id,
            'scheduled_at'       => now()->addDays(2),
            'duration_minutes'   => 90,
            'status'             => 'Scheduled',
        ]);

        $dr = DietRequest::create([
            'request_no'   => 'DR-SEP-' . strtoupper(uniqid()),
            'patient_id'   => $this->patient->id,
            'doctor_id'    => $this->doctor->id,
            'diet_type'    => 'Diabetic',
            'status'       => 'Active',
            'requested_at' => now(),
        ]);

        $plan = DietPlan::create([
            'diet_request_id' => $dr->id,
            'dietitian_id'    => $this->dietitian->id,
            'plan_details'    => 'Carbohydrate-controlled meals',
            'start_date'      => now()->toDateString(),
            'status'          => 'Active',
        ]);

        $meal = MealSchedule::create([
            'diet_plan_id' => $plan->id,
            'meal_type'    => 'Lunch',
            'meal_date'    => now()->toDateString(),
            'menu'         => 'Grilled fish with steamed greens',
            'calories'     => 550,
            'is_served'    => false,
        ]);

        // Direct SORS operational URLs blocked (403)
        $this->actingAs($this->doctor)->get(route('surgery.dashboard'))->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('surgery.schedules.index'))->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('surgery.schedules.show', $schedule))->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('surgery.schedules.print', $schedule))->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('surgery.calendar'))->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('surgery.calendar.events'))->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('reports.surgery.activity'))->assertStatus(403);
        $this->actingAs($this->doctor)->patch(route('surgery.schedules.readiness', $schedule), ['readiness_status' => 'Ready'])->assertStatus(403);
        $this->actingAs($this->doctor)->patch(route('surgery.schedules.start', $schedule))->assertStatus(403);
        $this->actingAs($this->doctor)->patch(route('surgery.schedules.approve', $schedule), ['approval_status' => 'Approved'])->assertStatus(403);

        // Direct DNMS operational URLs & mutations blocked (403)
        $this->actingAs($this->doctor)->get(route('diet.dashboard'))->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('diet.plans.index'))->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('diet.plans.create'))->assertStatus(403);
        $this->actingAs($this->doctor)->post(route('diet.plans.store'), [
            'diet_request_id' => $dr->id,
            'plan_details'    => 'Doctor attempting operational plan',
            'start_date'      => now()->toDateString(),
        ])->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('diet.plans.edit', $plan))->assertStatus(403);
        $this->actingAs($this->doctor)->patch(route('diet.plans.complete', $plan))->assertStatus(403);
        $this->actingAs($this->doctor)->post(route('diet.plans.meals.store', $plan), [
            'meal_type' => 'Dinner',
            'meal_date' => now()->toDateString(),
            'menu'      => 'Soup',
        ])->assertStatus(403);
        $this->actingAs($this->doctor)->patch(route('diet.plans.meals.delivery', [$plan, $meal]), [
            'delivery_status' => 'Delivered',
        ])->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('reports.diet.activity'))->assertStatus(403);
    }

    public function test_doctor_retains_clinical_surgery_ordering_diet_prescription_medisense_and_patient_viewing(): void
    {
        // 1. Clinical surgery request listing, creation, department queue delivery & status tracking
        $this->actingAs($this->doctor)->get(route('surgery.requests.index'))->assertOk();
        $this->actingAs($this->doctor)->get(route('surgery.requests.create'))->assertOk();
        $resSr = $this->actingAs($this->doctor)->post(route('surgery.requests.store'), [
            'patient_id'          => $this->patient->id,
            'procedure_name'      => 'Laparoscopic Cholecystectomy',
            'diagnosis'           => 'Symptomatic Cholelithiasis',
            'clinical_indication' => 'Recurrent biliary colic with ultrasound-confirmed gallstones.',
            'urgency'             => 'Elective',
            'anesthesia_type'     => 'General Anesthesia',
            'estimated_duration'  => 90,
        ]);
        $createdSr = SurgeryRequest::where('doctor_id', $this->doctor->id)->latest('id')->firstOrFail();
        $resSr->assertRedirect(route('surgery.requests.index'));
        $this->actingAs($this->doctor)->get(route('surgery.requests.index'))->assertOk()->assertSee($createdSr->request_no);
        $this->actingAs($this->doctor)->get(route('surgery.requests.show', $createdSr))->assertOk();

        // Submitted surgery request appears in SORS Surgery Requests queue; SORS accepts then schedules it
        $this->actingAs($this->orCoordinator)->get(route('surgery.requests.index'))->assertOk()->assertSee($createdSr->request_no);
        $this->actingAs($this->orCoordinator)->patch(route('surgery.requests.review', $createdSr), ['decision' => 'Accepted'])->assertRedirect();
        $this->actingAs($this->orCoordinator)->post(route('surgery.schedules.store'), [
            'surgery_request_id' => $createdSr->id,
            'operating_room_id'  => $this->room->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_at'       => now()->addDays(5)->setTime(10, 0)->format('Y-m-d H:i:s'),
            'duration_minutes'   => 90,
        ])->assertRedirect(route('surgery.schedules.index'));
        $this->actingAs($this->doctor)->get(route('surgery.requests.show', $createdSr))->assertOk()->assertSee('Scheduled');

        // 2. Clinical diet prescription listing, creation, DNMS queue delivery & status tracking
        $this->actingAs($this->doctor)->get(route('diet.requests.index'))->assertOk();
        $this->actingAs($this->doctor)->get(route('diet.requests.create'))->assertOk();
        $resDr = $this->actingAs($this->doctor)->post(route('diet.requests.store'), [
            'patient_id'          => $this->patient->id,
            'diet_type'           => 'Low-Sodium',
            'allergies'           => 'Shellfish',
            'food_restrictions'   => 'No added salt',
            'clinical_indication' => 'Essential hypertension management',
            'clinical_notes'      => 'Hypertension management',
            'effective_at'        => now()->format('Y-m-d\TH:i'),
            'duration_type'       => 'Until Discontinued',
        ]);
        $createdDr = DietRequest::where('doctor_id', $this->doctor->id)->latest('id')->firstOrFail();
        $resDr->assertRedirect(route('diet.requests.index'));
        $this->actingAs($this->doctor)->get(route('diet.requests.index'))->assertOk()->assertSee($createdDr->request_no);
        $this->actingAs($this->doctor)->get(route('diet.requests.show', $createdDr))->assertOk();

        // Submitted diet prescription appears in DNMS Diet Orders queue and DNMS updates are visible to Doctor
        $this->actingAs($this->dietitian)->get(route('diet.requests.index'))->assertOk()->assertSee($createdDr->request_no);
        $this->actingAs($this->dietitian)->post(route('diet.plans.store'), [
            'diet_request_id'  => $createdDr->id,
            'plan_details'     => 'Low-sodium DASH meal plan prepared by DNMS.',
            'start_date'       => now()->toDateString(),
        ])->assertRedirect();
        $this->actingAs($this->doctor)->get(route('diet.requests.show', $createdDr))->assertOk()->assertSee('Active');

        // 3. Virtual MediSense AI & other clinical modules remain intact
        $this->actingAs($this->doctor)->get(route('medisense.index'))->assertOk();
        $this->actingAs($this->doctor)->get(route('patients.show', $this->patient))->assertOk();
        $this->actingAs($this->doctor)->get(route('lab.dashboard'))->assertOk();
        $this->actingAs($this->doctor)->get(route('radiology.dashboard'))->assertOk();
        $this->actingAs($this->doctor)->get(route('pharmacy.dashboard'))->assertOk();
        $this->actingAs($this->doctor)->get(route('reports.index'))->assertOk();
    }

    // ════════════════════════════════════════════════════════════════════════
    // 2. STAFF – SORS ACCOUNT
    // ════════════════════════════════════════════════════════════════════════

    public function test_staff_sors_sidebar_routes_checklist_readiness_and_status_updates_work(): void
    {
        // All 4 SORS pages accessible & present in sidebar for or-coordinator
        $this->actingAs($this->orCoordinator)->get(route('surgery.dashboard'))->assertOk();
        $sidebar = view('partials._sidebar')->render();

        $this->assertStringContainsString('SURGERY / OPERATING ROOM', $sidebar);
        $this->assertStringContainsString(route('surgery.dashboard'), $sidebar);
        $this->assertStringContainsString(route('surgery.requests.index'), $sidebar);
        $this->assertStringContainsString(route('surgery.schedules.index'), $sidebar);
        $this->assertStringContainsString(route('surgery.calendar'), $sidebar);

        $this->actingAs($this->orCoordinator)->get(route('surgery.requests.index'))->assertOk();
        $this->actingAs($this->orCoordinator)->get(route('surgery.schedules.index'))->assertOk();
        $this->actingAs($this->orCoordinator)->get(route('surgery.calendar'))->assertOk();
        $this->actingAs($this->orCoordinator)->get(route('reports.surgery.activity'))->assertOk();

        // Also verify or-staff sees all 4 SORS pages cleanly
        $this->actingAs($this->orStaff)->get(route('surgery.dashboard'))->assertOk();
        $this->actingAs($this->orStaff)->get(route('surgery.requests.index'))->assertOk();
        $this->actingAs($this->orStaff)->get(route('surgery.schedules.index'))->assertOk();
        $this->actingAs($this->orStaff)->get(route('surgery.calendar'))->assertOk();

        // Schedule doctor's accepted surgery request
        $sr = SurgeryRequest::create([
            'request_no'     => 'SR-OR-' . strtoupper(uniqid()),
            'patient_id'     => $this->patient->id,
            'doctor_id'      => $this->doctor->id,
            'procedure_name' => 'Hernia Repair',
            'urgency'        => 'Elective',
            'status'         => 'Accepted',
            'requested_at'   => now(),
        ]);

        $this->actingAs($this->orCoordinator)->post(route('surgery.schedules.store'), [
            'surgery_request_id' => $sr->id,
            'operating_room_id'  => $this->room->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_at'       => now()->addDays(3)->setTime(9, 0)->format('Y-m-d H:i:s'),
            'duration_minutes'   => 60,
        ])->assertRedirect(route('surgery.schedules.index'));

        $schedule = SurgerySchedule::where('surgery_request_id', $sr->id)->firstOrFail();

        // Pre-operative checklist & OR readiness update
        $this->actingAs($this->orStaff)->patch(route('surgery.schedules.readiness', $schedule), [
            'readiness_status' => 'Ready',
            'readiness_notes'  => 'Pre-op checklist complete and OR sterilized.',
            'preop_checklist'  => ['patient_identity_consent', 'sterilization_instruments', 'anesthesia_machine_check'],
        ])->assertRedirect();

        $this->assertSame('Ready', $schedule->fresh()->readiness_status);

        // Admin approves proposed OR schedule before Elective/Urgent procedure starts
        $this->actingAs($this->admin)->patch(route('surgery.schedules.approve', $schedule), [
            'approval_status' => 'Approved',
            'approval_notes'  => 'Cleared for surgical start.',
        ])->assertRedirect();

        // Operational surgery status transitions (Scheduled -> In Progress -> Completed)
        $this->actingAs($this->orCoordinator)->patch(route('surgery.schedules.start', $schedule))->assertRedirect();
        $this->assertSame('In Progress', $schedule->fresh()->status);

        $this->actingAs($this->orCoordinator)->patch(route('surgery.schedules.complete', $schedule))->assertRedirect();
        $this->assertSame('Completed', $schedule->fresh()->status);

        // Staff – SORS cannot create clinical surgery requests or perform Admin approval
        $this->actingAs($this->orCoordinator)->get(route('surgery.requests.create'))->assertStatus(403);
        $this->actingAs($this->orCoordinator)->patch(route('surgery.schedules.approve', $schedule), ['approval_status' => 'Approved'])->assertStatus(403);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 3. STAFF – DNMS ACCOUNT
    // ════════════════════════════════════════════════════════════════════════

    public function test_staff_dnms_can_receive_orders_prepare_plans_track_meals_but_cannot_alter_clinical_prescriptions(): void
    {
        $dr = DietRequest::create([
            'request_no'        => 'DR-DNMS-' . strtoupper(uniqid()),
            'patient_id'        => $this->patient->id,
            'doctor_id'         => $this->doctor->id,
            'diet_type'         => 'Cardiac',
            'allergies'         => 'Peanuts',
            'food_restrictions' => 'Low saturated fat',
            'status'            => 'Pending',
            'requested_at'      => now(),
        ]);

        // DNMS pages accessible & sidebar restored
        $this->actingAs($this->dietitian)->get(route('diet.dashboard'))->assertOk();
        $sidebar = view('partials._sidebar')->render();
        $this->assertStringContainsString('DIET &amp; NUTRITION (DNMS)', $sidebar);
        $this->assertStringContainsString(route('diet.dashboard'), $sidebar);
        $this->assertStringContainsString(route('diet.requests.index'), $sidebar);
        $this->assertStringContainsString(route('diet.plans.index'), $sidebar);
        $this->assertStringContainsString(route('reports.diet.activity'), $sidebar);

        $this->actingAs($this->dietitian)->get(route('diet.requests.index'))->assertOk()->assertSee($dr->request_no);
        $this->actingAs($this->dietitian)->get(route('diet.requests.show', $dr))->assertOk()->assertSee('Cardiac');
        $this->actingAs($this->dietitian)->get(route('diet.plans.index'))->assertOk();
        $this->actingAs($this->dietitian)->get(route('reports.diet.activity'))->assertOk();

        // DNMS staff CANNOT independently prescribe or edit clinical diet requests (403)
        $this->actingAs($this->dietitian)->get(route('diet.requests.create'))->assertStatus(403);
        $this->actingAs($this->dietitian)->post(route('diet.requests.store'), [
            'patient_id' => $this->patient->id,
            'diet_type'  => 'Regular',
        ])->assertStatus(403);
        $this->actingAs($this->dietitian)->get(route('diet.requests.edit', $dr))->assertStatus(403);
        $this->actingAs($this->dietitian)->put(route('diet.requests.update', $dr), [
            'patient_id' => $this->patient->id,
            'diet_type'  => 'Regular',
        ])->assertStatus(403);
        $this->actingAs($this->dietitian)->delete(route('diet.requests.destroy', $dr))->assertStatus(403);

        // DNMS staff creates operational diet plan from doctor-prescribed order
        $this->actingAs($this->dietitian)->get(route('diet.plans.create', ['diet_request_id' => $dr->id]))->assertOk();
        $this->actingAs($this->dietitian)->post(route('diet.plans.store'), [
            'diet_request_id'  => $dr->id,
            'assessment_notes' => 'Patient requires low-sodium heart-healthy menu.',
            'plan_details'     => '3 heart-healthy meals + 2 light snacks daily.',
            'total_calories'   => 1800,
            'protein_grams'    => 85,
            'carb_grams'       => 220,
            'fat_grams'        => 55,
            'start_date'       => now()->toDateString(),
        ])->assertRedirect();

        $plan = DietPlan::where('diet_request_id', $dr->id)->firstOrFail();

        // Schedule a meal and track preparation -> delivery status
        $this->actingAs($this->dietitian)->post(route('diet.plans.meals.store', $plan), [
            'meal_type' => 'Breakfast',
            'meal_date' => now()->toDateString(),
            'menu'      => 'Oatmeal with fresh berries and green tea',
            'calories'  => 420,
        ])->assertRedirect();

        $meal = MealSchedule::where('diet_plan_id', $plan->id)->latest('id')->firstOrFail();
        $this->assertFalse((bool) $meal->is_served);

        $this->actingAs($this->dietitian)->patch(route('diet.plans.meals.delivery', [$plan, $meal]), [
            'delivery_status' => 'Delivered',
            'delivery_notes'  => 'Delivered to Ward 3B Bed 4',
        ])->assertRedirect();

        $this->assertTrue((bool) $meal->fresh()->is_served);
        $this->assertTrue(ActivityLog::where('action', 'Meal Delivery Status Updated')->where('loggable_id', $plan->id)->exists());

        // Complete diet plan
        $this->actingAs($this->dietitian)->patch(route('diet.plans.complete', $plan))->assertRedirect();
        $this->assertSame('Completed', $plan->fresh()->status);

        // DNMS staff cannot access SORS operational routes
        $this->actingAs($this->dietitian)->get(route('surgery.dashboard'))->assertStatus(403);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 4. ADMIN ACCOUNT — OR SCHEDULE APPROVAL & MONITORING (SEPARATE FROM SORS/CLINICAL)
    // ════════════════════════════════════════════════════════════════════════

    public function test_admin_can_approve_or_schedule_and_monitor_operations_without_clinical_or_sors_prep_authority(): void
    {
        $sr = SurgeryRequest::create([
            'request_no'     => 'SR-ADM-' . strtoupper(uniqid()),
            'patient_id'     => $this->patient->id,
            'doctor_id'      => $this->doctor->id,
            'procedure_name' => 'Thyroidectomy',
            'urgency'        => 'Elective',
            'status'         => 'Scheduled',
            'requested_at'   => now(),
        ]);

        $schedule = SurgerySchedule::create([
            'surgery_request_id' => $sr->id,
            'operating_room_id'  => $this->room->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_by'       => $this->orCoordinator->id,
            'scheduled_at'       => now()->addDays(4),
            'duration_minutes'   => 120,
            'status'             => 'Scheduled',
        ]);

        // Admin approves OR schedule & accesses Operations Monitor
        $this->actingAs($this->admin)->get(route('admin.operations.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('surgery.schedules.show', $schedule))->assertOk();
        $this->actingAs($this->admin)->patch(route('surgery.schedules.approve', $schedule), [
            'approval_status' => 'Approved',
            'approval_notes'  => 'OR allocation approved by hospital administration.',
        ])->assertRedirect();

        $this->assertTrue(ActivityLog::where('action', 'OR Schedule Approved')->where('loggable_id', $schedule->id)->exists());

        // Admin remains separate from SORS operational readiness/execution & clinical prescribing
        $this->actingAs($this->admin)->patch(route('surgery.schedules.readiness', $schedule), ['readiness_status' => 'Ready'])->assertStatus(403);
        $this->actingAs($this->admin)->patch(route('surgery.schedules.start', $schedule))->assertStatus(403);
        $this->actingAs($this->admin)->post(route('surgery.requests.store'), [
            'patient_id'     => $this->patient->id,
            'procedure_name' => 'Unauthorized Admin Surgery',
            'urgency'        => 'Elective',
        ])->assertStatus(403);
        $this->actingAs($this->admin)->post(route('diet.requests.store'), [
            'patient_id' => $this->patient->id,
            'diet_type'  => 'Regular',
        ])->assertStatus(403);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 5. PRESERVED SUBSYSTEMS (LIS, RIS, PMS) UNCHANGED
    // ════════════════════════════════════════════════════════════════════════

    public function test_lis_ris_pms_remain_intact_and_isolated_from_sors_and_dnms(): void
    {
        $this->actingAs($this->medTech)->get(route('lab.dashboard'))->assertOk();
        $this->actingAs($this->medTech)->get(route('surgery.dashboard'))->assertStatus(403);
        $this->actingAs($this->medTech)->get(route('diet.dashboard'))->assertStatus(403);

        $this->actingAs($this->radTech)->get(route('radiology.dashboard'))->assertOk();
        $this->actingAs($this->radTech)->get(route('surgery.dashboard'))->assertStatus(403);
        $this->actingAs($this->radTech)->get(route('diet.dashboard'))->assertStatus(403);

        $this->actingAs($this->pharmacist)->get(route('pharmacy.dashboard'))->assertOk();
        $this->actingAs($this->pharmacist)->get(route('surgery.dashboard'))->assertStatus(403);
        $this->actingAs($this->pharmacist)->get(route('diet.dashboard'))->assertStatus(403);
    }
}
