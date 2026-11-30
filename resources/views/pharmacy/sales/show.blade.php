@extends('layouts.app')
@section('title', 'Transaction Details — ' . $transaction->transaction_no)
@section('page-title', 'Transaction Details: ' . $transaction->transaction_no)

@section('content')
@include('pharmacy.sales._subnav')

@php
    $pType     = $transaction->resolved_patient_type;
    $payStatus = $transaction->resolved_payment_status;
    $chgStatus = $transaction->resolved_charge_status;
    $dspStatus = $transaction->resolved_dispensing_status;
    $txnStatus = $transaction->resolved_transaction_status;
    $canVoidOrRefund = auth()->user()?->hasRole('pharmacist')
        && auth()->user()?->hasPermission('pms.pos.refund_void')
        && $txnStatus === \App\Models\PharmacyPosTransaction::STATUS_COMPLETED;
    $hasProcessedRefunds = $transaction->relationLoaded('refunds')
        ? $transaction->refunds->where('status', \App\Models\PharmacyPosRefund::STATUS_PROCESSED)->isNotEmpty()
        : false;
    $totalRefunded = $transaction->total_refunded_amount;
    $remainingRefundable = $transaction->remaining_refundable_amount;

    $payBadge = match($payStatus) {
        'Paid'                      => 'bg-success-subtle text-success border-success-subtle',
        'Pending Charge'            => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
        'Posted to Patient Account' => 'bg-info-subtle text-info-emphasis border-info-subtle',
        'Partially Paid'            => 'bg-primary-subtle text-primary border-primary-subtle',
        'Refunded'                  => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
        'Voided'                    => 'bg-danger-subtle text-danger border-danger-subtle',
        'Unpaid'                    => 'bg-danger-subtle text-danger border-danger-subtle',
        default                     => 'bg-secondary-subtle text-secondary border-secondary-subtle',
    };

    $txnStatusBadge = match($txnStatus) {
        'Completed' => 'bg-success-subtle text-success border-success-subtle',
        'Voided'    => 'bg-danger-subtle text-danger border-danger-subtle',
        'Refunded'  => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
        default     => 'bg-secondary-subtle text-secondary border-secondary-subtle',
    };
@endphp

{{-- Top Action & Status Bar --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('pharmacy.sales.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Sales Records
            </a>
            <div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <h5 class="fw-bold mb-0 font-monospace">{{ $transaction->transaction_no }}</h5>
                    @if($txnStatus)
                        <span class="badge border {{ $txnStatusBadge }}" title="Transaction Status">{{ $txnStatus }}</span>
                    @endif
                    <span class="badge border {{ $payBadge }}" title="Payment Status">{{ $payStatus }}</span>
                    <span class="badge {{ $pType === 'Inpatient' ? 'bg-info-subtle text-info-emphasis border border-info-subtle' : 'bg-light text-dark border' }}">
                        {{ $pType }}
                    </span>
                </div>
                <div class="text-muted small mt-1">
                    {{ $transaction->resolved_transaction_type }} &bull; Transacted {{ $transaction->transacted_at?->format('M d, Y h:i:s A') }}
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if($canVoidOrRefund)
                @if(! $hasProcessedRefunds)
                    <button type="button" class="btn btn-sm btn-outline-danger fw-semibold" data-bs-toggle="modal" data-bs-target="#voidTransactionModal">
                        <i class="bi bi-x-octagon me-1"></i> Void Transaction
                    </button>
                @endif
                @if($remainingRefundable > 0)
                    <button type="button" class="btn btn-sm btn-warning text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#refundTransactionModal">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Process Full Refund
                    </button>
                @endif
            @endif
            <a href="{{ route('pharmacy.discounts.show', $transaction) }}" class="btn btn-sm btn-outline-warning text-dark fw-semibold">
                <i class="bi bi-percent me-1"></i> Discount &amp; Audit Breakdown
            </a>
            <a href="{{ route('pharmacy.sales.print', $transaction) }}" target="_blank" class="btn btn-sm btn-outline-secondary fw-semibold">
                <i class="bi bi-printer me-1"></i> Print Transaction Record
            </a>
            <a href="{{ route('pharmacy.pos.receipt', $transaction) }}" class="btn btn-sm btn-primary fw-semibold">
                <i class="bi bi-receipt me-1"></i> View Official POS Receipt
            </a>
        </div>
    </div>
</div>

{{-- Dedicated Voided / Refunded Audit Banner (Section 7) --}}
@if($txnStatus === 'Voided')
    <div class="alert alert-danger border shadow-sm mb-4 small">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
            <strong class="fs-6"><i class="bi bi-x-octagon-fill me-1"></i> Transaction Voided</strong>
            <span class="badge bg-danger text-white">Final State &mdash; Further Void &amp; Refund Actions Disabled</span>
        </div>
        <div class="row g-2 mt-1">
            <div class="col-md-4"><strong>Voided By:</strong> {{ $transaction->voidedByUser?->name ?? 'Authorized Pharmacist' }}</div>
            <div class="col-md-4"><strong>Voided Date &amp; Time:</strong> <span class="font-monospace">{{ $transaction->voided_at?->format('M d, Y h:i:s A') ?? '—' }}</span></div>
            <div class="col-md-12"><strong>Void Reason:</strong> {{ $transaction->void_reason ?? '—' }}</div>
        </div>
    </div>
@elseif($txnStatus === 'Refunded')
    <div class="alert alert-warning border border-warning shadow-sm mb-4 small text-dark">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
            <strong class="fs-6"><i class="bi bi-arrow-counterclockwise me-1"></i> Transaction Refunded (Full Refund)</strong>
            <span class="badge bg-warning text-dark border border-dark-subtle">Final State &mdash; Further Refund &amp; Void Actions Disabled</span>
        </div>
        <div class="row g-2 mt-1">
            <div class="col-md-4"><strong>Refund Amount:</strong> <span class="font-monospace fw-bold">₱{{ number_format((float) $totalRefunded, 2) }}</span></div>
            <div class="col-md-4"><strong>Processed By:</strong> {{ $transaction->refundedByUser?->name ?? $transaction->voidedByUser?->name ?? 'Authorized Pharmacist' }}</div>
            <div class="col-md-4"><strong>Refund Date &amp; Time:</strong> <span class="font-monospace">{{ ($transaction->refunded_at ?? $transaction->voided_at)?->format('M d, Y h:i:s A') ?? '—' }}</span></div>
            <div class="col-md-12"><strong>Refund Reason:</strong> {{ $transaction->refund_reason ?? $transaction->void_reason ?? '—' }}</div>
        </div>
    </div>
@elseif($hasProcessedRefunds)
    <div class="alert alert-info border shadow-sm mb-4 small">
        <strong><i class="bi bi-info-circle-fill me-1"></i> Partial Refund Recorded:</strong>
        ₱{{ number_format((float) $totalRefunded, 2) }} refunded so far (Remaining refundable balance: <strong>₱{{ number_format((float) $remainingRefundable, 2) }}</strong>). Transaction Status remains <strong>Completed</strong> until fully refunded.
    </div>
@endif

<div class="row g-4 mb-4">
    {{-- 1. Transaction Information & 11. Processed-By & 12. Timestamps --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-info-circle me-2 text-primary"></i>1. Transaction &amp; Processing Info</h6>
            </div>
            <div class="card-body small">
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Transaction Number</span>
                    <span class="font-monospace fw-bold">{{ $transaction->transaction_no }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Transaction Type</span>
                    <span class="fw-semibold">{{ $transaction->resolved_transaction_type }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Transaction Status</span>
                    <span class="badge border {{ $txnStatusBadge }}">{{ $txnStatus ?? 'Unfinalized' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Terminal / Store</span>
                    <span class="font-monospace">{{ $transaction->terminal_id }} ({{ $transaction->store_code }})</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Processed By</span>
                    <span class="fw-semibold">{{ $transaction->pharmacist?->name ?? 'Pharmacist' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Discount Authorized By</span>
                    <span>{{ $transaction->discountAuthorizedBy?->name ?? 'N/A' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Transacted Timestamp</span>
                    <span class="font-monospace">{{ $transaction->transacted_at?->format('Y-m-d H:i:s') }}</span>
                </div>
                @if($transaction->posted_at)
                    <div class="d-flex justify-content-between py-1.5 border-bottom">
                        <span class="text-muted">Posted to Account At</span>
                        <span class="font-monospace">{{ $transaction->posted_at->format('Y-m-d H:i:s') }}</span>
                    </div>
                @endif
                @if($txnStatus === 'Voided')
                    <div class="d-flex justify-content-between py-1.5 border-bottom text-danger">
                        <span>Voided By</span>
                        <span class="fw-semibold">{{ $transaction->voidedByUser?->name ?? 'Pharmacist' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1.5 border-bottom text-danger">
                        <span>Voided At</span>
                        <span class="font-monospace">{{ $transaction->voided_at?->format('Y-m-d H:i:s') }}</span>
                    </div>
                    <div class="pt-2 text-danger">
                        <strong>Void Reason:</strong> {{ $transaction->void_reason }}
                    </div>
                @elseif($txnStatus === 'Refunded')
                    <div class="d-flex justify-content-between py-1.5 border-bottom text-warning-emphasis">
                        <span>Refund Amount</span>
                        <span class="font-monospace fw-bold">₱{{ number_format((float) $totalRefunded, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1.5 border-bottom text-warning-emphasis">
                        <span>Refunded By</span>
                        <span class="fw-semibold">{{ $transaction->refundedByUser?->name ?? $transaction->voidedByUser?->name ?? 'Pharmacist' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1.5 border-bottom text-warning-emphasis">
                        <span>Refunded At</span>
                        <span class="font-monospace">{{ ($transaction->refunded_at ?? $transaction->voided_at)?->format('Y-m-d H:i:s') }}</span>
                    </div>
                    <div class="pt-2 text-warning-emphasis">
                        <strong>Refund Reason:</strong> {{ $transaction->refund_reason ?? $transaction->void_reason }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- 2. Patient Information & 3. Patient Classification --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-person-vcard me-2 text-info"></i>2. Patient &amp; Classification Details</h6>
            </div>
            <div class="card-body small">
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Patient Name</span>
                    <span class="fw-bold">{{ $transaction->resolved_patient_name }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Patient MRN</span>
                    <span class="font-monospace fw-semibold">{{ $transaction->resolved_patient_mrn }}</span>
                </div>
                <div class="d-flex justify-content-between py-1.5 border-bottom">
                    <span class="text-muted">Patient Classification</span>
                    <span class="badge {{ $pType === 'Inpatient' ? 'bg-info-subtle text-info-emphasis border border-info-subtle' : 'bg-light text-dark border' }}">
                        {{ $pType }}
                    </span>
                </div>
                @if($pType === 'Inpatient')
                    <div class="d-flex justify-content-between py-1.5 border-bottom">
                        <span class="text-muted">Admission Number</span>
                        <span class="font-monospace fw-semibold">{{ $transaction->resolved_admission_no }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1.5 border-bottom">
                        <span class="text-muted">Ward / Room / Bed</span>
                        <span class="fw-semibold">{{ $transaction->resolved_ward_room }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1.5 border-bottom">
                        <span class="text-muted">Inpatient Charge Status</span>
                        <span class="fw-bold text-primary">{{ $chgStatus }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1.5 border-bottom">
                        <span class="text-muted">Billing Forwarding Status</span>
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">{{ $transaction->resolved_billing_forwarding_status }}</span>
                    </div>
                    @if($transaction->billingForwarding)
                        <div class="d-flex justify-content-between py-1.5 border-bottom">
                            <span class="text-muted">Forwarding Reference</span>
                            <span class="font-monospace fw-semibold">{{ $transaction->billingForwarding->forwarding_no }}</span>
                        </div>
                    @endif
                @endif
                @if($transaction->patient)
                    <div class="d-flex justify-content-between py-1.5 border-bottom">
                        <span class="text-muted">Gender / DOB</span>
                        <span>{{ $transaction->patient->gender ?? '—' }} &bull; {{ $transaction->patient->date_of_birth?->format('M d, Y') ?? '—' }}</span>
                    </div>
                @endif
                @if($transaction->prescription)
                    <div class="d-flex justify-content-between py-1.5 border-bottom">
                        <span class="text-muted">Linked Prescription</span>
                        <a href="{{ route('pharmacy.prescriptions.show', $transaction->prescription) }}" class="font-monospace fw-semibold text-decoration-none">
                            {{ $transaction->prescription->prescription_no }}
                        </a>
                    </div>
                    <div class="d-flex justify-content-between py-1.5">
                        <span class="text-muted">Prescribing Doctor</span>
                        <span>{{ $transaction->prescription->doctor?->name ?? '—' }}</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- 3. Government Discount & Customer Information --}}
    @php
        $rawDiscType = strtolower((string) ($transaction->discount_type ?? 'none'));
        $hasDiscount = $rawDiscType !== '' && $rawDiscType !== 'none' && ((float) $transaction->discount_amount > 0 || (float) $transaction->discount_rate > 0);
        $rawRate     = (float) ($transaction->discount_rate ?? 0);
        $ratePercent = $rawRate > 0 ? ($rawRate <= 1 ? round($rawRate * 100, 2) : round($rawRate, 2)) : 0;
        $rateDisplay = $ratePercent > 0
            ? (fmod($ratePercent, 1.0) === 0.0 ? number_format($ratePercent, 0) . '%' : number_format($ratePercent, 2) . '%')
            : '—';

        $govIdLabel = match (true) {
            in_array($rawDiscType, ['senior', 'senior_citizen', 'senior_5'], true) => 'Senior Citizen ID Number',
            in_array($rawDiscType, ['pwd', 'pwd_5'], true)                         => 'PWD ID Number',
            in_array($rawDiscType, ['athlete', 'national_athlete'], true)          => 'National Athlete ID Number',
            $rawDiscType === 'solo_parent'                                         => 'Solo Parent ID Number',
            default                                                                => 'Government / Discount ID Number',
        };

        $govIdValue = trim((string) ($transaction->discount_reference ?: $transaction->patient_id_number ?: ''));
        $customerTin = null;
        if (! empty($transaction->notes) && preg_match('/\bTIN\s*:\s*([A-Za-z0-9\-]+)/i', (string) $transaction->notes, $tinMatch)) {
            $customerTin = trim($tinMatch[1]);
        }
        $discCustomerName = trim((string) ($transaction->customer_name ?: $transaction->resolved_patient_name));
    @endphp
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-percent me-2 text-warning-emphasis"></i>3. Government Discount &amp; Customer Info</h6>
                @if($hasDiscount)
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">{{ $rateDisplay }} Off</span>
                @else
                    <span class="badge bg-light text-muted border">No Discount</span>
                @endif
            </div>
            <div class="card-body small d-flex flex-column justify-content-between">
                <div>
                    <div class="text-uppercase fw-bold text-muted mb-1" style="font-size: 0.68rem; letter-spacing: 0.04em;">Government / Applied Discount</div>
                    <div class="d-flex justify-content-between py-1.5 border-bottom">
                        <span class="text-muted">Discount Type</span>
                        <span class="fw-semibold text-end">{{ $hasDiscount ? $transaction->discount_type_label : 'None' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1.5 border-bottom">
                        <span class="text-muted">Discount Rate</span>
                        <span class="font-monospace fw-semibold">{{ $rateDisplay }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1.5 border-bottom">
                        <span class="text-muted">Discount Amount</span>
                        <span class="font-monospace fw-bold {{ $hasDiscount ? 'text-warning-emphasis' : 'text-muted' }}">
                            {{ $hasDiscount ? ('-₱' . number_format((float) $transaction->discount_amount, 2)) : '₱0.00' }}
                        </span>
                    </div>

                    <div class="text-uppercase fw-bold text-muted mt-3 mb-1" style="font-size: 0.68rem; letter-spacing: 0.04em;">Customer Information</div>
                    <div class="d-flex justify-content-between py-1.5 border-bottom">
                        <span class="text-muted">Customer Name</span>
                        <span class="fw-semibold text-end">{{ $discCustomerName ?: '—' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1.5 border-bottom">
                        <span class="text-muted">{{ $govIdLabel }}</span>
                        <span class="font-monospace fw-semibold">{{ $govIdValue !== '' ? $govIdValue : '—' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1.5">
                        <span class="text-muted">TIN Number</span>
                        <span class="font-monospace">{{ $customerTin ?: '—' }}</span>
                    </div>
                </div>

                <div class="p-2 rounded bg-light border small text-muted mt-3">
                    <i class="bi bi-info-circle text-primary me-1"></i>
                    @if($hasDiscount)
                        {{ $transaction->discount_type_label }} ({{ $rateDisplay }} rate) applied{{ $govIdValue !== '' ? ' with ID ref ' . $govIdValue : '' }}.
                    @else
                        No government or special discount was applied to this transaction.
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 4. Medication Items & Quantity and Unit Price --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-capsule-pill me-2 text-primary"></i>4. Medication Item Breakdown</h6>
        <span class="badge bg-light text-dark border">{{ $transaction->items->count() }} Line Item(s)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Code</th>
                        <th>Medication Name</th>
                        <th>Generic / Brand</th>
                        <th>Form &amp; Strength</th>
                        <th>Lot / Batch No.</th>
                        <th class="text-center">Quantity</th>
                        <th class="text-end">Unit Price</th>
                        <th class="text-end pe-3">Line Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transaction->items as $item)
                        <tr>
                            <td class="ps-3 font-monospace fw-semibold">{{ $item->medicine_code ?? 'MED' }}</td>
                            <td class="fw-bold">{{ $item->medication_name }}</td>
                            <td>{{ $item->generic_name ?? '—' }} <span class="text-muted">({{ $item->brand_name ?? 'Generic' }})</span></td>
                            <td>{{ $item->dosage_form }} {{ $item->strength }}</td>
                            <td class="font-monospace">
                                {{ $item->lot_number ?? 'N/A' }}
                            </td>
                            <td class="text-center fw-bold">{{ $item->quantity }} {{ $item->unit }}</td>
                            <td class="text-end font-monospace">₱{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="text-end pe-3 font-monospace fw-bold">₱{{ number_format((float) $item->line_subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <td colspan="7" class="text-end fw-semibold">Gross Amount:</td>
                        <td class="text-end pe-3 font-monospace fw-bold">₱{{ number_format((float) $transaction->subtotal, 2) }}</td>
                    </tr>
                    @if((float) $transaction->discount_amount > 0)
                        <tr>
                            <td colspan="7" class="text-end fw-semibold text-warning-emphasis">Discount ({{ $transaction->discount_type_label }}):</td>
                            <td class="text-end pe-3 font-monospace fw-bold text-warning-emphasis">-₱{{ number_format((float) $transaction->discount_amount, 2) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td colspan="7" class="text-end fw-bold text-dark">Net Amount:</td>
                        <td class="text-end pe-3 font-monospace fw-bold text-success fs-6">₱{{ number_format((float) $transaction->grand_total, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

{{-- 10. Dispensing Information --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-bag-check me-2 text-success"></i>5. Clinical Dispensing Information</h6>
        <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $dspStatus }}</span>
    </div>
    <div class="card-body">
        @if($transaction->prescription)
            <div class="mb-3 small">
                <strong>Linked Prescription:</strong> <span class="font-monospace">{{ $transaction->prescription->prescription_no }}</span>
                &bull; <strong>Prescription Status:</strong> <span class="badge bg-info-subtle text-info-emphasis">{{ $transaction->prescription->status }}</span>
                &bull; <strong>Diagnosis:</strong> {{ $transaction->prescription->diagnosis ?? 'N/A' }}
            </div>
            @php
                $allDispensings = $transaction->prescription->items->flatMap(fn($i) => $i->dispensingRecords->map(fn($d) => ['item' => $i, 'record' => $d]));
            @endphp
            @if($allDispensings->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Dispensing ID</th>
                                <th>Medication</th>
                                <th class="text-center">Qty Dispensed</th>
                                <th>Lot Number</th>
                                <th>Dispensed By</th>
                                <th>Dispensed At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($allDispensings as $entry)
                                <tr>
                                    <td class="font-monospace">#DSP-{{ str_pad((string) $entry['record']->id, 5, '0', STR_PAD_LEFT) }}</td>
                                    <td class="fw-semibold">{{ $entry['item']->medication_name }}</td>
                                    <td class="text-center fw-bold">{{ $entry['record']->quantity_dispensed }}</td>
                                    <td class="font-monospace">{{ $entry['record']->lot_number ?: '—' }}</td>
                                    <td>{{ $entry['record']->pharmacist?->name ?? 'Pharmacist' }}</td>
                                    <td class="font-monospace">{{ $entry['record']->dispensed_at?->format('M d, Y h:i A') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-muted small">
                    <i class="bi bi-hourglass-split me-1"></i> Prescription is linked; clinical dispensing has not yet been recorded or is pending release.
                </div>
            @endif
        @else
            <div class="text-muted small">
                <i class="bi bi-check2-circle text-success me-1"></i> Direct / OTC Release transaction handled at Point of Sale by <strong>{{ $transaction->pharmacist?->name ?? 'Pharmacist' }}</strong> on {{ $transaction->transacted_at?->format('M d, Y h:i A') }}.
            </div>
        @endif
    </div>
</div>

{{-- 6. Financial Refund History (shown when any refund record exists) --}}
@if($transaction->relationLoaded('refunds') && $transaction->refunds->isNotEmpty())
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0"><i class="bi bi-arrow-counterclockwise me-2 text-warning"></i>6. Refund Audit History</h6>
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                Total Refunded: ₱{{ number_format((float) $totalRefunded, 2) }}
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Refund Ref</th>
                            <th>Type</th>
                            <th class="text-end">Refund Amount</th>
                            <th>Reason</th>
                            <th>Processed By</th>
                            <th>Date &amp; Time</th>
                            <th class="pe-3">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transaction->refunds as $ref)
                            <tr>
                                <td class="ps-3 font-monospace fw-semibold">{{ $ref->refund_no }}</td>
                                <td><span class="badge bg-light text-dark border text-capitalize">{{ $ref->refund_type }}</span></td>
                                <td class="text-end font-monospace fw-bold text-danger">₱{{ number_format((float) $ref->refund_amount, 2) }}</td>
                                <td>{{ $ref->refund_reason }}</td>
                                <td>{{ $ref->processedByUser?->name ?? 'Pharmacist' }}</td>
                                <td class="font-monospace">{{ $ref->processed_at?->format('M d, Y h:i A') }}</td>
                                <td class="pe-3"><span class="badge bg-success-subtle text-success border border-success-subtle">{{ $ref->status }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif

{{-- Authorized Void & Full Refund Modals (Only available for Completed transactions) --}}
@if($canVoidOrRefund)
    @if(! $hasProcessedRefunds)
        <div class="modal fade" id="voidTransactionModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('pharmacy.pos.void-refund', $transaction) }}" class="modal-content">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="action" value="Voided">
                    <div class="modal-header bg-danger-subtle">
                        <h6 class="modal-title fw-bold text-danger"><i class="bi bi-x-octagon-fill me-2"></i>Void Transaction &mdash; {{ $transaction->transaction_no }}</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body small">
                        <p class="text-muted mb-3">
                            Voiding invalidates this pharmacy POS transaction while preserving the original transaction audit record and leaving any linked doctor's prescription intact. This action cannot be undone.
                        </p>
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Mandatory Void Reason <span class="text-danger">*</span></label>
                            <textarea name="void_reason" rows="3" required minlength="3" class="form-control form-control-sm" placeholder="Provide the authorized clinical or operational reason for voiding this transaction..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-danger fw-semibold">Confirm Void Transaction</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($remainingRefundable > 0)
        <div class="modal fade" id="refundTransactionModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('pharmacy.pos.void-refund', $transaction) }}" class="modal-content">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="action" value="Refunded">
                    <input type="hidden" name="refund_type" value="full">
                    <input type="hidden" name="idempotency_key" value="REF-{{ \Illuminate\Support\Str::uuid() }}">
                    <div class="modal-header bg-warning-subtle">
                        <h6 class="modal-title fw-bold text-dark"><i class="bi bi-arrow-counterclockwise me-2"></i>Process Full Refund &mdash; {{ $transaction->transaction_no }}</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body small">
                        <div class="p-2 bg-light border rounded mb-3">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Original Net Amount:</span>
                                <span class="font-monospace fw-bold">₱{{ number_format((float) $transaction->grand_total, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Full Refund Amount:</span>
                                <span class="font-monospace fw-bold text-danger">₱{{ number_format((float) $remainingRefundable, 2) }}</span>
                            </div>
                        </div>
                        <input type="hidden" name="refund_amount" value="{{ number_format((float) $remainingRefundable, 2, '.', '') }}">
                        <p class="text-muted mb-3">
                            Once the full financial refund is recorded, this transaction's status will permanently transition to <strong>Refunded</strong> and further void or refund actions will be disabled.
                        </p>
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Mandatory Refund Reason <span class="text-danger">*</span></label>
                            <textarea name="refund_reason" rows="3" required minlength="3" class="form-control form-control-sm" placeholder="Provide the reason for processing this full refund..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-warning text-dark fw-semibold">Confirm Full Refund</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endif
@endsection

