@extends('layouts.app')

@section('title', 'Backup & Recovery')
@section('page-title', 'Super Admin — Backup & Recovery')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Backup &amp; Recovery</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    {{-- Header Banner & Manual Backup Controls --}}
    <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #0f766e !important;">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <h5 class="fw-bold mb-1 text-dark"><i class="bi bi-database-down me-2" style="color:#0f766e;"></i> Centralized Backup &amp; Disaster Recovery</h5>
                    <p class="text-muted small mb-0">
                        Execute encrypted database &amp; clinical-file backups via <code>mysqldump</code>, validate SHA-256 cryptographic integrity, download authorized archives, and perform confirmation-gated restorations. All operations are logged in immutable Audit Logs.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <form action="{{ route('super-admin.backup.prune') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                            <i class="bi bi-trash3 me-1"></i> Prune Expired
                        </button>
                    </form>
                </div>
            </div>

            <form action="{{ route('super-admin.backup.trigger') }}" method="POST" class="row g-2 align-items-center mt-3 pt-3 border-top small">
                @csrf
                <div class="col-auto">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="encrypt" value="1" id="bk_encrypt" checked>
                        <label class="form-check-label fw-semibold" for="bk_encrypt">Encrypt archive at rest (AES-256)</label>
                    </div>
                </div>
                <div class="col-auto ms-md-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="include_clinical_files" value="1" id="bk_files">
                        <label class="form-check-label fw-semibold" for="bk_files">
                            Include Clinical Uploads &amp; Radiology Images ({{ $clinicalStorage['total_files'] }} files, {{ $clinicalStorage['total_size_mb'] }} MB)
                        </label>
                    </div>
                </div>
                <div class="col-auto ms-auto">
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4">
                        <i class="bi bi-play-circle me-1"></i> Create Manual Backup Now
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Storage Notice & Stats --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="small fw-semibold text-muted">Total Backups</div>
                <h4 class="fw-bold mb-0 text-dark font-monospace">{{ $stats['total'] }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="small fw-semibold text-muted">Successful Archives</div>
                <h4 class="fw-bold mb-0 text-success font-monospace">{{ $stats['successful'] }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="small fw-semibold text-muted">Failed Runs</div>
                <h4 class="fw-bold mb-0 text-danger font-monospace">{{ $stats['failed'] }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="small fw-semibold text-muted">Storage Target</div>
                <div class="mt-1">
                    @if($offsiteConfigured)
                        <span class="badge bg-success-subtle text-success border border-success-subtle">External / Off-Site Disk</span>
                    @else
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Private Server Disk (Local)</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Scheduled Automatic Backup & Retention Configuration --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 fw-bold text-dark"><i class="bi bi-calendar-check me-2 text-primary"></i> Scheduled Automatic Backups &amp; Retention Policy</h6>
        </div>
        <div class="card-body small">
            <form action="{{ route('super-admin.backup.schedule') }}" method="POST" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="backup_enabled" value="1" id="sched_enabled" {{ $schedule['enabled'] ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="sched_enabled">Automatic Daily Backup</label>
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold mb-1">Daily Time (HH:MM)</label>
                    <input type="text" name="backup_time" value="{{ $schedule['time'] }}" pattern="^(?:[01]\d|2[0-3]):[0-5]\d$" class="form-control form-control-sm font-monospace" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold mb-1">Retention (Days)</label>
                    <input type="number" name="backup_retention_days" value="{{ $schedule['retention_days'] }}" min="1" max="365" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-1">Audit Reason *</label>
                    <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason for schedule update" required minlength="5">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-outline-primary w-100 rounded-pill">Save Schedule</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Backup History & Integrity Verification Table --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 fw-bold text-dark"><i class="bi bi-archive me-2 text-primary"></i> Backup History &amp; Integrity Verification</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th class="ps-3">Run ID</th>
                            <th>Trigger / Scope</th>
                            <th>Status</th>
                            <th>Archive &amp; Security</th>
                            <th>Size</th>
                            <th>Integrity</th>
                            <th>Timestamp</th>
                            <th class="pe-3 text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($backupRuns as $run)
                            <tr>
                                <td class="ps-3 font-monospace text-primary fw-bold">#{{ $run->id }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border text-capitalize">{{ $run->trigger_type }}</span>
                                    <div class="text-muted mt-1" style="font-size: 11px;">
                                        {{ $run->includes_clinical_files ? "DB + {$run->clinical_files_count} clinical files" : 'Database SQL' }}
                                    </div>
                                </td>
                                <td>
                                    @if($run->status === 'success')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Success</span>
                                    @elseif($run->status === 'running')
                                        <span class="badge bg-info-subtle text-info border border-info-subtle">Running</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Failed</span>
                                    @endif
                                </td>
                                <td>
                                    @if($run->file_path)
                                        <div class="fw-semibold text-dark font-monospace">{{ basename($run->file_path) }}</div>
                                        <div class="text-muted" style="font-size: 11px;">
                                            @if($run->is_encrypted)
                                                <span class="text-success"><i class="bi bi-lock-fill me-1"></i>AES-256 Encrypted</span>
                                            @else
                                                <span>Unencrypted SQL</span>
                                            @endif
                                            @if($run->download_count > 0)
                                                · Downloaded {{ $run->download_count }}x
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-danger">{{ $run->error_summary ?: 'No file generated' }}</span>
                                    @endif
                                </td>
                                <td class="font-monospace fw-semibold">{{ $run->formatted_size }}</td>
                                <td>
                                    @if($run->verification_status === 'verified')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">SHA-256 Verified</span>
                                    @elseif($run->verification_status === 'mismatch')
                                        <span class="badge bg-danger text-white">Checksum Mismatch</span>
                                    @elseif($run->pruned_at)
                                        <span class="badge bg-secondary-subtle text-secondary border">Pruned</span>
                                    @else
                                        <span class="text-muted">Not checked</span>
                                    @endif
                                </td>
                                <td class="font-monospace text-muted">{{ $run->created_at?->format('M d, Y H:i') ?? '—' }}</td>
                                <td class="pe-3 text-end text-nowrap">
                                    @if($run->status === 'success' && ! $run->pruned_at)
                                        <x-kebab-menu label="Backup #{{ $run->id }} Actions">
                                            <li>
                                                <form action="{{ route('super-admin.backup.verify', $run) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item" title="Verify SHA-256 checksum">
                                                        <i class="bi bi-shield-check text-secondary"></i> Verify Checksum
                                                    </button>
                                                </form>
                                            </li>
                                            <li>
                                                <a href="{{ route('super-admin.backup.download', $run) }}" class="dropdown-item" title="Download backup">
                                                    <i class="bi bi-download text-primary"></i> Download Backup
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#restoreModal-{{ $run->id }}">
                                                    <i class="bi bi-arrow-counterclockwise"></i> Restore Database
                                                </button>
                                            </li>
                                        </x-kebab-menu>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>

                            @if($run->status === 'success' && ! $run->pruned_at)
                            {{-- Confirmation-Gated Restore Modal --}}
                            <div class="modal fade" id="restoreModal-{{ $run->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form action="{{ route('super-admin.backup.restore', $run) }}" method="POST" class="modal-content">
                                        @csrf
                                        <div class="modal-header bg-danger text-white">
                                            <h6 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i> Confirm Database Restoration — Backup #{{ $run->id }}</h6>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body small">
                                            <div class="alert alert-danger py-2">
                                                <strong>Warning:</strong> Restoring overwrites active database state with snapshot <code>{{ basename((string) $run->file_path) }}</code>. SHA-256 integrity is verified before execution.
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Type Exact Confirmation Phrase: <code class="text-danger">RESTORE #{{ $run->id }}</code> *</label>
                                                <input type="text" name="confirmation_phrase" class="form-control form-control-sm font-monospace" placeholder="RESTORE #{{ $run->id }}" required>
                                            </div>
                                            <div class="mb-0">
                                                <label class="form-label fw-semibold">Mandatory Disaster Recovery Reason (min 10 chars) *</label>
                                                <textarea name="reason" class="form-control form-control-sm" rows="2" placeholder="Describe incident ticket or approved recovery justification" required minlength="10"></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-sm btn-danger">Verify &amp; Execute Restore</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            @endif
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">No database backup runs recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($backupRuns->hasPages())
                <div class="p-3 border-top">{{ $backupRuns->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Restoration History Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 fw-bold text-dark"><i class="bi bi-arrow-counterclockwise me-2 text-danger"></i> Recovery &amp; Restoration History</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th class="ps-3">Restore ID</th>
                            <th>Backup Run</th>
                            <th>Status</th>
                            <th>Checksum Valid</th>
                            <th>Confirmed By</th>
                            <th>Started</th>
                            <th class="pe-3">Reason / Outcome</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($restorations as $res)
                            <tr>
                                <td class="ps-3 font-monospace fw-bold">#{{ $res->id }}</td>
                                <td class="font-monospace">Backup #{{ $res->backup_run_id }}</td>
                                <td>
                                    <span class="badge {{ $res->status === 'completed' ? 'bg-success text-white' : ($res->status === 'blocked' ? 'bg-warning-subtle text-warning-emphasis border' : 'bg-danger text-white') }} text-uppercase">
                                        {{ $res->status }}
                                    </span>
                                </td>
                                <td>{{ $res->pre_restore_checksum_valid ? 'Verified' : 'Failed / Blocked' }}</td>
                                <td class="fw-semibold">{{ $res->confirmedBy?->name ?? '—' }}</td>
                                <td class="font-monospace text-muted">{{ $res->started_at?->format('M d, Y H:i') ?? '—' }}</td>
                                <td class="pe-3 text-muted">{{ $res->error_summary ?: $res->reason }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No database restoration attempts recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($restorations->hasPages())
                <div class="p-3 border-top">{{ $restorations->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
