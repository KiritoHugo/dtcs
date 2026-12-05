@extends('layouts.app')

@section('title', 'Integration Monitoring')
@section('page-title', 'Super Admin — Integration Monitoring')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Integration Monitoring</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    {{-- Header --}}
    <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #0f172a !important;">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-dark"><i class="bi bi-plug me-2 text-primary"></i> External System &amp; API Integration Monitor</h5>
                <p class="text-muted small mb-0">
                    Tracks actual DTCS external interfaces and subsystem integration boundaries. API keys and authentication secrets are never displayed. Connectivity probes are strictly read-only and never submit duplicate transactions.
                </p>
            </div>
            <span class="badge bg-light text-secondary border font-monospace">
                Collected {{ \Carbon\Carbon::parse($overview['collected_at'])->format('M d, Y H:i:s') }}
            </span>
        </div>
    </div>

    {{-- Summary Strip --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm"><div class="card-body py-3">
                <div class="small text-muted fw-semibold">Registered Integrations</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $overview['summary']['total'] }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm"><div class="card-body py-3">
                <div class="small text-muted fw-semibold">Connected / Configured</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ $overview['summary']['connected'] }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm"><div class="card-body py-3">
                <div class="small text-muted fw-semibold">Degraded / Error</div>
                <div class="fs-4 fw-bold text-danger mt-1">{{ $overview['summary']['degraded'] }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm"><div class="card-body py-3">
                <div class="small text-muted fw-semibold">Pending External Contract</div>
                <div class="fs-4 fw-bold text-warning mt-1">{{ $overview['summary']['pending_contract'] }}</div>
            </div></div>
        </div>
    </div>

    {{-- Integrations Table --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 fw-bold text-dark"><i class="bi bi-diagram-2 me-2 text-primary"></i> Active &amp; Staged DTCS Integrations</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th class="ps-3">Integration</th>
                            <th>Type &amp; Endpoint Host</th>
                            <th>Status</th>
                            <th>HTTP Status</th>
                            <th>Last Success / Sync</th>
                            <th>Transactions</th>
                            <th class="pe-3 text-end">Connectivity Check</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @foreach($overview['integrations'] as $int)
                            @php
                                $badge = match($int['status_code']) {
                                    'connected'        => 'bg-success-subtle text-success border border-success-subtle',
                                    'degraded', 'error'=> 'bg-danger text-white',
                                    'pending_contract' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                    default            => 'bg-secondary-subtle text-secondary border',
                                };
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark">{{ $int['name'] }}</div>
                                    <div class="text-muted" style="font-size: 11px;">Subsystem: {{ $int['subsystem'] }} · {{ $int['sync_status'] }}</div>
                                </td>
                                <td>
                                    <div class="text-dark">{{ $int['type'] }}</div>
                                    <div class="font-monospace text-muted" style="font-size: 11px;">{{ $int['endpoint_host'] }}</div>
                                </td>
                                <td><span class="badge {{ $badge }}">{{ $int['status_label'] }}</span></td>
                                <td class="font-monospace">
                                    {{ $int['last_http_status'] !== null ? 'HTTP ' . $int['last_http_status'] : '—' }}
                                </td>
                                <td class="font-monospace text-muted">
                                    <div>OK: {{ $int['last_success_at'] ? \Carbon\Carbon::parse($int['last_success_at'])->format('M d, H:i') : 'None' }}</div>
                                    @if($int['last_failure_at'])
                                        <div class="text-danger">Fail: {{ \Carbon\Carbon::parse($int['last_failure_at'])->format('M d, H:i') }}</div>
                                    @endif
                                </td>
                                <td class="font-monospace">
                                    <span class="text-success">{{ $int['metrics']['acknowledged'] }} ok</span> ·
                                    <span class="{{ $int['metrics']['failed'] > 0 ? 'text-danger fw-bold' : 'text-muted' }}">{{ $int['metrics']['failed'] }} err</span> ·
                                    <span class="text-muted">{{ $int['metrics']['pending'] }} pend</span>
                                </td>
                                <td class="pe-3 text-end">
                                    @if($int['can_probe'])
                                        <form method="POST" action="{{ route('super-admin.monitoring.integrations.pms-probe') }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                <i class="bi bi-broadcast me-1"></i> Test Read-Only Probe
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted small">Awaiting External API</span>
                                    @endif
                                </td>
                            </tr>
                            @if($int['last_error'])
                                <tr class="table-light">
                                    <td colspan="7" class="ps-4 py-2 text-danger small">
                                        <i class="bi bi-exclamation-triangle me-1"></i> <strong>Latest Sanitized Error:</strong> {{ $int['last_error'] }}
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Recent Integration Errors --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 fw-bold text-dark"><i class="bi bi-bug me-2 text-danger"></i> Recent Integration Errors (Sanitized)</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th class="ps-3">Occurred At</th>
                            <th>Integration</th>
                            <th>Reference</th>
                            <th>HTTP</th>
                            <th class="pe-3">Sanitized Error Detail</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($overview['recent_errors'] as $err)
                            <tr>
                                <td class="ps-3 font-monospace text-muted">{{ $err['occurred_at'] ? \Carbon\Carbon::parse($err['occurred_at'])->format('M d, Y H:i:s') : '—' }}</td>
                                <td class="fw-semibold">{{ $err['integration'] }}</td>
                                <td class="font-monospace">{{ $err['reference'] }}</td>
                                <td class="font-monospace">{{ $err['http_status'] ?? '—' }}</td>
                                <td class="pe-3 text-danger">{{ $err['message'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">No recent integration errors recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
