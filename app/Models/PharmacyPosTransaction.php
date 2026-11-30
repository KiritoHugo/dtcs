<?php

namespace App\Models;

use App\Traits\HasStatusBadge;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PharmacyPosTransaction extends Model
{
    use HasStatusBadge;

    protected $table = 'pharmacy_pos_transactions';

    protected $fillable = [
        'transaction_no',
        'sale_type',
        'patient_type',
        'prescription_id',
        'patient_id',
        'patient_admission_id',
        'admission_no',
        'ward_room',
        'admission_status_snapshot',
        'customer_name',
        'pharmacist_id',
        'terminal_id',
        'store_code',
        'subtotal',
        'discount_type',
        'discount_rate',
        'discount_amount',
        'discount_reference',
        'patient_id_number',
        'discount_authorized_by',
        'discount_approval_status',
        'vatable_sales',
        'vat_exempt_sales',
        'vat_rate',
        'vat_amount',
        'grand_total',
        'payment_method',
        'amount_tendered',
        'change_amount',
        'payment_reference',
        'payment_status',
        'charge_status',
        'billing_forwarding_status',
        'receipt_type',
        'dispensing_status_snapshot',
        'status',
        'is_finalized',
        'posted_by',
        'posted_at',
        'voided_by',
        'voided_at',
        'void_reason',
        'refund_amount',
        'refund_type',
        'refund_reason',
        'refunded_by',
        'refunded_at',
        'idempotency_key',
        'notes',
        'transacted_at',
    ];

    protected $casts = [
        'subtotal'         => 'decimal:2',
        'discount_rate'    => 'decimal:4',
        'discount_amount'  => 'decimal:2',
        'vatable_sales'    => 'decimal:2',
        'vat_exempt_sales' => 'decimal:2',
        'vat_rate'         => 'decimal:4',
        'vat_amount'       => 'decimal:2',
        'grand_total'      => 'decimal:2',
        'amount_tendered'  => 'decimal:2',
        'change_amount'    => 'decimal:2',
        'refund_amount'    => 'decimal:2',
        'is_finalized'     => 'boolean',
        'posted_at'        => 'datetime',
        'voided_at'        => 'datetime',
        'refunded_at'      => 'datetime',
        'transacted_at'    => 'datetime',
    ];

    public const STATUS_COMPLETED = 'Completed';
    public const STATUS_VOIDED    = 'Voided';
    public const STATUS_REFUNDED  = 'Refunded';

    public const ALLOWED_STATUSES = [
        self::STATUS_COMPLETED,
        self::STATUS_VOIDED,
        self::STATUS_REFUNDED,
    ];

    public const PAY_PAID           = 'Paid';
    public const PAY_UNPAID         = 'Unpaid';
    public const PAY_PARTIALLY_PAID = 'Partially Paid';
    public const PAY_PARTIAL        = 'Partially Paid';
    public const PAY_PENDING_CHARGE = 'Pending Charge';
    public const PAY_POSTED_ACCOUNT = 'Posted to Patient Account';
    public const PAY_VOIDED         = 'Voided';
    public const PAY_REFUNDED       = 'Refunded';

    public const CHARGE_PENDING   = 'Pending Charge';
    public const CHARGE_POSTED    = 'Posted to Patient Account';
    public const CHARGE_PAID      = 'Paid';
    public const CHARGE_PARTIAL   = 'Partially Paid';
    public const CHARGE_UNPAID    = 'Unpaid';
    public const CHARGE_CANCELLED = 'Cancelled / Reversed';

    protected static function booted(): void
    {
        static::creating(function (self $txn) {
            $pType  = ucfirst(strtolower((string) ($txn->patient_type ?: 'Outpatient')));
            $txn->patient_type = $pType;
            $method = $txn->payment_method ?: 'Cash';

            // Reject any unsupported Transaction Status values (e.g., Active, Pending, Processing, On Hold)
            if ($txn->status !== null && ! in_array($txn->status, self::ALLOWED_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => "Invalid Transaction Status [{$txn->status}]. Only Completed, Voided, or Refunded are supported.",
                ]);
            }

            $status = $txn->status;

            if (empty($txn->payment_status) && Schema::hasColumn('pharmacy_pos_transactions', 'payment_status')) {
                if (in_array($status, [self::STATUS_VOIDED, self::STATUS_REFUNDED], true)) {
                    $txn->payment_status = $status;
                    $txn->charge_status  = $txn->charge_status ?: (($pType === 'Inpatient') ? self::CHARGE_CANCELLED : $status);
                    $txn->is_finalized   = true;
                } elseif ($pType === 'Inpatient' && $method === 'Hospital Billing') {
                    $txn->charge_status  = $txn->charge_status ?: self::CHARGE_PENDING;
                    $txn->payment_status = match ($txn->charge_status) {
                        self::CHARGE_PAID      => self::PAY_PAID,
                        self::CHARGE_PARTIAL   => self::PAY_PARTIALLY_PAID,
                        self::CHARGE_CANCELLED => self::STATUS_VOIDED,
                        default                => self::PAY_UNPAID,
                    };
                    if ($txn->is_finalized === null) {
                        $txn->is_finalized = in_array($txn->charge_status, [self::CHARGE_POSTED, self::CHARGE_PAID], true);
                    }
                } else {
                    $txn->payment_status = self::PAY_PAID;
                    $txn->charge_status  = $txn->charge_status ?: self::CHARGE_PAID;
                    if ($txn->is_finalized === null) {
                        $txn->is_finalized = true;
                    }
                }
            } elseif (empty($txn->charge_status) && Schema::hasColumn('pharmacy_pos_transactions', 'charge_status')) {
                $txn->charge_status = $txn->payment_status ?: self::CHARGE_PAID;
            }

            // Enforce automated three-status completion rule on Outpatient transactions:
            // Only mark Completed automatically when BOTH payment is Paid AND dispensing/direct-release is satisfied.
            if (! in_array($txn->status, [self::STATUS_VOIDED, self::STATUS_REFUNDED], true)) {
                if ($pType === 'Inpatient' && in_array($method, ['Hospital Billing', 'Inpatient Billing'], true)) {
                    if ($txn->status === null) {
                        $txn->status = self::STATUS_COMPLETED;
                    }
                } else {
                    if ($txn->isPaymentSatisfied() && $txn->isDispensingSatisfied()) {
                        $txn->status = self::STATUS_COMPLETED;
                        $txn->is_finalized = true;
                    } else {
                        // Incomplete outpatient transaction (paid-but-undispensed OR dispensed-but-unpaid)
                        // must remain unfinalized (null) rather than falsely marked Completed.
                        $txn->status = null;
                        $txn->is_finalized = false;
                    }
                }
            }

            if ($pType === 'Inpatient' && $txn->patient_id && Schema::hasColumn('pharmacy_pos_transactions', 'admission_no')) {
                $patient = Patient::find($txn->patient_id);
                if ($patient) {
                    if (empty($txn->admission_no)) {
                        $txn->admission_no = 'ADM-' . date('Y') . '-' . str_pad((string) $patient->id, 4, '0', STR_PAD_LEFT);
                    }
                    if (empty($txn->ward_room)) {
                        $parts = array_filter([$patient->ward, $patient->bed_number]);
                        $txn->ward_room = ! empty($parts) ? implode(' / ', $parts) : 'Inpatient General Ward';
                    }
                }
            }

            if (empty($txn->discount_approval_status) && Schema::hasColumn('pharmacy_pos_transactions', 'discount_approval_status')) {
                $txn->discount_approval_status = 'Approved';
            }
        });

        static::created(function (self $txn) {
            if (
                ! empty($txn->discount_type)
                && $txn->discount_type !== 'none'
                && (float) $txn->discount_amount > 0
                && Schema::hasTable('pharmacy_discount_adjustments')
            ) {
                $exists = PharmacyDiscountAdjustment::where('pharmacy_pos_transaction_id', $txn->id)->exists();
                if (! $exists) {
                    $seq = PharmacyDiscountAdjustment::count() + 1;
                    do {
                        $adjNo = 'DSC-' . date('Ymd') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                        $seq++;
                    } while (PharmacyDiscountAdjustment::where('adjustment_no', $adjNo)->exists());

                    PharmacyDiscountAdjustment::create([
                        'adjustment_no'               => $adjNo,
                        'pharmacy_pos_transaction_id' => $txn->id,
                        'patient_id'                  => $txn->patient_id,
                        'action_type'                 => PharmacyDiscountAdjustment::ACTION_INITIAL,
                        'previous_discount_type'      => 'none',
                        'new_discount_type'           => $txn->discount_type,
                        'previous_discount_rate'      => 0.0000,
                        'new_discount_rate'           => (float) $txn->discount_rate,
                        'gross_amount'                => (float) $txn->subtotal,
                        'vatable_sales'               => (float) $txn->vatable_sales,
                        'vat_exempt_sales'            => (float) $txn->vat_exempt_sales,
                        'vat_amount'                  => (float) $txn->vat_amount,
                        'previous_discount_amount'    => 0.00,
                        'new_discount_amount'         => (float) $txn->discount_amount,
                        'previous_net_amount'         => (float) $txn->subtotal,
                        'new_net_amount'              => (float) $txn->grand_total,
                        'discount_reference'          => $txn->discount_reference,
                        'approval_status'             => $txn->discount_approval_status ?: 'Approved',
                        'reason'                      => 'Discount applied at transaction creation.',
                        'applied_by'                  => $txn->pharmacist_id,
                        'authorized_by'               => $txn->discount_authorized_by ?: $txn->pharmacist_id,
                    ]);
                }
            }
        });

        static::updating(function (self $txn) {
            // Always preserve original gross subtotal
            if ($txn->isDirty('subtotal') && (float) $txn->getOriginal('subtotal') > 0) {
                $txn->subtotal = $txn->getOriginal('subtotal');
            }

            $originalStatus = $txn->getOriginal('status');

            if ($txn->isDirty('status')) {
                $newStatus = $txn->status;

                // 1. Reject any unsupported status (e.g., Active, Pending, Processing, On Hold)
                if ($newStatus !== null && ! in_array($newStatus, self::ALLOWED_STATUSES, true)) {
                    throw ValidationException::withMessages([
                        'status' => "Invalid Transaction Status [{$newStatus}]. Only Completed, Voided, or Refunded are supported.",
                    ]);
                }

                // 2. Terminal state protection: Voided and Refunded cannot transition to any other status
                if ($originalStatus === self::STATUS_VOIDED && $newStatus !== self::STATUS_VOIDED) {
                    throw ValidationException::withMessages([
                        'status' => 'Voided transactions are final and cannot transition to another status.',
                    ]);
                }

                if ($originalStatus === self::STATUS_REFUNDED && $newStatus !== self::STATUS_REFUNDED) {
                    throw ValidationException::withMessages([
                        'status' => 'Refunded transactions are final and cannot transition to another status.',
                    ]);
                }

                // 3. Enforce mandatory business rules on Completed / Voided / Refunded transitions
                if ($newStatus === self::STATUS_COMPLETED && ! $txn->isInpatientCharge()) {
                    if (! $txn->isPaymentSatisfied() || ! $txn->isDispensingSatisfied()) {
                        throw ValidationException::withMessages([
                            'status' => 'Outpatient transactions can only become Completed after both payment and medication dispensing are fulfilled.',
                        ]);
                    }
                    $txn->is_finalized = true;
                }

                if ($newStatus === self::STATUS_VOIDED) {
                    if (empty(trim((string) $txn->void_reason))) {
                        throw ValidationException::withMessages([
                            'void_reason' => 'A mandatory void reason is required to void a transaction.',
                        ]);
                    }
                }

                if ($newStatus === self::STATUS_REFUNDED) {
                    if ($originalStatus !== self::STATUS_COMPLETED) {
                        throw ValidationException::withMessages([
                            'status' => 'Only Completed transactions are eligible for full refund processing.',
                        ]);
                    }
                    $reason = trim((string) ($txn->refund_reason ?: $txn->void_reason));
                    if ($reason === '') {
                        throw ValidationException::withMessages([
                            'refund_reason' => 'A mandatory refund reason is required to refund a transaction.',
                        ]);
                    }
                    if (Schema::hasColumn('pharmacy_pos_transactions', 'refund_type') && $txn->refund_type !== PharmacyPosRefund::TYPE_FULL) {
                        throw ValidationException::withMessages([
                            'status' => 'Only a full refund can transition a transaction to Refunded.',
                        ]);
                    }
                    if (Schema::hasTable('pharmacy_pos_refunds')) {
                        $processedFullRefund = PharmacyPosRefund::where('pharmacy_pos_transaction_id', $txn->id)
                            ->where('status', PharmacyPosRefund::STATUS_PROCESSED)
                            ->sum('refund_amount');

                        if ((float) $txn->grand_total > 0 && round((float) $processedFullRefund, 2) < round((float) $txn->grand_total, 2)) {
                            throw ValidationException::withMessages([
                                'status' => 'Transaction Status cannot be marked Refunded without a processed full financial refund record.',
                            ]);
                        }
                    }
                }
            }

            if ($txn->isDirty('status') && in_array($txn->status, [self::STATUS_VOIDED, self::STATUS_REFUNDED], true)) {
                if (Schema::hasColumn('pharmacy_pos_transactions', 'payment_status')) {
                    $txn->payment_status = $txn->status;
                }
                if (Schema::hasColumn('pharmacy_pos_transactions', 'charge_status')) {
                    $txn->charge_status = ($txn->patient_type === 'Inpatient') ? self::CHARGE_CANCELLED : $txn->status;
                }
                if (Schema::hasColumn('pharmacy_pos_transactions', 'is_finalized')) {
                    $txn->is_finalized = true;
                }
                if (
                    ! empty($txn->discount_type)
                    && $txn->discount_type !== 'none'
                    && Schema::hasColumn('pharmacy_pos_transactions', 'discount_approval_status')
                ) {
                    $txn->discount_approval_status = 'Reversed';
                }
            }
        });
    }

    // ──────────────────────────── Relationships ────────────────────────────

    public function items(): HasMany
    {
        return $this->hasMany(PharmacyPosTransactionItem::class, 'pharmacy_pos_transaction_id');
    }

    public function dispensingRecords(): HasMany
    {
        return $this->hasMany(DispensingRecord::class, 'pharmacy_pos_transaction_id');
    }

    public function billingForwarding()
    {
        return $this->hasOne(PharmacyBillingForwarding::class, 'pharmacy_pos_transaction_id');
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(PatientAdmission::class, 'patient_admission_id');
    }

    public function discountAdjustments(): HasMany
    {
        return $this->hasMany(PharmacyDiscountAdjustment::class, 'pharmacy_pos_transaction_id')->latest();
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function pharmacist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pharmacist_id');
    }

    public function discountAuthorizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'discount_authorized_by');
    }

    public function postedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function voidedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function refundedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(PharmacyPosRefund::class, 'pharmacy_pos_transaction_id')->latest('processed_at');
    }

    // ──────────────────── Automated Three-Status Lifecycle Helpers ────────────────────

    public function isPaymentSatisfied(): bool
    {
        return $this->payment_status === self::PAY_PAID;
    }

    public function isDispensingSatisfied(): bool
    {
        if (in_array($this->status, [self::STATUS_VOIDED, self::STATUS_REFUNDED], true)) {
            return false;
        }

        if ($this->dispensing_status_snapshot === 'Pending Dispensing') {
            return false;
        }

        if (in_array($this->dispensing_status_snapshot, ['Dispensed', 'Partially Dispensed', 'Dispensed (Direct Release)'], true)) {
            return true;
        }

        // Direct / OTC release (no electronic prescription linked)
        if (empty($this->prescription_id)) {
            return true;
        }

        // Prescription-linked sale: check linked dispensing records or prescription status
        if ($this->exists && Schema::hasColumn('dispensing_records', 'pharmacy_pos_transaction_id')) {
            if ($this->dispensingRecords()->exists()) {
                return true;
            }
        }

        $rx = $this->relationLoaded('prescription')
            ? $this->prescription
            : Prescription::with('items.dispensingRecords')->find($this->prescription_id);

        if (! $rx) {
            return false;
        }

        if ($rx->isDispensed() || $rx->has_partial_dispensing) {
            return true;
        }

        return false;
    }

    public function qualifiesForAutomaticCompletion(): bool
    {
        if (in_array($this->status, [self::STATUS_VOIDED, self::STATUS_REFUNDED], true)) {
            return false;
        }

        if ($this->isInpatientCharge()) {
            return $this->charge_status !== self::CHARGE_CANCELLED;
        }

        return $this->isPaymentSatisfied() && $this->isDispensingSatisfied();
    }

    public function syncAutomaticCompletion(?string $dispensingSnapshot = null): bool
    {
        if (in_array($this->status, [self::STATUS_VOIDED, self::STATUS_REFUNDED], true)) {
            return false;
        }

        if ($dispensingSnapshot !== null && Schema::hasColumn('pharmacy_pos_transactions', 'dispensing_status_snapshot')) {
            $this->dispensing_status_snapshot = $dispensingSnapshot;
        }

        if ($this->qualifiesForAutomaticCompletion()) {
            $this->status = self::STATUS_COMPLETED;
            $this->is_finalized = true;
            $this->save();
            return true;
        }

        if ($this->isDirty()) {
            $this->save();
        }

        return false;
    }

    public function getTotalRefundedAmountAttribute(): float
    {
        if (Schema::hasTable('pharmacy_pos_refunds')) {
            $sum = $this->relationLoaded('refunds')
                ? $this->refunds->where('status', PharmacyPosRefund::STATUS_PROCESSED)->sum('refund_amount')
                : PharmacyPosRefund::where('pharmacy_pos_transaction_id', $this->id)
                    ->where('status', PharmacyPosRefund::STATUS_PROCESSED)
                    ->sum('refund_amount');

            if ((float) $sum > 0) {
                return round((float) $sum, 2);
            }
        }

        if ($this->refund_amount !== null) {
            return round((float) $this->refund_amount, 2);
        }

        return $this->status === self::STATUS_REFUNDED ? round((float) $this->grand_total, 2) : 0.00;
    }

    public function getRemainingRefundableAmountAttribute(): float
    {
        return max(0.00, round((float) $this->grand_total - $this->total_refunded_amount, 2));
    }

    public function getResolvedTransactionStatusAttribute(): ?string
    {
        return in_array($this->status, self::ALLOWED_STATUSES, true) ? $this->status : null;
    }

    // ──────────────────────────── Accessors ────────────────────────────

    public function getTransactionNumberAttribute(): string
    {
        return (string) $this->transaction_no;
    }

    public function getResolvedPatientNameAttribute(): string
    {
        if ($this->relationLoaded('patient') && $this->patient) {
            return $this->patient->full_name;
        }
        if ($this->patient_id && $this->patient) {
            return $this->patient->full_name;
        }

        return $this->customer_name ?: 'Walk-In Customer';
    }

    public function getResolvedPatientMrnAttribute(): string
    {
        if ($this->relationLoaded('patient') && $this->patient) {
            return $this->patient->patient_no ?: 'N/A';
        }
        if ($this->patient_id && $this->patient) {
            return $this->patient->patient_no ?: 'N/A';
        }

        return 'Walk-In';
    }

    public function getResolvedPatientTypeAttribute(): string
    {
        if (! empty($this->patient_type)) {
            return ucfirst(strtolower($this->patient_type));
        }
        if ($this->patient) {
            return $this->patient->patient_type ?: 'Outpatient';
        }

        return 'Outpatient';
    }

    public function getResolvedTransactionTypeAttribute(): string
    {
        $pType = $this->resolved_patient_type;
        if ($pType === 'Inpatient') {
            return ($this->payment_method === 'Hospital Billing')
                ? 'Inpatient Medication Charge'
                : 'Inpatient Direct Sale';
        }

        return ($this->sale_type === 'prescription' || $this->prescription_id)
            ? 'Prescription Sale'
            : 'Walk-In / OTC Sale';
    }

    public function getResolvedPaymentStatusAttribute(): string
    {
        if (in_array($this->status, [self::STATUS_VOIDED, self::STATUS_REFUNDED], true)) {
            return $this->status;
        }
        if (! empty($this->payment_status)) {
            if (in_array($this->payment_status, [self::CHARGE_PENDING, self::CHARGE_POSTED], true)) {
                return self::PAY_UNPAID;
            }
            return $this->payment_status;
        }
        if ($this->resolved_patient_type === 'Inpatient' && $this->payment_method === 'Hospital Billing') {
            return self::PAY_UNPAID;
        }

        return self::PAY_PAID;
    }

    public function getResolvedChargeStatusAttribute(): string
    {
        if (in_array($this->status, [self::STATUS_VOIDED, self::STATUS_REFUNDED], true)) {
            return self::CHARGE_CANCELLED;
        }
        if (! empty($this->charge_status)) {
            return $this->charge_status;
        }
        if ($this->resolved_patient_type === 'Inpatient' && $this->payment_method === 'Hospital Billing') {
            return self::CHARGE_PENDING;
        }

        return self::CHARGE_PAID;
    }

    public function getResolvedDispensingStatusAttribute(): string
    {
        if (in_array($this->status, [self::STATUS_VOIDED, self::STATUS_REFUNDED], true) || $this->resolved_charge_status === self::CHARGE_CANCELLED) {
            return 'Cancelled / Reversed';
        }
        if (! empty($this->dispensing_status_snapshot)) {
            return $this->dispensing_status_snapshot;
        }
        if ($this->prescription) {
            if ($this->prescription->isDispensed()) {
                return 'Dispensed';
            }
            if ($this->prescription->has_partial_dispensing) {
                return 'Partially Dispensed';
            }
            return 'Pending Dispensing';
        }

        return 'Dispensed (Direct Release)';
    }

    public function getResolvedAdmissionNoAttribute(): string
    {
        if (! empty($this->admission_no)) {
            return $this->admission_no;
        }
        if ($this->resolved_patient_type === 'Inpatient' && $this->patient_id) {
            return 'ADM-' . ($this->transacted_at ? $this->transacted_at->format('Y') : date('Y')) . '-' . str_pad((string) $this->patient_id, 4, '0', STR_PAD_LEFT);
        }

        return 'N/A';
    }

    public function getResolvedWardRoomAttribute(): string
    {
        if (! empty($this->ward_room)) {
            return $this->ward_room;
        }
        if ($this->patient) {
            $parts = array_filter([$this->patient->ward, $this->patient->bed_number]);
            if (! empty($parts)) {
                return implode(' / ', $parts);
            }
        }

        return $this->resolved_patient_type === 'Inpatient' ? 'General Inpatient Ward' : 'Outpatient Clinic';
    }

    public function getDiscountTypeLabelAttribute(): string
    {
        return match ($this->discount_type) {
            'senior', 'senior_citizen'    => 'Senior Citizen (20% VAT-Exempt)',
            'senior_5'                    => 'Senior Citizen (5% Special)',
            'pwd'                         => 'PWD (20% VAT-Exempt)',
            'pwd_5'                       => 'PWD (5% Special)',
            'athlete', 'national_athlete' => 'National Athlete (20% Statutory)',
            'solo_parent'                 => 'Solo Parent (10% VAT-Exempt)',
            'employee'                    => 'Hospital Employee (10%)',
            'promotional'                 => 'Promotional (5%)',
            'custom_percentage'           => 'Authorized Custom (%)',
            'custom_amount'               => 'Authorized Custom (₱)',
            default                       => 'None',
        };
    }

    public function isInpatientCharge(): bool
    {
        return $this->resolved_patient_type === 'Inpatient'
            && in_array($this->payment_method, ['Hospital Billing', 'Inpatient Billing'], true);
    }

    public function getResolvedReceiptTypeAttribute(): string
    {
        if (! empty($this->receipt_type)) {
            return $this->receipt_type;
        }

        return $this->isInpatientCharge() ? 'INPATIENT CHARGE' : 'PAID RECEIPT';
    }

    public function getResolvedBillingForwardingStatusAttribute(): string
    {
        if ($this->relationLoaded('billingForwarding') && $this->billingForwarding) {
            return $this->billingForwarding->status;
        }
        if (! empty($this->billing_forwarding_status)) {
            return $this->billing_forwarding_status;
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('pharmacy_billing_forwardings')) {
            $bf = PharmacyBillingForwarding::where('pharmacy_pos_transaction_id', $this->id)->first();
            if ($bf) {
                return $bf->status;
            }
        }
        if ($this->isInpatientCharge()) {
            return PharmacyBillingForwarding::STATUS_PENDING;
        }

        return 'Not Applicable';
    }
}
