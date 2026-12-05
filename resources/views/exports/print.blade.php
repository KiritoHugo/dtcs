<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $doc['title'] }} — {{ $doc['hospital_name'] }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            font-size: 13px;
            color: #0f172a;
            background: #f1f5f9;
            margin: 0;
            padding: 0;
        }
        .dtcs-print-toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #0f172a;
            color: #ffffff;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .dtcs-print-sheet {
            max-width: 860px;
            margin: 24px auto;
            background: #ffffff;
            padding: 36px 42px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
        }
        .dtcs-doc-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 14px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
        }
        .dtcs-doc-org {
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: -0.01em;
        }
        .dtcs-doc-dept {
            font-size: 12px;
            font-weight: 600;
            color: #0f766e;
            margin-top: 2px;
        }
        .dtcs-doc-title {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 6px;
        }
        .dtcs-meta-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px 20px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 20px;
        }
        .dtcs-meta-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
        }
        .dtcs-meta-val {
            font-size: 12.5px;
            font-weight: 600;
            color: #0f172a;
        }
        .dtcs-sec-head {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #0f766e;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            margin: 18px 0 10px;
        }
        .dtcs-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        .dtcs-table th {
            background: #f1f5f9;
            color: #1e293b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 7px 9px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }
        .dtcs-table td {
            padding: 7px 9px;
            border: 1px solid #e2e8f0;
            font-size: 12px;
            vertical-align: top;
        }
        .dtcs-footer {
            margin-top: 32px;
            padding-top: 12px;
            border-top: 1px solid #cbd5e1;
            display: flex;
            justify-content: space-between;
            font-size: 10.5px;
            color: #475569;
        }
        @media print {
            body {
                background: #ffffff !important;
                color: #000000 !important;
                font-size: 10.5pt !important;
            }
            .dtcs-print-toolbar, .no-print {
                display: none !important;
            }
            .dtcs-print-sheet {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
            }
            .dtcs-table th {
                background: #f1f5f9 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            @page {
                size: A4 portrait;
                margin: 1.4cm;
            }
        }
    </style>
</head>
<body>
    <div class="dtcs-print-toolbar no-print">
        <div class="small">
            <i class="bi bi-shield-check me-1 text-info"></i>
            <strong>Verified Secure Print View</strong> — {{ $doc['title'] }} ({{ $doc['reference'] }})
        </div>
        <div class="d-flex gap-2">
            <button type="button" onclick="window.print()" class="btn btn-sm btn-light fw-semibold">
                <i class="bi bi-printer me-1"></i>Print Now
            </button>
            <button type="button" onclick="window.close()" class="btn btn-sm btn-outline-light">
                Close
            </button>
        </div>
    </div>

    <div class="dtcs-print-sheet">
        <div class="dtcs-doc-header">
            <div>
                <div class="dtcs-doc-org">{{ $doc['hospital_name'] }}</div>
                <div class="dtcs-doc-dept">{{ $doc['department'] }}</div>
                <div class="dtcs-doc-title">{{ $doc['title'] }}</div>
            </div>
            <div class="text-end small">
                <div><strong>Ref:</strong> <span class="font-monospace">{{ $doc['reference'] }}</span></div>
                <div class="text-muted">Generated: {{ $doc['generated_at'] }}</div>
                <div class="text-muted">Module: {{ $doc['module'] }}</div>
            </div>
        </div>

        @if(!empty($doc['metadata']))
            <div class="dtcs-meta-grid">
                @foreach($doc['metadata'] as $label => $value)
                    <div>
                        <div class="dtcs-meta-label">{{ $label }}</div>
                        <div class="dtcs-meta-val">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
        @endif

        @foreach($doc['sections'] as $section)
            <div class="dtcs-sec-head">{{ $section['heading'] }}</div>
            @if(!empty($section['kv']))
                <table class="dtcs-table mb-2">
                    <tbody>
                        @foreach($section['kv'] as $k => $v)
                            <tr>
                                <th style="width: 28%;">{{ $k }}</th>
                                <td>{{ $v }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
            @if(!empty($section['lines']))
                @foreach($section['lines'] as $line)
                    <p class="mb-2">{{ $line }}</p>
                @endforeach
            @endif
        @endforeach

        @if(!empty($doc['table']['headers']))
            @if(!empty($doc['table']['heading']))
                <div class="dtcs-sec-head">{{ $doc['table']['heading'] }}</div>
            @endif
            <table class="dtcs-table">
                <thead>
                    <tr>
                        @foreach($doc['table']['headers'] as $h)
                            <th>{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($doc['table']['rows'] as $row)
                        <tr>
                            @foreach($doc['table']['headers'] as $idx => $_)
                                <td>{{ $row[$idx] ?? '—' }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($doc['table']['headers']) }}" class="text-center text-muted py-3">
                                No records available for the selected parameters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        <div class="dtcs-footer">
            <div>
                <div><strong>Authorized By:</strong> {{ $doc['exported_by'] }}</div>
                <div><strong>Timestamp:</strong> {{ $doc['generated_at'] }}</div>
            </div>
            <div class="text-end">
                <div><strong>CONFIDENTIAL DTCS DOCUMENT</strong></div>
                <div>Verified via Per-User Print Password</div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
</body>
</html>
