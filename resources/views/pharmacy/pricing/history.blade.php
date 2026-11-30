@extends('layouts.app')
@section('title', 'Product Price Adjustment History — Pharmacy PMS')
@section('page-title', 'Product Price Adjustment History')

@section('content')
@include('pharmacy.inventory._subnav')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
            <i class="bi bi-shield-lock-fill me-1"></i> Immutable Price History Ledger
        </span>
        <span class="text-muted small ms-2">
            Previous price history entries are never overwritten or deleted. Historical POS transactions retain their original selling price snapshot.
        </span>
    </div>
    <a href="{{ route('pharmacy.pricing.index') }}" class="btn btn-sm btn-primary fw-semibold">
        <i class="bi bi-tags me-1"></i> Adjust Product Price
    </a>
</div>

{{-- Filter Bar --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('pharmacy.pricing.history') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Search Keyword</label>
                <input type="text" name="search" class="form-control form-control-sm"
                       placeholder="Product name, SKU, ref, reason..." value="{{ request('search') }}">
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
                <label class="form-label small fw-semibold mb-1">Adjustment Type</label>
                <select name="adjustment_type" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    @foreach($adjustmentTypes as $type)
                        <option value="{{ $type }}" {{ request('adjustment_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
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
                <a href="{{ route('pharmacy.pricing.history') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

{{-- Price History Table --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Price Adjustment History Records</h6>
        <span class="badge bg-light text-dark border">{{ $histories->total() }} Record(s)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Ref No.</th>
                        <th>Product ID</th>
                        <th>Product Name Snapshot</th>
                        <th class="text-end">Previous Price</th>
                        <th class="text-end">New Price</th>
                        <th>Adjustment Type</th>
                        <th>Adjustment Reason</th>
                        <th>Adjusted By</th>
                        <th class="pe-3">Adjustment Date &amp; Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($histories as $item)
                        @php
                            $adjType = $item->resolved_adjustment_type;
                            $typeBadge = match($adjType) {
                                'Price Increase'   => 'bg-danger-subtle text-danger border-danger-subtle',
                                'Price Decrease'   => 'bg-success-subtle text-success border-success-subtle',
                                'Price Correction' => 'bg-info-subtle text-info-emphasis border-info-subtle',
                                default            => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                            };
                        @endphp
                        <tr>
                            <td class="ps-3 font-monospace fw-bold text-primary">{{ $item->change_ref_no }}</td>
                            <td class="font-monospace fw-semibold">
                                #{{ $item->pharmacy_product_id }}
                                <div class="text-muted" style="font-size:0.7rem;">{{ $item->sku }}</div>
                            </td>
                            <td class="fw-bold">{{ $item->product_name }}</td>
                            <td class="text-end font-monospace text-muted">₱{{ number_format((float) $item->previous_selling_price, 2) }}</td>
                            <td class="text-end font-monospace fw-bold text-dark">₱{{ number_format((float) $item->new_selling_price, 2) }}</td>
                            <td>
                                <span class="badge border {{ $typeBadge }}">{{ $adjType }}</span>
                            </td>
                            <td style="max-width: 260px;">{{ $item->change_reason }}</td>
                            <td class="fw-semibold">{{ $item->resolved_adjusted_by_name }}</td>
                            <td class="pe-3 font-monospace">{{ $item->resolved_adjusted_at?->format('M d, Y h:i:s A') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-clock-history fs-2 d-block mb-2 opacity-50"></i>
                                No price adjustment history records found matching your criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($histories->hasPages())
        <div class="card-footer bg-white py-2">
            {{ $histories->links() }}
        </div>
    @endif
</div>
@endsection

