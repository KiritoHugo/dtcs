<?php

namespace App\Http\Requests;

use App\Models\DietRequest;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDietRequestRequest extends FormRequest
{
    /** Only physicians may originate or modify therapeutic diet orders (ownership & patient access enforced by policy). */
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || ! $user->hasRole('doctor')) {
            return false;
        }

        $routeModel = $this->route('dietRequest');
        if ($routeModel instanceof DietRequest) {
            $ability = $this->routeIs('diet.requests.amend.*') ? 'amend' : 'update';
            if (! $user->can($ability, $routeModel)) {
                return false;
            }
        }

        $patientId = $this->input('patient_id');
        if (is_numeric($patientId)) {
            $patient = Patient::find((int) $patientId);
            if ($patient && ! $user->can('create', [DietRequest::class, $patient])) {
                return false;
            }
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        // Normalize comma/newline text fallbacks if legacy callers submit plain strings
        $merge = [];

        if ($this->has('additional_allergies') && is_array($this->input('additional_allergies'))) {
            $merge['additional_allergies'] = DietRequest::normalizeTagList($this->input('additional_allergies'));
        }
        if ($this->has('food_intolerances') && is_array($this->input('food_intolerances'))) {
            $merge['food_intolerances'] = DietRequest::normalizeTagList($this->input('food_intolerances'));
        }
        if ($this->has('food_restrictions_list') && is_array($this->input('food_restrictions_list'))) {
            $merge['food_restrictions_list'] = DietRequest::normalizeTagList($this->input('food_restrictions_list'));
        }
        if ($this->has('feeding_instructions') && is_array($this->input('feeding_instructions'))) {
            $merge['feeding_instructions'] = array_values(array_unique(array_filter($this->input('feeding_instructions'))));
        }

        if ($this->input('fluid_restriction_ml') === '') {
            $merge['fluid_restriction_ml'] = null;
        }
        if ($this->input('food_texture') === '') {
            $merge['food_texture'] = null;
        }
        if ($this->input('fluid_consistency') === '') {
            $merge['fluid_consistency'] = null;
        }
        if ($this->input('end_date') === '') {
            $merge['end_date'] = null;
        }
        if ($this->input('review_date') === '') {
            $merge['review_date'] = null;
        }

        if (! empty($merge)) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        return [
            'patient_id'                 => ['required', 'integer', 'exists:patients,id'],
            'diet_type'                  => ['required', 'string', Rule::in(DietRequest::DIET_TYPES)],
            'food_texture'               => ['nullable', 'string', Rule::in(DietRequest::FOOD_TEXTURES)],
            'fluid_consistency'          => ['nullable', 'string', Rule::in(DietRequest::FLUID_CONSISTENCIES)],
            'fluid_restriction_ml'       => ['nullable', 'integer', 'min:1', 'max:10000'],
            'feeding_instructions'       => ['nullable', 'array', 'max:10'],
            'feeding_instructions.*'     => ['string', Rule::in(DietRequest::FEEDING_INSTRUCTIONS)],
            'feeding_instructions_other' => ['nullable', 'string', 'max:500'],

            // Dietary Safety (strictly separated: documented allergies [server-resolved], additional allergies, intolerances, restrictions)
            'additional_allergies'       => ['nullable', 'array', 'max:30'],
            'additional_allergies.*'     => ['string', 'max:120'],
            'allergies'                  => ['nullable', 'string', 'max:500'],
            'food_intolerances'          => ['nullable', 'array', 'max:30'],
            'food_intolerances.*'        => ['string', 'max:120'],
            'food_restrictions_list'     => ['nullable', 'array', 'max:30'],
            'food_restrictions_list.*'   => ['string', 'max:120'],
            'food_restrictions'          => ['nullable', 'string', 'max:500'],

            // Clinical Information
            'clinical_indication'        => ['required', 'string', 'min:3', 'max:1000'],
            'clinical_notes'             => ['nullable', 'string', 'max:2000'],
            'nutrition_considerations'   => ['nullable', 'string', 'max:2000'],

            // Order Schedule
            'effective_at'               => ['required', 'date'],
            'duration_type'              => ['required', 'string', Rule::in(DietRequest::DURATION_TYPES)],
            'end_date'                   => ['nullable', 'date', 'required_if:duration_type,Specify End Date'],
            'review_date'                => ['nullable', 'date'],

            // NPO Safety & Clinical Amendment
            'npo_discontinuation_plan'   => ['nullable', 'string', 'max:500'],
            'amendment_reason'           => $this->routeIs('diet.requests.amend.*')
                ? ['required', 'string', 'min:5', 'max:2000']
                : ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'patient_id.required'             => 'Please select a patient for this clinical diet order.',
            'diet_type.required'              => 'Please select a primary diet type.',
            'diet_type.in'                    => 'The selected diet type is not an authorized hospital diet order option.',
            'fluid_restriction_ml.integer'    => 'Fluid restriction must be a whole number in mL/24 hours.',
            'fluid_restriction_ml.min'        => 'Fluid restriction must be greater than zero (mL/24 hours).',
            'clinical_indication.required'    => 'Primary diagnosis or clinical indication is required to support this diet order.',
            'clinical_indication.min'         => 'Please provide a clear clinical indication (at least 3 characters).',
            'effective_at.required'           => 'Effective date and time is required.',
            'duration_type.required'          => 'Please specify the diet order duration.',
            'end_date.required_if'            => 'An end date is required when "Specify End Date" is selected.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $dietType            = (string) $this->input('diet_type', '');
            $isNpo               = strcasecmp($dietType, DietRequest::NPO_DIET_TYPE) === 0;
            $foodTexture         = $this->input('food_texture');
            $fluidConsistency    = $this->input('fluid_consistency');
            $feedingInstructions = is_array($this->input('feeding_instructions')) ? $this->input('feeding_instructions') : [];
            $feedingOther        = trim((string) $this->input('feeding_instructions_other', ''));
            $durationType        = (string) $this->input('duration_type', '');
            $effectiveRaw        = $this->input('effective_at');
            $endDateRaw          = $this->input('end_date');
            $reviewDateRaw       = $this->input('review_date');
            $npoPlan             = trim((string) $this->input('npo_discontinuation_plan', ''));

            // 1. Validate Feeding Instructions "Other" detail when selected
            if (in_array('Other Clinical Instructions', $feedingInstructions, true) && $feedingOther === '') {
                $v->errors()->add('feeding_instructions_other', 'Please specify the additional clinical feeding instructions.');
            }

            // 2. Date chronology validation (End Date > Effective Date; Review Date >= Effective Date)
            if ($effectiveRaw && ! $v->errors()->has('effective_at')) {
                try {
                    $effectiveDate = Carbon::parse($effectiveRaw)->startOfDay();

                    if ($durationType === 'Specify End Date' && $endDateRaw && ! $v->errors()->has('end_date')) {
                        $endDate = Carbon::parse($endDateRaw)->startOfDay();
                        if ($endDate->lte($effectiveDate)) {
                            $v->errors()->add('end_date', 'The end date must be later than the effective date.');
                        }
                    }

                    if ($reviewDateRaw && ! $v->errors()->has('review_date')) {
                        $reviewDate = Carbon::parse($reviewDateRaw)->startOfDay();
                        if ($reviewDate->lt($effectiveDate)) {
                            $v->errors()->add('review_date', 'The review date cannot be earlier than the effective date.');
                        }
                    }
                } catch (\Throwable) {
                    // Date parse errors already handled by base rules
                }
            }

            // 3. NPO (Nothing by Mouth) strict clinical safety rules
            if ($isNpo) {
                if (filled($foodTexture)) {
                    $v->errors()->add('food_texture', 'Conflicting clinical order: Food texture cannot be prescribed together with NPO (Nothing by Mouth).');
                }
                if (filled($fluidConsistency)) {
                    $v->errors()->add('fluid_consistency', 'Conflicting clinical order: Oral fluid consistency cannot be prescribed together with NPO (Nothing by Mouth).');
                }
                if (! empty($feedingInstructions) || $feedingOther !== '') {
                    $v->errors()->add('feeding_instructions', 'Conflicting clinical order: Oral feeding instructions cannot be submitted with an NPO (Nothing by Mouth) order.');
                }
                if ($durationType === 'Until Discontinued' && mb_strlen($npoPlan) < 5) {
                    $v->errors()->add('npo_discontinuation_plan', 'NPO orders require a discontinuation/reassessment plan (at least 5 characters) when set to "Until Discontinued", or select "Specify End Date".');
                }
            }

            // 4. Liquid diet vs solid food texture conflict check
            if (in_array($dietType, ['Clear Liquid', 'Full Liquid'], true)
                && in_array($foodTexture, ['Regular', 'Soft & Bite-Sized', 'Minced & Moist'], true)
            ) {
                $v->errors()->add('food_texture', "Conflicting clinical order: Solid food texture ({$foodTexture}) conflicts with a {$dietType} diet order. Please clarify or select Liquidized/leave unselected.");
            }
        });
    }
}
