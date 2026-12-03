<?php

namespace App\Http\Controllers\Surgery;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SurgeryRequest;
use App\Models\SurgerySchedule;
use App\Models\SurgeryScheduleDelay;
use App\Models\User;
use App\Services\Surgery\SorsLifecycleTimelineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Strictly READ-ONLY SORS Lifecycle & Audit Monitoring Controller for Super Admin and Admin oversight.
 * Exposes zero mutation routes or actions.
 */
class SorsMonitoringController extends Controller
{
    public const VALID_TABS = [
        'cancelled-requests',
        'cancelled-schedules',
        'postponements',
        'delays',
        'approval-history',
        'emergency-overrides',
    ];

    public const APPROVAL_AUDIT_ACTIONS = [
        'OR Schedule Approved',
        'OR Schedule Revision Requested',
        'OR Schedule Rejected',
        'OR Schedule Resubmitted for Approval',
        'OR Schedule Approval Updated',
    ];

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(['super_admin', 'admin'])) {
            abort(403, 'Unauthorized. SORS Lifecycle Monitoring is restricted to Super Admin and Hospital Admin.');
        }

        $activeTab = (string) $request->input('tab', 'cancelled-requests');
        if (! in_array($activeTab, self::VALID_TABS, true)) {
            $activeTab = 'cancelled-requests';
        }

        $search         = trim((string) $request->input('search', ''));
        $dateFrom       = $request->input('date_from');
        $dateTo         = $request->input('date_to');
        $urgency        = $request->input('urgency');
        $approvalFilter = $request->input('approval_status');

        $hasOverrideCol = Schema::hasColumn('surgery_schedules', 'emergency_override_used');
        $hasReplacesCol = Schema::hasColumn('surgery_schedules', 'replaces_schedule_id');
        $hasDelaysTable = Schema::hasTable('surgery_schedule_delays');

        // Live database tab counts (never hardcoded)
        $tabCounts = [
            'cancelled-requests'  => SurgeryRequest::where('status', 'Cancelled')->count(),
            'cancelled-schedules' => SurgerySchedule::where('status', 'Cancelled')->count(),
            'postponements'       => SurgerySchedule::where('status', 'Postponed')->count(),
            'delays'              => $hasDelaysTable ? SurgeryScheduleDelay::count() : 0,
            'approval-history'    => ActivityLog::where('module', 'Surgery')
                ->where('loggable_type', SurgerySchedule::class)
                ->whereIn('action', self::APPROVAL_AUDIT_ACTIONS)
                ->count(),
            'emergency-overrides' => $hasOverrideCol
                ? SurgerySchedule::where('emergency_override_used', true)->count()
                : 0,
        ];

        $records = null;
        $cancelPreviousStatuses = [];
        $scheduleMap = collect();
        $overrideAuditLogs = collect();

        switch ($activeTab) {
            case 'cancelled-requests':
                $query = SurgeryRequest::with([
                    'patient',
                    'doctor',
                    'cancelledBy',
                    'cancellationRequestedBy',
                    'schedule.operatingRoom',
                    'schedule.doctorCancellationReviewedBy',
                    'schedules.operatingRoom',
                    'schedules.doctorCancellationReviewedBy',
                ])->where('status', 'Cancelled');

                if ($search !== '') {
                    $query->where(function ($q) use ($search) {
                        $q->where('request_no', 'like', "%{$search}%")
                            ->orWhere('procedure_name', 'like', "%{$search}%")
                            ->orWhere('cancellation_reason', 'like', "%{$search}%")
                            ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('patient_no', 'like', "%{$search}%"));
                    });
                }
                if ($urgency) {
                    $query->where('urgency', $urgency);
                }
                if ($dateFrom) {
                    $query->whereDate('cancelled_at', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $query->whereDate('cancelled_at', '<=', $dateTo);
                }

                $records = $query->orderByDesc('cancelled_at')->orderByDesc('id')->paginate(15)->withQueryString();

                $reqIds = $records->getCollection()->pluck('id')->all();
                if (! empty($reqIds)) {
                    $cancelLogs = ActivityLog::where('module', 'Surgery')
                        ->where('loggable_type', SurgeryRequest::class)
                        ->whereIn('loggable_id', $reqIds)
                        ->where('action', 'Surgery Request Cancelled')
                        ->orderByDesc('id')
                        ->get()
                        ->groupBy('loggable_id');

                    foreach ($cancelLogs as $reqId => $group) {
                        $parsed = SorsLifecycleTimelineService::parseLogDescription(
                            (string) $group->first()->action,
                            (string) $group->first()->description
                        );
                        $cancelPreviousStatuses[$reqId] = $parsed['previous_status'];
                    }
                }
                break;

            case 'cancelled-schedules':
                $query = SurgerySchedule::with([
                    'surgeryRequest.patient',
                    'surgeryRequest.doctor',
                    'operatingRoom',
                    'surgicalTeam.surgeon',
                    'cancelledBy',
                ])->where('status', 'Cancelled');

                if ($search !== '') {
                    $query->where(function ($q) use ($search) {
                        $q->where('cancellation_reason', 'like', "%{$search}%")
                            ->orWhereHas('surgeryRequest', fn ($sr) => $sr->where('request_no', 'like', "%{$search}%")
                                ->orWhere('procedure_name', 'like', "%{$search}%")
                                ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%")
                                    ->orWhere('patient_no', 'like', "%{$search}%")));
                    });
                }
                if ($urgency) {
                    $query->whereHas('surgeryRequest', fn ($sr) => $sr->where('urgency', $urgency));
                }
                if ($dateFrom) {
                    $query->whereDate('cancelled_at', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $query->whereDate('cancelled_at', '<=', $dateTo);
                }

                $records = $query->orderByDesc('cancelled_at')->orderByDesc('id')->paginate(15)->withQueryString();
                break;

            case 'postponements':
                $relations = [
                    'surgeryRequest.patient',
                    'surgeryRequest.doctor',
                    'operatingRoom',
                    'postponedBy',
                    'approvedBy',
                ];
                if ($hasReplacesCol) {
                    $relations[] = 'replacementSchedule.operatingRoom';
                    $relations[] = 'replacementSchedule.approvedBy';
                }

                $query = SurgerySchedule::with($relations)->where('status', 'Postponed');

                if ($search !== '') {
                    $query->where(function ($q) use ($search) {
                        $q->where('postponement_reason', 'like', "%{$search}%")
                            ->orWhereHas('surgeryRequest', fn ($sr) => $sr->where('request_no', 'like', "%{$search}%")
                                ->orWhere('procedure_name', 'like', "%{$search}%")
                                ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%")
                                    ->orWhere('patient_no', 'like', "%{$search}%")));
                    });
                }
                if ($urgency) {
                    $query->whereHas('surgeryRequest', fn ($sr) => $sr->where('urgency', $urgency));
                }
                if ($approvalFilter && $hasReplacesCol) {
                    $query->whereHas('replacementSchedule', function ($rq) use ($approvalFilter) {
                        if ($approvalFilter === 'Pending Approval') {
                            $rq->where('approval_status', 'Pending Approval')->orWhereNull('approval_status');
                        } else {
                            $rq->where('approval_status', $approvalFilter);
                        }
                    });
                }
                if ($dateFrom) {
                    $query->whereDate('postponed_at', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $query->whereDate('postponed_at', '<=', $dateTo);
                }

                $records = $query->orderByDesc('postponed_at')->orderByDesc('id')->paginate(15)->withQueryString();
                break;

            case 'delays':
                if ($hasDelaysTable) {
                    $query = SurgeryScheduleDelay::with([
                        'surgerySchedule.surgeryRequest.patient',
                        'surgerySchedule.operatingRoom',
                        'reportedBy',
                    ]);

                    if ($search !== '') {
                        $query->where(function ($q) use ($search) {
                            $q->where('delay_reason', 'like', "%{$search}%")
                                ->orWhereHas('surgerySchedule.surgeryRequest', fn ($sr) => $sr->where('request_no', 'like', "%{$search}%")
                                    ->orWhere('procedure_name', 'like', "%{$search}%")
                                    ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$search}%")
                                        ->orWhere('last_name', 'like', "%{$search}%")
                                        ->orWhere('patient_no', 'like', "%{$search}%")));
                        });
                    }
                    if ($urgency) {
                        $query->whereHas('surgerySchedule.surgeryRequest', fn ($sr) => $sr->where('urgency', $urgency));
                    }
                    if ($dateFrom) {
                        $query->whereDate('reported_at', '>=', $dateFrom);
                    }
                    if ($dateTo) {
                        $query->whereDate('reported_at', '<=', $dateTo);
                    }

                    $records = $query->orderByDesc('reported_at')->orderByDesc('id')->paginate(15)->withQueryString();
                } else {
                    $records = SurgerySchedule::whereRaw('1 = 0')->paginate(15);
                }
                break;

            case 'approval-history':
                $query = ActivityLog::with('user')
                    ->where('module', 'Surgery')
                    ->where('loggable_type', SurgerySchedule::class)
                    ->whereIn('action', self::APPROVAL_AUDIT_ACTIONS);

                if ($search !== '') {
                    $matchingSchedIds = SurgerySchedule::whereHas('surgeryRequest', function ($sr) use ($search) {
                        $sr->where('request_no', 'like', "%{$search}%")
                            ->orWhere('procedure_name', 'like', "%{$search}%")
                            ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('patient_no', 'like', "%{$search}%"));
                    })->pluck('id')->all();

                    $query->where(function ($q) use ($search, $matchingSchedIds) {
                        $q->where('description', 'like', "%{$search}%")
                            ->orWhere('action', 'like', "%{$search}%");
                        if (! empty($matchingSchedIds)) {
                            $q->orWhereIn('loggable_id', $matchingSchedIds);
                        }
                    });
                }
                if ($approvalFilter) {
                    $actionMatch = match ($approvalFilter) {
                        'Approved'           => ['OR Schedule Approved'],
                        'Revision Requested' => ['OR Schedule Revision Requested'],
                        'Rejected'           => ['OR Schedule Rejected'],
                        'Pending Approval'   => ['OR Schedule Resubmitted for Approval'],
                        default              => self::APPROVAL_AUDIT_ACTIONS,
                    };
                    $query->whereIn('action', $actionMatch);
                }
                if ($dateFrom) {
                    $query->whereDate('logged_at', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $query->whereDate('logged_at', '<=', $dateTo);
                }

                $records = $query->orderByDesc('logged_at')->orderByDesc('id')->paginate(15)->withQueryString();

                $schedIds = $records->getCollection()->pluck('loggable_id')->filter()->unique()->all();
                if (! empty($schedIds)) {
                    $scheduleMap = SurgerySchedule::with(['surgeryRequest.patient', 'operatingRoom'])
                        ->whereIn('id', $schedIds)
                        ->get()
                        ->keyBy('id');
                }
                break;

            case 'emergency-overrides':
                if ($hasOverrideCol) {
                    $query = SurgerySchedule::with([
                        'surgeryRequest.patient',
                        'surgeryRequest.doctor',
                        'operatingRoom',
                        'emergencyStartedBy',
                    ])->where('emergency_override_used', true);

                    if ($search !== '') {
                        $query->where(function ($q) use ($search) {
                            $q->where('emergency_justification', 'like', "%{$search}%")
                                ->orWhereHas('surgeryRequest', fn ($sr) => $sr->where('request_no', 'like', "%{$search}%")
                                    ->orWhere('procedure_name', 'like', "%{$search}%")
                                    ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$search}%")
                                        ->orWhere('last_name', 'like', "%{$search}%")
                                        ->orWhere('patient_no', 'like', "%{$search}%")));
                        });
                    }
                    if ($dateFrom) {
                        $query->whereDate('emergency_started_at', '>=', $dateFrom);
                    }
                    if ($dateTo) {
                        $query->whereDate('emergency_started_at', '<=', $dateTo);
                    }

                    $records = $query->orderByDesc('emergency_started_at')->orderByDesc('id')->paginate(15)->withQueryString();

                    $ovIds = $records->getCollection()->pluck('id')->all();
                    if (! empty($ovIds)) {
                        $overrideAuditLogs = ActivityLog::with('user')
                            ->where('module', 'Surgery')
                            ->where('loggable_type', SurgerySchedule::class)
                            ->whereIn('loggable_id', $ovIds)
                            ->where('action', 'Emergency Surgery Started Without Admin Approval')
                            ->orderByDesc('id')
                            ->get()
                            ->keyBy('loggable_id');
                    }
                } else {
                    $records = SurgerySchedule::whereRaw('1 = 0')->paginate(15);
                }
                break;
        }

        $urgencies        = SurgeryRequest::URGENCIES;
        $approvalStatuses = SurgerySchedule::APPROVAL_STATUSES;

        return view('surgery.monitoring.index', compact(
            'activeTab',
            'tabCounts',
            'records',
            'cancelPreviousStatuses',
            'scheduleMap',
            'overrideAuditLogs',
            'urgencies',
            'approvalStatuses'
        ));
    }
}
