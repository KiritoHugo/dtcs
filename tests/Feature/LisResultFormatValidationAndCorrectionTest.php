<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\LabRequest;
use App\Models\LabRequestItem;
use App\Models\LabResult;
use App\Models\LabResultCorrection;
use App\Models\LabSpecimen;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Lab\SpecimenWorkflowService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LisResultFormatValidationAndCorrectionTest extends TestCase
{
    use DatabaseTransactions;

    protected User $doctor;
    protected User $encoderMedTech;     // has lis.results.enter ONLY
    protected User $authorizedMedTech;  // has enter + verify + release + correct
    protected User $admin;

    protected Patient $patient;
    protected LabTest $bunTest;
    protected LabTest $ns1Test;
    protected LabTest $hbsagTest;
    protected LabTest $ucsTest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureRolesAndPermissions();

        $uniq = substr(uniqid('', true), -6);
        $this->doctor            = $this->makeUser('doctor', "rf_doc_{$uniq}@dtcs.test", 'Dr. Elena Cruz');
        $this->encoderMedTech    = $this->makeUser('med-tech', "rf_enc_{$uniq}@dtcs.test", 'Junior Tech');
        $this->authorizedMedTech = $this->makeUser('med-tech', "rf_auth_{$uniq}@dtcs.test", 'Maria Santos');
        $this->admin             = $this->makeUser('admin', "rf_adm_{$uniq}@dtcs.test", 'Hospital Admin');

        // Give authorizedMedTech senior verification/release/correction permissions via a dedicated role
        $seniorRole = Role::firstOrCreate(
            ['slug' => 'senior-med-tech'],
            ['name' => 'Senior Medical Technologist', 'dashboard_route' => 'lab.dashboard']
        );
        foreach (['lis.results.verify', 'lis.results.release', 'lis.results.correct'] as $slug) {
            $this->grantPerm($seniorRole, $slug);
        }
        $this->authorizedMedTech->roles()->syncWithoutDetaching([$seniorRole->id]);
        $this->authorizedMedTech = $this->authorizedMedTech->fresh('roles.permissions');

        // Strip verify/release/correct from the base med-tech role ONLY for encoderMedTech isolation test via a separate check?
        // Instead, detach verify/release/correct from a dedicated junior role? Note: LabResultController requires role `med-tech`.
        // So we test unauthorized verify/release/correct with a user who has `med-tech` ONLY after checking or via role permission.
        // We'll create a dedicated test role check in test_04 below without mutating the shared med-tech role globally.

        $this->patient = Patient::create([
            'patient_no'    => 'PAT-RF-' . rand(10000, 99999),
            'first_name'    => 'Lorenzo',
            'last_name'     => 'Bautista',
            'date_of_birth' => '1979-04-11',
            'gender'        => 'Male',
            'patient_type'  => 'Outpatient',
        ]);

        $chem = LabTestCategory::firstOrCreate(['code' => 'CHEM'], ['name' => 'Clinical Chemistry', 'is_active' => true]);
        $sero = LabTestCategory::firstOrCreate(['code' => 'SERO'], ['name' => 'Serology / Immunology', 'is_active' => true]);
        $uri  = LabTestCategory::firstOrCreate(['code' => 'URI'], ['name' => 'Urinalysis', 'is_active' => true]);

        $this->bunTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'TBUN-' . $uniq,
            'name'                   => 'Blood Urea Nitrogen (BUN)',
            'normal_range'           => '7–20',
            'unit'                   => 'mg/dL',
            'result_type'            => 'Numeric',
            'specimen_type'          => 'Serum',
            'required_container'     => 'Gold-top SST Tube',
            'allow_specimen_sharing' => true,
            'price'                  => 200.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->ns1Test = LabTest::create([
            'lab_test_category_id'   => $sero->id,
            'code'                   => 'TNS1-' . $uniq,
            'name'                   => 'Dengue NS1 Antigen',
            'normal_range'           => 'Negative',
            'unit'                   => 'mg/dL', // deliberately populated to verify qualitative display NEVER appends quantitative units
            'result_type'            => 'Qualitative',
            'qualitative_options'    => ['Positive', 'Negative'],
            'specimen_type'          => 'Serum',
            'required_container'     => 'Gold-top SST Tube',
            'allow_specimen_sharing' => true,
            'price'                  => 600.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->hbsagTest = LabTest::create([
            'lab_test_category_id'   => $sero->id,
            'code'                   => 'THBS-' . $uniq,
            'name'                   => 'Hepatitis B Surface Antigen (HBsAg)',
            'normal_range'           => 'Non-reactive',
            'unit'                   => '',
            'result_type'            => 'Qualitative',
            'qualitative_options'    => ['Reactive', 'Non-reactive'],
            'specimen_type'          => 'Serum',
            'required_container'     => 'Gold-top SST Tube',
            'allow_specimen_sharing' => true,
            'price'                  => 350.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->ucsTest = LabTest::create([
            'lab_test_category_id'   => $uri->id,
            'code'                   => 'TUCS-' . $uniq,
            'name'                   => 'Urine Culture & Sensitivity',
            'normal_range'           => 'No growth',
            'unit'                   => 'mg/dL', // deliberately populated to verify textual display NEVER appends numeric units
            'result_type'            => 'Text / Narrative',
            'specimen_type'          => 'Urine (Midstream Clean-Catch)',
            'required_container'     => 'Sterile Urine Cup',
            'allow_specimen_sharing' => false,
            'price'                  => 450.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);
    }

    /**
     * Scenarios 1, 2, 3, 4, 8, 12:
     * BUN accepts valid numeric results, rejects qualitative/invalid formats & unit tampering,
     * displays configured unit and reference range cleanly, and completes verify + release workflow.
     */
    public function test_01_quantitative_bun_validation_unit_tampering_and_display(): void
    {
        $item = $this->createProcessingItem($this->bunTest);

        // Reject qualitative & malformed values for quantitative BUN
        foreach (['positive', 'Positive', 'negative', 'Negative', '12 mg/dL', '12.3.4', 'abc', 'N/A'] as $badValue) {
            $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
                ->post(route('lab.results.store'), [
                    'lab_request_item_id' => $item->id,
                    'result_value'        => $badValue,
                ])->assertSessionHasErrors('result_value');
        }
        $this->assertNull($item->fresh()->result);

        // Reject browser-submitted unit manipulation
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $item->id,
                'result_value'        => '12',
                'unit'                => 'mmol/L',
            ])->assertSessionHasErrors('unit');

        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $item->id,
                'result_value'        => '12',
                'result_unit'         => 'g/L',
            ])->assertSessionHasErrors('result_unit');

        $this->assertNull($item->fresh()->result);

        // Accept valid numeric result for BUN
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $item->id,
                'result_value'        => '12',
                'remarks'             => 'Within reference interval',
            ])->assertRedirect(route('lab.results.index'));

        $result = LabResult::where('lab_request_item_id', $item->id)->firstOrFail();
        $this->assertEquals('12', $result->result_value);

        // Validate and release (single authorized MedTech with both permissions allowed per current policy)
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.results.validate', $result))->assertRedirect();
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.results.release', $result))->assertRedirect();

        $result->refresh();
        $this->assertEquals('Released', $result->status);
        $this->assertEquals($this->authorizedMedTech->id, $result->validated_by);
        $this->assertEquals($this->authorizedMedTech->id, $result->released_by);
        $this->assertNotNull($result->validated_at);
        $this->assertNotNull($result->released_at);

        // Hospital report layout displays value ("12"), unit ("mg/dL"), reference range ("7–20 mg/dL"), and Normal flag separately with NO warning banner
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.results.show', $result))
            ->assertStatus(200)
            ->assertSee('LABORATORY RESULT REPORT')
            ->assertSee('>Test Description</th>', false)
            ->assertSee('>Result</th>', false)
            ->assertSee('>Unit</th>', false)
            ->assertSee('>Reference Range</th>', false)
            ->assertSee('>Flag</th>', false)
            ->assertSee('12')
            ->assertSee('mg/dL')
            ->assertSee('7–20 mg/dL')
            ->assertSee('Normal')
            ->assertDontSee('Flagged Results Outside Reference Range')
            ->assertDontSee('result-format-warning');

        // Print view displays value, unit, reference range, and sign-off without app sidebar/navbar
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.results.print', $result))
            ->assertStatus(200)
            ->assertSee('LABORATORY RESULT REPORT')
            ->assertSee('12')
            ->assertSee('mg/dL')
            ->assertSee('7–20 mg/dL')
            ->assertSee('Performed By')
            ->assertSee('Validated By')
            ->assertSee('Released By')
            ->assertSee($this->authorizedMedTech->name);
    }

    /**
     * Scenarios 5, 6, 7:
     * Qualitative tests accept ONLY configured qualitative values and never display quantitative units.
     * Textual tests display descriptive findings cleanly without numeric units.
     */
    public function test_02_qualitative_and_textual_validation_and_unit_suppression(): void
    {
        $ns1Item = $this->createProcessingItem($this->ns1Test);
        $ucsItem = $this->createProcessingItem($this->ucsTest);

        // Qualitative NS1 rejects numeric values and unconfigured options (e.g. "Reactive" belongs to HBsAg, not NS1)
        foreach (['12', 'Reactive', 'Non-reactive', 'Borderline'] as $badQual) {
            $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
                ->post(route('lab.results.store'), [
                    'lab_request_item_id' => $ns1Item->id,
                    'result_value'        => $badQual,
                ])->assertSessionHasErrors('result_value');
        }

        // Accepts configured value (case-normalized to canonical "Positive")
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $ns1Item->id,
                'result_value'        => 'positive',
            ])->assertRedirect(route('lab.results.index'));

        $ns1Result = LabResult::where('lab_request_item_id', $ns1Item->id)->firstOrFail();
        $this->assertEquals('Positive', $ns1Result->result_value);

        // Display MUST NOT append "mg/dL" even though $ns1Test->unit was deliberately set to "mg/dL"
        $ns1Html = $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->get(route('lab.results.show', $ns1Result))
            ->assertStatus(200)
            ->assertSee('Positive')
            ->assertDontSee('Positive mg/dL')
            ->assertDontSee('Negative mg/dL')
            ->getContent();
        $this->assertStringNotContainsString('mg/dL', $ns1Html);

        // Textual UCS rejects > 255 characters
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $ucsItem->id,
                'result_value'        => str_repeat('A', 260),
            ])->assertSessionHasErrors('result_value');

        // Textual UCS accepts descriptive report and displays without numeric unit
        $finding = 'No growth after 48 hours of aerobic incubation';
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $ucsItem->id,
                'result_value'        => $finding,
            ])->assertRedirect(route('lab.results.index'));

        $ucsResult = LabResult::where('lab_request_item_id', $ucsItem->id)->firstOrFail();
        $ucsHtml = $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->get(route('lab.results.show', $ucsResult))
            ->assertStatus(200)
            ->assertSee($finding)
            ->assertDontSee($finding . ' mg/dL')
            ->getContent();
        $this->assertStringNotContainsString('mg/dL', $ucsHtml);
    }

    /**
     * Scenarios 9, 10:
     * Legacy non-conforming released BUN result ("positive"):
     * - Displays "positive" WITHOUT "mg/dL" and shows a review warning banner (never silently altered).
     * - Cannot be overwritten via PUT update or DELETE destroy (403).
     * - Authorized correction requires mandatory reason + valid numeric BUN value, preserves original value
     *   and original validation/release attribution in `lab_result_corrections`, logs audit trail, and renders history.
     */
    public function test_03_legacy_released_result_protection_display_and_authorized_correction_history(): void
    {
        $item = $this->createProcessingItem($this->bunTest);
        $origValidatedAt = now()->subHours(2);
        $origReleasedAt  = now()->subHour();

        // Simulate existing legacy released BUN record storing "positive"
        $legacyResult = LabResult::create([
            'lab_request_item_id' => $item->id,
            'technologist_id'     => $this->authorizedMedTech->id,
            'result_value'        => 'positive',
            'remarks'             => null,
            'status'              => 'Released',
            'validated_by'        => $this->authorizedMedTech->id,
            'validated_at'        => $origValidatedAt,
            'released_by'         => $this->authorizedMedTech->id,
            'released_at'         => $origReleasedAt,
        ]);

        // Display must NEVER show "positive mg/dL"; must display Not applied unit, Review Required flag, explanation, and keep stored "positive" untouched
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->get(route('lab.results.show', $legacyResult))
            ->assertStatus(200)
            ->assertSee('LABORATORY RESULT REPORT')
            ->assertSee('positive')
            ->assertDontSee('positive mg/dL')
            ->assertSee('Not applied')
            ->assertSee('Review Required')
            ->assertSee('Recorded result is not a valid numeric value for this quantitative test. Authorized correction is required.')
            ->assertSee('7–20 mg/dL')
            ->assertDontSee('Flagged Results Outside Reference Range')
            ->assertSee('Correct Released Result');

        $this->assertEquals('positive', $legacyResult->fresh()->result_value);

        // Released result CANNOT be silently overwritten via edit/update/delete
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->get(route('lab.results.edit', $legacyResult))->assertStatus(403);
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->put(route('lab.results.update', $legacyResult), ['result_value' => '12'])->assertStatus(403);
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->delete(route('lab.results.destroy', $legacyResult))->assertStatus(403);

        // Correction rejects missing/short reason
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.results.correct', $legacyResult), [
                'result_value'      => '12',
                'correction_reason' => 'short',
            ])->assertSessionHasErrors('correction_reason');

        // Correction ALSO rejects invalid non-numeric value for BUN
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.results.correct', $legacyResult), [
                'result_value'      => 'negative',
                'correction_reason' => 'Attempted qualitative correction on BUN',
            ])->assertSessionHasErrors('result_value');

        $this->assertEquals('positive', $legacyResult->fresh()->result_value);
        $this->assertEquals(0, LabResultCorrection::where('lab_result_id', $legacyResult->id)->count());

        // Authorized correction with valid numeric value + mandatory reason succeeds and preserves full history
        $reason = 'Transcription error: qualitative text was mistakenly encoded on quantitative BUN; verified analyzer printout reads 14.5.';
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.results.correct', $legacyResult), [
                'result_value'      => '14.5',
                'remarks'           => 'Verified against chemistry analyzer log',
                'correction_reason' => $reason,
            ])->assertRedirect(route('lab.results.show', $legacyResult));

        $legacyResult->refresh();
        $this->assertEquals('14.5', $legacyResult->result_value);
        $this->assertEquals('Released', $legacyResult->status);
        $this->assertEquals($this->authorizedMedTech->id, $legacyResult->validated_by);
        $this->assertEquals($this->authorizedMedTech->id, $legacyResult->released_by);

        $correction = LabResultCorrection::where('lab_result_id', $legacyResult->id)->firstOrFail();
        $this->assertEquals('positive', $correction->original_value);
        $this->assertEquals('14.5', $correction->corrected_value);
        $this->assertEquals($reason, $correction->reason);
        $this->assertEquals($this->authorizedMedTech->id, $correction->corrected_by);
        $this->assertEquals($this->authorizedMedTech->id, $correction->original_validated_by);
        $this->assertEquals($this->authorizedMedTech->id, $correction->original_released_by);
        $this->assertNotNull($correction->corrected_at);

        $this->assertDatabaseHas('activity_logs', [
            'action'        => 'Lab Result Corrected',
            'module'        => 'Laboratory',
            'loggable_type' => LabResult::class,
            'loggable_id'   => $legacyResult->id,
            'user_id'       => $this->authorizedMedTech->id,
        ]);

        // Result detail now shows separate "14.5" and "mg/dL", "Normal", "Corrected" badge, and original "positive" in Correction History
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.results.show', $legacyResult))
            ->assertStatus(200)
            ->assertSee('14.5')
            ->assertSee('mg/dL')
            ->assertSee('Normal')
            ->assertSee('Corrected')
            ->assertSee('Correction History')
            ->assertSee('positive')
            ->assertSee($reason)
            ->assertDontSee('result-format-warning');
    }

    /**
     * Scenario 11:
     * Unauthorized users (Doctor, Admin, and MedTech lacking verify/release/correct permissions)
     * cannot validate, release, or correct results; non-conforming Encoded values cannot be validated.
     */
    public function test_04_authorization_and_nonconforming_validation_gate(): void
    {
        $item = $this->createProcessingItem($this->bunTest);
        $encodedBad = LabResult::create([
            'lab_request_item_id' => $item->id,
            'technologist_id'     => $this->authorizedMedTech->id,
            'result_value'        => 'positive',
            'status'              => 'Encoded',
        ]);

        // Even an authorized verifier cannot validate a non-conforming Encoded value until edited to numeric
        $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.results.validate', $encodedBad))
            ->assertSessionHasErrors('result_value');
        $this->assertEquals('Encoded', $encodedBad->fresh()->status);

        // Fix to valid numeric value, then test RBAC on validate, release, and correct
        $encodedBad->update(['result_value' => '15']);

        foreach ([$this->doctor, $this->admin] as $unauth) {
            $this->actingAs($unauth)->withSession(['otp_verified' => true])
                ->patch(route('lab.results.validate', $encodedBad))->assertStatus(403);
            $this->actingAs($unauth)->withSession(['otp_verified' => true])
                ->patch(route('lab.results.release', $encodedBad))->assertStatus(403);
            $this->actingAs($unauth)->withSession(['otp_verified' => true])
                ->patch(route('lab.results.correct', $encodedBad), [
                    'result_value'      => '16',
                    'correction_reason' => 'Unauthorized correction attempt test',
                ])->assertStatus(403);
        }

        // MedTech WITHOUT lis.results.correct (revoke from base med-tech role inside this transaction only)
        $mtRole = Role::where('slug', 'med-tech')->firstOrFail();
        $correctPerm = Permission::where('slug', 'lis.results.correct')->firstOrFail();
        $mtRole->permissions()->detach($correctPerm->id);
        $juniorNoCorrect = $this->encoderMedTech->fresh('roles.permissions');

        $encodedBad->update(['status' => 'Released', 'validated_by' => $this->authorizedMedTech->id, 'released_by' => $this->authorizedMedTech->id]);

        $this->actingAs($juniorNoCorrect)->withSession(['otp_verified' => true])
            ->patch(route('lab.results.correct', $encodedBad), [
                'result_value'      => '16',
                'correction_reason' => 'MedTech without correction permission attempt',
            ])->assertStatus(403);
    }

    /**
     * Report Redesign Scenarios 4, 5, 6, 7, 8, 10:
     * - Valid numeric results outside configured range display High / Low flags; normal displays Normal (no abnormal alert).
     * - Multiple requested tests on one request render as separate rows in ONE clinical results table (Doctor sees Released only).
     * - Missing patient demographics and missing specimen timestamps do not fabricate data.
     * - Validation/release sign-off displays actual users and timestamps; print CSS hides app controls.
     */
    public function test_05_hospital_report_flags_multi_test_table_missing_metadata_and_print_layout(): void
    {
        // Patient with valid schema fields & specimen with missing collection/receipt timestamps
        $sparsePatient = Patient::create([
            'patient_no'    => 'PAT-SP-' . rand(10000, 99999),
            'first_name'    => 'Sparse',
            'last_name'     => 'Patient',
            'date_of_birth' => '1990-01-15',
            'gender'        => 'Female',
            'patient_type'  => 'Outpatient',
        ]);

        $req = LabRequest::create([
            'request_no'    => 'LR-RPT-' . rand(10000, 99999),
            'patient_id'    => $sparsePatient->id,
            'doctor_id'     => $this->doctor->id,
            'priority'      => 'Routine',
            'specimen_type' => 'Serum',
            'status'        => 'Partially Completed',
            'requested_at'  => now(),
        ]);

        $highBunItem = LabRequestItem::create([
            'lab_request_id' => $req->id,
            'lab_test_id'    => $this->bunTest->id,
            'status'         => 'Completed',
            'price_snapshot' => $this->bunTest->price,
        ]);

        $chem = LabTestCategory::firstOrCreate(['code' => 'CHEM'], ['name' => 'Clinical Chemistry', 'is_active' => true]);
        $lowTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'TCREA-' . substr(uniqid('', true), -4),
            'name'                   => 'Serum Creatinine',
            'normal_range'           => '0.7–1.2',
            'unit'                   => 'mg/dL',
            'result_type'            => 'Numeric',
            'specimen_type'          => 'Serum',
            'required_container'     => 'Gold-top SST Tube',
            'allow_specimen_sharing' => true,
            'price'                  => 200.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $lowCreaItem = LabRequestItem::create([
            'lab_request_id' => $req->id,
            'lab_test_id'    => $lowTest->id,
            'status'         => 'Completed',
            'price_snapshot' => $lowTest->price,
        ]);

        $unreleasedNs1Item = LabRequestItem::create([
            'lab_request_id' => $req->id,
            'lab_test_id'    => $this->ns1Test->id,
            'status'         => 'Completed',
            'price_snapshot' => $this->ns1Test->price,
        ]);

        // Initialize specimen with NO collected_at / received_at timestamps
        app(SpecimenWorkflowService::class)->initializeSpecimensForRequest($req, $this->doctor);
        $specimen = $req->specimens()->firstOrFail();

        $highBunRes = LabResult::create([
            'lab_request_item_id' => $highBunItem->id,
            'technologist_id'     => $this->authorizedMedTech->id,
            'result_value'        => '28',
            'remarks'             => 'Repeat run verified on chemistry analyzer.',
            'status'              => 'Released',
            'validated_by'        => $this->authorizedMedTech->id,
            'validated_at'        => now()->subMinutes(10),
            'released_by'         => $this->authorizedMedTech->id,
            'released_at'         => now()->subMinutes(5),
        ]);

        $lowCreaRes = LabResult::create([
            'lab_request_item_id' => $lowCreaItem->id,
            'technologist_id'     => $this->authorizedMedTech->id,
            'result_value'        => '0.4',
            'status'              => 'Released',
            'validated_by'        => $this->authorizedMedTech->id,
            'validated_at'        => now()->subMinutes(10),
            'released_by'         => $this->authorizedMedTech->id,
            'released_at'         => now()->subMinutes(5),
        ]);

        // Unreleased qualitative result on the same request — MUST stay hidden from Doctor!
        LabResult::create([
            'lab_request_item_id' => $unreleasedNs1Item->id,
            'technologist_id'     => $this->authorizedMedTech->id,
            'result_value'        => 'Positive',
            'status'              => 'Encoded',
        ]);

        // Doctor views released BUN report -> sees BOTH released tests in ONE table (High + Low), NEVER unreleased NS1
        $docRes = $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.results.show', $highBunRes));
        $docRes->assertStatus(200)
            ->assertSee('LABORATORY RESULT REPORT')
            ->assertSee($specimen->specimen_no)
            ->assertSee('Blood Urea Nitrogen (BUN)')
            ->assertSee('28')
            ->assertSee('High')
            ->assertSee('Serum Creatinine')
            ->assertSee('0.4')
            ->assertSee('Low')
            ->assertSee('Flagged Results Outside Reference Range')
            ->assertSee('Repeat run verified on chemistry analyzer.')
            ->assertSee('Not recorded') // missing collected_at / received_at shown honestly without fabrication
            ->assertSee('Age / Sex') // actual stored DOB & gender rendered accurately
            ->assertSee('Female')
            ->assertSee('Outpatient')
            ->assertDontSee('Dengue NS1 Antigen') // unreleased sibling test hidden from Doctor
            ->assertSee('Print Laboratory Report')
            ->assertSee('@media print', false);

        $this->assertEquals(1, substr_count($docRes->getContent(), 'id="laboratory-results-table"'));

        // MedTech views the same report -> sees all 3 encoded/released rows in one table
        $mtRes = $this->actingAs($this->authorizedMedTech)->withSession(['otp_verified' => true])
            ->get(route('lab.results.show', $highBunRes));
        $mtRes->assertStatus(200)
            ->assertSee('Blood Urea Nitrogen (BUN)')
            ->assertSee('Serum Creatinine')
            ->assertSee('Dengue NS1 Antigen')
            ->assertSee('Positive');
    }

    protected function createProcessingItem(LabTest $test): LabRequestItem
    {
        $req = LabRequest::create([
            'request_no'    => 'LR-RF-' . rand(10000, 99999),
            'patient_id'    => $this->patient->id,
            'doctor_id'     => $this->doctor->id,
            'priority'      => 'Routine',
            'specimen_type' => $test->specimen_type,
            'status'        => 'In Progress',
            'requested_at'  => now(),
        ]);

        $item = LabRequestItem::create([
            'lab_request_id' => $req->id,
            'lab_test_id'    => $test->id,
            'status'         => 'Processing',
            'price_snapshot' => $test->price,
        ]);

        $specimens = app(SpecimenWorkflowService::class)->initializeSpecimensForRequest($req, $this->doctor);
        /** @var LabSpecimen $sp */
        $sp = $specimens->firstOrFail();
        $sp->update([
            'status'                => LabSpecimen::STATUS_PROCESSING,
            'acceptance_status'     => LabSpecimen::ACCEPTANCE_ACCEPTED,
            'processing_started_by' => $this->authorizedMedTech->id,
            'processing_started_at' => now(),
        ]);

        return $item->fresh();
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

        foreach (['lis.view', 'lis.requests.view', 'lis.results.view'] as $slug) {
            $this->grantPerm($doctorRole, $slug);
            $this->grantPerm($adminRole, $slug);
        }

        foreach (['lis.view', 'lis.requests.view', 'lis.specimens.view', 'lis.specimens.process', 'lis.results.view', 'lis.results.enter'] as $slug) {
            $this->grantPerm($mtRole, $slug);
        }
    }

    protected function grantPerm(Role $role, string $slug): void
    {
        $perm = Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'module' => 'Laboratory']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
    }
}
