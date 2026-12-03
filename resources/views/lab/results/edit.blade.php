@extends('layouts.app')
@section('title', 'Edit Result')
@section('page-title', 'Edit Lab Result')
@section('content')
@php $editTest = $labResult->requestItem->labTest; @endphp
<form method="POST" action="{{ route('lab.results.update', $labResult) }}">
@csrf @method('PUT')
<div class="card" style="max-width:560px;">
    <div class="card-header">Edit Result — {{ $editTest->name }}</div>
    <div class="card-body">
        @if($labResult->status === 'Validated')
            <div class="alert alert-warning py-2 small">
                <i class="bi bi-exclamation-triangle me-1"></i>This result is already validated. Saving a change returns it to <strong>Encoded</strong> and clears the validation; it must be validated again before release.
            </div>
        @endif
        <div class="mb-3">
            <label for="editResultValue" class="form-label fw-semibold">
                Result Value <span class="text-danger">*</span>
                <span class="badge bg-light text-secondary border ms-1">{{ ucfirst($editTest->result_format) }}</span>
            </label>
            @include('lab.results._value-input', ['test' => $editTest, 'value' => old('result_value', $labResult->result_value), 'inputId' => 'editResultValue'])
            @if($editTest->normal_range)
                <div class="form-text">Normal range: {{ $labResult->presentation()['reference_range'] }}</div>
            @endif
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold">Remarks</label>
            <textarea name="remarks" class="form-control" rows="3">{{ old('remarks', $labResult->remarks) }}</textarea>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button type="submit" class="btn btn-primary">Update</button>
        <a href="{{ route('lab.results.show', $labResult) }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</div>
</form>
@endsection
