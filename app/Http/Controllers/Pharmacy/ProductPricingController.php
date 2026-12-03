<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PharmacyPriceAdjustment;
use App\Models\PharmacyPriceHistory;
use App\Models\PharmacyProduct;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductPricingController extends Controller
{
    protected function authorizeView(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || ! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin'])
            || (
                ! $user->hasPermission('pms.pricing.view')
                && ! $user->hasPermission('pms.pricing.manage')
                && ! $user->hasPermission('pms.pricing.history')
                && ! $user->hasPermission('pms.products.view')
            ),
            403,
            'Unauthorized access to Pharmacy Product Pricing.'
        );

        return $user;
    }

    protected function authorizeAdjust(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || $user->hasRole('super_admin')
            || ! $user->hasAnyRole(['pharmacist', 'admin'])
            || (
                ! $user->hasPermission('pms.pricing.manage')
                && ! $user->hasPermission('pms.pricing.request')
                && ! $user->hasPermission('pms.pricing.implement')
            ),
            403,
            'You do not have permission to adjust pharmacy product pricing.'
        );

        return $user;
    }

    /**
     * Display the dedicated Product Pricing workspace.
     */
    public function index(Request $request): View
    {
        $this->authorizeView();

        $query = PharmacyProduct::query();

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('sku', 'like', "%{$search}%")
                  ->orWhere('medication_name', 'like', "%{$search}%")
                  ->orWhere('generic_name', 'like', "%{$search}%")
                  ->orWhere('brand_name', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($category = trim((string) $request->input('category', ''))) {
            $query->where('category', $category);
        }

        if ($status = trim((string) $request->input('status', ''))) {
            $query->where('status', $status);
        }

        $products    = $query->orderBy('sku')->paginate(15)->withQueryString();
        $allProducts = PharmacyProduct::orderBy('medication_name')->get();
        $categories  = PharmacyProduct::select('category')->distinct()->orderBy('category')->pluck('category')->filter()->values();

        $selectedProduct = null;
        if ($prodId = $request->input('product_id')) {
            $selectedProduct = PharmacyProduct::find($prodId);
        }

        $recentHistory = PharmacyPriceHistory::with(['product', 'adjustedByUser', 'implementedByUser'])
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $stats = [
            'total_products'    => PharmacyProduct::count(),
            'active_products'   => PharmacyProduct::where('status', PharmacyProduct::STATUS_ACTIVE)->count(),
            'total_adjustments' => PharmacyPriceHistory::count(),
            'increases_count'   => PharmacyPriceHistory::where('adjustment_type', PharmacyPriceHistory::TYPE_INCREASE)->count(),
            'decreases_count'   => PharmacyPriceHistory::where('adjustment_type', PharmacyPriceHistory::TYPE_DECREASE)->count(),
            'corrections_count' => PharmacyPriceHistory::where('adjustment_type', PharmacyPriceHistory::TYPE_CORRECTION)->count(),
        ];

        $adjustmentTypes = PharmacyPriceHistory::ADJUSTMENT_TYPES;

        return view('pharmacy.pricing.index', compact(
            'products',
            'allProducts',
            'categories',
            'selectedProduct',
            'recentHistory',
            'stats',
            'adjustmentTypes'
        ));
    }

    /**
     * Adjust the current selling price of a pharmacy product and record an immutable price history entry.
     */
    public function adjust(Request $request, ?PharmacyProduct $product = null): RedirectResponse
    {
        $user = $this->authorizeAdjust();

        if (! $product || ! $product->exists) {
            $prodId = $request->input('product_id') ?? $request->input('pharmacy_product_id');
            if (! $prodId) {
                throw ValidationException::withMessages([
                    'product_id' => 'Please select a pharmacy product to adjust.',
                ]);
            }
            $product = PharmacyProduct::findOrFail($prodId);
        }

        // Normalize aliases for new_selling_price and reason
        if (! $request->filled('new_selling_price') && $request->filled('new_price')) {
            $request->merge(['new_selling_price' => $request->input('new_price')]);
        } elseif (! $request->filled('new_selling_price') && $request->filled('proposed_selling_price')) {
            $request->merge(['new_selling_price' => $request->input('proposed_selling_price')]);
        }

        if (! $request->filled('adjustment_reason') && $request->filled('reason')) {
            $request->merge(['adjustment_reason' => $request->input('reason')]);
        } elseif (! $request->filled('adjustment_reason') && $request->filled('change_reason')) {
            $request->merge(['adjustment_reason' => $request->input('change_reason')]);
        }

        $validated = $request->validate([
            'new_selling_price' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'adjustment_type'   => ['required', 'string', Rule::in(PharmacyPriceHistory::ADJUSTMENT_TYPES)],
            'adjustment_reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'new_selling_price.required' => 'Please enter a valid new selling price.',
            'new_selling_price.min'      => 'The new selling price must be greater than zero.',
            'adjustment_type.required'   => 'Please select an adjustment type (Price Increase, Price Decrease, or Price Correction).',
            'adjustment_reason.required' => 'An adjustment reason is required for all product price changes.',
        ]);

        $product->syncEffectiveScheduledPrices();
        $previousPrice  = $product->getActiveSellingPrice();
        $newPrice       = round((float) $validated['new_selling_price'], 2);
        $adjustmentType = $validated['adjustment_type'];
        $reason         = trim($validated['adjustment_reason']);

        if (abs($newPrice - $previousPrice) < 0.001) {
            throw ValidationException::withMessages([
                'new_selling_price' => 'The new selling price must be different from the current selling price (₱' . number_format($previousPrice, 2) . ').',
            ]);
        }

        if ($adjustmentType === PharmacyPriceHistory::TYPE_INCREASE && $newPrice <= $previousPrice) {
            throw ValidationException::withMessages([
                'new_selling_price' => 'For a Price Increase, the new selling price must be greater than the current selling price (₱' . number_format($previousPrice, 2) . ').',
            ]);
        }

        if ($adjustmentType === PharmacyPriceHistory::TYPE_DECREASE && $newPrice >= $previousPrice) {
            throw ValidationException::withMessages([
                'new_selling_price' => 'For a Price Decrease, the new selling price must be lower than the current selling price (₱' . number_format($previousPrice, 2) . ').',
            ]);
        }

        $history = DB::transaction(function () use ($product, $user, $previousPrice, $newPrice, $adjustmentType, $reason) {
            $lockedProduct = PharmacyProduct::where('id', $product->id)->lockForUpdate()->firstOrFail();
            $currentCost   = $lockedProduct->getActiveAcquisitionCost();
            $priceDiff     = round($newPrice - $previousPrice, 2);
            $pctChange     = $previousPrice > 0 ? round(($priceDiff / $previousPrice) * 100, 2) : 100.00;
            $now           = now();
            $today         = $now->toDateString();

            // Supersede previous active adjustments without overwriting historical data
            PharmacyPriceAdjustment::where('pharmacy_product_id', $lockedProduct->id)
                ->where('status', PharmacyPriceAdjustment::STATUS_ACTIVE)
                ->update(['status' => PharmacyPriceAdjustment::STATUS_SUPERSEDED]);

            PharmacyPriceHistory::where('pharmacy_product_id', $lockedProduct->id)
                ->where('change_status', PharmacyPriceHistory::STATUS_ACTIVE)
                ->update(['change_status' => PharmacyPriceHistory::STATUS_SUPERSEDED]);

            $adjSeq = PharmacyPriceAdjustment::count() + 1;
            do {
                $requestNo = 'PAJ-' . $now->format('Ym') . '-' . str_pad((string) $adjSeq, 4, '0', STR_PAD_LEFT);
                $adjSeq++;
            } while (PharmacyPriceAdjustment::where('request_no', $requestNo)->exists());

            $approvalRef = 'PRC-ADJ-' . $now->format('Ymd') . '-' . str_pad((string) $adjSeq, 4, '0', STR_PAD_LEFT);

            $adjustment = PharmacyPriceAdjustment::create([
                'request_no'                => $requestNo,
                'pharmacy_product_id'       => $lockedProduct->id,
                'adjustment_type'           => $adjustmentType,
                'current_acquisition_cost'  => $currentCost,
                'proposed_acquisition_cost' => $currentCost,
                'current_selling_price'     => $previousPrice,
                'proposed_selling_price'    => $newPrice,
                'price_difference'          => $priceDiff,
                'percentage_change'         => $pctChange,
                'reason'                    => $reason,
                'requested_effective_date'  => $today,
                'requested_by'              => $user->id,
                'adjusted_by'               => $user->id,
                'requested_at'              => $now,
                'adjusted_at'               => $now,
                'approval_reference_no'     => $approvalRef,
                'approver_name'             => $user->name,
                'approver_position'         => $user->role_name,
                'approval_date'             => $today,
                'reviewed_by'               => $user->id,
                'reviewed_at'               => $now,
                'effective_date'            => $today,
                'implemented_by'            => $user->id,
                'implemented_at'            => $now,
                'status'                    => PharmacyPriceAdjustment::STATUS_ACTIVE,
            ]);

            $lockedProduct->update([
                'approved_selling_price' => $newPrice,
                'proposed_selling_price' => $newPrice,
                'price_effective_date'   => $today,
                'pricing_status'         => PharmacyProduct::PRICING_ACTIVE,
            ]);

            $histSeq = PharmacyPriceHistory::count() + 1;
            do {
                $changeRefNo = 'PCH-' . $now->format('Ym') . '-' . str_pad((string) $histSeq, 4, '0', STR_PAD_LEFT);
                $histSeq++;
            } while (PharmacyPriceHistory::where('change_ref_no', $changeRefNo)->exists());

            $historyRecord = PharmacyPriceHistory::create([
                'change_ref_no'                => $changeRefNo,
                'pharmacy_product_id'          => $lockedProduct->id,
                'pharmacy_price_adjustment_id' => $adjustment->id,
                'product_name'                 => $lockedProduct->medication_name,
                'sku'                          => $lockedProduct->sku,
                'adjustment_type'              => $adjustmentType,
                'previous_acquisition_cost'    => $currentCost,
                'new_acquisition_cost'         => $currentCost,
                'previous_selling_price'       => $previousPrice,
                'new_selling_price'            => $newPrice,
                'price_difference'             => $priceDiff,
                'percentage_change'            => $pctChange,
                'change_reason'                => $reason,
                'approval_reference'           => $approvalRef,
                'approved_by_name'             => $user->name,
                'approved_by_position'         => $user->role_name,
                'approved_by_user_id'          => $user->id,
                'implemented_by_user_id'       => $user->id,
                'adjusted_by'                  => $user->id,
                'approval_date'                => $today,
                'effective_date'               => $today,
                'adjusted_at'                  => $now,
                'change_status'                => PharmacyPriceHistory::STATUS_ACTIVE,
            ]);

            ActivityLog::create([
                'user_id'       => $user->id,
                'action'        => "Product Price Adjusted ({$adjustmentType})",
                'module'        => 'Pharmacy',
                'description'   => sprintf(
                    'Adjusted selling price for [%s] %s from ₱%s to ₱%s (%s). Reason: %s',
                    $lockedProduct->sku,
                    $lockedProduct->medication_name,
                    number_format($previousPrice, 2),
                    number_format($newPrice, 2),
                    $adjustmentType,
                    $reason
                ),
                'loggable_type' => PharmacyPriceHistory::class,
                'loggable_id'   => $historyRecord->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => $now,
            ]);

            return $historyRecord;
        });

        $targetRoute = $request->input('return_to') === 'products'
            ? 'pharmacy.products.index'
            : 'pharmacy.pricing.index';

        return redirect()
            ->route($targetRoute)
            ->with('success', sprintf(
                'Price adjustment [%s] (%s) confirmed for %s: ₱%s → ₱%s.',
                $history->change_ref_no,
                $adjustmentType,
                $product->medication_name,
                number_format($previousPrice, 2),
                number_format($newPrice, 2)
            ));
    }

    /**
     * Display the permanent Price History ledger page.
     */
    public function history(Request $request): View
    {
        $this->authorizeView();

        $query = PharmacyPriceHistory::with([
            'product:id,sku,medication_name,generic_name,brand_name',
            'adjustedByUser:id,name',
            'implementedByUser:id,name',
            'approvedByUser:id,name',
        ]);

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('change_ref_no', 'like', "%{$search}%")
                  ->orWhere('product_name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('change_reason', 'like', "%{$search}%")
                  ->orWhere('approval_reference', 'like', "%{$search}%");
            });
        }

        if ($productId = $request->input('product_id')) {
            $query->where('pharmacy_product_id', (int) $productId);
        }

        if ($adjustmentType = $request->input('adjustment_type')) {
            $query->where('adjustment_type', $adjustmentType);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('effective_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('effective_date', '<=', $dateTo);
        }

        $histories       = $query->orderByDesc('adjusted_at')->orderByDesc('id')->paginate(20)->withQueryString();
        $products        = PharmacyProduct::orderBy('medication_name')->get(['id', 'sku', 'medication_name']);
        $adjustmentTypes = PharmacyPriceHistory::ADJUSTMENT_TYPES;

        return view('pharmacy.pricing.history', compact('histories', 'products', 'adjustmentTypes'));
    }
}

