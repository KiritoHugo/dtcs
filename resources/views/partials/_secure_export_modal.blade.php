{{-- ── Global Secure Print & Encrypted Export Print Password Modal (Non-PMS Only) ── --}}
@php
    $seUserMustChange = auth()->check() && auth()->user()->mustChangePrintPassword();
@endphp

<style>
    #dtcsSecureExportModal .modal-content {
        border-radius: 0.85rem;
        border: 1px solid var(--border, #e2e8f0);
        background: var(--card, #ffffff);
        color: var(--text, #0f172a);
    }
    #dtcsSecureExportModal .modal-header {
        border-bottom-color: var(--border, #e2e8f0);
        background: var(--surface, #f8fafc);
        border-top-left-radius: 0.85rem;
        border-top-right-radius: 0.85rem;
    }
    #dtcsSecureExportModal .modal-footer {
        border-top-color: var(--border, #e2e8f0);
    }
    #dtcsSecureExportModal .se-info-box {
        background: var(--surface, #f8fafc);
        border: 1px solid var(--border, #e2e8f0);
        border-radius: 0.6rem;
        padding: 0.65rem 0.85rem;
        font-size: 0.8rem;
        color: var(--text-soft, #475569);
    }
    #dtcsSecureExportModal .se-change-box {
        background: rgba(245, 158, 11, 0.08);
        border: 1px solid rgba(245, 158, 11, 0.35);
        border-radius: 0.65rem;
        padding: 0.85rem;
    }
    html[data-theme="dark"] #dtcsSecureExportModal .modal-content {
        background: #141619;
        border-color: #2b3035;
        color: #f8fafc;
    }
    html[data-theme="dark"] #dtcsSecureExportModal .modal-header {
        background: #1b1e22;
        border-bottom-color: #2b3035;
    }
    html[data-theme="dark"] #dtcsSecureExportModal .modal-footer {
        border-top-color: #2b3035;
    }
    html[data-theme="dark"] #dtcsSecureExportModal .se-info-box {
        background: #1c2024;
        border-color: #2f353b;
        color: #cbd5e1;
    }
    html[data-theme="dark"] #dtcsSecureExportModal .btn-close {
        filter: invert(1) grayscale(100%) brightness(200%);
    }
</style>

<div class="modal fade print-hide no-print" id="dtcsSecureExportModal" tabindex="-1" aria-labelledby="dtcsSecureExportTitle" aria-hidden="true" data-must-change-initial="{{ $seUserMustChange ? '1' : '0' }}">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg">
            <div class="modal-header py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle p-2 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                        <i class="bi bi-shield-lock-fill" id="dtcsExportModalIcon"></i>
                    </span>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="dtcsSecureExportTitle">Verify Print Password</h6>
                        <div class="text-muted" style="font-size: 0.76rem;" id="dtcsExportModalSubtitle">DTCS Protected Output Authorization</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="dtcsSecureExportForm" autocomplete="off">
                <div class="modal-body">
                    <div class="se-info-box mb-3">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <span class="fw-semibold" id="dtcsExportDocLabel">Clinical Record</span>
                            <span class="badge bg-secondary" id="dtcsExportFormatBadge">PRINT</span>
                        </div>
                        <div id="dtcsExportSecurityHint" style="font-size: 0.76rem;">
                            Enter your personal DTCS Print Password (separate from your login password) to authorize this output.
                        </div>
                    </div>

                    <div class="alert alert-danger py-2 px-3 small d-none mb-3" id="dtcsExportErrorAlert" role="alert"></div>
                    <div class="alert alert-success py-2 px-3 small d-none mb-3" id="dtcsExportSuccessAlert" role="status"></div>

                    <div class="mb-3">
                        <label for="dtcsExportPrintPassword" class="form-label fw-semibold small mb-1" id="dtcsExportCurrentPasswordLabel">
                            Print Password <span class="text-danger">*</span>
                        </label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="bi bi-key-fill"></i></span>
                            <input type="password"
                                   id="dtcsExportPrintPassword"
                                   name="print_password"
                                   class="form-control"
                                   required
                                   autocomplete="off"
                                   placeholder="Enter your Print Password">
                            <button type="button" class="btn btn-outline-secondary dtcs-se-eye" data-target="dtcsExportPrintPassword" aria-label="Show or hide Print Password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="form-text" style="font-size: 0.73rem;">
                            Use your account's dedicated Print Password — never your regular login password.
                        </div>
                    </div>

                    {{-- Mandatory Initial / Reset Print Password Change Panel --}}
                    <div class="se-change-box d-none mb-2" id="dtcsFirstUseChangeBox">
                        <div class="fw-bold small text-warning-emphasis mb-1">
                            <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                            Initial / Reset Print Password Change Required
                        </div>
                        <p class="small text-muted mb-2" style="font-size: 0.76rem;">
                            Your account is using an initial or Super Admin-reset Print Password. Set a new personal Print Password (min 8 characters, not the default) to proceed. Your login password will not be affected.
                        </p>

                        <div class="mb-2">
                            <label for="dtcsNewPrintPassword" class="form-label fw-semibold small mb-1">
                                New Personal Print Password <span class="text-danger">*</span>
                            </label>
                            <div class="input-group input-group-sm">
                                <input type="password"
                                       id="dtcsNewPrintPassword"
                                       name="new_print_password"
                                       class="form-control"
                                       minlength="8"
                                       autocomplete="new-password"
                                       placeholder="Minimum 8 characters">
                                <button type="button" class="btn btn-outline-secondary dtcs-se-eye" data-target="dtcsNewPrintPassword" aria-label="Show or hide new Print Password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="dtcsNewPrintPasswordConfirm" class="form-label fw-semibold small mb-1">
                                Confirm New Print Password <span class="text-danger">*</span>
                            </label>
                            <div class="input-group input-group-sm">
                                <input type="password"
                                       id="dtcsNewPrintPasswordConfirm"
                                       name="new_print_password_confirmation"
                                       class="form-control"
                                       minlength="8"
                                       autocomplete="new-password"
                                       placeholder="Re-enter new Print Password">
                                <button type="button" class="btn btn-outline-secondary dtcs-se-eye" data-target="dtcsNewPrintPasswordConfirm" aria-label="Show or hide confirmation">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer py-2.5">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary px-3" id="dtcsExportSubmitBtn">
                        <span class="dtcs-se-btn-label"><i class="bi bi-shield-check me-1"></i>Authorize &amp; Proceed</span>
                        <span class="dtcs-se-btn-spinner d-none">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Verifying...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.__dtcsSecureExportBound) return;
    window.__dtcsSecureExportBound = true;

    const EXECUTE_URL = @json(route('secure-export.execute'));
    const CSRF_TOKEN  = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());

    let activeState = {
        resourceType: '',
        resourceId: null,
        format: 'print',
        label: '',
        filters: {},
        requiresChange: false,
    };

    function getElements() {
        return {
            modalEl: document.getElementById('dtcsSecureExportModal'),
            form: document.getElementById('dtcsSecureExportForm'),
            title: document.getElementById('dtcsSecureExportTitle'),
            subtitle: document.getElementById('dtcsExportModalSubtitle'),
            icon: document.getElementById('dtcsExportModalIcon'),
            docLabel: document.getElementById('dtcsExportDocLabel'),
            formatBadge: document.getElementById('dtcsExportFormatBadge'),
            hint: document.getElementById('dtcsExportSecurityHint'),
            errorAlert: document.getElementById('dtcsExportErrorAlert'),
            successAlert: document.getElementById('dtcsExportSuccessAlert'),
            curPassLabel: document.getElementById('dtcsExportCurrentPasswordLabel'),
            curPassInput: document.getElementById('dtcsExportPrintPassword'),
            changeBox: document.getElementById('dtcsFirstUseChangeBox'),
            newPassInput: document.getElementById('dtcsNewPrintPassword'),
            newPassConfirmInput: document.getElementById('dtcsNewPrintPasswordConfirm'),
            submitBtn: document.getElementById('dtcsExportSubmitBtn'),
        };
    }

    function wipePasswords() {
        const els = getElements();
        if (!els.modalEl) return;
        [els.curPassInput, els.newPassInput, els.newPassConfirmInput].forEach(function (inp) {
            if (inp) {
                inp.value = '';
                inp.type = 'password';
            }
        });
        els.modalEl.querySelectorAll('.dtcs-se-eye i').forEach(function (ic) {
            ic.className = 'bi bi-eye';
        });
    }

    function setRequiresChange(required) {
        const els = getElements();
        activeState.requiresChange = Boolean(required);
        if (!els.changeBox) return;

        if (activeState.requiresChange) {
            els.changeBox.classList.remove('d-none');
            if (els.newPassInput) els.newPassInput.required = true;
            if (els.newPassConfirmInput) els.newPassConfirmInput.required = true;
            if (els.curPassLabel) {
                els.curPassLabel.innerHTML = 'Current (Initial / Reset) Print Password <span class="text-danger">*</span>';
            }
        } else {
            els.changeBox.classList.add('d-none');
            if (els.newPassInput) {
                els.newPassInput.required = false;
                els.newPassInput.value = '';
            }
            if (els.newPassConfirmInput) {
                els.newPassConfirmInput.required = false;
                els.newPassConfirmInput.value = '';
            }
            if (els.curPassLabel) {
                els.curPassLabel.innerHTML = 'Print Password <span class="text-danger">*</span>';
            }
        }
    }

    function setLoading(loading) {
        const els = getElements();
        if (!els.submitBtn) return;
        els.submitBtn.disabled = loading;
        const lbl = els.submitBtn.querySelector('.dtcs-se-btn-label');
        const spn = els.submitBtn.querySelector('.dtcs-se-btn-spinner');
        if (lbl) lbl.classList.toggle('d-none', loading);
        if (spn) spn.classList.toggle('d-none', !loading);
    }

    function showError(msg) {
        const els = getElements();
        if (!els.errorAlert) return;
        els.errorAlert.textContent = msg;
        els.errorAlert.classList.remove('d-none');
    }

    function clearAlerts() {
        const els = getElements();
        if (els.errorAlert) {
            els.errorAlert.textContent = '';
            els.errorAlert.classList.add('d-none');
        }
        if (els.successAlert) {
            els.successAlert.textContent = '';
            els.successAlert.classList.add('d-none');
        }
    }

    function parseFilename(contentDisposition, fallbackName) {
        if (!contentDisposition) return fallbackName;
        const match = /filename\*?=(?:UTF-8''|")?([^";\r\n]+)"?/i.exec(contentDisposition);
        return match && match[1] ? decodeURIComponent(match[1].trim()) : fallbackName;
    }

    function openExportModal(triggerEl) {
        const els = getElements();
        if (!els.modalEl) return;

        let filters = {};
        try {
            const raw = triggerEl.getAttribute('data-export-filters');
            if (raw) filters = JSON.parse(raw);
        } catch (e) {
            filters = {};
        }

        const rawId = triggerEl.getAttribute('data-resource-id');
        activeState = {
            resourceType: triggerEl.getAttribute('data-resource-type') || '',
            resourceId: rawId && rawId !== '' ? parseInt(rawId, 10) : null,
            format: (triggerEl.getAttribute('data-export-format') || 'print').toLowerCase(),
            label: triggerEl.getAttribute('data-export-label') || 'DTCS Record',
            filters: filters,
            requiresChange: els.modalEl.getAttribute('data-must-change-initial') === '1',
        };

        wipePasswords();
        clearAlerts();
        setLoading(false);
        setRequiresChange(activeState.requiresChange);

        els.docLabel.textContent = activeState.label;

        if (activeState.format === 'pdf') {
            els.title.textContent = 'Authorize Encrypted PDF Export';
            els.subtitle.textContent = 'PDF will be password-protected with your Print Password';
            els.icon.className = 'bi bi-file-earmark-pdf-fill';
            els.formatBadge.textContent = 'ENCRYPTED PDF';
            els.formatBadge.className = 'badge bg-danger';
            els.hint.textContent = 'Enter your Print Password to generate and download a password-protected PDF. You will need the same Print Password to open the downloaded PDF.';
        } else if (activeState.format === 'csv') {
            els.title.textContent = 'Authorize Protected CSV Export';
            els.subtitle.textContent = 'CSV is packaged in an AES-256 encrypted ZIP archive';
            els.icon.className = 'bi bi-file-earmark-spreadsheet-fill';
            els.formatBadge.textContent = 'ENCRYPTED CSV ZIP';
            els.formatBadge.className = 'badge bg-success';
            els.hint.textContent = 'Enter your Print Password to download a formula-safe CSV inside an AES-256 password-protected ZIP archive. Use your Print Password to extract it.';
        } else {
            els.title.textContent = 'Authorize Secure Print';
            els.subtitle.textContent = 'Single-use print authorization bound to your account';
            els.icon.className = 'bi bi-printer-fill';
            els.formatBadge.textContent = 'SECURE PRINT';
            els.formatBadge.className = 'badge bg-primary';
            els.hint.textContent = 'Enter your personal DTCS Print Password (separate from your login password) to open the verified print sheet.';
        }

        const bsModal = bootstrap.Modal.getOrCreateInstance(els.modalEl);
        bsModal.show();
    }

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-secure-export-trigger="1"]');
        if (trigger) {
            e.preventDefault();
            openExportModal(trigger);
            return;
        }

        const eyeBtn = e.target.closest('.dtcs-se-eye');
        if (eyeBtn) {
            const targetId = eyeBtn.getAttribute('data-target');
            const input = targetId ? document.getElementById(targetId) : null;
            if (input) {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                const icon = eyeBtn.querySelector('i');
                if (icon) icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const els = getElements();
        if (!els.modalEl || !els.form) return;

        els.modalEl.addEventListener('shown.bs.modal', function () {
            if (els.curPassInput) els.curPassInput.focus();
        });

        els.modalEl.addEventListener('hidden.bs.modal', function () {
            wipePasswords();
            clearAlerts();
            setLoading(false);
        });

        els.form.addEventListener('submit', async function (e) {
            e.preventDefault();
            clearAlerts();

            const printPassword = els.curPassInput ? els.curPassInput.value : '';
            if (!printPassword) {
                showError('Please enter your Print Password.');
                return;
            }

            const payload = {
                resource_type: activeState.resourceType,
                resource_id: activeState.resourceId,
                format: activeState.format,
                print_password: printPassword,
                filters: activeState.filters,
            };

            if (activeState.requiresChange) {
                const newPass = els.newPassInput ? els.newPassInput.value : '';
                const confirmPass = els.newPassConfirmInput ? els.newPassConfirmInput.value : '';
                if (!newPass || newPass.length < 8) {
                    showError('Your new personal Print Password must be at least 8 characters.');
                    return;
                }
                if (newPass !== confirmPass) {
                    showError('New Print Password confirmation does not match.');
                    return;
                }
                payload.new_print_password = newPass;
                payload.new_print_password_confirmation = confirmPass;
            }

            setLoading(true);

            try {
                const response = await fetch(EXECUTE_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json, application/pdf, application/zip',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload),
                });

                const contentType = (response.headers.get('content-type') || '').toLowerCase();

                if (response.ok && (contentType.includes('application/pdf') || contentType.includes('application/zip'))) {
                    const blob = await response.blob();
                    const ext = contentType.includes('application/pdf') ? 'pdf' : 'zip';
                    const filename = parseFilename(
                        response.headers.get('content-disposition'),
                        'dtcs-export.' + ext
                    );
                    const blobUrl = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = blobUrl;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    setTimeout(function () { URL.revokeObjectURL(blobUrl); }, 5000);

                    // Once initial password change succeeded, update modal dataset
                    if (activeState.requiresChange) {
                        els.modalEl.setAttribute('data-must-change-initial', '0');
                    }

                    wipePasswords();
                    bootstrap.Modal.getOrCreateInstance(els.modalEl).hide();
                    return;
                }

                const data = contentType.includes('application/json') ? await response.json() : {};

                if (response.ok && data && data.ok && data.print_url) {
                    if (activeState.requiresChange) {
                        els.modalEl.setAttribute('data-must-change-initial', '0');
                    }
                    wipePasswords();
                    bootstrap.Modal.getOrCreateInstance(els.modalEl).hide();
                    window.open(data.print_url, '_blank', 'noopener');
                    return;
                }

                if (response.status === 428 || data?.requires_password_change) {
                    els.modalEl.setAttribute('data-must-change-initial', '1');
                    setRequiresChange(true);
                    showError(data?.message || 'You must set a new personal Print Password before continuing.');
                    if (els.newPassInput) els.newPassInput.focus();
                    return;
                }

                let errMsg = data?.message || 'Unable to authorize this action. Please verify your Print Password and permissions.';
                if (data?.errors && typeof data.errors === 'object') {
                    const firstKey = Object.keys(data.errors)[0];
                    if (firstKey && Array.isArray(data.errors[firstKey]) && data.errors[firstKey][0]) {
                        errMsg = data.errors[firstKey][0];
                    }
                }
                showError(errMsg);
            } catch (err) {
                showError('A network or server error occurred while processing your request. Please try again.');
            } finally {
                setLoading(false);
            }
        });
    });
})();
</script>
