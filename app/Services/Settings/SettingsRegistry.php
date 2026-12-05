<?php

namespace App\Services\Settings;

class SettingsRegistry
{
    public const SCOPE_SUPER_ADMIN = 'super_admin';
    public const SCOPE_ADMIN       = 'admin';

    /**
     * Settings definitions catalogue.
     */
    public static function definitions(): array
    {
        return [
            // ── Super Admin Scope: Security Settings ─────────────────────────
            'security.password_min_length' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'integer',
                'default'     => 8,
                'rules'       => ['required', 'integer', 'min:8', 'max:64'],
                'label'       => 'Minimum Password Length',
                'description' => 'Minimum character length required for all user passwords (8 to 64).',
            ],
            'security.password_require_mixed_case' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'boolean',
                'default'     => false,
                'rules'       => ['required', 'boolean'],
                'label'       => 'Require Mixed Case',
                'description' => 'Enforce at least one uppercase and one lowercase letter.',
            ],
            'security.password_require_numbers' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'boolean',
                'default'     => false,
                'rules'       => ['required', 'boolean'],
                'label'       => 'Require Numbers',
                'description' => 'Enforce at least one numeric digit (0-9).',
            ],
            'security.password_require_symbols' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'boolean',
                'default'     => false,
                'rules'       => ['required', 'boolean'],
                'label'       => 'Require Special Symbols',
                'description' => 'Enforce at least one special character / symbol.',
            ],
            'security.session_inactivity_minutes' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'integer_nullable',
                'default'     => null,
                'rules'       => ['nullable', 'integer', 'min:5', 'max:1440'],
                'label'       => 'Server Session Inactivity Timeout (Minutes)',
                'description' => 'Server-side inactivity expiration in minutes (leave blank to rely on standard session lifetime).',
            ],
            'security.max_login_attempts' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'integer',
                'default'     => 4,
                'rules'       => ['required', 'integer', 'min:3', 'max:10'],
                'label'       => 'Maximum Failed Login Attempts Before Lockout',
                'description' => 'Number of consecutive failed password logins before account lock (default: 4).',
            ],
            'security.lockout_cooldown_seconds' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'integer',
                'default'     => 30,
                'rules'       => ['required', 'integer', 'min:10', 'max:600'],
                'label'       => 'Initial Login Cooldown Duration (Seconds)',
                'description' => 'Temporary cooldown applied after repeated failed login attempts (default: 30s).',
            ],
            'security.otp_expires_minutes' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'integer_nullable',
                'default'     => 3,
                'rules'       => ['nullable', 'integer', 'min:1', 'max:30'],
                'label'       => 'Email OTP Expiration (Minutes)',
                'description' => 'Lifespan of two-factor verification codes sent via email (default: 3 minutes).',
            ],
            'security.otp_resend_cooldown_sec' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'integer',
                'default'     => 60,
                'rules'       => ['required', 'integer', 'min:15', 'max:300'],
                'label'       => 'OTP Resend Cooldown (Seconds)',
                'description' => 'Minimum wait time between OTP resend requests (default: 60s).',
            ],
            'security.otp_rate_limit_max' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'integer',
                'default'     => 5,
                'rules'       => ['required', 'integer', 'min:2', 'max:20'],
                'label'       => 'OTP Send Rate Limit (Max Codes)',
                'description' => 'Maximum OTP emails issued per user within the rate-limit window.',
            ],
            'security.otp_rate_limit_minutes' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'integer',
                'default'     => 15,
                'rules'       => ['required', 'integer', 'min:5', 'max:60'],
                'label'       => 'OTP Rate Limit Window (Minutes)',
                'description' => 'Rolling window in minutes for OTP send rate limiting.',
            ],
            'security.password_reset_throttle_sec' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'integer',
                'default'     => 60,
                'rules'       => ['required', 'integer', 'min:30', 'max:300'],
                'label'       => 'Password Reset Request Throttle (Seconds)',
                'description' => 'Minimum seconds between consecutive password reset emails per account.',
            ],

            // ── Super Admin Scope: Centralized System Settings ───────────────
            'system.title' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'string',
                'default'     => 'Diagnostics, Treatment & Clinical Services',
                'rules'       => ['required', 'string', 'max:150'],
                'label'       => 'System Title',
                'description' => 'Primary DTCS platform title displayed across browser tabs and headers.',
            ],
            'system.abbreviation' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'string',
                'default'     => 'DTCS',
                'rules'       => ['required', 'string', 'max:20'],
                'label'       => 'System Abbreviation',
                'description' => 'Short identifier shown in compact navigation and titles (e.g., DTCS).',
            ],
            'system.description' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'string_nullable',
                'default'     => 'Hospital Information Management System — Diagnostics, Treatment & Clinical Services',
                'rules'       => ['nullable', 'string', 'max:300'],
                'label'       => 'System Description',
                'description' => 'Platform description shown on authentication and administrative pages.',
            ],
            'system.logo_path' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'string_nullable',
                'default'     => null,
                'rules'       => ['nullable', 'string', 'max:255'],
                'label'       => 'System Logo Storage Path',
                'description' => 'Protected storage path to the active DTCS platform logo.',
            ],
            'system.login_heading' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'string',
                'default'     => 'Staff Sign In',
                'rules'       => ['required', 'string', 'max:100'],
                'label'       => 'Login Page Heading',
                'description' => 'Primary heading shown on the DTCS authentication card.',
            ],
            'system.login_subtitle' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'string_nullable',
                'default'     => 'Use your hospital email to continue.',
                'rules'       => ['nullable', 'string', 'max:200'],
                'label'       => 'Login Page Subtitle',
                'description' => 'Helper subtitle displayed beneath the login heading.',
            ],
            'system.session_lock_enabled' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'boolean',
                'default'     => true,
                'rules'       => ['required', 'boolean'],
                'label'       => 'Automatic Session Lock',
                'description' => 'Automatically lock idle workstations and require password re-verification.',
            ],
            'system.session_lock_minutes' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'integer',
                'default'     => 3,
                'rules'       => ['required', 'integer', 'min:1', 'max:120'],
                'label'       => 'Inactivity Lock Timer (Minutes)',
                'description' => 'Minutes of inactivity before automatic screen lock engages (default: 3 minutes).',
            ],
            'system.otp_every_login_enabled' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'boolean',
                'default'     => true,
                'rules'       => ['required', 'boolean'],
                'label'       => 'OTP on Every Login',
                'description' => 'Require email One-Time Password verification on every login (default: Enabled).',
            ],
            'system.otp_max_attempts' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'integer',
                'default'     => 5,
                'rules'       => ['required', 'integer', 'min:1', 'max:10'],
                'label'       => 'Maximum OTP Attempts',
                'description' => 'Maximum failed OTP verification attempts before invalidating the code (default: 5).',
            ],
            'system.single_session_enabled' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'boolean',
                'default'     => true,
                'rules'       => ['required', 'boolean'],
                'label'       => 'Single Session per Account',
                'description' => 'Allow only one active session per account at a time; newer logins replace older sessions.',
            ],
            'system.password_reset_expire_minutes' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'integer',
                'default'     => 5,
                'rules'       => ['required', 'integer', 'min:1', 'max:60'],
                'label'       => 'Password Reset Link Expiration (Minutes)',
                'description' => 'Lifespan of password reset links in minutes (default: 5 minutes).',
            ],
            'system.timezone' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'string',
                'default'     => 'Asia/Manila',
                'rules'       => ['required', 'timezone'],
                'label'       => 'Default Timezone',
                'description' => 'System-wide operational timezone (default: Asia/Manila).',
            ],
            'system.date_format' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'string',
                'default'     => 'M d, Y',
                'rules'       => ['required', \Illuminate\Validation\Rule::in(['M d, Y', 'Y-m-d', 'd/m/Y', 'm/d/Y'])],
                'label'       => 'Date Display Format',
                'description' => 'Standard date format across DTCS interfaces.',
            ],
            'system.time_format' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'string',
                'default'     => '12h',
                'rules'       => ['required', 'in:12h,24h'],
                'label'       => 'Time Display Format',
                'description' => '12-hour (AM/PM) or 24-hour clock format.',
            ],
            'system.notifications_enabled' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'boolean',
                'default'     => true,
                'rules'       => ['required', 'boolean'],
                'label'       => 'System-Wide Notifications',
                'description' => 'Enable platform-wide operational notifications.',
            ],
            'system.security_alert_notifications' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'boolean',
                'default'     => true,
                'rules'       => ['required', 'boolean'],
                'label'       => 'Security Alert Notifications',
                'description' => 'Notify Super Administrators on critical security and lockout events.',
            ],
            'system.monitoring_alert_notifications' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'boolean',
                'default'     => true,
                'rules'       => ['required', 'boolean'],
                'label'       => 'Subsystem & Integration Failure Alerts',
                'description' => 'Surface alerts when subsystem health or integration probes detect failures.',
            ],
            'maintenance.enabled' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'boolean',
                'default'     => false,
                'rules'       => ['required', 'boolean'],
                'label'       => 'Maintenance Mode',
                'description' => 'When active, only Super Administrators can access the system; others see a maintenance page.',
            ],
            'maintenance.message' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'string',
                'default'     => 'The hospital system is currently undergoing scheduled maintenance. Please check back shortly.',
                'rules'       => ['required', 'string', 'max:500'],
                'label'       => 'Maintenance Notice Message',
                'description' => 'Message displayed to staff and users during maintenance.',
            ],
            'maintenance.expected_back' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'string_nullable',
                'default'     => null,
                'rules'       => ['nullable', 'string', 'max:100'],
                'label'       => 'Expected Completion Time',
                'description' => 'Estimated time when maintenance will conclude.',
            ],
            'backup.enabled' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'boolean',
                'default'     => false,
                'rules'       => ['required', 'boolean'],
                'label'       => 'Automatic Daily Backup',
                'description' => 'Enable scheduled daily database backup job.',
            ],
            'backup.time' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'string',
                'default'     => '02:00',
                'rules'       => ['required', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
                'label'       => 'Scheduled Backup Time (HH:MM)',
                'description' => '24-hour server time for daily backup execution.',
            ],
            'backup.retention_days' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'integer',
                'default'     => 30,
                'rules'       => ['required', 'integer', 'min:1', 'max:365'],
                'label'       => 'Backup Retention (Days)',
                'description' => 'Number of days to preserve backup files before pruning (at least 3 latest backups are always retained).',
            ],
            'governance.admin_assignable_roles' => [
                'scope'       => self::SCOPE_SUPER_ADMIN,
                'type'        => 'array',
                'default'     => ['med-tech', 'radiology', 'pharmacist', 'dietitian', 'or-coordinator'],
                'rules'       => ['required', 'array'],
                'label'       => 'Admin-Assignable Staff Roles',
                'description' => 'Role slugs that ordinary Administrators are permitted to create and assign.',
            ],

            // ── Admin Scope: Hospital Operations & Branding ─────────────────
            'hospital.name' => [
                'scope'       => self::SCOPE_ADMIN,
                'type'        => 'string',
                'default'     => 'Diagnostic, Treatment & Clinical Services',
                'rules'       => ['required', 'string', 'max:150'],
                'label'       => 'Hospital / Facility Name',
                'description' => 'Official name printed on reports, prescriptions, and official documents.',
            ],
            'hospital.tagline' => [
                'scope'       => self::SCOPE_ADMIN,
                'type'        => 'string_nullable',
                'default'     => 'Hospital Information Management System (HIMS)',
                'rules'       => ['nullable', 'string', 'max:200'],
                'label'       => 'Hospital Tagline / Subtitle',
                'description' => 'Secondary header or organizational description.',
            ],
            'hospital.address' => [
                'scope'       => self::SCOPE_ADMIN,
                'type'        => 'string_nullable',
                'default'     => 'General Santos City, Philippines',
                'rules'       => ['nullable', 'string', 'max:300'],
                'label'       => 'Physical Address',
                'description' => 'Facility location printed on formal outputs.',
            ],
            'hospital.phone' => [
                'scope'       => self::SCOPE_ADMIN,
                'type'        => 'string_nullable',
                'default'     => '+63 (083) 552-0000',
                'rules'       => ['nullable', 'string', 'max:50'],
                'label'       => 'Contact Telephone Number',
                'description' => 'Primary switchboard or emergency hotline number.',
            ],
            'hospital.email' => [
                'scope'       => self::SCOPE_ADMIN,
                'type'        => 'string_nullable',
                'default'     => 'contact@dtcs-hims.ph',
                'rules'       => ['nullable', 'email', 'max:100'],
                'label'       => 'Contact Email Address',
                'description' => 'Official facility email address.',
            ],
            'hospital.registration_no' => [
                'scope'       => self::SCOPE_ADMIN,
                'type'        => 'string_nullable',
                'default'     => 'DOH-LIC-2026-0042',
                'rules'       => ['nullable', 'string', 'max:100'],
                'label'       => 'Regulatory License / Accreditation No.',
                'description' => 'Department of Health license or accreditation reference.',
            ],
            'hospital.logo_path' => [
                'scope'       => self::SCOPE_ADMIN,
                'type'        => 'string_nullable',
                'default'     => null,
                'rules'       => ['nullable', 'string', 'max:255'],
                'label'       => 'Hospital Logo Storage Path',
                'description' => 'Relative path to official facility logo on protected storage.',
            ],
            'hours.weekly' => [
                'scope'       => self::SCOPE_ADMIN,
                'type'        => 'array',
                'default'     => [
                    'monday'    => ['open' => '08:00', 'close' => '17:00', 'closed' => false],
                    'tuesday'   => ['open' => '08:00', 'close' => '17:00', 'closed' => false],
                    'wednesday' => ['open' => '08:00', 'close' => '17:00', 'closed' => false],
                    'thursday'  => ['open' => '08:00', 'close' => '17:00', 'closed' => false],
                    'friday'    => ['open' => '08:00', 'close' => '17:00', 'closed' => false],
                    'saturday'  => ['open' => '08:00', 'close' => '12:00', 'closed' => false],
                    'sunday'    => ['open' => null,    'close' => null,    'closed' => true],
                ],
                'rules'       => ['required', 'array'],
                'label'       => 'Standard Weekly Operating Hours',
                'description' => 'Regular business and outpatient consultation hours.',
            ],
            'hours.exceptions' => [
                'scope'       => self::SCOPE_ADMIN,
                'type'        => 'array',
                'default'     => [],
                'rules'       => ['nullable', 'array'],
                'label'       => 'Holiday & Special Schedule Exceptions',
                'description' => 'Calendar date exceptions with alternate hours or full closure.',
            ],
            'queue.prefix_diagnostic' => [
                'scope'       => self::SCOPE_ADMIN,
                'type'        => 'string',
                'default'     => 'DIAG-',
                'rules'       => ['required', 'string', 'regex:/^[A-Z]{2,6}-$/', 'different:queue.prefix_treatment'],
                'label'       => 'Diagnostic Queue Prefix',
                'description' => 'Prefix for laboratory and radiology tickets (e.g. DIAG-). Must end with a dash.',
            ],
            'queue.prefix_treatment' => [
                'scope'       => self::SCOPE_ADMIN,
                'type'        => 'string',
                'default'     => 'TX-',
                'rules'       => ['required', 'string', 'regex:/^[A-Z]{2,6}-$/', 'different:queue.prefix_diagnostic'],
                'label'       => 'Treatment Queue Prefix',
                'description' => 'Prefix for pharmacy and surgical tickets (e.g. TX-). Must end with a dash.',
            ],
            'ops.queue_delay_threshold_minutes' => [
                'scope'       => self::SCOPE_ADMIN,
                'type'        => 'integer',
                'default'     => 240,
                'rules'       => ['required', 'integer', 'min:15', 'max:1440'],
                'label'       => 'Queue Delay Warning Threshold (Minutes)',
                'description' => 'Requests waiting longer than this threshold are flagged in the Operations Monitor.',
            ],
        ];
    }

    public static function exists(string $key): bool
    {
        return array_key_exists($key, self::definitions());
    }

    public static function getScope(string $key): ?string
    {
        return self::definitions()[$key]['scope'] ?? null;
    }

    public static function getDefault(string $key): mixed
    {
        return self::definitions()[$key]['default'] ?? null;
    }

    public static function getRulesForScope(string $scope): array
    {
        $rules = [];
        foreach (self::definitions() as $key => $def) {
            if ($def['scope'] === $scope) {
                $rules[$key] = $def['rules'];
            }
        }
        return $rules;
    }
}
