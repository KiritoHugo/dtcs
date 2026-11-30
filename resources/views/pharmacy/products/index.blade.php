@extends('layouts.app')

@section('title', 'Products & Pricing — Pharmacy Inventory')
@section('page-title', 'Products & Pricing')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.inventory.items') }}" class="text-decoration-none">Inventory</a></li>
    <li class="breadcrumb-item active">Products &amp; Pricing</li>
@endsection

@push('styles')
<style>
    /* ══════════════════════════════════════════════════════════════════
       DTCS HIMS — PHARMACY PRODUCTS & PRICING UI (Sales Records Style)
    ══════════════════════════════════════════════════════════════════ */
    .products-ws {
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
        --sw-purple: #6d28d9;
        --sw-teal: #0f766e;
        --sw-radius: 14px;
        --sw-shadow: 0 3px 14px rgba(15, 23, 42, 0.045);

        color: var(--sw-ink);
        display: flex;
        flex-direction: column;
        gap: 16px;
        max-width: 100%;
        min-width: 0;
    }

    html[data-theme="dark"] .products-ws,
    html[data-bs-theme="dark"] .products-ws {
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

    /* ── 1. Page Header Bar ── */
    .products-ws .sw-top-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .products-ws .sw-top-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .products-ws .sw-top-icon {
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

    .products-ws .sw-top-title {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.2;
    }

    .products-ws .sw-top-sub {
        font-size: 0.8125rem;
        color: var(--sw-muted);
        margin: 2px 0 0 0;
    }

    .products-ws .sw-top-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }

    .products-ws .sw-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 36px;
        padding: 0 15px;
        border-radius: 9px;
        background: var(--sw-blue);
        border: 1px solid var(--sw-blue);
        color: #ffffff !important;
        font-size: 0.8125rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        box-shadow: 0 3px 10px rgba(29, 111, 235, 0.22);
        transition: background-color 0.15s ease;
    }

    .products-ws .sw-btn-primary:hover {
        background: var(--sw-blue-hover);
        border-color: var(--sw-blue-hover);
    }

    /* ── 2. Surface Cards & Integrated Filter Panel ── */
    .products-ws .sw-card {
        background: var(--sw-surface);
        border: 1px solid var(--sw-border);
        border-radius: var(--sw-radius);
        box-shadow: var(--sw-shadow);
        overflow: hidden;
        min-width: 0;
    }

    .products-ws .sw-card-header {
        padding: 14px 18px;
        border-bottom: 1px solid var(--sw-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .products-ws .sw-card-header-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .products-ws .sw-section-icon {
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

    .products-ws .sw-section-icon.is-green { background: #16a34a; }
    .products-ws .sw-section-icon.is-amber { background: #d97706; }

    .products-ws .sw-card-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.25;
    }

    .products-ws .sw-card-sub {
        font-size: 0.76rem;
        color: var(--sw-muted);
        margin: 1px 0 0 0;
    }

    .products-ws .sw-showing-pill {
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

    .products-ws .sw-filter-body {
        padding: 13px 18px;
        border-bottom: 1px solid var(--sw-border);
        background: var(--sw-surface);
    }

    .products-ws .sw-filter-grid {
        display: grid;
        grid-template-columns: minmax(220px, 2.2fr) minmax(135px, 1fr) minmax(145px, 1fr) minmax(145px, 1fr) auto;
        gap: 10px;
        align-items: end;
    }

    .products-ws .sw-filter-grid-compact {
        display: grid;
        grid-template-columns: minmax(220px, 1fr) auto;
        gap: 10px;
        align-items: end;
    }

    .products-ws .sw-filter-label {
        display: block;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--sw-ink-secondary);
        margin-bottom: 5px;
        white-space: nowrap;
    }

    .products-ws .sw-input-wrap {
        position: relative;
    }

    .products-ws .sw-input-wrap i {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--sw-muted);
        font-size: 0.8rem;
        pointer-events: none;
    }

    .products-ws .sw-input,
    .products-ws .sw-select {
        width: 100%;
        height: 35px;
        border-radius: 8px;
        border: 1px solid var(--sw-border-strong);
        background: var(--sw-surface);
        color: var(--sw-ink);
        font-size: 0.79rem;
        padding: 0 10px;
        outline: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .products-ws .sw-input.has-icon {
        padding-left: 29px;
    }

    .products-ws .sw-input:focus,
    .products-ws .sw-select:focus {
        border-color: var(--sw-blue);
        box-shadow: 0 0 0 3px rgba(29, 111, 235, 0.12);
    }

    .products-ws .sw-filter-actions {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        white-space: nowrap;
    }

    .products-ws .sw-btn-clear {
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
        transition: background-color 0.15s ease;
    }

    .products-ws .sw-btn-clear:hover {
        background: var(--sw-surface-soft);
        color: var(--sw-ink);
    }

    .products-ws .sw-btn-apply {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 35px;
        padding: 0 15px;
        border-radius: 8px;
        background: var(--sw-blue);
        border: 1px solid var(--sw-blue);
        color: #ffffff;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: background-color 0.15s ease;
    }

    .products-ws .sw-btn-apply:hover {
        background: var(--sw-blue-hover);
    }

    /* ── 4. Tables & Pills ── */
    .products-ws .sw-table-scroll {
        max-height: 460px;
        overflow-y: auto;
        overflow-x: auto;
        scrollbar-width: thin;
        scrollbar-color: var(--sw-border-strong) transparent;
    }

    .products-ws .sw-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin: 0;
        font-size: 0.8rem;
    }

    .products-ws .sw-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #f5f8fc;
        color: var(--sw-ink-secondary);
        font-size: 0.74rem;
        font-weight: 700;
        padding: 11px 12px;
        border-bottom: 1px solid var(--sw-border);
        white-space: nowrap;
    }

    html[data-theme="dark"] .products-ws .sw-table thead th,
    html[data-bs-theme="dark"] .products-ws .sw-table thead th {
        background: var(--sw-surface-soft);
    }

    .products-ws .sw-table tbody td {
        padding: 12px 12px;
        border-bottom: 1px solid var(--sw-border);
        vertical-align: middle;
        color: var(--sw-ink);
    }

    .products-ws .sw-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .products-ws .sw-table tbody tr:hover {
        background: rgba(29, 111, 235, 0.025);
    }

    .products-ws .sw-table th:first-child,
    .products-ws .sw-table td:first-child {
        padding-left: 18px;
    }

    .products-ws .sw-table th:last-child,
    .products-ws .sw-table td:last-child {
        padding-right: 18px;
    }

    .products-ws .sw-code-mono {
        font-family: 'IBM Plex Mono', monospace;
        font-weight: 700;
        font-size: 0.79rem;
        color: var(--sw-blue);
        white-space: nowrap;
    }

    .products-ws .sw-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.71rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .products-ws .sw-pill-blue    { background: #e0edff; color: #1d4ed8; }
    .products-ws .sw-pill-teal    { background: #ccfbf1; color: #0f766e; }
    .products-ws .sw-pill-paid    { background: #dcfce7; color: #15803d; }
    .products-ws .sw-pill-pending { background: #fef3c7; color: #b45309; }
    .products-ws .sw-pill-unpaid  { background: #fee2e2; color: #b91c1c; }
    .products-ws .sw-pill-void    { background: #f1f5f9; color: #64748b; }

    .products-ws .sw-btn-adjust {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 29px;
        padding: 0 11px;
        border-radius: 7px;
        background: var(--sw-blue-soft);
        border: 1px solid rgba(29, 111, 235, 0.25);
        color: var(--sw-blue);
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .products-ws .sw-btn-adjust:hover {
        background: var(--sw-blue);
        border-color: var(--sw-blue);
        color: #ffffff;
    }

    .products-ws .sw-card-footer {
        padding: 12px 18px;
        border-top: 1px solid var(--sw-border);
        background: var(--sw-surface);
    }

    @media (max-width: 1399.98px) {
        .products-ws .sw-kpi-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 1199.98px) {
        .products-ws .sw-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .products-ws .sw-filter-grid .sw-filter-actions {
            grid-column: 1 / -1;
            justify-content: flex-start;
        }
    }

    @media (max-width: 767.98px) {
        .products-ws .sw-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .products-ws .sw-filter-grid,
        .products-ws .sw-filter-grid-compact {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 575.98px) {
        .products-ws .sw-kpi-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="products-ws">

    {{-- Top Alert Messages --}}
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
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════════════
         SECTION 1 — PRODUCT CATALOG
    ═══════════════════════════════════════════════════════════════════════ --}}
    <section id="section-product-catalog">
        <div class="sw-card">
            <div class="sw-card-header">
                <div class="sw-top-left">
                    <div class="sw-top-icon" aria-hidden="true">
                        <i class="bi bi-tags-fill"></i>
                    </div>
                    <div>
                        <h1 class="sw-top-title">Products &amp; Pricing</h1>
                        <p class="sw-top-sub">Register pharmacy medicines, maintain catalog details, and manage approved POS selling prices</p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="sw-showing-pill">
                        Showing {{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }} of {{ $products->total() }} Products
                    </span>
                    @if(auth()->user()?->hasPermission('pms.products.create'))
                        <button type="button" class="sw-btn-primary" style="height: 33px; padding: 0 13px; font-size: 0.78rem;" data-bs-toggle="modal" data-bs-target="#registerProductModal">
                            <i class="bi bi-plus-circle"></i>
                            <span>Add New Medicine</span>
                        </button>
                    @endif
                </div>
            </div>

            <div class="sw-filter-body">
                <form method="GET" action="{{ route('pharmacy.products.index') }}" class="sw-filter-grid">
                    <div>
                        <label class="sw-filter-label" for="prodSearchInput">
                            <i class="bi bi-search me-1"></i>Search Product Catalog
                        </label>
                        <div class="sw-input-wrap">
                            <i class="bi bi-search"></i>
                            <input type="text" id="prodSearchInput" name="search" value="{{ request('search') }}"
                                   class="sw-input has-icon"
                                   placeholder="SKU, Generic Name, Brand Name, Manufacturer...">
                        </div>
                    </div>

                    <div>
                        <label class="sw-filter-label" for="prodStatusSelect">Product Status</label>
                        <select id="prodStatusSelect" name="status" class="sw-select">
                            <option value="">All Statuses</option>
                            @foreach(['Active', 'Draft', 'Pending Approval', 'Inactive / Discontinued'] as $st)
                                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="sw-filter-label" for="prodCategorySelect">Category</label>
                        <select id="prodCategorySelect" name="category" class="sw-select">
                            <option value="">All Categories</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="sw-filter-label" for="prodPricingStatusSelect">Pricing Status</label>
                        <select id="prodPricingStatusSelect" name="pricing_status" class="sw-select">
                            <option value="">All Pricing Statuses</option>
                            @foreach(['Active', 'Pending Approval', 'Approved', 'Scheduled', 'Draft', 'Rejected'] as $prSt)
                                <option value="{{ $prSt }}" {{ request('pricing_status') === $prSt ? 'selected' : '' }}>{{ $prSt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sw-filter-actions">
                        <button type="submit" class="sw-btn-apply">
                            <i class="bi bi-funnel"></i>
                            <span>Filter</span>
                        </button>
                        <a href="{{ route('pharmacy.products.index') }}" class="sw-btn-clear" title="Reset">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </form>
            </div>

            <div class="table-responsive sw-table-scroll">
                <table class="sw-table">
                    <thead>
                        <tr>
                            <th style="width: 12%;">SKU</th>
                            <th style="width: 26%;">Brand Name</th>
                            <th style="width: 16%;">Dosage</th>
                            <th class="text-center" style="width: 12%;">Current Stock</th>
                            <th class="text-end" style="width: 12%;">Acquisition Cost</th>
                            <th class="text-end" style="width: 12%;">Approved Selling Price</th>
                            <th class="text-end" style="width: 10%;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($products as $product)
                            @php
                                $codeKey      = strtolower(trim($product->sku));
                                $nameKey      = strtolower(trim($product->medication_name));
                                $liveItem     = $stockByCode[$codeKey] ?? ($stockByName[$nameKey] ?? null);
                                $liveQty      = ($product->status === 'Active' && $liveItem) ? (int) $liveItem->availableQuantity : 0;
                                $stockUnit    = trim((string) ($product->stock_tracking_unit ?: $product->unit ?: 'unit'));
                                $unitLabel    = \Illuminate\Support\Str::plural($stockUnit, $liveQty);
                                $activePrice  = $product->getActiveSellingPrice();
                                $activeCost   = $product->getActiveAcquisitionCost();
                                $brandDisplay = trim((string) ($product->brand_name ?: $product->medication_name));
                                $genericName  = trim((string) ($product->generic_name ?? ''));
                                $dosageText   = trim(implode(' ', array_filter([$product->strength, $product->dosage_form])));
                            @endphp
                            <tr>
                                <td>
                                    <span class="sw-code-mono">{{ $product->sku }}</span>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $brandDisplay }}</div>
                                    @if($genericName !== '' && strcasecmp($genericName, $brandDisplay) !== 0)
                                        <div style="font-size: 0.73rem; color: var(--sw-muted);">{{ $genericName }}</div>
                                    @endif
                                </td>
                                <td style="color: var(--sw-ink-secondary);">
                                    {{ $dosageText ?: '—' }}
                                </td>
                                <td class="text-center text-nowrap">
                                    @if($product->status === 'Active')
                                        <span class="fw-bold {{ $liveQty <= $product->reorder_level ? 'text-danger' : '' }}">
                                            {{ number_format($liveQty) }}
                                        </span>
                                        <span style="font-size: 0.74rem; color: var(--sw-muted);">{{ $unitLabel }}</span>
                                    @else
                                        <span style="color: var(--sw-muted);">0 {{ $unitLabel }}</span>
                                    @endif
                                </td>
                                <td class="text-end font-monospace text-nowrap" style="color: var(--sw-ink-secondary);">
                                    &#8369;{{ number_format($activeCost, 2) }}
                                </td>
                                <td class="text-end text-nowrap">
                                    @if($activePrice > 0)
                                        <span class="fw-bold font-monospace" style="color: #15803d;">&#8369;{{ number_format($activePrice, 2) }}</span>
                                    @else
                                        <span class="sw-pill sw-pill-pending">Unapproved</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if($canAdjustPricing)
                                        <button type="button"
                                                class="sw-btn-adjust select-product-btn"
                                                data-bs-toggle="modal"
                                                data-bs-target="#adjustPriceModal"
                                                data-id="{{ $product->id }}"
                                                data-sku="{{ $product->sku }}"
                                                data-name="{{ $product->medication_name }}"
                                                data-price="{{ number_format($activePrice, 2, '.', '') }}"
                                                data-cost="{{ number_format($activeCost, 2, '.', '') }}">
                                            <i class="bi bi-sliders"></i>
                                            <span>Adjust</span>
                                        </button>
                                    @else
                                        <span style="color: var(--sw-muted);">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5" style="color: var(--sw-muted);">
                                    <i class="bi bi-journal-x fs-3 d-block mb-2 opacity-50"></i>
                                    No pharmacy products matched your filter criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($products->hasPages())
                <div class="sw-card-footer">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         SECTION 2 — PRODUCT PRICING
    ═══════════════════════════════════════════════════════════════════════ --}}
    <section id="section-product-pricing" class="d-flex flex-column gap-3">

        {{-- Pending Pricing Governance Queue (Hospital Approval / Super Admin Implementation) --}}
        @if($openPriceAdjustments->isNotEmpty())
        <div class="sw-card">
            <div class="sw-card-header">
                <div class="sw-card-header-left">
                    <div class="sw-section-icon is-amber" aria-hidden="true">
                        <i class="bi bi-clipboard-check-fill"></i>
                    </div>
                    <div>
                        <h2 class="sw-card-title">Active Price Change Requests &amp; Pending Implementations</h2>
                        <p class="sw-card-sub">Controlled price requests require hospital paper approval before DTCS Super Admin system implementation.</p>
                    </div>
                </div>
                <span class="sw-pill sw-pill-pending">{{ $openPriceAdjustments->count() }} Open</span>
            </div>
            <div class="table-responsive sw-table-scroll">
                <table class="sw-table">
                    <thead>
                        <tr>
                            <th>Request No.</th>
                            <th>Product</th>
                            <th class="text-end">Current Price</th>
                            <th class="text-end">Proposed Price</th>
                            <th>Reason</th>
                            <th>Requested By</th>
                            <th>Effective Date</th>
                            <th>Approval Reference</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($openPriceAdjustments as $adj)
                            @php
                                $adjPill = match($adj->status) {
                                    'Approved'  => 'sw-pill-teal',
                                    'Scheduled' => 'sw-pill-blue',
                                    default     => 'sw-pill-pending',
                                };
                            @endphp
                            <tr>
                                <td><span class="sw-code-mono">{{ $adj->request_no }}</span></td>
                                <td class="fw-semibold">
                                    [{{ $adj->product?->sku }}] {{ $adj->product?->medication_name }}
                                </td>
                                <td class="text-end font-monospace text-nowrap">&#8369;{{ number_format((float)$adj->current_selling_price, 2) }}</td>
                                <td class="text-end font-monospace fw-bold text-nowrap" style="color: var(--sw-blue);">&#8369;{{ number_format((float)$adj->proposed_selling_price, 2) }}</td>
                                <td style="color: var(--sw-ink-secondary);">{{ \Illuminate\Support\Str::limit($adj->reason, 48) }}</td>
                                <td>{{ $adj->requestedByUser?->name ?: 'Staff' }}</td>
                                <td class="font-monospace text-nowrap" style="color: var(--sw-muted);">{{ ($adj->effective_date ?: $adj->requested_effective_date)?->format('Y-m-d') }}</td>
                                <td class="font-monospace">{{ $adj->approval_reference_no ?: 'Pending Paper Approval' }}</td>
                                <td><span class="sw-pill {{ $adjPill }}">{{ $adj->status }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </section>

</div>

{{-- Add New Medicine Modal (3 Sections, Auto SKU, Immediate Active Registration, 0 Initial Stock) --}}
@if(auth()->user()?->hasPermission('pms.products.create'))
<div class="modal fade" id="registerProductModal" tabindex="-1" aria-labelledby="registerProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" action="{{ route('pharmacy.products.store') }}" class="modal-content border-0 shadow-lg">
            @csrf
            <input type="hidden" name="return_to" value="products">
            <input type="hidden" name="_modal" value="registerProductModal">

            <div class="modal-header bg-dark text-white py-3 px-4 border-0">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-25 text-primary rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px;">
                        <i class="bi bi-capsule-pill fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-white" id="registerProductModalLabel">Add New Medicine</h5>
                        <div class="small text-white-50">New medicines become <strong>Active</strong> immediately with <strong>0 initial stock</strong> until a delivery is received.</div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4" style="max-height: 70vh; overflow-y: auto;">
                @if($errors->any() && old('_modal') === 'registerProductModal')
                    <div class="alert alert-danger border-0 py-2 px-3 small mb-3">
                        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Please fix the following before saving:</div>
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- 1. Product Information --}}
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 border-bottom pb-2 mb-3">
                        <span class="badge bg-primary-subtle text-primary rounded-pill">1</span>
                        <h6 class="fw-bold text-dark mb-0">Product Information</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold mb-1" for="medSkuInput">SKU / Item Code <span class="text-muted fw-normal">(Auto-generated)</span></label>
                            <input type="text" id="medSkuInput" name="sku" value="{{ old('sku') }}" class="form-control form-control-sm font-monospace bg-light" placeholder="Auto: {{ $nextAutoSku ?? 'MED-PARA-500TAB-10' }}" readonly>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-semibold mb-0" for="medCategoryComboInput">Category <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold text-primary" id="toggleAddCategoryBtn" style="font-size: 0.76rem;">
                                    <i class="bi bi-plus-circle me-1"></i>+ Add New Category
                                </button>
                            </div>
                            <div class="position-relative" id="medCategoryCombobox">
                                <input type="hidden" name="category" id="medCategoryValue" value="{{ old('category') }}">
                                <div class="input-group input-group-sm">
                                    <input type="text"
                                           id="medCategoryComboInput"
                                           class="form-control"
                                           value="{{ old('category') }}"
                                           placeholder="Search or select medicine category..."
                                           autocomplete="off"
                                           required>
                                    <button type="button" class="btn btn-outline-secondary" id="medCategoryComboToggle" tabindex="-1" aria-label="Toggle categories">
                                        <i class="bi bi-chevron-down"></i>
                                    </button>
                                </div>
                                <div id="medCategoryDropdownMenu"
                                     class="dropdown-menu w-100 shadow-sm p-1 mt-1"
                                     style="max-height: 190px; overflow-y: auto; z-index: 1080;">
                                    @foreach($categories as $cat)
                                        <button type="button"
                                                class="dropdown-item small rounded-1 py-1 px-2 med-category-option"
                                                data-value="{{ $cat }}">
                                            {{ $cat }}
                                        </button>
                                    @endforeach
                                    <div id="medCategoryNoMatch" class="dropdown-item-text small text-muted py-1 px-2 d-none">
                                        No matching category. Click <strong>+ Add New Category</strong> to create one.
                                    </div>
                                </div>
                            </div>
                            <div id="inlineAddCategoryBox" class="mt-2 p-2 rounded-2 bg-light border d-none">
                                <label class="form-label small fw-semibold mb-1" for="newCategoryNameInput">New Category Name <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <input type="text" id="newCategoryNameInput" class="form-control" maxlength="80" placeholder="e.g. Antibiotics">
                                    <button type="button" class="btn btn-primary fw-semibold" id="saveNewCategoryBtn">Save</button>
                                    <button type="button" class="btn btn-outline-secondary" id="cancelNewCategoryBtn">Cancel</button>
                                </div>
                                <div id="newCategoryFeedback" class="small mt-1 d-none"></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold mb-1" for="medGenericNameInput">Generic Name <span class="text-danger">*</span></label>
                            <input type="text" id="medGenericNameInput" name="generic_name" value="{{ old('generic_name') }}" class="form-control form-control-sm" placeholder="e.g. Paracetamol" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold mb-1">Brand Name <span class="text-muted fw-normal">(Optional for generic medicines)</span></label>
                            <input type="text" name="brand_name" value="{{ old('brand_name') }}" class="form-control form-control-sm" placeholder="e.g. Biogesic (leave blank if generic)">
                        </div>
                    </div>
                </div>

                {{-- 2. Dosage & Formulation --}}
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 border-bottom pb-2 mb-3">
                        <span class="badge bg-primary-subtle text-primary rounded-pill">2</span>
                        <h6 class="fw-bold text-dark mb-0">Dosage &amp; Formulation</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-4">
                            <label class="form-label small fw-semibold mb-1" for="medStrengthInput">Strength <span class="text-danger">*</span></label>
                            <input type="text" id="medStrengthInput" name="strength" value="{{ old('strength') }}" class="form-control form-control-sm" placeholder="e.g. 500 mg" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label small fw-semibold mb-1" for="medDosageFormSelect">Dosage Form <span class="text-danger">*</span></label>
                            <select id="medDosageFormSelect" name="dosage_form" class="form-select form-select-sm" required>
                                @foreach(['Tablet', 'Capsule', 'Syrup', 'Suspension', 'Injection', 'Vial', 'Ampoule', 'Cream', 'Ointment', 'Drops', 'Inhaler', 'Nebule', 'Sachet', 'Syrup / Suspension', 'Vial / Ampoule', 'Inhaler / Nebule', 'Ointment / Cream', 'Other'] as $df)
                                    <option value="{{ $df }}" {{ old('dosage_form') === $df ? 'selected' : '' }}>{{ $df }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label small fw-semibold mb-1">Route of Administration <span class="text-danger">*</span></label>
                            <select name="route_of_administration" class="form-select form-select-sm" required>
                                @foreach(['Oral', 'Intravenous (IV)', 'Intramuscular (IM)', 'Subcutaneous (SC)', 'Topical', 'Inhalation', 'Ophthalmic / Otic', 'Other'] as $rt)
                                    <option value="{{ $rt }}" {{ old('route_of_administration') === $rt ? 'selected' : '' }}>{{ $rt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label small fw-semibold mb-1">Dispensing Unit <span class="text-danger">*</span></label>
                            <input type="text" name="unit" value="{{ old('unit', 'tablet') }}" class="form-control form-control-sm" placeholder="e.g. tablet, capsule, bottle, vial" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label small fw-semibold mb-1">Packaging Type</label>
                            <select name="packaging_type" class="form-select form-select-sm">
                                @foreach(['Box', 'Blister', 'Pack', 'Bottle', 'Single Unit', 'Vial', 'Ampoule', 'Sachet', 'Standard'] as $pkg)
                                    <option value="{{ $pkg }}" {{ old('packaging_type', 'Box') === $pkg ? 'selected' : '' }}>{{ $pkg }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label small fw-semibold mb-1" for="medPackSizeInput">Pack Size (Units per Pack)</label>
                            <input type="text" id="medPackSizeInput" name="pack_size" value="{{ old('pack_size', '1') }}" class="form-control form-control-sm" placeholder="e.g. 10, 14, 100">
                        </div>
                    </div>
                </div>

                {{-- 3. Inventory & Pricing --}}
                <div>
                    <div class="d-flex align-items-center gap-2 border-bottom pb-2 mb-3">
                        <span class="badge bg-primary-subtle text-primary rounded-pill">3</span>
                        <h6 class="fw-bold text-dark mb-0">Inventory &amp; Pricing</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-4">
                            <label class="form-label small fw-semibold mb-1">Reorder Level <span class="text-danger">*</span></label>
                            <input type="number" name="reorder_level" value="{{ old('reorder_level', 20) }}" min="0" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label small fw-semibold mb-1">Acquisition Cost (₱) <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">₱</span>
                                <input type="number" step="0.01" min="0" name="acquisition_cost" value="{{ old('acquisition_cost', '0.00') }}" class="form-control font-monospace" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label small fw-semibold mb-1">Approved Selling Price (₱) <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">₱</span>
                                <input type="number" step="0.01" min="0.01" name="approved_selling_price" value="{{ old('approved_selling_price') }}" class="form-control font-monospace" placeholder="0.00" required>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Prescription Classification</label>
                            <select name="requires_prescription" class="form-select form-select-sm">
                                <option value="0" {{ (string) old('requires_prescription', '0') === '0' ? 'selected' : '' }}>OTC (No Prescription Required)</option>
                                <option value="1" {{ (string) old('requires_prescription') === '1' ? 'selected' : '' }}>Prescription Required (Rx)</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="small text-muted"><i class="bi bi-info-circle me-1"></i>Initial stock is <strong>0</strong> until physical delivery is received.</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4">
                        <i class="bi bi-check2-circle me-1"></i> Save Medicine
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif

@if($canAdjustPricing)
<div class="modal fade" id="adjustPriceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('pharmacy.pricing.adjust') }}" class="modal-content border-0 shadow" id="priceAdjustmentForm">
            @csrf
            <input type="hidden" name="return_to" value="products">
            <input type="hidden" name="product_id" id="modalPricingProductId" value="">
            <div class="modal-header bg-primary text-white py-3">
                <h6 class="modal-title fw-bold mb-0"><i class="bi bi-tags-fill me-2"></i>Adjust Product Selling Price</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="p-3 rounded-3 bg-light border mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">Selected Product</div>
                            <div class="small fw-bold text-dark" id="selectedProductLabel">—</div>
                        </div>
                        <div class="text-end">
                            <div class="fs-5 fw-bold font-monospace text-primary" id="currentSellingPriceDisplay">₱0.00</div>
                            <div class="small text-muted font-monospace" id="currentCostDisplay">Cost: ₱0.00</div>
                        </div>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Adjustment Type <span class="text-danger">*</span></label>
                        <select name="adjustment_type" id="adjustmentTypeSelect" class="form-select form-select-sm" required>
                            @foreach($adjustmentTypes as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">New Selling Price (₱) <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text fw-bold">₱</span>
                            <input type="number" step="0.01" min="0.01" max="999999.99"
                                   name="new_selling_price" id="newSellingPriceInput"
                                   class="form-control font-monospace fw-bold"
                                   placeholder="0.00" required>
                        </div>
                    </div>
                </div>

                <div class="mb-0">
                    <label class="form-label small fw-bold">Adjustment Reason <span class="text-danger">*</span></label>
                    <textarea name="adjustment_reason" rows="3" class="form-control form-control-sm"
                              placeholder="Provide the official reason for this price adjustment..." required></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary fw-bold px-3">
                    <i class="bi bi-check2-circle me-1"></i> Confirm Price Adjustment
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Move modals directly onto <body> so parent layout stacking contexts / overflow never clip or place them behind the backdrop
    ['registerProductModal', 'adjustPriceModal'].forEach(function (modalId) {
        const modalEl = document.getElementById(modalId);
        if (modalEl && modalEl.parentElement !== document.body) {
            document.body.appendChild(modalEl);
        }
    });

    @if($errors->any() && old('_modal') === 'registerProductModal')
        const regModalEl = document.getElementById('registerProductModal');
        if (regModalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(regModalEl).show();
        }
    @endif

    // ── Single Combined Searchable Category Dropdown & Inline "+ Add New Category" ──
    const comboWrap       = document.getElementById('medCategoryCombobox');
    const comboInput      = document.getElementById('medCategoryComboInput');
    const comboHidden     = document.getElementById('medCategoryValue');
    const comboToggle     = document.getElementById('medCategoryComboToggle');
    const comboMenu       = document.getElementById('medCategoryDropdownMenu');
    const comboNoMatch    = document.getElementById('medCategoryNoMatch');
    const toggleAddCatBtn = document.getElementById('toggleAddCategoryBtn');
    const addCatBox       = document.getElementById('inlineAddCategoryBox');
    const newCatInput     = document.getElementById('newCategoryNameInput');
    const saveCatBtn      = document.getElementById('saveNewCategoryBtn');
    const cancelCatBtn    = document.getElementById('cancelNewCategoryBtn');
    const catFeedback     = document.getElementById('newCategoryFeedback');
    const catStoreUrl     = @json(route('pharmacy.products.categories.store'));
    const csrfToken       = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());

    function getCategoryOptionButtons() {
        return comboMenu ? Array.from(comboMenu.querySelectorAll('.med-category-option')) : [];
    }

    function openComboMenu() {
        if (comboMenu) comboMenu.classList.add('show');
    }

    function closeComboMenu() {
        if (comboMenu) comboMenu.classList.remove('show');
    }

    function filterComboOptions(showAll) {
        if (!comboInput || !comboMenu) return;
        const term = showAll ? '' : comboInput.value.trim().toLowerCase();
        let visibleCount = 0;

        getCategoryOptionButtons().forEach(function (btn) {
            const val = (btn.getAttribute('data-value') || '').toLowerCase();
            const match = term === '' || val.includes(term);
            btn.classList.toggle('d-none', !match);
            btn.classList.toggle('active', comboHidden && comboHidden.value.toLowerCase() === val);
            if (match) visibleCount++;
        });

        if (comboNoMatch) {
            comboNoMatch.classList.toggle('d-none', visibleCount > 0);
        }
    }

    function selectCategoryValue(value) {
        if (comboHidden) comboHidden.value = value;
        if (comboInput) {
            comboInput.value = value;
            comboInput.setCustomValidity('');
        }
        filterComboOptions(true);
        closeComboMenu();
    }

    function bindOptionButton(btn) {
        btn.addEventListener('mousedown', function (e) {
            e.preventDefault();
            selectCategoryValue(btn.getAttribute('data-value') || '');
        });
    }

    getCategoryOptionButtons().forEach(bindOptionButton);

    if (comboInput) {
        comboInput.addEventListener('focus', function () {
            filterComboOptions(false);
            openComboMenu();
        });

        comboInput.addEventListener('input', function () {
            const typed = comboInput.value.trim().toLowerCase();
            const exact = getCategoryOptionButtons().find(
                (b) => (b.getAttribute('data-value') || '').toLowerCase() === typed
            );
            if (exact) {
                if (comboHidden) comboHidden.value = exact.getAttribute('data-value') || '';
                comboInput.setCustomValidity('');
            } else {
                if (comboHidden) comboHidden.value = '';
                comboInput.setCustomValidity(typed === '' ? '' : 'Please select an existing category or use + Add New Category.');
            }
            filterComboOptions(false);
            openComboMenu();
        });
    }

    if (comboToggle) {
        comboToggle.addEventListener('click', function () {
            if (!comboMenu) return;
            if (comboMenu.classList.contains('show')) {
                closeComboMenu();
            } else {
                filterComboOptions(true);
                openComboMenu();
                if (comboInput) comboInput.focus();
            }
        });
    }

    document.addEventListener('click', function (e) {
        if (comboWrap && !comboWrap.contains(e.target)) {
            closeComboMenu();
        }
    });

    function showCatFeedback(msg, isError) {
        if (!catFeedback) return;
        catFeedback.textContent = msg;
        catFeedback.classList.remove('d-none', 'text-danger', 'text-success');
        catFeedback.classList.add(isError ? 'text-danger' : 'text-success');
    }

    function resetAddCatBox(hideBox) {
        if (newCatInput) newCatInput.value = '';
        if (catFeedback && hideBox) catFeedback.classList.add('d-none');
        if (addCatBox && hideBox) addCatBox.classList.add('d-none');
    }

    if (toggleAddCatBtn && addCatBox) {
        toggleAddCatBtn.addEventListener('click', function () {
            const willShow = addCatBox.classList.contains('d-none');
            addCatBox.classList.toggle('d-none');
            if (catFeedback) catFeedback.classList.add('d-none');
            if (willShow && newCatInput) {
                closeComboMenu();
                newCatInput.focus();
            }
        });
    }

    if (cancelCatBtn) {
        cancelCatBtn.addEventListener('click', function () {
            resetAddCatBox(true);
        });
    }

    async function submitNewCategory() {
        if (!newCatInput || !saveCatBtn || !comboMenu) return;
        const rawName = newCatInput.value.trim();
        if (rawName.length < 2) {
            showCatFeedback('Please enter a category name (at least 2 characters).', true);
            newCatInput.focus();
            return;
        }

        saveCatBtn.disabled = true;
        saveCatBtn.textContent = 'Saving...';

        try {
            const resp = await fetch(catStoreUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ name: rawName }),
            });
            const data = await resp.json();

            if (!resp.ok) {
                const errMsg = (data.errors && data.errors.name && data.errors.name[0])
                    || data.message
                    || 'Unable to add category.';
                showCatFeedback(errMsg, true);
                return;
            }

            const newName = data.name;
            let existingBtn = getCategoryOptionButtons().find(
                (b) => (b.getAttribute('data-value') || '').toLowerCase() === newName.toLowerCase()
            );
            if (!existingBtn) {
                existingBtn = document.createElement('button');
                existingBtn.type = 'button';
                existingBtn.className = 'dropdown-item small rounded-1 py-1 px-2 med-category-option';
                existingBtn.setAttribute('data-value', newName);
                existingBtn.textContent = newName;
                bindOptionButton(existingBtn);

                const insertBeforeBtn = getCategoryOptionButtons().find(
                    (b) => (b.getAttribute('data-value') || '').localeCompare(newName, undefined, { sensitivity: 'base' }) > 0
                );
                if (insertBeforeBtn) {
                    comboMenu.insertBefore(existingBtn, insertBeforeBtn);
                } else if (comboNoMatch) {
                    comboMenu.insertBefore(existingBtn, comboNoMatch);
                } else {
                    comboMenu.appendChild(existingBtn);
                }
            }

            selectCategoryValue(newName);
            newCatInput.value = '';
            showCatFeedback(data.message || `Category [${newName}] added and selected.`, false);
            setTimeout(function () {
                if (addCatBox) addCatBox.classList.add('d-none');
            }, 900);
        } catch (err) {
            showCatFeedback('Network error while saving category. Please try again.', true);
        } finally {
            saveCatBtn.disabled = false;
            saveCatBtn.textContent = 'Save';
        }
    }

    if (saveCatBtn) {
        saveCatBtn.addEventListener('click', submitNewCategory);
    }
    if (newCatInput) {
        newCatInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                submitNewCategory();
            }
        });
    }

    // ── Standardized Live SKU Preview (MED-{MEDICINE}-{STRENGTH}{FORM}-{PACKSIZE}) ──
    const skuInput        = document.getElementById('medSkuInput');
    const genericInput    = document.getElementById('medGenericNameInput');
    const strengthInput   = document.getElementById('medStrengthInput');
    const dosageSelect    = document.getElementById('medDosageFormSelect');
    const packSizeInput   = document.getElementById('medPackSizeInput');
    const dosageFormMap   = @json(\App\Services\Pharmacy\PharmacySkuGenerator::DOSAGE_FORM_MAP);

    function buildLiveSkuPreview() {
        if (!skuInput) return;
        const genericRaw  = (genericInput ? genericInput.value : '').trim();
        const strengthRaw = (strengthInput ? strengthInput.value : '').trim();
        const formRaw     = (dosageSelect ? dosageSelect.value : 'Tablet').trim().toLowerCase();
        const packRaw     = (packSizeInput ? packSizeInput.value : '1').trim();

        if (!genericRaw && !strengthRaw) {
            skuInput.value = '';
            return;
        }

        // 1. Abbreviate Medicine (first primary token up to 4 uppercase alphanumeric chars)
        const noParens   = genericRaw.replace(/\([^)]*\)/g, ' ').trim() || genericRaw;
        const firstToken = (noParens.split(/\s+/)[0] || '').replace(/[^A-Za-z0-9]/g, '');
        const allAlpha   = noParens.replace(/[^A-Za-z0-9]/g, '');
        const medCode    = ((firstToken.length >= 4 ? firstToken : allAlpha).substring(0, 4) || 'GENX').toUpperCase();

        // 2. Normalize Strength ("500 mg" -> "500", "1 g" -> "1G", "250 mg/5 mL" -> "250MG5ML")
        let strengthCode = 'NA';
        const simpleMg   = strengthRaw.match(/^(\d+)\s*(?:mg)?$/i);
        if (simpleMg) {
            strengthCode = simpleMg[1];
        } else if (strengthRaw !== '') {
            strengthCode = strengthRaw.toUpperCase().replace(/[^A-Z0-9]/g, '') || 'NA';
        }

        // 3. Abbreviate Dosage Form
        const normFormKey = formRaw.replace(/\s+/g, ' ').replace(/\s*\/\s*/g, ' / ');
        let formCode      = dosageFormMap[normFormKey] || '';
        if (!formCode) {
            for (const [k, v] of Object.entries(dosageFormMap)) {
                if (!k.includes('/') && k.length >= 4 && normFormKey.includes(k)) {
                    formCode = v;
                    break;
                }
            }
        }
        if (!formCode) {
            formCode = formRaw.toUpperCase().replace(/[^A-Z0-9]/g, '').substring(0, 4) || 'TAB';
        }

        // 4. Normalize Pack Size ("100", "Pack of 100", "Blister of 10" -> "100", "10")
        let packCode = '1';
        const packMatch = packRaw.match(/^(?:pack\s+of|blister\s+of|box\s+of|bottle\s+of|strip\s+of|sachet\s+of)?\s*(\d+)\s*(?:s|pcs?|pieces?|tabs?|tablets?|caps?|capsules?|units?|vials?|ampoules?|nebules?|sachets?|blisters?|bottles?|drops?|inhalers?)?$/i);
        if (packMatch) {
            const num = parseInt(packMatch[1], 10);
            packCode = num > 0 ? String(num) : '1';
        } else if (packRaw !== '') {
            const stripped = packRaw.replace(/^(?:pack|blister|box|bottle|vial|ampoule|sachet|strip)\s+of\s+/i, '');
            packCode = stripped.toUpperCase().replace(/[^A-Z0-9]/g, '') || '1';
        }

        skuInput.value = `MED-${medCode}-${strengthCode}${formCode}-${packCode}`;
    }

    [genericInput, strengthInput, dosageSelect, packSizeInput].forEach(function (el) {
        if (el) {
            el.addEventListener('input', buildLiveSkuPreview);
            el.addEventListener('change', buildLiveSkuPreview);
        }
    });
    buildLiveSkuPreview();

    const idEl    = document.getElementById('modalPricingProductId');
    const labelEl = document.getElementById('selectedProductLabel');
    const priceEl = document.getElementById('currentSellingPriceDisplay');
    const costEl  = document.getElementById('currentCostDisplay');
    const inputEl = document.getElementById('newSellingPriceInput');

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.select-product-btn');
        if (!btn) return;
        const id    = btn.getAttribute('data-id') || '';
        const sku   = btn.getAttribute('data-sku') || '';
        const name  = btn.getAttribute('data-name') || '';
        const price = parseFloat(btn.getAttribute('data-price') || '0');
        const cost  = parseFloat(btn.getAttribute('data-cost') || '0');

        if (idEl)    idEl.value = id;
        if (labelEl) labelEl.textContent = `[${sku}] ${name}`;
        if (priceEl) priceEl.textContent = '₱' + price.toFixed(2);
        if (costEl)  costEl.textContent  = 'Cost: ₱' + cost.toFixed(2);
        if (inputEl) inputEl.value = '';
    });
});
</script>
@endpush
@endsection
