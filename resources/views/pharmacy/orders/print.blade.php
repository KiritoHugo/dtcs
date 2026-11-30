@extends('layouts.app')
@section('title', 'Print Order Request — ' . $order->order_reference)
@section('page-title', 'Print Subsystem Order Request')

@section('content')
<style>
    @media print {
        .print-hide, #sidebar, header.topbar, nav, .btn { display: none !important; }
        body, .main-content { background: #ffffff !important; padding: 0 !important; margin: 0 !important; }
        .print-sheet { box-shadow: none !important; border: 1px solid #000 !important; max-width: 100% !important; }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 print-hide">
    <a href="{{ route('pharmacy.orders.show', $order) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Order Details
    </a>
    <div class="d-flex gap-2">
        <a href="{{ route('pharmacy.orders.pdf', ['order' => $order, 'download' => 1]) }}" class="btn btn-sm btn-outline-danger fw-semibold">
            <i class="bi bi-file-earmark-pdf me-1"></i> Download Official PDF
        </a>
        <button type="button" onclick="window.print()" class="btn btn-sm btn-primary fw-semibold">
            <i class="bi bi-printer me-1"></i> Print Document
        </button>
    </div>
</div>

<div class="card border shadow-sm mx-auto print-sheet" style="max-width: 820px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
            <div>
                <h5 class="fw-bold mb-1">DTCS HOSPITAL INFORMATION MANAGEMENT SYSTEM</h5>
                <div class="small text-secondary fw-semibold">PHARMACY MANAGEMENT SYSTEM (PMS) &bull; SUBSYSTEM ORDER REQUEST</div>
            </div>
            <div class="text-end">
                <div class="font-monospace fw-bold fs-6">{{ $order->order_reference }}</div>
                <div class="small text-muted">Date: {{ $order->request_date?->format('M d, Y h:i A') }}</div>
                <span class="badge bg-light text-dark border mt-1">{{ $order->status }}</span>
            </div>
        </div>

        <div class="row g-3 mb-3 small">
            <div class="col-6">
                <div><strong>Requesting Department:</strong> {{ $order->requesting_department }}</div>
                <div><strong>Destination Subsystem:</strong> {{ $order->destination_subsystem }}</div>
                <div><strong>Requested By:</strong> {{ $order->requestedByUser?->name ?? 'Pharmacist' }}</div>
            </div>
            <div class="col-6 text-end">
                <div><strong>Order Reference:</strong> <span class="font-monospace">{{ $order->order_reference }}</span></div>
                <div><strong>Request Date:</strong> {{ $order->request_date?->format('Y-m-d H:i:s') }}</div>
                <div><strong>Status:</strong> {{ $order->status }}</div>
            </div>
        </div>

        <div class="mb-3 p-2 bg-light border rounded small">
            <strong>Reason for Request:</strong> {{ $order->reason }}
        </div>

        <table class="table table-bordered table-sm align-middle small mb-4">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Code</th>
                    <th>Product Name</th>
                    <th class="text-center">Quantity Requested</th>
                    <th>Unit</th>
                    <th>Specifications</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="font-monospace">{{ $item->medicine_code }}</td>
                        <td class="fw-semibold">{{ $item->product_name }}</td>
                        <td class="text-center fw-bold">{{ $item->quantity_requested }}</td>
                        <td>{{ $item->unit }}</td>
                        <td>{{ $item->specifications ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="row g-4 mt-4 pt-3 border-top small">
            <div class="col-4 text-center">
                <div class="border-bottom pb-4 mb-1">{{ $order->requestedByUser?->name ?? 'Authorized Pharmacist' }}</div>
                <div class="text-muted">Requested By (Pharmacy PMS)</div>
            </div>
            <div class="col-4 text-center">
                <div class="border-bottom pb-4 mb-1">{{ $order->approved_by_name ?? '________________________' }}</div>
                <div class="text-muted">Reviewed / Approved By</div>
            </div>
            <div class="col-4 text-center">
                <div class="border-bottom pb-4 mb-1">{{ $order->fulfilled_by_name ?? '________________________' }}</div>
                <div class="text-muted">Received / Fulfilled By Subsystem</div>
            </div>
        </div>
    </div>
</div>
@endsection

