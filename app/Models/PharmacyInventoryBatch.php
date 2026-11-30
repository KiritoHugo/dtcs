<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PharmacyInventoryBatch extends Model
{
    protected $table = 'pharmacy_inventory_batches';

    public const STATUS_ACTIVE      = 'Active';
    public const STATUS_DEPLETED    = 'Depleted';
    public const STATUS_EXPIRED     = 'Expired';
    public const STATUS_QUARANTINED = 'Quarantined';

    public const RECONCILIATION_VERIFIED = 'Verified';
    public const RECONCILIATION_PENDING  = 'Pending Physical Reconciliation';

    protected $fillable = [
        'pharmacy_product_id',
        'medicine_code',
        'medication_name',
        'lot_number',
        'expiry_date',
        'quantity_received',
        'quantity_on_hand',
        'unit_cost',
        'supplier_reference',
        'receiving_date',
        'batch_status',
        'reconciliation_status',
    ];

    protected $casts = [
        'expiry_date'       => 'date',
        'receiving_date'    => 'date',
        'quantity_received' => 'integer',
        'quantity_on_hand'  => 'integer',
        'unit_cost'         => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(PharmacyProduct::class, 'pharmacy_product_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(PharmacyStockMovement::class, 'inventory_batch_id');
    }

    public function scopeSellable(Builder $query): Builder
    {
        return $query->whereIn('batch_status', [self::STATUS_ACTIVE, self::RECONCILIATION_PENDING])
            ->where('quantity_on_hand', '>', 0)
            ->whereDate('expiry_date', '>', now()->toDateString());
    }

    public function isUnexpired(): bool
    {
        if (! $this->expiry_date) {
            return false;
        }

        return $this->expiry_date->format('Y-m-d') > date('Y-m-d');
    }
}

