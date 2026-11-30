@extends('layouts.app')

@section('title', "Product Details: [{$product->sku}] {$product->medication_name}")
@section('page-title', 'Product Details & Pricing')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.products.index') }}" class="text-decoration-none">Product Catalog</a></li>
    <li class="breadcrumb-item active">{{ $product->sku }}</li>
@endsection

@section('content')
<div class="container-fluid px-0">

    {{-- Top Alert Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-xs mb-3 d-flex align-items-center" role="alert">
            <i class="bi bi-check-circle-fill me-2 fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-xs mb-3" role="alert">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Please resolve the following errors:</div>
            <ul class="mb-0 small ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @php
        $activeSellingPrice = $product->getActiveSellingPrice();
        $activeCost         = $product->getActiveAcquisitionCost();
        $liveQty            = $liveStockItem ? (int) $liveStockItem->availableQuantity : 0;
        $latestAdj          = $product->priceAdjustments->first();
        $latestHistory      = $filteredHistories->first();
        $activeTab          = (request()->filled('history_from') || request()->filled('history_to') || request()->filled('history_status') || request('tab') === 'history') ? 'history' : 'overview';
    @endphp

    {{-- Dark Header Banner --}}
    <div class="card border-0 shadow-sm mb-4 bg-dark text-white rounded-3">
        <div class="card-body p-4 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <a href="{{ route('pharmacy.products.index') }}" class="btn btn-xs btn-outline-light">
                        <i class="bi bi-arrow-left me-1"></i>Back to Catalog
                    </a>
                    <span class="badge bg-light text-dark font-monospace">{{ $product->sku }}</span>
                    <span class="badge bg-secondary bg-opacity-50 text-white">{{ $product->category }}</span>
                    @php
                        $stBadge = match($product->status) {
                            'Active'                  => 'bg-success text-white',
                            'Pending Approval'        => 'bg-info text-white',
                            'Inactive / Discontinued' => 'bg-danger text-white',
                            default                   => 'bg-secondary text-white',
                        };
                    @endphp
                    <span class="badge {{ $stBadge }}">{{ $product->status }}</span>
                </div>
                <h4 class="fw-bold mb-0 text-white">{{ $product->medication_name }}</h4>
                <p class="text-white-50 small mb-0 mt-1">
                    Generic: <strong class="text-white">{{ $product->generic_name }}</strong> &bull;
                    Brand: <strong class="text-white">{{ $product->brand_name ?: 'Generic' }}</strong> &bull;
                    {{ $product->strength }} {{ $product->dosage_form }} ({{ $product->route_of_administration }})
                </p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @if(auth()->user()?->hasPermission('pms.products.update'))
                    <button type="button" class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#editProductModal">
                        <i class="bi bi-pencil-square me-1"></i>Edit Product &amp; Cost
                    </button>
                @endif
                @if(auth()->user()?->hasPermission('pms.pricing.request'))
                    <button type="button" class="btn btn-sm btn-success fw-semibold" data-bs-toggle="modal" data-bs-target="#changePriceModal">
                        <i class="bi bi-tags me-1"></i>Change Price
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Inventory Navigation Bar --}}
    @include('pharmacy.inventory._subnav')

    {{-- Section Tabs inside Product Details --}}
    <ul class="nav nav-tabs mb-4" id="productDetailTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'overview' ? 'active fw-semibold' : '' }}" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview-pane" type="button" role="tab">
                <i class="bi bi-card-list me-1"></i> Product Overview &amp; Pricing Management
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'history' ? 'active fw-semibold' : '' }}" id="history-tab" data-bs-toggle="tab" data-bs-target="#history-pane" type="button" role="tab">
                <i class="bi bi-clock-history me-1"></i> Price Change History
                <span class="badge bg-secondary-subtle text-secondary ms-1">{{ $filteredHistories->count() }}</span>
            </button>
        </li>
    </ul>

    <div class="tab-content" id="productDetailTabsContent">

        {{-- ═══════════════════════ TAB 1: OVERVIEW & PRICING ═══════════════════════ --}}
        <div class="tab-pane fade {{ $activeTab === 'overview' ? 'show active' : '' }}" id="overview-pane" role="tabpanel">
            <div class="row g-4">
                {{-- Left Column: Pricing Management + Workflow + Specifications --}}
                <div class="col-12 col-xl-8">

                    {{-- Integrated Pricing Management Section --}}
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <h6 class="fw-bold mb-0"><i class="bi bi-cash-stack me-2 text-success"></i>Integrated Product Pricing Management</h6>
                                <div class="small text-muted">Acquisition cost and approved selling price are tracked separately. Changing acquisition cost never alters selling price.</div>
                            </div>
                            @if(auth()->user()?->hasPermission('pms.pricing.request'))
                                <button type="button" class="btn btn-sm btn-success fw-semibold" data-bs-toggle="modal" data-bs-target="#changePriceModal">
                                    <i class="bi bi-tags me-1"></i>Change Price
                                </button>
                            @endif
                        </div>
                        <div class="card-body">
                            {{-- Clear Acquisition Cost vs Selling Price Comparison Table --}}
                            <div class="table-responsive mb-3">
                                <table class="table table-bordered align-middle mb-0 small">
                                    <thead class="table-light text-uppercase text-secondary">
                                        <tr>
                                            <th>Pricing Field</th>
                                            <th class="text-end">Amount / Value</th>
                                            <th>Governance Rule</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="fw-semibold">Acquisition Cost</td>
                                            <td class="text-end font-monospace fw-bold fs-6">₱{{ number_format($activeCost, 2) }}</td>
                                            <td class="text-muted">Supplier purchase cost; may be updated independently without changing selling price.</td>
                                        </tr>
                                        <tr class="table-success-subtle">
                                            <td class="fw-semibold text-success">Current Approved Selling Price (POS)</td>
                                            <td class="text-end font-monospace fw-bold fs-5 text-success">₱{{ number_format($activeSellingPrice, 2) }}</td>
                                            <td class="text-muted">Active unit price used by POS checkout when product is Active.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold">Proposed Selling Price</td>
                                            <td class="text-end font-monospace fw-bold text-primary">
                                                @if((float)$product->proposed_selling_price > 0)
                                                    ₱{{ number_format((float)$product->proposed_selling_price, 2) }}
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td class="text-muted">Takes effect only after Hospital Approval, Super Admin implementation, and effective date.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            {{-- Complete Pricing Metadata Grid --}}
                            <div class="row g-3 small bg-light p-3 rounded border">
                                <div class="col-6 col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold">Approval Status</div>
                                    <div class="mt-1">
                                        @php
                                            $prBadge = match($product->pricing_status) {
                                                'Active'           => 'bg-success text-white',
                                                'Pending Approval' => 'bg-warning text-dark',
                                                'Approved'         => 'bg-info text-white',
                                                'Scheduled'        => 'bg-primary text-white',
                                                'Rejected'         => 'bg-danger text-white',
                                                default            => 'bg-secondary text-white',
                                            };
                                        @endphp
                                        <span class="badge {{ $prBadge }}">{{ $product->pricing_status }}</span>
                                    </div>
                                </div>
                                <div class="col-6 col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold">Approval Reference</div>
                                    <div class="font-monospace fw-semibold">{{ $latestAdj?->approval_reference_no ?: ($latestHistory?->approval_reference ?: '—') }}</div>
                                </div>
                                <div class="col-6 col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold">Supporting Approval Doc</div>
                                    <div>{{ $latestAdj?->approval_document_ref ?: ($latestAdj?->supporting_document_ref ?: '—') }}</div>
                                </div>
                                <div class="col-6 col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold">Approved By</div>
                                    <div class="fw-medium">{{ $latestAdj?->approver_name ?: ($latestHistory?->approved_by_name ?: '—') }}</div>
                                    @if($latestAdj?->approver_position)
                                        <div class="text-muted">{{ $latestAdj->approver_position }}</div>
                                    @endif
                                </div>
                                <div class="col-6 col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold">Implemented By</div>
                                    <div class="fw-medium">{{ $latestAdj?->implementedByUser?->name ?: ($latestHistory?->implementedByUser?->name ?: '—') }}</div>
                                    @if($latestAdj?->implemented_at)
                                        <div class="text-muted">{{ $latestAdj->implemented_at->format('Y-m-d H:i') }}</div>
                                    @endif
                                </div>
                                <div class="col-6 col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold">Effective Date / Last Update</div>
                                    <div class="font-monospace fw-semibold">
                                        {{ ($latestAdj?->effective_date ?? $product->price_effective_date)?->format('Y-m-d') ?: 'Not Yet Effective' }}
                                    </div>
                                    <div class="text-muted">Updated: {{ $product->updated_at?->format('Y-m-d H:i') }}</div>
                                </div>
                                <div class="col-12">
                                    <div class="text-muted text-uppercase fw-semibold">Price Change Reason</div>
                                    <div>{{ $latestAdj?->reason ?: ($latestHistory?->change_reason ?: 'Initial formulary price') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Price Adjustment Approval & Implementation Queue for this Product --}}
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="fw-bold mb-0"><i class="bi bi-list-check me-2 text-success"></i>Price Change Requests &amp; Approval Workflow</h6>
                                <div class="small text-muted">Step 1: Pharmacy Request &rarr; Step 2: Hospital Approval &rarr; Step 3: DTCS Super Admin Implementation.</div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light text-uppercase text-secondary">
                                    <tr>
                                        <th>Request No.</th>
                                        <th class="text-end">Current &rarr; Proposed</th>
                                        <th>Reason &amp; Requester</th>
                                        <th>Hospital Approval</th>
                                        <th>Effective / Implemented</th>
                                        <th>Status</th>
                                        <th class="text-end">Workflow Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($product->priceAdjustments as $adj)
                                        <tr>
                                            <td class="font-monospace fw-bold">{{ $adj->request_no }}</td>
                                            <td class="text-end font-monospace">
                                                ₱{{ number_format((float)$adj->current_selling_price, 2) }} &rarr;
                                                <strong class="text-primary">₱{{ number_format((float)$adj->proposed_selling_price, 2) }}</strong>
                                            </td>
                                            <td>
                                                <div>{{ $adj->reason }}</div>
                                                <div class="text-muted">By: {{ $adj->requestedByUser?->name ?: 'Staff' }} ({{ $adj->requested_at?->format('Y-m-d') }})</div>
                                            </td>
                                            <td>
                                                @if($adj->approval_reference_no)
                                                    <div class="font-monospace text-success fw-semibold">{{ $adj->approval_reference_no }}</div>
                                                    <div>{{ $adj->approver_name }} ({{ $adj->approver_position }})</div>
                                                @elseif($adj->status === 'Rejected')
                                                    <span class="text-danger">{{ $adj->approval_remarks }}</span>
                                                @else
                                                    <span class="text-muted">Awaiting paper approval</span>
                                                @endif
                                            </td>
                                            <td class="font-monospace">
                                                <div>Eff: {{ ($adj->effective_date ?: $adj->requested_effective_date)?->format('Y-m-d') }}</div>
                                                @if($adj->implementedByUser)
                                                    <div class="text-muted font-sans-serif">Impl: {{ $adj->implementedByUser->name }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                @php
                                                    $aBadge = match($adj->status) {
                                                        'Active'                  => 'bg-success text-white',
                                                        'Scheduled'               => 'bg-primary text-white',
                                                        'Approved'                => 'bg-info text-white',
                                                        'Pending Approval'        => 'bg-warning text-dark',
                                                        'Rejected'                => 'bg-danger text-white',
                                                        default                   => 'bg-secondary text-white',
                                                    };
                                                @endphp
                                                <span class="badge {{ $aBadge }}">{{ $adj->status }}</span>
                                            </td>
                                            <td class="text-end">
                                                @if($adj->status === 'Pending Approval' && auth()->user()?->hasPermission('pms.pricing.approve') && !auth()->user()?->isSuperAdmin())
                                                    @if((int)$adj->requested_by !== (int)auth()->id())
                                                        <button type="button" class="btn btn-xs btn-success fw-semibold" data-bs-toggle="modal" data-bs-target="#approveAdjModal{{ $adj->id }}">
                                                            Approve
                                                        </button>
                                                        <button type="button" class="btn btn-xs btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectAdjModal{{ $adj->id }}">
                                                            Reject
                                                        </button>
                                                    @else
                                                        <span class="badge bg-light text-secondary border">Requires Separate Approver</span>
                                                    @endif
                                                @elseif($adj->status === 'Approved' && auth()->user()?->isSuperAdmin() && auth()->user()?->hasPermission('pms.pricing.implement'))
                                                    <button type="button" class="btn btn-xs btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#implementAdjModal{{ $adj->id }}">
                                                        Implement Approved Price
                                                    </button>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                        </tr>

                                        {{-- Step 2 Modal: Record Hospital Approval --}}
                                        @if($adj->status === 'Pending Approval' && auth()->user()?->hasPermission('pms.pricing.approve') && !auth()->user()?->isSuperAdmin())
                                            <div class="modal fade" id="approveAdjModal{{ $adj->id }}" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <form method="POST" action="{{ route('pharmacy.products.pricing.approve', $adj->id) }}" class="modal-content">
                                                        @csrf
                                                        @method('PATCH')
                                                        <div class="modal-header bg-light">
                                                            <h6 class="modal-title fw-bold">Step 2: Record Hospital Paper Approval ({{ $adj->request_no }})</h6>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="mb-2">
                                                                <label class="form-label small fw-semibold">Approval Reference Number <span class="text-danger">*</span></label>
                                                                <input type="text" name="approval_reference_no" class="form-control form-control-sm font-monospace" placeholder="e.g. MEMO-PMS-2026-019" required>
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="form-label small fw-semibold">Approving Authority Name <span class="text-danger">*</span></label>
                                                                <input type="text" name="approver_name" class="form-control form-control-sm" placeholder="e.g. Dr. Roberto Santos, MHA" required>
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="form-label small fw-semibold">Approving Authority Position <span class="text-danger">*</span></label>
                                                                <input type="text" name="approver_position" class="form-control form-control-sm" placeholder="e.g. Hospital Medical Director" required>
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="form-label small fw-semibold">Approval Date <span class="text-danger">*</span></label>
                                                                <input type="date" name="approval_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required>
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="form-label small fw-semibold">Supporting Approval Document Ref</label>
                                                                <input type="text" name="approval_document_ref" class="form-control form-control-sm" placeholder="e.g. Signed Pricing Board Resolution">
                                                            </div>
                                                            <div class="mb-0">
                                                                <label class="form-label small fw-semibold">Remarks</label>
                                                                <textarea name="approval_remarks" rows="2" class="form-control form-control-sm"></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer bg-light">
                                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-sm btn-success fw-semibold">Confirm Hospital Approval</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>

                                            <div class="modal fade" id="rejectAdjModal{{ $adj->id }}" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <form method="POST" action="{{ route('pharmacy.products.pricing.reject', $adj->id) }}" class="modal-content">
                                                        @csrf
                                                        @method('PATCH')
                                                        <div class="modal-header bg-light">
                                                            <h6 class="modal-title fw-bold text-danger">Reject Price Change Request ({{ $adj->request_no }})</h6>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <label class="form-label small fw-semibold">Rejection Reason <span class="text-danger">*</span></label>
                                                            <textarea name="approval_remarks" rows="3" class="form-control form-control-sm" required></textarea>
                                                        </div>
                                                        <div class="modal-footer bg-light">
                                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-sm btn-danger fw-semibold">Reject Request</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        @endif

                                        {{-- Step 3 Modal: DTCS Super Admin Implementation --}}
                                        @if($adj->status === 'Approved' && auth()->user()?->isSuperAdmin() && auth()->user()?->hasPermission('pms.pricing.implement'))
                                            <div class="modal fade" id="implementAdjModal{{ $adj->id }}" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <form method="POST" action="{{ route('pharmacy.products.pricing.implement', $adj->id) }}" class="modal-content">
                                                        @csrf
                                                        @method('PATCH')
                                                        <div class="modal-header bg-light">
                                                            <h6 class="modal-title fw-bold">Step 3: Implement Approved Price ({{ $adj->request_no }})</h6>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="p-2 bg-light rounded border small mb-3">
                                                                <div><strong>Proposed Selling Price:</strong> ₱{{ number_format((float)$adj->proposed_selling_price, 2) }}</div>
                                                                <div><strong>Hospital Approval Ref:</strong> <span class="font-monospace">{{ $adj->approval_reference_no }}</span></div>
                                                                <div><strong>Approving Authority:</strong> {{ $adj->approver_name }} ({{ $adj->approver_position }})</div>
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="form-label small fw-semibold">Effective Date <span class="text-danger">*</span></label>
                                                                <input type="date" name="effective_date" value="{{ $adj->requested_effective_date?->format('Y-m-d') ?: now()->toDateString() }}" class="form-control form-control-sm" required>
                                                                <div class="form-text small">If today or earlier, activates immediately in POS. If future-dated, remains Scheduled until that date.</div>
                                                            </div>
                                                            <div class="mb-0">
                                                                <label class="form-label small fw-semibold">Implementation Remarks</label>
                                                                <textarea name="implementation_remarks" rows="2" class="form-control form-control-sm"></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer bg-light">
                                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-sm btn-primary fw-semibold">Implement Price in System</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        @endif
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">No price change requests submitted for this product yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Product Specifications Card --}}
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0"><i class="bi bi-card-list me-2 text-success"></i>Product Identification &amp; Medication Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="row g-3 small">
                                <div class="col-6 col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold">Product ID / SKU</div>
                                    <div class="fw-bold font-monospace fs-6">{{ $product->sku }}</div>
                                </div>
                                <div class="col-6 col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold">Generic Name</div>
                                    <div class="fw-semibold">{{ $product->generic_name }}</div>
                                </div>
                                <div class="col-6 col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold">Brand Name</div>
                                    <div class="fw-semibold">{{ $product->brand_name ?: 'Generic' }}</div>
                                </div>

                                <div class="col-6 col-md-3">
                                    <div class="text-muted text-uppercase fw-semibold">Category</div>
                                    <div>{{ $product->category }}</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted text-uppercase fw-semibold">Manufacturer</div>
                                    <div>{{ $product->manufacturer ?: '—' }}</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted text-uppercase fw-semibold">Supplier</div>
                                    <div>{{ $product->supplier ?: '—' }}</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted text-uppercase fw-semibold">Strength</div>
                                    <div class="fw-semibold">{{ $product->strength ?: '—' }}</div>
                                </div>

                                <div class="col-6 col-md-3">
                                    <div class="text-muted text-uppercase fw-semibold">Dosage Form</div>
                                    <div>{{ $product->dosage_form ?: '—' }}</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted text-uppercase fw-semibold">Route of Admin</div>
                                    <div>{{ $product->route_of_administration ?: '—' }}</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted text-uppercase fw-semibold">Unit of Measure</div>
                                    <div>{{ $product->unit }}</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted text-uppercase fw-semibold">Packaging Info</div>
                                    <div>{{ $product->packaging_type }} ({{ $product->pack_size }})</div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="text-muted text-uppercase fw-semibold">Storage Requirements</div>
                                    <div>{{ $product->storage_requirements ?: 'Standard room temperature' }}</div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="text-muted text-uppercase fw-semibold">Inventory Thresholds</div>
                                    <div>Min Stock: <strong>{{ $product->min_stock_level }}</strong> &bull; Reorder Level: <strong>{{ $product->reorder_level }}</strong> ({{ $product->stock_tracking_unit ?: $product->unit }})</div>
                                </div>
                                @if($product->description)
                                    <div class="col-12">
                                        <div class="text-muted text-uppercase fw-semibold">Description</div>
                                        <div class="p-2 bg-light rounded border">{{ $product->description }}</div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right Column: Stock Snapshot + Product Status Activation --}}
                <div class="col-12 col-xl-4">
                    {{-- Read-only Stock Monitoring Snapshot --}}
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                            <h6 class="fw-bold mb-0"><i class="bi bi-boxes me-2 text-success"></i>Stock Monitoring Snapshot</h6>
                            <a href="{{ route('pharmacy.inventory.items', ['search' => $product->sku]) }}" class="btn btn-xs btn-outline-success">
                                Open Stock Monitoring &rarr;
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="p-3 bg-light rounded border mb-3">
                                <div class="small text-muted text-uppercase fw-semibold">Available Quantity</div>
                                <div class="fs-3 fw-bold {{ $liveQty > 0 ? 'text-success' : 'text-danger' }}">
                                    {{ number_format($liveQty) }} <span class="fs-6 fw-normal text-secondary">{{ $product->stock_tracking_unit ?: $product->unit }}</span>
                                </div>
                                <div class="small text-muted mt-1">
                                    Stock receiving, purchase orders, counts, and adjustments remain managed in their dedicated Inventory pages.
                                </div>
                            </div>
                            <div class="d-flex justify-content-between small border-bottom pb-2 mb-2">
                                <span class="text-muted">Active Lot / Batch:</span>
                                <span class="font-monospace fw-semibold">{{ $liveStockItem?->lotNumber ?: 'PENDING-BATCH' }}</span>
                            </div>
                            <div class="d-flex justify-content-between small">
                                <span class="text-muted">Expiration Date:</span>
                                <span class="font-monospace fw-semibold">{{ $liveStockItem?->expiryDate ?: '—' }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Product Status Activation / Deactivation --}}
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0"><i class="bi bi-toggle-on me-2 text-success"></i>Product Activation Status</h6>
                        </div>
                        <div class="card-body">
                            <div class="small text-muted mb-3">
                                Only <strong>Active</strong> products with an approved selling price appear as sellable items in Pharmacy POS.
                            </div>

                            @if(auth()->user()?->hasPermission('pms.products.activate') || auth()->user()?->hasPermission('pms.products.update'))
                                <form method="POST" action="{{ route('pharmacy.products.status', $product->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Product Status</label>
                                        <select name="status" class="form-select form-select-sm" required>
                                            @foreach(['Draft', 'Pending Approval', 'Active', 'Inactive / Discontinued'] as $stOpt)
                                                <option value="{{ $stOpt }}" {{ $product->status === $stOpt ? 'selected' : '' }}>{{ $stOpt }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold mb-1">Deactivation Reason (if deactivating)</label>
                                        <input type="text" name="deactivation_reason" value="{{ old('deactivation_reason', $product->deactivation_reason) }}" class="form-control form-control-sm" placeholder="Reason for discontinuing or deactivating...">
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-success w-100 fw-semibold">
                                        <i class="bi bi-arrow-repeat me-1"></i>Update Product Status
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════ TAB 2: PRICE CHANGE HISTORY ═══════════════════════ --}}
        <div class="tab-pane fade {{ $activeTab === 'history' ? 'show active' : '' }}" id="history-pane" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-success"></i>Price Change History — {{ $product->medication_name }} ({{ $product->sku }})</h6>
                            <div class="small text-muted">Immutable audit trail. Completed price history records cannot be modified or deleted through product editing.</div>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('pharmacy.products.show', $product->id) }}" class="row g-2 align-items-end">
                        <input type="hidden" name="tab" value="history">
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold text-secondary mb-1">Effective From</label>
                            <input type="date" name="history_from" value="{{ request('history_from') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold text-secondary mb-1">Effective To</label>
                            <input type="date" name="history_to" value="{{ request('history_to') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold text-secondary mb-1">Change Status</label>
                            <select name="history_status" class="form-select form-select-sm">
                                <option value="">All Statuses</option>
                                @foreach(['Active', 'Scheduled', 'Superseded / Historical'] as $hs)
                                    <option value="{{ $hs }}" {{ request('history_status') === $hs ? 'selected' : '' }}>{{ $hs }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3 d-flex gap-1">
                            <button type="submit" class="btn btn-sm btn-success w-100">Filter History</button>
                            <a href="{{ route('pharmacy.products.show', ['product' => $product->id, 'tab' => 'history']) }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                        </div>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-uppercase text-secondary">
                            <tr>
                                <th>Change Ref</th>
                                <th class="text-end">Prev Selling Price</th>
                                <th class="text-end">New Selling Price</th>
                                <th class="text-end">Prev Acq Cost</th>
                                <th class="text-end">New Acq Cost</th>
                                <th>Reason for Change</th>
                                <th>Requesting User</th>
                                <th>Approving Authority</th>
                                <th>Approval Reference</th>
                                <th>Implementing User</th>
                                <th>Effective Date</th>
                                <th>Implementation Date</th>
                                <th>Change Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($filteredHistories as $hist)
                                <tr>
                                    <td class="font-monospace fw-bold">{{ $hist->change_ref_no }}</td>
                                    <td class="text-end font-monospace">₱{{ number_format((float)$hist->previous_selling_price, 2) }}</td>
                                    <td class="text-end font-monospace fw-bold text-success">₱{{ number_format((float)$hist->new_selling_price, 2) }}</td>
                                    <td class="text-end font-monospace">₱{{ number_format((float)$hist->previous_acquisition_cost, 2) }}</td>
                                    <td class="text-end font-monospace">₱{{ number_format((float)$hist->new_acquisition_cost, 2) }}</td>
                                    <td>{{ $hist->change_reason }}</td>
                                    <td>{{ $hist->adjustment?->requestedByUser?->name ?: 'System Baseline' }}</td>
                                    <td>
                                        <div class="fw-medium">{{ $hist->approved_by_name }}</div>
                                        @if($hist->approved_by_position)
                                            <div class="text-muted" style="font-size:0.75rem;">{{ $hist->approved_by_position }}</div>
                                        @endif
                                    </td>
                                    <td class="font-monospace fw-semibold">{{ $hist->approval_reference }}</td>
                                    <td>{{ $hist->implementedByUser?->name ?: 'System Baseline' }}</td>
                                    <td class="font-monospace fw-semibold">{{ $hist->effective_date?->format('Y-m-d') ?: '—' }}</td>
                                    <td class="font-monospace">{{ ($hist->adjustment?->implemented_at ?? $hist->created_at)?->format('Y-m-d H:i') ?: '—' }}</td>
                                    <td>
                                        <span class="badge {{ $hist->change_status === 'Active' ? 'bg-success' : ($hist->change_status === 'Scheduled' ? 'bg-primary' : 'bg-secondary') }}">
                                            {{ $hist->change_status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="13" class="text-center py-4 text-muted">No price history records matched your filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Edit Product & Independent Acquisition Cost Modal --}}
@if(auth()->user()?->hasPermission('pms.products.update'))
<div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('pharmacy.products.update', $product->id) }}" class="modal-content">
            @csrf
            @method('PATCH')
            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Edit Product &amp; Acquisition Cost: {{ $product->sku }}</h5>
                    <div class="small text-muted">Updating acquisition cost or product metadata never changes the approved selling price (₱{{ number_format($activeSellingPrice, 2) }}).</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">SKU / Item Code</label>
                        <input type="text" name="sku" value="{{ $product->sku }}" class="form-control form-control-sm font-monospace bg-light" readonly>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Display Medication Name <span class="text-danger">*</span></label>
                        <input type="text" name="medication_name" value="{{ $product->medication_name }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Generic Name <span class="text-danger">*</span></label>
                        <input type="text" name="generic_name" value="{{ $product->generic_name }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Brand Name</label>
                        <input type="text" name="brand_name" value="{{ $product->brand_name }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                        <input type="text" name="category" value="{{ $product->category }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Acquisition Cost (₱)</label>
                        <input type="number" step="0.01" min="0" name="acquisition_cost" value="{{ number_format((float)$activeCost, 2, '.', '') }}" class="form-control form-control-sm font-monospace">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Manufacturer</label>
                        <input type="text" name="manufacturer" value="{{ $product->manufacturer }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Supplier</label>
                        <input type="text" name="supplier" value="{{ $product->supplier }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Strength <span class="text-danger">*</span></label>
                        <input type="text" name="strength" value="{{ $product->strength }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Dosage Form <span class="text-danger">*</span></label>
                        <input type="text" name="dosage_form" value="{{ $product->dosage_form }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Route <span class="text-danger">*</span></label>
                        <input type="text" name="route_of_administration" value="{{ $product->route_of_administration }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Unit <span class="text-danger">*</span></label>
                        <input type="text" name="unit" value="{{ $product->unit }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Packaging Type</label>
                        <input type="text" name="packaging_type" value="{{ $product->packaging_type }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Pack Size</label>
                        <input type="text" name="pack_size" value="{{ $product->pack_size }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Min Stock <span class="text-danger">*</span></label>
                        <input type="number" name="min_stock_level" value="{{ $product->min_stock_level }}" min="0" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Reorder <span class="text-danger">*</span></label>
                        <input type="number" name="reorder_level" value="{{ $product->reorder_level }}" min="0" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Storage Requirements</label>
                        <input type="text" name="storage_requirements" value="{{ $product->storage_requirements }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Description</label>
                        <textarea name="description" rows="2" class="form-control form-control-sm">{{ $product->description }}</textarea>
                    </div>
                    <input type="hidden" name="requires_batch_tracking" value="1">
                    <input type="hidden" name="requires_expiration_tracking" value="1">
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-success fw-semibold">Save Product Updates</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Step 1: Change Price Modal --}}
@if(auth()->user()?->hasPermission('pms.pricing.request'))
<div class="modal fade" id="changePriceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('pharmacy.products.pricing.request', $product->id) }}" class="modal-content">
            @csrf
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold"><i class="bi bi-tags me-2 text-success"></i>Change Price Request — {{ $product->sku }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="p-3 bg-light rounded border small mb-3">
                    <div><strong>Product:</strong> {{ $product->medication_name }}</div>
                    <div class="mt-1"><strong>Current Acquisition Cost:</strong> ₱{{ number_format($activeCost, 2) }}</div>
                    <div><strong>Current Approved Selling Price:</strong> <span class="text-success fw-bold fs-6">₱{{ number_format($activeSellingPrice, 2) }}</span></div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Proposed Selling Price (₱) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="proposed_selling_price" value="{{ number_format((float)$product->proposed_selling_price ?: $activeSellingPrice, 2, '.', '') }}" class="form-control form-control-sm font-monospace" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Proposed Effective Date <span class="text-danger">*</span></label>
                    <input type="date" name="requested_effective_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Reason for Price Change <span class="text-danger">*</span></label>
                    <textarea name="reason" rows="2" class="form-control form-control-sm" placeholder="Explain supplier cost update, formulary revision, or initial pricing approval..." required></textarea>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Supporting Document Reference (Optional)</label>
                    <input type="text" name="supporting_document_ref" class="form-control form-control-sm" placeholder="e.g. Supplier Invoice #INV-2026-8841">
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-success fw-semibold">Submit Price Change Request</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
