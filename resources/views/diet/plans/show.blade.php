@extends('layouts.app')
@section('title', 'Diet Plan Details')
@section('page-title', 'Diet Plan: ' . $dietPlan->plan_no)
@section('breadcrumb')
    @if(auth()->user()->can('viewAny', \App\Models\DietPlan::class))
        <li class="breadcrumb-item"><a href="{{ route('diet.plans.index') }}">Diet Plans</a></li>
    @else
        <li class="breadcrumb-item"><a href="{{ route('doctor.dashboard') }}">Dashboard</a></li>
    @endif
    <li class="breadcrumb-item active">{{ $dietPlan->plan_no }}</li>
@endsection

@push('styles')
<style>
    .dnms-meal-table {
        width: 100%;
        table-layout: fixed;
        margin-bottom: 0;
    }
    .dnms-meal-table thead th {
        font-size: 0.7rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        padding: 0.55rem 0.75rem;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .dnms-meal-table tbody td {
        padding: 0.6rem 0.75rem;
        vertical-align: middle;
        font-size: 0.84rem;
        border-bottom: 1px solid #f1f5f9;
        word-wrap: break-word;
    }
    .dnms-meal-table tbody tr.dnms-meal-detail-row td {
        padding: 0;
        border-bottom: 1px solid #e2e8f0;
        background-color: #f8fafc;
    }
    .dnms-meal-detail-btn {
        font-size: 0.72rem;
        padding: 0.1rem 0.4rem;
        line-height: 1.3;
    }
    html[data-theme="dark"] .dnms-meal-table tbody tr.dnms-meal-detail-row td {
        background-color: rgba(31, 41, 55, 0.55);
        border-color: #374151;
    }
</style>
@endpush

@section('content')
@php
    $nutri = $nutritionalAnalysis ?? $dietPlan->nutritional_analysis;
    $freq  = $mealFrequencyCheck ?? $dietPlan->analyzeMealFrequencyConsistency();

    $proteinKcal    = $nutri['protein_kcal'];
    $carbKcal       = $nutri['carb_kcal'];
    $fatKcal        = $nutri['fat_kcal'];
    $totalMacroKcal = $nutri['macro_total_kcal'];
    $proteinPct     = $nutri['protein_pct'];
    $carbPct        = $nutri['carb_pct'];
    $fatPct         = $nutri['fat_pct'];

    $effectiveStatus = $dietPlan->effective_status;
    $isExpired       = $dietPlan->isExpired();

    $planAllergies    = $dietPlan->dietRequest?->all_allergies ?? [];
    $planIntolerances = $dietPlan->dietRequest?->normalized_intolerances ?? [];
    $planRestrictions = $dietPlan->dietRequest?->normalized_restrictions ?? [];
    $planTexture      = $dietPlan->dietRequest?->food_texture;
    $planFluidLimit   = $dietPlan->dietRequest?->fluid_restriction_ml;

    $totalMealsCount    = $dietPlan->mealSchedules->count();
    $heldMealsCount     = $dietPlan->mealSchedules->filter(fn ($m) => $m->isHeldForNpo())->count();
    $distinctDatesCount = $dietPlan->mealSchedules->pluck('meal_date')->filter()->map(fn ($d) => $d->format('Y-m-d'))->unique()->count();

    $coordinationHistory = $dietPlan->coordinationLogs->isNotEmpty()
        ? $dietPlan->coordinationLogs
        : ($dietPlan->dietRequest?->coordinationLogs ?? collect());
    $allAssessments = $dietPlan->dietRequest?->nutritionAssessments->isNotEmpty()
        ? $dietPlan->dietRequest->nutritionAssessments
        : $dietPlan->nutritionAssessments;

    $minDateAttr = $dietPlan->start_date?->format('Y-m-d');
    $maxDateAttr = $dietPlan->end_date?->format('Y-m-d');
    $defaultEntryDate = now()->toDateString();
    if ($maxDateAttr && $defaultEntryDate > $maxDateAttr) {
        $defaultEntryDate = $maxDateAttr;
    } elseif ($minDateAttr && $defaultEntryDate < $minDateAttr) {
        $defaultEntryDate = $minDateAttr;
    }
@endphp

<div class="row g-3">
    {{-- Top Clinical Alerts (NPO / Expired / Validation) --}}
    @if(!empty($patientHasActiveNpo))
        <div class="col-12">
            <div class="alert alert-danger d-flex align-items-center mb-0 small">
                <i class="bi bi-shield-exclamation fs-5 me-2"></i>
                <div>
                    <strong>Active NPO (Nothing by Mouth) Restriction:</strong> This patient currently has an active NPO clinical order. Ordinary meal activation and meal scheduling are blocked, and existing non-served meals are held until the ordering Doctor discontinues NPO and a new or updated clinical diet order is reviewed.
                </div>
            </div>
        </div>
    @endif

    @if($isExpired)
        <div class="col-12">
            <div class="alert alert-warning border-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-0 small">
                <div>
                    <i class="bi bi-calendar-x-fill me-2 text-danger"></i>
                    <strong>Diet Plan Expired:</strong> Effective end date ({{ $dietPlan->end_date?->format('M d, Y') }}) has passed. Adding meals, follow-up assessments, or dietary coordination updates is disabled until an authorized Dietitian extends or revises the effective period. Historical records remain preserved.
                </div>
                @can('extend', $dietPlan)
                    <button type="button" class="btn btn-sm btn-warning fw-semibold text-dark" data-bs-toggle="modal" data-bs-target="#extendPlanModal">
                        <i class="bi bi-calendar-plus me-1"></i>Extend Effective Dates
                    </button>
                @endcan
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="col-12">
            <div class="alert alert-danger mb-0 small">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle me-1"></i>Please review the following validation issue(s):</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════════
         LEFT COLUMN — MAIN CLINICAL WORKSPACE
    ════════════════════════════════════════════════════════════════ --}}
    <div class="col-lg-8">

        {{-- 1. DIET PLAN INFORMATION --}}
        <div class="card mb-3" id="diet-plan-information">
            <div class="card-header py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold"><i class="bi bi-person-badge me-2 text-primary"></i>Diet Plan Information</span>
                <span class="badge bg-{{ $dietPlan->statusBadge }}">{{ $effectiveStatus }}</span>
            </div>
            <div class="card-body py-3 px-3 small">
                <div class="row g-3">
                    <div class="col-sm-6 col-md-4">
                        <span class="text-muted d-block">Assigned Patient</span>
                        <div class="fw-bold text-primary">
                            {{ $dietPlan->dietRequest->patient->last_name ?? '—' }}, {{ $dietPlan->dietRequest->patient->first_name ?? '' }}
                        </div>
                        <div class="text-muted font-monospace" style="font-size: 0.76rem;">
                            {{ $dietPlan->dietRequest->patient->patient_no ?? '—' }}
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <span class="text-muted d-block">Prescribed Diet Type</span>
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle mt-1">
                            {{ $dietPlan->dietRequest->diet_type ?? '—' }}
                        </span>
                        @if($dietPlan->dietRequest?->ward_room_bed)
                            <div class="text-muted mt-1" style="font-size: 0.75rem;">{{ $dietPlan->dietRequest->ward_room_bed }}</div>
                        @endif
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <span class="text-muted d-block">Effective Period</span>
                        <div class="fw-semibold text-dark">
                            {{ $dietPlan->start_date?->format('M d, Y') ?? '—' }}
                            &ndash;
                            {{ $dietPlan->end_date ? $dietPlan->end_date->format('M d, Y') : 'Ongoing' }}
                        </div>
                        @if($dietPlan->original_start_date || $dietPlan->original_end_date)
                            <div class="text-muted" style="font-size: 0.73rem;">
                                Original: {{ ($dietPlan->original_start_date ?? $dietPlan->start_date)?->format('M d, Y') ?? '—' }}
                                &ndash;
                                {{ $dietPlan->original_end_date ? $dietPlan->original_end_date->format('M d, Y') : 'Ongoing' }}
                            </div>
                        @endif
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <span class="text-muted d-block">Created By</span>
                        <div class="fw-semibold">{{ $dietPlan->createdBy->name ?? ($dietPlan->dietitian->name ?? '—') }}</div>
                        @if($dietPlan->activated_at)
                            <div class="text-muted" style="font-size: 0.73rem;">Activated {{ $dietPlan->activated_at->format('M d, Y h:i A') }}</div>
                        @endif
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <span class="text-muted d-block">Clinical Order &amp; Physician</span>
                        <div class="fw-semibold">
                            <a href="{{ route('diet.requests.show', $dietPlan->diet_request_id) }}" class="text-decoration-none font-monospace">{{ $dietPlan->dietRequest->request_no ?? '—' }}</a>
                        </div>
                        <div class="text-muted" style="font-size: 0.74rem;">{{ $dietPlan->dietRequest->doctor->name ?? '—' }}</div>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <span class="text-muted d-block">Revision / History</span>
                        @if($dietPlan->extendedBy)
                            <div class="text-dark">Extended by {{ $dietPlan->extendedBy->name }}</div>
                            <div class="text-muted" style="font-size: 0.73rem;">{{ $dietPlan->extended_at?->format('M d, Y h:i A') }}</div>
                        @elseif($dietPlan->updatedBy)
                            <div class="text-dark">Updated by {{ $dietPlan->updatedBy->name }}</div>
                            <div class="text-muted" style="font-size: 0.73rem;">{{ $dietPlan->updated_at?->format('M d, Y h:i A') }}</div>
                        @else
                            <span class="text-muted">Initial version</span>
                        @endif
                    </div>
                </div>

                @if($dietPlan->extension_reason)
                    <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.78rem;">
                        <strong>Extension Reason:</strong> {{ $dietPlan->extension_reason }}
                    </div>
                @endif

                @if($dietPlan->supersedesPlan || $dietPlan->supersededBy || $dietPlan->completedBy)
                    <div class="mt-2 pt-2 border-top d-flex flex-wrap gap-3" style="font-size: 0.78rem;">
                        @if($dietPlan->supersedesPlan)
                            <span>Supersedes: <a href="{{ route('diet.plans.show', $dietPlan->supersedesPlan) }}" class="fw-semibold">{{ $dietPlan->supersedesPlan->plan_no }}</a></span>
                        @endif
                        @if($dietPlan->supersededBy)
                            <span>Superseded By: <a href="{{ route('diet.plans.show', $dietPlan->supersededBy) }}" class="fw-semibold">{{ $dietPlan->supersededBy->plan_no }}</a></span>
                        @endif
                        @if($dietPlan->completedBy)
                            <span class="text-success">Completed by {{ $dietPlan->completedBy->name }} ({{ $dietPlan->completed_at?->format('M d, Y h:i A') }})</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- 2. THERAPEUTIC PLAN INSTRUCTIONS --}}
        <div class="card mb-3" id="therapeutic-plan-instructions">
            <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-file-earmark-medical me-2 text-primary"></i>Therapeutic Plan Instructions</span>
                @can('update', $dietPlan)
                    <a href="{{ route('diet.plans.edit', $dietPlan) }}" class="btn btn-xs btn-outline-secondary">
                        <i class="bi bi-pencil me-1"></i>Edit Instructions
                    </a>
                @endcan
            </div>
            <div class="card-body">
                @if(!empty($freq['has_inconsistency']))
                    <div class="alert alert-warning border-warning mb-3 small" id="meal-frequency-warning">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-bold text-warning-emphasis mb-1">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>Meal Frequency Consistency Notice
                                </div>
                                <ul class="mb-1 ps-3">
                                    @foreach($freq['messages'] as $msg)
                                        <li>{{ $msg }}</li>
                                    @endforeach
                                </ul>
                                <div class="text-muted">Review the therapeutic instructions or adjust the prescribed meal schedule below. No meals were automatically modified.</div>
                            </div>
                            @can('update', $dietPlan)
                                <a href="{{ route('diet.plans.edit', $dietPlan) }}" class="btn btn-xs btn-outline-dark text-nowrap">Revise Instructions</a>
                            @endcan
                        </div>
                    </div>
                @endif

                <div class="mb-3">
                    <h6 class="fw-bold text-secondary small text-uppercase mb-1">Instructions &amp; Meal Guidelines</h6>
                    <div class="p-3 rounded bg-light border-start border-primary border-4 small" style="white-space: pre-line;">{{ $dietPlan->plan_details }}</div>
                </div>

                @if($dietPlan->portion_guidelines || $dietPlan->preparation_instructions)
                    <div class="row g-3 mb-3">
                        @if($dietPlan->portion_guidelines)
                            <div class="col-md-6">
                                <h6 class="fw-bold text-secondary small text-uppercase mb-1">Portion Guidelines</h6>
                                <div class="p-3 rounded bg-light border small" style="white-space: pre-line;">{{ $dietPlan->portion_guidelines }}</div>
                            </div>
                        @endif
                        @if($dietPlan->preparation_instructions)
                            <div class="col-md-6">
                                <h6 class="fw-bold text-secondary small text-uppercase mb-1">Special Preparation Instructions</h6>
                                <div class="p-3 rounded bg-light border small" style="white-space: pre-line;">{{ $dietPlan->preparation_instructions }}</div>
                            </div>
                        @endif
                    </div>
                @endif

                @if($dietPlan->assessment_notes)
                    <div class="mb-3" id="nutrition-assessment">
                        <h6 class="fw-bold text-secondary small text-uppercase mb-1">Initial Clinical Summary Notes</h6>
                        <div class="p-3 rounded bg-light border-start border-success border-4 small" style="white-space: pre-line;">{{ $dietPlan->assessment_notes }}</div>
                    </div>
                @endif

                @if($dietPlan->discontinued_reason)
                    <div class="alert alert-warning mb-3 small">
                        <strong>{{ $effectiveStatus }} Reason:</strong> {{ $dietPlan->discontinued_reason }}
                        @if($dietPlan->discontinuedBy)
                            <div class="text-muted mt-1">By {{ $dietPlan->discontinuedBy->name }} on {{ $dietPlan->discontinued_at?->format('M d, Y h:i A') }}</div>
                        @endif
                    </div>
                @endif

                @if($dietPlan->notes)
                    <div class="mb-0">
                        <h6 class="fw-bold text-secondary small text-uppercase mb-1">Additional Plan Notes</h6>
                        <div class="p-3 rounded bg-light border-start border-secondary border-4 small" style="white-space: pre-line;">{{ $dietPlan->notes }}</div>
                    </div>
                @endif
            </div>
        </div>

        {{-- 3. CLINICAL DIETARY RESTRICTIONS --}}
        <div class="card mb-3" id="clinical-dietary-restrictions">
            <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-shield-check me-2 text-danger"></i>Clinical Dietary Restrictions</span>
                <span class="text-muted" style="font-size: 0.74rem;">From Doctor Order {{ $dietPlan->dietRequest->request_no ?? '' }}</span>
            </div>
            <div class="card-body py-2 px-3 small">
                @if(!empty($planAllergies) || !empty($planIntolerances) || !empty($planRestrictions) || $planTexture || $planFluidLimit)
                    <div class="d-flex flex-wrap align-items-center gap-2 py-1">
                        @foreach($planAllergies as $allergy)
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-semibold">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>Allergy: {{ $allergy }}
                            </span>
                        @endforeach
                        @foreach($planIntolerances as $intolerance)
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-medium">
                                Intolerance: {{ $intolerance }}
                            </span>
                        @endforeach
                        @foreach($planRestrictions as $restriction)
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-medium">
                                Restriction: {{ $restriction }}
                            </span>
                        @endforeach
                        @if($planTexture)
                            <span class="badge bg-light text-dark border fw-normal">Texture: {{ $planTexture }}</span>
                        @endif
                        @if($planFluidLimit)
                            <span class="badge bg-light text-dark border fw-normal">Fluid Limit: {{ number_format($planFluidLimit) }} mL/24h</span>
                        @endif
                    </div>
                @else
                    <div class="text-muted py-1">No food allergies, intolerances, or specific texture/fluid restrictions documented on the linked clinical order.</div>
                @endif
            </div>
        </div>

        {{-- 4. PRESCRIBED MEAL SCHEDULE (Clinically prescribed meals only — no Served/Scheduled delivery tracking) --}}
        <div class="card mb-3" id="prescribed-meal-schedule">
            <div class="card-header py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-semibold"><i class="bi bi-calendar-check me-1 text-primary"></i>Prescribed Meal Schedule</span>
                    <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle fw-semibold" style="font-size: 0.72rem;">
                        {{ $totalMealsCount }} {{ $totalMealsCount === 1 ? 'Meal' : 'Meals' }}
                    </span>
                </div>
                @if($heldMealsCount > 0)
                    <span class="badge bg-danger" style="font-size: 0.72rem;">
                        <i class="bi bi-shield-exclamation me-1"></i>{{ $heldMealsCount }} Held (NPO)
                    </span>
                @endif
            </div>

            <div class="card-body p-0">
                @if($dietPlan->mealSchedules->isNotEmpty())
                    {{-- Desktop Compact 4-Column Clinical Schedule Table --}}
                    <div class="d-none d-md-block">
                        <table class="table table-hover align-middle dnms-meal-table">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 18%;">Time</th>
                                    <th style="width: 22%;">Meal</th>
                                    <th style="width: 45%;">Prescribed Food</th>
                                    <th style="width: 15%;" class="text-end">Calories</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($dietPlan->mealSchedules as $schedule)
                                    @php
                                        $formattedTime = $schedule->scheduled_date_time?->format('h:i A');
                                        $customPortion = filled($schedule->portion_size)
                                            && ! in_array(strtolower(trim((string) $schedule->portion_size)), ['standard', 'standard portion'], true)
                                            ? trim((string) $schedule->portion_size)
                                            : null;

                                        $hasExtraDetails = filled($schedule->preparation_instructions)
                                            || filled($schedule->notes)
                                            || ($schedule->isHeldForNpo() && filled($schedule->delivery_notes));

                                        $detailCollapseId = 'mealDetail-' . $schedule->id;
                                    @endphp
                                    <tr class="{{ $schedule->isHeldForNpo() ? 'table-danger-subtle' : '' }}">
                                        <td class="text-nowrap">
                                            <div class="fw-semibold text-dark">{{ $formattedTime ?: '—' }}</div>
                                            @if($schedule->meal_date)
                                                <div class="text-muted" style="font-size: 0.72rem;">{{ $schedule->meal_date->format('M d, Y') }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $schedule->meal_type }}</div>
                                            @if($schedule->isHeldForNpo())
                                                <span class="badge bg-danger mt-1" style="font-size: 0.66rem;">Held (NPO)</span>
                                            @endif
                                            @if($hasExtraDetails)
                                                <div>
                                                    <button type="button"
                                                            class="btn btn-link text-decoration-none text-muted p-0 dnms-meal-detail-btn"
                                                            data-bs-toggle="collapse"
                                                            data-bs-target="#{{ $detailCollapseId }}"
                                                            aria-expanded="false"
                                                            aria-controls="{{ $detailCollapseId }}">
                                                        <i class="bi bi-info-circle me-1"></i>Details
                                                    </button>
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="text-dark fw-medium">{{ $schedule->menu }}</div>
                                            @if($customPortion)
                                                <div class="text-muted" style="font-size: 0.74rem;">Portion: {{ $customPortion }}</div>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            @if($schedule->calories)
                                                <span class="fw-semibold text-success">{{ number_format((int) $schedule->calories) }}</span>
                                                <span class="text-muted" style="font-size: 0.74rem;">kcal</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                    </tr>

                                    @if($hasExtraDetails)
                                        <tr class="dnms-meal-detail-row">
                                            <td colspan="4">
                                                <div class="collapse" id="{{ $detailCollapseId }}">
                                                    <div class="px-3 py-2 d-flex flex-wrap gap-3" style="font-size: 0.78rem;">
                                                        @if($schedule->preparation_instructions)
                                                            <div><span class="text-muted">Prep Instructions:</span> <span class="text-dark">{{ $schedule->preparation_instructions }}</span></div>
                                                        @endif
                                                        @if($schedule->notes)
                                                            <div><span class="text-muted">Clinical Notes:</span> <span class="text-dark">{{ $schedule->notes }}</span></div>
                                                        @endif
                                                        @if($schedule->isHeldForNpo() && $schedule->delivery_notes)
                                                            <div class="text-danger"><i class="bi bi-shield-exclamation me-1"></i>{{ $schedule->delivery_notes }}</div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Compact Stacked Meal Cards --}}
                    <div class="d-md-none list-group list-group-flush">
                        @foreach($dietPlan->mealSchedules as $schedule)
                            @php
                                $formattedTime = $schedule->scheduled_date_time?->format('h:i A');
                                $customPortion = filled($schedule->portion_size)
                                    && ! in_array(strtolower(trim((string) $schedule->portion_size)), ['standard', 'standard portion'], true)
                                    ? trim((string) $schedule->portion_size)
                                    : null;
                                $hasExtraDetails = filled($schedule->preparation_instructions)
                                    || filled($schedule->notes)
                                    || ($schedule->isHeldForNpo() && filled($schedule->delivery_notes));
                                $mobileDetailId  = 'mealDetailMob-' . $schedule->id;
                            @endphp
                            <div class="list-group-item px-3 py-2">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div>
                                        <span class="fw-semibold text-dark small">{{ $schedule->meal_type }}</span>
                                        <span class="text-muted ms-1" style="font-size: 0.74rem;">
                                            &middot; {{ $formattedTime ?: '—' }}@if($schedule->meal_date) ({{ $schedule->meal_date->format('M d') }})@endif
                                        </span>
                                    </div>
                                    <div class="text-nowrap small">
                                        @if($schedule->isHeldForNpo())
                                            <span class="badge bg-danger me-1">Held (NPO)</span>
                                        @endif
                                        @if($schedule->calories)
                                            <span class="fw-semibold text-success">{{ number_format((int) $schedule->calories) }} kcal</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="small text-dark">{{ $schedule->menu }}</div>
                                @if($customPortion)
                                    <div class="text-muted" style="font-size: 0.74rem;">Portion: {{ $customPortion }}</div>
                                @endif
                                @if($hasExtraDetails)
                                    <div class="mt-1">
                                        <button type="button"
                                                class="btn btn-link text-decoration-none text-muted p-0 dnms-meal-detail-btn"
                                                data-bs-toggle="collapse"
                                                data-bs-target="#{{ $mobileDetailId }}"
                                                aria-expanded="false">
                                            <i class="bi bi-info-circle me-1"></i>View Details
                                        </button>
                                        <div class="collapse mt-1" id="{{ $mobileDetailId }}">
                                            <div class="p-2 rounded bg-light border small" style="font-size: 0.76rem;">
                                                @if($schedule->preparation_instructions)
                                                    <div><strong>Prep:</strong> {{ $schedule->preparation_instructions }}</div>
                                                @endif
                                                @if($schedule->notes)
                                                    <div><strong>Notes:</strong> {{ $schedule->notes }}</div>
                                                @endif
                                                @if($schedule->isHeldForNpo() && $schedule->delivery_notes)
                                                    <div class="text-danger">{{ $schedule->delivery_notes }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-4 text-center text-muted small">
                        <i class="bi bi-calendar-x fs-3 d-block mb-1"></i>
                        No prescribed meals recorded yet.
                    </div>
                @endif

                @can('scheduleMeals', $dietPlan)
                    <div class="p-3 border-top bg-light">
                        <h6 class="fw-bold small text-uppercase text-muted mb-2"><i class="bi bi-plus-circle me-1"></i>Add Meal to Prescribed Schedule</h6>
                        <form method="POST" action="{{ route('diet.plans.meals.store', $dietPlan) }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-md-2">
                                <label class="form-label small mb-1">Meal Date</label>
                                <input type="date"
                                       name="meal_date"
                                       class="form-control form-control-sm @error('meal_date') is-invalid @enderror"
                                       value="{{ old('meal_date', $defaultEntryDate) }}"
                                       @if($minDateAttr) min="{{ $minDateAttr }}" @endif
                                       @if($maxDateAttr) max="{{ $maxDateAttr }}" @endif
                                       required>
                                @error('meal_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small mb-1">Scheduled Time</label>
                                <input type="time" name="scheduled_time" class="form-control form-control-sm" value="{{ old('scheduled_time', '07:30') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small mb-1">Meal Type</label>
                                <select name="meal_type" class="form-select form-select-sm" required>
                                    @foreach(\App\Models\MealSchedule::MEAL_TYPES as $mt)
                                        <option value="{{ $mt }}" {{ old('meal_type') === $mt ? 'selected' : '' }}>{{ $mt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Prescribed Meal Composition</label>
                                <input type="text" name="menu" class="form-control form-control-sm @error('menu') is-invalid @enderror" value="{{ old('menu') }}" placeholder="e.g. Low-sodium grilled fish & steamed vegetables" required>
                                @error('menu')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small mb-1">Portion / kcal</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="portion_size" class="form-control" value="{{ old('portion_size') }}" placeholder="Portion">
                                    <input type="number" name="calories" class="form-control" min="0" max="5000" value="{{ old('calories') }}" placeholder="kcal">
                                </div>
                            </div>
                            <div class="col-md-1">
                                <button type="submit" class="btn btn-sm btn-primary w-100">Add</button>
                            </div>
                            <div class="col-md-12">
                                <input type="text" name="preparation_instructions" class="form-control form-control-sm" value="{{ old('preparation_instructions') }}" placeholder="Optional special preparation instructions (e.g. steamed only, no added salt, soft texture, strict allergen avoidance)">
                            </div>
                        </form>
                    </div>
                @endcan
            </div>
        </div>

        {{-- 5. DIETARY COORDINATION (Dietitian-owned documentation & food service endorsement) --}}
        <div class="card mb-3" id="dietary-coordination">
            <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-clipboard2-check me-2 text-primary"></i>Dietary Coordination</span>
                @if($dietPlan->coordination_status)
                    <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $dietPlan->coordination_status }}</span>
                @else
                    <span class="badge bg-light text-muted border">Not Yet Coordinated</span>
                @endif
            </div>
            <div class="card-body">
                <p class="text-muted mb-3" style="font-size: 0.78rem;">
                    <i class="bi bi-info-circle me-1"></i>Dietitian documentation of communication and endorsement with hospital food service. Coordination logs do not represent proof of physical meal preparation, dispatch, delivery, or patient consumption.
                </p>

                @if(!empty($planAllergies) || !empty($planRestrictions))
                    <div class="p-2 px-3 rounded bg-light border mb-3 small">
                        <span class="fw-semibold text-secondary me-2">Active Restriction Reminders:</span>
                        @if(!empty($planAllergies))
                            <span class="text-danger fw-semibold me-2">Allergies: {{ implode(', ', $planAllergies) }}</span>
                        @endif
                        @if(!empty($planRestrictions))
                            <span class="text-dark">Restrictions: {{ implode(', ', $planRestrictions) }}</span>
                        @endif
                    </div>
                @endif

                @if($dietPlan->last_coordinated_at)
                    <div class="p-3 rounded bg-light border mb-3 small">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold text-dark">Latest Update: {{ $dietPlan->coordination_status }}</span>
                            <span class="text-muted">{{ $dietPlan->last_coordinated_at->format('M d, Y h:i A') }}</span>
                        </div>
                        <div class="text-dark">{{ $dietPlan->coordination_notes }}</div>
                        @if($dietPlan->lastCoordinatedBy)
                            <div class="text-muted mt-1">Documented by {{ $dietPlan->lastCoordinatedBy->name }}</div>
                        @endif
                    </div>
                @endif

                @if($coordinationHistory->isNotEmpty())
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">Coordination History</h6>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Effective / Logged</th>
                                    <th>Status</th>
                                    <th>Communication &amp; Special Instructions</th>
                                    <th>Documented By</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($coordinationHistory as $coord)
                                    <tr>
                                        <td class="text-nowrap text-muted">
                                            <div class="text-dark fw-medium">{{ ($coord->effective_at ?? $coord->coordinated_at)?->format('M d, Y h:i A') ?? '—' }}</div>
                                            @if($coord->coordinated_at && $coord->effective_at && $coord->coordinated_at->ne($coord->effective_at))
                                                <div style="font-size: 0.7rem;">Logged {{ $coord->coordinated_at->format('M d, h:i A') }}</div>
                                            @endif
                                        </td>
                                        <td><span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">{{ $coord->coordination_status }}</span></td>
                                        <td>
                                            <div>{{ $coord->food_service_notes }}</div>
                                            @if($coord->special_instructions_summary)
                                                <small class="text-muted">Special: {{ $coord->special_instructions_summary }}</small>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">{{ $coord->dietitian->name ?? 'Dietitian' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted small mb-3">No dietary coordination updates documented for this diet plan yet.</p>
                @endif

                @can('coordinate', $dietPlan)
                    <div class="border-top pt-3">
                        <h6 class="fw-bold small text-uppercase text-muted mb-2"><i class="bi bi-send-check me-1"></i>Record Dietary Coordination Update</h6>
                        <form method="POST" action="{{ route('diet.plans.coordination.store', $dietPlan) }}" class="row g-2 small">
                            @csrf
                            <div class="col-md-5">
                                <label class="form-label fw-semibold mb-1">Coordination Status</label>
                                <select name="coordination_status" class="form-select form-select-sm" required>
                                    @foreach(\App\Models\DietaryCoordinationLog::STATUSES as $cs)
                                        <option value="{{ $cs }}" {{ old('coordination_status') === $cs ? 'selected' : '' }}>{{ $cs }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label fw-semibold mb-1">Effective Date &amp; Time</label>
                                <input type="datetime-local"
                                       name="effective_at"
                                       class="form-control form-control-sm @error('effective_at') is-invalid @enderror"
                                       value="{{ old('effective_at', $defaultEntryDate . 'T' . now()->format('H:i')) }}">
                                @error('effective_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-semibold mb-1">Communication / Endorsement Notes <span class="text-danger">*</span></label>
                                <textarea name="food_service_notes" rows="2" class="form-control form-control-sm @error('food_service_notes') is-invalid @enderror" required minlength="5" placeholder="Document diet list endorsement, allergy/restriction reminder, or change communicated to food service...">{{ old('food_service_notes') }}</textarea>
                                @error('food_service_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-semibold mb-1">Special Dietary Instructions Summary (Optional)</label>
                                <input type="text" name="special_instructions_summary" class="form-control form-control-sm" value="{{ old('special_instructions_summary') }}" placeholder="e.g. Strict allergen avoidance, soft texture, 1500 mL/day fluid limit">
                            </div>
                            <div class="col-12 text-end mt-2">
                                <button type="submit" class="btn btn-sm btn-primary fw-semibold">
                                    <i class="bi bi-check2-circle me-1"></i>Record Coordination
                                </button>
                            </div>
                        </form>
                    </div>
                @endcan
            </div>
        </div>

        {{-- 6. NUTRITION ASSESSMENTS & FOLLOW-UPS --}}
        <div class="card" id="plan-nutrition-assessments">
            <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-clipboard2-pulse me-2 text-success"></i>Nutrition Assessments &amp; Follow-Ups</span>
                <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $allAssessments->count() }} {{ $allAssessments->count() === 1 ? 'Version' : 'Versions' }}</span>
            </div>
            <div class="card-body">
                @if($allAssessments->isNotEmpty())
                    <div class="d-flex flex-column gap-2 mb-3">
                        @foreach($allAssessments as $na)
                            <div class="p-3 rounded border bg-light small">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                    <div>
                                        <span class="badge {{ $na->assessment_type === 'Initial' ? 'bg-primary' : 'bg-info text-dark' }} me-1">{{ $na->assessment_type }}</span>
                                        <span class="fw-semibold">{{ $na->dietitian->name ?? 'Dietitian' }}</span>
                                    </div>
                                    <span class="text-muted">{{ $na->assessed_at?->format('M d, Y h:i A') ?? $na->created_at?->format('M d, Y h:i A') }}</span>
                                </div>
                                @if($na->weight_kg || $na->height_cm || $na->bmi)
                                    <div class="text-muted mb-1">
                                        @if($na->weight_kg)<span class="me-3"><strong>Weight:</strong> {{ number_format((float) $na->weight_kg, 1) }} kg</span>@endif
                                        @if($na->height_cm)<span class="me-3"><strong>Height:</strong> {{ number_format((float) $na->height_cm, 1) }} cm</span>@endif
                                        @if($na->bmi)<span><strong>BMI:</strong> {{ number_format((float) $na->bmi, 1) }} kg/m&sup2;</span>@endif
                                    </div>
                                @endif
                                <div><strong>Findings:</strong> {{ $na->assessment_findings }}</div>
                                <div><strong>Recommendations:</strong> {{ $na->recommendations }}</div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted small mb-3">No versioned nutrition assessments recorded yet.</p>
                @endif

                @can('assess', $dietPlan)
                    <div class="border-top pt-3">
                        <h6 class="fw-bold small text-uppercase text-muted mb-2"><i class="bi bi-plus-circle me-1"></i>Record Follow-Up Nutrition Assessment</h6>
                        <form method="POST" action="{{ route('diet.plans.assessments.store', $dietPlan) }}" class="row g-2 small">
                            @csrf
                            <input type="hidden" name="assessment_type" value="{{ $allAssessments->isEmpty() ? 'Initial' : 'Follow-Up' }}">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold mb-1">Weight (kg) <span class="text-muted fw-normal">optional</span></label>
                                <input type="number" step="0.1" min="1" max="500" name="weight_kg" class="form-control form-control-sm" value="{{ old('weight_kg') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold mb-1">Height (cm) <span class="text-muted fw-normal">optional</span></label>
                                <input type="number" step="0.1" min="30" max="260" name="height_cm" class="form-control form-control-sm" value="{{ old('height_cm') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold mb-1">Assessment Date</label>
                                <input type="datetime-local"
                                       name="assessed_at"
                                       class="form-control form-control-sm @error('assessed_at') is-invalid @enderror"
                                       value="{{ old('assessed_at', $defaultEntryDate . 'T' . now()->format('H:i')) }}">
                                @error('assessed_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold mb-1">Follow-Up Findings <span class="text-danger">*</span></label>
                                <textarea name="assessment_findings" rows="2" class="form-control form-control-sm @error('assessment_findings') is-invalid @enderror" required minlength="5" placeholder="Oral intake tolerance, nutrition response, clinical progress...">{{ old('assessment_findings') }}</textarea>
                                @error('assessment_findings')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold mb-1">Updated Recommendations <span class="text-danger">*</span></label>
                                <textarea name="recommendations" rows="2" class="form-control form-control-sm @error('recommendations') is-invalid @enderror" required minlength="5" placeholder="Continue plan, adjust portions, or request Doctor review...">{{ old('recommendations') }}</textarea>
                                @error('recommendations')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 text-end mt-2">
                                <button type="submit" class="btn btn-sm btn-success fw-semibold">
                                    <i class="bi bi-save me-1"></i>Save Follow-Up Assessment
                                </button>
                            </div>
                        </form>
                    </div>
                @endcan
            </div>
        </div>
    </div>

    {{-- ════════════════════════════════════════════════════════════════
         RIGHT COLUMN — NUTRITIONAL TARGETS & AVAILABLE ACTIONS
    ════════════════════════════════════════════════════════════════ --}}
    <div class="col-lg-4">
        {{-- 7. NUTRITIONAL & CALORIC TARGETS --}}
        <div class="card mb-3" id="nutritional-caloric-targets">
            <div class="card-header bg-success-subtle text-success-emphasis py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-calculator me-2"></i>Nutritional &amp; Caloric Targets</span>
                @if($nutri['has_discrepancy'])
                    <span class="badge bg-warning text-dark">Discrepancy</span>
                @endif
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <div class="text-muted small">Daily Energy Target</div>
                    <div class="fs-2 fw-bold text-success">
                        {{ $nutri['energy_target'] !== null ? number_format($nutri['energy_target']) : 'Not Set' }}
                        @if($nutri['energy_target'] !== null)
                            <span style="font-size:0.95rem; font-weight:normal;">kcal</span>
                        @endif
                    </div>
                </div>

                @if($nutri['has_discrepancy'])
                    <div class="alert alert-warning border-warning py-2 px-3 mb-3 small" id="nutritional-discrepancy-alert">
                        <div class="fw-bold text-warning-emphasis mb-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Caloric Target Discrepancy
                        </div>
                        <div class="mb-2">{{ $nutri['discrepancy_message'] }}</div>
                        @can('update', $dietPlan)
                            <a href="{{ route('diet.plans.edit', $dietPlan) }}" class="btn btn-xs btn-outline-dark fw-semibold">
                                <i class="bi bi-pencil me-1"></i>Correct Nutritional Targets
                            </a>
                        @endcan
                    </div>
                @endif

                <div class="row g-2 mb-3 text-center">
                    <div class="col-4">
                        <div class="p-2 bg-danger-subtle text-danger-emphasis rounded border border-danger-subtle">
                            <div class="small fw-bold">Protein</div>
                            <div class="fw-bold">{{ $nutri['protein_grams'] !== null ? rtrim(rtrim(number_format($nutri['protein_grams'], 2), '0'), '.') : '0' }}g</div>
                            <small class="text-muted">{{ number_format($proteinKcal, fmod($proteinKcal, 1.0) === 0.0 ? 0 : 1) }} kcal</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 bg-secondary-subtle text-secondary-emphasis rounded border border-secondary-subtle">
                            <div class="small fw-bold">Carbs</div>
                            <div class="fw-bold">{{ $nutri['carb_grams'] !== null ? rtrim(rtrim(number_format($nutri['carb_grams'], 2), '0'), '.') : '0' }}g</div>
                            <small class="text-muted">{{ number_format($carbKcal, fmod($carbKcal, 1.0) === 0.0 ? 0 : 1) }} kcal</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 bg-dark-subtle text-dark-emphasis rounded border border-dark-subtle">
                            <div class="small fw-bold">Fat</div>
                            <div class="fw-bold">{{ $nutri['fat_grams'] !== null ? rtrim(rtrim(number_format($nutri['fat_grams'], 2), '0'), '.') : '0' }}g</div>
                            <small class="text-muted">{{ number_format($fatKcal, fmod($fatKcal, 1.0) === 0.0 ? 0 : 1) }} kcal</small>
                        </div>
                    </div>
                </div>

                @if($totalMacroKcal > 0)
                    <div class="mb-1 d-flex justify-content-between small text-muted">
                        <span>Macro Ratio (100% of Macro Total):</span>
                        <span class="fw-semibold text-dark">{{ number_format($totalMacroKcal, fmod($totalMacroKcal, 1.0) === 0.0 ? 0 : 1) }} kcal</span>
                    </div>
                    <div class="progress mb-2 d-flex" style="height: 22px; border-radius: 6px; overflow: hidden; font-size: 0.72rem; font-weight: bold; color:#fff;">
                        @if($proteinPct > 0)
                            <div class="progress-bar text-center" role="progressbar" style="width: {{ $proteinPct }}%; background-color: #E85C55;" title="Protein: {{ $proteinPct }}%">P ({{ $proteinPct }}%)</div>
                        @endif
                        @if($carbPct > 0)
                            <div class="progress-bar text-center" role="progressbar" style="width: {{ $carbPct }}%; background-color: #475569;" title="Carbs: {{ $carbPct }}%">C ({{ $carbPct }}%)</div>
                        @endif
                        @if($fatPct > 0)
                            <div class="progress-bar text-center" role="progressbar" style="width: {{ $fatPct }}%; background-color: #334155;" title="Fat: {{ $fatPct }}%">F ({{ $fatPct }}%)</div>
                        @endif
                    </div>
                    <div class="d-flex justify-content-between text-muted" style="font-size:0.7rem;">
                        <span><i class="bi bi-circle-fill me-1" style="color:#E85C55;"></i>Protein (4 kcal/g)</span>
                        <span><i class="bi bi-circle-fill me-1" style="color:#475569;"></i>Carbs (4 kcal/g)</span>
                        <span><i class="bi bi-circle-fill me-1" style="color:#334155;"></i>Fat (9 kcal/g)</span>
                    </div>
                @endif

                @if($nutri['meals_with_calories'] > 0)
                    <div class="border-top mt-3 pt-2 small d-flex justify-content-between align-items-center">
                        <span class="text-muted">
                            Scheduled Meals Total
                            @if($nutri['scheduled_days_count'] > 1)
                                <span class="d-block" style="font-size: 0.7rem;">Avg {{ number_format($nutri['scheduled_daily_kcal']) }} kcal/day across {{ $nutri['scheduled_days_count'] }} days</span>
                            @endif
                        </span>
                        <span class="fw-semibold text-dark">{{ number_format($nutri['scheduled_total_kcal']) }} kcal</span>
                    </div>
                @endif
            </div>
        </div>

        {{-- 8. AVAILABLE ACTIONS --}}
        <div class="card" id="available-actions">
            <div class="card-header py-2 px-3 fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-gear me-2"></i>Available Actions</span>
                @include('partials._secure_export_actions', [
                    'resourceType' => 'diet_plan',
                    'resourceId'   => $dietPlan->id,
                    'label'        => 'Diet Plan — ' . $dietPlan->plan_no,
                    'printLabel'   => 'Print Diet Plan',
                    'menuLabel'    => 'Diet Plan Actions',
                ])
            </div>
            <div class="card-body d-flex flex-column gap-2">
                @can('activate', $dietPlan)
                    <form method="POST" action="{{ route('diet.plans.activate', $dietPlan) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-primary w-100 text-start fw-semibold"><i class="bi bi-lightning-charge-fill me-2"></i>Activate Draft Diet Plan</button>
                    </form>
                @endcan
                @can('extend', $dietPlan)
                    <button type="button" class="btn btn-outline-primary w-100 text-start fw-semibold" data-bs-toggle="modal" data-bs-target="#extendPlanModal">
                        <i class="bi bi-calendar-plus me-2"></i>Extend Effective Dates
                    </button>
                @endcan
                @can('complete', $dietPlan)
                    <form method="POST" action="{{ route('diet.plans.complete', $dietPlan) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-success w-100 text-start"><i class="bi bi-check-circle me-2"></i>Complete Diet Plan</button>
                    </form>
                @endcan
                @can('discontinue', $dietPlan)
                    <button type="button" class="btn btn-outline-warning w-100 text-start" data-bs-toggle="modal" data-bs-target="#discontinuePlanModal"><i class="bi bi-slash-circle me-2"></i>Discontinue Diet Plan</button>
                @endcan
                @can('update', $dietPlan)
                    <a href="{{ route('diet.plans.edit', $dietPlan) }}" class="btn btn-outline-secondary w-100 text-start"><i class="bi bi-pencil me-2"></i>Edit Plan Details</a>
                @endcan
                @can('delete', $dietPlan)
                    <form method="POST" action="{{ route('diet.plans.destroy', $dietPlan) }}" onsubmit="return confirm('DANGER: This will delete the diet plan and revert the request status back to Pending. Do you want to proceed?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger w-100 text-start"><i class="bi bi-trash me-2"></i>Delete / Revert Plan</button>
                    </form>
                @endcan

                <hr class="my-1">

                @if(auth()->user()->canAccessPatients())
                    <a href="{{ route('patients.show', $dietPlan->dietRequest->patient_id) }}" class="btn btn-outline-secondary w-100 text-start"><i class="bi bi-person-lines-fill me-2"></i>Patient Profile</a>
                @endif
                <a href="{{ route('diet.requests.show', $dietPlan->diet_request_id) }}" class="btn btn-outline-secondary w-100 text-start"><i class="bi bi-journal-bookmark me-2"></i>Related Clinical Order</a>
                @if(auth()->user()->can('viewAny', \App\Models\DietPlan::class))
                    <a href="{{ route('diet.plans.index') }}" class="btn btn-outline-secondary w-100 text-start"><i class="bi bi-chevron-left me-2"></i>Back to Diet Plans</a>
                @else
                    <a href="{{ route('diet.requests.show', $dietPlan->diet_request_id) }}" class="btn btn-outline-secondary w-100 text-start"><i class="bi bi-chevron-left me-2"></i>Back to Diet Order</a>
                @endif
            </div>
        </div>
    </div>
</div>

@can('extend', $dietPlan)
<div class="modal fade" id="extendPlanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('diet.plans.extend', $dietPlan) }}" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-primary"><i class="bi bi-calendar-plus me-1"></i>Extend Diet Plan Effective Dates ({{ $dietPlan->plan_no }})</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <p class="text-muted mb-2">
                    Current effective period: <strong>{{ $dietPlan->start_date?->format('M d, Y') }} &ndash; {{ $dietPlan->end_date ? $dietPlan->end_date->format('M d, Y') : 'Ongoing' }}</strong>. Original dates will be preserved for audit history.
                </p>
                <div class="mb-2">
                    <label class="form-label fw-semibold">New Effective End Date <span class="text-danger">*</span></label>
                    <input type="date"
                           name="new_end_date"
                           class="form-control form-control-sm"
                           min="{{ now()->toDateString() }}"
                           value="{{ old('new_end_date', now()->addDays(7)->toDateString()) }}"
                           required>
                </div>
                <div>
                    <label class="form-label fw-semibold">Clinical / Nutritional Extension Reason <span class="text-danger">*</span></label>
                    <textarea name="extension_reason" rows="3" class="form-control form-control-sm" required minlength="5" placeholder="Document why the diet plan effective period is being extended...">{{ old('extension_reason') }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-sm btn-primary fw-semibold">Confirm Extension</button>
            </div>
        </form>
    </div>
</div>
@endcan

@can('discontinue', $dietPlan)
<div class="modal fade" id="discontinuePlanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('diet.plans.discontinue', $dietPlan) }}" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-danger">Discontinue Diet Plan ({{ $dietPlan->plan_no }})</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Discontinuation Reason <span class="text-danger">*</span></label>
                    <textarea name="discontinued_reason" rows="3" class="form-control form-control-sm" required minlength="5" placeholder="Document clinical/nutritional rationale for discontinuing this diet plan..."></textarea>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Authorized Clinical Reference (Optional if order cancelled/amended)</label>
                    <input type="text" name="clinical_authorization_reference" class="form-control form-control-sm" placeholder="e.g. Attending physician order change / patient discharge">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-sm btn-danger">Confirm Discontinuation</button>
            </div>
        </form>
    </div>
</div>
@endcan
@endsection
