@extends('layouts.app')
@section('title', 'SORS Schedule Approvals')
@section('page-title', 'SORS Schedule Approvals')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">SORS Schedule Approvals</li>
@endsection

@section('content')
<div class="container-fluid px-0">

    {{-- Top Action Header --}}
    <div class="pms-top-bar mb-4">
        <div class="pms-top-left">
            <div class="pms-top-icon" style="background: rgba(13, 148, 136, 0.12); color: #0f766e;">
                <i class="bi bi-calendar2-check"></i>
            </div>
            <div>
                <h1 class="pms-top-title">SORS Schedule Approvals</h1>
                <p class="pms-top-sub">Administrative clearance queue for proposed Operating Room schedules submitted by SORS OR Coordinators</p>
            </div>
        </div>
        <div class="pms-top-actions">
            <a href="{{ route('surgery.schedules.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-calendar3 me-1"></i>All OR Schedules
            </a>
            <a href="{{ route('surgery.calendar') }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-calendar-week me-1"></i>Surgery Calendar
            </a>
        </div>
    </div>

    {{-- Flash & Validation Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Unable to save approval decision:</strong>
            <ul class="mb-0 mt-1 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Status KPI Filter Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <a href="{{ route('admin.sors-approvals.index', ['status' => 'Pending Approval']) }}"
               class="card border-0 shadow-sm text-decoration-none h-100 {{ $statusFilter === 'Pending Approval' ? 'border-start border-warning border-4' : '' }}">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase">Pending Approval</div>
                        <div class="fs-3 fw-bold text-warning">{{ number_format($counts['pending']) }}</div>
                    </div>
                    <div class="rounded-3 p-2 bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-hourglass-split fs-4"></i>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('admin.sors-approvals.index', ['status' => 'Revision Requested']) }}"
               class="card border-0 shadow-sm text-decoration-none h-100 {{ $statusFilter === 'Revision Requested' ? 'border-start border-info border-4' : '' }}">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase">Revision Requested</div>
                        <div class="fs-3 fw-bold text-info">{{ number_format($counts['revision']) }}</div>
                    </div>
                    <div class="rounded-3 p-2 bg-info bg-opacity-10 text-info">
                        <i class="bi bi-arrow-return-left fs-4"></i>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('admin.sors-approvals.index', ['status' => 'Approved']) }}"
               class="card border-0 shadow-sm text-decoration-none h-100 {{ $statusFilter === 'Approved' ? 'border-start border-success border-4' : '' }}">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase">Approved</div>
                        <div class="fs-3 fw-bold text-success">{{ number_format($counts['approved']) }}</div>
                    </div>
                    <div class="rounded-3 p-2 bg-success bg-opacity-10 text-success">
                        <i class="bi bi-check-circle-fill fs-4"></i>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('admin.sors-approvals.index', ['status' => 'Rejected']) }}"
               class="card border-0 shadow-sm text-decoration-none h-100 {{ $statusFilter === 'Rejected' ? 'border-start border-danger border-4' : '' }}">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase">Rejected</div>
                        <div class="fs-3 fw-bold text-danger">{{ number_format($counts['rejected']) }}</div>
                    </div>
                    <div class="rounded-3 p-2 bg-danger bg-opacity-10 text-danger">
                        <i class="bi bi-x-circle-fill fs-4"></i>
                    </div>
                </div>
            </a>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.sors-approvals.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="search" class="form-label small fw-semibold text-muted mb-1">Search Schedule / Patient / Procedure</label>
                    <input type="text" id="search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Schedule ref, request #, patient, procedure, OR...">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label small fw-semibold text-muted mb-1">Approval Status</label>
                    <select id="status" name="status" class="form-select form-select-sm">
                        @foreach(['Pending Approval', 'Revision Requested', 'Approved', 'Rejected', 'All'] as $opt)
                            <option value="{{ $opt }}" @selected($statusFilter === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="urgency" class="form-label small fw-semibold text-muted mb-1">Urgency</label>
                    <select id="urgency" name="urgency" class="form-select form-select-sm">
                        <option value="">All Urgencies</option>
                        @foreach(['Elective', 'Urgent', 'Emergency'] as $urg)
                            <option value="{{ $urg }}" @selected($urgencyFilter === $urg)>{{ $urg }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill">
                        <i class="bi bi-funnel me-1"></i>Apply
                    </button>
                    <a href="{{ route('admin.sors-approvals.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Schedule Approval Queue Table --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
            <div class="fw-bold small">
                <i class="bi bi-list-check me-1 text-primary"></i>
                {{ $statusFilter }} Queue
                <span class="badge bg-secondary-subtle text-secondary ms-1">{{ number_format($schedules->total()) }}</span>
            </div>
            <small class="text-muted">
                Administrative approval authorizes OR allocation; clinical readiness and procedure start remain under SORS staff authority.
            </small>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Schedule / Request Ref</th>
                        <th>Patient</th>
                        <th>Procedure &amp; Urgency</th>
                        <th>Operating Room</th>
                        <th>Proposed Date &amp; Time</th>
                        <th>Surgeon / Team</th>
                        <th>Status &amp; Submitted</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($schedules as $schedule)
                        @php
                            $req       = $schedule->surgeryRequest;
                            $patient   = $req?->patient;
                            $appStatus = $schedule->effective_approval_status;
                            $urgency   = $req?->urgency ?? 'Elective';
                            $appBadge  = match ($appStatus) {
                                'Approved'           => 'bg-success-subtle text-success border border-success-subtle',
                                'Revision Requested' => 'bg-info-subtle text-info border border-info-subtle',
                                'Rejected'           => 'bg-danger-subtle text-danger border border-danger-subtle',
                                default              => 'bg-warning-subtle text-warning border border-warning-subtle',
                            };
                            $urgBadge  = match ($urgency) {
                                'Emergency' => 'bg-danger text-white',
                                'Urgent'    => 'bg-warning text-dark',
                                default     => 'bg-secondary-subtle text-secondary border',
                            };
                        @endphp
                        <tr>
                            <td class="ps-3 text-nowrap">
                                <div class="fw-bold font-monospace small">{{ $schedule->schedule_no }}</div>
                                <div class="small text-muted">{{ $req?->request_no ?? '—' }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold small">{{ $patient?->full_name ?? 'Unknown Patient' }}</div>
                                <div class="small text-muted font-monospace">{{ $patient?->patient_no ?? '—' }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold small">{{ $req?->procedure_name ?? 'Surgical Procedure' }}</div>
                                <span class="badge {{ $urgBadge }} mt-1" style="font-size: 0.68rem;">{{ $urgency }}</span>
                                <span class="badge bg-light text-muted border mt-1" style="font-size: 0.68rem;">{{ $schedule->status }}</span>
                            </td>
                            <td class="small">
                                <div class="fw-semibold">{{ $schedule->operatingRoom?->name ?? 'Unassigned' }}</div>
                                <div class="text-muted">{{ $schedule->operatingRoom?->location ?? '' }}</div>
                            </td>
                            <td class="small text-nowrap">
                                <div class="fw-semibold">{{ $schedule->scheduled_at?->format('M d, Y') ?? '—' }}</div>
                                <div class="text-muted">
                                    {{ $schedule->scheduled_at?->format('h:i A') ?? '' }}
                                    &middot; {{ $schedule->duration_minutes ?? 60 }} min
                                </div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold">{{ $schedule->surgicalTeam?->surgeon?->name ?? $req?->doctor?->name ?? 'Unassigned' }}</div>
                                <div class="text-muted">{{ $schedule->surgicalTeam?->name ?? 'No Team Assigned' }}</div>
                            </td>
                            <td class="small">
                                <span class="badge {{ $appBadge }} px-2 py-1">{{ $appStatus }}</span>
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                    Submitted {{ $schedule->created_at?->format('M d, Y h:i A') ?? '—' }}
                                </div>
                                @if($schedule->approvedBy)
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        By {{ $schedule->approvedBy->name }}
                                    </div>
                                @endif
                                @if($schedule->approval_notes)
                                    <div class="text-muted fst-italic mt-1" style="font-size: 0.72rem; max-width: 220px;">
                                        "{{ \Illuminate\Support\Str::limit($schedule->approval_notes, 70) }}"
                                    </div>
                                @endif
                            </td>
                            <td class="text-end pe-3 text-nowrap">
                                <x-kebab-menu label="Actions for {{ $schedule->schedule_no }}">
                                    <li>
                                        <a href="{{ route('surgery.schedules.show', $schedule) }}" class="dropdown-item">
                                            <i class="bi bi-eye text-primary"></i> View Details
                                        </a>
                                    </li>
                                    @can('approve', $schedule)
                                        <li>
                                            <button type="button"
                                                    class="dropdown-item text-success"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#approvalDecisionModal"
                                                    data-action="{{ route('surgery.schedules.approve', $schedule) }}"
                                                    data-schedule-ref="{{ $schedule->schedule_no }}"
                                                    data-procedure="{{ $req?->procedure_name ?? 'Surgical Procedure' }}"
                                                    data-decision="Approved">
                                                <i class="bi bi-check2-circle"></i> Approve
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button"
                                                    class="dropdown-item text-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#approvalDecisionModal"
                                                    data-action="{{ route('surgery.schedules.approve', $schedule) }}"
                                                    data-schedule-ref="{{ $schedule->schedule_no }}"
                                                    data-procedure="{{ $req?->procedure_name ?? 'Surgical Procedure' }}"
                                                    data-decision="Rejected">
                                                <i class="bi bi-x-circle"></i> Reject
                                            </button>
                                        </li>
                                    @endcan
                                    @include('partials._secure_export_menu_items', [
                                        'resourceType' => 'surgery_schedule',
                                        'resourceId'   => $schedule->id,
                                        'label'        => 'Surgery Schedule — ' . $schedule->schedule_no,
                                        'divider'      => true,
                                    ])
                                </x-kebab-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar2-check fs-2 d-block mb-2 opacity-50"></i>
                                No SORS schedules found for <strong>{{ $statusFilter }}</strong>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($schedules->hasPages())
            <div class="card-footer bg-transparent border-top py-2 d-flex justify-content-end">
                {{ $schedules->links() }}
            </div>
        @endif
    </div>

    {{-- Recent Approval History --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold">
                <i class="bi bi-clock-history me-2 text-primary"></i>Recent SORS Approval History
            </h6>
            <a href="{{ route('admin.audit-logs.index', ['module' => 'Surgery']) }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-journal-text me-1"></i>Surgery Audit Logs
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Timestamp</th>
                        <th>Action</th>
                        <th>Reviewer</th>
                        <th class="pe-3">Remarks / Description</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentApprovalHistory as $entry)
                        <tr>
                            <td class="ps-3 small text-muted text-nowrap">
                                {{ $entry->logged_at?->format('M d, Y h:i A') ?? $entry->created_at?->format('M d, Y h:i A') }}
                            </td>
                            <td class="small fw-semibold">{{ $entry->action }}</td>
                            <td class="small">{{ $entry->user?->name ?? 'System' }}</td>
                            <td class="pe-3 small text-muted">{{ $entry->description }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 small text-muted">
                                No SORS schedule approval decisions recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Reusable Administrative Approval Decision Modal --}}
<div class="modal fade" id="approvalDecisionModal" tabindex="-1" aria-labelledby="approvalDecisionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="approvalDecisionForm" method="POST" action="">
                @csrf
                @method('PATCH')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="approvalDecisionModalLabel">OR Schedule Approval Decision</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border small mb-3">
                        <div><strong>Schedule:</strong> <span id="modalScheduleRef" class="font-monospace"></span></div>
                        <div><strong>Procedure:</strong> <span id="modalProcedureName"></span></div>
                    </div>
                    <div class="mb-3">
                        <label for="modalApprovalStatus" class="form-label small fw-semibold">Decision</label>
                        <select name="approval_status" id="modalApprovalStatus" class="form-select form-select-sm" required>
                            <option value="Approved">Approve Proposed Schedule</option>
                            <option value="Revision Requested">Request Revision from OR Coordinator</option>
                            <option value="Rejected">Reject Proposed Schedule</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="modalApprovalNotes" class="form-label small fw-semibold">
                            Administrative Remarks <span id="modalRemarksReqHint" class="text-muted fw-normal">(Optional for Approval; required for Revision / Rejection)</span>
                        </label>
                        <textarea name="approval_notes" id="modalApprovalNotes" rows="3" maxlength="1000" class="form-control form-control-sm" placeholder="Enter approval clearance remarks, revision instructions, or rejection reason..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="modalSubmitBtn" class="btn btn-sm btn-primary fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>Submit Decision
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('approvalDecisionModal');
    if (!modal) return;

    const form = document.getElementById('approvalDecisionForm');
    const statusSelect = document.getElementById('modalApprovalStatus');
    const notesField = document.getElementById('modalApprovalNotes');
    const submitBtn = document.getElementById('modalSubmitBtn');
    const refEl = document.getElementById('modalScheduleRef');
    const procEl = document.getElementById('modalProcedureName');

    function syncButtonAndRequired() {
        const val = statusSelect.value;
        const requiresNotes = (val === 'Rejected' || val === 'Revision Requested');
        notesField.required = requiresNotes;

        submitBtn.classList.remove('btn-success', 'btn-danger', 'btn-primary');
        if (val === 'Approved') {
            submitBtn.classList.add('btn-success');
            submitBtn.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Confirm Approval';
        } else if (val === 'Rejected') {
            submitBtn.classList.add('btn-danger');
            submitBtn.innerHTML = '<i class="bi bi-x-circle me-1"></i>Confirm Rejection';
        } else {
            submitBtn.classList.add('btn-primary');
            submitBtn.innerHTML = '<i class="bi bi-arrow-return-left me-1"></i>Request Revision';
        }
    }

    modal.addEventListener('show.bs.modal', function (event) {
        const trigger = event.relatedTarget;
        if (!trigger) return;
        form.action = trigger.getAttribute('data-action') || '';
        refEl.textContent = trigger.getAttribute('data-schedule-ref') || '';
        procEl.textContent = trigger.getAttribute('data-procedure') || '';
        statusSelect.value = trigger.getAttribute('data-decision') || 'Approved';
        notesField.value = '';
        syncButtonAndRequired();
    });

    statusSelect.addEventListener('change', syncButtonAndRequired);
});
</script>
@endpush
