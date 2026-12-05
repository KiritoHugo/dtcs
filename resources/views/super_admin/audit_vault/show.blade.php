@extends('layouts.app')

@section('title', 'Audit Record Detail #' . $auditLog->id)
@section('page-title', 'Super Admin — Audit Log Inspection')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('super-admin.audit-vault.index') }}">Audit Logs</a></li>
    <li class="breadcrumb-item active" aria-current="page">Record #{{ $auditLog->id }}</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 fw-bold text-dark"><i class="bi bi-file-earmark-lock text-primary me-2"></i> Immutable Audit Entry #{{ $auditLog->id }}</h6>
            <a href="{{ route('super-admin.audit-vault.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">&larr; Back to Audit Logs</a>
        </div>
        <div class="card-body small">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="text-muted fw-semibold">Timestamp</div>
                    <div class="font-monospace text-dark fw-bold">{{ $auditLog->logged_at ? $auditLog->logged_at->format('Y-m-d H:i:s T') : '—' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted fw-semibold">IP Address</div>
                    <div class="font-monospace text-dark fw-bold">{{ $auditLog->ip_address ?? '—' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted fw-semibold">Event Status / Severity</div>
                    <div class="d-flex gap-2 mt-1">
                        <span class="badge {{ $auditLog->result_badge_class }}">{{ $auditLog->result }}</span>
                        <span class="badge {{ $auditLog->severity_badge_class }}"><i class="bi {{ $auditLog->severity_icon }} me-1"></i>{{ $auditLog->severity }}</span>
                    </div>
                </div>

                <div class="col-md-4 border-top pt-3">
                    <div class="text-muted fw-semibold">Actor &amp; Type</div>
                    <div class="fw-bold text-dark">{{ $auditLog->user?->name ?? 'System Process' }}</div>
                    <div class="text-muted">{{ $auditLog->user?->email ?? 'Automated System Engine' }} · Type: <span class="badge bg-light text-dark border">{{ strtoupper($auditLog->actor_type ?? 'user') }}</span></div>
                </div>
                <div class="col-md-4 border-top pt-3">
                    <div class="text-muted fw-semibold">Role at Time of Event</div>
                    <div class="mt-1">
                        <span class="badge bg-primary-subtle text-primary border">
                            {{ $auditLog->actor_role ?: ($auditLog->user?->primaryRoleModel()?->name ?? 'System') }}
                        </span>
                    </div>
                </div>
                <div class="col-md-4 border-top pt-3">
                    <div class="text-muted fw-semibold">Module &amp; Category</div>
                    <div class="mt-1">
                        <span class="badge bg-secondary-subtle text-secondary border">{{ $auditLog->module }}</span>
                        @if($auditLog->activity_category)
                            <span class="badge bg-light text-dark border ms-1">{{ $auditLog->activity_category }}</span>
                        @endif
                    </div>
                </div>

                <div class="col-12 border-top pt-3">
                    <div class="text-muted fw-semibold">Activity / Event</div>
                    <h6 class="fw-bold text-dark mt-1 mb-2">{{ $auditLog->action }}</h6>
                    <div class="p-3 bg-light rounded border font-monospace text-dark">{{ $auditLog->description }}</div>
                </div>

                <div class="col-md-6 border-top pt-3">
                    <div class="text-muted fw-semibold">Affected Record Identifier</div>
                    <div class="font-monospace text-dark mt-1">
                        @if($auditLog->loggable_type && $auditLog->loggable_id)
                            {{ class_basename($auditLog->loggable_type) }} #{{ $auditLog->loggable_id }}
                        @else
                            <span class="text-muted">Not bound to a single record</span>
                        @endif
                    </div>
                </div>
                <div class="col-md-6 border-top pt-3">
                    <div class="text-muted fw-semibold">User Agent</div>
                    <div class="font-monospace text-muted mt-1 text-break">{{ $auditLog->user_agent ?? 'Unavailable / Console' }}</div>
                </div>

                <div class="col-md-6 border-top pt-3">
                    <div class="text-muted fw-semibold mb-1">Previous Value (Redacted)</div>
                    @if(! empty($auditLog->previous_value))
                        <pre class="p-3 bg-light rounded border mb-0" style="max-height: 220px; overflow:auto;">{{ json_encode($auditLog->previous_value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    @else
                        <div class="text-muted fst-italic">No previous value snapshot recorded for this event.</div>
                    @endif
                </div>
                <div class="col-md-6 border-top pt-3">
                    <div class="text-muted fw-semibold mb-1">New Value (Redacted)</div>
                    @if(! empty($auditLog->new_value))
                        <pre class="p-3 bg-light rounded border mb-0" style="max-height: 220px; overflow:auto;">{{ json_encode($auditLog->new_value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    @else
                        <div class="text-muted fst-italic">No new value snapshot recorded for this event.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
