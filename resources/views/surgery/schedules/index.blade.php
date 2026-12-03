@extends('layouts.app')
@section('title', 'OR Surgery Schedules')
@section('page-title', 'OR Surgery Schedules')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('surgery.dashboard') }}">Surgery (SORS)</a></li>
    <li class="breadcrumb-item active">Schedules</li>
@endsection

@push('styles')
    @include('surgery.partials._workspace_styles')
@endpush

@section('content')
@php
    $isSuperAdmin = auth()->user()?->hasRole('super_admin');
    $isAdmin      = auth()->user()?->hasRole('admin') && ! $isSuperAdmin;
    $pageScheds   = $schedules->getCollection();
    $kpiApproved  = $pageScheds->filter(fn($s) => $s->effective_approval_status === 'Approved')->count();
    $kpiActiveOps = $pageScheds->whereIn('status', ['In Progress', 'Delayed'])->count();
@endphp

<div class="sors-ws">
    {{-- ── 1. Top Header Bar ── --}}
    <div class="sw-top-bar">
        <div class="sw-top-left">
            <div class="sw-top-icon" aria-hidden="true">
                <i class="bi bi-calendar2-week-fill"></i>
            </div>
            <div>
                <h1 class="sw-top-title">OR Surgery Schedules</h1>
                <p class="sw-top-sub">Master operating room schedule ledger, readiness tracking, and administrative approval status</p>
            </div>
        </div>

        <div class="sw-top-actions">
            @if($isSuperAdmin || $isAdmin)
                <a href="{{ route('surgery.monitoring') }}" class="sw-btn-outline">
                    <i class="bi bi-journal-check text-primary"></i>
                    <span>Lifecycle &amp; Audit Monitor</span>
                </a>
            @endif
            <a href="{{ route('surgery.calendar') }}" class="sw-btn-outline">
                <i class="bi bi-calendar-week text-primary"></i>
                <span>Calendar View</span>
            </a>
            @can('create', \App\Models\SurgerySchedule::class)
                <a href="{{ route('surgery.schedules.create') }}" class="sw-btn-export">
                    <i class="bi bi-plus-circle"></i>
                    <span>Schedule Surgery</span>
                </a>
            @endcan
        </div>
    </div>

    {{-- Role-Specific Alert Banner --}}
    @if($isAdmin && ($pendingApprovalCount ?? 0) > 0)
        <div class="sw-banner is-warning">
            <div class="d-flex align-items-center gap-2 small">
                <i class="bi bi-shield-exclamation fs-5 text-warning-emphasis"></i>
                <div>
                    <strong>{{ $pendingApprovalCount }} OR {{ Str::plural('schedule', $pendingApprovalCount) }} awaiting administrative approval.</strong>
                    <span class="text-muted d-block d-md-inline ms-md-1">Review proposed room, timing, surgical team, and conflicts before approving, requesting revision, or rejecting.</span>
                </div>
            </div>
            <a href="{{ route('surgery.schedules.index', ['approval_status' => 'Pending Approval']) }}" class="sw-btn-apply" style="height: 32px;">
                <i class="bi bi-funnel"></i>Show Pending Approval
            </a>
        </div>
    @elseif($isSuperAdmin)
        <div class="sw-banner">
            <div class="d-flex align-items-center gap-2 small">
                <i class="bi bi-eye text-primary fs-5"></i>
                <span><strong>Super Admin Monitoring (Read-Only):</strong> Viewing SORS schedules, clinical request statuses, and administrative approval decisions for system auditing.</span>
            </div>
            <span class="sw-showing-pill">Read-Only</span>
        </div>
    @endif

    {{-- ── 2. Pastel Sparkline KPI Scorecards ── --}}
    <div class="sw-kpi-grid sw-kpi-grid-4">
        <div class="sw-kpi-card tone-blue">
            <div class="sw-kpi-icon tone-blue"><i class="bi bi-calendar3"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Total Schedules</div>
                <div class="sw-kpi-val">{{ number_format($schedules->total()) }}</div>
                <div class="sw-kpi-sub">Matching current filters</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10 L 110 36 L 0 36 Z" fill="rgba(37, 99, 235, 0.14)"/>
                <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10" stroke="#2563EB" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        <div class="sw-kpi-card tone-amber">
            <div class="sw-kpi-icon tone-amber"><i class="bi bi-shield-exclamation"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Pending Admin Approval</div>
                <div class="sw-kpi-val">{{ number_format($pendingApprovalCount ?? 0) }}</div>
                <div class="sw-kpi-sub">Active proposals awaiting Admin</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10 L 110 36 L 0 36 Z" fill="rgba(217, 119, 6, 0.15)"/>
                <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10" stroke="#D97706" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        <div class="sw-kpi-card tone-emerald">
            <div class="sw-kpi-icon tone-emerald"><i class="bi bi-shield-check"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Approved (This Page)</div>
                <div class="sw-kpi-val">{{ number_format($kpiApproved) }}</div>
                <div class="sw-kpi-sub">Cleared by Hospital Admin</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                <path d="M0 32 Q 25 25, 52 22 T 86 11 T 110 9 L 110 36 L 0 36 Z" fill="rgba(5, 150, 105, 0.15)"/>
                <path d="M0 32 Q 25 25, 52 22 T 86 11 T 110 9" stroke="#059669" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        <div class="sw-kpi-card tone-purple">
            <div class="sw-kpi-icon tone-purple"><i class="bi bi-activity"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">In Progress / Delayed</div>
                <div class="sw-kpi-val">{{ number_format($kpiActiveOps) }}</div>
                <div class="sw-kpi-sub">Live OR operational cases</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12 L 110 36 L 0 36 Z" fill="rgba(124, 58, 237, 0.14)"/>
                <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12" stroke="#7C3AED" stroke-width="1.6" fill="none"/>
            </svg>
        </div>
    </div>

    {{-- ── 3. Consolidated OR Surgery Schedules Table Card ── --}}
    <div class="sw-card">
        <div class="sw-card-header">
            <div class="sw-card-header-left">
                <div class="sw-section-icon"><i class="bi bi-clipboard2-check-fill"></i></div>
                <div>
                    <h2 class="sw-card-title">Consolidated OR Surgery Schedules</h2>
                    <p class="sw-card-sub">Operating room slots, clinical request linkage, readiness status, and Admin approvals</p>
                </div>
            </div>
            <span class="sw-showing-pill" id="schedulesShowingPill">
                Showing {{ $schedules->firstItem() ?? 0 }}–{{ $schedules->lastItem() ?? 0 }} of {{ $schedules->total() }} records
            </span>
        </div>

        <div class="sw-filter-body">
            <form method="GET" id="filter-form" class="row g-2 align-items-end">
                <div class="col-12 col-md-4 col-xl-2">
                    <label class="sw-filter-label" for="filter-search"><i class="bi bi-search me-1"></i>Search</label>
                    <div class="sw-input-wrap">
                        <i class="bi bi-search"></i>
                        <input type="text" name="search" id="filter-search" class="sw-input has-icon" placeholder="Patient, procedure, req #…" value="{{ request('search') }}" autocomplete="off">
                    </div>
                </div>
                <div class="col-6 col-md-2 col-xl-2">
                    <label class="sw-filter-label" for="filter-status">Schedule Status</label>
                    <select name="status" id="filter-status" class="sw-select">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="sw-filter-label" for="filter-approval-status">Admin Approval</label>
                    <select name="approval_status" id="filter-approval-status" class="sw-select">
                        <option value="">All Approval Statuses</option>
                        @foreach(($approvalStatuses ?? \App\Models\SurgerySchedule::APPROVAL_STATUSES) as $ast)
                            <option value="{{ $ast }}" {{ request('approval_status') === $ast ? 'selected' : '' }}>{{ $ast }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="sw-filter-label" for="filter-room">Operating Room</label>
                    <select name="operating_room_id" id="filter-room" class="sw-select">
                        <option value="">All Operating Rooms</option>
                        @foreach($operatingRooms as $room)
                            <option value="{{ $room->id }}" {{ request('operating_room_id') == $room->id ? 'selected' : '' }}>{{ $room->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-1">
                    <label class="sw-filter-label" for="filter-urgency">Urgency</label>
                    <select name="urgency" id="filter-urgency" class="sw-select">
                        <option value="">All</option>
                        @foreach(($urgencies ?? \App\Models\SurgeryRequest::URGENCIES) as $u)
                            <option value="{{ $u }}" {{ request('urgency') === $u ? 'selected' : '' }}>{{ $u }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="sw-filter-label" for="filter-event-type">Event Type</label>
                    <select name="event_type" id="filter-event-type" class="sw-select">
                        <option value="">All Event Types</option>
                        <option value="postponed" {{ request('event_type') === 'postponed' ? 'selected' : '' }}>Postponed Original</option>
                        <option value="replacement" {{ request('event_type') === 'replacement' ? 'selected' : '' }}>Replacement Schedules</option>
                        <option value="delayed" {{ request('event_type') === 'delayed' ? 'selected' : '' }}>Delayed Operations</option>
                        <option value="cancelled" {{ request('event_type') === 'cancelled' ? 'selected' : '' }}>Cancelled Schedules</option>
                        <option value="emergency_override" {{ request('event_type') === 'emergency_override' ? 'selected' : '' }}>Emergency Overrides</option>
                        <option value="doctor_cancel_review" {{ request('event_type') === 'doctor_cancel_review' ? 'selected' : '' }}>Pending OR Release</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-1">
                    <label class="sw-filter-label" for="filter-date">Date</label>
                    <input type="date" name="date" id="filter-date" class="sw-input" value="{{ request('date') }}">
                </div>
                <button type="submit" class="btn btn-primary btn-sm d-none">Filter</button>
                @if(request()->hasAny(['search','status','approval_status','operating_room_id','urgency','event_type','date','date_from','date_to']))
                    <div class="col-12 d-flex justify-content-end">
                        <a href="{{ route('surgery.schedules.index') }}" class="sw-btn-clear" id="filter-clear">
                            <i class="bi bi-x-circle"></i> Clear Filters
                        </a>
                    </div>
                @endif
            </form>
        </div>

        <div class="sw-table-scroll">
            <table class="sw-table">
                <thead>
                    <tr>
                        <th>Schedule &amp; Time</th>
                        <th>Patient</th>
                        <th>Procedure &amp; Clinical Request</th>
                        <th>Operating Room</th>
                        <th>Surgeon &amp; Team</th>
                        <th>Status &amp; Approval</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="schedules-table-body">
                    @forelse($schedules as $sched)
                        @php
                            $appStatus = $sched->effective_approval_status;
                            $appPillClass = match ($appStatus) {
                                'Approved'           => 'sw-pill-green',
                                'Revision Requested' => 'sw-pill-amber',
                                'Rejected'           => 'sw-pill-red',
                                default              => 'sw-pill-blue',
                            };
                            $schedPillClass = match ($sched->status) {
                                'Completed'             => 'sw-pill-green',
                                'Scheduled'             => 'sw-pill-blue',
                                'In Progress', 'Delayed'=> 'sw-pill-amber',
                                'Postponed'             => 'sw-pill-slate',
                                default                 => 'sw-pill-red',
                            };
                        @endphp
                        <tr>
                            <td class="text-nowrap">
                                <div class="d-flex align-items-center gap-1 mb-0.5">
                                    <a href="{{ route('surgery.schedules.show', $sched) }}" class="sw-txn-link">{{ $sched->schedule_no }}</a>
                                    @if($sched->replaces_schedule_id)
                                        <span class="sw-pill sw-pill-teal" style="font-size: 0.64rem; padding: 2px 7px;">Replacement</span>
                                    @elseif($sched->status === 'Postponed')
                                        <span class="sw-pill sw-pill-slate" style="font-size: 0.64rem; padding: 2px 7px;">Original</span>
                                    @endif
                                </div>
                                <div class="fw-semibold">{{ $sched->scheduled_at ? $sched->scheduled_at->format('M d, Y h:i A') : 'Date N/A' }} ({{ $sched->duration_minutes ?? 60 }}m)</div>
                                @if($sched->replacesSchedule)
                                    <div style="font-size: 0.7rem; color: var(--sw-muted);">
                                        Orig ({{ $sched->replacesSchedule->schedule_no }}): {{ $sched->replacesSchedule->scheduled_at?->format('M d, Y h:i A') }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($sched->surgeryRequest && $sched->surgeryRequest->patient)
                                    <div class="fw-semibold">{{ $sched->surgeryRequest->patient->last_name }}, {{ $sched->surgeryRequest->patient->first_name }}</div>
                                    <div class="font-monospace" style="font-size: 0.72rem; color: var(--sw-muted);">{{ $sched->surgeryRequest->patient->patient_no }}</div>
                                @else
                                    <span class="text-muted">Unlinked Request</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $sched->surgeryRequest->procedure_name ?? 'N/A' }}</div>
                                <div class="d-flex flex-wrap align-items-center gap-1 mt-0.5" style="font-size: 0.72rem; color: var(--sw-muted);">
                                    <span class="font-monospace">Req #: {{ $sched->surgeryRequest->request_no ?? 'N/A' }}</span>
                                    @if($sched->surgeryRequest)
                                        @php
                                            $clinPill = match ($sched->surgeryRequest->status) {
                                                'Accepted', 'Completed' => 'sw-pill-green',
                                                'Cancelled', 'Rejected' => 'sw-pill-red',
                                                default                 => 'sw-pill-blue',
                                            };
                                        @endphp
                                        <span class="sw-pill {{ $clinPill }}" style="font-size: 0.64rem; padding: 1px 7px;">
                                            Clinical: {{ $sched->surgeryRequest->status }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold text-success d-flex align-items-center gap-1">
                                    <i class="bi bi-door-open"></i>
                                    {{ $sched->operatingRoom->name ?? 'Unassigned' }}
                                </div>
                                <div style="font-size: 0.72rem; color: var(--sw-muted);">{{ $sched->operatingRoom->location ?? '' }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $sched->surgicalTeam->surgeon->name ?? 'Lead Surgeon N/A' }}</div>
                                <div style="font-size: 0.72rem; color: var(--sw-muted);">{{ $sched->surgicalTeam->name ?? 'Team N/A' }}</div>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                    <span class="sw-pill {{ $schedPillClass }}">{{ $sched->status }}</span>
                                    <span class="sw-pill {{ $appPillClass }}">
                                        <i class="bi bi-shield-check"></i>{{ $appStatus }}
                                    </span>
                                    <span class="sw-pill sw-pill-slate">OR Prep: {{ $sched->readiness_status ?? 'Pending Prep' }}</span>
                                </div>
                                @if($sched->status === 'Delayed' && $sched->latest_expected_start)
                                    <div class="text-warning-emphasis fw-semibold mt-1" style="font-size: 0.71rem;">
                                        <i class="bi bi-hourglass-split me-1"></i>Exp: {{ $sched->latest_expected_start->format('h:i A') }}
                                    </div>
                                @endif
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    @if($sched->doctor_cancellation_review_required)
                                        <span class="sw-pill sw-pill-amber" style="font-size: 0.66rem;">
                                            <i class="bi bi-exclamation-triangle-fill"></i>Doctor Cancel Review
                                        </span>
                                    @endif
                                    @if($sched->emergency_override_used)
                                        <span class="sw-pill sw-pill-red" style="font-size: 0.66rem;">
                                            <i class="bi bi-exclamation-triangle-fill"></i>Emergency Override
                                        </span>
                                    @elseif($sched->start_blocked_label && auth()->user()?->can('updateStatus', $sched))
                                        <span class="sw-pill sw-pill-slate" style="font-size: 0.66rem;">
                                            <i class="bi bi-lock"></i>{{ $sched->start_blocked_label }}
                                        </span>
                                    @endif
                                </div>
                                @if($sched->approvedBy)
                                    <div style="font-size: 0.7rem; color: var(--sw-muted);" class="mt-1">
                                        Reviewed by {{ $sched->approvedBy->name }}
                                        @if($sched->approved_at) ({{ $sched->approved_at->format('M d, Y h:i A') }}) @endif
                                        @if($sched->approval_notes) — "{{ Str::limit($sched->approval_notes, 55) }}" @endif
                                    </div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @php
                                    $rowActions = [
                                        [
                                            'type' => 'link',
                                            'url' => route('surgery.schedules.show', $sched),
                                            'title' => 'View Schedule Details',
                                            'icon' => 'bi-eye',
                                            'btn_class' => 'action-view',
                                            'text_class' => 'text-primary'
                                        ]
                                    ];
                                    if (auth()->user()?->can('approve', $sched) && in_array($appStatus, ['Pending Approval', 'Revision Requested'], true)) {
                                        $rowActions[] = [
                                            'type' => 'link',
                                            'url' => route('surgery.schedules.show', $sched) . '#admin-approval-card',
                                            'title' => 'Review & Approve Schedule',
                                            'icon' => 'bi-shield-check',
                                            'btn_class' => 'action-success',
                                            'text_class' => 'text-success'
                                        ];
                                    }
                                    if ($sched->canStartDirectly() && auth()->user()?->can('updateStatus', $sched)) {
                                        $rowActions[] = [
                                            'type' => 'form',
                                            'url' => route('surgery.schedules.start', $sched),
                                            'method' => 'PATCH',
                                            'title' => 'Start Procedure',
                                            'icon' => 'bi-play-fill',
                                            'btn_class' => 'action-warning',
                                            'text_class' => 'text-warning'
                                        ];
                                    } elseif ($sched->canStartWithEmergencyOverride() && auth()->user()?->can('updateStatus', $sched)) {
                                        $rowActions[] = [
                                            'type' => 'link',
                                            'url' => route('surgery.schedules.show', $sched) . '#emergency-start-panel',
                                            'title' => 'Emergency Start (Justification Required)',
                                            'icon' => 'bi-exclamation-triangle-fill',
                                            'btn_class' => 'action-danger',
                                            'text_class' => 'text-danger'
                                        ];
                                    }
                                    if ($sched->status === 'In Progress' && auth()->user()?->can('updateStatus', $sched)) {
                                        $rowActions[] = [
                                            'type' => 'form',
                                            'url' => route('surgery.schedules.complete', $sched),
                                            'method' => 'PATCH',
                                            'title' => 'Mark as Completed',
                                            'icon' => 'bi-check-lg',
                                            'btn_class' => 'action-success',
                                            'text_class' => 'text-success'
                                        ];
                                    }
                                    if (auth()->user()?->can('update', $sched)) {
                                        $rowActions[] = [
                                            'type' => 'link',
                                            'url' => route('surgery.schedules.edit', $sched),
                                            'title' => 'Edit Schedule',
                                            'icon' => 'bi-pencil',
                                            'btn_class' => 'action-edit',
                                            'text_class' => 'text-secondary'
                                        ];
                                    }
                                    if (auth()->user()?->can('delete', $sched)) {
                                        $rowActions[] = [
                                            'type' => 'form',
                                            'url' => route('surgery.schedules.destroy', $sched),
                                            'method' => 'DELETE',
                                            'title' => 'Delete Schedule',
                                            'icon' => 'bi-trash',
                                            'btn_class' => 'action-danger',
                                            'text_class' => 'text-danger',
                                            'confirm' => 'Remove schedule and revert request to pending?'
                                        ];
                                    }
                                    $actionCount = count($rowActions);
                                    $directLimit = ($actionCount <= 3) ? $actionCount : 2;
                                @endphp
                                <div class="table-actions justify-content-end">
                                    @foreach(array_slice($rowActions, 0, $directLimit) as $act)
                                        @if($act['type'] === 'link')
                                            <a href="{{ $act['url'] }}" class="table-action-btn {{ $act['btn_class'] }}" title="{{ $act['title'] }}" aria-label="{{ $act['title'] }}">
                                                <i class="bi {{ $act['icon'] }}"></i>
                                            </a>
                                        @elseif($act['type'] === 'form')
                                            <form action="{{ $act['url'] }}" method="POST" class="d-inline">
                                                @csrf
                                                @method($act['method'] ?? 'POST')
                                                <button type="submit" class="table-action-btn {{ $act['btn_class'] }}" title="{{ $act['title'] }}" aria-label="{{ $act['title'] }}" @if(!empty($act['confirm'])) data-confirm="{{ $act['confirm'] }}" @endif>
                                                    <i class="bi {{ $act['icon'] }}"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endforeach

                                    @if($actionCount > 3)
                                        <div class="dropdown d-inline">
                                            <button class="table-action-btn dropdown-toggle no-arrow" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="More Actions" aria-label="More Actions">
                                                <i class="bi bi-three-dots"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 small">
                                                @foreach(array_slice($rowActions, $directLimit) as $act)
                                                    <li>
                                                        @if($act['type'] === 'link')
                                                            <a class="dropdown-item d-flex align-items-center gap-2" href="{{ $act['url'] }}">
                                                                <i class="bi {{ $act['icon'] }} {{ $act['text_class'] ?? '' }}"></i> {{ $act['title'] }}
                                                            </a>
                                                        @elseif($act['type'] === 'form')
                                                            <form action="{{ $act['url'] }}" method="POST">
                                                                @csrf
                                                                @method($act['method'] ?? 'POST')
                                                                <button type="submit" class="dropdown-item d-flex align-items-center gap-2 {{ $act['text_class'] ?? '' }}" @if(!empty($act['confirm'])) data-confirm="{{ $act['confirm'] }}" @endif>
                                                                    <i class="bi {{ $act['icon'] }}"></i> {{ $act['title'] }}
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-x d-block mb-2" style="font-size: 2rem; opacity: 0.4;"></i>
                                No surgery schedules found matching your filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="schedules-pagination-container">
            @if($schedules->hasPages())
                <div class="sw-card-footer">{{ $schedules->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('filter-search');
    const statusSelect = document.getElementById('filter-status');
    const approvalStatusSelect = document.getElementById('filter-approval-status');
    const roomSelect = document.getElementById('filter-room');
    const urgencySelect = document.getElementById('filter-urgency');
    const eventTypeSelect = document.getElementById('filter-event-type');
    const dateInput = document.getElementById('filter-date');
    const filterForm = document.getElementById('filter-form');
    let searchTimeout;

    function performFilter(resetPage = true) {
        if (resetPage) {
            let pageInput = filterForm.querySelector('input[name="page"]');
            if (pageInput) pageInput.value = '1';
        }
        const formData = new FormData(filterForm);
        const params = new URLSearchParams(formData);
        const newUrl = `${window.location.pathname}?${params.toString()}`;
        window.history.replaceState(null, '', newUrl);

        fetch(newUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(response => response.text())
            .then(html => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newTable = doc.getElementById('schedules-table-body');
                const newPag   = doc.getElementById('schedules-pagination-container');
                const newPill  = doc.getElementById('schedulesShowingPill');
                if (newTable) document.getElementById('schedules-table-body').innerHTML = newTable.innerHTML;
                if (newPag)   document.getElementById('schedules-pagination-container').innerHTML = newPag.innerHTML;
                if (newPill && document.getElementById('schedulesShowingPill')) {
                    document.getElementById('schedulesShowingPill').innerHTML = newPill.innerHTML;
                }
            })
            .catch(err => console.error('Error filtering schedules:', err));
    }

    filterForm.addEventListener('submit', function (e) { e.preventDefault(); performFilter(true); });
    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => performFilter(true), 280);
    });
    statusSelect.addEventListener('change', () => performFilter(true));
    approvalStatusSelect?.addEventListener('change', () => performFilter(true));
    roomSelect.addEventListener('change', () => performFilter(true));
    urgencySelect?.addEventListener('change', () => performFilter(true));
    eventTypeSelect?.addEventListener('change', () => performFilter(true));
    dateInput.addEventListener('change', () => performFilter(true));
});
</script>
@endpush
