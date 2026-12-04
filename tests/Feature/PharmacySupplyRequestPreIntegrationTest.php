<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\PharmacyInventoryBatch;
use App\Models\PharmacyOrderRequest;
use App\Models\PharmacyProduct;
use App\Models\PharmacySupplyReceiving;
use App\Models\Role;
use App\Models\User;
use App\Services\Pharmacy\SubsystemOrderIntegrationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PharmacySupplyRequestPreIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $pharmacist;
    protected User $secondPharmacist;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        SubsystemOrderIntegrationService::resetTransport();

        $pharmRole = Role::firstOrCreate(
            ['slug' => 'pharmacist'],
            ['name' => 'Pharmacist', 'dashboard_route' => 'pharmacy.dashboard']
        );
        $adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Administrator', 'dashboard_route' => 'admin.dashboard']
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
        $adminRole->permissions()->syncWithoutDetaching($permIds);

        $this->pharmacist = User::create([
            'name'        => 'PreInt Pharmacist A',
            'email'       => 'preint.pharma.a.' . uniqid() . '@dtcs.test',
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-PA-' . rand(1000, 9999),
            'is_active'   => true,
        ]);
        $this->pharmacist->roles()->attach($pharmRole->id);

        $this->secondPharmacist = User::create([
            'name'        => 'PreInt Pharmacist B',
            'email'       => 'preint.pharma.b.' . uniqid() . '@dtcs.test',
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-PB-' . rand(1000, 9999),
            'is_active'   => true,
        ]);
        $this->secondPharmacist->roles()->attach($pharmRole->id);

        $this->admin = User::create([
            'name'        => 'PreInt Admin',
            'email'       => 'preint.admin.' . uniqid() . '@dtcs.test',
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-AD-' . rand(1000, 9999),
            'is_active'   => true,
        ]);
        $this->admin->roles()->attach($adminRole->id);
    }

    protected function tearDown(): void
    {
        SubsystemOrderIntegrationService::resetTransport();
        parent::tearDown();
    }

    protected function createActiveProduct(string $skuPrefix, string $name, int $sellableQty, int $expiredQty = 0): PharmacyProduct
    {
        $sku = $skuPrefix . '-' . rand(1000, 9999);
        $product = PharmacyProduct::create([
            'sku'                    => $sku,
            'medication_name'        => $name,
            'generic_name'           => $name,
            'brand_name'             => 'Generic',
            'category'               => 'Default',
            'strength'               => '500mg',
            'dosage_form'            => 'Tablet',
            'unit'                   => 'tablet',
            'min_stock_level'        => 10,
            'reorder_level'          => 20,
            'acquisition_cost'       => 5.00,
            'approved_selling_price' => 10.00,
            'pricing_status'         => PharmacyProduct::PRICING_APPROVED,
            'status'                 => PharmacyProduct::STATUS_ACTIVE,
        ]);

        if ($sellableQty > 0) {
            PharmacyInventoryBatch::create([
                'pharmacy_product_id' => $product->id,
                'medicine_code'       => $product->sku,
                'medication_name'     => $product->medication_name,
                'lot_number'          => 'LOT-GOOD-' . rand(100, 999),
                'expiry_date'         => now()->addYear()->toDateString(),
                'receiving_date'      => now()->toDateString(),
                'quantity_received'   => $sellableQty,
                'quantity_on_hand'    => $sellableQty,
                'unit_cost'           => 5.00,
                'batch_status'        => PharmacyInventoryBatch::STATUS_ACTIVE,
            ]);
        }

        if ($expiredQty > 0) {
            PharmacyInventoryBatch::create([
                'pharmacy_product_id' => $product->id,
                'medicine_code'       => $product->sku,
                'medication_name'     => $product->medication_name,
                'lot_number'          => 'LOT-EXP-' . rand(100, 999),
                'expiry_date'         => now()->subDays(10)->toDateString(),
                'receiving_date'      => now()->subMonths(6)->toDateString(),
                'quantity_received'   => $expiredQty,
                'quantity_on_hand'    => $expiredQty,
                'unit_cost'           => 5.00,
                'batch_status'        => PharmacyInventoryBatch::STATUS_ACTIVE,
            ]);
        }

        return $product;
    }

    public function test_api_acknowledgment_keeps_status_submitted_blocks_receiving_and_preserves_external_approval_sod(): void
    {
        $product = $this->createActiveProduct('ACK', 'Acknowledgment Test Med 500mg', 40);
        SubsystemOrderIntegrationService::simulateSuccess('EXT-ACK-9001', 201);

        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'priority'              => PharmacyOrderRequest::PRIORITY_HIGH,
            'reason'                => 'Replenishment request for acknowledgment test',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                [
                    'product_id'         => $product->id,
                    'medicine_code'      => $product->sku,
                    'product_name'       => $product->medication_name,
                    'quantity_requested' => 100,
                    'unit'               => 'tablet',
                ],
            ],
        ])->assertRedirect();

        $order = PharmacyOrderRequest::with('items')->orderByDesc('id')->firstOrFail();

        // 1. API ack keeps business status at Submitted and records integration metadata separately
        $this->assertEquals(PharmacyOrderRequest::STATUS_SUBMITTED, $order->status);
        $this->assertEquals(PharmacyOrderRequest::INTEGRATION_ACKNOWLEDGED, $order->integration_status);
        $this->assertEquals('EXT-ACK-9001', $order->external_subsystem_reference);
        $this->assertEquals(201, $order->last_integration_http_status);
        $this->assertEquals(1, $order->integration_attempts);
        $this->assertNotNull($order->integration_acknowledged_at);
        $this->assertNotNull($order->last_integration_attempt_at);
        $this->assertEquals($order->buildDeterministicIdempotencyKey(), $order->idempotency_key);

        // 2. API acknowledgment MUST NOT unlock physical delivery receiving or modify stock
        $this->assertFalse($order->isReadyForReceiving());
        $this->assertEquals(40, (int) PharmacyInventoryBatch::where('pharmacy_product_id', $product->id)->sum('quantity_on_hand'));
        $this->assertEquals(0, PharmacySupplyReceiving::where('pharmacy_order_request_id', $order->id)->count());

        $this->actingAs($this->pharmacist)->post(route('pharmacy.supply-requests.receiving.store'), [
            'pharmacy_order_request_id' => $order->id,
            'delivery_reference'        => 'DR-BLOCK-001',
            'received_date'             => now()->toDateString(),
            'items'                     => [
                [
                    'order_request_item_id' => $order->items->first()->id,
                    'delivered_quantity'    => 10,
                    'accepted_quantity'     => 10,
                    'rejected_quantity'     => 0,
                    'lot_number'            => 'LOT-NOPE',
                    'expiry_date'           => now()->addYear()->toDateString(),
                ],
            ],
        ])->assertSessionHasErrors('pharmacy_order_request_id');

        // 3. Requester cannot self-approve (Separation of Duties still enforced)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.external-approval', $order), [
            'approved_by_name'             => 'Self Approver',
            'external_subsystem_reference' => 'APP-SELF-01',
        ])->assertStatus(403);

        // 4. Separate authorized approver CAN approve the acknowledged Submitted request
        $this->actingAs($this->secondPharmacist)->post(route('pharmacy.orders.external-approval', $order), [
            'approved_by_name'             => 'Warehouse Manager',
            'external_subsystem_reference' => 'APP-WH-001',
            'approval_notes'               => 'Approved for dispatch.',
        ])->assertRedirect(route('pharmacy.orders.show', $order));

        $order->refresh();
        $this->assertEquals(PharmacyOrderRequest::STATUS_APPROVED, $order->status);
        $this->assertEquals(PharmacyOrderRequest::INTEGRATION_ACKNOWLEDGED, $order->integration_status);
        $this->assertTrue($order->isReadyForReceiving());
    }

    public function test_stock_at_request_excludes_expired_inventory_refreshes_on_draft_submit_and_stays_immutable_after(): void
    {
        $expiredOnlyProduct = $this->createActiveProduct('EXP', 'Expired Only Med 500mg', 0, 15);
        $sellableProduct    = $this->createActiveProduct('SEL', 'Sellable Refresh Med 500mg', 30, 12);

        // 1. Catalog dropdown shows 0 for expired-only product and 30 (not 42) for mixed product
        $createRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.orders.create'));
        $createRes->assertStatus(200)
            ->assertSee("[{$expiredOnlyProduct->sku}] {$expiredOnlyProduct->medication_name} (Stock: 0)")
            ->assertSee("[{$sellableProduct->sku}] {$sellableProduct->medication_name} (Stock: 30)");

        // 2. Save Draft: snapshots sellable stock (0 and 30)
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'reason'                => 'Draft stock refresh verification',
            'status'                => PharmacyOrderRequest::STATUS_DRAFT,
            'items'                 => [
                [
                    'product_id'         => $expiredOnlyProduct->id,
                    'medicine_code'      => $expiredOnlyProduct->sku,
                    'product_name'       => $expiredOnlyProduct->medication_name,
                    'quantity_requested' => 50,
                    'unit'               => 'tablet',
                ],
                [
                    'product_id'         => $sellableProduct->id,
                    'medicine_code'      => $sellableProduct->sku,
                    'product_name'       => $sellableProduct->medication_name,
                    'quantity_requested' => 40,
                    'unit'               => 'tablet',
                ],
            ],
        ])->assertRedirect();

        $order = PharmacyOrderRequest::with('items')->orderByDesc('id')->firstOrFail();
        $this->assertEquals(0, $order->items->firstWhere('pharmacy_product_id', $expiredOnlyProduct->id)->current_stock);
        $this->assertEquals(30, $order->items->firstWhere('pharmacy_product_id', $sellableProduct->id)->current_stock);

        // 3. Stock changes while still in Draft (30 -> 18)
        PharmacyInventoryBatch::where('pharmacy_product_id', $sellableProduct->id)
            ->where('expiry_date', '>', now()->toDateString())
            ->update(['quantity_on_hand' => 18]);

        // Submit Draft -> MUST refresh current_stock to 18 (and keep expired-only at 0)
        SubsystemOrderIntegrationService::simulateFailure('Temporary 503', 503);
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.submit', $order))
            ->assertRedirect(route('pharmacy.orders.show', $order));

        $order->refresh()->load('items');
        $this->assertEquals(0, $order->items->firstWhere('pharmacy_product_id', $expiredOnlyProduct->id)->current_stock);
        $this->assertEquals(18, $order->items->firstWhere('pharmacy_product_id', $sellableProduct->id)->current_stock);

        // 4. Stock changes AFTER submission (18 -> 5); manual retry MUST preserve original snapshot (18) & qty (40)
        PharmacyInventoryBatch::where('pharmacy_product_id', $sellableProduct->id)
            ->where('expiry_date', '>', now()->toDateString())
            ->update(['quantity_on_hand' => 5]);

        SubsystemOrderIntegrationService::simulateSuccess('EXT-RETRY-OK', 200);
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.retry-transmission', $order))
            ->assertRedirect(route('pharmacy.orders.show', $order));

        $order->refresh()->load('items');
        $this->assertEquals(18, $order->items->firstWhere('pharmacy_product_id', $sellableProduct->id)->current_stock);
        $this->assertEquals(40, $order->items->firstWhere('pharmacy_product_id', $sellableProduct->id)->quantity_requested);
        $this->assertEquals(2, $order->integration_attempts);
    }

    public function test_duplicate_prevention_stale_sending_recovery_non_retryable_4xx_and_secret_redaction(): void
    {
        $product = $this->createActiveProduct('DUP', 'Duplicate Safety Med 500mg', 25);

        $calls = 0;
        $capturedKeys = [];
        SubsystemOrderIntegrationService::useTransport(function (PharmacyOrderRequest $ord) use (&$calls, &$capturedKeys) {
            $calls++;
            $capturedKeys[] = $ord->idempotency_key;

            return [
                'success'     => false,
                'http_status' => 401,
                'error'       => 'Unauthorized: X-API-Key: super_secret_999 failed with Bearer eyJhbGciOiJIUzI1NiJ9.abc',
            ];
        });

        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'reason'                => 'Test auth failure sanitization and retry guards',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                [
                    'product_id'         => $product->id,
                    'medicine_code'      => $product->sku,
                    'product_name'       => $product->medication_name,
                    'quantity_requested' => 20,
                    'unit'               => 'tablet',
                ],
            ],
        ])->assertRedirect();

        $order = PharmacyOrderRequest::orderByDesc('id')->firstOrFail();
        $originalKey = $order->idempotency_key;

        // Secret redaction in DB & ActivityLog
        $this->assertStringNotContainsString('super_secret_999', (string) $order->integration_error);
        $this->assertStringNotContainsString('eyJhbGciOiJIUzI1NiJ9', (string) $order->integration_error);
        $this->assertStringContainsString('[REDACTED]', (string) $order->integration_error);
        $this->assertEquals(401, $order->last_integration_http_status);

        $failLog = ActivityLog::where('loggable_type', PharmacyOrderRequest::class)
            ->where('loggable_id', $order->id)
            ->where('action', 'Pharmacy Supply Request API Transmission Failed')
            ->latest('id')
            ->first();
        $this->assertNotNull($failLog);
        $this->assertStringNotContainsString('super_secret_999', $failLog->description);

        // Automatic retry MUST be blocked for HTTP 401/422
        /** @var SubsystemOrderIntegrationService $svc */
        $svc = app(SubsystemOrderIntegrationService::class);
        $this->assertFalse(SubsystemOrderIntegrationService::isRetryableHttpStatus(401));
        $this->assertFalse(SubsystemOrderIntegrationService::isRetryableHttpStatus(422));
        $this->assertTrue(SubsystemOrderIntegrationService::isRetryableHttpStatus(503));

        try {
            $svc->retryOrder($order, $this->pharmacist->id, false, true);
            $this->fail('Expected ValidationException blocking automatic retry of HTTP 401.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('integration', $e->errors());
        }
        $this->assertEquals(1, $calls);

        // Simulate crashed worker leaving order stuck in `Sending` past stale timeout
        $order->update([
            'integration_status'          => PharmacyOrderRequest::INTEGRATION_SENDING,
            'last_integration_attempt_at' => now()->subSeconds(PharmacyOrderRequest::STALE_SENDING_TIMEOUT_SECONDS + 30),
        ]);
        $this->assertTrue($order->fresh()->isTransmissionStale());

        // Calling transmitOrder() on stale Sending MUST NOT auto-resend; it moves to manual verification
        $afterStaleCheck = $svc->transmitOrder($order->fresh(), $this->pharmacist->id);
        $this->assertEquals(PharmacyOrderRequest::INTEGRATION_STALE_UNCERTAIN, $afterStaleCheck->integration_status);
        $this->assertEquals($originalKey, $afterStaleCheck->idempotency_key);
        $this->assertEquals(1, $calls); // Never auto-resent!

        // Manual retry WITHOUT confirm_stale_verification is rejected
        $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.orders.retry-transmission', $afterStaleCheck))
            ->assertSessionHasErrors('integration');
        $this->assertEquals(1, $calls);

        // Manual retry WITH confirm_stale_verification succeeds, preserving exact idempotency_key
        SubsystemOrderIntegrationService::useTransport(function (PharmacyOrderRequest $ord) use (&$calls, &$capturedKeys) {
            $calls++;
            $capturedKeys[] = $ord->idempotency_key;

            return [
                'success'            => true,
                'http_status'        => 200,
                'external_reference' => 'EXT-RECOVERED-77',
            ];
        });

        $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.orders.retry-transmission', $afterStaleCheck), [
                'confirm_stale_verification' => 1,
            ])
            ->assertRedirect(route('pharmacy.orders.show', $afterStaleCheck));

        $order->refresh();
        $this->assertEquals(2, $calls);
        $this->assertEquals([$originalKey, $originalKey], $capturedKeys);
        $this->assertEquals(PharmacyOrderRequest::INTEGRATION_ACKNOWLEDGED, $order->integration_status);
        $this->assertEquals('EXT-RECOVERED-77', $order->external_subsystem_reference);
        $this->assertEquals(0, PharmacySupplyReceiving::where('pharmacy_order_request_id', $order->id)->count());

        // Calling transmitOrder() again after acknowledgment is a strict no-op (duplicate prevention)
        $svc->transmitOrder($order, $this->pharmacist->id);
        $this->assertEquals(2, $calls);
    }
}
