@extends('layouts.app')

@section('title', 'Stock Movement History — Pharmacy Stock Management')
@section('page-title', 'Stock Movement History')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.inventory.items') }}" class="text-decoration-none">Stock Monitoring</a></li>
    <li class="breadcrumb-item active">Stock Movement History</li>
@endsection

@section('content')
<div class="container-fluid px-0">

    <div class="card border-0 shadow-sm mb-4 bg-dark text-white rounded-3">
        <div class="card-body p-4 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-info bg-opacity-25 text-info p-3 rounded-3 fs-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                    <i class="bi bi-arrow-left-right"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h4 class="fw-bold mb-0 text-white">Stock Movement History</h4>
                        <span class="badge bg-secondary text-white text-uppercase px-2 py-1 small">Read-Only Audit Ledger</span>
                    </div>
                    <p class="text-white-50 small mb-0 mt-1">
                        Complete traceable ledger of Pharmacy inventory receipts, POS &amp; clinical dispensing deductions, returns, count corrections, and approved stock adjustments.
                    </p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('pharmacy.inventory.items') }}" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-boxes me-1"></i> Stock Monitoring
                </a>
                <button type="button" class="btn btn-sm btn-light" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Print Ledger
                </button>
            </div>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">Total Movements</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($stats['total']) }}</div>
                    <div class="small text-muted">Immutable audit records</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">Delivery Receipts</div>
                    <div class="fs-4 fw-bold text-success mt-1">{{ number_format($stats['receiving']) }}</div>
                    <div class="small text-muted">Confirmed supply receipts</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">POS / Clinical Dispensing</div>
                    <div class="fs-4 fw-bold text-primary mt-1">{{ number_format($stats['dispensing']) }}</div>
                    <div class="small text-muted">FEFO stock deductions</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">Adjustments &amp; Returns</div>
                    <div class="fs-4 fw-bold text-warning-emphasis mt-1">{{ number_format($stats['adjustments']) }}</div>
                    <div class="small text-muted">Corrections &amp; approved adjustments</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('pharmacy.inventory.movements') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Search Movement / Ref / Lot</label>
                    <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}"
                           placeholder="MOV-..., RCV-..., POS-..., medicine...">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Movement Type</label>
                    <select name="movement_type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        @foreach($movementTypes as $mt)
                            <option value="{{ $mt }}" {{ request('movement_type') === $mt ? 'selected' : '' }}>{{ $mt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Product</label>
                    <select name="product_id" class="form-select form-select-sm">
                        <option value="">All Products</option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}" {{ (string) request('product_id') === (string) $prod->id ? 'selected' : '' }}>
                                [{{ $prod->sku }}] {{ $prod->medication_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Date From</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <div class="flex-grow-1">
                        <label class="form-label small fw-semibold mb-1">Date To</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                    </div>
                    <button type="submit" class="btn btn-sm btn-dark px-3"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('pharmacy.inventory.movements') }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    {{-- Read-Only Ledger Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
            <div>
                <h6 class="fw-bold mb-0"><i class="bi bi-journal-text me-2 text-primary"></i>Traceable Stock Movement Ledger</h6>
                <p class="text-muted small mb-0">Showing {{ $movements->firstItem() ?? 0 }}–{{ $movements->lastItem() ?? 0 }} of {{ $movements->total() }} recorded movement(s)</p>
            </div>
            <span class="badge bg-light text-secondary border"><i class="bi bi-lock-fill me-1"></i>Read-Only</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th class="ps-3">Movement No.</th>
                            <th>Date &amp; Time</th>
                            <th>Product</th>
                            <th>Movement Type</th>
                            <th>Batch / Lot</th>
                            <th class="text-center">Before</th>
                            <th class="text-center">Qty Change</th>
                            <th class="text-center">After</th>
                            <th>Reference</th>
                            <th>Performed By</th>
                            <th class="pe-3">Reason / Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($movements as $mv)
                            @php
                                $qty = (int) $mv->quantity;
                                $typeBadge = match($mv->movement_type) {
                                    'Receiving'           => 'bg-success-subtle text-success border-success-subtle',
                                    'POS Dispensing',
                                    'Clinical Dispensing' => 'bg-primary-subtle text-primary border-primary-subtle',
                                    'Stock Return'        => 'bg-info-subtle text-info-emphasis border-info-subtle',
                                    default               => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                };
                            @endphp
                            <tr>
                                <td class="ps-3 font-monospace fw-bold text-secondary">{{ $mv->movement_no }}</td>
                                <td class="text-nowrap text-muted">{{ $mv->movement_date?->format('M d, Y h:i A') ?? $mv->created_at?->format('M d, Y h:i A') }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $mv->medication_name }}</div>
                                    <span class="font-monospace text-muted">{{ $mv->medicine_code }}</span>
                                </td>
                                <td><span class="badge border {{ $typeBadge }}">{{ $mv->movement_type }}</span></td>
                                <td class="font-monospace text-muted">{{ $mv->lot_number ?: 'N/A' }}</td>
                                <td class="text-center font-monospace text-muted">{{ number_format($mv->previous_quantity) }}</td>
                                <td class="text-center font-monospace fw-bold {{ $qty > 0 ? 'text-success' : ($qty < 0 ? 'text-danger' : 'text-muted') }}">
                                    {{ $qty > 0 ? "+{$qty}" : $qty }}
                                </td>
                                <td class="text-center font-monospace fw-bold text-dark">{{ number_format($mv->new_quantity) }}</td>
                                <td class="font-monospace fw-semibold text-primary">{{ $mv->reference_no ?: '—' }}</td>
                                <td>{{ $mv->performedByUser?->name ?? 'System' }}</td>
                                <td class="pe-3 text-muted" style="max-width: 240px;">{{ $mv->reason ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                    No stock movement records found matching your filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($movements->hasPages())
            <div class="card-footer bg-white py-2">
                {{ $movements->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
