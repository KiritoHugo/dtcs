@extends('layouts.app')

@section('title', 'Add New Medicine — Pharmacy Product Catalog')
@section('page-title', 'Add New Medicine')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.dashboard') }}" class="text-decoration-none">Pharmacy</a></li>
    <li class="breadcrumb-item"><a href="{{ route('pharmacy.products.index') }}" class="text-decoration-none">Products &amp; Pricing</a></li>
    <li class="breadcrumb-item active">Add New Medicine</li>
@endsection

@section('content')
<div class="container-fluid px-0">

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-xs mb-3" role="alert">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Please check the required fields:</div>
            <ul class="mb-0 small ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4 bg-dark text-white rounded-3">
        <div class="card-body p-4 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-success bg-opacity-25 text-success p-3 rounded-3 fs-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                    <i class="bi bi-capsule-pill"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-0 text-white">Add New Medicine</h4>
                    <p class="text-white-50 small mb-0 mt-1">
                        Register a new medicine directly as <strong>Active</strong> with <strong>0 initial stock</strong> until an actual delivery is received.
                    </p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('pharmacy.products.index') }}" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-arrow-left me-1"></i> Back to Products &amp; Pricing
                </a>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('pharmacy.products.store') }}">
        @csrf
        <input type="hidden" name="return_to" value="products">

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="fw-bold mb-0"><i class="bi bi-journal-medical me-2 text-success"></i>1. Product Information</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold" for="medSkuInput">SKU / Item Code <span class="text-muted fw-normal">(Auto-generated)</span></label>
                        <input type="text" id="medSkuInput" name="sku" class="form-control form-control-sm font-monospace bg-light"
                               value="{{ old('sku') }}" placeholder="Auto: {{ $nextAutoSku ?? 'MED-PARA-500TAB-10' }}" readonly>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold mb-0" for="medCategoryComboInput">Category <span class="text-danger">*</span></label>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold text-success" id="toggleAddCategoryBtn" style="font-size: 0.78rem;">
                                <i class="bi bi-plus-circle me-1"></i>+ Add New Category
                            </button>
                        </div>
                        <div class="position-relative" id="medCategoryCombobox">
                            <input type="hidden" name="category" id="medCategoryValue" value="{{ old('category') }}">
                            <div class="input-group input-group-sm">
                                <input type="text"
                                       id="medCategoryComboInput"
                                       class="form-control"
                                       value="{{ old('category') }}"
                                       placeholder="Search or select medicine category..."
                                       autocomplete="off"
                                       required>
                                <button type="button" class="btn btn-outline-secondary" id="medCategoryComboToggle" tabindex="-1" aria-label="Toggle categories">
                                    <i class="bi bi-chevron-down"></i>
                                </button>
                            </div>
                            <div id="medCategoryDropdownMenu"
                                 class="dropdown-menu w-100 shadow-sm p-1 mt-1"
                                 style="max-height: 190px; overflow-y: auto; z-index: 1080;">
                                @foreach($categories as $cat)
                                    <button type="button"
                                            class="dropdown-item small rounded-1 py-1 px-2 med-category-option"
                                            data-value="{{ $cat }}">
                                        {{ $cat }}
                                    </button>
                                @endforeach
                                <div id="medCategoryNoMatch" class="dropdown-item-text small text-muted py-1 px-2 d-none">
                                    No matching category. Click <strong>+ Add New Category</strong> to create one.
                                </div>
                            </div>
                        </div>
                        <div id="inlineAddCategoryBox" class="mt-2 p-2 rounded-2 bg-light border d-none">
                            <label class="form-label small fw-semibold mb-1" for="newCategoryNameInput">New Category Name <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                                <input type="text" id="newCategoryNameInput" class="form-control" maxlength="80" placeholder="e.g. Antibiotics">
                                <button type="button" class="btn btn-success fw-semibold" id="saveNewCategoryBtn">Save</button>
                                <button type="button" class="btn btn-outline-secondary" id="cancelNewCategoryBtn">Cancel</button>
                            </div>
                            <div id="newCategoryFeedback" class="small mt-1 d-none"></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold" for="medGenericNameInput">Generic Name <span class="text-danger">*</span></label>
                        <input type="text" id="medGenericNameInput" name="generic_name" class="form-control form-control-sm" required
                               value="{{ old('generic_name') }}" placeholder="e.g. Paracetamol">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Brand Name <span class="text-muted fw-normal">(Optional for generic medicines)</span></label>
                        <input type="text" name="brand_name" class="form-control form-control-sm"
                               value="{{ old('brand_name') }}" placeholder="e.g. Biogesic (leave blank if generic)">
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="fw-bold mb-0"><i class="bi bi-capsule me-2 text-success"></i>2. Dosage &amp; Formulation</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold" for="medStrengthInput">Strength <span class="text-danger">*</span></label>
                        <input type="text" id="medStrengthInput" name="strength" class="form-control form-control-sm" required
                               value="{{ old('strength') }}" placeholder="e.g. 500 mg">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold" for="medDosageFormSelect">Dosage Form <span class="text-danger">*</span></label>
                        <select id="medDosageFormSelect" name="dosage_form" class="form-select form-select-sm" required>
                            @foreach(['Tablet', 'Capsule', 'Syrup', 'Suspension', 'Injection', 'Vial', 'Ampoule', 'Cream', 'Ointment', 'Drops', 'Inhaler', 'Nebule', 'Sachet', 'Syrup / Suspension', 'Vial / Ampoule', 'Inhaler / Nebule', 'Ointment / Cream', 'Other'] as $form)
                                <option value="{{ $form }}" {{ old('dosage_form') === $form ? 'selected' : '' }}>{{ $form }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Route of Administration <span class="text-danger">*</span></label>
                        <select name="route_of_administration" class="form-select form-select-sm" required>
                            @foreach(['Oral', 'Intravenous (IV)', 'Intramuscular (IM)', 'Subcutaneous (SC)', 'Topical', 'Inhalation', 'Ophthalmic / Otic', 'Other'] as $route)
                                <option value="{{ $route }}" {{ old('route_of_administration') === $route ? 'selected' : '' }}>{{ $route }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Dispensing Unit <span class="text-danger">*</span></label>
                        <input type="text" name="unit" class="form-control form-control-sm" required
                               value="{{ old('unit', 'tablet') }}" placeholder="tablet, capsule, bottle, vial">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Packaging Type</label>
                        <select name="packaging_type" class="form-select form-select-sm">
                            @foreach(['Box', 'Blister', 'Pack', 'Bottle', 'Single Unit', 'Vial', 'Ampoule', 'Sachet', 'Standard'] as $pkg)
                                <option value="{{ $pkg }}" {{ old('packaging_type', 'Box') === $pkg ? 'selected' : '' }}>{{ $pkg }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold" for="medPackSizeInput">Pack Size (Units per Pack)</label>
                        <input type="text" id="medPackSizeInput" name="pack_size" class="form-control form-control-sm"
                               value="{{ old('pack_size', '1') }}" placeholder="e.g. 10, 14, 100">
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="fw-bold mb-0"><i class="bi bi-sliders me-2 text-primary"></i>3. Inventory &amp; Pricing</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Reorder Level <span class="text-danger">*</span></label>
                        <input type="number" name="reorder_level" class="form-control form-control-sm" min="0" required
                               value="{{ old('reorder_level', 20) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Acquisition Cost (₱) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="acquisition_cost" class="form-control form-control-sm font-monospace" required
                               value="{{ old('acquisition_cost', '0.00') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Approved Selling Price (₱) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="approved_selling_price" class="form-control form-control-sm font-monospace" required
                               value="{{ old('approved_selling_price') }}" placeholder="0.00">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Prescription Classification</label>
                        <select name="requires_prescription" class="form-select form-select-sm">
                            <option value="0" {{ (string) old('requires_prescription', '0') === '0' ? 'selected' : '' }}>OTC (No Prescription Required)</option>
                            <option value="1" {{ (string) old('requires_prescription') === '1' ? 'selected' : '' }}>Prescription Required (Rx)</option>
                        </select>
                    </div>
                </div>

                <div class="alert alert-info border-0 small py-2 mt-3 mb-0">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    Saving registers this medicine immediately as <strong>Active</strong> with <strong>0 initial stock</strong>. Stock increases only when a physical delivery is received.
                </div>
            </div>
            <div class="card-footer bg-light py-3 d-flex justify-content-end gap-2">
                <a href="{{ route('pharmacy.products.index') }}" class="btn btn-sm btn-outline-secondary px-3">Cancel</a>
                <button type="submit" class="btn btn-sm btn-success fw-bold px-4">
                    <i class="bi bi-check2-circle me-1"></i> Save Medicine
                </button>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const comboWrap       = document.getElementById('medCategoryCombobox');
    const comboInput      = document.getElementById('medCategoryComboInput');
    const comboHidden     = document.getElementById('medCategoryValue');
    const comboToggle     = document.getElementById('medCategoryComboToggle');
    const comboMenu       = document.getElementById('medCategoryDropdownMenu');
    const comboNoMatch    = document.getElementById('medCategoryNoMatch');
    const toggleAddCatBtn = document.getElementById('toggleAddCategoryBtn');
    const addCatBox       = document.getElementById('inlineAddCategoryBox');
    const newCatInput     = document.getElementById('newCategoryNameInput');
    const saveCatBtn      = document.getElementById('saveNewCategoryBtn');
    const cancelCatBtn    = document.getElementById('cancelNewCategoryBtn');
    const catFeedback     = document.getElementById('newCategoryFeedback');
    const catStoreUrl     = @json(route('pharmacy.products.categories.store'));
    const csrfToken       = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());

    function getOptionBtns() {
        return comboMenu ? Array.from(comboMenu.querySelectorAll('.med-category-option')) : [];
    }
    function openMenu()  { if (comboMenu) comboMenu.classList.add('show'); }
    function closeMenu() { if (comboMenu) comboMenu.classList.remove('show'); }

    function filterOptions(showAll) {
        if (!comboInput || !comboMenu) return;
        const term = showAll ? '' : comboInput.value.trim().toLowerCase();
        let count = 0;
        getOptionBtns().forEach(function (btn) {
            const val = (btn.getAttribute('data-value') || '').toLowerCase();
            const match = term === '' || val.includes(term);
            btn.classList.toggle('d-none', !match);
            btn.classList.toggle('active', comboHidden && comboHidden.value.toLowerCase() === val);
            if (match) count++;
        });
        if (comboNoMatch) comboNoMatch.classList.toggle('d-none', count > 0);
    }

    function selectCategory(val) {
        if (comboHidden) comboHidden.value = val;
        if (comboInput) { comboInput.value = val; comboInput.setCustomValidity(''); }
        filterOptions(true);
        closeMenu();
    }

    function bindOpt(btn) {
        btn.addEventListener('mousedown', function (e) {
            e.preventDefault();
            selectCategory(btn.getAttribute('data-value') || '');
        });
    }

    getOptionBtns().forEach(bindOpt);

    if (comboInput) {
        comboInput.addEventListener('focus', function () { filterOptions(false); openMenu(); });
        comboInput.addEventListener('input', function () {
            const typed = comboInput.value.trim().toLowerCase();
            const exact = getOptionBtns().find((b) => (b.getAttribute('data-value') || '').toLowerCase() === typed);
            if (exact) {
                if (comboHidden) comboHidden.value = exact.getAttribute('data-value') || '';
                comboInput.setCustomValidity('');
            } else {
                if (comboHidden) comboHidden.value = '';
                comboInput.setCustomValidity(typed === '' ? '' : 'Please select an existing category or use + Add New Category.');
            }
            filterOptions(false);
            openMenu();
        });
    }

    if (comboToggle) {
        comboToggle.addEventListener('click', function () {
            if (!comboMenu) return;
            if (comboMenu.classList.contains('show')) closeMenu();
            else { filterOptions(true); openMenu(); if (comboInput) comboInput.focus(); }
        });
    }

    document.addEventListener('click', function (e) {
        if (comboWrap && !comboWrap.contains(e.target)) closeMenu();
    });

    function showCatFeedback(msg, isError) {
        if (!catFeedback) return;
        catFeedback.textContent = msg;
        catFeedback.classList.remove('d-none', 'text-danger', 'text-success');
        catFeedback.classList.add(isError ? 'text-danger' : 'text-success');
    }

    if (toggleAddCatBtn && addCatBox) {
        toggleAddCatBtn.addEventListener('click', function () {
            const willShow = addCatBox.classList.contains('d-none');
            addCatBox.classList.toggle('d-none');
            if (catFeedback) catFeedback.classList.add('d-none');
            if (willShow && newCatInput) { closeMenu(); newCatInput.focus(); }
        });
    }

    if (cancelCatBtn && addCatBox) {
        cancelCatBtn.addEventListener('click', function () {
            if (newCatInput) newCatInput.value = '';
            if (catFeedback) catFeedback.classList.add('d-none');
            addCatBox.classList.add('d-none');
        });
    }

    async function submitNewCategory() {
        if (!newCatInput || !saveCatBtn || !comboMenu) return;
        const rawName = newCatInput.value.trim();
        if (rawName.length < 2) {
            showCatFeedback('Please enter a category name (at least 2 characters).', true);
            newCatInput.focus();
            return;
        }
        saveCatBtn.disabled = true;
        saveCatBtn.textContent = 'Saving...';
        try {
            const resp = await fetch(catStoreUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ name: rawName }),
            });
            const data = await resp.json();
            if (!resp.ok) {
                const errMsg = (data.errors && data.errors.name && data.errors.name[0]) || data.message || 'Unable to add category.';
                showCatFeedback(errMsg, true);
                return;
            }
            const newName = data.name;
            let btn = getOptionBtns().find((b) => (b.getAttribute('data-value') || '').toLowerCase() === newName.toLowerCase());
            if (!btn) {
                btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dropdown-item small rounded-1 py-1 px-2 med-category-option';
                btn.setAttribute('data-value', newName);
                btn.textContent = newName;
                bindOpt(btn);
                const after = getOptionBtns().find((b) => (b.getAttribute('data-value') || '').localeCompare(newName, undefined, { sensitivity: 'base' }) > 0);
                if (after) comboMenu.insertBefore(btn, after);
                else if (comboNoMatch) comboMenu.insertBefore(btn, comboNoMatch);
                else comboMenu.appendChild(btn);
            }
            selectCategory(newName);
            newCatInput.value = '';
            showCatFeedback(data.message || `Category [${newName}] added and selected.`, false);
            setTimeout(function () { if (addCatBox) addCatBox.classList.add('d-none'); }, 900);
        } catch (err) {
            showCatFeedback('Network error while saving category.', true);
        } finally {
            saveCatBtn.disabled = false;
            saveCatBtn.textContent = 'Save';
        }
    }

    if (saveCatBtn) saveCatBtn.addEventListener('click', submitNewCategory);
    if (newCatInput) newCatInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); submitNewCategory(); } });

    // ── Standardized Live SKU Preview (MED-{MEDICINE}-{STRENGTH}{FORM}-{PACKSIZE}) ──
    const skuInput      = document.getElementById('medSkuInput');
    const genericInput  = document.getElementById('medGenericNameInput');
    const strengthInput = document.getElementById('medStrengthInput');
    const dosageSelect  = document.getElementById('medDosageFormSelect');
    const packSizeInput = document.getElementById('medPackSizeInput');
    const dosageFormMap = @json(\App\Services\Pharmacy\PharmacySkuGenerator::DOSAGE_FORM_MAP);

    function buildLiveSkuPreview() {
        if (!skuInput) return;
        const genericRaw  = (genericInput ? genericInput.value : '').trim();
        const strengthRaw = (strengthInput ? strengthInput.value : '').trim();
        const formRaw     = (dosageSelect ? dosageSelect.value : 'Tablet').trim().toLowerCase();
        const packRaw     = (packSizeInput ? packSizeInput.value : '1').trim();

        if (!genericRaw && !strengthRaw) {
            skuInput.value = '';
            return;
        }

        const noParens   = genericRaw.replace(/\([^)]*\)/g, ' ').trim() || genericRaw;
        const firstToken = (noParens.split(/\s+/)[0] || '').replace(/[^A-Za-z0-9]/g, '');
        const allAlpha   = noParens.replace(/[^A-Za-z0-9]/g, '');
        const medCode    = ((firstToken.length >= 4 ? firstToken : allAlpha).substring(0, 4) || 'GENX').toUpperCase();

        let strengthCode = 'NA';
        const simpleMg   = strengthRaw.match(/^(\d+)\s*(?:mg)?$/i);
        if (simpleMg) {
            strengthCode = simpleMg[1];
        } else if (strengthRaw !== '') {
            strengthCode = strengthRaw.toUpperCase().replace(/[^A-Z0-9]/g, '') || 'NA';
        }

        const normFormKey = formRaw.replace(/\s+/g, ' ').replace(/\s*\/\s*/g, ' / ');
        let formCode      = dosageFormMap[normFormKey] || '';
        if (!formCode) {
            for (const [k, v] of Object.entries(dosageFormMap)) {
                if (!k.includes('/') && k.length >= 4 && normFormKey.includes(k)) {
                    formCode = v;
                    break;
                }
            }
        }
        if (!formCode) {
            formCode = formRaw.toUpperCase().replace(/[^A-Z0-9]/g, '').substring(0, 4) || 'TAB';
        }

        let packCode = '1';
        const packMatch = packRaw.match(/^(?:pack\s+of|blister\s+of|box\s+of|bottle\s+of|strip\s+of|sachet\s+of)?\s*(\d+)\s*(?:s|pcs?|pieces?|tabs?|tablets?|caps?|capsules?|units?|vials?|ampoules?|nebules?|sachets?|blisters?|bottles?|drops?|inhalers?)?$/i);
        if (packMatch) {
            const num = parseInt(packMatch[1], 10);
            packCode = num > 0 ? String(num) : '1';
        } else if (packRaw !== '') {
            const stripped = packRaw.replace(/^(?:pack|blister|box|bottle|vial|ampoule|sachet|strip)\s+of\s+/i, '');
            packCode = stripped.toUpperCase().replace(/[^A-Z0-9]/g, '') || '1';
        }

        skuInput.value = `MED-${medCode}-${strengthCode}${formCode}-${packCode}`;
    }

    [genericInput, strengthInput, dosageSelect, packSizeInput].forEach(function (el) {
        if (el) {
            el.addEventListener('input', buildLiveSkuPreview);
            el.addEventListener('change', buildLiveSkuPreview);
        }
    });
    buildLiveSkuPreview();
});
</script>
@endpush
@endsection
