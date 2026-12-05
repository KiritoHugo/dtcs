@extends('layouts.app')
@php $isTrackingView = ($isTrackingView ?? (request('view') === 'tracking')); @endphp
@section('title', $isTrackingView ? 'Examination Worklist' : 'Radiology Requests')
@section('page-title', $isTrackingView ? 'Radiology Examination Worklist' : 'Radiology Requests')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('radiology.dashboard') }}">RIS</a></li>
    <li class="breadcrumb-item active">{{ $isTrackingView ? 'Examination Worklist' : 'Requests' }}</li>
@endsection
@section('content')
@if($isTrackingView)
{{-- Examination Worklist Header & Live Stage KPIs --}}
<div class="pms-top-bar">
    <div class="pms-top-left">
        <div class="pms-top-icon"><i class="bi bi-clipboard2-pulse"></i></div>
        <div>
            <h1 class="pms-top-title">Examination Worklist</h1>
            <p class="pms-top-sub">
                Process scheduled and ongoing examinations, upload and inspect imaging files, encode findings, and finalize diagnostic results.
            </p>
        </div>
    </div>
    <div class="pms-top-actions">
        <a href="{{ route('radiology.requests.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-list-task me-1"></i>All Requests
        </a>
        <a href="{{ route('radiology.results.index') }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-journal-medical me-1"></i>Radiology Results
        </a>
    </div>
</div>

@if(!empty($worklistStats))
<div class="pms-kpi-grid pms-kpi-grid-4">
    <a href="{{ route('radiology.requests.index', ['view' => 'tracking', 'status' => 'Scheduled']) }}" class="pms-kpi-card tone-blue">
        <div>
            <div class="pms-kpi-icon tone-blue"><i class="bi bi-calendar-event"></i></div>
            <div class="pms-kpi-label">Scheduled</div>
            <div class="pms-kpi-value">{{ number_format($worklistStats['scheduled'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-blue">Ready to Start <i class="bi bi-arrow-right"></i></span>
    </a>
    <a href="{{ route('radiology.requests.index', ['view' => 'tracking', 'status' => 'In Progress']) }}" class="pms-kpi-card tone-cyan">
        <div>
            <div class="pms-kpi-icon tone-cyan"><i class="bi bi-cloud-arrow-up"></i></div>
            <div class="pms-kpi-label">In Progress / Imaging</div>
            <div class="pms-kpi-value">{{ number_format($worklistStats['in_progress'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-cyan">Upload &amp; Acquire <i class="bi bi-arrow-right"></i></span>
    </a>
    <a href="{{ route('radiology.requests.index', ['view' => 'tracking', 'status' => 'Completed']) }}" class="pms-kpi-card tone-amber">
        <div>
            <div class="pms-kpi-icon tone-amber"><i class="bi bi-file-earmark-plus"></i></div>
            <div class="pms-kpi-label">Awaiting Findings</div>
            <div class="pms-kpi-value">{{ number_format($worklistStats['awaiting_findings'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-amber">Interpret &amp; Encode <i class="bi bi-arrow-right"></i></span>
    </a>
    <a href="{{ route('radiology.results.index', ['status' => 'Draft']) }}" class="pms-kpi-card tone-purple">
        <div>
            <div class="pms-kpi-icon tone-purple"><i class="bi bi-pencil-square"></i></div>
            <div class="pms-kpi-label">Drafts to Finalize</div>
            <div class="pms-kpi-value">{{ number_format($worklistStats['draft_review'] ?? 0) }}</div>
        </div>
        <span class="pms-kpi-link tone-purple">Review &amp; Approve <i class="bi bi-arrow-right"></i></span>
    </a>
</div>
@endif
@endif

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center">
        {{-- Search & Filters --}}
        <form class="d-flex gap-2 flex-wrap flex-grow-1" method="GET" id="filter-form">
            @if($isTrackingView)
                <input type="hidden" name="view" value="tracking">
            @endif
            <input type="text" name="search" id="filter-search" class="form-control form-control-sm" placeholder="Search request no, patient…" value="{{ request('search') }}" style="max-width:220px">
            <select name="status" id="filter-status" class="form-select form-select-sm" style="max-width:140px">
                <option value="">{{ $isTrackingView ? 'Active Worklist' : 'All Statuses' }}</option>
                @foreach($statuses as $s)<option value="{{ $s }}" {{ request('status')===$s ? 'selected':'' }}>{{ $s }}</option>@endforeach
            </select>
            <select name="modality" id="filter-modality" class="form-select form-select-sm" style="max-width:140px">
                <option value="">All Modalities</option>
                @foreach($modalities as $m)<option value="{{ $m }}" {{ request('modality')===$m ? 'selected':'' }}>{{ $m }}</option>@endforeach
            </select>
            <button class="btn btn-primary btn-sm d-none">Filter</button>
            @if(request()->hasAny(['search','status','modality']))
                <a href="{{ route('radiology.requests.index', $isTrackingView ? ['view' => 'tracking'] : []) }}" class="btn btn-outline-secondary btn-sm" id="filter-clear">Clear</a>
            @endif
        </form>
        @if(auth()->user()->hasRole('doctor'))
            <a href="{{ route('radiology.requests.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>New Request</a>
        @endif
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Request No</th><th>Patient</th><th>Doctor</th>
                        <th>Modality</th><th>Body Part</th><th>Priority</th>
                        <th>Status</th>
                        @if($isTrackingView)
                            <th>Imaging Files</th>
                            <th>Interpretation</th>
                        @else
                            <th>Date</th>
                        @endif
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="rad-requests-table-body">
                @forelse($radiologyRequests as $req)
                @php
                    $showUrl = route('radiology.requests.show', $isTrackingView ? [$req, 'from' => 'worklist'] : $req);
                    $scanCount = $req->images->count();
                @endphp
                <tr>
                    <td><a href="{{ $showUrl }}" class="fw-semibold">{{ $req->request_no }}</a></td>
                    <td>
                        {{ $req->patient->last_name }}, {{ $req->patient->first_name }}<br>
                        <small class="text-muted">{{ $req->patient->patient_no }}</small>
                    </td>
                    <td>{{ $req->doctor->name }}</td>
                    <td class="fw-semibold text-secondary">{{ $req->modality }}</td>
                    <td>{{ $req->body_part }}</td>
                    <td><span class="badge bg-{{ $req->priority==='STAT'?'danger':($req->priority==='Urgent'?'warning text-dark':'secondary') }}">{{ $req->priority }}</span></td>
                    <td><span class="badge bg-{{ $req->statusBadge }}">{{ $req->status }}</span></td>
                    @if($isTrackingView)
                        <td>
                            <a href="{{ $showUrl }}#{{ in_array($req->status, ['Scheduled', 'In Progress']) && auth()->user()->can('uploadImage', $req) && $scanCount === 0 ? 'imaging-upload-section' : 'imaging-files-section' }}"
                               class="badge text-decoration-none {{ $scanCount > 0 ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-light text-muted border' }}">
                                <i class="bi bi-images me-1"></i>{{ $scanCount }} {{ $scanCount === 1 ? 'file' : 'files' }}
                            </a>
                        </td>
                        <td>
                            @if($req->report)
                                <span class="badge bg-{{ $req->report->statusBadge }}">{{ $req->report->status }}</span>
                            @elseif($req->status === 'Completed')
                                <span class="badge bg-warning-subtle text-warning-emphasis border">Ready for Findings</span>
                            @else
                                <span class="text-muted small">Pending Exam</span>
                            @endif
                        </td>
                    @else
                        <td><small>{{ $req->requested_at->format('M d, Y H:i') }}</small></td>
                    @endif
                    <td>
                        @php
                            $rowActions = [
                                [
                                    'type' => 'link',
                                    'url' => $showUrl,
                                    'title' => $isTrackingView ? 'Open Examination Workspace' : 'View Request Details',
                                    'icon' => 'bi-eye',
                                    'btn_class' => 'action-view',
                                    'text_class' => 'text-primary'
                                ]
                            ];
                            if ($isTrackingView && in_array($req->status, ['Scheduled', 'In Progress']) && auth()->user()->can('uploadImage', $req)) {
                                $rowActions[] = [
                                    'type' => 'link',
                                    'url' => $showUrl . '#imaging-upload-section',
                                    'title' => 'Upload / View Imaging Files',
                                    'icon' => 'bi-cloud-arrow-up',
                                    'btn_class' => 'action-info',
                                    'text_class' => 'text-info'
                                ];
                            }
                            if ($req->status === 'Pending' && auth()->user()->can('schedule', $req)) {
                                $rowActions[] = [
                                    'type' => 'form',
                                    'url' => route('radiology.requests.schedule', $req),
                                    'method' => 'PATCH',
                                    'title' => 'Schedule Examination',
                                    'icon' => 'bi-calendar-event',
                                    'btn_class' => 'action-success',
                                    'text_class' => 'text-success'
                                ];
                            } elseif ($req->status === 'Scheduled' && auth()->user()->can('start', $req)) {
                                $rowActions[] = [
                                    'type' => 'form',
                                    'url' => route('radiology.requests.start', $req),
                                    'method' => 'PATCH',
                                    'title' => 'Start Examination',
                                    'icon' => 'bi-play-circle',
                                    'btn_class' => 'action-view',
                                    'text_class' => 'text-primary'
                                ];
                            } elseif (in_array($req->status, ['Scheduled', 'In Progress']) && auth()->user()->can('complete', $req)) {
                                $rowActions[] = [
                                    'type' => 'form',
                                    'url' => route('radiology.requests.complete', $req),
                                    'method' => 'PATCH',
                                    'title' => 'Complete Examination',
                                    'icon' => 'bi-check-circle',
                                    'btn_class' => 'action-info',
                                    'text_class' => 'text-info',
                                    'confirm' => 'Mark this examination as completed and ready for diagnostic reporting?'
                                ];
                            } elseif ($req->status === 'Completed' && auth()->user()->can('create', \App\Models\RadiologyReport::class) && !$req->report) {
                                $rowActions[] = [
                                    'type' => 'link',
                                    'url' => route('radiology.reports.create') . '?radiology_request_id=' . $req->id,
                                    'title' => 'Encode Examination Findings',
                                    'icon' => 'bi-journal-medical',
                                    'btn_class' => 'action-success',
                                    'text_class' => 'text-success'
                                ];
                            } elseif ($req->report && auth()->user()->can('view', $req->report)) {
                                $rowActions[] = [
                                    'type' => 'link',
                                    'url' => route('radiology.reports.show', $req->report),
                                    'title' => $req->report->status === 'Draft' ? 'Review / Finalize Result' : 'View Diagnostic Report',
                                    'icon' => 'bi-file-earmark-medical',
                                    'btn_class' => 'action-info',
                                    'text_class' => 'text-info'
                                ];
                            }

                            if ($req->status === 'Pending' && auth()->user()->hasRole('doctor')) {
                                $rowActions[] = [
                                    'type' => 'link',
                                    'url' => route('radiology.requests.edit', $req),
                                    'title' => 'Edit Request',
                                    'icon' => 'bi-pencil',
                                    'btn_class' => 'action-edit',
                                    'text_class' => 'text-success'
                                ];
                            }

                        @endphp
                        <x-kebab-menu label="Actions for {{ $req->request_no }}">
                            @foreach($rowActions as $act)
                                <li>
                                    @if($act['type'] === 'link')
                                        <a class="dropdown-item" href="{{ $act['url'] }}">
                                            <i class="bi {{ $act['icon'] }} {{ $act['text_class'] ?? '' }}"></i>{{ $act['title'] }}
                                        </a>
                                    @elseif($act['type'] === 'form')
                                        <form action="{{ $act['url'] }}" method="POST">
                                            @csrf
                                            @method($act['method'] ?? 'POST')
                                            <button type="submit" class="dropdown-item {{ $act['text_class'] ?? '' }}" @if(!empty($act['confirm'])) data-confirm="{{ $act['confirm'] }}" @endif>
                                                <i class="bi {{ $act['icon'] }}"></i>{{ $act['title'] }}
                                            </button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                            @include('partials._secure_export_menu_items', [
                                'resourceType' => 'radiology_request',
                                'resourceId'   => $req->id,
                                'label'        => 'Radiology Request — ' . $req->request_no,
                                'divider'      => true,
                            ])
                        </x-kebab-menu>
                    </td>
                </tr>
                @empty
                <tr><td colspan="{{ $isTrackingView ? 10 : 9 }}" class="text-center py-4 text-muted">{{ $isTrackingView ? 'No active examinations in the worklist.' : 'No radiology requests found.' }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div id="rad-requests-pagination-container">
        @if($radiologyRequests->hasPages())
            <div class="card-footer">{{ $radiologyRequests->links() }}</div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('filter-search');
        const statusSelect = document.getElementById('filter-status');
        const modalitySelect = document.getElementById('filter-modality');
        const filterForm = document.getElementById('filter-form');
        
        let searchTimeout;

        function performFilter(resetPage = true) {
            if (resetPage) {
                let pageInput = filterForm.querySelector('input[name="page"]');
                if (pageInput) {
                    pageInput.value = '1';
                }
            }
            const formData = new FormData(filterForm);
            const params = new URLSearchParams(formData);
            const newUrl = `${window.location.pathname}?${params.toString()}`;
            
            window.history.replaceState(null, '', newUrl);

            fetch(newUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                
                document.getElementById('rad-requests-table-body').innerHTML = doc.getElementById('rad-requests-table-body').innerHTML;
                document.getElementById('rad-requests-pagination-container').innerHTML = doc.getElementById('rad-requests-pagination-container').innerHTML;
                
                // Keep Clear button in sync if present
                const clearBtn = document.getElementById('filter-clear');
                const newClearBtn = doc.getElementById('filter-clear');
                if (clearBtn && !newClearBtn) {
                    clearBtn.remove();
                } else if (!clearBtn && newClearBtn) {
                    filterForm.appendChild(newClearBtn);
                    setupClearListener();
                }
            })
            .catch(err => console.error('Error filtering radiology requests:', err));
        }

        function setupClearListener() {
            const clearBtn = document.getElementById('filter-clear');
            if (clearBtn) {
                clearBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    searchInput.value = '';
                    statusSelect.value = '';
                    modalitySelect.value = '';
                    performFilter(true);
                });
            }
        }

        filterForm.addEventListener('submit', function (e) {
            e.preventDefault();
            performFilter(true);
        });

        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => performFilter(true), 300);
        });

        statusSelect.addEventListener('change', () => performFilter(true));
        modalitySelect.addEventListener('change', () => performFilter(true));
        setupClearListener();

        // Intercept pagination clicks dynamically
        document.addEventListener('click', function (e) {
            const pageLink = e.target.closest('#rad-requests-pagination-container a');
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
