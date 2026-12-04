<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PharmacyOrderRequest extends Model
{
    protected $table = 'pharmacy_order_requests';

    public const STATUS_DRAFT               = 'Draft';
    public const STATUS_SUBMITTED           = 'Submitted';
    public const STATUS_UNDER_REVIEW        = 'Under Review';
    public const STATUS_RECEIVED            = 'Received by Subsystem';
    public const STATUS_APPROVED            = 'Approved';
    public const STATUS_ISSUED              = 'Issued';
    public const STATUS_PARTIALLY_FULFILLED = 'Partially Fulfilled';
    public const STATUS_FULFILLED           = 'Fulfilled';
    public const STATUS_REJECTED            = 'Rejected';
    public const STATUS_CANCELLED           = 'Cancelled';

    // Confirmed receiving subsystem API statuses (GET /requisitions/{requisition_number})
    public const EXTERNAL_STATUS_PENDING_APPROVAL = 'pending_approval';
    public const EXTERNAL_STATUS_APPROVED         = 'approved';
    public const EXTERNAL_STATUS_ISSUED           = 'issued';
    public const EXTERNAL_STATUS_ACKNOWLEDGED     = 'acknowledged';
    public const EXTERNAL_STATUS_REJECTED         = 'rejected';
    public const EXTERNAL_STATUS_CANCELLED        = 'cancelled';

    public const EXTERNAL_STATUSES = [
        self::EXTERNAL_STATUS_PENDING_APPROVAL,
        self::EXTERNAL_STATUS_APPROVED,
        self::EXTERNAL_STATUS_ISSUED,
        self::EXTERNAL_STATUS_ACKNOWLEDGED,
        self::EXTERNAL_STATUS_REJECTED,
        self::EXTERNAL_STATUS_CANCELLED,
    ];

    public const EXTERNAL_STATUS_LABELS = [
        self::EXTERNAL_STATUS_PENDING_APPROVAL => 'Pending Approval',
        self::EXTERNAL_STATUS_APPROVED         => 'Approved / Preparing',
        self::EXTERNAL_STATUS_ISSUED           => 'Issued (To Receive)',
        self::EXTERNAL_STATUS_ACKNOWLEDGED     => 'Received / Completed (Receiver Side)',
        self::EXTERNAL_STATUS_REJECTED         => 'Rejected',
        self::EXTERNAL_STATUS_CANCELLED        => 'Cancelled',
    ];

    public const INTEGRATION_NOT_SENT        = 'Not Sent (Draft)';
    public const INTEGRATION_PENDING         = 'Pending Subsystem Integration';
    public const INTEGRATION_SENDING         = 'Sending';
    public const INTEGRATION_ACKNOWLEDGED    = 'Acknowledged by Subsystem';
    public const INTEGRATION_INCOMPLETE_ACK  = 'Incomplete Response — Verification Needed';
    public const INTEGRATION_FAILED          = 'Integration Failed';
    public const INTEGRATION_STALE_UNCERTAIN = 'Transmission Stale — Verification Needed';

    /**
     * Seconds after which an in-flight `Sending` attempt is considered stale (e.g., crash / killed worker).
     * Stale attempts are NEVER auto-resent; they must be transitioned to manual verification first.
     */
    public const STALE_SENDING_TIMEOUT_SECONDS = 120;

    public const PRIORITY_LOW    = 'Low';
    public const PRIORITY_NORMAL = 'Normal';
    public const PRIORITY_HIGH   = 'High';
    public const PRIORITY_URGENT = 'Urgent';

    public const PRIORITIES = [
        self::PRIORITY_LOW,
        self::PRIORITY_NORMAL,
        self::PRIORITY_HIGH,
        self::PRIORITY_URGENT,
    ];

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SUBMITTED,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_RECEIVED,
        self::STATUS_APPROVED,
        self::STATUS_ISSUED,
        self::STATUS_PARTIALLY_FULFILLED,
        self::STATUS_FULFILLED,
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
    ];

    public const ALLOWED_TRANSITIONS = [
        self::STATUS_DRAFT               => [self::STATUS_SUBMITTED, self::STATUS_CANCELLED],
        self::STATUS_SUBMITTED           => [self::STATUS_UNDER_REVIEW, self::STATUS_RECEIVED, self::STATUS_CANCELLED, self::STATUS_REJECTED],
        self::STATUS_UNDER_REVIEW        => [self::STATUS_RECEIVED, self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_CANCELLED],
        self::STATUS_RECEIVED            => [self::STATUS_UNDER_REVIEW, self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_CANCELLED],
        self::STATUS_APPROVED            => [self::STATUS_ISSUED, self::STATUS_PARTIALLY_FULFILLED, self::STATUS_FULFILLED, self::STATUS_CANCELLED],
        self::STATUS_ISSUED              => [self::STATUS_PARTIALLY_FULFILLED, self::STATUS_FULFILLED, self::STATUS_CANCELLED],
        self::STATUS_PARTIALLY_FULFILLED => [self::STATUS_PARTIALLY_FULFILLED, self::STATUS_FULFILLED],
        self::STATUS_FULFILLED           => [],
        self::STATUS_REJECTED            => [],
        self::STATUS_CANCELLED           => [],
    ];

    public function canTransitionTo(string $targetStatus): bool
    {
        $allowed = self::ALLOWED_TRANSITIONS[$this->status] ?? [];

        return in_array($targetStatus, $allowed, true);
    }

    public const DESTINATION_SUBSYSTEMS = [
        'Central Supply & Inventory Subsystem',
        'Procurement & Logistics Subsystem',
        'Laboratory Information Subsystem (LIS)',
        'Radiology Information Subsystem (RIS)',
        'Surgery & Operating Room Subsystem (SORS)',
        'Diet & Nutrition Management Subsystem (DNMS)',
    ];

    protected $fillable = [
        'order_reference',
        'requesting_department',
        'destination_subsystem',
        'priority',
        'requested_by',
        'request_date',
        'reason',
        'remarks',
        'status',
        'integration_status',
        'idempotency_key',
        'integration_attempts',
        'last_integration_attempt_at',
        'integration_acknowledged_at',
        'last_integration_http_status',
        'external_subsystem_reference',
        'external_requisition_number',
        'external_subsystem_status',
        'external_status_synced_at',
        'external_acknowledged_at',
        'integration_error',
        'approved_by_name',
        'approved_by_user_id',
        'approved_at',
        'approval_notes',
        'fulfilled_by_name',
        'fulfilled_by_user_id',
        'fulfilled_at',
        'fulfillment_notes',
        'submitted_at',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
    ];

    protected $casts = [
        'request_date'                => 'datetime',
        'last_integration_attempt_at' => 'datetime',
        'integration_acknowledged_at' => 'datetime',
        'external_status_synced_at'   => 'datetime',
        'external_acknowledged_at'    => 'datetime',
        'integration_attempts'        => 'integer',
        'last_integration_http_status'=> 'integer',
        'approved_at'                 => 'datetime',
        'fulfilled_at'                => 'datetime',
        'submitted_at'                => 'datetime',
        'cancelled_at'                => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PharmacyOrderRequestItem::class, 'pharmacy_order_request_id');
    }

    public function receivings(): HasMany
    {
        return $this->hasMany(PharmacySupplyReceiving::class, 'pharmacy_order_request_id')->latest('id');
    }

    public function requestedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function fulfilledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fulfilled_by_user_id');
    }

    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function getTotalRequestedQuantityAttribute(): int
    {
        if ($this->relationLoaded('items')) {
            return (int) $this->items->sum('quantity_requested');
        }

        return (int) $this->items()->sum('quantity_requested');
    }

    public function getTotalFulfilledQuantityAttribute(): int
    {
        if ($this->relationLoaded('items')) {
            return (int) $this->items->sum('quantity_fulfilled');
        }

        return (int) $this->items()->sum('quantity_fulfilled');
    }

    public function getExternalOrderReferenceAttribute(): ?string
    {
        return $this->external_subsystem_reference;
    }

    /**
     * Physical delivery receiving eligibility:
     * - `Issued` and `Partially Fulfilled` are eligible for physical receiving.
     * - `Approved` is eligible ONLY for manual non-API approvals (where `external_subsystem_status`
     *   is not `approved` / preparing). API-synced `approved` (Approved / Preparing) MUST wait
     *   for `issued` (`STATUS_ISSUED`) before unlocking physical receiving.
     * - API acknowledgment (`Submitted` + `Acknowledged by Subsystem`) and legacy `Received by Subsystem`
     *   NEVER unlock physical receiving.
     */
    public function isReadyForReceiving(): bool
    {
        if (in_array($this->status, [
            self::STATUS_ISSUED,
            self::STATUS_PARTIALLY_FULFILLED,
        ], true)) {
            return true;
        }

        if ($this->status === self::STATUS_APPROVED) {
            return $this->external_subsystem_status !== self::EXTERNAL_STATUS_APPROVED;
        }

        return false;
    }

    /**
     * Query scope mirroring `isReadyForReceiving()` so all Receive Deliveries lists stay consistent.
     */
    public function scopeReadyForReceiving(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereIn('status', [
                self::STATUS_ISSUED,
                self::STATUS_PARTIALLY_FULFILLED,
            ])->orWhere(function (Builder $approvedQ) {
                $approvedQ->where('status', self::STATUS_APPROVED)
                    ->where(function (Builder $extQ) {
                        $extQ->whereNull('external_subsystem_status')
                            ->orWhere('external_subsystem_status', '!=', self::EXTERNAL_STATUS_APPROVED);
                    });
            });
        });
    }

    /**
     * Human-readable procurement/approval lifecycle label (kept separate from API integration status).
     */
    public function getDisplayStatusAttribute(): string
    {
        if (
            $this->status === self::STATUS_APPROVED
            && $this->external_subsystem_status === self::EXTERNAL_STATUS_APPROVED
        ) {
            return 'Approved (Preparing)';
        }

        return match ($this->status) {
            self::STATUS_DRAFT                                                          => 'Draft',
            self::STATUS_SUBMITTED, self::STATUS_UNDER_REVIEW                           => 'Submitted',
            self::STATUS_RECEIVED                                                       => 'Subsystem Acknowledged',
            self::STATUS_APPROVED, self::STATUS_ISSUED, self::STATUS_PARTIALLY_FULFILLED => 'To Receive',
            self::STATUS_FULFILLED                                                      => 'Fulfilled',
            self::STATUS_REJECTED, self::STATUS_CANCELLED                               => 'Cancelled',
            default                                                                     => (string) $this->status,
        };
    }

    /**
     * Human-readable label for the last synced receiver API status.
     */
    public function getExternalStatusLabelAttribute(): ?string
    {
        if ($this->external_subsystem_status === null) {
            return null;
        }

        return self::EXTERNAL_STATUS_LABELS[$this->external_subsystem_status]
            ?? $this->external_subsystem_status;
    }

    public function buildDeterministicIdempotencyKey(): string
    {
        return 'PMS-SR-' . $this->id . '-' . $this->order_reference;
    }

    public function isAcknowledgedBySubsystem(): bool
    {
        return $this->integration_acknowledged_at !== null
            || in_array($this->integration_status, [
                self::INTEGRATION_ACKNOWLEDGED,
                'Delivered to Subsystem',
                'Received / Verified by Subsystem',
            ], true);
    }

    public function isTransmissionStale(?int $timeoutSeconds = null): bool
    {
        if ($this->integration_status !== self::INTEGRATION_SENDING) {
            return false;
        }

        if ($this->last_integration_attempt_at === null) {
            return true;
        }

        $cutoff = now()->subSeconds($timeoutSeconds ?? self::STALE_SENDING_TIMEOUT_SECONDS);

        return $this->last_integration_attempt_at->lte($cutoff);
    }

    public function isTransmissionInFlight(?int $timeoutSeconds = null): bool
    {
        return $this->integration_status === self::INTEGRATION_SENDING
            && ! $this->isTransmissionStale($timeoutSeconds);
    }

    public function requiresManualVerificationBeforeRetry(): bool
    {
        return in_array($this->integration_status, [
            self::INTEGRATION_STALE_UNCERTAIN,
            self::INTEGRATION_INCOMPLETE_ACK,
        ], true);
    }

    public function canRetryTransmission(): bool
    {
        if ($this->status !== self::STATUS_SUBMITTED || $this->isAcknowledgedBySubsystem()) {
            return false;
        }

        return in_array($this->integration_status, [
            self::INTEGRATION_FAILED,
            self::INTEGRATION_PENDING,
            self::INTEGRATION_STALE_UNCERTAIN,
            self::INTEGRATION_INCOMPLETE_ACK,
        ], true);
    }
}
