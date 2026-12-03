<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable audit record of a correction applied to a RELEASED laboratory result.
 * Preserves the original value + attribution alongside the corrected value, mandatory reason, user, and timestamp.
 */
class LabResultCorrection extends Model
{
    protected $fillable = [
        'lab_result_id',
        'original_value',
        'original_remarks',
        'original_status',
        'original_validated_by',
        'original_validated_at',
        'original_released_by',
        'original_released_at',
        'corrected_value',
        'corrected_remarks',
        'reason',
        'corrected_by',
        'corrected_at',
    ];

    protected $casts = [
        'original_validated_at' => 'datetime',
        'original_released_at'  => 'datetime',
        'corrected_at'          => 'datetime',
    ];

    public function labResult(): BelongsTo
    {
        return $this->belongsTo(LabResult::class, 'lab_result_id');
    }

    public function correctedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }

    public function originalValidatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'original_validated_by');
    }

    public function originalReleasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'original_released_by');
    }
}
