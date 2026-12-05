@extends('layouts.app')
@section('title', 'Surgery Request Details')
@section('page-title', 'Surgery Request Details')
@section('breadcrumb')
    @if(auth()->user()->hasAnyRole(['or-coordinator', 'or-staff', 'admin', 'super_admin']))
        <li class="breadcrumb-item"><a href="{{ route('surgery.dashboard') }}">Surgery (SORS)</a></li>
    @else
        <li class="breadcrumb-item"><a href="{{ route('doctor.dashboard') }}">Dashboard</a></li>
    @endif
    <li class="breadcrumb-item"><a href="{{ route('surgery.requests.index') }}">Surgery Requests</a></li>
    <li class="breadcrumb-item active">{{ $surgeryRequest->request_no }}</li>
@endsection

@section('content')
@if(auth()->user()?->hasRole('super_admin'))
<div class="alert alert-light border shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" style="border-radius: 0.75rem;">
    <div class="d-flex align-items-center gap-2 small">
        <i class="bi bi-eye text-primary"></i>
        <span><strong>Super Admin Monitoring (Read-Only):</strong> Viewing clinical surgery request details and chronological audit history. Clinical edits and cancellations are restricted to the ordering Doctor.</span>
    </div>
    <span class="badge bg-secondary-subtle text-secondary border">Monitoring &amp; Audit Only</span>
</div>
@endif
<div class="row g-4">
    <!-- Main Column: Request & Patient Information -->
    <div class="col-lg-8">
        <!-- Surgery Procedure Card -->
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 0.75rem; background: var(--card);">
            <div class="card-header border-bottom py-3 px-4 d-flex justify-content-between align-items-center" style="background: rgba(0,0,0,0.015);">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="mb-0 fw-bold text-primary" style="font-family: var(--font-display); font-size: 1.15rem;">
                        {{ $surgeryRequest->procedure_name }}
                    </h5>
                    <span class="badge bg-{{ $surgeryRequest->statusBadge }}">
                        {{ $surgeryRequest->status }}
                    </span>
                    <span class="badge bg-{{ $surgeryRequest->urgency === 'Emergency' ? 'danger' : ($surgeryRequest->urgency === 'Urgent' ? 'warning text-dark' : 'secondary') }}">
                        {{ $surgeryRequest->urgency }}
                    </span>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="text-muted small">
                        Req #: <span class="fw-bold text-dark">{{ $surgeryRequest->request_no }}</span>
                    </span>
                    @include('partials._secure_export_actions', [
                        'resourceType' => 'surgery_request',
                        'resourceId'   => $surgeryRequest->id,
                        'label'        => 'Surgery Request — ' . $surgeryRequest->request_no,
                    ])
                </div>
            </div>

            <div class="card-body p-4">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="text-muted small mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600; letter-spacing: 0.04em;">Pre-operative Diagnosis</div>
                        <div class="fw-semibold" style="color: var(--text);">{{ $surgeryRequest->diagnosis ?? 'Not specified' }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600; letter-spacing: 0.04em;">Anesthesia Type</div>
                        <div class="fw-semibold" style="color: var(--text);">{{ $surgeryRequest->anesthesia_type ?: 'Not Yet Determined' }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600; letter-spacing: 0.04em;">Est. Duration</div>
                        <div class="fw-semibold" style="color: var(--text);">
                            {{ $surgeryRequest->estimated_duration ? $surgeryRequest->estimated_duration . ' mins' : 'Not specified' }}
                        </div>
                    </div>
                </div>

                @if($surgeryRequest->clinical_indication)
                    <div class="border-top pt-3 mb-3">
                        <div class="text-muted small mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600; letter-spacing: 0.04em;">Clinical Indication / Reason for Surgery</div>
                        <div class="p-3 rounded" style="background: rgba(15, 41, 66, 0.03); font-size: 0.88rem; color: var(--text);">
                            {{ $surgeryRequest->clinical_indication }}
                        </div>
                    </div>
                @endif

                <div class="row g-3 border-top pt-3">
                    <div class="col-md-4">
                        <div class="text-muted small mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600; letter-spacing: 0.04em;">Ordering Doctor</div>
                        <div class="fw-semibold text-primary"><i class="bi bi-person-badge me-1"></i>{{ $surgeryRequest->doctor->name ?? 'N/A' }}</div>
                        <div class="text-muted small">{{ $surgeryRequest->doctor->email ?? '' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600; letter-spacing: 0.04em;">Submitted On</div>
                        <div class="fw-semibold"><i class="bi bi-clock-history me-1"></i>{{ $surgeryRequest->requested_at ? $surgeryRequest->requested_at->format('F d, Y h:i A') : 'N/A' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600; letter-spacing: 0.04em;">Requested Surgery Date <span class="fw-normal">(Preferred)</span></div>
                        @if($surgeryRequest->requested_surgery_date)
                            <div class="fw-semibold text-dark"><i class="bi bi-calendar-event me-1 text-primary"></i>{{ $surgeryRequest->requested_surgery_date->format('F d, Y') }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">Doctor preference only — not a confirmed OR slot</div>
                        @else
                            <div class="text-muted small">No preferred date specified</div>
                        @endif
                    </div>
                </div>

                @if($surgeryRequest->notes)
                    <div class="border-top pt-3 mt-3">
                        <div class="text-muted small mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600; letter-spacing: 0.04em;">Clinical Notes / Special Requirements</div>
                        <div class="p-3 rounded" style="background: rgba(0,0,0,0.02); font-size: 0.88rem; color: var(--text);">
                            {{ $surgeryRequest->notes }}
                        </div>
                    </div>
                @endif

                @if($surgeryRequest->status === 'Cancelled' && $surgeryRequest->cancellation_reason)
                    <div class="alert alert-danger border-danger mt-3 mb-0 small">
                        <div class="fw-bold mb-1">
                            <i class="bi bi-x-octagon-fill me-1"></i>Clinical Surgery Request Cancelled
                        </div>
                        <div class="mb-1"><strong>Reason:</strong> {{ $surgeryRequest->cancellation_reason }}</div>
                        <div class="text-muted">
                            Cancelled by <span class="fw-semibold">{{ $surgeryRequest->cancelledBy->name ?? ($surgeryRequest->doctor->name ?? 'Requesting Physician') }}</span>
                            @if($surgeryRequest->cancelled_at)
                                on {{ $surgeryRequest->cancelled_at->format('M d, Y h:i A') }}
                            @endif
                        </div>
                    </div>
                    @if($surgeryRequest->schedules && $surgeryRequest->schedules->where('doctor_cancellation_review_required', true)->isNotEmpty())
                        <div class="alert alert-warning border-warning mt-2 mb-0 small">
                            <div class="fw-bold mb-1">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>Active OR Schedule Pending SORS Staff Operational Release
                            </div>
                            <div class="text-dark">
                                An operating room slot was already scheduled for this request. SORS Staff have been notified to operationally cancel the OR schedule and release the room reservation.
                            </div>
                        </div>
                    @endif
                @endif

                @if(isset($scheduleConcerns) && $scheduleConcerns->isNotEmpty())
                    <div class="border-top pt-3 mt-3">
                        <div class="text-muted small mb-2" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600; letter-spacing: 0.04em;">
                            <i class="bi bi-chat-left-text text-warning me-1"></i>Doctor Schedule Concerns &amp; Clarifications ({{ $scheduleConcerns->count() }})
                        </div>
                        <div class="d-flex flex-column gap-2">
                            @foreach($scheduleConcerns as $concern)
                                <div class="p-2.5 rounded border border-warning bg-warning-subtle bg-opacity-25 small">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-semibold text-dark">{{ $concern->user->name ?? 'Requesting Doctor' }}</span>
                                        <span class="text-muted" style="font-size: 0.75rem;">
                                            {{ $concern->logged_at ? \Carbon\Carbon::parse($concern->logged_at)->format('M d, Y h:i A') : '' }}
                                        </span>
                                    </div>
                                    <div class="text-dark">{{ $concern->description }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Patient Profile Card -->
        <div class="card shadow-sm border-0" style="border-radius: 0.75rem; background: var(--card);">
            <div class="card-header border-bottom py-3 px-4 d-flex align-items-center justify-content-between" style="background: rgba(0,0,0,0.015);">
                <h6 class="mb-0 fw-bold d-flex align-items-center gap-2" style="font-family: var(--font-display);">
                    <i class="bi bi-person text-primary"></i>Patient Information
                </h6>
                @if($surgeryRequest->patient && auth()->user()->canAccessPatients())
                    <a href="{{ route('patients.show', $surgeryRequest->patient_id) }}" class="btn btn-sm btn-outline-primary" style="font-size: 0.8rem;">
                        <i class="bi bi-person-bounding-box me-1"></i>View Full Patient Chart
                    </a>
                @endif
            </div>
            <div class="card-body p-4">
                @if($surgeryRequest->patient)
                    @php $p = $surgeryRequest->patient; @endphp
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="text-muted small">Full Name</div>
                            <div class="fw-bold fs-6">{{ $p->last_name }}, {{ $p->first_name }} {{ $p->middle_name }}</div>
                            <div class="text-muted small">Patient No: {{ $p->patient_no }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small">Gender / Type</div>
                            <div class="fw-semibold">{{ $p->gender }} ({{ ucfirst($p->patient_type ?? 'Outpatient') }})</div>
                            <div class="text-muted small">DOB: {{ $p->date_of_birth ? $p->date_of_birth->format('M d, Y') : 'N/A' }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small">Blood Type</div>
                            <span class="badge bg-danger fs-6 mt-1">{{ $p->blood_type ?? 'N/A' }}</span>
                        </div>
                    </div>
                @else
                    <div class="text-muted py-2">No patient record linked to this surgery request.</div>
                @endif
            </div>
        </div>

        @include('surgery.partials._lifecycle_timeline')
    </div>

    <!-- Side Column: Schedule Info & Quick Actions -->
    <div class="col-lg-4">
        <!-- Schedule Information Card -->
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 0.75rem; background: var(--card);">
            <div class="card-header border-bottom py-3 px-4" style="background: rgba(0,0,0,0.015);">
                <h6 class="mb-0 fw-bold d-flex align-items-center gap-2" style="font-family: var(--font-display);">
                    <i class="bi bi-calendar-check text-primary"></i>Operating Room Schedule
                </h6>
            </div>
            <div class="card-body p-4">
                @if($surgeryRequest->schedule)
                    @php $sch = $surgeryRequest->schedule; @endphp
                    <div class="mb-3">
                        <div class="text-muted small mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600;">Operational &amp; Approval Status</div>
                        <div class="d-flex flex-wrap gap-1">
                            <span class="badge bg-{{ $sch->status === 'Completed' ? 'success' : ($sch->status === 'Scheduled' ? 'primary' : (in_array($sch->status, ['In Progress', 'Delayed'], true) ? 'warning text-dark' : ($sch->status === 'Cancelled' ? 'danger' : 'secondary'))) }}">
                                {{ $sch->status }}
                            </span>
                            <span class="badge bg-{{ $sch->effective_approval_status === 'Approved' ? 'success-subtle text-success border border-success-subtle' : ($sch->effective_approval_status === 'Rejected' ? 'danger-subtle text-danger border border-danger-subtle' : 'info-subtle text-info-emphasis border border-info-subtle') }}">
                                {{ $sch->effective_approval_status }}
                            </span>
                        </div>
                    </div>

                    <div class="mb-3 border-top pt-3">
                        <div class="text-muted small mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600;">Operating Room</div>
                        <div class="fw-bold text-success fs-6"><i class="bi bi-door-open me-1"></i>{{ $sch->operatingRoom->name ?? 'Unassigned' }}</div>
                        <div class="text-muted small">{{ $sch->operatingRoom->location ?? '' }}</div>
                    </div>

                    <div class="mb-3 border-top pt-3">
                        <div class="text-muted small mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600;">Scheduled Date &amp; Time</div>
                        <div class="fw-bold text-primary">{{ $sch->scheduled_at ? $sch->scheduled_at->format('F d, Y') : 'Date N/A' }}</div>
                        <div class="fw-bold fs-5">{{ $sch->scheduled_at ? $sch->scheduled_at->format('h:i A') : 'Time N/A' }}</div>
                        @if($sch->latest_expected_start)
                            <div class="mt-2 p-2 rounded border border-warning bg-warning-subtle small">
                                <div class="fw-semibold text-dark"><i class="bi bi-clock-history me-1"></i>Revised Expected Start (Delayed)</div>
                                <div>{{ $sch->latest_expected_start->format('F d, Y h:i A') }}</div>
                            </div>
                        @endif
                    </div>

                    @if($sch->delays && $sch->delays->isNotEmpty())
                        <div class="mb-3 border-top pt-3 small">
                            <div class="text-muted mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600;">Reported Delays ({{ $sch->delays->count() }})</div>
                            @foreach($sch->delays as $delay)
                                <div class="p-2 mb-1 rounded border bg-light">
                                    <div class="fw-semibold">Expected: {{ $delay->revised_expected_start?->format('M d, h:i A') }}</div>
                                    <div class="text-muted">{{ $delay->delay_reason }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="mb-3 border-top pt-3">
                        <div class="text-muted small mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600;">OR Readiness</div>
                        <span class="badge bg-{{ ($sch->readiness_status ?? 'Pending Prep') === 'Ready' ? 'success' : (($sch->readiness_status ?? 'Pending Prep') === 'Preparing' ? 'warning text-dark' : 'secondary') }}">
                            {{ $sch->readiness_status ?? 'Pending Prep' }}
                        </span>
                    </div>

                    <div class="mb-3 border-top pt-3">
                        <div class="text-muted small mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600;">Surgical Team</div>
                        <div class="fw-semibold">{{ $sch->surgicalTeam->name ?? 'Unassigned' }}</div>
                        <div class="text-muted small">Surgeon: {{ $sch->surgicalTeam->surgeon->name ?? 'N/A' }}</div>
                    </div>

                    @if($surgeryRequest->schedules && $surgeryRequest->schedules->count() > 1)
                        <div class="mb-3 border-top pt-3 small">
                            <div class="text-muted mb-2" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 600;">Schedule Revision History</div>
                            @foreach($surgeryRequest->schedules as $histSched)
                                <div class="p-2 mb-1.5 rounded border {{ $histSched->id === $sch->id ? 'border-primary bg-primary-subtle' : 'bg-light' }}">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-semibold">{{ $histSched->schedule_no }}</span>
                                        <span class="badge bg-secondary">{{ $histSched->status }}</span>
                                    </div>
                                    <div class="text-muted">{{ $histSched->scheduled_at?->format('M d, Y h:i A') }} · {{ $histSched->operatingRoom->name ?? 'OR' }}</div>
                                    @if($histSched->postponement_reason)
                                        <div class="text-muted mt-1"><strong>Postponed:</strong> {{ $histSched->postponement_reason }}</div>
                                    @endif
                                    @if($histSched->cancellation_reason)
                                        <div class="text-danger mt-1"><strong>Cancelled:</strong> {{ $histSched->cancellation_reason }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @can('view', $sch)
                        <div class="border-top pt-3">
                            <a href="{{ route('surgery.schedules.show', $sch) }}" class="btn btn-sm btn-outline-primary w-100 fw-semibold">
                                <i class="bi bi-eye me-1"></i>View Full Schedule Details
                            </a>
                        </div>
                    @endcan
                @else
                    <div class="p-3 mb-3 rounded border text-center" style="background: rgba(100,116,139,0.08); border-color: rgba(100,116,139,0.2) !important;">
                        <i class="bi bi-clock-history text-secondary fs-3 d-block mb-1"></i>
                        <div class="fw-semibold text-secondary">Not Yet Scheduled</div>
                        <div class="text-muted small">This surgery request is pending OR schedule assignment.</div>
                    </div>

                    @if($surgeryRequest->status === 'Accepted' && ! $surgeryRequest->hasActiveOrSchedule() && auth()->user()->can('create', \App\Models\SurgerySchedule::class))
                        <a href="{{ route('surgery.schedules.create') }}?request={{ $surgeryRequest->id }}" class="btn btn-primary w-100 fw-semibold d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-calendar-plus"></i> Schedule Surgery Now
                        </a>
                    @elseif($surgeryRequest->status === 'Pending' && auth()->user()->can('review', $surgeryRequest))
                        <div class="text-muted small text-center">Accept this request below to enable OR scheduling.</div>
                    @endif
                @endif
            </div>
        </div>

        @can('review', $surgeryRequest)
        <!-- SORS Staff Clinical Request Review Card -->
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 0.75rem; background: var(--card);">
            <div class="card-header border-bottom py-3 px-4" style="background: rgba(15, 41, 66, 0.03);">
                <h6 class="mb-0 fw-bold d-flex align-items-center gap-2" style="font-family: var(--font-display);">
                    <i class="bi bi-clipboard2-check text-primary"></i>SORS Request Review
                </h6>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('surgery.requests.review', $surgeryRequest) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="mb-2">
                        <label for="decision" class="form-label small fw-semibold mb-1">Review Decision</label>
                        <select name="decision" id="decision" class="form-select form-select-sm @error('decision') is-invalid @enderror" required>
                            <option value="Accepted">Accept for OR Scheduling</option>
                            <option value="Returned for Clarification">Return for Clarification</option>
                            <option value="Rejected">Reject Request</option>
                        </select>
                        @error('decision')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="review_notes" class="form-label small fw-semibold mb-1">
                            Review Remarks <span class="text-muted fw-normal">(Required for Return / Reject)</span>
                        </label>
                        <textarea name="review_notes" id="review_notes" rows="2" class="form-control form-control-sm @error('review_notes') is-invalid @enderror" placeholder="Enter SORS review feedback...">{{ old('review_notes') }}</textarea>
                        @error('review_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>Submit SORS Review
                    </button>
                </form>
            </div>
        </div>
        @endcan

        <!-- Action Panel Card -->
        <div class="card shadow-sm border-0" style="border-radius: 0.75rem; background: var(--card);">
            <div class="card-body p-4 d-flex flex-column gap-2">
                @if(in_array($surgeryRequest->status, ['Pending', 'Returned for Clarification'], true))
                    @can('update', $surgeryRequest)
                        <a href="{{ route('surgery.requests.edit', $surgeryRequest) }}" class="btn btn-outline-primary w-100 fw-semibold d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-pencil"></i> Edit Surgery Request
                        </a>
                    @endcan
                @endif

                @can('raiseScheduleConcern', $surgeryRequest)
                    <button type="button"
                            id="raise-concern-trigger"
                            class="btn btn-outline-warning text-dark w-100 fw-semibold d-flex align-items-center justify-content-center gap-2"
                            data-bs-toggle="modal"
                            data-bs-target="#raiseConcernModal">
                        <i class="bi bi-chat-left-dots"></i> Raise Schedule Concern
                    </button>
                @endcan

                @can('cancel', $surgeryRequest)
                    <button type="button"
                            id="cancel-request-trigger"
                            class="btn btn-outline-danger w-100 fw-semibold d-flex align-items-center justify-content-center gap-2"
                            data-bs-toggle="modal"
                            data-bs-target="#cancelRequestModal">
                        <i class="bi bi-x-circle"></i> Cancel Request
                    </button>
                @endcan

                @if(auth()->user()->can('viewAny', \App\Models\SurgeryRequest::class))
                    <a href="{{ route('surgery.requests.index') }}" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-arrow-left me-1"></i> Back to Requests List
                    </a>
                @elseif($surgeryRequest->patient_id && auth()->user()->canAccessPatients())
                    <a href="{{ route('patients.show', $surgeryRequest->patient_id) }}" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-arrow-left me-1"></i> Back to Patient Chart
                    </a>
                @else
                    <a href="{{ route('doctor.dashboard') }}" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

@can('raiseScheduleConcern', $surgeryRequest)
{{-- Owning Doctor Schedule Concern / Clarification Modal --}}
<div class="modal fade" id="raiseConcernModal" tabindex="-1" aria-labelledby="raiseConcernModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 0.75rem;">
            <form action="{{ route('surgery.requests.schedule-concern', $surgeryRequest) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="raiseConcernModalLabel">
                        <i class="bi bi-chat-left-dots text-warning me-1"></i>Raise Schedule Concern ({{ $surgeryRequest->request_no }})
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border small mb-3">
                        Use this form to notify SORS Staff and Hospital Administration if the assigned or proposed replacement OR schedule date is clinically unsuitable or requires clarification.
                    </div>
                    <div class="mb-2">
                        <label for="concern_notes" class="form-label small fw-semibold">
                            Clinical Concern / Clarification Request <span class="text-danger">*</span>
                        </label>
                        <textarea name="concern_notes"
                                  id="concern_notes"
                                  rows="3"
                                  minlength="5"
                                  maxlength="2000"
                                  class="form-control form-control-sm @error('concern_notes') is-invalid @enderror"
                                  placeholder="Explain why the proposed OR date/time is clinically unsuitable or what clarification is needed..."
                                  required>{{ old('concern_notes') }}</textarea>
                        @error('concern_notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-warning text-dark fw-semibold">
                        <i class="bi bi-send me-1"></i>Submit Clinical Concern
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    @if($errors->has('concern_notes'))
        const concernModalEl = document.getElementById('raiseConcernModal');
        if (concernModalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(concernModalEl).show();
        }
    @endif
});
</script>
@endpush
@endcan

@can('cancel', $surgeryRequest)
{{-- Owning Doctor Request Cancellation Modal --}}
<div class="modal fade" id="cancelRequestModal" tabindex="-1" aria-labelledby="cancelRequestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 0.75rem;">
            <form action="{{ route('surgery.requests.cancel', $surgeryRequest) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-danger" id="cancelRequestModalLabel">
                        <i class="bi bi-x-octagon me-1"></i>Cancel Surgery Request ({{ $surgeryRequest->request_no }})
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @if(auth()->user()->hasRole('doctor') && $surgeryRequest->hasActiveOrSchedule())
                        <div class="alert alert-warning small">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            <strong>Active OR Schedule Detected:</strong> Submitting this cancellation will mark your clinical surgery request as <strong>Cancelled</strong>, record your reason, and notify SORS Staff to review and release the operating room reservation. The OR slot will not be silently deleted.
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="cancel_reason_preset" class="form-label small fw-semibold">Common Cancellation Reason</label>
                        <select id="cancel_reason_preset" class="form-select form-select-sm">
                            <option value="">-- Select a suggested reason or type below --</option>
                            @foreach(\App\Models\SurgeryRequest::CANCELLATION_REASON_PRESETS as $preset)
                                <option value="{{ $preset }}">{{ $preset }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="cancellation_reason" class="form-label small fw-semibold">
                            Cancellation Reason <span class="text-danger">*</span>
                        </label>
                        <textarea name="cancellation_reason"
                                  id="cancellation_reason"
                                  rows="3"
                                  minlength="5"
                                  maxlength="2000"
                                  class="form-control form-control-sm @error('cancellation_reason') is-invalid @enderror"
                                  placeholder="Explain why this surgery request is being cancelled (minimum 5 characters)..."
                                  required>{{ old('cancellation_reason') }}</textarea>
                        @error('cancellation_reason')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check small">
                        <input class="form-check-input" type="checkbox" id="confirmCancelRequestCheck" required>
                        <label class="form-check-label" for="confirmCancelRequestCheck">
                            I confirm that I want to cancel surgery request <strong>{{ $surgeryRequest->request_no }}</strong>.
                        </label>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-semibold">
                        <i class="bi bi-x-circle me-1"></i>Confirm Cancellation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const presetSel = document.getElementById('cancel_reason_preset');
    const reasonBox = document.getElementById('cancellation_reason');
    if (presetSel && reasonBox) {
        presetSel.addEventListener('change', function () {
            if (this.value && this.value !== 'Other') {
                reasonBox.value = this.value + '.';
            } else if (this.value === 'Other') {
                reasonBox.value = '';
                reasonBox.focus();
            }
        });
    }
    @if($errors->has('cancellation_reason'))
        const modalEl = document.getElementById('cancelRequestModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    @endif
});
</script>
@endpush
@endcan
@endsection
