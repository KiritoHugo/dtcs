@extends('layouts.app')
@section('title', 'Prescription ' . $prescription->prescription_no)
@section('page-title', 'Prescription Details')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.prescriptions.index') }}" class="text-decoration-none">Prescription Management</a></li>
    <li class="breadcrumb-item active">{{ $prescription->prescription_no }}</li>
@endsection

@push('styles')
<style>
    .dtcs-rx-page {
        --rx-primary: #1b4d89;
        --rx-primary-hover: #143b6b;
        --rx-surface: #ffffff;
        --rx-surface-soft: #f8fafc;
        --rx-border: #e2e8f0;
        --rx-border-strong: #cbd5e1;
        --rx-ink: #0f172a;
        --rx-ink-secondary: #334155;
        --rx-muted: #64748b;

        max-width: 780px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    html[data-theme="dark"] .dtcs-rx-page,
    html[data-bs-theme="dark"] .dtcs-rx-page {
        --rx-surface: #111827;
        --rx-surface-soft: #1e293b;
        --rx-border: #334155;
        --rx-border-strong: #475569;
        --rx-ink: #f8fafc;
        --rx-ink-secondary: #cbd5e1;
        --rx-muted: #94a3b8;
    }

    /* ── Top Action & Status Bar ── */
    .dtcs-rx-page .rx-toolbar-card {
        background: var(--rx-surface);
        border: 1px solid var(--rx-border);
        border-radius: 12px;
        padding: 14px 18px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.045);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .dtcs-rx-page .rx-toolbar-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .dtcs-rx-page .rx-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 600;
        border: 1px solid transparent;
        white-space: nowrap;
    }

    .dtcs-rx-page .rx-badge-pending   { background: #fef3c7; color: #b45309; border-color: #fde68a; }
    .dtcs-rx-page .rx-badge-dispensed { background: #dcfce7; color: #15803d; border-color: #bbf7d0; }
    .dtcs-rx-page .rx-badge-exception { background: #fee2e2; color: #b91c1c; border-color: #fecaca; }
    .dtcs-rx-page .rx-badge-info      { background: #e0f2fe; color: #0369a1; border-color: #bae6fd; }

    .dtcs-rx-page .rx-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 36px;
        padding: 0 14px;
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .dtcs-rx-page .rx-btn-primary {
        background: var(--rx-primary);
        border: 1px solid var(--rx-primary);
        color: #ffffff !important;
    }

    .dtcs-rx-page .rx-btn-primary:hover {
        background: var(--rx-primary-hover);
        border-color: var(--rx-primary-hover);
    }

    .dtcs-rx-page .rx-btn-secondary {
        background: var(--rx-surface);
        border: 1px solid var(--rx-border-strong);
        color: var(--rx-ink-secondary) !important;
    }

    .dtcs-rx-page .rx-btn-secondary:hover {
        background: var(--rx-surface-soft);
        color: var(--rx-ink) !important;
    }

    .dtcs-rx-page .rx-btn-warning-outline {
        background: var(--rx-surface);
        border: 1px solid #fcd34d;
        color: #b45309 !important;
    }

    .dtcs-rx-page .rx-btn-warning-outline:hover {
        background: #fffbeb;
    }

    .dtcs-rx-page .rx-btn-danger-outline {
        background: var(--rx-surface);
        border: 1px solid #fca5a5;
        color: #b91c1c !important;
    }

    .dtcs-rx-page .rx-btn-danger-outline:hover {
        background: #fef2f2;
    }

    /* ── Classic Medical Prescription Paper Sheet (Always Crisp White Paper) ── */
    .rx-paper-sheet {
        background: #ffffff;
        color: #111111;
        padding: 36px 42px 32px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        box-shadow: 0 8px 26px rgba(15, 23, 42, 0.08);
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
        width: 80px;
        height: 80px;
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
        width: 80px;
        flex-shrink: 0;
    }

    .rx-paper-hospital-name {
        font-size: 1.42rem;
        font-weight: 700;
        letter-spacing: 0.02em;
        color: #111111;
        margin-bottom: 3px;
    }

    .rx-paper-hospital-addr,
    .rx-paper-hospital-tel {
        font-size: 0.95rem;
        color: #222222;
        line-height: 1.38;
    }

    .rx-paper-main-title {
        text-align: center;
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        color: #111111;
        margin: 6px 0 8px;
    }

    .rx-paper-rule {
        border: 0;
        border-top: 1.5px solid #222222;
        opacity: 1;
        margin: 8px 0 14px;
    }

    .rx-paper-meta-row {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        justify-content: space-between;
        gap: 8px 16px;
        font-size: 0.98rem;
        color: #111111;
        margin-bottom: 14px;
    }

    .rx-paper-band {
        background: #e5e7eb;
        color: #111111;
        font-size: 0.94rem;
        font-weight: 700;
        letter-spacing: 0.02em;
        padding: 5px 10px;
        margin-bottom: 10px;
    }

    .rx-paper-patient-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.98rem;
        color: #111111;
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
        font-size: 2.75rem;
        font-weight: 700;
        line-height: 0.95;
        color: #111111;
        font-family: Georgia, 'Times New Roman', Times, serif;
    }

    .rx-paper-rx-title {
        font-size: 1.1rem;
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
        font-size: 1.12rem;
        font-weight: 700;
        color: #111111;
        margin-bottom: 6px;
    }

    .rx-paper-med-sig {
        padding-left: 24px;
        font-size: 0.97rem;
        color: #111111;
        margin-bottom: 4px;
    }

    .rx-paper-sig-label {
        font-weight: 700;
        font-style: italic;
        margin-right: 6px;
    }

    .rx-paper-med-qty {
        padding-left: 62px;
        font-size: 0.95rem;
        color: #111111;
    }

    .rx-paper-diagnosis {
        font-size: 0.97rem;
        color: #111111;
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
        font-size: 1.04rem;
        font-weight: 700;
        text-align: center;
        color: #111111;
    }

    .rx-paper-doc-role {
        font-size: 0.92rem;
        font-style: italic;
        text-align: center;
        color: #222222;
        margin-bottom: 5px;
    }

    .rx-paper-doc-creds {
        font-size: 0.87rem;
        line-height: 1.4;
        color: #111111;
        padding-left: 18px;
    }

    .rx-paper-rule-footer {
        margin: 16px 0 10px;
    }

    .rx-paper-footer {
        text-align: center;
        font-size: 0.89rem;
        font-style: italic;
        color: #222222;
        line-height: 1.45;
    }

    /* ── Dispensing Status Card below Sheet ── */
    .dtcs-rx-page .rx-status-card {
        background: var(--rx-surface);
        border: 1px solid var(--rx-border);
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.045);
        overflow: hidden;
    }

    .dtcs-rx-page .rx-status-header {
        padding: 12px 18px;
        border-bottom: 1px solid var(--rx-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .dtcs-rx-page .rx-status-title {
        font-size: 0.92rem;
        font-weight: 700;
        color: var(--rx-ink);
        margin: 0;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .dtcs-rx-page .rx-status-body {
        padding: 16px 18px;
        display: flex;
        flex-wrap: wrap;
        gap: 16px 28px;
    }

    .dtcs-rx-page .rx-field {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .dtcs-rx-page .rx-label {
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--rx-muted);
    }

    .dtcs-rx-page .rx-value {
        font-size: 0.88rem;
        font-weight: 600;
        color: var(--rx-ink);
    }

    .dtcs-rx-page .rx-alert-bar {
        padding: 12px 18px;
        border-top: 1px solid var(--rx-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: 0.84rem;
    }

    .dtcs-rx-page .rx-alert-bar.is-hold {
        background: #fffbeb;
        border-top-color: #fde68a;
        color: #b45309;
    }

    .dtcs-rx-page .rx-alert-bar.is-clarification {
        background: #f0f9ff;
        border-top-color: #bae6fd;
        color: #0369a1;
    }

    @media (max-width: 640px) {
        .rx-paper-sheet {
            padding: 22px 18px;
        }
        .rx-paper-header-spacer {
            display: none;
        }
        .rx-paper-emblem {
            width: 58px;
            height: 58px;
        }
        .rx-paper-med-qty {
            padding-left: 24px;
        }
    }
</style>
@endpush

@section('content')
@php
    /** @var \App\Models\User|null $authUser */
    $authUser            = auth()->user();
    $isPharmacist        = (bool) $authUser?->hasRole('pharmacist');
    $isDoctor            = (bool) $authUser?->hasRole('doctor');
    $canDispense         = $isPharmacist && $authUser->hasPermission('pms.dispense');
    $canHoldOrQuery      = $isPharmacist && ($authUser->hasPermission('pms.dispense') || $authUser->hasPermission('pms.prescriptions.verify'));
    $isPrescribingDoctor = $isDoctor && (int) $prescription->doctor_id === (int) $authUser->id;

    $totalPrescribed  = (int) $prescription->total_prescribed_quantity;
    $totalDispensed   = (int) $prescription->total_dispensed_quantity;
    $totalRemaining   = (int) $prescription->total_remaining_quantity;
    $hasPartial       = $prescription->has_partial_dispensing;
    $isFullyDispensed = $prescription->isDispensed();
    $isPending        = $prescription->isPending();
    $isException      = $prescription->isException();
    $isOnHold         = $isPending && $prescription->isOnDispensingHold();
    $hasClarification = $isPending && $prescription->hasOpenClarificationRequest();

    $latestDispensing = $prescription->items
        ->flatMap(fn ($it) => $it->dispensingRecords)
        ->sortByDesc('dispensed_at')
        ->first();

    $statusBadgeClass = match ($prescription->status) {
        'Pending'   => 'rx-badge-pending',
        'Dispensed' => 'rx-badge-dispensed',
        default     => 'rx-badge-exception',
    };

    $statusIcon = match ($prescription->status) {
        'Pending'   => 'bi-hourglass-split',
        'Dispensed' => 'bi-check-circle-fill',
        default     => 'bi-exclamation-circle-fill',
    };
@endphp

<div class="dtcs-rx-page">

    {{-- 1. Top Toolbar: Status & Actions --}}
    <div class="rx-toolbar-card">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('pharmacy.prescriptions.index') }}" class="rx-btn rx-btn-secondary">
                <i class="bi bi-arrow-left"></i>Back
            </a>
            <span class="rx-badge {{ $statusBadgeClass }}">
                <i class="bi {{ $statusIcon }}"></i>{{ $prescription->status }}
            </span>
            @if($isOnHold)
                <span class="rx-badge rx-badge-pending">
                    <i class="bi bi-pause-circle-fill"></i>Dispensing On Hold
                </span>
            @endif
            @if($hasClarification)
                <span class="rx-badge rx-badge-info">
                    <i class="bi bi-chat-left-text-fill"></i>Clarification Requested
                </span>
            @endif
        </div>

        <div class="rx-toolbar-actions">
            @if($isPending && $totalRemaining > 0 && $canDispense && ! $isOnHold && Route::has('pharmacy.pos.index'))
                <a href="{{ route('pharmacy.pos.index', ['prescription_id' => $prescription->id, 'dispense' => 1]) }}" class="rx-btn rx-btn-primary">
                    <i class="bi bi-capsule-pill"></i>Dispense in Pharmacy POS
                </a>
            @endif

            <a href="{{ route('pharmacy.prescriptions.print', $prescription) }}" target="_blank" class="rx-btn rx-btn-secondary">
                <i class="bi bi-printer"></i>Print Official Prescription (Rx)
            </a>

            @if($isPending && $canHoldOrQuery)
                @if(! $isOnHold)
                    <button type="button" class="rx-btn rx-btn-warning-outline" data-bs-toggle="modal" data-bs-target="#holdDispensingModal">
                        <i class="bi bi-pause-circle"></i>Place Dispensing Hold
                    </button>
                @endif

                <button type="button" class="rx-btn rx-btn-secondary" data-bs-toggle="modal" data-bs-target="#requestClarificationModal">
                    <i class="bi bi-chat-left-text"></i>Request Doctor Clarification
                </button>
            @endif

            @if(in_array($prescription->status, ['Pending', 'Returned'], true) && $totalDispensed === 0 && $isPrescribingDoctor)
                <a href="{{ route('pharmacy.prescriptions.edit', $prescription) }}" class="rx-btn rx-btn-secondary">
                    <i class="bi bi-pencil"></i>Edit Prescription
                </a>
                <form method="POST" action="{{ route('pharmacy.prescriptions.destroy', $prescription) }}" class="m-0">
                    @csrf @method('DELETE')
                    <button type="submit"
                            class="rx-btn rx-btn-danger-outline"
                            data-confirm="Cancel prescription {{ $prescription->prescription_no }}? Only the prescribing doctor can cancel this order."
                            data-confirm-title="Cancel Prescription"
                            data-confirm-btn="btn-danger"
                            data-confirm-action-text="Cancel Rx">
                        <i class="bi bi-x-circle"></i>Cancel Prescription
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- 2. Official Medical Prescription Sheet --}}
    @include('pharmacy.prescriptions._sheet', ['prescription' => $prescription])

    {{-- 3. Dispensing Status & Safety Alerts --}}
    <section class="rx-status-card" aria-labelledby="rxDispensingStatusHeading">
        <div class="rx-status-header">
            <h2 class="rx-status-title" id="rxDispensingStatusHeading">
                <i class="bi bi-clipboard2-check text-primary"></i>Dispensing Status
            </h2>
            <span class="rx-badge {{ $statusBadgeClass }}">
                <i class="bi {{ $statusIcon }}"></i>{{ $prescription->status }}
            </span>
        </div>

        <div class="rx-status-body">
            @if($isFullyDispensed)
                <div class="rx-field">
                    <span class="rx-label">Status</span>
                    <span class="rx-value text-success">Dispensed</span>
                </div>
                <div class="rx-field">
                    <span class="rx-label">Quantity Dispensed</span>
                    <span class="rx-value">{{ $totalDispensed }} of {{ $totalPrescribed }} unit(s)</span>
                </div>
                <div class="rx-field">
                    <span class="rx-label">Dispensing Date</span>
                    <span class="rx-value">{{ $latestDispensing?->dispensed_at?->format('M d, Y · h:i A') ?? '—' }}</span>
                </div>
                <div class="rx-field">
                    <span class="rx-label">Dispensed By</span>
                    <span class="rx-value">{{ $latestDispensing?->pharmacist?->name ?? 'Pharmacist' }}</span>
                </div>
            @elseif($isPending && $hasPartial)
                <div class="rx-field">
                    <span class="rx-label">Status</span>
                    <span class="rx-value text-warning-emphasis">Pending (Partially Dispensed)</span>
                </div>
                <div class="rx-field">
                    <span class="rx-label">Quantity Dispensed</span>
                    <span class="rx-value text-success">{{ $totalDispensed }} unit(s)</span>
                </div>
                <div class="rx-field">
                    <span class="rx-label">Remaining Quantity</span>
                    <span class="rx-value text-warning-emphasis">{{ $totalRemaining }} unit(s)</span>
                </div>
                @if($latestDispensing)
                    <div class="rx-field">
                        <span class="rx-label">Last Dispensed</span>
                        <span class="rx-value">{{ $latestDispensing->dispensed_at?->format('M d, Y · h:i A') ?? '—' }}</span>
                    </div>
                @endif
            @elseif($isPending)
                <div class="rx-field">
                    <span class="rx-label">Status</span>
                    <span class="rx-value text-warning-emphasis">Pending</span>
                </div>
                <div class="rx-field">
                    <span class="rx-label">Prescribed Quantity</span>
                    <span class="rx-value">{{ $totalPrescribed }} unit(s) awaiting dispensing</span>
                </div>
            @elseif($isException)
                <div class="rx-field">
                    <span class="rx-label">Status</span>
                    <span class="rx-value text-danger">{{ $prescription->status }}</span>
                </div>
                @if($prescription->rejection_reason)
                    <div class="rx-field">
                        <span class="rx-label">Reason</span>
                        <span class="rx-value">{{ $prescription->rejection_reason }}</span>
                    </div>
                @endif
            @endif
        </div>

        @if($isOnHold)
            <div class="rx-alert-bar is-hold">
                <div>
                    <div class="fw-bold">
                        <i class="bi bi-pause-circle-fill me-1"></i>Dispensing Placed on Safety Hold
                    </div>
                    <div class="mt-1">
                        <strong>Reason:</strong> {{ $prescription->dispensing_hold_reason }}
                        @if($prescription->dispensingHoldBy)
                            <span class="opacity-75">
                                &middot; by {{ $prescription->dispensingHoldBy->name }}
                                @if($prescription->dispensing_hold_at)
                                    ({{ $prescription->dispensing_hold_at->format('M d, Y h:i A') }})
                                @endif
                            </span>
                        @endif
                    </div>
                </div>

                @if($canHoldOrQuery)
                    <form method="POST" action="{{ route('pharmacy.prescriptions.release-hold', $prescription) }}" class="m-0">
                        @csrf @method('PATCH')
                        <button type="submit" class="rx-btn rx-btn-secondary">
                            <i class="bi bi-play-circle"></i>Release Dispensing Hold
                        </button>
                    </form>
                @endif
            </div>
        @endif

        @if($hasClarification)
            <div class="rx-alert-bar is-clarification">
                <div>
                    <div class="fw-bold">
                        <i class="bi bi-chat-left-text-fill me-1"></i>Clarification Requested from Prescribing Doctor
                    </div>
                    <div class="mt-1">
                        <strong>Reason:</strong> {{ $prescription->clarification_reason }}
                        @if($prescription->clarificationRequestedBy)
                            <span class="opacity-75">
                                &middot; by {{ $prescription->clarificationRequestedBy->name }}
                                @if($prescription->clarification_requested_at)
                                    ({{ $prescription->clarification_requested_at->format('M d, Y h:i A') }})
                                @endif
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </section>

</div>

{{-- Modal 1: Place Dispensing Hold --}}
@if($isPending && $canHoldOrQuery && ! $isOnHold)
<div class="modal fade" id="holdDispensingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('pharmacy.prescriptions.hold', $prescription) }}" class="modal-content border-0 shadow">
            @csrf @method('PATCH')
            <div class="modal-header bg-warning-subtle py-3">
                <h6 class="modal-title fw-bold text-warning-emphasis">
                    <i class="bi bi-pause-circle-fill me-2"></i>Place Dispensing Hold — {{ $prescription->prescription_no }}
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">
                    Placing dispensing on hold pauses medication release while preserving the doctor's original prescription intact with a full audit trail.
                </p>
                <div class="mb-0">
                    <label for="holdReasonInput" class="form-label small fw-semibold">Safety Hold Reason <span class="text-danger">*</span></label>
                    <textarea id="holdReasonInput" name="hold_reason" rows="3" class="form-control form-control-sm" required minlength="3" placeholder="Specify safety concern (e.g., potential drug interaction, allergy verification, dosage check)..."></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning btn-sm fw-bold">Place on Hold</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Modal 2: Request Doctor Clarification --}}
@if($isPending && $canHoldOrQuery)
<div class="modal fade" id="requestClarificationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('pharmacy.prescriptions.clarification', $prescription) }}" class="modal-content border-0 shadow">
            @csrf @method('PATCH')
            <div class="modal-header py-3" style="background: #eff6ff;">
                <h6 class="modal-title fw-bold" style="color: #1b4d89;">
                    <i class="bi bi-chat-left-text-fill me-2"></i>Request Doctor Clarification — {{ $prescription->prescription_no }}
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">
                    Send a clinical clarification request to <strong>{{ $prescription->doctor?->name ?? 'the prescribing doctor' }}</strong>. The original prescription will not be cancelled or altered.
                </p>
                <div class="mb-3">
                    <label for="clarificationReasonInput" class="form-label small fw-semibold">Clarification Reason <span class="text-danger">*</span></label>
                    <textarea id="clarificationReasonInput" name="clarification_reason" rows="3" class="form-control form-control-sm" required minlength="3" placeholder="Describe what needs clarification (e.g., pediatric dose confirmation, frequency, route)..."></textarea>
                </div>
                <div class="form-check small">
                    <input class="form-check-input" type="checkbox" value="1" id="clarificationHoldCheck" name="place_on_hold" checked>
                    <label class="form-check-label text-muted" for="clarificationHoldCheck">
                        Also place dispensing on hold while awaiting the prescribing doctor's response
                    </label>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm fw-bold text-white" style="background-color: #1b4d89; border-color: #1b4d89;">Send Clarification Request</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
