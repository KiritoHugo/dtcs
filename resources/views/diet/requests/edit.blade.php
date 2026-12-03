@extends('layouts.app')
@section('title', 'Edit Diet Request')
@section('page-title', 'Edit Diet Request: ' . $dietRequest->request_no)
@section('breadcrumb')
    @if(auth()->user()->hasAnyRole(['dietitian', 'admin', 'super_admin']))
        <li class="breadcrumb-item"><a href="{{ route('diet.dashboard') }}">DNMS</a></li>
    @else
        <li class="breadcrumb-item"><a href="{{ route('doctor.dashboard') }}">Dashboard</a></li>
    @endif
    <li class="breadcrumb-item"><a href="{{ route('diet.requests.index') }}">{{ auth()->user()->hasRole('doctor') ? 'Diet / Nutrition Orders' : 'Diet Orders' }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('diet.requests.show', $dietRequest) }}">{{ $dietRequest->request_no }}</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
@if($dietRequest->status === 'Returned for Clarification' && $dietRequest->dietitian_review_notes)
    <div class="alert alert-warning border-warning shadow-sm mb-4" style="max-width: 960px; border-radius: 0.75rem;">
        <div class="fw-bold small mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Dietitian Clarification Request</div>
        <div class="small">{{ $dietRequest->dietitian_review_notes }}</div>
    </div>
@endif

<form method="POST" action="{{ route('diet.requests.update', $dietRequest) }}" id="clinical-diet-order-form">
    @csrf
    @method('PUT')
    @include('diet.requests._form')
</form>
@endsection
