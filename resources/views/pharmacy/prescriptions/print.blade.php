<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Prescription — {{ $prescription->prescription_no ?? $prescription->rx_no ?? $prescription->id }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px 16px 40px;
            background: #eef2f6;
            color: #111111;
            font-family: Georgia, 'Times New Roman', Times, serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .rx-print-toolbar {
            max-width: 720px;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        .rx-print-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 36px;
            padding: 0 16px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            text-decoration: none;
        }

        .rx-print-btn.is-primary {
            background: #1b4d89;
            border-color: #1b4d89;
            color: #ffffff;
        }

        .rx-print-btn.is-primary:hover {
            background: #153d6e;
        }

        /* ── Classic Medical Prescription Paper Sheet ── */
        .rx-paper-sheet {
            max-width: 720px;
            margin: 0 auto;
            background: #ffffff;
            color: #111111;
            padding: 36px 42px 32px;
            border: 1px solid #d1d5db;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.10);
            font-family: Georgia, 'Times New Roman', Times, serif;
            line-height: 1.45;
        }

        .rx-paper-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 14px;
        }

        .rx-paper-emblem {
            width: 82px;
            height: 82px;
            flex-shrink: 0;
        }

        .rx-paper-emblem svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .rx-paper-hospital {
            flex: 1;
            text-align: center;
        }

        .rx-paper-header-spacer {
            width: 82px;
            flex-shrink: 0;
        }

        .rx-paper-hospital-name {
            font-size: 1.45rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            color: #111111;
            margin-bottom: 3px;
        }

        .rx-paper-hospital-addr,
        .rx-paper-hospital-tel {
            font-size: 0.96rem;
            color: #222222;
            line-height: 1.38;
        }

        .rx-paper-main-title {
            text-align: center;
            font-size: 1.55rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            color: #111111;
            margin: 6px 0 8px;
        }

        .rx-paper-rule {
            border: 0;
            border-top: 1.5px solid #222222;
            margin: 8px 0 14px;
        }

        .rx-paper-meta-row {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px 16px;
            font-size: 1rem;
            margin-bottom: 14px;
        }

        .rx-paper-band {
            background: #e5e7eb;
            color: #111111;
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            padding: 5px 10px;
            margin-bottom: 10px;
        }

        .rx-paper-patient-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 1rem;
            margin-bottom: 12px;
        }

        .rx-paper-patient-table td {
            padding: 3px 4px;
            vertical-align: top;
        }

        .rx-paper-patient-table .rx-pt-label {
            width: 138px;
            padding-left: 10px;
            white-space: nowrap;
        }

        .rx-paper-patient-table .rx-pt-colon {
            width: 16px;
            text-align: center;
        }

        .rx-paper-patient-table .rx-pt-val {
            font-weight: 500;
        }

        .rx-paper-rx-heading {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 10px 0 12px;
        }

        .rx-paper-rx-symbol {
            font-size: 2.85rem;
            font-weight: 700;
            line-height: 0.95;
            color: #111111;
            font-family: Georgia, 'Times New Roman', Times, serif;
        }

        .rx-paper-rx-title {
            font-size: 1.12rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            color: #111111;
        }

        .rx-paper-med-list {
            margin-bottom: 14px;
        }

        .rx-paper-med-item {
            padding: 10px 4px 14px 16px;
            border-bottom: 1px solid #666666;
        }

        .rx-paper-med-name {
            font-size: 1.14rem;
            font-weight: 700;
            color: #111111;
            margin-bottom: 6px;
        }

        .rx-paper-med-sig {
            padding-left: 24px;
            font-size: 0.98rem;
            margin-bottom: 4px;
        }

        .rx-paper-sig-label {
            font-weight: 700;
            font-style: italic;
            margin-right: 6px;
        }

        .rx-paper-med-qty {
            padding-left: 62px;
            font-size: 0.96rem;
        }

        .rx-paper-diagnosis {
            font-size: 0.98rem;
            margin: 14px 0 18px;
        }

        .rx-paper-notes {
            margin-top: 6px;
            font-size: 0.9rem;
            color: #333333;
        }

        .rx-paper-sig-wrap {
            display: flex;
            justify-content: flex-end;
            margin-top: 22px;
            margin-bottom: 18px;
        }

        .rx-paper-sig-block {
            width: 255px;
            text-align: left;
        }

        .rx-paper-sig-space {
            height: 44px;
        }

        .rx-paper-sig-line {
            border-bottom: 1.5px solid #111111;
            margin-bottom: 6px;
        }

        .rx-paper-doc-name {
            font-size: 1.05rem;
            font-weight: 700;
            text-align: center;
            color: #111111;
        }

        .rx-paper-doc-role {
            font-size: 0.93rem;
            font-style: italic;
            text-align: center;
            color: #222222;
            margin-bottom: 5px;
        }

        .rx-paper-doc-creds {
            font-size: 0.88rem;
            line-height: 1.4;
            color: #111111;
            padding-left: 18px;
        }

        .rx-paper-rule-footer {
            margin: 16px 0 10px;
        }

        .rx-paper-footer {
            text-align: center;
            font-size: 0.9rem;
            font-style: italic;
            color: #222222;
            line-height: 1.45;
        }

        @page {
            size: auto;
            margin: 12mm;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .rx-print-toolbar {
                display: none !important;
            }

            .rx-paper-sheet {
                max-width: 100%;
                border: 0;
                box-shadow: none;
                padding: 8px 12px;
            }
        }
    </style>
</head>
<body>
    <div class="rx-print-toolbar">
        <button type="button" class="rx-print-btn" onclick="window.close()">Close</button>
        <button type="button" class="rx-print-btn is-primary" onclick="window.print()">Print Prescription</button>
    </div>

    @include('pharmacy.prescriptions._sheet', ['prescription' => $prescription])
</body>
</html>
