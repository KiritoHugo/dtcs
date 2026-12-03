@extends('layouts.app')
@section('title', 'Edit Surgery Request')
@section('page-title', 'Edit Surgery Request')
@section('breadcrumb')
    @if(auth()->user()->hasAnyRole(['or-coordinator', 'or-staff', 'admin', 'super_admin']))
        <li class="breadcrumb-item"><a href="{{ route('surgery.dashboard') }}">Surgery (SORS)</a></li>
    @else
        <li class="breadcrumb-item"><a href="{{ route('doctor.dashboard') }}">Dashboard</a></li>
    @endif
    <li class="breadcrumb-item"><a href="{{ route('surgery.requests.index') }}">Surgery Requests</a></li>
    <li class="breadcrumb-item"><a href="{{ route('surgery.requests.show', $surgeryRequest) }}">{{ $surgeryRequest->request_no }}</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        <div class="card shadow-sm border-0" style="border-radius: 0.75rem; background: var(--card);">
            <div class="card-header border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: rgba(15, 41, 66, 0.03);">
                <div>
                    <h5 class="mb-0 fw-bold d-flex align-items-center gap-2" style="font-family: var(--font-display); font-size: 1.05rem; color: var(--text);">
                        <i class="bi bi-pencil-square text-primary"></i>Edit Pending Surgery Request
                    </h5>
                    <div class="text-muted small mt-1">
                        Update clinical details prior to SORS scheduling. Required fields are marked with <span class="text-danger">*</span>.
                    </div>
                </div>
                <span class="badge bg-secondary">{{ $surgeryRequest->request_no }}</span>
            </div>

            <div class="card-body p-4">
                <form action="{{ route('surgery.requests.update', $surgeryRequest) }}" method="POST" id="surgery-request-edit-form">
                    @csrf
                    @method('PUT')

                    @include('surgery.requests._form')

                    <!-- Actions -->
                    <div class="d-flex flex-wrap justify-content-end gap-2 border-top pt-3">
                        <a href="{{ route('surgery.requests.show', $surgeryRequest) }}"
                           class="btn btn-outline-secondary px-4"
                           style="border-radius: 0.5rem;">Cancel</a>
                        <button type="submit"
                                class="btn btn-primary px-4 fw-semibold d-flex align-items-center gap-1.5"
                                style="border-radius: 0.5rem;">
                            <i class="bi bi-check2-circle"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
