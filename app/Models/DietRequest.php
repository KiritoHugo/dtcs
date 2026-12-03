<?php

namespace App\Models;

use App\Traits\HasStatusBadge;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

/**
 * Therapeutic diet request submitted and managed by a doctor for an authorized patient.
 */
class DietRequest extends Model
{
    use HasStatusBadge;

    public const STATUSES = [
        'Pending',
        'Accepted',
        'Returned for Clarification',
        'Rejected',
        'Active',
        'Completed',
        'Cancelled',
        'Discontinued',
    ];

    public const NPO_DIET_TYPE = 'NPO (Nothing by Mouth)';

    public const DIET_TYPES = [
        'Regular',
        'Diabetic / Consistent Carbohydrate',
        'Low-Sodium',
        'Renal',
        'Cardiac',
        'Low-Fat',
        'High-Protein',
        'High-Calorie',
        'Low-Residue / Low-Fiber',
        'Clear Liquid',
        'Full Liquid',
        self::NPO_DIET_TYPE,
    ];

    public const FOOD_TEXTURES = [
        'Regular',
        'Soft & Bite-Sized',
        'Minced & Moist',
        'Pureed',
        'Liquidized',
    ];

    public const FLUID_CONSISTENCIES = [
        'Regular Liquids',
        'Slightly Thick',
        'Mildly Thick',
        'Moderately Thick',
        'Extremely Thick',
    ];

    public const FEEDING_INSTRUCTIONS = [
        'Assisted Feeding Required',
        'Small Frequent Meals',
        'Aspiration Precautions',
        'Other Clinical Instructions',
    ];

    public const DURATION_TYPES = [
        'Until Discontinued',
        'Specify End Date',
    ];

    public const COMMON_ALLERGIES = [
        'Peanuts',
        'Tree Nuts',
        'Shellfish',
        'Fish',
        'Eggs',
        'Cow Milk / Dairy',
        'Soy',
        'Wheat',
        'Sesame',
    ];

    public const COMMON_INTOLERANCES = [
        'Lactose Intolerance',
        'Gluten Intolerance',
        'Fructose Intolerance',
        'Histamine Intolerance',
        'Caffeine Sensitivity',
    ];

    public const COMMON_RESTRICTIONS = [
        'Avoid Added Sugar',
        'Avoid Salty Foods',
        'Avoid Fatty Foods',
        'Low Potassium',
        'Low Phosphorus',
        'Halal',
        'Vegetarian',
        'No Pork',
        'No Red Meat',
        'No Caffeine',
    ];

    protected $fillable = [
        'request_no',
        'patient_id',
        'doctor_id',
        'patient_admission_id',
        'encounter_status',
        'admission_no',
        'ward_room_bed',
        'diet_type',
        'food_texture',
        'fluid_consistency',
        'fluid_restriction_ml',
        'feeding_instructions',
        'feeding_instructions_other',
        'allergies',
        'documented_allergies',
        'additional_allergies',
        'food_intolerances',
        'food_restrictions',
        'food_restrictions_list',
        'clinical_indication',
        'clinical_notes',
        'nutrition_considerations',
        'status',
        'requested_at',
        'effective_at',
        'duration_type',
        'end_date',
        'review_date',
        'is_npo',
        'npo_discontinuation_plan',
        'npo_acknowledged_by',
        'npo_acknowledged_at',
        'npo_coordination_notes',
        'dietitian_review_notes',
        'reviewed_by',
        'reviewed_at',
        'discontinued_reason',
        'discontinued_by',
        'discontinued_at',
        'supersedes_request_id',
        'amendment_reason',
        'cancellation_reason',
        'cancelled_by',
        'cancelled_at',
        'cancellation_review_required',
    ];

    protected $casts = [
        'requested_at'                => 'datetime',
        'effective_at'                => 'datetime',
        'end_date'                    => 'date',
        'review_date'                 => 'date',
        'reviewed_at'                 => 'datetime',
        'npo_acknowledged_at'         => 'datetime',
        'discontinued_at'             => 'datetime',
        'cancelled_at'                => 'datetime',
        'fluid_restriction_ml'        => 'integer',
        'is_npo'                      => 'boolean',
        'cancellation_review_required'=> 'boolean',
        'feeding_instructions'        => 'array',
        'documented_allergies'        => 'array',
        'additional_allergies'        => 'array',
        'food_intolerances'           => 'array',
        'food_restrictions_list'      => 'array',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(PatientAdmission::class, 'patient_admission_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function discontinuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'discontinued_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function supersedesRequest(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_request_id');
    }

    public function amendments(): HasMany
    {
        return $this->hasMany(self::class, 'supersedes_request_id')->orderBy('id');
    }

    public function dietPlan(): HasOne
    {
        return $this->hasOne(DietPlan::class);
    }

    public function npoAcknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'npo_acknowledged_by');
    }

    public function nutritionAssessments(): HasMany
    {
        return $this->hasMany(NutritionAssessment::class)
            ->orderByDesc('assessed_at')
            ->orderByDesc('id');
    }

    public function coordinationLogs(): HasMany
    {
        return $this->hasMany(DietaryCoordinationLog::class)
            ->orderByDesc('coordinated_at')
            ->orderByDesc('id');
    }

    public function getClinicalStatusLabelAttribute(): string
    {
        return $this->status === 'Pending' ? 'Pending Review' : (string) $this->status;
    }

    /**
     * Check whether any linked diet plan meal is already in preparation, ready, dispatched, or delivered.
     */
    public function hasOngoingMealPreparationOrDispatch(): bool
    {
        $plan = $this->dietPlan;
        if (! $plan) {
            return false;
        }

        return $plan->mealSchedules()
            ->where(function ($q) {
                $q->where('is_served', true)
                    ->orWhereIn('preparation_status', ['Preparing', 'Ready'])
                    ->orWhereIn('delivery_status', ['Preparing', 'Ready for Delivery', 'Dispatched', 'Delivered', 'Refused', 'Delivery Failed']);
            })
            ->exists();
    }

    public function isNpoOrder(): bool
    {
        return (bool) $this->is_npo
            || strcasecmp((string) $this->diet_type, self::NPO_DIET_TYPE) === 0
            || strtoupper(trim((string) $this->diet_type)) === 'NPO';
    }

    /**
     * Combined deduplicated allergies (documented + additional, with legacy text fallback).
     *
     * @return array<int, string>
     */
    public function getAllAllergiesAttribute(): array
    {
        $documented = is_array($this->documented_allergies) ? $this->documented_allergies : [];
        $additional = is_array($this->additional_allergies) ? $this->additional_allergies : [];
        $merged     = self::normalizeTagList(array_merge($documented, $additional));

        if (empty($merged) && filled($this->allergies) && strcasecmp(trim((string) $this->allergies), 'None') !== 0) {
            return self::splitLegacyList((string) $this->allergies);
        }

        return $merged;
    }

    /**
     * @return array<int, string>
     */
    public function getNormalizedIntolerancesAttribute(): array
    {
        return self::normalizeTagList(is_array($this->food_intolerances) ? $this->food_intolerances : []);
    }

    /**
     * @return array<int, string>
     */
    public function getNormalizedRestrictionsAttribute(): array
    {
        $structured = self::normalizeTagList(is_array($this->food_restrictions_list) ? $this->food_restrictions_list : []);
        if (! empty($structured)) {
            return $structured;
        }

        if (filled($this->food_restrictions)) {
            return self::splitLegacyList((string) $this->food_restrictions);
        }

        return [];
    }

    /**
     * Normalize an array of tag strings (trim, filter empty, deduplicate case-insensitively).
     *
     * @param  array<int, mixed>  $items
     * @return array<int, string>
     */
    public static function normalizeTagList(array $items): array
    {
        $seen   = [];
        $result = [];

        foreach ($items as $item) {
            $clean = trim((string) $item);
            if ($clean === '' || strcasecmp($clean, 'None') === 0) {
                continue;
            }
            $key = mb_strtolower($clean);
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $result[]   = $clean;
            }
        }

        return $result;
    }

    /**
     * Split a legacy comma/semicolon-separated string into clean entries.
     *
     * @return array<int, string>
     */
    public static function splitLegacyList(string $raw): array
    {
        $parts = preg_split('/[,;\r\n]+/', $raw) ?: [];

        return self::normalizeTagList($parts);
    }

    /**
     * Retrieve documented food allergies from existing patient records (prior diet requests)
     * without duplicating or altering any stored records.
     *
     * @return array<int, string>
     */
    public static function resolveDocumentedAllergiesForPatient(Patient $patient, ?int $excludeRequestId = null): array
    {
        $query = self::where('patient_id', $patient->id)
            ->when($excludeRequestId !== null, fn (Builder $q) => $q->where('id', '!=', $excludeRequestId))
            ->orderByDesc('id');

        $hasJsonCols = Schema::hasColumn('diet_requests', 'documented_allergies');
        $cols = $hasJsonCols
            ? ['id', 'allergies', 'documented_allergies', 'additional_allergies']
            : ['id', 'allergies'];

        $collected = [];
        foreach ($query->get($cols) as $prior) {
            if ($hasJsonCols) {
                if (is_array($prior->documented_allergies)) {
                    $collected = array_merge($collected, $prior->documented_allergies);
                }
                if (is_array($prior->additional_allergies)) {
                    $collected = array_merge($collected, $prior->additional_allergies);
                }
            }
            if (filled($prior->allergies) && strcasecmp(trim((string) $prior->allergies), 'None') !== 0) {
                $collected = array_merge($collected, self::splitLegacyList((string) $prior->allergies));
            }
        }

        return self::normalizeTagList($collected);
    }

    /**
     * Resolve an existing encounter / clinical diagnosis suggestion for a patient (read-only).
     */
    public static function resolveDiagnosisSuggestionForPatient(Patient $patient): ?string
    {
        if (filled($patient->clinical_findings)) {
            return trim((string) $patient->clinical_findings);
        }

        $latestPrescription = $patient->prescriptions()
            ->whereNotNull('diagnosis')
            ->where('diagnosis', '!=', '')
            ->latest('id')
            ->first(['diagnosis']);
        if ($latestPrescription && filled($latestPrescription->diagnosis)) {
            return trim((string) $latestPrescription->diagnosis);
        }

        $latestSurgery = $patient->surgeryRequests()
            ->whereNotNull('diagnosis')
            ->where('diagnosis', '!=', '')
            ->latest('id')
            ->first(['diagnosis']);
        if ($latestSurgery && filled($latestSurgery->diagnosis)) {
            return trim((string) $latestSurgery->diagnosis);
        }

        if (Schema::hasTable('patient_admissions')) {
            $activeAdmission = $patient->admissions()
                ->whereNotNull('notes')
                ->where('notes', '!=', '')
                ->latest('admitted_at')
                ->latest('id')
                ->first(['notes']);
            if ($activeAdmission && filled($activeAdmission->notes)) {
                return trim((string) $activeAdmission->notes);
            }
        }

        return null;
    }

    /**
     * Staff – DNMS (`dietitian`), admin, and super_admin see all diet orders;
     * doctors only see their own clinical diet prescriptions.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['dietitian', 'admin', 'super_admin'])) {
            return $query;
        }

        if ($user->hasRole('doctor')) {
            return $query->where('doctor_id', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }
}
