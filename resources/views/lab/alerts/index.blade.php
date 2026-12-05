@extends('layouts.app')
@section('title', 'Critical Alerts')
@section('page-title', 'Laboratory Critical Alerts Queue')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.dashboard') }}">LIS</a></li>
    <li class="breadcrumb-item active">Critical Alerts</li>
@endsection

@section('content')
@php
    $canVerify = auth()->user()?->hasRole('med-tech') && auth()->user()->hasPermission('lis.results.verify');
    $canNotify = auth()->user()?->hasRole('med-tech') && (auth()->user()->hasPermission('lis.alerts.manage') || auth()->user()->hasPermission('lis.results.enter'));
@endphp

{{-- Page Header Bar --}}
<div class="pms-top-bar">
    <div class="pms-top-left">
        <div class="pms-top-icon" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); box-shadow: 0 4px 10px rgba(220, 38, 38, 0.22);"><i class="bi bi-exclamation-octagon"></i></div>
        <div>
            <h1 class="pms-top-title">Laboratory Critical Alerts Queue</h1>
            <p class="pms-top-sub">Urgent critical-value findings requiring authorized verification, physician notification, and separate acknowledgement</p>
        </div>
    </div>
</div>

{{-- Pastel KPI Summary Strip --}}
<div class="pms-kpi-grid pms-kpi-grid-4">
    <div class="pms-kpi-card tone-blue">
        <div>
            <div class="pms-kpi-icon tone-blue"><i class="bi bi-bell-fill"></i></div>
            <div class="pms-kpi-label">Total Critical Alerts</div>
            <div class="pms-kpi-value">{{ number_format($summary['total']) }}</div>
        </div>
        <span class="pms-kpi-link tone-blue">All Logged Findings</span>
    </div>
    <div class="pms-kpi-card tone-amber">
        <div>
            <div class="pms-kpi-icon tone-amber"><i class="bi bi-shield-exclamation"></i></div>
            <div class="pms-kpi-label">Pending Verification</div>
            <div class="pms-kpi-value">{{ number_format($summary['pending_verif']) }}</div>
        </div>
        <span class="pms-kpi-link tone-amber">Awaiting Verifier</span>
    </div>
    <div class="pms-kpi-card tone-red">
        <div>
            <div class="pms-kpi-icon tone-red"><i class="bi bi-telephone-outbound-fill"></i></div>
            <div class="pms-kpi-label">Pending Notification</div>
            <div class="pms-kpi-value">{{ number_format($summary['pending_notif']) }}</div>
        </div>
        <span class="pms-kpi-link tone-red">Immediate Outreach</span>
    </div>
    <div class="pms-kpi-card tone-green">
        <div>
            <div class="pms-kpi-icon tone-green"><i class="bi bi-check2-all"></i></div>
            <div class="pms-kpi-label">Notified / Acknowledged</div>
            <div class="pms-kpi-value">{{ number_format($summary['notified']) }} / {{ number_format($summary['acknowledged']) }}</div>
        </div>
        <span class="pms-kpi-link tone-green">Closed-Loop Tracking</span>
    </div>
</div>

<div class="alert alert-light border d-flex align-items-center gap-2 small mb-3">
    <i class="bi bi-shield-exclamation text-danger fs-5"></i>
    <div>
        <strong>Clinical Governance:</strong> Alerts are generated strictly from approved hospital laboratory critical thresholds. Result verification requires authorized personnel (<code>lis.results.verify</code>), and physician acknowledgement is recorded separately from notification.
    </div>
</div>

{{-- Alerts Table --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <form method="GET" action="{{ route('lab.alerts.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search alert ID, request, patient, test…" style="max-width: 240px;">
            <select name="alert_level" class="form-select form-select-sm" style="max-width: 155px;" onchange="this.form.submit()">
                <option value="">All Levels</option>
                <option value="Critical High" {{ request('alert_level') === 'Critical High' ? 'selected' : '' }}>Critical High</option>
                <option value="Critical Low" {{ request('alert_level') === 'Critical Low' ? 'selected' : '' }}>Critical Low</option>
            </select>
            <select name="verification_status" class="form-select form-select-sm" style="max-width: 165px;" onchange="this.form.submit()">
                <option value="">All Verification</option>
                <option value="Pending" {{ request('verification_status') === 'Pending' ? 'selected' : '' }}>Pending</option>
                <option value="Verified" {{ request('verification_status') === 'Verified' ? 'selected' : '' }}>Verified</option>
            </select>
            <select name="notification_status" class="form-select form-select-sm" style="max-width: 175px;" onchange="this.form.submit()">
                <option value="">All Notification</option>
                <option value="Pending" {{ request('notification_status') === 'Pending' ? 'selected' : '' }}>Pending</option>
                <option value="Notified" {{ request('notification_status') === 'Notified' ? 'selected' : '' }}>Notified</option>
                <option value="Acknowledged" {{ request('notification_status') === 'Acknowledged' ? 'selected' : '' }}>Acknowledged</option>
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
            @if(request()->hasAny(['search', 'alert_level', 'verification_status', 'notification_status']))
                <a href="{{ route('lab.alerts.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
            @endif
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Alert ID</th>
                        <th>Patient</th>
                        <th>Request No.</th>
                        <th>Test</th>
                        <th>Result</th>
                        <th>Unit</th>
                        <th>Alert Level</th>
                        <th>Verification Status</th>
                        <th>Notification Status</th>
                        <th>Date &amp; Time</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($alerts as $alert)
                        <tr>
                            <td class="font-monospace fw-semibold">
                                <a href="{{ route('lab.alerts.show', $alert) }}" class="text-decoration-none">{{ $alert->alert_no }}</a>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $alert->patient?->full_name ?? 'Unknown' }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $alert->patient?->patient_no }}</div>
                            </td>
                            <td class="font-monospace">
                                @if($alert->labRequest)
                                    <a href="{{ route('lab.requests.show', $alert->labRequest) }}">{{ $alert->labRequest->request_no }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $alert->labTest?->name ?? 'Test' }}</div>
                                <div class="text-muted" style="font-size: 0.7rem;">Limit: {{ $alert->critical_threshold }}</div>
                            </td>
                            <td class="fw-bold text-danger font-monospace">{{ $alert->result_value }}</td>
                            <td>{{ $alert->unit ?: '—' }}</td>
                            <td>
                                <span class="badge bg-danger">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $alert->alert_level }}
                                </span>
                            </td>
                            <td><span class="badge {{ $alert->verification_badge_class }}">{{ $alert->verification_status }}</span></td>
                            <td><span class="badge {{ $alert->notification_badge_class }}">{{ $alert->notification_status }}</span></td>
                            <td class="text-nowrap">{{ $alert->detected_at?->format('M d, Y H:i') }}</td>
                            <td class="text-end text-nowrap">
                                <x-kebab-menu label="Actions for {{ $alert->alert_no }}">
                                    <li>
                                        <a href="{{ route('lab.alerts.show', $alert) }}" class="dropdown-item">
                                            <i class="bi bi-eye text-primary"></i> View Details
                                        </a>
                                    </li>
                                    @if($canVerify && $alert->verification_status === 'Pending')
                                        <li>
                                            <form method="POST" action="{{ route('lab.alerts.verify', $alert) }}">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="dropdown-item text-success" data-confirm="Verify critical result for {{ $alert->alert_no }}?">
                                                    <i class="bi bi-check-circle"></i> Verify Critical Result
                                                </button>
                                            </form>
                                        </li>
                                    @endif
                                    @if($canNotify && $alert->notification_status !== 'Acknowledged')
                                        <li>
                                            <a href="{{ route('lab.alerts.show', $alert) }}#notify-panel" class="dropdown-item text-danger">
                                                <i class="bi bi-bell-fill"></i> Record Notification
                                            </a>
                                        </li>
                                    @endif
                                </x-kebab-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-5 text-muted">
                                <i class="bi bi-shield-check fs-2 d-block mb-2 text-success opacity-75"></i>
                                No critical alerts match the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($alerts->hasPages())
        <div class="card-footer bg-white">{{ $alerts->links() }}</div>
    @endif
</div>
@endsection
