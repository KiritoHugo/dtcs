@extends('layouts.app')
@section('title', 'Laboratory Result Report — ' . ($labRequest?->request_no ?? ('Result #' . $labResult->id)))
@section('page-title', 'Laboratory Result Report')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.dashboard') }}">LIS</a></li>
    <li class="breadcrumb-item"><a href="{{ route('lab.results.index') }}">Lab Results</a></li>
    <li class="breadcrumb-item active">{{ $labRequest?->request_no ?? ('Result #' . $labResult->id) }}</li>
@endsection

@section('content')
@php
    $labTest  = $labResult->requestItem?->labTest;
    $patient  = $labRequest?->patient;
    $doctor   = $labRequest?->doctor;
    $user     = auth()->user();

    $hospitalName    = app(\App\Services\Settings\SettingsService::class)->get('hospital.name', 'Diagnostic, Treatment & Clinical Services');
    $hospitalTagline = app(\App\Services\Settings\SettingsService::class)->get('hospital.tagline', 'Hospital Information Management System (HIMS)');
    $hospitalAddress = app(\App\Services\Settings\SettingsService::class)->get('hospital.address');
    $hospitalPhone   = app(\App\Services\Settings\SettingsService::class)->get('hospital.phone');

    $reopenCorrectionModal = $canCorrect && session()->hasOldInput();

    $hasAnyFormatIssue = $reportRows->contains(fn ($row) => ! $row['presentation']['format_valid']);
    $abnormalRows      = $reportRows->filter(fn ($row) => $row['presentation']['format_valid'] && $row['presentation']['is_abnormal']);
    $formatIssueRows   = $reportRows->filter(fn ($row) => ! $row['presentation']['format_valid']);
    $remarksRows       = $reportRows->filter(fn ($row) => trim((string) ($row['result']->remarks ?? '')) !== '');

    // Patient demographic display — strictly from stored data, never fabricated
    $patientAge = $patient?->date_of_birth ? $patient->date_of_birth->age . ' yrs' : null;
    $patientSex = $patient?->gender ? ucfirst(strtolower(trim((string) $patient->gender))) : null;
    $ageSexParts = array_filter([$patientAge, $patientSex]);

    // Specimen display — strictly from stored data, never fabricated
    $hasSpecimenType = $specimen && $specimen->display_specimen_type !== 'Not specified';
    $reportTimestampLabel = $labResult->released_at ? 'Released Date' : 'Recorded Date';
    $reportTimestampValue = $labResult->released_at
        ? $labResult->released_at->format('M d, Y H:i')
        : ($labResult->created_at?->format('M d, Y H:i') ?? 'Not recorded');
@endphp

<style>
    .lis-report-wrap {
        max-width: 960px;
        margin: 0 auto;
    }
    .lis-report-sheet {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        color: #1e293b;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }
    .lis-report-header {
        padding: 1.35rem 1.75rem 1.15rem;
        border-bottom: 2px solid #0f172a;
        background: #ffffff;
    }
    .lis-report-org {
        font-size: 1.05rem;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.01em;
        line-height: 1.25;
    }
    .lis-report-dept {
        font-size: 0.78rem;
        font-weight: 600;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .lis-report-doc-title {
        font-size: 0.92rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }
    .lis-report-body {
        padding: 1.25rem 1.75rem 1.5rem;
    }
    .lis-section-heading {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #0f172a;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 0.35rem;
        margin-bottom: 0.75rem;
    }
    .lis-meta-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 5px;
        padding: 0.8rem 1rem;
    }
    .lis-meta-label {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin-bottom: 0.1rem;
    }
    .lis-meta-value {
        font-size: 0.84rem;
        font-weight: 600;
        color: #0f172a;
        word-break: break-word;
    }
    .lis-results-table {
        border: 1px solid #cbd5e1;
        margin-bottom: 0;
    }
    .lis-results-table thead th {
        background: #f1f5f9;
        color: #0f172a;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        border-bottom: 1px solid #cbd5e1;
        padding: 0.65rem 0.75rem;
        white-space: nowrap;
    }
    .lis-results-table tbody td {
        padding: 0.75rem;
        border-color: #e2e8f0;
        vertical-align: middle;
        font-size: 0.86rem;
    }
    .lis-results-table tbody tr.is-current-row {
        background: #fafcff;
    }
    .lis-results-table tbody tr.is-review-row {
        background: #fffbeb;
    }
    .lis-result-val {
        font-size: 0.98rem;
        font-weight: 700;
        color: #0f172a;
    }
    .lis-result-val.is-abnormal {
        color: #991b1b;
    }
    .lis-result-val.is-review {
        color: #92400e;
    }
    .lis-warning-box {
        background: #fffbeb;
        border: 1px solid #fcd34d;
        border-left: 3px solid #d97706;
        border-radius: 4px;
        color: #78350f;
        padding: 0.65rem 0.9rem;
        font-size: 0.82rem;
    }
    .lis-signoff-card {
        border: 1px solid #e2e8f0;
        border-radius: 5px;
        background: #f8fafc;
        padding: 0.75rem 0.9rem;
        height: 100%;
    }
    .lis-signoff-role {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 0.2rem;
    }
    .lis-signoff-name {
        font-size: 0.86rem;
        font-weight: 700;
        color: #0f172a;
    }
    .lis-signoff-time {
        font-size: 0.74rem;
        color: #64748b;
    }

    @media (max-width: 575.98px) {
        .lis-report-header,
        .lis-report-body {
            padding: 1rem;
        }
    }

    @media print {
        nav, aside, header, footer,
        .sidebar, .topbar, .navbar, .breadcrumb, .no-print,
        .toast-container, .modal, .modal-backdrop {
            display: none !important;
        }
        body, main, .main-content, .content-wrapper, .container, .container-fluid {
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            box-shadow: none !important;
        }
        .lis-report-wrap {
            max-width: 100% !important;
            margin: 0 !important;
        }
        .lis-report-sheet {
            border: none !important;
            box-shadow: none !important;
            border-radius: 0 !important;
        }
        .lis-results-table thead th,
        .lis-meta-box,
        .lis-signoff-card {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        @page {
            size: A4 portrait;
            margin: 1.4cm;
        }
    }
</style>

<div class="lis-report-wrap">
    {{-- Top Navigation & Authorized Actions Bar --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <a href="{{ route('lab.results.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back to Lab Results
        </a>

        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($labResult->status === 'Encoded' && $user?->hasRole('med-tech') && $user->hasPermission('lis.results.verify'))
                <form method="POST" action="{{ route('lab.results.validate', $labResult) }}" class="d-inline">
                    @csrf @method('PATCH')
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-shield-check me-1"></i>Validate
                    </button>
                </form>
            @endif
            @if($labResult->status === 'Validated' && $user?->hasRole('med-tech') && $user->hasPermission('lis.results.release'))
                <form method="POST" action="{{ route('lab.results.release', $labResult) }}" class="d-inline">
                    @csrf @method('PATCH')
                    <button type="submit" class="btn btn-sm btn-success">
                        <i class="bi bi-send me-1"></i>Release
                    </button>
                </form>
            @endif
            @if($labResult->status !== 'Released' && $user?->hasRole('med-tech') && $user->hasPermission('lis.results.enter'))
                <a href="{{ route('lab.results.edit', $labResult) }}" class="btn btn-sm btn-outline-warning">
                    <i class="bi bi-pencil me-1"></i>Edit Result
                </a>
            @endif
            @if($canCorrect)
                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#correctResultModal">
                    <i class="bi bi-pencil-square me-1"></i>Correct Released Result
                </button>
            @endif
            @include('partials._secure_export_actions', [
                'resourceType' => 'lab_result',
                'resourceId'   => $labResult->id,
                'label'        => 'Laboratory Result — ' . ($labRequest?->request_no ?? ('Result #' . $labResult->id)),
                'printLabel'   => 'Print Laboratory Report',
            ])
        </div>
    </div>

    @if($errors->any() && ! $reopenCorrectionModal)
        <div class="alert alert-danger py-2 small mb-3 no-print">
            @foreach($errors->all() as $err)
                <div><i class="bi bi-exclamation-circle me-1"></i>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    {{-- Official Hospital Laboratory Report Sheet --}}
    <div class="lis-report-sheet" id="laboratory-result-report">

        {{-- Section A: Report Header --}}
        <div class="lis-report-header">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div class="d-flex align-items-start gap-3">
                    <img src="{{ route('branding.logo') }}"
                         alt="Hospital Logo"
                         style="height: 44px; max-width: 110px; object-fit: contain;"
                         onerror="this.style.display='none'">
                    <div>
                        <div class="lis-report-org">{{ $hospitalName }}</div>
                        <div class="lis-report-dept">Department of Pathology &amp; Laboratory Medicine</div>
                        @if($hospitalAddress || $hospitalPhone)
                            <div class="text-muted" style="font-size: 0.74rem;">
                                {{ implode(' · ', array_filter([$hospitalAddress, $hospitalPhone])) }}
                            </div>
                        @else
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $hospitalTagline }}</div>
                        @endif
                    </div>
                </div>

                <div class="text-sm-end">
                    <div class="lis-report-doc-title">LABORATORY RESULT REPORT</div>
                    <div class="d-flex flex-wrap justify-content-sm-end align-items-center gap-1 mt-1">
                        <span class="badge bg-{{ $labResult->statusBadge }}" id="report-workflow-status">{{ $labResult->status }}</span>
                        @if($hasAnyFormatIssue)
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" id="report-review-badge">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>Review Required
                            </span>
                        @endif
                        @if($labResult->corrections->isNotEmpty())
                            <span class="badge bg-secondary-subtle text-secondary-emphasis border">Corrected</span>
                        @endif
                    </div>
                    <div class="small text-muted mt-2" style="font-size: 0.78rem; line-height: 1.45;">
                        <div>Request No: <strong class="font-monospace text-dark">{{ $labRequest?->request_no ?? '—' }}</strong></div>
                        <div>Result ID: <strong class="font-monospace text-dark">#{{ $labResult->id }}</strong></div>
                        <div>{{ $reportTimestampLabel }}: <strong class="text-dark">{{ $reportTimestampValue }}</strong></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="lis-report-body">
            {{-- Section B & C: Patient Information & Specimen Information --}}
            <div class="row g-3 mb-4">
                {{-- B. Patient Information --}}
                <div class="col-md-7">
                    <div class="lis-section-heading">
                        <i class="bi bi-person-vcard me-1"></i>Patient Information
                    </div>
                    <div class="lis-meta-box">
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <div class="lis-meta-label">Patient Name</div>
                                <div class="lis-meta-value">{{ $patient?->full_name ?: 'Not recorded' }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="lis-meta-label">Patient ID</div>
                                <div class="lis-meta-value font-monospace">{{ $patient?->patient_no ?: 'Not recorded' }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="lis-meta-label">Request Number</div>
                                <div class="lis-meta-value font-monospace">{{ $labRequest?->request_no ?: 'Not recorded' }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="lis-meta-label">Requesting Physician</div>
                                <div class="lis-meta-value">{{ $doctor ? 'Dr. ' . $doctor->name : 'Not recorded' }}</div>
                            </div>
                            @if($patient?->patient_type)
                                <div class="col-sm-6">
                                    <div class="lis-meta-label">Patient Type</div>
                                    <div class="lis-meta-value">{{ $patient->patient_type }}</div>
                                </div>
                            @endif
                            @if(! empty($ageSexParts))
                                <div class="col-sm-6">
                                    <div class="lis-meta-label">Age / Sex</div>
                                    <div class="lis-meta-value">{{ implode(' / ', $ageSexParts) }}</div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- C. Specimen Information (Specimen ID only — no barcodes/QR, no invented timestamps) --}}
                <div class="col-md-5">
                    <div class="lis-section-heading">
                        <i class="bi bi-droplet me-1"></i>Specimen Information
                    </div>
                    <div class="lis-meta-box">
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="lis-meta-label">Specimen ID</div>
                                <div class="lis-meta-value font-monospace">{{ $specimen?->specimen_no ?: 'Not recorded' }}</div>
                            </div>
                            <div class="col-6">
                                <div class="lis-meta-label">Specimen Status</div>
                                <div class="lis-meta-value">
                                    @if($specimen)
                                        <span class="badge {{ $specimen->status_badge_class }}">{{ $specimen->status }}</span>
                                    @else
                                        <span class="text-muted fw-normal">Not recorded</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="lis-meta-label">Specimen Type</div>
                                <div class="lis-meta-value">
                                    @if($hasSpecimenType)
                                        {{ $specimen->display_specimen_type }}
                                        @if($specimen->display_container_type !== 'Not specified')
                                            <span class="text-muted fw-normal small">({{ $specimen->display_container_type }})</span>
                                        @endif
                                    @else
                                        <span class="text-muted fw-normal">Not recorded</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="lis-meta-label">Collection Date / Time</div>
                                <div class="lis-meta-value small">
                                    @if($specimen?->collected_at)
                                        {{ $specimen->collected_at->format('M d, Y H:i') }}
                                    @else
                                        <span class="text-muted fw-normal">Not recorded</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="lis-meta-label">Received Date / Time</div>
                                <div class="lis-meta-value small">
                                    @if($specimen?->received_at)
                                        {{ $specimen->received_at->format('M d, Y H:i') }}
                                    @else
                                        <span class="text-muted fw-normal">Not recorded</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 2: Laboratory Results Table (Main Visual Focus) --}}
            <div class="mb-4">
                <div class="lis-section-heading d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-table me-1"></i>Laboratory Results</span>
                    <span class="text-muted fw-normal" style="font-size: 0.7rem; text-transform: none; letter-spacing: 0;">
                        {{ $reportRows->count() }} {{ Str::plural('test', $reportRows->count()) }} reported
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table lis-results-table align-middle" id="laboratory-results-table">
                        <thead>
                            <tr>
                                <th style="width: 34%;">Test Description</th>
                                <th style="width: 18%;">Result</th>
                                <th style="width: 14%;">Unit</th>
                                <th style="width: 20%;">Reference Range</th>
                                <th style="width: 14%;">Flag</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reportRows as $row)
                                @php
                                    $rowItem = $row['item'];
                                    $rowRes  = $row['result'];
                                    $rowTest = $rowItem?->labTest;
                                    $p       = $row['presentation'];
                                    $rowClass = ! $p['format_valid']
                                        ? 'is-review-row'
                                        : ($row['is_current'] && $reportRows->count() > 1 ? 'is-current-row' : '');
                                @endphp
                                <tr class="{{ $rowClass }}" data-result-id="{{ $rowRes->id }}">
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $rowTest?->name ?? 'Unknown Test' }}</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">
                                            @if($rowTest?->category?->name)
                                                <span>{{ $rowTest->category->name }}</span>
                                            @endif
                                            @if($rowTest?->code)
                                                <span class="font-monospace ms-1">({{ $rowTest->code }})</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td id="{{ $row['is_current'] ? 'result-display-value' : 'result-display-value-' . $rowRes->id }}">
                                        @if($p['value'] === null)
                                            <span class="text-muted">Not recorded</span>
                                        @else
                                            <span class="lis-result-val {{ ! $p['format_valid'] ? 'is-review' : ($p['is_abnormal'] ? 'is-abnormal' : '') }}">
                                                {{ $p['value'] }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="{{ $p['unit_display'] === 'Not applied' ? 'text-muted fst-italic' : 'text-dark' }}">
                                        {{ $p['unit_display'] }}
                                    </td>
                                    <td id="{{ $row['is_current'] ? 'result-reference-range' : 'result-reference-range-' . $rowRes->id }}" class="text-dark">
                                        {{ $p['reference_range'] ?? '—' }}
                                    </td>
                                    <td>
                                        @if($p['flag'])
                                            <span class="badge {{ $p['flag_badge_class'] }}">
                                                @if(! $p['format_valid'])
                                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                @elseif($p['is_abnormal'])
                                                    <i class="bi bi-exclamation-circle-fill me-1"></i>
                                                @endif
                                                {{ $p['flag'] }}
                                            </span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Section 3: Result Interpretation and Remarks --}}
            <div class="mb-4" id="result-interpretation-section">
                <div class="lis-section-heading">
                    <i class="bi bi-chat-left-text me-1"></i>Result Interpretation &amp; Remarks
                </div>

                {{-- Format validation warnings (clearly distinguished from clinical release status) --}}
                @if($formatIssueRows->isNotEmpty())
                    <div class="lis-warning-box mb-3" id="result-format-warning" role="alert">
                        <div class="fw-bold mb-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Result Validation Warning — Review Required
                        </div>
                        @foreach($formatIssueRows as $issueRow)
                            <div class="{{ ! $loop->last ? 'mb-1' : '' }}">
                                @if($reportRows->count() > 1)
                                    <strong>{{ $issueRow['item']?->labTest?->name }}:</strong>
                                @endif
                                {{ $issueRow['presentation']['format_issue'] }}
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Approved Critical Alerts (only when legitimately triggered by valid numeric thresholds) --}}
                @if($labResult->criticalAlerts->isNotEmpty())
                    <div class="alert alert-danger py-2 px-3 small mb-3">
                        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i>Critical Value Alert</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($labResult->criticalAlerts as $ca)
                                <a href="{{ route('lab.alerts.show', $ca) }}" class="badge bg-danger text-decoration-none">
                                    {{ $ca->alert_no }} ({{ $ca->alert_level }} · {{ $ca->notification_status }})
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Out-of-range numeric flags (strictly factual, no invented diagnoses) --}}
                @if($abnormalRows->isNotEmpty())
                    <div class="border border-danger-subtle bg-danger-subtle bg-opacity-25 rounded p-2 px-3 small text-danger-emphasis mb-3">
                        <div class="fw-semibold mb-1"><i class="bi bi-flag-fill me-1"></i>Flagged Results Outside Reference Range</div>
                        <ul class="mb-0 ps-3">
                            @foreach($abnormalRows as $abRow)
                                <li>
                                    <strong>{{ $abRow['item']?->labTest?->name }}</strong>:
                                    {{ $abRow['presentation']['display'] }}
                                    ({{ $abRow['presentation']['flag'] }}; Reference Range: {{ $abRow['presentation']['reference_range'] ?? 'Configured threshold' }})
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Recorded Laboratory Remarks --}}
                <div class="lis-meta-box">
                    <div class="lis-meta-label">Laboratory Remarks</div>
                    @if($remarksRows->isNotEmpty())
                        @foreach($remarksRows as $remRow)
                            <div class="small text-dark {{ ! $loop->last ? 'mb-1' : '' }}">
                                @if($reportRows->count() > 1)
                                    <strong>{{ $remRow['item']?->labTest?->name }}:</strong>
                                @endif
                                {{ $remRow['result']->remarks }}
                            </div>
                        @endforeach
                    @else
                        <div class="small text-muted">No laboratory remarks recorded.</div>
                    @endif
                </div>
            </div>

            {{-- Section 4: Validation and Release Information --}}
            <div id="result-signoff-section">
                <div class="lis-section-heading">
                    <i class="bi bi-patch-check me-1"></i>Validation &amp; Release Information
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="lis-signoff-card">
                            <div class="lis-signoff-role">Performed By</div>
                            <div class="lis-signoff-name">{{ $labResult->technologist?->name ?? 'Not recorded' }}</div>
                            <div class="lis-signoff-time">
                                @if($labResult->created_at)
                                    Recorded: {{ $labResult->created_at->format('M d, Y H:i') }}
                                @else
                                    Timestamp not recorded
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="lis-signoff-card">
                            <div class="lis-signoff-role">Validated By</div>
                            <div class="lis-signoff-name">{{ $labResult->validatedBy?->name ?? 'Pending validation' }}</div>
                            <div class="lis-signoff-time">
                                @if($labResult->validated_at)
                                    Validated: {{ $labResult->validated_at->format('M d, Y H:i') }}
                                @else
                                    Not yet validated
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="lis-signoff-card">
                            <div class="lis-signoff-role">Released By</div>
                            <div class="lis-signoff-name">{{ $labResult->releasedBy?->name ?? 'Pending release' }}</div>
                            <div class="lis-signoff-time">
                                @if($labResult->released_at)
                                    Released: {{ $labResult->released_at->format('M d, Y H:i') }}
                                @else
                                    Not yet released
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Auditable Correction History (when a released result has been amended) --}}
    @if($labResult->corrections->isNotEmpty())
        <div class="card mt-3 border" id="result-correction-history">
            <div class="card-header bg-light fw-semibold small text-uppercase" style="letter-spacing: 0.04em;">
                <i class="bi bi-clock-history me-1"></i>Correction History
            </div>
            <ul class="list-group list-group-flush small">
                @foreach($labResult->corrections as $corr)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between flex-wrap gap-1">
                            <strong>{{ $corr->corrected_at->format('M d, Y H:i') }}</strong>
                            <span class="text-muted">Corrected by {{ $corr->correctedBy?->name ?? 'Unknown' }}</span>
                        </div>
                        <div class="mt-1">
                            <span class="text-muted">Original:</span>
                            <span class="text-decoration-line-through">{{ $corr->original_value ?? '—' }}</span>
                            <i class="bi bi-arrow-right mx-1"></i>
                            <span class="text-muted">Corrected:</span>
                            <strong>{{ $corr->corrected_value ?? '—' }}</strong>
                        </div>
                        <div class="text-muted mt-1">Reason: {{ $corr->reason }}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">
                            Originally validated by {{ $corr->originalValidatedBy?->name ?? '—' }}{{ $corr->original_validated_at ? ' (' . $corr->original_validated_at->format('M d, Y H:i') . ')' : '' }},
                            released by {{ $corr->originalReleasedBy?->name ?? '—' }}{{ $corr->original_released_at ? ' (' . $corr->original_released_at->format('M d, Y H:i') . ')' : '' }}
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>

@if($canCorrect)
<div class="modal fade no-print" id="correctResultModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('lab.results.correct', $labResult) }}" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-danger"><i class="bi bi-pencil-square me-2"></i>Correct Released Result</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    The current released result (<strong>{{ $presentation['value'] ?? '—' }}</strong>) will be preserved in the correction history together with its original validation and release attribution.
                    The ordering physician will be notified of the correction.
                </p>
                <div class="mb-3">
                    <label for="correctResultValue" class="form-label small fw-semibold">Corrected Result <span class="text-danger">*</span></label>
                    @include('lab.results._value-input', ['test' => $labTest, 'value' => old('result_value'), 'inputId' => 'correctResultValue'])
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Remarks <span class="text-muted fw-normal">(optional — leave blank to keep current)</span></label>
                    <textarea name="remarks" class="form-control form-control-sm" rows="2" maxlength="1000">{{ old('remarks') }}</textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Reason for Correction <span class="text-danger">*</span></label>
                    <textarea name="correction_reason" class="form-control form-control-sm @error('correction_reason') is-invalid @enderror" rows="3" minlength="10" maxlength="1000" required placeholder="e.g. Transcription error: qualitative value entered on quantitative BUN test.">{{ old('correction_reason') }}</textarea>
                    @error('correction_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-danger">Save Correction</button>
            </div>
        </form>
    </div>
</div>
@if($reopenCorrectionModal)
    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const el = document.getElementById('correctResultModal');
        if (el && window.bootstrap) { new bootstrap.Modal(el).show(); }
    });
    </script>
    @endpush
@endif
@endif
@endsection
