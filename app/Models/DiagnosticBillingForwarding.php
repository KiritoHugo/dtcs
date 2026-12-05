<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * DTCS-side Billing / Cashier integration boundary record for LIS and RIS orders.
 * Captures itemized snapshotted charges without acting as a payment collector.
 */
class DiagnosticBillingForwarding extends Model
{
    public const ORDER_TYPE_LAB       = 'lab_request';
    public const ORDER_TYPE_RADIOLOGY = 'radiology_request';

    public const FINANCIAL_UNPAID             = 'Unpaid';
    public const FINANCIAL_PAID               = 'Paid';
    public const FINANCIAL_CHARGED_TO_ACCOUNT = 'Charged to Account';
    public const FINANCIAL_WAIVED             = 'Waived';
    public const FINANCIAL_REFUNDED           = 'Refunded';

    public const FINANCIAL_STATUSES = [
        self::FINANCIAL_UNPAID,
        self::FINANCIAL_PAID,
        self::FINANCIAL_CHARGED_TO_ACCOUNT,
        self::FINANCIAL_WAIVED,
        self::FINANCIAL_REFUNDED,
    ];

    public const FORWARDING_PENDING   = 'Pending';
    public const FORWARDING_FORWARDED = 'Forwarded';
    public const FORWARDING_CONFIRMED = 'Confirmed';
    public const FORWARDING_CANCELLED = 'Cancelled';

    public const MODE_OUTPATIENT = 'Outpatient';
    public const MODE_INPATIENT  = 'Inpatient';
    public const MODE_EMERGENCY  = 'Emergency';

    protected $table = 'diagnostic_billing_forwardings';

    protected $fillable = [
        'forwarding_no',
        'idempotency_key',
        'order_type',
        'order_id',
        'order_reference',
        'patient_id',
        'patient_type',
        'billing_mode',
        'emergency_exception',
        'items_payload',
        'subtotal_amount',
        'surcharge_amount',
        'total_amount',
        'financial_status',
        'forwarding_status',
        'integration_mode',
        'external_billing_reference',
        'confirmed_by_external_at',
        'forwarded_by',
    ];

    protected $casts = [
        'emergency_exception'      => 'boolean',
        'items_payload'            => 'array',
        'subtotal_amount'          => 'decimal:2',
        'surcharge_amount'         => 'decimal:2',
        'total_amount'             => 'decimal:2',
        'confirmed_by_external_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function forwardedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'forwarded_by');
    }
}
