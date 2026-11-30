@extends('layouts.app')
@section('title', 'Pharmacy Dashboard')
@section('page-title', 'Pharmacy Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item active">Pharmacy Dashboard</li>
@endsection

@push('styles')
<style>
    /* ══════════════════════════════════════════════════════════════════
       DTCS HIMS — MODERN PHARMACY DASHBOARD UI
    ══════════════════════════════════════════════════════════════════ */
    .pharm-dash {
        --pd-bg-soft: #f4f7fb;
        --pd-surface: #ffffff;
        --pd-surface-muted: #f8fafc;
        --pd-border: #e5edf5;
        --pd-border-strong: #d5e0ec;
        --pd-ink: #0f172a;
        --pd-ink-secondary: #334155;
        --pd-muted: #64748b;
        --pd-blue: #1d6feb;
        --pd-blue-soft: #eff6ff;
        --pd-blue-border: #bfdbfe;
        --pd-teal: #087c73;
        --pd-green: #15803d;
        --pd-amber: #b45309;
        --pd-purple: #6d28d9;
        --pd-red: #dc2626;
        --pd-radius: 14px;
        --pd-radius-sm: 10px;
        --pd-shadow: 0 3px 14px rgba(15, 23, 42, 0.045);

        color: var(--pd-ink);
        display: flex;
        flex-direction: column;
        gap: 16px;
        max-width: 100%;
        min-width: 0;
    }

    html[data-theme="dark"] .pharm-dash,
    html[data-bs-theme="dark"] .pharm-dash {
        --pd-bg-soft: #0f172a;
        --pd-surface: #111827;
        --pd-surface-muted: #1e293b;
        --pd-border: #283548;
        --pd-border-strong: #3b4c63;
        --pd-ink: #f8fafc;
        --pd-ink-secondary: #cbd5e1;
        --pd-muted: #94a3b8;
        --pd-blue: #60a5fa;
        --pd-blue-soft: rgba(59, 130, 246, 0.16);
        --pd-blue-border: rgba(96, 165, 250, 0.3);
        --pd-shadow: 0 4px 16px rgba(0, 0, 0, 0.25);
    }

    /* ── 1. Welcome Hero Banner ── */
    .pharm-dash .pd-hero {
        position: relative;
        overflow: hidden;
        border-radius: var(--pd-radius);
        border: 1px solid #d9e7f7;
        background: linear-gradient(105deg, #e7f2fe 0%, #eef6ff 45%, #dbeafe 100%);
        padding: 18px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        box-shadow: var(--pd-shadow);
        min-height: 92px;
    }

    html[data-theme="dark"] .pharm-dash .pd-hero,
    html[data-bs-theme="dark"] .pharm-dash .pd-hero {
        background: linear-gradient(105deg, #132238 0%, #172a45 55%, #16314a 100%);
        border-color: #2a4365;
    }

    .pharm-dash .pd-hero-left {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        gap: 16px;
        min-width: 0;
    }

    .pharm-dash .pd-hero-icon {
        width: 54px;
        height: 54px;
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid rgba(191, 219, 254, 0.8);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(29, 111, 235, 0.08);
    }

    html[data-theme="dark"] .pharm-dash .pd-hero-icon,
    html[data-bs-theme="dark"] .pharm-dash .pd-hero-icon {
        background: rgba(15, 23, 42, 0.65);
        border-color: rgba(96, 165, 250, 0.35);
    }

    .pharm-dash .pd-hero-title {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--pd-ink);
        margin: 0 0 2px 0;
        letter-spacing: -0.015em;
    }

    .pharm-dash .pd-hero-sub {
        font-size: 0.85rem;
        color: var(--pd-ink-secondary);
        margin: 0;
    }

    .pharm-dash .pd-hero-art {
        position: absolute;
        right: 0;
        top: 0;
        bottom: 0;
        width: 380px;
        pointer-events: none;
        opacity: 0.92;
        display: flex;
        align-items: center;
        justify-content: flex-end;
    }

    @media (max-width: 767.98px) {
        .pharm-dash .pd-hero-art {
            opacity: 0.25;
            width: 220px;
        }
    }

    /* ── 2. Workspace Strip + Quick Links ── */
    .pharm-dash .pd-workspace-row {
        display: grid;
        grid-template-columns: minmax(0, 1.05fr) minmax(0, 1.35fr);
        gap: 12px;
        align-items: stretch;
    }

    .pharm-dash .pd-workspace-badge-card {
        background: linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 100%);
        border: 1px solid #bbf7d0;
        border-radius: 12px;
        padding: 12px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        box-shadow: var(--pd-shadow);
    }

    html[data-theme="dark"] .pharm-dash .pd-workspace-badge-card,
    html[data-bs-theme="dark"] .pharm-dash .pd-workspace-badge-card {
        background: rgba(16, 185, 129, 0.12);
        border-color: rgba(52, 211, 153, 0.28);
    }

    .pharm-dash .pd-workspace-check {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: #16a34a;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .pharm-dash .pd-workspace-title {
        font-size: 0.875rem;
        font-weight: 700;
        color: #15803d;
        margin: 0 0 2px 0;
    }

    html[data-theme="dark"] .pharm-dash .pd-workspace-title,
    html[data-bs-theme="dark"] .pharm-dash .pd-workspace-title {
        color: #4ade80;
    }

    .pharm-dash .pd-workspace-desc {
        font-size: 0.76rem;
        color: var(--pd-ink-secondary);
        margin: 0;
        line-height: 1.35;
    }

    .pharm-dash .pd-quick-links {
        background: var(--pd-surface);
        border: 1px solid var(--pd-border);
        border-radius: 12px;
        box-shadow: var(--pd-shadow);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-around;
        padding: 6px 8px;
        gap: 4px;
    }

    .pharm-dash .pd-quick-link {
        flex: 1 1 130px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 12px;
        border-radius: 9px;
        font-size: 0.8125rem;
        font-weight: 600;
        color: var(--pd-ink-secondary);
        text-decoration: none;
        white-space: nowrap;
        position: relative;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .pharm-dash .pd-quick-link:hover {
        background: var(--pd-blue-soft);
        color: var(--pd-blue);
    }

    .pharm-dash .pd-quick-link i {
        font-size: 1rem;
        color: #1d4ed8;
    }

    html[data-theme="dark"] .pharm-dash .pd-quick-link i,
    html[data-bs-theme="dark"] .pharm-dash .pd-quick-link i {
        color: #60a5fa;
    }

    /* ── 3. Dual Alert Banners ── */
    .pharm-dash .pd-alerts-row {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .pharm-dash .pd-alert-pill {
        border-radius: 11px;
        padding: 10px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        font-size: 0.8125rem;
        box-shadow: var(--pd-shadow);
    }

    .pharm-dash .pd-alert-pill.is-critical {
        background: linear-gradient(90deg, #fff1f2 0%, #ffe4e6 100%);
        border: 1px solid #fecdd3;
        color: #9f1239;
    }

    .pharm-dash .pd-alert-pill.is-watch {
        background: linear-gradient(90deg, #f0fdf4 0%, #ecfdf5 100%);
        border: 1px solid #bbf7d0;
        color: #166534;
    }

    html[data-theme="dark"] .pharm-dash .pd-alert-pill.is-critical,
    html[data-bs-theme="dark"] .pharm-dash .pd-alert-pill.is-critical {
        background: rgba(225, 29, 72, 0.14);
        border-color: rgba(251, 113, 133, 0.3);
        color: #fda4af;
    }

    html[data-theme="dark"] .pharm-dash .pd-alert-pill.is-watch,
    html[data-bs-theme="dark"] .pharm-dash .pd-alert-pill.is-watch {
        background: rgba(22, 163, 74, 0.14);
        border-color: rgba(74, 222, 128, 0.3);
        color: #86efac;
    }

    .pharm-dash .pd-alert-cta {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 5px 12px;
        border-radius: 8px;
        font-size: 0.75rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
        transition: opacity 0.15s ease;
    }

    .pharm-dash .pd-alert-cta:hover {
        opacity: 0.88;
    }

    .pharm-dash .pd-alert-cta.is-red {
        background: rgba(244, 63, 94, 0.14);
        color: #be123c;
        border: 1px solid rgba(244, 63, 94, 0.25);
    }

    .pharm-dash .pd-alert-cta.is-blue {
        background: #ffffff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }

    html[data-theme="dark"] .pharm-dash .pd-alert-cta.is-blue,
    html[data-bs-theme="dark"] .pharm-dash .pd-alert-cta.is-blue {
        background: rgba(30, 58, 138, 0.35);
        color: #93c5fd;
        border-color: rgba(96, 165, 250, 0.35);
    }

    /* ── 4. 6-Column Pastel KPI Cards (Operational + Stock Directory) ── */
    .pharm-dash .pd-kpi-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 12px;
    }

    .pharm-dash .pd-kpi-card {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 14px 15px;
        border-radius: 13px;
        border: 1px solid var(--pd-border);
        background: var(--pd-surface);
        text-decoration: none;
        box-shadow: var(--pd-shadow);
        transition: transform 0.16s ease, box-shadow 0.16s ease;
        min-width: 0;
        position: relative;
        overflow: hidden;
    }

    .pharm-dash .pd-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
    }

    .pharm-dash .pd-kpi-card.tone-blue {
        background: linear-gradient(155deg, #ffffff 35%, #eaf3ff 100%);
        border-color: #dceafe;
    }
    .pharm-dash .pd-kpi-card.tone-green {
        background: linear-gradient(155deg, #ffffff 35%, #e8fbf0 100%);
        border-color: #d1fae5;
    }
    .pharm-dash .pd-kpi-card.tone-purple {
        background: linear-gradient(155deg, #ffffff 35%, #f3ecff 100%);
        border-color: #e9d5ff;
    }
    .pharm-dash .pd-kpi-card.tone-cyan {
        background: linear-gradient(155deg, #ffffff 35%, #e6faf8 100%);
        border-color: #ccfbf1;
    }
    .pharm-dash .pd-kpi-card.tone-amber {
        background: linear-gradient(155deg, #ffffff 35%, #fff5e3 100%);
        border-color: #fde68a;
    }
    .pharm-dash .pd-kpi-card.tone-red {
        background: linear-gradient(155deg, #ffffff 35%, #ffebee 100%);
        border-color: #fecdd3;
    }

    html[data-theme="dark"] .pharm-dash .pd-kpi-card.tone-blue,
    html[data-bs-theme="dark"] .pharm-dash .pd-kpi-card.tone-blue,
    html[data-theme="dark"] .pharm-dash .pd-kpi-card.tone-green,
    html[data-bs-theme="dark"] .pharm-dash .pd-kpi-card.tone-green,
    html[data-theme="dark"] .pharm-dash .pd-kpi-card.tone-purple,
    html[data-bs-theme="dark"] .pharm-dash .pd-kpi-card.tone-purple,
    html[data-theme="dark"] .pharm-dash .pd-kpi-card.tone-cyan,
    html[data-bs-theme="dark"] .pharm-dash .pd-kpi-card.tone-cyan,
    html[data-theme="dark"] .pharm-dash .pd-kpi-card.tone-amber,
    html[data-bs-theme="dark"] .pharm-dash .pd-kpi-card.tone-amber,
    html[data-theme="dark"] .pharm-dash .pd-kpi-card.tone-red,
    html[data-bs-theme="dark"] .pharm-dash .pd-kpi-card.tone-red {
        background: var(--pd-surface);
        border-color: var(--pd-border);
    }

    .pharm-dash .pd-kpi-icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        margin-bottom: 10px;
    }

    .pharm-dash .pd-kpi-icon.tone-blue   { background: #dbeafe; color: #1d4ed8; }
    .pharm-dash .pd-kpi-icon.tone-green  { background: #dcfce7; color: #15803d; }
    .pharm-dash .pd-kpi-icon.tone-purple { background: #ede9fe; color: #6d28d9; }
    .pharm-dash .pd-kpi-icon.tone-cyan   { background: #ccfbf1; color: #0f766e; }
    .pharm-dash .pd-kpi-icon.tone-amber  { background: #fef3c7; color: #b45309; }
    .pharm-dash .pd-kpi-icon.tone-red    { background: #fee2e2; color: #dc2626; }

    .pharm-dash .pd-kpi-label {
        font-size: 0.675rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--pd-muted);
        line-height: 1.25;
        margin-bottom: 4px;
    }

    .pharm-dash .pd-kpi-value {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.45rem;
        font-weight: 700;
        color: var(--pd-ink);
        line-height: 1.15;
        margin-bottom: 8px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .pharm-dash .pd-kpi-link {
        font-size: 0.72rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        line-height: 1.3;
    }

    .pharm-dash .pd-kpi-link.tone-blue   { color: #1d4ed8; }
    .pharm-dash .pd-kpi-link.tone-green  { color: #15803d; }
    .pharm-dash .pd-kpi-link.tone-purple { color: #6d28d9; }
    .pharm-dash .pd-kpi-link.tone-cyan   { color: #0f766e; }
    .pharm-dash .pd-kpi-link.tone-amber  { color: #b45309; }
    .pharm-dash .pd-kpi-link.tone-red    { color: #dc2626; }

    html[data-theme="dark"] .pharm-dash .pd-kpi-link.tone-blue   { color: #60a5fa; }
    html[data-theme="dark"] .pharm-dash .pd-kpi-link.tone-green  { color: #4ade80; }
    html[data-theme="dark"] .pharm-dash .pd-kpi-link.tone-purple { color: #a78bfa; }
    html[data-theme="dark"] .pharm-dash .pd-kpi-link.tone-cyan   { color: #2dd4bf; }
    html[data-theme="dark"] .pharm-dash .pd-kpi-link.tone-amber  { color: #fbbf24; }
    html[data-theme="dark"] .pharm-dash .pd-kpi-link.tone-red    { color: #f87171; }

    /* ── 5. White Surface Cards ── */
    .pharm-dash .pd-card {
        background: var(--pd-surface);
        border: 1px solid var(--pd-border);
        border-radius: var(--pd-radius);
        box-shadow: var(--pd-shadow);
        overflow: hidden;
        min-width: 0;
    }

    .pharm-dash .pd-card-header {
        padding: 14px 18px;
        border-bottom: 1px solid var(--pd-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: var(--pd-surface);
    }

    .pharm-dash .pd-card-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.9375rem;
        font-weight: 700;
        color: var(--pd-ink);
        margin: 0;
    }

    .pharm-dash .pd-card-title i {
        color: var(--pd-blue);
        font-size: 1rem;
    }

    .pharm-dash .pd-card-sub {
        font-size: 0.78rem;
        color: var(--pd-muted);
        margin: 2px 0 0 0;
    }

    .pharm-dash .pd-link-more {
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--pd-blue);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }

    .pharm-dash .pd-link-more:hover {
        text-decoration: underline;
    }

    /* ── Queue Table ── */
    .pharm-dash .pd-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        font-size: 0.84rem;
    }

    .pharm-dash .pd-table thead th {
        background: #f5f8fc;
        color: var(--pd-muted);
        font-size: 0.75rem;
        font-weight: 600;
        padding: 10px 16px;
        border-bottom: 1px solid var(--pd-border);
        white-space: nowrap;
    }

    html[data-theme="dark"] .pharm-dash .pd-table thead th,
    html[data-bs-theme="dark"] .pharm-dash .pd-table thead th {
        background: var(--pd-surface-muted);
    }

    .pharm-dash .pd-table tbody td {
        padding: 12px 16px;
        border-bottom: 1px solid var(--pd-border);
        vertical-align: middle;
        color: var(--pd-ink);
    }

    .pharm-dash .pd-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .pharm-dash .pd-table tbody tr:hover {
        background: rgba(29, 111, 235, 0.025);
    }

    .pharm-dash .pd-rx-no {
        font-family: 'IBM Plex Mono', monospace;
        font-weight: 700;
        font-size: 0.82rem;
        color: var(--pd-ink);
        text-decoration: none;
    }

    .pharm-dash .pd-rx-no:hover {
        color: var(--pd-blue);
    }

    .pharm-dash .pd-status-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 12px;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 600;
        background: #dcfce7;
        color: #15803d;
    }

    .pharm-dash .pd-status-pill.is-hold {
        background: #fef3c7;
        color: #b45309;
    }

    .pharm-dash .pd-eye-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 28px;
        border-radius: 999px;
        background: #eff6ff;
        border: 1px solid #dbeafe;
        color: #1d4ed8;
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .pharm-dash .pd-eye-btn:hover {
        background: #1d6feb;
        border-color: #1d6feb;
        color: #ffffff;
    }

    /* ── Stock Directory Header ── */
    .pharm-dash .pd-stock-section-head {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 8px;
    }

    .pharm-dash .pd-stock-section-title {
        font-size: 0.875rem;
        font-weight: 700;
        color: var(--pd-ink);
        margin: 0;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .pharm-dash .pd-stock-section-sub {
        font-size: 0.76rem;
        color: var(--pd-muted);
        margin: 0;
    }

    /* ── Pipeline Donut Layout ── */
    .pharm-dash .pd-pipeline-body {
        padding: 18px 20px 22px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 22px;
        min-height: 220px;
    }

    .pharm-dash .pd-donut-wrap {
        position: relative;
        width: 156px;
        height: 156px;
        flex-shrink: 0;
    }

    .pharm-dash .pd-donut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }

    .pharm-dash .pd-donut-total {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.65rem;
        font-weight: 700;
        color: var(--pd-ink);
        line-height: 1.1;
    }

    .pharm-dash .pd-donut-label {
        font-size: 0.78rem;
        color: var(--pd-muted);
        font-weight: 500;
    }

    .pharm-dash .pd-donut-legend {
        display: flex;
        flex-direction: column;
        gap: 12px;
        min-width: 125px;
    }

    .pharm-dash .pd-legend-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        font-size: 0.85rem;
    }

    .pharm-dash .pd-legend-left {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--pd-ink-secondary);
        font-weight: 500;
    }

    .pharm-dash .pd-legend-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .pharm-dash .pd-legend-count {
        font-weight: 700;
        color: var(--pd-ink);
    }

    /* ── Today's Operational & Payment Summary ── */
    .pharm-dash .pd-date-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 8px;
        background: #eff6ff;
        border: 1px solid #dbeafe;
        color: #1e40af;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .pharm-dash .pd-summary-tiles {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
    }

    .pharm-dash .pd-summary-tile {
        border-radius: 10px;
        padding: 12px 10px;
        text-align: center;
        border: 1px solid transparent;
    }

    .pharm-dash .pd-summary-tile.is-blue   { background: #eff6ff; border-color: #dbeafe; }
    .pharm-dash .pd-summary-tile.is-green  { background: #ecfdf5; border-color: #d1fae5; }
    .pharm-dash .pd-summary-tile.is-amber  { background: #fffbeb; border-color: #fef3c7; }
    .pharm-dash .pd-summary-tile.is-purple { background: #f5f3ff; border-color: #ede9fe; }

    html[data-theme="dark"] .pharm-dash .pd-summary-tile.is-blue,
    html[data-theme="dark"] .pharm-dash .pd-summary-tile.is-green,
    html[data-theme="dark"] .pharm-dash .pd-summary-tile.is-amber,
    html[data-theme="dark"] .pharm-dash .pd-summary-tile.is-purple {
        background: var(--pd-surface-muted);
        border-color: var(--pd-border);
    }

    .pharm-dash .pd-summary-tile-num {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.3rem;
        font-weight: 700;
        line-height: 1.2;
        margin-top: 2px;
    }

    .pharm-dash .pd-summary-tile-label {
        font-size: 0.73rem;
        color: var(--pd-muted);
        margin-top: 2px;
        font-weight: 500;
    }

    .pharm-dash .pd-progress-track {
        height: 8px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
    }

    html[data-theme="dark"] .pharm-dash .pd-progress-track {
        background: #334155;
    }

    .pharm-dash .pd-progress-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #0d9488 0%, #2563eb 100%);
    }

    .pharm-dash .pd-payment-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
    }

    .pharm-dash .pd-payment-tile {
        background: var(--pd-surface-muted);
        border: 1px solid var(--pd-border);
        border-radius: 9px;
        padding: 9px 10px;
        text-align: center;
    }

    /* ── Bottom 3-Column Lists ── */
    .pharm-dash .pd-feed-item {
        padding: 12px 16px;
        border-bottom: 1px solid var(--pd-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .pharm-dash .pd-feed-item:last-child {
        border-bottom: 0;
    }

    .pharm-dash .pd-feed-title {
        font-size: 0.8125rem;
        font-weight: 700;
        color: var(--pd-ink);
        line-height: 1.3;
    }

    .pharm-dash .pd-feed-sub {
        font-size: 0.74rem;
        color: var(--pd-muted);
        margin-top: 2px;
        line-height: 1.3;
    }

    .pharm-dash .pd-dispense-pill {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 999px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1d4ed8;
        font-size: 0.75rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .pharm-dash .pd-dispense-pill:hover {
        background: #1d6feb;
        border-color: #1d6feb;
        color: #ffffff;
    }

    .pharm-dash .pd-partial-badge {
        display: inline-flex;
        align-items: center;
        padding: 1px 7px;
        border-radius: 999px;
        background: #fef3c7;
        color: #b45309;
        font-size: 0.68rem;
        font-weight: 700;
        margin-left: 4px;
    }

    .pharm-dash .pd-check-dot {
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background: #16a34a;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.65rem;
        flex-shrink: 0;
        margin-top: 2px;
    }

    /* ── Responsive Breakpoints ── */
    @media (max-width: 1399.98px) {
        .pharm-dash .pd-kpi-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 991.98px) {
        .pharm-dash .pd-workspace-row,
        .pharm-dash .pd-alerts-row {
            grid-template-columns: 1fr;
        }
        .pharm-dash .pd-summary-tiles,
        .pharm-dash .pd-payment-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .pharm-dash .pd-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .pharm-dash .pd-pipeline-body {
            flex-direction: column;
        }
    }
</style>
@endpush

@section('content')
@php
    $authUser     = auth()->user();
    $isPharmacist = (bool) $authUser?->hasRole('pharmacist');
    $isAdmin      = (bool) $authUser?->hasRole('admin');
    $dispRate     = ($stats['total_prescriptions'] ?? 0) > 0
        ? round((($stats['dispensed_total'] ?? 0) / $stats['total_prescriptions']) * 100)
        : 0;
    $pipelineTotal = (int) ($stats['pending_prescriptions'] ?? 0) + (int) ($stats['dispensed_total'] ?? 0);
@endphp

<div class="pharm-dash">

    {{-- ── 3. Dual Stock & Expiry Alert Banners ── --}}
    @if(($stockStats['out_of_stock'] ?? 0) > 0 || ($stockStats['expired'] ?? 0) > 0 || ($stockStats['low_stock'] ?? 0) > 0 || ($stockStats['near_expiry'] ?? 0) > 0)
        <div class="pd-alerts-row">
            <div class="pd-alert-pill is-critical">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <i class="bi bi-exclamation-octagon-fill flex-shrink-0"></i>
                    <span>
                        <strong>Critical Stock &amp; Expiry Notice:</strong>
                        {{ $stockStats['out_of_stock'] ?? 0 }} Out-of-Stock, {{ $stockStats['expired'] ?? 0 }} Expired
                    </span>
                </div>
                @if(Route::has('pharmacy.inventory.items'))
                    <a href="{{ route('pharmacy.inventory.items', ['filter' => 'out']) }}" class="pd-alert-cta is-red">
                        View Details <i class="bi bi-arrow-right"></i>
                    </a>
                @endif
            </div>

            <div class="pd-alert-pill is-watch">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <i class="bi bi-box-seam-fill flex-shrink-0"></i>
                    <span>
                        <strong>Stock &amp; Near-Expiry Watch:</strong>
                        {{ $stockStats['low_stock'] ?? 0 }} Low Stock Medicines, {{ $stockStats['near_expiry'] ?? 0 }} Near-Expiry
                    </span>
                </div>
                @if(Route::has('pharmacy.medicines.index'))
                    <a href="{{ route('pharmacy.medicines.index', ['expiry' => 'expiring_soon']) }}" class="pd-alert-cta is-blue">
                        View Report <i class="bi bi-arrow-right"></i>
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- ── 4. Top 6 Operational & Sales KPI Cards ── --}}
    <div class="pd-kpi-grid">
        <a href="{{ route('pharmacy.prescriptions.index', ['queue' => 'pending']) }}" class="pd-kpi-card tone-blue">
            <div>
                <div class="pd-kpi-icon tone-blue"><i class="bi bi-prescription2"></i></div>
                <div class="pd-kpi-label">Pending Prescriptions</div>
                <div class="pd-kpi-value">{{ number_format($stats['pending_rx'] ?? $stats['pending_prescriptions']) }}</div>
            </div>
            <span class="pd-kpi-link tone-blue">Ready to Dispense <i class="bi bi-arrow-right"></i></span>
        </a>

        <a href="{{ route('pharmacy.prescriptions.index', ['queue' => 'pending']) }}" class="pd-kpi-card tone-green">
            <div>
                <div class="pd-kpi-icon tone-green"><i class="bi bi-pie-chart-fill"></i></div>
                <div class="pd-kpi-label">Partial Fulfillment</div>
                <div class="pd-kpi-value">{{ number_format($stats['partially_dispensed'] ?? 0) }}</div>
            </div>
            <span class="pd-kpi-link tone-green">Remaining Balance <i class="bi bi-arrow-right"></i></span>
        </a>

        <a href="{{ route('pharmacy.prescriptions.index', ['queue' => 'dispensed']) }}" class="pd-kpi-card tone-purple">
            <div>
                <div class="pd-kpi-icon tone-purple"><i class="bi bi-check-lg"></i></div>
                <div class="pd-kpi-label">Total Dispensed</div>
                <div class="pd-kpi-value">{{ number_format($stats['dispensed_total'] ?? 0) }}</div>
            </div>
            <span class="pd-kpi-link tone-purple">Completed Orders <i class="bi bi-arrow-right"></i></span>
        </a>

        <a href="{{ Route::has('pharmacy.dispensing.index') ? route('pharmacy.dispensing.index') : route('pharmacy.prescriptions.index') }}" class="pd-kpi-card tone-cyan">
            <div>
                <div class="pd-kpi-icon tone-cyan"><i class="bi bi-calendar2-check-fill"></i></div>
                <div class="pd-kpi-label">Dispensed Today</div>
                <div class="pd-kpi-value">{{ number_format($stats['dispensed_today'] ?? 0) }}</div>
            </div>
            <span class="pd-kpi-link tone-cyan">View Dispensed <i class="bi bi-arrow-right"></i></span>
        </a>

        <a href="{{ route('pharmacy.prescriptions.index', ['status' => 'Dispensed']) }}" class="pd-kpi-card tone-amber">
            <div>
                <div class="pd-kpi-icon tone-amber"><i class="bi bi-bar-chart-line-fill"></i></div>
                <div class="pd-kpi-label">Completed Prescriptions</div>
                <div class="pd-kpi-value">{{ number_format($stats['completed_prescriptions'] ?? $stats['dispensed_total'] ?? 0) }}</div>
            </div>
            <span class="pd-kpi-link tone-amber">{{ number_format($stats['total_prescriptions'] ?? 0) }} Total Prescriptions <i class="bi bi-arrow-right"></i></span>
        </a>

        <a href="{{ Route::has('pharmacy.pos.index') && $isPharmacist ? route('pharmacy.pos.index') : route('reports.pharmacy.activity') }}" class="pd-kpi-card tone-green">
            <div>
                <div class="pd-kpi-icon tone-green"><i class="bi bi-cash-coin"></i></div>
                <div class="pd-kpi-label">Sales Today</div>
                <div class="pd-kpi-value">&#8369;{{ number_format($stats['sales_today'] ?? 0, 2) }}</div>
            </div>
            <span class="pd-kpi-link tone-green">{{ number_format($stats['sales_today_count'] ?? 0) }} POS Sales <i class="bi bi-arrow-right"></i></span>
        </a>
    </div>

    {{-- ── 5. Pending Prescription Dispensing Queue Table ── --}}
    <div class="pd-card">
        <div class="pd-card-header">
            <h6 class="pd-card-title">
                <i class="bi bi-clock-fill"></i>Pending Prescription Dispensing Queue
            </h6>
            <a href="{{ route('pharmacy.prescriptions.index', ['queue' => 'pending']) }}" class="pd-link-more">
                View Full Queue <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="table-responsive">
            <table class="pd-table">
                <thead>
                    <tr>
                        <th>Rx Number</th>
                        <th>Patient</th>
                        <th>Ordering Doctor</th>
                        <th>Status</th>
                        <th>Prescribed Date</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pendingPrescriptionsList->take(6) as $rx)
                        <tr>
                            <td>
                                <a href="{{ route('pharmacy.prescriptions.show', $rx) }}" class="pd-rx-no">
                                    {{ $rx->prescription_no }}
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold" style="color: var(--pd-ink);">
                                    {{ $rx->patient->last_name }}, {{ $rx->patient->first_name }}
                                </div>
                                <div style="font-size: 0.74rem; color: var(--pd-muted);">
                                    Patient No: {{ $rx->patient->patient_no ?? 'N/A' }}
                                </div>
                            </td>
                            <td style="color: var(--pd-ink-secondary);">{{ $rx->doctor->name ?? 'Dr. Staff' }}</td>
                            <td>
                                <span class="pd-status-pill {{ $rx->isOnDispensingHold() ? 'is-hold' : '' }}">
                                    {{ $rx->isOnDispensingHold() ? 'Pending · Hold' : $rx->status }}
                                </span>
                            </td>
                            <td style="color: var(--pd-muted); white-space: nowrap;">
                                {{ ($rx->prescribed_at ?? $rx->created_at)?->format('M d, Y H:i') }}
                            </td>
                            <td class="text-end">
                                <a href="{{ route('pharmacy.prescriptions.show', $rx) }}"
                                   class="pd-eye-btn"
                                   title="View &amp; Dispense Prescription"
                                   aria-label="View Prescription {{ $rx->prescription_no }}">
                                    <i class="bi bi-eye-fill"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4" style="color: var(--pd-muted);">
                                <i class="bi bi-check2-circle fs-4 d-block mb-1 text-success"></i>
                                No pending prescriptions in queue. All prescriptions have been dispensed!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ── 6. Pharmacy Stock Directory (6 Stock & Expiry Scorecards) ── --}}
    <div>
        <div class="pd-stock-section-head">
            <h6 class="pd-stock-section-title">
                <i class="bi bi-box-seam text-primary"></i>Pharmacy Stock Directory
            </h6>
            <p class="pd-stock-section-sub">Read-only medication stock status, lot/batch information, and expiration monitoring.</p>
        </div>

        <div class="pd-kpi-grid">
            <a href="{{ route('pharmacy.medicines.index') }}" class="pd-kpi-card tone-green">
                <div>
                    <div class="pd-kpi-icon tone-green"><i class="bi bi-display"></i></div>
                    <div class="pd-kpi-label">Total Monitored</div>
                    <div class="pd-kpi-value">{{ number_format($stockStats['total_monitored'] ?? 0) }}</div>
                </div>
                <span class="pd-kpi-link tone-green">All Medicines <i class="bi bi-arrow-right"></i></span>
            </a>

            <a href="{{ route('pharmacy.medicines.index', ['stock' => 'in_stock']) }}" class="pd-kpi-card tone-blue">
                <div>
                    <div class="pd-kpi-icon tone-blue"><i class="bi bi-box-seam-fill"></i></div>
                    <div class="pd-kpi-label">In Stock</div>
                    <div class="pd-kpi-value">{{ number_format($stockStats['in_stock'] ?? 0) }}</div>
                </div>
                <span class="pd-kpi-link tone-blue">Available Stock <i class="bi bi-arrow-right"></i></span>
            </a>

            <a href="{{ route('pharmacy.medicines.index', ['stock' => 'low']) }}" class="pd-kpi-card tone-amber">
                <div>
                    <div class="pd-kpi-icon tone-amber"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div class="pd-kpi-label">Low Stock</div>
                    <div class="pd-kpi-value">{{ number_format($stockStats['low_stock'] ?? 0) }}</div>
                </div>
                <span class="pd-kpi-link tone-amber">Replenishment Needed <i class="bi bi-arrow-right"></i></span>
            </a>

            <a href="{{ route('pharmacy.medicines.index', ['stock' => 'out']) }}" class="pd-kpi-card tone-red">
                <div>
                    <div class="pd-kpi-icon tone-red"><i class="bi bi-slash-circle-fill"></i></div>
                    <div class="pd-kpi-label">Out-of-Stock Medicines</div>
                    <div class="pd-kpi-value">{{ number_format($stockStats['out_of_stock'] ?? 0) }}</div>
                </div>
                <span class="pd-kpi-link tone-red">Stock Exhausted <i class="bi bi-arrow-right"></i></span>
            </a>

            <a href="{{ route('pharmacy.medicines.index', ['expiry' => 'expiring_soon']) }}" class="pd-kpi-card tone-purple">
                <div>
                    <div class="pd-kpi-icon tone-purple"><i class="bi bi-hourglass-split"></i></div>
                    <div class="pd-kpi-label">Near-Expiry Medicines</div>
                    <div class="pd-kpi-value">{{ number_format($stockStats['near_expiry'] ?? 0) }}</div>
                </div>
                <span class="pd-kpi-link tone-purple">Within 90 Days <i class="bi bi-arrow-right"></i></span>
            </a>

            <a href="{{ route('pharmacy.medicines.index', ['stock' => 'out']) }}" class="pd-kpi-card tone-red">
                <div>
                    <div class="pd-kpi-icon tone-green"><i class="bi bi-alarm-fill"></i></div>
                    <div class="pd-kpi-label">Attention Required</div>
                    <div class="pd-kpi-value">{{ number_format($stockStats['attention_required'] ?? 0) }}</div>
                </div>
                <span class="pd-kpi-link tone-red">Out / Expired / Expiring ({{ $stockStats['expired'] ?? 0 }} Expired) <i class="bi bi-arrow-right"></i></span>
            </a>
        </div>
    </div>

    {{-- ── 7. Prescription Pipeline + Today's Operational & Payment Summary ── --}}
    <div class="row g-3">
        {{-- Prescription Pipeline Donut --}}
        <div class="col-lg-4">
            <div class="pd-card h-100">
                <div class="pd-card-header">
                    <div>
                        <h6 class="pd-card-title"><i class="bi bi-pie-chart-fill"></i>Prescription Pipeline</h6>
                        <p class="pd-card-sub">Status breakdown across pending and dispensed</p>
                    </div>
                </div>
                <div class="pd-pipeline-body">
                    <div class="pd-donut-wrap">
                        <canvas id="rxPipelineDonut"></canvas>
                        <div class="pd-donut-center">
                            <span class="pd-donut-total">{{ number_format($pipelineTotal) }}</span>
                            <span class="pd-donut-label">Total</span>
                        </div>
                    </div>
                    <div class="pd-donut-legend">
                        <div class="pd-legend-row">
                            <span class="pd-legend-left">
                                <span class="pd-legend-dot" style="background: #f59e0b;"></span>
                                Pending
                            </span>
                            <span class="pd-legend-count">{{ number_format($stats['pending_prescriptions'] ?? 0) }}</span>
                        </div>
                        <div class="pd-legend-row">
                            <span class="pd-legend-left">
                                <span class="pd-legend-dot" style="background: #0ea5e9;"></span>
                                Dispensed
                            </span>
                            <span class="pd-legend-count">{{ number_format($stats['dispensed_total'] ?? 0) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Today's Operational & Payment Summary --}}
        <div class="col-lg-8">
            <div class="pd-card h-100">
                <div class="pd-card-header">
                    <h6 class="pd-card-title">
                        <i class="bi bi-calendar-event-fill"></i>Today's Operational &amp; Payment Summary
                    </h6>
                    <span class="pd-date-badge">
                        <i class="bi bi-calendar3"></i>{{ now()->format('M d, Y') }}
                    </span>
                </div>
                <div class="p-3">
                    <div class="pd-summary-tiles">
                        <div class="pd-summary-tile is-blue">
                            <i class="bi bi-speedometer2 text-primary"></i>
                            <div class="pd-summary-tile-num text-primary">{{ number_format($stats['dispensed_today'] ?? 0) }}</div>
                            <div class="pd-summary-tile-label">Dispensed Today</div>
                        </div>
                        <div class="pd-summary-tile is-green">
                            <i class="bi bi-check-circle-fill text-success"></i>
                            <div class="pd-summary-tile-num text-success">{{ number_format($stats['dispensed_total'] ?? 0) }}</div>
                            <div class="pd-summary-tile-label">Total Dispensed</div>
                        </div>
                        <div class="pd-summary-tile is-amber">
                            <i class="bi bi-hourglass-split text-warning-emphasis"></i>
                            <div class="pd-summary-tile-num text-warning-emphasis">{{ number_format($stats['pending_prescriptions'] ?? 0) }}</div>
                            <div class="pd-summary-tile-label">Pending Queue</div>
                        </div>
                        <div class="pd-summary-tile is-purple">
                            <i class="bi bi-graph-up-arrow" style="color: #6d28d9;"></i>
                            <div class="pd-summary-tile-num" style="color: #6d28d9;">{{ $stats['pending_rate'] ?? 0 }}%</div>
                            <div class="pd-summary-tile-label">Pending Rate</div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold" style="color: var(--pd-ink-secondary);">Overall Dispensing Rate</span>
                            <span class="small fw-bold" style="color: var(--pd-ink);">{{ $dispRate }}%</span>
                        </div>
                        <div class="pd-progress-track">
                            <div class="pd-progress-fill" style="width: {{ min(100, max(0, $dispRate)) }}%;"></div>
                        </div>
                    </div>

                    <div class="mt-3 pt-3" style="border-top: 1px solid var(--pd-border);">
                        <div class="text-uppercase fw-bold mb-2" style="font-size: 0.68rem; letter-spacing: 0.04em; color: var(--pd-muted);">
                            POS Payment Method Distribution
                        </div>
                        <div class="pd-payment-grid">
                            @foreach($paymentBreakdown ?? ['Cash' => 0, 'GCash' => 0, 'Card' => 0, 'Hospital Billing' => 0] as $method => $amt)
                                <div class="pd-payment-tile">
                                    <div style="font-size: 0.72rem; color: var(--pd-muted);">{{ $method === 'GCash' ? 'G-Cash' : $method }}</div>
                                    <div class="fw-bold small mt-1" style="color: var(--pd-ink);">&#8369;{{ number_format((float) $amt, 2) }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 8. Analytics Charts: Prescription Trend + Medication Dispensing Trends ── --}}
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="pd-card h-100">
                <div class="pd-card-header">
                    <div>
                        <h6 class="pd-card-title"><i class="bi bi-graph-up"></i>Prescription Trend</h6>
                        <p class="pd-card-sub">Monthly prescription activity over time</p>
                    </div>
                    <select id="rxTrendPeriod" class="form-select form-select-sm" style="width: auto; border-radius: 8px; font-size: 0.78rem;">
                        <option value="6">Last 6 Months</option>
                        <option value="12">Last 12 Months</option>
                    </select>
                </div>
                <div class="p-3" style="height: 250px;">
                    <canvas id="rxTrendChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="pd-card h-100">
                <div class="pd-card-header">
                    <div>
                        <h6 class="pd-card-title"><i class="bi bi-bar-chart-fill"></i>Medication Dispensing Trends</h6>
                        <p class="pd-card-sub">Daily dispensing events (last 7 days)</p>
                    </div>
                </div>
                <div class="p-3" style="height: 250px;">
                    <canvas id="rxDispensingTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- ── 9. Bottom 3-Column Activity Feeds ── --}}
    <div class="row g-3">
        {{-- Column 1: Pending Prescriptions --}}
        <div class="col-lg-4">
            <div class="pd-card h-100">
                <div class="pd-card-header">
                    <h6 class="pd-card-title"><i class="bi bi-hourglass-split"></i>Pending Prescriptions</h6>
                    <a href="{{ route('pharmacy.prescriptions.index', ['queue' => 'pending']) }}" class="pd-link-more">
                        View All <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div>
                    @forelse(($awaitingDispensingQueue ?? collect())->take(5) as $drx)
                        <div class="pd-feed-item">
                            <div class="min-w-0">
                                <div class="pd-feed-title text-truncate">
                                    {{ $drx->prescription_no }} &bull; {{ $drx->patient->full_name ?? 'Patient' }}
                                </div>
                                <div class="pd-feed-sub">
                                    {{ $drx->doctor->name ?? 'Doctor' }}
                                    @if($drx->has_partial_dispensing)
                                        <span class="pd-partial-badge">{{ $drx->total_dispensed_quantity }}/{{ $drx->total_prescribed_quantity }} dispensed</span>
                                    @endif
                                </div>
                            </div>
                            <a href="{{ route('pharmacy.prescriptions.show', $drx) }}" class="pd-dispense-pill">Dispense</a>
                        </div>
                    @empty
                        <div class="text-center py-4 small" style="color: var(--pd-muted);">No pending prescriptions awaiting dispensing.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Column 2: Recent Dispensing Activities --}}
        <div class="col-lg-4">
            <div class="pd-card h-100">
                <div class="pd-card-header">
                    <h6 class="pd-card-title"><i class="bi bi-bag-check-fill"></i>Recent Dispensing Activities</h6>
                    @if(Route::has('pharmacy.dispensing.index'))
                        <a href="{{ route('pharmacy.dispensing.index') }}" class="pd-link-more">
                            View All <i class="bi bi-arrow-right"></i>
                        </a>
                    @endif
                </div>
                <div>
                    @forelse(($recentDispensing ?? collect())->take(5) as $disp)
                        @php
                            $dispPatientName = $disp->prescriptionItem?->prescription?->patient?->full_name
                                ?? $disp->prescription?->patient?->full_name
                                ?? 'Patient';
                        @endphp
                        <div class="pd-feed-item align-items-start">
                            <div class="d-flex align-items-start gap-2 min-w-0">
                                <span class="pd-check-dot" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                <div class="min-w-0">
                                    <div class="pd-feed-title">{{ $disp->dispensing_no ?? 'DISP-' . $disp->id }}</div>
                                    <div class="pd-feed-sub text-truncate">
                                        {{ $dispPatientName }} &bull; By {{ $disp->pharmacist?->name ?? 'Pharmacist' }}
                                    </div>
                                </div>
                            </div>
                            <span class="text-nowrap flex-shrink-0" style="font-size: 0.72rem; color: var(--pd-muted);">
                                {{ $disp->dispensed_at?->diffForHumans() ?? 'Recently' }}
                            </span>
                        </div>
                    @empty
                        <div class="text-center py-4 small" style="color: var(--pd-muted);">No recent dispensing records.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Column 3: Recent POS Sales --}}
        <div class="col-lg-4">
            <div class="pd-card h-100">
                <div class="pd-card-header">
                    <h6 class="pd-card-title"><i class="bi bi-receipt-cutoff"></i>Recent POS Sales</h6>
                    @if(Route::has('pharmacy.sales.index'))
                        <a href="{{ route('pharmacy.sales.index') }}" class="pd-link-more">
                            View All <i class="bi bi-arrow-right"></i>
                        </a>
                    @elseif(Route::has('pharmacy.pos.index') && $isPharmacist)
                        <a href="{{ route('pharmacy.pos.index') }}" class="pd-link-more">
                            View All <i class="bi bi-arrow-right"></i>
                        </a>
                    @endif
                </div>
                <div>
                    @forelse(($recentPosTransactions ?? collect())->take(5) as $ptxn)
                        <div class="pd-feed-item">
                            <div class="min-w-0">
                                <div class="pd-feed-title text-truncate">{{ $ptxn->transaction_no }}</div>
                                <div class="pd-feed-sub text-truncate">
                                    {{ $ptxn->customer_name ?? 'Walk-In' }} ({{ $ptxn->payment_method }})
                                </div>
                            </div>
                            <span class="fw-bold text-nowrap" style="color: #16a34a; font-size: 0.84rem;">
                                &#8369;{{ number_format((float) $ptxn->grand_total, 2) }}
                            </span>
                        </div>
                    @empty
                        <div class="text-center py-4 small" style="color: var(--pd-muted);">No POS transactions recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

</div>

<script type="application/json" id="rx-chart-data">
    {"pending": {{ (int) ($stats['pending_prescriptions'] ?? 0) }}, "dispensed": {{ (int) ($stats['dispensed_total'] ?? 0) }}}
</script>
<script type="application/json" id="rx-trend-6m">@json($rxTrend6m)</script>
<script type="application/json" id="rx-trend-12m">@json($rxTrend12m)</script>
<script type="application/json" id="rx-dispensing-7d">@json($dispensingTrend7d ?? [])</script>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
    function initPharmacyCharts() {
        if (typeof Chart === 'undefined') return;

        const isDark = document.documentElement.getAttribute('data-theme') === 'dark'
            || document.documentElement.getAttribute('data-bs-theme') === 'dark';
        const gridColor = isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(148, 163, 184, 0.22)';
        const tickColor = isDark ? '#94a3b8' : '#64748b';

        // 1. Prescription Pipeline Donut Chart
        const donutJsonEl = document.getElementById('rx-chart-data');
        const donutCanvas = document.getElementById('rxPipelineDonut');
        if (donutJsonEl && donutCanvas) {
            const d = JSON.parse(donutJsonEl.textContent || '{}');
            const pending = Number(d.pending || 0);
            const dispensed = Number(d.dispensed || 0);
            const hasData = (pending + dispensed) > 0;

            new Chart(donutCanvas, {
                type: 'doughnut',
                data: {
                    labels: hasData ? ['Pending', 'Dispensed'] : ['No Data'],
                    datasets: [{
                        data: hasData ? [pending, dispensed] : [1],
                        backgroundColor: hasData ? ['#F59E0B', '#0EA5E9'] : ['#CBD5E1'],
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

        // 2. Prescription Trend Smooth Area-Line Chart
        const t6El  = document.getElementById('rx-trend-6m');
        const t12El = document.getElementById('rx-trend-12m');
        const t6    = t6El ? JSON.parse(t6El.textContent || '[]') : [];
        const t12   = t12El ? JSON.parse(t12El.textContent || '[]') : [];

        let rxTrendChart = null;
        function renderRxTrend(data) {
            const canvas = document.getElementById('rxTrendChart');
            if (!canvas) return;
            if (rxTrendChart) {
                rxTrendChart.destroy();
                rxTrendChart = null;
            }
            if (!data || data.length === 0) return;

            const ctx = canvas.getContext('2d');
            const grad = ctx.createLinearGradient(0, 0, 0, 220);
            grad.addColorStop(0, 'rgba(37, 99, 235, 0.22)');
            grad.addColorStop(1, 'rgba(37, 99, 235, 0.01)');

            rxTrendChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.map(item => item.label),
                    datasets: [{
                        label: 'Prescriptions',
                        data: data.map(item => Number(item.total || 0)),
                        borderColor: '#2563EB',
                        backgroundColor: grad,
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 3.5,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#2563EB',
                        pointBorderColor: isDark ? '#111827' : '#FFFFFF',
                        pointBorderWidth: 1.5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: tickColor, font: { size: 11 } }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: gridColor },
                            ticks: { precision: 0, color: tickColor, font: { size: 11 } }
                        }
                    }
                }
            });
        }

        renderRxTrend(t6);
        const periodSel = document.getElementById('rxTrendPeriod');
        if (periodSel) {
            periodSel.addEventListener('change', function () {
                renderRxTrend(periodSel.value === '12' ? t12 : t6);
            });
        }

        // 3. Medication Dispensing Trends (7-Day Bar Chart)
        const dispEl = document.getElementById('rx-dispensing-7d');
        const dispCanvas = document.getElementById('rxDispensingTrendChart');
        if (dispEl && dispCanvas) {
            const dispData = JSON.parse(dispEl.textContent || '[]');
            if (dispData.length > 0) {
                new Chart(dispCanvas, {
                    type: 'bar',
                    data: {
                        labels: dispData.map(item => item.label),
                        datasets: [{
                            label: 'Dispensed Events',
                            data: dispData.map(item => Number(item.total || 0)),
                            backgroundColor: '#1D8FE1',
                            hoverBackgroundColor: '#1D6FEB',
                            borderRadius: 6,
                            maxBarThickness: 36
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: {
                                grid: { color: gridColor },
                                ticks: { color: tickColor, font: { size: 11 } }
                            },
                            y: {
                                beginAtZero: true,
                                grid: { color: gridColor },
                                ticks: { precision: 0, color: tickColor, font: { size: 11 } }
                            }
                        }
                    }
                });
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPharmacyCharts);
    } else {
        initPharmacyCharts();
    }
})();
</script>
@endpush
