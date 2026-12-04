<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\PharmacyInventoryBatch;
use App\Models\PharmacyOrderRequest;
use App\Models\PharmacyProduct;
use App\Models\PharmacySupplyCatalogMapping;
use App\Models\PharmacySupplyReceiving;
use App\Models\Role;
use App\Models\User;
use App\Services\Pharmacy\Clients\SupplyRequestApiClient;
use App\Services\Pharmacy\SubsystemOrderIntegrationService;
use App\Services\Pharmacy\SupplyRequestStatusSyncService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PharmacySupplyRequestOutboundApiTest extends TestCase
{
    use DatabaseTransactions;

    protected User $pharmacist;

    protected function setUp(): void
    {
        parent::setUp();

        SubsystemOrderIntegrationService::resetTransport();

        Config::set('pharmacy.supply_request_api.enabled', true);
        Config::set('pharmacy.supply_request_api.polling_enabled', false);
        Config::set('pharmacy.supply_request_api.base_url', 'https://supply.djnrmhs.com/api/v1/integrations/pharmacy');
        Config::set('pharmacy.supply_request_api.api_key', 'test_secret_api_key_xyz789');
        Config::set('pharmacy.supply_request_api.timeout', 10);
        Config::set('pharmacy.supply_request_api.connect_timeout', 5);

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
            'name'        => 'PhaseB API Pharmacist',
            'email'       => 'phaseb.api.' . uniqid() . '@dtcs.test',
            'password'    => Hash::make('password'),
            'employee_id' => 'EMP-PB-' . rand(1000, 9999),
            'is_active'   => true,
        ]);
        $this->pharmacist->roles()->attach($pharmRole->id);
    }

    protected function tearDown(): void
    {
        SubsystemOrderIntegrationService::resetTransport();
        Config::set('pharmacy.supply_request_api.enabled', false);
        Config::set('pharmacy.supply_request_api.polling_enabled', false);
        Config::set('pharmacy.supply_request_api.api_key', '');
        parent::tearDown();
    }

    protected function createCatalogProduct(string $skuPrefix, string $name, string $form, string $strength, string $unit, int $stock): PharmacyProduct
    {
        $sku = $skuPrefix . '-' . rand(1000, 9999);
        $product = PharmacyProduct::create([
            'sku'                    => $sku,
            'medication_name'        => $name,
            'generic_name'           => $name,
            'brand_name'             => 'Generic',
            'category'               => 'Default',
            'strength'               => $strength,
            'dosage_form'            => $form,
            'unit'                   => $unit,
            'min_stock_level'        => 10,
            'reorder_level'          => 20,
            'acquisition_cost'       => 5.00,
            'approved_selling_price' => 10.00,
            'pricing_status'         => PharmacyProduct::PRICING_APPROVED,
            'status'                 => PharmacyProduct::STATUS_ACTIVE,
        ]);

        if ($stock > 0) {
            PharmacyInventoryBatch::create([
                'pharmacy_product_id' => $product->id,
                'medicine_code'       => $product->sku,
                'medication_name'     => $product->medication_name,
                'lot_number'          => 'LOT-API-' . rand(100, 999),
                'expiry_date'         => now()->addYear()->toDateString(),
                'receiving_date'      => now()->toDateString(),
                'quantity_received'   => $stock,
                'quantity_on_hand'    => $stock,
                'unit_cost'           => 5.00,
                'batch_status'        => PharmacyInventoryBatch::STATUS_ACTIVE,
            ]);
        }

        return $product;
    }

    public function test_exact_outbound_payload_headers_explicit_sku_mapping_nullable_manual_item_and_duplicate_guard(): void
    {
        $mappedProduct = $this->createCatalogProduct('PMS', '3-Ply Surgical Face Mask', 'Mask', '3-Ply', 'Box', 15);
        $unmappedProduct = $this->createCatalogProduct('MED', 'Amoxicillin 500mg Capsule', 'Capsule', '500mg', 'capsule', 42);

        // Explicit mapping: maps PMS product to receiver SKU without modifying pharmacy_products.sku
        PharmacySupplyCatalogMapping::create([
            'pharmacy_product_id'   => $mappedProduct->id,
            'pms_medicine_code'     => $mappedProduct->sku,
            'receiver_sku'          => 'FCAST-MASK-3PLY',
            'receiver_item_id'      => 'RCV-ITEM-101',
            'receiver_product_name' => '3-Ply Surgical Face Mask',
            'receiver_unit'         => 'Box',
            'mapping_source'        => 'verified',
            'is_active'             => true,
            'mapped_by'             => $this->pharmacist->id,
            'last_verified_at'      => now(),
        ]);

        $capturedRequest = null;
        Http::fake([
            'https://supply.djnrmhs.com/api/v1/integrations/pharmacy/requisitions' => function (HttpClientRequest $req) use (&$capturedRequest) {
                $capturedRequest = $req;

                return Http::response([
                    'data' => [
                        'requisition_number' => 'REQ-20261204-0088',
                        'status'             => 'pending_approval',
                    ],
                ], 201);
            },
        ]);

        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'requesting_department' => 'Central Hospital Pharmacy (PMS)',
            'priority'              => PharmacyOrderRequest::PRIORITY_HIGH,
            'reason'                => 'Pharmacy stock replenishment',
            'remarks'               => null,
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                [
                    'product_id'         => $mappedProduct->id,
                    'medicine_code'      => $mappedProduct->sku,
                    'product_name'       => $mappedProduct->medication_name,
                    'quantity_requested' => 100,
                    'unit'               => 'Box',
                    'specifications'     => 'Standard 3-ply surgical mask',
                ],
                [
                    'product_id'         => $unmappedProduct->id,
                    'medicine_code'      => $unmappedProduct->sku,
                    'product_name'       => $unmappedProduct->medication_name,
                    'quantity_requested' => 50,
                    'unit'               => 'capsule',
                    'specifications'     => null,
                ],
                [
                    // Manual/non-catalog item: no medicine_code entered — MUST remain null (never invented SUP-003)
                    'product_name'       => 'Custom Sterile Gauze Roll',
                    'quantity_requested' => 25,
                    'unit'               => 'roll',
                ],
            ],
        ])->assertRedirect();

        $order = PharmacyOrderRequest::with('items')->orderByDesc('id')->firstOrFail();

        // Verify exact HTTP URL, method, auth header, and JSON headers
        $this->assertNotNull($capturedRequest);
        $this->assertEquals('POST', $capturedRequest->method());
        $this->assertEquals('https://supply.djnrmhs.com/api/v1/integrations/pharmacy/requisitions', $capturedRequest->url());
        $this->assertEquals('test_secret_api_key_xyz789', $capturedRequest->header('X-API-Key')[0] ?? null);
        $this->assertEquals('application/json', $capturedRequest->header('Accept')[0] ?? null);
        $this->assertStringContainsString('application/json', $capturedRequest->header('Content-Type')[0] ?? '');

        // Verify exact confirmed JSON payload mapping
        $body = $capturedRequest->data();
        $this->assertSame((int) $order->id, $body['pms_request_id']);
        $this->assertSame($order->order_reference, $body['external_reference']);
        $this->assertSame('Central Hospital Pharmacy (PMS)', $body['requesting_department']);
        $this->assertSame($order->request_date->format('Y-m-d'), $body['request_date']);
        $this->assertSame('High', $body['priority']);
        $this->assertSame('Pharmacy stock replenishment', $body['purpose']);
        $this->assertNull($body['remarks']);
        $this->assertCount(3, $body['items']);

        // Item 0: explicitly mapped receiver SKU; PMS product SKU untouched
        $this->assertSame('FCAST-MASK-3PLY', $body['items'][0]['medicine_code']);
        $this->assertSame('3-Ply Surgical Face Mask', $body['items'][0]['product_name']);
        $this->assertSame('Mask 3-Ply', $body['items'][0]['form_strength']);
        $this->assertSame(15, $body['items'][0]['stock_at_request']);
        $this->assertSame(100, $body['items'][0]['quantity_requested']);
        $this->assertSame(0, $body['items'][0]['quantity_fulfilled']);
        $this->assertSame('Box', $body['items'][0]['unit']);
        $this->assertSame('Standard 3-ply surgical mask', $body['items'][0]['specifications']);
        $this->assertNotEquals('FCAST-MASK-3PLY', $mappedProduct->fresh()->sku);

        // Item 1: unmapped catalog item sends its persisted PMS SKU
        $this->assertSame($unmappedProduct->sku, $body['items'][1]['medicine_code']);
        $this->assertSame('Capsule 500mg', $body['items'][1]['form_strength']);
        $this->assertSame(42, $body['items'][1]['stock_at_request']);
        $this->assertNull($body['items'][1]['specifications']);

        // Item 2: manual/non-catalog item preserves null medicine_code & form_strength
        $this->assertNull($body['items'][2]['medicine_code']);
        $this->assertSame('Custom Sterile Gauze Roll', $body['items'][2]['product_name']);
        $this->assertNull($body['items'][2]['form_strength']);
        $this->assertSame(0, $body['items'][2]['stock_at_request']);
        $this->assertSame(25, $body['items'][2]['quantity_requested']);
        $this->assertSame(0, $body['items'][2]['quantity_fulfilled']);
        $this->assertNull($body['items'][2]['specifications']);

        // Verify persisted acknowledgment metadata & Phase A safeguards
        $this->assertEquals(PharmacyOrderRequest::STATUS_SUBMITTED, $order->status);
        $this->assertEquals(PharmacyOrderRequest::INTEGRATION_ACKNOWLEDGED, $order->integration_status);
        $this->assertEquals('REQ-20261204-0088', $order->external_requisition_number);
        $this->assertEquals('pending_approval', $order->external_subsystem_status);
        $this->assertEquals(201, $order->last_integration_http_status);
        $this->assertEquals(1, $order->integration_attempts);
        $this->assertFalse($order->isReadyForReceiving());
        $this->assertEquals(15, (int) PharmacyInventoryBatch::where('pharmacy_product_id', $mappedProduct->id)->sum('quantity_on_hand'));
        $this->assertEquals(0, PharmacySupplyReceiving::where('pharmacy_order_request_id', $order->id)->count());

        // Duplicate submission prevention: calling transmitOrder again sends 0 new HTTP requests
        app(SubsystemOrderIntegrationService::class)->transmitOrder($order, $this->pharmacist->id);
        Http::assertSentCount(1);
    }

    public function test_incomplete_2xx_response_validation_auth_errors_and_connection_timeout_handling(): void
    {
        $product = $this->createCatalogProduct('ERR', 'Error Handling Med 500mg', 'Tablet', '500mg', 'tablet', 20);

        $attempt = 0;
        Http::fake([
            'https://supply.djnrmhs.com/api/v1/integrations/pharmacy/requisitions' => function () use (&$attempt) {
                $attempt++;

                return match ($attempt) {
                    1 => Http::response(['message' => 'Accepted'], 201),
                    2 => Http::response(['message' => 'Invalid API key test_secret_api_key_xyz789 supplied'], 401),
                    3 => Http::response([
                        'message' => 'Validation failed',
                        'errors'  => ['items.0.unit' => ['The unit field is invalid.']],
                    ], 422),
                    default => throw new ConnectionException('cURL error 28: Operation timed out after 10001 milliseconds'),
                };
            },
        ]);

        // 1. Incomplete HTTP 201 response missing requisition_number MUST NOT be treated as acknowledged
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'reason'                => 'Test incomplete 2xx response guard',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                [
                    'product_id'         => $product->id,
                    'medicine_code'      => $product->sku,
                    'product_name'       => $product->medication_name,
                    'quantity_requested' => 30,
                    'unit'               => 'tablet',
                ],
            ],
        ])->assertRedirect();

        $incompleteOrder = PharmacyOrderRequest::orderByDesc('id')->firstOrFail();
        $this->assertEquals(PharmacyOrderRequest::STATUS_SUBMITTED, $incompleteOrder->status);
        $this->assertEquals(PharmacyOrderRequest::INTEGRATION_INCOMPLETE_ACK, $incompleteOrder->integration_status);
        $this->assertNull($incompleteOrder->external_requisition_number);
        $this->assertFalse($incompleteOrder->isAcknowledgedBySubsystem());
        $this->assertTrue($incompleteOrder->requiresManualVerificationBeforeRetry());

        // Unconfirmed retry blocked on incomplete 2xx
        $this->actingAs($this->pharmacist)
            ->post(route('pharmacy.orders.retry-transmission', $incompleteOrder))
            ->assertSessionHasErrors('integration');

        // 2. HTTP 401 Auth failure redacts configured API key from DB error & ActivityLog
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'reason'                => 'Test 401 secret redaction',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                [
                    'product_id'         => $product->id,
                    'medicine_code'      => $product->sku,
                    'product_name'       => $product->medication_name,
                    'quantity_requested' => 10,
                    'unit'               => 'tablet',
                ],
            ],
        ])->assertRedirect();

        $authFailOrder = PharmacyOrderRequest::orderByDesc('id')->firstOrFail();
        $this->assertEquals(PharmacyOrderRequest::INTEGRATION_FAILED, $authFailOrder->integration_status);
        $this->assertEquals(401, $authFailOrder->last_integration_http_status);
        $this->assertStringNotContainsString('test_secret_api_key_xyz789', (string) $authFailOrder->integration_error);
        $this->assertStringContainsString('[REDACTED]', (string) $authFailOrder->integration_error);

        // 3. HTTP 422 Validation error records concise sanitized errors and blocks automatic retry
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'reason'                => 'Test 422 validation error',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                [
                    'product_id'         => $product->id,
                    'medicine_code'      => $product->sku,
                    'product_name'       => $product->medication_name,
                    'quantity_requested' => 10,
                    'unit'               => 'tablet',
                ],
            ],
        ])->assertRedirect();

        $valFailOrder = PharmacyOrderRequest::orderByDesc('id')->firstOrFail();
        $this->assertEquals(PharmacyOrderRequest::INTEGRATION_FAILED, $valFailOrder->integration_status);
        $this->assertEquals(422, $valFailOrder->last_integration_http_status);
        $this->assertStringContainsString('items.0.unit', (string) $valFailOrder->integration_error);
        $this->assertFalse(SubsystemOrderIntegrationService::isRetryableHttpStatus(422));

        // 4. Connection timeout -> uncertain outcome (Transmission Stale — Verification Needed), never auto-resent
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'reason'                => 'Test connection timeout uncertain outcome',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                [
                    'product_id'         => $product->id,
                    'medicine_code'      => $product->sku,
                    'product_name'       => $product->medication_name,
                    'quantity_requested' => 12,
                    'unit'               => 'tablet',
                ],
            ],
        ])->assertRedirect();

        $timeoutOrder = PharmacyOrderRequest::orderByDesc('id')->firstOrFail();
        $this->assertEquals(PharmacyOrderRequest::STATUS_SUBMITTED, $timeoutOrder->status);
        $this->assertEquals(PharmacyOrderRequest::INTEGRATION_STALE_UNCERTAIN, $timeoutOrder->integration_status);
        $this->assertNull($timeoutOrder->last_integration_http_status);
        $this->assertTrue($timeoutOrder->requiresManualVerificationBeforeRetry());
        $this->assertEquals(20, (int) PharmacyInventoryBatch::where('pharmacy_product_id', $product->id)->sum('quantity_on_hand'));
    }

    public function test_get_status_polling_stays_disabled_by_default_and_isolated_adapter_handles_get_and_catalog_safely(): void
    {
        $product = $this->createCatalogProduct('POL', 'Polling Med 500mg', 'Tablet', '500mg', 'tablet', 30);

        $order = PharmacyOrderRequest::create([
            'order_reference'             => 'POR-POLL-' . rand(1000, 9999),
            'requesting_department'       => 'Central Hospital Pharmacy (PMS)',
            'destination_subsystem'       => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'priority'                    => PharmacyOrderRequest::PRIORITY_NORMAL,
            'requested_by'                => $this->pharmacist->id,
            'request_date'                => now(),
            'reason'                      => 'Polling guard test',
            'status'                      => PharmacyOrderRequest::STATUS_SUBMITTED,
            'integration_status'          => PharmacyOrderRequest::INTEGRATION_ACKNOWLEDGED,
            'external_requisition_number' => 'REQ-POLL-555',
            'external_subsystem_reference'=> 'REQ-POLL-555',
            'integration_acknowledged_at' => now(),
            'submitted_at'                => now(),
        ]);

        Http::fake([
            'https://supply.djnrmhs.com/api/v1/integrations/pharmacy/requisitions/REQ-POLL-555' => Http::sequence()
                ->push(['unexpected_wrapper' => ['foo' => 'bar']], 200)
                ->push([
                    'data' => [
                        'requisition_number' => 'REQ-POLL-555',
                        'status'             => 'issued',
                    ],
                ], 200),
            'https://supply.djnrmhs.com/api/v1/integrations/pharmacy/catalog*' => Http::response([
                'data' => [
                    ['sku' => 'FCAST-MASK-3PLY', 'name' => '3-Ply Surgical Face Mask', 'unit' => 'Box'],
                ],
            ], 200),
        ]);

        /** @var SupplyRequestStatusSyncService $sync */
        $sync = app(SupplyRequestStatusSyncService::class);

        // 1. Polling disabled by default -> makes 0 HTTP requests
        $disabledRes = $sync->pollRequisitionStatus($order, $this->pharmacist->id);
        $this->assertFalse($disabledRes['polled']);
        Http::assertNothingSent();

        // 2. When polling is enabled and GET response structure is unparseable -> logs warning, no forced transition
        Config::set('pharmacy.supply_request_api.polling_enabled', true);

        $unparsedRes = $sync->pollRequisitionStatus($order, $this->pharmacist->id);
        $this->assertTrue($unparsedRes['polled']);
        $this->assertFalse($unparsedRes['changed']);
        $this->assertEquals(PharmacyOrderRequest::STATUS_SUBMITTED, $order->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'loggable_type' => PharmacyOrderRequest::class,
            'loggable_id'   => $order->id,
            'action'        => 'Pharmacy Supply Request Status Poll Failed',
        ]);

        // 3. When GET returns confirmed status via adapter -> synchronizes cleanly without touching inventory
        $issuedRes = $sync->pollRequisitionStatus($order->fresh(), $this->pharmacist->id);
        $this->assertTrue($issuedRes['polled']);
        $this->assertTrue($issuedRes['changed']);
        $this->assertEquals(PharmacyOrderRequest::STATUS_ISSUED, $issuedRes['order']->status);
        $this->assertTrue($issuedRes['order']->isReadyForReceiving());
        $this->assertEquals(30, (int) PharmacyInventoryBatch::where('pharmacy_product_id', $product->id)->sum('quantity_on_hand'));

        // 4. GET /catalog fetches items cleanly without altering pharmacy_products
        $productCountBefore = PharmacyProduct::count();
        $catalogRes = app(SupplyRequestApiClient::class)->fetchCatalog([
            'search'        => 'mask',
            'in_stock_only' => true,
            'per_page'      => 25,
        ]);
        $this->assertTrue($catalogRes['ok']);
        $this->assertCount(1, $catalogRes['items']);
        $this->assertEquals('FCAST-MASK-3PLY', $catalogRes['items'][0]['sku']);
        $this->assertEquals($productCountBefore, PharmacyProduct::count());

        Http::assertSent(function (HttpClientRequest $req) {
            return str_contains($req->url(), '/catalog')
                && ($req['search'] ?? null) === 'mask'
                && (int) ($req['in_stock_only'] ?? 0) === 1
                && (int) ($req['per_page'] ?? 0) === 25;
        });
    }

    public function test_missing_api_key_non_https_validation_receiver_catalog_endpoint_and_readonly_list_reconciliation(): void
    {
        $product = $this->createCatalogProduct('CFG', 'Config Guard Med 500mg', 'Tablet', '500mg', 'tablet', 15);
        Http::fake();

        // 1. Missing API key blocks outbound HTTP transmission cleanly
        Config::set('pharmacy.supply_request_api.api_key', '');
        $this->actingAs($this->pharmacist)->post(route('pharmacy.orders.store'), [
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'reason'                => 'Missing API key check',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'items'                 => [
                [
                    'product_id'         => $product->id,
                    'medicine_code'      => $product->sku,
                    'product_name'       => $product->medication_name,
                    'quantity_requested' => 10,
                    'unit'               => 'tablet',
                ],
            ],
        ])->assertRedirect();

        $missingKeyOrder = PharmacyOrderRequest::orderByDesc('id')->firstOrFail();
        $this->assertEquals(PharmacyOrderRequest::INTEGRATION_FAILED, $missingKeyOrder->integration_status);
        $this->assertStringContainsString('SUPPLY_SUBSYSTEM_API_KEY', (string) $missingKeyOrder->integration_error);
        Http::assertNothingSent();

        // 2. Non-HTTPS base URL rejected before sending any HTTP request
        Config::set('pharmacy.supply_request_api.api_key', 'test_secret_api_key_xyz789');
        Config::set('pharmacy.supply_request_api.base_url', 'http://insecure.example.com/api/v1/integrations/pharmacy');
        $client = app(SupplyRequestApiClient::class);
        $this->assertStringContainsString('HTTPS is required', (string) $client->validateConfiguration());
        $resInsecure = $client->submitRequisition($missingKeyOrder);
        $this->assertEquals('failed', $resInsecure['outcome']);
        Http::assertNothingSent();
    }

    public function test_receiver_catalog_endpoint_and_readonly_requisition_list_reconciliation(): void
    {
        $product = $this->createCatalogProduct('REC', 'Reconciliation Med 500mg', 'Tablet', '500mg', 'tablet', 15);
        $localOrder = PharmacyOrderRequest::create([
            'order_reference'       => 'POR-RECON-' . rand(1000, 9999),
            'requesting_department' => 'Central Hospital Pharmacy (PMS)',
            'destination_subsystem' => PharmacyOrderRequest::DESTINATION_SUBSYSTEMS[0],
            'priority'              => PharmacyOrderRequest::PRIORITY_NORMAL,
            'requested_by'          => $this->pharmacist->id,
            'request_date'          => now(),
            'reason'                => 'Read-only list reconciliation check',
            'status'                => PharmacyOrderRequest::STATUS_SUBMITTED,
            'integration_status'    => PharmacyOrderRequest::INTEGRATION_PENDING,
            'submitted_at'          => now(),
        ]);

        Http::fake([
            'https://supply.djnrmhs.com/api/v1/integrations/pharmacy/catalog*' => Http::response([
                'data' => [
                    ['sku' => 'FCAST-MASK-3PLY', 'name' => '3-Ply Surgical Face Mask', 'stock' => 250, 'unit' => 'Box'],
                ],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 1],
            ], 200),
            'https://supply.djnrmhs.com/api/v1/integrations/pharmacy/requisitions*' => Http::response([
                'data' => [
                    [
                        'pms_request_id'     => $localOrder->id,
                        'external_reference' => $localOrder->order_reference,
                        'requisition_number' => 'REQ-RECON-001',
                        'status'             => 'approved',
                    ],
                    [
                        'pms_request_id'     => 999999,
                        'external_reference' => 'POR-UNKNOWN-9999',
                        'requisition_number' => 'REQ-OTHER-999',
                        'status'             => 'issued',
                    ],
                ],
            ], 200),
        ]);

        $productCountBefore = PharmacyProduct::count();
        $catJsonRes = $this->actingAs($this->pharmacist)->getJson(route('pharmacy.orders.receiver-catalog', [
            'search'        => 'mask',
            'in_stock_only' => 1,
            'per_page'      => 25,
        ]));
        $catJsonRes->assertStatus(200)
            ->assertJsonPath('source', 'external_supply_subsystem_catalog')
            ->assertJsonPath('ok', true)
            ->assertJsonPath('items.0.sku', 'FCAST-MASK-3PLY')
            ->assertJsonPath('pagination.total', 1);
        $this->assertEquals($productCountBefore, PharmacyProduct::count());

        // GET /requisitions read-only reconciliation NEVER overwrites PMS orders or creates duplicates
        $orderCountBefore = PharmacyOrderRequest::count();
        $client = app(SupplyRequestApiClient::class);
        $listRes = $client->listRequisitions();
        $this->assertTrue($listRes['ok']);
        $this->assertCount(2, $listRes['requisitions']);

        $recon = app(SupplyRequestStatusSyncService::class)->reconcileFromRequisitionList($listRes['requisitions']);
        $this->assertCount(1, $recon['matched']);
        $this->assertCount(1, $recon['unmatched_external']);
        $this->assertCount(1, $recon['missing_local_requisition_number']);
        $this->assertCount(1, $recon['status_differences']);
        $this->assertEquals($orderCountBefore, PharmacyOrderRequest::count());
        $this->assertEquals(PharmacyOrderRequest::STATUS_SUBMITTED, $localOrder->fresh()->status);
        $this->assertNull($localOrder->fresh()->external_requisition_number);
    }
}
