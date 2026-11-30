<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyStockMovement extends Model
{
    protected $table = 'pharmacy_stock_movements';

    public const TYPE_RECEIVING           = 'Receiving';
    public const TYPE_POS_DISPENSING      = 'POS Dispensing';
    public const TYPE_CLINICAL_DISPENSING = 'Clinical Dispensing';
    public const TYPE_ADJUSTMENT          = 'Stock Adjustment';
    public const TYPE_RETURN              = 'Stock Return';
    public const TYPE_CORRECTION          = 'Correction';

    public const MOVEMENT_TYPES = [
        self::TYPE_RECEIVING,
        self::TYPE_POS_DISPENSING,
        self::TYPE_CLINICAL_DISPENSING,
        self::TYPE_ADJUSTMENT,
        self::TYPE_RETURN,
        self::TYPE_CORRECTION,
    ];

    protected $fillable = [
        'movement_no',
        'pharmacy_product_id',
        'inventory_batch_id',
        'medicine_code',
        'medication_name',
        'lot_number',
        'movement_type',
        'quantity',
        'previous_quantity',
        'new_quantity',
        'reference_type',
        'reference_id',
        'reference_no',
        'performed_by',
        'movement_date',
        'reason',
    ];

    protected $casts = [
        'quantity'          => 'integer',
        'previous_quantity' => 'integer',
        'new_quantity'      => 'integer',
        'movement_date'     => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(PharmacyProduct::class, 'pharmacy_product_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PharmacyInventoryBatch::class, 'inventory_batch_id');
    }

    public function performedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}

