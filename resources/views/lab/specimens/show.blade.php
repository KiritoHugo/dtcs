@extends('layouts.app')
@section('title', 'Specimen ' . $specimen->specimen_no)
@section('page-title', 'Specimen History: ' . $specimen->specimen_no)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.dashboard') }}">LIS</a></li>
    <li class="breadcrumb-item"><a href="{{ route('lab.requests.index') }}">Lab Requests</a></li>
    <li class="breadcrumb-item active">{{ $specimen->specimen_no }}</li>
@endsection

@section('content')
@php
    $canManage = auth()->user()?->hasRole('med-tech')
        && (auth()->user()->hasPermission('lis.specimens.manage') || auth()->user()->hasPermission('lis.specimens.process'));
    $canEnterResult = auth()->user()?->hasRole('med-tech') && auth()->user()->hasPermission('lis.results.enter');
    $effectiveTests = $specimen->effectiveRequestedTests();
    $awaitingReplacements = $specimen->replacements->where('status', \App\Models\LabSpecimen::STATUS_AWAITING);
@endphp

<div class="row g-4">
    {{-- Left Column: Core Specimen Metadata --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-droplet-half me-2 text-primary"></i>Specimen Record</span>
                <span class="badge {{ $specimen->status_badge_class }}">{{ $specimen->status }}</span>
            </div>
            <div class="card-body">
                @if($specimen->status === \App\Models\LabSpecimen::STATUS_REJECTED)
                    <div class="alert alert-danger py-2 px-3 mb-3 small">
                        <div class="fw-bold"><i class="bi bi-x-octagon-fill me-1"></i>Rejected Specimen</div>
                        <div class="font-monospace text-decoration-line-through">{{ $specimen->specimen_no }}</div>
                        <div class="mt-1">Historical record preserved for audit. Use the replacement Specimen ID for testing.</div>
                    </div>
                @endif

                <dl class="row small mb-0">
                    <dt class="col-5 text-muted">Specimen ID</dt>
                    <dd class="col-7 fw-bold font-monospace">{{ $specimen->specimen_no }}</dd>

                    <dt class="col-5 text-muted">Lab Request</dt>
                    <dd class="col-7">
                        @if($specimen->labRequest)
                            <a href="{{ route('lab.requests.show', $specimen->labRequest) }}" class="fw-semibold font-monospace">
                                {{ $specimen->labRequest->request_no }}
                            </a>
                            <span class="badge bg-{{ $specimen->labRequest->statusBadge }} ms-1">{{ $specimen->labRequest->status }}</span>
                        @else
                            —
                        @endif
                    </dd>

                    <dt class="col-5 text-muted">Patient</dt>
                    <dd class="col-7 fw-semibold">{{ $specimen->patient?->full_name ?? 'Unknown' }}</dd>

                    <dt class="col-5 text-muted">Patient No. / Type</dt>
                    <dd class="col-7">
                        <span class="font-monospace">{{ $specimen->patient?->patient_no ?? '—' }}</span>
                        @if($specimen->patient?->patient_type)
                            <span class="badge bg-light text-dark border ms-1">{{ $specimen->patient->patient_type }}</span>
                        @endif
                    </dd>

                    <dt class="col-5 text-muted">Associated Tests</dt>
                    <dd class="col-7">
                        @if($effectiveTests->isNotEmpty())
                            @foreach($effectiveTests as $et)
                                <div class="fw-semibold">
                                    {{ $et->labTest?->name ?? 'Test' }}
                                    <span class="badge bg-light text-dark border ms-1" style="font-size: 0.65rem;">{{ $et->display_status }}</span>
                                </div>
                            @endforeach
                        @else
                            <span class="fw-semibold">{{ $specimen->associated_tests_summary }}</span>
                        @endif
                    </dd>

                    <dt class="col-5 text-muted">Specimen Type</dt>
                    <dd class="col-7">{{ $specimen->display_specimen_type }}</dd>

                    <dt class="col-5 text-muted">Container</dt>
                    <dd class="col-7">{{ $specimen->display_container_type }}</dd>

                    @if($specimen->collection_source)
                        <dt class="col-5 text-muted">Collection Source</dt>
                        <dd class="col-7">{{ $specimen->collection_source }}</dd>
                    @endif

                    @if($specimen->collected_at)
                        <dt class="col-5 text-muted">Collection Time</dt>
                        <dd class="col-7">{{ $specimen->collected_at->format('M d, Y H:i') }}</dd>
                    @endif

                    @if($specimen->received_at)
                        <dt class="col-5 text-muted">Received Date &amp; Time</dt>
                        <dd class="col-7">{{ $specimen->received_at->format('M d, Y H:i') }} ({{ $specimen->receivedBy?->name ?? '—' }})</dd>
                    @endif

                    @if($specimen->processing_started_at)
                        <dt class="col-5 text-muted">Testing Started</dt>
                        <dd class="col-7">{{ $specimen->processingStartedBy?->name ?? '—' }} ({{ $specimen->processing_started_at->format('M d, Y H:i') }})</dd>
                    @endif

                    @if($specimen->rejected_at)
                        <dt class="col-5 text-muted">Rejected By</dt>
                        <dd class="col-7 text-danger">{{ $specimen->rejectedBy?->name ?? '—' }} ({{ $specimen->rejected_at->format('M d, Y H:i') }})</dd>

                        <dt class="col-5 text-muted">Rejection Reason</dt>
                        <dd class="col-7 text-danger fw-semibold">{{ $specimen->rejection_reason }}</dd>
                    @endif

                    @if($specimen->replacedSpecimen)
                        <dt class="col-5 text-muted">Replaces Specimen</dt>
                        <dd class="col-7">
                            <a href="{{ route('lab.specimens.show', $specimen->replacedSpecimen) }}" class="font-monospace">
                                {{ $specimen->replacedSpecimen->specimen_no }}
                            </a> (Rejected)
                        </dd>
                    @endif

                    @if($specimen->replacements->isNotEmpty())
                        <dt class="col-5 text-muted">Replacement(s)</dt>
                        <dd class="col-7">
                            @foreach($specimen->replacements as $rep)
                                <div>
                                    <a href="{{ route('lab.specimens.show', $rep) }}" class="font-monospace fw-semibold">{{ $rep->specimen_no }}</a>
                                    <span class="badge {{ $rep->status_badge_class }} ms-1">{{ $rep->status }}</span>
                                </div>
                            @endforeach
                        </dd>
                    @endif

                    @if($specimen->notes)
                        <dt class="col-5 text-muted">Notes</dt>
                        <dd class="col-7">{{ $specimen->notes }}</dd>
                    @endif
                </dl>
            </div>
            <div class="card-footer bg-white d-flex gap-2 flex-wrap justify-content-between align-items-center">
                <div class="d-flex gap-2 flex-wrap">
                    @if($specimen->labRequest)
                        <a href="{{ route('lab.requests.show', $specimen->labRequest) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-arrow-left me-1"></i>Back to Lab Request
                        </a>
                    @endif
                    <a href="{{ route('lab.requests.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-list-task me-1"></i>All Lab Requests
                    </a>
                </div>
                @include('partials._secure_export_actions', [
                    'resourceType' => 'lab_specimen',
                    'resourceId'   => $specimen->id,
                    'label'        => 'Lab Specimen — ' . $specimen->specimen_no,
                ])
            </div>
        </div>
    </div>

    {{-- Right Column: Testing Actions, Recollection & Historical Audit Trail --}}
    <div class="col-lg-7">

        {{-- Direct Testing Action (when eligible and not yet processing) --}}
        @if($canManage && $specimen->canProceedDirectlyToTesting() && $specimen->labRequest && !in_array($specimen->labRequest->status, ['Completed', 'Cancelled']))
            <div class="card border-0 shadow-sm mb-3 border-start border-primary border-3">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-bold text-primary"><i class="bi bi-play-circle me-1"></i>Ready for Laboratory Testing</div>
                        <div class="small text-muted">Confirm the physical specimen matches the patient and request before proceeding.</div>
                    </div>
                    <div class="d-flex gap-2">
                        <form method="POST" action="{{ route('lab.specimens.proceed', $specimen) }}">
                            @csrf
                            <input type="hidden" name="expected_lab_request_id" value="{{ $specimen->lab_request_id }}">
                            <input type="hidden" name="expected_patient_id" value="{{ $specimen->patient_id }}">
                            <button type="submit" class="btn btn-sm btn-success">
                                <i class="bi bi-play-circle-fill me-1"></i>Proceed to Testing
                            </button>
                        </form>
                        @if($specimen->canReject())
                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectSpecimenModal">
                                <i class="bi bi-x-octagon me-1"></i>Reject
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- Active Testing & Result Encoding Links --}}
        @if($specimen->isEligibleForTesting())
            <div class="card border-0 shadow-sm mb-3 border-start border-success border-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <div class="fw-bold text-success"><i class="bi bi-check-circle-fill me-1"></i>Eligible for Laboratory Testing &amp; Result Encoding</div>
                            <div class="small text-muted">Each assigned test below can be encoded, validated, and released independently.</div>
                        </div>
                        @if($canManage && $specimen->canReject())
                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectSpecimenModal">
                                <i class="bi bi-x-octagon me-1"></i>Reject Specimen
                            </button>
                        @endif
                    </div>

                    @if($effectiveTests->isNotEmpty())
                        <div class="list-group list-group-flush border rounded-2">
                            @foreach($effectiveTests as $testItem)
                                <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
                                    <div>
                                        <span class="fw-semibold">{{ $testItem->labTest?->name ?? 'Test' }}</span>
                                        <span class="text-muted font-monospace ms-1">{{ $testItem->labTest?->code }}</span>
                                        <span class="badge bg-light text-dark border ms-1">{{ $testItem->display_status }}</span>
                                    </div>
                                    <div>
                                        @if($testItem->result)
                                            <a href="{{ route('lab.results.show', $testItem->result) }}" class="btn btn-sm btn-outline-success py-0 px-2">
                                                <i class="bi bi-eye me-1"></i>View Result ({{ $testItem->result->status }})
                                            </a>
                                        @elseif($canEnterResult)
                                            <a href="{{ route('lab.results.create', ['item_id' => $testItem->id]) }}" class="btn btn-sm btn-success py-0 px-2">
                                                <i class="bi bi-journal-medical me-1"></i>Encode Result
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Replacement Specimen Notice (when Rejected) --}}
        @if($specimen->canRecollect() && $awaitingReplacements->isNotEmpty())
            <div class="card border-0 shadow-sm mb-3 border-start border-danger border-3">
                <div class="card-header bg-white py-3 fw-bold text-danger">
                    <i class="bi bi-arrow-repeat me-2"></i>Replacement Specimen ID(s)
                </div>
                <div class="card-body small">
                    @foreach($awaitingReplacements as $rep)
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-1">
                            <div>
                                <a href="{{ route('lab.specimens.show', $rep) }}" class="font-monospace fw-bold">{{ $rep->specimen_no }}</a>
                                <span class="text-muted ms-1">({{ $rep->specimen_type }})</span>
                            </div>
                            <a href="{{ route('lab.requests.show', $rep->lab_request_id) }}" class="btn btn-xs btn-primary" style="font-size:.72rem;padding:2px 8px">
                                Open Lab Request
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Specimen-Test Assignment Traceability --}}
        @if($specimen->testAssignments->isNotEmpty())
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white py-3 fw-bold">
                    <i class="bi bi-diagram-3 me-2 text-primary"></i>Specimen-Test Assignment History
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Requested Test</th>
                                    <th>Assignment</th>
                                    <th>Assigned</th>
                                    <th>Replaced / Reason</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($specimen->testAssignments as $assignment)
                                    <tr>
                                        <td class="fw-semibold">{{ $assignment->requestedTest?->labTest?->name ?? 'Test #' . $assignment->requested_test_id }}</td>
                                        <td>
                                            @if($assignment->is_current)
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">Current Active</span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary border">Historical</span>
                                            @endif
                                        </td>
                                        <td class="text-muted">
                                            {{ $assignment->assigned_at?->format('M d, Y H:i') ?? '—' }}
                                            @if($assignment->assignedBy)
                                                <div style="font-size: 0.7rem;">by {{ $assignment->assignedBy->name }}</div>
                                            @endif
                                        </td>
                                        <td class="text-muted">
                                            @if($assignment->replaced_at)
                                                <div>{{ $assignment->replaced_at->format('M d, Y H:i') }}</div>
                                                @if($assignment->replacement_reason)
                                                    <div class="text-danger" style="font-size: 0.7rem;">{{ $assignment->replacement_reason }}</div>
                                                @endif
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        {{-- Preserved Historical Inspection Records (if any exist) --}}
        @if($specimen->inspections->isNotEmpty())
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white py-3 fw-bold">
                    <i class="bi bi-list-check me-2 text-primary"></i>Historical Inspection Records
                </div>
                <div class="card-body p-0">
                    @foreach($specimen->inspections as $insp)
                        <div class="p-3 border-bottom small">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold">{{ $insp->inspector?->name ?? 'Lab Staff' }}</span>
                                <div>
                                    <span class="badge bg-{{ $insp->decision === 'Accepted' ? 'success' : ($insp->decision === 'Rejected' ? 'danger' : 'warning text-dark') }}">{{ $insp->decision }}</span>
                                    <span class="text-muted ms-2">{{ $insp->inspected_at?->format('M d, Y H:i') }}</span>
                                </div>
                            </div>
                            @if($insp->issues_noted)
                                <div class="text-muted mt-1"><strong>Notes:</strong> {{ $insp->issues_noted }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Specimen Status & Activity Audit Trail --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-bold">
                <i class="bi bi-clock-history me-2 text-primary"></i>Specimen Activity History
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @forelse($specimen->statusHistories as $hist)
                        <div class="list-group-item small py-2.5">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    @if($hist->from_status)
                                        <span class="text-muted">{{ $hist->from_status }}</span>
                                        <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                    @endif
                                    <span class="fw-bold">{{ $hist->to_status }}</span>
                                </div>
                                <span class="text-muted">{{ $hist->changed_at?->format('M d, Y H:i') }}</span>
                            </div>
                            <div class="text-muted mt-1">
                                <span>{{ $hist->changedBy?->name ?? 'System' }}</span>
                                @if($hist->notes)
                                    &bull; {{ $hist->notes }}
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-3 text-center text-muted small">No status transitions recorded.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

@if($canManage && $specimen->canReject())
<div class="modal fade" id="rejectSpecimenModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('lab.specimens.reject', $specimen) }}" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-danger">
                    <i class="bi bi-x-octagon-fill me-2"></i>Reject Specimen {{ $specimen->specimen_no }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Rejecting preserves Specimen ID <strong>{{ $specimen->specimen_no }}</strong>, returns only affected test(s) ({{ $specimen->associated_tests_summary }}) to <strong>Awaiting Specimen</strong>, and automatically generates a replacement Specimen ID.
                </p>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Rejection Reason <span class="text-danger">*</span></label>
                    <textarea name="rejection_reason" class="form-control" rows="3" required minlength="3" placeholder="e.g. Hemolyzed sample, clotted tube, insufficient volume…"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Confirm Rejection &amp; Generate Replacement</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
