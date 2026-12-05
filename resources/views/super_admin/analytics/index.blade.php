@extends('layouts.app')

@section('title', 'System Analytics')
@section('page-title', 'Super Admin — System Analytics')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">System Analytics</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    {{-- Header & Date Range Filter --}}
    <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #0f766e !important;">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h5 class="fw-bold mb-1 text-dark"><i class="bi bi-graph-up-arrow me-2" style="color:#0f766e;"></i> DTCS Platform System Analytics</h5>
                    <p class="text-muted small mb-0">
                        Database-backed platform usage, authentication trends, subsystem availability, integration outcomes, and error telemetry for <strong>{{ $analytics['window']['label'] }}</strong>.
                    </p>
                </div>
                <div class="btn-group btn-group-sm" role="group" aria-label="Quick reporting period">
                    <a href="{{ route('super-admin.analytics.index', ['range' => 'today']) }}" class="btn {{ $analytics['window']['range'] === 'today' ? 'btn-primary' : 'btn-outline-secondary' }}">Today</a>
                    <a href="{{ route('super-admin.analytics.index', ['range' => '7d']) }}" class="btn {{ $analytics['window']['range'] === '7d' ? 'btn-primary' : 'btn-outline-secondary' }}">Last 7 Days</a>
                    <a href="{{ route('super-admin.analytics.index', ['range' => '30d']) }}" class="btn {{ $analytics['window']['range'] === '30d' ? 'btn-primary' : 'btn-outline-secondary' }}">Last 30 Days</a>
                </div>
            </div>

            <form method="GET" action="{{ route('super-admin.analytics.index') }}" class="row g-2 align-items-end small">
                <input type="hidden" name="range" value="custom">
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-1">Custom Date From</label>
                    <input type="date" name="date_from" value="{{ $analytics['window']['date_from'] }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-1">Custom Date To</label>
                    <input type="date" name="date_to" value="{{ $analytics['window']['date_to'] }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Apply Range</button>
                </div>
            </form>
        </div>
    </div>

    {{-- A. System Overview Cards (Real DB-Backed) --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted fw-semibold">Total Registered System Accounts</div>
                    <div class="fs-3 fw-bold text-dark mt-1 font-monospace">{{ number_format($analytics['overview']['total_accounts']) }}</div>
                    <div class="text-muted mt-1" style="font-size: 11px;">Registered DTCS user accounts</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted fw-semibold">Active Users ({{ $analytics['window']['label'] }})</div>
                    <div class="fs-3 fw-bold text-primary mt-1 font-monospace">{{ number_format($analytics['overview']['active_users_period']) }}</div>
                    <div class="text-muted mt-1" style="font-size: 11px;">
                        Unique users active in period · Live sessions (15m): <strong>{{ $analytics['overview']['active_sessions_now'] }}</strong>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted fw-semibold">Subsystem Availability</div>
                    <div class="fs-3 fw-bold {{ $analytics['overview']['subsystems_operational'] === $analytics['overview']['subsystems_total'] ? 'text-success' : 'text-warning' }} mt-1 font-monospace">
                        {{ $analytics['overview']['subsystems_operational'] }} / {{ $analytics['overview']['subsystems_total'] }}
                    </div>
                    <div class="text-muted mt-1" style="font-size: 11px;">Confirmed operational subsystems</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted fw-semibold">System Errors ({{ $analytics['window']['label'] }})</div>
                    <div class="fs-3 fw-bold {{ $analytics['overview']['system_errors'] > 0 ? 'text-danger' : 'text-success' }} mt-1 font-monospace">
                        {{ number_format($analytics['overview']['system_errors']) }}
                    </div>
                    <div class="text-muted mt-1" style="font-size: 11px;">
                        HTTP 4xx/5xx: {{ $analytics['overview']['http_errors'] }} · Critical/Failed Audits: {{ $analytics['overview']['audit_failures'] }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- B. Login Activity Statistics & Charts --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 fw-bold text-dark"><i class="bi bi-shield-lock me-2 text-primary"></i> Login Activity Trends</h6>
                    <div class="small text-muted">
                        Success: <strong class="text-success">{{ $analytics['login']['successful'] }}</strong> ·
                        Failed: <strong class="text-danger">{{ $analytics['login']['failed'] }}</strong> ·
                        Logouts: <strong>{{ $analytics['login']['logouts'] }}</strong> ·
                        Locks: <strong class="text-warning">{{ $analytics['login']['account_locks'] }}</strong>
                    </div>
                </div>
                <div class="card-body">
                    <div style="height: 260px;">
                        <canvas id="saLoginTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 fw-bold text-dark"><i class="bi bi-bar-chart me-2 text-danger"></i> Error &amp; Auth Breakdown</h6>
                </div>
                <div class="card-body">
                    <div style="height: 260px;">
                        <canvas id="saErrorBreakdownChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- C. Subsystem Usage & Availability + F. Database Summary --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 fw-bold text-dark"><i class="bi bi-grid-3x3-gap me-2 text-primary"></i> Subsystem Availability &amp; Activity</h6>
                    <a href="{{ route('super-admin.monitoring.subsystems') }}" class="btn btn-sm btn-outline-secondary py-0 px-2">Health Details</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-uppercase">
                                <tr>
                                    <th class="ps-3">Subsystem</th>
                                    <th>Current Status</th>
                                    <th class="text-end">Window Availability</th>
                                    <th class="pe-3 text-end">Recorded Volume</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                @foreach($analytics['subsystems']['items'] as $sub)
                                    <tr>
                                        <td class="ps-3 fw-semibold text-dark">{{ $sub['name'] }}</td>
                                        <td>
                                            <span class="badge {{ $sub['status'] === 'Operational' ? 'bg-success-subtle text-success border border-success-subtle' : ($sub['status'] === 'Degraded' ? 'bg-warning-subtle text-warning-emphasis border' : 'bg-danger text-white') }}">
                                                {{ $sub['status'] }}
                                            </span>
                                        </td>
                                        <td class="text-end font-monospace">
                                            {{ $sub['availability_pct'] !== null ? number_format($sub['availability_pct'], 1) . '%' : 'No checks in period' }}
                                        </td>
                                        <td class="pe-3 text-end font-monospace fw-semibold">{{ number_format($sub['activity_count']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 fw-bold text-dark"><i class="bi bi-database me-2 text-success"></i> Database Indicators (Summary)</h6>
                    <a href="{{ route('super-admin.monitoring.database') }}" class="btn btn-sm btn-outline-secondary py-0 px-2">Full Monitor</a>
                </div>
                <div class="card-body small">
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="text-muted">Status</div>
                            <div class="fw-bold {{ $analytics['database']['connected'] ? 'text-success' : 'text-danger' }}">{{ $analytics['database']['status'] }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted">Engine / Version</div>
                            <div class="fw-semibold font-monospace">{{ $analytics['database']['engine'] }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted">Size / Tables</div>
                            <div class="fw-semibold font-monospace">
                                {{ $analytics['database']['size_mb'] !== null ? number_format($analytics['database']['size_mb'], 2) . ' MB' : '—' }}
                                ({{ $analytics['database']['table_count'] ?? '—' }} tables)
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted">Probe Latency</div>
                            <div class="fw-semibold font-monospace">{{ $analytics['database']['latency_ms'] !== null ? $analytics['database']['latency_ms'] . ' ms' : '—' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- D. API Integration Statistics --}}
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 fw-bold text-dark"><i class="bi bi-plug me-2 text-primary"></i> API Integration Statistics</h6>
                    <a href="{{ route('super-admin.monitoring.integrations') }}" class="btn btn-sm btn-outline-secondary py-0 px-2">Monitor</a>
                </div>
                <div class="card-body small">
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="text-muted">Successful API Requests</div>
                            <div class="fs-5 fw-bold text-success font-monospace">{{ number_format($analytics['integrations']['successful_requests']) }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted">Failed API Requests</div>
                            <div class="fs-5 fw-bold text-danger font-monospace">{{ number_format($analytics['integrations']['failed_requests']) }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted">Sync Failures</div>
                            <div class="fw-bold font-monospace">{{ number_format($analytics['integrations']['sync_failures']) }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted">Last Sync / Ack</div>
                            <div class="font-monospace text-muted">
                                {{ $analytics['integrations']['last_sync_at'] ? \Carbon\Carbon::parse($analytics['integrations']['last_sync_at'])->format('M d, H:i') : 'None recorded' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- E. Recent Sanitized System Errors --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 fw-bold text-dark"><i class="bi bi-exclamation-octagon me-2 text-danger"></i> Recent Recorded HTTP / System Errors</h6>
            <span class="small text-muted">4xx: {{ $analytics['errors']['http_4xx'] }} · 5xx: {{ $analytics['errors']['http_5xx'] }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th class="ps-3">Recorded At</th>
                            <th>Category</th>
                            <th>HTTP</th>
                            <th class="pe-3">Sanitized Summary</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($analytics['errors']['recent'] as $err)
                            <tr>
                                <td class="ps-3 font-monospace text-muted">{{ $err['recorded_at'] ? \Carbon\Carbon::parse($err['recorded_at'])->format('M d, Y H:i:s') : '—' }}</td>
                                <td><span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $err['category'] }}</span></td>
                                <td class="font-monospace fw-bold">{{ $err['status_code'] }}</td>
                                <td class="pe-3 text-dark">{{ $err['message'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">No HTTP 4xx/5xx application errors recorded in the selected date range.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    const loginTrend = @json($analytics['login']['trend']);
    const loginCtx = document.getElementById('saLoginTrendChart');
    if (loginCtx) {
        new Chart(loginCtx, {
            type: 'line',
            data: {
                labels: loginTrend.map(r => r.label),
                datasets: [
                    {
                        label: 'Successful Logins',
                        data: loginTrend.map(r => r.success),
                        borderColor: '#0f766e',
                        backgroundColor: 'rgba(15, 118, 110, 0.12)',
                        tension: 0.35,
                        fill: true
                    },
                    {
                        label: 'Failed Logins / OTP',
                        data: loginTrend.map(r => r.failed),
                        borderColor: '#b91c1c',
                        backgroundColor: 'rgba(185, 28, 28, 0.10)',
                        tension: 0.35,
                        fill: false
                    },
                    {
                        label: 'Logouts',
                        data: loginTrend.map(r => r.logout),
                        borderColor: '#475569',
                        tension: 0.35,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    const errCtx = document.getElementById('saErrorBreakdownChart');
    if (errCtx) {
        new Chart(errCtx, {
            type: 'bar',
            data: {
                labels: ['Success Logins', 'Failed Logins', 'Account Locks', 'HTTP 4xx', 'HTTP 5xx'],
                datasets: [{
                    label: 'Events',
                    data: [
                        {{ (int) $analytics['login']['successful'] }},
                        {{ (int) $analytics['login']['failed'] }},
                        {{ (int) $analytics['login']['account_locks'] }},
                        {{ (int) $analytics['errors']['http_4xx'] }},
                        {{ (int) $analytics['errors']['http_5xx'] }}
                    ],
                    backgroundColor: ['#0f766e', '#b45309', '#b91c1c', '#475569', '#991b1b'],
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
});
</script>
@endpush
