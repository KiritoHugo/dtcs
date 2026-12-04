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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RadiologyAcceptanceAuditFixesTest extends TestCase
{
    use DatabaseTransactions;

    protected User $radiologyUser;
    protected User $inactiveUser4;
    protected User $doctor;
    protected User $medTech;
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
            'ris.resources.view',
            'diagnostics.results.view',
        ] as $slug) {
            $perm = Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'module' => 'Radiology']);
            $radiologyRole->permissions()->syncWithoutDetaching([$perm->id]);
        }

        $uniq = uniqid();

        $this->radiologyUser = User::find(5) ?? User::create([
            'name'        => 'Dr. Ana Lim',
            'email'       => "ris_audit_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-AUD-5-' . substr(md5($uniq), 0, 4),
            'department'  => 'Radiology',
            'is_active'   => true,
        ]);
        if (! $this->radiologyUser->hasRole('radiology')) {
            $this->radiologyUser->roles()->attach($radiologyRole->id);
        }

        $this->inactiveUser4 = User::find(4) ?? User::create([
            'name'        => 'Jose Reyes',
            'email'       => "ris_inact_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-AUD-4-' . substr(md5($uniq), 0, 4),
            'department'  => 'Radiology',
            'is_active'   => false,
        ]);
        $this->inactiveUser4->update(['is_active' => false]);

        $this->doctor = User::create([
            'name'        => 'Dr. Audit Clinician',
            'email'       => "doc_aud_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-DOC-' . substr(md5($uniq), 0, 6),
            'department'  => 'Internal Medicine',
            'is_active'   => true,
        ]);
        $this->doctor->roles()->attach($doctorRole->id);

        $this->medTech = User::create([
            'name'        => 'MedTech Audit',
            'email'       => "mt_aud_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-MT-' . substr(md5($uniq), 0, 6),
            'department'  => 'Laboratory',
            'is_active'   => true,
        ]);
        $this->medTech->roles()->attach($medTechRole->id);

        $this->patient = Patient::create([
            'patient_no'    => 'PAT-AUD-' . rand(10000, 99999),
            'first_name'    => 'Marco',
            'last_name'     => 'Santos',
            'date_of_birth' => '1987-06-15',
            'gender'        => 'Male',
            'patient_type'  => 'Outpatient',
        ]);
    }

    /* ── FINDING 1: UPLOAD FORM RENDERING & AUTHORIZATION ── */

    public function test_finding_1_authorized_radiology_user_sees_upload_form_and_unauthorized_users_do_not(): void
    {
        $req = $this->createRadiologyRequest('In Progress');

        // Authorized Radiology user sees the upload form + both action buttons in rendered HTML
        $res = $this->actingAs($this->radiologyUser)->get(route('radiology.requests.show', $req));
        $res->assertOk()
            ->assertSee(route('radiology.requests.upload', $req), false)
            ->assertSee('name="images[]"', false)
            ->assertSee('Upload Files Only')
            ->assertSee('Upload &amp; Complete Examination', false);

        // Requesting Doctor can view request details, but MUST NOT see upload form or be allowed to upload
        $docRes = $this->actingAs($this->doctor)->get(route('radiology.requests.show', $req));
        $docRes->assertOk()
               ->assertDontSee('name="images[]"', false);

        $this->actingAs($this->doctor)
             ->post(route('radiology.requests.upload', $req), [
                 'images' => [UploadedFile::fake()->image('scan.png', 100, 100)],
                 'action' => 'upload_only',
             ])
             ->assertStatus(403);

        // Med-Tech cannot upload images either
        $this->actingAs($this->medTech)
             ->post(route('radiology.requests.upload', $req), [
                 'images' => [UploadedFile::fake()->image('scan.png', 100, 100)],
                 'action' => 'upload_only',
             ])
             ->assertStatus(403);
    }

    /* ── FINDING 2: GLOBAL INACTIVE SESSION TERMINATION ── */

    public function test_finding_2_existing_authenticated_session_of_inactive_user_4_is_globally_terminated(): void
    {
        // Test every non-role AND role-protected authenticated route with an existing session for User ID 4
        foreach ([
            '/notifications',
            '/settings/account',
            '/messages',
            '/dashboard',
            '/radiology/dashboard',
            '/radiology/requests',
        ] as $route) {
            $res = $this->actingAs($this->inactiveUser4)->get($route);
            $res->assertRedirect(route('login'));
            $res->assertSessionHasErrors('email');
            $this->assertGuest('web');
        }

        // Login page itself does not redirect loop
        $this->get(route('login'))->assertOk();

        // Active User ID 5 remains completely unaffected on all routes
        $this->actingAs($this->radiologyUser)->get('/radiology/dashboard')->assertOk();
        $this->actingAs($this->radiologyUser)->get('/notifications')->assertOk();
        $this->actingAs($this->radiologyUser)->get('/settings/account')->assertOk();
        $this->actingAs($this->radiologyUser)->get('/messages')->assertOk();
    }

    /* ── FINDING 3: PRIVATE STORAGE + STRICT FILE VALIDATION + UPLOAD MODES ── */

    public function test_finding_3_files_are_stored_on_private_disk_never_public_and_valid_formats_accepted(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $req = $this->createRadiologyRequest('In Progress');

        $dicomContent = str_repeat("\0", 128) . "DICM\x02\x00\x00\x00UL\x04\x00\x00\x00\x00\x00";
        $pdfContent   = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF\n";

        $dicom = UploadedFile::fake()->createWithContent('study_01.dcm', $dicomContent);
        $jpeg  = UploadedFile::fake()->image('chest_pa.jpg', 200, 200);
        $png   = UploadedFile::fake()->image('chest_lat.png', 200, 200);
        $pdf   = UploadedFile::fake()->createWithContent('consent.pdf', $pdfContent);

        // Upload Files Only -> stays In Progress, stored on private 'local' disk, NOT 'public'
        $this->actingAs($this->radiologyUser)
             ->post(route('radiology.requests.upload', $req), [
                 'images'    => [$dicom, $jpeg, $png],
                 'documents' => [$pdf],
                 'notes'     => 'Private storage verification.',
                 'action'    => 'upload_only',
             ])
             ->assertSessionHasNoErrors()
             ->assertRedirect();

        $req->refresh();
        $this->assertSame('In Progress', $req->status);
        $this->assertCount(4, $req->images);

        foreach ($req->images as $img) {
            Storage::disk('local')->assertExists($img->file_path);
            Storage::disk('public')->assertMissing($img->file_path);
            // Safe UUID filename stored on disk (not original client name)
            $this->assertStringNotContainsString('chest_pa', $img->file_path);
            $this->assertStringNotContainsString('consent', $img->file_path);
        }

        // Authorized view & download return 200 with private no-store headers
        $first = $req->images->first();
        $viewRes = $this->actingAs($this->radiologyUser)->get(route('radiology.images.view', $first));
        $viewRes->assertOk();
        $this->assertStringContainsString('no-store', (string) $viewRes->headers->get('Cache-Control'));

        $this->actingAs($this->radiologyUser)->get(route('radiology.images.download', $first))->assertOk();
        $this->actingAs($this->medTech)->get(route('radiology.images.view', $first))->assertStatus(403);

        // Upload & Complete -> transitions to Completed with audit trail
        $finalPng = UploadedFile::fake()->image('final_view.png', 150, 150);
        $this->actingAs($this->radiologyUser)
             ->post(route('radiology.requests.upload', $req), [
                 'images' => [$finalPng],
                 'action' => 'upload_complete',
             ])
             ->assertSessionHasNoErrors()
             ->assertRedirect();

        $req->refresh();
        $this->assertSame('Completed', $req->status);
        $this->assertSame($this->radiologyUser->id, $req->completed_by);
        $this->assertCount(5, $req->images);
    }

    public function test_finding_3_rejects_excessive_file_count_and_spoofed_mime_content(): void
    {
        Storage::fake('local');
        config(['radiology.max_files_per_upload' => 2]);

        $req = $this->createRadiologyRequest('In Progress');

        // 1. Excessive file count (3 > max 2)
        $this->actingAs($this->radiologyUser)
             ->post(route('radiology.requests.upload', $req), [
                 'images' => [
                     UploadedFile::fake()->image('a.png', 50, 50),
                     UploadedFile::fake()->image('b.png', 50, 50),
                     UploadedFile::fake()->image('c.png', 50, 50),
                 ],
                 'action' => 'upload_only',
             ])
             ->assertSessionHasErrors('images');
        $this->assertCount(0, $req->fresh()->images);

        // 2. Spoofed PHP payload disguised as .jpg
        $phpAsJpg = UploadedFile::fake()->createWithContent('shell.jpg', "<?php echo 'pwned'; ?>");
        $this->actingAs($this->radiologyUser)
             ->post(route('radiology.requests.upload', $req), [
                 'images' => [$phpAsJpg],
                 'action' => 'upload_only',
             ])
             ->assertSessionHasErrors('images.0');
        $this->assertCount(0, $req->fresh()->images);

        // 3. Real JPEG disguised as .png (MIME/extension mismatch)
        $jpgAsPng = UploadedFile::fake()->image('real.jpg', 50, 50);
        $mismatched = UploadedFile::fake()->createWithContent('fake.png', file_get_contents($jpgAsPng->getRealPath()));
        $this->actingAs($this->radiologyUser)
             ->post(route('radiology.requests.upload', $req), [
                 'images' => [$mismatched],
                 'action' => 'upload_only',
             ])
             ->assertSessionHasErrors('images.0');
        $this->assertCount(0, $req->fresh()->images);

        // 4. HTML disguised as .pdf
        $htmlAsPdf = UploadedFile::fake()->createWithContent('fake.pdf', "<html><script>alert(1)</script></html>");
        $this->actingAs($this->radiologyUser)
             ->post(route('radiology.requests.upload', $req), [
                 'documents' => [$htmlAsPdf],
                 'action'    => 'upload_only',
             ])
             ->assertSessionHasErrors('documents.0');
        $this->assertCount(0, $req->fresh()->images);

        // 5. PHP script disguised as .dcm
        $phpAsDcm = UploadedFile::fake()->createWithContent('bad.dcm', "<?php phpinfo(); ?>");
        $this->actingAs($this->radiologyUser)
             ->post(route('radiology.requests.upload', $req), [
                 'images' => [$phpAsDcm],
                 'action' => 'upload_only',
             ])
             ->assertSessionHasErrors('images.0');
        $this->assertCount(0, $req->fresh()->images);
    }

    /* ── FINDING 4: PREVENT REPORTS FOR INCOMPLETE EXAMINATIONS ── */

    public function test_finding_4_reports_rejected_for_pending_scheduled_and_in_progress_requests_without_mutating_status(): void
    {
        foreach (['Pending', 'Scheduled', 'In Progress'] as $incompleteStatus) {
            $req = $this->createRadiologyRequest($incompleteStatus);

            $res = $this->actingAs($this->radiologyUser)->post(route('radiology.reports.store'), [
                'radiology_request_id' => $req->id,
                'technique'            => 'Standard view.',
                'findings'             => 'Attempting report on incomplete examination.',
                'impression'           => 'Should be rejected.',
            ]);

            $res->assertSessionHasErrors('radiology_request_id');
            $this->assertDatabaseMissing('radiology_reports', ['radiology_request_id' => $req->id]);
            $this->assertSame($incompleteStatus, $req->fresh()->status, "Status must remain [{$incompleteStatus}].");
        }
    }

    /* ── FINDINGS 5 & 6: PRINTABLE REPORT COMPLETENESS & REPORT AUDIT HISTORY ── */

    public function test_findings_5_and_6_printable_report_includes_all_fields_and_audit_history_is_internal_only(): void
    {
        $req = $this->createRadiologyRequest('Completed', 'Rule out pneumonia; persistent productive cough.');

        // Create -> Return for correction -> Update -> Approve -> Release
        $this->actingAs($this->radiologyUser)->post(route('radiology.reports.store'), [
            'radiology_request_id' => $req->id,
            'technique'            => 'Upright PA and lateral chest radiograph.',
            'findings'             => 'Lungs are clear with no lobar consolidation or pleural effusion.',
            'impression'           => 'No active pulmonary infiltrate.',
            'recommendations'      => 'Clinical correlation and repeat radiograph in 2 weeks if symptoms persist.',
        ])->assertRedirect();

        $report = RadiologyReport::where('radiology_request_id', $req->id)->firstOrFail();

        $this->actingAs($this->radiologyUser)->patch(route('radiology.reports.return', $report), [
            'correction_notes' => 'Internal QA note: confirm cardiac silhouette ratio.',
        ])->assertRedirect();

        $this->actingAs($this->radiologyUser)->patch(route('radiology.reports.approve', $report))->assertRedirect();
        $this->actingAs($this->radiologyUser)->patch(route('radiology.reports.release', $report))->assertRedirect();

        // Finding 6: Internal Radiology user sees chronological Report Audit History including QA notes
        $radShow = $this->actingAs($this->radiologyUser)->get(route('radiology.reports.show', $report));
        $radShow->assertOk()
                ->assertSee('Report Audit History')
                ->assertSee('Radiology Report Created')
                ->assertSee('Radiology Report Returned for Correction')
                ->assertSee('Radiology Report Approved')
                ->assertSee('Radiology Report Released')
                ->assertSee('Internal QA note: confirm cardiac silhouette ratio.');

        // Finding 6: Requesting Doctor MUST NOT see internal Report Audit History or internal QA correction notes
        $docShow = $this->actingAs($this->doctor)->get(route('radiology.reports.show', $report));
        $docShow->assertOk()
                ->assertSee('Clinical correlation and repeat radiograph in 2 weeks if symptoms persist.')
                ->assertDontSee('Report Audit History')
                ->assertDontSee('Internal QA note: confirm cardiac silhouette ratio.');

        // Finding 5: Printable report includes clinical indication, technique, findings, impression, recommendations,
        // request no, approval & release metadata, and excludes internal QA notes
        $printRes = $this->actingAs($this->doctor)->get(route('radiology.reports.print', $report));
        $printRes->assertOk()
                 ->assertSee($req->request_no)
                 ->assertSee('Rule out pneumonia; persistent productive cough.')
                 ->assertSee('Upright PA and lateral chest radiograph.')
                 ->assertSee('Lungs are clear with no lobar consolidation or pleural effusion.')
                 ->assertSee('No active pulmonary infiltrate.')
                 ->assertSee('Clinical correlation and repeat radiograph in 2 weeks if symptoms persist.')
                 ->assertSee('Approved:')
                 ->assertSee('Released:')
                 ->assertDontSee('Internal QA note: confirm cardiac silhouette ratio.');
    }

    /* ── FINDING 7: COLLISION-SAFE REQUEST NUMBER GENERATION ── */

    public function test_finding_7_request_numbers_remain_unique_after_deletions_and_high_water_gaps(): void
    {
        $year = (int) date('Y');
        $prefix = "RR-{$year}-";

        // Insert a high-numbered record (simulating deleted lower rows where count() + 1 would collide)
        $highReq = RadiologyRequest::create([
            'request_no'   => $prefix . '9800',
            'patient_id'   => $this->patient->id,
            'doctor_id'    => $this->doctor->id,
            'modality'     => 'X-Ray',
            'body_part'    => 'Knee',
            'priority'     => 'Routine',
            'status'       => 'Pending',
            'requested_at' => now(),
        ]);

        // Submit two consecutive Doctor requests via controller
        $this->actingAs($this->doctor)->post(route('radiology.requests.store'), [
            'patient_id'           => $this->patient->id,
            'modality'             => 'X-Ray',
            'body_part'            => 'Right Shoulder',
            'clinical_information' => 'Post-fall pain.',
            'priority'             => 'Routine',
        ])->assertRedirect(route('radiology.requests.index'));

        $this->actingAs($this->doctor)->post(route('radiology.requests.store'), [
            'patient_id'           => $this->patient->id,
            'modality'             => 'CT Scan',
            'body_part'            => 'Head Plain',
            'clinical_information' => 'Headache.',
            'priority'             => 'Urgent',
        ])->assertRedirect(route('radiology.requests.index'));

        $created = RadiologyRequest::where('id', '>', $highReq->id)->orderBy('id')->pluck('request_no')->all();
        $this->assertSame([$prefix . '9801', $prefix . '9802'], $created);

        // Delete the middle record and verify next sequence still advances monotonically (never collides!)
        RadiologyRequest::where('request_no', $prefix . '9801')->delete();
        $nextNo = RadiologyRequest::generateNextRequestNo($year);
        $this->assertSame($prefix . '9803', $nextNo);
    }

    protected function createRadiologyRequest(string $status, string $clinicalInfo = 'Routine clinical evaluation.'): RadiologyRequest
    {
        return RadiologyRequest::create([
            'request_no'           => RadiologyRequest::generateNextRequestNo(),
            'patient_id'           => $this->patient->id,
            'doctor_id'            => $this->doctor->id,
            'modality'             => 'X-Ray',
            'body_part'            => 'Chest PA',
            'clinical_information' => $clinicalInfo,
            'priority'             => 'Routine',
            'status'               => $status,
            'requested_at'         => now(),
            'scheduled_at'         => in_array($status, ['Scheduled', 'In Progress', 'Completed'], true) ? now() : null,
            'started_at'           => in_array($status, ['In Progress', 'Completed'], true) ? now() : null,
            'completed_at'         => $status === 'Completed' ? now() : null,
        ]);
    }
}
