@extends('layouts.app')
@php
    $mode = $mode ?? 'overview';
    $pageHeading = match($mode) {
        'preparation' => 'Meal Preparation',
        'dispatch'    => 'Meal Dispatch & Delivery',
        default       => 'DNMS Meal Operations Overview',
    };
    $filterRoute = match($mode) {
        'preparation' => route('diet.meals.preparation'),
        'dispatch'    => route('diet.meals.dispatch'),
        default       => route('diet.meals.index'),
    };
@endphp
@section('title', $pageHeading)
@section('page-title', $pageHeading)
@section('breadcrumb')
    @if(auth()->user()->hasAnyRole(['dietitian', 'admin', 'super_admin']))
        <li class="breadcrumb-item"><a href="{{ route('diet.dashboard') }}">DNMS</a></li>
    @else
        <li class="breadcrumb-item"><a href="{{ route('diet.meals.index') }}">DNMS Overview</a></li>
    @endif
    <li class="breadcrumb-item active">{{ $pageHeading }}</li>
@endsection

@section('content')
{{-- ── Active NPO Safety Banner ── --}}
@if($activeNpoOrders->isNotEmpty())
<div class="alert alert-danger border-danger shadow-sm mb-3" role="alert">
    <div class="d-flex align-items-start gap-2">
        <i class="bi bi-exclamation-octagon-fill fs-5 mt-1"></i>
        <div class="flex-grow-1">
            <div class="fw-bold">NPO (Nothing by Mouth) Clinical Safety Alert — {{ $activeNpoOrders->count() }} Active Order(s)</div>
            <div class="small mb-2">Do NOT prepare or dispatch ordinary oral meals for any patient listed below until an authorized physician discontinues the NPO order.</div>
            <div class="d-flex flex-wrap gap-2">
                @foreach($activeNpoOrders as $npo)
                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle px-2 py-1">
                        <strong>{{ $npo->patient->last_name ?? 'Patient' }}, {{ $npo->patient->first_name ?? '' }}</strong>
                        ({{ $npo->patient->patient_no ?? '' }})
                        @if($npo->ward_room_bed) · {{ $npo->ward_room_bed }} @endif
                        — {{ $npo->request_no }}
                    </span>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif

{{-- ── Operational KPI Summary Row ── --}}
<div class="row g-2 mb-3">
    @php
        $kpis = [
            ['label' => "Today's Tasks",  'val' => $stats['today_total'],  'color' => 'primary'],
            ['label' => 'Not Started',    'val' => $stats['not_started'],  'color' => 'secondary'],
            ['label' => 'Preparing',      'val' => $stats['preparing'],    'color' => 'info'],
            ['label' => 'Ready',          'val' => $stats['ready'],        'color' => 'teal'],
            ['label' => 'Dispatched',     'val' => $stats['dispatched'],   'color' => 'warning'],
            ['label' => 'Delivered',      'val' => $stats['delivered'],    'color' => 'success'],
            ['label' => 'Delayed',        'val' => $stats['delayed'],      'color' => 'warning'],
            ['label' => 'Refused/Failed', 'val' => $stats['refused'] + $stats['failed'], 'color' => 'danger'],
        ];
    @endphp
    @foreach($kpis as $kpi)
        <div class="col-6 col-md-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small fw-semibold text-uppercase" style="font-size:0.7rem;">{{ $kpi['label'] }}</div>
                    <div class="fs-4 fw-bold {{ $kpi['color'] === 'teal' ? 'text-success' : 'text-' . $kpi['color'] }}">{{ number_format($kpi['val']) }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- ── Filter Bar ── --}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 px-3">
        <form method="GET" action="{{ $filterRoute }}" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small mb-1">Search</label>
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Patient, request, menu...">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Meal Date</label>
                <input type="date" name="date" class="form-control form-control-sm" value="{{ request('date') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Meal Type</label>
                <select name="meal_type" class="form-select form-select-sm">
                    <option value="">All Meals</option>
                    @foreach($mealTypes as $mt)
                        <option value="{{ $mt }}" {{ request('meal_type') === $mt ? 'selected' : '' }}>{{ $mt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Prep Status</label>
                <select name="prep_status" class="form-select form-select-sm">
                    <option value="">All Prep</option>
                    @foreach($prepStatuses as $ps)
                        <option value="{{ $ps }}" {{ request('prep_status') === $ps ? 'selected' : '' }}>{{ $ps }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Delivery Status</label>
                <select name="delivery_status" class="form-select form-select-sm">
                    <option value="">All Delivery</option>
                    @foreach($deliveryStatuses as $ds)
                        <option value="{{ $ds }}" {{ request('delivery_status') === $ds ? 'selected' : '' }}>{{ $ds }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="{{ $filterRoute }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- ── Meal Preparation & Delivery Queue ── --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h6 class="mb-0 fw-bold"><i class="bi bi-fire text-primary me-2"></i>Approved Meal Preparation &amp; Delivery Queue</h6>
            <small class="text-muted">Only approved, active therapeutic diet plans are released to DNMS Staff.</small>
        </div>
        @if(!$isDnmsStaff)
            <span class="badge bg-secondary-subtle text-secondary-emphasis border">Read-Only Monitoring View</span>
        @endif
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Schedule</th>
                        <th>Patient &amp; Location</th>
                        <th>Diet Plan &amp; Menu</th>
                        <th>Safety &amp; Prep Instructions</th>
                        <th>Preparation Status</th>
                        <th>Delivery Status</th>
                        @if($isDnmsStaff)
                            <th class="text-end">DNMS Staff Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($meals as $meal)
                        @php
                            $plan       = $meal->dietPlan;
                            $req        = $plan?->dietRequest;
                            $patient    = $req?->patient;
                            $prepSt     = $meal->effective_preparation_status;
                            $delivSt    = $meal->normalized_delivery_status;
                            $npoBlocked = $meal->hasActiveNpoConflict();
                            $planApproved = $plan && $plan->isApprovedForPreparation();
                            $allergies  = $req ? $req->all_allergies : [];
                            $restricts  = $req ? $req->normalized_restrictions : [];
                        @endphp
                        <tr class="{{ $npoBlocked ? 'table-danger' : '' }}">
                            <td class="text-nowrap">
                                <div class="fw-bold">{{ $meal->meal_date?->format('M d, Y') }}</div>
                                <div class="text-muted">{{ $meal->scheduled_time ?: $meal->scheduled_date_time?->format('H:i') }}</div>
                                <span class="badge bg-secondary mt-1">{{ $meal->meal_type }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $patient ? ($patient->last_name . ', ' . $patient->first_name) : 'N/A' }}</div>
                                <div class="text-muted font-monospace">{{ $patient->patient_no ?? '' }}</div>
                                <div class="text-primary fw-semibold mt-1">
                                    <i class="bi bi-geo-alt me-1"></i>{{ $meal->delivery_destination ?: ($req->ward_room_bed ?: ($patient->ward_room ?: 'Outpatient / Unassigned')) }}
                                </div>
                            </td>
                            <td style="max-width: 240px;">
                                <div class="d-flex align-items-center gap-1 mb-1 flex-wrap">
                                    @if($plan)
                                        <a href="{{ route('diet.plans.show', $plan) }}" class="fw-bold text-decoration-none">{{ $plan->plan_no }}</a>
                                    @endif
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">{{ $req->diet_type ?? 'Standard' }}</span>
                                    @if($plan && ! $planApproved)
                                        <span class="badge bg-secondary">{{ $plan->status }}</span>
                                    @endif
                                </div>
                                <div class="fw-semibold text-dark">{{ $meal->menu }}</div>
                                @if($meal->portion_size)
                                    <div class="text-muted"><strong>Portion:</strong> {{ $meal->portion_size }}</div>
                                @endif
                                @if($meal->calories)
                                    <div class="text-success fw-semibold">{{ $meal->calories }} kcal</div>
                                @endif
                            </td>
                            <td style="max-width: 240px;">
                                @if($npoBlocked)
                                    <span class="badge bg-danger mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i>ACTIVE NPO — DO NOT SERVE</span>
                                @endif
                                @if(!empty($allergies))
                                    <div class="text-danger fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Allergies: {{ implode(', ', $allergies) }}</div>
                                @endif
                                @if(!empty($restricts))
                                    <div class="text-warning-emphasis mb-1"><strong>Restrictions:</strong> {{ implode(', ', $restricts) }}</div>
                                @endif
                                @if($req && ($req->food_texture || $req->fluid_consistency))
                                    <div class="text-muted"><strong>Texture/Fluid:</strong> {{ $req->food_texture ?: 'Regular' }} / {{ $req->fluid_consistency ?: 'Regular' }}</div>
                                @endif
                                @if($meal->preparation_instructions || $plan?->preparation_instructions)
                                    <div class="text-muted"><strong>Prep:</strong> {{ $meal->preparation_instructions ?: $plan?->preparation_instructions }}</div>
                                @endif
                                @if($meal->preparation_issue)
                                    <div class="alert alert-warning py-1 px-2 mt-1 mb-0"><strong>Issue:</strong> {{ $meal->preparation_issue }}</div>
                                @endif
                            </td>
                            <td>
                                @php
                                    $prepBadge = match($prepSt) {
                                        'Ready'     => 'success',
                                        'Preparing' => 'primary',
                                        default     => 'secondary',
                                    };
                                @endphp
                                <span class="badge bg-{{ $prepBadge }}">{{ $prepSt }}</span>
                                @if($meal->preparedBy)
                                    <div class="text-muted mt-1">{{ $meal->preparedBy->name }}</div>
                                @endif
                                @if($meal->preparation_ready_at)
                                    <div class="text-muted">{{ $meal->preparation_ready_at->format('H:i') }}</div>
                                @endif
                            </td>
                            <td>
                                @php
                                    $delivBadge = match($delivSt) {
                                        'Delivered'       => 'success',
                                        'Dispatched'      => 'warning text-dark',
                                        'Refused'         => 'danger',
                                        'Delivery Failed' => 'danger',
                                        default           => 'light text-dark border',
                                    };
                                @endphp
                                <span class="badge bg-{{ $delivBadge }}">{{ $delivSt }}</span>
                                @if($meal->recipient_name)
                                    <div class="text-muted mt-1">Recv: {{ $meal->recipient_name }}</div>
                                @endif
                                @if($meal->delivered_at)
                                    <div class="text-muted">{{ $meal->delivered_at->format('M d, H:i') }}</div>
                                @endif
                                @if($meal->refusal_reason)
                                    <div class="text-danger mt-1">Refused: {{ $meal->refusal_reason }}</div>
                                @endif
                                @if($meal->failure_reason)
                                    <div class="text-danger mt-1">Failed: {{ $meal->failure_reason }}</div>
                                @endif
                                @if($meal->delays->isNotEmpty())
                                    <div class="mt-1">
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                            {{ $meal->delays->count() }} Delay Event(s)
                                        </span>
                                    </div>
                                @endif
                            </td>
                            @if($isDnmsStaff)
                                <td class="text-end" style="min-width: 210px;">
                                    @if($npoBlocked)
                                        <span class="badge bg-danger">Blocked (Active NPO)</span>
                                    @elseif(!$planApproved)
                                        <span class="badge bg-secondary">Plan Not Active</span>
                                    @elseif($meal->isTerminalDeliveryOutcome())
                                        <span class="text-muted small"><i class="bi bi-lock-fill me-1"></i>Finalized</span>
                                    @else
                                        <x-kebab-menu label="Meal Actions">
                                            @if($prepSt === 'Not Started')
                                                <li>
                                                    <form method="POST" action="{{ route('diet.meals.start-prep', $meal) }}">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="dropdown-item text-primary"><i class="bi bi-play-circle"></i> Start Prep</button>
                                                    </form>
                                                </li>
                                            @elseif($prepSt === 'Preparing')
                                                <li>
                                                    <form method="POST" action="{{ route('diet.meals.mark-ready', $meal) }}">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="dropdown-item text-success"><i class="bi bi-check-circle"></i> Mark Ready</button>
                                                    </form>
                                                </li>
                                            @elseif($prepSt === 'Ready' && $delivSt === 'Not Dispatched')
                                                <li>
                                                    <form method="POST" action="{{ route('diet.meals.dispatch-meal', $meal) }}">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="dropdown-item text-warning"><i class="bi bi-truck"></i> Dispatch Meal</button>
                                                    </form>
                                                </li>
                                            @elseif($delivSt === 'Dispatched')
                                                <li>
                                                    <button type="button" class="dropdown-item text-success" data-bs-toggle="modal" data-bs-target="#deliverModal-{{ $meal->id }}">
                                                        <i class="bi bi-check2-all"></i> Confirm Delivered
                                                    </button>
                                                </li>
                                                <li>
                                                    <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#refuseModal-{{ $meal->id }}">
                                                        <i class="bi bi-x-circle"></i> Mark Refused
                                                    </button>
                                                </li>
                                                <li>
                                                    <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#failModal-{{ $meal->id }}">
                                                        <i class="bi bi-exclamation-octagon"></i> Mark Delivery Failed
                                                    </button>
                                                </li>
                                            @endif
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <button type="button" class="dropdown-item text-warning" data-bs-toggle="modal" data-bs-target="#delayModal-{{ $meal->id }}">
                                                    <i class="bi bi-clock-history"></i> Report Delay
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item text-secondary" data-bs-toggle="modal" data-bs-target="#issueModal-{{ $meal->id }}">
                                                    <i class="bi bi-flag"></i> Report Prep Issue
                                                </button>
                                            </li>
                                        </x-kebab-menu>

                                        {{-- Modals for Delivery Outcomes, Delays & Prep Issues --}}
                                        <div class="modal fade text-start" id="deliverModal-{{ $meal->id }}" tabindex="-1">
                                            <div class="modal-dialog modal-sm">
                                                <form method="POST" action="{{ route('diet.meals.deliver', $meal) }}" class="modal-content">
                                                    @csrf @method('PATCH')
                                                    <div class="modal-header"><h6 class="modal-title fw-bold">Confirm Delivery</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                    <div class="modal-body">
                                                        <div class="mb-2"><label class="form-label small">Recipient / Receiving Nurse</label><input type="text" name="recipient_name" class="form-control form-control-sm" placeholder="e.g. Patient / Nurse Ana"></div>
                                                        <div><label class="form-label small">Delivery Remarks</label><textarea name="delivery_notes" rows="2" class="form-control form-control-sm"></textarea></div>
                                                    </div>
                                                    <div class="modal-footer"><button type="submit" class="btn btn-sm btn-success">Confirm Delivered</button></div>
                                                </form>
                                            </div>
                                        </div>

                                        <div class="modal fade text-start" id="refuseModal-{{ $meal->id }}" tabindex="-1">
                                            <div class="modal-dialog modal-sm">
                                                <form method="POST" action="{{ route('diet.meals.refuse', $meal) }}" class="modal-content">
                                                    @csrf @method('PATCH')
                                                    <div class="modal-header"><h6 class="modal-title fw-bold text-danger">Record Meal Refusal</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                    <div class="modal-body">
                                                        <label class="form-label small fw-semibold">Refusal Reason <span class="text-danger">*</span></label>
                                                        <textarea name="refusal_reason" rows="3" class="form-control form-control-sm" required minlength="5" placeholder="Patient experienced nausea / declined meal..."></textarea>
                                                    </div>
                                                    <div class="modal-footer"><button type="submit" class="btn btn-sm btn-danger">Mark Refused</button></div>
                                                </form>
                                            </div>
                                        </div>

                                        <div class="modal fade text-start" id="failModal-{{ $meal->id }}" tabindex="-1">
                                            <div class="modal-dialog modal-sm">
                                                <form method="POST" action="{{ route('diet.meals.fail-delivery', $meal) }}" class="modal-content">
                                                    @csrf @method('PATCH')
                                                    <div class="modal-header"><h6 class="modal-title fw-bold text-danger">Record Failed Delivery</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                    <div class="modal-body">
                                                        <label class="form-label small fw-semibold">Failure Reason <span class="text-danger">*</span></label>
                                                        <textarea name="failure_reason" rows="3" class="form-control form-control-sm" required minlength="5" placeholder="Patient out for diagnostic imaging / ward transfer..."></textarea>
                                                    </div>
                                                    <div class="modal-footer"><button type="submit" class="btn btn-sm btn-danger">Mark Delivery Failed</button></div>
                                                </form>
                                            </div>
                                        </div>

                                        <div class="modal fade text-start" id="delayModal-{{ $meal->id }}" tabindex="-1">
                                            <div class="modal-dialog modal-sm">
                                                <form method="POST" action="{{ route('diet.meals.delay', $meal) }}" class="modal-content">
                                                    @csrf
                                                    <div class="modal-header"><h6 class="modal-title fw-bold">Report Delivery Delay</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                    <div class="modal-body">
                                                        <div class="mb-2">
                                                            <label class="form-label small fw-semibold">Expected Delivery Time <span class="text-danger">*</span></label>
                                                            <input type="datetime-local" name="expected_delivery_at" class="form-control form-control-sm" value="{{ now()->addMinutes(30)->format('Y-m-d\TH:i') }}" required>
                                                        </div>
                                                        <div>
                                                            <label class="form-label small fw-semibold">Delay Reason <span class="text-danger">*</span></label>
                                                            <textarea name="delay_reason" rows="2" class="form-control form-control-sm" required minlength="5" placeholder="Kitchen equipment delay / elevator congestion..."></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer"><button type="submit" class="btn btn-sm btn-warning">Record Delay</button></div>
                                                </form>
                                            </div>
                                        </div>

                                        <div class="modal fade text-start" id="issueModal-{{ $meal->id }}" tabindex="-1">
                                            <div class="modal-dialog modal-sm">
                                                <form method="POST" action="{{ route('diet.meals.prep-issue', $meal) }}" class="modal-content">
                                                    @csrf
                                                    <div class="modal-header"><h6 class="modal-title fw-bold">Report Preparation Issue</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                    <div class="modal-body">
                                                        <label class="form-label small fw-semibold">Issue / Unavailable Ingredient <span class="text-danger">*</span></label>
                                                        <textarea name="issue_description" rows="3" class="form-control form-control-sm" required minlength="5" placeholder="Low-potassium stock unavailable; awaiting Dietitian substitute..."></textarea>
                                                    </div>
                                                    <div class="modal-footer"><button type="submit" class="btn btn-sm btn-secondary">Submit Issue</button></div>
                                                </form>
                                            </div>
                                        </div>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isDnmsStaff ? 7 : 6 }}" class="text-center py-5 text-muted">
                                <i class="bi bi-check2-circle fs-2 d-block mb-2 text-success"></i>
                                No approved meal preparation tasks match the current filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($meals->hasPages())
        <div class="card-footer bg-white">{{ $meals->links() }}</div>
    @endif
</div>
@endsection
