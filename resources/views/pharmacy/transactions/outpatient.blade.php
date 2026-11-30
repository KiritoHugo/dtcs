@extends('layouts.app')
@section('title', 'Outpatient Pharmacy Transactions')
@section('page-title', 'Outpatient Transactions')

@push('styles')
<style>
    /* ═══════════════════════════════════════════════════════════════════════════
       DTCS HIMS — OUTPATIENT TRANSACTIONS WORKSPACE (Matches Sales Records UI)
    ═══════════════════════════════════════════════════════════════════════════ */
    .sales-ws {
        --sw-bg: #f4f7fb;
        --sw-surface: #ffffff;
        --sw-surface-soft: #f8fafc;
        --sw-border: #e5ecf4;
        --sw-border-strong: #d3deec;
        --sw-ink: #0f172a;
        --sw-ink-secondary: #334155;
        --sw-muted: #64748b;
        --sw-blue: #1d6feb;
        --sw-blue-hover: #175bc4;
        --sw-blue-soft: #ebf3ff;
        --sw-green: #16a34a;
        --sw-green-soft: #eafaf0;
        --sw-purple: #7c3aed;
        --sw-purple-soft: #f3ecff;
        --sw-amber: #d97706;
        --sw-amber-soft: #fff5e5;
        --sw-teal: #0d9488;
        --sw-teal-soft: #e6f8f6;
        --sw-radius: 14px;
        --sw-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);

        display: flex;
        flex-direction: column;
        gap: 16px;
        color: var(--sw-ink);
        padding-bottom: 18px;
    }

    html[data-theme="dark"] .sales-ws,
    html[data-bs-theme="dark"] .sales-ws {
        --sw-bg: #0b1120;
        --sw-surface: #111827;
        --sw-surface-soft: #1e293b;
        --sw-border: #1f2937;
        --sw-border-strong: #374151;
        --sw-ink: #f8fafc;
        --sw-ink-secondary: #cbd5e1;
        --sw-muted: #94a3b8;
        --sw-blue-soft: rgba(29, 111, 235, 0.16);
        --sw-green-soft: rgba(22, 163, 74, 0.16);
        --sw-purple-soft: rgba(124, 58, 237, 0.16);
        --sw-amber-soft: rgba(217, 119, 6, 0.16);
        --sw-teal-soft: rgba(13, 148, 136, 0.16);
    }

    /* ── 1. Top Header Bar ── */
    .sales-ws .sw-top-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .sales-ws .sw-top-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .sales-ws .sw-top-icon {
        width: 40px;
        height: 40px;
        border-radius: 11px;
        background: var(--sw-blue-soft);
        color: var(--sw-blue);
        border: 1px solid rgba(29, 111, 235, 0.22);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    .sales-ws .sw-top-title {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--sw-ink);
        line-height: 1.2;
        margin: 0;
    }

    .sales-ws .sw-top-sub {
        font-size: 0.8rem;
        color: var(--sw-muted);
        margin: 1px 0 0 0;
    }

    .sales-ws .sw-top-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }

    .sales-ws .sw-period-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
    }

    .sales-ws .sw-period-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 36px;
        padding: 0 10px 0 12px;
        border-radius: 9px;
        background: var(--sw-surface);
        border: 1px solid var(--sw-border-strong);
        color: var(--sw-ink-secondary);
        font-size: 0.8125rem;
        font-weight: 600;
        box-shadow: var(--sw-shadow);
    }

    .sales-ws .sw-period-cal-btn {
        border: 0;
        background: transparent;
        color: var(--sw-blue);
        padding: 2px 4px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .sales-ws .sw-period-cal-btn:hover {
        background: var(--sw-blue-soft);
    }

    .sales-ws .sw-period-select {
        border: 0;
        background: transparent;
        color: var(--sw-ink);
        font-size: 0.8125rem;
        font-weight: 600;
        outline: none;
        cursor: pointer;
        padding-right: 4px;
    }

    .sales-ws .sw-date-popover {
        position: absolute;
        top: calc(100% + 8px);
        right: 0;
        z-index: 1050;
        width: 310px;
        padding: 14px;
        border-radius: 12px;
        background: var(--sw-surface);
        border: 1px solid var(--sw-border-strong);
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);
        display: none;
    }

    .sales-ws .sw-date-popover.is-open {
        display: block;
    }

    .sales-ws .sw-date-popover-title {
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--sw-ink-secondary);
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .sales-ws .sw-date-popover-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        margin-bottom: 10px;
    }

    .sales-ws .sw-date-popover-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-top: 8px;
        border-top: 1px solid var(--sw-border);
    }

    .sales-ws .sw-btn-export {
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

    .sales-ws .sw-btn-export:hover {
        background: var(--sw-blue-hover);
        border-color: var(--sw-blue-hover);
    }

    /* ── 2. Top 4 Pastel Sparkline KPI Cards ── */
    .sales-ws .sw-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }

    .sales-ws .sw-kpi-card {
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

    .sales-ws .sw-kpi-card.tone-blue {
        background: linear-gradient(145deg, #f3f8ff 0%, #e5f0ff 100%);
        border-color: #d4e6ff;
    }
    .sales-ws .sw-kpi-card.tone-green {
        background: linear-gradient(145deg, #f2fcf6 0%, #e2f8ec 100%);
        border-color: #c8f0da;
    }
    .sales-ws .sw-kpi-card.tone-purple {
        background: linear-gradient(145deg, #f9f5ff 0%, #f1e8ff 100%);
        border-color: #e5d4ff;
    }
    .sales-ws .sw-kpi-card.tone-emerald {
        background: linear-gradient(145deg, #f1fcf7 0%, #dff7ec 100%);
        border-color: #c3eedb;
    }
    .sales-ws .sw-kpi-card.tone-amber {
        background: linear-gradient(145deg, #fffaf2 0%, #ffefda 100%);
        border-color: #fde2ba;
    }
    .sales-ws .sw-kpi-card.tone-cyan {
        background: linear-gradient(145deg, #f1fbfb 0%, #dff5f5 100%);
        border-color: #c5ecec;
    }

    html[data-theme="dark"] .sales-ws .sw-kpi-card.tone-blue,
    html[data-theme="dark"] .sales-ws .sw-kpi-card.tone-green,
    html[data-theme="dark"] .sales-ws .sw-kpi-card.tone-purple,
    html[data-theme="dark"] .sales-ws .sw-kpi-card.tone-emerald,
    html[data-theme="dark"] .sales-ws .sw-kpi-card.tone-amber,
    html[data-theme="dark"] .sales-ws .sw-kpi-card.tone-cyan {
        background: var(--sw-surface);
        border-color: var(--sw-border);
    }

    .sales-ws .sw-kpi-icon {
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

    .sales-ws .sw-kpi-icon.tone-blue    { background: #dbeafe; color: #1d4ed8; }
    .sales-ws .sw-kpi-icon.tone-green   { background: #dcfce7; color: #15803d; }
    .sales-ws .sw-kpi-icon.tone-purple  { background: #ede9fe; color: #7c3aed; }
    .sales-ws .sw-kpi-icon.tone-emerald { background: #d1fae5; color: #047857; }
    .sales-ws .sw-kpi-icon.tone-amber   { background: #fef3c7; color: #d97706; }
    .sales-ws .sw-kpi-icon.tone-cyan    { background: #ccfbf1; color: #0f766e; }

    .sales-ws .sw-kpi-body {
        position: relative;
        z-index: 2;
        min-width: 0;
        flex: 1;
    }

    .sales-ws .sw-kpi-label {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--sw-ink-secondary);
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .sales-ws .sw-kpi-val {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.32rem;
        font-weight: 700;
        color: var(--sw-ink);
        line-height: 1.15;
        margin-bottom: 5px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sales-ws .sw-kpi-sub {
        font-size: 0.71rem;
        color: var(--sw-muted);
        font-weight: 500;
        line-height: 1.25;
    }

    .sales-ws .sw-kpi-wave {
        position: absolute;
        right: 0;
        bottom: 0;
        width: 110px;
        height: 36px;
        pointer-events: none;
        opacity: 0.85;
        z-index: 1;
    }

    /* ── 3. Surface Cards & Integrated Filter Panel ── */
    .sales-ws .sw-card {
        background: var(--sw-surface);
        border: 1px solid var(--sw-border);
        border-radius: var(--sw-radius);
        box-shadow: var(--sw-shadow);
        overflow: hidden;
        min-width: 0;
    }

    .sales-ws .sw-filter-body {
        padding: 13px 18px;
        border-bottom: 1px solid var(--sw-border);
        background: var(--sw-surface);
    }

    .sales-ws .sw-filter-grid {
        display: grid;
        grid-template-columns: minmax(260px, 2.5fr) minmax(200px, 1fr);
        gap: 12px;
        align-items: end;
    }

    .sales-ws .sw-filter-label {
        display: block;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--sw-ink-secondary);
        margin-bottom: 5px;
        white-space: nowrap;
    }

    .sales-ws .sw-input-wrap {
        position: relative;
    }

    .sales-ws .sw-input-wrap i {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--sw-muted);
        font-size: 0.8rem;
        pointer-events: none;
    }

    .sales-ws .sw-input,
    .sales-ws .sw-select {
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

    .sales-ws .sw-input.has-icon {
        padding-left: 29px;
    }

    .sales-ws .sw-input:focus,
    .sales-ws .sw-select:focus {
        border-color: var(--sw-blue);
        box-shadow: 0 0 0 3px rgba(29, 111, 235, 0.12);
    }

    .sales-ws .sw-btn-clear {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 35px;
        padding: 0 13px;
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

    .sales-ws .sw-btn-clear:hover {
        background: var(--sw-surface-soft);
        color: var(--sw-ink);
    }

    .sales-ws .sw-btn-apply {
        display: inline-flex;
        align-items: center;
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

    .sales-ws .sw-btn-apply:hover {
        background: var(--sw-blue-hover);
    }

    /* ── 4. Outpatient Sales Table Card ── */
    .sales-ws .sw-card-header {
        padding: 14px 18px;
        border-bottom: 1px solid var(--sw-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .sales-ws .sw-card-header-left {
        display: flex;
        align-items: center;
        gap: 11px;
    }

    .sales-ws .sw-section-icon {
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

    .sales-ws .sw-card-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.25;
    }

    .sales-ws .sw-card-sub {
        font-size: 0.76rem;
        color: var(--sw-muted);
        margin: 1px 0 0 0;
    }

    .sales-ws .sw-showing-pill {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 999px;
        background: var(--sw-surface-soft);
        border: 1px solid var(--sw-border);
        color: var(--sw-ink-secondary);
        font-size: 0.74rem;
        font-weight: 600;
    }

    .sales-ws .sw-table-scroll {
        max-height: 430px;
        overflow-y: auto;
        overflow-x: auto;
        scrollbar-width: thin;
        scrollbar-color: var(--sw-border-strong) transparent;
    }

    .sales-ws .sw-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin: 0;
        font-size: 0.8rem;
    }

    .sales-ws .sw-table thead th {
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

    html[data-theme="dark"] .sales-ws .sw-table thead th,
    html[data-bs-theme="dark"] .sales-ws .sw-table thead th {
        background: var(--sw-surface-soft);
    }

    .sales-ws .sw-table tbody td {
        padding: 11px 12px;
        border-bottom: 1px solid var(--sw-border);
        vertical-align: middle;
        color: var(--sw-ink);
    }

    .sales-ws .sw-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .sales-ws .sw-table tbody tr:hover td {
        background: var(--sw-surface-soft);
    }

    .sales-ws .sw-txn-link {
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.79rem;
        font-weight: 700;
        color: var(--sw-blue);
        text-decoration: none;
        white-space: nowrap;
    }

    .sales-ws .sw-txn-link:hover {
        text-decoration: underline;
    }

    .sales-ws .sw-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .sales-ws .sw-pill-outpatient {
        background: #e8f1ff;
        color: #1d6feb;
    }

    .sales-ws .sw-pill-paid {
        background: #e6f8ed;
        color: #15803d;
    }

    .sales-ws .sw-pill-unpaid {
        background: #fff1f2;
        color: #be123c;
    }

    .sales-ws .sw-pill-refunded {
        background: #fff5e5;
        color: #b45309;
    }

    .sales-ws .sw-pill-voided {
        background: #fee2e2;
        color: #b91c1c;
    }

    .sales-ws .sw-active-dot {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.76rem;
        font-weight: 700;
        color: #15803d;
        white-space: nowrap;
    }

    .sales-ws .sw-active-dot::before {
        content: '';
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #16a34a;
        display: inline-block;
    }

    .sales-ws .sw-active-dot.is-void {
        color: #dc2626;
    }

    .sales-ws .sw-active-dot.is-void::before {
        background: #dc2626;
    }

    .sales-ws .sw-kebab-btn {
        width: 28px;
        height: 28px;
        border-radius: 7px;
        border: 1px solid transparent;
        background: transparent;
        color: var(--sw-ink-secondary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .sales-ws .sw-kebab-btn:hover {
        background: var(--sw-surface-soft);
        border-color: var(--sw-border);
    }

    /* ── 5. Bottom 3-Column Analytics & Activities Row ── */
    .sales-ws .sw-bottom-grid {
        display: grid;
        grid-template-columns: 1fr 1.45fr 1.15fr;
        gap: 14px;
    }

    @media (max-width: 1199.98px) {
        .sales-ws .sw-bottom-grid {
            grid-template-columns: 1fr;
        }
    }

    .sales-ws .sw-donut-body {
        padding: 16px 18px 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 18px;
        min-height: 205px;
    }

    .sales-ws .sw-donut-box {
        position: relative;
        width: 142px;
        height: 142px;
        flex-shrink: 0;
    }

    .sales-ws .sw-donut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        text-align: center;
    }

    .sales-ws .sw-donut-total {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.02rem;
        font-weight: 700;
        color: var(--sw-ink);
        line-height: 1.15;
    }

    .sales-ws .sw-donut-sub {
        font-size: 0.7rem;
        color: var(--sw-muted);
    }

    .sales-ws .sw-activity-row {
        padding: 12px 18px;
        border-bottom: 1px solid var(--sw-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        font-size: 0.8rem;
    }

    .sales-ws .sw-activity-row:last-of-type {
        border-bottom: 0;
    }

    .sales-ws .sw-act-badge {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        flex-shrink: 0;
    }

    .sales-ws .sw-act-badge.is-rx   { background: #dcfce7; color: #15803d; }
    .sales-ws .sw-act-badge.is-otc  { background: #dbeafe; color: #1d4ed8; }
    .sales-ws .sw-act-badge.is-walk { background: #ede9fe; color: #6d28d9; }

    @media (max-width: 1399.98px) {
        .sales-ws .sw-kpi-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 1199.98px) {
        .sales-ws .sw-filter-grid {
            grid-template-columns: 1.8fr 1fr;
        }
    }

    @media (max-width: 767.98px) {
        .sales-ws .sw-kpi-grid,
        .sales-ws .sw-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .sales-ws .sw-donut-body {
            flex-direction: column;
        }
    }

    @media (max-width: 575.98px) {
        .sales-ws .sw-kpi-grid,
        .sales-ws .sw-filter-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
@include('pharmacy.sales._subnav')

@php
    $dateRangeLabel = (request('date_from') || request('date_to'))
        ? ((request('date_from') ? \Carbon\Carbon::parse(request('date_from'))->format('M j, Y') : 'Start')
            . ' – '
            . (request('date_to') ? \Carbon\Carbon::parse(request('date_to'))->format('M j, Y') : now()->format('M j, Y')))
        : (now()->startOfMonth()->format('M j') . ' – ' . now()->format('M j, Y'));
@endphp

<div class="sales-ws">

    {{-- ── 1. Top Header Bar ── --}}
    <div class="sw-top-bar">
        <div class="sw-top-left">
            <div class="sw-top-icon" aria-hidden="true">
                <i class="bi bi-bag-check-fill"></i>
            </div>
            <div>
                <h1 class="sw-top-title">Outpatient Transactions</h1>
                <p class="sw-top-sub">View and monitor outpatient pharmacy sales and dispensing transactions</p>
            </div>
        </div>

        <div class="sw-top-actions">
            <div class="sw-period-wrap" id="swPeriodWrap">
                <div class="sw-period-pill">
                    <button type="button"
                            id="swPeriodCalendarBtn"
                            class="sw-period-cal-btn"
                            title="Customize Date or Date Range"
                            aria-label="Customize date range">
                        <i class="bi bi-calendar3 text-primary"></i>
                    </button>
                    <select id="swQuickDateRange" class="sw-period-select" aria-label="Quick date range filter">
                        <option value="">{{ $dateRangeLabel }}</option>
                        <option value="today">Today ({{ now()->format('M j, Y') }})</option>
                        <option value="month">This Month ({{ now()->startOfMonth()->format('M j') }} – {{ now()->format('M j, Y') }})</option>
                        <option value="7d">Last 7 Days</option>
                        <option value="30d">Last 30 Days</option>
                        <option value="all">All Time</option>
                        <option value="custom">Custom Date / Range...</option>
                    </select>
                </div>

                <div class="sw-date-popover" id="swCustomDatePopover" role="dialog" aria-label="Custom date range picker">
                    <div class="sw-date-popover-title">
                        <span><i class="bi bi-calendar-range me-1 text-primary"></i>Custom Date / Range</span>
                        <button type="button" class="btn-close" style="font-size: 0.65rem;" id="swCloseDatePopoverBtn" aria-label="Close"></button>
                    </div>
                    <div class="sw-date-popover-grid">
                        <div>
                            <label class="sw-filter-label" for="swPopoverDateFrom">From Date</label>
                            <input type="date" id="swPopoverDateFrom" value="{{ request('date_from') }}" class="sw-input">
                        </div>
                        <div>
                            <label class="sw-filter-label" for="swPopoverDateTo">To Date</label>
                            <input type="date" id="swPopoverDateTo" value="{{ request('date_to') }}" class="sw-input">
                        </div>
                    </div>
                    <div class="sw-date-popover-actions">
                        <button type="button" id="swResetDateRangeBtn" class="sw-btn-clear" style="height: 31px; padding: 0 10px; font-size: 0.74rem;">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            <span>All Time</span>
                        </button>
                        <button type="button" id="swApplyDateRangeBtn" class="sw-btn-apply" style="height: 31px; padding: 0 12px; font-size: 0.74rem;">
                            <i class="bi bi-check2"></i>
                            <span>Apply Date</span>
                        </button>
                    </div>
                </div>
            </div>

            <a href="{{ route('reports.pharmacy.activity', array_filter(['date_from' => request('date_from'), 'date_to' => request('date_to')])) }}"
               class="sw-btn-export">
                <i class="bi bi-download"></i>
                <span>Export Report</span>
            </a>
        </div>
    </div>

    {{-- ── 2. Top 6 Pastel Sparkline KPI Scorecards ── --}}
    <div class="sw-kpi-grid">
        {{-- Card 1: Total Outpatient Transactions --}}
        <div class="sw-kpi-card tone-blue">
            <div class="sw-kpi-icon tone-blue"><i class="bi bi-file-earmark-text-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Total Outpatient Transactions</div>
                <div class="sw-kpi-val">{{ number_format((int) ($stats['total_transactions'] ?? 0)) }}</div>
                <div class="sw-kpi-sub">Registered Outpatient Records</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10 L 110 36 L 0 36 Z" fill="rgba(37, 99, 235, 0.14)"/>
                <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10" stroke="#2563EB" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        {{-- Card 2: Gross Amount --}}
        <div class="sw-kpi-card tone-green">
            <div class="sw-kpi-icon tone-green">&#8369;</div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Gross Amount</div>
                <div class="sw-kpi-val">&#8369;{{ number_format((float) ($stats['gross_amount'] ?? 0), 2) }}</div>
                <div class="sw-kpi-sub">Pre-discount subtotal</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 30 Q 28 28, 50 20 T 85 15 T 110 8 L 110 36 L 0 36 Z" fill="rgba(22, 163, 74, 0.14)"/>
                <path d="M0 30 Q 28 28, 50 20 T 85 15 T 110 8" stroke="#16A34A" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        {{-- Card 3: Total Discounts Given --}}
        <div class="sw-kpi-card tone-purple">
            <div class="sw-kpi-icon tone-purple"><i class="bi bi-tag-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label" style="color: #7c3aed;">Total Discounts Given</div>
                <div class="sw-kpi-val">-&#8369;{{ number_format((float) ($stats['total_discounts'] ?? 0), 2) }}</div>
                <div class="sw-kpi-sub">Statutory &amp; Authorized</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12 L 110 36 L 0 36 Z" fill="rgba(124, 58, 237, 0.14)"/>
                <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12" stroke="#7C3AED" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        {{-- Card 4: Total Outpatient Sales --}}
        <div class="sw-kpi-card tone-emerald">
            <div class="sw-kpi-icon tone-emerald"><i class="bi bi-cash-stack"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Total Outpatient Sales</div>
                <div class="sw-kpi-val">&#8369;{{ number_format((float) ($stats['total_sales'] ?? 0), 2) }}</div>
                <div class="sw-kpi-sub">Completed Outpatient Revenue</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 32 Q 25 25, 52 22 T 86 11 T 110 9 L 110 36 L 0 36 Z" fill="rgba(5, 150, 105, 0.15)"/>
                <path d="M0 32 Q 25 25, 52 22 T 86 11 T 110 9" stroke="#059669" stroke-width="1.6" fill="none"/>
            </svg>
        </div>
    </div>

    {{-- ── 3. Outpatient Transactions Table Card (with Integrated Search & Filter Bar) ── --}}
    <div class="sw-card">
        <div class="sw-card-header">
            <div class="sw-card-header-left">
                <div class="sw-section-icon" aria-hidden="true">
                    <i class="bi bi-bag-check-fill"></i>
                </div>
                <div>
                    <h2 class="sw-card-title">Outpatient Medication Purchases &amp; Dispensing Ledger</h2>
                    <p class="sw-card-sub">Registered outpatient direct and prescription-linked pharmacy sales</p>
                </div>
            </div>
            <span class="sw-showing-pill">
                Showing {{ $transactions->firstItem() ?? 0 }}–{{ $transactions->lastItem() ?? 0 }} of {{ $transactions->total() }} records
            </span>
        </div>

        <div class="sw-filter-body">
            <form method="GET" action="{{ route('pharmacy.transactions.outpatient') }}" id="salesFilterForm">
                <input type="hidden" id="swDateFrom" name="date_from" value="{{ request('date_from') }}">
                <input type="hidden" id="swDateTo" name="date_to" value="{{ request('date_to') }}">

                <div class="sw-filter-grid">
                    <div>
                        <label class="sw-filter-label" for="swSearchInput">
                            <i class="bi bi-search me-1"></i>Search
                        </label>
                        <div class="sw-input-wrap">
                            <i class="bi bi-search"></i>
                            <input type="text"
                                   id="swSearchInput"
                                   name="search"
                                   value="{{ request('search') }}"
                                   class="sw-input has-icon"
                                   placeholder="Transaction Reference, Patient Name, MRN, Medicine...">
                        </div>
                    </div>

                    <div>
                        <label class="sw-filter-label" for="swTxnTypeSelect">Transaction Type</label>
                        <select id="swTxnTypeSelect" name="transaction_type" class="sw-select" onchange="this.form.submit()">
                            <option value="">All Outpatient Transaction Types</option>
                            <option value="prescription" {{ in_array(request('transaction_type'), ['prescription', 'Prescription Sale'], true) ? 'selected' : '' }}>Prescription Sale</option>
                            <option value="walk_in" {{ in_array(request('transaction_type'), ['walk_in', 'Outpatient Direct / OTC Sale', 'Walk-in / OTC Sale', 'Walk-In / OTC Sale'], true) ? 'selected' : '' }}>Outpatient Direct / OTC Sale</option>
                        </select>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-responsive sw-table-scroll">
            <table class="sw-table">
                <thead>
                    <tr>
                        <th>Txn. No.</th>
                        <th>Date &amp; Time</th>
                        <th>Patient Name</th>
                        <th>Patient Type</th>
                        <th>Transaction Type</th>
                        <th class="text-end">Gross Amount</th>
                        <th class="text-end">Discount</th>
                        <th class="text-end">Net Amount</th>
                        <th>Payment Status</th>
                        <th>Dispensing Status</th>
                        <th>Transaction Status</th>
                        <th class="text-center">Process</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $txn)
                        @php
                            $payStatus   = $txn->resolved_payment_status;
                            $dspStatus   = $txn->resolved_dispensing_status;
                            $txnStatus   = $txn->resolved_transaction_status;
                            $txnTypeLbl  = ($txn->sale_type === 'prescription' || $txn->prescription_id)
                                ? 'Prescription Sale'
                                : 'Outpatient Direct / OTC Sale';
                            $payPillCls  = match($payStatus) {
                                'Paid'               => 'sw-pill-paid',
                                'Refunded'           => 'sw-pill-refunded',
                                'Voided'             => 'sw-pill-voided',
                                default              => 'sw-pill-unpaid',
                            };
                            $txnStatusPillCls = match($txnStatus) {
                                'Completed' => 'sw-pill-paid',
                                'Voided'    => 'sw-pill-voided',
                                'Refunded'  => 'sw-pill-refunded',
                                default     => 'sw-pill-unpaid',
                            };
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('pharmacy.transactions.outpatient.show', $txn) }}" class="sw-txn-link">
                                    {{ $txn->transaction_no }}
                                </a>
                            </td>
                            <td class="text-nowrap">
                                <div class="fw-semibold">{{ $txn->transacted_at?->format('M d, Y') }}</div>
                                <div style="font-size: 0.72rem; color: var(--sw-muted);">{{ $txn->transacted_at?->format('h:i A') }}</div>
                            </td>
                            <td class="fw-semibold" style="max-width: 170px;">{{ $txn->resolved_patient_name }}</td>
                            <td>
                                <span class="sw-pill sw-pill-outpatient">
                                    Outpatient
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $txnTypeLbl }}</div>
                                <div style="font-size: 0.72rem; color: var(--sw-muted);">(Via {{ $txn->payment_method }})</div>
                            </td>
                            <td class="text-end font-monospace text-nowrap">&#8369;{{ number_format((float) $txn->subtotal, 2) }}</td>
                            <td class="text-end font-monospace text-nowrap">
                                @if((float) $txn->discount_amount > 0)
                                    <span class="fw-bold" style="color: #ea580c;">-&#8369;{{ number_format((float) $txn->discount_amount, 2) }}</span>
                                @else
                                    <span style="color: var(--sw-muted);">&#8369;0.00</span>
                                @endif
                            </td>
                            <td class="text-end font-monospace fw-bold text-nowrap">&#8369;{{ number_format((float) $txn->grand_total, 2) }}</td>
                            <td>
                                <span class="sw-pill {{ $payPillCls }}">{{ $payStatus }}</span>
                            </td>
                            <td style="color: var(--sw-ink-secondary); white-space: nowrap;">{{ $dspStatus }}</td>
                            <td>
                                @if($txnStatus)
                                    <span class="sw-pill {{ $txnStatusPillCls }}" title="Processed by {{ $txn->pharmacist?->name ?? 'Pharmacist' }}">
                                        {{ $txnStatus }}
                                    </span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="dropdown">
                                    <button class="sw-kebab-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Transaction actions">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
                                        <li>
                                            <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('pharmacy.transactions.outpatient.show', $txn) }}">
                                                <i class="bi bi-eye text-primary"></i>View Complete Details
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('pharmacy.sales.print', $txn) }}" target="_blank">
                                                <i class="bi bi-printer text-secondary"></i>Print Transaction Record
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('pharmacy.pos.receipt', $txn) }}">
                                                <i class="bi bi-receipt text-success"></i>Official POS Receipt
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center py-5 text-muted">
                                <i class="bi bi-bag-check fs-3 d-block mb-2 opacity-50"></i>
                                <div class="fw-semibold">No outpatient pharmacy transactions found</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
            <div class="px-3 py-2 border-top d-flex justify-content-end">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>

</div>
@endsection

@push('scripts')
<script>
(function () {
    const quickRange  = document.getElementById('swQuickDateRange');
    const form        = document.getElementById('salesFilterForm');
    const fromInput   = document.getElementById('swDateFrom');
    const toInput     = document.getElementById('swDateTo');
    const searchInput = document.getElementById('swSearchInput');
    const periodWrap  = document.getElementById('swPeriodWrap');
    const calBtn      = document.getElementById('swPeriodCalendarBtn');
    const popover     = document.getElementById('swCustomDatePopover');
    const closePopBtn = document.getElementById('swCloseDatePopoverBtn');
    const popFrom     = document.getElementById('swPopoverDateFrom');
    const popTo       = document.getElementById('swPopoverDateTo');
    const applyPopBtn = document.getElementById('swApplyDateRangeBtn');
    const resetPopBtn = document.getElementById('swResetDateRangeBtn');

    if (searchInput && form) {
        let searchTimer = null;
        searchInput.addEventListener('input', function () {
            if (searchTimer) clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                form.submit();
            }, 450);
        });
    }

    function openCustomDatePopover() {
        if (!popover) return;
        if (popFrom && fromInput) popFrom.value = fromInput.value || '';
        if (popTo && toInput) popTo.value = toInput.value || '';
        popover.classList.add('is-open');
    }

    function closeCustomDatePopover() {
        if (popover) popover.classList.remove('is-open');
    }

    if (calBtn && popover) {
        calBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            if (popover.classList.contains('is-open')) {
                closeCustomDatePopover();
            } else {
                openCustomDatePopover();
            }
        });
    }

    if (closePopBtn) {
        closePopBtn.addEventListener('click', closeCustomDatePopover);
    }

    if (applyPopBtn && form && fromInput && toInput) {
        applyPopBtn.addEventListener('click', function () {
            fromInput.value = popFrom ? popFrom.value : '';
            toInput.value   = popTo ? popTo.value : '';
            closeCustomDatePopover();
            form.submit();
        });
    }

    if (resetPopBtn && form && fromInput && toInput) {
        resetPopBtn.addEventListener('click', function () {
            if (popFrom) popFrom.value = '';
            if (popTo) popTo.value = '';
            fromInput.value = '';
            toInput.value   = '';
            closeCustomDatePopover();
            form.submit();
        });
    }

    document.addEventListener('click', function (e) {
        if (popover && popover.classList.contains('is-open') && periodWrap && !periodWrap.contains(e.target)) {
            closeCustomDatePopover();
        }
    });

    if (quickRange && form && fromInput && toInput) {
        quickRange.addEventListener('change', function () {
            const val = quickRange.value;
            if (!val) return;
            if (val === 'custom') {
                openCustomDatePopover();
                quickRange.value = '';
                return;
            }
            const today = new Date();
            const fmt = (d) => d.toISOString().slice(0, 10);

            if (val === 'all') {
                fromInput.value = '';
                toInput.value = '';
            } else if (val === 'today') {
                fromInput.value = fmt(today);
                toInput.value = fmt(today);
            } else if (val === 'month') {
                const start = new Date(today.getFullYear(), today.getMonth(), 1);
                fromInput.value = fmt(start);
                toInput.value = fmt(today);
            } else if (val === '7d') {
                const start = new Date(today);
                start.setDate(today.getDate() - 6);
                fromInput.value = fmt(start);
                toInput.value = fmt(today);
            } else if (val === '30d') {
                const start = new Date(today);
                start.setDate(today.getDate() - 29);
                fromInput.value = fmt(start);
                toInput.value = fmt(today);
            }
            form.submit();
        });
    }
})();
</script>
@endpush
