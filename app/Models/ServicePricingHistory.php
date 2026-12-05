<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable, append-only audit history of LIS & RIS catalog pricing changes.
 */
class ServicePricingHistory extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_LAB_TEST      = 'lab_test';
    public const TYPE_RIS_PROCEDURE = 'ris_procedure';

    protected $table = 'service_pricing_histories';

    protected $fillable = [
        'service_type',
        'service_id',
        'service_code',
        'service_name',
        'previous_price',
        'new_price',
        'previous_stat_surcharge',
        'new_stat_surcharge',
        'previous_emergency_surcharge',
        'new_emergency_surcharge',
        'previous_status',
        'new_status',
        'effective_date',
        'changed_by',
        'approved_by',
        'reason',
    ];

    protected $casts = [
        'previous_price'               => 'decimal:2',
        'new_price'                    => 'decimal:2',
        'previous_stat_surcharge'      => 'decimal:2',
        'new_stat_surcharge'           => 'decimal:2',
        'previous_emergency_surcharge' => 'decimal:2',
        'new_emergency_surcharge'      => 'decimal:2',
        'effective_date'               => 'date',
        'created_at'                   => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new \RuntimeException('Pricing history records are immutable and cannot be modified.');
        });

        static::deleting(function () {
            throw new \RuntimeException('Pricing history records are append-only and cannot be deleted.');
        });
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
