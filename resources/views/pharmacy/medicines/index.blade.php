@extends('layouts.app')
@section('title', 'Pharmacy Stock Monitoring & Medicine Availability')
@section('page-title', 'Stock Monitoring')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item active">Stock Monitoring</li>
@endsection

@push('styles')
<style>
    .med-status-badge {
        display: inline-flex !important;
        align-items: center;
        gap: 0.35rem;
        padding: 0.35rem 0.72rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.01em;
        line-height: 1.2;
        white-space: nowrap;
    }
    .med-status-green {
        background-color: #16a34a !important;
        color: #ffffff !important;
        box-shadow: 0 1px 3px rgba(22, 163, 74, 0.25);
    }
    .med-status-orange {
        background-color: #ea580c !important;
        color: #ffffff !important;
        box-shadow: 0 1px 3px rgba(234, 88, 12, 0.25);
    }
    .med-status-red {
        background-color: #dc2626 !important;
        color: #ffffff !important;
        box-shadow: 0 1px 3px rgba(220, 38, 38, 0.25);
    }
    .med-qty-green  { color: #16a34a !important; }
    .med-qty-orange { color: #ea580c !important; }
    .med-qty-red    { color: #dc2626 !important; }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">

@if(auth()->user() && !auth()->user()->hasRole('pharmacist') && auth()->user()->hasAnyRole(['admin', 'super_admin']))
<div class="alert alert-light border shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" style="border-radius: 0.75rem;">
    <div class="d-flex align-items-center gap-2 small">
        <i class="bi bi-box-seam text-primary"></i>
        <span>
            <strong>{{ auth()->user()->hasRole('super_admin') ? 'Super Admin' : 'Admin' }} Inventory Monitoring (Read-Only):</strong>
            Viewing real-time pharmacy stock balances, low-stock alerts, out-of-stock medications, and batch expiration status.
        </span>
    </div>
    <span class="badge bg-secondary-subtle text-secondary border">Read-Only Monitoring</span>
</div>
@endif

{{-- ── Provider Error Banner (if stock provider is unavailable) ── --}}
@if(!empty($providerError))
<div class="alert alert-danger border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
    <i class="bi bi-exclamation-octagon-fill fs-4 me-3 text-danger"></i>
    <div>
        <h6 class="alert-heading fw-bold mb-1">Stock Integration Error</h6>
        <p class="mb-0 small">{{ $errorMessage ?: 'Medicine availability is currently unavailable. Please try again later.' }}</p>
    </div>
</div>
@endif

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-xs mb-3 d-flex align-items-center" role="alert">
        <i class="bi bi-check-circle-fill me-2 fs-5"></i>
        <div>{{ session('success') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-xs mb-3 d-flex align-items-center" role="alert">
        <i class="bi bi-exclamation-octagon-fill me-2 fs-5"></i>
        <div>{{ session('error') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- ── Summary Statistics Cards ── --}}
<div class="row g-2 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-xs h-100">
            <div class="card-body p-3 d-flex flex-column justify-content-between">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-uppercase fw-bold text-muted" style="font-size: 0.68rem;">Total Medicines</span>
                    <i class="bi bi-boxes text-primary fs-5"></i>
                </div>
                <h3 class="fw-black mb-0 text-dark">{{ number_format($stats['total_medicines'] ?? 0) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-xs h-100">
            <div class="card-body p-3 d-flex flex-column justify-content-between">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-uppercase fw-bold text-muted" style="font-size: 0.68rem;">In Stock Items</span>
                    <i class="bi bi-check2-circle text-success fs-5"></i>
                </div>
                <h3 class="fw-black mb-0 text-success">{{ number_format($stats['in_stock'] ?? 0) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-xs h-100">
            <div class="card-body p-3 d-flex flex-column justify-content-between">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-uppercase fw-bold text-muted" style="font-size: 0.68rem;">Low Stock Alert</span>
                    <i class="bi bi-exclamation-triangle text-warning fs-5"></i>
                </div>
                <h3 class="fw-black mb-0 text-warning-emphasis">{{ number_format($stats['low_stock'] ?? 0) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-xs h-100">
            <div class="card-body p-3 d-flex flex-column justify-content-between">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-uppercase fw-bold text-muted" style="font-size: 0.68rem;">Attention Required</span>
                    <i class="bi bi-x-octagon text-danger fs-5"></i>
                </div>
                <h3 class="fw-black mb-0 text-danger">{{ number_format($stats['attention_required'] ?? 0) }}</h3>
            </div>
        </div>
    </div>
</div>

{{-- ── Search & Filter Controls ── --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('pharmacy.medicines.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" 
                           name="search" 
                           class="form-control border-start-0 ps-0" 
                           placeholder="Search medicine or lot number..." 
                           value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select name="stock" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all" {{ request('stock', 'all') === 'all' ? 'selected' : '' }}>All Stock Statuses</option>
                    <option value="in_stock" {{ request('stock') === 'in_stock' ? 'selected' : '' }}>In Stock (> 20)</option>
                    <option value="low" {{ request('stock') === 'low' ? 'selected' : '' }}>Low Stock (1 - 20)</option>
                    <option value="out" {{ request('stock') === 'out' ? 'selected' : '' }}>Out of Stock (0)</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="expiry" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all" {{ request('expiry', 'all') === 'all' ? 'selected' : '' }}>All Expiration Statuses</option>
                    <option value="unexpired" {{ request('expiry') === 'unexpired' ? 'selected' : '' }}>Unexpired</option>
                    <option value="expiring_soon" {{ request('expiry') === 'expiring_soon' ? 'selected' : '' }}>Expiring Soon (≤ 90d)</option>
                    <option value="expired" {{ request('expiry') === 'expired' ? 'selected' : '' }}>Expired</option>
                </select>
            </div>
            <div class="col-12 col-md-1 d-flex gap-1">
                @if(request()->hasAny(['search', 'stock', 'expiry']))
                    <a href="{{ route('pharmacy.medicines.index') }}" class="btn btn-sm btn-outline-secondary w-100" title="Reset Filters">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @else
                    <button type="submit" class="btn btn-sm btn-secondary w-100" title="Apply Filter">
                        <i class="bi bi-funnel"></i>
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>

{{-- ── Main Medicine Availability Table ── --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="mb-0 fw-bold text-dark">
                <i class="bi bi-table me-2 text-success"></i>Stock Monitoring &amp; Available Medication Catalog
            </h6>
            <p class="text-muted small mb-0">Showing {{ count($medicines) }} item(s)</p>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-3">Medicine Name</th>
                        <th class="text-center">Available Stock</th>
                        <th>Batch / Lot</th>
                        <th>Expiration Date</th>
                        <th class="text-center">Stock Status</th>
                        <th class="text-center">Expiration Status</th>
                        <th class="text-center pe-3" style="width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($medicines as $med)
                    <tr>
                        <td class="ps-3">
                            <div class="fw-bold text-dark">{{ $med['medication_name'] }}</div>
                            @if(!empty($med['dto']?->genericName))
                                <span class="small text-muted">Generic: {{ $med['dto']->genericName }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="fw-black fs-6 {{ $med['available_quantity'] == 0 ? 'med-qty-red' : ($med['available_quantity'] <= 20 ? 'med-qty-orange' : 'med-qty-green') }}">
                                {{ number_format($med['available_quantity']) }}
                            </span>
                            <span class="text-muted small d-block" style="font-size: 0.72rem;">units</span>
                        </td>
                        <td>
                            <span class="font-monospace small text-muted">{{ $med['lot_number'] ?: 'N/A' }}</span>
                        </td>
                        <td>
                            <span class="small text-muted">{{ $med['expiry_date'] ?: 'N/A' }}</span>
                        </td>
                        <td class="text-center">
                            @php
                                $stockIcon = match($med['stock_status_key']) {
                                    'in_stock' => 'bi-check-circle-fill',
                                    'low'      => 'bi-exclamation-triangle-fill',
                                    default    => 'bi-x-circle-fill',
                                };
                            @endphp
                            <span class="badge med-status-badge {{ $med['stock_badge_class'] }}">
                                <i class="bi {{ $stockIcon }}"></i>
                                {{ $med['stock_status_label'] }}
                            </span>
                        </td>
                        <td class="text-center">
                            @php
                                $expiryIcon = match($med['expiry_status_key']) {
                                    'unexpired'     => 'bi-check-circle-fill',
                                    'expiring_soon' => 'bi-exclamation-triangle-fill',
                                    default         => 'bi-x-circle-fill',
                                };
                            @endphp
                            <span class="badge med-status-badge {{ $med['expiry_badge_class'] }}">
                                <i class="bi {{ $expiryIcon }}"></i>
                                {{ $med['expiry_status_label'] }}
                            </span>
                        </td>
                        <td class="text-center pe-3">
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button"
                                        class="btn btn-outline-success"
                                        title="Quick Restock (+ Stock)"
                                        onclick="openMedRestock('{{ addslashes($med['dto']?->code ?? '') }}', '{{ addslashes($med['medication_name']) }}', '{{ addslashes($med['lot_number'] ?? '') }}', '{{ $med['expiry_date'] ?? '' }}')">
                                    <i class="bi bi-plus-lg"></i> Restock
                                </button>
                                <button type="button"
                                        class="btn btn-outline-secondary"
                                        title="Adjust Stock"
                                        onclick="openMedAdjust('{{ addslashes($med['dto']?->code ?? '') }}', '{{ addslashes($med['medication_name']) }}', '{{ addslashes($med['lot_number'] ?? '') }}', '{{ $med['expiry_date'] ?? '' }}')">
                                    <i class="bi bi-sliders"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-box-seam fs-2 d-block mb-2 text-muted"></i>
                            <h6 class="fw-bold mb-1">No medicine availability data</h6>
                            <p class="small text-muted mb-0">
                                @if(request()->hasAny(['search', 'stock', 'expiry']))
                                    No stock records match your selected search or filter criteria.
                                @else
                                    No stock information is currently available.
                                @endif
                            </p>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

</div>

{{-- ── Restock Modal ── --}}
<div class="modal fade" id="medQuickRestockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('pharmacy.inventory.adjust') }}" class="modal-content border-0 shadow">
            @csrf
            <input type="hidden" name="adjustment_type" value="Restock / Delivery">
            <input type="hidden" name="medicine_code" id="med_restock_code">

            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-plus-circle me-1"></i> Quick Medicine Restock
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Medicine Name <span class="text-danger">*</span></label>
                    <input type="text" name="medication_name" id="med_restock_name" class="form-control" required placeholder="Enter medication name...">
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Quantity to Add (+Units) <span class="text-danger">*</span></label>
                        <input type="number" name="quantity_delta" class="form-control" min="1" required value="50">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Batch / Lot Number</label>
                        <input type="text" name="lot_number" id="med_restock_lot" class="form-control" placeholder="e.g. LOT-2026-001">
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Expiration Date</label>
                        <input type="date" name="expiry_date" id="med_restock_expiry" class="form-control" value="{{ date('Y-m-d', strtotime('+18 months')) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Notes / PO Reference</label>
                        <input type="text" name="reason" class="form-control" placeholder="Restock replenishment">
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success btn-sm px-3 fw-bold">
                    <i class="bi bi-check-lg me-1"></i> Add Stock
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── Adjust Modal ── --}}
<div class="modal fade" id="medStockAdjustModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('pharmacy.inventory.adjust') }}" class="modal-content border-0 shadow">
            @csrf
            <input type="hidden" name="medicine_code" id="med_adjust_code">

            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-sliders me-1"></i> Stock Adjustment
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Medicine Name <span class="text-danger">*</span></label>
                    <input type="text" name="medication_name" id="med_adjust_name" class="form-control" readonly>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Adjustment Type <span class="text-danger">*</span></label>
                        <select name="adjustment_type" class="form-select" required>
                            <option value="Physical Count Variance">Physical Count Variance</option>
                            <option value="Quarantine / Damaged">Quarantine / Damaged</option>
                            <option value="Expired Batch Quarantine">Expired Batch Quarantine</option>
                            <option value="Cycle Count Correction">Cycle Count Correction</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Quantity Delta (+ or -) <span class="text-danger">*</span></label>
                        <input type="number" name="quantity_delta" class="form-control" required placeholder="e.g. -5 or +10">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Reason <span class="text-danger">*</span></label>
                    <textarea name="reason" rows="2" class="form-control" required placeholder="Audit note..."></textarea>
                </div>
            </div>

            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold">
                    <i class="bi bi-save me-1"></i> Apply Adjustment
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openMedRestock(code, name, lot, expiry) {
    document.getElementById('med_restock_code').value = code || '';
    document.getElementById('med_restock_name').value = name || '';
    document.getElementById('med_restock_lot').value = lot || '';
    if (expiry) {
        document.getElementById('med_restock_expiry').value = expiry;
    }
    const modalEl = document.getElementById('medQuickRestockModal');
    if (modalEl) {
        new bootstrap.Modal(modalEl).show();
    }
}

function openMedAdjust(code, name, lot, expiry) {
    document.getElementById('med_adjust_code').value = code || '';
    document.getElementById('med_adjust_name').value = name || '';
    const modalEl = document.getElementById('medStockAdjustModal');
    if (modalEl) {
        new bootstrap.Modal(modalEl).show();
    }
}
</script>
@endsection
