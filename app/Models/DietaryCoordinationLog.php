<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Timestamped dietary coordination record authored by a Dietitian to communicate active diet lists,
 * clinical diet changes, or NPO holds with the hospital's existing food service process.
 */
class DietaryCoordinationLog extends Model
{
    public const STATUSES = [
        'Coordinated with Food Service',
        'Diet Change Communicated',
        'NPO Hold Communicated',
        'Follow-Up Note',
    ];

    protected $fillable = [
        'diet_plan_id',
        'diet_request_id',
        'patient_id',
        'dietitian_id',
        'coordination_status',
        'food_service_notes',
        'special_instructions_summary',
        'effective_at',
        'coordinated_at',
    ];

    protected $casts = [
        'effective_at'   => 'datetime',
        'coordinated_at' => 'datetime',
    ];

    public function dietPlan(): BelongsTo
    {
        return $this->belongsTo(DietPlan::class);
    }

    public function dietRequest(): BelongsTo
    {
        return $this->belongsTo(DietRequest::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function dietitian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dietitian_id');
    }
}
