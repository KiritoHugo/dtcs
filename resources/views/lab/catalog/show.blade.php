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
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3 fw-bold">
                <i class="bi bi-sliders me-2 text-primary"></i>Technical Specification
            </div>
            <form method="POST" action="{{ route('lab.catalog.update-technical', $labTest) }}" class="card-body">
                @csrf @method('PATCH')
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Specimen Type</label>
                    <input type="text" name="specimen_type" class="form-control form-control-sm" value="{{ old('specimen_type', $labTest->specimen_type) }}" placeholder="e.g. Whole Blood (EDTA), Serum, Urine" {{ $canManageTechnical ? '' : 'disabled' }}>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Required Container</label>
                    <input type="text" name="required_container" class="form-control form-control-sm" value="{{ old('required_container', $labTest->required_container) }}" placeholder="e.g. Lavender-top EDTA Tube" {{ $canManageTechnical ? '' : 'disabled' }}>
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
    </div>
</div>
@endsection
