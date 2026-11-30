<?php

namespace Tests\Feature;

use App\Models\DispensingRecord;
use App\Models\Patient;
use App\Models\PatientAdmission;
use App\Models\PharmacyBillingForwarding;
use App\Models\PharmacyPosTransaction;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Role;
use App\Models\User;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class PharmacyPrescriptionPosIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $pharmacist;
    protected User $doctor;
    protected Patient $inpatient;
    protected Patient $outpatient;

    protected static bool $rxPosSchemaReady = false;

    protected function setUpTraits()
    {
        if (! static::$rxPosSchemaReady) {
            $posLinkMig = base_path('database/migrations/2026_11_22_000002_add_pos_transaction_id_to_dispensing_records.php');
            if (file_exists($posLinkMig)) {
                $migration = include $posLinkMig;
                $migration->up();
            }
            static::$rxPosSchemaReady = true;
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->pharmacist = $this->createUserWithRole('pharmacist');
        $this->doctor     = $this->createUserWithRole('doctor');

        $this->inpatient = Patient::create([
            'patient_no'         => 'PAT-POSRX-INP-' . rand(10000, 99999),
            'first_name'         => 'Arturo',
            'last_name'          => 'Mendoza',
            'date_of_birth'      => '1968-02-15',
            'gender'             => 'Male',
            'patient_type'       => 'Inpatient',
            'admission_status'   => 'Admitted',
            'admission_no'       => 'ADM-POSRX-' . rand(1000, 9999),
            'ward'               => 'Medical Ward 2A',
            'bed_number'         => 'BED-204',
            'assigned_doctor_id' => $this->doctor->id,
        ]);

        PatientAdmission::create([
            'patient_id'          => $this->inpatient->id,
            'admission_no'        => $this->inpatient->admission_no,
            'status'              => PatientAdmission::STATUS_ADMITTED,
            'ward'                => 'Medical Ward 2A',
            'bed_number'          => 'BED-204',
            'attending_doctor_id' => $this->doctor->id,
            'admitted_at'         => now()->subDay(),
        ]);

        $this->outpatient = Patient::create([
            'patient_no'         => 'PAT-POSRX-OUT-' . rand(10000, 99999),
            'first_name'         => 'Marisol',
            'last_name'          => 'Bautista',
            'date_of_birth'      => '1990-09-12',
            'gender'             => 'Female',
            'patient_type'       => 'Outpatient',
            'admission_status'   => null,
            'ward'               => null,
            'bed_number'         => null,
            'assigned_doctor_id' => $this->doctor->id,
        ]);
    }

    protected function createUserWithRole(string $roleSlug): User
    {
        $user = User::create([
            'name'        => 'Test ' . ucfirst($roleSlug) . ' ' . Str::random(4),
            'email'       => "{$roleSlug}_posrx_" . uniqid() . '@hospital.test',
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . strtoupper(Str::random(8)),
            'department'  => 'Pharmacy',
            'status'      => 'active',
        ]);

        $role = Role::where('slug', $roleSlug)->first();
        if ($role) {
            $user->roles()->attach($role->id);
        }

        return $user;
    }

    public function test_01_dispense_from_pending_prescription_preloads_pos_with_correct_patient_classification_and_cart(): void
    {
        // Doctor submits Outpatient prescription
        $this->actingAs($this->doctor)->post(route('pharmacy.prescriptions.store'), [
            'patient_id' => $this->outpatient->id,
            'diagnosis'  => 'Acute Pharyngitis',
            'items'      => [
                [
                    'medication_name' => 'Paracetamol 500mg Tablet',
                    'dosage'          => '500mg',
                    'route'           => 'Oral',
                    'frequency'       => 'Q6H',
                    'duration'        => '3 days',
                    'quantity'        => 8,
                ],
            ],
        ])->assertRedirect(route('pharmacy.prescriptions.index'));

        $rxOut = Prescription::where('patient_id', $this->outpatient->id)->latest('id')->firstOrFail();

        // Opening Pending prescription shows Dispense in Pharmacy POS action
        $showRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.prescriptions.show', $rxOut));
        $showRes->assertStatus(200);
        $showRes->assertSee(route('pharmacy.pos.index', ['prescription_id' => $rxOut->id, 'dispense' => 1]));

        // Clicking Dispense opens existing Pharmacy POS with preloaded cart, Rx ID/No, patient info, and Outpatient mode
        $posOutRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.pos.index', [
            'prescription_id' => $rxOut->id,
            'dispense'        => 1,
        ]));
        $posOutRes->assertStatus(200);
        $posOutRes->assertSee($rxOut->prescription_no);
        $posOutRes->assertSee('Marisol Bautista');
        $posOutRes->assertSee('Paracetamol 500mg Tablet');
        $posOutRes->assertSee('value="Outpatient"', false);
        $posOutRes->assertSee('id="posFormRecordDispensing" value="1"', false);
        // All 3 POS transaction types remain preserved in the POS UI
        $posOutRes->assertSee('Walk-in Sale');
        $posOutRes->assertSee('Outpatient');
        $posOutRes->assertSee('Inpatient');

        // Doctor submits Inpatient prescription -> POS auto-selects Inpatient + Hospital Billing
        $this->actingAs($this->doctor)->post(route('pharmacy.prescriptions.store'), [
            'patient_id' => $this->inpatient->id,
            'diagnosis'  => 'Community-Acquired Pneumonia',
            'items'      => [
                [
                    'medication_name' => 'Amoxicillin 500mg Capsule',
                    'dosage'          => '500mg',
                    'route'           => 'Oral',
                    'frequency'       => 'TID',
                    'duration'        => '5 days',
                    'quantity'        => 6,
                ],
            ],
        ])->assertRedirect(route('pharmacy.prescriptions.index'));

        $rxIn = Prescription::where('patient_id', $this->inpatient->id)->latest('id')->firstOrFail();

        $posInRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.pos.index', [
            'prescription_id' => $rxIn->id,
            'dispense'        => 1,
        ]));
        $posInRes->assertStatus(200);
        $posInRes->assertSee($rxIn->prescription_no);
        $posInRes->assertSee('Arturo Mendoza');
        $posInRes->assertSee('Amoxicillin 500mg Capsule');
        $posInRes->assertSee('value="Inpatient"', false);
        $posInRes->assertSee('value="Hospital Billing"', false);
    }

    public function test_02_prescription_linked_pos_cannot_be_converted_to_walkin_sale(): void
    {
        $rx = Prescription::create([
            'prescription_no' => 'RX-LOCK-' . strtoupper(Str::random(6)),
            'patient_id'      => $this->outpatient->id,
            'doctor_id'       => $this->doctor->id,
            'diagnosis'       => 'Fever',
            'status'          => Prescription::STATUS_PENDING,
            'prescribed_at'   => now(),
        ]);
        $item = PrescriptionItem::create([
            'prescription_id' => $rx->id,
            'medication_name' => 'Paracetamol 500mg Tablet',
            'dosage'          => '500mg',
            'frequency'       => 'Q6H',
            'duration'        => '3 days',
            'quantity'        => 6,
            'status'          => 'Pending',
        ]);

        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'         => 'walk_in',
            'patient_type'      => 'Outpatient',
            'prescription_id'   => $rx->id,
            'record_dispensing' => 1,
            'payment_method'    => 'Cash',
            'amount_tendered'   => 100.00,
            'idempotency_key'   => (string) Str::uuid(),
            'items'             => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 6,
                    'prescription_item_id' => $item->id,
                ],
            ],
        ]);

        $res->assertSessionHasErrors('sale_type');
        $this->assertEquals(0, PharmacyPosTransaction::where('prescription_id', $rx->id)->count());
        $this->assertEquals(0, DispensingRecord::where('prescription_item_id', $item->id)->count());
    }

    public function test_03_end_to_end_doctor_pharmacy_pos_partial_and_full_dispensing_with_single_inventory_deduction(): void
    {
        /** @var MedicationStockProviderInterface $stockProvider */
        $stockProvider = app(MedicationStockProviderInterface::class);
        $getStock = fn () => collect($stockProvider->getAllMedicationStock())
            ->firstWhere('medicationName', 'Paracetamol 500mg Tablet')
            ->availableQuantity;

        $initialStock = $getStock();

        // 1. Doctor creates a prescription for 10 tablets
        $this->actingAs($this->doctor)->post(route('pharmacy.prescriptions.store'), [
            'patient_id' => $this->outpatient->id,
            'diagnosis'  => 'Viral Fever',
            'items'      => [
                [
                    'medication_name' => 'Paracetamol 500mg Tablet',
                    'dosage'          => '500mg',
                    'route'           => 'Oral',
                    'frequency'       => 'Q6H',
                    'duration'        => '3 days',
                    'quantity'        => 10,
                ],
            ],
        ]);

        $rx   = Prescription::where('patient_id', $this->outpatient->id)->latest('id')->firstOrFail();
        $item = $rx->items()->firstOrFail();
        $this->assertEquals(Prescription::STATUS_PENDING, $rx->status);

        // 2. Pharmacist performs PARTIAL dispensing via POS (4 of 10 units)
        $partialKey = (string) Str::uuid();
        $res1 = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'         => 'prescription',
            'patient_type'      => 'Outpatient',
            'patient_id'        => $this->outpatient->id,
            'prescription_id'   => $rx->id,
            'record_dispensing' => 1,
            'payment_method'    => 'Cash',
            'amount_tendered'   => 100.00,
            'idempotency_key'   => $partialKey,
            'items'             => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 4,
                    'prescription_item_id' => $item->id,
                ],
            ],
        ]);

        $txn1 = PharmacyPosTransaction::where('idempotency_key', $partialKey)->firstOrFail();
        $res1->assertRedirect(route('pharmacy.pos.receipt', $txn1));

        // Verify: POS txn saved, DispensingRecord linked, stock deducted ONCE (-4), Rx stays Pending with 6 remaining!
        $rx->refresh();
        $item->refresh();
        $this->assertEquals(Prescription::STATUS_PENDING, $rx->status);
        $this->assertTrue($rx->has_partial_dispensing);
        $this->assertEquals(4, $item->dispensed_quantity);
        $this->assertEquals(6, $item->remaining_quantity);
        $this->assertEquals($initialStock - 4, $getStock());
        $this->assertDatabaseHas('dispensing_records', [
            'prescription_item_id'        => $item->id,
            'pharmacy_pos_transaction_id' => $txn1->id,
            'quantity_dispensed'          => 4,
        ]);

        // Simplified details page for partially dispensed Rx shows Pending, dispensed qty (4), remaining qty (6), and Dispense in POS
        $partialShow = $this->actingAs($this->pharmacist)->get(route('pharmacy.prescriptions.show', $rx));
        $partialShow->assertStatus(200);
        $partialShow->assertSee('Pending');
        $partialShow->assertSee('4 unit(s)');
        $partialShow->assertSee('6 unit(s)');
        $partialShow->assertSee('Dispense in Pharmacy POS');

        // 3. Attempting to dispense 7 more (exceeds remaining 6) is blocked
        $overRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'         => 'prescription',
            'patient_type'      => 'Outpatient',
            'patient_id'        => $this->outpatient->id,
            'prescription_id'   => $rx->id,
            'record_dispensing' => 1,
            'payment_method'    => 'Cash',
            'amount_tendered'   => 100.00,
            'idempotency_key'   => (string) Str::uuid(),
            'items'             => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 7,
                    'prescription_item_id' => $item->id,
                ],
            ],
        ]);
        $overRes->assertSessionHasErrors('items');
        $this->assertEquals($initialStock - 4, $getStock());

        // 4. Pharmacist completes remaining dispensing via POS (6 of 6 units)
        $finalKey = (string) Str::uuid();
        $res2 = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'         => 'prescription',
            'patient_type'      => 'Outpatient',
            'patient_id'        => $this->outpatient->id,
            'prescription_id'   => $rx->id,
            'record_dispensing' => 1,
            'payment_method'    => 'Cash',
            'amount_tendered'   => 100.00,
            'idempotency_key'   => $finalKey,
            'items'             => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 6,
                    'prescription_item_id' => $item->id,
                ],
            ],
        ]);

        $txn2 = PharmacyPosTransaction::where('idempotency_key', $finalKey)->firstOrFail();
        $res2->assertRedirect(route('pharmacy.pos.receipt', $txn2));

        // Verify: Rx is now Dispensed, total stock deduction is exact (-10), 2 linked DispensingRecords exist
        $rx->refresh();
        $item->refresh();
        $this->assertEquals(Prescription::STATUS_DISPENSED, $rx->status);
        $this->assertEquals(10, $item->dispensed_quantity);
        $this->assertEquals(0, $item->remaining_quantity);
        $this->assertEquals($initialStock - 10, $getStock());
        $this->assertEquals(2, DispensingRecord::where('prescription_item_id', $item->id)->count());

        // 5. Duplicate dispensing after completion is blocked (both via POS and standalone DispensingController)
        $dupPos = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'         => 'prescription',
            'patient_type'      => 'Outpatient',
            'patient_id'        => $this->outpatient->id,
            'prescription_id'   => $rx->id,
            'record_dispensing' => 1,
            'payment_method'    => 'Cash',
            'amount_tendered'   => 50.00,
            'idempotency_key'   => (string) Str::uuid(),
            'items'             => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 1,
                    'prescription_item_id' => $item->id,
                ],
            ],
        ]);
        $dupPos->assertSessionHasErrors('prescription_id');
        $this->assertEquals($initialStock - 10, $getStock());

        // 6. Simplified prescription detail page reflects Dispensed status, quantity dispensed, and pharmacist without POS clutter
        $detailRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.prescriptions.show', $rx));
        $detailRes->assertStatus(200);
        $detailRes->assertSee('Dispensing Status');
        $detailRes->assertSee('10 of 10 unit(s)');
        $detailRes->assertSee($this->pharmacist->name);
        $detailRes->assertDontSee('Related POS Transactions');
        $detailRes->assertDontSee('Available Stock');
    }

    public function test_04_inpatient_prescription_dispensed_via_pos_forwards_hospital_billing_and_updates_status(): void
    {
        /** @var MedicationStockProviderInterface $stockProvider */
        $stockProvider = app(MedicationStockProviderInterface::class);
        $getStock = fn () => collect($stockProvider->getAllMedicationStock())
            ->firstWhere('medicationName', 'Amoxicillin 500mg Capsule')
            ->availableQuantity;

        $initialStock = $getStock();

        $rx = Prescription::create([
            'prescription_no' => 'RX-INPPOS-' . strtoupper(Str::random(6)),
            'patient_id'      => $this->inpatient->id,
            'doctor_id'       => $this->doctor->id,
            'diagnosis'       => 'Post-Op Prophylaxis',
            'status'          => Prescription::STATUS_PENDING,
            'prescribed_at'   => now(),
        ]);
        $item = PrescriptionItem::create([
            'prescription_id' => $rx->id,
            'medication_name' => 'Amoxicillin 500mg Capsule',
            'dosage'          => '500mg',
            'frequency'       => 'TID',
            'duration'        => '3 days',
            'quantity'        => 5,
            'status'          => 'Pending',
        ]);

        $key = (string) Str::uuid();
        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'         => 'prescription',
            'patient_type'      => 'Inpatient',
            'patient_id'        => $this->inpatient->id,
            'prescription_id'   => $rx->id,
            'record_dispensing' => 1,
            'payment_method'    => 'Hospital Billing',
            'idempotency_key'   => $key,
            'items'             => [
                [
                    'medicine_code'        => 'MED-002',
                    'medication_name'      => 'Amoxicillin 500mg Capsule',
                    'quantity'             => 5,
                    'prescription_item_id' => $item->id,
                ],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $res->assertRedirect(route('pharmacy.pos.receipt', $txn));

        $this->assertEquals('Inpatient', $txn->patient_type);
        $this->assertEquals('Hospital Billing', $txn->payment_method);
        $this->assertEquals(Prescription::STATUS_DISPENSED, $rx->fresh()->status);
        $this->assertEquals($initialStock - 5, $getStock());
        $this->assertDatabaseHas('pharmacy_billing_forwardings', [
            'pharmacy_pos_transaction_id' => $txn->id,
            'patient_id'                  => $this->inpatient->id,
        ]);
        $this->assertDatabaseHas('dispensing_records', [
            'prescription_item_id'        => $item->id,
            'pharmacy_pos_transaction_id' => $txn->id,
            'quantity_dispensed'          => 5,
        ]);
    }

    public function test_05_payment_only_pos_checkout_separates_payment_from_physical_dispensing_and_enforces_pricing_and_stock(): void
    {
        /** @var MedicationStockProviderInterface $stockProvider */
        $stockProvider = app(MedicationStockProviderInterface::class);
        $stockItem = collect($stockProvider->getAllMedicationStock())
            ->firstWhere('medicationName', 'Paracetamol 500mg Tablet');
        $availableStock = (int) $stockItem->availableQuantity;

        $rx = Prescription::create([
            'prescription_no' => 'RX-PAYONLY-' . strtoupper(Str::random(6)),
            'patient_id'      => $this->outpatient->id,
            'doctor_id'       => $this->doctor->id,
            'diagnosis'       => 'Tension Headache',
            'status'          => Prescription::STATUS_PENDING,
            'prescribed_at'   => now(),
        ]);
        $item = PrescriptionItem::create([
            'prescription_id' => $rx->id,
            'medication_name' => 'Paracetamol 500mg Tablet',
            'dosage'          => '500mg',
            'frequency'       => 'Q6H',
            'duration'        => '3 days',
            'quantity'        => 6,
            'status'          => 'Pending',
        ]);

        // 1. Quantity exceeding available stock is blocked
        $stockErr = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'         => 'prescription',
            'patient_type'      => 'Outpatient',
            'patient_id'        => $this->outpatient->id,
            'prescription_id'   => $rx->id,
            'record_dispensing' => 1,
            'payment_method'    => 'Cash',
            'amount_tendered'   => 999999.00,
            'idempotency_key'   => (string) Str::uuid(),
            'items'             => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => $availableStock + 50,
                    'prescription_item_id' => $item->id,
                ],
            ],
        ]);
        $stockErr->assertSessionHasErrors('items');

        // 2. Payment-only POS checkout (record_dispensing = 0) ignores tampered client price
        //    and does NOT mark prescription Dispensed or fabricate DispensingRecord
        $key = (string) Str::uuid();
        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'         => 'prescription',
            'patient_type'      => 'Outpatient',
            'patient_id'        => $this->outpatient->id,
            'prescription_id'   => $rx->id,
            'record_dispensing' => 0,
            'payment_method'    => 'Cash',
            'amount_tendered'   => 500.00,
            'idempotency_key'   => $key,
            'items'             => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 6,
                    'unit_price'           => 0.01, // Tampered client price must be ignored
                    'prescription_item_id' => $item->id,
                ],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $res->assertRedirect(route('pharmacy.pos.receipt', $txn));

        // Server-side authorized pricing enforced (> 0.06)
        $this->assertGreaterThan(1.00, (float) $txn->grand_total);
        // Payment completion did NOT assume physical dispensing
        $this->assertEquals(Prescription::STATUS_PENDING, $rx->fresh()->status);
        $this->assertEquals(0, DispensingRecord::where('prescription_item_id', $item->id)->count());
    }
}

