<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PharmacySupplyReceiving extends Model
{
    protected $table = 'pharmacy_supply_receivings';

    public const STATUS_PENDING_RECEIPT        = 'Pending Receipt';
    public const STATUS_RECEIVING_IN_PROGRESS  = 'Receiving in Progress';
    public const STATUS_PARTIALLY_RECEIVED     = 'Partially Received';
    public const STATUS_FULLY_RECEIVED         = 'Fully Received';
    public const STATUS_COMPLETED_DISCREPANCY  = 'Completed with Discrepancy';

    public const STATUSES = [
        self::STATUS_PENDING_RECEIPT,
        self::STATUS_RECEIVING_IN_PROGRESS,
        self::STATUS_PARTIALLY_RECEIVED,
        self::STATUS_FULLY_RECEIVED,
        self::STATUS_COMPLETED_DISCREPANCY,
    ];

    public const FINALIZED_STATUSES = [
        self::STATUS_PARTIALLY_RECEIVED,
        self::STATUS_FULLY_RECEIVED,
        self::STATUS_COMPLETED_DISCREPANCY,
    ];

    protected $fillable = [
        'receiving_no',
        'pharmacy_order_request_id',
        'supplying_department',
        'delivery_reference',
        'received_date',
        'received_by',
        'confirmed_by',
        'confirmed_at',
        'status',
        'idempotency_key',
        'remarks',
    ];

    protected $casts = [
        'received_date' => 'date',
        'confirmed_at'  => 'datetime',
    ];

    public function orderRequest(): BelongsTo
    {
        return $this->belongsTo(PharmacyOrderRequest::class, 'pharmacy_order_request_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PharmacySupplyReceivingItem::class, 'pharmacy_supply_receiving_id');
    }

    public function receivedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function confirmedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null || in_array($this->status, self::FINALIZED_STATUSES, true);
    }
}
