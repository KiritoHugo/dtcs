@extends('layouts.app')
@section('title', 'Test Catalog & Reference Ranges')
@section('page-title', 'Laboratory Test Catalog & Reference Ranges')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.dashboard') }}">LIS</a></li>
    <li class="breadcrumb-item active">Test Catalog &amp; Reference Ranges</li>
@endsection

@section('content')
{{-- Page Header Bar --}}
<div class="pms-top-bar">
    <div class="pms-top-left">
        <div class="pms-top-icon"><i class="bi bi-book-half"></i></div>
        <div>
            <h1 class="pms-top-title">Test Catalog &amp; Reference Ranges</h1>
            <p class="pms-top-sub">Laboratory test specifications, versioned clinical reference ranges, approved critical thresholds, and read-only service pricing</p>
        </div>
    </div>
</div>

{{-- Pastel KPI Strip --}}
<div class="pms-kpi-grid pms-kpi-grid-4">
    <div class="pms-kpi-card tone-blue">
        <div>
            <div class="pms-kpi-icon tone-blue"><i class="bi bi-journal-bookmark-fill"></i></div>
            <div class="pms-kpi-label">Catalog Tests</div>
            <div class="pms-kpi-value">{{ number_format($summary['total_tests']) }}</div>
        </div>
        <span class="pms-kpi-link tone-blue">Registered Procedures</span>
    </div>
    <div class="pms-kpi-card tone-green">
        <div>
            <div class="pms-kpi-icon tone-green"><i class="bi bi-check-circle-fill"></i></div>
            <div class="pms-kpi-label">Available Tests</div>
            <div class="pms-kpi-value">{{ number_format($summary['available_tests']) }}</div>
        </div>
        <span class="pms-kpi-link tone-green">Active for Ordering</span>
    </div>
    <div class="pms-kpi-card tone-purple">
        <div>
            <div class="pms-kpi-icon tone-purple"><i class="bi bi-rulers"></i></div>
            <div class="pms-kpi-label">Versioned Ranges</div>
            <div class="pms-kpi-value">{{ number_format($summary['with_ranges']) }}</div>
        </div>
        <span class="pms-kpi-link tone-purple">Population Profiles</span>
    </div>
    <div class="pms-kpi-card tone-red">
        <div>
            <div class="pms-kpi-icon tone-red"><i class="bi bi-exclamation-octagon-fill"></i></div>
            <div class="pms-kpi-label">Approved Critical Limits</div>
            <div class="pms-kpi-value">{{ number_format($summary['with_critical_lims']) }}</div>
        </div>
        <span class="pms-kpi-link tone-red">Alert Thresholds Set</span>
    </div>
</div>

@if(($summary['incomplete_config'] ?? 0) > 0)
<div class="alert alert-warning border d-flex align-items-center justify-content-between gap-2 small mb-3">
    <div>
        <i class="bi bi-exclamation-triangle-fill me-1"></i>
        <strong>{{ $summary['incomplete_config'] }} active test(s)</strong> have missing Specimen Type or Collection Container configurations and cannot be ordered until completed.
    </div>
    <a href="{{ route('lab.catalog.index', ['config_status' => 'incomplete']) }}" class="btn btn-sm btn-warning py-0 px-2 text-nowrap">View Incomplete</a>
</div>
@endif

<div class="alert alert-light border d-flex align-items-center gap-2 small mb-3">
    <i class="bi bi-lock-fill text-primary"></i>
    <div>
        <strong>Pricing Governance:</strong> Approved service prices and Stat/Emergency surcharges are displayed as <strong>read-only</strong> for laboratory personnel. Pricing modifications remain strictly under Admin Operational Pricing Administration.
    </div>
</div>

{{-- Catalog Table --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <form method="GET" action="{{ route('lab.catalog.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search code, test name, specimen…" style="max-width: 250px;">
            <select name="category_id" class="form-select form-select-sm" style="max-width: 190px;" onchange="this.form.submit()">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ (string) request('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="availability" class="form-select form-select-sm" style="max-width: 190px;" onchange="this.form.submit()">
                <option value="">All Availability</option>
                @foreach(\App\Models\LabTest::AVAILABILITY_STATUSES as $st)
                    <option value="{{ $st }}" {{ request('availability') === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>
            <select name="config_status" class="form-select form-select-sm" style="max-width: 185px;" onchange="this.form.submit()">
                <option value="">All Specimen Config</option>
                <option value="complete" {{ request('config_status') === 'complete' ? 'selected' : '' }}>Configured</option>
                <option value="incomplete" {{ request('config_status') === 'incomplete' ? 'selected' : '' }}>Incomplete Config</option>
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
            @if(request()->hasAny(['search', 'category_id', 'availability', 'config_status']))
                <a href="{{ route('lab.catalog.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
            @endif
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Test Code</th>
                        <th>Test Name</th>
                        <th>Category</th>
                        <th>Specimen / Container</th>
                        <th>Unit</th>
                        <th>Reference Ranges</th>
                        <th>Critical Thresholds</th>
                        <th>Expected TAT</th>
                        <th>Availability</th>
                        <th class="text-end">Service Price <i class="bi bi-lock-fill text-muted" title="Read-only"></i></th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tests as $test)
                        <tr>
                            <td class="font-monospace fw-semibold">{{ $test->code }}</td>
                            <td>
                                <a href="{{ route('lab.catalog.show', $test) }}" class="fw-semibold text-decoration-none">{{ $test->name }}</a>
                                @if($test->method)
                                    <div class="text-muted" style="font-size: 0.72rem;">Method: {{ $test->method }}</div>
                                @endif
                            </td>
                            <td>{{ $test->category?->name ?? 'General' }}</td>
                            <td>
                                @if($test->is_panel)
                                    <span class="badge bg-info-subtle text-info-emphasis border">Panel &middot; Per Component</span>
                                    @if(! $test->hasCompleteSpecimenConfig())
                                        <div class="text-danger mt-1" style="font-size: 0.72rem;"><i class="bi bi-exclamation-circle me-1"></i>Component config incomplete</div>
                                    @endif
                                @else
                                    @if($test->hasValidSpecimenType())
                                        <div class="fw-medium">{{ $test->specimen_type }}</div>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border">Missing Specimen Type</span>
                                    @endif
                                    @if($test->hasValidRequiredContainer())
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $test->required_container }}</div>
                                    @else
                                        <div class="mt-1"><span class="badge bg-warning-subtle text-warning-emphasis border">Missing Container</span></div>
                                    @endif
                                @endif
                            </td>
                            <td>{{ $test->unit ?: '—' }}</td>
                            <td>
                                @if($test->activeReferenceRanges->isNotEmpty())
                                    <span class="badge bg-primary-subtle text-primary border">{{ $test->activeReferenceRanges->count() }} active profile(s)</span>
                                @elseif($test->normal_range)
                                    <span class="text-muted">{{ $test->normal_range }}</span>
                                @else
                                    <span class="text-muted">Not configured</span>
                                @endif
                            </td>
                            <td>
                                @if($test->hasApprovedCriticalThresholds())
                                    <span class="badge bg-danger-subtle text-danger border">
                                        @if($test->critical_low !== null) Low ≤ {{ rtrim(rtrim((string) $test->critical_low, '0'), '.') }} @endif
                                        @if($test->critical_low !== null && $test->critical_high !== null) · @endif
                                        @if($test->critical_high !== null) High ≥ {{ rtrim(rtrim((string) $test->critical_high, '0'), '.') }} @endif
                                    </span>
                                @else
                                    <span class="text-muted">None approved</span>
                                @endif
                            </td>
                            <td class="text-nowrap">{{ $test->turnaround_display }}</td>
                            <td>
                                @php $avail = $test->availability_status ?? 'Available'; @endphp
                                <span class="badge bg-{{ $avail === 'Available' ? 'success' : ($avail === 'Outsourced' ? 'info text-dark' : 'warning text-dark') }}">
                                    {{ $avail }}
                                </span>
                            </td>
                            <td class="text-end font-monospace">
                                <div class="fw-semibold">₱{{ number_format((float) $test->price, 2) }}</div>
                                @if((float) ($test->stat_surcharge ?? 0) > 0 || (float) ($test->emergency_surcharge ?? 0) > 0)
                                    <div class="text-muted" style="font-size: 0.7rem;">
                                        STAT +₱{{ number_format((float) ($test->stat_surcharge ?? 0), 2) }} · EMER +₱{{ number_format((float) ($test->emergency_surcharge ?? 0), 2) }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-end">
                                <x-kebab-menu label="Actions for {{ $test->code }}">
                                    <li>
                                        <a href="{{ route('lab.catalog.show', $test) }}" class="dropdown-item">
                                            <i class="bi bi-sliders text-primary"></i> Configure Test
                                        </a>
                                    </li>
                                </x-kebab-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-5 text-muted">No laboratory tests found in catalog.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($tests->hasPages())
        <div class="card-footer bg-white">{{ $tests->links() }}</div>
    @endif
</div>
@endsection
