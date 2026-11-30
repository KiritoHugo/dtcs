<?php

namespace App\Models;

use App\Traits\HasStatusBadge;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Prescription issued by a doctor for a patient.
 *
 * Simplified two-status operational workflow:
 *   - Pending   : Active physician order ready for pharmacist review & dispensing (including partially fulfilled orders).
 *   - Dispensed : All prescribed medication quantities have been fulfilled.
 *
 * Exception statuses (kept separate from operational queues, with mandatory reason & audit trail):
 *   - Returned  : Returned to doctor for clinical revision.
 *   - Rejected  : Rejected by pharmacist as invalid/contraindicated.
 *   - Cancelled : Cancelled by ordering doctor before dispensing.
 */
class Prescription extends Model
{
    use HasStatusBadge;

    public const STATUS_PENDING   = 'Pending';
    public const STATUS_DISPENSED = 'Dispensed';
    public const STATUS_RETURNED  = 'Returned';
    public const STATUS_REJECTED  = 'Rejected';
    public const STATUS_CANCELLED = 'Cancelled';

    public const OPERATIONAL_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_DISPENSED,
    ];

    public const EXCEPTION_STATUSES = [
        self::STATUS_RETURNED,
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'prescription_no', 'patient_id', 'doctor_id', 'status',
        'notes', 'diagnosis', 'prescribed_at', 'verified_by', 'verified_at',
        'verification_notes', 'rejection_reason', 'rejected_by', 'rejected_at',
        'dispensing_hold', 'dispensing_hold_reason', 'dispensing_hold_by', 'dispensing_hold_at',
        'clarification_requested', 'clarification_reason', 'clarification_requested_by',
        'clarification_requested_at', 'clarification_resolved_at',
    ];

    protected $casts = [
        'prescribed_at'              => 'datetime',
        'verified_at'                => 'datetime',
        'rejected_at'                => 'datetime',
        'dispensing_hold'            => 'boolean',
        'dispensing_hold_at'         => 'datetime',
        'clarification_requested'    => 'boolean',
        'clarification_requested_at' => 'datetime',
        'clarification_resolved_at'  => 'datetime',
    ];

    public function patient(): BelongsTo                  { return $this->belongsTo(Patient::class); }
    public function doctor(): BelongsTo                   { return $this->belongsTo(User::class, 'doctor_id'); }
    public function verifiedBy(): BelongsTo               { return $this->belongsTo(User::class, 'verified_by'); }
    public function rejectedBy(): BelongsTo               { return $this->belongsTo(User::class, 'rejected_by'); }
    public function dispensingHoldBy(): BelongsTo         { return $this->belongsTo(User::class, 'dispensing_hold_by'); }
    public function clarificationRequestedBy(): BelongsTo { return $this->belongsTo(User::class, 'clarification_requested_by'); }
    public function items(): HasMany                      { return $this->hasMany(PrescriptionItem::class); }
    public function posTransactions(): HasMany            { return $this->hasMany(PharmacyPosTransaction::class); }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isDispensed(): bool
    {
        return $this->status === self::STATUS_DISPENSED;
    }

    public function isException(): bool
    {
        return in_array($this->status, self::EXCEPTION_STATUSES, true);
    }

    public function isOnDispensingHold(): bool
    {
        return (bool) $this->dispensing_hold;
    }

    public function hasOpenClarificationRequest(): bool
    {
        return (bool) $this->clarification_requested;
    }

    public function getTotalPrescribedQuantityAttribute(): int
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        return (int) $items->sum('quantity');
    }

    public function getTotalDispensedQuantityAttribute(): int
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('dispensingRecords')->get();
        return (int) $items->sum(fn (PrescriptionItem $item) => $item->dispensed_quantity);
    }

    public function getTotalRemainingQuantityAttribute(): int
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('dispensingRecords')->get();
        return (int) $items->sum(fn (PrescriptionItem $item) => $item->remaining_quantity);
    }

    public function getHasPartialDispensingAttribute(): bool
    {
        return $this->isPending() && $this->total_dispensed_quantity > 0 && $this->total_remaining_quantity > 0;
    }
}
