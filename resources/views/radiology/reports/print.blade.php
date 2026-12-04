@extends('layouts.print')

@section('title', 'Radiology Report — ' . ($radiologyReport->report_no ?? ('RPT-' . $radiologyReport->id)))
@section('department', 'Department of Radiology & Diagnostic Imaging')
@section('document-title', 'RADIOLOGY DIAGNOSTIC REPORT')
@section('document-no', $radiologyReport->report_no ?? ('RPT-' . $radiologyReport->id))

@section('content')
@php
    $radReq = $radiologyReport->radiologyRequest;
    $patient = $radReq?->patient;
    $clinicalRecs = $radiologyReport->clinicalRecommendations();
@endphp

<!-- Patient & Examination Identification Section -->
<div class="patient-info-box">
    <div class="row g-2">
        <div class="col-4">
            <div class="info-label">Patient Name</div>
            <div class="info-value">{{ $patient?->full_name ?? 'N/A' }}</div>
        </div>
        <div class="col-4">
            <div class="info-label">Patient ID / No</div>
            <div class="info-value">{{ $patient?->patient_no ?? 'N/A' }}</div>
        </div>
        <div class="col-4">
            <div class="info-label">Age / Gender</div>
            <div class="info-value">{{ $patient?->age ?? 'N/A' }} yrs / {{ ucfirst($patient?->gender ?? 'N/A') }}</div>
        </div>
        <div class="col-4 mt-2">
            <div class="info-label">Request No</div>
            <div class="info-value font-monospace">{{ $radReq?->request_no ?? 'N/A' }}</div>
        </div>
        <div class="col-4 mt-2">
            <div class="info-label">Examination / Modality</div>
            <div class="info-value text-primary">
                {{ $radReq?->procedure_name ?? trim(($radReq?->modality ?? '') . ' — ' . ($radReq?->body_part ?? ''), ' —') }}
            </div>
        </div>
        <div class="col-4 mt-2">
            <div class="info-label">Referring Physician</div>
            <div class="info-value">{{ $radReq?->doctor?->name ?? 'N/A' }}</div>
        </div>
        <div class="col-4 mt-2">
            <div class="info-label">Requested Date</div>
            <div class="info-value">{{ $radReq?->requested_at?->format('M d, Y h:i A') ?? 'N/A' }}</div>
        </div>
        <div class="col-4 mt-2">
            <div class="info-label">Examination Completed</div>
            <div class="info-value">{{ $radReq?->completed_at?->format('M d, Y h:i A') ?? 'Pending' }}</div>
        </div>
        <div class="col-4 mt-2">
            <div class="info-label">Report Date</div>
            <div class="info-value">{{ $radiologyReport->created_at?->format('M d, Y h:i A') ?? 'N/A' }}</div>
        </div>
    </div>
</div>

@if($radReq?->clinical_information)
<!-- Clinical Indication Section -->
<div class="mb-3">
    <h6 class="fw-bold mb-2 text-uppercase text-secondary" style="font-size: 11px; letter-spacing: 0.04em;">Clinical Indication</h6>
    <div class="p-3 border rounded bg-white" style="font-size: 13px; line-height: 1.5; white-space: pre-wrap;">{{ $radReq->clinical_information }}</div>
</div>
@endif

@if($radiologyReport->technique)
<!-- Imaging Technique Section -->
<div class="mb-3">
    <h6 class="fw-bold mb-2 text-uppercase text-secondary" style="font-size: 11px; letter-spacing: 0.04em;">Technique</h6>
    <div class="p-3 border rounded bg-white" style="font-size: 13px; line-height: 1.5; white-space: pre-wrap;">{{ $radiologyReport->technique }}</div>
</div>
@endif

<!-- Clinical Findings Section -->
<div class="mb-3">
    <h6 class="fw-bold mb-2 text-uppercase text-secondary" style="font-size: 11px; letter-spacing: 0.04em;">Clinical Findings &amp; Observations</h6>
    <div class="p-3 border rounded bg-white" style="font-size: 13px; line-height: 1.6; white-space: pre-wrap;">{{ $radiologyReport->findings ?? 'No detailed findings recorded.' }}</div>
</div>

<!-- Diagnostic Impression Section -->
<div class="mb-3">
    <h6 class="fw-bold mb-2 text-uppercase text-primary" style="font-size: 11px; letter-spacing: 0.04em;">Diagnostic Impression</h6>
    <div class="p-3 border border-primary-subtle rounded bg-light" style="font-size: 13.5px; font-weight: 600; line-height: 1.5; color: #0f172a; white-space: pre-wrap;">{{ $radiologyReport->impression ?? 'No diagnostic impression recorded.' }}</div>
</div>

@if($clinicalRecs)
<!-- Recommendations Section -->
<div class="mb-4">
    <h6 class="fw-bold mb-2 text-uppercase text-secondary" style="font-size: 11px; letter-spacing: 0.04em;">Recommendations</h6>
    <div class="p-3 border rounded bg-white" style="font-size: 13px; line-height: 1.5; white-space: pre-wrap;">{{ $clinicalRecs }}</div>
</div>
@endif

<!-- Status, Approval & Release Metadata -->
<div class="row border-top pt-3 text-muted small">
    <div class="col-6">
        <div><strong>Report Status:</strong> {{ $radiologyReport->status }}</div>
        <div>
            <strong>Approved:</strong>
            @if($radiologyReport->approved_at)
                {{ $radiologyReport->approvedBy?->name ?? 'Radiology Department' }} ({{ $radiologyReport->approved_at->format('M d, Y h:i A') }})
            @else
                Pending Approval
            @endif
        </div>
        <div>
            <strong>Released:</strong>
            @if($radiologyReport->released_at)
                {{ $radiologyReport->releasedBy?->name ?? 'Radiology Department' }} ({{ $radiologyReport->released_at->format('M d, Y h:i A') }})
            @else
                Not Yet Released
            @endif
        </div>
    </div>
    <div class="col-6 text-end">
        <div><strong>Report Author:</strong> {{ $radiologyReport->radiologist?->name ?? 'Radiology Department' }}</div>
        <div><strong>License No:</strong> PRC-RAD-{{ substr(md5((string) ($radiologyReport->radiologist_id ?? 1)), 0, 6) }}</div>
    </div>
</div>

<!-- Medical Signatures -->
<div class="row pt-5 text-center">
    <div class="col-6">
        <div class="signature-line">
            {{ $radReq?->completedBy?->name ?? $radiologyReport->radiologist?->name ?? 'Radiology Department' }}
        </div>
        <div class="text-muted small" style="font-size: 10px;">Image Acquisition &amp; Verification</div>
    </div>
    <div class="col-6">
        <div class="signature-line">
            {{ $radiologyReport->approvedBy?->name ?? $radiologyReport->radiologist?->name ?? 'Radiology Department' }}
        </div>
        <div class="text-muted small" style="font-size: 10px;">Diagnostic Interpretation &amp; Approval</div>
    </div>
</div>
@endsection
