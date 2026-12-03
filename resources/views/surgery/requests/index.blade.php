@extends('layouts.app')
@section('title', 'Surgery Requests')
@section('page-title', 'Surgery Requests')
@section('breadcrumb')
    @if(auth()->user()->hasAnyRole(['or-coordinator', 'or-staff', 'admin', 'super_admin']))
        <li class="breadcrumb-item"><a href="{{ route('surgery.dashboard') }}">Surgery (SORS)</a></li>
    @else
        <li class="breadcrumb-item"><a href="{{ route('doctor.dashboard') }}">Dashboard</a></li>
    @endif
    <li class="breadcrumb-item active">Surgery Requests</li>
@endsection

@push('styles')
    @include('surgery.partials._workspace_styles')
@endpush

@section('content')
@php
    $isSuperAdmin = auth()->user()?->hasRole('super_admin');
    $isAdmin      = auth()->user()?->hasRole('admin') && ! $isSuperAdmin;
    $pageItems    = $surgeryRequests->getCollection();
    $kpiPending   = $pageItems->whereIn('status', ['Pending', 'Returned for Clarification'])->count();
    $kpiActive    = $pageItems->whereIn('status', ['Accepted', 'Scheduled', 'In Progress'])->count();
    $kpiCancelled = $pageItems->whereIn('status', ['Cancelled', 'Rejected'])->count();
@endphp

<div class="sors-ws">
    {{-- ── 1. Top Header Bar ── --}}
    <div class="sw-top-bar">
        <div class="sw-top-left">
            <div class="sw-top-icon" aria-hidden="true">
                <i class="bi bi-file-earmark-medical-fill"></i>
            </div>
            <div>
                <h1 class="sw-top-title">Surgery Requests</h1>
                <p class="sw-top-sub">Clinical surgical procedure requests, urgency triage, and review status</p>
            </div>
        </div>

        <div class="sw-top-actions">
            @if($isSuperAdmin || $isAdmin)
                <a href="{{ route('surgery.monitoring', ['tab' => 'cancelled-requests']) }}" class="sw-btn-outline">
                    <i class="bi bi-journal-check text-primary"></i>
                    <span>Lifecycle &amp; Cancellation Audit</span>
                </a>
            @endif
            @if(auth()->user()->hasAnyRole(['or-coordinator', 'or-staff', 'admin', 'super_admin']))
                <a href="{{ route('surgery.schedules.index') }}" class="sw-btn-outline">
                    <i class="bi bi-calendar3 text-primary"></i>
                    <span>OR Schedules</span>
                </a>
            @endif
            @if(auth()->user()->hasRole('doctor'))
                <a href="{{ route('surgery.requests.create') }}" class="sw-btn-export">
                    <i class="bi bi-plus-circle"></i>
                    <span>New Request</span>
                </a>
            @endif
        </div>
    </div>

    @if($isSuperAdmin)
        <div class="sw-banner">
            <div class="d-flex align-items-center gap-2 small">
                <i class="bi bi-eye text-primary fs-5"></i>
                <span><strong>Super Admin Monitoring (Read-Only):</strong> Inspecting clinical surgery requests and cancellation history for audit oversight.</span>
            </div>
            <span class="sw-showing-pill">Read-Only</span>
        </div>
    @endif

    {{-- ── 2. Pastel Sparkline KPI Cards ── --}}
    <div class="sw-kpi-grid sw-kpi-grid-4">
        <div class="sw-kpi-card tone-blue">
            <div class="sw-kpi-icon tone-blue"><i class="bi bi-file-earmark-text-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Total Requests</div>
                <div class="sw-kpi-val">{{ number_format($surgeryRequests->total()) }}</div>
                <div class="sw-kpi-sub">Matching current filters</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10 L 110 36 L 0 36 Z" fill="rgba(37, 99, 235, 0.14)"/>
                <path d="M0 32 Q 22 24, 40 27 T 78 14 T 110 10" stroke="#2563EB" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        <div class="sw-kpi-card tone-amber">
            <div class="sw-kpi-icon tone-amber"><i class="bi bi-hourglass-split"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Pending / Clarification</div>
                <div class="sw-kpi-val">{{ number_format($kpiPending) }}</div>
                <div class="sw-kpi-sub">On current page</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10 L 110 36 L 0 36 Z" fill="rgba(217, 119, 6, 0.15)"/>
                <path d="M0 31 Q 30 26, 54 23 T 88 13 T 110 10" stroke="#D97706" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        <div class="sw-kpi-card tone-emerald">
            <div class="sw-kpi-icon tone-emerald"><i class="bi bi-check2-circle"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Accepted / Active</div>
                <div class="sw-kpi-val">{{ number_format($kpiActive) }}</div>
                <div class="sw-kpi-sub">Accepted, Scheduled, In Progress</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                <path d="M0 32 Q 25 25, 52 22 T 86 11 T 110 9 L 110 36 L 0 36 Z" fill="rgba(5, 150, 105, 0.15)"/>
                <path d="M0 32 Q 25 25, 52 22 T 86 11 T 110 9" stroke="#059669" stroke-width="1.6" fill="none"/>
            </svg>
        </div>

        <div class="sw-kpi-card tone-rose">
            <div class="sw-kpi-icon tone-rose"><i class="bi bi-x-octagon-fill"></i></div>
            <div class="sw-kpi-body">
                <div class="sw-kpi-label">Cancelled / Rejected</div>
                <div class="sw-kpi-val">{{ number_format($kpiCancelled) }}</div>
                <div class="sw-kpi-sub">Audited clinical dispositions</div>
            </div>
            <svg class="sw-kpi-wave" viewBox="0 0 110 36" fill="none" aria-hidden="true">
                <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12 L 110 36 L 0 36 Z" fill="rgba(220, 38, 38, 0.14)"/>
                <path d="M0 31 Q 26 22, 48 25 T 82 14 T 110 12" stroke="#DC2626" stroke-width="1.6" fill="none"/>
            </svg>
        </div>
    </div>

    {{-- ── 3. Master Surgery Requests Ledger Card ── --}}
    <div class="sw-card">
        <div class="sw-card-header">
            <div class="sw-card-header-left">
                <div class="sw-section-icon"><i class="bi bi-clipboard2-pulse-fill"></i></div>
                <div>
                    <h2 class="sw-card-title">Master Surgery Requests Ledger</h2>
                    <p class="sw-card-sub">Searchable clinical order queue with urgency classification and status history</p>
                </div>
            </div>
            <span class="sw-showing-pill" id="requestsShowingPill">
                Showing {{ $surgeryRequests->firstItem() ?? 0 }}–{{ $surgeryRequests->lastItem() ?? 0 }} of {{ $surgeryRequests->total() }} records
            </span>
        </div>

        <div class="sw-filter-body">
            <form method="GET" id="filter-form" class="row g-2 align-items-end">
                <div class="col-12 col-md-4 col-xl-3">
                    <label class="sw-filter-label" for="filter-search"><i class="bi bi-search me-1"></i>Search</label>
                    <div class="sw-input-wrap">
                        <i class="bi bi-search"></i>
                        <input type="text" name="search" id="filter-search" class="sw-input has-icon" placeholder="Request #, procedure, patient…" value="{{ request('search') }}" autocomplete="off">
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <label class="sw-filter-label" for="filter-status">Clinical Status</label>
                    <select name="status" id="filter-status" class="sw-select">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $s)
                            <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="sw-filter-label" for="filter-urgency">Urgency</label>
                    <select name="urgency" id="filter-urgency" class="sw-select">
                        <option value="">All Urgencies</option>
                        @foreach($urgencies as $u)
                            <option value="{{ $u }}" {{ request('urgency') === $u ? 'selected' : '' }}>{{ $u }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="sw-filter-label" for="filter-date-from">Submitted From</label>
                    <input type="date" name="date_from" id="filter-date-from" class="sw-input" value="{{ request('date_from') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="sw-filter-label" for="filter-date-to">Submitted To</label>
                    <input type="date" name="date_to" id="filter-date-to" class="sw-input" value="{{ request('date_to') }}">
                </div>
                <div class="col-12 col-xl-1 d-flex justify-content-end gap-1">
                    <button type="submit" class="btn btn-primary btn-sm d-none">Filter</button>
                    @if(request()->hasAny(['search','status','urgency','date_from','date_to']))
                        <a href="{{ route('surgery.requests.index') }}" class="sw-btn-clear" id="filter-clear">Clear</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="sw-table-scroll">
            <table class="sw-table">
                <thead>
                    <tr>
                        <th>Request No</th>
                        <th>Patient</th>
                        <th>Procedure</th>
                        <th>Urgency</th>
                        <th>Clinical Status</th>
                        <th>Ordering Doctor</th>
                        <th>Submitted / Preferred</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="surgery-requests-table-body">
                    @forelse($surgeryRequests as $sr)
                        @php
                            $urgPill = $sr->urgency === 'Emergency' ? 'sw-pill-red' : ($sr->urgency === 'Urgent' ? 'sw-pill-amber' : 'sw-pill-slate');
                            $stPill = match ($sr->status) {
                                'Completed', 'Accepted' => 'sw-pill-green',
                                'Scheduled'             => 'sw-pill-blue',
                                'In Progress'           => 'sw-pill-purple',
                                'Cancelled', 'Rejected' => 'sw-pill-red',
                                default                 => 'sw-pill-amber',
                            };
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('surgery.requests.show', $sr) }}" class="sw-txn-link">{{ $sr->request_no }}</a>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $sr->patient->last_name }}, {{ $sr->patient->first_name }}</div>
                                <div class="font-monospace" style="font-size: 0.72rem; color: var(--sw-muted);">{{ $sr->patient->patient_no }}</div>
                            </td>
                            <td class="fw-semibold" style="color: var(--sw-ink);">{{ $sr->procedure_name }}</td>
                            <td><span class="sw-pill {{ $urgPill }}">{{ $sr->urgency }}</span></td>
                            <td>
                                <span class="sw-pill {{ $stPill }}">{{ $sr->status }}</span>
                                @if($sr->status === 'Cancelled' && $sr->cancellation_reason)
                                    <div class="text-danger small mt-1" style="max-width: 240px; white-space: normal; font-size: 0.73rem;">
                                        <strong>Reason:</strong> {{ Str::limit($sr->cancellation_reason, 75) }}
                                    </div>
                                    <div style="font-size: 0.7rem; color: var(--sw-muted);">
                                        By {{ $sr->cancelledBy->name ?? ($sr->doctor->name ?? 'Doctor') }}
                                        @if($sr->cancelled_at) &bull; {{ $sr->cancelled_at->format('M d, Y h:i A') }} @endif
                                    </div>
                                @elseif($sr->cancellation_requested_at && $sr->status !== 'Cancelled')
                                    <div class="mt-1">
                                        <span class="sw-pill sw-pill-amber" style="font-size: 0.66rem;">
                                            <i class="bi bi-exclamation-triangle-fill"></i>Cancel Review Needed
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td style="color: var(--sw-ink-secondary);">{{ $sr->doctor->name }}</td>
                            <td class="text-nowrap">
                                <div class="fw-semibold">{{ $sr->requested_at?->format('M d, Y') }}</div>
                                @if($sr->requested_surgery_date)
                                    <div style="font-size: 0.72rem; color: var(--sw-muted);">
                                        Pref: {{ $sr->requested_surgery_date->format('M d, Y') }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @php
                                    $rowActions = [
                                        [
                                            'type' => 'link',
                                            'url' => route('surgery.requests.show', $sr),
                                            'title' => 'View Request Details',
                                            'icon' => 'bi-eye',
                                            'btn_class' => 'action-view',
                                            'text_class' => 'text-primary'
                                        ]
                                    ];
                                    if ($sr->status === 'Accepted' && ! $sr->hasActiveOrSchedule() && auth()->user()->hasRole('or-coordinator')) {
                                        $rowActions[] = [
                                            'type' => 'link',
                                            'url' => route('surgery.schedules.create') . '?request=' . $sr->id,
                                            'title' => 'Schedule Surgery',
                                            'icon' => 'bi-calendar-plus',
                                            'btn_class' => 'action-success',
                                            'text_class' => 'text-success'
                                        ];
                                    }
                                    if (in_array($sr->status, ['Pending', 'Returned for Clarification'], true) && auth()->user()->can('update', $sr)) {
                                        $rowActions[] = [
                                            'type' => 'link',
                                            'url' => route('surgery.requests.edit', $sr),
                                            'title' => 'Edit Request',
                                            'icon' => 'bi-pencil',
                                            'btn_class' => 'action-edit',
                                            'text_class' => 'text-success'
                                        ];
                                    }
                                    if (auth()->user()->can('cancel', $sr)) {
                                        $rowActions[] = [
                                            'type' => 'link',
                                            'url' => route('surgery.requests.show', $sr) . '#cancel-request-trigger',
                                            'title' => 'Cancel Request (Reason Required)',
                                            'icon' => 'bi-x-circle',
                                            'btn_class' => 'action-danger',
                                            'text_class' => 'text-danger'
                                        ];
                                    }
                                    $actionCount = count($rowActions);
                                    $directLimit = ($actionCount <= 3) ? $actionCount : 2;
                                @endphp
                                <div class="table-actions justify-content-end">
                                    @foreach(array_slice($rowActions, 0, $directLimit) as $act)
                                        <a href="{{ $act['url'] }}" class="table-action-btn {{ $act['btn_class'] }}" title="{{ $act['title'] }}" aria-label="{{ $act['title'] }}">
                                            <i class="bi {{ $act['icon'] }}"></i>
                                        </a>
                                    @endforeach
                                    @if($actionCount > 3)
                                        <div class="dropdown d-inline">
                                            <button class="table-action-btn dropdown-toggle no-arrow" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="More Actions" aria-label="More Actions">
                                                <i class="bi bi-three-dots"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                @foreach(array_slice($rowActions, $directLimit) as $act)
                                                    <li>
                                                        <a class="dropdown-item small" href="{{ $act['url'] }}">
                                                            <i class="bi {{ $act['icon'] }} me-2 {{ $act['text_class'] ?? '' }}"></i>{{ $act['title'] }}
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-5 text-muted">No surgery requests found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="surgery-requests-pagination-container">
            @if($surgeryRequests->hasPages())
                <div class="sw-card-footer">{{ $surgeryRequests->links() }}</div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('filter-search');
        const statusSelect = document.getElementById('filter-status');
        const urgencySelect = document.getElementById('filter-urgency');
        const dateFromInput = document.getElementById('filter-date-from');
        const dateToInput = document.getElementById('filter-date-to');
        const filterForm = document.getElementById('filter-form');
        let searchTimeout;

        function performFilter(resetPage = true) {
            if (resetPage) {
                let pageInput = filterForm.querySelector('input[name="page"]');
                if (pageInput) pageInput.value = '1';
            }
            const formData = new FormData(filterForm);
            const params = new URLSearchParams(formData);
            const newUrl = `${window.location.pathname}?${params.toString()}`;
            window.history.replaceState(null, '', newUrl);

            fetch(newUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(response => response.text())
                .then(html => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const newBody = doc.getElementById('surgery-requests-table-body');
                    const newPag  = doc.getElementById('surgery-requests-pagination-container');
                    const newPill = doc.getElementById('requestsShowingPill');
                    if (newBody) document.getElementById('surgery-requests-table-body').innerHTML = newBody.innerHTML;
                    if (newPag)  document.getElementById('surgery-requests-pagination-container').innerHTML = newPag.innerHTML;
                    if (newPill && document.getElementById('requestsShowingPill')) {
                        document.getElementById('requestsShowingPill').innerHTML = newPill.innerHTML;
                    }
                })
                .catch(err => console.error('Error filtering surgery requests:', err));
        }

        filterForm.addEventListener('submit', function (e) { e.preventDefault(); performFilter(true); });
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => performFilter(true), 280);
        });
        statusSelect.addEventListener('change', () => performFilter(true));
        urgencySelect.addEventListener('change', () => performFilter(true));
        dateFromInput?.addEventListener('change', () => performFilter(true));
        dateToInput?.addEventListener('change', () => performFilter(true));

        document.addEventListener('click', function (e) {
            const pageLink = e.target.closest('#surgery-requests-pagination-container a');
            if (pageLink) {
                e.preventDefault();
                const page = new URL(pageLink.href).searchParams.get('page');
                let pageInput = filterForm.querySelector('input[name="page"]');
                if (!pageInput) {
                    pageInput = document.createElement('input');
                    pageInput.type = 'hidden';
                    pageInput.name = 'page';
                    filterForm.appendChild(pageInput);
                }
                pageInput.value = page;
                performFilter(false);
            }
        });
    });
</script>
@endpush
@endsection
