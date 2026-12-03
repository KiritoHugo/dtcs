<?php

namespace App\Models;

use App\Traits\HasStatusBadge;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Surgery request submitted by a doctor for a patient.
 */
class SurgeryRequest extends Model
{
    use HasStatusBadge;

    public const STATUSES = [
        'Pending',
        'Accepted',
        'Returned for Clarification',
        'Rejected',
        'Scheduled',
        'In Progress',
        'Completed',
        'Cancelled',
    ];

    public const CANCELLATION_REASON_PRESETS = [
        'Surgery no longer required',
        'Treatment plan changed',
        'Patient declined surgery',
        'Duplicate request',
        'Request submitted incorrectly',
        'Other',
    ];

    public const URGENCIES = [
        'Elective',
        'Urgent',
        'Emergency',
    ];

    public const ANESTHESIA_TYPES = [
        'General Anesthesia',
        'Spinal Anesthesia',
        'Epidural Anesthesia',
        'Local / Sedation',
        'Not Yet Determined',
    ];

    protected $fillable = [
        'request_no',
        'patient_id',
        'doctor_id',
        'procedure_name',
        'diagnosis',
        'clinical_indication',
        'urgency',
        'status',
        'notes',
        'cancellation_reason',
        'cancelled_by',
        'cancelled_at',
        'cancellation_requested_by',
        'cancellation_requested_at',
        'anesthesia_type',
        'estimated_duration',
        'requested_at',
        'requested_surgery_date',
    ];

    protected $casts = [
        'requested_at'              => 'datetime',
        'requested_surgery_date'    => 'date',
        'cancelled_at'              => 'datetime',
        'cancellation_requested_at' => 'datetime',
        'estimated_duration'        => 'integer',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function cancellationRequestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancellation_requested_by');
    }

    /**
     * Current/latest OR schedule linked to this surgery request.
     */
    public function schedule(): HasOne
    {
        return $this->hasOne(SurgerySchedule::class)->latestOfMany('id');
    }

    /**
     * Complete chronological history of OR schedules (original + postponed replacements).
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(SurgerySchedule::class)->orderBy('id');
    }

    /**
     * Check whether this request currently has an active OR schedule (Scheduled, Delayed, or In Progress).
     */
    public function hasActiveOrSchedule(): bool
    {
        return $this->schedules()
            ->whereIn('status', ['Scheduled', 'Delayed', 'In Progress'])
            ->exists();
    }

    /**
     * Alias used by some legacy blade templates ($req->surgery_type).
     */
    public function getSurgeryTypeAttribute(): string
    {
        return (string) $this->procedure_name;
    }

    /**
     * Scope surgery requests visible to a given user according to SORS role rules.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['or-coordinator', 'admin', 'super_admin'])) {
            return $query;
        }

        if ($user->hasRole('doctor')) {
            return $query->where(function (Builder $q) use ($user) {
                $q->where('doctor_id', $user->id)
                    ->orWhereHas('schedule.surgicalTeam', function (Builder $tq) use ($user) {
                        $tq->where('surgeon_id', $user->id)
                            ->orWhereHas('members', fn (Builder $mq) => $mq->where('user_id', $user->id));
                    });
            });
        }

        if ($user->hasRole('or-staff')) {
            return $query->whereHas('schedule.surgicalTeam.members', function (Builder $mq) use ($user) {
                $mq->where('user_id', $user->id);
            });
        }

        return $query->whereRaw('1 = 0');
    }
}
