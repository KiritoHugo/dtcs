<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PharmacyInventoryBatch;
use App\Models\PharmacyOrderRequest;
use App\Models\PharmacyOrderRequestItem;
use App\Models\PharmacyProduct;
use App\Models\PharmacyStockMovement;
use App\Models\PharmacySupplyReceiving;
use App\Models\PharmacySupplyReceivingItem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupplyReceivingController extends Controller
{
    protected function authorizeView(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || ! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin'])
            || (
                ! $user->hasPermission('pms.receiving.record')
                && ! $user->hasPermission('pms.receiving.confirm')
                && ! $user->hasPermission('pms.supply_requests.track')
                && ! $user->hasPermission('pms.orders.view')
                && ! $user->hasPermission('pms.inventory.view')
            ),
            403,
            'Unauthorized access to Pharmacy Delivery Receiving.'
        );

        return $user;
    }

    protected function authorizeRecord(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || ! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin'])
            || ! $user->hasPermission('pms.receiving.record'),
            403,
            'You do not have permission (pms.receiving.record) to record supply deliveries.'
        );

        return $user;
    }

    protected function authorizeConfirm(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || ! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin'])
            || ! $user->hasPermission('pms.receiving.confirm'),
            403,
            'You do not have permission (pms.receiving.confirm) to confirm delivery receipt and post stock.'
        );

        return $user;
    }

    /**
     * Receive Deliveries workspace: lists approved requests awaiting receipt + historical receiving records.
     */
    public function index(Request $request): View
    {
        $this->authorizeView();

        $readyRequests = PharmacyOrderRequest::with(['items', 'requestedByUser:id,name'])
            ->whereIn('status', [
                PharmacyOrderRequest::STATUS_RECEIVED,
                PharmacyOrderRequest::STATUS_APPROVED,
                PharmacyOrderRequest::STATUS_PARTIALLY_FULFILLED,
            ])
            ->orderByDesc('approved_at')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $query = PharmacySupplyReceiving::with([
            'orderRequest:id,order_reference,status,destination_subsystem',
            'items',
            'receivedByUser:id,name',
            'confirmedByUser:id,name',
        ]);

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('receiving_no', 'like', "%{$search}%")
                  ->orWhere('delivery_reference', 'like', "%{$search}%")
                  ->orWhere('supplying_department', 'like', "%{$search}%")
                  ->orWhereHas('orderRequest', fn ($oq) => $oq->where('order_reference', 'like', "%{$search}%"));
            });
        }

        if ($status = trim((string) $request->input('status', ''))) {
            $query->where('status', $status);
        }

        $receivings = $query->orderByDesc('received_date')->orderByDesc('id')->paginate(10)->withQueryString();

        $stats = [
            'awaiting_receipt' => $readyRequests->count(),
            'in_progress'      => PharmacySupplyReceiving::whereIn('status', [
                PharmacySupplyReceiving::STATUS_PENDING_RECEIPT,
                PharmacySupplyReceiving::STATUS_RECEIVING_IN_PROGRESS,
            ])->count(),
            'fully_received'   => PharmacySupplyReceiving::where('status', PharmacySupplyReceiving::STATUS_FULLY_RECEIVED)->count(),
            'discrepancies'    => PharmacySupplyReceiving::where('status', PharmacySupplyReceiving::STATUS_COMPLETED_DISCREPANCY)->count(),
        ];

        $statuses = PharmacySupplyReceiving::STATUSES;

        return view('pharmacy.receiving.index', compact('readyRequests', 'receivings', 'stats', 'statuses'));
    }

    /**
     * Show the delivery verification form for an Approved or Partially Fulfilled Supply Request.
     */
    public function create(Request $request): View
    {
        $this->authorizeRecord();

        $readyRequests = PharmacyOrderRequest::with('items')
            ->whereIn('status', [
                PharmacyOrderRequest::STATUS_RECEIVED,
                PharmacyOrderRequest::STATUS_APPROVED,
                PharmacyOrderRequest::STATUS_PARTIALLY_FULFILLED,
            ])
            ->orderByDesc('id')
            ->get();

        $selectedRequest = null;
        if ($reqId = $request->input('supply_request_id') ?? $request->input('order_id')) {
            $selectedRequest = $readyRequests->firstWhere('id', (int) $reqId)
                ?? PharmacyOrderRequest::with('items')->find((int) $reqId);
        } elseif ($readyRequests->isNotEmpty()) {
            $selectedRequest = $readyRequests->first();
        }

        return view('pharmacy.receiving.create', compact('readyRequests', 'selectedRequest'));
    }

    /**
     * Record a delivery against an Approved / Partially Fulfilled Supply Request.
     * Supports partial receiving, rejected quantities with mandatory reason, and optional immediate confirmation.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $this->authorizeRecord();

        $validated = $request->validate([
            'pharmacy_order_request_id'     => ['required', 'integer', 'exists:pharmacy_order_requests,id'],
            'delivery_reference'            => ['required', 'string', 'min:2', 'max:128'],
            'received_date'                 => ['required', 'date'],
            'remarks'                       => ['nullable', 'string', 'max:1000'],
            'idempotency_key'               => ['nullable', 'string', 'max:128'],
            'confirm_now'                   => ['nullable', 'boolean'],
            'items'                         => ['required', 'array', 'min:1'],
            'items.*.order_request_item_id' => ['required', 'integer'],
            'items.*.delivered_quantity'    => ['required', 'integer', 'min:0', 'max:100000'],
            'items.*.accepted_quantity'     => ['required', 'integer', 'min:0', 'max:100000'],
            'items.*.rejected_quantity'     => ['required', 'integer', 'min:0', 'max:100000'],
            'items.*.lot_number'            => ['nullable', 'string', 'max:100'],
            'items.*.expiry_date'           => ['nullable', 'date'],
            'items.*.rejection_reason'      => ['nullable', 'string', 'max:500'],
        ]);

        // Idempotency replay protection
        if (! empty($validated['idempotency_key'])) {
            $existing = PharmacySupplyReceiving::where('idempotency_key', $validated['idempotency_key'])->first();
            if ($existing) {
                return redirect()
                    ->route('pharmacy.supply-requests.receiving.show', $existing)
                    ->with('success', "Delivery Receiving [{$existing->receiving_no}] was already recorded (duplicate submission prevented).");
            }
        }

        $orderRequest = PharmacyOrderRequest::with('items')->findOrFail((int) $validated['pharmacy_order_request_id']);

        if (! $orderRequest->isReadyForReceiving()) {
            throw ValidationException::withMessages([
                'pharmacy_order_request_id' => "Supply Request [{$orderRequest->order_reference}] has status [{$orderRequest->status}] and is not eligible for delivery receiving (must be Order Received, Approved, or Partially Fulfilled).",
            ]);
        }

        $todayStr       = date('Y-m-d');
        $totalDelivered = 0;
        $preparedItems  = [];

        foreach ($validated['items'] as $idx => $entry) {
            /** @var PharmacyOrderRequestItem|null $reqItem */
            $reqItem = $orderRequest->items->firstWhere('id', (int) $entry['order_request_item_id']);
            if (! $reqItem) {
                throw ValidationException::withMessages([
                    "items.{$idx}.order_request_item_id" => 'Invalid supply request line item selected.',
                ]);
            }

            $delivered = (int) $entry['delivered_quantity'];
            $accepted  = (int) $entry['accepted_quantity'];
            $rejected  = (int) $entry['rejected_quantity'];

            if ($delivered === 0 && $accepted === 0 && $rejected === 0) {
                continue; // Partial delivery: item not in this shipment
            }

            if (($accepted + $rejected) !== $delivered) {
                throw ValidationException::withMessages([
                    "items.{$idx}.accepted_quantity" => "For [{$reqItem->product_name}], Accepted ({$accepted}) + Rejected ({$rejected}) must equal Delivered ({$delivered}).",
                ]);
            }

            $remaining = max(0, (int) $reqItem->quantity_requested - (int) $reqItem->quantity_fulfilled);
            if ($accepted > $remaining) {
                throw ValidationException::withMessages([
                    "items.{$idx}.accepted_quantity" => "Accepted quantity ({$accepted}) for [{$reqItem->product_name}] exceeds remaining requested balance ({$remaining}).",
                ]);
            }

            if ($rejected > 0 && empty(trim((string) ($entry['rejection_reason'] ?? '')))) {
                throw ValidationException::withMessages([
                    "items.{$idx}.rejection_reason" => "A rejection reason is required when rejecting {$rejected} unit(s) of [{$reqItem->product_name}].",
                ]);
            }

            if ($accepted > 0) {
                if (empty(trim((string) ($entry['lot_number'] ?? '')))) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.lot_number" => "Batch / Lot Number is required for accepted units of [{$reqItem->product_name}].",
                    ]);
                }
                if (empty($entry['expiry_date'])) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.expiry_date" => "Expiration Date is required for accepted units of [{$reqItem->product_name}].",
                    ]);
                }
                if ($entry['expiry_date'] <= $todayStr) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.expiry_date" => "Expired medicine cannot be accepted into usable pharmacy stock for [{$reqItem->product_name}]. Record expired units as Rejected instead.",
                    ]);
                }
            }

            $totalDelivered += $delivered;
            $preparedItems[] = [
                'order_request_item' => $reqItem,
                'delivered_quantity' => $delivered,
                'accepted_quantity'  => $accepted,
                'rejected_quantity'  => $rejected,
                'lot_number'         => ! empty($entry['lot_number']) ? trim($entry['lot_number']) : null,
                'expiry_date'        => $entry['expiry_date'] ?: null,
                'rejection_reason'   => ! empty($entry['rejection_reason']) ? trim($entry['rejection_reason']) : null,
            ];
        }

        if ($totalDelivered <= 0 || empty($preparedItems)) {
            throw ValidationException::withMessages([
                'items' => 'Please enter a delivered quantity greater than zero for at least one requested product.',
            ]);
        }

        $receiving = DB::transaction(function () use ($orderRequest, $validated, $user, $preparedItems) {
            $seq = PharmacySupplyReceiving::count() + 1;
            do {
                $rcvNo = 'RCV-' . date('Ym') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (PharmacySupplyReceiving::where('receiving_no', $rcvNo)->exists());

            $rcv = PharmacySupplyReceiving::create([
                'receiving_no'              => $rcvNo,
                'pharmacy_order_request_id' => $orderRequest->id,
                'supplying_department'      => $orderRequest->destination_subsystem,
                'delivery_reference'        => trim($validated['delivery_reference']),
                'received_date'             => $validated['received_date'],
                'received_by'               => $user->id,
                'status'                    => PharmacySupplyReceiving::STATUS_RECEIVING_IN_PROGRESS,
                'idempotency_key'           => ! empty($validated['idempotency_key']) ? trim($validated['idempotency_key']) : null,
                'remarks'                   => $validated['remarks'] ?? null,
            ]);

            foreach ($preparedItems as $pItem) {
                /** @var PharmacyOrderRequestItem $reqItem */
                $reqItem = $pItem['order_request_item'];
                PharmacySupplyReceivingItem::create([
                    'pharmacy_supply_receiving_id'   => $rcv->id,
                    'pharmacy_order_request_item_id' => $reqItem->id,
                    'pharmacy_product_id'            => $reqItem->pharmacy_product_id,
                    'medicine_code'                  => $reqItem->medicine_code,
                    'medication_name'                => $reqItem->product_name,
                    'unit'                           => $reqItem->unit ?: 'unit',
                    'requested_quantity'             => (int) $reqItem->quantity_requested,
                    'delivered_quantity'             => $pItem['delivered_quantity'],
                    'accepted_quantity'              => $pItem['accepted_quantity'],
                    'rejected_quantity'              => $pItem['rejected_quantity'],
                    'lot_number'                     => $pItem['lot_number'],
                    'expiry_date'                    => $pItem['expiry_date'],
                    'rejection_reason'               => $pItem['rejection_reason'],
                ]);
            }

            ActivityLog::create([
                'user_id'       => $user->id,
                'action'        => 'Supply Delivery Recorded (Awaiting Confirmation)',
                'module'        => 'Pharmacy - Supply Receiving',
                'description'   => "Recorded delivery [{$rcv->receiving_no}] (Ref: {$rcv->delivery_reference}) for Supply Request [{$orderRequest->order_reference}]. Stock pending confirmation.",
                'loggable_type' => PharmacySupplyReceiving::class,
                'loggable_id'   => $rcv->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $rcv;
        });

        if (filter_var($validated['confirm_now'] ?? false, FILTER_VALIDATE_BOOLEAN) && $user->hasPermission('pms.receiving.confirm')) {
            return $this->finalizeConfirmation($receiving, $user, $request->ip());
        }

        return redirect()
            ->route('pharmacy.supply-requests.receiving.show', $receiving)
            ->with('success', "Delivery [{$receiving->receiving_no}] saved as Receiving in Progress. Review quantities and click Confirm Receipt to post accepted stock.");
    }

    public function show(PharmacySupplyReceiving $receiving): View
    {
        $this->authorizeView();

        $receiving->load([
            'orderRequest.items',
            'items.inventoryBatch',
            'receivedByUser:id,name',
            'confirmedByUser:id,name',
        ]);

        return view('pharmacy.receiving.show', compact('receiving'));
    }

    /**
     * Confirm delivery receipt: atomically posts ONLY accepted, non-expired quantities to Pharmacy stock
     * using lockForUpdate() and idempotency protection so double-confirming never duplicates stock.
     */
    public function confirm(Request $request, PharmacySupplyReceiving $receiving): RedirectResponse
    {
        $user = $this->authorizeConfirm();

        return $this->finalizeConfirmation($receiving, $user, $request->ip());
    }

    protected function finalizeConfirmation(PharmacySupplyReceiving $receiving, User $user, ?string $ipAddress): RedirectResponse
    {
        $result = DB::transaction(function () use ($receiving, $user, $ipAddress) {
            /** @var PharmacySupplyReceiving $lockedRcv */
            $lockedRcv = PharmacySupplyReceiving::where('id', $receiving->id)->lockForUpdate()->firstOrFail();

            // Idempotency guard: never post stock twice
            if ($lockedRcv->isConfirmed()) {
                return ['already_confirmed' => true, 'receiving' => $lockedRcv, 'accepted_total' => 0, 'rejected_total' => 0];
            }

            /** @var PharmacyOrderRequest $lockedOrder */
            $lockedOrder = PharmacyOrderRequest::where('id', $lockedRcv->pharmacy_order_request_id)->lockForUpdate()->firstOrFail();
            $lockedRcv->load('items');
            $lockedOrder->load('items');

            $todayStr       = date('Y-m-d');
            $acceptedTotal  = 0;
            $rejectedTotal  = 0;
            $hasDiscrepancy = false;

            foreach ($lockedRcv->items as $rcvItem) {
                $accepted = (int) $rcvItem->accepted_quantity;
                $rejected = (int) $rcvItem->rejected_quantity;
                $rejectedTotal += $rejected;

                if ($rejected > 0) {
                    $hasDiscrepancy = true;
                }

                if ($accepted <= 0) {
                    continue; // Rejected/damaged/zero-accepted units NEVER enter usable pharmacy stock
                }

                // Re-verify expiry date before posting usable stock
                if (! $rcvItem->expiry_date || $rcvItem->expiry_date->format('Y-m-d') <= $todayStr) {
                    throw ValidationException::withMessages([
                        'expiry_date' => "Cannot confirm receipt: [{$rcvItem->medication_name}] has an invalid or expired date. Expired items cannot enter usable stock.",
                    ]);
                }

                // Resolve product row with lock
                $product = null;
                if ($rcvItem->pharmacy_product_id) {
                    $product = PharmacyProduct::where('id', $rcvItem->pharmacy_product_id)->lockForUpdate()->first();
                }
                if (! $product && $rcvItem->medicine_code) {
                    $product = PharmacyProduct::where('sku', $rcvItem->medicine_code)->lockForUpdate()->first();
                }
                if (! $product) {
                    $product = PharmacyProduct::where('medication_name', $rcvItem->medication_name)->lockForUpdate()->first();
                }

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => "Product [{$rcvItem->medication_name}] is not registered in the Pharmacy Product Catalog.",
                    ]);
                }

                $batches = PharmacyInventoryBatch::where('pharmacy_product_id', $product->id)
                    ->orderBy('expiry_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                $prevSellable = (int) $batches->filter(function (PharmacyInventoryBatch $b) use ($todayStr) {
                    if (in_array($b->batch_status, [PharmacyInventoryBatch::STATUS_QUARANTINED, PharmacyInventoryBatch::STATUS_EXPIRED], true)) {
                        return false;
                    }
                    return $b->expiry_date && $b->expiry_date->format('Y-m-d') > $todayStr && $b->quantity_on_hand > 0;
                })->sum('quantity_on_hand');

                // Match existing batch with same lot & expiry, else create a new batch
                $expStr = $rcvItem->expiry_date->format('Y-m-d');
                $lotNo  = trim((string) $rcvItem->lot_number) ?: ('LOT-RCV-' . date('Ymd'));

                $batch = $batches->first(function (PharmacyInventoryBatch $b) use ($lotNo, $expStr) {
                    return strcasecmp((string) $b->lot_number, $lotNo) === 0
                        && $b->expiry_date
                        && $b->expiry_date->format('Y-m-d') === $expStr;
                });

                if ($batch) {
                    $batch->update([
                        'quantity_received'     => (int) $batch->quantity_received + $accepted,
                        'quantity_on_hand'      => (int) $batch->quantity_on_hand + $accepted,
                        'supplier_reference'    => $lockedRcv->receiving_no,
                        'receiving_date'        => $lockedRcv->received_date->format('Y-m-d'),
                        'batch_status'          => PharmacyInventoryBatch::STATUS_ACTIVE,
                        'reconciliation_status' => PharmacyInventoryBatch::RECONCILIATION_VERIFIED,
                    ]);
                } else {
                    $batch = PharmacyInventoryBatch::create([
                        'pharmacy_product_id'   => $product->id,
                        'medicine_code'         => $product->sku,
                        'medication_name'       => $product->medication_name,
                        'lot_number'            => $lotNo,
                        'expiry_date'           => $expStr,
                        'quantity_received'     => $accepted,
                        'quantity_on_hand'      => $accepted,
                        'unit_cost'             => $product->acquisition_cost ?? 0.00,
                        'supplier_reference'    => $lockedRcv->receiving_no,
                        'receiving_date'        => $lockedRcv->received_date->format('Y-m-d'),
                        'batch_status'          => PharmacyInventoryBatch::STATUS_ACTIVE,
                        'reconciliation_status' => PharmacyInventoryBatch::RECONCILIATION_VERIFIED,
                    ]);
                }

                $newSellable = $prevSellable + $accepted;

                // Record traceable Receiving movement in `pharmacy_stock_movements`
                $movSeq = PharmacyStockMovement::count() + 1;
                do {
                    $movNo = 'MOV-' . date('Ym') . '-' . str_pad((string) $movSeq, 4, '0', STR_PAD_LEFT);
                    $movSeq++;
                } while (PharmacyStockMovement::where('movement_no', $movNo)->exists());

                PharmacyStockMovement::create([
                    'movement_no'         => $movNo,
                    'pharmacy_product_id' => $product->id,
                    'inventory_batch_id'  => $batch->id,
                    'medicine_code'       => $product->sku,
                    'medication_name'     => $product->medication_name,
                    'lot_number'          => $batch->lot_number,
                    'movement_type'       => PharmacyStockMovement::TYPE_RECEIVING,
                    'quantity'            => $accepted,
                    'previous_quantity'   => $prevSellable,
                    'new_quantity'        => $newSellable,
                    'reference_type'      => PharmacySupplyReceiving::class,
                    'reference_id'        => $lockedRcv->id,
                    'reference_no'        => $lockedRcv->receiving_no,
                    'performed_by'        => $user->id,
                    'movement_date'       => now(),
                    'reason'              => "Supply Delivery Received [{$lockedRcv->delivery_reference}] for Request [{$lockedOrder->order_reference}] from {$lockedRcv->supplying_department}.",
                ]);

                $rcvItem->update(['inventory_batch_id' => $batch->id]);

                // Update fulfilled quantity on the parent Supply Request line item
                if ($rcvItem->pharmacy_order_request_item_id) {
                    $orderItem = $lockedOrder->items->firstWhere('id', (int) $rcvItem->pharmacy_order_request_item_id);
                    if ($orderItem) {
                        $orderItem->update([
                            'quantity_fulfilled' => (int) $orderItem->quantity_fulfilled + $accepted,
                        ]);
                    }
                }

                $acceptedTotal += $accepted;
            }

            // Recompute parent Supply Request fulfillment state
            $lockedOrder->load('items');
            $allFulfilled = $lockedOrder->items->every(
                fn (PharmacyOrderRequestItem $it) => (int) $it->quantity_fulfilled >= (int) $it->quantity_requested
            );
            $anyFulfilled = $lockedOrder->items->contains(
                fn (PharmacyOrderRequestItem $it) => (int) $it->quantity_fulfilled > 0
            );

            if ($hasDiscrepancy) {
                $receivingStatus = PharmacySupplyReceiving::STATUS_COMPLETED_DISCREPANCY;
            } elseif ($allFulfilled) {
                $receivingStatus = PharmacySupplyReceiving::STATUS_FULLY_RECEIVED;
            } else {
                $receivingStatus = PharmacySupplyReceiving::STATUS_PARTIALLY_RECEIVED;
            }

            $lockedRcv->update([
                'status'       => $receivingStatus,
                'confirmed_by' => $user->id,
                'confirmed_at' => now(),
            ]);

            if ($allFulfilled) {
                $lockedOrder->update([
                    'status'               => PharmacyOrderRequest::STATUS_FULFILLED,
                    'fulfilled_by_name'    => $user->name,
                    'fulfilled_by_user_id' => $user->id,
                    'fulfilled_at'         => now(),
                    'fulfillment_notes'    => trim(($lockedOrder->fulfillment_notes ? $lockedOrder->fulfillment_notes . ' | ' : '') . "Fulfilled via {$lockedRcv->receiving_no}"),
                ]);
            } elseif ($anyFulfilled) {
                $lockedOrder->update([
                    'status'               => PharmacyOrderRequest::STATUS_PARTIALLY_FULFILLED,
                    'fulfilled_by_name'    => $user->name,
                    'fulfilled_by_user_id' => $user->id,
                    'fulfillment_notes'    => trim(($lockedOrder->fulfillment_notes ? $lockedOrder->fulfillment_notes . ' | ' : '') . "Partially received via {$lockedRcv->receiving_no}"),
                ]);
            }

            ActivityLog::create([
                'user_id'       => $user->id,
                'action'        => "Supply Delivery Confirmed ({$receivingStatus})",
                'module'        => 'Pharmacy - Supply Receiving',
                'description'   => "Confirmed delivery [{$lockedRcv->receiving_no}] for Request [{$lockedOrder->order_reference}]: {$acceptedTotal} unit(s) accepted into stock, {$rejectedTotal} unit(s) rejected.",
                'loggable_type' => PharmacySupplyReceiving::class,
                'loggable_id'   => $lockedRcv->id,
                'ip_address'    => $ipAddress,
                'logged_at'     => now(),
            ]);

            return [
                'already_confirmed' => false,
                'receiving'         => $lockedRcv,
                'accepted_total'    => $acceptedTotal,
                'rejected_total'    => $rejectedTotal,
            ];
        });

        if ($result['already_confirmed']) {
            return redirect()
                ->route('pharmacy.supply-requests.receiving.show', $result['receiving'])
                ->with('success', "Delivery [{$result['receiving']->receiving_no}] was already confirmed; stock was not incremented again.");
        }

        return redirect()
            ->route('pharmacy.supply-requests.receiving.show', $result['receiving'])
            ->with('success', "Delivery [{$result['receiving']->receiving_no}] confirmed ({$result['receiving']->status}). {$result['accepted_total']} accepted unit(s) posted to Pharmacy inventory; {$result['rejected_total']} rejected unit(s) excluded from usable stock.");
    }
}
