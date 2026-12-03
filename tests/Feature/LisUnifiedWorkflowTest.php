<?php

namespace Tests\Feature;

use App\Models\LabCriticalAlert;
use App\Models\LabRequest;
use App\Models\LabRequestItem;
use App\Models\LabResource;
use App\Models\LabResult;
use App\Models\LabSpecimen;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LisUnifiedWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $doctor;
    protected User $medTech;
    protected User $seniorMedTech;
    protected User $radTech;
    protected User $radiologist;
    protected User $patientUser;
    protected Patient $patient;
    protected LabTest $cbcTest;
    protected LabTest $urinalysisTest;
    protected LabTest $potassiumTest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureRolesAndPermissions();

        $uniq = uniqid();
        $this->doctor        = $this->makeUser('doctor', "lis_doc_{$uniq}@dtcs.test", 'Dr. Elena Santos');
        $this->medTech       = $this->makeUser('med-tech', "lis_mt_{$uniq}@dtcs.test", 'Marco Reyes, RMT');
        $this->seniorMedTech = $this->makeUser('med-tech', "lis_smt_{$uniq}@dtcs.test", 'Clarissa Lim, RMT');
        $seniorRole = Role::firstOrCreate(
            ['slug' => 'senior-med-tech'],
            ['name' => 'Senior Medical Technologist', 'dashboard_route' => 'lab.dashboard']
        );
        foreach (['lis.results.verify', 'lis.results.release', 'lis.catalog.approve_ranges', 'lis.alerts.manage', 'lis.alerts.acknowledge'] as $slug) {
            $this->grantPerm($seniorRole, $slug);
        }
        $this->seniorMedTech->roles()->attach($seniorRole->id);

        $this->radTech     = $this->makeUser('rad-tech', "lis_rt_{$uniq}@dtcs.test", 'Rad Tech Blocked');
        $this->radiologist = $this->makeUser('radiologist', "lis_rad_{$uniq}@dtcs.test", 'Dr. Rad Blocked');
        $this->patientUser = $this->makeUser('patient', "lis_pat_{$uniq}@dtcs.test", 'Patient Blocked');

        $this->patient = Patient::create([
            'patient_no'    => 'PAT-LIS-' . rand(10000, 99999),
            'first_name'    => 'Rafael',
            'last_name'     => 'Mendoza',
            'date_of_birth' => '1988-03-14',
            'gender'        => 'Male',
            'patient_type'  => 'Outpatient',
            'phone'         => '09171234567',
        ]);

        $hema = LabTestCategory::firstOrCreate(['code' => 'HEMA'], ['name' => 'Hematology', 'is_active' => true]);
        $chem = LabTestCategory::firstOrCreate(['code' => 'CHEM'], ['name' => 'Clinical Chemistry', 'is_active' => true]);
        $micr = LabTestCategory::firstOrCreate(['code' => 'CMIC'], ['name' => 'Clinical Microscopy', 'is_active' => true]);

        $this->cbcTest = LabTest::create([
            'lab_test_category_id'        => $hema->id,
            'code'                        => 'CBC-' . strtoupper(substr($uniq, -5)),
            'name'                        => 'Complete Blood Count (CBC)',
            'normal_range'                => '4.5 - 11.0',
            'unit'                        => 'x10^9/L',
            'specimen_type'               => 'Whole Blood (EDTA)',
            'required_container'          => 'Lavender-top EDTA Tube',
            'expected_turnaround_minutes' => 60,
            'price'                       => 380.00,
            'is_active'                   => true,
            'availability_status'         => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->urinalysisTest = LabTest::create([
            'lab_test_category_id'        => $micr->id,
            'code'                        => 'UA-' . strtoupper(substr($uniq, -5)),
            'name'                        => 'Urinalysis',
            'normal_range'                => 'Clear / Straw',
            'unit'                        => 'qualitative',
            'result_type'                 => 'Semi-Quantitative',
            'specimen_type'               => 'Urine (Midstream)',
            'required_container'          => 'Sterile Urine Cup',
            'expected_turnaround_minutes' => 45,
            'price'                       => 180.00,
            'is_active'                   => true,
            'availability_status'         => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->potassiumTest = LabTest::create([
            'lab_test_category_id'            => $chem->id,
            'code'                            => 'K-' . strtoupper(substr($uniq, -5)),
            'name'                            => 'Serum Potassium (K+)',
            'normal_range'                    => '3.5 - 5.1',
            'unit'                            => 'mmol/L',
            'specimen_type'                   => 'Serum',
            'required_container'              => 'Gold-top SST Tube',
            'expected_turnaround_minutes'     => 90,
            'price'                           => 260.00,
            'is_active'                       => true,
            'availability_status'             => LabTest::AVAILABILITY_AVAILABLE,
            'critical_low'                    => 2.5,
            'critical_high'                   => 6.5,
            'critical_threshold_notes'        => 'Hospital Critical Value Policy 2026',
            'critical_thresholds_approved_by' => $this->seniorMedTech->id,
            'critical_thresholds_approved_at' => now(),
        ]);
    }

    public function test_01_and_02_request_starts_awaiting_specimen_and_blocks_testing_before_acceptance(): void
    {
        $res = $this->actingAs($this->doctor)
            ->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id'     => $this->patient->id,
                'priority'       => 'Routine',
                'specimen_type'  => 'Whole Blood (EDTA)',
                'clinical_notes' => 'Pre-employment baseline labs',
                'tests'          => [$this->cbcTest->id],
            ]);

        $res->assertRedirect(route('lab.requests.index'));

        $labRequest = LabRequest::where('patient_id', $this->patient->id)->latest()->firstOrFail();
        $item       = $labRequest->items()->firstOrFail();
        $specimen   = $labRequest->specimens()->firstOrFail();

        // Separate Request Status & Specimen Status + Historical Price Snapshot
        $this->assertEquals('Pending', $labRequest->status);
        $this->assertEquals(LabSpecimen::STATUS_AWAITING, $specimen->status);
        $this->assertEquals(LabSpecimen::ACCEPTANCE_PENDING, $specimen->acceptance_status);
        $this->assertEquals(LabSpecimen::STATUS_AWAITING, $labRequest->specimen_summary_status);
        $this->assertFalse($labRequest->isReadyForProcessing());
        $this->assertEquals(380.00, (float) $item->price_snapshot);

        // Visible in Lab Requests with Awaiting Specimen status and NOT Ready for Processing
        $indexRes = $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->get(route('lab.requests.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee($labRequest->request_no);
        $indexRes->assertSee('Awaiting Specimen');

        // Testing / result encoding blocked while Awaiting Specimen
        $blocked = $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $item->id,
                'result_value'        => '6.8',
            ]);
        $blocked->assertSessionHasErrors('lab_request_item_id');
        $this->assertDatabaseMissing('lab_results', ['lab_request_item_id' => $item->id]);
    }

    public function test_03_to_07_unified_workflow_for_patient_provided_and_hospital_collected_specimens(): void
    {
        foreach ([LabSpecimen::SOURCE_PATIENT, LabSpecimen::SOURCE_HOSPITAL] as $source) {
            $this->actingAs($this->doctor)
                ->withSession(['otp_verified' => true])
                ->post(route('lab.requests.store'), [
                    'patient_id'    => $this->patient->id,
                    'priority'      => 'Routine',
                    'specimen_type' => 'Whole Blood (EDTA)',
                    'tests'         => [$this->cbcTest->id],
                ])->assertRedirect();

            $labRequest = LabRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();
            $item       = $labRequest->items()->firstOrFail();
            $specimen   = $labRequest->specimens()->firstOrFail();

            // Receive physically — still NOT accepted!
            $this->actingAs($this->medTech)
                ->withSession(['otp_verified' => true])
                ->patch(route('lab.specimens.receive', $specimen), [
                    'collection_source' => $source,
                    'notes'             => "Arrived via {$source}",
                ])->assertRedirect();

            $specimen->refresh();
            $this->assertEquals(LabSpecimen::STATUS_RECEIVED, $specimen->status);
            $this->assertEquals(LabSpecimen::ACCEPTANCE_PENDING, $specimen->acceptance_status);
            $this->assertEquals($source, $specimen->collection_source);
            $this->assertEquals($this->medTech->id, $specimen->received_by);
            $this->assertNotNull($specimen->received_at);

            // Still blocked from testing while only Received (not yet Accepted)
            $this->actingAs($this->medTech)
                ->withSession(['otp_verified' => true])
                ->post(route('lab.results.store'), [
                    'lab_request_item_id' => $item->id,
                    'result_value'        => '7.1',
                ])->assertSessionHasErrors('lab_request_item_id');

            // Inspect & Accept via unified 6-point checklist
            $this->actingAs($this->medTech)
                ->withSession(['otp_verified' => true])
                ->post(route('lab.specimens.inspect', $specimen), [
                    'patient_identity_verified' => 1,
                    'specimen_type_verified'    => 1,
                    'labeling_verified'         => 1,
                    'container_suitable'        => 1,
                    'quantity_sufficient'       => 1,
                    'condition_acceptable'      => 1,
                    'decision'                  => LabSpecimen::ACCEPTANCE_ACCEPTED,
                    'issues_noted'              => 'Intact specimen verified',
                ])->assertRedirect();

            $specimen->refresh();
            $labRequest->refresh();
            $this->assertEquals(LabSpecimen::STATUS_ACCEPTED, $specimen->status);
            $this->assertEquals(LabSpecimen::ACCEPTANCE_ACCEPTED, $specimen->acceptance_status);
            $this->assertTrue($labRequest->isReadyForProcessing());
            $this->assertEquals('In Progress', $labRequest->status);

            // Start Processing
            $this->actingAs($this->medTech)
                ->withSession(['otp_verified' => true])
                ->patch(route('lab.specimens.process', $specimen))
                ->assertRedirect();
            $this->assertEquals(LabSpecimen::STATUS_PROCESSING, $specimen->fresh()->status);

            // Now eligible for testing -> encode, validate, release -> specimen Completed
            $this->actingAs($this->medTech)
                ->withSession(['otp_verified' => true])
                ->post(route('lab.results.store'), [
                    'lab_request_item_id' => $item->id,
                    'result_value'        => '7.2',
                    'remarks'             => 'Within normal limits',
                ])->assertRedirect(route('lab.results.index'));

            $result = LabResult::where('lab_request_item_id', $item->id)->firstOrFail();

            $this->actingAs($this->seniorMedTech)
                ->withSession(['otp_verified' => true])
                ->patch(route('lab.results.validate', $result))
                ->assertRedirect();

            $this->actingAs($this->seniorMedTech)
                ->withSession(['otp_verified' => true])
                ->patch(route('lab.results.release', $result))
                ->assertRedirect();

            $this->assertEquals(LabSpecimen::STATUS_COMPLETED, $specimen->fresh()->status);
            $this->assertEquals('Completed', $labRequest->fresh()->status);
        }
    }

    public function test_08_and_09_rejected_specimen_blocks_testing_and_allows_replacement_preserving_audit_history(): void
    {
        $this->actingAs($this->doctor)
            ->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id'    => $this->patient->id,
                'priority'      => 'Urgent',
                'specimen_type' => 'Whole Blood (EDTA)',
                'tests'         => [$this->cbcTest->id],
            ])->assertRedirect();

        $labRequest = LabRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();
        $item       = $labRequest->items()->firstOrFail();
        $original   = $labRequest->specimens()->firstOrFail();

        // Receive then reject
        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->patch(route('lab.specimens.receive', $original), [
                'collection_source' => LabSpecimen::SOURCE_HOSPITAL,
            ])->assertRedirect();

        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->patch(route('lab.specimens.reject', $original), [
                'rejection_reason' => 'Clotted EDTA blood tube; redraw required.',
            ])->assertRedirect();

        $original->refresh();
        $this->assertEquals(LabSpecimen::STATUS_REJECTED, $original->status);
        $this->assertEquals(LabSpecimen::ACCEPTANCE_REJECTED, $original->acceptance_status);
        $this->assertStringContainsString('Clotted EDTA', $original->rejection_reason);

        // Testing MUST be blocked for rejected specimen
        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $item->id,
                'result_value'        => '8.0',
            ])->assertSessionHasErrors('lab_request_item_id');

        // Register replacement specimen linked to original rejected specimen
        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->post(route('lab.specimens.recollect', $original), [
                'collection_source' => LabSpecimen::SOURCE_HOSPITAL,
                'notes'             => 'Fresh redraw received intact.',
            ])->assertRedirect();

        $replacement = LabSpecimen::where('replaced_specimen_id', $original->id)->firstOrFail();
        $this->assertEquals($labRequest->id, $replacement->lab_request_id);
        $this->assertEquals($item->id, $replacement->lab_request_item_id);
        $this->assertEquals(LabSpecimen::STATUS_RECEIVED, $replacement->status);

        // Original rejected specimen is preserved with full status history
        $this->assertDatabaseHas('lab_specimens', [
            'id'     => $original->id,
            'status' => LabSpecimen::STATUS_REJECTED,
        ]);
        $this->assertGreaterThanOrEqual(3, $original->statusHistories()->count());

        // Accept replacement -> testing now succeeds
        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->patch(route('lab.specimens.accept', $replacement))
            ->assertRedirect();

        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $item->id,
                'result_value'        => '6.9',
            ])->assertRedirect(route('lab.results.index'));
    }

    public function test_10_multi_specimen_request_does_not_become_ready_prematurely(): void
    {
        $this->actingAs($this->doctor)
            ->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id'    => $this->patient->id,
                'priority'      => 'Routine',
                'specimen_type' => 'Blood & Urine',
                'tests'         => [$this->cbcTest->id, $this->urinalysisTest->id],
            ])->assertRedirect();

        $labRequest = LabRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();
        $this->assertEquals(2, $labRequest->specimens()->count());

        $cbcItem   = $labRequest->items()->where('lab_test_id', $this->cbcTest->id)->firstOrFail();
        $urineItem = $labRequest->items()->where('lab_test_id', $this->urinalysisTest->id)->firstOrFail();
        $cbcSpec   = $labRequest->specimens()->where('lab_request_item_id', $cbcItem->id)->firstOrFail();
        $urineSpec = $labRequest->specimens()->where('lab_request_item_id', $urineItem->id)->firstOrFail();

        // Receive & Accept ONLY the CBC specimen; Urine specimen is still Awaiting Specimen
        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->patch(route('lab.specimens.receive', $cbcSpec), ['collection_source' => LabSpecimen::SOURCE_HOSPITAL]);
        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->patch(route('lab.specimens.accept', $cbcSpec));

        $labRequest->refresh();
        // Request must NOT be Ready for Processing yet!
        $this->assertFalse($labRequest->isReadyForProcessing());
        $this->assertEquals('Partially Accepted', $labRequest->specimen_summary_status);
        $this->assertEquals('Pending', $labRequest->status);

        // CBC test CAN proceed, while Urinalysis test MUST remain blocked
        $this->assertTrue($cbcItem->fresh()->isEligibleForTesting());
        $this->assertFalse($urineItem->fresh()->isEligibleForTesting());

        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $urineItem->id,
                'result_value'        => 'Clear',
            ])->assertSessionHasErrors('lab_request_item_id');

        // Once Urine specimen is received & accepted -> Request becomes Ready for Processing
        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->patch(route('lab.specimens.receive', $urineSpec), ['collection_source' => LabSpecimen::SOURCE_PATIENT]);
        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->patch(route('lab.specimens.accept', $urineSpec));

        $labRequest->refresh();
        $this->assertTrue($labRequest->isReadyForProcessing());
        $this->assertEquals('In Progress', $labRequest->status);
    }

    public function test_11_and_12_critical_result_generates_deduplicated_alert_with_separate_verification_notification_and_acknowledgement(): void
    {
        $this->actingAs($this->doctor)
            ->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id'    => $this->patient->id,
                'priority'      => 'STAT',
                'specimen_type' => 'Serum',
                'tests'         => [$this->potassiumTest->id],
            ])->assertRedirect();

        $labRequest = LabRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();
        $item       = $labRequest->items()->firstOrFail();
        $specimen   = $labRequest->specimens()->firstOrFail();

        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.specimens.receive', $specimen), ['collection_source' => LabSpecimen::SOURCE_HOSPITAL]);
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.specimens.accept', $specimen));

        // Encode critical high Potassium (7.1 >= 6.5 approved threshold)
        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $item->id,
                'result_value'        => '7.1',
                'remarks'             => 'Critical hyperkalemia — repeat run confirmed.',
            ])->assertRedirect(route('lab.results.index'));

        $result = LabResult::where('lab_request_item_id', $item->id)->firstOrFail();
        $alert  = LabCriticalAlert::where('lab_result_id', $result->id)->firstOrFail();

        $this->assertEquals(LabCriticalAlert::LEVEL_CRITICAL_HIGH, $alert->alert_level);
        $this->assertEquals(LabCriticalAlert::VERIF_PENDING, $alert->verification_status);
        $this->assertEquals(LabCriticalAlert::NOTIF_PENDING, $alert->notification_status);

        // Updating result again with critical high must NOT create a duplicate alert
        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->put(route('lab.results.update', $result), [
                'result_value' => '7.2',
                'remarks'      => 'Re-checked value 7.2',
            ])->assertRedirect();
        $this->assertEquals(1, LabCriticalAlert::where('lab_result_id', $result->id)->count());

        // Standard medTech without lis.results.verify CANNOT verify -> 403
        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->patch(route('lab.alerts.verify', $alert))
            ->assertStatus(403);

        // Senior verifier verifies -> verification_status becomes Verified, notification remains Pending
        $this->actingAs($this->seniorMedTech)
            ->withSession(['otp_verified' => true])
            ->patch(route('lab.alerts.verify', $alert))
            ->assertRedirect();

        $alert->refresh();
        $this->assertEquals(LabCriticalAlert::VERIF_VERIFIED, $alert->verification_status);
        $this->assertEquals(LabCriticalAlert::NOTIF_PENDING, $alert->notification_status);

        // Record physician notification -> becomes Notified (MUST NOT auto-acknowledge!)
        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->post(route('lab.alerts.notify', $alert), [
                'notified_recipient_id' => $this->doctor->id,
                'channel'               => 'Phone Call',
                'notes'                 => 'Called Dr. Santos on ward line.',
            ])->assertRedirect();

        $alert->refresh();
        $this->assertEquals(LabCriticalAlert::NOTIF_NOTIFIED, $alert->notification_status);
        $this->assertNull($alert->acknowledged_at);

        // Ordering doctor separately acknowledges alert
        $this->actingAs($this->doctor)
            ->withSession(['otp_verified' => true])
            ->post(route('lab.alerts.acknowledge', $alert), [
                'read_back_confirmed' => 1,
                'notes'               => 'Critical K+ 7.2 acknowledged; initiating ECG and calcium gluconate.',
            ])->assertRedirect();

        $alert->refresh();
        $this->assertEquals(LabCriticalAlert::NOTIF_ACKNOWLEDGED, $alert->notification_status);
        $this->assertEquals($this->doctor->id, $alert->acknowledged_by);
        $this->assertNotNull($alert->acknowledged_at);
        $this->assertEquals(3, $alert->notifications()->count()); // Verified + Notified + Acknowledged
    }

    public function test_13_catalog_allows_technical_config_and_versioned_ranges_while_locking_price_for_lab_staff(): void
    {
        // Lab staff can view approved price read-only in Test Catalog
        $catRes = $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->get(route('lab.catalog.show', $this->cbcTest));
        $catRes->assertStatus(200);
        $catRes->assertSee('380.00');
        $catRes->assertSee('Read-Only');

        // Lab staff CAN update technical specification
        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->patch(route('lab.catalog.update-technical', $this->cbcTest), [
                'specimen_type'               => 'Whole Blood (EDTA)',
                'required_container'          => 'Lavender-top K2-EDTA 4mL',
                'unit'                        => 'x10^9/L',
                'method'                      => 'Automated Flow Cytometry',
                'expected_turnaround_minutes' => 45,
                'availability_status'         => LabTest::AVAILABILITY_AVAILABLE,
            ])->assertRedirect();

        $this->assertEquals(45, $this->cbcTest->fresh()->expected_turnaround_minutes);
        $this->assertEquals(380.00, (float) $this->cbcTest->fresh()->price);

        // Lab staff CANNOT modify test service price -> 403 Forbidden & price unchanged
        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->patch(route('lab.catalog.update-technical', $this->cbcTest), [
                'price'               => 999.00,
                'availability_status' => LabTest::AVAILABILITY_AVAILABLE,
            ])->assertStatus(403);
        $this->assertEquals(380.00, (float) $this->cbcTest->fresh()->price);

        // Authorized lab verifier CAN add versioned reference range (v1 -> v2)
        $this->actingAs($this->seniorMedTech)
            ->withSession(['otp_verified' => true])
            ->post(route('lab.catalog.reference-ranges.store', $this->cbcTest), [
                'age_group'      => 'Adult (18-64 yrs)',
                'sex'            => 'Male',
                'range_low'      => 4.5,
                'range_high'     => 11.0,
                'range_text'     => '4.5 - 11.0',
                'unit'           => 'x10^9/L',
                'effective_date' => now()->toDateString(),
            ])->assertRedirect();

        $this->actingAs($this->seniorMedTech)
            ->withSession(['otp_verified' => true])
            ->post(route('lab.catalog.reference-ranges.store', $this->cbcTest), [
                'age_group'      => 'Adult (18-64 yrs)',
                'sex'            => 'Male',
                'range_low'      => 4.2,
                'range_high'     => 10.8,
                'range_text'     => '4.2 - 10.8',
                'unit'           => 'x10^9/L',
                'effective_date' => now()->toDateString(),
            ])->assertRedirect();

        $this->assertEquals(2, $this->cbcTest->referenceRanges()->count());
        $this->assertEquals(1, $this->cbcTest->activeReferenceRanges()->count());
        $this->assertEquals(2, $this->cbcTest->activeReferenceRanges()->first()->version);
    }

    public function test_14_and_15_resource_monitoring_sidebar_dashboard_and_unauthorized_role_blocks(): void
    {
        $resource = LabResource::create([
            'resource_code'      => 'LAB-TEST-' . uniqid(),
            'name'               => 'Chemistry Control Serum Level 1',
            'category'           => 'Control / Calibrator',
            'available_quantity' => 2.00,
            'reorder_level'      => 5.00,
            'unit'               => 'Vials',
            'lot_number'         => 'CTL-999',
            'expiration_date'    => now()->addMonths(3)->toDateString(),
            'storage_location'   => 'Chemistry Fridge 2',
            'supply_reference'   => 'SC-LIS-CTL1',
            'is_active'          => true,
        ]);

        // Lab staff can monitor resources & view low-stock advisory (read-only)
        $resPage = $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->get(route('lab.resources.index'));
        $resPage->assertStatus(200);
        $resPage->assertSee($resource->name);
        $resPage->assertSee('Low Stock');
        $resPage->assertSee('Read-Only Monitoring');

        $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->get(route('lab.resources.show', $resource))
            ->assertStatus(200)
            ->assertSee('SC-LIS-CTL1');

        // Med-Tech Dashboard & Sidebar checks (Specimen Tracking removed from sidebar; Lab Requests integrated)
        $dashRes = $this->actingAs($this->medTech)
            ->withSession(['otp_verified' => true])
            ->get(route('lab.dashboard'));
        $dashRes->assertStatus(200);
        $dashRes->assertDontSee('Specimen Tracking');
        $dashRes->assertSee('Lab Requests');
        $dashRes->assertSee('Lab Results');
        $dashRes->assertSee('Critical Alerts');
        $dashRes->assertSee('Test Catalog &amp; Reference Ranges', false);
        $dashRes->assertSee('Lab Resource Monitoring');
        $dashRes->assertSee('Awaiting Specimens');
        $dashRes->assertSee('Specimens Rejected');
        $dashRes->assertSee('Specimen Status Distribution');
        $dashRes->assertSee('Critical Alert Trends');
        $dashRes->assertDontSee('Quality Control &amp; Calibration', false);

        // Unauthorized roles (Radiology, Patient) blocked from LIS management routes -> 403
        foreach ([$this->radTech, $this->radiologist, $this->patientUser] as $blockedUser) {
            $this->actingAs($blockedUser)->withSession(['otp_verified' => true])
                ->get(route('lab.specimens.index'))->assertStatus(403);
            $this->actingAs($blockedUser)->withSession(['otp_verified' => true])
                ->get(route('lab.alerts.index'))->assertStatus(403);
            $this->actingAs($blockedUser)->withSession(['otp_verified' => true])
                ->get(route('lab.catalog.index'))->assertStatus(403);
            $this->actingAs($blockedUser)->withSession(['otp_verified' => true])
                ->get(route('lab.resources.index'))->assertStatus(403);
        }

        // Doctor cannot access Specimen Tracking or Lab Resource Monitoring -> 403
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.specimens.index'))->assertStatus(403);
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.resources.index'))->assertStatus(403);
    }

    protected function makeUser(string $roleSlug, string $email, string $name): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => ucfirst($roleSlug), 'dashboard_route' => 'dashboard']
        );

        $user = User::create([
            'name'        => $name,
            'email'       => $email,
            'password'    => bcrypt('password123'),
            'employee_id' => 'EMP-' . strtoupper(substr(md5(uniqid()), 0, 8)),
            'department'  => 'Laboratory',
            'is_active'   => true,
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    protected function grantPerm(Role $role, string $slug): void
    {
        $perm = Permission::firstOrCreate(
            ['slug' => $slug],
            ['name' => $slug, 'module' => 'Laboratory']
        );
        if (! $role->permissions()->where('permissions.id', $perm->id)->exists()) {
            $role->permissions()->attach($perm->id);
        }
    }

    protected function ensureRolesAndPermissions(): void
    {
        $map = [
            'doctor'      => ['lis.requests.view', 'lis.requests.create', 'lis.alerts.view', 'lis.alerts.acknowledge', 'lis.catalog.view'],
            'med-tech'    => ['lis.requests.view', 'lis.specimens.process', 'lis.specimens.view', 'lis.specimens.manage', 'lis.results.enter', 'lis.alerts.view', 'lis.alerts.manage', 'lis.alerts.acknowledge', 'lis.catalog.view', 'lis.catalog.manage', 'lis.resources.view'],
            'rad-tech'    => ['ris.requests.view'],
            'radiologist' => ['ris.requests.view'],
            'patient'     => [],
        ];

        foreach ($map as $slug => $perms) {
            $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'dashboard_route' => 'dashboard']);
            foreach ($perms as $p) {
                $this->grantPerm($role, $p);
            }
        }

        // Ensure baseline med-tech role does not hold verification/approval in this test
        $medTechRole = Role::where('slug', 'med-tech')->first();
        if ($medTechRole) {
            $restricted = Permission::whereIn('slug', ['lis.results.verify', 'lis.results.release', 'lis.catalog.approve_ranges'])->pluck('id');
            if ($restricted->isNotEmpty()) {
                $medTechRole->permissions()->detach($restricted->all());
            }
        }
    }
}
