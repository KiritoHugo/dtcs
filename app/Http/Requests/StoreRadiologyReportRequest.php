<?php

namespace App\Http\Requests;

use App\Models\RadiologyReport;
use App\Models\RadiologyRequest;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreRadiologyReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->isMethod('post')) {
            return (bool) $this->user()?->can('create', RadiologyReport::class);
        }

        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $report = $this->route('radiologyReport');
            if ($report) {
                return (bool) $this->user()?->can('update', $report);
            }
        }

        return true;
    }

    public function rules(): array
    {
        $rules = [
            'technique'       => 'nullable|string|max:2000',
            'findings'        => 'required|string|min:10',
            'impression'      => 'required|string|min:5',
            'recommendations' => 'nullable|string|max:2000',
        ];

        if ($this->isMethod('post')) {
            $rules['radiology_request_id'] = [
                'required',
                'exists:radiology_requests,id',
                'unique:radiology_reports,radiology_request_id',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $radReq = RadiologyRequest::find($value);
                    if ($radReq && $radReq->status !== 'Completed') {
                        $fail("A diagnostic report can only be created after the imaging examination is marked Completed (current status: {$radReq->status}).");
                    }
                },
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'radiology_request_id.unique' => 'A diagnostic report has already been created for this radiology request.',
        ];
    }
}
