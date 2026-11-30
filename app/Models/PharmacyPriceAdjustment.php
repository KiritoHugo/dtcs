<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyPriceAdjustment extends Model
{
    protected $table = 'pharmacy_price_adjustments';

    protected $fillable = [
        'request_no',
        'pharmacy_product_id',
        'adjustment_type',
        'current_acquisition_cost',
        'proposed_acquisition_cost',
        'current_selling_price',
        'proposed_selling_price',
        'price_difference',
        'percentage_change',
        'reason',
        'supporting_document_ref',
        'requested_effective_date',
        'requested_by',
        'adjusted_by',
        'requested_at',
        'adjusted_at',
        'approval_reference_no',
        'approver_name',
        'approver_position',
        'approval_date',
        'approval_document_ref',
        'approval_remarks',
        'reviewed_by',
        'reviewed_at',
        'effective_date',
        'implemented_by',
        'implemented_at',
        'implementation_remarks',
        'status',
    ];

    protected $casts = [
        'current_acquisition_cost'  => 'decimal:2',
        'proposed_acquisition_cost' => 'decimal:2',
        'current_selling_price'     => 'decimal:2',
        'proposed_selling_price'    => 'decimal:2',
        'price_difference'          => 'decimal:2',
        'percentage_change'         => 'decimal:2',
        'requested_effective_date'  => 'date',
        'requested_at'              => 'datetime',
        'adjusted_at'               => 'datetime',
        'approval_date'             => 'date',
        'reviewed_at'               => 'datetime',
        'effective_date'            => 'date',
        'implemented_at'            => 'datetime',
    ];

    public const STATUS_DRAFT            = 'Draft';
    public const STATUS_PENDING_APPROVAL = 'Pending Approval';
    public const STATUS_APPROVED         = 'Approved';
    public const STATUS_SCHEDULED        = 'Scheduled';
    public const STATUS_ACTIVE           = 'Active';
    public const STATUS_REJECTED         = 'Rejected';
    public const STATUS_SUPERSEDED       = 'Superseded / Historical';

    public function product(): BelongsTo
    {
        return $this->belongsTo(PharmacyProduct::class, 'pharmacy_product_id');
    }

    public function requestedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function implementedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'implemented_by');
    }
}

