<?php

namespace App\Models;

use App\Traits\HasStatusBadge;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

/**
 * Therapeutic diet plan created, activated, revised, extended, completed, expired, superseded, or discontinued by a Dietitian.
 */
class DietPlan extends Model
{
    use HasStatusBadge;

    public const STATUSES = [
        'Draft',
        'Active',
        'Revised',
        'On Hold',
        'Completed',
        'Expired',
        'Superseded',
        'Discontinued',
    ];

    public const MAIN_MEAL_TYPES = [
        'Breakfast',
        'Lunch',
        'Dinner',
    ];

    public const SNACK_MEAL_TYPES = [
        'Mid-Morning Snack',
        'Afternoon Snack',
        'Bedtime Snack',
    ];

    protected $fillable = [
        'diet_request_id',
        'dietitian_id',
        'plan_details',
        'portion_guidelines',
        'preparation_instructions',
        'assessment_notes',
        'total_calories',
        'protein_grams',
        'carb_grams',
        'fat_grams',
        'start_date',
        'original_start_date',
        'end_date',
        'original_end_date',
        'extension_reason',
        'extended_by',
        'extended_at',
        'hold_reason',
        'review_date',
        'status',
        'notes',
        'coordination_status',
        'coordination_notes',
        'last_coordinated_at',
        'last_coordinated_by',
        'updated_by',
        'activated_by',
        'activated_at',
        'completed_by',
        'completed_at',
        'discontinued_reason',
        'discontinued_by',
        'discontinued_at',
        'supersedes_plan_id',
    ];

    protected $casts = [
        'start_date'          => 'date',
        'original_start_date' => 'date',
        'end_date'            => 'date',
        'original_end_date'   => 'date',
        'review_date'         => 'date',
        'extended_at'         => 'datetime',
        'activated_at'        => 'datetime',
        'completed_at'        => 'datetime',
        'discontinued_at'     => 'datetime',
        'last_coordinated_at' => 'datetime',
        'protein_grams'       => 'decimal:2',
        'carb_grams'          => 'decimal:2',
        'fat_grams'           => 'decimal:2',
    ];

    public function dietRequest(): BelongsTo     { return $this->belongsTo(DietRequest::class); }
    public function dietitian(): BelongsTo       { return $this->belongsTo(User::class, 'dietitian_id'); }
    public function createdBy(): BelongsTo       { return $this->belongsTo(User::class, 'dietitian_id'); }
    public function updatedBy(): BelongsTo       { return $this->belongsTo(User::class, 'updated_by'); }
    public function activatedBy(): BelongsTo     { return $this->belongsTo(User::class, 'activated_by'); }
    public function extendedBy(): BelongsTo      { return $this->belongsTo(User::class, 'extended_by'); }
    public function completedBy(): BelongsTo     { return $this->belongsTo(User::class, 'completed_by'); }
    public function discontinuedBy(): BelongsTo        { return $this->belongsTo(User::class, 'discontinued_by'); }
    public function lastCoordinatedBy(): BelongsTo     { return $this->belongsTo(User::class, 'last_coordinated_by'); }
    public function supersedesPlan(): BelongsTo        { return $this->belongsTo(self::class, 'supersedes_plan_id'); }
    public function supersededBy(): HasOne             { return $this->hasOne(self::class, 'supersedes_plan_id'); }
    public function mealSchedules(): HasMany           { return $this->hasMany(MealSchedule::class); }
    public function nutritionAssessments(): HasMany    { return $this->hasMany(NutritionAssessment::class)->orderByDesc('assessed_at')->orderByDesc('id'); }
    public function coordinationLogs(): HasMany        { return $this->hasMany(DietaryCoordinationLog::class)->orderByDesc('coordinated_at')->orderByDesc('id'); }

    // ──────────────── View-friendly accessors ────────────────

    public function getPlanNoAttribute(): string
    {
        return 'DP-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getPatientAttribute(): ?Patient
    {
        return $this->dietRequest?->patient;
    }

    public function getDietTypeAttribute(): ?string
    {
        return $this->dietRequest?->diet_type;
    }

    public function getCaloriesAttribute()
    {
        return $this->total_calories;
    }

    public function getProteinAttribute()
    {
        return $this->protein_grams;
    }

    public function getCarbohydratesAttribute()
    {
        return $this->carb_grams;
    }

    public function getFatsAttribute()
    {
        return $this->fat_grams;
    }

    public function getInstructionsAttribute(): ?string
    {
        return $this->plan_details;
    }

    /**
     * Whether this diet plan is actively approved for kitchen meal preparation & dispatch.
     * Draft, Completed, Superseded, Discontinued, NPO-linked, or cancelled-order plans are NEVER eligible.
     */
    public function isApprovedForPreparation(): bool
    {
        if (! in_array($this->status, ['Active', 'Revised'], true)) {
            return false;
        }

        $req = $this->dietRequest;
        if (! $req) {
            return false;
        }

        if ($req->isNpoOrder()) {
            return false;
        }

        if (in_array($req->status, ['Cancelled', 'Discontinued', 'Rejected'], true)) {
            return false;
        }

        return true;
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, ['Completed', 'Superseded', 'Discontinued'], true);
    }

    /**
     * Whether this diet plan has passed its effective end_date without being completed, superseded, or discontinued.
     */
    public function isExpired(): bool
    {
        if ($this->status === 'Expired') {
            return true;
        }

        if ($this->end_date === null || $this->isTerminal() || $this->status === 'Draft') {
            return false;
        }

        return $this->end_date->copy()->endOfDay()->lt(now()->startOfDay());
    }

    /**
     * Effective clinical display status — ensures a past-due Active/Revised plan is never shown misleadingly as Active.
     */
    public function getEffectiveStatusAttribute(): string
    {
        return $this->isExpired() ? 'Expired' : (string) $this->status;
    }

    /**
     * Automatically transition a past-due Active/Revised plan to Expired and record an audit log entry
     * without deleting or modifying any historical clinical records.
     */
    public function syncExpiredStatusIfPastDue(): bool
    {
        if (! $this->isExpired() || $this->status === 'Expired') {
            return false;
        }

        $prevStatus = $this->status;
        $this->update(['status' => 'Expired']);

        if (Schema::hasTable('activity_logs')) {
            ActivityLog::create([
                'user_id'       => auth()->id() ?? $this->dietitian_id,
                'action'        => 'Diet Plan Expired',
                'module'        => 'Diet & Nutrition',
                'severity'      => ActivityLog::SEVERITY_WARNING,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => sprintf(
                    'Diet plan [%s] transitioned (%s -> Expired) because effective end date (%s) has passed. Historical records preserved.',
                    $this->plan_no,
                    $prevStatus,
                    $this->end_date?->format('M d, Y') ?? 'N/A'
                ),
                'loggable_type' => self::class,
                'loggable_id'   => $this->id,
                'ip_address'    => request()?->ip(),
                'logged_at'     => now(),
            ]);
        }

        return true;
    }

    /**
     * Check whether a given date falls within the plan's effective period [start_date, end_date].
     */
    public function isDateWithinEffectivePeriod(Carbon $date): bool
    {
        $day = $date->toDateString();

        if ($this->start_date && $day < $this->start_date->toDateString()) {
            return false;
        }

        if ($this->end_date && $day > $this->end_date->toDateString()) {
            return false;
        }

        return true;
    }

    /**
     * Authoritative nutritional target and Atwater macronutrient calculation analysis.
     * Uses Protein = 4 kcal/g, Carbohydrates = 4 kcal/g, Fat = 9 kcal/g.
     * Never silently overwrites Dietitian-prescribed values; flags target-vs-macro discrepancies clearly.
     *
     * @return array<string, mixed>
     */
    public function getNutritionalAnalysisAttribute(): array
    {
        $proteinGrams = $this->protein_grams !== null ? (float) $this->protein_grams : null;
        $carbGrams    = $this->carb_grams !== null ? (float) $this->carb_grams : null;
        $fatGrams     = $this->fat_grams !== null ? (float) $this->fat_grams : null;

        $proteinKcal = $proteinGrams !== null ? round($proteinGrams * 4, 1) : 0.0;
        $carbKcal    = $carbGrams !== null ? round($carbGrams * 4, 1) : 0.0;
        $fatKcal     = $fatGrams !== null ? round($fatGrams * 9, 1) : 0.0;

        $macroTotalKcal = round($proteinKcal + $carbKcal + $fatKcal, 1);
        $energyTarget   = $this->total_calories !== null ? (int) $this->total_calories : null;

        // Hamilton / Largest-Remainder rounding so macro percentages sum to exactly 100% when macroTotalKcal > 0
        $proteinPct = 0;
        $carbPct    = 0;
        $fatPct     = 0;

        if ($macroTotalKcal > 0) {
            $raw = [
                'protein' => ($proteinKcal / $macroTotalKcal) * 100,
                'carb'    => ($carbKcal / $macroTotalKcal) * 100,
                'fat'     => ($fatKcal / $macroTotalKcal) * 100,
            ];
            $floors = array_map(fn (float $v) => (int) floor($v), $raw);
            $remainder = 100 - array_sum($floors);
            $fractions = [];
            foreach ($raw as $k => $v) {
                $fractions[$k] = $v - $floors[$k];
            }
            arsort($fractions);
            foreach (array_keys($fractions) as $k) {
                if ($remainder <= 0) {
                    break;
                }
                if ($raw[$k] > 0) {
                    $floors[$k]++;
                    $remainder--;
                }
            }
            $proteinPct = $floors['protein'];
            $carbPct    = $floors['carb'];
            $fatPct     = $floors['fat'];
        }

        // Flag discrepancy when both daily energy target and macronutrient calories are entered and differ meaningfully (> 5 kcal)
        $hasDiscrepancy  = false;
        $discrepancyKcal = null;
        $discrepancyNote = null;

        if ($energyTarget !== null && $energyTarget > 0 && $macroTotalKcal > 0) {
            $diff = round($macroTotalKcal - $energyTarget, 1);
            if (abs($diff) > 5) {
                $hasDiscrepancy  = true;
                $discrepancyKcal = $diff;
                $sign            = $diff > 0 ? '+' : '';
                $discrepancyNote = sprintf(
                    'Daily energy target is %s kcal, but entered macronutrients calculate to %s kcal (%s%s kcal difference). Please review and adjust the energy target or macronutrient grams.',
                    number_format($energyTarget),
                    number_format($macroTotalKcal, fmod($macroTotalKcal, 1.0) === 0.0 ? 0 : 1),
                    $sign,
                    number_format($diff, fmod($diff, 1.0) === 0.0 ? 0 : 1)
                );
            }
        }

        // Scheduled meal calories summary (without assuming scheduled sum must always equal daily target)
        $meals = $this->relationLoaded('mealSchedules') ? $this->mealSchedules : $this->mealSchedules()->get();
        $activeMeals = $meals->filter(fn (MealSchedule $m) => ! $m->isHeldForNpo());
        $totalScheduledKcal = (int) $activeMeals->sum(fn (MealSchedule $m) => (int) ($m->calories ?? 0));
        $mealsWithCalories  = $activeMeals->filter(fn (MealSchedule $m) => $m->calories !== null && (int) $m->calories > 0)->count();

        $distinctDays = $activeMeals->pluck('meal_date')->filter()->map(fn ($d) => $d->format('Y-m-d'))->unique()->count();
        $dailyScheduledKcal = ($distinctDays > 1 && $totalScheduledKcal > 0)
            ? (int) round($totalScheduledKcal / $distinctDays)
            : $totalScheduledKcal;

        return [
            'energy_target'        => $energyTarget,
            'protein_grams'        => $proteinGrams,
            'carb_grams'           => $carbGrams,
            'fat_grams'            => $fatGrams,
            'protein_kcal'         => $proteinKcal,
            'carb_kcal'            => $carbKcal,
            'fat_kcal'             => $fatKcal,
            'macro_total_kcal'     => $macroTotalKcal,
            'protein_pct'          => $proteinPct,
            'carb_pct'             => $carbPct,
            'fat_pct'              => $fatPct,
            'has_discrepancy'      => $hasDiscrepancy,
            'discrepancy_kcal'     => $discrepancyKcal,
            'discrepancy_message'  => $discrepancyNote,
            'scheduled_total_kcal' => $totalScheduledKcal,
            'scheduled_daily_kcal' => $dailyScheduledKcal,
            'scheduled_days_count' => $distinctDays,
            'meals_with_calories'  => $mealsWithCalories,
        ];
    }

    /**
     * Compare Therapeutic Plan Instructions against the actual prescribed meal schedule
     * to identify meal-frequency inconsistencies (e.g., instructions specify "3 main meals and 2 snacks"
     * while the schedule contains 3 main meals and 3 snacks).
     * Never automatically deletes meals or alters clinical instructions.
     *
     * @return array<string, mixed>
     */
    public function analyzeMealFrequencyConsistency(): array
    {
        $text = strtolower(trim((string) $this->plan_details . ' ' . (string) $this->portion_guidelines));
        $meals = $this->relationLoaded('mealSchedules') ? $this->mealSchedules : $this->mealSchedules()->get();
        $activeMeals = $meals->filter(fn (MealSchedule $m) => ! $m->isHeldForNpo());

        if ($text === '' || $activeMeals->isEmpty()) {
            return [
                'has_inconsistency' => false,
                'expected_main'     => null,
                'actual_main'       => 0,
                'expected_snacks'   => null,
                'actual_snacks'     => 0,
                'messages'          => [],
            ];
        }

        $wordToInt = [
            'one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6,
            '1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5, '6' => 6,
        ];
        $numPattern = '(one|two|three|four|five|six|[1-6])';

        $expectedMain   = null;
        $expectedSnacks = null;

        if (preg_match('/\b' . $numPattern . '\s+(?:main\s+|full\s+|regular\s+)?meals\b/i', $text, $m)) {
            // Avoid matching "6 small frequent meals" as "6 main meals" unless explicitly stated as main/full/regular
            $fullMatch = strtolower($m[0]);
            $countVal  = $wordToInt[strtolower($m[1])] ?? null;
            if (str_contains($fullMatch, 'main') || str_contains($fullMatch, 'full') || str_contains($fullMatch, 'regular') || ($countVal !== null && $countVal <= 3)) {
                $expectedMain = $countVal;
            }
        }

        if (preg_match('/\b' . $numPattern . '\s+(?:small\s+|light\s+|between-meal\s+)?snacks?\b/i', $text, $s)) {
            $expectedSnacks = $wordToInt[strtolower($s[1])] ?? null;
        }

        // Count prescribed distinct meal types per day (take max across days if multiple dates exist)
        $groupedByDate = $activeMeals->groupBy(fn (MealSchedule $m) => $m->meal_date?->format('Y-m-d') ?? 'undated');
        $actualMain    = 0;
        $actualSnacks  = 0;

        foreach ($groupedByDate as $dayMeals) {
            $dayMain = $dayMeals->filter(fn (MealSchedule $m) => in_array($m->meal_type, self::MAIN_MEAL_TYPES, true))
                ->pluck('meal_type')->unique()->count();
            $daySnacks = $dayMeals->filter(fn (MealSchedule $m) => in_array($m->meal_type, self::SNACK_MEAL_TYPES, true))
                ->pluck('meal_type')->unique()->count();

            $actualMain   = max($actualMain, $dayMain);
            $actualSnacks = max($actualSnacks, $daySnacks);
        }

        $messages = [];
        if ($expectedMain !== null && $actualMain !== $expectedMain) {
            $messages[] = sprintf(
                'Therapeutic plan instructions specify %d main %s, but the prescribed meal schedule currently contains %d main %s.',
                $expectedMain,
                $expectedMain === 1 ? 'meal' : 'meals',
                $actualMain,
                $actualMain === 1 ? 'meal' : 'meals'
            );
        }

        if ($expectedSnacks !== null && $actualSnacks !== $expectedSnacks) {
            $messages[] = sprintf(
                'Therapeutic plan instructions specify %d %s, but the prescribed meal schedule currently contains %d %s.',
                $expectedSnacks,
                $expectedSnacks === 1 ? 'snack' : 'snacks',
                $actualSnacks,
                $actualSnacks === 1 ? 'snack' : 'snacks'
            );
        }

        return [
            'has_inconsistency' => ! empty($messages),
            'expected_main'     => $expectedMain,
            'actual_main'       => $actualMain,
            'expected_snacks'   => $expectedSnacks,
            'actual_snacks'     => $actualSnacks,
            'messages'          => $messages,
        ];
    }

    /**
     * Visibility scoping:
     * - Dietitian, Admin, Super Admin: see all diet plans (including Drafts).
     * - Doctor: read-only access to plans linked to their own clinical diet requests.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['dietitian', 'admin', 'super_admin'])) {
            return $query;
        }

        if ($user->hasRole('doctor')) {
            return $query->whereHas('dietRequest', fn (Builder $q) => $q->where('doctor_id', $user->id));
        }

        return $query->whereRaw('1 = 0');
    }
}
