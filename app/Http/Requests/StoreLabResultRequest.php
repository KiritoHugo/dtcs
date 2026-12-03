<?php

namespace App\Http\Requests;

use App\Models\LabRequestItem;
use App\Models\LabResult;
use App\Models\LabTest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validates result entry (store) and edit (update) strictly against the selected test's configured result format.
 *
 *  - Quantitative (Numeric)   : a plain numeric value only; qualitative/free text rejected.
 *  - Qualitative              : only the approved values configured in the Test Catalog.
 *  - Textual / Semi-Quant.    : required descriptive text (max 255).
 *
 * The unit and reference range are ALWAYS taken from the Test Catalog; any browser-submitted unit that differs
 * from the authoritative catalog unit is rejected.
 */
class StoreLabResultRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $rules = [
            'result_value' => ['required', 'string', 'max:255'],
            'remarks'      => ['nullable', 'string', 'max:1000'],
        ];

        if (! $this->route('labResult')) {
            $rules['lab_request_item_id'] = ['required', 'integer', 'exists:lab_request_items,id'];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('result_value') || $validator->errors()->has('lab_request_item_id')) {
                return;
            }

            $test = $this->resolveLabTest();
            if (! $test) {
                return;
            }

            [$normalized, $error] = $test->validateResultValue((string) $this->input('result_value'));
            if ($error !== null) {
                $validator->errors()->add('result_value', $error);

                return;
            }

            $this->merge(['result_value' => $normalized]);

            $this->rejectUnitManipulation($validator, $test);
        });
    }

    protected function resolveLabTest(): ?LabTest
    {
        /** @var LabResult|null $result */
        $result = $this->route('labResult');
        if ($result instanceof LabResult) {
            return $result->requestItem?->labTest;
        }

        $itemId = (int) $this->input('lab_request_item_id');

        return $itemId > 0 ? LabRequestItem::with('labTest')->find($itemId)?->labTest : null;
    }

    protected function rejectUnitManipulation(Validator $validator, LabTest $test): void
    {
        $catalogUnit = $test->isQuantitativeResult() ? strtolower((string) $test->getCatalogUnit()) : '';

        foreach (['unit', 'result_unit'] as $field) {
            if (! $this->has($field)) {
                continue;
            }
            $submitted = strtolower(trim((string) $this->input($field)));
            if ($submitted !== '' && $submitted !== $catalogUnit) {
                $validator->errors()->add(
                    $field,
                    'The result unit is controlled by the Test Catalog and cannot be changed during result entry.'
                );
            }
        }
    }

    public function messages(): array
    {
        return [
            'result_value.required' => 'A result value is required.',
        ];
    }
}
