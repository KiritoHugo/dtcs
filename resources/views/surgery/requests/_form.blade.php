@php
    $editing         = isset($surgeryRequest) && $surgeryRequest?->exists;
    $selectedPatient = old('patient_id', $editing ? $surgeryRequest->patient_id : '');
    $selectedPatientModel = $patients->firstWhere('id', (int) $selectedPatient);
    $selectedPatientLabel = $selectedPatientModel
        ? '[' . $selectedPatientModel->patient_no . '] ' . $selectedPatientModel->last_name . ', ' . $selectedPatientModel->first_name
        : '';
    $selectedUrgency = old('urgency', $editing ? $surgeryRequest->urgency : 'Elective');
    $selectedAnes    = old('anesthesia_type', $editing ? ($surgeryRequest->anesthesia_type ?? '') : '');
    $durationVal     = old('estimated_duration', $editing ? ($surgeryRequest->estimated_duration ?? '') : '');
    $requestedDate   = old(
        'requested_surgery_date',
        $editing && $surgeryRequest->requested_surgery_date
            ? $surgeryRequest->requested_surgery_date->format('Y-m-d')
            : ''
    );
    $urgenciesList   = $urgencies ?? \App\Models\SurgeryRequest::URGENCIES;
    $anesthesiaList  = $anesthesiaTypes ?? \App\Models\SurgeryRequest::ANESTHESIA_TYPES;
    $catalogList     = $procedureCatalog ?? collect();
@endphp

@if($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-4" style="border-radius: 0.625rem;" role="alert">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle me-1"></i>Please review the highlighted fields before submitting.</div>
        <ul class="mb-0 small ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- ── Section A: Patient & Procedure Information ── --}}
<div class="mb-4 pb-2 border-bottom">
    <div class="text-uppercase fw-bold small mb-3 d-flex align-items-center gap-2" style="color: #0F2942; letter-spacing: 0.05em;">
        <i class="bi bi-person-vcard text-primary"></i>
        <span>Patient &amp; Procedure Information</span>
    </div>

    {{-- 1. Patient (Combined Search & Select Combobox) --}}
    <div class="mb-3">
        <label for="patient-search" class="form-label fw-semibold">
            Patient <span class="text-danger">*</span>
        </label>
        <div class="position-relative" id="patient-combobox">
            <input type="hidden"
                   name="patient_id"
                   id="patient_id"
                   value="{{ $selectedPatient }}">

            <div class="input-group">
                <span class="input-group-text bg-light text-muted border-end-0">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text"
                       id="patient-search"
                       class="form-control border-start-0 border-end-0 ps-0 @error('patient_id') is-invalid @enderror"
                       value="{{ $selectedPatientLabel }}"
                       placeholder="Search or select patient by Patient ID or full name..."
                       autocomplete="off"
                       role="combobox"
                       aria-autocomplete="list"
                       aria-expanded="false"
                       aria-controls="patient-dropdown"
                       aria-label="Search or select patient by Patient ID or full name"
                       required>
                <button type="button"
                        id="patient-clear-btn"
                        class="btn btn-outline-secondary border-start-0 border-end-0 {{ $selectedPatient ? '' : 'd-none' }}"
                        title="Clear selected patient"
                        aria-label="Clear selected patient"
                        style="border-color: var(--bs-border-color); background: var(--bs-body-bg);">
                    <i class="bi bi-x-lg small"></i>
                </button>
                <button type="button"
                        id="patient-toggle-btn"
                        class="btn btn-outline-secondary border-start-0"
                        title="Toggle patient list"
                        aria-label="Toggle patient list"
                        style="border-color: var(--bs-border-color); background: var(--bs-body-bg);">
                    <i class="bi bi-chevron-down small"></i>
                </button>
            </div>

            <div id="patient-dropdown"
                 class="dropdown-menu w-100 shadow-sm mt-1 p-0 overflow-auto"
                 role="listbox"
                 style="max-height: 260px; z-index: 1050;">
                <div class="px-3 py-1.5 border-bottom bg-light d-flex justify-content-between align-items-center small text-muted" style="font-size: 0.74rem;">
                    <span>Authorized Patients</span>
                    <span id="patient-match-count">{{ $patients->count() }} {{ \Illuminate\Support\Str::plural('patient', $patients->count()) }}</span>
                </div>
                <div id="patient-options-list">
                    @foreach($patients as $patient)
                        @php
                            $label = '[' . $patient->patient_no . '] ' . $patient->last_name . ', ' . $patient->first_name;
                            $isSelected = (string) $selectedPatient === (string) $patient->id;
                        @endphp
                        <button type="button"
                                role="option"
                                aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                                class="dropdown-item d-flex align-items-center justify-content-between gap-2 py-2 px-3 patient-option {{ $isSelected ? 'active' : '' }}"
                                data-value="{{ $patient->id }}"
                                data-label="{{ $label }}"
                                data-search="{{ strtolower(trim($patient->patient_no . ' ' . $patient->last_name . ' ' . $patient->first_name)) }}">
                            <span class="text-truncate">
                                <span class="badge patient-no-badge {{ $isSelected ? 'bg-light text-primary' : 'bg-light text-dark border' }} me-1.5 font-monospace" style="font-size: 0.72rem;">{{ $patient->patient_no }}</span>
                                <span class="fw-semibold">{{ $patient->last_name }}, {{ $patient->first_name }}</span>
                            </span>
                            <i class="bi bi-check-lg small patient-selected-check {{ $isSelected ? '' : 'd-none' }}"></i>
                        </button>
                    @endforeach
                </div>
                <div id="patient-empty-state" class="px-3 py-3 text-center text-muted small d-none">
                    <i class="bi bi-search me-1"></i>No matching patients found.
                </div>
            </div>
        </div>
        <div class="form-text">Type a Patient ID or name to filter, then select from the list. Only patients authorized under your clinical care are listed.</div>
        @error('patient_id')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="row g-3">
        {{-- 2. Procedure Name --}}
        <div class="col-md-8">
            <label for="procedure_name" class="form-label fw-semibold">
                Procedure Name <span class="text-danger">*</span>
            </label>
            <input type="text"
                   name="procedure_name"
                   id="procedure_name"
                   class="form-control @error('procedure_name') is-invalid @enderror"
                   value="{{ old('procedure_name', $editing ? $surgeryRequest->procedure_name : '') }}"
                   placeholder="e.g. Laparoscopic Cholecystectomy, Appendectomy, Open Reduction"
                   maxlength="200"
                   @if($catalogList->isNotEmpty()) list="sors-procedure-catalog" @endif
                   required>
            @if($catalogList->isNotEmpty())
                <datalist id="sors-procedure-catalog">
                    @foreach($catalogList as $procName)
                        <option value="{{ $procName }}"></option>
                    @endforeach
                </datalist>
                <div class="form-text">Select from the active SORS procedure catalog or type a procedure name.</div>
            @endif
            @error('procedure_name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        {{-- 3. Urgency --}}
        <div class="col-md-4">
            <label for="urgency" class="form-label fw-semibold">
                Urgency <span class="text-danger">*</span>
            </label>
            <select name="urgency"
                    id="urgency"
                    class="form-select @error('urgency') is-invalid @enderror"
                    required>
                @foreach($urgenciesList as $urg)
                    <option value="{{ $urg }}" {{ $selectedUrgency === $urg ? 'selected' : '' }}>
                        {{ $urg }}
                    </option>
                @endforeach
            </select>
            @error('urgency')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div id="urgency-priority-notice"
         class="alert alert-danger py-2 px-3 small mt-3 mb-0 {{ $selectedUrgency === 'Emergency' ? '' : 'd-none' }}">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>
        <strong>Emergency Priority:</strong> SORS Staff will immediately prioritize this request; emergency procedures are never delayed by routine administrative approval.
    </div>

    <div class="row g-3 mt-1">
        {{-- 4. Anesthesia Type --}}
        <div class="col-md-6">
            <label for="anesthesia_type" class="form-label fw-semibold">
                Anesthesia Type <span class="text-muted fw-normal small">(Optional)</span>
            </label>
            <select name="anesthesia_type"
                    id="anesthesia_type"
                    class="form-select @error('anesthesia_type') is-invalid @enderror">
                <option value="">-- Select Anesthesia Type (Optional) --</option>
                @foreach($anesthesiaList as $anes)
                    <option value="{{ $anes }}" {{ $selectedAnes === $anes ? 'selected' : '' }}>
                        {{ $anes }}
                    </option>
                @endforeach
            </select>
            <div class="form-text">Leave blank or choose "Not Yet Determined" if anesthesia assessment is pending.</div>
            @error('anesthesia_type')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        {{-- 5. Estimated Duration (Minutes) --}}
        <div class="col-md-6">
            <label for="estimated_duration" class="form-label fw-semibold">
                Estimated Duration (Minutes) <span class="text-muted fw-normal small">(Optional)</span>
            </label>
            <div class="input-group">
                <input type="number"
                       name="estimated_duration"
                       id="estimated_duration"
                       class="form-control @error('estimated_duration') is-invalid @enderror"
                       value="{{ $durationVal }}"
                       min="1"
                       max="1440"
                       step="1"
                       inputmode="numeric"
                       placeholder="e.g. 90">
                <span class="input-group-text bg-light text-muted">minutes</span>
                @error('estimated_duration')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-text">Enter whole minutes greater than zero if known.</div>
        </div>
    </div>
</div>

{{-- ── Section B: Clinical Assessment & Justification ── --}}
<div class="mb-4 pb-2 border-bottom">
    <div class="text-uppercase fw-bold small mb-3 d-flex align-items-center gap-2" style="color: #0F2942; letter-spacing: 0.05em;">
        <i class="bi bi-clipboard2-pulse text-primary"></i>
        <span>Clinical Assessment &amp; Justification</span>
    </div>

    {{-- 6. Pre-operative Diagnosis --}}
    <div class="mb-3">
        <label for="diagnosis" class="form-label fw-semibold">
            Pre-operative Diagnosis <span class="text-danger">*</span>
        </label>
        <input type="text"
               name="diagnosis"
               id="diagnosis"
               class="form-control @error('diagnosis') is-invalid @enderror"
               value="{{ old('diagnosis', $editing ? $surgeryRequest->diagnosis : '') }}"
               placeholder="Enter primary pre-operative clinical diagnosis (e.g. Acute Calculus Cholecystitis)"
               maxlength="255"
               required>
        @error('diagnosis')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- 7. Clinical Indication / Reason for Surgery --}}
    <div class="mb-3">
        <label for="clinical_indication" class="form-label fw-semibold">
            Clinical Indication / Reason for Surgery <span class="text-danger">*</span>
        </label>
        <textarea name="clinical_indication"
                  id="clinical_indication"
                  rows="3"
                  class="form-control @error('clinical_indication') is-invalid @enderror"
                  placeholder="Describe why surgical intervention is clinically indicated (findings, symptom progression, failed conservative therapy, etc.)"
                  maxlength="2000"
                  required>{{ old('clinical_indication', $editing ? ($surgeryRequest->clinical_indication ?? '') : '') }}</textarea>
        @error('clinical_indication')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- 8. Clinical Notes / Special Requirements --}}
    <div class="mb-2">
        <label for="notes" class="form-label fw-semibold">
            Clinical Notes / Special Requirements <span class="text-muted fw-normal small">(Optional)</span>
        </label>
        <textarea name="notes"
                  id="notes"
                  rows="3"
                  class="form-control @error('notes') is-invalid @enderror"
                  placeholder="Special surgical equipment, blood product standby, patient positioning, allergies, or pre-operative preparation instructions"
                  maxlength="2000">{{ old('notes', $editing ? ($surgeryRequest->notes ?? '') : '') }}</textarea>
        <div class="form-text">Optional operational or clinical preparation notes; does not replace Pre-operative Diagnosis or Clinical Indication.</div>
        @error('notes')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- ── Section C: Preferred Surgery Timing ── --}}
<div class="mb-4">
    <div class="text-uppercase fw-bold small mb-3 d-flex align-items-center gap-2" style="color: #0F2942; letter-spacing: 0.05em;">
        <i class="bi bi-calendar-event text-primary"></i>
        <span>Scheduling Preference</span>
    </div>

    {{-- 9. Requested Surgery Date (Optional) --}}
    <div class="row g-3 align-items-start">
        <div class="col-md-6">
            <label for="requested_surgery_date" class="form-label fw-semibold">
                Requested Surgery Date <span class="text-muted fw-normal small">(Optional)</span>
            </label>
            <input type="date"
                   name="requested_surgery_date"
                   id="requested_surgery_date"
                   class="form-control @error('requested_surgery_date') is-invalid @enderror"
                   value="{{ $requestedDate }}"
                   @if(! $editing) min="{{ now()->toDateString() }}" @endif>
            @error('requested_surgery_date')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-md-6">
            <div class="p-3 rounded border small" style="background: rgba(15, 41, 66, 0.03); border-color: rgba(15, 41, 66, 0.12) !important; color: var(--text-soft, #475569);">
                <div class="fw-semibold mb-1" style="color: #0F2942;">
                    <i class="bi bi-info-circle me-1 text-primary"></i>Preferred Date Only (Not an OR Booking)
                </div>
                Submitting a requested surgery date does <strong>not</strong> reserve an operating room or assign a surgical team. SORS Staff will propose an OR schedule and submit it for Hospital Admin approval.
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const combobox      = document.getElementById('patient-combobox');
    const searchInput   = document.getElementById('patient-search');
    const hiddenInput   = document.getElementById('patient_id');
    const dropdown      = document.getElementById('patient-dropdown');
    const optionsList   = document.getElementById('patient-options-list');
    const toggleBtn     = document.getElementById('patient-toggle-btn');
    const clearBtn      = document.getElementById('patient-clear-btn');
    const matchCountEl  = document.getElementById('patient-match-count');
    const emptyStateEl  = document.getElementById('patient-empty-state');
    const urgencySelect = document.getElementById('urgency');
    const urgencyNotice = document.getElementById('urgency-priority-notice');

    if (combobox && searchInput && hiddenInput && dropdown && optionsList && !combobox.dataset.patientLiveSearchBound) {
        combobox.dataset.patientLiveSearchBound = '1';

        let activeIndex   = -1;
        let selectedLabel = searchInput.value;

        const getAllOptions = () => Array.from(optionsList.querySelectorAll('.patient-option'));
        const getVisibleOptions = () => getAllOptions().filter(btn => !btn.hidden && !btn.classList.contains('d-none'));

        const setOptionVisible = (btn, visible) => {
            btn.hidden = !visible;
            if (visible) {
                btn.classList.remove('d-none');
                btn.classList.add('d-flex');
                btn.style.removeProperty('display');
            } else {
                btn.classList.remove('d-flex');
                btn.classList.add('d-none');
                btn.style.setProperty('display', 'none', 'important');
            }
        };

        const openDropdown = () => {
            dropdown.classList.add('show');
            searchInput.setAttribute('aria-expanded', 'true');
        };

        const closeDropdown = () => {
            dropdown.classList.remove('show');
            searchInput.setAttribute('aria-expanded', 'false');
            activeIndex = -1;
            getAllOptions().forEach(btn => btn.classList.remove('bg-primary-subtle'));
        };

        const filterOptions = (term) => {
            const normalized = (term || '').trim().toLowerCase().replace(/[,[\]()]/g, ' ');
            const tokens = normalized.split(/\s+/).filter(Boolean);
            let visibleCount = 0;

            getAllOptions().forEach(btn => {
                const haystack = (
                    (btn.getAttribute('data-search') || '') + ' ' +
                    (btn.getAttribute('data-label') || '')
                ).toLowerCase();
                const matches = tokens.length === 0 || tokens.every(tok => haystack.includes(tok));
                setOptionVisible(btn, matches);
                if (matches) visibleCount++;
            });

            if (matchCountEl) {
                matchCountEl.textContent = `${visibleCount} ${visibleCount === 1 ? 'patient' : 'patients'}`;
            }
            if (emptyStateEl) {
                emptyStateEl.hidden = visibleCount > 0;
                emptyStateEl.classList.toggle('d-none', visibleCount > 0);
            }
            activeIndex = -1;
        };

        const syncOptionStyles = (selectedBtn) => {
            getAllOptions().forEach(opt => {
                const isCurrent = opt === selectedBtn;
                opt.classList.toggle('active', isCurrent);
                opt.setAttribute('aria-selected', isCurrent ? 'true' : 'false');

                const badge = opt.querySelector('.patient-no-badge');
                if (badge) {
                    badge.classList.toggle('text-primary', isCurrent);
                    badge.classList.toggle('text-dark', !isCurrent);
                    badge.classList.toggle('border', !isCurrent);
                }

                const check = opt.querySelector('.patient-selected-check');
                if (check) {
                    check.classList.toggle('d-none', !isCurrent);
                }
            });
        };

        const selectOption = (btn) => {
            const val   = btn.getAttribute('data-value') || '';
            const label = btn.getAttribute('data-label') || '';

            hiddenInput.value = val;
            searchInput.value = label;
            selectedLabel     = label;
            searchInput.setCustomValidity('');

            syncOptionStyles(btn);

            if (clearBtn) {
                clearBtn.classList.toggle('d-none', !val);
            }

            closeDropdown();
        };

        const clearSelection = () => {
            hiddenInput.value = '';
            searchInput.value = '';
            selectedLabel     = '';
            syncOptionStyles(null);
            if (clearBtn) {
                clearBtn.classList.add('d-none');
            }
            filterOptions('');
            openDropdown();
            searchInput.focus();
        };

        const highlightOption = (index) => {
            const visible = getVisibleOptions();
            getAllOptions().forEach(btn => btn.classList.remove('bg-primary-subtle'));
            if (visible.length === 0) {
                activeIndex = -1;
                return;
            }
            activeIndex = ((index % visible.length) + visible.length) % visible.length;
            const target = visible[activeIndex];
            target.classList.add('bg-primary-subtle');
            target.scrollIntoView({ block: 'nearest' });
        };

        // Open dropdown on focus; if a patient is already selected, display full list so switching is effortless
        searchInput.addEventListener('focus', () => {
            filterOptions(hiddenInput.value && searchInput.value === selectedLabel ? '' : searchInput.value);
            openDropdown();
        });

        // Live real-time filtering on every keystroke without requiring Enter or a Search button
        searchInput.addEventListener('input', () => {
            if (searchInput.value !== selectedLabel) {
                hiddenInput.value = '';
                syncOptionStyles(null);
                if (clearBtn) {
                    clearBtn.classList.toggle('d-none', searchInput.value.trim() === '');
                }
            }
            searchInput.setCustomValidity('');
            filterOptions(searchInput.value);
            openDropdown();
        });

        // Keyboard navigation (Enter selects only an explicitly highlighted option; never auto-selects while typing)
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!dropdown.classList.contains('show')) {
                    filterOptions(hiddenInput.value && searchInput.value === selectedLabel ? '' : searchInput.value);
                    openDropdown();
                }
                highlightOption(activeIndex + 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (dropdown.classList.contains('show')) {
                    highlightOption(activeIndex - 1);
                }
            } else if (e.key === 'Enter' && dropdown.classList.contains('show')) {
                e.preventDefault();
                const visible = getVisibleOptions();
                if (activeIndex >= 0 && visible[activeIndex]) {
                    selectOption(visible[activeIndex]);
                }
            } else if (e.key === 'Escape') {
                closeDropdown();
            }
        });

        // Event delegation on options list so dynamically rendered options are supported seamlessly
        optionsList.addEventListener('mousedown', (e) => {
            const btn = e.target.closest('.patient-option');
            if (!btn || !optionsList.contains(btn)) {
                return;
            }
            e.preventDefault();
            selectOption(btn);
        });

        toggleBtn?.addEventListener('click', () => {
            if (dropdown.classList.contains('show')) {
                closeDropdown();
            } else {
                filterOptions(hiddenInput.value && searchInput.value === selectedLabel ? '' : searchInput.value);
                openDropdown();
                searchInput.focus();
            }
        });

        clearBtn?.addEventListener('click', clearSelection);

        document.addEventListener('click', (e) => {
            if (!combobox.contains(e.target)) {
                closeDropdown();
            }
        });

        const parentForm = combobox.closest('form');
        parentForm?.addEventListener('submit', (e) => {
            if (!hiddenInput.value) {
                searchInput.setCustomValidity('Please select a patient from the list.');
                searchInput.reportValidity();
                e.preventDefault();
            } else {
                searchInput.setCustomValidity('');
            }
        });
    }

    if (urgencySelect && urgencyNotice) {
        urgencySelect.addEventListener('change', function () {
            if (this.value === 'Emergency') {
                urgencyNotice.classList.remove('d-none');
            } else {
                urgencyNotice.classList.add('d-none');
            }
        });
    }
});
</script>
@endpush
