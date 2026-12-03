<?php

namespace App\Services\Surgery;

use App\Models\ActivityLog;
use App\Models\SurgeryRequest;
use App\Models\SurgerySchedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds a strictly authentic, chronological, read-only lifecycle timeline for a SurgeryRequest
 * (or any linked SurgerySchedule) using only actual recorded ActivityLog, SurgerySchedule,
 * and SurgeryScheduleDelay records. Never fabricates missing events or timestamps.
 */
class SorsLifecycleTimelineService
{
    /**
     * Build chronological lifecycle events for a SurgeryRequest and all of its OR schedules.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function buildForRequest(SurgeryRequest $surgeryRequest): Collection
    {
        $surgeryRequest->loadMissing([
            'doctor',
            'cancelledBy',
            'schedules.operatingRoom',
            'schedules.scheduledBy',
            'schedules.approvedBy',
            'schedules.postponedBy',
            'schedules.cancelledBy',
            'schedules.emergencyStartedBy',
            'schedules.delays.reportedBy',
        ]);

        $scheduleIds = $surgeryRequest->schedules->pluck('id')->all();

        $logs = ActivityLog::with('user')
            ->where('module', 'Surgery')
            ->where(function ($q) use ($surgeryRequest, $scheduleIds) {
                $q->where(function ($rq) use ($surgeryRequest) {
                    $rq->where('loggable_type', SurgeryRequest::class)
                        ->where('loggable_id', $surgeryRequest->id);
                });

                if (! empty($scheduleIds)) {
                    $q->orWhere(function ($sq) use ($scheduleIds) {
                        $sq->where('loggable_type', SurgerySchedule::class)
                            ->whereIn('loggable_id', $scheduleIds);
                    });
                }
            })
            ->orderBy('logged_at')
            ->orderBy('id')
            ->get();

        $events = collect();

        foreach ($logs as $log) {
            $parsed = self::parseLogDescription((string) $log->action, (string) $log->description);
            $timestamp = $log->logged_at ? Carbon::parse($log->logged_at) : ($log->created_at ? Carbon::parse($log->created_at) : null);

            $recordRef = $log->loggable_type === SurgerySchedule::class
                ? 'SCH-' . str_pad((string) $log->loggable_id, 5, '0', STR_PAD_LEFT)
                : $surgeryRequest->request_no;

            $events->push([
                'sort_ts'           => $timestamp?->getTimestamp() ?? 0,
                'sort_id'           => (int) $log->id,
                'event_name'        => $log->action,
                'previous_status'   => $parsed['previous_status'],
                'new_status'        => $parsed['new_status'],
                'reason_or_remarks' => $parsed['remarks'] ?? $log->description,
                'performed_by'      => $log->user?->name ?? 'System',
                'timestamp'         => $timestamp,
                'badge_class'       => self::badgeClassForAction((string) $log->action),
                'record_ref'        => $recordRef,
                'audit_log_id'      => $log->id,
            ]);
        }

        // Supplement with actual database records ONLY when a corresponding ActivityLog entry does not exist
        // (for legacy records or seeded rows), strictly using real recorded timestamps.
        $hasCreatedLog = $logs->contains(fn ($l) => $l->action === 'Surgery Request Created');
        if (! $hasCreatedLog && $surgeryRequest->requested_at) {
            $events->push([
                'sort_ts'           => $surgeryRequest->requested_at->getTimestamp(),
                'sort_id'           => 0,
                'event_name'        => 'Surgery Request Created',
                'previous_status'   => null,
                'new_status'        => 'Pending',
                'reason_or_remarks' => "Clinical request submitted for {$surgeryRequest->procedure_name} ({$surgeryRequest->urgency}).",
                'performed_by'      => $surgeryRequest->doctor?->name ?? 'Requesting Doctor',
                'timestamp'         => $surgeryRequest->requested_at,
                'badge_class'       => 'bg-primary',
                'record_ref'        => $surgeryRequest->request_no,
                'audit_log_id'      => null,
            ]);
        }

        $hasReqCancelLog = $logs->contains(fn ($l) => $l->action === 'Surgery Request Cancelled' && $l->loggable_type === SurgeryRequest::class);
        if (! $hasReqCancelLog && $surgeryRequest->status === 'Cancelled' && $surgeryRequest->cancelled_at) {
            $events->push([
                'sort_ts'           => $surgeryRequest->cancelled_at->getTimestamp(),
                'sort_id'           => 0,
                'event_name'        => 'Surgery Request Cancelled',
                'previous_status'   => null,
                'new_status'        => 'Cancelled',
                'reason_or_remarks' => $surgeryRequest->cancellation_reason ?: 'Clinical surgery request cancelled.',
                'performed_by'      => $surgeryRequest->cancelledBy?->name ?? $surgeryRequest->doctor?->name ?? 'Requesting Doctor',
                'timestamp'         => $surgeryRequest->cancelled_at,
                'badge_class'       => 'bg-danger',
                'record_ref'        => $surgeryRequest->request_no,
                'audit_log_id'      => null,
            ]);
        }

        foreach ($surgeryRequest->schedules as $sched) {
            $schedLogs = $logs->where('loggable_type', SurgerySchedule::class)->where('loggable_id', $sched->id);

            $hasSchedCreated = $schedLogs->contains(fn ($l) => in_array($l->action, ['Surgery Scheduled', 'Replacement OR Schedule Submitted for Approval'], true));
            if (! $hasSchedCreated && $sched->created_at) {
                $events->push([
                    'sort_ts'           => $sched->created_at->getTimestamp(),
                    'sort_id'           => 0,
                    'event_name'        => $sched->replaces_schedule_id ? 'Replacement OR Schedule Created' : 'OR Schedule Created',
                    'previous_status'   => null,
                    'new_status'        => 'Scheduled (Pending Approval)',
                    'reason_or_remarks' => sprintf(
                        'Scheduled for %s in %s.',
                        $sched->scheduled_at?->format('M d, Y h:i A') ?? 'N/A',
                        $sched->operatingRoom?->name ?? 'OR'
                    ),
                    'performed_by'      => $sched->scheduledBy?->name ?? 'SORS Coordinator',
                    'timestamp'         => $sched->created_at,
                    'badge_class'       => 'bg-info text-dark',
                    'record_ref'        => $sched->schedule_no,
                    'audit_log_id'      => null,
                ]);
            }

            $hasApprovalLog = $schedLogs->contains(fn ($l) => in_array($l->action, ['OR Schedule Approved', 'OR Schedule Revision Requested', 'OR Schedule Rejected', 'OR Schedule Approval Updated'], true));
            if (! $hasApprovalLog && $sched->approved_at) {
                $events->push([
                    'sort_ts'           => $sched->approved_at->getTimestamp(),
                    'sort_id'           => 0,
                    'event_name'        => 'OR Schedule ' . $sched->effective_approval_status,
                    'previous_status'   => 'Pending Approval',
                    'new_status'        => $sched->effective_approval_status,
                    'reason_or_remarks' => $sched->approval_notes ?: 'Administrative schedule review recorded.',
                    'performed_by'      => $sched->approvedBy?->name ?? 'Hospital Admin',
                    'timestamp'         => $sched->approved_at,
                    'badge_class'       => self::badgeClassForAction('OR Schedule ' . $sched->effective_approval_status),
                    'record_ref'        => $sched->schedule_no,
                    'audit_log_id'      => null,
                ]);
            }

            $hasPostponeLog = $schedLogs->contains(fn ($l) => $l->action === 'OR Schedule Postponed');
            if (! $hasPostponeLog && $sched->status === 'Postponed' && $sched->postponed_at) {
                $events->push([
                    'sort_ts'           => $sched->postponed_at->getTimestamp(),
                    'sort_id'           => 0,
                    'event_name'        => 'OR Schedule Postponed',
                    'previous_status'   => 'Scheduled',
                    'new_status'        => 'Postponed',
                    'reason_or_remarks' => $sched->postponement_reason ?: 'OR schedule postponed.',
                    'performed_by'      => $sched->postponedBy?->name ?? 'SORS Coordinator',
                    'timestamp'         => $sched->postponed_at,
                    'badge_class'       => 'bg-secondary',
                    'record_ref'        => $sched->schedule_no,
                    'audit_log_id'      => null,
                ]);
            }

            $hasDelayLog = $schedLogs->contains(fn ($l) => $l->action === 'Surgery Delay Reported');
            if (! $hasDelayLog && $sched->delays->isNotEmpty()) {
                foreach ($sched->delays as $delay) {
                    if ($delay->reported_at) {
                        $events->push([
                            'sort_ts'           => $delay->reported_at->getTimestamp(),
                            'sort_id'           => 0,
                            'event_name'        => 'Surgery Delay Reported',
                            'previous_status'   => 'Scheduled',
                            'new_status'        => 'Delayed',
                            'reason_or_remarks' => sprintf(
                                'Revised expected start: %s. Reason: %s',
                                $delay->revised_expected_start?->format('M d, Y h:i A') ?? 'N/A',
                                $delay->delay_reason
                            ),
                            'performed_by'      => $delay->reportedBy?->name ?? 'SORS Staff',
                            'timestamp'         => $delay->reported_at,
                            'badge_class'       => 'bg-warning text-dark',
                            'record_ref'        => $sched->schedule_no,
                            'audit_log_id'      => null,
                        ]);
                    }
                }
            }

            $hasCancelLog = $schedLogs->contains(fn ($l) => in_array($l->action, ['OR Schedule Cancelled', 'Surgery Cancelled'], true));
            if (! $hasCancelLog && $sched->status === 'Cancelled' && $sched->cancelled_at) {
                $prevStatus = is_array($sched->cancellation_snapshot) ? ($sched->cancellation_snapshot['previous_status'] ?? null) : null;
                $events->push([
                    'sort_ts'           => $sched->cancelled_at->getTimestamp(),
                    'sort_id'           => 0,
                    'event_name'        => 'OR Schedule Cancelled',
                    'previous_status'   => $prevStatus,
                    'new_status'        => 'Cancelled',
                    'reason_or_remarks' => $sched->cancellation_reason ?: 'OR schedule cancelled.',
                    'performed_by'      => $sched->cancelledBy?->name ?? 'SORS Coordinator',
                    'timestamp'         => $sched->cancelled_at,
                    'badge_class'       => 'bg-danger',
                    'record_ref'        => $sched->schedule_no,
                    'audit_log_id'      => null,
                ]);
            }

            $hasStartLog = $schedLogs->contains(fn ($l) => in_array($l->action, ['Surgery Started', 'Emergency Surgery Started Without Admin Approval'], true));
            if (! $hasStartLog && $sched->actual_start) {
                $isOverride = (bool) $sched->emergency_override_used;
                $events->push([
                    'sort_ts'           => $sched->actual_start->getTimestamp(),
                    'sort_id'           => 0,
                    'event_name'        => $isOverride ? 'Emergency Surgery Started Without Admin Approval' : 'Surgery Started',
                    'previous_status'   => 'Scheduled',
                    'new_status'        => 'In Progress',
                    'reason_or_remarks' => $isOverride
                        ? ('Emergency Override Justification: ' . ($sched->emergency_justification ?: 'Recorded'))
                        : 'Operation started in OR.',
                    'performed_by'      => $sched->emergencyStartedBy?->name ?? 'SORS Staff',
                    'timestamp'         => $sched->actual_start,
                    'badge_class'       => $isOverride ? 'bg-danger' : 'bg-primary',
                    'record_ref'        => $sched->schedule_no,
                    'audit_log_id'      => null,
                ]);
            }

            $hasCompleteLog = $schedLogs->contains(fn ($l) => $l->action === 'Surgery Completed');
            if (! $hasCompleteLog && $sched->actual_end) {
                $events->push([
                    'sort_ts'           => $sched->actual_end->getTimestamp(),
                    'sort_id'           => 0,
                    'event_name'        => 'Surgery Completed',
                    'previous_status'   => 'In Progress',
                    'new_status'        => 'Completed',
                    'reason_or_remarks' => 'Surgical procedure marked completed.',
                    'performed_by'      => 'SORS Staff',
                    'timestamp'         => $sched->actual_end,
                    'badge_class'       => 'bg-success',
                    'record_ref'        => $sched->schedule_no,
                    'audit_log_id'      => null,
                ]);
            }
        }

        return $events
            ->sortBy([
                ['sort_ts', 'asc'],
                ['sort_id', 'asc'],
            ])
            ->values();
    }

    /**
     * Build chronological lifecycle events for a SurgerySchedule (delegating to its clinical SurgeryRequest when present).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function buildForSchedule(SurgerySchedule $surgerySchedule): Collection
    {
        if ($surgerySchedule->surgeryRequest) {
            return $this->buildForRequest($surgerySchedule->surgeryRequest);
        }

        $logs = ActivityLog::with('user')
            ->where('module', 'Surgery')
            ->where('loggable_type', SurgerySchedule::class)
            ->where('loggable_id', $surgerySchedule->id)
            ->orderBy('logged_at')
            ->orderBy('id')
            ->get();

        return $logs->map(function (ActivityLog $log) use ($surgerySchedule) {
            $parsed = self::parseLogDescription((string) $log->action, (string) $log->description);
            $timestamp = $log->logged_at ? Carbon::parse($log->logged_at) : ($log->created_at ? Carbon::parse($log->created_at) : null);

            return [
                'sort_ts'           => $timestamp?->getTimestamp() ?? 0,
                'sort_id'           => (int) $log->id,
                'event_name'        => $log->action,
                'previous_status'   => $parsed['previous_status'],
                'new_status'        => $parsed['new_status'],
                'reason_or_remarks' => $parsed['remarks'] ?? $log->description,
                'performed_by'      => $log->user?->name ?? 'System',
                'timestamp'         => $timestamp,
                'badge_class'       => self::badgeClassForAction((string) $log->action),
                'record_ref'        => $surgerySchedule->schedule_no,
                'audit_log_id'      => $log->id,
            ];
        })->values();
    }

    /**
     * Extract structured previous_status, new_status, and remarks from recorded ActivityLog descriptions.
     *
     * @return array{previous_status: ?string, new_status: ?string, remarks: ?string}
     */
    public static function parseLogDescription(string $action, string $description): array
    {
        $prev = null;
        $next = null;
        $remarks = $description;

        // Pattern 1: "(Prev -> Next)"
        if (preg_match('/\(([^()]+?)\s*->\s*([^()]+?)\)/', $description, $m)) {
            $prev = trim($m[1]);
            $next = trim($m[2]);
        }
        // Pattern 2: "from [Prev] to [Next]"
        elseif (preg_match('/from\s+\[([^\]]+)\]\s+to\s+\[([^\]]+)\]/i', $description, $m)) {
            $prev = trim($m[1]);
            $next = trim($m[2]);
        }

        // Extract explicit trailing Reason / Remarks / Justification if present
        if (preg_match('/(?:Reason|Remarks|Justification):\s*(.+)$/i', $description, $rm)) {
            $remarks = trim($rm[1]);
        }

        // Deterministic fallback for well-known transitions if not embedded in description
        if ($next === null) {
            $next = match ($action) {
                'Surgery Request Created'                         => 'Pending',
                'Surgery Request Accepted'                        => 'Accepted',
                'Surgery Request Returned for Clarification'      => 'Returned for Clarification',
                'Surgery Request Rejected'                        => 'Rejected',
                'Surgery Request Cancelled'                       => 'Cancelled',
                'Surgery Scheduled'                               => 'Scheduled (Pending Approval)',
                'Replacement OR Schedule Submitted for Approval'  => 'Pending Approval',
                'OR Schedule Resubmitted for Approval'            => 'Pending Approval',
                'OR Schedule Approved'                            => 'Approved',
                'OR Schedule Revision Requested'                  => 'Revision Requested',
                'OR Schedule Rejected'                            => 'Rejected',
                'OR Schedule Postponed'                           => 'Postponed',
                'OR Schedule Cancelled', 'Surgery Cancelled'      => 'Cancelled',
                'Surgery Delay Reported'                          => 'Delayed',
                'Surgery Started', 'Emergency Surgery Started Without Admin Approval' => 'In Progress',
                'Surgery Completed'                               => 'Completed',
                default                                           => null,
            };
        }

        return [
            'previous_status' => $prev,
            'new_status'      => $next,
            'remarks'         => $remarks,
        ];
    }

    public static function badgeClassForAction(string $action): string
    {
        return match (true) {
            str_contains($action, 'Emergency') => 'bg-danger',
            str_contains($action, 'Cancelled') || str_contains($action, 'Rejected') => 'bg-danger',
            str_contains($action, 'Postponed') => 'bg-secondary',
            str_contains($action, 'Delay') || str_contains($action, 'Revision') || str_contains($action, 'Clarification') || str_contains($action, 'Concern') => 'bg-warning text-dark',
            str_contains($action, 'Approved') || str_contains($action, 'Completed') || str_contains($action, 'Accepted') => 'bg-success',
            str_contains($action, 'Started') => 'bg-primary',
            default => 'bg-info text-dark',
        };
    }
}
