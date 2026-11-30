<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyStockAdjustment extends Model
{
    protected $table = 'pharmacy_stock_adjustments';

    // Standard Stock Adjustment Categories (Section 4.3)
    public const TYPE_INCREASE             = 'Increase';
    public const TYPE_DECREASE             = 'Decrease';
    public const TYPE_EXPIRED_WRITE_OFF    = 'Expired';
    public const TYPE_DAMAGED_WRITE_OFF    = 'Damaged';
    public const TYPE_INVENTORY_CORRECTION = 'Inventory Correction';

    // Legacy Adjustment Types (preserved for historical records & backward compatibility)
    public const TYPE_RESTOCK    = 'Restock / Delivery';
    public const TYPE_VARIANCE   = 'Physical Count Variance';
    public const TYPE_DAMAGE     = 'Quarantine / Damaged';
    public const TYPE_EXPIRED    = 'Expired Batch Quarantine';
    public const TYPE_CORRECTION = 'Cycle Count Correction';
    public const TYPE_RETURN     = 'Return to Supplier';

    public const STATUS_PENDING_APPROVAL = 'Pending Approval';
    public const STATUS_APPROVED         = 'Approved';
    public const STATUS_REJECTED         = 'Rejected';
    public const STATUS_COMPLETED        = 'Completed';

    public const WORKFLOW_TYPES = [
        self::TYPE_INCREASE,
        self::TYPE_DECREASE,
        self::TYPE_EXPIRED_WRITE_OFF,
        self::TYPE_DAMAGED_WRITE_OFF,
        self::TYPE_INVENTORY_CORRECTION,
    ];

    public const ADJUSTMENT_TYPES = [
        self::TYPE_INCREASE,
        self::TYPE_DECREASE,
        self::TYPE_EXPIRED_WRITE_OFF,
        self::TYPE_DAMAGED_WRITE_OFF,
        self::TYPE_INVENTORY_CORRECTION,
        self::TYPE_RESTOCK,
        self::TYPE_VARIANCE,
        self::TYPE_DAMAGE,
        self::TYPE_EXPIRED,
        self::TYPE_CORRECTION,
        self::TYPE_RETURN,
    ];

    public const STATUSES = [
        self::STATUS_PENDING_APPROVAL,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_COMPLETED,
    ];

    protected $fillable = [
        'adjustment_no',
        'pharmacy_product_id',
        'inventory_batch_id',
        'medicine_code',
        'medication_name',
        'lot_number',
        'expiry_date',
        'adjustment_type',
        'quantity_delta',
        'previous_quantity',
        'new_quantity',
        'reason',
        'status',
        'supporting_document_ref',
        'inventory_count_id',
        'adjusted_by',
        'adjusted_at',
        'reviewed_by',
        'reviewed_at',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'quantity_delta'    => 'integer',
        'previous_quantity' => 'integer',
        'new_quantity'      => 'integer',
        'expiry_date'       => 'date',
        'adjusted_at'       => 'datetime',
        'reviewed_at'       => 'datetime',
        'approved_at'       => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(PharmacyProduct::class, 'pharmacy_product_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PharmacyInventoryBatch::class, 'inventory_batch_id');
    }

    public function inventoryCount(): BelongsTo
    {
        return $this->belongsTo(PharmacyInventoryCount::class, 'inventory_count_id');
    }

    public function adjustedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }

    public function adjustedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }

    public function reviewedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
