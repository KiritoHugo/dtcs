<?php

namespace App\Services\Audit;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    /**
     * Log an activity event with standardized structure, automatic role-at-event capture,
     * secret redaction, and user/system actor differentiation.
     *
     * @param  array<string, mixed>  $extra  Optional keys: actor_role, actor_type, activity_category, previous_value, new_value, user_agent
     */
    public static function log(
        string $action,
        string $module,
        string $description,
        string $severity = ActivityLog::SEVERITY_INFO,
        string $result = ActivityLog::RESULT_SUCCESS,
        ?int $userId = null,
        ?Model $loggable = null,
        ?string $ipAddress = null,
        array $extra = []
    ): ?ActivityLog {
        try {
            $actorType = $extra['actor_type'] ?? null;
            $effectiveUserId = ($actorType === 'system')
                ? null
                : ($userId ?? Auth::id());

            $effectiveIp = $ipAddress ?? (app()->runningInConsole() ? null : Request::ip());

            return ActivityLog::create([
                'user_id'           => $effectiveUserId,
                'actor_role'        => $extra['actor_role'] ?? null,
                'actor_type'        => $actorType ?? ($effectiveUserId ? 'user' : 'system'),
                'action'            => $action,
                'module'            => $module,
                'activity_category' => $extra['activity_category'] ?? null,
                'description'       => $description,
                'previous_value'    => $extra['previous_value'] ?? null,
                'new_value'         => $extra['new_value'] ?? null,
                'loggable_type'     => $loggable ? get_class($loggable) : null,
                'loggable_id'       => $loggable?->getKey(),
                'ip_address'        => $effectiveIp,
                'user_agent'        => $extra['user_agent'] ?? null,
                'severity'          => $severity,
                'result'            => $result,
                'logged_at'         => now(),
            ]);
        } catch (\Throwable $e) {
            logger()->error('AuditLogger failed: ' . $e->getMessage(), [
                'action' => $action,
                'module' => $module,
            ]);
            return null;
        }
    }
}
