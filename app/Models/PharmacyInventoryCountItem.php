<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyInventoryCountItem extends Model
{
    protected $table = 'pharmacy_inventory_count_items';

    protected $fillable = [
        'pharmacy_inventory_count_id',
        'pharmacy_product_id',
        'medicine_code',
        'medication_name',
        'lot_number',
        'unit',
        'system_quantity',
        'physical_quantity',
        'variance',
        'pharmacy_stock_adjustment_id',
        'remarks',
    ];

    protected $casts = [
        'system_quantity'   => 'integer',
        'physical_quantity' => 'integer',
        'variance'          => 'integer',
    ];

    public function inventoryCount(): BelongsTo
    {
        return $this->belongsTo(PharmacyInventoryCount::class, 'pharmacy_inventory_count_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PharmacyProduct::class, 'pharmacy_product_id');
    }

    public function stockAdjustment(): BelongsTo
    {
        return $this->belongsTo(PharmacyStockAdjustment::class, 'pharmacy_stock_adjustment_id');
    }
}
