<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Chronological delay event recorded against a scheduled meal delivery.
 * Preserves original scheduled meal time and supports multiple delay entries.
 */
class MealDeliveryDelay extends Model
{
    protected $table = 'meal_delivery_delays';

    protected $fillable = [
        'meal_schedule_id',
        'reported_by',
        'delay_reason',
        'original_scheduled_at',
        'expected_delivery_at',
        'notes',
        'reported_at',
    ];

    protected $casts = [
        'original_scheduled_at' => 'datetime',
        'expected_delivery_at'  => 'datetime',
        'reported_at'           => 'datetime',
    ];

    public function mealSchedule(): BelongsTo
    {
        return $this->belongsTo(MealSchedule::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
