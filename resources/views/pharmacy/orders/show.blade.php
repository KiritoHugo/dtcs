@extends('layouts.app')
@section('title', 'Order Request Details — ' . $order->order_reference)
@section('page-title', 'Order Request Details: ' . $order->order_reference)

@section('content')
@include('pharmacy.inventory._subnav')

@php
    $displayStatus = match($order->status) {
        'Draft'                           => 'Draft',
        'Submitted', 'Under Review'       => 'Submitted',
        'Received by Subsystem'           => 'Order Received',
        'Approved', 'Partially Fulfilled' => 'To Receive',
        'Fulfilled'                       => 'Fulfilled',
        'Rejected', 'Cancelled'           => 'Cancelled',
        default                           => $order->status,
    };

    $stBadge = match($displayStatus) {
        'Draft'          => 'bg-secondary-subtle text-secondary border-secondary-subtle',
        'Submitted'      => 'bg-primary-subtle text-primary border-primary-subtle',
        'Order Received' => 'bg-info-subtle text-info-emphasis border-info-subtle',
        'To Receive'     => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
        'Fulfilled'      => 'bg-success text-white border-success',
        'Cancelled'      => 'bg-danger-subtle text-danger border-danger-subtle',
        default          => 'bg-light text-dark border',
    };

    $isCancelled = $displayStatus === 'Cancelled';
@endphp

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3 d-flex align-items-center rounded-3" role="alert">
        <i class="bi bi-check-circle-fill me-2 fs-5"></i>
        <div>{{ session('success') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3 d-flex align-items-center rounded-3" role="alert">
        <i class="bi bi-exclamation-octagon-fill me-2 fs-5"></i>
        <div>{{ session('error') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3 rounded-3" role="alert">
        <ul class="mb-0 small ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('pharmacy.orders.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Order Requests
            </a>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h5 class="fw-bold mb-0 font-monospace">{{ $order->order_reference }}</h5>
                    <span class="badge border {{ $stBadge }}">{{ $displayStatus }}</span>
                </div>
                <div class="text-muted small mt-1">
                    Requested {{ $order->request_date?->format('M d, Y h:i A') }}
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if($order->status === 'Draft' && ($canSubmit ?? false))
                <form method="POST" action="{{ route('pharmacy.orders.submit', $order) }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success fw-bold">
                        <i class="bi bi-send-check me-1"></i> Submit Supply Request
                    </button>
                </form>
            @endif
            @if($order->isReadyForReceiving())
                <a href="{{ route('pharmacy.orders.index', ['supply_request_id' => $order->id]) }}#receive-delivery-form" class="btn btn-sm btn-success fw-bold">
                    <i class="bi bi-box-arrow-in-down me-1"></i> Receive Delivery
                </a>
            @endif
            <a href="{{ route('pharmacy.orders.print', $order) }}" target="_blank" class="btn btn-sm btn-outline-secondary fw-semibold">
                <i class="bi bi-printer me-1"></i> Print Preview
            </a>
            <a href="{{ route('pharmacy.orders.pdf', $order) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                <i class="bi bi-file-earmark-pdf me-1"></i> View Official PDF
            </a>
            <a href="{{ route('pharmacy.orders.pdf', ['order' => $order, 'download' => 1]) }}" class="btn btn-sm btn-primary fw-semibold">
                <i class="bi bi-download me-1"></i> Download PDF Copy
            </a>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-info-circle me-2 text-primary"></i>1. Order Request &amp; Integration Details</h6>
            </div>
            <div class="card-body small">
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Order Reference Number</span>
                    <span class="font-monospace fw-bold">{{ $order->order_reference }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Priority</span>
                    <span class="fw-semibold">{{ $order->priority ?? 'Normal' }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Request Date &amp; Time</span>
                    <span class="font-monospace">{{ $order->request_date?->format('M d, Y h:i:s A') }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Current Order Status</span>
                    <span class="badge border {{ $stBadge }}">{{ $displayStatus }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Subsystem Integration Status</span>
                    <span class="font-monospace">{{ $order->integration_status ?? 'Pending Subsystem Integration' }}</span>
                </div>
                @if($order->external_order_reference)
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">External Subsystem Ref</span>
                        <span class="font-monospace fw-bold text-success">{{ $order->external_order_reference }}</span>
                    </div>
                @endif
                @if($order->approved_by_name)
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Processed / Approved By (Subsystem)</span>
                        <span class="fw-semibold">
                            {{ $order->approved_by_name }}
                            @if($order->approved_at)
                                <span class="text-muted fw-normal">({{ $order->approved_at->format('M d, Y h:i A') }})</span>
                            @endif
                        </span>
                    </div>
                @endif
                @if($order->approval_notes)
                    <div class="pt-2">
                        <div class="text-muted mb-1">Supplying Subsystem Notes:</div>
                        <div class="p-2 bg-light border rounded">{{ $order->approval_notes }}</div>
                    </div>
                @endif
                @if($order->remarks)
                    <div class="pt-2">
                        <div class="text-muted mb-1">Additional Remarks:</div>
                        <div class="p-2 bg-light border rounded">{{ $order->remarks }}</div>
                    </div>
                @endif
                @if($isCancelled && $order->cancellation_reason)
                    <div class="pt-2">
                        <div class="text-danger fw-semibold mb-1">Cancellation Reason:</div>
                        <div class="p-2 bg-danger-subtle text-danger border border-danger-subtle rounded">{{ $order->cancellation_reason }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Requested Products Table --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-box-seam me-2 text-primary"></i>2. Requested Products &amp; Quantities</h6>
        <span class="badge bg-light text-dark border">{{ $order->items->count() }} Item(s)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">#</th>
                        <th>Medicine Code</th>
                        <th>Product Name</th>
                        <th>Form &amp; Strength</th>
                        <th class="text-center">Stock at Request</th>
                        <th class="text-center">Quantity Requested</th>
                        <th class="text-center">Received / Fulfilled</th>
                        <th>Unit</th>
                        <th class="pe-3">Specifications</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $idx => $item)
                        <tr>
                            <td class="ps-3">{{ $idx + 1 }}</td>
                            <td class="font-monospace fw-semibold">{{ $item->medicine_code ?? 'SUP' }}</td>
                            <td class="fw-bold">{{ $item->product_name }}</td>
                            <td>{{ $item->dosage_form }} {{ $item->strength }}</td>
                            <td class="text-center font-monospace">{{ $item->current_stock }}</td>
                            <td class="text-center font-monospace fw-bold text-primary fs-6">{{ $item->quantity_requested }}</td>
                            <td class="text-center font-monospace fw-bold text-success">{{ $item->quantity_fulfilled }}</td>
                            <td>{{ $item->unit }}</td>
                            <td class="pe-3 text-muted">{{ $item->specifications ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($order->receivings && $order->receivings->isNotEmpty())
<div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-box-arrow-in-down me-2 text-success"></i>3. Related Delivery Receiving Records</h6>
        <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $order->receivings->count() }} Receipt(s)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Receiving No.</th>
                        <th>Delivery Reference</th>
                        <th>Received Date</th>
                        <th class="text-center">Delivered / Accepted / Rejected</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->receivings as $rcv)
                        <tr>
                            <td class="ps-3 font-monospace fw-bold text-primary">{{ $rcv->receiving_no }}</td>
                            <td class="font-monospace">{{ $rcv->delivery_reference }}</td>
                            <td>{{ $rcv->received_date?->format('M d, Y') }}</td>
                            <td class="text-center font-monospace">
                                {{ $rcv->items->sum('delivered_quantity') }} /
                                <span class="text-success fw-bold">{{ $rcv->items->sum('accepted_quantity') }}</span> /
                                <span class="text-danger fw-bold">{{ $rcv->items->sum('rejected_quantity') }}</span>
                            </td>
                            <td class="text-center"><span class="badge bg-light text-dark border">{{ $rcv->status }}</span></td>
                            <td class="text-end pe-3">
                                <a href="{{ route('pharmacy.supply-requests.receiving.show', $rcv) }}" class="btn btn-sm btn-outline-primary py-0 px-2">View Receipt</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
@endsection

