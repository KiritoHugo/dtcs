<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\DietaryCoordinationLog;
use App\Models\DietPlan;
use App\Models\DietRequest;
use App\Models\MealSchedule;
use App\Models\Notification;
use App\Models\NutritionAssessment;
use App\Models\Patient;
use App\Models\PatientAdmission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Revised 2-Role Clinical DNMS Workflow & Sidebar Verification Suite:
 *  - Only TWO operational roles: Doctor + Dietitian (no DNMS Staff / Kitchen / Delivery module)
 *  - Versioned Initial & Follow-Up Nutrition Assessments (preserving history, no fabricated anthropometric data)
 *  - Integrated Dietary Coordination & Current Patient Diet List inside Diet Plans & Meals
 *  - NPO Safety: automatic Held (NPO) flagging of non-served meals, preserving served meals,
 *    blocking ordinary meal activation/scheduling, Doctor-only discontinuation, no auto-resume of held meals
 *  - Clean Sidebar Separation & Read-Only Admin / Super Admin Oversight
 */
class DnmsCompleteWorkflowAndSidebarTest extends TestCase
{
    use DatabaseTransactions;

    protected User $doctor;
    protected User $dietitian;
    protected User $admin;
    protected User $superAdmin;
    protected Patient $patient;
    protected PatientAdmission $admission;

    protected function setUp(): void
    {
        parent::setUp();

        $uniq = uniqid();

        $this->doctor     = $this->createUserWithRole('doctor', "rev_doc_{$uniq}@dtcs.test", 'Dr. Gabriel Cruz');
        $this->dietitian  = $this->createUserWithRole('dietitian', "rev_diet_{$uniq}@dtcs.test", 'RND Teresa Lim');
        $this->admin      = $this->createUserWithRole('admin', "rev_adm_{$uniq}@dtcs.test", 'Admin Monitor');
        $this->superAdmin = $this->createUserWithRole('super_admin', "rev_sa_{$uniq}@dtcs.test", 'Super Admin Monitor');

        $this->patient = Patient::create([
            'patient_no'    => 'PAT-REV-' . rand(10000, 99999),
            'first_name'    => 'Lorenzo',
            'last_name'     => 'Mendoza',
            'date_of_birth' => '1970-08-20',
            'gender'        => 'Male',
            'patient_type'  => 'Inpatient',
            'ward_room'     => 'Ward 4A - Bed 08',
        ]);

        $this->admission = PatientAdmission::create([
            'admission_no'        => 'ADM-REV-' . strtoupper($uniq),
            'patient_id'          => $this->patient->id,
            'attending_doctor_id' => $this->doctor->id,
            'ward'                => 'Ward 4A',
            'bed_number'          => 'Bed 08',
            'status'              => PatientAdmission::STATUS_ADMITTED,
            'admitted_at'         => now()->subDay(),
            'notes'               => 'Congestive heart failure and hypertension.',
        ]);
    }

    private function createUserWithRole(string $slug, string $email, string $name): User
    {
        $role = Role::where('slug', $slug)->firstOrFail();

        $user = User::create([
            'name'        => $name,
            'email'       => $email,
            'password'    => bcrypt('Secr3t!P@ssword2026'),
            'employee_id' => 'EMP-' . rand(100000, 999999),
            'department'  => 'DNMS',
            'is_active'   => true,
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    private function doctorOrderPayload(array $overrides = []): array
    {
        return array_merge([
            'patient_id'             => $this->patient->id,
            'diet_type'              => 'Cardiac',
            'food_texture'           => 'Soft & Bite-Sized',
            'fluid_consistency'      => 'Regular Liquids',
            'fluid_restriction_ml'   => 1500,
            'additional_allergies'   => ['Shellfish'],
            'food_intolerances'      => ['Lactose Intolerance'],
            'food_restrictions_list' => ['No Added Salt'],
            'clinical_indication'    => 'CHF NYHA Class III with mild fluid retention',
            'clinical_notes'         => 'Strict 2g sodium cap and daily fluid tracking.',
            'effective_at'           => now()->format('Y-m-d\TH:i'),
            'duration_type'          => 'Until Discontinued',
        ], $overrides);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 1. COMPLETE 6-STEP CLINICAL WORKFLOW (DOCTOR + DIETITIAN ONLY)
    // ════════════════════════════════════════════════════════════════════════

    public function test_complete_six_step_doctor_and_dietitian_clinical_nutrition_workflow(): void
    {
        // Step 1: Doctor submits clinical diet order
        $this->actingAs($this->doctor)
            ->post(route('diet.requests.store'), $this->doctorOrderPayload())
            ->assertRedirect(route('diet.requests.index'));

        $order = DietRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();
        $this->assertSame('Pending', $order->status);

        // Step 2: Dietitian reviews & accepts order
        $this->actingAs($this->dietitian)
            ->patch(route('diet.requests.review', $order), [
                'decision'     => 'Accepted',
                'review_notes' => 'Reviewed cardiac order, allergies, and 1500mL fluid cap.',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('Accepted', $order->status);
        $this->assertSame($this->dietitian->id, $order->reviewed_by);

        // Step 3: Dietitian records Initial Nutrition Assessment (with real weight & height -> BMI computed)
        $this->actingAs($this->dietitian)
            ->post(route('diet.requests.assessments.store', $order), [
                'assessment_type'          => 'Initial',
                'medical_dietary_history'  => 'CHF with reduced appetite past 3 days; no shellfish.',
                'weight_kg'                => 72.0,
                'height_cm'                => 170.0,
                'nutritional_requirements' => '1800 kcal/day, 75g protein, 1500 mL/day fluid limit.',
                'nutrition_concerns'       => 'Moderate sodium sensitivity and fluid overload risk.',
                'assessment_findings'      => 'Mild bilateral edema; fair oral intake at 65% of needs.',
                'recommendations'          => 'Initiate soft cardiac 1800 kcal diet with strict shellfish avoidance.',
            ])
            ->assertRedirect(route('diet.requests.show', $order));

        $initialAssessment = NutritionAssessment::where('diet_request_id', $order->id)->firstOrFail();
        $this->assertSame('Initial', $initialAssessment->assessment_type);
        $this->assertEquals(24.91, (float) $initialAssessment->bmi);

        // Step 4: Dietitian creates Draft diet plan, activates it, and schedules meals
        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.store'), [
                'diet_request_id'          => $order->id,
                'save_mode'                => 'Draft',
                'plan_details'             => 'Soft low-sodium cardiac meal plan (strictly shellfish-free).',
                'portion_guidelines'       => '1 cup steamed rice, 90g lean chicken, soft vegetables.',
                'preparation_instructions' => 'Steam only, zero added salt, no shellfish cross-contact.',
                'total_calories'           => 1800,
                'protein_grams'            => 75,
                'carb_grams'               => 225,
                'fat_grams'                => 60,
                'start_date'               => now()->toDateString(),
            ])
            ->assertRedirect();

        $plan = DietPlan::where('diet_request_id', $order->id)->firstOrFail();
        $this->assertSame('Draft', $plan->status);

        // Activate Draft plan
        $this->actingAs($this->dietitian)
            ->patch(route('diet.plans.activate', $plan))
            ->assertRedirect(route('diet.plans.show', $plan));

        $plan->refresh();
        $order->refresh();
        $this->assertSame('Active', $plan->status);
        $this->assertSame('Active', $order->status);

        // Duplicate plan prevention for same clinical order
        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.store'), [
                'diet_request_id' => $order->id,
                'plan_details'    => 'Duplicate plan attempt',
                'start_date'      => now()->toDateString(),
            ])
            ->assertSessionHasErrors('diet_request_id');

        // Schedule meals (all 6 standard meal types supported)
        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.meals.store', $plan), [
                'meal_date'                => now()->toDateString(),
                'scheduled_time'           => '07:30',
                'meal_type'                => 'Breakfast',
                'menu'                     => 'Oatmeal with poached egg whites and banana',
                'portion_size'             => '1 bowl + 2 egg whites',
                'preparation_instructions' => 'No salt, no shellfish',
                'calories'                 => 420,
            ])
            ->assertRedirect();

        // Step 5: Dietitian records Dietary Coordination integrated under Diet Plans & Meals
        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.coordination.store', $plan), [
                'coordination_status'          => 'Coordinated with Food Service',
                'food_service_notes'           => 'Endorsed active Cardiac soft diet list for Ward 4A Bed 08 to hospital food service.',
                'special_instructions_summary' => 'Strict shellfish allergy; 1500 mL/day fluid limit.',
            ])
            ->assertRedirect(route('diet.plans.show', $plan));

        $plan->refresh();
        $this->assertSame('Coordinated with Food Service', $plan->coordination_status);
        $this->assertNotNull($plan->last_coordinated_at);
        $this->assertSame($this->dietitian->id, $plan->last_coordinated_by);
        $this->assertDatabaseHas('dietary_coordination_logs', [
            'diet_plan_id'        => $plan->id,
            'coordination_status' => 'Coordinated with Food Service',
            'dietitian_id'        => $this->dietitian->id,
        ]);

        // Verify integrated Current Patient Diet List inside /diet/plans displays active patient & coordination status
        $this->actingAs($this->dietitian)
            ->get(route('diet.plans.index'))
            ->assertOk()
            ->assertSee('Current Patient Diet List')
            ->assertSee('Mendoza, Lorenzo')
            ->assertSee('Ward 4A')
            ->assertSee('Coordinated with Food Service');

        // Step 6: Dietitian records Follow-Up Nutrition Assessment WITHOUT weight/height (must NOT fabricate BMI)
        // and preserves the Initial Assessment chronologically!
        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.assessments.store', $plan), [
                'assessment_type'     => 'Follow-Up',
                'assessment_findings' => 'Patient tolerating soft cardiac diet well; 85% tray intake.',
                'recommendations'     => 'Continue active cardiac diet plan and re-evaluate in 48 hours.',
            ])
            ->assertRedirect(route('diet.plans.show', $plan));

        $assessments = NutritionAssessment::where('diet_request_id', $order->id)->orderBy('id')->get();
        $this->assertCount(2, $assessments);
        $this->assertSame('Initial', $assessments[0]->assessment_type);
        $this->assertSame('Follow-Up', $assessments[1]->assessment_type);
        $this->assertNull($assessments[1]->weight_kg);
        $this->assertNull($assessments[1]->height_cm);
        $this->assertNull($assessments[1]->bmi);

        // Doctor has read-only visibility of own order, nutrition assessments, and active diet plan
        $this->actingAs($this->doctor)
            ->get(route('diet.requests.show', $order))
            ->assertOk()
            ->assertSee('Clinical Nutrition Assessments')
            ->assertSee('Mild bilateral edema')
            ->assertSee('Patient tolerating soft cardiac diet well');

        $this->actingAs($this->doctor)
            ->get(route('diet.plans.show', $plan))
            ->assertOk()
            ->assertSee('Dietary Coordination')
            ->assertSee('Coordinated with Food Service')
            ->assertDontSee('Record Dietary Coordination Update')
            ->assertDontSee('Record Follow-Up Nutrition Assessment');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->doctor->id,
            'type'    => 'dnms_nutrition_assessment_recorded',
        ]);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 2. REVIEW DECISIONS (RETURN / REJECT REQUIRE REASON) & DOCTOR REVISION
    // ════════════════════════════════════════════════════════════════════════

    public function test_return_and_reject_require_reason_and_doctor_can_revise_and_resubmit(): void
    {
        $this->actingAs($this->doctor)->post(route('diet.requests.store'), $this->doctorOrderPayload());
        $order = DietRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();

        // Missing reason on Return for Clarification -> validation error
        $this->actingAs($this->dietitian)
            ->patch(route('diet.requests.review', $order), [
                'decision'     => 'Returned for Clarification',
                'review_notes' => '',
            ])
            ->assertSessionHasErrors('review_notes');

        // Missing reason on Reject -> validation error
        $this->actingAs($this->dietitian)
            ->patch(route('diet.requests.review', $order), [
                'decision'     => 'Rejected',
                'review_notes' => '',
            ])
            ->assertSessionHasErrors('review_notes');

        // Valid Return for Clarification
        $this->actingAs($this->dietitian)
            ->patch(route('diet.requests.review', $order), [
                'decision'     => 'Returned for Clarification',
                'review_notes' => 'Please clarify target sodium cap and confirm fluid limit.',
            ])
            ->assertRedirect();

        $this->assertSame('Returned for Clarification', $order->fresh()->status);

        // Doctor revises and resubmits returned order -> returns to Pending
        $this->actingAs($this->doctor)
            ->put(route('diet.requests.update', $order), $this->doctorOrderPayload([
                'clinical_notes' => 'Clarified: 2g sodium/day and 1500 mL/day total fluids.',
            ]))
            ->assertRedirect(route('diet.requests.show', $order));

        $this->assertSame('Pending', $order->fresh()->status);

        // Dietitian can also reject with mandatory reason and history is preserved
        $this->actingAs($this->dietitian)
            ->patch(route('diet.requests.review', $order), [
                'decision'     => 'Rejected',
                'review_notes' => 'Duplicate order superseded by updated physician prescription.',
            ])
            ->assertRedirect();

        $this->assertSame('Rejected', $order->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'action'      => 'Diet Request Rejected',
            'loggable_id' => $order->id,
        ]);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 3. SPECIAL NPO SAFETY WORKFLOW (AUTO-HOLD, PRESERVE SERVED, BLOCK MEALS, NO AUTO-RESUME)
    // ════════════════════════════════════════════════════════════════════════

    public function test_npo_workflow_holds_non_served_meals_preserves_served_blocks_new_meals_and_never_auto_resumes(): void
    {
        // Setup existing active regular order + active diet plan with 1 Delivered meal and 1 Pending meal
        $this->actingAs($this->doctor)->post(route('diet.requests.store'), $this->doctorOrderPayload());
        $regularOrder = DietRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();

        $this->actingAs($this->dietitian)->patch(route('diet.requests.review', $regularOrder), ['decision' => 'Accepted']);
        $this->actingAs($this->dietitian)->post(route('diet.plans.store'), [
            'diet_request_id' => $regularOrder->id,
            'plan_details'    => 'Regular cardiac soft meals (shellfish-free).',
            'total_calories'  => 1800,
            'start_date'      => now()->toDateString(),
        ]);
        $existingPlan = DietPlan::where('diet_request_id', $regularOrder->id)->firstOrFail();

        $servedMeal = MealSchedule::create([
            'diet_plan_id'    => $existingPlan->id,
            'meal_type'       => 'Breakfast',
            'meal_date'       => now()->toDateString(),
            'menu'            => 'Served oatmeal breakfast',
            'is_served'       => true,
            'delivery_status' => 'Delivered',
            'delivered_at'    => now()->subHours(2),
        ]);

        $pendingMeal = MealSchedule::create([
            'diet_plan_id'    => $existingPlan->id,
            'meal_type'       => 'Lunch',
            'meal_date'       => now()->toDateString(),
            'menu'            => 'Scheduled steamed chicken lunch',
            'is_served'       => false,
            'delivery_status' => 'Not Dispatched',
        ]);

        // Doctor submits NPO (Nothing by Mouth) order
        $this->actingAs($this->doctor)
            ->post(route('diet.requests.store'), [
                'patient_id'               => $this->patient->id,
                'diet_type'                => DietRequest::NPO_DIET_TYPE,
                'clinical_indication'      => 'Scheduled for emergency surgery; strict NPO',
                'clinical_notes'           => 'Keep IV fluids and IV antibiotics running per physician orders.',
                'effective_at'             => now()->format('Y-m-d\TH:i'),
                'duration_type'            => 'Until Discontinued',
                'npo_discontinuation_plan' => 'Re-evaluate post-op with surgeon before resuming oral intake.',
            ])
            ->assertRedirect(route('diet.requests.index'));

        $npoOrder = DietRequest::where('patient_id', $this->patient->id)
            ->where('diet_type', DietRequest::NPO_DIET_TYPE)
            ->latest('id')
            ->firstOrFail();

        // Non-served pending meal MUST be automatically flagged Held (NPO)
        $pendingMeal->refresh();
        $this->assertSame('Held (NPO)', $pendingMeal->delivery_status);
        $this->assertStringContainsString($npoOrder->request_no, (string) $pendingMeal->delivery_notes);

        // Previously served meal MUST remain strictly untouched
        $servedMeal->refresh();
        $this->assertTrue($servedMeal->is_served);
        $this->assertSame('Delivered', $servedMeal->delivery_status);

        // Dietitian acknowledges / records NPO restriction in nutrition workflow
        $this->actingAs($this->dietitian)
            ->patch(route('diet.requests.acknowledge-npo', $npoOrder), [
                'npo_coordination_notes' => 'Confirmed NPO tray hold with hospital food service for Ward 4A Bed 08.',
            ])
            ->assertRedirect();

        $npoOrder->refresh();
        $this->assertSame($this->dietitian->id, $npoOrder->npo_acknowledged_by);
        $this->assertNotNull($npoOrder->npo_acknowledged_at);
        $this->assertDatabaseHas('dietary_coordination_logs', [
            'diet_request_id'     => $npoOrder->id,
            'coordination_status' => 'NPO Hold Communicated',
        ]);

        // Ordinary meal plan creation for the NPO order is blocked
        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.store'), [
                'diet_request_id' => $npoOrder->id,
                'plan_details'    => 'Attempted ordinary meal plan under NPO',
                'start_date'      => now()->toDateString(),
            ])
            ->assertSessionHasErrors('diet_request_id');

        // Scheduling new ordinary meals on the patient's existing plan is blocked while NPO is active
        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.meals.store', $existingPlan), [
                'meal_date' => now()->toDateString(),
                'meal_type' => 'Dinner',
                'menu'      => 'Steamed fish dinner',
            ])
            ->assertStatus(422);

        // Dietitian CANNOT discontinue NPO (only ordering Doctor can)
        $this->actingAs($this->dietitian)
            ->patch(route('diet.requests.discontinue', $npoOrder), [
                'discontinued_reason' => 'Dietitian attempting NPO lift',
            ])
            ->assertStatus(403);

        // Ordering Doctor discontinues NPO with mandatory clinical reason
        $this->actingAs($this->doctor)
            ->patch(route('diet.requests.discontinue', $npoOrder), [
                'discontinued_reason' => 'Post-operative swallow evaluation passed; ready for clear liquid order.',
            ])
            ->assertRedirect();

        $this->assertSame('Discontinued', $npoOrder->fresh()->status);

        // Discontinuing NPO must NEVER automatically resume previously held meals!
        $pendingMeal->refresh();
        $this->assertSame('Held (NPO)', $pendingMeal->delivery_status);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 4. ROLE BOUNDARIES & SERVER-SIDE HTTP 403 ENFORCEMENT
    // ════════════════════════════════════════════════════════════════════════

    public function test_role_boundaries_enforce_two_role_separation_and_readonly_admin_oversight(): void
    {
        $this->actingAs($this->doctor)->post(route('diet.requests.store'), $this->doctorOrderPayload());
        $order = DietRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();

        $this->actingAs($this->dietitian)->patch(route('diet.requests.review', $order), ['decision' => 'Accepted']);
        $this->actingAs($this->dietitian)->post(route('diet.plans.store'), [
            'diet_request_id' => $order->id,
            'plan_details'    => 'Cardiac soft diet (shellfish-free)',
            'start_date'      => now()->toDateString(),
        ]);
        $plan = DietPlan::where('diet_request_id', $order->id)->firstOrFail();

        // Doctor blocked from Dietitian actions
        $this->actingAs($this->doctor)->patch(route('diet.requests.review', $order), ['decision' => 'Accepted'])->assertStatus(403);
        $this->actingAs($this->doctor)->post(route('diet.requests.assessments.store', $order), [
            'assessment_findings' => 'Doctor cannot write Dietitian assessment',
            'recommendations'     => 'Blocked',
        ])->assertStatus(403);
        $this->actingAs($this->doctor)->post(route('diet.plans.assessments.store', $plan), [
            'assessment_findings' => 'Doctor cannot write plan assessment',
            'recommendations'     => 'Blocked',
        ])->assertStatus(403);
        $this->actingAs($this->doctor)->post(route('diet.plans.coordination.store', $plan), [
            'coordination_status' => 'Coordinated with Food Service',
            'food_service_notes'  => 'Doctor cannot record coordination',
        ])->assertStatus(403);
        $this->actingAs($this->doctor)->post(route('diet.plans.meals.store', $plan), [
            'meal_date' => now()->toDateString(),
            'meal_type' => 'Lunch',
            'menu'      => 'Blocked meal',
        ])->assertStatus(403);

        // Dietitian blocked from Doctor clinical order mutations
        $this->actingAs($this->dietitian)->post(route('diet.requests.store'), $this->doctorOrderPayload())->assertStatus(403);
        $this->actingAs($this->dietitian)->patch(route('diet.requests.cancel', $order), [
            'cancellation_reason' => 'Dietitian cannot cancel clinical order',
        ])->assertStatus(403);
        $this->actingAs($this->dietitian)->patch(route('diet.requests.discontinue', $order), [
            'discontinued_reason' => 'Dietitian cannot discontinue clinical order',
        ])->assertStatus(403);

        // Admin & Super Admin strictly READ-ONLY
        foreach ([$this->admin, $this->superAdmin] as $monitor) {
            $this->actingAs($monitor)->get(route('diet.dashboard'))->assertOk();
            $this->actingAs($monitor)->get(route('diet.requests.index'))->assertOk();
            $this->actingAs($monitor)->get(route('diet.plans.index'))->assertOk();
            $this->actingAs($monitor)->get(route('diet.monitoring'))->assertOk();
            $this->actingAs($monitor)->get(route('reports.diet.activity'))->assertOk();

            $this->actingAs($monitor)->post(route('diet.requests.store'), $this->doctorOrderPayload())->assertStatus(403);
            $this->actingAs($monitor)->patch(route('diet.requests.review', $order), ['decision' => 'Accepted'])->assertStatus(403);
            $this->actingAs($monitor)->post(route('diet.requests.assessments.store', $order), [
                'assessment_findings' => 'Monitor blocked',
                'recommendations'     => 'Monitor blocked',
            ])->assertStatus(403);
            $this->actingAs($monitor)->post(route('diet.plans.coordination.store', $plan), [
                'coordination_status' => 'Coordinated with Food Service',
                'food_service_notes'  => 'Monitor blocked',
            ])->assertStatus(403);
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // 5. SIDEBAR CLEANUP & REMOVAL OF SEPARATE MEAL PREPARATION / DELIVERY MODULES
    // ════════════════════════════════════════════════════════════════════════

    public function test_dietitian_and_admin_sidebars_exclude_meal_preparation_and_dispatch_modules(): void
    {
        // Dietitian sidebar: ONLY Overview, Diet Orders, Diet Plans & Meals, Nutrition Reports
        $this->actingAs($this->dietitian)
            ->get(route('diet.dashboard'))
            ->assertOk()
            ->assertSee('Overview')
            ->assertSee('Diet Orders')
            ->assertSee('Diet Plans &amp; Meals', false)
            ->assertSee('Nutrition Reports')
            ->assertDontSee('MEAL OPERATIONS')
            ->assertDontSee('Meal Preparation')
            ->assertDontSee('Meal Dispatch &amp; Delivery', false);

        // Admin sidebar: DNMS read-only monitoring WITHOUT Meal Preparation / Meal Dispatch & Delivery
        $this->actingAs($this->admin)
            ->get(route('diet.dashboard'))
            ->assertOk()
            ->assertSee('DNMS Overview')
            ->assertSee('Diet Orders')
            ->assertSee('Diet Plans &amp; Meals', false)
            ->assertSee('Nutrition Reports')
            ->assertDontSee('Meal Preparation')
            ->assertDontSee('Meal Dispatch &amp; Delivery', false);

        // Super Admin sidebar: DNMS read-only monitoring WITHOUT Meal Preparation / Meal Dispatch & Delivery
        $this->actingAs($this->superAdmin)
            ->get(route('diet.dashboard'))
            ->assertOk()
            ->assertSee('DNMS Overview')
            ->assertSee('Diet Orders')
            ->assertSee('Diet Plans &amp; Meals', false)
            ->assertSee('Nutrition Reports')
            ->assertDontSee('Meal Preparation')
            ->assertDontSee('Meal Dispatch &amp; Delivery', false);

        // Separate meal preparation / dispatch routes are removed (404)
        $this->actingAs($this->dietitian)->get('/diet/meals')->assertStatus(404);
        $this->actingAs($this->dietitian)->get('/diet/meals/preparation')->assertStatus(404);
        $this->actingAs($this->dietitian)->get('/diet/meals/dispatch')->assertStatus(404);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 6. LEGACY DELIVERED STATUS CLEANUP & HISTORICAL RECORD PRESERVATION
    // ════════════════════════════════════════════════════════════════════════

    public function test_legacy_delivered_badge_is_removed_from_active_ui_while_historical_records_are_preserved(): void
    {
        $this->actingAs($this->doctor)->post(route('diet.requests.store'), $this->doctorOrderPayload());
        $order = DietRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();

        $this->actingAs($this->dietitian)->patch(route('diet.requests.review', $order), ['decision' => 'Accepted']);
        $this->actingAs($this->dietitian)->post(route('diet.plans.store'), [
            'diet_request_id' => $order->id,
            'plan_details'    => 'Soft cardiac plan (shellfish-free).',
            'start_date'      => now()->toDateString(),
        ]);
        $plan = DietPlan::where('diet_request_id', $order->id)->firstOrFail();

        $historicalTimestamp = now()->subDay()->startOfMinute();

        // Pre-existing historical delivered meal (must remain untouched in DB)
        $historicalMeal = MealSchedule::create([
            'diet_plan_id'             => $plan->id,
            'meal_type'                => 'Breakfast',
            'meal_date'                => now()->subDay()->toDateString(),
            'scheduled_time'           => '07:30',
            'menu'                     => 'Historical oatmeal breakfast',
            'portion_size'             => '1 cup',
            'preparation_instructions' => 'No added salt',
            'is_served'                => true,
            'delivery_status'          => 'Delivered',
            'delivered_at'             => $historicalTimestamp,
            'delivery_notes'           => 'Legacy tray record preserved',
        ]);

        // Current active scheduled meal
        MealSchedule::create([
            'diet_plan_id'             => $plan->id,
            'meal_type'                => 'Lunch',
            'meal_date'                => now()->toDateString(),
            'scheduled_time'           => '12:00',
            'menu'                     => 'Steamed chicken and soft squash',
            'portion_size'             => '120g chicken + 1 cup rice',
            'preparation_instructions' => 'Steamed only, shellfish-free',
            'is_served'                => false,
            'delivery_status'          => 'Not Dispatched',
        ]);

        // Diet Plan details: Clean 4-column Prescribed Meal Schedule (no Served/Scheduled status column or summary counts)
        $this->actingAs($this->dietitian)
            ->get(route('diet.plans.show', $plan))
            ->assertOk()
            ->assertSee('Diet Plan Information')
            ->assertSee('Therapeutic Plan Instructions')
            ->assertSee('Clinical Dietary Restrictions')
            ->assertSee('Allergy: Shellfish')
            ->assertSee('Restriction: No Added Salt')
            ->assertSee('Prescribed Meal Schedule')
            ->assertSee('2 Meals')
            ->assertSee('Prescribed Food')
            ->assertSee('Calories')
            ->assertSee('Steamed chicken and soft squash')
            ->assertSee('120g chicken + 1 cup rice')
            ->assertSee('Steamed only, shellfish-free')
            ->assertDontSee('1 Served')
            ->assertDontSee('1 Scheduled')
            ->assertDontSee('>Served</span>', false)
            ->assertDontSee('>Scheduled</span>', false)
            ->assertDontSee('Standard Meal Time')
            ->assertDontSee('Standard portion')
            ->assertDontSee('Meal Preparation &amp; Delivery Tracking', false)
            ->assertDontSee('Delivery Status')
            ->assertDontSee('name="delivery_status"', false)
            ->assertDontSee('>Delivered</span>', false);

        // Diet Plans list: shows clinical schedule count, not "1/2 Delivered"
        $this->actingAs($this->dietitian)
            ->get(route('diet.plans.index'))
            ->assertOk()
            ->assertSee('Meal Schedule')
            ->assertSee('2 Scheduled Meals')
            ->assertDontSee('Meal Delivery')
            ->assertDontSee('1/2 Delivered');

        // Diet Requests list: shows scheduled meal count, not "1/2 delivered"
        $this->actingAs($this->dietitian)
            ->get(route('diet.requests.index'))
            ->assertOk()
            ->assertSee('2 scheduled meals')
            ->assertDontSee('1/2 delivered');

        // Dashboard: shows Active Plans Coordinated & Scheduled Meals, not active Delivered workflow badge
        $this->actingAs($this->dietitian)
            ->get(route('diet.dashboard'))
            ->assertOk()
            ->assertSee('Active Plans Coordinated')
            ->assertDontSee('>Delivered:</span>', false)
            ->assertDontSee('>Dispatched:</span>', false)
            ->assertDontSee('>Preparing:</span>', false);

        // Admin/Super Admin monitoring preserves historical meal record as Historical: Served
        $this->actingAs($this->superAdmin)
            ->get(route('diet.monitoring', ['tab' => 'meals']))
            ->assertOk()
            ->assertSee('Scheduled Meals &amp; History', false)
            ->assertSee('Historical: Served')
            ->assertDontSee('Meal Prep &amp; Delivery', false);

        // Verify historical database row & timestamp were NEVER altered or deleted
        $historicalMeal->refresh();
        $this->assertTrue($historicalMeal->is_served);
        $this->assertSame('Delivered', $historicalMeal->delivery_status);
        $this->assertSame($historicalTimestamp->format('Y-m-d H:i'), $historicalMeal->delivered_at->format('Y-m-d H:i'));
        $this->assertSame('Legacy tray record preserved', $historicalMeal->delivery_notes);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 7. MEAL FREQUENCY CONSISTENCY & NUTRITIONAL CALCULATION DISCREPANCY
    // ════════════════════════════════════════════════════════════════════════

    public function test_meal_frequency_inconsistency_and_nutritional_discrepancy_are_flagged_without_overwriting_data(): void
    {
        $this->actingAs($this->doctor)->post(route('diet.requests.store'), $this->doctorOrderPayload());
        $order = DietRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();
        $this->actingAs($this->dietitian)->patch(route('diet.requests.review', $order), ['decision' => 'Accepted']);

        // Instructions state "three main meals and two snacks" + Target 1,800 kcal while macros = 70*4 + 210*4 + 50*9 = 1,570 kcal
        $this->actingAs($this->dietitian)->post(route('diet.plans.store'), [
            'diet_request_id' => $order->id,
            'plan_details'    => 'Provide three main meals and two snacks daily with strictly shellfish-free low-sodium preparation.',
            'total_calories'  => 1800,
            'protein_grams'   => 70,
            'carb_grams'      => 210,
            'fat_grams'       => 50,
            'start_date'      => now()->toDateString(),
            'end_date'        => now()->addDays(7)->toDateString(),
        ])->assertRedirect();

        $plan = DietPlan::where('diet_request_id', $order->id)->firstOrFail();

        // Schedule 3 main meals + 3 snacks (inconsistency: 3 snacks vs 2 stated in instructions)
        $today = now()->toDateString();
        foreach ([
            ['Breakfast', '07:30', 'Oatmeal and egg whites', 350],
            ['Mid-Morning Snack', '10:00', 'Sliced apple and oats', 150],
            ['Lunch', '12:00', 'Steamed chicken with rice', 500],
            ['Afternoon Snack', '15:00', 'Low-fat yogurt', 150],
            ['Dinner', '18:00', 'Grilled fish with vegetables', 470],
            ['Bedtime Snack', '20:30', 'Warm milk and crackers', 180],
        ] as [$type, $time, $menu, $kcal]) {
            MealSchedule::create([
                'diet_plan_id'   => $plan->id,
                'meal_type'      => $type,
                'meal_date'      => $today,
                'scheduled_time' => $time,
                'menu'           => $menu,
                'calories'       => $kcal,
                'is_served'      => false,
            ]);
        }

        // Verify analytical accuracy directly on model
        $nutri = $plan->fresh('mealSchedules')->nutritional_analysis;
        $this->assertEquals(280.0, $nutri['protein_kcal']);
        $this->assertEquals(840.0, $nutri['carb_kcal']);
        $this->assertEquals(450.0, $nutri['fat_kcal']);
        $this->assertEquals(1570.0, $nutri['macro_total_kcal']);
        $this->assertTrue($nutri['has_discrepancy']);
        $this->assertEquals(-230.0, $nutri['discrepancy_kcal']);
        $this->assertSame(100, $nutri['protein_pct'] + $nutri['carb_pct'] + $nutri['fat_pct']);
        $this->assertSame(1800, $nutri['scheduled_total_kcal']);

        $freq = $plan->fresh('mealSchedules')->analyzeMealFrequencyConsistency();
        $this->assertTrue($freq['has_inconsistency']);
        $this->assertSame(3, $freq['expected_main']);
        $this->assertSame(3, $freq['actual_main']);
        $this->assertSame(2, $freq['expected_snacks']);
        $this->assertSame(3, $freq['actual_snacks']);

        // Verify both warnings appear clearly in the UI and prescribed values/meals were NOT silently modified
        $this->actingAs($this->dietitian)
            ->get(route('diet.plans.show', $plan))
            ->assertOk()
            ->assertSee('Meal Frequency Consistency Notice')
            ->assertSee('specify 2 snacks, but the prescribed meal schedule currently contains 3 snacks')
            ->assertSee('Caloric Target Discrepancy')
            ->assertSee('1,570 kcal')
            ->assertSee('-230 kcal')
            ->assertSee('6 Meals');

        $this->assertSame(1800, (int) $plan->fresh()->total_calories);
        $this->assertSame(6, $plan->mealSchedules()->count());
    }

    // ════════════════════════════════════════════════════════════════════════
    // 8. EFFECTIVE DATES ENFORCEMENT, EXPIRED PLAN TRANSITION & EXTENSION AUDIT
    // ════════════════════════════════════════════════════════════════════════

    public function test_effective_dates_and_expired_plan_lifecycle_with_authorized_extension(): void
    {
        $this->actingAs($this->doctor)->post(route('diet.requests.store'), $this->doctorOrderPayload());
        $order = DietRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();
        $this->actingAs($this->dietitian)->patch(route('diet.requests.review', $order), ['decision' => 'Accepted']);

        $startDate = now()->subDays(5)->toDateString();
        $endDate   = now()->addDays(2)->toDateString();

        $this->actingAs($this->dietitian)->post(route('diet.plans.store'), [
            'diet_request_id' => $order->id,
            'plan_details'    => 'Low-sodium cardiac diet plan (shellfish-free) valid for 7 days.',
            'total_calories'  => 1800,
            'start_date'      => $startDate,
            'end_date'        => $endDate,
        ])->assertRedirect();

        $plan = DietPlan::where('diet_request_id', $order->id)->firstOrFail();

        // Meal date AFTER plan end_date -> rejected with validation error
        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.meals.store', $plan), [
                'meal_date' => now()->addDays(10)->toDateString(),
                'meal_type' => 'Lunch',
                'menu'      => 'Out-of-range steamed chicken',
            ])
            ->assertSessionHasErrors('meal_date');

        // Meal date BEFORE plan start_date -> rejected with validation error
        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.meals.store', $plan), [
                'meal_date' => now()->subDays(10)->toDateString(),
                'meal_type' => 'Breakfast',
                'menu'      => 'Before-start oatmeal',
            ])
            ->assertSessionHasErrors('meal_date');

        // Assessment date outside plan effective period -> rejected
        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.assessments.store', $plan), [
                'assessed_at'         => now()->addDays(10)->format('Y-m-d\TH:i'),
                'assessment_findings' => 'Out-of-range follow-up findings',
                'recommendations'     => 'Continue diet plan',
            ])
            ->assertSessionHasErrors('assessed_at');

        // Coordination effective date outside plan effective period -> rejected
        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.coordination.store', $plan), [
                'coordination_status' => 'Coordinated with Food Service',
                'effective_at'        => now()->addDays(10)->format('Y-m-d\TH:i'),
                'food_service_notes'  => 'Attempted coordination after plan end date.',
            ])
            ->assertSessionHasErrors('effective_at');

        // Simulate plan whose end_date has passed (expired yesterday)
        $expiredEndDate = now()->subDay()->toDateString();
        $plan->update(['end_date' => $expiredEndDate, 'status' => 'Active']);

        // Viewing the plan automatically transitions it to Expired (never misleadingly Active!)
        $this->actingAs($this->dietitian)
            ->get(route('diet.plans.show', $plan))
            ->assertOk()
            ->assertSee('Diet Plan Expired')
            ->assertSee('Expired');

        $this->assertSame('Expired', $plan->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'action'      => 'Diet Plan Expired',
            'loggable_id' => $plan->id,
        ]);

        // Adding meals, follow-up assessments, or coordination to Expired plan is blocked
        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.meals.store', $plan), [
                'meal_date' => now()->toDateString(),
                'meal_type' => 'Lunch',
                'menu'      => 'Blocked on expired plan',
            ])
            ->assertSessionHasErrors('meal_date');

        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.assessments.store', $plan), [
                'assessment_findings' => 'Blocked assessment on expired plan',
                'recommendations'     => 'Extend first',
            ])
            ->assertSessionHasErrors('assessed_at');

        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.coordination.store', $plan), [
                'coordination_status' => 'Coordinated with Food Service',
                'food_service_notes'  => 'Blocked coordination on expired plan',
            ])
            ->assertSessionHasErrors('effective_at');

        // Doctor, Admin, and Super Admin CANNOT extend a diet plan (403)
        foreach ([$this->doctor, $this->admin, $this->superAdmin] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->patch(route('diet.plans.extend', $plan), [
                    'new_end_date'     => now()->addDays(5)->toDateString(),
                    'extension_reason' => 'Unauthorized extension attempt',
                ])
                ->assertStatus(403);
        }

        // Dietitian extends the expired plan with mandatory reason -> preserves original dates & transitions to Revised
        $newEndDate = now()->addDays(5)->toDateString();
        $this->actingAs($this->dietitian)
            ->patch(route('diet.plans.extend', $plan), [
                'new_end_date'     => $newEndDate,
                'extension_reason' => 'Inpatient stay extended for continued cardiac stabilization.',
            ])
            ->assertRedirect(route('diet.plans.show', $plan));

        $plan->refresh();
        $this->assertSame('Revised', $plan->status);
        $this->assertSame($newEndDate, $plan->end_date->toDateString());
        $this->assertSame($startDate, $plan->original_start_date->toDateString());
        $this->assertSame($expiredEndDate, $plan->original_end_date->toDateString());
        $this->assertSame($this->dietitian->id, $plan->extended_by);
        $this->assertDatabaseHas('activity_logs', [
            'action'      => 'Diet Plan Extended',
            'loggable_id' => $plan->id,
        ]);

        // Now adding a meal within the newly extended effective period succeeds!
        $this->actingAs($this->dietitian)
            ->post(route('diet.plans.meals.store', $plan), [
                'meal_date' => now()->addDays(2)->toDateString(),
                'meal_type' => 'Lunch',
                'menu'      => 'Steamed tilapia with soft carrots',
                'calories'  => 480,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('meal_schedules', [
            'diet_plan_id' => $plan->id,
            'menu'         => 'Steamed tilapia with soft carrots',
        ]);
    }
}
