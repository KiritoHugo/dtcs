<?php

namespace App\Services\Export;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Centralized Print Password verification, first-use change enforcement,
 * rate limiting, and Super Admin set/reset governance.
 *
 * Security invariants:
 * - Strictly independent of the user's normal login password ($user->password).
 * - Never logs or returns plaintext passwords or password hashes.
 * - Generic error messages on incorrect credentials.
 */
class PrintPasswordService
{
    public const MAX_ATTEMPTS  = 5;
    public const DECAY_SECONDS = 60;
    public const MIN_LENGTH    = 8;

    public function rateLimitKey(User $user, ?string $ip): string
    {
        return 'print-password-verify:' . $user->id . '|' . ($ip ?: 'unknown');
    }

    /**
     * Verify a user's Print Password server-side with rate limiting and audit logging.
     *
     * @return array{ok: bool, status: int, message: string, requires_change: bool}
     */
    public function verify(
        User $user,
        #[\SensitiveParameter] string $candidate,
        ?string $ip,
        string $module,
        string $actionLabel,
        string $recordRef
    ): array {
        $key = $this->rateLimitKey($user, $ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);
            AuditLogger::log(
                action: $actionLabel,
                module: $module,
                description: "Rate-limited Print Password verification for [{$recordRef}]. Too many failed attempts.",
                severity: ActivityLog::SEVERITY_WARNING,
                result: ActivityLog::RESULT_BLOCKED,
                userId: $user->id,
                ipAddress: $ip,
                extra: [
                    'actor_role'        => $user->role_name,
                    'activity_category' => 'Security',
                ]
            );

            return [
                'ok'              => false,
                'status'          => 429,
                'message'         => "Too many failed Print Password attempts. Please wait {$seconds} second(s) and try again.",
                'requires_change' => false,
            ];
        }

        if ($candidate === '' || ! $user->verifyPrintPassword($candidate)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            AuditLogger::log(
                action: $actionLabel,
                module: $module,
                description: "Failed Print Password verification for [{$recordRef}]. Reason: Invalid credentials.",
                severity: ActivityLog::SEVERITY_WARNING,
                result: ActivityLog::RESULT_FAILED,
                userId: $user->id,
                ipAddress: $ip,
                extra: [
                    'actor_role'        => $user->role_name,
                    'activity_category' => 'Security',
                ]
            );

            return [
                'ok'              => false,
                'status'          => 422,
                'message'         => 'The provided Print Password is incorrect.',
                'requires_change' => false,
            ];
        }

        RateLimiter::clear($key);

        if ($user->mustChangePrintPassword()) {
            return [
                'ok'              => false,
                'status'          => 428,
                'message'         => 'Your account is using an initial or reset Print Password. You must set a new personal Print Password before continuing.',
                'requires_change' => true,
            ];
        }

        return [
            'ok'              => true,
            'status'          => 200,
            'message'         => 'Verified.',
            'requires_change' => false,
        ];
    }

    /**
     * Allow an authenticated user to change their initial/default (or personal) Print Password.
     * Never modifies the user's normal login password.
     *
     * @return array{ok: bool, status: int, message: string}
     */
    public function changeOwnPassword(
        User $user,
        #[\SensitiveParameter] string $currentPassword,
        #[\SensitiveParameter] string $newPassword,
        ?string $ip
    ): array {
        $key = $this->rateLimitKey($user, $ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            return [
                'ok'      => false,
                'status'  => 429,
                'message' => "Too many failed Print Password attempts. Please wait {$seconds} second(s) and try again.",
            ];
        }

        if ($currentPassword === '' || ! $user->verifyPrintPassword($currentPassword)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            AuditLogger::log(
                action: 'Print Password Change Failed',
                module: ActivityLog::MODULE_SECURITY,
                description: "User [{$user->email}] failed current Print Password verification while attempting to change their Print Password.",
                severity: ActivityLog::SEVERITY_WARNING,
                result: ActivityLog::RESULT_FAILED,
                userId: $user->id,
                ipAddress: $ip,
                extra: [
                    'actor_role'        => $user->role_name,
                    'activity_category' => 'Security',
                ]
            );

            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'The provided Print Password is incorrect.',
            ];
        }

        if (mb_strlen($newPassword) < self::MIN_LENGTH) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'The new Print Password must be at least ' . self::MIN_LENGTH . ' characters.',
            ];
        }

        if (strtolower(trim($newPassword)) === User::DEFAULT_PRINT_PASSWORD) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'The new Print Password cannot be the initial default password.',
            ];
        }

        RateLimiter::clear($key);

        $wasDefault = $user->mustChangePrintPassword();

        $user->update([
            'print_password'             => Hash::make($newPassword),
            'print_password_must_change' => false,
            'print_password_updated_at'  => now(),
            'print_password_reset_by'    => null,
        ]);

        AuditLogger::log(
            action: $wasDefault ? 'Initial Print Password Changed' : 'Print Password Changed',
            module: ActivityLog::MODULE_SECURITY,
            description: "User [{$user->email}] updated their personal Print Password (independent of login password).",
            severity: ActivityLog::SEVERITY_INFO,
            result: ActivityLog::RESULT_SUCCESS,
            userId: $user->id,
            loggable: $user,
            ipAddress: $ip,
            extra: [
                'actor_role'        => $user->role_name,
                'activity_category' => 'Security',
            ]
        );

        return [
            'ok'      => true,
            'status'  => 200,
            'message' => 'Print Password updated successfully.',
        ];
    }

    /**
     * Super Admin sets a new Print Password for a target user account (never modifies login password).
     */
    public function adminSetPassword(
        User $actor,
        User $target,
        #[\SensitiveParameter] string $newPassword,
        bool $mustChangeOnNextUse,
        string $reason,
        ?string $ip
    ): void {
        abort_unless($actor->isSuperAdmin(), 403, 'Only Super Administrators may manage user Print Passwords.');

        $target->update([
            'print_password'             => Hash::make($newPassword),
            'print_password_must_change' => $mustChangeOnNextUse,
            'print_password_updated_at'  => now(),
            'print_password_reset_by'    => $actor->id,
        ]);

        AuditLogger::log(
            action: 'Print Password Set by Super Admin',
            module: ActivityLog::MODULE_SECURITY,
            description: sprintf(
                'Super Admin [%s] set a new Print Password for account [%s] (ID: %d). Must change on next use: %s. Reason: %s',
                $actor->email,
                $target->email,
                $target->id,
                $mustChangeOnNextUse ? 'Yes' : 'No',
                trim($reason)
            ),
            severity: ActivityLog::SEVERITY_WARNING,
            result: ActivityLog::RESULT_SUCCESS,
            userId: $actor->id,
            loggable: $target,
            ipAddress: $ip,
            extra: [
                'actor_role'        => $actor->role_name,
                'activity_category' => 'Security',
            ]
        );
    }

    /**
     * Super Admin resets a target account's Print Password back to the initial default ('password')
     * and enforces mandatory password change before the next print/export.
     * Never modifies the target account's normal login password.
     */
    public function adminResetToDefault(
        User $actor,
        User $target,
        string $reason,
        ?string $ip
    ): void {
        abort_unless($actor->isSuperAdmin(), 403, 'Only Super Administrators may reset user Print Passwords.');

        $target->update([
            'print_password'             => Hash::make(User::DEFAULT_PRINT_PASSWORD),
            'print_password_must_change' => true,
            'print_password_updated_at'  => now(),
            'print_password_reset_by'    => $actor->id,
        ]);

        AuditLogger::log(
            action: 'Print Password Reset by Super Admin',
            module: ActivityLog::MODULE_SECURITY,
            description: sprintf(
                'Super Admin [%s] reset Print Password to initial default for account [%s] (ID: %d) with mandatory first-use change enabled. Reason: %s',
                $actor->email,
                $target->email,
                $target->id,
                trim($reason)
            ),
            severity: ActivityLog::SEVERITY_WARNING,
            result: ActivityLog::RESULT_SUCCESS,
            userId: $actor->id,
            loggable: $target,
            ipAddress: $ip,
            extra: [
                'actor_role'        => $actor->role_name,
                'activity_category' => 'Security',
            ]
        );
    }
}
