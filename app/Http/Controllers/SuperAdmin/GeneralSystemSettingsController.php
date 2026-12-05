<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SettingHistory;
use App\Services\Settings\SettingsRegistry;
use App\Services\Settings\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

/**
 * Centralized System Settings Controller (Part 5.3).
 *
 * Manages DTCS System Branding, Automatic Session Lock, OTP Login Policy,
 * Single Session per Account, Password Reset Link Expiration, Timezone/Date/Time,
 * Maintenance Mode, and System-Wide Notification Preferences.
 */
class GeneralSystemSettingsController extends Controller
{
    private const SYSTEM_KEYS = [
        'system.title',
        'system.abbreviation',
        'system.description',
        'system.logo_path',
        'system.login_heading',
        'system.login_subtitle',
        'system.session_lock_enabled',
        'system.session_lock_minutes',
        'system.otp_every_login_enabled',
        'security.otp_expires_minutes',
        'system.otp_max_attempts',
        'system.single_session_enabled',
        'system.password_reset_expire_minutes',
        'system.timezone',
        'system.date_format',
        'system.time_format',
        'system.notifications_enabled',
        'system.security_alert_notifications',
        'system.monitoring_alert_notifications',
        'maintenance.enabled',
        'maintenance.message',
        'maintenance.expected_back',
    ];

    public function __construct(
        protected SettingsService $settings
    ) {}

    public function index(): View
    {
        $current = $this->settings->getForScope(SettingsRegistry::SCOPE_SUPER_ADMIN);

        $histories = SettingHistory::where('scope', SettingsRegistry::SCOPE_SUPER_ADMIN)
            ->whereIn('setting_key', self::SYSTEM_KEYS)
            ->with('changedBy')
            ->orderByDesc('id')
            ->paginate(15);

        $timezones = [
            'Asia/Manila'      => 'Asia/Manila (PHT, UTC+08:00)',
            'UTC'              => 'UTC (Coordinated Universal Time)',
            'Asia/Singapore'   => 'Asia/Singapore (SGT, UTC+08:00)',
            'Asia/Tokyo'       => 'Asia/Tokyo (JST, UTC+09:00)',
            'America/New_York' => 'America/New_York (EST/EDT)',
        ];

        $dateFormats = [
            'M d, Y' => 'Dec 05, 2026 (M d, Y)',
            'Y-m-d'  => '2026-12-05 (ISO Y-m-d)',
            'd/m/Y'  => '05/12/2026 (d/m/Y)',
            'm/d/Y'  => '12/05/2026 (m/d/Y)',
        ];

        $otpPolicyState = app(\App\Services\OtpService::class)->resolveLoginPolicy();

        return view('super_admin.system_settings.index', compact('current', 'histories', 'timezones', 'dateFormats', 'otpPolicyState'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            // Branding
            'system_title'                   => ['required', 'string', 'max:150'],
            'system_abbreviation'            => ['required', 'string', 'max:20'],
            'system_description'             => ['nullable', 'string', 'max:300'],
            'system_login_heading'           => ['required', 'string', 'max:100'],
            'system_login_subtitle'          => ['nullable', 'string', 'max:200'],
            'system_logo'                    => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],

            // Session Configuration
            'system_session_lock_enabled'    => ['nullable', 'boolean'],
            'system_session_lock_minutes'    => ['required', 'integer', 'min:1', 'max:120'],

            // OTP Login Policy
            'system_otp_every_login_enabled' => ['nullable', 'boolean'],
            'security_otp_expires_minutes'   => ['required', 'integer', 'min:1', 'max:30'],
            'system_otp_max_attempts'        => ['required', 'integer', 'min:1', 'max:10'],

            // Other Security Configuration
            'system_single_session_enabled'        => ['nullable', 'boolean'],
            'system_password_reset_expire_minutes' => ['required', 'integer', 'min:1', 'max:60'],

            // General Preferences
            'system_timezone'                       => ['required', 'timezone'],
            'system_date_format'                    => ['required', \Illuminate\Validation\Rule::in(['M d, Y', 'Y-m-d', 'd/m/Y', 'm/d/Y'])],
            'system_time_format'                    => ['required', \Illuminate\Validation\Rule::in(['12h', '24h'])],
            'maintenance_enabled'                   => ['nullable', 'boolean'],
            'maintenance_message'                   => ['required', 'string', 'max:500'],
            'maintenance_expected_back'             => ['nullable', 'string', 'max:100'],
            'system_notifications_enabled'          => ['nullable', 'boolean'],
            'system_security_alert_notifications'   => ['nullable', 'boolean'],
            'system_monitoring_alert_notifications' => ['nullable', 'boolean'],

            // Governance confirmation & audit reason
            'confirm_security_change'               => ['nullable', 'boolean'],
            'reason'                                => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $newOtpEnabled       = $request->boolean('system_otp_every_login_enabled');
        $newSingleSession    = $request->boolean('system_single_session_enabled');
        $newSessionLock      = $request->boolean('system_session_lock_enabled');
        $newMaintenance      = $request->boolean('maintenance_enabled');

        $prevOtpEnabled      = (bool) $this->settings->get('system.otp_every_login_enabled', true);
        $prevSingleSession   = (bool) $this->settings->get('system.single_session_enabled', true);
        $prevSessionLock     = (bool) $this->settings->get('system.session_lock_enabled', true);
        $prevMaintenance     = (bool) $this->settings->get('maintenance.enabled', false);

        // Require explicit confirmation checkbox when weakening security or activating maintenance mode
        $requiresConfirmation = ($prevOtpEnabled && ! $newOtpEnabled)
            || ($prevSingleSession && ! $newSingleSession)
            || ($prevSessionLock && ! $newSessionLock)
            || (! $prevMaintenance && $newMaintenance);

        if ($requiresConfirmation && ! $request->boolean('confirm_security_change')) {
            return back()
                ->withInput()
                ->withErrors([
                    'confirm_security_change' => 'Explicit confirmation is required before disabling OTP, Single Session, Automatic Session Lock, or activating Maintenance Mode.',
                ]);
        }

        $settingsToUpdate = [
            'system.title'                          => $validated['system_title'],
            'system.abbreviation'                   => strtoupper(trim($validated['system_abbreviation'])),
            'system.description'                    => $validated['system_description'] ?? null,
            'system.login_heading'                  => $validated['system_login_heading'],
            'system.login_subtitle'                 => $validated['system_login_subtitle'] ?? null,
            'system.session_lock_enabled'           => $newSessionLock,
            'system.session_lock_minutes'           => (int) $validated['system_session_lock_minutes'],
            'system.otp_every_login_enabled'        => $newOtpEnabled,
            'security.otp_expires_minutes'          => (int) $validated['security_otp_expires_minutes'],
            'system.otp_max_attempts'               => (int) $validated['system_otp_max_attempts'],
            'system.single_session_enabled'         => $newSingleSession,
            'system.password_reset_expire_minutes'  => (int) $validated['system_password_reset_expire_minutes'],
            'system.timezone'                       => $validated['system_timezone'],
            'system.date_format'                    => $validated['system_date_format'],
            'system.time_format'                    => $validated['system_time_format'],
            'maintenance.enabled'                   => $newMaintenance,
            'maintenance.message'                   => $validated['maintenance_message'],
            'maintenance.expected_back'             => $validated['maintenance_expected_back'] ?? null,
            'system.notifications_enabled'          => $request->boolean('system_notifications_enabled'),
            'system.security_alert_notifications'   => $request->boolean('system_security_alert_notifications'),
            'system.monitoring_alert_notifications' => $request->boolean('system_monitoring_alert_notifications'),
        ];

        // Handle safe logo upload on private storage
        if ($request->hasFile('system_logo')) {
            $file    = $request->file('system_logo');
            $logoDir = storage_path('app/branding');
            if (! File::exists($logoDir)) {
                File::makeDirectory($logoDir, 0755, true);
            }
            $filename = 'system_logo_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($logoDir, $filename);
            $settingsToUpdate['system.logo_path'] = 'branding/' . $filename;
        }

        try {
            $this->settings->updateMany(
                $settingsToUpdate,
                SettingsRegistry::SCOPE_SUPER_ADMIN,
                Auth::id(),
                $validated['reason'],
                $request->ip()
            );

            // Apply runtime config immediately in current process
            config([
                'app.timezone'                  => $settingsToUpdate['system.timezone'],
                'auth.passwords.users.expire'   => $settingsToUpdate['system.password_reset_expire_minutes'],
            ]);
            @date_default_timezone_set($settingsToUpdate['system.timezone']);

            return back()->with('success', 'System settings saved and applied to active platform configuration.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to update system settings: ' . $e->getMessage());
        }
    }

    /**
     * Reset all centralized System Settings back to DTCS Registry defaults with full audit logging.
     */
    public function resetDefaults(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'confirm_reset' => ['required', 'accepted'],
            'reason'        => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $defaults = [];
        foreach (self::SYSTEM_KEYS as $key) {
            if ($key === 'system.logo_path') {
                // Preserve uploaded logo path unless explicitly replaced; reset text/security/preferences
                continue;
            }
            $defaults[$key] = SettingsRegistry::getDefault($key);
        }

        try {
            $this->settings->updateMany(
                $defaults,
                SettingsRegistry::SCOPE_SUPER_ADMIN,
                Auth::id(),
                'Reset to Defaults: ' . $validated['reason'],
                $request->ip()
            );

            config([
                'app.timezone'                => (string) $defaults['system.timezone'],
                'auth.passwords.users.expire' => (int) $defaults['system.password_reset_expire_minutes'],
            ]);
            @date_default_timezone_set((string) $defaults['system.timezone']);

            return redirect()
                ->route('super-admin.system-settings.index')
                ->with('success', 'System settings restored to DTCS default configuration.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to reset system settings: ' . $e->getMessage());
        }
    }
}
