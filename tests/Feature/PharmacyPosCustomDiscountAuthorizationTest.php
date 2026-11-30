<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Patient;
use App\Models\PatientAdmission;
use App\Models\PharmacyDiscountAdjustment;
use App\Models\PharmacyPosTransaction;
use App\Models\Role;
use App\Models\User;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class PharmacyPosCustomDiscountAuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $cashierPharmacist;
    protected User $supervisorPharmacist;
    protected Patient $seniorPatient;
    protected Patient $admittedPatient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cashierPharmacist    = $this->createUserWithRoles(['pharmacist']);
        $this->supervisorPharmacist = $this->createUserWithRoles(['pharmacist', 'admin']);

        $this->seniorPatient = Patient::create([
            'patient_no'       => 'PAT-DISC-SR-' . rand(10000, 99999),
            'first_name'       => 'Lourdes',
            'last_name'        => 'Villanueva',
            'date_of_birth'    => now()->subYears(67)->toDateString(),
            'gender'           => 'Female',
            'patient_type'     => 'Outpatient',
            'admission_status' => null,
        ]);

        $this->admittedPatient = Patient::create([
            'patient_no'       => 'PAT-DISC-INP-' . rand(10000, 99999),
            'first_name'       => 'Ernesto',
            'last_name'        => 'Ramos',
            'date_of_birth'    => now()->subYears(45)->toDateString(),
            'gender'           => 'Male',
            'patient_type'     => 'Inpatient',
            'admission_status' => 'Admitted',
            'admission_no'     => 'ADM-DISC-' . rand(1000, 9999),
            'ward'             => 'Medical Ward 1',
            'bed_number'       => 'BED-102',
        ]);

        PatientAdmission::create([
            'patient_id'   => $this->admittedPatient->id,
            'admission_no' => $this->admittedPatient->admission_no,
            'status'       => PatientAdmission::STATUS_ADMITTED,
            'ward'         => 'Medical Ward 1',
            'bed_number'   => 'BED-102',
            'admitted_at'  => now()->subDay(),
        ]);
    }

    protected function createUserWithRoles(array $roleSlugs): User
    {
        $user = User::create([
            'name'        => 'Test ' . implode('_', $roleSlugs) . ' ' . Str::random(4),
            'email'       => implode('_', $roleSlugs) . '_' . uniqid() . '@hospital.test',
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . strtoupper(Str::random(8)),
            'department'  => 'Pharmacy',
            'status'      => 'active',
        ]);

        $roles = Role::whereIn('slug', $roleSlugs)->pluck('id');
        if ($roles->isNotEmpty()) {
            $user->roles()->attach($roles);
        }

        return $user;
    }

    protected function getStock(string $medicationName): int
    {
        /** @var MedicationStockProviderInterface $stockProvider */
        $stockProvider = app(MedicationStockProviderInterface::class);

        return (int) collect($stockProvider->getAllMedicationStock())
            ->firstWhere('medicationName', $medicationName)
            ->availableQuantity;
    }

    public function test_01_cashier_completes_pos_transaction_with_no_discount_and_pos_form_does_not_emit_active_custom_fields(): void
    {
        // Verify ordinary pharmacist does NOT hold custom override permission
        $this->assertFalse($this->cashierPharmacist->hasPermission('pms.discounts.custom_override'));

        // Verify POS UI disables custom discount hidden fields by default and hides custom override cards for ordinary cashier
        $viewRes = $this->actingAs($this->cashierPharmacist)->get(route('pharmacy.pos.index'));
        $viewRes->assertStatus(200);
        $viewRes->assertSee('id="posFormCustomDiscountRate" value="" disabled', false);
        $viewRes->assertSee('id="posFormCustomDiscountAmount" value="" disabled', false);
        $viewRes->assertDontSee('id="card_custom_percentage"', false);
        $viewRes->assertDontSee('id="card_custom_amount"', false);

        $initialStock = $this->getStock('Paracetamol 500mg Tablet');
        $key          = (string) Str::uuid();

        $res = $this->actingAs($this->cashierPharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'patient_type'    => 'Outpatient',
            'customer_name'   => 'Walk-In Customer',
            'discount_type'   => 'none',
            'payment_method'  => 'Cash',
            'amount_tendered' => 100.00,
            'idempotency_key' => $key,
            'items'           => [
                [
                    'medicine_code'   => 'MED-001',
                    'medication_name' => 'Paracetamol 500mg Tablet',
                    'quantity'        => 4,
                ],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $res->assertRedirect(route('pharmacy.pos.receipt', $txn));
        $this->assertEquals('none', $txn->discount_type);
        $this->assertEquals(0.00, (float) $txn->discount_amount);
        $this->assertEquals((float) $txn->subtotal, (float) $txn->grand_total);
        $this->assertEquals($initialStock - 4, $this->getStock('Paracetamol 500mg Tablet'));
    }

    public function test_02_zero_discount_payload_does_not_trigger_custom_override_authorization(): void
    {
        $initialStock = $this->getStock('Paracetamol 500mg Tablet');
        $key          = (string) Str::uuid();

        // Simulate legacy/stale client sending explicit 0 values for custom_discount_rate / custom_discount_amount
        $res = $this->actingAs($this->cashierPharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'              => 'walk_in',
            'patient_type'           => 'Outpatient',
            'customer_name'          => 'Walk-In Zero Test',
            'discount_type'          => 'none',
            'custom_discount_rate'   => 0,
            'custom_discount_amount' => 0,
            'payment_method'         => 'Cash',
            'amount_tendered'        => 100.00,
            'idempotency_key'        => $key,
            'items'                  => [
                [
                    'medicine_code'   => 'MED-001',
                    'medication_name' => 'Paracetamol 500mg Tablet',
                    'quantity'        => 3,
                ],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $res->assertRedirect(route('pharmacy.pos.receipt', $txn));
        $this->assertEquals('none', $txn->discount_type);
        $this->assertEquals(0.00, (float) $txn->discount_amount);
        $this->assertEquals($initialStock - 3, $this->getStock('Paracetamol 500mg Tablet'));

        // Also verify Inpatient Charge endpoint accepts zero custom fields without triggering override error
        $inpRes = $this->actingAs($this->cashierPharmacist)->post(route('pharmacy.transactions.inpatient.store'), [
            'patient_id'             => $this->admittedPatient->id,
            'charge_status'          => 'Pending Charge',
            'discount_type'          => 'none',
            'custom_discount_rate'   => 0,
            'custom_discount_amount' => 0,
            'items'                  => [
                [
                    'medication_name' => 'Paracetamol 500mg Tablet',
                    'quantity'        => 2,
                ],
            ],
        ]);
        $inpRes->assertSessionHasNoErrors();
        $this->assertEquals($initialStock - 5, $this->getStock('Paracetamol 500mg Tablet'));
    }

    public function test_03_cashier_completes_transaction_with_approved_standard_discount(): void
    {
        $initialStock = $this->getStock('Paracetamol 500mg Tablet');
        $key          = (string) Str::uuid();

        $res = $this->actingAs($this->cashierPharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'              => 'walk_in',
            'patient_type'           => 'Outpatient',
            'patient_id'             => $this->seniorPatient->id,
            'customer_name'          => $this->seniorPatient->full_name,
            'discount_type'          => 'senior_citizen',
            'discount_reference'     => 'OSCA-2026-4410',
            'custom_discount_rate'   => 0,
            'custom_discount_amount' => 0,
            'payment_method'         => 'Cash',
            'amount_tendered'        => 200.00,
            'idempotency_key'        => $key,
            'items'                  => [
                [
                    'medicine_code'   => 'MED-001',
                    'medication_name' => 'Paracetamol 500mg Tablet',
                    'quantity'        => 5,
                ],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $res->assertRedirect(route('pharmacy.pos.receipt', $txn));
        $this->assertEquals('senior_citizen', $txn->discount_type);
        $this->assertEquals(0.2000, (float) $txn->discount_rate);
        $this->assertGreaterThan(0.00, (float) $txn->discount_amount);
        $this->assertEquals(0.00, (float) $txn->vat_amount); // VAT-exempt statutory senior discount
        $this->assertLessThan((float) $txn->subtotal, (float) $txn->grand_total);
        $this->assertEquals($initialStock - 5, $this->getStock('Paracetamol 500mg Tablet'));
    }

    public function test_04_cashier_attempting_unauthorized_custom_discount_is_blocked(): void
    {
        $initialStock = $this->getStock('Paracetamol 500mg Tablet');

        // A. Direct custom_percentage attempt
        $res1 = $this->actingAs($this->cashierPharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'         => 'Outpatient',
            'customer_name'        => 'Unauthorized Custom Pct',
            'discount_type'        => 'custom_percentage',
            'custom_discount_rate' => 15,
            'discount_reference'   => 'UNAUTH-PCT',
            'payment_method'       => 'Cash',
            'amount_tendered'      => 100.00,
            'idempotency_key'      => (string) Str::uuid(),
            'items'                => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ]);
        $res1->assertSessionHasErrors('discount_type');

        // B. Direct custom_amount attempt
        $res2 = $this->actingAs($this->cashierPharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'           => 'Outpatient',
            'customer_name'          => 'Unauthorized Custom Amt',
            'discount_type'          => 'custom_amount',
            'custom_discount_amount' => 10,
            'discount_reference'     => 'UNAUTH-AMT',
            'payment_method'         => 'Cash',
            'amount_tendered'        => 100.00,
            'idempotency_key'        => (string) Str::uuid(),
            'items'                  => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ]);
        $res2->assertSessionHasErrors('discount_type');

        // C. Smuggling a positive custom_discount_rate with discount_type = 'none'
        $res3 = $this->actingAs($this->cashierPharmacist)->post(route('pharmacy.pos.checkout'), [
            'patient_type'         => 'Outpatient',
            'customer_name'        => 'Smuggled Custom Rate',
            'discount_type'        => 'none',
            'custom_discount_rate' => 25,
            'payment_method'       => 'Cash',
            'amount_tendered'      => 100.00,
            'idempotency_key'      => (string) Str::uuid(),
            'items'                => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ]);
        $res3->assertSessionHasErrors('discount_type');

        // Stock must remain completely untouched
        $this->assertEquals($initialStock, $this->getStock('Paracetamol 500mg Tablet'));
    }

    public function test_05_authorized_user_applies_custom_discount_and_records_audit_trail(): void
    {
        $this->assertTrue($this->supervisorPharmacist->hasPermission('pms.discounts.custom_override'));

        // Authorized user sees custom discount cards in POS UI
        $viewRes = $this->actingAs($this->supervisorPharmacist)->get(route('pharmacy.pos.index'));
        $viewRes->assertStatus(200);
        $viewRes->assertSee('id="card_custom_percentage"', false);
        $viewRes->assertSee('id="card_custom_amount"', false);

        $initialStock = $this->getStock('Paracetamol 500mg Tablet');
        $key          = (string) Str::uuid();

        $res = $this->actingAs($this->supervisorPharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'            => 'walk_in',
            'patient_type'         => 'Outpatient',
            'customer_name'        => 'Approved Override Patient',
            'discount_type'        => 'custom_percentage',
            'custom_discount_rate' => 15,
            'discount_reference'   => 'HOSP-OVR-2026-009',
            'payment_method'       => 'Cash',
            'amount_tendered'      => 200.00,
            'idempotency_key'      => $key,
            'items'                => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 10],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $res->assertRedirect(route('pharmacy.pos.receipt', $txn));

        $expectedDiscount = round((float) $txn->subtotal * 0.15, 2);
        $this->assertEquals('custom_percentage', $txn->discount_type);
        $this->assertEquals(0.1500, (float) $txn->discount_rate);
        $this->assertEquals($expectedDiscount, (float) $txn->discount_amount);
        $this->assertEquals(round((float) $txn->subtotal - $expectedDiscount, 2), (float) $txn->grand_total);
        $this->assertEquals($this->supervisorPharmacist->id, (int) $txn->discount_authorized_by);
        $this->assertEquals($initialStock - 10, $this->getStock('Paracetamol 500mg Tablet'));

        // Audit trail: both PharmacyDiscountAdjustment and ActivityLog recorded
        $this->assertDatabaseHas('pharmacy_discount_adjustments', [
            'pharmacy_pos_transaction_id' => $txn->id,
            'new_discount_type'           => 'custom_percentage',
            'discount_reference'          => 'HOSP-OVR-2026-009',
            'authorized_by'               => $this->supervisorPharmacist->id,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id'       => $this->supervisorPharmacist->id,
            'action'        => 'Custom Discount Override Applied',
            'module'        => 'Pharmacy',
            'loggable_type' => PharmacyPosTransaction::class,
            'loggable_id'   => $txn->id,
        ]);
    }

    public function test_06_invalid_discount_values_are_rejected(): void
    {
        $initialStock = $this->getStock('Paracetamol 500mg Tablet');

        $basePayload = [
            'sale_type'          => 'walk_in',
            'patient_type'       => 'Outpatient',
            'customer_name'      => 'Invalid Discount Test',
            'discount_reference' => 'HOSP-OVR-TEST',
            'payment_method'     => 'Cash',
            'amount_tendered'    => 500.00,
            'items'              => [
                ['medicine_code' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 2],
            ],
        ];

        // 1. Negative percentage
        $this->actingAs($this->supervisorPharmacist)->post(route('pharmacy.pos.checkout'), array_merge($basePayload, [
            'discount_type'        => 'custom_percentage',
            'custom_discount_rate' => -10,
            'idempotency_key'      => (string) Str::uuid(),
        ]))->assertSessionHasErrors('custom_discount_rate');

        // 2. Percentage > 100
        $this->actingAs($this->supervisorPharmacist)->post(route('pharmacy.pos.checkout'), array_merge($basePayload, [
            'discount_type'        => 'custom_percentage',
            'custom_discount_rate' => 150,
            'idempotency_key'      => (string) Str::uuid(),
        ]))->assertSessionHasErrors('custom_discount_rate');

        // 3. Zero percentage on custom_percentage
        $this->actingAs($this->supervisorPharmacist)->post(route('pharmacy.pos.checkout'), array_merge($basePayload, [
            'discount_type'        => 'custom_percentage',
            'custom_discount_rate' => 0,
            'idempotency_key'      => (string) Str::uuid(),
        ]))->assertSessionHasErrors('custom_discount_rate');

        // 4. Negative custom amount
        $this->actingAs($this->supervisorPharmacist)->post(route('pharmacy.pos.checkout'), array_merge($basePayload, [
            'discount_type'          => 'custom_amount',
            'custom_discount_amount' => -20,
            'idempotency_key'        => (string) Str::uuid(),
        ]))->assertSessionHasErrors('custom_discount_amount');

        // 5. Custom amount exceeding transaction subtotal
        $this->actingAs($this->supervisorPharmacist)->post(route('pharmacy.pos.checkout'), array_merge($basePayload, [
            'discount_type'          => 'custom_amount',
            'custom_discount_amount' => 99999.00,
            'idempotency_key'        => (string) Str::uuid(),
        ]))->assertSessionHasErrors('custom_discount_amount');

        // 6. Custom override missing required approval reference
        $this->actingAs($this->supervisorPharmacist)->post(route('pharmacy.pos.checkout'), array_merge($basePayload, [
            'discount_type'        => 'custom_percentage',
            'custom_discount_rate' => 10,
            'discount_reference'   => '',
            'idempotency_key'      => (string) Str::uuid(),
        ]))->assertSessionHasErrors('discount_reference');

        // 7. Non-custom discount_type combined with positive custom rate
        $this->actingAs($this->supervisorPharmacist)->post(route('pharmacy.pos.checkout'), array_merge($basePayload, [
            'discount_type'        => 'none',
            'custom_discount_rate' => 10,
            'idempotency_key'      => (string) Str::uuid(),
        ]))->assertSessionHasErrors('discount_type');

        // No inventory deducted from any rejected attempt
        $this->assertEquals($initialStock, $this->getStock('Paracetamol 500mg Tablet'));
    }
}
