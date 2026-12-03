<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\DietPlan;
use App\Models\DietRequest;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\PatientAdmission;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Comprehensive verification for the upgraded Hospital Clinical Diet & Nutrition Order workflow:
 * - Sections A–E clinical diet order form & live patient context retrieval
 * - Strict dietary safety separation (documented allergies, additional allergies, intolerances, restrictions)
 * - NPO (Nothing by Mouth) safety enforcement, Dietitian alerting, plan/meal blocking, & Doctor-only discontinuation
 * - Dietitian review workflow (Accept / Return for Clarification / Reject) without mutating clinical fields
 * - Role boundaries (Doctor, Dietitian, Admin, Super Admin)
 */
class DoctorDietOrderFormTest extends TestCase
{
    use DatabaseTransactions;

    protected User $doctorA;
    protected User $doctorB;
    protected User $dietitian;
    protected User $admin;
    protected User $superAdmin;

    protected Patient $inpatientA;
    protected Patient $outpatientA;
    protected Patient $patientB;
    protected PatientAdmission $activeAdmissionA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureRolesAndPermissions();

        $uniq = uniqid();

        $this->doctorA    = $this->createUserWithRole('doctor', "clin_dr_a_{$uniq}@hospital.test", 'Dr. Elena Santos');
        $this->doctorB    = $this->createUserWithRole('doctor', "clin_dr_b_{$uniq}@hospital.test", 'Dr. Marco Reyes');
        $this->dietitian  = $this->createUserWithRole('dietitian', "clin_diet_{$uniq}@hospital.test", 'Clara Nutritionist RND');
        $this->admin      = $this->createUserWithRole('admin', "clin_adm_{$uniq}@hospital.test", 'Admin Monitor');
        $this->superAdmin = $this->createUserWithRole('super_admin', "clin_sa_{$uniq}@hospital.test", 'Super Admin Monitor');

        $this->inpatientA = Patient::create([
            'patient_no'    => 'PAT-CIN-' . rand(10000, 99999),
            'first_name'    => 'Juan',
            'last_name'     => 'Dela Cruz',
            'date_of_birth' => '1972-06-15',
            'gender'        => 'Male',
            'patient_type'  => 'Inpatient',
            'ward_room'     => 'Ward 3B - Bed 12',
        ]);

        $this->activeAdmissionA = PatientAdmission::create([
            'admission_no'        => 'ADM-CIN-' . strtoupper($uniq),
            'patient_id'          => $this->inpatientA->id,
            'attending_doctor_id' => $this->doctorA->id,
            'ward'                => 'Medical Ward 3B',
            'bed_number'          => 'Bed 12',
            'status'              => PatientAdmission::STATUS_ADMITTED,
            'admitted_at'         => now()->subDays(2),
            'notes'               => 'Admitted for Stage 4 CKD volume overload and hypertension management.',
        ]);

        $this->outpatientA = Patient::create([
            'patient_no'    => 'PAT-COUT-' . rand(10000, 99999),
            'first_name'    => 'Maria',
            'last_name'     => 'Clara',
            'date_of_birth' => '1988-03-10',
            'gender'        => 'Female',
            'patient_type'  => 'Outpatient',
        ]);

        $this->patientB = Patient::create([
            'patient_no'    => 'PAT-CB-' . rand(10000, 99999),
            'first_name'    => 'Victor',
            'last_name'     => 'Salazar',
            'date_of_birth' => '1965-11-04',
            'gender'        => 'Male',
            'patient_type'  => 'Inpatient',
        ]);

        // Restrict patientB exclusively to doctorB
        Appointment::create([
            'appointment_no'   => 'APT-CB-' . strtoupper($uniq),
            'patient_id'       => $this->patientB->id,
            'doctor_id'        => $this->doctorB->id,
            'department'       => 'Cardiology',
            'scheduled_at'     => now()->addDay(),
            'duration_minutes' => 30,
            'type'             => 'In-Person Consultation',
            'status'           => 'Confirmed',
            'reason'           => 'Heart failure follow-up',
        ]);
    }

    private function ensureRolesAndPermissions(): void
    {
        $roles = [
            ['name' => 'Super Administrator',  'slug' => 'super_admin', 'dashboard_route' => 'super-admin.dashboard'],
            ['name' => 'System Administrator', 'slug' => 'admin',       'dashboard_route' => 'admin.dashboard'],
            ['name' => 'Doctor',               'slug' => 'doctor',      'dashboard_route' => 'doctor.dashboard'],
            ['name' => 'Dietitian',            'slug' => 'dietitian',   'dashboard_route' => 'diet.dashboard'],
        ];

        foreach ($roles as $r) {
            Role::firstOrCreate(['slug' => $r['slug']], $r);
        }

        $permissions = [
            ['slug' => 'dnms.requests.view',      'name' => 'View Diet Requests',          'module' => 'DNMS'],
            ['slug' => 'dnms.requests.create',    'name' => 'Create Diet Requests',        'module' => 'DNMS'],
            ['slug' => 'dnms.requests.manage',    'name' => 'Manage Own Diet Requests',    'module' => 'DNMS'],
            ['slug' => 'dnms.plans.view',         'name' => 'View Diet Plans',             'module' => 'DNMS'],
            ['slug' => 'dnms.plans.create',       'name' => 'Create Diet Plans',           'module' => 'DNMS'],
            ['slug' => 'dnms.plans.update',       'name' => 'Update Diet Plans',           'module' => 'DNMS'],
            ['slug' => 'dnms.plans.complete',     'name' => 'Complete Diet Plans',         'module' => 'DNMS'],
            ['slug' => 'dnms.reports.view',       'name' => 'View Nutrition Reports',      'module' => 'DNMS'],
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['slug' => $perm['slug']], $perm);
        }
    }

    private function createUserWithRole(string $roleSlug, string $email, string $name): User
    {
        $user = User::create([
            'name'        => $name,
            'email'       => $email,
            'password'    => bcrypt('Secr3t!P@ssword2026'),
            'employee_id' => 'EMP-' . rand(10000, 99999),
            'department'  => 'Clinical Nutrition & Medicine',
            'is_active'   => true,
        ]);
        $user->roles()->attach(Role::where('slug', $roleSlug)->firstOrFail()->id);

        return $user;
    }

    private function validClinicalPayload(Patient $patient, array $overrides = []): array
    {
        return array_merge([
            'patient_id'                 => $patient->id,
            'diet_type'                  => 'Renal',
            'food_texture'               => 'Soft & Bite-Sized',
            'fluid_consistency'          => 'Mildly Thick',
            'fluid_restriction_ml'       => 1500,
            'feeding_instructions'       => ['Small Frequent Meals', 'Aspiration Precautions'],
            'feeding_instructions_other' => null,
            'additional_allergies'       => ['Peanuts'],
            'food_intolerances'          => ['Lactose Intolerance'],
            'food_restrictions_list'     => ['Low Potassium', 'No Added Salt'],
            'clinical_indication'        => 'Stage 4 CKD with fluid overload and mild dysphagia',
            'clinical_notes'             => 'Monitor daily weight and serum potassium levels.',
            'nutrition_considerations'   => 'Decreased oral intake over the past 3 days.',
            'effective_at'               => '2026-12-03T07:30',
            'duration_type'              => 'Specify End Date',
            'end_date'                   => '2026-12-10',
            'review_date'                => '2026-12-06',
        ], $overrides);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 1. FORM STRUCTURE & PATIENT CONTEXT LIVE RETRIEVAL
    // ════════════════════════════════════════════════════════════════════════

    public function test_doctor_can_open_upgraded_clinical_diet_order_form_with_all_five_sections_and_diet_types(): void
    {
        $response = $this->actingAs($this->doctorA)
            ->get(route('diet.requests.create'))
            ->assertOk();

        // Five clinical sections & searchable patient autocomplete
        $response
            ->assertSee('Patient Information &amp; Active Encounter', false)
            ->assertSee('Diet Order')
            ->assertSee('Patient Dietary Safety')
            ->assertSee('Clinical Information')
            ->assertSee('Order Schedule')
            ->assertSee('id="diet-patient-search"', false)
            ->assertSee('id="diet-patient-dropdown"', false)
            ->assertSee($this->inpatientA->patient_no)
            ->assertSee($this->outpatientA->patient_no)
            ->assertDontSee($this->patientB->patient_no);

        // All 12 authorized hospital diet types
        foreach (DietRequest::DIET_TYPES as $dietType) {
            $response->assertSee($dietType);
        }

        // Strict dietary safety separation labels
        $response
            ->assertSee('Documented Patient Food Allergies')
            ->assertSee('Additional Food Allergies')
            ->assertSee('Food Intolerances')
            ->assertSee('Food Restrictions');
    }

    public function test_patient_context_endpoint_resolves_admission_outpatient_allergies_and_enforces_security(): void
    {
        // Seed prior diet order with documented allergy on inpatientA
        DietRequest::create([
            'request_no'           => 'DR-HIST-' . strtoupper(uniqid()),
            'patient_id'           => $this->inpatientA->id,
            'doctor_id'            => $this->doctorA->id,
            'diet_type'            => 'Low-Sodium',
            'allergies'            => 'Shellfish',
            'documented_allergies' => ['Shellfish'],
            'status'               => 'Completed',
            'requested_at'         => now()->subDays(10),
        ]);

        // Admitted inpatient context
        $inpatientJson = $this->actingAs($this->doctorA)
            ->getJson(route('diet.requests.patient-context', $this->inpatientA))
            ->assertOk()
            ->assertJsonPath('admission.is_admitted', true)
            ->assertJsonPath('admission.admission_no', $this->activeAdmissionA->admission_no)
            ->assertJsonPath('admission.status', 'Admitted')
            ->assertJsonPath('documented_allergies', ['Shellfish']);

        $this->assertStringContainsString('Medical Ward 3B', (string) $inpatientJson->json('admission.ward_room'));
        $this->assertStringContainsString('Bed 12', (string) $inpatientJson->json('admission.ward_room'));
        $this->assertNotEmpty($inpatientJson->json('diagnosis_suggestion'));

        // Outpatient (no active admission) context
        $this->actingAs($this->doctorA)
            ->getJson(route('diet.requests.patient-context', $this->outpatientA))
            ->assertOk()
            ->assertJsonPath('admission.is_admitted', false)
            ->assertJsonPath('admission.admission_no', null)
            ->assertJsonPath('documented_allergies', []);

        // Unauthorized patient (exclusively under doctorB) -> 403
        $this->actingAs($this->doctorA)
            ->getJson(route('diet.requests.patient-context', $this->patientB))
            ->assertForbidden();

        // Non-doctor roles -> 403
        foreach ([$this->dietitian, $this->admin, $this->superAdmin] as $nonDoctor) {
            $this->actingAs($nonDoctor)
                ->getJson(route('diet.requests.patient-context', $this->inpatientA))
                ->assertForbidden();
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // 2. COMPLETE CLINICAL DIET ORDER SUBMISSION & DATA INTEGRITY
    // ════════════════════════════════════════════════════════════════════════

    public function test_doctor_can_submit_complete_clinical_diet_order_and_preserve_effective_time_and_documented_allergies(): void
    {
        $priorOrder = DietRequest::create([
            'request_no'           => 'DR-PRIOR-' . strtoupper(uniqid()),
            'patient_id'           => $this->inpatientA->id,
            'doctor_id'            => $this->doctorA->id,
            'diet_type'            => 'Regular',
            'allergies'            => 'Shellfish',
            'documented_allergies' => ['Shellfish'],
            'status'               => 'Completed',
            'requested_at'         => now()->subDays(15),
        ]);

        $payload = $this->validClinicalPayload($this->inpatientA, [
            'feeding_instructions'       => ['Small Frequent Meals', 'Aspiration Precautions', 'Other Clinical Instructions'],
            'feeding_instructions_other' => 'Keep head of bed elevated 45 degrees for 30 minutes after meals',
        ]);

        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), $payload)
            ->assertRedirect(route('diet.requests.index'));

        $order = DietRequest::where('patient_id', $this->inpatientA->id)
            ->where('id', '!=', $priorOrder->id)
            ->latest('id')
            ->firstOrFail();

        // Encounter auto-resolved authoritatively from PatientAdmission
        $this->assertSame($this->activeAdmissionA->id, $order->patient_admission_id);
        $this->assertSame($this->activeAdmissionA->admission_no, $order->admission_no);
        $this->assertSame('Admitted', $order->encounter_status);
        $this->assertStringContainsString('Medical Ward 3B', (string) $order->ward_room_bed);

        // Diet order specifics
        $this->assertSame('Renal', $order->diet_type);
        $this->assertSame('Soft & Bite-Sized', $order->food_texture);
        $this->assertSame('Mildly Thick', $order->fluid_consistency);
        $this->assertSame(1500, $order->fluid_restriction_ml);
        $this->assertEqualsCanonicalizing(
            ['Small Frequent Meals', 'Aspiration Precautions', 'Other Clinical Instructions'],
            $order->feeding_instructions
        );
        $this->assertSame(
            'Keep head of bed elevated 45 degrees for 30 minutes after meals',
            $order->feeding_instructions_other
        );
        $this->assertFalse((bool) $order->is_npo);

        // Dietary safety strictly separated & prior documented allergies preserved without overwriting
        $this->assertSame(['Shellfish'], $order->documented_allergies);
        $this->assertSame(['Peanuts'], $order->additional_allergies);
        $this->assertSame(['Lactose Intolerance'], $order->food_intolerances);
        $this->assertSame(['Low Potassium', 'No Added Salt'], $order->food_restrictions_list);
        $this->assertStringContainsString('Shellfish', (string) $order->allergies);
        $this->assertStringContainsString('Peanuts', (string) $order->allergies);
        $this->assertSame('Shellfish', $priorOrder->fresh()->allergies);
        $this->assertSame(['Shellfish'], $priorOrder->fresh()->documented_allergies);

        // Clinical info & exact effective date/time preserved (NOT overwritten by submission time)
        $this->assertSame('Stage 4 CKD with fluid overload and mild dysphagia', $order->clinical_indication);
        $this->assertSame('Monitor daily weight and serum potassium levels.', $order->clinical_notes);
        $this->assertSame('Decreased oral intake over the past 3 days.', $order->nutrition_considerations);
        $this->assertSame('2026-12-03 07:30:00', $order->effective_at->format('Y-m-d H:i:s'));
        $this->assertSame('Specify End Date', $order->duration_type);
        $this->assertSame('2026-12-10', $order->end_date->format('Y-m-d'));
        $this->assertSame('2026-12-06', $order->review_date->format('Y-m-d'));

        // Audit log & Dietitian notification
        $this->assertTrue(ActivityLog::where('action', 'Diet Request Created')
            ->where('loggable_id', $order->id)
            ->where('user_id', $this->doctorA->id)
            ->exists());

        $this->assertTrue(Notification::where('user_id', $this->dietitian->id)
            ->where('type', 'dnms_diet_request_created')
            ->where('message', 'like', '%' . $order->request_no . '%')
            ->exists());
    }

    // ════════════════════════════════════════════════════════════════════════
    // 3. SERVER-SIDE CLINICAL VALIDATION & CONFLICT REJECTION
    // ════════════════════════════════════════════════════════════════════════

    public function test_clinical_validation_rejects_missing_fields_invalid_dates_non_positive_fluid_and_conflicts(): void
    {
        // Missing required fields
        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), [])
            ->assertSessionHasErrors([
                'patient_id',
                'diet_type',
                'clinical_indication',
                'effective_at',
                'duration_type',
            ]);

        // Invalid diet type
        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), $this->validClinicalPayload($this->inpatientA, [
                'diet_type' => 'Keto Experimental',
            ]))
            ->assertSessionHasErrors('diet_type');

        // Zero and negative fluid restriction
        foreach ([0, -250] as $invalidMl) {
            $this->actingAs($this->doctorA)
                ->post(route('diet.requests.store'), $this->validClinicalPayload($this->inpatientA, [
                    'fluid_restriction_ml' => $invalidMl,
                ]))
                ->assertSessionHasErrors('fluid_restriction_ml');
        }

        // Specify End Date without end_date
        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), $this->validClinicalPayload($this->inpatientA, [
                'duration_type' => 'Specify End Date',
                'end_date'      => null,
            ]))
            ->assertSessionHasErrors('end_date');

        // End date equal to or earlier than effective date
        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), $this->validClinicalPayload($this->inpatientA, [
                'effective_at'  => '2026-12-05T08:00',
                'duration_type' => 'Specify End Date',
                'end_date'      => '2026-12-05',
            ]))
            ->assertSessionHasErrors('end_date');

        // Review date earlier than effective date
        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), $this->validClinicalPayload($this->inpatientA, [
                'effective_at' => '2026-12-05T08:00',
                'review_date'  => '2026-12-04',
            ]))
            ->assertSessionHasErrors('review_date');

        // Conflicting Clear Liquid + Regular solid food texture
        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), $this->validClinicalPayload($this->inpatientA, [
                'diet_type'    => 'Clear Liquid',
                'food_texture' => 'Regular',
            ]))
            ->assertSessionHasErrors('food_texture');

        // Other Clinical Instructions checked without detail text
        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), $this->validClinicalPayload($this->inpatientA, [
                'feeding_instructions'       => ['Other Clinical Instructions'],
                'feeding_instructions_other' => '',
            ]))
            ->assertSessionHasErrors('feeding_instructions_other');
    }

    // ════════════════════════════════════════════════════════════════════════
    // 4. NPO (NOTHING BY MOUTH) CLINICAL SAFETY & WORKFLOW ENFORCEMENT
    // ════════════════════════════════════════════════════════════════════════

    public function test_npo_validation_blocks_conflicting_oral_options_and_requires_discontinuation_plan(): void
    {
        $baseNpo = [
            'patient_id'               => $this->inpatientA->id,
            'diet_type'                => DietRequest::NPO_DIET_TYPE,
            'clinical_indication'      => 'Pre-operative fasting prior to laparoscopic cholecystectomy',
            'effective_at'             => '2026-12-03T00:00',
            'duration_type'            => 'Until Discontinued',
            'npo_discontinuation_plan' => 'Resume clear liquids after post-op clearance by attending surgeon',
        ];

        // Reject NPO with food_texture
        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), array_merge($baseNpo, [
                'food_texture' => 'Soft & Bite-Sized',
            ]))
            ->assertSessionHasErrors('food_texture');

        // Reject NPO with fluid_consistency
        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), array_merge($baseNpo, [
                'fluid_consistency' => 'Regular Liquids',
            ]))
            ->assertSessionHasErrors('fluid_consistency');

        // Reject NPO with oral feeding instructions
        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), array_merge($baseNpo, [
                'feeding_instructions' => ['Small Frequent Meals'],
            ]))
            ->assertSessionHasErrors('feeding_instructions');

        // Reject NPO Until Discontinued without discontinuation plan
        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), array_merge($baseNpo, [
                'npo_discontinuation_plan' => '',
            ]))
            ->assertSessionHasErrors('npo_discontinuation_plan');
    }

    public function test_valid_npo_order_alerts_dietitian_blocks_diet_plan_and_meals_and_allows_only_doctor_discontinue(): void
    {
        $npoPayload = [
            'patient_id'               => $this->inpatientA->id,
            'diet_type'                => DietRequest::NPO_DIET_TYPE,
            'clinical_indication'      => 'Acute pancreatitis — strict bowel rest',
            'clinical_notes'           => 'IV hydration ongoing; reassess serum amylase in 24 hours.',
            'effective_at'             => '2026-12-02T22:00',
            'duration_type'            => 'Until Discontinued',
            'npo_discontinuation_plan' => 'Discontinue when abdominal pain resolves and lipase trends down.',
        ];

        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), $npoPayload)
            ->assertRedirect(route('diet.requests.index'));

        $npoOrder = DietRequest::where('patient_id', $this->inpatientA->id)
            ->where('is_npo', true)
            ->latest('id')
            ->firstOrFail();

        $this->assertTrue($npoOrder->isNpoOrder());
        $this->assertNull($npoOrder->food_texture);
        $this->assertNull($npoOrder->fluid_consistency);
        $this->assertSame('2026-12-02 22:00:00', $npoOrder->effective_at->format('Y-m-d H:i:s'));

        // Activity log & urgent NPO notification to Dietitian
        $this->assertTrue(ActivityLog::where('action', 'NPO Diet Order Created')
            ->where('loggable_id', $npoOrder->id)
            ->where('user_id', $this->doctorA->id)
            ->exists());

        $this->assertTrue(Notification::where('user_id', $this->dietitian->id)
            ->where('type', 'dnms_npo_order')
            ->where('message', 'like', '%' . $npoOrder->request_no . '%')
            ->exists());

        // Dietitian cannot create an ordinary Diet Plan for an active NPO order (both GET create and POST store)
        $this->actingAs($this->dietitian)
            ->get(route('diet.plans.create', ['diet_request_id' => $npoOrder->id]))
            ->assertRedirect(route('diet.requests.show', $npoOrder))
            ->assertSessionHasErrors('diet_request_id');

        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.store'), [
                'diet_request_id' => $npoOrder->id,
                'plan_details'    => 'Attempted standard three meal tray service for NPO patient.',
                'start_date'      => now()->toDateString(),
            ])
            ->assertSessionHasErrors('diet_request_id');

        $this->assertNull(DietPlan::where('diet_request_id', $npoOrder->id)->first());

        // Even if a DietPlan existed historically for this NPO request, oral meal scheduling is blocked
        $syntheticPlan = DietPlan::create([
            'plan_no'         => 'DP-NPO-GUARD-' . strtoupper(uniqid()),
            'diet_request_id' => $npoOrder->id,
            'patient_id'      => $this->inpatientA->id,
            'dietitian_id'    => $this->dietitian->id,
            'plan_details'    => 'Historical plan prior to NPO escalation',
            'status'          => 'Active',
            'start_date'      => now()->toDateString(),
        ]);

        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.meals.store', $syntheticPlan), [
                'meal_type'      => 'Breakfast',
                'scheduled_date' => now()->toDateString(),
                'menu_items'     => 'Oatmeal and milk',
            ])
            ->assertStatus(422);

        // Dietitian, Admin, Super Admin, and another Doctor CANNOT discontinue Doctor A's NPO order
        foreach ([$this->dietitian, $this->admin, $this->superAdmin, $this->doctorB] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)
                ->patch(route('diet.requests.discontinue', $npoOrder), [
                    'discontinued_reason' => 'Unauthorized attempt to lift NPO',
                ])
                ->assertForbidden();
        }

        // Originating Doctor must provide a mandatory reason to discontinue NPO
        $this->actingAs($this->doctorA)
            ->patch(route('diet.requests.discontinue', $npoOrder), [
                'discontinued_reason' => '',
            ])
            ->assertSessionHasErrors('discontinued_reason');

        // Originating Doctor discontinues NPO with valid clinical reason
        $this->actingAs($this->doctorA)
            ->from(route('diet.requests.show', $npoOrder))
            ->patch(route('diet.requests.discontinue', $npoOrder), [
                'discontinued_reason' => 'Abdominal pain resolved; bowel sounds present, transitioning to clear liquids.',
            ])
            ->assertRedirect(route('diet.requests.show', $npoOrder));

        $npoOrder->refresh();
        $this->assertSame('Discontinued', $npoOrder->status);
        $this->assertSame($this->doctorA->id, $npoOrder->discontinued_by);
        $this->assertNotNull($npoOrder->discontinued_at);
        $this->assertStringContainsString('bowel sounds present', (string) $npoOrder->discontinued_reason);

        $this->assertTrue(ActivityLog::where('action', 'NPO Order Discontinued')
            ->where('loggable_id', $npoOrder->id)
            ->where('user_id', $this->doctorA->id)
            ->exists());

        $this->assertTrue(Notification::where('user_id', $this->dietitian->id)
            ->where('type', 'dnms_npo_discontinued')
            ->where('message', 'like', '%' . $npoOrder->request_no . '%')
            ->exists());
    }

    // ════════════════════════════════════════════════════════════════════════
    // 5. DIETITIAN REVIEW WORKFLOW & ROLE SEPARATION
    // ════════════════════════════════════════════════════════════════════════

    public function test_dietitian_review_workflow_preserves_clinical_fields_and_supports_clarification_accept_and_reject(): void
    {
        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), $this->validClinicalPayload($this->inpatientA))
            ->assertRedirect(route('diet.requests.index'));

        $order = DietRequest::where('patient_id', $this->inpatientA->id)->latest('id')->firstOrFail();

        // Dietitian sees complete clinical order details on show page
        $this->actingAs($this->dietitian)
            ->get(route('diet.requests.show', $order))
            ->assertOk()
            ->assertSee('Soft &amp; Bite-Sized', false)
            ->assertSee('Mildly Thick')
            ->assertSee('1,500 mL / 24 hours')
            ->assertSee('Lactose Intolerance')
            ->assertSee('Low Potassium')
            ->assertSee('Stage 4 CKD with fluid overload and mild dysphagia')
            ->assertSee('Dietitian Order Review');

        // Doctor CANNOT submit Dietitian review decision
        $this->actingAs($this->doctorA)
            ->patch(route('diet.requests.review', $order), [
                'decision'     => 'Accepted',
                'review_notes' => 'Doctor should not review own order',
            ])
            ->assertForbidden();

        // Returning for Clarification requires notes
        $this->actingAs($this->dietitian)
            ->patch(route('diet.requests.review', $order), [
                'decision'     => 'Returned for Clarification',
                'review_notes' => '',
            ])
            ->assertSessionHasErrors('review_notes');

        // Dietitian returns order for clarification — clinical fields stay intact
        $this->actingAs($this->dietitian)
            ->from(route('diet.requests.show', $order))
            ->patch(route('diet.requests.review', $order), [
                'decision'     => 'Returned for Clarification',
                'review_notes' => 'Please confirm whether fluid restriction includes IV medications.',
            ])
            ->assertRedirect(route('diet.requests.show', $order));

        $order->refresh();
        $this->assertSame('Returned for Clarification', $order->status);
        $this->assertSame($this->dietitian->id, $order->reviewed_by);
        $this->assertSame('Renal', $order->diet_type);
        $this->assertSame(1500, $order->fluid_restriction_ml);

        // Doctor receives clarification notification and updates the returned order (resubmits to Pending)
        $this->assertTrue(Notification::where('user_id', $this->doctorA->id)
            ->where('type', 'dnms_request_returned_for_clarification')
            ->exists());

        $this->actingAs($this->doctorA)
            ->get(route('diet.requests.edit', $order))
            ->assertOk()
            ->assertSee('Dietitian Clarification Request');

        $this->actingAs($this->doctorA)
            ->put(route('diet.requests.update', $order), $this->validClinicalPayload($this->inpatientA, [
                'clinical_notes' => '1500 mL total oral fluid allowance; IV medications tracked separately.',
            ]))
            ->assertRedirect(route('diet.requests.show', $order));

        $order->refresh();
        $this->assertSame('Pending', $order->status);

        // Dietitian accepts the clarified order
        $this->actingAs($this->dietitian)
            ->from(route('diet.requests.show', $order))
            ->patch(route('diet.requests.review', $order), [
                'decision'     => 'Accepted',
                'review_notes' => 'Order clear; proceeding with renal nutrition assessment and diet plan.',
            ])
            ->assertRedirect(route('diet.requests.show', $order));

        $order->refresh();
        $this->assertSame('Accepted', $order->status);

        // Dietitian can now create a Diet Plan from the Accepted non-NPO order
        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.store'), [
                'diet_request_id'  => $order->id,
                'assessment_notes' => 'Renal nutritional assessment completed.',
                'plan_details'     => 'Low-potassium, low-sodium renal soft & bite-sized meals with 1500mL fluid budget.',
                'start_date'       => now()->toDateString(),
            ])
            ->assertRedirect();

        $this->assertSame('Active', $order->fresh()->status);

        // Separate order rejected by Dietitian cannot receive a Diet Plan
        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), $this->validClinicalPayload($this->outpatientA, [
                'diet_type' => 'Cardiac',
            ]))
            ->assertRedirect(route('diet.requests.index'));

        $secondOrder = DietRequest::where('patient_id', $this->outpatientA->id)->latest('id')->firstOrFail();

        $this->actingAs($this->dietitian)
            ->from(route('diet.requests.show', $secondOrder))
            ->patch(route('diet.requests.review', $secondOrder), [
                'decision'     => 'Rejected',
                'review_notes' => 'Duplicate order; patient already has active outpatient cardiac plan.',
            ])
            ->assertRedirect(route('diet.requests.show', $secondOrder));

        $this->assertSame('Rejected', $secondOrder->fresh()->status);

        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.store'), [
                'diet_request_id' => $secondOrder->id,
                'plan_details'    => 'Should fail because request was rejected.',
                'start_date'      => now()->toDateString(),
            ])
            ->assertSessionHasErrors('diet_request_id');
    }

    // ════════════════════════════════════════════════════════════════════════
    // 6. ADMIN & SUPER ADMIN STRICT READ-ONLY MONITORING
    // ════════════════════════════════════════════════════════════════════════

    public function test_admin_and_super_admin_remain_strictly_read_only_on_all_upgraded_dnms_endpoints(): void
    {
        $this->actingAs($this->doctorA)
            ->post(route('diet.requests.store'), $this->validClinicalPayload($this->inpatientA))
            ->assertRedirect(route('diet.requests.index'));

        $order = DietRequest::where('patient_id', $this->inpatientA->id)->latest('id')->firstOrFail();

        foreach ([$this->admin, $this->superAdmin] as $observer) {
            // Read-only monitoring works and hides mutation forms
            $this->actingAs($observer)
                ->get(route('diet.requests.show', $order))
                ->assertOk()
                ->assertSee($order->request_no)
                ->assertSee('Stage 4 CKD with fluid overload and mild dysphagia')
                ->assertDontSee('Submit Review Decision')
                ->assertDontSee('Discontinue Order');

            // All mutations strictly return 403 Forbidden
            $this->actingAs($observer)
                ->getJson(route('diet.requests.patient-context', $this->inpatientA))
                ->assertForbidden();

            $this->actingAs($observer)
                ->post(route('diet.requests.store'), $this->validClinicalPayload($this->inpatientA))
                ->assertForbidden();

            $this->actingAs($observer)
                ->put(route('diet.requests.update', $order), $this->validClinicalPayload($this->inpatientA))
                ->assertForbidden();

            $this->actingAs($observer)
                ->patch(route('diet.requests.review', $order), [
                    'decision'               => 'Accepted',
                    'dietitian_review_notes' => 'Should be forbidden',
                ])
                ->assertForbidden();

            $this->actingAs($observer)
                ->patch(route('diet.requests.discontinue', $order), [
                    'discontinued_reason' => 'Should be forbidden',
                ])
                ->assertForbidden();

            $this->actingAs($observer)
                ->delete(route('diet.requests.destroy', $order))
                ->assertForbidden();
        }
    }
}
