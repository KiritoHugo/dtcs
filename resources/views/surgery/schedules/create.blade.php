@extends('layouts.app')
@section('title', 'Schedule Surgery')
@section('page-title', 'Schedule Surgery')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('surgery.dashboard') }}">Surgery (SORS)</a></li>
    <li class="breadcrumb-item"><a href="{{ route('surgery.schedules.index') }}">Schedules</a></li>
    <li class="breadcrumb-item active">Schedule Surgery</li>
@endsection

@section('content')
@php
    $selectedId = old('surgery_request_id', $selectedRequestId ?? '');
    $requestPayloads = $acceptedRequests->mapWithKeys(function ($req) {
        return [
            (string) $req->id => [
                'request_no'             => $req->request_no,
                'procedure_name'         => $req->procedure_name,
                'patient_name'           => trim(($req->patient->last_name ?? '') . ', ' . ($req->patient->first_name ?? '')),
                'patient_no'             => $req->patient->patient_no ?? 'N/A',
                'diagnosis'              => $req->diagnosis ?: 'Not specified',
                'clinical_indication'    => $req->clinical_indication ?: 'Not specified',
                'urgency'                => $req->urgency ?? 'Elective',
                'anesthesia_type'        => $req->anesthesia_type ?: 'Not Yet Determined',
                'estimated_duration'     => $req->estimated_duration ? ($req->estimated_duration . ' minutes') : 'Not specified',
                'estimated_duration_raw' => $req->estimated_duration ?: 60,
                'doctor_name'            => $req->doctor->name ?? 'N/A',
                'requested_surgery_date' => $req->requested_surgery_date ? $req->requested_surgery_date->format('F d, Y') : 'No preferred date specified',
            ],
        ];
    });
@endphp

<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        <div class="card shadow-sm border-0" style="border-radius: 0.75rem; background: var(--card);">
            <div class="card-header border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: rgba(15, 41, 66, 0.03);">
                <div>
                    <h5 class="mb-0 fw-bold d-flex align-items-center gap-2" style="font-family: var(--font-display); font-size: 1.05rem; color: var(--text);">
                        <i class="bi bi-calendar-plus text-primary"></i>Schedule Operating Room Procedure
                    </h5>
                    <div class="text-muted small mt-1">
                        Assign an Operating Room and surgical team to an accepted Doctor surgery request. Proposed schedules require Hospital Admin approval.
                    </div>
                </div>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                    OR Scheduling (SORS)
                </span>
            </div>

            <div class="card-body p-4">
                <form action="{{ route('surgery.schedules.store') }}" method="POST">
                    @csrf

                    {{-- ── Section 1: Accepted Clinical Surgery Request Selection ── --}}
                    <div class="mb-4 pb-3 border-bottom">
                        <div class="text-uppercase fw-bold small mb-3 d-flex align-items-center gap-2" style="color: #0F2942; letter-spacing: 0.05em;">
                            <i class="bi bi-file-earmark-medical text-primary"></i>
                            <span>Clinical Surgery Request (Read-Only Reference)</span>
                        </div>

                        <div class="mb-3">
                            <label for="surgery_request_id" class="form-label fw-semibold">
                                Accepted Surgery Request <span class="text-danger">*</span>
                            </label>
                            <select name="surgery_request_id"
                                    id="surgery_request_id"
                                    class="form-select @error('surgery_request_id') is-invalid @enderror"
                                    required>
                                <option value="">-- Select Accepted Surgery Request --</option>
                                @foreach($acceptedRequests as $req)
                                    <option value="{{ $req->id }}" {{ (string) $selectedId === (string) $req->id ? 'selected' : '' }}>
                                        [{{ $req->request_no }}] {{ $req->procedure_name }} — Patient: {{ $req->patient->last_name ?? '' }}, {{ $req->patient->first_name ?? '' }} — Urgency: {{ $req->urgency }} — Dr. {{ $req->doctor->name ?? 'N/A' }}@if($req->requested_surgery_date) (Preferred: {{ $req->requested_surgery_date->format('M d, Y') }})@endif
                                    </option>
                                @endforeach
                            </select>
                            @error('surgery_request_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                Select an accepted Doctor surgery request to create its Operating Room schedule. Clinical request information cannot be modified here.
                            </div>
                        </div>

                        @if($acceptedRequests->isEmpty())
                            <div class="alert alert-light border small mb-0">
                                <i class="bi bi-info-circle me-1 text-primary"></i>
                                No eligible <strong>Accepted</strong> surgery requests are currently awaiting OR scheduling. Review and accept pending requests under <a href="{{ route('surgery.requests.index') }}" class="fw-semibold">Surgery Requests</a> first.
                            </div>
                        @endif

                        {{-- Auto-populated Read-Only Clinical Request Details Card --}}
                        <div id="clinical-request-preview" class="p-3 rounded border mt-3 d-none" style="background: rgba(15, 41, 66, 0.025); border-color: rgba(15, 41, 66, 0.14) !important;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-dark font-monospace" id="preview-req-no"></span>
                                    <span class="fw-bold text-primary" id="preview-procedure"></span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge" id="preview-urgency"></span>
                                    <span class="badge bg-light text-muted border small">Read-Only Clinical Data</span>
                                </div>
                            </div>

                            <div class="row g-3 small">
                                <div class="col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.68rem;">Patient</div>
                                    <div class="fw-semibold text-dark" id="preview-patient"></div>
                                    <div class="text-muted" style="font-size: 0.74rem;" id="preview-patient-no"></div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.68rem;">Requesting Doctor</div>
                                    <div class="fw-semibold text-dark" id="preview-doctor"></div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.68rem;">Preferred Surgery Date</div>
                                    <div class="fw-semibold text-dark" id="preview-pref-date"></div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.68rem;">Pre-operative Diagnosis</div>
                                    <div class="text-dark" id="preview-diagnosis"></div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.68rem;">Anesthesia Type</div>
                                    <div class="text-dark" id="preview-anesthesia"></div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.68rem;">Doctor Est. Duration</div>
                                    <div class="text-dark" id="preview-est-duration"></div>
                                </div>
                                <div class="col-12">
                                    <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.68rem;">Clinical Indication / Reason for Surgery</div>
                                    <div class="text-dark" id="preview-indication"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ── Section 2: Operational OR Scheduling Information ── --}}
                    <div class="mb-4">
                        <div class="text-uppercase fw-bold small mb-3 d-flex align-items-center gap-2" style="color: #0F2942; letter-spacing: 0.05em;">
                            <i class="bi bi-door-open text-primary"></i>
                            <span>Operating Room Scheduling Details</span>
                        </div>

                        <div class="row g-3 mb-3">
                            <!-- Operating Room -->
                            <div class="col-md-6">
                                <label for="operating_room_id" class="form-label fw-semibold">Operating Room (OR) <span class="text-danger">*</span></label>
                                <select name="operating_room_id" id="operating_room_id" class="form-select @error('operating_room_id') is-invalid @enderror" required>
                                    <option value="">-- Select Operating Room --</option>
                                    @foreach($operatingRooms as $room)
                                        <option value="{{ $room->id }}" {{ old('operating_room_id') == $room->id ? 'selected' : '' }}>
                                            {{ $room->name }} ({{ $room->location ?? 'General' }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('operating_room_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Assigned Surgical Team -->
                            <div class="col-md-6">
                                <label for="surgical_team_id" class="form-label fw-semibold">Assigned Surgical Team <span class="text-danger">*</span></label>
                                <select name="surgical_team_id" id="surgical_team_id" class="form-select @error('surgical_team_id') is-invalid @enderror" required>
                                    <option value="">-- Select Surgical Team --</option>
                                    @foreach($surgicalTeams as $team)
                                        <option value="{{ $team->id }}" {{ old('surgical_team_id') == $team->id ? 'selected' : '' }}>
                                            {{ $team->name }} (Lead Surgeon: {{ $team->surgeon->name ?? 'Unassigned' }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('surgical_team_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <!-- Proposed Surgery Date & Time -->
                            <div class="col-md-6">
                                <label for="scheduled_at" class="form-label fw-semibold">Proposed Surgery Date &amp; Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="scheduled_at" id="scheduled_at" class="form-control @error('scheduled_at') is-invalid @enderror" value="{{ old('scheduled_at', now()->addDay()->format('Y-m-d\TH:00')) }}" required>
                                @error('scheduled_at')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Estimated OR Duration (Minutes) -->
                            <div class="col-md-6">
                                <label for="duration_minutes" class="form-label fw-semibold">Estimated OR Duration (Minutes) <span class="text-danger">*</span></label>
                                <input type="number" name="duration_minutes" id="duration_minutes" class="form-control @error('duration_minutes') is-invalid @enderror" value="{{ old('duration_minutes', 60) }}" min="15" max="600" step="5" required>
                                @error('duration_minutes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Required Equipment & Scheduling Notes -->
                        <div>
                            <label for="notes" class="form-label fw-semibold">Required Equipment &amp; Scheduling Notes</label>
                            <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror" placeholder="Specify required OR equipment, tray setup, turnover preparation, or operational scheduling notes...">{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="{{ route('surgery.schedules.index') }}" class="btn btn-outline-secondary px-4" style="border-radius: 0.5rem;">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold d-flex align-items-center gap-1.5" style="border-radius: 0.5rem;">
                            <i class="bi bi-calendar-check"></i> Propose OR Schedule
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="accepted-requests-data">@json($requestPayloads)</script>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectEl   = document.getElementById('surgery_request_id');
    const previewBox = document.getElementById('clinical-request-preview');
    const durationEl = document.getElementById('duration_minutes');
    const dataScript = document.getElementById('accepted-requests-data');

    if (!selectEl || !previewBox || !dataScript) return;

    let requestsMap = {};
    try {
        requestsMap = JSON.parse(dataScript.textContent || '{}');
    } catch (e) {
        requestsMap = {};
    }

    const renderPreview = (updateDuration = false) => {
        const req = requestsMap[String(selectEl.value)];
        if (!req) {
            previewBox.classList.add('d-none');
            return;
        }

        document.getElementById('preview-req-no').textContent        = req.request_no;
        document.getElementById('preview-procedure').textContent     = req.procedure_name;
        document.getElementById('preview-patient').textContent       = req.patient_name;
        document.getElementById('preview-patient-no').textContent    = 'Patient ID: ' + req.patient_no;
        document.getElementById('preview-doctor').textContent        = req.doctor_name;
        document.getElementById('preview-pref-date').textContent     = req.requested_surgery_date;
        document.getElementById('preview-diagnosis').textContent     = req.diagnosis;
        document.getElementById('preview-anesthesia').textContent    = req.anesthesia_type;
        document.getElementById('preview-est-duration').textContent  = req.estimated_duration;
        document.getElementById('preview-indication').textContent    = req.clinical_indication;

        const urgEl = document.getElementById('preview-urgency');
        urgEl.textContent = req.urgency;
        urgEl.className = 'badge ' + (
            req.urgency === 'Emergency' ? 'bg-danger' : (req.urgency === 'Urgent' ? 'bg-warning text-dark' : 'bg-secondary')
        );

        if (updateDuration && durationEl && req.estimated_duration_raw) {
            durationEl.value = Math.max(15, Math.min(600, parseInt(req.estimated_duration_raw, 10) || 60));
        }

        previewBox.classList.remove('d-none');
    };

    selectEl.addEventListener('change', () => renderPreview(true));
    renderPreview(false);
});
</script>
@endpush
