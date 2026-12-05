<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\LabRequest;
use App\Models\LabRequestItem;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;
use ZipArchive;

class SecurePrintExportAndPrintPasswordTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureRolesExist();
    }

    private function ensureRolesExist(): void
    {
        $roles = [
            ['name' => 'Super Administrator',  'slug' => 'super_admin',    'dashboard_route' => 'super-admin.dashboard'],
            ['name' => 'System Administrator', 'slug' => 'admin',          'dashboard_route' => 'admin.dashboard'],
            ['name' => 'Doctor',               'slug' => 'doctor',         'dashboard_route' => 'doctor.dashboard'],
            ['name' => 'Medical Technologist', 'slug' => 'med-tech',       'dashboard_route' => 'lab.dashboard'],
            ['name' => 'Radiology',            'slug' => 'radiology',      'dashboard_route' => 'radiology.dashboard'],
            ['name' => 'Pharmacist',           'slug' => 'pharmacist',     'dashboard_route' => 'pharmacy.dashboard'],
            ['name' => 'Dietitian',            'slug' => 'dietitian',      'dashboard_route' => 'diet.dashboard'],
            ['name' => 'OR Coordinator',       'slug' => 'or-coordinator', 'dashboard_route' => 'surgery.dashboard'],
            ['name' => 'OR Staff',             'slug' => 'or-staff',       'dashboard_route' => 'surgery.dashboard'],
        ];

        foreach ($roles as $r) {
            Role::firstOrCreate(['slug' => $r['slug']], $r);
        }
    }

    private function createUserWithRole(string $roleSlug, ?string $personalPrintPassword = null, string $loginPassword = 'LoginSecret!2026'): User
    {
        $uniq = str_replace('.', '', uniqid('', true));
        $attrs = [
            'name'              => 'Test ' . ucfirst($roleSlug) . ' ' . substr($uniq, -4),
            'email'             => "{$roleSlug}_{$uniq}@dtcs.hospital",
            'password'          => Hash::make($loginPassword),
            'employee_id'       => 'EMP-' . substr($uniq, -6),
            'department'        => 'Clinical Operations',
            'is_active'         => true,
            'email_verified_at' => now(),
        ];

        if ($personalPrintPassword !== null) {
            $attrs['print_password']             = Hash::make($personalPrintPassword);
            $attrs['print_password_must_change'] = false;
            $attrs['print_password_updated_at']  = now();
        }

        $user = User::create($attrs);
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user->roles()->sync([$role->id]);

        return $user->fresh();
    }

    private function createPatient(User $doctor, array $overrides = []): Patient
    {
        $uniq = substr(str_replace('.', '', uniqid('', true)), -6);

        return Patient::create(array_merge([
            'patient_no'        => 'PT-' . $uniq,
            'first_name'        => 'Elena',
            'last_name'         => 'Santillan',
            'date_of_birth'     => '1990-05-14',
            'gender'            => 'Female',
            'patient_type'      => 'Outpatient',
            'phone'             => '09171234567',
            'address'           => '123 Clinical Ave',
            'blood_type'        => 'O+',
            'clinical_findings' => 'CONFIDENTIAL-CHART-TOKEN-' . $uniq,
        ], $overrides));
    }

    public function test_new_user_receives_independent_hashed_default_print_password_and_hides_it_from_arrays(): void
    {
        $loginPass = 'DistinctLogin#9911';
        $doctor    = $this->createUserWithRole('doctor', null, $loginPass);

        $this->assertTrue($doctor->hasConfiguredPrintPassword());
        $this->assertTrue($doctor->mustChangePrintPassword());
        $this->assertTrue($doctor->verifyPrintPassword('password'));
        $this->assertFalse($doctor->verifyPrintPassword($loginPass));
        $this->assertNotSame($doctor->password, $doctor->print_password);
        $this->assertArrayNotHasKey('print_password', $doctor->toArray());
    }

    public function test_initial_default_print_password_requires_change_before_export_and_never_changes_login_password(): void
    {
        $loginPass = 'MyLoginOnly#8822';
        $doctor    = $this->createUserWithRole('doctor', null, $loginPass);
        $patient   = $this->createPatient($doctor);

        // 1. Submitting initial default 'password' without new_print_password returns 428
        $res = $this->actingAs($doctor)->postJson(route('secure-export.execute'), [
            'resource_type'  => 'patient',
            'resource_id'    => $patient->id,
            'format'         => 'print',
            'print_password' => 'password',
        ]);

        $res->assertStatus(428)
            ->assertJson([
                'requires_password_change' => true,
            ]);

        // 2. Trying to keep 'password' as the new Print Password is rejected
        $badNew = $this->actingAs($doctor)->postJson(route('secure-export.execute'), [
            'resource_type'                   => 'patient',
            'resource_id'                     => $patient->id,
            'format'                          => 'print',
            'print_password'                  => 'password',
            'new_print_password'              => 'password',
            'new_print_password_confirmation' => 'password',
        ]);
        $badNew->assertStatus(422);

        // 3. Providing a valid personal Print Password changes ONLY print_password and completes export
        $newPrintPass = 'PersonalPrint#7744';
        $ok = $this->actingAs($doctor)->postJson(route('secure-export.execute'), [
            'resource_type'                   => 'patient',
            'resource_id'                     => $patient->id,
            'format'                          => 'print',
            'print_password'                  => 'password',
            'new_print_password'              => $newPrintPass,
            'new_print_password_confirmation' => $newPrintPass,
        ]);

        $ok->assertOk()
            ->assertJson(['ok' => true])
            ->assertJsonStructure(['ok', 'print_url']);

        $doctor->refresh();
        $this->assertFalse($doctor->mustChangePrintPassword());
        $this->assertTrue($doctor->verifyPrintPassword($newPrintPass));
        $this->assertFalse($doctor->verifyPrintPassword('password'));
        $this->assertTrue(Hash::check($loginPass, $doctor->password), 'Login password must remain completely untouched.');

        // Verify neither plaintext password nor bcrypt hash was leaked in activity logs
        $logs = ActivityLog::where('user_id', $doctor->id)->latest('id')->take(10)->get();
        $this->assertTrue($logs->contains(fn ($l) => $l->action === 'Initial Print Password Changed'));
        foreach ($logs as $log) {
            $this->assertStringNotContainsString($newPrintPass, (string) $log->description);
            $this->assertStringNotContainsString('$2y$', (string) $log->description);
        }
    }

    public function test_secure_print_url_is_single_use_user_bound_and_cannot_be_replayed_or_forged(): void
    {
        $printPass = 'DocPrintPass!2026';
        $doctorA   = $this->createUserWithRole('doctor', $printPass);
        $doctorB   = $this->createUserWithRole('doctor', 'OtherPrintPass!2026');
        $patient   = $this->createPatient($doctorA);

        $res = $this->actingAs($doctorA)->postJson(route('secure-export.execute'), [
            'resource_type'  => 'patient',
            'resource_id'    => $patient->id,
            'format'         => 'print',
            'print_password' => $printPass,
        ]);

        $res->assertOk();
        $printUrl = $res->json('print_url');
        $this->assertNotEmpty($printUrl);

        // User B attempting User A's print URL is blocked (403)
        $this->actingAs($doctorB)->get($printUrl)->assertStatus(403);

        // Issue a fresh grant for User A to verify single-use consumption
        $res2 = $this->actingAs($doctorA)->postJson(route('secure-export.execute'), [
            'resource_type'  => 'patient',
            'resource_id'    => $patient->id,
            'format'         => 'print',
            'print_password' => $printPass,
        ]);
        $freshUrl = $res2->json('print_url');

        // First access succeeds with no-store header and patient content
        $first = $this->actingAs($doctorA)->get($freshUrl);
        $first->assertOk()
            ->assertSee($patient->patient_no)
            ->assertSee($patient->last_name);
        $this->assertStringContainsString('no-store', strtolower((string) $first->headers->get('Cache-Control')));

        // Second access (replay) is rejected with 403
        $this->actingAs($doctorA)->get($freshUrl)->assertStatus(403);

        // Forged token is rejected with 403
        $this->actingAs($doctorA)->get(route('secure-export.print', ['token' => str_repeat('a', 64)]))->assertStatus(403);
    }

    public function test_pdf_export_is_rc4_128_encrypted_and_does_not_leak_plaintext_clinical_text_or_pii_filename(): void
    {
        $printPass    = 'SecurePdfKey#4455';
        $doctor       = $this->createUserWithRole('doctor', $printPass);
        $secretMarker = 'CONFIDENTIAL-DIAGNOSIS-XYZ9981';
        $patient      = $this->createPatient($doctor, [
            'first_name'        => 'ConfidentialFirst',
            'last_name'         => 'ConfidentialLast',
            'clinical_findings' => $secretMarker,
        ]);

        $res = $this->actingAs($doctor)->post(route('secure-export.execute'), [
            'resource_type'  => 'patient',
            'resource_id'    => $patient->id,
            'format'         => 'pdf',
            'print_password' => $printPass,
        ]);

        $res->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $res->headers->get('Content-Type'));
        $disposition = (string) $res->headers->get('Content-Disposition');
        $this->assertStringContainsString('.pdf', $disposition);
        $this->assertStringNotContainsString('ConfidentialLast', $disposition, 'Export filename must not expose patient name.');

        $bytes = (string) $res->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $bytes);
        $this->assertStringContainsString('/Encrypt', $bytes);
        $this->assertStringContainsString('/Filter /Standard', $bytes);
        $this->assertStringContainsString('/V 2', $bytes);
        $this->assertStringContainsString('/R 3', $bytes);
        $this->assertStringContainsString('/Length 128', $bytes);
        $this->assertStringNotContainsString($secretMarker, $bytes, 'Raw encrypted PDF stream must not expose plaintext clinical text.');
    }

    public function test_csv_export_is_aes256_password_protected_zip_and_neutralizes_formula_injection(): void
    {
        $printPass = 'CsvArchiveKey#6677';
        $doctor    = $this->createUserWithRole('doctor', $printPass);
        $patient   = $this->createPatient($doctor, [
            'first_name'        => '=CMD|\' /C calc\'!A0',
            'address'           => '+SUM(1,2) Dangerous Street',
            'clinical_findings' => '-2+3 Formula Finding',
        ]);

        $res = $this->actingAs($doctor)->post(route('secure-export.execute'), [
            'resource_type'  => 'patient',
            'resource_id'    => $patient->id,
            'format'         => 'csv',
            'print_password' => $printPass,
        ]);

        $res->assertOk();
        $this->assertStringContainsString('application/zip', (string) $res->headers->get('Content-Type'));
        $this->assertStringContainsString('-csv.zip', (string) $res->headers->get('Content-Disposition'));

        $tmpZip = tempnam(sys_get_temp_dir(), 'dtcs_test_zip_');
        file_put_contents($tmpZip, (string) $res->getContent());

        try {
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($tmpZip) === true);
            $this->assertSame(1, $zip->numFiles);
            $entryName = $zip->getNameIndex(0);
            $this->assertStringEndsWith('.csv', $entryName);

            // Extracting with WRONG password must fail
            $zip->setPassword('WrongZipPassword!999');
            $wrongRead = $zip->getFromIndex(0);
            $this->assertFalse($wrongRead, 'Encrypted ZIP must reject incorrect password.');

            // Extracting with the user's Print Password succeeds
            $zip->setPassword($printPass);
            $csvContent = $zip->getFromIndex(0);
            $this->assertIsString($csvContent);
            $this->assertStringContainsString("'=CMD|", $csvContent, 'Leading = formula payload must be neutralized.');
            $this->assertStringContainsString("'+SUM(1,2)", $csvContent, 'Leading + formula payload must be neutralized.');
            $this->assertStringContainsString("'-2+3", $csvContent, 'Leading - formula payload must be neutralized.');
            $zip->close();
        } finally {
            @unlink($tmpZip);
        }
    }

    public function test_wrong_print_password_cross_user_password_login_password_and_rate_limiting(): void
    {
        $loginPassA = 'LoginPassA!2026';
        $printPassA = 'PrintPassA#2026';
        $printPassB = 'PrintPassB#2026';

        $doctorA = $this->createUserWithRole('doctor', $printPassA, $loginPassA);
        $doctorB = $this->createUserWithRole('doctor', $printPassB, 'LoginPassB!2026');
        $patient = $this->createPatient($doctorA);

        RateLimiter::clear('print-password-verify:' . $doctorA->id . '|127.0.0.1');

        // 1. User A cannot use normal login password as Print Password
        $this->actingAs($doctorA)->postJson(route('secure-export.execute'), [
            'resource_type'  => 'patient',
            'resource_id'    => $patient->id,
            'format'         => 'print',
            'print_password' => $loginPassA,
        ])->assertStatus(422)
            ->assertJson(['message' => 'The provided Print Password is incorrect.']);

        // 2. User A cannot use User B's Print Password
        $this->actingAs($doctorA)->postJson(route('secure-export.execute'), [
            'resource_type'  => 'patient',
            'resource_id'    => $patient->id,
            'format'         => 'print',
            'print_password' => $printPassB,
        ])->assertStatus(422);

        // 3. Exhaust remaining attempts (3 more = 5 total) then 6th triggers 429 rate limit
        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($doctorA)->postJson(route('secure-export.execute'), [
                'resource_type'  => 'patient',
                'resource_id'    => $patient->id,
                'format'         => 'print',
                'print_password' => 'WrongAttempt#' . $i,
            ])->assertStatus(422);
        }

        $this->actingAs($doctorA)->postJson(route('secure-export.execute'), [
            'resource_type'  => 'patient',
            'resource_id'    => $patient->id,
            'format'         => 'print',
            'print_password' => $printPassA,
        ])->assertStatus(429);

        // Verify failure & blocked audit logs exist without leaking any attempted passwords
        $failedLogs = ActivityLog::where('user_id', $doctorA->id)->latest('id')->take(10)->get();
        $this->assertTrue($failedLogs->contains(fn ($l) => $l->result === ActivityLog::RESULT_FAILED));
        $this->assertTrue($failedLogs->contains(fn ($l) => $l->result === ActivityLog::RESULT_BLOCKED));
        foreach ($failedLogs as $log) {
            $this->assertStringNotContainsString($loginPassA, (string) $log->description);
            $this->assertStringNotContainsString($printPassB, (string) $log->description);
            $this->assertStringNotContainsString('WrongAttempt#', (string) $log->description);
        }
    }

    public function test_super_admin_can_set_and_reset_print_password_without_modifying_login_password_and_non_super_admin_is_blocked(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin', 'SuperPrint#1234');
        $admin      = $this->createUserWithRole('admin', 'AdminPrint#1234');
        $targetLogin = 'TargetLoginOnly!9090';
        $targetUser  = $this->createUserWithRole('doctor', 'OldPersonal#1111', $targetLogin);

        // Super Admin views user management index & show without plaintext password or hash exposed
        $indexRes = $this->actingAs($superAdmin)->get(route('super-admin.users.index', ['search' => $targetUser->email]));
        $indexRes->assertOk()
            ->assertSee('Print Password')
            ->assertDontSee('OldPersonal#1111')
            ->assertDontSee($targetUser->print_password);

        $showRes = $this->actingAs($superAdmin)->get(route('super-admin.users.show', $targetUser));
        $showRes->assertOk()
            ->assertSee('Print Password Governance')
            ->assertDontSee('OldPersonal#1111')
            ->assertDontSee($targetUser->print_password);

        // Non-Super-Admin cannot set or reset Print Passwords
        $this->actingAs($admin)->post(route('super-admin.users.print-password.update', $targetUser), [
            'new_print_password'              => 'BlockedAttempt#999',
            'new_print_password_confirmation' => 'BlockedAttempt#999',
            'reason'                          => 'Unauthorized admin attempt',
        ])->assertStatus(403);

        $this->actingAs($admin)->post(route('super-admin.users.print-password.reset', $targetUser), [
            'confirm_reset' => '1',
            'reason'        => 'Unauthorized reset attempt',
        ])->assertStatus(403);

        // Super Admin sets a new Print Password
        $newAdminSetPass = 'SuperAdminSet#5566';
        $this->actingAs($superAdmin)->post(route('super-admin.users.print-password.update', $targetUser), [
            'new_print_password'              => $newAdminSetPass,
            'new_print_password_confirmation' => $newAdminSetPass,
            'must_change'                     => '0',
            'reason'                          => 'Issued replacement print credential per IT ticket #401',
        ])->assertRedirect();

        $targetUser->refresh();
        $this->assertTrue($targetUser->verifyPrintPassword($newAdminSetPass));
        $this->assertFalse($targetUser->mustChangePrintPassword());
        $this->assertSame($superAdmin->id, $targetUser->print_password_reset_by);
        $this->assertTrue(Hash::check($targetLogin, $targetUser->password), 'Normal login password must not be modified.');

        // Super Admin resets Print Password back to initial default
        $this->actingAs($superAdmin)->post(route('super-admin.users.print-password.reset', $targetUser), [
            'confirm_reset' => '1',
            'reason'        => 'User forgot print credential per IT ticket #402',
        ])->assertRedirect();

        $targetUser->refresh();
        $this->assertTrue($targetUser->verifyPrintPassword('password'));
        $this->assertTrue($targetUser->mustChangePrintPassword());
        $this->assertTrue(Hash::check($targetLogin, $targetUser->password));

        // Verify audit logs created & never leak the password
        $setLog = ActivityLog::where('action', 'Print Password Set by Super Admin')->latest('id')->first();
        $rstLog = ActivityLog::where('action', 'Print Password Reset by Super Admin')->latest('id')->first();
        $this->assertNotNull($setLog);
        $this->assertNotNull($rstLog);
        $this->assertStringNotContainsString($newAdminSetPass, (string) $setLog->description);
        $this->assertStringNotContainsString('$2y$', (string) $setLog->description);
    }

    public function test_authorization_and_id_manipulation_protection_blocks_unauthorized_exports_even_with_valid_print_password(): void
    {
        $doctorA = $this->createUserWithRole('doctor', 'DocAPrint#1111');
        $doctorB = $this->createUserWithRole('doctor', 'DocBPrint#2222');
        $medTech = $this->createUserWithRole('med-tech', 'MedTechPrint#3333');

        $patientB = $this->createPatient($doctorB);
        $labReqB  = LabRequest::create([
            'request_no'     => 'LR-AUTH-' . rand(10000, 99999),
            'patient_id'     => $patientB->id,
            'doctor_id'      => $doctorB->id,
            'priority'       => 'Routine',
            'status'         => 'Pending',
            'requested_at'   => now(),
            'clinical_notes' => 'Doctor B private lab request',
        ]);

        // 1. Med-Tech cannot export Patient Directory record (role blocked)
        $this->actingAs($medTech)->postJson(route('secure-export.execute'), [
            'resource_type'  => 'patient',
            'resource_id'    => $patientB->id,
            'format'         => 'pdf',
            'print_password' => 'MedTechPrint#3333',
        ])->assertStatus(403);

        // 2. Doctor A cannot export Doctor B's assigned Patient record or Lab Request (ownership blocked)
        $this->actingAs($doctorA)->postJson(route('secure-export.execute'), [
            'resource_type'  => 'patient',
            'resource_id'    => $patientB->id,
            'format'         => 'pdf',
            'print_password' => 'DocAPrint#1111',
        ])->assertStatus(403);

        $this->actingAs($doctorA)->postJson(route('secure-export.execute'), [
            'resource_type'  => 'lab_request',
            'resource_id'    => $labReqB->id,
            'format'         => 'pdf',
            'print_password' => 'DocAPrint#1111',
        ])->assertStatus(403);

        // 3. Med-Tech CAN export Laboratory Activity Report, CANNOT export Surgery Activity Report
        $this->actingAs($medTech)->post(route('secure-export.execute'), [
            'resource_type'  => 'report_lab_activity',
            'format'         => 'pdf',
            'print_password' => 'MedTechPrint#3333',
            'filters'        => ['date_from' => now()->subDays(7)->format('Y-m-d'), 'date_to' => now()->format('Y-m-d')],
        ])->assertOk();

        $this->actingAs($medTech)->postJson(route('secure-export.execute'), [
            'resource_type'  => 'report_surgery_activity',
            'format'         => 'pdf',
            'print_password' => 'MedTechPrint#3333',
        ])->assertStatus(403);
    }

    public function test_pms_is_strictly_excluded_from_secure_export_endpoints_and_ui(): void
    {
        $admin      = $this->createUserWithRole('admin', 'AdminPrint#7788');
        $pharmacist = $this->createUserWithRole('pharmacist', 'PharmPrint#7788');
        $doctor     = $this->createUserWithRole('doctor', 'DocPrint#7788');
        $patient    = $this->createPatient($doctor);

        // 1. Any PMS/pharmacy/prescription resource type is hard-blocked with 403
        foreach (['pharmacy_prescription', 'report_pharmacy_activity', 'pms_sales'] as $pmsType) {
            $this->actingAs($admin)->postJson(route('secure-export.execute'), [
                'resource_type'  => $pmsType,
                'format'         => 'pdf',
                'print_password' => 'AdminPrint#7788',
            ])->assertStatus(403);
        }

        // 2. Pharmacy report UI MUST NOT include secure export triggers or Print Password modal
        $pharmReport = $this->actingAs($pharmacist)->get(route('reports.pharmacy.activity'));
        $pharmReport->assertOk()
            ->assertDontSee('data-secure-export-trigger', false)
            ->assertDontSee('dtcsSecureExportModal', false);

        // 3. Non-PMS pages (Patient Profile, Lab Activity Report, Surgery Activity Report) DO render secure export triggers & modal
        $this->actingAs($doctor)->get(route('patients.show', $patient))
            ->assertOk()
            ->assertSee('data-secure-export-trigger="1"', false)
            ->assertSee('dtcsSecureExportModal', false);

        $this->actingAs($admin)->get(route('reports.laboratory.activity'))
            ->assertOk()
            ->assertSee('data-resource-type="report_lab_activity"', false)
            ->assertSee('dtcsSecureExportModal', false);

        $this->actingAs($admin)->get(route('reports.surgery.activity'))
            ->assertOk()
            ->assertSee('data-resource-type="report_surgery_activity"', false)
            ->assertSee('dtcs-kebab-btn', false)
            ->assertSee('dtcsSecureExportModal', false);
    }

    public function test_complete_pms_exclusion_across_pharmacy_pages_and_reports_leaves_existing_pms_functional(): void
    {
        $pharmacist = $this->createUserWithRole('pharmacist', 'PharmExclude#9988');

        $pmsRoutes = [
            'pharmacy.sales.index',
            'pharmacy.dispensing.index',
            'pharmacy.prescriptions.index',
            'pharmacy.inventory.items',
            'pharmacy.pricing.index',
            'pharmacy.orders.index',
            'reports.pharmacy.activity',
            'reports.pharmacy.dispensing',
            'reports.pharmacy.pending',
        ];

        foreach ($pmsRoutes as $routeName) {
            if (! \Illuminate\Support\Facades\Route::has($routeName)) {
                continue;
            }
            $res = $this->actingAs($pharmacist)->get(route($routeName));
            if ($res->getStatusCode() === 200) {
                $res->assertDontSee('data-secure-export-trigger', false)
                    ->assertDontSee('dtcsSecureExportModal', false)
                    ->assertDontSee('secure-export/execute', false);
            }
        }
    }

    public function test_kebab_menu_standardization_across_non_pms_roles_tables_and_reports(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin', 'SuperKebab#1234');
        $admin      = $this->createUserWithRole('admin', 'AdminKebab#1234');
        $doctor     = $this->createUserWithRole('doctor', 'DocKebab#1234');
        $medTech    = $this->createUserWithRole('med-tech', 'MedKebab#1234');

        $patient = $this->createPatient($doctor);
        LabRequest::create([
            'request_no'   => 'LR-KBB-' . rand(10000, 99999),
            'patient_id'   => $patient->id,
            'doctor_id'    => $doctor->id,
            'priority'     => 'Routine',
            'status'       => 'Pending',
            'requested_at' => now(),
        ]);

        // 1. Super Admin User Management renders three-dot kebab menu (no legacy "Actions" dropdown text button)
        $this->actingAs($superAdmin)->get(route('super-admin.users.index'))
            ->assertOk()
            ->assertSee('dtcs-kebab-btn', false)
            ->assertSee('bi-three-dots-vertical', false)
            ->assertSee('Print Password');

        // 2. Admin User Management & SORS Approvals render standardized kebab menus
        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('dtcs-kebab-btn', false)
            ->assertSee('bi-three-dots-vertical', false);

        // 3. Patient Directory index & detail render kebab menus with Print / Export PDF / Export CSV inside
        $this->actingAs($doctor)->get(route('patients.index'))
            ->assertOk()
            ->assertSee('dtcs-kebab-btn', false)
            ->assertSee('data-resource-type="patient"', false)
            ->assertSee('Export PDF')
            ->assertSee('Export CSV');

        $this->actingAs($doctor)->get(route('patients.show', $patient))
            ->assertOk()
            ->assertSee('dtcs-kebab-btn', false)
            ->assertSee('data-resource-type="patient"', false);

        // 4. LIS Requests index renders record kebab menu (no "More Actions" button) with Print / PDF / CSV
        $this->actingAs($medTech)->get(route('lab.requests.index'))
            ->assertOk()
            ->assertSee('dtcs-kebab-btn', false)
            ->assertSee('data-resource-type="lab_request"', false)
            ->assertDontSee('title="More Actions"', false);

        // 5. Non-PMS report renders report-level kebab menu (no separate inline export button cluster)
        $this->actingAs($medTech)->get(route('reports.laboratory.activity'))
            ->assertOk()
            ->assertSee('dtcs-kebab-btn', false)
            ->assertSee('data-resource-type="report_lab_activity"', false)
            ->assertSee('Export PDF')
            ->assertSee('Export CSV');
    }
}
