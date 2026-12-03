<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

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

    public function testAssignments(): HasMany
    {
        return $this->hasMany(SpecimenRequestedTest::class, 'specimen_id')
            ->orderByDesc('is_current')
            ->orderBy('id');
    }

    public function currentTestAssignments(): HasMany
    {
        return $this->hasMany(SpecimenRequestedTest::class, 'specimen_id')
            ->where('is_current', true)
            ->orderBy('id');
    }

    public function requestedTests(): BelongsToMany
    {
        return $this->belongsToMany(LabRequestItem::class, 'specimen_requested_test', 'specimen_id', 'requested_test_id')
            ->withPivot(['is_current', 'active_flag', 'assigned_at', 'assigned_by', 'replaced_at', 'replacement_reason'])
            ->withTimestamps();
    }

    public function currentRequestedTests(): BelongsToMany
    {
        return $this->requestedTests()->wherePivot('is_current', true);
    }

    /**
     * Resolve all requested tests currently assigned to this specimen (or historical tests if rejected),
     * falling back cleanly to legacy `requestItem` when no pivot rows exist.
     */
    public function effectiveRequestedTests(): Collection
    {
        $tests = $this->relationLoaded('currentRequestedTests')
            ? $this->currentRequestedTests
            : $this->currentRequestedTests()->with('labTest')->get();

        if ($tests->isNotEmpty()) {
            return $tests;
        }

        // For rejected/historical specimens, return all historically assigned tests
        $all = $this->relationLoaded('requestedTests')
            ? $this->requestedTests
            : $this->requestedTests()->with('labTest')->get();

        if ($all->isNotEmpty()) {
            return $all;
        }

        if ($this->requestItem) {
            return collect([$this->requestItem]);
        }

        return collect();
    }

    public function getAssociatedTestsSummaryAttribute(): string
    {
        $tests = $this->effectiveRequestedTests();
        if ($tests->isEmpty()) {
            return 'General / Request-level';
        }

        return $tests->map(fn (LabRequestItem $it) => $it->labTest?->name ?? 'Lab Test')->unique()->implode(', ');
    }

    /**
     * Resolve the accurate display Specimen Type for this single specimen record.
     * Never displays misleading "Multiple Specimens" on an individual specimen record;
     * falls back to the associated Test Catalog specimen_type or "Not specified".
     */
    public function getDisplaySpecimenTypeAttribute(): string
    {
        $raw = trim((string) $this->specimen_type);
        $isPlaceholder = $raw === ''
            || strcasecmp($raw, 'Multiple Specimens') === 0
            || strcasecmp($raw, 'Not specified') === 0;

        if (! $isPlaceholder) {
            return $raw;
        }

        $catalogTypes = $this->effectiveRequestedTests()
            ->map(fn (LabRequestItem $it) => trim((string) ($it->labTest?->specimen_type ?? '')))
            ->filter(fn (string $t) => $t !== '' && strcasecmp($t, 'Multiple Specimens') !== 0 && strcasecmp($t, 'Not specified') !== 0)
            ->unique()
            ->values();

        if ($catalogTypes->isNotEmpty()) {
            return $catalogTypes->implode(', ');
        }

        return 'Not specified';
    }

    /**
     * Resolve the accurate display Container Type for this single specimen record.
     * Returns "Not specified" when genuinely unconfigured rather than inventing a container.
     */
    public function getDisplayContainerTypeAttribute(): string
    {
        $raw = trim((string) $this->container_type);
        $isPlaceholder = $raw === ''
            || strcasecmp($raw, 'Per Component Test') === 0
            || strcasecmp($raw, 'Not specified') === 0;

        if (! $isPlaceholder) {
            return $raw;
        }

        $catalogContainers = $this->effectiveRequestedTests()
            ->map(fn (LabRequestItem $it) => trim((string) ($it->labTest?->required_container ?? '')))
            ->filter(fn (string $c) => $c !== '' && strcasecmp($c, 'Per Component Test') !== 0 && strcasecmp($c, 'Not specified') !== 0)
            ->unique()
            ->values();

        if ($catalogContainers->isNotEmpty()) {
            return $catalogContainers->implode(', ');
        }

        return 'Not specified';
    }

    public function isSuperseded(): bool
    {
        if ($this->relationLoaded('replacements') ? $this->replacements->isNotEmpty() : $this->replacements()->exists()) {
            return true;
        }

        $hasAnyAssignments = $this->relationLoaded('testAssignments')
            ? $this->testAssignments->isNotEmpty()
            : $this->testAssignments()->exists();

        if ($hasAnyAssignments) {
            $hasCurrent = $this->relationLoaded('currentTestAssignments')
                ? $this->currentTestAssignments->isNotEmpty()
                : $this->currentTestAssignments()->exists();

            if (! $hasCurrent) {
                return true;
            }
        }

        return false;
    }

    public function isCurrentActive(): bool
    {
        return $this->status !== self::STATUS_REJECTED
            && $this->acceptance_status !== self::ACCEPTANCE_REJECTED
            && ! $this->isSuperseded();
    }

    public function getDisplayLifecycleLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_AWAITING         => 'Pending Collection',
            self::STATUS_ACCEPTED         => 'Ready for Testing',
            self::STATUS_REJECTED         => 'Rejected / Unsuitable',
            default                       => (string) $this->status,
        };
    }

    /**
     * Clear multi-specimen receiving status label derived strictly from existing status fields.
     */
    public function getReceivingStatusLabelAttribute(): string
    {
        if ($this->status === self::STATUS_AWAITING) {
            return $this->replaced_specimen_id ? 'Replacement Awaiting Receipt' : 'Awaiting Receipt';
        }

        return match ($this->status) {
            self::STATUS_RECEIVED,
            self::STATUS_UNDER_INSPECTION => 'Received / Under Inspection',
            self::STATUS_ACCEPTED         => 'Accepted / Ready for Testing',
            self::STATUS_PROCESSING       => 'Processing',
            self::STATUS_COMPLETED        => 'Completed',
            self::STATUS_REJECTED         => 'Rejected',
            default                       => (string) $this->status,
        };
    }

    /**
     * True when the specimen can be processed through receiving/inspection or direct testing confirmation.
     */
    public function canReceiveOrInspect(): bool
    {
        return in_array($this->status, [
            self::STATUS_AWAITING,
            self::STATUS_RECEIVED,
            self::STATUS_UNDER_INSPECTION,
        ], true)
            && $this->acceptance_status !== self::ACCEPTANCE_REJECTED
            && ! $this->isSuperseded();
    }

    /**
     * Build the specimen-type- and catalog-aware pre-analytical inspection checklist.
     * Adapts automatically so MedTech staff are never forced to check irrelevant criteria
     * (e.g., hemolysis/clot checks never appear for Urine or Stool; clot checks never appear for Serum SST).
     *
     * @return array{core: array<string, string>, specific: array<string, string>}
     */
    public function getApplicableInspectionChecks(): array
    {
        $type      = trim((string) $this->specimen_type);
        $container = trim((string) $this->container_type);
        $combined  = strtolower($type . ' ' . $container);

        $tests = $this->effectiveRequestedTests();
        $minVolumes = $tests->map(fn (LabRequestItem $it) => $it->labTest?->min_specimen_volume)
            ->filter()
            ->unique()
            ->values()
            ->all();
        $fastingRequired = $tests->contains(fn (LabRequestItem $it) => (bool) ($it->labTest?->fasting_required));
        $handlingNotes   = $tests->map(fn (LabRequestItem $it) => $it->labTest?->handling_instructions)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $isBloodFamily    = (bool) preg_match('/\b(blood|serum|plasma)\b/i', $combined);
        $isSerumClotTube  = (bool) preg_match('/\b(serum|sst|gold[\s-]*top|red[\s-]*top|clot\s*activator)\b/i', $combined);
        $isAnticoagulated = $isBloodFamily && ! $isSerumClotTube && (bool) preg_match('/\b(edta|citrate|heparin|lavender|purple|light\s*blue|blue[\s-]*top|green[\s-]*top|whole\s*blood|plasma)\b/i', $combined);
        $isUrine          = (bool) preg_match('/\burine\b/i', $combined);
        $isStool          = (bool) preg_match('/\b(stool|fecal|faecal)\b/i', $combined);

        $quantityLabel = 'Specimen quantity is sufficient';
        if (! empty($minVolumes)) {
            $quantityLabel .= ' (Min required: ' . implode(' / ', $minVolumes) . ')';
        }

        $conditionLabel = match (true) {
            $isUrine => 'Specimen condition is acceptable for urinalysis',
            $isStool => 'Specimen condition is acceptable for fecalysis',
            $isBloodFamily => 'Specimen condition is acceptable for blood analysis',
            default => 'Specimen condition is acceptable',
        };

        $core = [
            'patient_identity_verified' => 'Patient identity and specimen label are consistent',
            'specimen_type_verified'    => 'Specimen type matches the laboratory request',
            'labeling_verified'         => 'Specimen ID and labeling are legible',
            'container_suitable'        => 'Container is appropriate, intact, and properly sealed',
            'quantity_sufficient'       => $quantityLabel,
            'condition_acceptable'      => $conditionLabel,
        ];

        $specific = [];

        if ($isBloodFamily) {
            $specific['no_hemolysis'] = 'No visible hemolysis or gross lipemia';
        }

        if ($isAnticoagulated) {
            $specific['no_clots'] = 'No clots or micro-clots in anticoagulated tube';
        }

        if ($isUrine) {
            $specific['urine_uncontaminated'] = 'Urine container leak-free and free of visible fecal/external contamination';
        }

        if ($isStool) {
            $specific['stool_uncontaminated'] = 'Stool specimen free of urine or water contamination';
        }

        if ($fastingRequired) {
            $specific['fasting_verified'] = 'Patient fasting requirement verified per Test Catalog';
        }

        if (! empty($handlingNotes)) {
            $specific['handling_followed'] = 'Special handling requirements verified (' . implode('; ', $handlingNotes) . ')';
        }

        return [
            'core'     => $core,
            'specific' => $specific,
        ];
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
        if ($this->status === self::STATUS_REJECTED || $this->acceptance_status === self::ACCEPTANCE_REJECTED || $this->isSuperseded()) {
            return false;
        }

        if (in_array($this->status, [self::STATUS_PROCESSING, self::STATUS_COMPLETED], true)) {
            return true;
        }

        return $this->status === self::STATUS_ACCEPTED
            && $this->acceptance_status === self::ACCEPTANCE_ACCEPTED;
    }

    /**
     * True when MedTech can click "Proceed to Testing" directly on this specimen from Lab Requests.
     */
    public function canProceedDirectlyToTesting(): bool
    {
        if ($this->status === self::STATUS_REJECTED || $this->acceptance_status === self::ACCEPTANCE_REJECTED || $this->isSuperseded()) {
            return false;
        }

        return in_array($this->status, [
            self::STATUS_AWAITING,
            self::STATUS_RECEIVED,
            self::STATUS_UNDER_INSPECTION,
            self::STATUS_ACCEPTED,
        ], true);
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

    /**
     * A specimen may be flagged Rejected / Unsuitable at any active stage prior to completion
     * (including directly from Lab Requests without requiring a separate receiving step).
     */
    public function canReject(): bool
    {
        if ($this->isSuperseded()) {
            return false;
        }

        return in_array($this->status, [
            self::STATUS_AWAITING,
            self::STATUS_RECEIVED,
            self::STATUS_UNDER_INSPECTION,
            self::STATUS_ACCEPTED,
            self::STATUS_PROCESSING,
        ], true);
    }

    public function canStartProcessing(): bool
    {
        return $this->status === self::STATUS_ACCEPTED
            && $this->acceptance_status === self::ACCEPTANCE_ACCEPTED
            && ! $this->isSuperseded();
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
