@extends('layouts.app')
@section('title', 'Surgery Schedule Details')
@section('page-title', 'Surgery Schedule Details')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('surgery.dashboard') }}">Surgery (SORS)</a></li>
    <li class="breadcrumb-item"><a href="{{ route('surgery.schedules.index') }}">Schedules</a></li>
    <li class="breadcrumb-item active">Schedule Details</li>
@endsection

@push('styles')
<style>
    /* ═══════════════════════════════════════════════════════════════════════
       SURGERY SCHEDULE DETAILS — CLINICAL BLUE & WHITE DESIGN SYSTEM
    ═══════════════════════════════════════════════════════════════════════ */
    .ssd-shell {
        --ssd-bg: #f3f7fd;
        --ssd-surface: #ffffff;
        --ssd-surface-tint: #f0f5fd;
        --ssd-border: #e1ebf7;
        --ssd-divider: #edf2f9;
        --ssd-navy: #102447;
        --ssd-text: #283b5c;
        --ssd-muted: #6b7c96;
        --ssd-blue: #1d63eb;
        --ssd-blue-soft: #e8f1ff;
        --ssd-blue-text: #1b56cc;
        --ssd-green-soft: #e6f8ed;
        --ssd-green-text: #14804a;
        --ssd-green-solid: #16a34a;
        --ssd-amber-soft: #fef3c7;
        --ssd-amber-text: #b45309;
        --ssd-red-soft: #fee2e2;
        --ssd-red-text: #b91c1c;
        background: var(--ssd-bg);
        border-radius: 1.15rem;
        padding: 1.35rem 1.45rem 1.75rem;
        color: var(--ssd-text);
    }

    html[data-theme="dark"] .ssd-shell,
    html[data-bs-theme="dark"] .ssd-shell {
        --ssd-bg: #0b1220;
        --ssd-surface: #111b2e;
        --ssd-surface-tint: #17233a;
        --ssd-border: #23324d;
        --ssd-divider: #1d2b44;
        --ssd-navy: #f1f5f9;
        --ssd-text: #dbe6f5;
        --ssd-muted: #8fa3bf;
        --ssd-blue: #3b82f6;
        --ssd-blue-soft: rgba(59, 130, 246, 0.18);
        --ssd-blue-text: #93c5fd;
        --ssd-green-soft: rgba(22, 163, 74, 0.18);
        --ssd-green-text: #4ade80;
        --ssd-amber-soft: rgba(245, 158, 11, 0.18);
        --ssd-amber-text: #fbbf24;
        --ssd-red-soft: rgba(239, 68, 68, 0.18);
        --ssd-red-text: #f87171;
    }

    /* Header */
    .ssd-back-link {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        color: var(--ssd-navy);
        font-size: 0.82rem;
        font-weight: 500;
        text-decoration: none;
        margin-bottom: 0.35rem;
    }
    .ssd-back-link:hover { color: var(--ssd-blue); }

    .ssd-title-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1.15rem;
    }
    .ssd-title-left {
        display: flex;
        align-items: center;
        gap: 0.65rem;
    }
    .ssd-title-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: var(--ssd-blue-soft);
        color: var(--ssd-blue);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
    .ssd-title-text {
        font-size: 1.38rem;
        font-weight: 700;
        color: var(--ssd-navy);
        margin: 0;
        letter-spacing: -0.015em;
    }

    /* Cards */
    .ssd-card {
        background: var(--ssd-surface);
        border: 1px solid var(--ssd-border);
        border-radius: 1rem;
        box-shadow: 0 4px 16px rgba(15, 42, 90, 0.045);
        overflow: hidden;
    }
    .ssd-card-header {
        padding: 0.95rem 1.25rem;
        border-bottom: 1px solid var(--ssd-divider);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
    }
    .ssd-card-title {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        font-size: 0.96rem;
        font-weight: 700;
        color: var(--ssd-navy);
        margin: 0;
    }
    .ssd-card-title i {
        color: var(--ssd-blue);
        font-size: 1.05rem;
    }
    .ssd-card-body {
        padding: 1.15rem 1.25rem;
    }

    /* Soft Pills */
    .ssd-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.24rem 0.7rem;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
    }
    .ssd-pill-blue   { background: var(--ssd-blue-soft);  color: var(--ssd-blue-text); }
    .ssd-pill-green  { background: var(--ssd-green-soft); color: var(--ssd-green-text); }
    .ssd-pill-amber  { background: var(--ssd-amber-soft); color: var(--ssd-amber-text); }
    .ssd-pill-red    { background: var(--ssd-red-soft);   color: var(--ssd-red-text); }
    .ssd-pill-slate  { background: var(--ssd-surface-tint); color: var(--ssd-muted); border: 1px solid var(--ssd-border); }

    .ssd-pill-link {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.28rem 0.75rem;
        border-radius: 999px;
        background: var(--ssd-blue-soft);
        color: var(--ssd-blue-text);
        font-size: 0.76rem;
        font-weight: 600;
        text-decoration: none;
        border: 0;
    }
    .ssd-pill-link:hover { color: var(--ssd-blue); }

    /* Patient Hero Card */
    .ssd-avatar {
        width: 66px;
        height: 66px;
        border-radius: 50%;
        background: #dceafe;
        color: #5b93eb;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 2.15rem;
        flex-shrink: 0;
    }
    html[data-theme="dark"] .ssd-avatar,
    html[data-bs-theme="dark"] .ssd-avatar {
        background: rgba(59, 130, 246, 0.22);
        color: #93c5fd;
    }
    .ssd-patient-name {
        font-size: 1.08rem;
        font-weight: 700;
        color: var(--ssd-navy);
        margin: 0;
    }
    .ssd-patient-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.45rem 0.9rem;
        font-size: 0.81rem;
        color: var(--ssd-text);
        margin-top: 0.35rem;
    }
    .ssd-patient-meta i { color: var(--ssd-muted); }
    .ssd-hero-divider {
        border-left: 1px solid var(--ssd-divider);
        padding-left: 1.25rem;
    }
    @media (max-width: 767.98px) {
        .ssd-hero-divider {
            border-left: 0;
            border-top: 1px solid var(--ssd-divider);
            padding-left: 0;
            padding-top: 0.9rem;
            margin-top: 0.5rem;
        }
    }

    /* Horizontal 4-Stage Lifecycle Stepper */
    .ssd-stepper {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.5rem;
        position: relative;
        padding: 0.25rem 0.25rem 0.15rem;
    }
    .ssd-stepper::before {
        content: '';
        position: absolute;
        top: 19px;
        left: 12.5%;
        right: 12.5%;
        height: 2px;
        background: #dbe6f5;
        z-index: 0;
    }
    html[data-theme="dark"] .ssd-stepper::before,
    html[data-bs-theme="dark"] .ssd-stepper::before {
        background: #243652;
    }
    .ssd-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        position: relative;
        z-index: 1;
    }
    .ssd-step-dot {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        margin-bottom: 0.5rem;
        border: 3px solid var(--ssd-surface);
        box-shadow: 0 2px 6px rgba(15, 42, 90, 0.08);
    }
    .ssd-step-dot.is-done    { background: #16a34a; color: #ffffff; }
    .ssd-step-dot.is-current { background: #1d63eb; color: #ffffff; }
    .ssd-step-dot.is-pending { background: #cbd5e1; color: #ffffff; }
    .ssd-step-dot.is-danger  { background: #dc2626; color: #ffffff; }
    .ssd-step-time {
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--ssd-navy);
        line-height: 1.25;
    }
    .ssd-step-label {
        font-size: 0.75rem;
        color: var(--ssd-muted);
        margin-top: 0.2rem;
        line-height: 1.25;
    }
    .ssd-step-label.is-highlight {
        color: var(--ssd-green-text);
        font-weight: 600;
    }
    @media (max-width: 575.98px) {
        .ssd-stepper { grid-template-columns: repeat(2, minmax(0, 1fr)); row-gap: 1rem; }
        .ssd-stepper::before { display: none; }
    }

    /* Surgery Details Grid */
    .ssd-detail-list {
        display: flex;
        flex-direction: column;
        gap: 0.95rem;
    }
    .ssd-detail-item {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
    }
    .ssd-detail-icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        background: var(--ssd-surface-tint);
        color: var(--ssd-blue);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.92rem;
        flex-shrink: 0;
        margin-top: 2px;
    }
    .ssd-detail-label {
        font-size: 0.75rem;
        color: var(--ssd-muted);
        line-height: 1.2;
        margin-bottom: 0.18rem;
    }
    .ssd-detail-value {
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--ssd-navy);
        line-height: 1.3;
    }
    .ssd-or-chip {
        display: inline-block;
        background: var(--ssd-blue-soft);
        color: var(--ssd-navy);
        padding: 0.3rem 0.75rem;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 600;
    }
    .ssd-col-divider {
        border-left: 1px solid var(--ssd-divider);
        padding-left: 1.25rem;
    }
    @media (max-width: 767.98px) {
        .ssd-col-divider {
            border-left: 0;
            border-top: 1px solid var(--ssd-divider);
            padding-left: 0;
            padding-top: 1rem;
            margin-top: 0.25rem;
        }
    }

    /* Key-Value Table Rows (Right Sidebar Cards) */
    .ssd-kv-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.62rem 0;
        border-bottom: 1px solid var(--ssd-divider);
        font-size: 0.84rem;
    }
    .ssd-kv-row:first-child { padding-top: 0; }
    .ssd-kv-row:last-child  { border-bottom: 0; padding-bottom: 0; }
    .ssd-kv-key { color: var(--ssd-muted); flex-shrink: 0; }
    .ssd-kv-val { color: var(--ssd-navy); font-weight: 600; text-align: right; }

    /* Checklist Styling */
    .ssd-checklist-ul {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 0.58rem;
    }
    .ssd-checklist-ul li {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        font-size: 0.82rem;
        color: var(--ssd-text);
    }
    .ssd-check-circle-input {
        width: 1.08rem;
        height: 1.08rem;
        border-radius: 50% !important;
        border-color: #b7c8e0;
        margin-top: 0.1rem;
    }

    /* Notes Soft Blue Box */
    .ssd-notes-box {
        background: var(--ssd-surface-tint);
        border: 1px solid var(--ssd-border);
        border-radius: 0.75rem;
        padding: 0.9rem 1.05rem;
        font-size: 0.86rem;
        color: var(--ssd-navy);
        line-height: 1.5;
    }

    /* Conflict Free Banner */
    .ssd-ok-banner {
        background: var(--ssd-green-soft);
        color: var(--ssd-green-text);
        border: 1px solid rgba(22, 163, 74, 0.22);
        border-radius: 0.75rem;
        padding: 0.68rem 0.85rem;
        font-size: 0.8rem;
        display: flex;
        align-items: flex-start;
        gap: 0.55rem;
        line-height: 1.35;
    }

    /* Bottom Action Tile Bar (Reference Match) */
    .ssd-action-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(76px, 1fr));
        gap: 0.55rem;
    }
    .ssd-action-tile {
        background: var(--ssd-surface);
        border: 1px solid var(--ssd-border);
        border-radius: 0.85rem;
        padding: 0.72rem 0.45rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        gap: 0.32rem;
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--ssd-navy);
        text-decoration: none;
        line-height: 1.2;
        width: 100%;
        height: 100%;
        min-height: 76px;
        box-shadow: 0 2px 8px rgba(15, 42, 90, 0.04);
        cursor: pointer;
    }
    .ssd-action-tile i { font-size: 1.05rem; color: var(--ssd-navy); }
    .ssd-action-tile:hover { border-color: var(--ssd-blue); color: var(--ssd-blue); }
    .ssd-action-tile.is-primary {
        background: var(--ssd-blue);
        border-color: var(--ssd-blue);
        color: #ffffff;
    }
    .ssd-action-tile.is-primary i { color: #ffffff; }
    .ssd-action-tile.is-primary:hover { color: #ffffff; opacity: 0.95; }
    .ssd-action-tile.is-success {
        background: #16a34a;
        border-color: #16a34a;
        color: #ffffff;
    }
    .ssd-action-tile.is-success i { color: #ffffff; }
    .ssd-action-tile.is-disabled {
        background: var(--ssd-surface-tint);
        color: var(--ssd-muted);
        cursor: not-allowed;
        opacity: 0.85;
    }
    .ssd-action-tile.is-disabled i { color: var(--ssd-muted); }

    .ssd-btn-soft-blue {
        background: var(--ssd-blue-soft);
        border: 1px solid #c5dafc;
        color: var(--ssd-blue-text);
        border-radius: 999px;
        font-weight: 600;
        font-size: 0.82rem;
        padding: 0.48rem 1rem;
    }
    .ssd-btn-soft-blue:hover {
        background: #dce9ff;
        color: var(--ssd-blue);
    }
</style>
@endpush

@section('content')
@php
    $req          = $surgerySchedule->surgeryRequest;
    $p            = $req?->patient;
    $team         = $surgerySchedule->surgicalTeam;
    $teamMembers  = ($team && $team->relationLoaded('members')) ? $team->members : collect();

    $anesthesiologist = $teamMembers->first(fn ($m) => str_contains(strtolower((string) ($m->role_in_team ?? $m->role ?? '')), 'anesthe'));
    $anesthesiologistName = $anesthesiologist?->user?->name ?? 'Assigned by OR Team';

    $assistingNames = $teamMembers
        ->filter(fn ($m) => (int) ($m->user_id ?? 0) !== (int) ($team?->surgeon_id ?? 0) && (! $anesthesiologist || $m->id !== $anesthesiologist->id))
        ->map(fn ($m) => $m->user?->name)
        ->filter()
        ->values();
    $assistingTeamLabel = $assistingNames->isNotEmpty()
        ? $assistingNames->implode(', ')
        : ($team?->name ?? 'Unassigned');

    $ageText = ($p && $p->date_of_birth) ? \Carbon\Carbon::parse($p->date_of_birth)->age . ' yrs' : null;
    $urgency = $req?->urgency ?? 'Elective';
    $urgencyPill = match ($urgency) {
        'Emergency' => 'ssd-pill-red',
        'Urgent'    => 'ssd-pill-amber',
        default     => 'ssd-pill-blue',
    };

    $statusPill = match ($surgerySchedule->status) {
        'Completed'              => 'ssd-pill-green',
        'Scheduled'              => 'ssd-pill-green',
        'In Progress', 'Delayed' => 'ssd-pill-amber',
        'Cancelled'              => 'ssd-pill-red',
        default                  => 'ssd-pill-slate',
    };

    $rStatus        = $surgerySchedule->readiness_status ?? 'Pending Prep';
    $rStatusPill    = match ($rStatus) {
        'Ready'     => 'ssd-pill-green',
        'Preparing' => 'ssd-pill-amber',
        default     => 'ssd-pill-blue',
    };
    $savedChecklist = is_array($surgerySchedule->preop_checklist) ? $surgerySchedule->preop_checklist : [];
    $checklistDefs  = \App\Models\SurgerySchedule::PREOP_CHECKLIST_ITEMS;

    $appStatus = $surgerySchedule->effective_approval_status;
    $appPill = match ($appStatus) {
        'Approved'           => 'ssd-pill-green',
        'Revision Requested' => 'ssd-pill-amber',
        'Rejected'           => 'ssd-pill-red',
        default              => 'ssd-pill-green',
    };

    $estEndTime = $surgerySchedule->scheduled_at
        ? $surgerySchedule->scheduled_at->copy()->addMinutes($surgerySchedule->duration_minutes ?? 60)
        : null;

    $timelineCount = isset($lifecycleTimeline) ? $lifecycleTimeline->count() : 0;

    // Derive horizontal 4-stage stepper states
    $isInProgress = $surgerySchedule->status === 'In Progress';
    $isCompleted  = $surgerySchedule->status === 'Completed';
    $isCancelled  = $surgerySchedule->status === 'Cancelled';
    $isPostponed  = $surgerySchedule->status === 'Postponed';
@endphp

<div class="ssd-shell">
    {{-- ── Top Back Link & Page Header ── --}}
    <a href="{{ route('surgery.schedules.index') }}" class="ssd-back-link">
        <i class="bi bi-arrow-left"></i> Operating Room
    </a>
    <div class="ssd-title-row">
        <div class="ssd-title-left">
            <span class="ssd-title-icon"><i class="bi bi-calendar2-check"></i></span>
            <div>
                <h4 class="ssd-title-text">Surgery Schedule Details</h4>
                <div class="small" style="color: var(--ssd-muted);">
                    <strong style="color: var(--ssd-navy);">{{ $req->procedure_name ?? 'Procedure Details' }}</strong>
                    <span class="mx-1">·</span>
                    Req #:
                    @if($req && auth()->user()->can('view', $req))
                        <a href="{{ route('surgery.requests.show', $surgerySchedule->surgery_request_id) }}" class="fw-semibold text-decoration-none">{{ $req->request_no ?? 'N/A' }}</a>
                    @else
                        <span class="fw-semibold">{{ $req->request_no ?? 'N/A' }}</span>
                    @endif
                    @if($surgerySchedule->replaces_schedule_id)
                        <span class="ssd-pill ssd-pill-blue ms-2">Replacement Schedule</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @include('partials._secure_export_actions', [
                'resourceType' => 'surgery_schedule',
                'resourceId'   => $surgerySchedule->id,
                'label'        => 'Surgery Schedule — ' . ($req->request_no ?? ('Schedule #' . $surgerySchedule->id)),
            ])
            <span class="ssd-pill {{ $statusPill }}">
                <i class="bi bi-circle-fill" style="font-size: 0.48rem;"></i> {{ $surgerySchedule->status }}
            </span>
        </div>
    </div>

    {{-- ── Role / Operational Alerts ── --}}
    @if(auth()->user()?->hasRole('super_admin'))
        <div class="alert alert-light border shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" style="border-radius: 0.85rem;">
            <div class="d-flex align-items-center gap-2 small">
                <i class="bi bi-eye text-primary"></i>
                <span><strong>Super Admin Monitoring (Read-Only):</strong> Inspecting OR schedule details, approval history, delays, postponement chain, and emergency start audit records.</span>
            </div>
            <span class="badge bg-secondary-subtle text-secondary border">Monitoring &amp; Audit Only</span>
        </div>
    @endif

    @if($surgerySchedule->doctor_cancellation_review_required)
        <div class="alert alert-warning border-warning shadow-sm mb-3" style="border-radius: 0.85rem;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <div class="fw-bold text-dark">
                        <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                        Clinical Surgery Request Cancelled by Doctor — OR Release Review Required
                    </div>
                    <div class="small mt-1">
                        <strong>Doctor Reason:</strong> {{ $req?->cancellation_reason ?? 'Not specified' }}
                    </div>
                    <div class="small text-muted">
                        The operating room reservation has NOT been silently released. Authorized SORS Staff should cancel this OR schedule to release the room cleanly while preserving full audit history.
                    </div>
                </div>
                @can('cancel', $surgerySchedule)
                    <button type="button" class="btn btn-sm btn-danger fw-semibold" data-bs-toggle="modal" data-bs-target="#cancelScheduleModal">
                        <i class="bi bi-x-circle me-1"></i>Cancel Schedule &amp; Release OR
                    </button>
                @endcan
            </div>
        </div>
    @endif

    {{-- ── Main 2-Column Reference Grid ── --}}
    <div class="row g-3">
        {{-- ═══════════════════════════════════════════════════════════════════
             LEFT MAIN COLUMN (8 cols)
        ═══════════════════════════════════════════════════════════════════ --}}
        <div class="col-lg-8 d-flex flex-column gap-3">

            {{-- 1. Patient & Clinical Summary Hero Card --}}
            <div class="ssd-card">
                <div class="ssd-card-body">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-7">
                            @if($p)
                                <div class="d-flex align-items-center gap-3">
                                    <div class="ssd-avatar">
                                        <i class="bi bi-person-fill"></i>
                                    </div>
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <h5 class="ssd-patient-name">{{ $p->last_name }}, {{ $p->first_name }} {{ $p->middle_name }}</h5>
                                            <span class="ssd-pill ssd-pill-green">Patient</span>
                                        </div>
                                        <div class="ssd-patient-meta">
                                            <span><i class="bi bi-person-badge me-1"></i>{{ $p->patient_no }}</span>
                                            <span>
                                                <i class="bi bi-calendar2 me-1"></i>
                                                @if($ageText) {{ $ageText }} · @endif{{ $p->gender }}
                                            </span>
                                            <span>
                                                <i class="bi bi-droplet-fill text-danger me-1"></i>
                                                Blood Type: <strong>{{ $p->blood_type ?? 'N/A' }}</strong>
                                            </span>
                                        </div>
                                        @if(auth()->user()->canAccessPatients())
                                            <div class="mt-2">
                                                <a href="{{ route('patients.show', $req->patient_id) }}" class="ssd-pill-link">
                                                    View Patient Chart <i class="bi bi-arrow-right"></i>
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div class="text-muted small">No patient record linked.</div>
                            @endif
                        </div>
                        <div class="col-md-5 ssd-hero-divider">
                            <div class="mb-2">
                                <div class="ssd-detail-label">Diagnosis / Indication</div>
                                <div class="fw-bold" style="color: var(--ssd-navy); font-size: 0.96rem;">
                                    {{ $req?->diagnosis ?? 'Not specified' }}
                                </div>
                            </div>
                            <div class="row g-2 pt-1">
                                <div class="col-6">
                                    <div class="ssd-detail-label">Urgency</div>
                                    <span class="ssd-pill {{ $urgencyPill }}">{{ $urgency }}</span>
                                </div>
                                <div class="col-6">
                                    <div class="ssd-detail-label">Anesthesia</div>
                                    <div class="fw-semibold small" style="color: var(--ssd-navy);">{{ $req?->anesthesia_type ?? 'Standard' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Complete Surgery Lifecycle Timeline Stepper Card --}}
            <div class="ssd-card">
                <div class="ssd-card-header">
                    <h6 class="ssd-card-title">
                        <i class="bi bi-clock"></i>
                        Complete Surgery Lifecycle Timeline ({{ $timelineCount }} Recorded Events)
                    </h6>
                    @if($timelineCount > 0)
                        <a href="#full-lifecycle-history" class="ssd-pill-link">
                            View Full History <i class="bi bi-arrow-right"></i>
                        </a>
                    @endif
                </div>
                <div class="ssd-card-body">
                    <div class="ssd-stepper">
                        {{-- Stage 1: Request Created --}}
                        <div class="ssd-step">
                            <span class="ssd-step-dot is-done"><i class="bi bi-check-lg"></i></span>
                            <div class="ssd-step-time">
                                @if($req?->requested_at)
                                    {{ $req->requested_at->format('M d, Y') }}<br>{{ $req->requested_at->format('h:i A') }}
                                @elseif($req?->created_at)
                                    {{ $req->created_at->format('M d, Y') }}<br>{{ $req->created_at->format('h:i A') }}
                                @else
                                    Recorded
                                @endif
                            </div>
                            <div class="ssd-step-label">Surgery Request Created</div>
                        </div>

                        {{-- Stage 2: Surgery Scheduled --}}
                        <div class="ssd-step">
                            <span class="ssd-step-dot is-done"><i class="bi bi-check-lg"></i></span>
                            <div class="ssd-step-time">
                                @if($surgerySchedule->created_at)
                                    {{ $surgerySchedule->created_at->format('M d, Y') }}<br>{{ $surgerySchedule->created_at->format('h:i A') }}
                                @else
                                    Scheduled
                                @endif
                            </div>
                            <div class="ssd-step-label is-highlight">Surgery Scheduled</div>
                        </div>

                        {{-- Stage 3: Surgery In Progress --}}
                        <div class="ssd-step">
                            @if($isCompleted)
                                <span class="ssd-step-dot is-done"><i class="bi bi-check-lg"></i></span>
                            @elseif($isInProgress)
                                <span class="ssd-step-dot is-current"><i class="bi bi-play-fill"></i></span>
                            @elseif($isCancelled)
                                <span class="ssd-step-dot is-danger"><i class="bi bi-x-lg"></i></span>
                            @else
                                <span class="ssd-step-dot is-current"><i class="bi bi-play-fill"></i></span>
                            @endif
                            <div class="ssd-step-time">
                                @if($surgerySchedule->actual_start)
                                    {{ $surgerySchedule->actual_start->format('M d, Y') }}<br>{{ $surgerySchedule->actual_start->format('h:i A') }}
                                @elseif($isCancelled)
                                    Cancelled
                                @elseif($isPostponed)
                                    Postponed
                                @else
                                    Pending
                                @endif
                            </div>
                            <div class="ssd-step-label">Surgery In Progress</div>
                        </div>

                        {{-- Stage 4: Surgery Completed --}}
                        <div class="ssd-step">
                            @if($isCompleted)
                                <span class="ssd-step-dot is-done"><i class="bi bi-check-lg"></i></span>
                            @elseif($isCancelled)
                                <span class="ssd-step-dot is-danger"><i class="bi bi-x-lg"></i></span>
                            @else
                                <span class="ssd-step-dot is-pending"><i class="bi bi-check-lg"></i></span>
                            @endif
                            <div class="ssd-step-time">
                                @if($surgerySchedule->actual_end)
                                    {{ $surgerySchedule->actual_end->format('M d, Y') }}<br>{{ $surgerySchedule->actual_end->format('h:i A') }}
                                @elseif($isCompleted)
                                    Completed
                                @else
                                    Pending
                                @endif
                            </div>
                            <div class="ssd-step-label">Surgery Completed</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. Surgery Details Card --}}
            <div class="ssd-card">
                <div class="ssd-card-header">
                    <h6 class="ssd-card-title">
                        <i class="bi bi-file-earmark-medical"></i> Surgery Details
                    </h6>
                    <span class="small fw-semibold font-monospace" style="color: var(--ssd-muted);">
                        {{ $surgerySchedule->schedule_no }}
                    </span>
                </div>
                <div class="ssd-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="ssd-detail-list">
                                <div class="ssd-detail-item">
                                    <span class="ssd-detail-icon"><i class="bi bi-hospital"></i></span>
                                    <div>
                                        <div class="ssd-detail-label">Operating Room</div>
                                        <span class="ssd-or-chip">{{ $surgerySchedule->operatingRoom->name ?? 'Unassigned' }}</span>
                                        @if($surgerySchedule->operatingRoom?->location)
                                            <div class="small mt-1" style="color: var(--ssd-muted);">{{ $surgerySchedule->operatingRoom->location }}</div>
                                        @endif
                                    </div>
                                </div>

                                <div class="ssd-detail-item">
                                    <span class="ssd-detail-icon"><i class="bi bi-calendar-event"></i></span>
                                    <div>
                                        <div class="ssd-detail-label">Scheduled Date</div>
                                        <div class="ssd-detail-value">
                                            {{ $surgerySchedule->scheduled_at ? $surgerySchedule->scheduled_at->format('F d, Y') : 'Date N/A' }}
                                        </div>
                                    </div>
                                </div>

                                <div class="ssd-detail-item">
                                    <span class="ssd-detail-icon"><i class="bi bi-clock"></i></span>
                                    <div>
                                        <div class="ssd-detail-label">Start Time</div>
                                        <div class="ssd-detail-value">
                                            {{ $surgerySchedule->scheduled_at ? $surgerySchedule->scheduled_at->format('h:i A') : 'Time N/A' }}
                                        </div>
                                        @if($surgerySchedule->latest_expected_start)
                                            <div class="mt-1 p-2 rounded border border-warning bg-warning-subtle small">
                                                <span class="fw-bold text-dark">Delayed Expected Start:</span>
                                                {{ $surgerySchedule->latest_expected_start->format('M d, Y h:i A') }}
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="ssd-detail-item">
                                    <span class="ssd-detail-icon"><i class="bi bi-clock-history"></i></span>
                                    <div>
                                        <div class="ssd-detail-label">End Time (Estimated)</div>
                                        <div class="ssd-detail-value">
                                            {{ $estEndTime ? $estEndTime->format('h:i A') : 'N/A' }}
                                        </div>
                                        @if($surgerySchedule->actual_start)
                                            <div class="small text-success mt-1">Actual Start: {{ $surgerySchedule->actual_start->format('M d, h:i A') }}</div>
                                        @endif
                                        @if($surgerySchedule->actual_end)
                                            <div class="small text-success">Actual Completion: {{ $surgerySchedule->actual_end->format('M d, h:i A') }}</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 ssd-col-divider">
                            <div class="ssd-detail-list">
                                <div class="ssd-detail-item">
                                    <span class="ssd-detail-icon"><i class="bi bi-person-badge"></i></span>
                                    <div>
                                        <div class="ssd-detail-label">Surgeon</div>
                                        <div class="ssd-detail-value">{{ $team?->surgeon?->name ?? 'Surgeon N/A' }}</div>
                                    </div>
                                </div>

                                <div class="ssd-detail-item">
                                    <span class="ssd-detail-icon"><i class="bi bi-eyedropper"></i></span>
                                    <div>
                                        <div class="ssd-detail-label">Anesthesiologist</div>
                                        <div class="ssd-detail-value">{{ $anesthesiologistName }}</div>
                                    </div>
                                </div>

                                <div class="ssd-detail-item">
                                    <span class="ssd-detail-icon"><i class="bi bi-people"></i></span>
                                    <div>
                                        <div class="ssd-detail-label">Assisting Team</div>
                                        <div class="ssd-detail-value">{{ $assistingTeamLabel }}</div>
                                    </div>
                                </div>

                                <div class="ssd-detail-item">
                                    <span class="ssd-detail-icon"><i class="bi bi-heart-pulse"></i></span>
                                    <div>
                                        <div class="ssd-detail-label">Anesthesia Type</div>
                                        <div class="ssd-detail-value">{{ $req?->anesthesia_type ?? 'Standard' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($surgerySchedule->status === 'Cancelled' && $surgerySchedule->cancellation_reason)
                        <div class="alert alert-danger border-danger mt-3 mb-0 small" style="border-radius: 0.75rem;">
                            <div class="fw-bold mb-1"><i class="bi bi-x-octagon-fill me-1"></i>OR Schedule Cancelled</div>
                            <div class="mb-1"><strong>Reason:</strong> {{ $surgerySchedule->cancellation_reason }}</div>
                            <div class="text-muted">
                                Cancelled by <span class="fw-semibold">{{ $surgerySchedule->cancelledBy->name ?? 'SORS Staff' }}</span>
                                @if($surgerySchedule->cancelled_at) on {{ $surgerySchedule->cancelled_at->format('M d, Y h:i A') }} @endif
                            </div>
                        </div>
                    @endif

                    @if($surgerySchedule->status === 'Postponed' && $surgerySchedule->postponement_reason)
                        <div class="alert alert-secondary border mt-3 mb-0 small" style="border-radius: 0.75rem;">
                            <div class="fw-bold mb-1"><i class="bi bi-calendar-x me-1"></i>OR Schedule Postponed</div>
                            <div class="mb-1"><strong>Postponement Reason:</strong> {{ $surgerySchedule->postponement_reason }}</div>
                            <div class="text-muted mb-1">
                                Postponed by <span class="fw-semibold">{{ $surgerySchedule->postponedBy->name ?? 'SORS Staff' }}</span>
                                @if($surgerySchedule->postponed_at) on {{ $surgerySchedule->postponed_at->format('M d, Y h:i A') }} @endif
                            </div>
                            @if($surgerySchedule->replacementSchedule)
                                <div class="mt-2">
                                    <a href="{{ route('surgery.schedules.show', $surgerySchedule->replacementSchedule) }}" class="ssd-pill-link">
                                        View Replacement Schedule ({{ $surgerySchedule->replacementSchedule->schedule_no }}) <i class="bi bi-arrow-right"></i>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- 4. Split Row: Pre-Operative Checklist Summary + Surgery Status Card --}}
            <div class="row g-3">
                <div class="col-md-7">
                    <div class="ssd-card h-100">
                        <div class="ssd-card-header">
                            <h6 class="ssd-card-title">
                                <i class="bi bi-clipboard2-check"></i> Pre-Operative Checklist
                            </h6>
                            <a href="#or-prep-checklist-card" class="ssd-pill-link">
                                View Checklist <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                        <div class="ssd-card-body">
                            <ul class="ssd-checklist-ul">
                                @foreach($checklistDefs as $key => $label)
                                    @php $checked = !empty($savedChecklist[$key]); @endphp
                                    <li>
                                        <i class="bi {{ $checked ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }} fs-6"></i>
                                        <span>{{ $label }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="ssd-card h-100">
                        <div class="ssd-card-header">
                            <h6 class="ssd-card-title">
                                <i class="bi bi-heart-pulse"></i> Surgery Status
                            </h6>
                            <span class="ssd-pill {{ $statusPill }}">
                                <i class="bi bi-circle-fill" style="font-size: 0.45rem;"></i> {{ $surgerySchedule->status }}
                            </span>
                        </div>
                        <div class="ssd-card-body d-flex flex-column justify-content-center">
                            <div class="ssd-detail-label mb-1">Scheduled for</div>
                            <div class="fw-bold" style="color: var(--ssd-navy); font-size: 1.05rem;">
                                @if($surgerySchedule->scheduled_at)
                                    {{ $surgerySchedule->scheduled_at->format('M d, Y') }} • {{ $surgerySchedule->scheduled_at->format('h:i A') }}
                                @else
                                    Not Scheduled
                                @endif
                            </div>
                            @if($surgerySchedule->scheduled_at)
                                <div class="small mt-1" style="color: var(--ssd-muted);">
                                    ({{ $surgerySchedule->scheduled_at->diffForHumans() }})
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- 5. Notes Card --}}
            <div class="ssd-card">
                <div class="ssd-card-header">
                    <h6 class="ssd-card-title">
                        <i class="bi bi-journal-text"></i> Notes
                    </h6>
                    @can('update', $surgerySchedule)
                        <a href="{{ route('surgery.schedules.edit', ['surgerySchedule' => $surgerySchedule->id]) }}" class="text-decoration-none" style="color: var(--ssd-blue);" title="Edit Schedule Notes">
                            <i class="bi bi-pencil-square"></i>
                        </a>
                    @endcan
                </div>
                <div class="ssd-card-body">
                    <div class="ssd-notes-box">
                        {{ $surgerySchedule->notes ?: 'No pre-operative scheduling notes recorded for this procedure.' }}
                    </div>
                </div>
            </div>

            {{-- 6. Reported Same-Day Delays History (when delays exist) --}}
            @if($surgerySchedule->relationLoaded('delays') && $surgerySchedule->delays->isNotEmpty())
                <div class="ssd-card">
                    <div class="ssd-card-header">
                        <h6 class="ssd-card-title">
                            <i class="bi bi-hourglass-split text-warning"></i> Reported Same-Day Delays ({{ $surgerySchedule->delays->count() }})
                        </h6>
                        <span class="ssd-pill ssd-pill-amber">Original Approved Time Preserved</span>
                    </div>
                    <div class="ssd-card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Reported At</th>
                                        <th>Revised Expected Start</th>
                                        <th>Reason</th>
                                        <th class="pe-4">Reported By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($surgerySchedule->delays as $delay)
                                        <tr>
                                            <td class="ps-4 text-nowrap">{{ $delay->reported_at?->format('M d, Y h:i A') }}</td>
                                            <td class="text-nowrap fw-semibold text-primary">{{ $delay->revised_expected_start?->format('M d, Y h:i A') }}</td>
                                            <td>{{ $delay->delay_reason }}</td>
                                            <td class="pe-4 text-nowrap">{{ $delay->reportedBy->name ?? 'SORS Staff' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            {{-- 7. Schedule Revision & Postponement Chain (when > 1 revision) --}}
            @if(isset($scheduleChain) && $scheduleChain->count() > 1)
                <div class="ssd-card">
                    <div class="ssd-card-header">
                        <h6 class="ssd-card-title">
                            <i class="bi bi-clock-history"></i> Schedule Revision History ({{ $scheduleChain->count() }} Revisions)
                        </h6>
                    </div>
                    <div class="ssd-card-body">
                        <div class="d-flex flex-column gap-2">
                            @foreach($scheduleChain as $rev)
                                <div class="p-3 rounded-3 border {{ $rev->id === $surgerySchedule->id ? 'border-primary bg-primary-subtle bg-opacity-10' : 'bg-light' }}">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="fw-bold">{{ $rev->schedule_no }}</span>
                                            <span class="badge bg-{{ $rev->status === 'Completed' ? 'success' : ($rev->status === 'Scheduled' ? 'primary' : (in_array($rev->status, ['In Progress', 'Delayed'], true) ? 'warning text-dark' : ($rev->status === 'Cancelled' ? 'danger' : 'secondary'))) }}">{{ $rev->status }}</span>
                                            <span class="badge bg-light text-dark border">Approval: {{ $rev->effective_approval_status }}</span>
                                            @if($rev->id === $surgerySchedule->id)
                                                <span class="badge bg-primary">Viewing</span>
                                            @endif
                                        </div>
                                        @if($rev->id !== $surgerySchedule->id)
                                            <a href="{{ route('surgery.schedules.show', $rev) }}" class="ssd-pill-link">Open</a>
                                        @endif
                                    </div>
                                    <div class="small">
                                        <strong>Scheduled:</strong> {{ $rev->scheduled_at?->format('M d, Y h:i A') }} ·
                                        <strong>OR:</strong> {{ $rev->operatingRoom->name ?? 'Unassigned' }}
                                    </div>
                                    @if($rev->approvedBy)
                                        <div class="small text-muted">
                                            <strong>Admin Review:</strong> {{ $rev->effective_approval_status }} by {{ $rev->approvedBy->name }}
                                            @if($rev->approved_at) ({{ $rev->approved_at->format('M d, Y h:i A') }}) @endif
                                            @if($rev->approval_notes) — "{{ $rev->approval_notes }}" @endif
                                        </div>
                                    @endif
                                    @if($rev->postponement_reason)
                                        <div class="small text-muted mt-1">
                                            <strong>Postponed:</strong> {{ $rev->postponement_reason }}
                                            (by {{ $rev->postponedBy->name ?? 'SORS Staff' }}
                                            @if($rev->postponed_at) on {{ $rev->postponed_at->format('M d, Y h:i A') }} @endif)
                                        </div>
                                    @endif
                                    @if($rev->cancellation_reason)
                                        <div class="small text-danger mt-1">
                                            <strong>Cancelled:</strong> {{ $rev->cancellation_reason }}
                                            (by {{ $rev->cancelledBy->name ?? 'SORS Staff' }}
                                            @if($rev->cancelled_at) on {{ $rev->cancelled_at->format('M d, Y h:i A') }} @endif)
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            {{-- 8. Full Read-Only Chronological Audit Table --}}
            <div id="full-lifecycle-history">
                @include('surgery.partials._lifecycle_timeline')
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════════
             RIGHT SIDEBAR COLUMN (4 cols)
        ═══════════════════════════════════════════════════════════════════ --}}
        <div class="col-lg-4 d-flex flex-column gap-3">

            {{-- 1. Schedule Information Card --}}
            <div class="ssd-card">
                <div class="ssd-card-header">
                    <h6 class="ssd-card-title">
                        <i class="bi bi-calendar2-week"></i> Schedule Information
                    </h6>
                </div>
                <div class="ssd-card-body">
                    <div class="ssd-kv-row">
                        <span class="ssd-kv-key">Date Range</span>
                        <span class="ssd-kv-val">
                            {{ $surgerySchedule->scheduled_at ? $surgerySchedule->scheduled_at->format('F Y') : 'N/A' }}
                            <i class="bi bi-calendar3 ms-1 text-muted"></i>
                        </span>
                    </div>
                    <div class="ssd-kv-row">
                        <span class="ssd-kv-key">Operating Room</span>
                        <span class="ssd-kv-val">
                            <i class="bi bi-hospital me-1 text-muted"></i>{{ $surgerySchedule->operatingRoom->name ?? 'Unassigned' }}
                        </span>
                    </div>
                    <div class="ssd-kv-row">
                        <span class="ssd-kv-key">Duration</span>
                        <span class="ssd-kv-val">
                            <i class="bi bi-clock me-1 text-muted"></i>{{ $surgerySchedule->duration_minutes ?? 60 }} minutes
                        </span>
                    </div>
                    <div class="ssd-kv-row">
                        <span class="ssd-kv-key">Scheduled By</span>
                        <span class="ssd-kv-val">
                            <i class="bi bi-person me-1 text-muted"></i>{{ $surgerySchedule->scheduledBy->name ?? 'System' }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- 2. Surgical Team Card --}}
            <div class="ssd-card">
                <div class="ssd-card-header">
                    <h6 class="ssd-card-title">
                        <i class="bi bi-people-fill"></i> Surgical Team
                    </h6>
                </div>
                <div class="ssd-card-body">
                    <div class="ssd-kv-row">
                        <span class="ssd-kv-key">Team Name</span>
                        <span class="ssd-kv-val">{{ $team->name ?? 'Unassigned' }}</span>
                    </div>
                    <div class="ssd-kv-row">
                        <span class="ssd-kv-key">Lead Surgeon</span>
                        <div class="text-end">
                            <div class="ssd-kv-val">{{ $team->surgeon->name ?? 'Surgeon N/A' }}</div>
                            <div class="small" style="color: var(--ssd-muted);">{{ $team->surgeon->department ?? 'Surgery' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. OR Preparation & Pre-Op Checklist Card --}}
            <div id="or-prep-checklist-card" class="ssd-card">
                <div class="ssd-card-header">
                    <h6 class="ssd-card-title">
                        <i class="bi bi-briefcase-fill"></i> OR Preparation &amp; Pre-Op Checklist
                    </h6>
                    <span class="ssd-pill {{ $rStatusPill }}">{{ $rStatus }}</span>
                </div>
                <div class="ssd-card-body">
                    @if($surgerySchedule->readiness_notes)
                        <div class="ssd-notes-box mb-3 py-2 px-3 small">
                            <div class="ssd-detail-label mb-1">Preparation Notes</div>
                            {{ $surgerySchedule->readiness_notes }}
                        </div>
                    @endif
                    @if($surgerySchedule->readinessUpdatedBy)
                        <div class="small mb-3" style="color: var(--ssd-muted);">
                            Last updated by <strong style="color: var(--ssd-navy);">{{ $surgerySchedule->readinessUpdatedBy->name }}</strong>
                            @if($surgerySchedule->readiness_updated_at)
                                ({{ $surgerySchedule->readiness_updated_at->format('M d, Y h:i A') }})
                            @endif
                        </div>
                    @endif

                    @can('updateReadiness', $surgerySchedule)
                        <form action="{{ route('surgery.schedules.readiness', $surgerySchedule) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <div class="d-flex flex-column gap-2 mb-3">
                                @foreach($checklistDefs as $key => $label)
                                    <div class="form-check small d-flex align-items-start gap-2 mb-0">
                                        <input class="form-check-input ssd-check-circle-input flex-shrink-0"
                                               type="checkbox"
                                               name="preop_checklist[]"
                                               value="{{ $key }}"
                                               id="preop_{{ $key }}"
                                               {{ !empty($savedChecklist[$key]) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="preop_{{ $key }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mb-2">
                                <label for="readiness_status" class="ssd-detail-label fw-semibold d-block">Readiness Status</label>
                                <select name="readiness_status" id="readiness_status" class="form-select form-select-sm" required>
                                    @foreach(['Pending Prep', 'Preparing', 'Ready'] as $opt)
                                        <option value="{{ $opt }}" {{ $rStatus === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="readiness_notes" class="ssd-detail-label fw-semibold d-block">Operational / Prep Notes</label>
                                <textarea name="readiness_notes" id="readiness_notes" rows="2" class="form-control form-control-sm" placeholder="Sterilization, equipment check, anesthesia prep...">{{ old('readiness_notes', $surgerySchedule->readiness_notes) }}</textarea>
                            </div>

                            <button type="submit" class="btn ssd-btn-soft-blue w-100">
                                <i class="bi bi-check2-square me-1"></i> Update Checklist
                            </button>
                        </form>
                    @else
                        <ul class="ssd-checklist-ul">
                            @foreach($checklistDefs as $key => $label)
                                <li>
                                    <i class="bi {{ !empty($savedChecklist[$key]) ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }}"></i>
                                    <span>{{ $label }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endcan
                </div>
            </div>

            {{-- 4. Administrative Approval Card --}}
            <div id="admin-approval-card" class="ssd-card">
                <div class="ssd-card-header">
                    <h6 class="ssd-card-title">
                        <i class="bi bi-activity"></i> Administrative Approval
                    </h6>
                    <span class="ssd-pill {{ $appPill }}">{{ $appStatus }}</span>
                </div>
                <div class="ssd-card-body">
                    @if($surgerySchedule->isEmergency())
                        <div class="alert alert-danger py-2 px-3 small mb-3" style="border-radius: 0.75rem;">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            <strong>Emergency Surgery Priority:</strong> Authorized SORS Staff may initiate an emergency start without routine Admin approval when clinically necessary, with a mandatory audit justification.
                        </div>
                    @endif

                    @if($surgerySchedule->emergency_override_used)
                        <div class="alert alert-danger border-danger py-2 px-3 small mb-3" style="border-radius: 0.75rem;">
                            <div class="fw-bold mb-1">
                                <i class="bi bi-shield-exclamation me-1"></i>Emergency Start Exception Recorded
                            </div>
                            <div class="mb-1">
                                <strong>Initiated by:</strong> {{ $surgerySchedule->emergencyStartedBy->name ?? 'SORS Staff' }}
                                @if($surgerySchedule->emergency_started_at)
                                    ({{ $surgerySchedule->emergency_started_at->format('M d, Y h:i A') }})
                                @endif
                            </div>
                            <div class="mb-1">
                                <strong>Approval Status at Start:</strong>
                                <span class="badge bg-warning text-dark">{{ $surgerySchedule->emergency_approval_status_at_start ?? $appStatus }}</span>
                            </div>
                            <div><strong>Justification:</strong> {{ $surgerySchedule->emergency_justification }}</div>
                        </div>
                    @endif

                    @if(!empty($roomConflict) || !empty($teamConflict))
                        <div class="alert alert-warning py-2 px-3 small mb-3" style="border-radius: 0.75rem;">
                            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle me-1"></i>Scheduling Conflict Detected</div>
                            @if(!empty($roomConflict))
                                <div>Room overlap with schedule {{ $roomConflict->schedule_no }} ({{ $roomConflict->scheduled_at?->format('M d, h:i A') }}).</div>
                            @endif
                            @if(!empty($teamConflict))
                                <div>Surgical team overlap with schedule {{ $teamConflict->schedule_no }} ({{ $teamConflict->scheduled_at?->format('M d, h:i A') }}).</div>
                            @endif
                        </div>
                    @elseif(!in_array($surgerySchedule->status, ['Completed', 'Cancelled'], true))
                        <div class="ssd-ok-banner mb-3">
                            <i class="bi bi-info-circle-fill fs-6"></i>
                            <span>No operating room or surgical team scheduling conflicts detected.</span>
                        </div>
                    @endif

                    @if($surgerySchedule->approval_notes)
                        <div class="ssd-notes-box mb-3 py-2 px-3 small">
                            <div class="ssd-detail-label mb-1">Latest Administrative Remarks</div>
                            {{ $surgerySchedule->approval_notes }}
                        </div>
                    @endif

                    @if($surgerySchedule->relationLoaded('approvedBy') && $surgerySchedule->approvedBy)
                        <div class="small mb-3" style="color: var(--ssd-muted);">
                            Reviewed by <strong style="color: var(--ssd-navy);">{{ $surgerySchedule->approvedBy->name }}</strong>
                            @if($surgerySchedule->approved_at) ({{ $surgerySchedule->approved_at->format('M d, Y h:i A') }}) @endif
                        </div>
                    @endif

                    @if($appStatus === 'Approved' && auth()->user()?->hasRole('admin'))
                        <div class="alert alert-success py-2 px-3 small mb-3" style="border-radius: 0.75rem;">
                            <i class="bi bi-check-circle-fill me-1"></i>
                            This OR schedule has been <strong>Approved</strong> and is locked against duplicate approval.
                        </div>
                    @elseif($appStatus === 'Rejected' && auth()->user()?->hasRole('admin'))
                        <div class="alert alert-secondary py-2 px-3 small mb-3" style="border-radius: 0.75rem;">
                            <i class="bi bi-lock me-1"></i>
                            This schedule has been <strong>Rejected</strong>. It cannot be approved until the OR Coordinator edits and resubmits an updated schedule.
                        </div>
                    @endif

                    @can('approve', $surgerySchedule)
                        <form action="{{ route('surgery.schedules.approve', $surgerySchedule) }}" method="POST" class="border-top pt-3 mb-3">
                            @csrf
                            @method('PATCH')
                            <div class="mb-2">
                                <label for="approval_status" class="ssd-detail-label fw-semibold d-block">OR Schedule Approval Decision</label>
                                <select name="approval_status" id="approval_status" class="form-select form-select-sm @error('approval_status') is-invalid @enderror" required>
                                    <option value="Approved" {{ old('approval_status', $appStatus === 'Approved' ? 'Approved' : '') === 'Approved' ? 'selected' : '' }}>Approve Proposed Schedule</option>
                                    <option value="Revision Requested" {{ old('approval_status', $appStatus) === 'Revision Requested' ? 'selected' : '' }}>Request Revision from OR Coordinator</option>
                                    <option value="Rejected" {{ old('approval_status', $appStatus) === 'Rejected' ? 'selected' : '' }}>Reject Proposed Schedule</option>
                                </select>
                                @error('approval_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-2">
                                <label for="approval_notes" class="ssd-detail-label fw-semibold d-block">
                                    Administrative Remarks <span class="fw-normal">(Required for Revision / Rejection)</span>
                                </label>
                                <textarea name="approval_notes" id="approval_notes" rows="2" class="form-control form-control-sm @error('approval_notes') is-invalid @enderror" placeholder="Enter approval remarks, requested revisions, or rejection reason...">{{ old('approval_notes', $surgerySchedule->approval_notes) }}</textarea>
                                @error('approval_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold rounded-pill">
                                <i class="bi bi-check-circle me-1"></i> Save Approval Decision
                            </button>
                        </form>
                    @endcan

                    {{-- Approval History --}}
                    <div class="border-top pt-3">
                        <div class="ssd-detail-label fw-semibold mb-2">Approval History</div>
                        @if(isset($approvalHistory) && $approvalHistory->isNotEmpty())
                            <ul class="list-unstyled mb-0 small">
                                @foreach($approvalHistory as $hist)
                                    <li class="pb-2 mb-2 border-bottom">
                                        <div class="fw-bold" style="color: var(--ssd-navy);">{{ $hist->action }}</div>
                                        <div class="d-flex justify-content-between align-items-center gap-2" style="color: var(--ssd-muted); font-size: 0.76rem;">
                                            <span>By: {{ $hist->user->name ?? 'System' }}</span>
                                            <span>{{ $hist->logged_at ? \Carbon\Carbon::parse($hist->logged_at)->format('M d, Y h:i A') : '' }}</span>
                                        </div>
                                        @if($hist->description)
                                            <div class="mt-1" style="color: var(--ssd-muted); font-size: 0.76rem;">{{ $hist->description }}</div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="small" style="color: var(--ssd-muted);">No administrative approval events recorded yet.</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- 5. Emergency Override Panel (when emergency & not yet approved) --}}
            @can('updateStatus', $surgerySchedule)
                @if($surgerySchedule->isStartableOperationalStatus() && $surgerySchedule->canStartWithEmergencyOverride())
                    <div id="emergency-start-panel" class="p-3 rounded-4 border border-danger bg-danger-subtle">
                        <div class="fw-bold text-danger small mb-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Emergency Procedure Start (Admin Approval Not Yet Recorded)
                        </div>
                        <div class="small text-dark mb-2">
                            Provide the clinical emergency justification below. Approval status remains <strong>{{ $appStatus }}</strong> and this exception will be logged for Admin monitoring.
                        </div>
                        <form action="{{ route('surgery.schedules.start', ['surgerySchedule' => $surgerySchedule->id]) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <div class="mb-2">
                                <label for="emergency_justification" class="form-label small fw-semibold mb-1">
                                    Emergency Justification <span class="text-danger">*</span>
                                </label>
                                <textarea name="emergency_justification"
                                          id="emergency_justification"
                                          rows="2"
                                          class="form-control form-control-sm @error('emergency_justification') is-invalid @enderror"
                                          placeholder="Document clinical urgency requiring immediate start without routine Admin approval..."
                                          required>{{ old('emergency_justification') }}</textarea>
                                @error('emergency_justification')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <button type="submit" class="btn btn-danger btn-sm w-100 fw-semibold rounded-pill">
                                <i class="bi bi-play-circle me-1"></i> Start Emergency Procedure
                            </button>
                        </form>
                    </div>
                @endif
            @endcan

            {{-- 6. Bottom 4-Tile Action Dock (Reference Match) --}}
            <div class="ssd-action-grid">
                <button type="button"
                        class="ssd-action-tile"
                        data-secure-export-trigger="1"
                        data-resource-type="surgery_schedule"
                        data-resource-id="{{ $surgerySchedule->id }}"
                        data-export-format="print"
                        data-export-label="Surgery Schedule — {{ $req->request_no ?? ('Schedule #' . $surgerySchedule->id) }}"
                        data-export-filters="{}">
                    <i class="bi bi-printer"></i>
                    <span>Print<br>Schedule</span>
                </button>

                @can('postpone', $surgerySchedule)
                    <button type="button" class="ssd-action-tile" data-bs-toggle="modal" data-bs-target="#postponeScheduleModal">
                        <i class="bi bi-pause-btn"></i>
                        <span>Postpone /<br>Reschedule</span>
                    </button>
                @endcan

                @can('cancel', $surgerySchedule)
                    <button type="button" class="ssd-action-tile" data-bs-toggle="modal" data-bs-target="#cancelScheduleModal">
                        <i class="bi bi-x-lg"></i>
                        <span>Cancel<br>Schedule</span>
                    </button>
                @endcan

                @can('updateStatus', $surgerySchedule)
                    @if($surgerySchedule->isStartableOperationalStatus())
                        @if($surgerySchedule->canStartDirectly())
                            <form action="{{ route('surgery.schedules.start', ['surgerySchedule' => $surgerySchedule->id]) }}" method="POST" class="m-0">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="ssd-action-tile is-primary" aria-label="Start Procedure (In Progress)">
                                    <i class="bi bi-play-fill"></i>
                                    <span aria-hidden="true">Start<br>Procedure</span>
                                    <span class="visually-hidden">Start Procedure (In Progress)</span>
                                </button>
                            </form>
                        @elseif(!$surgerySchedule->canStartWithEmergencyOverride())
                            @php $blockedLabel = $surgerySchedule->start_blocked_label ?? 'Awaiting Admin Approval'; @endphp
                            <button type="button" class="ssd-action-tile is-disabled" disabled title="{{ $blockedLabel }}">
                                <i class="bi bi-lock-fill"></i>
                                <span>{{ $blockedLabel }}</span>
                            </button>
                        @endif
                    @elseif($surgerySchedule->status === 'In Progress')
                        <form action="{{ route('surgery.schedules.complete', ['surgerySchedule' => $surgerySchedule->id]) }}" method="POST" class="m-0">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="ssd-action-tile is-success">
                                <i class="bi bi-check-circle-fill"></i>
                                <span>Mark<br>Completed</span>
                            </button>
                        </form>
                    @endif
                @endcan
            </div>

            {{-- Secondary Utility Row (Report Delay / Edit Schedule) --}}
            @if(auth()->user()->can('reportDelay', $surgerySchedule) || auth()->user()->can('update', $surgerySchedule))
                <div class="d-flex flex-wrap gap-2">
                    @can('reportDelay', $surgerySchedule)
                        <button type="button" class="btn btn-sm btn-outline-warning text-dark flex-grow-1 fw-semibold rounded-pill" data-bs-toggle="modal" data-bs-target="#reportDelayModal">
                            <i class="bi bi-hourglass-split me-1"></i> Report Delay
                        </button>
                    @endcan
                    @can('update', $surgerySchedule)
                        <a href="{{ route('surgery.schedules.edit', ['surgerySchedule' => $surgerySchedule->id]) }}" class="btn btn-sm btn-outline-primary flex-grow-1 fw-semibold rounded-pill">
                            <i class="bi bi-pencil me-1"></i> Edit Schedule Details
                        </a>
                    @endcan
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Report Delay Modal (Authorized SORS Staff Only) --}}
@can('reportDelay', $surgerySchedule)
<div class="modal fade" id="reportDelayModal" tabindex="-1" aria-labelledby="reportDelayModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 1rem;">
            <form action="{{ route('surgery.schedules.delay', $surgerySchedule) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="reportDelayModalLabel">
                        <i class="bi bi-hourglass-split text-warning me-1"></i>Report Surgery Delay ({{ $surgerySchedule->schedule_no }})
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border small mb-3">
                        Original approved schedule (<strong>{{ $surgerySchedule->scheduled_at?->format('M d, Y h:i A') }}</strong>) and Admin approval status (<strong>{{ $appStatus }}</strong>) will remain preserved.
                    </div>
                    <div class="mb-3">
                        <label for="revised_expected_start" class="form-label small fw-semibold">
                            Revised Expected Start Date &amp; Time <span class="text-danger">*</span>
                        </label>
                        <input type="datetime-local"
                               name="revised_expected_start"
                               id="revised_expected_start"
                               class="form-control form-control-sm @error('revised_expected_start') is-invalid @enderror"
                               value="{{ old('revised_expected_start', ($surgerySchedule->latest_expected_start ?? $surgerySchedule->scheduled_at)?->copy()->addMinutes(30)->format('Y-m-d\TH:i')) }}"
                               required>
                        @error('revised_expected_start')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-2">
                        <label for="delay_reason" class="form-label small fw-semibold">
                            Delay Reason <span class="text-danger">*</span>
                        </label>
                        <textarea name="delay_reason"
                                  id="delay_reason"
                                  rows="3"
                                  minlength="5"
                                  maxlength="2000"
                                  class="form-control form-control-sm @error('delay_reason') is-invalid @enderror"
                                  placeholder="e.g. Previous procedure exceeded duration, anesthesia preparation in progress..."
                                  required>{{ old('delay_reason') }}</textarea>
                        @error('delay_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-warning text-dark fw-semibold">
                        <i class="bi bi-hourglass-split me-1"></i>Submit Delay Report
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

{{-- Postpone / Reschedule Modal (OR Coordinator Only) --}}
@can('postpone', $surgerySchedule)
<div class="modal fade" id="postponeScheduleModal" tabindex="-1" aria-labelledby="postponeScheduleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius: 1rem;">
            <form action="{{ route('surgery.schedules.postpone', $surgerySchedule) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="postponeScheduleModalLabel">
                        <i class="bi bi-calendar-event text-primary me-1"></i>Postpone &amp; Propose Replacement Schedule
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info small mb-3">
                        The original schedule (<strong>{{ $surgerySchedule->schedule_no }}</strong>) and its approval history will be preserved as <strong>Postponed</strong>. The replacement schedule will start with <strong>Pending Approval</strong> for Hospital Admin review, and the Doctor's clinical request will remain active.
                    </div>
                    <div class="mb-3">
                        <label for="postponement_reason" class="form-label small fw-semibold">
                            Postponement Reason <span class="text-danger">*</span>
                        </label>
                        <textarea name="postponement_reason"
                                  id="postponement_reason"
                                  rows="2"
                                  minlength="5"
                                  maxlength="2000"
                                  class="form-control form-control-sm @error('postponement_reason') is-invalid @enderror"
                                  placeholder="Explain why the operation must be moved to another date/time..."
                                  required>{{ old('postponement_reason') }}</textarea>
                        @error('postponement_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="postpone_scheduled_at" class="form-label small fw-semibold">
                                Proposed New Date &amp; Time <span class="text-danger">*</span>
                            </label>
                            <input type="datetime-local"
                                   name="scheduled_at"
                                   id="postpone_scheduled_at"
                                   class="form-control form-control-sm @error('scheduled_at') is-invalid @enderror"
                                   value="{{ old('scheduled_at', now()->addDays(2)->setTime(9, 0)->format('Y-m-d\TH:i')) }}"
                                   required>
                            @error('scheduled_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="postpone_duration_minutes" class="form-label small fw-semibold">
                                Duration (Minutes) <span class="text-danger">*</span>
                            </label>
                            <input type="number"
                                   name="duration_minutes"
                                   id="postpone_duration_minutes"
                                   class="form-control form-control-sm @error('duration_minutes') is-invalid @enderror"
                                   min="15"
                                   max="720"
                                   value="{{ old('duration_minutes', $surgerySchedule->duration_minutes ?? 60) }}"
                                   required>
                            @error('duration_minutes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="postpone_operating_room_id" class="form-label small fw-semibold">
                                Operating Room <span class="text-danger">*</span>
                            </label>
                            <select name="operating_room_id" id="postpone_operating_room_id" class="form-select form-select-sm @error('operating_room_id') is-invalid @enderror" required>
                                @foreach(($operatingRooms ?? collect()) as $room)
                                    <option value="{{ $room->id }}" {{ old('operating_room_id', $surgerySchedule->operating_room_id) == $room->id ? 'selected' : '' }}>
                                        {{ $room->name }} ({{ $room->status }})
                                    </option>
                                @endforeach
                            </select>
                            @error('operating_room_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="postpone_surgical_team_id" class="form-label small fw-semibold">
                                Surgical Team
                            </label>
                            <select name="surgical_team_id" id="postpone_surgical_team_id" class="form-select form-select-sm @error('surgical_team_id') is-invalid @enderror">
                                <option value="">-- Retain Current / Unassigned --</option>
                                @foreach(($surgicalTeams ?? collect()) as $tm)
                                    <option value="{{ $tm->id }}" {{ old('surgical_team_id', $surgerySchedule->surgical_team_id) == $tm->id ? 'selected' : '' }}>
                                        {{ $tm->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('surgical_team_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div>
                        <label for="postpone_notes" class="form-label small fw-semibold">Additional Notes (Optional)</label>
                        <textarea name="notes" id="postpone_notes" rows="2" class="form-control form-control-sm" placeholder="Optional scheduling notes for Admin review...">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold">
                        <i class="bi bi-send me-1"></i>Postpone &amp; Submit Replacement for Approval
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

{{-- Cancel OR Schedule Modal (OR Coordinator Only) --}}
@can('cancel', $surgerySchedule)
<div class="modal fade" id="cancelScheduleModal" tabindex="-1" aria-labelledby="cancelScheduleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 1rem;">
            <form action="{{ route('surgery.schedules.cancel', $surgerySchedule) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-danger" id="cancelScheduleModalLabel">
                        <i class="bi bi-x-octagon me-1"></i>Cancel OR Schedule ({{ $surgerySchedule->schedule_no }})
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border small mb-3">
                        @if($req && $req->status === 'Cancelled')
                            The Doctor has already clinically cancelled surgery request <strong>{{ $req->request_no }}</strong>. Cancelling this OR schedule releases the operating room reservation while preserving the full audit record.
                        @else
                            Cancelling this OR schedule releases the operating room reservation while preserving the original audit record. The Doctor's clinical surgery request will remain <strong>Accepted</strong> so SORS Staff can propose a replacement OR schedule later without requiring a new Doctor request.
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="schedule_cancellation_reason" class="form-label small fw-semibold">
                            Cancellation Reason <span class="text-danger">*</span>
                        </label>
                        <textarea name="cancellation_reason"
                                  id="schedule_cancellation_reason"
                                  rows="3"
                                  minlength="5"
                                  maxlength="2000"
                                  class="form-control form-control-sm @error('cancellation_reason') is-invalid @enderror"
                                  placeholder="Explain why this OR schedule is being cancelled (minimum 5 characters)..."
                                  required>{{ old('cancellation_reason') }}</textarea>
                        @error('cancellation_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-check small">
                        <input class="form-check-input" type="checkbox" id="confirmCancelScheduleCheck" required>
                        <label class="form-check-label" for="confirmCancelScheduleCheck">
                            I confirm cancelling OR schedule <strong>{{ $surgerySchedule->schedule_no }}</strong> and releasing the OR reservation.
                        </label>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-semibold">
                        <i class="bi bi-x-circle me-1"></i>Confirm Schedule Cancellation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection
