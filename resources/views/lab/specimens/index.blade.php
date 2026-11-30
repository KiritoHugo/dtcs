@extends('layouts.app')
@section('title', 'Specimen Tracking')
@section('page-title', 'Unified Specimen Tracking')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.dashboard') }}">LIS</a></li>
    <li class="breadcrumb-item active">Specimen Tracking</li>
@endsection

@section('content')
@php
    $canManage = auth()->user()?->hasRole('med-tech')
        && (auth()->user()->hasPermission('lis.specimens.manage') || auth()->user()->hasPermission('lis.specimens.process'));
@endphp

{{-- Page Header Bar --}}
<div class="pms-top-bar">
    <div class="pms-top-left">
        <div class="pms-top-icon"><i class="bi bi-droplet-half"></i></div>
        <div>
            <h1 class="pms-top-title">Unified Specimen Tracking</h1>
            <p class="pms-top-sub">Monitor laboratory specimen arrival, inspection, acceptance, processing, and recollection</p>
        </div>
    </div>
    @if($canManage)
        <div class="pms-top-actions">
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#registerSpecimenModal">
                <i class="bi bi-inbox-fill me-1"></i>Register Specimen Arrival
            </button>
        </div>
    @endif
</div>

{{-- Pastel KPI Summary Strip --}}
<div class="pms-kpi-grid">
    <a href="{{ route('lab.specimens.index', ['status' => 'Awaiting Specimen']) }}" class="pms-kpi-card tone-slate">
        <div>
            <div class="pms-kpi-icon tone-slate"><i class="bi bi-hourglass-split"></i></div>
            <div class="pms-kpi-label">Awaiting Specimen</div>
            <div class="pms-kpi-value">{{ number_format($summary['awaiting']) }}</div>
        </div>
        <span class="pms-kpi-link tone-slate">Filter Awaiting <i class="bi bi-arrow-right"></i></span>
    </a>
    <a href="{{ route('lab.specimens.index', ['status' => 'Received']) }}" class="pms-kpi-card tone-cyan">
        <div>
            <div class="pms-kpi-icon tone-cyan"><i class="bi bi-inbox-fill"></i></div>
            <div class="pms-kpi-label">Received / Inspecting</div>
            <div class="pms-kpi-value">{{ number_format($summary['received']) }}</div>
        </div>
        <span class="pms-kpi-link tone-cyan">Pending Decision <i class="bi bi-arrow-right"></i></span>
    </a>
    <a href="{{ route('lab.specimens.index', ['status' => 'Accepted']) }}" class="pms-kpi-card tone-green">
        <div>
            <div class="pms-kpi-icon tone-green"><i class="bi bi-check-circle-fill"></i></div>
            <div class="pms-kpi-label">Accepted</div>
            <div class="pms-kpi-value">{{ number_format($summary['accepted']) }}</div>
        </div>
        <span class="pms-kpi-link tone-green">Eligible for Testing <i class="bi bi-arrow-right"></i></span>
    </a>
    <a href="{{ route('lab.specimens.index', ['status' => 'Processing']) }}" class="pms-kpi-card tone-blue">
        <div>
            <div class="pms-kpi-icon tone-blue"><i class="bi bi-arrow-repeat"></i></div>
            <div class="pms-kpi-label">Processing</div>
            <div class="pms-kpi-value">{{ number_format($summary['processing']) }}</div>
        </div>
        <span class="pms-kpi-link tone-blue">Active Runs <i class="bi bi-arrow-right"></i></span>
    </a>
    <a href="{{ route('lab.specimens.index', ['status' => 'Rejected']) }}" class="pms-kpi-card tone-red">
        <div>
            <div class="pms-kpi-icon tone-red"><i class="bi bi-x-octagon-fill"></i></div>
            <div class="pms-kpi-label">Rejected</div>
            <div class="pms-kpi-value">{{ number_format($summary['rejected']) }}</div>
        </div>
        <span class="pms-kpi-link tone-red">Recollection Track <i class="bi bi-arrow-right"></i></span>
    </a>
    <a href="{{ route('lab.specimens.index', ['status' => 'Completed']) }}" class="pms-kpi-card tone-purple">
        <div>
            <div class="pms-kpi-icon tone-purple"><i class="bi bi-check2-all"></i></div>
            <div class="pms-kpi-label">Completed</div>
            <div class="pms-kpi-value">{{ number_format($summary['completed']) }}</div>
        </div>
        <span class="pms-kpi-link tone-purple">Released Results <i class="bi bi-arrow-right"></i></span>
    </a>
</div>

{{-- Main Specimen Tracking Table --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <form method="GET" action="{{ route('lab.specimens.index') }}" class="d-flex flex-wrap gap-2 flex-grow-1 align-items-center">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search specimen ID, request, patient, test…" style="max-width: 240px;">
            <select name="status" class="form-select form-select-sm" style="max-width: 170px;" onchange="this.form.submit()">
                <option value="">All Specimen Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>
            <select name="acceptance_status" class="form-select form-select-sm" style="max-width: 150px;" onchange="this.form.submit()">
                <option value="">All Acceptance</option>
                <option value="Pending" {{ request('acceptance_status') === 'Pending' ? 'selected' : '' }}>Pending</option>
                <option value="Accepted" {{ request('acceptance_status') === 'Accepted' ? 'selected' : '' }}>Accepted</option>
                <option value="Rejected" {{ request('acceptance_status') === 'Rejected' ? 'selected' : '' }}>Rejected</option>
            </select>
            <select name="collection_source" class="form-select form-select-sm" style="max-width: 170px;" onchange="this.form.submit()">
                <option value="">All Collection Sources</option>
                @foreach($collectionSources as $src)
                    <option value="{{ $src }}" {{ request('collection_source') === $src ? 'selected' : '' }}>{{ $src }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">Search</button>
            @if(request()->hasAny(['search', 'status', 'acceptance_status', 'collection_source']))
                <a href="{{ route('lab.specimens.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
            @endif
        </form>

        @if($canManage)
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#registerSpecimenModal">
                <i class="bi bi-inbox-fill me-1"></i>Register Specimen Arrival
            </button>
        @endif
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Specimen ID</th>
                        <th>Request No.</th>
                        <th>Patient</th>
                        <th>Test</th>
                        <th>Specimen Type</th>
                        <th>Collection Source</th>
                        <th>Received By</th>
                        <th>Received Date &amp; Time</th>
                        <th>Specimen Status</th>
                        <th>Acceptance Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($specimens as $specimen)
                        <tr>
                            <td>
                                <a href="{{ route('lab.specimens.show', $specimen) }}" class="fw-semibold font-monospace text-decoration-none">
                                    {{ $specimen->specimen_no }}
                                </a>
                                @if($specimen->replacedSpecimen)
                                    <div class="text-muted" style="font-size: 0.7rem;">Replaces {{ $specimen->replacedSpecimen->specimen_no }}</div>
                                @endif
                            </td>
                            <td>
                                @if($specimen->labRequest)
                                    <a href="{{ route('lab.requests.show', $specimen->labRequest) }}" class="font-monospace text-decoration-none">
                                        {{ $specimen->labRequest->request_no }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $specimen->patient?->full_name ?? 'Unknown' }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $specimen->patient?->patient_no }}</div>
                            </td>
                            <td>{{ $specimen->requestItem?->labTest?->name ?? 'General / Multi-Test' }}</td>
                            <td>{{ $specimen->specimen_type }}</td>
                            <td>
                                @if($specimen->collection_source)
                                    <span class="badge bg-light text-dark border">{{ $specimen->collection_source }}</span>
                                @else
                                    <span class="text-muted">Not arrived</span>
                                @endif
                            </td>
                            <td>{{ $specimen->receivedBy?->name ?? '—' }}</td>
                            <td class="text-nowrap">{{ $specimen->received_at?->format('M d, Y H:i') ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $specimen->status_badge_class }}">{{ $specimen->status }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $specimen->acceptance_badge_class }}">{{ $specimen->acceptance_status }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('lab.specimens.show', $specimen) }}" class="btn btn-sm btn-outline-primary py-0 px-2" title="View Specimen Details">
                                    Details
                                </a>

                                @if($canManage && $specimen->canReceive())
                                    <button type="button"
                                            class="btn btn-sm btn-success py-0 px-2"
                                            data-bs-toggle="modal"
                                            data-bs-target="#quickReceiveModal"
                                            data-action="{{ route('lab.specimens.receive', $specimen) }}"
                                            data-specimen="{{ $specimen->specimen_no }}"
                                            data-type="{{ $specimen->specimen_type }}">
                                        Receive
                                    </button>
                                @endif

                                @if($canManage && $specimen->canInspect())
                                    <a href="{{ route('lab.specimens.show', $specimen) }}#inspection-panel" class="btn btn-sm btn-warning text-dark py-0 px-2">
                                        Inspect
                                    </a>
                                @endif

                                @if($canManage && $specimen->canAcceptOrReject())
                                    <form method="POST" action="{{ route('lab.specimens.accept', $specimen) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-success py-0 px-2" data-confirm="Accept specimen {{ $specimen->specimen_no }} for laboratory processing?">
                                            Accept
                                        </button>
                                    </form>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger py-0 px-2"
                                            data-bs-toggle="modal"
                                            data-bs-target="#quickRejectModal"
                                            data-action="{{ route('lab.specimens.reject', $specimen) }}"
                                            data-specimen="{{ $specimen->specimen_no }}">
                                        Reject
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-5 text-muted">
                                <i class="bi bi-droplet fs-2 d-block mb-2 opacity-50"></i>
                                No specimens match the current filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($specimens->hasPages())
        <div class="card-footer bg-white">{{ $specimens->links() }}</div>
    @endif
</div>

@if($canManage)
{{-- Register Specimen Arrival Modal --}}
<div class="modal fade" id="registerSpecimenModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('lab.specimens.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-inbox-fill text-primary me-2"></i>Register Specimen Arrival</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Laboratory Request <span class="text-danger">*</span></label>
                    <select name="lab_request_id" id="regLabRequestId" class="form-select" required>
                        <option value="">— Select Open Lab Request —</option>
                        @foreach($openRequests as $req)
                            <option value="{{ $req->id }}">
                                {{ $req->request_no }} — {{ $req->patient?->full_name }} ({{ $req->specimen_type }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Collection Source <span class="text-danger">*</span></label>
                    <select name="collection_source" class="form-select" required>
                        @foreach($collectionSources as $src)
                            <option value="{{ $src }}">{{ $src }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">All sources follow one unified receiving, inspection, and acceptance workflow.</div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Specimen Type</label>
                        <input type="text" name="specimen_type" class="form-control" placeholder="e.g. Whole Blood (EDTA), Urine">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Container Type</label>
                        <input type="text" name="container_type" class="form-control" placeholder="e.g. Lavender-top EDTA Tube">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Collection Date &amp; Time</label>
                        <input type="datetime-local" name="collected_at" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Collected / Brought By</label>
                        <input type="text" name="collected_by_name" class="form-control" placeholder="Phlebotomist, nurse, or patient">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Arrival Notes</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Label condition, transport notes…"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Record Physical Receipt</button>
            </div>
        </form>
    </div>
</div>

{{-- Quick Receive Existing Awaiting Specimen Modal --}}
<div class="modal fade" id="quickReceiveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="quickReceiveForm" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-inbox-fill text-success me-2"></i>Receive Specimen <span id="qrSpecLabel" class="font-monospace"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Physical receipt records arrival only. Inspection and acceptance remain separate steps before testing can begin.</p>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Collection Source <span class="text-danger">*</span></label>
                    <select name="collection_source" class="form-select" required>
                        @foreach($collectionSources as $src)
                            <option value="{{ $src }}">{{ $src }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Specimen Type</label>
                        <input type="text" name="specimen_type" id="qrSpecType" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Collected Date &amp; Time</label>
                        <input type="datetime-local" name="collected_at" class="form-control">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Receiving Notes</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Sample condition on arrival…"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">Mark as Received</button>
            </div>
        </form>
    </div>
</div>

{{-- Quick Reject Modal --}}
<div class="modal fade" id="quickRejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="quickRejectForm" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-danger"><i class="bi bi-x-octagon-fill me-2"></i>Reject Specimen <span id="qrejSpecLabel" class="font-monospace"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Rejecting prevents testing using this specimen while preserving the record and allowing recollection/replacement on the same lab request.</p>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Rejection Reason <span class="text-danger">*</span></label>
                    <textarea name="rejection_reason" class="form-control" rows="3" required minlength="3" placeholder="e.g., Hemolyzed sample, insufficient volume, unlabeled container…"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Confirm Rejection</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const qrModal = document.getElementById('quickReceiveModal');
    if (qrModal) {
        qrModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            document.getElementById('quickReceiveForm').action = btn.getAttribute('data-action');
            document.getElementById('qrSpecLabel').textContent = btn.getAttribute('data-specimen');
            document.getElementById('qrSpecType').value = btn.getAttribute('data-type') || '';
        });
    }

    const qrejModal = document.getElementById('quickRejectModal');
    if (qrejModal) {
        qrejModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            document.getElementById('quickRejectForm').action = btn.getAttribute('data-action');
            document.getElementById('qrejSpecLabel').textContent = btn.getAttribute('data-specimen');
        });
    }
});
</script>
@endpush
@endif
@endsection
