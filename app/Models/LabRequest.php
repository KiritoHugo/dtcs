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
        'financial_status',
        'billing_mode',
        'emergency_billing_exception',
        'billing_forwarding_status',
        'external_billing_reference',
        'billing_confirmed_at',
        'subtotal_amount',
        'surcharge_amount',
        'total_amount',
        'clinical_notes',
        'specimen_type',
        'requested_at',
        'received_at',
        'completed_at',
    ];

    protected $casts = [
        'requested_at'                => 'datetime',
        'received_at'                 => 'datetime',
        'completed_at'                => 'datetime',
        'billing_confirmed_at'        => 'datetime',
        'emergency_billing_exception' => 'boolean',
        'subtotal_amount'             => 'decimal:2',
        'surcharge_amount'            => 'decimal:2',
        'total_amount'                => 'decimal:2',
    ];

    public function billingForwarding()
    {
        return $this->hasOne(DiagnosticBillingForwarding::class, 'order_id')
            ->where('order_type', DiagnosticBillingForwarding::ORDER_TYPE_LAB);
    }

    public function getFinancialStatusBadgeClassAttribute(): string
    {
        return match ($this->financial_status ?? DiagnosticBillingForwarding::FINANCIAL_UNPAID) {
            DiagnosticBillingForwarding::FINANCIAL_PAID               => 'bg-success',
            DiagnosticBillingForwarding::FINANCIAL_CHARGED_TO_ACCOUNT => 'bg-primary',
            DiagnosticBillingForwarding::FINANCIAL_WAIVED             => 'bg-info text-dark',
            DiagnosticBillingForwarding::FINANCIAL_REFUNDED           => 'bg-secondary',
            default                                                   => 'bg-warning text-dark',
        };
    }

    /**
     * Financial status never blocks emergency clinical execution or inpatient clinical workflow.
     */
    public function canProceedClinically(): bool
    {
        if (in_array($this->status, ['Cancelled', 'Completed'], true)) {
            return false;
        }

        if ($this->emergency_billing_exception || $this->priority === 'Emergency' || $this->billing_mode === DiagnosticBillingForwarding::MODE_INPATIENT) {
            return true;
        }

        return in_array($this->financial_status, [
            DiagnosticBillingForwarding::FINANCIAL_PAID,
            DiagnosticBillingForwarding::FINANCIAL_CHARGED_TO_ACCOUNT,
            DiagnosticBillingForwarding::FINANCIAL_WAIVED,
        ], true);
    }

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
     * Multi-specimen receiving progress summary for this Laboratory Request.
     *
     * @return array{
     *   expected: int,
     *   accepted: int,
     *   awaiting: int,
     *   under_inspection: int,
     *   rejected: int,
     *   replacement_awaiting: int,
     *   all_accepted: bool,
     *   percent: int,
     *   label: string
     * }
     */
    public function getReceivingProgress(): array
    {
        $allSpecimens = $this->relationLoaded('specimens')
            ? $this->specimens
            : $this->specimens()->get();

        $active = $this->activeSpecimens();

        $expected            = $active->count();
        $accepted            = $active->filter(fn (LabSpecimen $s) => $s->isEligibleForTesting())->count();
        $awaiting            = $active->filter(fn (LabSpecimen $s) => $s->status === LabSpecimen::STATUS_AWAITING)->count();
        $underInspection     = $active->filter(fn (LabSpecimen $s) => in_array($s->status, [LabSpecimen::STATUS_RECEIVED, LabSpecimen::STATUS_UNDER_INSPECTION], true))->count();
        $rejected            = $allSpecimens->filter(fn (LabSpecimen $s) => $s->status === LabSpecimen::STATUS_REJECTED)->count();
        $replacementAwaiting = $active->filter(fn (LabSpecimen $s) => $s->status === LabSpecimen::STATUS_AWAITING && $s->replaced_specimen_id !== null)->count();
        $allAccepted         = $expected > 0 && $accepted === $expected;
        $percent             = $expected > 0 ? (int) round(($accepted / $expected) * 100) : 0;

        return [
            'expected'             => $expected,
            'accepted'             => $accepted,
            'awaiting'             => $awaiting,
            'under_inspection'     => $underInspection,
            'rejected'             => $rejected,
            'replacement_awaiting' => $replacementAwaiting,
            'all_accepted'         => $allAccepted,
            'percent'              => $percent,
            'label'                => "{$accepted} of {$expected} accepted",
        ];
    }

    public function getReceivingProgressAttribute(): array
    {
        return $this->getReceivingProgress();
    }

    /**
     * Check whether a specific test item on this request has an accepted current specimen eligible for testing.
     * Supports shared multi-test specimens (`specimen_requested_test`) as well as legacy 1:1 specimens.
     */
    public function isItemEligibleForTesting(LabRequestItem $item): bool
    {
        if ($this->status === 'Cancelled' || $item->status === 'Cancelled') {
            return false;
        }

        // 1. Authoritative check via `specimen_requested_test` current active assignment
        $currentPivotSpecimen = $item->currentSpecimenAssignment()->with('specimen')->first()?->specimen;
        if ($currentPivotSpecimen !== null) {
            return $currentPivotSpecimen->isEligibleForTesting();
        }

        $active = $this->activeSpecimens();

        // Legacy compatibility: pre-existing In Progress request with zero specimen rows
        if ($active->isEmpty()) {
            return $this->status === 'In Progress' || $item->status === 'In Progress';
        }

        // 2. Check legacy item-specific specimen(s)
        $itemSpecimens = $active->where('lab_request_item_id', $item->id);
        if ($itemSpecimens->isNotEmpty()) {
            return $itemSpecimens->every(fn (LabSpecimen $s) => $s->isEligibleForTesting());
        }

        // 3. Otherwise check request-level specimens (excluding multi-test pivot specimens not assigned to this item)
        $reqLevel = $active->whereNull('lab_request_item_id')
            ->filter(fn (LabSpecimen $s) => ! $s->testAssignments()->exists());
        if ($reqLevel->isEmpty()) {
            return false;
        }

        return $reqLevel->every(fn (LabSpecimen $s) => $s->isEligibleForTesting());
    }

    /**
     * Synchronize overall LabRequest status accurately from its individual requested tests,
     * released results, and active specimens without prematurely marking multi-specimen requests ready.
     */
    public function syncOverallStatus(): void
    {
        if ($this->status === 'Cancelled') {
            return;
        }

        $items = $this->items()->with('result')->where('status', '!=', 'Cancelled')->get();
        if ($items->isEmpty()) {
            return;
        }

        $releasedCount = $items->filter(fn (LabRequestItem $it) => $it->result && $it->result->status === 'Released')->count();

        if ($releasedCount === $items->count()) {
            $this->update([
                'status'       => 'Completed',
                'completed_at' => $this->completed_at ?? now(),
            ]);

            return;
        }

        if ($releasedCount > 0) {
            $this->update(['status' => 'Partially Completed']);

            return;
        }

        if ($this->fresh(['specimens', 'items'])->isReadyForProcessing() && $this->status === 'Pending') {
            $this->update([
                'status'      => 'In Progress',
                'received_at' => $this->received_at ?? now(),
            ]);
        }
    }
}
