@extends('layouts.app')
@section('title', 'Specimen ' . $specimen->specimen_no)
@section('page-title', 'Specimen Details: ' . $specimen->specimen_no)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.dashboard') }}">LIS</a></li>
    <li class="breadcrumb-item"><a href="{{ route('lab.specimens.index') }}">Specimen Tracking</a></li>
    <li class="breadcrumb-item active">{{ $specimen->specimen_no }}</li>
@endsection

@section('content')
@php
    $canManage = auth()->user()?->hasRole('med-tech')
        && (auth()->user()->hasPermission('lis.specimens.manage') || auth()->user()->hasPermission('lis.specimens.process'));
    $canEnterResult = auth()->user()?->hasRole('med-tech') && auth()->user()->hasPermission('lis.results.enter');
    $latestInsp = $specimen->inspections->first();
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

                    <dt class="col-5 text-muted">Associated Test</dt>
                    <dd class="col-7 fw-semibold">{{ $specimen->requestItem?->labTest?->name ?? 'General / Request-level' }}</dd>

                    <dt class="col-5 text-muted">Specimen Type</dt>
                    <dd class="col-7">{{ $specimen->specimen_type }}</dd>

                    <dt class="col-5 text-muted">Container</dt>
                    <dd class="col-7">{{ $specimen->container_type ?: 'Standard laboratory container' }}</dd>

                    <dt class="col-5 text-muted">Collection Source</dt>
                    <dd class="col-7">{{ $specimen->collection_source ?: 'Not yet received' }}</dd>

                    <dt class="col-5 text-muted">Collection Time</dt>
                    <dd class="col-7">{{ $specimen->collected_at?->format('M d, Y H:i') ?? 'Not provided' }}</dd>

                    <dt class="col-5 text-muted">Collected / Brought By</dt>
                    <dd class="col-7">{{ $specimen->collected_by_name ?: '—' }}</dd>

                    <dt class="col-5 text-muted">Received Date &amp; Time</dt>
                    <dd class="col-7">{{ $specimen->received_at?->format('M d, Y H:i') ?? 'Awaiting physical receipt' }}</dd>

                    <dt class="col-5 text-muted">Received By</dt>
                    <dd class="col-7">{{ $specimen->receivedBy?->name ?? '—' }}</dd>

                    <dt class="col-5 text-muted">Acceptance Status</dt>
                    <dd class="col-7">
                        <span class="badge {{ $specimen->acceptance_badge_class }}">{{ $specimen->acceptance_status }}</span>
                    </dd>

                    @if($specimen->accepted_at)
                        <dt class="col-5 text-muted">Accepted By</dt>
                        <dd class="col-7">{{ $specimen->acceptedBy?->name ?? '—' }} ({{ $specimen->accepted_at->format('M d, Y H:i') }})</dd>
                    @endif

                    @if($specimen->rejected_at)
                        <dt class="col-5 text-muted">Rejected By</dt>
                        <dd class="col-7 text-danger">{{ $specimen->rejectedBy?->name ?? '—' }} ({{ $specimen->rejected_at->format('M d, Y H:i') }})</dd>

                        <dt class="col-5 text-muted">Rejection Reason</dt>
                        <dd class="col-7 text-danger fw-semibold">{{ $specimen->rejection_reason }}</dd>
                    @endif

                    @if($specimen->processing_started_at)
                        <dt class="col-5 text-muted">Processing Started</dt>
                        <dd class="col-7">{{ $specimen->processingStartedBy?->name ?? '—' }} ({{ $specimen->processing_started_at->format('M d, Y H:i') }})</dd>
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
            <div class="card-footer bg-white d-flex gap-2 flex-wrap">
                <a href="{{ route('lab.specimens.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Back to Specimen Tracking
                </a>
                @if($specimen->labRequest)
                    <a href="{{ route('lab.requests.show', $specimen->labRequest) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-list-task me-1"></i>Open Lab Request
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Right Column: Contextual Workflow Actions, Inspection & Audit History --}}
    <div class="col-lg-7">

        {{-- 1. Receive Panel (when Awaiting Specimen) --}}
        @if($canManage && $specimen->canReceive())
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white py-3 fw-bold text-success">
                    <i class="bi bi-inbox-fill me-2"></i>Step 1: Record Physical Specimen Arrival
                </div>
                <form method="POST" action="{{ route('lab.specimens.receive', $specimen) }}" class="card-body">
                    @csrf @method('PATCH')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Collection Source <span class="text-danger">*</span></label>
                            <select name="collection_source" class="form-select form-select-sm" required>
                                @foreach($collectionSources as $src)
                                    <option value="{{ $src }}">{{ $src }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Specimen Type</label>
                            <input type="text" name="specimen_type" class="form-control form-control-sm" value="{{ $specimen->specimen_type }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Container Type</label>
                            <input type="text" name="container_type" class="form-control form-control-sm" value="{{ $specimen->container_type }}" placeholder="e.g. EDTA Lavender Top">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Collection Date &amp; Time</label>
                            <input type="datetime-local" name="collected_at" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Collected / Brought By</label>
                            <input type="text" name="collected_by_name" class="form-control form-control-sm" placeholder="Phlebotomist, nurse, or patient">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Receiving Notes</label>
                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional arrival remarks">
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-sm btn-success">
                            <i class="bi bi-check-lg me-1"></i>Mark as Received (Inspection Pending)
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- 2. Inspection & Acceptance Panel (when Received or Under Inspection) --}}
        @if($canManage && $specimen->canInspect())
            <div class="card border-0 shadow-sm mb-3" id="inspection-panel">
                <div class="card-header bg-white py-3 fw-bold text-primary">
                    <i class="bi bi-clipboard2-check me-2"></i>Step 2: Pre-Analytical Specimen Inspection &amp; Acceptance
                </div>
                <form method="POST" action="{{ route('lab.specimens.inspect', $specimen) }}" class="card-body">
                    @csrf
                    <div class="row g-2 mb-3 small">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="patient_identity_verified" value="1" id="chkId" {{ old('patient_identity_verified', $latestInsp?->patient_identity_verified) ? 'checked' : '' }}>
                                <label class="form-check-label" for="chkId">Patient identity verified</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="specimen_type_verified" value="1" id="chkType" {{ old('specimen_type_verified', $latestInsp?->specimen_type_verified) ? 'checked' : '' }}>
                                <label class="form-check-label" for="chkType">Specimen type matches order</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="labeling_verified" value="1" id="chkLabel" {{ old('labeling_verified', $latestInsp?->labeling_verified) ? 'checked' : '' }}>
                                <label class="form-check-label" for="chkLabel">Labeling &amp; specimen ID legible</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="container_suitable" value="1" id="chkCont" {{ old('container_suitable', $latestInsp?->container_suitable) ? 'checked' : '' }}>
                                <label class="form-check-label" for="chkCont">Container suitable &amp; sealed</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="quantity_sufficient" value="1" id="chkQty" {{ old('quantity_sufficient', $latestInsp?->quantity_sufficient) ? 'checked' : '' }}>
                                <label class="form-check-label" for="chkQty">Specimen quantity sufficient</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="condition_acceptable" value="1" id="chkCond" {{ old('condition_acceptable', $latestInsp?->condition_acceptable) ? 'checked' : '' }}>
                                <label class="form-check-label" for="chkCond">Condition acceptable (no hemolysis/clots)</label>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Inspection Decision <span class="text-danger">*</span></label>
                            <select name="decision" id="inspectionDecision" class="form-select form-select-sm" required>
                                <option value="Pending">Save Checklist (Under Inspection)</option>
                                <option value="Accepted">Accept Specimen for Testing</option>
                                <option value="Rejected">Reject Specimen</option>
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Issues Noted / Inspection Remarks</label>
                            <input type="text" name="issues_noted" class="form-control form-control-sm" value="{{ old('issues_noted') }}" placeholder="Record any observed issues or notes">
                        </div>
                    </div>

                    <div class="mb-3 d-none" id="rejectionReasonWrap">
                        <label class="form-label small fw-semibold text-danger">Rejection Reason <span class="text-danger">*</span></label>
                        <textarea name="rejection_reason" class="form-control form-control-sm" rows="2" placeholder="Specify why the specimen is rejected…">{{ old('rejection_reason') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-check2-circle me-1"></i>Submit Inspection
                    </button>
                </form>
            </div>
        @endif

        {{-- 3. Processing & Testing Actions (when Accepted or Processing) --}}
        @if($specimen->isEligibleForTesting())
            <div class="card border-0 shadow-sm mb-3 border-start border-success border-3">
                <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <div class="fw-bold text-success"><i class="bi bi-check-circle-fill me-1"></i>Specimen Accepted — Eligible for Laboratory Testing</div>
                        <div class="small text-muted">Authorized staff may start processing and encode results for this test.</div>
                    </div>
                    <div class="d-flex gap-2">
                        @if($canManage && $specimen->canStartProcessing())
                            <form method="POST" action="{{ route('lab.specimens.process', $specimen) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i class="bi bi-play-circle me-1"></i>Start Processing
                                </button>
                            </form>
                        @endif
                        @if($canEnterResult && $specimen->requestItem && ! $specimen->requestItem->result)
                            <a href="{{ route('lab.results.create', ['item_id' => $specimen->requestItem->id]) }}" class="btn btn-sm btn-success">
                                <i class="bi bi-journal-medical me-1"></i>Encode Result
                            </a>
                        @elseif($specimen->requestItem?->result)
                            <a href="{{ route('lab.results.show', $specimen->requestItem->result) }}" class="btn btn-sm btn-outline-success">
                                <i class="bi bi-eye me-1"></i>View Result ({{ $specimen->requestItem->result->status }})
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- 4. Recollection / Replacement Panel (when Rejected) --}}
        @if($canManage && $specimen->canRecollect())
            <div class="card border-0 shadow-sm mb-3 border-start border-danger border-3">
                <div class="card-header bg-white py-3 fw-bold text-danger">
                    <i class="bi bi-arrow-repeat me-2"></i>Register Replacement / Recollection Specimen
                </div>
                <form method="POST" action="{{ route('lab.specimens.recollect', $specimen) }}" class="card-body">
                    @csrf
                    <p class="small text-muted mb-3">
                        This rejected specimen (<strong>{{ $specimen->specimen_no }}</strong>) cannot be used for testing and will remain preserved for audit traceability. Associate a replacement specimen with request <strong>{{ $specimen->labRequest?->request_no }}</strong> below.
                    </p>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Collection Source (leave blank if awaiting arrival)</label>
                            <select name="collection_source" class="form-select form-select-sm">
                                <option value="">Awaiting Replacement Arrival</option>
                                @foreach($collectionSources as $src)
                                    <option value="{{ $src }}">Physically Received — {{ $src }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Specimen Type</label>
                            <input type="text" name="specimen_type" class="form-control form-control-sm" value="{{ $specimen->specimen_type }}">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Recollection Notes</label>
                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Redraw / recollection remarks…">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-danger">
                        <i class="bi bi-plus-circle me-1"></i>Create Replacement Specimen
                    </button>
                </form>
            </div>
        @endif

        {{-- 5. Recorded Inspection Checklists --}}
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3 fw-bold">
                <i class="bi bi-list-check me-2 text-primary"></i>Inspection History
            </div>
            <div class="card-body p-0">
                @forelse($specimen->inspections as $insp)
                    <div class="p-3 border-bottom small">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold">{{ $insp->inspector?->name ?? 'Lab Staff' }}</span>
                            <div>
                                <span class="badge bg-{{ $insp->decision === 'Accepted' ? 'success' : ($insp->decision === 'Rejected' ? 'danger' : 'warning text-dark') }}">{{ $insp->decision }}</span>
                                <span class="text-muted ms-2">{{ $insp->inspected_at?->format('M d, Y H:i') }}</span>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mb-1">
                            <span class="badge bg-{{ $insp->patient_identity_verified ? 'success-subtle text-success' : 'danger-subtle text-danger' }}">Identity</span>
                            <span class="badge bg-{{ $insp->specimen_type_verified ? 'success-subtle text-success' : 'danger-subtle text-danger' }}">Type</span>
                            <span class="badge bg-{{ $insp->labeling_verified ? 'success-subtle text-success' : 'danger-subtle text-danger' }}">Labeling</span>
                            <span class="badge bg-{{ $insp->container_suitable ? 'success-subtle text-success' : 'danger-subtle text-danger' }}">Container</span>
                            <span class="badge bg-{{ $insp->quantity_sufficient ? 'success-subtle text-success' : 'danger-subtle text-danger' }}">Quantity</span>
                            <span class="badge bg-{{ $insp->condition_acceptable ? 'success-subtle text-success' : 'danger-subtle text-danger' }}">Condition</span>
                        </div>
                        @if($insp->issues_noted)
                            <div class="text-muted mt-1"><strong>Notes:</strong> {{ $insp->issues_noted }}</div>
                        @endif
                    </div>
                @empty
                    <div class="p-3 text-muted small text-center">No pre-analytical inspections recorded yet.</div>
                @endforelse
            </div>
        </div>

        {{-- 6. Specimen Status & Activity Audit Trail --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-bold">
                <i class="bi bi-clock-history me-2 text-primary"></i>Processing &amp; Staff Activity History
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sel = document.getElementById('inspectionDecision');
    const rejWrap = document.getElementById('rejectionReasonWrap');
    if (sel && rejWrap) {
        function syncRej() {
            const isReject = sel.value === 'Rejected';
            rejWrap.classList.toggle('d-none', !isReject);
            const ta = rejWrap.querySelector('textarea');
            if (ta) ta.required = isReject;
        }
        sel.addEventListener('change', syncRej);
        syncRej();
    }
});
</script>
@endpush
@endsection
