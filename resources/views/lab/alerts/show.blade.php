@extends('layouts.app')
@section('title', 'Critical Alert ' . $alert->alert_no)
@section('page-title', 'Critical Alert: ' . $alert->alert_no)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lab.dashboard') }}">LIS</a></li>
    <li class="breadcrumb-item"><a href="{{ route('lab.alerts.index') }}">Critical Alerts</a></li>
    <li class="breadcrumb-item active">{{ $alert->alert_no }}</li>
@endsection

@section('content')
@php
    $user = auth()->user();
    $canVerify = $user?->hasRole('med-tech') && $user->hasPermission('lis.results.verify');
    $canNotify = $user?->hasRole('med-tech') && ($user->hasPermission('lis.alerts.manage') || $user->hasPermission('lis.results.enter'));
    $canAck    = ($user?->hasRole('doctor') && $alert->labRequest?->doctor_id === $user->id)
                 || ($user?->hasRole('med-tech') && ($user->hasPermission('lis.alerts.acknowledge') || $user->hasPermission('lis.alerts.manage')));
@endphp

<div class="row g-4">
    {{-- Left: Alert Summary --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm border-top border-danger border-3 mb-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-danger"><i class="bi bi-exclamation-octagon-fill me-2"></i>{{ $alert->alert_level }}</span>
                <span class="font-monospace fw-bold">{{ $alert->alert_no }}</span>
            </div>
            <div class="card-body">
                <dl class="row small mb-0">
                    <dt class="col-5 text-muted">Patient</dt>
                    <dd class="col-7 fw-semibold">{{ $alert->patient?->full_name ?? 'Unknown' }} ({{ $alert->patient?->patient_no }})</dd>

                    <dt class="col-5 text-muted">Lab Request</dt>
                    <dd class="col-7">
                        @if($alert->labRequest)
                            <a href="{{ route('lab.requests.show', $alert->labRequest) }}" class="font-monospace fw-semibold">{{ $alert->labRequest->request_no }}</a>
                        @else — @endif
                    </dd>

                    <dt class="col-5 text-muted">Ordering Doctor</dt>
                    <dd class="col-7">Dr. {{ $alert->labRequest?->doctor?->name ?? 'Unassigned' }}</dd>

                    <dt class="col-5 text-muted">Laboratory Test</dt>
                    <dd class="col-7 fw-semibold">{{ $alert->labTest?->name }} <span class="text-muted">({{ $alert->labTest?->code }})</span></dd>

                    <dt class="col-5 text-muted">Actual Result</dt>
                    <dd class="col-7 fw-bold text-danger fs-5 font-monospace">{{ $alert->result_value }} {{ $alert->unit }}</dd>

                    <dt class="col-5 text-muted">Critical Threshold</dt>
                    <dd class="col-7 font-monospace">{{ $alert->critical_threshold }}</dd>

                    <dt class="col-5 text-muted">Alert Detected</dt>
                    <dd class="col-7">{{ $alert->detected_at?->format('M d, Y H:i') }}</dd>

                    <dt class="col-5 text-muted">Verification Status</dt>
                    <dd class="col-7">
                        <span class="badge {{ $alert->verification_badge_class }}">{{ $alert->verification_status }}</span>
                        @if($alert->verifiedBy)
                            <div class="text-muted" style="font-size: 0.72rem;">By {{ $alert->verifiedBy->name }} · {{ $alert->verified_at?->format('M d, Y H:i') }}</div>
                        @endif
                    </dd>

                    <dt class="col-5 text-muted">Notification Status</dt>
                    <dd class="col-7">
                        <span class="badge {{ $alert->notification_badge_class }}">{{ $alert->notification_status }}</span>
                        @if($alert->notifiedBy)
                            <div class="text-muted" style="font-size: 0.72rem;">Notified by {{ $alert->notifiedBy->name }} · {{ $alert->notified_at?->format('M d, Y H:i') }}</div>
                        @endif
                        @if($alert->acknowledgedBy)
                            <div class="text-success" style="font-size: 0.72rem;">Acknowledged by {{ $alert->acknowledgedBy->name }} · {{ $alert->acknowledged_at?->format('M d, Y H:i') }}</div>
                        @endif
                    </dd>
                </dl>
            </div>
            <div class="card-footer bg-white d-flex gap-2 flex-wrap">
                <a href="{{ route('lab.alerts.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Back to Critical Alerts
                </a>
                @if($alert->labResult && ($alert->labResult->status === 'Released' || ! $user?->hasRole('doctor')))
                    <a href="{{ route('lab.results.show', $alert->labResult) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-journal-medical me-1"></i>View Lab Result
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Right: Verification, Notification, Acknowledgement & History --}}
    <div class="col-lg-7">
        {{-- Step 1: Verification --}}
        @if($canVerify && $alert->verification_status === 'Pending')
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div class="fw-bold"><i class="bi bi-shield-check text-primary me-1"></i>Verification Required</div>
                        <div class="small text-muted">Authorized verification approves the underlying lab result before clinical release.</div>
                    </div>
                    <form method="POST" action="{{ route('lab.alerts.verify', $alert) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-sm btn-primary" data-confirm="Verify critical lab result for {{ $alert->alert_no }}?">
                            <i class="bi bi-check2-circle me-1"></i>Verify Critical Result
                        </button>
                    </form>
                </div>
            </div>
        @endif

        {{-- Step 2: Record Physician Notification --}}
        @if($canNotify && $alert->notification_status !== 'Acknowledged')
            <div class="card border-0 shadow-sm mb-3" id="notify-panel">
                <div class="card-header bg-white py-3 fw-bold text-danger">
                    <i class="bi bi-telephone-outbound me-2"></i>Record Physician Notification
                </div>
                <form method="POST" action="{{ route('lab.alerts.notify', $alert) }}" class="card-body">
                    @csrf
                    <p class="small text-muted mb-3">
                        Log outreach to the ordering physician. Sending a notification marks the alert <strong>Notified</strong> — physician acknowledgement must be recorded separately.
                    </p>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Recipient Physician</label>
                            <select name="notified_recipient_id" class="form-select form-select-sm">
                                <option value="">— Ordering Physician (Dr. {{ $alert->labRequest?->doctor?->name ?? 'N/A' }}) —</option>
                                @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}" {{ $alert->labRequest?->doctor_id === $doc->id ? 'selected' : '' }}>
                                        Dr. {{ $doc->name }} ({{ $doc->department ?? 'Medical' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Notification Channel <span class="text-danger">*</span></label>
                            <select name="channel" class="form-select form-select-sm" required>
                                <option value="Phone Call">Phone Call</option>
                                <option value="Direct Verbal">Direct Verbal</option>
                                <option value="In-App Alert">In-App Alert</option>
                                <option value="Pager / SMS">Pager / SMS</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Communication Notes</label>
                            <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Time called, person reached, instructions…"></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-danger">
                        <i class="bi bi-send-exclamation me-1"></i>Record Notification
                    </button>
                </form>
            </div>
        @endif

        {{-- Step 3: Record Separate Acknowledgement --}}
        @if($canAck && $alert->notification_status !== 'Acknowledged')
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white py-3 fw-bold text-success">
                    <i class="bi bi-check2-all me-2"></i>Record Physician Acknowledgement
                </div>
                <form method="POST" action="{{ route('lab.alerts.acknowledge', $alert) }}" class="card-body">
                    @csrf
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Acknowledged By (Physician Name)</label>
                            <input type="text" name="acknowledged_by_name" class="form-control form-control-sm" value="{{ $user?->hasRole('doctor') ? $user->name : ($alert->labRequest?->doctor?->name ?? '') }}">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" name="read_back_confirmed" value="1" id="chkReadBack" checked>
                                <label class="form-check-label small" for="chkReadBack">Critical value read-back confirmed</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Acknowledgement Notes</label>
                            <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Clinical acknowledgement or follow-up action noted…"></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success">
                        <i class="bi bi-check-circle me-1"></i>Confirm Acknowledgement
                    </button>
                </form>
            </div>
        @endif

        {{-- Alert Communication & Audit Log --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-bold">
                <i class="bi bi-clock-history me-2 text-primary"></i>Alert Handling &amp; Notification History
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @forelse($alert->notifications as $entry)
                        <div class="list-group-item small py-2.5">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-{{ $entry->action_type === 'Acknowledged' ? 'success' : ($entry->action_type === 'Verified' ? 'primary' : 'info text-dark') }} me-1">
                                        {{ $entry->action_type }}
                                    </span>
                                    <strong>{{ $entry->notified_recipient_name ?: 'Clinical Staff' }}</strong>
                                    @if($entry->channel)
                                        <span class="text-muted">via {{ $entry->channel }}</span>
                                    @endif
                                    @if($entry->read_back_confirmed)
                                        <span class="badge bg-success-subtle text-success border ms-1">Read-Back Confirmed</span>
                                    @endif
                                </div>
                                <span class="text-muted">{{ $entry->recorded_at?->format('M d, Y H:i') }}</span>
                            </div>
                            <div class="text-muted mt-1">
                                Recorded by {{ $entry->recordedBy?->name ?? 'System' }}
                                @if($entry->notes) &bull; {{ $entry->notes }} @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-3 text-center text-muted small">No notification or acknowledgement entries recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
