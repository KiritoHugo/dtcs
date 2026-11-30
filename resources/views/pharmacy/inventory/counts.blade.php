@extends('layouts.app')

@section('title', 'Pharmacy Inventory Counts')
@section('page-title', 'Inventory Counts')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.inventory.items') }}" class="text-decoration-none">Stock Management</a></li>
    <li class="breadcrumb-item active">Inventory Counts</li>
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
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-xs mb-3">
            <ul class="mb-0 small ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4 bg-dark text-white rounded-3">
        <div class="card-body p-4 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-info bg-opacity-25 text-info p-3 rounded-3 fs-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                    <i class="bi bi-clipboard2-check"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-0 text-white">Inventory Counts &amp; Physical Reconciliation</h4>
                    <p class="text-white-50 small mb-0 mt-1">
                        Create physical cycle counts, record counted quantities, compute variance (<code>Physical - System</code>), and route discrepancies through supervisor approval into Stock Adjustments.
                    </p>
                </div>
            </div>
            <div class="d-flex gap-2">
                @if(auth()->user()?->hasPermission('pms.counts.perform'))
                    <button type="button" class="btn btn-sm btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#newCountModal">
                        <i class="bi bi-plus-circle me-1"></i> Create Inventory Count
                    </button>
                @endif
                <a href="{{ route('pharmacy.inventory.items') }}" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-boxes me-1"></i> Stock Monitoring
                </a>
            </div>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">Total Counts</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($stats['total']) }}</div>
                    <div class="small text-muted">Physical audit sessions</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">Draft / In Progress</div>
                    <div class="fs-4 fw-bold text-info-emphasis mt-1">{{ number_format($stats['in_progress']) }}</div>
                    <div class="small text-muted">Awaiting count entry</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">Submitted / Under Review</div>
                    <div class="fs-4 fw-bold text-warning-emphasis mt-1">{{ number_format($stats['pending_review']) }}</div>
                    <div class="small text-muted">Awaiting supervisor sign-off</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold text-uppercase">Approved / Completed</div>
                    <div class="fs-4 fw-bold text-success mt-1">{{ number_format($stats['completed']) }}</div>
                    <div class="small text-muted">Reconciled with adjustments</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Counts Register --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
            <h6 class="fw-bold mb-0"><i class="bi bi-journal-check me-2 text-primary"></i>Physical Inventory Count Sessions</h6>
            <form method="GET" action="{{ route('pharmacy.inventory.counts') }}" class="d-flex gap-2">
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search CNT-..., title...">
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
                            <th class="ps-3">Count No.</th>
                            <th>Title &amp; Scope</th>
                            <th>Count Date</th>
                            <th class="text-center">Items</th>
                            <th class="text-center">Discrepancies</th>
                            <th>Counted By</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($counts as $cnt)
                            @php
                                $badgeClass = match($cnt->status) {
                                    'Draft'        => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                                    'In Progress'  => 'bg-info-subtle text-info-emphasis border-info-subtle',
                                    'Submitted'    => 'bg-primary-subtle text-primary border-primary-subtle',
                                    'Under Review' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                    'Approved',
                                    'Completed'    => 'bg-success-subtle text-success border-success-subtle',
                                    default        => 'bg-light text-dark border',
                                };
                            @endphp
                            <tr>
                                <td class="ps-3 font-monospace fw-bold text-primary">
                                    <a href="{{ route('pharmacy.inventory.counts.show', $cnt) }}" class="text-decoration-none">{{ $cnt->count_no }}</a>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $cnt->title }}</div>
                                    <span class="text-muted">{{ $cnt->category_scope ?: 'All Categories' }}</span>
                                </td>
                                <td class="font-monospace">{{ $cnt->count_date?->format('M d, Y') }}</td>
                                <td class="text-center font-monospace fw-bold">{{ $cnt->items->count() }}</td>
                                <td class="text-center font-monospace fw-bold {{ $cnt->discrepancy_count > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $cnt->discrepancy_count }}
                                </td>
                                <td>{{ $cnt->countedByUser?->name ?? 'Pharmacist' }}</td>
                                <td class="text-center"><span class="badge border {{ $badgeClass }}">{{ $cnt->status }}</span></td>
                                <td class="text-end pe-3">
                                    <a href="{{ route('pharmacy.inventory.counts.show', $cnt) }}" class="btn btn-sm btn-outline-primary py-0 px-2">
                                        Open Sheet
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-clipboard2-check fs-2 d-block mb-2 opacity-50"></i>
                                    No inventory counts created yet. Click <strong>Create Inventory Count</strong> to begin physical stock reconciliation.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($counts->hasPages())
            <div class="card-footer bg-white py-2">{{ $counts->links() }}</div>
        @endif
    </div>

</div>

{{-- Create Inventory Count Modal --}}
@if(auth()->user()?->hasPermission('pms.counts.perform'))
<div class="modal fade" id="newCountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('pharmacy.inventory.counts.store') }}" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold"><i class="bi bi-clipboard2-plus me-1"></i> Create Physical Inventory Count</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Count Session Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control form-control-sm" required
                           value="{{ old('title', 'Monthly Pharmacy Physical Count — ' . date('M Y')) }}">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Category Scope</label>
                        <select name="category_scope" class="form-select form-select-sm">
                            <option value="All Categories">All Active Categories</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Count Date <span class="text-danger">*</span></label>
                        <input type="date" name="count_date" class="form-control form-control-sm" required value="{{ date('Y-m-d') }}">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-bold">Remarks / Audit Notes</label>
                    <textarea name="remarks" rows="2" class="form-control form-control-sm" placeholder="Optional scope or schedule notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success btn-sm fw-bold px-3">Start Count Session</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
