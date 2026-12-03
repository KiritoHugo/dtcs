@extends('layouts.app')
@section('title', 'SORS Lifecycle & Audit Monitoring')
@section('page-title', 'SORS Lifecycle & Audit Monitoring')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('surgery.dashboard') }}">Surgery (SORS)</a></li>
    <li class="breadcrumb-item active">Lifecycle &amp; Audit Monitoring</li>
@endsection

@section('content')
@php
    $isSuperAdmin = auth()->user()?->hasRole('super_admin');
    $tabs = [
        'cancelled-requests'  => ['label' => 'Cancelled Requests', 'icon' => 'bi-x-octagon', 'count' => $tabCounts['cancelled-requests'] ?? 0],
        'cancelled-schedules' => ['label' => 'Cancelled OR Schedules', 'icon' => 'bi-calendar-x', 'count' => $tabCounts['cancelled-schedules'] ?? 0],
        'postponements'       => ['label' => 'Postponed & Rescheduled', 'icon' => 'bi-arrow-repeat', 'count' => $tabCounts['postponements'] ?? 0],
        'delays'              => ['label' => 'Delayed Operations', 'icon' => 'bi-hourglass-split', 'count' => $tabCounts['delays'] ?? 0],
        'approval-history'    => ['label' => 'Admin Approval History', 'icon' => 'bi-shield-check', 'count' => $tabCounts['approval-history'] ?? 0],
        'emergency-overrides' => ['label' => 'Emergency Start Exceptions', 'icon' => 'bi-exclamation-triangle-fill', 'count' => $tabCounts['emergency-overrides'] ?? 0],
    ];
@endphp

{{-- Read-Only Governance Header Banner --}}
<div class="alert alert-light border shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" style="border-radius: 0.75rem;">
    <div class="d-flex align-items-center gap-2 small">
        <i class="bi bi-eye-fill text-primary fs-5"></i>
        <div>
            <strong>
                {{ $isSuperAdmin ? 'Super Admin SORS Lifecycle Monitoring (Read-Only)' : 'Hospital Admin SORS Audit & Lifecycle Monitoring' }}
            </strong>
            <span class="text-muted d-block d-md-inline ms-md-1">
                Monitoring and audit visibility only — clinical requests, OR scheduling operations, and administrative approvals remain strictly separated by role.
            </span>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">Monitoring &amp; Audit Only</span>
        <a href="{{ route('surgery.dashboard') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-speedometer2 me-1"></i>SORS Overview
        </a>
        <a href="{{ route('surgery.requests.index') }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-file-medical me-1"></i>Requests
        </a>
        <a href="{{ route('surgery.schedules.index') }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-calendar3 me-1"></i>Schedules
        </a>
    </div>
</div>

{{-- Monitoring Tabs --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius: 0.75rem;">
    <div class="card-header bg-white border-bottom pt-3 px-3 pb-0">
        <ul class="nav nav-tabs card-header-tabs flex-wrap border-0" role="tablist">
            @foreach($tabs as $tabKey => $tabMeta)
                <li class="nav-item" role="presentation">
                    <a href="{{ route('surgery.monitoring', array_filter(['tab' => $tabKey, 'search' => request('search'), 'date_from' => request('date_from'), 'date_to' => request('date_to')])) }}"
                       class="nav-link d-flex align-items-center gap-1.5 small fw-semibold {{ $activeTab === $tabKey ? 'active text-primary' : 'text-muted' }}">
                        <i class="bi {{ $tabMeta['icon'] }}"></i>
                        <span>{{ $tabMeta['label'] }}</span>
                        <span class="badge rounded-pill {{ $activeTab === $tabKey ? 'bg-primary text-white' : ($tabKey === 'emergency-overrides' && $tabMeta['count'] > 0 ? 'bg-danger text-white' : 'bg-light text-dark border') }}">
                            {{ number_format($tabMeta['count']) }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    {{-- Filter Bar --}}
    <div class="card-body border-bottom py-3 px-4" style="background: rgba(0,0,0,0.015);">
        <form method="GET" action="{{ route('surgery.monitoring') }}" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <div class="input-group input-group-sm" style="max-width: 260px;">
                <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Search ref #, patient, procedure, reason…" value="{{ request('search') }}">
            </div>

            @if(in_array($activeTab, ['cancelled-requests', 'cancelled-schedules', 'postponements', 'delays'], true))
                <select name="urgency" class="form-select form-select-sm" style="max-width: 140px;">
                    <option value="">All Urgencies</option>
                    @foreach($urgencies as $u)
                        <option value="{{ $u }}" {{ request('urgency') === $u ? 'selected' : '' }}>{{ $u }}</option>
                    @endforeach
                </select>
            @endif

            @if(in_array($activeTab, ['postponements', 'approval-history'], true))
                <select name="approval_status" class="form-select form-select-sm" style="max-width: 175px;">
                    <option value="">All Approval Decisions</option>
                    @foreach($approvalStatuses as $ast)
                        <option value="{{ $ast }}" {{ request('approval_status') === $ast ? 'selected' : '' }}>{{ $ast }}</option>
                    @endforeach
                </select>
            @endif

            <div class="d-flex align-items-center gap-1">
                <span class="small text-muted">From</span>
                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}" style="max-width: 145px;">
            </div>
            <div class="d-flex align-items-center gap-1">
                <span class="small text-muted">To</span>
                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}" style="max-width: 145px;">
            </div>

            <button type="submit" class="btn btn-sm btn-primary fw-semibold">
                <i class="bi bi-funnel me-1"></i>Apply Filters
            </button>
            @if(request()->hasAny(['search', 'urgency', 'approval_status', 'date_from', 'date_to']))
                <a href="{{ route('surgery.monitoring', ['tab' => $activeTab]) }}" class="btn btn-sm btn-outline-secondary">
                    Clear
                </a>
            @endif
        </form>
    </div>

    {{-- Tab Content Tables --}}
    <div class="card-body p-0">
        @if($activeTab === 'cancelled-requests')
            {{-- D. Cancelled Doctor Surgery Requests --}}
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Request Ref</th>
                            <th>Patient</th>
                            <th>Procedure &amp; Doctor</th>
                            <th>Status Transition</th>
                            <th>Cancellation Reason</th>
                            <th>Cancelled By &amp; Date</th>
                            <th>Related OR Schedule &amp; Release Review</th>
                            <th class="pe-4 text-end">Inspect</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $req)
                            @php
                                $prevStatus = $cancelPreviousStatuses[$req->id] ?? null;
                                $relatedSched = $req->schedule;
                                $pendingOrRelease = $req->schedules->contains(fn ($s) => (bool) $s->doctor_cancellation_review_required);
                                $reviewedSched = $req->schedules->first(fn ($s) => $s->doctor_cancellation_reviewed_at !== null);
                            @endphp
                            <tr>
                                <td class="ps-4 text-nowrap">
                                    <a href="{{ route('surgery.requests.show', $req) }}" class="fw-bold text-decoration-none">{{ $req->request_no }}</a>
                                    <div><span class="badge bg-{{ $req->urgency === 'Emergency' ? 'danger' : ($req->urgency === 'Urgent' ? 'warning text-dark' : 'secondary') }}" style="font-size: 0.65rem;">{{ $req->urgency }}</span></div>
                                </td>
                                <td>
                                    @if($req->patient)
                                        <div class="fw-semibold">{{ $req->patient->last_name }}, {{ $req->patient->first_name }}</div>
                                        <div class="text-muted">{{ $req->patient->patient_no }}</div>
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $req->procedure_name }}</div>
                                    <div class="text-muted">Dr. {{ $req->doctor->name ?? 'N/A' }}</div>
                                </td>
                                <td class="text-nowrap">
                                    @if($prevStatus)
                                        <span class="badge bg-light text-dark border">{{ $prevStatus }}</span>
                                        <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                    @endif
                                    <span class="badge bg-danger">{{ $req->status }}</span>
                                </td>
                                <td style="max-width: 260px; white-space: normal; word-break: break-word;">
                                    {{ $req->cancellation_reason ?: 'No reason recorded' }}
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-semibold">{{ $req->cancelledBy->name ?? ($req->doctor->name ?? 'Doctor') }}</div>
                                    <div class="text-muted">{{ $req->cancelled_at?->format('M d, Y h:i A') ?? '—' }}</div>
                                </td>
                                <td>
                                    @if($relatedSched)
                                        <a href="{{ route('surgery.schedules.show', $relatedSched) }}" class="fw-semibold text-decoration-none">{{ $relatedSched->schedule_no }}</a>
                                        <span class="badge bg-light text-dark border ms-1">{{ $relatedSched->status }}</span>
                                        <div class="mt-1">
                                            @if($pendingOrRelease)
                                                <span class="badge bg-warning text-dark">Pending SORS OR Release</span>
                                            @elseif($reviewedSched)
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                    OR Released by {{ $reviewedSched->doctorCancellationReviewedBy->name ?? 'SORS Staff' }}
                                                </span>
                                            @else
                                                <span class="badge bg-light text-muted border">OR Status: {{ $relatedSched->status }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-muted">No OR Schedule Linked</span>
                                    @endif
                                </td>
                                <td class="pe-4 text-end">
                                    <a href="{{ route('surgery.requests.show', $req) }}" class="btn btn-xs btn-outline-primary" title="Inspect Request History">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-5 text-muted"><i class="bi bi-check2-circle fs-3 d-block mb-1 opacity-50"></i>No cancelled clinical surgery requests match your filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @elseif($activeTab === 'cancelled-schedules')
            {{-- E. Operationally Cancelled OR Schedules --}}
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Schedule Ref</th>
                            <th>Linked Clinical Request</th>
                            <th>Patient &amp; Procedure</th>
                            <th>Original OR &amp; Slot</th>
                            <th>Schedule Transition</th>
                            <th>Cancellation Reason</th>
                            <th>Cancelled By &amp; Date</th>
                            <th class="pe-4 text-end">Inspect</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $sched)
                            @php
                                $snap = is_array($sched->cancellation_snapshot) ? $sched->cancellation_snapshot : [];
                                $prevSchedStatus = $snap['previous_status'] ?? null;
                                $origRoom = $snap['operating_room_name'] ?? ($sched->operatingRoom->name ?? 'Unassigned');
                            @endphp
                            <tr>
                                <td class="ps-4 text-nowrap">
                                    <a href="{{ route('surgery.schedules.show', $sched) }}" class="fw-bold text-decoration-none">{{ $sched->schedule_no }}</a>
                                </td>
                                <td class="text-nowrap">
                                    @if($sched->surgeryRequest)
                                        <a href="{{ route('surgery.requests.show', $sched->surgeryRequest) }}" class="fw-semibold text-decoration-none">{{ $sched->surgeryRequest->request_no }}</a>
                                        <div class="mt-1">
                                            <span class="badge bg-{{ $sched->surgeryRequest->statusBadge }}" style="font-size: 0.68rem;">
                                                Clinical: {{ $sched->surgeryRequest->status }}
                                            </span>
                                        </div>
                                    @else
                                        <span class="text-muted">Unlinked</span>
                                    @endif
                                </td>
                                <td>
                                    @if($sched->surgeryRequest?->patient)
                                        <div class="fw-semibold">{{ $sched->surgeryRequest->patient->last_name }}, {{ $sched->surgeryRequest->patient->first_name }}</div>
                                        <div class="text-muted">{{ $sched->surgeryRequest->patient->patient_no }} &bull; {{ $sched->surgeryRequest->procedure_name }}</div>
                                    @else
                                        <div class="fw-semibold">{{ $sched->surgeryRequest->procedure_name ?? 'N/A' }}</div>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-semibold text-success">{{ $origRoom }}</div>
                                    <div class="text-muted">{{ $sched->scheduled_at?->format('M d, Y h:i A') ?? '—' }}</div>
                                </td>
                                <td class="text-nowrap">
                                    @if($prevSchedStatus)
                                        <span class="badge bg-light text-dark border">{{ $prevSchedStatus }}</span>
                                        <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                    @endif
                                    <span class="badge bg-danger">{{ $sched->status }}</span>
                                </td>
                                <td style="max-width: 260px; white-space: normal; word-break: break-word;">
                                    {{ $sched->cancellation_reason ?: 'No reason recorded' }}
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-semibold">{{ $sched->cancelledBy->name ?? 'SORS Staff' }}</div>
                                    <div class="text-muted">{{ $sched->cancelled_at?->format('M d, Y h:i A') ?? '—' }}</div>
                                </td>
                                <td class="pe-4 text-end">
                                    <a href="{{ route('surgery.schedules.show', $sched) }}" class="btn btn-xs btn-outline-primary" title="Inspect Schedule History">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-5 text-muted"><i class="bi bi-calendar-check fs-3 d-block mb-1 opacity-50"></i>No cancelled OR schedules match your filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @elseif($activeTab === 'postponements')
            {{-- F. Postponed and Rescheduled Surgeries --}}
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Request &amp; Patient</th>
                            <th>Original Schedule (Postponed)</th>
                            <th>Postponement Details</th>
                            <th>Replacement Schedule</th>
                            <th>Replacement Status &amp; Admin Approval</th>
                            <th class="pe-4 text-end">Inspect</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $orig)
                            @php $rep = $orig->replacementSchedule; @endphp
                            <tr>
                                <td class="ps-4">
                                    @if($orig->surgeryRequest)
                                        <a href="{{ route('surgery.requests.show', $orig->surgeryRequest) }}" class="fw-bold text-decoration-none">{{ $orig->surgeryRequest->request_no }}</a>
                                        <div class="fw-semibold">{{ $orig->surgeryRequest->procedure_name }}</div>
                                        @if($orig->surgeryRequest->patient)
                                            <div class="text-muted">{{ $orig->surgeryRequest->patient->last_name }}, {{ $orig->surgeryRequest->patient->first_name }} ({{ $orig->surgeryRequest->patient->patient_no }})</div>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <div class="d-flex align-items-center gap-1">
                                        <a href="{{ route('surgery.schedules.show', $orig) }}" class="fw-bold text-secondary text-decoration-none">{{ $orig->schedule_no }}</a>
                                        <span class="badge bg-secondary">Original · Postponed</span>
                                    </div>
                                    <div class="text-dark mt-1">{{ $orig->scheduled_at?->format('M d, Y h:i A') ?? '—' }}</div>
                                    <div class="text-muted">{{ $orig->operatingRoom->name ?? 'OR' }}</div>
                                </td>
                                <td style="max-width: 240px; white-space: normal; word-break: break-word;">
                                    <div>{{ $orig->postponement_reason ?: 'No reason recorded' }}</div>
                                    <div class="text-muted mt-1">
                                        By {{ $orig->postponedBy->name ?? 'SORS Staff' }}
                                        @if($orig->postponed_at)
                                            &bull; {{ $orig->postponed_at->format('M d, Y h:i A') }}
                                        @endif
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    @if($rep)
                                        <div class="d-flex align-items-center gap-1">
                                            <a href="{{ route('surgery.schedules.show', $rep) }}" class="fw-bold text-primary text-decoration-none">{{ $rep->schedule_no }}</a>
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Replacement</span>
                                        </div>
                                        <div class="fw-semibold text-primary mt-1">{{ $rep->scheduled_at?->format('M d, Y h:i A') ?? '—' }}</div>
                                        <div class="text-muted">{{ $rep->operatingRoom->name ?? 'OR' }}</div>
                                    @else
                                        <span class="text-muted">No replacement created yet</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    @if($rep)
                                        @php $repApp = $rep->effective_approval_status; @endphp
                                        <div class="d-flex flex-wrap gap-1 mb-1">
                                            <span class="badge bg-{{ $rep->status === 'Completed' ? 'success' : ($rep->status === 'Scheduled' ? 'primary' : ($rep->status === 'Cancelled' ? 'danger' : 'warning text-dark')) }}">
                                                {{ $rep->status }}
                                            </span>
                                            <span class="badge bg-{{ $repApp === 'Approved' ? 'success-subtle text-success border border-success-subtle' : ($repApp === 'Rejected' ? 'danger-subtle text-danger border border-danger-subtle' : 'info-subtle text-info-emphasis border border-info-subtle') }}">
                                                {{ $repApp }}
                                            </span>
                                        </div>
                                        @if($rep->approvedBy)
                                            <div class="text-muted">
                                                {{ $repApp }} by {{ $rep->approvedBy->name }}
                                                @if($rep->approved_at) ({{ $rep->approved_at->format('M d, Y h:i A') }}) @endif
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="pe-4 text-end text-nowrap">
                                    <a href="{{ route('surgery.schedules.show', $rep ?? $orig) }}" class="btn btn-xs btn-outline-primary" title="Inspect Full Schedule Chain">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-5 text-muted"><i class="bi bi-arrow-repeat fs-3 d-block mb-1 opacity-50"></i>No postponed or rescheduled surgeries match your filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @elseif($activeTab === 'delays')
            {{-- G. Reported Operational Delays --}}
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Schedule &amp; Request</th>
                            <th>Patient &amp; Procedure</th>
                            <th>Original Scheduled Start</th>
                            <th>Revised Expected Start</th>
                            <th>Delay Reason</th>
                            <th>Reported By &amp; Date</th>
                            <th>Current Status &amp; Actual Start</th>
                            <th class="pe-4 text-end">Inspect</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $delay)
                            @php $sch = $delay->surgerySchedule; $req = $sch?->surgeryRequest; @endphp
                            <tr>
                                <td class="ps-4 text-nowrap">
                                    @if($sch)
                                        <a href="{{ route('surgery.schedules.show', $sch) }}" class="fw-bold text-decoration-none">{{ $sch->schedule_no }}</a>
                                    @endif
                                    @if($req)
                                        <div><a href="{{ route('surgery.requests.show', $req) }}" class="text-muted text-decoration-none">{{ $req->request_no }}</a></div>
                                    @endif
                                </td>
                                <td>
                                    @if($req?->patient)
                                        <div class="fw-semibold">{{ $req->patient->last_name }}, {{ $req->patient->first_name }}</div>
                                        <div class="text-muted">{{ $req->patient->patient_no }} &bull; {{ $req->procedure_name }}</div>
                                    @else
                                        <div class="fw-semibold">{{ $req->procedure_name ?? 'N/A' }}</div>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    {{ $delay->original_scheduled_at?->format('M d, Y h:i A') ?? ($sch?->scheduled_at?->format('M d, Y h:i A') ?? '—') }}
                                </td>
                                <td class="text-nowrap fw-semibold text-warning-emphasis">
                                    {{ $delay->revised_expected_start?->format('M d, Y h:i A') ?? '—' }}
                                </td>
                                <td style="max-width: 250px; white-space: normal; word-break: break-word;">
                                    {{ $delay->delay_reason }}
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-semibold">{{ $delay->reportedBy->name ?? 'SORS Staff' }}</div>
                                    <div class="text-muted">{{ $delay->reported_at?->format('M d, Y h:i A') ?? '—' }}</div>
                                </td>
                                <td class="text-nowrap">
                                    @if($sch)
                                        <span class="badge bg-{{ $sch->status === 'Completed' ? 'success' : ($sch->status === 'In Progress' ? 'primary' : ($sch->status === 'Delayed' ? 'warning text-dark' : 'secondary')) }}">
                                            {{ $sch->status }}
                                        </span>
                                        <div class="text-muted mt-1">
                                            @if($sch->actual_start)
                                                Actual Start: {{ $sch->actual_start->format('M d, h:i A') }}
                                            @else
                                                Not yet started
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="pe-4 text-end">
                                    @if($sch)
                                        <a href="{{ route('surgery.schedules.show', $sch) }}" class="btn btn-xs btn-outline-primary" title="Inspect Schedule Delays">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-5 text-muted"><i class="bi bi-hourglass fs-3 d-block mb-1 opacity-50"></i>No operational delay reports match your filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @elseif($activeTab === 'approval-history')
            {{-- H. Admin Schedule Approval History --}}
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Date &amp; Time</th>
                            <th>Schedule &amp; Request</th>
                            <th>Approval Transition</th>
                            <th>Admin Decision</th>
                            <th>Remarks / Details</th>
                            <th>Decision Made By</th>
                            <th class="pe-4 text-end">Inspect</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $log)
                            @php
                                $sched = $scheduleMap->get($log->loggable_id);
                                $parsed = \App\Services\Surgery\SorsLifecycleTimelineService::parseLogDescription((string) $log->action, (string) $log->description);
                                $badgeClass = \App\Services\Surgery\SorsLifecycleTimelineService::badgeClassForAction((string) $log->action);
                            @endphp
                            <tr>
                                <td class="ps-4 text-nowrap text-muted">
                                    {{ $log->logged_at ? \Carbon\Carbon::parse($log->logged_at)->format('M d, Y h:i A') : '—' }}
                                </td>
                                <td class="text-nowrap">
                                    @if($sched)
                                        <a href="{{ route('surgery.schedules.show', $sched) }}" class="fw-bold text-decoration-none">{{ $sched->schedule_no }}</a>
                                        @if($sched->surgeryRequest)
                                            <div><a href="{{ route('surgery.requests.show', $sched->surgeryRequest) }}" class="text-muted text-decoration-none">{{ $sched->surgeryRequest->request_no }}</a></div>
                                        @endif
                                    @else
                                        <span class="font-monospace text-muted">SCH-{{ str_pad((string) $log->loggable_id, 5, '0', STR_PAD_LEFT) }}</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    @if(!empty($parsed['previous_status']) && !empty($parsed['new_status']))
                                        <span class="badge bg-light text-dark border">{{ $parsed['previous_status'] }}</span>
                                        <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                        <span class="badge {{ $badgeClass }}">{{ $parsed['new_status'] }}</span>
                                    @elseif(!empty($parsed['new_status']))
                                        <span class="badge {{ $badgeClass }}">{{ $parsed['new_status'] }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge {{ $badgeClass }}">{{ $log->action }}</span>
                                </td>
                                <td style="max-width: 300px; white-space: normal; word-break: break-word;">
                                    {{ $parsed['remarks'] ?: $log->description }}
                                </td>
                                <td class="text-nowrap fw-semibold">
                                    {{ $log->user->name ?? 'System' }}
                                </td>
                                <td class="pe-4 text-end">
                                    @if($sched)
                                        <a href="{{ route('surgery.schedules.show', $sched) }}" class="btn btn-xs btn-outline-primary" title="Inspect Schedule">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-5 text-muted"><i class="bi bi-shield-check fs-3 d-block mb-1 opacity-50"></i>No administrative OR schedule approval history matches your filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @elseif($activeTab === 'emergency-overrides')
            {{-- I. Emergency Surgery Start Exceptions --}}
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Schedule &amp; Request</th>
                            <th>Patient &amp; Procedure</th>
                            <th>Urgency &amp; Override</th>
                            <th>Approval Status at Start</th>
                            <th>Emergency Justification</th>
                            <th>Started By &amp; Actual Start</th>
                            <th>Audit Log</th>
                            <th class="pe-4 text-end">Inspect</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $sched)
                            @php
                                $req = $sched->surgeryRequest;
                                $auditLog = $overrideAuditLogs->get($sched->id);
                            @endphp
                            <tr class="table-danger bg-opacity-10">
                                <td class="ps-4 text-nowrap">
                                    <a href="{{ route('surgery.schedules.show', $sched) }}" class="fw-bold text-danger text-decoration-none">{{ $sched->schedule_no }}</a>
                                    @if($req)
                                        <div><a href="{{ route('surgery.requests.show', $req) }}" class="text-muted text-decoration-none">{{ $req->request_no }}</a></div>
                                    @endif
                                </td>
                                <td>
                                    @if($req?->patient)
                                        <div class="fw-semibold">{{ $req->patient->last_name }}, {{ $req->patient->first_name }}</div>
                                        <div class="text-muted">{{ $req->patient->patient_no }} &bull; {{ $req->procedure_name }}</div>
                                    @else
                                        <div class="fw-semibold">{{ $req->procedure_name ?? 'N/A' }}</div>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge bg-danger">{{ $req->urgency ?? 'Emergency' }}</span>
                                    <div class="mt-1">
                                        <span class="badge bg-danger-subtle text-danger border border-danger">
                                            <i class="bi bi-shield-exclamation me-1"></i>Emergency Override Used
                                        </span>
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge bg-warning text-dark">
                                        {{ $sched->emergency_approval_status_at_start ?? $sched->effective_approval_status }}
                                    </span>
                                </td>
                                <td style="max-width: 260px; white-space: normal; word-break: break-word;">
                                    {{ $sched->emergency_justification ?: 'No justification recorded' }}
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-semibold">{{ $sched->emergencyStartedBy->name ?? 'SORS Staff' }}</div>
                                    <div class="text-muted">{{ ($sched->actual_start ?? $sched->emergency_started_at)?->format('M d, Y h:i A') ?? '—' }}</div>
                                </td>
                                <td class="text-nowrap">
                                    @if($auditLog)
                                        @if($isSuperAdmin && Route::has('super-admin.audit-vault.show'))
                                            <a href="{{ route('super-admin.audit-vault.show', $auditLog) }}" class="badge bg-dark text-white text-decoration-none">
                                                <i class="bi bi-journal-check me-1"></i>Log #{{ $auditLog->id }}
                                            </a>
                                        @else
                                            <span class="badge bg-light text-dark border">Log #{{ $auditLog->id }}</span>
                                        @endif
                                    @else
                                        <span class="text-muted">Recorded on schedule</span>
                                    @endif
                                </td>
                                <td class="pe-4 text-end">
                                    <a href="{{ route('surgery.schedules.show', $sched) }}" class="btn btn-xs btn-outline-danger" title="Inspect Emergency Exception">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-5 text-muted"><i class="bi bi-shield-check fs-3 d-block mb-1 opacity-50"></i>No emergency surgery start exceptions recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if($records && $records->hasPages())
        <div class="card-footer bg-white py-3 px-4 border-top">
            {{ $records->links() }}
        </div>
    @endif
</div>
@endsection
