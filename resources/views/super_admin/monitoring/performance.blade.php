@extends('layouts.app')

@section('title', 'System Performance')
@section('page-title', 'Super Admin — System Performance')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">System Performance</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    {{-- Header --}}
    <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #0f172a !important;">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-dark"><i class="bi bi-cpu me-2 text-primary"></i> Application Performance &amp; Resource Telemetry</h5>
                <p class="text-muted small mb-0">
                    Real-time metrics collected from DTCS HTTP middleware, PHP runtime, filesystem storage, and queue backends. Unavailable OS metrics are explicitly labeled rather than fabricated.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-secondary border font-monospace">
                    {{ $metrics['from_cache'] ? 'Cached (30s)' : 'Fresh' }} · {{ \Carbon\Carbon::parse($metrics['collected_at'])->format('M d, Y H:i:s') }}
                </span>
                <a href="{{ route('super-admin.monitoring.performance', ['refresh' => 1]) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                    <i class="bi bi-arrow-clockwise me-1"></i> Refresh Metrics
                </a>
            </div>
        </div>
    </div>

    {{-- Top Performance KPIs --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted fw-semibold">Avg Application Response ({{ $metrics['window_label'] }})</div>
                    <div class="fs-4 fw-bold text-dark mt-1 font-monospace">
                        {{ $metrics['http']['avg_response_ms'] !== null ? $metrics['http']['avg_response_ms'] . ' ms' : 'No samples' }}
                    </div>
                    <div class="text-muted mt-1" style="font-size: 11px;">
                        Peak: {{ $metrics['http']['max_response_ms'] !== null ? $metrics['http']['max_response_ms'] . ' ms' : '—' }} · Source: HTTP Telemetry
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted fw-semibold">Request Volume ({{ $metrics['window_label'] }})</div>
                    <div class="fs-4 fw-bold text-dark mt-1 font-monospace">{{ number_format($metrics['http']['request_count']) }}</div>
                    <div class="text-muted mt-1" style="font-size: 11px;">Recorded HTTP requests (excluding static assets)</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted fw-semibold">HTTP Error Rate ({{ $metrics['window_label'] }})</div>
                    <div class="fs-4 fw-bold {{ ($metrics['http']['error_rate_pct'] ?? 0) > 5 ? 'text-danger' : 'text-success' }} mt-1 font-monospace">
                        {{ $metrics['http']['error_rate_pct'] !== null ? number_format($metrics['http']['error_rate_pct'], 2) . '%' : 'Unavailable' }}
                    </div>
                    <div class="text-muted mt-1" style="font-size: 11px;">
                        4xx: {{ $metrics['http']['error_4xx_count'] }} · 5xx: {{ $metrics['http']['error_5xx_count'] }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted fw-semibold">Service Uptime</div>
                    <div class="fs-4 fw-bold text-dark mt-1 font-monospace">{{ $metrics['uptime']['formatted'] }}</div>
                    <div class="text-muted mt-1" style="font-size: 11px;">{{ $metrics['uptime']['source'] }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Resource Utilization Cards --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 fw-bold text-dark"><i class="bi bi-speedometer me-2 text-primary"></i> Server CPU Utilization</h6>
                </div>
                <div class="card-body small">
                    @if($metrics['cpu']['available'])
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Load Average (1m / 5m / 15m)</span>
                            <span class="fw-bold font-monospace">{{ $metrics['cpu']['load_1m'] }} / {{ $metrics['cpu']['load_5m'] }} / {{ $metrics['cpu']['load_15m'] }}</span>
                        </div>
                    @else
                        <div class="alert alert-secondary py-2 px-3 mb-2 small">
                            <i class="bi bi-info-circle me-1"></i> <strong>Metric Unavailable:</strong> {{ $metrics['cpu']['note'] }}
                        </div>
                    @endif
                    <div class="text-muted" style="font-size: 11px;">Source: {{ $metrics['cpu']['source'] }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 fw-bold text-dark"><i class="bi bi-memory me-2 text-info"></i> PHP Process Memory</h6>
                </div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Current / Peak</span>
                        <span class="fw-bold font-monospace">{{ $metrics['memory']['used_mb'] }} MB / {{ $metrics['memory']['peak_mb'] }} MB</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Configured Limit</span>
                        <span class="font-monospace">{{ $metrics['memory']['limit_raw'] }}</span>
                    </div>
                    @if($metrics['memory']['percent'] !== null)
                        <div class="progress mb-2" style="height: 8px;">
                            <div class="progress-bar bg-primary" style="width: {{ min(100, $metrics['memory']['percent']) }}%"></div>
                        </div>
                    @endif
                    <div class="text-muted" style="font-size: 11px;">Source: {{ $metrics['memory']['source'] }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 fw-bold text-dark"><i class="bi bi-hdd me-2 text-success"></i> Storage &amp; Queue Status</h6>
                </div>
                <div class="card-body small">
                    @if($metrics['storage']['available'])
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Disk Used / Total</span>
                            <span class="fw-bold font-monospace">{{ $metrics['storage']['used_gb'] }} GB / {{ $metrics['storage']['total_gb'] }} GB ({{ $metrics['storage']['percent'] }}%)</span>
                        </div>
                        <div class="progress mb-3" style="height: 8px;">
                            <div class="progress-bar {{ $metrics['storage']['percent'] > 85 ? 'bg-danger' : 'bg-success' }}" style="width: {{ min(100, $metrics['storage']['percent']) }}%"></div>
                        </div>
                    @else
                        <div class="text-muted mb-2">Storage metrics unavailable on this host.</div>
                    @endif
                    <div class="d-flex justify-content-between border-top pt-2">
                        <span class="text-muted">Queue Driver</span>
                        <span class="badge bg-light text-dark border font-monospace">{{ $metrics['queue']['mode_label'] }}</span>
                    </div>
                    <div class="d-flex justify-content-between mt-1">
                        <span class="text-muted">Pending / Failed Jobs</span>
                        <span class="font-monospace fw-semibold">
                            {{ $metrics['queue']['pending_jobs'] ?? 'N/A' }} /
                            <span class="{{ ($metrics['queue']['failed_jobs'] ?? 0) > 0 ? 'text-danger' : 'text-success' }}">{{ $metrics['queue']['failed_jobs'] ?? 'N/A' }}</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Slowest Endpoints Table & Runtime Metadata --}}
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 fw-bold text-dark"><i class="bi bi-stopwatch me-2 text-primary"></i> Endpoint Latency Breakdown (Last 24h)</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-uppercase">
                                <tr>
                                    <th class="ps-3">Route / Endpoint</th>
                                    <th class="text-end">Requests</th>
                                    <th class="text-end">Avg Latency</th>
                                    <th class="text-end">Peak Latency</th>
                                    <th class="pe-3 text-end">Errors</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                @forelse($metrics['http']['slowest_routes'] as $ep)
                                    <tr>
                                        <td class="ps-3 font-monospace text-dark">{{ $ep['endpoint'] }}</td>
                                        <td class="text-end font-monospace">{{ number_format($ep['hits']) }}</td>
                                        <td class="text-end font-monospace fw-semibold">{{ $ep['avg_ms'] }} ms</td>
                                        <td class="text-end font-monospace text-muted">{{ $ep['max_ms'] }} ms</td>
                                        <td class="pe-3 text-end font-monospace {{ $ep['errors'] > 0 ? 'text-danger fw-bold' : 'text-muted' }}">{{ $ep['errors'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">No HTTP request telemetry samples recorded in the last 24 hours.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 fw-bold text-dark"><i class="bi bi-terminal me-2 text-secondary"></i> Runtime Environment</h6>
                </div>
                <div class="card-body small">
                    <dl class="row mb-0">
                        <dt class="col-5 text-muted">PHP Version</dt>
                        <dd class="col-7 font-monospace">{{ $metrics['environment']['php_version'] }}</dd>
                        <dt class="col-5 text-muted">Laravel Version</dt>
                        <dd class="col-7 font-monospace">{{ $metrics['environment']['laravel_version'] }}</dd>
                        <dt class="col-5 text-muted">Operating System</dt>
                        <dd class="col-7 font-monospace">{{ $metrics['environment']['os'] }}</dd>
                        <dt class="col-5 text-muted">Environment</dt>
                        <dd class="col-7 font-monospace">{{ $metrics['environment']['app_env'] }}</dd>
                        <dt class="col-5 text-muted">Cache Driver</dt>
                        <dd class="col-7 font-monospace">{{ $metrics['environment']['cache_driver'] }}</dd>
                        <dt class="col-5 text-muted">Session Driver</dt>
                        <dd class="col-7 font-monospace">{{ $metrics['environment']['session_driver'] }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
