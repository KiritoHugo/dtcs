<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Versioned clinical nutrition assessment recorded by a Dietitian.
 * Each Initial or Follow-Up assessment is preserved chronologically without overwriting prior entries.
 */
class NutritionAssessment extends Model
{
    public const TYPES = [
        'Initial',
        'Follow-Up',
    ];

    protected $fillable = [
        'diet_request_id',
        'diet_plan_id',
        'patient_id',
        'dietitian_id',
        'assessment_type',
        'medical_dietary_history',
        'weight_kg',
        'height_cm',
        'bmi',
        'nutritional_measurements',
        'nutritional_requirements',
        'nutrition_concerns',
        'assessment_findings',
        'recommendations',
        'assessed_at',
    ];

    protected $casts = [
        'weight_kg'   => 'decimal:2',
        'height_cm'   => 'decimal:2',
        'bmi'         => 'decimal:2',
        'assessed_at' => 'datetime',
    ];

    public function dietRequest(): BelongsTo
    {
        return $this->belongsTo(DietRequest::class);
    }

    public function dietPlan(): BelongsTo
    {
        return $this->belongsTo(DietPlan::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function dietitian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dietitian_id');
    }

    /**
     * Compute BMI strictly from available positive weight (kg) and height (cm) values.
     * Never fabricates anthropometric measurements when data is unavailable.
     */
    public static function calculateBmi(?float $weightKg, ?float $heightCm): ?float
    {
        if ($weightKg === null || $heightCm === null || $weightKg <= 0 || $heightCm <= 0) {
            return null;
        }

        $heightM = $heightCm / 100.0;

        return round($weightKg / ($heightM * $heightM), 2);
    }
}
