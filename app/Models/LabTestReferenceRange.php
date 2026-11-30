<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabTestReferenceRange extends Model
{
    public const AGE_GROUPS = [
        'All Ages',
        'Neonate (0-28 days)',
        'Infant (1-12 months)',
        'Pediatric (1-17 yrs)',
        'Adult (18-64 yrs)',
        'Geriatric (65+ yrs)',
    ];

    public const SEX_OPTIONS = [
        'All',
        'Male',
        'Female',
    ];

    protected $fillable = [
        'lab_test_id',
        'age_group',
        'age_min_years',
        'age_max_years',
        'sex',
        'population_label',
        'range_low',
        'range_high',
        'range_text',
        'unit',
        'method_or_analyzer',
        'version',
        'effective_date',
        'is_active',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected $casts = [
        'range_low'      => 'decimal:4',
        'range_high'     => 'decimal:4',
        'age_min_years'  => 'integer',
        'age_max_years'  => 'integer',
        'version'        => 'integer',
        'effective_date' => 'date',
        'is_active'      => 'boolean',
        'approved_at'    => 'datetime',
    ];

    public function labTest(): BelongsTo
    {
        return $this->belongsTo(LabTest::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
