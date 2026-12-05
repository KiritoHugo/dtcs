@extends('layouts.app')
@section('title', 'Radiology Reports')
@section('page-title', 'Radiology Reports')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('radiology.dashboard') }}">RIS</a></li>
    <li class="breadcrumb-item active">Reports</li>
@endsection
@section('content')
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div>
                <h6 class="mb-0 fw-semibold text-secondary"><i class="bi bi-file-earmark-medical me-2"></i>Formal Diagnostic Reports</h6>
                <small class="text-muted">Review finalized clinical interpretation documents, print official reports, and release to requesting physicians.</small>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <a href="{{ route('radiology.results.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-journal-medical me-1"></i>Radiology Results</a>
            @can('create', \App\Models\RadiologyReport::class)
                <a href="{{ route('radiology.reports.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>New Draft Report</a>
            @endcan
        </div>
    </div>
    <div class="card-header bg-light border-top-0 py-2">
        <form method="GET" action="{{ route('radiology.reports.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search patient, request no, impression…" style="max-width: 240px;">
            @if(!($isScopedDoctor ?? false))
                <select name="status" class="form-select form-select-sm" style="width: 175px;" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="Finalized" {{ request('status') === 'Finalized' ? 'selected' : '' }}>Finalized (Approved &amp; Released)</option>
                    @foreach(['Draft', 'Approved', 'Released'] as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
            @if(request()->hasAny(['status', 'search']))
                <a href="{{ route('radiology.reports.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
            @endif
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Report No</th>
                        <th>Request No</th>
                        <th>Patient</th>
                        <th>Modality (Region)</th>
                        <th>Radiologist</th>
                        <th>Status</th>
                        <th>Created Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reports as $rpt)
                        <tr>
                            <td><a href="{{ route('radiology.reports.show', $rpt) }}" class="fw-bold">{{ $rpt->report_no ?? ('ID: ' . $rpt->id) }}</a></td>
                            <td>
                                @if($rpt->radiologyRequest)
                                    <a href="{{ route('radiology.requests.show', $rpt->radiologyRequest) }}">{{ $rpt->radiologyRequest->request_no }}</a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($rpt->radiologyRequest && $rpt->radiologyRequest->patient)
                                    {{ $rpt->radiologyRequest->patient->last_name }}, {{ $rpt->radiologyRequest->patient->first_name }}<br>
                                    <small class="text-muted">{{ $rpt->radiologyRequest->patient->patient_no }}</small>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($rpt->radiologyRequest)
                                    <span class="fw-semibold text-secondary">{{ $rpt->radiologyRequest->modality }}</span><br>
                                    <small class="text-muted">{{ $rpt->radiologyRequest->body_part }}</small>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>{{ $rpt->radiologist?->name ?? 'Unassigned' }}</td>
                            <td><span class="badge bg-{{ $rpt->statusBadge }}">{{ $rpt->status }}</span></td>
                            <td><small class="text-muted">{{ $rpt->created_at->format('M d, Y H:i') }}</small></td>
                            <td class="text-end">
                                <x-kebab-menu label="Actions for Radiology Report #{{ $rpt->id }}">
                                    <li>
                                        <a href="{{ route('radiology.reports.show', $rpt) }}" class="dropdown-item">
                                            <i class="bi bi-eye text-primary"></i> View Diagnostic Report
                                        </a>
                                    </li>
                                    @if($rpt->status === 'Approved')
                                        @can('release', $rpt)
                                            <li>
                                                <form method="POST" action="{{ route('radiology.reports.release', $rpt) }}" onsubmit="return confirm('Release this finalized report to the requesting physician?');">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="dropdown-item text-success">
                                                        <i class="bi bi-send-check"></i> Release Report to Doctor
                                                    </button>
                                                </form>
                                            </li>
                                        @endcan
                                    @endif
                                    @can('update', $rpt)
                                        <li>
                                            <a href="{{ route('radiology.reports.edit', $rpt) }}" class="dropdown-item">
                                                <i class="bi bi-pencil text-secondary"></i> Edit Diagnostic Report
                                            </a>
                                        </li>
                                    @endcan
                                    @include('partials._secure_export_menu_items', [
                                        'resourceType' => 'radiology_report',
                                        'resourceId'   => $rpt->id,
                                        'label'        => 'Radiology Report — ' . ($rpt->radiologyRequest?->request_no ?? ('Report #' . $rpt->id)),
                                        'printLabel'   => 'Print Diagnostic Report',
                                        'divider'      => true,
                                    ])
                                    @can('delete', $rpt)
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="POST" action="{{ route('radiology.reports.destroy', $rpt) }}" onsubmit="return confirm('Are you sure you want to delete this draft report?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger">
                                                    <i class="bi bi-trash"></i> Delete Draft Report
                                                </button>
                                            </form>
                                        </li>
                                    @endcan
                                </x-kebab-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No diagnostic reports found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($reports->hasPages())
        <div class="card-footer">{{ $reports->links() }}</div>
    @endif
</div>
@endsection
