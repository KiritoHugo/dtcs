<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\RadiologyReport;
use App\Models\RadiologyRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RadiologyReportButtonsTest extends TestCase
{
    use DatabaseTransactions;

    private User $radTech;
    private User $radiologist;
    private User $admin;
    private User $doctor;
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure roles exist
        $radTechRole = Role::firstOrCreate(
            ['slug' => 'rad-tech'],
            ['name' => 'Radiologic Technologist', 'slug' => 'rad-tech', 'dashboard_route' => 'radiology.dashboard']
        );
        $radiologistRole = Role::firstOrCreate(
            ['slug' => 'radiologist'],
            ['name' => 'Radiologist', 'slug' => 'radiologist', 'dashboard_route' => 'radiology.dashboard']
        );
        $adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'System Administrator', 'slug' => 'admin', 'dashboard_route' => 'admin.dashboard']
        );
        $doctorRole = Role::firstOrCreate(
            ['slug' => 'doctor'],
            ['name' => 'Doctor', 'slug' => 'doctor', 'dashboard_route' => 'doctor.dashboard']
        );

        // Ensure permissions
        $preparePerm = \App\Models\Permission::firstOrCreate(
            ['slug' => 'ris.reports.prepare'],
            ['name' => 'Prepare Radiology Reports', 'module' => 'Radiology']
        );
        if (! $radTechRole->permissions()->where('permissions.id', $preparePerm->id)->exists()) {
            $radTechRole->permissions()->attach($preparePerm->id);
        }

        $uniq = uniqid();

        // 1. Rad Tech (Jose Reyes profile)
        $this->radTech = User::create([
            'name'        => 'Jose Reyes Test',
            'email'       => "radtech_test_{$uniq}@dtcs.com",
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . rand(1000, 9999),
            'department'  => 'Radiology',
            'is_active'   => true,
        ]);
        $this->radTech->roles()->attach($radTechRole);

        // 2. Radiologist (Dr. Ana Lim profile)
        $this->radiologist = User::create([
            'name'        => 'Dr. Ana Lim Test',
            'email'       => "radiologist_test_{$uniq}@dtcs.com",
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . rand(1000, 9999),
            'department'  => 'Radiology',
            'is_active'   => true,
        ]);
        $this->radiologist->roles()->attach($radiologistRole);

        // 3. Admin
        $this->admin = User::create([
            'name'        => 'Admin User Test',
            'email'       => "admin_test_{$uniq}@dtcs.com",
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . rand(1000, 9999),
            'department'  => 'Administration',
            'is_active'   => true,
        ]);
        $this->admin->roles()->attach($adminRole);

        // 4. Doctor
        $this->doctor = User::create([
            'name'        => 'Doctor Test',
            'email'       => "doctor_test_{$uniq}@dtcs.com",
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . rand(1000, 9999),
            'department'  => 'Clinical',
            'is_active'   => true,
        ]);
        $this->doctor->roles()->attach($doctorRole);

        // Patient
        $this->patient = Patient::create([
            'patient_no'    => 'PAT-' . rand(10000, 99999),
            'first_name'    => 'Carlos',
            'last_name'     => 'Mendoza',
            'date_of_birth' => '1988-03-22',
            'gender'        => 'Male',
        ]);
    }

    /**
     * Test radiologist can save report as draft and view it without blade syntax errors.
     */
    public function test_radiologist_save_as_draft_and_view_report(): void
    {
        $req = RadiologyRequest::create([
            'request_no'   => 'RAD-REQ-' . rand(1000, 9999),
            'patient_id'   => $this->patient->id,
            'doctor_id'    => $this->doctor->id,
            'modality'     => 'X-Ray',
            'body_part'    => 'Chest PA',
            'priority'     => 'Routine',
            'status'       => 'Completed',
            'requested_at' => now(),
            'completed_at' => now(),
        ]);

        // 1. Visit create page
        $createPageResponse = $this->actingAs($this->radiologist)
            ->get(route('radiology.reports.create', ['radiology_request_id' => $req->id]));
        $createPageResponse->assertOk();
        $createPageResponse->assertSee('Save as Draft Report');

        // 2. Click "Save as Draft Report"
        $storeResponse = $this->actingAs($this->radiologist)->post(route('radiology.reports.store'), [
            'radiology_request_id' => $req->id,
            'findings'             => 'Lungs are well-expanded and clear without focal consolidation.',
            'impression'           => 'Normal chest radiograph findings. No active infiltrates.',
            'recommendations'      => 'Routine clinical follow-up as indicated.',
        ]);

        $report = RadiologyReport::where('radiology_request_id', $req->id)->first();
        $this->assertNotNull($report);
        $this->assertEquals('Draft', $report->status);
        $this->assertEquals($this->radiologist->id, $report->radiologist_id);

        $storeResponse->assertRedirect(route('radiology.reports.show', $report));

        // 3. Follow redirect to show page -> MUST RENDER OK without blade syntax errors
        $showResponse = $this->actingAs($this->radiologist)->get(route('radiology.reports.show', $report));
        $showResponse->assertOk();
        $showResponse->assertSee('Diagnostic Report Details');
        $showResponse->assertSee('Findings');
        $showResponse->assertSee('Clinical Impression');
        $showResponse->assertSee('Approve Report');

        // 4. Verify "View Diagnostic Report" on request show page
        $reqShowResponse = $this->actingAs($this->radiologist)->get(route('radiology.requests.show', $req));
        $reqShowResponse->assertOk();
        $reqShowResponse->assertSee('View Diagnostic Report');
        $reqShowResponse->assertSee('View Full Diagnostic Report');
    }

    /**
     * Test rad-tech with ris.reports.prepare can save report as draft and view it.
     */
    public function test_rad_tech_save_as_draft_and_view_report(): void
    {
        $req = RadiologyRequest::create([
            'request_no'   => 'RAD-REQ-' . rand(1000, 9999),
            'patient_id'   => $this->patient->id,
            'doctor_id'    => $this->doctor->id,
            'modality'     => 'CT Scan',
            'body_part'    => 'Head Plain',
            'priority'     => 'STAT',
            'status'       => 'Completed',
            'requested_at' => now(),
            'completed_at' => now(),
        ]);

        // 1. Visit create page
        $createResponse = $this->actingAs($this->radTech)
            ->get(route('radiology.reports.create', ['radiology_request_id' => $req->id]));
        $createResponse->assertOk();
        $createResponse->assertSee('Save as Draft Report');

        // 2. Submit "Save as Draft Report"
        $storeResponse = $this->actingAs($this->radTech)->post(route('radiology.reports.store'), [
            'radiology_request_id' => $req->id,
            'findings'             => 'Technologist initial review: High quality slices obtained. No acute motion artifacts.',
            'impression'           => 'Draft preliminary imaging study prepared for radiologist interpretation.',
            'recommendations'      => 'Awaiting formal reading by radiologist.',
        ]);

        $report = RadiologyReport::where('radiology_request_id', $req->id)->first();
        $this->assertNotNull($report);
        $this->assertEquals('Draft', $report->status);

        $storeResponse->assertRedirect(route('radiology.reports.show', $report));

        // 3. View report show page as rad-tech
        $showResponse = $this->actingAs($this->radTech)->get(route('radiology.reports.show', $report));
        $showResponse->assertOk();
        $showResponse->assertSee('Diagnostic Report Details');
        $showResponse->assertSee('Edit Report Findings');

        // 4. Rad-tech sees buttons on request show page
        $reqShowResponse = $this->actingAs($this->radTech)->get(route('radiology.requests.show', $req));
        $reqShowResponse->assertOk();
        $reqShowResponse->assertSee('View Diagnostic Report');
        $reqShowResponse->assertSee('View Full Diagnostic Report');
    }

    /**
     * Test admin can also save report as draft and view it.
     */
    public function test_admin_save_as_draft_and_view_report(): void
    {
        $req = RadiologyRequest::create([
            'request_no'   => 'RAD-REQ-' . rand(1000, 9999),
            'patient_id'   => $this->patient->id,
            'doctor_id'    => $this->doctor->id,
            'modality'     => 'Ultrasound',
            'body_part'    => 'Whole Abdomen',
            'priority'     => 'Routine',
            'status'       => 'Completed',
            'requested_at' => now(),
            'completed_at' => now(),
        ]);

        // 1. Admin visits create
        $createResponse = $this->actingAs($this->admin)
            ->get(route('radiology.reports.create', ['radiology_request_id' => $req->id]));
        $createResponse->assertOk();

        // 2. Admin saves as draft
        $storeResponse = $this->actingAs($this->admin)->post(route('radiology.reports.store'), [
            'radiology_request_id' => $req->id,
            'findings'             => 'Liver is normal in size and echotexture with smooth margins.',
            'impression'           => 'Normal whole abdominal ultrasound study.',
        ]);

        $report = RadiologyReport::where('radiology_request_id', $req->id)->first();
        $this->assertNotNull($report);
        $storeResponse->assertRedirect(route('radiology.reports.show', $report));

        // 3. Admin views report
        $showResponse = $this->actingAs($this->admin)->get(route('radiology.reports.show', $report));
        $showResponse->assertOk();
    }

    /**
     * Test duplicate report submission is validated cleanly.
     */
    public function test_duplicate_report_submission_shows_validation_error(): void
    {
        $req = RadiologyRequest::create([
            'request_no'   => 'RAD-REQ-' . rand(1000, 9999),
            'patient_id'   => $this->patient->id,
            'doctor_id'    => $this->doctor->id,
            'modality'     => 'X-Ray',
            'body_part'    => 'Chest PA',
            'priority'     => 'Routine',
            'status'       => 'Completed',
            'requested_at' => now(),
            'completed_at' => now(),
        ]);

        RadiologyReport::create([
            'radiology_request_id' => $req->id,
            'radiologist_id'       => $this->radiologist->id,
            'findings'             => 'Existing report findings text here.',
            'impression'           => 'Existing report impression text here.',
            'status'               => 'Draft',
        ]);

        // Attempting to create duplicate report fails validation cleanly
        $response = $this->actingAs($this->radiologist)->post(route('radiology.reports.store'), [
            'radiology_request_id' => $req->id,
            'findings'             => 'Duplicate report findings attempt.',
            'impression'           => 'Duplicate report impression attempt.',
        ]);

        $response->assertSessionHasErrors('radiology_request_id');
    }
}

