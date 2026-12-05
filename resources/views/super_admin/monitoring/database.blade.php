@extends('layouts.app')

@section('title', 'Database Monitoring')
@section('page-title', 'Super Admin — Database Monitoring (Read-Only)')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Database Monitoring</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    {{-- Header --}}
    <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #0f766e !important;">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-dark"><i class="bi bi-database-check me-2" style="color:#0f766e;"></i> DTCS Database Technical Monitor</h5>
                <p class="text-muted small mb-0">
                    Strictly read-only monitoring of database connectivity, engine metadata, storage footprint, and table distribution. No credentials are exposed and no destructive schema actions exist on this page.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-secondary border font-monospace">
                    {{ $db['from_cache'] ? 'Cached (30s)' : 'Live Read-Only Query' }} · {{ \Carbon\Carbon::parse($db['collected_at'])->format('M d, Y H:i:s') }}
                </span>
                <a href="{{ route('super-admin.monitoring.database', ['refresh' => 1]) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                    <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                </a>
            </div>
        </div>
    </div>

    @if($db['connection_error'])
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <i class="bi bi-exclamation-octagon-fill me-2"></i>
            <strong>Database Connection Error:</strong> {{ $db['connection_error'] }}
        </div>
    @endif

    {{-- Key Technical Indicators --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted fw-semibold">Connection Status</div>
                    <div class="mt-2">
                        <span class="badge {{ $db['connected'] ? 'bg-success text-white' : 'bg-danger text-white' }} px-3 py-2">
                            <i class="bi {{ $db['connected'] ? 'bi-check-circle' : 'bi-x-circle' }} me-1"></i>{{ $db['status'] }}
                        </span>
                    </div>
                    <div class="text-muted mt-2" style="font-size: 11px;">Probe latency: {{ $db['latency_ms'] !== null ? $db['latency_ms'] . ' ms' : '—' }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted fw-semibold">Database Name &amp; Engine</div>
                    <div class="fs-5 fw-bold text-dark mt-1 font-monospace">{{ $db['database_name'] }}</div>
                    <div class="text-muted mt-1" style="font-size: 11px;">Engine: {{ $db['engine'] }} · v{{ $db['server_version'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted fw-semibold">Total Database Size</div>
                    <div class="fs-4 fw-bold text-dark mt-1 font-monospace">
                        {{ $db['size_mb'] !== null ? number_format($db['size_mb'], 2) . ' MB' : 'Unavailable' }}
                    </div>
                    <div class="text-muted mt-1" style="font-size: 11px;">Tables: {{ $db['table_count'] ?? '—' }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted fw-semibold">Active / Peak Connections</div>
                    <div class="fs-4 fw-bold text-dark mt-1 font-monospace">
                        {{ $db['active_connections'] ?? '—' }} / {{ $db['max_used_conns'] ?? '—' }}
                    </div>
                    <div class="text-muted mt-1" style="font-size: 11px;">Aborted connects: {{ $db['aborted_connects'] ?? '—' }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Largest Tables (Read-Only) --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 fw-bold text-dark"><i class="bi bi-table me-2 text-primary"></i> Top 10 Tables by Storage Footprint</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-uppercase">
                                <tr>
                                    <th class="ps-3">Table Name</th>
                                    <th>Engine</th>
                                    <th class="text-end">Approx. Rows</th>
                                    <th class="pe-3 text-end">Size (MB)</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                @forelse($db['top_tables'] as $tbl)
                                    <tr>
                                        <td class="ps-3 font-monospace fw-semibold text-dark">{{ $tbl['table_name'] }}</td>
                                        <td><span class="badge bg-light text-secondary border">{{ $tbl['engine'] }}</span></td>
                                        <td class="text-end font-monospace">{{ number_format($tbl['table_rows']) }}</td>
                                        <td class="pe-3 text-end font-monospace fw-semibold">{{ number_format($tbl['size_mb'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">Table storage statistics are currently unavailable.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Recent Database Health Checks --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 fw-bold text-dark"><i class="bi bi-activity me-2 text-success"></i> Recent Database Connectivity Checks</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-uppercase">
                                <tr>
                                    <th class="ps-3">Time</th>
                                    <th>Subsystem</th>
                                    <th>DB Probe</th>
                                    <th class="pe-3 text-end">Latency</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                @forelse($db['recent_checks'] as $chk)
                                    <tr>
                                        <td class="ps-3 font-monospace text-muted">{{ $chk['checked_at'] ? \Carbon\Carbon::parse($chk['checked_at'])->format('M d H:i:s') : '—' }}</td>
                                        <td class="fw-semibold">{{ $chk['subsystem_code'] }}</td>
                                        <td>
                                            @if($chk['db_connected'])
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">OK</span>
                                            @else
                                                <span class="badge bg-danger text-white">Failed</span>
                                            @endif
                                        </td>
                                        <td class="pe-3 text-end font-monospace">{{ $chk['response_time_ms'] ? $chk['response_time_ms'] . ' ms' : '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">No recent database health checks logged yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
