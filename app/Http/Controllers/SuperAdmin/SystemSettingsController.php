<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SettingHistory;
use App\Services\Settings\SettingsRegistry;
use App\Services\Settings\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Security Settings Controller (Part 5.1).
 *
 * Dedicated to authentication hardening, password complexity, login lockout restrictions,
 * server session inactivity timeouts, OTP rate limiting, and password reset throttling.
 * Separated cleanly from System Settings (branding, session lock UI, OTP login toggle,
 * general preferences, maintenance mode) and Backup & Recovery (schedule/retention).
 */
class SystemSettingsController extends Controller
{
    private const SECURITY_KEYS = [
        'security.password_min_length',
        'security.password_require_mixed_case',
        'security.password_require_numbers',
        'security.password_require_symbols',
        'security.session_inactivity_minutes',
        'security.max_login_attempts',
        'security.lockout_cooldown_seconds',
        'security.otp_resend_cooldown_sec',
        'security.otp_rate_limit_max',
        'security.otp_rate_limit_minutes',
        'security.password_reset_throttle_sec',
    ];

    public function __construct(
        protected SettingsService $settings
    ) {}

    /**
     * Display dedicated Security Settings governance console.
     */
    public function index(): View
    {
        $current = $this->settings->getForScope(SettingsRegistry::SCOPE_SUPER_ADMIN);

        $histories = SettingHistory::where('scope', SettingsRegistry::SCOPE_SUPER_ADMIN)
            ->where(function ($q) {
                $q->whereIn('setting_key', self::SECURITY_KEYS)
                  ->orWhere('setting_key', 'like', 'security.%');
            })
            ->with('changedBy')
            ->orderByDesc('id')
            ->paginate(15);

        return view('super_admin.settings.index', compact('current', 'histories'));
    }

    /**
     * Update Security Settings (preserves backward compatibility for legacy test payloads).
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'security_password_min_length'         => ['required', 'integer', 'min:8', 'max:64'],
            'security_password_require_mixed_case' => ['nullable', 'boolean'],
            'security_password_require_numbers'    => ['nullable', 'boolean'],
            'security_password_require_symbols'    => ['nullable', 'boolean'],
            'security_session_inactivity_minutes'  => ['nullable', 'integer', 'min:5', 'max:1440'],
            'security_max_login_attempts'          => ['sometimes', 'integer', 'min:3', 'max:10'],
            'security_lockout_cooldown_seconds'    => ['sometimes', 'integer', 'min:10', 'max:600'],
            'security_otp_resend_cooldown_sec'     => ['sometimes', 'integer', 'min:15', 'max:300'],
            'security_otp_rate_limit_max'          => ['sometimes', 'integer', 'min:2', 'max:20'],
            'security_otp_rate_limit_minutes'      => ['sometimes', 'integer', 'min:5', 'max:60'],
            'security_password_reset_throttle_sec' => ['sometimes', 'integer', 'min:30', 'max:300'],
            // Backward-compatible optional fields if posted from legacy callers/tests
            'security_otp_expires_minutes'         => ['sometimes', 'nullable', 'integer', 'min:1', 'max:30'],
            'maintenance_enabled'                  => ['sometimes', 'nullable', 'boolean'],
            'maintenance_message'                  => ['sometimes', 'string', 'max:500'],
            'maintenance_expected_back'            => ['sometimes', 'nullable', 'string', 'max:100'],
            'backup_enabled'                       => ['sometimes', 'nullable', 'boolean'],
            'backup_time'                          => ['sometimes', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'backup_retention_days'                => ['sometimes', 'integer', 'min:1', 'max:365'],
            'reason'                               => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $settingsToUpdate = [
            'security.password_min_length'         => (int) $validated['security_password_min_length'],
            'security.password_require_mixed_case' => $request->boolean('security_password_require_mixed_case'),
            'security.password_require_numbers'    => $request->boolean('security_password_require_numbers'),
            'security.password_require_symbols'    => $request->boolean('security_password_require_symbols'),
            'security.session_inactivity_minutes'  => ! empty($validated['security_session_inactivity_minutes'])
                ? (int) $validated['security_session_inactivity_minutes']
                : null,
        ];

        $optionalMap = [
            'security_max_login_attempts'          => ['security.max_login_attempts', 'int'],
            'security_lockout_cooldown_seconds'    => ['security.lockout_cooldown_seconds', 'int'],
            'security_otp_resend_cooldown_sec'     => ['security.otp_resend_cooldown_sec', 'int'],
            'security_otp_rate_limit_max'          => ['security.otp_rate_limit_max', 'int'],
            'security_otp_rate_limit_minutes'      => ['security.otp_rate_limit_minutes', 'int'],
            'security_password_reset_throttle_sec' => ['security.password_reset_throttle_sec', 'int'],
            'security_otp_expires_minutes'         => ['security.otp_expires_minutes', 'int_nullable'],
            'maintenance_enabled'                  => ['maintenance.enabled', 'bool'],
            'maintenance_message'                  => ['maintenance.message', 'string'],
            'maintenance_expected_back'            => ['maintenance.expected_back', 'string_nullable'],
            'backup_enabled'                       => ['backup.enabled', 'bool'],
            'backup_time'                          => ['backup.time', 'string'],
            'backup_retention_days'                => ['backup.retention_days', 'int'],
        ];

        foreach ($optionalMap as $inputKey => [$settingKey, $cast]) {
            if ($request->exists($inputKey)) {
                $settingsToUpdate[$settingKey] = match ($cast) {
                    'int'             => (int) $validated[$inputKey],
                    'int_nullable'    => ! empty($validated[$inputKey]) ? (int) $validated[$inputKey] : null,
                    'bool'            => $request->boolean($inputKey),
                    'string_nullable' => $validated[$inputKey] ?? null,
                    default           => (string) $validated[$inputKey],
                };
            }
        }

        try {
            $this->settings->updateMany(
                $settingsToUpdate,
                SettingsRegistry::SCOPE_SUPER_ADMIN,
                Auth::id(),
                $validated['reason'],
                $request->ip()
            );

            return back()->with('success', 'Security policies updated and enforced successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to update security settings: ' . $e->getMessage());
        }
    }
}
