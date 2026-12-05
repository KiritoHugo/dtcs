@extends('layouts.app')

@section('title', 'Audit Logs')
@section('page-title', 'Super Admin — Audit Logs')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Audit Logs</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    {{-- Header & Immutability Notice --}}
    <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #b91c1c !important;">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-dark"><i class="bi bi-journal-check text-danger me-2"></i> Immutable System Audit Logs</h5>
                <p class="text-muted small mb-0">
                    Append-only accountability trail answering who performed each action, under which role, and when. Audit entries cannot be edited or deleted through the application interface, and secrets are automatically redacted.
                </p>
            </div>
            <div>
                <a href="{{ route('super-admin.audit-vault.export', request()->query()) }}" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                    <i class="bi bi-file-earmark-arrow-down me-1"></i> Export Filtered CSV
                </a>
            </div>
        </div>
    </div>

    {{-- Multi-Dimensional Filter Panel --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('super-admin.audit-vault.index') }}" class="row g-2 align-items-end small">
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-1">Keyword Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Action, description, user...">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-1">User / Actor</label>
                    <select name="user_id" class="form-select form-select-sm">
                        <option value="">All Users &amp; System</option>
                        <option value="system" {{ request('user_id') === 'system' ? 'selected' : '' }}>System / Automated Events</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" {{ (string) request('user_id') === (string) $u->id ? 'selected' : '' }}>
                                {{ $u->name }} ({{ $u->email }}){{ ! $u->is_active || $u->deleted_at ? ' [Inactive]' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold mb-1">Role</label>
                    <select name="role" class="form-select form-select-sm">
                        <option value="">All Roles</option>
                        @foreach($roles as $r)
                            <option value="{{ $r->slug }}" {{ request('role') === $r->slug ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold mb-1">Activity Category</label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold mb-1">Module</label>
                    <select name="module" class="form-select form-select-sm">
                        <option value="">All Modules</option>
                        @foreach($modules as $mod)
                            <option value="{{ $mod }}" {{ request('module') === $mod ? 'selected' : '' }}>{{ $mod }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold mb-1">Event Status</label>
                    <select name="result" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="SUCCESS" {{ request('result') === 'SUCCESS' ? 'selected' : '' }}>Success</option>
                        <option value="FAILED" {{ request('result') === 'FAILED' ? 'selected' : '' }}>Failed</option>
                        <option value="BLOCKED" {{ request('result') === 'BLOCKED' ? 'selected' : '' }}>Blocked</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-1">IP Address</label>
                    <input type="text" name="ip_address" value="{{ request('ip_address') }}" class="form-control form-control-sm" placeholder="e.g. 127.0.0.1">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Apply Filters</button>
                    @if(request()->hasAny(['search', 'user_id', 'role', 'category', 'module', 'severity', 'result', 'ip_address', 'date_from', 'date_to']))
                        <a href="{{ route('super-admin.audit-vault.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Audit Log Table (Exact Required Columns) --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th class="ps-3">Date &amp; Time</th>
                            <th>User</th>
                            <th>Role</th>
                            <th>Activity</th>
                            <th>Module</th>
                            <th>Description</th>
                            <th>IP Address</th>
                            <th>Status</th>
                            <th class="pe-3 text-end">Details</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($logs as $log)
                            @php
                                $roleLabel = $log->actor_role
                                    ?: ($log->user?->primaryRoleModel()?->name ?? (($log->actor_type ?? 'user') === 'system' ? 'System' : '—'));
                            @endphp
                            <tr>
                                <td class="ps-3 font-monospace text-muted text-nowrap">{{ $log->logged_at ? $log->logged_at->format('Y-m-d H:i:s') : '—' }}</td>
                                <td>
                                    @if($log->user)
                                        <div class="fw-semibold text-dark">{{ $log->user->name }}</div>
                                        <div class="text-muted" style="font-size: 11px;">{{ $log->user->email }}</div>
                                    @else
                                        <div class="fw-semibold text-secondary"><i class="bi bi-cpu me-1"></i>System</div>
                                        <div class="text-muted" style="font-size: 11px;">Automated / System Event</div>
                                    @endif
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $roleLabel }}</span></td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $log->action }}</div>
                                    @if($log->activity_category)
                                        <div class="text-muted" style="font-size: 11px;">{{ $log->activity_category }}</div>
                                    @endif
                                </td>
                                <td><span class="badge bg-secondary-subtle text-secondary border">{{ $log->module }}</span></td>
                                <td class="text-muted" style="max-width: 280px;">
                                    <div class="text-truncate" title="{{ $log->description }}">{{ $log->description }}</div>
                                </td>
                                <td class="font-monospace text-muted text-nowrap">{{ $log->ip_address ?? '—' }}</td>
                                <td><span class="badge {{ $log->result_badge_class }}">{{ ucfirst(strtolower((string) $log->result)) }}</span></td>
                                <td class="pe-3 text-end">
                                    <x-kebab-menu label="Audit Log Actions">
                                        <li>
                                            <a href="{{ route('super-admin.audit-vault.show', $log) }}" class="dropdown-item">
                                                <i class="bi bi-eye text-primary"></i> Inspect Event
                                            </a>
                                        </li>
                                    </x-kebab-menu>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    No audit log records match your current filter criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($logs->hasPages())
                <div class="p-3 border-top">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
