<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabSpecimenInspection extends Model
{
    protected $fillable = [
        'lab_specimen_id',
        'inspected_by',
        'patient_identity_verified',
        'specimen_type_verified',
        'labeling_verified',
        'container_suitable',
        'quantity_sufficient',
        'condition_acceptable',
        'specific_checks',
        'issues_noted',
        'decision',
        'inspected_at',
    ];

    protected $casts = [
        'patient_identity_verified' => 'boolean',
        'specimen_type_verified'    => 'boolean',
        'labeling_verified'         => 'boolean',
        'container_suitable'        => 'boolean',
        'quantity_sufficient'       => 'boolean',
        'condition_acceptable'      => 'boolean',
        'specific_checks'           => 'array',
        'inspected_at'              => 'datetime',
    ];

    public function specimen(): BelongsTo
    {
        return $this->belongsTo(LabSpecimen::class, 'lab_specimen_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function allChecksPassed(): bool
    {
        return $this->patient_identity_verified
            && $this->specimen_type_verified
            && $this->labeling_verified
            && $this->container_suitable
            && $this->quantity_sufficient
            && $this->condition_acceptable;
    }

    /**
     * Verify all 6 core checks plus every applicable specimen-specific check passed.
     *
     * @param  array<int, string>  $requiredSpecificKeys
     */
    public function allApplicableChecksPassed(array $requiredSpecificKeys = []): bool
    {
        if (! $this->allChecksPassed()) {
            return false;
        }

        $specific = is_array($this->specific_checks) ? $this->specific_checks : [];
        foreach ($requiredSpecificKeys as $key) {
            if (empty($specific[$key])) {
                return false;
            }
        }

        return true;
    }
}
