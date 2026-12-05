@extends('layouts.app')
@section('title', 'Diet Request Details')
@section('page-title', 'Diet Request: ' . $dietRequest->request_no)
@section('breadcrumb')
    @if(auth()->user()->hasAnyRole(['dietitian', 'admin', 'super_admin']))
        <li class="breadcrumb-item"><a href="{{ route('diet.dashboard') }}">DNMS</a></li>
    @else
        <li class="breadcrumb-item"><a href="{{ route('doctor.dashboard') }}">Dashboard</a></li>
    @endif
    <li class="breadcrumb-item"><a href="{{ route('diet.requests.index') }}">{{ auth()->user()->hasRole('doctor') ? 'Diet / Nutrition Orders' : 'Diet Orders' }}</a></li>
    <li class="breadcrumb-item active">{{ $dietRequest->request_no }}</li>
@endsection

@section('content')
@php
    $isNpo          = $dietRequest->isNpoOrder();
    $docAllergies   = is_array($dietRequest->documented_allergies) ? $dietRequest->documented_allergies : [];
    $addAllergies   = is_array($dietRequest->additional_allergies) ? $dietRequest->additional_allergies : [];
    $allAllergies   = $dietRequest->all_allergies;
    $intolerances   = $dietRequest->normalized_intolerances;
    $restrictions   = $dietRequest->normalized_restrictions;
    $feedingList    = is_array($dietRequest->feeding_instructions) ? $dietRequest->feeding_instructions : [];
@endphp

@if($isNpo)
    <div class="alert alert-danger border-danger shadow-sm mb-4" style="border-radius: 0.75rem;">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
                <div class="fw-bold fs-6 mb-1">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i>NPO (Nothing by Mouth) Active Clinical Order
                </div>
                <div class="small">
                    <strong>Strict Nothing by Mouth:</strong> Do NOT generate ordinary oral meal plans or prepare oral meals for this patient. Only the ordering Doctor may discontinue or modify this NPO order.
                </div>
                @if($dietRequest->npo_discontinuation_plan)
                    <div class="small mt-1">
                        <strong>Discontinuation / Reassessment Plan:</strong> {{ $dietRequest->npo_discontinuation_plan }}
                    </div>
                @endif
            </div>
            <span class="badge bg-danger px-3 py-2">NPO FLAGGED</span>
        </div>
    </div>
@endif

@if($dietRequest->status === 'Discontinued')
    <div class="alert alert-secondary border shadow-sm mb-4 small" style="border-radius: 0.75rem;">
        <div class="fw-bold mb-1"><i class="bi bi-slash-circle-fill me-1"></i>Clinical Diet Order Discontinued</div>
        <div><strong>Reason:</strong> {{ $dietRequest->discontinued_reason ?: 'Not specified' }}</div>
        <div class="text-muted">
            Discontinued by <span class="fw-semibold">{{ $dietRequest->discontinuedBy->name ?? ($dietRequest->doctor->name ?? 'Doctor') }}</span>
            @if($dietRequest->discontinued_at) on {{ $dietRequest->discontinued_at->format('M d, Y h:i A') }} @endif
        </div>
    </div>
@endif

@if($dietRequest->dietitian_review_notes)
    <div class="alert alert-{{ $dietRequest->status === 'Rejected' ? 'danger' : ($dietRequest->status === 'Returned for Clarification' ? 'warning' : 'info') }} shadow-sm mb-4 small" style="border-radius: 0.75rem;">
        <div class="fw-bold mb-1">
            <i class="bi bi-chat-square-text-fill me-1"></i>Dietitian Review Feedback ({{ $dietRequest->status }})
        </div>
        <div>{{ $dietRequest->dietitian_review_notes }}</div>
        <div class="text-muted mt-1">
            Reviewed by <span class="fw-semibold">{{ $dietRequest->reviewedBy->name ?? 'Dietitian' }}</span>
            @if($dietRequest->reviewed_at) on {{ $dietRequest->reviewed_at->format('M d, Y h:i A') }} @endif
        </div>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        {{-- Clinical Diet Order Specification Card --}}
        <div class="card border-0 shadow-sm mb-3" style="border-radius: 0.75rem;">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-bold"><i class="bi bi-clipboard2-pulse text-primary me-2"></i>Clinical Diet Order Details</span>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @include('partials._secure_export_actions', [
                        'resourceType' => 'diet_request',
                        'resourceId'   => $dietRequest->id,
                        'label'        => 'Diet Request — ' . $dietRequest->request_no,
                    ])
                    <span class="badge bg-{{ $dietRequest->statusBadge }}">{{ $dietRequest->status }}</span>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-sm-4">
                        <div class="text-muted small">Request Number</div>
                        <div class="fw-bold font-monospace">{{ $dietRequest->request_no }}</div>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted small">Primary Diet Type</div>
                        <div class="fw-bold {{ $isNpo ? 'text-danger' : 'text-primary' }}">
                            <i class="bi {{ $isNpo ? 'bi-exclamation-octagon-fill' : 'bi-apple' }} me-1"></i>{{ $dietRequest->diet_type }}
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted small">Ordering Doctor</div>
                        <div class="fw-semibold">{{ $dietRequest->doctor->name ?? 'N/A' }}</div>
                    </div>
                </div>

                <div class="row g-3 border-top pt-3 mb-3 small">
                    <div class="col-sm-4">
                        <div class="text-muted">Food Texture / Consistency</div>
                        <div class="fw-semibold">{{ $dietRequest->food_texture ?: 'Not specified' }}</div>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted">Fluid Consistency</div>
                        <div class="fw-semibold">{{ $dietRequest->fluid_consistency ?: 'Not specified' }}</div>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted">Fluid Restriction</div>
                        <div class="fw-semibold">
                            @if($dietRequest->fluid_restriction_ml)
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">{{ number_format($dietRequest->fluid_restriction_ml) }} mL / 24 hours</span>
                            @else
                                None specified
                            @endif
                        </div>
                    </div>
                </div>

                @if(! empty($feedingList) || $dietRequest->feeding_instructions_other)
                    <div class="border-top pt-3 mb-3 small">
                        <div class="text-muted fw-semibold mb-1">Feeding Instructions</div>
                        <div class="d-flex flex-wrap gap-1.5 mb-1">
                            @foreach($feedingList as $fi)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $fi }}</span>
                            @endforeach
                        </div>
                        @if($dietRequest->feeding_instructions_other)
                            <div class="text-dark mt-1"><strong>Other Details:</strong> {{ $dietRequest->feeding_instructions_other }}</div>
                        @endif
                    </div>
                @endif

                {{-- Order Schedule --}}
                <div class="row g-3 border-top pt-3 mb-3 small">
                    <div class="col-sm-3">
                        <div class="text-muted">Submitted At</div>
                        <div class="fw-semibold">{{ $dietRequest->requested_at?->format('M d, Y h:i A') ?? '—' }}</div>
                    </div>
                    <div class="col-sm-3">
                        <div class="text-muted">Effective Date &amp; Time</div>
                        <div class="fw-semibold text-primary">{{ $dietRequest->effective_at?->format('M d, Y h:i A') ?? '—' }}</div>
                    </div>
                    <div class="col-sm-3">
                        <div class="text-muted">Duration</div>
                        <div class="fw-semibold">
                            {{ $dietRequest->duration_type ?: 'Until Discontinued' }}
                            @if($dietRequest->end_date)
                                <div class="text-muted">Ends: {{ $dietRequest->end_date->format('M d, Y') }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="text-muted">Review Date</div>
                        <div class="fw-semibold">{{ $dietRequest->review_date?->format('M d, Y') ?? 'Not set' }}</div>
                    </div>
                </div>

                {{-- Patient Dietary Safety (Strictly Separated) --}}
                <div class="border-top pt-3 mb-3">
                    <div class="fw-bold small text-uppercase text-muted mb-2">Patient Dietary Safety</div>
                    <div class="row g-3 small">
                        <div class="col-md-4">
                            <div class="p-3 rounded border border-danger-subtle bg-danger-subtle bg-opacity-25 h-100">
                                <div class="fw-bold text-danger mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Food Allergies</div>
                                @if(! empty($docAllergies) || ! empty($addAllergies))
                                    @if(! empty($docAllergies))
                                        <div class="text-muted mb-1" style="font-size: 0.7rem;">Documented on Chart:</div>
                                        <div class="d-flex flex-wrap gap-1 mb-2">
                                            @foreach($docAllergies as $a)
                                                <span class="badge bg-danger text-white">{{ $a }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if(! empty($addAllergies))
                                        <div class="text-muted mb-1" style="font-size: 0.7rem;">Newly Reported on Order:</div>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach($addAllergies as $a)
                                                <span class="badge bg-danger-subtle text-danger border border-danger">{{ $a }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                @elseif(! empty($allAllergies))
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($allAllergies as $a)
                                            <span class="badge bg-danger text-white">{{ $a }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-muted">No allergies recorded.</span>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 rounded border border-warning-subtle bg-warning-subtle bg-opacity-25 h-100">
                                <div class="fw-bold text-warning-emphasis mb-1"><i class="bi bi-bandaid me-1"></i>Food Intolerances</div>
                                @if(! empty($intolerances))
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($intolerances as $intol)
                                            <span class="badge bg-warning text-dark">{{ $intol }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-muted">No intolerances recorded.</span>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 rounded border border-primary-subtle bg-primary-subtle bg-opacity-10 h-100">
                                <div class="fw-bold text-primary mb-1"><i class="bi bi-slash-circle me-1"></i>Food Restrictions</div>
                                @if(! empty($restrictions))
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($restrictions as $res)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $res }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-muted">No specific restrictions recorded.</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Clinical Information --}}
                <div class="border-top pt-3 small d-flex flex-column gap-2">
                    <div>
                        <div class="fw-bold text-dark mb-1"><i class="bi bi-journal-medical text-primary me-1"></i>Primary Diagnosis / Clinical Indication</div>
                        <div class="p-2.5 rounded bg-light border">{{ $dietRequest->clinical_indication ?: 'Not specified (legacy order)' }}</div>
                    </div>
                    <div>
                        <div class="fw-bold text-secondary mb-1"><i class="bi bi-file-text me-1"></i>Clinical Notes / Special Instructions</div>
                        <div class="p-2.5 rounded bg-light border">
                            {!! $dietRequest->clinical_notes ? nl2br(e($dietRequest->clinical_notes)) : '<span class="text-muted">No clinical notes.</span>' !!}
                        </div>
                    </div>
                    @if($dietRequest->nutrition_considerations)
                        <div>
                            <div class="fw-bold text-secondary mb-1"><i class="bi bi-clipboard2-heart me-1"></i>Relevant Nutrition Considerations</div>
                            <div class="p-2.5 rounded bg-light border">{!! nl2br(e($dietRequest->nutrition_considerations)) !!}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Associated Diet Plan Card --}}
        @if($dietRequest->dietPlan)
            <div class="card border-success shadow-sm mb-3" style="border-radius: 0.75rem;">
                <div class="card-header bg-success-subtle text-success-emphasis d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-clipboard2-heart me-2"></i>Active Diet Plan Linked</span>
                    <span class="badge bg-{{ $dietRequest->dietPlan->statusBadge }}">{{ $dietRequest->dietPlan->status }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <span class="text-muted small">Plan details / Instructions:</span>
                            <div class="fw-semibold mt-1">{{ Str::limit($dietRequest->dietPlan->plan_details, 150) }}</div>
                        </div>
                        <div class="col-sm-3">
                            <span class="text-muted small">Total Daily Calories:</span>
                            <div class="fw-bold mt-1 text-success">{{ $dietRequest->dietPlan->total_calories ?? 'Not specified' }} kcal</div>
                        </div>
                        <div class="col-sm-3">
                            <span class="text-muted small">Created By:</span>
                            <div class="fw-semibold mt-1">{{ $dietRequest->dietPlan->createdBy->name ?? ($dietRequest->dietPlan->dietitian->name ?? $dietRequest->doctor->name) }}</div>
                        </div>
                    </div>
                    <a href="{{ route('diet.plans.show', $dietRequest->dietPlan) }}" class="btn btn-sm btn-success"><i class="bi bi-box-arrow-in-right me-1"></i>Open Full Diet Plan</a>
                </div>
            </div>
        @elseif($isNpo)
            <div class="card border-danger-subtle shadow-sm mb-3" style="border-radius: 0.75rem;">
                <div class="card-header bg-danger-subtle text-danger-emphasis d-flex justify-content-between align-items-center py-3 px-4">
                    <span class="fw-bold"><i class="bi bi-shield-exclamation me-2"></i>NPO (Nothing by Mouth) Safety &amp; Meal Hold</span>
                    <span class="badge bg-danger">{{ $dietRequest->status }}</span>
                </div>
                <div class="card-body p-4 small">
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <span class="text-muted d-block">NPO Start Date &amp; Time</span>
                            <span class="fw-semibold">{{ $dietRequest->effective_at?->format('M d, Y h:i A') ?? $dietRequest->requested_at?->format('M d, Y h:i A') }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted d-block">Ordering Doctor</span>
                            <span class="fw-semibold">{{ $dietRequest->doctor->name ?? '—' }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted d-block">Existing Scheduled Meals Held</span>
                            <span class="fw-bold text-danger">{{ (int) ($heldMealsCount ?? 0) }} Held (NPO)</span>
                        </div>
                    </div>

                    <div class="alert alert-warning py-2 px-3 mb-3">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        Ordinary oral meal plans and meal scheduling are blocked while NPO is active. IV fluids and medication instructions remain managed separately from oral food restrictions. Discontinuing NPO does <strong>not</strong> automatically resume previously held meals; a new or updated clinical diet order must be reviewed by the Dietitian first.
                    </div>

                    @if($dietRequest->npo_acknowledged_at)
                        <div class="p-3 rounded bg-light border mb-3">
                            <div class="fw-semibold text-success mb-1">
                                <i class="bi bi-check-circle-fill me-1"></i>NPO Restriction Recorded in Nutrition Workflow
                            </div>
                            <div class="text-muted">
                                Recorded by <strong>{{ $dietRequest->npoAcknowledgedBy->name ?? 'Dietitian' }}</strong> on {{ $dietRequest->npo_acknowledged_at->format('M d, Y h:i A') }}.
                            </div>
                            @if($dietRequest->npo_coordination_notes)
                                <div class="mt-1 text-dark">{{ $dietRequest->npo_coordination_notes }}</div>
                            @endif
                        </div>
                    @endif

                    @can('acknowledgeNpo', $dietRequest)
                        <form method="POST" action="{{ route('diet.requests.acknowledge-npo', $dietRequest) }}" class="border-top pt-3">
                            @csrf
                            @method('PATCH')
                            <label for="npo_coordination_notes" class="form-label fw-semibold mb-1">
                                Dietitian NPO Coordination Notes (Food Service Hold Communication)
                            </label>
                            <textarea name="npo_coordination_notes" id="npo_coordination_notes" rows="2" class="form-control form-control-sm mb-2" placeholder="Document NPO hold communication with hospital food service...">{{ old('npo_coordination_notes', $dietRequest->npo_coordination_notes) }}</textarea>
                            <button type="submit" class="btn btn-sm btn-danger fw-semibold">
                                <i class="bi bi-shield-check me-1"></i>{{ $dietRequest->npo_acknowledged_at ? 'Update NPO Hold Coordination' : 'Record NPO Restriction & Hold Oral Meals' }}
                            </button>
                        </form>
                    @endcan
                </div>
            </div>
        @elseif(in_array($dietRequest->status, ['Pending', 'Accepted'], true) && auth()->user()->can('create', [\App\Models\DietPlan::class, $dietRequest]))
            <div class="alert alert-info d-flex align-items-center justify-content-between mb-3">
                <div>
                    <i class="bi bi-info-circle-fill me-2 fs-5"></i>
                    No therapeutic diet plan has been designed for this request yet.
                </div>
                <a href="{{ route('diet.plans.create', ['diet_request_id' => $dietRequest->id]) }}" class="btn btn-sm btn-success"><i class="bi bi-file-earmark-plus me-1"></i>Draw Diet Plan</a>
            </div>
        @else
            <div class="alert alert-secondary mb-3 small">
                <i class="bi bi-info-circle me-1"></i> No therapeutic diet plan has been designed yet.
            </div>
        @endif

        {{-- Versioned Clinical Nutrition Assessments History --}}
        <div class="card border-0 shadow-sm mb-3" style="border-radius: 0.75rem;" id="nutrition-assessments-section">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><i class="bi bi-clipboard2-heart text-success me-2"></i>Clinical Nutrition Assessments</h6>
                <span class="badge bg-success-subtle text-success border border-success-subtle">
                    {{ $dietRequest->nutritionAssessments->count() }} Recorded
                </span>
            </div>
            <div class="card-body p-4">
                @if($dietRequest->nutritionAssessments->isNotEmpty())
                    <div class="d-flex flex-column gap-3 mb-3">
                        @foreach($dietRequest->nutritionAssessments as $assessment)
                            <div class="p-3 rounded border bg-light small">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <div>
                                        <span class="badge {{ $assessment->assessment_type === 'Initial' ? 'bg-primary' : 'bg-info text-dark' }} me-1">
                                            {{ $assessment->assessment_type }} Assessment
                                        </span>
                                        <span class="fw-semibold text-dark">{{ $assessment->dietitian->name ?? 'Dietitian' }}</span>
                                    </div>
                                    <span class="text-muted">{{ $assessment->assessed_at?->format('M d, Y h:i A') ?? $assessment->created_at?->format('M d, Y h:i A') }}</span>
                                </div>
                                @if($assessment->weight_kg || $assessment->height_cm || $assessment->bmi || $assessment->nutritional_measurements)
                                    <div class="d-flex flex-wrap gap-3 mb-2 text-muted">
                                        @if($assessment->weight_kg)<span><strong>Weight:</strong> {{ number_format((float) $assessment->weight_kg, 1) }} kg</span>@endif
                                        @if($assessment->height_cm)<span><strong>Height:</strong> {{ number_format((float) $assessment->height_cm, 1) }} cm</span>@endif
                                        @if($assessment->bmi)<span><strong>BMI:</strong> {{ number_format((float) $assessment->bmi, 1) }} kg/m&sup2;</span>@endif
                                        @if($assessment->nutritional_measurements)<span><strong>Measurements:</strong> {{ $assessment->nutritional_measurements }}</span>@endif
                                    </div>
                                @endif
                                @if($assessment->medical_dietary_history)
                                    <div class="mb-1"><strong>Medical / Dietary History:</strong> {{ $assessment->medical_dietary_history }}</div>
                                @endif
                                @if($assessment->nutritional_requirements)
                                    <div class="mb-1"><strong>Nutritional Requirements:</strong> {{ $assessment->nutritional_requirements }}</div>
                                @endif
                                @if($assessment->nutrition_concerns)
                                    <div class="mb-1"><strong>Nutrition Concerns:</strong> {{ $assessment->nutrition_concerns }}</div>
                                @endif
                                <div class="mb-1"><strong>Assessment Findings:</strong> {{ $assessment->assessment_findings }}</div>
                                <div><strong>Recommendations:</strong> {{ $assessment->recommendations }}</div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted small mb-3">No clinical nutrition assessments have been recorded for this diet order yet.</p>
                @endif

                @can('assess', $dietRequest)
                    <div class="border-top pt-3">
                        <h6 class="fw-bold small text-uppercase text-muted mb-2">
                            <i class="bi bi-plus-circle me-1"></i>Record New Nutrition Assessment (Preserves Previous Entries)
                        </h6>
                        <form method="POST" action="{{ route('diet.requests.assessments.store', $dietRequest) }}" class="row g-2 small">
                            @csrf
                            <div class="col-md-3">
                                <label class="form-label fw-semibold mb-1">Assessment Type</label>
                                <select name="assessment_type" class="form-select form-select-sm">
                                    <option value="Initial" {{ $dietRequest->nutritionAssessments->isEmpty() ? 'selected' : '' }}>Initial</option>
                                    <option value="Follow-Up" {{ $dietRequest->nutritionAssessments->isNotEmpty() ? 'selected' : '' }}>Follow-Up</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold mb-1">Weight (kg) <span class="text-muted fw-normal">if available</span></label>
                                <input type="number" step="0.1" min="1" max="500" name="weight_kg" class="form-control form-control-sm" value="{{ old('weight_kg') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold mb-1">Height (cm) <span class="text-muted fw-normal">if available</span></label>
                                <input type="number" step="0.1" min="30" max="260" name="height_cm" class="form-control form-control-sm" value="{{ old('height_cm') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold mb-1">Assessment Date</label>
                                <input type="datetime-local" name="assessed_at" class="form-control form-control-sm" value="{{ old('assessed_at', now()->format('Y-m-d\TH:i')) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold mb-1">Medical &amp; Dietary History</label>
                                <textarea name="medical_dietary_history" rows="2" class="form-control form-control-sm" placeholder="Relevant clinical history, appetite, prior intake...">{{ old('medical_dietary_history') }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold mb-1">Nutritional Requirements &amp; Measurements</label>
                                <textarea name="nutritional_requirements" rows="2" class="form-control form-control-sm" placeholder="Caloric, protein, fluid targets and available measurements...">{{ old('nutritional_requirements') }}</textarea>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-semibold mb-1">Nutrition Concerns</label>
                                <input type="text" name="nutrition_concerns" class="form-control form-control-sm" value="{{ old('nutrition_concerns') }}" placeholder="e.g. Malnutrition risk, glycemic control, dysphagia precautions">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold mb-1">Assessment Findings <span class="text-danger">*</span></label>
                                <textarea name="assessment_findings" rows="2" class="form-control form-control-sm @error('assessment_findings') is-invalid @enderror" required placeholder="Clinical nutrition evaluation findings...">{{ old('assessment_findings') }}</textarea>
                                @error('assessment_findings')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold mb-1">Recommendations <span class="text-danger">*</span></label>
                                <textarea name="recommendations" rows="2" class="form-control form-control-sm @error('recommendations') is-invalid @enderror" required placeholder="Recommended therapeutic nutrition plan and monitoring...">{{ old('recommendations') }}</textarea>
                                @error('recommendations')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 text-end mt-2">
                                <button type="submit" class="btn btn-sm btn-success fw-semibold">
                                    <i class="bi bi-save me-1"></i>Save Nutrition Assessment
                                </button>
                            </div>
                        </form>
                    </div>
                @endcan
            </div>
        </div>

        {{-- Chronological Audit History --}}
        @if(isset($auditHistory) && $auditHistory->isNotEmpty())
            <div class="card border-0 shadow-sm" style="border-radius: 0.75rem;">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history text-primary me-2"></i>Clinical Order Audit History</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Date &amp; Time</th>
                                    <th>Action</th>
                                    <th>Details</th>
                                    <th class="pe-4">Actor</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($auditHistory as $log)
                                    <tr>
                                        <td class="ps-4 text-nowrap text-muted">{{ $log->logged_at ? \Carbon\Carbon::parse($log->logged_at)->format('M d, Y h:i A') : '—' }}</td>
                                        <td class="fw-semibold text-nowrap">{{ $log->action }}</td>
                                        <td>{{ $log->description }}</td>
                                        <td class="pe-4 text-nowrap">{{ $log->user->name ?? 'System' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Right Column: Patient & Encounter Context, Dietitian Review, Actions --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-3" style="border-radius: 0.75rem;">
            <div class="card-header bg-white border-bottom py-3 px-4 fw-bold"><i class="bi bi-person text-primary me-2"></i>Patient &amp; Encounter Profile</div>
            <div class="card-body p-4">
                <h5 class="card-title fw-bold text-primary">{{ $dietRequest->patient->last_name }}, {{ $dietRequest->patient->first_name }}</h5>
                <div class="text-muted small mb-3">Patient No: <strong class="font-monospace">{{ $dietRequest->patient->patient_no }}</strong></div>

                <div class="p-2.5 rounded border bg-light small mb-3">
                    <div class="text-muted" style="font-size: 0.7rem; text-transform: uppercase; font-weight: 600;">Encounter &amp; Ward / Bed</div>
                    <div class="fw-semibold text-dark mt-1">
                        {{ $dietRequest->encounter_status ?: ucfirst($dietRequest->patient->patient_type ?? 'Outpatient') }}
                        @if($dietRequest->admission_no)
                            <span class="font-monospace text-muted">({{ $dietRequest->admission_no }})</span>
                        @endif
                    </div>
                    <div class="text-muted">
                        {{ $dietRequest->ward_room_bed ?: 'No active inpatient ward/bed assigned' }}
                    </div>
                </div>

                <div class="row g-2 small">
                    <div class="col-6">
                        <span class="text-muted d-block">Age / Sex:</span>
                        <span class="fw-semibold">{{ $dietRequest->patient->date_of_birth ? $dietRequest->patient->date_of_birth->age : '—' }} / {{ ucfirst($dietRequest->patient->gender ?? '—') }}</span>
                    </div>
                    <div class="col-6">
                        <span class="text-muted d-block">Blood Type:</span>
                        <span class="fw-semibold text-danger">{{ $dietRequest->patient->blood_type ?? '—' }}</span>
                    </div>
                </div>
                @if(auth()->user()->canAccessPatients())
                    <hr>
                    <a href="{{ route('patients.show', $dietRequest->patient_id) }}" class="btn btn-sm btn-outline-secondary w-100"><i class="bi bi-person-lines-fill me-1"></i>Go to EMR Details</a>
                @endif
            </div>
        </div>

        {{-- Dietitian Clinical Order Review Card --}}
        @can('review', $dietRequest)
            <div class="card border-0 shadow-sm mb-3" style="border-radius: 0.75rem;">
                <div class="card-header bg-white border-bottom py-3 px-4 fw-bold">
                    <i class="bi bi-clipboard2-check text-success me-2"></i>Dietitian Order Review
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('diet.requests.review', $dietRequest) }}">
                        @csrf
                        @method('PATCH')
                        <div class="mb-2">
                            <label for="diet_review_decision" class="form-label small fw-semibold mb-1">Review Decision</label>
                            <select name="decision" id="diet_review_decision" class="form-select form-select-sm @error('decision') is-invalid @enderror" required>
                                <option value="Accepted">Accept Order for Nutrition Planning</option>
                                <option value="Returned for Clarification">Return to Doctor for Clarification</option>
                                <option value="Rejected">Reject Order</option>
                            </select>
                            @error('decision')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="diet_review_notes" class="form-label small fw-semibold mb-1">
                                Review Remarks <span class="text-muted fw-normal">(Required for Return / Reject)</span>
                            </label>
                            <textarea name="review_notes" id="diet_review_notes" rows="2" class="form-control form-control-sm @error('review_notes') is-invalid @enderror" placeholder="Document clarification request or nutrition review feedback...">{{ old('review_notes') }}</textarea>
                            @error('review_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="submit" class="btn btn-sm btn-success w-100 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i>Submit Dietitian Review
                        </button>
                    </form>
                </div>
            </div>
        @endcan

        {{-- Actions Panel --}}
        <div class="card border-0 shadow-sm" style="border-radius: 0.75rem;">
            <div class="card-header bg-white border-bottom py-3 px-4 fw-bold"><i class="bi bi-gear me-2"></i>Available Actions</div>
            <div class="card-body p-4 d-flex flex-column gap-2">
                @can('update', $dietRequest)
                    <a href="{{ route('diet.requests.edit', $dietRequest) }}" class="btn btn-warning w-100 text-start fw-semibold"><i class="bi bi-pencil me-2"></i>Edit / Revise Clinical Order</a>
                @endcan

                @can('amend', $dietRequest)
                    <a href="{{ route('diet.requests.amend.create', $dietRequest) }}" class="btn btn-outline-primary w-100 text-start fw-semibold"><i class="bi bi-arrow-repeat me-2"></i>Submit Updated Clinical Order</a>
                @endcan

                @can('cancel', $dietRequest)
                    <button type="button"
                            class="btn btn-outline-secondary w-100 text-start fw-semibold"
                            data-bs-toggle="modal"
                            data-bs-target="#cancelDietOrderModal">
                        <i class="bi bi-x-circle me-2"></i>Cancel Clinical Request
                    </button>
                @endcan

                @can('discontinue', $dietRequest)
                    <button type="button"
                            class="btn btn-outline-danger w-100 text-start fw-semibold"
                            data-bs-toggle="modal"
                            data-bs-target="#discontinueDietOrderModal">
                        <i class="bi bi-slash-circle me-2"></i>{{ $isNpo ? 'Discontinue NPO Order' : 'Discontinue Clinical Order' }}
                    </button>
                @endcan

                @if(auth()->user()->can('viewAny', \App\Models\DietPlan::class))
                    <a href="{{ route('diet.plans.index') }}" class="btn btn-outline-secondary w-100 text-start"><i class="bi bi-chevron-left me-2"></i>Back to Diet Plans</a>
                @else
                    <a href="{{ route('diet.requests.index') }}" class="btn btn-outline-secondary w-100 text-start"><i class="bi bi-chevron-left me-2"></i>Back to Diet / Nutrition Orders</a>
                @endif
            </div>
        </div>
    </div>
</div>

@can('cancel', $dietRequest)
<div class="modal fade" id="cancelDietOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 0.75rem;">
            <form method="POST" action="{{ route('diet.requests.cancel', $dietRequest) }}">
                @csrf
                @method('PATCH')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Cancel Clinical Diet Request ({{ $dietRequest->request_no }})</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">If an active meal plan or scheduled meals exist, this action will trigger a clinical review for the Dietitian while preserving existing meal history.</p>
                    <label for="cancellation_reason" class="form-label small fw-semibold">Mandatory Cancellation Reason <span class="text-danger">*</span></label>
                    <textarea name="cancellation_reason" id="cancellation_reason" rows="3" minlength="5" maxlength="2000" class="form-control form-control-sm" required placeholder="Document clinical reason for cancelling this diet order...">{{ old('cancellation_reason') }}</textarea>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-semibold">Confirm Cancellation</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@can('discontinue', $dietRequest)
<div class="modal fade" id="discontinueDietOrderModal" tabindex="-1" aria-labelledby="discontinueDietOrderLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 0.75rem;">
            <form method="POST" action="{{ route('diet.requests.discontinue', $dietRequest) }}">
                @csrf
                @method('PATCH')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-danger" id="discontinueDietOrderLabel">
                        <i class="bi bi-slash-circle me-1"></i>{{ $isNpo ? 'Discontinue NPO Order' : 'Discontinue Clinical Diet Order' }} ({{ $dietRequest->request_no }})
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="discontinued_reason" class="form-label small fw-semibold">
                            Clinical Discontinuation Reason <span class="text-danger">*</span>
                        </label>
                        <textarea name="discontinued_reason"
                                  id="discontinued_reason"
                                  rows="3"
                                  minlength="5"
                                  maxlength="2000"
                                  class="form-control form-control-sm @error('discontinued_reason') is-invalid @enderror"
                                  placeholder="Explain the clinical reason for discontinuing this order..."
                                  required>{{ old('discontinued_reason') }}</textarea>
                        @error('discontinued_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-semibold">Confirm Discontinuation</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection
