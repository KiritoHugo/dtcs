@extends('layouts.app')
@section('title', 'Surgery Dashboard')
@section('page-title', 'Surgery & OR Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item active">Surgery Dashboard</li>
@endsection

@push('styles')
    @include('surgery.partials._workspace_styles')
@endpush

@section('content')
@php
    $currentUser     = auth()->user();
    $isSuperAdmin    = $currentUser && $currentUser->hasRole('super_admin');
    $isAdmin         = $currentUser && $currentUser->hasRole('admin') && ! $isSuperAdmin;
    $isOrStaffOnly   = $currentUser && $currentUser->hasRole('or-staff') && ! $currentUser->hasAnyRole(['or-coordinator', 'doctor', 'admin', 'super_admin']);
    $canViewRequests = $currentUser?->can('viewAny', \App\Models\SurgeryRequest::class) ?? false;
    $reqIndexUrl     = $canViewRequests ? route('surgery.requests.index') : route('surgery.schedules.index');
    $reqPendingUrl   = $canViewRequests ? route('surgery.requests.index', ['status' => 'Pending']) : route('surgery.schedules.index', ['status' => 'Scheduled']);

    $workspaceHeading = $isSuperAdmin
        ? 'SORS Subsystem Monitoring (Read-Only)'
        : ($isAdmin
            ? 'SORS Operational Administration & Approval'
            : ($isOrStaffOnly
                ? 'OR Staff Assigned Cases & Readiness Center'
                : 'OR Coordinator Operational Center'));

    $workspaceSubtitle = $isSuperAdmin
        ? 'Read-only system visibility into surgery requests, OR schedules, approval statuses, and SORS audit activity.'
        : ($isAdmin
            ? 'Monitor surgery operations and review proposed OR schedules awaiting hospital administrative approval.'
            : ($isOrStaffOnly
                ? 'Monitor assigned surgical cases and update operating-room preparation and readiness status.'
                : 'Manage operating room allocations, surgical scheduling, and preoperative requests.'));
@endphp

<div class="sors-ws">
    {{-- ── 1. Top Header Bar (Pharmacy Sales Records Style) ── --}}
    <div class="sw-top-bar">
        <div class="sw-top-left">
            <div class="sw-top-icon" aria-hidden="true">
                <i class="bi bi-heart-pulse-fill"></i>
            </div>
            <div>
                <h1 class="sw-top-title">{{ $workspaceHeading }}</h1>
                <p class="sw-top-sub">{{ $workspaceSubtitle }}</p>
            </div>
        </div>

        <div class="sw-top-actions">
            @if($isSuperAdmin)
                <span class="sw-showing-pill"><i class="bi bi-eye me-1 text-primary"></i>Monitoring &amp; Audit Only</span>
            @endif
            @if($isSuperAdmin || $isAdmin)
                <a href="{{ route('surgery.monitoring') }}" class="sw-btn-outline">
                    <i class="bi bi-journal-check text-primary"></i>
                    <span>Lifecycle &amp; Audit Monitor</span>
                </a>
            @endif
            @can('viewAny', \App\Models\SurgeryRequest::class)
                <a href="{{ route('surgery.requests.index') }}" class="sw-btn-outline">
                    <i class="bi bi-file-earmark-medical text-primary"></i>
                    <span>Surgery Requests</span>
                </a>
            @endcan
            @if(Route::has('surgery.schedules.index'))
                <a href="{{ route('surgery.schedules.index') }}" class="sw-btn-export">
                    <i class="bi bi-calendar3"></i>
                    <span>{{ $isOrStaffOnly ? 'Assigned OR Schedules' : 'OR Master Schedule' }}</span>
                </a>
            @endif
        </div>
    </div>

    {{-- Pending Administrative Approval Banner --}}
    @if(($isAdmin || $isSuperAdmin) && ($stats['pending_approval'] ?? 0) > 0)
        <div class="sw-banner {{ $isAdmin ? 'is-warning' : '' }}">
            <div class="d-flex align-items-center gap-2 small">
                <i class="bi bi-shield-check fs-5 {{ $isAdmin ? 'text-warning-emphasis' : 'text-primary' }}"></i>
                <span>
                    <strong>{{ number_format($stats['pending_approval']) }} OR {{ Str::plural('schedule', $stats['pending_approval']) }} pending administrative approval.</strong>
                    @if($isSuperAdmin)
                        <span class="text-muted ms-1">(Read-only monitoring — approval decisions are reserved for Hospital Admin.)</span>
                    @endif
                </span>
            </div>
            <a href="{{ route('surgery.schedules.index', ['approval_status' => 'Pending Approval']) }}" class="{{ $isAdmin ? 'sw-btn-apply' : 'sw-btn-outline' }}" style="height: 32px;">
                {{ $isAdmin ? 'Review Pending Approvals' : 'View Pending Approvals' }} <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    @endif

    {{-- ── 2. Top Pastel Sparkline KPI Scorecards ── --}}
    @if($isOrStaffOnly)
        <div class="sw-kpi-grid sw-kpi-grid-5">
            <a href="{{ route('surgery.schedules.index') }}" class="sw-kpi-card tone-blue">
                <div class="sw-kpi-icon tone-blue"><i class="bi bi-calendar2-check-fill"></i></div>
                <div class="sw-kpi-body">
                    <div class="sw-kpi-label">Assigned Cases</div>
                    <div class="sw-kpi-val">{{ number_format($stats['assigned_cases'] ?? $stats['assigned_total'] ?? 0) }}</div>
                    <div class="sw-kpi-sub">View Assigned</div>
                </div>
                <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                    <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10 L 110 36 L 0 36 Z" fill="rgba(37, 99, 235, 0.14)"/>
                    <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10" stroke="#2563EB" stroke-width="1.6" fill="none"/>
                </svg>
            </a>

            <a href="{{ route('surgery.schedules.index') }}" class="sw-kpi-card tone-cyan">
                <div class="sw-kpi-icon tone-cyan"><i class="bi bi-calendar3"></i></div>
                <div class="sw-kpi-body">
                    <div class="sw-kpi-label">Upcoming Procedures</div>
                    <div class="sw-kpi-val">{{ number_format($stats['upcoming_procedures'] ?? 0) }}</div>
                    <div class="sw-kpi-sub">Scheduled Next</div>
                </div>
                <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                    <path d="M0 31 Q 28 24, 52 26 T 86 14 T 110 11 L 110 36 L 0 36 Z" fill="rgba(13, 148, 136, 0.15)"/>
                    <path d="M0 31 Q 28 24, 52 26 T 86 14 T 110 11" stroke="#0D9488" stroke-width="1.6" fill="none"/>
                </svg>
            </a>

            <a href="{{ route('surgery.schedules.index') }}" class="sw-kpi-card tone-amber">
                <div class="sw-kpi-icon tone-amber"><i class="bi bi-tools"></i></div>
                <div class="sw-kpi-body">
                    <div class="sw-kpi-label">Preparation Tasks</div>
                    <div class="sw-kpi-val">{{ number_format($stats['preparation_tasks'] ?? 0) }}</div>
                    <div class="sw-kpi-sub">Room Preparation</div>
                </div>
                <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                    <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10 L 110 36 L 0 36 Z" fill="rgba(217, 119, 6, 0.15)"/>
                    <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10" stroke="#D97706" stroke-width="1.6" fill="none"/>
                </svg>
            </a>

            <a href="{{ route('surgery.schedules.index') }}" class="sw-kpi-card tone-rose">
                <div class="sw-kpi-icon tone-rose"><i class="bi bi-hourglass-split"></i></div>
                <div class="sw-kpi-body">
                    <div class="sw-kpi-label">Pending Readiness</div>
                    <div class="sw-kpi-val">{{ number_format($stats['pending_readiness_updates'] ?? $stats['readiness_pending_prep'] ?? 0) }}</div>
                    <div class="sw-kpi-sub">Update Checklist</div>
                </div>
                <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                    <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12 L 110 36 L 0 36 Z" fill="rgba(220, 38, 38, 0.14)"/>
                    <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12" stroke="#DC2626" stroke-width="1.6" fill="none"/>
                </svg>
            </a>

            <a href="{{ route('surgery.schedules.index') }}" class="sw-kpi-card tone-emerald">
                <div class="sw-kpi-icon tone-emerald"><i class="bi bi-check2-circle"></i></div>
                <div class="sw-kpi-body">
                    <div class="sw-kpi-label">Ready Cases</div>
                    <div class="sw-kpi-val">{{ number_format($stats['ready_cases'] ?? $stats['readiness_ready'] ?? 0) }}</div>
                    <div class="sw-kpi-sub">Cleared for OR</div>
                </div>
                <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                    <path d="M0 32 Q 25 25, 52 22 T 86 11 T 110 9 L 110 36 L 0 36 Z" fill="rgba(5, 150, 105, 0.15)"/>
                    <path d="M0 32 Q 25 25, 52 22 T 86 11 T 110 9" stroke="#059669" stroke-width="1.6" fill="none"/>
                </svg>
            </a>
        </div>
    @else
        <div class="sw-kpi-grid">
            <a href="{{ $reqPendingUrl }}" class="sw-kpi-card tone-amber">
                <div class="sw-kpi-icon tone-amber"><i class="bi bi-hourglass-split"></i></div>
                <div class="sw-kpi-body">
                    <div class="sw-kpi-label">Pending Requests</div>
                    <div class="sw-kpi-val">{{ number_format($stats['pending_requests'] ?? $stats['pending'] ?? 0) }}</div>
                    <div class="sw-kpi-sub">Awaiting SORS Review</div>
                </div>
                <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                    <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10 L 110 36 L 0 36 Z" fill="rgba(217, 119, 6, 0.15)"/>
                    <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10" stroke="#D97706" stroke-width="1.6" fill="none"/>
                </svg>
            </a>

            <a href="{{ route('surgery.schedules.index') }}" class="sw-kpi-card tone-blue">
                <div class="sw-kpi-icon tone-blue"><i class="bi bi-calendar3"></i></div>
                <div class="sw-kpi-body">
                    <div class="sw-kpi-label">Scheduled Operations</div>
                    <div class="sw-kpi-val">{{ number_format($stats['scheduled'] ?? 0) }}</div>
                    <div class="sw-kpi-sub">OR Master Schedule</div>
                </div>
                <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                    <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10 L 110 36 L 0 36 Z" fill="rgba(37, 99, 235, 0.14)"/>
                    <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10" stroke="#2563EB" stroke-width="1.6" fill="none"/>
                </svg>
            </a>

            <a href="{{ route('surgery.calendar') }}" class="sw-kpi-card tone-cyan">
                <div class="sw-kpi-icon tone-cyan"><i class="bi bi-calendar-day-fill"></i></div>
                <div class="sw-kpi-body">
                    <div class="sw-kpi-label">Today's Surgeries</div>
                    <div class="sw-kpi-val">{{ number_format($stats['today_surgeries'] ?? $stats['today_scheduled'] ?? 0) }}</div>
                    <div class="sw-kpi-sub">Operating Calendar</div>
                </div>
                <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                    <path d="M0 31 Q 28 24, 52 26 T 86 14 T 110 11 L 110 36 L 0 36 Z" fill="rgba(13, 148, 136, 0.15)"/>
                    <path d="M0 31 Q 28 24, 52 26 T 86 14 T 110 11" stroke="#0D9488" stroke-width="1.6" fill="none"/>
                </svg>
            </a>

            <a href="{{ route('surgery.schedules.index', ['status' => 'In Progress']) }}" class="sw-kpi-card tone-purple">
                <div class="sw-kpi-icon tone-purple"><i class="bi bi-activity"></i></div>
                <div class="sw-kpi-body">
                    <div class="sw-kpi-label">In Progress</div>
                    <div class="sw-kpi-val">{{ number_format($stats['in_progress'] ?? 0) }}</div>
                    <div class="sw-kpi-sub">Active OR Cases</div>
                </div>
                <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                    <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12 L 110 36 L 0 36 Z" fill="rgba(124, 58, 237, 0.14)"/>
                    <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12" stroke="#7C3AED" stroke-width="1.6" fill="none"/>
                </svg>
            </a>

            <a href="#or-availability-section" class="sw-kpi-card tone-green">
                <div class="sw-kpi-icon tone-green"><i class="bi bi-door-open-fill"></i></div>
                <div class="sw-kpi-body">
                    <div class="sw-kpi-label">Available ORs</div>
                    <div class="sw-kpi-val">{{ number_format($stats['available_rooms'] ?? 0) }}</div>
                    <div class="sw-kpi-sub">Active Suites</div>
                </div>
                <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                    <path d="M0 30 Q 28 28, 50 20 T 85 15 T 110 8 L 110 36 L 0 36 Z" fill="rgba(22, 163, 74, 0.14)"/>
                    <path d="M0 30 Q 28 28, 50 20 T 85 15 T 110 8" stroke="#16A34A" stroke-width="1.6" fill="none"/>
                </svg>
            </a>

            <a href="#or-readiness-section" class="sw-kpi-card tone-emerald">
                <div class="sw-kpi-icon tone-emerald"><i class="bi bi-clipboard2-check-fill"></i></div>
                <div class="sw-kpi-body">
                    <div class="sw-kpi-label">Readiness Queue</div>
                    <div class="sw-kpi-val">{{ number_format($stats['cases_requiring_readiness'] ?? 0) }}</div>
                    <div class="sw-kpi-sub">Pending OR Prep</div>
                </div>
                <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                    <path d="M0 32 Q 25 25, 52 22 T 86 11 T 110 9 L 110 36 L 0 36 Z" fill="rgba(5, 150, 105, 0.15)"/>
                    <path d="M0 32 Q 25 25, 52 22 T 86 11 T 110 9" stroke="#059669" stroke-width="1.6" fill="none"/>
                </svg>
            </a>
        </div>

        {{-- ── Complete SORS Lifecycle & Audit Oversight Summary (Super Admin & Admin) ── --}}
        @if($isSuperAdmin || $isAdmin)
            <div class="sw-card">
                <div class="sw-card-header">
                    <div class="sw-card-header-left">
                        <div class="sw-section-icon"><i class="bi bi-shield-check"></i></div>
                        <div>
                            <h2 class="sw-card-title">SORS Lifecycle &amp; Audit Oversight Summary</h2>
                            <p class="sw-card-sub">
                                {{ $isSuperAdmin ? 'Read-only monitoring across clinical requests, OR schedules, postponements, delays, approvals, and emergency exceptions.' : 'Complete lifecycle metrics across clinical requests, OR schedules, and administrative approvals.' }}
                            </p>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        @if($isSuperAdmin)
                            <span class="sw-showing-pill">Monitoring &amp; Audit Only</span>
                        @endif
                        <a href="{{ route('surgery.monitoring') }}" class="sw-btn-outline" style="height: 32px;">
                            Open Full Audit Monitor <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
                <div class="p-3 px-4">
                    <div class="row g-2 mb-2">
                        <div class="col-6 col-md-4 col-xl">
                            <a href="{{ route('surgery.requests.index') }}" class="sw-mini-stat">
                                <div class="text-muted small">Total Requests</div>
                                <div class="fs-5 fw-bold" style="color: var(--sw-ink);">{{ number_format($stats['total_requests'] ?? 0) }}</div>
                            </a>
                        </div>
                        <div class="col-6 col-md-4 col-xl">
                            <a href="{{ route('surgery.requests.index', ['status' => 'Pending']) }}" class="sw-mini-stat">
                                <div class="text-muted small">Pending Requests</div>
                                <div class="fs-5 fw-bold text-warning-emphasis">{{ number_format($stats['pending_requests'] ?? 0) }}</div>
                            </a>
                        </div>
                        <div class="col-6 col-md-4 col-xl">
                            <a href="{{ route('surgery.requests.index', ['status' => 'Accepted']) }}" class="sw-mini-stat">
                                <div class="text-muted small">Accepted Requests</div>
                                <div class="fs-5 fw-bold text-success">{{ number_format($stats['accepted_requests'] ?? 0) }}</div>
                            </a>
                        </div>
                        <div class="col-6 col-md-4 col-xl">
                            <a href="{{ route('surgery.requests.index', ['status' => 'Rejected']) }}" class="sw-mini-stat">
                                <div class="text-muted small">Rejected Requests</div>
                                <div class="fs-5 fw-bold text-secondary">{{ number_format($stats['rejected_requests'] ?? 0) }}</div>
                            </a>
                        </div>
                        <div class="col-6 col-md-4 col-xl">
                            <a href="{{ route('surgery.monitoring', ['tab' => 'cancelled-requests']) }}" class="sw-mini-stat">
                                <div class="text-muted small">Cancelled Requests</div>
                                <div class="fs-5 fw-bold text-danger">{{ number_format($stats['cancelled_requests'] ?? 0) }}</div>
                            </a>
                        </div>
                        <div class="col-6 col-md-4 col-xl">
                            <a href="{{ route('surgery.schedules.index') }}" class="sw-mini-stat">
                                <div class="text-muted small">Total OR Schedules</div>
                                <div class="fs-5 fw-bold text-primary">{{ number_format($stats['total_schedules'] ?? 0) }}</div>
                            </a>
                        </div>
                        <div class="col-6 col-md-4 col-xl">
                            <a href="{{ route('surgery.schedules.index', ['approval_status' => 'Pending Approval']) }}" class="sw-mini-stat">
                                <div class="text-muted small">Pending Admin Approval</div>
                                <div class="fs-5 fw-bold text-info-emphasis">{{ number_format($stats['pending_approval'] ?? 0) }}</div>
                            </a>
                        </div>
                        <div class="col-6 col-md-4 col-xl">
                            <a href="{{ route('surgery.schedules.index', ['approval_status' => 'Approved']) }}" class="sw-mini-stat">
                                <div class="text-muted small">Approved Schedules</div>
                                <div class="fs-5 fw-bold text-success">{{ number_format($stats['approved_schedules'] ?? 0) }}</div>
                            </a>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6 col-md-4 col-xl">
                            <a href="{{ route('surgery.monitoring', ['tab' => 'postponements']) }}" class="sw-mini-stat">
                                <div class="text-muted small">Postponed Surgeries</div>
                                <div class="fs-5 fw-bold text-secondary">{{ number_format($stats['postponed_schedules'] ?? 0) }}</div>
                            </a>
                        </div>
                        <div class="col-6 col-md-4 col-xl">
                            <a href="{{ route('surgery.monitoring', ['tab' => 'postponements']) }}" class="sw-mini-stat">
                                <div class="text-muted small">Rescheduled Surgeries</div>
                                <div class="fs-5 fw-bold text-primary">{{ number_format($stats['rescheduled_schedules'] ?? 0) }}</div>
                            </a>
                        </div>
                        <div class="col-6 col-md-4 col-xl">
                            <a href="{{ route('surgery.monitoring', ['tab' => 'delays']) }}" class="sw-mini-stat">
                                <div class="text-muted small">Delayed Operations</div>
                                <div class="fs-5 fw-bold text-warning-emphasis">{{ number_format($stats['delayed_schedules'] ?? 0) }}</div>
                            </a>
                        </div>
                        <div class="col-6 col-md-4 col-xl">
                            <a href="{{ route('surgery.monitoring', ['tab' => 'cancelled-schedules']) }}" class="sw-mini-stat">
                                <div class="text-muted small">Cancelled OR Schedules</div>
                                <div class="fs-5 fw-bold text-danger">{{ number_format($stats['cancelled_schedules'] ?? 0) }}</div>
                            </a>
                        </div>
                        <div class="col-6 col-md-4 col-xl">
                            <a href="{{ route('surgery.schedules.index', ['status' => 'In Progress']) }}" class="sw-mini-stat">
                                <div class="text-muted small">In Progress</div>
                                <div class="fs-5 fw-bold text-primary">{{ number_format($stats['in_progress'] ?? 0) }}</div>
                            </a>
                        </div>
                        <div class="col-6 col-md-4 col-xl">
                            <a href="{{ route('surgery.schedules.index', ['status' => 'Completed']) }}" class="sw-mini-stat">
                                <div class="text-muted small">Completed Operations</div>
                                <div class="fs-5 fw-bold text-success">{{ number_format($stats['completed_schedules'] ?? $stats['completed'] ?? 0) }}</div>
                            </a>
                        </div>
                        <div class="col-12 col-md-8 col-xl-3">
                            <a href="{{ route('surgery.monitoring', ['tab' => 'emergency-overrides']) }}" class="sw-mini-stat {{ ($stats['emergency_overrides'] ?? 0) > 0 ? 'is-danger' : '' }}">
                                <div class="small {{ ($stats['emergency_overrides'] ?? 0) > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">
                                    <i class="bi bi-shield-exclamation me-1"></i>Emergency Starts Without Prior Admin Approval
                                </div>
                                <div class="fs-5 fw-bold text-danger">{{ number_format($stats['emergency_overrides'] ?? 0) }}</div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif

    {{-- ── 3. Master Queues Row (Requests Queue & Upcoming OR Master Schedule) ── --}}
    <div class="row g-3">
        @if(!$isOrStaffOnly)
            <div class="col-lg-6">
                <div class="sw-card h-100">
                    <div class="sw-card-header">
                        <div class="sw-card-header-left">
                            <div class="sw-section-icon is-rose"><i class="bi bi-file-earmark-medical-fill"></i></div>
                            <div>
                                <h2 class="sw-card-title">Surgery Requests Queue</h2>
                                <p class="sw-card-sub">Recent clinical surgery requests submitted by physicians</p>
                            </div>
                        </div>
                        @can('viewAny', \App\Models\SurgeryRequest::class)
                            <a href="{{ route('surgery.requests.index') }}" class="sw-btn-outline" style="height: 31px; font-size: 0.76rem;">
                                View All <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        @endcan
                    </div>
                    <div class="sw-table-scroll" style="max-height: 370px;">
                        <table class="sw-table">
                            <thead>
                                <tr>
                                    <th>Request No</th>
                                    <th>Patient</th>
                                    <th>Procedure</th>
                                    <th>Status</th>
                                    <th class="text-end">Inspect</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentRequests as $req)
                                    @php
                                        $reqPill = match ($req->status) {
                                            'Completed', 'Accepted' => 'sw-pill-green',
                                            'Scheduled'             => 'sw-pill-blue',
                                            'In Progress'           => 'sw-pill-amber',
                                            'Cancelled', 'Rejected' => 'sw-pill-red',
                                            default                 => 'sw-pill-amber',
                                        };
                                    @endphp
                                    <tr>
                                        <td>
                                            <a href="{{ route('surgery.requests.show', $req) }}" class="sw-txn-link">{{ $req->request_no }}</a>
                                        </td>
                                        <td class="fw-semibold">{{ $req->patient->last_name }}, {{ $req->patient->first_name }}</td>
                                        <td style="color: var(--sw-ink-secondary);">{{ $req->procedure_name ?? $req->surgery_type ?? 'General Surgery' }}</td>
                                        <td><span class="sw-pill {{ $reqPill }}">{{ $req->status }}</span></td>
                                        <td class="text-end">
                                            <a href="{{ route('surgery.requests.show', $req) }}" class="table-action-btn action-view" title="Open Surgery Request" aria-label="Open Surgery Request">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">No pending surgery requests.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <div class="{{ $isOrStaffOnly ? 'col-12' : 'col-lg-6' }}">
            <div class="sw-card h-100">
                <div class="sw-card-header">
                    <div class="sw-card-header-left">
                        <div class="sw-section-icon"><i class="bi bi-calendar-check-fill"></i></div>
                        <div>
                            <h2 class="sw-card-title">{{ $isOrStaffOnly ? 'Assigned OR Cases & Preparation Readiness' : 'Upcoming OR Master Schedule' }}</h2>
                            <p class="sw-card-sub">Active operating room assignments and preparation readiness</p>
                        </div>
                    </div>
                    @if(Route::has('surgery.schedules.index'))
                        <a href="{{ route('surgery.schedules.index') }}" class="sw-btn-outline" style="height: 31px; font-size: 0.76rem;">
                            View All <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    @endif
                </div>
                <div class="sw-table-scroll" style="max-height: 370px;">
                    <table class="sw-table">
                        <thead>
                            <tr>
                                <th>Schedule / OR</th>
                                <th>Patient / Procedure</th>
                                <th>Date &amp; Time</th>
                                <th>OR Readiness</th>
                                <th>Status</th>
                                <th class="text-end">Inspect</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($upcomingSchedules as $sch)
                                @php
                                    $rStatus = $sch->readiness_status ?? 'Pending Prep';
                                    $rPill   = $rStatus === 'Ready' ? 'sw-pill-green' : ($rStatus === 'Preparing' ? 'sw-pill-amber' : 'sw-pill-slate');
                                    $sPill   = $sch->status === 'Completed' ? 'sw-pill-green' : ($sch->status === 'Scheduled' ? 'sw-pill-blue' : 'sw-pill-amber');
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('surgery.schedules.show', $sch) }}" class="sw-txn-link">{{ $sch->schedule_no }}</a>
                                        <div style="font-size: 0.72rem; color: var(--sw-muted);">{{ $sch->operatingRoom->name ?? 'OR' }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $sch->surgeryRequest->patient->last_name ?? 'N/A' }}, {{ $sch->surgeryRequest->patient->first_name ?? '' }}</div>
                                        <div style="font-size: 0.72rem; color: var(--sw-muted);">{{ $sch->surgeryRequest->procedure_name ?? 'Procedure' }}</div>
                                    </td>
                                    <td class="text-nowrap" style="color: var(--sw-muted);">{{ $sch->scheduled_at?->format('M d, h:i A') ?? '—' }}</td>
                                    <td><span class="sw-pill {{ $rPill }}">{{ $rStatus }}</span></td>
                                    <td><span class="sw-pill {{ $sPill }}">{{ $sch->status }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('surgery.schedules.show', $sch) }}" class="table-action-btn action-view" title="View Schedule Details" aria-label="View Schedule Details">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        {{ $isOrStaffOnly ? 'No assigned surgical cases.' : 'No upcoming surgeries scheduled.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 4. Operational Metrics & Distribution Row ── --}}
    <div class="row g-3">
        <div class="col-md-4">
            <div class="sw-card h-100">
                <div class="sw-card-header">
                    <div class="sw-card-header-left">
                        <div class="sw-section-icon is-green"><i class="bi bi-pie-chart-fill"></i></div>
                        <div>
                            <h2 class="sw-card-title">Surgery Status Distribution</h2>
                            <p class="sw-card-sub">Pending, scheduled, completed &amp; cancelled</p>
                        </div>
                    </div>
                </div>
                <div class="p-3" style="height: 260px;">
                    <canvas id="surgStatusDonut"></canvas>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="sw-card h-100">
                <div class="sw-card-header">
                    <div class="sw-card-header-left">
                        <div class="sw-section-icon"><i class="bi bi-calendar-week-fill"></i></div>
                        <div>
                            <h2 class="sw-card-title">OR Utilization &amp; Schedule Overview</h2>
                            <p class="sw-card-sub">Operational workload snapshot and surgical completion rate</p>
                        </div>
                    </div>
                    <span class="sw-showing-pill">Today &amp; Upcoming</span>
                </div>
                <div class="p-4">
                    <div class="row g-3">
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3 text-center" style="background: #eff6ff; border: 1px solid #dbeafe;">
                                <div class="fs-3 fw-bold text-primary">{{ $stats['today_scheduled'] }}</div>
                                <div class="small text-muted mt-1">Today's OR Cases</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3 text-center" style="background: #fffbeb; border: 1px solid #fde68a;">
                                <div class="fs-3 fw-bold text-warning-emphasis">{{ $stats['upcoming_7d'] }}</div>
                                <div class="small text-muted mt-1">Next 7 Days</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3 text-center" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                                <div class="fs-3 fw-bold text-success">{{ $stats['completed'] }}</div>
                                <div class="small text-muted mt-1">Completed</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3 text-center" style="background: #fef2f2; border: 1px solid #fecaca;">
                                <div class="fs-3 fw-bold text-danger">{{ $stats['cancelled'] }}</div>
                                <div class="small text-muted mt-1">Cancelled</div>
                            </div>
                        </div>
                    </div>
                    @php $rate = $stats['total_requests'] > 0 ? round(($stats['completed'] / $stats['total_requests']) * 100) : 0; @endphp
                    <div class="mt-4">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="small fw-semibold text-muted">Surgical Completion Rate</span>
                            <span class="small fw-bold text-success">{{ $rate }}%</span>
                        </div>
                        <div class="progress" style="--completion-rate: {{ $rate }}%; height: 8px; border-radius: 999px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: var(--completion-rate);" aria-valuenow="{{ $rate }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 5. Role-Specific Analytics & Operational Panels ── --}}
    @if($isOrStaffOnly)
        <div class="row g-3">
            <div class="col-lg-5">
                <div class="sw-card h-100">
                    <div class="sw-card-header">
                        <div class="sw-card-header-left">
                            <div class="sw-section-icon is-amber"><i class="bi bi-pie-chart-fill"></i></div>
                            <div>
                                <h2 class="sw-card-title">Readiness Status Distribution</h2>
                                <p class="sw-card-sub">Pending Prep, Preparing &amp; Ready cases</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-3" style="height: 260px;">
                        <canvas id="surgReadinessChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="sw-card h-100">
                    <div class="sw-card-header">
                        <div class="sw-card-header-left">
                            <div class="sw-section-icon"><i class="bi bi-bar-chart-fill"></i></div>
                            <div>
                                <h2 class="sw-card-title">Weekly Assigned Workload</h2>
                                <p class="sw-card-sub">Assigned operating room procedures across the current week</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-3" style="height: 260px;">
                        <canvas id="surgWeeklyWorkloadChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="sw-card h-100">
                    <div class="sw-card-header">
                        <div class="sw-card-header-left">
                            <div class="sw-section-icon is-amber"><i class="bi bi-tools"></i></div>
                            <div>
                                <h2 class="sw-card-title">Cases Requiring Preparation</h2>
                                <p class="sw-card-sub">Pre-operative checklist and readiness queue</p>
                            </div>
                        </div>
                        <span class="sw-showing-pill">{{ ($casesRequiringPreparation ?? collect())->count() }} pending</span>
                    </div>
                    <div class="list-group list-group-flush">
                        @forelse($casesRequiringPreparation ?? [] as $prepCase)
                            <div class="list-group-item p-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold small">{{ $prepCase->schedule_no }} &bull; {{ $prepCase->operatingRoom->name ?? 'OR' }}</div>
                                    <div class="small text-muted">{{ $prepCase->surgeryRequest?->patient?->full_name ?? 'Patient' }} &bull; <span class="sw-pill sw-pill-slate">{{ $prepCase->readiness_status ?? 'Pending Prep' }}</span></div>
                                </div>
                                <a href="{{ route('surgery.schedules.show', $prepCase) }}" class="sw-btn-outline" style="height: 30px; font-size: 0.74rem;">Update Readiness</a>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted small">All assigned surgical cases are ready.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="sw-card h-100">
                    <div class="sw-card-header">
                        <div class="sw-card-header-left">
                            <div class="sw-section-icon is-teal"><i class="bi bi-clock-history"></i></div>
                            <div>
                                <h2 class="sw-card-title">Recent Readiness Updates</h2>
                                <p class="sw-card-sub">Latest OR preparation audit events</p>
                            </div>
                        </div>
                    </div>
                    <div class="list-group list-group-flush">
                        @forelse($recentSurgeryActivities ?? [] as $log)
                            <div class="list-group-item p-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <span class="fw-semibold small">{{ $log->action }}</span>
                                    <span class="small text-muted" style="font-size: 0.72rem;">{{ $log->logged_at?->diffForHumans() }}</span>
                                </div>
                                <div class="small text-muted">{{ Str::limit($log->description, 75) }}</div>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted small">No recent readiness updates logged.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="sw-card h-100">
                    <div class="sw-card-header">
                        <div class="sw-card-header-left">
                            <div class="sw-section-icon is-green"><i class="bi bi-graph-up-arrow"></i></div>
                            <div>
                                <h2 class="sw-card-title">Surgery Request Trend</h2>
                                <p class="sw-card-sub">Monthly surgery requests over time</p>
                            </div>
                        </div>
                        <select id="surgTrendPeriod" class="sw-select" style="width: auto; height: 31px;">
                            <option value="6">Last 6 Months</option>
                            <option value="12">Last 12 Months</option>
                        </select>
                    </div>
                    <div class="p-3" style="height: 260px;">
                        <canvas id="surgTrendChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="sw-card h-100">
                    <div class="sw-card-header">
                        <div class="sw-card-header-left">
                            <div class="sw-section-icon"><i class="bi bi-building-check"></i></div>
                            <div>
                                <h2 class="sw-card-title">Operating Room Utilization</h2>
                                <p class="sw-card-sub">Scheduled &amp; completed procedures per OR</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-3" style="height: 260px;">
                        <canvas id="surgOrUtilizationChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-4" id="or-availability-section">
                <div class="sw-card h-100">
                    <div class="sw-card-header">
                        <div class="sw-card-header-left">
                            <div class="sw-section-icon is-green"><i class="bi bi-door-open-fill"></i></div>
                            <div>
                                <h2 class="sw-card-title">Room Availability</h2>
                                <p class="sw-card-sub">Operating suite allocation status</p>
                            </div>
                        </div>
                        <span class="sw-pill sw-pill-green">{{ $stats['available_rooms'] ?? 0 }} Available</span>
                    </div>
                    <div class="list-group list-group-flush">
                        @forelse($operatingRooms ?? [] as $room)
                            <div class="list-group-item p-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold small">{{ $room->name }}</div>
                                    <div class="small text-muted">{{ $room->location ?? 'Surgical Suite' }} &bull; {{ $room->schedules_count ?? $room->total_cases_count ?? 0 }} Cases</div>
                                </div>
                                <span class="sw-pill {{ $room->is_active ? 'sw-pill-green' : 'sw-pill-red' }}">
                                    {{ $room->is_active ? 'Available' : 'In Use / Maintenance' }}
                                </span>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted small">No operating rooms configured.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-lg-4" id="or-readiness-section">
                <div class="sw-card h-100">
                    <div class="sw-card-header">
                        <div class="sw-card-header-left">
                            <div class="sw-section-icon is-amber"><i class="bi bi-clipboard2-check-fill"></i></div>
                            <div>
                                <h2 class="sw-card-title">OR Readiness Overview</h2>
                                <p class="sw-card-sub">Upcoming schedules requiring prep</p>
                            </div>
                        </div>
                        <span class="sw-pill sw-pill-amber">{{ ($casesRequiringReadiness ?? collect())->count() }} Pending</span>
                    </div>
                    <div class="list-group list-group-flush">
                        @forelse($casesRequiringReadiness ?? [] as $rCase)
                            <div class="list-group-item p-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold small">{{ $rCase->schedule_no }} &bull; {{ $rCase->operatingRoom->name ?? 'OR' }}</div>
                                    <div class="small text-muted">{{ $rCase->surgeryRequest?->patient?->full_name ?? 'Patient' }} &bull; {{ $rCase->readiness_status ?? 'Pending Prep' }}</div>
                                </div>
                                <a href="{{ route('surgery.schedules.show', $rCase) }}" class="sw-btn-outline" style="height: 28px; padding: 0 10px; font-size: 0.74rem;">View</a>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted small">All scheduled OR cases are marked Ready.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="sw-card h-100">
                    <div class="sw-card-header">
                        <div class="sw-card-header-left">
                            <div class="sw-section-icon is-teal"><i class="bi bi-clock-history"></i></div>
                            <div>
                                <h2 class="sw-card-title">Recent Scheduling Activities</h2>
                                <p class="sw-card-sub">Latest SORS audit trail entries</p>
                            </div>
                        </div>
                    </div>
                    <div class="list-group list-group-flush">
                        @forelse($recentSurgeryActivities ?? [] as $log)
                            <div class="list-group-item p-3">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <span class="fw-semibold small">{{ $log->action }}</span>
                                    <span class="small text-muted text-nowrap" style="font-size: 0.72rem;">{{ $log->logged_at?->diffForHumans() }}</span>
                                </div>
                                <div class="small text-muted">{{ Str::limit($log->description, 65) }}</div>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted small">No recent surgery scheduling activities logged.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

<script type="application/json" id="surg-chart-data">
    {"pending": {{ $stats['pending'] }}, "scheduled": {{ $stats['scheduled'] }}, "completed": {{ $stats['completed'] }}, "cancelled": {{ $stats['cancelled'] }}}
</script>
<script type="application/json" id="surg-trend-6m">@json($surgTrend6m)</script>
<script type="application/json" id="surg-trend-12m">@json($surgTrend12m)</script>
<script type="application/json" id="surg-or-utilization">@json($orUtilization ?? [])</script>
<script type="application/json" id="surg-readiness-breakdown">@json($readinessBreakdown ?? [])</script>
<script type="application/json" id="surg-weekly-workload">@json($weeklyAssignedWorkload ?? [])</script>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
    function initSurgChart() {
        if (typeof Chart === 'undefined' || typeof window.HIMSChart === 'undefined') return;
        const jsonEl = document.getElementById('surg-chart-data');
        const canvas = document.getElementById('surgStatusDonut');
        if (!jsonEl || !canvas) return;

        const _d = JSON.parse(jsonEl.textContent);
        const total = (_d.pending || 0) + (_d.scheduled || 0) + (_d.completed || 0) + (_d.cancelled || 0);

        if (total > 0) {
            window.HIMSChart.createDoughnutChart(
                canvas,
                ['Pending', 'Scheduled', 'Completed', 'Cancelled'],
                [_d.pending, _d.scheduled, _d.completed, _d.cancelled],
                ['#1d6feb', '#0f766e', '#15803d', '#dc2626']
            );
        } else {
            window.HIMSChart.createDoughnutChart(canvas, ['No Data'], [1], ['#94a3b8']);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSurgChart);
    } else {
        initSurgChart();
    }
})();
</script>
<script>
(function () {
    if (typeof window.HIMSChart === 'undefined') return;
    const t6  = JSON.parse(document.getElementById('surg-trend-6m').textContent);
    const t12 = JSON.parse(document.getElementById('surg-trend-12m').textContent);

    let surgTrendChart = null;
    function renderSurgTrend(data) {
        const ctx = document.getElementById('surgTrendChart');
        if (!ctx) return;
        if (surgTrendChart) { surgTrendChart.destroy(); surgTrendChart = null; }
        if (!data || data.length === 0) return;
        surgTrendChart = window.HIMSChart.createLineChart(ctx, 'Surgery Requests', data.map(d => d.label), data.map(d => d.total), 'requests');
    }
    renderSurgTrend(t6);
    const sel = document.getElementById('surgTrendPeriod');
    if (sel) sel.addEventListener('change', () => renderSurgTrend(sel.value === '12' ? t12 : t6));

    const orEl = document.getElementById('surg-or-utilization');
    const orCtx = document.getElementById('surgOrUtilizationChart');
    if (orEl && orCtx && typeof Chart !== 'undefined') {
        const orData = JSON.parse(orEl.textContent || '[]');
        if (orData.length > 0) {
            new Chart(orCtx, {
                type: 'bar',
                data: {
                    labels: orData.map(r => r.label),
                    datasets: [{
                        label: 'Scheduled Cases',
                        data: orData.map(r => r.count),
                        backgroundColor: 'rgba(29, 111, 235, 0.85)',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }
    }

    const rdyEl = document.getElementById('surg-readiness-breakdown');
    const rdyCtx = document.getElementById('surgReadinessChart');
    if (rdyEl && rdyCtx && typeof window.HIMSChart !== 'undefined') {
        const rdyData = JSON.parse(rdyEl.textContent || '[]');
        if (rdyData.some(r => r.count > 0)) {
            window.HIMSChart.createDoughnutChart(
                rdyCtx,
                rdyData.map(r => r.label),
                rdyData.map(r => r.count),
                ['#64748b', '#d97706', '#15803d']
            );
        }
    }

    const wkEl = document.getElementById('surg-weekly-workload');
    const wkCtx = document.getElementById('surgWeeklyWorkloadChart');
    if (wkEl && wkCtx && typeof Chart !== 'undefined') {
        const wkData = JSON.parse(wkEl.textContent || '[]');
        if (wkData.length > 0) {
            new Chart(wkCtx, {
                type: 'bar',
                data: {
                    labels: wkData.map(d => d.label),
                    datasets: [{
                        label: 'Assigned Cases',
                        data: wkData.map(d => d.count),
                        backgroundColor: 'rgba(29, 111, 235, 0.85)',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }
    }
})();
</script>
@endpush
