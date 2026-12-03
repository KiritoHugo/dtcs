<?php

namespace Tests\Feature;

use App\Models\LabRequest;
use App\Models\LabResult;
use App\Models\LabSpecimen;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SpecimenRequestedTest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Verifies multi-specimen compatibility grouping, panel expansion, DB-level one-current-specimen
 * enforcement, split replacement recollection, and Doctor released-only result visibility.
 */
class LisMultiSpecimenWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $doctor;
    protected User $otherDoctor;
    protected User $medTech;
    protected User $seniorMedTech;
    protected Patient $patient;

    protected LabTest $cbcTest;
    protected LabTest $hba1cTest;
    protected LabTest $potassiumTest;
    protected LabTest $fbsTest;
    protected LabTest $randomGlucoseTest;
    protected LabTest $ptApttTest;
    protected LabTest $bloodCultureTest;
    protected LabTest $urinalysisTest;
    protected LabTest $stoolTest;
    protected LabTest $salivaTest;
    protected LabTest $executivePanel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureRolesAndPermissions();

        $uniq = substr(uniqid('', true), -6);
        $this->doctor        = $this->makeUser('doctor', "msw_doc_{$uniq}@dtcs.test", 'Dr. Maria Clara');
        $this->otherDoctor   = $this->makeUser('doctor', "msw_doc2_{$uniq}@dtcs.test", 'Dr. Jose Rizal');
        $this->medTech       = $this->makeUser('med-tech', "msw_mt_{$uniq}@dtcs.test", 'Paolo Cruz, RMT');
        $this->seniorMedTech = $this->makeUser('med-tech', "msw_smt_{$uniq}@dtcs.test", 'Lorna Vega, RMT');

        $seniorRole = Role::firstOrCreate(
            ['slug' => 'senior-med-tech'],
            ['name' => 'Senior Medical Technologist', 'dashboard_route' => 'lab.dashboard']
        );
        foreach (['lis.results.verify', 'lis.results.release'] as $slug) {
            $this->grantPerm($seniorRole, $slug);
        }
        $this->seniorMedTech->roles()->attach($seniorRole->id);

        $this->patient = Patient::create([
            'patient_no'    => 'PAT-MSW-' . rand(10000, 99999),
            'first_name'    => 'Gabriel',
            'last_name'     => 'Soriano',
            'date_of_birth' => '1985-06-20',
            'gender'        => 'Male',
            'patient_type'  => 'Outpatient',
        ]);

        $hema = LabTestCategory::firstOrCreate(['code' => 'HEMA'], ['name' => 'Hematology', 'is_active' => true]);
        $chem = LabTestCategory::firstOrCreate(['code' => 'CHEM'], ['name' => 'Clinical Chemistry', 'is_active' => true]);
        $micr = LabTestCategory::firstOrCreate(['code' => 'CMIC'], ['name' => 'Clinical Microscopy', 'is_active' => true]);
        $bact = LabTestCategory::firstOrCreate(['code' => 'BACT'], ['name' => 'Microbiology', 'is_active' => true]);

        $this->cbcTest = LabTest::create([
            'lab_test_category_id'   => $hema->id,
            'code'                   => 'MCBC-' . $uniq,
            'name'                   => 'Complete Blood Count (CBC)',
            'normal_range'           => '4.5 - 11.0',
            'unit'                   => 'x10^9/L',
            'specimen_type'          => 'Whole Blood (EDTA)',
            'required_container'     => 'Lavender-top EDTA Tube',
            'fasting_required'       => false,
            'allow_specimen_sharing' => true,
            'price'                  => 380.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->hba1cTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'MA1C-' . $uniq,
            'name'                   => 'Hemoglobin A1c (HbA1c)',
            'normal_range'           => '4.0 - 5.6',
            'unit'                   => '%',
            'specimen_type'          => 'Whole Blood (EDTA)',
            'required_container'     => 'Lavender-top EDTA Tube',
            'fasting_required'       => false,
            'allow_specimen_sharing' => true,
            'price'                  => 650.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->potassiumTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'MK-' . $uniq,
            'name'                   => 'Serum Potassium (K+)',
            'normal_range'           => '3.5 - 5.1',
            'unit'                   => 'mmol/L',
            'specimen_type'          => 'Serum',
            'required_container'     => 'Gold-top SST Tube',
            'fasting_required'       => false,
            'allow_specimen_sharing' => true,
            'price'                  => 260.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->randomGlucoseTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'MRBS-' . $uniq,
            'name'                   => 'Random Blood Sugar (RBS)',
            'normal_range'           => '70 - 140',
            'unit'                   => 'mg/dL',
            'specimen_type'          => 'Serum',
            'required_container'     => 'Gold-top SST Tube',
            'fasting_required'       => false,
            'allow_specimen_sharing' => true,
            'price'                  => 200.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->fbsTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'MFBS-' . $uniq,
            'name'                   => 'Fasting Blood Sugar (FBS)',
            'normal_range'           => '70 - 99',
            'unit'                   => 'mg/dL',
            'specimen_type'          => 'Serum',
            'required_container'     => 'Gold-top SST Tube',
            'fasting_required'       => true,
            'allow_specimen_sharing' => true,
            'price'                  => 220.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->ptApttTest = LabTest::create([
            'lab_test_category_id'   => $hema->id,
            'code'                   => 'MPT-' . $uniq,
            'name'                   => 'Prothrombin Time (PT/INR)',
            'normal_range'           => '11.0 - 13.5',
            'unit'                   => 'sec',
            'specimen_type'          => 'Citrated Plasma',
            'required_container'     => 'Light Blue Citrate Tube',
            'fasting_required'       => false,
            'allow_specimen_sharing' => true,
            'price'                  => 420.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->bloodCultureTest = LabTest::create([
            'lab_test_category_id'   => $bact->id,
            'code'                   => 'MBC-' . $uniq,
            'name'                   => 'Blood Culture & Sensitivity',
            'normal_range'           => 'No growth',
            'unit'                   => 'qualitative',
            'specimen_type'          => 'Whole Blood (EDTA)',
            'required_container'     => 'Lavender-top EDTA Tube',
            'fasting_required'       => false,
            'allow_specimen_sharing' => false,
            'price'                  => 1250.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->urinalysisTest = LabTest::create([
            'lab_test_category_id'   => $micr->id,
            'code'                   => 'MUA-' . $uniq,
            'name'                   => 'Urinalysis',
            'normal_range'           => 'Clear / Straw',
            'unit'                   => 'qualitative',
            'specimen_type'          => 'Urine (Midstream)',
            'required_container'     => 'Sterile Urine Cup',
            'allow_specimen_sharing' => true,
            'price'                  => 180.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->stoolTest = LabTest::create([
            'lab_test_category_id'   => $micr->id,
            'code'                   => 'MFE-' . $uniq,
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

        $this->salivaTest = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'MSAL-' . $uniq,
            'name'                   => 'Salivary Cortisol',
            'normal_range'           => '0.1 - 1.5',
            'unit'                   => 'ug/dL',
            'specimen_type'          => 'Saliva',
            'required_container'     => 'Salivette Swab Tube',
            'allow_specimen_sharing' => true,
            'price'                  => 890.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->executivePanel = LabTest::create([
            'lab_test_category_id'   => $chem->id,
            'code'                   => 'MEXEC-' . $uniq,
            'name'                   => 'Executive Baseline Panel',
            'specimen_type'          => 'Multiple Specimens',
            'required_container'     => 'Per Component Test',
            'is_panel'               => true,
            'allow_specimen_sharing' => true,
            'price'                  => 1100.00,
            'is_active'              => true,
            'availability_status'    => LabTest::AVAILABILITY_AVAILABLE,
        ]);
        $this->executivePanel->panelComponents()->attach([
            $this->cbcTest->id        => ['sort_order' => 1],
            $this->hba1cTest->id      => ['sort_order' => 2],
            $this->urinalysisTest->id => ['sort_order' => 3],
        ]);
    }

    public function test_01_multi_specimen_compatibility_grouping_and_panel_expansion(): void
    {
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id' => $this->patient->id,
                'priority'   => 'Urgent',
                'tests'      => [
                    $this->cbcTest->id,
                    $this->hba1cTest->id,
                    $this->potassiumTest->id,
                    $this->randomGlucoseTest->id,
                    $this->fbsTest->id,
                    $this->ptApttTest->id,
                    $this->bloodCultureTest->id,
                    $this->urinalysisTest->id,
                    $this->stoolTest->id,
                    $this->salivaTest->id,
                ],
            ])->assertRedirect(route('lab.requests.index'));

        $req = LabRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();
        $this->assertCount(10, $req->items);
        $this->assertCount(8, $req->specimens);

        $ids = $req->specimens->pluck('specimen_no')->all();
        $this->assertCount(8, array_unique($ids));

        // Panel expansion creates 3 component items and 2 specimens (shared EDTA + Urine)
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id' => $this->patient->id,
                'priority'   => 'Routine',
                'tests'      => [$this->executivePanel->id],
            ])->assertRedirect(route('lab.requests.index'));

        $panelReq = LabRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();
        $this->assertCount(3, $panelReq->items);
        $this->assertCount(2, $panelReq->specimens);
    }

    public function test_02_db_one_current_assignment_constraint_and_mid_processing_rejection_preservation(): void
    {
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id' => $this->patient->id,
                'priority'   => 'STAT',
                'tests'      => [$this->cbcTest->id, $this->hba1cTest->id, $this->urinalysisTest->id],
            ]);

        $req         = LabRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();
        $cbcItem     = $req->items()->where('lab_test_id', $this->cbcTest->id)->firstOrFail();
        $a1cItem     = $req->items()->where('lab_test_id', $this->hba1cTest->id)->firstOrFail();
        $uaItem      = $req->items()->where('lab_test_id', $this->urinalysisTest->id)->firstOrFail();
        $sharedBlood = $cbcItem->currentSpecimen();
        $urineSpec   = $uaItem->currentSpecimen();

        // DB unique constraint strictly prevents two active current assignments on one requested_test_id
        $triggered = false;
        try {
            DB::transaction(function () use ($urineSpec, $cbcItem) {
                SpecimenRequestedTest::create([
                    'specimen_id'       => $urineSpec->id,
                    'requested_test_id' => $cbcItem->id,
                    'is_current'        => true,
                    'active_flag'       => 1,
                    'assigned_at'       => now(),
                ]);
            });
        } catch (QueryException $e) {
            $triggered = true;
        }
        $this->assertTrue($triggered);

        // Proceed to testing on Blood & Urine; encode preliminary result on CBC
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->post(route('lab.specimens.proceed', $sharedBlood));
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->post(route('lab.specimens.proceed', $urineSpec));
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $cbcItem->id,
                'result_value'        => '9.1',
                'remarks'             => 'Preliminary before clot detected',
            ]);
        $prelim = LabResult::where('lab_request_item_id', $cbcItem->id)->firstOrFail();

        // Reject shared Blood mid-processing -> preserves original Specimen ID, historical assignments, preliminary result; Urine untouched
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.specimens.reject', $sharedBlood), [
                'rejection_reason' => 'Micro-clots detected during hematology run',
            ])->assertRedirect();

        $this->assertEquals(LabSpecimen::STATUS_REJECTED, $sharedBlood->fresh()->status);
        $this->assertEquals(LabSpecimen::STATUS_PROCESSING, $urineSpec->fresh()->status);
        $this->assertDatabaseHas('lab_results', ['id' => $prelim->id, 'result_value' => '9.1', 'status' => 'Encoded']);

        $replacement = $cbcItem->fresh()->currentSpecimen();
        $this->assertEquals($sharedBlood->id, $replacement->replaced_specimen_id);
        $this->assertEquals($replacement->id, $a1cItem->fresh()->currentSpecimen()->id);

        // Changing catalog sharing before another rejection splits replacement into 2 separate Specimen IDs
        $this->hba1cTest->update(['allow_specimen_sharing' => false]);
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.specimens.reject', $replacement), [
                'rejection_reason' => 'Insufficient volume on redraw',
            ])->assertRedirect();

        $this->assertNotEquals(
            $cbcItem->fresh()->currentSpecimen()->id,
            $a1cItem->fresh()->currentSpecimen()->id
        );
    }

    public function test_03_doctor_privacy_and_unreleased_result_protection(): void
    {
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->post(route('lab.requests.store'), [
                'patient_id' => $this->patient->id,
                'priority'   => 'Routine',
                'tests'      => [$this->cbcTest->id],
            ]);

        $req      = LabRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();
        $item     = $req->items()->firstOrFail();
        $specimen = $item->currentSpecimen();

        // Another doctor gets 403 on show and print
        $this->actingAs($this->otherDoctor)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.show', $req))->assertStatus(403);
        $this->actingAs($this->otherDoctor)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.print', $req))->assertStatus(403);

        // MedTech proceeds & encodes unreleased result -> hidden from ordering doctor on show, print, and results.show
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->post(route('lab.specimens.proceed', $specimen));
        $this->actingAs($this->medTech)->withSession(['otp_verified' => true])
            ->post(route('lab.results.store'), [
                'lab_request_item_id' => $item->id,
                'result_value'        => '14.872',
                'remarks'             => 'UNRELEASED_NOTE',
            ]);
        $result = LabResult::where('lab_request_item_id', $item->id)->firstOrFail();

        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.show', $req))
            ->assertStatus(200)
            ->assertDontSee('14.872')
            ->assertDontSee('UNRELEASED_NOTE');
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.print', $req))
            ->assertStatus(200)
            ->assertDontSee('14.872');
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.results.show', $result))
            ->assertStatus(403);

        // Once released by Senior MedTech, Doctor can view cleanly
        $this->actingAs($this->seniorMedTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.results.validate', $result));
        $this->actingAs($this->seniorMedTech)->withSession(['otp_verified' => true])
            ->patch(route('lab.results.release', $result));

        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.show', $req))
            ->assertStatus(200)
            ->assertSee('14.872');
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.requests.print', $req))
            ->assertStatus(200)
            ->assertSee('14.872');
        $this->actingAs($this->doctor)->withSession(['otp_verified' => true])
            ->get(route('lab.results.show', $result))
            ->assertStatus(200)
            ->assertSee('14.872');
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
