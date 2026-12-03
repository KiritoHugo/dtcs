@php
    $isEdit = isset($dietRequest) && $dietRequest !== null;
    $ctx    = $selectedPatientContext ?? null;

    $selectedPatientId = old('patient_id', $isEdit ? $dietRequest->patient_id : request('patient_id', ''));
    $selectedPatientObj = $patients->firstWhere('id', (int) $selectedPatientId);
    $selectedPatientLabel = $selectedPatientObj
        ? "[{$selectedPatientObj->patient_no}] {$selectedPatientObj->last_name}, {$selectedPatientObj->first_name}"
        : '';

    $currentDietType = old('diet_type', $isEdit ? $dietRequest->diet_type : '');
    $currentTexture  = old('food_texture', $isEdit ? $dietRequest->food_texture : '');
    $currentFluidCon = old('fluid_consistency', $isEdit ? $dietRequest->fluid_consistency : '');
    $currentFluidMl  = old('fluid_restriction_ml', $isEdit ? $dietRequest->fluid_restriction_ml : '');
    $currentFeeding  = old('feeding_instructions', $isEdit ? ($dietRequest->feeding_instructions ?? []) : []);
    if (! is_array($currentFeeding)) { $currentFeeding = []; }
    $currentFeedingOther = old('feeding_instructions_other', $isEdit ? $dietRequest->feeding_instructions_other : '');

    $docAllergies = $ctx['documented_allergies'] ?? ($isEdit ? ($dietRequest->documented_allergies ?? []) : []);
    $initAddAllergies = old('additional_allergies', $isEdit ? ($dietRequest->additional_allergies ?? []) : []);
    if (! is_array($initAddAllergies)) { $initAddAllergies = []; }

    $initIntolerances = old('food_intolerances', $isEdit ? ($dietRequest->food_intolerances ?? []) : []);
    if (! is_array($initIntolerances)) { $initIntolerances = []; }

    $initRestrictions = old('food_restrictions_list', $isEdit ? $dietRequest->normalized_restrictions : []);
    if (! is_array($initRestrictions)) { $initRestrictions = []; }

    $currentIndication     = old('clinical_indication', $isEdit ? $dietRequest->clinical_indication : '');
    $currentNotes          = old('clinical_notes', $isEdit ? $dietRequest->clinical_notes : '');
    $currentConsiderations = old('nutrition_considerations', $isEdit ? $dietRequest->nutrition_considerations : '');

    $defaultEffective = $isEdit && $dietRequest->effective_at
        ? $dietRequest->effective_at->format('Y-m-d\TH:i')
        : now()->format('Y-m-d\TH:i');
    $currentEffective   = old('effective_at', $defaultEffective);
    $currentDuration    = old('duration_type', $isEdit ? ($dietRequest->duration_type ?: 'Until Discontinued') : 'Until Discontinued');
    $currentEndDate     = old('end_date', $isEdit && $dietRequest->end_date ? $dietRequest->end_date->format('Y-m-d') : '');
    $currentReviewDate  = old('review_date', $isEdit && $dietRequest->review_date ? $dietRequest->review_date->format('Y-m-d') : '');
    $currentNpoPlan     = old('npo_discontinuation_plan', $isEdit ? $dietRequest->npo_discontinuation_plan : '');
    $isNpoSelected      = strcasecmp((string) $currentDietType, \App\Models\DietRequest::NPO_DIET_TYPE) === 0;
@endphp

<div class="d-flex flex-column gap-4" style="max-width: 960px;">
    @if($errors->any())
        <div class="alert alert-danger border-danger shadow-sm mb-0" role="alert" style="border-radius: 0.75rem;">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i>Please review the clinical validation errors below:</div>
            <ul class="mb-0 small ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION A — PATIENT INFORMATION
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="card border-0 shadow-sm" style="border-radius: 0.75rem;">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold text-primary d-flex align-items-center gap-2">
                <span class="badge bg-primary rounded-pill">A</span>
                <span>Patient Information &amp; Active Encounter</span>
            </h6>
            <span class="text-muted small">Hospital location auto-retrieved from active encounter</span>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-12">
                    <label for="diet-patient-search" class="form-label fw-semibold small">
                        Patient <span class="text-danger">*</span>
                    </label>
                    @if($isEdit)
                        <input type="text" class="form-control bg-light fw-semibold" value="{{ $selectedPatientLabel }}" readonly disabled>
                        <input type="hidden" name="patient_id" id="diet_patient_id" value="{{ $dietRequest->patient_id }}">
                    @else
                        <input type="hidden" name="patient_id" id="diet_patient_id" value="{{ $selectedPatientId }}" required>
                        <div class="position-relative" id="diet-patient-combobox">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-primary"><i class="bi bi-search"></i></span>
                                <input type="text"
                                       id="diet-patient-search"
                                       class="form-control border-start-0 ps-0 @error('patient_id') is-invalid @enderror"
                                       placeholder="Type patient name or Patient ID (e.g. Dela Cruz or PAT-2026-0001)..."
                                       value="{{ $selectedPatientLabel }}"
                                       autocomplete="off"
                                       aria-expanded="false"
                                       aria-controls="diet-patient-dropdown">
                                <button type="button" id="diet-patient-clear" class="btn btn-outline-secondary {{ $selectedPatientId ? '' : 'd-none' }}" title="Clear selected patient">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                            <div id="diet-patient-dropdown"
                                 class="position-absolute start-0 end-0 mt-1 bg-white border rounded-3 shadow-lg d-none"
                                 style="z-index: 1045; max-height: 260px; overflow-y: auto;">
                                <div class="px-3 py-1.5 border-bottom bg-light d-flex justify-content-between align-items-center small text-muted">
                                    <span id="diet-patient-match-count">{{ $patients->count() }} patients available</span>
                                    <span>Click to select</span>
                                </div>
                                <div id="diet-patient-options-list">
                                    @foreach($patients as $p)
                                        @php
                                            $label = "[{$p->patient_no}] {$p->last_name}, {$p->first_name}";
                                            $searchHaystack = strtolower($p->patient_no . ' ' . $p->last_name . ' ' . $p->first_name . ' ' . ($p->middle_name ?? ''));
                                        @endphp
                                        <button type="button"
                                                class="diet-patient-option w-100 text-start border-0 bg-white px-3 py-2 border-bottom d-flex justify-content-between align-items-center"
                                                data-id="{{ $p->id }}"
                                                data-label="{{ $label }}"
                                                data-search="{{ $searchHaystack }}">
                                            <span>
                                                <strong class="text-dark">{{ $p->last_name }}, {{ $p->first_name }}</strong>
                                                <span class="text-muted font-monospace ms-2 small">{{ $p->patient_no }}</span>
                                            </span>
                                            <span class="badge bg-light text-secondary border small">{{ ucfirst($p->patient_type ?? 'Outpatient') }}</span>
                                        </button>
                                    @endforeach
                                </div>
                                <div id="diet-patient-empty-state" class="px-3 py-3 text-center text-muted small d-none">
                                    No matching patients found.
                                </div>
                            </div>
                        </div>
                        @error('patient_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @endif
                </div>

                {{-- Auto-Retrieved Encounter & Location Summary (Read-Only) --}}
                <div class="col-md-6">
                    <div class="p-3 rounded-3 border bg-light h-100">
                        <div class="text-muted small text-uppercase fw-semibold mb-1" style="font-size: 0.7rem;">Hospital Admission / Encounter</div>
                        <div id="encounter-status-display" class="d-flex align-items-center gap-2 flex-wrap">
                            @if($ctx && ! empty($ctx['admission']['is_admitted']))
                                <span class="badge bg-success">Active Admission</span>
                                <span class="fw-semibold font-monospace small">{{ $ctx['admission']['admission_no'] ?? 'Inpatient' }}</span>
                            @elseif($ctx)
                                <span class="badge bg-secondary">No Active Admission ({{ $ctx['admission']['status'] ?? 'Outpatient' }})</span>
                            @else
                                <span class="text-muted small">Select a patient to load encounter details.</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3 border bg-light h-100">
                        <div class="text-muted small text-uppercase fw-semibold mb-1" style="font-size: 0.7rem;">Ward / Room / Bed <span class="fw-normal">(Auto-Retrieved)</span></div>
                        <div id="encounter-ward-display" class="fw-semibold small text-dark">
                            @if($ctx && ! empty($ctx['admission']['is_admitted']))
                                <i class="bi bi-hospital text-primary me-1"></i>{{ $ctx['admission']['ward_room'] ?? 'General Inpatient Ward' }}
                            @elseif($ctx)
                                <span class="text-muted">Not applicable — patient has no active inpatient admission.</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION B — DIET ORDER
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="card border-0 shadow-sm" style="border-radius: 0.75rem;">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold text-primary d-flex align-items-center gap-2">
                <span class="badge bg-primary rounded-pill">B</span>
                <span>Clinical Diet Order</span>
            </h6>
            <span class="text-muted small">Single primary therapeutic diet per order</span>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-12">
                    <label for="diet_type" class="form-label fw-semibold small">
                        Primary Diet Type <span class="text-danger">*</span>
                    </label>
                    <select name="diet_type" id="diet_type" class="form-select @error('diet_type') is-invalid @enderror" required>
                        <option value="">— Select Primary Diet Type —</option>
                        @foreach($dietTypes as $type)
                            <option value="{{ $type }}" {{ $currentDietType === $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                    @error('diet_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                {{-- Special NPO (Nothing by Mouth) Safety Warning & Discontinuation Plan --}}
                <div class="col-12 {{ $isNpoSelected ? '' : 'd-none' }}" id="npo-warning-panel">
                    <div class="alert alert-danger border-danger mb-0" style="border-radius: 0.65rem;">
                        <div class="fw-bold mb-1">
                            <i class="bi bi-exclamation-octagon-fill me-1"></i>NPO (Nothing by Mouth) Clinical Order Warning
                        </div>
                        <p class="small mb-2">
                            <strong>NPO means strict Nothing by Mouth.</strong> This order will be flagged for Dietitian and clinical staff review. Ordinary oral meal plans will NOT be generated. Oral food texture, oral fluid consistency, and oral feeding instructions cannot be submitted with an NPO order. Medication/IV fluid exceptions remain governed by separate clinical orders. Only the ordering Doctor may discontinue an NPO order.
                        </p>
                        <div>
                            <label for="npo_discontinuation_plan" class="form-label fw-semibold small mb-1">
                                NPO Discontinuation / Reassessment Plan <span class="text-danger" id="npo-plan-req-star">*</span>
                            </label>
                            <input type="text"
                                   name="npo_discontinuation_plan"
                                   id="npo_discontinuation_plan"
                                   class="form-control form-control-sm @error('npo_discontinuation_plan') is-invalid @enderror"
                                   maxlength="500"
                                   placeholder="e.g. NPO starting midnight prior to surgery; reassess post-op bowel sounds for diet advancement..."
                                   value="{{ $currentNpoPlan }}">
                            <div class="form-text text-dark small">Required when Duration is "Until Discontinued" (or specify an End Date in Section E).</div>
                            @error('npo_discontinuation_plan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                {{-- Oral Intake Modifiers (Hidden/Cleared when NPO is active) --}}
                <div class="col-md-4 oral-diet-field {{ $isNpoSelected ? 'd-none' : '' }}">
                    <label for="food_texture" class="form-label fw-semibold small">Food Texture / Consistency</label>
                    <select name="food_texture" id="food_texture" class="form-select @error('food_texture') is-invalid @enderror" {{ $isNpoSelected ? 'disabled' : '' }}>
                        <option value="">— Optional / Not Indicated —</option>
                        @foreach($foodTextures as $tex)
                            <option value="{{ $tex }}" {{ $currentTexture === $tex ? 'selected' : '' }}>{{ $tex }}</option>
                        @endforeach
                    </select>
                    @error('food_texture')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4 oral-diet-field {{ $isNpoSelected ? 'd-none' : '' }}">
                    <label for="fluid_consistency" class="form-label fw-semibold small">Fluid Consistency</label>
                    <select name="fluid_consistency" id="fluid_consistency" class="form-select @error('fluid_consistency') is-invalid @enderror" {{ $isNpoSelected ? 'disabled' : '' }}>
                        <option value="">— Optional / Not Applicable —</option>
                        @foreach($fluidConsistencies as $fc)
                            <option value="{{ $fc }}" {{ $currentFluidCon === $fc ? 'selected' : '' }}>{{ $fc }}</option>
                        @endforeach
                    </select>
                    @error('fluid_consistency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label for="fluid_restriction_ml" class="form-label fw-semibold small">Fluid Restriction (Optional)</label>
                    <div class="input-group">
                        <input type="number"
                               name="fluid_restriction_ml"
                               id="fluid_restriction_ml"
                               class="form-control @error('fluid_restriction_ml') is-invalid @enderror"
                               min="1"
                               max="10000"
                               step="1"
                               placeholder="e.g. 1500"
                               value="{{ $currentFluidMl }}">
                        <span class="input-group-text small bg-light fw-semibold">mL / 24 hours</span>
                    </div>
                    @error('fluid_restriction_ml')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <div class="col-12 oral-diet-field {{ $isNpoSelected ? 'd-none' : '' }}">
                    <label class="form-label fw-semibold small d-block mb-2">Feeding Instructions <span class="text-muted fw-normal">(Optional — clinical oral intake precautions)</span></label>
                    <div class="row g-2">
                        @foreach($feedingInstructions as $idx => $fi)
                            <div class="col-sm-6 col-md-3">
                                <div class="form-check p-2.5 ps-4 rounded border bg-light h-100">
                                    <input class="form-check-input feeding-instruction-cb"
                                           type="checkbox"
                                           name="feeding_instructions[]"
                                           value="{{ $fi }}"
                                           id="fi_{{ $idx }}"
                                           {{ in_array($fi, $currentFeeding, true) ? 'checked' : '' }}
                                           {{ $isNpoSelected ? 'disabled' : '' }}>
                                    <label class="form-check-label small fw-semibold" for="fi_{{ $idx }}">{{ $fi }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @error('feeding_instructions')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror

                    <div id="feeding-other-wrap" class="mt-2 {{ in_array('Other Clinical Instructions', $currentFeeding, true) && ! $isNpoSelected ? '' : 'd-none' }}">
                        <label for="feeding_instructions_other" class="form-label small fw-semibold">Specify Other Feeding Instructions <span class="text-danger">*</span></label>
                        <input type="text"
                               name="feeding_instructions_other"
                               id="feeding_instructions_other"
                               class="form-control form-control-sm @error('feeding_instructions_other') is-invalid @enderror"
                               maxlength="500"
                               placeholder="Describe specific oral feeding clinical instructions..."
                               value="{{ $currentFeedingOther }}"
                               {{ $isNpoSelected ? 'disabled' : '' }}>
                        @error('feeding_instructions_other')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION C — PATIENT DIETARY SAFETY
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="card border-0 shadow-sm" style="border-radius: 0.75rem;">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold text-danger d-flex align-items-center gap-2">
                <span class="badge bg-danger rounded-pill">C</span>
                <span>Patient Dietary Safety</span>
            </h6>
            <span class="text-muted small">Allergies, intolerances, and restrictions are tracked separately</span>
        </div>
        <div class="card-body p-4 d-flex flex-column gap-4">
            {{-- 1. Known Food Allergies (Documented Read-Only Warning + Additional Order Allergies) --}}
            <div>
                <div class="fw-bold small text-danger mb-2">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>Known Food Allergies
                </div>

                <div id="documented-allergies-warning" class="alert alert-danger border-danger py-2.5 px-3 small mb-3 {{ ! empty($docAllergies) ? '' : 'd-none' }}">
                    <div class="fw-bold mb-1"><i class="bi bi-shield-exclamation me-1"></i>Documented Patient Food Allergies (Preserved Read-Only — Never Overwritten):</div>
                    <div id="documented-allergies-chips" class="d-flex flex-wrap gap-1.5">
                        @foreach($docAllergies as $da)
                            <span class="badge bg-danger text-white px-2.5 py-1">{{ $da }}</span>
                        @endforeach
                    </div>
                </div>
                <div id="documented-allergies-none" class="text-muted small mb-2 {{ ! empty($docAllergies) ? 'd-none' : '' }}">
                    <i class="bi bi-info-circle me-1"></i>No previously documented food allergies found in existing diet records for this patient.
                </div>

                <label class="form-label small fw-semibold mb-1" for="add-allergy-input">Additional Food Allergies for This Order</label>
                <div class="input-group input-group-sm mb-2">
                    <input type="text" id="add-allergy-input" class="form-control" placeholder="Type food allergy (e.g. Shellfish, Peanuts) and press Add..." maxlength="120">
                    <button type="button" class="btn btn-outline-danger fw-semibold" id="add-allergy-btn"><i class="bi bi-plus-lg me-1"></i>Add Allergy</button>
                </div>
                <div class="d-flex flex-wrap gap-1 mb-2">
                    @foreach($commonAllergies as $preset)
                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill tag-preset-btn" data-target="allergies" data-value="{{ $preset }}" style="font-size: 0.72rem;">+ {{ $preset }}</button>
                    @endforeach
                </div>
                <div id="allergies-chips-container" class="d-flex flex-wrap gap-1.5"></div>
                @error('additional_allergies')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @error('additional_allergies.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>

            {{-- 2. Food Intolerances (Strictly Separate from Allergies) --}}
            <div class="border-top pt-3">
                <label class="form-label fw-bold small text-warning-emphasis mb-1" for="add-intolerance-input">
                    <i class="bi bi-bandaid me-1"></i>Food Intolerances <span class="text-muted fw-normal">(Separate from confirmed food allergies)</span>
                </label>
                <div class="input-group input-group-sm mb-2">
                    <input type="text" id="add-intolerance-input" class="form-control" placeholder="e.g. Lactose Intolerance, Gluten Intolerance..." maxlength="120">
                    <button type="button" class="btn btn-outline-warning text-dark fw-semibold" id="add-intolerance-btn"><i class="bi bi-plus-lg me-1"></i>Add Intolerance</button>
                </div>
                <div class="d-flex flex-wrap gap-1 mb-2">
                    @foreach($commonIntolerances as $preset)
                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill tag-preset-btn" data-target="intolerances" data-value="{{ $preset }}" style="font-size: 0.72rem;">+ {{ $preset }}</button>
                    @endforeach
                </div>
                <div id="intolerances-chips-container" class="d-flex flex-wrap gap-1.5"></div>
                @error('food_intolerances')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @error('food_intolerances.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>

            {{-- 3. Food Restrictions (Strictly Separate from Allergies & Intolerances) --}}
            <div class="border-top pt-3">
                <label class="form-label fw-bold small text-primary mb-1" for="add-restriction-input">
                    <i class="bi bi-slash-circle me-1"></i>Food Restrictions <span class="text-muted fw-normal">(Therapeutic, cultural, or religious exclusions)</span>
                </label>
                <div class="input-group input-group-sm mb-2">
                    <input type="text" id="add-restriction-input" class="form-control" placeholder="e.g. Avoid Added Sugar, Avoid Salty Foods, Halal..." maxlength="120">
                    <button type="button" class="btn btn-outline-primary fw-semibold" id="add-restriction-btn"><i class="bi bi-plus-lg me-1"></i>Add Restriction</button>
                </div>
                <div class="d-flex flex-wrap gap-1 mb-2">
                    @foreach($commonRestrictions as $preset)
                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill tag-preset-btn" data-target="restrictions" data-value="{{ $preset }}" style="font-size: 0.72rem;">+ {{ $preset }}</button>
                    @endforeach
                </div>
                <div id="restrictions-chips-container" class="d-flex flex-wrap gap-1.5"></div>
                @error('food_restrictions_list')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @error('food_restrictions_list.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION D — CLINICAL INFORMATION
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="card border-0 shadow-sm" style="border-radius: 0.75rem;">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold text-primary d-flex align-items-center gap-2">
                <span class="badge bg-primary rounded-pill">D</span>
                <span>Clinical Information</span>
            </h6>
            <span class="text-muted small">Does not alter the patient's official diagnosis chart</span>
        </div>
        <div class="card-body p-4 d-flex flex-column gap-3">
            <div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                    <label for="clinical_indication" class="form-label fw-semibold small mb-0">
                        Primary Diagnosis / Clinical Indication <span class="text-danger">*</span>
                    </label>
                    <button type="button"
                            id="use-diagnosis-suggestion-btn"
                            class="btn btn-xs btn-outline-primary {{ ! empty($ctx['diagnosis_suggestion']) ? '' : 'd-none' }}"
                            data-suggestion="{{ $ctx['diagnosis_suggestion'] ?? '' }}">
                        <i class="bi bi-clipboard-plus me-1"></i>Use Existing Encounter Diagnosis
                    </button>
                </div>
                <textarea name="clinical_indication"
                          id="clinical_indication"
                          rows="2"
                          maxlength="1000"
                          class="form-control @error('clinical_indication') is-invalid @enderror"
                          placeholder="Document the primary diagnosis or clinical reason supporting this therapeutic diet order..."
                          required>{{ $currentIndication }}</textarea>
                @error('clinical_indication')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div>
                <label for="clinical_notes" class="form-label fw-semibold small">
                    Clinical Notes / Special Instructions <span class="text-muted fw-normal">(Optional, max 2,000 characters)</span>
                </label>
                <textarea name="clinical_notes"
                          id="clinical_notes"
                          rows="3"
                          maxlength="2000"
                          class="form-control @error('clinical_notes') is-invalid @enderror"
                          placeholder="Patient-specific medical dietary instructions, glycemic monitoring coordination, swallowing precautions...">{{ $currentNotes }}</textarea>
                @error('clinical_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div>
                <label for="nutrition_considerations" class="form-label fw-semibold small">
                    Relevant Nutrition Considerations <span class="text-muted fw-normal">(Optional — clinical context for the Dietitian's assessment)</span>
                </label>
                <textarea name="nutrition_considerations"
                          id="nutrition_considerations"
                          rows="2"
                          maxlength="2000"
                          class="form-control @error('nutrition_considerations') is-invalid @enderror"
                          placeholder="Recent weight loss, poor oral intake, wound healing demands, relevant labs (e.g. K+, HbA1c, albumin)...">{{ $currentConsiderations }}</textarea>
                @error('nutrition_considerations')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION E — ORDER SCHEDULE
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="card border-0 shadow-sm" style="border-radius: 0.75rem;">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold text-primary d-flex align-items-center gap-2">
                <span class="badge bg-primary rounded-pill">E</span>
                <span>Order Schedule</span>
            </h6>
            <span class="text-muted small">Hospital local date &amp; time</span>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-5">
                    <label for="effective_at" class="form-label fw-semibold small">
                        Effective Date &amp; Time <span class="text-danger">*</span>
                    </label>
                    <input type="datetime-local"
                           name="effective_at"
                           id="effective_at"
                           class="form-control @error('effective_at') is-invalid @enderror"
                           value="{{ $currentEffective }}"
                           required>
                    @error('effective_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-7">
                    <label class="form-label fw-semibold small d-block">Duration <span class="text-danger">*</span></label>
                    <div class="d-flex flex-wrap gap-3 pt-1">
                        @foreach($durationTypes as $dt)
                            <div class="form-check">
                                <input class="form-check-input duration-type-radio"
                                       type="radio"
                                       name="duration_type"
                                       id="dur_{{ \Illuminate\Support\Str::slug($dt) }}"
                                       value="{{ $dt }}"
                                       {{ $currentDuration === $dt ? 'checked' : '' }}
                                       required>
                                <label class="form-check-label small fw-semibold" for="dur_{{ \Illuminate\Support\Str::slug($dt) }}">
                                    {{ $dt }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                    @error('duration_type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6 {{ $currentDuration === 'Specify End Date' ? '' : 'd-none' }}" id="end-date-wrap">
                    <label for="end_date" class="form-label fw-semibold small">
                        Order End Date <span class="text-danger">*</span>
                    </label>
                    <input type="date"
                           name="end_date"
                           id="end_date"
                           class="form-control @error('end_date') is-invalid @enderror"
                           value="{{ $currentEndDate }}"
                           {{ $currentDuration === 'Specify End Date' ? 'required' : '' }}>
                    <div class="form-text small">Must be later than the effective date.</div>
                    @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label for="review_date" class="form-label fw-semibold small">
                        Recommended Review Date <span class="text-muted fw-normal">(Optional)</span>
                    </label>
                    <input type="date"
                           name="review_date"
                           id="review_date"
                           class="form-control @error('review_date') is-invalid @enderror"
                           value="{{ $currentReviewDate }}">
                    <div class="form-text small">Cannot be earlier than the effective date.</div>
                    @error('review_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
        <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <a href="{{ $isEdit ? route('diet.requests.show', $dietRequest) : route('diet.requests.index') }}" class="btn btn-outline-secondary">
                Cancel
            </a>
            <button type="submit" id="diet-order-submit-btn" class="btn btn-primary fw-semibold px-4">
                <i class="bi {{ $isEdit ? 'bi-check2-circle' : 'bi-send' }} me-1"></i>
                {{ $isEdit ? 'Save Clinical Order Changes' : 'Submit Clinical Diet Order' }}
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const NPO_VALUE = @json(\App\Models\DietRequest::NPO_DIET_TYPE);
    const contextUrlTemplate = @json(route('diet.requests.patient-context', ['patient' => '__ID__']));

    // ── 1. Searchable Patient Live Autocomplete + Auto Encounter/Allergy Fetch ──
    const searchInput   = document.getElementById('diet-patient-search');
    const hiddenId      = document.getElementById('diet_patient_id');
    const clearBtn      = document.getElementById('diet-patient-clear');
    const dropdown      = document.getElementById('diet-patient-dropdown');
    const matchCountEl  = document.getElementById('diet-patient-match-count');
    const emptyStateEl  = document.getElementById('diet-patient-empty-state');
    const options       = Array.from(document.querySelectorAll('.diet-patient-option'));

    function setOptionVisible(opt, visible) {
        if (visible) {
            opt.classList.remove('d-none');
            opt.classList.add('d-flex');
        } else {
            opt.classList.remove('d-flex');
            opt.classList.add('d-none');
        }
    }

    function filterPatientOptions(query) {
        const q = (query || '').trim().toLowerCase();
        let shown = 0;
        options.forEach(opt => {
            const hay = (opt.dataset.search || '').toLowerCase();
            const match = !q || hay.includes(q);
            setOptionVisible(opt, match);
            if (match) shown++;
        });
        if (matchCountEl) matchCountEl.textContent = `${shown} matching ${shown === 1 ? 'patient' : 'patients'}`;
        if (emptyStateEl) emptyStateEl.classList.toggle('d-none', shown > 0);
    }

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }

    function applyPatientContext(ctx) {
        const encStatusEl = document.getElementById('encounter-status-display');
        const encWardEl   = document.getElementById('encounter-ward-display');
        const docWarnEl   = document.getElementById('documented-allergies-warning');
        const docNoneEl   = document.getElementById('documented-allergies-none');
        const docChipsEl  = document.getElementById('documented-allergies-chips');
        const diagBtn     = document.getElementById('use-diagnosis-suggestion-btn');

        if (!ctx) return;

        const adm = ctx.admission || {};
        if (encStatusEl) {
            encStatusEl.innerHTML = adm.is_admitted
                ? `<span class="badge bg-success">Active Admission</span> <span class="fw-semibold font-monospace small">${escapeHtml(adm.admission_no || 'Inpatient')}</span>`
                : `<span class="badge bg-secondary">No Active Admission (${escapeHtml(adm.status || 'Outpatient')})</span>`;
        }
        if (encWardEl) {
            encWardEl.innerHTML = adm.is_admitted
                ? `<i class="bi bi-hospital text-primary me-1"></i>${escapeHtml(adm.ward_room || 'General Inpatient Ward')}`
                : `<span class="text-muted">Not applicable — patient has no active inpatient admission.</span>`;
        }

        const docAllergies = Array.isArray(ctx.documented_allergies) ? ctx.documented_allergies : [];
        if (docChipsEl && docWarnEl && docNoneEl) {
            if (docAllergies.length > 0) {
                docChipsEl.innerHTML = docAllergies.map(a => `<span class="badge bg-danger text-white px-2.5 py-1">${escapeHtml(a)}</span>`).join('');
                docWarnEl.classList.remove('d-none');
                docNoneEl.classList.add('d-none');
            } else {
                docChipsEl.innerHTML = '';
                docWarnEl.classList.add('d-none');
                docNoneEl.classList.remove('d-none');
            }
        }

        if (diagBtn) {
            if (ctx.diagnosis_suggestion) {
                diagBtn.dataset.suggestion = ctx.diagnosis_suggestion;
                diagBtn.classList.remove('d-none');
            } else {
                diagBtn.dataset.suggestion = '';
                diagBtn.classList.add('d-none');
            }
        }
    }

    function fetchPatientContext(patientId) {
        if (!patientId) return;
        const url = contextUrlTemplate.replace('__ID__', encodeURIComponent(patientId));
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.ok ? r.json() : null)
            .then(data => { if (data) applyPatientContext(data); })
            .catch(() => {});
    }

    if (searchInput && dropdown) {
        searchInput.addEventListener('focus', () => {
            filterPatientOptions(searchInput.value);
            dropdown.classList.remove('d-none');
        });
        searchInput.addEventListener('input', () => {
            hiddenId.value = '';
            clearBtn?.classList.add('d-none');
            filterPatientOptions(searchInput.value);
            dropdown.classList.remove('d-none');
        });
        options.forEach(opt => {
            opt.addEventListener('click', () => {
                hiddenId.value = opt.dataset.id;
                searchInput.value = opt.dataset.label;
                dropdown.classList.add('d-none');
                clearBtn?.classList.remove('d-none');
                fetchPatientContext(opt.dataset.id);
            });
        });
        clearBtn?.addEventListener('click', () => {
            hiddenId.value = '';
            searchInput.value = '';
            clearBtn.classList.add('d-none');
            filterPatientOptions('');
            searchInput.focus();
        });
        document.addEventListener('click', (e) => {
            const box = document.getElementById('diet-patient-combobox');
            if (box && !box.contains(e.target)) {
                dropdown.classList.add('d-none');
            }
        });
    }

    // Diagnosis suggestion button
    document.getElementById('use-diagnosis-suggestion-btn')?.addEventListener('click', function () {
        const box = document.getElementById('clinical_indication');
        if (box && this.dataset.suggestion) {
            box.value = this.dataset.suggestion;
            box.focus();
        }
    });

    // ── 2. Conditional NPO & Feeding Instructions Logic ──
    const dietTypeSelect = document.getElementById('diet_type');
    const npoPanel       = document.getElementById('npo-warning-panel');
    const oralFields     = document.querySelectorAll('.oral-diet-field');
    const feedingOtherWrap = document.getElementById('feeding-other-wrap');
    const feedingCheckboxes = document.querySelectorAll('.feeding-instruction-cb');

    function syncFeedingOther() {
        const otherCb = Array.from(feedingCheckboxes).find(cb => cb.value === 'Other Clinical Instructions');
        const isNpo = dietTypeSelect && dietTypeSelect.value === NPO_VALUE;
        if (feedingOtherWrap) {
            feedingOtherWrap.classList.toggle('d-none', isNpo || !(otherCb && otherCb.checked));
        }
    }

    function syncNpoState() {
        if (!dietTypeSelect) return;
        const isNpo = dietTypeSelect.value === NPO_VALUE;
        npoPanel?.classList.toggle('d-none', !isNpo);
        oralFields.forEach(wrap => {
            wrap.classList.toggle('d-none', isNpo);
            wrap.querySelectorAll('select, input').forEach(el => {
                el.disabled = isNpo;
                if (isNpo) {
                    if (el.type === 'checkbox') el.checked = false;
                    else el.value = '';
                }
            });
        });
        syncFeedingOther();
    }

    dietTypeSelect?.addEventListener('change', syncNpoState);
    feedingCheckboxes.forEach(cb => cb.addEventListener('change', syncFeedingOther));

    // ── 3. Conditional Duration End Date Logic ──
    const durationRadios = document.querySelectorAll('.duration-type-radio');
    const endDateWrap    = document.getElementById('end-date-wrap');
    const endDateInput   = document.getElementById('end_date');

    function syncDurationState() {
        const selected = Array.from(durationRadios).find(r => r.checked)?.value || 'Until Discontinued';
        const showEnd = selected === 'Specify End Date';
        endDateWrap?.classList.toggle('d-none', !showEnd);
        if (endDateInput) {
            endDateInput.required = showEnd;
            if (!showEnd) endDateInput.value = '';
        }
    }
    durationRadios.forEach(r => r.addEventListener('change', syncDurationState));

    // ── 4. Multi-Entry Tag Chip Managers (Allergies, Intolerances, Restrictions) ──
    const tagStores = {
        allergies: {
            items: @json(array_values($initAddAllergies)),
            inputName: 'additional_allergies[]',
            containerId: 'allergies-chips-container',
            inputId: 'add-allergy-input',
            btnId: 'add-allergy-btn',
            badgeClass: 'bg-danger-subtle text-danger border border-danger-subtle',
        },
        intolerances: {
            items: @json(array_values($initIntolerances)),
            inputName: 'food_intolerances[]',
            containerId: 'intolerances-chips-container',
            inputId: 'add-intolerance-input',
            btnId: 'add-intolerance-btn',
            badgeClass: 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        },
        restrictions: {
            items: @json(array_values($initRestrictions)),
            inputName: 'food_restrictions_list[]',
            containerId: 'restrictions-chips-container',
            inputId: 'add-restriction-input',
            btnId: 'add-restriction-btn',
            badgeClass: 'bg-primary-subtle text-primary border border-primary-subtle',
        },
    };

    function renderTags(key) {
        const store = tagStores[key];
        const container = document.getElementById(store.containerId);
        if (!container) return;

        container.innerHTML = '';
        store.items.forEach((val, idx) => {
            const chip = document.createElement('span');
            chip.className = `badge ${store.badgeClass} d-inline-flex align-items-center gap-1.5 px-2.5 py-1.5 small`;
            chip.innerHTML = `
                <span>${escapeHtml(val)}</span>
                <input type="hidden" name="${store.inputName}" value="${escapeHtml(val)}">
                <button type="button" class="btn-close" style="font-size: 0.55rem;" aria-label="Remove ${escapeHtml(val)}"></button>
            `;
            chip.querySelector('button').addEventListener('click', () => {
                store.items.splice(idx, 1);
                renderTags(key);
            });
            container.appendChild(chip);
        });
    }

    function addTag(key, rawValue) {
        const store = tagStores[key];
        const clean = String(rawValue || '').trim();
        if (!clean) return;
        const exists = store.items.some(i => i.toLowerCase() === clean.toLowerCase());
        if (!exists) {
            store.items.push(clean);
            renderTags(key);
        }
    }

    Object.keys(tagStores).forEach(key => {
        const store = tagStores[key];
        const inp = document.getElementById(store.inputId);
        const btn = document.getElementById(store.btnId);
        btn?.addEventListener('click', () => {
            addTag(key, inp?.value);
            if (inp) { inp.value = ''; inp.focus(); }
        });
        inp?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                addTag(key, inp.value);
                inp.value = '';
            }
        });
        renderTags(key);
    });

    document.querySelectorAll('.tag-preset-btn').forEach(btn => {
        btn.addEventListener('click', () => addTag(btn.dataset.target, btn.dataset.value));
    });

    // ── 5. Prevent Duplicate Submissions ──
    const formEl = document.getElementById('clinical-diet-order-form');
    const submitBtn = document.getElementById('diet-order-submit-btn');
    formEl?.addEventListener('submit', function () {
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span>Submitting...';
        }
    });
});
</script>
@endpush
