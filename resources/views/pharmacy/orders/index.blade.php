@extends('layouts.app')

@section('title', 'Supply Requests — Pharmacy Inventory')
@section('page-title', 'Supply Requests')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item active">Supply Requests</li>
@endsection

@push('styles')
<style>
    /* ══════════════════════════════════════════════════════════════════
       DTCS HIMS — UNIFIED PHARMACY SUPPLY REQUESTS WORKSPACE UI
    ══════════════════════════════════════════════════════════════════ */
    .supply-ws {
        --sw-surface: #ffffff;
        --sw-surface-soft: #f8fafc;
        --sw-border: #e5edf5;
        --sw-border-strong: #d5e0ec;
        --sw-ink: #0f172a;
        --sw-ink-secondary: #334155;
        --sw-muted: #64748b;
        --sw-blue: #1d6feb;
        --sw-blue-hover: #155bc6;
        --sw-blue-soft: #eff6ff;
        --sw-green: #15803d;
        --sw-amber: #d97706;
        --sw-radius: 14px;
        --sw-shadow: 0 3px 14px rgba(15, 23, 42, 0.045);

        color: var(--sw-ink);
        display: flex;
        flex-direction: column;
        gap: 20px;
        max-width: 100%;
        min-width: 0;
    }

    html[data-theme="dark"] .supply-ws,
    html[data-bs-theme="dark"] .supply-ws {
        --sw-surface: #111827;
        --sw-surface-soft: #1e293b;
        --sw-border: #283548;
        --sw-border-strong: #3b4c63;
        --sw-ink: #f8fafc;
        --sw-ink-secondary: #cbd5e1;
        --sw-muted: #94a3b8;
        --sw-blue: #3b82f6;
        --sw-blue-hover: #2563eb;
        --sw-blue-soft: rgba(59, 130, 246, 0.16);
        --sw-shadow: 0 4px 16px rgba(0, 0, 0, 0.25);
    }

    /* ── Top Header Bar ── */
    .supply-ws .sw-top-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .supply-ws .sw-top-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .supply-ws .sw-top-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.22);
    }

    .supply-ws .sw-top-title {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.2;
    }

    .supply-ws .sw-top-sub {
        font-size: 0.8125rem;
        color: var(--sw-muted);
        margin: 2px 0 0 0;
    }

    /* ── Surface Cards ── */
    .supply-ws .sw-card {
        background: var(--sw-surface);
        border: 1px solid var(--sw-border);
        border-radius: var(--sw-radius);
        box-shadow: var(--sw-shadow);
        overflow: hidden;
        min-width: 0;
    }

    .supply-ws .sw-card-header {
        padding: 14px 18px;
        border-bottom: 1px solid var(--sw-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: var(--sw-surface);
    }

    .supply-ws .sw-card-header-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .supply-ws .sw-section-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: var(--sw-blue);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
    }

    .supply-ws .sw-section-icon.is-green { background: #16a34a; }
    .supply-ws .sw-section-icon.is-teal  { background: #0f766e; }

    .supply-ws .sw-card-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.25;
    }

    .supply-ws .sw-card-sub {
        font-size: 0.76rem;
        color: var(--sw-muted);
        margin: 1px 0 0 0;
    }

    .supply-ws .sw-showing-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 999px;
        background: var(--sw-surface-soft);
        border: 1px solid var(--sw-border);
        color: var(--sw-ink-secondary);
        font-size: 0.74rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .supply-ws .sw-subblock-header {
        padding: 11px 18px;
        background: var(--sw-surface-soft);
        border-top: 1px solid var(--sw-border);
        border-bottom: 1px solid var(--sw-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .supply-ws .sw-subblock-title {
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
    }

    /* ── Form & Filter Controls ── */
    .supply-ws .sw-filter-body {
        padding: 13px 18px;
        border-bottom: 1px solid var(--sw-border);
        background: var(--sw-surface);
    }

    .supply-ws .sw-filter-grid-5 {
        display: grid;
        grid-template-columns: minmax(220px, 2fr) minmax(180px, 1fr);
        gap: 10px;
        align-items: end;
    }

    .supply-ws .sw-filter-grid-3 {
        display: grid;
        grid-template-columns: minmax(220px, 2fr) minmax(180px, 1fr);
        gap: 10px;
        align-items: end;
    }

    .supply-ws .sw-filter-label {
        display: block;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--sw-ink-secondary);
        margin-bottom: 5px;
        white-space: nowrap;
    }

    .supply-ws .sw-input-wrap {
        position: relative;
    }

    .supply-ws .sw-input-wrap i {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--sw-muted);
        font-size: 0.8rem;
        pointer-events: none;
    }

    .supply-ws .sw-input,
    .supply-ws .sw-select,
    .supply-ws .sw-textarea {
        width: 100%;
        border-radius: 8px;
        border: 1px solid var(--sw-border-strong);
        background: var(--sw-surface);
        color: var(--sw-ink);
        font-size: 0.79rem;
        padding: 0 10px;
        outline: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .supply-ws .sw-input,
    .supply-ws .sw-select {
        height: 35px;
    }

    .supply-ws .sw-textarea {
        padding: 8px 10px;
    }

    .supply-ws .sw-input.has-icon {
        padding-left: 29px;
    }

    .supply-ws .sw-input:focus,
    .supply-ws .sw-select:focus,
    .supply-ws .sw-textarea:focus {
        border-color: var(--sw-blue);
        box-shadow: 0 0 0 3px rgba(29, 111, 235, 0.12);
    }

    .supply-ws .sw-input[readonly] {
        background: var(--sw-surface-soft);
        color: var(--sw-muted);
    }

    .supply-ws .sw-filter-actions {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
    }

    .supply-ws .sw-btn-apply {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 35px;
        padding: 0 14px;
        border-radius: 8px;
        background: var(--sw-blue);
        border: 1px solid var(--sw-blue);
        color: #ffffff;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }

    .supply-ws .sw-btn-apply:hover {
        background: var(--sw-blue-hover);
        color: #ffffff;
    }

    .supply-ws .sw-btn-success {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 36px;
        padding: 0 16px;
        border-radius: 8px;
        background: #16a34a;
        border: 1px solid #16a34a;
        color: #ffffff;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }

    .supply-ws .sw-btn-success:hover {
        background: #15803d;
        color: #ffffff;
    }

    .supply-ws .sw-btn-clear {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 35px;
        padding: 0 12px;
        border-radius: 8px;
        background: var(--sw-surface);
        border: 1px solid var(--sw-border-strong);
        color: var(--sw-ink-secondary);
        font-size: 0.78rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .supply-ws .sw-btn-clear:hover {
        background: var(--sw-surface-soft);
        color: var(--sw-ink);
    }

    /* ── Tables & Pills ── */
    .supply-ws .sw-table-scroll {
        max-height: 440px;
        overflow-y: auto;
        overflow-x: auto;
        scrollbar-width: thin;
        scrollbar-color: var(--sw-border-strong) transparent;
    }

    .supply-ws .sw-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin: 0;
        font-size: 0.8rem;
    }

    .supply-ws .sw-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #f5f8fc;
        color: var(--sw-ink-secondary);
        font-size: 0.73rem;
        font-weight: 700;
        padding: 10px 12px;
        border-bottom: 1px solid var(--sw-border);
        white-space: nowrap;
    }

    html[data-theme="dark"] .supply-ws .sw-table thead th,
    html[data-bs-theme="dark"] .supply-ws .sw-table thead th {
        background: var(--sw-surface-soft);
    }

    .supply-ws .sw-table tbody td {
        padding: 11px 12px;
        border-bottom: 1px solid var(--sw-border);
        vertical-align: middle;
        color: var(--sw-ink);
    }

    .supply-ws .sw-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .supply-ws .sw-table tbody tr:hover {
        background: rgba(29, 111, 235, 0.025);
    }

    .supply-ws .sw-table th:first-child,
    .supply-ws .sw-table td:first-child {
        padding-left: 18px;
    }

    .supply-ws .sw-table th:last-child,
    .supply-ws .sw-table td:last-child {
        padding-right: 18px;
    }

    .supply-ws .sw-code-mono {
        font-family: 'IBM Plex Mono', monospace;
        font-weight: 700;
        font-size: 0.79rem;
        color: var(--sw-blue);
        text-decoration: none;
        white-space: nowrap;
    }

    .supply-ws .sw-code-mono:hover {
        text-decoration: underline;
    }

    .supply-ws .sw-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.71rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .supply-ws .sw-pill-blue    { background: #e0edff; color: #1d4ed8; }
    .supply-ws .sw-pill-teal    { background: #ccfbf1; color: #0f766e; }
    .supply-ws .sw-pill-paid    { background: #dcfce7; color: #15803d; }
    .supply-ws .sw-pill-pending { background: #fef3c7; color: #b45309; }
    .supply-ws .sw-pill-unpaid  { background: #fee2e2; color: #b91c1c; }
    .supply-ws .sw-pill-void    { background: #f1f5f9; color: #64748b; }

    .supply-ws .sw-card-footer {
        padding: 12px 18px;
        border-top: 1px solid var(--sw-border);
        background: var(--sw-surface);
    }

    .supply-ws .sw-btn-more {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        padding: 0;
        border-radius: 7px;
        border: 1px solid var(--sw-border-strong);
        background: var(--sw-surface);
        color: var(--sw-ink-secondary);
        font-size: 0.95rem;
        line-height: 1;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }

    .supply-ws .sw-btn-more:hover,
    .supply-ws .sw-btn-more[aria-expanded="true"] {
        background: var(--sw-surface-soft);
        color: var(--sw-ink);
        border-color: var(--sw-blue);
    }

    .supply-ws .sw-more-menu {
        min-width: 175px;
        padding: 6px;
        border-radius: 10px;
        border: 1px solid var(--sw-border);
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.12);
        font-size: 0.8rem;
        z-index: 1060;
    }

    .supply-ws .sw-more-menu .dropdown-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 10px;
        border-radius: 6px;
        font-weight: 500;
    }

    .supply-ws .sw-more-menu .dropdown-item i {
        font-size: 0.85rem;
        width: 15px;
        text-align: center;
    }

    .supply-ws .sw-more-menu .dropdown-item.disabled,
    .supply-ws .sw-more-menu .dropdown-item:disabled {
        opacity: 0.45;
        cursor: not-allowed;
        pointer-events: none;
    }

    @media (max-width: 1199.98px) {
        .supply-ws .sw-filter-grid-5 {
            grid-template-columns: minmax(220px, 2fr) minmax(180px, 1fr);
        }
    }

    @media (max-width: 767.98px) {
        .supply-ws .sw-filter-grid-5,
        .supply-ws .sw-filter-grid-3 {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
@include('pharmacy.inventory._subnav')

<div class="supply-ws">

    {{-- Top Alert Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-0 d-flex align-items-center rounded-3" role="alert">
            <i class="bi bi-check-circle-fill me-2 fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-0 d-flex align-items-center rounded-3" role="alert">
            <i class="bi bi-exclamation-octagon-fill me-2 fs-5"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-0 rounded-3" role="alert">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Please check the required fields:</div>
            <ul class="mb-0 small ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- ── Unified Page Header Bar ── --}}
    <div class="sw-top-bar">
        <div class="sw-top-left">
            <div class="sw-top-icon" aria-hidden="true">
                <i class="bi bi-send-check-fill"></i>
            </div>
            <div>
                <h1 class="sw-top-title">Supply Requests</h1>
                <p class="sw-top-sub">Create supply requests, track approval &amp; fulfillment progress, and verify incoming deliveries in one workspace</p>
            </div>
        </div>
        <span class="sw-showing-pill">
            <i class="bi bi-shield-check text-primary"></i>
            <span>Stock increases only after delivery receipt &amp; acceptance</span>
        </span>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         SECTION 1 — CREATE SUPPLY REQUEST
    ═══════════════════════════════════════════════════════════════════════ --}}
    <section id="section-create-supply-request">
        <div class="sw-card">
            <div class="sw-card-header">
                <div class="sw-card-header-left">
                    <div class="sw-section-icon is-green" aria-hidden="true">
                        <i class="bi bi-file-earmark-plus-fill"></i>
                    </div>
                    <div>
                        <h2 class="sw-card-title">Create Supply Request</h2>
                        <p class="sw-card-sub">Submit internal medication or supply requests to a supplying hospital department or subsystem</p>
                    </div>
                </div>
                <span class="sw-showing-pill">
                    <i class="bi bi-info-circle text-primary"></i>
                    <span>No automatic stock increase upon submission</span>
                </span>
            </div>

            @if($canCreateOrder)
                <form method="POST" action="{{ route('pharmacy.orders.store') }}" id="createOrderForm">
                    @csrf
                    <input type="hidden" name="requesting_department" value="{{ old('requesting_department', 'Central Hospital Pharmacy (PMS)') }}">
                    <input type="hidden" name="destination_subsystem" value="{{ old('destination_subsystem', $subsystems[0] ?? 'Central Supply & Inventory Subsystem') }}">
                    <input type="hidden" name="reason" value="{{ old('reason', 'Internal pharmacy stock replenishment request') }}">

                    {{-- Unified Order Request Metadata Fields --}}
                    <div class="sw-filter-body">
                        <div class="row g-3">
                            <div class="col-6 col-md-3">
                                <label class="sw-filter-label" for="srPriority">Priority</label>
                                <select id="srPriority" name="priority" class="sw-select">
                                    @foreach(['Low', 'Normal', 'High', 'Urgent'] as $prio)
                                        <option value="{{ $prio }}" {{ old('priority', 'Normal') === $prio ? 'selected' : '' }}>{{ $prio }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="sw-filter-label" for="srSubmissionMode">Submission Mode</label>
                                <select id="srSubmissionMode" name="status" class="sw-select">
                                    <option value="Submitted" {{ old('status', 'Submitted') === 'Submitted' ? 'selected' : '' }}>
                                        Submit Request
                                    </option>
                                    <option value="Draft" {{ old('status') === 'Draft' ? 'selected' : '' }}>
                                        Save as Draft
                                    </option>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="sw-filter-label" for="srRemarks">Additional Remarks</label>
                                <input type="text" id="srRemarks" name="remarks" class="sw-input" value="{{ old('remarks') }}"
                                       placeholder="Optional delivery instructions or notes...">
                            </div>
                        </div>
                    </div>

                    {{-- Unified Requested Products & Quantities Table --}}
                    <div class="sw-subblock-header" style="border-top: 0;">
                        <h3 class="sw-subblock-title">
                            <i class="bi bi-box-seam me-1 text-primary"></i>Requested Products &amp; Quantities
                        </h3>
                        <button type="button" class="sw-btn-clear" style="height: 30px; font-size: 0.74rem;" id="addOrderItemRowBtn">
                            <i class="bi bi-plus-lg"></i>
                            <span>Add Product Line</span>
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="sw-table" id="orderItemsTable">
                            <thead>
                                <tr>
                                    <th style="width: 44%;">Select Catalog Product / Item Name</th>
                                    <th style="width: 15%;">Qty Requested</th>
                                    <th style="width: 14%;">Unit</th>
                                    <th style="width: 22%;">Notes / Specs</th>
                                    <th class="text-end" style="width: 5%;"></th>
                                </tr>
                            </thead>
                            <tbody id="orderItemsBody">
                                <tr class="order-item-row">
                                    <td>
                                        <select class="sw-select mb-1 catalog-product-picker" style="height: 31px; font-size: 0.76rem;">
                                            <option value="">-- Pick from Pharmacy Catalog (or type below) --</option>
                                            @foreach($stockCatalog as $cat)
                                                <option value="{{ $cat['code'] }}"
                                                        data-id="{{ $cat['product_id'] }}"
                                                        data-name="{{ $cat['medication_name'] }}"
                                                        data-unit="{{ $cat['unit'] }}">
                                                    [{{ $cat['code'] }}] {{ $cat['medication_name'] }} (Stock: {{ $cat['available_quantity'] }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="hidden" name="items[0][medicine_code]" class="item-code-input" value="">
                                        <input type="hidden" name="items[0][product_id]" class="item-id-input" value="">
                                        <input type="text" name="items[0][product_name]" class="sw-input item-name-input"
                                               style="height: 31px; font-size: 0.76rem;"
                                               placeholder="Product / Supply Name *" required>
                                    </td>
                                    <td>
                                        <input type="number" name="items[0][quantity_requested]" class="sw-input font-monospace fw-bold"
                                               style="height: 31px; font-size: 0.78rem;"
                                               min="1" max="100000" value="50" required>
                                    </td>
                                    <td>
                                        <input type="text" name="items[0][unit]" class="sw-input item-unit-input"
                                               style="height: 31px; font-size: 0.76rem;"
                                               value="tablet" required>
                                    </td>
                                    <td>
                                        <input type="text" name="items[0][specifications]" class="sw-input"
                                               style="height: 31px; font-size: 0.76rem;"
                                               placeholder="Optional specs">
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 remove-item-btn" disabled title="Remove Line">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="sw-card-footer d-flex justify-content-end">
                        <button type="submit" class="sw-btn-success">
                            <i class="bi bi-send-check"></i>
                            <span>Save &amp; Submit Supply Request</span>
                        </button>
                    </div>
                </form>
            @else
                <div class="p-4 text-muted small">
                    <i class="bi bi-lock me-1"></i> You have read-only access to Supply Requests and do not have permission (`pms.orders.create`) to submit new requests.
                </div>
            @endif
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         SECTION 2 — REQUEST TRACKING
    ═══════════════════════════════════════════════════════════════════════ --}}
    <section id="section-request-tracking">
        <div class="sw-card">
            <div class="sw-card-header">
                <div class="sw-card-header-left">
                    <div class="sw-section-icon" aria-hidden="true">
                        <i class="bi bi-list-check"></i>
                    </div>
                    <div>
                        <h2 class="sw-card-title">Request Tracking</h2>
                        <p class="sw-card-sub">Pharmacy Subsystem Order Requests — monitor submitted requests, approvals, and fulfillment progress</p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="sw-showing-pill">Total: {{ number_format($stats['total_orders']) }}</span>
                    <span class="sw-showing-pill">Draft / Submitted: {{ number_format($stats['draft_count']) }} / {{ number_format($stats['submitted_count']) }}</span>
                    <span class="sw-showing-pill">To Receive / Fulfilled: {{ number_format($stats['to_receive_count']) }} / {{ number_format($stats['fulfilled_count']) }}</span>
                </div>
            </div>

            <div class="sw-filter-body">
                <form method="GET" action="{{ route('pharmacy.orders.index') }}" id="rtOrderRefSearchForm" class="sw-filter-grid-5">
                    <div>
                        <label class="sw-filter-label" for="rtSearchInput">
                            <i class="bi bi-search me-1"></i>Search Order Reference
                        </label>
                        <div class="sw-input-wrap">
                            <i class="bi bi-search"></i>
                            <input type="text" id="rtSearchInput" name="search" class="sw-input has-icon"
                                   placeholder="Search by Order Reference (e.g. POR-...)" value="{{ request('search') }}"
                                   autocomplete="off">
                        </div>
                    </div>

                    <div>
                        <label class="sw-filter-label" for="rtStatusSelect">Order Status</label>
                        <select id="rtStatusSelect" name="status" class="sw-select">
                            <option value="">All Statuses</option>
                            @foreach($statuses as $st)
                                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>

            <div id="rtOrdersTableWrap">
            <div class="table-responsive sw-table-scroll">
                <table class="sw-table">
                    <thead>
                        <tr>
                            <th>Order Reference</th>
                            <th class="text-center">Items / Total Qty</th>
                            <th>Request Date</th>
                            <th class="text-center">Order Status</th>
                            <th class="text-center">API Integration</th>
                            <th class="text-end">Actions &amp; PDF</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            @php
                                $displayStatus = $order->display_status;
                                $stPill = match($displayStatus) {
                                    'Draft'                  => 'sw-pill-void',
                                    'Submitted'              => 'sw-pill-blue',
                                    'Subsystem Acknowledged' => 'sw-pill-teal',
                                    'Approved (Preparing)'   => 'sw-pill-teal',
                                    'To Receive'             => 'sw-pill-pending',
                                    'Fulfilled'              => 'sw-pill-paid',
                                    'Cancelled'              => 'sw-pill-unpaid',
                                    default                  => 'sw-pill-void',
                                };
                                $intStatus = $order->integration_status ?? \App\Models\PharmacyOrderRequest::INTEGRATION_PENDING;
                                $intPill = match(true) {
                                    $order->isAcknowledgedBySubsystem()                                                => 'sw-pill-paid',
                                    $intStatus === \App\Models\PharmacyOrderRequest::INTEGRATION_FAILED                => 'sw-pill-unpaid',
                                    $order->requiresManualVerificationBeforeRetry()                                    => 'sw-pill-pending',
                                    $intStatus === \App\Models\PharmacyOrderRequest::INTEGRATION_SENDING               => 'sw-pill-teal',
                                    default                                                                            => 'sw-pill-void',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('pharmacy.orders.show', $order) }}" class="sw-code-mono">
                                        {{ $order->order_reference }}
                                    </a>
                                    @if($order->external_requisition_number)
                                        <div class="font-monospace" style="font-size: 0.70rem; color: var(--sw-muted);">
                                            Req: {{ $order->external_requisition_number }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="fw-bold">{{ $order->items->count() }}</span> item(s)
                                    <span style="color: var(--sw-muted);">({{ $order->items->sum('quantity_requested') }} units)</span>
                                </td>
                                <td class="font-monospace text-nowrap" style="font-size: 0.75rem; color: var(--sw-muted);">{{ $order->request_date?->format('M d, Y h:i A') }}</td>
                                <td class="text-center">
                                    <span class="sw-pill {{ $stPill }}">{{ $displayStatus }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="sw-pill {{ $intPill }}">{{ $intStatus }}</span>
                                    @if($order->external_status_label)
                                        <div style="font-size: 0.70rem; color: var(--sw-muted); margin-top: 2px;">
                                            Receiver: {{ $order->external_status_label }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @php
                                        $isSubmitted = $displayStatus === 'Submitted';
                                        $isDraft     = $displayStatus === 'Draft';
                                    @endphp
                                    <div class="dropdown d-inline-block">
                                        <button type="button"
                                                class="sw-btn-more"
                                                data-bs-toggle="dropdown"
                                                data-bs-popper-config='{"strategy":"fixed"}'
                                                aria-expanded="false"
                                                aria-label="More options for {{ $order->order_reference }}"
                                                title="More options">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end sw-more-menu">
                                            <li>
                                                <a href="{{ route('pharmacy.orders.show', $order) }}" class="dropdown-item">
                                                    <i class="bi bi-eye text-primary"></i>
                                                    <span>Details</span>
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('pharmacy.orders.pdf', $order) }}" target="_blank" class="dropdown-item">
                                                    <i class="bi bi-file-earmark-pdf text-danger"></i>
                                                    <span>Preview PDF</span>
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('pharmacy.orders.pdf', ['order' => $order, 'download' => 1]) }}" class="dropdown-item">
                                                    <i class="bi bi-download text-secondary"></i>
                                                    <span>Download PDF</span>
                                                </a>
                                            </li>
                                            @if(($canCancelOrder ?? false) || (($canDeleteDraftOrder ?? false) && $isDraft))
                                                <li><hr class="dropdown-divider my-1"></li>
                                            @endif
                                            @if($canCancelOrder ?? false)
                                                <li>
                                                    @if($isSubmitted)
                                                        <button type="button"
                                                                class="dropdown-item text-warning-emphasis js-cancel-order-btn"
                                                                data-action="{{ route('pharmacy.orders.cancel', $order) }}"
                                                                data-ref="{{ $order->order_reference }}">
                                                            <i class="bi bi-x-circle text-warning"></i>
                                                            <span>Cancel Order</span>
                                                        </button>
                                                    @else
                                                        <button type="button"
                                                                class="dropdown-item text-muted disabled"
                                                                disabled
                                                                title="Only Submitted orders can be cancelled">
                                                            <i class="bi bi-x-circle"></i>
                                                            <span>Cancel Order</span>
                                                        </button>
                                                    @endif
                                                </li>
                                            @endif
                                            @if(($canDeleteDraftOrder ?? false) && $isDraft)
                                                <li>
                                                    <button type="button"
                                                            class="dropdown-item text-danger js-delete-order-btn"
                                                            data-action="{{ route('pharmacy.orders.destroy', $order) }}"
                                                            data-ref="{{ $order->order_reference }}">
                                                        <i class="bi bi-trash text-danger"></i>
                                                        <span>Delete Draft</span>
                                                    </button>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5" style="color: var(--sw-muted);">
                                    <i class="bi bi-send-check fs-3 d-block mb-2 opacity-50"></i>
                                    No subsystem order requests found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($orders->hasPages())
                <div class="sw-card-footer">
                    {{ $orders->links() }}
                </div>
            @endif
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         SECTION 3 — RECEIVE DELIVERIES
    ═══════════════════════════════════════════════════════════════════════ --}}
    <section id="section-receive-deliveries">
        <div class="sw-card">
            <div class="sw-card-header">
                <div class="sw-card-header-left">
                    <div class="sw-section-icon is-teal" aria-hidden="true">
                        <i class="bi bi-box-arrow-in-down"></i>
                    </div>
                    <div>
                        <h2 class="sw-card-title">Receive Deliveries</h2>
                        <p class="sw-card-sub">Inspect deliveries from supplying departments, log discrepancies or rejected items, and post only accepted, non-expired quantities to Pharmacy stock</p>
                    </div>
                </div>
            </div>

            {{-- Sub-block 3A: Supply Requests Ready for Receiving --}}
            <div class="table-responsive">
                <table class="sw-table">
                    <thead>
                        <tr>
                            <th>Order Reference</th>
                            <th class="text-center">Items / Total Qty</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($readyRequests as $req)
                            @php
                                $reqTotal = (int) $req->items->sum('quantity_requested');
                                $fulTotal = (int) $req->items->sum('quantity_fulfilled');
                                $isPartial = $req->status === \App\Models\PharmacyOrderRequest::STATUS_PARTIALLY_FULFILLED
                                    || ($fulTotal > 0 && $fulTotal < $reqTotal);
                                $isSelectedReq = $selectedReceivingRequest && $selectedReceivingRequest->id === $req->id;
                                $reqDisplayStatus = match($req->status) {
                                    'Approved', 'Partially Fulfilled' => 'To Receive',
                                    default                           => $req->display_status,
                                };
                                $reqPill = match($reqDisplayStatus) {
                                    'To Receive' => 'sw-pill-pending',
                                    default      => 'sw-pill-blue',
                                };
                            @endphp
                            <tr class="{{ $isSelectedReq ? 'table-active' : '' }}">
                                <td>
                                    <a href="{{ route('pharmacy.orders.show', $req) }}" class="sw-code-mono">{{ $req->order_reference }}</a>
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="fw-bold">{{ $req->items->count() }}</span> item(s)
                                    <span style="color: var(--sw-muted);">
                                        @if($isPartial)
                                            ({{ number_format($fulTotal) }} / {{ number_format($reqTotal) }} received)
                                        @else
                                            ({{ number_format($reqTotal) }} units)
                                        @endif
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="sw-pill {{ $reqPill }}">
                                        {{ $reqDisplayStatus }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-1 flex-nowrap">
                                        <a href="{{ route('pharmacy.orders.show', $req) }}"
                                           class="btn btn-sm btn-outline-primary py-0 px-2">
                                            View Details
                                        </a>
                                        @if($isPartial)
                                            <a href="{{ route('pharmacy.orders.index', array_merge(request()->query(), ['supply_request_id' => $req->id])) }}#receive-delivery-form"
                                               class="btn btn-sm {{ $isSelectedReq ? 'btn-primary' : 'btn-warning' }} fw-semibold py-0 px-2">
                                                <i class="bi bi-box-arrow-in-down me-1"></i>Receive Remaining
                                            </a>
                                        @else
                                            <a href="{{ route('pharmacy.orders.index', array_merge(request()->query(), ['supply_request_id' => $req->id])) }}#receive-delivery-form"
                                               class="btn btn-sm {{ $isSelectedReq ? 'btn-primary' : 'btn-success' }} fw-semibold py-0 px-2">
                                                <i class="bi bi-box-arrow-in-down me-1"></i>Receive Delivery
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4" style="color: var(--sw-muted);">
                                    No Approved or Partially Fulfilled supply requests currently awaiting delivery.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Sub-block 3B: Inline Delivery Inspection & Verification Form --}}
            @if($canRecordReceiving && $selectedReceivingRequest)
                <div class="p-3 p-lg-4 border-top" id="receive-delivery-form">
                    @if($readyRequests->count() > 1)
                        <form method="GET" action="{{ route('pharmacy.orders.index') }}#receive-delivery-form" class="row g-2 align-items-end mb-3">
                            <div class="col-md-8">
                                <label class="sw-filter-label" for="rcvSelectRequest">Select Approved Supply Request to Inspect</label>
                                <select id="rcvSelectRequest" name="supply_request_id" class="sw-select" onchange="this.form.submit()">
                                    @foreach($readyRequests as $req)
                                        <option value="{{ $req->id }}" {{ $selectedReceivingRequest->id === $req->id ? 'selected' : '' }}>
                                            [{{ $req->order_reference }}] {{ $req->destination_subsystem }} — {{ $req->status }} ({{ $req->items->count() }} item(s))
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('pharmacy.supply-requests.receiving.store') }}" id="inlineReceiveDeliveryForm">
                        @csrf
                        <input type="hidden" name="pharmacy_order_request_id" value="{{ $selectedReceivingRequest->id }}">
                        <input type="hidden" name="idempotency_key" value="RCV-{{ $selectedReceivingRequest->id }}-{{ uniqid() }}">

                        <div class="row g-3 mb-3">
                            <div class="col-6 col-md-3">
                                <label class="sw-filter-label">Supply Request</label>
                                <input type="text" class="sw-input font-monospace" value="{{ $selectedReceivingRequest->order_reference }}" readonly>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="sw-filter-label">Supplying Department</label>
                                <input type="text" class="sw-input" value="{{ $selectedReceivingRequest->destination_subsystem }}" readonly>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="sw-filter-label" for="rcvDeliveryRef">Delivery Reference / DR No. <span class="text-danger">*</span></label>
                                <input type="text" id="rcvDeliveryRef" name="delivery_reference" class="sw-input font-monospace" required
                                       value="{{ old('delivery_reference', 'DR-' . date('Ymd') . '-001') }}" placeholder="e.g. DR-2026-0145">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="sw-filter-label" for="rcvDate">Received Date <span class="text-danger">*</span></label>
                                <input type="date" id="rcvDate" name="received_date" class="sw-input" required
                                       value="{{ old('received_date', date('Y-m-d')) }}">
                            </div>
                            <div class="col-12">
                                <label class="sw-filter-label" for="rcvRemarks">Delivery Inspection Remarks</label>
                                <input type="text" id="rcvRemarks" name="remarks" class="sw-input"
                                       value="{{ old('remarks') }}" placeholder="Optional cold-chain check, seal integrity, discrepancy or delivery notes...">
                            </div>
                        </div>

                        <div class="rounded-3 border overflow-hidden mb-3" style="border-color: var(--sw-border) !important;">
                            <div class="table-responsive">
                                <table class="sw-table">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th class="text-center">Req / Ful / Rem</th>
                                            <th class="text-center" style="width: 90px;">Delivered</th>
                                            <th class="text-center" style="width: 90px;">Accepted</th>
                                            <th class="text-center" style="width: 90px;">Rejected</th>
                                            <th style="width: 145px;">Lot / Batch No.</th>
                                            <th style="width: 145px;">Expiry Date</th>
                                            <th>Discrepancy / Rejection Reason</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($selectedReceivingRequest->items as $idx => $item)
                                            @php
                                                $rem = max(0, (int) $item->quantity_requested - (int) $item->quantity_fulfilled);
                                            @endphp
                                            <tr>
                                                <td>
                                                    <input type="hidden" name="items[{{ $idx }}][order_request_item_id]" value="{{ $item->id }}">
                                                    <div class="fw-semibold">{{ $item->product_name }}</div>
                                                    <span class="font-monospace" style="font-size: 0.71rem; color: var(--sw-muted);">{{ $item->medicine_code }} &bull; {{ $item->unit }}</span>
                                                </td>
                                                <td class="text-center font-monospace text-nowrap">
                                                    {{ $item->quantity_requested }} / <span class="text-success">{{ $item->quantity_fulfilled }}</span> / <strong class="text-primary">{{ $rem }}</strong>
                                                </td>
                                                <td>
                                                    <input type="number" min="0" name="items[{{ $idx }}][delivered_quantity]"
                                                           class="sw-input text-center font-monospace" style="height: 31px;"
                                                           value="{{ old("items.{$idx}.delivered_quantity", $rem) }}" required>
                                                </td>
                                                <td>
                                                    <input type="number" min="0" name="items[{{ $idx }}][accepted_quantity]"
                                                           class="sw-input text-center font-monospace text-success fw-bold" style="height: 31px;"
                                                           value="{{ old("items.{$idx}.accepted_quantity", $rem) }}" required>
                                                </td>
                                                <td>
                                                    <input type="number" min="0" name="items[{{ $idx }}][rejected_quantity]"
                                                           class="sw-input text-center font-monospace text-danger" style="height: 31px;"
                                                           value="{{ old("items.{$idx}.rejected_quantity", 0) }}" required>
                                                </td>
                                                <td>
                                                    <input type="text" name="items[{{ $idx }}][lot_number]"
                                                           class="sw-input font-monospace" style="height: 31px;"
                                                           value="{{ old("items.{$idx}.lot_number", 'LOT-' . date('Ym') . '-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT)) }}"
                                                           placeholder="LOT-XXXX">
                                                </td>
                                                <td>
                                                    <input type="date" name="items[{{ $idx }}][expiry_date]"
                                                           class="sw-input" style="height: 31px;"
                                                           value="{{ old("items.{$idx}.expiry_date", date('Y-m-d', strtotime('+18 months'))) }}">
                                                </td>
                                                <td>
                                                    <input type="text" name="items[{{ $idx }}][rejection_reason]"
                                                           class="sw-input" style="height: 31px;"
                                                           value="{{ old("items.{$idx}.rejection_reason") }}"
                                                           placeholder="Damaged / expired / missing">
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="confirm_now" value="1" id="confirmNowCheck">
                                <label class="form-check-label small fw-semibold" for="confirmNowCheck">
                                    Confirm receipt immediately &amp; post accepted quantities to Pharmacy inventory
                                </label>
                            </div>
                            <button type="submit" class="sw-btn-success">
                                <i class="bi bi-check2-circle"></i>
                                <span>Save Delivery Record</span>
                            </button>
                        </div>
                    </form>
                </div>
            @elseif(! $canRecordReceiving)
                <div class="p-4 small" style="color: var(--sw-muted);">
                    <i class="bi bi-lock me-1"></i> Recording incoming deliveries requires `pms.receiving.record` permission.
                </div>
            @endif

            {{-- Sub-block 3C: Delivery Receiving Records History --}}
            <div class="sw-subblock-header">
                <h3 class="sw-subblock-title">
                    <i class="bi bi-clipboard-check me-1 text-success"></i>Delivery Receiving Records
                </h3>
                <span class="sw-showing-pill">{{ $receivings->total() }} Record(s)</span>
            </div>

            <div class="sw-filter-body">
                <form method="GET" action="{{ route('pharmacy.orders.index') }}" id="rcvFilterForm" class="sw-filter-grid-3">
                    <div>
                        <label class="sw-filter-label" for="rcvSearchInput">
                            <i class="bi bi-search me-1"></i>Search Receiving Records
                        </label>
                        <div class="sw-input-wrap">
                            <i class="bi bi-search"></i>
                            <input type="text" id="rcvSearchInput" name="rcv_search" class="sw-input has-icon"
                                   value="{{ request('rcv_search') }}" placeholder="Search RCV-..., DR ref, order ref..."
                                   autocomplete="off">
                        </div>
                    </div>

                    <div>
                        <label class="sw-filter-label" for="rcvStatusSelect">Receiving Status</label>
                        <select id="rcvStatusSelect" name="rcv_status" class="sw-select">
                            <option value="">All Statuses</option>
                            @foreach($receivingStatuses as $st)
                                <option value="{{ $st }}" {{ request('rcv_status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>

            <div id="rcvTableWrap">
            <div class="table-responsive sw-table-scroll">
                <table class="sw-table">
                    <thead>
                        <tr>
                            <th>Receiving No.</th>
                            <th>Delivery Ref</th>
                            <th>Received Date</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($receivings as $rcv)
                            @php
                                $rcvPill = match($rcv->status) {
                                    'Fully Received'             => 'sw-pill-paid',
                                    'Partially Received'         => 'sw-pill-teal',
                                    'Completed with Discrepancy' => 'sw-pill-pending',
                                    default                      => 'sw-pill-void',
                                };
                                $isPendingConfirm = in_array($rcv->status, [
                                    \App\Models\PharmacySupplyReceiving::STATUS_PENDING_RECEIPT,
                                    \App\Models\PharmacySupplyReceiving::STATUS_RECEIVING_IN_PROGRESS,
                                ], true);
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('pharmacy.supply-requests.receiving.show', $rcv) }}" class="sw-code-mono">{{ $rcv->receiving_no }}</a>
                                </td>
                                <td class="font-monospace">{{ $rcv->delivery_reference }}</td>
                                <td style="color: var(--sw-muted);">{{ $rcv->received_date?->format('M d, Y') }}</td>
                                <td class="text-center"><span class="sw-pill {{ $rcvPill }}">{{ $rcv->status }}</span></td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        @if($isPendingConfirm && $canConfirmReceiving)
                                            <form method="POST" action="{{ route('pharmacy.supply-requests.receiving.confirm', $rcv) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success py-0 px-2 fw-semibold" title="Confirm Receipt & Update Stock">
                                                    <i class="bi bi-check2-circle"></i> Confirm
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('pharmacy.supply-requests.receiving.show', $rcv) }}" class="btn btn-sm btn-outline-primary py-0 px-2">View</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5" style="color: var(--sw-muted);">
                                    No delivery receiving records logged yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($receivings->hasPages())
                <div class="sw-card-footer">
                    {{ $receivings->links() }}
                </div>
            @endif
            </div>
        </div>
    </section>

</div>

{{-- Cancel Submitted Supply Request Modal --}}
<div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-labelledby="cancelOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" id="cancelOrderModalForm" action="">
                @csrf
                <div class="modal-header border-bottom">
                    <h6 class="modal-title fw-bold text-warning-emphasis" id="cancelOrderModalLabel">
                        <i class="bi bi-x-circle me-1 text-warning"></i>Cancel Supply Request
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body small">
                    <p class="mb-2">
                        Are you sure you want to cancel Submitted request <strong class="font-monospace" id="cancelOrderModalRef"></strong>?
                    </p>
                    <label class="form-label fw-semibold mb-1" for="cancelOrderModalReason">
                        Cancellation Reason <span class="text-muted fw-normal">(Optional)</span>
                    </label>
                    <input type="text" id="cancelOrderModalReason" name="cancellation_reason"
                           class="form-control form-control-sm" maxlength="500"
                           placeholder="e.g. Incorrect quantity or duplicate request">
                </div>
                <div class="modal-footer border-top py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Keep Request</button>
                    <button type="submit" class="btn btn-sm btn-warning fw-semibold">
                        <i class="bi bi-x-circle me-1"></i>Confirm Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Delete Draft Supply Request Modal --}}
<div class="modal fade" id="deleteOrderModal" tabindex="-1" aria-labelledby="deleteOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" id="deleteOrderModalForm" action="">
                @csrf
                @method('DELETE')
                <div class="modal-header border-bottom">
                    <h6 class="modal-title fw-bold text-danger" id="deleteOrderModalLabel">
                        <i class="bi bi-trash me-1"></i>Delete Draft Supply Request
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body small">
                    <p class="mb-0">
                        Permanently delete draft request <strong class="font-monospace" id="deleteOrderModalRef"></strong>? This action cannot be undone.
                    </p>
                </div>
                <div class="modal-footer border-top py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-semibold">
                        <i class="bi bi-trash me-1"></i>Delete Draft
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody  = document.getElementById('orderItemsBody');
    const addBtn = document.getElementById('addOrderItemRowBtn');
    if (tbody) {
        let rowIdx = 1;

        function bindRowEvents(row) {
            if (!row) return;
            const picker    = row.querySelector('.catalog-product-picker');
            const codeInput = row.querySelector('.item-code-input');
            const idInput   = row.querySelector('.item-id-input');
            const nameInput = row.querySelector('.item-name-input');
            const unitInput = row.querySelector('.item-unit-input');
            const removeBtn = row.querySelector('.remove-item-btn');

            if (picker) {
                picker.addEventListener('change', function () {
                    const opt = picker.options[picker.selectedIndex];
                    if (opt && opt.value) {
                        codeInput.value = opt.value;
                        idInput.value   = opt.getAttribute('data-id') || '';
                        nameInput.value = opt.getAttribute('data-name') || '';
                        unitInput.value = opt.getAttribute('data-unit') || 'unit';
                    }
                });
            }

            if (removeBtn) {
                removeBtn.addEventListener('click', function () {
                    if (tbody.querySelectorAll('.order-item-row').length > 1) {
                        row.remove();
                        refreshRemoveButtons();
                    }
                });
            }
        }

        function refreshRemoveButtons() {
            const rows = tbody.querySelectorAll('.order-item-row');
            rows.forEach(function (r) {
                const btn = r.querySelector('.remove-item-btn');
                if (btn) btn.disabled = rows.length <= 1;
            });
        }

        bindRowEvents(tbody.querySelector('.order-item-row'));

        if (addBtn) {
            addBtn.addEventListener('click', function () {
                const firstRow = tbody.querySelector('.order-item-row');
                const clone    = firstRow.cloneNode(true);
                const idx      = rowIdx++;

                clone.querySelector('.catalog-product-picker').selectedIndex = 0;
                const codeIn = clone.querySelector('.item-code-input');
                codeIn.name  = `items[${idx}][medicine_code]`;
                codeIn.value = '';

                const idIn = clone.querySelector('.item-id-input');
                idIn.name  = `items[${idx}][product_id]`;
                idIn.value = '';

                const nameIn = clone.querySelector('.item-name-input');
                nameIn.name  = `items[${idx}][product_name]`;
                nameIn.value = '';

                const qtyIn = clone.querySelector('input[type="number"]');
                qtyIn.name  = `items[${idx}][quantity_requested]`;
                qtyIn.value = '50';

                const unitIn = clone.querySelector('.item-unit-input');
                unitIn.name  = `items[${idx}][unit]`;
                unitIn.value = 'unit';

                const specIn = clone.querySelector('input[placeholder="Optional specs"]');
                specIn.name  = `items[${idx}][specifications]`;
                specIn.value = '';

                tbody.appendChild(clone);
                bindRowEvents(clone);
                refreshRemoveButtons();
            });
        }
    }

    // Live Order Reference & Status filter in Request Tracking (debounced AJAX, keeps input focus)
    const rtForm   = document.getElementById('rtOrderRefSearchForm');
    const rtInput  = document.getElementById('rtSearchInput');
    const rtStatus = document.getElementById('rtStatusSelect');
    const rtWrap   = document.getElementById('rtOrdersTableWrap');

    if (rtForm && rtInput && rtWrap) {
        let rtTimer = null;
        let rtAbort = null;

        async function runOrderRefSearch() {
            const url = new URL(rtForm.action, window.location.origin);
            const currentParams = new URLSearchParams(window.location.search);
            currentParams.forEach((v, k) => {
                if (k !== 'search' && k !== 'status' && k !== 'page') {
                    url.searchParams.set(k, v);
                }
            });

            const q = rtInput.value.trim();
            if (q !== '') {
                url.searchParams.set('search', q);
            }

            if (rtStatus && rtStatus.value !== '') {
                url.searchParams.set('status', rtStatus.value);
            }

            if (rtAbort) rtAbort.abort();
            rtAbort = new AbortController();

            rtWrap.style.opacity = '0.55';
            rtWrap.style.transition = 'opacity 0.15s ease';

            try {
                const res = await fetch(url.toString(), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                    signal: rtAbort.signal
                });
                if (!res.ok) return;
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextWrap = doc.getElementById('rtOrdersTableWrap');
                if (nextWrap) {
                    rtWrap.innerHTML = nextWrap.innerHTML;
                    window.history.replaceState({}, '', url.toString());
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    console.error('Order reference search failed:', err);
                }
            } finally {
                rtWrap.style.opacity = '1';
            }
        }

        rtInput.addEventListener('input', function () {
            clearTimeout(rtTimer);
            rtTimer = setTimeout(runOrderRefSearch, 250);
        });

        if (rtStatus) {
            rtStatus.addEventListener('change', function () {
                clearTimeout(rtTimer);
                runOrderRefSearch();
            });
        }

        rtForm.addEventListener('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            clearTimeout(rtTimer);
            runOrderRefSearch();
        }, true);
    }

    // Live Receiving Records search & status filter (debounced AJAX, keeps input focus)
    const rcvForm   = document.getElementById('rcvFilterForm');
    const rcvInput  = document.getElementById('rcvSearchInput');
    const rcvStatus = document.getElementById('rcvStatusSelect');
    const rcvWrap   = document.getElementById('rcvTableWrap');

    if (rcvForm && rcvInput && rcvWrap) {
        let rcvTimer = null;
        let rcvAbort = null;

        async function runReceivingFilter() {
            const url = new URL(rcvForm.action, window.location.origin);
            const currentParams = new URLSearchParams(window.location.search);
            currentParams.forEach((v, k) => {
                if (k !== 'rcv_search' && k !== 'rcv_status' && k !== 'receiving_page') {
                    url.searchParams.set(k, v);
                }
            });

            const q = rcvInput.value.trim();
            if (q !== '') {
                url.searchParams.set('rcv_search', q);
            }

            if (rcvStatus && rcvStatus.value !== '') {
                url.searchParams.set('rcv_status', rcvStatus.value);
            }

            if (rcvAbort) rcvAbort.abort();
            rcvAbort = new AbortController();

            rcvWrap.style.opacity = '0.55';
            rcvWrap.style.transition = 'opacity 0.15s ease';

            try {
                const res = await fetch(url.toString(), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                    signal: rcvAbort.signal
                });
                if (!res.ok) return;
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextWrap = doc.getElementById('rcvTableWrap');
                if (nextWrap) {
                    rcvWrap.innerHTML = nextWrap.innerHTML;
                    window.history.replaceState({}, '', url.toString());
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    console.error('Receiving records filter failed:', err);
                }
            } finally {
                rcvWrap.style.opacity = '1';
            }
        }

        rcvInput.addEventListener('input', function () {
            clearTimeout(rcvTimer);
            rcvTimer = setTimeout(runReceivingFilter, 250);
        });

        if (rcvStatus) {
            rcvStatus.addEventListener('change', function () {
                clearTimeout(rcvTimer);
                runReceivingFilter();
            });
        }

        rcvForm.addEventListener('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            clearTimeout(rcvTimer);
            runReceivingFilter();
        }, true);
    }

    // Delegated handlers for Cancel (Submitted only) & Delete (Draft only) actions inside More Options (⋮) menu
    const cancelModalEl   = document.getElementById('cancelOrderModal');
    const cancelForm      = document.getElementById('cancelOrderModalForm');
    const cancelRefEl     = document.getElementById('cancelOrderModalRef');
    const cancelReasonEl  = document.getElementById('cancelOrderModalReason');

    const deleteModalEl   = document.getElementById('deleteOrderModal');
    const deleteForm      = document.getElementById('deleteOrderModalForm');
    const deleteRefEl     = document.getElementById('deleteOrderModalRef');

    document.addEventListener('click', function (e) {
        const cancelBtn = e.target.closest('.js-cancel-order-btn');
        if (cancelBtn && cancelModalEl && cancelForm) {
            cancelForm.action = cancelBtn.getAttribute('data-action') || '';
            if (cancelRefEl) cancelRefEl.textContent = cancelBtn.getAttribute('data-ref') || '';
            if (cancelReasonEl) cancelReasonEl.value = '';
            if (window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(cancelModalEl).show();
            }
            return;
        }

        const deleteBtn = e.target.closest('.js-delete-order-btn');
        if (deleteBtn && deleteModalEl && deleteForm) {
            deleteForm.action = deleteBtn.getAttribute('data-action') || '';
            if (deleteRefEl) deleteRefEl.textContent = deleteBtn.getAttribute('data-ref') || '';
            if (window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(deleteModalEl).show();
            }
        }
    });
});
</script>
@endpush
@endsection
