@extends('layouts.app')
@section('title', 'Inpatient Billing Forwarding — Pharmacy PMS')
@section('page-title', 'Inpatient Billing Forwarding Records')

@section('content')
@include('pharmacy.sales._subnav')

{{-- KPI Cards --}}
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold text-uppercase">Total Forwarding Records</div>
                <div class="fs-4 fw-bold text-primary mt-1">{{ number_format($stats['total_records']) }}</div>
                <div class="small text-muted">Active inpatient pharmacy charges</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold text-uppercase">Total Charge Amount</div>
                <div class="fs-4 fw-bold text-dark font-monospace mt-1">₱{{ number_format($stats['total_amount'], 2) }}</div>
                <div class="small text-muted">No payment collected in PMS</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold text-uppercase">Pending / Forwarded</div>
                <div class="fs-4 fw-bold mt-1">
                    <span class="text-warning-emphasis">{{ number_format($stats['pending_count']) }}</span>
                    <span class="text-muted mx-1">/</span>
                    <span class="text-success">{{ number_format($stats['forwarded_count']) }}</span>
                </div>
                <div class="small text-muted">Pending vs Successfully Forwarded</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold text-uppercase">Failed / Retry Required</div>
                <div class="fs-4 fw-bold text-danger mt-1">{{ number_format($stats['failed_count']) }}</div>
                <div class="small text-muted">Idempotent retry available</div>
            </div>
        </div>
    </div>
</div>

{{-- Forwarding Records Table (with Integrated Filter Bar) --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-send-check me-2 text-primary"></i>Inpatient Billing Forwarding Queue</h6>
        <span class="badge bg-light text-dark border">{{ $forwardings->total() }} Record(s)</span>
    </div>
    <div class="card-body p-3 border-bottom">
        <form method="GET" action="{{ route('pharmacy.billing.index') }}">
            <label class="form-label small fw-semibold mb-1" for="billingSearchInput">Search Forwarding / Transaction / Patient</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text"
                       id="billingSearchInput"
                       name="search"
                       class="form-control border-start-0 ps-0"
                       placeholder="FWD-..., POS-..., Patient MRN, Admission No..."
                       value="{{ request('search') }}">
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Forwarding No.</th>
                        <th>Pharmacy Txn Ref</th>
                        <th>Patient Reference</th>
                        <th>Admission Ref</th>
                        <th>Transaction Date</th>
                        <th class="text-end">Total Charge</th>
                        <th class="text-center">Forwarding Status</th>
                        <th>External Billing Ref</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($forwardings as $fwd)
                        @php
                            $stBadge = match($fwd->status) {
                                'Successfully Forwarded' => 'bg-success-subtle text-success border-success-subtle',
                                'Pending'                => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                'Failed', 'Retry Required' => 'bg-danger-subtle text-danger border-danger-subtle',
                                default                  => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                            };
                        @endphp
                        <tr>
                            <td class="ps-3 font-monospace fw-bold text-primary">
                                <a href="{{ route('pharmacy.billing.show', $fwd) }}" class="text-decoration-none">
                                    {{ $fwd->forwarding_no }}
                                </a>
                            </td>
                            <td class="font-monospace fw-semibold">
                                @if($fwd->transaction)
                                    <a href="{{ route('pharmacy.sales.show', $fwd->transaction) }}" class="text-decoration-none">
                                        {{ $fwd->transaction_reference }}
                                    </a>
                                @else
                                    {{ $fwd->transaction_reference }}
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold">{{ $fwd->patient?->full_name ?? $fwd->patient_reference }}</div>
                                <div class="text-muted font-monospace" style="font-size:0.7rem;">{{ $fwd->patient_reference }}</div>
                            </td>
                            <td class="font-monospace">{{ $fwd->admission_reference ?? 'N/A' }}</td>
                            <td class="font-monospace">{{ $fwd->transaction_date?->format('M d, Y h:i A') }}</td>
                            <td class="text-end font-monospace fw-bold text-dark">₱{{ number_format((float) $fwd->total_charge, 2) }}</td>
                            <td class="text-center">
                                <span class="badge border {{ $stBadge }}">{{ $fwd->status }}</span>
                            </td>
                            <td class="font-monospace">
                                {{ $fwd->external_billing_reference ?? 'Pending Contract' }}
                            </td>
                            <td class="text-end pe-3">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('pharmacy.billing.show', $fwd) }}" class="btn btn-sm btn-outline-primary py-0 px-2">
                                        Details
                                    </a>
                                    @if($fwd->canRetry())
                                        <form method="POST" action="{{ route('pharmacy.billing.retry', $fwd) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning text-dark py-0 px-2" title="Retry Forwarding (Idempotent)">
                                                <i class="bi bi-arrow-repeat"></i> Retry
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-send-check fs-2 d-block mb-2 opacity-50"></i>
                                No inpatient billing forwarding records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($forwardings->hasPages())
        <div class="card-footer bg-white py-2">
            {{ $forwardings->links() }}
        </div>
    @endif
</div>
@endsection

