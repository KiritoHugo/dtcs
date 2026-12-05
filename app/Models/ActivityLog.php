<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Request;

/**
 * Activity log for auditing user and system actions across all DTCS modules.
 *
 * Strictly APPEND-ONLY table. Records must never be modified or deleted.
 */
class ActivityLog extends Model
{
    // ──────────────────────────── Severity Constants ────────────────────────────
    public const SEVERITY_INFO     = 'INFO';
    public const SEVERITY_WARNING  = 'WARNING';
    public const SEVERITY_CRITICAL = 'CRITICAL';

    // ──────────────────────────── Result Constants ──────────────────────────────
    public const RESULT_SUCCESS = 'SUCCESS';
    public const RESULT_FAILED  = 'FAILED';
    public const RESULT_BLOCKED = 'BLOCKED';

    // ──────────────────────── Module Category Constants ─────────────────────────
    public const MODULE_AUTH              = 'Authentication';
    public const MODULE_SECURITY          = 'Security';
    public const MODULE_SYSTEM_SETTINGS   = 'System Settings';
    public const MODULE_MASTER_CATALOG    = 'Master Catalog';
    public const MODULE_CLINICAL_CODES    = 'Clinical Codes';
    public const MODULE_INTEGRATIONS      = 'Integrations';
    public const MODULE_BACKUP            = 'Backup & Maintenance';
    public const MODULE_AUDIT_VAULT       = 'Audit Vault';
    public const MODULE_HOSPITAL_SETTINGS = 'Hospital Settings';
    public const MODULE_MONITORING        = 'Monitoring';

    public const ACTIVITY_CATEGORIES = [
        'Authentication',
        'User Management',
        'Roles & Permissions',
        'System Settings',
        'Security',
        'System Administration',
        'Monitoring',
        'Clinical Operations',
    ];

    public const CLINICAL_MODULES = ['Patient', 'Laboratory', 'Radiology', 'Pharmacy', 'Surgery', 'Diet'];

    public const ADMIN_MODULES = [
        'User Management', 'System Audit Logs', 'System Administration', 'System',
        'Security', 'System Settings', 'Master Catalog', 'Clinical Codes',
        'Integrations', 'Backup & Maintenance', 'Audit Vault', 'Hospital Settings', 'Monitoring',
    ];

    public const SUPER_ADMIN_MODULES = [
        'Security', 'System Settings', 'Master Catalog', 'Clinical Codes',
        'Backup & Maintenance', 'Audit Vault', 'Monitoring', 'Integrations',
    ];

    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'print_password',
        'print_password_confirmation',
        'new_print_password',
        'new_print_password_confirmation',
        'otp',
        'otp_hash',
        'token',
        'remember_token',
        'login_token',
        'api_key',
        'x_api_key',
        'secret',
        'db_password',
    ];

    protected $fillable = [
        'user_id',
        'actor_role',
        'actor_type',
        'action',
        'module',
        'activity_category',
        'description',
        'previous_value',
        'new_value',
        'loggable_type',
        'loggable_id',
        'ip_address',
        'user_agent',
        'severity',
        'result',
        'logged_at',
    ];

    protected $casts = [
        'logged_at'      => 'datetime',
        'previous_value' => 'array',
        'new_value'      => 'array',
    ];

    /**
     * Application-level immutability enforcement & automatic metadata enrichment:
     * ActivityLog records are strictly append-only and never store raw secrets.
     */
    protected static function booted(): void
    {
        static::creating(function (ActivityLog $log) {
            if (! $log->logged_at) {
                $log->logged_at = now();
            }

            if (! $log->actor_type) {
                $log->actor_type = $log->user_id ? 'user' : 'system';
            }

            if (! $log->actor_role && $log->user_id) {
                try {
                    $actor = User::withTrashed()->with('roles')->find($log->user_id);
                    $role  = $actor?->primaryRoleModel();
                    if ($role) {
                        $log->actor_role = $role->name;
                    }
                } catch (\Throwable $e) {
                    // Fail safely if role lookup is unavailable during boot/seeding
                }
            }

            if (! $log->activity_category) {
                $log->activity_category = self::inferCategory((string) $log->module, (string) $log->action);
            }

            if (! $log->user_agent && ! app()->runningInConsole()) {
                try {
                    $ua = (string) Request::userAgent();
                    if ($ua !== '') {
                        $log->user_agent = mb_substr($ua, 0, 500);
                    }
                } catch (\Throwable $e) {}
            }

            if (is_array($log->previous_value)) {
                $log->previous_value = self::redactSensitiveArray($log->previous_value);
            }
            if (is_array($log->new_value)) {
                $log->new_value = self::redactSensitiveArray($log->new_value);
            }
        });

        static::updating(function () {
            throw new \RuntimeException('Activity logs are append-only. Modification is strictly prohibited.');
        });

        static::deleting(function () {
            throw new \RuntimeException('Activity logs are append-only. Deletion is strictly prohibited.');
        });
    }

    public static function inferCategory(string $module, string $action): string
    {
        $m = strtolower($module);
        $a = strtolower($action);

        if ($m === 'authentication' || str_contains($a, 'login') || str_contains($a, 'logout') || str_contains($a, 'otp') || str_contains($a, 'password') || str_contains($a, 'session')) {
            return 'Authentication';
        }
        if (str_contains($a, 'role') || str_contains($a, 'permission')) {
            return 'Roles & Permissions';
        }
        if (str_contains($m, 'user') || str_contains($a, 'account') || str_contains($a, 'user ')) {
            return 'User Management';
        }
        if (str_contains($m, 'setting') || str_contains($a, 'setting') || str_contains($a, 'maintenance') || str_contains($a, 'branding')) {
            return 'System Settings';
        }
        if (str_contains($m, 'security') || str_contains($a, 'unauthorized') || str_contains($a, 'privilege') || str_contains($a, 'blocked')) {
            return 'Security';
        }
        if (str_contains($m, 'backup') || str_contains($a, 'backup') || str_contains($a, 'restore') || str_contains($m, 'audit')) {
            return 'System Administration';
        }
        if (str_contains($m, 'monitor') || str_contains($m, 'integration') || str_contains($a, 'health') || str_contains($a, 'probe')) {
            return 'Monitoring';
        }
        if (in_array($module, self::CLINICAL_MODULES, true)) {
            return 'Clinical Operations';
        }

        return 'System Administration';
    }

    private const NON_SECRET_POLICY_PREFIXES = [
        'security.password_',
        'security.otp_',
        'system.password_',
        'system.otp_',
    ];

    /**
     * Recursively redact sensitive keys before persisting to audit logs.
     * Preserves non-secret numeric/boolean policy setting keys (e.g. system.password_reset_expire_minutes).
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public static function redactSensitiveArray(array $data): array
    {
        $clean = [];
        foreach ($data as $k => $v) {
            $keyLower = strtolower((string) $k);

            $isPolicySetting = false;
            foreach (self::NON_SECRET_POLICY_PREFIXES as $prefix) {
                if (str_starts_with($keyLower, $prefix)) {
                    $isPolicySetting = true;
                    break;
                }
            }

            $isSecret = false;
            if (! $isPolicySetting) {
                foreach (self::SENSITIVE_KEYS as $needle) {
                    if (str_contains($keyLower, $needle)) {
                        $isSecret = true;
                        break;
                    }
                }
            }

            if ($isSecret) {
                $clean[$k] = '[REDACTED]';
            } elseif (is_array($v)) {
                $clean[$k] = self::redactSensitiveArray($v);
            } else {
                $clean[$k] = $v;
            }
        }
        return $clean;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function loggable(): MorphTo
    {
        return $this->morphTo();
    }

    // ──────────────────────────── Accessors ─────────────────────────────────────

    public function getSeverityBadgeClassAttribute(): string
    {
        return match ($this->severity) {
            self::SEVERITY_CRITICAL => 'bg-danger text-white border border-danger',
            self::SEVERITY_WARNING  => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            default                 => 'bg-success-subtle text-success border border-success-subtle',
        };
    }

    public function getResultBadgeClassAttribute(): string
    {
        return match ($this->result) {
            self::RESULT_FAILED  => 'bg-danger-subtle text-danger border border-danger-subtle',
            self::RESULT_BLOCKED => 'bg-danger text-white border border-danger',
            self::RESULT_SUCCESS => 'bg-success-subtle text-success border border-success-subtle',
            default              => 'bg-secondary-subtle text-secondary',
        };
    }

    public function getSeverityIconAttribute(): string
    {
        return match ($this->severity) {
            self::SEVERITY_CRITICAL => 'bi-exclamation-octagon-fill',
            self::SEVERITY_WARNING  => 'bi-exclamation-triangle-fill',
            default                 => 'bi-info-circle-fill',
        };
    }
}
