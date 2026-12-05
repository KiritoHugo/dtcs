@extends('layouts.app')
@section('title', 'Diagnostic Report Details')
@section('page-title', 'Diagnostic Report Details')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('radiology.reports.index') }}">Reports</a></li>
    <li class="breadcrumb-item active">Report Details</li>
@endsection
@section('content')
<div class="row g-3">
    {{-- Left Column — Info & Stats --}}
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <span><i class="bi bi-info-circle me-2"></i>Report Context</span>
                @include('partials._secure_export_actions', [
                    'resourceType' => 'radiology_report',
                    'resourceId'   => $radiologyReport->id,
                    'label'        => 'Radiology Report — ' . ($radiologyReport->radiologyRequest?->request_no ?? ('Report #' . $radiologyReport->id)),
                    'printLabel'   => 'Print Diagnostic Report',
                    'menuLabel'    => 'Radiology Report Actions',
                ])
            </div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted">Status</dt>
                    <dd class="col-7"><span class="badge bg-{{ $radiologyReport->statusBadge }}">{{ $radiologyReport->status }}</span></dd>
                    
                    @if($radiologyReport->radiologyRequest)
                        <dt class="col-5 text-muted">Request No</dt>
                        <dd class="col-7">
                            <a href="{{ route('radiology.requests.show', $radiologyReport->radiologyRequest) }}" class="fw-bold">
                                {{ $radiologyReport->radiologyRequest->request_no }}
                            </a>
                        </dd>
                        <dt class="col-5 text-muted">Patient</dt>
                        <dd class="col-7">
                            {{ $radiologyReport->radiologyRequest->patient?->last_name ?? '' }}, {{ $radiologyReport->radiologyRequest->patient?->first_name ?? '' }}<br>
                            <small class="text-muted">({{ $radiologyReport->radiologyRequest->patient?->patient_no ?? 'N/A' }})</small>
                        </dd>
                        <dt class="col-5 text-muted">Modality</dt>
                        <dd class="col-7 fw-semibold text-secondary">{{ $radiologyReport->radiologyRequest->modality }}</dd>
                        <dt class="col-5 text-muted">Region</dt>
                        <dd class="col-7">{{ $radiologyReport->radiologyRequest->body_part }}</dd>
                        <dt class="col-5 text-muted">Referring Doctor</dt>
                        <dd class="col-7">{{ $radiologyReport->radiologyRequest->doctor?->name ?? 'N/A' }}</dd>
                    @endif
                    
                    <dt class="col-5 text-muted">Report Author</dt>
                    <dd class="col-7">{{ $radiologyReport->radiologist?->name ?? 'Unassigned' }}</dd>
                    
                    <dt class="col-5 text-muted">Created Date</dt>
                    <dd class="col-7">{{ $radiologyReport->created_at->format('M d, Y H:i') }}</dd>
                    
                    @if($radiologyReport->approved_at)
                        <dt class="col-5 text-muted">Approved By</dt>
                        <dd class="col-7">
                            {{ $radiologyReport->approvedBy->name ?? 'System' }}<br>
                            <small class="text-muted">{{ $radiologyReport->approved_at->format('M d, H:i') }}</small>
                        </dd>
                    @endif
                    
                    @if($radiologyReport->released_at)
                        <dt class="col-5 text-muted">Released By</dt>
                        <dd class="col-7">
                            {{ $radiologyReport->releasedBy->name ?? 'System' }}<br>
                            <small class="text-muted">{{ $radiologyReport->released_at->format('M d, H:i') }}</small>
                        </dd>
                    @endif
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-light"><i class="bi bi-gear me-2"></i>Actions</div>
            <div class="card-body d-flex flex-column gap-2">
                @if($radiologyReport->status === 'Draft')
                    @can('approve', $radiologyReport)
                        <form method="POST" action="{{ route('radiology.reports.approve', $radiologyReport) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-success w-100"><i class="bi bi-check2-square me-2"></i>Approve Report</button>
                        </form>
                    @endcan
                    @can('returnForCorrection', $radiologyReport)
                        <button type="button" class="btn btn-outline-warning w-100" data-bs-toggle="modal" data-bs-target="#returnReportModal"><i class="bi bi-arrow-return-left me-2"></i>Return for Correction</button>
                    @endcan
                @endif

                @if($radiologyReport->status === 'Approved')
                    @can('release', $radiologyReport)
                        <form method="POST" action="{{ route('radiology.reports.release', $radiologyReport) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-send-check me-2"></i>Release Report</button>
                        </form>
                    @endcan
                @endif

                @can('update', $radiologyReport)
                    <a href="{{ route('radiology.reports.edit', $radiologyReport) }}" class="btn btn-outline-primary w-100"><i class="bi bi-pencil me-2"></i>Edit Report Findings</a>
                @endcan

                @can('delete', $radiologyReport)
                    <form method="POST" action="{{ route('radiology.reports.destroy', $radiologyReport) }}" onsubmit="return confirm('Are you sure you want to delete this draft report?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger w-100"><i class="bi bi-trash me-2"></i>Delete Report</button>
                    </form>
                @endcan

                <a href="{{ route('radiology.reports.index') }}" class="btn btn-outline-secondary w-100"><i class="bi bi-chevron-left me-2"></i>Back to Reports</a>
            </div>
        </div>
    </div>

    {{-- Right Column — Report Content --}}
    <div class="col-lg-8">
        {{-- Scan Images summary helper --}}
        @if($radiologyReport->radiologyRequest && $radiologyReport->radiologyRequest->images->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header bg-light small py-2"><i class="bi bi-image me-2"></i>Uploaded Imaging Scan File(s) Reference</div>
                <div class="card-body py-2 px-3 small">
                    <ul class="list-unstyled mb-0 d-flex flex-wrap gap-3">
                        @foreach($radiologyReport->radiologyRequest->images as $img)
                            <li>
                                <i class="bi bi-file-earmark-image text-primary me-1"></i>
                                <a href="{{ route('radiology.images.view', $img) }}" target="_blank" class="fw-semibold text-break">{{ $img->file_name }}</a>
                                <span class="text-muted">({{ strtoupper($img->file_type) }})</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
        {{-- Clinical Indication & Technique --}}
        @if($radiologyReport->radiologyRequest?->clinical_information || $radiologyReport->technique)
            <div class="card mb-3">
                <div class="card-body">
                    @if($radiologyReport->radiologyRequest?->clinical_information)
                        <div class="{{ $radiologyReport->technique ? 'mb-3' : '' }}">
                            <h6 class="fw-bold text-secondary mb-1"><i class="bi bi-clipboard2-pulse me-2"></i>Clinical Indication</h6>
                            <div class="p-2 bg-light rounded text-dark small text-break" style="white-space: pre-line;">{{ $radiologyReport->radiologyRequest->clinical_information }}</div>
                        </div>
                    @endif
                    @if($radiologyReport->technique)
                        <div>
                            <h6 class="fw-bold text-secondary mb-1"><i class="bi bi-sliders me-2"></i>Imaging Technique</h6>
                            <div class="p-2 bg-light rounded text-dark small text-break" style="white-space: pre-line;">{{ $radiologyReport->technique }}</div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Findings card --}}
        <div class="card mb-3 border-start border-primary border-4">
            <div class="card-body">
                <h5 class="card-title fw-bold text-dark mb-3"><i class="bi bi-eye text-primary me-2"></i>Findings</h5>
                <div class="p-3 bg-light rounded text-dark fs-6 text-break" style="white-space: pre-line; line-height: 1.6;">
                    {{ $radiologyReport->findings }}
                </div>
            </div>
        </div>

        {{-- Impression card --}}
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title fw-bold text-dark mb-3"><i class="bi bi-check-circle text-success me-2"></i>Clinical Impression</h5>
                <div class="p-3 bg-light rounded text-dark fs-6 text-break fw-semibold" style="white-space: pre-line; line-height: 1.6;">
                    {{ $radiologyReport->impression }}
                </div>
            </div>
        </div>

        {{-- Recommendations (optional; hide internal correction notes from Doctors) --}}
        @php
            $displayRecommendations = ($canViewAuditHistory ?? false)
                ? $radiologyReport->recommendations
                : $radiologyReport->clinicalRecommendations();
        @endphp
        @if($displayRecommendations)
            <div class="card border-start border-secondary border-4 mb-3">
                <div class="card-body">
                    <h5 class="card-title fw-bold text-dark mb-3"><i class="bi bi-journal-medical text-secondary me-2"></i>Recommendations &amp; Notes</h5>
                    <div class="p-3 bg-light rounded text-secondary fs-6 text-break" style="white-space: pre-line; line-height: 1.5;">
                        {{ $displayRecommendations }}
                    </div>
                </div>
            </div>
        @endif

        {{-- Chronological Report Audit Trail (Internal RIS / Admin Oversight Only) --}}
        @if(($canViewAuditHistory ?? false) && isset($reportHistory) && $reportHistory->isNotEmpty())
            <div class="card shadow-sm">
                <div class="card-header bg-white py-2 fw-semibold small text-dark">
                    <i class="bi bi-clock-history text-info me-2"></i>Report Audit History
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush small">
                        @foreach($reportHistory as $entry)
                            <div class="list-group-item py-2 px-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold text-dark">{{ $entry->action }}</span>
                                    <span class="text-muted" style="font-size: 0.75rem;">{{ $entry->logged_at?->format('M d, Y H:i') }}</span>
                                </div>
                                <div class="text-muted">{{ $entry->description }}</div>
                                <div class="text-secondary" style="font-size: 0.74rem;"><i class="bi bi-person me-1"></i>{{ $entry->user?->name ?? 'System' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

@if($radiologyReport->status === 'Draft' && auth()->user()->can('returnForCorrection', $radiologyReport))
<div class="modal fade" id="returnReportModal" tabindex="-1" aria-labelledby="returnReportModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('radiology.reports.return', $radiologyReport) }}" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title" id="returnReportModalLabel"><i class="bi bi-arrow-return-left text-warning me-2"></i>Return Report for Correction</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">Record mandatory correction notes explaining what must be revised before report approval.</p>
                <div class="mb-3">
                    <label for="correction_notes" class="form-label fw-semibold">Correction Notes <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="correction_notes" name="correction_notes" rows="3" required placeholder="Specify what needs to be revised or corrected..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning"><i class="bi bi-arrow-return-left me-1"></i>Return for Correction</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
