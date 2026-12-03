@extends('layouts.app')
@section('title', 'Pharmacy Overview — Doctor')
@section('page-title', 'Pharmacy Overview')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('doctor.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Pharmacy Overview</li>
@endsection

@section('content')
{{-- ── Doctor Pharmacy Clinical Overview Header ── --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius: 0.85rem;">
    <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width:46px; height:46px; font-size:1.3rem;">
                <i class="bi bi-prescription2"></i>
            </div>
            <div>
                <h5 class="mb-0 fw-bold">My Pharmacy Prescriptions Overview</h5>
                <div class="text-muted small">Track your submitted patient prescriptions and live dispensing status from Pharmacy.</div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('pharmacy.prescriptions.index') }}" class="btn btn-sm btn-outline-primary fw-semibold">
                <i class="bi bi-prescription2 me-1"></i>My Prescriptions
            </a>
            <a href="{{ route('pharmacy.prescriptions.create') }}" class="btn btn-sm btn-primary fw-semibold">
                <i class="bi bi-plus-circle me-1"></i>New Prescription
            </a>
        </div>
    </div>
</div>

{{-- ── Doctor Prescription KPI Cards (Strictly Own Prescriptions Only) ── --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('pharmacy.prescriptions.index') }}" class="text-decoration-none">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 0.85rem;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Total Prescriptions Submitted</span>
                        <span class="rounded-circle bg-primary-subtle text-primary p-2"><i class="bi bi-file-earmark-medical"></i></span>
                    </div>
                    <h3 class="fw-bold text-dark mb-0">{{ number_format($stats['total_prescriptions']) }}</h3>
                    <div class="small text-primary mt-2">View My Prescriptions <i class="bi bi-arrow-right"></i></div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('pharmacy.prescriptions.index', ['queue' => 'pending']) }}" class="text-decoration-none">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 0.85rem;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Pending Prescriptions</span>
                        <span class="rounded-circle bg-warning-subtle text-warning p-2"><i class="bi bi-hourglass-split"></i></span>
                    </div>
                    <h3 class="fw-bold text-dark mb-0">{{ number_format($stats['pending_prescriptions']) }}</h3>
                    <div class="small text-warning-emphasis mt-2">Awaiting Pharmacy Dispensing</div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('pharmacy.prescriptions.index', ['queue' => 'pending']) }}" class="text-decoration-none">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 0.85rem;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Partially Dispensed</span>
                        <span class="rounded-circle bg-info-subtle text-info p-2"><i class="bi bi-pie-chart"></i></span>
                    </div>
                    <h3 class="fw-bold text-dark mb-0">{{ number_format($stats['partially_dispensed']) }}</h3>
                    <div class="small text-info-emphasis mt-2">Dispensing In Progress</div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('pharmacy.prescriptions.index', ['queue' => 'dispensed']) }}" class="text-decoration-none">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 0.85rem;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Fully Dispensed</span>
                        <span class="rounded-circle bg-success-subtle text-success p-2"><i class="bi bi-check2-circle"></i></span>
                    </div>
                    <h3 class="fw-bold text-dark mb-0">{{ number_format($stats['dispensed_total']) }}</h3>
                    <div class="small text-success mt-2">Completed by Pharmacy</div>
                </div>
            </div>
        </a>
    </div>
</div>

{{-- ── Recent Submitted Prescriptions (Doctor-Scoped) ── --}}
<div class="card border-0 shadow-sm" style="border-radius: 0.85rem;">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history text-primary me-2"></i>Recent Submitted Prescriptions</h6>
        <a href="{{ route('pharmacy.prescriptions.index') }}" class="btn btn-sm btn-outline-secondary">Open Full List</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Rx Number</th>
                        <th>Patient</th>
                        <th>Medications &amp; Regimen</th>
                        <th class="text-center">Qty Prescribed / Dispensed</th>
                        <th>Dispensing Status</th>
                        <th>Prescribed Date</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentPrescriptions as $rx)
                        @php
                            $patient    = $rx->patient;
                            $prescribed = $rx->total_prescribed_quantity;
                            $dispensed  = $rx->total_dispensed_quantity;
                            $remaining  = $rx->total_remaining_quantity;
                            $isPartial  = $rx->status === 'Pending' && $dispensed > 0 && $remaining > 0;
                            $displayStatus = $isPartial ? 'Partially Dispensed' : $rx->status;
                            $badgeClass = match ($displayStatus) {
                                'Dispensed'           => 'bg-success',
                                'Partially Dispensed' => 'bg-info text-dark',
                                'Pending'             => 'bg-warning text-dark',
                                default               => 'bg-secondary',
                            };
                        @endphp
                        <tr>
                            <td class="ps-3 fw-bold font-monospace">
                                <a href="{{ route('pharmacy.prescriptions.show', $rx) }}" class="text-decoration-none">{{ $rx->prescription_no }}</a>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $patient ? ($patient->last_name . ', ' . $patient->first_name) : 'N/A' }}</div>
                                <div class="text-muted font-monospace">{{ $patient->patient_no ?? '' }}</div>
                            </td>
                            <td>
                                @foreach($rx->items->take(2) as $item)
                                    <div>
                                        <strong>{{ $item->medication_name }}</strong>
                                        @if($item->dosage) <span class="text-muted">· {{ $item->dosage }}</span> @endif
                                        @if($item->frequency) <span class="text-muted">· {{ $item->frequency }}</span> @endif
                                        @if($item->duration) <span class="text-muted">({{ $item->duration }})</span> @endif
                                    </div>
                                @endforeach
                                @if($rx->items->count() > 2)
                                    <span class="badge bg-light text-secondary border">+{{ $rx->items->count() - 2 }} more</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="fw-bold">{{ $dispensed }}</span> / {{ $prescribed }}
                                @if($remaining > 0)
                                    <div class="text-muted" style="font-size:0.72rem;">{{ $remaining }} remaining</div>
                                @endif
                            </td>
                            <td><span class="badge {{ $badgeClass }}">{{ $displayStatus }}</span></td>
                            <td class="text-muted text-nowrap">{{ ($rx->prescribed_at ?? $rx->created_at)?->format('M d, Y h:i A') }}</td>
                            <td class="text-end pe-3">
                                <a href="{{ route('pharmacy.prescriptions.show', $rx) }}" class="btn btn-sm btn-outline-primary">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-prescription2 fs-2 d-block mb-2"></i>
                                You have not submitted any prescriptions yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
