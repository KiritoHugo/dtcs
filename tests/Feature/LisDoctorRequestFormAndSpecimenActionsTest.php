<?php

namespace Tests\Feature;

use App\Models\LabRequest;
use App\Models\LabRequestItem;
use App\Models\LabSpecimen;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LisDoctorRequestFormAndSpecimenActionsTest extends TestCase
{
    use DatabaseTransactions;

    protected User $doctor;
    protected User $medTech;
    protected User $admin;
    protected User $superAdmin;

    protected Patient $patient1;
    protected Patient $patient2;

    protected LabTest $cbcTest;
    protected LabTest $hba1cTest;
    protected LabTest $potassiumTest;
    protected LabTest $urinalysisTest;
    protected LabTest $stoolTest;
    protected LabTest $unconfiguredTest;
    protected LabTest $inactiveTest;
    protected LabTest $unavailableTest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureRolesAndPermissions();

        $uniq = substr(uniqid('', true), -6);
        $this->doctor     = $this->makeUser('doctor', "drf_doc_{$uniq}@dtcs.test", 'Dr. Clarissa Mendoza');
        $this->medTech    = $this->makeUser('med-tech', "drf_mt_{$uniq}@dtcs.test", 'Marco Villanueva, RMT');
        $this->admin      = $this->makeUser('admin', "drf_adm_{$uniq}@dtcs.test", 'Hospital Admin');
        $this->superAdmin = $this->makeUser('super_admin', "drf_sadm_{$uniq}@dtcs.test", 'Super Admin');

        $this->patient1 = Patient::create([
            'patient_no'    => 'PAT-DRF-1' . rand(1000, 9999),
            'first_name'    => 'Mateo',
            'last_name'     => 'Alvarez',
            'date_of_birth' => '1984-05-12',
            'gender'        => 'Male',
            'patient_type'  => 'Outpatient',
        ]);

        $this->patient2 = Patient::create([
            'patient_no'    => 'PAT-DRF-2' . rand(1000, 9999),
            'first_name'    => 'Camila',
            'last_name'     => 'Soriano',
            'date_of_birth' => '1993-08-22',
            'gender'        => 'Female',
            'patient_type'  => 'Inpatient',
        ]);

        $hema = LabTestCategory::firstOrCreate(['code' => 'HEMA'], ['name' => 'Hematology', 'is_active' => true]);
        $chem = LabTestCategory::firstOrCreate(['code' => 'CHEM'], ['name' => 'Clinical Chemistry', 'is_active' => true]);
        $micr = LabTestCategory::firstOrCreate(['code' => 'CMIC'], ['name' => 'Clinical Microscopy', 'is_active' => true]);

        $this->cbcTest = LabTest::create([
            'lab_test_category_id'   => $hema->id,
            'code'                   => 'DCBC-' . $uniq,
            'name'                   => 'Complete Blood Count (CBC)',
            'specimen_type'          => 'Whole Blood (EDTA)',
            'required_container'     => 'Lavender-top EDTA Tube',
            'allow_specimen_sharing' => true,
            'price'                  => 380.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->hba1cTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'DA1C-' . $uniq,
            'name'                   => 'Hemoglobin A1c (HbA1c)',
            'specimen_type'          => 'Whole Blood (EDTA)',
            'required_container'     => 'Lavender-top EDTA Tube',
            'allow_specimen_sharing' => true,
            'price'                  => 620.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->potassiumTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'DK-' . $uniq,
            'name'                   => 'Serum Potassium (K+)',
            'specimen_type'          => 'Serum',
            'required_container'     => 'Gold-top SST Tube',
            'allow_specimen_sharing' => true,
            'price'                  => 260.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->urinalysisTest = LabTest::create([
            'lab_test_category_id'   => $micr->id,
            'code'                   => 'DUA-' . $uniq,
            'name'                   => 'Routine Urinalysis',
            'specimen_type'          => 'Urine',
            'required_container'     => 'Sterile Urine Cup',
            'allow_specimen_sharing' => true,
            'price'                  => 180.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->stoolTest = LabTest::create([
            'lab_test_category_id'   => $micr->id,
            'code'                   => 'DFE-' . $uniq,
            'name'                   => 'Fecalysis',
            'specimen_type'          => 'Stool',
            'required_container'     => 'Sterile Stool Container',
            'allow_specimen_sharing' => true,
            'price'                  => 190.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->unconfiguredTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'DUNCF-' . $uniq,
            'name'                   => 'Special Unconfigured Assay',
            'specimen_type'          => null,
            'required_container'     => null,
            'allow_specimen_sharing' => true,
            'price'                  => 310.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->inactiveTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'DINACT-' . $uniq,
            'name'                   => 'Retired Legacy Test',
            'specimen_type'          => 'Serum',
            'price'                  => 100.00,
            'is_active'              => false,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->unavailableTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'DUNAV-' . $uniq,
            'name'                   => 'Out-of-Reagent Test',
            'specimen_type'          => 'Serum',
            'price'                  => 150.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_UNAVAILABLE,
        ]);
    }

    /**
     * Part A (Scenarios 1–17):
     * Redesigned Doctor Create Laboratory Request form, no global Specimen Requirements field,
     * searchable patients & categorized tests, no preview Specimen ID generation,
     * server validation of inactive/unavailable tests & invalid patient, duplicate submission protection,
     * catalog-driven grouping & redirect to request details.
     */
    public function test_01_doctor_create_form_layout_validation_deduplication_and_submission(): void
    {
        $specimenCountBefore = LabSpecimen::count();

        // Doctor opens Create Laboratory Request form
        $createRes = $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.create'));

        $createRes->assertStatus(200)
            ->assertSee('Create Laboratory Request')
            ->assertSee('Specimen requirements are automatically determined from the selected tests.')
            ->assertSee('Back to Laboratory Requests')
            ->assertSee('patientSearchInput')
            ->assertSee($this->patient1->patient_no)
            ->assertSee($this->patient2->patient_no)
            ->assertSee('testSearchInput')
            ->assertSee('Specimens Required')
            ->assertSee('Submit Laboratory Request')
            ->assertSee($this->cbcTest->name)
            ->assertSee($this->cbcTest->code)
            ->assertDontSee('name="specimen_type"', false)
            ->assertDontSee('Specimen Requirements')
            ->assertDontSee($this->inactiveTest->name)
            ->assertDontSee($this->unavailableTest->name);

        // Previewing Create page generates ZERO Specimen records
        $this->assertEquals($specimenCountBefore, LabSpecimen::count());

        // Non-doctor roles blocked (403)
        foreach ([$this->medTech, $this->admin, $this->superAdmin] as $blocked) {
            $this->actingAs($blocked)->withSession(['otp_verified' => true])
                ->get(route('lab.requests.create'))->assertStatus(403);
            $this->actingAs($blocked)->withSession(['otp_verified' => true])
                ->post(route('lab.requests.store'), [
                    'patient_id' => $this->patient1->id,
                    'priority'   => 'Routine',
                    'tests'      => [$this->cbcTest->id],
                ])->assertStatus(403);
        }

        // Invalid patient selection rejected
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id' => 99999999,
                'priority'   => 'Routine',
                'tests'      => [$this->cbcTest->id],
            ])->assertSessionHasErrors('patient_id');

        // Empty tests rejected
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id' => $this->patient1->id,
                'priority'   => 'Routine',
                'tests'      => [],
            ])->assertSessionHasErrors('tests');

        // Inactive or Temporarily Unavailable catalog test rejected server-side
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id' => $this->patient1->id,
                'priority'   => 'Routine',
                'tests'      => [$this->inactiveTest->id],
            ])->assertSessionHasErrors('tests');

        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id' => $this->patient1->id,
                'priority'   => 'Routine',
                'tests'      => [$this->unavailableTest->id],
            ])->assertSessionHasErrors('tests');

        // Unconfigured active test MUST be rejected server-side (cannot be bypassed via manipulated HTTP request)
        $specBeforeBlocked = LabSpecimen::count();
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id' => $this->patient1->id,
                'priority'   => 'Routine',
                'tests'      => [$this->unconfiguredTest->id],
            ])->assertSessionHasErrors('tests');
        $this->assertEquals($specBeforeBlocked, LabSpecimen::count(), 'Failed submission must generate zero Specimen IDs.');

        // Valid multi-specimen submission with duplicate test IDs, forged specimen_type override, and idempotency token
        $token = 'tok-' . uniqid();
        $payload = [
            '_submission_token' => $token,
            'redirect_to'       => 'show',
            'patient_id'        => $this->patient1->id,
            'priority'          => 'Urgent',
            'specimen_type'     => 'FORGED_OVERRIDE',
            'clinical_notes'    => 'Baseline diagnostic panel',
            'tests'             => [
                $this->cbcTest->id,
                $this->cbcTest->id,        // duplicate test ID must be deduplicated!
                $this->hba1cTest->id,      // compatible with CBC (same EDTA tube) -> 1 shared specimen
                $this->potassiumTest->id,  // incompatible SST tube -> separate specimen
                $this->urinalysisTest->id, // Urine -> separate specimen
            ],
        ];

        $submitRes = $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), $payload);

        $created = LabRequest::where('patient_id', $this->patient1->id)->latest('id')->firstOrFail();
        $submitRes->assertRedirect(route('lab.requests.show', $created));

        // 4 unique tests (duplicate CBC collapsed) -> 3 physical specimens (EDTA shared, SST, Urine)
        $this->assertCount(4, $created->items);
        $this->assertCount(3, $created->specimens);
        $this->assertStringNotContainsString('FORGED_OVERRIDE', (string) $created->specimen_type);

        // Scenario 16: Repeated submission with same _submission_token MUST NOT create duplicate request or specimens!
        $reqCountBefore  = LabRequest::count();
        $specCountBefore = LabSpecimen::count();

        $duplicateRes = $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), $payload);
        $duplicateRes->assertRedirect(route('lab.requests.show', $created));

        $this->assertEquals($reqCountBefore, LabRequest::count());
        $this->assertEquals($specCountBefore, LabSpecimen::count());
    }

    /**
     * Part B (Scenarios 1–12):
     * Strictly ONE group header, ONE Proceed to Testing form, ONE Reject button, and ONE History link
     * per unique physical specimen; distinct specimens keep independent actions; zero duplicate test rows;
     * unassigned tests visible; Proceed & Reject affect ONLY the targeted specimen.
     */
    public function test_02_specimen_groups_render_actions_strictly_once_per_unique_specimen(): void
    {
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id' => $this->patient2->id,
                'priority'   => 'Routine',
                'tests'      => [
                    $this->cbcTest->id,
                    $this->hba1cTest->id,      // shared Blood EDTA
                    $this->urinalysisTest->id, // Urine
                    $this->stoolTest->id,      // Stool
                ],
            ]);

        $req = LabRequest::where('patient_id', $this->patient2->id)->latest('id')->firstOrFail();

        // Add one genuinely unassigned test
        LabRequestItem::create([
            'lab_request_id' => $req->id,
            'lab_test_id'    => $this->potassiumTest->id,
            'status'         => 'Awaiting Specimen',
            'price_snapshot' => 260.00,
        ]);

        $bloodSpec = $req->items()->where('lab_test_id', $this->cbcTest->id)->firstOrFail()->currentSpecimen();
        $urineSpec = $req->items()->where('lab_test_id', $this->urinalysisTest->id)->firstOrFail()->currentSpecimen();
        $stoolSpec = $req->items()->where('lab_test_id', $this->stoolTest->id)->firstOrFail()->currentSpecimen();

        $showRes = $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.show', $req));
        $showRes->assertStatus(200);
        $html = $showRes->getContent();

        // Each unique specimen renders strictly ONE group header row, ONE Proceed action, ONE Reject action, ONE History link
        foreach ([$bloodSpec, $urineSpec, $stoolSpec] as $sp) {
            $this->assertEquals(
                1,
                substr_count($html, 'data-specimen-id="' . $sp->id . '"'),
                "Specimen {$sp->specimen_no} must render strictly one group header row."
            );
            $this->assertEquals(
                1,
                substr_count($html, route('lab.specimens.proceed', $sp)),
                "Specimen {$sp->specimen_no} must render strictly one Proceed to Testing form."
            );
            $this->assertEquals(
                1,
                substr_count($html, 'data-action="' . route('lab.specimens.reject', $sp) . '"'),
                "Specimen {$sp->specimen_no} must render strictly one Reject button."
            );
            $this->assertEquals(
                1, // Strictly 1 History link in the kebab menu (Specimen ID itself is non-clickable)
                substr_count($html, 'href="' . route('lab.specimens.show', $sp) . '"'),
                "Specimen {$sp->specimen_no} must render strictly one History action link in the kebab menu."
            );
        }

        // Single shared table header (including Specimen ID column, without Result column) and each requested test appears strictly once
        $this->assertEquals(1, substr_count($html, '<th>Specimen ID</th>'));
        $this->assertEquals(1, substr_count($html, '<th>Requested Test</th>'));
        $this->assertEquals(0, substr_count($html, '<th>Result</th>'));
        foreach ([$this->cbcTest, $this->hba1cTest, $this->urinalysisTest, $this->stoolTest, $this->potassiumTest] as $t) {
            $this->assertEquals(1, substr_count($html, $t->code), "Test {$t->code} must appear strictly once.");
        }
        $showRes->assertSee('Awaiting Specimen Assignment')
            ->assertSee($this->potassiumTest->name);

        // Proceed to Testing on Blood ONLY affects Blood; Urine & Stool remain Awaiting Specimen with their own Proceed actions
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->post(route('lab.specimens.proceed', $bloodSpec), [
                'expected_lab_request_id' => $req->id,
                'expected_patient_id'     => $this->patient2->id,
            ])->assertRedirect(route('lab.requests.show', $req));

        $this->assertEquals(LabSpecimen::STATUS_PROCESSING, $bloodSpec->fresh()->status);
        $this->assertEquals(LabSpecimen::STATUS_AWAITING, $urineSpec->fresh()->status);
        $this->assertEquals(LabSpecimen::STATUS_AWAITING, $stoolSpec->fresh()->status);

        $afterProceedHtml = $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.show', $req))
            ->assertStatus(200)
            ->getContent();

        $this->assertEquals(0, substr_count($afterProceedHtml, route('lab.specimens.proceed', $bloodSpec)), 'Processing specimen must no longer show Proceed to Testing.');
        $this->assertEquals(0, substr_count($afterProceedHtml, 'data-action="' . route('lab.specimens.reject', $bloodSpec) . '"'), 'Processing specimen must no longer show Reject in the kebab menu.');
        $this->assertEquals(1, substr_count($afterProceedHtml, route('lab.specimens.proceed', $urineSpec)));
        $this->assertEquals(1, substr_count($afterProceedHtml, 'data-action="' . route('lab.specimens.reject', $urineSpec) . '"'));
        $this->assertEquals(1, substr_count($afterProceedHtml, route('lab.specimens.proceed', $stoolSpec)));
        $this->assertEquals(1, substr_count($afterProceedHtml, 'data-action="' . route('lab.specimens.reject', $stoolSpec) . '"'));

        // Reject Urine ONLY affects Urine & creates replacement Specimen ID; Blood & Stool untouched
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.specimens.reject', $urineSpec), [
                'rejection_reason' => 'Leaking urine cup',
            ])->assertRedirect();

        $this->assertEquals(LabSpecimen::STATUS_PROCESSING, $bloodSpec->fresh()->status);
        $this->assertEquals(LabSpecimen::STATUS_AWAITING, $stoolSpec->fresh()->status);
        $this->assertEquals(LabSpecimen::STATUS_REJECTED, $urineSpec->fresh()->status);

        $replacementUrine = $req->items()->where('lab_test_id', $this->urinalysisTest->id)->firstOrFail()->currentSpecimen();
        $this->assertEquals($urineSpec->id, $replacementUrine->replaced_specimen_id);
    }

    /**
     * Test Catalog Specimen Configuration Audit & Enforcement (Scenarios 1–14):
     * - Missing specimen type and missing collection container detected in preview payload, catalog UI, and server validation.
     * - Manipulated HTTP submission cannot bypass incomplete config (standalone or panel component).
     * - Compatible tests share specimens; incompatible containers/fasting/dedicated tests split accurately.
     * - Catalog management blocks saving incomplete config for active orderable tests, allows Temporarily Unavailable,
     *   canonicalizes inputs to prevent duplicates, and enforces RBAC.
     * - Correcting catalog config dynamically allows subsequent Doctor submission using authoritative catalog data.
     */
    public function test_03_catalog_specimen_configuration_enforcement_panels_and_management_ui(): void
    {
        $uniq = substr(uniqid('', true), -5);
        $chem = LabTestCategory::firstOrCreate(['code' => 'CHEM'], ['name' => 'Clinical Chemistry', 'is_active' => true]);

        // 1. Test missing specimen_type ONLY
        $missingTypeTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'MIST-' . $uniq,
            'name'                   => 'Missing Type Assay',
            'specimen_type'          => null,
            'required_container'     => 'Gold-top SST Tube',
            'allow_specimen_sharing' => true,
            'price'                  => 200.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        // 2. Test missing required_container ONLY
        $missingContainerTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'MISC-' . $uniq,
            'name'                   => 'Missing Container Assay',
            'specimen_type'          => 'Serum',
            'required_container'     => null,
            'allow_specimen_sharing' => true,
            'price'                  => 210.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        // 3. Two tests with SAME specimen_type but missing container MUST NOT share compatibility key
        $this->assertNull($missingTypeTest->getSpecimenCompatibilityKey());
        $this->assertNull($missingContainerTest->getSpecimenCompatibilityKey());
        $this->assertFalse($missingTypeTest->hasCompleteSpecimenConfig());
        $this->assertFalse($missingContainerTest->hasCompleteSpecimenConfig());
        $this->assertEquals(['Specimen Type'], $missingTypeTest->getMissingSpecimenFields());
        $this->assertEquals(['Collection Container'], $missingContainerTest->getMissingSpecimenFields());

        // 4. Panel containing one complete + one incomplete component
        $panelWithIncomplete = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'PANINC-' . $uniq,
            'name'                   => 'Incomplete Metabolic Panel',
            'is_panel'               => true,
            'allow_specimen_sharing' => true,
            'price'                  => 750.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);
        $panelWithIncomplete->panelComponents()->attach([
            $this->cbcTest->id             => ['sort_order' => 1],
            $missingContainerTest->id      => ['sort_order' => 2],
        ]);
        $this->assertFalse($panelWithIncomplete->fresh('panelComponents')->hasCompleteSpecimenConfig());

        // 5. Doctor Create Form displays explicit missing-field warnings and preview payload flags
        $createRes = $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.create'));
        $createRes->assertStatus(200)
            ->assertSee($this->cbcTest->specimen_type)
            ->assertSee($this->cbcTest->required_container)
            ->assertSee('Incomplete specimen configuration in Test Catalog (missing Specimen Type)')
            ->assertSee('Incomplete specimen configuration in Test Catalog (missing Collection Container)')
            ->assertSee('Panel has component test(s) with incomplete specimen configuration in Test Catalog');

        // 6. Server blocks manipulated HTTP submission for missing type, missing container, and panel with incomplete component
        $reqCountBefore  = LabRequest::count();
        $specCountBefore = LabSpecimen::count();

        foreach ([$missingTypeTest, $missingContainerTest, $panelWithIncomplete] as $blockedTest) {
            $res = $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
                ->post(route('lab.requests.store'), [
                    'patient_id'    => $this->patient1->id,
                    'priority'      => 'Routine',
                    'specimen_type' => 'Serum', // forged override must NOT bypass catalog check!
                    'tests'         => [$blockedTest->id],
                ]);
            $res->assertSessionHasErrors('tests');
        }
        $this->assertEquals($reqCountBefore, LabRequest::count(), 'No LabRequest may be created when specimen config is incomplete.');
        $this->assertEquals($specCountBefore, LabSpecimen::count(), 'No Specimen ID may be generated when specimen config is incomplete.');

        // 7. Catalog Management RBAC & validation:
        // Doctor cannot update technical catalog config (403)
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->patch(route('lab.catalog.update-technical', $missingContainerTest), [
                'specimen_type'       => 'Serum',
                'required_container'  => 'Gold-top SST Tube',
                'availability_status' => LabTest::AVAILABILITY_AVAILABLE,
            ])->assertStatus(403);

        // Authorized MedTech CANNOT save active orderable test with missing container
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.catalog.update-technical', $missingContainerTest), [
                'specimen_type'       => 'Serum',
                'required_container'  => '',
                'availability_status' => LabTest::AVAILABILITY_AVAILABLE,
            ])->assertSessionHasErrors('required_container');

        // Authorized MedTech CAN set an incomplete test to Temporarily Unavailable without blocking
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.catalog.update-technical', $missingTypeTest), [
                'specimen_type'       => '',
                'required_container'  => '',
                'availability_status' => LabTest::AVAILABILITY_UNAVAILABLE,
            ])->assertSessionHasNoErrors();
        $this->assertEquals(LabTest::AVAILABILITY_UNAVAILABLE, $missingTypeTest->fresh()->availability_status);

        // Authorized MedTech fixes missingContainerTest with lowercase input -> canonicalized to standard strings (no duplicates!)
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.catalog.update-technical', $missingContainerTest), [
                'specimen_type'       => '  serum  ',
                'required_container'  => 'gold-top sst tube',
                'availability_status' => LabTest::AVAILABILITY_AVAILABLE,
            ])->assertSessionHasNoErrors();

        $missingContainerTest->refresh();
        $this->assertEquals('Serum', $missingContainerTest->specimen_type);
        $this->assertEquals('Gold-top SST Tube', $missingContainerTest->required_container);
        $this->assertTrue($missingContainerTest->hasCompleteSpecimenConfig());

        // 8. Once fixed in catalog, panel submission succeeds using authoritative catalog config & generates exact specimens!
        $panelSubmit = $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id'  => $this->patient1->id,
                'priority'    => 'Routine',
                'redirect_to' => 'show',
                'tests'       => [$panelWithIncomplete->id, $this->hba1cTest->id, $this->potassiumTest->id],
            ]);

        $createdPanelReq = LabRequest::where('patient_id', $this->patient1->id)->latest('id')->firstOrFail();
        $panelSubmit->assertRedirect(route('lab.requests.show', $createdPanelReq));

        // Expanded tests: CBC + HbA1c (1 EDTA specimen) and MissingContainerAssay + Potassium (1 Gold-top SST specimen) = 2 specimens!
        $this->assertCount(4, $createdPanelReq->items);
        $this->assertCount(2, $createdPanelReq->specimens);
    }

    protected function makeUser(string $roleSlug, string $email, string $name): User
    {
        $user = User::create([
            'name'      => $name,
            'email'     => $email,
            'password'  => bcrypt('Password123!'),
            'is_active' => true,
        ]);
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user->fresh('roles.permissions');
    }

    protected function ensureRolesAndPermissions(): void
    {
        $doctorRole = Role::firstOrCreate(['slug' => 'doctor'], ['name' => 'Doctor', 'dashboard_route' => 'doctor.dashboard']);
        $mtRole     = Role::firstOrCreate(['slug' => 'med-tech'], ['name' => 'Medical Technologist', 'dashboard_route' => 'lab.dashboard']);
        $adminRole  = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'dashboard_route' => 'admin.dashboard']);
        $sadmRole   = Role::firstOrCreate(['slug' => 'super_admin'], ['name' => 'Super Admin', 'dashboard_route' => 'super-admin.dashboard']);

        foreach (['lis.view', 'lis.requests.view', 'lis.requests.create', 'lis.results.view'] as $slug) {
            $this->grantPerm($doctorRole, $slug);
        }

        foreach ([
            'lis.view',
            'lis.requests.view',
            'lis.specimens.view',
            'lis.specimens.manage',
            'lis.specimens.process',
            'lis.results.view',
            'lis.results.enter',
        ] as $slug) {
            $this->grantPerm($mtRole, $slug);
        }

        foreach (['lis.view', 'lis.requests.view', 'lis.specimens.view', 'lis.results.view'] as $slug) {
            $this->grantPerm($adminRole, $slug);
            $this->grantPerm($sadmRole, $slug);
        }
    }

    protected function grantPerm(Role $role, string $slug): void
    {
        $perm = Permission::firstOrCreate(
            ['slug' => $slug],
            ['name' => $slug, 'module' => 'lis']
        );
        $role->permissions()->syncWithoutDetaching([$perm->id]);
    }
}
