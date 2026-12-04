<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\Permission;
use App\Models\RadiologyReport;
use App\Models\RadiologyRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RadiologyReportButtonsTest extends TestCase
{
    use DatabaseTransactions;

    private User $radiology;
    private User $legacyRadTech;
    private User $admin;
    private User $doctor;
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $radiologyRole = Role::firstOrCreate(
            ['slug' => 'radiology'],
            ['name' => 'Radiology', 'slug' => 'radiology', 'dashboard_route' => 'radiology.dashboard']
        );
        $radTechRole = Role::firstOrCreate(
            ['slug' => 'rad-tech'],
            ['name' => 'Radiologic Technologist', 'slug' => 'rad-tech', 'dashboard_route' => 'radiology.dashboard']
        );
        $adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'System Administrator', 'slug' => 'admin', 'dashboard_route' => 'admin.dashboard']
        );
        $doctorRole = Role::firstOrCreate(
            ['slug' => 'doctor'],
            ['name' => 'Doctor', 'slug' => 'doctor', 'dashboard_route' => 'doctor.dashboard']
        );

        foreach ([
            'ris.requests.view',
            'ris.procedures.manage',
            'ris.images.upload',
            'ris.images.view',
            'ris.reports.prepare',
            'ris.reports.review',
            'ris.reports.delete',
            'ris.reports.approve',
            'ris.reports.release',
            'ris.reports.print',
            'diagnostics.results.view',
        ] as $slug) {
            $perm = Permission::firstOrCreate(
                ['slug' => $slug],
                ['name' => $slug, 'module' => 'Radiology']
            );
            $radiologyRole->permissions()->syncWithoutDetaching([$perm->id]);
        }

        $uniq = uniqid();

        $this->radiology = User::create([
            'name'        => 'Dr. Ana Lim Test',
            'email'       => "radiology_test_{$uniq}@dtcs.com",
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . rand(1000, 9999),
            'department'  => 'Radiology',
            'is_active'   => true,
        ]);
        $this->radiology->roles()->attach($radiologyRole);

        $this->legacyRadTech = User::create([
            'name'        => 'Jose Reyes Legacy Test',
            'email'       => "radtech_test_{$uniq}@dtcs.com",
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . rand(1000, 9999),
            'department'  => 'Radiology',
            'is_active'   => false,
        ]);
        $this->legacyRadTech->roles()->attach($radTechRole);

        $this->admin = User::create([
            'name'        => 'Admin User Test',
            'email'       => "admin_test_{$uniq}@dtcs.com",
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . rand(1000, 9999),
            'department'  => 'Administration',
            'is_active'   => true,
        ]);
        $this->admin->roles()->attach($adminRole);

        $this->doctor = User::create([
            'name'        => 'Doctor Test',
            'email'       => "doctor_test_{$uniq}@dtcs.com",
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . rand(1000, 9999),
            'department'  => 'Clinical',
            'is_active'   => true,
        ]);
        $this->doctor->roles()->attach($doctorRole);

        $this->patient = Patient::create([
            'patient_no'    => 'PAT-' . rand(10000, 99999),
            'first_name'    => 'Carlos',
            'last_name'     => 'Mendoza',
            'date_of_birth' => '1988-03-22',
            'gender'        => 'Male',
        ]);
    }

    public function test_radiology_save_as_draft_and_view_report(): void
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
        $createPageResponse = $this->actingAs($this->radiology)
            ->get(route('radiology.reports.create', ['radiology_request_id' => $req->id]));
        $createPageResponse->assertOk();
        $createPageResponse->assertSee('Save as Draft Report');
        $createPageResponse->assertSee('Technique');

        // 2. Click "Save as Draft Report"
        $storeResponse = $this->actingAs($this->radiology)->post(route('radiology.reports.store'), [
            'radiology_request_id' => $req->id,
            'technique'            => 'Standard upright PA and lateral chest radiograph.',
            'findings'             => 'Lungs are well-expanded and clear without focal consolidation.',
            'impression'           => 'Normal chest radiograph findings. No active infiltrates.',
            'recommendations'      => 'Routine clinical follow-up as indicated.',
        ]);

        $report = RadiologyReport::where('radiology_request_id', $req->id)->first();
        $this->assertNotNull($report);
        $this->assertEquals('Draft', $report->status);
        $this->assertEquals($this->radiology->id, $report->radiologist_id);

        $storeResponse->assertRedirect(route('radiology.reports.show', $report));

        // 3. Follow redirect to show page
        $showResponse = $this->actingAs($this->radiology)->get(route('radiology.reports.show', $report));
        $showResponse->assertOk();
        $showResponse->assertSee('Diagnostic Report Details');
        $showResponse->assertSee('Findings');
        $showResponse->assertSee('Clinical Impression');
        $showResponse->assertSee('Approve Report');
        $showResponse->assertSee('Return for Correction');
        $showResponse->assertSee('Edit Report Findings');
        $showResponse->assertSee('Delete Report');

        // 4. Verify "View Diagnostic Report" on request show page
        $reqShowResponse = $this->actingAs($this->radiology)->get(route('radiology.requests.show', $req));
        $reqShowResponse->assertOk();
        $reqShowResponse->assertSee('View Diagnostic Report');
        $reqShowResponse->assertSee('View Full Diagnostic Report');
    }

    public function test_legacy_rad_tech_cannot_access_report_creation(): void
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

        $this->actingAs($this->legacyRadTech)
            ->get(route('radiology.reports.create', ['radiology_request_id' => $req->id]))
            ->assertRedirect(route('login'));
    }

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

        $createResponse = $this->actingAs($this->admin)
            ->get(route('radiology.reports.create', ['radiology_request_id' => $req->id]));
        $createResponse->assertOk();

        $storeResponse = $this->actingAs($this->admin)->post(route('radiology.reports.store'), [
            'radiology_request_id' => $req->id,
            'findings'             => 'Liver is normal in size and echotexture with smooth margins.',
            'impression'           => 'Normal whole abdominal ultrasound study.',
        ]);

        $report = RadiologyReport::where('radiology_request_id', $req->id)->first();
        $this->assertNotNull($report);
        $storeResponse->assertRedirect(route('radiology.reports.show', $report));

        $showResponse = $this->actingAs($this->admin)->get(route('radiology.reports.show', $report));
        $showResponse->assertOk();
    }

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
            'radiologist_id'       => $this->radiology->id,
            'findings'             => 'Existing report findings text here.',
            'impression'           => 'Existing report impression text here.',
            'status'               => 'Draft',
        ]);

        $response = $this->actingAs($this->radiology)->post(route('radiology.reports.store'), [
            'radiology_request_id' => $req->id,
            'findings'             => 'Duplicate report findings attempt.',
            'impression'           => 'Duplicate report impression attempt.',
        ]);

        $response->assertSessionHasErrors('radiology_request_id');
    }
}
