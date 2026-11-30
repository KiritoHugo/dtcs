<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Patient model — the central entity for all clinical requests.
 */
class Patient extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_no',
        'user_id',
        'first_name',
        'last_name',
        'middle_name',
        'date_of_birth',
        'gender',
        'blood_type',
        'address',
        'phone',
        'email',
        'emergency_contact_name',
        'emergency_contact_phone',
        'patient_type',
        'admission_status',
        'admission_no',
        'ward',
        'bed_number',
        'admitted_at',
        'discharged_at',
        'clinical_findings',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'admitted_at'   => 'datetime',
        'discharged_at' => 'datetime',
    ];

    /**
     * Get the patient's full name.
     */
    public function getFullNameAttribute(): string
    {
        return trim(preg_replace('/\s+/', ' ', "{$this->first_name} {$this->middle_name} {$this->last_name}"));
    }

    // ──────────────────────────── Relationships ────────────────────────────

    public function labRequests(): HasMany
    {
        return $this->hasMany(LabRequest::class);
    }

    public function radiologyRequests(): HasMany
    {
        return $this->hasMany(RadiologyRequest::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    public function surgeryRequests(): HasMany
    {
        return $this->hasMany(SurgeryRequest::class);
    }

    public function dietRequests(): HasMany
    {
        return $this->hasMany(DietRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function admissions(): HasMany
    {
        return $this->hasMany(PatientAdmission::class);
    }

    public function latestAdmission()
    {
        return $this->hasOne(PatientAdmission::class)->latestOfMany('id');
    }

    /**
     * Authoritatively determine the patient's current admission context from the database.
     * Queries the latest admission record first (`patient_admissions`), then falls back to
     * the fresh `patients` row so cached or manually selected statuses are never trusted.
     *
     * @return array{
     *   status: string,
     *   is_admitted: bool,
     *   is_discharged: bool,
     *   has_historical_admission: bool,
     *   admission_id: int|null,
     *   admission_no: string|null,
     *   ward_room: string|null
     * }
     */
    public function resolveAdmissionContext(): array
    {
        $freshPatient = self::query()->find($this->id) ?? $this;

        $latestAdmission = null;
        if (\Illuminate\Support\Facades\Schema::hasTable('patient_admissions')) {
            $latestAdmission = PatientAdmission::where('patient_id', $freshPatient->id)
                ->orderByDesc('admitted_at')
                ->orderByDesc('id')
                ->first();
        }

        // 1. If an explicit admission record exists in `patient_admissions`, the latest record (admitted_at DESC, id DESC) is strictly authoritative.
        // An old patients.discharged_at timestamp from a prior admission MUST NOT override a newer active admission.
        if ($latestAdmission) {
            if ($latestAdmission->isAdmitted()) {
                $wardParts = array_filter([
                    $latestAdmission->ward ?: $freshPatient->ward,
                    $latestAdmission->bed_number ?: $freshPatient->bed_number,
                ]);

                return [
                    'status'                   => 'Admitted',
                    'is_admitted'              => true,
                    'is_discharged'            => false,
                    'has_historical_admission' => true,
                    'admission_id'             => $latestAdmission->id,
                    'admission_no'             => $latestAdmission->admission_no,
                    'ward_room'                => ! empty($wardParts) ? implode(' / ', $wardParts) : 'General Inpatient Ward',
                ];
            }

            return [
                'status'                   => 'Discharged',
                'is_admitted'              => false,
                'is_discharged'            => true,
                'has_historical_admission' => true,
                'admission_id'             => $latestAdmission->id,
                'admission_no'             => $latestAdmission->admission_no,
                'ward_room'                => null,
            ];
        }

        // 2. When no `patient_admissions` record exists, only trust an explicit `admission_status` / `discharged_at` on the patient record.
        // Never invent an active admission merely because legacy `patient_type = Inpatient` is set.
        if (
            strcasecmp((string) $freshPatient->admission_status, 'Discharged') === 0
            || $freshPatient->discharged_at !== null
        ) {
            return [
                'status'                   => 'Discharged',
                'is_admitted'              => false,
                'is_discharged'            => true,
                'has_historical_admission' => true,
                'admission_id'             => null,
                'admission_no'             => $freshPatient->admission_no,
                'ward_room'                => null,
            ];
        }

        $isAdmittedByStatus = strcasecmp((string) $freshPatient->admission_status, 'Admitted') === 0;
        $isAdmittedByWardBed = (
            strcasecmp((string) $freshPatient->patient_type, 'Inpatient') === 0
            && (! empty(trim((string) $freshPatient->ward)) || ! empty(trim((string) $freshPatient->bed_number)))
        );

        if ($isAdmittedByStatus || $isAdmittedByWardBed) {
            $wardParts = array_filter([$freshPatient->ward, $freshPatient->bed_number]);

            return [
                'status'                   => 'Admitted',
                'is_admitted'              => true,
                'is_discharged'            => false,
                'has_historical_admission' => true,
                'admission_id'             => null,
                'admission_no'             => $freshPatient->admission_no ?: ('ADM-' . date('Y') . '-' . str_pad((string) $freshPatient->id, 4, '0', STR_PAD_LEFT)),
                'ward_room'                => ! empty($wardParts) ? implode(' / ', $wardParts) : 'General Inpatient Ward',
            ];
        }

        return [
            'status'                   => 'Outpatient',
            'is_admitted'              => false,
            'is_discharged'            => false,
            'has_historical_admission' => false,
            'admission_id'             => null,
            'admission_no'             => null,
            'ward_room'                => null,
        ];
    }

    public function isCurrentlyAdmitted(): bool
    {
        return $this->resolveAdmissionContext()['is_admitted'];
    }

    public function isDischargedInpatient(): bool
    {
        return $this->resolveAdmissionContext()['is_discharged'];
    }

    /**
     * Scope patients that a specific doctor is authorized to view or order surgeries for.
     * Includes patients under this doctor's care or unassigned patients with no exclusive relationship to another doctor.
     */
    public function scopeAuthorizedForDoctor(Builder $query, User $doctor): Builder
    {
        if ($doctor->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($doctor) {
            // 1. Patients explicitly under this doctor's care
            $q->whereHas('appointments', fn (Builder $aq) => $aq->where('doctor_id', $doctor->id))
                ->orWhereHas('surgeryRequests', fn (Builder $sq) => $sq->where('doctor_id', $doctor->id))
                ->orWhereHas('labRequests', fn (Builder $lq) => $lq->where('doctor_id', $doctor->id))
                ->orWhereHas('radiologyRequests', fn (Builder $rq) => $rq->where('doctor_id', $doctor->id))
                ->orWhereHas('prescriptions', fn (Builder $pq) => $pq->where('doctor_id', $doctor->id))
                ->orWhereHas('dietRequests', fn (Builder $dq) => $dq->where('doctor_id', $doctor->id))
                // 2. Or newly registered / unassigned patients not yet assigned to another doctor
                ->orWhere(function (Builder $unassigned) {
                    $unassigned->whereDoesntHave('appointments')
                        ->whereDoesntHave('surgeryRequests')
                        ->whereDoesntHave('labRequests')
                        ->whereDoesntHave('radiologyRequests')
                        ->whereDoesntHave('prescriptions')
                        ->whereDoesntHave('dietRequests');
                });
        });
    }

    /**
     * Check whether a given doctor is authorized for this patient record.
     */
    public function isAuthorizedForDoctor(User $doctor): bool
    {
        if ($doctor->isAdmin()) {
            return true;
        }

        $hasOwnCareRelationship = $this->appointments()->where('doctor_id', $doctor->id)->exists()
            || $this->surgeryRequests()->where('doctor_id', $doctor->id)->exists()
            || $this->labRequests()->where('doctor_id', $doctor->id)->exists()
            || $this->radiologyRequests()->where('doctor_id', $doctor->id)->exists()
            || $this->prescriptions()->where('doctor_id', $doctor->id)->exists()
            || $this->dietRequests()->where('doctor_id', $doctor->id)->exists()
            || $this->surgeryRequests()
                ->whereHas('schedule.surgicalTeam', function (Builder $tq) use ($doctor) {
                    $tq->where('surgeon_id', $doctor->id)
                        ->orWhereHas('members', fn (Builder $mq) => $mq->where('user_id', $doctor->id));
                })->exists();

        if ($hasOwnCareRelationship) {
            return true;
        }

        // If the patient has clinical records with another doctor, restrict access
        $hasOtherDoctorRelationship = $this->appointments()->exists()
            || $this->surgeryRequests()->exists()
            || $this->labRequests()->exists()
            || $this->radiologyRequests()->exists()
            || $this->prescriptions()->exists()
            || $this->dietRequests()->exists();

        return ! $hasOtherDoctorRelationship;
    }
}
