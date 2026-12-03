<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PharmacyInventoryBatch;
use App\Models\PharmacyProduct;
use App\Models\PharmacyStockAdjustment;
use App\Models\PharmacyStockMovement;
use App\Models\User;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockAdjustmentController extends Controller
{
    public function __construct(
        protected MedicationStockProviderInterface $stockProvider
    ) {}

    protected function authorizeView(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || ! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin'])
            || (
                ! $user->hasPermission('pms.stock.view')
                && ! $user->hasPermission('pms.inventory.view')
                && ! $user->hasPermission('pms.adjustments.create')
                && ! $user->hasPermission('pms.adjustments.approve')
            ),
            403,
            'Unauthorized access to Pharmacy Stock Adjustments.'
        );

        return $user;
    }

    protected function authorizeCreate(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || $user->hasRole('super_admin')
            || ! $user->hasAnyRole(['pharmacist', 'admin'])
            || ! $user->hasPermission('pms.adjustments.create'),
            403,
            'You do not have permission (pms.adjustments.create) to create stock adjustments.'
        );

        return $user;
    }

    protected function authorizeApprove(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || ! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin'])
            || ! $user->hasPermission('pms.adjustments.approve'),
            403,
            'You do not have permission (pms.adjustments.approve) to approve or reject stock adjustments.'
        );

        return $user;
    }

    public function index(Request $request): View
    {
        $this->authorizeView();

        $query = PharmacyStockAdjustment::with([
            'adjustedBy:id,name',
            'approvedByUser:id,name',
            'reviewedByUser:id,name',
            'product:id,sku,medication_name,unit',
        ])->whereNotIn('adjustment_type', ['POS Dispensing / Sale', 'Clinical Dispensing', 'Inpatient Dispensing / Charge']);

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('adjustment_no', 'like', "%{$search}%")
                  ->orWhere('medication_name', 'like', "%{$search}%")
                  ->orWhere('medicine_code', 'like', "%{$search}%")
                  ->orWhere('lot_number', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%");
            });
        }

        if ($status = trim((string) $request->input('status', ''))) {
            $query->where('status', $status);
        }

        if ($type = trim((string) $request->input('adjustment_type', ''))) {
            $query->where('adjustment_type', $type);
        }

        $adjustments = $query->orderByDesc('adjusted_at')->orderByDesc('id')->paginate(10)->withQueryString();

        $baseQuery = PharmacyStockAdjustment::whereNotIn('adjustment_type', ['POS Dispensing / Sale', 'Clinical Dispensing', 'Inpatient Dispensing / Charge']);
        $stats = [
            'total'            => (clone $baseQuery)->count(),
            'pending_approval' => (clone $baseQuery)->where('status', PharmacyStockAdjustment::STATUS_PENDING_APPROVAL)->count(),
            'completed'        => (clone $baseQuery)->whereIn('status', [PharmacyStockAdjustment::STATUS_APPROVED, PharmacyStockAdjustment::STATUS_COMPLETED])->count(),
            'rejected'         => (clone $baseQuery)->where('status', PharmacyStockAdjustment::STATUS_REJECTED)->count(),
        ];

        $products = PharmacyProduct::with(['inventoryBatches' => fn ($q) => $q->orderBy('expiry_date', 'asc')])
            ->orderBy('medication_name')
            ->get();

        $allMedicines   = collect($this->stockProvider->getAllMedicationStock());
        $workflowTypes  = PharmacyStockAdjustment::WORKFLOW_TYPES;
        $statuses       = PharmacyStockAdjustment::STATUSES;

        return view('pharmacy.inventory.adjustments', compact(
            'adjustments',
            'stats',
            'products',
            'allMedicines',
            'workflowTypes',
            'statuses'
        ));
    }

    /**
     * Create a Stock Adjustment request (Pending Approval).
     * Requires mandatory reason, prevents negative stock projections, and does NOT mutate stock until approved.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $this->authorizeCreate();

        $validated = $request->validate([
            'pharmacy_product_id'     => ['nullable', 'integer', 'exists:pharmacy_products,id'],
            'medication_name'         => ['nullable', 'string', 'max:255'],
            'medicine_code'           => ['nullable', 'string', 'max:64'],
            'inventory_batch_id'      => ['nullable', 'integer', 'exists:pharmacy_inventory_batches,id'],
            'adjustment_type'         => ['required', 'string', Rule::in(PharmacyStockAdjustment::WORKFLOW_TYPES)],
            'quantity'                => ['nullable', 'integer', 'min:1', 'max:100000'],
            'quantity_delta'          => ['nullable', 'integer', 'min:-100000', 'max:100000'],
            'lot_number'              => ['nullable', 'string', 'max:100'],
            'expiry_date'             => ['nullable', 'date'],
            'reason'                  => ['required', 'string', 'min:5', 'max:1000'],
            'supporting_document_ref' => ['nullable', 'string', 'max:180'],
        ], [
            'reason.required' => 'A mandatory reason is required for all stock adjustments.',
            'reason.min'      => 'Please provide a clear adjustment reason (at least 5 characters).',
        ]);

        // Resolve product
        $product = null;
        if (! empty($validated['pharmacy_product_id'])) {
            $product = PharmacyProduct::find($validated['pharmacy_product_id']);
        }
        if (! $product && ! empty($validated['medicine_code'])) {
            $product = PharmacyProduct::where('sku', $validated['medicine_code'])->first();
        }
        if (! $product && ! empty($validated['medication_name'])) {
            $product = PharmacyProduct::where('medication_name', $validated['medication_name'])->first();
        }

        if (! $product) {
            throw ValidationException::withMessages([
                'pharmacy_product_id' => 'Please select a valid registered pharmacy product.',
            ]);
        }

        $type = $validated['adjustment_type'];

        // Determine signed delta from adjustment_type and quantity / quantity_delta
        if (isset($validated['quantity']) && $validated['quantity'] !== null) {
            $absQty = abs((int) $validated['quantity']);
            $delta  = match ($type) {
                PharmacyStockAdjustment::TYPE_INCREASE => $absQty,
                PharmacyStockAdjustment::TYPE_DECREASE,
                PharmacyStockAdjustment::TYPE_EXPIRED_WRITE_OFF,
                PharmacyStockAdjustment::TYPE_DAMAGED_WRITE_OFF => -$absQty,
                default => isset($validated['quantity_delta']) && (int) $validated['quantity_delta'] !== 0
                    ? (int) $validated['quantity_delta']
                    : $absQty,
            };
        } else {
            $delta = (int) ($validated['quantity_delta'] ?? 0);
            if ($type === PharmacyStockAdjustment::TYPE_INCREASE && $delta < 0) {
                $delta = abs($delta);
            } elseif (in_array($type, [
                PharmacyStockAdjustment::TYPE_DECREASE,
                PharmacyStockAdjustment::TYPE_EXPIRED_WRITE_OFF,
                PharmacyStockAdjustment::TYPE_DAMAGED_WRITE_OFF,
            ], true) && $delta > 0) {
                $delta = -$delta;
            }
        }

        if ($delta === 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Adjustment quantity cannot be zero.',
            ]);
        }

        // Check current stock to prevent negative stock projections
        $todayStr = date('Y-m-d');
        $batch    = ! empty($validated['inventory_batch_id'])
            ? PharmacyInventoryBatch::where('pharmacy_product_id', $product->id)->find($validated['inventory_batch_id'])
            : null;

        if ($batch && $type === PharmacyStockAdjustment::TYPE_EXPIRED_WRITE_OFF) {
            $currentQty = (int) $batch->quantity_on_hand;
        } else {
            $currentQty = (int) PharmacyInventoryBatch::where('pharmacy_product_id', $product->id)
                ->whereNotIn('batch_status', [PharmacyInventoryBatch::STATUS_QUARANTINED, PharmacyInventoryBatch::STATUS_EXPIRED])
                ->whereDate('expiry_date', '>', $todayStr)
                ->sum('quantity_on_hand');
        }

        if ($delta < 0 && ($currentQty + $delta) < 0) {
            throw ValidationException::withMessages([
                'quantity' => "Negative stock is not allowed. Available stock for [{$product->medication_name}] is {$currentQty}, cannot deduct " . abs($delta) . ".",
            ]);
        }

        // Increase requires a future expiry date if creating/restocking a batch
        if ($delta > 0 && ! empty($validated['expiry_date']) && $validated['expiry_date'] <= $todayStr) {
            throw ValidationException::withMessages([
                'expiry_date' => 'Cannot add expired stock. Expiration date must be in the future.',
            ]);
        }

        $adjustment = DB::transaction(function () use ($product, $batch, $type, $delta, $currentQty, $validated, $user) {
            $seq = PharmacyStockAdjustment::count() + 1;
            do {
                $adjNo = 'ADJ-' . date('Ym') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (PharmacyStockAdjustment::where('adjustment_no', $adjNo)->exists());

            $adj = PharmacyStockAdjustment::create([
                'adjustment_no'           => $adjNo,
                'pharmacy_product_id'     => $product->id,
                'inventory_batch_id'      => $batch?->id,
                'medicine_code'           => $product->sku,
                'medication_name'         => $product->medication_name,
                'lot_number'              => ! empty($validated['lot_number']) ? $validated['lot_number'] : ($batch?->lot_number ?: 'AUTO-FEFO'),
                'expiry_date'             => ! empty($validated['expiry_date']) ? $validated['expiry_date'] : ($batch?->expiry_date?->format('Y-m-d')),
                'adjustment_type'         => $type,
                'quantity_delta'          => $delta,
                'previous_quantity'       => $currentQty,
                'new_quantity'            => $currentQty + $delta,
                'reason'                  => trim($validated['reason']),
                'status'                  => PharmacyStockAdjustment::STATUS_PENDING_APPROVAL,
                'supporting_document_ref' => $validated['supporting_document_ref'] ?? null,
                'adjusted_by'             => $user->id,
                'adjusted_at'             => now(),
            ]);

            ActivityLog::create([
                'user_id'       => $user->id,
                'action'        => 'Stock Adjustment Requested',
                'module'        => 'Pharmacy - Stock Adjustments',
                'description'   => "Submitted stock adjustment [{$adj->adjustment_no}] ({$type}, {$delta}) for [{$product->sku}] {$product->medication_name} (Pending Approval).",
                'loggable_type' => PharmacyStockAdjustment::class,
                'loggable_id'   => $adj->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $adj;
        });

        return redirect()
            ->route('pharmacy.inventory.adjustments')
            ->with('success', "Stock Adjustment [{$adjustment->adjustment_no}] submitted for supervisor approval. Live stock remains unchanged until approved.");
    }

    /**
     * Approve a Pending Approval stock adjustment and atomically apply it to inventory batches + movement ledger.
     */
    public function approve(Request $request, PharmacyStockAdjustment $adjustment): RedirectResponse
    {
        $user = $this->authorizeApprove();

        if ($adjustment->status !== PharmacyStockAdjustment::STATUS_PENDING_APPROVAL) {
            return back()->with('error', "Stock Adjustment [{$adjustment->adjustment_no}] is already [{$adjustment->status}].");
        }

        if ((int) $adjustment->adjusted_by === (int) $user->id && ! $user->isSuperAdmin()) {
            abort(403, 'Separation of Duties Violation: You cannot approve a stock adjustment that you submitted yourself.');
        }

        DB::transaction(function () use ($adjustment, $user) {
            $lockedAdj = PharmacyStockAdjustment::where('id', $adjustment->id)->lockForUpdate()->firstOrFail();

            if ($lockedAdj->status !== PharmacyStockAdjustment::STATUS_PENDING_APPROVAL) {
                return;
            }

            $product = $lockedAdj->pharmacy_product_id
                ? PharmacyProduct::where('id', $lockedAdj->pharmacy_product_id)->lockForUpdate()->first()
                : PharmacyProduct::where('sku', $lockedAdj->medicine_code)->orWhere('medication_name', $lockedAdj->medication_name)->lockForUpdate()->first();

            if (! $product) {
                throw ValidationException::withMessages([
                    'adjustment' => 'Associated pharmacy product could not be found.',
                ]);
            }

            $todayStr = date('Y-m-d');
            $delta    = (int) $lockedAdj->quantity_delta;

            $batches = PharmacyInventoryBatch::where('pharmacy_product_id', $product->id)
                ->orderBy('expiry_date', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            $sellableBatches = $batches->filter(function (PharmacyInventoryBatch $b) use ($todayStr) {
                if (in_array($b->batch_status, [PharmacyInventoryBatch::STATUS_QUARANTINED, PharmacyInventoryBatch::STATUS_EXPIRED], true)) {
                    return false;
                }
                return $b->expiry_date && $b->expiry_date->format('Y-m-d') > $todayStr && $b->quantity_on_hand > 0;
            })->values();

            $targetBatch = $lockedAdj->inventory_batch_id
                ? $batches->firstWhere('id', (int) $lockedAdj->inventory_batch_id)
                : null;

            $prevTotal = (int) $sellableBatches->sum('quantity_on_hand');

            if ($delta > 0) {
                $resolvedLot = ($lockedAdj->lot_number && $lockedAdj->lot_number !== 'AUTO-FEFO')
                    ? $lockedAdj->lot_number
                    : ($sellableBatches->first()?->lot_number ?: ('LOT-ADJ-' . date('Ymd')));
                $resolvedExp = $lockedAdj->expiry_date?->format('Y-m-d')
                    ?: ($sellableBatches->first()?->expiry_date?->format('Y-m-d') ?: date('Y-m-d', strtotime('+1 year')));

                if ($resolvedExp <= $todayStr) {
                    throw ValidationException::withMessages([
                        'expiry_date' => 'Cannot approve an increase with an expired batch date.',
                    ]);
                }

                if (! $targetBatch && $lockedAdj->lot_number && $lockedAdj->lot_number !== 'AUTO-FEFO') {
                    $targetBatch = $batches->firstWhere('lot_number', $lockedAdj->lot_number);
                }
                if (! $targetBatch) {
                    $targetBatch = $sellableBatches->first();
                }

                if ($targetBatch) {
                    $targetBatch->update([
                        'quantity_received'     => (int) $targetBatch->quantity_received + $delta,
                        'quantity_on_hand'      => (int) $targetBatch->quantity_on_hand + $delta,
                        'batch_status'          => PharmacyInventoryBatch::STATUS_ACTIVE,
                        'reconciliation_status' => PharmacyInventoryBatch::RECONCILIATION_VERIFIED,
                    ]);
                } else {
                    $targetBatch = PharmacyInventoryBatch::create([
                        'pharmacy_product_id'   => $product->id,
                        'medicine_code'         => $product->sku,
                        'medication_name'       => $product->medication_name,
                        'lot_number'            => $resolvedLot,
                        'expiry_date'           => $resolvedExp,
                        'quantity_received'     => $delta,
                        'quantity_on_hand'      => $delta,
                        'unit_cost'             => $product->acquisition_cost ?? 0.00,
                        'supplier_reference'    => "Adjustment {$lockedAdj->adjustment_no}",
                        'receiving_date'        => $todayStr,
                        'batch_status'          => PharmacyInventoryBatch::STATUS_ACTIVE,
                        'reconciliation_status' => PharmacyInventoryBatch::RECONCILIATION_VERIFIED,
                    ]);
                }
                $newTotal = $prevTotal + $delta;
            } else {
                $absDeduct = abs($delta);

                if ($targetBatch && $lockedAdj->adjustment_type === PharmacyStockAdjustment::TYPE_EXPIRED_WRITE_OFF) {
                    $batchBefore = (int) $targetBatch->quantity_on_hand;
                    if ($absDeduct > $batchBefore) {
                        throw ValidationException::withMessages([
                            'quantity_delta' => "Cannot write off {$absDeduct} units from batch [{$targetBatch->lot_number}]; only {$batchBefore} on hand.",
                        ]);
                    }
                    $batchAfter = $batchBefore - $absDeduct;
                    $targetBatch->update([
                        'quantity_on_hand' => $batchAfter,
                        'batch_status'     => PharmacyInventoryBatch::STATUS_EXPIRED,
                    ]);
                    $wasSellable = $targetBatch->expiry_date && $targetBatch->expiry_date->format('Y-m-d') > $todayStr;
                    $newTotal    = $wasSellable ? max(0, $prevTotal - $absDeduct) : $prevTotal;
                } else {
                    if ($absDeduct > $prevTotal) {
                        throw ValidationException::withMessages([
                            'quantity_delta' => "Approval blocked: Cannot deduct {$absDeduct} units from [{$product->medication_name}]; only {$prevTotal} sellable units available.",
                        ]);
                    }

                    $rem = $absDeduct;
                    $deductPool = $targetBatch ? collect([$targetBatch])->concat($sellableBatches->where('id', '!=', $targetBatch->id)) : $sellableBatches;

                    foreach ($deductPool as $b) {
                        if ($rem <= 0) {
                            break;
                        }
                        $take  = min($rem, (int) $b->quantity_on_hand);
                        if ($take <= 0) {
                            continue;
                        }
                        $after = (int) $b->quantity_on_hand - $take;
                        $nextStatus = $after === 0
                            ? ($lockedAdj->adjustment_type === PharmacyStockAdjustment::TYPE_DAMAGED_WRITE_OFF
                                ? PharmacyInventoryBatch::STATUS_QUARANTINED
                                : PharmacyInventoryBatch::STATUS_DEPLETED)
                            : $b->batch_status;

                        $b->update([
                            'quantity_on_hand' => $after,
                            'batch_status'     => $nextStatus,
                        ]);
                        $targetBatch = $b;
                        $rem -= $take;
                    }
                    $newTotal = $prevTotal - $absDeduct;
                }
            }

            $lockedAdj->update([
                'pharmacy_product_id' => $product->id,
                'inventory_batch_id'  => $targetBatch?->id,
                'lot_number'          => $targetBatch?->lot_number ?: $lockedAdj->lot_number,
                'expiry_date'         => $targetBatch?->expiry_date?->format('Y-m-d') ?: $lockedAdj->expiry_date,
                'previous_quantity'   => $prevTotal,
                'new_quantity'        => $newTotal,
                'status'              => PharmacyStockAdjustment::STATUS_COMPLETED,
                'reviewed_by'         => $user->id,
                'reviewed_at'         => now(),
                'approved_by'         => $user->id,
                'approved_at'         => now(),
            ]);

            $movSeq = PharmacyStockMovement::count() + 1;
            do {
                $movNo = 'MOV-' . date('Ym') . '-' . str_pad((string) $movSeq, 4, '0', STR_PAD_LEFT);
                $movSeq++;
            } while (PharmacyStockMovement::where('movement_no', $movNo)->exists());

            $movType = $lockedAdj->adjustment_type === PharmacyStockAdjustment::TYPE_INVENTORY_CORRECTION
                ? PharmacyStockMovement::TYPE_CORRECTION
                : PharmacyStockMovement::TYPE_ADJUSTMENT;

            PharmacyStockMovement::create([
                'movement_no'         => $movNo,
                'pharmacy_product_id' => $product->id,
                'inventory_batch_id'  => $targetBatch?->id,
                'medicine_code'       => $product->sku,
                'medication_name'     => $product->medication_name,
                'lot_number'          => $targetBatch?->lot_number ?: $lockedAdj->lot_number,
                'movement_type'       => $movType,
                'quantity'            => $delta,
                'previous_quantity'   => $prevTotal,
                'new_quantity'        => $newTotal,
                'reference_type'      => PharmacyStockAdjustment::class,
                'reference_id'        => $lockedAdj->id,
                'reference_no'        => $lockedAdj->adjustment_no,
                'performed_by'        => $user->id,
                'movement_date'       => now(),
                'reason'              => "[{$lockedAdj->adjustment_type}] {$lockedAdj->reason}",
            ]);

            ActivityLog::create([
                'user_id'       => $user->id,
                'action'        => 'Stock Adjustment Approved & Applied',
                'module'        => 'Pharmacy - Stock Adjustments',
                'description'   => "Approved and applied stock adjustment [{$lockedAdj->adjustment_no}] ({$lockedAdj->adjustment_type}, {$delta}) for [{$product->sku}] {$product->medication_name}. Balance: {$prevTotal} -> {$newTotal}.",
                'loggable_type' => PharmacyStockAdjustment::class,
                'loggable_id'   => $lockedAdj->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);
        });

        return redirect()
            ->route('pharmacy.inventory.adjustments')
            ->with('success', "Stock Adjustment [{$adjustment->adjustment_no}] approved and applied to inventory with movement ledger entry.");
    }

    /**
     * Reject a Pending Approval stock adjustment without modifying stock.
     */
    public function reject(Request $request, PharmacyStockAdjustment $adjustment): RedirectResponse
    {
        $user = $this->authorizeApprove();

        if ($adjustment->status !== PharmacyStockAdjustment::STATUS_PENDING_APPROVAL) {
            return back()->with('error', "Stock Adjustment [{$adjustment->adjustment_no}] is already [{$adjustment->status}].");
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $adjustment->update([
            'status'           => PharmacyStockAdjustment::STATUS_REJECTED,
            'reviewed_by'      => $user->id,
            'reviewed_at'      => now(),
            'rejection_reason' => trim($validated['rejection_reason']),
        ]);

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Stock Adjustment Rejected',
            'module'        => 'Pharmacy - Stock Adjustments',
            'description'   => "Rejected stock adjustment [{$adjustment->adjustment_no}]: {$validated['rejection_reason']}",
            'loggable_type' => PharmacyStockAdjustment::class,
            'loggable_id'   => $adjustment->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()
            ->route('pharmacy.inventory.adjustments')
            ->with('success', "Stock Adjustment [{$adjustment->adjustment_no}] rejected. Inventory stock was not modified.");
    }
}
