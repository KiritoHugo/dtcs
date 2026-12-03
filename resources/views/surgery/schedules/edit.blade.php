@extends('layouts.app')
@section('title', 'Edit Surgery Schedule')
@section('page-title', 'Edit Surgery Schedule')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('surgery.dashboard') }}">Surgery (SORS)</a></li>
    <li class="breadcrumb-item"><a href="{{ route('surgery.schedules.index') }}">Schedules</a></li>
    <li class="breadcrumb-item"><a href="{{ route('surgery.schedules.show', $surgerySchedule) }}">{{ $surgerySchedule->schedule_no }}</a></li>
    <li class="breadcrumb-item active">Edit Schedule</li>
@endsection

@section('content')
@php
    $req = $surgerySchedule->surgeryRequest;
@endphp
<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        <div class="card shadow-sm border-0" style="border-radius: 0.75rem; background: var(--card);">
            <div class="card-header border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: rgba(15, 41, 66, 0.03);">
                <div>
                    <h5 class="mb-0 fw-bold d-flex align-items-center gap-2" style="font-family: var(--font-display); font-size: 1.05rem; color: var(--text);">
                        <i class="bi bi-pencil-square text-primary"></i>Edit OR Schedule {{ $surgerySchedule->schedule_no }}
                    </h5>
                    <div class="text-muted small mt-1">
                        Update operational OR scheduling details. The linked clinical surgery request cannot be changed.
                    </div>
                </div>
                <span class="badge bg-secondary">{{ $surgerySchedule->status }}</span>
            </div>

            <div class="card-body p-4">
                <form action="{{ route('surgery.schedules.update', $surgerySchedule) }}" method="POST">
                    @csrf
                    @method('PUT')

                    {{-- Locked Read-Only Clinical Surgery Request Panel (NO editable dropdown, NO surgery_request_id input) --}}
                    <div class="p-3 rounded border mb-4" style="background: rgba(15, 41, 66, 0.03); border-color: rgba(15, 41, 66, 0.16) !important;">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-lock-fill text-secondary"></i>
                                <span class="text-uppercase fw-bold small" style="color: #0F2942; letter-spacing: 0.04em;">Linked Clinical Surgery Request</span>
                            </div>
                            <span class="badge bg-{{ ($req?->urgency === 'Emergency') ? 'danger' : (($req?->urgency === 'Urgent') ? 'warning text-dark' : 'secondary') }}">
                                {{ $req?->urgency ?? 'Elective' }}
                            </span>
                        </div>

                        <div class="row g-2 small">
                            <div class="col-12">
                                <span class="text-muted">Surgery Request:</span>
                                <span class="fw-bold text-primary ms-1">
                                    [{{ $req->request_no ?? 'N/A' }}] {{ $req->procedure_name ?? 'N/A' }}
                                </span>
                            </div>
                            <div class="col-md-6">
                                <span class="text-muted">Patient:</span>
                                <span class="fw-semibold text-dark ms-1">
                                    {{ $req->patient->last_name ?? '' }}, {{ $req->patient->first_name ?? '' }}
                                    @if($req?->patient?->patient_no)
                                        <span class="text-muted">({{ $req->patient->patient_no }})</span>
                                    @endif
                                </span>
                            </div>
                            <div class="col-md-6">
                                <span class="text-muted">Doctor:</span>
                                <span class="fw-semibold text-dark ms-1">{{ $req->doctor->name ?? 'N/A' }}</span>
                            </div>
                            @if($req?->diagnosis)
                                <div class="col-md-6">
                                    <span class="text-muted">Pre-operative Diagnosis:</span>
                                    <span class="text-dark ms-1">{{ $req->diagnosis }}</span>
                                </div>
                            @endif
                            @if($req?->anesthesia_type)
                                <div class="col-md-6">
                                    <span class="text-muted">Anesthesia Type:</span>
                                    <span class="text-dark ms-1">{{ $req->anesthesia_type }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="form-text mt-2 mb-0">
                            <i class="bi bi-shield-lock me-1"></i>This clinical surgery request is permanently linked to this OR schedule. The request association cannot be changed.
                        </div>
                        @error('surgery_request_id')
                            <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Editable Operational OR Scheduling Fields Only --}}
                    <div class="text-uppercase fw-bold small mb-3 d-flex align-items-center gap-2" style="color: #0F2942; letter-spacing: 0.05em;">
                        <i class="bi bi-door-open text-primary"></i>
                        <span>Operating Room Scheduling Details</span>
                    </div>

                    <div class="row g-3 mb-4">
                        <!-- Operating Room -->
                        <div class="col-md-6">
                            <label for="operating_room_id" class="form-label fw-semibold">Operating Room (OR) <span class="text-danger">*</span></label>
                            <select name="operating_room_id" id="operating_room_id" class="form-select @error('operating_room_id') is-invalid @enderror" required>
                                @foreach($operatingRooms as $room)
                                    <option value="{{ $room->id }}" {{ old('operating_room_id', $surgerySchedule->operating_room_id) == $room->id ? 'selected' : '' }}>
                                        {{ $room->name }} ({{ $room->location ?? 'General' }})
                                    </option>
                                @endforeach
                            </select>
                            @error('operating_room_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Surgical Team -->
                        <div class="col-md-6">
                            <label for="surgical_team_id" class="form-label fw-semibold">Assigned Surgical Team <span class="text-danger">*</span></label>
                            <select name="surgical_team_id" id="surgical_team_id" class="form-select @error('surgical_team_id') is-invalid @enderror" required>
                                @foreach($surgicalTeams as $team)
                                    <option value="{{ $team->id }}" {{ old('surgical_team_id', $surgerySchedule->surgical_team_id) == $team->id ? 'selected' : '' }}>
                                        {{ $team->name }} (Lead Surgeon: {{ $team->surgeon->name ?? 'Unassigned' }})
                                    </option>
                                @endforeach
                            </select>
                            @error('surgical_team_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <!-- Scheduled Date & Time -->
                        <div class="col-md-6">
                            <label for="scheduled_at" class="form-label fw-semibold">Scheduled Date &amp; Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="scheduled_at" id="scheduled_at" class="form-control @error('scheduled_at') is-invalid @enderror" value="{{ old('scheduled_at', $surgerySchedule->scheduled_at->format('Y-m-d\TH:i')) }}" required>
                            @error('scheduled_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Duration (Minutes) -->
                        <div class="col-md-6">
                            <label for="duration_minutes" class="form-label fw-semibold">Estimated OR Duration (Minutes) <span class="text-danger">*</span></label>
                            <input type="number" name="duration_minutes" id="duration_minutes" class="form-control @error('duration_minutes') is-invalid @enderror" value="{{ old('duration_minutes', $surgerySchedule->duration_minutes) }}" min="15" max="600" step="5" required>
                            @error('duration_minutes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Special Notes -->
                    <div class="mb-4">
                        <label for="notes" class="form-label fw-semibold">Required Equipment &amp; Scheduling Notes</label>
                        <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $surgerySchedule->notes) }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Actions -->
                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="{{ route('surgery.schedules.show', $surgerySchedule) }}" class="btn btn-outline-secondary px-4" style="border-radius: 0.5rem;">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold d-flex align-items-center gap-1.5" style="border-radius: 0.5rem;">
                            <i class="bi bi-save"></i> Save Schedule Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
