<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\OtpVerification;
use App\Models\User;
use App\Services\Settings\SettingsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Request;

/**
 * OtpService — Central business logic for Email OTP Two-Factor Authentication.
 *
 * SECURITY INVARIANTS:
 * - Plaintext OTPs are generated using PHP's cryptographically secure random_int().
 * - Plaintext OTPs are NEVER stored — only their bcrypt hash is persisted.
 * - Verification executes atomically inside a DB transaction with lockForUpdate()
 *   to prevent concurrent replay or attempt-limit bypass.
 * - Super Admin database setting `system.otp_every_login_enabled` is authoritative
 *   whenever a database override exists; `OTP_LOGIN_POLICY` acts only as initial
 *   fallback, and any invalid environment policy always fails closed.
 */
class OtpService
{
    public const POLICY_EVERY_LOGIN = 'every_login';
    public const POLICY_DISABLED    = 'disabled';
    public const POLICY_INVALID     = 'invalid';

    /** @var array<int, string> */
    public const VALID_POLICIES = [
        self::POLICY_EVERY_LOGIN,
        self::POLICY_DISABLED,
    ];

    /**
     * Return the raw normalized environment OTP policy from config('otp.policy').
     */
    public function getEnvironmentPolicy(): string
    {
        return strtolower(trim((string) config('otp.policy', self::POLICY_EVERY_LOGIN)));
    }

    /**
     * Check whether the configured environment OTP policy is in the strict allow-list.
     */
    public function isEnvironmentPolicyValid(): bool
    {
        return in_array($this->getEnvironmentPolicy(), self::VALID_POLICIES, true);
    }

    /**
     * Resolve the authoritative runtime OTP login policy.
     *
     * Resolution rules:
     * 1. Validate OTP_LOGIN_POLICY against ['every_login', 'disabled'] FIRST.
     *    Any invalid/unknown environment value ALWAYS fails closed, regardless of DB toggle.
     * 2. If a Super Admin database override exists for `system.otp_every_login_enabled`,
     *    that database setting is authoritative.
     * 3. Otherwise, fall back to the validated environment policy (`every_login` recommended).
     *
     * @return array{
     *   policy: string,
     *   source: string,
     *   env_policy: string,
     *   env_valid: bool,
     *   has_db_override: bool
     * }
     */
    public function resolveLoginPolicy(): array
    {
        $envPolicy = $this->getEnvironmentPolicy();
        $envValid  = in_array($envPolicy, self::VALID_POLICIES, true);

        /** @var SettingsService $settings */
        $settings      = app(SettingsService::class);
        $hasDbOverride = $settings->hasDatabaseOverride('system.otp_every_login_enabled');

        if (! $envValid) {
            return [
                'policy'          => self::POLICY_INVALID,
                'source'          => 'invalid_environment',
                'env_policy'      => $envPolicy,
                'env_valid'       => false,
                'has_db_override' => $hasDbOverride,
            ];
        }

        if ($hasDbOverride) {
            $enabled = (bool) $settings->get('system.otp_every_login_enabled', true);

            return [
                'policy'          => $enabled ? self::POLICY_EVERY_LOGIN : self::POLICY_DISABLED,
                'source'          => 'database',
                'env_policy'      => $envPolicy,
                'env_valid'       => true,
                'has_db_override' => true,
            ];
        }

        return [
            'policy'          => $envPolicy,
            'source'          => 'environment',
            'env_policy'      => $envPolicy,
            'env_valid'       => true,
            'has_db_override' => false,
        ];
    }

    /**
     * Whether OTP verification is currently required on login (fails closed on invalid policy).
     */
    public function isOtpRequiredOnLogin(): bool
    {
        return $this->resolveLoginPolicy()['policy'] !== self::POLICY_DISABLED;
    }

    /**
     * Generate a new 6-digit OTP and return both the plaintext code and persisted record.
     *
     * @return array{otp: string, record: OtpVerification}
     */
    public function generateRecord(User $user, string $purpose = 'login'): array
    {
        // Invalidate any existing pending OTP for this user+purpose
        $this->invalidatePrevious($user, $purpose);

        // Generate a cryptographically secure 6-digit OTP (leading zeros allowed)
        $plainOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $settings       = app(SettingsService::class);
        $expiresMinutes = max(1, (int) ($settings->get('security.otp_expires_minutes') ?: config('otp.expires_minutes', 3)));

        $record = OtpVerification::create([
            'user_id'      => $user->id,
            'purpose'      => $purpose,
            'otp_hash'     => Hash::make($plainOtp),
            'attempts'     => 0,
            'last_sent_at' => now(),
            'expires_at'   => now()->addMinutes($expiresMinutes),
            'verified_at'  => null,
        ]);

        return [
            'otp'    => $plainOtp,
            'record' => $record,
        ];
    }

    /**
     * Generate a new 6-digit OTP for the given user and purpose (backward-compatible string return).
     *
     * @return string Plaintext OTP — caller must send via email and discard immediately.
     */
    public function generate(User $user, string $purpose = 'login'): string
    {
        return $this->generateRecord($user, $purpose)['otp'];
    }

    /**
     * Remove an undelivered OTP record when email delivery fails so that it neither
     * remains usable nor consumes the user's send rate-limit / resend cooldown quota.
     */
    public function discardFailedSend(OtpVerification $record): void
    {
        try {
            $record->delete();
        } catch (\Throwable $e) {
            // Fallback: ensure the undelivered record is strictly expired if delete fails
            try {
                $record->update(['expires_at' => now()->subSecond()]);
            } catch (\Throwable $inner) {
                // Ignore secondary failure
            }
        }
    }

    /**
     * Atomically verify a plaintext OTP submitted by the user using a database transaction
     * and pessimistic row lock (lockForUpdate) to prevent concurrent replay and attempt-limit bypass.
     *
     * Returns one of: 'verified', 'invalid', 'expired', 'exhausted', 'not_found'
     */
    public function verify(User $user, string $plainOtp, string $purpose = 'login'): string
    {
        $auditEvent = null;

        $status = DB::transaction(function () use ($user, $plainOtp, $purpose, &$auditEvent): string {
            $record = OtpVerification::where('user_id', $user->id)
                ->where('purpose', $purpose)
                ->whereNull('verified_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (! $record) {
                return 'not_found';
            }

            if ($record->isExpired()) {
                $auditEvent = [
                    'action'      => 'OTP Expired',
                    'severity'    => ActivityLog::SEVERITY_WARNING,
                    'result'      => ActivityLog::RESULT_FAILED,
                    'description' => "OTP for account [{$user->email}] expired before verification.",
                ];

                return 'expired';
            }

            if ($record->isExhausted()) {
                return 'exhausted';
            }

            // Timing-safe bcrypt comparison
            if (! Hash::check($plainOtp, $record->otp_hash)) {
                $record->attempts = (int) $record->attempts + 1;
                $record->save();

                $auditEvent = [
                    'action'      => 'OTP Failed',
                    'severity'    => ActivityLog::SEVERITY_WARNING,
                    'result'      => ActivityLog::RESULT_FAILED,
                    'description' => "Failed OTP attempt (#{$record->attempts}) for account [{$user->email}].",
                ];

                if ($record->isExhausted()) {
                    $record->expires_at = now()->subSecond();
                    $record->save();

                    return 'exhausted';
                }

                return 'invalid';
            }

            // Success: atomically mark verified inside the row lock to prevent replay
            $record->verified_at = now();
            $record->save();

            $auditEvent = [
                'action'      => 'OTP Verified',
                'severity'    => ActivityLog::SEVERITY_INFO,
                'result'      => ActivityLog::RESULT_SUCCESS,
                'description' => "OTP successfully verified for account [{$user->email}].",
            ];

            return 'verified';
        });

        if ($auditEvent !== null) {
            $this->logOtpEvent(
                $user,
                $auditEvent['action'],
                $auditEvent['severity'],
                $auditEvent['result'],
                $auditEvent['description']
            );
        }

        return $status;
    }

    /**
     * Check whether the user can request a resend (respects configured resend cooldown).
     */
    public function canResend(User $user, string $purpose = 'login'): bool
    {
        return $this->resendCooldownRemaining($user, $purpose) === 0;
    }

    /**
     * Remaining cooldown seconds before the user can resend (0 when allowed).
     */
    public function resendCooldownRemaining(User $user, string $purpose = 'login'): int
    {
        $cooldownSeconds = max(
            1,
            (int) app(SettingsService::class)->get('security.otp_resend_cooldown_sec', config('otp.resend_cooldown_sec', 60))
        );

        $latest = OtpVerification::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->orderByDesc('id')
            ->value('last_sent_at');

        if (! $latest) {
            return 0;
        }

        $sentAt  = Carbon::parse($latest);
        $elapsed = $sentAt->diffInSeconds(now(), false);

        if ($elapsed >= $cooldownSeconds) {
            return 0;
        }

        return (int) max(0, ceil($cooldownSeconds - max(0, $elapsed)));
    }

    /**
     * Actual remaining seconds until the latest pending OTP expires (0 if expired/missing).
     */
    public function remainingExpirySeconds(User $user, string $purpose = 'login'): int
    {
        $record = OtpVerification::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->orderByDesc('id')
            ->first();

        if (! $record) {
            return 0;
        }

        return $record->secondsUntilExpiry();
    }

    /**
     * Check whether the user has exceeded the OTP send rate limit (default: 5 OTPs per 15 minutes).
     */
    public function isRateLimited(User $user, string $purpose = 'login'): bool
    {
        $settings = app(SettingsService::class);
        $max      = max(1, (int) $settings->get('security.otp_rate_limit_max', config('otp.rate_limit_max', 5)));
        $minutes  = max(1, (int) $settings->get('security.otp_rate_limit_minutes', config('otp.rate_limit_minutes', 15)));

        $count = OtpVerification::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->where('created_at', '>=', now()->subMinutes($minutes))
            ->count();

        return $count >= $max;
    }

    /**
     * Invalidate all pending (non-verified) OTP records for a user+purpose strictly in the past.
     */
    public function invalidatePrevious(User $user, string $purpose = 'login'): void
    {
        OtpVerification::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->update(['expires_at' => now()->subSecond()]);
    }

    /**
     * Log an OTP-related audit event using ActivityLog. Never logs plaintext OTP or hash.
     */
    private function logOtpEvent(
        User   $user,
        string $action,
        string $severity,
        string $result,
        string $description
    ): void {
        ActivityLog::create([
            'user_id'     => $user->id,
            'action'      => $action,
            'module'      => ActivityLog::MODULE_AUTH,
            'severity'    => $severity,
            'result'      => $result,
            'description' => $description,
            'ip_address'  => Request::ip(),
            'logged_at'   => now(),
        ]);
    }
}
