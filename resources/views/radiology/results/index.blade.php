@extends('layouts.app')
@section('title', 'Radiology Results')
@section('page-title', 'Radiology Results')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('radiology.dashboard') }}">RIS</a></li>
    <li class="breadcrumb-item active">Radiology Results</li>
@endsection

@section('content')
{{-- Page Header Bar --}}
<div class="pms-top-bar">
    <div class="pms-top-left">
        <div class="pms-top-icon"><i class="bi bi-journal-medical"></i></div>
        <div>
            <h1 class="pms-top-title">Radiology Results</h1>
            <p class="pms-top-sub">
                Structured diagnostic imaging examination results generated from the Examination Worklist.
            </p>
        </div>
    </div>
    <div class="pms-top-actions">
        @if(!($isScopedDoctor ?? false))
            <a href="{{ route('radiology.requests.index', ['view' => 'tracking']) }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-clipboard2-pulse me-1"></i>Examination Worklist
            </a>
        @endif
        <a href="{{ route('radiology.reports.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-file-earmark-medical me-1"></i>Radiology Reports
        </a>
    </div>
</div>

{{-- Summary KPI Strip --}}
<div class="pms-kpi-grid pms-kpi-grid-4">
    <div class="pms-kpi-card tone-slate">
        <div>
            <div class="pms-kpi-icon tone-slate"><i class="bi bi-clipboard2-data"></i></div>
            <div class="pms-kpi-label">Total Result Records</div>
            <div class="pms-kpi-value">{{ number_format($summary['total'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-slate">Linked Examinations</span>
    </div>
    <div class="pms-kpi-card tone-amber">
        <div>
            <div class="pms-kpi-icon tone-amber"><i class="bi bi-pencil-square"></i></div>
            <div class="pms-kpi-label">Preliminary (Draft)</div>
            <div class="pms-kpi-value">{{ number_format($summary['draft'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-amber">Pending Finalization</span>
    </div>
    <div class="pms-kpi-card tone-blue">
        <div>
            <div class="pms-kpi-icon tone-blue"><i class="bi bi-patch-check-fill"></i></div>
            <div class="pms-kpi-label">Finalized (Approved)</div>
            <div class="pms-kpi-value">{{ number_format($summary['approved'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-blue">Radiologist Verified</span>
    </div>
    <div class="pms-kpi-card tone-green">
        <div>
            <div class="pms-kpi-icon tone-green"><i class="bi bi-send-check-fill"></i></div>
            <div class="pms-kpi-label">Released (Official)</div>
            <div class="pms-kpi-value">{{ number_format($summary['released'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-green">Available to Physician</span>
    </div>
</div>

{{-- Structured Results Table --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <form method="GET" action="{{ route('radiology.results.index') }}" class="d-flex flex-wrap gap-2 align-items-center flex-grow-1">
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   class="form-control form-control-sm"
                   placeholder="Search patient, request no, findings…"
                   style="max-width: 260px;">

            <select name="modality" class="form-select form-select-sm" style="max-width: 155px;" onchange="this.form.submit()">
                <option value="">All Modalities</option>
                @foreach($modalities as $mod)
                    <option value="{{ $mod }}" {{ request('modality') === $mod ? 'selected' : '' }}>{{ $mod }}</option>
                @endforeach
            </select>

            @if(!($isScopedDoctor ?? false))
                <select name="status" class="form-select form-select-sm" style="max-width: 155px;" onchange="this.form.submit()">
                    <option value="">All Result Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>
                            {{ $st === 'Draft' ? 'Draft (Preliminary)' : ($st === 'Approved' ? 'Approved (Finalized)' : 'Released (Official)') }}
                        </option>
                    @endforeach
                </select>
            @endif

            <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
            @if(request()->hasAny(['search', 'modality', 'status']))
                <a href="{{ route('radiology.results.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
            @endif
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Patient</th>
                        <th>Request No</th>
                        <th>Procedure</th>
                        <th>Examination Date</th>
                        <th>Findings / Result Summary</th>
                        <th>Interpreting Radiologist</th>
                        <th>Result Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($results as $res)
                        @php
                            $req = $res->radiologyRequest;
                            $examDate = $req?->completed_at ?? $req?->started_at ?? $req?->requested_at ?? $res->created_at;
                            $imgCount = $req?->images?->count() ?? 0;
                        @endphp
                        <tr>
                            <td>
                                @if($req?->patient)
                                    <div class="fw-semibold text-dark">{{ $req->patient->last_name }}, {{ $req->patient->first_name }}</div>
                                    <span class="text-muted font-monospace" style="font-size: 0.74rem;">{{ $req->patient->patient_no }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($req)
                                    <a href="{{ route('radiology.requests.show', $req) }}" class="fw-semibold font-monospace text-decoration-none">
                                        {{ $req->request_no }}
                                    </a>
                                    @if($imgCount > 0)
                                        <div>
                                            <a href="{{ route('radiology.requests.show', $req) }}#imaging-files-section" class="text-muted text-decoration-none" style="font-size: 0.72rem;">
                                                <i class="bi bi-images me-1 text-primary"></i>{{ $imgCount }} scan{{ $imgCount === 1 ? '' : 's' }}
                                            </a>
                                        </div>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($req)
                                    <span class="badge bg-secondary font-monospace">{{ $req->modality }}</span>
                                    <div class="text-dark mt-1">{{ $req->body_part }}</div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-nowrap text-muted">
                                {{ $examDate?->format('M d, Y') }}<br>
                                <span style="font-size: 0.72rem;">{{ $examDate?->format('H:i') }}</span>
                            </td>
                            <td style="max-width: 280px;">
                                <div class="fw-semibold text-dark text-truncate" title="{{ $res->impression }}">
                                    {{ \Illuminate\Support\Str::limit($res->impression, 72) }}
                                </div>
                                <div class="text-muted text-truncate" style="font-size: 0.74rem;" title="{{ $res->findings }}">
                                    {{ \Illuminate\Support\Str::limit($res->findings, 90) }}
                                </div>
                            </td>
                            <td>
                                <div class="fw-medium text-dark">{{ $res->radiologist?->name ?? 'Unassigned' }}</div>
                                @if($res->approved_at)
                                    <div class="text-muted" style="font-size: 0.72rem;">Finalized {{ $res->approved_at->format('M d, H:i') }}</div>
                                @endif
                            </td>
                            <td>
                                @if($res->status === 'Released')
                                    <span class="badge bg-success">Released</span>
                                @elseif($res->status === 'Approved')
                                    <span class="badge bg-primary">Finalized</span>
                                @else
                                    <span class="badge bg-warning text-dark">Draft</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <x-kebab-menu label="Actions for Radiology Result #{{ $res->id }}">
                                    @if($req)
                                        <li>
                                            <a href="{{ route('radiology.requests.show', $req) }}" class="dropdown-item">
                                                <i class="bi bi-images text-primary"></i> View Examination &amp; Scans
                                            </a>
                                        </li>
                                    @endif
                                    <li>
                                        <a href="{{ route('radiology.reports.show', $res) }}" class="dropdown-item">
                                            <i class="bi bi-file-earmark-medical text-info"></i> Open Formal Report
                                        </a>
                                    </li>
                                    @can('update', $res)
                                        <li>
                                            <a href="{{ route('radiology.reports.edit', $res) }}" class="dropdown-item">
                                                <i class="bi bi-pencil text-secondary"></i> Edit Draft Findings
                                            </a>
                                        </li>
                                    @endcan
                                    @can('approve', $res)
                                        <li>
                                            <form method="POST" action="{{ route('radiology.reports.approve', $res) }}" onsubmit="return confirm('Finalize and approve this radiology examination result?');">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="dropdown-item text-success">
                                                    <i class="bi bi-check2-square"></i> Finalize Result
                                                </button>
                                            </form>
                                        </li>
                                    @endcan
                                    @include('partials._secure_export_menu_items', [
                                        'resourceType' => 'radiology_report',
                                        'resourceId'   => $res->id,
                                        'label'        => 'Radiology Report — ' . ($req?->request_no ?? ('Report #' . $res->id)),
                                        'printLabel'   => 'Print Official Report',
                                        'divider'      => true,
                                    ])
                                </x-kebab-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-journal-x fs-3 d-block mb-2 opacity-50"></i>
                                No structured radiology results found matching your criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($results->hasPages())
        <div class="card-footer bg-white">{{ $results->links() }}</div>
    @endif
</div>
@endsection
