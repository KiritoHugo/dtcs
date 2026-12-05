@extends('layouts.app')

@section('title', 'System Administration & Analytics Dashboard')
@section('page-title', 'Super Admin — System Administration & Analytics')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Super Admin Dashboard</li>
@endsection

@push('styles')
<style>
    /* ════════════════════════════════════════════════════════════════════════
       SUPER ADMIN ANALYTICS DASHBOARD — DTCS PLATFORM GOVERNANCE SYSTEM
       Palette: Deep Navy, Teal, Slate, Charcoal | Muted Semantic Accents
       Dark Mode: Neutral Dark/Black Surfaces (Zero Green Backgrounds/Borders)
    ════════════════════════════════════════════════════════════════════════ */
    .sa-dash {
        --sa-navy: #0f172a;
        --sa-teal: #0f766e;
        --sa-slate: #475569;
        --sa-muted: #64748b;
        --sa-surface: #ffffff;
        --sa-surface-alt: #f8fafc;
        --sa-border: #e2e8f0;
        --sa-text: #0f172a;
        --sa-healthy: #15803d;
        --sa-healthy-bg: #f0fdf4;
        --sa-healthy-border: #bbf7d0;
        --sa-warning: #b45309;
        --sa-warning-bg: #fffbeb;
        --sa-warning-border: #fde68a;
        --sa-critical: #b91c1c;
        --sa-critical-bg: #fef2f2;
        --sa-critical-border: #fecaca;
        --sa-neutral-bg: #f1f5f9;
        --sa-neutral-border: #cbd5e1;
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
        min-width: 0;
        overflow-x: hidden;
    }

    html[data-theme="dark"] .sa-dash,
    html[data-bs-theme="dark"] .sa-dash {
        --sa-navy: #f1f5f9;
        --sa-teal: #2dd4bf;
        --sa-slate: #94a3b8;
        --sa-muted: #9ca3af;
        --sa-surface: #111827;
        --sa-surface-alt: #1f2937;
        --sa-border: #2b3545;
        --sa-text: #f3f4f6;
        --sa-healthy: #4ade80;
        --sa-healthy-bg: rgba(34, 197, 94, 0.14);
        --sa-healthy-border: rgba(34, 197, 94, 0.30);
        --sa-warning: #fbbf24;
        --sa-warning-bg: rgba(245, 158, 11, 0.14);
        --sa-warning-border: rgba(245, 158, 11, 0.30);
        --sa-critical: #f87171;
        --sa-critical-bg: rgba(239, 68, 68, 0.14);
        --sa-critical-border: rgba(239, 68, 68, 0.30);
        --sa-neutral-bg: #1f2937;
        --sa-neutral-border: #374151;
    }

    .sa-card {
        background: var(--sa-surface);
        border: 1px solid var(--sa-border);
        border-radius: 0.75rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        min-width: 0;
    }

    .sa-card-header {
        padding: 0.95rem 1.15rem;
        border-bottom: 1px solid var(--sa-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem 1rem;
    }

    .sa-card-title {
        font-size: 0.92rem;
        font-weight: 700;
        color: var(--sa-text);
        margin: 0;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }

    .sa-card-sub {
        font-size: 0.76rem;
        color: var(--sa-muted);
        margin: 0.15rem 0 0;
    }

    .sa-card-body {
        padding: 1rem 1.15rem;
    }

    /* Top Header & Reusable Date Filter Bar */
    .sa-header-bar {
        padding: 1rem 1.25rem;
        display: flex;
        flex-direction: column;
        gap: 0.85rem;
    }

    .sa-header-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem 1.25rem;
    }

    .sa-header-title {
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--sa-text);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .sa-header-sub {
        font-size: 0.8rem;
        color: var(--sa-muted);
        margin: 0.2rem 0 0;
    }

    .sa-filter-strip {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem 1rem;
        padding-top: 0.75rem;
        border-top: 1px solid var(--sa-border);
    }

    /* Section A — Uniform 6-Scorecard Responsive Grid */
    .sa-scorecard-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 0.85rem;
    }

    @media (max-width: 1399.98px) {
        .sa-scorecard-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 767.98px) {
        .sa-scorecard-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 479.98px) {
        .sa-scorecard-grid {
            grid-template-columns: 1fr;
        }
    }

    .sa-scorecard {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 0.95rem 1rem;
        background: var(--sa-surface);
        border: 1px solid var(--sa-border);
        border-radius: 0.75rem;
        text-decoration: none;
        color: inherit;
        min-height: 142px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .sa-scorecard:hover {
        border-color: var(--sa-teal);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
        color: inherit;
    }

    .sa-scorecard-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.45rem;
    }

    .sa-scorecard-label {
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--sa-muted);
        text-transform: uppercase;
        letter-spacing: 0.03em;
        line-height: 1.25;
    }

    .sa-scorecard-icon {
        width: 32px;
        height: 32px;
        border-radius: 0.5rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
        background: var(--sa-neutral-bg);
        color: var(--sa-slate);
    }

    .sa-scorecard-icon.tone-navy     { background: rgba(15, 23, 42, 0.08); color: #1e293b; }
    .sa-scorecard-icon.tone-healthy  { background: var(--sa-healthy-bg); color: var(--sa-healthy); }
    .sa-scorecard-icon.tone-warning  { background: var(--sa-warning-bg); color: var(--sa-warning); }
    .sa-scorecard-icon.tone-critical { background: var(--sa-critical-bg); color: var(--sa-critical); }

    html[data-theme="dark"] .sa-scorecard-icon.tone-navy,
    html[data-bs-theme="dark"] .sa-scorecard-icon.tone-navy {
        background: rgba(148, 163, 184, 0.15);
        color: #e2e8f0;
    }

    .sa-scorecard-value {
        font-size: 1.55rem;
        font-weight: 700;
        font-family: var(--font-mono, monospace);
        color: var(--sa-text);
        line-height: 1.2;
        margin-bottom: 0.25rem;
    }

    .sa-scorecard-desc {
        font-size: 0.73rem;
        color: var(--sa-muted);
        line-height: 1.3;
        margin-bottom: 0.45rem;
    }

    .sa-scorecard-trend {
        font-size: 0.71rem;
        font-weight: 600;
        color: var(--sa-slate);
        padding-top: 0.35rem;
        border-top: 1px solid var(--sa-border);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Semantic Status Pills */
    .sa-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.2rem 0.55rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .sa-pill-healthy  { background: var(--sa-healthy-bg);  color: var(--sa-healthy);  border: 1px solid var(--sa-healthy-border); }
    .sa-pill-warning  { background: var(--sa-warning-bg);  color: var(--sa-warning);  border: 1px solid var(--sa-warning-border); }
    .sa-pill-critical { background: var(--sa-critical-bg); color: var(--sa-critical); border: 1px solid var(--sa-critical-border); }
    .sa-pill-neutral  { background: var(--sa-neutral-bg);  color: var(--sa-slate);    border: 1px solid var(--sa-neutral-border); }

    /* Section E — 5 Subsystem Health Cards */
    .sa-subsystem-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 0.85rem;
    }

    @media (max-width: 1399.98px) {
        .sa-subsystem-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 767.98px) {
        .sa-subsystem-grid {
            grid-template-columns: 1fr;
        }
    }

    .sa-sub-card {
        background: var(--sa-surface-alt);
        border: 1px solid var(--sa-border);
        border-radius: 0.65rem;
        padding: 0.85rem 0.95rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 0.55rem;
        min-width: 0;
    }

    .sa-kv-line {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.75rem;
    }

    .sa-kv-line span:first-child {
        color: var(--sa-muted);
    }

    .sa-kv-line span:last-child {
        color: var(--sa-text);
        font-weight: 600;
        text-align: right;
    }

    /* Section F — Technical Performance Tiles */
    .sa-perf-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 0.75rem;
    }

    @media (max-width: 1199.98px) {
        .sa-perf-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .sa-perf-grid {
            grid-template-columns: 1fr;
        }
    }

    .sa-perf-tile {
        background: var(--sa-surface-alt);
        border: 1px solid var(--sa-border);
        border-radius: 0.65rem;
        padding: 0.8rem 0.9rem;
    }

    /* Charts & Empty State */
    .sa-chart-box {
        position: relative;
        height: 250px;
        width: 100%;
    }

    .sa-empty-chart {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 1rem;
        background: var(--sa-surface-alt);
        border: 1px dashed var(--sa-border);
        border-radius: 0.5rem;
        color: var(--sa-muted);
        font-size: 0.8rem;
    }

    /* Skeleton loading overlay for async date-filter refresh */
    .sa-loading-target {
        position: relative;
        transition: opacity 0.15s ease;
    }

    .sa-dash.is-loading .sa-loading-target {
        opacity: 0.45;
        pointer-events: none;
    }

    .sa-skeleton-bar {
        display: none;
        height: 3px;
        width: 100%;
        background: linear-gradient(90deg, transparent, var(--sa-teal), transparent);
        background-size: 200% 100%;
        animation: saPulse 1.1s linear infinite;
        border-radius: 999px;
    }

    .sa-dash.is-loading .sa-skeleton-bar {
        display: block;
    }

    @keyframes saPulse {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }

    /* Dark-mode safe table styling */
    .sa-dash .table thead th {
        background: var(--sa-surface-alt) !important;
        color: var(--sa-muted) !important;
        border-bottom-color: var(--sa-border) !important;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        white-space: nowrap;
    }

    .sa-dash .table tbody td {
        color: var(--sa-text);
        border-bottom-color: var(--sa-border);
        background: transparent !important;
        font-size: 0.8rem;
        vertical-align: middle;
    }
</style>
@endpush

@section('content')
@php
    $window        = $dashboard['window'];
    $scorecards    = $dashboard['scorecards'];
    $usage         = $dashboard['usageTrends'];
    $security      = $dashboard['securityAnalytics'];
    $subActivity   = $dashboard['subsystemActivity'];
    $subHealth     = $dashboard['subsystemHealth'];
    $performance   = $dashboard['performance'];
    $backup        = $dashboard['backupStatus'];
    $activities    = $dashboard['recentSystemActivities'];
    $statusBadgeFor = function (string $status): string {
        return match ($status) {
            'Operational', 'Healthy', 'Connected', 'success', 'completed', 'SUCCESS' => 'sa-pill-healthy',
            'Degraded', 'running', 'validating', 'WARNING'                           => 'sa-pill-warning',
            'Unavailable', 'Connection Error', 'failed', 'FAILED', 'BLOCKED', 'blocked' => 'sa-pill-critical',
            default                                                                   => 'sa-pill-neutral',
        };
    };
@endphp

<div class="sa-dash" id="saDashboardRoot" data-analytics-url="{{ route('super-admin.dashboard.analytics') }}">

    {{-- ══════════════════════════════════════════════════════════════════════
         TOP BAR & REUSABLE ANALYTICS DATE FILTER
    ══════════════════════════════════════════════════════════════════════ --}}
    <div class="sa-card sa-header-bar">
        <div class="sa-header-top">
            <div>
                <h1 class="sa-header-title">
                    <i class="bi bi-shield-check" style="color: var(--sa-teal);"></i>
                    <span>System Administration &amp; Analytics Dashboard</span>
                </h1>
                <p class="sa-header-sub">
                    Platform governance, authentication telemetry, subsystem health, performance, and backup verification ·
                    Reporting Window: <strong id="saWindowLabel">{{ $window['label'] }}</strong>
                    ({{ $window['timezone'] }}) · Updated <span id="saGeneratedAt">{{ $dashboard['generated_at'] }}</span>
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('super-admin.users.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-people me-1"></i>User Management
                </a>
                <a href="{{ route('admin.roles.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-shield-lock me-1"></i>Roles &amp; Permissions
                </a>
                <a href="{{ route('super-admin.audit-vault.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-journal-check me-1"></i>Audit Logs
                </a>
            </div>
        </div>

        <div class="sa-filter-strip">
            <div class="btn-group btn-group-sm" role="group" aria-label="Dashboard reporting date range">
                <a href="{{ route('super-admin.dashboard', ['range' => 'today']) }}"
                   data-range="today"
                   class="btn sa-range-btn {{ $window['range'] === 'today' ? 'btn-dark' : 'btn-outline-secondary' }}">Today</a>
                <a href="{{ route('super-admin.dashboard', ['range' => '7d']) }}"
                   data-range="7d"
                   class="btn sa-range-btn {{ $window['range'] === '7d' ? 'btn-dark' : 'btn-outline-secondary' }}">Last 7 Days</a>
                <a href="{{ route('super-admin.dashboard', ['range' => '30d']) }}"
                   data-range="30d"
                   class="btn sa-range-btn {{ $window['range'] === '30d' ? 'btn-dark' : 'btn-outline-secondary' }}">Last 30 Days</a>
            </div>

            <form id="saCustomRangeForm" method="GET" action="{{ route('super-admin.dashboard') }}" class="d-flex flex-wrap align-items-center gap-2">
                <input type="hidden" name="range" value="custom">
                <label for="saDateFrom" class="small text-muted fw-semibold mb-0">Custom:</label>
                <input type="date" id="saDateFrom" name="date_from" value="{{ $window['date_from'] }}" class="form-control form-control-sm" style="width: 145px;" aria-label="Start date">
                <span class="small text-muted">to</span>
                <input type="date" id="saDateTo" name="date_to" value="{{ $window['date_to'] }}" class="form-control form-control-sm" style="width: 145px;" aria-label="End date">
                <button type="submit" class="btn btn-sm btn-primary">Apply</button>
            </form>
        </div>

        <div class="sa-skeleton-bar" aria-hidden="true"></div>

        <div id="saFilterErrorAlert" class="alert alert-warning py-2 px-3 small mb-0 {{ $filterError ? '' : 'd-none' }}" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i>
            <span id="saFilterErrorText">{{ $filterError }}</span>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════
         SECTION A — SYSTEM SCORECARDS (6 Cards)
    ══════════════════════════════════════════════════════════════════════ --}}
    <div class="sa-scorecard-grid sa-loading-target" aria-label="System scorecards">
        @foreach($scorecards as $key => $card)
            <a href="{{ $card['route'] }}" class="sa-scorecard" data-scorecard="{{ $key }}">
                <div>
                    <div class="sa-scorecard-top">
                        <span class="sa-scorecard-label">{{ $card['label'] }}</span>
                        <span class="sa-scorecard-icon tone-{{ $card['tone'] }}">
                            <i class="bi {{ $card['icon'] }}"></i>
                        </span>
                    </div>
                    <div class="sa-scorecard-value" data-sc-value="{{ $key }}">{{ $card['display'] }}</div>
                    <div class="sa-scorecard-desc" data-sc-desc="{{ $key }}">{{ $card['description'] }}</div>
                </div>
                <div class="sa-scorecard-trend" data-sc-trend="{{ $key }}">{{ $card['trend'] }}</div>
            </a>
        @endforeach
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════
         SECTION B & SECTION C — SYSTEM USAGE TRENDS + SECURITY ACTIVITY ANALYTICS
    ══════════════════════════════════════════════════════════════════════ --}}
    <div class="row g-3 sa-loading-target">
        {{-- Section B: System Usage Trends --}}
        <div class="col-lg-6">
            <div class="sa-card h-100">
                <div class="sa-card-header">
                    <div>
                        <h2 class="sa-card-title">
                            <i class="bi bi-graph-up-arrow" style="color: var(--sa-teal);"></i>
                            <span>System Usage Trends</span>
                        </h2>
                        <p class="sa-card-sub">Daily Active Users (unique accounts) vs. total successful Login Events</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2 small">
                        <span class="sa-pill sa-pill-neutral">
                            Unique Users: <strong id="saUsageUniqueUsers">{{ number_format($usage['summary']['unique_active_users']) }}</strong>
                        </span>
                        <span class="sa-pill sa-pill-neutral">
                            Logins: <strong id="saUsageTotalLogins">{{ number_format($usage['summary']['total_login_events']) }}</strong>
                        </span>
                    </div>
                </div>
                <div class="sa-card-body">
                    <div class="sa-chart-box">
                        <canvas id="saUsageTrendChart" aria-label="System Usage Trends Chart"></canvas>
                        <div id="saUsageEmptyState" class="sa-empty-chart {{ $usage['has_data'] ? 'd-none' : '' }}">
                            <i class="bi bi-bar-chart fs-4 mb-1"></i>
                            <div>No authentication or user activity recorded for this reporting window.</div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top small text-muted">
                        <span>Peak Daily Active Users: <strong id="saUsagePeakDau">{{ number_format($usage['summary']['peak_daily_active_users']) }}</strong></span>
                        <span>Source: ActivityLog (unique account IDs)</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section C: Security Activity Analytics --}}
        <div class="col-lg-6">
            <div class="sa-card h-100">
                <div class="sa-card-header">
                    <div>
                        <h2 class="sa-card-title">
                            <i class="bi bi-shield-lock" style="color: var(--sa-teal);"></i>
                            <span>Security Activity Analytics</span>
                        </h2>
                        <p class="sa-card-sub">Successful logins, failed authentication attempts, and account lockouts</p>
                    </div>
                    <a href="{{ route('super-admin.audit-vault.index') }}" class="btn btn-sm btn-outline-secondary py-0 px-2">Audit Vault</a>
                </div>
                <div class="sa-card-body">
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <div class="p-2 rounded border" style="background: var(--sa-surface-alt);">
                                <div class="text-muted" style="font-size: 0.7rem;">Successful Logins</div>
                                <div class="fw-bold font-monospace fs-6" style="color: var(--sa-healthy);" id="saSecSuccessTotal">{{ number_format($security['totals']['successful_logins']) }}</div>
                                <div class="text-muted text-truncate" style="font-size: 0.68rem;" id="saSecSuccessDelta">{{ $security['comparisons']['successful_logins']['label'] }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded border" style="background: var(--sa-surface-alt);">
                                <div class="text-muted" style="font-size: 0.7rem;">Failed Logins</div>
                                <div class="fw-bold font-monospace fs-6" style="color: var(--sa-warning);" id="saSecFailedTotal">{{ number_format($security['totals']['failed_logins']) }}</div>
                                <div class="text-muted text-truncate" style="font-size: 0.68rem;" id="saSecFailedDelta">{{ $security['comparisons']['failed_logins']['label'] }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded border" style="background: var(--sa-surface-alt);">
                                <div class="text-muted" style="font-size: 0.7rem;">Account Lockouts</div>
                                <div class="fw-bold font-monospace fs-6" style="color: var(--sa-critical);" id="saSecLockoutsTotal">{{ number_format($security['totals']['account_lockouts']) }}</div>
                                <div class="text-muted text-truncate" style="font-size: 0.68rem;" id="saSecLockoutsDelta">{{ $security['comparisons']['account_lockouts']['label'] }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="sa-chart-box" style="height: 205px;">
                        <canvas id="saSecurityActivityChart" aria-label="Security Activity Analytics Chart"></canvas>
                        <div id="saSecurityEmptyState" class="sa-empty-chart {{ $security['has_data'] ? 'd-none' : '' }}">
                            <i class="bi bi-shield-check fs-4 mb-1"></i>
                            <div>No login or security events recorded for this reporting window.</div>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top small text-muted">
                        Excludes ordinary HTTP application errors. Credentials, passwords, OTP codes, and tokens are never logged or exposed.
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════
         SECTION D — SUBSYSTEM ACTIVITY ANALYTICS (LIS, RIS, PMS, SORS, DNMS)
    ══════════════════════════════════════════════════════════════════════ --}}
    <div class="sa-card sa-loading-target">
        <div class="sa-card-header">
            <div>
                <h2 class="sa-card-title">
                    <i class="bi bi-bar-chart-steps" style="color: var(--sa-teal);"></i>
                    <span>Subsystem Activity Analytics</span>
                </h2>
                <p class="sa-card-sub">Recorded subsystem audit events across LIS, RIS, PMS, SORS, and DNMS (excludes platform/auth events)</p>
            </div>
            <span class="sa-pill sa-pill-neutral">
                Total Subsystem Events: <strong id="saSubsystemTotalEvents">{{ number_format($subActivity['total_events']) }}</strong>
            </span>
        </div>
        <div class="sa-card-body">
            <div class="row g-3 align-items-center">
                <div class="col-lg-7">
                    <div class="sa-chart-box" style="height: 220px;">
                        <canvas id="saSubsystemActivityChart" aria-label="Subsystem Activity Analytics Chart"></canvas>
                        <div id="saSubsystemEmptyState" class="sa-empty-chart {{ $subActivity['has_data'] ? 'd-none' : '' }}">
                            <i class="bi bi-grid-3x3-gap fs-4 mb-1"></i>
                            <div>Zero subsystem audit events recorded in this reporting window.</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Subsystem</th>
                                    <th>Monitoring</th>
                                    <th class="text-end">Recorded Events</th>
                                </tr>
                            </thead>
                            <tbody id="saSubsystemActivityTableBody">
                                @foreach($subActivity['items'] as $item)
                                    <tr>
                                        <td>
                                            <span class="font-monospace fw-bold me-1">{{ $item['code'] }}</span>
                                            <span class="text-muted small">{{ $item['module'] }}</span>
                                        </td>
                                        <td>
                                            <span class="sa-pill {{ $statusBadgeFor($item['health_status']) }}">
                                                {{ $item['health_status'] }}
                                            </span>
                                        </td>
                                        <td class="text-end font-monospace fw-bold">
                                            @if(!$item['monitoring_available'])
                                                <span class="text-muted">Unknown</span>
                                            @else
                                                {{ number_format($item['events_count']) }}
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="small text-muted mt-2">{{ $subActivity['source'] }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════
         SECTION E — SUBSYSTEM HEALTH MONITORING (5 Dedicated Cards)
    ══════════════════════════════════════════════════════════════════════ --}}
    <div class="sa-card">
        <div class="sa-card-header">
            <div>
                <h2 class="sa-card-title">
                    <i class="bi bi-heart-pulse" style="color: var(--sa-teal);"></i>
                    <span>Subsystem Health Monitoring</span>
                </h2>
                <p class="sa-card-sub">
                    Cached health probe snapshot ({{ $subHealth['collected_at'] ?? 'Pending check' }}) ·
                    {{ $subHealth['summary']['operational'] }}/{{ $subHealth['summary']['total'] }} Operational
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form method="POST" action="{{ route('super-admin.monitoring.subsystems.refresh') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-arrow-clockwise me-1"></i>Run Health Check
                    </button>
                </form>
                <a href="{{ route('super-admin.monitoring.subsystems') }}" class="btn btn-sm btn-outline-secondary">Full Monitor</a>
            </div>
        </div>
        <div class="sa-card-body">
            <div class="sa-subsystem-grid">
                @foreach($subHealth['cards'] as $sub)
                    <div class="sa-sub-card">
                        <div>
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <span class="badge bg-dark font-monospace">{{ $sub['code'] }}</span>
                                <span class="sa-pill {{ $statusBadgeFor($sub['status']) }}">{{ $sub['status'] }}</span>
                            </div>
                            <div class="fw-bold small mb-2" style="color: var(--sa-text);">{{ $sub['name'] }}</div>

                            <div class="d-flex flex-column gap-1">
                                <div class="sa-kv-line">
                                    <span>Last Success</span>
                                    <span class="font-monospace">{{ $sub['last_successful_check'] ?? 'Not recorded' }}</span>
                                </div>
                                <div class="sa-kv-line">
                                    <span>Last Check</span>
                                    <span class="font-monospace">{{ $sub['last_health_check'] ?? 'Not recorded' }}</span>
                                </div>
                                <div class="sa-kv-line">
                                    <span>Recent Errors</span>
                                    <span class="font-monospace {{ $sub['recent_errors_count'] > 0 ? 'text-danger' : '' }}">
                                        {{ $sub['recent_errors_count'] }}
                                    </span>
                                </div>
                                <div class="sa-kv-line">
                                    <span>Availability</span>
                                    <span class="font-monospace">
                                        {{ $sub['availability_pct'] !== null ? number_format($sub['availability_pct'], 1) . '% (' . $sub['checks_in_window'] . ')' : 'No checks' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 border-top" style="font-size: 0.7rem; color: var(--sa-muted);">
                            @if($sub['latest_error_message'])
                                <div class="text-danger mb-1"><i class="bi bi-exclamation-circle me-1"></i>{{ \Illuminate\Support\Str::limit($sub['latest_error_message'], 85) }}</div>
                            @endif
                            <div>{{ $sub['monitoring_note'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════
         SECTION F — PERFORMANCE ANALYTICS
    ══════════════════════════════════════════════════════════════════════ --}}
    <div class="sa-card">
        <div class="sa-card-header">
            <div>
                <h2 class="sa-card-title">
                    <i class="bi bi-speedometer" style="color: var(--sa-teal);"></i>
                    <span>Performance Analytics</span>
                </h2>
                <p class="sa-card-sub">Real application HTTP telemetry (24h), database connectivity, queue health, and host runtime metrics</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('super-admin.monitoring.performance') }}" class="btn btn-sm btn-outline-secondary py-0 px-2">Performance Details</a>
                <a href="{{ route('super-admin.monitoring.database') }}" class="btn btn-sm btn-outline-secondary py-0 px-2">Database Monitor</a>
            </div>
        </div>
        <div class="sa-card-body">
            <div class="sa-perf-grid mb-3">
                {{-- 1. Average Application Response Time --}}
                <div class="sa-perf-tile">
                    <div class="small text-muted fw-semibold">Avg Response Time</div>
                    <div class="fs-5 fw-bold font-monospace mt-1" style="color: var(--sa-text);">
                        {{ $performance['http']['avg_response_ms'] !== null ? $performance['http']['avg_response_ms'] . ' ms' : 'No data' }}
                    </div>
                    <div class="text-muted" style="font-size: 0.72rem;">
                        {{ number_format($performance['http']['request_count']) }} tracked requests (24h)
                    </div>
                </div>

                {{-- 2. Application Error Rate --}}
                <div class="sa-perf-tile">
                    <div class="small text-muted fw-semibold">Application Error Rate</div>
                    <div class="fs-5 fw-bold font-monospace mt-1" style="color: {{ ($performance['http']['error_5xx_count'] ?? 0) > 0 ? 'var(--sa-critical)' : 'var(--sa-text)' }};">
                        {{ $performance['http']['error_rate_pct'] !== null ? number_format($performance['http']['error_rate_pct'], 2) . '%' : 'No data' }}
                    </div>
                    <div class="text-muted" style="font-size: 0.72rem;">
                        4xx: {{ $performance['http']['error_4xx_count'] }} · 5xx: {{ $performance['http']['error_5xx_count'] }}
                    </div>
                </div>

                {{-- 3. Database Connectivity --}}
                <div class="sa-perf-tile">
                    <div class="small text-muted fw-semibold">Database Connectivity</div>
                    <div class="mt-1">
                        <span class="sa-pill {{ $statusBadgeFor($performance['database']['status']) }}">
                            {{ $performance['database']['status'] }}
                        </span>
                    </div>
                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                        Latency: {{ $performance['database']['latency_ms'] !== null ? $performance['database']['latency_ms'] . ' ms' : 'Unavailable' }}
                        @if($performance['database']['active_connections'] !== null)
                            · {{ $performance['database']['active_connections'] }} conns
                        @endif
                    </div>
                </div>

                {{-- 4. Queue / Background Job Health --}}
                <div class="sa-perf-tile">
                    <div class="small text-muted fw-semibold">Queue / Job Health</div>
                    <div class="fs-6 fw-bold font-monospace mt-1" style="color: var(--sa-text);">
                        {{ strtoupper($performance['queue']['driver']) }}
                    </div>
                    <div class="text-muted" style="font-size: 0.72rem;">
                        Pending: {{ $performance['queue']['pending_jobs'] ?? 'N/A' }} · Failed: {{ $performance['queue']['failed_jobs'] ?? 'N/A' }}
                    </div>
                </div>

                {{-- 5. Server Resource Usage (Honest Host Telemetry) --}}
                <div class="sa-perf-tile">
                    <div class="small text-muted fw-semibold">Server Resources</div>
                    <div class="small mt-1" style="color: var(--sa-text);">
                        <div>PHP Mem: <strong class="font-monospace">{{ $performance['resources']['memory']['used_mb'] ?? '—' }} MB</strong></div>
                        <div>Disk: <strong class="font-monospace">{{ $performance['resources']['storage']['available'] ? $performance['resources']['storage']['percent'] . '% used' : 'Unavailable' }}</strong></div>
                        <div>CPU: <strong class="font-monospace">{{ $performance['resources']['cpu']['available'] ? 'Load ' . $performance['resources']['cpu']['load_1m'] : 'Unavailable' }}</strong></div>
                    </div>
                </div>
            </div>

            <div class="sa-chart-box" style="height: 200px;">
                <canvas id="saPerformanceTrendChart" aria-label="12-Hour Application Response Time Chart"></canvas>
                <div id="saPerfEmptyState" class="sa-empty-chart {{ $performance['http']['has_data'] ? 'd-none' : '' }}">
                    <i class="bi bi-speedometer2 fs-4 mb-1"></i>
                    <div>No HTTP request telemetry recorded in the last 24 hours yet.</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════
         SECTION G — BACKUP & RECOVERY STATUS
    ══════════════════════════════════════════════════════════════════════ --}}
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="sa-card h-100">
                <div class="sa-card-header">
                    <div>
                        <h2 class="sa-card-title">
                            <i class="bi bi-database-down" style="color: var(--sa-teal);"></i>
                            <span>Backup &amp; Recovery Status</span>
                        </h2>
                        <p class="sa-card-sub">Schedule: {{ $backup['schedule_summary'] }} · Total Runs: {{ number_format($backup['total_runs']) }} · Failed: {{ number_format($backup['failed_count']) }}</p>
                    </div>
                    <a href="{{ route('super-admin.backup.index') }}" class="btn btn-sm btn-outline-primary py-0 px-2">Manage Backups</a>
                </div>
                <div class="sa-card-body">
                    @if($backup['latest'])
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 rounded border mb-3" style="background: var(--sa-surface-alt);">
                            <div class="d-flex align-items-center gap-3">
                                <span class="sa-pill {{ $statusBadgeFor($backup['latest']['status']) }}">
                                    {{ strtoupper($backup['latest']['status']) }}
                                </span>
                                <div class="small">
                                    <div class="fw-bold" style="color: var(--sa-text);">
                                        Latest Backup Run #{{ $backup['latest']['id'] }}
                                        ({{ ucfirst($backup['latest']['trigger_type']) }} · {{ $backup['latest']['formatted_size'] }})
                                    </div>
                                    <div class="text-muted">
                                        Completed: {{ $backup['latest']['finished_at_display'] ?? 'In progress' }} ·
                                        Integrity: <strong>{{ ucfirst($backup['latest']['verification_status']) }}</strong> ·
                                        {{ $backup['latest']['is_encrypted'] ? 'Encrypted' : 'Unencrypted' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="p-3 rounded border mb-3 text-center text-muted small" style="background: var(--sa-surface-alt);">
                            <i class="bi bi-database-exclamation fs-4 d-block mb-1"></i>
                            No backup runs recorded yet. Visit Backup &amp; Recovery to initiate or schedule verified backups.
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Run</th>
                                    <th>Trigger</th>
                                    <th>Result</th>
                                    <th>Integrity</th>
                                    <th>Size</th>
                                    <th class="text-end">Completed</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($backup['history'] as $run)
                                    <tr>
                                        <td class="font-monospace fw-semibold">#{{ $run['id'] }}</td>
                                        <td class="text-capitalize">{{ $run['trigger_type'] }}</td>
                                        <td><span class="sa-pill {{ $statusBadgeFor($run['status']) }}">{{ ucfirst($run['status']) }}</span></td>
                                        <td class="text-capitalize">{{ $run['verification_status'] }}</td>
                                        <td class="font-monospace">{{ $run['formatted_size'] }}</td>
                                        <td class="text-end font-monospace text-muted">{{ $run['finished_at_display'] ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-3 text-muted">No backup history available.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="sa-card h-100">
                <div class="sa-card-header">
                    <div>
                        <h2 class="sa-card-title">
                            <i class="bi bi-arrow-counterclockwise" style="color: var(--sa-teal);"></i>
                            <span>Recovery History &amp; Failed Backups</span>
                        </h2>
                        <p class="sa-card-sub">Recorded restoration audits and failed backup runs (read-only view)</p>
                    </div>
                </div>
                <div class="sa-card-body">
                    <div class="small fw-semibold text-muted text-uppercase mb-2">Recovery Activity</div>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Restore</th>
                                    <th>Backup</th>
                                    <th>Status</th>
                                    <th class="text-end">Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($backup['recoveries'] as $rec)
                                    <tr>
                                        <td class="font-monospace">#{{ $rec['id'] }}</td>
                                        <td class="font-monospace">Run #{{ $rec['backup_run_id'] }}</td>
                                        <td><span class="sa-pill {{ $statusBadgeFor($rec['status']) }}">{{ ucfirst($rec['status']) }}</span></td>
                                        <td class="text-end font-monospace text-muted">{{ $rec['timestamp'] ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-3 text-muted">No recovery operations recorded.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="small fw-semibold text-muted text-uppercase mb-2">Recent Failed Backups ({{ $backup['failed_count'] }})</div>
                    @forelse($backup['failed_runs'] as $fail)
                        <div class="p-2 rounded border mb-2 small" style="background: var(--sa-critical-bg); border-color: var(--sa-critical-border) !important;">
                            <div class="d-flex justify-content-between">
                                <strong style="color: var(--sa-critical);">Run #{{ $fail['id'] }}</strong>
                                <span class="font-monospace text-muted">{{ $fail['finished_at_display'] ?? '—' }}</span>
                            </div>
                            <div class="text-muted mt-1">{{ $fail['error_summary'] ?? 'Backup execution failed.' }}</div>
                        </div>
                    @empty
                        <div class="p-2 rounded border small text-muted" style="background: var(--sa-surface-alt);">
                            <i class="bi bi-check-circle me-1" style="color: var(--sa-healthy);"></i>No failed backup records.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════
         SECTION H — RECENT SYSTEM ACTIVITIES (Compact Platform Event Table)
    ══════════════════════════════════════════════════════════════════════ --}}
    <div class="sa-card">
        <div class="sa-card-header">
            <div>
                <h2 class="sa-card-title">
                    <i class="bi bi-journal-text" style="color: var(--sa-teal);"></i>
                    <span>Recent System Activities</span>
                </h2>
                <p class="sa-card-sub">Platform authentication, security, account governance, RBAC, settings, and backup events (non-clinical)</p>
            </div>
            <a href="{{ route('super-admin.audit-vault.index') }}" class="btn btn-sm btn-outline-secondary py-0 px-2">View Full Audit Logs</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">Date &amp; Time</th>
                        <th>Account</th>
                        <th>Action</th>
                        <th>Affected Resource</th>
                        <th class="pe-3 text-end">Result</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activities as $act)
                        <tr>
                            <td class="ps-3 font-monospace text-muted text-nowrap">{{ $act['timestamp'] ?? '—' }}</td>
                            <td>
                                <div class="fw-semibold">{{ $act['account_name'] }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $act['account_role'] }}</div>
                            </td>
                            <td class="fw-semibold">{{ $act['action'] }}</td>
                            <td class="text-muted">{{ $act['affected_resource'] }}</td>
                            <td class="pe-3 text-end">
                                <span class="sa-pill {{ $statusBadgeFor($act['result']) }}">{{ $act['result'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No platform system activities recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Initial Chart Payloads (Strictly Aggregated Non-Sensitive Telemetry) --}}
<script type="application/json" id="sa-usage-payload">@json($usage)</script>
<script type="application/json" id="sa-security-payload">@json($security)</script>
<script type="application/json" id="sa-subsystem-payload">@json($subActivity)</script>
<script type="application/json" id="sa-performance-payload">@json($performance['http'])</script>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    const root = document.getElementById('saDashboardRoot');
    if (!root) return;

    let usageChart = null;
    let securityChart = null;
    let subsystemChart = null;
    let perfChart = null;

    const palette = {
        teal: '#0f766e',
        tealSoft: 'rgba(15, 118, 110, 0.14)',
        navy: '#1e3a5f',
        navySoft: 'rgba(30, 58, 95, 0.12)',
        healthy: '#15803d',
        warning: '#b45309',
        critical: '#b91c1c',
        slate: '#475569'
    };

    function getChartTextColor() {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark'
            || document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return isDark ? '#94a3b8' : '#475569';
    }

    function getChartGridColor() {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark'
            || document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(15, 23, 42, 0.07)';
    }

    function baseOptions() {
        const textColor = getChartTextColor();
        const gridColor = getChartGridColor();
        return {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { color: textColor, boxWidth: 12, font: { size: 11 } }
                },
                tooltip: {
                    backgroundColor: '#0f172a',
                    titleColor: '#f8fafc',
                    bodyColor: '#e2e8f0',
                    padding: 10,
                    cornerRadius: 6
                }
            },
            scales: {
                x: {
                    ticks: { color: textColor, maxRotation: 0, autoSkip: true, font: { size: 11 } },
                    grid: { display: false }
                },
                y: {
                    beginAtZero: true,
                    ticks: { color: textColor, precision: 0, font: { size: 11 } },
                    grid: { color: gridColor }
                }
            }
        };
    }

    function renderUsageChart(usage) {
        const emptyEl = document.getElementById('saUsageEmptyState');
        const ctx = document.getElementById('saUsageTrendChart');
        if (!ctx || typeof Chart === 'undefined') return;

        if (usageChart) { usageChart.destroy(); usageChart = null; }

        if (!usage || !usage.has_data) {
            emptyEl?.classList.remove('d-none');
            return;
        }
        emptyEl?.classList.add('d-none');

        const series = usage.series || [];
        usageChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: series.map(d => d.label),
                datasets: [
                    {
                        label: 'Daily Active Users (Unique)',
                        data: series.map(d => d.daily_active_users),
                        borderColor: palette.teal,
                        backgroundColor: palette.tealSoft,
                        fill: true,
                        tension: 0.3,
                        borderWidth: 2,
                        pointRadius: 3
                    },
                    {
                        label: 'Successful Login Events',
                        data: series.map(d => d.login_events),
                        borderColor: palette.navy,
                        backgroundColor: palette.navySoft,
                        fill: false,
                        tension: 0.3,
                        borderWidth: 2,
                        pointRadius: 3
                    }
                ]
            },
            options: baseOptions()
        });
    }

    function renderSecurityChart(sec) {
        const emptyEl = document.getElementById('saSecurityEmptyState');
        const ctx = document.getElementById('saSecurityActivityChart');
        if (!ctx || typeof Chart === 'undefined') return;

        if (securityChart) { securityChart.destroy(); securityChart = null; }

        if (!sec || !sec.has_data) {
            emptyEl?.classList.remove('d-none');
            return;
        }
        emptyEl?.classList.add('d-none');

        const series = sec.series || [];
        securityChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: series.map(d => d.label),
                datasets: [
                    {
                        label: 'Successful Logins',
                        data: series.map(d => d.successful_logins),
                        backgroundColor: palette.healthy,
                        borderRadius: 4
                    },
                    {
                        label: 'Failed Logins',
                        data: series.map(d => d.failed_logins),
                        backgroundColor: palette.warning,
                        borderRadius: 4
                    },
                    {
                        label: 'Account Lockouts',
                        data: series.map(d => d.account_lockouts),
                        backgroundColor: palette.critical,
                        borderRadius: 4
                    }
                ]
            },
            options: baseOptions()
        });
    }

    function renderSubsystemChart(sub) {
        const emptyEl = document.getElementById('saSubsystemEmptyState');
        const ctx = document.getElementById('saSubsystemActivityChart');
        if (!ctx || typeof Chart === 'undefined') return;

        if (subsystemChart) { subsystemChart.destroy(); subsystemChart = null; }

        if (!sub || !sub.has_data) {
            emptyEl?.classList.remove('d-none');
            return;
        }
        emptyEl?.classList.add('d-none');

        const items = sub.items || [];
        subsystemChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: items.map(i => i.code),
                datasets: [{
                    label: 'Recorded Subsystem Events',
                    data: items.map(i => i.events_count),
                    backgroundColor: [palette.teal, '#1e40af', '#334155', '#0f766e', '#475569'],
                    borderRadius: 6
                }]
            },
            options: Object.assign(baseOptions(), {
                plugins: { legend: { display: false } }
            })
        });
    }

    function renderPerformanceChart(httpData) {
        const emptyEl = document.getElementById('saPerfEmptyState');
        const ctx = document.getElementById('saPerformanceTrendChart');
        if (!ctx || typeof Chart === 'undefined') return;

        if (perfChart) { perfChart.destroy(); perfChart = null; }

        if (!httpData || !httpData.has_data || !(httpData.hourly_trend || []).length) {
            emptyEl?.classList.remove('d-none');
            return;
        }
        emptyEl?.classList.add('d-none');

        const trend = httpData.hourly_trend;
        perfChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: trend.map(t => t.label),
                datasets: [
                    {
                        label: 'Avg Response Time (ms)',
                        data: trend.map(t => t.avg_ms),
                        borderColor: palette.teal,
                        backgroundColor: palette.tealSoft,
                        fill: true,
                        tension: 0.3,
                        borderWidth: 2
                    },
                    {
                        label: 'Requests',
                        data: trend.map(t => t.hits),
                        borderColor: palette.slate,
                        fill: false,
                        tension: 0.3,
                        borderWidth: 1.5,
                        borderDash: [4, 4]
                    }
                ]
            },
            options: baseOptions()
        });
    }

    // Initial render from SSR JSON payloads
    const initialUsage = JSON.parse(document.getElementById('sa-usage-payload')?.textContent || '{}');
    const initialSec   = JSON.parse(document.getElementById('sa-security-payload')?.textContent || '{}');
    const initialSub   = JSON.parse(document.getElementById('sa-subsystem-payload')?.textContent || '{}');
    const initialPerf  = JSON.parse(document.getElementById('sa-performance-payload')?.textContent || '{}');

    renderUsageChart(initialUsage);
    renderSecurityChart(initialSec);
    renderSubsystemChart(initialSub);
    renderPerformanceChart(initialPerf);

    // Progressive-enhancement async date filtering with skeleton state
    function applyAnalyticsResponse(data) {
        if (!data || !data.window) return;

        document.getElementById('saWindowLabel').textContent = data.window.label;
        document.getElementById('saGeneratedAt').textContent = data.generated_at;
        document.getElementById('saDateFrom').value = data.window.date_from;
        document.getElementById('saDateTo').value = data.window.date_to;

        document.querySelectorAll('.sa-range-btn').forEach(btn => {
            const active = btn.getAttribute('data-range') === data.window.range;
            btn.classList.toggle('btn-dark', active);
            btn.classList.toggle('btn-outline-secondary', !active);
        });

        // Update Scorecards
        Object.entries(data.scorecards || {}).forEach(([key, card]) => {
            const v = document.querySelector(`[data-sc-value="${key}"]`);
            const d = document.querySelector(`[data-sc-desc="${key}"]`);
            const t = document.querySelector(`[data-sc-trend="${key}"]`);
            if (v) v.textContent = card.display;
            if (d) d.textContent = card.description;
            if (t) t.textContent = card.trend;
        });

        // Update Usage summary & chart
        document.getElementById('saUsageUniqueUsers').textContent = Number(data.usageTrends.summary.unique_active_users).toLocaleString();
        document.getElementById('saUsageTotalLogins').textContent = Number(data.usageTrends.summary.total_login_events).toLocaleString();
        document.getElementById('saUsagePeakDau').textContent     = Number(data.usageTrends.summary.peak_daily_active_users).toLocaleString();
        renderUsageChart(data.usageTrends);

        // Update Security summary & chart
        document.getElementById('saSecSuccessTotal').textContent  = Number(data.securityAnalytics.totals.successful_logins).toLocaleString();
        document.getElementById('saSecFailedTotal').textContent   = Number(data.securityAnalytics.totals.failed_logins).toLocaleString();
        document.getElementById('saSecLockoutsTotal').textContent = Number(data.securityAnalytics.totals.account_lockouts).toLocaleString();
        document.getElementById('saSecSuccessDelta').textContent  = data.securityAnalytics.comparisons.successful_logins.label;
        document.getElementById('saSecFailedDelta').textContent   = data.securityAnalytics.comparisons.failed_logins.label;
        document.getElementById('saSecLockoutsDelta').textContent = data.securityAnalytics.comparisons.account_lockouts.label;
        renderSecurityChart(data.securityAnalytics);

        // Update Subsystem Activity table & chart
        document.getElementById('saSubsystemTotalEvents').textContent = Number(data.subsystemActivity.total_events).toLocaleString();
        const tbody = document.getElementById('saSubsystemActivityTableBody');
        if (tbody) {
            tbody.innerHTML = (data.subsystemActivity.items || []).map(item => {
                const badgeClass = item.health_status === 'Operational' ? 'sa-pill-healthy'
                    : (item.health_status === 'Degraded' ? 'sa-pill-warning'
                    : (item.health_status === 'Unavailable' ? 'sa-pill-critical' : 'sa-pill-neutral'));
                const countCell = item.monitoring_available ? Number(item.events_count).toLocaleString() : '<span class="text-muted">Unknown</span>';
                return `<tr>
                    <td><span class="font-monospace fw-bold me-1">${item.code}</span><span class="text-muted small">${item.module}</span></td>
                    <td><span class="sa-pill ${badgeClass}">${item.health_status}</span></td>
                    <td class="text-end font-monospace fw-bold">${countCell}</td>
                </tr>`;
            }).join('');
        }
        renderSubsystemChart(data.subsystemActivity);
    }

    async function loadFilteredAnalytics(params) {
        const errorBox = document.getElementById('saFilterErrorAlert');
        const errorText = document.getElementById('saFilterErrorText');
        const url = new URL(root.getAttribute('data-analytics-url'), window.location.origin);
        Object.entries(params).forEach(([k, v]) => { if (v) url.searchParams.set(k, v); });

        root.classList.add('is-loading');
        errorBox?.classList.add('d-none');

        try {
            const resp = await fetch(url.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const payload = await resp.json();
            if (!resp.ok) {
                errorText.textContent = payload.message || 'Invalid date filter selection.';
                errorBox?.classList.remove('d-none');
                return;
            }
            applyAnalyticsResponse(payload);
            const browserUrl = new URL(window.location.href);
            browserUrl.search = url.search;
            window.history.replaceState({}, '', browserUrl.toString());
        } catch (err) {
            errorText.textContent = 'Unable to refresh analytics. Please try reloading the page.';
            errorBox?.classList.remove('d-none');
        } finally {
            root.classList.remove('is-loading');
        }
    }

    document.querySelectorAll('.sa-range-btn').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            loadFilteredAnalytics({ range: this.getAttribute('data-range') });
        });
    });

    const customForm = document.getElementById('saCustomRangeForm');
    if (customForm) {
        customForm.addEventListener('submit', function (e) {
            e.preventDefault();
            loadFilteredAnalytics({
                range: 'custom',
                date_from: document.getElementById('saDateFrom')?.value || '',
                date_to: document.getElementById('saDateTo')?.value || ''
            });
        });
    }
})();
</script>
@endpush
