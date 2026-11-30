@extends('layouts.app')
@section('title', 'Print Transaction Record — ' . $transaction->transaction_no)
@section('page-title', 'Print Transaction Record')

@section('content')
<style>
    @media print {
        .print-hide, #sidebar, header.topbar, nav, .btn { display: none !important; }
        body, .main-content { background: #ffffff !important; padding: 0 !important; margin: 0 !important; }
        .print-sheet { box-shadow: none !important; border: 1px solid #000 !important; max-width: 100% !important; }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 print-hide">
    <a href="{{ route('pharmacy.sales.show', $transaction) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Transaction Details
    </a>
    <div class="d-flex gap-2">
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
                <div class="small text-secondary fw-semibold">CENTRAL HOSPITAL PHARMACY (PMS) &bull; {{ $transaction->store_code }}</div>
                <div class="small text-muted">
                    {{ $transaction->resolved_patient_type === 'Inpatient' ? 'INPATIENT PHARMACY MEDICATION CHARGE SLIP' : 'OUTPATIENT PHARMACY SALES RECORD' }}
                </div>
            </div>
            <div class="text-end">
                <div class="font-monospace fw-bold fs-6">{{ $transaction->transaction_no }}</div>
                <div class="small text-muted">Date: {{ $transaction->transacted_at?->format('M d, Y h:i A') }}</div>
                <span class="badge bg-light text-dark border mt-1">{{ $transaction->resolved_payment_status }}</span>
            </div>
        </div>

        <div class="row g-3 mb-3 small">
            <div class="col-6">
                <div><strong>Patient Name:</strong> {{ $transaction->resolved_patient_name }}</div>
                <div><strong>Patient MRN:</strong> <span class="font-monospace">{{ $transaction->resolved_patient_mrn }}</span></div>
                <div><strong>Patient Type:</strong> {{ $transaction->resolved_patient_type }}</div>
                @if($transaction->resolved_patient_type === 'Inpatient')
                    <div><strong>Admission No.:</strong> <span class="font-monospace">{{ $transaction->resolved_admission_no }}</span></div>
                    <div><strong>Ward / Bed:</strong> {{ $transaction->resolved_ward_room }}</div>
                    <div><strong>Billing Forwarding:</strong> {{ $transaction->resolved_billing_forwarding_status }}</div>
                @endif
            </div>
            <div class="col-6 text-end">
                <div><strong>Receipt Type:</strong> {{ $transaction->resolved_receipt_type }}</div>
                <div><strong>Transaction Type:</strong> {{ $transaction->resolved_transaction_type }}</div>
                <div><strong>Payment Method:</strong> {{ $transaction->payment_method }}</div>
                <div><strong>Processed By:</strong> {{ $transaction->pharmacist?->name ?? 'Pharmacist' }}</div>
                <div><strong>Dispensing Status:</strong> {{ $transaction->resolved_dispensing_status }}</div>
                @if($transaction->prescription)
                    <div><strong>Prescription No.:</strong> <span class="font-monospace">{{ $transaction->prescription->prescription_no }}</span></div>
                @endif
            </div>
        </div>

        @if($transaction->isInpatientCharge())
            <div class="alert alert-info py-2 px-3 small fw-bold text-center mb-3">
                NOT A PAYMENT RECEIPT &ndash; FOR INPATIENT BILLING (INPATIENT CHARGE)
            </div>
        @endif

        <table class="table table-bordered table-sm align-middle small mb-3">
            <thead class="table-light">
                <tr>
                    <th>Code</th>
                    <th>Medication Description</th>
                    <th>Lot / Batch</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Unit Price</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transaction->items as $item)
                    <tr>
                        <td class="font-monospace">{{ $item->medicine_code }}</td>
                        <td>{{ $item->medication_name }} ({{ $item->dosage_form }} {{ $item->strength }})</td>
                        <td class="font-monospace">{{ $item->lot_number ?? 'N/A' }}</td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-end font-monospace">₱{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="text-end font-monospace fw-semibold">₱{{ number_format((float) $item->line_subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="row justify-content-end small">
            <div class="col-md-5">
                <div class="d-flex justify-content-between py-1">
                    <span>Gross Amount:</span>
                    <span class="font-monospace fw-semibold">₱{{ number_format((float) $transaction->subtotal, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span>Discount ({{ $transaction->discount_type_label }}):</span>
                    <span class="font-monospace text-warning-emphasis">-₱{{ number_format((float) $transaction->discount_amount, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span>VATable / VAT-Exempt:</span>
                    <span class="font-monospace">₱{{ number_format((float) $transaction->vatable_sales, 2) }} / ₱{{ number_format((float) $transaction->vat_exempt_sales, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span>VAT Amount:</span>
                    <span class="font-monospace">₱{{ number_format((float) $transaction->vat_amount, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 fw-bold fs-6">
                    <span>Net Amount:</span>
                    <span class="font-monospace">₱{{ number_format((float) $transaction->grand_total, 2) }}</span>
                </div>
            </div>
        </div>

        <div class="border-top pt-3 mt-3 small text-muted d-flex justify-content-between">
            <span>Generated by DTCS HIMS Pharmacy Module</span>
            <span>Printed at {{ now()->format('M d, Y h:i A') }}</span>
        </div>
    </div>
</div>
@endsection

