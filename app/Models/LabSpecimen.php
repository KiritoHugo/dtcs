<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Unified Laboratory Specimen Tracking record.
 * Supports multi-specimen requests and recollection/replacement while preserving audit history.
 */
class LabSpecimen extends Model
{
    public const STATUS_AWAITING         = 'Awaiting Specimen';
    public const STATUS_RECEIVED         = 'Received';
    public const STATUS_UNDER_INSPECTION = 'Under Inspection';
    public const STATUS_ACCEPTED         = 'Accepted';
    public const STATUS_REJECTED         = 'Rejected';
    public const STATUS_PROCESSING       = 'Processing';
    public const STATUS_COMPLETED        = 'Completed';

    public const STATUSES = [
        self::STATUS_AWAITING,
        self::STATUS_RECEIVED,
        self::STATUS_UNDER_INSPECTION,
        self::STATUS_ACCEPTED,
        self::STATUS_REJECTED,
        self::STATUS_PROCESSING,
        self::STATUS_COMPLETED,
    ];

    public const ACCEPTANCE_PENDING  = 'Pending';
    public const ACCEPTANCE_ACCEPTED = 'Accepted';
    public const ACCEPTANCE_REJECTED = 'Rejected';

    public const SOURCE_PATIENT  = 'Patient-provided';
    public const SOURCE_HOSPITAL = 'Hospital-collected';
    public const SOURCE_EXTERNAL = 'External facility';

    public const COLLECTION_SOURCES = [
        self::SOURCE_PATIENT,
        self::SOURCE_HOSPITAL,
        self::SOURCE_EXTERNAL,
    ];

    protected $fillable = [
        'specimen_no',
        'lab_request_id',
        'lab_request_item_id',
        'patient_id',
        'specimen_type',
        'container_type',
        'collection_source',
        'collected_at',
        'collected_by_name',
        'received_at',
        'received_by',
        'status',
        'acceptance_status',
        'accepted_by',
        'accepted_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'processing_started_by',
        'processing_started_at',
        'completed_at',
        'replaced_specimen_id',
        'notes',
    ];

    protected $casts = [
        'collected_at'          => 'datetime',
        'received_at'           => 'datetime',
        'accepted_at'           => 'datetime',
        'rejected_at'           => 'datetime',
        'processing_started_at' => 'datetime',
        'completed_at'          => 'datetime',
    ];

    public static function generateSpecimenNo(): string
    {
        $year   = date('Y');
        $prefix = "SPEC-{$year}-";
        $latest = static::where('specimen_no', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('specimen_no');

        $next = 1;
        if ($latest && preg_match('/(\d+)$/', $latest, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            $exists = static::where('specimen_no', $candidate)->exists();
            $next++;
        } while ($exists);

        return $candidate;
    }

    public function labRequest(): BelongsTo
    {
        return $this->belongsTo(LabRequest::class);
    }

    public function requestItem(): BelongsTo
    {
        return $this->belongsTo(LabRequestItem::class, 'lab_request_item_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }

    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function processingStartedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processing_started_by');
    }

    public function replacedSpecimen(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_specimen_id');
    }

    public function replacements(): HasMany
    {
        return $this->hasMany(self::class, 'replaced_specimen_id');
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(LabSpecimenInspection::class)->latest('inspected_at');
    }

    public function latestInspection(): HasOne
    {
        return $this->hasOne(LabSpecimenInspection::class)->latestOfMany('inspected_at');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(LabSpecimenStatusHistory::class)->orderByDesc('changed_at')->orderByDesc('id');
    }

    public function isEligibleForTesting(): bool
    {
        return $this->acceptance_status === self::ACCEPTANCE_ACCEPTED
            && in_array($this->status, [self::STATUS_ACCEPTED, self::STATUS_PROCESSING, self::STATUS_COMPLETED], true);
    }

    public function canReceive(): bool
    {
        return $this->status === self::STATUS_AWAITING;
    }

    public function canInspect(): bool
    {
        return in_array($this->status, [self::STATUS_RECEIVED, self::STATUS_UNDER_INSPECTION], true);
    }

    public function canAcceptOrReject(): bool
    {
        return in_array($this->status, [self::STATUS_RECEIVED, self::STATUS_UNDER_INSPECTION], true);
    }

    public function canStartProcessing(): bool
    {
        return $this->status === self::STATUS_ACCEPTED && $this->acceptance_status === self::ACCEPTANCE_ACCEPTED;
    }

    public function canComplete(): bool
    {
        return in_array($this->status, [self::STATUS_ACCEPTED, self::STATUS_PROCESSING], true)
            && $this->acceptance_status === self::ACCEPTANCE_ACCEPTED;
    }

    public function canRecollect(): bool
    {
        return $this->status === self::STATUS_REJECTED
            && $this->acceptance_status === self::ACCEPTANCE_REJECTED;
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_AWAITING         => 'bg-secondary',
            self::STATUS_RECEIVED         => 'bg-info text-dark',
            self::STATUS_UNDER_INSPECTION => 'bg-warning text-dark',
            self::STATUS_ACCEPTED         => 'bg-success',
            self::STATUS_REJECTED         => 'bg-danger',
            self::STATUS_PROCESSING       => 'bg-primary',
            self::STATUS_COMPLETED        => 'bg-success',
            default                       => 'bg-secondary',
        };
    }

    public function getAcceptanceBadgeClassAttribute(): string
    {
        return match ($this->acceptance_status) {
            self::ACCEPTANCE_ACCEPTED => 'bg-success',
            self::ACCEPTANCE_REJECTED => 'bg-danger',
            default                   => 'bg-warning text-dark',
        };
    }
}
