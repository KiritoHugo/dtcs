<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class PharmacyPosTransactionItem extends Model
{
    protected $table = 'pharmacy_pos_transaction_items';

    protected $fillable = [
        'pharmacy_pos_transaction_id',
        'prescription_item_id',
        'pharmacy_product_id',
        'medicine_code',
        'medication_name',
        'generic_name',
        'brand_name',
        'category',
        'strength',
        'dosage_form',
        'unit',
        'lot_number',
        'expiry_date',
        'quantity',
        'unit_price',
        'original_selling_price',
        'line_subtotal',
        'is_discount_eligible',
        'requires_prescription',
    ];

    protected $casts = [
        'expiry_date'            => 'date',
        'quantity'               => 'integer',
        'unit_price'             => 'decimal:2',
        'original_selling_price' => 'decimal:2',
        'line_subtotal'          => 'decimal:2',
        'is_discount_eligible'   => 'boolean',
        'requires_prescription'  => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $item) {
            if ($item->original_selling_price === null && Schema::hasColumn('pharmacy_pos_transaction_items', 'original_selling_price')) {
                $item->original_selling_price = $item->unit_price;
            }
        });

        static::updating(function (self $item) {
            // Preserve original selling price and unit price snapshot at time of transaction
            if ($item->isDirty('unit_price') && (float) $item->getOriginal('unit_price') > 0) {
                $item->unit_price = $item->getOriginal('unit_price');
            }
            if ($item->isDirty('original_selling_price') && (float) $item->getOriginal('original_selling_price') > 0) {
                $item->original_selling_price = $item->getOriginal('original_selling_price');
            }
        });
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PharmacyPosTransaction::class, 'pharmacy_pos_transaction_id');
    }

    public function prescriptionItem(): BelongsTo
    {
        return $this->belongsTo(PrescriptionItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PharmacyProduct::class, 'pharmacy_product_id');
    }
}

