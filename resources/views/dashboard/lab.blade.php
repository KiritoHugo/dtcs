@extends('layouts.app')
@section('title', 'Lab Dashboard')
@section('page-title', 'Laboratory Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item active">Lab Dashboard</li>
@endsection

@section('content')

{{-- ── Quick Action Hero Bar (Pharmacy Style) ── --}}
<div class="pms-hero-banner">
    <div class="pms-top-left">
        <div class="pms-top-icon">
            <i class="bi bi-clipboard2-pulse"></i>
        </div>
        <div>
            <h1 class="pms-top-title">Medical Technologist Workspace</h1>
            <p class="pms-top-sub">Unified laboratory queue, specimen tracking, critical alerts, and result verification.</p>
        </div>
    </div>
    <div class="pms-top-actions">
        @if(auth()->user()?->hasAnyRole(['med-tech', 'admin', 'super_admin']))
            <a href="{{ route('lab.specimens.index') }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-droplet-half me-1"></i>Specimen Tracking
            </a>
        @endif
        <a href="{{ route('lab.alerts.index') }}" class="btn btn-sm btn-outline-danger">
            <i class="bi bi-exclamation-octagon me-1"></i>Critical Alerts
            @if(($stats['critical_alerts'] ?? 0) > 0)
                <span class="badge bg-danger ms-1">{{ $stats['critical_alerts'] }}</span>
            @endif
        </a>
        <a href="{{ route('lab.requests.index') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-list-task me-1"></i>View Lab Requests Queue
        </a>
    </div>
</div>

{{-- ── Stat Cards (7 Unified LIS Workflow Pastel KPIs — All Live DB Counts) ── --}}
<div class="pms-kpi-grid pms-kpi-grid-7">
    <a href="{{ route('lab.requests.index', ['status' => 'Pending']) }}" class="pms-kpi-card tone-amber">
        <div>
            <div class="pms-kpi-icon tone-amber"><i class="bi bi-hourglass-split"></i></div>
            <div class="pms-kpi-label">Pending Lab Requests</div>
            <div class="pms-kpi-value">{{ number_format($stats['pending_requests'] ?? $stats['pending']) }}</div>
        </div>
        <span class="pms-kpi-link tone-amber">Open Queue <i class="bi bi-arrow-right"></i></span>
    </a>

    <a href="{{ auth()->user()?->hasAnyRole(['med-tech', 'admin', 'super_admin']) ? route('lab.specimens.index', ['status' => 'Awaiting Specimen']) : route('lab.requests.index', ['specimen_status' => 'Awaiting Specimen']) }}" class="pms-kpi-card tone-slate">
        <div>
            <div class="pms-kpi-icon tone-slate"><i class="bi bi-droplet"></i></div>
            <div class="pms-kpi-label">Awaiting Specimens</div>
            <div class="pms-kpi-value">{{ number_format($stats['awaiting_specimens'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-slate">Pending Arrival <i class="bi bi-arrow-right"></i></span>
    </a>

    <a href="{{ auth()->user()?->hasAnyRole(['med-tech', 'admin', 'super_admin']) ? route('lab.specimens.index', ['status' => 'Received']) : route('lab.requests.index') }}" class="pms-kpi-card tone-blue">
        <div>
            <div class="pms-kpi-icon tone-blue"><i class="bi bi-inbox-fill"></i></div>
            <div class="pms-kpi-label">Specimens Received</div>
            <div class="pms-kpi-value">{{ number_format($stats['specimens_received'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-blue">Received / Accepted <i class="bi bi-arrow-right"></i></span>
    </a>

    <a href="{{ auth()->user()?->hasAnyRole(['med-tech', 'admin', 'super_admin']) ? route('lab.specimens.index', ['status' => 'Rejected']) : route('lab.requests.index') }}" class="pms-kpi-card tone-red">
        <div>
            <div class="pms-kpi-icon tone-red"><i class="bi bi-x-octagon-fill"></i></div>
            <div class="pms-kpi-label">Specimens Rejected</div>
            <div class="pms-kpi-value">{{ number_format($stats['specimens_rejected'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-red">Recollection Track <i class="bi bi-arrow-right"></i></span>
    </a>

    <a href="{{ route('lab.requests.index', ['status' => 'In Progress']) }}" class="pms-kpi-card tone-cyan">
        <div>
            <div class="pms-kpi-icon tone-cyan"><i class="bi bi-arrow-repeat"></i></div>
            <div class="pms-kpi-label">Tests In Progress</div>
            <div class="pms-kpi-value">{{ number_format($stats['in_progress']) }}</div>
        </div>
        <span class="pms-kpi-link tone-cyan">Active Analysis <i class="bi bi-arrow-right"></i></span>
    </a>

    <a href="{{ route('lab.results.index', ['status' => 'Encoded']) }}" class="pms-kpi-card tone-green">
        <div>
            <div class="pms-kpi-icon tone-green"><i class="bi bi-file-earmark-check"></i></div>
            <div class="pms-kpi-label">Results Pending Verification</div>
            <div class="pms-kpi-value">{{ number_format($stats['results_pending_verification'] ?? $stats['results_pending'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-green">{{ number_format($stats['results_awaiting_release'] ?? 0) }} Results Awaiting Release <i class="bi bi-arrow-right"></i></span>
    </a>

    <a href="{{ route('lab.alerts.index') }}" class="pms-kpi-card tone-purple">
        <div>
            <div class="pms-kpi-icon tone-purple"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div class="pms-kpi-label">Critical Alerts</div>
            <div class="pms-kpi-value">{{ number_format($stats['critical_alerts'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-purple">{{ number_format($stats['critical_alerts_total'] ?? 0) }} Total Logged <i class="bi bi-arrow-right"></i></span>
    </a>
</div>

{{-- ── Main Work Queue Table ── --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-list-task me-2 text-primary"></i>Today's Laboratory Queue</h6>
        <a href="{{ route('lab.requests.index') }}" class="btn btn-sm btn-outline-primary">
            View Full Queue <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Request No</th>
                        <th>Patient</th>
                        <th>Ordering Doctor</th>
                        <th>Priority</th>
                        <th>Specimen Status</th>
                        <th>Request Status</th>
                        <th>Requested Date</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($recentRequests as $req)
                    <tr>
                        <td>
                            <a href="{{ route('lab.requests.show', $req) }}" class="fw-semibold text-decoration-none">
                                {{ $req->request_no }}
                            </a>
                            @if($req->isReadyForProcessing())
                                <div><span class="badge bg-success-subtle text-success border" style="font-size: 0.68rem;">Ready for Processing</span></div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $req->patient->last_name }}, {{ $req->patient->first_name }}</div>
                            <span class="text-muted small">Patient No: {{ $req->patient->patient_no ?? 'N/A' }}</span>
                        </td>
                        <td>{{ $req->doctor->name ?? 'Dr. Staff' }}</td>
                        <td>
                            @if($req->priority === 'STAT')
                                <span class="badge bg-danger">STAT</span>
                            @elseif($req->priority === 'Urgent')
                                <span class="badge bg-warning text-dark">Urgent</span>
                            @else
                                <span class="badge bg-secondary">{{ $req->priority }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $req->specimen_summary_badge_class }}">{{ $req->specimen_summary_status }}</span>
                        </td>
                        <td>
                            <span class="badge bg-{{ in_array($req->status, ['Completed', 'Released']) ? 'success' : ($req->status === 'In Progress' ? 'primary' : ($req->status === 'Cancelled' ? 'danger' : 'warning text-dark')) }}">
                                {{ $req->status }}
                            </span>
                        </td>
                        <td class="text-muted small">{{ $req->created_at->format('M d, Y H:i') }}</td>
                        <td class="text-end">
                            <a href="{{ route('lab.requests.show', $req) }}" class="table-action-btn action-view" title="Open Lab Request &amp; Specimens" aria-label="Open Lab Request">
                                <i class="bi bi-folder2-open"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            <i class="bi bi-check2-circle fs-3 d-block mb-1 text-success"></i>
                            No lab requests in queue. You're all caught up!
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ── Operational Metrics & Specimen Status Distribution ── --}}
<div class="row g-3 mb-4">
    {{-- Specimen Status Distribution Donut --}}
    <div class="col-md-5">
        <div class="chart-card h-100">
            <div class="chart-header">
                <div>
                    <h3 class="chart-title"><i class="bi bi-droplet-half me-2 text-primary"></i>Specimen Status Distribution</h3>
                    <p class="chart-subtitle">Live specimen lifecycle breakdown from database records</p>
                </div>
            </div>
            <div class="chart-container" style="height: 250px;">
                <canvas id="labSpecimenDistChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Today's Throughput --}}
    <div class="col-md-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="bi bi-speedometer2 me-2 text-info"></i>Today's Throughput &amp; Performance
                </h6>
                <span class="badge bg-light text-dark border px-2 py-1">{{ now()->format('M d, Y') }}</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="text-center p-3 rounded-3 bg-success bg-opacity-10 border border-success border-opacity-25">
                            <div class="fs-3 fw-bold text-success">{{ $stats['today_received'] }}</div>
                            <div class="small text-muted mt-1">Submitted Today</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-center p-3 rounded-3 bg-primary bg-opacity-10 border border-primary border-opacity-25">
                            <div class="fs-3 fw-bold text-primary">{{ $stats['completed_tests'] ?? $stats['completed'] }}</div>
                            <div class="small text-muted mt-1">Completed Tests ({{ $stats['today_completed'] }} Today)</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-center p-3 rounded-3 bg-danger bg-opacity-10 border border-danger border-opacity-25">
                            <div class="fs-3 fw-bold text-danger">{{ $stats['stat_pending'] }}</div>
                            <div class="small text-muted mt-1">STAT Pending</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-center p-3 rounded-3 bg-warning bg-opacity-10 border border-warning border-opacity-25">
                            <div class="fs-3 fw-bold text-warning-emphasis">{{ $stats['awaiting_validation'] ?? 0 }}</div>
                            <div class="small text-muted mt-1">Results Awaiting Validation</div>
                        </div>
                    </div>
                </div>
                @php $rate = $stats['total_requests'] > 0 ? round(($stats['completed'] / $stats['total_requests']) * 100) : 0; @endphp
                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="small text-muted">Overall Laboratory Completion Rate</span>
                        <span class="small fw-bold text-success">{{ $rate }}%</span>
                    </div>
                    <div class="progress" style="--completion-rate: {{ $rate }}%; height: 8px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: var(--completion-rate);" aria-valuenow="{{ $rate }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Lab Analytics: Request Volume + Test Processing Activity + Critical Alert Trends ── --}}
<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="chart-card h-100">
            <div class="chart-header">
                <div>
                    <h3 class="chart-title"><i class="bi bi-graph-up-arrow me-2 text-success"></i>Laboratory Request Volume</h3>
                    <p class="chart-subtitle">Monthly laboratory requests over time</p>
                </div>
                <select id="labTrendPeriod" class="form-select form-select-sm" style="width:auto;">
                    <option value="6">Last 6 Months</option>
                    <option value="12">Last 12 Months</option>
                </select>
            </div>
            <div class="chart-container" style="height: 250px;">
                <canvas id="labTrendChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="chart-card h-100">
            <div class="chart-header">
                <div>
                    <h3 class="chart-title"><i class="bi bi-bar-chart-steps me-2 text-primary"></i>Test Processing Activity</h3>
                    <p class="chart-subtitle">Daily/Weekly Test Trends — 7-day submitted vs. completed</p>
                </div>
            </div>
            <div class="chart-container" style="height: 250px;">
                <canvas id="labDailyTrendChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="chart-card h-100">
            <div class="chart-header">
                <div>
                    <h3 class="chart-title"><i class="bi bi-exclamation-octagon me-2 text-danger"></i>Critical Alert Trends</h3>
                    <p class="chart-subtitle">7-day critical alerts detected vs. acknowledged</p>
                </div>
            </div>
            <div class="chart-container" style="height: 250px;">
                <canvas id="labCriticalTrendChart"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- ── Actionable Queues: Urgent Requests, Results Requiring Verification & Recent Activities ── --}}
<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Urgent Laboratory Requests</h6>
                <span class="badge bg-danger-subtle text-danger">{{ ($urgentLabRequests ?? collect())->count() }}</span>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @forelse($urgentLabRequests ?? [] as $ureq)
                        <div class="list-group-item p-3 border-bottom d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold text-dark small">{{ $ureq->request_no }} &bull; {{ $ureq->patient->full_name ?? 'Patient' }}</div>
                                <div class="small text-muted">{{ $ureq->priority }} &bull; Specimen: {{ $ureq->specimen_summary_status }}</div>
                            </div>
                            <a href="{{ route('lab.requests.show', $ureq) }}" class="btn btn-sm btn-outline-danger py-0 px-2">Open</a>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">No urgent or STAT lab requests pending.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-file-earmark-check me-2 text-warning"></i>Results Pending Verification</h6>
                <a href="{{ route('lab.results.index') }}" class="btn btn-sm btn-outline-secondary py-0">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @forelse($resultsRequiringValidation ?? [] as $resVal)
                        <div class="list-group-item p-3 border-bottom d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold text-dark small">{{ $resVal->requestItem?->labRequest?->patient?->full_name ?? 'Patient' }}</div>
                                <div class="small text-muted">{{ $resVal->requestItem?->test_name ?? 'Test' }} &bull; <span class="badge bg-light text-dark border">{{ $resVal->status }}</span></div>
                            </div>
                            <a href="{{ route('lab.results.show', $resVal) }}" class="btn btn-sm btn-outline-primary py-0 px-2">Review</a>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">No laboratory results awaiting verification or release.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-clock-history me-2 text-info"></i>Recent Laboratory Activities</h6>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @forelse($recentLabActivities ?? [] as $log)
                        <div class="list-group-item p-3 border-bottom">
                            <div class="d-flex justify-content-between align-items-start">
                                <span class="fw-semibold text-dark small">{{ $log->action }}</span>
                                <span class="small text-muted" style="font-size: 0.72rem;">{{ $log->logged_at?->diffForHumans() }}</span>
                            </div>
                            <div class="small text-muted">{{ Str::limit($log->description, 65) }}</div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">No recent laboratory activities logged.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="lab-specimen-dist">@json($specimenStatusDistribution ?? [])</script>
<script type="application/json" id="lab-trend-6m">@json($labTrend6m)</script>
<script type="application/json" id="lab-trend-12m">@json($labTrend12m)</script>
<script type="application/json" id="lab-daily-trend-7d">@json($labDailyTrend7d ?? [])</script>
<script type="application/json" id="lab-critical-trend-7d">@json($criticalAlertTrend7d ?? [])</script>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') return;

    // 1. Specimen Status Distribution Donut
    const distEl = document.getElementById('lab-specimen-dist');
    const distCanvas = document.getElementById('labSpecimenDistChart');
    if (distEl && distCanvas) {
        const dist = JSON.parse(distEl.textContent || '[]');
        const total = dist.reduce((acc, item) => acc + (item.count || 0), 0);
        new Chart(distCanvas, {
            type: 'doughnut',
            data: total > 0 ? {
                labels: dist.map(d => d.label),
                datasets: [{
                    data: dist.map(d => d.count),
                    backgroundColor: ['#64748b', '#0ea5e9', '#16a34a', '#2563eb', '#dc2626', '#0d9488'],
                    borderWidth: 2
                }]
            } : {
                labels: ['No Specimens Yet'],
                datasets: [{ data: [1], backgroundColor: ['#cbd5e1'], borderWidth: 0 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }
            }
        });
    }

    // 2. Lab Request Volume Trend
    const trend6m  = JSON.parse(document.getElementById('lab-trend-6m')?.textContent || '[]');
    const trend12m = JSON.parse(document.getElementById('lab-trend-12m')?.textContent || '[]');
    let labTrendChart = null;
    function renderLabTrend(data) {
        const ctx = document.getElementById('labTrendChart');
        if (!ctx) return;
        if (labTrendChart) { labTrendChart.destroy(); labTrendChart = null; }
        labTrendChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.map(d => d.label),
                datasets: [{
                    label: 'Lab Requests',
                    data: data.map(d => d.total),
                    borderColor: '#1d6feb',
                    backgroundColor: 'rgba(29, 111, 235, 0.12)',
                    tension: 0.3,
                    fill: true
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
    renderLabTrend(trend6m);
    const sel = document.getElementById('labTrendPeriod');
    if (sel) sel.addEventListener('change', () => renderLabTrend(sel.value === '12' ? trend12m : trend6m));

    // 3. Test Processing Activity (7-day)
    const dailyCtx = document.getElementById('labDailyTrendChart');
    const dailyData = JSON.parse(document.getElementById('lab-daily-trend-7d')?.textContent || '[]');
    if (dailyCtx && dailyData.length > 0) {
        new Chart(dailyCtx, {
            type: 'bar',
            data: {
                labels: dailyData.map(d => d.label),
                datasets: [
                    { label: 'Submitted', data: dailyData.map(d => d.received ?? 0), backgroundColor: 'rgba(14, 165, 233, 0.85)', borderRadius: 4 },
                    { label: 'Completed', data: dailyData.map(d => d.completed ?? 0), backgroundColor: 'rgba(16, 185, 129, 0.85)', borderRadius: 4 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    // 4. Critical Alert Trends (7-day)
    const critCtx = document.getElementById('labCriticalTrendChart');
    const critData = JSON.parse(document.getElementById('lab-critical-trend-7d')?.textContent || '[]');
    if (critCtx && critData.length > 0) {
        new Chart(critCtx, {
            type: 'bar',
            data: {
                labels: critData.map(d => d.label),
                datasets: [
                    { label: 'Detected', data: critData.map(d => d.detected ?? 0), backgroundColor: 'rgba(220, 38, 38, 0.82)', borderRadius: 4 },
                    { label: 'Acknowledged', data: critData.map(d => d.acknowledged ?? 0), backgroundColor: 'rgba(22, 163, 74, 0.82)', borderRadius: 4 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
})();
</script>
@endpush
