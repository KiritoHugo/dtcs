@extends('layouts.app')
@section('title', 'Billing Forwarding Details — ' . $forwarding->forwarding_no)
@section('page-title', 'Billing Forwarding Details: ' . $forwarding->forwarding_no)

@section('content')
@include('pharmacy.sales._subnav')

@php
    $stBadge = match($forwarding->status) {
        'Successfully Forwarded' => 'bg-success-subtle text-success border-success-subtle',
        'Pending'                => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
        'Failed', 'Retry Required' => 'bg-danger-subtle text-danger border-danger-subtle',
        default                  => 'bg-secondary-subtle text-secondary border-secondary-subtle',
    };
@endphp

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('pharmacy.billing.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Forwarding Queue
            </a>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h5 class="fw-bold mb-0 font-monospace">{{ $forwarding->forwarding_no }}</h5>
                    <span class="badge border {{ $stBadge }}">{{ $forwarding->status }}</span>
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">INPATIENT CHARGE</span>
                </div>
                <div class="text-muted small mt-1">
                    Pharmacy Txn: <span class="font-monospace fw-semibold">{{ $forwarding->transaction_reference }}</span>
                    &bull; Transacted {{ $forwarding->transaction_date?->format('M d, Y h:i:s A') }}
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if($forwarding->canRetry())
                <form method="POST" action="{{ route('pharmacy.billing.retry', $forwarding) }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-warning fw-semibold">
                        <i class="bi bi-arrow-repeat me-1"></i> Retry Billing Forwarding
                    </button>
                </form>
            @endif
            @if($forwarding->transaction)
                <a href="{{ route('pharmacy.sales.show', $forwarding->transaction) }}" class="btn btn-sm btn-outline-primary fw-semibold">
                    <i class="bi bi-journal-text me-1"></i> View Pharmacy Transaction
                </a>
                <a href="{{ route('pharmacy.pos.receipt', $forwarding->transaction) }}" class="btn btn-sm btn-primary fw-semibold">
                    <i class="bi bi-receipt me-1"></i> View Inpatient Charge Slip
                </a>
            @endif
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-send-check me-2 text-primary"></i>1. Forwarding &amp; Receiving Subsystem Metadata</h6>
            </div>
            <div class="card-body small">
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Forwarding Reference</span>
                    <span class="font-monospace fw-bold">{{ $forwarding->forwarding_no }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Idempotency Key</span>
                    <span class="font-monospace">{{ $forwarding->idempotency_key }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Pharmacy Transaction Ref</span>
                    <span class="font-monospace fw-semibold">{{ $forwarding->transaction_reference }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Receiving Subsystem</span>
                    <span class="fw-semibold">{{ $forwarding->receiving_subsystem }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">External Billing Reference</span>
                    <span class="font-monospace fw-bold text-primary">{{ $forwarding->external_billing_reference ?? 'Not Yet Assigned (Pending Contract)' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Forwarding Status</span>
                    <span class="badge border {{ $stBadge }}">{{ $forwarding->status }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Retry Count / Last Attempt</span>
                    <span class="font-monospace">{{ $forwarding->retry_count }} &bull; {{ $forwarding->last_attempted_at?->format('Y-m-d H:i:s') ?? 'N/A' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5">
                    <span class="text-muted">Forwarded By</span>
                    <span>{{ $forwarding->forwardedByUser?->name ?? 'System / Pharmacist' }}</span>
                </div>
                @if($forwarding->error_message)
                    <div class="alert alert-light border mt-3 mb-0 py-2 px-3 small text-secondary">
                        <strong>Integration Status / Diagnostic Note:</strong> {{ $forwarding->error_message }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-hospital me-2 text-info"></i>2. Patient, Admission &amp; Charge Summary</h6>
            </div>
            <div class="card-body small">
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Patient Name</span>
                    <span class="fw-bold">{{ $forwarding->patient?->full_name ?? $forwarding->transaction?->resolved_patient_name ?? 'Inpatient' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Patient Reference (MRN)</span>
                    <span class="font-monospace fw-semibold">{{ $forwarding->patient_reference }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Admission Reference</span>
                    <span class="font-monospace fw-semibold">{{ $forwarding->admission_reference ?? 'N/A' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Transaction Date</span>
                    <span class="font-monospace">{{ $forwarding->transaction_date?->format('M d, Y h:i:s A') }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">PMS Payment Collection</span>
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">NOT A PAYMENT RECEIPT – FOR INPATIENT BILLING</span>
                </div>
                <div class="d-flex justify-content-between py-2 bg-light px-2 rounded mt-2">
                    <span class="fw-bold text-dark">Total Charge Forwarded</span>
                    <span class="font-monospace fw-bold fs-5 text-primary">₱{{ number_format((float) $forwarding->total_charge, 2) }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Dispensed Item Breakdown --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-capsule-pill me-2 text-primary"></i>3. Dispensed Item Breakdown Snapshot</h6>
        <span class="badge bg-light text-dark border">{{ is_array($forwarding->item_breakdown) ? count($forwarding->item_breakdown) : 0 }} Item(s)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Medicine Code</th>
                        <th>Medication Name</th>
                        <th class="text-center">Quantity Dispensed</th>
                        <th class="text-end">Unit Selling Price</th>
                        <th class="text-end pe-3">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($forwarding->item_breakdown ?? [] as $item)
                        <tr>
                            <td class="ps-3 font-monospace fw-semibold">{{ $item['medicine_code'] ?? 'MED' }}</td>
                            <td class="fw-bold">{{ $item['medication_name'] ?? 'Medication' }}</td>
                            <td class="text-center fw-bold">{{ $item['quantity'] ?? 1 }} {{ $item['unit'] ?? 'unit' }}</td>
                            <td class="text-end font-monospace">₱{{ number_format((float) ($item['unit_price'] ?? 0), 2) }}</td>
                            <td class="text-end pe-3 font-monospace fw-bold">₱{{ number_format((float) ($item['line_subtotal'] ?? 0), 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No item breakdown recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <td colspan="4" class="text-end fw-bold">Total Inpatient Pharmacy Charge:</td>
                        <td class="text-end pe-3 font-monospace fw-bold text-primary fs-6">₱{{ number_format((float) $forwarding->total_charge, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection

