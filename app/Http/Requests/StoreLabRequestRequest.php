<?php

namespace App\Http\Requests;

use App\Models\LabTest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreLabRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_id'        => 'required|integer|exists:patients,id',
            'priority'          => 'required|in:Routine,Urgent,STAT,Emergency',
            'clinical_notes'    => 'nullable|string|max:1000',
            'tests'             => 'required|array|min:1',
            'tests.*'           => 'integer|exists:lab_tests,id',
            'redirect_to'       => 'nullable|in:index,show',
            '_submission_token' => 'nullable|string|max:80',
            // Reject client-submitted price / surcharge / financial status manipulation
            'price'             => 'prohibited',
            'unit_price'        => 'prohibited',
            'price_snapshot'    => 'prohibited',
            'applied_surcharge' => 'prohibited',
            'surcharge_amount'  => 'prohibited',
            'subtotal'          => 'prohibited',
            'total_amount'      => 'prohibited',
            'financial_status'  => 'prohibited',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $testIds = array_values(array_unique(array_map('intval', (array) $this->input('tests', []))));
            if (empty($testIds)) {
                return;
            }

            $selectedTests = LabTest::with('panelComponents')
                ->whereIn('id', $testIds)
                ->get();

            $inactiveOrUnavailable = [];
            $emptyPanels = [];
            $expanded = [];

            foreach ($selectedTests as $test) {
                if (! $test->is_active || $test->availability_status === LabTest::AVAILABILITY_UNAVAILABLE) {
                    $inactiveOrUnavailable[$test->id] = "{$test->name} ({$test->code})";
                    continue;
                }

                if ($test->is_panel) {
                    if ($test->panelComponents->isEmpty()) {
                        $emptyPanels[$test->id] = "{$test->name} ({$test->code})";
                        continue;
                    }

                    foreach ($test->panelComponents as $component) {
                        if (! $component->is_active || $component->availability_status === LabTest::AVAILABILITY_UNAVAILABLE) {
                            $inactiveOrUnavailable[$component->id] = "{$component->name} ({$component->code}) [panel: {$test->name}]";
                            continue;
                        }
                        $expanded[$component->id] = $component;
                    }
                } else {
                    $expanded[$test->id] = $test;
                }
            }

            if (! empty($inactiveOrUnavailable)) {
                $validator->errors()->add(
                    'tests',
                    'The following selected test(s) are currently inactive or unavailable: ' . implode(', ', array_values($inactiveOrUnavailable)) . '.'
                );
            }

            if (! empty($emptyPanels)) {
                $validator->errors()->add(
                    'tests',
                    'The following laboratory panel(s) have no component tests configured in the Test Catalog: ' . implode(', ', array_values($emptyPanels)) . '.'
                );
            }

            // Server-side enforcement: every expanded orderable test MUST have authoritative specimen_type & required_container
            $incomplete = [];
            foreach ($expanded as $test) {
                $missing = $test->getMissingSpecimenFields();
                if (! empty($missing)) {
                    $incomplete[] = sprintf('%s (%s) [missing %s]', $test->name, $test->code, implode(' and ', $missing));
                }
            }

            if (! empty($incomplete)) {
                $validator->errors()->add(
                    'tests',
                    'Cannot submit request because specimen configuration is incomplete in the Test Catalog for: ' . implode('; ', $incomplete) . '. Please contact Laboratory to complete the Test Catalog configuration.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'patient_id.required' => 'Please search and select a patient before submitting.',
            'patient_id.exists'   => 'The selected patient record is invalid.',
            'tests.required'      => 'Please select at least one laboratory test.',
            'tests.min'           => 'Please select at least one laboratory test.',
            'tests.*.exists'      => 'One or more selected laboratory tests are invalid.',
        ];
    }
}
