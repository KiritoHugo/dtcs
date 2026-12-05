<?php

namespace App\Http\Requests;

use App\Models\CatalogService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreRadiologyRequestRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        // When a catalog procedure is selected, auto-derive modality/body_part defaults if omitted
        if ($this->filled('catalog_service_id')) {
            $proc = CatalogService::where('module', 'RIS')->find($this->input('catalog_service_id'));
            if ($proc) {
                $merge = [];
                if (! $this->filled('modality') && $proc->modality) {
                    $merge['modality'] = $proc->modality;
                }
                if (! $this->filled('body_part') && $proc->default_body_part) {
                    $merge['body_part'] = $proc->default_body_part;
                }
                if (! empty($merge)) {
                    $this->merge($merge);
                }
            }
        }
    }

    public function rules(): array
    {
        return [
            'patient_id'           => 'required|exists:patients,id',
            'catalog_service_id'   => 'nullable|integer|exists:catalog_services,id',
            'modality'             => 'required|string|max:50',
            'body_part'            => 'required|string|max:100',
            'clinical_information' => 'nullable|string|max:2000',
            'priority'             => 'required|in:Routine,Urgent,STAT,Emergency',
            // Reject client-submitted price / surcharge / financial status manipulation
            'price'                => 'prohibited',
            'base_price'           => 'prohibited',
            'unit_price'           => 'prohibited',
            'applied_surcharge'    => 'prohibited',
            'surcharge_amount'     => 'prohibited',
            'subtotal'             => 'prohibited',
            'total_amount'         => 'prohibited',
            'financial_status'     => 'prohibited',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $this->filled('catalog_service_id')) {
                return;
            }

            $proc = CatalogService::find((int) $this->input('catalog_service_id'));
            if (! $proc || $proc->module !== 'RIS') {
                $validator->errors()->add('catalog_service_id', 'The selected procedure is not a valid Radiology (RIS) catalog procedure.');
                return;
            }

            if ($proc->status !== 'active') {
                $validator->errors()->add(
                    'catalog_service_id',
                    "The selected procedure [{$proc->code}: {$proc->name}] is currently {$proc->status} and cannot be ordered."
                );
            }
        });
    }
}
