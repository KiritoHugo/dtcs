<?php

namespace Tests\Feature;

use App\Models\DispensingRecord;
use App\Models\Patient;
use App\Models\PharmacyDiscountAdjustment;
use App\Models\PharmacyPosTransaction;
use App\Models\PharmacyReplenishmentRequest;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Role;
use App\Models\User;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class PharmacyPmsWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $pharmacist;
    protected User $doctorA;
    protected User $doctorB;
    protected User $admin;
    protected User $radTech;
    protected Patient $patientA;
    protected Patient $patientB;

    protected static bool $pmsSchemaMigrated = false;

    protected function setUpTraits()
    {
        if (! static::$pmsSchemaMigrated) {
            $migration1 = include base_path('database/migrations/2026_11_08_000001_pms_pos_and_workflow_additive.php');
            $migration1->up();
            $adjMigPath = base_path('database/migrations/2026_11_13_000001_create_pharmacy_stock_adjustments_table.php');
            if (file_exists($adjMigPath)) {
                $migration2 = include $adjMigPath;
                $migration2->up();
            }
            $salesMigPath = base_path('database/migrations/2026_11_15_000001_pms_sales_transactions_and_discounts_additive.php');
            if (file_exists($salesMigPath)) {
                $migration3 = include $salesMigPath;
                $migration3->up();
            }
            $catalogMigPath = base_path('database/migrations/2026_11_15_000002_create_pms_product_catalog_and_pricing_tables.php');
            if (file_exists($catalogMigPath)) {
                $migration4 = include $catalogMigPath;
                $migration4->up();
            }
            $decisionMigPath = base_path('database/migrations/2026_11_18_000001_pms_pos_decision_billing_pricing_orders_additive.php');
            if (file_exists($decisionMigPath)) {
                $migration5 = include $decisionMigPath;
                $migration5->up();
            }
            $remedMigPath = base_path('database/migrations/2026_11_18_000002_pms_remediation_inventory_batches_movements_and_fks_additive.php');
            if (file_exists($remedMigPath)) {
                $migration6 = include $remedMigPath;
                $migration6->up();
            }
            static::$pmsSchemaMigrated = true;
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->pharmacist = $this->createUserWithRole('pharmacist');
        $this->doctorA    = $this->createUserWithRole('doctor');
        $this->doctorB    = $this->createUserWithRole('doctor');
        $this->admin      = $this->createUserWithRole('admin');
        $this->radTech    = $this->createUserWithRole('rad-tech');

        $this->patientA = Patient::create([
            'patient_no'         => 'PAT-PMS-' . rand(10000, 99999),
            'first_name'         => 'Elena',
            'last_name'          => 'Santos',
            'date_of_birth'      => '1955-05-15',
            'gender'             => 'Female',
            'patient_type'       => 'Inpatient',
            'admission_status'   => 'Admitted',
            'admission_no'       => 'ADM-PMS-2026-001',
            'admitted_at'        => now()->subDay(),
            'ward'               => 'Ward 3B',
            'bed_number'         => 'Bed 12',
            'assigned_doctor_id' => $this->doctorA->id,
        ]);

        $this->patientB = Patient::create([
            'patient_no'         => 'PAT-PMS-' . rand(10000, 99999),
            'first_name'         => 'Marco',
            'last_name'          => 'Reyes',
            'date_of_birth'      => '1950-09-20',
            'gender'             => 'Male',
            'patient_type'       => 'Outpatient',
            'assigned_doctor_id' => $this->doctorB->id,
        ]);
    }

    protected function createUserWithRole(string $roleSlug): User
    {
        $user = User::create([
            'name'        => 'Test ' . ucfirst($roleSlug) . ' ' . Str::random(4),
            'email'       => "{$roleSlug}_" . uniqid() . '@hospital.test',
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . rand(10000, 99999),
            'department'  => 'Pharmacy & Clinical',
        ]);
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user;
    }

    protected function createSamplePrescription(User $doctor, Patient $patient, string $status = 'Pending'): Prescription
    {
        $rx = Prescription::create([
            'prescription_no' => 'RX-TEST-' . strtoupper(Str::random(6)),
            'patient_id'      => $patient->id,
            'doctor_id'       => $doctor->id,
            'diagnosis'       => 'Acute Bacterial Pharyngitis',
            'notes'           => 'Take after meals.',
            'status'          => $status,
            'prescribed_at'   => now(),
        ]);

        PrescriptionItem::create([
            'prescription_id' => $rx->id,
            'medication_name' => 'Paracetamol 500mg Tablet',
            'dosage'          => '500mg',
            'frequency'       => 'Every 6 hours',
            'route'           => 'Oral',
            'duration'        => '5 days',
            'quantity'        => 10,
            'instructions'    => 'For fever',
        ]);

        return $rx->fresh(['items', 'patient', 'doctor']);
    }

    // ═══════════════════════════════════════════════════════════════
    // 1. PHARMACY DASHBOARD & SIDEBAR NAVIGATION
    // ═══════════════════════════════════════════════════════════════

    public function test_pharmacy_dashboard_scorecards_filters_and_sidebar_navigation(): void
    {
        $rx = $this->createSamplePrescription($this->doctorA, $this->patientA, 'Pending');

        $response = $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.dashboard', [
                'date_from' => now()->subDays(7)->toDateString(),
                'date_to'   => now()->toDateString(),
            ]));

        $response->assertStatus(200);
        // Core scorecards & stock directory headers
        $response->assertSee('Pending Prescriptions');
        $response->assertSee('Partial Fulfillment');
        $response->assertSee('Total Dispensed');
        $response->assertSee('Dispensed Today');
        $response->assertSee('Sales Today');
        $response->assertSee('Pharmacy Stock Directory');
        $response->assertSee('Out-of-Stock Medicines');
        $response->assertSee('Near-Expiry Medicines');
        $response->assertDontSee('Low Stock Alert');

        // Pharmacist Sidebar required links
        $response->assertSee('Pharmacy Dashboard');
        $response->assertSee('Prescription Management');
        $response->assertSee('Point of Sale');
        $response->assertSee('SALES & TRANSACTIONS', false);
        $response->assertSee('Sales Records');
        $response->assertSee('Outpatient Transactions');
        $response->assertSee('Inpatient Transactions');
        $response->assertSee('Discounts & Adjustments', false);
        $response->assertSee('Stock Monitoring');
        $response->assertSee('Supply Requests');
        $response->assertDontSee('id="grp-pms-supply-requests"', false);
        $response->assertDontSee('Inventory Counts');
        $response->assertDontSee('Stock Adjustments');
        $response->assertDontSee('Stock Movement History');
        $response->assertSee('Pharmacy Reports');

        // Unauthorized role blocked
        $this->actingAs($this->radTech)
            ->get(route('pharmacy.dashboard'))
            ->assertStatus(403);
    }

    // ═══════════════════════════════════════════════════════════════
    // 2. PRESCRIPTION MANAGEMENT & DISPENSING WORKFLOW
    // ═══════════════════════════════════════════════════════════════

    public function test_prescription_verification_rejection_partial_and_complete_dispensing(): void
    {
        $rx = $this->createSamplePrescription($this->doctorA, $this->patientA, 'Pending');
        $rxItem = $rx->items->first();

        // 1. Optional safety review notes keep prescription Pending (no separate Verified status)
        $verifyRes = $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.prescriptions.verify', $rx), [
                'verification_notes' => 'Dosage and renal function checked; safe to dispense.',
            ]);
        $verifyRes->assertRedirect();
        $rx->refresh();
        $this->assertEquals('Pending', $rx->status);
        $this->assertEquals('Dosage and renal function checked; safe to dispense.', $rx->verification_notes);

        // 2. Cannot over-dispense beyond prescribed quantity (10)
        $overDispense = $this->actingAs($this->pharmacist)
            ->from(route('pharmacy.dispensing.create', ['prescription_id' => $rx->id]))
            ->post(route('pharmacy.dispensing.store'), [
                'prescription_id' => $rx->id,
                'items'           => [
                    [
                        'prescription_item_id' => $rxItem->id,
                        'quantity_dispensed'   => 15,
                    ],
                ],
            ]);
        $overDispense->assertSessionHas('error');
        $this->assertEquals(0, DispensingRecord::where('prescription_item_id', $rxItem->id)->count());

        // 3. Partial dispensing directly from Pending (dispense 4 of 10) -> status remains 'Pending' with accurate history
        $partialRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.dispensing.store'), [
                'prescription_id' => $rx->id,
                'items'           => [
                    [
                        'prescription_item_id' => $rxItem->id,
                        'quantity_dispensed'   => 4,
                        'notes'                => 'Initial inpatient dose',
                    ],
                ],
            ]);
        $partialRes->assertRedirect();
        $rx->refresh();
        $this->assertEquals('Pending', $rx->status);
        $this->assertTrue($rx->has_partial_dispensing);
        $this->assertEquals(4, $rxItem->fresh()->dispensed_quantity);
        $this->assertEquals(6, $rxItem->fresh()->remaining_quantity);

        // 4. Complete remaining dispensing (dispense remaining 6 of 10) -> status becomes 'Dispensed'
        $completeRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.dispensing.store'), [
                'prescription_id' => $rx->id,
                'items'           => [
                    [
                        'prescription_item_id' => $rxItem->id,
                        'quantity_dispensed'   => 6,
                        'notes'                => 'Remaining balance dispensed',
                    ],
                ],
            ]);
        $completeRes->assertRedirect();
        $rx->refresh();
        $this->assertEquals('Dispensed', $rx->status);
        $this->assertEquals(0, $rxItem->fresh()->remaining_quantity);

        // 5. Pharmacy staff cannot reject/cancel a doctor's prescription; they must request clarification or place a dispensing hold instead
        $rxForClarification = $this->createSamplePrescription($this->doctorA, $this->patientA, 'Pending');
        $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.prescriptions.reject', $rxForClarification), [
                'action'           => 'Returned',
                'rejection_reason' => 'Clarify frequency for pediatric weight adjustment.',
            ])
            ->assertStatus(403);

        $clarifyRes = $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.prescriptions.clarification', $rxForClarification), [
                'clarification_reason' => 'Clarify frequency for pediatric weight adjustment.',
                'place_on_hold'        => 1,
            ]);
        $clarifyRes->assertRedirect();
        $rxForClarification->refresh();
        $this->assertEquals('Pending', $rxForClarification->status);
        $this->assertTrue($rxForClarification->isOnDispensingHold());
        $this->assertTrue($rxForClarification->hasOpenClarificationRequest());
        $this->assertEquals('Clarify frequency for pediatric weight adjustment.', $rxForClarification->clarification_reason);
    }

    public function test_doctor_patient_authorization_on_prescriptions(): void
    {
        $rxForPatientA = $this->createSamplePrescription($this->doctorA, $this->patientA, 'Pending');

        // Doctor A (assigned & prescribing doctor) can view
        $this->actingAs($this->doctorA)
            ->get(route('pharmacy.prescriptions.show', $rxForPatientA))
            ->assertStatus(200);

        // Doctor B (unrelated to Patient A) cannot view Patient A's prescription
        $this->actingAs($this->doctorB)
            ->get(route('pharmacy.prescriptions.show', $rxForPatientA))
            ->assertStatus(403);
    }

    // ═══════════════════════════════════════════════════════════════
    // 3. POINT OF SALE (POS) WORKFLOW
    // ═══════════════════════════════════════════════════════════════

    public function test_pos_walk_in_prescription_linked_vat_discounts_idempotency_and_void_refund(): void
    {
        // 1. Pharmacist can view POS page and filter by category/search
        $posPage = $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.pos.index', ['category' => 'Best Seller', 'search' => 'Paracetamol']));
        $posPage->assertStatus(200);
        $posPage->assertSee('Point of Sale');
        $posPage->assertSee('Paracetamol 500mg Tablet');

        // 2. Unauthorized roles cannot access POS
        $this->actingAs($this->doctorA)->get(route('pharmacy.pos.index'))->assertStatus(403);
        $this->actingAs($this->admin)->get(route('pharmacy.pos.index'))->assertStatus(403);

        // 3. Walk-in sale with Senior Citizen (20% VAT-exempt) discount & idempotency protection
        $idempotencyKey = (string) Str::uuid();
        $checkoutRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.pos.checkout'), [
                'sale_type'          => 'walk_in',
                'customer_name'      => 'Lola Maria Cruz',
                'discount_type'      => 'senior_citizen',
                'discount_reference' => 'OSCA-2026-8891',
                'payment_method'     => 'Cash',
                'amount_tendered'    => 500.00,
                'idempotency_key'    => $idempotencyKey,
                'items'              => [
                    [
                        'medication_name' => 'Paracetamol 500mg Tablet',
                        'quantity'        => 10,
                    ],
                ],
            ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $idempotencyKey)->first();
        $this->assertNotNull($txn);
        $checkoutRes->assertRedirect(route('pharmacy.pos.receipt', $txn));
        $this->assertEquals('Completed', $txn->status);
        $this->assertEquals('senior_citizen', $txn->discount_type);
        $this->assertEquals(0.00, (float) $txn->vat_amount); // Senior Citizen is VAT-exempt
        $this->assertGreaterThan(0, (float) $txn->discount_amount);

        // 4. Duplicate payment submission with same idempotency_key is blocked
        $dupRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.pos.checkout'), [
                'sale_type'       => 'walk_in',
                'customer_name'   => 'Lola Maria Cruz',
                'payment_method'  => 'Cash',
                'amount_tendered' => 500.00,
                'idempotency_key' => $idempotencyKey,
                'items'           => [
                    [
                        'medication_name' => 'Paracetamol 500mg Tablet',
                        'quantity'        => 10,
                    ],
                ],
            ]);
        $dupRes->assertSessionHas('error');
        $this->assertEquals(1, PharmacyPosTransaction::where('idempotency_key', $idempotencyKey)->count());

        // 5. Prescription-linked POS sale MUST NOT automatically mark the prescription as Dispensed
        $rx = $this->createSamplePrescription($this->doctorA, $this->patientA, 'Pending');
        $rxPosRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.pos.checkout'), [
                'sale_type'       => 'prescription',
                'prescription_id' => $rx->id,
                'payment_method'  => 'Hospital Billing',
                'idempotency_key' => (string) Str::uuid(),
                'items'           => [
                    [
                        'medication_name'      => 'Paracetamol 500mg Tablet',
                        'quantity'             => 5,
                        'prescription_item_id' => $rx->items->first()->id,
                    ],
                ],
            ]);

        $rxTxn = PharmacyPosTransaction::where('prescription_id', $rx->id)->first();
        $this->assertNotNull($rxTxn);
        $rxPosRes->assertRedirect(route('pharmacy.pos.receipt', $rxTxn));
        // CRITICAL INVARIANT: Prescription status remains 'Pending' until clinical dispensing is performed
        $this->assertEquals('Pending', $rx->fresh()->status);

        // 6. Void / Refund a completed POS transaction preserves record and logs reason
        $voidRes = $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.pos.void-refund', $rxTxn), [
                'action'      => 'Voided',
                'void_reason' => 'Customer requested quantity correction before pickup.',
            ]);
        $voidRes->assertRedirect();
        $this->assertEquals('Voided', $rxTxn->fresh()->status);
        $this->assertEquals('Customer requested quantity correction before pickup.', $rxTxn->fresh()->void_reason);
    }

    public function test_pos_patient_type_selection_and_patient_association_without_master_mutation(): void
    {
        // 1. Inpatient transaction associated with authorized patient record
        $originalPatientA = $this->patientA->fresh()->toArray();

        $idempotencyKey = (string) Str::uuid();
        $checkoutRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.pos.checkout'), [
                'sale_type'       => 'walk_in',
                'patient_type'    => 'Inpatient',
                'patient_id'      => $this->patientA->id,
                'customer_name'   => $this->patientA->full_name,
                'payment_method'  => 'Hospital Billing',
                'idempotency_key' => $idempotencyKey,
                'items'           => [
                    [
                        'medication_name' => 'Paracetamol 500mg Tablet',
                        'medicine_code'   => 'MED-001',
                        'quantity'        => 5,
                    ],
                ],
            ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $idempotencyKey)->first();
        $this->assertNotNull($txn);
        $checkoutRes->assertRedirect(route('pharmacy.pos.receipt', $txn));
        $this->assertEquals($this->patientA->id, $txn->patient_id);
        $this->assertEquals('Inpatient', $txn->patient_type);
        $this->assertEquals('Hospital Billing', $txn->payment_method);

        // Verify patient master record is unchanged (read-only master boundary)
        $this->assertEquals($originalPatientA['first_name'], $this->patientA->fresh()->first_name);
        $this->assertEquals($originalPatientA['last_name'], $this->patientA->fresh()->last_name);
        $this->assertEquals($originalPatientA['ward'], $this->patientA->fresh()->ward);
        $this->assertEquals($originalPatientA['bed_number'], $this->patientA->fresh()->bed_number);

        // 2. Outpatient walk-in transaction without patient master link
        $idempotencyKeyOut = (string) Str::uuid();
        $outpatientRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.pos.checkout'), [
                'sale_type'       => 'walk_in',
                'patient_type'    => 'Outpatient',
                'customer_name'   => 'Walk-In Customer Juan',
                'payment_method'  => 'Cash',
                'amount_tendered' => 200.00,
                'idempotency_key' => $idempotencyKeyOut,
                'items'           => [
                    [
                        'medication_name' => 'Paracetamol 500mg Tablet',
                        'medicine_code'   => 'MED-001',
                        'quantity'        => 2,
                    ],
                ],
            ]);

        $outTxn = PharmacyPosTransaction::where('idempotency_key', $idempotencyKeyOut)->first();
        $this->assertNotNull($outTxn);
        $this->assertNull($outTxn->patient_id);
        $this->assertEquals('Outpatient', $outTxn->patient_type);
        $this->assertEquals('Walk-In Customer Juan', $outTxn->customer_name);
    }

    public function test_pos_statutory_discounts_senior_pwd_solo_parent_and_employee(): void
    {
        // 1. PWD statutory discount (RA 10754): 12% VAT exempt + 20% discount on net base
        $pwdKey = (string) Str::uuid();
        $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.pos.checkout'), [
                'sale_type'          => 'walk_in',
                'customer_name'      => 'Maria Santos (PWD)',
                'discount_type'      => 'pwd',
                'discount_reference' => 'PWD-NCR-2026-0981',
                'payment_method'     => 'Cash',
                'amount_tendered'    => 1000.00,
                'idempotency_key'    => $pwdKey,
                'items'              => [
                    [
                        'medication_name' => 'Paracetamol 500mg Tablet',
                        'quantity'        => 10,
                    ],
                ],
            ]);

        $pwdTxn = PharmacyPosTransaction::where('idempotency_key', $pwdKey)->first();
        $this->assertNotNull($pwdTxn);
        $this->assertEquals('pwd', $pwdTxn->discount_type);
        $this->assertEquals('PWD-NCR-2026-0981', $pwdTxn->discount_reference);
        $this->assertEquals(0.00, (float) $pwdTxn->vat_amount); // VAT exempt
        $this->assertGreaterThan(0.00, (float) $pwdTxn->vat_exempt_sales);
        $this->assertGreaterThan(0.00, (float) $pwdTxn->discount_amount);

        // 2. Solo Parent statutory discount (RA 11861): 10% statutory discount
        $spKey = (string) Str::uuid();
        $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.pos.checkout'), [
                'sale_type'          => 'walk_in',
                'customer_name'      => 'Ana Reyes (Solo Parent)',
                'discount_type'      => 'solo_parent',
                'discount_reference' => 'SP-11861-2026-44',
                'payment_method'     => 'Cash',
                'amount_tendered'    => 1000.00,
                'idempotency_key'    => $spKey,
                'items'              => [
                    [
                        'medication_name' => 'Paracetamol 500mg Tablet',
                        'quantity'        => 10,
                    ],
                ],
            ]);

        $spTxn = PharmacyPosTransaction::where('idempotency_key', $spKey)->first();
        $this->assertNotNull($spTxn);
        $this->assertEquals('solo_parent', $spTxn->discount_type);
        $this->assertEquals('SP-11861-2026-44', $spTxn->discount_reference);
        $this->assertEquals(0.1000, (float) $spTxn->discount_rate);
        $this->assertEquals(8.50, (float) $spTxn->discount_amount); // 10 x 8.50 = 85.00 * 10% = 8.50
        $this->assertEquals(76.50, (float) $spTxn->grand_total);
    }

    public function test_pos_edit_order_item_variant_and_overselling_prevention(): void
    {
        // 1. Sell dosage variant (MED-007B: Losec 40mg vs MED-007: Losec 20mg)
        $variantKey = (string) Str::uuid();
        $res = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.pos.checkout'), [
                'sale_type'       => 'walk_in',
                'customer_name'   => 'Variant Test Customer',
                'payment_method'  => 'Cash',
                'amount_tendered' => 500.00,
                'idempotency_key' => $variantKey,
                'items'           => [
                    [
                        'medication_name' => 'Losec (Omeprazole 40mg)',
                        'medicine_code'   => 'MED-007B',
                        'quantity'        => 2,
                    ],
                ],
            ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $variantKey)->first();
        $this->assertNotNull($txn);
        $item = $txn->items->first();
        $this->assertEquals('MED-007B', $item->medicine_code);
        $this->assertEquals(55.00, (float) $item->unit_price);
        $this->assertEquals(110.00, (float) $item->line_subtotal);

        // 2. Overselling beyond available stock is blocked
        // Losec 40mg has available_quantity = 25
        $oversellRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.pos.checkout'), [
                'sale_type'       => 'walk_in',
                'customer_name'   => 'Oversell Test',
                'payment_method'  => 'Cash',
                'idempotency_key' => (string) Str::uuid(),
                'items'           => [
                    [
                        'medication_name' => 'Losec (Omeprazole 40mg)',
                        'medicine_code'   => 'MED-007B',
                        'quantity'        => 100, // exceeds 25
                    ],
                ],
            ]);

        $oversellRes->assertSessionHas('error');

        // 3. Purchasing an out-of-stock item is blocked (Cefalexin MED-018 has 0pcs stock)
        $outOfStockRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.pos.checkout'), [
                'sale_type'       => 'walk_in',
                'customer_name'   => 'Out of Stock Test',
                'payment_method'  => 'Cash',
                'idempotency_key' => (string) Str::uuid(),
                'items'           => [
                    [
                        'medication_name' => 'Cefalexin 500mg Capsule',
                        'medicine_code'   => 'MED-018',
                        'quantity'        => 1,
                    ],
                ],
            ]);

        $outOfStockRes->assertSessionHas('error');
    }

    // ═══════════════════════════════════════════════════════════════
    // 4. INVENTORY & STATIC DEMO LOW-STOCK REPLENISHMENT
    // ═══════════════════════════════════════════════════════════════

    public function test_inventory_pages_and_low_stock_replenishment_static_demo_workflow(): void
    {
        // 0. Ensure existing dispensing record exists to test movement ledger eager loading
        $rx = $this->createSamplePrescription($this->doctorA, $this->patientA, 'Dispensed');
        DispensingRecord::create([
            'prescription_item_id' => $rx->items->first()->id,
            'pharmacist_id'        => $this->pharmacist->id,
            'quantity_dispensed'   => 10,
            'lot_number'           => 'LOT-DISP-001',
            'expiry_date'          => now()->addYear()->toDateString(),
            'notes'                => 'Full dose dispensed',
            'dispensed_at'         => now(),
        ]);

        // 1. Pharmacist can view all 4 Inventory sub-pages
        $itemsPage = $this->actingAs($this->pharmacist)->get(route('pharmacy.inventory.items'));
        $itemsPage->assertStatus(200);
        $itemsPage->assertSee('Medicine Stock Directory');
        $itemsPage->assertSee('Stock Movement History');
        $this->actingAs($this->pharmacist)->get(route('pharmacy.inventory.purchase-orders'))->assertStatus(200)->assertSee('Purchase Orders');
        $this->actingAs($this->pharmacist)->get(route('pharmacy.inventory.counts'))->assertStatus(200)->assertSee('Inventory Counts');
        $this->actingAs($this->pharmacist)->get(route('pharmacy.inventory.adjustments'))->assertStatus(200)->assertSee('Stock Adjustments');

        // 2. Capture initial stock quantities from MedicationStockProviderInterface
        /** @var MedicationStockProviderInterface $stockProvider */
        $stockProvider = app(MedicationStockProviderInterface::class);
        $beforeStock = collect($stockProvider->getAllMedicationStock())->pluck('availableQuantity', 'medicationName')->all();

        // 3. View Replenishment Demo page — verify required demo banners
        $demoPage = $this->actingAs($this->pharmacist)->get(route('pharmacy.inventory.replenishment.index'));
        $demoPage->assertStatus(200);
        $demoPage->assertSee('Demo / Not Transmitted');
        $demoPage->assertSee('Static Demonstration Only');

        // 4. Submit a simulated low-stock replenishment request
        $storeRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.inventory.replenishment.store'), [
                'requesting_department' => 'Main Hospital Pharmacy (DTCS-PHARM-MAIN)',
                'priority'              => 'Urgent',
                'status'                => 'Submitted (Demo)',
                'notes'                 => 'Simulated demo restock for low-stock respiratory and analgesic items.',
                'items'                 => [
                    [
                        'medication_name'    => 'Solmoux 500mg Capsule',
                        'medicine_code'      => 'MED-002',
                        'current_stock'      => 15,
                        'reorder_level'      => 20,
                        'requested_quantity' => 100,
                        'unit'               => 'capsule',
                    ],
                ],
            ]);
        $storeRes->assertRedirect(route('pharmacy.inventory.replenishment.index'));

        $demoReq = PharmacyReplenishmentRequest::latest('id')->first();
        $this->assertNotNull($demoReq);
        $this->assertTrue($demoReq->is_demo);
        $this->assertEquals('Submitted (Demo)', $demoReq->status);

        // 5. Transition simulated status to 'Acknowledged (Demo)'
        $statusRes = $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.inventory.replenishment.status', $demoReq), [
                'status' => 'Acknowledged (Demo)',
            ]);
        $statusRes->assertRedirect();
        $this->assertEquals('Acknowledged (Demo)', $demoReq->fresh()->status);

        // 6. Verify actual inventory stock quantities were NOT modified by the demo request
        $afterStock = collect($stockProvider->getAllMedicationStock())->pluck('availableQuantity', 'medicationName')->all();
        $this->assertEquals($beforeStock, $afterStock);
    }

    // ═══════════════════════════════════════════════════════════════
    // 5. PHARMACY REPORTS
    // ═══════════════════════════════════════════════════════════════

    public function test_pharmacy_reports_financial_summary_discounts_voids_and_role_access(): void
    {
        // Create a POS sale so Financial Summary has live numbers
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'customer_name'   => 'Report Test Customer',
            'discount_type'   => 'employee',
            'payment_method'  => 'Card',
            'idempotency_key' => (string) Str::uuid(),
            'items'           => [
                [
                    'medication_name' => 'Paracetamol 500mg Tablet',
                    'quantity'        => 4,
                ],
            ],
        ]);

        $reportRes = $this->actingAs($this->pharmacist)
            ->get(route('reports.pharmacy.activity', [
                'date_from' => now()->startOfMonth()->toDateString(),
                'date_to'   => now()->toDateString(),
            ]));

        $reportRes->assertStatus(200);
        $reportRes->assertSee('Financial Summary (Pharmacy POS)');
        $reportRes->assertSee('Gross Sales');
        $reportRes->assertSee('Net Sales (Completed Revenue)');
        $reportRes->assertSee('VAT Collected');
        $reportRes->assertSee('Payment Method Breakdown');
        $reportRes->assertSee('Sales by Medicine');
        $reportRes->assertSee('Sales by Pharmacist');
        $reportRes->assertSee('Discount Report');
        $reportRes->assertSee('Refund & Void Report');
        $reportRes->assertSee('Inventory & Medicine Expiry Reports');

        // Unauthorized role cannot access pharmacy reports
        $this->actingAs($this->radTech)
            ->get(route('reports.pharmacy.activity'))
            ->assertStatus(403);
    }

    public function test_pos_proceed_payment_receipt_print_and_live_stock_monitoring_deduction(): void
    {
        // 1. Pharmacist opens POS page and modal contains tender and payment controls
        $posView = $this->actingAs($this->pharmacist)->get(route('pharmacy.pos.index'));
        $posView->assertStatus(200);
        $posView->assertSee('Point of Sale');
        $posView->assertSee('paymentModal');
        $posView->assertSee('confirmPayment');
        $posView->assertSee('recentReceiptsModal');

        // 2. Capture initial stock before transaction
        /** @var MedicationStockProviderInterface $stockProvider */
        $stockProvider = app(MedicationStockProviderInterface::class);
        $initialMed = collect($stockProvider->getAllMedicationStock())
            ->firstWhere('medicationName', 'Paracetamol 500mg Tablet');
        $this->assertNotNull($initialMed);
        $initialQty = $initialMed->availableQuantity;

        // 3. Process walk-in checkout without selecting prior patient type (proceed to payment defaults to outpatient)
        $idempotencyKey = (string) Str::uuid();
        $checkout = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'customer_name'   => 'Walk-In Customer Maria',
            'patient_type'    => 'Outpatient',
            'payment_method'  => 'Cash',
            'amount_tendered' => 100.00,
            'idempotency_key' => $idempotencyKey,
            'items'           => [
                [
                    'medication_name' => 'Paracetamol 500mg Tablet',
                    'quantity'        => 6,
                ],
            ],
        ]);

        $txn = PharmacyPosTransaction::where('idempotency_key', $idempotencyKey)->first();
        $this->assertNotNull($txn);
        $this->assertEquals('Completed', $txn->status);
        $checkout->assertRedirect(route('pharmacy.pos.receipt', $txn));

        // 4. View Official Printable Receipt
        $receiptView = $this->actingAs($this->pharmacist)->get(route('pharmacy.pos.receipt', $txn));
        $receiptView->assertStatus(200);
        $receiptView->assertSee('OFFICIAL RECEIPT');
        $receiptView->assertSee($txn->transaction_number);
        $receiptView->assertSee('Paracetamol 500mg Tablet');
        $receiptView->assertSee('Print Official Receipt');
        $receiptView->assertSee('Back to POS');
        $receiptView->assertSee('@media print');

        // 5. Stock monitoring reflects live deduction in real time
        $updatedMed = collect($stockProvider->getAllMedicationStock())
            ->firstWhere('medicationName', 'Paracetamol 500mg Tablet');
        $this->assertEquals($initialQty - 6, $updatedMed->availableQuantity);

        // 6. Stock monitoring view shows updated stock and POS movement history
        $stockView = $this->actingAs($this->pharmacist)->get(route('pharmacy.inventory.items'));
        $stockView->assertStatus(200);
        $stockView->assertSee('Stock Monitoring');
        $stockView->assertSee('Stock Movement History');
        $stockView->assertSee($txn->transaction_number);
    }

    public function test_stock_monitoring_real_time_adjustments_restock_and_catalog_updates(): void
    {
        /** @var MedicationStockProviderInterface $stockProvider */
        $stockProvider = app(MedicationStockProviderInterface::class);

        // 1. Capture base quantity of Paracetamol 500mg Tablet
        $initialMed = collect($stockProvider->getAllMedicationStock())
            ->firstWhere('medicationName', 'Paracetamol 500mg Tablet');
        $this->assertNotNull($initialMed);
        $baseQty = $initialMed->availableQuantity;

        // 2. Perform Quick Restock (+50 units)
        $restockRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.inventory.adjust'), [
                'medication_name' => 'Paracetamol 500mg Tablet',
                'medicine_code'   => 'MED-001',
                'quantity_delta'  => 50,
                'adjustment_type' => 'Restock / Delivery',
                'lot_number'      => 'LOT-RESTOCK-999',
                'expiry_date'     => date('Y-m-d', strtotime('+24 months')),
                'reason'          => 'Emergency delivery from Central Supply',
            ]);

        $restockRes->assertRedirect();
        $restockRes->assertSessionHas('success');

        // Verify stock provider now reflects +50 units
        $afterRestockMed = collect($stockProvider->getAllMedicationStock())
            ->firstWhere('medicationName', 'Paracetamol 500mg Tablet');
        $this->assertEquals($baseQty + 50, $afterRestockMed->availableQuantity);
        $this->assertEquals('LOT-RESTOCK-999', $afterRestockMed->lotNumber);

        // 3. Perform Quarantine Deduction (-5 units for damaged blister packs)
        $quarantineRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.inventory.adjust'), [
                'medication_name' => 'Paracetamol 500mg Tablet',
                'medicine_code'   => 'MED-001',
                'quantity_delta'  => -5,
                'adjustment_type' => 'Quarantine / Damaged',
                'reason'          => 'Damaged packaging discovered during cycle count',
            ]);

        $quarantineRes->assertRedirect();
        $quarantineRes->assertSessionHas('success');

        // Verify stock provider now reflects +45 net delta
        $afterQuarantineMed = collect($stockProvider->getAllMedicationStock())
            ->firstWhere('medicationName', 'Paracetamol 500mg Tablet');
        $this->assertEquals($baseQty + 45, $afterQuarantineMed->availableQuantity);

        // 4. Verify Stock Monitoring and Adjustments views display the new movements
        $itemsView = $this->actingAs($this->pharmacist)->get(route('pharmacy.inventory.items'));
        $itemsView->assertStatus(200);
        $itemsView->assertSee('Stock Monitoring');
        $itemsView->assertSee('Inventory Items');
        $itemsView->assertSee('Restock / Delivery');

        $adjustmentsView = $this->actingAs($this->pharmacist)->get(route('pharmacy.inventory.adjustments'));
        $adjustmentsView->assertStatus(200);
        $adjustmentsView->assertSee('Stock Adjustment Ledger');
        $adjustmentsView->assertSee('Emergency delivery from Central Supply');
        $adjustmentsView->assertSee('Restock / Delivery');
        $adjustmentsView->assertSee('Quarantine / Damaged');

        // 5. Unauthorized role (RadTech) cannot post stock adjustments
        $this->actingAs($this->radTech)
            ->post(route('pharmacy.inventory.adjust'), [
                'medication_name' => 'Paracetamol 500mg Tablet',
                'quantity_delta'  => 10,
                'adjustment_type' => 'Restock / Delivery',
            ])
            ->assertStatus(403);
    }

    // ═══════════════════════════════════════════════════════════════
    // 6. SALES RECORDS, OUTPATIENT/INPATIENT TRANSACTIONS & DISCOUNTS
    // ═══════════════════════════════════════════════════════════════

    public function test_sales_records_centralized_workspace_search_filter_sort_details_and_print(): void
    {
        // Create 1 Outpatient POS Sale and 1 Inpatient POS Charge via untouched POS checkout
        $outKey = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'patient_type'    => 'Outpatient',
            'patient_id'      => $this->patientB->id,
            'customer_name'   => $this->patientB->full_name,
            'discount_type'   => 'senior',
            'discount_reference' => 'OSCA-SALES-101',
            'payment_method'  => 'Cash',
            'amount_tendered' => 200.00,
            'idempotency_key' => $outKey,
            'items'           => [
                ['medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 10],
            ],
        ]);
        $outTxn = PharmacyPosTransaction::where('idempotency_key', $outKey)->firstOrFail();

        $inpKey = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'patient_type'    => 'Inpatient',
            'patient_id'      => $this->patientA->id,
            'customer_name'   => $this->patientA->full_name,
            'payment_method'  => 'Hospital Billing',
            'idempotency_key' => $inpKey,
            'items'           => [
                ['medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ]);
        $inpTxn = PharmacyPosTransaction::where('idempotency_key', $inpKey)->firstOrFail();

        // 1. View centralized Sales Records index
        $indexRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.sales.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Consolidated Pharmacy Sales Records');
        $indexRes->assertSee($outTxn->transaction_no);
        $indexRes->assertSee($inpTxn->transaction_no);
        $indexRes->assertSee($this->patientB->full_name);
        $indexRes->assertSee($this->patientA->full_name);

        // 2. Search by Patient MRN & Filter by Patient Type and Payment Status
        $filterOut = $this->actingAs($this->pharmacist)->get(route('pharmacy.sales.index', [
            'search'         => $this->patientB->patient_no,
            'patient_type'   => 'Outpatient',
            'payment_status' => 'Paid',
            'sort_by'        => 'grand_total',
            'sort_dir'       => 'desc',
        ]));
        $filterOut->assertStatus(200);
        $filterOut->assertSee($outTxn->transaction_no);
        $filterOut->assertDontSee($inpTxn->transaction_no);

        // 3. View complete Transaction Details page (all 12 required data sections)
        $showRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.sales.show', $outTxn));
        $showRes->assertStatus(200);
        $showRes->assertSee($outTxn->transaction_no);
        $showRes->assertSee($this->patientB->patient_no);
        $showRes->assertSee('Paracetamol 500mg Tablet');
        $showRes->assertSee('Government Discount');
        $showRes->assertSee('OSCA-SALES-101');
        $showRes->assertSee('Clinical Dispensing Information');

        // 4. Printable Transaction Record
        $printRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.sales.print', $outTxn));
        $printRes->assertStatus(200);
        $printRes->assertSee('OUTPATIENT PHARMACY SALES RECORD');
        $printRes->assertSee($outTxn->transaction_no);
    }

    public function test_outpatient_transactions_workspace_filters_scorecards_and_payment_status_updates(): void
    {
        $outKey = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'patient_type'    => 'Outpatient',
            'patient_id'      => $this->patientB->id,
            'customer_name'   => $this->patientB->full_name,
            'payment_method'  => 'Cash',
            'amount_tendered' => 100.00,
            'idempotency_key' => $outKey,
            'items'           => [
                ['medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 4],
            ],
        ]);
        $outTxn = PharmacyPosTransaction::where('idempotency_key', $outKey)->firstOrFail();

        // 1. Outpatient workspace displays 5 summary cards & outpatient ledger
        $res = $this->actingAs($this->pharmacist)->get(route('pharmacy.transactions.outpatient', [
            'search'         => $this->patientB->last_name,
            'payment_status' => 'Paid',
        ]));
        $res->assertStatus(200);
        $res->assertSee('Total Outpatient Transactions');
        $res->assertSee('Gross Amount');
        $res->assertSee('Total Outpatient Sales');
        $res->assertSee('Total Discounts Given');
        $res->assertSee($outTxn->transaction_no);

        // 2. View Outpatient Transaction details
        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.transactions.outpatient.show', $outTxn))
            ->assertStatus(200)
            ->assertSee($outTxn->transaction_no);
    }

    public function test_inpatient_transactions_medication_charge_recording_status_transitions_and_filtering(): void
    {
        $rx = $this->createSamplePrescription($this->doctorA, $this->patientA, 'Pending');

        // 1. Record an Inpatient Medication Charge directly in Inpatient Transactions workspace
        $inpKey = 'INP-TEST-' . Str::uuid();
        $storeRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.transactions.inpatient.store'), [
                'patient_id'         => $this->patientA->id,
                'prescription_id'    => $rx->id,
                'admission_no'       => 'ADM-2026-9001',
                'ward_room'          => 'Ward 3B / Bed 12',
                'charge_status'      => 'Pending Charge',
                'discount_type'      => 'pwd',
                'discount_reference' => 'PWD-INP-7712',
                'idempotency_key'    => $inpKey,
                'notes'              => 'Stat inpatient antibiotic/analgesic charge',
                'items'              => [
                    [
                        'medication_name'      => 'Paracetamol 500mg Tablet',
                        'medicine_code'        => 'MED-001',
                        'quantity'             => 10,
                        'prescription_item_id' => $rx->items->first()->id,
                    ],
                ],
            ]);

        $storeRes->assertRedirect(route('pharmacy.transactions.inpatient'));
        $inpTxn = PharmacyPosTransaction::where('idempotency_key', $inpKey)->first();
        $this->assertNotNull($inpTxn);
        $this->assertEquals('Inpatient', $inpTxn->patient_type);
        $this->assertEquals('ADM-2026-9001', $inpTxn->admission_no);
        $this->assertEquals('Ward 3B / Bed 12', $inpTxn->ward_room);
        $this->assertEquals('Pending Charge', $inpTxn->charge_status);
        $this->assertEquals('Unpaid', $inpTxn->payment_status);
        $this->assertEquals('Hospital Billing', $inpTxn->payment_method);
        $this->assertFalse($inpTxn->is_finalized);

        // 2. Duplicate inpatient charge for the same active prescription is prevented
        $dupRxRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.transactions.inpatient.store'), [
                'patient_id'      => $this->patientA->id,
                'prescription_id' => $rx->id,
                'charge_status'   => 'Pending Charge',
                'items'           => [
                    ['medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
                ],
            ]);
        $dupRxRes->assertSessionHas('error');

        // 3. Filter Inpatient Transactions by Ward, Admission No., and Charge Status
        $listRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.transactions.inpatient', [
            'search'        => 'ADM-2026-9001',
            'ward_room'     => 'Ward 3B',
            'charge_status' => 'Pending Charge',
        ]));
        $listRes->assertStatus(200);
        $listRes->assertSee('Total Inpatient Transactions');
        $listRes->assertSee('Total Inpatient Medication Charges');
        $listRes->assertSee('Pending Charges');
        $listRes->assertSee('Completed / Posted Charges');
        $listRes->assertSee($inpTxn->transaction_no);
        $listRes->assertSee('ADM-2026-9001');

        // 4. Transition Charge Status to 'Posted to Patient Account' -> marks as finalized & records posted_by/posted_at
        // Payment status remains 'Unpaid' (posting a charge does NOT mean it has been paid)
        $postRes = $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.transactions.inpatient.charge-status', $inpTxn), [
                'charge_status' => 'Posted to Patient Account',
                'reason'        => 'Forwarded to inpatient billing account.',
            ]);
        $postRes->assertRedirect();
        $inpTxn->refresh();
        $this->assertEquals('Posted to Patient Account', $inpTxn->charge_status);
        $this->assertEquals('Unpaid', $inpTxn->payment_status);
        $this->assertTrue($inpTxn->is_finalized);
        $this->assertEquals($this->pharmacist->id, $inpTxn->posted_by);
        $this->assertNotNull($inpTxn->posted_at);
    }

    public function test_discount_management_calculations_audit_history_duplicate_prevention_and_finalized_lock(): void
    {
        // 1. Create a pending inpatient charge without discount (Gross: 10 x ₱8.50 = ₱85.00)
        $inpKey = 'INP-DISC-' . Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.transactions.inpatient.store'), [
            'patient_id'      => $this->patientA->id,
            'charge_status'   => 'Pending Charge',
            'discount_type'   => 'none',
            'idempotency_key' => $inpKey,
            'items'           => [
                ['medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 10],
            ],
        ]);
        $txn = PharmacyPosTransaction::where('idempotency_key', $inpKey)->firstOrFail();
        $this->assertEquals(85.00, (float) $txn->subtotal);
        $this->assertEquals(0.00, (float) $txn->discount_amount);
        $this->assertEquals(85.00, (float) $txn->grand_total);
        $this->assertFalse($txn->is_finalized);

        // 2. Apply Senior Citizen 20% VAT-Exempt discount via DiscountManagementController::adjust
        $applyRes = $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.discounts.adjust', $txn), [
                'discount_type'      => 'senior',
                'discount_reference' => 'OSCA-9994-551',
                'reason'             => 'Presented valid Senior Citizen ID prior to account posting.',
            ]);
        $applyRes->assertRedirect();
        $txn->refresh();

        // Original gross amount (85.00) is preserved!
        // VAT-Exempt Sales = 85.00 / 1.12 = 75.89; 20% discount = 15.18; Net = 60.71
        $this->assertEquals(85.00, (float) $txn->subtotal);
        $this->assertEquals('senior_citizen', $txn->discount_type);
        $this->assertEquals('OSCA-9994-551', $txn->discount_reference);
        $this->assertEquals(0.00, (float) $txn->vat_amount);
        $this->assertEquals(75.89, (float) $txn->vat_exempt_sales);
        $this->assertEquals(15.18, (float) $txn->discount_amount);
        $this->assertEquals(60.71, (float) $txn->grand_total);

        // Verify immutable discount audit history entry was created
        $audit = PharmacyDiscountAdjustment::where('pharmacy_pos_transaction_id', $txn->id)->latest('id')->first();
        $this->assertNotNull($audit);
        $this->assertEquals('Discount Applied', $audit->action_type);
        $this->assertEquals('none', $audit->previous_discount_type);
        $this->assertEquals('senior_citizen', $audit->new_discount_type);
        $this->assertEquals(85.00, (float) $audit->gross_amount);
        $this->assertEquals(15.18, (float) $audit->new_discount_amount);
        $this->assertEquals(60.71, (float) $audit->new_net_amount);

        // 3. Duplicate identical discount application is prevented
        $dupDiscRes = $this->actingAs($this->pharmacist)
            ->from(route('pharmacy.discounts.show', $txn))
            ->post(route('pharmacy.discounts.adjust', $txn), [
                'discount_type'      => 'senior',
                'discount_reference' => 'OSCA-9994-551',
                'reason'             => 'Attempting duplicate discount.',
            ]);
        $dupDiscRes->assertSessionHasErrors('discount_type');

        // 4. Finalize transaction (Posted to Patient Account) -> unauthorized editing of finalized discount is blocked
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.transactions.inpatient.charge-status', $txn), [
            'charge_status' => 'Posted to Patient Account',
        ]);
        $txn->refresh();
        $this->assertTrue($txn->is_finalized);

        $lockedDiscRes = $this->actingAs($this->pharmacist)
            ->from(route('pharmacy.discounts.show', $txn))
            ->post(route('pharmacy.discounts.adjust', $txn), [
                'discount_type' => 'employee',
                'reason'        => 'Trying to alter finalized transaction.',
            ]);
        $lockedDiscRes->assertSessionHasErrors('discount_type');
        $this->assertEquals('senior_citizen', $txn->fresh()->discount_type);

        // 5. View Discounts & Adjustments workspace and breakdown page
        $discIndex = $this->actingAs($this->pharmacist)->get(route('pharmacy.discounts.index'));
        $discIndex->assertStatus(200);
        $discIndex->assertSee('Discounted Transactions');
        $discIndex->assertSee('Total Discounts Given');
        $discIndex->assertSee('Senior Citizen Discounts');
        $discIndex->assertSee('PWD Discounts');
        $discIndex->assertSee('Other Authorized Discounts');
        $discIndex->assertSee($txn->transaction_no);
        $discIndex->assertDontSee('Adjustment No.');

        $discShow = $this->actingAs($this->pharmacist)->get(route('pharmacy.discounts.show', $txn));
        $discShow->assertStatus(200);
        $discShow->assertSee('Finalized Transaction Protection');
        $discShow->assertSee('OSCA-9994-551');
        $discShow->assertSee($audit->adjustment_no);
    }

    public function test_inventory_deduction_integrity_prevents_double_deduction_and_restores_on_cancelled_charge(): void
    {
        /** @var MedicationStockProviderInterface $stockProvider */
        $stockProvider = app(MedicationStockProviderInterface::class);

        $initialQty = collect($stockProvider->getAllMedicationStock())
            ->firstWhere('medicationName', 'Paracetamol 500mg Tablet')
            ->availableQuantity;

        // 1. Create a Verified Prescription for 8 tablets of Paracetamol
        $rx = $this->createSamplePrescription($this->doctorA, $this->patientA, 'Pending');
        $rxItem = $rx->items->first();
        $rxItem->update(['quantity' => 8]);

        // 2. Record an Inpatient Medication Charge linked to that PrescriptionItem for 8 tablets
        $inpKey = 'INP-STOCK-' . Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.transactions.inpatient.store'), [
            'patient_id'      => $this->patientA->id,
            'prescription_id' => $rx->id,
            'charge_status'   => 'Pending Charge',
            'idempotency_key' => $inpKey,
            'items'           => [
                [
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'medicine_code'        => 'MED-001',
                    'quantity'             => 8,
                    'prescription_item_id' => $rxItem->id,
                ],
            ],
        ]);
        $inpTxn = PharmacyPosTransaction::where('idempotency_key', $inpKey)->firstOrFail();

        $afterChargeQty = collect($stockProvider->getAllMedicationStock())
            ->firstWhere('medicationName', 'Paracetamol 500mg Tablet')
            ->availableQuantity;
        $this->assertEquals($initialQty - 8, $afterChargeQty);

        // 3. Now clinically dispense those same 8 tablets for the prescription -> MUST NOT double deduct!
        $this->actingAs($this->pharmacist)->post(route('pharmacy.dispensing.store'), [
            'prescription_id' => $rx->id,
            'items'           => [
                [
                    'prescription_item_id' => $rxItem->id,
                    'quantity_dispensed'   => 8,
                ],
            ],
        ]);

        $afterDispenseQty = collect($stockProvider->getAllMedicationStock())
            ->firstWhere('medicationName', 'Paracetamol 500mg Tablet')
            ->availableQuantity;
        // Still deducted only once (-8, NOT -16)
        $this->assertEquals($initialQty - 8, $afterDispenseQty);

        // 4. Record a standalone unlinked inpatient charge for 5 tablets, then cancel/reverse it -> stock is restored
        $cancelKey = 'INP-CANCEL-' . Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.transactions.inpatient.store'), [
            'patient_id'      => $this->patientA->id,
            'charge_status'   => 'Pending Charge',
            'idempotency_key' => $cancelKey,
            'items'           => [
                ['medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 5],
            ],
        ]);
        $cancelTxn = PharmacyPosTransaction::where('idempotency_key', $cancelKey)->firstOrFail();

        $this->assertEquals(
            $afterDispenseQty - 5,
            collect($stockProvider->getAllMedicationStock())->firstWhere('medicationName', 'Paracetamol 500mg Tablet')->availableQuantity
        );

        // Cancel / Reverse the inpatient charge
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.transactions.inpatient.charge-status', $cancelTxn), [
            'charge_status' => 'Cancelled / Reversed',
            'reason'        => 'Order discontinued by attending physician prior to administration.',
        ]);

        // Stock is restored back to $afterDispenseQty
        $this->assertEquals(
            $afterDispenseQty,
            collect($stockProvider->getAllMedicationStock())->firstWhere('medicationName', 'Paracetamol 500mg Tablet')->availableQuantity
        );
    }

    public function test_pharmacy_reports_sales_discounts_and_transaction_analytics_integration_without_double_counting(): void
    {
        // 1. Outpatient Paid Cash Sale with PWD Discount
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'          => 'walk_in',
            'patient_type'       => 'Outpatient',
            'customer_name'      => 'Outpatient PWD Buyer',
            'discount_type'      => 'pwd',
            'discount_reference' => 'PWD-REP-01',
            'payment_method'     => 'Cash',
            'amount_tendered'    => 200.00,
            'idempotency_key'    => (string) Str::uuid(),
            'items'              => [
                ['medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 10],
            ],
        ]);

        // 2. Inpatient Pending Medication Charge (Hospital Billing)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.transactions.inpatient.store'), [
            'patient_id'      => $this->patientA->id,
            'charge_status'   => 'Pending Charge',
            'discount_type'   => 'none',
            'idempotency_key' => (string) Str::uuid(),
            'items'           => [
                ['medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 10],
            ],
        ]);

        $reportRes = $this->actingAs($this->pharmacist)->get(route('reports.pharmacy.activity'));
        $reportRes->assertStatus(200);
        $reportRes->assertSee('Sales & Revenue Breakdown');
        $reportRes->assertSee('Collected Cash / Direct Sales');
        $reportRes->assertSee('Outpatient Sales');
        $reportRes->assertSee('Inpatient Medication Charges');
        $reportRes->assertSee('Discount Category & Classification');
        $reportRes->assertSee('Transaction & Charge Status Summary');
        $reportRes->assertSee('Pending Inpatient Charges');
        $reportRes->assertSee('Posted Inpatient Charges');

        // Verify in ReportService data that collected_cash_sales does not double-count pending inpatient charges
        $pmsReport = $reportRes->viewData('pmsReport');
        $this->assertArrayHasKey('sales_reports', $pmsReport);
        $this->assertArrayHasKey('discount_reports', $pmsReport);
        $this->assertArrayHasKey('transaction_reports', $pmsReport);

        $salesRep = $pmsReport['sales_reports'];
        $this->assertGreaterThan(0, $salesRep['collected_cash_sales']);
        $this->assertGreaterThan(0, $salesRep['inpatient_medication_charges']);
        // Total pharmacy sales = outpatient + inpatient, while collected_cash_sales excludes unsettled Hospital Billing
        $this->assertLessThan($salesRep['total_pharmacy_sales'], $salesRep['collected_cash_sales']);
    }

    public function test_role_based_access_restrictions_across_sales_transactions_and_discounts(): void
    {
        foreach ([$this->doctorA, $this->admin, $this->radTech] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)->get(route('pharmacy.sales.index'))->assertStatus(403);
            $this->actingAs($unauthorizedUser)->get(route('pharmacy.transactions.outpatient'))->assertStatus(403);
            $this->actingAs($unauthorizedUser)->get(route('pharmacy.transactions.inpatient'))->assertStatus(403);
            $this->actingAs($unauthorizedUser)->get(route('pharmacy.discounts.index'))->assertStatus(403);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 7. CORRECTIVE AUDIT: STATUTORY DISCOUNTS, VAT, MIXED ITEMS,
    //    INVENTORY SCENARIOS & FINALIZATION / AUDIT SAFEGUARDS
    // ═══════════════════════════════════════════════════════════════

    public function test_statutory_discount_rules_vat_calculations_mixed_items_and_eligibility_restrictions(): void
    {
        /** @var \App\Services\Pharmacy\PharmacyDiscountService $discountService */
        $discountService = app(\App\Services\Pharmacy\PharmacyDiscountService::class);

        // A. Senior Citizen (RA 9994 & DOH AO 2010-0032):
        // ₱1,120.00 VAT-inclusive -> ₱120.00 VAT component -> ₱1,000.00 VAT-exclusive -> ₱200.00 (20%) discount -> ₱800.00 net, ₱0.00 VAT
        $seniorCalc = $discountService->calculateSeniorCitizenDiscount(1120.00, 0.00, 0.12);
        $this->assertEquals(1120.00, $seniorCalc['gross_amount']);
        $this->assertEquals(120.00, $seniorCalc['vat_component']);
        $this->assertEquals(1000.00, $seniorCalc['vat_exempt_sales']);
        $this->assertEquals(200.00, $seniorCalc['discount_amount']);
        $this->assertEquals(800.00, $seniorCalc['net_amount']);
        $this->assertEquals(0.00, $seniorCalc['vat_amount']);
        $this->assertTrue($seniorCalc['is_vat_exempt']);

        // B. PWD (RA 10754 & DOH AO 2017-0008):
        $pwdCalc = $discountService->calculatePwdDiscount(1120.00, 0.00, 0.12);
        $this->assertEquals(1000.00, $pwdCalc['vat_exempt_sales']);
        $this->assertEquals(200.00, $pwdCalc['discount_amount']);
        $this->assertEquals(800.00, $pwdCalc['net_amount']);
        $this->assertEquals(0.00, $pwdCalc['vat_amount']);
        $this->assertTrue($pwdCalc['is_vat_exempt']);

        // C. Solo Parent (RA 11861 Sec. 15(b)):
        // 10% statutory discount + VAT exemption on qualified prescribed pediatric items
        $spCalc = $discountService->calculateSoloParentDiscount(1120.00, 0.00, 0.12);
        $this->assertEquals(1120.00, $spCalc['gross_amount']);
        $this->assertEquals(1000.00, $spCalc['vat_exempt_sales']);
        $this->assertEquals(100.00, $spCalc['discount_amount']);
        $this->assertEquals(900.00, $spCalc['net_amount']);
        $this->assertEquals(0.00, $spCalc['vat_amount']);
        $this->assertTrue($spCalc['is_vat_exempt']);

        // Solo Parent eligibility checks:
        // Valid Solo Parent (SPIC + Booklet + Income < 250k + Child <= 6 yrs + Prescribed) passes
        $discountService->validateSoloParentEligibility([
            'discount_reference'             => 'SPIC-2026-0091',
            'has_solo_parent_booklet'        => true,
            'annual_income'                  => 180000.00,
            'child_age_years'                => 4,
            'requires_prescription_verified' => true,
        ]);

        // Rejects Solo Parent with annual income >= ₱250,000
        try {
            $discountService->validateSoloParentEligibility([
                'discount_reference' => 'SPIC-2026-0091',
                'annual_income'      => 260000.00,
                'child_age_years'    => 3,
            ]);
            $this->fail('Expected ValidationException for Solo Parent income >= 250,000');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('discount_type', $e->errors());
        }

        // Rejects Solo Parent when child is over 6 years old
        try {
            $discountService->validateSoloParentEligibility([
                'discount_reference' => 'SPIC-2026-0091',
                'annual_income'      => 150000.00,
                'child_age_years'    => 8,
            ]);
            $this->fail('Expected ValidationException for Solo Parent child age > 6');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('discount_type', $e->errors());
        }

        // Rejects Solo Parent without Solo Parent Booklet
        try {
            $discountService->validateSoloParentEligibility([
                'discount_reference'      => 'SPIC-2026-0091',
                'has_solo_parent_booklet' => false,
            ]);
            $this->fail('Expected ValidationException for missing Solo Parent Booklet');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('discount_reference', $e->errors());
        }

        // D. National Athlete (RA 10699 & BIR RR 13-2020):
        // 20% statutory medicine discount, separate from Senior/PWD: NOT VAT-exempt
        $athleteCalc = $discountService->calculateNationalAthleteDiscount(1120.00, 0.00, 0.12);
        $this->assertEquals(1120.00, $athleteCalc['gross_amount']);
        $this->assertEquals(224.00, $athleteCalc['discount_amount']); // 20% of 1120 = 224.00
        $this->assertEquals(896.00, $athleteCalc['net_amount']);      // 1120 - 224 = 896.00
        $this->assertEquals(800.00, $athleteCalc['vatable_sales']);   // 896 / 1.12 = 800.00
        $this->assertEquals(96.00, $athleteCalc['vat_amount']);       // 12% VAT on 800 = 96.00
        $this->assertEquals(0.00, $athleteCalc['vat_exempt_sales']);
        $this->assertFalse($athleteCalc['is_vat_exempt']);

        // E. Institutional & Promotional Discounts (non-VAT-exempt + zero/negative protection):
        $promoCalc = $discountService->calculatePromotionalDiscount(1120.00, 0.00, 10.0, 0.12);
        $this->assertEquals(112.00, $promoCalc['discount_amount']);
        $this->assertEquals(1008.00, $promoCalc['net_amount']);
        $this->assertFalse($promoCalc['is_vat_exempt']);
        $this->assertGreaterThan(0.00, $promoCalc['vat_amount']);

        $zeroProtected = $discountService->calculateInstitutionalDiscount(500.00, 0.00, 'custom_amount', null, 9999.00, 0.12);
        $this->assertEquals(500.00, $zeroProtected['gross_amount']);
        $this->assertEquals(500.00, $zeroProtected['discount_amount']);
        $this->assertEquals(0.00, $zeroProtected['net_amount']);

        // F. Mixed Eligible and Non-Eligible Items (Item-Level Calculation):
        // Item 1 (Eligible Medicine): ₱1,120.00 -> VAT-Exempt = ₱1,000.00, 20% Disc = ₱200.00, Net = ₱800.00, VAT = ₱0.00
        // Item 2 (Ineligible Item):   ₱560.00   -> VATable    = ₱500.00,   Disc     = ₱0.00,   Net = ₱560.00, VAT = ₱60.00
        $mixedTotals = $discountService->calculateTransactionTotals([
            [
                'medication_name'      => 'Losartan 50mg Tablet',
                'quantity'             => 10,
                'unit_price'           => 112.00,
                'is_discount_eligible' => true,
            ],
            [
                'medication_name'      => 'Cosmetic Skin Care Kit',
                'quantity'             => 1,
                'unit_price'           => 560.00,
                'is_discount_eligible' => false,
            ],
        ], 'senior_citizen', ['vat_rate' => 0.12]);

        $this->assertEquals(1680.00, $mixedTotals['gross_amount']);
        $this->assertEquals(1120.00, $mixedTotals['eligible_gross']);
        $this->assertEquals(560.00, $mixedTotals['ineligible_gross']);
        $this->assertEquals(1000.00, $mixedTotals['vat_exempt_sales']);
        $this->assertEquals(500.00, $mixedTotals['vatable_sales']);
        $this->assertEquals(60.00, $mixedTotals['vat_amount']);
        $this->assertEquals(200.00, $mixedTotals['discount_amount']);
        $this->assertEquals(1360.00, $mixedTotals['net_amount']);
        $this->assertEquals(112.00, $mixedTotals['items'][0]['original_unit_price']);
        $this->assertEquals(560.00, $mixedTotals['items'][1]['original_unit_price']);

        // G. Expired ID, Invalid Document, Non-Beneficiary, and Double/Combined Statutory Rejections via Controller:
        $inpKey = 'INP-ELIG-' . Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.transactions.inpatient.store'), [
            'patient_id'      => $this->patientA->id,
            'charge_status'   => 'Pending Charge',
            'discount_type'   => 'none',
            'idempotency_key' => $inpKey,
            'items'           => [
                ['medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 10],
            ],
        ]);
        $txn = PharmacyPosTransaction::where('idempotency_key', $inpKey)->firstOrFail();

        // 1. Expired supporting ID is rejected
        $this->actingAs($this->pharmacist)
            ->from(route('pharmacy.discounts.show', $txn))
            ->post(route('pharmacy.discounts.adjust', $txn), [
                'discount_type'      => 'pwd',
                'discount_reference' => 'PWD-EXP-2020',
                'id_expiry_date'     => '2020-01-01',
                'reason'             => 'Testing expired PWD card.',
            ])
            ->assertSessionHasErrors('discount_reference');

        // 2. Purchase for someone other than the qualified beneficiary is rejected
        $this->actingAs($this->pharmacist)
            ->from(route('pharmacy.discounts.show', $txn))
            ->post(route('pharmacy.discounts.adjust', $txn), [
                'discount_type'                 => 'senior_citizen',
                'discount_reference'            => 'OSCA-VALID-01',
                'for_exclusive_beneficiary_use' => false,
                'reason'                        => 'Buying for non-senior relative.',
            ])
            ->assertSessionHasErrors('discount_type');

        // 3. Combining Senior Citizen + PWD privileges on the same purchase is rejected
        $this->actingAs($this->pharmacist)
            ->from(route('pharmacy.discounts.show', $txn))
            ->post(route('pharmacy.discounts.adjust', $txn), [
                'discount_type'           => 'senior_citizen',
                'secondary_discount_type' => 'pwd',
                'discount_reference'      => 'OSCA-PWD-DUAL',
                'reason'                  => 'Attempting dual Senior + PWD discount.',
            ])
            ->assertSessionHasErrors('discount_type');

        // 4. Combining Promotional + Statutory discount is rejected
        $this->actingAs($this->pharmacist)
            ->from(route('pharmacy.discounts.show', $txn))
            ->post(route('pharmacy.discounts.adjust', $txn), [
                'discount_type'       => 'pwd',
                'combine_promotional' => true,
                'discount_reference'  => 'PWD-PROMO-01',
                'reason'              => 'Attempting promo + statutory stack.',
            ])
            ->assertSessionHasErrors('discount_type');
    }

    public function test_inventory_deduction_and_restoration_eight_scenarios_and_physical_return_separation(): void
    {
        /** @var MedicationStockProviderInterface $stockProvider */
        $stockProvider = app(MedicationStockProviderInterface::class);

        $getStock = fn () => collect($stockProvider->getAllMedicationStock())
            ->firstWhere('medicationName', 'Amoxicillin 500mg Capsule')
            ->availableQuantity;

        $baseStock = $getStock(); // 85 capsules

        // Scenario 4: Inpatient charge ('Pending Dispensing') cancelled BEFORE dispensing -> No deduction & no restoration
        $rxPending = $this->createSamplePrescription($this->doctorA, $this->patientA, 'Pending');
        $rxPendingItem = $rxPending->items->first();
        $rxPendingItem->update(['medication_name' => 'Amoxicillin 500mg Capsule', 'quantity' => 5]);

        $preDispKey = 'INP-PREDISP-' . Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.transactions.inpatient.store'), [
            'patient_id'        => $this->patientA->id,
            'prescription_id'   => $rxPending->id,
            'charge_status'     => 'Pending Charge',
            'dispensing_status' => 'Pending Dispensing',
            'idempotency_key'   => $preDispKey,
            'items'             => [
                ['medication_name' => 'Amoxicillin 500mg Capsule', 'medicine_code' => 'MED-002', 'quantity' => 5],
            ],
        ]);
        $preDispTxn = PharmacyPosTransaction::where('idempotency_key', $preDispKey)->firstOrFail();
        // No physical stock deducted while Pending Dispensing
        $this->assertEquals($baseStock, $getStock());

        // Cancel before dispensing -> No stock restoration occurs (remains $baseStock)
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.transactions.inpatient.charge-status', $preDispTxn), [
            'charge_status' => 'Cancelled / Reversed',
            'reason'        => 'Order cancelled before pharmacy dispensing.',
        ]);
        $this->assertEquals($baseStock, $getStock());

        // Scenario 1, 2, 3 & 5:
        // Dispense once (-6), bill for same item (no duplicate deduction), attempt duplicate dispense (blocked),
        // then cancel financial inpatient charge AFTER dispensing -> DO NOT restore stock automatically!
        $rxDisp = $this->createSamplePrescription($this->doctorA, $this->patientA, 'Pending');
        $rxDispItem = $rxDisp->items->first();
        $rxDispItem->update(['medication_name' => 'Amoxicillin 500mg Capsule', 'quantity' => 6]);

        // Scenario 1: Dispense once (-6)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.dispensing.store'), [
            'prescription_id' => $rxDisp->id,
            'items'           => [
                ['prescription_item_id' => $rxDispItem->id, 'quantity_dispensed' => 6],
            ],
        ]);
        $this->assertEquals($baseStock - 6, $getStock());

        // Scenario 3: Same dispensing event processed again -> blocked, no additional deduction
        $dupDispRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.dispensing.store'), [
            'prescription_id' => $rxDisp->id,
            'items'           => [
                ['prescription_item_id' => $rxDispItem->id, 'quantity_dispensed' => 6],
            ],
        ]);
        $dupDispRes->assertSessionHas('error');
        $this->assertEquals($baseStock - 6, $getStock());

        // Scenario 2: Record Inpatient Charge for that dispensed prescription -> no duplicate deduction
        $postDispKey = 'INP-POSTDISP-' . Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.transactions.inpatient.store'), [
            'patient_id'      => $this->patientA->id,
            'prescription_id' => $rxDisp->id,
            'charge_status'   => 'Pending Charge',
            'idempotency_key' => $postDispKey,
            'items'           => [
                ['medication_name' => 'Amoxicillin 500mg Capsule', 'medicine_code' => 'MED-002', 'quantity' => 6],
            ],
        ]);
        $postDispTxn = PharmacyPosTransaction::where('idempotency_key', $postDispKey)->firstOrFail();
        $this->assertEquals($baseStock - 6, $getStock());

        // Scenario 5: Cancel Inpatient Charge AFTER dispensing (without physical return) -> Do NOT restore stock automatically!
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.transactions.inpatient.charge-status', $postDispTxn), [
            'charge_status'            => 'Cancelled / Reversed',
            'physical_return_verified' => false,
            'reason'                   => 'Billing re-routed to PhilHealth package; patient kept dispensed medicine.',
        ]);
        $this->assertEquals($baseStock - 6, $getStock());

        // Scenario 6, 7 & 8: Charge-specific deduction cancelled -> restores only that deduction,
        // cancelling twice does not double-restore, and stock movement history is preserved.
        $rxChargeSpec = $this->createSamplePrescription($this->doctorA, $this->patientA, 'Pending');
        $rxChargeSpec->items->first()->update(['medication_name' => 'Amoxicillin 500mg Capsule', 'quantity' => 4]);

        $chargeSpecKey = 'INP-CSPEC-' . Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.transactions.inpatient.store'), [
            'patient_id'      => $this->patientA->id,
            'prescription_id' => $rxChargeSpec->id,
            'charge_status'   => 'Pending Charge',
            'idempotency_key' => $chargeSpecKey,
            'items'           => [
                ['medication_name' => 'Amoxicillin 500mg Capsule', 'medicine_code' => 'MED-002', 'quantity' => 4],
            ],
        ]);
        $chargeSpecTxn = PharmacyPosTransaction::where('idempotency_key', $chargeSpecKey)->firstOrFail();
        $this->assertEquals($baseStock - 6 - 4, $getStock());

        // Scenario 6: Cancel charge-specific deduction -> restores +4 back to ($baseStock - 6)
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.transactions.inpatient.charge-status', $chargeSpecTxn), [
            'charge_status' => 'Cancelled / Reversed',
            'reason'        => 'Unreleased ward tray returned before patient administration.',
        ]);
        $this->assertEquals($baseStock - 6, $getStock());

        // Scenario 8: Movement history preserved in pharmacy_stock_adjustments
        $this->assertTrue(
            \App\Models\PharmacyStockAdjustment::where('adjustment_type', 'Charge Cancellation Restoration')
                ->where('reason', 'like', "%{$chargeSpecTxn->transaction_no}%")
                ->exists()
        );

        // Scenario 7: Cancel the same charge a second time -> rejected, no duplicate restoration
        $secondCancel = $this->actingAs($this->pharmacist)->patch(route('pharmacy.transactions.inpatient.charge-status', $chargeSpecTxn), [
            'charge_status' => 'Cancelled / Reversed',
            'reason'        => 'Attempting duplicate cancellation.',
        ]);
        $secondCancel->assertSessionHasErrors('charge_status');
        $this->assertEquals($baseStock - 6, $getStock());
    }

    public function test_transaction_finalization_payment_charge_separation_and_audit_immutability(): void
    {
        // 1. Outpatient Paid transaction cannot receive duplicate Paid update or be downgraded to Unpaid
        $outKey = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'patient_type'    => 'Outpatient',
            'customer_name'   => 'Finalized Buyer',
            'payment_method'  => 'Cash',
            'amount_tendered' => 100.00,
            'idempotency_key' => $outKey,
            'items'           => [
                ['medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 4],
            ],
        ]);
        $outTxn = PharmacyPosTransaction::where('idempotency_key', $outKey)->firstOrFail();
        $this->assertEquals('Paid', $outTxn->resolved_payment_status);
        $this->assertTrue($outTxn->is_finalized);

        // Duplicate Paid update is blocked
        $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.transactions.outpatient.payment-status', $outTxn), [
                'payment_status' => 'Paid',
            ])
            ->assertSessionHasErrors('payment_status');

        // Downgrading finalized Paid transaction to Unpaid is blocked
        $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.transactions.outpatient.payment-status', $outTxn), [
                'payment_status' => 'Unpaid',
            ])
            ->assertSessionHasErrors('payment_status');

        // 2. Original gross subtotal is protected from silent overwrite
        $originalGross = (float) $outTxn->subtotal;
        $outTxn->update(['subtotal' => 999.99]);
        $this->assertEquals($originalGross, (float) $outTxn->fresh()->subtotal);

        // 3. Immutable discount audit records cannot be overwritten or deleted
        $inpKey = 'INP-IMMUT-' . Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.transactions.inpatient.store'), [
            'patient_id'         => $this->patientA->id,
            'charge_status'      => 'Pending Charge',
            'discount_type'      => 'pwd',
            'discount_reference' => 'PWD-IMMUT-01',
            'idempotency_key'    => $inpKey,
            'items'              => [
                ['medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 10],
            ],
        ]);
        $inpTxn = PharmacyPosTransaction::where('idempotency_key', $inpKey)->firstOrFail();
        $audit = PharmacyDiscountAdjustment::where('pharmacy_pos_transaction_id', $inpTxn->id)->firstOrFail();

        $this->expectException(\LogicException::class);
        $audit->delete();
    }

    public function test_product_catalog_registration_zero_stock_independent_cost_and_fda_removal(): void
    {
        $stockProvider = app(MedicationStockProviderInterface::class);

        // 0. All Inventory pages and dedicated Product Pricing & Price History routes work, while FDA routes remain removed
        $this->actingAs($this->pharmacist)->get('/pharmacy/pricing')->assertStatus(200);
        $this->actingAs($this->pharmacist)->get('/pharmacy/pricing/history')->assertStatus(200);
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('pharmacy.pricing.index'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('pharmacy.pricing.history'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('pharmacy.products.fda-verify'));

        foreach ([
            route('pharmacy.products.index'),
            route('pharmacy.inventory.items'),
            route('pharmacy.inventory.purchase-orders'),
            route('pharmacy.inventory.counts'),
            route('pharmacy.inventory.adjustments'),
        ] as $invUrl) {
            $resp = $this->actingAs($this->pharmacist)->get($invUrl);
            $resp->assertStatus(200);
            $resp->assertDontSee('FDA Verification');
            $resp->assertDontSee('verification.fda.gov.ph');
            $resp->assertDontSee('Price Management');
        }

        // Verify clean sidebar navigation under Inventory (Products & Pricing, Stock Monitoring, Supply Requests)
        $catalogPage = $this->actingAs($this->pharmacist)->get(route('pharmacy.products.index'));
        $catalogPage->assertSee('Products &amp; Pricing', false);
        $catalogPage->assertSee('Product Catalog');
        $catalogPage->assertSee('Add New Medicine');
        $catalogPage->assertSee('Stock Monitoring');
        $catalogPage->assertSee('Supply Requests');
        $catalogPage->assertDontSee('id="grp-pms-supply-requests"', false);
        $catalogPage->assertDontSee('Inventory Counts');
        $catalogPage->assertDontSee('Stock Adjustments');
        $catalogPage->assertDontSee('Stock Movement History');
        $catalogPage->assertDontSee('PRODUCT &amp; PRICING MANAGEMENT', false);

        // 1. Register a new product in the Product Catalog (no FDA fields)
        $storeRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.products.store'), [
            'sku'                          => 'MED-901',
            'generic_name'                 => 'Co-Amoxiclav',
            'brand_name'                   => 'Augmentin',
            'category'                     => 'Best Seller',
            'barcode'                      => '4800016900901',
            'manufacturer'                 => 'GSK Philippines',
            'supplier'                     => 'Zuellig Pharma',
            'strength'                     => '625mg',
            'dosage_form'                  => 'Tablet',
            'route_of_administration'      => 'Oral',
            'unit'                         => 'tablet',
            'packaging_type'               => 'Box / Blister Pack',
            'pack_size'                    => '14s',
            'description'                  => 'Broad-spectrum beta-lactamase inhibitor antibiotic.',
            'storage_requirements'         => 'Store below 25°C',
            'min_stock_level'              => 15,
            'reorder_level'                => 30,
            'stock_tracking_unit'          => 'tablet',
            'requires_batch_tracking'      => 1,
            'requires_expiration_tracking' => 1,
            'acquisition_cost'             => 32.00,
            'proposed_selling_price'       => 48.00,
            'initial_status'               => 'Draft',
        ]);

        $product = \App\Models\PharmacyProduct::where('sku', 'MED-901')->first();
        $this->assertNotNull($product);
        $storeRes->assertRedirect(route('pharmacy.products.show', $product->id));
        $this->assertEquals(\App\Models\PharmacyProduct::STATUS_DRAFT, $product->status);
        $this->assertEquals(0.00, (float) $product->approved_selling_price);

        // Product registration does NOT increase stock, create POs, or generate POS transactions
        $catalogCodes = collect($stockProvider->getAllMedicationStock())->pluck('code')->all();
        $this->assertNotContains('MED-901', $catalogCodes);
        $this->assertEquals(0, \App\Models\PharmacyStockAdjustment::where('medicine_code', 'MED-901')->count());
        $this->assertEquals(0, PharmacyPosTransaction::whereHas('items', fn ($q) => $q->where('medicine_code', 'MED-901'))->count());

        // 2. Duplicate prevention: duplicate SKU or composite medication identity
        $this->actingAs($this->pharmacist)->post(route('pharmacy.products.store'), [
            'sku'                     => 'MED-901',
            'generic_name'            => 'Clarithromycin',
            'category'                => 'Best Seller',
            'strength'                => '500mg',
            'dosage_form'             => 'Tablet',
            'route_of_administration' => 'Oral',
            'unit'                    => 'tablet',
            'min_stock_level'         => 10,
            'reorder_level'           => 20,
            'acquisition_cost'        => 20.00,
            'proposed_selling_price'  => 35.00,
        ])->assertSessionHasErrors('sku');

        $this->actingAs($this->pharmacist)->post(route('pharmacy.products.store'), [
            'sku'                     => 'MED-902',
            'generic_name'            => 'Co-Amoxiclav',
            'brand_name'              => 'Augmentin',
            'category'                => 'Best Seller',
            'strength'                => '625mg',
            'dosage_form'             => 'Tablet',
            'pack_size'               => '14s',
            'route_of_administration' => 'Oral',
            'unit'                    => 'tablet',
            'min_stock_level'         => 10,
            'reorder_level'           => 20,
            'acquisition_cost'        => 32.00,
            'proposed_selling_price'  => 48.00,
        ])->assertSessionHasErrors('generic_name');

        // 3. Cannot activate product without an approved active selling price
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.products.status', $product->id), [
            'status' => 'Active',
        ])->assertSessionHasErrors('status');
        $this->assertNotEquals('Active', $product->fresh()->status);

        // 4. Acquisition cost can be updated independently without altering approved selling price
        $existingProd = \App\Models\PharmacyProduct::where('sku', 'MED-001')->firstOrFail();
        $origApprovedPrice = $existingProd->getActiveSellingPrice(); // 8.50
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.products.update', $existingProd->id), [
            'sku'                     => $existingProd->sku,
            'medication_name'         => $existingProd->medication_name,
            'generic_name'            => $existingProd->generic_name,
            'brand_name'              => $existingProd->brand_name,
            'category'                => $existingProd->category,
            'strength'                => $existingProd->strength,
            'dosage_form'             => $existingProd->dosage_form,
            'route_of_administration' => $existingProd->route_of_administration,
            'unit'                    => $existingProd->unit,
            'min_stock_level'         => $existingProd->min_stock_level,
            'reorder_level'           => $existingProd->reorder_level,
            'acquisition_cost'        => 9.75,
            // Attempt to silently overwrite approved_selling_price via ordinary product edit
            'approved_selling_price'  => 999.00,
        ])->assertSessionHasNoErrors();

        $existingProd->refresh();
        $this->assertEquals(9.75, $existingProd->getActiveAcquisitionCost());
        $this->assertEquals($origApprovedPrice, $existingProd->getActiveSellingPrice());
    }

    public function test_integrated_pricing_approval_workflow_separation_of_duties_and_effective_date(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin');
        $product    = \App\Models\PharmacyProduct::where('sku', 'MED-001')->firstOrFail();
        $origPrice  = $product->getActiveSellingPrice(); // 8.50

        // Step 1 – Pharmacy price change request inside Product Catalog Details
        $reqRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.products.pricing.request', $product->id), [
            'proposed_acquisition_cost' => 6.25,
            'proposed_selling_price'    => 10.50,
            'reason'                    => 'Updated supplier acquisition cost per Q4 contract.',
            'supporting_document_ref'   => 'INV-ZUELLIG-2026-441',
            'requested_effective_date'  => now()->toDateString(),
        ]);
        $reqRes->assertSessionHasNoErrors();

        $adj = \App\Models\PharmacyPriceAdjustment::where('pharmacy_product_id', $product->id)
            ->where('status', \App\Models\PharmacyPriceAdjustment::STATUS_PENDING_APPROVAL)
            ->latest('id')
            ->first();
        $this->assertNotNull($adj);
        $this->assertEquals(2.00, (float) $adj->price_difference);

        // Unapproved price must NOT affect active POS price
        $this->assertEquals($origPrice, $product->fresh()->getActiveSellingPrice());

        // Separation of duties & unauthorized approval/implementation checks:
        // a) Requester cannot self-approve
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.products.pricing.approve', $adj->id), [
            'approval_reference_no' => 'MEMO-SELF-001',
            'approver_name'         => 'Self Approver',
            'approver_position'     => 'Pharmacist',
            'approval_date'         => now()->toDateString(),
        ])->assertSessionHasErrors('approval_reference_no');

        // b) Super Admin cannot act as financial approval authority
        $this->actingAs($superAdmin)->patch(route('pharmacy.products.pricing.approve', $adj->id), [
            'approval_reference_no' => 'MEMO-SA-001',
            'approver_name'         => 'Super Admin',
            'approver_position'     => 'IT Super Admin',
            'approval_date'         => now()->toDateString(),
        ])->assertStatus(403);

        // c) Super Admin cannot implement without Hospital Paper Approval
        $this->actingAs($superAdmin)->patch(route('pharmacy.products.pricing.implement', $adj->id), [
            'effective_date' => now()->toDateString(),
        ])->assertSessionHasErrors('effective_date');

        // d) Missing approval reference or approver details rejected
        $this->actingAs($this->admin)->patch(route('pharmacy.products.pricing.approve', $adj->id), [
            'approval_reference_no' => '',
            'approver_name'         => '',
            'approver_position'     => '',
            'approval_date'         => now()->toDateString(),
        ])->assertSessionHasErrors(['approval_reference_no', 'approver_name', 'approver_position']);

        // Step 2 – Hospital Approval recorded by authorized hospital approver
        $this->actingAs($this->admin)->patch(route('pharmacy.products.pricing.approve', $adj->id), [
            'approval_reference_no' => 'MEMO-PMS-2026-888',
            'approver_name'         => 'Dr. Roberto Santos, MHA',
            'approver_position'     => 'Hospital Medical Director',
            'approval_date'         => now()->toDateString(),
            'approval_document_ref' => 'Signed Pricing Resolution #2026-888',
            'approval_remarks'      => 'Approved per Q4 formulary review.',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(\App\Models\PharmacyPriceAdjustment::STATUS_APPROVED, $adj->fresh()->status);

        // Still not active in POS until DTCS Super Admin implements it
        $this->assertEquals($origPrice, $product->fresh()->getActiveSellingPrice());

        // Non-Super Admin users cannot execute Step 3 implementation
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.products.pricing.implement', $adj->id), [
            'effective_date' => now()->toDateString(),
        ])->assertStatus(403);
        $this->actingAs($this->admin)->patch(route('pharmacy.products.pricing.implement', $adj->id), [
            'effective_date' => now()->toDateString(),
        ])->assertStatus(403);

        // Step 3 & Step 4 (Immediate Effective Date): DTCS Super Admin implements approved price
        $this->actingAs($superAdmin)->patch(route('pharmacy.products.pricing.implement', $adj->id), [
            'effective_date'         => now()->toDateString(),
            'implementation_remarks' => 'Encoded per signed paper approval MEMO-PMS-2026-888.',
        ])->assertSessionHasNoErrors();

        $this->assertEquals(\App\Models\PharmacyPriceAdjustment::STATUS_ACTIVE, $adj->fresh()->status);
        $this->assertEquals(10.50, $product->fresh()->getActiveSellingPrice());

        // Step 4 (Future Scheduled Effective Date): Submit, approve & implement future-dated adjustment (+7 days)
        $futureDate = now()->addDays(7)->toDateString();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.products.pricing.request', $product->id), [
            'proposed_acquisition_cost' => 6.50,
            'proposed_selling_price'    => 12.00,
            'reason'                    => 'Scheduled next-week tariff adjustment.',
            'supporting_document_ref'   => 'INV-ZUELLIG-2026-500',
            'requested_effective_date'  => $futureDate,
        ]);
        $futureAdj = \App\Models\PharmacyPriceAdjustment::where('pharmacy_product_id', $product->id)
            ->where('status', \App\Models\PharmacyPriceAdjustment::STATUS_PENDING_APPROVAL)
            ->latest('id')
            ->firstOrFail();

        $this->actingAs($this->admin)->patch(route('pharmacy.products.pricing.approve', $futureAdj->id), [
            'approval_reference_no' => 'MEMO-PMS-2026-999',
            'approver_name'         => 'Dr. Roberto Santos, MHA',
            'approver_position'     => 'Hospital Medical Director',
            'approval_date'         => now()->toDateString(),
            'approval_document_ref' => 'Signed Pricing Resolution #2026-999',
        ]);

        $this->actingAs($superAdmin)->patch(route('pharmacy.products.pricing.implement', $futureAdj->id), [
            'effective_date' => $futureDate,
        ])->assertSessionHasNoErrors();

        $this->assertEquals(\App\Models\PharmacyPriceAdjustment::STATUS_SCHEDULED, $futureAdj->fresh()->status);
        $this->assertEquals(10.50, $product->fresh()->getActiveSellingPrice(now()->toDateString()));
        $this->assertEquals(12.00, $product->fresh()->getActiveSellingPrice($futureDate));

        // Step 5 – History visible inside Product Details tab
        $detailRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.products.show', ['product' => $product->id, 'tab' => 'history']));
        $detailRes->assertStatus(200);
        $detailRes->assertSee('MEMO-PMS-2026-888');
        $detailRes->assertSee('10.50');
    }

    public function test_pos_active_price_integration_historical_receipt_preservation_and_deactivation_safeguards(): void
    {
        $superAdmin    = $this->createUserWithRole('super_admin');
        $stockProvider = app(MedicationStockProviderInterface::class);
        $product       = \App\Models\PharmacyProduct::where('sku', 'MED-001')->firstOrFail();

        // 1. Complete a historical POS transaction at the initial baseline price (₱8.50)
        $histKey = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'patient_type'    => 'Outpatient',
            'customer_name'   => 'Historical Price Buyer',
            'payment_method'  => 'Cash',
            'amount_tendered' => 50.00,
            'idempotency_key' => $histKey,
            'items'           => [
                ['medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 2],
            ],
        ])->assertRedirect();

        $histTxn = PharmacyPosTransaction::with('items')->where('idempotency_key', $histKey)->firstOrFail();
        $this->assertEquals(8.50, (float) $histTxn->items->first()->unit_price);
        $this->assertEquals(17.00, (float) $histTxn->grand_total);

        // 2. Implement a price change for MED-001 from ₱8.50 -> ₱11.00 effective today
        $this->actingAs($this->pharmacist)->post(route('pharmacy.products.pricing.request', $product->id), [
            'proposed_acquisition_cost' => 6.00,
            'proposed_selling_price'    => 11.00,
            'reason'                    => 'Approved formulary price update.',
            'supporting_document_ref'   => 'INV-2026-1100',
            'requested_effective_date'  => now()->toDateString(),
        ]);
        $adj = \App\Models\PharmacyPriceAdjustment::where('pharmacy_product_id', $product->id)->latest('id')->firstOrFail();

        $this->actingAs($this->admin)->patch(route('pharmacy.products.pricing.approve', $adj->id), [
            'approval_reference_no' => 'MEMO-POS-2026-110',
            'approver_name'         => 'Dr. Roberto Santos',
            'approver_position'     => 'Medical Director',
            'approval_date'         => now()->toDateString(),
            'approval_document_ref' => 'RES-2026-110',
        ]);
        $this->actingAs($superAdmin)->patch(route('pharmacy.products.pricing.implement', $adj->id), [
            'effective_date' => now()->toDateString(),
        ]);

        // 3. New POS sale automatically uses the new active approved price (₱11.00) without modifying POS UI/Controller
        $newKey = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'patient_type'    => 'Outpatient',
            'customer_name'   => 'New Price Buyer',
            'payment_method'  => 'Cash',
            'amount_tendered' => 50.00,
            'idempotency_key' => $newKey,
            'items'           => [
                ['medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 2],
            ],
        ])->assertRedirect();

        $newTxn = PharmacyPosTransaction::with('items')->where('idempotency_key', $newKey)->firstOrFail();
        $this->assertEquals(11.00, (float) $newTxn->items->first()->unit_price);
        $this->assertEquals(22.00, (float) $newTxn->grand_total);

        // 4. Historical transaction and its receipt preserve original transaction-time price (₱8.50 / ₱17.00)
        $histTxn->refresh();
        $this->assertEquals(8.50, (float) $histTxn->items->first()->unit_price);
        $this->assertEquals(17.00, (float) $histTxn->grand_total);
        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.pos.receipt', $histTxn->id))
            ->assertStatus(200)
            ->assertSee('8.50')
            ->assertSee('17.00');

        // 5. Newly registered product activated after price approval starts with 0 stock (cannot be sold until restocked)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.products.store'), [
            'sku'                     => 'MED-950',
            'generic_name'            => 'Montelukast',
            'brand_name'              => 'Singulair',
            'medication_name'         => 'Montelukast 10mg Tablet',
            'category'                => 'Allergy',
            'strength'                => '10mg',
            'dosage_form'             => 'Tablet',
            'route_of_administration' => 'Oral',
            'unit'                    => 'tablet',
            'min_stock_level'         => 10,
            'reorder_level'           => 20,
            'acquisition_cost'        => 14.00,
            'proposed_selling_price'  => 24.00,
        ]);
        $newProd = \App\Models\PharmacyProduct::where('sku', 'MED-950')->firstOrFail();

        $this->actingAs($this->pharmacist)->post(route('pharmacy.products.pricing.request', $newProd->id), [
            'proposed_selling_price'   => 24.00,
            'reason'                   => 'Initial formulary approved price.',
            'requested_effective_date' => now()->toDateString(),
        ]);
        $newProdAdj = \App\Models\PharmacyPriceAdjustment::where('pharmacy_product_id', $newProd->id)->latest('id')->firstOrFail();
        $this->actingAs($this->admin)->patch(route('pharmacy.products.pricing.approve', $newProdAdj->id), [
            'approval_reference_no' => 'MEMO-950',
            'approver_name'         => 'Dr. Roberto Santos',
            'approver_position'     => 'Medical Director',
            'approval_date'         => now()->toDateString(),
        ]);
        $this->actingAs($superAdmin)->patch(route('pharmacy.products.pricing.implement', $newProdAdj->id), [
            'effective_date' => now()->toDateString(),
        ]);
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.products.status', $newProd->id), [
            'status' => \App\Models\PharmacyProduct::STATUS_ACTIVE,
        ])->assertSessionHasNoErrors();

        $zeroStockKey = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'patient_type'    => 'Outpatient',
            'customer_name'   => 'Zero Stock Buyer',
            'payment_method'  => 'Cash',
            'amount_tendered' => 100.00,
            'idempotency_key' => $zeroStockKey,
            'items'           => [
                ['medication_name' => 'Montelukast 10mg Tablet', 'quantity' => 2],
            ],
        ])->assertSessionHas('error');

        $stockProvider->recordStockAdjustment(
            medicationName: 'Montelukast 10mg Tablet',
            quantityDelta: 50,
            adjustmentType: \App\Models\PharmacyStockAdjustment::TYPE_RESTOCK,
            medicineCode: 'MED-950',
            lotNumber: 'MON-2026-001',
            expiryDate: '2028-06-30',
            reason: 'Initial batch delivery received.',
            adjustedBy: $this->pharmacist->id
        );

        $restockedKey = (string) Str::uuid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'patient_type'    => 'Outpatient',
            'customer_name'   => 'Restocked Buyer',
            'payment_method'  => 'Cash',
            'amount_tendered' => 100.00,
            'idempotency_key' => $restockedKey,
            'items'           => [
                ['medication_name' => 'Montelukast 10mg Tablet', 'quantity' => 2],
            ],
        ])->assertRedirect();
        $restockedTxn = PharmacyPosTransaction::where('idempotency_key', $restockedKey)->firstOrFail();
        $this->assertEquals(48.00, (float) $restockedTxn->grand_total);

        // 6. Deactivating a product excludes it from sellable POS catalog and blocks POS sales
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.products.status', $product->id), [
            'status'              => \App\Models\PharmacyProduct::STATUS_INACTIVE,
            'deactivation_reason' => 'Temporarily recalled batch for quality inspection.',
        ])->assertSessionHasNoErrors();

        $activeCodesAfterDeactivation = collect($stockProvider->getAllMedicationStock())->pluck('code')->all();
        $this->assertNotContains('MED-001', $activeCodesAfterDeactivation);

        $deactivatedSaleKey = (string) Str::uuid();
        $deactivatedSaleRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'patient_type'    => 'Outpatient',
            'customer_name'   => 'Blocked Buyer',
            'payment_method'  => 'Cash',
            'amount_tendered' => 50.00,
            'idempotency_key' => $deactivatedSaleKey,
            'items'           => [
                ['medication_name' => 'Paracetamol 500mg Tablet', 'quantity' => 1],
            ],
        ]);
        $deactivatedSaleRes->assertSessionHas('error');
        $this->assertNull(PharmacyPosTransaction::where('idempotency_key', $deactivatedSaleKey)->first());
    }

    public function test_product_catalog_rbac_and_price_history_immutability(): void
    {
        $product = \App\Models\PharmacyProduct::where('sku', 'MED-001')->firstOrFail();

        // 1. Authorized roles can view Product Catalog and embedded Price Change History
        $this->actingAs($this->pharmacist)->get(route('pharmacy.products.index'))->assertStatus(200);
        $this->actingAs($this->pharmacist)->get(route('pharmacy.products.show', $product->id))->assertStatus(200);

        // 2. Unauthorized clinical roles (e.g. doctor, rad-tech) are blocked (403)
        $this->actingAs($this->doctorA)->get(route('pharmacy.products.index'))->assertStatus(403);
        $this->actingAs($this->radTech)->get(route('pharmacy.products.show', $product->id))->assertStatus(403);

        // 3. Price Change History records are immutable and cannot be overwritten or deleted
        $history = \App\Models\PharmacyPriceHistory::firstOrFail();

        try {
            $history->update(['new_selling_price' => 999.99]);
            $this->fail('Expected LogicException when overwriting immutable PharmacyPriceHistory price field.');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('Immutable price history record', $e->getMessage());
        }

        $this->expectException(\LogicException::class);
        $history->delete();
    }
}
