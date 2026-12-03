@extends('layouts.app')
@section('title', 'Submit Surgery Request')
@section('page-title', 'Submit Surgery Request')
@section('breadcrumb')
    @if(auth()->user()->hasAnyRole(['or-coordinator', 'or-staff', 'admin', 'super_admin']))
        <li class="breadcrumb-item"><a href="{{ route('surgery.dashboard') }}">Surgery (SORS)</a></li>
    @else
        <li class="breadcrumb-item"><a href="{{ route('doctor.dashboard') }}">Dashboard</a></li>
    @endif
    <li class="breadcrumb-item"><a href="{{ route('surgery.requests.index') }}">Surgery Requests</a></li>
    <li class="breadcrumb-item active">Submit Surgery Request</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        <div class="card shadow-sm border-0" style="border-radius: 0.75rem; background: var(--card);">
            <div class="card-header border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: rgba(15, 41, 66, 0.03);">
                <div>
                    <h5 class="mb-0 fw-bold d-flex align-items-center gap-2" style="font-family: var(--font-display); font-size: 1.05rem; color: var(--text);">
                        <i class="bi bi-file-earmark-medical text-primary"></i>Submit Surgery Request
                    </h5>
                    <div class="text-muted small mt-1">
                        Submit a clinical surgery request to SORS. Required fields are marked with <span class="text-danger">*</span>.
                    </div>
                </div>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                    Clinical Order (SORS)
                </span>
            </div>

            <div class="card-body p-4">
                <form action="{{ route('surgery.requests.store') }}" method="POST" id="surgery-request-create-form">
                    @csrf

                    @include('surgery.requests._form')

                    <!-- Actions -->
                    <div class="d-flex flex-wrap justify-content-end gap-2 border-top pt-3">
                        <a href="{{ auth()->user()->can('viewAny', \App\Models\SurgeryRequest::class) ? route('surgery.requests.index') : route('doctor.dashboard') }}"
                           class="btn btn-outline-secondary px-4"
                           style="border-radius: 0.5rem;">Cancel</a>
                        <button type="submit"
                                class="btn btn-primary px-4 fw-semibold d-flex align-items-center gap-1.5"
                                style="border-radius: 0.5rem;">
                            <i class="bi bi-send"></i> Submit Surgery Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
