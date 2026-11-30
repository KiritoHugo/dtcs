@extends('layouts.app')

@section('title', 'Pharmacy Point of Sale (POS) — DTCS HIMS')

@php
    // Prepare preloaded cart items if a prescription was linked via ?prescription_id=...
    $initialCart = [];
    $unloadedRxItems = [];
    if ($linkedPrescription && $linkedPrescription->items->isNotEmpty() && ! $linkedPrescription->isException()) {
        foreach ($linkedPrescription->items as $rxItem) {
            $prescribedQty = (int) $rxItem->quantity;
            $prevDispQty   = (int) $rxItem->dispensed_quantity;
            $remainingQty  = (int) $rxItem->remaining_quantity;

            // Skip items that have already been fully dispensed
            if ($remainingQty <= 0 || $rxItem->status === 'Dispensed') {
                continue;
            }

            $matched = $catalog->first(function ($c) use ($rxItem) {
                return strcasecmp($c['medication_name'], $rxItem->medication_name) === 0
                    || stripos($c['medication_name'], $rxItem->medication_name) !== false
                    || (! empty($c['generic_name']) && stripos($rxItem->medication_name, $c['generic_name']) !== false);
            });

            if ($matched && $matched['can_sell'] && (int) $matched['available_quantity'] > 0) {
                $qtyToBill = max(1, min($remainingQty, (int) $matched['available_quantity']));
                $initialCart[] = [
                    'cartItemId'              => $matched['code'] . '-' . $rxItem->id . '-' . rand(100, 999),
                    'code'                    => $matched['code'],
                    'medication_name'         => $matched['medication_name'],
                    'generic_name'            => $matched['generic_name'],
                    'brand_name'              => $matched['brand_name'],
                    'strength'                => $matched['strength'],
                    'dosage_form'             => $matched['dosage_form'],
                    'unit_price'              => (float) $matched['unit_price'],
                    'available_quantity'      => (int) $matched['available_quantity'],
                    'requires_prescription'   => (bool) ($matched['requires_prescription'] ?? false),
                    'qty'                     => $qtyToBill,
                    'prescription_item_id'    => $rxItem->id,
                    'prescribed_qty'          => $prescribedQty,
                    'previously_dispensed_qty'=> $prevDispQty,
                    'remaining_qty'           => $remainingQty,
                    'rx_dosage'               => trim(implode(' · ', array_filter([$rxItem->dosage, $rxItem->frequency]))),
                ];
            } else {
                $unloadedRxItems[] = $rxItem->medication_name . ' (Rem: ' . $remainingQty . ')';
            }
        }
    }

    $currentPatientId = $linkedPrescription ? $linkedPrescription->patient_id : old('patient_id');
    $selectedPatient  = $currentPatientId ? $patients->firstWhere('id', $currentPatientId) : null;

    // Resolve Outpatient vs Inpatient authoritatively from the prescription patient's admission classification
    if ($linkedPrescription && $linkedPrescription->patient) {
        $rxAdmCtx = $linkedPrescription->patient->resolveAdmissionContext();
        $currentPatientType  = $rxAdmCtx['is_admitted'] ? 'Inpatient' : 'Outpatient';
        $currentCustomerName = $linkedPrescription->patient->full_name ?: 'Walk-In Customer';
    } else {
        $currentPatientType  = old('patient_type', 'Outpatient');
        $currentCustomerName = old('customer_name', 'Walk-In Customer');
    }

    $isDispenseFromRx = (bool) ($dispenseFromRx ?? false);
    $linkedPrescriptionPayload = ($linkedPrescription && ! $linkedPrescription->isException()) ? [
        'id'              => $linkedPrescription->id,
        'prescription_no' => $linkedPrescription->prescription_no,
        'doctor_name'     => $linkedPrescription->doctor?->name ?? 'Physician',
        'diagnosis'       => $linkedPrescription->diagnosis ?: 'Clinical Prescription',
        'status'          => $linkedPrescription->status,
        'patient_id'      => $linkedPrescription->patient_id,
        'patient_name'    => $linkedPrescription->patient?->full_name ?? $currentCustomerName,
        'patient_type'    => $currentPatientType,
        'dispense_mode'   => $isDispenseFromRx,
        'show_url'        => route('pharmacy.prescriptions.show', $linkedPrescription),
    ] : null;

    // Precompute category counts and stock alert summary for header notification
    $categoryCounts = ['ALL ITEMS' => $catalog->count()];
    foreach ($categories as $catName) {
        $upperCat = strtoupper($catName);
        if ($upperCat !== 'ALL ITEMS') {
            $categoryCounts[$upperCat] = $catalog->filter(fn ($m) => strcasecmp($m['category'] ?? '', $catName) === 0)->count();
        }
    }
    $lowStockCount = $catalog->filter(fn ($m) => ($m['stock_status_key'] ?? '') === 'low')->count();
    $outOfStockCount = $catalog->filter(fn ($m) => in_array($m['stock_status_key'] ?? '', ['out', 'expired'], true))->count();
@endphp

@push('styles')
<style>
    /* ══════════════════════════════════════════════════════════════════
       DTCS HIMS — PHARMACY POINT OF SALE (POS) WORKSTATION DESIGN SYSTEM
       Visual Identity: Deep Teal (#0f766e), Slate & Charcoal (#0f172a),
       Soft Neutral Gray (#f8fafc), Clean White Cards (#ffffff)
    ══════════════════════════════════════════════════════════════════ */
    .dtcs-pos-workspace {
        --pos-primary: #0f766e;
        --pos-primary-hover: #115e59;
        --pos-primary-dark: #134e4a;
        --pos-primary-light: #f0fdfa;
        --pos-primary-border: #99f6e4;
        --pos-accent: #0284c7;
        --pos-accent-hover: #0369a1;

        --pos-shell: #f1f5f9;
        --pos-surface: #ffffff;
        --pos-surface-soft: #f8fafc;
        --pos-surface-card: #ffffff;
        --pos-border: #e2e8f0;
        --pos-border-strong: #cbd5e1;
        --pos-border-subtle: #f1f5f9;

        --pos-ink: #0f172a;
        --pos-ink-secondary: #334155;
        --pos-muted: #64748b;

        --pos-success: #15803d;
        --pos-success-bg: #f0fdf4;
        --pos-success-border: #bbf7d0;

        --pos-warning: #b45309;
        --pos-warning-bg: #fffbeb;
        --pos-warning-border: #fde68a;

        --pos-danger: #dc2626;
        --pos-danger-bg: #fef2f2;
        --pos-danger-border: #fecaca;

        --pos-radius: 8px;
        --pos-radius-sm: 6px;
        --pos-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        --pos-shadow-md: 0 4px 10px -2px rgba(15, 23, 42, 0.08);

        display: flex;
        flex-direction: column;
        gap: 6px;
        color: var(--pos-ink);
        height: 100% !important;
        max-height: 100% !important;
        min-height: 0 !important;
        flex: 1 1 0% !important;
        overflow: hidden !important;
    }

    html[data-theme="dark"] .dtcs-pos-workspace,
    html[data-bs-theme="dark"] .dtcs-pos-workspace {
        --pos-primary: #14b8a6;
        --pos-primary-hover: #0d9488;
        --pos-primary-dark: #0f766e;
        --pos-primary-light: rgba(20, 184, 166, 0.12);
        --pos-primary-border: rgba(20, 184, 166, 0.35);
        --pos-accent: #38bdf8;
        --pos-accent-hover: #0284c7;

        --pos-shell: #0b1120;
        --pos-surface: #111827;
        --pos-surface-soft: #1e293b;
        --pos-surface-card: #111827;
        --pos-border: #334155;
        --pos-border-strong: #475569;
        --pos-border-subtle: #1e293b;

        --pos-ink: #f8fafc;
        --pos-ink-secondary: #cbd5e1;
        --pos-muted: #94a3b8;

        --pos-success: #4ade80;
        --pos-success-bg: rgba(21, 128, 61, 0.18);
        --pos-success-border: rgba(74, 222, 128, 0.32);

        --pos-warning: #fbbf24;
        --pos-warning-bg: rgba(180, 83, 9, 0.18);
        --pos-warning-border: rgba(251, 191, 36, 0.32);

        --pos-danger: #f87171;
        --pos-danger-bg: rgba(220, 38, 38, 0.18);
        --pos-danger-border: rgba(248, 113, 113, 0.32);
    }

    /* ── Lock Entire Screen to Viewport (Only #catalogScrollViewport and cart items scroll) ── */
    html:has(.dtcs-pos-workspace),
    body:has(.dtcs-pos-workspace),
    html.pos-screen-locked,
    body.pos-screen-locked {
        height: 100vh !important;
        max-height: 100vh !important;
        overflow: hidden !important;
    }

    body:has(.dtcs-pos-workspace) #main-content,
    body.pos-screen-locked #main-content {
        height: 100vh !important;
        max-height: 100vh !important;
        min-height: 0 !important;
        overflow: hidden !important;
        padding-top: calc(var(--topbar-height, 60px) + 54px + 8px) !important;
        padding-bottom: 8px !important;
        padding-left: 12px !important;
        padding-right: 12px !important;
        box-sizing: border-box !important;
        display: flex !important;
        flex-direction: column !important;
    }

    body:has(.dtcs-pos-workspace) .app-footer,
    body.pos-screen-locked .app-footer {
        display: none !important;
    }

    /* ── Section A: Compact Pharmacy Header (#page-titlebar integration) ── */
    #page-titlebar:has(.pos-top-bar),
    #page-titlebar.has-custom-titlebar {
        height: 52px !important;
        min-height: 52px !important;
        max-height: 52px !important;
        padding: 0.35rem 1rem !important;
        background: var(--pos-surface, #ffffff);
        border-bottom: 1px solid #e2e8f0;
        overflow: hidden;
    }

    .pos-top-bar {
        width: 100%;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px 12px;
    }

    .pos-header-identity {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .pos-header-icon {
        width: 34px;
        height: 34px;
        border-radius: 7px;
        background: #f0fdfa;
        border: 1px solid #99f6e4;
        color: #0f766e;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }

    .pos-header-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 11.5px;
        color: #64748b;
    }

    .pos-shift-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        background: #f0fdf4;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .pos-shift-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #15803d;
        display: inline-block;
    }

    .pos-header-stat-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 6px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 11.5px;
        color: #334155;
    }

    .pos-header-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 11.5px;
        font-weight: 600;
        color: #334155;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        text-decoration: none;
        transition: all 0.15s ease;
        cursor: pointer;
    }

    .pos-header-btn:hover {
        background: #f8fafc;
        border-color: #0f766e;
        color: #0f766e;
    }

    /* ── Main POS Two-Workspace Grid ── */
    .dtcs-pos-shell {
        width: 100%;
        flex: 1 1 0% !important;
        min-height: 0 !important;
        height: 100% !important;
        max-height: 100% !important;
        display: grid;
        grid-template-columns: minmax(0, 1fr) 390px;
        gap: 10px;
        align-items: stretch;
        overflow: hidden !important;
    }

    .pos-catalog-panel,
    .pos-order-panel {
        background: var(--pos-surface);
        border: 1px solid var(--pos-border);
        border-radius: var(--pos-radius);
        box-shadow: var(--pos-shadow);
        display: flex;
        flex-direction: column;
        min-height: 0 !important;
        height: 100% !important;
        max-height: 100% !important;
        overflow: hidden !important;
        flex: 1 1 0% !important;
    }

    /* ── Section B: Medicine Catalog Workspace ── */
    .pos-catalog-header {
        padding: 10px 14px;
        border-bottom: 1px solid var(--pos-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: var(--pos-surface);
        flex-shrink: 0;
    }

    .pos-catalog-title {
        font-size: 14px;
        font-weight: 700;
        color: var(--pos-ink);
        line-height: 1.2;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .pos-catalog-subtitle {
        font-size: 11px;
        color: var(--pos-muted);
        margin-top: 1px;
    }

    .pos-terminal-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 8px;
        border-radius: 6px;
        background: var(--pos-primary-light);
        color: var(--pos-primary);
        border: 1px solid var(--pos-primary-border);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.02em;
    }

    /* Category Navigation Bar — Wrap-friendly so all 8 categories stay readable without clipping */
    .pos-category-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px;
        padding: 7px 14px;
        background: var(--pos-surface-soft);
        border-bottom: 1px solid var(--pos-border);
        flex-shrink: 0;
    }

    .pos-category-btn {
        border: 1px solid transparent;
        background: transparent;
        color: var(--pos-muted);
        padding: 4px 9px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.01em;
        white-space: nowrap;
        cursor: pointer;
        transition: all 0.14s ease;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .pos-category-btn:hover {
        color: var(--pos-ink);
        background: var(--pos-surface);
        border-color: var(--pos-border);
    }

    .pos-category-btn.active {
        color: #ffffff;
        background: var(--pos-primary);
        border-color: var(--pos-primary);
        box-shadow: 0 1px 2px rgba(15, 118, 110, 0.2);
    }

    /* Search Input Toolbar */
    .pos-search-toolbar {
        display: flex;
        align-items: center;
        padding: 9px 14px;
        border-bottom: 1px solid var(--pos-border);
        background: var(--pos-surface);
        flex-shrink: 0;
    }

    .pos-search-wrap {
        position: relative;
        display: flex;
        align-items: center;
        width: 100%;
    }

    .pos-search-icon {
        position: absolute;
        left: 10px;
        color: var(--pos-muted);
        font-size: 12.5px;
        pointer-events: none;
    }

    .pos-search-input {
        width: 100%;
        height: 34px;
        border: 1px solid var(--pos-border-strong);
        border-radius: var(--pos-radius-sm);
        padding: 0 30px 0 31px;
        font-size: 12px;
        color: var(--pos-ink);
        background: var(--pos-surface);
        outline: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .pos-search-input:focus {
        border-color: var(--pos-primary);
        box-shadow: 0 0 0 2px rgba(15, 118, 110, 0.12);
    }

    .pos-search-clear {
        position: absolute;
        right: 7px;
        border: none;
        background: transparent;
        color: var(--pos-muted);
        font-size: 12px;
        padding: 2px 4px;
        cursor: pointer;
        display: none;
    }

    .pos-search-clear:hover {
        color: var(--pos-danger);
    }

    /* Independently Scrollable Catalog Container — ONLY this container scrolls */
    .pos-catalog-scroll {
        flex: 1 1 0% !important;
        min-height: 0 !important;
        height: 100%;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        padding: 8px 10px;
        background: var(--pos-surface-soft);
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 #f1f5f9;
    }

    .pos-catalog-scroll::-webkit-scrollbar {
        width: 6px;
    }
    .pos-catalog-scroll::-webkit-scrollbar-track {
        background: #f1f5f9;
    }
    .pos-catalog-scroll::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        border-radius: 4px;
    }
    .pos-catalog-scroll::-webkit-scrollbar-thumb:hover {
        background-color: #94a3b8;
    }

    .pos-product-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 6px;
        align-content: start;
    }

    /* Consistent Medicine Card Styling */
    .pos-product-card {
        border: 1px solid var(--pos-border);
        border-radius: var(--pos-radius-sm);
        background: var(--pos-surface-card);
        padding: 7px 8px;
        text-align: left;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 122px;
        height: 100%;
        cursor: pointer;
        transition: border-color 0.14s ease, box-shadow 0.14s ease, transform 0.1s ease;
        position: relative;
        color: var(--pos-ink);
    }

    .pos-product-card:hover:not(:disabled) {
        border-color: var(--pos-primary);
        box-shadow: var(--pos-shadow-md);
    }

    .pos-product-card:active:not(:disabled) {
        transform: translateY(1px);
    }

    .pos-product-card.in-cart {
        border-color: var(--pos-primary);
        background: linear-gradient(180deg, var(--pos-primary-light) 0%, var(--pos-surface-card) 45%);
    }

    .pos-product-card:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        background: var(--pos-surface-soft);
    }

    .pos-product-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 4px;
        width: 100%;
    }

    .pos-stock-badge {
        font-size: 10px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 999px;
        white-space: nowrap;
        line-height: 1.3;
    }

    .pos-stock-good {
        color: var(--pos-success);
        background: var(--pos-success-bg);
        border: 1px solid var(--pos-success-border);
    }

    .pos-stock-low {
        color: var(--pos-warning);
        background: var(--pos-warning-bg);
        border: 1px solid var(--pos-warning-border);
    }

    .pos-stock-out {
        color: var(--pos-danger);
        background: var(--pos-danger-bg);
        border: 1px solid var(--pos-danger-border);
    }

    .pos-product-body {
        display: flex;
        flex-direction: column;
        gap: 2px;
        flex: 1;
        width: 100%;
    }

    .pos-product-name {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--pos-ink);
        line-height: 1.25;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 29px;
    }

    .pos-product-generic {
        font-size: 10px;
        color: var(--pos-muted);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        display: block;
    }

    .pos-product-meta-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 3px;
        margin-top: 3px;
    }

    .pos-product-strength {
        font-size: 9.5px;
        font-weight: 600;
        color: var(--pos-ink-secondary);
        background: var(--pos-surface-soft);
        border: 1px solid var(--pos-border);
        padding: 1px 5px;
        border-radius: 4px;
    }

    .pos-rx-badge {
        font-size: 9px;
        font-weight: 700;
        color: var(--pos-danger);
        background: var(--pos-danger-bg);
        border: 1px solid var(--pos-danger-border);
        padding: 1px 5px;
        border-radius: 4px;
        display: inline-flex;
        align-items: center;
        gap: 2px;
    }

    .pos-product-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 4px;
        margin-top: 6px;
        padding-top: 6px;
        border-top: 1px solid var(--pos-border-subtle);
        width: 100%;
    }

    .pos-product-price {
        font-size: 12.5px;
        font-weight: 800;
        color: var(--pos-primary);
        font-variant-numeric: tabular-nums;
    }

    .pos-product-add {
        width: 22px;
        height: 22px;
        border-radius: 5px;
        background: var(--pos-primary-light);
        color: var(--pos-primary);
        border: 1px solid var(--pos-primary-border);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        font-weight: 800;
        line-height: 1;
        transition: all 0.14s ease;
    }

    .pos-product-card:hover:not(:disabled) .pos-product-add {
        background: var(--pos-primary);
        color: #ffffff;
        border-color: var(--pos-primary);
    }

    /* ── Section C: Order Summary — Right Workspace ── */
    .pos-order-heading {
        padding: 10px 14px;
        border-bottom: 1px solid var(--pos-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        background: var(--pos-surface);
        flex-shrink: 0;
    }

    /* Quick Actions Bar (Integrated 4-Button Bar: Discount, Patient Type, Receipts, Clear) */
    .dtcs-action-tabs {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 6px;
        padding: 8px 12px;
        background: var(--pos-surface-soft);
        border-bottom: 1px solid var(--pos-border);
        flex-shrink: 0;
    }

    .dtcs-action-btn {
        border: 1px solid var(--pos-border-strong);
        background: var(--pos-surface);
        color: var(--pos-ink-secondary);
        border-radius: var(--pos-radius-sm);
        padding: 6px 4px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        cursor: pointer;
        transition: all 0.14s ease;
        font-size: 13px;
    }

    .dtcs-action-btn:hover:not(:disabled) {
        border-color: var(--pos-primary);
        color: var(--pos-primary);
        background: var(--pos-primary-light);
    }

    .dtcs-action-btn.action-danger:hover:not(:disabled) {
        border-color: var(--pos-danger);
        color: var(--pos-danger);
        background: var(--pos-danger-bg);
    }

    .dtcs-action-btn:disabled {
        opacity: 0.48;
        cursor: not-allowed;
    }

    .dtcs-action-label {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.02em;
    }

    /* Transaction Type & Patient Context Section */
    .pos-context-strip {
        padding: 8px 12px;
        border-bottom: 1px solid var(--pos-border);
        background: var(--pos-surface);
        flex-shrink: 0;
    }

    /* Independently Scrollable Order Items List */
    .pos-order-items {
        flex: 1;
        min-height: 0;
        overflow-y: auto;
        padding: 8px 12px;
        display: flex;
        flex-direction: column;
        background: var(--pos-surface-soft);
    }

    .pos-order-item {
        border-radius: var(--pos-radius-sm);
        padding: 8px 10px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 8px;
    }

    .pos-order-item-heading {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        font-size: 12px;
        color: var(--pos-ink);
        line-height: 1.25;
    }

    .pos-edit-item-btn {
        border: 1px solid var(--pos-border);
        background: var(--pos-surface-soft);
        color: var(--pos-muted);
        border-radius: 4px;
        width: 22px;
        height: 22px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
        transition: all 0.12s ease;
    }

    .pos-edit-item-btn:hover {
        border-color: var(--pos-primary);
        color: var(--pos-primary);
        background: var(--pos-primary-light);
    }

    .pos-qty-stepper-btn {
        width: 22px;
        height: 22px;
        border-radius: 4px;
        border: 1px solid var(--pos-border-strong);
        background: var(--pos-surface-soft);
        color: var(--pos-ink);
        font-size: 12px;
        font-weight: 800;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .pos-qty-stepper-btn:hover {
        border-color: var(--pos-primary);
        color: var(--pos-primary);
        background: var(--pos-primary-light);
    }

    .pos-qty-badge {
        min-width: 26px;
        text-align: center;
        font-size: 12px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        color: var(--pos-ink);
    }

    .pos-item-price {
        font-size: 12.5px;
        font-weight: 800;
        color: var(--pos-ink);
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    /* Fixed Bottom Financial Summary & Payment Button */
    .pos-order-footer {
        border-top: 1px solid var(--pos-border);
        background: var(--pos-surface);
        padding: 10px 14px 12px;
        flex-shrink: 0;
    }

    .pos-summary {
        display: flex;
        flex-direction: column;
        gap: 4px;
        padding-bottom: 8px;
        border-bottom: 1px dashed var(--pos-border-strong);
    }

    .pos-summary-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 11.5px;
        color: var(--pos-muted);
    }

    .pos-summary-row strong {
        color: var(--pos-ink-secondary);
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .pos-total-row {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        padding: 8px 0;
        font-size: 14px;
        font-weight: 800;
        color: var(--pos-ink);
    }

    .pos-total-row #total {
        font-size: 18px;
        font-weight: 900;
        color: var(--pos-primary);
        font-variant-numeric: tabular-nums;
    }

    .pos-pay-btn {
        width: 100%;
        height: 40px;
        border: none;
        border-radius: var(--pos-radius-sm);
        background: var(--pos-primary);
        color: #ffffff;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.01em;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        cursor: pointer;
        transition: background 0.15s ease, opacity 0.15s ease;
    }

    .pos-pay-btn:hover:not(:disabled) {
        background: var(--pos-primary-hover);
    }

    .pos-pay-btn.inpatient-mode {
        background: #b45309;
    }

    .pos-pay-btn.inpatient-mode:hover:not(:disabled) {
        background: #92400e;
    }

    .pos-pay-btn:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    /* ── Skeleton Loading & ECG Heartbeat Indicator ── */
    @keyframes posShimmer {
        0% { background-position: -200% 0; }
        100% { background-position: 200% 0; }
    }

    .pos-skeleton-card {
        border: 1px solid var(--pos-border);
        border-radius: var(--pos-radius-sm);
        background: var(--pos-surface);
        padding: 11px;
        min-height: 146px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .pos-skeleton-bar {
        border-radius: 4px;
        background: linear-gradient(90deg, #e2e8f0 25%, #f1f5f9 50%, #e2e8f0 75%);
        background-size: 200% 100%;
        animation: posShimmer 1.2s infinite linear;
    }

    @keyframes ecgDash {
        0% { stroke-dashoffset: 120; }
        100% { stroke-dashoffset: 0; }
    }

    .pos-ecg-svg path {
        stroke-dasharray: 120;
        animation: ecgDash 1.4s linear infinite;
    }

    /* ── Toast Notification Stack ── */
    .pos-toast-stack {
        position: fixed;
        bottom: 18px;
        right: 18px;
        z-index: 2100;
        display: flex;
        flex-direction: column;
        gap: 6px;
        max-width: 340px;
        pointer-events: none;
    }

    .pos-toast-item {
        pointer-events: auto;
        background: #0f172a;
        color: #f8fafc;
        border-left: 4px solid #14b8a6;
        border-radius: 6px;
        padding: 9px 12px;
        font-size: 12px;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.25);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .pos-toast-item.toast-error {
        border-left-color: #ef4444;
    }

    .pos-toast-item.toast-warning {
        border-left-color: #f59e0b;
    }

    /* ── Modal Backdrop & Dialogs ── */
    .pos-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(2px);
        z-index: 2000;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }

    .pos-modal-backdrop.show {
        display: flex;
    }

    .pos-modal-card {
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        width: min(460px, 96vw);
        max-height: 92vh;
        overflow-y: auto;
        padding: 18px 20px;
        box-shadow: 0 20px 25px -5px rgba(15, 23, 42, 0.18);
        position: relative;
    }

    .pos-modal-card h2 {
        font-size: 16px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 4px;
    }

    .pos-modal-card p {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 12px;
    }

    .pos-patient-table-scroll {
        max-height: 240px;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior: contain;
    }

    .pos-patient-table-scroll::-webkit-scrollbar {
        width: 6px;
    }

    .pos-patient-table-scroll::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 4px;
    }

    .pos-patient-table-scroll::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }

    .pos-patient-table-scroll::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }

    .pos-modal-card label {
        display: block;
        font-size: 11.5px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 4px;
    }

    .pos-modal-card input[type="text"],
    .pos-modal-card input[type="number"],
    .pos-modal-card select {
        width: 100%;
        padding: 7px 10px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-size: 12.5px;
        color: #0f172a;
        background: #ffffff;
        margin-bottom: 10px;
    }

    .pos-modal-card input[readonly],
    .pos-modal-card input:read-only {
        background: #f1f5f9 !important;
        border-color: #cbd5e1 !important;
        color: #1e293b !important;
        font-weight: 700 !important;
        cursor: not-allowed !important;
        box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.05) !important;
    }

    .pos-readonly-field {
        position: relative;
        display: flex;
        align-items: center;
        width: 100%;
        margin-bottom: 10px;
    }

    .pos-readonly-field .pos-readonly-icon {
        position: absolute;
        left: 10px;
        color: var(--pos-primary);
        font-size: 13.5px;
        pointer-events: none;
    }

    .pos-readonly-field input[readonly] {
        padding-left: 32px !important;
        margin-bottom: 0 !important;
    }

    html[data-theme="dark"] .pos-modal-card input[readonly],
    html[data-bs-theme="dark"] .pos-modal-card input[readonly] {
        background: #1e293b !important;
        border-color: #334155 !important;
        color: #f8fafc !important;
    }

    .pos-modal-info {
        padding: 8px 10px;
        border-radius: 6px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #334155;
        font-size: 11.5px;
        margin-bottom: 10px;
    }

    .pos-modal-error {
        display: none;
        padding: 8px 10px;
        border-radius: 6px;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #dc2626;
        font-size: 11.5px;
        font-weight: 600;
        margin-bottom: 10px;
    }

    .pos-modal-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #e2e8f0;
    }

    .pos-modal-actions button {
        padding: 7px 14px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 700;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        cursor: pointer;
    }

    .pos-modal-actions button.btn-primary-action {
        background: #0f766e;
        border-color: #0f766e;
        color: #ffffff;
    }

    .pos-modal-actions button.btn-primary-action:hover {
        background: #115e59;
    }

    /* Discount Modal Grid */
    .pos-discount-dialog {
        width: min(740px, 96vw);
    }

    .pos-discount-close {
        position: absolute;
        top: 14px;
        right: 16px;
        border: none;
        background: transparent;
        color: #64748b;
        cursor: pointer;
    }

    .pos-discount-layout {
        display: grid;
        grid-template-columns: 1.15fr 1fr;
        gap: 16px;
        margin-top: 8px;
    }

    .pos-discount-section-title {
        font-size: 12px;
        font-weight: 800;
        color: #0f172a;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .pos-discount-section-subtitle {
        font-size: 11px;
        color: #64748b;
        margin-bottom: 8px;
    }

    .pos-discount-rate-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 6px 10px;
        border-radius: 6px;
        background: #f0fdfa;
        border: 1px solid #99f6e4;
        margin-bottom: 8px;
    }

    .pos-rate-btn-group {
        display: inline-flex;
        gap: 4px;
    }

    .pos-rate-pill {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        border-radius: 5px;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
    }

    .pos-rate-pill.active {
        background: #0f766e;
        color: #ffffff;
        border-color: #0f766e;
    }

    .pos-discount-card-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
    }

    .pos-discount-type-card {
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        padding: 8px 10px;
        background: #ffffff;
        cursor: pointer;
        transition: all 0.14s ease;
    }

    .pos-discount-type-card.active {
        border-color: #0f766e;
        background: #f0fdfa;
        box-shadow: 0 0 0 1px #0f766e;
    }

    .pos-discount-type-card .card-icon {
        font-size: 15px;
        color: #0f766e;
    }

    .pos-discount-type-card .card-title {
        font-size: 12px;
        font-weight: 700;
        color: #0f172a;
    }

    .pos-discount-type-card .card-subtitle {
        font-size: 10.5px;
        color: #64748b;
    }

    .pos-discount-apply-btn {
        width: 100%;
        padding: 10px;
        border-radius: 6px;
        background: #0f766e;
        color: #ffffff;
        font-weight: 700;
        font-size: 13px;
        border: none;
        cursor: pointer;
    }

    .pos-discount-apply-btn:hover {
        background: #115e59;
    }

    /* ── Responsive Breakpoints ── */
    @media (max-width: 991.98px) {
        .dtcs-pos-shell {
            grid-template-columns: 1fr;
            overflow: visible !important;
            height: auto !important;
        }
        .pos-catalog-panel {
            min-height: 520px;
        }
        .pos-order-panel {
            min-height: 460px;
        }
        .pos-discount-layout {
            grid-template-columns: 1fr;
        }
        .pos-product-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        }
    }

    @media (max-width: 640px) {
        .pos-product-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
    }
</style>
@endpush

{{-- ══════════════════════════════════════════════════════════════════════════
   SECTION A: COMPACT PHARMACY HEADER
══════════════════════════════════════════════════════════════════════════ --}}
@section('page-titlebar-custom')
<div class="pos-top-bar">
    <div class="pos-header-identity">
        <div class="pos-header-icon" title="Pharmacy POS Terminal">
            <i class="bi bi-capsule-pill"></i>
        </div>
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h1 class="fs-6 fw-bold mb-0 text-body">Point of Sale</h1>
            </div>
            <div class="pos-header-meta">
                <span>Pharmacist: <strong class="text-body">{{ auth()->user()->name }}</strong></span>
            </div>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 flex-wrap">
        {{-- Today's Shift Summary --}}
        <div class="pos-header-stat-chip" title="Current shift completed sales total">
            <i class="bi bi-cash-stack text-success"></i>
            <span class="text-muted">Today's Shift:</span>
            <strong class="text-body font-monospace">₱{{ number_format($shiftStats['net_sales'], 2) }}</strong>
            <span class="text-muted">({{ $shiftStats['completed_count'] }} sales)</span>
        </div>

        {{-- Prescription Management Shortcut --}}
        <a href="{{ route('pharmacy.prescriptions.index') }}" class="pos-header-btn" title="Open Prescription Management">
            <i class="bi bi-file-earmark-medical text-primary"></i>
            <span>Prescriptions</span>
        </a>
    </div>
</div>
@endsection

@section('content')
<div class="dtcs-pos-workspace">

    {{-- Session Flash & Validation Notifications (deduplicated) --}}
    @php
        $uniqueValidationErrors = $errors->any() ? array_values(array_unique($errors->all())) : [];
        $flashError = session('error');
        $showFlashError = $flashError && ! in_array($flashError, $uniqueValidationErrors, true);
    @endphp
    @if ($showFlashError)
        <div class="alert alert-danger mb-0 py-1.5 px-3 small border d-flex align-items-center justify-content-between gap-2 flex-shrink-0">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-octagon-fill text-danger flex-shrink-0"></i>
                <div>{{ $flashError }}</div>
            </div>
            <button type="button" class="btn-close btn-sm" onclick="this.parentElement.remove()" aria-label="Close"></button>
        </div>
    @endif
    @if (session('success'))
        <div class="alert alert-success mb-0 py-1.5 px-3 small border d-flex align-items-center justify-content-between gap-2 flex-shrink-0">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill text-success flex-shrink-0"></i>
                <div>{{ session('success') }}</div>
            </div>
            <button type="button" class="btn-close btn-sm" onclick="this.parentElement.remove()" aria-label="Close"></button>
        </div>
    @endif

    @if (! empty($uniqueValidationErrors))
        <div class="alert alert-danger mb-0 py-1.5 px-3 small border flex-shrink-0">
            <div class="fw-bold d-flex align-items-center gap-1 mb-1">
                <i class="bi bi-exclamation-octagon-fill"></i> Unable to complete POS transaction:
            </div>
            <ul class="mb-0 ps-3">
                @foreach ($uniqueValidationErrors as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════
       MAIN POS WORKSPACE: SECTION B (CATALOG) + SECTION C (ORDER SUMMARY)
    ══════════════════════════════════════════════════════════════════════ --}}
    <main class="dtcs-pos-shell">

        {{-- ── SECTION B: MEDICINE CATALOG — MAIN WORKSPACE ── --}}
        <section class="pos-catalog-panel" aria-label="Medicine Catalog">
            <header class="pos-catalog-header">
                <div>
                    <div class="pos-catalog-title">
                        <span>Pharmacy Point of Sale</span>
                        {{-- Subtle ECG Heartbeat Indicator (shown during filtering/loading) --}}
                        <span id="catalogEcgIndicator" class="d-none align-items-center gap-1 text-teal-700 small" style="font-size: 10.5px;">
                            <svg class="pos-ecg-svg" width="36" height="14" viewBox="0 0 60 20" fill="none">
                                <path d="M0 10 H15 L20 3 L26 18 L32 2 L37 14 L42 10 H60" stroke="#0f766e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                    </div>
                    <div class="pos-catalog-subtitle">Medicine Catalog, Formulary Stock &amp; Dispensing Sales</div>
                </div>
            </header>

            {{-- Category Navigation Bar (All 8 Categories Preserved & Wrap-Safe) --}}
            <nav class="pos-category-bar" id="posCategoryTabs" aria-label="Medicine Categories">
                @foreach($categories as $cat)
                    @php
                        $isActive = strcasecmp($selectedCategory, $cat) === 0;
                        $upperCat = strtoupper($cat);
                    @endphp
                    <button type="button"
                            class="pos-category-btn {{ $isActive ? 'active' : '' }}"
                            data-category="{{ $upperCat }}"
                            onclick="posFilterCategory('{{ addslashes($cat) }}')">
                        <span>{{ $cat }}</span>
                    </button>
                @endforeach
            </nav>

            {{-- Search Input Toolbar --}}
            <div class="pos-search-toolbar">
                <div class="pos-search-wrap">
                    <i class="bi bi-search pos-search-icon"></i>
                    <input class="pos-search-input"
                           id="search"
                           name="search"
                           type="search"
                           value="{{ $searchQuery }}"
                           oninput="posFilterCatalogClientSide()"
                           onkeydown="posOnSearchKeyDown(event)"
                           placeholder="Search by medicine name, generic name, or SKU code (Enter to add)..."
                           aria-label="Search medicine or SKU">
                    <button type="button"
                            id="clearSearchBtn"
                            class="pos-search-clear"
                            onclick="posResetCatalogFilters()"
                            title="Clear search">
                        <i class="bi bi-x-circle-fill"></i>
                    </button>
                </div>
            </div>

            {{-- Independently Scrolling Medicine Catalog Grid --}}
            <div class="pos-catalog-scroll" id="catalogScrollViewport">

                {{-- Skeleton Loading Placeholder Grid (briefly shown during category transitions) --}}
                <div class="pos-product-grid d-none" id="catalogSkeletonGrid" aria-hidden="true">
                    @for($s = 0; $s < 24; $s++)
                        <div class="pos-skeleton-card">
                            <div class="d-flex justify-content-end">
                                <div class="pos-skeleton-bar" style="width: 68px; height: 14px;"></div>
                            </div>
                            <div class="my-2">
                                <div class="pos-skeleton-bar mb-1" style="width: 85%; height: 14px;"></div>
                                <div class="pos-skeleton-bar mb-1" style="width: 60%; height: 11px;"></div>
                                <div class="pos-skeleton-bar" style="width: 45%; height: 12px;"></div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <div class="pos-skeleton-bar" style="width: 55px; height: 16px;"></div>
                                <div class="pos-skeleton-bar" style="width: 24px; height: 24px;"></div>
                            </div>
                        </div>
                    @endfor
                </div>

                {{-- Medicine Cards Grid --}}
                <div class="pos-product-grid" id="productGrid">
                    @forelse($filteredCatalog as $med)
                        @php
                            $qty = (int) $med['available_quantity'];
                            if (($med['stock_status_key'] ?? '') === 'expired') {
                                $stockBadgeClass = 'pos-stock-out';
                                $stockBadgeText  = 'Expired';
                            } elseif ($med['stock_status_key'] === 'out' || $qty <= 0) {
                                $stockBadgeClass = 'pos-stock-out';
                                $stockBadgeText  = 'Out of Stock';
                            } elseif ($med['stock_status_key'] === 'low' || $qty <= $med['reorder_level']) {
                                $stockBadgeClass = 'pos-stock-low';
                                $stockBadgeText  = $qty . ' Low Stock';
                            } else {
                                $stockBadgeClass = 'pos-stock-good';
                                $stockBadgeText  = $qty . ' Available';
                            }

                            $form = strtolower($med['dosage_form'] ?? 'tablet');
                            $iconClass = match(true) {
                                str_contains($form, 'syrup') || str_contains($form, 'bottle') || str_contains($form, 'suspension') || str_contains($form, 'liquid') => 'bi-droplet-half',
                                str_contains($form, 'vial') || str_contains($form, 'ampoule') || str_contains($form, 'injection') => 'bi-eyedropper',
                                str_contains($form, 'capsule') => 'bi-capsule',
                                str_contains($form, 'ointment') || str_contains($form, 'cream') => 'bi-bandaid',
                                str_contains($form, 'spray') || str_contains($form, 'inhaler') || str_contains($form, 'nebule') => 'bi-wind',
                                default => 'bi-capsule-pill',
                            };
                        @endphp

                        <button class="pos-product-card"
                                type="button"
                                id="card_product_{{ $med['code'] }}"
                                data-code="{{ strtolower($med['code']) }}"
                                data-barcode="{{ strtolower($med['barcode']) }}"
                                data-name="{{ strtolower($med['medication_name']) }}"
                                data-generic="{{ strtolower($med['generic_name']) }}"
                                data-brand="{{ strtolower($med['brand_name']) }}"
                                data-category="{{ strtoupper($med['category']) }}"
                                data-stock-status="{{ strtolower($med['stock_status_key'] ?? 'in_stock') }}"
                                {{ ! $med['can_sell'] ? 'disabled' : '' }}
                                onclick="posAddProductToCart('{{ $med['code'] }}')">
                            <div class="pos-product-top">
                                <span class="pos-product-sku font-monospace text-muted" style="font-size: 9px; font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="SKU: {{ $med['code'] }}">{{ $med['code'] }}</span>
                                <span class="pos-stock-badge {{ $stockBadgeClass }}">
                                    {{ $stockBadgeText }}
                                </span>
                            </div>

                            <div class="pos-product-body">
                                <span class="pos-product-name" title="{{ $med['medication_name'] }}">{{ $med['medication_name'] }}</span>
                                <span class="pos-product-generic" title="Generic: {{ $med['generic_name'] ?: $med['medication_name'] }}">
                                    {{ $med['generic_name'] ?: $med['medication_name'] }}
                                </span>
                                <div class="pos-product-meta-row">
                                    <span class="pos-product-strength">
                                        {{ $med['strength'] ?: 'Standard' }} &bull; {{ $med['dosage_form'] ?: 'Unit' }}
                                    </span>
                                    @if(!empty($med['requires_prescription']))
                                        <span class="pos-rx-badge" title="Doctor Prescription Required">
                                            <i class="bi bi-file-earmark-medical-fill"></i> Rx Required
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="pos-product-bottom">
                                <span class="pos-product-price">₱ {{ number_format($med['unit_price'], 2) }}</span>
                                <span class="pos-product-add" title="{{ $med['can_sell'] ? 'Add to order' : 'Unavailable' }}">+</span>
                            </div>
                        </button>
                    @empty
                        <div class="p-4 text-center text-muted small" style="grid-column: 1 / -1;">
                            No products match your search or category filter.
                        </div>
                    @endforelse
                </div>

                {{-- Client-Side Search / Filter Empty State --}}
                <div id="catalogEmptyState" class="text-center py-5 px-3 d-none">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle border bg-white mb-2" style="width: 48px; height: 48px; color: #64748b;">
                        <i class="bi bi-search fs-5"></i>
                    </div>
                    <h6 class="fw-bold mb-1" style="font-size: 13.5px; color: var(--pos-ink);">No Matching Medicines Found</h6>
                    <p class="text-muted small mb-3" style="font-size: 11.5px;">
                        No medicine matched your current search query or selected category tab.
                    </p>
                    <button type="button" class="pos-header-btn" onclick="posResetCatalogFilters()">
                        <i class="bi bi-arrow-counterclockwise"></i> Reset Search &amp; Category
                    </button>
                </div>
            </div>
        </section>

        {{-- ── SECTION C: ORDER SUMMARY — RIGHT WORKSPACE ── --}}
        <aside class="pos-order-panel" aria-label="Order Summary and Checkout">
            <div class="pos-order-heading">
                <div class="d-flex align-items-center gap-2">
                    <strong style="font-size: 14px;">Order Summary</strong>
                    <span id="rxOrderWarningBadge" class="pos-rx-badge d-none" title="Order contains prescription-required items">
                        <i class="bi bi-shield-exclamation"></i> Rx Item
                    </span>
                </div>
                <span class="pos-terminal-badge" id="orderCount">0 Items</span>
            </div>

            {{-- Quick Actions Bar (Discount, Patient Type, Receipts, Clear) --}}
            <nav class="dtcs-action-tabs" aria-label="Order Quick Actions">
                <button class="dtcs-action-btn" id="discountButton" type="button" title="Apply statutory or custom discount" onclick="posOpenDiscountModal()">
                    <i class="bi bi-percent"></i>
                    <span class="dtcs-action-label">Discount</span>
                </button>

                <button class="dtcs-action-btn" id="patientTypeButton" type="button" title="Select patient type or link hospital patient" onclick="posOpenPatientModal()">
                    <i class="bi bi-hospital"></i>
                    <span class="dtcs-action-label">Patient Type</span>
                </button>

                <button class="dtcs-action-btn" id="receiptsButton" type="button" title="View recent POS receipts" onclick="posOpenRecentReceiptsModal()">
                    <i class="bi bi-receipt"></i>
                    <span class="dtcs-action-label">Receipts</span>
                </button>

                <button class="dtcs-action-btn action-danger" id="clearButton" type="button" title="Clear current order" onclick="posClearOrder()">
                    <i class="bi bi-trash3"></i>
                    <span class="dtcs-action-label">Clear</span>
                </button>
            </nav>

            {{-- Patient / Prescription Context Strip --}}
            <div class="pos-context-strip" style="{{ ($selectedPatient || $linkedPrescription || strtolower($currentPatientType ?? '') === 'inpatient') ? '' : 'display: none;' }}">
                {{-- Linked Prescription Banner --}}
                <div id="posLinkedRxBanner" class="p-2 rounded border mb-1.5 small" style="{{ $linkedPrescriptionPayload ? 'display: block;' : 'display: none;' }} background: #f0fdfa; border-color: #99f6e4 !important; font-size: 11px; color: #0f172a;">
                    <div class="d-flex justify-content-between align-items-center gap-1">
                        <span class="fw-bold text-truncate" style="color: #087c73;">
                            <i class="bi bi-prescription2 me-1"></i>
                            <span id="posLinkedRxNo" class="font-monospace">{{ $linkedPrescriptionPayload['prescription_no'] ?? '' }}</span>
                        </span>
                        <span id="posLinkedRxModeBadge" class="badge bg-teal text-white" style="background: #087c73; font-size: 9.5px;">
                            {{ $isDispenseFromRx ? 'Dispense & Bill' : 'Rx Linked' }}
                        </span>
                    </div>
                    <div class="text-muted text-truncate mt-0.5" style="font-size: 10.5px;">
                        <span id="posLinkedRxDoctor">{{ $linkedPrescriptionPayload['doctor_name'] ?? '' }}</span>
                        &bull;
                        <span id="posLinkedRxDiagnosis">{{ $linkedPrescriptionPayload['diagnosis'] ?? '' }}</span>
                    </div>
                    @if(! empty($unloadedRxItems))
                        <div class="mt-1 p-1 rounded bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 10px;">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Unavailable / out-of-stock Rx item(s) skipped: {{ implode(', ', $unloadedRxItems) }}
                        </div>
                    @endif
                </div>

                {{-- Inpatient / Selected Patient Context Card --}}
                <div id="posPatientContextCard" class="p-2 rounded border bg-light small" style="{{ ($selectedPatient || strtolower($currentPatientType ?? '') === 'inpatient') ? 'display: block;' : 'display: none;' }} font-size: 11px; color: #0f172a;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <strong id="ctxPatientName" class="text-truncate">{{ $selectedPatient ? ($selectedPatient->first_name . ' ' . $selectedPatient->last_name) : 'No Inpatient Selected' }}</strong>
                        <span id="ctxAdmissionBadge" class="badge {{ ($selectedPatient && $selectedPatient->patient_type === 'Inpatient') ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-success-subtle text-success border' }}">{{ ($selectedPatient && $selectedPatient->patient_type === 'Inpatient') ? 'ADMITTED' : 'OUTPATIENT' }}</span>
                    </div>
                    <div class="d-flex justify-content-between text-muted" style="font-size: 10.5px;">
                        <span>Patient Ref: <strong id="ctxPatientRef" class="font-monospace text-dark">{{ $selectedPatient->patient_no ?? 'N/A' }}</strong></span>
                        <span>Admission Ref: <strong id="ctxAdmissionRef" class="font-monospace text-dark">{{ $selectedPatient->resolved_admission_no ?? 'N/A' }}</strong></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center text-muted mt-0.5" style="font-size: 10.5px;">
                        <span>Prescription: <strong id="ctxRxAvailability" class="text-primary">{{ $linkedPrescription ? $linkedPrescription->prescription_no : ($selectedPatient ? 'OTC Eligible' : 'Select Inpatient') }}</strong></span>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" style="font-size: 10.5px;" onclick="posOpenPatientModal()">Change</button>
                    </div>
                    <div id="ctxDischargedNotice" class="mt-1 p-1 rounded bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-semibold" style="display: none; font-size: 10px;">
                        <i class="bi bi-info-circle-fill me-1"></i>Patient is DISCHARGED. Direct payment (Cash/Card) required.
                    </div>
                </div>
            </div>

            {{-- Independently Scrolling Selected Cart Items List --}}
            <div class="pos-order-items" id="orderItems">
                {{-- Rendered dynamically by JavaScript --}}
            </div>

            {{-- Fixed Bottom Financial Summary & Proceed to Payment Footer --}}
            <div class="pos-order-footer">
                <div class="pos-summary">
                    <div class="pos-summary-row">
                        <span>Patient Type</span>
                        <strong id="patientTypeDisplay">{{ strtoupper($currentPatientType ?? 'OUTPATIENT') }}</strong>
                    </div>

                    <div class="pos-summary-row">
                        <span>Subtotal</span>
                        <strong id="subtotal">₱ 0.00</strong>
                    </div>

                    <div class="pos-summary-row">
                        <span id="vatLabel">VAT</span>
                        <strong id="vat">₱ 0.00</strong>
                    </div>

                    <div class="pos-summary-row">
                        <span id="discountLabel">Discount</span>
                        <strong id="discount">₱ 0.00</strong>
                    </div>
                </div>

                <div class="pos-total-row">
                    <span>Total Amount Payable</span>
                    <span id="total">₱ 0.00</span>
                </div>

                <div class="pos-pay-wrap">
                    <button class="pos-pay-btn" id="payButton" type="button" onclick="posHandleProceedToPayment()">
                        <span>Proceed to Payment &rarr;</span>
                    </button>
                </div>
            </div>
        </aside>
    </main>

    {{-- Hidden Form for Backend Payment Settlement Submission --}}
    <form method="POST" action="{{ route('pharmacy.pos.checkout') }}" id="posCheckoutForm" class="d-none">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
        <input type="hidden" name="sale_type" id="posFormSaleType" value="{{ $linkedPrescription ? 'prescription' : 'walk_in' }}">
        <input type="hidden" name="patient_type" id="posFormPatientType" value="{{ $currentPatientType ?? 'Outpatient' }}">
        <input type="hidden" name="patient_id" id="posFormPatientId" value="{{ $currentPatientId ?? '' }}">
        <input type="hidden" name="customer_name" id="posFormCustomerName" value="{{ $currentCustomerName }}">
        <input type="hidden" name="prescription_id" id="posFormPrescriptionId" value="{{ $linkedPrescription?->id }}">
        <input type="hidden" name="record_dispensing" id="posFormRecordDispensing" value="{{ $isDispenseFromRx ? '1' : '0' }}">
        <input type="hidden" name="discount_type" id="posFormDiscountType" value="none">
        <input type="hidden" name="discount_reference" id="posFormDiscountRef" value="">
        <input type="hidden" name="custom_discount_rate" id="posFormCustomDiscountRate" value="" disabled>
        <input type="hidden" name="custom_discount_amount" id="posFormCustomDiscountAmount" value="" disabled>
        <input type="hidden" name="payment_method" id="posFormPaymentMethod" value="{{ strtolower($currentPatientType ?? '') === 'inpatient' ? 'Hospital Billing' : 'Cash' }}">
        <input type="hidden" name="amount_tendered" id="posFormAmountTendered" value="0.00">
        <input type="hidden" name="payment_reference" id="posFormPaymentRef" value="">
        <input type="hidden" name="notes" id="posFormNotes" value="">
        <div id="posCartHiddenInputs"></div>
    </form>
</div>

{{-- Non-Blocking Toast Feedback Container --}}
<div class="pos-toast-stack" id="posToastContainer" aria-live="polite"></div>

{{-- ── MODAL 1: EDIT ORDER ITEM MODAL ── --}}
<div class="pos-modal-backdrop" id="editItemModal">
    <div class="pos-modal-card" role="dialog" aria-modal="true" aria-labelledby="editItemTitle">
        <h2 id="editItemTitle">Edit Order Item</h2>
        <p>Adjust the available dosage strength variant or order quantity.</p>

        <label for="editItemName">Product / Medicine Name</label>
        <div class="pos-readonly-field">
            <i class="bi bi-capsule-pill pos-readonly-icon"></i>
            <input id="editItemName" type="text" readonly tabindex="-1" title="Product name cannot be changed; select a variant strength below if needed.">
        </div>

        <label for="editItemStrength">Available Strength / Dosage</label>
        <select id="editItemStrength" onchange="posUpdateEditStockInfo()"></select>

        <div class="pos-modal-info" id="editItemStockInfo">
            Select an available stock variant.
        </div>

        <label for="editItemQty">Quantity</label>
        <input id="editItemQty" type="number" min="1" step="1" value="1" oninput="posOnEditQtyChange()">

        <p class="pos-modal-error" id="editItemError">
            Select an available strength and enter a valid quantity.
        </p>

        <div class="pos-modal-actions">
            <button id="cancelEditItem" type="button" onclick="posCloseEditItemModal()">Cancel</button>
            <button class="btn-primary-action" id="saveEditItem" type="button" onclick="posSaveEditItem()">Save Changes</button>
        </div>
    </div>
</div>

{{-- ── MODAL 2: SELECT DISCOUNT MODAL ── --}}
<div class="pos-modal-backdrop" id="discountModal">
    <div class="pos-modal-card pos-discount-dialog" role="dialog" aria-modal="true" aria-labelledby="discountTitle">
        <button type="button" class="pos-discount-close" onclick="posCloseDiscountModal()" aria-label="Close modal">
            <i class="bi bi-x-lg"></i>
        </button>

        <div class="pos-discount-header">
            <h2 id="discountTitle">Select Discount</h2>
            <p>Statutory or promotional discount applied to eligible line items</p>
        </div>

        <div class="pos-discount-layout">
            <div class="pos-discount-col-options">
                <div class="pos-discount-section-title">Government Discounts</div>
                <div class="pos-discount-section-subtitle">For eligible customers with valid government-issued ID proof.</div>

                <div class="pos-discount-rate-banner" id="discountRateBanner" style="display: flex;">
                    <span class="small fw-semibold text-teal-700" id="rateBannerLabel">Senior discount rate</span>
                    <div class="pos-rate-btn-group">
                        <button type="button" class="pos-rate-pill" id="ratePill5" onclick="posSelectRate(5)">5%</button>
                        <button type="button" class="pos-rate-pill active" id="ratePill20" onclick="posSelectRate(20)">20%</button>
                    </div>
                </div>

                <div class="pos-discount-card-grid mb-3">
                    <div class="pos-discount-type-card active" id="card_senior" onclick="posSelectDiscountType('senior')">
                        <i class="bi bi-person card-icon"></i>
                        <div class="card-title">Senior</div>
                        <div class="card-subtitle">5% or 20% off</div>
                    </div>

                    <div class="pos-discount-type-card" id="card_pwd" onclick="posSelectDiscountType('pwd')">
                        <i class="bi bi-person-wheelchair card-icon"></i>
                        <div class="card-title">PWD</div>
                        <div class="card-subtitle">5% or 20% off</div>
                    </div>

                    <div class="pos-discount-type-card" id="card_athlete" onclick="posSelectDiscountType('athlete')">
                        <i class="bi bi-award card-icon"></i>
                        <div class="card-title">National Athlete</div>
                        <div class="card-subtitle">20% off</div>
                    </div>

                    <div class="pos-discount-type-card" id="card_solo_parent" onclick="posSelectDiscountType('solo_parent')">
                        <i class="bi bi-people card-icon"></i>
                        <div class="card-title">Solo Parent</div>
                        <div class="card-subtitle">10% off</div>
                    </div>
                </div>

                @if($canApplyCustomDiscount ?? false)
                    <div class="pos-discount-section-title mt-3">Custom Discounts</div>
                    <div class="pos-discount-section-subtitle">Manual discount override (requires authorized hospital approval reference).</div>

                    <div class="pos-discount-card-grid">
                        <div class="pos-discount-type-card" id="card_custom_percentage" onclick="posSelectDiscountType('custom_percentage')">
                            <i class="bi bi-percent card-icon"></i>
                            <div class="card-title">Percentage</div>
                            <div class="card-subtitle">% off item total</div>
                        </div>

                        <div class="pos-discount-type-card" id="card_custom_amount" onclick="posSelectDiscountType('custom_amount')">
                            <span class="card-icon fw-bold">₱</span>
                            <div class="card-title">Amount</div>
                            <div class="card-subtitle">Fixed peso amount</div>
                        </div>
                    </div>

                    <div id="customDiscountInputWrap" class="mt-2 p-2 rounded border bg-light small" style="display: none;">
                        <div id="customPercentField" style="display: none;">
                            <label class="form-label small mb-1 fw-semibold">Discount Percentage (%)</label>
                            <input type="number" min="0.01" max="100" step="0.5" id="customPercentValue" class="form-control form-control-sm" placeholder="e.g. 5, 10, 15" value="5" oninput="posOnCustomValueChange()">
                        </div>
                        <div id="customAmountField" style="display: none;">
                            <label class="form-label small mb-1 fw-semibold">Discount Amount (₱)</label>
                            <input type="number" min="0.01" step="0.50" id="customAmountValue" class="form-control form-control-sm" placeholder="e.g. 50.00" value="50" oninput="posOnCustomValueChange()">
                        </div>
                    </div>
                @else
                    <div class="mt-3 p-2 rounded border bg-light small text-muted">
                        <i class="bi bi-shield-lock me-1"></i>
                        Custom discount overrides require supervisor authorization (<code>pms.discounts.custom_override</code>).
                    </div>
                @endif
            </div>

            <div class="pos-discount-col-info">
                <div class="pos-discount-section-title mb-2">Customer Information</div>

                <div class="mb-3">
                    <label for="customerName" class="form-label small fw-semibold mb-1">Customer Name</label>
                    <input id="customerName" type="text" class="form-control" placeholder="Full name as on ID">
                </div>

                <div class="mb-3">
                    <label for="governmentIdNumber" id="governmentIdLabel" class="form-label small fw-semibold mb-1">Senior Citizen ID Number</label>
                    <input id="governmentIdNumber" type="text" class="form-control" placeholder="Enter ID number">
                </div>

                <div class="mb-3">
                    <label for="customerTin" class="form-label small fw-semibold mb-1 text-muted">
                        TIN Number <span class="fw-normal">(optional)</span>
                    </label>
                    <input id="customerTin" type="text" class="form-control" placeholder="Enter TIN number">
                </div>

                <div class="p-2 rounded bg-light border small text-muted mt-2" id="discountSummaryNote">
                    <i class="bi bi-info-circle text-primary me-1"></i>
                    <span id="discountSummaryText">Senior Citizen discount (20% + VAT Exemption) will be applied.</span>
                </div>
            </div>
        </div>

        <p class="pos-modal-error mt-3" id="discountError" style="display: none;">
            Please complete the required customer information.
        </p>

        <div class="mt-3 pt-2">
            <button class="pos-discount-apply-btn" id="applyDiscount" type="button" onclick="posApplyDiscount()">
                Apply Discount
            </button>
            <div class="text-center mt-2" id="clearDiscountWrap" style="display: none;">
                <button type="button" class="btn btn-link btn-sm text-danger text-decoration-none p-0 small" onclick="posClearDiscount()">
                    <i class="bi bi-trash3 me-1"></i> Remove Active Discount
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ── MODAL 3: PATIENT TYPE & HOSPITAL REGISTRY MODAL ── --}}
<div class="pos-modal-backdrop" id="patientTypeModal">
    <div class="pos-modal-card" style="width: min(620px, 96vw);" role="dialog" aria-modal="true" aria-labelledby="patientTypeTitle">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <h2 id="patientTypeTitle" class="mb-0">Select Transaction Type &amp; Admission Context</h2>
            <button type="button" class="btn btn-sm btn-link text-muted p-0" onclick="posClosePatientTypeModal()" aria-label="Close modal">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <p>Choose whether this transaction is for a Walk-in Sale, Outpatient, or an active Inpatient.</p>

        <label for="patientTypeSelect">Transaction Type</label>
        <select id="patientTypeSelect" onchange="posOnPatientTypeDropdownChange()">
            <option value="" disabled selected hidden>Select transaction type</option>
            <option value="walkin" id="optTxnTypeWalkin">Walk-in Sale (No patient information)</option>
            <option value="outpatient">Outpatient (Registered Patient / Direct Payment)</option>
            <option value="inpatient">Inpatient (Active Admission / Charge to Bill)</option>
        </select>

        <div id="rxWalkinLockNotice" class="mt-2 p-2 rounded border bg-light small text-muted" style="display: none; font-size: 11px;">
            <i class="bi bi-lock-fill me-1" style="color: #087c73;"></i>
            A doctor prescription is linked to this order. Prescription-linked transactions cannot be converted into Walk-in Sales.
        </div>

        <p class="pos-modal-error" id="patientTypeError">
            Please select Walk-in Sale, Outpatient, or Inpatient.
        </p>

        <div id="patientRegistryWrap" class="mt-3 pt-3 border-top">
            <div id="walkinRegistryNotice" class="text-center py-4 px-3 text-muted rounded bg-light border mb-2" style="display: none;">
                <i class="bi bi-person-x text-teal-700 fs-3 d-block mb-1"></i>
                <strong class="d-block text-dark">Walk-in Sale</strong>
                <span class="small d-block text-secondary fw-semibold">No patient information</span>
                <span class="small text-muted d-block mt-0.5">For customers purchasing medicine without registering or linking to a hospital patient record.</span>
                <div class="mt-2.5">
                    <button type="button" class="btn btn-sm text-white fw-bold px-3 py-1" style="font-size: 11.5px; background: #0f766e;" onclick="posApplyPatientType()">
                        <i class="bi bi-check2-circle me-1"></i> Apply Walk-in Sale
                    </button>
                </div>
            </div>

            <div id="patientRegistryTableContainer">
                <label class="mb-1" id="patientRegistryTitle">Link Hospital Patient Record</label>
                <input type="text"
                       id="patientSearchInput"
                       placeholder="Search by patient name, patient number, ward, or bed..."
                       class="mb-2"
                       oninput="posFilterPatientRegistry()">

                <div class="border rounded pos-patient-table-scroll">
                <table class="w-100 text-start small border-collapse">
                    <thead class="bg-light sticky-top border-bottom small text-muted">
                        <tr>
                            <th class="p-2">Name</th>
                            <th class="p-2">Admission Status</th>
                            <th class="p-2 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody id="patientRegistryTableBody">
                        @foreach($patients as $p)
                            @php
                                $admStatus = $p->resolved_admission_status ?? ($p->patient_type === 'Inpatient' ? 'Admitted' : 'Outpatient');
                                $admNo     = $p->resolved_admission_no ?? 'N/A';
                                $rxList    = $p->prescriptions ?? collect();
                                $firstRx   = $rxList->first();
                            @endphp
                            <tr class="patient-picker-row border-bottom"
                                data-id="{{ $p->id }}"
                                data-no="{{ strtolower($p->patient_no) }}"
                                data-name="{{ strtolower($p->first_name . ' ' . $p->last_name) }}"
                                data-type="{{ strtolower($p->patient_type) }}"
                                data-adm-status="{{ strtolower($admStatus) }}"
                                data-ward="{{ strtolower($p->ward ?? '') }}"
                                data-bed="{{ strtolower($p->bed_number ?? '') }}">
                                <td class="p-2 fw-semibold">{{ $p->first_name }} {{ $p->last_name }}</td>
                                <td class="p-2">
                                    @if($admStatus === 'Admitted')
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">ADMITTED (Inpatient)</span>
                                    @elseif($admStatus === 'Discharged')
                                        <span class="badge bg-secondary-subtle text-secondary border">DISCHARGED</span>
                                    @else
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">OUTPATIENT</span>
                                    @endif
                                </td>
                                <td class="p-2 text-end">
                                    <button type="button"
                                            class="btn btn-xs btn-outline-primary py-0.5 px-2 fw-bold"
                                            style="font-size: 11px;"
                                            onclick="posPickPatientRecord({{ $p->id }}, '{{ addslashes($p->patient_no) }}', '{{ addslashes($p->first_name . ' ' . $p->last_name) }}', '{{ addslashes($p->patient_type) }}', '{{ addslashes($p->ward ?? '') }}', '{{ addslashes($p->bed_number ?? '') }}', '{{ addslashes($admStatus) }}', '{{ addslashes($admNo) }}', {{ $rxList->count() }}, {{ $firstRx ? $firstRx->id : 'null' }}, '{{ addslashes($firstRx?->prescription_no ?? '') }}')">
                                        Select
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                        <tr id="patientRegistryEmptyRow" class="text-center text-muted" style="display: none;">
                            <td colspan="3" class="p-3 text-muted" id="patientRegistryEmptyMsg">No matching patient records found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="small text-muted mt-1">
                Patient master records belong to the Patient Directory and remain read-only from POS.
            </div>
            </div>
        </div>

        <div class="pos-modal-actions">
            <button id="cancelPatientType" type="button" onclick="posClosePatientTypeModal()">Cancel</button>
            <button class="btn-primary-action" id="applyPatientType" type="button" onclick="posApplyPatientType()">Apply</button>
        </div>
    </div>
</div>

{{-- ── MODAL 4: PAYMENT CONFIRMATION & SETTLEMENT MODAL ── --}}
<div class="pos-modal-backdrop" id="paymentModal">
    <div class="pos-modal-card" style="width: min(560px, 96vw);" role="dialog" aria-modal="true" aria-labelledby="paymentTitle">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <h2 id="paymentTitle" class="mb-0">Proceed to Payment</h2>
            <button type="button" class="btn btn-sm btn-link text-muted p-0" onclick="posClosePaymentModal()" aria-label="Close modal">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <p id="paymentMessage" class="small text-muted mb-3">Review order settlement details and complete transaction recording.</p>

        {{-- Order Total Banner --}}
        <div class="p-3 rounded-3 mb-3" style="background: linear-gradient(135deg, #0f766e 0%, #115e59 100%); color: #ffffff;">
            <div class="d-flex justify-content-between align-items-baseline">
                <span class="small text-uppercase fw-bold" style="letter-spacing: 0.05em; font-size: 11px; opacity: 0.9;">Total Amount Due</span>
                <span class="fs-4 fw-black font-monospace" id="modalTotalDue">₱ 0.00</span>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-1" style="font-size: 11px; opacity: 0.9;">
                <span id="modalOrderItemsCount">0 Items</span>
                <span id="modalDiscountApplied" class="fw-bold" style="color: #fde68a;">No discount</span>
            </div>
        </div>

        {{-- Customer & Patient Type Row (Read-Only Display) --}}
        <div class="row g-2 mb-2">
            <div class="col-sm-7">
                <label for="modalCustomerName" class="form-label small fw-bold mb-1 text-muted">Customer / Patient Name</label>
                <input type="text" id="modalCustomerName" class="form-control form-control-sm bg-light text-muted" placeholder="Walk-In Customer" readonly tabindex="-1" style="cursor: not-allowed;">
            </div>
            <div class="col-sm-5">
                <label for="modalPatientType" class="form-label small fw-bold mb-1 text-muted">Patient Type</label>
                <select id="modalPatientType" class="form-select form-select-sm bg-light text-muted" disabled tabindex="-1" style="cursor: not-allowed;">
                    <option value="outpatient">Outpatient (Ambulatory)</option>
                    <option value="inpatient">Inpatient (Admitted / Ward)</option>
                </select>
            </div>
        </div>


        {{-- Prescription Dispensing Toggle (Separates Payment/Billing from Physical Dispensing when needed) --}}
        <div id="modalRecordDispensingWrap" class="p-2.5 rounded border mb-2 small" style="display: none; background: #f0fdfa; border-color: #99f6e4 !important;">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-bold" style="color: #087c73; font-size: 11.5px;">
                    <i class="bi bi-prescription2 me-1"></i>Linked Prescription: <span id="modalLinkedRxNo" class="font-monospace"></span>
                </span>
                <span class="badge bg-light text-dark border" style="font-size: 10px;">Rx Traceable</span>
            </div>
            <label class="form-check mb-0" style="font-size: 11.5px; cursor: pointer;">
                <input type="checkbox" class="form-check-input" id="modalRecordDispensingCheckbox" onchange="posOnModalRecordDispensingToggle()">
                <span class="form-check-label fw-semibold text-dark">Record physical medication dispensing with this transaction</span>
            </label>
            <div id="modalRecordDispensingHint" class="text-muted mt-1" style="font-size: 10.5px;">
                Updates prescription dispensing history &amp; marks prescription <strong>Dispensed</strong> once all prescribed quantities are fulfilled (stays <strong>Pending</strong> for partial dispensing).
            </div>
        </div>

        {{-- Payment Methods & Cash Tender --}}
        <div id="paymentOptionsWrap" class="mb-2">
            <div class="mb-2">
                <label for="paymentMethodSelect" class="form-label small fw-bold mb-1">Payment Method</label>
                <select id="paymentMethodSelect" class="form-select form-select-sm" onchange="posOnPaymentMethodChange()">
                    <option value="Cash">Cash</option>
                    <option value="GCash">GCash (E-Wallet)</option>
                    <option value="Card">Debit / Credit Card</option>
                    <option value="Hospital Billing" id="optHospitalBilling" style="display: none;" hidden>Charge to Hospital Bill (Inpatients)</option>
                </select>
            </div>

            <div id="cashTenderRow" class="mb-2">
                <div class="row g-2 align-items-end mb-2">
                    <div class="col-6">
                        <label for="paymentTenderedInput" class="form-label small fw-bold mb-1">Cash Tendered (₱)</label>
                        <input type="number" step="0.01" min="0" id="paymentTenderedInput" class="form-control form-control-sm font-monospace fw-bold" placeholder="0.00" oninput="posUpdateTenderChange()">
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded bg-light border text-center">
                            <span class="small text-muted d-block" style="font-size: 10px;">Change Due</span>
                            <strong class="text-success fs-6 font-monospace" id="paymentChangeDue">₱ 0.00</strong>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-1 align-items-center">
                    <span class="small text-muted me-1" style="font-size: 10px;">Fast Tender:</span>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 11px;" onclick="posSetTenderExact()">Exact</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 11px;" onclick="posSetTenderAmount(50)">₱50</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 11px;" onclick="posSetTenderAmount(100)">₱100</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 11px;" onclick="posSetTenderAmount(200)">₱200</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 11px;" onclick="posSetTenderAmount(500)">₱500</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 11px;" onclick="posSetTenderAmount(1000)">₱1,000</button>
                </div>
            </div>
        </div>

        <div class="pos-modal-actions">
            <button id="cancelPayment" type="button" class="btn btn-sm btn-light border" onclick="posClosePaymentModal()">Cancel</button>
            <button class="btn-primary-action" id="confirmPayment" type="button" onclick="posSubmitPayment()">
                <i class="bi bi-check2-circle me-1"></i> Confirm &amp; Complete Payment
            </button>
        </div>
    </div>
</div>

{{-- ── MODAL 4B: RECENT RECEIPTS & ORDERS MODAL ── --}}
<div class="pos-modal-backdrop" id="recentReceiptsModal">
    <div class="pos-modal-card" style="width: min(840px, 98vw);" role="dialog" aria-modal="true" aria-labelledby="receiptsTitle">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 id="receiptsTitle" class="mb-0"><i class="bi bi-receipt text-teal-700 me-2"></i>Recent POS Receipts</h2>
            <button type="button" class="btn btn-sm btn-link text-muted p-0" onclick="posCloseRecentReceiptsModal()" aria-label="Close modal">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <p class="text-muted small mb-3">View recently completed POS transactions and print/reprint official receipts.</p>

        <div class="table-responsive border rounded" style="max-height: 400px; overflow-y: auto;">
            <table class="table table-sm table-hover mb-0 align-middle small">
                <thead class="table-light text-uppercase" style="font-size: 10px; position: sticky; top: 0; z-index: 1;">
                    <tr>
                        <th>Receipt No</th>
                        <th>Date &amp; Time</th>
                        <th>Customer / Patient</th>
                        <th>Payment</th>
                        <th class="text-end">Total</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentTransactions as $txn)
                        <tr>
                            <td class="font-monospace fw-bold text-teal-700">{{ $txn->transaction_no }}</td>
                            <td class="text-muted">{{ $txn->transacted_at?->format('M d, Y h:i A') }}</td>
                            <td class="fw-semibold text-dark">{{ $txn->customer_name ?? $txn->patient?->full_name ?? 'Walk-In Customer' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $txn->payment_method }}</span></td>
                            <td class="text-end font-monospace fw-bold">₱{{ number_format((float) $txn->grand_total, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $txn->status === 'Completed' ? 'success' : 'danger' }}-subtle text-{{ $txn->status === 'Completed' ? 'success' : 'danger' }} border">
                                    {{ $txn->status }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('pharmacy.pos.receipt', $txn) }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 11px;">
                                    <i class="bi bi-printer me-1"></i> Print Receipt
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No POS transactions recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pos-modal-actions mt-3">
            <button type="button" class="btn btn-sm btn-secondary" onclick="posCloseRecentReceiptsModal()">Close</button>
        </div>
    </div>
</div>

{{-- ── MODAL 5: ADD PRODUCT MODAL ── --}}
<div class="pos-modal-backdrop" id="addProductModal">
    <div class="pos-modal-card" style="width: min(520px, 96vw);" role="dialog" aria-modal="true" aria-labelledby="addProductTitle">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 id="addProductTitle" class="mb-0">Add Product to Order</h2>
            <button type="button" class="btn btn-sm btn-link text-muted p-0" onclick="posCloseAddProductModal()" aria-label="Close modal">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <p class="text-muted small mb-3">Select a medication from the active catalog and specify the quantity to add.</p>

        <label for="addProductFilter" class="form-label small fw-bold mb-1">Filter Medicine</label>
        <div class="pos-search-wrap mb-2">
            <i class="bi bi-search pos-search-icon"></i>
            <input type="text"
                   id="addProductFilter"
                   class="pos-search-input"
                   placeholder="Type medicine name or generic to filter list..."
                   oninput="posFilterAddProductOptions()">
        </div>

        <label for="addProductSelect" class="form-label small fw-bold mb-1">Medication &amp; Available Stock</label>
        <select id="addProductSelect" class="form-select mb-2" onchange="posOnAddProductSelectChange()">
            <option value="">-- Choose a medication --</option>
            @foreach($catalog as $item)
                <option value="{{ $item['code'] }}"
                        data-code="{{ strtolower($item['code']) }}"
                        data-name="{{ strtolower($item['medication_name']) }}"
                        data-generic="{{ strtolower($item['generic_name'] ?? '') }}"
                        data-brand="{{ strtolower($item['brand_name'] ?? '') }}"
                        data-price="{{ $item['unit_price'] }}"
                        data-stock="{{ $item['available_quantity'] }}"
                        {{ !$item['can_sell'] || $item['available_quantity'] <= 0 ? 'disabled' : '' }}>
                    {{ $item['medication_name'] }} ({{ $item['strength'] ?: $item['dosage_form'] }}) &bull; ₱{{ number_format($item['unit_price'], 2) }} [{{ $item['available_quantity'] }} in stock]
                </option>
            @endforeach
        </select>

        <div class="pos-modal-info mb-3" id="addProductStockInfo">
            Select a product to view stock details.
        </div>

        <label for="addProductQty" class="form-label small fw-bold mb-1">Quantity to Add</label>
        <div class="d-flex align-items-center gap-2 mb-2">
            <button type="button" class="btn btn-outline-secondary btn-sm px-3" onclick="posStepAddProductModalQty(-1)" style="font-weight: 800;">-</button>
            <input id="addProductQty" type="number" min="1" step="1" value="1" class="form-control text-center fw-bold" style="max-width: 120px; margin-bottom: 0;" oninput="posOnAddProductQtyChange()">
            <button type="button" class="btn btn-outline-secondary btn-sm px-3" onclick="posStepAddProductModalQty(1)" style="font-weight: 800;">+</button>
            <span class="small text-muted ms-1" id="addProductMaxHint"></span>
        </div>

        <p class="pos-modal-error text-danger small mt-2" id="addProductError" style="display: none;"></p>

        <div class="pos-modal-actions">
            <button type="button" onclick="posCloseAddProductModal()">Cancel</button>
            <button type="button" class="btn-primary-action" id="btnAddProductConfirm" onclick="posSubmitAddProductFromModal()">
                <i class="bi bi-cart-plus me-1"></i> Add to Order
            </button>
        </div>
    </div>
</div>

{{-- ── MODAL 6: CLEAR ORDER CONFIRMATION DIALOG ── --}}
<div class="pos-modal-backdrop" id="clearCartModal">
    <div class="pos-modal-card" style="width: min(400px, 94vw);" role="dialog" aria-modal="true" aria-labelledby="clearCartTitle">
        <div class="d-flex align-items-center gap-2 mb-2">
            <div class="rounded-circle bg-danger-subtle text-danger d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
            <h2 id="clearCartTitle" class="mb-0">Clear Current Order?</h2>
        </div>
        <p class="mb-2">This will remove all <strong id="clearModalItemCount">0</strong> item(s), active discounts, and patient selection from the current POS order.</p>

        <div class="pos-modal-actions">
            <button type="button" onclick="posCloseClearCartModal()">Keep Items</button>
            <button type="button" class="btn-primary-action" style="background: #dc2626; border-color: #dc2626;" onclick="posConfirmClearOrder()">
                <i class="bi bi-trash3 me-1"></i> Yes, Clear Order
            </button>
        </div>
    </div>
</div>

{{-- ── POS Interactive JavaScript Engine ── --}}
<script>
    const POS_VAT_RATE = {{ (float) $vatRate }};
    const POS_CATALOG = @json($catalog);

    // Discount Definitions
    const discountDefinitions = {
        senior: {
            name: "Senior Citizen",
            rates: [5, 20],
            defaultRate: 20,
            hasRateToggle: true,
            rateLabel: "Senior discount rate",
            idLabel: "Senior Citizen ID Number",
            placeholder: "Enter ID number",
            isVatExempt: true,
            summary: "Senior Citizen discount (20% + 12% VAT Exemption) will be applied."
        },
        pwd: {
            name: "PWD",
            rates: [5, 20],
            defaultRate: 20,
            hasRateToggle: true,
            rateLabel: "PWD discount rate",
            idLabel: "PWD ID Number",
            placeholder: "Enter ID number",
            isVatExempt: true,
            summary: "PWD discount (20% + 12% VAT Exemption) will be applied."
        },
        athlete: {
            name: "National Athlete",
            rates: [20],
            defaultRate: 20,
            hasRateToggle: false,
            idLabel: "National Athlete ID Number",
            placeholder: "Enter ID number",
            isVatExempt: true,
            summary: "National Athlete statutory discount (20% + 12% VAT Exemption) will be applied."
        },
        solo_parent: {
            name: "Solo Parent",
            rates: [10],
            defaultRate: 10,
            hasRateToggle: false,
            idLabel: "Solo Parent ID Number",
            placeholder: "Enter ID number",
            isVatExempt: false,
            summary: "Solo Parent statutory discount (10%) will be applied."
        },
        custom_percentage: {
            name: "Percentage",
            rates: [],
            defaultRate: 5,
            hasRateToggle: false,
            idLabel: "Reference / Reason",
            placeholder: "Enter reference or promo note",
            isVatExempt: false,
            summary: "Custom percentage discount will be deducted from order subtotal."
        },
        custom_amount: {
            name: "Amount",
            rates: [],
            defaultRate: 0,
            hasRateToggle: false,
            idLabel: "Reference / Reason",
            placeholder: "Enter reference or promo note",
            isVatExempt: false,
            summary: "Fixed peso discount will be deducted from order subtotal."
        }
    };

    let currentSelectedDiscountType = 'senior';
    let currentSelectedDiscountRate = 20;
    let currentCustomPercent = 5;
    let currentCustomAmount = 50;

    // State Variables
    let cart = @json($initialCart);
    let activeCategory = @json(strtoupper($selectedCategory ?? 'ALL ITEMS'));
    let discountPercent = 0;
    let appliedDiscount = null;
    let editingCartItemId = null;
    let patientType = @json(strtolower($currentPatientType ?: 'outpatient'));
    let selectedPatientRecord = @json($selectedPatient);
    let linkedPrescriptionData = @json($linkedPrescriptionPayload);
    let recordDispensing = @json($isDispenseFromRx);
    let barcodeModeActive = false;
    let stockAlertFilterActive = false;

    function posHasLinkedPrescription() {
        const rxIdVal = document.getElementById('posFormPrescriptionId')?.value || '';
        return Boolean((linkedPrescriptionData && linkedPrescriptionData.id) || rxIdVal);
    }

    function posSyncLinkedPrescriptionUI() {
        const banner = document.getElementById('posLinkedRxBanner');
        const noEl = document.getElementById('posLinkedRxNo');
        const docEl = document.getElementById('posLinkedRxDoctor');
        const diagEl = document.getElementById('posLinkedRxDiagnosis');
        const modeEl = document.getElementById('posLinkedRxModeBadge');
        const walkinOpt = document.getElementById('optTxnTypeWalkin');
        const walkinLock = document.getElementById('rxWalkinLockNotice');
        const hasRx = posHasLinkedPrescription();

        if (walkinOpt) {
            walkinOpt.disabled = hasRx;
            walkinOpt.hidden = hasRx;
        }
        if (walkinLock) {
            walkinLock.style.display = hasRx ? 'block' : 'none';
        }

        if (banner) {
            if (linkedPrescriptionData && linkedPrescriptionData.id) {
                banner.style.display = 'block';
                if (noEl) noEl.textContent = linkedPrescriptionData.prescription_no || '';
                if (docEl) docEl.textContent = linkedPrescriptionData.doctor_name || '';
                if (diagEl) diagEl.textContent = linkedPrescriptionData.diagnosis || '';
                if (modeEl) modeEl.textContent = recordDispensing ? 'Dispense & Bill' : 'Rx Linked';
                const ctxStrip = banner.closest('.pos-context-strip');
                if (ctxStrip) ctxStrip.style.display = 'block';
            } else {
                banner.style.display = 'none';
            }
        }

        const recForm = document.getElementById('posFormRecordDispensing');
        if (recForm) recForm.value = (hasRx && recordDispensing) ? '1' : '0';
    }

    // ── Persistent Cart & Workstation Order State ──
    const POS_STORAGE_KEY = 'dtcs_pos_cart_state_v1';

    function posClearStoredCartState() {
        try {
            localStorage.removeItem(POS_STORAGE_KEY);
        } catch (e) {
            console.warn('Unable to clear POS cart state:', e);
        }
    }

    function posPersistCartState() {
        try {
            if (cart && cart.length > 0) {
                const state = {
                    cart: cart,
                    appliedDiscount: appliedDiscount,
                    discountPercent: discountPercent,
                    patientType: patientType,
                    selectedPatientRecord: selectedPatientRecord,
                    linkedPrescriptionData: linkedPrescriptionData,
                    recordDispensing: recordDispensing,
                    customerName: document.getElementById('posFormCustomerName')?.value || 'Walk-In Customer',
                    timestamp: Date.now()
                };
                localStorage.setItem(POS_STORAGE_KEY, JSON.stringify(state));
            } else {
                localStorage.removeItem(POS_STORAGE_KEY);
            }
        } catch (e) {
            console.warn('Unable to persist POS cart to localStorage:', e);
        }
    }

    function posRestoreCartState() {
        try {
            @if (session('success'))
                posClearStoredCartState();
                return;
            @endif

            // If backend explicitly provided preloaded prescription/items (e.g. from ?prescription_id=...), prioritize and save
            if ((linkedPrescriptionData && linkedPrescriptionData.id) || (Array.isArray(cart) && cart.length > 0)) {
                posSyncLinkedPrescriptionUI();
                posPersistCartState();
                return;
            }

            const raw = localStorage.getItem(POS_STORAGE_KEY);
            if (!raw) return;

            const saved = JSON.parse(raw);
            if (!saved || !Array.isArray(saved.cart) || saved.cart.length === 0) return;

            cart = saved.cart;

            if (saved.linkedPrescriptionData && saved.linkedPrescriptionData.id) {
                linkedPrescriptionData = saved.linkedPrescriptionData;
                recordDispensing = Boolean(saved.recordDispensing);
                const rxForm = document.getElementById('posFormPrescriptionId');
                if (rxForm) rxForm.value = String(linkedPrescriptionData.id);
                const saleTypeForm = document.getElementById('posFormSaleType');
                if (saleTypeForm) saleTypeForm.value = 'prescription';
            }

            // Re-sync catalog availability defensively
            cart.forEach(entry => {
                const catItem = getCatalogItemByCode(entry.code);
                if (catItem) {
                    entry.available_quantity = catItem.available_quantity;
                    const maxCap = entry.remaining_qty ? Math.min(catItem.available_quantity, entry.remaining_qty) : catItem.available_quantity;
                    if (entry.qty > maxCap && maxCap > 0) {
                        entry.qty = maxCap;
                    }
                }
            });

            const canApplyCustom = @json((bool) ($canApplyCustomDiscount ?? false));
            if (saved.appliedDiscount) {
                const savedType = saved.appliedDiscount.rawType || saved.appliedDiscount.type || '';
                const isSavedCustom = (savedType === 'custom_percentage' || savedType === 'custom_amount');
                if (!isSavedCustom || canApplyCustom) {
                    appliedDiscount = saved.appliedDiscount;
                    discountPercent = saved.discountPercent || 0;
                    currentSelectedDiscountType = appliedDiscount.type || 'senior';
                    currentSelectedDiscountRate = appliedDiscount.rate || 20;
                }
            }

            if (saved.patientType) {
                patientType = saved.patientType;
                const ptForm = document.getElementById('posFormPatientType');
                if (ptForm) ptForm.value = patientType.charAt(0).toUpperCase() + patientType.slice(1);
                const ptDisp = document.getElementById('patientTypeDisplay');
                if (ptDisp) ptDisp.textContent = patientType.toUpperCase();
                const ptSelect = document.getElementById('patientTypeSelect');
                if (ptSelect) {
                    ptSelect.value = (patientType === 'inpatient') ? 'inpatient' : (saved.selectedPatientRecord ? 'outpatient' : 'walkin');
                }
            }

            if (saved.selectedPatientRecord) {
                selectedPatientRecord = saved.selectedPatientRecord;
                const pIdForm = document.getElementById('posFormPatientId');
                if (pIdForm) pIdForm.value = selectedPatientRecord.id || '';
                const custForm = document.getElementById('posFormCustomerName');
                const custInput = document.getElementById('customerName');
                const fullName = `${selectedPatientRecord.first_name || ''} ${selectedPatientRecord.last_name || ''}`.trim();
                if (custForm) custForm.value = fullName || 'Walk-In Customer';
                if (custInput) custInput.value = fullName || 'Walk-In Customer';
            } else if (saved.customerName) {
                const custForm = document.getElementById('posFormCustomerName');
                const custInput = document.getElementById('customerName');
                if (custForm) custForm.value = saved.customerName;
                if (custInput) custInput.value = saved.customerName;
            }
        } catch (e) {
            console.warn('Unable to restore POS cart state:', e);
        }
    }

    const money = value => "₱ " + parseFloat(value || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    // ── Non-blocking Toast Feedback Helper ──
    function posShowToast(message, type = 'success') {
        const container = document.getElementById('posToastContainer');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `pos-toast-item ${type === 'error' ? 'toast-error' : (type === 'warning' ? 'toast-warning' : '')}`;
        const icon = type === 'error' ? 'bi-exclamation-octagon-fill text-danger'
            : (type === 'warning' ? 'bi-exclamation-triangle-fill text-warning' : 'bi-check-circle-fill text-info');
        toast.innerHTML = `<i class="bi ${icon}"></i><span>${message}</span>`;
        container.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.2s ease';
            setTimeout(() => toast.remove(), 220);
        }, 2800);
    }

    // ── Helper Lookups ──
    function getCatalogItemByCode(code) {
        return POS_CATALOG.find(c => c.code.toLowerCase() === (code || '').toLowerCase());
    }

    function getVariantsForMedicine(item) {
        if (!item) return [];
        const generic = (item.generic_name || '').toLowerCase();
        const brand   = (item.brand_name || '').toLowerCase();

        return POS_CATALOG.filter(c => {
            const cGen   = (c.generic_name || '').toLowerCase();
            const cBrand = (c.brand_name || '').toLowerCase();
            return (generic && cGen === generic)
                || (brand && cBrand === brand)
                || c.code.toLowerCase() === item.code.toLowerCase();
        });
    }

    function getCartItemQuantity(code, excludeCartItemId = null) {
        return cart.reduce((total, entry) => {
            if (entry.code.toLowerCase() === code.toLowerCase() && entry.cartItemId !== excludeCartItemId) {
                return total + entry.qty;
            }
            return total;
        }, 0);
    }

    function getAvailableStock(code, excludeCartItemId = null) {
        const item = getCatalogItemByCode(code);
        if (!item) return 0;
        return Math.max(0, item.available_quantity - getCartItemQuantity(code, excludeCartItemId));
    }

    // ── Product Addition & Cart Engine ──
    function posAddProductToCart(codeOrMed, qtyToAdd = 1) {
        qtyToAdd = parseInt(qtyToAdd, 10);
        if (isNaN(qtyToAdd) || qtyToAdd < 1) qtyToAdd = 1;

        let med = null;
        if (typeof codeOrMed === 'object' && codeOrMed !== null) {
            med = codeOrMed;
        } else if (typeof codeOrMed === 'string') {
            med = getCatalogItemByCode(codeOrMed);
        }

        if (!med) {
            posShowToast('Product could not be found in the catalog.', 'error');
            return false;
        }

        const totalStock = parseInt(med.available_quantity, 10) || 0;
        if (!med.can_sell || totalStock <= 0) {
            posShowToast(`"${med.medication_name}" is out of stock or unavailable for sale.`, 'error');
            return false;
        }

        const currentQtyInCart = getCartItemQuantity(med.code);
        const requestedTotal = currentQtyInCart + qtyToAdd;

        if (requestedTotal > totalStock) {
            const remaining = Math.max(0, totalStock - currentQtyInCart);
            posShowToast(`Cannot add ${qtyToAdd} unit(s) of "${med.medication_name}". Only ${remaining} remaining in stock.`, 'warning');
            return false;
        }

        const existing = cart.find(entry => entry.code.toLowerCase() === med.code.toLowerCase());
        if (existing) {
            existing.qty += qtyToAdd;
        } else {
            cart.push({
                cartItemId: `${med.code}-${Date.now()}-${Math.random().toString(16).slice(2)}`,
                code: med.code,
                medication_name: med.medication_name,
                generic_name: med.generic_name || '',
                brand_name: med.brand_name || '',
                strength: med.strength || '',
                dosage_form: med.dosage_form || med.dosageForm || '',
                unit_price: parseFloat(med.unit_price),
                available_quantity: totalStock,
                requires_prescription: Boolean(med.requires_prescription),
                qty: qtyToAdd,
                prescription_item_id: null
            });
        }

        renderCart();
        return true;
    }

    // Global aliases for event handlers & legacy calls
    window.posAddProductToCart = posAddProductToCart;
    window.addProduct = posAddProductToCart;
    window.addToCart = posAddProductToCart;
    window.posHandleCardClick = function(event, codeOrMed) {
        if (event && event.stopPropagation) event.stopPropagation();
        posAddProductToCart(codeOrMed, 1);
    };

    function posStepCartItemQty(cartItemId, delta) {
        const entry = cart.find(i => i.cartItemId === cartItemId);
        if (!entry) return;

        if (delta < 0) {
            if (entry.qty <= 1) {
                posRemoveCartItem(cartItemId);
            } else {
                entry.qty -= 1;
                renderCart();
            }
        } else if (delta > 0) {
            const available = getAvailableStock(entry.code, entry.cartItemId);
            if (available < 1) {
                posShowToast(`Maximum available stock (${entry.available_quantity}) reached for ${entry.medication_name}.`, 'warning');
                return;
            }
            entry.qty += 1;
            renderCart();
        }
    }

    // ── Render Cart & Calculations ──
    function renderCart() {
        const orderItemsEl = document.getElementById('orderItems');
        const hiddenInputsEl = document.getElementById('posCartHiddenInputs');
        const orderCountEl = document.getElementById('orderCount');
        const rxBadgeEl = document.getElementById('rxOrderWarningBadge');
        const clearBtn = document.getElementById('clearButton');
        const discountBtn = document.getElementById('discountButton');
        const payBtn = document.getElementById('payButton');

        orderItemsEl.innerHTML = '';

        const hasRxItem = cart.some(entry => {
            const catItem = getCatalogItemByCode(entry.code);
            return Boolean(entry.requires_prescription || (catItem && catItem.requires_prescription));
        });

        if (rxBadgeEl) {
            rxBadgeEl.classList.toggle('d-none', !hasRxItem);
        }

        if (cart.length === 0) {
            orderItemsEl.innerHTML = `
                <div class="text-center text-muted py-4 my-auto px-2">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white border mb-2" style="width: 42px; height: 42px; color: #94a3b8;">
                        <i class="bi bi-cart3 fs-5"></i>
                    </div>
                    <p class="fw-semibold mb-0.5 small" style="color: var(--pos-ink-secondary);">No items in this order.</p>
                    <p class="mb-0" style="font-size: 11px; color: var(--pos-muted);">Click a medicine card to add items.</p>
                </div>
            `;
            hiddenInputsEl.innerHTML = '';
            orderCountEl.textContent = '0 Items';
            if (clearBtn) clearBtn.disabled = true;
            if (discountBtn) discountBtn.disabled = true;
            if (payBtn) payBtn.disabled = true;
        } else {
            if (clearBtn) clearBtn.disabled = false;
            if (discountBtn) discountBtn.disabled = false;
            if (payBtn) payBtn.disabled = false;

            let html = '';
            let inputsHtml = '';
            let totalQty = 0;

            cart.forEach((entry, idx) => {
                totalQty += entry.qty;
                const lineTotal = entry.unit_price * entry.qty;
                const catItem = getCatalogItemByCode(entry.code);
                const isRx = Boolean(entry.requires_prescription || (catItem && catItem.requires_prescription));

                html += `
                    <div class="pos-order-item" id="cart_item_${entry.cartItemId}">
                        <div class="flex-grow-1 min-w-0">
                            <div class="pos-order-item-heading d-flex align-items-center gap-1">
                                <strong class="text-truncate" title="${entry.medication_name}">${entry.medication_name}</strong>
                                <button class="pos-edit-item-btn ms-1" type="button"
                                        title="Edit quantity or strength variant"
                                        aria-label="Edit order item"
                                        onclick="openEditItem('${entry.cartItemId}')">
                                    <i class="bi bi-pencil-square" style="font-size: 10.5px;"></i>
                                </button>
                                ${isRx ? '<span class="pos-rx-badge" style="font-size:8.5px;">Rx</span>' : ''}
                            </div>
                            <div class="text-muted" style="font-size: 10.5px; margin-top: 2px;">
                                Qty. ${entry.qty} x ${money(entry.unit_price)} / unit
                            </div>
                            ${entry.prescription_item_id && entry.prescribed_qty ? `
                            <div class="text-muted" style="font-size: 9.5px; margin-top: 1px;">
                                Rx: ${entry.prescribed_qty} prescribed${entry.previously_dispensed_qty > 0 ? ` · ${entry.previously_dispensed_qty} prev` : ''} · <strong style="color:#087c73;">${entry.remaining_qty} rem</strong>
                            </div>` : ''}
                        </div>
                        <div class="text-end flex-shrink-0 d-flex align-items-center gap-1.5 ms-2">
                            <span class="pos-item-price">${money(lineTotal)}</span>
                            <button class="pos-edit-item-btn text-danger ms-1" type="button"
                                    title="Remove item"
                                    aria-label="Remove order item"
                                    onclick="posRemoveCartItem('${entry.cartItemId}')">
                                <i class="bi bi-x-lg" style="font-size: 10px;"></i>
                            </button>
                        </div>
                    </div>
                `;

                inputsHtml += `
                    <input type="hidden" name="items[${idx}][medication_name]" value="${entry.medication_name.replace(/"/g, '&quot;')}">
                    <input type="hidden" name="items[${idx}][medicine_code]" value="${entry.code}">
                    <input type="hidden" name="items[${idx}][quantity]" value="${entry.qty}">
                    ${entry.prescription_item_id ? `<input type="hidden" name="items[${idx}][prescription_item_id]" value="${entry.prescription_item_id}">` : ''}
                `;
            });

            orderItemsEl.innerHTML = html;
            hiddenInputsEl.innerHTML = inputsHtml;
            orderCountEl.textContent = `${totalQty} Item${totalQty === 1 ? '' : 's'}`;
        }

        // Update product card in-cart indicator badges in catalog grid
        document.querySelectorAll('.pos-product-card').forEach(card => {
            const cardCode = card.dataset.code;
            const inCart = cart.find(c => c.code.toLowerCase() === (cardCode || '').toLowerCase());
            const addBadge = card.querySelector('.pos-product-add');
            card.classList.toggle('in-cart', Boolean(inCart && inCart.qty > 0));
            if (addBadge) {
                if (inCart && inCart.qty > 0) {
                    addBadge.innerHTML = `<span style="font-size: 11px; font-weight: 800;">${inCart.qty}</span>`;
                    addBadge.style.background = 'var(--pos-primary)';
                    addBadge.style.color = '#ffffff';
                } else {
                    addBadge.textContent = '+';
                    addBadge.style.background = '';
                    addBadge.style.color = '';
                }
            }
        });

        // Calculations: Apply 12% VAT ONLY if a discount is applied; if no discount applied, do NOT put VAT 12%
        const subtotal = cart.reduce((sum, entry) => sum + (entry.unit_price * entry.qty), 0);
        const hasDiscountApplied = !!(appliedDiscount && (
            (appliedDiscount.rawType === 'custom_amount' && parseFloat(appliedDiscount.amount || 0) > 0) ||
            (discountPercent > 0 && appliedDiscount.type !== 'none')
        ));

        const isVatExempt = (hasDiscountApplied && (
            appliedDiscount.type === 'senior' ||
            appliedDiscount.type === 'senior_citizen' ||
            appliedDiscount.type === 'pwd' ||
            appliedDiscount.type === 'solo_parent' ||
            appliedDiscount.type === 'athlete' ||
            appliedDiscount.type === 'national_athlete'
        ) && (appliedDiscount.rate >= 20 || appliedDiscount.type === 'solo_parent'));

        let vat = 0;
        let discount = 0;
        let total = 0;

        if (!hasDiscountApplied) {
            // No discount applied -> do NOT put 12% VAT (VAT is 0.00)
            discount = 0.00;
            vat = 0.00;
            total = subtotal;
        } else if (appliedDiscount && appliedDiscount.rawType === 'custom_amount') {
            discount = Math.min(subtotal, Math.round(parseFloat(appliedDiscount.amount || 0) * 100) / 100);
            total = Math.max(0, Math.round((subtotal - discount) * 100) / 100);
            const vatableNet = Math.round((total / (1 + POS_VAT_RATE)) * 100) / 100;
            vat = Math.round((total - vatableNet) * 100) / 100;
        } else if (isVatExempt) {
            const netBase = Math.round((subtotal / (1 + POS_VAT_RATE)) * 100) / 100;
            discount = Math.round((netBase * (discountPercent / 100)) * 100) / 100;
            vat = 0.00;
            total = Math.max(0, Math.round((netBase - discount) * 100) / 100);
        } else {
            discount = Math.round((subtotal * (discountPercent / 100)) * 100) / 100;
            total = Math.max(0, Math.round((subtotal - discount) * 100) / 100);
            const vatableNet = Math.round((total / (1 + POS_VAT_RATE)) * 100) / 100;
            vat = Math.round((total - vatableNet) * 100) / 100;
        }

        document.getElementById('patientTypeDisplay').textContent =
            patientType ? patientType.toUpperCase() : 'OUTPATIENT';

        document.getElementById('subtotal').textContent = money(subtotal);
        document.getElementById('vat').textContent = money(vat);

        const vatLabelEl = document.getElementById('vatLabel');
        if (vatLabelEl) {
            if (!hasDiscountApplied) {
                vatLabelEl.textContent = 'VAT';
            } else if (isVatExempt) {
                vatLabelEl.textContent = 'VAT (Exempt)';
            } else {
                vatLabelEl.textContent = `VAT (${Math.round(POS_VAT_RATE * 100)}%)`;
            }
        }

        let discountDisplayLabel = "Discount";
        if (appliedDiscount) {
            if (appliedDiscount.rawType === 'custom_amount') {
                discountDisplayLabel = `${appliedDiscount.name.toUpperCase()} (₱${parseFloat(appliedDiscount.amount).toFixed(2)})`;
            } else {
                discountDisplayLabel = `${appliedDiscount.name.toUpperCase()} (${appliedDiscount.rate}%)`;
            }
        }
        document.getElementById('discountLabel').textContent = discountDisplayLabel;

        document.getElementById('discount').textContent = money(discount);
        document.getElementById('total').textContent = money(total);

        // Sync hidden checkout form values
        document.getElementById('posFormPatientType').value = patientType ? (patientType.charAt(0).toUpperCase() + patientType.slice(1)) : 'Outpatient';
        document.getElementById('posFormDiscountType').value = appliedDiscount ? (appliedDiscount.type === 'senior' ? 'senior_citizen' : appliedDiscount.type) : 'none';
        document.getElementById('posFormDiscountRef').value = appliedDiscount ? (appliedDiscount.governmentId || '') : '';
        posSyncCustomDiscountFormFields();

        posUpdatePatientContextUI();
        posSyncLinkedPrescriptionUI();
        posPersistCartState();
    }

    function posSyncCustomDiscountFormFields() {
        const rateEl   = document.getElementById('posFormCustomDiscountRate');
        const amountEl = document.getElementById('posFormCustomDiscountAmount');
        const isCustomPercent = Boolean(appliedDiscount && appliedDiscount.rawType === 'custom_percentage' && parseFloat(appliedDiscount.rate || 0) > 0);
        const isCustomAmount  = Boolean(appliedDiscount && appliedDiscount.rawType === 'custom_amount' && parseFloat(appliedDiscount.amount || 0) > 0);

        if (rateEl) {
            rateEl.value    = isCustomPercent ? String(appliedDiscount.rate) : '';
            rateEl.disabled = !isCustomPercent;
        }
        if (amountEl) {
            amountEl.value    = isCustomAmount ? String(appliedDiscount.amount) : '';
            amountEl.disabled = !isCustomAmount;
        }
        const notesEl = document.getElementById('posFormNotes');
        if (notesEl) {
            const tinVal = appliedDiscount && appliedDiscount.tin ? String(appliedDiscount.tin).trim() : '';
            notesEl.value = tinVal !== '' ? ('TIN: ' + tinVal) : '';
        }
    }

    function posUpdatePatientContextUI() {
        const isActivelyAdmitted = Boolean(
            selectedPatientRecord && (
                selectedPatientRecord.admission_status === 'Admitted'
                || selectedPatientRecord.resolved_admission_status === 'Admitted'
                || (selectedPatientRecord.patient_type === 'Inpatient' && selectedPatientRecord.admission_status !== 'Discharged' && selectedPatientRecord.resolved_admission_status !== 'Discharged')
            )
        );
        const isDischarged = Boolean(
            selectedPatientRecord && (
                selectedPatientRecord.admission_status === 'Discharged'
                || selectedPatientRecord.resolved_admission_status === 'Discharged'
            )
        );

        const headerTxnMode = document.getElementById('headerActiveTxnMode');
        if (headerTxnMode) {
            if (isActivelyAdmitted || patientType === 'inpatient') {
                headerTxnMode.textContent = 'Inpatient Counter';
            } else {
                headerTxnMode.textContent = 'Outpatient Counter';
            }
        }

        const ctxCard = document.getElementById('posPatientContextCard');
        const ctxStrip = ctxCard ? ctxCard.closest('.pos-context-strip') : null;
        const payBtn  = document.getElementById('payButton');
        if (ctxCard) {
            if (selectedPatientRecord) {
                if (ctxStrip) ctxStrip.style.display = 'block';
                ctxCard.style.display = 'block';
                document.getElementById('ctxPatientName').textContent = `${selectedPatientRecord.first_name || ''} ${selectedPatientRecord.last_name || ''}`.trim() || 'Patient Record Linked';
                document.getElementById('ctxPatientRef').textContent  = selectedPatientRecord.patient_no || 'N/A';
                document.getElementById('ctxAdmissionRef').textContent = isActivelyAdmitted ? (selectedPatientRecord.admission_no || selectedPatientRecord.resolved_admission_no || 'ADM-ACTIVE') : 'N/A';

                const badgeEl = document.getElementById('ctxAdmissionBadge');
                const disEl   = document.getElementById('ctxDischargedNotice');
                if (isActivelyAdmitted) {
                    badgeEl.className   = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                    badgeEl.textContent = 'ADMITTED';
                    if (disEl) disEl.style.display = 'none';
                } else if (isDischarged) {
                    badgeEl.className   = 'badge bg-secondary-subtle text-secondary border';
                    badgeEl.textContent = 'DISCHARGED';
                    if (disEl) disEl.style.display = 'block';
                } else {
                    badgeEl.className   = 'badge bg-info-subtle text-info-emphasis border border-info-subtle';
                    badgeEl.textContent = 'OUTPATIENT';
                    if (disEl) disEl.style.display = 'none';
                }

                const rxEl = document.getElementById('ctxRxAvailability');
                if (rxEl) {
                    if (linkedPrescriptionData && linkedPrescriptionData.prescription_no) {
                        rxEl.textContent = linkedPrescriptionData.prescription_no;
                    } else if (selectedPatientRecord.rx_count && selectedPatientRecord.rx_count > 0) {
                        rxEl.textContent = `${selectedPatientRecord.rx_count} Active e-Rx (Optional)`;
                    } else {
                        rxEl.textContent = 'Optional / Physical Rx Supported';
                    }
                }
            } else if (patientType === 'inpatient') {
                if (ctxStrip) ctxStrip.style.display = 'block';
                ctxCard.style.display = 'block';
                document.getElementById('ctxPatientName').textContent = 'No Inpatient Selected';
                document.getElementById('ctxPatientRef').textContent  = '—';
                document.getElementById('ctxAdmissionRef').textContent = '—';
                const badgeEl = document.getElementById('ctxAdmissionBadge');
                if (badgeEl) {
                    badgeEl.className   = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                    badgeEl.textContent = 'INPATIENT';
                }
                const disEl = document.getElementById('ctxDischargedNotice');
                if (disEl) disEl.style.display = 'none';
                const rxEl = document.getElementById('ctxRxAvailability');
                if (rxEl) rxEl.textContent = 'Select Inpatient Record';
            } else {
                ctxCard.style.display = 'none';
                if (ctxStrip) ctxStrip.style.display = 'none';
            }
        }

        if (payBtn) {
            if (isActivelyAdmitted || patientType === 'inpatient') {
                payBtn.classList.add('inpatient-mode');
                payBtn.innerHTML = '<i class="bi bi-hospital me-1"></i> SEND TO INPATIENT BILLING &rarr;';
            } else {
                payBtn.classList.remove('inpatient-mode');
                payBtn.innerHTML = 'Proceed to Payment &rarr;';
            }
        }
    }

    function posToggleTxnMode() {
        if (patientType === 'inpatient') {
            posQuickSwitchType('outpatient');
        } else {
            posQuickSwitchType('inpatient');
        }
    }

    function posQuickSwitchType(type) {
        if (type === 'outpatient') {
            patientType = 'outpatient';
            selectedPatientRecord = null;
            document.getElementById('posFormPatientId').value = '';
            document.getElementById('posFormCustomerName').value = 'Walk-In Customer';
            document.getElementById('posFormPatientType').value = 'Outpatient';
            document.getElementById('posFormPaymentMethod').value = 'Cash';
            document.getElementById('customerName').value = 'Walk-In Customer';
            if (!posHasLinkedPrescription()) {
                document.getElementById('posFormPrescriptionId').value = '';
                document.getElementById('posFormSaleType').value = 'walk_in';
            }
            const ptSelect = document.getElementById('patientTypeSelect');
            if (ptSelect) ptSelect.value = 'walkin';
            const hospOpt = document.getElementById('optHospitalBilling');
            if (hospOpt) { hospOpt.hidden = true; hospOpt.style.display = 'none'; }
            const paySel = document.getElementById('paymentMethodSelect');
            if (paySel && paySel.value === 'Hospital Billing') paySel.value = 'Cash';
            renderCart();
            posShowToast('Switched to Outpatient Counter (Direct Payment).');
        } else {
            patientType = 'inpatient';
            document.getElementById('posFormPatientType').value = 'Inpatient';
            document.getElementById('posFormPaymentMethod').value = 'Hospital Billing';
            const ptSelect = document.getElementById('patientTypeSelect');
            if (ptSelect) ptSelect.value = 'inpatient';
            const hospOpt = document.getElementById('optHospitalBilling');
            if (hospOpt) { hospOpt.hidden = false; hospOpt.style.display = ''; }
            const paySel = document.getElementById('paymentMethodSelect');
            if (paySel) paySel.value = 'Hospital Billing';
            renderCart();
            posShowToast('Switched to Inpatient Counter. Select an admitted patient record.');
            posOpenPatientModalForInpatient();
        }
    }

    function posOpenPatientModalForInpatient() {
        patientType = 'inpatient';
        const ptSelect = document.getElementById('patientTypeSelect');
        if (ptSelect) ptSelect.value = 'inpatient';
        document.getElementById('patientTypeError').style.display = 'none';
        posOnPatientTypeDropdownChange();
        document.getElementById('patientTypeModal').classList.add('show');
    }

    function posRemoveCartItem(cartItemId) {
        cart = cart.filter(item => item.cartItemId !== cartItemId);
        renderCart();
    }

    // ── EDIT ORDER ITEM MODAL ──
    function openEditItem(cartItemId) {
        const entry = cart.find(item => item.cartItemId === cartItemId);
        if (!entry) return;

        editingCartItemId = cartItemId;
        const catalogItem = getCatalogItemByCode(entry.code) || entry;

        document.getElementById('editItemName').value = catalogItem.medication_name;

        const strengthSelect = document.getElementById('editItemStrength');
        strengthSelect.innerHTML = '';

        const variants = getVariantsForMedicine(catalogItem);
        const displayVariants = variants.length > 0 ? variants : [catalogItem];

        displayVariants.forEach(v => {
            const opt = document.createElement('option');
            opt.value = v.code;
            const avail = getAvailableStock(v.code, entry.cartItemId);
            opt.textContent = `${v.medication_name} (${v.strength || v.dosage_form}) — ${avail} available [₱${parseFloat(v.unit_price).toFixed(2)}]`;
            if (v.code.toLowerCase() === entry.code.toLowerCase()) {
                opt.selected = true;
            }
            if (avail <= 0 && v.code.toLowerCase() !== entry.code.toLowerCase()) {
                opt.disabled = true;
            }
            strengthSelect.appendChild(opt);
        });

        document.getElementById('editItemQty').value = entry.qty;
        document.getElementById('editItemError').style.display = 'none';

        posUpdateEditStockInfo();
        document.getElementById('editItemModal').classList.add('show');
    }

    function posUpdateEditStockInfo() {
        const selectedCode = document.getElementById('editItemStrength').value;
        const entry = cart.find(item => item.cartItemId === editingCartItemId);
        const available = getAvailableStock(selectedCode, entry ? entry.cartItemId : null);
        const item = getCatalogItemByCode(selectedCode);
        const rxMaxRem = (entry && entry.prescription_item_id && entry.remaining_qty) ? parseInt(entry.remaining_qty, 10) : null;
        const effectiveMax = rxMaxRem !== null ? Math.min(available, rxMaxRem) : available;

        const infoEl = document.getElementById('editItemStockInfo');
        const qtyInput = document.getElementById('editItemQty');

        if (!item || effectiveMax <= 0) {
            qtyInput.max = 0;
            infoEl.textContent = 'No available stock or remaining prescription balance for this variant.';
        } else {
            qtyInput.max = effectiveMax;
            infoEl.textContent = rxMaxRem !== null
                ? `Rx Remaining: ${rxMaxRem} · Stock Available: ${available} (Max allowed: ${effectiveMax}). Unit price: ${money(item.unit_price)}.`
                : `${available} unit(s) available for this strength. Unit price: ${money(item.unit_price)}.`;
            if (parseInt(qtyInput.value, 10) > effectiveMax) {
                qtyInput.value = effectiveMax;
            }
        }
    }

    function posOnEditQtyChange() {
        const qtyInput = document.getElementById('editItemQty');
        const max = parseInt(qtyInput.max || '1', 10);
        let val = parseInt(qtyInput.value || '1', 10);
        if (isNaN(val) || val < 1) val = 1;
        if (val > max) val = max;
        qtyInput.value = val;
    }

    function posSaveEditItem() {
        const entry = cart.find(item => item.cartItemId === editingCartItemId);
        if (!entry) return;

        const selectedCode = document.getElementById('editItemStrength').value;
        const newCatalogItem = getCatalogItemByCode(selectedCode);
        const qtyInput = document.getElementById('editItemQty');
        const qty = parseInt(qtyInput.value, 10);
        const available = getAvailableStock(selectedCode, entry.cartItemId);
        const rxMaxRem = (entry.prescription_item_id && entry.remaining_qty) ? parseInt(entry.remaining_qty, 10) : null;
        const effectiveMax = rxMaxRem !== null ? Math.min(available, rxMaxRem) : available;
        const errorEl = document.getElementById('editItemError');

        if (!newCatalogItem || isNaN(qty) || qty < 1 || qty > effectiveMax) {
            errorEl.textContent = newCatalogItem
                ? `Enter a quantity from 1 to ${effectiveMax}${rxMaxRem !== null ? ' (capped by prescription remaining & stock)' : ' for the selected stock strength'}.`
                : 'Select an available stock strength.';
            errorEl.style.display = 'block';
            return;
        }

        const existingTarget = cart.find(i => i.cartItemId !== entry.cartItemId && i.code.toLowerCase() === selectedCode.toLowerCase());
        if (existingTarget) {
            existingTarget.qty += qty;
            cart = cart.filter(i => i.cartItemId !== entry.cartItemId);
        } else {
            entry.code = newCatalogItem.code;
            entry.medication_name = newCatalogItem.medication_name;
            entry.strength = newCatalogItem.strength;
            entry.dosage_form = newCatalogItem.dosageForm || newCatalogItem.dosage_form;
            entry.unit_price = parseFloat(newCatalogItem.unit_price);
            entry.available_quantity = newCatalogItem.available_quantity;
            entry.requires_prescription = Boolean(newCatalogItem.requires_prescription);
            entry.qty = qty;
        }

        posCloseEditItemModal();
        renderCart();
        posShowToast('Order item updated.');
    }

    function posCloseEditItemModal() {
        document.getElementById('editItemModal').classList.remove('show');
        editingCartItemId = null;
    }

    // ── SELECT DISCOUNT MODAL ──
    function posOpenDiscountModal() {
        if (cart.length === 0) {
            posShowToast('Add products to the order before applying a discount.', 'warning');
            return;
        }

        const nameInput = document.getElementById('customerName');
        const idInput   = document.getElementById('governmentIdNumber');
        const tinInput  = document.getElementById('customerTin');
        const clearWrap = document.getElementById('clearDiscountWrap');

        if (appliedDiscount) {
            const rawType = appliedDiscount.rawType || (
                appliedDiscount.type.startsWith('senior') ? 'senior' :
                (appliedDiscount.type.startsWith('pwd') ? 'pwd' :
                (appliedDiscount.type.includes('athlete') ? 'athlete' : appliedDiscount.type))
            );
            posSelectDiscountType(rawType);
            if (appliedDiscount.rate) {
                posSelectRate(appliedDiscount.rate);
            }
            if (rawType === 'custom_percentage' && document.getElementById('customPercentValue')) {
                document.getElementById('customPercentValue').value = appliedDiscount.rate;
            }
            if (rawType === 'custom_amount' && document.getElementById('customAmountValue')) {
                document.getElementById('customAmountValue').value = appliedDiscount.amount;
            }
            nameInput.value = appliedDiscount.customerName || '';
            idInput.value   = appliedDiscount.governmentId || '';
            tinInput.value  = appliedDiscount.tin || '';
            if (clearWrap) clearWrap.style.display = 'block';
        } else {
            posSelectDiscountType('senior');
            posSelectRate(20);
            nameInput.value = selectedPatientRecord ? `${selectedPatientRecord.first_name} ${selectedPatientRecord.last_name}`.trim() : '';
            idInput.value   = '';
            tinInput.value  = '';
            if (clearWrap) clearWrap.style.display = 'none';
        }

        document.getElementById('discountError').style.display = 'none';
        document.getElementById('discountModal').classList.add('show');
        nameInput.focus();
    }

    function posSelectDiscountType(type) {
        currentSelectedDiscountType = type;
        const def = discountDefinitions[type];
        if (!def) return;

        document.querySelectorAll('.pos-discount-type-card').forEach(c => c.classList.remove('active'));
        const activeCard = document.getElementById(`card_${type}`);
        if (activeCard) activeCard.classList.add('active');

        const banner = document.getElementById('discountRateBanner');
        const customWrap = document.getElementById('customDiscountInputWrap');
        const customPercentField = document.getElementById('customPercentField');
        const customAmountField = document.getElementById('customAmountField');

        if (def.hasRateToggle) {
            banner.style.display = 'flex';
            document.getElementById('rateBannerLabel').textContent = def.rateLabel;
            posSelectRate(currentSelectedDiscountRate || def.defaultRate);
        } else {
            banner.style.display = 'none';
            if (def.rates.length > 0) {
                currentSelectedDiscountRate = def.rates[0];
            }
        }

        if (type === 'custom_percentage') {
            if (customWrap) customWrap.style.display = 'block';
            if (customPercentField) customPercentField.style.display = 'block';
            if (customAmountField) customAmountField.style.display = 'none';
            const percentInput = document.getElementById('customPercentValue');
            currentSelectedDiscountRate = percentInput ? (parseFloat(percentInput.value) || 5) : 5;
        } else if (type === 'custom_amount') {
            if (customWrap) customWrap.style.display = 'block';
            if (customPercentField) customPercentField.style.display = 'none';
            if (customAmountField) customAmountField.style.display = 'block';
            const amountInput = document.getElementById('customAmountValue');
            currentCustomAmount = amountInput ? (parseFloat(amountInput.value) || 50) : 50;
        } else {
            if (customWrap) customWrap.style.display = 'none';
            if (customPercentField) customPercentField.style.display = 'none';
            if (customAmountField) customAmountField.style.display = 'none';
        }

        const labelEl = document.getElementById('governmentIdLabel');
        const inputEl = document.getElementById('governmentIdNumber');
        labelEl.textContent = def.idLabel;
        inputEl.placeholder = def.placeholder;

        posUpdateDiscountSummaryNote();
    }

    function posSelectRate(rate) {
        currentSelectedDiscountRate = rate;
        const pill5 = document.getElementById('ratePill5');
        const pill20 = document.getElementById('ratePill20');
        if (rate === 5) {
            pill5.classList.add('active');
            pill20.classList.remove('active');
        } else {
            pill20.classList.add('active');
            pill5.classList.remove('active');
        }
        posUpdateDiscountSummaryNote();
    }

    function posOnCustomValueChange() {
        if (currentSelectedDiscountType === 'custom_percentage') {
            currentSelectedDiscountRate = parseFloat(document.getElementById('customPercentValue').value) || 0;
        } else if (currentSelectedDiscountType === 'custom_amount') {
            currentCustomAmount = parseFloat(document.getElementById('customAmountValue').value) || 0;
        }
        posUpdateDiscountSummaryNote();
    }

    function posUpdateDiscountSummaryNote() {
        const def = discountDefinitions[currentSelectedDiscountType];
        const textEl = document.getElementById('discountSummaryText');
        if (!def || !textEl) return;

        if (currentSelectedDiscountType === 'senior' || currentSelectedDiscountType === 'pwd') {
            if (currentSelectedDiscountRate === 20) {
                textEl.textContent = `${def.name} statutory discount (20% + 12% VAT Exemption) will be applied.`;
            } else {
                textEl.textContent = `${def.name} special discount (5% rate) will be applied.`;
            }
        } else if (currentSelectedDiscountType === 'custom_percentage') {
            textEl.textContent = `Custom discount (${currentSelectedDiscountRate}% off) will be applied.`;
        } else if (currentSelectedDiscountType === 'custom_amount') {
            textEl.textContent = `Custom discount (₱${currentCustomAmount.toFixed(2)} off) will be applied.`;
        } else {
            textEl.textContent = def.summary;
        }
    }

    function posApplyDiscount() {
        const name = document.getElementById('customerName').value.trim();
        const id   = document.getElementById('governmentIdNumber').value.trim();
        const tin  = document.getElementById('customerTin').value.trim();
        const def  = discountDefinitions[currentSelectedDiscountType];
        const errEl = document.getElementById('discountError');

        if (!name) {
            errEl.textContent = "Please enter the customer's full name as shown on their ID.";
            errEl.style.display = 'block';
            return;
        }

        if (!id) {
            errEl.textContent = `Please enter the ${def ? def.idLabel : 'ID Number'}.`;
            errEl.style.display = 'block';
            return;
        }

        if (currentSelectedDiscountType === 'custom_percentage') {
            const pct = parseFloat(document.getElementById('customPercentValue')?.value || '0');
            if (!Number.isFinite(pct) || pct <= 0 || pct > 100) {
                errEl.textContent = 'Custom discount percentage must be greater than 0% and not exceed 100%.';
                errEl.style.display = 'block';
                return;
            }
            currentSelectedDiscountRate = pct;
        } else if (currentSelectedDiscountType === 'custom_amount') {
            const amt = parseFloat(document.getElementById('customAmountValue')?.value || '0');
            const subtotal = cart.reduce((sum, entry) => sum + (entry.unit_price * entry.qty), 0);
            if (!Number.isFinite(amt) || amt <= 0) {
                errEl.textContent = 'Custom discount amount must be greater than ₱0.00.';
                errEl.style.display = 'block';
                return;
            }
            if (amt > subtotal) {
                errEl.textContent = `Custom discount amount (₱${amt.toFixed(2)}) cannot exceed the order subtotal (₱${subtotal.toFixed(2)}).`;
                errEl.style.display = 'block';
                return;
            }
            currentCustomAmount = amt;
        }

        errEl.style.display = 'none';

        let backendType = currentSelectedDiscountType;
        let rate = currentSelectedDiscountRate;

        if (currentSelectedDiscountType === 'senior') {
            backendType = (rate === 5) ? 'senior_5' : 'senior_citizen';
        } else if (currentSelectedDiscountType === 'pwd') {
            backendType = (rate === 5) ? 'pwd_5' : 'pwd';
        } else if (currentSelectedDiscountType === 'athlete') {
            backendType = 'national_athlete';
        }

        appliedDiscount = {
            type: backendType,
            rawType: currentSelectedDiscountType,
            name: def ? def.name : currentSelectedDiscountType,
            rate: rate,
            amount: currentCustomAmount,
            customerName: name,
            governmentId: id,
            tin: tin
        };

        discountPercent = rate;
        document.getElementById('posFormCustomerName').value = name;

        posCloseDiscountModal();
        renderCart();
        posShowToast(`${appliedDiscount.name} discount applied.`);
    }

    function posClearDiscount() {
        appliedDiscount = null;
        discountPercent = 0;
        document.getElementById('customerName').value = '';
        document.getElementById('governmentIdNumber').value = '';
        document.getElementById('customerTin').value = '';
        const clearWrap = document.getElementById('clearDiscountWrap');
        if (clearWrap) clearWrap.style.display = 'none';
        posCloseDiscountModal();
        renderCart();
        posShowToast('Discount removed.');
    }

    function posCloseDiscountModal() {
        document.getElementById('discountModal').classList.remove('show');
    }

    // ── PATIENT TYPE / TRANSACTION TYPE MODAL ──
    function posOpenPatientModal() {
        posSyncLinkedPrescriptionUI();
        const ptSelect = document.getElementById('patientTypeSelect');
        if (ptSelect) {
            if (patientType === 'inpatient') {
                ptSelect.value = 'inpatient';
            } else if (selectedPatientRecord || posHasLinkedPrescription()) {
                ptSelect.value = 'outpatient';
            } else {
                ptSelect.value = 'walkin';
            }
        }
        document.getElementById('patientTypeError').style.display = 'none';
        posOnPatientTypeDropdownChange();
        document.getElementById('patientTypeModal').classList.add('show');
    }

    function posOnPatientTypeDropdownChange() {
        document.getElementById('patientTypeError').style.display = 'none';
        const ptSelect = document.getElementById('patientTypeSelect');
        const selectedType = ptSelect ? (ptSelect.value || '').toLowerCase() : '';

        const walkinNotice = document.getElementById('walkinRegistryNotice');
        const regTableWrap = document.getElementById('patientRegistryTableContainer');

        if (selectedType === 'walkin') {
            if (walkinNotice) walkinNotice.style.display = 'block';
            if (regTableWrap) regTableWrap.style.display = 'none';
        } else {
            if (walkinNotice) walkinNotice.style.display = 'none';
            if (regTableWrap) regTableWrap.style.display = 'block';
            posFilterPatientRegistry();
        }
    }

    function posFilterPatientRegistry() {
        const ptSelect = document.getElementById('patientTypeSelect');
        const selectedType = ptSelect ? (ptSelect.value || '').toLowerCase() : '';
        const searchInput = document.getElementById('patientSearchInput');
        const q = (searchInput ? searchInput.value : '').toLowerCase().trim();

        const registryTitle = document.getElementById('patientRegistryTitle');
        if (registryTitle) {
            if (selectedType === 'inpatient') {
                registryTitle.textContent = 'Link Inpatient Record (Active Admissions)';
            } else if (selectedType === 'outpatient') {
                registryTitle.textContent = 'Link Outpatient Record';
            } else {
                registryTitle.textContent = 'Link Hospital Patient Record';
            }
        }

        let visibleCount = 0;
        document.querySelectorAll('.patient-picker-row').forEach(row => {
            const no = row.dataset.no || '';
            const name = row.dataset.name || '';
            const type = (row.dataset.type || '').toLowerCase();
            const admStatus = (row.dataset.admStatus || '').toLowerCase();
            const ward = row.dataset.ward || '';
            const bed = row.dataset.bed || '';

            let isTypeMatch = true;
            if (selectedType === 'inpatient') {
                isTypeMatch = (type === 'inpatient' || admStatus === 'admitted');
            } else if (selectedType === 'outpatient') {
                isTypeMatch = (type === 'outpatient' || admStatus === 'outpatient');
            }

            const searchMatch = q === '' || `${no} ${name} ${type} ${ward} ${bed} ${admStatus}`.includes(q);
            const isVisible = isTypeMatch && searchMatch;
            row.style.display = isVisible ? '' : 'none';
            if (isVisible) visibleCount++;
        });

        const emptyRow = document.getElementById('patientRegistryEmptyRow');
        if (emptyRow) {
            emptyRow.style.display = visibleCount === 0 ? '' : 'none';
            const emptyMsg = document.getElementById('patientRegistryEmptyMsg');
            if (emptyMsg && visibleCount === 0) {
                emptyMsg.textContent = selectedType === 'inpatient'
                    ? 'No inpatient records found matching criteria.'
                    : (selectedType === 'outpatient'
                        ? 'No outpatient records found matching criteria.'
                        : 'No matching patient records found.');
            }
        }
    }

    function posPickPatientRecord(id, no, name, type, ward, bed, admStatus = null, admNo = null, rxCount = 0, firstRxId = null, firstRxNo = '') {
        const resolvedStatus = admStatus || (type === 'Inpatient' ? 'Admitted' : 'Outpatient');
        selectedPatientRecord = {
            id,
            patient_no: no,
            first_name: name,
            last_name: '',
            patient_type: type,
            ward,
            bed_number: bed,
            admission_status: resolvedStatus,
            admission_no: admNo || 'N/A',
            rx_count: rxCount || 0,
            first_rx_id: firstRxId,
            first_rx_no: firstRxNo
        };

        const hospOpt = document.getElementById('optHospitalBilling');
        const paySel = document.getElementById('paymentMethodSelect');
        if (resolvedStatus === 'Admitted') {
            patientType = 'inpatient';
            document.getElementById('posFormPaymentMethod').value = 'Hospital Billing';
            if (hospOpt) { hospOpt.hidden = false; hospOpt.style.display = ''; }
            if (paySel) paySel.value = 'Hospital Billing';
        } else {
            patientType = 'outpatient';
            document.getElementById('posFormPaymentMethod').value = 'Cash';
            if (hospOpt) { hospOpt.hidden = true; hospOpt.style.display = 'none'; }
            if (paySel && paySel.value === 'Hospital Billing') paySel.value = 'Cash';
        }

        const hasExplicitLinkedRxForPatient = Boolean(
            linkedPrescriptionData
            && linkedPrescriptionData.id
            && String(linkedPrescriptionData.patient_id) === String(id)
        );
        if (hasExplicitLinkedRxForPatient) {
            document.getElementById('posFormPrescriptionId').value = String(linkedPrescriptionData.id);
            document.getElementById('posFormSaleType').value = 'prescription';
        } else {
            linkedPrescriptionData = null;
            recordDispensing = false;
            document.getElementById('posFormPrescriptionId').value = '';
            document.getElementById('posFormSaleType').value = 'walk_in';
            const recForm = document.getElementById('posFormRecordDispensing');
            if (recForm) recForm.value = '0';
        }

        document.getElementById('patientTypeSelect').value = (patientType === 'inpatient' ? 'inpatient' : 'outpatient');
        document.getElementById('posFormPatientId').value = id;
        document.getElementById('posFormCustomerName').value = name;
        document.getElementById('customerName').value = name;

        posClosePatientTypeModal();
        renderCart();
        posShowToast(`Patient ${name} (${resolvedStatus.toUpperCase()}) linked.`);
    }

    function posApplyPatientType() {
        const val = document.getElementById('patientTypeSelect').value;
        if (!['walkin', 'outpatient', 'inpatient'].includes(val)) {
            document.getElementById('patientTypeError').style.display = 'block';
            return;
        }

        if (val === 'walkin' && posHasLinkedPrescription()) {
            posShowToast('Prescription-linked transactions cannot be converted into Walk-in Sales.', 'error');
            return;
        }

        const hospOpt = document.getElementById('optHospitalBilling');
        const paySel = document.getElementById('paymentMethodSelect');

        if (val === 'walkin') {
            patientType = 'outpatient';
            selectedPatientRecord = null;
            document.getElementById('posFormPatientId').value = '';
            document.getElementById('posFormCustomerName').value = 'Walk-In Customer';
            document.getElementById('posFormPatientType').value = 'Outpatient';
            document.getElementById('posFormPaymentMethod').value = 'Cash';
            document.getElementById('posFormPrescriptionId').value = '';
            document.getElementById('posFormSaleType').value = 'walk_in';
            document.getElementById('customerName').value = 'Walk-In Customer';
            if (hospOpt) { hospOpt.hidden = true; hospOpt.style.display = 'none'; }
            if (paySel && paySel.value === 'Hospital Billing') paySel.value = 'Cash';
            posShowToast('Walk-in Sale applied (No patient record linked).');
        } else if (val === 'outpatient') {
            patientType = 'outpatient';
            document.getElementById('posFormPatientType').value = 'Outpatient';
            if (hospOpt) { hospOpt.hidden = true; hospOpt.style.display = 'none'; }
            if (paySel && paySel.value === 'Hospital Billing') paySel.value = 'Cash';
            posShowToast('Switched to Outpatient Counter (Direct Payment).');
        } else if (val === 'inpatient') {
            patientType = 'inpatient';
            document.getElementById('posFormPatientType').value = 'Inpatient';
            document.getElementById('posFormPaymentMethod').value = 'Hospital Billing';
            if (hospOpt) { hospOpt.hidden = false; hospOpt.style.display = ''; }
            if (paySel) paySel.value = 'Hospital Billing';
            posShowToast('Switched to Inpatient Counter.');
        }
        posUpdatePatientContextUI();
        posClosePatientTypeModal();
        renderCart();
    }

    function posClosePatientTypeModal() {
        document.getElementById('patientTypeModal').classList.remove('show');
    }

    // ── CLEAR ORDER WITH CONFIRMATION DIALOG ──
    function posClearOrder() {
        if (cart.length === 0) {
            posShowToast('There are no items in the order to clear.', 'warning');
            return;
        }

        const totalQty = cart.reduce((sum, item) => sum + item.qty, 0);
        const countEl = document.getElementById('clearModalItemCount');
        if (countEl) countEl.textContent = totalQty;

        const clearModal = document.getElementById('clearCartModal');
        if (clearModal) {
            clearModal.classList.add('show');
        } else if (confirm('Are you sure you want to clear the current order?')) {
            posConfirmClearOrder();
        }
    }

    function posCloseClearCartModal() {
        const clearModal = document.getElementById('clearCartModal');
        if (clearModal) clearModal.classList.remove('show');
    }

    function posConfirmClearOrder() {
        cart = [];
        discountPercent = 0;
        appliedDiscount = null;
        patientType = 'outpatient';
        selectedPatientRecord = null;
        linkedPrescriptionData = null;
        recordDispensing = false;
        const recForm = document.getElementById('posFormRecordDispensing');
        if (recForm) recForm.value = '0';
        posClearStoredCartState();

        document.getElementById('posFormPatientId').value = '';
        document.getElementById('posFormCustomerName').value = 'Walk-In Customer';
        document.getElementById('posFormPatientType').value = 'Outpatient';
        document.getElementById('posFormPrescriptionId').value = '';
        document.getElementById('posFormSaleType').value = 'walk_in';
        document.getElementById('patientTypeDisplay').textContent = 'OUTPATIENT';

        posCloseClearCartModal();
        renderCart();
        posShowToast('Order cleared.');
    }

    // ── PROCEED TO PAYMENT ──
    function posHandleProceedToPayment() {
        if (cart.length === 0) {
            posShowToast('Your order is empty. Select and add medicines from the catalog first.', 'warning');
            return;
        }

        if (!patientType) {
            patientType = 'outpatient';
            document.getElementById('posFormPatientType').value = 'Outpatient';
            document.getElementById('patientTypeDisplay').textContent = 'OUTPATIENT';
        }

        const totalText = document.getElementById('total').textContent;
        const totalNum  = parseFloat(totalText.replace(/[^0-9.]/g, '')) || 0;

        const modalTotalEl = document.getElementById('modalTotalDue');
        if (modalTotalEl) modalTotalEl.textContent = totalText;

        const modalItemsEl = document.getElementById('modalOrderItemsCount');
        if (modalItemsEl) modalItemsEl.textContent = document.getElementById('orderCount').textContent;

        const modalDiscEl  = document.getElementById('modalDiscountApplied');
        if (modalDiscEl)  modalDiscEl.textContent = document.getElementById('discountLabel').textContent;

        const custName = document.getElementById('posFormCustomerName').value || 'Walk-In Customer';
        const modalCustInput = document.getElementById('modalCustomerName');
        if (modalCustInput) modalCustInput.value = custName;

        const modalPtSelect = document.getElementById('modalPatientType');
        if (modalPtSelect) modalPtSelect.value = patientType.toLowerCase();

        const tenderInput = document.getElementById('paymentTenderedInput');
        if (tenderInput && (!tenderInput.value || parseFloat(tenderInput.value) <= 0)) {
            tenderInput.value = totalNum.toFixed(2);
        }

        const isActivelyAdmitted = (patientType === 'inpatient');
        const payMethodSelect = document.getElementById('paymentMethodSelect');
        const hospBillingOpt = document.getElementById('optHospitalBilling');
        const cashRow = document.getElementById('cashTenderRow');
        const confirmBtn = document.getElementById('confirmPayment');
        const payTitle = document.getElementById('paymentTitle');

        // Sync Prescription Dispensing toggle inside Settlement modal
        const recDispWrap = document.getElementById('modalRecordDispensingWrap');
        const recDispChk  = document.getElementById('modalRecordDispensingCheckbox');
        const recDispRxNo = document.getElementById('modalLinkedRxNo');
        const hasLinkedRx = posHasLinkedPrescription();
        if (recDispWrap) {
            recDispWrap.style.display = hasLinkedRx ? 'block' : 'none';
        }
        if (recDispRxNo && linkedPrescriptionData) {
            recDispRxNo.textContent = linkedPrescriptionData.prescription_no || ('RX #' + linkedPrescriptionData.id);
        }
        if (recDispChk) {
            recDispChk.checked = Boolean(hasLinkedRx && recordDispensing);
        }
        const recDispInput = document.getElementById('posFormRecordDispensing');
        if (recDispInput) {
            recDispInput.value = (hasLinkedRx && recordDispensing) ? '1' : '0';
        }

        if (isActivelyAdmitted) {
            if (hospBillingOpt) {
                hospBillingOpt.hidden = false;
                hospBillingOpt.style.display = '';
            }
            if (payMethodSelect) {
                payMethodSelect.value = 'Hospital Billing';
                payMethodSelect.disabled = true;
            }
            if (cashRow) cashRow.style.display = 'none';
            if (payTitle) payTitle.textContent = (hasLinkedRx && recordDispensing) ? 'Dispense & Send to Inpatient Billing' : 'Send to Inpatient Billing';
            if (confirmBtn) confirmBtn.innerHTML = (hasLinkedRx && recordDispensing)
                ? '<i class="bi bi-capsule-pill me-1"></i> DISPENSE &amp; SEND TO BILLING'
                : '<i class="bi bi-hospital me-1"></i> SEND TO INPATIENT BILLING';
            document.getElementById('posFormPaymentMethod').value = 'Hospital Billing';
            document.getElementById('posFormAmountTendered').value = '0.00';
        } else {
            if (hospBillingOpt) {
                hospBillingOpt.hidden = true;
                hospBillingOpt.style.display = 'none';
            }
            if (payMethodSelect) {
                payMethodSelect.disabled = false;
                if (payMethodSelect.value === 'Hospital Billing') {
                    payMethodSelect.value = 'Cash';
                }
            }
            if (cashRow) cashRow.style.display = (!payMethodSelect || payMethodSelect.value === 'Cash') ? 'block' : 'none';
            if (payTitle) payTitle.textContent = (hasLinkedRx && recordDispensing) ? 'Dispense & Complete Payment' : 'Proceed to Payment';
            if (confirmBtn) confirmBtn.innerHTML = (hasLinkedRx && recordDispensing)
                ? '<i class="bi bi-capsule-pill me-1"></i> Confirm Dispense &amp; Payment'
                : '<i class="bi bi-check2-circle me-1"></i> Confirm &amp; Complete Payment';
            posUpdateTenderChange();
        }

        document.getElementById('paymentModal').classList.add('show');
    }

    function posOnModalRecordDispensingToggle() {
        const chk = document.getElementById('modalRecordDispensingCheckbox');
        recordDispensing = Boolean(chk && chk.checked);
        const recDispInput = document.getElementById('posFormRecordDispensing');
        if (recDispInput) recDispInput.value = recordDispensing ? '1' : '0';
        posSyncLinkedPrescriptionUI();
        posPersistCartState();
    }

    function posOnModalPrescriptionChange() {
        const rxSel = document.getElementById('modalPrescriptionSelect');
        if (!rxSel) return;
        const rxId = rxSel.value;
        document.getElementById('posFormPrescriptionId').value = rxId;
        document.getElementById('posFormSaleType').value = rxId ? 'prescription' : 'walk_in';
    }

    function posSetTenderExact() {
        const totalNum = parseFloat((document.getElementById('total').textContent || '0').replace(/[^0-9.]/g, '')) || 0;
        const tenderInput = document.getElementById('paymentTenderedInput');
        if (tenderInput) {
            tenderInput.value = totalNum.toFixed(2);
            posUpdateTenderChange();
        }
    }

    function posSetTenderAmount(amount) {
        const tenderInput = document.getElementById('paymentTenderedInput');
        if (tenderInput) {
            tenderInput.value = parseFloat(amount).toFixed(2);
            posUpdateTenderChange();
        }
    }

    function posOnModalCustomerNameChange() {
        const val = (document.getElementById('modalCustomerName').value || '').trim();
        document.getElementById('posFormCustomerName').value = val || 'Walk-In Customer';
    }

    function posOnModalPatientTypeChange() {
        const val = document.getElementById('modalPatientType').value;
        patientType = val;
        document.getElementById('posFormPatientType').value = val.charAt(0).toUpperCase() + val.slice(1);
        document.getElementById('patientTypeDisplay').textContent = val.toUpperCase();
        posUpdatePatientContextUI();
        posSyncLinkedPrescriptionUI();
        posPersistCartState();
    }

    function posOnPaymentMethodChange() {
        const method = document.getElementById('paymentMethodSelect').value;
        const cashRow = document.getElementById('cashTenderRow');
        if (cashRow) {
            cashRow.style.display = (method === 'Cash') ? 'block' : 'none';
        }
        document.getElementById('posFormPaymentMethod').value = method;
    }

    function posUpdateTenderChange() {
        const total = parseFloat((document.getElementById('total').textContent || '0').replace(/[^0-9.]/g, '')) || 0;
        const tenderInput = document.getElementById('paymentTenderedInput');
        const tendered = tenderInput && tenderInput.value ? (parseFloat(tenderInput.value) || 0) : total;
        const change = Math.max(0, tendered - total);
        const changeEl = document.getElementById('paymentChangeDue');
        if (changeEl) changeEl.textContent = money(change);
        document.getElementById('posFormAmountTendered').value = tendered.toFixed(2);
    }

    function posClosePaymentModal() {
        document.getElementById('paymentModal').classList.remove('show');
    }

    function posSubmitPayment() {
        if (cart.length === 0) {
            posShowToast('Your order is empty. Add products before checking out.', 'error');
            return;
        }

        if (!patientType) {
            patientType = 'outpatient';
            document.getElementById('posFormPatientType').value = 'Outpatient';
        }

        const isActivelyAdmitted = (patientType === 'inpatient');
        const method = isActivelyAdmitted ? 'Hospital Billing' : document.getElementById('paymentMethodSelect').value;
        const ref = (document.getElementById('paymentRefInput')?.value || '').trim();
        const custName = (document.getElementById('modalCustomerName').value || '').trim() || 'Walk-In Customer';

        document.getElementById('posFormPaymentMethod').value = method;
        document.getElementById('posFormPaymentRef').value = ref;
        document.getElementById('posFormCustomerName').value = custName;
        posSyncCustomDiscountFormFields();

        const confirmBtn = document.getElementById('confirmPayment');

        if (isActivelyAdmitted) {
            if (!document.getElementById('posFormPatientId').value) {
                posShowToast('Please select an actively admitted Inpatient record first.', 'error');
                posClosePaymentModal();
                posOpenPatientModalForInpatient();
                return;
            }
            if (confirmBtn) {
                confirmBtn.disabled = true;
                confirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Forwarding to Billing...';
            }
            document.getElementById('posFormAmountTendered').value = '0.00';
            document.getElementById('posCheckoutForm').submit();
            return;
        }

        const total = parseFloat((document.getElementById('total').textContent || '0').replace(/[^0-9.]/g, '')) || 0;
        const tenderInput = document.getElementById('paymentTenderedInput');
        let tendered = tenderInput && tenderInput.value ? (parseFloat(tenderInput.value) || 0) : total;

        if (tendered <= 0) {
            tendered = total;
            if (tenderInput) tenderInput.value = total.toFixed(2);
        }

        if (method === 'Cash' && tendered < total) {
            posShowToast(`Insufficient cash tendered (₱${tendered.toFixed(2)}) for order total of ₱${total.toFixed(2)}.`, 'error');
            return;
        }

        if (confirmBtn) {
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Recording Transaction...';
        }

        document.getElementById('posFormAmountTendered').value = tendered.toFixed(2);
        document.getElementById('posCheckoutForm').submit();
    }

    // ── RECENT RECEIPTS MODAL ──
    function posOpenRecentReceiptsModal() {
        const modal = document.getElementById('recentReceiptsModal');
        if (modal) modal.classList.add('show');
    }

    function posCloseRecentReceiptsModal() {
        const modal = document.getElementById('recentReceiptsModal');
        if (modal) modal.classList.remove('show');
    }

    // ── SEARCH, BARCODE & CATEGORY FILTERING WITH SKELETON & ECG FEEDBACK ──
    function posFilterCategory(cat) {
        stockAlertFilterActive = false;
        activeCategory = cat.toUpperCase();
        document.querySelectorAll('.pos-category-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.category === activeCategory);
        });

        const ecgEl = document.getElementById('catalogEcgIndicator');
        const skeletonEl = document.getElementById('catalogSkeletonGrid');
        const gridEl = document.getElementById('productGrid');

        if (ecgEl && skeletonEl && gridEl) {
            ecgEl.classList.remove('d-none');
            ecgEl.classList.add('d-inline-flex');
            skeletonEl.classList.remove('d-none');
            gridEl.classList.add('d-none');

            setTimeout(() => {
                skeletonEl.classList.add('d-none');
                gridEl.classList.remove('d-none');
                ecgEl.classList.add('d-none');
                ecgEl.classList.remove('d-inline-flex');
                posFilterCatalogClientSide();
            }, 140);
        } else {
            posFilterCatalogClientSide();
        }
    }

    function posFilterLowOrOutStock() {
        stockAlertFilterActive = !stockAlertFilterActive;
        if (stockAlertFilterActive) {
            posShowToast('Showing Low Stock and Out of Stock medicines.');
        } else {
            posShowToast('Showing all medicines in selected category.');
        }
        posFilterCatalogClientSide();
    }

    function posResetCatalogFilters() {
        stockAlertFilterActive = false;
        activeCategory = 'ALL ITEMS';
        const searchInput = document.getElementById('search');
        if (searchInput) searchInput.value = '';
        document.querySelectorAll('.pos-category-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.category === 'ALL ITEMS');
        });
        posFilterCatalogClientSide();
    }

    function posFilterCatalogClientSide() {
        const searchInput = document.getElementById('search');
        const term = (searchInput ? searchInput.value : '').toLowerCase().trim();
        const clearBtn = document.getElementById('clearSearchBtn');
        if (clearBtn) {
            clearBtn.style.display = term.length > 0 ? 'inline-block' : 'none';
        }

        const cards = document.querySelectorAll('.pos-product-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const cat = (card.dataset.category || '').toUpperCase();
            const catMatch = (activeCategory === 'ALL ITEMS' || activeCategory === 'ALL ITEM' || cat === activeCategory);

            const haystack = `${card.dataset.code} ${card.dataset.barcode} ${card.dataset.name} ${card.dataset.generic} ${card.dataset.brand} ${(card.dataset.category || '').toLowerCase()}`;
            const searchMatch = term === '' || haystack.includes(term);

            const statusKey = card.dataset.stockStatus || 'in_stock';
            const alertMatch = !stockAlertFilterActive || ['low', 'out', 'expired'].includes(statusKey);

            const isVisible = (catMatch && searchMatch && alertMatch);
            card.style.display = isVisible ? '' : 'none';
            if (isVisible) visibleCount++;
        });

        const countBadge = document.getElementById('visibleCatalogCount');
        if (countBadge) {
            countBadge.textContent = `${visibleCount} Medicine${visibleCount === 1 ? '' : 's'}`;
        }

        const emptyState = document.getElementById('catalogEmptyState');
        if (emptyState) {
            emptyState.classList.toggle('d-none', visibleCount > 0);
        }
    }

    function posTriggerBarcodeScan() {
        barcodeModeActive = !barcodeModeActive;
        const btn = document.getElementById('barcodeButton');
        const searchInput = document.getElementById('search');
        if (btn) btn.classList.toggle('active', barcodeModeActive);
        if (searchInput) {
            searchInput.focus();
            searchInput.select();
        }
        posShowToast(barcodeModeActive
            ? 'Barcode scanner mode active. Scan a product barcode or press Enter.'
            : 'Standard search mode active.');
    }

    function posOnSearchKeyDown(event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            const term = (document.getElementById('search').value || '').trim().toLowerCase();
            if (!term) return;

            let matched = POS_CATALOG.find(c => (c.barcode || '').toLowerCase() === term);
            if (!matched) {
                matched = POS_CATALOG.find(c => c.code.toLowerCase() === term);
            }
            if (!matched) {
                matched = POS_CATALOG.find(c => c.medication_name.toLowerCase() === term);
            }
            if (!matched) {
                const visibleCards = Array.from(document.querySelectorAll('.pos-product-card'))
                    .filter(c => c.style.display !== 'none' && !c.disabled);
                if (visibleCards.length === 1) {
                    const cardCode = visibleCards[0].dataset.code;
                    matched = getCatalogItemByCode(cardCode);
                }
            }

            if (matched) {
                const added = posAddProductToCart(matched.code, 1);
                if (added) {
                    const searchInput = document.getElementById('search');
                    searchInput.value = '';
                    posFilterCatalogClientSide();
                    posShowToast(`Added ${matched.medication_name} to order.`);
                }
            } else {
                posShowToast(`No medicine matching barcode or code "${term}" found.`, 'error');
            }
        }
    }

    // ── ADD PRODUCT MODAL LOGIC ──
    function posOpenAddProductModal() {
        const filterInput = document.getElementById('addProductFilter');
        const selectEl = document.getElementById('addProductSelect');
        const qtyInput = document.getElementById('addProductQty');
        const errorEl = document.getElementById('addProductError');

        if (filterInput) filterInput.value = '';
        if (qtyInput) qtyInput.value = '1';
        if (errorEl) errorEl.style.display = 'none';

        if (selectEl) {
            Array.from(selectEl.options).forEach(opt => {
                opt.style.display = '';
            });
            const firstAvailable = Array.from(selectEl.options).find(opt => opt.value && !opt.disabled);
            selectEl.value = firstAvailable ? firstAvailable.value : '';
        }

        posOnAddProductSelectChange();
        document.getElementById('addProductModal').classList.add('show');
        if (filterInput) filterInput.focus();
    }

    function posCloseAddProductModal() {
        document.getElementById('addProductModal').classList.remove('show');
    }

    function posFilterAddProductOptions() {
        const q = (document.getElementById('addProductFilter').value || '').toLowerCase().trim();
        const selectEl = document.getElementById('addProductSelect');
        if (!selectEl) return;

        let firstMatch = null;
        Array.from(selectEl.options).forEach(opt => {
            if (!opt.value) {
                opt.style.display = '';
                return;
            }
            const name = opt.dataset.name || '';
            const gen = opt.dataset.generic || '';
            const brand = opt.dataset.brand || '';
            const code = opt.dataset.code || '';
            const match = q === '' || `${name} ${gen} ${brand} ${code}`.includes(q);
            opt.style.display = match ? '' : 'none';
            if (match && !opt.disabled && !firstMatch) {
                firstMatch = opt;
            }
        });

        if (firstMatch && (selectEl.selectedOptions.length === 0 || selectEl.selectedOptions[0].style.display === 'none')) {
            selectEl.value = firstMatch.value;
            posOnAddProductSelectChange();
        }
    }

    function posOnAddProductSelectChange() {
        const selectEl = document.getElementById('addProductSelect');
        const code = selectEl ? selectEl.value : '';
        const infoEl = document.getElementById('addProductStockInfo');
        const qtyInput = document.getElementById('addProductQty');
        const maxHint = document.getElementById('addProductMaxHint');
        const errEl = document.getElementById('addProductError');
        if (errEl) errEl.style.display = 'none';

        if (!code) {
            if (infoEl) infoEl.textContent = 'Select a medication to view stock details.';
            if (maxHint) maxHint.textContent = '';
            if (qtyInput) qtyInput.max = '0';
            return;
        }

        const item = getCatalogItemByCode(code);
        if (!item) return;

        const currentlyInCart = getCartItemQuantity(code);
        const available = Math.max(0, parseInt(item.available_quantity, 10) - currentlyInCart);

        if (available <= 0) {
            if (infoEl) infoEl.innerHTML = `<span class="text-danger fw-bold"><i class="bi bi-x-circle me-1"></i> No available stock remaining</span> (${currentlyInCart} already in order, total stock: ${item.available_quantity}).`;
            if (qtyInput) qtyInput.max = '0';
            if (maxHint) maxHint.textContent = '(0 available)';
        } else {
            if (infoEl) infoEl.innerHTML = `<strong>${available} unit(s) available</strong> to add. Unit price: <strong class="text-teal-700">${money(item.unit_price)}</strong>. Category: <em>${item.category || 'General'}</em>.`;
            if (qtyInput) {
                qtyInput.max = String(available);
                if (parseInt(qtyInput.value, 10) > available) qtyInput.value = String(available);
                if (parseInt(qtyInput.value, 10) < 1) qtyInput.value = '1';
            }
            if (maxHint) maxHint.textContent = `(max ${available})`;
        }
    }

    function posStepAddProductModalQty(delta) {
        const qtyInput = document.getElementById('addProductQty');
        if (!qtyInput) return;
        const max = parseInt(qtyInput.max || '9999', 10);
        let val = (parseInt(qtyInput.value, 10) || 1) + delta;
        if (val < 1) val = 1;
        if (max > 0 && val > max) val = max;
        qtyInput.value = String(val);
        posOnAddProductQtyChange();
    }

    function posOnAddProductQtyChange() {
        const qtyInput = document.getElementById('addProductQty');
        if (!qtyInput) return;
        const max = parseInt(qtyInput.max || '0', 10);
        let val = parseInt(qtyInput.value, 10);
        const errEl = document.getElementById('addProductError');

        if (isNaN(val) || val < 1) {
            val = 1;
            qtyInput.value = '1';
        }

        if (max > 0 && val > max) {
            qtyInput.value = String(max);
            if (errEl) {
                errEl.textContent = `Quantity adjusted to maximum available remaining stock (${max}).`;
                errEl.style.display = 'block';
            }
        } else if (errEl) {
            errEl.style.display = 'none';
        }
    }

    function posSubmitAddProductFromModal() {
        const selectEl = document.getElementById('addProductSelect');
        const code = selectEl ? selectEl.value : '';
        const qtyInput = document.getElementById('addProductQty');
        const qty = parseInt(qtyInput ? qtyInput.value : '1', 10);
        const errEl = document.getElementById('addProductError');

        if (!code) {
            if (errEl) {
                errEl.textContent = 'Please choose a medication from the list.';
                errEl.style.display = 'block';
            }
            return;
        }

        const item = getCatalogItemByCode(code);
        if (!item) {
            if (errEl) {
                errEl.textContent = 'Selected medicine could not be found.';
                errEl.style.display = 'block';
            }
            return;
        }

        const currentlyInCart = getCartItemQuantity(code);
        const available = Math.max(0, parseInt(item.available_quantity, 10) - currentlyInCart);

        if (available <= 0) {
            if (errEl) {
                errEl.textContent = `"${item.medication_name}" has no remaining stock available (${currentlyInCart} already in order).`;
                errEl.style.display = 'block';
            }
            return;
        }

        if (isNaN(qty) || qty < 1 || qty > available) {
            if (errEl) {
                errEl.textContent = `Please enter a valid quantity between 1 and ${available}.`;
                errEl.style.display = 'block';
            }
            return;
        }

        const added = posAddProductToCart(code, qty);
        if (added) {
            posCloseAddProductModal();
            posShowToast(`Added ${qty}x ${item.medication_name} to order.`);
        }
    }

    // Modal click-outside & Escape key dismissal
    ['editItemModal', 'discountModal', 'patientTypeModal', 'paymentModal', 'recentReceiptsModal', 'addProductModal', 'clearCartModal'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('click', e => {
                if (e.target === el) el.classList.remove('show');
            });
        }
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'F2') {
            e.preventDefault();
            document.getElementById('search')?.focus();
        } else if (e.key === 'Escape') {
            document.querySelectorAll('.pos-modal-backdrop.show').forEach(m => m.classList.remove('show'));
        }
    });

    // Lock POS workspace strictly to screen so ONLY #catalogScrollViewport and cart items scroll
    function lockPosWorkspaceToScreen() {
        try {
            document.documentElement.classList.add('pos-screen-locked');
            document.body.classList.add('pos-screen-locked');
            document.documentElement.style.overflow = 'hidden';
            document.body.style.overflow = 'hidden';

            const titlebar = document.getElementById('page-titlebar');
            const mainEl = document.getElementById('main-content');
            if (mainEl) {
                mainEl.style.overflow = 'hidden';
                mainEl.style.height = '100vh';
                mainEl.style.maxHeight = '100vh';
                mainEl.style.minHeight = '0';
                mainEl.style.boxSizing = 'border-box';
                mainEl.style.paddingBottom = '8px';
                mainEl.style.paddingLeft = '12px';
                mainEl.style.paddingRight = '12px';
                mainEl.style.display = 'flex';
                mainEl.style.flexDirection = 'column';

                if (titlebar) {
                    const rect = titlebar.getBoundingClientRect();
                    const topBottom = Math.max(0, Math.round(rect.bottom));
                    if (topBottom > 0) {
                        mainEl.style.paddingTop = (topBottom + 8) + 'px';
                    }
                }
            }

            const footerEl = document.querySelector('.app-footer');
            if (footerEl) {
                footerEl.style.display = 'none';
            }
        } catch (e) {
            console.error('POS screen lock error:', e);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        posRestoreCartState();
        lockPosWorkspaceToScreen();
        window.addEventListener('resize', lockPosWorkspaceToScreen);
        renderCart();
        posFilterCatalogClientSide();
    });

    window.addEventListener('pageshow', () => {
        lockPosWorkspaceToScreen();
    });
</script>
@endsection
