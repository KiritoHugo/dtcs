<?php

namespace App\Services\Pharmacy;

use App\Models\PrescriptionItem;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use App\Services\Pharmacy\DTOs\MedicationStockData;

/**
 * MockMedicationStockProvider — Provides realistic mock medication stock, lot, and expiry data for PMS development.
 * Represents the read-only integration boundary with the external Inventory / Supply Chain subsystem.
 */
class MockMedicationStockProvider implements MedicationStockProviderInterface
{
    /** @var array<int|string, MedicationStockData> Custom overrides for unit/feature tests */
    protected static array $overrides = [];

    /** @var array<int|string, string> Error overrides for unit/feature tests */
    protected static array $errorOverrides = [];

    /**
     * Set explicit mock stock override for a specific medication name or item ID (for testing).
     */
    public static function setMockStock(string|int $key, MedicationStockData $stockData): void
    {
        self::$overrides[$key] = $stockData;
    }

    /**
     * Set explicit stock error override for a specific medication name or item ID (for testing).
     */
    public static function setMockError(string|int $key, string $errorMessage): void
    {
        self::$errorOverrides[$key] = $errorMessage;
    }

    /**
     * Reset test overrides.
     */
    public static function reset(): void
    {
        self::$overrides = [];
        self::$errorOverrides = [];
    }

    public function getStockForMedication(string $medicationName): MedicationStockData
    {
        $item = new PrescriptionItem(['medication_name' => $medicationName]);

        return $this->getMedicationStock($item);
    }

    public function getMedicationStock(PrescriptionItem $item): MedicationStockData
    {
        // 1. Check for test error override
        if (isset(self::$errorOverrides[$item->id])) {
            return new MedicationStockData(
                medicationName: $item->medication_name,
                availableQuantity: 0,
                lotNumber: '',
                expiryDate: '',
                isAvailable: false,
                errorMessage: self::$errorOverrides[$item->id]
            );
        }

        if (isset(self::$errorOverrides[$item->medication_name])) {
            return new MedicationStockData(
                medicationName: $item->medication_name,
                availableQuantity: 0,
                lotNumber: '',
                expiryDate: '',
                isAvailable: false,
                errorMessage: self::$errorOverrides[$item->medication_name]
            );
        }

        // 2. Check for test stock override
        if (isset(self::$overrides[$item->id])) {
            return self::$overrides[$item->id];
        }

        if (isset(self::$overrides[$item->medication_name])) {
            return self::$overrides[$item->medication_name];
        }

        // 3. Check if product exists in Product Catalog and is non-Active (deactivated or pending)
        $name = trim($item->medication_name);
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('pharmacy_products')) {
                $catProd = \App\Models\PharmacyProduct::where('medication_name', $name)
                    ->orWhere('generic_name', $name)
                    ->first();
                if ($catProd && $catProd->status !== \App\Models\PharmacyProduct::STATUS_ACTIVE) {
                    return new MedicationStockData(
                        medicationName: $item->medication_name,
                        availableQuantity: 0,
                        lotNumber: '',
                        expiryDate: '',
                        isAvailable: false,
                        errorMessage: "Product is {$catProd->status} in Product Catalog.",
                        code: $catProd->sku,
                        unitPrice: $catProd->getActiveSellingPrice()
                    );
                }
            }
        } catch (\Throwable) {
            // Fall through safely
        }

        // 4. Check live catalog for a matching medication (with live deductions & active pricing)
        $catalog = $this->getAllMedicationStock();
        foreach ($catalog as $stock) {
            if (strcasecmp($stock->medicationName, $name) === 0
                || (! empty($stock->genericName) && strcasecmp($stock->genericName, $name) === 0)
                || stripos($stock->medicationName, $name) !== false
                || stripos($name, $stock->medicationName) !== false
            ) {
                return $stock;
            }
        }

        // 4. Return deterministic realistic mock data based on medication name

        if (stripos($name, 'Paracetamol') !== false) {
            return new MedicationStockData(
                medicationName: $item->medication_name,
                availableQuantity: 100,
                lotNumber: 'PARA-2026-001',
                expiryDate: '2027-12-31',
                isAvailable: true,
                code: 'MED-001',
                genericName: 'Paracetamol',
                brandName: 'Biogesic',
                category: 'Best Seller',
                strength: '500mg',
                dosageForm: 'Tablet',
                unit: 'tablet',
                unitPrice: 8.50,
                reorderLevel: 20,
                barcode: '4800016000010'
            );
        }

        if (stripos($name, 'Solmoux') !== false || stripos($name, 'Solmux') !== false) {
            return new MedicationStockData(
                medicationName: $item->medication_name,
                availableQuantity: 50,
                lotNumber: 'SOL-2026-015',
                expiryDate: '2027-08-31',
                isAvailable: true,
                code: 'MED-003',
                genericName: 'Carbocisteine',
                brandName: 'Solmux',
                category: 'Cough & Cold',
                strength: '500mg',
                dosageForm: 'Capsule',
                unit: 'capsule',
                unitPrice: 14.50,
                reorderLevel: 20,
                barcode: '4800016000034'
            );
        }

        if (stripos($name, 'Alaxan') !== false) {
            return new MedicationStockData(
                medicationName: $item->medication_name,
                availableQuantity: 75,
                lotNumber: 'ALA-2026-008',
                expiryDate: '2028-03-31',
                isAvailable: true,
                code: 'MED-004',
                genericName: 'Ibuprofen + Paracetamol',
                brandName: 'Alaxan FR',
                category: 'Best Seller',
                strength: '200mg/325mg',
                dosageForm: 'Tablet',
                unit: 'tablet',
                unitPrice: 12.00,
                reorderLevel: 20,
                barcode: '4800016000041'
            );
        }

        // Default fallback mock stock for arbitrary medication names
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name), 0, 4)) ?: 'MED';
        $itemHash = abs(crc32($name . $item->id)) % 800 + 100;

        return new MedicationStockData(
            medicationName: $item->medication_name,
            availableQuantity: 100,
            lotNumber: "{$prefix}-2026-{$itemHash}",
            expiryDate: date('Y-m-d', strtotime('+18 months')),
            isAvailable: true,
            code: "MED-{$itemHash}",
            genericName: $item->medication_name,
            brandName: $item->medication_name,
            category: 'Default',
            strength: $item->dosage ?: '500mg',
            dosageForm: 'Tablet',
            unit: 'unit',
            unitPrice: 15.00,
            reorderLevel: 20,
            barcode: "4800016{$itemHash}"
        );
    }

    public function batchGetMedicationStock(iterable $items): array
    {
        $results = [];
        foreach ($items as $item) {
            $results[$item->id] = $this->getMedicationStock($item);
        }
        return $results;
    }

    public function getAllMedicationStock(): array
    {
        $expiringSoonDate = date('Y-m-d', strtotime('+45 days'));
        $expiredDate = date('Y-m-d', strtotime('-30 days'));

        $defaultCatalog = [
            new MedicationStockData(
                medicationName: 'Paracetamol 500mg Tablet',
                availableQuantity: 120,
                lotNumber: 'PARA-2026-001',
                expiryDate: '2027-12-31',
                isAvailable: true,
                code: 'MED-001',
                genericName: 'Paracetamol',
                brandName: 'Biogesic',
                category: 'Best Seller',
                strength: '500mg',
                dosageForm: 'Tablet',
                unit: 'tablet',
                unitPrice: 8.50,
                reorderLevel: 20,
                barcode: '4800016000010'
            ),
            new MedicationStockData(
                medicationName: 'Amoxicillin 500mg Capsule',
                availableQuantity: 85,
                lotNumber: 'AMOX-2026-042',
                expiryDate: '2027-09-30',
                isAvailable: true,
                code: 'MED-002',
                genericName: 'Amoxicillin Trihydrate',
                brandName: 'Amoxil',
                category: 'Best Seller',
                strength: '500mg',
                dosageForm: 'Capsule',
                unit: 'capsule',
                unitPrice: 18.00,
                reorderLevel: 20,
                barcode: '4800016000027'
            ),
            new MedicationStockData(
                medicationName: 'Solmoux 500mg Capsule',
                availableQuantity: 15,
                lotNumber: 'SOL-2026-015',
                expiryDate: '2027-08-31',
                isAvailable: true,
                code: 'MED-003',
                genericName: 'Carbocisteine',
                brandName: 'Solmux',
                category: 'Cough & Cold',
                strength: '500mg',
                dosageForm: 'Capsule',
                unit: 'capsule',
                unitPrice: 14.50,
                reorderLevel: 20,
                barcode: '4800016000034'
            ),
            new MedicationStockData(
                medicationName: 'Alaxan FR Tablet',
                availableQuantity: 75,
                lotNumber: 'ALA-2026-008',
                expiryDate: '2028-03-31',
                isAvailable: true,
                code: 'MED-004',
                genericName: 'Ibuprofen + Paracetamol',
                brandName: 'Alaxan FR',
                category: 'Best Seller',
                strength: '200mg/325mg',
                dosageForm: 'Tablet',
                unit: 'tablet',
                unitPrice: 12.00,
                reorderLevel: 20,
                barcode: '4800016000041'
            ),
            new MedicationStockData(
                medicationName: 'Cefuroxime 500mg Tablet',
                availableQuantity: 8,
                lotNumber: 'CEF-2026-099',
                expiryDate: $expiringSoonDate,
                isAvailable: true,
                code: 'MED-005',
                genericName: 'Cefuroxime Axetil',
                brandName: 'Zinnat',
                category: 'Others / Special',
                strength: '500mg',
                dosageForm: 'Tablet',
                unit: 'tablet',
                unitPrice: 65.00,
                reorderLevel: 20,
                barcode: '4800016000058'
            ),
            new MedicationStockData(
                medicationName: 'Mefenamic Acid 500mg Tablet',
                availableQuantity: 0,
                lotNumber: 'MEF-2025-012',
                expiryDate: '2027-05-15',
                isAvailable: true,
                code: 'MED-006',
                genericName: 'Mefenamic Acid',
                brandName: 'Ponstan',
                category: 'Default',
                strength: '500mg',
                dosageForm: 'Tablet',
                unit: 'tablet',
                unitPrice: 15.00,
                reorderLevel: 20,
                barcode: '4800016000065'
            ),
            new MedicationStockData(
                medicationName: 'Omeprazole 20mg Capsule',
                availableQuantity: 200,
                lotNumber: 'OME-2026-301',
                expiryDate: date('Y-m-d', strtotime('+20 days')),
                isAvailable: true,
                code: 'MED-007',
                genericName: 'Omeprazole',
                brandName: 'Losec',
                category: 'Gastro / Stomach',
                strength: '20mg',
                dosageForm: 'Capsule',
                unit: 'capsule',
                unitPrice: 22.00,
                reorderLevel: 20,
                barcode: '4800016000072'
            ),
            new MedicationStockData(
                medicationName: 'Losec (Omeprazole 40mg)',
                availableQuantity: 25,
                lotNumber: 'LOS-2026-402',
                expiryDate: '2027-12-31',
                isAvailable: true,
                code: 'MED-007B',
                genericName: 'Omeprazole',
                brandName: 'Losec',
                category: 'Gastro / Stomach',
                strength: '40mg',
                dosageForm: 'Capsule',
                unit: 'capsule',
                unitPrice: 55.00,
                reorderLevel: 10,
                barcode: '4800016000073'
            ),
            new MedicationStockData(
                medicationName: 'Cefalexin 500mg Capsule',
                availableQuantity: 0,
                lotNumber: 'CEF-2026-000',
                expiryDate: '2027-12-31',
                isAvailable: false,
                code: 'MED-018',
                genericName: 'Cefalexin',
                brandName: 'Cefalexin',
                category: 'Others / Special',
                strength: '500mg',
                dosageForm: 'Capsule',
                unit: 'capsule',
                unitPrice: 25.00,
                reorderLevel: 20,
                barcode: '4800016000187'
            ),
            new MedicationStockData(
                medicationName: 'Metformin 500mg Tablet',
                availableQuantity: 5,
                lotNumber: 'MET-2025-888',
                expiryDate: $expiredDate,
                isAvailable: true,
                code: 'MED-008',
                genericName: 'Metformin HCl',
                brandName: 'Glucophage',
                category: 'Default',
                strength: '500mg',
                dosageForm: 'Tablet',
                unit: 'tablet',
                unitPrice: 9.00,
                reorderLevel: 20,
                barcode: '4800016000089'
            ),
            new MedicationStockData(
                medicationName: 'Amlodipine 5mg Tablet',
                availableQuantity: 0,
                lotNumber: 'AML-2025-004',
                expiryDate: date('Y-m-d', strtotime('-60 days')),
                isAvailable: true,
                code: 'MED-009',
                genericName: 'Amlodipine Besylate',
                brandName: 'Norvasc',
                category: 'Others / Special',
                strength: '5mg',
                dosageForm: 'Tablet',
                unit: 'tablet',
                unitPrice: 11.50,
                reorderLevel: 20,
                barcode: '4800016000096'
            ),
            new MedicationStockData(
                medicationName: 'Losartan 50mg Tablet',
                availableQuantity: 60,
                lotNumber: 'LOS-2026-112',
                expiryDate: '2027-11-20',
                isAvailable: true,
                code: 'MED-010',
                genericName: 'Losartan Potassium',
                brandName: 'Cozaar',
                category: 'Vitamins & Supplements',
                strength: '50mg',
                dosageForm: 'Tablet',
                unit: 'tablet',
                unitPrice: 16.00,
                reorderLevel: 20,
                barcode: '4800016000102'
            ),
            new MedicationStockData(
                medicationName: 'Cetirizine 10mg Tablet',
                availableQuantity: 18,
                lotNumber: 'CET-2026-077',
                expiryDate: '2027-10-10',
                isAvailable: true,
                code: 'MED-011',
                genericName: 'Cetirizine Dihydrochloride',
                brandName: 'Virlix',
                category: 'Allergy',
                strength: '10mg',
                dosageForm: 'Tablet',
                unit: 'tablet',
                unitPrice: 12.75,
                reorderLevel: 20,
                barcode: '4800016000119'
            ),
            new MedicationStockData(
                medicationName: 'Azithromycin 500mg Tablet',
                availableQuantity: 40,
                lotNumber: 'AZI-2026-204',
                expiryDate: date('Y-m-d', strtotime('+60 days')),
                isAvailable: true,
                code: 'MED-012',
                genericName: 'Azithromycin Dihydrate',
                brandName: 'Zithromax',
                category: 'Cough & Cold',
                strength: '500mg',
                dosageForm: 'Tablet',
                unit: 'tablet',
                unitPrice: 85.00,
                reorderLevel: 20,
                barcode: '4800016000126'
            ),
        ];

        // Apply test overrides if set
        if (!empty(self::$overrides)) {
            foreach (self::$overrides as $key => $overrideData) {
                if ($overrideData instanceof MedicationStockData) {
                    $found = false;
                    foreach ($defaultCatalog as $idx => $stock) {
                        if (
                            strcasecmp($stock->medicationName, (string)$key) === 0
                            || strcasecmp($stock->medicationName, $overrideData->medicationName) === 0
                            || (!empty($stock->code) && strcasecmp($stock->code, (string)$key) === 0)
                        ) {
                            $defaultCatalog[$idx] = $overrideData;
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) {
                        $defaultCatalog[] = $overrideData;
                    }
                }
            }
        }

        // Synchronize with centralized Product Catalog & effective-dated approved prices
        $defaultCatalog = $this->applyProductCatalogAndActivePricing($defaultCatalog);

        // Apply live database deductions from Completed POS transactions and Dispensing records
        $defaultCatalog = $this->applyLiveDeductions($defaultCatalog);

        return $defaultCatalog;
    }

    /**
     * Synchronize the stock catalog with `pharmacy_products` and effective-dated approved prices:
     * - Active products reflect their currently active approved selling price (`getActiveSellingPrice()`).
     * - Newly registered products appear ONLY when their status is 'Active' (with 0 initial stock until received).
     * - Deactivated or pending-approval products are excluded from sellable catalog items.
     *
     * @param array<int, MedicationStockData> $catalog
     * @return array<int, MedicationStockData>
     */
    protected function applyProductCatalogAndActivePricing(array $catalog): array
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('pharmacy_products')) {
                return $catalog;
            }

            $products = \App\Models\PharmacyProduct::all();
            if ($products->isEmpty()) {
                return $catalog;
            }

            $byCode = [];
            $byName = [];
            foreach ($products as $prod) {
                $prod->syncEffectiveScheduledPrices();
                if (! empty($prod->sku)) {
                    $byCode[strtolower(trim($prod->sku))] = $prod;
                }
                if (! empty($prod->medication_name)) {
                    $byName[strtolower(trim($prod->medication_name))] = $prod;
                }
            }

            $matchedProductIds = [];
            $syncedCatalog     = [];

            foreach ($catalog as $stock) {
                if (isset(self::$overrides[$stock->code]) || isset(self::$overrides[$stock->medicationName])) {
                    $syncedCatalog[] = $stock;
                    continue;
                }

                $codeKey = ! empty($stock->code) ? strtolower(trim($stock->code)) : '';
                $nameKey = strtolower(trim($stock->medicationName));

                /** @var \App\Models\PharmacyProduct|null $matchedProd */
                $matchedProd = ($codeKey !== '' && isset($byCode[$codeKey]))
                    ? $byCode[$codeKey]
                    : ($byName[$nameKey] ?? null);

                if ($matchedProd) {
                    $matchedProductIds[$matchedProd->id] = true;

                    // Deactivated or non-Active products must not appear as sellable products in POS
                    if ($matchedProd->status !== \App\Models\PharmacyProduct::STATUS_ACTIVE) {
                        continue;
                    }

                    $activePrice = $matchedProd->getActiveSellingPrice();

                    $syncedCatalog[] = new MedicationStockData(
                        medicationName: $matchedProd->medication_name ?: $stock->medicationName,
                        availableQuantity: $stock->availableQuantity,
                        lotNumber: $stock->lotNumber,
                        expiryDate: $stock->expiryDate,
                        isAvailable: $stock->isAvailable,
                        errorMessage: $stock->errorMessage,
                        code: $matchedProd->sku ?: $stock->code,
                        genericName: $matchedProd->generic_name ?: $stock->genericName,
                        brandName: $matchedProd->brand_name ?: $stock->brandName,
                        category: $matchedProd->category ?: $stock->category,
                        strength: $matchedProd->strength ?: $stock->strength,
                        dosageForm: $matchedProd->dosage_form ?: $stock->dosageForm,
                        unit: $matchedProd->unit ?: $stock->unit,
                        unitPrice: $activePrice > 0 ? $activePrice : $stock->unitPrice,
                        reorderLevel: $matchedProd->reorder_level ?: $stock->reorderLevel,
                        barcode: $matchedProd->barcode ?: $stock->barcode,
                        requiresPrescription: (bool) ($matchedProd->requires_prescription ?? $stock->requiresPrescription),
                        isDiscountEligible: (bool) ($matchedProd->is_discount_eligible ?? $stock->isDiscountEligible),
                        productId: $matchedProd->id
                    );
                } else {
                    $syncedCatalog[] = $stock;
                }
            }

            // Append newly registered Active products (initial stock = 0 until received via inventory restock)
            foreach ($products as $prod) {
                if (isset($matchedProductIds[$prod->id])) {
                    continue;
                }
                if ($prod->status !== \App\Models\PharmacyProduct::STATUS_ACTIVE) {
                    continue;
                }

                $activePrice = $prod->getActiveSellingPrice();

                $syncedCatalog[] = new MedicationStockData(
                    medicationName: $prod->medication_name,
                    availableQuantity: 0,
                    lotNumber: 'PENDING-BATCH',
                    expiryDate: date('Y-m-d', strtotime('+2 years')),
                    isAvailable: false,
                    errorMessage: null,
                    code: $prod->sku,
                    genericName: $prod->generic_name,
                    brandName: $prod->brand_name ?: 'Generic',
                    category: $prod->category ?: 'Default',
                    strength: $prod->strength ?: '',
                    dosageForm: $prod->dosage_form ?: 'Tablet',
                    unit: $prod->unit ?: 'unit',
                    unitPrice: $activePrice,
                    reorderLevel: $prod->reorder_level ?: 20,
                    barcode: $prod->barcode ?: '',
                    requiresPrescription: (bool) ($prod->requires_prescription ?? false),
                    isDiscountEligible: (bool) ($prod->is_discount_eligible ?? true),
                    productId: $prod->id
                );
            }

            return $syncedCatalog;
        } catch (\Throwable) {
            return $catalog;
        }
    }

    /**
     * Compute and apply real-time deductions from Completed POS transactions and Dispensing records.
     *
     * @param array<int, MedicationStockData> $catalog
     * @return array<int, MedicationStockData>
     */
    protected function applyLiveDeductions(array $catalog): array
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('pharmacy_pos_transaction_items')) {
                return $catalog;
            }

            // Sum dispensing records first, grouped by prescription_item_id, (prescription_id + name), and medication_name
            $dispensedByRxItemId   = [];
            $dispensedByRxAndName  = [];
            $dispensedByName       = [];
            if (\Illuminate\Support\Facades\Schema::hasTable('dispensing_records')) {
                $dispenses = \App\Models\DispensingRecord::whereHas('prescriptionItem')
                    ->with('prescriptionItem:id,prescription_id,medication_name')
                    ->get();

                foreach ($dispenses as $d) {
                    $rxItemId = (int) $d->prescription_item_id;
                    $qty      = (int) $d->quantity_dispensed;
                    $dispensedByRxItemId[$rxItemId] = ($dispensedByRxItemId[$rxItemId] ?? 0) + $qty;

                    $name = $d->prescriptionItem?->medication_name;
                    $rxId = $d->prescriptionItem?->prescription_id;
                    if ($name) {
                        $key = strtolower(trim($name));
                        $dispensedByName[$key] = ($dispensedByName[$key] ?? 0) + $qty;
                        if ($rxId) {
                            $rxNameKey = $rxId . '|' . $key;
                            $dispensedByRxAndName[$rxNameKey] = ($dispensedByRxAndName[$rxNameKey] ?? 0) + $qty;
                        }
                    }
                }
            }

            // Sum POS/Transaction deductions, preventing duplicate deduction if already dispensed
            $hasChargeStatusCol = \Illuminate\Support\Facades\Schema::hasColumn('pharmacy_pos_transactions', 'charge_status');
            $hasDispSnapCol     = \Illuminate\Support\Facades\Schema::hasColumn('pharmacy_pos_transactions', 'dispensing_status_snapshot');

            $posItems = \App\Models\PharmacyPosTransactionItem::with('transaction:id,prescription_id,status,charge_status,dispensing_status_snapshot')
                ->whereHas('transaction', function ($q) use ($hasChargeStatusCol, $hasDispSnapCol) {
                    $q->where(function ($mainQ) use ($hasChargeStatusCol, $hasDispSnapCol) {
                        // 1. Active completed transactions (excluding billing-only Pending Dispensing pre-charges)
                        $mainQ->where(function ($activeQ) use ($hasChargeStatusCol, $hasDispSnapCol) {
                            $activeQ->where('status', \App\Models\PharmacyPosTransaction::STATUS_COMPLETED);
                            if ($hasChargeStatusCol) {
                                $activeQ->where(function ($sq) {
                                    $sq->whereNull('charge_status')
                                       ->orWhere('charge_status', '!=', \App\Models\PharmacyPosTransaction::CHARGE_CANCELLED);
                                });
                            }
                            if ($hasDispSnapCol) {
                                $activeQ->where(function ($dq) {
                                    $dq->whereNull('dispensing_status_snapshot')
                                       ->orWhere('dispensing_status_snapshot', '!=', 'Pending Dispensing');
                                });
                            }
                        });

                        // 2. Financially cancelled charges where medication was ALREADY dispensed/consumed
                        // (Do not automatically restore physical stock unless a Physical Medication Return adjustment is recorded)
                        if ($hasDispSnapCol) {
                            $mainQ->orWhere(function ($dispCancelledQ) {
                                $dispCancelledQ->where('dispensing_status_snapshot', 'Dispensed');
                            });
                        }
                    });
                })->get(['id', 'pharmacy_pos_transaction_id', 'prescription_item_id', 'medicine_code', 'medication_name', 'quantity']);

            $deductionsByCode      = [];
            $deductionsByName      = [];
            $posAccountedForRxItem = [];
            $posAccountedForRxName = [];

            foreach ($posItems as $sale) {
                $qty      = (int) $sale->quantity;
                $rxItemId = $sale->prescription_item_id ? (int) $sale->prescription_item_id : null;
                $rxId     = $sale->transaction?->prescription_id ? (int) $sale->transaction->prescription_id : null;
                $nameKey  = ! empty($sale->medication_name) ? strtolower(trim($sale->medication_name)) : '';
                $rxNameKey = ($rxId && $nameKey !== '') ? ($rxId . '|' . $nameKey) : null;

                if ($rxItemId && isset($dispensedByRxItemId[$rxItemId])) {
                    // Prevent double deduction by prescription_item_id
                    $alreadyDispensed = $dispensedByRxItemId[$rxItemId];
                    $prevPosForRxItem = $posAccountedForRxItem[$rxItemId] ?? 0;
                    $newPosTotal      = $prevPosForRxItem + $qty;
                    $posAccountedForRxItem[$rxItemId] = $newPosTotal;

                    $effectivePosQty = max(0, $newPosTotal - max($alreadyDispensed, $prevPosForRxItem));
                } elseif ($rxNameKey && isset($dispensedByRxAndName[$rxNameKey])) {
                    // Prevent double deduction when linked by prescription_id + medication_name
                    $alreadyDispensed = $dispensedByRxAndName[$rxNameKey];
                    $prevPosForRxName = $posAccountedForRxName[$rxNameKey] ?? 0;
                    $newPosTotal      = $prevPosForRxName + $qty;
                    $posAccountedForRxName[$rxNameKey] = $newPosTotal;

                    $effectivePosQty = max(0, $newPosTotal - max($alreadyDispensed, $prevPosForRxName));
                } else {
                    $effectivePosQty = $qty;
                }

                if ($effectivePosQty <= 0) {
                    continue;
                }

                if (! empty($sale->medicine_code)) {
                    $codeKey = strtolower(trim($sale->medicine_code));
                    $deductionsByCode[$codeKey] = ($deductionsByCode[$codeKey] ?? 0) + $effectivePosQty;
                }
                if ($nameKey !== '') {
                    $deductionsByName[$nameKey] = ($deductionsByName[$nameKey] ?? 0) + $effectivePosQty;
                }
            }

            // Sum persisted stock adjustments and restocks
            $adjustmentsByCode = [];
            $adjustmentsByName = [];
            $latestLotByCode = [];
            $latestExpiryByCode = [];
            $knownCodes = [];
            $knownNames = [];

            if (\Illuminate\Support\Facades\Schema::hasTable('pharmacy_stock_adjustments')) {
                $adjustments = \App\Models\PharmacyStockAdjustment::orderBy('adjusted_at', 'asc')->get();
                foreach ($adjustments as $adj) {
                    // 'Charge Cancellation Restoration' and 'POS Dispensing / Sale' are audit-trail entries whose
                    // deductions are already accounted for in active $posItems above; skip adding delta twice.
                    if (in_array($adj->adjustment_type, ['Charge Cancellation Restoration', 'POS Dispensing / Sale', 'Inpatient Dispensing / Charge'], true)) {
                        continue;
                    }
                    $delta = (int) $adj->quantity_delta;
                    if (! empty($adj->medicine_code)) {
                        $cKey = strtolower(trim($adj->medicine_code));
                        $adjustmentsByCode[$cKey] = ($adjustmentsByCode[$cKey] ?? 0) + $delta;
                        if (! empty($adj->lot_number)) {
                            $latestLotByCode[$cKey] = $adj->lot_number;
                        }
                        if (! empty($adj->expiry_date)) {
                            $latestExpiryByCode[$cKey] = is_string($adj->expiry_date) ? $adj->expiry_date : $adj->expiry_date->format('Y-m-d');
                        }
                    }
                    if (! empty($adj->medication_name)) {
                        $nKey = strtolower(trim($adj->medication_name));
                        $adjustmentsByName[$nKey] = ($adjustmentsByName[$nKey] ?? 0) + $delta;
                    }
                }
            }

            // Adjust each item in the catalog
            foreach ($catalog as $idx => $item) {
                // Track known items
                if (! empty($item->code)) {
                    $knownCodes[strtolower(trim($item->code))] = true;
                }
                $knownNames[strtolower(trim($item->medicationName))] = true;

                // If this item was explicitly overridden for a unit test, preserve it
                if (isset(self::$overrides[$item->code]) || isset(self::$overrides[$item->medicationName])) {
                    continue;
                }

                $totalDeducted = 0;
                $codeKey = ! empty($item->code) ? strtolower(trim($item->code)) : null;
                $nameKey = strtolower(trim($item->medicationName));

                if ($codeKey && isset($deductionsByCode[$codeKey])) {
                    $totalDeducted += $deductionsByCode[$codeKey];
                } elseif (isset($deductionsByName[$nameKey])) {
                    $totalDeducted += $deductionsByName[$nameKey];
                }

                // Add dispensing deductions if applicable
                if (isset($dispensedByName[$nameKey])) {
                    $totalDeducted += $dispensedByName[$nameKey];
                }

                // Add adjustments (positive for restocks, negative for damage/recounts)
                $adjDelta = 0;
                if ($codeKey && isset($adjustmentsByCode[$codeKey])) {
                    $adjDelta = $adjustmentsByCode[$codeKey];
                } elseif (isset($adjustmentsByName[$nameKey])) {
                    $adjDelta = $adjustmentsByName[$nameKey];
                }

                $newLot = ($codeKey && isset($latestLotByCode[$codeKey])) ? $latestLotByCode[$codeKey] : $item->lotNumber;
                $newExpiry = ($codeKey && isset($latestExpiryByCode[$codeKey])) ? $latestExpiryByCode[$codeKey] : $item->expiryDate;

                if ($totalDeducted > 0 || $adjDelta !== 0 || $newLot !== $item->lotNumber) {
                    $newQty = max(0, $item->availableQuantity - $totalDeducted + $adjDelta);
                    $catalog[$idx] = new MedicationStockData(
                        medicationName: $item->medicationName,
                        availableQuantity: $newQty,
                        lotNumber: $newLot,
                        expiryDate: $newExpiry,
                        isAvailable: ($newQty > 0) && (! empty($newExpiry) ? strtotime($newExpiry) >= strtotime(date('Y-m-d')) : true),
                        errorMessage: $item->errorMessage,
                        code: $item->code,
                        genericName: $item->genericName,
                        brandName: $item->brandName,
                        category: $item->category,
                        strength: $item->strength,
                        dosageForm: $item->dosageForm,
                        unit: $item->unit,
                        unitPrice: $item->unitPrice,
                        reorderLevel: $item->reorderLevel,
                        barcode: $item->barcode,
                        requiresPrescription: $item->requiresPrescription,
                        isDiscountEligible: $item->isDiscountEligible,
                        productId: $item->productId,
                    );
                }
            }

            return $catalog;
        } catch (\Throwable) {
            return $catalog;
        }
    }

    /**
     * Record a persistent stock adjustment or restock event.
     */
    public function recordStockAdjustment(
        string $medicationName,
        int $quantityDelta,
        string $adjustmentType = \App\Models\PharmacyStockAdjustment::TYPE_RESTOCK,
        ?string $medicineCode = null,
        ?string $lotNumber = null,
        ?string $expiryDate = null,
        ?string $reason = null,
        ?int $adjustedBy = null
    ): \App\Models\PharmacyStockAdjustment {
        $currentCatalog = $this->getAllMedicationStock();
        $currItem = null;
        foreach ($currentCatalog as $it) {
            if (($medicineCode && strcasecmp($it->code ?? '', $medicineCode) === 0) || strcasecmp($it->medicationName, $medicationName) === 0) {
                $currItem = $it;
                break;
            }
        }
        $prevQty = $currItem ? $currItem->availableQuantity : 0;
        $newQty = max(0, $prevQty + $quantityDelta);

        $code = $medicineCode ?: ($currItem?->code ?: ('MED-' . strtoupper(substr(md5($medicationName), 0, 4))));
        $lot = $lotNumber ?: ($currItem?->lotNumber ?: ('LOT-' . date('Y') . '-' . rand(100, 999)));
        $exp = $expiryDate ?: ($currItem?->expiryDate ?: date('Y-m-d', strtotime('+1 year')));

        $seq = \App\Models\PharmacyStockAdjustment::count() + 1;
        do {
            $adjNo = 'ADJ-' . date('Ym') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (\App\Models\PharmacyStockAdjustment::where('adjustment_no', $adjNo)->exists());

        return \App\Models\PharmacyStockAdjustment::create([
            'adjustment_no'     => $adjNo,
            'medicine_code'     => $code,
            'medication_name'   => $currItem?->medicationName ?: $medicationName,
            'lot_number'        => $lot,
            'expiry_date'       => $exp,
            'adjustment_type'   => $adjustmentType,
            'quantity_delta'    => $quantityDelta,
            'previous_quantity' => $prevQty,
            'new_quantity'      => $newQty,
            'reason'            => $reason ?: 'Stock updated via Stock Monitoring workspace.',
            'adjusted_by'       => $adjustedBy ?: auth()->id(),
            'adjusted_at'       => now(),
        ]);
    }
}
