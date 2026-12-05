<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Price change request submitted by authorized Department Heads for Admin review & approval.
 */
class ServicePriceChangeRequest extends Model
{
    public const STATUS_PENDING  = 'Pending';
    public const STATUS_APPROVED = 'Approved';
    public const STATUS_REJECTED = 'Rejected';

    protected $table = 'service_price_change_requests';

    protected $fillable = [
        'module',
        'service_type',
        'service_id',
        'service_code',
        'service_name',
        'current_price',
        'proposed_price',
        'current_stat_surcharge',
        'proposed_stat_surcharge',
        'current_emergency_surcharge',
        'proposed_emergency_surcharge',
        'proposed_effective_date',
        'reason',
        'status',
        'requested_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected $casts = [
        'current_price'                => 'decimal:2',
        'proposed_price'               => 'decimal:2',
        'current_stat_surcharge'       => 'decimal:2',
        'proposed_stat_surcharge'      => 'decimal:2',
        'current_emergency_surcharge'  => 'decimal:2',
        'proposed_emergency_surcharge' => 'decimal:2',
        'proposed_effective_date'      => 'date',
        'reviewed_at'                  => 'datetime',
    ];

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
