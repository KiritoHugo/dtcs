<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyDiscountAdjustment extends Model
{
    protected $table = 'pharmacy_discount_adjustments';

    protected $fillable = [
        'adjustment_no',
        'pharmacy_pos_transaction_id',
        'patient_id',
        'action_type',
        'previous_discount_type',
        'new_discount_type',
        'previous_discount_rate',
        'new_discount_rate',
        'gross_amount',
        'vatable_sales',
        'vat_exempt_sales',
        'vat_amount',
        'previous_discount_amount',
        'new_discount_amount',
        'previous_net_amount',
        'new_net_amount',
        'discount_reference',
        'approval_status',
        'reason',
        'applied_by',
        'authorized_by',
    ];

    protected $casts = [
        'previous_discount_rate'   => 'decimal:4',
        'new_discount_rate'        => 'decimal:4',
        'gross_amount'             => 'decimal:2',
        'vatable_sales'            => 'decimal:2',
        'vat_exempt_sales'         => 'decimal:2',
        'vat_amount'               => 'decimal:2',
        'previous_discount_amount' => 'decimal:2',
        'new_discount_amount'      => 'decimal:2',
        'previous_net_amount'      => 'decimal:2',
        'new_net_amount'           => 'decimal:2',
    ];

    public const ACTION_INITIAL   = 'POS Discount Applied';
    public const ACTION_APPLIED   = 'Discount Applied';
    public const ACTION_ADJUSTED  = 'Discount Adjusted';
    public const ACTION_REVERSED  = 'Discount Reversed';
    public const ACTION_APPROVAL  = 'Approval Status Updated';

    public const STATUS_APPROVED  = 'Approved';
    public const STATUS_PENDING   = 'Pending Review';
    public const STATUS_ADJUSTED  = 'Adjusted';
    public const STATUS_REVERSED  = 'Reversed';

    protected static function booted(): void
    {
        static::creating(function (self $adj) {
            // Data minimization: store only concise reference/ID code, never raw document blobs
            if (! empty($adj->discount_reference)) {
                $adj->discount_reference = substr(trim(strip_tags((string) $adj->discount_reference)), 0, 128);
            }
        });

        static::updating(function (self $adj) {
            $immutableColumns = [
                'pharmacy_pos_transaction_id',
                'previous_discount_type',
                'new_discount_type',
                'previous_discount_rate',
                'new_discount_rate',
                'gross_amount',
                'previous_discount_amount',
                'new_discount_amount',
                'previous_net_amount',
                'new_net_amount',
                'applied_by',
            ];

            foreach ($immutableColumns as $col) {
                if ($adj->isDirty($col)) {
                    throw new \LogicException("Immutable discount audit record [{$adj->adjustment_no}] cannot have [{$col}] overwritten.");
                }
            }
        });

        static::deleting(function (self $adj) {
            throw new \LogicException("Immutable discount audit record [{$adj->adjustment_no}] cannot be deleted.");
        });
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PharmacyPosTransaction::class, 'pharmacy_pos_transaction_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function appliedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applied_by');
    }

    public function authorizedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by');
    }
}

