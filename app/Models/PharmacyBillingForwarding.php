<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyBillingForwarding extends Model
{
    protected $table = 'pharmacy_billing_forwardings';

    public const STATUS_PENDING          = 'Pending';
    public const STATUS_PROCESSING       = 'Processing';
    public const STATUS_FORWARDED        = 'Successfully Forwarded';
    public const STATUS_FAILED           = 'Failed';
    public const STATUS_RETRY            = 'Retry Required';
    public const STATUS_CANCELLED        = 'Cancelled';
    public const STATUS_REVERSAL_PENDING = 'Reversal Pending';
    public const STATUS_REVERSED         = 'Reversed / Credited';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PROCESSING,
        self::STATUS_FORWARDED,
        self::STATUS_FAILED,
        self::STATUS_RETRY,
        self::STATUS_CANCELLED,
        self::STATUS_REVERSAL_PENDING,
        self::STATUS_REVERSED,
    ];

    protected $fillable = [
        'forwarding_no',
        'idempotency_key',
        'pharmacy_pos_transaction_id',
        'transaction_reference',
        'patient_id',
        'patient_admission_id',
        'patient_reference',
        'admission_reference',
        'transaction_date',
        'items_payload',
        'total_charge',
        'pharmacy_department',
        'receiving_subsystem',
        'external_billing_reference',
        'reversal_reference',
        'status',
        'integration_mode',
        'attempts',
        'forwarded_at',
        'last_attempted_at',
        'error_message',
        'forwarded_by',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected $casts = [
        'transaction_date'  => 'datetime',
        'items_payload'     => 'array',
        'total_charge'      => 'decimal:2',
        'attempts'          => 'integer',
        'forwarded_at'      => 'datetime',
        'last_attempted_at' => 'datetime',
        'cancelled_at'      => 'datetime',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PharmacyPosTransaction::class, 'pharmacy_pos_transaction_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(PatientAdmission::class, 'patient_admission_id');
    }

    public function forwardedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'forwarded_by');
    }

    public function isRetryable(): bool
    {
        if (! in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_FAILED,
            self::STATUS_RETRY,
        ], true)) {
            return false;
        }

        if ($this->relationLoaded('transaction') && $this->transaction) {
            if (
                $this->transaction->status !== PharmacyPosTransaction::STATUS_COMPLETED
                || $this->transaction->charge_status === PharmacyPosTransaction::CHARGE_CANCELLED
            ) {
                return false;
            }
        }

        return true;
    }

    public function canRetry(): bool
    {
        return $this->isRetryable();
    }

    public function getItemBreakdownAttribute(): array
    {
        return is_array($this->items_payload) ? $this->items_payload : [];
    }

    public function getRetryCountAttribute(): int
    {
        return (int) ($this->attempts ?? 0);
    }
}

