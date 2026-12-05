<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

/**
 * Line item within a lab request; one per test ordered.
 */
class LabRequestItem extends Model
{
    protected $fillable = [
        'lab_request_id',
        'lab_test_id',
        'test_code_snapshot',
        'test_name_snapshot',
        'status',
        'price_snapshot',
        'quantity',
        'unit_price',
        'surcharge_type',
        'applied_surcharge',
        'subtotal',
        'pricing_snapshot_at',
    ];

    protected $casts = [
        'price_snapshot'      => 'decimal:2',
        'quantity'            => 'integer',
        'unit_price'          => 'decimal:2',
        'applied_surcharge'   => 'decimal:2',
        'subtotal'            => 'decimal:2',
        'pricing_snapshot_at' => 'datetime',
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

    public function specimenAssignments(): HasMany
    {
        return $this->hasMany(SpecimenRequestedTest::class, 'requested_test_id')
            ->orderByDesc('is_current')
            ->orderByDesc('assigned_at')
            ->orderByDesc('id');
    }

    public function currentSpecimenAssignment(): HasOne
    {
        return $this->hasOne(SpecimenRequestedTest::class, 'requested_test_id')
            ->where('is_current', true);
    }

    public function assignedSpecimens(): BelongsToMany
    {
        return $this->belongsToMany(LabSpecimen::class, 'specimen_requested_test', 'requested_test_id', 'specimen_id')
            ->withPivot(['is_current', 'active_flag', 'assigned_at', 'assigned_by', 'replaced_at', 'replacement_reason'])
            ->withTimestamps();
    }

    /**
     * Resolve the single current active LabSpecimen assigned to this requested test.
     * Uses the `specimen_requested_test` pivot first, falling back to legacy `lab_request_item_id` linkage.
     */
    public function currentSpecimen(): ?LabSpecimen
    {
        if ($this->relationLoaded('currentSpecimenAssignment')) {
            if ($this->currentSpecimenAssignment?->specimen) {
                return $this->currentSpecimenAssignment->specimen;
            }
        } elseif ($this->relationLoaded('assignedSpecimens')) {
            $pivotCurrent = $this->assignedSpecimens->first(fn (LabSpecimen $s) => (bool) ($s->pivot?->is_current));
            if ($pivotCurrent) {
                return $pivotCurrent;
            }
        } else {
            $assignment = $this->currentSpecimenAssignment()->with('specimen')->first();
            if ($assignment?->specimen) {
                return $assignment->specimen;
            }
        }

        // Backward-compatible fallback for legacy 1:1 records without pivot entries
        $legacy = $this->relationLoaded('specimens')
            ? $this->specimens
            : $this->specimens()->get();

        return $legacy->first(fn (LabSpecimen $s) => $s->status !== LabSpecimen::STATUS_REJECTED)
            ?? $legacy->sortByDesc('id')->first();
    }

    /**
     * Historical (non-current / replaced) specimen assignments for recollection traceability.
     */
    public function historicalSpecimenAssignments(): Collection
    {
        $assignments = $this->relationLoaded('specimenAssignments')
            ? $this->specimenAssignments
            : $this->specimenAssignments()->with('specimen')->get();

        return $assignments->where('is_current', false)->values();
    }

    public function getTestNameAttribute(): string
    {
        return $this->test_name_snapshot ?: ($this->labTest?->name ?? 'Lab Test');
    }

    public function getEffectivePriceAttribute(): float
    {
        if ($this->subtotal !== null) {
            return (float) $this->subtotal;
        }
        if ($this->unit_price !== null) {
            return round(((float) $this->unit_price * max(1, (int) ($this->quantity ?? 1))) + (float) ($this->applied_surcharge ?? 0), 2);
        }

        return (float) ($this->price_snapshot ?? $this->labTest?->price ?? 0);
    }

    public function isEligibleForTesting(): bool
    {
        return $this->labRequest?->isItemEligibleForTesting($this) ?? false;
    }

    public function getDisplayStatusAttribute(): string
    {
        if ($this->status === 'Cancelled') {
            return 'Cancelled';
        }
        if ($this->result && $this->result->status === 'Released') {
            return 'Released';
        }
        if ($this->result) {
            return $this->result->status;
        }
        if ($this->status === 'Completed') {
            return 'Completed';
        }

        $specimen = $this->currentSpecimen();
        if ($specimen) {
            if ($specimen->status === LabSpecimen::STATUS_PROCESSING) {
                return 'Processing';
            }
            if ($specimen->isEligibleForTesting()) {
                return 'Ready for Testing';
            }
            if ($specimen->status === LabSpecimen::STATUS_REJECTED) {
                return 'Awaiting Recollection';
            }
            if ($specimen->status === LabSpecimen::STATUS_RECEIVED || $specimen->status === LabSpecimen::STATUS_UNDER_INSPECTION) {
                return 'Specimen Received';
            }

            return 'Awaiting Specimen';
        }

        return $this->status ?: 'Awaiting Specimen';
    }
}
