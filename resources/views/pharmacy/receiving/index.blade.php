@extends('layouts.app')

@section('title', 'Receive Deliveries — Pharmacy Supply Requests')
@section('page-title', 'Receive Deliveries')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.orders.index') }}" class="text-decoration-none">Supply Requests</a></li>
    <li class="breadcrumb-item active">Receive Deliveries</li>
@endsection

@section('content')
<div class="container-fluid px-0">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-xs mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-xs mb-3" role="alert">
            <i class="bi bi-exclamation-octagon-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4 bg-dark text-white rounded-3">
        <div class="card-body p-4 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-success bg-opacity-25 text-success p-3 rounded-3 fs-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                    <i class="bi bi-box-arrow-in-down"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-0 text-white">Receive Supply Deliveries</h4>
                    <p class="text-white-50 small mb-0 mt-1">
                        Verify incoming deliveries from hospital supplying departments. Only <strong>accepted, non-expired</strong> quantities increase Pharmacy inventory upon confirmation.
                    </p>
                </div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('pharmacy.supply-requests.receiving.create') }}" class="btn btn-sm btn-success fw-bold">
                    <i class="bi bi-plus-circle me-1"></i> Record New Delivery
                </a>
                <a href="{{ route('pharmacy.orders.index') }}" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-list-check me-1"></i> Request Tracking
                </a>
            </div>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">Approved Awaiting Receipt</div>
                    <div class="fs-4 fw-bold text-primary mt-1">{{ number_format($stats['awaiting_receipt']) }}</div>
                    <div class="small text-muted">Ready for delivery inspection</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">Receiving In Progress</div>
                    <div class="fs-4 fw-bold text-info-emphasis mt-1">{{ number_format($stats['in_progress']) }}</div>
                    <div class="small text-muted">Pending confirmation</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">Fully Received</div>
                    <div class="fs-4 fw-bold text-success mt-1">{{ number_format($stats['fully_received']) }}</div>
                    <div class="small text-muted">Posted to inventory batches</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">With Discrepancy</div>
                    <div class="fs-4 fw-bold text-warning-emphasis mt-1">{{ number_format($stats['discrepancies']) }}</div>
                    <div class="small text-muted">Partial rejections / variances</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Approved Supply Requests Ready for Receiving --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
            <h6 class="fw-bold mb-0"><i class="bi bi-truck me-2 text-primary"></i>Approved Supply Requests Ready for Receiving</h6>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $readyRequests->count() }} Request(s)</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th class="ps-3">Request No.</th>
                            <th>Supplying Department</th>
                            <th class="text-center">Progress (Fulfilled / Requested)</th>
                            <th>Status</th>
                            <th>Approved Date</th>
                            <th class="text-end pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($readyRequests as $req)
                            @php
                                $reqTotal = $req->items->sum('quantity_requested');
                                $fulTotal = $req->items->sum('quantity_fulfilled');
                            @endphp
                            <tr>
                                <td class="ps-3 font-monospace fw-bold text-primary">
                                    <a href="{{ route('pharmacy.orders.show', $req) }}" class="text-decoration-none">{{ $req->order_reference }}</a>
                                </td>
                                <td class="fw-semibold">{{ $req->destination_subsystem }}</td>
                                <td class="text-center font-monospace fw-bold">
                                    <span class="text-success">{{ number_format($fulTotal) }}</span> / {{ number_format($reqTotal) }} units
                                </td>
                                <td>
                                    <span class="badge border {{ $req->status === 'Approved' ? 'bg-success-subtle text-success border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border-warning-subtle' }}">
                                        {{ $req->status }}
                                    </span>
                                </td>
                                <td class="text-muted">{{ $req->approved_at?->format('M d, Y') ?? $req->request_date?->format('M d, Y') }}</td>
                                <td class="text-end pe-3">
                                    <a href="{{ route('pharmacy.supply-requests.receiving.create', ['supply_request_id' => $req->id]) }}"
                                       class="btn btn-sm btn-success fw-semibold py-0 px-2">
                                        <i class="bi bi-box-arrow-in-down me-1"></i> Receive Delivery
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    No Approved or Partially Fulfilled Supply Requests currently awaiting delivery.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Receiving History Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
            <h6 class="fw-bold mb-0"><i class="bi bi-clipboard-check me-2 text-success"></i>Delivery Receiving Records</h6>
            <form method="GET" action="{{ route('pharmacy.supply-requests.receiving.index') }}" class="d-flex gap-2">
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search RCV-..., DR ref...">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-dark"><i class="bi bi-search"></i></button>
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th class="ps-3">Receiving No.</th>
                            <th>Supply Request</th>
                            <th>Delivery Ref</th>
                            <th>Supplying Department</th>
                            <th class="text-center">Delivered / Accepted / Rejected</th>
                            <th>Received Date</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-3">Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($receivings as $rcv)
                            @php
                                $stClass = match($rcv->status) {
                                    'Fully Received'             => 'bg-success text-white border-success',
                                    'Partially Received'         => 'bg-info-subtle text-info-emphasis border-info-subtle',
                                    'Completed with Discrepancy' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                    default                      => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                                };
                            @endphp
                            <tr>
                                <td class="ps-3 font-monospace fw-bold text-primary">
                                    <a href="{{ route('pharmacy.supply-requests.receiving.show', $rcv) }}" class="text-decoration-none">{{ $rcv->receiving_no }}</a>
                                </td>
                                <td class="font-monospace">{{ $rcv->orderRequest?->order_reference ?? '—' }}</td>
                                <td class="font-monospace">{{ $rcv->delivery_reference }}</td>
                                <td>{{ $rcv->supplying_department }}</td>
                                <td class="text-center font-monospace">
                                    <span>{{ $rcv->items->sum('delivered_quantity') }}</span> /
                                    <span class="text-success fw-bold">{{ $rcv->items->sum('accepted_quantity') }}</span> /
                                    <span class="text-danger fw-bold">{{ $rcv->items->sum('rejected_quantity') }}</span>
                                </td>
                                <td>{{ $rcv->received_date?->format('M d, Y') }}</td>
                                <td class="text-center"><span class="badge border {{ $stClass }}">{{ $rcv->status }}</span></td>
                                <td class="text-end pe-3">
                                    <a href="{{ route('pharmacy.supply-requests.receiving.show', $rcv) }}" class="btn btn-sm btn-outline-primary py-0 px-2">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">No delivery receiving records logged yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($receivings->hasPages())
            <div class="card-footer bg-white py-2">{{ $receivings->links() }}</div>
        @endif
    </div>

</div>
@endsection
