<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Line item within a lab request; one per test ordered.
 */
class LabRequestItem extends Model
{
    protected $fillable = [
        'lab_request_id',
        'lab_test_id',
        'status',
        'price_snapshot',
    ];

    protected $casts = [
        'price_snapshot' => 'decimal:2',
    ];

    public function labRequest(): BelongsTo
    {
        return $this->belongsTo(LabRequest::class);
    }

    public function labTest(): BelongsTo
    {
        return $this->belongsTo(LabTest::class);
    }

    public function result(): HasOne
    {
        return $this->hasOne(LabResult::class);
    }

    public function specimens(): HasMany
    {
        return $this->hasMany(LabSpecimen::class, 'lab_request_item_id');
    }

    public function getTestNameAttribute(): string
    {
        return $this->labTest?->name ?? 'Lab Test';
    }

    public function getEffectivePriceAttribute(): float
    {
        return (float) ($this->price_snapshot ?? $this->labTest?->price ?? 0);
    }

    public function isEligibleForTesting(): bool
    {
        return $this->labRequest?->isItemEligibleForTesting($this) ?? false;
    }
}
