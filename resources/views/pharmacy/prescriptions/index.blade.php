@extends('layouts.app')
@section('title', 'Prescription Management')
@section('page-title', 'Prescription Management')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item active">Prescription Management</li>
@endsection

@push('styles')
<style>
    /* ══════════════════════════════════════════════════════════════════
       DTCS HIMS — PHARMACY PRESCRIPTION MANAGEMENT DESIGN SYSTEM
       Consistent with DTCS Pharmacy POS Visual Identity
    ══════════════════════════════════════════════════════════════════ */
    .dtcs-rx-workspace {
        --rx-primary: #087c73;
        --rx-primary-hover: #06655e;
        --rx-primary-light: #f0fdfa;
        --rx-primary-border: #99f6e4;

        --rx-surface: #ffffff;
        --rx-surface-soft: #f8fafc;
        --rx-surface-hover: #f1f5f9;
        --rx-border: #e2e8f0;
        --rx-border-strong: #cbd5e1;

        --rx-ink: #0f172a;
        --rx-ink-secondary: #334155;
        --rx-muted: #64748b;

        --rx-success: #15803d;
        --rx-success-bg: #f0fdf4;
        --rx-success-border: #bbf7d0;

        --rx-info: #0369a1;
        --rx-info-bg: #f0f9ff;
        --rx-info-border: #bae6fd;

        --rx-warning: #b45309;
        --rx-warning-bg: #fffbeb;
        --rx-warning-border: #fde68a;

        --rx-orange: #c2410c;
        --rx-orange-bg: #fff7ed;
        --rx-orange-border: #fdba74;

        --rx-danger: #b91c1c;
        --rx-danger-bg: #fef2f2;
        --rx-danger-border: #fecaca;

        --rx-radius: 8px;
        --rx-radius-sm: 6px;
        --rx-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);

        color: var(--rx-ink);
        max-width: 100%;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    html[data-theme="dark"] .dtcs-rx-workspace,
    html[data-bs-theme="dark"] .dtcs-rx-workspace {
        --rx-primary: #14b8a6;
        --rx-primary-hover: #0d9488;
        --rx-primary-light: rgba(20, 184, 166, 0.14);
        --rx-primary-border: rgba(20, 184, 166, 0.35);

        --rx-surface: #111827;
        --rx-surface-soft: #1e293b;
        --rx-surface-hover: #1e293b;
        --rx-border: #334155;
        --rx-border-strong: #475569;

        --rx-ink: #f8fafc;
        --rx-ink-secondary: #cbd5e1;
        --rx-muted: #94a3b8;

        --rx-success: #4ade80;
        --rx-success-bg: rgba(21, 128, 61, 0.2);
        --rx-success-border: rgba(74, 222, 128, 0.32);

        --rx-info: #38bdf8;
        --rx-info-bg: rgba(3, 105, 161, 0.2);
        --rx-info-border: rgba(56, 189, 248, 0.32);

        --rx-warning: #fbbf24;
        --rx-warning-bg: rgba(180, 83, 9, 0.2);
        --rx-warning-border: rgba(251, 191, 36, 0.32);

        --rx-orange: #fb923c;
        --rx-orange-bg: rgba(194, 65, 12, 0.2);
        --rx-orange-border: rgba(251, 146, 60, 0.35);

        --rx-danger: #f87171;
        --rx-danger-bg: rgba(185, 28, 28, 0.2);
        --rx-danger-border: rgba(248, 113, 113, 0.32);
    }

    /* ── Header Bar ── */
    .rx-header-card {
        background: var(--rx-surface);
        border: 1px solid var(--rx-border);
        border-radius: var(--rx-radius);
        box-shadow: var(--rx-shadow);
        padding: 14px 18px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .rx-header-identity {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .rx-header-icon {
        width: 38px;
        height: 38px;
        border-radius: var(--rx-radius-sm);
        background: var(--rx-primary-light);
        border: 1px solid var(--rx-primary-border);
        color: var(--rx-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    .rx-header-title {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--rx-ink);
        margin: 0 0 2px 0;
        line-height: 1.25;
        letter-spacing: -0.01em;
    }

    .rx-header-subtitle {
        font-size: 0.8125rem;
        color: var(--rx-muted);
        margin: 0;
        line-height: 1.35;
    }

    .rx-header-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        margin-left: auto;
    }

    /* ── Buttons ── */
    .rx-btn-primary {
        background-color: var(--rx-primary);
        border: 1px solid var(--rx-primary);
        color: #ffffff !important;
        font-size: 0.8125rem;
        font-weight: 600;
        height: 36px;
        padding: 0 14px;
        border-radius: var(--rx-radius-sm);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .rx-btn-primary:hover,
    .rx-btn-primary:focus {
        background-color: var(--rx-primary-hover);
        border-color: var(--rx-primary-hover);
        color: #ffffff !important;
    }

    .rx-btn-outline {
        background-color: var(--rx-surface);
        border: 1px solid var(--rx-border-strong);
        color: var(--rx-ink-secondary) !important;
        font-size: 0.8125rem;
        font-weight: 600;
        height: 36px;
        padding: 0 13px;
        border-radius: var(--rx-radius-sm);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .rx-btn-outline:hover,
    .rx-btn-outline:focus {
        background-color: var(--rx-primary-light);
        border-color: var(--rx-primary);
        color: var(--rx-primary) !important;
    }

    .rx-btn-ghost {
        background-color: transparent;
        border: 1px solid var(--rx-border);
        color: var(--rx-muted) !important;
        font-size: 0.8125rem;
        font-weight: 500;
        height: 36px;
        padding: 0 12px;
        border-radius: var(--rx-radius-sm);
        display: inline-flex;
        align-items: center;
        gap: 5px;
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .rx-btn-ghost:hover {
        background-color: var(--rx-surface-hover);
        border-color: var(--rx-border-strong);
        color: var(--rx-ink) !important;
    }

    /* ── Status Navigation Tabs (Horizontal Scrollable) ── */
    .rx-tabs-scroller {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 6px;
        overflow-x: auto;
        overflow-y: hidden;
        padding-bottom: 4px;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: var(--rx-border-strong) transparent;
    }

    .rx-tabs-scroller::-webkit-scrollbar {
        height: 4px;
    }

    .rx-tabs-scroller::-webkit-scrollbar-track {
        background: transparent;
    }

    .rx-tabs-scroller::-webkit-scrollbar-thumb {
        background: var(--rx-border-strong);
        border-radius: 4px;
    }

    .rx-tab {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 36px;
        padding: 0 12px;
        border-radius: var(--rx-radius-sm);
        border: 1px solid var(--rx-border);
        background: var(--rx-surface);
        color: var(--rx-ink-secondary);
        font-size: 0.8125rem;
        font-weight: 500;
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
        transition: all 0.15s ease;
    }

    .rx-tab i {
        font-size: 0.875rem;
        opacity: 0.85;
    }

    .rx-tab:hover {
        border-color: var(--rx-primary);
        color: var(--rx-primary);
        background: var(--rx-primary-light);
    }

    .rx-tab.is-active {
        background: var(--rx-primary);
        border-color: var(--rx-primary);
        color: #ffffff;
        font-weight: 600;
        box-shadow: 0 1px 2px rgba(8, 124, 115, 0.25);
    }

    .rx-tab.is-active i {
        opacity: 1;
    }

    .rx-tab-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        background: var(--rx-surface-hover);
        color: var(--rx-ink-secondary);
    }

    .rx-tab.is-active .rx-tab-count {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }

    /* ── Main Data Card & Filter Toolbar ── */
    .rx-card {
        background: var(--rx-surface);
        border: 1px solid var(--rx-border);
        border-radius: var(--rx-radius);
        box-shadow: var(--rx-shadow);
        overflow: hidden;
    }

    .rx-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--rx-border);
        background: var(--rx-surface);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .rx-filter-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        flex: 1 1 auto;
        min-width: 0;
    }

    .rx-search-box {
        position: relative;
        flex: 1 1 280px;
        max-width: 380px;
        min-width: 210px;
    }

    .rx-search-box .rx-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--rx-muted);
        font-size: 0.875rem;
        pointer-events: none;
    }

    .rx-input,
    .rx-select {
        height: 36px;
        border: 1px solid var(--rx-border-strong);
        border-radius: var(--rx-radius-sm);
        background-color: var(--rx-surface);
        color: var(--rx-ink);
        font-size: 0.8125rem;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .rx-input {
        width: 100%;
        padding: 0 12px 0 33px;
    }

    .rx-select {
        padding: 0 30px 0 11px;
        min-width: 165px;
        flex: 0 1 180px;
    }

    .rx-input::placeholder {
        color: var(--rx-muted);
    }

    .rx-input:focus,
    .rx-select:focus {
        outline: none;
        border-color: var(--rx-primary);
        box-shadow: 0 0 0 3px rgba(8, 124, 115, 0.14);
        background-color: var(--rx-surface);
        color: var(--rx-ink);
    }

    .rx-results-meta {
        font-size: 0.78rem;
        color: var(--rx-muted);
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    /* ── Prescription Table ── */
    .rx-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .rx-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        font-size: 0.835rem;
    }

    .rx-table thead th {
        background: var(--rx-surface-soft);
        color: var(--rx-muted);
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.045em;
        padding: 10px 14px;
        border-bottom: 1px solid var(--rx-border);
        white-space: nowrap;
        vertical-align: middle;
    }

    .rx-table tbody td {
        padding: 11px 14px;
        border-bottom: 1px solid var(--rx-border);
        color: var(--rx-ink);
        vertical-align: middle;
    }

    .rx-table tbody tr:last-child td {
        border-bottom: none;
    }

    .rx-table tbody tr:hover td {
        background: var(--rx-surface-hover);
    }

    /* Column-specific typography & components */
    .rx-no-link {
        font-family: 'IBM Plex Mono', monospace;
        font-size: 0.83rem;
        font-weight: 600;
        color: var(--rx-primary);
        text-decoration: none;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .rx-no-link:hover {
        color: var(--rx-primary-hover);
        text-decoration: underline;
    }

    .rx-patient-name {
        font-weight: 600;
        color: var(--rx-ink);
        font-size: 0.86rem;
        line-height: 1.3;
    }

    .rx-patient-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        margin-top: 3px;
    }

    .rx-patient-id {
        font-family: 'IBM Plex Mono', monospace;
        font-size: 0.74rem;
        color: var(--rx-muted);
    }

    .rx-adm-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.7rem;
        font-weight: 600;
        padding: 2px 7px;
        border-radius: 4px;
        line-height: 1.3;
        white-space: nowrap;
    }

    .rx-adm-badge.is-inpatient {
        background: var(--rx-primary-light);
        color: var(--rx-primary);
        border: 1px solid var(--rx-primary-border);
    }

    .rx-adm-badge.is-outpatient {
        background: var(--rx-surface-soft);
        color: var(--rx-ink-secondary);
        border: 1px solid var(--rx-border-strong);
    }

    .rx-adm-badge.is-discharged {
        background: var(--rx-surface-hover);
        color: var(--rx-muted);
        border: 1px solid var(--rx-border);
    }

    .rx-doctor-name {
        font-weight: 600;
        color: var(--rx-ink);
        font-size: 0.825rem;
        line-height: 1.3;
    }

    .rx-doctor-sub {
        font-size: 0.74rem;
        color: var(--rx-muted);
        margin-top: 2px;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .rx-diagnosis-col {
        max-width: 300px;
        min-width: 210px;
    }

    .rx-diagnosis-text {
        font-weight: 600;
        color: var(--rx-ink);
        font-size: 0.83rem;
        line-height: 1.3;
        display: -webkit-box;
        -webkit-line-clamp: 1;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .rx-med-list {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px;
        margin-top: 4px;
    }

    .rx-med-chip {
        display: inline-block;
        max-width: 175px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 0.73rem;
        color: var(--rx-ink-secondary);
        background: var(--rx-surface-soft);
        border: 1px solid var(--rx-border);
        border-radius: 4px;
        padding: 1px 6px;
        line-height: 1.35;
    }

    .rx-med-more {
        font-size: 0.71rem;
        font-weight: 600;
        color: var(--rx-primary);
        background: var(--rx-primary-light);
        border: 1px solid var(--rx-primary-border);
        border-radius: 4px;
        padding: 1px 6px;
        white-space: nowrap;
        cursor: default;
    }

    .rx-items-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        height: 24px;
        padding: 0 8px;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        background: var(--rx-surface-soft);
        color: var(--rx-ink-secondary);
        border: 1px solid var(--rx-border-strong);
    }

    /* Semantic Status Badges */
    .rx-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 600;
        white-space: nowrap;
        border: 1px solid transparent;
    }

    .rx-status-pill .rx-status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
        flex-shrink: 0;
    }

    .rx-status-pill.status-pending {
        background: var(--rx-warning-bg);
        color: var(--rx-warning);
        border-color: var(--rx-warning-border);
    }

    .rx-status-pill.status-verified {
        background: var(--rx-info-bg);
        color: var(--rx-info);
        border-color: var(--rx-info-border);
    }

    .rx-status-pill.status-partial {
        background: var(--rx-orange-bg);
        color: var(--rx-orange);
        border-color: var(--rx-orange-border);
    }

    .rx-status-pill.status-dispensed {
        background: var(--rx-success-bg);
        color: var(--rx-success);
        border-color: var(--rx-success-border);
    }

    .rx-status-pill.status-rejected {
        background: var(--rx-danger-bg);
        color: var(--rx-danger);
        border-color: var(--rx-danger-border);
    }

    .rx-partial-note {
        font-size: 0.71rem;
        font-weight: 600;
        color: var(--rx-primary);
        margin-top: 3px;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .rx-tabs-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .rx-tab.is-exception-link {
        border-style: dashed;
        color: var(--rx-muted);
    }

    .rx-tab.is-exception-link.is-active {
        background: var(--rx-danger);
        border-color: var(--rx-danger);
        border-style: solid;
        color: #ffffff;
    }

    .rx-rejection-note {
        font-size: 0.72rem;
        color: var(--rx-danger);
        margin-top: 3px;
        max-width: 170px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .rx-date-cell {
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .rx-date-main {
        font-size: 0.81rem;
        font-weight: 500;
        color: var(--rx-ink);
        line-height: 1.3;
    }

    .rx-date-time {
        font-size: 0.73rem;
        color: var(--rx-muted);
    }

    /* Action Buttons */
    .rx-actions-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 5px;
    }

    .rx-icon-btn {
        width: 31px;
        height: 31px;
        border-radius: var(--rx-radius-sm);
        border: 1px solid var(--rx-border);
        background: var(--rx-surface);
        color: var(--rx-ink-secondary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.14s ease;
        padding: 0;
    }

    .rx-icon-btn:hover,
    .rx-icon-btn:focus {
        outline: none;
        border-color: var(--rx-primary);
        background: var(--rx-primary-light);
        color: var(--rx-primary);
    }

    .rx-icon-btn.is-verify:hover {
        border-color: var(--rx-success);
        background: var(--rx-success-bg);
        color: var(--rx-success);
    }

    .rx-icon-btn.is-dispense {
        border-color: var(--rx-primary-border);
        background: var(--rx-primary-light);
        color: var(--rx-primary);
    }

    .rx-icon-btn.is-dispense:hover {
        background: var(--rx-primary);
        border-color: var(--rx-primary);
        color: #ffffff;
    }

    /* Footer & Pagination */
    .rx-card-footer {
        padding: 12px 18px;
        border-top: 1px solid var(--rx-border);
        background: var(--rx-surface);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .rx-card-footer .pagination {
        margin-bottom: 0;
    }

    /* Empty State */
    .rx-empty-state {
        text-align: center;
        padding: 42px 20px;
        color: var(--rx-muted);
    }

    .rx-empty-state i {
        font-size: 1.85rem;
        color: var(--rx-border-strong);
        display: block;
        margin-bottom: 8px;
    }

    /* Secondary History Panel */
    .rx-section-header {
        padding: 12px 18px;
        border-bottom: 1px solid var(--rx-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .rx-section-title {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 0.92rem;
        font-weight: 700;
        color: var(--rx-ink);
        margin: 0;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .rx-qty-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 600;
        background: var(--rx-success-bg);
        color: var(--rx-success);
        border: 1px solid var(--rx-success-border);
        white-space: nowrap;
    }

    .rx-mono {
        font-family: 'IBM Plex Mono', monospace;
        font-size: 0.78rem;
    }

    /* Responsive adjustments */
    @media (max-width: 991.98px) {
        .rx-header-card {
            padding: 12px 14px;
        }
        .rx-toolbar {
            padding: 12px 14px;
        }
        .rx-search-box {
            max-width: 100%;
            flex: 1 1 100%;
        }
        .rx-select {
            flex: 1 1 160px;
        }
    }

    @media (max-width: 575.98px) {
        .rx-header-actions {
            width: 100%;
            margin-left: 0;
        }
        .rx-header-actions > a {
            flex: 1 1 auto;
            justify-content: center;
        }
    }
</style>
@endpush

@section('content')
@php
    /** @var \App\Models\User|null $authUser */
    $authUser     = auth()->user();
    $isPharmacist = (bool) $authUser?->hasRole('pharmacist');
    $isDoctor     = (bool) $authUser?->hasRole('doctor');
    $isSuperAdmin = (bool) $authUser?->hasRole('super_admin');
    $isAdmin      = (bool) $authUser?->hasRole('admin') && ! $isSuperAdmin;
    $isMonitor    = ! $isPharmacist && ($isAdmin || $isSuperAdmin);
    $canDispense  = $isPharmacist && $authUser->hasPermission('pms.dispense');

    $activeQueue = (string) request('queue', '');
    $queueTabs   = [
        ''          => ['label' => 'All Prescriptions', 'count' => $counts['all'] ?? 0,       'icon' => 'bi-collection'],
        'pending'   => ['label' => 'Pending',           'count' => $counts['pending'] ?? 0,   'icon' => 'bi-hourglass-split'],
        'dispensed' => ['label' => 'Dispensed',         'count' => $counts['dispensed'] ?? 0, 'icon' => 'bi-check2-all'],
    ];
    $exceptionsCount = $counts['exceptions'] ?? 0;
@endphp

<div class="dtcs-rx-workspace">

    {{-- ── 1. Workspace Header (Pharmacist UI strictly preserved) ── --}}
    <div class="rx-header-card">
        <div class="rx-header-identity">
            <div class="rx-header-icon" aria-hidden="true">
                <i class="bi bi-prescription2"></i>
            </div>
            <div>
                @if($isPharmacist)
                    <h5 class="rx-header-title">Prescription Management</h5>
                    <p class="rx-header-subtitle">
                        Review and dispense physician-submitted inpatient and outpatient prescriptions directly from the pharmacy queue.
                    </p>
                @elseif($isDoctor)
                    <h5 class="rx-header-title">My Prescriptions</h5>
                    <p class="rx-header-subtitle">
                        View your submitted patient prescriptions, monitor Pharmacy dispensing progress, and submit new clinical prescriptions.
                    </p>
                @else
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h5 class="rx-header-title mb-0">Prescription Monitoring</h5>
                        <span class="badge bg-secondary-subtle text-secondary-emphasis border">Read-Only</span>
                    </div>
                    <p class="rx-header-subtitle">
                        {{ $isSuperAdmin ? 'Super Admin read-only system monitoring of hospital prescriptions and dispensing progress.' : 'Admin read-only operational monitoring of hospital prescriptions and dispensing progress.' }}
                    </p>
                @endif
            </div>
        </div>

        @if($isDoctor && ! $isPharmacist)
            <div class="rx-header-actions">
                <a href="{{ route('pharmacy.prescriptions.create') }}" class="rx-btn-primary">
                    <i class="bi bi-plus-lg"></i>
                    <span>New Prescription</span>
                </a>
            </div>
        @endif
    </div>

    {{-- ── 2. Main Prescription Table Card ── --}}
    <div class="rx-card">
        {{-- Search & Status Dropdown Filter Toolbar --}}
        <div class="rx-toolbar">
            <form class="rx-filter-form" method="GET" action="{{ route('pharmacy.prescriptions.index') }}" id="filter-form">
                @if(request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif

                <div class="rx-search-box">
                    <i class="bi bi-search rx-search-icon" aria-hidden="true"></i>
                    <input type="text"
                           name="search"
                           id="filter-search"
                           class="rx-input"
                           placeholder="Search Rx no., patient name/ID, ward, medicine…"
                           value="{{ request('search') }}"
                           autocomplete="off"
                           aria-label="Search prescriptions by Rx number, patient name, patient ID, ward, or medicine">
                </div>

                <select name="queue"
                        id="filter-queue"
                        class="form-select rx-select"
                        aria-label="Filter by prescription status">
                    @foreach($queueTabs as $qKey => $tab)
                        @php
                            $isSelectedQueue = ($activeQueue === $qKey && ! request()->filled('status'));
                        @endphp
                        <option value="{{ $qKey }}" {{ $isSelectedQueue ? 'selected' : '' }}>
                            {{ $tab['label'] }}
                        </option>
                    @endforeach
                </select>
            </form>

            <div class="rx-results-meta" id="rx-results-meta">
                @if($prescriptions->total() > 0)
                    Showing <strong>{{ $prescriptions->firstItem() }}–{{ $prescriptions->lastItem() }}</strong> of <strong>{{ $prescriptions->total() }}</strong>
                @else
                    0 prescriptions
                @endif
            </div>
        </div>

        {{-- Data Table --}}
        <div class="rx-table-wrap">
            <table class="rx-table">
                <thead>
                    <tr>
                        <th>RX Number</th>
                        <th>Patient &amp; Admission</th>
                        <th>Ordering Doctor</th>
                        <th>Diagnosis &amp; Medications</th>
                        <th class="text-center">Items</th>
                        <th>Status</th>
                        <th>Prescribed Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="prescriptions-table-body">
                @forelse($prescriptions as $rx)
                    @php
                        $patient        = $rx->patient;
                        $patientType    = $patient?->patient_type ?? 'Outpatient';
                        $isDischarged   = $patient && (strcasecmp((string) $patient->admission_status, 'Discharged') === 0 || $patient->discharged_at !== null);
                        $isInpatient    = $patient && ! $isDischarged && strcasecmp((string) $patientType, 'Inpatient') === 0;
                        $wardBedLabel   = trim(implode(' · ', array_filter([$patient?->ward, $patient?->bed_number])));

                        $itemCount      = $rx->items->count();
                        $totalUnits     = $rx->total_prescribed_quantity;
                        $dispensedUnits = $rx->total_dispensed_quantity;
                        $remainingUnits = $rx->total_remaining_quantity;
                        $hasPartial     = $rx->has_partial_dispensing;
                        $allMedNames    = $rx->items->pluck('medication_name')->filter()->values();
                        $visibleMeds    = $allMedNames->take(2);
                        $remainingMeds  = max(0, $allMedNames->count() - 2);

                        [$statusClass, $statusLabel] = match ($rx->status) {
                            'Pending'   => ['status-pending',   'Pending'],
                            'Dispensed' => ['status-dispensed', 'Dispensed'],
                            'Rejected'  => ['status-rejected',  'Rejected'],
                            'Returned'  => ['status-rejected',  'Returned'],
                            'Cancelled' => ['status-rejected',  'Cancelled'],
                            default     => ['status-pending',   $rx->status],
                        };
                    @endphp
                    <tr>
                        {{-- 1. RX Number --}}
                        <td>
                            <a href="{{ route('pharmacy.prescriptions.show', $rx) }}" class="rx-no-link">
                                {{ $rx->prescription_no }}
                            </a>
                        </td>

                        {{-- 2. Patient & Admission --}}
                        <td>
                            <div class="rx-patient-name">
                                {{ $patient ? ($patient->last_name . ', ' . $patient->first_name) : 'Unknown Patient' }}
                            </div>
                            <div class="rx-patient-meta">
                                <span class="rx-patient-id">{{ $patient?->patient_no ?? '—' }}</span>
                                @if($isInpatient)
                                    <span class="rx-adm-badge is-inpatient" @if($wardBedLabel) title="{{ $wardBedLabel }}" @endif>
                                        <i class="bi bi-hospital" aria-hidden="true"></i>
                                        <span>Inpatient{{ $wardBedLabel ? ' · ' . Str::limit($wardBedLabel, 24) : '' }}</span>
                                    </span>
                                @elseif($isDischarged)
                                    <span class="rx-adm-badge is-discharged">Discharged</span>
                                @else
                                    <span class="rx-adm-badge is-outpatient">Outpatient</span>
                                @endif
                            </div>
                        </td>

                        {{-- 3. Ordering Doctor --}}
                        <td>
                            <div class="rx-doctor-name">{{ $rx->doctor->name ?? '—' }}</div>
                            @if($rx->rejectedBy && in_array($rx->status, ['Rejected', 'Returned'], true))
                                <div class="rx-doctor-sub" style="color: var(--rx-danger);" @if($rx->rejected_at) title="{{ $rx->status }} on {{ $rx->rejected_at->format('M d, Y h:i A') }}" @endif>
                                    <i class="bi bi-x-circle" aria-hidden="true"></i>
                                    <span>{{ $rx->status }}: {{ $rx->rejectedBy->name }}</span>
                                </div>
                            @elseif($rx->verifiedBy)
                                <div class="rx-doctor-sub" @if($rx->verified_at) title="Safety review by {{ $rx->verifiedBy->name }} on {{ $rx->verified_at->format('M d, Y h:i A') }}" @endif>
                                    <i class="bi bi-clipboard2-check text-success" aria-hidden="true"></i>
                                    <span>Reviewed: {{ $rx->verifiedBy->name }}</span>
                                </div>
                            @endif
                        </td>

                        {{-- 4. Diagnosis & Medications --}}
                        <td class="rx-diagnosis-col">
                            <div class="rx-diagnosis-text" title="{{ $rx->diagnosis ?: 'Clinical Prescription' }}">
                                {{ $rx->diagnosis ?: 'Clinical Prescription' }}
                            </div>
                            @if($visibleMeds->isNotEmpty())
                                <div class="rx-med-list">
                                    @foreach($visibleMeds as $medName)
                                        <span class="rx-med-chip" title="{{ $medName }}">{{ $medName }}</span>
                                    @endforeach
                                    @if($remainingMeds > 0)
                                        <span class="rx-med-more"
                                              data-bs-toggle="tooltip"
                                              data-bs-placement="top"
                                              title="{{ $allMedNames->implode(', ') }}">
                                            +{{ $remainingMeds }} more
                                        </span>
                                    @endif
                                </div>
                            @else
                                <div class="rx-doctor-sub">No medications listed</div>
                            @endif
                        </td>

                        {{-- 5. Items --}}
                        <td class="text-center">
                            <span class="rx-items-badge"
                                  data-bs-toggle="tooltip"
                                  data-bs-placement="top"
                                  title="{{ $itemCount }} line item(s) · {{ $dispensedUnits }}/{{ $totalUnits }} unit(s) dispensed">
                                {{ $itemCount }}
                            </span>
                        </td>

                        {{-- 6. Status --}}
                        <td>
                            <span class="rx-status-pill {{ $statusClass }}">
                                <span class="rx-status-dot" aria-hidden="true"></span>
                                <span>{{ $statusLabel }}</span>
                            </span>
                            @if($hasPartial)
                                <div class="rx-partial-note" title="{{ $dispensedUnits }} of {{ $totalUnits }} units dispensed; {{ $remainingUnits }} remaining">
                                    {{ $dispensedUnits }}/{{ $totalUnits }} units dispensed
                                </div>
                            @endif
                            @if($rx->isPending() && $rx->isOnDispensingHold())
                                <div class="rx-partial-note" style="color: var(--rx-warning);" title="{{ $rx->dispensing_hold_reason }}">
                                    <i class="bi bi-pause-circle-fill me-1"></i>Dispensing On Hold
                                </div>
                            @endif
                            @if($rx->isPending() && $rx->hasOpenClarificationRequest())
                                <div class="rx-partial-note" style="color: var(--rx-info);" title="{{ $rx->clarification_reason }}">
                                    <i class="bi bi-chat-left-text-fill me-1"></i>Clarification Requested
                                </div>
                            @endif
                            @if($rx->rejection_reason && in_array($rx->status, ['Rejected', 'Returned'], true))
                                <div class="rx-rejection-note" title="{{ $rx->rejection_reason }}">
                                    {{ $rx->rejection_reason }}
                                </div>
                            @endif
                        </td>

                        {{-- 7. Prescribed Date --}}
                        <td class="rx-date-cell">
                            @if($rx->prescribed_at)
                                <div class="rx-date-main">{{ $rx->prescribed_at->format('M d, Y') }}</div>
                                <div class="rx-date-time">{{ $rx->prescribed_at->format('h:i A') }}</div>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>

                        {{-- 8. Actions --}}
                        <td class="text-end">
                            <div class="rx-actions-group">
                                <a href="{{ route('pharmacy.prescriptions.show', $rx) }}"
                                   class="rx-icon-btn"
                                   data-bs-toggle="tooltip"
                                   data-bs-placement="top"
                                   title="View Prescription"
                                   aria-label="View Prescription {{ $rx->prescription_no }}">
                                    <i class="bi bi-eye"></i>
                                </a>

                                @if($rx->isPending() && $canDispense && ! $rx->isOnDispensingHold())
                                    <a href="{{ Route::has('pharmacy.pos.index') ? route('pharmacy.pos.index', ['prescription_id' => $rx->id, 'dispense' => 1]) : route('pharmacy.dispensing.create', ['rx' => $rx->id]) }}"
                                       class="rx-icon-btn is-dispense"
                                       data-bs-toggle="tooltip"
                                       data-bs-placement="top"
                                       title="{{ $hasPartial ? 'Dispense Remaining in POS' : 'Dispense in POS' }}"
                                       aria-label="Dispense Medication for {{ $rx->prescription_no }}">
                                        <i class="bi bi-capsule-pill"></i>
                                    </a>
                                @endif

                                @if(in_array($rx->status, ['Pending', 'Returned'], true) && $dispensedUnits === 0 && $isDoctor && (int) $rx->doctor_id === (int) $authUser->id)
                                    <a href="{{ route('pharmacy.prescriptions.edit', $rx) }}"
                                       class="rx-icon-btn"
                                       data-bs-toggle="tooltip"
                                       data-bs-placement="top"
                                       title="Edit Prescription"
                                       aria-label="Edit Prescription {{ $rx->prescription_no }}">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="rx-empty-state">
                                <i class="bi bi-prescription2" aria-hidden="true"></i>
                                <div class="fw-semibold text-dark mb-1">No prescriptions found</div>
                                <div class="small">Try adjusting your search keywords, admission type, or status filter.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div id="prescriptions-pagination-container">
            @if($prescriptions->hasPages())
                <div class="rx-card-footer">
                    <div class="rx-results-meta">
                        Page {{ $prescriptions->currentPage() }} of {{ $prescriptions->lastPage() }}
                    </div>
                    <div>
                        {{ $prescriptions->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- ── 4. Recent Dispensing History Panel ── --}}
    @if(isset($recentDispensings) && $recentDispensings->isNotEmpty())
        <div class="rx-card">
            <div class="rx-section-header">
                <h6 class="rx-section-title">
                    <i class="bi bi-clock-history" style="color: var(--rx-primary);" aria-hidden="true"></i>
                    <span>Recent Dispensing History</span>
                </h6>
                @if($authUser?->hasAnyRole(['pharmacist', 'admin']))
                    <a href="{{ route('pharmacy.dispensing.index') }}" class="rx-btn-ghost" style="height: 30px; font-size: 0.78rem;">
                        <span>Full Dispensing Log</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                @endif
            </div>
            <div class="rx-table-wrap">
                <table class="rx-table">
                    <thead>
                        <tr>
                            <th>Dispensing ID</th>
                            <th>RX Number</th>
                            <th>Patient</th>
                            <th>Medication</th>
                            <th>Qty Dispensed</th>
                            <th>Lot / Batch</th>
                            <th>Pharmacist</th>
                            <th>Dispensed At</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentDispensings as $disp)
                            <tr>
                                <td class="rx-mono fw-semibold">#DSP-{{ str_pad((string) $disp->id, 5, '0', STR_PAD_LEFT) }}</td>
                                <td>
                                    @if($disp->prescriptionItem?->prescription)
                                        <a href="{{ route('pharmacy.prescriptions.show', $disp->prescriptionItem->prescription) }}" class="rx-no-link">
                                            {{ $disp->prescriptionItem->prescription->prescription_no }}
                                        </a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="fw-medium">{{ $disp->prescriptionItem?->prescription?->patient?->full_name ?? '—' }}</td>
                                <td class="fw-semibold">{{ $disp->prescriptionItem?->medication_name ?? '—' }}</td>
                                <td><span class="rx-qty-pill">{{ $disp->quantity_dispensed }} unit(s)</span></td>
                                <td class="rx-mono text-muted">
                                    {{ $disp->lot_number ?: '—' }}
                                </td>
                                <td class="small">{{ $disp->pharmacist?->name ?? '—' }}</td>
                                <td class="rx-date-cell small text-muted">{{ $disp->dispensed_at?->format('M d, Y h:i A') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            document.querySelectorAll('.dtcs-rx-workspace [data-bs-toggle="tooltip"]').forEach(function (el) {
                new bootstrap.Tooltip(el, { trigger: 'hover' });
            });
        }

        // Live table-only AJAX search & status filter for Prescriptions
        const rxForm      = document.getElementById('filter-form');
        const rxSearchIn  = document.getElementById('filter-search');
        const rxQueueSel  = document.getElementById('filter-queue');
        const rxCard      = rxForm ? rxForm.closest('.rx-card') : null;
        const rxMeta      = document.getElementById('rx-results-meta');

        if (rxForm && rxSearchIn && rxCard) {
            let rxTimer = null;
            let rxAbort = null;

            async function loadRxTable(customUrl) {
                const url = new URL(customUrl || rxForm.action, window.location.origin);
                if (!customUrl) {
                    const fd = new FormData(rxForm);
                    for (const [k, v] of fd.entries()) {
                        const val = String(v).trim();
                        if (val !== '') url.searchParams.set(k, val);
                    }
                }

                const tableWrap = rxCard.querySelector('.rx-table-wrap');
                if (rxAbort) rxAbort.abort();
                rxAbort = new AbortController();

                if (tableWrap) {
                    tableWrap.style.opacity = '0.5';
                    tableWrap.style.transition = 'opacity 0.15s ease';
                }

                try {
                    const res = await fetch(url.toString(), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                        signal: rxAbort.signal
                    });
                    if (!res.ok) return;
                    const html = await res.text();
                    const doc  = new DOMParser().parseFromString(html, 'text/html');
                    const nextCard = doc.querySelector('.dtcs-rx-workspace .rx-card');
                    if (nextCard) {
                        const nextWrap = nextCard.querySelector('.rx-table-wrap');
                        if (tableWrap && nextWrap) {
                            tableWrap.innerHTML = nextWrap.innerHTML;
                        }
                        const nextMeta = doc.getElementById('rx-results-meta');
                        if (rxMeta && nextMeta) {
                            rxMeta.innerHTML = nextMeta.innerHTML;
                        }
                        const oldPag = rxCard.querySelector('#prescriptions-pagination-container, .rx-card-footer');
                        const nextPag = nextCard.querySelector('#prescriptions-pagination-container, .rx-card-footer');
                        if (oldPag && nextPag) {
                            oldPag.outerHTML = nextPag.outerHTML;
                        } else if (oldPag && !nextPag) {
                            oldPag.remove();
                        } else if (!oldPag && nextPag) {
                            rxCard.appendChild(nextPag.cloneNode(true));
                        }
                        window.history.replaceState({}, '', url.toString());
                    }
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        console.error('Prescription search failed:', err);
                    }
                } finally {
                    if (tableWrap) tableWrap.style.opacity = '1';
                }
            }

            rxSearchIn.addEventListener('input', function () {
                clearTimeout(rxTimer);
                rxTimer = setTimeout(function () { loadRxTable(); }, 300);
            });

            if (rxQueueSel) {
                rxQueueSel.addEventListener('change', function () {
                    clearTimeout(rxTimer);
                    loadRxTable();
                });
            }

            rxForm.addEventListener('submit', function (e) {
                e.preventDefault();
                e.stopImmediatePropagation();
                clearTimeout(rxTimer);
                loadRxTable();
            }, true);
        }
    });
</script>
@endpush
