{{-- Reusable Specimen ID Lookup Modal (Lab Requests) --}}
@php
    $canProceedFromModal = auth()->user()?->hasRole('med-tech')
        && (auth()->user()->hasPermission('lis.specimens.manage') || auth()->user()->hasPermission('lis.specimens.process'));
    $contextRequestId = isset($labRequest) ? $labRequest->id : null;
@endphp

<div class="modal fade" id="identifySpecimenModal" tabindex="-1" aria-labelledby="identifySpecimenModalLabel" aria-hidden="true" data-context-request-id="{{ $contextRequestId ?? '' }}">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header py-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="identifySpecimenModalLabel">
                        <i class="bi bi-search text-primary me-2"></i>Identify Specimen
                    </h5>
                    <div class="text-muted small">Enter a Specimen ID to locate the matching patient, laboratory request, and tests.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                {{-- Specimen ID Lookup Input --}}
                <form id="identifySpecimenForm" class="row g-2 align-items-end mb-3">
                    <div class="col-sm-8 col-md-9">
                        <label for="identifySpecimenIdInput" class="form-label small fw-semibold mb-1">
                            Specimen ID <span class="text-danger">*</span>
                        </label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="bi bi-tag"></i></span>
                            <input type="text"
                                   id="identifySpecimenIdInput"
                                   name="specimen_id"
                                   class="form-control font-monospace"
                                   placeholder="Enter Specimen ID (e.g., SPEC-2026-00006)"
                                   autocomplete="off"
                                   required>
                        </div>
                    </div>
                    <div class="col-sm-4 col-md-3">
                        <button type="submit" id="identifySpecimenSubmitBtn" class="btn btn-sm btn-primary w-100">
                            <i class="bi bi-search me-1"></i>Identify Specimen
                        </button>
                    </div>
                </form>

                {{-- Error / Not Found / Warning Feedback --}}
                <div id="identifyAlertBox" class="alert d-none py-2 px-3 small mb-3" role="alert"></div>

                {{-- Matched Specimen Read-Only Card --}}
                <div id="identifyResultCard" class="border rounded-3 p-3 bg-light d-none">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 pb-2 mb-2 border-bottom">
                        <div>
                            <span id="idResSpecimenNo" class="font-monospace fw-bold fs-6 me-2"></span>
                            <span id="idResStatusBadge" class="badge bg-secondary"></span>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            <a id="idResRequestLink" href="#" class="btn btn-xs btn-outline-primary" style="font-size:.75rem;padding:2px 8px">
                                <i class="bi bi-box-arrow-up-right me-1"></i>Open Lab Request
                            </a>
                        </div>
                    </div>

                    <div class="row g-2 small mb-2">
                        <div class="col-sm-6">
                            <div class="text-muted">Patient</div>
                            <div id="idResPatientName" class="fw-semibold"></div>
                            <div id="idResPatientNo" class="font-monospace text-muted" style="font-size: 0.75rem;"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted">Laboratory Request</div>
                            <div id="idResRequestNo" class="font-monospace fw-semibold"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted">Specimen Type &amp; Container</div>
                            <div id="idResSpecimenType" class="fw-semibold"></div>
                            <div id="idResContainerType" class="text-muted" style="font-size: 0.75rem;"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted">Associated Requested Tests</div>
                            <div id="idResTests" class="fw-semibold"></div>
                        </div>
                        <div class="col-12 d-none" id="idResReceiptWrap">
                            <div class="text-muted">Recorded Collection / Receipt Info</div>
                            <div id="idResReceiptInfo" class="small"></div>
                        </div>
                    </div>

                    {{-- Replacement Specimen ID Quick Lookup (when rejected/superseded) --}}
                    <div id="idResReplacementWrap" class="alert alert-warning py-2 px-3 small mb-2 d-none">
                        <span id="idResReplacementText"></span>
                        <button type="button" id="idResLookupReplacementBtn" class="btn btn-xs btn-warning text-dark ms-2" style="font-size:.72rem;padding:1px 8px">
                            Look Up Replacement
                        </button>
                    </div>

                    {{-- Direct Proceed to Testing Action (MedTech Only, active eligible specimens) --}}
                    @if($canProceedFromModal)
                        <form id="idResProceedForm" method="POST" action="#" class="mt-2 pt-2 border-top d-none">
                            @csrf
                            <input type="hidden" name="expected_lab_request_id" id="idProceedRequestId">
                            <input type="hidden" name="expected_patient_id" id="idProceedPatientId">
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <button type="submit" class="btn btn-sm btn-success">
                                    <i class="bi bi-play-circle-fill me-1"></i>Proceed to Testing
                                </button>
                                <span class="text-muted small">Verify physical specimen label matches patient and request before proceeding.</span>
                            </div>
                        </form>

                        {{-- Quick Encode Links when Specimen is already Processing / Accepted --}}
                        <div id="idResEncodeWrap" class="mt-2 pt-2 border-top d-none">
                            <div class="small fw-semibold text-success mb-1"><i class="bi bi-check-circle-fill me-1"></i>Eligible for Result Encoding</div>
                            <div id="idResEncodeButtons" class="d-flex flex-wrap gap-2"></div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary id-clear-btn">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Clear
                </button>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('identifySpecimenModal');
    if (!modalEl) return;

    const form = document.getElementById('identifySpecimenForm');
    const input = document.getElementById('identifySpecimenIdInput');
    const submitBtn = document.getElementById('identifySpecimenSubmitBtn');
    const alertBox = document.getElementById('identifyAlertBox');
    const resultCard = document.getElementById('identifyResultCard');
    const replacementWrap = document.getElementById('idResReplacementWrap');
    const replacementBtn = document.getElementById('idResLookupReplacementBtn');
    const proceedForm = document.getElementById('idResProceedForm');
    const encodeWrap = document.getElementById('idResEncodeWrap');
    const encodeButtons = document.getElementById('idResEncodeButtons');
    const lookupBaseUrl = @json(route('lab.specimens.identify'));
    const contextRequestId = modalEl.getAttribute('data-context-request-id') || '';

    function resetOutput() {
        alertBox.classList.add('d-none');
        alertBox.className = 'alert d-none py-2 px-3 small mb-3';
        resultCard.classList.add('d-none');
        replacementWrap.classList.add('d-none');
        if (proceedForm) proceedForm.classList.add('d-none');
        if (encodeWrap) encodeWrap.classList.add('d-none');
    }

    function showAlert(type, message) {
        alertBox.className = `alert alert-${type} py-2 px-3 small mb-3`;
        alertBox.textContent = message;
    }

    function statusBadgeClass(status) {
        switch (status) {
            case 'Accepted':
            case 'Completed':
                return 'badge bg-success';
            case 'Processing':
                return 'badge bg-primary';
            case 'Rejected':
                return 'badge bg-danger';
            case 'Under Inspection':
            case 'Received':
                return 'badge bg-warning text-dark';
            default:
                return 'badge bg-secondary';
        }
    }

    async function performLookup(rawId) {
        const specimenId = (rawId || '').trim();
        resetOutput();

        if (!specimenId) {
            showAlert('warning', 'Please enter a Specimen ID (e.g., SPEC-2026-00006).');
            input.focus();
            return;
        }

        submitBtn.disabled = true;
        try {
            const params = new URLSearchParams({ specimen_id: specimenId });
            if (contextRequestId) {
                params.set('expected_lab_request_id', contextRequestId);
            }

            const res = await fetch(`${lookupBaseUrl}?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await res.json();
            if (!res.ok || !data.found) {
                showAlert('danger', data.message || `Specimen ID [${specimenId}] was not found.`);
                input.select();
                return;
            }

            document.getElementById('idResSpecimenNo').textContent = data.specimen_no || specimenId;
            const badge = document.getElementById('idResStatusBadge');
            badge.className = statusBadgeClass(data.status);
            badge.textContent = data.is_superseded && !data.is_rejected
                ? `${data.status} (Superseded)`
                : data.status;

            document.getElementById('idResPatientName').textContent = data.patient_name || 'Unknown Patient';
            document.getElementById('idResPatientNo').textContent = data.patient_no || '—';
            document.getElementById('idResRequestNo').textContent = data.request_no || '—';
            document.getElementById('idResSpecimenType').textContent = data.specimen_type || '—';
            document.getElementById('idResContainerType').textContent = data.container_type || 'Standard laboratory container';
            document.getElementById('idResTests').textContent = data.associated_tests || '—';

            const reqLink = document.getElementById('idResRequestLink');
            if (data.request_url) {
                reqLink.href = data.request_url;
                reqLink.classList.remove('d-none');
            } else {
                reqLink.classList.add('d-none');
            }

            const receiptParts = [];
            if (data.collection_source) receiptParts.push(`Source: ${data.collection_source}`);
            if (data.collected_at) receiptParts.push(`Collected: ${data.collected_at}`);
            if (data.received_at) receiptParts.push(`Received: ${data.received_at}${data.received_by_name ? ' by ' + data.received_by_name : ''}`);
            const receiptWrap = document.getElementById('idResReceiptWrap');
            if (receiptParts.length > 0) {
                document.getElementById('idResReceiptInfo').textContent = receiptParts.join(' • ');
                receiptWrap.classList.remove('d-none');
            } else {
                receiptWrap.classList.add('d-none');
            }

            resultCard.classList.remove('d-none');

            if (data.mismatch) {
                showAlert('danger', data.mismatch_message || 'Specimen belongs to a different laboratory request or patient.');
            } else if (data.is_rejected) {
                const reason = data.rejection_reason ? ` Reason: ${data.rejection_reason}.` : '';
                showAlert('danger', `Specimen ${data.specimen_no} is REJECTED and cannot proceed to testing.${reason}`);
            } else if (data.is_superseded) {
                showAlert('danger', `Specimen ${data.specimen_no} has been SUPERSEDED and cannot proceed to testing.`);
            } else if (data.is_completed) {
                showAlert('success', `Specimen ${data.specimen_no} is already Completed.`);
            }

            if ((data.is_rejected || data.is_superseded) && data.replacement_specimen_no) {
                document.getElementById('idResReplacementText').textContent = `Active replacement Specimen ID: ${data.replacement_specimen_no}`;
                replacementBtn.setAttribute('data-specimen-id', data.replacement_specimen_no);
                replacementWrap.classList.remove('d-none');
            }

            if (proceedForm && data.can_proceed_to_testing && data.proceed_url) {
                proceedForm.action = data.proceed_url;
                document.getElementById('idProceedRequestId').value = data.lab_request_id || '';
                document.getElementById('idProceedPatientId').value = data.patient_id || '';
                proceedForm.classList.remove('d-none');
            } else if (encodeWrap && !data.mismatch && !data.is_rejected && !data.is_superseded && (data.is_processing || data.status === 'Accepted')) {
                encodeButtons.innerHTML = '';
                (data.associated_test_items || []).forEach(item => {
                    const a = document.createElement('a');
                    a.href = item.has_result ? (data.request_url || '#') : item.encode_url;
                    a.className = item.has_result ? 'btn btn-xs btn-outline-success' : 'btn btn-xs btn-success';
                    a.style.cssText = 'font-size:.75rem;padding:2px 8px';
                    a.textContent = item.has_result ? `${item.name} (${item.status})` : `Encode Result: ${item.name}`;
                    encodeButtons.appendChild(a);
                });
                if (encodeButtons.children.length > 0) {
                    encodeWrap.classList.remove('d-none');
                }
            }
        } catch (err) {
            showAlert('danger', 'Unable to identify specimen right now. Please try again.');
        } finally {
            submitBtn.disabled = false;
        }
    }

    modalEl.addEventListener('shown.bs.modal', function () {
        input.focus();
        input.select();
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        performLookup(input.value);
    });

    if (replacementBtn) {
        replacementBtn.addEventListener('click', function () {
            const repId = this.getAttribute('data-specimen-id') || '';
            input.value = repId;
            performLookup(repId);
        });
    }

    modalEl.querySelectorAll('.id-clear-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            input.value = '';
            resetOutput();
            input.focus();
        });
    });
});
</script>
@endpush
