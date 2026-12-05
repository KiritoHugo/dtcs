@extends('layouts.app')

@section('title', 'Subsystem Health Monitoring')
@section('page-title', 'Super Admin — Subsystem Health Monitoring')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Subsystem Health Monitoring</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    {{-- Header --}}
    <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #0f766e !important;">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-dark">
                    <i class="bi bi-heart-pulse me-2" style="color:#0f766e;"></i> DTCS Subsystem Health Monitoring
                </h5>
                <p class="text-muted small mb-0">
                    Technical availability, application layer verification, and database connectivity across LIS, RIS, PMS, SORS, and DNMS.
                    Monitoring is strictly read-only — clinical records and transactions are not accessible from this view.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-secondary border font-monospace">
                    {{ $overview['from_cache'] ? 'Cached (60s)' : 'Live Probe' }} · {{ \Carbon\Carbon::parse($overview['collected_at'])->format('M d, Y H:i:s') }}
                </span>
                <form method="POST" action="{{ route('super-admin.monitoring.subsystems.refresh') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3">
                        <i class="bi bi-arrow-clockwise me-1"></i> Run Live Health Check
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Summary Strip --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold">Monitored Subsystems</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ $overview['summary']['total'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold">Operational</div>
                    <div class="fs-4 fw-bold text-success mt-1">{{ $overview['summary']['operational'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold">Degraded</div>
                    <div class="fs-4 fw-bold text-warning mt-1">{{ $overview['summary']['degraded'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold">Unavailable / Unknown</div>
                    <div class="fs-4 fw-bold text-danger mt-1">{{ $overview['summary']['unavailable'] + $overview['summary']['unknown'] }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Subsystem Health Table --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 fw-bold text-dark"><i class="bi bi-hdd-network me-2 text-primary"></i> Live Subsystem Status Matrix</h6>
            <span class="small text-muted">Verifies routes, controller bindings, required schema tables, and read-only DB probes</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th class="ps-3">Subsystem</th>
                            <th>Availability Status</th>
                            <th>App Layer</th>
                            <th>Database</th>
                            <th>Latency</th>
                            <th>Last Successful Check</th>
                            <th>Last Detected Failure</th>
                            <th class="pe-3">Error / Diagnostics</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($overview['subsystems'] as $sub)
                            @php
                                $badge = match($sub['status']) {
                                    'Operational' => 'bg-success-subtle text-success border border-success-subtle',
                                    'Degraded'    => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                    'Unavailable' => 'bg-danger text-white',
                                    default       => 'bg-secondary-subtle text-secondary border',
                                };
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark">{{ $sub['name'] }}</div>
                                    <div class="text-muted font-monospace" style="font-size: 11px;">
                                        Code: {{ $sub['code'] }} · Tables verified: {{ $sub['tables_verified'] }}/{{ $sub['tables_required'] }}
                                    </div>
                                </td>
                                <td><span class="badge {{ $badge }}">{{ $sub['status'] }}</span></td>
                                <td>
                                    @if($sub['app_connected'])
                                        <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Connected</span>
                                    @else
                                        <span class="text-danger fw-semibold"><i class="bi bi-x-circle-fill me-1"></i>Unreachable</span>
                                    @endif
                                </td>
                                <td>
                                    @if($sub['db_connected'])
                                        <span class="text-success fw-semibold"><i class="bi bi-database-check me-1"></i>Verified</span>
                                    @else
                                        <span class="text-danger fw-semibold"><i class="bi bi-database-x me-1"></i>Failed</span>
                                    @endif
                                </td>
                                <td class="font-monospace">{{ $sub['response_time_ms'] !== null ? $sub['response_time_ms'] . ' ms' : '—' }}</td>
                                <td class="font-monospace text-muted">
                                    {{ $sub['last_successful_check'] ? \Carbon\Carbon::parse($sub['last_successful_check'])->format('M d, Y H:i:s') : 'None recorded' }}
                                </td>
                                <td class="font-monospace text-muted">
                                    {{ $sub['last_detected_failure'] ? \Carbon\Carbon::parse($sub['last_detected_failure'])->format('M d, Y H:i:s') : 'None' }}
                                </td>
                                <td class="pe-3">
                                    @if($sub['error_message'])
                                        <span class="text-danger">{{ $sub['error_message'] }}</span>
                                    @else
                                        <span class="text-muted">No active faults</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">No subsystem health checks available.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Recent Health Check Log --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 fw-bold text-dark"><i class="bi bi-clock-history me-2 text-secondary"></i> Recent Health Check History</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th class="ps-3">Checked At</th>
                            <th>Subsystem</th>
                            <th>Status</th>
                            <th>Latency</th>
                            <th class="pe-3">Notes / Error</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($recentChecks as $chk)
                            <tr>
                                <td class="ps-3 font-monospace text-muted">{{ $chk->checked_at?->format('M d, Y H:i:s') ?? '—' }}</td>
                                <td class="fw-semibold">{{ $chk->subsystem_code }} — {{ $chk->subsystem_name }}</td>
                                <td>
                                    <span class="badge {{ $chk->status === 'Operational' ? 'bg-success-subtle text-success border border-success-subtle' : ($chk->status === 'Degraded' ? 'bg-warning-subtle text-warning-emphasis border' : 'bg-danger text-white') }}">
                                        {{ $chk->status }}
                                    </span>
                                </td>
                                <td class="font-monospace">{{ $chk->response_time_ms ? $chk->response_time_ms . ' ms' : '—' }}</td>
                                <td class="pe-3 text-muted">{{ $chk->error_message ?: 'All checks passed' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">No historical health checks recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
