<?php

namespace Tests\Feature;

use App\Models\PharmacyInventoryBatch;
use App\Models\PharmacyInventoryCount;
use App\Models\PharmacyOrderRequest;
use App\Models\PharmacyOrderRequestItem;
use App\Models\PharmacyProduct;
use App\Models\PharmacyStockAdjustment;
use App\Models\PharmacyStockMovement;
use App\Models\PharmacySupplyReceiving;
use App\Models\User;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use App\Services\Pharmacy\MockMedicationStockProvider;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PharmacyInventoryRestructuringTest extends TestCase
{
    use DatabaseTransactions;

    protected User $pharmacist;
    protected User $admin;
    protected User $superAdmin;
    protected User $doctor;

    protected function setUp(): void
    {
        parent::setUp();
        MockMedicationStockProvider::reset();

        $this->pharmacist = $this->createUserWithRole('pharmacist', 'Restructure Pharmacist');
        $this->admin      = $this->createUserWithRole('admin', 'Pharmacy Supervisor Admin');
        $this->superAdmin = $this->createUserWithRole('super_admin', 'System Super Admin');
        $this->doctor     = $this->createUserWithRole('doctor', 'Unauthorized Doctor');
    }

    protected function createUserWithRole(string $roleSlug, string $name): User
    {
        $user = User::create([
            'name'      => $name,
            'email'     => $roleSlug . '.' . uniqid() . '@dtcs.local',
            'password'  => Hash::make('Password123!'),
            'role'      => $roleSlug,
            'is_active' => true,
        ]);

        $roleId = \Illuminate\Support\Facades\DB::table('roles')->where('slug', $roleSlug)->value('id');
        if ($roleId) {
            \Illuminate\Support\Facades\DB::table('role_user')->updateOrInsert([
                'user_id' => $user->id,
                'role_id' => $roleId,
            ]);
        }

        return $user->fresh();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. SIDEBAR STRUCTURE & NAVIGATION
    // ─────────────────────────────────────────────────────────────────────────

    public function test_01_pharmacist_sidebar_and_unified_products_and_pricing_page(): void
    {
        $res = $this->actingAs($this->pharmacist)->get(route('pharmacy.products.index'));
        $res->assertStatus(200);

        // Single direct Products & Pricing sidebar link (no submenu collapse for Products & Pricing)
        $res->assertSee('Products &amp; Pricing', false);
        $res->assertDontSee('id="grp-pms-products-pricing"', false);

        // Direct Stock Monitoring & single direct Supply Requests sidebar links remain intact; sub-links removed
        $res->assertSee('Stock Monitoring');
        $res->assertDontSee('id="grp-pms-stock-mgmt"', false);
        $res->assertDontSee('Inventory Counts');
        $res->assertDontSee('Stock Adjustments');
        $res->assertDontSee('Stock Movement History');
        $res->assertSee('Supply Requests');
        $res->assertDontSee('id="grp-pms-supply-requests"', false);
        $res->assertDontSee('Create Supply Request');
        $res->assertDontSee('Request Tracking');
        $res->assertDontSee('Receive Deliveries');
        $res->assertDontSee('> Purchase Orders', false);

        // Unified Supply Requests page renders all 3 sections vertically on ONE page (no tabs)
        $supplyPage = $this->actingAs($this->pharmacist)->get(route('pharmacy.orders.index'));
        $supplyPage->assertStatus(200);
        $supplyPage->assertSeeInOrder([
            'Create Supply Request',
            'Request Tracking',
            'Receive Deliveries',
        ]);
        $supplyPage->assertDontSee('SECTION 1');
        $supplyPage->assertDontSee('SECTION 2');
        $supplyPage->assertDontSee('SECTION 3');
        $supplyPage->assertDontSee('Requesting Dept');
        $supplyPage->assertDontSee('Destination Subsystem');
        $supplyPage->assertDontSee('Requested By');
        $supplyPage->assertDontSee('role="tablist"', false);

        // Product Catalog displayed cleanly without redundant Selling Price Directory or Section pills
        $res->assertSeeInOrder([
            'Add New Medicine',
            'Search Product Catalog',
        ]);
        $res->assertDontSee('Product Selling Price Directory');
        $res->assertDontSee('SECTION 1');
        $res->assertDontSee('SECTION 2');
        $res->assertDontSee('SECTION 3');
        $res->assertDontSee('Price Adjustment History Records');
        $res->assertDontSee('role="tablist"', false);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. PRODUCTS & PRICING
    // ─────────────────────────────────────────────────────────────────────────

    public function test_02_add_new_medicine_auto_sku_generic_immediate_active_with_zero_initial_stock(): void
    {
        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.products.create'))
            ->assertStatus(200)
            ->assertSee('Add New Medicine')
            ->assertSee('Product Information')
            ->assertSee('Dosage &amp; Formulation', false)
            ->assertSee('Inventory &amp; Pricing', false)
            ->assertDontSee('Pending Approval');

        $batchCountBefore = PharmacyInventoryBatch::count();
        $movCountBefore   = PharmacyStockMovement::count();

        // Register a generic medicine WITHOUT brand_name, WITHOUT manual sku, WITHOUT initial_status
        $genericName = 'Loratadine Generic ' . rand(1000, 9999);
        $res = $this->actingAs($this->pharmacist)->post(route('pharmacy.products.store'), [
            'return_to'               => 'products',
            'generic_name'            => $genericName,
            'brand_name'              => '',
            'category'                => 'Allergy',
            'strength'                => '10 mg',
            'dosage_form'             => 'Tablet',
            'route_of_administration' => 'Oral',
            'unit'                    => 'tablet',
            'reorder_level'           => 30,
            'acquisition_cost'        => 8.00,
            'approved_selling_price'  => 16.50,
            'requires_prescription'   => 0,
        ]);

        $product = PharmacyProduct::where('generic_name', $genericName)->firstOrFail();
        $res->assertRedirect(route('pharmacy.products.index'));

        // Auto-generated standardized SKU, optional brand name stored cleanly as null, immediately Active with approved selling price
        $this->assertEquals('MED-LORA-10TAB-1', $product->sku);
        $this->assertNull($product->brand_name);
        $this->assertEquals(PharmacyProduct::STATUS_ACTIVE, $product->status);
        $this->assertEquals(PharmacyProduct::PRICING_ACTIVE, $product->pricing_status);
        $this->assertEquals(16.50, $product->getActiveSellingPrice());
        $this->assertEquals($this->pharmacist->id, $product->created_by);

        // Zero initial stock & no auto-created inventory batch or movement
        $this->assertEquals($batchCountBefore, PharmacyInventoryBatch::count());
        $this->assertEquals($movCountBefore, PharmacyStockMovement::count());
        $this->assertEquals(0, PharmacyInventoryBatch::where('pharmacy_product_id', $product->id)->sum('quantity_on_hand'));

        // Immediately visible in live POS/stock catalog with 0 stock (blocked from sale until delivery received)
        /** @var MedicationStockProviderInterface $provider */
        $provider = app(MedicationStockProviderInterface::class);
        $posItem  = collect($provider->getAllMedicationStock())->first(fn ($s) => $s->code === $product->sku);
        $this->assertNotNull($posItem);
        $this->assertEquals(0, $posItem->availableQuantity);
        $this->assertEquals(16.50, $posItem->unitPrice);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. STOCK MANAGEMENT — INVENTORY COUNTS
    // ─────────────────────────────────────────────────────────────────────────

    public function test_03_inventory_count_workflow_computes_variance_and_generates_auditable_adjustment_on_approval(): void
    {
        $product = PharmacyProduct::where('sku', 'MED-001')->firstOrFail();
        /** @var MedicationStockProviderInterface $provider */
        $provider    = app(MedicationStockProviderInterface::class);
        $stockBefore = $provider->getStockForMedication($product->medication_name)->availableQuantity;

        // 1. Pharmacist creates a count scoped to this product
        $createRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.inventory.counts.store'), [
            'title'       => 'Spot Count Paracetamol',
            'count_date'  => date('Y-m-d'),
            'product_ids' => [$product->id],
        ]);

        $count = PharmacyInventoryCount::latest('id')->firstOrFail();
        $createRes->assertRedirect(route('pharmacy.inventory.counts.show', $count));
        $item = $count->items()->firstOrFail();
        $this->assertEquals($stockBefore, $item->system_quantity);

        // 2. Pharmacist records physical quantity (5 units less than system)
        $physicalQty = max(0, $stockBefore - 5);
        $expectedVar = $physicalQty - $stockBefore;

        $this->actingAs($this->pharmacist)->post(route('pharmacy.inventory.counts.entries', $count), [
            'items' => [
                $item->id => [
                    'physical_quantity' => $physicalQty,
                    'remarks'           => 'Missing 5 tablets during physical shelf audit',
                ],
            ],
        ])->assertRedirect(route('pharmacy.inventory.counts.show', $count));

        $item->refresh();
        $this->assertEquals($expectedVar, $item->variance);

        // Saving physical count NEVER silently overwrites live stock
        $this->assertEquals($stockBefore, $provider->getStockForMedication($product->medication_name)->availableQuantity);

        // 3. Submit count for review
        $this->actingAs($this->pharmacist)->post(route('pharmacy.inventory.counts.submit', $count))
            ->assertRedirect(route('pharmacy.inventory.counts.show', $count));
        $this->assertEquals(PharmacyInventoryCount::STATUS_SUBMITTED, $count->fresh()->status);

        // 4. Ordinary pharmacist cannot approve inventory count (403)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.inventory.counts.approve', $count))
            ->assertStatus(403);

        // 5. Supervisor Admin approves count -> generates StockAdjustment + StockMovement and updates stock
        $this->actingAs($this->admin)->post(route('pharmacy.inventory.counts.approve', $count), [
            'review_notes' => 'Verified shelf variance with audit team.',
        ])->assertRedirect(route('pharmacy.inventory.counts.show', $count));

        $count->refresh();
        $item->refresh();
        $this->assertEquals(PharmacyInventoryCount::STATUS_COMPLETED, $count->status);
        $this->assertNotNull($item->pharmacy_stock_adjustment_id);

        $adj = PharmacyStockAdjustment::findOrFail($item->pharmacy_stock_adjustment_id);
        $this->assertEquals(PharmacyStockAdjustment::TYPE_INVENTORY_CORRECTION, $adj->adjustment_type);
        $this->assertEquals($expectedVar, $adj->quantity_delta);
        $this->assertEquals(PharmacyStockAdjustment::STATUS_COMPLETED, $adj->status);

        $movement = PharmacyStockMovement::where('reference_no', $count->count_no)->first();
        $this->assertNotNull($movement);
        $this->assertEquals($expectedVar, $movement->quantity);
        $this->assertEquals($physicalQty, $provider->getStockForMedication($product->medication_name)->availableQuantity);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. STOCK MANAGEMENT — STOCK ADJUSTMENTS & MOVEMENT HISTORY
    // ─────────────────────────────────────────────────────────────────────────

    public function test_04_stock_adjustment_requires_reason_prevents_negative_stock_and_enforces_supervisor_approval(): void
    {
        $product = PharmacyProduct::where('sku', 'MED-001')->firstOrFail();
        /** @var MedicationStockProviderInterface $provider */
        $provider    = app(MedicationStockProviderInterface::class);
        $stockBefore = $provider->getStockForMedication($product->medication_name)->availableQuantity;

        // 1. Missing reason fails validation
        $this->actingAs($this->pharmacist)->post(route('pharmacy.inventory.adjustments.store'), [
            'pharmacy_product_id' => $product->id,
            'adjustment_type'     => PharmacyStockAdjustment::TYPE_DAMAGED_WRITE_OFF,
            'quantity'            => 3,
            'reason'              => '',
        ])->assertSessionHasErrors('reason');

        // 2. Deduction exceeding available stock (negative stock attempt) is blocked
        $this->actingAs($this->pharmacist)->post(route('pharmacy.inventory.adjustments.store'), [
            'pharmacy_product_id' => $product->id,
            'adjustment_type'     => PharmacyStockAdjustment::TYPE_DECREASE,
            'quantity'            => $stockBefore + 50,
            'reason'              => 'Attempting invalid excessive deduction',
        ])->assertSessionHasErrors('quantity');

        // 3. Valid Damaged adjustment is created as Pending Approval (does NOT mutate stock yet)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.inventory.adjustments.store'), [
            'pharmacy_product_id'     => $product->id,
            'adjustment_type'         => PharmacyStockAdjustment::TYPE_DAMAGED_WRITE_OFF,
            'quantity'                => 4,
            'reason'                  => 'Blister packs water-damaged during storage leak.',
            'supporting_document_ref' => 'INC-2026-088',
        ])->assertRedirect(route('pharmacy.inventory.adjustments'));

        $adj = PharmacyStockAdjustment::latest('id')->firstOrFail();
        $this->assertEquals(PharmacyStockAdjustment::STATUS_PENDING_APPROVAL, $adj->status);
        $this->assertEquals(-4, $adj->quantity_delta);
        $this->assertEquals($stockBefore, $provider->getStockForMedication($product->medication_name)->availableQuantity);

        // 4. Pharmacist cannot approve their own stock adjustment (403)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.inventory.adjustments.approve', $adj))
            ->assertStatus(403);

        // 5. Supervisor approves -> stock decreases by 4 and movement ledger records it
        $this->actingAs($this->admin)->post(route('pharmacy.inventory.adjustments.approve', $adj))
            ->assertRedirect(route('pharmacy.inventory.adjustments'));

        $adj->refresh();
        $this->assertEquals(PharmacyStockAdjustment::STATUS_COMPLETED, $adj->status);
        $this->assertEquals($stockBefore - 4, $provider->getStockForMedication($product->medication_name)->availableQuantity);

        $movement = PharmacyStockMovement::where('reference_no', $adj->adjustment_no)->first();
        $this->assertNotNull($movement);
        $this->assertEquals(-4, $movement->quantity);

        // 6. Dedicated Stock Movement History page renders the recorded movement
        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.inventory.movements', ['search' => $adj->adjustment_no]))
            ->assertStatus(200)
            ->assertSee($adj->adjustment_no)
            ->assertSee('Read-Only');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 5. SUPPLY REQUESTS & RECEIVE DELIVERIES (PARTIAL, REJECTED, EXPIRED, IDEMPOTENT)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_05_supply_request_approval_and_receiving_posts_only_accepted_non_expired_stock_idempotently(): void
    {
        $product = PharmacyProduct::where('sku', 'MED-001')->firstOrFail();
        /** @var MedicationStockProviderInterface $provider */
        $provider    = app(MedicationStockProviderInterface::class);
        $stockBefore = $provider->getStockForMedication($product->medication_name)->availableQuantity;

        // 1. Pharmacist creates a Submitted Supply Request (does NOT increase stock)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => 'Central Supply & Inventory Subsystem',
            'priority'              => PharmacyOrderRequest::PRIORITY_HIGH,
            'reason'                => 'Weekly pharmacy shelf replenishment for high-demand analgesics.',
            'remarks'               => 'Deliver to Main Pharmacy Receiving Bay',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                [
                    'product_id'         => $product->id,
                    'medicine_code'      => $product->sku,
                    'product_name'       => $product->medication_name,
                    'quantity_requested' => 50,
                    'unit'               => 'tablet',
                ],
            ],
        ])->assertRedirect();

        $order = PharmacyOrderRequest::with('items')->latest('id')->firstOrFail();
        $reqItem = $order->items->firstOrFail();
        $this->assertEquals(PharmacyOrderRequest::PRIORITY_HIGH, $order->priority);
        $this->assertEquals($stockBefore, $provider->getStockForMedication($product->medication_name)->availableQuantity);

        // 2. Pharmacy requester CANNOT self-approve on behalf of supplying department (403)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.external-approval', $order), [
            'approved_by_name'             => 'Self Approver',
            'external_subsystem_reference' => 'EXT-SELF-01',
        ])->assertStatus(403);

        // 3. Supervisor records external supplying department approval -> STILL does NOT increase stock
        $this->actingAs($this->admin)->post(route('pharmacy.orders.external-approval', $order), [
            'approved_by_name'             => 'Central Supply Manager',
            'external_subsystem_reference' => 'CS-APPR-2026-091',
            'approval_notes'               => 'Approved for dispatch in 2 batches.',
        ])->assertRedirect(route('pharmacy.orders.show', $order));

        $this->assertEquals(PharmacyOrderRequest::STATUS_APPROVED, $order->fresh()->status);
        $this->assertEquals($stockBefore, $provider->getStockForMedication($product->medication_name)->availableQuantity);

        // 4. Attempting to accept an EXPIRED batch is rejected by validation
        $this->actingAs($this->pharmacist)->post(route('pharmacy.supply-requests.receiving.store'), [
            'pharmacy_order_request_id' => $order->id,
            'delivery_reference'        => 'DR-EXPIRED-001',
            'received_date'             => date('Y-m-d'),
            'items'                     => [
                [
                    'order_request_item_id' => $reqItem->id,
                    'delivered_quantity'    => 10,
                    'accepted_quantity'     => 10,
                    'rejected_quantity'     => 0,
                    'lot_number'            => 'LOT-EXP-001',
                    'expiry_date'           => date('Y-m-d', strtotime('-5 days')),
                ],
            ],
        ])->assertSessionHasErrors('items.0.expiry_date');

        // 5. Partial delivery: 30 delivered -> 25 accepted, 5 rejected (damaged) with reason
        $idempKey = 'RCV-IDEMP-' . uniqid();
        $this->actingAs($this->pharmacist)->post(route('pharmacy.supply-requests.receiving.store'), [
            'pharmacy_order_request_id' => $order->id,
            'delivery_reference'        => 'DR-2026-PART1',
            'received_date'             => date('Y-m-d'),
            'idempotency_key'           => $idempKey,
            'items'                     => [
                [
                    'order_request_item_id' => $reqItem->id,
                    'delivered_quantity'    => 30,
                    'accepted_quantity'     => 25,
                    'rejected_quantity'     => 5,
                    'lot_number'            => 'LOT-RCV-2027A',
                    'expiry_date'           => date('Y-m-d', strtotime('+18 months')),
                    'rejection_reason'      => '5 tablets had broken blister seals',
                ],
            ],
        ])->assertRedirect();

        $rcv1 = PharmacySupplyReceiving::latest('id')->firstOrFail();
        // Before confirmation, stock has NOT increased yet
        $this->assertEquals($stockBefore, $provider->getStockForMedication($product->medication_name)->availableQuantity);

        // 6. Confirm Receipt -> ONLY 25 accepted units added to stock (5 rejected excluded!)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.supply-requests.receiving.confirm', $rcv1))
            ->assertRedirect(route('pharmacy.supply-requests.receiving.show', $rcv1));

        $rcv1->refresh();
        $this->assertEquals(PharmacySupplyReceiving::STATUS_COMPLETED_DISCREPANCY, $rcv1->status);
        $this->assertEquals(PharmacyOrderRequest::STATUS_PARTIALLY_FULFILLED, $order->fresh()->status);
        $this->assertEquals($stockBefore + 25, $provider->getStockForMedication($product->medication_name)->availableQuantity);
        $this->assertEquals(25, $reqItem->fresh()->quantity_fulfilled);

        // Verify traceable Receiving movement created
        $rcvMove = PharmacyStockMovement::where('reference_no', $rcv1->receiving_no)->first();
        $this->assertNotNull($rcvMove);
        $this->assertEquals(PharmacyStockMovement::TYPE_RECEIVING, $rcvMove->movement_type);
        $this->assertEquals(25, $rcvMove->quantity);

        // 7. Re-confirming the same receiving record is idempotent (no duplicate stock increase!)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.supply-requests.receiving.confirm', $rcv1))
            ->assertRedirect(route('pharmacy.supply-requests.receiving.show', $rcv1));
        $this->assertEquals($stockBefore + 25, $provider->getStockForMedication($product->medication_name)->availableQuantity);

        // 8. Second partial delivery completes remaining 25 units -> Request becomes Fulfilled
        $this->actingAs($this->pharmacist)->post(route('pharmacy.supply-requests.receiving.store'), [
            'pharmacy_order_request_id' => $order->id,
            'delivery_reference'        => 'DR-2026-PART2',
            'received_date'             => date('Y-m-d'),
            'confirm_now'               => 1,
            'items'                     => [
                [
                    'order_request_item_id' => $reqItem->id,
                    'delivered_quantity'    => 25,
                    'accepted_quantity'     => 25,
                    'rejected_quantity'     => 0,
                    'lot_number'            => 'LOT-RCV-2027B',
                    'expiry_date'           => date('Y-m-d', strtotime('+20 months')),
                ],
            ],
        ])->assertRedirect();

        $rcv2 = PharmacySupplyReceiving::latest('id')->firstOrFail();
        $this->assertEquals(PharmacySupplyReceiving::STATUS_FULLY_RECEIVED, $rcv2->status);
        $this->assertEquals(PharmacyOrderRequest::STATUS_FULFILLED, $order->fresh()->status);
        $this->assertEquals(50, $reqItem->fresh()->quantity_fulfilled);
        $this->assertEquals($stockBefore + 50, $provider->getStockForMedication($product->medication_name)->availableQuantity);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 6. RBAC & SECURITY ISOLATION
    // ─────────────────────────────────────────────────────────────────────────

    public function test_06_unauthorized_roles_are_blocked_from_all_inventory_management_endpoints(): void
    {
        $this->actingAs($this->doctor)->get(route('pharmacy.products.create'))->assertStatus(403);
        $this->actingAs($this->doctor)->postJson(route('pharmacy.products.categories.store'), ['name' => 'Unauthorized Cat'])->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('pharmacy.inventory.counts'))->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('pharmacy.inventory.adjustments'))->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('pharmacy.inventory.movements'))->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('pharmacy.supply-requests.receiving.index'))->assertStatus(403);
        $this->actingAs($this->doctor)->get(route('pharmacy.supply-requests.receiving.create'))->assertStatus(403);
    }

    public function test_07_category_management_supports_adding_deduping_and_protecting_assigned_categories(): void
    {
        $catName = 'Cardiovascular ' . rand(100, 999);

        // 1. Authorized pharmacist creates a new category via AJAX without page reload or approval workflow
        $createRes = $this->actingAs($this->pharmacist)->postJson(route('pharmacy.products.categories.store'), [
            'name' => $catName,
        ]);
        $createRes->assertStatus(201)->assertJson([
            'name'      => $catName,
            'is_active' => true,
        ]);

        $category = \App\Models\PharmacyCategory::where('name', $catName)->firstOrFail();

        // 2. Case-insensitive duplicate category is rejected on backend (422)
        $this->actingAs($this->pharmacist)->postJson(route('pharmacy.products.categories.store'), [
            'name' => strtolower($catName),
        ])->assertStatus(422)->assertJsonValidationErrors('name');

        // 3. Assign a new product to this category
        $this->actingAs($this->pharmacist)->post(route('pharmacy.products.store'), [
            'return_to'               => 'products',
            'generic_name'            => 'Atenolol Test ' . rand(1000, 9999),
            'category'                => $catName,
            'strength'                => '50 mg',
            'dosage_form'             => 'Tablet',
            'route_of_administration' => 'Oral',
            'unit'                    => 'tablet',
            'reorder_level'           => 20,
            'acquisition_cost'        => 5.00,
            'approved_selling_price'  => 10.00,
        ])->assertRedirect(route('pharmacy.products.index'));

        // 4. Attempting to delete a category assigned to products is blocked (422)
        $this->actingAs($this->pharmacist)->deleteJson(route('pharmacy.products.categories.destroy', $category))
            ->assertStatus(422);
        $this->assertNotNull($category->fresh());

        // 5. Deactivating (archiving) is allowed and preserves existing product records
        $this->actingAs($this->pharmacist)->patchJson(route('pharmacy.products.categories.deactivate', $category))
            ->assertStatus(200)
            ->assertJson(['is_active' => false]);
        $this->assertFalse($category->fresh()->is_active);
    }

    public function test_08_stock_monitoring_search_bar_renders_cleanly_without_removed_filter_controls(): void
    {
        $res = $this->actingAs($this->pharmacist)->get(route('pharmacy.inventory.items'));
        $res->assertStatus(200);

        $res->assertSee('Search Inventory');
        $res->assertDontSee('id="smCombinedFilterBtn"', false);
        $res->assertDontSee('class="sw-filter-actions"', false);

        // KPI status filter & search query parameters remain functional
        $filtered = $this->actingAs($this->pharmacist)->get(route('pharmacy.inventory.items', [
            'filter' => 'available',
            'search' => 'Paracetamol',
        ]));
        $filtered->assertStatus(200)->assertSee('Medicine Stock Directory');
    }

    public function test_09_newly_added_medicine_appears_in_pos_under_custom_category_and_updates_on_receiving(): void
    {
        // 1. Add a new category and register a brand-new medicine with 0 initial stock
        $this->actingAs($this->pharmacist)->postJson(route('pharmacy.products.categories.store'), [
            'name' => 'Antibiotics',
        ])->assertStatus(201);

        $this->actingAs($this->pharmacist)->post(route('pharmacy.products.store'), [
            'return_to'               => 'products',
            'generic_name'            => 'Cefixime',
            'brand_name'              => 'Zimex',
            'category'                => 'Antibiotics',
            'strength'                => '400 mg',
            'dosage_form'             => 'Capsule',
            'route_of_administration' => 'Oral',
            'unit'                    => 'capsule',
            'reorder_level'           => 10,
            'acquisition_cost'        => 28.00,
            'approved_selling_price'  => 45.50,
            'requires_prescription'   => 0,
        ])->assertRedirect(route('pharmacy.products.index'));

        $product = PharmacyProduct::where('generic_name', 'Cefixime')->firstOrFail();
        $this->assertEquals(PharmacyProduct::STATUS_ACTIVE, $product->status);
        $this->assertEquals(45.50, $product->getActiveSellingPrice());
        $this->assertEquals(0, PharmacyInventoryBatch::where('pharmacy_product_id', $product->id)->count());

        // 2. POS displays the newly created medicine, its new category tab, its selling price, and marks it Out of Stock (NOT Expired)
        $posAll = $this->actingAs($this->pharmacist)->get(route('pharmacy.pos.index'));
        $posAll->assertStatus(200);
        $posAll->assertSee('Antibiotics');
        $posAll->assertSee($product->medication_name);
        $posAll->assertSee('45.50');
        $posAll->assertSee('id="card_product_' . $product->sku . '"', false);
        $posAll->assertSee('data-stock-status="out"', false);

        // 3. Searchable in POS by generic name, brand name, and filterable under its exact category
        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.pos.index', ['search' => 'Cefixime']))
            ->assertStatus(200)
            ->assertSee($product->medication_name);

        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.pos.index', ['search' => 'Zimex']))
            ->assertStatus(200)
            ->assertSee($product->medication_name);

        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.pos.index', ['category' => 'Antibiotics']))
            ->assertStatus(200)
            ->assertSee($product->medication_name);

        // 4. Zero-stock medicine cannot be dispensed via POS
        $blockedCheckout = $this->actingAs($this->pharmacist)
            ->from(route('pharmacy.pos.index'))
            ->post(route('pharmacy.pos.checkout'), [
                'sale_type'       => 'walk_in',
                'payment_method'  => 'Cash',
                'amount_tendered' => 100,
                'idempotency_key' => 'POS-ZERO-' . uniqid(),
                'items'           => [
                    [
                        'medicine_code'   => $product->sku,
                        'medication_name' => $product->medication_name,
                        'quantity'        => 1,
                    ],
                ],
            ]);
        $blockedCheckout->assertSessionHasErrors('items');

        // 5. Receiving and confirming stock via Supply Requests updates POS availability & allows checkout
        $order = PharmacyOrderRequest::create([
            'order_reference'       => 'POR-POS-INT-' . rand(1000, 9999),
            'requesting_department' => 'Central Hospital Pharmacy (PMS)',
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'priority'              => PharmacyOrderRequest::PRIORITY_NORMAL,
            'requested_by'          => $this->pharmacist->id,
            'request_date'          => now(),
            'reason'                => 'Initial stock replenishment for Cefixime',
            'status'                => PharmacyOrderRequest::STATUS_APPROVED,
            'approved_at'           => now(),
        ]);

        $orderItem = PharmacyOrderRequestItem::create([
            'pharmacy_order_request_id' => $order->id,
            'pharmacy_product_id'       => $product->id,
            'medicine_code'             => $product->sku,
            'product_name'              => $product->medication_name,
            'unit'                      => 'capsule',
            'current_stock'             => 0,
            'quantity_requested'        => 25,
            'quantity_fulfilled'        => 0,
        ]);

        // Request Tracking search filters strictly by Order Reference & maps statuses clearly without confusing API ack with physical receipt
        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.orders.index', ['search' => $order->order_reference]))
            ->assertStatus(200)
            ->assertSee($order->order_reference)
            ->assertSee('Subsystem Acknowledged')
            ->assertSee('To Receive')
            ->assertDontSee('Under Review')
            ->assertDontSee('Received by Subsystem');

        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.orders.index', ['status' => 'To Receive']))
            ->assertStatus(200)
            ->assertSee($order->order_reference);

        // Order Details page shows Order Request & Integration Details without manual status update form or flow card
        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.orders.show', $order))
            ->assertStatus(200)
            ->assertSee('Order Request')
            ->assertSee('To Receive')
            ->assertDontSee('Order Status Flow')
            ->assertDontSee('Update Order Status / Approval')
            ->assertDontSee('Target Order Status');

        // Request Tracking actions: Cancel ONLY allowed on Submitted; Delete ONLY allowed on Draft
        $draftOrder = PharmacyOrderRequest::create([
            'order_reference'       => 'POR-DRAFT-DEL-' . rand(1000, 9999),
            'requesting_department' => 'Central Hospital Pharmacy (PMS)',
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'priority'              => PharmacyOrderRequest::PRIORITY_NORMAL,
            'requested_by'          => $this->pharmacist->id,
            'request_date'          => now(),
            'reason'                => 'Draft test request',
            'status'                => PharmacyOrderRequest::STATUS_DRAFT,
        ]);

        $submittedOrder = PharmacyOrderRequest::create([
            'order_reference'       => 'POR-SUB-CAN-' . rand(1000, 9999),
            'requesting_department' => 'Central Hospital Pharmacy (PMS)',
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'priority'              => PharmacyOrderRequest::PRIORITY_NORMAL,
            'requested_by'          => $this->pharmacist->id,
            'request_date'          => now(),
            'reason'                => 'Submitted test request',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'submitted_at'          => now(),
        ]);

        // More options (⋮) dropdown renders with Delete Draft for Draft and Cancel Order for Submitted
        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.orders.index'))
            ->assertStatus(200)
            ->assertSee('bi-three-dots-vertical', false)
            ->assertSee('Cancel Order')
            ->assertSee('Delete Draft');

        // Cannot cancel Draft or Approved orders
        $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.orders.cancel', $draftOrder), ['cancellation_reason' => 'Should fail'])
            ->assertSessionHasErrors('status');
        $this->assertEquals(PharmacyOrderRequest::STATUS_DRAFT, $draftOrder->fresh()->status);

        $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.orders.cancel', $order), ['cancellation_reason' => 'Should fail'])
            ->assertSessionHasErrors('status');
        $this->assertEquals(PharmacyOrderRequest::STATUS_APPROVED, $order->fresh()->status);

        // Cannot delete Submitted or Approved orders
        $this->actingAs($this->pharmacist)
            ->delete(route('pharmacy.orders.destroy', $submittedOrder))
            ->assertSessionHasErrors('status');
        $this->assertDatabaseHas('pharmacy_order_requests', ['id' => $submittedOrder->id]);

        $this->actingAs($this->pharmacist)
            ->delete(route('pharmacy.orders.destroy', $order))
            ->assertSessionHasErrors('status');
        $this->assertDatabaseHas('pharmacy_order_requests', ['id' => $order->id]);

        // CAN cancel Submitted order
        $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.orders.cancel', $submittedOrder), ['cancellation_reason' => 'No longer needed'])
            ->assertRedirect(route('pharmacy.orders.index'));
        $this->assertEquals(PharmacyOrderRequest::STATUS_CANCELLED, $submittedOrder->fresh()->status);

        // CAN delete Draft order
        $this->actingAs($this->pharmacist)
            ->delete(route('pharmacy.orders.destroy', $draftOrder))
            ->assertRedirect(route('pharmacy.orders.index'));
        $this->assertDatabaseMissing('pharmacy_order_requests', ['id' => $draftOrder->id]);

        // Historical status 'Received by Subsystem' (Subsystem Acknowledged) MUST NOT unlock Receive Deliveries on its own
        $receivedOrder = PharmacyOrderRequest::create([
            'order_reference'       => 'POR-ORD-RCV-' . rand(1000, 9999),
            'requesting_department' => 'Central Hospital Pharmacy (PMS)',
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'priority'              => PharmacyOrderRequest::PRIORITY_NORMAL,
            'requested_by'          => $this->pharmacist->id,
            'request_date'          => now(),
            'reason'                => 'Order received by subsystem',
            'status'                => PharmacyOrderRequest::STATUS_RECEIVED,
        ]);

        PharmacyOrderRequestItem::create([
            'pharmacy_order_request_id' => $receivedOrder->id,
            'pharmacy_product_id'       => $product->id,
            'medicine_code'             => $product->sku,
            'product_name'              => $product->medication_name,
            'unit'                      => 'capsule',
            'current_stock'             => 0,
            'quantity_requested'        => 30,
            'quantity_fulfilled'        => 0,
        ]);

        $partialOrder = PharmacyOrderRequest::create([
            'order_reference'       => 'POR-PART-RCV-' . rand(1000, 9999),
            'requesting_department' => 'Central Hospital Pharmacy (PMS)',
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'priority'              => PharmacyOrderRequest::PRIORITY_NORMAL,
            'requested_by'          => $this->pharmacist->id,
            'request_date'          => now(),
            'reason'                => 'Partially received order',
            'status'                => PharmacyOrderRequest::STATUS_PARTIALLY_FULFILLED,
        ]);

        PharmacyOrderRequestItem::create([
            'pharmacy_order_request_id' => $partialOrder->id,
            'pharmacy_product_id'       => $product->id,
            'medicine_code'             => $product->sku,
            'product_name'              => $product->medication_name,
            'unit'                      => 'capsule',
            'current_stock'             => 0,
            'quantity_requested'        => 40,
            'quantity_fulfilled'        => 15,
        ]);

        $this->assertFalse($receivedOrder->isReadyForReceiving());
        $this->assertTrue($order->isReadyForReceiving());
        $this->assertTrue($partialOrder->isReadyForReceiving());

        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.orders.index'))
            ->assertStatus(200)
            ->assertSee($order->order_reference)
            ->assertSee($partialOrder->order_reference)
            ->assertSee('View Details')
            ->assertSee('Receive Delivery')
            ->assertSee('Receive Remaining');

        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.orders.index', ['search' => 'Initial stock replenishment for Cefixime']))
            ->assertStatus(200)
            ->assertSee('No subsystem order requests found.');

        $this->actingAs($this->pharmacist)->post(route('pharmacy.supply-requests.receiving.store'), [
            'pharmacy_order_request_id' => $order->id,
            'delivery_reference'        => 'DR-POS-SYNC-001',
            'received_date'             => now()->toDateString(),
            'confirm_now'               => 1,
            'items'                     => [
                [
                    'order_request_item_id' => $orderItem->id,
                    'delivered_quantity'    => 25,
                    'accepted_quantity'     => 25,
                    'rejected_quantity'     => 0,
                    'lot_number'            => 'LOT-CEF-001',
                    'expiry_date'           => now()->addMonths(18)->toDateString(),
                ],
            ],
        ])->assertRedirect();

        // POS now shows 25 Available and permits walk-in checkout
        $posAfterReceive = $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.pos.index', ['category' => 'Antibiotics']));
        $posAfterReceive->assertStatus(200)
            ->assertSee($product->medication_name)
            ->assertSee('25 Available');

        $checkoutRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'       => 'walk_in',
            'payment_method'  => 'Cash',
            'amount_tendered' => 100,
            'idempotency_key' => 'POS-OK-' . uniqid(),
            'items'           => [
                [
                    'medicine_code'   => $product->sku,
                    'medication_name' => $product->medication_name,
                    'quantity'        => 2,
                ],
            ],
        ]);
        $checkoutRes->assertRedirect();
        $checkoutRes->assertSessionHasNoErrors();

        $remainingQty = (int) PharmacyInventoryBatch::where('pharmacy_product_id', $product->id)->sum('quantity_on_hand');
        $this->assertEquals(23, $remainingQty);
    }

    public function test_10_standardized_sku_generation_abbreviations_variants_uniqueness_and_preservation(): void
    {
        // 1. Verify exact SKU format examples from specification: MED-{MEDICINE}-{STRENGTH}{FORM}-{PACKSIZE}
        $this->assertEquals(
            'MED-AMOX-500CAP-100',
            \App\Services\Pharmacy\PharmacySkuGenerator::generate('Amoxicillin', '500 mg', 'Capsule', 'Pack of 100')
        );
        $this->assertEquals(
            'MED-PARA-500TAB-10',
            \App\Services\Pharmacy\PharmacySkuGenerator::generate('Paracetamol', '500 mg', 'Tablet', 'Blister of 10')
        );
        $this->assertEquals(
            'MED-PARA-500TAB-100',
            \App\Services\Pharmacy\PharmacySkuGenerator::generate('Paracetamol', '500 mg', 'Tablet', 'Pack of 100')
        );
        $this->assertEquals(
            'MED-CETI-10TAB-10',
            \App\Services\Pharmacy\PharmacySkuGenerator::generate('Cetirizine', '10 mg', 'Tablet', '10')
        );
        $this->assertEquals(
            'MED-IBUP-200TAB-20',
            \App\Services\Pharmacy\PharmacySkuGenerator::generate('Ibuprofen', '200 mg', 'Tablet', '20')
        );
        $this->assertEquals(
            'MED-OMEP-20CAP-14',
            \App\Services\Pharmacy\PharmacySkuGenerator::generate('Omeprazole', '20 mg', 'Capsule', '14')
        );

        // 2. Verify centralized dosage form abbreviations
        $expectedForms = [
            'Tablet'     => 'TAB',
            'Capsule'    => 'CAP',
            'Syrup'      => 'SYR',
            'Suspension' => 'SUSP',
            'Injection'  => 'INJ',
            'Vial'       => 'VIAL',
            'Ampoule'    => 'AMP',
            'Cream'      => 'CRM',
            'Ointment'   => 'OINT',
            'Drops'      => 'DROP',
            'Inhaler'    => 'INH',
            'Nebule'     => 'NEB',
            'Sachet'     => 'SACH',
        ];
        foreach ($expectedForms as $formName => $expectedAbbr) {
            $this->assertEquals(
                $expectedAbbr,
                \App\Services\Pharmacy\PharmacySkuGenerator::abbreviateDosageForm($formName),
                "Failed dosage form abbreviation for [{$formName}]"
            );
        }

        // 3. Verify strength normalization
        $this->assertEquals('500', \App\Services\Pharmacy\PharmacySkuGenerator::normalizeStrength('500 mg'));
        $this->assertEquals('10', \App\Services\Pharmacy\PharmacySkuGenerator::normalizeStrength('10 mg'));
        $this->assertEquals('1G', \App\Services\Pharmacy\PharmacySkuGenerator::normalizeStrength('1 g'));
        $this->assertEquals('250MG5ML', \App\Services\Pharmacy\PharmacySkuGenerator::normalizeStrength('250 mg/5 mL'));
        $this->assertEquals('100MGML', \App\Services\Pharmacy\PharmacySkuGenerator::normalizeStrength('100 mg/mL'));

        // 4. Verify pack-size normalization
        $this->assertEquals('100', \App\Services\Pharmacy\PharmacySkuGenerator::normalizePackSize('Pack of 100'));
        $this->assertEquals('10', \App\Services\Pharmacy\PharmacySkuGenerator::normalizePackSize('Blister of 10'));
        $this->assertEquals('14', \App\Services\Pharmacy\PharmacySkuGenerator::normalizePackSize('14s'));
        $this->assertEquals('60ML', \App\Services\Pharmacy\PharmacySkuGenerator::normalizePackSize('Bottle of 60 mL'));
        $this->assertEquals('1', \App\Services\Pharmacy\PharmacySkuGenerator::normalizePackSize(null));

        // 5. Register product variants via Add New Medicine (different pack sizes & different strengths produce distinct SKUs)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.products.store'), [
            'return_to'               => 'products',
            'generic_name'            => 'Paracetamol',
            'brand_name'              => '',
            'category'                => 'Pain Relief',
            'strength'                => '500 mg',
            'dosage_form'             => 'Tablet',
            'route_of_administration' => 'Oral',
            'unit'                    => 'tablet',
            'packaging_type'          => 'Blister',
            'pack_size'               => '10',
            'reorder_level'           => 20,
            'acquisition_cost'        => 3.50,
            'approved_selling_price'  => 6.50,
        ])->assertRedirect(route('pharmacy.products.index'));

        $para10 = PharmacyProduct::where('sku', 'MED-PARA-500TAB-10')->firstOrFail();
        $this->assertEquals('MED-PARA-500TAB-10', $para10->sku);

        // Same medicine & strength but Pack of 100 -> MED-PARA-500TAB-100
        $this->actingAs($this->pharmacist)->post(route('pharmacy.products.store'), [
            'return_to'               => 'products',
            'generic_name'            => 'Paracetamol',
            'brand_name'              => '',
            'category'                => 'Pain Relief',
            'strength'                => '500 mg',
            'dosage_form'             => 'Tablet',
            'route_of_administration' => 'Oral',
            'unit'                    => 'tablet',
            'packaging_type'          => 'Box',
            'pack_size'               => '100',
            'reorder_level'           => 50,
            'acquisition_cost'        => 30.00,
            'approved_selling_price'  => 58.00,
        ])->assertRedirect(route('pharmacy.products.index'));

        $para100 = PharmacyProduct::where('sku', 'MED-PARA-500TAB-100')->firstOrFail();
        $this->assertNotEquals($para10->sku, $para100->sku);

        // Different strengths generate different SKUs (Amoxicillin 250 mg vs 500 mg Capsule, Pack of 100)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.products.store'), [
            'return_to'               => 'products',
            'generic_name'            => 'Amoxicillin',
            'category'                => 'Antibiotics',
            'strength'                => '250 mg',
            'dosage_form'             => 'Capsule',
            'route_of_administration' => 'Oral',
            'unit'                    => 'capsule',
            'packaging_type'          => 'Box',
            'pack_size'               => '100',
            'reorder_level'           => 25,
            'acquisition_cost'        => 4.00,
            'approved_selling_price'  => 8.00,
        ])->assertRedirect(route('pharmacy.products.index'));

        $this->actingAs($this->pharmacist)->post(route('pharmacy.products.store'), [
            'return_to'               => 'products',
            'generic_name'            => 'Amoxicillin',
            'category'                => 'Antibiotics',
            'strength'                => '500 mg',
            'dosage_form'             => 'Capsule',
            'route_of_administration' => 'Oral',
            'unit'                    => 'capsule',
            'packaging_type'          => 'Box',
            'pack_size'               => '100',
            'reorder_level'           => 25,
            'acquisition_cost'        => 6.00,
            'approved_selling_price'  => 12.00,
        ])->assertRedirect(route('pharmacy.products.index'));

        $amox250 = PharmacyProduct::where('sku', 'MED-AMOX-250CAP-100')->firstOrFail();
        $amox500 = PharmacyProduct::where('sku', 'MED-AMOX-500CAP-100')->firstOrFail();
        $this->assertNotEquals($amox250->sku, $amox500->sku);

        // 6. Duplicate SKU / product prevention when registering identical medicine, strength, dosage form, and pack size
        $dupResponse = $this->actingAs($this->pharmacist)->post(route('pharmacy.products.store'), [
            'return_to'               => 'products',
            'sku'                     => 'MED-PARA-500TAB-10',
            'generic_name'            => 'Paracetamol',
            'brand_name'              => '',
            'category'                => 'Pain Relief',
            'strength'                => '500mg',
            'dosage_form'             => 'Tablet',
            'route_of_administration' => 'Oral',
            'unit'                    => 'tablet',
            'pack_size'               => 'Blister of 10',
            'reorder_level'           => 20,
            'acquisition_cost'        => 3.50,
            'approved_selling_price'  => 6.50,
        ]);
        $dupResponse->assertSessionHasErrors(['sku', 'generic_name']);

        // 7. Distinct medicine sharing the same 4-letter prefix collides deterministically without overwriting existing product
        $this->actingAs($this->pharmacist)->post(route('pharmacy.products.store'), [
            'return_to'               => 'products',
            'generic_name'            => 'Cefalexin',
            'category'                => 'Antibiotics',
            'strength'                => '500 mg',
            'dosage_form'             => 'Capsule',
            'route_of_administration' => 'Oral',
            'unit'                    => 'capsule',
            'pack_size'               => '100',
            'reorder_level'           => 20,
            'acquisition_cost'        => 10.00,
            'approved_selling_price'  => 18.00,
        ])->assertRedirect(route('pharmacy.products.index'));

        $this->actingAs($this->pharmacist)->post(route('pharmacy.products.store'), [
            'return_to'               => 'products',
            'generic_name'            => 'Cefadroxil',
            'category'                => 'Antibiotics',
            'strength'                => '500 mg',
            'dosage_form'             => 'Capsule',
            'route_of_administration' => 'Oral',
            'unit'                    => 'capsule',
            'pack_size'               => '100',
            'reorder_level'           => 20,
            'acquisition_cost'        => 12.00,
            'approved_selling_price'  => 21.00,
        ])->assertRedirect(route('pharmacy.products.index'));

        $cefalexin  = PharmacyProduct::where('sku', 'MED-CEFA-500CAP-100')->firstOrFail();
        $cefadroxil = PharmacyProduct::where('generic_name', 'Cefadroxil')->firstOrFail();
        $this->assertEquals('MED-CEFA-500CAP-100', $cefalexin->sku);
        $this->assertEquals('MED-CEFA-500CAP-100-2', $cefadroxil->sku);

        // 8. POS and Product Catalog use the exact same standardized SKU
        $this->actingAs($this->pharmacist)->get(route('pharmacy.products.index', ['search' => 'MED-AMOX-500CAP-100']))
            ->assertStatus(200)
            ->assertSee('MED-AMOX-500CAP-100');

        $this->actingAs($this->pharmacist)->get(route('pharmacy.products.index', ['search' => 'MED-PARA-500TAB-10']))
            ->assertStatus(200)
            ->assertSee('MED-PARA-500TAB-10');

        $this->actingAs($this->pharmacist)->get(route('pharmacy.pos.index'))
            ->assertStatus(200)
            ->assertSee('MED-AMOX-500CAP-100')
            ->assertSee('MED-PARA-500TAB-10');

        // 9. Existing SKU preservation & historical transaction/inventory reference integrity
        $existingMed001 = PharmacyProduct::where('sku', 'MED-001')->firstOrFail();
        $movCountFor001 = PharmacyStockMovement::where('pharmacy_product_id', $existingMed001->id)
            ->orWhere('medicine_code', 'MED-001')
            ->count();

        // Updating product details without passing SKU preserves MED-001 intact
        $this->actingAs($this->pharmacist)->patch(route('pharmacy.products.update', $existingMed001->id), [
            'medication_name'         => $existingMed001->medication_name,
            'generic_name'            => $existingMed001->generic_name,
            'brand_name'              => $existingMed001->brand_name,
            'category'                => $existingMed001->category,
            'strength'                => $existingMed001->strength,
            'dosage_form'             => $existingMed001->dosage_form,
            'route_of_administration' => $existingMed001->route_of_administration,
            'unit'                    => $existingMed001->unit,
            'pack_size'               => '100',
            'min_stock_level'         => $existingMed001->min_stock_level,
            'reorder_level'           => $existingMed001->reorder_level,
            'acquisition_cost'        => 4.25,
        ])->assertRedirect(route('pharmacy.products.show', $existingMed001->id));

        $this->assertEquals('MED-001', $existingMed001->fresh()->sku);
        $this->assertEquals(
            $movCountFor001,
            PharmacyStockMovement::where('pharmacy_product_id', $existingMed001->id)
                ->orWhere('medicine_code', 'MED-001')
                ->count()
        );

        // Non-destructive backfillMissingSkus() never overwrites existing SKUs
        $backfilled = \App\Services\Pharmacy\PharmacySkuGenerator::backfillMissingSkus();
        $this->assertEquals(0, $backfilled);
        $this->assertEquals('MED-001', $existingMed001->fresh()->sku);
    }
}
