@extends('layouts.app')

@section('title', 'Inventory Count Details — ' . $count->count_no)
@section('page-title', 'Inventory Count: ' . $count->count_no)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.inventory.counts') }}" class="text-decoration-none">Inventory Counts</a></li>
    <li class="breadcrumb-item active">{{ $count->count_no }}</li>
@endsection

@section('content')
@php
    $canEdit   = in_array($count->status, ['Draft', 'In Progress'], true) && auth()->user()?->hasPermission('pms.counts.perform');
    $canReview = in_array($count->status, ['Submitted', 'Under Review'], true) && auth()->user()?->hasPermission('pms.counts.review');
    $badgeClass = match($count->status) {
        'Draft'        => 'bg-secondary-subtle text-secondary border-secondary-subtle',
        'In Progress'  => 'bg-info-subtle text-info-emphasis border-info-subtle',
        'Submitted'    => 'bg-primary-subtle text-primary border-primary-subtle',
        'Under Review' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
        'Approved',
        'Completed'    => 'bg-success-subtle text-success border-success-subtle',
        default        => 'bg-light text-dark border',
    };
@endphp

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
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-xs mb-3">
            <ul class="mb-0 small ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Header Summary Card --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('pharmacy.inventory.counts') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h5 class="fw-bold mb-0 font-monospace">{{ $count->count_no }}</h5>
                        <span class="badge border {{ $badgeClass }}">{{ $count->status }}</span>
                        <span class="badge bg-light text-secondary border">{{ $count->category_scope ?: 'All Categories' }}</span>
                    </div>
                    <div class="small text-muted mt-1">
                        <strong>{{ $count->title }}</strong>
                        &bull; Count Date: {{ $count->count_date?->format('M d, Y') }}
                        &bull; Counted By: {{ $count->countedByUser?->name ?? 'Pharmacist' }}
                        @if($count->approvedByUser)
                            &bull; Approved By: <span class="text-success fw-semibold">{{ $count->approvedByUser->name }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if($canEdit)
                    <form method="POST" action="{{ route('pharmacy.inventory.counts.submit', $count) }}"
                          onsubmit="return confirm('Submit this physical inventory count for supervisor review?');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-primary fw-bold">
                            <i class="bi bi-send-check me-1"></i> Submit for Review
                        </button>
                    </form>
                @endif

                @if($canReview && $count->status === 'Submitted')
                    <form method="POST" action="{{ route('pharmacy.inventory.counts.review', $count) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-warning fw-bold">
                            <i class="bi bi-eye me-1"></i> Mark Under Review
                        </button>
                    </form>
                @endif

                @if($canReview)
                    <button type="button" class="btn btn-sm btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#approveCountModal">
                        <i class="bi bi-check2-all me-1"></i> Approve &amp; Reconcile Variances
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Physical Count Sheet --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
            <div>
                <h6 class="fw-bold mb-0"><i class="bi bi-clipboard2-data me-2 text-primary"></i>Physical Count &amp; Variance Reconciliation Sheet</h6>
                <p class="text-muted small mb-0">
                    Formula: <code>Variance = Physical Quantity - System Quantity</code>. Live stock is never silently overwritten; approved discrepancies generate auditable Stock Adjustments &amp; Movement records.
                </p>
            </div>
            <span class="badge bg-light text-dark border">{{ $count->items->count() }} Item(s) &bull; {{ $count->discrepancy_count }} Variance(s)</span>
        </div>

        <form method="POST" action="{{ route('pharmacy.inventory.counts.entries', $count) }}">
            @csrf
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-muted text-uppercase">
                            <tr>
                                <th class="ps-3">Code</th>
                                <th>Medicine</th>
                                <th>Lot No.</th>
                                <th class="text-center">System Qty</th>
                                <th class="text-center" style="width: 150px;">Physical Qty</th>
                                <th class="text-center">Variance</th>
                                <th>Remarks</th>
                                <th class="pe-3 text-center">Linked Adjustment</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($count->items as $item)
                                @php
                                    $v = $item->variance;
                                    $vClass = $v === null ? 'text-muted' : ($v === 0 ? 'text-success' : ($v > 0 ? 'text-primary' : 'text-danger'));
                                @endphp
                                <tr>
                                    <td class="ps-3 font-monospace fw-bold text-secondary">{{ $item->medicine_code }}</td>
                                    <td class="fw-bold text-dark">
                                        {{ $item->medication_name }}
                                        <span class="d-block text-muted fw-normal">{{ $item->unit }}</span>
                                    </td>
                                    <td class="font-monospace text-muted">{{ $item->lot_number ?: 'N/A' }}</td>
                                    <td class="text-center font-monospace fw-bold">{{ number_format($item->system_quantity) }}</td>
                                    <td class="text-center">
                                        @if($canEdit)
                                            <input type="number"
                                                   min="0"
                                                   name="items[{{ $item->id }}][physical_quantity]"
                                                   value="{{ old("items.{$item->id}.physical_quantity", $item->physical_quantity) }}"
                                                   data-system="{{ $item->system_quantity }}"
                                                   class="form-control form-control-sm text-center font-monospace fw-bold physical-qty-input"
                                                   placeholder="Enter qty">
                                        @else
                                            <span class="font-monospace fw-bold">{{ $item->physical_quantity !== null ? number_format($item->physical_quantity) : '—' }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center font-monospace fw-bold variance-cell {{ $vClass }}">
                                        @if($v === null)
                                            —
                                        @elseif($v > 0)
                                            +{{ $v }}
                                        @else
                                            {{ $v }}
                                        @endif
                                    </td>
                                    <td>
                                        @if($canEdit)
                                            <input type="text"
                                                   name="items[{{ $item->id }}][remarks]"
                                                   value="{{ old("items.{$item->id}.remarks", $item->remarks) }}"
                                                   class="form-control form-control-sm"
                                                   placeholder="Optional discrepancy note">
                                        @else
                                            <span class="text-muted">{{ $item->remarks ?: '—' }}</span>
                                        @endif
                                    </td>
                                    <td class="pe-3 text-center">
                                        @if($item->stockAdjustment)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace">
                                                {{ $item->stockAdjustment->adjustment_no }}
                                            </span>
                                        @elseif($v !== null && $v !== 0)
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Pending Approval</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if($canEdit)
                <div class="card-footer bg-light py-3 d-flex justify-content-between align-items-center">
                    <span class="small text-muted"><i class="bi bi-info-circle me-1"></i>Save physical counts before submitting for supervisor review.</span>
                    <button type="submit" class="btn btn-sm btn-success fw-bold px-4">
                        <i class="bi bi-save me-1"></i> Save Physical Count Entries
                    </button>
                </div>
            @endif
        </form>
    </div>

</div>

{{-- Approve & Reconcile Modal --}}
@if($canReview)
<div class="modal fade" id="approveCountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('pharmacy.inventory.counts.approve', $count) }}" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title fw-bold"><i class="bi bi-check2-all me-1"></i> Approve &amp; Reconcile Inventory Count</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <p class="small text-muted">
                    Approving <strong>{{ $count->count_no }}</strong> will automatically generate approved <strong>Inventory Correction</strong> Stock Adjustments and Stock Movement History entries for all <strong>{{ $count->discrepancy_count }}</strong> item(s) with non-zero variances.
                </p>
                <div class="mb-0">
                    <label class="form-label small fw-bold">Supervisor Review Notes</label>
                    <textarea name="review_notes" rows="3" class="form-control form-control-sm" placeholder="Optional supervisor audit remarks..."></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success btn-sm fw-bold px-3">Confirm Approval &amp; Reconcile</button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
document.querySelectorAll('.physical-qty-input').forEach(function (input) {
    input.addEventListener('input', function () {
        const sys  = parseInt(this.dataset.system || '0', 10);
        const cell = this.closest('tr')?.querySelector('.variance-cell');
        if (!cell) return;
        if (this.value === '') {
            cell.textContent = '—';
            cell.className = 'text-center font-monospace fw-bold variance-cell text-muted';
            return;
        }
        const phys = parseInt(this.value, 10);
        const diff = phys - sys;
        cell.textContent = diff > 0 ? '+' + diff : String(diff);
        cell.className = 'text-center font-monospace fw-bold variance-cell ' + (diff === 0 ? 'text-success' : (diff > 0 ? 'text-primary' : 'text-danger'));
    });
});
</script>
@endpush
@endsection
