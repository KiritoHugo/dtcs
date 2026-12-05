@extends('layouts.app')
@section('title', 'Surgery Activity Report')
@section('page-title', 'Surgery Activity Report')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('surgery.dashboard') }}">Surgery (SORS)</a></li>
    <li class="breadcrumb-item active">Surgery Activity Report</li>
@endsection

@push('styles')
    @include('surgery.partials._workspace_styles')
    <style>
        @media print {
            .print-hide, #sidebar, #topbar, nav { display: none !important; }
            .print-header { display: block !important; }
            .sors-ws .sw-card, .sors-ws .sw-kpi-card { box-shadow: none !important; }
        }
    </style>
@endpush

@section('content')
@include('reports._print-header', ['reportTitle' => 'Surgery Activity Report'])

@php
    $statuses = ['Pending', 'Accepted', 'Scheduled', 'In Progress', 'Completed', 'Cancelled'];
    $scheduledOrPending = ($summary['scheduled'] ?? 0) + ($summary['pending'] ?? 0);
@endphp

<div class="sors-ws">
    {{-- ── 1. Top Header Bar (Pharmacy Sales Records Style) ── --}}
    <div class="sw-top-bar print-hide">
        <div class="sw-top-left">
            <div class="sw-top-icon" aria-hidden="true">
                <i class="bi bi-bar-chart-line-fill"></i>
            </div>
            <div>
                <h1 class="sw-top-title">Surgery Activity Report</h1>
                <p class="sw-top-sub">Comprehensive audit of surgical requests, OR room utilization, and procedural outcomes</p>
            </div>
        </div>

        <div class="sw-top-actions">
            <div class="sw-period-pill">
                <i class="bi bi-calendar3 text-primary"></i>
                <span>{{ $from->format('M j, Y') }} – {{ $to->format('M j, Y') }}</span>
            </div>
            <a href="{{ route('reports.surgery.or-utilization', array_filter(['date_from' => request('date_from'), 'date_to' => request('date_to')])) }}" class="sw-btn-outline">
                <i class="bi bi-door-open text-primary"></i>
                <span>OR Utilization</span>
            </a>
            @include('partials._secure_export_actions', [
                'resourceType' => 'report_surgery_activity',
                'label'        => 'Surgery Activity Report',
                'printLabel'   => 'Print Report',
                'filters'      => [
                    'date_from' => request('date_from', $from->format('Y-m-d')),
                    'date_to'   => request('date_to', $to->format('Y-m-d')),
                    'status'    => request('status'),
                    'doctor_id' => request('doctor_id'),
                ],
            ])
        </div>
    </div>

    {{-- ── 2. Top 4 Pastel Sparkline KPI Scorecards ── --}}
    <div class="sw-kpi-grid sw-kpi-grid-4">
        <div class="sw-kpi-card tone-blue">
            <div class="sw-kpi-icon tone-blue"><i class="bi bi-heart-pulse-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Total Surgeries</div>
                <div class="sw-kpi-val">{{ number_format((int) ($summary['total'] ?? 0)) }}</div>
                <div class="sw-kpi-sub">Selected reporting period</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10 L 110 36 L 0 36 Z" fill="rgba(37, 99, 235, 0.14)"/>
                <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10" stroke="#2563EB" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        <div class="sw-kpi-card tone-emerald">
            <div class="sw-kpi-icon tone-emerald"><i class="bi bi-check-circle-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Completed</div>
                <div class="sw-kpi-val">{{ number_format((int) ($summary['completed'] ?? 0)) }}</div>
                <div class="sw-kpi-sub">Finished surgical procedures</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                <path d="M0 32 Q 25 25, 52 22 T 86 11 T 110 9 L 110 36 L 0 36 Z" fill="rgba(5, 150, 105, 0.15)"/>
                <path d="M0 32 Q 25 25, 52 22 T 86 11 T 110 9" stroke="#059669" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        <div class="sw-kpi-card tone-amber">
            <div class="sw-kpi-icon tone-amber"><i class="bi bi-calendar-event-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Scheduled / Pending</div>
                <div class="sw-kpi-val">{{ number_format((int) $scheduledOrPending) }}</div>
                <div class="sw-kpi-sub">Active &amp; queued requests</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10 L 110 36 L 0 36 Z" fill="rgba(217, 119, 6, 0.15)"/>
                <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10" stroke="#D97706" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        <div class="sw-kpi-card tone-rose">
            <div class="sw-kpi-icon tone-rose"><i class="bi bi-x-circle-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Cancelled</div>
                <div class="sw-kpi-val">{{ number_format((int) ($summary['cancelled'] ?? 0)) }}</div>
                <div class="sw-kpi-sub">Withdrawn / cancelled cases</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12 L 110 36 L 0 36 Z" fill="rgba(220, 38, 38, 0.14)"/>
                <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12" stroke="#DC2626" stroke-width="1.6" fill="none"/>
            </svg>
        </div>
    </div>

    {{-- ── 3. Master Surgery Activity Ledger Card (Integrated Filter Bar + Sticky Table) ── --}}
    <div class="sw-card">
        <div class="sw-card-header">
            <div class="sw-card-header-left">
                <div class="sw-section-icon"><i class="bi bi-clipboard2-data-fill"></i></div>
                <div>
                    <h2 class="sw-card-title">Surgery Requests &amp; Schedules</h2>
                    <p class="sw-card-sub">Detailed surgical activity ledger filtered by date range, status, and ordering physician</p>
                </div>
            </div>
            <span class="sw-showing-pill">
                Showing {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} of {{ $records->total() }} records
            </span>
        </div>

        <div class="sw-filter-body print-hide">
            <form method="GET" action="{{ url()->current() }}" id="reportFilters" class="row g-2 align-items-end">
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="sw-filter-label" for="repDateFrom">Date From</label>
                    <input type="date" id="repDateFrom" name="date_from" class="sw-input" value="{{ request('date_from', $from->format('Y-m-d')) }}">
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="sw-filter-label" for="repDateTo">Date To</label>
                    <input type="date" id="repDateTo" name="date_to" class="sw-input" value="{{ request('date_to', $to->format('Y-m-d')) }}">
                </div>
                <div class="col-6 col-md-2 col-xl-2">
                    <label class="sw-filter-label" for="repStatus">Status</label>
                    <select id="repStatus" name="status" class="sw-select">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $s)
                            <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                @if(!empty($doctors))
                    <div class="col-6 col-md-2 col-xl-3">
                        <label class="sw-filter-label" for="repDoctor">Ordering Doctor</label>
                        <select id="repDoctor" name="doctor_id" class="sw-select">
                            <option value="">All Doctors</option>
                            @foreach($doctors as $d)
                                <option value="{{ $d->id }}" {{ request('doctor_id') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-12 col-md-2 col-xl-3 d-flex align-items-center justify-content-end gap-2">
                    @if(request()->hasAny(['date_from', 'date_to', 'status', 'doctor_id']))
                        <a href="{{ route('reports.surgery.activity') }}" class="sw-btn-clear">Reset</a>
                    @endif
                    <button type="submit" class="sw-btn-apply">
                        <i class="bi bi-funnel"></i>
                        <span>Generate Report</span>
                    </button>
                </div>
            </form>
        </div>

        <div class="sw-table-scroll">
            <table class="sw-table">
                <thead>
                    <tr>
                        <th>Request #</th>
                        <th>Patient</th>
                        <th>Procedure</th>
                        <th>Ordering Doctor</th>
                        <th>Urgency</th>
                        <th>Operating Room</th>
                        <th>Status</th>
                        <th>Requested</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $r)
                        @php
                            $urgPill = $r->urgency === 'Emergency' ? 'sw-pill-red' : ($r->urgency === 'Urgent' ? 'sw-pill-amber' : 'sw-pill-slate');
                            $stPill  = match ($r->status) {
                                'Completed', 'Accepted' => 'sw-pill-green',
                                'Scheduled'             => 'sw-pill-blue',
                                'In Progress'           => 'sw-pill-purple',
                                'Cancelled', 'Rejected' => 'sw-pill-red',
                                default                 => 'sw-pill-amber',
                            };
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('surgery.requests.show', $r) }}" class="sw-txn-link">{{ $r->request_no }}</a>
                            </td>
                            <td class="fw-semibold">{{ $r->patient->full_name ?? '—' }}</td>
                            <td style="color: var(--sw-ink);">{{ $r->procedure_name }}</td>
                            <td style="color: var(--sw-ink-secondary);">{{ $r->doctor->name ?? '—' }}</td>
                            <td><span class="sw-pill {{ $urgPill }}">{{ $r->urgency }}</span></td>
                            <td>
                                @if($r->schedule?->operatingRoom?->name)
                                    <span class="sw-pill sw-pill-teal"><i class="bi bi-door-open"></i>{{ $r->schedule->operatingRoom->name }}</span>
                                @else
                                    <span style="color: var(--sw-muted);">—</span>
                                @endif
                            </td>
                            <td><span class="sw-pill {{ $stPill }}">{{ $r->status }}</span></td>
                            <td class="text-nowrap" style="color: var(--sw-muted);">{{ $r->requested_at?->format('M d, Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>
                                No surgery records found for the selected reporting period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($records->hasPages())
            <div class="sw-card-footer print-hide">{{ $records->links() }}</div>
        @endif
    </div>
</div>
@endsection
