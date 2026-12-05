@extends('layouts.app')
@section('title', 'Radiology Dashboard')
@section('page-title', 'Radiology Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item active">Radiology Dashboard</li>
@endsection

@section('content')

{{-- ── Quick Action Hero Bar (Unified RIS Workspace — LIS-Consistent) ── --}}
<div class="pms-hero-banner">
    <div class="pms-top-left">
        <div class="pms-top-icon">
            <i class="bi bi-camera-reels"></i>
        </div>
        <div>
            <h1 class="pms-top-title">Radiology Workspace</h1>
            <p class="pms-top-sub">
                End-to-end diagnostic imaging operations: request intake, scheduling, examination worklist, image upload, findings encoding, approval, and report release.
            </p>
        </div>
    </div>
    <div class="pms-top-actions">
        <a href="{{ route('radiology.requests.index') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-list-task me-1"></i>Radiology Requests
        </a>
        <a href="{{ route('radiology.requests.index', ['view' => 'tracking']) }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-clipboard2-pulse me-1"></i>Examination Worklist
        </a>
        @if(Route::has('radiology.results.index'))
            <a href="{{ route('radiology.results.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-journal-medical me-1"></i>Radiology Results
            </a>
        @endif
        @if(Route::has('radiology.reports.index'))
            <a href="{{ route('radiology.reports.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-file-earmark-medical me-1"></i>Radiology Reports
            </a>
        @endif
    </div>
</div>

{{-- ── Stat Cards (7 Unified RIS Workflow Pastel KPIs — All Live DB Counts) ── --}}
<div class="pms-kpi-grid pms-kpi-grid-7">
    <a href="{{ route('radiology.requests.index', ['status' => 'Pending']) }}" class="pms-kpi-card tone-amber">
        <div>
            <div class="pms-kpi-icon tone-amber"><i class="bi bi-hourglass-split"></i></div>
            <div class="pms-kpi-label">Pending Requests</div>
            <div class="pms-kpi-value">{{ number_format($stats['pending'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-amber">Incoming Queue <i class="bi bi-arrow-right"></i></span>
    </a>

    <a href="{{ route('radiology.requests.index', ['status' => 'Scheduled']) }}" class="pms-kpi-card tone-blue">
        <div>
            <div class="pms-kpi-icon tone-blue"><i class="bi bi-calendar-event"></i></div>
            <div class="pms-kpi-label">Scheduled Examinations</div>
            <div class="pms-kpi-value">{{ number_format($stats['scheduled'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-blue">{{ number_format($stats['today_scheduled'] ?? 0) }} Today <i class="bi bi-arrow-right"></i></span>
    </a>

    <a href="{{ route('radiology.requests.index', ['status' => 'In Progress']) }}" class="pms-kpi-card tone-cyan">
        <div>
            <div class="pms-kpi-icon tone-cyan"><i class="bi bi-cpu-fill"></i></div>
            <div class="pms-kpi-label">In Progress</div>
            <div class="pms-kpi-value">{{ number_format($stats['in_progress'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-cyan">Active Scans <i class="bi bi-arrow-right"></i></span>
    </a>

    <a href="{{ route('radiology.requests.index', ['status' => 'Completed']) }}" class="pms-kpi-card tone-slate">
        <div>
            <div class="pms-kpi-icon tone-slate"><i class="bi bi-check2-all"></i></div>
            <div class="pms-kpi-label">Completed Examinations</div>
            <div class="pms-kpi-value">{{ number_format($stats['completed'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-slate">{{ number_format($stats['today_completed'] ?? 0) }} Today <i class="bi bi-arrow-right"></i></span>
    </a>

    <a href="{{ route('radiology.reports.index', ['status' => 'Draft']) }}" class="pms-kpi-card tone-purple">
        <div>
            <div class="pms-kpi-icon tone-purple"><i class="bi bi-journal-text"></i></div>
            <div class="pms-kpi-label">Draft Reports</div>
            <div class="pms-kpi-value">{{ number_format($stats['draft_reports'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-purple">{{ number_format($stats['returned_correction'] ?? 0) }} Returned <i class="bi bi-arrow-right"></i></span>
    </a>

    <a href="{{ route('radiology.reports.index', ['status' => 'Approved']) }}" class="pms-kpi-card tone-blue">
        <div>
            <div class="pms-kpi-icon tone-blue"><i class="bi bi-patch-check"></i></div>
            <div class="pms-kpi-label">Approved Reports</div>
            <div class="pms-kpi-value">{{ number_format($stats['approved_reports'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-blue">Awaiting Release <i class="bi bi-arrow-right"></i></span>
    </a>

    <a href="{{ route('radiology.reports.index', ['status' => 'Released']) }}" class="pms-kpi-card tone-green">
        <div>
            <div class="pms-kpi-icon tone-green"><i class="bi bi-send-check"></i></div>
            <div class="pms-kpi-label">Released Reports</div>
            <div class="pms-kpi-value">{{ number_format($stats['released_reports'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-green">Official Results <i class="bi bi-arrow-right"></i></span>
    </a>
</div>

{{-- ── Section 1: Incoming Radiology Requests (Pending) ── --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold text-dark">
            <i class="bi bi-inbox me-2 text-warning"></i>Incoming Radiology Requests
            <span class="badge bg-warning-subtle text-warning-emphasis ms-1">{{ ($incomingRequests ?? collect())->count() }}</span>
        </h6>
        <a href="{{ route('radiology.requests.index', ['status' => 'Pending']) }}" class="btn btn-sm btn-outline-primary">
            View All Pending <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Request No</th>
                        <th>Patient</th>
                        <th>Modality / Region</th>
                        <th>Ordering Doctor</th>
                        <th>Priority</th>
                        <th>Requested At</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($incomingRequests ?? [] as $req)
                    <tr>
                        <td>
                            <a href="{{ route('radiology.requests.show', $req) }}" class="fw-semibold text-decoration-none">
                                {{ $req->request_no }}
                            </a>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $req->patient?->last_name ?? 'N/A' }}, {{ $req->patient?->first_name ?? '' }}</div>
                            <span class="text-muted small">Patient No: {{ $req->patient?->patient_no ?? 'N/A' }}</span>
                        </td>
                        <td>
                            <span class="badge bg-secondary font-monospace">{{ $req->modality }}</span>
                            <span class="small text-muted ms-1">{{ $req->body_part }}</span>
                        </td>
                        <td>{{ $req->doctor?->name ?? 'Ordering Physician' }}</td>
                        <td>
                            <span class="badge bg-{{ $req->priority === 'STAT' ? 'danger' : ($req->priority === 'Urgent' ? 'warning text-dark' : 'secondary') }}">
                                {{ $req->priority }}
                            </span>
                        </td>
                        <td class="text-muted small">{{ $req->requested_at?->format('M d, Y H:i') ?? $req->created_at->format('M d, Y H:i') }}</td>
                        <td class="text-end">
                            <div class="table-actions justify-content-end">
                                <a href="{{ route('radiology.requests.show', $req) }}" class="table-action-btn action-view" title="Open Request" aria-label="Open Request">
                                    <i class="bi bi-folder2-open"></i>
                                </a>
                                @can('schedule', $req)
                                    <form method="POST" action="{{ route('radiology.requests.schedule', $req) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="table-action-btn action-success" title="Schedule Examination" aria-label="Schedule Examination">
                                            <i class="bi bi-calendar-event"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-check2-circle fs-3 d-block mb-1 text-success"></i>
                            No pending incoming radiology requests.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ── Sections 2 & 3: Today's Scheduled Examinations + Ongoing Examinations ── --}}
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="bi bi-calendar-event me-2 text-primary"></i>Today's Scheduled Examinations
                    <span class="badge bg-primary-subtle text-primary ms-1">{{ ($todaysSchedule ?? collect())->count() }}</span>
                </h6>
                <a href="{{ route('radiology.requests.index', ['status' => 'Scheduled']) }}" class="btn btn-sm btn-outline-secondary py-0">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @forelse($todaysSchedule ?? [] as $sched)
                        <div class="list-group-item p-3 border-bottom d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-bold text-dark small">
                                    <a href="{{ route('radiology.requests.show', $sched) }}" class="text-decoration-none">{{ $sched->request_no }}</a>
                                    &bull; {{ $sched->patient?->full_name ?? 'Patient' }}
                                </div>
                                <div class="small text-muted">
                                    {{ $sched->modality }} ({{ $sched->body_part }}) &bull; Scheduled: {{ $sched->scheduled_at?->format('M d, H:i') ?? 'Pending time' }}
                                </div>
                            </div>
                            <div class="d-flex gap-1">
                                <a href="{{ route('radiology.requests.show', $sched) }}" class="btn btn-sm btn-outline-primary py-0 px-2">Open</a>
                                @can('start', $sched)
                                    <form method="POST" action="{{ route('radiology.requests.start', $sched) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-primary py-0 px-2">Start</button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">No scheduled radiology examinations waiting to start.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="bi bi-cpu-fill me-2 text-info"></i>Ongoing Examinations
                    <span class="badge bg-info-subtle text-info-emphasis ms-1">{{ ($ongoingExams ?? collect())->count() }}</span>
                </h6>
                <a href="{{ route('radiology.requests.index', ['status' => 'In Progress']) }}" class="btn btn-sm btn-outline-secondary py-0">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @forelse($ongoingExams ?? [] as $exam)
                        <div class="list-group-item p-3 border-bottom d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-bold text-dark small">
                                    <a href="{{ route('radiology.requests.show', $exam) }}" class="text-decoration-none">{{ $exam->request_no }}</a>
                                    &bull; {{ $exam->patient?->full_name ?? 'Patient' }}
                                </div>
                                <div class="small text-muted">
                                    {{ $exam->modality }} ({{ $exam->body_part }}) &bull; {{ $exam->images->count() }} file(s) uploaded
                                </div>
                            </div>
                            <div class="d-flex gap-1">
                                <a href="{{ route('radiology.requests.show', $exam) }}" class="btn btn-sm btn-outline-primary py-0 px-2">Upload / Open</a>
                                @can('complete', $exam)
                                    <form method="POST" action="{{ route('radiology.requests.complete', $exam) }}" class="d-inline" onsubmit="return confirm('Mark this examination as Completed?');">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-success py-0 px-2">Complete</button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">No examinations currently in progress.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Sections 4, 5 & 6: Completed Awaiting Report + Draft Reports + Reports Awaiting Release ── --}}
<div class="row g-4 mb-4">
    {{-- 4. Completed Examinations Awaiting Reports --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="bi bi-file-earmark-plus me-2 text-warning"></i>Completed Examinations Awaiting Reports
                </h6>
                <span class="badge bg-warning-subtle text-warning-emphasis">{{ ($completedStudiesAwaitingReport ?? collect())->count() }}</span>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @forelse($completedStudiesAwaitingReport ?? [] as $study)
                        <div class="list-group-item p-3 border-bottom d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-bold text-dark small">{{ $study->request_no }} &bull; {{ $study->patient?->full_name ?? 'Patient' }}</div>
                                <div class="small text-muted">{{ $study->modality }} ({{ $study->body_part }}) &bull; {{ $study->images->count() }} file(s)</div>
                            </div>
                            @can('create', \App\Models\RadiologyReport::class)
                                <a href="{{ route('radiology.reports.create', ['radiology_request_id' => $study->id]) }}" class="btn btn-sm btn-outline-warning py-0 px-2">Encode</a>
                            @else
                                <a href="{{ route('radiology.requests.show', $study) }}" class="btn btn-sm btn-outline-secondary py-0 px-2">View</a>
                            @endcan
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">All completed examinations have diagnostic reports.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- 5. Draft Reports --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="bi bi-journal-medical me-2 text-purple"></i>Draft Reports
                </h6>
                <span class="badge bg-secondary-subtle text-dark">{{ ($draftReportsList ?? collect())->count() }}</span>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @forelse($draftReportsList ?? [] as $draft)
                        @php $isReturned = str_contains((string) $draft->recommendations, '[Returned for Correction'); @endphp
                        <div class="list-group-item p-3 border-bottom d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-bold text-dark small">
                                    {{ $draft->report_no ?? ('RPT-'.$draft->id) }} &bull; {{ $draft->radiologyRequest?->patient?->full_name ?? 'Patient' }}
                                </div>
                                <div class="small text-muted">
                                    {{ $draft->radiologyRequest?->modality ?? 'RIS' }}
                                    @if($isReturned)
                                        &bull; <span class="badge bg-danger-subtle text-danger">Returned for Correction</span>
                                    @else
                                        &bull; <span class="badge bg-warning-subtle text-warning-emphasis">Draft</span>
                                    @endif
                                </div>
                            </div>
                            <a href="{{ route('radiology.reports.show', $draft) }}" class="btn btn-sm btn-outline-primary py-0 px-2">Review</a>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">No draft radiology reports awaiting review or approval.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- 6. Reports Awaiting Release --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="bi bi-send-check me-2 text-success"></i>Reports Awaiting Release
                </h6>
                <span class="badge bg-success-subtle text-success">{{ ($reportsAwaitingRelease ?? collect())->count() }}</span>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @forelse($reportsAwaitingRelease ?? [] as $approved)
                        <div class="list-group-item p-3 border-bottom d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-bold text-dark small">
                                    {{ $approved->report_no ?? ('RPT-'.$approved->id) }} &bull; {{ $approved->radiologyRequest?->patient?->full_name ?? 'Patient' }}
                                </div>
                                <div class="small text-muted">
                                    {{ $approved->radiologyRequest?->modality ?? 'RIS' }} &bull; Approved {{ $approved->approved_at?->diffForHumans() ?? '' }}
                                </div>
                            </div>
                            <div class="d-flex gap-1">
                                <a href="{{ route('radiology.reports.show', $approved) }}" class="btn btn-sm btn-outline-secondary py-0 px-2">View</a>
                                @can('release', $approved)
                                    <form method="POST" action="{{ route('radiology.reports.release', $approved) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-success py-0 px-2">Release</button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">No approved reports awaiting release.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Operational Metrics & Throughput ── --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="chart-card h-100">
            <div class="chart-header">
                <div>
                    <h3 class="chart-title"><i class="bi bi-pie-chart-fill me-2 text-success"></i>Request Status Breakdown</h3>
                    <p class="chart-subtitle">Live status distribution across RIS requests</p>
                </div>
            </div>
            <div class="chart-container" style="height: 250px;">
                <canvas id="radStatusDonut"></canvas>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="bi bi-calendar-check me-2 text-success"></i>Today's Operational Activity
                </h6>
                <span class="badge bg-light text-dark border px-2 py-1">{{ now()->format('M d, Y') }}</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="text-center p-3 rounded-3 bg-info bg-opacity-10 border border-info border-opacity-25">
                            <div class="fs-3 fw-bold text-info">{{ $stats['today_scheduled'] ?? 0 }}</div>
                            <div class="small text-muted mt-1">Scheduled Today</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-center p-3 rounded-3 bg-success bg-opacity-10 border border-success border-opacity-25">
                            <div class="fs-3 fw-bold text-success">{{ $stats['today_completed'] ?? 0 }}</div>
                            <div class="small text-muted mt-1">Completed Today</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-center p-3 rounded-3 bg-warning bg-opacity-10 border border-warning border-opacity-25">
                            <div class="fs-3 fw-bold text-warning-emphasis">{{ $stats['reports_to_prepare'] ?? 0 }}</div>
                            <div class="small text-muted mt-1">Awaiting Report</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-center p-3 rounded-3 bg-primary bg-opacity-10 border border-primary border-opacity-25">
                            <div class="fs-3 fw-bold text-primary">{{ $stats['released_reports'] ?? 0 }}</div>
                            <div class="small text-muted mt-1">Reports Released</div>
                        </div>
                    </div>
                </div>
                @php $rate = ($stats['total_requests'] ?? 0) > 0 ? round((($stats['completed'] ?? 0) / $stats['total_requests']) * 100) : 0; @endphp
                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="small text-muted">Radiology Examination Completion Rate</span>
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
<script type="application/json" id="rad-chart-data">
    {"pending": {{ $stats['pending'] ?? 0 }}, "scheduled": {{ ($stats['scheduled'] ?? 0) + ($stats['in_progress'] ?? 0) }}, "completed": {{ $stats['completed'] ?? 0 }}}
</script>

{{-- ── Radiology Analytics & Recent Activity ── --}}
<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="chart-card h-100">
            <div class="chart-header">
                <div>
                    <h3 class="chart-title"><i class="bi bi-graph-up-arrow me-2 text-success"></i>Radiology Volume Trend</h3>
                    <p class="chart-subtitle">Monthly examination volume</p>
                </div>
                <select id="radTrendPeriod" class="form-select form-select-sm" style="width:auto;">
                    <option value="6">Last 6 Months</option>
                    <option value="12">Last 12 Months</option>
                </select>
            </div>
            <div class="chart-container" style="height: 240px;">
                <canvas id="radTrendChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="chart-card h-100">
            <div class="chart-header">
                <div>
                    <h3 class="chart-title"><i class="bi bi-bar-chart-fill me-2 text-info"></i>Modality Distribution</h3>
                    <p class="chart-subtitle">Volume by X-Ray, CT, MRI &amp; Ultrasound</p>
                </div>
            </div>
            <div class="chart-container" style="height: 240px;">
                <canvas id="radModalityChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-clock-history me-2 text-info"></i>Recent Radiology Activities</h6>
                <a href="{{ route('reports.radiology.activity') }}" class="btn btn-sm btn-outline-secondary py-0">Analytics</a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @forelse($recentRadActivities ?? [] as $log)
                        <div class="list-group-item p-3 border-bottom">
                            <div class="d-flex justify-content-between align-items-start">
                                <span class="fw-semibold text-dark small">{{ $log->action }}</span>
                                <span class="small text-muted" style="font-size: 0.72rem;">{{ $log->logged_at?->diffForHumans() }}</span>
                            </div>
                            <div class="small text-muted">{{ Str::limit($log->description, 75) }}</div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">No recent radiology activities logged.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="rad-trend-6m">@json($radTrend6m)</script>
<script type="application/json" id="rad-trend-12m">@json($radTrend12m)</script>
<script type="application/json" id="rad-modality-data">@json($radModalityDistribution ?? [])</script>
<script type="application/json" id="rad-report-breakdown">@json($radReportBreakdown)</script>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
    function initRadChart() {
        if (typeof Chart === 'undefined' || typeof window.HIMSChart === 'undefined') return;
        const jsonEl = document.getElementById('rad-chart-data');
        const canvas = document.getElementById('radStatusDonut');
        if (!jsonEl || !canvas) return;

        const _d = JSON.parse(jsonEl.textContent);
        const total = (_d.pending || 0) + (_d.scheduled || 0) + (_d.completed || 0);

        if (total > 0) {
            window.HIMSChart.createDoughnutChart(
                canvas,
                ['Pending', 'Scheduled / In Progress', 'Completed'],
                [_d.pending, _d.scheduled, _d.completed],
                ['#F59E0B', '#0EA5E9', '#10B981']
            );
        } else {
            window.HIMSChart.createDoughnutChart(
                canvas,
                ['No Data'],
                [1],
                ['#9E9E9E']
            );
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initRadChart);
    } else {
        initRadChart();
    }
})();
</script>
<script>
(function () {
    if (typeof window.HIMSChart === 'undefined') return;
    const t6  = JSON.parse(document.getElementById('rad-trend-6m').textContent);
    const t12 = JSON.parse(document.getElementById('rad-trend-12m').textContent);

    let radTrendChart = null;
    function renderRadTrend(data) {
        const ctx = document.getElementById('radTrendChart');
        if (!ctx) return;
        if (radTrendChart) { radTrendChart.destroy(); radTrendChart = null; }
        if (!data || data.length === 0) return;
        radTrendChart = window.HIMSChart.createLineChart(ctx, 'Radiology Requests', data.map(d => d.label), data.map(d => d.total), 'requests');
    }
    renderRadTrend(t6);
    const sel = document.getElementById('radTrendPeriod');
    if (sel) sel.addEventListener('change', () => renderRadTrend(sel.value === '12' ? t12 : t6));

    const modEl = document.getElementById('rad-modality-data');
    const modCtx = document.getElementById('radModalityChart');
    if (modEl && modCtx && typeof Chart !== 'undefined') {
        const modData = JSON.parse(modEl.textContent || '[]');
        if (modData.length > 0) {
            new Chart(modCtx, {
                type: 'bar',
                data: {
                    labels: modData.map(m => m.label),
                    datasets: [{
                        label: 'Examinations',
                        data: modData.map(m => m.count),
                        backgroundColor: ['rgba(14, 165, 233, 0.85)', 'rgba(99, 102, 241, 0.85)', 'rgba(13, 148, 136, 0.85)', 'rgba(245, 158, 11, 0.85)', 'rgba(236, 72, 153, 0.85)'],
                        borderRadius: 5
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
