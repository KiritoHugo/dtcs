<?php

namespace App\Models;

use App\Traits\HasStatusBadge;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Lab request created by a doctor for a patient.
 */
class LabRequest extends Model
{
    use HasStatusBadge;

    protected $fillable = [
        'request_no',
        'patient_id',
        'doctor_id',
        'priority',
        'status',
        'clinical_notes',
        'specimen_type',
        'requested_at',
        'received_at',
        'completed_at',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'received_at'  => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(LabRequestItem::class);
    }

    public function specimens(): HasMany
    {
        return $this->hasMany(LabSpecimen::class);
    }

    public function criticalAlerts(): HasMany
    {
        return $this->hasMany(LabCriticalAlert::class);
    }

    /**
     * Current active specimens (excluding rejected specimens that already have a replacement).
     */
    public function activeSpecimens(): Collection
    {
        $specimens = $this->relationLoaded('specimens')
            ? $this->specimens
            : $this->specimens()->get();

        $replacedIds = $specimens->pluck('replaced_specimen_id')->filter()->all();

        return $specimens->reject(fn (LabSpecimen $s) => in_array($s->id, $replacedIds, true))->values();
    }

    /**
     * Separate specimen lifecycle summary — kept distinct from LabRequest::$status.
     */
    public function getSpecimenSummaryStatusAttribute(): string
    {
        $active = $this->activeSpecimens();

        if ($active->isEmpty()) {
            // Backward compatibility for legacy records created before unified specimen tracking
            if ($this->status === 'Completed') {
                return LabSpecimen::STATUS_COMPLETED;
            }
            if ($this->received_at || $this->status === 'In Progress') {
                return LabSpecimen::STATUS_RECEIVED;
            }

            return LabSpecimen::STATUS_AWAITING;
        }

        if ($active->every(fn (LabSpecimen $s) => $s->status === LabSpecimen::STATUS_COMPLETED)) {
            return LabSpecimen::STATUS_COMPLETED;
        }

        if ($active->contains(fn (LabSpecimen $s) => $s->status === LabSpecimen::STATUS_REJECTED)) {
            return LabSpecimen::STATUS_REJECTED;
        }

        if ($active->every(fn (LabSpecimen $s) => $s->isEligibleForTesting())) {
            if ($active->contains(fn (LabSpecimen $s) => $s->status === LabSpecimen::STATUS_PROCESSING)) {
                return LabSpecimen::STATUS_PROCESSING;
            }

            return LabSpecimen::STATUS_ACCEPTED;
        }

        if ($active->contains(fn (LabSpecimen $s) => $s->isEligibleForTesting())) {
            return 'Partially Accepted';
        }

        if ($active->contains(fn (LabSpecimen $s) => $s->status === LabSpecimen::STATUS_UNDER_INSPECTION)) {
            return LabSpecimen::STATUS_UNDER_INSPECTION;
        }

        if ($active->contains(fn (LabSpecimen $s) => $s->status === LabSpecimen::STATUS_RECEIVED)) {
            return LabSpecimen::STATUS_RECEIVED;
        }

        return LabSpecimen::STATUS_AWAITING;
    }

    public function getSpecimenSummaryBadgeClassAttribute(): string
    {
        return match ($this->specimen_summary_status) {
            LabSpecimen::STATUS_AWAITING         => 'bg-secondary',
            LabSpecimen::STATUS_RECEIVED         => 'bg-info text-dark',
            LabSpecimen::STATUS_UNDER_INSPECTION => 'bg-warning text-dark',
            'Partially Accepted'                 => 'bg-warning text-dark',
            LabSpecimen::STATUS_ACCEPTED         => 'bg-success',
            LabSpecimen::STATUS_PROCESSING       => 'bg-primary',
            LabSpecimen::STATUS_COMPLETED        => 'bg-success',
            LabSpecimen::STATUS_REJECTED         => 'bg-danger',
            default                              => 'bg-secondary',
        };
    }

    /**
     * Request is Ready for Processing ONLY when ALL required active specimens have been accepted.
     */
    public function isReadyForProcessing(): bool
    {
        if (in_array($this->status, ['Cancelled', 'Completed'], true)) {
            return false;
        }

        $active = $this->activeSpecimens();

        if ($active->isEmpty()) {
            return false;
        }

        return $active->every(fn (LabSpecimen $s) => $s->isEligibleForTesting());
    }

    /**
     * Check whether a specific test item on this request has an accepted specimen eligible for testing.
     */
    public function isItemEligibleForTesting(LabRequestItem $item): bool
    {
        if ($this->status === 'Cancelled' || $item->status === 'Cancelled') {
            return false;
        }

        $active = $this->activeSpecimens();

        // Legacy compatibility: pre-existing In Progress request with zero specimen rows
        if ($active->isEmpty()) {
            return $this->status === 'In Progress' || $item->status === 'In Progress';
        }

        // First check item-specific specimen(s)
        $itemSpecimens = $active->where('lab_request_item_id', $item->id);
        if ($itemSpecimens->isNotEmpty()) {
            return $itemSpecimens->every(fn (LabSpecimen $s) => $s->isEligibleForTesting());
        }

        // Otherwise check request-level specimens matching the test's specimen type (or all request-level specimens)
        $reqLevel = $active->whereNull('lab_request_item_id');
        if ($reqLevel->isEmpty()) {
            return false;
        }

        return $reqLevel->every(fn (LabSpecimen $s) => $s->isEligibleForTesting());
    }
}
