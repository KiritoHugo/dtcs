<?php

namespace Tests\Feature;

use App\Models\DispensingRecord;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\PharmacyPosRefund;
use App\Models\PharmacyPosTransaction;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Role;
use App\Models\User;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PharmacyTransactionLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    protected User $pharmacist;
    protected User $cashierWithoutVoidPerm;
    protected User $doctor;
    protected User $admin;
    protected Patient $outpatient;

    protected static bool $lifecycleSchemaReady = false;

    protected function setUpTraits()
    {
        if (! static::$lifecycleSchemaReady) {
            $migPath = base_path('database/migrations/2026_11_22_000004_add_three_status_lifecycle_and_refund_audit_to_pharmacy_pos.php');
            if (file_exists($migPath)) {
                $mig = include $migPath;
                $mig->up();
            }
            static::$lifecycleSchemaReady = true;
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->pharmacist = $this->createUserWithRole('pharmacist');
        $this->doctor     = $this->createUserWithRole('doctor');
        $this->admin      = $this->createUserWithRole('admin');

        // Create a pharmacist with a custom role lacking `pms.pos.refund_void`
        $this->cashierWithoutVoidPerm = User::create([
            'name'        => 'Restricted Cashier ' . Str::random(4),
            'email'       => 'cashier_novoid_' . uniqid() . '@hospital.test',
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . strtoupper(Str::random(8)),
            'department'  => 'Pharmacy',
            'status'      => 'active',
        ]);
        $nurseRole = Role::where('slug', 'nurse')->first();
        if ($nurseRole) {
            $this->cashierWithoutVoidPerm->roles()->attach($nurseRole->id);
        }

        $this->outpatient = Patient::create([
            'patient_no'         => 'PAT-LC-' . rand(10000, 99999),
            'first_name'         => 'Elena',
            'last_name'          => 'Ramos',
            'date_of_birth'      => '1988-06-20',
            'gender'             => 'Female',
            'patient_type'       => 'Outpatient',
            'assigned_doctor_id' => $this->doctor->id,
        ]);
    }

    protected function createUserWithRole(string $roleSlug): User
    {
        $user = User::create([
            'name'        => 'Test ' . ucfirst($roleSlug) . ' ' . Str::random(4),
            'email'       => "{$roleSlug}_lc_" . uniqid() . '@hospital.test',
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . strtoupper(Str::random(8)),
            'department'  => 'Pharmacy',
            'status'      => 'active',
        ]);

        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user;
    }

    protected function createOutpatientPrescription(string $medication = 'Paracetamol 500mg Tablet', int $qty = 10): Prescription
    {
        $rx = Prescription::create([
            'prescription_no' => 'RX-LC-' . rand(10000, 99999),
            'patient_id'      => $this->outpatient->id,
            'doctor_id'       => $this->doctor->id,
            'diagnosis'       => 'Fever / Analgesia',
            'status'          => Prescription::STATUS_PENDING,
            'prescribed_at'   => now(),
        ]);

        PrescriptionItem::create([
            'prescription_id' => $rx->id,
            'medication_name' => $medication,
            'dosage'          => '500mg',
            'route'           => 'Oral',
            'frequency'       => 'Q6H',
            'duration'        => '3 days',
            'quantity'        => $qty,
            'status'          => 'Pending',
        ]);

        return $rx->load('items');
    }

    /**
     * Scenarios 1, 2 & 18: Successful Prescription Sale and Direct/OTC Sale automatically become Completed;
     * Outpatient Ledger displays `Transaction Status` with `Completed` (never `Active`) and no manual Complete button.
     */
    public function test_01_successful_prescription_and_direct_otc_sales_automatically_become_completed(): void
    {
        // 1. Successful Prescription Sale (paid + dispensed in POS) -> automatically Completed
        $rx = $this->createOutpatientPrescription('Paracetamol 500mg Tablet', 6);
        $rxItem = $rx->items->first();
        $rxKey = (string) Str::uuid();

        $rxRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'         => 'prescription',
            'patient_type'      => 'Outpatient',
            'patient_id'        => $this->outpatient->id,
            'prescription_id'   => $rx->id,
            'record_dispensing' => 1,
            'payment_method'    => 'Cash',
            'amount_tendered'   => 200.00,
            'idempotency_key'   => $rxKey,
            'items'             => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 6,
                    'prescription_item_id' => $rxItem->id,
                ],
            ],
        ]);

        $rxTxn = PharmacyPosTransaction::where('idempotency_key', $rxKey)->firstOrFail();
        $rxRes->assertRedirect(route('pharmacy.pos.receipt', $rxTxn));
        $this->assertEquals(PharmacyPosTransaction::STATUS_COMPLETED, $rxTxn->status);
        $this->assertEquals(PharmacyPosTransaction::PAY_PAID, $rxTxn->payment_status);
        $this->assertEquals('Dispensed', $rxTxn->resolved_dispensing_status);

        // 2. Successful Outpatient Direct / OTC Sale -> automatically Completed
        $otcKey = (string) Str::uuid();
        $otcRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'patient_type'    => 'Outpatient',
            'patient_id'      => $this->outpatient->id,
            'payment_method'  => 'Cash',
            'amount_tendered' => 200.00,
            'idempotency_key' => $otcKey,
            'items'           => [
                [
                    'medicine_code'   => 'MED-001',
                    'medication_name' => 'Paracetamol 500mg Tablet',
                    'quantity'        => 4,
                ],
            ],
        ]);

        $otcTxn = PharmacyPosTransaction::where('idempotency_key', $otcKey)->firstOrFail();
        $otcRes->assertRedirect(route('pharmacy.pos.receipt', $otcTxn));
        $this->assertEquals(PharmacyPosTransaction::STATUS_COMPLETED, $otcTxn->status);
        $this->assertEquals(PharmacyPosTransaction::PAY_PAID, $otcTxn->payment_status);
        $this->assertEquals('Dispensed (Direct Release)', $otcTxn->resolved_dispensing_status);

        // 3. Outpatient Ledger shows `Transaction Status` = `Completed` (never `Active`)
        $ledgerRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.transactions.outpatient', [
            'search' => $this->outpatient->patient_no,
        ]));
        $ledgerRes->assertStatus(200);
        $ledgerRes->assertSee('<th>Transaction Status</th>', false);
        $ledgerRes->assertSee($rxTxn->transaction_no);
        $ledgerRes->assertSee($otcTxn->transaction_no);
        $ledgerRes->assertSee('Completed');
        $ledgerRes->assertDontSee('>Active<', false);

        // 4. Transaction Details shows Void & Full Refund actions for authorized pharmacist, and NO manual Complete button
        $detailRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.sales.show', $rxTxn));
        $detailRes->assertStatus(200);
        $detailRes->assertSee('Void Transaction');
        $detailRes->assertSee('Process Full Refund');
        $detailRes->assertDontSee('Mark as Completed');
    }

    /**
     * Scenarios 3, 4, 5 & 6:
     * - Paid but not dispensed is NOT marked Completed (and auto-completes once dispensed)
     * - Dispensed but unpaid is NOT marked Completed (and auto-completes once paid)
     * - Failed payment does not produce Completed status
     * - Failed dispensing does not produce Completed status
     */
    public function test_02_incomplete_or_failed_payment_or_dispensing_never_produces_completed_status(): void
    {
        // Scenario 3: Paid but not dispensed -> NOT marked Completed
        $rx = $this->createOutpatientPrescription('Paracetamol 500mg Tablet', 6);
        $rxItem = $rx->items->first();
        $paidOnlyKey = (string) Str::uuid();

        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'         => 'prescription',
            'patient_type'      => 'Outpatient',
            'patient_id'        => $this->outpatient->id,
            'prescription_id'   => $rx->id,
            'record_dispensing' => 0,
            'payment_method'    => 'Cash',
            'amount_tendered'   => 200.00,
            'idempotency_key'   => $paidOnlyKey,
            'items'             => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 6,
                    'prescription_item_id' => $rxItem->id,
                ],
            ],
        ]);

        $paidOnlyTxn = PharmacyPosTransaction::where('idempotency_key', $paidOnlyKey)->firstOrFail();
        $this->assertEquals(PharmacyPosTransaction::PAY_PAID, $paidOnlyTxn->payment_status);
        $this->assertEquals('Pending Dispensing', $paidOnlyTxn->resolved_dispensing_status);
        $this->assertNull($paidOnlyTxn->status); // Must NOT be Completed until dispensed!

        // Once dispensing completes via DispensingController, transaction automatically becomes Completed
        $this->actingAs($this->pharmacist)->post(route('pharmacy.dispensing.store'), [
            'prescription_item_id' => $rxItem->id,
            'quantity_dispensed'   => 6,
            'lot_number'           => 'LOT-AUTO-COMP-01',
            'expiry_date'          => now()->addYear()->format('Y-m-d'),
        ])->assertRedirect();

        $this->assertEquals(PharmacyPosTransaction::STATUS_COMPLETED, $paidOnlyTxn->fresh()->status);

        // Scenario 4: Dispensed but unpaid -> NOT marked Completed until paid
        $unpaidDispTxn = PharmacyPosTransaction::create([
            'transaction_no'             => 'POS-UNPAID-' . rand(10000, 99999),
            'sale_type'                  => 'walk_in',
            'patient_type'               => 'Outpatient',
            'patient_id'                 => $this->outpatient->id,
            'customer_name'              => $this->outpatient->full_name,
            'pharmacist_id'              => $this->pharmacist->id,
            'subtotal'                   => 50.00,
            'grand_total'                => 50.00,
            'payment_method'             => 'Cash',
            'payment_status'             => PharmacyPosTransaction::PAY_UNPAID,
            'dispensing_status_snapshot' => 'Dispensed (Direct Release)',
            'status'                     => PharmacyPosTransaction::STATUS_COMPLETED, // Attempted prematurely
            'transacted_at'              => now(),
        ]);

        // Model guard must refuse Completed status while payment_status is Unpaid
        $this->assertNull($unpaidDispTxn->status);

        // Updating payment_status to Paid automatically completes the transaction
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.transactions.outpatient.payment-status', $unpaidDispTxn), [
            'payment_status' => 'Paid',
        ])->assertRedirect();

        $this->assertEquals(PharmacyPosTransaction::STATUS_COMPLETED, $unpaidDispTxn->fresh()->status);

        // Scenario 5: Failed payment (insufficient cash tendered) -> no Completed transaction created
        $failedPayKey = (string) Str::uuid();
        $failedPayRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'patient_type'    => 'Outpatient',
            'patient_id'      => $this->outpatient->id,
            'payment_method'  => 'Cash',
            'amount_tendered' => 1.00, // Insufficient for 10 tablets
            'idempotency_key' => $failedPayKey,
            'items'           => [
                [
                    'medicine_code'   => 'MED-001',
                    'medication_name' => 'Paracetamol 500mg Tablet',
                    'quantity'        => 10,
                ],
            ],
        ]);
        $failedPayRes->assertSessionHasErrors('amount_tendered');
        $this->assertNull(PharmacyPosTransaction::where('idempotency_key', $failedPayKey)->first());

        // Scenario 6: Failed dispensing (quantity exceeds available stock) -> no Completed transaction created
        $failedDispKey = (string) Str::uuid();
        $failedDispRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'patient_type'    => 'Outpatient',
            'patient_id'      => $this->outpatient->id,
            'payment_method'  => 'Cash',
            'amount_tendered' => 999999.00,
            'idempotency_key' => $failedDispKey,
            'items'           => [
                [
                    'medicine_code'   => 'MED-001',
                    'medication_name' => 'Paracetamol 500mg Tablet',
                    'quantity'        => 999999, // Exceeds available stock
                ],
            ],
        ]);
        $failedDispRes->assertSessionHasErrors('items');
        $this->assertNull(PharmacyPosTransaction::where('idempotency_key', $failedDispKey)->first());
    }

    /**
     * Scenarios 7, 8, 9, 14, 16 & 17:
     * - Authorized users can void eligible Completed transactions with mandatory reason
     * - Unauthorized users cannot void transactions (403)
     * - Void reason is mandatory
     * - Voided transactions cannot be refunded or voided again
     * - Original doctor prescriptions remain intact after pharmacy transaction voiding
     * - Stock is reconciled cleanly
     */
    public function test_03_void_authorization_mandatory_reason_prescription_preservation_and_terminal_immutability(): void
    {
        /** @var MedicationStockProviderInterface $stockProvider */
        $stockProvider = app(MedicationStockProviderInterface::class);
        $stockBefore = collect($stockProvider->getAllMedicationStock())
            ->firstWhere('code', 'MED-001')?->availableQuantity ?? 0;

        $rx = $this->createOutpatientPrescription('Paracetamol 500mg Tablet', 5);
        $rxItem = $rx->items->first();
        $key = (string) Str::uuid();

        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'         => 'prescription',
            'patient_type'      => 'Outpatient',
            'patient_id'        => $this->outpatient->id,
            'prescription_id'   => $rx->id,
            'record_dispensing' => 1,
            'payment_method'    => 'Cash',
            'amount_tendered'   => 200.00,
            'idempotency_key'   => $key,
            'items'             => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 5,
                    'prescription_item_id' => $rxItem->id,
                ],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $this->assertEquals(PharmacyPosTransaction::STATUS_COMPLETED, $txn->status);
        $rxStatusBeforeVoid = $rx->fresh()->status;

        // Scenario 8: Unauthorized users (doctor, admin, nurse) cannot void
        foreach ([$this->doctor, $this->admin, $this->cashierWithoutVoidPerm] as $unauth) {
            $this->actingAs($unauth)->patch(route('pharmacy.pos.void-refund', $txn), [
                'action'      => 'Voided',
                'void_reason' => 'Unauthorized void attempt.',
            ])->assertStatus(403);
        }

        // Scenario 9: Void reason is mandatory
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.pos.void-refund', $txn), [
            'action'      => 'Voided',
            'void_reason' => '',
        ])->assertSessionHasErrors('void_reason');
        $this->assertEquals(PharmacyPosTransaction::STATUS_COMPLETED, $txn->fresh()->status);

        // Scenario 7: Authorized pharmacist voids Completed transaction
        $voidRes = $this->actingAs($this->pharmacist)->patch(route('pharmacy.pos.void-refund', $txn), [
            'action'      => 'Voided',
            'void_reason' => 'Wrong quantity billed on counter terminal.',
        ]);
        $voidRes->assertRedirect();
        $voidRes->assertSessionHasNoErrors();

        $txn->refresh();
        $this->assertEquals(PharmacyPosTransaction::STATUS_VOIDED, $txn->status);
        $this->assertEquals($this->pharmacist->id, $txn->voided_by);
        $this->assertNotNull($txn->voided_at);
        $this->assertEquals('Wrong quantity billed on counter terminal.', $txn->void_reason);

        // Scenario 16: Original doctor prescription remains completely intact (never cancelled/deleted)
        $this->assertNotNull(Prescription::find($rx->id));
        $this->assertEquals($rxStatusBeforeVoid, $rx->fresh()->status);
        $this->assertNotEquals('Cancelled', $rx->fresh()->status);

        // Duplicate void is rejected
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.pos.void-refund', $txn), [
            'action'      => 'Voided',
            'void_reason' => 'Attempting duplicate void.',
        ])->assertSessionHasErrors('action');

        // Scenario 14: Voided transactions cannot be refunded
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.pos.void-refund', $txn), [
            'action'        => 'Refunded',
            'refund_reason' => 'Attempting refund after void.',
        ])->assertSessionHasErrors('action');
        $this->assertEquals(PharmacyPosTransaction::STATUS_VOIDED, $txn->fresh()->status);

        // Transaction Details displays Void audit details and disables Void/Refund buttons
        $detailRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.sales.show', $txn));
        $detailRes->assertStatus(200);
        $detailRes->assertSee('Transaction Voided');
        $detailRes->assertSee('Wrong quantity billed on counter terminal.');
        $detailRes->assertDontSee('data-bs-target="#voidTransactionModal"', false);
        $detailRes->assertDontSee('data-bs-target="#refundTransactionModal"', false);
    }

    /**
     * Scenarios 10, 11, 12, 13, 15 & 17:
     * - Refund reason is mandatory
     * - Partial refunds do NOT change Transaction Status to Refunded (remains Completed)
     * - Full refunds create PharmacyPosRefund record and transition Completed -> Refunded
     * - Duplicate refunds & over-refunds are prevented
     * - Refunded transactions cannot be refunded again or voided
     * - Unsupported statuses like Active/Pending are rejected
     */
    public function test_04_full_and_partial_refund_lifecycle_audit_and_strict_status_guards(): void
    {
        $key = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'patient_type'    => 'Outpatient',
            'patient_id'      => $this->outpatient->id,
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
        $this->assertEquals(PharmacyPosTransaction::STATUS_COMPLETED, $txn->status);
        $grandTotal = round((float) $txn->grand_total, 2);
        $this->assertGreaterThan(10.00, $grandTotal);

        // Scenario 12: Refund reason is mandatory
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.pos.void-refund', $txn), [
            'action'        => 'Refunded',
            'refund_reason' => '',
        ])->assertSessionHasErrors('refund_reason');
        $this->assertEquals(PharmacyPosTransaction::STATUS_COMPLETED, $txn->fresh()->status);

        // Scenario 11: Partial refund records financial refund but keeps Transaction Status = Completed
        $partialAmt = round($grandTotal / 2, 2);
        $partialIdem = 'REF-PART-' . Str::uuid();
        $partialRes = $this->actingAs($this->pharmacist)->patch(route('pharmacy.pos.void-refund', $txn), [
            'action'          => 'partial_refund',
            'refund_type'     => 'partial',
            'refund_amount'   => $partialAmt,
            'refund_reason'   => 'Customer returned half of unopened blister pack.',
            'idempotency_key' => $partialIdem,
        ]);
        $partialRes->assertRedirect();
        $partialRes->assertSessionHasNoErrors();

        $txn->refresh();
        $this->assertEquals(PharmacyPosTransaction::STATUS_COMPLETED, $txn->status); // MUST remain Completed!
        $this->assertEquals($partialAmt, $txn->total_refunded_amount);
        $this->assertEquals(1, PharmacyPosRefund::where('pharmacy_pos_transaction_id', $txn->id)->count());

        // Duplicate partial refund with same idempotency_key is rejected
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.pos.void-refund', $txn), [
            'action'          => 'partial_refund',
            'refund_type'     => 'partial',
            'refund_amount'   => 1.00,
            'refund_reason'   => 'Duplicate partial refund retry.',
            'idempotency_key' => $partialIdem,
        ])->assertSessionHasErrors('idempotency_key');

        // Scenario 10: Full refund of remaining balance transitions Completed -> Refunded
        $remaining = $txn->remaining_refundable_amount;
        $fullRes = $this->actingAs($this->pharmacist)->patch(route('pharmacy.pos.void-refund', $txn), [
            'action'          => 'Refunded',
            'refund_type'     => 'full',
            'refund_amount'   => $remaining,
            'refund_reason'   => 'Remaining items returned in sealed packaging for full refund.',
            'idempotency_key' => 'REF-FULL-' . Str::uuid(),
        ]);
        $fullRes->assertRedirect();
        $fullRes->assertSessionHasNoErrors();

        $txn->refresh();
        $this->assertEquals(PharmacyPosTransaction::STATUS_REFUNDED, $txn->status);
        $this->assertEquals($grandTotal, $txn->total_refunded_amount);
        $this->assertEquals($this->pharmacist->id, $txn->refunded_by);
        $this->assertNotNull($txn->refunded_at);
        $this->assertEquals('Remaining items returned in sealed packaging for full refund.', $txn->refund_reason);

        // Scenarios 13 & 15: Duplicate refund or void on Refunded transaction is rejected
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.pos.void-refund', $txn), [
            'action'        => 'Refunded',
            'refund_reason' => 'Attempting duplicate full refund.',
        ])->assertSessionHasErrors('action');

        $this->actingAs($this->pharmacist)->patch(route('pharmacy.pos.void-refund', $txn), [
            'action'      => 'Voided',
            'void_reason' => 'Attempting void after refund.',
        ])->assertSessionHasErrors('action');

        // Model-level guard rejects manual status tampering (Refunded -> Completed or Active)
        $this->expectException(ValidationException::class);
        $txn->update(['status' => 'Active']);
    }

    /**
     * Verify unsupported statuses like Active, Pending, Processing, On Hold are rejected on creation.
     */
    public function test_05_unsupported_transaction_statuses_are_rejected_at_model_level(): void
    {
        foreach (['Active', 'Pending', 'Processing', 'On Hold'] as $invalidStatus) {
            try {
                PharmacyPosTransaction::create([
                    'transaction_no' => 'POS-INV-' . rand(10000, 99999),
                    'sale_type'      => 'walk_in',
                    'patient_type'   => 'Outpatient',
                    'customer_name'  => 'Invalid Status Check',
                    'pharmacist_id'  => $this->pharmacist->id,
                    'subtotal'       => 20.00,
                    'grand_total'    => 20.00,
                    'payment_method' => 'Cash',
                    'status'         => $invalidStatus,
                    'transacted_at'  => now(),
                ]);
                $this->fail("Expected ValidationException for unsupported status [{$invalidStatus}].");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('status', $e->errors());
            }
        }
    }
}
