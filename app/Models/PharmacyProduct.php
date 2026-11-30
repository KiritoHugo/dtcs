<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class PharmacyProduct extends Model
{
    protected $table = 'pharmacy_products';

    protected $fillable = [
        'sku',
        'medication_name',
        'generic_name',
        'brand_name',
        'category',
        'barcode',
        'manufacturer',
        'supplier',
        'strength',
        'dosage_form',
        'route_of_administration',
        'unit',
        'packaging_type',
        'pack_size',
        'description',
        'storage_requirements',
        'min_stock_level',
        'reorder_level',
        'stock_tracking_unit',
        'requires_batch_tracking',
        'requires_expiration_tracking',
        'requires_prescription',
        'regulatory_classification_status',
        'is_discount_eligible',
        'acquisition_cost',
        'proposed_selling_price',
        'approved_selling_price',
        'price_effective_date',
        'pricing_status',
        'status',
        'is_base_catalog',
        'created_by',
        'approved_by',
        'approved_at',
        'activated_by',
        'activated_at',
        'deactivated_by',
        'deactivated_at',
        'deactivation_reason',
    ];

    protected $casts = [
        'min_stock_level'              => 'integer',
        'reorder_level'                => 'integer',
        'requires_batch_tracking'      => 'boolean',
        'requires_expiration_tracking' => 'boolean',
        'requires_prescription'        => 'boolean',
        'is_discount_eligible'         => 'boolean',
        'acquisition_cost'             => 'decimal:2',
        'proposed_selling_price'       => 'decimal:2',
        'approved_selling_price'       => 'decimal:2',
        'price_effective_date'         => 'date',
        'is_base_catalog'              => 'boolean',
        'approved_at'                  => 'datetime',
        'activated_at'                 => 'datetime',
        'deactivated_at'               => 'datetime',
    ];

    // Product Lifecycle Statuses
    public const STATUS_DRAFT            = 'Draft';
    public const STATUS_PENDING_APPROVAL = 'Pending Approval';
    public const STATUS_ACTIVE           = 'Active';
    public const STATUS_INACTIVE         = 'Inactive / Discontinued';

    // Pricing Statuses
    public const PRICING_DRAFT     = 'Draft';
    public const PRICING_PENDING   = 'Pending Approval';
    public const PRICING_APPROVED  = 'Approved';
    public const PRICING_SCHEDULED = 'Scheduled';
    public const PRICING_ACTIVE    = 'Active';
    public const PRICING_REJECTED  = 'Rejected';

    // ──────────────────────────── Relationships ────────────────────────────

    public function priceAdjustments(): HasMany
    {
        return $this->hasMany(PharmacyPriceAdjustment::class, 'pharmacy_product_id')->latest();
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(PharmacyPriceHistory::class, 'pharmacy_product_id')->latest('effective_date')->latest('id');
    }

    public function inventoryBatches(): HasMany
    {
        return $this->hasMany(PharmacyInventoryBatch::class, 'pharmacy_product_id')->orderBy('expiry_date')->orderBy('id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(PharmacyStockMovement::class, 'pharmacy_product_id')->latest('movement_date')->latest('id');
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function activatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activated_by');
    }

    public function deactivatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deactivated_by');
    }

    // ──────────────────────────── Pricing Resolution ────────────────────────────

    /**
     * Resolve the currently active approved selling price as of a given date (defaults to today).
     * Pending, unimplemented, or future-scheduled price adjustments never replace the active price.
     */
    public function getActiveSellingPrice(?string $asOfDate = null): float
    {
        $date = $asOfDate ?: now()->toDateString();

        if (Schema::hasTable('pharmacy_price_adjustments')) {
            $activeAdj = PharmacyPriceAdjustment::where('pharmacy_product_id', $this->id)
                ->whereNotNull('implemented_by')
                ->whereNotNull('approval_reference_no')
                ->whereIn('status', [PharmacyPriceAdjustment::STATUS_ACTIVE, PharmacyPriceAdjustment::STATUS_SCHEDULED])
                ->whereDate('effective_date', '<=', $date)
                ->orderByDesc('effective_date')
                ->orderByDesc('id')
                ->first();

            if ($activeAdj) {
                return round((float) $activeAdj->proposed_selling_price, 2);
            }
        }

        return round((float) $this->approved_selling_price, 2);
    }

    /**
     * Return the current acquisition cost recorded on the product.
     * Updating acquisition cost independently never changes the approved selling price.
     */
    public function getActiveAcquisitionCost(?string $asOfDate = null): float
    {
        return round((float) $this->acquisition_cost, 2);
    }

    /**
     * Promote any scheduled price adjustments whose effective_date has arrived.
     */
    public function syncEffectiveScheduledPrices(?string $asOfDate = null): void
    {
        $date = $asOfDate ?: now()->toDateString();

        if (! Schema::hasTable('pharmacy_price_adjustments')) {
            return;
        }

        $dueScheduled = PharmacyPriceAdjustment::where('pharmacy_product_id', $this->id)
            ->where('status', PharmacyPriceAdjustment::STATUS_SCHEDULED)
            ->whereNotNull('implemented_by')
            ->whereNotNull('approval_reference_no')
            ->whereDate('effective_date', '<=', $date)
            ->orderBy('effective_date')
            ->orderBy('id')
            ->get();

        foreach ($dueScheduled as $adj) {
            PharmacyPriceAdjustment::where('pharmacy_product_id', $this->id)
                ->where('id', '!=', $adj->id)
                ->where('status', PharmacyPriceAdjustment::STATUS_ACTIVE)
                ->update(['status' => PharmacyPriceAdjustment::STATUS_SUPERSEDED]);

            $adj->update(['status' => PharmacyPriceAdjustment::STATUS_ACTIVE]);

            if (Schema::hasTable('pharmacy_price_histories')) {
                PharmacyPriceHistory::where('pharmacy_product_id', $this->id)
                    ->where('pharmacy_price_adjustment_id', '!=', $adj->id)
                    ->where('change_status', PharmacyPriceHistory::STATUS_ACTIVE)
                    ->update(['change_status' => PharmacyPriceHistory::STATUS_SUPERSEDED]);

                PharmacyPriceHistory::where('pharmacy_price_adjustment_id', $adj->id)
                    ->update(['change_status' => PharmacyPriceHistory::STATUS_ACTIVE]);
            }

            $this->update([
                'acquisition_cost'       => (float) $adj->proposed_acquisition_cost > 0 ? $adj->proposed_acquisition_cost : $this->acquisition_cost,
                'approved_selling_price' => $adj->proposed_selling_price,
                'price_effective_date'   => $adj->effective_date,
                'pricing_status'         => self::PRICING_ACTIVE,
            ]);
        }
    }
}
