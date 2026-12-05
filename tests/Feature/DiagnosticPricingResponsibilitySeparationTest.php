<?php

namespace Tests\Feature;

use App\Models\CatalogService;
use App\Models\DiagnosticBillingForwarding;
use App\Models\LabRequest;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\RadiologyRequest;
use App\Models\Role;
use App\Models\ServicePriceChangeRequest;
use App\Models\ServicePricingHistory;
use App\Models\User;
use App\Services\Billing\DiagnosticBillingBoundaryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DiagnosticPricingResponsibilitySeparationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected User $admin;
    protected User $doctor;
    protected User $medTech;
    protected User $radiology;
    protected User $deptHeadUser;
    protected Patient $outpatient;
    protected Patient $inpatient;
    protected LabTestCategory $labCategory;
    protected LabTest $labTest;
    protected CatalogService $risProcedure;

    protected function setUp(): void
    {
        parent::setUp();

        $uniq = uniqid();

        $this->superAdmin = $this->makeUser('super_admin', "sa_price_{$uniq}@dtcs.test");
        $this->admin      = $this->makeUser('admin', "adm_price_{$uniq}@dtcs.test");
        $this->doctor     = $this->makeUser('doctor', "doc_price_{$uniq}@dtcs.test");
        $this->medTech    = $this->makeUser('med-tech', "mt_price_{$uniq}@dtcs.test");
        $this->radiology  = $this->makeUser('radiology', "ris_price_{$uniq}@dtcs.test");

        // Optional Department Head oversight user (without creating permanent unnecessary role in production)
        $deptRole = Role::create([
            'name'            => 'Temp LIS Oversight ' . $uniq,
            'slug'            => 'temp-lis-oversight-' . $uniq,
            'dashboard_route' => 'lab.dashboard',
        ]);
        foreach (['lis.catalog.view', 'lis.pricing.view', 'lis.pricing.change_request', 'ris.catalog.view', 'ris.pricing.view', 'ris.pricing.change_request'] as $slug) {
            $perm = Permission::where('slug', $slug)->firstOrFail();
            $deptRole->permissions()->attach($perm->id);
        }
        $this->deptHeadUser = User::create([
            'name'        => 'Dept Head Oversight',
            'email'       => "dept_head_{$uniq}@dtcs.test",
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-DH-' . substr(md5($uniq), 0, 5),
            'department'  => 'Laboratory',
            'is_active'   => true,
        ]);
        $this->deptHeadUser->roles()->attach($deptRole->id);

        $this->outpatient = Patient::create([
            'patient_no'    => 'PAT-OP-' . rand(10000, 99999),
            'first_name'    => 'Maria',
            'last_name'     => 'Outpatient',
            'date_of_birth' => '1992-05-10',
            'gender'        => 'Female',
            'patient_type'  => 'Outpatient',
        ]);

        $this->inpatient = Patient::create([
            'patient_no'    => 'PAT-IP-' . rand(10000, 99999),
            'first_name'    => 'Carlos',
            'last_name'     => 'Inpatient',
            'date_of_birth' => '1980-11-22',
            'gender'        => 'Male',
            'patient_type'  => 'Inpatient',
        ]);

        $this->labCategory = LabTestCategory::firstOrCreate(
            ['code' => 'CHEM-TEST'],
            ['name' => 'Clinical Chemistry Test', 'is_active' => true]
        );

        $this->labTest = LabTest::create([
            'code'                 => 'LAB-T' . rand(1000, 9999),
            'name'                 => 'Test Complete Blood Count',
            'lab_test_category_id' => $this->labCategory->id,
            'specimen_type'        => 'Whole Blood (EDTA)',
            'required_container'   => 'Lavender-top EDTA Tube',
            'price'                => 350.00,
            'stat_surcharge'       => 100.00,
            'emergency_surcharge'  => 200.00,
            'price_effective_date' => now()->toDateString(),
            'is_active'            => true,
            'availability_status'  => LabTest::AVAILABILITY_AVAILABLE,
        ]);

        $this->risProcedure = CatalogService::create([
            'code'                => 'RAD-T' . rand(1000, 9999),
            'name'                => 'Test Chest X-Ray PA',
            'module'              => 'RIS',
            'category'            => 'General Radiography',
            'modality'            => 'X-Ray',
            'default_body_part'   => 'Chest PA',
            'base_price'          => 500.00,
            'stat_surcharge'      => 150.00,
            'emergency_surcharge' => 250.00,
            'status'              => 'active',
            'effective_from'      => now()->toDateString(),
            'version'             => 1,
        ]);
    }

    protected function makeUser(string $roleSlug, string $email): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user = User::create([
            'name'        => 'Test ' . strtoupper($roleSlug),
            'email'       => $email,
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-' . strtoupper(substr(md5($email), 0, 7)),
            'department'  => 'Operations',
            'is_active'   => true,
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    /* ════════════════════════════════════════════════════════════════════════
       1. AUTHORIZATION & RESPONSIBILITY SEPARATION TESTS
       ════════════════════════════════════════════════════════════════════════ */

    public function test_admin_can_manage_lis_and_ris_pricing_and_records_immutable_history(): void
    {
        // Admin accesses Catalog & Service Pricing UI
        $this->actingAs($this->admin)
            ->get(route('admin.pricing.diagnostics.index'))
            ->assertOk()
            ->assertSee('LIS &amp; RIS Catalog &amp; Service Pricing', false);

        // Admin updates LIS test price & surcharges
        $this->actingAs($this->admin)
            ->put(route('admin.pricing.lab-tests.update', $this->labTest), [
                'name'                 => $this->labTest->name,
                'lab_test_category_id' => $this->labCategory->id,
                'specimen_type'        => 'Whole Blood (EDTA)',
                'price'                => 420.00,
                'stat_surcharge'       => 125.00,
                'emergency_surcharge'  => 225.00,
                'price_effective_date' => '2026-12-10',
                'status'               => 'active',
                'reason'               => 'Annual 2026 LIS fee schedule revision',
            ])
            ->assertRedirect(route('admin.pricing.diagnostics.index', ['tab' => 'laboratory']));

        $this->labTest->refresh();
        $this->assertEquals(420.00, (float) $this->labTest->price);
        $this->assertEquals(125.00, (float) $this->labTest->stat_surcharge);
        $this->assertEquals(225.00, (float) $this->labTest->emergency_surcharge);

        // Immutable pricing history recorded
        $lisHistory = ServicePricingHistory::where('service_type', ServicePricingHistory::TYPE_LAB_TEST)
            ->where('service_id', $this->labTest->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertEquals(350.00, (float) $lisHistory->previous_price);
        $this->assertEquals(420.00, (float) $lisHistory->new_price);
        $this->assertEquals(125.00, (float) $lisHistory->new_stat_surcharge);
        $this->assertEquals($this->admin->id, $lisHistory->changed_by);

        // History is strictly append-only (updating or deleting throws RuntimeException)
        $this->expectException(\RuntimeException::class);
        $lisHistory->delete();
    }

    public function test_admin_can_create_and_update_ris_procedure_pricing(): void
    {
        $newCode = 'RAD-US-' . rand(100, 999);
        $this->actingAs($this->admin)
            ->post(route('admin.pricing.ris-procedures.store'), [
                'code'                => $newCode,
                'name'                => 'Whole Abdomen Ultrasound',
                'category'            => 'Ultrasonography',
                'modality'            => 'Ultrasound',
                'base_price'          => 1200.00,
                'stat_surcharge'      => 300.00,
                'emergency_surcharge' => 450.00,
                'effective_from'      => '2026-12-05',
                'status'              => 'active',
                'reason'              => 'New ultrasound procedure tariff',
            ])
            ->assertRedirect(route('admin.pricing.diagnostics.index', ['tab' => 'radiology']));

        $created = CatalogService::where('code', $newCode)->firstOrFail();
        $this->assertEquals(1200.00, (float) $created->base_price);
        $this->assertEquals(300.00, (float) $created->stat_surcharge);
        $this->assertEquals(450.00, (float) $created->emergency_surcharge);

        $this->actingAs($this->admin)
            ->put(route('admin.pricing.ris-procedures.update', $created), [
                'name'                => 'Whole Abdomen Ultrasound',
                'category'            => 'Ultrasonography',
                'modality'            => 'Ultrasound',
                'base_price'          => 1350.00,
                'stat_surcharge'      => 350.00,
                'emergency_surcharge' => 500.00,
                'effective_from'      => '2026-12-15',
                'status'              => 'active',
                'reason'              => 'Revised ultrasound equipment tariff',
            ])
            ->assertRedirect(route('admin.pricing.diagnostics.index', ['tab' => 'radiology']));

        $this->assertEquals(1350.00, (float) $created->fresh()->base_price);
        $this->assertDatabaseHas('service_pricing_histories', [
            'service_type'   => ServicePricingHistory::TYPE_RIS_PROCEDURE,
            'service_id'     => $created->id,
            'previous_price' => 1200.00,
            'new_price'      => 1350.00,
            'changed_by'     => $this->admin->id,
        ]);
    }

    public function test_super_admin_cannot_manage_operational_lis_or_ris_pricing_by_default(): void
    {
        // Super Admin does NOT hold operational LIS/RIS pricing write permissions
        $this->assertFalse($this->superAdmin->hasPermission('lis.pricing.manage'));
        $this->assertFalse($this->superAdmin->hasPermission('ris.pricing.manage'));
        $this->assertFalse($this->superAdmin->hasPermission('lis.catalog.manage'));
        $this->assertFalse($this->superAdmin->hasPermission('ris.catalog.manage'));

        // PMS pricing permissions remain untouched per approved scope
        $this->assertTrue($this->superAdmin->hasPermission('pms.pricing.manage'));

        // Direct HTTP requests to Admin operational pricing endpoints return 403
        $this->actingAs($this->superAdmin)->put(route('admin.pricing.lab-tests.update', $this->labTest), [
            'price'                => 999.00,
            'price_effective_date' => now()->toDateString(),
            'status'               => 'active',
            'reason'               => 'Super Admin direct price write attempt',
        ])->assertStatus(403);

        $this->actingAs($this->superAdmin)->put(route('admin.pricing.ris-procedures.update', $this->risProcedure), [
            'base_price'     => 999.00,
            'effective_from' => now()->toDateString(),
            'status'         => 'active',
            'reason'         => 'Super Admin direct RIS write attempt',
        ])->assertStatus(403);

        // Legacy Super Admin catalog endpoints ALSO reject operational LIS/RIS pricing writes with 403
        $this->actingAs($this->superAdmin)->patch(route('super-admin.catalog.lab-tests.lifecycle', $this->labTest), [
            'base_price' => 999.00,
            'status'     => 'active',
            'reason'     => 'Legacy endpoint bypass attempt',
        ])->assertStatus(403);

        $this->actingAs($this->superAdmin)->post(route('super-admin.catalog.services.store'), [
            'code'       => 'RAD-ILLEGAL-' . rand(10, 99),
            'name'       => 'Unauthorized RIS Service',
            'module'     => 'RIS',
            'base_price' => 500.00,
        ])->assertStatus(403);

        // LIS technical endpoint rejects Super Admin price tampering with 403
        $this->actingAs($this->superAdmin)->patch(route('lab.catalog.update-technical', $this->labTest), [
            'price'               => 999.00,
            'availability_status' => LabTest::AVAILABILITY_AVAILABLE,
        ])->assertStatus(403);
    }

    public function test_department_head_can_request_price_change_but_cannot_publish_without_admin_permission(): void
    {
        // Department Head submits price change request -> stored Pending, live price unchanged
        $this->actingAs($this->deptHeadUser)->post(route('admin.pricing.change-requests.store'), [
            'module'                       => 'LIS',
            'service_id'                   => $this->labTest->id,
            'proposed_price'               => 480.00,
            'proposed_stat_surcharge'      => 120.00,
            'proposed_emergency_surcharge' => 240.00,
            'proposed_effective_date'      => '2026-12-20',
            'reason'                       => 'Reagent supplier cost adjustment proposal',
        ])->assertRedirect();

        $proposal = ServicePriceChangeRequest::where('service_id', $this->labTest->id)->latest('id')->firstOrFail();
        $this->assertSame(ServicePriceChangeRequest::STATUS_PENDING, $proposal->status);
        $this->assertEquals(350.00, (float) $this->labTest->fresh()->price);

        // Department Head CANNOT approve/publish directly -> 403
        $this->actingAs($this->deptHeadUser)
            ->patch(route('admin.pricing.change-requests.approve', $proposal))
            ->assertStatus(403);

        // Super Admin CANNOT approve/publish directly -> 403
        $this->actingAs($this->superAdmin)
            ->patch(route('admin.pricing.change-requests.approve', $proposal))
            ->assertStatus(403);

        // Admin approves & publishes -> live price updated + history recorded
        $this->actingAs($this->admin)
            ->patch(route('admin.pricing.change-requests.approve', $proposal), [
                'review_notes' => 'Verified with Finance Committee.',
            ])
            ->assertRedirect(route('admin.pricing.diagnostics.index', ['tab' => 'requests']));

        $this->assertSame(ServicePriceChangeRequest::STATUS_APPROVED, $proposal->fresh()->status);
        $this->assertEquals(480.00, (float) $this->labTest->fresh()->price);
    }

    public function test_doctors_and_clinical_staff_cannot_modify_prices(): void
    {
        foreach ([$this->doctor, $this->medTech, $this->radiology] as $unauthorized) {
            $this->actingAs($unauthorized)->put(route('admin.pricing.lab-tests.update', $this->labTest), [
                'price'                => 1.00,
                'price_effective_date' => now()->toDateString(),
                'status'               => 'active',
                'reason'               => 'Unauthorized clinical staff attempt',
            ])->assertStatus(403);

            $this->actingAs($unauthorized)->put(route('admin.pricing.ris-procedures.update', $this->risProcedure), [
                'base_price'     => 1.00,
                'effective_from' => now()->toDateString(),
                'status'         => 'active',
                'reason'         => 'Unauthorized clinical staff attempt',
            ])->assertStatus(403);
        }
    }

    /* ════════════════════════════════════════════════════════════════════════
       2. PRICING SNAPSHOT, SURCHARGES & ANTI-TAMPERING TESTS
       ════════════════════════════════════════════════════════════════════════ */

    public function test_lis_and_ris_surcharges_are_mutually_exclusive_and_historical_orders_stay_immutable(): void
    {
        // 1. LIS Routine order -> standard price only (₱350.00 + ₱0.00)
        $this->actingAs($this->doctor)->post(route('lab.requests.store'), [
            'patient_id' => $this->outpatient->id,
            'priority'   => 'Routine',
            'tests'      => [$this->labTest->id],
        ])->assertRedirect(route('lab.requests.index'));

        $routineLab = LabRequest::where('patient_id', $this->outpatient->id)->latest('id')->firstOrFail();
        $routineItem = $routineLab->items()->firstOrFail();
        $this->assertEquals(350.00, (float) $routineItem->unit_price);
        $this->assertEquals(0.00, (float) $routineItem->applied_surcharge);
        $this->assertSame('none', $routineItem->surcharge_type);
        $this->assertEquals(350.00, (float) $routineLab->total_amount);

        // 2. LIS STAT order -> standard + STAT surcharge ONLY (₱350 + ₱100 = ₱450, NOT +Emergency)
        $this->actingAs($this->doctor)->post(route('lab.requests.store'), [
            'patient_id' => $this->outpatient->id,
            'priority'   => 'STAT',
            'tests'      => [$this->labTest->id],
        ])->assertRedirect(route('lab.requests.index'));

        $statLab = LabRequest::where('patient_id', $this->outpatient->id)->latest('id')->firstOrFail();
        $statItem = $statLab->items()->firstOrFail();
        $this->assertSame('stat', $statItem->surcharge_type);
        $this->assertEquals(100.00, (float) $statItem->applied_surcharge);
        $this->assertEquals(450.00, (float) $statLab->total_amount);

        // 3. RIS Emergency order -> standard + Emergency surcharge ONLY (₱500 + ₱250 = ₱750, NOT +STAT)
        $this->actingAs($this->doctor)->post(route('radiology.requests.store'), [
            'patient_id'         => $this->outpatient->id,
            'catalog_service_id' => $this->risProcedure->id,
            'modality'           => 'X-Ray',
            'body_part'          => 'Chest PA',
            'priority'           => 'Emergency',
        ])->assertRedirect(route('radiology.requests.index'));

        $emerRad = RadiologyRequest::where('patient_id', $this->outpatient->id)->latest('id')->firstOrFail();
        $emerItem = $emerRad->items()->firstOrFail();
        $this->assertSame('emergency', $emerItem->surcharge_type);
        $this->assertEquals(250.00, (float) $emerItem->applied_surcharge);
        $this->assertEquals(750.00, (float) $emerRad->total_amount);
        $this->assertTrue((bool) $emerRad->emergency_billing_exception);

        // 4. Admin updates LIS & RIS catalog prices -> historical snapshots MUST NOT change!
        $this->actingAs($this->admin)->put(route('admin.pricing.lab-tests.update', $this->labTest), [
            'price'                => 900.00,
            'stat_surcharge'       => 300.00,
            'emergency_surcharge'  => 500.00,
            'price_effective_date' => now()->toDateString(),
            'status'               => 'active',
            'reason'               => 'Major price revision test',
        ])->assertRedirect();

        $this->actingAs($this->admin)->put(route('admin.pricing.ris-procedures.update', $this->risProcedure), [
            'base_price'          => 1500.00,
            'stat_surcharge'      => 400.00,
            'emergency_surcharge' => 700.00,
            'effective_from'      => now()->toDateString(),
            'status'              => 'active',
            'reason'              => 'Major RIS price revision test',
        ])->assertRedirect();

        // Verify previously submitted orders keep original prices
        $this->assertEquals(350.00, (float) $routineItem->fresh()->unit_price);
        $this->assertEquals(350.00, (float) $routineLab->fresh()->total_amount);
        $this->assertEquals(450.00, (float) $statLab->fresh()->total_amount);
        $this->assertEquals(500.00, (float) $emerItem->fresh()->unit_price);
        $this->assertEquals(750.00, (float) $emerRad->fresh()->total_amount);
    }

    public function test_browser_price_manipulation_and_inactive_catalog_items_are_rejected(): void
    {
        // Browser-submitted price tampering rejected on LIS
        $this->actingAs($this->doctor)->post(route('lab.requests.store'), [
            'patient_id'   => $this->outpatient->id,
            'priority'     => 'Routine',
            'tests'        => [$this->labTest->id],
            'unit_price'   => 1.00,
            'total_amount' => 1.00,
        ])->assertSessionHasErrors(['unit_price', 'total_amount']);

        // Browser-submitted price/financial tampering rejected on RIS
        $this->actingAs($this->doctor)->post(route('radiology.requests.store'), [
            'patient_id'         => $this->outpatient->id,
            'catalog_service_id' => $this->risProcedure->id,
            'modality'           => 'X-Ray',
            'body_part'          => 'Chest PA',
            'priority'           => 'Routine',
            'base_price'         => 0.00,
            'financial_status'   => 'Paid',
        ])->assertSessionHasErrors(['base_price', 'financial_status']);

        // Deactivate LIS test & RIS procedure -> rejected on new requests
        $this->labTest->update(['is_active' => false]);
        $this->risProcedure->update(['status' => 'inactive']);

        $this->actingAs($this->doctor)->post(route('lab.requests.store'), [
            'patient_id' => $this->outpatient->id,
            'priority'   => 'Routine',
            'tests'      => [$this->labTest->id],
        ])->assertSessionHasErrors(['tests']);

        $this->actingAs($this->doctor)->post(route('radiology.requests.store'), [
            'patient_id'         => $this->outpatient->id,
            'catalog_service_id' => $this->risProcedure->id,
            'modality'           => 'X-Ray',
            'body_part'          => 'Chest PA',
            'priority'           => 'Routine',
        ])->assertSessionHasErrors(['catalog_service_id']);
    }

    /* ════════════════════════════════════════════════════════════════════════
       3. FINANCIAL WORKFLOW & BILLING BOUNDARY SEPARATION TESTS
       ════════════════════════════════════════════════════════════════════════ */

    public function test_outpatient_inpatient_and_emergency_financial_status_remain_separate_from_clinical_status(): void
    {
        /** @var DiagnosticBillingBoundaryService $billing */
        $billing = app(DiagnosticBillingBoundaryService::class);

        // 1. Outpatient order starts Unpaid (cannot self-mark Paid)
        $this->actingAs($this->doctor)->post(route('lab.requests.store'), [
            'patient_id' => $this->outpatient->id,
            'priority'   => 'Routine',
            'tests'      => [$this->labTest->id],
        ])->assertRedirect();

        $opReq = LabRequest::where('patient_id', $this->outpatient->id)->latest('id')->firstOrFail();
        $this->assertSame('Pending', $opReq->status);
        $this->assertSame('Unpaid', $opReq->financial_status);
        $this->assertSame('Outpatient', $opReq->billing_mode);
        $this->assertFalse($opReq->canProceedClinically());

        // External Billing confirms Paid -> clinical status stays Pending!
        $opFwd = DiagnosticBillingForwarding::where('order_type', 'lab_request')->where('order_id', $opReq->id)->firstOrFail();
        $billing->applyBillingConfirmation($opFwd, DiagnosticBillingForwarding::FINANCIAL_PAID, 'OR-2026-0001');
        $opReq->refresh();
        $this->assertSame('Paid', $opReq->financial_status);
        $this->assertSame('Pending', $opReq->status);
        $this->assertTrue($opReq->canProceedClinically());

        // 2. Inpatient order starts Unpaid (NOT prematurely Charged to Account), can proceed clinically,
        //    and ONLY Billing confirmation establishes Charged to Account!
        $this->actingAs($this->doctor)->post(route('radiology.requests.store'), [
            'patient_id'         => $this->inpatient->id,
            'catalog_service_id' => $this->risProcedure->id,
            'modality'           => 'X-Ray',
            'body_part'          => 'Chest Portable',
            'priority'           => 'Routine',
        ])->assertRedirect();

        $ipRad = RadiologyRequest::where('patient_id', $this->inpatient->id)->latest('id')->firstOrFail();
        $this->assertSame('Pending', $ipRad->status);
        $this->assertSame('Unpaid', $ipRad->financial_status);
        $this->assertSame('Inpatient', $ipRad->billing_mode);
        $this->assertTrue($ipRad->canProceedClinically());

        $ipFwd = DiagnosticBillingForwarding::where('order_type', 'radiology_request')->where('order_id', $ipRad->id)->firstOrFail();
        $billing->applyBillingConfirmation($ipFwd, DiagnosticBillingForwarding::FINANCIAL_CHARGED_TO_ACCOUNT, 'IPB-2026-0099');
        $ipRad->refresh();
        $this->assertSame('Charged to Account', $ipRad->financial_status);
        $this->assertSame('Pending', $ipRad->status);

        // 3. Emergency order proceeds clinically even while Unpaid, with emergency_billing_exception logged
        $this->actingAs($this->doctor)->post(route('lab.requests.store'), [
            'patient_id' => $this->outpatient->id,
            'priority'   => 'Emergency',
            'tests'      => [$this->labTest->id],
        ])->assertRedirect();

        $emReq = LabRequest::where('patient_id', $this->outpatient->id)->latest('id')->firstOrFail();
        $this->assertSame('Unpaid', $emReq->financial_status);
        $this->assertSame('Emergency', $emReq->billing_mode);
        $this->assertTrue((bool) $emReq->emergency_billing_exception);
        $this->assertTrue($emReq->canProceedClinically());
    }
}
