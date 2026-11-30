<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRadiologyReportRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $rules = [
            'findings'        => 'required|string|min:10',
            'impression'      => 'required|string|min:5',
            'recommendations' => 'nullable|string|max:2000',
        ];

        if ($this->isMethod('post')) {
            $rules['radiology_request_id'] = [
                'required',
                'exists:radiology_requests,id',
                'unique:radiology_reports,radiology_request_id',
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
