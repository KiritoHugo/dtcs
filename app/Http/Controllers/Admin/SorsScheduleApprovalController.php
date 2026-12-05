<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SurgerySchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * SorsScheduleApprovalController — Dedicated Hospital Operations Admin queue
 * for reviewing and approving proposed SORS Operating Room schedules.
 *
 * Strictly reuses the existing SurgerySchedule model, SurgerySchedulePolicy::approve(),
 * and SurgeryScheduleController::approve() (PATCH surgery.schedules.approve) endpoint.
 */
class SorsScheduleApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $hasApprovalCol = Schema::hasColumn('surgery_schedules', 'approval_status');
        $statusFilter   = (string) $request->input('status', 'Pending Approval');
        $urgencyFilter  = (string) $request->input('urgency', '');
        $search         = trim((string) $request->input('search', ''));

        $allowedStatuses = ['Pending Approval', 'Revision Requested', 'Approved', 'Rejected', 'All'];
        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = 'Pending Approval';
        }

        // KPI counts across schedules
        $pendingCount  = 0;
        $revisionCount = 0;
        $approvedCount = 0;
        $rejectedCount = 0;
        $totalCount    = SurgerySchedule::count();

        if ($hasApprovalCol) {
            $pendingCount = SurgerySchedule::whereNotIn('status', ['Completed', 'Cancelled', 'Postponed'])
                ->where(function ($q) {
                    $q->where('approval_status', 'Pending Approval')
                      ->orWhereNull('approval_status');
                })
                ->count();

            $revisionCount = SurgerySchedule::whereNotIn('status', ['Completed', 'Cancelled', 'Postponed'])
                ->where('approval_status', 'Revision Requested')
                ->count();

            $approvedCount = SurgerySchedule::where('approval_status', 'Approved')->count();
            $rejectedCount = SurgerySchedule::where('approval_status', 'Rejected')->count();
        }

        $query = SurgerySchedule::with([
            'surgeryRequest.patient',
            'surgeryRequest.doctor',
            'operatingRoom',
            'surgicalTeam.surgeon',
            'scheduledBy',
            'approvedBy',
        ]);

        if ($hasApprovalCol && $statusFilter !== 'All') {
            if ($statusFilter === 'Pending Approval') {
                $query->whereNotIn('status', ['Completed', 'Cancelled', 'Postponed'])
                      ->where(function ($q) {
                          $q->where('approval_status', 'Pending Approval')
                            ->orWhereNull('approval_status');
                      });
            } elseif ($statusFilter === 'Revision Requested') {
                $query->whereNotIn('status', ['Completed', 'Cancelled', 'Postponed'])
                      ->where('approval_status', 'Revision Requested');
            } else {
                $query->where('approval_status', $statusFilter);
            }
        }

        if ($urgencyFilter !== '' && in_array($urgencyFilter, ['Elective', 'Urgent', 'Emergency'], true)) {
            $query->whereHas('surgeryRequest', fn ($q) => $q->where('urgency', $urgencyFilter));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $numericId = preg_replace('/[^0-9]/', '', $search);
                if ($numericId !== '') {
                    $q->orWhere('id', (int) $numericId);
                }

                $q->orWhereHas('surgeryRequest', function ($rq) use ($search) {
                    $rq->where('request_no', 'like', "%{$search}%")
                       ->orWhere('procedure_name', 'like', "%{$search}%")
                       ->orWhereHas('patient', function ($pq) use ($search) {
                           $pq->where('patient_no', 'like', "%{$search}%")
                              ->orWhere('first_name', 'like', "%{$search}%")
                              ->orWhere('last_name', 'like', "%{$search}%");
                       });
                })
                ->orWhereHas('operatingRoom', fn ($oq) => $oq->where('name', 'like', "%{$search}%"))
                ->orWhereHas('surgicalTeam', function ($tq) use ($search) {
                    $tq->where('name', 'like', "%{$search}%")
                       ->orWhereHas('surgeon', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
                });
            });
        }

        // Prioritize urgent/upcoming pending schedules chronologically, latest reviewed first for history tabs
        if (in_array($statusFilter, ['Pending Approval', 'Revision Requested'], true)) {
            $query->orderBy('scheduled_at', 'asc')->orderBy('created_at', 'asc');
        } else {
            $query->orderByDesc('approved_at')->orderByDesc('id');
        }

        $schedules = $query->paginate(15)->withQueryString();

        $recentApprovalHistory = ActivityLog::with('user')
            ->where('loggable_type', SurgerySchedule::class)
            ->whereIn('action', [
                'OR Schedule Approved',
                'OR Schedule Revision Requested',
                'OR Schedule Rejected',
                'OR Schedule Resubmitted for Approval',
            ])
            ->orderByDesc('logged_at')
            ->orderByDesc('id')
            ->take(10)
            ->get();

        $counts = [
            'pending'  => $pendingCount,
            'revision' => $revisionCount,
            'approved' => $approvedCount,
            'rejected' => $rejectedCount,
            'total'    => $totalCount,
        ];

        return view('admin.sors_approvals.index', compact(
            'schedules',
            'counts',
            'statusFilter',
            'urgencyFilter',
            'search',
            'recentApprovalHistory'
        ));
    }
}
