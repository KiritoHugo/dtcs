<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PharmacyInventoryBatch;
use App\Models\PharmacyInventoryCount;
use App\Models\PharmacyInventoryCountItem;
use App\Models\PharmacyProduct;
use App\Models\PharmacyStockAdjustment;
use App\Models\PharmacyStockMovement;
use App\Models\User;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryCountController extends Controller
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
                && ! $user->hasPermission('pms.counts.perform')
                && ! $user->hasPermission('pms.counts.review')
            ),
            403,
            'Unauthorized access to Pharmacy Inventory Counts.'
        );

        return $user;
    }

    protected function authorizePerform(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || ! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin'])
            || ! $user->hasPermission('pms.counts.perform'),
            403,
            'You do not have permission (pms.counts.perform) to create or enter physical inventory counts.'
        );

        return $user;
    }

    protected function authorizeReview(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || ! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin'])
            || ! $user->hasPermission('pms.counts.review'),
            403,
            'You do not have permission (pms.counts.review) to review or approve inventory counts.'
        );

        return $user;
    }

    public function index(Request $request): View
    {
        $this->authorizeView();

        $query = PharmacyInventoryCount::with(['items', 'countedByUser:id,name', 'approvedByUser:id,name']);

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('count_no', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('category_scope', 'like', "%{$search}%")
                  ->orWhere('remarks', 'like', "%{$search}%");
            });
        }

        if ($status = trim((string) $request->input('status', ''))) {
            $query->where('status', $status);
        }

        $counts = $query->orderByDesc('count_date')->orderByDesc('id')->paginate(10)->withQueryString();

        $stats = [
            'total'       => PharmacyInventoryCount::count(),
            'in_progress' => PharmacyInventoryCount::whereIn('status', [
                PharmacyInventoryCount::STATUS_DRAFT,
                PharmacyInventoryCount::STATUS_IN_PROGRESS,
            ])->count(),
            'pending_review' => PharmacyInventoryCount::whereIn('status', [
                PharmacyInventoryCount::STATUS_SUBMITTED,
                PharmacyInventoryCount::STATUS_UNDER_REVIEW,
            ])->count(),
            'completed' => PharmacyInventoryCount::whereIn('status', [
                PharmacyInventoryCount::STATUS_APPROVED,
                PharmacyInventoryCount::STATUS_COMPLETED,
            ])->count(),
        ];

        $categories = PharmacyProduct::select('category')->distinct()->orderBy('category')->pluck('category')->filter()->values();
        $statuses   = PharmacyInventoryCount::STATUSES;

        return view('pharmacy.inventory.counts', compact('counts', 'stats', 'categories', 'statuses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->authorizePerform();

        $validated = $request->validate([
            'title'          => ['required', 'string', 'min:3', 'max:180'],
            'category_scope' => ['nullable', 'string', 'max:100'],
            'count_date'     => ['required', 'date'],
            'remarks'        => ['nullable', 'string', 'max:1000'],
            'product_ids'    => ['nullable', 'array'],
            'product_ids.*'  => ['integer'],
        ]);

        $categoryScope = trim((string) ($validated['category_scope'] ?? ''));
        $stockList     = collect($this->stockProvider->getAllMedicationStock());

        if ($categoryScope !== '' && strcasecmp($categoryScope, 'All Categories') !== 0) {
            $stockList = $stockList->filter(fn ($s) => strcasecmp((string) $s->category, $categoryScope) === 0)->values();
        }

        if (! empty($validated['product_ids'])) {
            $allowedIds = array_map('intval', $validated['product_ids']);
            $stockList  = $stockList->filter(fn ($s) => $s->productId && in_array((int) $s->productId, $allowedIds, true))->values();
        }

        if ($stockList->isEmpty()) {
            throw ValidationException::withMessages([
                'category_scope' => 'No active products found for the selected inventory count scope.',
            ]);
        }

        $count = DB::transaction(function () use ($validated, $user, $categoryScope, $stockList) {
            $seq = PharmacyInventoryCount::count() + 1;
            do {
                $countNo = 'CNT-' . date('Ym') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (PharmacyInventoryCount::where('count_no', $countNo)->exists());

            $record = PharmacyInventoryCount::create([
                'count_no'       => $countNo,
                'title'          => trim($validated['title']),
                'category_scope' => $categoryScope !== '' ? $categoryScope : 'All Categories',
                'count_date'     => $validated['count_date'],
                'status'         => PharmacyInventoryCount::STATUS_IN_PROGRESS,
                'counted_by'     => $user->id,
                'counted_at'     => now(),
                'remarks'        => $validated['remarks'] ?? null,
            ]);

            foreach ($stockList as $stock) {
                PharmacyInventoryCountItem::create([
                    'pharmacy_inventory_count_id' => $record->id,
                    'pharmacy_product_id'         => $stock->productId,
                    'medicine_code'               => $stock->code,
                    'medication_name'             => $stock->medicationName,
                    'lot_number'                  => $stock->lotNumber ?: 'N/A',
                    'unit'                        => $stock->unit ?: 'unit',
                    'system_quantity'             => max(0, (int) $stock->availableQuantity),
                    'physical_quantity'           => null,
                    'variance'                    => null,
                ]);
            }

            ActivityLog::create([
                'user_id'       => $user->id,
                'action'        => 'Pharmacy Inventory Count Created',
                'module'        => 'Pharmacy - Inventory Counts',
                'description'   => "Created inventory count [{$record->count_no}] ({$record->title}) covering {$stockList->count()} product(s).",
                'loggable_type' => PharmacyInventoryCount::class,
                'loggable_id'   => $record->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $record;
        });

        return redirect()
            ->route('pharmacy.inventory.counts.show', $count)
            ->with('success', "Inventory Count [{$count->count_no}] created. Enter physical quantities for each item to calculate variance.");
    }

    public function show(PharmacyInventoryCount $count): View
    {
        $this->authorizeView();

        $count->load([
            'items.stockAdjustment',
            'countedByUser:id,name',
            'submittedByUser:id,name',
            'reviewedByUser:id,name',
            'approvedByUser:id,name',
        ]);

        return view('pharmacy.inventory.count-show', compact('count'));
    }

    /**
     * Save physical quantities and compute Variance = Physical Quantity - System Quantity.
     * Saving physical quantities NEVER directly mutates live inventory batches.
     */
    public function saveEntries(Request $request, PharmacyInventoryCount $count): RedirectResponse
    {
        $user = $this->authorizePerform();

        if (! in_array($count->status, [PharmacyInventoryCount::STATUS_DRAFT, PharmacyInventoryCount::STATUS_IN_PROGRESS], true)) {
            return back()->with('error', "Inventory Count [{$count->count_no}] is [{$count->status}] and can no longer be edited.");
        }

        $validated = $request->validate([
            'items'                     => ['required', 'array', 'min:1'],
            'items.*.physical_quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'items.*.remarks'           => ['nullable', 'string', 'max:500'],
            'remarks'                   => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($count, $validated, $user) {
            foreach ($validated['items'] as $itemId => $entry) {
                $item = PharmacyInventoryCountItem::where('pharmacy_inventory_count_id', $count->id)
                    ->where('id', (int) $itemId)
                    ->first();
                if (! $item) {
                    continue;
                }

                $phys = isset($entry['physical_quantity']) && $entry['physical_quantity'] !== '' && $entry['physical_quantity'] !== null
                    ? (int) $entry['physical_quantity']
                    : null;

                $variance = $phys !== null ? ($phys - (int) $item->system_quantity) : null;

                $item->update([
                    'physical_quantity' => $phys,
                    'variance'          => $variance,
                    'remarks'           => $entry['remarks'] ?? $item->remarks,
                ]);
            }

            $count->update([
                'status'     => PharmacyInventoryCount::STATUS_IN_PROGRESS,
                'counted_by' => $count->counted_by ?: $user->id,
                'counted_at' => now(),
                'remarks'    => array_key_exists('remarks', $validated) ? $validated['remarks'] : $count->remarks,
            ]);
        });

        return redirect()
            ->route('pharmacy.inventory.counts.show', $count)
            ->with('success', "Physical count entries saved for [{$count->count_no}]. Live stock remains unchanged until review and approval.");
    }

    /**
     * Submit a completed physical count for supervisor review.
     */
    public function submit(Request $request, PharmacyInventoryCount $count): RedirectResponse
    {
        $user = $this->authorizePerform();

        if (! in_array($count->status, [PharmacyInventoryCount::STATUS_DRAFT, PharmacyInventoryCount::STATUS_IN_PROGRESS], true)) {
            return back()->with('error', "Inventory Count [{$count->count_no}] is already [{$count->status}].");
        }

        $uncounted = $count->items()->whereNull('physical_quantity')->count();
        if ($uncounted > 0) {
            throw ValidationException::withMessages([
                'items' => "All items must have a physical quantity recorded before submission ({$uncounted} item(s) still uncounted).",
            ]);
        }

        $count->update([
            'status'       => PharmacyInventoryCount::STATUS_SUBMITTED,
            'submitted_by' => $user->id,
            'submitted_at' => now(),
        ]);

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Pharmacy Inventory Count Submitted',
            'module'        => 'Pharmacy - Inventory Counts',
            'description'   => "Submitted inventory count [{$count->count_no}] for supervisor review.",
            'loggable_type' => PharmacyInventoryCount::class,
            'loggable_id'   => $count->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()
            ->route('pharmacy.inventory.counts.show', $count)
            ->with('success', "Inventory Count [{$count->count_no}] submitted for review.");
    }

    /**
     * Mark submitted count as Under Review.
     */
    public function startReview(Request $request, PharmacyInventoryCount $count): RedirectResponse
    {
        $user = $this->authorizeReview();

        if ($count->status !== PharmacyInventoryCount::STATUS_SUBMITTED) {
            return back()->with('error', "Only Submitted inventory counts can be moved to Under Review.");
        }

        $count->update([
            'status'      => PharmacyInventoryCount::STATUS_UNDER_REVIEW,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        return redirect()
            ->route('pharmacy.inventory.counts.show', $count)
            ->with('success', "Inventory Count [{$count->count_no}] is now Under Review.");
    }

    /**
     * Approve an inventory count and generate auditable stock adjustments + movements for all non-zero variances.
     * NEVER silently overwrites stock without creating adjustment and movement records.
     */
    public function approve(Request $request, PharmacyInventoryCount $count): RedirectResponse
    {
        $user = $this->authorizeReview();

        if (! in_array($count->status, [PharmacyInventoryCount::STATUS_SUBMITTED, PharmacyInventoryCount::STATUS_UNDER_REVIEW], true)) {
            throw ValidationException::withMessages([
                'status' => "Inventory Count [{$count->count_no}] must be Submitted or Under Review before approval.",
            ]);
        }

        if ((int) $count->counted_by === (int) $user->id && ! $user->isSuperAdmin()) {
            abort(403, 'Separation of Duties Violation: You cannot approve an inventory count that you performed yourself.');
        }

        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $adjustmentsCreated = DB::transaction(function () use ($count, $user, $validated) {
            $lockedCount = PharmacyInventoryCount::where('id', $count->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedCount->status, [PharmacyInventoryCount::STATUS_APPROVED, PharmacyInventoryCount::STATUS_COMPLETED], true)) {
                return 0;
            }

            $lockedCount->load('items');
            $createdCount = 0;
            $todayStr     = date('Y-m-d');

            foreach ($lockedCount->items as $item) {
                if ($item->physical_quantity === null) {
                    throw ValidationException::withMessages([
                        'items' => "Item [{$item->medication_name}] has no physical quantity recorded.",
                    ]);
                }

                $variance = (int) $item->physical_quantity - (int) $item->system_quantity;
                if ($variance === 0) {
                    continue;
                }

                $product = null;
                if ($item->pharmacy_product_id) {
                    $product = PharmacyProduct::where('id', $item->pharmacy_product_id)->lockForUpdate()->first();
                }
                if (! $product && $item->medicine_code) {
                    $product = PharmacyProduct::where('sku', $item->medicine_code)->lockForUpdate()->first();
                }
                if (! $product) {
                    $product = PharmacyProduct::where('medication_name', $item->medication_name)->lockForUpdate()->first();
                }

                if (! $product) {
                    continue;
                }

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

                $liveQty = (int) $sellableBatches->sum('quantity_on_hand');

                if ($variance < 0 && abs($variance) > $liveQty) {
                    throw ValidationException::withMessages([
                        'items' => "Cannot apply negative variance ({$variance}) for [{$product->medication_name}]: current sellable stock is {$liveQty}. Stock cannot become negative.",
                    ]);
                }

                $targetBatch = null;
                if ($variance > 0) {
                    $targetBatch = $sellableBatches->first() ?? $batches->first();
                    if ($targetBatch) {
                        $targetBatch->update([
                            'quantity_received'     => (int) $targetBatch->quantity_received + $variance,
                            'quantity_on_hand'      => (int) $targetBatch->quantity_on_hand + $variance,
                            'batch_status'          => PharmacyInventoryBatch::STATUS_ACTIVE,
                            'reconciliation_status' => PharmacyInventoryBatch::RECONCILIATION_VERIFIED,
                        ]);
                    } else {
                        $targetBatch = PharmacyInventoryBatch::create([
                            'pharmacy_product_id'   => $product->id,
                            'medicine_code'         => $product->sku,
                            'medication_name'       => $product->medication_name,
                            'lot_number'            => $item->lot_number && $item->lot_number !== 'N/A' ? $item->lot_number : ('LOT-CNT-' . date('Ymd')),
                            'expiry_date'           => date('Y-m-d', strtotime('+1 year')),
                            'quantity_received'     => $variance,
                            'quantity_on_hand'      => $variance,
                            'unit_cost'             => $product->acquisition_cost ?? 0.00,
                            'supplier_reference'    => "Inventory Count {$lockedCount->count_no}",
                            'receiving_date'        => $todayStr,
                            'batch_status'          => PharmacyInventoryBatch::STATUS_ACTIVE,
                            'reconciliation_status' => PharmacyInventoryBatch::RECONCILIATION_VERIFIED,
                        ]);
                    }
                } else {
                    $rem = abs($variance);
                    foreach ($sellableBatches as $batch) {
                        if ($rem <= 0) {
                            break;
                        }
                        $take  = min($rem, (int) $batch->quantity_on_hand);
                        $after = (int) $batch->quantity_on_hand - $take;
                        $batch->update([
                            'quantity_on_hand' => $after,
                            'batch_status'     => $after === 0 ? PharmacyInventoryBatch::STATUS_DEPLETED : $batch->batch_status,
                        ]);
                        $targetBatch = $batch;
                        $rem -= $take;
                    }
                }

                $newQty = $liveQty + $variance;

                $adjSeq = PharmacyStockAdjustment::count() + 1;
                do {
                    $adjNo = 'ADJ-' . date('Ym') . '-' . str_pad((string) $adjSeq, 4, '0', STR_PAD_LEFT);
                    $adjSeq++;
                } while (PharmacyStockAdjustment::where('adjustment_no', $adjNo)->exists());

                $reason = sprintf(
                    'Inventory Count Reconciliation [%s]: System %d vs Physical %d (Variance %+d).%s',
                    $lockedCount->count_no,
                    $item->system_quantity,
                    $item->physical_quantity,
                    $variance,
                    $item->remarks ? " Notes: {$item->remarks}" : ''
                );

                $adj = PharmacyStockAdjustment::create([
                    'adjustment_no'      => $adjNo,
                    'pharmacy_product_id'=> $product->id,
                    'inventory_batch_id' => $targetBatch?->id,
                    'medicine_code'      => $product->sku,
                    'medication_name'    => $product->medication_name,
                    'lot_number'         => $targetBatch?->lot_number ?: ($item->lot_number ?: 'N/A'),
                    'expiry_date'        => $targetBatch?->expiry_date?->format('Y-m-d'),
                    'adjustment_type'    => PharmacyStockAdjustment::TYPE_INVENTORY_CORRECTION,
                    'quantity_delta'     => $variance,
                    'previous_quantity'  => $liveQty,
                    'new_quantity'       => $newQty,
                    'reason'             => $reason,
                    'status'             => PharmacyStockAdjustment::STATUS_COMPLETED,
                    'inventory_count_id' => $lockedCount->id,
                    'adjusted_by'        => $lockedCount->counted_by,
                    'adjusted_at'        => now(),
                    'reviewed_by'        => $user->id,
                    'reviewed_at'        => now(),
                    'approved_by'        => $user->id,
                    'approved_at'        => now(),
                ]);

                $movSeq = PharmacyStockMovement::count() + 1;
                do {
                    $movNo = 'MOV-' . date('Ym') . '-' . str_pad((string) $movSeq, 4, '0', STR_PAD_LEFT);
                    $movSeq++;
                } while (PharmacyStockMovement::where('movement_no', $movNo)->exists());

                PharmacyStockMovement::create([
                    'movement_no'         => $movNo,
                    'pharmacy_product_id' => $product->id,
                    'inventory_batch_id'  => $targetBatch?->id,
                    'medicine_code'       => $product->sku,
                    'medication_name'     => $product->medication_name,
                    'lot_number'          => $targetBatch?->lot_number ?: ($item->lot_number ?: 'N/A'),
                    'movement_type'       => PharmacyStockMovement::TYPE_CORRECTION,
                    'quantity'            => $variance,
                    'previous_quantity'   => $liveQty,
                    'new_quantity'        => $newQty,
                    'reference_type'      => PharmacyInventoryCount::class,
                    'reference_id'        => $lockedCount->id,
                    'reference_no'        => $lockedCount->count_no,
                    'performed_by'        => $user->id,
                    'movement_date'       => now(),
                    'reason'              => $reason,
                ]);

                $item->update(['pharmacy_stock_adjustment_id' => $adj->id]);
                $createdCount++;
            }

            $lockedCount->update([
                'status'       => PharmacyInventoryCount::STATUS_COMPLETED,
                'reviewed_by'  => $lockedCount->reviewed_by ?: $user->id,
                'reviewed_at'  => $lockedCount->reviewed_at ?: now(),
                'approved_by'  => $user->id,
                'approved_at'  => now(),
                'completed_at' => now(),
                'review_notes' => $validated['review_notes'] ?? $lockedCount->review_notes,
            ]);

            ActivityLog::create([
                'user_id'       => $user->id,
                'action'        => 'Pharmacy Inventory Count Approved & Reconciled',
                'module'        => 'Pharmacy - Inventory Counts',
                'description'   => "Approved inventory count [{$lockedCount->count_no}] and applied {$createdCount} variance stock adjustment(s).",
                'loggable_type' => PharmacyInventoryCount::class,
                'loggable_id'   => $lockedCount->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $createdCount;
        });

        return redirect()
            ->route('pharmacy.inventory.counts.show', $count)
            ->with('success', "Inventory Count [{$count->count_no}] approved and completed. Generated {$adjustmentsCreated} auditable stock adjustment(s) and movement record(s).");
    }
}
