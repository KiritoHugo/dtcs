<?php

namespace App\Http\Requests;

use App\Models\LabResult;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validates an authorized correction of a RELEASED laboratory result.
 * The corrected value must satisfy the same Test Catalog result-format rules as normal encoding,
 * and a mandatory reason is required for the audit trail.
 */
class CorrectLabResultRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'result_value'      => ['required', 'string', 'max:255'],
            'remarks'           => ['nullable', 'string', 'max:1000'],
            'correction_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('result_value')) {
                return;
            }

            /** @var LabResult|null $result */
            $result = $this->route('labResult');
            $test   = $result?->requestItem?->labTest;
            if (! $test) {
                return;
            }

            [$normalized, $error] = $test->validateResultValue((string) $this->input('result_value'));
            if ($error !== null) {
                $validator->errors()->add('result_value', $error);

                return;
            }
            $this->merge(['result_value' => $normalized]);

            foreach (['unit', 'result_unit'] as $field) {
                if (! $this->has($field)) {
                    continue;
                }
                $submitted   = strtolower(trim((string) $this->input($field)));
                $catalogUnit = $test->isQuantitativeResult() ? strtolower((string) $test->getCatalogUnit()) : '';
                if ($submitted !== '' && $submitted !== $catalogUnit) {
                    $validator->errors()->add($field, 'The result unit is controlled by the Test Catalog and cannot be changed.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'correction_reason.required' => 'A reason for the correction is mandatory.',
            'correction_reason.min'      => 'Please provide a meaningful correction reason (at least 10 characters).',
        ];
    }
}
