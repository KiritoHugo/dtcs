<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Explicit mapping between a PMS catalog medication (`pharmacy_products`) and the
 * receiving supply subsystem's catalog SKU / item identifier (`GET /catalog`).
 *
 * Preserves the PMS medication catalog untouched and avoids assuming
 * PMS `medicine_code` automatically equals the receiver's SKU.
 */
class PharmacySupplyCatalogMapping extends Model
{
    protected $table = 'pharmacy_supply_catalog_mappings';

    protected $fillable = [
        'pharmacy_product_id',
        'pms_medicine_code',
        'receiver_sku',
        'receiver_item_id',
        'receiver_product_name',
        'receiver_unit',
        'mapping_source',
        'is_active',
        'mapped_by',
        'last_verified_at',
    ];

    protected $casts = [
        'is_active'        => 'boolean',
        'last_verified_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(PharmacyProduct::class, 'pharmacy_product_id');
    }

    public function mappedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mapped_by');
    }
}
