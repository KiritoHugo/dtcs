@extends('layouts.app')

@section('title', 'Security Settings')
@section('page-title', 'Super Admin — Security Settings')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Security Settings</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    {{-- Header Banner --}}
    <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #0f172a !important;">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-dark"><i class="bi bi-shield-check text-primary me-2"></i> Authentication &amp; Security Policy Controls</h5>
                <p class="text-muted small mb-0">
                    Configure password complexity, failed login lockout thresholds, server-side session expiration, OTP send rate limits, and password reset throttling. Platform branding, screen-lock timer, and OTP login toggles are managed separately under <a href="{{ route('super-admin.system-settings.index') }}" class="fw-semibold">System Settings</a>.
                </p>
            </div>
        </div>
    </div>

    <form action="{{ route('super-admin.settings.update') }}" method="POST">
        @csrf
        <div class="row g-4 mb-4">
            {{-- 1. Password Complexity Policy --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="m-0 fw-bold text-dark"><i class="bi bi-key me-2 text-primary"></i> Password Policy</h6>
                    </div>
                    <div class="card-body small">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Minimum Password Length (Characters) *</label>
                            <input type="number" name="security_password_min_length" value="{{ old('security_password_min_length', $current['security.password_min_length'] ?? 8) }}" min="8" max="64" class="form-control form-control-sm" required>
                            <div class="form-text">Enforced server-side across password updates, resets, and user provisioning (8–64).</div>
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="security_password_require_mixed_case" value="1" id="sw_mixed" {{ !empty($current['security.password_require_mixed_case']) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="sw_mixed">Require Mixed Case (Uppercase &amp; Lowercase)</label>
                        </div>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="security_password_require_numbers" value="1" id="sw_num" {{ !empty($current['security.password_require_numbers']) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="sw_num">Require Numeric Digits (0–9)</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="security_password_require_symbols" value="1" id="sw_sym" {{ !empty($current['security.password_require_symbols']) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="sw_sym">Require Special Symbols (!@#$%^&amp;*)</label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Login Attempt Restrictions & Lockout --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="m-0 fw-bold text-dark"><i class="bi bi-person-lock me-2 text-danger"></i> Login Attempt &amp; Lockout Restrictions</h6>
                    </div>
                    <div class="card-body small">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Max Failed Login Attempts Before Account Lock *</label>
                            <input type="number" name="security_max_login_attempts" value="{{ old('security_max_login_attempts', $current['security.max_login_attempts'] ?? 4) }}" min="3" max="10" class="form-control form-control-sm" required>
                            <div class="form-text">Account locks automatically after reaching this many consecutive invalid password attempts (default: 4).</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Initial Progressive Cooldown (Seconds) *</label>
                            <input type="number" name="security_lockout_cooldown_seconds" value="{{ old('security_lockout_cooldown_seconds', $current['security.lockout_cooldown_seconds'] ?? 30) }}" min="10" max="600" class="form-control form-control-sm" required>
                            <div class="form-text">Temporary cooldown triggered on the second consecutive failed attempt (default: 30s).</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. Server Session Security & Password Reset Throttling --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="m-0 fw-bold text-dark"><i class="bi bi-hourglass-split me-2 text-info"></i> Session &amp; Password Reset Security</h6>
                    </div>
                    <div class="card-body small">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Server-Side Session Inactivity Expiration (Minutes)</label>
                            <input type="number" name="security_session_inactivity_minutes" value="{{ old('security_session_inactivity_minutes', $current['security.session_inactivity_minutes'] ?? '') }}" min="5" max="1440" class="form-control form-control-sm" placeholder="Leave blank to use default session lifetime">
                            <div class="form-text">Forces full server-side logout after extended idle periods (distinct from workstation screen-lock in System Settings).</div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">Password Reset Request Throttle (Seconds) *</label>
                            <input type="number" name="security_password_reset_throttle_sec" value="{{ old('security_password_reset_throttle_sec', $current['security.password_reset_throttle_sec'] ?? 60) }}" min="30" max="300" class="form-control form-control-sm" required>
                            <div class="form-text">Minimum delay between consecutive password reset emails for the same account (default: 60s).</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 4. OTP Anti-Abuse & Rate Limiting --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="m-0 fw-bold text-dark"><i class="bi bi-envelope-exclamation me-2 text-warning"></i> OTP Rate Limiting &amp; Cooldown</h6>
                    </div>
                    <div class="card-body small">
                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Resend Cooldown (s) *</label>
                                <input type="number" name="security_otp_resend_cooldown_sec" value="{{ old('security_otp_resend_cooldown_sec', $current['security.otp_resend_cooldown_sec'] ?? 60) }}" min="15" max="300" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Max OTPs Sent *</label>
                                <input type="number" name="security_otp_rate_limit_max" value="{{ old('security_otp_rate_limit_max', $current['security.otp_rate_limit_max'] ?? 5) }}" min="2" max="20" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Window (Min) *</label>
                                <input type="number" name="security_otp_rate_limit_minutes" value="{{ old('security_otp_rate_limit_minutes', $current['security.otp_rate_limit_minutes'] ?? 15) }}" min="5" max="60" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <div class="p-2 bg-light rounded text-muted">
                            <i class="bi bi-info-circle me-1 text-primary"></i> OTP policy enable/disable, expiration timer, and max verification attempts are configured in <a href="{{ route('super-admin.system-settings.index') }}">System Settings</a>.
                        </div>
                    </div>
                </div>
            </div>

            {{-- Audit Reason & Submit --}}
            <div class="col-12">
                <div class="card border-0 shadow-sm bg-light">
                    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="flex-grow-1" style="max-width: 600px;">
                            <label class="form-label fw-semibold text-danger mb-1">Mandatory Audit Reason for Security Policy Change *</label>
                            <input type="text" name="reason" class="form-control form-control-sm" placeholder="Document governance or security rationale for modifying these policies" required minlength="5">
                        </div>
                        <button type="submit" class="btn btn-primary px-4 rounded-pill">
                            <i class="bi bi-check2-circle me-1"></i> Save Security Policies
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    {{-- Security Policy Change Audit Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 fw-bold text-dark"><i class="bi bi-clock-history me-2 text-primary"></i> Security Policy Change History</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th class="ps-3">Timestamp</th>
                            <th>Changed By</th>
                            <th>Setting Key</th>
                            <th>Previous</th>
                            <th>New Value</th>
                            <th>IP</th>
                            <th class="pe-3">Reason</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($histories as $h)
                            <tr>
                                <td class="ps-3 font-monospace text-muted">{{ $h->created_at?->format('M d, Y H:i:s') ?? '—' }}</td>
                                <td class="fw-semibold">{{ $h->changedBy?->name ?? 'System' }}</td>
                                <td><span class="badge bg-secondary-subtle text-secondary font-monospace">{{ $h->setting_key }}</span></td>
                                <td class="font-monospace text-muted">{{ $h->old_value ?? 'null' }}</td>
                                <td class="font-monospace text-dark fw-bold">{{ $h->new_value ?? 'null' }}</td>
                                <td class="font-monospace text-muted">{{ $h->ip_address ?? '—' }}</td>
                                <td class="pe-3 text-muted">{{ $h->reason ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No security policy changes recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($histories->hasPages())
                <div class="p-3 border-top">{{ $histories->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
