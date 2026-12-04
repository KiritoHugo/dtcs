<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PharmacyOrderRequest;
use App\Models\PharmacyOrderRequestItem;
use App\Models\PharmacyProduct;
use App\Models\PharmacySupplyCatalogMapping;
use App\Models\PharmacySupplyReceiving;
use App\Models\User;
use App\Services\Pharmacy\Clients\SupplyRequestApiClient;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use App\Services\Pharmacy\DTOs\MedicationStockData;
use App\Services\Pharmacy\PharmacyOrderPdfGenerator;
use App\Services\Pharmacy\SubsystemOrderIntegrationService;
use App\Services\Pharmacy\SupplyRequestStatusSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderRequestController extends Controller
{
    public function __construct(
        protected MedicationStockProviderInterface $stockProvider,
        protected SubsystemOrderIntegrationService $integrationService,
        protected PharmacyOrderPdfGenerator $pdfGenerator,
        protected ?SupplyRequestStatusSyncService $statusSyncService = null,
        protected ?SupplyRequestApiClient $apiClient = null
    ) {
        $this->statusSyncService ??= app(SupplyRequestStatusSyncService::class);
        $this->apiClient         ??= app(SupplyRequestApiClient::class);
    }

    /**
     * Phase 8 (F-08): Read-only view access (`pms.orders.view`, `pms.orders.manage`, or `pms.inventory.view`).
     */
    protected function authorizeView(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || ! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin'])
            || (
                ! $user->hasPermission('pms.orders.view')
                && ! $user->hasPermission('pms.orders.manage')
                && ! $user->hasPermission('pms.inventory.view')
            ),
            403,
            'Only authorized pharmacy personnel can view Subsystem Order Requests.'
        );

        return $user;
    }

    /**
     * Phase 8 (F-08): Order creation strictly requires `pms.orders.create` or `pms.orders.manage`
     * (never read-only `pms.inventory.view`).
     */
    protected function authorizeCreate(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || $user->hasRole('super_admin')
            || ! $user->hasAnyRole(['pharmacist', 'admin'])
            || (! $user->hasPermission('pms.orders.create') && ! $user->hasPermission('pms.orders.manage')),
            403,
            'You do not have permission (pms.orders.create) to create subsystem order requests.'
        );

        return $user;
    }

    /**
     * Phase 8 (F-08): Order submission strictly requires `pms.orders.submit` or `pms.orders.manage`.
     */
    protected function authorizeSubmit(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || $user->hasRole('super_admin')
            || ! $user->hasAnyRole(['pharmacist', 'admin'])
            || (! $user->hasPermission('pms.orders.submit') && ! $user->hasPermission('pms.orders.manage')),
            403,
            'You do not have permission (pms.orders.submit) to submit subsystem order requests.'
        );

        return $user;
    }

    /**
     * Phase 8 (F-08): Granular write permission check for order status transitions.
     */
    protected function authorizeStatusTransition(string $targetStatus): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user || ! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin']), 403);

        $hasPerm = match ($targetStatus) {
            PharmacyOrderRequest::STATUS_SUBMITTED => $user->hasPermission('pms.orders.submit') || $user->hasPermission('pms.orders.manage'),
            PharmacyOrderRequest::STATUS_UNDER_REVIEW,
            PharmacyOrderRequest::STATUS_RECEIVED,
            PharmacyOrderRequest::STATUS_APPROVED,
            PharmacyOrderRequest::STATUS_ISSUED    => $user->hasPermission('pms.orders.approve') || $user->hasPermission('pms.orders.manage'),
            PharmacyOrderRequest::STATUS_PARTIALLY_FULFILLED,
            PharmacyOrderRequest::STATUS_FULFILLED => $user->hasPermission('pms.orders.fulfill') || $user->hasPermission('pms.orders.manage'),
            PharmacyOrderRequest::STATUS_CANCELLED,
            PharmacyOrderRequest::STATUS_REJECTED  => $user->hasPermission('pms.orders.cancel') || $user->hasPermission('pms.orders.manage'),
            default                                => $user->hasPermission('pms.orders.manage'),
        };

        abort_if(! $hasPerm, 403, "You do not have the required write permission to transition an order to [{$targetStatus}].");

        return $user;
    }

    /**
     * Return strictly sellable, unexpired stock quantity for Supply Request display and snapshotting.
     * Excludes expired-only fallback quantities used by POS/Dispensing error reporting.
     */
    protected function resolveSellableStock(?MedicationStockData $stock): int
    {
        if (! $stock) {
            return 0;
        }

        return $stock->isUnexpired() ? max(0, (int) $stock->availableQuantity) : 0;
    }

    protected function loadStockCatalog(): \Illuminate\Support\Collection
    {
        return collect($this->stockProvider->getAllMedicationStock())->map(function (MedicationStockData $item, int $idx) {
            return [
                'product_id'         => $item->productId,
                'code'               => $item->code ?: ('MED-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT)),
                'medication_name'    => $item->medicationName,
                'generic_name'       => $item->genericName ?: $item->medicationName,
                'brand_name'         => $item->brandName ?: 'Generic',
                'strength'           => $item->strength ?: '',
                'dosage_form'        => $item->dosageForm ?: 'Tablet',
                'unit'               => $item->unit ?: 'unit',
                'available_quantity' => $this->resolveSellableStock($item),
                'reorder_level'      => $item->reorderLevel ?: 20,
            ];
        })->values();
    }

    public function index(Request $request): View
    {
        $user = $this->authorizeView();

        // ── Section 1: Create Supply Request data ──
        $stockCatalog        = $this->loadStockCatalog();
        $canCreateOrder      = $user->hasPermission('pms.orders.create') || $user->hasPermission('pms.orders.manage');
        $canSubmitOrder      = $user->hasPermission('pms.orders.submit') || $user->hasPermission('pms.orders.manage');
        $canCancelOrder      = $user->hasPermission('pms.orders.cancel') || $user->hasPermission('pms.orders.manage');
        $canDeleteDraftOrder = $canCreateOrder || $canCancelOrder;

        // ── Section 2: Request Tracking data ──
        $query = PharmacyOrderRequest::with(['items', 'requestedByUser', 'approvedByUser']);

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where('order_reference', 'like', "%{$search}%");
        }

        if ($subsystem = $request->input('destination_subsystem')) {
            $query->where('destination_subsystem', $subsystem);
        }

        $trackingStatusMap = [
            'Draft'                  => [PharmacyOrderRequest::STATUS_DRAFT],
            'Submitted'              => [PharmacyOrderRequest::STATUS_SUBMITTED, PharmacyOrderRequest::STATUS_UNDER_REVIEW],
            'Subsystem Acknowledged' => [PharmacyOrderRequest::STATUS_RECEIVED],
            'To Receive'             => [PharmacyOrderRequest::STATUS_ISSUED, PharmacyOrderRequest::STATUS_APPROVED, PharmacyOrderRequest::STATUS_PARTIALLY_FULFILLED],
            'Fulfilled'              => [PharmacyOrderRequest::STATUS_FULFILLED],
            'Cancelled'              => [PharmacyOrderRequest::STATUS_CANCELLED, PharmacyOrderRequest::STATUS_REJECTED],
        ];

        if ($status = trim((string) $request->input('status', ''))) {
            $normalizedStatus = match (strtolower($status)) {
                'cancel'         => 'Cancelled',
                'order received' => 'Subsystem Acknowledged',
                default          => $status,
            };
            if (isset($trackingStatusMap[$normalizedStatus])) {
                $query->whereIn('status', $trackingStatusMap[$normalizedStatus]);
            } else {
                $query->where('status', $status);
            }
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('request_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('request_date', '<=', $dateTo);
        }

        $orders = $query->orderByDesc('request_date')->orderByDesc('id')->paginate(15)->withQueryString();

        $stats = [
            'total_orders'     => PharmacyOrderRequest::count(),
            'draft_count'      => PharmacyOrderRequest::whereIn('status', $trackingStatusMap['Draft'])->count(),
            'submitted_count'  => PharmacyOrderRequest::whereIn('status', $trackingStatusMap['Submitted'])->count(),
            'to_receive_count' => PharmacyOrderRequest::readyForReceiving()->count(),
            'approved_count'   => PharmacyOrderRequest::where('status', PharmacyOrderRequest::STATUS_APPROVED)->count(),
            'fulfilled_count'  => PharmacyOrderRequest::whereIn('status', $trackingStatusMap['Fulfilled'])->count(),
        ];

        $subsystems = PharmacyOrderRequest::DESTINATION_SUBSYSTEMS;
        $statuses   = array_keys($trackingStatusMap);

        // ── Section 3: Receive Deliveries data (Issued / Partially Fulfilled, plus manual non-API Approved) ──
        $readyRequests = PharmacyOrderRequest::with(['items', 'requestedByUser:id,name'])
            ->readyForReceiving()
            ->orderByDesc('approved_at')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $selectedReceivingRequest = null;
        if ($reqId = $request->input('supply_request_id') ?? $request->input('order_id')) {
            $selectedReceivingRequest = $readyRequests->firstWhere('id', (int) $reqId);
        }
        if (! $selectedReceivingRequest && $readyRequests->isNotEmpty()) {
            $selectedReceivingRequest = $readyRequests->first();
        }

        $rcvQuery = PharmacySupplyReceiving::with([
            'orderRequest:id,order_reference,status,destination_subsystem',
            'items',
            'receivedByUser:id,name',
            'confirmedByUser:id,name',
        ]);

        if ($rcvSearch = trim((string) $request->input('rcv_search', ''))) {
            $rcvQuery->where(function ($q) use ($rcvSearch) {
                $q->where('receiving_no', 'like', "%{$rcvSearch}%")
                  ->orWhere('delivery_reference', 'like', "%{$rcvSearch}%")
                  ->orWhere('supplying_department', 'like', "%{$rcvSearch}%")
                  ->orWhereHas('orderRequest', fn ($oq) => $oq->where('order_reference', 'like', "%{$rcvSearch}%"));
            });
        }

        if ($rcvStatus = trim((string) $request->input('rcv_status', ''))) {
            $rcvQuery->where('status', $rcvStatus);
        }

        $receivings = $rcvQuery->orderByDesc('received_date')->orderByDesc('id')
            ->paginate(10, ['*'], 'receiving_page')
            ->withQueryString();

        $receivingStats = [
            'awaiting_receipt' => $readyRequests->count(),
            'in_progress'      => PharmacySupplyReceiving::whereIn('status', [
                PharmacySupplyReceiving::STATUS_PENDING_RECEIPT,
                PharmacySupplyReceiving::STATUS_RECEIVING_IN_PROGRESS,
            ])->count(),
            'fully_received'   => PharmacySupplyReceiving::where('status', PharmacySupplyReceiving::STATUS_FULLY_RECEIVED)->count(),
            'discrepancies'    => PharmacySupplyReceiving::where('status', PharmacySupplyReceiving::STATUS_COMPLETED_DISCREPANCY)->count(),
        ];

        $receivingStatuses   = PharmacySupplyReceiving::STATUSES;
        $canRecordReceiving  = $user->hasPermission('pms.receiving.record');
        $canConfirmReceiving = $user->hasPermission('pms.receiving.confirm');

        return view('pharmacy.orders.index', compact(
            'stockCatalog',
            'canCreateOrder',
            'canSubmitOrder',
            'canCancelOrder',
            'canDeleteDraftOrder',
            'orders',
            'stats',
            'subsystems',
            'statuses',
            'readyRequests',
            'selectedReceivingRequest',
            'receivings',
            'receivingStats',
            'receivingStatuses',
            'canRecordReceiving',
            'canConfirmReceiving'
        ));
    }

    public function create(Request $request): View
    {
        $this->authorizeCreate();

        $stockCatalog = $this->loadStockCatalog();
        $subsystems   = PharmacyOrderRequest::DESTINATION_SUBSYSTEMS;

        return view('pharmacy.orders.create', compact('stockCatalog', 'subsystems'));
    }

    /**
     * Create and optionally submit a Subsystem Order Request.
     * IMPORTANT: Submitting an order NEVER automatically increases pharmacy inventory stock.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $this->authorizeCreate();

        $validated = $request->validate([
            'destination_subsystem'      => 'required|string|max:150',
            'requesting_department'      => 'nullable|string|max:150',
            'priority'                   => ['nullable', 'string', Rule::in(PharmacyOrderRequest::PRIORITIES)],
            'reason'                     => 'required|string|min:3|max:1000',
            'remarks'                    => 'nullable|string|max:1000',
            'status'                     => ['nullable', 'string', Rule::in([
                PharmacyOrderRequest::STATUS_DRAFT,
                PharmacyOrderRequest::STATUS_SUBMITTED,
            ])],
            'items'                      => 'required|array|min:1',
            'items.*.product_name'       => 'nullable|string|max:255',
            'items.*.medication_name'    => 'nullable|string|max:255',
            'items.*.medicine_code'      => 'nullable|string|max:64',
            'items.*.product_id'         => 'nullable|integer',
            'items.*.quantity_requested' => 'nullable|integer|min:1|max:100000',
            'items.*.quantity'           => 'nullable|integer|min:1|max:100000',
            'items.*.unit'               => 'nullable|string|max:50',
            'items.*.specifications'     => 'nullable|string|max:255',
        ], [
            'destination_subsystem.required' => 'Please select a destination subsystem for this order request.',
            'reason.required'                => 'Please enter the reason for requesting these products or supplies.',
            'items.required'                 => 'Please add at least one requested product to the order.',
        ]);

        $stockCatalog = collect($this->stockProvider->getAllMedicationStock());
        $resolvedItems = [];

        foreach ($validated['items'] as $idx => $itemInput) {
            $prodName = trim((string) ($itemInput['product_name'] ?? $itemInput['medication_name'] ?? ''));
            $medCode  = trim((string) ($itemInput['medicine_code'] ?? ''));
            $prodId   = isset($itemInput['product_id']) ? (int) $itemInput['product_id'] : null;
            $qtyReq   = isset($itemInput['quantity_requested'])
                ? (int) $itemInput['quantity_requested']
                : (int) ($itemInput['quantity'] ?? 0);

            if ($qtyReq < 1) {
                return back()->withErrors(["items.{$idx}.quantity_requested" => 'Requested quantity must be at least 1.'])->withInput();
            }

            /** @var MedicationStockData|null $matched */
            $matched = null;
            if ($medCode !== '') {
                $matched = $stockCatalog->first(fn (MedicationStockData $s) => strcasecmp($s->code, $medCode) === 0);
            }
            if (! $matched && $prodId) {
                $matched = $stockCatalog->first(fn (MedicationStockData $s) => (int) $s->productId === $prodId);
            }
            if (! $matched && $prodName !== '') {
                $matched = $stockCatalog->first(fn (MedicationStockData $s) => strcasecmp($s->medicationName, $prodName) === 0 || stripos($s->medicationName, $prodName) !== false);
            }

            $catalogProduct = null;
            if ($prodId) {
                $catalogProduct = PharmacyProduct::find($prodId);
            } elseif ($medCode !== '') {
                $catalogProduct = PharmacyProduct::where('sku', $medCode)->first();
            }

            $finalName = $prodName !== ''
                ? $prodName
                : ($matched?->medicationName ?: ($catalogProduct?->medication_name ?: 'Pharmacy Supply Item'));

            $resolvedItems[] = [
                'pharmacy_product_id' => $catalogProduct?->id ?? $matched?->productId,
                'medicine_code'       => $medCode !== '' ? $medCode : ($matched?->code ?: ($catalogProduct?->sku ?: null)),
                'product_name'        => $finalName,
                'generic_name'        => $matched?->genericName ?: ($catalogProduct?->generic_name ?: null),
                'brand_name'          => $matched?->brandName ?: ($catalogProduct?->brand_name ?: null),
                'strength'            => $matched?->strength ?: ($catalogProduct?->strength ?: null),
                'dosage_form'         => $matched?->dosageForm ?: ($catalogProduct?->dosage_form ?: null),
                'unit'                => $itemInput['unit'] ?? ($matched?->unit ?: ($catalogProduct?->unit ?: 'unit')),
                'current_stock'       => $this->resolveSellableStock($matched),
                'quantity_requested'  => $qtyReq,
                'quantity_fulfilled'  => 0,
                'specifications'      => $itemInput['specifications'] ?? null,
            ];
        }

        $initialStatus = $validated['status'] ?? PharmacyOrderRequest::STATUS_SUBMITTED;

        $order = DB::transaction(function () use ($validated, $user, $resolvedItems, $initialStatus) {
            $seq = PharmacyOrderRequest::count() + 1;
            do {
                $orderRef = 'POR-' . date('Ymd') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (PharmacyOrderRequest::where('order_reference', $orderRef)->exists());

            $ord = PharmacyOrderRequest::create([
                'order_reference'       => $orderRef,
                'requesting_department' => $validated['requesting_department'] ?? 'Central Hospital Pharmacy (PMS)',
                'destination_subsystem' => trim($validated['destination_subsystem']),
                'priority'              => $validated['priority'] ?? PharmacyOrderRequest::PRIORITY_NORMAL,
                'requested_by'          => $user->id,
                'request_date'          => now(),
                'reason'                => trim($validated['reason']),
                'remarks'               => ! empty($validated['remarks']) ? trim($validated['remarks']) : null,
                'status'                => $initialStatus,
                'integration_status'    => $initialStatus === PharmacyOrderRequest::STATUS_DRAFT
                    ? 'Not Sent (Draft)'
                    : 'Pending Subsystem Integration',
                'submitted_at'          => $initialStatus === PharmacyOrderRequest::STATUS_SUBMITTED ? now() : null,
            ]);

            foreach ($resolvedItems as $item) {
                PharmacyOrderRequestItem::create(array_merge($item, [
                    'pharmacy_order_request_id' => $ord->id,
                ]));
            }

            if ($initialStatus === PharmacyOrderRequest::STATUS_SUBMITTED) {
                $ord->update([
                    'idempotency_key' => $ord->buildDeterministicIdempotencyKey(),
                ]);
            }

            ActivityLog::create([
                'user_id'       => $user->id,
                'action'        => "Pharmacy Subsystem Order Created ({$initialStatus})",
                'module'        => 'Pharmacy',
                'description'   => "Created Pharmacy Order Request [{$ord->order_reference}] to [{$ord->destination_subsystem}] with " . count($resolvedItems) . " item(s).",
                'loggable_type' => PharmacyOrderRequest::class,
                'loggable_id'   => $ord->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $ord;
        });

        if ($initialStatus === PharmacyOrderRequest::STATUS_SUBMITTED) {
            $order = $this->integrationService->transmitOrder($order, $user->id);
        }

        return redirect()
            ->route('pharmacy.orders.show', $order)
            ->with('success', "Pharmacy Order Request [{$order->order_reference}] saved ({$order->status}). Inventory stock remains unchanged until actual receiving and verification.");
    }

    public function show(PharmacyOrderRequest $order): View
    {
        $user = $this->authorizeView();

        $order->load([
            'items',
            'receivings.items',
            'receivings.receivedByUser:id,name',
            'receivings.confirmedByUser:id,name',
            'requestedByUser',
            'approvedByUser',
            'fulfilledByUser',
            'cancelledByUser',
        ]);

        $canSubmit = $user->hasPermission('pms.orders.submit') || $user->hasPermission('pms.orders.manage');
        $canCancel = $user->hasPermission('pms.orders.cancel') || $user->hasPermission('pms.orders.manage');

        $catalogMappings = collect();
        if (Schema::hasTable('pharmacy_supply_catalog_mappings')) {
            $productIds = $order->items->pluck('pharmacy_product_id')->filter()->unique()->values()->all();
            if (! empty($productIds)) {
                $catalogMappings = PharmacySupplyCatalogMapping::where('is_active', true)
                    ->whereIn('pharmacy_product_id', $productIds)
                    ->get()
                    ->keyBy('pharmacy_product_id');
            }
        }

        $pollingEnabled = $this->apiClient->isPollingEnabled();

        return view('pharmacy.orders.show', compact('order', 'canSubmit', 'canCancel', 'catalogMappings', 'pollingEnabled'));
    }

    /**
     * Cancel a Submitted Supply Request (only allowed while status is Submitted).
     */
    public function cancel(Request $request, PharmacyOrderRequest $order): RedirectResponse
    {
        $user = $this->authorizeStatusTransition(PharmacyOrderRequest::STATUS_CANCELLED);

        if (! in_array($order->status, [
            PharmacyOrderRequest::STATUS_SUBMITTED,
            PharmacyOrderRequest::STATUS_UNDER_REVIEW,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => "Supply Request [{$order->order_reference}] can only be cancelled when its status is Submitted.",
            ]);
        }

        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = trim((string) ($validated['cancellation_reason'] ?? ''));
        if ($reason === '') {
            $reason = 'Cancelled by Pharmacy';
        }

        $order->update([
            'status'              => PharmacyOrderRequest::STATUS_CANCELLED,
            'cancelled_at'        => now(),
            'cancelled_by'        => $user->id,
            'cancellation_reason' => $reason,
        ]);

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Pharmacy Supply Request Cancelled',
            'module'        => 'Pharmacy',
            'description'   => "Cancelled Supply Request [{$order->order_reference}]: {$reason}",
            'loggable_type' => PharmacyOrderRequest::class,
            'loggable_id'   => $order->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()
            ->route('pharmacy.orders.index')
            ->with('success', "Supply Request [{$order->order_reference}] has been cancelled.");
    }

    /**
     * Delete a Draft Supply Request (only allowed while status is Draft).
     */
    public function destroy(Request $request, PharmacyOrderRequest $order): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || ! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin'])
            || (
                ! $user->hasPermission('pms.orders.create')
                && ! $user->hasPermission('pms.orders.cancel')
                && ! $user->hasPermission('pms.orders.manage')
            ),
            403,
            'You do not have permission to delete draft supply requests.'
        );

        if ($order->status !== PharmacyOrderRequest::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => "Supply Request [{$order->order_reference}] can only be deleted while in Draft status.",
            ]);
        }

        $ref     = $order->order_reference;
        $orderId = $order->id;

        DB::transaction(function () use ($order) {
            $order->items()->delete();
            $order->delete();
        });

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Pharmacy Draft Supply Request Deleted',
            'module'        => 'Pharmacy',
            'description'   => "Deleted Draft Supply Request [{$ref}].",
            'loggable_type' => PharmacyOrderRequest::class,
            'loggable_id'   => $orderId,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()
            ->route('pharmacy.orders.index')
            ->with('success', "Draft Supply Request [{$ref}] has been deleted.");
    }

    /**
     * Record an external Supplying Department approval acknowledgment (NEVER increases Pharmacy stock;
     * blocks Pharmacy requester from self-approving on behalf of the supplying department).
     */
    public function recordExternalApproval(Request $request, PharmacyOrderRequest $order): RedirectResponse
    {
        $user = $this->authorizeStatusTransition(PharmacyOrderRequest::STATUS_APPROVED);

        if ((int) $order->requested_by === (int) $user->id && ! $user->hasAnyRole(['admin', 'super_admin'])) {
            abort(403, 'Separation of Duties Violation: The Pharmacy requester cannot self-approve a supply request on behalf of the supplying department.');
        }

        $validated = $request->validate([
            'approved_by_name'             => ['required', 'string', 'min:3', 'max:150'],
            'external_subsystem_reference' => ['required', 'string', 'min:2', 'max:128'],
            'approval_notes'               => ['nullable', 'string', 'max:500'],
        ]);

        if (! in_array($order->status, [
            PharmacyOrderRequest::STATUS_SUBMITTED,
            PharmacyOrderRequest::STATUS_UNDER_REVIEW,
            PharmacyOrderRequest::STATUS_RECEIVED,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => "Supply Request [{$order->order_reference}] is [{$order->status}] and cannot be marked Approved.",
            ]);
        }

        $order->update([
            'status'                       => PharmacyOrderRequest::STATUS_APPROVED,
            'integration_status'           => $order->isAcknowledgedBySubsystem()
                ? $order->integration_status
                : 'External Approval Recorded',
            'external_subsystem_reference' => trim($validated['external_subsystem_reference']),
            'approved_by_name'             => trim($validated['approved_by_name']),
            'approved_by_user_id'          => $user->id,
            'approved_at'                  => now(),
            'approval_notes'               => $validated['approval_notes'] ?? null,
        ]);

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Supply Request Approved by Supplying Department',
            'module'        => 'Pharmacy',
            'description'   => "Recorded supplying department approval [{$order->external_subsystem_reference}] by {$order->approved_by_name} for [{$order->order_reference}]. Stock unchanged until physical delivery receiving.",
            'loggable_type' => PharmacyOrderRequest::class,
            'loggable_id'   => $order->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()
            ->route('pharmacy.orders.show', $order)
            ->with('success', "Supply Request [{$order->order_reference}] marked Approved (Ref: {$order->external_subsystem_reference}). Proceed to Receive Deliveries when items arrive.");
    }

    /**
     * Submit a Draft order request to its destination subsystem.
     * Refreshes each line item's `current_stock` snapshot to live sellable, unexpired stock
     * at the moment of submission; after submission, `current_stock` is preserved immutably.
     */
    public function submit(Request $request, PharmacyOrderRequest $order): RedirectResponse
    {
        $user = $this->authorizeSubmit();

        if ($order->status !== PharmacyOrderRequest::STATUS_DRAFT) {
            return back()
                ->withErrors(['status' => "Order [{$order->order_reference}] is already [{$order->status}] and cannot be re-submitted."])
                ->with('error', "Order [{$order->order_reference}] is already [{$order->status}].");
        }

        $stockCatalog = collect($this->stockProvider->getAllMedicationStock());

        $order = DB::transaction(function () use ($order, $stockCatalog) {
            /** @var PharmacyOrderRequest $locked */
            $locked = PharmacyOrderRequest::with('items')
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== PharmacyOrderRequest::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => "Order [{$locked->order_reference}] is already [{$locked->status}] and cannot be re-submitted.",
                ]);
            }

            foreach ($locked->items as $item) {
                /** @var MedicationStockData|null $matched */
                $matched = null;
                if (! empty($item->medicine_code)) {
                    $matched = $stockCatalog->first(fn (MedicationStockData $s) => strcasecmp($s->code, (string) $item->medicine_code) === 0);
                }
                if (! $matched && $item->pharmacy_product_id) {
                    $matched = $stockCatalog->first(fn (MedicationStockData $s) => (int) $s->productId === (int) $item->pharmacy_product_id);
                }
                if (! $matched && ! empty($item->product_name)) {
                    $matched = $stockCatalog->first(fn (MedicationStockData $s) => strcasecmp($s->medicationName, (string) $item->product_name) === 0);
                }

                $item->update([
                    'current_stock' => $this->resolveSellableStock($matched),
                ]);
            }

            $locked->update([
                'status'             => PharmacyOrderRequest::STATUS_SUBMITTED,
                'submitted_at'       => now(),
                'idempotency_key'    => $locked->idempotency_key ?: $locked->buildDeterministicIdempotencyKey(),
                'integration_status' => PharmacyOrderRequest::INTEGRATION_PENDING,
            ]);

            return $locked->fresh('items');
        });

        $order = $this->integrationService->transmitOrder($order, $user->id);

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Pharmacy Subsystem Order Submitted',
            'module'        => 'Pharmacy',
            'description'   => "Submitted Pharmacy Order Request [{$order->order_reference}] to [{$order->destination_subsystem}] (Status: {$order->status}, Integration: {$order->integration_status}).",
            'loggable_type' => PharmacyOrderRequest::class,
            'loggable_id'   => $order->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()
            ->route('pharmacy.orders.show', $order)
            ->with('success', "Order [{$order->order_reference}] submitted ({$order->status} — {$order->integration_status}).");
    }

    /**
     * Manually retry outbound transmission for a Submitted, unacknowledged Supply Request.
     * Preserves original requested quantities, submission-time stock snapshots, PMS Request ID,
     * and deterministic idempotency key. Never creates receiving records or modifies inventory.
     */
    public function retryTransmission(Request $request, PharmacyOrderRequest $order): RedirectResponse
    {
        $user = $this->authorizeSubmit();

        $order = $this->integrationService->retryOrder(
            $order,
            $user->id,
            $request->boolean('confirm_stale_verification'),
            false
        );

        return redirect()
            ->route('pharmacy.orders.show', $order)
            ->with('success', "Transmission retry executed for [{$order->order_reference}] (Integration Status: {$order->integration_status}).");
    }

    /**
     * Explicitly recover a Supply Request stuck in `Sending` past the stale timeout without auto-resending.
     */
    public function recoverStaleTransmission(Request $request, PharmacyOrderRequest $order): RedirectResponse
    {
        $user = $this->authorizeSubmit();

        $order = $this->integrationService->recoverStaleTransmission($order, $user->id);

        return redirect()
            ->route('pharmacy.orders.show', $order)
            ->with('success', "Stale transmission for [{$order->order_reference}] moved to manual verification without resending. Verify on the receiving subsystem before retrying.");
    }

    /**
     * Trigger a safe single-request status poll via `GET /requisitions/{requisition_number}`
     * when `SUPPLY_SUBSYSTEM_API_POLLING_ENABLED=true`. Never modifies PMS inventory.
     */
    public function syncStatus(Request $request, PharmacyOrderRequest $order): RedirectResponse
    {
        $user   = $this->authorizeSubmit();
        $result = $this->statusSyncService->pollRequisitionStatus($order, $user->id);

        if (! $result['polled']) {
            return redirect()
                ->route('pharmacy.orders.show', $order)
                ->with('error', $result['message']);
        }

        return redirect()
            ->route('pharmacy.orders.show', $result['order'])
            ->with('success', $result['message']);
    }

    /**
     * Read-only lookup of external receiving subsystem catalog (`GET /catalog`)
     * for SKU visibility and explicit mapping. Never alters `pharmacy_products` or PMS stock.
     */
    public function receiverCatalog(Request $request): JsonResponse
    {
        $this->authorizeView();

        $validated = $request->validate([
            'search'        => ['nullable', 'string', 'max:120'],
            'in_stock_only' => ['nullable', 'boolean'],
            'per_page'      => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $res = $this->apiClient->fetchCatalog($validated);

        return response()->json([
            'source'      => 'external_supply_subsystem_catalog',
            'ok'          => $res['ok'],
            'http_status' => $res['http_status'],
            'items'       => $res['items'],
            'pagination'  => $res['pagination'],
            'error'       => $res['error'],
        ], $res['ok'] ? 200 : 502);
    }

    /**
     * Phase 9 (F-09): Validated Order Lifecycle & State Transitions.
     * Never automatically increases pharmacy inventory on status change unless explicit physical receiving restock is recorded.
     */
    public function updateStatus(Request $request, PharmacyOrderRequest $order): RedirectResponse
    {
        $validated = $request->validate([
            'status'                       => ['required', 'string', Rule::in(PharmacyOrderRequest::STATUSES)],
            'approved_by_name'             => 'nullable|string|max:150',
            'approval_notes'               => 'nullable|string|max:500',
            'fulfilled_by_name'            => 'nullable|string|max:150',
            'fulfillment_notes'            => 'nullable|string|max:500',
            'cancellation_reason'          => 'nullable|string|max:500',
            'external_subsystem_reference' => 'nullable|string|max:128',
            'receiving_verified'           => 'nullable|boolean',
        ]);

        $newStatus = $validated['status'];
        $user = $this->authorizeStatusTransition($newStatus);

        if (! $order->canTransitionTo($newStatus)) {
            throw ValidationException::withMessages([
                'status' => "Invalid order status transition from [{$order->status}] to [{$newStatus}].",
            ]);
        }

        if ($newStatus === PharmacyOrderRequest::STATUS_RECEIVED) {
            if (
                $order->integration_status === 'Integration Failed'
                && empty($validated['external_subsystem_reference'])
                && ! filter_var($validated['receiving_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ) {
                throw ValidationException::withMessages([
                    'status' => "Order [{$order->order_reference}] has a failed integration status and cannot be marked as Received by Subsystem without verified receiving acknowledgment.",
                ]);
            }
        }

        $updatePayload = ['status' => $newStatus];

        if ($newStatus === PharmacyOrderRequest::STATUS_SUBMITTED && ! $order->submitted_at) {
            $updatePayload['submitted_at'] = now();
        } elseif ($newStatus === PharmacyOrderRequest::STATUS_RECEIVED) {
            $updatePayload['integration_status'] = 'Received / Verified by Subsystem';
            if (! empty($validated['external_subsystem_reference'])) {
                $updatePayload['external_subsystem_reference'] = $validated['external_subsystem_reference'];
            }
            if (! empty($validated['approval_notes'])) {
                $updatePayload['approval_notes'] = $validated['approval_notes'];
            }
        } elseif ($newStatus === PharmacyOrderRequest::STATUS_APPROVED) {
            $updatePayload['approved_by_name']    = $validated['approved_by_name'] ?? $user->name;
            $updatePayload['approved_by_user_id'] = $user->id;
            $updatePayload['approved_at']         = now();
            $updatePayload['approval_notes']      = $validated['approval_notes'] ?? $order->approval_notes;
        } elseif (in_array($newStatus, [PharmacyOrderRequest::STATUS_PARTIALLY_FULFILLED, PharmacyOrderRequest::STATUS_FULFILLED], true)) {
            $updatePayload['fulfilled_by_name']    = $validated['fulfilled_by_name'] ?? $user->name;
            $updatePayload['fulfilled_by_user_id'] = $user->id;
            $updatePayload['fulfilled_at']         = now();
            $updatePayload['fulfillment_notes']    = $validated['fulfillment_notes'] ?? $validated['approval_notes'] ?? $order->fulfillment_notes;
        } elseif (in_array($newStatus, [PharmacyOrderRequest::STATUS_CANCELLED, PharmacyOrderRequest::STATUS_REJECTED], true)) {
            $updatePayload['cancelled_at']        = now();
            $updatePayload['cancellation_reason'] = $validated['cancellation_reason'] ?? $validated['approval_notes'] ?? 'Order cancelled/rejected.';
        }

        $order->update($updatePayload);

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => "Pharmacy Subsystem Order Status Updated: {$newStatus}",
            'module'        => 'Pharmacy',
            'description'   => "Updated Pharmacy Order Request [{$order->order_reference}] status to [{$newStatus}].",
            'loggable_type' => PharmacyOrderRequest::class,
            'loggable_id'   => $order->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', "Order [{$order->order_reference}] status updated to [{$newStatus}].");
    }

    /**
     * Generate and return a printable / downloadable PDF document copy of the Order Request.
     */
    public function pdf(Request $request, PharmacyOrderRequest $order): Response
    {
        $this->authorizeView();

        $pdfBytes    = $this->pdfGenerator->generate($order);
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';
        $filename    = "Pharmacy-Order-Request-{$order->order_reference}.pdf";

        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
            'Content-Length'      => (string) strlen($pdfBytes),
        ]);
    }

    /**
     * Display a browser print-preview page for the Order Request.
     */
    public function print(PharmacyOrderRequest $order): View
    {
        $this->authorizeView();
        $order->load(['items', 'requestedByUser', 'approvedByUser', 'fulfilledByUser']);

        return view('pharmacy.orders.print', compact('order'));
    }
}

