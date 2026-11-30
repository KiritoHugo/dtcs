@extends('layouts.app')
@section('title', 'Pharmacy Reports & Financial Analytics')
@section('page-title', 'Pharmacy Reports')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item active">Pharmacy Reports</li>
@endsection

@push('styles')
<style>
    /* ══════════════════════════════════════════════════════════════════
       DTCS HIMS — PHARMACY REPORTS UI (Sales Records & Dashboard Style)
    ══════════════════════════════════════════════════════════════════ */
    .rep-ws {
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
        --sw-rose: #dc2626;
        --sw-radius: 14px;
        --sw-shadow: 0 3px 14px rgba(15, 23, 42, 0.045);

        color: var(--sw-ink);
        display: flex;
        flex-direction: column;
        gap: 16px;
        max-width: 100%;
        min-width: 0;
    }

    html[data-theme="dark"] .rep-ws,
    html[data-bs-theme="dark"] .rep-ws {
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

    /* ── 1. Top Header Bar ── */
    .rep-ws .sw-top-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .rep-ws .sw-top-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .rep-ws .sw-top-icon {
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

    .rep-ws .sw-top-title {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.2;
    }

    .rep-ws .sw-top-sub {
        font-size: 0.8125rem;
        color: var(--sw-muted);
        margin: 2px 0 0 0;
    }

    .rep-ws .sw-top-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .rep-ws .sw-subnav-pills {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px;
        border-radius: 10px;
        background: var(--sw-surface);
        border: 1px solid var(--sw-border-strong);
        box-shadow: var(--sw-shadow);
    }

    .rep-ws .sw-subnav-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 30px;
        padding: 0 11px;
        border-radius: 7px;
        font-size: 0.76rem;
        font-weight: 600;
        color: var(--sw-ink-secondary);
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease;
        white-space: nowrap;
    }

    .rep-ws .sw-subnav-pill:hover {
        background: var(--sw-surface-soft);
        color: var(--sw-ink);
    }

    .rep-ws .sw-subnav-pill.is-active {
        background: var(--sw-blue);
        color: #ffffff;
    }

    .rep-ws .sw-btn-export {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 36px;
        padding: 0 14px;
        border-radius: 9px;
        background: var(--sw-blue);
        border: 1px solid var(--sw-blue);
        color: #ffffff !important;
        font-size: 0.8rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        box-shadow: 0 3px 10px rgba(29, 111, 235, 0.22);
        transition: background-color 0.15s ease;
    }

    .rep-ws .sw-btn-export:hover {
        background: var(--sw-blue-hover);
        border-color: var(--sw-blue-hover);
    }

    /* ── 2. Pastel Sparkline KPI Cards ── */
    .rep-ws .sw-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }

    .rep-ws .sw-fin-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 12px;
    }

    .rep-ws .sw-kpi-card {
        position: relative;
        overflow: hidden;
        border-radius: 13px;
        padding: 14px 15px 16px;
        border: 1px solid var(--sw-border);
        background: var(--sw-surface);
        box-shadow: var(--sw-shadow);
        display: flex;
        align-items: flex-start;
        gap: 11px;
        min-width: 0;
    }

    .rep-ws .sw-kpi-card.tone-blue {
        background: linear-gradient(145deg, #f3f8ff 0%, #e5f0ff 100%);
        border-color: #d4e6ff;
    }
    .rep-ws .sw-kpi-card.tone-green {
        background: linear-gradient(145deg, #f2fcf6 0%, #e2f8ec 100%);
        border-color: #c8f0da;
    }
    .rep-ws .sw-kpi-card.tone-purple {
        background: linear-gradient(145deg, #f9f5ff 0%, #f1e8ff 100%);
        border-color: #e5d4ff;
    }
    .rep-ws .sw-kpi-card.tone-amber {
        background: linear-gradient(145deg, #fffaf2 0%, #ffefda 100%);
        border-color: #fde2ba;
    }
    .rep-ws .sw-kpi-card.tone-cyan {
        background: linear-gradient(145deg, #f1fbfb 0%, #dff5f5 100%);
        border-color: #c5ecec;
    }
    .rep-ws .sw-kpi-card.tone-rose {
        background: linear-gradient(145deg, #fff5f5 0%, #ffe4e6 100%);
        border-color: #fecdd3;
    }

    html[data-theme="dark"] .rep-ws .sw-kpi-card.tone-blue,
    html[data-theme="dark"] .rep-ws .sw-kpi-card.tone-green,
    html[data-theme="dark"] .rep-ws .sw-kpi-card.tone-purple,
    html[data-theme="dark"] .rep-ws .sw-kpi-card.tone-amber,
    html[data-theme="dark"] .rep-ws .sw-kpi-card.tone-cyan,
    html[data-theme="dark"] .rep-ws .sw-kpi-card.tone-rose,
    html[data-bs-theme="dark"] .rep-ws .sw-kpi-card.tone-blue,
    html[data-bs-theme="dark"] .rep-ws .sw-kpi-card.tone-green,
    html[data-bs-theme="dark"] .rep-ws .sw-kpi-card.tone-purple,
    html[data-bs-theme="dark"] .rep-ws .sw-kpi-card.tone-amber,
    html[data-bs-theme="dark"] .rep-ws .sw-kpi-card.tone-cyan,
    html[data-bs-theme="dark"] .rep-ws .sw-kpi-card.tone-rose {
        background: var(--sw-surface);
        border-color: var(--sw-border);
    }

    .rep-ws .sw-kpi-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        font-weight: 700;
        flex-shrink: 0;
        position: relative;
        z-index: 2;
    }

    .rep-ws .sw-kpi-icon.tone-blue   { background: #dbeafe; color: #1d4ed8; }
    .rep-ws .sw-kpi-icon.tone-green  { background: #dcfce7; color: #15803d; }
    .rep-ws .sw-kpi-icon.tone-purple { background: #ede9fe; color: #7c3aed; }
    .rep-ws .sw-kpi-icon.tone-amber  { background: #fef3c7; color: #d97706; }
    .rep-ws .sw-kpi-icon.tone-cyan   { background: #ccfbf1; color: #0f766e; }
    .rep-ws .sw-kpi-icon.tone-rose   { background: #fee2e2; color: #b91c1c; }

    .rep-ws .sw-kpi-body {
        position: relative;
        z-index: 2;
        min-width: 0;
        flex: 1;
    }

    .rep-ws .sw-kpi-label {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--sw-ink-secondary);
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .rep-ws .sw-kpi-val {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.28rem;
        font-weight: 700;
        color: var(--sw-ink);
        line-height: 1.15;
        margin-bottom: 4px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .rep-ws .sw-kpi-sub {
        font-size: 0.71rem;
        color: var(--sw-muted);
        font-weight: 500;
        line-height: 1.25;
    }

    .rep-ws .sw-kpi-wave {
        position: absolute;
        right: 0;
        bottom: 0;
        width: 110px;
        height: 36px;
        pointer-events: none;
        opacity: 0.85;
        z-index: 1;
    }

    /* ── 3. Surface Cards, Filters & Rows ── */
    .rep-ws .sw-card {
        background: var(--sw-surface);
        border: 1px solid var(--sw-border);
        border-radius: var(--sw-radius);
        box-shadow: var(--sw-shadow);
        overflow: hidden;
        min-width: 0;
    }

    .rep-ws .sw-card-header {
        padding: 13px 18px;
        border-bottom: 1px solid var(--sw-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .rep-ws .sw-card-header-left {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .rep-ws .sw-section-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: var(--sw-blue);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.92rem;
        flex-shrink: 0;
    }

    .rep-ws .sw-section-icon.is-green  { background: #16a34a; }
    .rep-ws .sw-section-icon.is-amber  { background: #d97706; }
    .rep-ws .sw-section-icon.is-teal   { background: #0d9488; }
    .rep-ws .sw-section-icon.is-rose   { background: #dc2626; }
    .rep-ws .sw-section-icon.is-purple { background: #7c3aed; }

    .rep-ws .sw-card-title {
        font-size: 0.93rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.25;
    }

    .rep-ws .sw-card-sub {
        font-size: 0.75rem;
        color: var(--sw-muted);
        margin: 1px 0 0 0;
    }

    .rep-ws .sw-showing-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 11px;
        border-radius: 999px;
        background: var(--sw-surface-soft);
        border: 1px solid var(--sw-border);
        color: var(--sw-ink-secondary);
        font-size: 0.73rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .rep-ws .sw-filter-body {
        padding: 13px 18px;
        background: var(--sw-surface);
    }

    .rep-ws .sw-filter-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(140px, 1fr)) auto;
        gap: 10px;
        align-items: end;
    }

    .rep-ws .sw-filter-label {
        display: block;
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--sw-ink-secondary);
        margin-bottom: 5px;
        white-space: nowrap;
    }

    .rep-ws .sw-input,
    .rep-ws .sw-select {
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

    .rep-ws .sw-input:focus,
    .rep-ws .sw-select:focus {
        border-color: var(--sw-blue);
        box-shadow: 0 0 0 3px rgba(29, 111, 235, 0.12);
    }

    .rep-ws .sw-btn-apply {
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

    .rep-ws .sw-btn-apply:hover {
        background: var(--sw-blue-hover);
    }

    .rep-ws .sw-btn-clear {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 32px;
        padding: 0 12px;
        border-radius: 8px;
        background: var(--sw-surface);
        border: 1px solid var(--sw-border-strong);
        color: var(--sw-ink-secondary);
        font-size: 0.76rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .rep-ws .sw-btn-clear:hover {
        background: var(--sw-surface-soft);
        color: var(--sw-ink);
    }

    .rep-ws .sw-metric-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 0;
        border-bottom: 1px solid var(--sw-border);
        font-size: 0.8rem;
    }

    .rep-ws .sw-metric-row:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .rep-ws .sw-metric-label {
        color: var(--sw-muted);
        font-weight: 500;
    }

    .rep-ws .sw-pay-tile {
        border: 1px solid var(--sw-border);
        background: var(--sw-surface-soft);
        border-radius: 10px;
        padding: 10px 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .rep-ws .sw-inv-box {
        border: 1px solid var(--sw-border);
        background: var(--sw-surface-soft);
        border-radius: 11px;
        padding: 13px 14px;
        height: 100%;
    }

    /* ── 4. Tables & Pills ── */
    .rep-ws .sw-table-scroll {
        max-height: 360px;
        overflow-y: auto;
        overflow-x: auto;
        scrollbar-width: thin;
        scrollbar-color: var(--sw-border-strong) transparent;
    }

    .rep-ws .sw-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin: 0;
        font-size: 0.8rem;
    }

    .rep-ws .sw-table thead th {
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

    html[data-theme="dark"] .rep-ws .sw-table thead th,
    html[data-bs-theme="dark"] .rep-ws .sw-table thead th {
        background: var(--sw-surface-soft);
    }

    .rep-ws .sw-table tbody td {
        padding: 10px 12px;
        border-bottom: 1px solid var(--sw-border);
        vertical-align: middle;
        color: var(--sw-ink);
    }

    .rep-ws .sw-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .rep-ws .sw-table tbody tr:hover {
        background: rgba(29, 111, 235, 0.025);
    }

    .rep-ws .sw-table th:first-child,
    .rep-ws .sw-table td:first-child {
        padding-left: 18px;
    }

    .rep-ws .sw-table th:last-child,
    .rep-ws .sw-table td:last-child {
        padding-right: 16px;
    }

    .rep-ws .sw-code-mono {
        font-family: 'IBM Plex Mono', monospace;
        font-weight: 700;
        font-size: 0.78rem;
        color: var(--sw-blue);
        white-space: nowrap;
    }

    .rep-ws .sw-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.71rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .rep-ws .sw-pill-blue    { background: #e0edff; color: #1d4ed8; }
    .rep-ws .sw-pill-teal    { background: #ccfbf1; color: #0f766e; }
    .rep-ws .sw-pill-paid    { background: #dcfce7; color: #15803d; }
    .rep-ws .sw-pill-pending { background: #fef3c7; color: #b45309; }
    .rep-ws .sw-pill-unpaid  { background: #fee2e2; color: #b91c1c; }

    @media (max-width: 1199.98px) {
        .rep-ws .sw-fin-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        .rep-ws .sw-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767.98px) {
        .rep-ws .sw-kpi-grid,
        .rep-ws .sw-fin-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .rep-ws .sw-kpi-grid,
        .rep-ws .sw-fin-grid,
        .rep-ws .sw-filter-grid {
            grid-template-columns: 1fr;
        }
    }

    @media print {
        .print-hide, #sidebar, .topbar, nav { display: none !important; }
        .print-header { display: block !important; }
        .rep-ws .sw-card,
        .rep-ws .sw-kpi-card { box-shadow: none !important; break-inside: avoid; }
        .rep-ws .sw-table-scroll { max-height: none !important; overflow: visible !important; }
    }
</style>
@endpush

@section('content')
@include('reports._print-header', ['reportTitle' => 'Prescription Activity Report & Pharmacy Financial Summary'])
@php
    $statuses = ['Pending', 'Verified', 'Partially Dispensed', 'Dispensed', 'Rejected', 'Returned', 'Cancelled'];
    $fin = $pmsReport['financial_summary'] ?? [
        'gross_sales' => 0,
        'discounts_total' => 0,
        'refunds_voids_total' => 0,
        'net_sales' => 0,
        'vat_collected' => 0,
        'completed_count' => 0,
        'voided_count' => 0,
        'payment_method_breakdown' => ['Cash' => 0, 'GCash' => 0, 'Card' => 0, 'Hospital Billing' => 0],
    ];
    $invRep = $pmsReport['inventory_report'] ?? [
        'available' => collect(),
        'low_stock' => collect(),
        'out_of_stock' => collect(),
        'near_expiry' => collect(),
        'expired' => collect(),
    ];
    $salesRep = $pmsReport['sales_reports'] ?? [
        'total_pharmacy_sales'         => 0,
        'collected_cash_sales'         => 0,
        'outpatient_sales'             => 0,
        'inpatient_medication_charges' => 0,
        'unsettled_inpatient_charges'  => 0,
        'daily_sales'                  => 0,
        'weekly_sales'                 => 0,
        'monthly_sales'                => 0,
        'sales_transaction_count'      => 0,
    ];
    $discRep = $pmsReport['discount_reports'] ?? [
        'total_discounts_given'     => 0,
        'senior_citizen_discounts'  => 0,
        'pwd_discounts'             => 0,
        'solo_parent_discounts'     => 0,
        'athlete_discounts'         => 0,
        'employee_discounts'        => 0,
        'other_discounts'           => 0,
        'by_category'               => [],
        'by_patient_classification' => ['Outpatient' => 0, 'Inpatient' => 0],
    ];
    $txnRep = $pmsReport['transaction_reports'] ?? [
        'paid_transactions'           => ['count' => 0, 'amount' => 0],
        'unpaid_transactions'         => ['count' => 0, 'amount' => 0],
        'partially_paid_transactions' => ['count' => 0, 'amount' => 0],
        'pending_inpatient_charges'   => ['count' => 0, 'amount' => 0],
        'posted_inpatient_charges'    => ['count' => 0, 'amount' => 0],
    ];

    $payTotal = collect($fin['payment_method_breakdown'] ?? [])->sum(fn ($v) => max(0, (float) $v));
@endphp

<div class="rep-ws">

    {{-- ── 1. Unified Page Header Bar ── --}}
    <div class="sw-top-bar print-hide">
        <div class="sw-top-left">
            <div class="sw-top-icon" aria-hidden="true">
                <i class="bi bi-file-earmark-bar-graph-fill"></i>
            </div>
            <div>
                <h1 class="sw-top-title">Pharmacy Reports</h1>
                <p class="sw-top-sub">Prescription activity, POS financial analytics, sales performance, and inventory health ({{ $from->format('M d, Y') }} – {{ $to->format('M d, Y') }})</p>
            </div>
        </div>

        <div class="sw-top-actions">
            <div class="sw-subnav-pills">
                <a href="{{ route('reports.pharmacy.activity') }}" class="sw-subnav-pill is-active">
                    <i class="bi bi-bar-chart-line"></i>
                    <span>Full Report</span>
                </a>
                <a href="{{ route('reports.pharmacy.dispensing') }}" class="sw-subnav-pill">
                    <i class="bi bi-capsule"></i>
                    <span>Dispensing</span>
                </a>
                <a href="{{ route('reports.pharmacy.pending') }}" class="sw-subnav-pill">
                    <i class="bi bi-hourglass-split"></i>
                    <span>Pending</span>
                </a>
            </div>

            <button type="button" onclick="window.print()" class="sw-btn-export">
                <i class="bi bi-printer"></i>
                <span>Print Complete Report</span>
            </button>
        </div>
    </div>

    {{-- ── 2. Report Filter Bar Card ── --}}
    <div class="sw-card print-hide">
        <div class="sw-filter-body">
            <form method="GET" action="{{ url()->current() }}" id="reportFilters" class="sw-filter-grid" data-full-reload="1">
                <div>
                    <label class="sw-filter-label" for="repDateFrom">Date From</label>
                    <input type="date" id="repDateFrom" name="date_from" class="sw-input"
                           value="{{ request('date_from', $from->format('Y-m-d')) }}">
                </div>
                <div>
                    <label class="sw-filter-label" for="repDateTo">Date To</label>
                    <input type="date" id="repDateTo" name="date_to" class="sw-input"
                           value="{{ request('date_to', $to->format('Y-m-d')) }}">
                </div>
                <div>
                    <label class="sw-filter-label" for="repStatus">Prescription Status</label>
                    <select id="repStatus" name="status" class="sw-select">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $s)
                            <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="sw-filter-label" for="repDoctor">Ordering Doctor</label>
                    <select id="repDoctor" name="doctor_id" class="sw-select">
                        <option value="">All Doctors</option>
                        @foreach($doctors ?? [] as $d)
                            <option value="{{ $d->id }}" {{ request('doctor_id') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="submit" class="sw-btn-apply">
                        <i class="bi bi-funnel"></i>
                        <span>Generate Report</span>
                    </button>
                    @if(request()->hasAny(['date_from', 'date_to', 'status', 'doctor_id']))
                        <a href="{{ route('reports.pharmacy.activity') }}" class="sw-btn-clear" style="height: 35px;" title="Reset Filters">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- ── 3. Top 4 Pastel Sparkline Clinical Prescription KPI Cards ── --}}
    <div class="sw-kpi-grid">
        <div class="sw-kpi-card tone-blue">
            <div class="sw-kpi-icon tone-blue"><i class="bi bi-capsule"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Total Prescriptions</div>
                <div class="sw-kpi-val">{{ number_format((int) ($summary['total'] ?? 0)) }}</div>
                <div class="sw-kpi-sub">Selected report period</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10 L 110 36 L 0 36 Z" fill="rgba(37, 99, 235, 0.14)"/>
                <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10" stroke="#2563EB" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        <div class="sw-kpi-card tone-cyan">
            <div class="sw-kpi-icon tone-cyan"><i class="bi bi-check2-square"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Verified</div>
                <div class="sw-kpi-val">{{ number_format((int) ($summary['verified'] ?? 0)) }}</div>
                <div class="sw-kpi-sub">Clinically verified orders</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 31 Q 28 24, 52 26 T 86 14 T 110 11 L 110 36 L 0 36 Z" fill="rgba(13, 148, 136, 0.15)"/>
                <path d="M0 31 Q 28 24, 52 26 T 86 14 T 110 11" stroke="#0D9488" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        <div class="sw-kpi-card tone-green">
            <div class="sw-kpi-icon tone-green"><i class="bi bi-bag-check-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Dispensed</div>
                <div class="sw-kpi-val">{{ number_format((int) ($summary['dispensed'] ?? 0)) }}</div>
                <div class="sw-kpi-sub">Completed fulfillment</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 30 Q 28 28, 50 20 T 85 15 T 110 8 L 110 36 L 0 36 Z" fill="rgba(22, 163, 74, 0.14)"/>
                <path d="M0 30 Q 28 28, 50 20 T 85 15 T 110 8" stroke="#16A34A" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        <div class="sw-kpi-card tone-amber">
            <div class="sw-kpi-icon tone-amber"><i class="bi bi-hourglass-split"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Pending</div>
                <div class="sw-kpi-val">{{ number_format((int) ($summary['pending'] ?? 0)) }}</div>
                <div class="sw-kpi-sub">Awaiting dispensing</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10 L 110 36 L 0 36 Z" fill="rgba(217, 119, 6, 0.15)"/>
                <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10" stroke="#D97706" stroke-width="1.6" fill="none"/>
            </svg>
        </div>
    </div>

    {{-- ── 4. Financial Summary (Pharmacy POS) ── --}}
    <div class="sw-card">
        <div class="sw-card-header">
            <div class="sw-card-header-left">
                <div class="sw-section-icon is-green" aria-hidden="true">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div>
                    <h2 class="sw-card-title">Financial Summary (Pharmacy POS)</h2>
                    <p class="sw-card-sub">Period: {{ $from->format('M d, Y') }} — {{ $to->format('M d, Y') }}</p>
                </div>
            </div>
            <span class="sw-pill sw-pill-paid">
                {{ $fin['completed_count'] }} Completed Sales &bull; {{ $fin['voided_count'] }} Void/Refund
            </span>
        </div>

        <div class="p-3 p-lg-4">
            <div class="sw-fin-grid mb-3">
                <div class="sw-kpi-card tone-blue">
                    <div class="sw-kpi-icon tone-blue">&#8369;</div>
                    <div class="sw-kpi-body">
                        <div class="sw-kpi-label">Gross Sales</div>
                        <div class="sw-kpi-val">&#8369;{{ number_format((float) $fin['gross_sales'], 2) }}</div>
                        <div class="sw-kpi-sub">Pre-discount subtotal</div>
                    </div>
                </div>

                <div class="sw-kpi-card tone-amber">
                    <div class="sw-kpi-icon tone-amber"><i class="bi bi-tag-fill"></i></div>
                    <div class="sw-kpi-body">
                        <div class="sw-kpi-label">Discounts</div>
                        <div class="sw-kpi-val" style="color: #b45309;">-&#8369;{{ number_format((float) $fin['discounts_total'], 2) }}</div>
                        <div class="sw-kpi-sub">Statutory &amp; promo</div>
                    </div>
                </div>

                <div class="sw-kpi-card tone-rose">
                    <div class="sw-kpi-icon tone-rose"><i class="bi bi-arrow-counterclockwise"></i></div>
                    <div class="sw-kpi-body">
                        <div class="sw-kpi-label">Refunds / Voids</div>
                        <div class="sw-kpi-val" style="color: #b91c1c;">&#8369;{{ number_format((float) $fin['refunds_voids_total'], 2) }}</div>
                        <div class="sw-kpi-sub">Reversed transactions</div>
                    </div>
                </div>

                <div class="sw-kpi-card tone-cyan">
                    <div class="sw-kpi-icon tone-cyan"><i class="bi bi-receipt"></i></div>
                    <div class="sw-kpi-body">
                        <div class="sw-kpi-label">VAT Collected</div>
                        <div class="sw-kpi-val">&#8369;{{ number_format((float) $fin['vat_collected'], 2) }}</div>
                        <div class="sw-kpi-sub">Output VAT total</div>
                    </div>
                </div>

                <div class="sw-kpi-card tone-green">
                    <div class="sw-kpi-icon tone-green"><i class="bi bi-wallet2"></i></div>
                    <div class="sw-kpi-body">
                        <div class="sw-kpi-label">Net Sales (Completed Revenue)</div>
                        <div class="sw-kpi-val" style="color: #15803d;">&#8369;{{ number_format((float) $fin['net_sales'], 2) }}</div>
                        <div class="sw-kpi-sub">Active revenue</div>
                    </div>
                </div>
            </div>

            {{-- Payment Method Breakdown --}}
            <div class="border-top pt-3" style="border-color: var(--sw-border) !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.04em; color: var(--sw-muted);">
                        Payment Method Breakdown
                    </span>
                    <span style="font-size: 0.73rem; color: var(--sw-muted);">
                        Total Distributed: <strong class="font-monospace" style="color: var(--sw-ink);">&#8369;{{ number_format($payTotal, 2) }}</strong>
                    </span>
                </div>
                <div class="row g-2">
                    @foreach($fin['payment_method_breakdown'] as $method => $amount)
                        @php
                            $amtFloat = (float) $amount;
                            $pct = $payTotal > 0 ? round(($amtFloat / $payTotal) * 100, 1) : 0;
                        @endphp
                        <div class="col-6 col-md-3">
                            <div class="sw-pay-tile">
                                <div>
                                    <div class="fw-semibold" style="font-size: 0.78rem; color: var(--sw-ink-secondary);">{{ $method }}</div>
                                    <div style="font-size: 0.69rem; color: var(--sw-muted);">{{ $pct }}% share</div>
                                </div>
                                <span class="font-monospace fw-bold" style="font-size: 0.84rem;">&#8369;{{ number_format($amtFloat, 2) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- ── 5. 3-Column Analytics Cards (Sales, Discounts, Transaction & Charge Status) ── --}}
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="sw-card h-100">
                <div class="sw-card-header">
                    <div class="sw-card-header-left">
                        <div class="sw-section-icon" aria-hidden="true"><i class="bi bi-graph-up-arrow"></i></div>
                        <div>
                            <h3 class="sw-card-title">Sales &amp; Revenue Breakdown</h3>
                            <p class="sw-card-sub">Channel &amp; period revenue mix</p>
                        </div>
                    </div>
                    <span class="sw-pill sw-pill-blue">{{ $salesRep['sales_transaction_count'] }} Txn(s)</span>
                </div>
                <div class="p-3">
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Collected Cash / Direct Sales</span>
                        <span class="font-monospace fw-bold text-success">&#8369;{{ number_format((float) $salesRep['collected_cash_sales'], 2) }}</span>
                    </div>
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Outpatient Sales</span>
                        <span class="font-monospace fw-semibold">&#8369;{{ number_format((float) $salesRep['outpatient_sales'], 2) }}</span>
                    </div>
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Inpatient Medication Charges</span>
                        <span class="font-monospace fw-semibold text-primary">&#8369;{{ number_format((float) $salesRep['inpatient_medication_charges'], 2) }}</span>
                    </div>
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Daily Sales (Today)</span>
                        <span class="font-monospace">&#8369;{{ number_format((float) $salesRep['daily_sales'], 2) }}</span>
                    </div>
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Weekly Sales (This Week)</span>
                        <span class="font-monospace">&#8369;{{ number_format((float) $salesRep['weekly_sales'], 2) }}</span>
                    </div>
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Monthly Sales (This Month)</span>
                        <span class="font-monospace fw-bold">&#8369;{{ number_format((float) $salesRep['monthly_sales'], 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="sw-card h-100">
                <div class="sw-card-header">
                    <div class="sw-card-header-left">
                        <div class="sw-section-icon is-amber" aria-hidden="true"><i class="bi bi-percent"></i></div>
                        <div>
                            <h3 class="sw-card-title">Discount Category &amp; Classification</h3>
                            <p class="sw-card-sub">Statutory &amp; institutional deductions</p>
                        </div>
                    </div>
                    <span class="sw-pill sw-pill-pending">-&#8369;{{ number_format((float) $discRep['total_discounts_given'], 2) }}</span>
                </div>
                <div class="p-3">
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Senior Citizen Discounts</span>
                        <span class="font-monospace fw-bold text-primary">&#8369;{{ number_format((float) $discRep['senior_citizen_discounts'], 2) }}</span>
                    </div>
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">PWD Discounts</span>
                        <span class="font-monospace fw-bold" style="color: #0f766e;">&#8369;{{ number_format((float) $discRep['pwd_discounts'], 2) }}</span>
                    </div>
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Solo Parent / Athlete Discounts</span>
                        <span class="font-monospace">&#8369;{{ number_format((float) ($discRep['solo_parent_discounts'] + $discRep['athlete_discounts']), 2) }}</span>
                    </div>
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Employee &amp; Other Discounts</span>
                        <span class="font-monospace">&#8369;{{ number_format((float) ($discRep['employee_discounts'] + $discRep['other_discounts']), 2) }}</span>
                    </div>
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Outpatient Discounts</span>
                        <span class="font-monospace fw-semibold">&#8369;{{ number_format((float) ($discRep['by_patient_classification']['Outpatient'] ?? 0), 2) }}</span>
                    </div>
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Inpatient Discounts</span>
                        <span class="font-monospace fw-semibold">&#8369;{{ number_format((float) ($discRep['by_patient_classification']['Inpatient'] ?? 0), 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="sw-card h-100">
                <div class="sw-card-header">
                    <div class="sw-card-header-left">
                        <div class="sw-section-icon is-teal" aria-hidden="true"><i class="bi bi-clipboard2-data-fill"></i></div>
                        <div>
                            <h3 class="sw-card-title">Transaction &amp; Charge Status Summary</h3>
                            <p class="sw-card-sub">Settlement &amp; inpatient billing queues</p>
                        </div>
                    </div>
                </div>
                <div class="p-3">
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Paid Transactions ({{ $txnRep['paid_transactions']['count'] }})</span>
                        <span class="font-monospace fw-bold text-success">&#8369;{{ number_format((float) $txnRep['paid_transactions']['amount'], 2) }}</span>
                    </div>
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Unpaid Transactions ({{ $txnRep['unpaid_transactions']['count'] }})</span>
                        <span class="font-monospace fw-semibold text-danger">&#8369;{{ number_format((float) $txnRep['unpaid_transactions']['amount'], 2) }}</span>
                    </div>
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Partially Paid Transactions ({{ $txnRep['partially_paid_transactions']['count'] }})</span>
                        <span class="font-monospace fw-semibold text-primary">&#8369;{{ number_format((float) $txnRep['partially_paid_transactions']['amount'], 2) }}</span>
                    </div>
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Pending Inpatient Charges ({{ $txnRep['pending_inpatient_charges']['count'] }})</span>
                        <span class="font-monospace fw-bold" style="color: #b45309;">&#8369;{{ number_format((float) $txnRep['pending_inpatient_charges']['amount'], 2) }}</span>
                    </div>
                    <div class="sw-metric-row">
                        <span class="sw-metric-label">Posted Inpatient Charges ({{ $txnRep['posted_inpatient_charges']['count'] }})</span>
                        <span class="font-monospace fw-bold" style="color: #0f766e;">&#8369;{{ number_format((float) $txnRep['posted_inpatient_charges']['amount'], 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 6. Sales Performance Tables: Sales by Medicine & Sales by Pharmacist ── --}}
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="sw-card h-100">
                <div class="sw-card-header">
                    <div class="sw-card-header-left">
                        <div class="sw-section-icon" aria-hidden="true"><i class="bi bi-capsule-pill"></i></div>
                        <div>
                            <h3 class="sw-card-title">Sales by Medicine</h3>
                            <p class="sw-card-sub">Units sold and gross revenue per item</p>
                        </div>
                    </div>
                    <span class="sw-showing-pill">{{ count($pmsReport['sales_by_medicine'] ?? []) }} Item(s)</span>
                </div>
                <div class="table-responsive sw-table-scroll">
                    <table class="sw-table">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Medicine</th>
                                <th>Category</th>
                                <th class="text-center">Units Sold</th>
                                <th class="text-end">Gross Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pmsReport['sales_by_medicine'] ?? [] as $medRow)
                                <tr>
                                    <td class="sw-code-mono">{{ $medRow->medicine_code }}</td>
                                    <td class="fw-semibold">{{ $medRow->medication_name }}</td>
                                    <td style="color: var(--sw-muted);">{{ $medRow->category }}</td>
                                    <td class="text-center font-monospace fw-bold">{{ number_format((int) $medRow->total_qty) }}</td>
                                    <td class="text-end font-monospace fw-bold text-success">&#8369;{{ number_format((float) $medRow->total_revenue, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center py-4" style="color: var(--sw-muted);">No medicine POS sales in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="sw-card h-100">
                <div class="sw-card-header">
                    <div class="sw-card-header-left">
                        <div class="sw-section-icon is-purple" aria-hidden="true"><i class="bi bi-person-badge-fill"></i></div>
                        <div>
                            <h3 class="sw-card-title">Sales by Pharmacist (Activity Report)</h3>
                            <p class="sw-card-sub">Per-pharmacist volume &amp; net sales</p>
                        </div>
                    </div>
                </div>
                <div class="table-responsive sw-table-scroll">
                    <table class="sw-table">
                        <thead>
                            <tr>
                                <th>Pharmacist</th>
                                <th class="text-center">Transactions</th>
                                <th class="text-end">Discounts</th>
                                <th class="text-end">Net Sales</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pmsReport['sales_by_pharmacist'] ?? [] as $phRow)
                                <tr>
                                    <td class="fw-semibold">{{ $phRow->pharmacist?->name ?? 'Pharmacist' }}</td>
                                    <td class="text-center font-monospace fw-bold">{{ $phRow->transaction_count }}</td>
                                    <td class="text-end font-monospace" style="color: #b45309;">&#8369;{{ number_format((float) $phRow->total_discounts, 2) }}</td>
                                    <td class="text-end font-monospace fw-bold text-success">&#8369;{{ number_format((float) $phRow->total_sales, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-4" style="color: var(--sw-muted);">No pharmacist sales activity in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 7. Discount Report & Refund / Void Report ── --}}
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="sw-card h-100">
                <div class="sw-card-header">
                    <div class="sw-card-header-left">
                        <div class="sw-section-icon is-amber" aria-hidden="true"><i class="bi bi-percent"></i></div>
                        <div>
                            <h3 class="sw-card-title">Discount Report (Senior / PWD / Employee / Promo)</h3>
                            <p class="sw-card-sub">Authorized discounted POS transactions</p>
                        </div>
                    </div>
                </div>
                <div class="table-responsive sw-table-scroll">
                    <table class="sw-table">
                        <thead>
                            <tr>
                                <th>Txn No.</th>
                                <th>Discount Type &amp; Ref</th>
                                <th>Authorized By</th>
                                <th class="text-end">Discount Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pmsReport['discounted_transactions'] ?? [] as $dTxn)
                                <tr>
                                    <td class="sw-code-mono">{{ $dTxn->transaction_no }}</td>
                                    <td>
                                        <span class="sw-pill sw-pill-pending text-uppercase">{{ str_replace('_', ' ', $dTxn->discount_type) }}</span>
                                        @if($dTxn->discount_reference)
                                            <span class="d-block font-monospace mt-1" style="font-size: 0.71rem; color: var(--sw-muted);">Ref: {{ $dTxn->discount_reference }}</span>
                                        @endif
                                    </td>
                                    <td style="color: var(--sw-ink-secondary);">{{ $dTxn->discountAuthorizedBy?->name ?? $dTxn->pharmacist?->name ?? 'Pharmacist' }}</td>
                                    <td class="text-end font-monospace fw-bold" style="color: #ea580c;">-&#8369;{{ number_format((float) $dTxn->discount_amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-4" style="color: var(--sw-muted);">No discounted POS transactions in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="sw-card h-100">
                <div class="sw-card-header">
                    <div class="sw-card-header-left">
                        <div class="sw-section-icon is-rose" aria-hidden="true"><i class="bi bi-arrow-counterclockwise"></i></div>
                        <div>
                            <h3 class="sw-card-title">Refund &amp; Void Report</h3>
                            <p class="sw-card-sub">Voided and refunded transaction audit log</p>
                        </div>
                    </div>
                </div>
                <div class="table-responsive sw-table-scroll">
                    <table class="sw-table">
                        <thead>
                            <tr>
                                <th>Txn No.</th>
                                <th>Status</th>
                                <th>Reason &amp; Authorized By</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pmsReport['refund_void_transactions'] ?? [] as $vTxn)
                                <tr>
                                    <td class="sw-code-mono">{{ $vTxn->transaction_no }}</td>
                                    <td><span class="sw-pill sw-pill-unpaid">{{ $vTxn->status }}</span></td>
                                    <td>
                                        <div>{{ $vTxn->void_reason }}</div>
                                        <span style="font-size: 0.71rem; color: var(--sw-muted);">By: {{ $vTxn->voidedByUser?->name ?? 'Pharmacist' }}</span>
                                    </td>
                                    <td class="text-end font-monospace fw-bold text-danger">&#8369;{{ number_format((float) $vTxn->grand_total, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-4" style="color: var(--sw-muted);">No voided or refunded transactions in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 8. Inventory & Medicine Expiry Reports ── --}}
    <div class="sw-card">
        <div class="sw-card-header">
            <div class="sw-card-header-left">
                <div class="sw-section-icon is-green" aria-hidden="true"><i class="bi bi-boxes"></i></div>
                <div>
                    <h2 class="sw-card-title">Inventory &amp; Medicine Expiry Reports</h2>
                    <p class="sw-card-sub">Live reorder alerts, expiring batches, and partial dispensing watchlist</p>
                </div>
            </div>
            @if(Route::has('pharmacy.inventory.items'))
                <a href="{{ route('pharmacy.inventory.items') }}" class="sw-btn-clear print-hide">
                    <i class="bi bi-box-seam"></i>
                    <span>Open Inventory Workspace</span>
                </a>
            @endif
        </div>
        <div class="p-3 p-lg-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="sw-inv-box">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold text-uppercase" style="font-size: 0.71rem; color: #b45309;">
                                Low-Stock &amp; Out-of-Stock Report
                            </span>
                            <span class="sw-pill sw-pill-pending">{{ $invRep['low_stock']->count() + $invRep['out_of_stock']->count() }}</span>
                        </div>
                        <ul class="list-unstyled mb-0 small">
                            @forelse($invRep['out_of_stock']->concat($invRep['low_stock']) as $stItem)
                                <li class="sw-metric-row">
                                    <span class="fw-medium">{{ $stItem['medication_name'] }}</span>
                                    <span class="sw-pill {{ $stItem['qty'] <= 0 ? 'sw-pill-unpaid' : 'sw-pill-pending' }}">
                                        {{ $stItem['qty'] }} left
                                    </span>
                                </li>
                            @empty
                                <li style="color: var(--sw-muted);">All monitored medicines are above reorder threshold.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="sw-inv-box">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold text-uppercase text-danger" style="font-size: 0.71rem;">
                                Near-Expiry &amp; Expired Medicine Report
                            </span>
                            <span class="sw-pill sw-pill-unpaid">{{ $invRep['near_expiry']->count() + $invRep['expired']->count() }}</span>
                        </div>
                        <ul class="list-unstyled mb-0 small">
                            @forelse($invRep['expired']->concat($invRep['near_expiry']) as $expItem)
                                <li class="sw-metric-row">
                                    <span>{{ $expItem['medication_name'] }} <span class="font-monospace" style="color: var(--sw-muted);">({{ $expItem['lot_number'] }})</span></span>
                                    <span class="sw-pill {{ $expItem['is_expired'] ? 'sw-pill-unpaid' : 'sw-pill-pending' }} font-monospace">
                                        {{ $expItem['expiry_date'] }}
                                    </span>
                                </li>
                            @empty
                                <li style="color: var(--sw-muted);">No expired or near-expiry medicine batches.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="sw-inv-box">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold text-uppercase" style="font-size: 0.71rem; color: #0f766e;">
                                Partial Dispensing Report
                            </span>
                            <span class="sw-pill sw-pill-teal">{{ ($pmsReport['partial_dispensing_records'] ?? collect())->count() }}</span>
                        </div>
                        <ul class="list-unstyled mb-0 small">
                            @forelse($pmsReport['partial_dispensing_records'] ?? [] as $partRx)
                                <li class="sw-metric-row">
                                    <span><strong class="font-monospace">{{ $partRx->prescription_no }}</strong> ({{ $partRx->patient?->full_name ?? 'Patient' }})</span>
                                    <span class="sw-pill sw-pill-teal">Partially Dispensed</span>
                                </li>
                            @empty
                                <li style="color: var(--sw-muted);">No partially dispensed prescriptions in this period.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 9. Prescription Records Table ── --}}
    <div class="sw-card">
        <div class="sw-card-header">
            <div class="sw-card-header-left">
                <div class="sw-section-icon" aria-hidden="true"><i class="bi bi-table"></i></div>
                <div>
                    <h2 class="sw-card-title">Prescription Records</h2>
                    <p class="sw-card-sub">Detailed prescription ledger matching the selected report filters</p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="sw-showing-pill">
                    Showing {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} of {{ $records->total() }} records
                </span>
                <button type="button" onclick="window.print()" class="sw-btn-clear print-hide">
                    <i class="bi bi-printer"></i>
                    <span>Print</span>
                </button>
            </div>
        </div>

        <div class="table-responsive sw-table-scroll">
            <table class="sw-table">
                <thead>
                    <tr>
                        <th>Rx #</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Items</th>
                        <th>Status</th>
                        <th>Prescribed</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $r)
                        <tr>
                            <td class="sw-code-mono">{{ $r->prescription_no }}</td>
                            <td class="fw-semibold">{{ $r->patient->full_name ?? '—' }}</td>
                            <td style="color: var(--sw-ink-secondary);">{{ $r->doctor->name ?? '—' }}</td>
                            <td><span class="sw-pill sw-pill-blue">{{ $r->items->count() }} item(s)</span></td>
                            <td>{!! $r->statusBadge !!}</td>
                            <td class="font-monospace text-nowrap" style="font-size: 0.75rem; color: var(--sw-muted);">
                                {{ $r->prescribed_at?->format('M d, Y h:i A') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5" style="color: var(--sw-muted);">
                                <i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>
                                No prescriptions found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($records->hasPages())
            <div class="p-3 border-top sw-card-footer print-hide" style="border-color: var(--sw-border) !important;">
                {{ $records->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
