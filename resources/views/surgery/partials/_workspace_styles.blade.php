<style>
    /* ══════════════════════════════════════════════════════════════════
       DTCS HIMS — SORS UNIFIED WORKSPACE UI
       Styled after Pharmacy Sales Records (sales-ws) Design System
    ══════════════════════════════════════════════════════════════════ */
    .sors-ws {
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
        --sw-red: #dc2626;
        --sw-radius: 14px;
        --sw-shadow: 0 3px 14px rgba(15, 23, 42, 0.045);

        color: var(--sw-ink);
        display: flex;
        flex-direction: column;
        gap: 16px;
        max-width: 100%;
        min-width: 0;
    }

    html[data-theme="dark"] .sors-ws,
    html[data-bs-theme="dark"] .sors-ws {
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
    .sors-ws .sw-top-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .sors-ws .sw-top-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .sors-ws .sw-top-icon {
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

    .sors-ws .sw-top-title {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.2;
    }

    .sors-ws .sw-top-sub {
        font-size: 0.8125rem;
        color: var(--sw-muted);
        margin: 2px 0 0 0;
    }

    .sors-ws .sw-top-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .sors-ws .sw-btn-export {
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
    }

    .sors-ws .sw-btn-export:hover {
        background: var(--sw-blue-hover);
        border-color: var(--sw-blue-hover);
    }

    .sors-ws .sw-btn-outline {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 36px;
        padding: 0 13px;
        border-radius: 9px;
        background: var(--sw-surface);
        border: 1px solid var(--sw-border-strong);
        color: var(--sw-ink-secondary) !important;
        font-size: 0.8125rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        box-shadow: var(--sw-shadow);
    }

    .sors-ws .sw-btn-outline:hover {
        background: var(--sw-blue-soft);
        border-color: #bfdbfe;
        color: var(--sw-blue) !important;
    }

    .sors-ws .sw-period-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 36px;
        padding: 0 12px;
        border-radius: 9px;
        background: var(--sw-surface);
        border: 1px solid var(--sw-border-strong);
        color: var(--sw-ink-secondary);
        font-size: 0.8125rem;
        font-weight: 600;
        box-shadow: var(--sw-shadow);
    }

    /* ── 2. Pastel Sparkline KPI Cards ── */
    .sors-ws .sw-kpi-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 12px;
    }

    .sors-ws .sw-kpi-grid-5 { grid-template-columns: repeat(5, minmax(0, 1fr)); }
    .sors-ws .sw-kpi-grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }

    .sors-ws .sw-kpi-card {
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
    }

    .sors-ws .sw-kpi-card.tone-blue    { background: linear-gradient(145deg, #f3f8ff 0%, #e5f0ff 100%); border-color: #d4e6ff; }
    .sors-ws .sw-kpi-card.tone-green   { background: linear-gradient(145deg, #f2fcf6 0%, #e2f8ec 100%); border-color: #c8f0da; }
    .sors-ws .sw-kpi-card.tone-purple  { background: linear-gradient(145deg, #f9f5ff 0%, #f1e8ff 100%); border-color: #e5d4ff; }
    .sors-ws .sw-kpi-card.tone-emerald { background: linear-gradient(145deg, #f1fcf7 0%, #dff7ec 100%); border-color: #c3eedb; }
    .sors-ws .sw-kpi-card.tone-amber   { background: linear-gradient(145deg, #fffaf2 0%, #ffefda 100%); border-color: #fde2ba; }
    .sors-ws .sw-kpi-card.tone-cyan    { background: linear-gradient(145deg, #f1fbfb 0%, #dff5f5 100%); border-color: #c5ecec; }
    .sors-ws .sw-kpi-card.tone-rose    { background: linear-gradient(145deg, #fff5f5 0%, #fee2e2 100%); border-color: #fecaca; }

    html[data-theme="dark"] .sors-ws .sw-kpi-card.tone-blue,
    html[data-theme="dark"] .sors-ws .sw-kpi-card.tone-green,
    html[data-theme="dark"] .sors-ws .sw-kpi-card.tone-purple,
    html[data-theme="dark"] .sors-ws .sw-kpi-card.tone-emerald,
    html[data-theme="dark"] .sors-ws .sw-kpi-card.tone-amber,
    html[data-theme="dark"] .sors-ws .sw-kpi-card.tone-cyan,
    html[data-theme="dark"] .sors-ws .sw-kpi-card.tone-rose {
        background: var(--sw-surface);
        border-color: var(--sw-border);
    }

    .sors-ws .sw-kpi-icon {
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

    .sors-ws .sw-kpi-icon.tone-blue    { background: #dbeafe; color: #1d4ed8; }
    .sors-ws .sw-kpi-icon.tone-green   { background: #dcfce7; color: #15803d; }
    .sors-ws .sw-kpi-icon.tone-purple  { background: #ede9fe; color: #7c3aed; }
    .sors-ws .sw-kpi-icon.tone-emerald { background: #d1fae5; color: #047857; }
    .sors-ws .sw-kpi-icon.tone-amber   { background: #fef3c7; color: #d97706; }
    .sors-ws .sw-kpi-icon.tone-cyan    { background: #ccfbf1; color: #0f766e; }
    .sors-ws .sw-kpi-icon.tone-rose    { background: #fee2e2; color: #dc2626; }

    .sors-ws .sw-kpi-body {
        position: relative;
        z-index: 2;
        min-width: 0;
        flex: 1;
    }

    .sors-ws .sw-kpi-label {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--sw-ink-secondary);
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .sors-ws .sw-kpi-val {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 1.38rem;
        font-weight: 700;
        color: var(--sw-ink);
        line-height: 1.15;
        margin-bottom: 4px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sors-ws .sw-kpi-sub {
        font-size: 0.71rem;
        color: var(--sw-muted);
        font-weight: 500;
        line-height: 1.25;
    }

    .sors-ws .sw-kpi-wave {
        position: absolute;
        right: 0;
        bottom: 0;
        width: 110px;
        height: 36px;
        pointer-events: none;
        opacity: 0.85;
        z-index: 1;
    }

    /* ── 3. Surface Cards, Alerts & Filter Panel ── */
    .sors-ws .sw-card {
        background: var(--sw-surface);
        border: 1px solid var(--sw-border);
        border-radius: var(--sw-radius);
        box-shadow: var(--sw-shadow);
        overflow: hidden;
        min-width: 0;
    }

    .sors-ws .sw-banner {
        background: var(--sw-surface);
        border: 1px solid var(--sw-border);
        border-radius: 12px;
        padding: 11px 16px;
        box-shadow: var(--sw-shadow);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .sors-ws .sw-banner.is-warning {
        background: linear-gradient(145deg, #fffbeb 0%, #fef3c7 100%);
        border-color: #fde68a;
    }

    html[data-theme="dark"] .sors-ws .sw-banner.is-warning {
        background: rgba(217, 119, 6, 0.14);
        border-color: rgba(251, 191, 36, 0.3);
    }

    .sors-ws .sw-card-header {
        padding: 14px 18px;
        border-bottom: 1px solid var(--sw-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: var(--sw-surface);
    }

    .sors-ws .sw-card-header-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .sors-ws .sw-section-icon {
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

    .sors-ws .sw-section-icon.is-green  { background: #15803d; }
    .sors-ws .sw-section-icon.is-amber  { background: #d97706; }
    .sors-ws .sw-section-icon.is-purple { background: #6d28d9; }
    .sors-ws .sw-section-icon.is-rose   { background: #dc2626; }
    .sors-ws .sw-section-icon.is-teal   { background: #0f766e; }

    .sors-ws .sw-card-title {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--sw-ink);
        margin: 0;
        line-height: 1.25;
    }

    .sors-ws .sw-card-sub {
        font-size: 0.76rem;
        color: var(--sw-muted);
        margin: 1px 0 0 0;
    }

    .sors-ws .sw-showing-pill {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 999px;
        background: var(--sw-surface-soft);
        border: 1px solid var(--sw-border);
        color: var(--sw-ink-secondary);
        font-size: 0.74rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .sors-ws .sw-filter-body {
        padding: 13px 18px;
        border-bottom: 1px solid var(--sw-border);
        background: var(--sw-surface);
    }

    .sors-ws .sw-filter-label {
        display: block;
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--sw-ink-secondary);
        margin-bottom: 5px;
        white-space: nowrap;
    }

    .sors-ws .sw-input-wrap {
        position: relative;
    }

    .sors-ws .sw-input-wrap i {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--sw-muted);
        font-size: 0.8rem;
        pointer-events: none;
    }

    .sors-ws .sw-input,
    .sors-ws .sw-select {
        width: 100%;
        height: 35px;
        border-radius: 8px;
        border: 1px solid var(--sw-border-strong);
        background: var(--sw-surface);
        color: var(--sw-ink);
        font-size: 0.79rem;
        padding: 0 10px;
        outline: none;
    }

    .sors-ws .sw-input.has-icon { padding-left: 29px; }

    .sors-ws .sw-input:focus,
    .sors-ws .sw-select:focus {
        border-color: var(--sw-blue);
        box-shadow: 0 0 0 3px rgba(29, 111, 235, 0.12);
    }

    .sors-ws .sw-btn-clear {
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
    }

    .sors-ws .sw-btn-clear:hover {
        background: var(--sw-surface-soft);
        color: var(--sw-ink);
    }

    .sors-ws .sw-btn-apply {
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
    }

    .sors-ws .sw-btn-apply:hover {
        background: var(--sw-blue-hover);
    }

    /* ── 4. Master Ledger Table ── */
    .sors-ws .sw-table-scroll {
        overflow-x: auto;
        scrollbar-width: thin;
        scrollbar-color: var(--sw-border-strong) transparent;
    }

    .sors-ws .sw-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin: 0;
        font-size: 0.8rem;
    }

    .sors-ws .sw-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #f5f8fc;
        color: var(--sw-ink-secondary);
        font-size: 0.73rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.025em;
        padding: 11px 12px;
        border-bottom: 1px solid var(--sw-border);
        white-space: nowrap;
    }

    html[data-theme="dark"] .sors-ws .sw-table thead th,
    html[data-bs-theme="dark"] .sors-ws .sw-table thead th {
        background: var(--sw-surface-soft);
    }

    .sors-ws .sw-table tbody td {
        padding: 12px 12px;
        border-bottom: 1px solid var(--sw-border);
        vertical-align: middle;
        color: var(--sw-ink);
    }

    .sors-ws .sw-table tbody tr:last-child td { border-bottom: 0; }
    .sors-ws .sw-table tbody tr:hover { background: rgba(29, 111, 235, 0.025); }
    .sors-ws .sw-table th:first-child,
    .sors-ws .sw-table td:first-child { padding-left: 18px; }
    .sors-ws .sw-table th:last-child,
    .sors-ws .sw-table td:last-child { padding-right: 16px; }

    .sors-ws .sw-txn-link {
        font-family: 'IBM Plex Mono', monospace;
        font-weight: 700;
        font-size: 0.79rem;
        color: var(--sw-blue);
        text-decoration: none;
        white-space: nowrap;
    }

    .sors-ws .sw-txn-link:hover { text-decoration: underline; }

    .sors-ws .sw-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.71rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .sors-ws .sw-pill-blue   { background: #e0edff; color: #1d4ed8; }
    .sors-ws .sw-pill-teal   { background: #ccfbf1; color: #0f766e; }
    .sors-ws .sw-pill-green  { background: #dcfce7; color: #15803d; }
    .sors-ws .sw-pill-amber  { background: #fef3c7; color: #b45309; }
    .sors-ws .sw-pill-red    { background: #fee2e2; color: #b91c1c; }
    .sors-ws .sw-pill-purple { background: #ede9fe; color: #6d28d9; }
    .sors-ws .sw-pill-slate  { background: #f1f5f9; color: #475569; }

    .sors-ws .sw-mini-stat {
        display: block;
        padding: 11px 13px;
        border-radius: 11px;
        border: 1px solid var(--sw-border);
        background: var(--sw-surface-soft);
        text-decoration: none !important;
        height: 100%;
    }

    .sors-ws .sw-mini-stat:hover {
        border-color: #bfdbfe;
        background: var(--sw-blue-soft);
    }

    .sors-ws .sw-mini-stat.is-danger {
        background: #fff5f5;
        border-color: #fecaca;
    }

    html[data-theme="dark"] .sors-ws .sw-mini-stat.is-danger {
        background: rgba(220, 38, 38, 0.14);
        border-color: rgba(248, 113, 113, 0.3);
    }

    .sors-ws .sw-card-footer {
        padding: 12px 18px;
        border-top: 1px solid var(--sw-border);
        background: var(--sw-surface);
    }

    @media (max-width: 1399.98px) {
        .sors-ws .sw-kpi-grid,
        .sors-ws .sw-kpi-grid-5 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }

    @media (max-width: 767.98px) {
        .sors-ws .sw-kpi-grid,
        .sors-ws .sw-kpi-grid-5,
        .sors-ws .sw-kpi-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (max-width: 575.98px) {
        .sors-ws .sw-kpi-grid,
        .sors-ws .sw-kpi-grid-5,
        .sors-ws .sw-kpi-grid-4 { grid-template-columns: 1fr; }
    }
</style>
