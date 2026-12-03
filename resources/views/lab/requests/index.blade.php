@extends('layouts.app')
@section('title', 'Lab Requests')
@section('page-title', 'Laboratory Requests')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.dashboard') }}">LIS</a></li>
    <li class="breadcrumb-item active">Requests</li>
@endsection
@section('content')
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center">
        {{-- Search & Filters --}}
        <form class="d-flex gap-2 flex-wrap flex-grow-1" method="GET" id="filter-form">
            <input type="text" name="search" id="filter-search" class="form-control form-control-sm" placeholder="Search request no, patient…" value="{{ request('search') }}" style="max-width:220px">
            <select name="status" id="filter-status" class="form-select form-select-sm" style="max-width:140px">
                <option value="">All Statuses</option>
                @foreach($statuses as $s)<option value="{{ $s }}" {{ request('status')===$s ? 'selected':'' }}>{{ $s }}</option>@endforeach
            </select>
            <select name="specimen_status" id="filter-specimen-status" class="form-select form-select-sm" style="max-width:170px">
                <option value="">All Specimen Status</option>
                @foreach($specimenStatuses ?? [] as $sp)<option value="{{ $sp }}" {{ request('specimen_status')===$sp ? 'selected':'' }}>{{ $sp }}</option>@endforeach
            </select>
            <select name="priority" id="filter-priority" class="form-select form-select-sm" style="max-width:120px">
                <option value="">All Priorities</option>
                @foreach($priorities as $p)<option value="{{ $p }}" {{ request('priority')===$p ? 'selected':'' }}>{{ $p }}</option>@endforeach
            </select>
            <button class="btn btn-primary btn-sm d-none">Filter</button>
            @if(request()->hasAny(['search','status','specimen_status','priority']))
                <a href="{{ route('lab.requests.index') }}" class="btn btn-outline-secondary btn-sm" id="filter-clear">Clear</a>
            @endif
        </form>
        @if(auth()->user()->hasRole('doctor'))
            <a href="{{ route('lab.requests.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>New Request</a>
        @endif
        @if(auth()->user()->hasAnyRole(['med-tech', 'admin', 'super_admin']))
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#identifySpecimenModal">
                <i class="bi bi-search me-1"></i>Identify Specimen
            </button>
        @endif
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Request No</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Tests</th>
                        <th>Priority</th>
                        <th>Request Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="lab-requests-table-body">
                @forelse($labRequests as $req)
                <tr>
                    <td>
                        <a href="{{ route('lab.requests.show', $req) }}" class="fw-semibold">{{ $req->request_no }}</a>
                        @if($req->isReadyForProcessing())
                            <div><span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">Ready for Processing</span></div>
                        @endif
                    </td>
                    <td>
                        {{ $req->patient->last_name }}, {{ $req->patient->first_name }}<br>
                        <small class="text-muted">{{ $req->patient->patient_no }}</small>
                    </td>
                    <td>{{ $req->doctor->name }}</td>
                    <td><span class="badge bg-info text-dark">{{ $req->items->count() }} test(s)</span></td>
                    <td><span class="badge bg-{{ $req->priority==='STAT'?'danger':($req->priority==='Urgent'?'warning text-dark':'secondary') }}">{{ $req->priority }}</span></td>
                    <td><span class="badge bg-{{ $req->statusBadge }}">{{ $req->status }}</span></td>
                    <td><small>{{ $req->requested_at->format('M d, Y H:i') }}</small></td>
                    <td>
                        @php
                            $rowActions = [
                                [
                                    'type' => 'link',
                                    'url' => route('lab.requests.show', $req),
                                    'title' => 'View Request & Specimens',
                                    'icon' => 'bi-eye',
                                    'btn_class' => 'action-view',
                                    'text_class' => 'text-primary'
                                ],
                                [
                                    'type' => 'link',
                                    'url' => route('lab.requests.print', ['labRequest' => $req]),
                                    'title' => 'Print Request',
                                    'icon' => 'bi-printer',
                                    'btn_class' => 'action-info',
                                    'text_class' => 'text-info',
                                    'target' => '_blank'
                                ],
                            ];
                            if (auth()->user()->hasRole('med-tech') && !in_array($req->status, ['Completed', 'Cancelled'], true)) {
                                $rowActions[] = [
                                    'type' => 'link',
                                    'url' => route('lab.requests.show', $req) . '#specimens-section',
                                    'title' => 'Proceed to Testing',
                                    'icon' => 'bi-play-circle',
                                    'btn_class' => 'action-edit',
                                    'text_class' => 'text-success'
                                ];
                            }
                            if ($req->status === 'Pending' && auth()->user()->hasRole('doctor')) {
                                $rowActions[] = [
                                    'type' => 'link',
                                    'url' => route('lab.requests.edit', $req),
                                    'title' => 'Edit Request',
                                    'icon' => 'bi-pencil',
                                    'btn_class' => 'action-edit',
                                    'text_class' => 'text-success'
                                ];
                            }
                        @endphp
                        <div class="table-actions">
                            @foreach($rowActions as $act)
                                <a href="{{ $act['url'] }}" class="table-action-btn {{ $act['btn_class'] }}" title="{{ $act['title'] }}" aria-label="{{ $act['title'] }}" @if(!empty($act['target'])) target="{{ $act['target'] }}" @endif>
                                    <i class="bi {{ $act['icon'] }}"></i>
                                </a>
                            @endforeach
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">No lab requests found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div id="lab-requests-pagination-container">
        @if($labRequests->hasPages())
            <div class="card-footer">{{ $labRequests->links() }}</div>
        @endif
    </div>
</div>

@if(auth()->user()->hasAnyRole(['med-tech', 'admin', 'super_admin']))
    @include('lab.requests._identify_specimen_modal')
@endif

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('filter-search');
        const statusSelect = document.getElementById('filter-status');
        const specStatusSelect = document.getElementById('filter-specimen-status');
        const prioritySelect = document.getElementById('filter-priority');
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
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');

                document.getElementById('lab-requests-table-body').innerHTML = doc.getElementById('lab-requests-table-body').innerHTML;
                document.getElementById('lab-requests-pagination-container').innerHTML = doc.getElementById('lab-requests-pagination-container').innerHTML;

                const clearBtn = document.getElementById('filter-clear');
                const newClearBtn = doc.getElementById('filter-clear');
                if (clearBtn && !newClearBtn) {
                    clearBtn.remove();
                } else if (!clearBtn && newClearBtn) {
                    filterForm.appendChild(newClearBtn);
                    setupClearListener();
                }
            })
            .catch(err => console.error('Error filtering lab requests:', err));
        }

        function setupClearListener() {
            const clearBtn = document.getElementById('filter-clear');
            if (clearBtn) {
                clearBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    searchInput.value = '';
                    statusSelect.value = '';
                    if (specStatusSelect) specStatusSelect.value = '';
                    prioritySelect.value = '';
                    performFilter(true);
                });
            }
        }

        filterForm.addEventListener('submit', function (e) { e.preventDefault(); performFilter(true); });
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => performFilter(true), 300);
        });
        statusSelect.addEventListener('change', () => performFilter(true));
        if (specStatusSelect) specStatusSelect.addEventListener('change', () => performFilter(true));
        prioritySelect.addEventListener('change', () => performFilter(true));
        setupClearListener();

        document.addEventListener('click', function (e) {
            const pageLink = e.target.closest('#lab-requests-pagination-container a');
            if (pageLink) {
                e.preventDefault();
                const urlObj = new URL(pageLink.href);
                const page = urlObj.searchParams.get('page');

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
