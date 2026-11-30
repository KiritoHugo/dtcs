<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyOrderRequestItem extends Model
{
    protected $table = 'pharmacy_order_request_items';

    protected $fillable = [
        'pharmacy_order_request_id',
        'pharmacy_product_id',
        'medicine_code',
        'product_name',
        'generic_name',
        'brand_name',
        'strength',
        'dosage_form',
        'unit',
        'current_stock',
        'quantity_requested',
        'quantity_fulfilled',
        'specifications',
    ];

    protected $casts = [
        'current_stock'      => 'integer',
        'quantity_requested' => 'integer',
        'quantity_fulfilled' => 'integer',
    ];

    public function orderRequest(): BelongsTo
    {
        return $this->belongsTo(PharmacyOrderRequest::class, 'pharmacy_order_request_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PharmacyProduct::class, 'pharmacy_product_id');
    }
}

