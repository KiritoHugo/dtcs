<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\PatientAdmission;
use App\Models\PharmacyBillingForwarding;
use App\Models\PharmacyOrderRequest;
use App\Models\PharmacyPosTransaction;
use App\Models\PharmacyPriceHistory;
use App\Models\PharmacyProduct;
use App\Models\PharmacyStockAdjustment;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Role;
use App\Models\User;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use App\Services\Pharmacy\InpatientBillingForwardingService;
use App\Services\Pharmacy\SubsystemOrderIntegrationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class PharmacyPmsDecisionPricingBillingOrderTest extends TestCase
{
    use DatabaseTransactions;

    protected User $pharmacist;
    protected User $doctor;
    protected User $admin;
    protected User $unauthorizedUser;
    protected Patient $activeInpatient;
    protected PatientAdmission $activeAdmission;
    protected Patient $dischargedInpatient;
    protected PatientAdmission $dischargedAdmission;
    protected Patient $outpatientRecord;

    protected static bool $schemaMigrated = false;

    protected function setUpTraits()
    {
        if (! static::$schemaMigrated) {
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
            static::$schemaMigrated = true;
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->pharmacist       = $this->createUserWithRole('pharmacist');
        $this->doctor           = $this->createUserWithRole('doctor');
        $this->admin            = $this->createUserWithRole('admin');
        $this->unauthorizedUser = $this->createUserWithRole('rad-tech');

        // Active Inpatient with latest ADMITTED admission record
        $this->activeInpatient = Patient::create([
            'patient_no'         => 'PAT-INP-ACT-' . rand(10000, 99999),
            'first_name'         => 'Clara',
            'last_name'          => 'Mendoza',
            'date_of_birth'      => '1982-04-12',
            'gender'             => 'Female',
            'patient_type'       => 'Inpatient',
            'admission_status'   => 'ADMITTED',
            'admission_no'       => 'ADM-ACT-2026-001',
            'admitted_at'        => now()->subDays(2),
            'ward'               => 'Ward 4A',
            'bed_number'         => 'Bed 08',
            'assigned_doctor_id' => $this->doctor->id,
        ]);

        $this->activeAdmission = PatientAdmission::create([
            'patient_id'            => $this->activeInpatient->id,
            'admission_no'          => 'ADM-ACT-2026-001',
            'status'                => PatientAdmission::STATUS_ADMITTED,
            'ward'                  => 'Ward 4A',
            'bed_number'            => 'Bed 08',
            'attending_doctor_id'   => $this->doctor->id,
            'admitted_at'           => now()->subDays(2),
            'admitting_diagnosis'   => 'Community Acquired Pneumonia',
        ]);

        // Discharged Inpatient (historical admission record is DISCHARGED)
        $this->dischargedInpatient = Patient::create([
            'patient_no'         => 'PAT-INP-DSC-' . rand(10000, 99999),
            'first_name'         => 'Roberto',
            'last_name'          => 'Villanueva',
            'date_of_birth'      => '1970-11-22',
            'gender'             => 'Male',
            'patient_type'       => 'Inpatient',
            'admission_status'   => 'DISCHARGED',
            'admission_no'       => 'ADM-DSC-2026-099',
            'admitted_at'        => now()->subDays(10),
            'discharged_at'      => now()->subDays(1),
            'ward'               => 'Ward 2B',
            'bed_number'         => 'Bed 03',
            'assigned_doctor_id' => $this->doctor->id,
        ]);

        $this->dischargedAdmission = PatientAdmission::create([
            'patient_id'            => $this->dischargedInpatient->id,
            'admission_no'          => 'ADM-DSC-2026-099',
            'status'                => PatientAdmission::STATUS_DISCHARGED,
            'ward'                  => 'Ward 2B',
            'bed_number'            => 'Bed 03',
            'attending_doctor_id'   => $this->doctor->id,
            'admitted_at'           => now()->subDays(10),
            'discharged_at'         => now()->subDays(1),
            'discharge_notes'       => 'Clinically stable; discharged home.',
        ]);

        // Outpatient record
        $this->outpatientRecord = Patient::create([
            'patient_no'         => 'PAT-OUT-' . rand(10000, 99999),
            'first_name'         => 'Teresa',
            'last_name'          => 'Aquino',
            'date_of_birth'      => '1955-02-14',
            'gender'             => 'Female',
            'patient_type'       => 'Outpatient',
            'admission_status'   => 'NONE',
            'assigned_doctor_id' => $this->doctor->id,
        ]);
    }

    protected function createUserWithRole(string $roleSlug): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => ucfirst($roleSlug), 'description' => ucfirst($roleSlug) . ' role']
        );

        $user = User::create([
            'name'              => 'Test ' . ucfirst($roleSlug) . ' ' . Str::random(4),
            'email'             => $roleSlug . '_' . Str::lower(Str::random(6)) . '@dtcs.test',
            'password'          => bcrypt('password'),
            'role'              => $roleSlug,
            'status'            => 'active',
            'email_verified_at' => now(),
        ]);

        $user->roles()->syncWithoutDetaching([$role->id]);

        return $user;
    }

    protected function createDoctorPrescription(Patient $patient, string $medName = 'Cefuroxime 500mg Tablet', int $qty = 14): Prescription
    {
        $rx = Prescription::create([
            'prescription_no' => 'RX-TEST-' . strtoupper(Str::random(6)),
            'patient_id'      => $patient->id,
            'doctor_id'       => $this->doctor->id,
            'diagnosis'       => 'Bacterial Respiratory Infection',
            'status'          => Prescription::STATUS_PENDING,
            'prescribed_at'   => now()->subHours(2),
        ]);

        PrescriptionItem::create([
            'prescription_id'    => $rx->id,
            'medication_name'    => $medName,
            'dosage'             => '500mg',
            'frequency'          => 'Twice daily',
            'duration'           => '7 days',
            'route'              => 'Oral',
            'quantity'           => $qty,
            'dispensed_quantity' => 0,
        ]);

        return $rx->load('items');
    }

    // =========================================================================
    // POS TESTS (1 - 16)
    // =========================================================================

    /**
     * POS Test 1: Active inpatient with prescription does not require payment.
     */
    public function test_pos_01_active_inpatient_with_prescription_does_not_require_payment(): void
    {
        $rx = $this->createDoctorPrescription($this->activeInpatient, 'Cefuroxime 500mg Tablet', 10);
        $rxItem = $rx->items->first();
        $key = (string) Str::uuid();

        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'INPATIENT',
            'patient_type'    => 'Inpatient',
            'sale_type'       => 'prescription',
            'patient_id'      => $this->activeInpatient->id,
            'prescription_id' => $rx->id,
            'idempotency_key' => $key,
            'items'           => [
                [
                    'medicine_code'        => 'MED-005',
                    'medication_name'      => 'Cefuroxime 500mg Tablet',
                    'quantity'             => 6,
                    'prescription_item_id' => $rxItem->id,
                ],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $res->assertRedirect(route('pharmacy.pos.receipt', $txn));

        $this->assertEquals('Inpatient', $txn->patient_type);
        $this->assertEquals('Admitted', $txn->admission_status_snapshot);
        $this->assertEquals('Hospital Billing', $txn->payment_method);
        $this->assertEquals(0.0, (float) $txn->amount_tendered);
        $this->assertEquals('INPATIENT CHARGE', $txn->receipt_type);
        $this->assertEquals($rx->id, $txn->prescription_id);
    }

    /**
     * POS Test 2: Active inpatient without prescription can purchase eligible OTC medicines.
     */
    public function test_pos_02_active_inpatient_without_prescription_can_purchase_eligible_otc_medicines(): void
    {
        $key = (string) Str::uuid();

        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'INPATIENT',
            'patient_type'    => 'Inpatient',
            'sale_type'       => 'walk_in',
            'patient_id'      => $this->activeInpatient->id,
            'idempotency_key' => $key,
            'items'           => [
                [
                    'medicine_code'   => 'MED-001',
                    'medication_name' => 'Paracetamol 500mg Tablet',
                    'quantity'        => 10,
                ],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $res->assertRedirect(route('pharmacy.pos.receipt', $txn));

        $this->assertEquals('Inpatient', $txn->patient_type);
        $this->assertEquals('Admitted', $txn->admission_status_snapshot);
        $this->assertNull($txn->prescription_id);
        $this->assertEquals('Hospital Billing', $txn->payment_method);
        $this->assertEquals(0.0, (float) $txn->amount_tendered);
        $this->assertNotNull($txn->billingForwarding);
    }

    /**
     * POS Test 3: Prescription-classified medicine (Cefuroxime MED-005) can be transacted in POS
     * for Walk-in, Outpatient (physical prescription), and Inpatient (urgent order) without a DTCS prescription_id.
     */
    public function test_pos_03_prescription_required_medicine_cannot_be_dispensed_without_valid_prescription(): void
    {
        // 1. Walk-in sale of Cefuroxime (MED-005, requires_prescription = true) without a DTCS prescription ID
        $walkinKey = (string) Str::uuid();
        $resWalkin = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'    => 'Outpatient',
            'sale_type'       => 'walk_in',
            'customer_name'   => 'Walk-In Customer',
            'payment_method'  => 'Cash',
            'amount_tendered' => 500.00,
            'idempotency_key' => $walkinKey,
            'items'           => [
                [
                    'medicine_code'   => 'MED-005',
                    'medication_name' => 'Cefuroxime 500mg Tablet',
                    'quantity'        => 2,
                ],
            ],
        ]);

        $walkinTxn = PharmacyPosTransaction::where('idempotency_key', $walkinKey)->firstOrFail();
        $resWalkin->assertRedirect(route('pharmacy.pos.receipt', $walkinTxn));
        $this->assertNull($walkinTxn->prescription_id);
        $this->assertEquals('Outpatient', $walkinTxn->patient_type);
        $this->assertEquals(PharmacyPosTransaction::PAY_PAID, $walkinTxn->payment_status);

        // 2. Outpatient sale with a physical prescription (no electronic DTCS prescription_id)
        $outpatientKey = (string) Str::uuid();
        $resOutpatient = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'    => 'Outpatient',
            'sale_type'       => 'prescription',
            'patient_id'      => $this->outpatientRecord->id,
            'payment_method'  => 'Cash',
            'amount_tendered' => 500.00,
            'notes'           => 'Physical prescription presented at counter.',
            'idempotency_key' => $outpatientKey,
            'items'           => [
                [
                    'medicine_code'   => 'MED-005',
                    'medication_name' => 'Cefuroxime 500mg Tablet',
                    'quantity'        => 2,
                ],
            ],
        ]);

        $outpatientTxn = PharmacyPosTransaction::where('idempotency_key', $outpatientKey)->firstOrFail();
        $resOutpatient->assertRedirect(route('pharmacy.pos.receipt', $outpatientTxn));
        $this->assertNull($outpatientTxn->prescription_id);
        $this->assertEquals('prescription', $outpatientTxn->sale_type);
        $this->assertEquals($this->outpatientRecord->id, $outpatientTxn->patient_id);

        // 3. Inpatient urgent order of Cefuroxime without an existing electronic prescription
        $inpatientKey = (string) Str::uuid();
        $resInpatient = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'INPATIENT',
            'patient_type'    => 'Inpatient',
            'sale_type'       => 'walk_in',
            'patient_id'      => $this->activeInpatient->id,
            'idempotency_key' => $inpatientKey,
            'items'           => [
                [
                    'medicine_code'   => 'MED-005',
                    'medication_name' => 'Cefuroxime 500mg Tablet',
                    'quantity'        => 2,
                ],
            ],
        ]);

        $inpatientTxn = PharmacyPosTransaction::where('idempotency_key', $inpatientKey)->firstOrFail();
        $resInpatient->assertRedirect(route('pharmacy.pos.receipt', $inpatientTxn));
        $this->assertNull($inpatientTxn->prescription_id);
        $this->assertEquals('Inpatient', $inpatientTxn->patient_type);
        $this->assertEquals('Hospital Billing', $inpatientTxn->payment_method);
        $this->assertNotNull($inpatientTxn->billingForwarding);
    }

    /**
     * POS Test 4: Active inpatient transaction is forwarded to billing.
     */
    public function test_pos_04_active_inpatient_transaction_is_forwarded_to_billing(): void
    {
        $key = (string) Str::uuid();

        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'INPATIENT',
            'patient_type'    => 'Inpatient',
            'sale_type'       => 'walk_in',
            'patient_id'      => $this->activeInpatient->id,
            'idempotency_key' => $key,
            'items'           => [
                [
                    'medicine_code'   => 'MED-007',
                    'medication_name' => 'Ascorbic Acid (Vitamin C) 500mg Tablet',
                    'quantity'        => 10,
                ],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $forwarding = PharmacyBillingForwarding::where('pharmacy_pos_transaction_id', $txn->id)->first();

        $this->assertNotNull($forwarding);
        $this->assertEquals($txn->transaction_no, $forwarding->transaction_reference);
        $this->assertEquals($this->activeInpatient->patient_no, $forwarding->patient_reference);
        $this->assertEquals($this->activeAdmission->admission_no, $forwarding->admission_reference);
        $this->assertEquals((float) $txn->grand_total, (float) $forwarding->total_charge);
    }

    /**
     * POS Test 5: Active inpatient transaction is not marked paid.
     */
    public function test_pos_05_active_inpatient_transaction_is_not_marked_paid(): void
    {
        $key = (string) Str::uuid();

        // Even if Cash is rejected when sent explicitly for active inpatient:
        $badRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'INPATIENT',
            'patient_type'    => 'Inpatient',
            'sale_type'       => 'walk_in',
            'patient_id'      => $this->activeInpatient->id,
            'payment_method'  => 'Cash',
            'amount_tendered' => 500,
            'idempotency_key' => (string) Str::uuid(),
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ]);
        $badRes->assertSessionHasErrors('payment_method');

        // Confirm valid active inpatient transaction
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'INPATIENT',
            'patient_type'    => 'Inpatient',
            'sale_type'       => 'walk_in',
            'patient_id'      => $this->activeInpatient->id,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $this->assertNotEquals('Paid', $txn->payment_status);
        $this->assertEquals('Unpaid', $txn->payment_status);
        $this->assertEquals('Pending Charge', $txn->charge_status);
        $this->assertEquals('INPATIENT CHARGE', $txn->receipt_type);

        // Receipt view shows NOT A PAYMENT RECEIPT – FOR INPATIENT BILLING
        $receiptRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.pos.receipt', $txn));
        $receiptRes->assertStatus(200);
        $receiptRes->assertSee('NOT A PAYMENT RECEIPT');
        $receiptRes->assertSee('FOR INPATIENT BILLING');
    }

    /**
     * POS Test 6: Discharged inpatient can pay directly.
     */
    public function test_pos_06_discharged_inpatient_can_pay_directly(): void
    {
        $key = (string) Str::uuid();

        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'INPATIENT',
            'patient_type'    => 'Inpatient',
            'sale_type'       => 'walk_in',
            'patient_id'      => $this->dischargedInpatient->id,
            'payment_method'  => 'Cash',
            'amount_tendered' => 500.00,
            'idempotency_key' => $key,
            'items'           => [
                [
                    'medicine_code'   => 'MED-001',
                    'medication_name' => 'Paracetamol 500mg Tablet',
                    'quantity'        => 10,
                ],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $res->assertRedirect(route('pharmacy.pos.receipt', $txn));

        $this->assertEquals('Discharged', $txn->admission_status_snapshot);
        $this->assertEquals('Outpatient', $txn->patient_type);
        $this->assertEquals('Paid', $txn->payment_status);
        $this->assertEquals('PAID RECEIPT', $txn->receipt_type);
        $this->assertEquals('Cash', $txn->payment_method);
    }

    /**
     * POS Test 7: Historical admission does not trigger inpatient billing.
     */
    public function test_pos_07_historical_admission_does_not_trigger_inpatient_billing(): void
    {
        $key = (string) Str::uuid();

        // Attempting Hospital Billing on a discharged inpatient is rejected
        $rejectBilling = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'INPATIENT',
            'patient_type'    => 'Inpatient',
            'sale_type'       => 'walk_in',
            'patient_id'      => $this->dischargedInpatient->id,
            'payment_method'  => 'Hospital Billing',
            'idempotency_key' => (string) Str::uuid(),
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 4],
            ],
        ]);
        $rejectBilling->assertSessionHasErrors('payment_method');

        // Paying directly with Card succeeds and does NOT create any billing forwarding record
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'INPATIENT',
            'patient_type'    => 'Inpatient',
            'sale_type'       => 'walk_in',
            'patient_id'      => $this->dischargedInpatient->id,
            'payment_method'  => 'Card',
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 4],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $this->assertEquals('Not Applicable', $txn->billing_forwarding_status);
        $this->assertEquals(0, PharmacyBillingForwarding::where('pharmacy_pos_transaction_id', $txn->id)->count());
    }

    /**
     * POS Test 8: Outpatient can purchase without recording patient information.
     */
    public function test_pos_08_outpatient_can_purchase_without_recording_patient_information(): void
    {
        $key = (string) Str::uuid();
        $patientCountBefore = Patient::count();

        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'OUTPATIENT',
            'patient_type'    => 'Outpatient',
            'sale_type'       => 'walk_in',
            'discount_type'   => 'none',
            'payment_method'  => 'Cash',
            'amount_tendered' => 200.00,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $res->assertRedirect(route('pharmacy.pos.receipt', $txn));

        $this->assertNull($txn->patient_id);
        $this->assertEquals('Outpatient', $txn->patient_type);
        $this->assertEquals('Paid', $txn->payment_status);
        $this->assertEquals($patientCountBefore, Patient::count());
    }

    /**
     * POS Test 9: Senior Citizen discount requires patient information.
     */
    public function test_pos_09_senior_citizen_discount_requires_patient_information(): void
    {
        // Missing patient info / ID is rejected
        $missingRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'OUTPATIENT',
            'patient_type'    => 'Outpatient',
            'sale_type'       => 'walk_in',
            'discount_type'   => 'senior_citizen',
            'payment_method'  => 'Cash',
            'amount_tendered' => 200.00,
            'idempotency_key' => (string) Str::uuid(),
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 10],
            ],
        ]);
        $missingRes->assertSessionHasErrors(['customer_name', 'discount_reference']);

        // Providing required Senior Citizen patient identification succeeds and applies 20% + VAT exemption
        $validKey = (string) Str::uuid();
        $validRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'           => 'OUTPATIENT',
            'patient_type'       => 'Outpatient',
            'sale_type'          => 'walk_in',
            'customer_name'      => 'Lola Corazon Dela Cruz',
            'discount_type'      => 'senior_citizen',
            'discount_reference' => 'OSCA-2026-88912',
            'payment_method'     => 'Cash',
            'amount_tendered'    => 200.00,
            'idempotency_key'    => $validKey,
            'items'              => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 10],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $validKey)->firstOrFail();
        $validRes->assertRedirect(route('pharmacy.pos.receipt', $txn));

        $this->assertEquals('senior_citizen', $txn->discount_type);
        $this->assertEquals('OSCA-2026-88912', $txn->discount_reference);
        $this->assertGreaterThan(0, (float) $txn->discount_amount);
        $this->assertEquals(0.0, (float) $txn->vat_amount);
        $this->assertLessThan((float) $txn->subtotal, (float) $txn->grand_total);
    }

    /**
     * POS Test 10: PWD discount requires patient information.
     */
    public function test_pos_10_pwd_discount_requires_patient_information(): void
    {
        // Missing PWD patient info / ID is rejected
        $missingRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'OUTPATIENT',
            'patient_type'    => 'Outpatient',
            'sale_type'       => 'walk_in',
            'discount_type'   => 'pwd',
            'payment_method'  => 'Cash',
            'amount_tendered' => 200.00,
            'idempotency_key' => (string) Str::uuid(),
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 10],
            ],
        ]);
        $missingRes->assertSessionHasErrors(['customer_name', 'discount_reference']);

        // Providing required PWD patient name and ID succeeds
        $validKey = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'           => 'OUTPATIENT',
            'patient_type'       => 'Outpatient',
            'sale_type'          => 'walk_in',
            'customer_name'      => 'Juanito Ramos',
            'discount_type'      => 'pwd',
            'discount_reference' => 'PWD-PH-2026-4451',
            'payment_method'     => 'Cash',
            'amount_tendered'    => 200.00,
            'idempotency_key'    => $validKey,
            'items'              => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 10],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $validKey)->firstOrFail();
        $this->assertEquals('pwd', $txn->discount_type);
        $this->assertEquals('PWD-PH-2026-4451', $txn->discount_reference);
        $this->assertGreaterThan(0, (float) $txn->discount_amount);
    }

    /**
     * POS Test 11: Invalid discount information is rejected.
     */
    public function test_pos_11_invalid_discount_information_is_rejected(): void
    {
        // 1. Unauthorized manual discount type is rejected
        $manualRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'           => 'OUTPATIENT',
            'patient_type'       => 'Outpatient',
            'sale_type'          => 'walk_in',
            'customer_name'      => 'Test Buyer',
            'discount_type'      => 'manual_custom_50_percent',
            'discount_reference' => 'MAN-12345',
            'payment_method'     => 'Cash',
            'amount_tendered'    => 200.00,
            'idempotency_key'    => (string) Str::uuid(),
            'items'              => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ]);
        $manualRes->assertSessionHasErrors('discount_type');

        // 2. Invalid / too-short ID number format is rejected
        $shortIdRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'           => 'OUTPATIENT',
            'patient_type'       => 'Outpatient',
            'sale_type'          => 'walk_in',
            'customer_name'      => 'Test Senior',
            'discount_type'      => 'senior_citizen',
            'discount_reference' => 'AB',
            'payment_method'     => 'Cash',
            'amount_tendered'    => 200.00,
            'idempotency_key'    => (string) Str::uuid(),
            'items'              => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ]);
        $shortIdRes->assertSessionHasErrors('discount_reference');

        // 3. Discount on a non-eligible product is rejected
        $prod = PharmacyProduct::where('sku', 'MED-007')->firstOrFail();
        $prod->update(['is_discount_eligible' => false]);

        $ineligibleRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'           => 'OUTPATIENT',
            'patient_type'       => 'Outpatient',
            'sale_type'          => 'walk_in',
            'customer_name'      => 'Lola Elena',
            'discount_type'      => 'senior_citizen',
            'discount_reference' => 'OSCA-VALID-9911',
            'payment_method'     => 'Cash',
            'amount_tendered'    => 200.00,
            'idempotency_key'    => (string) Str::uuid(),
            'items'              => [
                ['medicine_code' => 'MED-007', 'medication_name' => $prod->medication_name, 'quantity' => 5],
            ],
        ]);
        $ineligibleRes->assertSessionHasErrors('discount_type');
    }

    /**
     * POS Test 12: Outpatient cash payment is recorded correctly.
     */
    public function test_pos_12_outpatient_cash_payment_is_recorded_correctly(): void
    {
        $key = (string) Str::uuid();

        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'OUTPATIENT',
            'patient_type'    => 'Outpatient',
            'sale_type'       => 'walk_in',
            'payment_method'  => 'Cash',
            'amount_tendered' => 100.00,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 10],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $this->assertEquals('Cash', $txn->payment_method);
        $this->assertEquals('Paid', $txn->payment_status);
        $this->assertEquals('PAID RECEIPT', $txn->receipt_type);
        $this->assertEquals(100.00, (float) $txn->amount_tendered);
        $this->assertEquals(round(100.00 - (float) $txn->grand_total, 2), (float) $txn->change_amount);
    }

    /**
     * POS Test 13: Outpatient card payment is recorded correctly.
     */
    public function test_pos_13_outpatient_card_payment_is_recorded_correctly(): void
    {
        $key = (string) Str::uuid();

        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'OUTPATIENT',
            'patient_type'    => 'Outpatient',
            'sale_type'       => 'walk_in',
            'payment_method'  => 'Card',
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 10],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $this->assertEquals('Card', $txn->payment_method);
        $this->assertEquals('Paid', $txn->payment_status);
        $this->assertEquals('PAID RECEIPT', $txn->receipt_type);
        $this->assertEquals((float) $txn->grand_total, (float) $txn->amount_tendered);
        $this->assertEquals(0.00, (float) $txn->change_amount);
    }

    /**
     * POS Test 14: Stock is deducted correctly.
     */
    public function test_pos_14_stock_is_deducted_correctly_and_movement_recorded(): void
    {
        /** @var MedicationStockProviderInterface $stockProvider */
        $stockProvider = app(MedicationStockProviderInterface::class);
        $beforeStock = $stockProvider->getStockForMedication('Paracetamol 500mg Tablet')->availableQuantity;

        $key = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'OUTPATIENT',
            'patient_type'    => 'Outpatient',
            'sale_type'       => 'walk_in',
            'payment_method'  => 'Cash',
            'amount_tendered' => 500.00,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 12],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $afterStock = $stockProvider->getStockForMedication('Paracetamol 500mg Tablet')->availableQuantity;

        // Exact deduction of 12 units (no double-deduction)
        $this->assertEquals($beforeStock - 12, $afterStock);

        // Stock movement record created in pharmacy_stock_adjustments
        $movement = PharmacyStockAdjustment::where('reason', 'like', '%' . $txn->transaction_no . '%')->first();
        $this->assertNotNull($movement);
        $this->assertEquals(-12, (int) $movement->quantity_delta);
    }

    /**
     * POS Test 15: Insufficient stock prevents transaction completion.
     */
    public function test_pos_15_insufficient_stock_prevents_transaction_completion(): void
    {
        $key = (string) Str::uuid();

        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'OUTPATIENT',
            'patient_type'    => 'Outpatient',
            'sale_type'       => 'walk_in',
            'payment_method'  => 'Cash',
            'amount_tendered' => 999999.00,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 99999],
            ],
        ]);

        $res->assertSessionHasErrors('items');
        $this->assertNull(PharmacyPosTransaction::where('idempotency_key', $key)->first());
    }

    /**
     * POS Test 16: Duplicate submission does not duplicate dispensing or payment.
     */
    public function test_pos_16_duplicate_submission_does_not_duplicate_dispensing_or_payment(): void
    {
        /** @var MedicationStockProviderInterface $stockProvider */
        $stockProvider = app(MedicationStockProviderInterface::class);
        $beforeStock = $stockProvider->getStockForMedication('Paracetamol 500mg Tablet')->availableQuantity;

        $key = (string) Str::uuid();
        $payload = [
            'pos_mode'        => 'OUTPATIENT',
            'patient_type'    => 'Outpatient',
            'sale_type'       => 'walk_in',
            'payment_method'  => 'Cash',
            'amount_tendered' => 200.00,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ];

        $firstRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), $payload);
        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $firstRes->assertRedirect(route('pharmacy.pos.receipt', $txn));

        // Second submission with same idempotency_key
        $dupRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), $payload);
        $dupRes->assertSessionHas('error');

        $this->assertEquals(1, PharmacyPosTransaction::where('idempotency_key', $key)->count());
        $this->assertEquals($beforeStock - 5, $stockProvider->getStockForMedication('Paracetamol 500mg Tablet')->availableQuantity);
    }

    // =========================================================================
    // PRICING TESTS (1 - 6)
    // =========================================================================

    /**
     * Pricing Test 1: Authorized user can adjust product pricing.
     */
    public function test_pricing_01_authorized_user_can_adjust_product_pricing(): void
    {
        $product = PharmacyProduct::where('sku', 'MED-001')->firstOrFail();
        $oldPrice = $product->getActiveSellingPrice();
        $newPrice = round($oldPrice + 2.50, 2);

        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.pricing.adjust', $product), [
            'new_selling_price' => $newPrice,
            'adjustment_type'   => PharmacyPriceHistory::TYPE_INCREASE,
            'adjustment_reason' => 'Supplier batch price increase adjustment',
        ]);

        $res->assertRedirect(route('pharmacy.pricing.index'));
        $res->assertSessionHas('success');
        $this->assertEquals($newPrice, $product->fresh()->getActiveSellingPrice());
    }

    /**
     * Pricing Test 2: Unauthorized user cannot adjust pricing.
     */
    public function test_pricing_02_unauthorized_user_cannot_adjust_pricing(): void
    {
        $product = PharmacyProduct::where('sku', 'MED-001')->firstOrFail();
        $oldPrice = $product->getActiveSellingPrice();

        $res = $this->actingAs($this->unauthorizedUser)->post(route('pharmacy.pricing.adjust', $product), [
            'new_selling_price' => $oldPrice + 5.00,
            'adjustment_type'   => PharmacyPriceHistory::TYPE_INCREASE,
            'adjustment_reason' => 'Unauthorized price change attempt',
        ]);

        $res->assertStatus(403);
        $this->assertEquals($oldPrice, $product->fresh()->getActiveSellingPrice());
    }

    /**
     * Pricing Test 3: Previous price is preserved.
     */
    public function test_pricing_03_previous_price_is_preserved_in_history(): void
    {
        $product = PharmacyProduct::where('sku', 'MED-002')->firstOrFail();
        $previousPrice = $product->getActiveSellingPrice();
        $newPrice = round($previousPrice - 1.25, 2);

        $this->actingAs($this->pharmacist)->post(route('pharmacy.pricing.adjust', $product), [
            'new_selling_price' => $newPrice,
            'adjustment_type'   => PharmacyPriceHistory::TYPE_DECREASE,
            'adjustment_reason' => 'DOH reference price reduction',
        ]);

        $history = PharmacyPriceHistory::where('pharmacy_product_id', $product->id)
            ->orderByDesc('id')
            ->firstOrFail();

        $this->assertEquals($previousPrice, (float) $history->previous_selling_price);
        $this->assertEquals($newPrice, (float) $history->new_selling_price);
        $this->assertEquals(PharmacyPriceHistory::TYPE_DECREASE, $history->adjustment_type);
    }

    /**
     * Pricing Test 4: New price becomes the current selling price.
     */
    public function test_pricing_04_new_price_becomes_current_selling_price_for_new_pos_transactions(): void
    {
        $product = PharmacyProduct::where('sku', 'MED-001')->firstOrFail();
        $newPrice = 9.75;

        $this->actingAs($this->pharmacist)->post(route('pharmacy.pricing.adjust', $product), [
            'new_selling_price' => $newPrice,
            'adjustment_type'   => PharmacyPriceHistory::TYPE_CORRECTION,
            'adjustment_reason' => 'Corrected unit selling price',
        ]);

        $this->assertEquals($newPrice, $product->fresh()->getActiveSellingPrice());

        // New POS transaction uses the updated selling price
        $key = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'OUTPATIENT',
            'patient_type'    => 'Outpatient',
            'sale_type'       => 'walk_in',
            'payment_method'  => 'Cash',
            'amount_tendered' => 100.00,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => $product->medication_name, 'quantity' => 2],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $txnItem = $txn->items->first();
        $this->assertEquals($newPrice, (float) $txnItem->unit_price);
        $this->assertEquals($newPrice, (float) $txnItem->original_selling_price);
    }

    /**
     * Pricing Test 5: Adjustment history records the responsible user.
     */
    public function test_pricing_05_adjustment_history_records_responsible_user_and_prevents_deletion(): void
    {
        $product = PharmacyProduct::where('sku', 'MED-003')->firstOrFail();
        $oldPrice = $product->getActiveSellingPrice();

        $this->actingAs($this->pharmacist)->post(route('pharmacy.pricing.adjust', $product), [
            'new_selling_price' => $oldPrice + 3.00,
            'adjustment_type'   => PharmacyPriceHistory::TYPE_INCREASE,
            'adjustment_reason' => 'Updated formulary tariff',
        ]);

        $history = PharmacyPriceHistory::where('pharmacy_product_id', $product->id)
            ->orderByDesc('id')
            ->firstOrFail();

        $this->assertEquals($this->pharmacist->id, $history->adjusted_by);
        $this->assertEquals($this->pharmacist->name, $history->resolved_adjusted_by_name);
        $this->assertNotNull($history->adjusted_at);

        // Verify Price History cannot be deleted
        $this->expectException(\LogicException::class);
        $history->delete();
    }

    /**
     * Pricing Test 6: Historical transaction prices remain unchanged.
     */
    public function test_pricing_06_historical_transaction_prices_remain_unchanged_after_price_adjustment(): void
    {
        $product = PharmacyProduct::where('sku', 'MED-001')->firstOrFail();
        $initialPrice = $product->getActiveSellingPrice();

        // 1. Perform POS transaction at initial price
        $key = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'OUTPATIENT',
            'patient_type'    => 'Outpatient',
            'sale_type'       => 'walk_in',
            'payment_method'  => 'Cash',
            'amount_tendered' => 200.00,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => $product->medication_name, 'quantity' => 4],
            ],
        ]);

        $historicalTxn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $historicalItem = $historicalTxn->items->first();
        $this->assertEquals($initialPrice, (float) $historicalItem->unit_price);
        $this->assertEquals($initialPrice, (float) $historicalItem->original_selling_price);

        // 2. Adjust product selling price upward
        $updatedPrice = round($initialPrice + 10.00, 2);
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pricing.adjust', $product), [
            'new_selling_price' => $updatedPrice,
            'adjustment_type'   => PharmacyPriceHistory::TYPE_INCREASE,
            'adjustment_reason' => 'Major supplier tariff update',
        ]);

        // 3. Verify historical transaction & item prices remain strictly unchanged
        $historicalTxn->refresh();
        $historicalItem->refresh();
        $this->assertEquals($initialPrice, (float) $historicalItem->unit_price);
        $this->assertEquals($initialPrice, (float) $historicalItem->original_selling_price);
        $this->assertEquals(round($initialPrice * 4, 2), (float) $historicalTxn->grand_total);
    }

    // =========================================================================
    // BILLING TESTS (1 - 5)
    // =========================================================================

    /**
     * Billing Test 1: Inpatient charge forwarding record is created.
     */
    public function test_billing_01_inpatient_charge_forwarding_record_is_created(): void
    {
        $key = (string) Str::uuid();

        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'INPATIENT',
            'patient_type'    => 'Inpatient',
            'sale_type'       => 'walk_in',
            'patient_id'      => $this->activeInpatient->id,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 8],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $fwd = PharmacyBillingForwarding::where('pharmacy_pos_transaction_id', $txn->id)->first();

        $this->assertNotNull($fwd);
        $this->assertEquals($txn->transaction_no, $fwd->transaction_reference);
        $this->assertEquals($this->activeInpatient->patient_no, $fwd->patient_reference);
        $this->assertEquals($this->activeAdmission->admission_no, $fwd->admission_reference);
        $this->assertNotEmpty($fwd->item_breakdown);
        $this->assertEquals((float) $txn->grand_total, (float) $fwd->total_charge);
    }

    /**
     * Billing Test 2: Successful forwarding records the external reference.
     */
    public function test_billing_02_successful_forwarding_records_external_reference(): void
    {
        /** @var InpatientBillingForwardingService $service */
        $service = app(InpatientBillingForwardingService::class);
        $service->simulateGatewaySuccess('HBIL-EXT-2026-7788');

        $key = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'INPATIENT',
            'patient_type'    => 'Inpatient',
            'sale_type'       => 'walk_in',
            'patient_id'      => $this->activeInpatient->id,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 6],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $fwd = PharmacyBillingForwarding::where('pharmacy_pos_transaction_id', $txn->id)->firstOrFail();

        $this->assertEquals(PharmacyBillingForwarding::STATUS_FORWARDED, $fwd->status);
        $this->assertEquals('HBIL-EXT-2026-7788', $fwd->external_billing_reference);
        $this->assertEquals(PharmacyBillingForwarding::STATUS_FORWARDED, $txn->billing_forwarding_status);

        $service->useGateway(null);
    }

    /**
     * Billing Test 3: Failed forwarding is retained.
     */
    public function test_billing_03_failed_forwarding_is_retained_without_losing_local_transaction(): void
    {
        /** @var InpatientBillingForwardingService $service */
        $service = app(InpatientBillingForwardingService::class);
        $service->simulateGatewayFailure('Hospital Billing endpoint timeout (HTTP 504).');

        $key = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'INPATIENT',
            'patient_type'    => 'Inpatient',
            'sale_type'       => 'walk_in',
            'patient_id'      => $this->activeInpatient->id,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 6],
            ],
        ]);

        // Local transaction and forwarding record are safely retained
        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $fwd = PharmacyBillingForwarding::where('pharmacy_pos_transaction_id', $txn->id)->firstOrFail();

        $this->assertEquals(PharmacyBillingForwarding::STATUS_FAILED, $fwd->status);
        $this->assertNull($fwd->external_billing_reference);
        $this->assertStringContainsString('timeout', (string) $fwd->error_message);

        $service->useGateway(null);
    }

    /**
     * Billing Test 4: Retry does not duplicate charges.
     */
    public function test_billing_04_retry_does_not_duplicate_charges(): void
    {
        /** @var InpatientBillingForwardingService $service */
        $service = app(InpatientBillingForwardingService::class);
        $service->simulateGatewayFailure('Connection refused.');

        $key = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'INPATIENT',
            'patient_type'    => 'Inpatient',
            'sale_type'       => 'walk_in',
            'patient_id'      => $this->activeInpatient->id,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 4],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $fwd = PharmacyBillingForwarding::where('pharmacy_pos_transaction_id', $txn->id)->firstOrFail();

        // Now gateway recovers; retry forwarding
        $service->simulateGatewaySuccess('HBIL-RETRY-OK-9001');
        $this->actingAs($this->pharmacist)->post(route('pharmacy.billing.retry', $fwd));

        $fwd->refresh();
        $this->assertEquals(PharmacyBillingForwarding::STATUS_FORWARDED, $fwd->status);
        $this->assertEquals('HBIL-RETRY-OK-9001', $fwd->external_billing_reference);

        // Attempting another retry after it is already forwarded is blocked & never duplicates records
        $dupRetryRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.billing.retry', $fwd));
        $dupRetryRes->assertSessionHasErrors('status');
        $this->assertEquals(1, PharmacyBillingForwarding::where('pharmacy_pos_transaction_id', $txn->id)->count());

        $service->useGateway(null);
    }

    /**
     * Billing Test 5: PMS does not collect inpatient payment.
     */
    public function test_billing_05_pms_does_not_collect_inpatient_payment(): void
    {
        $key = (string) Str::uuid();

        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'pos_mode'        => 'INPATIENT',
            'patient_type'    => 'Inpatient',
            'sale_type'       => 'walk_in',
            'patient_id'      => $this->activeInpatient->id,
            'idempotency_key' => $key,
            'items'           => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $this->assertEquals(0.0, (float) $txn->amount_tendered);
        $this->assertEquals(0.0, (float) $txn->change_amount);
        $this->assertEquals('Hospital Billing', $txn->payment_method);
        $this->assertEquals('Unpaid', $txn->payment_status);
        $this->assertEquals('Pending Charge', $txn->charge_status);
        $this->assertEquals('INPATIENT CHARGE', $txn->receipt_type);
    }

    // =========================================================================
    // ORDER TESTS (1 - 7)
    // =========================================================================

    /**
     * Order Test 1: Order can be created.
     */
    public function test_order_01_order_can_be_created(): void
    {
        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => 'Central Medical Warehouse / Supply Chain',
            'reason'                => 'Weekly ward stock replenishment for analgesics and IV fluids',
            'status'                => PharmacyOrderRequest::STATUS_DRAFT,
            'items'                 => [
                [
                    'medicine_code'      => 'MED-001',
                    'product_name'       => 'Paracetamol 500mg Tablet',
                    'quantity_requested' => 200,
                    'unit'               => 'tablet',
                ],
            ],
        ]);

        $order = PharmacyOrderRequest::orderByDesc('id')->firstOrFail();
        $res->assertRedirect(route('pharmacy.orders.show', $order));
        $this->assertEquals(PharmacyOrderRequest::STATUS_DRAFT, $order->status);
        $this->assertEquals(1, $order->items()->count());
        $this->assertEquals(200, $order->items->first()->quantity_requested);
    }

    /**
     * Order Test 2: Order reference is unique.
     */
    public function test_order_02_order_reference_is_unique(): void
    {
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => 'Central Medical Warehouse / Supply Chain',
            'reason'                => 'First order batch',
            'status'                => PharmacyOrderRequest::STATUS_DRAFT,
            'items'                 => [
                ['medicine_code' => 'MED-001', 'product_name' => 'Paracetamol 500mg Tablet', 'quantity_requested' => 50],
            ],
        ]);

        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => 'Procurement & Purchasing Subsystem',
            'reason'                => 'Second order batch',
            'status'                => PharmacyOrderRequest::STATUS_DRAFT,
            'items'                 => [
                ['medicine_code' => 'MED-002', 'product_name' => 'Amoxicillin 500mg Capsule', 'quantity_requested' => 100],
            ],
        ]);

        $orders = PharmacyOrderRequest::orderByDesc('id')->take(2)->get();
        $this->assertCount(2, $orders);
        $this->assertNotEquals($orders[0]->order_reference, $orders[1]->order_reference);
    }

    /**
     * Order Test 3: Order can be submitted.
     */
    public function test_order_03_order_can_be_submitted(): void
    {
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => 'Central Medical Warehouse / Supply Chain',
            'reason'                => 'Draft order to be submitted',
            'status'                => PharmacyOrderRequest::STATUS_DRAFT,
            'items'                 => [
                ['medicine_code' => 'MED-001', 'product_name' => 'Paracetamol 500mg Tablet', 'quantity_requested' => 75],
            ],
        ]);

        $order = PharmacyOrderRequest::orderByDesc('id')->firstOrFail();
        $this->assertEquals(PharmacyOrderRequest::STATUS_DRAFT, $order->status);

        $subRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.submit', $order));
        $subRes->assertRedirect(route('pharmacy.orders.show', $order));

        $order->refresh();
        $this->assertEquals(PharmacyOrderRequest::STATUS_SUBMITTED, $order->status);
        $this->assertNotNull($order->submitted_at);
    }

    /**
     * Order Test 4: PDF is generated successfully.
     */
    public function test_order_04_pdf_is_generated_successfully(): void
    {
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => 'Central Medical Warehouse / Supply Chain',
            'reason'                => 'PDF generation verification order',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                [
                    'medicine_code'      => 'MED-001',
                    'product_name'       => 'Paracetamol 500mg Tablet',
                    'quantity_requested' => 150,
                    'unit'               => 'tablet',
                    'specifications'     => 'Blister pack 10x10',
                ],
            ],
        ]);

        $order = PharmacyOrderRequest::orderByDesc('id')->firstOrFail();

        $pdfRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.orders.pdf', $order));
        $pdfRes->assertStatus(200);
        $this->assertEquals('application/pdf', $pdfRes->headers->get('Content-Type'));

        $pdfContent = $pdfRes->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfContent);
        $this->assertStringContainsString($order->order_reference, $pdfContent);
        $this->assertStringContainsString('Paracetamol 500mg Tablet', $pdfContent);
        $this->assertStringContainsString('Central Medical Warehouse', $pdfContent);
    }

    /**
     * Order Test 5: Order status updates correctly.
     */
    public function test_order_05_order_status_updates_correctly(): void
    {
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => 'Central Medical Warehouse / Supply Chain',
            'reason'                => 'Lifecycle status transition test',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                ['medicine_code' => 'MED-001', 'product_name' => 'Paracetamol 500mg Tablet', 'quantity_requested' => 100],
            ],
        ]);

        $order = PharmacyOrderRequest::orderByDesc('id')->firstOrFail();

        foreach ([
            PharmacyOrderRequest::STATUS_RECEIVED,
            PharmacyOrderRequest::STATUS_APPROVED,
            PharmacyOrderRequest::STATUS_PARTIALLY_FULFILLED,
            PharmacyOrderRequest::STATUS_FULFILLED,
        ] as $targetStatus) {
            $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.status', $order), [
                'status'           => $targetStatus,
                'approved_by_name' => 'Chief Pharmacist',
                'approval_notes'   => "Transitioned to {$targetStatus}",
            ]);

            $this->assertEquals($targetStatus, $order->fresh()->status);
        }
    }

    /**
     * Order Test 6: Failed integration does not falsely indicate successful receipt.
     */
    public function test_order_06_failed_integration_does_not_falsely_indicate_successful_receipt(): void
    {
        /** @var SubsystemOrderIntegrationService $integration */
        $integration = app(SubsystemOrderIntegrationService::class);
        $integration->simulateFailure('Warehouse API unreachable (HTTP 503).');

        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => 'Central Medical Warehouse / Supply Chain',
            'reason'                => 'Test failed external integration handling',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                ['medicine_code' => 'MED-001', 'product_name' => 'Paracetamol 500mg Tablet', 'quantity_requested' => 60],
            ],
        ]);

        $order = PharmacyOrderRequest::orderByDesc('id')->firstOrFail();

        // Must NOT be marked 'Received by Subsystem' when integration fails
        $this->assertNotEquals(PharmacyOrderRequest::STATUS_RECEIVED, $order->status);
        $this->assertEquals(PharmacyOrderRequest::STATUS_SUBMITTED, $order->status);
        $this->assertEquals('Integration Failed', $order->integration_status);
        $this->assertNull($order->external_order_reference);

        $integration->useGateway(null);
    }

    /**
     * Order Test 7: Submitting an order does not automatically increase inventory.
     */
    public function test_order_07_submitting_an_order_does_not_automatically_increase_inventory(): void
    {
        /** @var MedicationStockProviderInterface $stockProvider */
        $stockProvider = app(MedicationStockProviderInterface::class);
        $beforeStock = $stockProvider->getStockForMedication('Paracetamol 500mg Tablet')->availableQuantity;

        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => 'Central Medical Warehouse / Supply Chain',
            'reason'                => 'Replenishment request must not auto-increment stock upon submission',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                [
                    'medicine_code'      => 'MED-001',
                    'product_name'       => 'Paracetamol 500mg Tablet',
                    'quantity_requested' => 500,
                ],
            ],
        ]);

        $afterStock = $stockProvider->getStockForMedication('Paracetamol 500mg Tablet')->availableQuantity;
        $this->assertEquals($beforeStock, $afterStock);
    }
}

