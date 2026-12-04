@extends('layouts.app')
@section('title', 'Radiology Resource Monitoring')
@section('page-title', 'Radiology Modality & Resource Monitoring')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('radiology.dashboard') }}">RIS</a></li>
    <li class="breadcrumb-item active">Radiology Resource Monitoring</li>
@endsection

@section('content')
<div class="pms-top-bar">
    <div class="pms-top-left">
        <div class="pms-top-icon"><i class="bi bi-box-seam"></i></div>
        <div>
            <h1 class="pms-top-title">Radiology Resource Monitoring</h1>
            <p class="pms-top-sub">Real-time operational workload across imaging modalities, active examination queues, and stored imaging files</p>
        </div>
    </div>
</div>

<div class="pms-kpi-grid pms-kpi-grid-5">
    <div class="pms-kpi-card tone-blue">
        <div>
            <div class="pms-kpi-icon tone-blue"><i class="bi bi-hdd-stack-fill"></i></div>
            <div class="pms-kpi-label">Active Modalities</div>
            <div class="pms-kpi-value">{{ number_format($summary['active_modalities'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-blue">Imaging Units</span>
    </div>
    <div class="pms-kpi-card tone-cyan">
        <div>
            <div class="pms-kpi-icon tone-cyan"><i class="bi bi-cpu-fill"></i></div>
            <div class="pms-kpi-label">Ongoing Examinations</div>
            <div class="pms-kpi-value">{{ number_format($summary['ongoing_exams'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-cyan">In Progress Now</span>
    </div>
    <div class="pms-kpi-card tone-amber">
        <div>
            <div class="pms-kpi-icon tone-amber"><i class="bi bi-calendar-event"></i></div>
            <div class="pms-kpi-label">Scheduled Queue</div>
            <div class="pms-kpi-value">{{ number_format($summary['scheduled_queue'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-amber">Booked Exams</span>
    </div>
    <div class="pms-kpi-card tone-green">
        <div>
            <div class="pms-kpi-icon tone-green"><i class="bi bi-check2-circle"></i></div>
            <div class="pms-kpi-label">Completed Today</div>
            <div class="pms-kpi-value">{{ number_format($summary['completed_today'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-green">Daily Throughput</span>
    </div>
    <div class="pms-kpi-card tone-purple">
        <div>
            <div class="pms-kpi-icon tone-purple"><i class="bi bi-images"></i></div>
            <div class="pms-kpi-label">Stored Study Files</div>
            <div class="pms-kpi-value">{{ number_format($summary['total_files'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-purple">DICOM / Scans / PDF</span>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-activity me-2 text-primary"></i>Modality Workload &amp; Readiness</h6>
        <span class="badge bg-light text-dark border">Live Database Metrics</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Modality Unit</th>
                        <th>Operational Status</th>
                        <th class="text-end">Pending</th>
                        <th class="text-end">Scheduled</th>
                        <th class="text-end">In Progress</th>
                        <th class="text-end">Completed Today</th>
                        <th class="text-end">Archived Study Files</th>
                        <th class="text-end">Queue</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($modalityStats as $row)
                        <tr>
                            <td class="fw-semibold text-dark">{{ $row['modality'] }}</td>
                            <td>
                                @if($row['in_progress'] > 0)
                                    <span class="badge bg-primary-subtle text-primary">Active Scan</span>
                                @else
                                    <span class="badge bg-success-subtle text-success">Operational / Ready</span>
                                @endif
                            </td>
                            <td class="text-end">{{ number_format($row['pending']) }}</td>
                            <td class="text-end">{{ number_format($row['scheduled']) }}</td>
                            <td class="text-end fw-semibold text-primary">{{ number_format($row['in_progress']) }}</td>
                            <td class="text-end text-success fw-semibold">{{ number_format($row['completed_today']) }}</td>
                            <td class="text-end">{{ number_format($row['total_images']) }}</td>
                            <td class="text-end">
                                <a href="{{ route('radiology.requests.index', ['modality' => $row['modality']]) }}" class="btn btn-xs btn-outline-primary">
                                    Open Queue
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
