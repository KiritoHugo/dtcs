@extends('layouts.app')
@section('title', 'DNMS Operational & Lifecycle Monitoring')
@section('page-title', $isSuperAdmin ? 'DNMS Lifecycle Monitoring (Read-Only)' : 'DNMS Operational Monitoring')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('diet.dashboard') }}">DNMS</a></li>
    <li class="breadcrumb-item active">Monitoring</li>
@endsection

@section('content')
{{-- ── Role Oversight Banner ── --}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <span class="badge {{ $isSuperAdmin ? 'bg-dark' : 'bg-primary' }} px-3 py-2 me-2">
                <i class="bi {{ $isSuperAdmin ? 'bi-shield-lock' : 'bi-binoculars' }} me-1"></i>
                {{ $isSuperAdmin ? 'Super Admin Read-Only System Oversight' : 'Hospital Admin Operational Oversight' }}
            </span>
            <span class="text-muted small">
                End-to-end read-only visibility across Doctor clinical orders, Dietitian nutrition assessments, diet plans, dietary coordination, historical meal records, and audit logs.
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('diet.dashboard') }}" class="btn btn-sm btn-outline-secondary">DNMS Overview</a>
            <a href="{{ route('reports.diet.activity') }}" class="btn btn-sm btn-outline-success">Nutrition Reports</a>
        </div>
    </div>
</div>

{{-- ── Live Clinical Nutrition & Oversight KPI Grid ── --}}
<div class="row g-2 mb-3">
    @php
        $tiles = [
            ['Total Requests',   $stats['total_requests'],    'primary'],
            ['Pending Review',   $stats['pending_review'],    'warning'],
            ['Accepted',         $stats['accepted_requests'], 'info'],
            ['Returned',         $stats['returned_requests'], 'warning'],
            ['Rejected',         $stats['rejected_requests'], 'danger'],
            ['Active Plans',     $stats['active_plans'],      'success'],
            ['Active NPO',       $stats['active_npo_orders'] ?? 0, 'danger'],
            ['Scheduled Meals',  $stats['meals_scheduled'] ?? 0,   'primary'],
            ['Held (NPO)',       $stats['meals_held_npo'] ?? 0,    'danger'],
            ['Historical Served',$stats['meals_delivered'] ?? 0,   'secondary'],
            ['Cancelled/Disc.',  $stats['cancelled_requests'] + $stats['discontinued_plans'], 'dark'],
        ];
    @endphp
    @foreach($tiles as [$label, $value, $color])
        <div class="col-6 col-sm-4 col-md-3 col-xl-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-muted text-uppercase fw-semibold" style="font-size:0.68rem;">{{ $label }}</div>
                    <div class="fs-5 fw-bold text-{{ $color }}">{{ number_format($value) }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- ── Navigation Tabs ── --}}
<ul class="nav nav-pills mb-3 gap-1 flex-wrap">
    @php
        $tabs = [
            'requests'      => ['label' => 'Clinical Requests & Reviews', 'icon' => 'bi-journal-medical'],
            'plans'         => ['label' => 'Diet Plans & Coordination',   'icon' => 'bi-clipboard2-heart'],
            'meals'         => ['label' => 'Scheduled Meals & History',   'icon' => 'bi-calendar-check'],
            'exceptions'    => ['label' => 'Historical Meal Exceptions',  'icon' => 'bi-archive'],
            'cancellations' => ['label' => 'Cancellations & Discontinuations', 'icon' => 'bi-slash-circle'],
            'audit'         => ['label' => 'Clinical & Audit History',    'icon' => 'bi-clock-history'],
        ];
    @endphp
    @foreach($tabs as $key => $meta)
        <li class="nav-item">
            <a href="{{ route('diet.monitoring', array_merge(request()->except('page'), ['tab' => $key])) }}"
               class="nav-link btn-sm {{ $activeTab === $key ? 'active' : 'bg-white border text-dark' }}">
                <i class="bi {{ $meta['icon'] }} me-1"></i>{{ $meta['label'] }}
                <span class="badge {{ $activeTab === $key ? 'bg-light text-dark' : 'bg-secondary-subtle text-secondary-emphasis' }} ms-1">{{ $tabCounts[$key] ?? 0 }}</span>
            </a>
        </li>
    @endforeach
</ul>

{{-- ── Multi-Criteria Filters ── --}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 px-3">
        <form method="GET" action="{{ route('diet.monitoring') }}" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <div class="col-md-2">
                <label class="form-label small mb-1">Search</label>
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Ref no, patient, text...">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">From Date</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">To Date</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Ward</label>
                <input type="text" name="ward" class="form-control form-control-sm" value="{{ request('ward') }}" placeholder="Ward / Room">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Diet Type</label>
                <select name="diet_type" class="form-select form-select-sm">
                    <option value="">All Diet Types</option>
                    @foreach(\App\Models\DietRequest::DIET_TYPES as $dt)
                        <option value="{{ $dt }}" {{ request('diet_type') === $dt ? 'selected' : '' }}>{{ $dt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Dietitian</label>
                <select name="dietitian_id" class="form-select form-select-sm">
                    <option value="">All Dietitians</option>
                    @foreach($dietitians as $d)
                        <option value="{{ $d->id }}" {{ (string) request('dietitian_id') === (string) $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Request Status</label>
                <select name="request_status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach(\App\Models\DietRequest::STATUSES as $rs)
                        <option value="{{ $rs }}" {{ request('request_status') === $rs ? 'selected' : '' }}>{{ $rs }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Apply</button>
                <a href="{{ route('diet.monitoring', ['tab' => $activeTab]) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- ── Active Tab Data Table (Strictly Read-Only) ── --}}
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            @if($activeTab === 'requests')
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>Request No</th><th>Patient &amp; Ward</th><th>Doctor</th><th>Diet Type</th><th>Request Status</th><th>Dietitian Review</th><th>Plan Status</th><th class="text-end">Inspect</th></tr>
                    </thead>
                    <tbody>
                        @forelse($records as $req)
                            <tr>
                                <td class="fw-bold font-monospace">{{ $req->request_no }}</td>
                                <td>{{ $req->patient->last_name ?? 'N/A' }}, {{ $req->patient->first_name ?? '' }}<div class="text-muted">{{ $req->ward_room_bed ?: 'Outpatient' }}</div></td>
                                <td>{{ $req->doctor->name ?? '—' }}</td>
                                <td><span class="badge bg-{{ $req->isNpoOrder() ? 'danger' : 'info text-dark' }}">{{ $req->diet_type }}</span></td>
                                <td><span class="badge bg-{{ $req->statusBadge }}">{{ $req->clinical_status_label }}</span></td>
                                <td>{{ $req->reviewedBy->name ?? 'Awaiting review' }}@if($req->dietitian_review_notes)<div class="text-muted">{{ Str::limit($req->dietitian_review_notes, 60) }}</div>@endif</td>
                                <td>{{ $req->dietPlan?->status ?? 'Not Yet Created' }}</td>
                                <td class="text-end"><a href="{{ route('diet.requests.show', $req) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-4 text-muted">No clinical diet requests found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($activeTab === 'plans')
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>Plan No</th><th>Request &amp; Patient</th><th>Diet Type</th><th>Dietitian</th><th>Plan Status</th><th>Activated By</th><th>Meals</th><th class="text-end">Inspect</th></tr>
                    </thead>
                    <tbody>
                        @forelse($records as $plan)
                            <tr>
                                <td class="fw-bold font-monospace">{{ $plan->plan_no }}</td>
                                <td>{{ $plan->dietRequest?->request_no }} — {{ $plan->dietRequest?->patient?->last_name }}, {{ $plan->dietRequest?->patient?->first_name }}</td>
                                <td>{{ $plan->dietRequest?->diet_type ?? '—' }}</td>
                                <td>{{ $plan->dietitian->name ?? '—' }}</td>
                                <td><span class="badge bg-{{ $plan->statusBadge }}">{{ $plan->status }}</span></td>
                                <td>{{ $plan->activatedBy->name ?? '—' }}@if($plan->activated_at)<div class="text-muted">{{ $plan->activated_at->format('M d, H:i') }}</div>@endif</td>
                                <td>{{ $plan->meal_schedules_count }}</td>
                                <td class="text-end"><a href="{{ route('diet.plans.show', $plan) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-4 text-muted">No diet plans found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($activeTab === 'meals' || $activeTab === 'exceptions')
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>Date &amp; Meal</th><th>Patient &amp; Plan</th><th>Prescribed Menu &amp; Portion</th><th>Schedule / Historical Status</th><th>Prep Instructions &amp; Historical Notes</th><th>Dietitian</th></tr>
                    </thead>
                    <tbody>
                        @forelse($records as $meal)
                            @php $cStatus = $meal->clinical_schedule_status; @endphp
                            <tr>
                                <td>{{ $meal->meal_date?->format('M d, Y') }}<div class="text-muted">{{ $meal->meal_type }} ({{ $meal->scheduled_time ?: 'Standard' }})</div></td>
                                <td>{{ $meal->dietPlan?->dietRequest?->patient?->last_name }}, {{ $meal->dietPlan?->dietRequest?->patient?->first_name }}<div class="text-muted">{{ $meal->dietPlan?->plan_no }}</div></td>
                                <td>
                                    <div class="fw-semibold">{{ $meal->menu }}</div>
                                    @if($meal->portion_size)<div class="text-muted">Portion: {{ $meal->portion_size }}</div>@endif
                                </td>
                                <td>
                                    @if($meal->isHeldForNpo())
                                        <span class="badge bg-danger">Held (NPO)</span>
                                    @elseif(str_starts_with($cStatus, 'Historical:'))
                                        <span class="badge bg-secondary-subtle text-secondary border">{{ $cStatus }}</span>
                                        @if($meal->delivered_at)<div class="text-muted" style="font-size:0.72rem;">{{ $meal->delivered_at->format('M d, Y H:i') }}</div>@endif
                                    @else
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Scheduled</span>
                                    @endif
                                </td>
                                <td>
                                    @if($meal->preparation_instructions)<div>{{ $meal->preparation_instructions }}</div>@endif
                                    @if($meal->isHeldForNpo() && $meal->delivery_notes)<div class="text-danger">{{ $meal->delivery_notes }}</div>@endif
                                    @if($meal->refusal_reason)<div class="text-muted">Historical Refusal: {{ $meal->refusal_reason }}</div>@endif
                                    @if($meal->failure_reason)<div class="text-muted">Historical Delivery Exception: {{ $meal->failure_reason }}</div>@endif
                                    @if($meal->delays->isNotEmpty())<div class="text-muted">Historical Delays Logged: {{ $meal->delays->count() }}</div>@endif
                                </td>
                                <td>
                                    <div>{{ $meal->dietPlan?->dietitian?->name ?? '—' }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4 text-muted">No meal schedule or historical records match the selected filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($activeTab === 'cancellations')
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>Request No</th><th>Patient</th><th>Order Status</th><th>Plan Status</th><th>Reason</th><th>Actor</th><th class="text-end">Inspect</th></tr>
                    </thead>
                    <tbody>
                        @forelse($records as $req)
                            <tr>
                                <td class="fw-bold font-monospace">{{ $req->request_no }}</td>
                                <td>{{ $req->patient->last_name ?? 'N/A' }}, {{ $req->patient->first_name ?? '' }}</td>
                                <td><span class="badge bg-{{ $req->statusBadge }}">{{ $req->status }}</span>@if($req->cancellation_review_required)<span class="badge bg-warning text-dark ms-1">Review Required</span>@endif</td>
                                <td>{{ $req->dietPlan?->status ?? 'None' }}</td>
                                <td>{{ $req->cancellation_reason ?: ($req->discontinued_reason ?: ($req->dietPlan?->discontinued_reason ?: ($req->dietitian_review_notes ?: '—'))) }}</td>
                                <td>{{ $req->cancelledBy->name ?? ($req->discontinuedBy->name ?? ($req->dietPlan?->discontinuedBy?->name ?? '—')) }}</td>
                                <td class="text-end"><a href="{{ route('diet.requests.show', $req) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-4 text-muted">No cancellations or discontinuations recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>Timestamp</th><th>Action</th><th>Actor</th><th>Details</th></tr>
                    </thead>
                    <tbody>
                        @forelse($records as $log)
                            <tr>
                                <td class="text-nowrap text-muted">{{ $log->logged_at ? \Carbon\Carbon::parse($log->logged_at)->format('M d, Y H:i') : '—' }}</td>
                                <td class="fw-semibold">{{ $log->action }}</td>
                                <td>{{ $log->user->name ?? 'System' }}</td>
                                <td>{{ $log->description }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted">No DNMS audit activity found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>
    </div>
    @if($records && $records->hasPages())
        <div class="card-footer bg-white">{{ $records->links() }}</div>
    @endif
</div>
@endsection
