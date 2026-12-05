@extends('layouts.app')
@section('title', 'Lab Request ' . $labRequest->request_no)
@section('page-title', 'Lab Request: ' . $labRequest->request_no)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.requests.index') }}">Lab Requests</a></li>
    <li class="breadcrumb-item active">{{ $labRequest->request_no }}</li>
@endsection
@section('content')
@php
    $canManageSpecimens = auth()->user()?->hasRole('med-tech')
        && (auth()->user()->hasPermission('lis.specimens.manage') || auth()->user()->hasPermission('lis.specimens.process'));
    $canEnterResults = auth()->user()?->hasRole('med-tech') && auth()->user()->hasPermission('lis.results.enter');
    $canViewSpecimenHistory = auth()->user()?->hasAnyRole(['med-tech', 'admin', 'super_admin']);
    $showSpecimenActionsCol = $canManageSpecimens || $canViewSpecimenHistory;
    $isDoctorOnly = auth()->user()?->hasRole('doctor') && ! $canViewSpecimenHistory;
    $isOpenRequest = ! in_array($labRequest->status, ['Completed', 'Cancelled'], true);
@endphp

<div class="row g-3">
    {{-- Left Column: Laboratory Request Information & Available Actions --}}
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-info-circle me-2"></i>Laboratory Request Information</span>
                @include('partials._secure_export_actions', [
                    'resourceType' => 'lab_request',
                    'resourceId'   => $labRequest->id,
                    'label'        => 'Lab Request — ' . $labRequest->request_no,
                    'printLabel'   => 'Print Lab Request',
                    'menuLabel'    => 'Lab Request Actions',
                ])
            </div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted">Request No</dt><dd class="col-7 fw-semibold font-monospace">{{ $labRequest->request_no }}</dd>
                    <dt class="col-5 text-muted">Patient</dt><dd class="col-7">{{ $labRequest->patient?->full_name ?? 'Unspecified Patient' }}</dd>
                    <dt class="col-5 text-muted">Patient No</dt><dd class="col-7 font-monospace">{{ $labRequest->patient?->patient_no ?? 'N/A' }}</dd>
                    <dt class="col-5 text-muted">Doctor</dt><dd class="col-7">{{ $labRequest->doctor?->name ?? 'Unassigned Doctor' }}</dd>
                    <dt class="col-5 text-muted">Requested Tests</dt><dd class="col-7"><span class="badge bg-info text-dark">{{ $labRequest->items->count() }} test(s)</span></dd>
                    <dt class="col-5 text-muted">Priority</dt>
                    <dd class="col-7"><span class="badge bg-{{ in_array($labRequest->priority, ['STAT', 'Emergency'], true) ? 'danger' : ($labRequest->priority === 'Urgent' ? 'warning text-dark' : 'secondary') }}">{{ $labRequest->priority }}</span></dd>
                    <dt class="col-5 text-muted">Clinical Status</dt><dd class="col-7"><span class="badge bg-{{ $labRequest->statusBadge }}">{{ $labRequest->status }}</span></dd>
                    <dt class="col-5 text-muted">Financial Status</dt>
                    <dd class="col-7">
                        <span class="badge {{ $labRequest->financial_status_badge_class }}">{{ $labRequest->financial_status ?? 'Unpaid' }}</span>
                        <span class="badge bg-light text-secondary border ms-1">{{ $labRequest->billing_mode ?? ($labRequest->patient?->patient_type ?? 'Outpatient') }}</span>
                        @if($labRequest->emergency_billing_exception)
                            <div class="mt-1"><span class="badge bg-danger-subtle text-danger border border-danger-subtle">Emergency Billing Exception</span></div>
                        @endif
                        @if($labRequest->external_billing_reference)
                            <div class="text-muted font-monospace mt-1" style="font-size: 0.72rem;">Ref: {{ $labRequest->external_billing_reference }}</div>
                        @endif
                    </dd>
                    @if((float) ($labRequest->total_amount ?? 0) > 0)
                        <dt class="col-5 text-muted">Order Charges</dt>
                        <dd class="col-7">
                            <span class="font-monospace fw-bold text-success">₱{{ number_format((float) $labRequest->total_amount, 2) }}</span>
                            @if((float) ($labRequest->surcharge_amount ?? 0) > 0)
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    Base ₱{{ number_format((float) $labRequest->subtotal_amount, 2) }} + Surcharge ₱{{ number_format((float) $labRequest->surcharge_amount, 2) }}
                                </div>
                            @endif
                        </dd>
                    @endif
                    <dt class="col-5 text-muted">Request Date</dt><dd class="col-7">{{ $labRequest->requested_at?->format('M d, Y H:i') ?? 'N/A' }}</dd>
                    @if($labRequest->clinical_notes)<dt class="col-5 text-muted">Clinical Notes</dt><dd class="col-7">{{ $labRequest->clinical_notes }}</dd>@endif
                </dl>
            </div>
        </div>

        <div class="d-flex flex-column gap-2">
            @if($labRequest->status === 'Pending' && auth()->user()?->hasRole('doctor'))
                <a href="{{ route('lab.requests.edit', $labRequest) }}" class="btn btn-outline-warning"><i class="bi bi-pencil me-1"></i>Edit Request</a>
            @endif
            <a href="{{ route('lab.requests.index') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Back to List</a>
        </div>
    </div>

    {{-- Right Column: Unified Specimens & Requested Tests Section --}}
    <div class="col-lg-8">
        <div class="card" id="specimens-section">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold">
                    <i class="bi bi-droplet-half me-2 text-primary"></i>Specimens &amp; Requested Tests
                </span>
                <span class="text-muted small">
                    {{ $activeSpecimenGroups->count() }} Active Specimen(s) &bull; {{ $labRequest->items->count() }} Requested Test(s)
                </span>
            </div>

            <div class="card-body p-0">
                {{-- Shared Single Table: Specimen ID Column + Associated Requested Tests + Specimen Actions --}}
                @if($activeSpecimenGroups->isNotEmpty() || $unassignedItems->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small" id="specimens-tests-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Specimen ID</th>
                                    <th>Requested Test</th>
                                    <th>Code</th>
                                    <th>Category</th>
                                    <th>Test Status</th>
                                    @if($showSpecimenActionsCol)
                                        <th class="text-end">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                {{-- 1. Active Specimen Groups (keyed strictly by unique specimen primary key) --}}
                                @php $renderedSpecimenIds = []; @endphp
                                @foreach($activeSpecimenGroups as $group)
                                    @php
                                        /** @var \App\Models\LabSpecimen $sp */
                                        $sp = $group['specimen'];
                                        if (isset($renderedSpecimenIds[$sp->id])) {
                                            continue;
                                        }
                                        $renderedSpecimenIds[$sp->id] = true;
                                        /** @var \Illuminate\Support\Collection $groupItems */
                                        $groupItems = $group['items']->unique('id')->values();
                                        $rowSpan = max(1, $groupItems->count());
                                        $encodableItems = ($canEnterResults && $isOpenRequest)
                                            ? $groupItems->filter(fn ($it) => ! $it->result && $it->isEligibleForTesting())->values()
                                            : collect();
                                        $isProcessingOrCompleted = in_array($sp->status, [\App\Models\LabSpecimen::STATUS_PROCESSING, \App\Models\LabSpecimen::STATUS_COMPLETED], true)
                                            || $groupItems->contains(fn ($it) => in_array($it->status, ['Processing', 'In Progress', 'Completed'], true));
                                        $canRejectInMenu = $canManageSpecimens && $sp->canReject() && $isOpenRequest && ! $isProcessingOrCompleted;
                                    @endphp

                                    @forelse($groupItems as $item)
                                        @php
                                            $hasHistory = $item->historicalSpecimenAssignments()->isNotEmpty();
                                        @endphp
                                        <tr @if($loop->first) class="border-top specimen-group-row" data-specimen-id="{{ $sp->id }}" data-specimen-no="{{ $sp->specimen_no }}" @endif>
                                            @if($loop->first)
                                                <td rowspan="{{ $rowSpan }}" class="align-top bg-light bg-opacity-50 py-2">
                                                    <div>
                                                        <span class="font-monospace fw-bold text-nowrap">{{ $sp->specimen_no }}</span>
                                                    </div>
                                                    @if($groupItems->count() > 1)
                                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">{{ $groupItems->count() }} tests</div>
                                                    @endif
                                                    @if($sp->replacedSpecimen)
                                                        <div class="mt-1">
                                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.66rem;">
                                                                Replacement for {{ $sp->replacedSpecimen->specimen_no }}
                                                            </span>
                                                        </div>
                                                    @endif
                                                </td>
                                            @endif

                                            <td class="fw-semibold">
                                                {{ $item->labTest?->name ?? 'Unknown Test' }}
                                                @if($hasHistory)
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1" style="font-size: 0.65rem;">Recollected</span>
                                                @endif
                                            </td>
                                            <td class="font-monospace text-muted">{{ $item->labTest?->code ?? '—' }}</td>
                                            <td class="text-muted">{{ $item->labTest?->category?->name ?? 'Uncategorized' }}</td>
                                            <td>
                                                <span class="badge bg-{{ $item->status === 'Completed' ? 'success' : (in_array($item->status, ['In Progress', 'Processing', 'Ready for Testing']) ? 'info' : ($item->status === 'Cancelled' ? 'danger' : 'secondary')) }}">
                                                    {{ $item->display_status }}
                                                </span>
                                            </td>

                                            @if($loop->first && $showSpecimenActionsCol)
                                                <td rowspan="{{ $rowSpan }}" class="align-top text-end py-2">
                                                    <div class="dropdown">
                                                        <button type="button"
                                                                class="btn btn-sm btn-link text-secondary p-1 lh-1 border-0"
                                                                data-bs-toggle="dropdown"
                                                                data-bs-popper-config='{"strategy":"fixed"}'
                                                                aria-expanded="false"
                                                                aria-label="Specimen actions for {{ $sp->specimen_no }}"
                                                                title="Specimen actions">
                                                            <i class="bi bi-three-dots-vertical"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
                                                            @if($canManageSpecimens && $sp->canProceedDirectlyToTesting() && $isOpenRequest)
                                                                <li>
                                                                    <form method="POST" action="{{ route('lab.specimens.proceed', $sp) }}">
                                                                        @csrf
                                                                        <input type="hidden" name="expected_lab_request_id" value="{{ $labRequest->id }}">
                                                                        <input type="hidden" name="expected_patient_id" value="{{ $labRequest->patient_id }}">
                                                                        <button type="submit" class="dropdown-item text-success fw-medium">
                                                                            <i class="bi bi-play-circle me-2"></i>Proceed to Testing
                                                                        </button>
                                                                    </form>
                                                                </li>
                                                            @endif
                                                            @foreach($encodableItems as $encItem)
                                                                <li>
                                                                    <a href="{{ route('lab.results.create') }}?item_id={{ $encItem->id }}" class="dropdown-item text-primary fw-medium">
                                                                        <i class="bi bi-journal-plus me-2"></i>{{ $encodableItems->count() === 1 ? 'Encode Result' : 'Encode: ' . ($encItem->labTest?->name ?? 'Result') }}
                                                                    </a>
                                                                </li>
                                                            @endforeach
                                                            @if($canRejectInMenu)
                                                                <li>
                                                                    <button type="button"
                                                                            class="dropdown-item text-danger req-reject-specimen-btn"
                                                                            data-bs-toggle="modal"
                                                                            data-bs-target="#rejectSpecimenFromRequestModal"
                                                                            data-specimen-no="{{ $sp->specimen_no }}"
                                                                            data-action="{{ route('lab.specimens.reject', $sp) }}"
                                                                            data-tests="{{ $sp->associated_tests_summary }}">
                                                                        <i class="bi bi-x-octagon me-2"></i>Reject
                                                                    </button>
                                                                </li>
                                                            @endif
                                                            @if($canViewSpecimenHistory)
                                                                @if($encodableItems->isNotEmpty() || $canRejectInMenu || ($canManageSpecimens && $isOpenRequest && $sp->canProceedDirectlyToTesting()))
                                                                    <li><hr class="dropdown-divider my-1"></li>
                                                                @endif
                                                                <li>
                                                                    <a href="{{ route('lab.specimens.show', $sp) }}" class="dropdown-item" title="View Specimen History">
                                                                        <i class="bi bi-clock-history me-2"></i>History
                                                                    </a>
                                                                </li>
                                                            @endif
                                                        </ul>
                                                    </div>
                                                </td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr class="border-top specimen-group-row" data-specimen-id="{{ $sp->id }}" data-specimen-no="{{ $sp->specimen_no }}">
                                            <td class="align-top bg-light bg-opacity-50 py-2">
                                                <div>
                                                    <span class="font-monospace fw-bold text-nowrap">{{ $sp->specimen_no }}</span>
                                                </div>
                                            </td>
                                            <td colspan="4" class="text-muted text-center py-2">No active requested tests currently assigned to this specimen.</td>
                                            @if($showSpecimenActionsCol)
                                                <td class="align-top text-end py-2">
                                                    <div class="dropdown">
                                                        <button type="button"
                                                                class="btn btn-sm btn-link text-secondary p-1 lh-1 border-0"
                                                                data-bs-toggle="dropdown"
                                                                data-bs-popper-config='{"strategy":"fixed"}'
                                                                aria-expanded="false"
                                                                aria-label="Specimen actions for {{ $sp->specimen_no }}"
                                                                title="Specimen actions">
                                                            <i class="bi bi-three-dots-vertical"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
                                                            @if($canManageSpecimens && $sp->canProceedDirectlyToTesting() && $isOpenRequest)
                                                                <li>
                                                                    <form method="POST" action="{{ route('lab.specimens.proceed', $sp) }}">
                                                                        @csrf
                                                                        <input type="hidden" name="expected_lab_request_id" value="{{ $labRequest->id }}">
                                                                        <input type="hidden" name="expected_patient_id" value="{{ $labRequest->patient_id }}">
                                                                        <button type="submit" class="dropdown-item text-success fw-medium">
                                                                            <i class="bi bi-play-circle me-2"></i>Proceed to Testing
                                                                        </button>
                                                                    </form>
                                                                </li>
                                                            @endif
                                                            @foreach($encodableItems as $encItem)
                                                                <li>
                                                                    <a href="{{ route('lab.results.create') }}?item_id={{ $encItem->id }}" class="dropdown-item text-primary fw-medium">
                                                                        <i class="bi bi-journal-plus me-2"></i>{{ $encodableItems->count() === 1 ? 'Encode Result' : 'Encode: ' . ($encItem->labTest?->name ?? 'Result') }}
                                                                    </a>
                                                                </li>
                                                            @endforeach
                                                            @if($canRejectInMenu)
                                                                <li>
                                                                    <button type="button"
                                                                            class="dropdown-item text-danger req-reject-specimen-btn"
                                                                            data-bs-toggle="modal"
                                                                            data-bs-target="#rejectSpecimenFromRequestModal"
                                                                            data-specimen-no="{{ $sp->specimen_no }}"
                                                                            data-action="{{ route('lab.specimens.reject', $sp) }}"
                                                                            data-tests="{{ $sp->associated_tests_summary }}">
                                                                        <i class="bi bi-x-octagon me-2"></i>Reject
                                                                    </button>
                                                                </li>
                                                            @endif
                                                            @if($canViewSpecimenHistory)
                                                                @if($encodableItems->isNotEmpty() || $canRejectInMenu || ($canManageSpecimens && $isOpenRequest && $sp->canProceedDirectlyToTesting()))
                                                                    <li><hr class="dropdown-divider my-1"></li>
                                                                @endif
                                                                <li>
                                                                    <a href="{{ route('lab.specimens.show', $sp) }}" class="dropdown-item" title="View Specimen History">
                                                                        <i class="bi bi-clock-history me-2"></i>History
                                                                    </a>
                                                                </li>
                                                            @endif
                                                        </ul>
                                                    </div>
                                                </td>
                                            @endif
                                        </tr>
                                    @endforelse
                                @endforeach

                                {{-- 2. Unassigned Requested Tests Subgroup (Tests Without an Active Specimen Assignment) --}}
                                @if($unassignedItems->isNotEmpty())
                                    @php $unassignedCount = $unassignedItems->count(); @endphp
                                    @foreach($unassignedItems as $item)
                                        <tr @if($loop->first) class="border-top" id="unassigned-tests-section" @endif>
                                            @if($loop->first)
                                                <td rowspan="{{ $unassignedCount }}" class="align-top bg-warning-subtle bg-opacity-50 py-2">
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                        <i class="bi bi-hourglass-split me-1"></i>Awaiting Specimen Assignment
                                                    </span>
                                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                                        No Specimen ID assigned
                                                    </div>
                                                </td>
                                            @endif
                                            <td class="fw-semibold">{{ $item->labTest?->name ?? 'Unknown Test' }}</td>
                                            <td class="font-monospace text-muted">{{ $item->labTest?->code ?? '—' }}</td>
                                            <td class="text-muted">{{ $item->labTest?->category?->name ?? 'Uncategorized' }}</td>
                                            <td>
                                                <span class="badge bg-secondary">{{ $item->display_status }}</span>
                                            </td>
                                            @if($loop->first && $showSpecimenActionsCol)
                                                <td rowspan="{{ $unassignedCount }}" class="align-top text-end text-muted py-2">&mdash;</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                @endif

                {{-- 3. Rejected & Historical Specimens Subgroup (Preserved for Audit Traceability, No Duplicate Live Test Rows) --}}
                @if($historicalSpecimens->isNotEmpty())
                    <div id="historical-specimens-section">
                        <div class="bg-light px-3 py-2 border-bottom small fw-semibold text-muted">
                            <i class="bi bi-clock-history me-1"></i>Rejected &amp; Historical Specimens ({{ $historicalSpecimens->count() }})
                        </div>
                        <div class="list-group list-group-flush">
                            @foreach($historicalSpecimens as $histSp)
                                <div class="list-group-item px-3 py-2 small bg-light bg-opacity-50 d-flex flex-wrap justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            @if(auth()->user()?->hasAnyRole(['med-tech', 'admin', 'super_admin']))
                                                <a href="{{ route('lab.specimens.show', $histSp) }}" class="font-monospace fw-semibold text-decoration-line-through text-danger">{{ $histSp->specimen_no }}</a>
                                            @else
                                                <span class="font-monospace fw-semibold text-decoration-line-through text-danger">{{ $histSp->specimen_no }}</span>
                                            @endif
                                            <span class="badge {{ $histSp->status_badge_class }}">{{ $histSp->status }}</span>
                                            @if($histSp->isSuperseded() && $histSp->status !== \App\Models\LabSpecimen::STATUS_REJECTED)
                                                <span class="badge bg-secondary">Superseded</span>
                                            @endif
                                            @if($histSp->replacements->isNotEmpty())
                                                <span class="text-primary" style="font-size: 0.74rem;">
                                                    Replaced by:
                                                    @foreach($histSp->replacements as $rep)
                                                        <span class="font-monospace fw-semibold">{{ $rep->specimen_no }}</span>@if(!$loop->last), @endif
                                                    @endforeach
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 0.76rem;">
                                            Specimen Type: <strong>{{ $histSp->display_specimen_type }}</strong>
                                            &bull; Historical Tests: {{ $histSp->associated_tests_summary }}
                                        </div>
                                        @if($histSp->rejection_reason)
                                            <div class="text-danger mt-1" style="font-size: 0.75rem;">
                                                <strong>Rejection Reason:</strong> {{ $histSp->rejection_reason }}
                                            </div>
                                        @endif
                                    </div>
                                    @if(auth()->user()?->hasAnyRole(['med-tech', 'admin', 'super_admin']))
                                        <a href="{{ route('lab.specimens.show', $histSp) }}" class="btn btn-xs btn-outline-secondary" style="font-size:.72rem;padding:2px 8px">
                                            History
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Empty State --}}
                @if($activeSpecimenGroups->isEmpty() && $unassignedItems->isEmpty() && $historicalSpecimens->isEmpty())
                    <div class="p-4 text-center text-muted small">
                        No specimens or requested tests found for this laboratory request.
                    </div>
                @endif
            </div>
        </div>

        {{-- Encoded / Released Laboratory Results (shown only once results exist) --}}
        @php
            $itemsWithResults = $labRequest->items->unique('id')->filter(fn ($it) => $it->result !== null);
        @endphp
        @if($itemsWithResults->isNotEmpty())
            <div class="card mt-3" id="lab-results-summary-card">
                <div class="card-header fw-semibold">
                    <i class="bi bi-clipboard2-check me-2 text-success"></i>Laboratory Results
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Test</th>
                                    <th>Value</th>
                                    <th>Status</th>
                                    @if(auth()->user()?->hasRole('med-tech'))
                                        <th class="text-end">Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($itemsWithResults as $resItem)
                                    <tr>
                                        <td class="fw-semibold">{{ $resItem->labTest?->name ?? 'Unknown Test' }}</td>
                                        <td>
                                            @if($isDoctorOnly && $resItem->result->status !== 'Released')
                                                <span class="text-muted">Pending Verification / Release</span>
                                            @else
                                                @php $resPresentation = $resItem->result->presentation(); @endphp
                                                <strong>{{ $resPresentation['display'] }}</strong>
                                                @if(! $resPresentation['format_valid'])
                                                    <i class="bi bi-exclamation-triangle-fill text-warning ms-1" title="Value does not match the Test Catalog result format — review required"></i>
                                                @endif
                                                @if($resItem->result->remarks)
                                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $resItem->result->remarks }}</div>
                                                @endif
                                            @endif
                                        </td>
                                        <td>
                                            @if($isDoctorOnly && $resItem->result->status !== 'Released')
                                                <span class="badge bg-secondary">Pending</span>
                                            @else
                                                <span class="badge bg-{{ $resItem->result->statusBadge }}">{{ $resItem->result->status }}</span>
                                            @endif
                                        </td>
                                        @if(auth()->user()?->hasRole('med-tech'))
                                            <td class="text-end">
                                                @if($resItem->result->status === 'Encoded' && auth()->user()->hasPermission('lis.results.verify'))
                                                    <form method="POST" action="{{ route('lab.results.validate', $resItem->result) }}" class="d-inline">
                                                        @csrf @method('PATCH')
                                                        <button class="btn btn-xs btn-outline-primary" style="font-size:.7rem;padding:2px 7px">Validate</button>
                                                    </form>
                                                @elseif($resItem->result->status === 'Validated' && auth()->user()->hasPermission('lis.results.release'))
                                                    <form method="POST" action="{{ route('lab.results.release', $resItem->result) }}" class="d-inline">
                                                        @csrf @method('PATCH')
                                                        <button class="btn btn-xs btn-outline-success" style="font-size:.7rem;padding:2px 7px">Release</button>
                                                    </form>
                                                @else
                                                    <span class="text-muted">&mdash;</span>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

@if($canManageSpecimens)
<div class="modal fade" id="rejectSpecimenFromRequestModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="rejectSpecimenFromRequestForm" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-danger">
                    <i class="bi bi-x-octagon-fill me-2"></i>Reject Specimen <span id="reqRejSpecLabel" class="font-monospace"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Rejecting preserves this Specimen ID and record, returns only the affected test(s) (<strong id="reqRejTestsLabel"></strong>) to <strong>Awaiting Specimen</strong>, and automatically generates a replacement Specimen ID. Unrelated specimens remain untouched.
                </p>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Rejection Reason <span class="text-danger">*</span></label>
                    <textarea name="rejection_reason" class="form-control form-control-sm" rows="3" required minlength="3" placeholder="e.g., Hemolyzed sample, clotted tube, insufficient volume, unlabeled container…"></textarea>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-danger">Confirm Rejection &amp; Generate Replacement</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const rejModal = document.getElementById('rejectSpecimenFromRequestModal');
    if (rejModal) {
        rejModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            document.getElementById('rejectSpecimenFromRequestForm').action = btn.getAttribute('data-action');
            document.getElementById('reqRejSpecLabel').textContent = btn.getAttribute('data-specimen-no') || '';
            document.getElementById('reqRejTestsLabel').textContent = btn.getAttribute('data-tests') || 'Assigned test(s)';
        });
    }
});
</script>
@endpush
@endif
@endsection
