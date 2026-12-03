<?php

namespace App\Models;

use App\Traits\HasStatusBadge;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Scheduled surgery linking a surgery request, operating room, and surgical team.
 */
class SurgerySchedule extends Model
{
    use HasStatusBadge;

    public const STATUSES = [
        'Scheduled',
        'Delayed',
        'In Progress',
        'Completed',
        'Cancelled',
        'Postponed',
    ];

    public const READINESS_STATUSES = [
        'Pending Prep',
        'Preparing',
        'Ready',
    ];

    public const APPROVAL_STATUSES = [
        'Pending Approval',
        'Approved',
        'Revision Requested',
        'Rejected',
    ];

    public const PREOP_CHECKLIST_ITEMS = [
        'patient_identity_consent'  => 'Patient identity & signed surgical consent verified',
        'sterilization_instruments' => 'OR sterilization & surgical instrument trays verified',
        'anesthesia_machine_check'  => 'Anesthesia equipment & medication cart checked',
        'lab_blood_clearance'       => 'Pre-operative lab results & blood availability confirmed',
        'surgical_site_marked'      => 'Surgical site marking & WHO safety time-out ready',
    ];

    protected $fillable = [
        'surgery_request_id',
        'replaces_schedule_id',
        'operating_room_id',
        'surgical_team_id',
        'scheduled_by',
        'scheduled_at',
        'latest_expected_start',
        'duration_minutes',
        'status',
        'actual_start',
        'actual_end',
        'previous_readiness_status',
        'readiness_status',
        'readiness_notes',
        'readiness_updated_by',
        'readiness_updated_at',
        'preop_checklist',
        'approval_status',
        'approved_by',
        'approved_at',
        'approval_notes',
        'emergency_override_used',
        'emergency_started_by',
        'emergency_started_at',
        'emergency_justification',
        'emergency_approval_status_at_start',
        'notes',
        'cancellation_reason',
        'cancelled_by',
        'cancelled_at',
        'cancellation_snapshot',
        'postponement_reason',
        'postponed_by',
        'postponed_at',
        'doctor_cancellation_review_required',
        'doctor_cancellation_reviewed_by',
        'doctor_cancellation_reviewed_at',
    ];

    protected $casts = [
        'scheduled_at'                        => 'datetime',
        'latest_expected_start'               => 'datetime',
        'actual_start'                        => 'datetime',
        'actual_end'                          => 'datetime',
        'readiness_updated_at'                => 'datetime',
        'preop_checklist'                     => 'array',
        'approved_at'                         => 'datetime',
        'emergency_override_used'             => 'boolean',
        'emergency_started_at'                => 'datetime',
        'cancelled_at'                        => 'datetime',
        'cancellation_snapshot'               => 'array',
        'postponed_at'                        => 'datetime',
        'doctor_cancellation_review_required' => 'boolean',
        'doctor_cancellation_reviewed_at'     => 'datetime',
    ];

    public function surgeryRequest(): BelongsTo
    {
        return $this->belongsTo(SurgeryRequest::class);
    }

    public function operatingRoom(): BelongsTo
    {
        return $this->belongsTo(OperatingRoom::class);
    }

    public function surgicalTeam(): BelongsTo
    {
        return $this->belongsTo(SurgicalTeam::class);
    }

    public function scheduledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scheduled_by');
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scheduled_by');
    }

    public function readinessUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'readiness_updated_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function emergencyStartedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emergency_started_by');
    }

    public function replacesSchedule(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_schedule_id');
    }

    public function replacementSchedule(): HasOne
    {
        return $this->hasOne(self::class, 'replaces_schedule_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function postponedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'postponed_by');
    }

    public function doctorCancellationReviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_cancellation_reviewed_by');
    }

    public function delays(): HasMany
    {
        return $this->hasMany(SurgeryScheduleDelay::class)->orderBy('reported_at');
    }

    /**
     * Computed schedule number for display and print views.
     */
    public function getScheduleNoAttribute(): string
    {
        return 'SCH-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Resolve effective administrative approval status with safe legacy fallback.
     */
    public function getEffectiveApprovalStatusAttribute(): string
    {
        $status = $this->attributes['approval_status'] ?? null;

        if ($status === 'Needs Revision') {
            return 'Revision Requested';
        }

        return ! empty($status) ? (string) $status : 'Pending Approval';
    }

    /**
     * Determine whether the linked surgery request is an Emergency case.
     */
    public function isEmergency(): bool
    {
        return ($this->surgeryRequest?->urgency ?? 'Elective') === 'Emergency';
    }

    /**
     * Whether operational status allows starting (Scheduled or Delayed — never Postponed/Cancelled/In Progress/Completed).
     */
    public function isStartableOperationalStatus(): bool
    {
        return in_array($this->status, ['Scheduled', 'Delayed'], true);
    }

    /**
     * Whether the linked clinical surgery request has been cancelled or rejected.
     */
    public function hasCancelledOrRejectedRequest(): bool
    {
        return $this->surgeryRequest !== null
            && in_array($this->surgeryRequest->status, ['Cancelled', 'Rejected'], true);
    }

    /**
     * Schedule can be started directly because Admin has already approved it
     * and the clinical surgery request has not been cancelled or rejected.
     */
    public function canStartDirectly(): bool
    {
        return $this->isStartableOperationalStatus()
            && ! $this->hasCancelledOrRejectedRequest()
            && $this->effective_approval_status === 'Approved';
    }

    /**
     * Emergency schedule not yet approved by Admin can be started with a required emergency justification,
     * provided it has not been explicitly rejected, postponed, or cancelled, and the clinical request is active.
     */
    public function canStartWithEmergencyOverride(): bool
    {
        return $this->isStartableOperationalStatus()
            && ! $this->hasCancelledOrRejectedRequest()
            && $this->isEmergency()
            && in_array($this->effective_approval_status, ['Pending Approval', 'Revision Requested'], true);
    }

    /**
     * Human-readable reason why a Scheduled/Delayed procedure cannot currently be started.
     */
    public function getStartBlockedLabelAttribute(): ?string
    {
        if (! $this->isStartableOperationalStatus()) {
            return null;
        }

        if ($this->hasCancelledOrRejectedRequest()) {
            return 'Clinical Request ' . $this->surgeryRequest->status;
        }

        if ($this->effective_approval_status === 'Rejected') {
            return 'Schedule Rejected';
        }

        if ($this->canStartDirectly() || $this->canStartWithEmergencyOverride()) {
            return null;
        }

        return match ($this->effective_approval_status) {
            'Revision Requested' => 'Schedule Revision Required',
            default              => 'Awaiting Admin Approval',
        };
    }

    /**
     * Scope schedules visible to the authenticated user according to SORS RBAC.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['or-coordinator', 'admin', 'super_admin'])) {
            return $query;
        }

        if ($user->hasRole('doctor')) {
            return $query->where(function (Builder $q) use ($user) {
                $q->whereHas('surgeryRequest', fn (Builder $rq) => $rq->where('doctor_id', $user->id))
                    ->orWhereHas('surgicalTeam', function (Builder $tq) use ($user) {
                        $tq->where('surgeon_id', $user->id)
                            ->orWhereHas('members', fn (Builder $mq) => $mq->where('user_id', $user->id));
                    });
            });
        }

        if ($user->hasRole('or-staff')) {
            return $query->whereHas('surgicalTeam.members', function (Builder $mq) use ($user) {
                $mq->where('user_id', $user->id);
            });
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Check whether a given user (doctor or OR staff) is assigned to this schedule.
     */
    public function isAssignedToUser(User $user): bool
    {
        if ($this->surgeryRequest && (int) $this->surgeryRequest->doctor_id === (int) $user->id) {
            return true;
        }

        if (! $this->surgical_team_id) {
            return false;
        }

        $team = $this->surgicalTeam;
        if (! $team) {
            return false;
        }

        if ((int) $team->surgeon_id === (int) $user->id) {
            return true;
        }

        return $team->members()->where('user_id', $user->id)->exists();
    }

    /**
     * Detect whether an Operating Room has an overlapping active schedule in the given window.
     */
    public static function findRoomConflict(
        int $operatingRoomId,
        $scheduledAt,
        int $durationMinutes,
        ?int $ignoreScheduleId = null
    ): ?self {
        $start = Carbon::parse($scheduledAt);
        $end   = $start->copy()->addMinutes(max(1, $durationMinutes));

        $candidates = self::with('surgeryRequest')
            ->where('operating_room_id', $operatingRoomId)
            ->whereIn('status', ['Scheduled', 'Delayed', 'In Progress'])
            ->when($ignoreScheduleId, fn (Builder $q) => $q->where('id', '!=', $ignoreScheduleId))
            ->get();

        foreach ($candidates as $existing) {
            $existingStart = Carbon::parse($existing->scheduled_at);
            $existingEnd   = $existingStart->copy()->addMinutes(max(1, (int) ($existing->duration_minutes ?: 60)));

            if ($existingStart->lt($end) && $start->lt($existingEnd)) {
                return $existing;
            }
        }

        return null;
    }

    /**
     * Detect whether a Surgical Team has an overlapping active schedule in the given window.
     */
    public static function findTeamConflict(
        ?int $surgicalTeamId,
        $scheduledAt,
        int $durationMinutes,
        ?int $ignoreScheduleId = null
    ): ?self {
        if (! $surgicalTeamId) {
            return null;
        }

        $start = Carbon::parse($scheduledAt);
        $end   = $start->copy()->addMinutes(max(1, $durationMinutes));

        $candidates = self::with('surgeryRequest')
            ->where('surgical_team_id', $surgicalTeamId)
            ->whereIn('status', ['Scheduled', 'Delayed', 'In Progress'])
            ->when($ignoreScheduleId, fn (Builder $q) => $q->where('id', '!=', $ignoreScheduleId))
            ->get();

        foreach ($candidates as $existing) {
            $existingStart = Carbon::parse($existing->scheduled_at);
            $existingEnd   = $existingStart->copy()->addMinutes(max(1, (int) ($existing->duration_minutes ?: 60)));

            if ($existingStart->lt($end) && $start->lt($existingEnd)) {
                return $existing;
            }
        }

        return null;
    }
}
