<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\RadiologyImage;
use App\Models\RadiologyReport;
use App\Models\RadiologyRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RadiologySingleAccountConsolidationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $radiologyUser;
    protected User $disabledRadTech;
    protected User $doctorA;
    protected User $doctorB;
    protected User $medTech;
    protected User $pharmacist;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $radiologyRole = Role::firstOrCreate(
            ['slug' => 'radiology'],
            ['name' => 'Radiology', 'dashboard_route' => 'radiology.dashboard']
        );
        $radTechRole = Role::firstOrCreate(
            ['slug' => 'rad-tech'],
            ['name' => 'Radiologic Technologist', 'dashboard_route' => 'radiology.dashboard']
        );
        $doctorRole = Role::firstOrCreate(
            ['slug' => 'doctor'],
            ['name' => 'Doctor', 'dashboard_route' => 'doctor.dashboard']
        );
        $medTechRole = Role::firstOrCreate(
            ['slug' => 'med-tech'],
            ['name' => 'Medical Technologist', 'dashboard_route' => 'lab.dashboard']
        );
        $pharmacistRole = Role::firstOrCreate(
            ['slug' => 'pharmacist'],
            ['name' => 'Pharmacist', 'dashboard_route' => 'pharmacy.dashboard']
        );

        foreach ($this->requiredRisPermissions() as $slug) {
            $perm = Permission::firstOrCreate(
                ['slug' => $slug],
                ['name' => $slug, 'module' => 'Radiology']
            );
            $radiologyRole->permissions()->syncWithoutDetaching([$perm->id]);
        }

        $uniq = uniqid();

        $this->radiologyUser = User::create([
            'name'        => 'Dr. Ana Lim (Consolidated)',
            'email'       => "ris_single_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-RIS-' . substr(md5($uniq), 0, 6),
            'department'  => 'Radiology',
            'is_active'   => true,
        ]);
        $this->radiologyUser->roles()->attach($radiologyRole->id);

        $this->disabledRadTech = User::create([
            'name'        => 'Jose Reyes (Disabled Legacy)',
            'email'       => "ris_legacy_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-LEG-' . substr(md5($uniq), 0, 6),
            'department'  => 'Radiology',
            'is_active'   => false,
        ]);
        $this->disabledRadTech->roles()->attach($radTechRole->id);

        $this->doctorA = User::create([
            'name'        => 'Dr. Requesting Physician',
            'email'       => "doc_a_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-DA-' . substr(md5($uniq), 0, 6),
            'department'  => 'Internal Medicine',
            'is_active'   => true,
        ]);
        $this->doctorA->roles()->attach($doctorRole->id);

        $this->doctorB = User::create([
            'name'        => 'Dr. Unrelated Physician',
            'email'       => "doc_b_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-DB-' . substr(md5($uniq), 0, 6),
            'department'  => 'Surgery',
            'is_active'   => true,
        ]);
        $this->doctorB->roles()->attach($doctorRole->id);

        $this->medTech = User::create([
            'name'        => 'Maria Santos (LIS)',
            'email'       => "lis_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-MT-' . substr(md5($uniq), 0, 6),
            'department'  => 'Laboratory',
            'is_active'   => true,
        ]);
        $this->medTech->roles()->attach($medTechRole->id);

        $this->pharmacist = User::create([
            'name'        => 'Pedro Garcia (PMS)',
            'email'       => "pms_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-PH-' . substr(md5($uniq), 0, 6),
            'department'  => 'Pharmacy',
            'is_active'   => true,
        ]);
        $this->pharmacist->roles()->attach($pharmacistRole->id);

        $this->patient = Patient::create([
            'patient_no'    => 'PAT-RIS-' . rand(10000, 99999),
            'first_name'    => 'Elena',
            'last_name'     => 'Cruz',
            'date_of_birth' => '1991-04-12',
            'gender'        => 'Female',
            'patient_type'  => 'Outpatient',
        ]);
    }

    /* ════════════════════════════════════════════════════════════════════════
       1. ACCOUNT & ROLE CONSOLIDATION TESTS
       ════════════════════════════════════════════════════════════════════════ */

    public function test_seeded_database_has_single_active_radiology_account_and_disabled_legacy_rad_tech(): void
    {
        // Primary consolidated Radiology account (User ID 5 - Dr. Ana Lim)
        $primary = User::with('roles')->find(5);
        $this->assertNotNull($primary, 'Primary Radiology account (User ID 5) must exist.');
        $this->assertTrue((bool) $primary->is_active, 'Primary Radiology account must be active.');
        $this->assertTrue($primary->hasRole('radiology'), 'User ID 5 must have the consolidated radiology role.');
        $this->assertFalse($primary->hasRole('radiologist'), 'User ID 5 must not remain on the legacy radiologist role.');

        // Legacy Rad-Tech account (User ID 4 - Jose Reyes) preserved in DB but disabled
        $legacy = User::with('roles')->find(4);
        $this->assertNotNull($legacy, 'Legacy rad-tech user (User ID 4) must be preserved for historical integrity.');
        $this->assertFalse((bool) $legacy->is_active, 'Legacy rad-tech account must be disabled (is_active = false).');

        // Consolidated radiology role has every required RIS permission
        $radiologyRole = Role::with('permissions')->where('slug', 'radiology')->first();
        $this->assertNotNull($radiologyRole);
        $this->assertSame('radiology.dashboard', $radiologyRole->dashboard_route);

        $assignedSlugs = $radiologyRole->permissions->pluck('slug')->all();
        foreach ($this->requiredRisPermissions() as $requiredSlug) {
            $this->assertContains($requiredSlug, $assignedSlugs, "Missing RIS permission [{$requiredSlug}] on radiology role.");
        }
    }

    public function test_disabled_legacy_rad_tech_cannot_login_or_access_ris_routes(): void
    {
        // Login attempt fails because account is inactive
        $loginResponse = $this->post(route('login'), [
            'email'    => $this->disabledRadTech->email,
            'password' => 'password',
        ]);
        $loginResponse->assertSessionHasErrors();
        $this->assertGuest();

        // Direct route access even if session existed terminates session and redirects to login
        $this->actingAs($this->disabledRadTech)->get(route('radiology.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($this->disabledRadTech)->get(route('radiology.requests.index'))->assertRedirect(route('login'));
        $this->actingAs($this->disabledRadTech)->get(route('radiology.images.index'))->assertRedirect(route('login'));
        $this->actingAs($this->disabledRadTech)->get(route('radiology.reports.index'))->assertRedirect(route('login'));
        $this->actingAs($this->disabledRadTech)->get(route('radiology.catalog.index'))->assertRedirect(route('login'));
        $this->actingAs($this->disabledRadTech)->get(route('radiology.resources.index'))->assertRedirect(route('login'));
    }

    public function test_single_radiology_navigation_and_dashboard_render_without_legacy_role_split(): void
    {
        // Dashboard renders unified 7-KPI / 6-section Radiology Workspace
        $dash = $this->actingAs($this->radiologyUser)->get(route('radiology.dashboard'));
        $dash->assertOk()
             ->assertSee('Radiology Workspace')
             ->assertSee('Pending Requests')
             ->assertSee('Scheduled Examinations')
             ->assertSee('In Progress')
             ->assertSee('Completed Examinations')
             ->assertSee('Draft Reports')
             ->assertSee('Approved Reports')
             ->assertSee('Released Reports')
             ->assertSee('Incoming Radiology Requests')
             ->assertSee("Today's Scheduled Examinations", false)
             ->assertSee('Ongoing Examinations')
             ->assertSee('Completed Examinations Awaiting Reports')
             ->assertSee('Reports Awaiting Release')
             // Flat LIS-consistent sidebar navigation items
             ->assertSee('Radiology Requests')
             ->assertSee('Examination Tracking')
             ->assertSee('Imaging Files')
             ->assertSee('Radiology Reports')
             ->assertSee('RIS Analytics &amp; Reports', false)
             ->assertSee('Radiology Service Catalog')
             ->assertSee('Radiology Resource Monitoring');

        // Every RIS sidebar route is reachable by the single Radiology account
        $this->actingAs($this->radiologyUser)->get(route('radiology.requests.index'))->assertOk();
        $this->actingAs($this->radiologyUser)->get(route('radiology.requests.index', ['view' => 'tracking']))->assertOk()->assertSee('Radiology Examination Tracking');
        $this->actingAs($this->radiologyUser)->get(route('radiology.images.index'))->assertOk()->assertSee('Imaging Files Repository');
        $this->actingAs($this->radiologyUser)->get(route('radiology.reports.index'))->assertOk();
        $this->actingAs($this->radiologyUser)->get(route('reports.radiology.activity'))->assertOk();
        $this->actingAs($this->radiologyUser)->get(route('radiology.catalog.index'))->assertOk()->assertSee('Radiology Service Catalog');
        $this->actingAs($this->radiologyUser)->get(route('radiology.resources.index'))->assertOk()->assertSee('Radiology Resource Monitoring');
    }

    /* ════════════════════════════════════════════════════════════════════════
       2. COMPLETE SINGLE-ACCOUNT END-TO-END WORKFLOW + AUDIT LOGGING
       ════════════════════════════════════════════════════════════════════════ */

    public function test_single_radiology_account_executes_complete_end_to_end_workflow_with_audit_logs(): void
    {
        Storage::fake('local');

        // Step 1: Doctor creates radiology request (Pending)
        $this->actingAs($this->doctorA)->post(route('radiology.requests.store'), [
            'patient_id'           => $this->patient->id,
            'modality'             => 'CT Scan',
            'body_part'            => 'Chest with Contrast',
            'clinical_information' => 'Evaluate persistent dyspnea and rule out pulmonary embolism.',
            'priority'             => 'STAT',
        ])->assertRedirect(route('radiology.requests.index'));

        $req = RadiologyRequest::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();
        $this->assertSame('Pending', $req->status);

        // Step 2: Schedule examination
        $this->actingAs($this->radiologyUser)
             ->patch(route('radiology.requests.schedule', $req), ['scheduled_at' => now()->addHour()->format('Y-m-d H:i:s')])
             ->assertRedirect();

        $req->refresh();
        $this->assertSame('Scheduled', $req->status);
        $this->assertNotNull($req->scheduled_at);
        $this->assertSame($this->radiologyUser->id, $req->scheduled_by);
        $this->assertDatabaseHas('activity_logs', [
            'user_id'       => $this->radiologyUser->id,
            'action'        => 'Radiology Examination Scheduled',
            'module'        => 'Radiology',
            'loggable_id'   => $req->id,
        ]);

        // Step 3: Start examination
        $this->actingAs($this->radiologyUser)
             ->patch(route('radiology.requests.start', $req))
             ->assertRedirect();

        $req->refresh();
        $this->assertSame('In Progress', $req->status);
        $this->assertNotNull($req->started_at);
        $this->assertSame($this->radiologyUser->id, $req->started_by);
        $this->assertDatabaseHas('activity_logs', [
            'user_id'     => $this->radiologyUser->id,
            'action'      => 'Radiology Examination Started',
            'module'      => 'Radiology',
            'loggable_id' => $req->id,
        ]);

        // Step 4A: Upload files ONLY (must NOT auto-complete)
        $scan1 = UploadedFile::fake()->image('ct_chest_01.png', 800, 600);
        $this->actingAs($this->radiologyUser)
             ->post(route('radiology.requests.upload', $req), [
                 'images' => [$scan1],
                 'notes'  => 'Initial non-contrast series uploaded.',
                 'action' => 'upload_only',
             ])
             ->assertSessionHasNoErrors()
             ->assertRedirect();

        $req->refresh();
        $this->assertSame('In Progress', $req->status, 'upload_only must NOT complete the examination.');
        $this->assertCount(1, $req->images);
        $this->assertDatabaseHas('activity_logs', [
            'user_id'     => $this->radiologyUser->id,
            'action'      => 'Radiology Imaging Files Uploaded',
            'module'      => 'Radiology',
            'loggable_id' => $req->id,
        ]);

        // Authorized view & download work
        $uploadedImg = $req->images->first();
        $this->actingAs($this->radiologyUser)->get(route('radiology.images.view', $uploadedImg))->assertOk();
        $this->actingAs($this->radiologyUser)->get(route('radiology.images.download', $uploadedImg))->assertOk();

        // Step 4B: Upload supporting PDF + Complete examination
        $pdfDoc = UploadedFile::fake()->createWithContent('contrast_protocol.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF\n");
        $this->actingAs($this->radiologyUser)
             ->post(route('radiology.requests.upload', $req), [
                 'documents' => [$pdfDoc],
                 'notes'     => 'Contrast protocol uploaded and exam completed.',
                 'action'    => 'upload_complete',
             ])
             ->assertSessionHasNoErrors()
             ->assertRedirect();

        $req->refresh();
        $this->assertSame('Completed', $req->status);
        $this->assertNotNull($req->completed_at);
        $this->assertSame($this->radiologyUser->id, $req->completed_by);
        $this->assertCount(2, $req->images);
        $this->assertDatabaseHas('activity_logs', [
            'user_id'     => $this->radiologyUser->id,
            'action'      => 'Radiology Examination Completed',
            'module'      => 'Radiology',
            'loggable_id' => $req->id,
        ]);

        // Step 5: Encode diagnostic report as Draft (with optional Technique)
        $this->actingAs($this->radiologyUser)
             ->post(route('radiology.reports.store'), [
                 'radiology_request_id' => $req->id,
                 'technique'            => 'Helical multidetector CT angiography of the chest with 80 mL IV iodinated contrast.',
                 'findings'             => 'No filling defects within the main, lobar, or segmental pulmonary arteries. Clear lung fields.',
                 'impression'           => 'Negative CT pulmonary angiogram. No acute pulmonary embolism.',
                 'recommendations'      => 'Correlate clinically with D-dimer and cardiopulmonary assessment.',
             ])
             ->assertRedirect();

        $report = RadiologyReport::where('radiology_request_id', $req->id)->firstOrFail();
        $this->assertSame('Draft', $report->status);
        $this->assertStringContainsString('Helical multidetector CT angiography', (string) $report->technique);
        $this->assertDatabaseHas('activity_logs', [
            'user_id'     => $this->radiologyUser->id,
            'action'      => 'Radiology Report Created',
            'module'      => 'Radiology',
            'loggable_id' => $report->id,
        ]);

        // Doctor CANNOT view Draft report
        $this->actingAs($this->doctorA)->get(route('radiology.reports.show', $report))->assertStatus(403);

        // Step 6: Return Draft report for correction — mandatory notes validated
        $this->actingAs($this->radiologyUser)
             ->patch(route('radiology.reports.return', $report), ['correction_notes' => ''])
             ->assertSessionHasErrors('correction_notes');

        $this->actingAs($this->radiologyUser)
             ->patch(route('radiology.reports.return', $report), [
                 'correction_notes' => 'Add explicit comment on mediastinal lymph nodes and pericardium.',
             ])
             ->assertRedirect();

        $report->refresh();
        $this->assertSame('Draft', $report->status);
        $this->assertStringContainsString('mediastinal lymph nodes', (string) $report->recommendations);
        $this->assertDatabaseHas('activity_logs', [
            'user_id'     => $this->radiologyUser->id,
            'action'      => 'Radiology Report Returned for Correction',
            'module'      => 'Radiology',
            'loggable_id' => $report->id,
        ]);

        // Step 7: Edit Draft report
        $this->actingAs($this->radiologyUser)
             ->put(route('radiology.reports.update', $report), [
                 'radiology_request_id' => $req->id,
                 'technique'            => 'Helical multidetector CT angiography of the chest with 80 mL IV iodinated contrast.',
                 'findings'             => 'No pulmonary embolism. No pathologically enlarged mediastinal lymph nodes. No pericardial effusion.',
                 'impression'           => 'Negative CT pulmonary angiogram.',
                 'recommendations'      => $report->recommendations,
             ])
             ->assertRedirect(route('radiology.reports.show', $report));

        $this->assertDatabaseHas('activity_logs', [
            'user_id'     => $this->radiologyUser->id,
            'action'      => 'Radiology Report Updated',
            'module'      => 'Radiology',
            'loggable_id' => $report->id,
        ]);

        // Step 8: Approve report -> locks editing & deletion
        $this->actingAs($this->radiologyUser)
             ->patch(route('radiology.reports.approve', $report))
             ->assertRedirect();

        $report->refresh();
        $this->assertSame('Approved', $report->status);
        $this->assertSame($this->radiologyUser->id, $report->approved_by);
        $this->assertNotNull($report->approved_at);
        $this->assertDatabaseHas('activity_logs', [
            'user_id'     => $this->radiologyUser->id,
            'action'      => 'Radiology Report Approved',
            'module'      => 'Radiology',
            'loggable_id' => $report->id,
        ]);

        // Approved report is LOCKED against editing, returning, and deletion
        $this->actingAs($this->radiologyUser)->get(route('radiology.reports.edit', $report))->assertStatus(403);
        $this->actingAs($this->radiologyUser)->put(route('radiology.reports.update', $report), [
            'findings'   => 'Attempted tamper after approval.',
            'impression' => 'Attempted tamper.',
        ])->assertStatus(403);
        $this->actingAs($this->radiologyUser)->delete(route('radiology.reports.destroy', $report))->assertStatus(403);

        // Doctor STILL cannot view Approved (unreleased) report
        $this->actingAs($this->doctorA)->get(route('radiology.reports.show', $report))->assertStatus(403);

        // Step 9: Release report -> now officially visible to requesting Doctor ONLY
        $this->actingAs($this->radiologyUser)
             ->patch(route('radiology.reports.release', $report))
             ->assertRedirect();

        $report->refresh();
        $this->assertSame('Released', $report->status);
        $this->assertSame($this->radiologyUser->id, $report->released_by);
        $this->assertNotNull($report->released_at);
        $this->assertDatabaseHas('activity_logs', [
            'user_id'     => $this->radiologyUser->id,
            'action'      => 'Radiology Report Released',
            'module'      => 'Radiology',
            'loggable_id' => $report->id,
        ]);

        // Requesting Doctor can now view and print Released report
        $this->actingAs($this->doctorA)
             ->get(route('radiology.reports.show', $report))
             ->assertOk()
             ->assertSee('Negative CT pulmonary angiogram.');

        $this->actingAs($this->doctorA)
             ->get(route('radiology.reports.print', $report))
             ->assertOk()
             ->assertSee('Helical multidetector CT angiography');

        // Unrelated Doctor B is STILL blocked (403)
        $this->actingAs($this->doctorB)
             ->get(route('radiology.reports.show', $report))
             ->assertStatus(403);
    }

    public function test_single_radiology_account_can_delete_draft_report_and_logs_audit(): void
    {
        $req = RadiologyRequest::create([
            'request_no'   => 'RR-DEL-' . rand(1000, 9999),
            'patient_id'   => $this->patient->id,
            'doctor_id'    => $this->doctorA->id,
            'modality'     => 'X-Ray',
            'body_part'    => 'Left Wrist',
            'priority'     => 'Routine',
            'status'       => 'Completed',
            'requested_at' => now(),
            'completed_at' => now(),
        ]);

        $report = RadiologyReport::create([
            'radiology_request_id' => $req->id,
            'radiologist_id'       => $this->radiologyUser->id,
            'findings'             => 'Draft to be deleted.',
            'impression'           => 'Draft impression.',
            'status'               => 'Draft',
        ]);

        $this->actingAs($this->radiologyUser)
             ->delete(route('radiology.reports.destroy', $report))
             ->assertRedirect(route('radiology.reports.index'));

        $this->assertDatabaseMissing('radiology_reports', ['id' => $report->id]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id'     => $this->radiologyUser->id,
            'action'      => 'Radiology Report Deleted',
            'module'      => 'Radiology',
            'loggable_id' => $report->id,
        ]);
    }

    /* ════════════════════════════════════════════════════════════════════════
       3. SECURITY & CROSS-ROLE ISOLATION TESTS
       ════════════════════════════════════════════════════════════════════════ */

    public function test_unauthorized_roles_cannot_execute_ris_operations_or_access_ris_routes(): void
    {
        Storage::fake('public');

        $req = RadiologyRequest::create([
            'request_no'   => 'RR-SEC-' . rand(1000, 9999),
            'patient_id'   => $this->patient->id,
            'doctor_id'    => $this->doctorA->id,
            'modality'     => 'Ultrasound',
            'body_part'    => 'Whole Abdomen',
            'priority'     => 'Routine',
            'status'       => 'Scheduled',
            'requested_at' => now(),
            'scheduled_at' => now(),
        ]);

        $report = RadiologyReport::create([
            'radiology_request_id' => $req->id,
            'radiologist_id'       => $this->radiologyUser->id,
            'findings'             => 'Confidential draft.',
            'impression'           => 'Pending approval.',
            'status'               => 'Draft',
        ]);

        $file = UploadedFile::fake()->image('scan.png', 200, 200);

        foreach ([$this->medTech, $this->pharmacist, $this->doctorA] as $unauthorized) {
            $this->actingAs($unauthorized)->patch(route('radiology.requests.schedule', $req))->assertStatus(403);
            $this->actingAs($unauthorized)->patch(route('radiology.requests.start', $req))->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('radiology.requests.upload', $req), ['images' => [$file]])->assertStatus(403);
            $this->actingAs($unauthorized)->patch(route('radiology.requests.complete', $req))->assertStatus(403);
            $this->actingAs($unauthorized)->patch(route('radiology.reports.approve', $report))->assertStatus(403);
            $this->actingAs($unauthorized)->patch(route('radiology.reports.return', $report), ['correction_notes' => 'Nope'])->assertStatus(403);
            $this->actingAs($unauthorized)->patch(route('radiology.reports.release', $report))->assertStatus(403);
        }

        // Med-tech and pharmacist cannot access RIS dashboard/catalog/resources
        foreach ([$this->medTech, $this->pharmacist] as $nonRis) {
            $this->actingAs($nonRis)->get(route('radiology.dashboard'))->assertStatus(403);
            $this->actingAs($nonRis)->get(route('radiology.catalog.index'))->assertStatus(403);
            $this->actingAs($nonRis)->get(route('radiology.resources.index'))->assertStatus(403);
        }
    }

    protected function requiredRisPermissions(): array
    {
        return [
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
            'ris.analytics.view',
            'ris.catalog.view',
            'ris.resources.view',
            'diagnostics.results.view',
        ];
    }
}
