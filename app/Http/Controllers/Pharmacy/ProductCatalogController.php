<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PharmacyCategory;
use App\Models\PharmacyPriceAdjustment;
use App\Models\PharmacyPriceHistory;
use App\Models\PharmacyProduct;
use App\Models\PharmacyStockAdjustment;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use App\Services\Pharmacy\PharmacySkuGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductCatalogController extends Controller
{
    public function __construct(
        protected MedicationStockProviderInterface $stockProvider
    ) {}

    /**
     * Display the centralized Pharmacy Product Catalog workspace under Inventory.
     * Includes integrated pricing overview and pending pricing workflow queue.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user || (! $user->hasPermission('pms.products.view') && ! in_array($user->role, ['super_admin', 'admin', 'pharmacist'], true))) {
            abort(403, 'Unauthorized access to Pharmacy Product Catalog.');
        }

        // Sync scheduled prices that have reached their effective date
        PharmacyProduct::where('pricing_status', PharmacyProduct::PRICING_SCHEDULED)
            ->get()
            ->each(fn (PharmacyProduct $p) => $p->syncEffectiveScheduledPrices());

        $query = PharmacyProduct::query()->with([
            'createdByUser:id,name',
            'priceAdjustments' => fn ($q) => $q->with([
                'requestedByUser:id,name',
                'reviewedByUser:id,name',
                'implementedByUser:id,name',
            ])->latest('id'),
        ]);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('sku', 'like', "%{$search}%")
                  ->orWhere('medication_name', 'like', "%{$search}%")
                  ->orWhere('generic_name', 'like', "%{$search}%")
                  ->orWhere('brand_name', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%")
                  ->orWhere('manufacturer', 'like', "%{$search}%")
                  ->orWhere('supplier', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('pricing_status')) {
            $query->where('pricing_status', $request->input('pricing_status'));
        }

        $products = $query->orderBy('sku')->paginate(10, ['*'], 'catalog_page')->withQueryString();

        // Map live inventory & batch quantities from stock provider (read-only display)
        $liveStockList = $this->stockProvider->getAllMedicationStock();
        $stockByCode   = [];
        $stockByName   = [];
        foreach ($liveStockList as $stockItem) {
            if (! empty($stockItem->code)) {
                $stockByCode[strtolower(trim($stockItem->code))] = $stockItem;
            }
            $stockByName[strtolower(trim($stockItem->medicationName))] = $stockItem;
        }

        $categories = $this->getActiveCategoryNames();

        // Open pricing workflow items (Pending Approval / Approved awaiting Super Admin / Scheduled)
        $openPriceAdjustments = PharmacyPriceAdjustment::with([
            'product:id,sku,medication_name,generic_name,approved_selling_price',
            'requestedByUser:id,name',
            'reviewedByUser:id,name',
            'implementedByUser:id,name',
        ])
            ->whereIn('status', [
                PharmacyPriceAdjustment::STATUS_PENDING_APPROVAL,
                PharmacyPriceAdjustment::STATUS_APPROVED,
                PharmacyPriceAdjustment::STATUS_SCHEDULED,
            ])
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        // ── SECTION 2 DATA: Product Pricing Management ──
        $pricingQuery = PharmacyProduct::query();
        if ($pricingSearch = trim((string) $request->input('pricing_search', ''))) {
            $pricingQuery->where(function ($q) use ($pricingSearch) {
                $q->where('sku', 'like', "%{$pricingSearch}%")
                  ->orWhere('medication_name', 'like', "%{$pricingSearch}%")
                  ->orWhere('generic_name', 'like', "%{$pricingSearch}%")
                  ->orWhere('brand_name', 'like', "%{$pricingSearch}%")
                  ->orWhere('category', 'like', "%{$pricingSearch}%");
            });
        }
        $pricingProducts = $pricingQuery->orderBy('sku')->paginate(10, ['*'], 'pricing_page')->withQueryString();
        $allProducts     = PharmacyProduct::orderBy('medication_name')->get();
        $selectedProduct = $request->filled('product_id') ? PharmacyProduct::find((int) $request->input('product_id')) : null;
        $adjustmentTypes = PharmacyPriceHistory::ADJUSTMENT_TYPES;

        $canAdjustPricing = $user->hasAnyRole(['pharmacist', 'admin', 'super_admin']) && (
            $user->hasPermission('pms.pricing.manage')
            || $user->hasPermission('pms.pricing.request')
            || $user->hasPermission('pms.pricing.implement')
        );

        $summary = [
            'total_products'           => PharmacyProduct::count(),
            'active_products'          => PharmacyProduct::where('status', PharmacyProduct::STATUS_ACTIVE)->count(),
            'inactive_products'        => PharmacyProduct::where('status', PharmacyProduct::STATUS_INACTIVE)->count(),
            'pending_approval_prices'  => PharmacyPriceAdjustment::where('status', PharmacyPriceAdjustment::STATUS_PENDING_APPROVAL)->count(),
            'ready_for_implementation' => PharmacyPriceAdjustment::where('status', PharmacyPriceAdjustment::STATUS_APPROVED)->count(),
            'scheduled_prices'         => PharmacyPriceAdjustment::where('status', PharmacyPriceAdjustment::STATUS_SCHEDULED)->count(),
            'total_price_adjustments'  => PharmacyPriceHistory::count(),
            'price_increases'          => PharmacyPriceHistory::where('adjustment_type', PharmacyPriceHistory::TYPE_INCREASE)->count(),
            'price_decreases'          => PharmacyPriceHistory::where('adjustment_type', PharmacyPriceHistory::TYPE_DECREASE)->count(),
            'price_corrections'        => PharmacyPriceHistory::where('adjustment_type', PharmacyPriceHistory::TYPE_CORRECTION)->count(),
        ];

        $nextAutoSku = $this->generateNextSku();

        return view('pharmacy.products.index', compact(
            'products',
            'stockByCode',
            'stockByName',
            'categories',
            'openPriceAdjustments',
            'pricingProducts',
            'allProducts',
            'selectedProduct',
            'adjustmentTypes',
            'canAdjustPricing',
            'nextAutoSku',
            'summary'
        ));
    }

    /**
     * Default preview placeholder for standardized SKU format:
     * MED-{MEDICINE}-{STRENGTH}{FORM}-{PACKSIZE}
     */
    protected function generateNextSku(): string
    {
        return 'MED-PARA-500TAB-10';
    }

    /**
     * Retrieve active medicine category names from `pharmacy_categories` (falling back to distinct `pharmacy_products.category` if needed).
     */
    protected function getActiveCategoryNames(): Collection
    {
        if (Schema::hasTable('pharmacy_categories')) {
            return PharmacyCategory::active()
                ->orderBy('name')
                ->pluck('name')
                ->filter()
                ->values();
        }

        return PharmacyProduct::select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->filter()
            ->values();
    }

    /**
     * Store a new Pharmacy medicine category immediately (case-insensitive duplicate protection).
     */
    public function storeCategory(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('pms.products.create')) {
            abort(403, 'You do not have permission to add medicine categories.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
        ], [
            'name.required' => 'Category Name is required.',
            'name.min'      => 'Category Name must be at least 2 characters.',
            'name.max'      => 'Category Name may not exceed 80 characters.',
        ]);

        $cleanName = trim(preg_replace('/\s+/', ' ', $validated['name']));
        $lowerName = strtolower($cleanName);

        $existing = PharmacyCategory::whereRaw('LOWER(name) = ?', [$lowerName])->first();
        if ($existing) {
            $msg = $existing->is_active
                ? "Category [{$existing->name}] already exists."
                : "Category [{$existing->name}] already exists (currently inactive).";

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $msg,
                    'errors'  => ['name' => [$msg]],
                ], 422);
            }

            return back()->withErrors(['name' => $msg])->withInput();
        }

        $category = PharmacyCategory::create([
            'name'       => $cleanName,
            'is_active'  => true,
            'created_by' => $user->id,
        ]);

        try {
            ActivityLog::create([
                'user_id'     => $user->id,
                'action'      => 'Pharmacy Medicine Category Created',
                'module'      => 'Pharmacy - Product Catalog',
                'severity'    => ActivityLog::SEVERITY_INFO,
                'result'      => ActivityLog::RESULT_SUCCESS,
                'description' => "Added new medicine category [{$category->name}].",
                'ip_address'  => $request->ip(),
                'logged_at'   => now(),
            ]);
        } catch (\Throwable) {
            // Non-blocking
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id'        => $category->id,
                'name'      => $category->name,
                'is_active' => true,
                'message'   => "Category [{$category->name}] added and selected.",
            ], 201);
        }

        return back()->with('success', "Category [{$category->name}] added.");
    }

    /**
     * Deactivate (archive) a category without deleting historical product references.
     */
    public function deactivateCategory(Request $request, PharmacyCategory $category): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('pms.products.create')) {
            abort(403, 'You do not have permission to manage medicine categories.');
        }

        $category->update(['is_active' => false]);

        if ($request->expectsJson()) {
            return response()->json([
                'id'        => $category->id,
                'name'      => $category->name,
                'is_active' => false,
                'message'   => "Category [{$category->name}] deactivated. Existing products remain intact.",
            ]);
        }

        return back()->with('success', "Category [{$category->name}] deactivated.");
    }

    /**
     * Prevent deleting categories already assigned to products.
     */
    public function destroyCategory(Request $request, PharmacyCategory $category): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('pms.products.create')) {
            abort(403, 'You do not have permission to delete medicine categories.');
        }

        if ($category->isAssignedToProducts()) {
            $msg = "Category [{$category->name}] is assigned to existing products and cannot be deleted. Deactivate it instead.";
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'errors' => ['category' => [$msg]]], 422);
            }
            return back()->withErrors(['category' => $msg]);
        }

        $name = $category->name;
        $category->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => "Unused category [{$name}] deleted."]);
        }

        return back()->with('success', "Unused category [{$name}] deleted.");
    }

    /**
     * Dedicated "Add New Medicine" registration page (Products & Pricing section).
     */
    public function create(Request $request): View
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('pms.products.create')) {
            abort(403, 'You do not have permission to register new pharmacy products.');
        }

        $categories = $this->getActiveCategoryNames();

        $nextAutoSku = $this->generateNextSku();

        return view('pharmacy.products.create', compact('categories', 'nextAutoSku'));
    }

    /**
     * Register a new medicine/product in the Product Catalog.
     * Creating a catalog entry does NOT automatically increase stock quantity,
     * create a purchase order, create a receiving record, or generate a POS transaction.
     * Authorized Pharmacy users register medicines immediately as Active with 0 initial stock.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('pms.products.create')) {
            abort(403, 'You do not have permission to register new pharmacy products.');
        }

        $validated = $request->validate([
            'sku'                          => ['nullable', 'string', 'max:64'],
            'generic_name'                 => ['required', 'string', 'max:180'],
            'brand_name'                   => ['nullable', 'string', 'max:180'],
            'medication_name'              => ['nullable', 'string', 'max:180'],
            'category'                     => ['required', 'string', 'max:80'],
            'barcode'                      => ['nullable', 'string', 'max:64', 'unique:pharmacy_products,barcode'],
            'manufacturer'                 => ['nullable', 'string', 'max:180'],
            'supplier'                     => ['nullable', 'string', 'max:180'],
            'strength'                     => ['required', 'string', 'max:80'],
            'dosage_form'                  => ['required', 'string', 'max:80'],
            'route_of_administration'      => ['required', 'string', 'max:80'],
            'unit'                         => ['required', 'string', 'max:40'],
            'packaging_type'               => ['nullable', 'string', 'max:80'],
            'pack_size'                    => ['nullable', 'string', 'max:60'],
            'description'                  => ['nullable', 'string', 'max:1000'],
            'storage_requirements'         => ['nullable', 'string', 'max:180'],
            'min_stock_level'              => ['nullable', 'integer', 'min:0', 'max:100000'],
            'reorder_level'                => ['required', 'integer', 'min:0', 'max:100000'],
            'stock_tracking_unit'          => ['nullable', 'string', 'max:40'],
            'requires_batch_tracking'      => ['nullable', 'boolean'],
            'requires_expiration_tracking' => ['nullable', 'boolean'],
            'requires_prescription'        => ['nullable', 'boolean'],
            'is_discount_eligible'         => ['nullable', 'boolean'],
            'acquisition_cost'             => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'approved_selling_price'       => ['required_without:proposed_selling_price', 'nullable', 'numeric', 'min:0.01', 'max:999999.99'],
            'proposed_selling_price'       => ['required_without:approved_selling_price', 'nullable', 'numeric', 'min:0.01', 'max:999999.99'],
            'initial_status'               => ['nullable', 'string', Rule::in([
                PharmacyProduct::STATUS_ACTIVE,
                PharmacyProduct::STATUS_DRAFT,
                PharmacyProduct::STATUS_PENDING_APPROVAL,
            ])],
        ]);

        $genericName = trim($validated['generic_name']);
        $brandName   = trim((string) ($validated['brand_name'] ?? ''));
        $strength    = trim($validated['strength']);
        $dosageForm  = trim($validated['dosage_form']);
        $rawPackSize = trim((string) ($validated['pack_size'] ?? '1'));
        $packSize    = $rawPackSize !== '' ? $rawPackSize : '1';

        $normalizedStrength = PharmacySkuGenerator::normalizeStrength($strength);
        $normalizedForm     = PharmacySkuGenerator::abbreviateDosageForm($dosageForm);
        $normalizedPackSize = PharmacySkuGenerator::normalizePackSize($packSize);
        $canonicalBaseSku   = PharmacySkuGenerator::generate($genericName, $strength, $dosageForm, $packSize);
        $submittedSku       = strtoupper(trim((string) ($validated['sku'] ?? '')));

        // Prevent duplicate product registration by normalized composite medication identity
        $existingSameGeneric = PharmacyProduct::query()
            ->whereRaw('LOWER(generic_name) = ?', [strtolower($genericName)])
            ->get();

        $duplicateProduct = $existingSameGeneric->first(function (PharmacyProduct $existing) use (
            $brandName,
            $normalizedStrength,
            $normalizedForm,
            $normalizedPackSize
        ): bool {
            return strtolower(trim((string) ($existing->brand_name ?? ''))) === strtolower($brandName)
                && PharmacySkuGenerator::normalizeStrength($existing->strength) === $normalizedStrength
                && PharmacySkuGenerator::abbreviateDosageForm($existing->dosage_form) === $normalizedForm
                && PharmacySkuGenerator::normalizePackSize($existing->pack_size) === $normalizedPackSize;
        });

        if ($duplicateProduct) {
            return redirect()->back()
                ->withInput()
                ->withErrors([
                    'sku'          => "Duplicate SKU [{$duplicateProduct->sku}]: A medicine with the same Generic Name, Strength, Dosage Form, and Pack Size already exists.",
                    'generic_name' => 'Duplicate product detected: A product with the same Generic Name, Brand Name, Strength, Dosage Form, and Pack Size is already registered in the catalog.',
                ]);
        }

        // If an explicit custom SKU was submitted (different from the auto-generated preview), validate uniqueness directly
        $useCustomSku = $submittedSku !== '' && $submittedSku !== $canonicalBaseSku;
        if ($useCustomSku && PharmacySkuGenerator::skuExists($submittedSku)) {
            return redirect()->back()
                ->withInput()
                ->withErrors([
                    'sku' => "The SKU [{$submittedSku}] has already been taken.",
                ]);
        }

        $resolvedSku = $useCustomSku
            ? $submittedSku
            : PharmacySkuGenerator::generateUnique($genericName, $strength, $dosageForm, $packSize);

        $displayMedicationName = ! empty($validated['medication_name'])
            ? trim($validated['medication_name'])
            : ($brandName !== '' ? trim("{$brandName} ({$genericName} {$strength} {$dosageForm})") : trim("{$genericName} {$strength} {$dosageForm}"));

        if (PharmacyProduct::whereRaw('LOWER(medication_name) = ?', [strtolower($displayMedicationName)])->exists()) {
            $displayMedicationName = $brandName !== ''
                ? "{$brandName} ({$genericName} {$strength} {$dosageForm}) [{$resolvedSku}]"
                : "{$genericName} {$strength} {$dosageForm} [{$resolvedSku}]";
        }

        // Immediate Active registration by default (unless legacy callers explicitly request Draft/Pending Approval)
        $explicitInitial = $validated['initial_status'] ?? null;
        $isLegacyDraft   = in_array($explicitInitial, [
            PharmacyProduct::STATUS_DRAFT,
            PharmacyProduct::STATUS_PENDING_APPROVAL,
        ], true);

        $enteredPrice = isset($validated['approved_selling_price']) && $validated['approved_selling_price'] !== null
            ? round((float) $validated['approved_selling_price'], 2)
            : round((float) $validated['proposed_selling_price'], 2);

        $reorderLevel  = (int) $validated['reorder_level'];
        $minStockLevel = isset($validated['min_stock_level']) && $validated['min_stock_level'] !== null
            ? (int) $validated['min_stock_level']
            : max(0, (int) floor($reorderLevel / 2));

        $now = now();

        $cleanCategory = trim($validated['category']);
        if (Schema::hasTable('pharmacy_categories') && $cleanCategory !== '') {
            $existingCat = PharmacyCategory::whereRaw('LOWER(name) = ?', [strtolower($cleanCategory)])->first();
            if ($existingCat) {
                $cleanCategory = $existingCat->name;
            } else {
                PharmacyCategory::create([
                    'name'       => $cleanCategory,
                    'is_active'  => true,
                    'created_by' => $user->id,
                ]);
            }
        }

        $product = DB::transaction(function () use (
            $validated,
            $user,
            $useCustomSku,
            $resolvedSku,
            $genericName,
            $brandName,
            $cleanCategory,
            $strength,
            $dosageForm,
            $packSize,
            $displayMedicationName,
            $isLegacyDraft,
            $explicitInitial,
            $enteredPrice,
            $reorderLevel,
            $minStockLevel,
            $now
        ) {
            $finalSku = $useCustomSku
                ? $resolvedSku
                : PharmacySkuGenerator::generateUnique($genericName, $strength, $dosageForm, $packSize, null, true);

            return PharmacyProduct::create([
                'sku'                          => $finalSku,
                'medication_name'              => $displayMedicationName,
                'generic_name'                 => $genericName,
                'brand_name'                   => $brandName !== '' ? $brandName : null,
                'category'                     => $cleanCategory,
                'barcode'                      => ! empty($validated['barcode']) ? trim($validated['barcode']) : null,
                'manufacturer'                 => ! empty($validated['manufacturer']) ? trim($validated['manufacturer']) : null,
                'supplier'                     => ! empty($validated['supplier']) ? trim($validated['supplier']) : null,
                'strength'                     => $strength,
                'dosage_form'                  => $dosageForm,
                'route_of_administration'      => trim($validated['route_of_administration']),
                'unit'                         => strtolower(trim($validated['unit'])),
                'packaging_type'               => ! empty($validated['packaging_type']) ? trim($validated['packaging_type']) : 'Standard',
                'pack_size'                    => $packSize !== '' ? $packSize : '1',
                'description'                  => $validated['description'] ?? null,
                'storage_requirements'         => ! empty($validated['storage_requirements']) ? trim($validated['storage_requirements']) : 'Store at room temperature not exceeding 30°C',
                'min_stock_level'              => $minStockLevel,
                'reorder_level'                => $reorderLevel,
                'stock_tracking_unit'          => ! empty($validated['stock_tracking_unit']) ? strtolower(trim($validated['stock_tracking_unit'])) : strtolower(trim($validated['unit'])),
                'requires_batch_tracking'      => array_key_exists('requires_batch_tracking', $validated) ? (bool) $validated['requires_batch_tracking'] : true,
                'requires_expiration_tracking' => array_key_exists('requires_expiration_tracking', $validated) ? (bool) $validated['requires_expiration_tracking'] : true,
                'requires_prescription'        => (bool) ($validated['requires_prescription'] ?? false),
                'is_discount_eligible'         => array_key_exists('is_discount_eligible', $validated) ? (bool) $validated['is_discount_eligible'] : true,
                'acquisition_cost'             => round((float) $validated['acquisition_cost'], 2),
                'proposed_selling_price'       => $enteredPrice,
                'approved_selling_price'       => $isLegacyDraft ? 0.00 : $enteredPrice,
                'price_effective_date'         => $isLegacyDraft ? null : $now->toDateString(),
                'pricing_status'               => $isLegacyDraft ? PharmacyProduct::PRICING_DRAFT : PharmacyProduct::PRICING_ACTIVE,
                'status'                       => $isLegacyDraft ? $explicitInitial : PharmacyProduct::STATUS_ACTIVE,
                'is_base_catalog'              => false,
                'created_by'                   => $user->id,
                'approved_by'                  => $isLegacyDraft ? null : $user->id,
                'approved_at'                  => $isLegacyDraft ? null : $now,
                'activated_by'                 => $isLegacyDraft ? null : $user->id,
                'activated_at'                 => $isLegacyDraft ? null : $now,
            ]);
        });

        try {
            ActivityLog::create([
                'user_id'     => $user->id,
                'action'      => 'Product Registered in Catalog',
                'module'      => 'Pharmacy - Product Catalog',
                'severity'    => ActivityLog::SEVERITY_INFO,
                'result'      => ActivityLog::RESULT_SUCCESS,
                'description' => "Registered product [{$product->sku}] {$product->medication_name} (Status: {$product->status}, Price: ₱" . number_format((float) $product->approved_selling_price, 2) . "). Initial stock = 0.",
                'ip_address'  => $request->ip(),
                'logged_at'   => now(),
            ]);
        } catch (\Throwable) {
            // Non-blocking
        }

        if ($request->input('return_to') === 'products') {
            return redirect()
                ->route('pharmacy.products.index')
                ->with('success', "Medicine [{$product->sku}] {$product->medication_name} registered as Active with 0 initial stock.");
        }

        return redirect()
            ->route('pharmacy.products.show', $product->id)
            ->with('success', "Product [{$product->sku}] {$product->medication_name} registered ({$product->status}) with 0 initial stock.");
    }

    /**
     * Display full Product Details, Integrated Pricing Governance, Inventory/Batch View,
     * and embedded Price Change History tab/section.
     */
    public function show(Request $request, PharmacyProduct $product): View
    {
        $user = $request->user();
        if (! $user || (! $user->hasPermission('pms.products.view') && ! in_array($user->role, ['super_admin', 'admin', 'pharmacist'], true))) {
            abort(403, 'Unauthorized access to Pharmacy Product details.');
        }

        $product->syncEffectiveScheduledPrices();
        $product->load([
            'createdByUser:id,name',
            'activatedByUser:id,name',
            'deactivatedByUser:id,name',
            'priceAdjustments.requestedByUser:id,name',
            'priceAdjustments.reviewedByUser:id,name',
            'priceAdjustments.implementedByUser:id,name',
        ]);

        // Filtered Price Change History for this product
        $historyQuery = PharmacyPriceHistory::where('pharmacy_product_id', $product->id)
            ->with([
                'adjustment:id,request_no,requested_by,implemented_at',
                'adjustment.requestedByUser:id,name',
                'approvedByUser:id,name',
                'implementedByUser:id,name',
            ]);

        if ($request->filled('history_from')) {
            $historyQuery->whereDate('effective_date', '>=', $request->input('history_from'));
        }
        if ($request->filled('history_to')) {
            $historyQuery->whereDate('effective_date', '<=', $request->input('history_to'));
        }
        if ($request->filled('history_status')) {
            $historyQuery->where('change_status', $request->input('history_status'));
        }

        $filteredHistories = $historyQuery
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->get();

        // Resolve live stock & batch information (read-only)
        $liveStockItem = null;
        foreach ($this->stockProvider->getAllMedicationStock() as $item) {
            if (
                (! empty($item->code) && strcasecmp($item->code, $product->sku) === 0)
                || strcasecmp($item->medicationName, $product->medication_name) === 0
            ) {
                $liveStockItem = $item;
                break;
            }
        }

        $stockAdjustments = PharmacyStockAdjustment::where('medicine_code', $product->sku)
            ->orWhere('medication_name', $product->medication_name)
            ->with('adjustedByUser:id,name')
            ->orderByDesc('adjusted_at')
            ->limit(25)
            ->get();

        return view('pharmacy.products.show', compact(
            'product',
            'filteredHistories',
            'liveStockItem',
            'stockAdjustments'
        ));
    }

    /**
     * Update product identification, medication information, storage thresholds, and acquisition cost.
     * Ordinary product editing can update acquisition_cost independently,
     * and NEVER silently overwrites approved_selling_price or completed price history records.
     */
    public function update(Request $request, PharmacyProduct $product): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (! $user->hasPermission('pms.products.update') && ! $user->hasPermission('pms.products.edit'))) {
            abort(403, 'You do not have permission to update pharmacy product information.');
        }

        $validated = $request->validate([
            'sku'                          => ['nullable', 'string', 'max:64', Rule::unique('pharmacy_products', 'sku')->ignore($product->id)],
            'generic_name'                 => ['required', 'string', 'max:180'],
            'brand_name'                   => ['nullable', 'string', 'max:180'],
            'medication_name'              => ['required', 'string', 'max:180'],
            'category'                     => ['required', 'string', 'max:80'],
            'barcode'                      => ['nullable', 'string', 'max:64', Rule::unique('pharmacy_products', 'barcode')->ignore($product->id)],
            'manufacturer'                 => ['nullable', 'string', 'max:180'],
            'supplier'                     => ['nullable', 'string', 'max:180'],
            'strength'                     => ['required', 'string', 'max:80'],
            'dosage_form'                  => ['required', 'string', 'max:80'],
            'route_of_administration'      => ['required', 'string', 'max:80'],
            'unit'                         => ['required', 'string', 'max:40'],
            'packaging_type'               => ['nullable', 'string', 'max:80'],
            'pack_size'                    => ['nullable', 'string', 'max:60'],
            'description'                  => ['nullable', 'string', 'max:1000'],
            'storage_requirements'         => ['nullable', 'string', 'max:180'],
            'min_stock_level'              => ['required', 'integer', 'min:0', 'max:100000'],
            'reorder_level'                => ['required', 'integer', 'min:0', 'max:100000'],
            'stock_tracking_unit'          => ['nullable', 'string', 'max:40'],
            'acquisition_cost'             => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'requires_batch_tracking'      => ['nullable', 'boolean'],
            'requires_expiration_tracking' => ['nullable', 'boolean'],
            'requires_prescription'        => ['nullable', 'boolean'],
            'is_discount_eligible'         => ['nullable', 'boolean'],
        ]);

        $genericName = trim($validated['generic_name']);
        $brandName   = trim((string) ($validated['brand_name'] ?? ''));
        $strength    = trim($validated['strength']);
        $dosageForm  = trim($validated['dosage_form']);
        $packSize    = trim((string) ($validated['pack_size'] ?? '1'));

        $duplicateIdentity = PharmacyProduct::where('id', '!=', $product->id)
            ->whereRaw('LOWER(generic_name) = ?', [strtolower($genericName)])
            ->whereRaw('LOWER(COALESCE(brand_name, "")) = ?', [strtolower($brandName)])
            ->whereRaw('LOWER(COALESCE(strength, "")) = ?', [strtolower($strength)])
            ->whereRaw('LOWER(COALESCE(dosage_form, "")) = ?', [strtolower($dosageForm)])
            ->whereRaw('LOWER(COALESCE(pack_size, "1")) = ?', [strtolower($packSize)])
            ->exists();

        if ($duplicateIdentity) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['generic_name' => 'Duplicate product detected: Another product with the same Generic Name, Brand Name, Strength, Dosage Form, and Pack Size already exists.']);
        }

        // Preserve approved_selling_price untouched even if acquisition_cost is updated
        $newAcquisitionCost = array_key_exists('acquisition_cost', $validated) && $validated['acquisition_cost'] !== null
            ? round((float) $validated['acquisition_cost'], 2)
            : $product->acquisition_cost;

        // Preserve existing valid SKU on update unless explicitly provided
        $preservedSku = ! empty(trim((string) ($validated['sku'] ?? '')))
            ? strtoupper(trim((string) $validated['sku']))
            : $product->sku;

        $product->update([
            'sku'                          => $preservedSku,
            'medication_name'              => trim($validated['medication_name']),
            'generic_name'                 => $genericName,
            'brand_name'                   => $brandName !== '' ? $brandName : $genericName,
            'category'                     => trim($validated['category']),
            'barcode'                      => ! empty($validated['barcode']) ? trim($validated['barcode']) : null,
            'manufacturer'                 => ! empty($validated['manufacturer']) ? trim($validated['manufacturer']) : null,
            'supplier'                     => ! empty($validated['supplier']) ? trim($validated['supplier']) : null,
            'strength'                     => $strength,
            'dosage_form'                  => $dosageForm,
            'route_of_administration'      => trim($validated['route_of_administration']),
            'unit'                         => strtolower(trim($validated['unit'])),
            'packaging_type'               => ! empty($validated['packaging_type']) ? trim($validated['packaging_type']) : $product->packaging_type,
            'pack_size'                    => $packSize,
            'description'                  => $validated['description'] ?? null,
            'storage_requirements'         => ! empty($validated['storage_requirements']) ? trim($validated['storage_requirements']) : $product->storage_requirements,
            'min_stock_level'              => (int) $validated['min_stock_level'],
            'reorder_level'                => (int) $validated['reorder_level'],
            'stock_tracking_unit'          => ! empty($validated['stock_tracking_unit']) ? strtolower(trim($validated['stock_tracking_unit'])) : strtolower(trim($validated['unit'])),
            'acquisition_cost'             => $newAcquisitionCost,
            'requires_batch_tracking'      => (bool) ($validated['requires_batch_tracking'] ?? false),
            'requires_expiration_tracking' => (bool) ($validated['requires_expiration_tracking'] ?? false),
            'requires_prescription'        => array_key_exists('requires_prescription', $validated) ? (bool) $validated['requires_prescription'] : $product->requires_prescription,
            'is_discount_eligible'         => array_key_exists('is_discount_eligible', $validated) ? (bool) $validated['is_discount_eligible'] : $product->is_discount_eligible,
        ]);

        try {
            ActivityLog::create([
                'user_id'     => $user->id,
                'action'      => 'Product Catalog Updated',
                'module'      => 'Pharmacy - Product Catalog',
                'severity'    => ActivityLog::SEVERITY_INFO,
                'result'      => ActivityLog::RESULT_SUCCESS,
                'description' => "Updated catalog information for [{$product->sku}] {$product->medication_name} (Acquisition Cost: ₱" . number_format((float) $newAcquisitionCost, 2) . "). Approved selling price unchanged.",
                'ip_address'  => $request->ip(),
                'logged_at'   => now(),
            ]);
        } catch (\Throwable) {
            // Non-blocking
        }

        return redirect()
            ->route('pharmacy.products.show', $product->id)
            ->with('success', "Product [{$product->sku}] {$product->medication_name} updated. Approved selling price remains ₱" . number_format($product->getActiveSellingPrice(), 2) . ".");
    }

    /**
     * Activate or deactivate a catalog product:
     * Draft -> Pending Approval -> Active -> Inactive / Discontinued.
     */
    public function updateStatus(Request $request, PharmacyProduct $product): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        $validated = $request->validate([
            'status'              => ['required', 'string', Rule::in([
                PharmacyProduct::STATUS_DRAFT,
                PharmacyProduct::STATUS_PENDING_APPROVAL,
                PharmacyProduct::STATUS_ACTIVE,
                PharmacyProduct::STATUS_INACTIVE,
            ])],
            'deactivation_reason' => [
                Rule::requiredIf(fn () => $request->input('status') === PharmacyProduct::STATUS_INACTIVE),
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $targetStatus = $validated['status'];

        if (in_array($targetStatus, [PharmacyProduct::STATUS_ACTIVE, PharmacyProduct::STATUS_INACTIVE], true)) {
            if (! $user->hasPermission('pms.products.activate')) {
                abort(403, 'You do not have permission to activate or deactivate pharmacy products.');
            }
        } else {
            if (! $user->hasPermission('pms.products.update') && ! $user->hasPermission('pms.products.activate')) {
                abort(403, 'You do not have permission to change product status.');
            }
        }

        // Strict safeguard: product must have an active approved selling price before becoming Active in POS
        if ($targetStatus === PharmacyProduct::STATUS_ACTIVE) {
            $product->syncEffectiveScheduledPrices();
            $activeSellingPrice = $product->getActiveSellingPrice();
            if ($activeSellingPrice <= 0) {
                return redirect()->back()->withErrors([
                    'status' => "Cannot activate [{$product->sku}]: Product does not have an active approved selling price. Submit, approve, and implement a selling price first.",
                ]);
            }
        }

        $updatePayload = ['status' => $targetStatus];

        if ($targetStatus === PharmacyProduct::STATUS_ACTIVE) {
            $updatePayload['activated_by']        = $user->id;
            $updatePayload['activated_at']        = now();
            $updatePayload['approved_by']         = $product->approved_by ?: $user->id;
            $updatePayload['approved_at']         = $product->approved_at ?: now();
            $updatePayload['deactivation_reason'] = null;
        } elseif ($targetStatus === PharmacyProduct::STATUS_INACTIVE) {
            $updatePayload['deactivated_by']      = $user->id;
            $updatePayload['deactivated_at']      = now();
            $updatePayload['deactivation_reason'] = trim((string) $validated['deactivation_reason']);
        }

        $previousStatus = $product->status;
        $product->update($updatePayload);

        try {
            ActivityLog::create([
                'user_id'     => $user->id,
                'action'      => "Product Status Changed: {$targetStatus}",
                'module'      => 'Pharmacy - Product Catalog',
                'severity'    => $targetStatus === PharmacyProduct::STATUS_INACTIVE ? ActivityLog::SEVERITY_WARNING : ActivityLog::SEVERITY_INFO,
                'result'      => ActivityLog::RESULT_SUCCESS,
                'description' => "Changed product [{$product->sku}] {$product->medication_name} status from [{$previousStatus}] to [{$targetStatus}].",
                'ip_address'  => $request->ip(),
                'logged_at'   => now(),
            ]);
        } catch (\Throwable) {
            // Non-blocking
        }

        return redirect()
            ->back()
            ->with('success', "Product [{$product->sku}] status changed from [{$previousStatus}] to [{$targetStatus}].");
    }

    // ═══════════════════════════════════════════════════════════════════════
    // INTEGRATED 5-STEP PRICING WORKFLOW (Inside Product Catalog)
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * Step 1 – Pharmacy Price Change Request:
     * Authorized pharmacy staff submits a proposed selling-price change inside Product Details.
     * Submitting a request does NOT affect the active POS selling price.
     */
    public function requestPrice(Request $request, PharmacyProduct $product): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('pms.pricing.request')) {
            abort(403, 'You do not have permission to request selling-price changes.');
        }

        $validated = $request->validate([
            'proposed_acquisition_cost' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'proposed_selling_price'    => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'reason'                    => ['required', 'string', 'min:5', 'max:500'],
            'supporting_document_ref'   => ['nullable', 'string', 'max:180'],
            'requested_effective_date'  => ['required', 'date'],
        ]);

        $product->syncEffectiveScheduledPrices();

        $existingOpen = PharmacyPriceAdjustment::where('pharmacy_product_id', $product->id)
            ->whereIn('status', [
                PharmacyPriceAdjustment::STATUS_PENDING_APPROVAL,
                PharmacyPriceAdjustment::STATUS_APPROVED,
            ])
            ->first();

        if ($existingOpen) {
            return redirect()->back()
                ->withInput()
                ->withErrors([
                    'proposed_selling_price' => "Product [{$product->sku}] already has an open price change request ({$existingOpen->request_no} — {$existingOpen->status}). Complete or reject it before submitting another request.",
                ]);
        }

        $currentCost  = $product->getActiveAcquisitionCost();
        $proposedCost = isset($validated['proposed_acquisition_cost']) && $validated['proposed_acquisition_cost'] !== ''
            ? round((float) $validated['proposed_acquisition_cost'], 2)
            : $currentCost;

        $currentPrice  = $product->getActiveSellingPrice();
        $proposedPrice = round((float) $validated['proposed_selling_price'], 2);
        $priceDiff     = round($proposedPrice - $currentPrice, 2);
        $pctChange     = $currentPrice > 0
            ? round(($priceDiff / $currentPrice) * 100, 2)
            : 100.00;

        $adjustment = DB::transaction(function () use ($product, $user, $validated, $currentCost, $proposedCost, $currentPrice, $proposedPrice, $priceDiff, $pctChange) {
            $seq = PharmacyPriceAdjustment::count() + 1;
            do {
                $requestNo = 'PAJ-' . now()->format('Ym') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (PharmacyPriceAdjustment::where('request_no', $requestNo)->exists());

            $adj = PharmacyPriceAdjustment::create([
                'request_no'                => $requestNo,
                'pharmacy_product_id'       => $product->id,
                'current_acquisition_cost'  => $currentCost,
                'proposed_acquisition_cost' => $proposedCost,
                'current_selling_price'     => $currentPrice,
                'proposed_selling_price'    => $proposedPrice,
                'price_difference'          => $priceDiff,
                'percentage_change'         => $pctChange,
                'reason'                    => trim($validated['reason']),
                'supporting_document_ref'   => ! empty($validated['supporting_document_ref']) ? trim($validated['supporting_document_ref']) : null,
                'requested_effective_date'  => $validated['requested_effective_date'],
                'requested_by'              => $user->id,
                'requested_at'              => now(),
                'status'                    => PharmacyPriceAdjustment::STATUS_PENDING_APPROVAL,
            ]);

            $product->update([
                'proposed_selling_price' => $proposedPrice,
                'pricing_status'         => PharmacyProduct::PRICING_PENDING,
            ]);

            return $adj;
        });

        try {
            ActivityLog::create([
                'user_id'     => $user->id,
                'action'      => 'Price Change Requested',
                'module'      => 'Pharmacy - Product Catalog Pricing',
                'severity'    => ActivityLog::SEVERITY_INFO,
                'result'      => ActivityLog::RESULT_SUCCESS,
                'description' => "Submitted price change request [{$adjustment->request_no}] for [{$product->sku}] {$product->medication_name}: ₱" . number_format($currentPrice, 2) . " -> ₱" . number_format($proposedPrice, 2) . " (Pending Hospital Approval).",
                'ip_address'  => $request->ip(),
                'logged_at'   => now(),
            ]);
        } catch (\Throwable) {
            // Non-blocking
        }

        return redirect()
            ->route('pharmacy.products.show', $product->id)
            ->with('success', "Price change request [{$adjustment->request_no}] submitted. Active selling price remains ₱" . number_format($currentPrice, 2) . " until hospital approval and Super Admin implementation.");
    }

    /**
     * Step 2 – Hospital Approval:
     * Authorized hospital representative records paper approval for the proposed price.
     * DTCS Super Admin is NOT treated as the financial approval authority.
     */
    public function approvePrice(Request $request, PharmacyPriceAdjustment $adjustment): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('pms.pricing.approve') || $user->isSuperAdmin()) {
            abort(403, 'Unauthorized: Only designated hospital approvers may record price approval. Super Admin system privileges do not grant financial approval authority.');
        }

        if ((int) $adjustment->requested_by === (int) $user->id) {
            return redirect()->back()->withErrors([
                'approval_reference_no' => 'Separation of Duties Violation: You cannot approve a price change request that you submitted yourself.',
            ]);
        }

        if ($adjustment->status !== PharmacyPriceAdjustment::STATUS_PENDING_APPROVAL) {
            return redirect()->back()->withErrors([
                'approval_reference_no' => "Request [{$adjustment->request_no}] is currently [{$adjustment->status}] and cannot be approved.",
            ]);
        }

        $validated = $request->validate([
            'approval_reference_no' => ['required', 'string', 'min:3', 'max:100'],
            'approver_name'         => ['required', 'string', 'min:3', 'max:150'],
            'approver_position'     => ['required', 'string', 'min:2', 'max:120'],
            'approval_date'         => ['required', 'date'],
            'approval_document_ref' => ['nullable', 'string', 'max:180'],
            'approval_remarks'      => ['nullable', 'string', 'max:500'],
        ], [
            'approval_reference_no.required' => 'An approval reference number is required.',
            'approver_name.required'         => 'The approving authority name is required.',
            'approver_position.required'     => 'The approving authority position/title is required.',
        ]);

        DB::transaction(function () use ($adjustment, $user, $validated) {
            $adjustment->update([
                'approval_reference_no' => trim($validated['approval_reference_no']),
                'approver_name'         => trim($validated['approver_name']),
                'approver_position'     => trim($validated['approver_position']),
                'approval_date'         => $validated['approval_date'],
                'approval_document_ref' => ! empty($validated['approval_document_ref']) ? trim($validated['approval_document_ref']) : null,
                'approval_remarks'      => ! empty($validated['approval_remarks']) ? trim($validated['approval_remarks']) : null,
                'reviewed_by'           => $user->id,
                'reviewed_at'           => now(),
                'status'                => PharmacyPriceAdjustment::STATUS_APPROVED,
            ]);

            $adjustment->product?->update([
                'pricing_status' => PharmacyProduct::PRICING_APPROVED,
            ]);
        });

        try {
            ActivityLog::create([
                'user_id'     => $user->id,
                'action'      => 'Price Change Hospital Approval Recorded',
                'module'      => 'Pharmacy - Product Catalog Pricing',
                'severity'    => ActivityLog::SEVERITY_INFO,
                'result'      => ActivityLog::RESULT_SUCCESS,
                'description' => "Recorded hospital paper approval [{$adjustment->approval_reference_no}] by {$adjustment->approver_name} ({$adjustment->approver_position}) for request [{$adjustment->request_no}].",
                'ip_address'  => $request->ip(),
                'logged_at'   => now(),
            ]);
        } catch (\Throwable) {
            // Non-blocking
        }

        return redirect()
            ->route('pharmacy.products.show', $adjustment->pharmacy_product_id)
            ->with('success', "Hospital approval [{$adjustment->approval_reference_no}] recorded for [{$adjustment->request_no}]. Ready for DTCS Super Admin implementation.");
    }

    /**
     * Reject a pending or unimplemented price change request.
     */
    public function rejectPrice(Request $request, PharmacyPriceAdjustment $adjustment): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('pms.pricing.approve') || $user->isSuperAdmin()) {
            abort(403, 'You do not have permission to reject price change requests.');
        }

        if (! in_array($adjustment->status, [PharmacyPriceAdjustment::STATUS_PENDING_APPROVAL, PharmacyPriceAdjustment::STATUS_APPROVED], true)) {
            return redirect()->back()->withErrors([
                'approval_remarks' => "Request [{$adjustment->request_no}] is already [{$adjustment->status}] and cannot be rejected.",
            ]);
        }

        $validated = $request->validate([
            'approval_remarks' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        DB::transaction(function () use ($adjustment, $user, $validated) {
            $adjustment->update([
                'approval_remarks' => trim($validated['approval_remarks']),
                'reviewed_by'      => $user->id,
                'reviewed_at'      => now(),
                'status'           => PharmacyPriceAdjustment::STATUS_REJECTED,
            ]);

            $product = $adjustment->product;
            if ($product) {
                $product->update([
                    'proposed_selling_price' => $product->approved_selling_price,
                    'pricing_status'         => (float) $product->approved_selling_price > 0
                        ? PharmacyProduct::PRICING_ACTIVE
                        : PharmacyProduct::PRICING_REJECTED,
                ]);
            }
        });

        try {
            ActivityLog::create([
                'user_id'     => $user->id,
                'action'      => 'Price Change Request Rejected',
                'module'      => 'Pharmacy - Product Catalog Pricing',
                'severity'    => ActivityLog::SEVERITY_WARNING,
                'result'      => ActivityLog::RESULT_SUCCESS,
                'description' => "Rejected price change request [{$adjustment->request_no}]: {$validated['approval_remarks']}",
                'ip_address'  => $request->ip(),
                'logged_at'   => now(),
            ]);
        } catch (\Throwable) {
            // Non-blocking
        }

        return redirect()
            ->route('pharmacy.products.show', $adjustment->pharmacy_product_id)
            ->with('success', "Price change request [{$adjustment->request_no}] has been rejected.");
    }

    /**
     * Steps 3, 4 & 5 – DTCS Super Admin System Implementation, Effective Date & Immutable History:
     * Only DTCS Super Admin may encode and implement an approved price change after validating:
     * - Approval status is Approved
     * - Approval reference is recorded
     * - Effective date is valid
     * - Proposed price is available (> 0)
     */
    public function implementPrice(Request $request, PharmacyPriceAdjustment $adjustment): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->isSuperAdmin() || ! $user->hasPermission('pms.pricing.implement')) {
            abort(403, 'Unauthorized: Only DTCS Super Admin may implement approved price changes.');
        }

        if (
            $adjustment->status !== PharmacyPriceAdjustment::STATUS_APPROVED
            || empty($adjustment->approval_reference_no)
            || empty($adjustment->approver_name)
            || empty($adjustment->approver_position)
            || empty($adjustment->approval_date)
            || (float) $adjustment->proposed_selling_price <= 0
        ) {
            return redirect()->back()->withErrors([
                'effective_date' => "Cannot implement [{$adjustment->request_no}]: Price adjustment must be Approved with a recorded approval reference, approving authority, valid effective date, and valid proposed price.",
            ]);
        }

        $validated = $request->validate([
            'effective_date'         => ['required', 'date'],
            'implementation_remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $effectiveDate = $validated['effective_date'];
        $today         = now()->toDateString();
        $isImmediate   = $effectiveDate <= $today;

        /** @var PharmacyProduct $product */
        $product = PharmacyProduct::findOrFail($adjustment->pharmacy_product_id);

        $history = DB::transaction(function () use ($adjustment, $product, $user, $validated, $effectiveDate, $isImmediate) {
            $newAdjustmentStatus = $isImmediate
                ? PharmacyPriceAdjustment::STATUS_ACTIVE
                : PharmacyPriceAdjustment::STATUS_SCHEDULED;

            $newHistoryStatus = $isImmediate
                ? PharmacyPriceHistory::STATUS_ACTIVE
                : PharmacyPriceHistory::STATUS_SCHEDULED;

            if ($isImmediate) {
                PharmacyPriceAdjustment::where('pharmacy_product_id', $product->id)
                    ->where('id', '!=', $adjustment->id)
                    ->where('status', PharmacyPriceAdjustment::STATUS_ACTIVE)
                    ->update(['status' => PharmacyPriceAdjustment::STATUS_SUPERSEDED]);

                PharmacyPriceHistory::where('pharmacy_product_id', $product->id)
                    ->where('change_status', PharmacyPriceHistory::STATUS_ACTIVE)
                    ->update(['change_status' => PharmacyPriceHistory::STATUS_SUPERSEDED]);

                $product->update([
                    'acquisition_cost'       => (float) $adjustment->proposed_acquisition_cost > 0
                        ? $adjustment->proposed_acquisition_cost
                        : $product->acquisition_cost,
                    'approved_selling_price' => $adjustment->proposed_selling_price,
                    'proposed_selling_price' => $adjustment->proposed_selling_price,
                    'price_effective_date'   => $effectiveDate,
                    'pricing_status'         => PharmacyProduct::PRICING_ACTIVE,
                ]);
            } else {
                // Future effective date: retain previous approved selling price until scheduled date arrives
                $product->update([
                    'pricing_status' => PharmacyProduct::PRICING_SCHEDULED,
                ]);
            }

            $adjustment->update([
                'effective_date'         => $effectiveDate,
                'implemented_by'         => $user->id,
                'implemented_at'         => now(),
                'implementation_remarks' => ! empty($validated['implementation_remarks']) ? trim($validated['implementation_remarks']) : null,
                'status'                 => $newAdjustmentStatus,
            ]);

            $seq = PharmacyPriceHistory::count() + 1;
            do {
                $changeRefNo = 'PCH-' . now()->format('Ym') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (PharmacyPriceHistory::where('change_ref_no', $changeRefNo)->exists());

            return PharmacyPriceHistory::create([
                'change_ref_no'                => $changeRefNo,
                'pharmacy_product_id'          => $product->id,
                'pharmacy_price_adjustment_id' => $adjustment->id,
                'product_name'                 => $product->medication_name,
                'sku'                          => $product->sku,
                'previous_acquisition_cost'    => $adjustment->current_acquisition_cost,
                'new_acquisition_cost'         => $adjustment->proposed_acquisition_cost,
                'previous_selling_price'       => $adjustment->current_selling_price,
                'new_selling_price'            => $adjustment->proposed_selling_price,
                'price_difference'             => $adjustment->price_difference,
                'percentage_change'            => $adjustment->percentage_change,
                'change_reason'                => $adjustment->reason,
                'approval_reference'           => $adjustment->approval_reference_no,
                'approved_by_name'             => $adjustment->approver_name,
                'approved_by_position'         => $adjustment->approver_position,
                'approved_by_user_id'          => $adjustment->reviewed_by,
                'implemented_by_user_id'       => $user->id,
                'approval_date'                => $adjustment->approval_date?->format('Y-m-d') ?: now()->toDateString(),
                'effective_date'               => $effectiveDate,
                'change_status'                => $newHistoryStatus,
            ]);
        });

        try {
            ActivityLog::create([
                'user_id'     => $user->id,
                'action'      => $isImmediate ? 'Price Change Implemented (Active)' : 'Price Change Implemented (Scheduled)',
                'module'      => 'Pharmacy - Product Catalog Pricing',
                'severity'    => ActivityLog::SEVERITY_INFO,
                'result'      => ActivityLog::RESULT_SUCCESS,
                'description' => "DTCS Super Admin implemented price change [{$adjustment->request_no}] (History Ref: {$history->change_ref_no}) for [{$product->sku}]: ₱" . number_format((float) $adjustment->proposed_selling_price, 2) . " effective {$effectiveDate}.",
                'ip_address'  => $request->ip(),
                'logged_at'   => now(),
            ]);
        } catch (\Throwable) {
            // Non-blocking
        }

        $statusMsg = $isImmediate
            ? "New selling price ₱" . number_format((float) $adjustment->proposed_selling_price, 2) . " is now ACTIVE in POS."
            : "New selling price ₱" . number_format((float) $adjustment->proposed_selling_price, 2) . " is SCHEDULED for {$effectiveDate}; current price ₱" . number_format((float) $product->approved_selling_price, 2) . " remains active until then.";

        return redirect()
            ->route('pharmacy.products.show', $product->id)
            ->with('success', "Price change [{$adjustment->request_no}] implemented ({$history->change_ref_no}). {$statusMsg}");
    }
}
