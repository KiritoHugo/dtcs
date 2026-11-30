@extends('layouts.app')

@section('title', 'Record Supply Delivery — Pharmacy Supply Requests')
@section('page-title', 'Record Supply Delivery')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.supply-requests.receiving.index') }}" class="text-decoration-none">Receive Deliveries</a></li>
    <li class="breadcrumb-item active">Record Delivery</li>
@endsection

@section('content')
<div class="container-fluid px-0">

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-xs mb-3">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Please check delivery verification entries:</div>
            <ul class="mb-0 small ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <a href="{{ route('pharmacy.supply-requests.receiving.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Receive Deliveries
        </a>
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-1">
            <i class="bi bi-shield-exclamation me-1"></i> Expired or damaged items must be entered as Rejected — they will never enter usable stock
        </span>
    </div>

    {{-- Request Selector --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('pharmacy.supply-requests.receiving.create') }}" class="row g-2 align-items-end">
                <div class="col-md-8">
                    <label class="form-label small fw-bold mb-1">Select Approved Supply Request</label>
                    <select name="supply_request_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        @forelse($readyRequests as $req)
                            <option value="{{ $req->id }}" {{ $selectedRequest && $selectedRequest->id === $req->id ? 'selected' : '' }}>
                                [{{ $req->order_reference }}] {{ $req->destination_subsystem }} — {{ $req->status }} ({{ $req->items->count() }} item(s))
                            </option>
                        @empty
                            <option value="">No Approved / Partially Fulfilled Supply Requests available</option>
                        @endforelse
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-sm btn-outline-primary w-100">Load Request Line Items</button>
                </div>
            </form>
        </div>
    </div>

    @if($selectedRequest)
        <form method="POST" action="{{ route('pharmacy.supply-requests.receiving.store') }}">
            @csrf
            <input type="hidden" name="pharmacy_order_request_id" value="{{ $selectedRequest->id }}">
            <input type="hidden" name="idempotency_key" value="RCV-{{ $selectedRequest->id }}-{{ uniqid() }}">

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0"><i class="bi bi-file-earmark-check me-2 text-success"></i>1. Delivery Receipt Information</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Supply Request</label>
                            <input type="text" class="form-control form-control-sm font-monospace bg-light" value="{{ $selectedRequest->order_reference }}" readonly>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Supplying Department</label>
                            <input type="text" class="form-control form-control-sm bg-light" value="{{ $selectedRequest->destination_subsystem }}" readonly>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Delivery Reference / DR No. <span class="text-danger">*</span></label>
                            <input type="text" name="delivery_reference" class="form-control form-control-sm font-monospace" required
                                   value="{{ old('delivery_reference', 'DR-' . date('Ymd') . '-001') }}" placeholder="e.g. DR-2026-0145">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Received Date <span class="text-danger">*</span></label>
                            <input type="date" name="received_date" class="form-control form-control-sm" required
                                   value="{{ old('received_date', date('Y-m-d')) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Delivery Inspection Remarks</label>
                            <input type="text" name="remarks" class="form-control form-control-sm"
                                   value="{{ old('remarks') }}" placeholder="Optional cold-chain check, seal integrity, or delivery notes...">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-box-seam me-2 text-primary"></i>2. Delivered Product Inspection &amp; Batch Verification</h6>
                    <span class="small text-muted">Accepted + Rejected must equal Delivered</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 small">
                            <thead class="table-light text-muted text-uppercase">
                                <tr>
                                    <th class="ps-3">Product</th>
                                    <th class="text-center">Req / Ful / Rem</th>
                                    <th class="text-center" style="width: 90px;">Delivered</th>
                                    <th class="text-center" style="width: 90px;">Accepted</th>
                                    <th class="text-center" style="width: 90px;">Rejected</th>
                                    <th style="width: 140px;">Lot / Batch No.</th>
                                    <th style="width: 140px;">Expiry Date</th>
                                    <th class="pe-3">Rejection Reason (if Rejected &gt; 0)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($selectedRequest->items as $idx => $item)
                                    @php
                                        $rem = max(0, (int) $item->quantity_requested - (int) $item->quantity_fulfilled);
                                    @endphp
                                    <tr>
                                        <td class="ps-3">
                                            <input type="hidden" name="items[{{ $idx }}][order_request_item_id]" value="{{ $item->id }}">
                                            <div class="fw-bold text-dark">{{ $item->product_name }}</div>
                                            <span class="font-monospace text-muted">{{ $item->medicine_code }} &bull; {{ $item->unit }}</span>
                                        </td>
                                        <td class="text-center font-monospace">
                                            {{ $item->quantity_requested }} / <span class="text-success">{{ $item->quantity_fulfilled }}</span> / <strong class="text-primary">{{ $rem }}</strong>
                                        </td>
                                        <td>
                                            <input type="number" min="0" name="items[{{ $idx }}][delivered_quantity]"
                                                   class="form-control form-control-sm text-center font-monospace"
                                                   value="{{ old("items.{$idx}.delivered_quantity", $rem) }}" required>
                                        </td>
                                        <td>
                                            <input type="number" min="0" name="items[{{ $idx }}][accepted_quantity]"
                                                   class="form-control form-control-sm text-center font-monospace text-success fw-bold"
                                                   value="{{ old("items.{$idx}.accepted_quantity", $rem) }}" required>
                                        </td>
                                        <td>
                                            <input type="number" min="0" name="items[{{ $idx }}][rejected_quantity]"
                                                   class="form-control form-control-sm text-center font-monospace text-danger"
                                                   value="{{ old("items.{$idx}.rejected_quantity", 0) }}" required>
                                        </td>
                                        <td>
                                            <input type="text" name="items[{{ $idx }}][lot_number]"
                                                   class="form-control form-control-sm font-monospace"
                                                   value="{{ old("items.{$idx}.lot_number", 'LOT-' . date('Ym') . '-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT)) }}"
                                                   placeholder="LOT-XXXX">
                                        </td>
                                        <td>
                                            <input type="date" name="items[{{ $idx }}][expiry_date]"
                                                   class="form-control form-control-sm"
                                                   value="{{ old("items.{$idx}.expiry_date", date('Y-m-d', strtotime('+18 months'))) }}">
                                        </td>
                                        <td class="pe-3">
                                            <input type="text" name="items[{{ $idx }}][rejection_reason]"
                                                   class="form-control form-control-sm"
                                                   value="{{ old("items.{$idx}.rejection_reason") }}"
                                                   placeholder="Damaged / expired / wrong item">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-light py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="confirm_now" value="1" id="confirmNowCheck">
                        <label class="form-check-label small fw-semibold" for="confirmNowCheck">
                            Confirm receipt immediately &amp; post accepted quantities to Pharmacy inventory
                        </label>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success fw-bold px-4">
                        <i class="bi bi-check2-circle me-1"></i> Save Delivery Record
                    </button>
                </div>
            </div>
        </form>
    @else
        <div class="alert alert-info border-0 shadow-sm">
            <i class="bi bi-info-circle-fill me-2"></i>
            There are currently no <strong>Approved</strong> or <strong>Partially Fulfilled</strong> Supply Requests ready for receiving. Approve a Supply Request in Request Tracking first.
        </div>
    @endif

</div>
@endsection
