@extends('layouts.app')
@section('title', 'Pharmacy Sales Records — Master Transaction History')
@section('page-title', 'Sales Records')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item active">Sales Records</li>
@endsection

@push('styles')
<style>
    /* ══════════════════════════════════════════════════════════════════
       DTCS HIMS — PHARMACY SALES RECORDS UI
    ══════════════════════════════════════════════════════════════════ */
    .sales-ws {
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

    html[data-theme="dark"] .sales-ws,
    html[data-bs-theme="dark"] .sales-ws {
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
        min-width: 0;
    }

    .sales-ws .sw-top-icon {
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

    .sales-ws .sw-top-title {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.2;
    }

    .sales-ws .sw-top-sub {
        font-size: 0.8125rem;
        color: var(--sw-muted);
        margin: 2px 0 0 0;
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

    /* ── 2. Top 6 Pastel Sparkline KPI Cards ── */
    .sales-ws .sw-kpi-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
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

    /* ── 3. Surface Cards & Filter Panel ── */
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

    .sales-ws .sw-filter-actions {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        margin-top: 0;
        white-space: nowrap;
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

    /* ── 4. Table Card ── */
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
        gap: 10px;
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
        padding: 12px 12px;
        border-bottom: 1px solid var(--sw-border);
        vertical-align: middle;
        color: var(--sw-ink);
    }

    .sales-ws .sw-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .sales-ws .sw-table tbody tr:hover {
        background: rgba(29, 111, 235, 0.025);
    }

    .sales-ws .sw-table th:first-child,
    .sales-ws .sw-table td:first-child {
        padding-left: 18px;
    }

    .sales-ws .sw-table th:last-child,
    .sales-ws .sw-table td:last-child {
        padding-right: 16px;
    }

    .sales-ws .sw-txn-link {
        font-family: 'IBM Plex Mono', monospace;
        font-weight: 700;
        font-size: 0.79rem;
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
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .sales-ws .sw-pill-outpatient {
        background: #e0edff;
        color: #1d4ed8;
    }

    .sales-ws .sw-pill-inpatient {
        background: #ccfbf1;
        color: #0f766e;
    }

    .sales-ws .sw-pill-paid {
        background: #dcfce7;
        color: #15803d;
    }

    .sales-ws .sw-pill-pending {
        background: #fef3c7;
        color: #b45309;
    }

    .sales-ws .sw-pill-unpaid {
        background: #fee2e2;
        color: #b91c1c;
    }

    .sales-ws .sw-pill-void {
        background: #f1f5f9;
        color: #64748b;
    }

    .sales-ws .sw-active-dot {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 600;
        font-size: 0.78rem;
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
        border-radius: 6px;
        border: 0;
        background: transparent;
        color: var(--sw-muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .sales-ws .sw-kebab-btn:hover {
        background: var(--sw-surface-soft);
        color: var(--sw-ink);
    }

    .sales-ws .sw-table-loading-wrap {
        position: relative;
    }

    .sales-ws .sw-table-loading-overlay {
        position: absolute;
        inset: 0;
        z-index: 10;
        display: none;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.72);
        backdrop-filter: blur(1.5px);
        color: var(--sw-ink-secondary);
        font-size: 0.8rem;
        font-weight: 600;
    }

    html[data-theme="dark"] .sales-ws .sw-table-loading-overlay,
    html[data-bs-theme="dark"] .sales-ws .sw-table-loading-overlay {
        background: rgba(15, 23, 42, 0.72);
    }

    .sales-ws .sw-table-loading-wrap.is-loading .sw-table-loading-overlay {
        display: flex;
    }

    .sales-ws .sw-table-loading-wrap.is-loading .sw-table-scroll {
        opacity: 0.45;
        pointer-events: none;
        transition: opacity 0.15s ease;
    }

    /* ── 5. Bottom 3-Column Analytics & Activities ── */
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
                <i class="bi bi-bar-chart-line-fill"></i>
            </div>
            <div>
                <h1 class="sw-top-title">Sales Records</h1>
                <p class="sw-top-sub">View and monitor pharmacy sales transactions</p>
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
        {{-- Card 1: Total Records --}}
        <div class="sw-kpi-card tone-blue">
            <div class="sw-kpi-icon tone-blue"><i class="bi bi-file-earmark-text-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Total Records</div>
                <div class="sw-kpi-val">{{ number_format((int) ($summary['total_transactions'] ?? 0)) }}</div>
                <div class="sw-kpi-sub">Consolidated Master</div>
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
                <div class="sw-kpi-val">&#8369;{{ number_format((float) ($summary['gross_amount'] ?? 0), 2) }}</div>
                <div class="sw-kpi-sub">Pre-discount subtotal</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 30 Q 28 28, 50 20 T 85 15 T 110 8 L 110 36 L 0 36 Z" fill="rgba(22, 163, 74, 0.14)"/>
                <path d="M0 30 Q 28 28, 50 20 T 85 15 T 110 8" stroke="#16A34A" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        {{-- Card 3: Total Discounts --}}
        <div class="sw-kpi-card tone-purple">
            <div class="sw-kpi-icon tone-purple"><i class="bi bi-tag-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label" style="color: #7c3aed;">Total Discounts</div>
                <div class="sw-kpi-val">-&#8369;{{ number_format((float) ($summary['total_discounts'] ?? 0), 2) }}</div>
                <div class="sw-kpi-sub">Statutory &amp; Authorized</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12 L 110 36 L 0 36 Z" fill="rgba(124, 58, 237, 0.14)"/>
                <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12" stroke="#7C3AED" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        {{-- Card 4: Net Amount --}}
        <div class="sw-kpi-card tone-emerald">
            <div class="sw-kpi-icon tone-emerald"><i class="bi bi-cash-stack"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Net Amount</div>
                <div class="sw-kpi-val">&#8369;{{ number_format((float) ($summary['net_amount'] ?? 0), 2) }}</div>
                <div class="sw-kpi-sub">Active Sales &amp; Charges</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 32 Q 25 25, 52 22 T 86 11 T 110 9 L 110 36 L 0 36 Z" fill="rgba(5, 150, 105, 0.15)"/>
                <path d="M0 32 Q 25 25, 52 22 T 86 11 T 110 9" stroke="#059669" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        {{-- Card 5: Collected Cash Sales --}}
        <div class="sw-kpi-card tone-amber">
            <div class="sw-kpi-icon tone-amber"><i class="bi bi-credit-card-2-front-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Collected Cash Sales</div>
                <div class="sw-kpi-val">&#8369;{{ number_format((float) ($summary['collected_sales'] ?? 0), 2) }}</div>
                <div class="sw-kpi-sub">Settled / Paid Revenue</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10 L 110 36 L 0 36 Z" fill="rgba(217, 119, 6, 0.15)"/>
                <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10" stroke="#D97706" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        {{-- Card 6: Inpatient Charges --}}
        <div class="sw-kpi-card tone-cyan">
            <div class="sw-kpi-icon tone-cyan"><i class="bi bi-wallet-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Inpatient Charges</div>
                <div class="sw-kpi-val">&#8369;{{ number_format((float) ($summary['pending_charges'] ?? 0), 2) }}</div>
                <div class="sw-kpi-sub">Pending / Posted Account</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 31 Q 28 24, 52 26 T 86 14 T 110 11 L 110 36 L 0 36 Z" fill="rgba(13, 148, 136, 0.15)"/>
                <path d="M0 31 Q 28 24, 52 26 T 86 14 T 110 11" stroke="#0D9488" stroke-width="1.6" fill="none"/>
            </svg>
        </div>
    </div>

    {{-- ── 3. Consolidated Pharmacy Sales Records Table Card (with Integrated Search & Filter Bar) ── --}}
    <div class="sw-card">
        <div class="sw-card-header">
            <div class="sw-card-header-left">
                <div class="sw-section-icon" aria-hidden="true">
                    <i class="bi bi-clipboard2-check-fill"></i>
                </div>
                <div>
                    <h2 class="sw-card-title">Consolidated Pharmacy Sales Records</h2>
                    <p class="sw-card-sub">Master ledger of all outpatient purchases and inpatient medication charges</p>
                </div>
            </div>
            <span class="sw-showing-pill" id="salesShowingPill">
                Showing {{ $transactions->firstItem() ?? 0 }}–{{ $transactions->lastItem() ?? 0 }} of {{ $transactions->total() }} records
            </span>
        </div>

        <div class="sw-filter-body">
            <form method="GET" action="{{ route('pharmacy.sales.index') }}" id="salesFilterForm">
                @if(request('sort_by'))
                    <input type="hidden" name="sort_by" value="{{ request('sort_by') }}">
                @endif
                @if(request('sort_dir'))
                    <input type="hidden" name="sort_dir" value="{{ request('sort_dir') }}">
                @endif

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
                                   value="{{ request('search', request('transaction_reference')) }}"
                                   class="sw-input has-icon"
                                   placeholder="Transaction Reference, Patient Name, MRN..."
                                   autocomplete="off">
                        </div>
                    </div>

                    <div>
                        <label class="sw-filter-label" for="swTxnTypeSelect">Transaction Type</label>
                        <select id="swTxnTypeSelect" name="transaction_type" class="sw-select">
                            <option value="">All Transaction Types</option>
                            <option value="prescription" {{ in_array(request('transaction_type'), ['prescription', 'Prescription Sale'], true) ? 'selected' : '' }}>Prescription Sale</option>
                            <option value="walk_in" {{ in_array(request('transaction_type'), ['walk_in', 'Walk-in / OTC Sale', 'Walk-In / OTC Sale'], true) ? 'selected' : '' }}>Walk-in / OTC Sale</option>
                            <option value="Inpatient Medication Charge" {{ request('transaction_type') === 'Inpatient Medication Charge' ? 'selected' : '' }}>Inpatient Medication Charge</option>
                        </select>
                    </div>
                </div>
            </form>
        </div>

        <div id="salesTableContainer" class="sw-table-loading-wrap">
            <div class="sw-table-loading-overlay" aria-live="polite" aria-busy="true">
                <span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>
                <span>Loading records...</span>
            </div>

        <div class="table-responsive sw-table-scroll">
            <table class="sw-table">
                <thead>
                    <tr>
                        <th>Txn. No.</th>
                        <th>Transaction #</th>
                        <th>Patient Name</th>
                        <th>Patient MRN</th>
                        <th>Patient Type</th>
                        <th>Transaction Type</th>
                        <th class="text-end">Gross Amount</th>
                        <th class="text-end">Discount</th>
                        <th class="text-end">Net Amount</th>
                        <th>Payment Status</th>
                        <th>Billing Forwarding</th>
                        <th>Transaction Status</th>
                        <th class="text-center">Process</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $txn)
                        @php
                            $payStatus = $txn->resolved_payment_status;
                            $fwdStatus = $txn->resolved_billing_forwarding_status;
                            $pType     = $txn->resolved_patient_type;
                            $txnStatus = $txn->resolved_transaction_status;

                            $payPillClass = match($payStatus) {
                                'Paid'                      => 'sw-pill-paid',
                                'Pending Charge', 'Partially Paid', 'Posted to Patient Account' => 'sw-pill-pending',
                                'Unpaid'                    => 'sw-pill-unpaid',
                                'Refunded'                  => 'sw-pill-pending',
                                'Voided'                    => 'sw-pill-unpaid',
                                default                     => 'sw-pill-void',
                            };
                            $txnStatusPillClass = match($txnStatus) {
                                'Completed' => 'sw-pill-paid',
                                'Voided'    => 'sw-pill-unpaid',
                                'Refunded'  => 'sw-pill-pending',
                                default     => 'sw-pill-void',
                            };
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('pharmacy.sales.show', $txn) }}" class="sw-txn-link">
                                    {{ $txn->transaction_no }}
                                </a>
                            </td>
                            <td class="text-nowrap">
                                <div class="fw-semibold">{{ $txn->transacted_at?->format('M d, Y') ?? '—' }}</div>
                                <div style="font-size: 0.72rem; color: var(--sw-muted);">{{ $txn->transacted_at?->format('h:i A') ?? '' }}</div>
                            </td>
                            <td class="fw-semibold" style="max-width: 170px;">{{ $txn->resolved_patient_name }}</td>
                            <td class="font-monospace" style="color: var(--sw-ink-secondary); white-space: nowrap;">{{ $txn->resolved_patient_mrn }}</td>
                            <td>
                                <span class="sw-pill {{ $pType === 'Inpatient' ? 'sw-pill-inpatient' : 'sw-pill-outpatient' }}">
                                    {{ $pType }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $txn->resolved_transaction_type }}</div>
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
                                <span class="sw-pill {{ $payPillClass }}">{{ $payStatus }}</span>
                            </td>
                            <td style="color: var(--sw-ink-secondary); white-space: nowrap;">{{ $fwdStatus }}</td>
                            <td>
                                @if($txnStatus)
                                    <span class="sw-pill {{ $txnStatusPillClass }}"
                                          title="Processed by {{ $txn->pharmacist?->name ?? 'Pharmacist' }}">
                                        {{ $txnStatus }}
                                    </span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="dropdown">
                                    <button class="sw-kebab-btn" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Transaction actions">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
                                        <li>
                                            <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('pharmacy.sales.show', $txn) }}">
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
                            <td colspan="13" class="text-center py-5" style="color: var(--sw-muted);">
                                <i class="bi bi-receipt-cutoff fs-3 d-block mb-2 opacity-50"></i>
                                No pharmacy sales or transaction records found matching your criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
            <div class="p-3 border-top sw-card-footer" style="border-color: var(--sw-border) !important;">
                {{ $transactions->links() }}
            </div>
        @endif
        </div>
    </div>

    {{-- ── 5. Bottom 3-Column Analytics & Recent Activities ── --}}
    <div class="row g-3">
        {{-- Card 1: Sales Summary Donut --}}
        <div class="col-lg-4">
            <div class="sw-card h-100">
                <div class="sw-card-header">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-pie-chart-fill text-primary fs-5"></i>
                        <div>
                            <h3 class="sw-card-title">Sales Summary</h3>
                            <p class="sw-card-sub">Sales breakdown by type</p>
                        </div>
                    </div>
                </div>
                <div class="sw-donut-body">
                    <div class="sw-donut-box">
                        <canvas id="salesTypeDonut"></canvas>
                        <div class="sw-donut-center">
                            <span class="sw-donut-total">&#8369;{{ number_format((float) ($summary['gross_amount'] ?? 0), 2) }}</span>
                            <span class="sw-donut-sub">Total Sales</span>
                        </div>
                    </div>
                    <div class="d-flex flex-column gap-3">
                        <div class="d-flex align-items-start gap-2">
                            <span class="rounded-circle mt-1 flex-shrink-0" style="width: 9px; height: 9px; background: #1d6feb;"></span>
                            <div>
                                <div class="fw-bold small">Prescription Sales</div>
                                <div style="font-size: 0.75rem; color: var(--sw-muted);">
                                    &#8369;{{ number_format((float) ($summary['rx_gross'] ?? 0), 2) }} ({{ number_format((float) ($summary['rx_pct'] ?? 0), 1) }}%)
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-start gap-2">
                            <span class="rounded-circle mt-1 flex-shrink-0" style="width: 9px; height: 9px; background: #16a34a;"></span>
                            <div>
                                <div class="fw-bold small">OTC Sales</div>
                                <div style="font-size: 0.75rem; color: var(--sw-muted);">
                                    &#8369;{{ number_format((float) ($summary['otc_gross'] ?? 0), 2) }} ({{ number_format((float) ($summary['otc_pct'] ?? 0), 1) }}%)
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 2: Sales Trend Area-Line Chart --}}
        <div class="col-lg-4">
            <div class="sw-card h-100">
                <div class="sw-card-header">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-graph-up-arrow text-primary fs-5"></i>
                        <div>
                            <h3 class="sw-card-title">Sales Trend</h3>
                            <p class="sw-card-sub">Daily sales overview</p>
                        </div>
                    </div>
                    <select id="salesTrendRange" class="form-select form-select-sm" style="width: auto; border-radius: 8px; font-size: 0.75rem;">
                        <option value="7">Last 7 Days</option>
                        <option value="30">Last 30 Days</option>
                    </select>
                </div>
                <div class="p-3" style="height: 205px;">
                    <canvas id="salesTrendChart"></canvas>
                </div>
            </div>
        </div>

        {{-- Card 3: Recent Activities --}}
        <div class="col-lg-4">
            <div class="sw-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="sw-card-header">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-clock-history text-primary fs-5"></i>
                            <div>
                                <h3 class="sw-card-title">Recent Activities</h3>
                                <p class="sw-card-sub">Latest dispensing activities</p>
                            </div>
                        </div>
                    </div>
                    <div>
                        @forelse(($recentActivities ?? collect())->take(4) as $act)
                            @php
                                $isRxSale = $act->sale_type === 'prescription' || $act->prescription_id !== null;
                                $isNamedOtc = ! $isRxSale && $act->patient_id !== null;
                                $actLabel = $isRxSale
                                    ? 'Prescription Dispensed'
                                    : ($isNamedOtc ? 'OTC Sale Processed' : 'Walk-In Transaction');
                                $actBadgeClass = $isRxSale ? 'is-rx' : ($isNamedOtc ? 'is-otc' : 'is-walk');
                                $actIcon = $isRxSale ? 'bi-check-lg' : ($isNamedOtc ? 'bi-cart-check-fill' : 'bi-capsule-pill');
                            @endphp
                            <div class="sw-activity-row">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="sw-act-badge {{ $actBadgeClass }}" aria-hidden="true">
                                        <i class="bi {{ $actIcon }}"></i>
                                    </span>
                                    <span class="fw-bold text-truncate">{{ $actLabel }}</span>
                                </div>
                                <span class="text-nowrap" style="font-size: 0.73rem; color: var(--sw-muted);">
                                    {{ $act->transacted_at?->format('M d, Y h:i A') ?? '—' }}
                                </span>
                                <span class="fw-bold text-nowrap" style="color: #15803d;">
                                    &#8369;{{ number_format((float) $act->grand_total, 2) }}
                                </span>
                            </div>
                        @empty
                            <div class="text-center py-4 small" style="color: var(--sw-muted);">
                                No recent sales activities recorded.
                            </div>
                        @endforelse
                    </div>
                </div>
                <div class="px-3 py-2 text-end border-top" style="border-color: var(--sw-border) !important;">
                    <a href="{{ route('pharmacy.dispensing.index') }}" class="text-decoration-none fw-semibold" style="font-size: 0.76rem; color: var(--sw-blue);">
                        View All Activities <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

</div>

<script type="application/json" id="sw-donut-data">
    {"rx": {{ (float) ($summary['rx_gross'] ?? 0) }}, "otc": {{ (float) ($summary['otc_gross'] ?? 0) }}}
</script>
<script type="application/json" id="sw-trend-7d">@json($salesTrend7d ?? [])</script>
<script type="application/json" id="sw-trend-30d">@json($salesTrend30d ?? [])</script>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
    // Quick date range header dropdown, custom date range popover & table-only AJAX filtering
    const quickRange   = document.getElementById('swQuickDateRange');
    const form         = document.getElementById('salesFilterForm');
    const fromInput    = document.getElementById('swDateFrom');
    const toInput      = document.getElementById('swDateTo');
    const searchInput  = document.getElementById('swSearchInput');
    const txnTypeSel   = document.getElementById('swTxnTypeSelect');
    const tableWrap    = document.getElementById('salesTableContainer');
    const showingPill  = document.getElementById('salesShowingPill');
    const periodWrap   = document.getElementById('swPeriodWrap');
    const calBtn       = document.getElementById('swPeriodCalendarBtn');
    const popover      = document.getElementById('swCustomDatePopover');
    const closePopBtn  = document.getElementById('swCloseDatePopoverBtn');
    const popFrom      = document.getElementById('swPopoverDateFrom');
    const popTo        = document.getElementById('swPopoverDateTo');
    const applyPopBtn  = document.getElementById('swApplyDateRangeBtn');
    const resetPopBtn  = document.getElementById('swResetDateRangeBtn');

    let salesFetchAbort = null;

    function buildSalesFilterUrl() {
        const url = new URL(form.action, window.location.origin);
        const formData = new FormData(form);
        for (const [k, v] of formData.entries()) {
            const trimmed = String(v).trim();
            if (trimmed !== '') {
                url.searchParams.set(k, trimmed);
            }
        }
        return url.toString();
    }

    async function loadSalesTableOnly(customUrl) {
        if (!form || !tableWrap) return;

        const targetUrl = customUrl || buildSalesFilterUrl();
        const pageOverlay = document.getElementById('cardio-loader-overlay');
        if (pageOverlay) pageOverlay.style.display = 'none';

        if (salesFetchAbort) salesFetchAbort.abort();
        salesFetchAbort = new AbortController();

        tableWrap.classList.add('is-loading');

        try {
            const res = await fetch(targetUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                },
                signal: salesFetchAbort.signal
            });
            if (!res.ok) return;

            const html = await res.text();
            const doc  = new DOMParser().parseFromString(html, 'text/html');

            const nextTableWrap = doc.getElementById('salesTableContainer');
            if (nextTableWrap) {
                tableWrap.innerHTML = nextTableWrap.innerHTML;
            }

            const nextPill = doc.getElementById('salesShowingPill');
            if (showingPill && nextPill) {
                showingPill.innerHTML = nextPill.innerHTML;
            }

            window.history.replaceState({}, '', targetUrl);
        } catch (err) {
            if (err.name !== 'AbortError') {
                console.error('Sales table filter failed:', err);
            }
        } finally {
            tableWrap.classList.remove('is-loading');
        }
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            loadSalesTableOnly();
        }, true);
    }

    if (txnTypeSel && form) {
        txnTypeSel.addEventListener('change', function () {
            loadSalesTableOnly();
        });
    }

    if (searchInput && form) {
        let searchTimer = null;
        searchInput.addEventListener('input', function () {
            if (searchTimer) clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                loadSalesTableOnly();
            }, 300);
        });
    }

    if (tableWrap) {
        tableWrap.addEventListener('click', function (e) {
            const link = e.target.closest('a.page-link, .pagination a');
            if (!link || !link.href) return;
            e.preventDefault();
            e.stopImmediatePropagation();
            loadSalesTableOnly(link.href);
        }, true);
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
            loadSalesTableOnly();
        });
    }

    if (resetPopBtn && form && fromInput && toInput) {
        resetPopBtn.addEventListener('click', function () {
            if (popFrom) popFrom.value = '';
            if (popTo) popTo.value = '';
            fromInput.value = '';
            toInput.value   = '';
            closeCustomDatePopover();
            loadSalesTableOnly();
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
            loadSalesTableOnly();
        });
    }

    function initSalesCharts() {
        if (typeof Chart === 'undefined') return;

        const isDark = document.documentElement.getAttribute('data-theme') === 'dark'
            || document.documentElement.getAttribute('data-bs-theme') === 'dark';
        const gridColor = isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(148, 163, 184, 0.22)';
        const tickColor = isDark ? '#94a3b8' : '#64748b';

        // 1. Sales Summary Donut
        const donutCanvas = document.getElementById('salesTypeDonut');
        const donutJsonEl = document.getElementById('sw-donut-data');
        if (donutCanvas && donutJsonEl) {
            const d = JSON.parse(donutJsonEl.textContent || '{}');
            const rx  = Number(d.rx || 0);
            const otc = Number(d.otc || 0);
            const hasData = (rx + otc) > 0;

            new Chart(donutCanvas, {
                type: 'doughnut',
                data: {
                    labels: hasData ? ['Prescription Sales', 'OTC Sales'] : ['No Sales'],
                    datasets: [{
                        data: hasData ? [rx, otc] : [1],
                        backgroundColor: hasData ? ['#1D6FEB', '#16A34A'] : ['#CBD5E1'],
                        borderColor: isDark ? '#111827' : '#FFFFFF',
                        borderWidth: 3,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    cutout: '70%',
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: hasData }
                    }
                }
            });
        }

        // 2. Sales Trend Area-Line Chart
        const t7El  = document.getElementById('sw-trend-7d');
        const t30El = document.getElementById('sw-trend-30d');
        const t7    = t7El ? JSON.parse(t7El.textContent || '[]') : [];
        const t30   = t30El ? JSON.parse(t30El.textContent || '[]') : [];

        let trendChart = null;
        function renderSalesTrend(data) {
            const canvas = document.getElementById('salesTrendChart');
            if (!canvas) return;
            if (trendChart) {
                trendChart.destroy();
                trendChart = null;
            }
            if (!data || data.length === 0) return;

            const ctx = canvas.getContext('2d');
            const grad = ctx.createLinearGradient(0, 0, 0, 180);
            grad.addColorStop(0, 'rgba(29, 111, 235, 0.24)');
            grad.addColorStop(1, 'rgba(29, 111, 235, 0.01)');

            trendChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.map(item => item.label),
                    datasets: [{
                        label: 'Sales (₱)',
                        data: data.map(item => Number(item.total || 0)),
                        borderColor: '#1D6FEB',
                        backgroundColor: grad,
                        borderWidth: 2.2,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3.5,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#1D6FEB',
                        pointBorderColor: isDark ? '#111827' : '#FFFFFF',
                        pointBorderWidth: 1.5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: tickColor, font: { size: 10.5 } }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: gridColor },
                            ticks: { color: tickColor, font: { size: 10.5 } }
                        }
                    }
                }
            });
        }

        renderSalesTrend(t7);
        const rangeSel = document.getElementById('salesTrendRange');
        if (rangeSel) {
            rangeSel.addEventListener('change', function () {
                renderSalesTrend(rangeSel.value === '30' ? t30 : t7);
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSalesCharts);
    } else {
        initSalesCharts();
    }
})();
</script>
@endpush
