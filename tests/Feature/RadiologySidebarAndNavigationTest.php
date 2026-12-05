<?php

namespace Tests\Feature;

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

class RadiologySidebarAndNavigationTest extends TestCase
{
    use DatabaseTransactions;

    protected Role $radiologyRole;
    protected User $radiologyUser;
    protected User $doctorA;
    protected User $doctorB;
    protected User $medTech;
    protected User $admin;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->radiologyRole = Role::firstOrCreate(
            ['slug' => 'radiology'],
            ['name' => 'Radiology', 'dashboard_route' => 'radiology.dashboard']
        );
        $doctorRole = Role::firstOrCreate(
            ['slug' => 'doctor'],
            ['name' => 'Doctor', 'dashboard_route' => 'doctor.dashboard']
        );
        $medTechRole = Role::firstOrCreate(
            ['slug' => 'med-tech'],
            ['name' => 'Medical Technologist', 'dashboard_route' => 'lab.dashboard']
        );
        $adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'System Administrator', 'dashboard_route' => 'admin.dashboard']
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
            'ris.analytics.view',
            'ris.catalog.view',
            'diagnostics.results.view',
        ] as $slug) {
            $perm = Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'module' => 'Radiology']);
            $this->radiologyRole->permissions()->syncWithoutDetaching([$perm->id]);
        }

        $uniq = uniqid();

        $this->radiologyUser = User::create([
            'name'        => 'Dr. Ana Lim (RIS Nav Test)',
            'email'       => "ris_nav_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-RNAV-' . substr(md5($uniq), 0, 5),
            'department'  => 'Radiology',
            'is_active'   => true,
        ]);
        $this->radiologyUser->roles()->attach($this->radiologyRole->id);

        $this->doctorA = User::create([
            'name'        => 'Dr. Requesting A',
            'email'       => "doc_nav_a_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-DNA-' . substr(md5($uniq), 0, 5),
            'department'  => 'Internal Medicine',
            'is_active'   => true,
        ]);
        $this->doctorA->roles()->attach($doctorRole->id);

        $this->doctorB = User::create([
            'name'        => 'Dr. Other B',
            'email'       => "doc_nav_b_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-DNB-' . substr(md5($uniq), 0, 5),
            'department'  => 'Surgery',
            'is_active'   => true,
        ]);
        $this->doctorB->roles()->attach($doctorRole->id);

        $this->medTech = User::create([
            'name'        => 'Maria Santos (LIS Nav Test)',
            'email'       => "lis_nav_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-MNV-' . substr(md5($uniq), 0, 5),
            'department'  => 'Laboratory',
            'is_active'   => true,
        ]);
        $this->medTech->roles()->attach($medTechRole->id);

        $this->admin = User::create([
            'name'        => 'Admin Nav Test',
            'email'       => "adm_nav_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-ANV-' . substr(md5($uniq), 0, 5),
            'department'  => 'Administration',
            'is_active'   => true,
        ]);
        $this->admin->roles()->attach($adminRole->id);

        $this->patient = Patient::create([
            'patient_no'    => 'PAT-NAV-' . rand(10000, 99999),
            'first_name'    => 'Liza',
            'last_name'     => 'Villanueva',
            'date_of_birth' => '1993-09-14',
            'gender'        => 'Female',
            'patient_type'  => 'Outpatient',
        ]);
    }

    /**
     * Extract only the #sidebar navigation HTML so assertions strictly verify sidebar markup.
     */
    protected function extractSidebarHtml(string $html): string
    {
        if (preg_match('/<nav id="sidebar".*?<\/nav>/s', $html, $matches)) {
            return $matches[0];
        }

        return $html;
    }

    public function test_ris_sidebar_matches_exact_approved_structure_and_removes_deprecated_entries(): void
    {
        $response = $this->actingAs($this->radiologyUser)->get(route('radiology.dashboard'));
        $response->assertOk();

        $sidebar = $this->extractSidebarHtml($response->getContent());

        // Exact section headers
        $this->assertStringContainsString('DASHBOARD', $sidebar);
        $this->assertStringContainsString('DIAGNOSTIC SERVICES', $sidebar);
        $this->assertStringContainsString('RADIOLOGY MANAGEMENT', $sidebar);
        $this->assertStringContainsString('ANALYTICS', $sidebar);

        // Exact menu labels & target URLs
        $this->assertStringContainsString(route('dashboard'), $sidebar);
        $this->assertStringContainsString('Dashboard', $sidebar);

        $this->assertStringContainsString(route('radiology.requests.index'), $sidebar);
        $this->assertStringContainsString('Radiology Requests', $sidebar);

        $this->assertStringContainsString(route('radiology.requests.index', ['view' => 'tracking']), $sidebar);
        $this->assertStringContainsString('Examination Worklist', $sidebar);

        $this->assertStringContainsString(route('radiology.results.index'), $sidebar);
        $this->assertStringContainsString('Radiology Results', $sidebar);

        $this->assertStringContainsString(route('radiology.reports.index'), $sidebar);
        $this->assertStringContainsString('Radiology Reports', $sidebar);

        $this->assertStringContainsString(route('radiology.catalog.index'), $sidebar);
        $this->assertStringContainsString('Radiology Service Catalog', $sidebar);

        $this->assertStringContainsString(route('reports.radiology.activity'), $sidebar);
        $this->assertStringContainsString('RIS Analytics &amp; Reports', $sidebar);

        // Removed sidebar entries MUST NOT appear in RIS navigation
        $this->assertStringNotContainsString('Imaging Files', $sidebar);
        $this->assertStringNotContainsString(route('radiology.images.index'), $sidebar);
        $this->assertStringNotContainsString('Radiology Resource Monitoring', $sidebar);
        $this->assertStringNotContainsString(route('radiology.resources.index'), $sidebar);
        $this->assertStringNotContainsString('Examination Tracking', $sidebar);
    }

    public function test_ris_sidebar_active_navigation_states_across_all_approved_pages(): void
    {
        $pages = [
            route('radiology.dashboard')                                => 'Dashboard',
            route('radiology.requests.index')                           => 'Radiology Requests',
            route('radiology.requests.index', ['view' => 'tracking'])   => 'Examination Worklist',
            route('radiology.results.index')                            => 'Radiology Results',
            route('radiology.reports.index')                            => 'Radiology Reports',
            route('radiology.catalog.index')                            => 'Radiology Service Catalog',
            route('reports.radiology.activity')                         => 'RIS Analytics &amp; Reports',
        ];

        foreach ($pages as $url => $expectedActiveLabel) {
            $res = $this->actingAs($this->radiologyUser)->get($url);
            $res->assertOk();

            $sidebar = $this->extractSidebarHtml($res->getContent());

            // Exactly one nav-link should carry the 'active' class on each page
            preg_match_all('/<a\b[^>]*class="nav-link\s+active"[^>]*>(.*?)<\/a>/s', $sidebar, $activeMatches);
            $this->assertCount(1, $activeMatches[0], "Expected exactly 1 active sidebar link on [{$url}].");
            $this->assertStringContainsString($expectedActiveLabel, $activeMatches[1][0], "Wrong active sidebar item on [{$url}].");
        }
    }

    public function test_ris_sidebar_respects_rbac_permissions(): void
    {
        $limitedRole = Role::create([
            'name'            => 'Radiology Limited',
            'slug'            => 'radiology-limited-' . uniqid(),
            'dashboard_route' => 'radiology.dashboard',
        ]);

        // Test detaching ris.catalog.view and ris.analytics.view from the radiology role temporarily inside transaction
        $catalogPerm   = Permission::where('slug', 'ris.catalog.view')->first();
        $analyticsPerm = Permission::where('slug', 'ris.analytics.view')->first();
        $this->radiologyRole->permissions()->detach([$catalogPerm->id, $analyticsPerm->id]);

        $res = $this->actingAs($this->radiologyUser)->get(route('radiology.dashboard'));
        $res->assertOk();

        $sidebar = $this->extractSidebarHtml($res->getContent());
        $this->assertStringNotContainsString('Radiology Service Catalog', $sidebar);
        $this->assertStringNotContainsString('RIS Analytics &amp; Reports', $sidebar);
        $this->assertStringContainsString('Examination Worklist', $sidebar);
        $this->assertStringContainsString('Radiology Results', $sidebar);
    }

    public function test_examination_worklist_integrates_active_exams_image_uploads_and_findings_encoding(): void
    {
        Storage::fake('local');

        $pending = $this->makeRequest('Pending', 'X-Ray', 'Left Hand');
        $scheduled = $this->makeRequest('Scheduled', 'Ultrasound', 'Pelvis');
        $inProgress = $this->makeRequest('In Progress', 'CT Scan', 'Abdomen');
        $completedNoReport = $this->makeRequest('Completed', 'MRI', 'Knee');
        $completedReleased = $this->makeRequest('Completed', 'X-Ray', 'Chest PA');

        RadiologyReport::create([
            'radiology_request_id' => $completedReleased->id,
            'radiologist_id'       => $this->radiologyUser->id,
            'findings'             => 'Normal lung fields.',
            'impression'           => 'Unremarkable chest radiograph.',
            'status'               => 'Released',
            'approved_by'          => $this->radiologyUser->id,
            'approved_at'          => now(),
            'released_by'          => $this->radiologyUser->id,
            'released_at'          => now(),
        ]);

        // Worklist shows Scheduled, In Progress, and Completed-awaiting-findings, while excluding Pending & Released
        $worklistRes = $this->actingAs($this->radiologyUser)
            ->get(route('radiology.requests.index', ['view' => 'tracking']));
        $worklistRes->assertOk()
            ->assertSee('Examination Worklist')
            ->assertSee($scheduled->request_no)
            ->assertSee($inProgress->request_no)
            ->assertSee($completedNoReport->request_no)
            ->assertDontSee($pending->request_no)
            ->assertDontSee($completedReleased->request_no);

        // Opening a worklist record keeps Examination Worklist active and displays integrated image upload + view
        $showRes = $this->actingAs($this->radiologyUser)
            ->get(route('radiology.requests.show', [$inProgress, 'from' => 'worklist']));
        $showRes->assertOk()
            ->assertSee('Examination Worklist: ' . $inProgress->request_no)
            ->assertSee('id="imaging-files-section"', false)
            ->assertSee('id="imaging-upload-section"', false)
            ->assertSee('name="images[]"', false);

        // Upload image within Examination Worklist workflow and verify image view/download still work
        $scan = UploadedFile::fake()->image('abdomen_ct.png', 400, 400);
        $this->actingAs($this->radiologyUser)
            ->post(route('radiology.requests.upload', $inProgress), [
                'images' => [$scan],
                'notes'  => 'Axial portal-venous phase series.',
                'action' => 'upload_only',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $uploaded = RadiologyImage::where('radiology_request_id', $inProgress->id)->firstOrFail();
        $this->actingAs($this->radiologyUser)->get(route('radiology.images.view', $uploaded))->assertOk();
        $this->actingAs($this->radiologyUser)->get(route('radiology.images.download', $uploaded))->assertOk();
    }

    public function test_radiology_results_displays_single_source_of_truth_and_enforces_doctor_isolation(): void
    {
        $reqA = $this->makeRequest('Completed', 'X-Ray', 'Chest PA', $this->doctorA->id);
        $reqADraft = $this->makeRequest('Completed', 'CT Scan', 'Head', $this->doctorA->id);
        $reqB = $this->makeRequest('Completed', 'MRI', 'Brain', $this->doctorB->id);

        $releasedA = RadiologyReport::create([
            'radiology_request_id' => $reqA->id,
            'radiologist_id'       => $this->radiologyUser->id,
            'findings'             => 'Clear bilateral lung parenchyma without consolidation.',
            'impression'           => 'Normal chest radiograph for Doctor A.',
            'status'               => 'Released',
            'approved_by'          => $this->radiologyUser->id,
            'approved_at'          => now(),
            'released_by'          => $this->radiologyUser->id,
            'released_at'          => now(),
        ]);

        $draftA = RadiologyReport::create([
            'radiology_request_id' => $reqADraft->id,
            'radiologist_id'       => $this->radiologyUser->id,
            'findings'             => 'Preliminary draft cranial CT findings.',
            'impression'           => 'Draft cranial CT impression.',
            'status'               => 'Draft',
        ]);

        $releasedB = RadiologyReport::create([
            'radiology_request_id' => $reqB->id,
            'radiologist_id'       => $this->radiologyUser->id,
            'findings'             => 'Doctor B private MRI findings.',
            'impression'           => 'Normal brain MRI for Doctor B.',
            'status'               => 'Released',
            'approved_by'          => $this->radiologyUser->id,
            'approved_at'          => now(),
            'released_by'          => $this->radiologyUser->id,
            'released_at'          => now(),
        ]);

        // Radiology staff sees all result records (Draft, Approved, Released)
        $this->actingAs($this->radiologyUser)
            ->get(route('radiology.results.index'))
            ->assertOk()
            ->assertSee($reqA->request_no)
            ->assertSee($reqADraft->request_no)
            ->assertSee($reqB->request_no)
            ->assertSee('Normal chest radiograph for Doctor A.')
            ->assertSee('Draft cranial CT impression.')
            ->assertSee($this->patient->patient_no);

        // Requesting Doctor A sees ONLY their own Released result (never Drafts, never Doctor B's results)
        $this->actingAs($this->doctorA)
            ->get(route('radiology.results.index'))
            ->assertOk()
            ->assertSee($reqA->request_no)
            ->assertSee('Normal chest radiograph for Doctor A.')
            ->assertDontSee($reqADraft->request_no)
            ->assertDontSee('Draft cranial CT impression.')
            ->assertDontSee($reqB->request_no)
            ->assertDontSee('Normal brain MRI for Doctor B.');

        // Unauthorized roles (Med-Tech) are blocked by route middleware (403)
        $this->actingAs($this->medTech)
            ->get(route('radiology.results.index'))
            ->assertStatus(403);

        // Formal Radiology Reports page supports Finalized filter, Print Password-protected Print/Export in kebab menu, and Release
        $this->actingAs($this->radiologyUser)
            ->get(route('radiology.reports.index', ['status' => 'Finalized']))
            ->assertOk()
            ->assertSee($reqA->request_no)
            ->assertDontSee($reqADraft->request_no)
            ->assertSee('data-resource-type="radiology_report"', false)
            ->assertSee('data-resource-id="' . $releasedA->id . '"', false)
            ->assertSee('Print Diagnostic Report', false);

        // Unauthorized users cannot approve/finalize or edit finalized reports
        $this->actingAs($this->doctorA)->patch(route('radiology.reports.approve', $draftA))->assertStatus(403);
        $this->actingAs($this->admin)->patch(route('radiology.reports.approve', $draftA))->assertStatus(403);
        $this->actingAs($this->radiologyUser)->put(route('radiology.reports.update', $releasedB), [
            'findings'   => 'Attempted tamper after release.',
            'impression' => 'Attempted tamper.',
        ])->assertStatus(403);
    }

    protected function makeRequest(string $status, string $modality, string $bodyPart, ?int $doctorId = null): RadiologyRequest
    {
        return RadiologyRequest::create([
            'request_no'   => RadiologyRequest::generateNextRequestNo(),
            'patient_id'   => $this->patient->id,
            'doctor_id'    => $doctorId ?? $this->doctorA->id,
            'modality'     => $modality,
            'body_part'    => $bodyPart,
            'priority'     => 'Routine',
            'status'       => $status,
            'requested_at' => now(),
            'scheduled_at' => in_array($status, ['Scheduled', 'In Progress', 'Completed'], true) ? now() : null,
            'started_at'   => in_array($status, ['In Progress', 'Completed'], true) ? now() : null,
            'completed_at' => $status === 'Completed' ? now() : null,
        ]);
    }
}
