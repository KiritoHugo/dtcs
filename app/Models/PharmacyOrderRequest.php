<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PharmacyOrderRequest extends Model
{
    protected $table = 'pharmacy_order_requests';

    public const STATUS_DRAFT               = 'Draft';
    public const STATUS_SUBMITTED           = 'Submitted';
    public const STATUS_UNDER_REVIEW        = 'Under Review';
    public const STATUS_RECEIVED            = 'Received by Subsystem';
    public const STATUS_APPROVED            = 'Approved';
    public const STATUS_PARTIALLY_FULFILLED = 'Partially Fulfilled';
    public const STATUS_FULFILLED           = 'Fulfilled';
    public const STATUS_REJECTED            = 'Rejected';
    public const STATUS_CANCELLED           = 'Cancelled';

    public const PRIORITY_LOW    = 'Low';
    public const PRIORITY_NORMAL = 'Normal';
    public const PRIORITY_HIGH   = 'High';
    public const PRIORITY_URGENT = 'Urgent';

    public const PRIORITIES = [
        self::PRIORITY_LOW,
        self::PRIORITY_NORMAL,
        self::PRIORITY_HIGH,
        self::PRIORITY_URGENT,
    ];

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SUBMITTED,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_RECEIVED,
        self::STATUS_APPROVED,
        self::STATUS_PARTIALLY_FULFILLED,
        self::STATUS_FULFILLED,
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
    ];

    public const ALLOWED_TRANSITIONS = [
        self::STATUS_DRAFT               => [self::STATUS_SUBMITTED, self::STATUS_CANCELLED],
        self::STATUS_SUBMITTED           => [self::STATUS_UNDER_REVIEW, self::STATUS_RECEIVED, self::STATUS_CANCELLED, self::STATUS_REJECTED],
        self::STATUS_UNDER_REVIEW        => [self::STATUS_RECEIVED, self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_CANCELLED],
        self::STATUS_RECEIVED            => [self::STATUS_UNDER_REVIEW, self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_CANCELLED],
        self::STATUS_APPROVED            => [self::STATUS_PARTIALLY_FULFILLED, self::STATUS_FULFILLED, self::STATUS_CANCELLED],
        self::STATUS_PARTIALLY_FULFILLED => [self::STATUS_PARTIALLY_FULFILLED, self::STATUS_FULFILLED],
        self::STATUS_FULFILLED           => [],
        self::STATUS_REJECTED            => [],
        self::STATUS_CANCELLED           => [],
    ];

    public function canTransitionTo(string $targetStatus): bool
    {
        $allowed = self::ALLOWED_TRANSITIONS[$this->status] ?? [];

        return in_array($targetStatus, $allowed, true);
    }

    public const DESTINATION_SUBSYSTEMS = [
        'Central Supply & Inventory Subsystem',
        'Procurement & Logistics Subsystem',
        'Laboratory Information Subsystem (LIS)',
        'Radiology Information Subsystem (RIS)',
        'Surgery & Operating Room Subsystem (SORS)',
        'Diet & Nutrition Management Subsystem (DNMS)',
    ];

    protected $fillable = [
        'order_reference',
        'requesting_department',
        'destination_subsystem',
        'priority',
        'requested_by',
        'request_date',
        'reason',
        'remarks',
        'status',
        'integration_status',
        'external_subsystem_reference',
        'integration_error',
        'approved_by_name',
        'approved_by_user_id',
        'approved_at',
        'approval_notes',
        'fulfilled_by_name',
        'fulfilled_by_user_id',
        'fulfilled_at',
        'fulfillment_notes',
        'submitted_at',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
    ];

    protected $casts = [
        'request_date' => 'datetime',
        'approved_at'  => 'datetime',
        'fulfilled_at' => 'datetime',
        'submitted_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PharmacyOrderRequestItem::class, 'pharmacy_order_request_id');
    }

    public function receivings(): HasMany
    {
        return $this->hasMany(PharmacySupplyReceiving::class, 'pharmacy_order_request_id')->latest('id');
    }

    public function requestedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function fulfilledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fulfilled_by_user_id');
    }

    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function getTotalRequestedQuantityAttribute(): int
    {
        if ($this->relationLoaded('items')) {
            return (int) $this->items->sum('quantity_requested');
        }

        return (int) $this->items()->sum('quantity_requested');
    }

    public function getTotalFulfilledQuantityAttribute(): int
    {
        if ($this->relationLoaded('items')) {
            return (int) $this->items->sum('quantity_fulfilled');
        }

        return (int) $this->items()->sum('quantity_fulfilled');
    }

    public function getExternalOrderReferenceAttribute(): ?string
    {
        return $this->external_subsystem_reference;
    }

    public function isReadyForReceiving(): bool
    {
        return in_array($this->status, [
            self::STATUS_RECEIVED,
            self::STATUS_APPROVED,
            self::STATUS_PARTIALLY_FULFILLED,
        ], true);
    }
}
