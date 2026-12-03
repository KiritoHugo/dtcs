@extends('layouts.app')
@section('title', $labTest->name . ' — Test Catalog')
@section('page-title', 'Test Configuration: ' . $labTest->name)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.dashboard') }}">LIS</a></li>
    <li class="breadcrumb-item"><a href="{{ route('lab.catalog.index') }}">Test Catalog</a></li>
    <li class="breadcrumb-item active">{{ $labTest->code }}</li>
@endsection

@section('content')
<div class="row g-4">
    {{-- Left: Summary + Technical Configuration --}}
    <div class="col-lg-5">
        {{-- Read-only Service Price & Core Info --}}
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-tags me-2 text-primary"></i>Catalog Identity &amp; Pricing</span>
                <span class="badge bg-light text-dark border font-monospace">{{ $labTest->code }}</span>
            </div>
            <div class="card-body">
                <dl class="row small mb-0">
                    <dt class="col-5 text-muted">Test Name</dt><dd class="col-7 fw-semibold">{{ $labTest->name }}</dd>
                    <dt class="col-5 text-muted">Category</dt><dd class="col-7">{{ $labTest->category?->name ?? 'General' }}</dd>
                    <dt class="col-5 text-muted">Approved Price</dt>
                    <dd class="col-7">
                        <span class="font-monospace fw-bold text-success fs-6">₱{{ number_format((float) $labTest->price, 2) }}</span>
                        <span class="badge bg-light text-muted border ms-1"><i class="bi bi-lock-fill me-1"></i>Read-Only</span>
                    </dd>
                    <dt class="col-5 text-muted">Legacy Normal Range</dt><dd class="col-7">{{ $labTest->normal_range ?: '—' }}</dd>
                    <dt class="col-5 text-muted">Expected TAT</dt><dd class="col-7">{{ $labTest->turnaround_display }}</dd>
                </dl>
                <div class="small text-muted mt-2 pt-2 border-top">
                    <i class="bi bi-info-circle me-1"></i>Service prices are managed centrally under DTCS Pricing Administration. Historical prices on authorized requests are preserved independently.
                </div>
            </div>
        </div>

        {{-- Technical Configuration Form (NO price input) --}}
        @php
            $currentSpecimenType = old('specimen_type', $labTest->specimen_type);
            $isCustomSpecType = $currentSpecimenType && $currentSpecimenType !== '__custom__' && ! in_array($currentSpecimenType, $specimenTypeOptions, true);
            $currentContainer = old('required_container', $labTest->required_container);
            $isCustomContainer = $currentContainer && $currentContainer !== '__custom__' && ! in_array($currentContainer, $containerOptions, true);
            $isCompleteSpecimen = $labTest->hasCompleteSpecimenConfig();
            $requiresSpecimenFields = $labTest->is_active && ! $labTest->is_panel && ($labTest->availability_status ?? 'Available') !== \App\Models\LabTest::AVAILABILITY_UNAVAILABLE;
        @endphp
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-sliders me-2 text-primary"></i>Technical Specification</span>
                @if($isCompleteSpecimen)
                    <span class="badge bg-success-subtle text-success border">Specimen Configured</span>
                @else
                    <span class="badge bg-danger-subtle text-danger border">Incomplete Specimen Config</span>
                @endif
            </div>
            <form method="POST" action="{{ route('lab.catalog.update-technical', $labTest) }}" class="card-body">
                @csrf @method('PATCH')

                @if(! $isCompleteSpecimen && $labTest->is_active && ! $labTest->is_panel)
                    <div class="alert alert-warning py-2 px-3 small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Incomplete Specimen Configuration:</strong> Missing {{ implode(' and ', $labTest->getMissingSpecimenFields()) }}. Doctors cannot submit laboratory requests for this test until configured (or set to Temporarily Unavailable).
                    </div>
                @endif

                <div class="mb-2">
                    <label for="specimenTypeSelect" class="form-label small fw-semibold">
                        Specimen Type @if($requiresSpecimenFields)<span class="text-danger">*</span>@endif
                    </label>
                    <select id="specimenTypeSelect"
                            name="specimen_type"
                            class="form-select form-select-sm @error('specimen_type') is-invalid @enderror"
                            {{ $canManageTechnical ? '' : 'disabled' }}>
                        <option value="">-- Select Specimen Type --</option>
                        @foreach($specimenTypeOptions as $opt)
                            <option value="{{ $opt }}" {{ ($currentSpecimenType === $opt) ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                        <option value="__custom__" {{ ($currentSpecimenType === '__custom__' || $isCustomSpecType) ? 'selected' : '' }}>Other / Custom Specimen Type…</option>
                    </select>
                    <input type="text"
                           id="specimenTypeCustomInput"
                           name="specimen_type_custom"
                           class="form-control form-control-sm mt-1 {{ ($currentSpecimenType === '__custom__' || $isCustomSpecType) ? '' : 'd-none' }}"
                           value="{{ old('specimen_type_custom', $isCustomSpecType ? $currentSpecimenType : '') }}"
                           placeholder="Enter approved specimen type (avoid duplicates)"
                           {{ $canManageTechnical ? '' : 'disabled' }}>
                    @error('specimen_type')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-2">
                    <label for="requiredContainerSelect" class="form-label small fw-semibold">
                        Collection Container @if($requiresSpecimenFields)<span class="text-danger">*</span>@endif
                    </label>
                    <select id="requiredContainerSelect"
                            name="required_container"
                            class="form-select form-select-sm @error('required_container') is-invalid @enderror"
                            {{ $canManageTechnical ? '' : 'disabled' }}>
                        <option value="">-- Select Collection Container --</option>
                        @foreach($containerOptions as $opt)
                            <option value="{{ $opt }}" {{ ($currentContainer === $opt) ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                        <option value="__custom__" {{ ($currentContainer === '__custom__' || $isCustomContainer) ? 'selected' : '' }}>Other / Custom Container…</option>
                    </select>
                    <input type="text"
                           id="requiredContainerCustomInput"
                           name="required_container_custom"
                           class="form-control form-control-sm mt-1 {{ ($currentContainer === '__custom__' || $isCustomContainer) ? '' : 'd-none' }}"
                           value="{{ old('required_container_custom', $isCustomContainer ? $currentContainer : '') }}"
                           placeholder="Enter approved collection container / tube"
                           {{ $canManageTechnical ? '' : 'disabled' }}>
                    @error('required_container')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Min Specimen Volume</label>
                        <input type="text" name="min_specimen_volume" class="form-control form-control-sm" value="{{ old('min_specimen_volume', $labTest->min_specimen_volume) }}" placeholder="e.g. 3 mL, 10 mL" {{ $canManageTechnical ? '' : 'disabled' }}>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Result Type</label>
                        @php $currentResultType = old('result_type', $labTest->result_type ?? 'Numeric'); @endphp
                        <select id="resultTypeSelect" name="result_type" class="form-select form-select-sm" {{ $canManageTechnical ? '' : 'disabled' }}>
                            @foreach(\App\Models\LabTest::RESULT_TYPES as $rt)
                                <option value="{{ $rt }}" {{ $currentResultType === $rt ? 'selected' : '' }}>{{ $rt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-2 {{ $currentResultType === 'Qualitative' ? '' : 'd-none' }}" id="qualitativeOptionsWrap">
                    <label for="qualitativeOptionsInput" class="form-label small fw-semibold">
                        Approved Qualitative Values <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                           id="qualitativeOptionsInput"
                           name="qualitative_options_text"
                           class="form-control form-control-sm @error('qualitative_options_text') is-invalid @enderror"
                           value="{{ old('qualitative_options_text', implode(', ', $labTest->getApprovedQualitativeValues())) }}"
                           placeholder="e.g. Positive, Negative or Reactive, Non-reactive"
                           {{ $canManageTechnical ? '' : 'disabled' }}>
                    <div class="form-text small">Comma-separated list of approved values allowed during result encoding. No numeric unit is appended.</div>
                    @error('qualitative_options_text')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Specimen Handling Instructions</label>
                    <input type="text" name="handling_instructions" class="form-control form-control-sm" value="{{ old('handling_instructions', $labTest->handling_instructions) }}" placeholder="e.g. Room temp, Keep on ice, Protect from light" {{ $canManageTechnical ? '' : 'disabled' }}>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Collection Instructions</label>
                    <textarea name="collection_instructions" rows="2" class="form-control form-control-sm" placeholder="Patient prep or collection protocol..." {{ $canManageTechnical ? '' : 'disabled' }}>{{ old('collection_instructions', $labTest->collection_instructions) }}</textarea>
                </div>
                <div class="row g-2 mb-2 small">
                    <div class="col-6">
                        <input type="hidden" name="fasting_required" value="0">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="fasting_required" value="1" id="chkFasting" {{ old('fasting_required', $labTest->fasting_required) ? 'checked' : '' }} {{ $canManageTechnical ? '' : 'disabled' }}>
                            <label class="form-check-label" for="chkFasting">Fasting Required</label>
                        </div>
                    </div>
                    <div class="col-6">
                        <input type="hidden" name="allow_specimen_sharing" value="0">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="allow_specimen_sharing" value="1" id="chkSharing" {{ old('allow_specimen_sharing', $labTest->allow_specimen_sharing ?? true) ? 'checked' : '' }} {{ $canManageTechnical ? '' : 'disabled' }}>
                            <label class="form-check-label" for="chkSharing">Allow Specimen Sharing</label>
                        </div>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Testing Unit</label>
                        <input type="text" name="unit" class="form-control form-control-sm" value="{{ old('unit', $labTest->unit) }}" placeholder="e.g. mmol/L, mg/dL" {{ $canManageTechnical ? '' : 'disabled' }}>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Expected TAT (Minutes)</label>
                        <input type="number" name="expected_turnaround_minutes" class="form-control form-control-sm" value="{{ old('expected_turnaround_minutes', $labTest->expected_turnaround_minutes) }}" min="5" max="43200" {{ $canManageTechnical ? '' : 'disabled' }}>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Method / Analyzer</label>
                        <input type="text" name="method" class="form-control form-control-sm" value="{{ old('method', $labTest->method) }}" placeholder="e.g. Enzymatic Hexokinase" {{ $canManageTechnical ? '' : 'disabled' }}>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Test Availability</label>
                        <select name="availability_status" class="form-select form-select-sm" {{ $canManageTechnical ? '' : 'disabled' }}>
                            @foreach($availabilityStatuses as $st)
                                <option value="{{ $st }}" {{ old('availability_status', $labTest->availability_status ?? 'Available') === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @if($canManageTechnical)
                    <button type="submit" class="btn btn-sm btn-primary">Save Technical Config</button>
                @endif
            </form>
        </div>

        {{-- Approved Critical Value Thresholds --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-danger"><i class="bi bi-exclamation-octagon me-2"></i>Approved Critical Thresholds</span>
                @if($labTest->thresholdsApprovedBy)
                    <span class="badge bg-success-subtle text-success border">Approved</span>
                @endif
            </div>
            <form method="POST" action="{{ route('lab.catalog.critical-thresholds.update', $labTest) }}" class="card-body">
                @csrf @method('PATCH')
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Critical Low (≤)</label>
                        <input type="number" step="0.0001" name="critical_low" class="form-control form-control-sm" value="{{ old('critical_low', $labTest->critical_low) }}" placeholder="Optional" {{ $canApproveRanges ? '' : 'disabled' }}>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Critical High (≥)</label>
                        <input type="number" step="0.0001" name="critical_high" class="form-control form-control-sm" value="{{ old('critical_high', $labTest->critical_high) }}" placeholder="Optional" {{ $canApproveRanges ? '' : 'disabled' }}>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Approval / Policy Reference</label>
                    <input type="text" name="critical_threshold_notes" class="form-control form-control-sm" value="{{ old('critical_threshold_notes', $labTest->critical_threshold_notes) }}" placeholder="e.g. Hospital Lab Policy 2026-CL-04" {{ $canApproveRanges ? '' : 'disabled' }}>
                </div>
                @if($labTest->thresholdsApprovedBy)
                    <div class="small text-muted mb-2">
                        Approved by <strong>{{ $labTest->thresholdsApprovedBy->name }}</strong> on {{ $labTest->critical_thresholds_approved_at?->format('M d, Y H:i') }}
                    </div>
                @endif
                @if($canApproveRanges)
                    <button type="submit" class="btn btn-sm btn-danger">Approve Critical Thresholds</button>
                @else
                    <div class="small text-muted">Requires laboratory verification/range approval authority.</div>
                @endif
            </form>
        </div>
    </div>

    {{-- Right: Versioned Reference Ranges --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-rulers me-2 text-primary"></i>Reference Ranges &amp; Version History</span>
                <a href="{{ route('lab.catalog.index') }}" class="btn btn-sm btn-outline-secondary py-0">Back to Catalog</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Population (Age / Sex)</th>
                                <th>Reference Range</th>
                                <th>Method / Analyzer</th>
                                <th>Effective / Ver.</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($labTest->referenceRanges as $rr)
                                <tr class="{{ $rr->is_active ? '' : 'table-light text-muted' }}">
                                    <td>
                                        <div class="fw-semibold">{{ $rr->age_group }} · {{ $rr->sex }}</div>
                                        @if($rr->population_label)
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $rr->population_label }}</div>
                                        @endif
                                    </td>
                                    <td class="fw-semibold font-monospace">{{ $rr->range_text }} {{ $rr->unit }}</td>
                                    <td>{{ $rr->method_or_analyzer ?: '—' }}</td>
                                    <td>
                                        <div>v{{ $rr->version }} · {{ $rr->effective_date?->format('M d, Y') }}</div>
                                        @if($rr->approvedBy)
                                            <div class="text-muted" style="font-size: 0.7rem;">By {{ $rr->approvedBy->name }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $rr->is_active ? 'success' : 'secondary' }}">
                                            {{ $rr->is_active ? 'Active' : 'Superseded' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        No versioned reference ranges configured yet. Add an approved population-specific reference range below.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($canApproveRanges)
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 fw-bold">
                    <i class="bi bi-plus-circle me-2 text-success"></i>Add / Version Approved Reference Range
                </div>
                <form method="POST" action="{{ route('lab.catalog.reference-ranges.store', $labTest) }}" class="card-body">
                    @csrf
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Age Group <span class="text-danger">*</span></label>
                            <select name="age_group" class="form-select form-select-sm" required>
                                @foreach($ageGroups as $ag)
                                    <option value="{{ $ag }}">{{ $ag }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Sex / Population <span class="text-danger">*</span></label>
                            <select name="sex" class="form-select form-select-sm" required>
                                @foreach($sexOptions as $sx)
                                    <option value="{{ $sx }}">{{ $sx }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Reference Range Display <span class="text-danger">*</span></label>
                            <input type="text" name="range_text" class="form-control form-control-sm" required placeholder="e.g. 4.5 - 11.0 or Negative">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Numeric Low</label>
                            <input type="number" step="0.0001" name="range_low" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Numeric High</label>
                            <input type="number" step="0.0001" name="range_high" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Measurement Unit</label>
                            <input type="text" name="unit" class="form-control form-control-sm" value="{{ $labTest->unit }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Method / Analyzer</label>
                            <input type="text" name="method_or_analyzer" class="form-control form-control-sm" value="{{ $labTest->method }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Effective Date <span class="text-danger">*</span></label>
                            <input type="date" name="effective_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Population Label (Optional)</label>
                            <input type="text" name="population_label" class="form-control form-control-sm" placeholder="e.g. Fasting, Pregnant 3rd Trimester">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Approval Notes</label>
                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Clinical guideline / validation memo">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success mt-2">
                        <i class="bi bi-check2-circle me-1"></i>Approve &amp; Publish Version
                    </button>
                </form>
            </div>
        @endif

        @if($labTest->is_panel)
            <div class="card border-0 shadow-sm mt-3">
                <div class="card-header bg-white py-3 fw-bold">
                    <i class="bi bi-diagram-3 me-2 text-info"></i>Panel Component Specimen Requirements ({{ $labTest->panelComponents->count() }})
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Component Test</th>
                                    <th>Specimen Type</th>
                                    <th>Collection Container</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($labTest->panelComponents as $comp)
                                    <tr>
                                        <td>
                                            <span class="fw-semibold">{{ $comp->name }}</span>
                                            <span class="font-monospace text-muted">({{ $comp->code }})</span>
                                        </td>
                                        <td>
                                            @if($comp->hasValidSpecimenType())
                                                {{ $comp->specimen_type }}
                                            @else
                                                <span class="badge bg-danger-subtle text-danger border">Missing</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($comp->hasValidRequiredContainer())
                                                {{ $comp->required_container }}
                                            @else
                                                <span class="badge bg-danger-subtle text-danger border">Missing</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('lab.catalog.show', $comp) }}" class="btn btn-xs btn-outline-primary py-0 px-2">Configure</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-3 text-danger">No component tests linked to this panel.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function bindCustomToggle(selectId, inputId) {
        const sel = document.getElementById(selectId);
        const inp = document.getElementById(inputId);
        if (!sel || !inp) return;
        const sync = () => {
            const isCustom = sel.value === '__custom__';
            inp.classList.toggle('d-none', !isCustom);
            if (isCustom) inp.focus();
        };
        sel.addEventListener('change', sync);
    }
    bindCustomToggle('specimenTypeSelect', 'specimenTypeCustomInput');
    bindCustomToggle('requiredContainerSelect', 'requiredContainerCustomInput');

    const rtSel = document.getElementById('resultTypeSelect');
    const qualWrap = document.getElementById('qualitativeOptionsWrap');
    if (rtSel && qualWrap) {
        rtSel.addEventListener('change', () => {
            qualWrap.classList.toggle('d-none', rtSel.value !== 'Qualitative');
        });
    }
});
</script>
@endpush
@endsection
