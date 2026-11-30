<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Laboratory Reagent & Consumable Monitoring record (read-only / monitoring scope).
 * Procurement, supplier management, and purchase orders remain in Hospital Supply Chain.
 */
class LabResource extends Model
{
    public const STATUS_AVAILABLE    = 'Available';
    public const STATUS_LOW_STOCK    = 'Low Stock';
    public const STATUS_OUT_OF_STOCK = 'Out of Stock';
    public const STATUS_NEAR_EXPIRY  = 'Near Expiry';
    public const STATUS_EXPIRED      = 'Expired';

    public const STOCK_STATUSES = [
        self::STATUS_AVAILABLE,
        self::STATUS_LOW_STOCK,
        self::STATUS_OUT_OF_STOCK,
        self::STATUS_NEAR_EXPIRY,
        self::STATUS_EXPIRED,
    ];

    protected $fillable = [
        'resource_code',
        'name',
        'category',
        'available_quantity',
        'reorder_level',
        'unit',
        'lot_number',
        'expiration_date',
        'storage_location',
        'supply_reference',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'available_quantity' => 'decimal:2',
        'reorder_level'      => 'decimal:2',
        'expiration_date'    => 'date',
        'is_active'          => 'boolean',
    ];

    public function getStockStatusAttribute(): string
    {
        if ($this->expiration_date && $this->expiration_date->isPast() && ! $this->expiration_date->isToday()) {
            return self::STATUS_EXPIRED;
        }

        if ((float) $this->available_quantity <= 0) {
            return self::STATUS_OUT_OF_STOCK;
        }

        if ((float) $this->available_quantity <= (float) $this->reorder_level) {
            return self::STATUS_LOW_STOCK;
        }

        if ($this->expiration_date && $this->expiration_date->lte(now()->addDays(60))) {
            return self::STATUS_NEAR_EXPIRY;
        }

        return self::STATUS_AVAILABLE;
    }

    public function getStockStatusBadgeClassAttribute(): string
    {
        return match ($this->stock_status) {
            self::STATUS_EXPIRED      => 'bg-danger',
            self::STATUS_OUT_OF_STOCK => 'bg-danger',
            self::STATUS_LOW_STOCK    => 'bg-warning text-dark',
            self::STATUS_NEAR_EXPIRY  => 'bg-info text-dark',
            default                   => 'bg-success',
        };
    }

    public function needsReplenishment(): bool
    {
        return in_array($this->stock_status, [
            self::STATUS_LOW_STOCK,
            self::STATUS_OUT_OF_STOCK,
            self::STATUS_EXPIRED,
        ], true);
    }
}
