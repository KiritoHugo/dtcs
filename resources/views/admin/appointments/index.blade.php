@extends('layouts.app')
@section('title', 'Outpatient Appointments & Scheduling — DTCS HIMS')
@section('page-title', 'Appointments & Clinic Queue')

@section('content')
{{-- Page Header Bar --}}
<div class="pms-top-bar">
    <div class="pms-top-left">
        <div class="pms-top-icon"><i class="bi bi-calendar3"></i></div>
        <div>
            <h1 class="pms-top-title">Appointments &amp; Clinic Queue</h1>
            <p class="pms-top-sub">Manage patient bookings, doctor queues, and consultation status transitions</p>
        </div>
    </div>
</div>

{{-- Pastel KPI Cards --}}
<div class="pms-kpi-grid pms-kpi-grid-4">
    <div class="pms-kpi-card tone-blue">
        <div>
            <div class="pms-kpi-icon tone-blue"><i class="bi bi-calendar2-check-fill"></i></div>
            <div class="pms-kpi-label">Total Bookings</div>
            <div class="pms-kpi-value">{{ $stats['total'] }}</div>
        </div>
        <span class="pms-kpi-link tone-blue">All Appointments</span>
    </div>
    <div class="pms-kpi-card tone-amber">
        <div>
            <div class="pms-kpi-icon tone-amber"><i class="bi bi-hourglass-split"></i></div>
            <div class="pms-kpi-label">Pending Requests</div>
            <div class="pms-kpi-value">{{ $stats['requested'] }}</div>
        </div>
        <span class="pms-kpi-link tone-amber">Awaiting Confirmation</span>
    </div>
    <div class="pms-kpi-card tone-cyan">
        <div>
            <div class="pms-kpi-icon tone-cyan"><i class="bi bi-calendar-event-fill"></i></div>
            <div class="pms-kpi-label">Scheduled Today</div>
            <div class="pms-kpi-value">{{ $stats['today'] }}</div>
        </div>
        <span class="pms-kpi-link tone-cyan">Today's Clinic Queue</span>
    </div>
    <div class="pms-kpi-card tone-green">
        <div>
            <div class="pms-kpi-icon tone-green"><i class="bi bi-person-check-fill"></i></div>
            <div class="pms-kpi-label">In Consultation</div>
            <div class="pms-kpi-value">{{ $stats['in_progress'] }}</div>
        </div>
        <span class="pms-kpi-link tone-green">Active Visits</span>
    </div>
</div>

<div class="row g-3">

    {{-- APPOINTMENTS TABLE --}}
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-transparent d-flex flex-wrap justify-content-between align-items-center py-3 gap-2">
                <div>
                    <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-calendar3 me-2 text-primary"></i>Consultation Schedule & Queue</h5>
                    <small class="text-muted">Manage patient bookings, doctor queues, and consultation status transitions</small>
                </div>
            </div>

            {{-- Filter Bar --}}
            <div class="card-body border-bottom bg-light py-2">
                <form method="GET" action="{{ route('admin.appointments.index') }}" class="row g-2 align-items-center">
                    <div class="col-md-3">
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by patient name, no, apt..." value="{{ request('search') }}">
                    </div>
                    <div class="col-md-2">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All Statuses</option>
                            <option value="Requested" {{ request('status') === 'Requested' ? 'selected' : '' }}>Requested</option>
                            <option value="Confirmed" {{ request('status') === 'Confirmed' ? 'selected' : '' }}>Confirmed</option>
                            <option value="CheckedIn" {{ request('status') === 'CheckedIn' ? 'selected' : '' }}>CheckedIn</option>
                            <option value="In Consultation" {{ request('status') === 'In Consultation' ? 'selected' : '' }}>In Consultation</option>
                            <option value="Completed" {{ request('status') === 'Completed' ? 'selected' : '' }}>Completed</option>
                            <option value="Cancelled" {{ request('status') === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="doctor_id" class="form-select form-select-sm">
                            <option value="">All Doctors</option>
                            @foreach($doctors as $doc)
                                <option value="{{ $doc->id }}" {{ request('doctor_id') == $doc->id ? 'selected' : '' }}>Dr. {{ $doc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="date" name="date" class="form-control form-control-sm" value="{{ request('date') }}">
                    </div>
                    <div class="col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-secondary w-100">Filter</button>
                        @if(request()->hasAny(['search', 'status', 'doctor_id', 'date']))
                            <a href="{{ route('admin.appointments.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="card-body p-0">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show m-3 py-2" role="alert">
                        <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger m-3 py-2" role="alert">
                        <ul class="mb-0 small">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($appointments->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-calendar4-week fs-1 opacity-50"></i>
                        <p class="mt-2 mb-0">No appointment records match the query.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Apt No</th>
                                    <th>Patient</th>
                                    <th>Attending Physician</th>
                                    <th>Date & Time</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($appointments as $apt)
                                    <tr>
                                        <td class="font-monospace fw-semibold">{{ $apt->appointment_no }}</td>
                                        <td>
                                            <div class="fw-bold text-dark">{{ $apt->patient?->full_name ?? 'Patient' }}</div>
                                            <small class="font-monospace text-muted">{{ $apt->patient?->patient_no }}</small>
                                        </td>
                                        <td>Dr. {{ $apt->doctor?->name ?? 'Unassigned' }}</td>
                                        <td>
                                            <div>{{ $apt->scheduled_at->format('M d, Y') }}</div>
                                            <small class="text-muted">{{ $apt->scheduled_at->format('g:i A') }}</small>
                                        </td>
                                        <td>{{ $apt->type }}</td>
                                        <td>
                                            @php
                                                $badgeClass = match($apt->status) {
                                                    'Confirmed'       => 'bg-success',
                                                    'Requested'       => 'bg-warning text-dark',
                                                    'CheckedIn'       => 'bg-info text-dark',
                                                    'In Consultation' => 'bg-primary',
                                                    'Completed'       => 'bg-secondary',
                                                    'Cancelled'       => 'bg-danger',
                                                    default           => 'bg-light text-dark border',
                                                };
                                            @endphp
                                            <span class="badge {{ $badgeClass }}">{{ $apt->status }}</span>
                                        </td>
                                        <td class="text-end">
                                            @php
                                                $allowed = $scheduler->allowedTransitions($apt->status, auth()->user());
                                                $labels = [
                                                    'Confirmed'       => ['Confirm Schedule', 'bi-check-circle', 'text-success'],
                                                    'CheckedIn'       => ['Mark Checked-In', 'bi-box-arrow-in-right', 'text-info'],
                                                    'In Consultation' => ['Call into Consultation', 'bi-arrow-right-circle', 'text-primary'],
                                                    'Completed'       => ['Complete Visit', 'bi-check-all', 'text-success'],
                                                    'Cancelled'       => ['Cancel Appointment', 'bi-x-circle', 'text-danger'],
                                                    'No Show'         => ['Mark No Show', 'bi-person-x', 'text-muted'],
                                                ];
                                            @endphp
                                            @if(empty($allowed))
                                                <span class="small text-muted">No actions</span>
                                            @else
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                        Status
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        @foreach($allowed as $target)
                                                            @if(isset($labels[$target]))
                                                                <li>
                                                                    <form action="{{ route('admin.appointments.status', $apt) }}" method="POST">
                                                                        @csrf @method('PATCH')
                                                                        <input type="hidden" name="status" value="{{ $target }}">
                                                                        <button type="submit" class="dropdown-item {{ $labels[$target][2] }}"><i class="bi {{ $labels[$target][1] }} me-2"></i>{{ $labels[$target][0] }}</button>
                                                                    </form>
                                                                </li>
                                                            @endif
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($appointments->hasPages())
                        <div class="card-footer bg-transparent py-3">
                            {{ $appointments->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>

</div>
@endsection
