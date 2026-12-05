@extends('layouts.app')

@section('title', 'System Settings')
@section('page-title', 'Super Admin — System Settings')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">System Settings</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    {{-- Header Banner --}}
    <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #0f766e !important;">
        <div class="card-body">
            <h5 class="fw-bold mb-1 text-dark"><i class="bi bi-sliders me-2" style="color:#0f766e;"></i> Centralized DTCS System Settings</h5>
            <p class="text-muted small mb-0">
                Database-backed platform branding, automatic session lock, OTP login policy, single-session enforcement, password reset expiration, regional display preferences, and maintenance mode. All changes are validated server-side, applied to active application behavior, and logged in Audit Logs.
            </p>
        </div>
    </div>

    <form action="{{ route('super-admin.system-settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="row g-4 mb-4">
            {{-- 1. System Branding --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="m-0 fw-bold text-dark"><i class="bi bi-palette me-2 text-primary"></i> System Branding &amp; Login Page</h6>
                    </div>
                    <div class="card-body small">
                        <div class="row g-2 mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">System Title *</label>
                                <input type="text" name="system_title" value="{{ old('system_title', $current['system.title'] ?? 'Diagnostics, Treatment & Clinical Services') }}" class="form-control form-control-sm" required maxlength="150">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Abbreviation *</label>
                                <input type="text" name="system_abbreviation" value="{{ old('system_abbreviation', $current['system.abbreviation'] ?? 'DTCS') }}" class="form-control form-control-sm font-monospace text-uppercase" required maxlength="20">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">System Description</label>
                            <textarea name="system_description" class="form-control form-control-sm" rows="2" maxlength="300">{{ old('system_description', $current['system.description'] ?? '') }}</textarea>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Login Page Heading *</label>
                                <input type="text" name="system_login_heading" value="{{ old('system_login_heading', $current['system.login_heading'] ?? 'Staff Sign In') }}" class="form-control form-control-sm" required maxlength="100">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Login Page Subtitle</label>
                                <input type="text" name="system_login_subtitle" value="{{ old('system_login_subtitle', $current['system.login_subtitle'] ?? 'Use your hospital email to continue.') }}" class="form-control form-control-sm" maxlength="200">
                            </div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">System Logo (PNG / JPG / WEBP, max 1MB)</label>
                            <input type="file" name="system_logo" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp">
                            @if(!empty($current['system.logo_path']))
                                <div class="form-text text-success"><i class="bi bi-check-circle me-1"></i>Custom logo active ({{ basename($current['system.logo_path']) }})</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Session Configuration & Other Security --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="m-0 fw-bold text-dark"><i class="bi bi-lock me-2 text-primary"></i> Session Lock &amp; Account Session Controls</h6>
                    </div>
                    <div class="card-body small">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="system_session_lock_enabled" value="1" id="sw_lock" {{ old('system_session_lock_enabled', $current['system.session_lock_enabled'] ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="sw_lock">Enable Automatic Session Lock</label>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Inactivity Lock Timer (Minutes) *</label>
                            <input type="number" name="system_session_lock_minutes" value="{{ old('system_session_lock_minutes', $current['system.session_lock_minutes'] ?? 3) }}" min="1" max="120" class="form-control form-control-sm" required>
                            <div class="form-text">Default: 3 minutes. Displays a 5-second warning prior to locking the workstation.</div>
                        </div>

                        <hr class="my-3">

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="system_single_session_enabled" value="1" id="sw_single" {{ old('system_single_session_enabled', $current['system.single_session_enabled'] ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="sw_single">Enable Single Session per Account</label>
                            <div class="form-text">Prevents concurrent logins from multiple devices by invalidating previous sessions.</div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-semibold">Password Reset Link Expiration (Minutes) *</label>
                            <input type="number" name="system_password_reset_expire_minutes" value="{{ old('system_password_reset_expire_minutes', $current['system.password_reset_expire_minutes'] ?? 5) }}" min="1" max="60" class="form-control form-control-sm" required>
                            <div class="form-text">Default: 5 minutes. Enforced dynamically by Laravel's password reset broker.</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. OTP Login Policy --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="m-0 fw-bold text-dark"><i class="bi bi-shield-lock me-2 text-success"></i> OTP Login Policy</h6>
                    </div>
                    <div class="card-body small">
                        @if(isset($otpPolicyState))
                            @if(!($otpPolicyState['env_valid'] ?? true))
                                <div class="alert alert-danger py-2 px-3 mb-3">
                                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                                    <strong>Invalid Environment Configuration:</strong>
                                    <code>OTP_LOGIN_POLICY</code> is set to an unsupported value (<code>{{ $otpPolicyState['env_policy'] ?: '(empty)' }}</code>).
                                    Login fails closed until <code>OTP_LOGIN_POLICY</code> is set to <code>every_login</code> or <code>disabled</code>.
                                </div>
                            @else
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 mb-3 rounded bg-light border">
                                    <div>
                                        <span class="text-muted">Effective Runtime Policy:</span>
                                        @if($otpPolicyState['policy'] === 'every_login')
                                            <span class="badge bg-success ms-1">OTP Required on Every Login</span>
                                        @else
                                            <span class="badge bg-warning text-dark ms-1">OTP Disabled</span>
                                        @endif
                                    </div>
                                    <span class="text-muted" style="font-size: 0.74rem;">
                                        Source:
                                        <strong>{{ $otpPolicyState['source'] === 'database' ? 'Super Admin Override (Authoritative)' : 'Environment Fallback (' . $otpPolicyState['env_policy'] . ')' }}</strong>
                                    </span>
                                </div>
                            @endif
                        @endif
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="system_otp_every_login_enabled" value="1" id="sw_otp" {{ old('system_otp_every_login_enabled', $current['system.otp_every_login_enabled'] ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="sw_otp">Require OTP Verification on Every Login (Default: Enabled)</label>
                            <div class="form-text">Requires 6-digit email OTP verification before creating an authenticated session.</div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">OTP Expiration Timer (Minutes) *</label>
                                <input type="number" name="security_otp_expires_minutes" value="{{ old('security_otp_expires_minutes', $current['security.otp_expires_minutes'] ?? 3) }}" min="1" max="30" class="form-control form-control-sm" required>
                                <div class="form-text">Default: 3 minutes.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Maximum OTP Attempts *</label>
                                <input type="number" name="system_otp_max_attempts" value="{{ old('system_otp_max_attempts', $current['system.otp_max_attempts'] ?? 5) }}" min="1" max="10" class="form-control form-control-sm" required>
                                <div class="form-text">Default: 5 attempts.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 4. General Preferences, Maintenance Mode & Notifications --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="m-0 fw-bold text-dark"><i class="bi bi-globe me-2 text-primary"></i> General Preferences, Maintenance &amp; Notifications</h6>
                    </div>
                    <div class="card-body small">
                        <div class="row g-2 mb-3">
                            <div class="col-md-5">
                                <label class="form-label fw-semibold">Default Timezone *</label>
                                <select name="system_timezone" class="form-select form-select-sm" required>
                                    @foreach($timezones as $tzKey => $tzLabel)
                                        <option value="{{ $tzKey }}" {{ old('system_timezone', $current['system.timezone'] ?? 'Asia/Manila') === $tzKey ? 'selected' : '' }}>{{ $tzLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Date Format *</label>
                                <select name="system_date_format" class="form-select form-select-sm" required>
                                    @foreach($dateFormats as $dfKey => $dfLabel)
                                        <option value="{{ $dfKey }}" {{ old('system_date_format', $current['system.date_format'] ?? 'M d, Y') === $dfKey ? 'selected' : '' }}>{{ $dfLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Time Format *</label>
                                <select name="system_time_format" class="form-select form-select-sm" required>
                                    <option value="12h" {{ old('system_time_format', $current['system.time_format'] ?? '12h') === '12h' ? 'selected' : '' }}>12-hour</option>
                                    <option value="24h" {{ old('system_time_format', $current['system.time_format'] ?? '12h') === '24h' ? 'selected' : '' }}>24-hour</option>
                                </select>
                            </div>
                        </div>

                        <div class="border rounded p-2 mb-3 bg-light">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="maintenance_enabled" value="1" id="sw_maint" {{ old('maintenance_enabled', $current['maintenance.enabled'] ?? false) ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold text-danger" for="sw_maint">Enable Maintenance Mode</label>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-8">
                                    <input type="text" name="maintenance_message" value="{{ old('maintenance_message', $current['maintenance.message'] ?? 'The hospital system is currently undergoing scheduled maintenance. Please check back shortly.') }}" class="form-control form-control-sm" placeholder="Maintenance notice" required>
                                </div>
                                <div class="col-md-4">
                                    <input type="text" name="maintenance_expected_back" value="{{ old('maintenance_expected_back', $current['maintenance.expected_back'] ?? '') }}" class="form-control form-control-sm" placeholder="Expected back (e.g. 04:00 PHT)">
                                </div>
                            </div>
                        </div>

                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="system_notifications_enabled" value="1" id="sw_notif" {{ old('system_notifications_enabled', $current['system.notifications_enabled'] ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="sw_notif">Enable System-Wide Notifications</label>
                        </div>
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="system_security_alert_notifications" value="1" id="sw_sec_notif" {{ old('system_security_alert_notifications', $current['system.security_alert_notifications'] ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="sw_sec_notif">Security &amp; Lockout Alert Notifications</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="system_monitoring_alert_notifications" value="1" id="sw_mon_notif" {{ old('system_monitoring_alert_notifications', $current['system.monitoring_alert_notifications'] ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="sw_mon_notif">Subsystem &amp; Integration Failure Notifications</label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Confirmation Gate & Save Bar --}}
            <div class="col-12">
                <div class="card border-0 shadow-sm bg-light">
                    <div class="card-body">
                        <div class="row g-3 align-items-end">
                            <div class="col-lg-5">
                                <label class="form-label fw-semibold text-danger mb-1">Mandatory Audit Reason *</label>
                                <input type="text" name="reason" value="{{ old('reason') }}" class="form-control form-control-sm" placeholder="Specify administrative reason for system configuration change" required minlength="5">
                            </div>
                            <div class="col-lg-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="confirm_security_change" value="1" id="confirm_sec_change">
                                    <label class="form-check-label small fw-semibold text-dark" for="confirm_sec_change">
                                        I confirm security-sensitive changes (disabling OTP/Session Lock/Single Session or enabling Maintenance Mode).
                                    </label>
                                </div>
                                @error('confirm_security_change')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-lg-3 text-lg-end d-flex flex-wrap justify-content-lg-end gap-2">
                                <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#resetSystemDefaultsModal">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset to Defaults
                                </button>
                                <button type="submit" class="btn btn-primary rounded-pill px-4">
                                    <i class="bi bi-check2-circle me-1"></i> Save Changes
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    {{-- Reset to Defaults Confirmation Modal --}}
    <div class="modal fade" id="resetSystemDefaultsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('super-admin.system-settings.reset') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold text-dark"><i class="bi bi-arrow-counterclockwise me-2 text-warning"></i> Confirm Reset to Default System Settings</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body small">
                    <p class="text-muted">
                        This restores DTCS System Branding text, Session Lock (Enabled, 3 min), OTP Policy (Enabled, 3 min expiry, 5 max attempts), Single Session (Enabled), Password Reset Expiration (5 min), Timezone (<code>Asia/Manila</code>), and Maintenance Mode (Disabled) to factory defaults. Every changed value is recorded in Audit Logs.
                    </p>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mandatory Audit Reason *</label>
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason for resetting system settings to defaults" required minlength="5">
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="confirm_reset" value="1" id="confirmResetDefaults" required>
                        <label class="form-check-label fw-semibold text-dark" for="confirmResetDefaults">
                            I confirm resetting system configuration back to DTCS defaults.
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-warning fw-semibold">Reset to Defaults</button>
                </div>
            </form>
        </div>
    </div>

    {{-- System Settings Change History --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 fw-bold text-dark"><i class="bi bi-clock-history me-2 text-primary"></i> System Settings Change History</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th class="ps-3">Timestamp</th>
                            <th>Changed By</th>
                            <th>Setting Key</th>
                            <th>Old Value</th>
                            <th>New Value</th>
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
                                <td class="pe-3 text-muted">{{ $h->reason ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No system setting changes recorded yet.</td>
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
