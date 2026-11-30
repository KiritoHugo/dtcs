@extends('layouts.app')

@section('title', ($transaction->isInpatientCharge() ? 'Inpatient Charge Slip — ' : 'Official Receipt — ') . $transaction->transaction_no)

@push('styles')
<style>
    /* ══════════════════════════════════════════════════════════════════
       DTCS PHARMACY THERMAL RECEIPT & INPATIENT CHARGE SLIP STYLES
       Classic monochrome thermal-paper layout for screen & print
    ══════════════════════════════════════════════════════════════════ */
    .tr-page {
        max-width: 520px;
        margin: 0 auto;
        padding: 0.5rem 0 2rem;
    }

    .tr-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
        margin-bottom: 1rem;
    }

    .tr-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.48rem 0.9rem;
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        cursor: pointer;
        transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .tr-btn:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .tr-btn-primary {
        background: #0f766e;
        border-color: #0f766e;
        color: #ffffff;
    }

    .tr-btn-primary:hover {
        background: #0d625b;
        border-color: #0d625b;
        color: #ffffff;
    }

    .tr-btn-rx {
        background: #f0fdfa;
        border-color: #99f6e4;
        color: #0f766e;
    }

    .tr-btn-rx:hover {
        background: #ccfbf1;
        border-color: #5eead4;
        color: #115e59;
    }

    /* Thermal Paper Sheet */
    .tr-paper {
        max-width: 480px;
        margin: 0 auto;
        background: #ffffff;
        color: #111827;
        border: 1px solid #e2e8f0;
        border-radius: 3px;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08), 0 1px 3px rgba(15, 23, 42, 0.05);
        padding: 1.75rem 1.65rem 1.5rem;
        font-family: 'JetBrains Mono', 'IBM Plex Mono', 'Consolas', 'Courier New', monospace;
        font-size: 0.84rem;
        line-height: 1.45;
        -webkit-font-smoothing: antialiased;
    }

    /* Header: Emblem | Divider | Hospital Name & Address */
    .tr-header {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding-bottom: 0.9rem;
    }

    .tr-emblem-col {
        flex: 0 0 102px;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
    }

    .tr-emblem-svg {
        width: 72px;
        height: 72px;
        display: block;
    }

    .tr-emblem-caption {
        margin-top: 0.3rem;
        font-family: var(--font-heading, 'Inter', system-ui, sans-serif);
        font-size: 0.58rem;
        font-weight: 800;
        line-height: 1.18;
        letter-spacing: 0.02em;
        color: #111827;
        text-transform: uppercase;
    }

    .tr-emblem-tagline {
        font-family: var(--font-heading, 'Inter', system-ui, sans-serif);
        font-size: 0.56rem;
        font-weight: 600;
        font-style: italic;
        color: #1f2937;
        line-height: 1.15;
    }

    .tr-header-divider {
        width: 1.5px;
        align-self: stretch;
        background: #111827;
        min-height: 78px;
        flex-shrink: 0;
    }

    .tr-facility-col {
        flex: 1;
        min-width: 0;
        font-family: var(--font-heading, 'Inter', system-ui, sans-serif);
    }

    .tr-facility-name {
        font-size: 1.1rem;
        font-weight: 900;
        line-height: 1.15;
        letter-spacing: -0.01em;
        text-transform: uppercase;
        color: #111827;
        margin: 0 0 0.3rem;
    }

    .tr-facility-meta {
        font-size: 0.76rem;
        font-weight: 500;
        line-height: 1.38;
        color: #1f2937;
        margin: 0;
    }

    /* Horizontal Rules */
    .tr-rule-dashed {
        border: 0;
        border-top: 1.5px dashed #1f2937;
        margin: 0.7rem 0;
        opacity: 1;
    }

    .tr-rule-solid {
        border: 0;
        border-top: 1.5px solid #111827;
        margin: 0.55rem 0;
        opacity: 1;
    }

    /* Document Title */
    .tr-doc-title {
        text-align: center;
        font-size: 1.45rem;
        font-weight: 800;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: #111827;
        margin: 0.35rem 0 0.55rem;
        line-height: 1.2;
    }

    .tr-notice-box {
        border: 1.5px solid #111827;
        padding: 0.42rem 0.65rem;
        text-align: center;
        font-size: 0.75rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #111827;
        margin: 0 0 0.7rem;
        background: #f9fafb;
    }

    .tr-status-stamp {
        border: 1.5px dashed #111827;
        padding: 0.32rem 0.65rem;
        text-align: center;
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #111827;
        margin: 0 0 0.65rem;
    }

    /* Key-Value Metadata Rows (colon aligned) */
    .tr-kv-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0.15rem 0 0.25rem;
    }

    .tr-kv-table td {
        padding: 0.1rem 0;
        vertical-align: top;
        color: #111827;
    }

    .tr-kv-label {
        width: 148px;
        white-space: nowrap;
        font-weight: 500;
    }

    .tr-kv-colon {
        width: 18px;
        text-align: center;
        font-weight: 600;
    }

    .tr-kv-value {
        word-break: break-word;
    }

    /* Itemized Table */
    .tr-items-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
    }

    .tr-items-table thead th {
        padding: 0.38rem 0.2rem;
        font-size: 0.82rem;
        font-weight: 700;
        color: #111827;
        border-top: 1.5px dashed #1f2937;
        border-bottom: 1.5px dashed #1f2937;
        background: transparent;
        white-space: nowrap;
    }

    .tr-items-table tbody td {
        padding: 0.32rem 0.2rem;
        vertical-align: top;
        color: #111827;
        font-size: 0.82rem;
        border: none;
    }

    .tr-items-table tbody tr:first-child td {
        padding-top: 0.5rem;
    }

    .tr-items-table tbody tr:last-child td {
        padding-bottom: 0.5rem;
    }

    .tr-item-qty {
        width: 38px;
        text-align: center;
    }

    .tr-item-desc {
        text-align: left;
        padding-right: 0.45rem !important;
    }

    .tr-item-sub {
        display: block;
        font-size: 0.7rem;
        color: #4b5563;
        margin-top: 0.05rem;
    }

    .tr-item-num {
        text-align: right;
        white-space: nowrap;
        width: 84px;
    }

    /* Right-Aligned Totals Section */
    .tr-totals-wrap {
        display: flex;
        justify-content: flex-end;
        margin: 0.25rem 0 0.3rem;
    }

    .tr-totals-table {
        width: 66%;
        min-width: 245px;
        border-collapse: collapse;
    }

    .tr-totals-table td {
        padding: 0.12rem 0;
        color: #111827;
    }

    .tr-tot-label {
        text-align: left;
        white-space: nowrap;
    }

    .tr-tot-colon {
        width: 20px;
        text-align: center;
    }

    .tr-tot-val {
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    /* Grand Total Row */
    .tr-grand-wrap {
        display: flex;
        justify-content: flex-end;
        margin: 0.2rem 0 0.25rem;
    }

    .tr-grand-table {
        width: 78%;
        min-width: 270px;
        border-collapse: collapse;
    }

    .tr-grand-table td {
        padding: 0.12rem 0;
        font-size: 1.15rem;
        font-weight: 800;
        color: #111827;
        letter-spacing: 0.02em;
    }

    /* Audit Note inside receipt for Voided/Refunded */
    .tr-audit-note {
        margin-top: 0.55rem;
        padding: 0.45rem 0.6rem;
        border: 1px dashed #1f2937;
        font-size: 0.74rem;
        line-height: 1.4;
        color: #111827;
    }

    /* Footer & Barcode */
    .tr-footer {
        text-align: center;
        padding-top: 0.35rem;
    }

    .tr-footer-msg {
        font-size: 0.88rem;
        font-weight: 800;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: #111827;
        line-height: 1.38;
        margin: 0;
    }

    .tr-footer-sub {
        font-size: 0.69rem;
        font-weight: 600;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: #374151;
        margin: 0.28rem 0 0;
    }

    .tr-barcode-wrap {
        margin-top: 0.7rem;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .tr-barcode-svg {
        max-width: 280px;
        width: 78%;
        height: 46px;
        display: block;
    }

    .tr-barcode-text {
        margin-top: 0.32rem;
        font-size: 0.85rem;
        font-weight: 600;
        letter-spacing: 0.08em;
        color: #111827;
    }

    /* Void / Refund Control Card (Screen Only) */
    .tr-void-card {
        max-width: 480px;
        margin: 1.15rem auto 0;
        background: #ffffff;
        border: 1px solid #fecaca;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }

    .tr-void-card-header {
        background: #fef2f2;
        color: #b91c1c;
        padding: 0.6rem 0.9rem;
        font-size: 0.78rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 0.4rem;
        border-bottom: 1px solid #fecaca;
    }

    .tr-void-card-body {
        padding: 0.9rem;
    }

    @media (max-width: 480px) {
        .tr-paper {
            padding: 1.25rem 1rem;
            font-size: 0.78rem;
        }
        .tr-emblem-col {
            flex: 0 0 84px;
        }
        .tr-emblem-svg {
            width: 58px;
            height: 58px;
        }
        .tr-facility-name {
            font-size: 0.95rem;
        }
        .tr-kv-label {
            width: 126px;
        }
        .tr-totals-table {
            width: 82%;
            min-width: 0;
        }
        .tr-grand-table {
            width: 92%;
            min-width: 0;
        }
    }

    @media print {
        #sidebar,
        #topbar,
        #page-titlebar,
        #toast-container,
        #sidebar-overlay,
        .d-print-none,
        .print-hide,
        nav,
        footer,
        .modal,
        .alert {
            display: none !important;
        }

        body {
            background: #ffffff !important;
            color: #000000 !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        #main-content {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }

        .tr-page {
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .tr-paper {
            max-width: 460px !important;
            width: 100% !important;
            margin: 0 auto !important;
            padding: 0.8rem 1rem !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            color: #000000 !important;
        }

        .tr-notice-box {
            background: #ffffff !important;
        }

        @page {
            size: auto;
            margin: 0.4cm;
        }
    }
</style>
@endpush

@section('content')
@php
    $isInpatientCharge = $transaction->isInpatientCharge();
    $forwardingStatus  = $transaction->resolved_billing_forwarding_status;
    $paymentStatus     = $transaction->resolved_payment_status;
    $patientName       = $transaction->customer_name ?? $transaction->patient?->full_name ?? 'Walk-In Customer';

    // Code 39 Barcode Generator for crisp, scannable thermal barcode
    $code39Map = [
        '0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn',
        '4' => 'nnnwwnnnw', '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw',
        '8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn', 'A' => 'wnnnnwnnw', 'B' => 'nnwnnwnnw',
        'C' => 'wnwnnwnnn', 'D' => 'nnnnwwnnw', 'E' => 'wnnnwwnnn', 'F' => 'nnwnwwnnn',
        'G' => 'nnnnnwwnw', 'H' => 'wnnnnwwnn', 'I' => 'nnwnnwwnn', 'J' => 'nnnnwwwnn',
        'K' => 'wnnnnnnww', 'L' => 'nnwnnnnww', 'M' => 'wnwnnnnwn', 'N' => 'nnnnwnnww',
        'O' => 'wnnnwnnwn', 'P' => 'nnwnwnnwn', 'Q' => 'nnnnnnwww', 'R' => 'wnnnnnwwn',
        'S' => 'nnwnnnwwn', 'T' => 'nnnnwnwwn', 'U' => 'wwnnnnnnw', 'V' => 'nwwnnnnnw',
        'W' => 'wwwnnnnnn', 'X' => 'nwnnwnnnw', 'Y' => 'wwnnwnnnn', 'Z' => 'nwwnwnnnn',
        '-' => 'nwnnnnwnw', '.' => 'wwnnnnwnn', ' ' => 'nwwnnnwnn', '$' => 'nwnwnwnnn',
        '/' => 'nwnwnnnwn', '+' => 'nwnnnwnwn', '%' => 'nnnwnwnwn', '*' => 'nwnnwnwnn',
    ];
    $barcodeRaw = strtoupper(preg_replace('/[^A-Z0-9\-\.\s\$\/\+%]/', '', (string) $transaction->transaction_no));
    $barcodeEncoded = '*' . ($barcodeRaw !== '' ? $barcodeRaw : 'DTCS') . '*';
    $barcodeBars = [];
    $cursorX = 0;
    $narrowW = 2;
    $wideW   = 5;
    $gapW    = 2;
    foreach (str_split($barcodeEncoded) as $ch) {
        $pattern = $code39Map[$ch] ?? $code39Map['-'];
        for ($i = 0; $i < 9; $i++) {
            $w = $pattern[$i] === 'w' ? $wideW : $narrowW;
            if ($i % 2 === 0) {
                $barcodeBars[] = ['x' => $cursorX, 'w' => $w];
            }
            $cursorX += $w;
        }
        $cursorX += $gapW;
    }
    $barcodeTotalWidth = max($cursorX - $gapW, 100);
@endphp

<div class="tr-page">

    {{-- Top Action Toolbar (Hidden during print) --}}
    <div class="tr-toolbar d-print-none">
        <a href="{{ route('pharmacy.pos.index') }}" class="tr-btn">
            <i class="bi bi-arrow-left"></i>
            <span>Back to POS / New Sale</span>
        </a>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if($transaction->prescription)
                <a href="{{ route('pharmacy.prescriptions.show', $transaction->prescription) }}" class="tr-btn tr-btn-rx">
                    <i class="bi bi-file-earmark-medical"></i>
                    <span>Linked Rx #{{ $transaction->prescription->prescription_no }}</span>
                </a>
            @endif

            <button type="button" onclick="window.print()" class="tr-btn tr-btn-primary">
                <i class="bi bi-printer-fill"></i>
                <span>Print Official Receipt</span>
            </button>
        </div>
    </div>

    {{-- Flash message on successful checkout (Hidden during print) --}}
    @if(session('success'))
        <div class="alert alert-success d-flex align-items-center gap-2 mb-3 shadow-xs d-print-none" role="alert" style="max-width: 480px; margin-left: auto; margin-right: auto;">
            <i class="bi bi-check-circle-fill text-success fs-5"></i>
            <div class="small">
                <strong>{{ $isInpatientCharge ? 'Inpatient Charge Recorded!' : 'Payment Successful!' }}</strong> {{ session('success') }}
            </div>
        </div>
    @endif

    {{-- Thermal Paper Receipt Document --}}
    <div class="tr-paper">

        {{-- Top Header: Circular Emblem | Vertical Rule | Hospital Pharmacy Details --}}
        <div class="tr-header">
            <div class="tr-emblem-col">
                <svg class="tr-emblem-svg" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <circle cx="50" cy="50" r="46" fill="none" stroke="#111827" stroke-width="3.2"/>
                    <circle cx="50" cy="50" r="40" fill="none" stroke="#111827" stroke-width="1"/>
                    <path d="M50 18 L57 18 L57 29 L68 29 L68 36 L57 36 L57 47 L43 47 L43 36 L32 36 L32 29 L43 29 L43 18 Z" fill="#111827"/>
                    <text x="50" y="75" text-anchor="middle" font-family="Inter, Arial, sans-serif" font-weight="900" font-size="22" letter-spacing="-0.5" fill="#111827">DTCS</text>
                </svg>
                <div class="tr-emblem-caption">DTCS HOSPITAL</div>
                <div class="tr-emblem-tagline">Care. Precision. Trust.</div>
            </div>

            <div class="tr-header-divider" aria-hidden="true"></div>

            <div class="tr-facility-col">
                <h1 class="tr-facility-name">DTCS GENERAL HOSPITAL<br>HOSPITAL PHARMACY</h1>
                <p class="tr-facility-meta">123 Health Avenue, Medical City, Metro Manila</p>
                <p class="tr-facility-meta">Tel. No.: (02) 8123-4567</p>
            </div>
        </div>

        <hr class="tr-rule-dashed">

        {{-- Document Title --}}
        <div class="tr-doc-title">
            {{ $isInpatientCharge ? 'INPATIENT CHARGE SLIP' : 'SALES RECEIPT' }}
        </div>

        @if($isInpatientCharge)
            <div class="tr-notice-box">
                NOT A PAYMENT RECEIPT – FOR INPATIENT BILLING
            </div>
        @endif

        @if($transaction->status === 'Voided')
            <div class="tr-status-stamp">*** TRANSACTION VOIDED ***</div>
        @elseif($transaction->status === 'Refunded')
            <div class="tr-status-stamp">*** TRANSACTION REFUNDED ***</div>
        @endif

        {{-- Transaction & Patient Metadata --}}
        <table class="tr-kv-table">
            <tbody>
                <tr>
                    <td class="tr-kv-label">Transaction No.</td>
                    <td class="tr-kv-colon">:</td>
                    <td class="tr-kv-value fw-bold">{{ $transaction->transaction_no }}</td>
                </tr>
                <tr>
                    <td class="tr-kv-label">Date &amp; Time</td>
                    <td class="tr-kv-colon">:</td>
                    <td class="tr-kv-value">{{ $transaction->transacted_at?->format('M d, Y h:i A') }}</td>
                </tr>
                <tr>
                    <td class="tr-kv-label">Patient Name</td>
                    <td class="tr-kv-colon">:</td>
                    <td class="tr-kv-value">{{ $patientName }}</td>
                </tr>
                @if($transaction->patient)
                    <tr>
                        <td class="tr-kv-label">Patient ID</td>
                        <td class="tr-kv-colon">:</td>
                        <td class="tr-kv-value">{{ $transaction->patient->patient_no }}</td>
                    </tr>
                @endif
                @if($isInpatientCharge)
                    <tr>
                        <td class="tr-kv-label">Admission No.</td>
                        <td class="tr-kv-colon">:</td>
                        <td class="tr-kv-value">{{ $transaction->resolved_admission_no }}</td>
                    </tr>
                @endif
                @if($transaction->prescription)
                    <tr>
                        <td class="tr-kv-label">Prescription No.</td>
                        <td class="tr-kv-colon">:</td>
                        <td class="tr-kv-value">{{ $transaction->prescription->prescription_no }}</td>
                    </tr>
                @endif
                <tr>
                    <td class="tr-kv-label">Pharmacist</td>
                    <td class="tr-kv-colon">:</td>
                    <td class="tr-kv-value">{{ $transaction->pharmacist?->name ?? 'Licensed Pharmacist' }}</td>
                </tr>
            </tbody>
        </table>

        {{-- Itemized Medications Table --}}
        <table class="tr-items-table">
            <thead>
                <tr>
                    <th class="tr-item-qty">Qty</th>
                    <th class="tr-item-desc">Item Description</th>
                    <th class="tr-item-num">Unit Price</th>
                    <th class="tr-item-num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transaction->items as $item)
                    <tr>
                        <td class="tr-item-qty">{{ $item->quantity }}</td>
                        <td class="tr-item-desc">
                            <div>{{ $item->medication_name }}</div>
                            @if($item->lot_number)
                                <span class="tr-item-sub">Lot: {{ $item->lot_number }}</span>
                            @endif
                        </td>
                        <td class="tr-item-num">₱{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="tr-item-num">₱{{ number_format((float) $item->line_subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <hr class="tr-rule-dashed" style="margin-top: 0;">

        {{-- Right-Aligned Financial Totals --}}
        <div class="tr-totals-wrap">
            <table class="tr-totals-table">
                <tbody>
                    <tr>
                        <td class="tr-tot-label">Sub Total</td>
                        <td class="tr-tot-colon">:</td>
                        <td class="tr-tot-val">₱{{ number_format((float) $transaction->subtotal, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="tr-tot-label">Discount</td>
                        <td class="tr-tot-colon">:</td>
                        <td class="tr-tot-val">
                            @if((float) $transaction->discount_amount > 0)
                                -₱{{ number_format((float) $transaction->discount_amount, 2) }}
                            @else
                                ₱0.00
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="tr-tot-label">VAT ({{ number_format((float) $transaction->vat_rate * 100, 0) }}%)</td>
                        <td class="tr-tot-colon">:</td>
                        <td class="tr-tot-val">₱{{ number_format((float) $transaction->vat_amount, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <hr class="tr-rule-solid">

        {{-- Grand Total / Total Charge --}}
        <div class="tr-grand-wrap">
            <table class="tr-grand-table">
                <tbody>
                    <tr>
                        <td class="tr-tot-label">{{ $isInpatientCharge ? 'TOTAL CHARGE' : 'TOTAL AMOUNT' }}</td>
                        <td class="tr-tot-colon">:</td>
                        <td class="tr-tot-val">₱{{ number_format((float) $transaction->grand_total, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <hr class="tr-rule-dashed">

        {{-- Payment / Inpatient Billing Breakdown --}}
        <table class="tr-kv-table">
            <tbody>
                @if($isInpatientCharge)
                    <tr>
                        <td class="tr-kv-label">Payment Method</td>
                        <td class="tr-kv-colon">:</td>
                        <td class="tr-kv-value">Hospital Inpatient Billing</td>
                    </tr>
                    <tr>
                        <td class="tr-kv-label">Billing Status</td>
                        <td class="tr-kv-colon">:</td>
                        <td class="tr-kv-value">{{ $forwardingStatus }}</td>
                    </tr>
                    <tr>
                        <td class="tr-kv-label">Payment Status</td>
                        <td class="tr-kv-colon">:</td>
                        <td class="tr-kv-value">{{ $paymentStatus }} (Billed to Account)</td>
                    </tr>
                    @if($transaction->billingForwarding?->external_billing_reference)
                        <tr>
                            <td class="tr-kv-label">Billing Ref.</td>
                            <td class="tr-kv-colon">:</td>
                            <td class="tr-kv-value">{{ $transaction->billingForwarding->external_billing_reference }}</td>
                        </tr>
                    @endif
                @else
                    <tr>
                        <td class="tr-kv-label">Payment Method</td>
                        <td class="tr-kv-colon">:</td>
                        <td class="tr-kv-value">{{ $transaction->payment_method }}</td>
                    </tr>
                    <tr>
                        <td class="tr-kv-label">Amount Tendered</td>
                        <td class="tr-kv-colon">:</td>
                        <td class="tr-kv-value">₱{{ number_format((float) $transaction->amount_tendered, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="tr-kv-label">Change</td>
                        <td class="tr-kv-colon">:</td>
                        <td class="tr-kv-value">₱{{ number_format((float) $transaction->change_amount, 2) }}</td>
                    </tr>
                    @if($transaction->payment_reference)
                        <tr>
                            <td class="tr-kv-label">Payment Ref.</td>
                            <td class="tr-kv-colon">:</td>
                            <td class="tr-kv-value">{{ $transaction->payment_reference }}</td>
                        </tr>
                    @endif
                @endif

                @if($transaction->discount_type !== 'none')
                    <tr>
                        <td class="tr-kv-label">Discount Type</td>
                        <td class="tr-kv-colon">:</td>
                        <td class="tr-kv-value">{{ $transaction->discount_type_label }} ({{ number_format((float) $transaction->discount_rate * 100, 0) }}%)</td>
                    </tr>
                    @if($transaction->discount_reference)
                        <tr>
                            <td class="tr-kv-label">Gov't ID / Ref.</td>
                            <td class="tr-kv-colon">:</td>
                            <td class="tr-kv-value">{{ $transaction->discount_reference }}</td>
                        </tr>
                    @endif
                @endif
            </tbody>
        </table>

        @if($transaction->status === 'Voided')
            <div class="tr-audit-note">
                <div><strong>VOIDED BY:</strong> {{ $transaction->voidedByUser?->name ?? 'Pharmacist' }} ({{ $transaction->voided_at?->format('M d, Y h:i A') }})</div>
                <div><strong>REASON:</strong> {{ $transaction->void_reason }}</div>
            </div>
        @elseif($transaction->status === 'Refunded')
            <div class="tr-audit-note">
                <div><strong>REFUNDED (FULL):</strong> ₱{{ number_format((float) $transaction->total_refunded_amount, 2) }}</div>
                <div><strong>PROCESSED BY:</strong> {{ $transaction->refundedByUser?->name ?? $transaction->voidedByUser?->name ?? 'Pharmacist' }} ({{ ($transaction->refunded_at ?? $transaction->voided_at)?->format('M d, Y h:i A') }})</div>
                <div><strong>REASON:</strong> {{ $transaction->refund_reason ?? $transaction->void_reason }}</div>
            </div>
        @endif

        <hr class="tr-rule-dashed">

        {{-- Footer Message & Barcode --}}
        <div class="tr-footer">
            @if($isInpatientCharge)
                <p class="tr-footer-msg">
                    FOR INPATIENT BILLING ACCOUNT<br>
                    WISHING YOU A SPEEDY RECOVERY!
                </p>
                <p class="tr-footer-sub">INPATIENT CHARGE SLIP &bull; NOT A PAYMENT RECEIPT</p>
            @else
                <p class="tr-footer-msg">
                    THANK YOU FOR YOUR PURCHASE!<br>
                    KEEP SAFE AND HEALTHY!
                </p>
                <p class="tr-footer-sub">OFFICIAL RECEIPT &bull; {{ $paymentStatus === 'Paid' ? 'PAID' : strtoupper($paymentStatus) }}</p>
            @endif

            <div class="tr-barcode-wrap">
                <svg class="tr-barcode-svg" viewBox="0 0 {{ $barcodeTotalWidth }} 48" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Barcode {{ $transaction->transaction_no }}">
                    @foreach($barcodeBars as $bar)
                        <rect x="{{ $bar['x'] }}" y="0" width="{{ $bar['w'] }}" height="48" fill="#111827"/>
                    @endforeach
                </svg>
                <div class="tr-barcode-text">{{ $transaction->transaction_no }}</div>
            </div>
        </div>

    </div>

    {{-- Void / Refund Control (Hidden on Print) --}}
    @if($transaction->status === 'Completed' && auth()->user()?->hasRole('pharmacist') && auth()->user()?->hasPermission('pms.pos.refund_void'))
        <div class="tr-void-card d-print-none">
            <div class="tr-void-card-header">
                <i class="bi bi-shield-exclamation"></i>
                <span>Authorized Void / Refund Action</span>
            </div>
            <div class="tr-void-card-body">
                <p class="small text-muted mb-2">Completed POS transactions are never erased. Voiding or refunding maintains complete audit integrity and deducts from net sales.</p>
                <form method="POST" action="{{ route('pharmacy.pos.void-refund', $transaction) }}" class="row g-2 align-items-end">
                    @csrf
                    @method('PATCH')
                    <div class="col-sm-4">
                        <label class="form-label small fw-bold mb-1">Action</label>
                        <select name="action" class="form-select form-select-sm">
                            <option value="Voided">Void Transaction</option>
                            <option value="Refunded">Refund Transaction</option>
                        </select>
                    </div>
                    <div class="col-sm-8">
                        <label class="form-label small fw-bold mb-1">Mandatory Audit Reason</label>
                        <input type="text" name="void_reason" required minlength="3" placeholder="Reason for void or refund..." class="form-control form-control-sm">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-sm btn-danger w-100 fw-bold">Confirm Action</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>

<script>
    try {
        localStorage.removeItem('dtcs_pos_cart_state_v1');
    } catch (e) {
        console.warn('Unable to clear POS cart state after receipt generation:', e);
    }
</script>
@endsection
