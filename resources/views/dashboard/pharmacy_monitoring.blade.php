@extends('layouts.app')
@section('title', $isSuperAdmin ? 'Pharmacy Monitoring (Read-Only)' : 'Pharmacy Operational Monitoring')
@section('page-title', $isSuperAdmin ? 'Pharmacy (PMS) Monitoring — Read-Only' : 'Pharmacy (PMS) Operational Monitoring')
@section('breadcrumb')
    <li class="breadcrumb-item active">Pharmacy Monitoring</li>
@endsection

@section('content')
{{-- ── Role Oversight Banner ── --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius: 0.85rem;">
    <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 {{ $isSuperAdmin ? 'bg-dark text-white' : 'bg-primary-subtle text-primary' }} d-flex align-items-center justify-content-center" style="width:46px; height:46px; font-size:1.25rem;">
                <i class="bi {{ $isSuperAdmin ? 'bi-shield-lock' : 'bi-binoculars' }}"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h5 class="mb-0 fw-bold">{{ $isSuperAdmin ? 'Super Admin Pharmacy Monitoring' : 'Admin Pharmacy Operational Monitoring' }}</h5>
                    <span class="badge bg-secondary-subtle text-secondary-emphasis border">Read-Only Oversight</span>
                </div>
                <div class="text-muted small">
                    {{ $isSuperAdmin
                        ? 'System-level read-only visibility into prescriptions, dispensing progress, medication inventory, sales, purchase orders, and Pharmacy audit history.'
                        : 'Operational monitoring of hospital prescriptions, dispensing progress, medication stock alerts, purchase orders, sales summary, and Pharmacy reports.' }}
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('pharmacy.prescriptions.index') }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-clipboard2-pulse me-1"></i>Prescription Monitoring
            </a>
            <a href="{{ route('pharmacy.medicines.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-box-seam me-1"></i>Inventory Monitoring
            </a>
            <a href="{{ route('reports.pharmacy.activity') }}" class="btn btn-sm btn-outline-success">
                <i class="bi bi-bar-chart me-1"></i>Pharmacy Reports
            </a>
            @if($isSuperAdmin)
                <a href="{{ route('super-admin.audit-vault.index', ['module' => 'Pharmacy']) }}" class="btn btn-sm btn-dark">
                    <i class="bi bi-clock-history me-1"></i>Audit History
                </a>
            @endif
        </div>
    </div>
</div>

{{-- ── Operational & System-Level KPI Grid ── --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 0.85rem;">
            <div class="card-body p-3">
                <div class="text-muted small fw-semibold text-uppercase">Total Prescriptions</div>
                <div class="fs-3 fw-bold text-primary">{{ number_format($stats['total_prescriptions']) }}</div>
                <div class="small text-muted">Hospital-wide clinical orders</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 0.85rem;">
            <div class="card-body p-3">
                <div class="text-muted small fw-semibold text-uppercase">Pending Prescriptions</div>
                <div class="fs-3 fw-bold text-warning">{{ number_format($stats['pending_prescriptions']) }}</div>
                <div class="small text-muted">Awaiting pharmacist dispensing</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 0.85rem;">
            <div class="card-body p-3">
                <div class="text-muted small fw-semibold text-uppercase">Partially Dispensed</div>
                <div class="fs-3 fw-bold text-info">{{ number_format($stats['partially_dispensed']) }}</div>
                <div class="small text-muted">Active partial fulfillment</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 0.85rem;">
            <div class="card-body p-3">
                <div class="text-muted small fw-semibold text-uppercase">Fully Dispensed</div>
                <div class="fs-3 fw-bold text-success">{{ number_format($stats['dispensed_total']) }}</div>
                <div class="small text-muted">{{ number_format($stats['dispensed_today']) }} dispensed today</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 0.85rem;">
            <div class="card-body p-3">
                <div class="text-muted small fw-semibold text-uppercase">Total Medication Products</div>
                <div class="fs-3 fw-bold text-dark">{{ number_format($stats['total_products']) }}</div>
                <div class="small text-muted">Monitored stock catalog</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 0.85rem;">
            <div class="card-body p-3">
                <div class="text-muted small fw-semibold text-uppercase">Low-Stock Medications</div>
                <div class="fs-3 fw-bold text-warning">{{ number_format($stats['low_stock']) }}</div>
                <div class="small text-muted">At or below reorder threshold</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 0.85rem;">
            <div class="card-body p-3">
                <div class="text-muted small fw-semibold text-uppercase">Out-of-Stock Medications</div>
                <div class="fs-3 fw-bold text-danger">{{ number_format($stats['out_of_stock']) }}</div>
                <div class="small text-muted">Immediate replenishment alert</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 0.85rem;">
            <div class="card-body p-3">
                <div class="text-muted small fw-semibold text-uppercase">Pending Purchase Orders</div>
                <div class="fs-3 fw-bold text-primary">{{ number_format($stats['pending_purchase_orders']) }}</div>
                <div class="small text-muted">
                    Sales Today: &#8369;{{ number_format($stats['sales_today'], 2) }} ({{ $stats['sales_today_count'] }})
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Lower Split: Recent Prescription Activity + Stock Alerts & Pharmacy Staff Activity ── --}}
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 0.85rem;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><i class="bi bi-clipboard2-pulse text-primary me-2"></i>Recent Prescription Monitoring</h6>
                <a href="{{ route('pharmacy.prescriptions.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Rx No</th>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Status</th>
                                <th class="text-end pe-3">Inspect</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentPrescriptions as $rx)
                                @php
                                    $isPartial = $rx->status === 'Pending' && $rx->total_dispensed_quantity > 0 && $rx->total_remaining_quantity > 0;
                                    $dispStatus = $isPartial ? 'Partially Dispensed' : $rx->status;
                                @endphp
                                <tr>
                                    <td class="ps-3 fw-bold font-monospace">{{ $rx->prescription_no }}</td>
                                    <td>{{ $rx->patient ? ($rx->patient->last_name . ', ' . $rx->patient->first_name) : 'N/A' }}</td>
                                    <td>{{ $rx->doctor->name ?? '—' }}</td>
                                    <td>
                                        <span class="badge {{ $dispStatus === 'Dispensed' ? 'bg-success' : ($dispStatus === 'Partially Dispensed' ? 'bg-info text-dark' : 'bg-warning text-dark') }}">
                                            {{ $dispStatus }}
                                        </span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('pharmacy.prescriptions.show', $rx) }}" class="btn btn-sm btn-outline-secondary">View</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center py-4 text-muted">No prescriptions recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5 d-flex flex-column gap-3">
        {{-- Stock Alerts Card --}}
        <div class="card border-0 shadow-sm" style="border-radius: 0.85rem;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><i class="bi bi-exclamation-triangle text-warning me-2"></i>Stock Alerts</h6>
                <a href="{{ route('pharmacy.medicines.index') }}" class="btn btn-sm btn-outline-secondary">Inventory</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr><th class="ps-3">Medication</th><th class="text-end">Available</th><th class="text-end pe-3">Status</th></tr>
                        </thead>
                        <tbody>
                            @forelse($stockAlerts as $item)
                                <tr>
                                    <td class="ps-3 fw-semibold">{{ $item['name'] }}</td>
                                    <td class="text-end font-monospace">{{ $item['qty'] }}</td>
                                    <td class="text-end pe-3">
                                        <span class="badge {{ $item['stock_key'] === 'out' ? 'bg-danger' : 'bg-warning text-dark' }}">
                                            {{ $item['stock_key'] === 'out' ? 'Out of Stock' : 'Low Stock' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center py-3 text-muted">All monitored medications are adequately stocked.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Pharmacy Staff Activity & Audit Summary --}}
        <div class="card border-0 shadow-sm" style="border-radius: 0.85rem;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history text-primary me-2"></i>Recent Pharmacy Activity</h6>
                @if($isSuperAdmin)
                    <a href="{{ route('super-admin.audit-vault.index', ['module' => 'Pharmacy']) }}" class="btn btn-sm btn-outline-dark">Full Audit</a>
                @endif
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush small">
                    @forelse($recentPharmacyLogs as $log)
                        <div class="list-group-item px-3 py-2">
                            <div class="d-flex justify-content-between gap-2">
                                <span class="fw-semibold text-dark">{{ $log->action }}</span>
                                <span class="text-muted text-nowrap">{{ $log->logged_at ? \Carbon\Carbon::parse($log->logged_at)->format('M d, H:i') : '' }}</span>
                            </div>
                            <div class="text-muted">{{ $log->user->name ?? 'System' }} — {{ Str::limit((string) $log->description, 95) }}</div>
                        </div>
                    @empty
                        <div class="p-3 text-center text-muted">No Pharmacy audit activity recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
