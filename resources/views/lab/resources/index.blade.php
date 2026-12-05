@extends('layouts.app')
@section('title', 'Lab Resource Monitoring')
@section('page-title', 'Laboratory Reagent & Consumable Monitoring')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.dashboard') }}">LIS</a></li>
    <li class="breadcrumb-item active">Lab Resource Monitoring</li>
@endsection

@section('content')
{{-- Page Header Bar --}}
<div class="pms-top-bar">
    <div class="pms-top-left">
        <div class="pms-top-icon"><i class="bi bi-box-seam"></i></div>
        <div>
            <h1 class="pms-top-title">Lab Resource Monitoring</h1>
            <p class="pms-top-sub">Read-only visibility into laboratory reagents, consumables, lot numbers, and expiration status</p>
        </div>
    </div>
</div>

{{-- Pastel KPI Summary Strip --}}
<div class="pms-kpi-grid">
    <a href="{{ route('lab.resources.index') }}" class="pms-kpi-card tone-blue">
        <div>
            <div class="pms-kpi-icon tone-blue"><i class="bi bi-boxes"></i></div>
            <div class="pms-kpi-label">Monitored Items</div>
            <div class="pms-kpi-value">{{ number_format($summary['total']) }}</div>
        </div>
        <span class="pms-kpi-link tone-blue">All Resources <i class="bi bi-arrow-right"></i></span>
    </a>
    <a href="{{ route('lab.resources.index', ['stock_status' => 'Available']) }}" class="pms-kpi-card tone-green">
        <div>
            <div class="pms-kpi-icon tone-green"><i class="bi bi-check-circle-fill"></i></div>
            <div class="pms-kpi-label">Available</div>
            <div class="pms-kpi-value">{{ number_format($summary['available']) }}</div>
        </div>
        <span class="pms-kpi-link tone-green">Ready for Use <i class="bi bi-arrow-right"></i></span>
    </a>
    <a href="{{ route('lab.resources.index', ['stock_status' => 'Low Stock']) }}" class="pms-kpi-card tone-amber">
        <div>
            <div class="pms-kpi-icon tone-amber"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div class="pms-kpi-label">Low Stock</div>
            <div class="pms-kpi-value">{{ number_format($summary['low_stock']) }}</div>
        </div>
        <span class="pms-kpi-link tone-amber">Needs Requisition <i class="bi bi-arrow-right"></i></span>
    </a>
    <a href="{{ route('lab.resources.index', ['stock_status' => 'Out of Stock']) }}" class="pms-kpi-card tone-red">
        <div>
            <div class="pms-kpi-icon tone-red"><i class="bi bi-slash-circle-fill"></i></div>
            <div class="pms-kpi-label">Out of Stock</div>
            <div class="pms-kpi-value">{{ number_format($summary['out_of_stock']) }}</div>
        </div>
        <span class="pms-kpi-link tone-red">Depleted Lots <i class="bi bi-arrow-right"></i></span>
    </a>
    <a href="{{ route('lab.resources.index', ['stock_status' => 'Near Expiry']) }}" class="pms-kpi-card tone-purple">
        <div>
            <div class="pms-kpi-icon tone-purple"><i class="bi bi-hourglass-split"></i></div>
            <div class="pms-kpi-label">Near Expiry</div>
            <div class="pms-kpi-value">{{ number_format($summary['near_expiry']) }}</div>
        </div>
        <span class="pms-kpi-link tone-purple">Within 60 Days <i class="bi bi-arrow-right"></i></span>
    </a>
    <a href="{{ route('lab.resources.index', ['stock_status' => 'Expired']) }}" class="pms-kpi-card tone-red">
        <div>
            <div class="pms-kpi-icon tone-red"><i class="bi bi-calendar-x-fill"></i></div>
            <div class="pms-kpi-label">Expired</div>
            <div class="pms-kpi-value">{{ number_format($summary['expired']) }}</div>
        </div>
        <span class="pms-kpi-link tone-red">Quarantined <i class="bi bi-arrow-right"></i></span>
    </a>
</div>

{{-- Low Stock & Expiry Warning Banner --}}
@if(($summary['low_stock'] + $summary['out_of_stock'] + $summary['near_expiry'] + $summary['expired']) > 0)
    <div class="alert alert-warning border-warning-subtle d-flex align-items-center justify-content-between flex-wrap gap-2 small mb-3">
        <div>
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            <strong>Resource Monitoring Notice:</strong>
            {{ $summary['out_of_stock'] }} Out of Stock, {{ $summary['low_stock'] }} Low Stock, {{ $summary['near_expiry'] }} Near Expiry, and {{ $summary['expired'] }} Expired reagent/consumable lot(s).
            Coordinate replenishment through the authorized <strong>Hospital Supply Chain &amp; Inventory requisition process</strong>.
        </div>
        <span class="badge bg-light text-dark border">Read-Only Monitoring</span>
    </div>
@endif

{{-- Resource Monitoring Table --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <form method="GET" action="{{ route('lab.resources.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search resource, lot, location…" style="max-width: 240px;">
            <select name="category" class="form-select form-select-sm" style="max-width: 180px;" onchange="this.form.submit()">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
            </select>
            <select name="stock_status" class="form-select form-select-sm" style="max-width: 170px;" onchange="this.form.submit()">
                <option value="">All Stock Statuses</option>
                @foreach($stockStatuses as $st)
                    <option value="{{ $st }}" {{ request('stock_status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
            @if(request()->hasAny(['search', 'category', 'stock_status']))
                <a href="{{ route('lab.resources.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
            @endif
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Resource Name</th>
                        <th>Category</th>
                        <th class="text-end">Available Qty</th>
                        <th>Unit</th>
                        <th>Lot / Batch</th>
                        <th>Expiration Date</th>
                        <th>Storage Location</th>
                        <th>Stock Status</th>
                        <th class="text-end">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($resources as $res)
                        <tr>
                            <td>
                                <a href="{{ route('lab.resources.show', $res) }}" class="fw-semibold text-decoration-none">{{ $res->name }}</a>
                                <div class="text-muted font-monospace" style="font-size: 0.72rem;">{{ $res->resource_code }}</div>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $res->category }}</span></td>
                            <td class="text-end font-monospace fw-bold">
                                {{ rtrim(rtrim(number_format((float) $res->available_quantity, 2), '0'), '.') }}
                            </td>
                            <td>{{ $res->unit }}</td>
                            <td class="font-monospace">{{ $res->lot_number ?: '—' }}</td>
                            <td class="text-nowrap">
                                @if($res->expiration_date)
                                    <span class="{{ $res->stock_status === 'Expired' ? 'text-danger fw-bold' : ($res->stock_status === 'Near Expiry' ? 'text-warning-emphasis fw-semibold' : '') }}">
                                        {{ $res->expiration_date->format('M d, Y') }}
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $res->storage_location ?: '—' }}</td>
                            <td>
                                <span class="badge {{ $res->stock_status_badge_class }}">{{ $res->stock_status }}</span>
                            </td>
                            <td class="text-end">
                                <x-kebab-menu label="Actions for {{ $res->name }}">
                                    <li>
                                        <a href="{{ route('lab.resources.show', $res) }}" class="dropdown-item">
                                            <i class="bi bi-eye text-primary"></i> View Resource Details
                                        </a>
                                    </li>
                                </x-kebab-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">No laboratory reagents or consumables match your filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
