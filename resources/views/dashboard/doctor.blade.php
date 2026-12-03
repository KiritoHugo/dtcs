@extends('layouts.app')
@section('title', 'Doctor Dashboard')
@section('page-title', 'Doctor Clinical Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item active">Doctor Dashboard</li>
@endsection

@push('styles')
<style>
    /* ══════════════════════════════════════════════════════════════════
       DTCS HIMS — MODERN DOCTOR CLINICAL DASHBOARD UI
       Aligned with Pharmacy Dashboard & Sales Records Design System
    ══════════════════════════════════════════════════════════════════ */
    .doc-dash {
        --dd-surface: #ffffff;
        --dd-surface-muted: #f8fafc;
        --dd-border: #e5edf5;
        --dd-border-strong: #d5e0ec;
        --dd-ink: #0f172a;
        --dd-ink-secondary: #334155;
        --dd-muted: #64748b;
        --dd-blue: #1d6feb;
        --dd-blue-hover: #155bc6;
        --dd-blue-soft: #eff6ff;
        --dd-blue-border: #bfdbfe;
        --dd-teal: #087c73;
        --dd-green: #15803d;
        --dd-amber: #b45309;
        --dd-purple: #6d28d9;
        --dd-red: #dc2626;
        --dd-radius: 14px;
        --dd-radius-sm: 10px;
        --dd-shadow: 0 3px 14px rgba(15, 23, 42, 0.045);

        color: var(--dd-ink);
        display: flex;
        flex-direction: column;
        gap: 16px;
        max-width: 100%;
        min-width: 0;
    }

    html[data-theme="dark"] .doc-dash,
    html[data-bs-theme="dark"] .doc-dash {
        --dd-surface: #111827;
        --dd-surface-muted: #1e293b;
        --dd-border: #283548;
        --dd-border-strong: #3b4c63;
        --dd-ink: #f8fafc;
        --dd-ink-secondary: #cbd5e1;
        --dd-muted: #94a3b8;
        --dd-blue: #60a5fa;
        --dd-blue-hover: #3b82f6;
        --dd-blue-soft: rgba(59, 130, 246, 0.16);
        --dd-blue-border: rgba(96, 165, 250, 0.3);
        --dd-shadow: 0 4px 16px rgba(0, 0, 0, 0.25);
    }

    /* ── 1. Page Header Bar (Sales Records Style) ── */
    .doc-dash .dd-top-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .doc-dash .dd-top-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .doc-dash .dd-top-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.22);
    }

    .doc-dash .dd-top-title {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--dd-ink);
        margin: 0;
        line-height: 1.2;
        letter-spacing: -0.015em;
    }

    .doc-dash .dd-top-sub {
        font-size: 0.8125rem;
        color: var(--dd-muted);
        margin: 3px 0 0 0;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .doc-dash .dd-top-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .doc-dash .dd-btn-outline {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 36px;
        padding: 0 14px;
        border-radius: 9px;
        background: var(--dd-surface);
        border: 1px solid var(--dd-border-strong);
        color: var(--dd-ink-secondary);
        font-size: 0.8125rem;
        font-weight: 600;
        text-decoration: none;
        box-shadow: var(--dd-shadow);
        transition: border-color 0.15s ease, color 0.15s ease, background-color 0.15s ease;
    }

    .doc-dash .dd-btn-outline:hover {
        border-color: var(--dd-blue);
        color: var(--dd-blue);
        background: var(--dd-blue-soft);
    }

    .doc-dash .dd-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 36px;
        padding: 0 15px;
        border-radius: 9px;
        background: #1d6feb;
        border: 1px solid #1d6feb;
        color: #ffffff !important;
        font-size: 0.8125rem;
        font-weight: 600;
        text-decoration: none;
        box-shadow: 0 3px 10px rgba(29, 111, 235, 0.22);
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .doc-dash .dd-btn-primary:hover {
        background: #155bc6;
        border-color: #155bc6;
    }

    /* ── 2. 6-Column Pastel KPI Cards (Pharmacy Dashboard Style) ── */
    .doc-dash .dd-kpi-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 12px;
    }

    .doc-dash .dd-kpi-card {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 14px 15px;
        border-radius: 13px;
        border: 1px solid var(--dd-border);
        background: var(--dd-surface);
        text-decoration: none;
        box-shadow: var(--dd-shadow);
        transition: transform 0.16s ease, box-shadow 0.16s ease;
        min-width: 0;
        position: relative;
        overflow: hidden;
    }

    .doc-dash .dd-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
    }

    .doc-dash .dd-kpi-card.tone-blue {
        background: linear-gradient(155deg, #ffffff 35%, #eaf3ff 100%);
        border-color: #dceafe;
    }
    .doc-dash .dd-kpi-card.tone-green {
        background: linear-gradient(155deg, #ffffff 35%, #e8fbf0 100%);
        border-color: #d1fae5;
    }
    .doc-dash .dd-kpi-card.tone-purple {
        background: linear-gradient(155deg, #ffffff 35%, #f3ecff 100%);
        border-color: #e9d5ff;
    }
    .doc-dash .dd-kpi-card.tone-cyan {
        background: linear-gradient(155deg, #ffffff 35%, #e6faf8 100%);
        border-color: #ccfbf1;
    }
    .doc-dash .dd-kpi-card.tone-amber {
        background: linear-gradient(155deg, #ffffff 35%, #fff5e3 100%);
        border-color: #fde68a;
    }
    .doc-dash .dd-kpi-card.tone-red {
        background: linear-gradient(155deg, #ffffff 35%, #ffebee 100%);
        border-color: #fecdd3;
    }

    html[data-theme="dark"] .doc-dash .dd-kpi-card.tone-blue,
    html[data-bs-theme="dark"] .doc-dash .dd-kpi-card.tone-blue,
    html[data-theme="dark"] .doc-dash .dd-kpi-card.tone-green,
    html[data-bs-theme="dark"] .doc-dash .dd-kpi-card.tone-green,
    html[data-theme="dark"] .doc-dash .dd-kpi-card.tone-purple,
    html[data-bs-theme="dark"] .doc-dash .dd-kpi-card.tone-purple,
    html[data-theme="dark"] .doc-dash .dd-kpi-card.tone-cyan,
    html[data-bs-theme="dark"] .doc-dash .dd-kpi-card.tone-cyan,
    html[data-theme="dark"] .doc-dash .dd-kpi-card.tone-amber,
    html[data-bs-theme="dark"] .doc-dash .dd-kpi-card.tone-amber,
    html[data-theme="dark"] .doc-dash .dd-kpi-card.tone-red,
    html[data-bs-theme="dark"] .doc-dash .dd-kpi-card.tone-red {
        background: var(--dd-surface);
        border-color: var(--dd-border);
    }

    .doc-dash .dd-kpi-icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        margin-bottom: 10px;
    }

    .doc-dash .dd-kpi-icon.tone-blue   { background: #dbeafe; color: #1d4ed8; }
    .doc-dash .dd-kpi-icon.tone-green  { background: #dcfce7; color: #15803d; }
    .doc-dash .dd-kpi-icon.tone-purple { background: #ede9fe; color: #6d28d9; }
    .doc-dash .dd-kpi-icon.tone-cyan   { background: #ccfbf1; color: #0f766e; }
    .doc-dash .dd-kpi-icon.tone-amber  { background: #fef3c7; color: #b45309; }
    .doc-dash .dd-kpi-icon.tone-red    { background: #fee2e2; color: #dc2626; }

    .doc-dash .dd-kpi-label {
        font-size: 0.675rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--dd-muted);
        line-height: 1.25;
        margin-bottom: 4px;
    }

    .doc-dash .dd-kpi-value {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.45rem;
        font-weight: 700;
        color: var(--dd-ink);
        line-height: 1.15;
        margin-bottom: 8px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .doc-dash .dd-kpi-link {
        font-size: 0.72rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        line-height: 1.3;
    }

    .doc-dash .dd-kpi-link.tone-blue   { color: #1d4ed8; }
    .doc-dash .dd-kpi-link.tone-green  { color: #15803d; }
    .doc-dash .dd-kpi-link.tone-purple { color: #6d28d9; }
    .doc-dash .dd-kpi-link.tone-cyan   { color: #0f766e; }
    .doc-dash .dd-kpi-link.tone-amber  { color: #b45309; }
    .doc-dash .dd-kpi-link.tone-red    { color: #dc2626; }

    html[data-theme="dark"] .doc-dash .dd-kpi-link.tone-blue   { color: #60a5fa; }
    html[data-theme="dark"] .doc-dash .dd-kpi-link.tone-green  { color: #4ade80; }
    html[data-theme="dark"] .doc-dash .dd-kpi-link.tone-purple { color: #a78bfa; }
    html[data-theme="dark"] .doc-dash .dd-kpi-link.tone-cyan   { color: #2dd4bf; }
    html[data-theme="dark"] .doc-dash .dd-kpi-link.tone-amber  { color: #fbbf24; }
    html[data-theme="dark"] .doc-dash .dd-kpi-link.tone-red    { color: #f87171; }

    /* ── 3. White Surface Cards ── */
    .doc-dash .dd-card {
        background: var(--dd-surface);
        border: 1px solid var(--dd-border);
        border-radius: var(--dd-radius);
        box-shadow: var(--dd-shadow);
        overflow: hidden;
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .doc-dash .dd-card-header {
        padding: 14px 18px;
        border-bottom: 1px solid var(--dd-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: var(--dd-surface);
    }

    .doc-dash .dd-card-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.9375rem;
        font-weight: 700;
        color: var(--dd-ink);
        margin: 0;
    }

    .doc-dash .dd-card-title i {
        color: var(--dd-blue);
        font-size: 1rem;
    }

    .doc-dash .dd-card-title.is-danger i {
        color: #dc2626;
    }

    .doc-dash .dd-card-title.is-amber i {
        color: #d97706;
    }

    .doc-dash .dd-card-title.is-green i {
        color: #16a34a;
    }

    .doc-dash .dd-card-title.is-cyan i {
        color: #0891b2;
    }

    .doc-dash .dd-card-sub {
        font-size: 0.77rem;
        color: var(--dd-muted);
        margin: 2px 0 0 0;
    }

    .doc-dash .dd-card-footer {
        padding: 10px 18px;
        border-top: 1px solid var(--dd-border);
        background: var(--dd-surface-muted);
        text-align: center;
    }

    .doc-dash .dd-link-more {
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--dd-blue);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }

    .doc-dash .dd-link-more:hover {
        text-decoration: underline;
    }

    /* ── Section Heading (Matches Pharmacy Stock Directory) ── */
    .doc-dash .dd-section-head {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 8px;
    }

    .doc-dash .dd-section-title {
        font-size: 0.875rem;
        font-weight: 700;
        color: var(--dd-ink);
        margin: 0;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .doc-dash .dd-section-sub {
        font-size: 0.76rem;
        color: var(--dd-muted);
        margin: 0;
    }

    /* ── Pills & Status Badges ── */
    .doc-dash .dd-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .doc-dash .dd-pill-red    { background: #fee2e2; color: #b91c1c; }
    .doc-dash .dd-pill-amber  { background: #fef3c7; color: #b45309; }
    .doc-dash .dd-pill-green  { background: #dcfce7; color: #15803d; }
    .doc-dash .dd-pill-blue   { background: #dbeafe; color: #1d4ed8; }
    .doc-dash .dd-pill-purple { background: #ede9fe; color: #6d28d9; }
    .doc-dash .dd-pill-cyan   { background: #cffafe; color: #0e7490; }
    .doc-dash .dd-pill-muted  { background: var(--dd-surface-muted); color: var(--dd-muted); border: 1px solid var(--dd-border); }

    html[data-theme="dark"] .doc-dash .dd-pill-red    { background: rgba(239, 68, 68, 0.18); color: #fca5a5; }
    html[data-theme="dark"] .doc-dash .dd-pill-amber  { background: rgba(245, 158, 11, 0.18); color: #fcd34d; }
    html[data-theme="dark"] .doc-dash .dd-pill-green  { background: rgba(34, 197, 94, 0.18); color: #86efac; }
    html[data-theme="dark"] .doc-dash .dd-pill-blue   { background: rgba(59, 130, 246, 0.18); color: #93c5fd; }
    html[data-theme="dark"] .doc-dash .dd-pill-purple { background: rgba(139, 92, 246, 0.18); color: #c4b5fd; }
    html[data-theme="dark"] .doc-dash .dd-pill-cyan   { background: rgba(6, 182, 212, 0.18); color: #67e8f9; }

    /* ── Feed Items & Action Pills ── */
    .doc-dash .dd-feed-item {
        padding: 12px 16px;
        border-bottom: 1px solid var(--dd-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        transition: background-color 0.14s ease;
    }

    .doc-dash .dd-feed-item:last-child {
        border-bottom: 0;
    }

    .doc-dash .dd-feed-item:hover {
        background: rgba(29, 111, 235, 0.025);
    }

    .doc-dash .dd-feed-title {
        font-size: 0.835rem;
        font-weight: 700;
        color: var(--dd-ink);
        line-height: 1.3;
    }

    .doc-dash .dd-feed-sub {
        font-size: 0.76rem;
        color: var(--dd-muted);
        margin-top: 2px;
        line-height: 1.35;
    }

    .doc-dash .dd-action-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 5px 12px;
        border-radius: 999px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1d4ed8;
        font-size: 0.75rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }

    .doc-dash .dd-action-pill:hover {
        background: #1d6feb;
        border-color: #1d6feb;
        color: #ffffff;
    }

    .doc-dash .dd-action-pill.is-danger {
        background: #fff1f2;
        border-color: #fecdd3;
        color: #be123c;
    }

    .doc-dash .dd-action-pill.is-danger:hover {
        background: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }

    html[data-theme="dark"] .doc-dash .dd-action-pill {
        background: rgba(59, 130, 246, 0.15);
        border-color: rgba(96, 165, 250, 0.3);
        color: #93c5fd;
    }

    html[data-theme="dark"] .doc-dash .dd-action-pill.is-danger {
        background: rgba(239, 68, 68, 0.16);
        border-color: rgba(248, 113, 113, 0.35);
        color: #fca5a5;
    }

    /* ── Quick Clinical Action Tiles ── */
    .doc-dash .dd-quick-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        padding: 14px 16px;
    }

    .doc-dash .dd-action-tile {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 12px 13px;
        border-radius: 11px;
        border: 1px solid var(--dd-border);
        background: var(--dd-surface-muted);
        text-decoration: none;
        transition: transform 0.15s ease, border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }

    .doc-dash .dd-action-tile:hover {
        transform: translateY(-2px);
        border-color: var(--dd-blue-border);
        background: var(--dd-blue-soft);
        box-shadow: 0 6px 14px rgba(29, 111, 235, 0.08);
    }

    .doc-dash .dd-action-tile-title {
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--dd-ink);
        line-height: 1.25;
        margin-bottom: 2px;
    }

    .doc-dash .dd-action-tile-desc {
        font-size: 0.72rem;
        color: var(--dd-muted);
        line-height: 1.32;
        margin: 0;
    }

    /* ── Period Select Pill ── */
    .doc-dash .dd-period-select {
        height: 32px;
        padding: 0 28px 0 11px;
        border-radius: 8px;
        border: 1px solid var(--dd-border-strong);
        background-color: var(--dd-surface-muted);
        color: var(--dd-ink);
        font-size: 0.78rem;
        font-weight: 600;
    }

    /* ── Table (Matches Pharmacy Dashboard & Sales Records Ledger) ── */
    .doc-dash .dd-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        font-size: 0.84rem;
    }

    .doc-dash .dd-table thead th {
        background: #f5f8fc;
        color: var(--dd-muted);
        font-size: 0.74rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 10px 16px;
        border-bottom: 1px solid var(--dd-border);
        white-space: nowrap;
    }

    html[data-theme="dark"] .doc-dash .dd-table thead th,
    html[data-bs-theme="dark"] .doc-dash .dd-table thead th {
        background: var(--dd-surface-muted);
    }

    .doc-dash .dd-table tbody td {
        padding: 12px 16px;
        border-bottom: 1px solid var(--dd-border);
        vertical-align: middle;
        color: var(--dd-ink);
    }

    .doc-dash .dd-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .doc-dash .dd-table tbody tr:hover {
        background: rgba(29, 111, 235, 0.025);
    }

    .doc-dash .dd-mono-id {
        font-family: 'IBM Plex Mono', monospace;
        font-weight: 700;
        font-size: 0.78rem;
        color: var(--dd-ink);
        background: var(--dd-surface-muted);
        border: 1px solid var(--dd-border);
        padding: 3px 8px;
        border-radius: 6px;
        display: inline-block;
    }

    .doc-dash .dd-empty {
        text-align: center;
        padding: 2.25rem 1rem;
        color: var(--dd-muted);
    }

    .doc-dash .dd-empty h6 {
        font-size: 0.88rem;
        font-weight: 700;
        color: var(--dd-ink);
        margin: 0.4rem 0 0.25rem;
    }

    /* ── Responsive Breakpoints ── */
    @media (max-width: 1399.98px) {
        .doc-dash .dd-kpi-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .doc-dash .dd-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .doc-dash .dd-quick-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="doc-dash">

    {{-- ── 1. Page Header Bar ── --}}
    <div class="dd-top-bar">
        <div class="dd-top-left">
            <div class="dd-top-icon">
                <i class="bi bi-person-badge"></i>
            </div>
            <div>
                <h1 class="dd-top-title">Clinical Workspace — Dr. {{ Auth::user()->name }}</h1>
                <div class="dd-top-sub">
                    <span><i class="bi bi-hospital me-1"></i>{{ Auth::user()->department ?? 'Attending Physician' }}</span>
                    <span>&bull;</span>
                    <span><i class="bi bi-shield-check me-1 text-success"></i>DTCS Authorized Practitioner</span>
                    <span>&bull;</span>
                    <span><i class="bi bi-clock me-1"></i>{{ now()->format('l, F j, Y — g:i A') }}</span>
                </div>
            </div>
        </div>
        <div class="dd-top-actions">
            <a href="{{ route('medisense.index') }}" class="dd-btn-outline">
                <i class="bi bi-cpu-fill text-primary"></i>
                <span>MediSense AI</span>
            </a>
            <a href="{{ route('patients.index') }}" class="dd-btn-primary">
                <i class="bi bi-folder2-open"></i>
                <span>Patient Directory</span>
            </a>
        </div>
    </div>

    {{-- ── 2. Top 6 Pastel Clinical KPI Cards ── --}}
    <div class="dd-kpi-grid">
        <a href="{{ route('patients.index') }}" class="dd-kpi-card tone-blue">
            <div>
                <div class="dd-kpi-icon tone-blue"><i class="bi bi-people-fill"></i></div>
                <div class="dd-kpi-label">My Patients</div>
                <div class="dd-kpi-value">{{ number_format($stats['my_patients']) }}</div>
            </div>
            <span class="dd-kpi-link tone-blue">Authorized Records <i class="bi bi-arrow-right"></i></span>
        </a>

        <a href="#pending-tasks-section" class="dd-kpi-card tone-amber">
            <div>
                <div class="dd-kpi-icon tone-amber"><i class="bi bi-hourglass-split"></i></div>
                <div class="dd-kpi-label">Pending Tasks</div>
                <div class="dd-kpi-value">{{ number_format($stats['pending_tasks']) }}</div>
            </div>
            <span class="dd-kpi-link tone-amber">Action Required <i class="bi bi-arrow-right"></i></span>
        </a>

        <a href="{{ route('admin.appointments.index') }}" class="dd-kpi-card tone-green">
            <div>
                <div class="dd-kpi-icon tone-green"><i class="bi bi-calendar-check-fill"></i></div>
                <div class="dd-kpi-label">Upcoming Appointments</div>
                <div class="dd-kpi-value">{{ number_format($stats['upcoming_appointments'] ?? 0) }}</div>
            </div>
            <span class="dd-kpi-link tone-green">Appointments Queue <i class="bi bi-arrow-right"></i></span>
        </a>

        <a href="{{ route('lab.results.index') }}" class="dd-kpi-card tone-cyan">
            <div>
                <div class="dd-kpi-icon tone-cyan"><i class="bi bi-clipboard2-pulse-fill"></i></div>
                <div class="dd-kpi-label">Pending Lab Results</div>
                <div class="dd-kpi-value">{{ number_format($stats['pending_lab_results'] ?? 0) }}</div>
            </div>
            <span class="dd-kpi-link tone-cyan">{{ number_format($stats['lab_awaiting'] ?? 0) }} Released <i class="bi bi-arrow-right"></i></span>
        </a>

        <a href="{{ route('radiology.reports.index') }}" class="dd-kpi-card tone-purple">
            <div>
                <div class="dd-kpi-icon tone-purple"><i class="bi bi-activity"></i></div>
                <div class="dd-kpi-label">Pending Imaging Reports</div>
                <div class="dd-kpi-value">{{ number_format($stats['pending_imaging_reports'] ?? 0) }}</div>
            </div>
            <span class="dd-kpi-link tone-purple">{{ number_format($stats['rad_awaiting'] ?? 0) }} Released <i class="bi bi-arrow-right"></i></span>
        </a>

        <a href="#pending-tasks-section" class="dd-kpi-card tone-red">
            <div>
                <div class="dd-kpi-icon tone-red"><i class="bi bi-clipboard-data-fill"></i></div>
                <div class="dd-kpi-label">Active Clinical Requests</div>
                <div class="dd-kpi-value">{{ number_format($stats['active_clinical_requests'] ?? $stats['pending_tasks']) }}</div>
            </div>
            <span class="dd-kpi-link tone-red">
                {{ ($stats['critical_alerts'] ?? 0) > 0 ? $stats['critical_alerts'] . ' Critical Alerts' : ($stats['upcoming_surgeries'] . ' OR Schedules') }}
                <i class="bi bi-arrow-right"></i>
            </span>
        </a>
    </div>

    {{-- ── 3. Critical Clinical Alerts & Pending Clinical Tasks ── --}}
    <div class="row g-3">
        {{-- Critical Clinical Alerts --}}
        <div class="col-lg-6" id="critical-alerts-section">
            <div class="dd-card h-100">
                <div class="dd-card-header">
                    <div>
                        <h6 class="dd-card-title is-danger">
                            <i class="bi bi-bell-fill"></i>Critical Clinical Alerts
                        </h6>
                        <p class="dd-card-sub">Clinically triaged diagnostic findings for your patients</p>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-wrap">
                        @if($stats['critical_alerts'] > 0)
                            <span class="dd-pill dd-pill-red">{{ $stats['critical_alerts'] }} Critical</span>
                        @endif
                        @if($stats['urgent_alerts'] > 0)
                            <span class="dd-pill dd-pill-amber">{{ $stats['urgent_alerts'] }} Urgent</span>
                        @endif
                        @if($stats['critical_alerts'] === 0 && $stats['urgent_alerts'] === 0)
                            <span class="dd-pill dd-pill-green">Clear</span>
                        @endif
                    </div>
                </div>
                <div class="flex-grow-1">
                    @forelse($sortedAlerts->take(5) as $alert)
                        <div class="dd-feed-item">
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                    @if($alert['severity'] === 'Critical')
                                        <span class="dd-pill dd-pill-red">
                                            <i class="bi bi-exclamation-triangle-fill"></i>Critical
                                        </span>
                                    @elseif($alert['severity'] === 'Urgent')
                                        <span class="dd-pill dd-pill-amber">
                                            <i class="bi bi-clock-history"></i>Urgent
                                        </span>
                                    @else
                                        <span class="dd-pill dd-pill-blue">
                                            <i class="bi bi-info-circle"></i>Routine
                                        </span>
                                    @endif

                                    <span class="dd-pill dd-pill-muted">{{ $alert['source'] }}</span>
                                    <span class="dd-feed-title">{{ $alert['patient']?->full_name ?? 'Authorized Patient' }}</span>
                                    @if($alert['patient']?->patient_no)
                                        <span style="font-size: 0.72rem; color: var(--dd-muted);">({{ $alert['patient']->patient_no }})</span>
                                    @endif
                                </div>
                                <div class="dd-feed-sub">
                                    <strong style="color: var(--dd-ink-secondary);">{{ $alert['title'] }}</strong> &bull; Finding:
                                    <span class="{{ $alert['severity'] === 'Critical' ? 'text-danger fw-bold' : ($alert['severity'] === 'Urgent' ? 'text-warning fw-semibold' : '') }}">
                                        {{ Str::limit($alert['finding'], 65) }}
                                    </span>
                                </div>
                                @if(!empty($alert['remarks']))
                                    <div class="dd-feed-sub fst-italic">
                                        <i class="bi bi-chat-left-text me-1"></i>Remarks: {{ Str::limit($alert['remarks'], 70) }}
                                    </div>
                                @endif
                                <div class="dd-feed-sub">
                                    <i class="bi bi-clock me-1"></i>{{ $alert['date']?->diffForHumans() ?? 'Recently' }}
                                </div>
                            </div>
                            <a href="{{ $alert['url'] }}" class="dd-action-pill {{ $alert['severity'] === 'Critical' ? 'is-danger' : '' }}">
                                <i class="bi bi-eye"></i>Review
                            </a>
                        </div>
                    @empty
                        <div class="dd-empty">
                            <i class="bi bi-shield-check fs-2 text-success opacity-75"></i>
                            <h6>No Critical Alerts</h6>
                            <p class="small mb-0">All diagnostic findings are within routine thresholds. No emergency action required.</p>
                        </div>
                    @endforelse
                </div>
                @if($sortedAlerts->count() > 5)
                    <div class="dd-card-footer">
                        <a href="{{ route('lab.results.index') }}" class="dd-link-more">
                            View All {{ $sortedAlerts->count() }} Diagnostic Findings <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                @endif
            </div>
        </div>

        {{-- Pending Clinical Tasks --}}
        <div class="col-lg-6" id="pending-tasks-section">
            <div class="dd-card h-100">
                <div class="dd-card-header">
                    <div>
                        <h6 class="dd-card-title is-amber">
                            <i class="bi bi-check2-square"></i>Pending Clinical Tasks
                        </h6>
                        <p class="dd-card-sub">Actionable clinical orders requiring attention or departmental processing</p>
                    </div>
                    <span class="dd-pill dd-pill-amber">{{ number_format($stats['pending_tasks']) }} Actionable</span>
                </div>
                <div class="flex-grow-1">
                    @forelse($sortedPendingTasks->take(5) as $task)
                        <div class="dd-feed-item">
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                    <span class="badge {{ $task['badge_class'] ?? 'bg-secondary' }}" style="border-radius: 999px;">{{ $task['type'] }}</span>

                                    @if(strtoupper($task['priority']) === 'STAT' || strtoupper($task['priority']) === 'EMERGENCY')
                                        <span class="dd-pill dd-pill-red">STAT</span>
                                    @elseif(strtoupper($task['priority']) === 'URGENT')
                                        <span class="dd-pill dd-pill-amber">URGENT</span>
                                    @else
                                        <span class="dd-pill dd-pill-muted">Routine</span>
                                    @endif

                                    <span class="dd-feed-title">{{ $task['patient']?->full_name ?? 'Patient' }}</span>
                                </div>
                                <div class="dd-feed-sub">
                                    <strong style="color: var(--dd-ink-secondary);">{{ $task['summary'] }}</strong>
                                    &bull; Order #: <span class="font-monospace" style="color: var(--dd-ink);">{{ $task['request_no'] }}</span>
                                </div>
                                <div class="dd-feed-sub">
                                    <i class="bi bi-clock me-1"></i>Ordered {{ $task['created_at']?->diffForHumans() }}
                                </div>
                            </div>
                            <a href="{{ $task['url'] }}" class="dd-action-pill">
                                <i class="bi bi-arrow-right-circle"></i>Review
                            </a>
                        </div>
                    @empty
                        <div class="dd-empty">
                            <i class="bi bi-clipboard-check fs-2 text-primary opacity-75"></i>
                            <h6>No Pending Tasks</h6>
                            <p class="small mb-0">All submitted orders are up to date. No pending actions require your intervention.</p>
                        </div>
                    @endforelse
                </div>
                @if($sortedPendingTasks->count() > 5)
                    <div class="dd-card-footer">
                        <span class="small" style="color: var(--dd-muted);">Showing 5 of {{ $sortedPendingTasks->count() }} actionable tasks</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ── 4. Clinical Request Trend & Requests by Service ── --}}
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="dd-card h-100">
                <div class="dd-card-header">
                    <div>
                        <h6 class="dd-card-title">
                            <i class="bi bi-graph-up-arrow"></i>Clinical Request Trend
                        </h6>
                        <p class="dd-card-sub">Monthly orders authored by you across all 5 DTCS clinical services</p>
                    </div>
                    <select id="doctorTrendPeriod" class="form-select dd-period-select" style="width: auto;" aria-label="Trend period">
                        <option value="6">Last 6 Months</option>
                        <option value="12">Last 12 Months</option>
                    </select>
                </div>
                <div class="p-3">
                    <div class="position-relative" style="height: 250px;">
                        <canvas id="doctorTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="dd-card h-100">
                <div class="dd-card-header">
                    <div>
                        <h6 class="dd-card-title">
                            <i class="bi bi-bar-chart-fill"></i>Requests by Service
                        </h6>
                        <p class="dd-card-sub">Volume distribution across clinical departments</p>
                    </div>
                </div>
                <div class="p-3">
                    <div class="position-relative" style="height: 250px;">
                        <canvas id="doctorServiceChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 5. Quick Clinical Actions & Orders Analytics ── --}}
    <div class="row g-3">
        {{-- Quick Clinical Actions --}}
        <div class="col-lg-6">
            <div class="dd-card h-100">
                <div class="dd-card-header">
                    <div>
                        <h6 class="dd-card-title">
                            <i class="bi bi-lightning-charge-fill"></i>Quick Clinical Actions
                        </h6>
                        <p class="dd-card-sub">Authorized physician request creation workflows</p>
                    </div>
                </div>
                <div class="dd-quick-grid">
                    <a href="{{ route('lab.requests.create') }}" class="dd-action-tile">
                        <div class="dd-kpi-icon tone-cyan mb-0 flex-shrink-0"><i class="bi bi-clipboard2-pulse-fill"></i></div>
                        <div>
                            <div class="dd-action-tile-title">New Lab Request</div>
                            <p class="dd-action-tile-desc">Requisition hematology, chemistry, or microbiology</p>
                        </div>
                    </a>

                    <a href="{{ route('radiology.requests.create') }}" class="dd-action-tile">
                        <div class="dd-kpi-icon tone-blue mb-0 flex-shrink-0"><i class="bi bi-activity"></i></div>
                        <div>
                            <div class="dd-action-tile-title">New Imaging Request</div>
                            <p class="dd-action-tile-desc">Order X-Ray, CT, MRI, or Ultrasound exam</p>
                        </div>
                    </a>

                    <a href="{{ route('pharmacy.prescriptions.create') }}" class="dd-action-tile">
                        <div class="dd-kpi-icon tone-green mb-0 flex-shrink-0"><i class="bi bi-capsule"></i></div>
                        <div>
                            <div class="dd-action-tile-title">New Prescription</div>
                            <p class="dd-action-tile-desc">Prescribe pharmaceutical regimen with dosage</p>
                        </div>
                    </a>

                    <a href="{{ route('surgery.requests.create') }}" class="dd-action-tile">
                        <div class="dd-kpi-icon tone-amber mb-0 flex-shrink-0"><i class="bi bi-scissors"></i></div>
                        <div>
                            <div class="dd-action-tile-title">New Surgery Request</div>
                            <p class="dd-action-tile-desc">Book operating room procedure and surgical team</p>
                        </div>
                    </a>

                    <a href="{{ route('diet.requests.create') }}" class="dd-action-tile">
                        <div class="dd-kpi-icon tone-purple mb-0 flex-shrink-0"><i class="bi bi-apple"></i></div>
                        <div>
                            <div class="dd-action-tile-title">New Diet Requisition</div>
                            <p class="dd-action-tile-desc">Order clinical nutrition regimen (NPO, Diabetic, Renal)</p>
                        </div>
                    </a>

                    <a href="{{ route('admin.appointments.index') }}" class="dd-action-tile">
                        <div class="dd-kpi-icon tone-blue mb-0 flex-shrink-0"><i class="bi bi-calendar-check"></i></div>
                        <div>
                            <div class="dd-action-tile-title">Appointments</div>
                            <p class="dd-action-tile-desc">Manage consultation queue and scheduled visits</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        {{-- Orders Breakdown & Consultation Trends --}}
        <div class="col-lg-6">
            <div class="row g-3 h-100">
                <div class="col-md-6">
                    <div class="dd-card h-100">
                        <div class="dd-card-header">
                            <div>
                                <h6 class="dd-card-title"><i class="bi bi-pie-chart-fill"></i>Orders Breakdown</h6>
                                <p class="dd-card-sub">Active pending workload</p>
                            </div>
                        </div>
                        <div class="p-3 flex-grow-1 d-flex align-items-center">
                            <div class="position-relative w-100" style="height: 220px;">
                                <canvas id="doctorOrdersChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="dd-card h-100">
                        <div class="dd-card-header">
                            <div>
                                <h6 class="dd-card-title"><i class="bi bi-calendar-week"></i>Consultation Trends</h6>
                                <p class="dd-card-sub">6-month patient consultations</p>
                            </div>
                        </div>
                        <div class="p-3 flex-grow-1 d-flex align-items-center">
                            <div class="position-relative w-100" style="height: 220px;">
                                <canvas id="doctorConsultationChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 6. Clinical Module Overview (6-Column Pastel Strip) ── --}}
    <div>
        <div class="dd-section-head">
            <h6 class="dd-section-title">
                <i class="bi bi-grid-3x3-gap-fill text-primary"></i>Clinical Module Overview
            </h6>
            <p class="dd-section-sub">Departmental workload and clinical order totals authored under your physician credentials.</p>
        </div>

        <div class="dd-kpi-grid">
            <a href="{{ route('medisense.index') }}" class="dd-kpi-card tone-cyan">
                <div>
                    <div class="dd-kpi-icon tone-cyan"><i class="bi bi-cpu-fill"></i></div>
                    <div class="dd-kpi-label">MediSense AI</div>
                    <div class="dd-kpi-value" style="font-size: 1.05rem;">CDSS</div>
                </div>
                <span class="dd-kpi-link tone-cyan">Clinical Support <i class="bi bi-arrow-right"></i></span>
            </a>

            <a href="{{ route('lab.dashboard') }}" class="dd-kpi-card tone-blue">
                <div>
                    <div class="dd-kpi-icon tone-blue"><i class="bi bi-clipboard2-pulse"></i></div>
                    <div class="dd-kpi-label">Laboratory (LIS)</div>
                    <div class="dd-kpi-value">{{ number_format($stats['my_lab_requests']) }}</div>
                </div>
                <span class="dd-kpi-link tone-blue">Lab Requests Authored <i class="bi bi-arrow-right"></i></span>
            </a>

            <a href="{{ route('radiology.dashboard') }}" class="dd-kpi-card tone-purple">
                <div>
                    <div class="dd-kpi-icon tone-purple"><i class="bi bi-activity"></i></div>
                    <div class="dd-kpi-label">Radiology (RIS)</div>
                    <div class="dd-kpi-value">{{ number_format($stats['my_radiology']) }}</div>
                </div>
                <span class="dd-kpi-link tone-purple">Imaging Orders <i class="bi bi-arrow-right"></i></span>
            </a>

            <a href="{{ route('pharmacy.dashboard') }}" class="dd-kpi-card tone-green">
                <div>
                    <div class="dd-kpi-icon tone-green"><i class="bi bi-capsule"></i></div>
                    <div class="dd-kpi-label">Pharmacy (PMS)</div>
                    <div class="dd-kpi-value">{{ number_format($stats['my_prescriptions']) }}</div>
                </div>
                <span class="dd-kpi-link tone-green">Prescriptions Written <i class="bi bi-arrow-right"></i></span>
            </a>

            <a href="{{ route('surgery.requests.index') }}" class="dd-kpi-card tone-amber">
                <div>
                    <div class="dd-kpi-icon tone-amber"><i class="bi bi-scissors"></i></div>
                    <div class="dd-kpi-label">Surgery Orders</div>
                    <div class="dd-kpi-value">{{ number_format($stats['my_surgeries']) }}</div>
                </div>
                <span class="dd-kpi-link tone-amber">My Surgery Requests <i class="bi bi-arrow-right"></i></span>
            </a>

            <a href="{{ route('diet.requests.index') }}" class="dd-kpi-card tone-cyan">
                <div>
                    <div class="dd-kpi-icon tone-cyan"><i class="bi bi-apple"></i></div>
                    <div class="dd-kpi-label">Diet Prescriptions</div>
                    <div class="dd-kpi-value">{{ number_format($stats['my_diet_requests']) }}</div>
                </div>
                <span class="dd-kpi-link tone-cyan">My Diet Orders <i class="bi bi-arrow-right"></i></span>
            </a>
        </div>
    </div>

    {{-- ── 7. Bottom 3-Column Clinical Feeds ── --}}
    <div class="row g-3">
        {{-- Upcoming Appointments --}}
        <div class="col-lg-4">
            <div class="dd-card h-100">
                <div class="dd-card-header">
                    <div>
                        <h6 class="dd-card-title is-green">
                            <i class="bi bi-calendar-check"></i>Upcoming Appointments
                        </h6>
                        <p class="dd-card-sub">Scheduled visits &amp; waiting queue</p>
                    </div>
                    <a href="{{ route('admin.appointments.index') }}" class="dd-link-more">
                        Queue <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="flex-grow-1">
                    @forelse($upcomingAppointmentsList ?? [] as $apt)
                        <div class="dd-feed-item">
                            <div class="min-w-0">
                                <div class="dd-feed-title">{{ $apt->patient->full_name ?? 'Patient' }}</div>
                                <div class="dd-feed-sub">{{ $apt->type }} &bull; {{ $apt->scheduled_at?->format('M d, h:i A') }}</div>
                            </div>
                            <span class="dd-pill dd-pill-muted">{{ $apt->status }}</span>
                        </div>
                    @empty
                        <div class="dd-empty">
                            <p class="small mb-0">No upcoming appointments scheduled.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Recent Laboratory Results --}}
        <div class="col-lg-4">
            <div class="dd-card h-100">
                <div class="dd-card-header">
                    <div>
                        <h6 class="dd-card-title is-cyan">
                            <i class="bi bi-clipboard2-pulse"></i>Recent Laboratory Results
                        </h6>
                        <p class="dd-card-sub">Released diagnostic results</p>
                    </div>
                    <a href="{{ route('lab.results.index') }}" class="dd-link-more">
                        All <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="flex-grow-1">
                    @forelse($releasedLabResults->take(4) as $res)
                        <div class="dd-feed-item">
                            <div class="min-w-0">
                                <div class="dd-feed-title">{{ $res->requestItem?->labRequest?->patient?->full_name ?? 'Patient' }}</div>
                                <div class="dd-feed-sub">
                                    {{ $res->requestItem?->test_name ?? 'Lab Test' }}:
                                    <strong style="color: var(--dd-ink);">{{ Str::limit($res->result_value, 28) }}</strong>
                                </div>
                            </div>
                            <a href="{{ route('lab.results.show', $res) }}" class="dd-action-pill">View</a>
                        </div>
                    @empty
                        <div class="dd-empty">
                            <p class="small mb-0">No released laboratory results yet.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Recent Radiology Reports --}}
        <div class="col-lg-4">
            <div class="dd-card h-100">
                <div class="dd-card-header">
                    <div>
                        <h6 class="dd-card-title">
                            <i class="bi bi-activity"></i>Recent Radiology Reports
                        </h6>
                        <p class="dd-card-sub">Approved &amp; released imaging findings</p>
                    </div>
                    <a href="{{ route('radiology.reports.index') }}" class="dd-link-more">
                        All <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="flex-grow-1">
                    @forelse($releasedRadReports->take(4) as $rad)
                        <div class="dd-feed-item">
                            <div class="min-w-0">
                                <div class="dd-feed-title">{{ $rad->radiologyRequest?->patient?->full_name ?? 'Patient' }}</div>
                                <div class="dd-feed-sub">{{ $rad->radiologyRequest?->modality }} ({{ $rad->radiologyRequest?->body_part }})</div>
                            </div>
                            <a href="{{ route('radiology.reports.show', $rad) }}" class="dd-action-pill">View</a>
                        </div>
                    @empty
                        <div class="dd-empty">
                            <p class="small mb-0">No released radiology reports yet.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- ── 8. Recent Patient Access Table ── --}}
    <div class="dd-card">
        <div class="dd-card-header">
            <div>
                <h6 class="dd-card-title">
                    <i class="bi bi-person-lines-fill"></i>Recent Patient Access
                </h6>
                <p class="dd-card-sub">Patients with clinical orders, diagnostic requisitions, or appointments authorized under your care</p>
            </div>
            <a href="{{ route('patients.index') }}" class="dd-link-more">
                View Full Patient Directory <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="table-responsive">
            <table class="dd-table">
                <thead>
                    <tr>
                        <th>Patient ID</th>
                        <th>Patient Name</th>
                        <th>Gender / DOB</th>
                        <th>Type / Ward</th>
                        <th>Last Activity</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentPatients as $patient)
                        @php
                            $ptType = strtolower($patient->patient_type ?? '');
                            $ptPill = $ptType === 'inpatient' ? 'dd-pill-blue' : ($ptType === 'emergency' ? 'dd-pill-red' : 'dd-pill-green');
                        @endphp
                        <tr>
                            <td>
                                <span class="dd-mono-id">{{ $patient->patient_no }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold" style="color: var(--dd-ink);">{{ $patient->full_name }}</div>
                                <div style="font-size: 0.74rem; color: var(--dd-muted);">{{ $patient->phone ? $patient->phone : 'Contact on file' }}</div>
                            </td>
                            <td style="color: var(--dd-ink-secondary); font-size: 0.81rem;">
                                {{ $patient->gender ?? 'N/A' }} &bull; {{ $patient->date_of_birth?->format('M d, Y') ?? 'N/A' }}
                            </td>
                            <td>
                                <span class="dd-pill {{ $ptPill }}">
                                    {{ $patient->patient_type ?? 'Outpatient' }}
                                </span>
                                @if($patient->ward)
                                    <div style="font-size: 0.73rem; color: var(--dd-muted); margin-top: 2px;">
                                        {{ $patient->ward }}{{ $patient->bed_number ? ' (Bed ' . $patient->bed_number . ')' : '' }}
                                    </div>
                                @endif
                            </td>
                            <td style="color: var(--dd-muted); font-size: 0.8rem; white-space: nowrap;">
                                <i class="bi bi-clock me-1"></i>Updated {{ $patient->updated_at?->diffForHumans() }}
                            </td>
                            <td class="text-end">
                                <a href="{{ route('patients.show', $patient) }}" class="dd-action-pill" title="View Patient Chart" aria-label="View Patient Chart">
                                    <i class="bi bi-person-vcard"></i>Chart
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="dd-empty">
                                    <i class="bi bi-people fs-2 opacity-50"></i>
                                    <h6>No Authorized Patient Records Yet</h6>
                                    <p class="small mb-0">Patients will appear here once you author clinical orders, write prescriptions, or schedule appointments.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

{{-- ── Client-Side Chart Data JSON ── --}}
<script type="application/json" id="doctor-orders-data">
    {"lab": {{ $pendingLabRequests->count() }}, "rad": {{ $pendingRadRequests->count() }}, "pms": {{ $pendingRx->count() }}, "sors": {{ $pendingSurgery->count() }}, "dnms": {{ $pendingDiet->count() }}}
</script>
<script type="application/json" id="doctor-trend-6m">@json($doctorTrend6m)</script>
<script type="application/json" id="doctor-trend-12m">@json($doctorTrend12m)</script>
<script type="application/json" id="doctor-service-breakdown">@json($doctorServiceBreakdown)</script>
<script type="application/json" id="doctor-consultation-trend-6m">@json($doctorConsultationTrend6m ?? [])</script>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
    const isDarkMode = document.documentElement.getAttribute('data-theme') === 'dark'
        || document.documentElement.getAttribute('data-bs-theme') === 'dark';
    const gridColor = isDarkMode ? '#283548' : '#eef3f9';
    const tickColor = isDarkMode ? '#94a3b8' : '#64748b';

    // 1. Orders Breakdown Doughnut Chart
    const ordersDataElem = document.getElementById('doctor-orders-data');
    const ordersCtx = document.getElementById('doctorOrdersChart');

    if (ordersDataElem && ordersCtx) {
        const ordersData = JSON.parse(ordersDataElem.textContent);

        if (typeof window.HIMSChart !== 'undefined') {
            window.HIMSChart.createDoughnutChart(
                ordersCtx,
                ['Pending Lab', 'Pending Radiology', 'Pending Prescriptions', 'Pending Surgeries', 'Pending Diets'],
                [ordersData.lab, ordersData.rad, ordersData.pms, ordersData.sors, ordersData.dnms],
                ['#0891b2', '#6d28d9', '#16a34a', '#f59e0b', '#1d6feb']
            );
        } else if (typeof Chart !== 'undefined') {
            new Chart(ordersCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Pending Lab', 'Pending Radiology', 'Pending Prescriptions', 'Pending Surgeries', 'Pending Diets'],
                    datasets: [{
                        data: [ordersData.lab, ordersData.rad, ordersData.pms, ordersData.sors, ordersData.dnms],
                        backgroundColor: ['#0891b2', '#6d28d9', '#16a34a', '#f59e0b', '#1d6feb'],
                        borderWidth: 2,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, color: tickColor, font: { size: 11 } } }
                    }
                }
            });
        }
    }

    // 2. Doctor Trend Line Chart (6m / 12m Toggle)
    const trend6mElem  = document.getElementById('doctor-trend-6m');
    const trend12mElem = document.getElementById('doctor-trend-12m');
    const trendCtx     = document.getElementById('doctorTrendChart');

    if (trend6mElem && trend12mElem && trendCtx) {
        const trend6m  = JSON.parse(trend6mElem.textContent);
        const trend12m = JSON.parse(trend12mElem.textContent);

        let doctorTrendChart = null;

        function renderDoctorTrend(data) {
            if (!trendCtx) return;
            if (doctorTrendChart) {
                doctorTrendChart.destroy();
                doctorTrendChart = null;
            }
            if (!data || data.length === 0) return;

            if (typeof Chart !== 'undefined') {
                doctorTrendChart = new Chart(trendCtx, {
                    type: 'line',
                    data: {
                        labels: data.map(d => d.label),
                        datasets: [{
                            label: 'Authored Requests',
                            data: data.map(d => d.total),
                            borderColor: '#1d6feb',
                            backgroundColor: 'rgba(29, 111, 235, 0.1)',
                            borderWidth: 2.5,
                            tension: 0.35,
                            fill: true,
                            pointBackgroundColor: '#1d6feb',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: 4,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: { backgroundColor: '#0f172a', padding: 10, cornerRadius: 8 }
                        },
                        scales: {
                            x: {
                                ticks: { color: tickColor, font: { size: 11 } },
                                grid: { display: false },
                                border: { display: false }
                            },
                            y: {
                                beginAtZero: true,
                                ticks: { color: tickColor, precision: 0, font: { size: 11 } },
                                grid: { color: gridColor },
                                border: { display: false }
                            }
                        }
                    }
                });
            }
        }

        renderDoctorTrend(trend6m);

        const periodSel = document.getElementById('doctorTrendPeriod');
        if (periodSel) {
            periodSel.addEventListener('change', function () {
                renderDoctorTrend(this.value === '12' ? trend12m : trend6m);
            });
        }
    }

    // 3. Service Breakdown Bar Chart
    const svcElem = document.getElementById('doctor-service-breakdown');
    const svcCtx  = document.getElementById('doctorServiceChart');

    if (svcElem && svcCtx) {
        const svcData = JSON.parse(svcElem.textContent);

        if (typeof Chart !== 'undefined') {
            new Chart(svcCtx, {
                type: 'bar',
                data: {
                    labels: svcData.map(s => s.service),
                    datasets: [{
                        label: 'Authored Orders',
                        data: svcData.map(s => s.total),
                        backgroundColor: [
                            'rgba(8, 145, 178, 0.82)',
                            'rgba(109, 40, 217, 0.82)',
                            'rgba(22, 163, 74, 0.82)',
                            'rgba(245, 158, 11, 0.82)',
                            'rgba(29, 111, 235, 0.82)'
                        ],
                        borderRadius: 7,
                        maxBarThickness: 36
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 850, easing: 'easeOutQuart' },
                    plugins: {
                        legend: { display: false },
                        tooltip: { backgroundColor: '#0f172a', padding: 10, cornerRadius: 8 }
                    },
                    scales: {
                        x: {
                            ticks: { color: tickColor, font: { size: 11 } },
                            grid: { display: false },
                            border: { display: false }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { color: tickColor, precision: 0, font: { size: 11 } },
                            grid: { color: gridColor },
                            border: { display: false }
                        }
                    }
                }
            });
        }
    }

    // 4. Patient Consultation Trends Chart
    const consultElem = document.getElementById('doctor-consultation-trend-6m');
    const consultCtx  = document.getElementById('doctorConsultationChart');
    if (consultElem && consultCtx) {
        const consultData = JSON.parse(consultElem.textContent || '[]');
        if (consultData.length > 0 && typeof Chart !== 'undefined') {
            new Chart(consultCtx, {
                type: 'line',
                data: {
                    labels: consultData.map(c => c.label),
                    datasets: [{
                        label: 'Consultations',
                        data: consultData.map(c => c.total),
                        borderColor: '#087c73',
                        backgroundColor: 'rgba(8, 124, 115, 0.12)',
                        borderWidth: 2.5,
                        tension: 0.35,
                        fill: true,
                        pointBackgroundColor: '#087c73',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 3.5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { backgroundColor: '#0f172a', padding: 10, cornerRadius: 8 }
                    },
                    scales: {
                        x: {
                            ticks: { color: tickColor, font: { size: 11 } },
                            grid: { display: false },
                            border: { display: false }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { color: tickColor, precision: 0, font: { size: 11 } },
                            grid: { color: gridColor },
                            border: { display: false }
                        }
                    }
                }
            });
        }
    }
})();
</script>
@endpush
@endsection
