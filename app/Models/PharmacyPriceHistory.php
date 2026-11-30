<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyPriceHistory extends Model
{
    protected $table = 'pharmacy_price_histories';

    protected $fillable = [
        'change_ref_no',
        'pharmacy_product_id',
        'pharmacy_price_adjustment_id',
        'product_name',
        'sku',
        'adjustment_type',
        'previous_acquisition_cost',
        'new_acquisition_cost',
        'previous_selling_price',
        'new_selling_price',
        'price_difference',
        'percentage_change',
        'change_reason',
        'approval_reference',
        'approved_by_name',
        'approved_by_position',
        'approved_by_user_id',
        'implemented_by_user_id',
        'adjusted_by',
        'approval_date',
        'effective_date',
        'adjusted_at',
        'change_status',
    ];

    protected $casts = [
        'previous_acquisition_cost' => 'decimal:2',
        'new_acquisition_cost'      => 'decimal:2',
        'previous_selling_price'    => 'decimal:2',
        'new_selling_price'         => 'decimal:2',
        'price_difference'          => 'decimal:2',
        'percentage_change'         => 'decimal:2',
        'approval_date'             => 'date',
        'effective_date'            => 'date',
        'adjusted_at'               => 'datetime',
    ];

    public const TYPE_INCREASE   = 'Price Increase';
    public const TYPE_DECREASE   = 'Price Decrease';
    public const TYPE_CORRECTION = 'Price Correction';

    public const ADJUSTMENT_TYPES = [
        self::TYPE_INCREASE,
        self::TYPE_DECREASE,
        self::TYPE_CORRECTION,
    ];

    public const STATUS_SCHEDULED  = 'Scheduled';
    public const STATUS_ACTIVE     = 'Active';
    public const STATUS_SUPERSEDED = 'Superseded / Historical';

    protected static function booted(): void
    {
        static::updating(function (self $history) {
            $immutableColumns = [
                'change_ref_no',
                'pharmacy_product_id',
                'product_name',
                'adjustment_type',
                'previous_acquisition_cost',
                'new_acquisition_cost',
                'previous_selling_price',
                'new_selling_price',
                'price_difference',
                'percentage_change',
                'change_reason',
                'approval_reference',
                'approved_by_name',
                'approved_by_position',
                'approval_date',
                'effective_date',
                'adjusted_by',
            ];

            foreach ($immutableColumns as $col) {
                if ($history->isDirty($col)) {
                    throw new \LogicException("Immutable price history record [{$history->change_ref_no}] cannot have [{$col}] overwritten.");
                }
            }
        });

        static::deleting(function (self $history) {
            throw new \LogicException("Immutable price history record [{$history->change_ref_no}] cannot be deleted.");
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PharmacyProduct::class, 'pharmacy_product_id');
    }

    public function adjustment(): BelongsTo
    {
        return $this->belongsTo(PharmacyPriceAdjustment::class, 'pharmacy_price_adjustment_id');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function implementedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'implemented_by_user_id');
    }

    public function adjustedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }

    public function getPreviousPriceAttribute(): float
    {
        return (float) $this->previous_selling_price;
    }

    public function getNewPriceAttribute(): float
    {
        return (float) $this->new_selling_price;
    }

    public function getAdjustmentReasonAttribute(): string
    {
        return (string) $this->change_reason;
    }

    public function getResolvedAdjustmentTypeAttribute(): string
    {
        if (! empty($this->adjustment_type)) {
            return $this->adjustment_type;
        }
        $diff = (float) $this->new_selling_price - (float) $this->previous_selling_price;
        if ($diff > 0.001) {
            return self::TYPE_INCREASE;
        }
        if ($diff < -0.001) {
            return self::TYPE_DECREASE;
        }

        return self::TYPE_CORRECTION;
    }

    public function getResolvedAdjustedByNameAttribute(): string
    {
        if ($this->relationLoaded('adjustedByUser') && $this->adjustedByUser) {
            return $this->adjustedByUser->name;
        }
        if ($this->adjusted_by && $this->adjustedByUser) {
            return $this->adjustedByUser->name;
        }
        if ($this->relationLoaded('implementedByUser') && $this->implementedByUser) {
            return $this->implementedByUser->name;
        }
        if ($this->implemented_by_user_id && $this->implementedByUser) {
            return $this->implementedByUser->name;
        }

        return $this->approved_by_name ?: 'System Formulary';
    }
}

