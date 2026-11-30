@extends('layouts.app')
@section('title', 'Pharmacy Discounts & Adjustments')
@section('page-title', 'Discounts & Adjustments')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item active">Discounts &amp; Adjustments</li>
@endsection

@push('styles')
<style>
    /* ══════════════════════════════════════════════════════════════════
       DTCS HIMS — PHARMACY DISCOUNTS & ADJUSTMENTS UI (Sales Workspace Style)
    ══════════════════════════════════════════════════════════════════ */
    .disc-ws {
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

    html[data-theme="dark"] .disc-ws,
    html[data-bs-theme="dark"] .disc-ws {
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
    .disc-ws .sw-top-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .disc-ws .sw-top-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .disc-ws .sw-top-icon {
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

    .disc-ws .sw-top-title {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.2;
    }

    .disc-ws .sw-top-sub {
        font-size: 0.8125rem;
        color: var(--sw-muted);
        margin: 2px 0 0 0;
    }

    .disc-ws .sw-top-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }

    .disc-ws .sw-period-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
    }

    .disc-ws .sw-period-pill {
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

    .disc-ws .sw-period-cal-btn {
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

    .disc-ws .sw-period-cal-btn:hover {
        background: var(--sw-blue-soft);
    }

    .disc-ws .sw-period-select {
        border: 0;
        background: transparent;
        color: var(--sw-ink);
        font-size: 0.8125rem;
        font-weight: 600;
        outline: none;
        cursor: pointer;
        padding-right: 4px;
    }

    .disc-ws .sw-date-popover {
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

    .disc-ws .sw-date-popover.is-open {
        display: block;
    }

    .disc-ws .sw-date-popover-title {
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

    .disc-ws .sw-date-popover-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        margin-bottom: 10px;
    }

    .disc-ws .sw-date-popover-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-top: 8px;
        border-top: 1px solid var(--sw-border);
    }

    /* ── 2. Top 5 Pastel Sparkline KPI Cards ── */
    .disc-ws .sw-kpi-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 12px;
    }

    .disc-ws .sw-kpi-card {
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

    .disc-ws .sw-kpi-card.tone-blue {
        background: linear-gradient(145deg, #f3f8ff 0%, #e5f0ff 100%);
        border-color: #d4e6ff;
    }
    .disc-ws .sw-kpi-card.tone-amber {
        background: linear-gradient(145deg, #fffaf2 0%, #ffefda 100%);
        border-color: #fde2ba;
    }
    .disc-ws .sw-kpi-card.tone-purple {
        background: linear-gradient(145deg, #f9f5ff 0%, #f1e8ff 100%);
        border-color: #e5d4ff;
    }
    .disc-ws .sw-kpi-card.tone-cyan {
        background: linear-gradient(145deg, #f1fbfb 0%, #dff5f5 100%);
        border-color: #c5ecec;
    }
    .disc-ws .sw-kpi-card.tone-green {
        background: linear-gradient(145deg, #f2fcf6 0%, #e2f8ec 100%);
        border-color: #c8f0da;
    }

    html[data-theme="dark"] .disc-ws .sw-kpi-card.tone-blue,
    html[data-theme="dark"] .disc-ws .sw-kpi-card.tone-amber,
    html[data-theme="dark"] .disc-ws .sw-kpi-card.tone-purple,
    html[data-theme="dark"] .disc-ws .sw-kpi-card.tone-cyan,
    html[data-theme="dark"] .disc-ws .sw-kpi-card.tone-green,
    html[data-bs-theme="dark"] .disc-ws .sw-kpi-card.tone-blue,
    html[data-bs-theme="dark"] .disc-ws .sw-kpi-card.tone-amber,
    html[data-bs-theme="dark"] .disc-ws .sw-kpi-card.tone-purple,
    html[data-bs-theme="dark"] .disc-ws .sw-kpi-card.tone-cyan,
    html[data-bs-theme="dark"] .disc-ws .sw-kpi-card.tone-green {
        background: var(--sw-surface);
        border-color: var(--sw-border);
    }

    .disc-ws .sw-kpi-icon {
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

    .disc-ws .sw-kpi-icon.tone-blue   { background: #dbeafe; color: #1d4ed8; }
    .disc-ws .sw-kpi-icon.tone-amber  { background: #fef3c7; color: #d97706; }
    .disc-ws .sw-kpi-icon.tone-purple { background: #ede9fe; color: #7c3aed; }
    .disc-ws .sw-kpi-icon.tone-cyan   { background: #ccfbf1; color: #0f766e; }
    .disc-ws .sw-kpi-icon.tone-green  { background: #dcfce7; color: #15803d; }

    .disc-ws .sw-kpi-body {
        position: relative;
        z-index: 2;
        min-width: 0;
        flex: 1;
    }

    .disc-ws .sw-kpi-label {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--sw-ink-secondary);
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .disc-ws .sw-kpi-val {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.28rem;
        font-weight: 700;
        color: var(--sw-ink);
        line-height: 1.15;
        margin-bottom: 5px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .disc-ws .sw-kpi-sub {
        font-size: 0.71rem;
        color: var(--sw-muted);
        font-weight: 500;
        line-height: 1.25;
    }

    .disc-ws .sw-kpi-wave {
        position: absolute;
        right: 0;
        bottom: 0;
        width: 110px;
        height: 36px;
        pointer-events: none;
        opacity: 0.85;
        z-index: 1;
    }

    /* ── 3. Surface Card & Filter Panel ── */
    .disc-ws .sw-card {
        background: var(--sw-surface);
        border: 1px solid var(--sw-border);
        border-radius: var(--sw-radius);
        box-shadow: var(--sw-shadow);
        overflow: hidden;
        min-width: 0;
    }

    .disc-ws .sw-card-header {
        padding: 14px 18px;
        border-bottom: 1px solid var(--sw-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .disc-ws .sw-card-header-left {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .disc-ws .sw-section-icon {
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

    .disc-ws .sw-card-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.25;
    }

    .disc-ws .sw-card-sub {
        font-size: 0.76rem;
        color: var(--sw-muted);
        margin: 1px 0 0 0;
    }

    .disc-ws .sw-showing-pill {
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

    .disc-ws .sw-filter-body {
        padding: 13px 18px;
        border-bottom: 1px solid var(--sw-border);
        background: var(--sw-surface);
    }

    .disc-ws .sw-filter-grid {
        display: grid;
        grid-template-columns: minmax(240px, 2fr) minmax(180px, 1fr) minmax(170px, 1fr);
        gap: 12px;
        align-items: end;
    }

    .disc-ws .sw-filter-label {
        display: block;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--sw-ink-secondary);
        margin-bottom: 5px;
        white-space: nowrap;
    }

    .disc-ws .sw-input-wrap {
        position: relative;
    }

    .disc-ws .sw-input-wrap i {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--sw-muted);
        font-size: 0.8rem;
        pointer-events: none;
    }

    .disc-ws .sw-input,
    .disc-ws .sw-select {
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

    .disc-ws .sw-input.has-icon {
        padding-left: 29px;
    }

    .disc-ws .sw-input:focus,
    .disc-ws .sw-select:focus {
        border-color: var(--sw-blue);
        box-shadow: 0 0 0 3px rgba(29, 111, 235, 0.12);
    }

    .disc-ws .sw-btn-clear {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 32px;
        padding: 0 12px;
        border-radius: 8px;
        background: var(--sw-surface);
        border: 1px solid var(--sw-border-strong);
        color: var(--sw-ink-secondary);
        font-size: 0.75rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .disc-ws .sw-btn-clear:hover {
        background: var(--sw-surface-soft);
        color: var(--sw-ink);
    }

    .disc-ws .sw-btn-apply {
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

    .disc-ws .sw-btn-apply:hover {
        background: var(--sw-blue-hover);
    }

    /* ── 4. Table & Table-Only Loading Overlay ── */
    .disc-ws .sw-table-loading-wrap {
        position: relative;
    }

    .disc-ws .sw-table-loading-overlay {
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

    html[data-theme="dark"] .disc-ws .sw-table-loading-overlay,
    html[data-bs-theme="dark"] .disc-ws .sw-table-loading-overlay {
        background: rgba(15, 23, 42, 0.72);
    }

    .disc-ws .sw-table-loading-wrap.is-loading .sw-table-loading-overlay {
        display: flex;
    }

    .disc-ws .sw-table-loading-wrap.is-loading .sw-table-scroll {
        opacity: 0.45;
        pointer-events: none;
        transition: opacity 0.15s ease;
    }

    .disc-ws .sw-table-scroll {
        max-height: 460px;
        overflow-y: auto;
        overflow-x: auto;
        scrollbar-width: thin;
        scrollbar-color: var(--sw-border-strong) transparent;
    }

    .disc-ws .sw-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin: 0;
        font-size: 0.8rem;
    }

    .disc-ws .sw-table thead th {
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

    html[data-theme="dark"] .disc-ws .sw-table thead th,
    html[data-bs-theme="dark"] .disc-ws .sw-table thead th {
        background: var(--sw-surface-soft);
    }

    .disc-ws .sw-table tbody td {
        padding: 12px 12px;
        border-bottom: 1px solid var(--sw-border);
        vertical-align: middle;
        color: var(--sw-ink);
    }

    .disc-ws .sw-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .disc-ws .sw-table tbody tr:hover {
        background: rgba(29, 111, 235, 0.025);
    }

    .disc-ws .sw-table th:first-child,
    .disc-ws .sw-table td:first-child {
        padding-left: 18px;
    }

    .disc-ws .sw-table th:last-child,
    .disc-ws .sw-table td:last-child {
        padding-right: 16px;
    }

    .disc-ws .sw-txn-link {
        font-family: 'IBM Plex Mono', monospace;
        font-weight: 700;
        font-size: 0.79rem;
        color: var(--sw-blue);
        text-decoration: none;
        white-space: nowrap;
    }

    .disc-ws .sw-txn-link:hover {
        text-decoration: underline;
    }

    .disc-ws .sw-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .disc-ws .sw-pill-outpatient { background: #e0edff; color: #1d4ed8; }
    .disc-ws .sw-pill-inpatient  { background: #ccfbf1; color: #0f766e; }
    .disc-ws .sw-pill-paid       { background: #dcfce7; color: #15803d; }
    .disc-ws .sw-pill-pending    { background: #fef3c7; color: #b45309; }
    .disc-ws .sw-pill-void       { background: #f1f5f9; color: #64748b; }

    .disc-ws .sw-action-icon-btn {
        width: 30px;
        height: 30px;
        border-radius: 7px;
        border: 1px solid var(--sw-border-strong);
        background: var(--sw-surface);
        color: var(--sw-ink-secondary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }

    .disc-ws .sw-action-icon-btn:hover {
        background: var(--sw-blue-soft);
        color: var(--sw-blue);
        border-color: var(--sw-blue);
    }

    @media (max-width: 1399.98px) {
        .disc-ws .sw-kpi-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 991.98px) {
        .disc-ws .sw-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .disc-ws .sw-filter-grid > :first-child {
            grid-column: 1 / -1;
        }
    }

    @media (max-width: 767.98px) {
        .disc-ws .sw-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .disc-ws .sw-kpi-grid,
        .disc-ws .sw-filter-grid {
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
        : 'All Dates';
@endphp

<div class="disc-ws">

    {{-- ── 1. Top Header Bar ── --}}
    <div class="sw-top-bar">
        <div class="sw-top-left">
            <div class="sw-top-icon" aria-hidden="true">
                <i class="bi bi-percent"></i>
            </div>
            <div>
                <h1 class="sw-top-title">Discounts &amp; Adjustments</h1>
                <p class="sw-top-sub">Statutory (RA 9994 Senior Citizen, RA 10754 PWD, Solo Parent, Athlete) &amp; institutional discount records</p>
            </div>
        </div>

        <div class="sw-top-actions">
            <div class="sw-period-wrap" id="discPeriodWrap">
                <div class="sw-period-pill">
                    <button type="button"
                            id="discPeriodCalendarBtn"
                            class="sw-period-cal-btn"
                            title="Customize Date or Date Range"
                            aria-label="Customize date range">
                        <i class="bi bi-calendar3 text-primary"></i>
                    </button>
                    <select id="discQuickDateRange" class="sw-period-select" aria-label="Quick date range filter">
                        <option value="">{{ $dateRangeLabel }}</option>
                        <option value="today">Today ({{ now()->format('M j, Y') }})</option>
                        <option value="month">This Month ({{ now()->startOfMonth()->format('M j') }} – {{ now()->format('M j, Y') }})</option>
                        <option value="7d">Last 7 Days</option>
                        <option value="30d">Last 30 Days</option>
                        <option value="all">All Time</option>
                        <option value="custom">Custom Date / Range...</option>
                    </select>
                </div>

                <div class="sw-date-popover" id="discCustomDatePopover" role="dialog" aria-label="Custom date range picker">
                    <div class="sw-date-popover-title">
                        <span><i class="bi bi-calendar-range me-1 text-primary"></i>Custom Date Range</span>
                        <button type="button" class="btn-close" style="font-size: 0.62rem;" id="discCloseDatePopoverBtn" aria-label="Close"></button>
                    </div>
                    <div class="sw-date-popover-grid">
                        <div>
                            <label class="sw-filter-label" for="discPopoverDateFrom">From Date</label>
                            <input type="date" id="discPopoverDateFrom" class="sw-input" value="{{ request('date_from') }}">
                        </div>
                        <div>
                            <label class="sw-filter-label" for="discPopoverDateTo">To Date</label>
                            <input type="date" id="discPopoverDateTo" class="sw-input" value="{{ request('date_to') }}">
                        </div>
                    </div>
                    <div class="sw-date-popover-actions">
                        <button type="button" id="discResetDateRangeBtn" class="sw-btn-clear" style="height: 31px; padding: 0 10px; font-size: 0.74rem;">
                            Clear Date
                        </button>
                        <button type="button" id="discApplyDateRangeBtn" class="sw-btn-apply" style="height: 31px; padding: 0 12px; font-size: 0.74rem;">
                            <i class="bi bi-check2"></i>
                            <span>Apply Date</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 2. Top 5 Pastel Sparkline KPI Scorecards ── --}}
    <div class="sw-kpi-grid">
        {{-- Card 1: Discounted Transactions --}}
        <div class="sw-kpi-card tone-blue">
            <div class="sw-kpi-icon tone-blue"><i class="bi bi-file-earmark-text-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Discounted Transactions</div>
                <div class="sw-kpi-val">{{ number_format((int) ($stats['discounted_count'] ?? 0)) }}</div>
                <div class="sw-kpi-sub">Active Discounted Records</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10 L 110 36 L 0 36 Z" fill="rgba(37, 99, 235, 0.14)"/>
                <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10" stroke="#2563EB" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        {{-- Card 2: Total Discounts Given --}}
        <div class="sw-kpi-card tone-amber">
            <div class="sw-kpi-icon tone-amber"><i class="bi bi-tag-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Total Discounts Given</div>
                <div class="sw-kpi-val">&#8369;{{ number_format((float) ($stats['total_discounts'] ?? 0), 2) }}</div>
                <div class="sw-kpi-sub">Total Price Reductions</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10 L 110 36 L 0 36 Z" fill="rgba(217, 119, 6, 0.15)"/>
                <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10" stroke="#D97706" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        {{-- Card 3: Senior Citizen Discounts --}}
        <div class="sw-kpi-card tone-purple">
            <div class="sw-kpi-icon tone-purple"><i class="bi bi-person-hearts"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label" style="color: #7c3aed;">Senior Citizen Discounts</div>
                <div class="sw-kpi-val">&#8369;{{ number_format((float) ($stats['senior_discounts'] ?? 0), 2) }}</div>
                <div class="sw-kpi-sub">RA 9994 (20% VAT-Exempt)</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12 L 110 36 L 0 36 Z" fill="rgba(124, 58, 237, 0.14)"/>
                <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12" stroke="#7C3AED" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        {{-- Card 4: PWD Discounts --}}
        <div class="sw-kpi-card tone-cyan">
            <div class="sw-kpi-icon tone-cyan"><i class="bi bi-universal-access"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">PWD Discounts</div>
                <div class="sw-kpi-val">&#8369;{{ number_format((float) ($stats['pwd_discounts'] ?? 0), 2) }}</div>
                <div class="sw-kpi-sub">RA 10754 (20% VAT-Exempt)</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 31 Q 28 24, 52 26 T 86 14 T 110 11 L 110 36 L 0 36 Z" fill="rgba(13, 148, 136, 0.15)"/>
                <path d="M0 31 Q 28 24, 52 26 T 86 14 T 110 11" stroke="#0D9488" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        {{-- Card 5: Other Authorized Discounts --}}
        <div class="sw-kpi-card tone-green">
            <div class="sw-kpi-icon tone-green"><i class="bi bi-award-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Other Authorized Discounts</div>
                <div class="sw-kpi-val">&#8369;{{ number_format((float) ($stats['other_discounts'] ?? 0), 2) }}</div>
                <div class="sw-kpi-sub">Solo Parent, Athlete, Employee &amp; Custom</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 30 Q 28 28, 50 20 T 85 15 T 110 8 L 110 36 L 0 36 Z" fill="rgba(22, 163, 74, 0.14)"/>
                <path d="M0 30 Q 28 28, 50 20 T 85 15 T 110 8" stroke="#16A34A" stroke-width="1.6" fill="none"/>
            </svg>
        </div>
    </div>

    {{-- ── 3. Discounted Pharmacy Transactions Ledger Card (with Integrated Search & Filter Bar) ── --}}
    <div class="sw-card">
        <div class="sw-card-header justify-content-end">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="sw-showing-pill" id="discShowingPill">
                    Showing {{ $transactions->firstItem() ?? 0 }}–{{ $transactions->lastItem() ?? 0 }} of {{ $transactions->total() }} records
                </span>
                <a href="{{ route('pharmacy.discounts.index', ['scope' => $scope === 'all' ? 'discounted' : 'all']) }}" class="sw-btn-clear">
                    {{ $scope === 'all' ? 'Show Discounted Only' : 'Show All Transactions (Incl. Undiscounted)' }}
                </a>
            </div>
        </div>

        <div class="sw-filter-body">
            <form method="GET" action="{{ route('pharmacy.discounts.index') }}" id="discountFilterForm">
                @if($scope === 'all')
                    <input type="hidden" name="scope" value="all">
                @endif
                <input type="hidden" id="discDateFrom" name="date_from" value="{{ request('date_from') }}">
                <input type="hidden" id="discDateTo" name="date_to" value="{{ request('date_to') }}">

                <div class="sw-filter-grid">
                    <div>
                        <label class="sw-filter-label" for="discSearchInput">
                            <i class="bi bi-search me-1"></i>Search Discount Records
                        </label>
                        <div class="sw-input-wrap">
                            <i class="bi bi-search"></i>
                            <input type="text"
                                   id="discSearchInput"
                                   name="search"
                                   value="{{ request('search') }}"
                                   class="sw-input has-icon"
                                   placeholder="Transaction No., Patient, MRN, ID Ref..."
                                   autocomplete="off">
                        </div>
                    </div>

                    <div>
                        <label class="sw-filter-label" for="discCategorySelect">Discount Category</label>
                        <select id="discCategorySelect" name="discount_type" class="sw-select">
                            <option value="">All Categories</option>
                            <option value="senior_group" {{ request('discount_type') === 'senior_group' ? 'selected' : '' }}>Senior Citizen (All)</option>
                            <option value="pwd_group" {{ request('discount_type') === 'pwd_group' ? 'selected' : '' }}>PWD (All)</option>
                            <option value="solo_parent" {{ request('discount_type') === 'solo_parent' ? 'selected' : '' }}>Solo Parent (10%)</option>
                            <option value="athlete" {{ request('discount_type') === 'athlete' ? 'selected' : '' }}>National Athlete (20%)</option>
                            <option value="employee" {{ request('discount_type') === 'employee' ? 'selected' : '' }}>Employee / Institutional</option>
                            <option value="promotional" {{ request('discount_type') === 'promotional' ? 'selected' : '' }}>Promotional / Hospital</option>
                            <option value="other_group" {{ request('discount_type') === 'other_group' ? 'selected' : '' }}>Other / Custom</option>
                        </select>
                    </div>

                    <div>
                        <label class="sw-filter-label" for="discPatientTypeSelect">Patient Type</label>
                        <select id="discPatientTypeSelect" name="patient_type" class="sw-select">
                            <option value="">All Patient Types</option>
                            <option value="Outpatient" {{ request('patient_type') === 'Outpatient' ? 'selected' : '' }}>Outpatient</option>
                            <option value="Inpatient" {{ request('patient_type') === 'Inpatient' ? 'selected' : '' }}>Inpatient</option>
                        </select>
                    </div>
                </div>
            </form>
        </div>

        <div id="discountTableContainer" class="sw-table-loading-wrap">
            <div class="sw-table-loading-overlay" aria-live="polite" aria-busy="true">
                <span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>
                <span>Loading records...</span>
            </div>

            <div class="table-responsive sw-table-scroll">
                <table class="sw-table">
                    <thead>
                        <tr>
                            <th>Transaction Number</th>
                            <th>Patient Name</th>
                            <th>Patient Type</th>
                            <th>Discount Type</th>
                            <th>Transaction Date</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $txn)
                            @php
                                $pType = $txn->resolved_patient_type;
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('pharmacy.discounts.show', $txn) }}" class="sw-txn-link">
                                        {{ $txn->transaction_no }}
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-semibold" style="max-width: 170px;">{{ $txn->resolved_patient_name }}</div>
                                    <div class="font-monospace" style="font-size: 0.72rem; color: var(--sw-muted);">{{ $txn->resolved_patient_mrn }}</div>
                                </td>
                                <td>
                                    <span class="sw-pill {{ $pType === 'Inpatient' ? 'sw-pill-inpatient' : 'sw-pill-outpatient' }}">
                                        {{ $pType }}
                                    </span>
                                </td>
                                <td>
                                    <span class="sw-pill sw-pill-pending">
                                        {{ $txn->discount_type_label }}
                                    </span>
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-semibold">{{ $txn->transacted_at?->format('M d, Y') ?? '—' }}</div>
                                    <div style="font-size: 0.72rem; color: var(--sw-muted);">{{ $txn->transacted_at?->format('h:i A') ?? '' }}</div>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('pharmacy.sales.show', $txn) }}" class="sw-action-icon-btn" title="View Full Transaction" aria-label="View Full Transaction">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5" style="color: var(--sw-muted);">
                                    <i class="bi bi-percent fs-3 d-block mb-2 opacity-50"></i>
                                    No discounted pharmacy transactions found matching your filter criteria.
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

</div>
@endsection

@push('scripts')
<script>
(function () {
    const quickRange  = document.getElementById('discQuickDateRange');
    const form        = document.getElementById('discountFilterForm');
    const fromInput   = document.getElementById('discDateFrom');
    const toInput     = document.getElementById('discDateTo');
    const searchIn    = document.getElementById('discSearchInput');
    const catSel      = document.getElementById('discCategorySelect');
    const pTypeSel    = document.getElementById('discPatientTypeSelect');
    const tableWrap   = document.getElementById('discountTableContainer');
    const showingPill = document.getElementById('discShowingPill');
    const periodWrap  = document.getElementById('discPeriodWrap');
    const calBtn      = document.getElementById('discPeriodCalendarBtn');
    const popover     = document.getElementById('discCustomDatePopover');
    const closePopBtn = document.getElementById('discCloseDatePopoverBtn');
    const popFrom     = document.getElementById('discPopoverDateFrom');
    const popTo       = document.getElementById('discPopoverDateTo');
    const applyPopBtn = document.getElementById('discApplyDateRangeBtn');
    const resetPopBtn = document.getElementById('discResetDateRangeBtn');

    if (!form || !tableWrap) return;

    let discAbort = null;
    let discTimer = null;

    function buildUrl() {
        const url = new URL(form.action, window.location.origin);
        const fd  = new FormData(form);
        for (const [k, v] of fd.entries()) {
            const val = String(v).trim();
            if (val !== '') url.searchParams.set(k, val);
        }
        return url.toString();
    }

    async function loadDiscountsTable(customUrl) {
        const targetUrl = customUrl || buildUrl();
        const overlay = document.getElementById('cardio-loader-overlay');
        if (overlay) overlay.style.display = 'none';

        if (discAbort) discAbort.abort();
        discAbort = new AbortController();

        tableWrap.classList.add('is-loading');

        try {
            const res = await fetch(targetUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                signal: discAbort.signal
            });
            if (!res.ok) return;
            const html = await res.text();
            const doc  = new DOMParser().parseFromString(html, 'text/html');

            const next = doc.getElementById('discountTableContainer');
            if (next) {
                tableWrap.innerHTML = next.innerHTML;
            }

            const nextPill = doc.getElementById('discShowingPill');
            if (showingPill && nextPill) {
                showingPill.innerHTML = nextPill.innerHTML;
            }

            window.history.replaceState({}, '', targetUrl);
        } catch (err) {
            if (err.name !== 'AbortError') {
                console.error('Discounts table filter failed:', err);
            }
        } finally {
            tableWrap.classList.remove('is-loading');
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        e.stopImmediatePropagation();
        loadDiscountsTable();
    }, true);

    if (searchIn) {
        searchIn.addEventListener('input', function () {
            clearTimeout(discTimer);
            discTimer = setTimeout(function () { loadDiscountsTable(); }, 300);
        });
    }

    if (catSel) catSel.addEventListener('change', function () { loadDiscountsTable(); });
    if (pTypeSel) pTypeSel.addEventListener('change', function () { loadDiscountsTable(); });

    tableWrap.addEventListener('click', function (e) {
        const link = e.target.closest('a.page-link, .pagination a');
        if (!link || !link.href) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        loadDiscountsTable(link.href);
    }, true);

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

    if (closePopBtn) closePopBtn.addEventListener('click', closeCustomDatePopover);

    if (applyPopBtn && fromInput && toInput) {
        applyPopBtn.addEventListener('click', function () {
            fromInput.value = popFrom ? popFrom.value : '';
            toInput.value   = popTo ? popTo.value : '';
            closeCustomDatePopover();
            loadDiscountsTable();
        });
    }

    if (resetPopBtn && fromInput && toInput) {
        resetPopBtn.addEventListener('click', function () {
            if (popFrom) popFrom.value = '';
            if (popTo) popTo.value = '';
            fromInput.value = '';
            toInput.value   = '';
            closeCustomDatePopover();
            loadDiscountsTable();
        });
    }

    document.addEventListener('click', function (e) {
        if (popover && popover.classList.contains('is-open') && periodWrap && !periodWrap.contains(e.target)) {
            closeCustomDatePopover();
        }
    });

    if (quickRange && fromInput && toInput) {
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
            loadDiscountsTable();
        });
    }
})();
</script>
@endpush
