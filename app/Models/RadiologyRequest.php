<?php

namespace App\Models;

use App\Traits\HasStatusBadge;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Radiology imaging request ordered by a doctor.
 */
class RadiologyRequest extends Model
{
    use HasStatusBadge;

    protected $fillable = [
        'request_no', 'patient_id', 'doctor_id', 'catalog_service_id', 'modality', 'body_part',
        'clinical_information', 'priority', 'status',
        'financial_status', 'billing_mode', 'emergency_billing_exception',
        'billing_forwarding_status', 'external_billing_reference', 'billing_confirmed_at',
        'subtotal_amount', 'surcharge_amount', 'total_amount',
        'requested_at', 'scheduled_at', 'scheduled_by',
        'started_at', 'started_by', 'completed_at', 'completed_by',
    ];

    protected $casts = [
        'requested_at'                => 'datetime',
        'scheduled_at'                => 'datetime',
        'started_at'                  => 'datetime',
        'completed_at'                => 'datetime',
        'billing_confirmed_at'        => 'datetime',
        'emergency_billing_exception' => 'boolean',
        'subtotal_amount'             => 'decimal:2',
        'surcharge_amount'            => 'decimal:2',
        'total_amount'                => 'decimal:2',
    ];

    public function patient(): BelongsTo       { return $this->belongsTo(Patient::class); }
    public function doctor(): BelongsTo        { return $this->belongsTo(User::class, 'doctor_id'); }
    public function catalogService(): BelongsTo { return $this->belongsTo(CatalogService::class, 'catalog_service_id'); }
    public function scheduledBy(): BelongsTo   { return $this->belongsTo(User::class, 'scheduled_by'); }
    public function startedBy(): BelongsTo     { return $this->belongsTo(User::class, 'started_by'); }
    public function completedBy(): BelongsTo   { return $this->belongsTo(User::class, 'completed_by'); }
    public function items(): HasMany           { return $this->hasMany(RadiologyRequestItem::class); }
    public function images(): HasMany          { return $this->hasMany(RadiologyImage::class); }
    public function report(): HasOne           { return $this->hasOne(RadiologyReport::class); }

    public function billingForwarding(): HasOne
    {
        return $this->hasOne(DiagnosticBillingForwarding::class, 'order_id')
            ->where('order_type', DiagnosticBillingForwarding::ORDER_TYPE_RADIOLOGY);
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

    /**
     * Generate a concurrency-safe, collision-free sequential request number (RR-YYYY-NNNN).
     *
     * Uses an atomic row lock (`SELECT ... FOR UPDATE`) on `radiology_request_sequences`
     * reconciled against the maximum numeric suffix in `radiology_requests` for the target year,
     * so deletions or simultaneous requests can never collide with the UNIQUE constraint.
     *
     * Must be invoked inside an active database transaction (or wraps itself in one if none active).
     */
    public static function generateNextRequestNo(?int $year = null): string
    {
        $year   = $year ?? (int) date('Y');
        $prefix = "RR-{$year}-";

        $generator = function () use ($year, $prefix): string {
            // Reconcile against actual max numeric suffix in radiology_requests for this year
            $existingMax = (int) (DB::table('radiology_requests')
                ->where('request_no', 'like', $prefix . '%')
                ->selectRaw("MAX(CAST(SUBSTRING_INDEX(request_no, '-', -1) AS UNSIGNED)) as max_seq")
                ->value('max_seq') ?? 0);

            if (Schema::hasTable('radiology_request_sequences')) {
                // Ensure the sequence row for this year exists safely under concurrency
                DB::table('radiology_request_sequences')->insertOrIgnore([
                    'year'        => $year,
                    'last_number' => $existingMax,
                    'updated_at'  => now(),
                ]);

                // Acquire row-level exclusive lock on this year's sequence row
                $seqRow = DB::table('radiology_request_sequences')
                    ->where('year', $year)
                    ->lockForUpdate()
                    ->first();

                $next = max((int) ($seqRow->last_number ?? 0), $existingMax) + 1;

                // Guarantee uniqueness even if an out-of-band row was inserted
                while (static::where('request_no', $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT))->exists()) {
                    $next++;
                }

                DB::table('radiology_request_sequences')
                    ->where('year', $year)
                    ->update([
                        'last_number' => $next,
                        'updated_at'  => now(),
                    ]);

                return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            }

            // Fallback if sequence table is not yet migrated: max-suffix + existence loop
            $next = $existingMax + 1;
            while (static::where('request_no', $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT))->exists()) {
                $next++;
            }

            return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        };

        return DB::transactionLevel() > 0
            ? $generator()
            : DB::transaction($generator, 3);
    }
}

