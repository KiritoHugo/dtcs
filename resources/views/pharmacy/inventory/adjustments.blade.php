@extends('layouts.app')

@section('title', 'Pharmacy Stock Adjustments')
@section('page-title', 'Stock Adjustments')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.inventory.items') }}" class="text-decoration-none">Stock Management</a></li>
    <li class="breadcrumb-item active">Stock Adjustments</li>
@endsection

@section('content')
<div class="container-fluid px-0">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-xs mb-3 d-flex align-items-center" role="alert">
            <i class="bi bi-check-circle-fill me-2 fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-xs mb-3 d-flex align-items-center" role="alert">
            <i class="bi bi-exclamation-octagon-fill me-2 fs-5"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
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

    {{-- Header Card --}}
    <div class="card border-0 shadow-sm mb-4 bg-dark text-white rounded-3">
        <div class="card-body p-4 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-primary bg-opacity-25 p-3 rounded-3 fs-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                    <i class="bi bi-sliders text-white"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-0 text-white">Stock Adjustments &amp; Approval Queue</h4>
                    <p class="text-white-50 small mb-0 mt-1">
                        Controlled inventory adjustments (Increase, Decrease, Expired, Damaged, Inventory Correction) with mandatory reason, negative-stock protection, supervisor approval, and movement logging.
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                @if(auth()->user()?->hasPermission('pms.adjustments.create'))
                    <button type="button" class="btn btn-sm btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#newAdjustmentModal">
                        <i class="bi bi-plus-circle me-1"></i> New Stock Adjustment
                    </button>
                @endif
                <a href="{{ route('pharmacy.inventory.movements') }}" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-arrow-left-right me-1"></i> Movement History
                </a>
            </div>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">Total Adjustments</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($stats['total']) }}</div>
                    <div class="small text-muted">Audited ledger entries</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">Pending Approval</div>
                    <div class="fs-4 fw-bold text-warning-emphasis mt-1">{{ number_format($stats['pending_approval']) }}</div>
                    <div class="small text-muted">Awaiting supervisor sign-off</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">Approved &amp; Completed</div>
                    <div class="fs-4 fw-bold text-success mt-1">{{ number_format($stats['completed']) }}</div>
                    <div class="small text-muted">Posted to batches &amp; ledger</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">Rejected</div>
                    <div class="fs-4 fw-bold text-danger mt-1">{{ number_format($stats['rejected']) }}</div>
                    <div class="small text-muted">Declined without stock change</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Stock Adjustment Table --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
            <div>
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="bi bi-journal-check me-2 text-primary"></i>Stock Adjustment Ledger
                </h6>
                <p class="text-muted small mb-0">Showing {{ $adjustments->firstItem() ?? 0 }}–{{ $adjustments->lastItem() ?? 0 }} of {{ $adjustments->total() }} entries</p>
            </div>
            <form method="GET" action="{{ route('pharmacy.inventory.adjustments') }}" class="d-flex gap-2 flex-wrap">
                <input type="text" name="search" class="form-control form-control-sm" style="width: 190px;" value="{{ request('search') }}" placeholder="Search ADJ-..., medicine...">
                <select name="adjustment_type" class="form-select form-select-sm" style="width: 155px;" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    @foreach($workflowTypes as $wt)
                        <option value="{{ $wt }}" {{ request('adjustment_type') === $wt ? 'selected' : '' }}>{{ $wt }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-select form-select-sm" style="width: 145px;" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-dark"><i class="bi bi-funnel"></i></button>
                <a href="{{ route('pharmacy.inventory.adjustments') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted text-uppercase">
                        <tr>
                            <th class="ps-3">Adjustment No.</th>
                            <th>Medicine</th>
                            <th>Type</th>
                            <th class="text-center">Qty Delta</th>
                            <th>Reason &amp; Doc Ref</th>
                            <th class="text-center">Status</th>
                            <th>Requested / Approved By</th>
                            <th class="text-end pe-3">Review Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adjustments as $adj)
                            @php
                                $delta = (int) $adj->quantity_delta;
                                $st = $adj->status ?: 'Completed';
                                $stBadge = match($st) {
                                    'Pending Approval' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                    'Approved',
                                    'Completed'        => 'bg-success-subtle text-success border-success-subtle',
                                    'Rejected'         => 'bg-danger-subtle text-danger border-danger-subtle',
                                    default            => 'bg-light text-dark border',
                                };
                                $canApproveThis = $st === 'Pending Approval'
                                    && auth()->user()?->hasPermission('pms.adjustments.approve')
                                    && ((int) $adj->adjusted_by !== (int) auth()->id() || auth()->user()?->isSuperAdmin());
                            @endphp
                            <tr>
                                <td class="ps-3 font-monospace fw-bold text-secondary">
                                    {{ $adj->adjustment_no }}
                                    <span class="d-block text-muted fw-normal" style="font-size: 0.7rem;">{{ $adj->adjusted_at?->format('M d, Y H:i') }}</span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $adj->medication_name }}</div>
                                    <span class="font-monospace text-muted">{{ $adj->medicine_code ?? 'N/A' }} &bull; Lot: {{ $adj->lot_number ?? 'N/A' }}</span>
                                </td>
                                <td><span class="badge bg-light text-secondary border">{{ $adj->adjustment_type }}</span></td>
                                <td class="text-center font-monospace fw-bold {{ $delta > 0 ? 'text-success' : ($delta < 0 ? 'text-danger' : 'text-muted') }}">
                                    {{ $delta > 0 ? "+{$delta}" : $delta }}
                                    <span class="d-block text-muted fw-normal" style="font-size: 0.7rem;">{{ $adj->previous_quantity }} → {{ $adj->new_quantity }}</span>
                                </td>
                                <td style="max-width: 240px;">
                                    <div class="text-dark">{{ $adj->reason }}</div>
                                    @if($adj->supporting_document_ref)
                                        <span class="font-monospace text-muted">Ref: {{ $adj->supporting_document_ref }}</span>
                                    @endif
                                    @if($adj->rejection_reason)
                                        <div class="text-danger mt-1">Rejected: {{ $adj->rejection_reason }}</div>
                                    @endif
                                </td>
                                <td class="text-center"><span class="badge border {{ $stBadge }}">{{ $st }}</span></td>
                                <td>
                                    <div>Req: <strong>{{ $adj->adjustedBy?->name ?? 'Pharmacist' }}</strong></div>
                                    @if($adj->approvedByUser)
                                        <div class="text-success">Appr: {{ $adj->approvedByUser->name }}</div>
                                    @elseif($adj->reviewedByUser && $st === 'Rejected')
                                        <div class="text-danger">Rev: {{ $adj->reviewedByUser->name }}</div>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    @if($canApproveThis)
                                        <div class="d-inline-flex gap-1">
                                            <form method="POST" action="{{ route('pharmacy.inventory.adjustments.approve', $adj) }}"
                                                  onsubmit="return confirm('Approve and apply this stock adjustment to live inventory?');">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-success py-0 px-2 fw-semibold">Approve</button>
                                            </form>
                                            <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2"
                                                    data-bs-toggle="modal" data-bs-target="#rejectAdjModal{{ $adj->id }}">
                                                Reject
                                            </button>
                                        </div>

                                        <div class="modal fade text-start" id="rejectAdjModal{{ $adj->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered modal-sm">
                                                <form method="POST" action="{{ route('pharmacy.inventory.adjustments.reject', $adj) }}" class="modal-content">
                                                    @csrf
                                                    <div class="modal-header bg-danger text-white py-2">
                                                        <h6 class="modal-title fw-bold">Reject {{ $adj->adjustment_no }}</h6>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body p-3">
                                                        <label class="form-label small fw-bold">Rejection Reason <span class="text-danger">*</span></label>
                                                        <textarea name="rejection_reason" rows="3" class="form-control form-control-sm" required minlength="5" placeholder="Explain rejection..."></textarea>
                                                    </div>
                                                    <div class="modal-footer py-2">
                                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-danger btn-sm">Confirm Reject</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">No stock adjustments recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($adjustments->hasPages())
            <div class="card-footer bg-white py-2">{{ $adjustments->links() }}</div>
        @endif
    </div>

</div>

{{-- New Stock Adjustment Request Modal --}}
@if(auth()->user()?->hasPermission('pms.adjustments.create'))
<div class="modal fade" id="newAdjustmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('pharmacy.inventory.adjustments.store') }}" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold"><i class="bi bi-sliders me-1"></i> Submit Stock Adjustment Request</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Select Product <span class="text-danger">*</span></label>
                    <select name="pharmacy_product_id" class="form-select form-select-sm" required>
                        <option value="">-- Choose Registered Product --</option>
                        @foreach($products as $prod)
                            @php
                                $liveQty = $prod->inventoryBatches
                                    ->filter(fn ($b) => ! in_array($b->batch_status, ['Quarantined', 'Expired'], true) && $b->expiry_date && $b->expiry_date->format('Y-m-d') > date('Y-m-d'))
                                    ->sum('quantity_on_hand');
                            @endphp
                            <option value="{{ $prod->id }}">
                                [{{ $prod->sku }}] {{ $prod->medication_name }} (Sellable Stock: {{ $liveQty }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Adjustment Type <span class="text-danger">*</span></label>
                        <select name="adjustment_type" class="form-select form-select-sm" required>
                            @foreach($workflowTypes as $wt)
                                <option value="{{ $wt }}">{{ $wt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Quantity <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" class="form-control form-control-sm" min="1" required placeholder="Positive units">
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Batch / Lot Number</label>
                        <input type="text" name="lot_number" class="form-control form-control-sm" placeholder="Optional lot ref">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Expiry Date (for Increase)</label>
                        <input type="date" name="expiry_date" class="form-control form-control-sm">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Supporting Document / Incident Ref</label>
                    <input type="text" name="supporting_document_ref" class="form-control form-control-sm" placeholder="e.g. INC-2026-014 / Memo Ref">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Mandatory Reason <span class="text-danger">*</span></label>
                    <textarea name="reason" rows="2" class="form-control form-control-sm" required minlength="5"
                              placeholder="Provide a clear reason for this stock adjustment..."></textarea>
                </div>

                <div class="alert alert-info border-0 small py-2 mb-0">
                    <i class="bi bi-shield-check me-1"></i>
                    Adjustments are saved as <strong>Pending Approval</strong> and require supervisor approval before updating Pharmacy stock balances.
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success btn-sm px-4 fw-bold">Submit for Approval</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
