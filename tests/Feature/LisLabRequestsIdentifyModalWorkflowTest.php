<?php

namespace Tests\Feature;

use App\Models\LabRequest;
use App\Models\LabResult;
use App\Models\LabSpecimen;
use App\Models\LabSpecimenInspection;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SpecimenRequestedTest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LisLabRequestsIdentifyModalWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $doctor;
    protected User $medTech;
    protected User $seniorMedTech;
    protected User $admin;
    protected User $superAdmin;

    protected Patient $patientA;
    protected Patient $patientB;
    protected Patient $patientC;

    protected LabTest $cbcTest;
    protected LabTest $hba1cTest;
    protected LabTest $urinalysisTest;
    protected LabTest $stoolTest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureRolesAndPermissions();

        $uniq = substr(uniqid('', true), -6);
        $this->doctor        = $this->makeUser('doctor', "lrm_doc_{$uniq}@dtcs.test", 'Dr. Antonio Luna');
        $this->medTech       = $this->makeUser('med-tech', "lrm_mt_{$uniq}@dtcs.test", 'Carla Reyes, RMT');
        $this->seniorMedTech = $this->makeUser('med-tech', "lrm_smt_{$uniq}@dtcs.test", 'Dante Cruz, RMT');
        $this->admin         = $this->makeUser('admin', "lrm_adm_{$uniq}@dtcs.test", 'Hospital Admin');
        $this->superAdmin    = $this->makeUser('super_admin', "lrm_sadm_{$uniq}@dtcs.test", 'Super Admin');

        $seniorRole = Role::firstOrCreate(
            ['slug' => 'senior-med-tech'],
            ['name' => 'Senior Medical Technologist', 'dashboard_route' => 'lab.dashboard']
        );
        foreach (['lis.results.verify', 'lis.results.release'] as $slug) {
            $this->grantPerm($seniorRole, $slug);
        }
        $this->seniorMedTech->roles()->attach($seniorRole->id);

        $this->patientA = Patient::create([
            'patient_no'    => 'PAT-LRM-A' . rand(1000, 9999),
            'first_name'    => 'Andres',
            'last_name'     => 'Bonifacio',
            'date_of_birth' => '1986-11-30',
            'gender'        => 'Male',
            'patient_type'  => 'Outpatient',
        ]);

        $this->patientB = Patient::create([
            'patient_no'    => 'PAT-LRM-B' . rand(1000, 9999),
            'first_name'    => 'Gabriela',
            'last_name'     => 'Silang',
            'date_of_birth' => '1991-03-19',
            'gender'        => 'Female',
            'patient_type'  => 'Inpatient',
        ]);

        $this->patientC = Patient::create([
            'patient_no'    => 'PAT-LRM-C' . rand(1000, 9999),
            'first_name'    => 'Melchora',
            'last_name'     => 'Aquino',
            'date_of_birth' => '1979-01-06',
            'gender'        => 'Female',
            'patient_type'  => 'Outpatient',
        ]);

        $hema = LabTestCategory::firstOrCreate(['code' => 'HEMA'], ['name' => 'Hematology', 'is_active' => true]);
        $chem = LabTestCategory::firstOrCreate(['code' => 'CHEM'], ['name' => 'Clinical Chemistry', 'is_active' => true]);
        $micr = LabTestCategory::firstOrCreate(['code' => 'CMIC'], ['name' => 'Clinical Microscopy', 'is_active' => true]);

        $this->cbcTest = LabTest::create([
            'lab_test_category_id'   => $hema->id,
            'code'                   => 'LCBC-' . $uniq,
            'name'                   => 'Complete Blood Count (CBC)',
            'normal_range'           => '4.5 - 11.0',
            'unit'                   => 'x10^9/L',
            'specimen_type'          => 'Whole Blood (EDTA)',
            'required_container'     => 'Lavender-top EDTA Tube',
            'allow_specimen_sharing' => true,
            'price'                  => 380.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->hba1cTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'LA1C-' . $uniq,
            'name'                   => 'Hemoglobin A1c (HbA1c)',
            'normal_range'           => '4.0 - 5.6',
            'unit'                   => '%',
            'specimen_type'          => 'Whole Blood (EDTA)',
            'required_container'     => 'Lavender-top EDTA Tube',
            'allow_specimen_sharing' => true,
            'price'                  => 620.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->urinalysisTest = LabTest::create([
            'lab_test_category_id'   => $micr->id,
            'code'                   => 'LUA-' . $uniq,
            'name'                   => 'Urinalysis',
            'normal_range'           => 'Clear / Straw',
            'unit'                   => 'qualitative',
            'specimen_type'          => 'Urine',
            'required_container'     => 'Sterile Urine Cup',
            'allow_specimen_sharing' => true,
            'price'                  => 180.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->stoolTest = LabTest::create([
            'lab_test_category_id'   => $micr->id,
            'code'                   => 'LFE-' . $uniq,
            'name'                   => 'Fecalysis (Stool Exam)',
            'normal_range'           => 'No ova/parasites',
            'unit'                   => 'qualitative',
            'specimen_type'          => 'Stool',
            'required_container'     => 'Sterile Stool Container',
            'allow_specimen_sharing' => true,
            'price'                  => 190.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);
    }

    /**
     * Scenarios 1–6:
     * - No barcode images, barcode scanning UI, or barcode label printing buttons anywhere in Lab Requests
     * - Specimen ID is the sole identifier used for lookup across all active requests
     * - Invalid Specimen ID returns clear error message
     * - Identification logs audit entry without fabricating receipt or inspection records
     */
    public function test_01_no_barcode_ui_and_specimen_id_lookup_across_multiple_patients(): void
    {
        $reqA = $this->createLabRequest($this->patientA, [$this->cbcTest->id, $this->hba1cTest->id, $this->urinalysisTest->id]);
        $reqB = $this->createLabRequest($this->patientB, [$this->cbcTest->id]);
        $reqC = $this->createLabRequest($this->patientC, [$this->stoolTest->id]);

        $specA = $reqA->items()->where('lab_test_id', $this->cbcTest->id)->firstOrFail()->currentSpecimen();
        $specB = $reqB->specimens()->firstOrFail();
        $specC = $reqC->specimens()->firstOrFail();

        // Lab Requests index: exact 8 columns, Specimen ID modal, zero barcode UI/icons/printing
        $indexRes = $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.index'));
        $indexRes->assertStatus(200)
            ->assertDontSee('Specimen Tracking')
            ->assertDontSee('<th>Specimen Type</th>', false)
            ->assertDontSee('<th>Specimen Status</th>', false)
            ->assertDontSee('bi-upc-scan')
            ->assertDontSee('Scan barcode')
            ->assertDontSee('Print All Specimen Labels')
            ->assertSee('<th>Request No</th>', false)
            ->assertSee('<th>Patient</th>', false)
            ->assertSee('<th>Doctor</th>', false)
            ->assertSee('<th>Tests</th>', false)
            ->assertSee('<th>Priority</th>', false)
            ->assertSee('<th>Request Status</th>', false)
            ->assertSee('<th>Date</th>', false)
            ->assertSee('<th>Actions</th>', false)
            ->assertSee('Identify Specimen')
            ->assertSee('identifySpecimenIdInput')
            ->assertSee('Enter Specimen ID (e.g., SPEC-2026-00006)');

        // Manual Specimen ID lookup across 3 different patients (case-insensitive / trimmed)
        foreach ([[$specA, $this->patientA], [$specB, $this->patientB], [$specC, $this->patientC]] as [$specimen, $patient]) {
            $manualInput = '  ' . strtolower($specimen->specimen_no) . '  ';
            $lookup = $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
                ->getJson(route('lab.specimens.identify', ['specimen_id' => $manualInput]));

            $lookup->assertStatus(200)
                ->assertJson([
                    'found'                  => true,
                    'mismatch'               => false,
                    'specimen_no'            => $specimen->specimen_no,
                    'patient_name'           => $patient->full_name,
                    'patient_no'             => $patient->patient_no,
                    'request_no'             => $specimen->labRequest->request_no,
                    'specimen_type'          => $specimen->specimen_type,
                    'can_proceed_to_testing' => true,
                ]);
        }

        // Audit recorded WITHOUT fabricating receipt or inspection
        $this->assertDatabaseHas('activity_logs', [
            'user_id'       => $this->medTech->id,
            'action'        => 'Lab Specimen Identified',
            'loggable_type' => LabSpecimen::class,
            'loggable_id'   => $specB->id,
        ]);
        $specB->refresh();
        $this->assertEquals(LabSpecimen::STATUS_AWAITING, $specB->status);
        $this->assertNull($specB->received_at);
        $this->assertEquals(0, LabSpecimenInspection::where('lab_specimen_id', $specB->id)->count());

        // Invalid Specimen ID returns 422 with clear error message
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->getJson(route('lab.specimens.identify', ['specimen_id' => 'SPEC-2099-NOTFOUND']))
            ->assertStatus(422)
            ->assertJson(['found' => false])
            ->assertJsonFragment(['message' => 'Specimen ID [SPEC-2099-NOTFOUND] was not found. Verify the Specimen ID and try again.']);
    }

    /**
     * Scenarios 7, 8, 9, 10, 11, 12, 13:
     * - Simplified Lab Request Details layout (no receiving progress dashboard, no barcode SVGs, no Print Labels, no Acceptance column)
     * - Multiple specimens & shared multi-test specimen display correctly
     * - Direct Proceed to Testing transitions directly to Processing WITHOUT fabricating received/accepted/inspection records
     * - Rejected, superseded, and mismatched specimens cannot proceed to testing
     * - Independent multi-specimen processing + rejection/recollection + result encoding/verification/release + RBAC
     */
    public function test_02_simplified_request_details_direct_testing_rejection_and_rbac(): void
    {
        $req = $this->createLabRequest($this->patientA, [
            $this->cbcTest->id,
            $this->hba1cTest->id, // shares EDTA specimen with CBC
            $this->urinalysisTest->id,
            $this->stoolTest->id,
        ]);
        $otherReq = $this->createLabRequest($this->patientB, [$this->cbcTest->id]);

        $cbcItem   = $req->items()->where('lab_test_id', $this->cbcTest->id)->firstOrFail();
        $a1cItem   = $req->items()->where('lab_test_id', $this->hba1cTest->id)->firstOrFail();
        $uaItem    = $req->items()->where('lab_test_id', $this->urinalysisTest->id)->firstOrFail();
        $stoolItem = $req->items()->where('lab_test_id', $this->stoolTest->id)->firstOrFail();

        $bloodSpec = $cbcItem->currentSpecimen();
        $urineSpec = $uaItem->currentSpecimen();
        $stoolSpec = $stoolItem->currentSpecimen();
        $otherSpec = $otherReq->specimens()->firstOrFail();

        $this->assertEquals($bloodSpec->id, $a1cItem->currentSpecimen()->id, 'Compatible CBC + HbA1c share one specimen.');

        // Lab Request Details: single unified "Specimens & Requested Tests" card; zero separate "Specimen Information" / "Tests Ordered" cards; zero barcode UI
        $showRes = $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.show', $req));
        $showRes->assertStatus(200)
            ->assertSee('Laboratory Request Information')
            ->assertSee('Specimens &amp; Requested Tests', false)
            ->assertDontSee('Specimen Information (')
            ->assertDontSee('>Tests Ordered<', false)
            ->assertSee('<th>Specimen ID</th>', false)
            ->assertSee('<th>Requested Test</th>', false)
            ->assertSee('<th>Code</th>', false)
            ->assertSee('<th>Category</th>', false)
            ->assertSee('<th>Test Status</th>', false)
            ->assertDontSee('<th>Result</th>', false)
            ->assertSee($bloodSpec->specimen_no)
            ->assertSee($urineSpec->specimen_no)
            ->assertSee($stoolSpec->specimen_no)
            ->assertSee('Complete Blood Count (CBC)')
            ->assertSee('Hemoglobin A1c (HbA1c)')
            ->assertSee('Proceed to Testing')
            ->assertDontSee('Identify Specimen')
            ->assertDontSee('Multiple Specimens')
            ->assertDontSee('Specimen Receiving Progress')
            ->assertDontSee('Expected Specimens')
            ->assertDontSee('Print All Specimen Labels')
            ->assertDontSee('Print All Labels')
            ->assertDontSee('data-barcode', false)
            ->assertDontSee('barcode-svg', false)
            ->assertDontSee('bi-upc-scan')
            ->assertDontSee('<th>Acceptance</th>', false);

        // Verify ONE shared table header row (no duplicate headers across 3 specimen groups!) and zero duplicate test rows
        $html = $showRes->getContent();
        $this->assertEquals(1, substr_count($html, '<th>Specimen ID</th>'));
        $this->assertEquals(1, substr_count($html, '<th>Requested Test</th>'), 'Table header must appear strictly once for all specimen groups.');
        $this->assertEquals(1, substr_count($html, '<th>Code</th>'));
        $this->assertEquals(1, substr_count($html, '<th>Category</th>'));
        $this->assertEquals(1, substr_count($html, '<th>Test Status</th>'));
        $this->assertEquals(0, substr_count($html, '<th>Result</th>'));
        $this->assertEquals(1, substr_count($html, $this->cbcTest->code));
        $this->assertEquals(1, substr_count($html, $this->hba1cTest->code));
        $this->assertEquals(1, substr_count($html, $this->urinalysisTest->code));
        $this->assertEquals(1, substr_count($html, $this->stoolTest->code));

        // Admin & Super Admin can identify read-only, see NO Proceed to Testing button, and receive 403 on Proceed/Reject
        foreach ([$this->admin, $this->superAdmin] as $oversight) {
            $this->actingAs($oversight)->withSession(['otp_verified' => true])
                ->getJson(route('lab.specimens.identify', ['specimen_id' => $bloodSpec->specimen_no]))
                ->assertStatus(200)
                ->assertJson(['found' => true, 'specimen_no' => $bloodSpec->specimen_no]);

            $this->actingAs($oversight)->withSession(['otp_verified' => true])
                ->get(route('lab.requests.show', $req))
                ->assertStatus(200)
                ->assertDontSee('Proceed to Testing');

            $this->actingAs($oversight)->withSession(['otp_verified' => true])
                ->post(route('lab.specimens.proceed', $bloodSpec))
                ->assertStatus(403);
        }

        // Doctor cannot proceed to testing or reject specimens
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.specimens.proceed', $bloodSpec))
            ->assertStatus(403);

        // Request/Patient mismatch blocked on Proceed to Testing
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->post(route('lab.specimens.proceed', $otherSpec), [
                'expected_lab_request_id' => $req->id,
            ])->assertSessionHasErrors('specimen');

        // Direct Proceed to Testing for Blood -> transitions directly to Processing WITHOUT fabricating received/accepted/inspection!
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->post(route('lab.specimens.proceed', $bloodSpec), [
                'expected_lab_request_id' => $req->id,
                'expected_patient_id'     => $this->patientA->id,
            ])->assertRedirect(route('lab.requests.show', $req));

        $bloodSpec->refresh();
        $this->assertEquals(LabSpecimen::STATUS_PROCESSING, $bloodSpec->status);
        $this->assertEquals($this->medTech->id, $bloodSpec->processing_started_by);
        $this->assertNotNull($bloodSpec->processing_started_at);
        $this->assertNull($bloodSpec->received_at, 'Proceed to Testing must NOT fabricate received_at.');
        $this->assertNull($bloodSpec->accepted_at, 'Proceed to Testing must NOT fabricate accepted_at.');
        $this->assertEquals(0, LabSpecimenInspection::where('lab_specimen_id', $bloodSpec->id)->count(), 'Proceed to Testing must NOT fabricate inspection records.');

        // Both CBC & HbA1c on shared Blood specimen are now eligible; Urine & Stool remain Awaiting Specimen!
        $this->assertTrue($cbcItem->fresh()->isEligibleForTesting());
        $this->assertTrue($a1cItem->fresh()->isEligibleForTesting());
        $this->assertEquals(LabSpecimen::STATUS_AWAITING, $urineSpec->fresh()->status);
        $this->assertEquals(LabSpecimen::STATUS_AWAITING, $stoolSpec->fresh()->status);
        $this->assertFalse($uaItem->fresh()->isEligibleForTesting());

        // Duplicate Proceed to Testing blocked
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->post(route('lab.specimens.proceed', $bloodSpec))
            ->assertSessionHasErrors('specimen');

        // Encode, verify, and release CBC -> Doctor only sees Released result!
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $cbcItem->id,
                'result_value'        => '7.91',
            ])->assertRedirect();

        $cbcResult = LabResult::where('lab_request_item_id', $cbcItem->id)->firstOrFail();

        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.show', $req))
            ->assertStatus(200)
            ->assertDontSee('7.91');

        $this->actingAs($this->seniorMedTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.results.validate', $cbcResult));
        $this->actingAs($this->seniorMedTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.results.release', $cbcResult));

        $this->assertEquals('Partially Completed', $req->fresh()->status);
        $this->assertEquals(LabSpecimen::STATUS_PROCESSING, $bloodSpec->fresh()->status, 'Shared specimen stays Processing until HbA1c is also released.');

        // Release HbA1c -> shared Blood specimen transitions cleanly to Completed!
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $a1cItem->id,
                'result_value'        => '5.1',
            ])->assertRedirect();
        $a1cResult = LabResult::where('lab_request_item_id', $a1cItem->id)->firstOrFail();
        $this->actingAs($this->seniorMedTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.results.validate', $a1cResult));
        $this->actingAs($this->seniorMedTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.results.release', $a1cResult));
        $this->assertEquals(LabSpecimen::STATUS_COMPLETED, $bloodSpec->fresh()->status);

        // Doctor sees released results cleanly
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.show', $req))
            ->assertStatus(200)
            ->assertSee('7.91')
            ->assertSee('5.1');

        // Reject Urine directly from Lab Requests (even from Awaiting Specimen!) -> replacement generated, rejected blocked
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.specimens.reject', $urineSpec), [
                'rejection_reason' => 'Container leaking on arrival',
            ])->assertRedirect();

        $replacementUrine = $uaItem->fresh()->currentSpecimen();
        $this->assertEquals($urineSpec->id, $replacementUrine->replaced_specimen_id);
        $this->assertEquals(LabSpecimen::STATUS_AWAITING, $stoolSpec->fresh()->status);

        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->post(route('lab.specimens.proceed', $urineSpec))
            ->assertSessionHasErrors('specimen');

        // Superseded specimen blocked from proceeding
        SpecimenRequestedTest::where('specimen_id', $otherSpec->id)
            ->update(['is_current' => false, 'active_flag' => null, 'replaced_at' => now(), 'replacement_reason' => 'Superseded']);
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->post(route('lab.specimens.proceed', $otherSpec))
            ->assertSessionHasErrors('specimen');
    }

    /**
     * Scenarios 3, 5, 6, 11, 12:
     * - Unassigned requested test appears in dedicated "Awaiting Specimen Assignment" subgroup (no fake Specimen ID)
     * - Historical/legacy specimen with "Multiple Specimens" or missing catalog type displays actual type or "Not specified"
     * - Rejected specimen appears in "Rejected & Historical Specimens" while active replacement holds live test rows (zero duplicate rows)
     */
    public function test_03_unassigned_tests_subgroup_no_misleading_multiple_specimens_and_deduplicated_rejection(): void
    {
        $cat = LabTestCategory::firstOrCreate(['code' => 'SERO'], ['name' => 'Serology', 'is_active' => true]);
        $uniq = substr(uniqid('', true), -5);

        // Create a test with genuinely missing specimen_type & container
        $unconfiguredTest = LabTest::create([
            'lab_test_category_id'   => $cat->id,
            'code'                   => 'UNCF-' . $uniq,
            'name'                   => 'Unconfigured Assay',
            'specimen_type'          => null,
            'required_container'     => null,
            'allow_specimen_sharing' => true,
            'price'                  => 300.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        // Attempting to submit an unconfigured test via HTTP MUST be blocked server-side (zero Specimen IDs created)
        $specCountBeforeBlocked = LabSpecimen::count();
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id' => $this->patientC->id,
                'priority'   => 'Routine',
                'tests'      => [$unconfiguredTest->id],
            ])->assertSessionHasErrors('tests');
        $this->assertEquals($specCountBeforeBlocked, LabSpecimen::count());

        // Legacy/historical request initialized directly for an unconfigured test -> specimen_type must NOT become "Multiple Specimens"!
        $reqUnconf = LabRequest::create([
            'request_no'    => 'LR-LEG-' . rand(1000, 9999),
            'patient_id'    => $this->patientC->id,
            'doctor_id'     => $this->doctor->id,
            'priority'      => 'Routine',
            'specimen_type' => 'Not specified',
            'status'        => 'Pending',
            'requested_at'  => now(),
        ]);
        \App\Models\LabRequestItem::create([
            'lab_request_id' => $reqUnconf->id,
            'lab_test_id'    => $unconfiguredTest->id,
            'status'         => 'Awaiting Specimen',
            'price_snapshot' => 300.00,
        ]);
        app(\App\Services\Lab\SpecimenWorkflowService::class)->initializeSpecimensForRequest($reqUnconf, $this->doctor);
        $unconfSpec = $reqUnconf->specimens()->firstOrFail();
        $this->assertNotEquals('Multiple Specimens', $unconfSpec->specimen_type);
        $this->assertEquals('Not specified', $unconfSpec->display_specimen_type);
        $this->assertEquals('Not specified', $unconfSpec->display_container_type);

        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.show', $reqUnconf))
            ->assertStatus(200)
            ->assertSee($unconfSpec->specimen_no)
            ->assertDontSee('Multiple Specimens');

        // Legacy specimen already stored with "Multiple Specimens" in DB must resolve to actual catalog type when available!
        $reqMulti = $this->createLabRequest($this->patientA, [$this->cbcTest->id, $this->hba1cTest->id]);
        $sharedSpec = $reqMulti->specimens()->firstOrFail();
        $sharedSpec->update(['specimen_type' => 'Multiple Specimens']);
        $this->assertEquals('Whole Blood (EDTA)', $sharedSpec->fresh()->display_specimen_type);

        // Add an unassigned requested test directly (no Specimen ID assigned yet)
        $unassignedItem = \App\Models\LabRequestItem::create([
            'lab_request_id' => $reqMulti->id,
            'lab_test_id'    => $this->stoolTest->id,
            'status'         => 'Awaiting Specimen',
            'price_snapshot' => 190.00,
        ]);

        $resWithUnassigned = $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.show', $reqMulti));
        $resWithUnassigned->assertStatus(200)
            ->assertSee('Specimens &amp; Requested Tests', false)
            ->assertSee($sharedSpec->specimen_no)
            ->assertDontSee('Multiple Specimens')
            ->assertSee('Awaiting Specimen Assignment')
            ->assertSee('No Specimen ID assigned')
            ->assertSee('Fecalysis (Stool Exam)');
        $this->assertEquals(1, substr_count($resWithUnassigned->getContent(), '<th>Requested Test</th>'), 'Unassigned subgroup must share the single table header row.');

        // Reject sharedSpec -> moves to Rejected & Historical Specimens, replacement becomes active group, zero duplicate live test codes!
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.specimens.reject', $sharedSpec), [
                'rejection_reason' => 'Clotted sample',
            ])->assertRedirect();

        $afterReject = $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.show', $reqMulti));
        $afterReject->assertStatus(200)
            ->assertSee('Rejected &amp; Historical Specimens', false)
            ->assertSee('Clotted sample')
            ->assertSee($sharedSpec->specimen_no)
            ->assertSee('Replacement for ' . $sharedSpec->specimen_no);

        // Each requested test code still appears strictly once in the live table rows
        $afterHtml = $afterReject->getContent();
        $this->assertEquals(1, substr_count($afterHtml, $this->cbcTest->code));
        $this->assertEquals(1, substr_count($afterHtml, $this->hba1cTest->code));
        $this->assertEquals(1, substr_count($afterHtml, $this->stoolTest->code));
        $this->assertNotNull($unassignedItem->id);
    }

    protected function createLabRequest(Patient $patient, array $testIds): LabRequest
    {
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id' => $patient->id,
                'priority'   => 'Routine',
                'tests'      => $testIds,
            ])->assertRedirect(route('lab.requests.index'));

        return LabRequest::where('patient_id', $patient->id)->latest('id')->firstOrFail();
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
            'lis.catalog.view',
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
