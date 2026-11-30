@extends('layouts.app')

@section('title', 'Pharmacy Stock Monitoring & Inventory')
@section('page-title', 'Stock Monitoring')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item active">Stock Monitoring</li>
@endsection

@push('styles')
<style>
    /* ══════════════════════════════════════════════════════════════════
       DTCS HIMS — PHARMACY STOCK MONITORING UI (Sales Records Style)
    ══════════════════════════════════════════════════════════════════ */
    .stock-ws {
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

    html[data-theme="dark"] .stock-ws,
    html[data-bs-theme="dark"] .stock-ws {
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
    .stock-ws .sw-top-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .stock-ws .sw-top-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .stock-ws .sw-top-icon {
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

    .stock-ws .sw-top-title {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.2;
    }

    .stock-ws .sw-top-sub {
        font-size: 0.8125rem;
        color: var(--sw-muted);
        margin: 2px 0 0 0;
    }

    .stock-ws .sw-top-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }

    .stock-ws .sw-live-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 36px;
        padding: 0 13px;
        border-radius: 9px;
        background: var(--sw-surface);
        border: 1px solid var(--sw-border-strong);
        color: var(--sw-ink-secondary);
        font-size: 0.79rem;
        font-weight: 600;
        box-shadow: var(--sw-shadow);
    }

    /* ── 2. Top 6 Pastel Sparkline KPI Cards (Clickable Filters) ── */
    .stock-ws .sw-kpi-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 12px;
    }

    .stock-ws .sw-kpi-card {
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
        text-decoration: none !important;
        color: inherit;
        transition: transform 0.14s ease, box-shadow 0.14s ease, border-color 0.14s ease;
    }

    .stock-ws .sw-kpi-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
    }

    .stock-ws .sw-kpi-card.is-active {
        border-color: var(--sw-blue) !important;
        box-shadow: 0 0 0 2px rgba(29, 111, 235, 0.2), var(--sw-shadow);
    }

    .stock-ws .sw-kpi-card.tone-blue {
        background: linear-gradient(145deg, #f3f8ff 0%, #e5f0ff 100%);
        border-color: #d4e6ff;
    }
    .stock-ws .sw-kpi-card.tone-green {
        background: linear-gradient(145deg, #f2fcf6 0%, #e2f8ec 100%);
        border-color: #c8f0da;
    }
    .stock-ws .sw-kpi-card.tone-amber {
        background: linear-gradient(145deg, #fffaf2 0%, #ffefda 100%);
        border-color: #fde2ba;
    }
    .stock-ws .sw-kpi-card.tone-rose {
        background: linear-gradient(145deg, #fff5f5 0%, #ffe4e6 100%);
        border-color: #fecdd3;
    }
    .stock-ws .sw-kpi-card.tone-purple {
        background: linear-gradient(145deg, #f9f5ff 0%, #f1e8ff 100%);
        border-color: #e5d4ff;
    }
    .stock-ws .sw-kpi-card.tone-slate {
        background: linear-gradient(145deg, #f8fafc 0%, #eef2f7 100%);
        border-color: #dbe3ee;
    }

    html[data-theme="dark"] .stock-ws .sw-kpi-card.tone-blue,
    html[data-theme="dark"] .stock-ws .sw-kpi-card.tone-green,
    html[data-theme="dark"] .stock-ws .sw-kpi-card.tone-amber,
    html[data-theme="dark"] .stock-ws .sw-kpi-card.tone-rose,
    html[data-theme="dark"] .stock-ws .sw-kpi-card.tone-purple,
    html[data-theme="dark"] .stock-ws .sw-kpi-card.tone-slate,
    html[data-bs-theme="dark"] .stock-ws .sw-kpi-card.tone-blue,
    html[data-bs-theme="dark"] .stock-ws .sw-kpi-card.tone-green,
    html[data-bs-theme="dark"] .stock-ws .sw-kpi-card.tone-amber,
    html[data-bs-theme="dark"] .stock-ws .sw-kpi-card.tone-rose,
    html[data-bs-theme="dark"] .stock-ws .sw-kpi-card.tone-purple,
    html[data-bs-theme="dark"] .stock-ws .sw-kpi-card.tone-slate {
        background: var(--sw-surface);
        border-color: var(--sw-border);
    }

    .stock-ws .sw-kpi-icon {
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

    .stock-ws .sw-kpi-icon.tone-blue   { background: #dbeafe; color: #1d4ed8; }
    .stock-ws .sw-kpi-icon.tone-green  { background: #dcfce7; color: #15803d; }
    .stock-ws .sw-kpi-icon.tone-amber  { background: #fef3c7; color: #d97706; }
    .stock-ws .sw-kpi-icon.tone-rose   { background: #fee2e2; color: #dc2626; }
    .stock-ws .sw-kpi-icon.tone-purple { background: #ede9fe; color: #7c3aed; }
    .stock-ws .sw-kpi-icon.tone-slate  { background: #e2e8f0; color: #475569; }

    .stock-ws .sw-kpi-body {
        position: relative;
        z-index: 2;
        min-width: 0;
        flex: 1;
    }

    .stock-ws .sw-kpi-label {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--sw-ink-secondary);
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .stock-ws .sw-kpi-val-row {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 5px;
    }

    .stock-ws .sw-kpi-val {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.32rem;
        font-weight: 700;
        color: var(--sw-ink);
        line-height: 1.15;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .stock-ws .sw-kpi-active-tag {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 999px;
        background: var(--sw-blue);
        color: #ffffff;
        font-size: 0.62rem;
        font-weight: 700;
        letter-spacing: 0.02em;
        flex-shrink: 0;
    }

    .stock-ws .sw-kpi-sub {
        font-size: 0.71rem;
        color: var(--sw-muted);
        font-weight: 500;
        line-height: 1.25;
    }

    .stock-ws .sw-kpi-wave {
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
    .stock-ws .sw-card {
        background: var(--sw-surface);
        border: 1px solid var(--sw-border);
        border-radius: var(--sw-radius);
        box-shadow: var(--sw-shadow);
        overflow: hidden;
        min-width: 0;
    }

    .stock-ws .sw-card.sw-card-allow-overflow {
        overflow: visible;
    }

    .stock-ws .sw-card.sw-card-allow-overflow .sw-card-header {
        border-top-left-radius: var(--sw-radius);
        border-top-right-radius: var(--sw-radius);
    }

    .stock-ws .sw-card.sw-card-allow-overflow .sw-table-scroll {
        border-bottom-left-radius: var(--sw-radius);
        border-bottom-right-radius: var(--sw-radius);
    }

    .stock-ws .sw-card-header {
        padding: 14px 18px;
        border-bottom: 1px solid var(--sw-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: var(--sw-surface);
    }

    .stock-ws .sw-card-header-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .stock-ws .sw-section-icon {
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

    .stock-ws .sw-section-icon.is-green { background: #16a34a; }

    .stock-ws .sw-card-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.25;
    }

    .stock-ws .sw-card-sub {
        font-size: 0.76rem;
        color: var(--sw-muted);
        margin: 1px 0 0 0;
    }

    .stock-ws .sw-showing-pill {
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

    .stock-ws .sw-filter-body {
        padding: 13px 18px;
        border-bottom: 1px solid var(--sw-border);
        background: var(--sw-surface);
    }

    .stock-ws .sw-filter-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px;
        align-items: end;
    }

    .stock-ws .sw-filter-label {
        display: block;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--sw-ink-secondary);
        margin-bottom: 5px;
        white-space: nowrap;
    }

    .stock-ws .sw-input-wrap {
        position: relative;
    }

    .stock-ws .sw-input-wrap i {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--sw-muted);
        font-size: 0.8rem;
        pointer-events: none;
    }

    .stock-ws .sw-input {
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

    .stock-ws .sw-input.has-icon {
        padding-left: 29px;
    }

    .stock-ws .sw-input:focus {
        border-color: var(--sw-blue);
        box-shadow: 0 0 0 3px rgba(29, 111, 235, 0.12);
    }

    /* ── 4. Tables & Pills ── */
    .stock-ws .sw-table-scroll {
        max-height: 460px;
        overflow-y: auto;
        overflow-x: auto;
        scrollbar-width: thin;
        scrollbar-color: var(--sw-border-strong) transparent;
    }

    .stock-ws .sw-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin: 0;
        font-size: 0.8rem;
    }

    .stock-ws .sw-table thead th {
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

    html[data-theme="dark"] .stock-ws .sw-table thead th,
    html[data-bs-theme="dark"] .stock-ws .sw-table thead th {
        background: var(--sw-surface-soft);
    }

    .stock-ws .sw-table tbody td {
        padding: 12px 12px;
        border-bottom: 1px solid var(--sw-border);
        vertical-align: middle;
        color: var(--sw-ink);
    }

    .stock-ws .sw-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .stock-ws .sw-table tbody tr:hover {
        background: rgba(29, 111, 235, 0.025);
    }

    .stock-ws .sw-table th:first-child,
    .stock-ws .sw-table td:first-child {
        padding-left: 18px;
    }

    .stock-ws .sw-table th:last-child,
    .stock-ws .sw-table td:last-child {
        padding-right: 18px;
    }

    .stock-ws .sw-code-mono {
        font-family: 'IBM Plex Mono', monospace;
        font-weight: 700;
        font-size: 0.79rem;
        color: var(--sw-blue);
        white-space: nowrap;
    }

    .stock-ws .sw-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .stock-ws .sw-pill-blue    { background: #e0edff; color: #1d4ed8; }
    .stock-ws .sw-pill-paid    { background: #dcfce7; color: #15803d; }
    .stock-ws .sw-pill-pending { background: #fef3c7; color: #b45309; }
    .stock-ws .sw-pill-unpaid  { background: #fee2e2; color: #b91c1c; }
    .stock-ws .sw-pill-void    { background: #f1f5f9; color: #64748b; }

    .stock-ws .sw-btn-row-green {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        height: 29px;
        padding: 0 10px;
        border-radius: 7px;
        background: #ecfdf5;
        border: 1px solid #bbf7d0;
        color: #15803d;
        font-size: 0.74rem;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .stock-ws .sw-btn-row-green:hover {
        background: #16a34a;
        border-color: #16a34a;
        color: #ffffff;
    }

    .stock-ws .sw-btn-row-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 29px;
        height: 29px;
        border-radius: 7px;
        background: var(--sw-surface-soft);
        border: 1px solid var(--sw-border-strong);
        color: var(--sw-ink-secondary);
        font-size: 0.78rem;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .stock-ws .sw-btn-row-icon:hover {
        background: var(--sw-blue-soft);
        border-color: var(--sw-blue);
        color: var(--sw-blue);
    }

    @media (max-width: 1399.98px) {
        .stock-ws .sw-kpi-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 991.98px) {
        .stock-ws .sw-filter-grid {
            grid-template-columns: 1fr 1fr;
        }
        .stock-ws .sw-filter-grid .sw-filter-actions {
            grid-column: 1 / -1;
            justify-content: flex-start;
        }
    }

    @media (max-width: 767.98px) {
        .stock-ws .sw-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .stock-ws .sw-filter-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 575.98px) {
        .stock-ws .sw-kpi-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="stock-ws">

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
    @if (isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-0 rounded-3" role="alert">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Please check the required fields:</div>
            <ul class="mb-0 small ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Subnavigation --}}
    @include('pharmacy.inventory._subnav')

    {{-- ── 1. Top Header Bar ── --}}
    <div class="sw-top-bar">
        <div class="sw-top-left">
            <div class="sw-top-icon" aria-hidden="true">
                <i class="bi bi-box-seam-fill"></i>
            </div>
            <div>
                <h1 class="sw-top-title">Stock Monitoring</h1>
                <p class="sw-top-sub">Monitor live Inventory Items, lot expirations, and stock movements</p>
            </div>
        </div>

        <div class="sw-top-actions">
            <span class="sw-live-pill">
                <i class="bi bi-arrow-repeat text-primary"></i>
                <span>Auto-Deducted from Dispensing &amp; POS</span>
            </span>
        </div>
    </div>

    {{-- ── 2. Top 6 Pastel Sparkline KPI Scorecards (Clickable Filter Cards) ── --}}
    @php
        $filterCards = [
            [
                'key'    => 'all',
                'label'  => 'All Items',
                'sub'    => 'Active Inventory Ledger',
                'count'  => $counts['all'],
                'icon'   => 'bi-collection-fill',
                'tone'   => 'tone-blue',
                'fill'   => 'rgba(37, 99, 235, 0.14)',
                'stroke' => '#2563EB',
                'path'   => 'M0 32 Q 22 24, 40 27 T 78 14 T 110 10',
            ],
            [
                'key'    => 'available',
                'label'  => 'Available Stocks',
                'sub'    => 'Healthy Stock Level',
                'count'  => $counts['available'],
                'icon'   => 'bi-check2-circle',
                'tone'   => 'tone-green',
                'fill'   => 'rgba(22, 163, 74, 0.14)',
                'stroke' => '#16A34A',
                'path'   => 'M0 30 Q 28 28, 50 20 T 85 15 T 110 8',
            ],
            [
                'key'    => 'low',
                'label'  => 'Low Stocks',
                'sub'    => 'At or Below Reorder',
                'count'  => $counts['low'],
                'icon'   => 'bi-exclamation-triangle-fill',
                'tone'   => 'tone-amber',
                'fill'   => 'rgba(217, 119, 6, 0.15)',
                'stroke' => '#D97706',
                'path'   => 'M0 31 Q 30 26, 54 23 T 88 13 T 110 10',
            ],
            [
                'key'    => 'out',
                'label'  => 'Out-of-Stock Medicines',
                'sub'    => 'Zero Available Units',
                'count'  => $counts['out'],
                'icon'   => 'bi-x-octagon-fill',
                'tone'   => 'tone-rose',
                'fill'   => 'rgba(220, 38, 38, 0.14)',
                'stroke' => '#DC2626',
                'path'   => 'M0 29 Q 26 24, 48 26 T 82 17 T 110 13',
            ],
            [
                'key'    => 'near_expiry',
                'label'  => 'Near-Expiry Stocks',
                'sub'    => 'Expiring Within Window',
                'count'  => $counts['near_expiry'],
                'icon'   => 'bi-hourglass-split',
                'tone'   => 'tone-purple',
                'fill'   => 'rgba(124, 58, 237, 0.14)',
                'stroke' => '#7C3AED',
                'path'   => 'M0 31 Q 26 22, 48 25 T 82 14 T 110 12',
            ],
            [
                'key'    => 'expired',
                'label'  => 'Expired Medicines',
                'sub'    => 'Quarantine Required',
                'count'  => $counts['expired'],
                'icon'   => 'bi-shield-x',
                'tone'   => 'tone-slate',
                'fill'   => 'rgba(100, 116, 139, 0.15)',
                'stroke' => '#64748B',
                'path'   => 'M0 32 Q 25 27, 52 24 T 86 18 T 110 16',
            ],
        ];
    @endphp

    <div class="sw-kpi-grid">
        @foreach($filterCards as $card)
            @php $isActive = $filter === $card['key']; @endphp
            <a href="{{ route('pharmacy.inventory.items', ['filter' => $card['key'], 'search' => $search, 'category' => $category]) }}"
               class="sw-kpi-card {{ $card['tone'] }} {{ $isActive ? 'is-active' : '' }}">
                <div class="sw-kpi-icon {{ $card['tone'] }}">
                    <i class="bi {{ $card['icon'] }}"></i>
                </div>
                <div class="sw-kpi-body">
                    <div class="sw-kpi-label">{{ $card['label'] }}</div>
                    <div class="sw-kpi-val-row">
                        <div class="sw-kpi-val">{{ number_format($card['count']) }}</div>
                        @if($isActive)
                            <span class="sw-kpi-active-tag">Active</span>
                        @endif
                    </div>
                    <div class="sw-kpi-sub">{{ $card['sub'] }}</div>
                </div>
                <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="{{ $card['path'] }} L 110 36 L 0 36 Z" fill="{{ $card['fill'] }}"/>
                    <path d="{{ $card['path'] }}" stroke="{{ $card['stroke'] }}" stroke-width="1.6" fill="none"/>
                </svg>
            </a>
        @endforeach
    </div>

    {{-- ── 3. Medicine Stock Directory Table Card (with Integrated Search Bar) ── --}}
    <div class="sw-card">
        <div class="sw-card-header">
            <div class="sw-card-header-left">
                <div class="sw-section-icon is-green" aria-hidden="true">
                    <i class="bi bi-table"></i>
                </div>
                <div>
                    <h2 class="sw-card-title">Medicine Stock Directory</h2>
                    <p class="sw-card-sub">Showing {{ $items->count() }} active inventory items</p>
                </div>
            </div>
            <span class="sw-showing-pill">
                Showing {{ $items->count() }} {{ \Illuminate\Support\Str::plural('item', $items->count()) }}
            </span>
        </div>

        <div class="sw-filter-body">
            <form method="GET" action="{{ route('pharmacy.inventory.items') }}" class="sw-filter-grid" id="stockMonitoringFilterForm">
                @if($filter !== 'all')
                    <input type="hidden" name="filter" value="{{ $filter }}">
                @endif
                <div>
                    <label class="sw-filter-label" for="smSearchInput">
                        <i class="bi bi-search me-1"></i>Search Inventory
                    </label>
                    <div class="sw-input-wrap">
                        <i class="bi bi-search"></i>
                        <input type="text"
                               id="smSearchInput"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Search by code, generic or brand name, lot number..."
                               class="sw-input has-icon">
                    </div>
                </div>
            </form>
        </div>

        <div class="table-responsive sw-table-scroll">
            <table class="sw-table">
                <thead>
                    <tr>
                        <th style="width: 100px;">Code</th>
                        <th>Medicine / Generic &amp; Brand</th>
                        <th>Category</th>
                        <th>Strength / Form</th>
                        <th class="text-center">Available Stock</th>
                        <th class="text-center">Reorder Lvl</th>
                        <th>Lot &amp; Expiration</th>
                        <th class="text-center">Status</th>
                        <th class="text-center" style="width: 145px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        @php
                            $statusPill = match($item['status_key']) {
                                'available' => 'sw-pill-paid',
                                'low'       => 'sw-pill-pending',
                                'out'       => 'sw-pill-unpaid',
                                'expired'   => 'sw-pill-void',
                                default     => 'sw-pill-void',
                            };
                        @endphp
                        <tr>
                            <td><span class="sw-code-mono">{{ $item['code'] }}</span></td>
                            <td>
                                <div class="fw-semibold">{{ $item['medication_name'] }}</div>
                                <div style="font-size: 0.72rem; color: var(--sw-muted);">
                                    <span>Generic: {{ $item['generic_name'] }}</span>
                                    &bull;
                                    <span>Brand: {{ $item['brand_name'] }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="sw-pill sw-pill-blue">{{ $item['category'] }}</span>
                            </td>
                            <td>
                                <div class="fw-medium">{{ $item['strength'] }}</div>
                                <div style="font-size: 0.72rem; color: var(--sw-muted);">{{ $item['dosage_form'] }} ({{ $item['unit'] }})</div>
                            </td>
                            <td class="text-center text-nowrap">
                                <span class="fw-bold {{ $item['available_quantity'] == 0 ? 'text-danger' : ($item['available_quantity'] <= $item['reorder_level'] ? 'text-warning-emphasis' : 'text-success') }}" style="font-size: 0.92rem;">
                                    {{ number_format($item['available_quantity']) }}
                                </span>
                                <div style="font-size: 0.7rem; color: var(--sw-muted);">{{ $item['unit'] }}s</div>
                            </td>
                            <td class="text-center font-monospace" style="color: var(--sw-muted);">
                                {{ number_format($item['reorder_level']) }}
                            </td>
                            <td>
                                <div class="font-monospace fw-semibold" style="font-size: 0.76rem; color: var(--sw-ink-secondary);">{{ $item['lot_number'] }}</div>
                                <div class="{{ $item['is_expired'] ? 'text-danger fw-bold' : ($item['is_near_expiry'] ? 'text-warning-emphasis fw-bold' : '') }}" style="font-size: 0.72rem; {{ (!$item['is_expired'] && !$item['is_near_expiry']) ? 'color: var(--sw-muted);' : '' }}">
                                    Exp: {{ $item['expiry_date'] ?? 'N/A' }}
                                    @if($item['is_near_expiry']) (Near Expiry) @endif
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="sw-pill {{ $statusPill }}">
                                    {{ $item['status_label'] }}
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <button type="button"
                                            class="sw-btn-row-green"
                                            title="Quick Restock (+ Stock)"
                                            onclick="openRestockModal('{{ addslashes($item['code']) }}', '{{ addslashes($item['medication_name']) }}', '{{ addslashes($item['lot_number']) }}', '{{ $item['expiry_date'] }}')">
                                        <i class="bi bi-plus-lg"></i>
                                        <span>Restock</span>
                                    </button>
                                    <button type="button"
                                            class="sw-btn-row-icon"
                                            title="Adjust Stock / Quarantine"
                                            onclick="openAdjustModal('{{ addslashes($item['code']) }}', '{{ addslashes($item['medication_name']) }}', '{{ addslashes($item['lot_number']) }}', '{{ $item['available_quantity'] }}', '{{ $item['expiry_date'] }}')">
                                        <i class="bi bi-sliders"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5" style="color: var(--sw-muted);">
                                <i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>
                                <div class="fw-bold">No inventory items found matching the selected criteria.</div>
                                <p class="small mb-0">Try clearing your search keyword or selecting "All Items".</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ── 4. Stock Movement History (Ledger of Sales, Dispensing, and Adjustments) ── --}}
    <div class="sw-card">
        <div class="sw-card-header">
            <div class="sw-card-header-left">
                <div class="sw-section-icon" aria-hidden="true">
                    <i class="bi bi-journal-text"></i>
                </div>
                <div>
                    <h2 class="sw-card-title">Stock Movement History (PMS Dispensing, POS Sales &amp; Adjustments Ledger)</h2>
                    <p class="sw-card-sub">Chronological audit ledger of recent stock debits and restock credits</p>
                </div>
            </div>
            <span class="sw-showing-pill">
                Showing last {{ count($movements) }} movements
            </span>
        </div>

        <div class="table-responsive sw-table-scroll">
            <table class="sw-table">
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Movement Type</th>
                        <th>Reference No.</th>
                        <th>Medicine</th>
                        <th>Batch / Lot</th>
                        <th class="text-center">Quantity Delta</th>
                        <th>Recorded By</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movements as $mv)
                        @php
                            $isPositive = str_starts_with((string)$mv['qty_change'], '+') || (int)$mv['qty_change'] > 0;
                        @endphp
                        <tr>
                            <td class="text-nowrap" style="font-size: 0.76rem; color: var(--sw-muted);">
                                {{ is_object($mv['timestamp']) ? $mv['timestamp']->format('M d, Y h:i A') : $mv['timestamp'] }}
                            </td>
                            <td class="fw-semibold text-nowrap">
                                @if(stripos($mv['type'], 'Restock') !== false)
                                    <i class="bi bi-box-arrow-in-down text-success me-1"></i>
                                @elseif(stripos($mv['type'], 'POS') !== false)
                                    <i class="bi bi-receipt text-primary me-1"></i>
                                @elseif(stripos($mv['type'], 'Dispense') !== false)
                                    <i class="bi bi-bag-check text-info me-1"></i>
                                @else
                                    <i class="bi bi-sliders text-warning me-1"></i>
                                @endif
                                {{ $mv['type'] }}
                            </td>
                            <td><span class="sw-code-mono">{{ $mv['reference'] }}</span></td>
                            <td class="fw-semibold">{{ $mv['medicine'] }}</td>
                            <td class="font-monospace" style="font-size: 0.76rem; color: var(--sw-muted);">{{ $mv['lot_number'] }}</td>
                            <td class="text-center font-monospace fw-bold {{ $isPositive ? 'text-success' : 'text-danger' }}">
                                {{ $mv['qty_change'] }}
                            </td>
                            <td style="font-size: 0.76rem; color: var(--sw-muted);">{{ $mv['actor'] }}</td>
                            <td class="text-center">
                                <span class="sw-pill sw-pill-void">{{ $mv['status'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5" style="color: var(--sw-muted);">
                                No stock movements recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

{{-- ── MODAL 1: Quick Restock Modal ── --}}
<div class="modal fade" id="quickRestockModal" tabindex="-1" aria-labelledby="quickRestockModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('pharmacy.inventory.adjust') }}" class="modal-content border-0 shadow">
            @csrf
            <input type="hidden" name="adjustment_type" value="Restock / Delivery">
            <input type="hidden" name="medicine_code" id="restock_medicine_code">

            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title fw-bold" id="quickRestockModalLabel">
                    <i class="bi bi-plus-circle me-1"></i> Quick Medicine Restock
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Medicine Name <span class="text-danger">*</span></label>
                    <input type="text" name="medication_name" id="restock_medication_name" class="form-control" required placeholder="e.g. Paracetamol 500mg Tablet">
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Quantity to Add (+Units) <span class="text-danger">*</span></label>
                        <input type="number" name="quantity_delta" id="restock_quantity_delta" class="form-control" min="1" required value="50">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Batch / Lot Number</label>
                        <input type="text" name="lot_number" id="restock_lot_number" class="form-control" placeholder="e.g. LOT-2026-001">
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Expiration Date</label>
                        <input type="date" name="expiry_date" id="restock_expiry_date" class="form-control" value="{{ date('Y-m-d', strtotime('+18 months')) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Supplier / PO Reference</label>
                        <input type="text" name="reason" class="form-control" placeholder="e.g. Delivery from Central Supply">
                    </div>
                </div>

                <div class="alert alert-success bg-opacity-10 border border-success border-opacity-25 p-2 small mb-0 text-success">
                    <i class="bi bi-info-circle-fill me-1"></i> Restocked units will immediately be available for clinical dispensing and POS checkout.
                </div>
            </div>

            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success btn-sm px-3 fw-bold">
                    <i class="bi bi-check-lg me-1"></i> Confirm &amp; Add Stock
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── MODAL 2: Stock Adjustment Modal ── --}}
<div class="modal fade" id="stockAdjustmentModal" tabindex="-1" aria-labelledby="stockAdjustmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('pharmacy.inventory.adjust') }}" class="modal-content border-0 shadow">
            @csrf
            <input type="hidden" name="medicine_code" id="adj_medicine_code">

            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold" id="stockAdjustmentModalLabel">
                    <i class="bi bi-sliders me-1"></i> Stock Adjustment &amp; Quarantine
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Medicine Name <span class="text-danger">*</span></label>
                    <input type="text" name="medication_name" id="adj_medication_name" class="form-control" readonly>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Adjustment Type <span class="text-danger">*</span></label>
                        <select name="adjustment_type" class="form-select" required>
                            <option value="Physical Count Variance">Physical Count Variance</option>
                            <option value="Quarantine / Damaged">Quarantine / Damaged</option>
                            <option value="Expired Batch Quarantine">Expired Batch Quarantine</option>
                            <option value="Cycle Count Correction">Cycle Count Correction</option>
                            <option value="Return to Supplier">Return to Supplier</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Quantity Delta (+ or -) <span class="text-danger">*</span></label>
                        <input type="number" name="quantity_delta" id="adj_quantity_delta" class="form-control" required placeholder="-5 or +10">
                        <span class="form-text" style="font-size: 0.7rem;">Use negative (e.g. -5) for write-offs or positive for found stock.</span>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Lot / Batch Number</label>
                        <input type="text" name="lot_number" id="adj_lot_number" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Expiry Date</label>
                        <input type="date" name="expiry_date" id="adj_expiry_date" class="form-control">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Adjustment Reason &amp; Authorization Notes <span class="text-danger">*</span></label>
                    <textarea name="reason" rows="2" class="form-control" required placeholder="Explain why this adjustment is being recorded..."></textarea>
                </div>
            </div>

            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold">
                    <i class="bi bi-save me-1"></i> Apply Adjustment
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── MODAL 3: Add New Medication Modal ── --}}
<div class="modal fade" id="addMedicineModal" tabindex="-1" aria-labelledby="addMedicineModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form method="POST" action="{{ route('pharmacy.inventory.items.store') }}" class="modal-content border-0 shadow">
            @csrf

            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold" id="addMedicineModalLabel">
                    <i class="bi bi-capsule me-1"></i> Register New Medication to Catalog
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Medication Name <span class="text-danger">*</span></label>
                        <input type="text" name="medication_name" class="form-control" required placeholder="e.g. Amoxicillin 500mg Capsule">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Generic Name</label>
                        <input type="text" name="generic_name" class="form-control" placeholder="e.g. Amoxicillin">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small text-muted">Brand Name</label>
                        <input type="text" name="brand_name" class="form-control" placeholder="e.g. Amoxil">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small text-muted">Category</label>
                        <input type="text" name="category" class="form-control" placeholder="e.g. Antibiotics">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small text-muted">Strength / Dosage Form</label>
                        <input type="text" name="strength" class="form-control" placeholder="e.g. 500mg Capsule">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-muted">Unit</label>
                        <input type="text" name="unit" class="form-control" value="capsule">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-muted">Unit Price (₱) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="unit_price" class="form-control" required value="10.00">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-muted">Initial Stock <span class="text-danger">*</span></label>
                        <input type="number" name="available_quantity" class="form-control" required value="100">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-muted">Reorder Threshold</label>
                        <input type="number" name="reorder_level" class="form-control" value="20">
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Batch / Lot Number</label>
                        <input type="text" name="lot_number" class="form-control" placeholder="e.g. LOT-AMX-2026">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Expiration Date</label>
                        <input type="date" name="expiry_date" class="form-control" value="{{ date('Y-m-d', strtotime('+2 years')) }}">
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success btn-sm px-4 fw-bold">
                    <i class="bi bi-check-lg me-1"></i> Register Medication
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    ['quickRestockModal', 'stockAdjustmentModal', 'addMedicineModal'].forEach(function (modalId) {
        const modalEl = document.getElementById(modalId);
        if (modalEl && modalEl.parentElement !== document.body) {
            document.body.appendChild(modalEl);
        }
    });
});

function openRestockModal(code, name, lot, expiry) {
    document.getElementById('restock_medicine_code').value = code || '';
    document.getElementById('restock_medication_name').value = name || '';
    document.getElementById('restock_lot_number').value = lot || '';
    if (expiry) {
        document.getElementById('restock_expiry_date').value = expiry;
    }
    const modalEl = document.getElementById('quickRestockModal');
    if (modalEl) {
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
    }
}

function openAdjustModal(code, name, lot, currentQty, expiry) {
    document.getElementById('adj_medicine_code').value = code || '';
    document.getElementById('adj_medication_name').value = name || '';
    document.getElementById('adj_lot_number').value = lot || '';
    if (expiry) {
        document.getElementById('adj_expiry_date').value = expiry;
    }
    const modalEl = document.getElementById('stockAdjustmentModal');
    if (modalEl) {
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
    }
}
</script>
@endpush
@endsection
