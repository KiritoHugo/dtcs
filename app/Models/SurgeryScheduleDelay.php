<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Chronological delay report for a scheduled surgery remaining on the same day.
 * Never overwrites the original approved scheduled_at or Admin approval status.
 */
class SurgeryScheduleDelay extends Model
{
    protected $fillable = [
        'surgery_schedule_id',
        'reported_by',
        'delay_reason',
        'original_scheduled_at',
        'previous_expected_start',
        'revised_expected_start',
        'approval_status_at_report',
        'reported_at',
    ];

    protected $casts = [
        'original_scheduled_at'   => 'datetime',
        'previous_expected_start' => 'datetime',
        'revised_expected_start'  => 'datetime',
        'reported_at'             => 'datetime',
    ];

    public function surgerySchedule(): BelongsTo
    {
        return $this->belongsTo(SurgerySchedule::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
