@extends('layouts.app')
@section('title', 'Catalog & Service Pricing (LIS & RIS)')
@section('page-title', 'Admin — Diagnostic Catalog & Service Pricing')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Administration</a></li>
    <li class="breadcrumb-item active" aria-current="page">Catalog &amp; Service Pricing</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    {{-- Operational Authority Banner --}}
    <div class="pms-top-bar">
        <div class="pms-top-left">
            <div class="pms-top-icon"><i class="bi bi-tags-fill"></i></div>
            <div>
                <h1 class="pms-top-title">LIS &amp; RIS Catalog &amp; Service Pricing</h1>
                <p class="pms-top-sub">
                    Central operational administration for Laboratory test prices, Radiology procedure prices, Stat/Emergency surcharges, effective dates, and immutable pricing history.
                </p>
            </div>
        </div>
        <div class="pms-top-actions">
            @if($tab === 'laboratory' && $canManageLisCatalog)
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createLabTestModal">
                    <i class="bi bi-plus-circle me-1"></i>Add LIS Test
                </button>
            @elseif($tab === 'radiology' && $canManageRisCatalog)
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createRisProcedureModal">
                    <i class="bi bi-plus-circle me-1"></i>Add RIS Procedure
                </button>
            @endif
        </div>
    </div>

    {{-- KPI Summary Strip --}}
    <div class="pms-kpi-grid pms-kpi-grid-4">
        <div class="pms-kpi-card tone-blue">
            <div>
                <div class="pms-kpi-icon tone-blue"><i class="bi bi-eyedropper"></i></div>
                <div class="pms-kpi-label">Active LIS Tests</div>
                <div class="pms-kpi-value">{{ number_format($summary['lis_active']) }} / {{ number_format($summary['lis_total']) }}</div>
            </div>
            <span class="pms-kpi-link tone-blue">Laboratory Catalog</span>
        </div>
        <div class="pms-kpi-card tone-cyan">
            <div>
                <div class="pms-kpi-icon tone-cyan"><i class="bi bi-activity"></i></div>
                <div class="pms-kpi-label">Active RIS Procedures</div>
                <div class="pms-kpi-value">{{ number_format($summary['ris_active']) }} / {{ number_format($summary['ris_total']) }}</div>
            </div>
            <span class="pms-kpi-link tone-cyan">Radiology Catalog</span>
        </div>
        <div class="pms-kpi-card tone-amber">
            <div>
                <div class="pms-kpi-icon tone-amber"><i class="bi bi-inbox-fill"></i></div>
                <div class="pms-kpi-label">Pending Price Requests</div>
                <div class="pms-kpi-value">{{ number_format($summary['pending_requests']) }}</div>
            </div>
            <span class="pms-kpi-link tone-amber">Department Proposals</span>
        </div>
        <div class="pms-kpi-card tone-green">
            <div>
                <div class="pms-kpi-icon tone-green"><i class="bi bi-clock-history"></i></div>
                <div class="pms-kpi-label">Pricing Audit Entries</div>
                <div class="pms-kpi-value">{{ number_format($summary['history_entries']) }}</div>
            </div>
            <span class="pms-kpi-link tone-green">Immutable History</span>
        </div>
    </div>

    <div class="alert alert-light border d-flex align-items-center gap-2 small mb-3">
        <i class="bi bi-shield-check text-primary fs-5"></i>
        <div>
            <strong>Snapshot &amp; Authority Governance:</strong> Price changes apply only to newly submitted orders. Historical orders retain their original snapshotted prices and surcharges. Final payment collection and account posting remain strictly under Hospital Billing/Cashier.
        </div>
    </div>

    {{-- Navigation Tabs --}}
    <ul class="nav nav-pills mb-3 gap-2">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'laboratory' ? 'active bg-primary text-white' : 'bg-white text-secondary border' }} rounded-pill px-3 fw-semibold small"
               href="{{ route('admin.pricing.diagnostics.index', ['tab' => 'laboratory']) }}">
                <i class="bi bi-eyedropper me-1"></i>LIS Test Catalog &amp; Pricing
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'radiology' ? 'active bg-primary text-white' : 'bg-white text-secondary border' }} rounded-pill px-3 fw-semibold small"
               href="{{ route('admin.pricing.diagnostics.index', ['tab' => 'radiology']) }}">
                <i class="bi bi-activity me-1"></i>RIS Procedure Catalog &amp; Pricing
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'requests' ? 'active bg-primary text-white' : 'bg-white text-secondary border' }} rounded-pill px-3 fw-semibold small"
               href="{{ route('admin.pricing.diagnostics.index', ['tab' => 'requests']) }}">
                <i class="bi bi-envelope-paper me-1"></i>Price Change Requests
                @if($summary['pending_requests'] > 0)
                    <span class="badge bg-warning text-dark ms-1">{{ $summary['pending_requests'] }}</span>
                @endif
            </a>
        </li>
        @if($canViewHistory)
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'history' ? 'active bg-primary text-white' : 'bg-white text-secondary border' }} rounded-pill px-3 fw-semibold small"
                   href="{{ route('admin.pricing.diagnostics.index', ['tab' => 'history']) }}">
                    <i class="bi bi-clock-history me-1"></i>Pricing History
                </a>
            </li>
        @endif
    </ul>

    {{-- ════════ TAB 1: LIS TEST CATALOG & PRICING ════════ --}}
    @if($tab === 'laboratory')
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <form method="GET" action="{{ route('admin.pricing.diagnostics.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
                    <input type="hidden" name="tab" value="laboratory">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search test code or name…" style="max-width: 240px;">
                    <select name="category_id" class="form-select form-select-sm" style="max-width: 190px;" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        @foreach($labCategories as $cat)
                            <option value="{{ $cat->id }}" {{ (string) request('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="form-select form-select-sm" style="max-width: 145px;" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                    @if(request()->hasAny(['search', 'category_id', 'status']))
                        <a href="{{ route('admin.pricing.diagnostics.index', ['tab' => 'laboratory']) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Test Code</th>
                                <th>Test Name</th>
                                <th>Category</th>
                                <th>Specimen Type</th>
                                <th class="text-end">Standard Price</th>
                                <th class="text-end">STAT Surcharge</th>
                                <th class="text-end">Emergency Surcharge</th>
                                <th>Effective Date</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($labTests as $test)
                                @php
                                    $side = $labSideStates->get($test->id);
                                    $st = $side?->status ?? ($test->is_active ? 'active' : 'inactive');
                                @endphp
                                <tr>
                                    <td class="font-monospace fw-bold text-primary">{{ $test->code }}</td>
                                    <td class="fw-semibold text-dark">{{ $test->name }}</td>
                                    <td>{{ $test->category?->name ?? 'General' }}</td>
                                    <td>{{ $test->specimen_type ?: '—' }}</td>
                                    <td class="text-end font-monospace fw-bold text-success">₱{{ number_format((float) ($test->price ?? 0), 2) }}</td>
                                    <td class="text-end font-monospace">+₱{{ number_format((float) ($test->stat_surcharge ?? 0), 2) }}</td>
                                    <td class="text-end font-monospace">+₱{{ number_format((float) ($test->emergency_surcharge ?? 0), 2) }}</td>
                                    <td class="text-nowrap">{{ $test->price_effective_date?->format('M d, Y') ?? 'Current' }}</td>
                                    <td>
                                        <span class="badge bg-{{ $st === 'active' ? 'success' : ($st === 'inactive' ? 'warning text-dark' : 'danger') }}">
                                            {{ ucfirst($st) }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        @if($canManageLisPricing && $st !== 'retired')
                                            <x-kebab-menu label="Actions for {{ $test->code }}">
                                                <li>
                                                    <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#editLisPricingModal-{{ $test->id }}">
                                                        <i class="bi bi-pencil-square text-primary"></i> Manage Price
                                                    </button>
                                                </li>
                                            </x-kebab-menu>
                                        @else
                                            <span class="text-muted">Read-Only</span>
                                        @endif
                                    </td>
                                </tr>

                                @if($canManageLisPricing && $st !== 'retired')
                                    <div class="modal fade" id="editLisPricingModal-{{ $test->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <form method="POST" action="{{ route('admin.pricing.lab-tests.update', $test) }}" class="modal-content">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h6 class="modal-title fw-bold">Manage LIS Pricing — {{ $test->code }}</h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body small">
                                                    <div class="mb-2">
                                                        <label class="form-label fw-semibold">Test Name</label>
                                                        <input type="text" name="name" value="{{ $test->name }}" class="form-control form-control-sm" required>
                                                    </div>
                                                    <div class="row g-2 mb-2">
                                                        <div class="col-6">
                                                            <label class="form-label fw-semibold">Category</label>
                                                            <select name="lab_test_category_id" class="form-select form-select-sm" required>
                                                                @foreach($labCategories as $cat)
                                                                    <option value="{{ $cat->id }}" {{ $test->lab_test_category_id === $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label fw-semibold">Specimen Type</label>
                                                            <input type="text" name="specimen_type" value="{{ $test->specimen_type }}" class="form-control form-control-sm">
                                                        </div>
                                                    </div>
                                                    <div class="row g-2 mb-2">
                                                        <div class="col-4">
                                                            <label class="form-label fw-semibold">Standard Price (₱) *</label>
                                                            <input type="number" step="0.01" min="0" name="price" value="{{ number_format((float) ($test->price ?? 0), 2, '.', '') }}" class="form-control form-control-sm" required>
                                                        </div>
                                                        <div class="col-4">
                                                            <label class="form-label fw-semibold">STAT Surcharge (₱)</label>
                                                            <input type="number" step="0.01" min="0" name="stat_surcharge" value="{{ number_format((float) ($test->stat_surcharge ?? 0), 2, '.', '') }}" class="form-control form-control-sm">
                                                        </div>
                                                        <div class="col-4">
                                                            <label class="form-label fw-semibold">Emergency (₱)</label>
                                                            <input type="number" step="0.01" min="0" name="emergency_surcharge" value="{{ number_format((float) ($test->emergency_surcharge ?? 0), 2, '.', '') }}" class="form-control form-control-sm">
                                                        </div>
                                                    </div>
                                                    <div class="row g-2 mb-2">
                                                        <div class="col-6">
                                                            <label class="form-label fw-semibold">Effective Date *</label>
                                                            <input type="date" name="price_effective_date" value="{{ $test->price_effective_date?->toDateString() ?? now()->toDateString() }}" class="form-control form-control-sm" required>
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label fw-semibold">Catalog Status *</label>
                                                            <select name="status" class="form-select form-select-sm" required>
                                                                <option value="active" {{ $st === 'active' ? 'selected' : '' }}>Active</option>
                                                                <option value="inactive" {{ $st === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                                <option value="retired">Retired (Terminal)</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="mb-0">
                                                        <label class="form-label fw-semibold text-danger">Mandatory Reason for Change *</label>
                                                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="e.g. Approved 2026 Hospital Fee Schedule" required minlength="5">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-sm btn-primary">Save &amp; Log Price Change</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <tr><td colspan="10" class="text-center py-4 text-muted">No LIS tests found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($labTests->hasPages())
                <div class="card-footer bg-white">{{ $labTests->links() }}</div>
            @endif
        </div>

    {{-- ════════ TAB 2: RIS PROCEDURE CATALOG & PRICING ════════ --}}
    @elseif($tab === 'radiology')
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <form method="GET" action="{{ route('admin.pricing.diagnostics.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
                    <input type="hidden" name="tab" value="radiology">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search procedure code or name…" style="max-width: 240px;">
                    <select name="modality" class="form-select form-select-sm" style="max-width: 170px;" onchange="this.form.submit()">
                        <option value="">All Modalities</option>
                        @foreach($modalities as $mod)
                            <option value="{{ $mod }}" {{ request('modality') === $mod ? 'selected' : '' }}>{{ $mod }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="form-select form-select-sm" style="max-width: 145px;" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="retired" {{ request('status') === 'retired' ? 'selected' : '' }}>Retired</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                    @if(request()->hasAny(['search', 'modality', 'status']))
                        <a href="{{ route('admin.pricing.diagnostics.index', ['tab' => 'radiology']) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Procedure Code</th>
                                <th>Procedure Name</th>
                                <th>Category</th>
                                <th>Modality</th>
                                <th class="text-end">Standard Price</th>
                                <th class="text-end">STAT Surcharge</th>
                                <th class="text-end">Emergency Surcharge</th>
                                <th>Effective Date</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($risProcedures as $proc)
                                <tr>
                                    <td class="font-monospace fw-bold text-primary">{{ $proc->code }}</td>
                                    <td class="fw-semibold text-dark">{{ $proc->name }}</td>
                                    <td>{{ $proc->category ?? 'Diagnostic Imaging' }}</td>
                                    <td><span class="badge bg-secondary font-monospace">{{ $proc->modality ?? 'General' }}</span></td>
                                    <td class="text-end font-monospace fw-bold text-success">₱{{ number_format((float) ($proc->base_price ?? 0), 2) }}</td>
                                    <td class="text-end font-monospace">+₱{{ number_format((float) ($proc->stat_surcharge ?? 0), 2) }}</td>
                                    <td class="text-end font-monospace">+₱{{ number_format((float) ($proc->emergency_surcharge ?? 0), 2) }}</td>
                                    <td class="text-nowrap">{{ $proc->effective_from?->format('M d, Y') ?? 'Current' }}</td>
                                    <td>
                                        <span class="badge bg-{{ $proc->status === 'active' ? 'success' : ($proc->status === 'inactive' ? 'warning text-dark' : 'danger') }}">
                                            {{ ucfirst($proc->status) }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        @if($canManageRisPricing && $proc->status !== 'retired')
                                            <x-kebab-menu label="Actions for {{ $proc->code }}">
                                                <li>
                                                    <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#editRisPricingModal-{{ $proc->id }}">
                                                        <i class="bi bi-pencil-square text-primary"></i> Manage Price
                                                    </button>
                                                </li>
                                            </x-kebab-menu>
                                        @else
                                            <span class="text-muted">Read-Only</span>
                                        @endif
                                    </td>
                                </tr>

                                @if($canManageRisPricing && $proc->status !== 'retired')
                                    <div class="modal fade" id="editRisPricingModal-{{ $proc->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <form method="POST" action="{{ route('admin.pricing.ris-procedures.update', $proc) }}" class="modal-content">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h6 class="modal-title fw-bold">Manage RIS Procedure — {{ $proc->code }}</h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body small">
                                                    <div class="mb-2">
                                                        <label class="form-label fw-semibold">Procedure Name</label>
                                                        <input type="text" name="name" value="{{ $proc->name }}" class="form-control form-control-sm" required>
                                                    </div>
                                                    <div class="row g-2 mb-2">
                                                        <div class="col-6">
                                                            <label class="form-label fw-semibold">Category</label>
                                                            <input type="text" name="category" value="{{ $proc->category }}" class="form-control form-control-sm" required>
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label fw-semibold">Modality</label>
                                                            <select name="modality" class="form-select form-select-sm" required>
                                                                @foreach($modalities as $mod)
                                                                    <option value="{{ $mod }}" {{ $proc->modality === $mod ? 'selected' : '' }}>{{ $mod }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="row g-2 mb-2">
                                                        <div class="col-4">
                                                            <label class="form-label fw-semibold">Standard Price (₱) *</label>
                                                            <input type="number" step="0.01" min="0" name="base_price" value="{{ number_format((float) ($proc->base_price ?? 0), 2, '.', '') }}" class="form-control form-control-sm" required>
                                                        </div>
                                                        <div class="col-4">
                                                            <label class="form-label fw-semibold">STAT Surcharge (₱)</label>
                                                            <input type="number" step="0.01" min="0" name="stat_surcharge" value="{{ number_format((float) ($proc->stat_surcharge ?? 0), 2, '.', '') }}" class="form-control form-control-sm">
                                                        </div>
                                                        <div class="col-4">
                                                            <label class="form-label fw-semibold">Emergency (₱)</label>
                                                            <input type="number" step="0.01" min="0" name="emergency_surcharge" value="{{ number_format((float) ($proc->emergency_surcharge ?? 0), 2, '.', '') }}" class="form-control form-control-sm">
                                                        </div>
                                                    </div>
                                                    <div class="row g-2 mb-2">
                                                        <div class="col-6">
                                                            <label class="form-label fw-semibold">Effective Date *</label>
                                                            <input type="date" name="effective_from" value="{{ $proc->effective_from?->toDateString() ?? now()->toDateString() }}" class="form-control form-control-sm" required>
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label fw-semibold">Status *</label>
                                                            <select name="status" class="form-select form-select-sm" required>
                                                                <option value="active" {{ $proc->status === 'active' ? 'selected' : '' }}>Active</option>
                                                                <option value="inactive" {{ $proc->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                                <option value="retired">Retired (Terminal)</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="mb-0">
                                                        <label class="form-label fw-semibold text-danger">Mandatory Reason for Change *</label>
                                                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="e.g. Updated imaging schedule rate" required minlength="5">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-sm btn-primary">Save &amp; Log Price Change</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <tr><td colspan="10" class="text-center py-4 text-muted">No RIS procedures found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($risProcedures->hasPages())
                <div class="card-footer bg-white">{{ $risProcedures->links() }}</div>
            @endif
        </div>

    {{-- ════════ TAB 3: PRICE CHANGE REQUESTS ════════ --}}
    @elseif($tab === 'requests')
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Module</th>
                                <th>Service</th>
                                <th class="text-end">Current → Proposed</th>
                                <th class="text-end">Proposed Surcharges</th>
                                <th>Effective</th>
                                <th>Submitted By &amp; Reason</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($changeRequests as $cr)
                                <tr>
                                    <td><span class="badge bg-secondary">{{ $cr->module }}</span></td>
                                    <td>
                                        <span class="font-monospace fw-bold text-primary">{{ $cr->service_code }}</span>
                                        <div class="fw-semibold">{{ $cr->service_name }}</div>
                                    </td>
                                    <td class="text-end font-monospace">
                                        ₱{{ number_format((float) $cr->current_price, 2) }} →
                                        <strong class="text-success">₱{{ number_format((float) $cr->proposed_price, 2) }}</strong>
                                    </td>
                                    <td class="text-end font-monospace">
                                        STAT: +₱{{ number_format((float) $cr->proposed_stat_surcharge, 2) }}<br>
                                        EMER: +₱{{ number_format((float) $cr->proposed_emergency_surcharge, 2) }}
                                    </td>
                                    <td>{{ $cr->proposed_effective_date?->format('M d, Y') ?? 'Immediate' }}</td>
                                    <td style="max-width: 260px;">
                                        <div class="fw-medium">{{ $cr->requestedBy?->name ?? 'User' }}</div>
                                        <div class="text-muted">{{ $cr->reason }}</div>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $cr->status === 'Approved' ? 'success' : ($cr->status === 'Rejected' ? 'danger' : 'warning text-dark') }}">
                                            {{ $cr->status }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        @php $canReview = ($cr->module === 'LIS' && $canManageLisPricing) || ($cr->module === 'RIS' && $canManageRisPricing); @endphp
                                        @if($cr->status === 'Pending' && $canReview)
                                            <x-kebab-menu label="Actions for {{ $cr->service_code }}">
                                                <li>
                                                    <form method="POST" action="{{ route('admin.pricing.change-requests.approve', $cr) }}">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="dropdown-item text-success">
                                                            <i class="bi bi-check2-circle"></i> Approve &amp; Publish
                                                        </button>
                                                    </form>
                                                </li>
                                            </x-kebab-menu>
                                        @else
                                            <span class="text-muted small">{{ $cr->reviewedBy?->name ?? '—' }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center py-4 text-muted">No price change requests submitted.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($changeRequests->hasPages())
                <div class="card-footer bg-white">{{ $changeRequests->links() }}</div>
            @endif
        </div>

    {{-- ════════ TAB 4: IMMUTABLE PRICING HISTORY ════════ --}}
    @elseif($tab === 'history' && $canViewHistory)
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <form method="GET" action="{{ route('admin.pricing.diagnostics.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
                    <input type="hidden" name="tab" value="history">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search code, service, or reason…" style="max-width: 260px;">
                    <select name="service_type" class="form-select form-select-sm" style="max-width: 170px;" onchange="this.form.submit()">
                        <option value="">All Services</option>
                        <option value="lab_test" {{ request('service_type') === 'lab_test' ? 'selected' : '' }}>LIS Lab Tests</option>
                        <option value="ris_procedure" {{ request('service_type') === 'ris_procedure' ? 'selected' : '' }}>RIS Procedures</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Timestamp</th>
                                <th>Service</th>
                                <th class="text-end">Price Change</th>
                                <th class="text-end">Surcharges (New)</th>
                                <th>Effective Date</th>
                                <th>Changed By / Approved By</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pricingHistories as $h)
                                <tr>
                                    <td class="text-nowrap text-muted">{{ $h->created_at?->format('M d, Y H:i') }}</td>
                                    <td>
                                        <span class="badge bg-light text-dark border">{{ $h->service_type === 'lab_test' ? 'LIS' : 'RIS' }}</span>
                                        <span class="font-monospace fw-bold text-primary ms-1">{{ $h->service_code }}</span>
                                        <div class="fw-semibold">{{ $h->service_name }}</div>
                                    </td>
                                    <td class="text-end font-monospace">
                                        {{ $h->previous_price !== null ? '₱' . number_format((float) $h->previous_price, 2) : 'New' }}
                                        → <strong class="text-success">₱{{ number_format((float) $h->new_price, 2) }}</strong>
                                    </td>
                                    <td class="text-end font-monospace">
                                        STAT: ₱{{ number_format((float) ($h->new_stat_surcharge ?? 0), 2) }}<br>
                                        EMER: ₱{{ number_format((float) ($h->new_emergency_surcharge ?? 0), 2) }}
                                    </td>
                                    <td class="text-nowrap">{{ $h->effective_date?->format('M d, Y') ?? '—' }}</td>
                                    <td>
                                        <div>{{ $h->changedBy?->name ?? 'System' }}</div>
                                        @if($h->approvedBy)
                                            <small class="text-muted">Approved: {{ $h->approvedBy->name }}</small>
                                        @endif
                                    </td>
                                    <td style="max-width: 260px;">{{ $h->reason }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center py-4 text-muted">No pricing history entries recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($pricingHistories->hasPages())
                <div class="card-footer bg-white">{{ $pricingHistories->links() }}</div>
            @endif
        </div>
    @endif
</div>

{{-- Create LIS Test Modal --}}
@if($canManageLisCatalog)
<div class="modal fade" id="createLabTestModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.pricing.lab-tests.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Add Laboratory Test to Catalog</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <div class="row g-2 mb-2">
                    <div class="col-5">
                        <label class="form-label fw-semibold">Test Code *</label>
                        <input type="text" name="code" class="form-control form-control-sm font-monospace text-uppercase" placeholder="LAB-HBA1C" required>
                    </div>
                    <div class="col-7">
                        <label class="form-label fw-semibold">Test Name *</label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="HbA1c (Glycosylated Hemoglobin)" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Category *</label>
                        <select name="lab_test_category_id" class="form-select form-select-sm" required>
                            @foreach($labCategories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Specimen Type</label>
                        <input type="text" name="specimen_type" class="form-control form-control-sm" placeholder="Whole Blood (EDTA)">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-4">
                        <label class="form-label fw-semibold">Standard Price (₱) *</label>
                        <input type="number" step="0.01" min="0" name="price" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label fw-semibold">STAT Surcharge (₱)</label>
                        <input type="number" step="0.01" min="0" name="stat_surcharge" value="0.00" class="form-control form-control-sm">
                    </div>
                    <div class="col-4">
                        <label class="form-label fw-semibold">Emergency (₱)</label>
                        <input type="number" step="0.01" min="0" name="emergency_surcharge" value="0.00" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Effective Date *</label>
                        <input type="date" name="price_effective_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Status *</label>
                        <select name="status" class="form-select form-select-sm" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold text-danger">Audit Reason *</label>
                    <input type="text" name="reason" class="form-control form-control-sm" placeholder="New laboratory service onboarding" required minlength="5">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary">Create Test</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Create RIS Procedure Modal --}}
@if($canManageRisCatalog)
<div class="modal fade" id="createRisProcedureModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.pricing.ris-procedures.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Add Radiology Procedure to Catalog</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <div class="row g-2 mb-2">
                    <div class="col-5">
                        <label class="form-label fw-semibold">Procedure Code *</label>
                        <input type="text" name="code" class="form-control form-control-sm font-monospace text-uppercase" placeholder="RAD-CXR-AP" required>
                    </div>
                    <div class="col-7">
                        <label class="form-label fw-semibold">Procedure Name *</label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="Chest X-Ray Portable AP" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Category *</label>
                        <input type="text" name="category" class="form-control form-control-sm" placeholder="General Radiography" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Modality *</label>
                        <select name="modality" class="form-select form-select-sm" required>
                            @foreach($modalities as $mod)
                                <option value="{{ $mod }}">{{ $mod }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-4">
                        <label class="form-label fw-semibold">Standard Price (₱) *</label>
                        <input type="number" step="0.01" min="0" name="base_price" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label fw-semibold">STAT Surcharge (₱)</label>
                        <input type="number" step="0.01" min="0" name="stat_surcharge" value="0.00" class="form-control form-control-sm">
                    </div>
                    <div class="col-4">
                        <label class="form-label fw-semibold">Emergency (₱)</label>
                        <input type="number" step="0.01" min="0" name="emergency_surcharge" value="0.00" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Effective Date *</label>
                        <input type="date" name="effective_from" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Status *</label>
                        <select name="status" class="form-select form-select-sm" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold text-danger">Audit Reason *</label>
                    <input type="text" name="reason" class="form-control form-control-sm" placeholder="New radiology procedure onboarding" required minlength="5">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary">Create Procedure</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
