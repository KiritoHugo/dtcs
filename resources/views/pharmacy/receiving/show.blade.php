@extends('layouts.app')

@section('title', 'Delivery Receipt — ' . $receiving->receiving_no)
@section('page-title', 'Delivery Receipt: ' . $receiving->receiving_no)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.supply-requests.receiving.index') }}" class="text-decoration-none">Receive Deliveries</a></li>
    <li class="breadcrumb-item active">{{ $receiving->receiving_no }}</li>
@endsection

@section('content')
@php
    $stClass = match($receiving->status) {
        'Fully Received'             => 'bg-success text-white border-success',
        'Partially Received'         => 'bg-info-subtle text-info-emphasis border-info-subtle',
        'Completed with Discrepancy' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
        default                      => 'bg-secondary-subtle text-secondary border-secondary-subtle',
    };
@endphp

<div class="container-fluid px-0">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-xs mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-xs mb-3">
            <ul class="mb-0 small ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('pharmacy.supply-requests.receiving.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h5 class="fw-bold mb-0 font-monospace">{{ $receiving->receiving_no }}</h5>
                        <span class="badge border {{ $stClass }}">{{ $receiving->status }}</span>
                    </div>
                    <div class="small text-muted mt-1">
                        Request:
                        <a href="{{ route('pharmacy.orders.show', $receiving->pharmacy_order_request_id) }}" class="font-monospace fw-bold text-decoration-none">
                            {{ $receiving->orderRequest?->order_reference }}
                        </a>
                        &bull; Delivery Ref: <strong class="font-monospace">{{ $receiving->delivery_reference }}</strong>
                        &bull; From: <strong>{{ $receiving->supplying_department }}</strong>
                        &bull; Received: {{ $receiving->received_date?->format('M d, Y') }}
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                @if(! $receiving->isConfirmed() && auth()->user()?->hasPermission('pms.receiving.confirm'))
                    <form method="POST" action="{{ route('pharmacy.supply-requests.receiving.confirm', $receiving) }}"
                          onsubmit="return confirm('Confirm receipt and post all accepted quantities into Pharmacy inventory batches?');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-success fw-bold">
                            <i class="bi bi-check2-all me-1"></i> Confirm Receipt &amp; Post Stock
                        </button>
                    </form>
                @endif
                <a href="{{ route('pharmacy.inventory.movements', ['search' => $receiving->receiving_no]) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-arrow-left-right me-1"></i> View Stock Movements
                </a>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
            <h6 class="fw-bold mb-0"><i class="bi bi-list-check me-2 text-primary"></i>Received Items Verification Breakdown</h6>
            <span class="small text-muted">
                Received By: <strong>{{ $receiving->receivedByUser?->name ?? 'Pharmacist' }}</strong>
                @if($receiving->confirmedByUser)
                    &bull; Confirmed By: <strong class="text-success">{{ $receiving->confirmedByUser->name }}</strong> ({{ $receiving->confirmed_at?->format('M d, Y h:i A') }})
                @endif
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th class="ps-3">Product</th>
                            <th class="text-center">Requested</th>
                            <th class="text-center">Delivered</th>
                            <th class="text-center">Accepted (+Stock)</th>
                            <th class="text-center">Rejected (Excluded)</th>
                            <th>Lot / Batch</th>
                            <th>Expiry Date</th>
                            <th class="pe-3">Rejection Reason / Batch Link</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($receiving->items as $item)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark">{{ $item->medication_name }}</div>
                                    <span class="font-monospace text-muted">{{ $item->medicine_code }} &bull; {{ $item->unit }}</span>
                                </td>
                                <td class="text-center font-monospace">{{ number_format($item->requested_quantity) }}</td>
                                <td class="text-center font-monospace fw-semibold">{{ number_format($item->delivered_quantity) }}</td>
                                <td class="text-center font-monospace fw-bold text-success">{{ number_format($item->accepted_quantity) }}</td>
                                <td class="text-center font-monospace fw-bold {{ $item->rejected_quantity > 0 ? 'text-danger' : 'text-muted' }}">
                                    {{ number_format($item->rejected_quantity) }}
                                </td>
                                <td class="font-monospace">{{ $item->lot_number ?: '—' }}</td>
                                <td class="font-monospace">{{ $item->expiry_date?->format('Y-m-d') ?? '—' }}</td>
                                <td class="pe-3">
                                    @if($item->rejection_reason)
                                        <div class="text-danger small fw-semibold"><i class="bi bi-x-circle me-1"></i>{{ $item->rejection_reason }}</div>
                                    @endif
                                    @if($item->inventoryBatch)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace">
                                            Batch #{{ $item->inventoryBatch->id }} (On-hand: {{ $item->inventoryBatch->quantity_on_hand }})
                                        </span>
                                    @elseif($item->accepted_quantity > 0 && ! $receiving->isConfirmed())
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Pending Confirmation</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
