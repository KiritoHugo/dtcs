@extends('layouts.app')
@section('title', 'Specimen Directory')
@section('page-title', 'Laboratory Specimen Records')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.dashboard') }}">LIS</a></li>
    <li class="breadcrumb-item"><a href="{{ route('lab.requests.index') }}">Lab Requests</a></li>
    <li class="breadcrumb-item active">Specimens</li>
@endsection

@section('content')
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <span class="fw-bold text-primary"><i class="bi bi-search me-2"></i>Identify Specimen by Specimen ID</span>
            <div class="text-muted small">Routine specimen processing is managed directly inside <a href="{{ route('lab.requests.index') }}">Lab Requests</a>.</div>
        </div>
        <a href="{{ route('lab.requests.index') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-list-task me-1"></i>Open Lab Requests
        </a>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('lab.specimens.index') }}" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="specIdLookup" class="form-label small fw-semibold mb-1">Specimen ID</label>
                <input type="text" id="specIdLookup" name="specimen_id" value="{{ request('specimen_id') }}" class="form-control form-control-sm font-monospace" placeholder="Enter Specimen ID (e.g., SPEC-2026-00006)">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Identify Specimen</button>
                @if(request()->filled('specimen_id'))
                    <a href="{{ route('lab.specimens.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
                @endif
            </div>
        </form>

        @if(!empty($lookupError))
            <div class="alert alert-danger py-2 px-3 mt-3 mb-0 small">{{ $lookupError }}</div>
        @endif

        @if(!empty($matchedSpecimen))
            <div class="border rounded-3 p-3 mt-3 bg-light small">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="font-monospace fw-bold fs-6 me-2">{{ $matchedSpecimen->specimen_no }}</span>
                        <span class="badge {{ $matchedSpecimen->status_badge_class }}">{{ $matchedSpecimen->status }}</span>
                        <div class="mt-1">
                            <strong>Patient:</strong> {{ $matchedSpecimen->patient?->full_name }} ({{ $matchedSpecimen->patient?->patient_no }})
                            &bull; <strong>Request:</strong> <span class="font-monospace">{{ $matchedSpecimen->labRequest?->request_no }}</span>
                            &bull; <strong>Specimen:</strong> {{ $matchedSpecimen->specimen_type }}@if($matchedSpecimen->container_type) ({{ $matchedSpecimen->container_type }})@endif
                        </div>
                        <div class="text-muted"><strong>Associated Tests:</strong> {{ $matchedSpecimen->associated_tests_summary }}</div>
                    </div>
                    <div class="d-flex gap-2">
                        @if($matchedSpecimen->labRequest)
                            <a href="{{ route('lab.requests.show', $matchedSpecimen->labRequest) }}" class="btn btn-sm btn-primary">Open Lab Request</a>
                        @endif
                        <a href="{{ route('lab.specimens.show', $matchedSpecimen) }}" class="btn btn-sm btn-outline-secondary">History</a>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <form method="GET" action="{{ route('lab.specimens.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search Specimen ID, request, patient, test…" style="max-width: 260px;">
            <select name="status" class="form-select form-select-sm" style="max-width: 170px;" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">Search</button>
            @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('lab.specimens.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
            @endif
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Specimen ID</th>
                        <th>Request No.</th>
                        <th>Patient</th>
                        <th>Associated Tests</th>
                        <th>Specimen Type / Container</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($specimens as $specimen)
                        <tr>
                            <td class="font-monospace fw-semibold">
                                <a href="{{ route('lab.specimens.show', $specimen) }}">{{ $specimen->specimen_no }}</a>
                            </td>
                            <td class="font-monospace">
                                @if($specimen->labRequest)
                                    <a href="{{ route('lab.requests.show', $specimen->labRequest) }}">{{ $specimen->labRequest->request_no }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $specimen->patient?->full_name ?? 'Unknown' }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $specimen->patient?->patient_no }}</div>
                            </td>
                            <td>{{ $specimen->associated_tests_summary }}</td>
                            <td>
                                <div>{{ $specimen->specimen_type }}</div>
                                @if($specimen->container_type)
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $specimen->container_type }}</div>
                                @endif
                            </td>
                            <td><span class="badge {{ $specimen->status_badge_class }}">{{ $specimen->status }}</span></td>
                            <td class="text-end text-nowrap">
                                <x-kebab-menu label="Actions for {{ $specimen->specimen_no }}">
                                    <li>
                                        <a href="{{ route('lab.specimens.show', $specimen) }}" class="dropdown-item">
                                            <i class="bi bi-clock-history text-primary"></i> View Specimen History
                                        </a>
                                    </li>
                                    @if($specimen->labRequest)
                                        <li>
                                            <a href="{{ route('lab.requests.show', $specimen->labRequest) }}" class="dropdown-item">
                                                <i class="bi bi-clipboard2-pulse text-secondary"></i> Open Lab Request
                                            </a>
                                        </li>
                                    @endif
                                    @include('partials._secure_export_menu_items', [
                                        'resourceType' => 'lab_specimen',
                                        'resourceId'   => $specimen->id,
                                        'label'        => 'Lab Specimen — ' . $specimen->specimen_no,
                                        'divider'      => true,
                                    ])
                                </x-kebab-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No specimen records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($specimens->hasPages())
        <div class="card-footer bg-white">{{ $specimens->links() }}</div>
    @endif
</div>
@endsection
