<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\PharmacyInventoryBatch;
use App\Models\PharmacyOrderRequest;
use App\Models\PharmacyProduct;
use App\Models\PharmacyStockMovement;
use App\Models\PharmacySupplyReceiving;
use App\Models\Role;
use App\Models\User;
use App\Services\Pharmacy\SubsystemOrderIntegrationService;
use App\Services\Pharmacy\SupplyRequestStatusSyncService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PharmacySupplyRequestStatusSyncTest extends TestCase
{
    use DatabaseTransactions;

    protected User $pharmacist;
    protected SupplyRequestStatusSyncService $syncService;

    protected function setUp(): void
    {
        parent::setUp();

        SubsystemOrderIntegrationService::resetTransport();
        $this->syncService = app(SupplyRequestStatusSyncService::class);

        $pharmRole = Role::firstOrCreate(
            ['slug' => 'pharmacist'],
            ['name' => 'Pharmacist', 'dashboard_route' => 'pharmacy.dashboard']
        );

        $permSlugs = [
            'pms.inventory.view',
            'pms.orders.view',
            'pms.orders.create',
            'pms.orders.submit',
            'pms.orders.approve',
            'pms.orders.fulfill',
            'pms.orders.cancel',
            'pms.orders.manage',
            'pms.receiving.record',
            'pms.receiving.confirm',
            'pms.supply_requests.track',
        ];
        $permIds = [];
        foreach ($permSlugs as $slug) {
            $perm = Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'module' => 'Pharmacy']);
            $permIds[] = $perm->id;
        }
        $pharmRole->permissions()->syncWithoutDetaching($permIds);

        $this->pharmacist = User::create([
            'name'        => 'Sync Pharmacist',
            'email'       => 'sync.pharma.' . uniqid() . '@dtcs.test',
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-SY-' . rand(1000, 9999),
            'is_active'   => true,
        ]);
        $this->pharmacist->roles()->attach($pharmRole->id);
    }

    protected function tearDown(): void
    {
        SubsystemOrderIntegrationService::resetTransport();
        parent::tearDown();
    }

    protected function createSubmittedOrderWithProduct(int $stockQty = 35, int $reqQty = 60): array
    {
        $sku = 'SYN-' . rand(1000, 9999);
        $product = PharmacyProduct::create([
            'sku'                    => $sku,
            'medication_name'        => "Sync Test Med {$sku} 500mg",
            'generic_name'           => 'Sync Generic',
            'brand_name'             => 'Generic',
            'category'               => 'Default',
            'strength'               => '500mg',
            'dosage_form'            => 'Tablet',
            'unit'                   => 'tablet',
            'min_stock_level'        => 10,
            'reorder_level'          => 20,
            'acquisition_cost'       => 4.00,
            'approved_selling_price' => 8.00,
            'pricing_status'         => PharmacyProduct::PRICING_APPROVED,
            'status'                 => PharmacyProduct::STATUS_ACTIVE,
        ]);

        PharmacyInventoryBatch::create([
            'pharmacy_product_id' => $product->id,
            'medicine_code'       => $product->sku,
            'medication_name'     => $product->medication_name,
            'lot_number'          => 'LOT-SYN-' . rand(100, 999),
            'expiry_date'         => now()->addYear()->toDateString(),
            'receiving_date'      => now()->toDateString(),
            'quantity_received'   => $stockQty,
            'quantity_on_hand'    => $stockQty,
            'unit_cost'           => 4.00,
            'batch_status'        => PharmacyInventoryBatch::STATUS_ACTIVE,
        ]);

        SubsystemOrderIntegrationService::simulateSuccess('REQ-2026-0401', 201);

        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'priority'              => PharmacyOrderRequest::PRIORITY_HIGH,
            'reason'                => 'Phase B status sync contract test',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                [
                    'product_id'         => $product->id,
                    'medicine_code'      => $product->sku,
                    'product_name'       => $product->medication_name,
                    'quantity_requested' => $reqQty,
                    'unit'               => 'tablet',
                ],
            ],
        ])->assertRedirect();

        $order = PharmacyOrderRequest::with('items')->orderByDesc('id')->firstOrFail();

        return [$order, $product];
    }

    public function test_full_status_sync_lifecycle_pending_approved_issued_acknowledged_preserves_inventory_and_receiving_controls(): void
    {
        [$order, $product] = $this->createSubmittedOrderWithProduct(35, 60);

        $originalId    = $order->id;
        $originalRef   = $order->order_reference;
        $originalKey   = $order->idempotency_key;
        $originalItem  = $order->items->first();

        // Requisition number recorded upon acknowledgment for subsequent polling
        $this->assertEquals('REQ-2026-0401', $order->external_requisition_number);

        // 1. pending_approval -> Submitted / Awaiting Approval (not ready for receiving)
        $res1 = $this->syncService->syncStatus($order, 'pending_approval', 'REQ-2026-0401', $this->pharmacist->id);
        $this->assertTrue($res1['changed']);
        $order = $res1['order'];
        $this->assertEquals(PharmacyOrderRequest::STATUS_SUBMITTED, $order->status);
        $this->assertEquals('pending_approval', $order->external_subsystem_status);
        $this->assertFalse($order->isReadyForReceiving());

        // 2. approved -> Approved / Preparing (MUST NOT unlock physical receiving yet!)
        $res2 = $this->syncService->syncStatus($order, 'approved', 'REQ-2026-0401', $this->pharmacist->id);
        $this->assertTrue($res2['changed']);
        $order = $res2['order'];
        $this->assertEquals(PharmacyOrderRequest::STATUS_APPROVED, $order->status);
        $this->assertEquals('Approved (Preparing)', $order->display_status);
        $this->assertEquals('approved', $order->external_subsystem_status);
        $this->assertFalse($order->isReadyForReceiving());

        // Attempting physical receiving while `approved` (Preparing) is blocked
        $this->actingAs($this->pharmacist)->post(route('pharmacy.supply-requests.receiving.store'), [
            'pharmacy_order_request_id' => $order->id,
            'delivery_reference'        => 'DR-EARLY-01',
            'received_date'             => now()->toDateString(),
            'items'                     => [
                [
                    'order_request_item_id' => $originalItem->id,
                    'delivered_quantity'    => 10,
                    'accepted_quantity'     => 10,
                    'rejected_quantity'     => 0,
                    'lot_number'            => 'LOT-EARLY',
                    'expiry_date'           => now()->addYear()->toDateString(),
                ],
            ],
        ])->assertSessionHasErrors('pharmacy_order_request_id');

        // 3. issued -> Issued (To Receive): NOW eligible for authorized physical receiving
        $res3 = $this->syncService->syncStatus($order, 'issued', 'REQ-2026-0401', $this->pharmacist->id);
        $this->assertTrue($res3['changed']);
        $order = $res3['order'];
        $this->assertEquals(PharmacyOrderRequest::STATUS_ISSUED, $order->status);
        $this->assertEquals('To Receive', $order->display_status);
        $this->assertTrue($order->isReadyForReceiving());

        // Stock and receiving records still untouched by sync alone
        $this->assertEquals(35, (int) PharmacyInventoryBatch::where('pharmacy_product_id', $product->id)->sum('quantity_on_hand'));
        $this->assertEquals(0, PharmacySupplyReceiving::where('pharmacy_order_request_id', $order->id)->count());

        // 4. acknowledged -> receiver-side completion tracking ONLY; NEVER creates receiving/batches/movements or forces Fulfilled
        $movementsBefore = PharmacyStockMovement::where('pharmacy_product_id', $product->id)->count();
        $res4 = $this->syncService->syncStatus($order, 'acknowledged', 'REQ-2026-0401', $this->pharmacist->id);
        $this->assertTrue($res4['changed']);
        $order = $res4['order'];
        $this->assertEquals('acknowledged', $order->external_subsystem_status);
        $this->assertNotNull($order->external_acknowledged_at);
        $this->assertEquals(PharmacyOrderRequest::STATUS_ISSUED, $order->status); // Not forced to Fulfilled!
        $this->assertTrue($order->isReadyForReceiving()); // Pharmacist can still complete physical receiving!
        $this->assertEquals(0, PharmacySupplyReceiving::where('pharmacy_order_request_id', $order->id)->count());
        $this->assertEquals(35, (int) PharmacyInventoryBatch::where('pharmacy_product_id', $product->id)->sum('quantity_on_hand'));
        $this->assertEquals($movementsBefore, PharmacyStockMovement::where('pharmacy_product_id', $product->id)->count());

        // Original PMS identifiers, quantities, stock snapshots, and idempotency key preserved untouched
        $order->load('items');
        $this->assertEquals($originalId, $order->id);
        $this->assertEquals($originalRef, $order->order_reference);
        $this->assertEquals($originalKey, $order->idempotency_key);
        $this->assertEquals(60, $order->items->first()->quantity_requested);
        $this->assertEquals(35, $order->items->first()->current_stock);
        $this->assertEquals(0, $order->items->first()->quantity_fulfilled);

        // Authorized physical receiving STILL enforces existing receiving validations (expired batch rejected)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.supply-requests.receiving.store'), [
            'pharmacy_order_request_id' => $order->id,
            'delivery_reference'        => 'DR-EXP-REJECT',
            'received_date'             => now()->toDateString(),
            'items'                     => [
                [
                    'order_request_item_id' => $originalItem->id,
                    'delivered_quantity'    => 10,
                    'accepted_quantity'     => 10,
                    'rejected_quantity'     => 0,
                    'lot_number'            => 'LOT-BAD',
                    'expiry_date'           => now()->subDay()->toDateString(),
                ],
            ],
        ])->assertSessionHasErrors('items.0.expiry_date');

        // Valid physical delivery confirmation posts stock cleanly and fulfills the Issued request
        $this->actingAs($this->pharmacist)->post(route('pharmacy.supply-requests.receiving.store'), [
            'pharmacy_order_request_id' => $order->id,
            'delivery_reference'        => 'DR-ISSUED-OK-01',
            'received_date'             => now()->toDateString(),
            'confirm_now'               => 1,
            'items'                     => [
                [
                    'order_request_item_id' => $originalItem->id,
                    'delivered_quantity'    => 60,
                    'accepted_quantity'     => 60,
                    'rejected_quantity'     => 0,
                    'lot_number'            => 'LOT-OK-60',
                    'expiry_date'           => now()->addMonths(18)->toDateString(),
                ],
            ],
        ])->assertRedirect();

        $this->assertEquals(PharmacyOrderRequest::STATUS_FULFILLED, $order->fresh()->status);
        $this->assertEquals(95, (int) PharmacyInventoryBatch::where('pharmacy_product_id', $product->id)->sum('quantity_on_hand'));
    }

    public function test_rejected_cancelled_unknown_status_and_repeated_polling_deduplication(): void
    {
        [$orderA, $prodA] = $this->createSubmittedOrderWithProduct(20, 30);

        // Unknown status is logged as warning and does NOT force a transition
        $unkRes = $this->syncService->syncStatus($orderA, 'on_hold_custom', 'REQ-2026-0401', $this->pharmacist->id);
        $this->assertFalse($unkRes['changed']);
        $this->assertTrue($unkRes['unknown_status']);
        $this->assertEquals(PharmacyOrderRequest::STATUS_SUBMITTED, $unkRes['order']->status);
        $this->assertNull($unkRes['order']->external_subsystem_status);
        $this->assertDatabaseHas('activity_logs', [
            'loggable_type' => PharmacyOrderRequest::class,
            'loggable_id'   => $orderA->id,
            'action'        => 'Pharmacy Supply Request Unknown API Status',
            'severity'      => ActivityLog::SEVERITY_WARNING,
        ]);

        // Map rejected -> PMS Rejected
        $rejRes = $this->syncService->syncStatus($orderA, 'rejected', 'REQ-2026-0401', $this->pharmacist->id, [
            'rejection_reason' => 'Out of stock in central warehouse',
        ]);
        $this->assertTrue($rejRes['changed']);
        $this->assertEquals(PharmacyOrderRequest::STATUS_REJECTED, $rejRes['order']->status);
        $this->assertFalse($rejRes['order']->isReadyForReceiving());

        // Repeated polling with identical `rejected` status produces ZERO duplicate ActivityLog entries
        $logCountBefore = ActivityLog::where('loggable_type', PharmacyOrderRequest::class)
            ->where('loggable_id', $orderA->id)
            ->count();

        $dupRes = $this->syncService->syncStatus($rejRes['order'], 'rejected', 'REQ-2026-0401', $this->pharmacist->id);
        $this->assertFalse($dupRes['changed']);
        $this->assertTrue($dupRes['duplicate_poll']);

        $logCountAfter = ActivityLog::where('loggable_type', PharmacyOrderRequest::class)
            ->where('loggable_id', $orderA->id)
            ->count();
        $this->assertEquals($logCountBefore, $logCountAfter);

        // Map cancelled -> PMS Cancelled (respecting transition rules)
        [$orderB] = $this->createSubmittedOrderWithProduct(15, 25);
        $canRes = $this->syncService->syncStatus($orderB, 'cancelled', 'REQ-2026-0402', $this->pharmacist->id, [
            'cancellation_reason' => 'Cancelled by central depot',
        ]);
        $this->assertTrue($canRes['changed']);
        $this->assertEquals(PharmacyOrderRequest::STATUS_CANCELLED, $canRes['order']->status);
        $this->assertEquals('REQ-2026-0402', $canRes['order']->external_requisition_number);

        // Fulfilled request CANNOT be cancelled by status sync (protects received inventory)
        [$orderC] = $this->createSubmittedOrderWithProduct(10, 10);
        $orderC->update(['status' => PharmacyOrderRequest::STATUS_FULFILLED]);

        $blockedRes = $this->syncService->syncStatus($orderC->fresh(), 'cancelled', 'REQ-2026-0403', $this->pharmacist->id);
        $this->assertFalse($blockedRes['changed']);
        $this->assertTrue($blockedRes['transition_blocked']);
        $this->assertEquals(PharmacyOrderRequest::STATUS_FULFILLED, $blockedRes['order']->status);
        $this->assertEquals(20, (int) PharmacyInventoryBatch::where('pharmacy_product_id', $prodA->id)->sum('quantity_on_hand'));
    }
}
