<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacySupplyReceivingItem extends Model
{
    protected $table = 'pharmacy_supply_receiving_items';

    protected $fillable = [
        'pharmacy_supply_receiving_id',
        'pharmacy_order_request_item_id',
        'pharmacy_product_id',
        'medicine_code',
        'medication_name',
        'unit',
        'requested_quantity',
        'delivered_quantity',
        'accepted_quantity',
        'rejected_quantity',
        'lot_number',
        'expiry_date',
        'rejection_reason',
        'inventory_batch_id',
    ];

    protected $casts = [
        'requested_quantity' => 'integer',
        'delivered_quantity' => 'integer',
        'accepted_quantity'  => 'integer',
        'rejected_quantity'  => 'integer',
        'expiry_date'        => 'date',
    ];

    public function receiving(): BelongsTo
    {
        return $this->belongsTo(PharmacySupplyReceiving::class, 'pharmacy_supply_receiving_id');
    }

    public function orderRequestItem(): BelongsTo
    {
        return $this->belongsTo(PharmacyOrderRequestItem::class, 'pharmacy_order_request_item_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PharmacyProduct::class, 'pharmacy_product_id');
    }

    public function inventoryBatch(): BelongsTo
    {
        return $this->belongsTo(PharmacyInventoryBatch::class, 'inventory_batch_id');
    }
}
