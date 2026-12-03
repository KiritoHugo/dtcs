{{--
    Test-specific result value input, driven by the Test Catalog result type.
    Params: $test (LabTest), $value (string|null), $inputId (string)
    The unit is shown as a read-only add-on and is NEVER submitted — it is always taken from the Test Catalog.
--}}
@php
    $fmt = $test->result_format;
    $approved = $test->getApprovedQualitativeValues();
    $catalogUnit = $test->getCatalogUnit();
@endphp

@if($fmt === \App\Models\LabTest::RESULT_FORMAT_QUANTITATIVE)
    <div class="input-group">
        <input type="text"
               id="{{ $inputId }}"
               name="result_value"
               inputmode="decimal"
               autocomplete="off"
               pattern="-?[0-9]+(\.[0-9]+)?"
               maxlength="30"
               class="form-control @error('result_value') is-invalid @enderror"
               value="{{ $value }}"
               placeholder="Numeric value (e.g. 12 or 7.9)"
               title="Enter a numeric value only"
               required>
        @if($catalogUnit)
            <span class="input-group-text">{{ $catalogUnit }}</span>
        @endif
    </div>
    <div class="form-text">Quantitative result — numbers only. Unit{{ $catalogUnit ? ' (' . $catalogUnit . ')' : '' }} is applied automatically from the Test Catalog.</div>
@elseif($fmt === \App\Models\LabTest::RESULT_FORMAT_QUALITATIVE)
    <select id="{{ $inputId }}" name="result_value" class="form-select @error('result_value') is-invalid @enderror" required>
        <option value="">— Select result —</option>
        @foreach($approved as $opt)
            <option value="{{ $opt }}" {{ strcasecmp((string) $value, $opt) === 0 ? 'selected' : '' }}>{{ $opt }}</option>
        @endforeach
    </select>
    @if(empty($approved))
        <div class="form-text text-danger">Approved qualitative values are not configured in the Test Catalog for this test.</div>
    @else
        <div class="form-text">Qualitative result — select an approved value.</div>
    @endif
@else
    <textarea id="{{ $inputId }}"
              name="result_value"
              rows="2"
              maxlength="255"
              class="form-control @error('result_value') is-invalid @enderror"
              placeholder="Descriptive finding"
              required>{{ $value }}</textarea>
    <div class="form-text">Descriptive result (maximum 255 characters). No numeric unit is applied.</div>
@endif
@error('result_value')
    <div class="invalid-feedback d-block">{{ $message }}</div>
@enderror
