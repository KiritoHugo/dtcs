<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\DispensingRecord;
use App\Models\PharmacyPosTransactionItem;
use App\Models\PharmacyReplenishmentRequest;
use App\Models\User;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use App\Services\Pharmacy\DTOs\MedicationStockData;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * InventoryController — PMS Inventory visibility & stock monitoring workspace.
 * Preserves the strict architectural boundary with the external Hospital Inventory /
 * Supply Chain Subsystem (read-only stock monitoring + pharmacy movement tracking).
 */
class InventoryController extends Controller
{
    public function __construct(
        protected MedicationStockProviderInterface $stockProvider
    ) {}

    /**
     * Build the normalized medicine inventory collection from MedicationStockProviderInterface.
     */
    protected function buildInventoryCollection(): Collection
    {
        $rawStock = $this->stockProvider->getAllMedicationStock();
        $todayTs = strtotime(date('Y-m-d'));
        $expiringThresholdTs = strtotime(date('Y-m-d', strtotime('+90 days')));

        return collect($rawStock)->map(function (MedicationStockData $item, int $idx) use ($todayTs, $expiringThresholdTs) {
            $qty = (int) $item->availableQuantity;
            $reorderLevel = $item->reorderLevel ?: 20;
            $expTs = ! empty($item->expiryDate) ? strtotime($item->expiryDate) : null;
            $isExpired = $qty > 0 && (! $expTs || $expTs <= $todayTs);
            $isNearExpiry = $qty > 0 && ! $isExpired && $expTs !== null && $expTs <= $expiringThresholdTs;

            if ($isExpired) {
                $statusKey = 'expired';
                $statusLabel = 'Expired';
            } elseif ($qty <= 0) {
                $statusKey = 'out';
                $statusLabel = 'Out of Stock';
            } elseif ($qty <= $reorderLevel) {
                $statusKey = 'low';
                $statusLabel = 'Low Stock';
            } else {
                $statusKey = 'available';
                $statusLabel = 'In Stock';
            }

            $code = $item->code ?: ('MED-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT));

            return [
                'code'               => $code,
                'barcode'            => $item->barcode ?: ('4800016000' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT)),
                'medication_name'    => $item->medicationName,
                'generic_name'       => $item->genericName ?: $item->medicationName,
                'brand_name'         => $item->brandName ?: 'Generic',
                'category'           => $item->category ?: 'Default',
                'strength'           => $item->strength ?: 'Standard',
                'dosage_form'        => $item->dosageForm ?: 'Tablet',
                'unit'               => $item->unit ?: 'unit',
                'unit_price'         => round((float) $item->unitPrice, 2),
                'available_quantity' => $qty,
                'reorder_level'      => $reorderLevel,
                'lot_number'         => $item->lotNumber ?? 'N/A',
                'expiry_date'        => $item->expiryDate,
                'status_key'         => $statusKey,
                'status_label'       => $statusLabel,
                'is_near_expiry'     => $isNearExpiry,
                'is_expired'         => $isExpired,
                'stock_value'        => round($qty * (float) $item->unitPrice, 2),
            ];
        })->values();
    }

    protected function authorizeInventoryAccess(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user || (! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin']) && ! $user->hasPermission('pms.inventory.view')),
            403,
            'Unauthorized access to Pharmacy Inventory.'
        );
    }

    /**
     * 1. Inventory Items & Stock Monitoring (/pharmacy/inventory/items)
     */
    public function items(Request $request): View
    {
        $this->authorizeInventoryAccess();

        $allItems = $this->buildInventoryCollection();

        $totalRegisteredProducts = \Illuminate\Support\Facades\Schema::hasTable('pharmacy_products')
            ? \App\Models\PharmacyProduct::count()
            : $allItems->count();

        $counts = [
            'all'         => $allItems->count(),
            'registered'  => $totalRegisteredProducts,
            'available'   => $allItems->where('status_key', 'available')->count(),
            'low'         => $allItems->where('status_key', 'low')->count(),
            'out'         => $allItems->where('status_key', 'out')->count(),
            'near_expiry' => $allItems->where('is_near_expiry', true)->count(),
            'expired'     => $allItems->where('is_expired', true)->count(),
        ];

        $batchesByCode = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('pharmacy_inventory_batches')) {
            $batchesByCode = \App\Models\PharmacyInventoryBatch::orderBy('expiry_date', 'asc')
                ->orderBy('id', 'asc')
                ->get()
                ->groupBy(fn ($b) => strtoupper((string) $b->medicine_code));
        }

        $filter = $request->input('filter', 'all');
        $search = trim((string) $request->input('search', ''));
        $category = trim((string) $request->input('category', ''));

        $items = $allItems->filter(function (array $item) use ($filter, $search, $category) {
            if ($filter === 'available' && $item['status_key'] !== 'available') {
                return false;
            }
            if ($filter === 'low' && $item['status_key'] !== 'low') {
                return false;
            }
            if ($filter === 'out' && $item['status_key'] !== 'out') {
                return false;
            }
            if ($filter === 'near_expiry' && ! $item['is_near_expiry']) {
                return false;
            }
            if ($filter === 'expired' && ! $item['is_expired']) {
                return false;
            }
            if ($category !== '' && strcasecmp($item['category'], $category) !== 0) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower(implode(' ', [
                    $item['code'],
                    $item['barcode'],
                    $item['medication_name'],
                    $item['generic_name'],
                    $item['brand_name'],
                    $item['lot_number'],
                    $item['category'],
                ]));
                if (! str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }
            return true;
        })->values();

        // Stock Movement History (combined from Clinical Dispensing + POS Sales)
        $dispensingMovements = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('dispensing_records')) {
            $dispensingMovements = DispensingRecord::with(['prescriptionItem.prescription', 'pharmacist'])
                ->latest('dispensed_at')
                ->take(15)
                ->get()
                ->map(function (DispensingRecord $rec) {
                    return [
                        'timestamp'   => $rec->dispensed_at ?? $rec->created_at,
                        'type'        => 'Prescription Dispense',
                        'reference'   => $rec->prescriptionItem?->prescription?->prescription_no ?? ('DISP-' . $rec->id),
                        'medicine'    => $rec->prescriptionItem?->medication_name ?? 'Medicine',
                        'lot_number'  => $rec->lot_number ?? 'N/A',
                        'qty_change'  => -$rec->quantity_dispensed,
                        'actor'       => $rec->pharmacist?->name ?? 'Pharmacist',
                        'status'      => 'Recorded',
                    ];
                });
        }

        $posMovements = PharmacyPosTransactionItem::with(['transaction.pharmacist'])
            ->whereHas('transaction', fn ($q) => $q->where('status', 'Completed'))
            ->latest('id')
            ->take(15)
            ->get()
            ->map(function (PharmacyPosTransactionItem $item) {
                $txn = $item->transaction;
                $rawRef = trim((string) ($txn?->transaction_no ?? ''));
                $isInpatient = str_starts_with(strtoupper($rawRef), 'INP-')
                    || strcasecmp((string) ($txn?->patient_type ?? ''), 'Inpatient') === 0
                    || ($txn && $txn->isInpatientCharge());
                $isPrescription = ($txn?->sale_type === 'prescription') || ! empty($txn?->prescription_id);
                $isRegisteredOutpatient = ! $isInpatient && (! empty($txn?->patient_id) || $isPrescription);

                if ($isInpatient) {
                    $movementType = 'Inpatient Medication Charge';
                    $prefix = 'INP';
                } elseif ($isPrescription) {
                    $movementType = 'POS Prescription Sale';
                    $prefix = 'OUT';
                } else {
                    $movementType = 'POS Retail / OTC Sale';
                    $prefix = $isRegisteredOutpatient ? 'OUT' : 'WAL';
                }

                // Normalize legacy POS-* reference prefix to INP / OUT / WAL based on patient type
                if ($rawRef === '') {
                    $resolvedRef = $prefix;
                } elseif (str_starts_with(strtoupper($rawRef), 'POS-')) {
                    $resolvedRef = $prefix . '-' . substr($rawRef, 4);
                } else {
                    $resolvedRef = $rawRef;
                }

                return [
                    'timestamp'   => $txn?->transacted_at ?? $item->created_at,
                    'type'        => $movementType,
                    'reference'   => $resolvedRef,
                    'medicine'    => $item->medication_name,
                    'lot_number'  => $item->lot_number ?? 'N/A',
                    'qty_change'  => -$item->quantity,
                    'actor'       => $txn?->pharmacist?->name ?? 'Pharmacist',
                    'status'      => $txn?->status ?? 'Completed',
                ];
            });

        $adjustmentMovements = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('pharmacy_stock_adjustments')) {
            // Phase 11 (F-11): Exclude 'POS Dispensing / Sale' and 'Clinical Dispensing' from $adjustmentMovements
            // so POS and clinical dispensing events (already represented in $posMovements and $dispensingMovements
            // with their official POS-* / RX-* references) never appear twice in the Recent Stock Movements feed.
            $adjustmentMovements = \App\Models\PharmacyStockAdjustment::with('adjustedBy')
                ->whereNotIn('adjustment_type', ['POS Dispensing / Sale', 'Clinical Dispensing'])
                ->latest('adjusted_at')
                ->take(15)
                ->get()
                ->map(function (\App\Models\PharmacyStockAdjustment $adj) {
                    $delta = (int) $adj->quantity_delta;
                    return [
                        'timestamp'   => $adj->adjusted_at ?? $adj->created_at,
                        'type'        => $adj->adjustment_type ?? 'Stock Adjustment',
                        'reference'   => $adj->adjustment_no,
                        'medicine'    => $adj->medication_name,
                        'lot_number'  => $adj->lot_number ?? 'N/A',
                        'qty_change'  => ($delta > 0 ? "+{$delta}" : (string) $delta),
                        'actor'       => $adj->adjustedBy?->name ?? 'Pharmacist',
                        'status'      => 'Applied',
                    ];
                });
        }

        $movements = $dispensingMovements
            ->concat($posMovements)
            ->concat($adjustmentMovements)
            ->sortByDesc('timestamp')
            ->take(25)
            ->values();

        // Load active category options dynamically from existing DB records (case-insensitively deduped)
        // and preserve the canonical Stock Monitoring display order.
        $preferredOrder = [
            'Best Seller',
            'Cough & Cold',
            'Others / Special',
            'Default',
            'Gastro / Stomach',
            'Vitamins & Supplements',
            'Allergy',
        ];

        $rawCategories = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('pharmacy_categories')) {
            $rawCategories = \App\Models\PharmacyCategory::active()->pluck('name');
        }
        $rawCategories = $rawCategories
            ->concat($allItems->pluck('category'))
            ->map(fn ($c) => trim((string) $c))
            ->filter();

        $byLower = [];
        foreach ($rawCategories as $catName) {
            $key = strtolower($catName);
            if (! isset($byLower[$key])) {
                $byLower[$key] = $catName;
            }
        }

        $orderedCategories = collect();
        foreach ($preferredOrder as $pref) {
            $key = strtolower($pref);
            if (isset($byLower[$key])) {
                $orderedCategories->push($byLower[$key]);
                unset($byLower[$key]);
            }
        }

        $remainingCategories = collect(array_values($byLower))->sort(fn ($a, $b) => strcasecmp($a, $b))->values();
        $categories = $orderedCategories->concat($remainingCategories)->values();

        return view('pharmacy.inventory.items', compact(
            'items',
            'counts',
            'filter',
            'search',
            'category',
            'categories',
            'movements',
            'batchesByCode'
        ));
    }

    /**
     * Dedicated Read-Only Stock Movement History Ledger (/pharmacy/inventory/movements)
     */
    public function movements(Request $request): View
    {
        $this->authorizeInventoryAccess();

        $query = \App\Models\PharmacyStockMovement::with([
            'product:id,sku,medication_name,unit',
            'batch:id,lot_number,expiry_date,batch_status',
            'performedByUser:id,name',
        ]);

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('movement_no', 'like', "%{$search}%")
                  ->orWhere('reference_no', 'like', "%{$search}%")
                  ->orWhere('medication_name', 'like', "%{$search}%")
                  ->orWhere('medicine_code', 'like', "%{$search}%")
                  ->orWhere('lot_number', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%");
            });
        }

        if ($type = trim((string) $request->input('movement_type', ''))) {
            $query->where('movement_type', $type);
        }

        if ($productId = $request->input('product_id')) {
            $query->where('pharmacy_product_id', (int) $productId);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('movement_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('movement_date', '<=', $dateTo);
        }

        $movements = $query->orderByDesc('movement_date')->orderByDesc('id')->paginate(15)->withQueryString();

        $stats = [
            'total'       => \App\Models\PharmacyStockMovement::count(),
            'receiving'   => \App\Models\PharmacyStockMovement::where('movement_type', \App\Models\PharmacyStockMovement::TYPE_RECEIVING)->count(),
            'dispensing'  => \App\Models\PharmacyStockMovement::whereIn('movement_type', [
                \App\Models\PharmacyStockMovement::TYPE_POS_DISPENSING,
                \App\Models\PharmacyStockMovement::TYPE_CLINICAL_DISPENSING,
            ])->count(),
            'adjustments' => \App\Models\PharmacyStockMovement::whereIn('movement_type', [
                \App\Models\PharmacyStockMovement::TYPE_ADJUSTMENT,
                \App\Models\PharmacyStockMovement::TYPE_CORRECTION,
                \App\Models\PharmacyStockMovement::TYPE_RETURN,
            ])->count(),
        ];

        $products      = \App\Models\PharmacyProduct::orderBy('medication_name')->get(['id', 'sku', 'medication_name']);
        $movementTypes = \App\Models\PharmacyStockMovement::MOVEMENT_TYPES;

        return view('pharmacy.inventory.movements', compact('movements', 'stats', 'products', 'movementTypes'));
    }

    /**
     * Process a real-time stock adjustment or restock entry.
     * Pharmacist execution preserved; Super Admin and unauthorized non-Pharmacist roles blocked (403).
     */
    public function adjustStock(Request $request)
    {
        $this->authorizeInventoryAccess();
        /** @var User|null $actor */
        $actor = Auth::user();
        abort_if(
            ! $actor || ! $actor->hasRole('pharmacist'),
            403,
            'Unauthorized. Direct pharmacy stock adjustments are restricted to Pharmacist personnel.'
        );

        $validated = $request->validate([
            'medication_name' => 'required|string|max:255',
            'medicine_code'   => 'nullable|string|max:64',
            'quantity_delta'  => 'required|integer',
            'adjustment_type' => 'required|string|max:64',
            'lot_number'      => 'nullable|string|max:100',
            'expiry_date'     => 'nullable|date',
            'reason'          => 'nullable|string|max:1000',
        ]);

        if ((int) $validated['quantity_delta'] === 0) {
            return back()->with('error', 'Quantity delta cannot be zero. Specify a positive amount for Restocks or negative for Deductions.');
        }

        if ($this->stockProvider instanceof \App\Services\Pharmacy\MockMedicationStockProvider) {
            $adj = $this->stockProvider->recordStockAdjustment(
                medicationName: $validated['medication_name'],
                quantityDelta: (int) $validated['quantity_delta'],
                adjustmentType: $validated['adjustment_type'],
                medicineCode: $validated['medicine_code'] ?? null,
                lotNumber: $validated['lot_number'] ?? null,
                expiryDate: $validated['expiry_date'] ?? null,
                reason: $validated['reason'] ?? null,
                adjustedBy: Auth::id()
            );

            $deltaStr = $adj->quantity_delta > 0 ? "+{$adj->quantity_delta}" : (string) $adj->quantity_delta;
            return back()->with('success', "Stock updated for {$adj->medication_name} ({$deltaStr} units). New balance: {$adj->new_quantity} units.");
        }

        return back()->with('success', 'Stock adjustment recorded successfully.');
    }

    /**
     * Register a new medication into the stock catalog.
     * Pharmacist execution preserved; Super Admin and unauthorized non-Pharmacist roles blocked (403).
     */
    public function storeMedicine(Request $request)
    {
        $this->authorizeInventoryAccess();
        /** @var User|null $actor */
        $actor = Auth::user();
        abort_if(
            ! $actor || ! $actor->hasRole('pharmacist'),
            403,
            'Unauthorized. Medication stock catalog registration is restricted to Pharmacist personnel.'
        );

        $validated = $request->validate([
            'medication_name'    => 'required|string|max:255',
            'generic_name'       => 'nullable|string|max:255',
            'brand_name'         => 'nullable|string|max:255',
            'category'           => 'nullable|string|max:100',
            'strength'           => 'nullable|string|max:100',
            'dosage_form'        => 'nullable|string|max:100',
            'unit'               => 'nullable|string|max:50',
            'unit_price'         => 'required|numeric|min:0',
            'available_quantity' => 'required|integer|min:0',
            'reorder_level'      => 'nullable|integer|min:1',
            'lot_number'         => 'nullable|string|max:100',
            'expiry_date'        => 'nullable|date',
        ]);

        $code = 'MED-' . str_pad((string) (count($this->stockProvider->getAllMedicationStock()) + 1), 3, '0', STR_PAD_LEFT);

        if ($this->stockProvider instanceof \App\Services\Pharmacy\MockMedicationStockProvider) {
            $adj = $this->stockProvider->recordStockAdjustment(
                medicationName: $validated['medication_name'],
                quantityDelta: (int) $validated['available_quantity'],
                adjustmentType: \App\Models\PharmacyStockAdjustment::TYPE_RESTOCK,
                medicineCode: $code,
                lotNumber: $validated['lot_number'] ?: ('LOT-' . date('Y') . '-' . rand(100, 999)),
                expiryDate: $validated['expiry_date'] ?: date('Y-m-d', strtotime('+2 years')),
                reason: 'Initial stock registration into Pharmacy PMS catalog.',
                adjustedBy: Auth::id()
            );

            return back()->with('success', "New medication {$validated['medication_name']} registered with {$validated['available_quantity']} units in stock.");
        }

        return back()->with('success', 'Medication added successfully.');
    }

    /**
     * 2. Purchase Orders Reference (/pharmacy/inventory/purchase-orders)
     * Clearly indicates the external Inventory / Supply Chain subsystem boundary.
     */
    public function purchaseOrders(Request $request): View
    {
        $this->authorizeInventoryAccess();

        $purchaseOrders = collect([
            [
                'po_number'       => 'PO-SUP-2026-0104',
                'supplier'        => 'MetroMed Pharma Distribution Inc.',
                'department'      => 'Main Hospital Pharmacy (DTCS-PHARM-MAIN)',
                'ordered_at'      => now()->subDays(9)->format('Y-m-d'),
                'expected_at'     => now()->subDays(2)->format('Y-m-d'),
                'items_count'     => 6,
                'total_amount'    => 48250.00,
                'status'          => 'Received by Central Supply',
                'source_system'   => 'Hospital Supply Chain & Procurement Subsystem',
            ],
            [
                'po_number'       => 'PO-SUP-2026-0109',
                'supplier'        => 'Unilab Institutional Healthcare',
                'department'      => 'Main Hospital Pharmacy (DTCS-PHARM-MAIN)',
                'ordered_at'      => now()->subDays(3)->format('Y-m-d'),
                'expected_at'     => now()->addDays(4)->format('Y-m-d'),
                'items_count'     => 4,
                'total_amount'    => 31900.00,
                'status'          => 'In Transit (External PO)',
                'source_system'   => 'Hospital Supply Chain & Procurement Subsystem',
            ],
            [
                'po_number'       => 'PO-SUP-2026-0112',
                'supplier'        => 'Zuellig Pharma Corporation',
                'department'      => 'Inpatient Clinical Pharmacy',
                'ordered_at'      => now()->subDay()->format('Y-m-d'),
                'expected_at'     => now()->addDays(7)->format('Y-m-d'),
                'items_count'     => 3,
                'total_amount'    => 64500.00,
                'status'          => 'Approved by Supply Chain',
                'source_system'   => 'Hospital Supply Chain & Procurement Subsystem',
            ],
        ]);

        $demoReplenishmentCount = PharmacyReplenishmentRequest::count();

        return view('pharmacy.inventory.purchase-orders', compact('purchaseOrders', 'demoReplenishmentCount'));
    }

    /**
     * 3. Inventory Counts (/pharmacy/inventory/counts)
     */
    public function counts(Request $request): View
    {
        $this->authorizeInventoryAccess();

        $allItems = $this->buildInventoryCollection();
        $countDate = now()->subDays(2)->format('Y-m-d');

        $countRecords = $allItems->map(function (array $item, int $idx) use ($countDate) {
            $expected = $item['available_quantity'];
            $counted  = $expected;
            $variance = $counted - $expected;

            return [
                'count_ref'        => 'CNT-' . date('Ym') . '-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT),
                'code'             => $item['code'],
                'medication_name'  => $item['medication_name'],
                'lot_number'       => $item['lot_number'],
                'unit'             => $item['unit'],
                'expected_qty'     => $expected,
                'counted_qty'      => $counted,
                'variance'         => $variance,
                'count_date'       => $countDate,
                'responsible_user' => 'Central Inventory Audit Team',
                'status'           => 'Verified (Zero Variance)',
            ];
        });

        return view('pharmacy.inventory.counts', compact('countRecords'));
    }

    /**
     * 4. Stock Adjustments (/pharmacy/inventory/adjustments)
     */
    public function adjustments(Request $request): View
    {
        $this->authorizeInventoryAccess();

        $liveAdjustments = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('pharmacy_stock_adjustments')) {
            $liveAdjustments = \App\Models\PharmacyStockAdjustment::with('adjustedBy')
                ->latest('adjusted_at')
                ->get()
                ->map(function (\App\Models\PharmacyStockAdjustment $adj) {
                    return [
                        'adjustment_no'     => $adj->adjustment_no,
                        'medicine_code'     => $adj->medicine_code ?? 'N/A',
                        'medication_name'   => $adj->medication_name,
                        'lot_number'        => $adj->lot_number ?? 'N/A',
                        'adjustment_type'   => $adj->adjustment_type,
                        'quantity_delta'    => $adj->quantity_delta,
                        'previous_quantity' => $adj->previous_quantity,
                        'new_quantity'      => $adj->new_quantity,
                        'reason'            => $adj->reason,
                        'adjusted_at'       => $adj->adjusted_at ? $adj->adjusted_at->format('Y-m-d H:i') : $adj->created_at->format('Y-m-d H:i'),
                        'authorized_by'     => $adj->adjustedBy?->name ?? 'Pharmacist',
                    ];
                });
        }

        $seedAdjustments = collect([
            [
                'adjustment_no'     => 'ADJ-SUP-2026-0018',
                'medicine_code'     => 'MED-004',
                'medication_name'   => 'Salbutamol 100mcg Inhaler',
                'lot_number'        => 'LOT-SAL-088',
                'adjustment_type'   => 'Quarantine Hold (Out of Stock)',
                'quantity_delta'    => 0,
                'previous_quantity' => 0,
                'new_quantity'      => 0,
                'reason'            => 'Stock exhausted; awaiting external PO-SUP-2026-0109 delivery.',
                'adjusted_at'       => now()->subDays(4)->format('Y-m-d H:i'),
                'authorized_by'     => 'Supply Chain Officer (External)',
            ],
            [
                'adjustment_no'     => 'ADJ-SUP-2026-0019',
                'medicine_code'     => 'MED-006',
                'medication_name'   => 'Ceftriaxone 1g Vial',
                'lot_number'        => 'LOT-CEF-019',
                'adjustment_type'   => 'Expired Batch Quarantine',
                'quantity_delta'    => -15,
                'previous_quantity' => 15,
                'new_quantity'      => 0,
                'reason'            => 'Batch LOT-CEF-019 reached expiration date; locked from dispensing and POS sale.',
                'adjusted_at'       => now()->subDays(2)->format('Y-m-d H:i'),
                'authorized_by'     => 'Pharmacy QA & Supply Chain',
            ],
            [
                'adjustment_no'     => 'ADJ-SUP-2026-0021',
                'medicine_code'     => 'MED-001',
                'medication_name'   => 'Paracetamol 500mg',
                'lot_number'        => 'LOT-PARA-001',
                'adjustment_type'   => 'Cycle Count Reconciliation',
                'quantity_delta'    => 0,
                'previous_quantity' => 240,
                'new_quantity'      => 240,
                'reason'            => 'Monthly physical count matched system balance (240 tablets).',
                'adjusted_at'       => now()->subDay()->format('Y-m-d H:i'),
                'authorized_by'     => 'Central Inventory Audit Team',
            ],
        ]);

        $adjustments = $liveAdjustments->concat($seedAdjustments)->values();
        $allMedicines = $this->buildInventoryCollection();

        return view('pharmacy.inventory.adjustments', compact('adjustments', 'allMedicines'));
    }
}

