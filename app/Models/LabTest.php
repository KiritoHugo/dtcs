<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Individual laboratory test (e.g. CBC, Blood Glucose).
 */
class LabTest extends Model
{
    public const AVAILABILITY_AVAILABLE   = 'Available';
    public const AVAILABILITY_UNAVAILABLE = 'Temporarily Unavailable';
    public const AVAILABILITY_OUTSOURCED  = 'Outsourced';

    public const AVAILABILITY_STATUSES = [
        self::AVAILABILITY_AVAILABLE,
        self::AVAILABILITY_UNAVAILABLE,
        self::AVAILABILITY_OUTSOURCED,
    ];

    protected $fillable = [
        'lab_test_category_id',
        'name',
        'code',
        'normal_range',
        'unit',
        'method',
        'specimen_type',
        'required_container',
        'expected_turnaround_minutes',
        'price',
        'is_active',
        'availability_status',
        'critical_low',
        'critical_high',
        'critical_threshold_notes',
        'critical_thresholds_approved_by',
        'critical_thresholds_approved_at',
    ];

    protected $casts = [
        'price'                           => 'decimal:2',
        'is_active'                       => 'boolean',
        'expected_turnaround_minutes'     => 'integer',
        'critical_low'                    => 'decimal:4',
        'critical_high'                   => 'decimal:4',
        'critical_thresholds_approved_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(LabTestCategory::class, 'lab_test_category_id');
    }

    public function requestItems(): HasMany
    {
        return $this->hasMany(LabRequestItem::class);
    }

    public function referenceRanges(): HasMany
    {
        return $this->hasMany(LabTestReferenceRange::class)->orderByDesc('version')->orderByDesc('effective_date');
    }

    public function activeReferenceRanges(): HasMany
    {
        return $this->hasMany(LabTestReferenceRange::class)->where('is_active', true)->orderBy('age_group')->orderBy('sex');
    }

    public function thresholdsApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'critical_thresholds_approved_by');
    }

    public function criticalAlerts(): HasMany
    {
        return $this->hasMany(LabCriticalAlert::class);
    }

    public function hasApprovedCriticalThresholds(): bool
    {
        return $this->critical_thresholds_approved_at !== null
            && ($this->critical_low !== null || $this->critical_high !== null);
    }

    public function getTurnaroundDisplayAttribute(): string
    {
        if (! $this->expected_turnaround_minutes) {
            return '—';
        }
        $mins = (int) $this->expected_turnaround_minutes;
        if ($mins < 60) {
            return "{$mins} mins";
        }
        $hours = intdiv($mins, 60);
        $rem   = $mins % 60;

        return $rem > 0 ? "{$hours}h {$rem}m" : ($hours === 1 ? '1 hour' : "{$hours} hours");
    }
}
