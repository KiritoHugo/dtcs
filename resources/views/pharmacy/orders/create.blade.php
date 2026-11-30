@extends('layouts.app')
@section('title', 'Create Supply Request — Pharmacy PMS')
@section('page-title', 'Create Supply Request')

@section('content')
@include('pharmacy.inventory._subnav')

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('pharmacy.orders.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Request Tracking
    </a>
    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-3 py-1">
        <i class="bi bi-shield-check me-1"></i> Submitting or approving a supply request never increases stock until physical delivery receiving
    </span>
</div>

@if($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-4">
        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Please check your order request details:</div>
        <ul class="mb-0 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('pharmacy.orders.store') }}" id="createOrderForm">
    @csrf
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-success text-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-building me-2"></i>1. Order Request Metadata</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Requesting Department</label>
                        <input type="text" name="requesting_department" class="form-control form-control-sm"
                               value="{{ old('requesting_department', 'Central Hospital Pharmacy (PMS)') }}" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Supplying Department / Subsystem <span class="text-danger">*</span></label>
                        <select name="destination_subsystem" class="form-select form-select-sm" required>
                            @foreach($subsystems as $sub)
                                <option value="{{ $sub }}" {{ old('destination_subsystem') === $sub ? 'selected' : '' }}>
                                    {{ $sub }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Priority</label>
                            <select name="priority" class="form-select form-select-sm">
                                @foreach(['Low', 'Normal', 'High', 'Urgent'] as $prio)
                                    <option value="{{ $prio }}" {{ old('priority', 'Normal') === $prio ? 'selected' : '' }}>{{ $prio }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Submission Mode</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="Submitted" {{ old('status', 'Submitted') === 'Submitted' ? 'selected' : '' }}>
                                    Submit Request
                                </option>
                                <option value="Draft" {{ old('status') === 'Draft' ? 'selected' : '' }}>
                                    Save as Draft
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Reason for Supply Request <span class="text-danger">*</span></label>
                        <textarea name="reason" rows="3" class="form-control form-control-sm"
                                  placeholder="State the clinical or stock replenishment reason for this internal supply request..."
                                  required>{{ old('reason') }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Additional Remarks</label>
                        <input type="text" name="remarks" class="form-control form-control-sm" value="{{ old('remarks') }}"
                               placeholder="Optional delivery instructions or notes...">
                    </div>

                    <button type="submit" class="btn btn-success w-100 fw-bold py-2">
                        <i class="bi bi-send-check me-1"></i> Save &amp; Submit Supply Request
                    </button>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-box-seam me-2 text-primary"></i>2. Requested Products &amp; Quantities</h6>
                    <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="addOrderItemRowBtn">
                        <i class="bi bi-plus-lg me-1"></i> Add Product Line
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 small" id="orderItemsTable">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3" style="width: 42%;">Select Catalog Product / Item Name</th>
                                    <th style="width: 18%;">Qty Requested</th>
                                    <th style="width: 15%;">Unit</th>
                                    <th style="width: 20%;">Notes / Specs</th>
                                    <th class="text-end pe-3" style="width: 5%;"></th>
                                </tr>
                            </thead>
                            <tbody id="orderItemsBody">
                                <tr class="order-item-row">
                                    <td class="ps-3">
                                        <select class="form-select form-select-sm mb-1 catalog-product-picker">
                                            <option value="">-- Pick from Pharmacy Catalog (or type below) --</option>
                                            @foreach($stockCatalog as $cat)
                                                <option value="{{ $cat['code'] }}"
                                                        data-id="{{ $cat['product_id'] }}"
                                                        data-name="{{ $cat['medication_name'] }}"
                                                        data-unit="{{ $cat['unit'] }}">
                                                    [{{ $cat['code'] }}] {{ $cat['medication_name'] }} (Stock: {{ $cat['available_quantity'] }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="hidden" name="items[0][medicine_code]" class="item-code-input" value="">
                                        <input type="hidden" name="items[0][product_id]" class="item-id-input" value="">
                                        <input type="text" name="items[0][product_name]" class="form-control form-control-sm item-name-input"
                                               placeholder="Product / Supply Name *" required>
                                    </td>
                                    <td>
                                        <input type="number" name="items[0][quantity_requested]" class="form-control form-control-sm font-monospace fw-bold"
                                               min="1" max="100000" value="50" required>
                                    </td>
                                    <td>
                                        <input type="text" name="items[0][unit]" class="form-control form-control-sm item-unit-input"
                                               value="tablet" required>
                                    </td>
                                    <td>
                                        <input type="text" name="items[0][specifications]" class="form-control form-control-sm"
                                               placeholder="Optional specs">
                                    </td>
                                    <td class="text-end pe-3">
                                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 remove-item-btn" disabled>
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody  = document.getElementById('orderItemsBody');
    const addBtn = document.getElementById('addOrderItemRowBtn');
    let rowIdx   = 1;

    function bindRowEvents(row) {
        const picker    = row.querySelector('.catalog-product-picker');
        const codeInput = row.querySelector('.item-code-input');
        const idInput   = row.querySelector('.item-id-input');
        const nameInput = row.querySelector('.item-name-input');
        const unitInput = row.querySelector('.item-unit-input');
        const removeBtn = row.querySelector('.remove-item-btn');

        if (picker) {
            picker.addEventListener('change', function () {
                const opt = picker.options[picker.selectedIndex];
                if (opt && opt.value) {
                    codeInput.value = opt.value;
                    idInput.value   = opt.getAttribute('data-id') || '';
                    nameInput.value = opt.getAttribute('data-name') || '';
                    unitInput.value = opt.getAttribute('data-unit') || 'unit';
                }
            });
        }

        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                if (tbody.querySelectorAll('.order-item-row').length > 1) {
                    row.remove();
                    refreshRemoveButtons();
                }
            });
        }
    }

    function refreshRemoveButtons() {
        const rows = tbody.querySelectorAll('.order-item-row');
        rows.forEach(function (r) {
            const btn = r.querySelector('.remove-item-btn');
            if (btn) btn.disabled = rows.length <= 1;
        });
    }

    bindRowEvents(tbody.querySelector('.order-item-row'));

    if (addBtn) {
        addBtn.addEventListener('click', function () {
            const firstRow = tbody.querySelector('.order-item-row');
            const clone    = firstRow.cloneNode(true);
            const idx      = rowIdx++;

            clone.querySelector('.catalog-product-picker').selectedIndex = 0;
            const codeIn = clone.querySelector('.item-code-input');
            codeIn.name  = `items[${idx}][medicine_code]`;
            codeIn.value = '';

            const idIn = clone.querySelector('.item-id-input');
            idIn.name  = `items[${idx}][product_id]`;
            idIn.value = '';

            const nameIn = clone.querySelector('.item-name-input');
            nameIn.name  = `items[${idx}][product_name]`;
            nameIn.value = '';

            const qtyIn = clone.querySelector('input[type="number"]');
            qtyIn.name  = `items[${idx}][quantity_requested]`;
            qtyIn.value = '50';

            const unitIn = clone.querySelector('.item-unit-input');
            unitIn.name  = `items[${idx}][unit]`;
            unitIn.value = 'unit';

            const specIn = clone.querySelector('input[placeholder="Optional specs"]');
            specIn.name  = `items[${idx}][specifications]`;
            specIn.value = '';

            tbody.appendChild(clone);
            bindRowEvents(clone);
            refreshRemoveButtons();
        });
    }
});
</script>
@endpush
@endsection

