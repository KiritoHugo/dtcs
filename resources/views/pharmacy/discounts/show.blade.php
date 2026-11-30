@extends('layouts.app')
@section('title', 'Discount Breakdown & Audit — ' . $transaction->transaction_no)
@section('page-title', 'Discount Breakdown: ' . $transaction->transaction_no)

@section('content')
@include('pharmacy.sales._subnav')

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('pharmacy.discounts.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Discounts &amp; Adjustments
            </a>
            <div>
                <h5 class="fw-bold mb-0 font-monospace">{{ $transaction->transaction_no }}</h5>
                <div class="text-muted small">
                    {{ $transaction->resolved_patient_name }} ({{ $transaction->resolved_patient_mrn }}) &bull; {{ $transaction->resolved_patient_type }}
                </div>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('pharmacy.sales.show', $transaction) }}" class="btn btn-sm btn-outline-primary fw-semibold">
                <i class="bi bi-eye me-1"></i> Full Transaction Record
            </a>
            <a href="{{ route('pharmacy.pos.receipt', $transaction) }}" class="btn btn-sm btn-primary fw-semibold">
                <i class="bi bi-receipt me-1"></i> Official Receipt
            </a>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    {{-- Left Column: Financial & Statutory VAT / Discount Breakdown --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-calculator me-2 text-primary"></i>Discount &amp; VAT Calculation Breakdown</h6>
                <span class="badge {{ $transaction->is_finalized ? 'bg-secondary-subtle text-secondary border' : 'bg-warning-subtle text-warning-emphasis border' }}">
                    {{ $transaction->is_finalized ? 'Finalized (Locked)' : 'Pending Settlement (Adjustable)' }}
                </span>
            </div>
            <div class="card-body small">
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Original Gross Amount (Preserved)</span>
                    <span class="font-monospace fw-bold fs-6">₱{{ number_format((float) $transaction->subtotal, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Active Discount Category</span>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                        {{ $transaction->discount_type_label }}
                    </span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Discount Percentage / Rate</span>
                    <span class="font-monospace fw-semibold">{{ number_format((float) $transaction->discount_rate, 2) }}%</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Eligibility ID / Reference No.</span>
                    <span class="font-monospace fw-semibold">{{ $transaction->discount_reference ?? 'N/A' }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">VATable Sales Base</span>
                    <span class="font-monospace">₱{{ number_format((float) $transaction->vatable_sales, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">VAT-Exempt Sales Base (RA 9994 / RA 10754)</span>
                    <span class="font-monospace">₱{{ number_format((float) $transaction->vat_exempt_sales, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">VAT Amount ({{ round((float) $transaction->vat_rate * 100) }}%)</span>
                    <span class="font-monospace">₱{{ number_format((float) $transaction->vat_amount, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Total Discount Reduction</span>
                    <span class="font-monospace fw-bold text-warning-emphasis">-₱{{ number_format((float) $transaction->discount_amount, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 bg-light px-2 rounded mt-2">
                    <span class="fw-bold text-dark">Net Payable / Chargeable Amount</span>
                    <span class="font-monospace fw-bold fs-5 text-success">₱{{ number_format((float) $transaction->grand_total, 2) }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Column: Adjust Discount (if not finalized) --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-sliders me-2 text-warning-emphasis"></i>Apply or Adjust Transaction Discount</h6>
            </div>
            <div class="card-body">
                @if($transaction->is_finalized || in_array($transaction->resolved_payment_status, ['Paid', 'Posted to Patient Account', 'Voided', 'Refunded'], true))
                    <div class="alert alert-secondary small mb-0">
                        <i class="bi bi-lock-fill me-1"></i>
                        <strong>Finalized Transaction Protection:</strong> This transaction has already been settled or posted ({{ $transaction->resolved_payment_status }}). Its financial amounts are locked against retroactive discount alteration.
                    </div>
                @else
                    <form method="POST" action="{{ route('pharmacy.discounts.adjust', $transaction) }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Discount Category <span class="text-danger">*</span></label>
                                <select name="discount_type" class="form-select form-select-sm" required>
                                    <option value="none" {{ $transaction->discount_type === 'none' ? 'selected' : '' }}>No Discount (Remove)</option>
                                    <option value="senior" {{ in_array($transaction->discount_type, ['senior', 'senior_citizen']) ? 'selected' : '' }}>Senior Citizen (20% VAT-Exempt)</option>
                                    <option value="pwd" {{ $transaction->discount_type === 'pwd' ? 'selected' : '' }}>PWD (20% VAT-Exempt)</option>
                                    <option value="solo_parent" {{ $transaction->discount_type === 'solo_parent' ? 'selected' : '' }}>Solo Parent (10%)</option>
                                    <option value="athlete" {{ in_array($transaction->discount_type, ['athlete', 'national_athlete']) ? 'selected' : '' }}>National Athlete (20%)</option>
                                    <option value="employee" {{ $transaction->discount_type === 'employee' ? 'selected' : '' }}>Employee / Institutional (10%)</option>
                                    <option value="promotional" {{ $transaction->discount_type === 'promotional' ? 'selected' : '' }}>Promotional / Hospital (5%)</option>
                                    <option value="custom_percentage" {{ $transaction->discount_type === 'custom_percentage' ? 'selected' : '' }}>Custom Authorized Percentage</option>
                                    <option value="custom_amount" {{ $transaction->discount_type === 'custom_amount' ? 'selected' : '' }}>Custom Fixed Amount (₱)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Eligibility ID / Reference</label>
                                <input type="text" name="discount_reference" value="{{ $transaction->discount_reference }}" class="form-control form-control-sm" placeholder="OSCA / PWD / Employee ID">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Custom % Rate (if Custom %)</label>
                                <input type="number" step="0.01" min="0" max="100" name="custom_discount_rate" class="form-control form-control-sm" placeholder="e.g., 15">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Custom Fixed ₱ (if Custom Amount)</label>
                                <input type="number" step="0.01" min="0" name="custom_discount_amount" class="form-control form-control-sm" placeholder="e.g., 50.00">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Adjustment Reason / Justification <span class="text-danger">*</span></label>
                                <input type="text" name="reason" class="form-control form-control-sm" required placeholder="Document reason for applying or modifying this discount...">
                            </div>
                            <div class="col-12 text-end">
                                <button type="submit" class="btn btn-sm btn-primary fw-semibold">
                                    <i class="bi bi-check2-circle me-1"></i> Recalculate &amp; Apply Discount
                                </button>
                            </div>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Transaction-Specific Discount Audit Trail --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Transaction Discount Audit History ({{ $transaction->transaction_no }})</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Adjustment No.</th>
                        <th>Action Type</th>
                        <th>Previous Discount</th>
                        <th>New Discount</th>
                        <th class="text-end">Gross Amount</th>
                        <th class="text-end">New Discount Amt</th>
                        <th class="text-end">New Net Amt</th>
                        <th>ID Reference</th>
                        <th>Reason</th>
                        <th>Applied By</th>
                        <th class="pe-3">Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transaction->discountAdjustments as $adj)
                        <tr>
                            <td class="ps-3 font-monospace fw-bold">{{ $adj->adjustment_no }}</td>
                            <td><span class="badge bg-info-subtle text-info-emphasis border">{{ $adj->action_type }}</span></td>
                            <td>{{ $adj->previous_discount_type ?? 'none' }} (₱{{ number_format((float) $adj->previous_discount_amount, 2) }})</td>
                            <td class="fw-semibold">{{ $adj->new_discount_type }} ({{ number_format((float) $adj->new_discount_rate, 1) }}%)</td>
                            <td class="text-end font-monospace">₱{{ number_format((float) $adj->gross_amount, 2) }}</td>
                            <td class="text-end font-monospace text-warning-emphasis fw-bold">-₱{{ number_format((float) $adj->new_discount_amount, 2) }}</td>
                            <td class="text-end font-monospace fw-bold text-success">₱{{ number_format((float) $adj->new_net_amount, 2) }}</td>
                            <td class="font-monospace">{{ $adj->discount_reference ?? '—' }}</td>
                            <td>{{ $adj->reason ?? '—' }}</td>
                            <td>{{ $adj->appliedByUser?->name ?? 'Pharmacist' }}</td>
                            <td class="pe-3 font-monospace">{{ $adj->created_at?->format('Y-m-d H:i:s') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-4 text-muted">
                                No discount adjustments recorded for this transaction.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

