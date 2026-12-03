<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Individual meal within a therapeutic diet plan schedule.
 * Tracks Meal Preparation Status separately from Meal Delivery Status, plus delay events.
 */
class MealSchedule extends Model
{
    public const MEAL_TYPES = [
        'Breakfast',
        'Mid-Morning Snack',
        'Lunch',
        'Afternoon Snack',
        'Dinner',
        'Bedtime Snack',
    ];

    public const PREPARATION_STATUSES = [
        'Not Started',
        'Preparing',
        'Ready',
    ];

    public const DELIVERY_STATUSES = [
        'Not Dispatched',
        'Dispatched',
        'Delivered',
        'Delivery Failed',
        'Refused',
    ];

    /** Legacy status values preserved for backward compatibility with older records/endpoints. */
    public const LEGACY_DELIVERY_STATUSES = [
        'Pending',
        'Preparing',
        'Ready for Delivery',
        'Delivered',
        'Not Dispatched',
        'Dispatched',
        'Delivery Failed',
        'Refused',
        'Held (NPO)',
    ];

    protected $fillable = [
        'diet_plan_id',
        'meal_type',
        'meal_date',
        'scheduled_time',
        'menu',
        'portion_size',
        'preparation_instructions',
        'calories',
        'is_served',
        'preparation_status',
        'preparation_started_at',
        'preparation_ready_at',
        'preparation_issue',
        'preparation_issue_by',
        'preparation_issue_at',
        'delivery_status',
        'prepared_by',
        'dispatched_by',
        'dispatched_at',
        'delivery_destination',
        'delivered_by',
        'delivered_at',
        'recipient_name',
        'delivery_notes',
        'refusal_reason',
        'refused_at',
        'failure_reason',
        'failed_at',
        'notes',
    ];

    protected $casts = [
        'meal_date'              => 'date',
        'is_served'              => 'boolean',
        'preparation_started_at' => 'datetime',
        'preparation_ready_at'   => 'datetime',
        'preparation_issue_at'   => 'datetime',
        'dispatched_at'          => 'datetime',
        'delivered_at'           => 'datetime',
        'refused_at'             => 'datetime',
        'failed_at'              => 'datetime',
    ];

    public function dietPlan(): BelongsTo
    {
        return $this->belongsTo(DietPlan::class);
    }

    public function preparedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function dispatchedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatched_by');
    }

    public function deliveredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    public function preparationIssueBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'preparation_issue_by');
    }

    public function delays(): HasMany
    {
        return $this->hasMany(MealDeliveryDelay::class)->orderBy('reported_at')->orderBy('id');
    }

    /**
     * Normalized preparation status (Not Started / Preparing / Ready).
     */
    public function getEffectivePreparationStatusAttribute(): string
    {
        if (! empty($this->attributes['preparation_status'])) {
            return (string) $this->attributes['preparation_status'];
        }

        $legacy = (string) ($this->attributes['delivery_status'] ?? '');
        if ($this->is_served || in_array($legacy, ['Ready for Delivery', 'Dispatched', 'Delivered', 'Refused', 'Delivery Failed'], true)) {
            return 'Ready';
        }
        if ($legacy === 'Preparing') {
            return 'Preparing';
        }

        return 'Not Started';
    }

    /**
     * Normalized delivery status (Not Dispatched / Dispatched / Delivered / Delivery Failed / Refused),
     * while preserving legacy display when exact legacy values exist.
     */
    public function getEffectiveDeliveryStatusAttribute(): string
    {
        $raw = (string) ($this->attributes['delivery_status'] ?? '');
        if ($raw !== '') {
            if (in_array($raw, self::DELIVERY_STATUSES, true)) {
                return $raw;
            }
            if ($raw === 'Delivered' || $this->is_served) {
                return 'Delivered';
            }

            return $raw;
        }

        return $this->is_served ? 'Delivered' : 'Not Dispatched';
    }

    /**
     * Normalized delivery status strictly within the 5 modern workflow states.
     */
    public function getNormalizedDeliveryStatusAttribute(): string
    {
        $raw = (string) ($this->attributes['delivery_status'] ?? '');
        if (in_array($raw, self::DELIVERY_STATUSES, true)) {
            return $raw;
        }
        if ($this->is_served || $raw === 'Delivered') {
            return 'Delivered';
        }

        return 'Not Dispatched';
    }

    public function isHeldForNpo(): bool
    {
        return (string) ($this->attributes['delivery_status'] ?? '') === 'Held (NPO)';
    }

    /**
     * Whether this record represents a legacy/historical already-served meal.
     * Preserved internally so historical records and NPO meal-hold protection remain intact.
     */
    public function isHistoricalServed(): bool
    {
        return (bool) $this->is_served
            || (string) ($this->attributes['delivery_status'] ?? '') === 'Delivered';
    }

    /**
     * Clinical meal schedule label for the revised 2-role DNMS workflow.
     * Never presents legacy `Delivered` as an active workflow status; historical served records
     * are clearly marked as historical information.
     */
    public function getClinicalScheduleStatusAttribute(): string
    {
        if ($this->isHeldForNpo()) {
            return 'Held (NPO)';
        }

        if ($this->isHistoricalServed()) {
            return 'Historical: Served';
        }

        $raw = (string) ($this->attributes['delivery_status'] ?? '');
        if (in_array($raw, ['Refused', 'Delivery Failed'], true)) {
            return 'Historical: ' . $raw;
        }

        return 'Scheduled';
    }

    /**
     * Whether a terminal delivery outcome has been recorded (prevents tampering/falsification).
     */
    public function isTerminalDeliveryOutcome(): bool
    {
        return in_array($this->normalized_delivery_status, ['Delivered', 'Refused', 'Delivery Failed'], true);
    }

    /**
     * Compute the original scheduled Carbon timestamp (preserving meal_date + scheduled_time).
     */
    public function getScheduledDateTimeAttribute(): ?Carbon
    {
        if (! $this->meal_date) {
            return null;
        }

        $defaultTime = match ($this->meal_type) {
            'Breakfast'         => '07:30',
            'Mid-Morning Snack' => '10:00',
            'Lunch'             => '12:00',
            'Afternoon Snack'   => '15:00',
            'Dinner'            => '18:00',
            'Bedtime Snack'     => '20:30',
            default             => '12:00',
        };

        $time = ! empty($this->scheduled_time) ? $this->scheduled_time : $defaultTime;

        try {
            return Carbon::parse($this->meal_date->format('Y-m-d') . ' ' . $time);
        } catch (\Throwable) {
            return $this->meal_date->copy()->startOfDay();
        }
    }

    /**
     * Check whether the linked clinical diet order or patient currently has an active NPO order.
     */
    public function hasActiveNpoConflict(): bool
    {
        $plan = $this->dietPlan;
        if (! $plan || ! $plan->dietRequest) {
            return false;
        }

        if ($plan->dietRequest->isNpoOrder() && ! in_array($plan->dietRequest->status, ['Cancelled', 'Discontinued', 'Rejected', 'Completed'], true)) {
            return true;
        }

        $patientId = $plan->dietRequest->patient_id;
        if (! $patientId) {
            return false;
        }

        return DietRequest::where('patient_id', $patientId)
            ->where(function ($q) {
                $q->where('is_npo', true)
                    ->orWhere('diet_type', DietRequest::NPO_DIET_TYPE)
                    ->orWhere('diet_type', 'NPO');
            })
            ->whereIn('status', ['Pending', 'Accepted', 'Active'])
            ->exists();
    }
}
