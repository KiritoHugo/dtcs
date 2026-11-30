@extends('layouts.app')
@section('title', 'Dispense Medication — Pharmacy')
@section('page-title', 'Dispense Medication')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.prescriptions.index') }}" class="text-decoration-none">Prescription Management</a></li>
    <li class="breadcrumb-item active">Dispense Medication</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="mb-1 text-dark fw-bold"><i class="bi bi-capsule-pill me-2" style="color: #087c73;"></i>Dispense Medication</h5>
        <p class="text-muted small mb-0">Perform clinical safety checks and record batch medication dispensing for pending prescriptions.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('pharmacy.prescriptions.index', ['queue' => 'pending']) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Pending Prescriptions
        </a>
        <a href="{{ route('pharmacy.dispensing.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-clock-history me-1"></i> Dispensing History
        </a>
    </div>
</div>

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show small" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show small" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="row g-3">
    {{-- Step 1: Select Pending Prescription --}}
    <div class="col-lg-12">
        <div class="card border shadow-sm">
            <div class="card-header bg-white py-2.5">
                <h6 class="mb-0 fw-bold text-dark small text-uppercase" style="letter-spacing: 0.04em;">
                    <i class="bi bi-search me-2" style="color: #087c73;"></i>1. Select Pending Prescription
                </h6>
            </div>
            <div class="card-body py-3">
                <form method="GET" action="{{ route('pharmacy.dispensing.create') }}" class="row g-2 align-items-end">
                    <div class="col-md-9">
                        <label for="rxSelect" class="form-label small text-muted fw-semibold mb-1">Select from Pending Prescriptions awaiting fulfillment:</label>
                        <select id="rxSelect" name="rx" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- Choose a Pending Prescription --</option>
                            @foreach($prescriptions as $rxOption)
                                <option value="{{ $rxOption->id }}" {{ ($selectedPrescription?->id == $rxOption->id) ? 'selected' : '' }}>
                                    {{ $rxOption->prescription_no }} &mdash; {{ $rxOption->patient->full_name }} ({{ $rxOption->patient->patient_type ?? 'Outpatient' }} · {{ $rxOption->items->where('status', 'Pending')->count() }} pending item(s))
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-sm w-100 text-white fw-semibold" style="background-color: #087c73; border-color: #087c73;">
                            <i class="bi bi-check2-circle me-1"></i> Load Prescription
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if($selectedPrescription)
        @php
            $selPatient   = $selectedPrescription->patient;
            $isDischarged = $selPatient && (strcasecmp((string) $selPatient->admission_status, 'Discharged') === 0 || $selPatient->discharged_at !== null);
            $isInpatient  = $selPatient && ! $isDischarged && strcasecmp((string) ($selPatient->patient_type ?? 'Outpatient'), 'Inpatient') === 0;
            $pendingItems = $selectedPrescription->items->filter(fn ($i) => $i->status === 'Pending' && $i->remaining_quantity > 0);
            $pendingItemsCount = $pendingItems->count();
            $totalItemsCount   = $selectedPrescription->items->count();
            $isFullyDispensed  = $selectedPrescription->isDispensed() || $pendingItemsCount === 0;
            $hasPartial        = $selectedPrescription->has_partial_dispensing;
        @endphp

        {{-- Step 2: Patient, Admission & Rx Overview --}}
        <div class="col-lg-4">
            <div class="card border shadow-sm">
                <div class="card-header text-white py-2.5" style="background-color: #087c73;">
                    <h6 class="mb-0 fw-bold small text-uppercase" style="letter-spacing: 0.04em;">
                        <i class="bi bi-person-vcard me-2"></i>Patient &amp; Prescription Overview
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                        <div class="rounded-circle p-2.5 me-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #f0fdfa; color: #087c73; border: 1px solid #99f6e4;">
                            <i class="bi bi-person-fill fs-5"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 fw-bold text-dark">{{ $selPatient?->full_name ?? 'Unknown' }}</h6>
                            <span class="badge bg-light text-secondary border mt-1" style="font-family: 'IBM Plex Mono', monospace;">{{ $selPatient?->patient_no ?? '—' }}</span>
                        </div>
                    </div>

                    <dl class="row small mb-0 gy-2">
                        <dt class="col-5 text-muted">Rx Number</dt>
                        <dd class="col-7 fw-bold mb-0" style="color: #087c73; font-family: 'IBM Plex Mono', monospace;">{{ $selectedPrescription->prescription_no }}</dd>

                        <dt class="col-5 text-muted">Admission</dt>
                        <dd class="col-7 mb-0">
                            @if($isInpatient)
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"><i class="bi bi-hospital me-1"></i>Inpatient</span>
                            @elseif($isDischarged)
                                <span class="badge bg-secondary-subtle text-secondary border">Discharged</span>
                            @else
                                <span class="badge bg-light text-secondary border">Outpatient</span>
                            @endif
                        </dd>

                        @if($selPatient && ($selPatient->ward || $selPatient->bed_number))
                            <dt class="col-5 text-muted">Ward / Bed</dt>
                            <dd class="col-7 fw-semibold mb-0">{{ $selPatient->ward ?? '—' }}{{ $selPatient->bed_number ? ' · ' . $selPatient->bed_number : '' }}</dd>
                        @endif

                        <dt class="col-5 text-muted">Ordering Doctor</dt>
                        <dd class="col-7 mb-0">{{ $selectedPrescription->doctor?->name ?? '—' }}</dd>

                        <dt class="col-5 text-muted">Diagnosis</dt>
                        <dd class="col-7 fw-semibold mb-0">{{ $selectedPrescription->diagnosis ?: '—' }}</dd>

                        <dt class="col-5 text-muted">Status</dt>
                        <dd class="col-7 mb-0">
                            <span class="badge {{ $selectedPrescription->isDispensed() ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}">
                                {{ $selectedPrescription->status }}
                            </span>
                        </dd>

                        <dt class="col-5 text-muted">Prescribed</dt>
                        <dd class="col-7 mb-0">{{ $selectedPrescription->prescribed_at?->format('M d, Y h:i A') ?? '—' }}</dd>

                        <dt class="col-5 text-muted">Fulfillment</dt>
                        <dd class="col-7 mb-0">
                            <strong>{{ $selectedPrescription->total_dispensed_quantity }}</strong> / {{ $selectedPrescription->total_prescribed_quantity }} units
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        {{-- Step 3: Dispensing Form & Clinical Safety Checks --}}
        <div class="col-lg-8">
            <div class="card border shadow-sm">
                <div class="card-header bg-white py-2.5 d-flex justify-content-between align-items-center border-bottom">
                    <h6 class="mb-0 fw-bold text-dark small text-uppercase" style="letter-spacing: 0.04em;">
                        <i class="bi bi-box-seam me-2" style="color: #087c73;"></i>2. Prescribed Medications &amp; Dispensing Quantities
                    </h6>
                    <span class="badge {{ $isFullyDispensed ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }} px-2 py-1">
                        {{ $pendingItemsCount }} of {{ $totalItemsCount }} Item(s) Pending
                    </span>
                </div>
                <div class="card-body p-3 p-md-4">
                    <form method="POST" action="{{ route('pharmacy.dispensing.store') }}" id="dispenseBatchForm">
                        @csrf
                        <input type="hidden" name="prescription_id" value="{{ $selectedPrescription->id }}">
                        <input type="hidden" name="require_safety_check" value="1">

                        <div class="medication-list" id="medicationListGroup">
                            @forelse($selectedPrescription->items as $item)
                                @php
                                    $dispensedQty = $item->dispensed_quantity;
                                    $remainingQty = $item->remaining_quantity;
                                    $isPending    = ($item->status === 'Pending' && $remainingQty > 0);
                                    $stockData    = $stockDataMap[$item->id] ?? null;
                                    $availableQty = ($stockData && $stockData->isAvailable && $stockData->isUnexpired()) ? (int) $stockData->availableQuantity : 0;
                                    $maxAllowed   = min($remainingQty, $availableQty);
                                    $defaultQty   = $maxAllowed > 0 ? $maxAllowed : 0;
                                    $lotNumber    = old("items.{$item->id}.lot_number", $stockData ? $stockData->lotNumber : '');
                                    $expiryDate   = old("items.{$item->id}.expiry_date", $stockData ? $stockData->expiryDate : '');
                                    $hasStock     = $availableQty >= $remainingQty && $remainingQty > 0;
                                @endphp
                                <div class="medication-item py-3 {{ ! $loop->last ? 'border-bottom' : '' }} {{ $isPending ? 'item-card-pending' : 'opacity-75' }}"
                                     data-item-id="{{ $item->id }}"
                                     data-item-name="{{ $item->medication_name }}"
                                     data-item-remaining="{{ $remainingQty }}"
                                     data-item-available="{{ $availableQty }}">

                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-1">{{ $item->medication_name }}</h6>
                                            <div class="small text-muted">
                                                <strong>{{ $item->dosage }}</strong> &bull; {{ $item->route ?? 'Oral' }} &bull; {{ $item->frequency }} &bull; {{ $item->duration }}
                                            </div>
                                            <div class="d-flex flex-wrap gap-2 mt-2 small">
                                                <span class="badge bg-light text-dark border">Prescribed: {{ $item->quantity }}</span>
                                                <span class="badge bg-light text-secondary border">Previously Dispensed: {{ $dispensedQty }}</span>
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Remaining: {{ $remainingQty }}</span>
                                                @if($isPending)
                                                    <span class="badge {{ $hasStock ? 'bg-success-subtle text-success border border-success-subtle' : ($availableQty > 0 ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle') }}">
                                                        Available Stock: {{ $availableQty }} {{ Str::plural('unit', $availableQty) }}
                                                    </span>
                                                @endif
                                            </div>
                                            @if($item->instructions)
                                                <div class="small text-muted mt-1"><i class="bi bi-info-circle me-1" style="color: #087c73;"></i>{{ $item->instructions }}</div>
                                            @endif
                                        </div>
                                        <div class="text-end text-nowrap ms-3">
                                            <span class="badge {{ $isPending ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-success-subtle text-success border border-success-subtle' }} px-2 py-1">
                                                <i class="bi bi-{{ $isPending ? 'hourglass-split' : 'check-circle-fill' }} me-1"></i>{{ $isPending ? 'Pending' : 'Dispensed' }}
                                            </span>
                                        </div>
                                    </div>

                                    @if($isPending)
                                        <div class="mt-2 pt-2 border-top">
                                            <input type="hidden" name="items[{{ $item->id }}][id]" value="{{ $item->id }}">
                                            <input type="hidden" name="items[{{ $item->id }}][lot_number]" id="lot_number_{{ $item->id }}" class="item-lot-input" value="{{ $lotNumber }}">
                                            <input type="hidden" name="items[{{ $item->id }}][expiry_date]" id="expiry_date_{{ $item->id }}" class="item-expiry-input" value="{{ $expiryDate }}">

                                            <div class="row g-3 align-items-center">
                                                <div class="col-md-6">
                                                    <label class="small text-muted fw-semibold mb-1 d-block">
                                                        Quantity to Dispense (Max: {{ $maxAllowed }})
                                                    </label>
                                                    <input type="number"
                                                           name="items[{{ $item->id }}][quantity_dispensed]"
                                                           class="form-control form-control-sm item-qty-input"
                                                           min="0"
                                                           max="{{ $maxAllowed }}"
                                                           value="{{ old("items.{$item->id}.quantity_dispensed", $defaultQty) }}"
                                                           {{ $maxAllowed <= 0 ? 'readonly' : '' }}>
                                                    <div class="text-muted" style="font-size: 0.72rem;">Set to 0 to skip this item during partial dispensing.</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="small text-muted mb-1">Lot / Batch Number</div>
                                                    <div class="fw-semibold text-dark" style="font-family: 'IBM Plex Mono', monospace;">{{ $lotNumber ?: '—' }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    @elseif($item->dispensingRecords->isNotEmpty())
                                        @php $lastRec = $item->dispensingRecords->sortByDesc('dispensed_at')->first(); @endphp
                                        <div class="mt-2 small text-success">
                                            <i class="bi bi-check2-square me-1"></i> Fully dispensed ({{ $dispensedQty }} unit(s)) &bull; Last lot: <code>{{ $lastRec->lot_number }}</code> on {{ $lastRec->dispensed_at?->format('M d, Y h:i A') }}
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="alert alert-warning mb-0">No medication items found for this prescription.</div>
                            @endforelse
                        </div>

                        @if(! $isFullyDispensed && $selectedPrescription->isPending())
                            {{-- Mandatory Clinical & Dispensing Safety Checks --}}
                            <div class="mt-3 p-3 rounded border" style="background: #f8fafc;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold text-dark mb-0 small text-uppercase" style="letter-spacing: 0.04em;">
                                        <i class="bi bi-shield-check me-1" style="color: #087c73;"></i>3. Required Clinical &amp; Dispensing Safety Checks
                                    </h6>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Required</span>
                                </div>
                                <div class="d-flex flex-column gap-1.5 small">
                                    <label class="form-check mb-1">
                                        <input type="checkbox" class="form-check-input safety-check-item" id="chkPatientIdentity">
                                        <span class="form-check-label">Verified patient identity (<strong>{{ $selPatient?->full_name }}</strong>) and admission classification.</span>
                                    </label>
                                    <label class="form-check mb-1">
                                        <input type="checkbox" class="form-check-input safety-check-item" id="chkDosageRegimen">
                                        <span class="form-check-label">Reviewed medicine name, strength, dosage, route, and frequency against clinical diagnosis.</span>
                                    </label>
                                    <label class="form-check mb-1">
                                        <input type="checkbox" class="form-check-input safety-check-item" id="chkClinicalSafety">
                                        <span class="form-check-label">Screened for allergies, contraindications, duplicate therapy, and drug interactions.</span>
                                    </label>
                                    <label class="form-check mb-0">
                                        <input type="checkbox" class="form-check-input safety-check-item" id="chkBatchStock">
                                        <span class="form-check-label">Confirmed inventory lot/batch number, unexpired date, and accurate dispensing quantity.</span>
                                    </label>
                                </div>
                                <input type="hidden" name="safety_checks_confirmed" id="safetyChecksConfirmedInput" value="0">
                                <div id="safetyCheckError" class="text-danger small fw-semibold mt-2" style="display: none;">
                                    <i class="bi bi-exclamation-circle me-1"></i>Please complete all 4 clinical and dispensing safety checks before dispensing.
                                </div>
                            </div>

                            <div class="pt-3 border-top mt-3">
                                <div class="row g-3">
                                    <div class="col-md-5">
                                        <label class="form-label small text-muted mb-1">Dispensing Pharmacist</label>
                                        <div class="d-flex align-items-center bg-light p-2 rounded border">
                                            <i class="bi bi-person-circle fs-5 me-2" style="color: #087c73;"></i>
                                            <div>
                                                <div class="fw-bold text-dark small mb-0">{{ auth()->user()->name }}</div>
                                                <div class="text-muted" style="font-size: 0.72rem;">Authenticated Pharmacist</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-7">
                                        <label for="notes" class="form-label small text-muted mb-1">Dispensing Notes / Patient Counseling (Optional)</label>
                                        <textarea name="notes" id="notes" rows="2" class="form-control form-control-sm" placeholder="Enter patient instructions or partial dispensing notes...">{{ old('notes') }}</textarea>
                                    </div>
                                </div>

                                <div class="mt-3 pt-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                                    <div class="small text-muted">
                                        <i class="bi bi-info-circle me-1" style="color: #087c73;"></i>Partial dispensing keeps the prescription <strong>Pending</strong> until all quantities are fulfilled.
                                    </div>
                                    <div class="d-flex gap-2 justify-content-end">
                                        <a href="{{ route('pharmacy.prescriptions.show', $selectedPrescription) }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
                                        <button type="button" class="btn btn-sm px-4 text-white fw-bold shadow-sm" style="background-color: #087c73; border-color: #087c73;" id="openConfirmModalBtn" onclick="showConfirmModal()">
                                            <i class="bi bi-capsule-pill me-1"></i> {{ $hasPartial ? 'Dispense Remaining' : 'Dispense Prescription' }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @elseif($isFullyDispensed)
                            <div class="alert alert-success d-flex align-items-center mb-0 mt-3 border-0 shadow-sm p-3">
                                <i class="bi bi-check-circle-fill fs-4 me-3 text-success"></i>
                                <div>
                                    <h6 class="fw-bold mb-1">All prescribed medicines have been dispensed</h6>
                                    <div class="small">Prescription <code>{{ $selectedPrescription->prescription_no }}</code> is now marked <strong>Dispensed</strong>.</div>
                                </div>
                            </div>
                            <div class="mt-3 text-end">
                                <a href="{{ route('pharmacy.prescriptions.show', $selectedPrescription) }}" class="btn btn-sm text-white fw-semibold" style="background-color: #087c73;">
                                    <i class="bi bi-eye me-1"></i> View Prescription Details
                                </a>
                            </div>
                        @else
                            <div class="alert alert-danger mb-0 mt-3 small">
                                This prescription is currently <strong>{{ $selectedPrescription->status }}</strong> and cannot be dispensed.
                            </div>
                        @endif
                    </form>
                </div>
            </div>
        </div>

        {{-- Confirmation Modal --}}
        @if(! $isFullyDispensed && $selectedPrescription->isPending())
        <div class="modal fade" id="batchDispenseModal" tabindex="-1" aria-labelledby="batchDispenseModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header text-white py-3" style="background-color: #087c73;">
                        <h6 class="modal-title fw-bold" id="batchDispenseModalLabel">
                            <i class="bi bi-shield-check me-2"></i>Confirm Medication Dispensing
                        </h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="alert alert-light border d-flex align-items-center mb-3 small">
                            <i class="bi bi-person-check fs-5 me-2" style="color: #087c73;"></i>
                            <div>
                                Patient: <strong>{{ $selPatient?->full_name }}</strong> &bull; Rx: <code>{{ $selectedPrescription->prescription_no }}</code>
                            </div>
                        </div>

                        <div class="mb-2">
                            <h6 class="fw-bold text-dark small text-uppercase mb-2">Items to Dispense Now:</h6>
                            <ul class="list-group list-group-flush border rounded" id="modalMedicationList"></ul>
                        </div>
                        <div id="partialStatusNote" class="small text-muted mt-2"></div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-sm px-4 text-white fw-bold" style="background-color: #087c73; border-color: #087c73;" id="submitDispenseBtn" onclick="submitBatchDispensing()">
                            <i class="bi bi-check-lg me-1"></i> Confirm &amp; Dispense
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <script>
            function showConfirmModal() {
                const safetyChecks = Array.from(document.querySelectorAll('.safety-check-item'));
                const allChecked = safetyChecks.length > 0 && safetyChecks.every(cb => cb.checked);
                const errEl = document.getElementById('safetyCheckError');
                const hiddenSafety = document.getElementById('safetyChecksConfirmedInput');

                if (!allChecked) {
                    if (errEl) errEl.style.display = 'block';
                    if (hiddenSafety) hiddenSafety.value = '0';
                    return;
                }
                if (errEl) errEl.style.display = 'none';
                if (hiddenSafety) hiddenSafety.value = '1';

                const list = document.getElementById('modalMedicationList');
                list.innerHTML = '';

                let totalToDispense = 0;
                let anyRemainingAfter = false;

                document.querySelectorAll('.item-card-pending').forEach(card => {
                    const name = card.dataset.itemName;
                    const rem = parseInt(card.dataset.itemRemaining || '0', 10);
                    const avail = parseInt(card.dataset.itemAvailable || '0', 10);
                    const qtyInput = card.querySelector('.item-qty-input');
                    const lotInput = card.querySelector('.item-lot-input');
                    const expInput = card.querySelector('.item-expiry-input');

                    const qty = qtyInput ? Math.max(0, parseInt(qtyInput.value || '0', 10)) : 0;
                    const maxAllowed = Math.min(rem, avail);

                    if (qty > maxAllowed) {
                        alert(`Quantity for ${name} (${qty}) exceeds maximum allowed (${maxAllowed}).`);
                        totalToDispense = -1;
                        return;
                    }

                    if (qty < rem) {
                        anyRemainingAfter = true;
                    }

                    if (qty <= 0) {
                        return;
                    }

                    totalToDispense += qty;
                    const lot = lotInput ? (lotInput.value || '—') : '—';
                    const remainingAfter = rem - qty;

                    const li = document.createElement('li');
                    li.className = 'list-group-item py-2 px-3 small';
                    li.innerHTML = `
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span><i class="bi bi-check-lg text-success me-1 fw-bold"></i><strong>${name}</strong></span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle">${qty} unit(s)</span>
                        </div>
                        <div class="bg-light p-2 rounded border text-muted d-flex justify-content-between" style="font-size: 0.75rem;">
                            <span>Lot: <strong class="text-dark">${lot}</strong></span>
                            <span>Remaining after: <strong class="text-dark">${remainingAfter}</strong></span>
                        </div>
                    `;
                    list.appendChild(li);
                });

                if (totalToDispense < 0) return;
                if (totalToDispense === 0) {
                    alert('Please enter a dispensing quantity of at least 1 for at least one medication.');
                    return;
                }

                const noteEl = document.getElementById('partialStatusNote');
                if (noteEl) {
                    noteEl.innerHTML = anyRemainingAfter
                        ? '<i class="bi bi-info-circle me-1 text-warning-emphasis"></i>This is a <strong>partial dispensing</strong>. The prescription will remain <strong>Pending</strong> until all quantities are fulfilled.'
                        : '<i class="bi bi-check-circle me-1 text-success"></i>All remaining quantities will be fulfilled. Prescription status will automatically change to <strong>Dispensed</strong>.';
                }

                const modal = new bootstrap.Modal(document.getElementById('batchDispenseModal'));
                modal.show();
            }

            function submitBatchDispensing() {
                const submitBtn = document.getElementById('submitDispenseBtn');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Processing...';
                document.getElementById('dispenseBatchForm').submit();
            }
        </script>
        @endif

    @else
        <div class="col-lg-12">
            <div class="card border shadow-sm text-center py-5">
                <div class="card-body">
                    <i class="bi bi-capsule fs-1 opacity-50 mb-3 d-block" style="color: #087c73;"></i>
                    <h5 class="fw-bold text-dark">Select a Pending prescription to begin dispensing</h5>
                    <p class="text-muted small">Choose a doctor-submitted pending prescription from the dropdown above, or browse the Prescription Management queue.</p>
                    <a href="{{ route('pharmacy.prescriptions.index', ['queue' => 'pending']) }}" class="btn btn-sm text-white fw-semibold" style="background-color: #087c73;">
                        <i class="bi bi-list-check me-1"></i> View Pending Prescriptions
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
