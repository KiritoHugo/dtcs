<?php

namespace App\Http\Requests;

use App\Models\Patient;
use App\Models\SurgeryRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSurgeryRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $surgeryRequest = $this->route('surgeryRequest');
        if ($surgeryRequest instanceof SurgeryRequest) {
            if (! $user->can('update', $surgeryRequest)) {
                return false;
            }
        } elseif (! $user->can('create', SurgeryRequest::class)) {
            return false;
        }

        $patientId = $this->input('patient_id');
        if ($patientId !== null && $patientId !== '' && is_numeric($patientId)) {
            $patient = Patient::find((int) $patientId);
            if ($patient && ! $user->can('create', [SurgeryRequest::class, $patient])) {
                return false;
            }
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'patient_id'             => ['required', 'integer', 'exists:patients,id'],
            'procedure_name'         => ['required', 'string', 'max:200'],
            'urgency'                => ['required', Rule::in(SurgeryRequest::URGENCIES)],
            'anesthesia_type'        => ['nullable', Rule::in(SurgeryRequest::ANESTHESIA_TYPES)],
            'estimated_duration'     => ['nullable', 'integer', 'min:1', 'max:1440'],
            'diagnosis'              => ['required', 'string', 'max:255'],
            'clinical_indication'    => ['required', 'string', 'max:2000'],
            'notes'                  => ['nullable', 'string', 'max:2000'],
            'requested_surgery_date' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'patient_id'             => 'patient',
            'procedure_name'         => 'procedure name',
            'urgency'                => 'urgency',
            'anesthesia_type'        => 'anesthesia type',
            'estimated_duration'     => 'estimated duration (minutes)',
            'diagnosis'              => 'pre-operative diagnosis',
            'clinical_indication'    => 'clinical indication / reason for surgery',
            'notes'                  => 'clinical notes / special requirements',
            'requested_surgery_date' => 'requested surgery date',
        ];
    }

    public function messages(): array
    {
        return [
            'patient_id.required'          => 'Please select a patient for this surgery request.',
            'patient_id.exists'            => 'The selected patient record could not be found.',
            'procedure_name.required'      => 'Please enter or select the requested surgical procedure.',
            'urgency.required'             => 'Please select an urgency level (Elective, Urgent, or Emergency).',
            'urgency.in'                   => 'Urgency must be Elective, Urgent, or Emergency.',
            'anesthesia_type.in'           => 'Please select a valid anesthesia type option.',
            'estimated_duration.integer'   => 'Estimated duration must be a whole number in minutes.',
            'estimated_duration.min'       => 'Estimated duration must be greater than zero minutes.',
            'estimated_duration.max'       => 'Estimated duration cannot exceed 1,440 minutes (24 hours).',
            'diagnosis.required'           => 'Please provide the pre-operative diagnosis.',
            'clinical_indication.required' => 'Please provide the clinical indication / reason for surgery.',
            'requested_surgery_date.date'  => 'Please provide a valid preferred surgery date.',
        ];
    }
}
