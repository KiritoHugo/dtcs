<?php

namespace Tests\Feature;

use App\Models\DispensingRecord;
use App\Models\Patient;
use App\Models\PatientAdmission;
use App\Models\Permission;
use App\Models\PharmacyBillingForwarding;
use App\Models\PharmacyInventoryBatch;
use App\Models\PharmacyOrderRequest;
use App\Models\PharmacyPosTransaction;
use App\Models\PharmacyProduct;
use App\Models\PharmacyStockMovement;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Role;
use App\Models\User;
use App\Services\Pharmacy\DatabaseMedicationStockProvider;
use App\Services\Pharmacy\InpatientBillingForwardingService;
use App\Services\Pharmacy\SubsystemOrderIntegrationService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PharmacyPmsRemediationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $pharmacist;
    protected User $doctorA;
    protected User $doctorB;
    protected User $admin;
    protected User $radTech;
    protected User $patientUser;
    protected Patient $admittedPatient;
    protected PatientAdmission $activeAdmission;

    protected static bool $migrated = false;

    protected function setUpTraits()
    {
        if (! static::$migrated) {
            foreach ([
                'database/migrations/2026_11_08_000001_pms_pos_and_workflow_additive.php',
                'database/migrations/2026_11_13_000001_create_pharmacy_stock_adjustments_table.php',
                'database/migrations/2026_11_15_000001_pms_sales_transactions_and_discounts_additive.php',
                'database/migrations/2026_11_15_000002_create_pms_product_catalog_and_pricing_tables.php',
                'database/migrations/2026_11_18_000001_pms_pos_decision_billing_pricing_orders_additive.php',
                'database/migrations/2026_11_18_000002_pms_remediation_inventory_batches_movements_and_fks_additive.php',
            ] as $relPath) {
                $fullPath = base_path($relPath);
                if (file_exists($fullPath)) {
                    $mig = include $fullPath;
                    $mig->up();
                }
            }
            static::$migrated = true;
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->pharmacist  = $this->createUserWithRole('pharmacist');
        $this->doctorA     = $this->createUserWithRole('doctor');
        $this->doctorB     = $this->createUserWithRole('doctor');
        $this->admin       = $this->createUserWithRole('admin');
        $this->radTech     = $this->createUserWithRole('rad-tech');
        $this->patientUser = $this->createUserWithRole('patient');

        $this->admittedPatient = Patient::create([
            'patient_no'         => 'PAT-REM-ADM-' . rand(10000, 99999),
            'first_name'         => 'Lucia',
            'last_name'          => 'Bautista',
            'date_of_birth'      => '1958-03-10',
            'gender'             => 'Female',
            'patient_type'       => 'Inpatient',
            'admission_status'   => 'Admitted',
            'admission_no'       => 'ADM-REM-2026-001',
            'admitted_at'        => now()->subDays(2),
            'ward'               => 'Ward 5A',
            'bed_number'         => 'Bed 04',
            'assigned_doctor_id' => $this->doctorA->id,
        ]);

        $this->activeAdmission = PatientAdmission::create([
            'patient_id'          => $this->admittedPatient->id,
            'admission_no'        => 'ADM-REM-2026-001',
            'status'              => PatientAdmission::STATUS_ADMITTED,
            'ward'                => 'Ward 5A',
            'bed_number'          => 'Bed 04',
            'attending_doctor_id' => $this->doctorA->id,
            'admitted_at'         => now()->subDays(2),
            'notes'               => 'Admitted for inpatient clinical management.',
        ]);
    }

    protected function createUserWithRole(string $roleSlug): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => ucfirst($roleSlug), 'description' => ucfirst($roleSlug) . ' role']
        );

        $user = User::create([
            'name'              => 'RemTest ' . ucfirst($roleSlug) . ' ' . Str::random(4),
            'email'             => $roleSlug . '_rem_' . Str::lower(Str::random(6)) . '@dtcs.test',
            'password'          => bcrypt('password'),
            'role'              => $roleSlug,
            'status'            => 'active',
            'email_verified_at' => now(),
        ]);

        $user->roles()->syncWithoutDetaching([$role->id]);

        return $user;
    }

    protected function createVerifiedPrescription(Patient $patient, string $medName = 'Paracetamol 500mg Tablet', int $qty = 10): Prescription
    {
        $rx = Prescription::create([
            'prescription_no' => 'RX-REM-' . strtoupper(Str::random(6)),
            'patient_id'      => $patient->id,
            'doctor_id'       => $this->doctorA->id,
            'diagnosis'       => 'Clinical Test Diagnosis',
            'status'          => Prescription::STATUS_PENDING,
            'prescribed_at'   => now()->subHours(2),
        ]);

        PrescriptionItem::create([
            'prescription_id' => $rx->id,
            'medication_name' => $medName,
            'dosage'          => '500mg',
            'frequency'       => 'TID',
            'duration'        => '5 days',
            'route'           => 'Oral',
            'quantity'        => $qty,
            'status'          => 'Pending',
        ]);

        return $rx->load('items');
    }

    // =========================================================================
    // 1. RE-ADMITTED PATIENT CORRECTLY CLASSIFIED AS ADMITTED (F-03)
    // =========================================================================

    public function test_01_readmitted_patient_is_classified_as_admitted_despite_stale_patient_discharged_at(): void
    {
        // Patient had Admission 1 (Oct 1 - Oct 5, Discharged) which left discharged_at on the patients row,
        // and then Admission 2 (Oct 15, Admitted).
        $patient = Patient::create([
            'patient_no'       => 'PAT-READM-' . rand(10000, 99999),
            'first_name'       => 'Carlos',
            'last_name'        => 'Soriano',
            'date_of_birth'    => '1965-07-10',
            'gender'           => 'Male',
            'patient_type'     => 'Inpatient',
            'admission_status' => 'Discharged', // Stale parent column from Admission 1
            'admitted_at'      => '2026-10-01 08:00:00',
            'discharged_at'    => '2026-10-05 14:00:00', // Stale parent column from Admission 1
            'ward'             => 'Ward 1A',
            'bed_number'       => 'Bed 01',
        ]);

        // Admission 1: Discharged
        PatientAdmission::create([
            'patient_id'    => $patient->id,
            'admission_no'  => 'ADM-OCT01-' . rand(100, 999),
            'status'        => PatientAdmission::STATUS_DISCHARGED,
            'ward'          => 'Ward 1A',
            'bed_number'    => 'Bed 01',
            'admitted_at'   => '2026-10-01 08:00:00',
            'discharged_at' => '2026-10-05 14:00:00',
        ]);

        // Admission 2: Re-admitted on October 15 (Active)
        $admission2 = PatientAdmission::create([
            'patient_id'    => $patient->id,
            'admission_no'  => 'ADM-OCT15-' . rand(100, 999),
            'status'        => PatientAdmission::STATUS_ADMITTED,
            'ward'          => 'Ward 4C',
            'bed_number'    => 'Bed 09',
            'admitted_at'   => '2026-10-15 09:30:00',
            'discharged_at' => null,
        ]);

        $ctx = $patient->resolveAdmissionContext();
        $this->assertTrue($ctx['is_admitted']);
        $this->assertFalse($ctx['is_discharged']);
        $this->assertEquals('Admitted', $ctx['status']);
        $this->assertEquals($admission2->id, $ctx['admission_id']);
        $this->assertEquals($admission2->admission_no, $ctx['admission_no']);
    }

    // =========================================================================
    // 2. LEGACY PATIENT WITHOUT ADMISSION RECORD NOT AUTO-ADMITTED (F-03)
    // =========================================================================

    public function test_02_legacy_patient_without_admission_record_is_not_automatically_admitted(): void
    {
        $legacyPatient = Patient::create([
            'patient_no'       => 'PAT-LEG-' . rand(10000, 99999),
            'first_name'       => 'Ernesto',
            'last_name'        => 'Mercado',
            'date_of_birth'    => '1978-01-20',
            'gender'           => 'Male',
            'patient_type'     => 'Inpatient', // Legacy label without any admission record or admission_status = Admitted
            'admission_status' => null,
            'discharged_at'    => null,
        ]);

        $ctx = $legacyPatient->resolveAdmissionContext();
        $this->assertFalse($ctx['is_admitted']);
        $this->assertEquals('Outpatient', $ctx['status']);

        // Attempting to process this unverified legacy patient as an active inpatient in POS is blocked
        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'    => 'Inpatient',
            'patient_id'      => $legacyPatient->id,
            'payment_method'  => 'Hospital Billing',
            'idempotency_key' => (string) Str::uuid(),
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 2],
            ],
        ]);
        $res->assertSessionHasErrors('patient_id');
    }

    // =========================================================================
    // 3. ACTIVE INPATIENT CANNOT PAY VIA SECONDARY ENDPOINT (F-04)
    // =========================================================================

    public function test_03_active_inpatient_cannot_pay_through_secondary_inpatient_transaction_endpoint(): void
    {
        // 1. Attempting charge_status = 'Paid' on InpatientTransactionController::store is rejected
        $resPaid = $this->actingAs($this->pharmacist)->post(route('pharmacy.transactions.inpatient.store'), [
            'patient_id'      => $this->admittedPatient->id,
            'charge_status'   => 'Paid',
            'idempotency_key' => (string) Str::uuid(),
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 4],
            ],
        ]);
        $resPaid->assertSessionHasErrors('charge_status');

        // 2. Urgent inpatient medication order for prescription-classified antibiotic (MED-002 Amoxicillin) succeeds without an electronic prescription
        $urgentKey = (string) Str::uuid();
        $resNoRx = $this->actingAs($this->pharmacist)->post(route('pharmacy.transactions.inpatient.store'), [
            'patient_id'      => $this->admittedPatient->id,
            'charge_status'   => 'Pending Charge',
            'idempotency_key' => $urgentKey,
            'items'           => [
                ['medicine_code' => 'MED-002', 'medication_name' => 'Amoxicillin 500mg Capsule', 'quantity' => 4],
            ],
        ]);
        $resNoRx->assertSessionHasNoErrors();
        $urgentTxn = PharmacyPosTransaction::where('idempotency_key', $urgentKey)->firstOrFail();
        $this->assertNull($urgentTxn->prescription_id);
        $this->assertEquals('Inpatient', $urgentTxn->patient_type);
        $this->assertEquals('Pending Charge', $urgentTxn->charge_status);
    }

    // =========================================================================
    // 4. VOIDED FORWARDING CANNOT BE RETRIED (F-05)
    // =========================================================================

    public function test_04_voided_inpatient_transaction_cancels_forwarding_and_blocks_retry(): void
    {
        $key = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'    => 'Inpatient',
            'patient_id'      => $this->admittedPatient->id,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 4],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $fwd = PharmacyBillingForwarding::where('pharmacy_pos_transaction_id', $txn->id)->firstOrFail();
        $this->assertEquals(PharmacyBillingForwarding::STATUS_PENDING, $fwd->status);

        // Void the POS transaction
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.pos.void-refund', $txn), [
            'action'      => 'Voided',
            'void_reason' => 'Medication order discontinued before ward delivery.',
        ]);

        $fwd->refresh();
        $this->assertEquals(PharmacyBillingForwarding::STATUS_CANCELLED, $fwd->status);
        $this->assertEquals($this->pharmacist->id, $fwd->cancelled_by);
        $this->assertNotNull($fwd->cancelled_at);
        $this->assertFalse($fwd->canRetry());

        // Attempting to retry a cancelled forwarding record is rejected
        $retryRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.billing.retry', $fwd));
        $retryRes->assertSessionHasErrors('status');
        $this->assertEquals(PharmacyBillingForwarding::STATUS_CANCELLED, $fwd->fresh()->status);
    }

    // =========================================================================
    // 5. FORWARDED CHARGE REQUIRES REVERSAL WORKFLOW IF CANCELLED (F-05)
    // =========================================================================

    public function test_05_successfully_forwarded_charge_preserves_external_ref_and_triggers_reversal_on_cancel(): void
    {
        InpatientBillingForwardingService::simulateGatewaySuccess('HBIL-ACC-2026-5001');

        $key = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'    => 'Inpatient',
            'patient_id'      => $this->admittedPatient->id,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $fwd = PharmacyBillingForwarding::where('pharmacy_pos_transaction_id', $txn->id)->firstOrFail();
        $this->assertEquals(PharmacyBillingForwarding::STATUS_FORWARDED, $fwd->status);
        $this->assertEquals('HBIL-ACC-2026-5001', $fwd->external_billing_reference);

        // Void the transaction after external billing has already accepted it
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.pos.void-refund', $txn), [
            'action'      => 'Voided',
            'void_reason' => 'Post-posting credit adjustment required.',
        ]);

        $fwd->refresh();
        // External billing reference is preserved (not erased), and status transitions to Reversal Pending
        $this->assertEquals('HBIL-ACC-2026-5001', $fwd->external_billing_reference);
        $this->assertEquals(PharmacyBillingForwarding::STATUS_REVERSAL_PENDING, $fwd->status);
        $this->assertFalse($fwd->canRetry());

        InpatientBillingForwardingService::resetGateway();
    }

    // =========================================================================
    // 6. POS AND CLINICAL DISPENSING SHARE PRESCRIPTION QUANTITIES (F-06)
    // =========================================================================

    public function test_06_pos_and_clinical_dispensing_share_prescription_quantities_without_overdispensing(): void
    {
        // Prescription for 10 tablets of Paracetamol
        $rx = $this->createVerifiedPrescription($this->admittedPatient, 'Paracetamol 500mg Tablet', 10);
        $rxItem = $rx->items->first();

        // 1. Dispense 4 tablets via POS
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'    => 'Inpatient',
            'patient_id'      => $this->admittedPatient->id,
            'prescription_id' => $rx->id,
            'idempotency_key' => (string) Str::uuid(),
            'items'           => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 4,
                    'prescription_item_id' => $rxItem->id,
                ],
            ],
        ]);

        // Shared ledger reflects 4 consumed and 6 remaining across both POS and Clinical Dispensing
        $this->assertEquals(4, $rxItem->fresh()->dispensed_quantity);
        $this->assertEquals(6, $rxItem->fresh()->remaining_quantity);

        // 2. Attempting to clinically dispense 7 tablets (exceeding remaining 6) in DispensingController is rejected
        $overDispenseRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.dispensing.store'), [
            'prescription_id' => $rx->id,
            'items'           => [
                [
                    'prescription_item_id' => $rxItem->id,
                    'quantity_dispensed'   => 7,
                ],
            ],
        ]);
        $overDispenseRes->assertSessionHas('error');
        $this->assertEquals(0, DispensingRecord::where('prescription_item_id', $rxItem->id)->count());

        // 3. Clinically dispensing 4 tablets succeeds (total consumed = 4 POS + 4 Clinical = 8, remaining = 2)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.dispensing.store'), [
            'prescription_id' => $rx->id,
            'items'           => [
                [
                    'prescription_item_id' => $rxItem->id,
                    'quantity_dispensed'   => 4,
                ],
            ],
        ]);
        $this->assertEquals(8, $rxItem->fresh()->dispensed_quantity);
        $this->assertEquals(2, $rxItem->fresh()->remaining_quantity);

        // 4. Attempting to dispense 3 more tablets in POS (exceeding remaining 2) is rejected
        $overPosRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'    => 'Inpatient',
            'patient_id'      => $this->admittedPatient->id,
            'prescription_id' => $rx->id,
            'idempotency_key' => (string) Str::uuid(),
            'items'           => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 3,
                    'prescription_item_id' => $rxItem->id,
                ],
            ],
        ]);
        $overPosRes->assertSessionHasErrors('items');
    }

    // =========================================================================
    // 7. DUPLICATE PRESCRIPTION CART LINES CANNOT EXCEED AUTHORIZATION (F-06)
    // =========================================================================

    public function test_07_duplicate_prescription_cart_lines_in_single_request_cannot_exceed_authorization(): void
    {
        $rx = $this->createVerifiedPrescription($this->admittedPatient, 'Paracetamol 500mg Tablet', 10);
        $rxItem = $rx->items->first();

        // Two cart lines in the same request each asking for 6 tablets (6 + 6 = 12 > 10 authorized)
        $key = (string) Str::uuid();
        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'    => 'Inpatient',
            'patient_id'      => $this->admittedPatient->id,
            'prescription_id' => $rx->id,
            'idempotency_key' => $key,
            'items'           => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 6,
                    'prescription_item_id' => $rxItem->id,
                ],
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 6,
                    'prescription_item_id' => $rxItem->id,
                ],
            ],
        ]);

        $res->assertSessionHasErrors('items');
        $this->assertNull(PharmacyPosTransaction::where('idempotency_key', $key)->first());
    }

    // =========================================================================
    // 8. PERSISTENT BATCH FEFO & ATOMIC STOCK LOCKING PREVENTS OVERSELLING (F-01, F-02)
    // =========================================================================

    public function test_08_persistent_inventory_batches_fefo_and_atomic_locking_prevent_overselling(): void
    {
        /** @var DatabaseMedicationStockProvider $stockProvider */
        $stockProvider = app(DatabaseMedicationStockProvider::class);

        $product = PharmacyProduct::where('sku', 'MED-005')->firstOrFail(); // Cefuroxime, 8 tablets in initial batch
        $batch = PharmacyInventoryBatch::where('pharmacy_product_id', $product->id)->firstOrFail();
        $initialOnHand = (int) $batch->quantity_on_hand;
        $this->assertGreaterThanOrEqual(8, $initialOnHand);

        // Deduct 5 units atomically via lockAndDeductStock
        $res1 = $stockProvider->lockAndDeductStock(
            codeOrName: 'MED-005',
            quantityToDeduct: 5,
            movementType: PharmacyStockMovement::TYPE_POS_DISPENSING,
            referenceType: PharmacyPosTransaction::class,
            referenceId: 1,
            referenceNo: 'POS-LOCK-TEST-01',
            performedBy: $this->pharmacist->id,
            reason: 'First atomic batch deduction'
        );

        $this->assertEquals($initialOnHand - 5, $res1['available_after']);
        $this->assertEquals($initialOnHand - 5, (int) $batch->fresh()->quantity_on_hand);
        $this->assertTrue(PharmacyStockMovement::where('reference_no', 'POS-LOCK-TEST-01')->exists());

        // Second attempt requesting more than the remaining batch stock (e.g. $initialOnHand) throws ValidationException
        $this->expectException(ValidationException::class);
        $stockProvider->lockAndDeductStock(
            codeOrName: 'MED-005',
            quantityToDeduct: $initialOnHand,
            movementType: PharmacyStockMovement::TYPE_POS_DISPENSING,
            referenceType: PharmacyPosTransaction::class,
            referenceId: 2,
            referenceNo: 'POS-LOCK-TEST-02',
            performedBy: $this->pharmacist->id,
            reason: 'Second atomic batch deduction exceeding remaining stock'
        );
    }

    // =========================================================================
    // 9. UNRELATED ROLES CANNOT ACCESS DISPENSING RECORDS (F-07)
    // =========================================================================

    public function test_09_unrelated_roles_and_unrelated_doctors_cannot_access_dispensing_records(): void
    {
        $rx = $this->createVerifiedPrescription($this->admittedPatient, 'Paracetamol 500mg Tablet', 4);
        $disp = DispensingRecord::create([
            'prescription_item_id' => $rx->items->first()->id,
            'pharmacist_id'        => $this->pharmacist->id,
            'quantity_dispensed'   => 4,
            'lot_number'           => 'PARA-2026-001',
            'expiry_date'          => '2027-12-31',
            'dispensed_at'         => now(),
        ]);

        // Rad-Tech and Patient roles are blocked (403) from index and show
        $this->actingAs($this->radTech)->get(route('pharmacy.dispensing.index'))->assertStatus(403);
        $this->actingAs($this->radTech)->get(route('pharmacy.dispensing.show', $disp))->assertStatus(403);
        $this->actingAs($this->patientUser)->get(route('pharmacy.dispensing.index'))->assertStatus(403);
        $this->actingAs($this->patientUser)->get(route('pharmacy.dispensing.show', $disp))->assertStatus(403);

        // Doctor B (unrelated to admittedPatient / rx) is blocked (403) from viewing Doctor A's patient's dispensing record
        $this->actingAs($this->doctorB)->get(route('pharmacy.dispensing.show', $disp))->assertStatus(403);

        // Doctor A (prescribing doctor) and Pharmacist CAN view
        $this->actingAs($this->doctorA)->get(route('pharmacy.dispensing.show', $disp))->assertStatus(200);
        $this->actingAs($this->pharmacist)->get(route('pharmacy.dispensing.show', $disp))->assertStatus(200);
    }

    // =========================================================================
    // 10. READ-ONLY USERS CANNOT RETRY BILLING (F-08)
    // =========================================================================

    public function test_10_read_only_billing_viewer_cannot_retry_billing_forwarding(): void
    {
        $key = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'    => 'Inpatient',
            'patient_id'      => $this->admittedPatient->id,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 2],
            ],
        ]);
        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $fwd = PharmacyBillingForwarding::where('pharmacy_pos_transaction_id', $txn->id)->firstOrFail();

        // Detach write permission `pms.billing.forward` from the pharmacist role, keeping read-only `pms.sales.view` and `pms.billing.view`
        $pharmacistRole = Role::where('slug', 'pharmacist')->firstOrFail();
        $forwardPerm    = Permission::where('slug', 'pms.billing.forward')->firstOrFail();
        $pharmacistRole->permissions()->detach($forwardPerm->id);

        // Can view index and show with read-only permissions
        $this->actingAs($this->pharmacist)->get(route('pharmacy.billing.index'))->assertStatus(200);
        $this->actingAs($this->pharmacist)->get(route('pharmacy.billing.show', $fwd))->assertStatus(200);

        // Cannot retry billing forwarding without `pms.billing.forward` (403 Forbidden)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.billing.retry', $fwd))->assertStatus(403);
    }

    // =========================================================================
    // 11. READ-ONLY USERS CANNOT CREATE OR FULFILL ORDERS (F-08)
    // =========================================================================

    public function test_11_read_only_inventory_viewer_cannot_create_or_fulfill_orders(): void
    {
        // Create an order as an authorized pharmacist first
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => 'Central Supply & Inventory Subsystem',
            'reason'                => 'Test RBAC separation',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                ['medicine_code' => 'MED-001', 'product_name' => 'Paracetamol 500mg Tablet', 'quantity_requested' => 25],
            ],
        ]);
        $order = PharmacyOrderRequest::latest('id')->firstOrFail();

        // Detach order write permissions from pharmacist role, keeping read-only `pms.inventory.view` and `pms.orders.view`
        $pharmacistRole = Role::where('slug', 'pharmacist')->firstOrFail();
        $writePermIds   = Permission::whereIn('slug', [
            'pms.orders.manage',
            'pms.orders.create',
            'pms.orders.submit',
            'pms.orders.approve',
            'pms.orders.fulfill',
            'pms.orders.cancel',
        ])->pluck('id')->all();
        $pharmacistRole->permissions()->detach($writePermIds);

        // Can view orders list and details with read-only permissions
        $this->actingAs($this->pharmacist)->get(route('pharmacy.orders.index'))->assertStatus(200);
        $this->actingAs($this->pharmacist)->get(route('pharmacy.orders.show', $order))->assertStatus(200);

        // Cannot create an order (403)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => 'Central Supply & Inventory Subsystem',
            'reason'                => 'Unauthorized create attempt',
            'items'                 => [
                ['medicine_code' => 'MED-001', 'product_name' => 'Paracetamol 500mg Tablet', 'quantity_requested' => 10],
            ],
        ])->assertStatus(403);

        // Cannot update order status / fulfill (403)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.status', $order), [
            'status' => PharmacyOrderRequest::STATUS_FULFILLED,
        ])->assertStatus(403);
    }

    // =========================================================================
    // 12. INVALID ORDER STATE TRANSITIONS ARE REJECTED (F-09)
    // =========================================================================

    public function test_12_invalid_order_state_transitions_are_rejected(): void
    {
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => 'Central Supply & Inventory Subsystem',
            'reason'                => 'State machine test order',
            'status'                => PharmacyOrderRequest::STATUS_DRAFT,
            'items'                 => [
                ['medicine_code' => 'MED-001', 'product_name' => 'Paracetamol 500mg Tablet', 'quantity_requested' => 40],
            ],
        ]);
        $order = PharmacyOrderRequest::latest('id')->firstOrFail();

        // 1. Draft -> Fulfilled directly is rejected
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.status', $order), [
            'status' => PharmacyOrderRequest::STATUS_FULFILLED,
        ])->assertSessionHasErrors('status');
        $this->assertEquals(PharmacyOrderRequest::STATUS_DRAFT, $order->fresh()->status);

        // 2. Cancel the Draft order -> Cancelled is terminal (cannot transition to Approved or Submitted)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.status', $order), [
            'status'              => PharmacyOrderRequest::STATUS_CANCELLED,
            'cancellation_reason' => 'No longer needed.',
        ]);
        $this->assertEquals(PharmacyOrderRequest::STATUS_CANCELLED, $order->fresh()->status);

        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.status', $order), [
            'status' => PharmacyOrderRequest::STATUS_APPROVED,
        ])->assertSessionHasErrors('status');
        $this->assertEquals(PharmacyOrderRequest::STATUS_CANCELLED, $order->fresh()->status);
    }

    // =========================================================================
    // 13. SENIOR CITIZEN AGE DERIVED FROM REGISTERED PATIENT DOB (F-10)
    // =========================================================================

    public function test_13_senior_citizen_age_is_derived_from_registered_patient_dob_and_rejects_under_60(): void
    {
        $youngPatient = Patient::create([
            'patient_no'       => 'PAT-YNG-' . rand(10000, 99999),
            'first_name'       => 'Kevin',
            'last_name'        => 'Tan',
            'date_of_birth'    => now()->subYears(32)->toDateString(), // 32 years old (< 60)
            'gender'           => 'Male',
            'patient_type'     => 'Outpatient',
            'admission_status' => 'NONE',
        ]);

        // Even if the browser submits a spoofed patient_age = 68, the server derives age (32) from youngPatient->date_of_birth and rejects it!
        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'       => 'Outpatient',
            'patient_id'         => $youngPatient->id,
            'patient_age'        => 68,
            'discount_type'      => 'senior_citizen',
            'discount_reference' => 'OSCA-SPOOF-999',
            'payment_method'     => 'Cash',
            'amount_tendered'    => 200.00,
            'idempotency_key'    => (string) Str::uuid(),
            'items'              => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ]);

        $res->assertSessionHasErrors('discount_type');
    }

    // =========================================================================
    // 14. CUSTOM DISCOUNTS CANNOT BYPASS AUTHORIZATION (F-10)
    // =========================================================================

    public function test_14_custom_discounts_cannot_bypass_authorization_for_ordinary_pharmacist(): void
    {
        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'         => 'Outpatient',
            'customer_name'        => 'Walk-In Buyer',
            'discount_type'        => 'custom_percentage',
            'custom_discount_rate' => 50,
            'discount_reference'   => 'SELF-OVERRIDE-50',
            'payment_method'       => 'Cash',
            'amount_tendered'      => 200.00,
            'idempotency_key'      => (string) Str::uuid(),
            'items'                => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ]);

        $res->assertSessionHasErrors('discount_type');
    }

    // =========================================================================
    // 15. STOCK MOVEMENTS ARE NOT DUPLICATED IN INVENTORY FEED (F-11)
    // =========================================================================

    public function test_15_pos_stock_movements_are_not_duplicated_in_inventory_items_feed(): void
    {
        $key = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'    => 'Outpatient',
            'customer_name'   => 'Feed Deduplication Buyer',
            'payment_method'  => 'Cash',
            'amount_tendered' => 100.00,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 3],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();

        $res = $this->actingAs($this->pharmacist)->get(route('pharmacy.inventory.items'));
        $res->assertStatus(200);

        /** @var \Illuminate\Support\Collection $movements */
        $movements = $res->viewData('movements');
        $matchingTxnMovements = $movements->filter(function (array $m) use ($txn) {
            return $m['reference'] === $txn->transaction_no
                || str_contains((string) $m['type'], 'POS Dispensing / Sale');
        });

        // Appears exactly once in the Recent Stock Movements collection
        $this->assertEquals(1, $matchingTxnMovements->where('reference', $txn->transaction_no)->count());
        $this->assertEquals(0, $movements->where('type', 'POS Dispensing / Sale')->count());
    }

    // =========================================================================
    // 16. FOREIGN KEYS PREVENT INVALID REFERENCES (F-12)
    // =========================================================================

    public function test_16_database_foreign_keys_prevent_invalid_references(): void
    {
        $this->expectException(QueryException::class);

        // Attempting to insert a PatientAdmission referencing a non-existent patient_id (999999999) is blocked by MySQL FK constraint
        PatientAdmission::create([
            'patient_id'   => 999999999,
            'admission_no' => 'ADM-INVALID-FK-001',
            'status'       => PatientAdmission::STATUS_ADMITTED,
            'admitted_at'  => now(),
        ]);
    }

    // =========================================================================
    // 17. PRICE SOURCE IS CONSISTENT ACROSS POS AND INPATIENT ENDPOINTS (Low)
    // =========================================================================

    public function test_17_price_source_is_consistent_across_pos_and_secondary_inpatient_endpoints(): void
    {
        $product = PharmacyProduct::where('sku', 'MED-001')->firstOrFail();

        // Adjust active selling price of MED-001 to ₱13.25 via ProductPricingController
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pricing.adjust', $product), [
            'new_selling_price' => 13.25,
            'adjustment_type'   => 'Price Increase',
            'adjustment_reason' => 'Unified price source verification',
        ]);

        $inpKey = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.transactions.inpatient.store'), [
            'patient_id'      => $this->admittedPatient->id,
            'charge_status'   => 'Pending Charge',
            'idempotency_key' => $inpKey,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 2],
            ],
        ]);

        $inpTxn = PharmacyPosTransaction::where('idempotency_key', $inpKey)->firstOrFail();
        $this->assertEquals(13.25, (float) $inpTxn->items->first()->unit_price);
        $this->assertEquals(26.50, (float) $inpTxn->grand_total);
    }

    // =========================================================================
    // 18. PDF PAGINATION INCLUDES ALL ITEMS ACROSS MULTIPLE PAGES (F-13)
    // =========================================================================

    public function test_18_pdf_pagination_includes_all_items_across_multiple_pages(): void
    {
        $itemsPayload = [];
        for ($i = 1; $i <= 45; $i++) {
            $itemsPayload[] = [
                'medicine_code'      => 'SUP-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'product_name'       => "Paginated Pharmacy Supply Item #{$i}",
                'quantity_requested' => $i * 2,
                'unit'               => 'box',
            ];
        }

        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => 'Central Supply & Inventory Subsystem',
            'reason'                => 'Large 45-item multi-page PDF pagination verification',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => $itemsPayload,
        ]);

        $order = PharmacyOrderRequest::latest('id')->firstOrFail();
        $this->assertEquals(45, $order->items()->count());

        $pdfRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.orders.pdf', $order));
        $pdfRes->assertStatus(200);

        $pdfContent = $pdfRes->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfContent);

        // 45 items at 20 items/page = 3 pages
        $this->assertStringContainsString('/Count 3', $pdfContent);
        $this->assertStringContainsString('Page 1 of 3', $pdfContent);
        $this->assertStringContainsString('Page 2 of 3', $pdfContent);
        $this->assertStringContainsString('Page 3 of 3', $pdfContent);

        // Verify first item, middle item (25), and final item (45) are all present in the generated PDF
        $this->assertStringContainsString('Paginated Pharmacy Supply Item #1', $pdfContent);
        $this->assertStringContainsString('Paginated Pharmacy Supply Item #25', $pdfContent);
        $this->assertStringContainsString('Paginated Pharmacy Supply Item #45', $pdfContent);
        $this->assertStringContainsString('Total Requested Items: 45', $pdfContent);
    }

    // =========================================================================
    // 19. REDESIGNED POS WORKSPACE UI/UX VERIFICATION
    // =========================================================================

    public function test_19_pos_redesigned_ui_renders_all_required_sections_categories_cards_and_controls(): void
    {
        $res = $this->actingAs($this->pharmacist)->get(route('pharmacy.pos.index'));
        $res->assertStatus(200);

        // 1. Pharmacy Header elements
        $res->assertSee('Point of Sale');
        $res->assertDontSee('Main Store | POS #1 (DTCS-PHARM-MAIN)');
        $res->assertDontSee('Shift Active');
        $res->assertDontSee('POS-TERM-01');
        $res->assertSee($this->pharmacist->name);
        $res->assertSee('Prescriptions');
        $res->assertDontSee('Dispensing Queue');

        // 2. All 8 Medicine Categories
        foreach ([
            'All Items',
            'Default',
            'Best Seller',
            'Others / Special',
            'Vitamins & Supplements',
            'Gastro / Stomach',
            'Allergy',
            'Cough & Cold',
        ] as $category) {
            $res->assertSee($category);
        }

        // 3. Medicine Catalog Cards (Name, Generic, Strength, Dosage Form, Rx Required, Stock Badges)
        $res->assertSee('Paracetamol 500mg Tablet');
        $res->assertSee('Cefuroxime 500mg Tablet');
        $res->assertSee('Rx Required');
        $res->assertSee('Available');

        // 4. Order Summary, Quick Actions, Financial Breakdown & Modals
        $res->assertSee('Order Summary');
        $res->assertSee('Outpatient');
        $res->assertSee('Inpatient');
        $res->assertSee('Subtotal');
        $res->assertSee('VAT');
        $res->assertSee('Discount');
        $res->assertSee('Total Amount Payable');
        $res->assertSee('Proceed to Payment');
        $res->assertSee('discountModal');
        $res->assertSee('patientTypeModal');
        $res->assertSee('recentReceiptsModal');
        $res->assertSee('clearCartModal');
        $res->assertSee('paymentModal');
    }
}
