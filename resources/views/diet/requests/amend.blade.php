@extends('layouts.app')
@section('title', 'Submit Updated Clinical Diet Order')
@section('page-title', 'Update Clinical Diet Order: ' . $dietRequest->request_no)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('doctor.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('diet.requests.index') }}">Diet / Nutrition Orders</a></li>
    <li class="breadcrumb-item"><a href="{{ route('diet.requests.show', $dietRequest) }}">{{ $dietRequest->request_no }}</a></li>
    <li class="breadcrumb-item active">Clinical Update</li>
@endsection

@section('content')
<div class="alert alert-info border-info shadow-sm mb-3" style="max-width: 960px; border-radius: 0.75rem;">
    <div class="fw-bold small mb-1"><i class="bi bi-arrow-repeat me-1"></i>Clinical Order Amendment — Original History Preserved</div>
    <div class="small">
        Submitting this updated clinical diet order creates a new linked order superseding <strong>{{ $dietRequest->request_no }}</strong> ({{ $dietRequest->diet_type }}).
        The original clinical order, prior diet plan, and historical meal delivery records will remain permanently preserved in history.
    </div>
</div>

<form method="POST" action="{{ route('diet.requests.amend.store', $dietRequest) }}" id="clinical-diet-order-form">
    @csrf
    <div class="card border-0 shadow-sm mb-3" style="max-width: 960px; border-radius: 0.75rem;">
        <div class="card-body p-4">
            <label for="amendment_reason" class="form-label fw-bold small">
                Reason for Clinical Diet Order Change <span class="text-danger">*</span>
            </label>
            <textarea name="amendment_reason"
                      id="amendment_reason"
                      rows="2"
                      class="form-control @error('amendment_reason') is-invalid @enderror"
                      required
                      minlength="5"
                      placeholder="Explain clinical change requiring an updated diet order (e.g. post-op progression from Clear Liquid to Soft Renal diet)...">{{ old('amendment_reason') }}</textarea>
            @error('amendment_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>

    @include('diet.requests._form')
</form>
@endsection
