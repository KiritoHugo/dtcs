<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyPosRefund extends Model
{
    protected $table = 'pharmacy_pos_refunds';

    public const TYPE_FULL    = 'full';
    public const TYPE_PARTIAL = 'partial';

    public const STATUS_PROCESSED = 'Processed';
    public const STATUS_FAILED    = 'Failed';

    protected $fillable = [
        'refund_no',
        'pharmacy_pos_transaction_id',
        'refund_type',
        'refund_amount',
        'refund_reason',
        'status',
        'processed_by',
        'processed_at',
        'idempotency_key',
    ];

    protected $casts = [
        'refund_amount' => 'decimal:2',
        'processed_at'  => 'datetime',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PharmacyPosTransaction::class, 'pharmacy_pos_transaction_id');
    }

    public function processedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
