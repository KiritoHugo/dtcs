@extends('layouts.app')
@section('title', 'Dispensing History — Pharmacy')
@section('page-title', 'Medication Dispensing History')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item active">Dispensing History</li>
@endsection

@push('styles')
<style>
    /* ══════════════════════════════════════════════════════════════════
       DTCS HIMS — MEDICATION DISPENSING HISTORY UI (Sales Workspace Style)
    ══════════════════════════════════════════════════════════════════ */
    .disp-ws {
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

    html[data-theme="dark"] .disp-ws,
    html[data-bs-theme="dark"] .disp-ws {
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
    .disp-ws .sw-top-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .disp-ws .sw-top-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .disp-ws .sw-top-icon {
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

    .disp-ws .sw-top-title {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.2;
    }

    .disp-ws .sw-top-sub {
        font-size: 0.8125rem;
        color: var(--sw-muted);
        margin: 2px 0 0 0;
    }

    .disp-ws .sw-top-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }

    .disp-ws .sw-period-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
    }

    .disp-ws .sw-period-pill {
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

    .disp-ws .sw-period-cal-btn {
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

    .disp-ws .sw-period-cal-btn:hover {
        background: var(--sw-blue-soft);
    }

    .disp-ws .sw-period-select {
        border: 0;
        background: transparent;
        color: var(--sw-ink);
        font-size: 0.8125rem;
        font-weight: 600;
        outline: none;
        cursor: pointer;
        padding-right: 4px;
    }

    .disp-ws .sw-date-popover {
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

    .disp-ws .sw-date-popover.is-open {
        display: block;
    }

    .disp-ws .sw-date-popover-title {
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

    .disp-ws .sw-date-popover-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        margin-bottom: 10px;
    }

    .disp-ws .sw-date-popover-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-top: 8px;
        border-top: 1px solid var(--sw-border);
    }

    /* ── 2. Top 4 Pastel Sparkline KPI Cards ── */
    .disp-ws .sw-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }

    .disp-ws .sw-kpi-card {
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

    .disp-ws .sw-kpi-card.tone-blue {
        background: linear-gradient(145deg, #f3f8ff 0%, #e5f0ff 100%);
        border-color: #d4e6ff;
    }
    .disp-ws .sw-kpi-card.tone-green {
        background: linear-gradient(145deg, #f2fcf6 0%, #e2f8ec 100%);
        border-color: #c8f0da;
    }
    .disp-ws .sw-kpi-card.tone-amber {
        background: linear-gradient(145deg, #fffaf2 0%, #ffefda 100%);
        border-color: #fde2ba;
    }
    .disp-ws .sw-kpi-card.tone-cyan {
        background: linear-gradient(145deg, #f1fbfb 0%, #dff5f5 100%);
        border-color: #c5ecec;
    }

    html[data-theme="dark"] .disp-ws .sw-kpi-card.tone-blue,
    html[data-theme="dark"] .disp-ws .sw-kpi-card.tone-green,
    html[data-theme="dark"] .disp-ws .sw-kpi-card.tone-amber,
    html[data-theme="dark"] .disp-ws .sw-kpi-card.tone-cyan,
    html[data-bs-theme="dark"] .disp-ws .sw-kpi-card.tone-blue,
    html[data-bs-theme="dark"] .disp-ws .sw-kpi-card.tone-green,
    html[data-bs-theme="dark"] .disp-ws .sw-kpi-card.tone-amber,
    html[data-bs-theme="dark"] .disp-ws .sw-kpi-card.tone-cyan {
        background: var(--sw-surface);
        border-color: var(--sw-border);
    }

    .disp-ws .sw-kpi-icon {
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

    .disp-ws .sw-kpi-icon.tone-blue  { background: #dbeafe; color: #1d4ed8; }
    .disp-ws .sw-kpi-icon.tone-green { background: #dcfce7; color: #15803d; }
    .disp-ws .sw-kpi-icon.tone-amber { background: #fef3c7; color: #d97706; }
    .disp-ws .sw-kpi-icon.tone-cyan  { background: #ccfbf1; color: #0f766e; }

    .disp-ws .sw-kpi-body {
        position: relative;
        z-index: 2;
        min-width: 0;
        flex: 1;
    }

    .disp-ws .sw-kpi-label {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--sw-ink-secondary);
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .disp-ws .sw-kpi-val {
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

    .disp-ws .sw-kpi-sub {
        font-size: 0.71rem;
        color: var(--sw-muted);
        font-weight: 500;
        line-height: 1.25;
    }

    .disp-ws .sw-kpi-wave {
        position: absolute;
        right: 0;
        bottom: 0;
        width: 110px;
        height: 36px;
        pointer-events: none;
        opacity: 0.85;
        z-index: 1;
    }

    /* ── 3. Surface Card & Filter Bar ── */
    .disp-ws .sw-card {
        background: var(--sw-surface);
        border: 1px solid var(--sw-border);
        border-radius: var(--sw-radius);
        box-shadow: var(--sw-shadow);
        overflow: hidden;
        min-width: 0;
    }

    .disp-ws .sw-card-header {
        padding: 14px 18px;
        border-bottom: 1px solid var(--sw-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .disp-ws .sw-card-header-left {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .disp-ws .sw-section-icon {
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

    .disp-ws .sw-card-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.25;
    }

    .disp-ws .sw-card-sub {
        font-size: 0.76rem;
        color: var(--sw-muted);
        margin: 1px 0 0 0;
    }

    .disp-ws .sw-showing-pill {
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

    .disp-ws .sw-filter-body {
        padding: 13px 18px;
        border-bottom: 1px solid var(--sw-border);
        background: var(--sw-surface);
    }

    .disp-ws .sw-filter-label {
        display: block;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--sw-ink-secondary);
        margin-bottom: 5px;
        white-space: nowrap;
    }

    .disp-ws .sw-input-wrap {
        position: relative;
    }

    .disp-ws .sw-input-wrap i {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--sw-muted);
        font-size: 0.8rem;
        pointer-events: none;
    }

    .disp-ws .sw-input {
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

    .disp-ws .sw-input.has-icon {
        padding-left: 29px;
    }

    .disp-ws .sw-input:focus {
        border-color: var(--sw-blue);
        box-shadow: 0 0 0 3px rgba(29, 111, 235, 0.12);
    }

    .disp-ws .sw-btn-clear {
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
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .disp-ws .sw-btn-clear:hover {
        background: var(--sw-surface-soft);
        color: var(--sw-ink);
    }

    .disp-ws .sw-btn-apply {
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

    .disp-ws .sw-btn-apply:hover {
        background: var(--sw-blue-hover);
    }

    /* ── 4. Table & Loading Overlay ── */
    .disp-ws .sw-table-loading-wrap {
        position: relative;
    }

    .disp-ws .sw-table-loading-overlay {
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

    html[data-theme="dark"] .disp-ws .sw-table-loading-overlay,
    html[data-bs-theme="dark"] .disp-ws .sw-table-loading-overlay {
        background: rgba(15, 23, 42, 0.72);
    }

    .disp-ws .sw-table-loading-wrap.is-loading .sw-table-loading-overlay {
        display: flex;
    }

    .disp-ws .sw-table-loading-wrap.is-loading .sw-table-scroll {
        opacity: 0.45;
        pointer-events: none;
        transition: opacity 0.15s ease;
    }

    .disp-ws .sw-table-scroll {
        max-height: 460px;
        overflow-y: auto;
        overflow-x: auto;
        scrollbar-width: thin;
        scrollbar-color: var(--sw-border-strong) transparent;
    }

    .disp-ws .sw-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin: 0;
        font-size: 0.8rem;
    }

    .disp-ws .sw-table thead th {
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

    html[data-theme="dark"] .disp-ws .sw-table thead th,
    html[data-bs-theme="dark"] .disp-ws .sw-table thead th {
        background: var(--sw-surface-soft);
    }

    .disp-ws .sw-table tbody td {
        padding: 12px 12px;
        border-bottom: 1px solid var(--sw-border);
        vertical-align: middle;
        color: var(--sw-ink);
    }

    .disp-ws .sw-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .disp-ws .sw-table tbody tr:hover {
        background: rgba(29, 111, 235, 0.025);
    }

    .disp-ws .sw-table th:first-child,
    .disp-ws .sw-table td:first-child {
        padding-left: 18px;
    }

    .disp-ws .sw-table th:last-child,
    .disp-ws .sw-table td:last-child {
        padding-right: 16px;
    }

    .disp-ws .sw-txn-link {
        font-family: 'IBM Plex Mono', monospace;
        font-weight: 700;
        font-size: 0.79rem;
        color: var(--sw-blue);
        text-decoration: none;
        white-space: nowrap;
    }

    .disp-ws .sw-txn-link:hover {
        text-decoration: underline;
    }

    .disp-ws .sw-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        white-space: nowrap;
        text-decoration: none;
    }

    .disp-ws .sw-pill-blue  { background: #e0edff; color: #1d4ed8; }
    .disp-ws .sw-pill-green { background: #dcfce7; color: #15803d; }
    .disp-ws .sw-pill-slate { background: #f1f5f9; color: #334155; border: 1px solid var(--sw-border); }

    html[data-theme="dark"] .disp-ws .sw-pill-slate,
    html[data-bs-theme="dark"] .disp-ws .sw-pill-slate {
        background: var(--sw-surface-soft);
        color: var(--sw-ink-secondary);
    }

    .disp-ws .sw-kebab-btn {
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

    .disp-ws .sw-kebab-btn:hover {
        background: var(--sw-surface-soft);
        color: var(--sw-ink);
    }

    @media (max-width: 991.98px) {
        .disp-ws .sw-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .disp-ws .sw-kpi-grid {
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
        : 'All Dates';
@endphp

<div class="disp-ws">

    {{-- ── 1. Top Header Bar ── --}}
    <div class="sw-top-bar">
        <div class="sw-top-left">
            <div class="sw-top-icon" aria-hidden="true">
                <i class="bi bi-capsule"></i>
            </div>
            <div>
                <h1 class="sw-top-title">Medication Dispensing History</h1>
                <p class="sw-top-sub">Track and manage pharmaceutical dispensing records across all verified prescriptions</p>
            </div>
        </div>

        <div class="sw-top-actions">
            <div class="sw-period-wrap" id="dispPeriodWrap">
                <div class="sw-period-pill">
                    <button type="button"
                            id="dispPeriodCalendarBtn"
                            class="sw-period-cal-btn"
                            title="Customize Date or Date Range"
                            aria-label="Customize date range">
                        <i class="bi bi-calendar3 text-primary"></i>
                    </button>
                    <select id="dispQuickDateRange" class="sw-period-select" aria-label="Quick date range filter">
                        <option value="">{{ $dateRangeLabel }}</option>
                        <option value="today">Today ({{ now()->format('M j, Y') }})</option>
                        <option value="month">This Month ({{ now()->startOfMonth()->format('M j') }} – {{ now()->format('M j, Y') }})</option>
                        <option value="7d">Last 7 Days</option>
                        <option value="30d">Last 30 Days</option>
                        <option value="all">All Time</option>
                        <option value="custom">Custom Date / Range...</option>
                    </select>
                </div>

                <div class="sw-date-popover" id="dispCustomDatePopover" role="dialog" aria-label="Custom date range picker">
                    <div class="sw-date-popover-title">
                        <span><i class="bi bi-calendar-range me-1 text-primary"></i>Custom Date Range</span>
                        <button type="button" class="btn-close" style="font-size: 0.62rem;" id="dispCloseDatePopoverBtn" aria-label="Close"></button>
                    </div>
                    <div class="sw-date-popover-grid">
                        <div>
                            <label class="sw-filter-label" for="dispPopoverDateFrom">From Date</label>
                            <input type="date" id="dispPopoverDateFrom" class="sw-input" value="{{ request('date_from') }}">
                        </div>
                        <div>
                            <label class="sw-filter-label" for="dispPopoverDateTo">To Date</label>
                            <input type="date" id="dispPopoverDateTo" class="sw-input" value="{{ request('date_to') }}">
                        </div>
                    </div>
                    <div class="sw-date-popover-actions">
                        <button type="button" id="dispResetDateRangeBtn" class="sw-btn-clear" style="height: 31px; padding: 0 10px; font-size: 0.74rem;">
                            Clear Date
                        </button>
                        <button type="button" id="dispApplyDateRangeBtn" class="sw-btn-apply" style="height: 31px; padding: 0 12px; font-size: 0.74rem;">
                            <i class="bi bi-check2"></i>
                            <span>Apply Date</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 2. Top 4 Pastel Sparkline KPI Scorecards ── --}}
    <div class="sw-kpi-grid">
        {{-- Card 1: Dispensed Today --}}
        <div class="sw-kpi-card tone-blue">
            <div class="sw-kpi-icon tone-blue"><i class="bi bi-capsule"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Dispensed Today</div>
                <div class="sw-kpi-val">{{ number_format($stats['dispensed_today']) }}</div>
                <div class="sw-kpi-sub">Completed today</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10 L 110 36 L 0 36 Z" fill="rgba(37, 99, 235, 0.14)"/>
                <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10" stroke="#2563EB" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        {{-- Card 2: Dispensed This Month --}}
        <div class="sw-kpi-card tone-green">
            <div class="sw-kpi-icon tone-green"><i class="bi bi-calendar-check-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Dispensed This Month</div>
                <div class="sw-kpi-val">{{ number_format($stats['dispensed_month']) }}</div>
                <div class="sw-kpi-sub">Current month volume</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 30 Q 28 28, 50 20 T 85 15 T 110 8 L 110 36 L 0 36 Z" fill="rgba(22, 163, 74, 0.14)"/>
                <path d="M0 30 Q 28 28, 50 20 T 85 15 T 110 8" stroke="#16A34A" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        {{-- Card 3: Ready to Dispense --}}
        <div class="sw-kpi-card tone-amber">
            <div class="sw-kpi-icon tone-amber"><i class="bi bi-hourglass-split"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Ready to Dispense</div>
                <div class="sw-kpi-val">{{ number_format($stats['ready_to_dispense']) }}</div>
                <div class="sw-kpi-sub">Pending prescriptions</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10 L 110 36 L 0 36 Z" fill="rgba(217, 119, 6, 0.15)"/>
                <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10" stroke="#D97706" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        {{-- Card 4: Total Records --}}
        <div class="sw-kpi-card tone-cyan">
            <div class="sw-kpi-icon tone-cyan"><i class="bi bi-receipt-cutoff"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Total Records</div>
                <div class="sw-kpi-val">{{ number_format($stats['total_dispensings']) }}</div>
                <div class="sw-kpi-sub">All-time dispensing log</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M0 31 Q 28 24, 52 26 T 86 14 T 110 11 L 110 36 L 0 36 Z" fill="rgba(13, 148, 136, 0.15)"/>
                <path d="M0 31 Q 28 24, 52 26 T 86 14 T 110 11" stroke="#0D9488" stroke-width="1.6" fill="none"/>
            </svg>
        </div>
    </div>

    {{-- ── 3. Dispensing History Table Card (with Integrated Search Bar) ── --}}
    <div class="sw-card">
        <div class="sw-card-header">
            <div class="sw-card-header-left">
                <div class="sw-section-icon" aria-hidden="true">
                    <i class="bi bi-clipboard2-check-fill"></i>
                </div>
                <div>
                    <h2 class="sw-card-title">Dispensing History Records</h2>
                    <p class="sw-card-sub">Consolidated ledger of dispensed prescriptions, batch lots, and verifying pharmacists</p>
                </div>
            </div>
            <span class="sw-showing-pill" id="dispShowingPill">
                Showing {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} of {{ $records->total() }} records
            </span>
        </div>

        <div class="sw-filter-body">
            <form method="GET" action="{{ route('pharmacy.dispensing.index') }}" id="dispFilterForm">
                <input type="hidden" id="dispDateFrom" name="date_from" value="{{ request('date_from') }}">
                <input type="hidden" id="dispDateTo" name="date_to" value="{{ request('date_to') }}">

                <div>
                    <label class="sw-filter-label" for="dispSearchInput">
                        <i class="bi bi-search me-1"></i>Search Dispensing Records
                    </label>
                    <div class="sw-input-wrap">
                        <i class="bi bi-search"></i>
                        <input type="text"
                               id="dispSearchInput"
                               name="search"
                               value="{{ request('search') }}"
                               class="sw-input has-icon"
                               placeholder="Dispensing ID (#DSP-...), Rx #, Patient Name, MRN, Medication, or Lot #..."
                               autocomplete="off">
                    </div>
                </div>
            </form>
        </div>

        <div id="dispTableContainer" class="sw-table-loading-wrap">
            <div class="sw-table-loading-overlay" aria-live="polite" aria-busy="true">
                <span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>
                <span>Loading records...</span>
            </div>

            <div class="table-responsive sw-table-scroll">
                <table class="sw-table">
                    <thead>
                        <tr>
                            <th>Dispensing ID</th>
                            <th>Dispensed Date</th>
                            <th>Patient</th>
                            <th>Prescription No</th>
                            <th>Medication &amp; Qty</th>
                            <th>Lot / Batch #</th>
                            <th>Pharmacist</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $record)
                            @php
                                $item = $record->prescriptionItem;
                                $rx   = $item?->prescription;
                                $pt   = $rx?->patient;
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('pharmacy.dispensing.show', $record) }}" class="sw-txn-link">
                                        #DSP-{{ str_pad($record->id, 5, '0', STR_PAD_LEFT) }}
                                    </a>
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-semibold">{{ $record->dispensed_at?->format('M d, Y') ?? '—' }}</div>
                                    <div style="font-size: 0.72rem; color: var(--sw-muted);">{{ $record->dispensed_at?->format('h:i A') ?? '' }}</div>
                                </td>
                                <td>
                                    @if($pt)
                                        <div class="fw-semibold">{{ $pt->full_name }}</div>
                                        <div class="font-monospace" style="font-size: 0.72rem; color: var(--sw-muted);">{{ $pt->patient_no }}</div>
                                    @else
                                        <span style="color: var(--sw-muted);">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($rx)
                                        <a href="{{ route('pharmacy.prescriptions.show', $rx) }}" class="sw-pill sw-pill-blue">
                                            <i class="bi bi-prescription"></i>
                                            <span>{{ $rx->prescription_no }}</span>
                                        </a>
                                    @else
                                        <span style="color: var(--sw-muted);">—</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $item->medication_name ?? '—' }}</div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap mt-1" style="font-size: 0.73rem; color: var(--sw-muted);">
                                        @if(!empty($item?->dosage) || !empty($item?->frequency))
                                            <span>{{ trim(($item->dosage ?? '') . ($item?->frequency ? ' (' . $item->frequency . ')' : '')) }}</span>
                                        @endif
                                        <span class="sw-pill sw-pill-green">{{ $record->quantity_dispensed }} unit(s)</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="sw-pill sw-pill-slate font-monospace">
                                        <i class="bi bi-qr-code"></i>
                                        <span>{{ $record->lot_number }}</span>
                                    </span>
                                </td>
                                <td class="fw-semibold" style="color: var(--sw-ink-secondary); white-space: nowrap;">
                                    {{ $record->pharmacist?->name ?? 'Pharmacist' }}
                                </td>
                                <td class="text-center">
                                    <div class="dropdown">
                                        <button class="sw-kebab-btn" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Dispensing record actions">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
                                            <li>
                                                <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('pharmacy.dispensing.show', $record) }}">
                                                    <i class="bi bi-receipt text-primary"></i>View Dispensing Receipt
                                                </a>
                                            </li>
                                            @if($rx)
                                                <li>
                                                    <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('pharmacy.prescriptions.show', $rx) }}">
                                                        <i class="bi bi-prescription text-success"></i>View Prescription
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5" style="color: var(--sw-muted);">
                                    <i class="bi bi-capsule fs-3 d-block mb-2 opacity-50"></i>
                                    No dispensing records found matching your criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($records->hasPages())
                <div class="p-3 border-top sw-card-footer" style="border-color: var(--sw-border) !important;">
                    {{ $records->links() }}
                </div>
            @endif
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
(function () {
    const quickRange  = document.getElementById('dispQuickDateRange');
    const form        = document.getElementById('dispFilterForm');
    const fromInput   = document.getElementById('dispDateFrom');
    const toInput     = document.getElementById('dispDateTo');
    const searchInput = document.getElementById('dispSearchInput');
    const tableWrap   = document.getElementById('dispTableContainer');
    const showingPill = document.getElementById('dispShowingPill');
    const periodWrap  = document.getElementById('dispPeriodWrap');
    const calBtn      = document.getElementById('dispPeriodCalendarBtn');
    const popover     = document.getElementById('dispCustomDatePopover');
    const closePopBtn = document.getElementById('dispCloseDatePopoverBtn');
    const popFrom     = document.getElementById('dispPopoverDateFrom');
    const popTo       = document.getElementById('dispPopoverDateTo');
    const applyPopBtn = document.getElementById('dispApplyDateRangeBtn');
    const resetPopBtn = document.getElementById('dispResetDateRangeBtn');

    let dispFetchAbort = null;

    function buildDispFilterUrl() {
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

    async function loadDispTableOnly(customUrl) {
        if (!form || !tableWrap) return;

        const targetUrl = customUrl || buildDispFilterUrl();
        const pageOverlay = document.getElementById('cardio-loader-overlay');
        if (pageOverlay) pageOverlay.style.display = 'none';

        if (dispFetchAbort) dispFetchAbort.abort();
        dispFetchAbort = new AbortController();

        tableWrap.classList.add('is-loading');

        try {
            const res = await fetch(targetUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                },
                signal: dispFetchAbort.signal
            });
            if (!res.ok) return;

            const html = await res.text();
            const doc  = new DOMParser().parseFromString(html, 'text/html');

            const nextTableWrap = doc.getElementById('dispTableContainer');
            if (nextTableWrap) {
                tableWrap.innerHTML = nextTableWrap.innerHTML;
            }

            const nextPill = doc.getElementById('dispShowingPill');
            if (showingPill && nextPill) {
                showingPill.innerHTML = nextPill.innerHTML;
            }

            window.history.replaceState({}, '', targetUrl);
        } catch (err) {
            if (err.name !== 'AbortError') {
                console.error('Dispensing history filter failed:', err);
            }
        } finally {
            tableWrap.classList.remove('is-loading');
        }
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            loadDispTableOnly();
        }, true);
    }

    if (searchInput && form) {
        let searchTimer = null;
        searchInput.addEventListener('input', function () {
            if (searchTimer) clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                loadDispTableOnly();
            }, 300);
        });
    }

    if (tableWrap) {
        tableWrap.addEventListener('click', function (e) {
            const link = e.target.closest('a.page-link, .pagination a');
            if (!link || !link.href) return;
            e.preventDefault();
            e.stopImmediatePropagation();
            loadDispTableOnly(link.href);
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
            loadDispTableOnly();
        });
    }

    if (resetPopBtn && form && fromInput && toInput) {
        resetPopBtn.addEventListener('click', function () {
            if (popFrom) popFrom.value = '';
            if (popTo) popTo.value = '';
            fromInput.value = '';
            toInput.value   = '';
            closeCustomDatePopover();
            loadDispTableOnly();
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
            loadDispTableOnly();
        });
    }
})();
</script>
@endpush
