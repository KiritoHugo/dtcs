@extends('layouts.app')
@section('title', 'Lab Request ' . $labRequest->request_no)
@section('page-title', 'Lab Request: ' . $labRequest->request_no)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.requests.index') }}">Lab Requests</a></li>
    <li class="breadcrumb-item active">{{ $labRequest->request_no }}</li>
@endsection
@section('content')
@php
    $canManageSpecimens = auth()->user()?->hasRole('med-tech')
        && (auth()->user()->hasPermission('lis.specimens.manage') || auth()->user()->hasPermission('lis.specimens.process'));
    $canEnterResults = auth()->user()?->hasRole('med-tech') && auth()->user()->hasPermission('lis.results.enter');
    $isReady = $labRequest->isReadyForProcessing();
@endphp

<div class="row g-3">
    {{-- Left: Request Summary --}}
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-info-circle me-2"></i>Request Information</span>
                @if($isReady)
                    <span class="badge bg-success">Ready for Processing</span>
                @endif
            </div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted">Request No</dt><dd class="col-7 fw-semibold font-monospace">{{ $labRequest->request_no }}</dd>
                    <dt class="col-5 text-muted">Patient</dt><dd class="col-7">{{ $labRequest->patient?->full_name ?? 'Unspecified Patient' }}</dd>
                    <dt class="col-5 text-muted">Patient No</dt><dd class="col-7 font-monospace">{{ $labRequest->patient?->patient_no ?? 'N/A' }}</dd>
                    <dt class="col-5 text-muted">Doctor</dt><dd class="col-7">{{ $labRequest->doctor?->name ?? 'Unassigned Doctor' }}</dd>
                    <dt class="col-5 text-muted">Priority</dt>
                    <dd class="col-7"><span class="badge bg-{{ $labRequest->priority==='STAT'?'danger':($labRequest->priority==='Urgent'?'warning text-dark':'secondary') }}">{{ $labRequest->priority }}</span></dd>
                    <dt class="col-5 text-muted">Specimen Type</dt><dd class="col-7">{{ $labRequest->specimen_type }}</dd>
                    <dt class="col-5 text-muted">Request Status</dt><dd class="col-7"><span class="badge bg-{{ $labRequest->statusBadge }}">{{ $labRequest->status }}</span></dd>
                    <dt class="col-5 text-muted">Specimen Status</dt><dd class="col-7"><span class="badge {{ $labRequest->specimen_summary_badge_class }}">{{ $labRequest->specimen_summary_status }}</span></dd>
                    <dt class="col-5 text-muted">Requested</dt><dd class="col-7">{{ $labRequest->requested_at?->format('M d, Y H:i') ?? 'N/A' }}</dd>
                    @if($labRequest->received_at)<dt class="col-5 text-muted">First Received</dt><dd class="col-7">{{ $labRequest->received_at->format('M d, Y H:i') }}</dd>@endif
                    @if($labRequest->clinical_notes)<dt class="col-5 text-muted">Notes</dt><dd class="col-7">{{ $labRequest->clinical_notes }}</dd>@endif
                </dl>
            </div>
        </div>

        <div class="d-flex flex-column gap-2">
            @if($canManageSpecimens && !in_array($labRequest->status, ['Completed', 'Cancelled']))
                <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#registerReqSpecimenModal">
                    <i class="bi bi-inbox-fill me-1"></i>Register Specimen Arrival
                </button>
            @endif
            @if($labRequest->status==='Pending' && auth()->user()?->hasRole('doctor'))
                <a href="{{ route('lab.requests.edit', $labRequest) }}" class="btn btn-outline-warning"><i class="bi bi-pencil me-1"></i>Edit Request</a>
            @endif
            <a href="{{ route('lab.requests.print', ['labRequest' => $labRequest]) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Print Report</a>
            <a href="{{ route('lab.requests.index') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Back to List</a>
        </div>
    </div>

    {{-- Right: Specimens & Tests Ordered --}}
    <div class="col-lg-8">
        {{-- Unified Specimens Panel --}}
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-droplet-half me-2 text-primary"></i>Linked Specimens ({{ $labRequest->specimens->count() }})</span>
                @if(auth()->user()?->hasAnyRole(['med-tech', 'admin', 'super_admin']))
                    <a href="{{ route('lab.specimens.index', ['search' => $labRequest->request_no]) }}" class="btn btn-sm btn-outline-primary py-0">Open in Specimen Tracking</a>
                @endif
            </div>
            <div class="card-body p-0">
                @if(! $isReady && !in_array($labRequest->status, ['Completed', 'Cancelled']))
                    <div class="alert alert-warning rounded-0 mb-0 py-2 px-3 small border-0 border-bottom">
                        <i class="bi bi-exclamation-circle me-1"></i>
                        Testing cannot begin until required specimen(s) are physically received, inspected, and <strong>Accepted</strong>.
                    </div>
                @endif
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Specimen ID</th>
                                <th>Test</th>
                                <th>Type / Source</th>
                                <th>Status</th>
                                <th>Acceptance</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($labRequest->specimens as $sp)
                                <tr>
                                    <td class="font-monospace fw-semibold">
                                        @if(auth()->user()?->hasAnyRole(['med-tech', 'admin', 'super_admin']))
                                            <a href="{{ route('lab.specimens.show', $sp) }}">{{ $sp->specimen_no }}</a>
                                        @else
                                            {{ $sp->specimen_no }}
                                        @endif
                                        @if($sp->replacedSpecimen)
                                            <div class="text-muted" style="font-size: 0.7rem;">Replacement for {{ $sp->replacedSpecimen->specimen_no }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $sp->requestItem?->labTest?->name ?? 'General' }}</td>
                                    <td>
                                        <div>{{ $sp->specimen_type }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $sp->collection_source ?: 'Awaiting arrival' }}</div>
                                    </td>
                                    <td><span class="badge {{ $sp->status_badge_class }}">{{ $sp->status }}</span></td>
                                    <td>
                                        <span class="badge {{ $sp->acceptance_badge_class }}">{{ $sp->acceptance_status }}</span>
                                        @if($sp->rejection_reason)
                                            <div class="text-danger" style="font-size: 0.7rem;">{{ Str::limit($sp->rejection_reason, 45) }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @if(auth()->user()?->hasAnyRole(['med-tech', 'admin', 'super_admin']))
                                            <a href="{{ route('lab.specimens.show', $sp) }}" class="btn btn-xs btn-outline-primary" style="font-size:.72rem;padding:2px 8px">
                                                {{ $sp->canReceive() ? 'Receive' : ($sp->canInspect() ? 'Inspect / Decide' : ($sp->canRecollect() ? 'Recollect' : 'Details')) }}
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-3 text-muted">
                                        No specimens registered yet (Awaiting Specimen).
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Tests Ordered Table --}}
        <div class="card">
            <div class="card-header"><i class="bi bi-list-task me-2"></i>Tests Ordered</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>Test</th>
                            <th>Category</th>
                            <th>Normal Range</th>
                            <th>Approved Price</th>
                            <th>Status</th>
                            <th>Result</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($labRequest->items as $item)
                    @php $eligible = $item->isEligibleForTesting(); @endphp
                    <tr>
                        <td class="fw-semibold">
                            {{ $item->labTest?->name ?? 'Unknown Test' }}<br>
                            <small class="text-muted font-monospace">{{ $item->labTest?->code ?? '-' }}</small>
                        </td>
                        <td>{{ $item->labTest?->category?->name ?? 'Uncategorized' }}</td>
                        <td>{{ $item->labTest?->normal_range ?? '-' }} {{ $item->labTest?->unit }}</td>
                        <td class="font-monospace">₱{{ number_format($item->effective_price, 2) }}</td>
                        <td>
                            <span class="badge bg-{{ $item->status === 'Completed' ? 'success' : ($item->status === 'In Progress' ? 'info' : ($item->status === 'Cancelled' ? 'danger' : 'secondary')) }}">
                                {{ $item->status }}
                            </span>
                        </td>
                        <td>
                        @if($item->result)
                            <strong>{{ $item->result->result_value }} {{ $item->labTest->unit }}</strong><br>
                            <small class="text-muted">{{ $item->result->remarks }}</small><br>
                            <span class="badge bg-{{ $item->result->statusBadge }}">{{ $item->result->status }}</span>
                            @if(auth()->user()?->hasRole('med-tech') && in_array($item->result->status, ['Encoded','Validated']))
                                @if($item->result->status === 'Encoded' && auth()->user()->hasPermission('lis.results.verify'))
                                    <form method="POST" action="{{ route('lab.results.validate', $item->result) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-xs btn-outline-primary ms-1" style="font-size:.7rem;padding:2px 6px">Validate</button>
                                    </form>
                                @elseif($item->result->status === 'Validated' && auth()->user()->hasPermission('lis.results.release'))
                                    <form method="POST" action="{{ route('lab.results.release', $item->result) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-xs btn-outline-success ms-1" style="font-size:.7rem;padding:2px 6px">Release</button>
                                    </form>
                                @endif
                            @endif
                        @elseif($canEnterResults && $eligible)
                            <a href="{{ route('lab.results.create') }}?item_id={{ $item->id }}" class="btn btn-sm btn-outline-info py-0 px-2">Encode Result</a>
                        @else
                            <span class="text-muted small"><i class="bi bi-lock me-1"></i>Awaiting accepted specimen</span>
                        @endif
                        </td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
</div>

@if($canManageSpecimens && !in_array($labRequest->status, ['Completed', 'Cancelled']))
<div class="modal fade" id="registerReqSpecimenModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('lab.specimens.store') }}" class="modal-content">
            @csrf
            <input type="hidden" name="lab_request_id" value="{{ $labRequest->id }}">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-inbox-fill text-primary me-2"></i>Register Specimen Arrival — {{ $labRequest->request_no }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Associated Test</label>
                    <select name="lab_request_item_id" class="form-select">
                        <option value="">General / All Pending Tests</option>
                        @foreach($labRequest->items as $it)
                            <option value="{{ $it->id }}">{{ $it->labTest?->name }} ({{ $it->labTest?->specimen_type ?: $labRequest->specimen_type }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Collection Source <span class="text-danger">*</span></label>
                    <select name="collection_source" class="form-select" required>
                        @foreach($collectionSources ?? [] as $src)
                            <option value="{{ $src }}">{{ $src }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Specimen Type</label>
                        <input type="text" name="specimen_type" class="form-control" value="{{ $labRequest->specimen_type }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Collected Date &amp; Time</label>
                        <input type="datetime-local" name="collected_at" class="form-control">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Receiving Notes</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Sample condition, container, transport remarks…"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Record Physical Receipt</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
