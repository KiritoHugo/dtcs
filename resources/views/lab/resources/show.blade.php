@extends('layouts.app')
@section('title', $resource->name . ' — Lab Resources')
@section('page-title', 'Lab Resource Detail: ' . $resource->resource_code)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.dashboard') }}">LIS</a></li>
    <li class="breadcrumb-item"><a href="{{ route('lab.resources.index') }}">Lab Resource Monitoring</a></li>
    <li class="breadcrumb-item active">{{ $resource->resource_code }}</li>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-box-seam me-2 text-primary"></i>{{ $resource->name }}</span>
                <span class="badge {{ $resource->stock_status_badge_class }}">{{ $resource->stock_status }}</span>
            </div>
            <div class="card-body">
                @if($resource->needsReplenishment())
                    <div class="alert alert-warning small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Replenishment Advisory:</strong> This item is currently <strong>{{ $resource->stock_status }}</strong>.
                        Please submit an authorized supply request through the Hospital Supply Chain &amp; Inventory subsystem using reference code <code class="fw-bold">{{ $resource->supply_reference ?: $resource->resource_code }}</code>.
                    </div>
                @endif

                <dl class="row small mb-0">
                    <dt class="col-4 text-muted">Resource Code</dt>
                    <dd class="col-8 font-monospace fw-semibold">{{ $resource->resource_code }}</dd>

                    <dt class="col-4 text-muted">Resource Category</dt>
                    <dd class="col-8">{{ $resource->category }}</dd>

                    <dt class="col-4 text-muted">Available Quantity</dt>
                    <dd class="col-8 fw-bold font-monospace">{{ rtrim(rtrim(number_format((float) $resource->available_quantity, 2), '0'), '.') }} {{ $resource->unit }}</dd>

                    <dt class="col-4 text-muted">Alert Threshold (Min)</dt>
                    <dd class="col-8 font-monospace">{{ rtrim(rtrim(number_format((float) $resource->reorder_level, 2), '0'), '.') }} {{ $resource->unit }}</dd>

                    <dt class="col-4 text-muted">Lot / Batch Number</dt>
                    <dd class="col-8 font-monospace">{{ $resource->lot_number ?: '—' }}</dd>

                    <dt class="col-4 text-muted">Expiration Date</dt>
                    <dd class="col-8">{{ $resource->expiration_date?->format('F d, Y') ?? 'Not applicable' }}</dd>

                    <dt class="col-4 text-muted">Storage Location</dt>
                    <dd class="col-8">{{ $resource->storage_location ?: '—' }}</dd>

                    <dt class="col-4 text-muted">Supply Chain Ref.</dt>
                    <dd class="col-8 font-monospace">{{ $resource->supply_reference ?: '—' }}</dd>

                    <dt class="col-4 text-muted">Notes</dt>
                    <dd class="col-8">{{ $resource->notes ?: '—' }}</dd>
                </dl>
            </div>
            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <a href="{{ route('lab.resources.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Back to Resource Monitoring
                </a>
                <span class="small text-muted"><i class="bi bi-eye me-1"></i>Read-only LIS monitoring view</span>
            </div>
        </div>
    </div>
</div>
@endsection
