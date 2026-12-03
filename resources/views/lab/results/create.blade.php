@extends('layouts.app')
@section('title', 'Encode Lab Result')
@section('page-title', 'Encode Lab Result')
@section('content')
@php
    $itemMeta = $pendingItems->mapWithKeys(fn ($item) => [
        $item->id => [
            'name'    => $item->labTest->name,
            'format'  => $item->labTest->result_format,
            'unit'    => $item->labTest->isQuantitativeResult() ? $item->labTest->getCatalogUnit() : null,
            'options' => $item->labTest->getApprovedQualitativeValues(),
            'range'   => $item->labTest->normal_range,
        ],
    ]);
    $selectedItemId = request('item_id', old('lab_request_item_id'));
@endphp
<form method="POST" action="{{ route('lab.results.store') }}">
@csrf
<div class="card" style="max-width:560px;">
    <div class="card-header"><i class="bi bi-journal-medical me-2"></i>Result Entry</div>
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label fw-semibold">Select Pending Test <span class="text-danger">*</span></label>
            <select name="lab_request_item_id" id="resultItemSelect" class="form-select @error('lab_request_item_id') is-invalid @enderror" required>
                <option value="">— Select Test —</option>
                @foreach($pendingItems as $item)
                    <option value="{{ $item->id }}" {{ (string) $selectedItemId === (string) $item->id ? 'selected' : '' }}>
                        {{ $item->labRequest->request_no }} — {{ $item->labTest->name }} ({{ $item->labRequest->patient->last_name ?? '' }})
                    </option>
                @endforeach
            </select>
            @error('lab_request_item_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">
                Result Value <span class="text-danger">*</span>
                <span class="badge bg-light text-secondary border ms-1 d-none" id="resultFormatBadge"></span>
            </label>
            <div id="resultValueWrap" data-old="{{ old('result_value') }}">
                <input type="text" name="result_value" class="form-control @error('result_value') is-invalid @enderror" value="{{ old('result_value') }}" placeholder="Select a test first" disabled>
            </div>
            <div class="form-text" id="resultValueHelp">Select a pending test — the result format (numeric, approved qualitative value, or descriptive text) follows the Test Catalog.</div>
            <div class="small text-muted mt-1 d-none" id="resultRangeHint"></div>
            @error('result_value')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            @error('unit')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold">Remarks / Interpretation</label>
            <textarea name="remarks" class="form-control" rows="3" placeholder="Abnormal flag, interpretation…">{{ old('remarks') }}</textarea>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Result</button>
        <a href="{{ route('lab.results.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</div>
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const meta = @json($itemMeta);
    const select = document.getElementById('resultItemSelect');
    const wrap = document.getElementById('resultValueWrap');
    const help = document.getElementById('resultValueHelp');
    const badge = document.getElementById('resultFormatBadge');
    const rangeHint = document.getElementById('resultRangeHint');
    const oldValue = wrap.dataset.old || '';

    function render() {
        const m = meta[select.value];
        wrap.innerHTML = '';
        rangeHint.classList.add('d-none');
        badge.classList.add('d-none');

        if (!m) {
            const input = document.createElement('input');
            input.type = 'text'; input.name = 'result_value'; input.className = 'form-control';
            input.placeholder = 'Select a test first'; input.disabled = true;
            wrap.appendChild(input);
            help.textContent = 'Select a pending test — the result format (numeric, approved qualitative value, or descriptive text) follows the Test Catalog.';
            return;
        }

        badge.textContent = m.format.charAt(0).toUpperCase() + m.format.slice(1);
        badge.classList.remove('d-none');

        if (m.format === 'quantitative') {
            const group = document.createElement('div');
            group.className = 'input-group';
            const input = document.createElement('input');
            input.type = 'text'; input.name = 'result_value'; input.className = 'form-control';
            input.setAttribute('inputmode', 'decimal'); input.setAttribute('pattern', '-?[0-9]+(\\.[0-9]+)?');
            input.maxLength = 30; input.required = true; input.autocomplete = 'off';
            input.placeholder = 'Numeric value (e.g. 12 or 7.9)'; input.value = oldValue;
            group.appendChild(input);
            if (m.unit) {
                const addon = document.createElement('span');
                addon.className = 'input-group-text'; addon.textContent = m.unit;
                group.appendChild(addon);
            }
            wrap.appendChild(group);
            help.textContent = 'Quantitative result — numbers only. The unit' + (m.unit ? ' (' + m.unit + ')' : '') + ' is applied automatically from the Test Catalog.';
        } else if (m.format === 'qualitative') {
            const sel = document.createElement('select');
            sel.name = 'result_value'; sel.className = 'form-select'; sel.required = true;
            const blank = document.createElement('option'); blank.value = ''; blank.textContent = '— Select result —';
            sel.appendChild(blank);
            (m.options || []).forEach(function (opt) {
                const o = document.createElement('option'); o.value = opt; o.textContent = opt;
                if (oldValue.toLowerCase() === opt.toLowerCase()) o.selected = true;
                sel.appendChild(o);
            });
            wrap.appendChild(sel);
            help.textContent = (m.options && m.options.length)
                ? 'Qualitative result — select an approved value.'
                : 'Approved qualitative values are not configured in the Test Catalog for this test.';
        } else {
            const ta = document.createElement('textarea');
            ta.name = 'result_value'; ta.className = 'form-control'; ta.rows = 2; ta.maxLength = 255; ta.required = true;
            ta.placeholder = 'Descriptive finding'; ta.value = oldValue;
            wrap.appendChild(ta);
            help.textContent = 'Descriptive result (maximum 255 characters). No numeric unit is applied.';
        }

        if (m.range) {
            rangeHint.textContent = 'Normal range: ' + m.range + (m.format === 'quantitative' && m.unit && m.range.toLowerCase().indexOf(m.unit.toLowerCase()) === -1 ? ' ' + m.unit : '');
            rangeHint.classList.remove('d-none');
        }
    }

    select.addEventListener('change', render);
    render();
});
</script>
@endpush
@endsection
