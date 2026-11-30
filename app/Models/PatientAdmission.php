<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientAdmission extends Model
{
    protected $table = 'patient_admissions';

    public const STATUS_ADMITTED   = 'Admitted';
    public const STATUS_DISCHARGED = 'Discharged';

    protected $fillable = [
        'admission_no',
        'patient_id',
        'attending_doctor_id',
        'ward',
        'bed_number',
        'status',
        'admitted_at',
        'discharged_at',
        'notes',
    ];

    protected $casts = [
        'admitted_at'   => 'datetime',
        'discharged_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function attendingDoctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attending_doctor_id');
    }

    public function isAdmitted(): bool
    {
        return strcasecmp((string) $this->status, self::STATUS_ADMITTED) === 0
            && $this->discharged_at === null;
    }

    public function isDischarged(): bool
    {
        return strcasecmp((string) $this->status, self::STATUS_DISCHARGED) === 0
            || $this->discharged_at !== null;
    }
}

