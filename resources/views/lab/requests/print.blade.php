@extends('layouts.print')

@section('title', 'Laboratory Result Report — ' . $labRequest->request_no)
@section('department', 'Department of Pathology & Laboratory Medicine')
@section('document-title', 'LABORATORY RESULT REPORT')
@section('document-no', $labRequest->request_no)

@section('content')
@php
    $isDoctorOnly = auth()->user()?->hasRole('doctor') && ! auth()->user()?->hasAnyRole(['med-tech', 'admin', 'super_admin']);
    $patient      = $labRequest->patient;
    $doctor       = $labRequest->doctor;
    $ageVal       = $patient?->date_of_birth ? $patient->date_of_birth->age . ' yrs' : null;
    $sexVal       = $patient?->gender ? ucfirst(strtolower(trim((string) $patient->gender))) : null;
    $ageSexLabel  = implode(' / ', array_filter([$ageVal, $sexVal]));

    $primarySpecimen = $labRequest->specimens->first();
    $visibleResults  = $labRequest->items
        ->map(fn ($it) => $it->result)
        ->filter(fn ($res) => $res && (! $isDoctorOnly || $res->status === 'Released'))
        ->values();

    $performedResult = $visibleResults->first(fn ($r) => $r->technologist !== null) ?? $visibleResults->first();
    $validatedResult = $visibleResults->first(fn ($r) => $r->validatedBy !== null);
    $releasedResult  = $visibleResults->first(fn ($r) => $r->releasedBy !== null);
@endphp

<!-- Patient & Specimen Identification Section -->
<div class="patient-info-box">
    <div class="row g-2">
        <div class="col-4">
            <div class="info-label">Patient Name</div>
            <div class="info-value">{{ $patient?->full_name ?: 'Not recorded' }}</div>
        </div>
        <div class="col-4">
            <div class="info-label">Patient ID</div>
            <div class="info-value font-monospace">{{ $patient?->patient_no ?: 'Not recorded' }}</div>
        </div>
        <div class="col-4">
            <div class="info-label">Age / Sex</div>
            <div class="info-value">{{ $ageSexLabel ?: 'Not recorded' }}</div>
        </div>
        <div class="col-4 mt-2">
            <div class="info-label">Requesting Physician</div>
            <div class="info-value">{{ $doctor ? 'Dr. ' . $doctor->name : 'Not recorded' }}</div>
        </div>
        <div class="col-4 mt-2">
            <div class="info-label">Specimen ID</div>
            <div class="info-value font-monospace">{{ $primarySpecimen?->specimen_no ?: 'Not recorded' }}</div>
        </div>
        <div class="col-4 mt-2">
            <div class="info-label">Specimen Type</div>
            <div class="info-value">
                {{ ($primarySpecimen && $primarySpecimen->display_specimen_type !== 'Not specified') ? $primarySpecimen->display_specimen_type : 'Not recorded' }}
            </div>
        </div>
        @if($patient?->patient_type)
            <div class="col-4 mt-2">
                <div class="info-label">Patient Type</div>
                <div class="info-value">{{ $patient->patient_type }}</div>
            </div>
        @endif
        <div class="col-4 mt-2">
            <div class="info-label">Collection Date / Time</div>
            <div class="info-value">{{ $primarySpecimen?->collected_at?->format('M d, Y H:i') ?? 'Not recorded' }}</div>
        </div>
        <div class="col-4 mt-2">
            <div class="info-label">Received Date / Time</div>
            <div class="info-value">{{ $primarySpecimen?->received_at?->format('M d, Y H:i') ?? 'Not recorded' }}</div>
        </div>
    </div>
</div>

<!-- Laboratory Results Table -->
<h6 class="fw-bold mb-2 text-uppercase text-secondary" style="font-size: 11px; letter-spacing: 0.05em;">Laboratory Results</h6>
<table class="table-clinical">
    <thead>
        <tr>
            <th style="width: 34%;">Test Description</th>
            <th style="width: 18%;">Result</th>
            <th style="width: 14%;">Unit</th>
            <th style="width: 20%;">Reference Range</th>
            <th style="width: 14%;">Flag</th>
        </tr>
    </thead>
    <tbody>
        @forelse($labRequest->items->unique('id') as $item)
            @php
                $canViewResult = $item->result && (! $isDoctorOnly || $item->result->status === 'Released');
                if ($canViewResult) {
                    $item->result->setRelation('requestItem', $item);
                }
                $p = $canViewResult ? $item->result->presentation() : null;
                $rangeText = $p['reference_range'] ?? ($item->labTest?->normal_range ?: '—');
                if (! $p && $rangeText !== '—' && $item->labTest?->isQuantitativeResult() && $item->labTest?->getCatalogUnit() && stripos($rangeText, $item->labTest->getCatalogUnit()) === false) {
                    $rangeText .= ' ' . $item->labTest->getCatalogUnit();
                }
            @endphp
            <tr>
                <td>
                    <div class="fw-bold">{{ $item->labTest?->name ?? 'Unknown Test' }}</div>
                    <div class="text-muted" style="font-size: 10.5px;">
                        {{ $item->labTest?->category?->name ?? 'General' }}
                        @if($item->labTest?->code)
                            ({{ $item->labTest->code }})
                        @endif
                    </div>
                </td>
                <td class="fw-bold" style="font-size: 13.5px;">
                    {{ $canViewResult ? ($p['value'] ?? 'Not recorded') : 'Pending' }}
                </td>
                <td>
                    {{ $canViewResult ? $p['unit_display'] : ($item->labTest?->isQuantitativeResult() ? ($item->labTest->getCatalogUnit() ?? '—') : '—') }}
                </td>
                <td>{{ $rangeText }}</td>
                <td>
                    @if($canViewResult && $p['flag'])
                        <strong>{{ $p['flag'] }}</strong>
                    @elseif(! $canViewResult)
                        <span class="text-muted">{{ $item->result ? 'Pending Release' : $item->display_status }}</span>
                    @else
                        —
                    @endif
                </td>
            </tr>
            @if($canViewResult && $item->result?->remarks)
                <tr style="background: #fafafa;">
                    <td colspan="5" class="text-muted small"><strong>Remarks:</strong> {{ $item->result->remarks }}</td>
                </tr>
            @endif
        @empty
            <tr>
                <td colspan="5" class="text-center text-muted">No laboratory tests recorded for this request.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<!-- Validation & Release Sign-Off (Actual Stored Attribution Only) -->
<div class="row pt-3 text-center">
    <div class="col-4">
        <div class="signature-line">
            {{ $performedResult?->technologist?->name ?? 'Not recorded' }}
        </div>
        <div class="text-muted small" style="font-size: 10px;">
            Performed By
            @if($performedResult?->created_at)
                <br>{{ $performedResult->created_at->format('M d, Y H:i') }}
            @endif
        </div>
    </div>
    <div class="col-4">
        <div class="signature-line">
            {{ $validatedResult?->validatedBy?->name ?? 'Pending validation' }}
        </div>
        <div class="text-muted small" style="font-size: 10px;">
            Validated By
            @if($validatedResult?->validated_at)
                <br>{{ $validatedResult->validated_at->format('M d, Y H:i') }}
            @endif
        </div>
    </div>
    <div class="col-4">
        <div class="signature-line">
            {{ $releasedResult?->releasedBy?->name ?? 'Pending release' }}
        </div>
        <div class="text-muted small" style="font-size: 10px;">
            Released By
            @if($releasedResult?->released_at)
                <br>{{ $releasedResult->released_at->format('M d, Y H:i') }}
            @endif
        </div>
    </div>
</div>
@endsection
