@extends('layouts.app')
@section('title', 'Create Laboratory Request')
@section('page-title', 'Create Laboratory Request')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.requests.index') }}">Lab Requests</a></li>
    <li class="breadcrumb-item active">Create Laboratory Request</li>
@endsection

@section('content')
<style>
    .lis-create-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }
    .lis-section-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: rgba(15, 118, 110, 0.12);
        color: #0f766e;
        font-size: 0.75rem;
        font-weight: 700;
        margin-right: 0.5rem;
    }
    .lis-patient-results {
        max-height: 230px;
        overflow-y: auto;
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        background: #fff;
    }
    .lis-patient-option {
        display: flex;
        justify-content: space-between;
        align-items: center;
        width: 100%;
        text-align: left;
        border: 0;
        border-bottom: 1px solid #f1f5f9;
        background: transparent;
        padding: 0.55rem 0.75rem;
        cursor: pointer;
    }
    .lis-patient-option:last-child { border-bottom: 0; }
    .lis-patient-option:hover,
    .lis-patient-option:focus,
    .lis-patient-option.is-highlighted {
        background: #f0fdfa;
        outline: none;
    }
    .lis-selected-patient-box {
        border: 1px solid #99f6e4;
        background: #f0fdfa;
        border-radius: 0.5rem;
        padding: 0.75rem 0.9rem;
    }
    .lis-category-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        width: 100%;
        border: 0;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        padding: 0.55rem 0.85rem;
        font-size: 0.82rem;
        font-weight: 700;
        color: #1e293b;
        cursor: pointer;
    }
    .lis-category-header:hover { background: #f1f5f9; }
    .lis-test-row {
        display: flex;
        align-items: flex-start;
        gap: 0.6rem;
        padding: 0.5rem 0.85rem;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        margin: 0;
        transition: background-color 0.12s ease;
    }
    .lis-test-row:hover { background: #f8fafc; }
    .lis-test-row.is-selected {
        background: #f0fdfa;
        border-left: 3px solid #0f766e;
        padding-left: calc(0.85rem - 3px);
    }
    .lis-test-scroll {
        max-height: 440px;
        overflow-y: auto;
    }
    .lis-selected-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.22rem 0.55rem;
        border-radius: 999px;
        font-size: 0.76rem;
        background: #e6f4f1;
        color: #115e59;
        border: 1px solid #99f6e4;
    }
    .lis-selected-chip button {
        border: 0;
        background: transparent;
        color: #0f766e;
        padding: 0;
        line-height: 1;
        font-weight: 700;
        cursor: pointer;
    }
    .lis-sticky-col {
        position: sticky;
        top: 1rem;
    }
</style>

{{-- Page Header --}}
<div class="lis-create-header">
    <div>
        <h4 class="fw-bold mb-1 text-dark">Create Laboratory Request</h4>
        <p class="text-muted small mb-0">
            Submit laboratory tests for a patient. Specimen requirements are automatically determined from the selected tests.
        </p>
    </div>
    <a href="{{ route('lab.requests.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Laboratory Requests
    </a>
</div>

<form method="POST" action="{{ route('lab.requests.store') }}" id="createLabRequestForm" novalidate>
    @csrf
    <input type="hidden" name="_submission_token" value="{{ $submissionToken }}">
    <input type="hidden" name="redirect_to" value="show">
    <input type="hidden" name="patient_id" id="selectedPatientId" value="{{ old('patient_id') }}">

    <div class="row g-3 align-items-start">
        {{-- Left Column: Sections 1, 2, 3 --}}
        <div class="col-lg-7">

            {{-- Section 1: Patient Information --}}
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">
                        <span class="lis-section-num">1</span>Patient Information <span class="text-danger">*</span>
                    </span>
                    <span class="text-muted small">Search by name or Patient ID</span>
                </div>
                <div class="card-body">
                    {{-- Selected Patient Summary (shown after selection) --}}
                    <div id="selectedPatientSummary" class="lis-selected-patient-box d-none">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <div>
                                <div class="text-uppercase text-muted fw-semibold" style="font-size: 0.68rem; letter-spacing: 0.04em;">Selected Patient</div>
                                <div id="selPatName" class="fw-bold text-dark fs-6"></div>
                                <div class="small text-muted d-flex flex-wrap gap-2 mt-1">
                                    <span>Patient ID: <strong id="selPatNo" class="font-monospace text-dark"></strong></span>
                                    <span id="selPatMeta"></span>
                                </div>
                            </div>
                            <button type="button" id="changePatientBtn" class="btn btn-sm btn-outline-secondary py-0 px-2">
                                <i class="bi bi-arrow-repeat me-1"></i>Change Patient
                            </button>
                        </div>
                    </div>

                    {{-- Searchable Patient Selector --}}
                    <div id="patientSearchWrap">
                        <label for="patientSearchInput" class="form-label small fw-semibold mb-1">
                            Search Patient <span class="text-danger">*</span>
                        </label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="bi bi-person-search"></i></span>
                            <input type="text"
                                   id="patientSearchInput"
                                   class="form-control @error('patient_id') is-invalid @enderror"
                                   placeholder="Type patient name or Patient ID (e.g., PAT-2026-0001)…"
                                   autocomplete="off"
                                   aria-label="Search patient by name or Patient ID"
                                   aria-controls="patientSearchResults"
                                   aria-expanded="false">
                            <button type="button" id="clearPatientSearchBtn" class="btn btn-outline-secondary d-none" aria-label="Clear patient search">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>

                        <div id="patientSearchHelper" class="form-text small">
                            Start typing a patient's name or Patient ID, or click the field to browse available patients.
                        </div>

                        <div id="patientSearchResults" class="lis-patient-results mt-2 d-none" role="listbox" aria-label="Patient search results"></div>
                    </div>

                    @error('patient_id')
                        <div class="text-danger small mt-2"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Section 2: Request Information --}}
            <div class="card mb-3">
                <div class="card-header fw-semibold">
                    <span class="lis-section-num">2</span>Request Information
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold d-block mb-1">Priority <span class="text-danger">*</span></label>
                        @php $currentPriority = old('priority', 'Routine'); @endphp
                        <div class="d-flex flex-wrap gap-2" role="radiogroup" aria-label="Laboratory request priority">
                            @foreach([
                                'Routine'   => ['class' => 'btn-outline-secondary', 'desc' => 'Standard price'],
                                'Urgent'    => ['class' => 'btn-outline-warning', 'desc' => 'Priority processing'],
                                'STAT'      => ['class' => 'btn-outline-danger', 'desc' => 'STAT surcharge'],
                                'Emergency' => ['class' => 'btn-outline-dark', 'desc' => 'Emergency surcharge'],
                            ] as $prio => $meta)
                                <div>
                                    <input type="radio"
                                           class="btn-check priority-radio"
                                           name="priority"
                                           id="priority_{{ strtolower($prio) }}"
                                           value="{{ $prio }}"
                                           {{ $currentPriority === $prio ? 'checked' : '' }}
                                           required>
                                    <label class="btn btn-sm {{ $meta['class'] }}" for="priority_{{ strtolower($prio) }}">
                                        <strong>{{ $prio }}</strong>
                                        <span class="d-none d-sm-inline small opacity-75 ms-1">({{ $meta['desc'] }})</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('priority')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label for="clinicalNotesInput" class="form-label small fw-semibold mb-1">
                            Clinical Notes <span class="text-muted fw-normal">(Optional)</span>
                        </label>
                        <textarea name="clinical_notes"
                                  id="clinicalNotesInput"
                                  class="form-control form-control-sm @error('clinical_notes') is-invalid @enderror"
                                  rows="3"
                                  maxlength="1000"
                                  placeholder="Enter relevant clinical history, diagnosis, or reason for laboratory testing.">{{ old('clinical_notes') }}</textarea>
                        @error('clinical_notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Section 3: Laboratory Test Selection --}}
            <div class="card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="fw-semibold">
                        <span class="lis-section-num">3</span>Laboratory Test Selection <span class="text-danger">*</span>
                    </span>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary" id="selectedTestsCountBadge">0 selected</span>
                        <button type="button" id="toggleAllCategoriesBtn" class="btn btn-xs btn-outline-secondary" style="font-size:.74rem;padding:2px 8px">
                            Collapse All
                        </button>
                    </div>
                </div>

                <div class="card-body pb-2 border-bottom">
                    <label for="testSearchInput" class="form-label small fw-semibold mb-1">Search Laboratory Tests</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text"
                               id="testSearchInput"
                               class="form-control"
                               placeholder="Filter tests by test name, test code, or category…"
                               autocomplete="off"
                               aria-label="Search laboratory tests by name, code, or category">
                        <button type="button" id="clearTestSearchBtn" class="btn btn-outline-secondary d-none" aria-label="Clear test search">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>

                    {{-- Selected Tests Quick Summary Chips --}}
                    <div id="selectedTestsChipsWrap" class="mt-2 d-none">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted" style="font-size: 0.74rem;">Selected Tests (click &times; to remove):</span>
                            <button type="button" id="clearAllTestsBtn" class="btn btn-link btn-sm p-0 text-danger text-decoration-none" style="font-size: 0.74rem;">
                                Clear All
                            </button>
                        </div>
                        <div id="selectedTestsChips" class="d-flex flex-wrap gap-1"></div>
                    </div>

                    @error('tests')
                        <div class="alert alert-danger py-2 px-3 small mt-2 mb-0">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="lis-test-scroll" id="testCategoriesContainer">
                    @php $oldTests = array_map('intval', (array) old('tests', [])); @endphp
                    @forelse($groupedTests as $catName => $tests)
                        @php $catSlug = 'cat_' . md5($catName); @endphp
                        <div class="lis-category-block" data-category="{{ strtolower($catName) }}">
                            <button type="button"
                                    class="lis-category-header"
                                    data-target="{{ $catSlug }}"
                                    aria-expanded="true">
                                <span>
                                    <i class="bi bi-chevron-down me-1 lis-cat-chevron"></i>
                                    {{ $catName }}
                                </span>
                                <span class="d-flex align-items-center gap-2">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle d-none lis-cat-selected-badge" style="font-size: 0.68rem;">0 selected</span>
                                    <span class="text-muted fw-normal small lis-cat-count">{{ $tests->count() }}</span>
                                </span>
                            </button>
                            <div class="lis-category-body" id="{{ $catSlug }}">
                                @foreach($tests as $test)
                                    @php $isChecked = in_array($test->id, $oldTests, true); @endphp
                                    <label class="lis-test-row {{ $isChecked ? 'is-selected' : '' }}"
                                           for="test_{{ $test->id }}"
                                           data-search="{{ strtolower($test->name . ' ' . $test->code . ' ' . $catName) }}">
                                        <input class="form-check-input mt-1 lab-test-checkbox"
                                               type="checkbox"
                                               name="tests[]"
                                               value="{{ $test->id }}"
                                               id="test_{{ $test->id }}"
                                               {{ $isChecked ? 'checked' : '' }}>
                                        <span class="flex-grow-1 small">
                                            <span class="d-flex flex-wrap align-items-center gap-1">
                                                <span class="fw-semibold text-dark">{{ $test->name }}</span>
                                                <span class="font-monospace text-muted" style="font-size: 0.74rem;">({{ $test->code }})</span>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace" style="font-size: 0.68rem;">₱{{ number_format((float) ($test->price ?? 0), 2) }}</span>
                                                <span class="badge bg-light text-secondary border" style="font-size: 0.65rem;">{{ $catName }}</span>
                                                @if($test->is_panel && $test->panelComponents->isNotEmpty())
                                                    <span class="badge bg-info-subtle text-info-emphasis border" style="font-size: 0.66rem;">Panel &middot; {{ $test->panelComponents->count() }} tests</span>
                                                @endif
                                                @if($test->fasting_required)
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.65rem;">Fasting</span>
                                                @endif
                                            </span>
                                            @if($test->is_panel)
                                                @if($test->hasCompleteSpecimenConfig())
                                                    <span class="text-muted d-block" style="font-size: 0.72rem;">
                                                        Specimens derived from {{ $test->panelComponents->count() }} component test(s)
                                                    </span>
                                                @else
                                                    <span class="text-danger d-block" style="font-size: 0.72rem;">
                                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Panel has component test(s) with incomplete specimen configuration in Test Catalog
                                                    </span>
                                                @endif
                                            @elseif($test->hasCompleteSpecimenConfig())
                                                <span class="text-muted d-block" style="font-size: 0.72rem;">
                                                    {{ $test->specimen_type }} &middot; {{ $test->required_container }}@if($test->min_specimen_volume) &middot; {{ $test->min_specimen_volume }}@endif
                                                </span>
                                            @else
                                                <span class="text-danger d-block" style="font-size: 0.72rem;">
                                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>Incomplete specimen configuration in Test Catalog (missing {{ implode(' & ', $test->getMissingSpecimenFields()) }})
                                                </span>
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="p-4 text-center text-muted small">
                            No active laboratory tests are currently available in the Test Catalog.
                        </div>
                    @endforelse
                    <div id="testNoResultsState" class="p-4 text-center text-muted small d-none">
                        <i class="bi bi-search d-block fs-5 mb-1 opacity-50"></i>
                        No laboratory tests match your search filter.
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Sections 4 & 5 (Sticky Live Preview & Submission) --}}
        <div class="col-lg-5">
            <div class="lis-sticky-col">
                {{-- Section 4: Automatically Generated Specimen Summary --}}
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">
                            <span class="lis-section-num">4</span>Specimens Required
                        </span>
                        <span class="badge bg-light text-dark border" id="previewSpecimenCountBadge">0 Specimen(s)</span>
                    </div>
                    <div class="card-body p-0">
                        <div id="specimenPreviewEmpty" class="p-3 text-center text-muted small">
                            <i class="bi bi-droplet d-block fs-4 mb-1 opacity-50"></i>
                            Select laboratory tests to preview the required physical specimens automatically.
                        </div>

                        <div id="specimenConfigWarning" class="alert alert-danger rounded-0 mb-0 py-2 px-3 small border-0 border-bottom d-none" role="alert">
                            <div class="fw-semibold mb-1">
                                <i class="bi bi-exclamation-octagon-fill me-1"></i>Incomplete Specimen Configuration — Submission Blocked
                            </div>
                            <div id="specimenConfigWarningText"></div>
                        </div>

                        <div id="specimenPreviewTableWrap" class="table-responsive d-none">
                            <table class="table table-sm align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Specimen Type</th>
                                        <th>Container</th>
                                        <th>Associated Tests</th>
                                    </tr>
                                </thead>
                                <tbody id="specimenPreviewTbody"></tbody>
                            </table>
                        </div>

                        <div class="px-3 py-2 bg-light border-top text-muted" style="font-size: 0.72rem;">
                            <i class="bi bi-shield-check me-1 text-success"></i>
                            Derived automatically from the Test Catalog. Unique Specimen IDs are generated only upon submission.
                        </div>
                    </div>
                </div>

                {{-- Section 5: Request Summary & Submission --}}
                <div class="card">
                    <div class="card-header fw-semibold">
                        <span class="lis-section-num">5</span>Request Summary &amp; Submission
                    </div>
                    <div class="card-body">
                        <dl class="row small mb-3">
                            <dt class="col-5 text-muted">Patient</dt>
                            <dd class="col-7 fw-semibold" id="summaryPatient"><span class="text-muted fw-normal">Not selected</span></dd>

                            <dt class="col-5 text-muted">Priority</dt>
                            <dd class="col-7" id="summaryPriority"><span class="badge bg-secondary">Routine</span></dd>

                            <dt class="col-5 text-muted">Selected Tests</dt>
                            <dd class="col-7 fw-semibold" id="summaryTestCount">0</dd>

                            <dt class="col-5 text-muted">Required Specimens</dt>
                            <dd class="col-7 fw-semibold" id="summarySpecimenCount">0</dd>

                            <dt class="col-5 text-muted">Estimated Charges</dt>
                            <dd class="col-7">
                                <span class="font-monospace fw-bold text-success" id="summaryEstimatedTotal">₱0.00</span>
                                <div class="text-muted" style="font-size: 0.7rem;" id="summaryEstimatedBreakdown">Base ₱0.00 + Surcharge ₱0.00</div>
                            </dd>

                            <dt class="col-5 text-muted d-none" id="summaryNotesDt">Clinical Notes</dt>
                            <dd class="col-7 text-muted d-none" id="summaryNotesDd" style="word-break: break-word;"></dd>
                        </dl>

                        <div id="submitValidationHint" class="text-muted small mb-2">
                            <i class="bi bi-info-circle me-1"></i>Select a patient and at least one laboratory test to submit.
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" id="submitLabRequestBtn" class="btn btn-primary" disabled>
                                <i class="bi bi-send me-1"></i>Submit Laboratory Request
                            </button>
                            <a href="{{ route('lab.requests.index') }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const patients = @json($patientsPayload);
    const catalog = @json($testCatalogPayload);

    // ── Section 1: Searchable Patient Selector ──
    const patientIdInput = document.getElementById('selectedPatientId');
    const patientSearchWrap = document.getElementById('patientSearchWrap');
    const patientSearchInput = document.getElementById('patientSearchInput');
    const clearPatientSearchBtn = document.getElementById('clearPatientSearchBtn');
    const patientResultsEl = document.getElementById('patientSearchResults');
    const selectedPatientBox = document.getElementById('selectedPatientSummary');
    const changePatientBtn = document.getElementById('changePatientBtn');

    let selectedPatient = null;
    let highlightedIdx = -1;
    let filteredPatients = [];
    let hasIncompleteSelectedTests = false;

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    function selectPatient(p) {
        selectedPatient = p;
        patientIdInput.value = p ? String(p.id) : '';

        if (p) {
            document.getElementById('selPatName').textContent = p.full_name;
            document.getElementById('selPatNo').textContent = p.patient_no;
            const metaParts = [];
            if (p.patient_type) metaParts.push(p.patient_type);
            if (p.gender) metaParts.push(p.gender);
            if (p.age !== null && p.age !== undefined) metaParts.push(`${p.age} yrs`);
            document.getElementById('selPatMeta').textContent = metaParts.length ? '• ' + metaParts.join(' • ') : '';

            selectedPatientBox.classList.remove('d-none');
            patientSearchWrap.classList.add('d-none');
            patientResultsEl.classList.add('d-none');
        } else {
            selectedPatientBox.classList.add('d-none');
            patientSearchWrap.classList.remove('d-none');
            patientSearchInput.value = '';
            clearPatientSearchBtn.classList.add('d-none');
            patientSearchInput.focus();
            renderPatientResults('');
        }

        updateSummaryAndSubmitState();
    }

    function renderPatientResults(query) {
        const q = (query || '').trim().toLowerCase();
        clearPatientSearchBtn.classList.toggle('d-none', q === '');

        filteredPatients = q === ''
            ? patients.slice(0, 25)
            : patients.filter(p =>
                (p.full_name || '').toLowerCase().includes(q)
                || (p.display_name || '').toLowerCase().includes(q)
                || (p.patient_no || '').toLowerCase().includes(q)
            ).slice(0, 30);

        highlightedIdx = -1;
        patientResultsEl.innerHTML = '';

        if (filteredPatients.length === 0) {
            patientResultsEl.innerHTML = '<div class="p-3 text-center text-muted small">No matching patients found. Check the spelling or Patient ID.</div>';
            patientResultsEl.classList.remove('d-none');
            patientSearchInput.setAttribute('aria-expanded', 'true');
            return;
        }

        filteredPatients.forEach((p, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'lis-patient-option small';
            btn.setAttribute('role', 'option');
            btn.setAttribute('data-idx', String(idx));
            const sub = [p.patient_type, p.gender, (p.age !== null && p.age !== undefined) ? `${p.age} yrs` : null].filter(Boolean).join(' • ');
            btn.innerHTML = `
                <span>
                    <strong class="text-dark d-block">${escapeHtml(p.display_name)}</strong>
                    ${sub ? `<span class="text-muted" style="font-size:0.72rem;">${escapeHtml(sub)}</span>` : ''}
                </span>
                <span class="font-monospace badge bg-light text-dark border">${escapeHtml(p.patient_no)}</span>
            `;
            btn.addEventListener('click', () => selectPatient(p));
            patientResultsEl.appendChild(btn);
        });

        patientResultsEl.classList.remove('d-none');
        patientSearchInput.setAttribute('aria-expanded', 'true');
    }

    patientSearchInput.addEventListener('focus', () => renderPatientResults(patientSearchInput.value));
    patientSearchInput.addEventListener('input', () => renderPatientResults(patientSearchInput.value));
    clearPatientSearchBtn.addEventListener('click', () => {
        patientSearchInput.value = '';
        patientSearchInput.focus();
        renderPatientResults('');
    });
    changePatientBtn.addEventListener('click', () => selectPatient(null));

    patientSearchInput.addEventListener('keydown', function (e) {
        const items = patientResultsEl.querySelectorAll('.lis-patient-option');
        if (!items.length) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            highlightedIdx = Math.min(highlightedIdx + 1, items.length - 1);
            items.forEach((el, i) => el.classList.toggle('is-highlighted', i === highlightedIdx));
            items[highlightedIdx]?.scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            highlightedIdx = Math.max(highlightedIdx - 1, 0);
            items.forEach((el, i) => el.classList.toggle('is-highlighted', i === highlightedIdx));
            items[highlightedIdx]?.scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter' && highlightedIdx >= 0) {
            e.preventDefault();
            selectPatient(filteredPatients[highlightedIdx]);
        } else if (e.key === 'Escape') {
            patientResultsEl.classList.add('d-none');
            patientSearchInput.setAttribute('aria-expanded', 'false');
        }
    });

    // Restore pre-selected patient from old('patient_id')
    if (patientIdInput.value) {
        const pre = patients.find(p => String(p.id) === String(patientIdInput.value));
        if (pre) selectPatient(pre);
    }

    // ── Section 3: Categorized Test Search & Selection ──
    const testSearchInput = document.getElementById('testSearchInput');
    const clearTestSearchBtn = document.getElementById('clearTestSearchBtn');
    const testCheckboxes = Array.from(document.querySelectorAll('.lab-test-checkbox'));
    const selectedChipsWrap = document.getElementById('selectedTestsChipsWrap');
    const selectedChipsEl = document.getElementById('selectedTestsChips');
    const clearAllTestsBtn = document.getElementById('clearAllTestsBtn');
    const toggleAllCatsBtn = document.getElementById('toggleAllCategoriesBtn');
    const noResultsEl = document.getElementById('testNoResultsState');

    document.querySelectorAll('.lis-category-header').forEach(btn => {
        btn.addEventListener('click', function () {
            const target = document.getElementById(this.getAttribute('data-target'));
            const expanded = this.getAttribute('aria-expanded') === 'true';
            this.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            target?.classList.toggle('d-none', expanded);
            const icon = this.querySelector('.lis-cat-chevron');
            if (icon) {
                icon.className = expanded ? 'bi bi-chevron-right me-1 lis-cat-chevron' : 'bi bi-chevron-down me-1 lis-cat-chevron';
            }
        });
    });

    let allCollapsed = false;
    toggleAllCatsBtn.addEventListener('click', function () {
        allCollapsed = !allCollapsed;
        document.querySelectorAll('.lis-category-header').forEach(btn => {
            const target = document.getElementById(btn.getAttribute('data-target'));
            btn.setAttribute('aria-expanded', allCollapsed ? 'false' : 'true');
            target?.classList.toggle('d-none', allCollapsed);
            const icon = btn.querySelector('.lis-cat-chevron');
            if (icon) {
                icon.className = allCollapsed ? 'bi bi-chevron-right me-1 lis-cat-chevron' : 'bi bi-chevron-down me-1 lis-cat-chevron';
            }
        });
        this.textContent = allCollapsed ? 'Expand All' : 'Collapse All';
    });

    function filterTests() {
        const q = (testSearchInput.value || '').trim().toLowerCase();
        clearTestSearchBtn.classList.toggle('d-none', q === '');
        let totalVisible = 0;

        document.querySelectorAll('.lis-category-block').forEach(block => {
            const rows = block.querySelectorAll('.lis-test-row');
            let visibleInCat = 0;
            rows.forEach(row => {
                const hay = row.getAttribute('data-search') || '';
                const match = q === '' || hay.includes(q);
                row.classList.toggle('d-none', !match);
                if (match) visibleInCat++;
            });

            block.classList.toggle('d-none', visibleInCat === 0);
            const countEl = block.querySelector('.lis-cat-count');
            if (countEl) countEl.textContent = String(visibleInCat);
            if (q !== '' && visibleInCat > 0) {
                const body = block.querySelector('.lis-category-body');
                body?.classList.remove('d-none');
                const hdr = block.querySelector('.lis-category-header');
                hdr?.setAttribute('aria-expanded', 'true');
            }
            totalVisible += visibleInCat;
        });

        noResultsEl.classList.toggle('d-none', totalVisible > 0);
    }

    testSearchInput.addEventListener('input', filterTests);
    clearTestSearchBtn.addEventListener('click', () => {
        testSearchInput.value = '';
        filterTests();
        testSearchInput.focus();
    });

    // ── Section 4: Automatic Catalog-Driven Specimen Grouping Preview ──
    function expandSelectedTests() {
        const seen = new Set();
        const expanded = [];
        testCheckboxes.forEach(cb => {
            if (!cb.checked) return;
            const entry = catalog[cb.value];
            if (!entry) return;
            if (entry.is_panel && entry.panel_components && entry.panel_components.length > 0) {
                entry.panel_components.forEach(comp => {
                    if (!seen.has(comp.id)) {
                        seen.add(comp.id);
                        expanded.push(comp);
                    }
                });
            } else if (!seen.has(entry.id)) {
                seen.add(entry.id);
                expanded.push(entry);
            }
        });
        return expanded;
    }

    function computeSpecimenGroups(expandedTests) {
        const keyed = {};
        const dedicated = [];

        expandedTests.forEach(t => {
            const key = t.compatibility_key;
            if (!key) {
                dedicated.push([t]);
            } else {
                if (!keyed[key]) keyed[key] = [];
                keyed[key].push(t);
            }
        });

        return [...Object.values(keyed), ...dedicated];
    }

    function refreshTestSelectionAndPreview() {
        const checkedBoxes = testCheckboxes.filter(cb => cb.checked);
        const expandedTests = expandSelectedTests();
        const groups = computeSpecimenGroups(expandedTests);

        // Highlight rows & per-category selected counts
        testCheckboxes.forEach(cb => {
            cb.closest('.lis-test-row')?.classList.toggle('is-selected', cb.checked);
        });
        document.querySelectorAll('.lis-category-block').forEach(block => {
            const cnt = block.querySelectorAll('.lab-test-checkbox:checked').length;
            const badge = block.querySelector('.lis-cat-selected-badge');
            if (badge) {
                badge.textContent = `${cnt} selected`;
                badge.classList.toggle('d-none', cnt === 0);
            }
        });

        // Selected count badge & removable chips
        document.getElementById('selectedTestsCountBadge').textContent = `${checkedBoxes.length} selected`;
        selectedChipsEl.innerHTML = '';
        checkedBoxes.forEach(cb => {
            const entry = catalog[cb.value];
            if (!entry) return;
            const chip = document.createElement('span');
            chip.className = 'lis-selected-chip';
            chip.innerHTML = `
                <span>${escapeHtml(entry.name)} <span class="font-monospace opacity-75">(${escapeHtml(entry.code)})</span></span>
                <button type="button" aria-label="Remove ${escapeHtml(entry.name)}">&times;</button>
            `;
            chip.querySelector('button').addEventListener('click', () => {
                cb.checked = false;
                refreshTestSelectionAndPreview();
            });
            selectedChipsEl.appendChild(chip);
        });
        selectedChipsWrap.classList.toggle('d-none', checkedBoxes.length === 0);

        // Section 4: Specimen Preview Table
        const emptyEl = document.getElementById('specimenPreviewEmpty');
        const tableWrap = document.getElementById('specimenPreviewTableWrap');
        const tbody = document.getElementById('specimenPreviewTbody');
        const warningEl = document.getElementById('specimenConfigWarning');
        const warningText = document.getElementById('specimenConfigWarningText');

        const incompleteDetails = [];
        let validSpecimenGroupCount = 0;

        if (groups.length === 0) {
            emptyEl.classList.remove('d-none');
            tableWrap.classList.add('d-none');
            warningEl.classList.add('d-none');
            tbody.innerHTML = '';
        } else {
            emptyEl.classList.add('d-none');
            tableWrap.classList.remove('d-none');
            tbody.innerHTML = '';

            groups.forEach(groupItems => {
                const primary = groupItems[0];
                const hasIncomplete = groupItems.some(it => !it.has_complete_specimen_config);

                if (hasIncomplete) {
                    groupItems.forEach(it => {
                        if (!it.has_complete_specimen_config) {
                            const missing = (it.missing_specimen_fields && it.missing_specimen_fields.length)
                                ? it.missing_specimen_fields.join(' and ')
                                : 'Specimen Type / Collection Container';
                            incompleteDetails.push(`${it.name} (${it.code}): missing ${missing}`);
                        }
                    });
                } else {
                    validSpecimenGroupCount++;
                }

                const tags = [];
                if (primary.fasting_required) tags.push('<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1" style="font-size:0.65rem;">Fasting</span>');
                if (!primary.allow_specimen_sharing && !hasIncomplete) tags.push('<span class="badge bg-secondary-subtle text-secondary border ms-1" style="font-size:0.65rem;">Dedicated</span>');

                const specTypeHtml = primary.has_valid_specimen_type
                    ? `<span class="fw-semibold">${escapeHtml(primary.specimen_type)}</span>${tags.join('')}`
                    : `<span class="badge bg-danger-subtle text-danger border">Missing in Test Catalog</span>`;

                const containerHtml = primary.has_valid_required_container
                    ? `<span class="text-muted">${escapeHtml(primary.required_container)}</span>`
                    : `<span class="badge bg-danger-subtle text-danger border">Missing in Test Catalog</span>`;

                const tr = document.createElement('tr');
                if (hasIncomplete) tr.className = 'table-danger';
                tr.innerHTML = `
                    <td>${specTypeHtml}</td>
                    <td>${containerHtml}</td>
                    <td>${escapeHtml(groupItems.map(it => `${it.name} (${it.code})`).join(', '))}</td>
                `;
                tbody.appendChild(tr);
            });

            if (incompleteDetails.length > 0) {
                warningText.textContent = `The following test(s) require Laboratory Test Catalog configuration before ordering: ${incompleteDetails.join('; ')}. Remove them or contact Laboratory.`;
                warningEl.classList.remove('d-none');
            } else {
                warningEl.classList.add('d-none');
            }
        }

        document.getElementById('previewSpecimenCountBadge').textContent = `${validSpecimenGroupCount} Specimen(s)`;

        // Update Section 5 Summary
        document.getElementById('summaryTestCount').textContent = String(expandedTests.length);
        document.getElementById('summarySpecimenCount').textContent = String(validSpecimenGroupCount);
        hasIncompleteSelectedTests = incompleteDetails.length > 0;
        updateSummaryAndSubmitState(checkedBoxes.length);
    }

    function updateSummaryAndSubmitState(selectedCountOverride) {
        const selectedCount = selectedCountOverride !== undefined
            ? selectedCountOverride
            : testCheckboxes.filter(cb => cb.checked).length;

        const sumPat = document.getElementById('summaryPatient');
        if (selectedPatient) {
            sumPat.innerHTML = `${escapeHtml(selectedPatient.full_name)} <span class="font-monospace text-muted fw-normal">(${escapeHtml(selectedPatient.patient_no)})</span>`;
        } else {
            sumPat.innerHTML = '<span class="text-muted fw-normal">Not selected</span>';
        }

        const prioEl = document.querySelector('.priority-radio:checked');
        const prio = prioEl ? prioEl.value : 'Routine';
        const prioClass = prio === 'STAT' || prio === 'Emergency' ? 'bg-danger' : (prio === 'Urgent' ? 'bg-warning text-dark' : 'bg-secondary');
        document.getElementById('summaryPriority').innerHTML = `<span class="badge ${prioClass}">${escapeHtml(prio)}</span>`;

        // Calculate informational read-only estimated cost from catalog payload (server recalculates authoritatively)
        const checkedIds = testCheckboxes.filter(cb => cb.checked).map(cb => String(cb.value));
        let estBase = 0;
        let estSurcharge = 0;
        const seenCostIds = new Set();
        checkedIds.forEach(id => {
            const entry = testCatalog[id];
            if (!entry) return;
            const units = (entry.is_panel && entry.panel_components && entry.panel_components.length > 0)
                ? entry.panel_components
                : [entry];
            units.forEach(u => {
                if (seenCostIds.has(u.id)) return;
                seenCostIds.add(u.id);
                estBase += Number(u.price || 0);
                if (prio === 'Emergency') {
                    estSurcharge += Number(u.emergency_surcharge || 0);
                } else if (prio === 'STAT') {
                    estSurcharge += Number(u.stat_surcharge || 0);
                }
            });
        });
        const fmtPhp = n => '₱' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const estTotEl = document.getElementById('summaryEstimatedTotal');
        const estBrkEl = document.getElementById('summaryEstimatedBreakdown');
        if (estTotEl) estTotEl.textContent = fmtPhp(estBase + estSurcharge);
        if (estBrkEl) estBrkEl.textContent = `Base ${fmtPhp(estBase)} + Surcharge ${fmtPhp(estSurcharge)}`;

        const notesVal = (document.getElementById('clinicalNotesInput').value || '').trim();
        document.getElementById('summaryNotesDt').classList.toggle('d-none', notesVal === '');
        document.getElementById('summaryNotesDd').classList.toggle('d-none', notesVal === '');
        document.getElementById('summaryNotesDd').textContent = notesVal;

        const isReady = Boolean(patientIdInput.value) && selectedCount > 0 && !hasIncompleteSelectedTests;
        const submitBtn = document.getElementById('submitLabRequestBtn');
        const hintEl = document.getElementById('submitValidationHint');
        submitBtn.disabled = !isReady;
        hintEl.classList.toggle('d-none', isReady);

        if (hasIncompleteSelectedTests) {
            hintEl.className = 'text-danger small mb-2 fw-semibold';
            hintEl.innerHTML = '<i class="bi bi-exclamation-octagon-fill me-1"></i>Remove test(s) with incomplete specimen configuration or contact Laboratory before submitting.';
        } else {
            hintEl.className = 'text-muted small mb-2';
            hintEl.innerHTML = '<i class="bi bi-info-circle me-1"></i>Select a patient and at least one laboratory test to submit.';
        }
    }

    testCheckboxes.forEach(cb => cb.addEventListener('change', refreshTestSelectionAndPreview));
    clearAllTestsBtn.addEventListener('click', () => {
        testCheckboxes.forEach(cb => cb.checked = false);
        refreshTestSelectionAndPreview();
    });
    document.querySelectorAll('.priority-radio').forEach(r => r.addEventListener('change', () => updateSummaryAndSubmitState()));
    document.getElementById('clinicalNotesInput').addEventListener('input', () => updateSummaryAndSubmitState());

    // Prevent duplicate form submission caused by repeated clicks or incomplete catalog config
    const form = document.getElementById('createLabRequestForm');
    let submitting = false;
    form.addEventListener('submit', function (e) {
        if (submitting || !patientIdInput.value || testCheckboxes.filter(cb => cb.checked).length === 0 || hasIncompleteSelectedTests) {
            e.preventDefault();
            return false;
        }
        submitting = true;
        const btn = document.getElementById('submitLabRequestBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Submitting…';
    });

    // Initial render
    refreshTestSelectionAndPreview();
});
</script>
@endpush
@endsection
