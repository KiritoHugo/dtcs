@extends('layouts.app')
@section('title', 'New Diet Request')
@section('page-title', 'New Diet & Nutrition Request')
@section('breadcrumb')
    @if(auth()->user()->hasAnyRole(['dietitian', 'admin', 'super_admin']))
        <li class="breadcrumb-item"><a href="{{ route('diet.dashboard') }}">DNMS</a></li>
    @else
        <li class="breadcrumb-item"><a href="{{ route('doctor.dashboard') }}">Dashboard</a></li>
    @endif
    <li class="breadcrumb-item"><a href="{{ route('diet.requests.index') }}">{{ auth()->user()->hasRole('doctor') ? 'Diet / Nutrition Orders' : 'Diet Orders' }}</a></li>
    <li class="breadcrumb-item active">New Diet Order</li>
@endsection

@section('content')
<div class="alert alert-light border shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" style="max-width: 960px; border-radius: 0.75rem;">
    <div class="d-flex align-items-center gap-2 small">
        <i class="bi bi-clipboard2-pulse text-primary fs-5"></i>
        <span><strong>Clinical Diet Order:</strong> Prescribe the patient's therapeutic diet requirements and safety precautions. The Dietitian will perform nutritional assessment and detailed meal planning based on this order.</span>
    </div>
</div>

<form method="POST" action="{{ route('diet.requests.store') }}" id="clinical-diet-order-form">
    @csrf
    @include('diet.requests._form')
</form>
@endsection
