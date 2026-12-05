<?php

namespace App\Http\Controllers\Surgery;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSurgeryScheduleRequest;
use App\Models\ActivityLog;
use App\Models\OperatingRoom;
use App\Models\SurgeryRequest;
use App\Models\SurgerySchedule;
use App\Models\SurgeryScheduleDelay;
use App\Models\SurgicalTeam;
use App\Models\User;
use App\Services\Surgery\SorsLifecycleTimelineService;
use App\Services\Surgery\SorsNotificationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * SurgeryScheduleController — OR Coordinator schedules and manages surgery events;
 * OR Staff view assigned schedules and update OR readiness and operational statuses.
 */
class SurgeryScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SurgerySchedule::class);

        /** @var User $user */
        $user = Auth::user();

        $relations = [
            'surgeryRequest.patient',
            'surgeryRequest.doctor',
            'operatingRoom',
            'surgicalTeam.surgeon',
            'surgicalTeam.members.user',
            'scheduledBy',
            'readinessUpdatedBy',
        ];
        if (Schema::hasColumn('surgery_schedules', 'approved_by')) {
            $relations[] = 'approvedBy';
        }
        if (Schema::hasColumn('surgery_schedules', 'replaces_schedule_id')) {
            $relations[] = 'replacesSchedule.operatingRoom';
            $relations[] = 'replacementSchedule.operatingRoom';
            $relations[] = 'cancelledBy';
            $relations[] = 'postponedBy';
        }
        if (Schema::hasColumn('surgery_schedules', 'emergency_started_by')) {
            $relations[] = 'emergencyStartedBy';
        }
        if (Schema::hasTable('surgery_schedule_delays')) {
            $relations[] = 'delays';
        }

        $query = SurgerySchedule::with($relations)->visibleTo($user);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('surgeryRequest', function ($sq) use ($search) {
                    $sq->where('request_no', 'like', "%{$search}%")
                        ->orWhere('procedure_name', 'like', "%{$search}%")
                        ->orWhereHas('patient', function ($pq) use ($search) {
                            $pq->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('patient_no', 'like', "%{$search}%");
                        });
                });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('urgency')) {
            $query->whereHas('surgeryRequest', fn ($sq) => $sq->where('urgency', $request->urgency));
        }

        if ($request->filled('event_type')) {
            match ($request->event_type) {
                'emergency_override'   => Schema::hasColumn('surgery_schedules', 'emergency_override_used')
                    ? $query->where('emergency_override_used', true)
                    : null,
                'postponed'            => $query->where('status', 'Postponed'),
                'replacement'          => Schema::hasColumn('surgery_schedules', 'replaces_schedule_id')
                    ? $query->whereNotNull('replaces_schedule_id')
                    : null,
                'delayed'              => Schema::hasTable('surgery_schedule_delays')
                    ? $query->where(fn ($dq) => $dq->where('status', 'Delayed')->orWhereHas('delays'))
                    : $query->where('status', 'Delayed'),
                'cancelled'            => $query->where('status', 'Cancelled'),
                'doctor_cancel_review' => Schema::hasColumn('surgery_schedules', 'doctor_cancellation_review_required')
                    ? $query->where('doctor_cancellation_review_required', true)
                    : null,
                default                => null,
            };
        }

        if ($request->filled('approval_status') && Schema::hasColumn('surgery_schedules', 'approval_status')) {
            $approvalFilter = $request->approval_status;
            if ($approvalFilter === 'Pending Approval') {
                $query->where(function ($aq) {
                    $aq->where('approval_status', 'Pending Approval')
                        ->orWhereNull('approval_status');
                });
            } elseif ($approvalFilter === 'Revision Requested') {
                $query->whereIn('approval_status', ['Revision Requested', 'Needs Revision']);
            } else {
                $query->where('approval_status', $approvalFilter);
            }
        }

        if ($request->filled('operating_room_id')) {
            $query->where('operating_room_id', $request->operating_room_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('scheduled_at', $request->date);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('scheduled_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('scheduled_at', '<=', $request->date_to);
        }

        $schedules        = $query->latest('scheduled_at')->paginate(15)->withQueryString();
        $operatingRooms   = OperatingRoom::where('is_active', true)->get();
        $statuses         = ['Scheduled', 'Delayed', 'In Progress', 'Completed', 'Postponed', 'Cancelled'];
        $approvalStatuses = SurgerySchedule::APPROVAL_STATUSES;
        $urgencies        = SurgeryRequest::URGENCIES;

        $pendingApprovalCount = 0;
        if (Schema::hasColumn('surgery_schedules', 'approval_status')) {
            $pendingApprovalCount = SurgerySchedule::visibleTo($user)
                ->whereNotIn('status', ['Completed', 'Cancelled', 'Postponed'])
                ->where(function ($aq) {
                    $aq->where('approval_status', 'Pending Approval')
                        ->orWhereNull('approval_status');
                })
                ->count();
        }

        return view('surgery.schedules.index', compact(
            'schedules',
            'operatingRooms',
            'statuses',
            'approvalStatuses',
            'urgencies',
            'pendingApprovalCount'
        ));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', SurgerySchedule::class);

        $this->ensureRoomsAndTeamsExist();

        $selectedRequestId = $request->query('request');

        // Display ONLY eligible Accepted Doctor surgery requests without an active or completed OR schedule
        $acceptedRequests = SurgeryRequest::where('status', 'Accepted')
            ->whereDoesntHave('schedules', function ($q) {
                $q->whereIn('status', ['Scheduled', 'Delayed', 'In Progress', 'Completed']);
            })
            ->with(['patient', 'doctor'])
            ->orderByRaw("FIELD(urgency, 'Emergency', 'Urgent', 'Elective')")
            ->latest('requested_at')
            ->get();

        $operatingRooms = OperatingRoom::where('is_active', true)->orderBy('name')->get();
        $surgicalTeams  = SurgicalTeam::where('is_active', true)->with('surgeon')->orderBy('name')->get();

        return view('surgery.schedules.create', compact('acceptedRequests', 'operatingRooms', 'surgicalTeams', 'selectedRequestId'));
    }

    public function store(StoreSurgeryScheduleRequest $request): RedirectResponse
    {
        $this->authorize('create', SurgerySchedule::class);

        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            $room = OperatingRoom::where('id', $validated['operating_room_id'])->lockForUpdate()->firstOrFail();
            if (! $room->is_active || $room->status === 'Under Maintenance') {
                throw ValidationException::withMessages([
                    'operating_room_id' => 'The selected Operating Room is unavailable or under maintenance.',
                ]);
            }

            $surgeryRequest = SurgeryRequest::where('id', $validated['surgery_request_id'])->lockForUpdate()->firstOrFail();
            if ($surgeryRequest->status !== 'Accepted') {
                throw ValidationException::withMessages([
                    'surgery_request_id' => 'Only Accepted surgery requests can be scheduled in an Operating Room.',
                ]);
            }

            // Atomic duplicate-schedule protection under row lock
            $hasActiveOrCompleted = SurgerySchedule::where('surgery_request_id', $surgeryRequest->id)
                ->whereIn('status', ['Scheduled', 'Delayed', 'In Progress', 'Completed'])
                ->lockForUpdate()
                ->exists();
            if ($hasActiveOrCompleted) {
                throw ValidationException::withMessages([
                    'surgery_request_id' => 'This surgery request already has an active or completed operating room schedule.',
                ]);
            }

            $roomConflict = SurgerySchedule::findRoomConflict(
                (int) $validated['operating_room_id'],
                $validated['scheduled_at'],
                (int) $validated['duration_minutes']
            );
            if ($roomConflict) {
                throw ValidationException::withMessages([
                    'operating_room_id' => "Operating Room conflict: {$room->name} is already booked during this time window.",
                ]);
            }

            $teamConflict = SurgerySchedule::findTeamConflict(
                isset($validated['surgical_team_id']) ? (int) $validated['surgical_team_id'] : null,
                $validated['scheduled_at'],
                (int) $validated['duration_minutes']
            );
            if ($teamConflict) {
                throw ValidationException::withMessages([
                    'surgical_team_id' => 'Surgical Team conflict: the selected team is already booked during this time window.',
                ]);
            }

            $createPayload = [
                'surgery_request_id' => (int) $surgeryRequest->id,
                'operating_room_id'  => (int) $validated['operating_room_id'],
                'surgical_team_id'   => isset($validated['surgical_team_id']) && $validated['surgical_team_id'] !== ''
                    ? (int) $validated['surgical_team_id']
                    : null,
                'scheduled_at'       => $validated['scheduled_at'],
                'duration_minutes'   => (int) $validated['duration_minutes'],
                'notes'              => $validated['notes'] ?? null,
                'scheduled_by'       => Auth::id(),
                'status'             => 'Scheduled',
                'readiness_status'   => 'Pending Prep',
            ];
            if (Schema::hasColumn('surgery_schedules', 'approval_status')) {
                $createPayload['approval_status'] = 'Pending Approval';
            }

            $schedule = SurgerySchedule::create($createPayload);

            // Preserve clinical SurgeryRequest status as Accepted (separate from operational schedule status)
            $reqLabel = $surgeryRequest->request_no ?? ('#' . $surgeryRequest->id);

            ActivityLog::create([
                'user_id'       => Auth::id(),
                'action'        => 'Surgery Scheduled',
                'module'        => 'Surgery',
                'severity'      => ActivityLog::SEVERITY_INFO,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => "Surgery schedule created for accepted request [{$reqLabel}].",
                'loggable_type' => SurgerySchedule::class,
                'loggable_id'   => $schedule->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);
        });

        return redirect()->route('surgery.schedules.index')
            ->with('success', 'Surgery scheduled successfully and submitted for Admin approval.');
    }

    public function show(SurgerySchedule $surgerySchedule, SorsLifecycleTimelineService $timelineService): View
    {
        $this->authorize('view', $surgerySchedule);

        $relations = [
            'surgeryRequest.patient',
            'surgeryRequest.doctor',
            'surgeryRequest.cancelledBy',
            'surgeryRequest.cancellationRequestedBy',
            'operatingRoom',
            'surgicalTeam.surgeon',
            'surgicalTeam.members.user',
            'scheduledBy',
            'readinessUpdatedBy',
        ];
        if (Schema::hasColumn('surgery_schedules', 'approved_by')) {
            $relations[] = 'approvedBy';
        }
        if (Schema::hasColumn('surgery_schedules', 'emergency_started_by')) {
            $relations[] = 'emergencyStartedBy';
        }
        if (Schema::hasColumn('surgery_schedules', 'cancelled_by')) {
            $relations[] = 'cancelledBy';
            $relations[] = 'postponedBy';
            $relations[] = 'replacesSchedule.operatingRoom';
            $relations[] = 'replacementSchedule.operatingRoom';
            $relations[] = 'doctorCancellationReviewedBy';
        }
        if (Schema::hasTable('surgery_schedule_delays')) {
            $relations[] = 'delays.reportedBy';
        }
        $surgerySchedule->load($relations);

        $roomConflict = null;
        $teamConflict = null;
        if (! in_array($surgerySchedule->status, ['Completed', 'Cancelled', 'Postponed'], true) && $surgerySchedule->scheduled_at) {
            if ($surgerySchedule->operating_room_id) {
                $roomConflict = SurgerySchedule::findRoomConflict(
                    (int) $surgerySchedule->operating_room_id,
                    $surgerySchedule->scheduled_at,
                    (int) ($surgerySchedule->duration_minutes ?? 60),
                    (int) $surgerySchedule->id
                );
            }
            if ($surgerySchedule->surgical_team_id) {
                $teamConflict = SurgerySchedule::findTeamConflict(
                    (int) $surgerySchedule->surgical_team_id,
                    $surgerySchedule->scheduled_at,
                    (int) ($surgerySchedule->duration_minutes ?? 60),
                    (int) $surgerySchedule->id
                );
            }
        }

        $scheduleChain = $surgerySchedule->surgeryRequest
            ? $surgerySchedule->surgeryRequest->schedules()
                ->with(['operatingRoom', 'surgicalTeam.surgeon', 'approvedBy', 'postponedBy', 'cancelledBy', 'delays.reportedBy'])
                ->get()
            : collect([$surgerySchedule]);

        $chainIds = $scheduleChain->pluck('id')->all();

        $approvalHistory = ActivityLog::with('user')
            ->where('loggable_type', SurgerySchedule::class)
            ->whereIn('loggable_id', ! empty($chainIds) ? $chainIds : [$surgerySchedule->id])
            ->whereIn('action', [
                'Surgery Scheduled',
                'Surgery Rescheduled',
                'OR Schedule Approved',
                'OR Schedule Revision Requested',
                'OR Schedule Rejected',
                'OR Schedule Resubmitted for Approval',
                'OR Schedule Approval Updated',
                'OR Schedule Cancelled',
                'Surgery Cancelled',
                'OR Schedule Postponed',
                'Replacement OR Schedule Submitted for Approval',
                'Surgery Delay Reported',
                'Emergency Surgery Started Without Admin Approval',
            ])
            ->orderByDesc('logged_at')
            ->get();

        $operatingRooms = OperatingRoom::where('is_active', true)->orderBy('name')->get();
        $surgicalTeams  = SurgicalTeam::where('is_active', true)->with('surgeon')->orderBy('name')->get();
        $lifecycleTimeline = $timelineService->buildForSchedule($surgerySchedule);

        return view('surgery.schedules.show', compact(
            'surgerySchedule',
            'roomConflict',
            'teamConflict',
            'approvalHistory',
            'scheduleChain',
            'operatingRooms',
            'surgicalTeams',
            'lifecycleTimeline'
        ));
    }

    public function edit(SurgerySchedule $surgerySchedule): View
    {
        if (in_array($surgerySchedule->status, ['Completed', 'Cancelled'], true)) {
            abort(422, "Cannot edit a surgery schedule with status [{$surgerySchedule->status}].");
        }

        $this->authorize('update', $surgerySchedule);

        $this->ensureRoomsAndTeamsExist();

        $surgerySchedule->load('surgeryRequest.patient', 'surgeryRequest.doctor', 'operatingRoom', 'surgicalTeam.surgeon');

        $operatingRooms = OperatingRoom::where('is_active', true)->orderBy('name')->get();
        $surgicalTeams  = SurgicalTeam::where('is_active', true)->with('surgeon')->orderBy('name')->get();

        return view('surgery.schedules.edit', compact('surgerySchedule', 'operatingRooms', 'surgicalTeams'));
    }

    public function update(StoreSurgeryScheduleRequest $request, SurgerySchedule $surgerySchedule): RedirectResponse
    {
        if (in_array($surgerySchedule->status, ['Completed', 'Cancelled'], true)) {
            abort(422, "Cannot modify a surgery schedule with status [{$surgerySchedule->status}].");
        }

        $this->authorize('update', $surgerySchedule);

        $validated = $request->validated();

        // Defense-in-depth: strictly strip surgery_request_id so linked clinical request can NEVER be altered
        unset($validated['surgery_request_id']);

        DB::transaction(function () use ($validated, $surgerySchedule) {
            $lockedSchedule = SurgerySchedule::where('id', $surgerySchedule->id)->lockForUpdate()->firstOrFail();
            if (in_array($lockedSchedule->status, ['Completed', 'Cancelled'], true)) {
                abort(422, "Cannot modify a surgery schedule with status [{$lockedSchedule->status}].");
            }

            $oldScheduledAt = $lockedSchedule->scheduled_at ? Carbon::parse($lockedSchedule->scheduled_at)->toDateTimeString() : null;
            $newScheduledAt = isset($validated['scheduled_at']) ? Carbon::parse($validated['scheduled_at'])->toDateTimeString() : $oldScheduledAt;
            $oldRoomId      = (int) $lockedSchedule->operating_room_id;
            $newRoomId      = (int) ($validated['operating_room_id'] ?? $oldRoomId);
            $newStatus      = $validated['status'] ?? $lockedSchedule->status;

            $isRescheduled = ($oldScheduledAt !== $newScheduledAt) || ($oldRoomId !== $newRoomId);
            $isCancelled   = ($newStatus === 'Cancelled' && $lockedSchedule->status !== 'Cancelled');

            if (! $isCancelled) {
                $room = OperatingRoom::where('id', $newRoomId)->lockForUpdate()->firstOrFail();
                $roomConflict = SurgerySchedule::findRoomConflict(
                    $newRoomId,
                    $newScheduledAt,
                    (int) ($validated['duration_minutes'] ?? $lockedSchedule->duration_minutes ?? 60),
                    (int) $lockedSchedule->id
                );
                if ($roomConflict) {
                    throw ValidationException::withMessages([
                        'operating_room_id' => "Operating Room conflict: {$room->name} is already booked during this time window.",
                    ]);
                }

                $teamId = array_key_exists('surgical_team_id', $validated)
                    ? ($validated['surgical_team_id'] ? (int) $validated['surgical_team_id'] : null)
                    : ($lockedSchedule->surgical_team_id ? (int) $lockedSchedule->surgical_team_id : null);

                $teamConflict = SurgerySchedule::findTeamConflict(
                    $teamId,
                    $newScheduledAt,
                    (int) ($validated['duration_minutes'] ?? $lockedSchedule->duration_minutes ?? 60),
                    (int) $lockedSchedule->id
                );
                if ($teamConflict) {
                    throw ValidationException::withMessages([
                        'surgical_team_id' => 'Surgical Team conflict: the selected team is already booked during this time window.',
                    ]);
                }
            }

            $wasReturnedOrRejected = Schema::hasColumn('surgery_schedules', 'approval_status')
                && in_array($lockedSchedule->effective_approval_status, ['Revision Requested', 'Rejected'], true);

            // Explicit operational-only whitelist; surgery_request_id is permanently immutable
            $updatePayload = array_intersect_key($validated, array_flip([
                'operating_room_id',
                'surgical_team_id',
                'scheduled_at',
                'duration_minutes',
                'status',
                'notes',
            ]));

            if (! $isCancelled && $wasReturnedOrRejected) {
                $updatePayload['approval_status'] = 'Pending Approval';
                if (Schema::hasColumn('surgery_schedules', 'approved_by')) {
                    $updatePayload['approved_by'] = null;
                }
                if (Schema::hasColumn('surgery_schedules', 'approved_at')) {
                    $updatePayload['approved_at'] = null;
                }
            }

            $lockedSchedule->update($updatePayload);

            if (! $isCancelled && $wasReturnedOrRejected) {
                ActivityLog::create([
                    'user_id'       => Auth::id(),
                    'action'        => 'OR Schedule Resubmitted for Approval',
                    'module'        => 'Surgery',
                    'severity'      => ActivityLog::SEVERITY_INFO,
                    'result'        => ActivityLog::RESULT_SUCCESS,
                    'description'   => "OR Coordinator updated and resubmitted schedule #{$lockedSchedule->id} for Admin approval.",
                    'loggable_type' => SurgerySchedule::class,
                    'loggable_id'   => $lockedSchedule->id,
                    'ip_address'    => request()->ip(),
                    'logged_at'     => now(),
                ]);
            }

            if ($isCancelled) {
                // Operational OR schedule cancellation must NEVER automatically cancel the Doctor's clinical request.
                if ($lockedSchedule->surgeryRequest && $lockedSchedule->surgeryRequest->status === 'Scheduled') {
                    $hasAnotherActive = $lockedSchedule->surgeryRequest->schedules()
                        ->where('id', '!=', $lockedSchedule->id)
                        ->whereIn('status', ['Scheduled', 'Delayed', 'In Progress'])
                        ->exists();
                    if (! $hasAnotherActive) {
                        $lockedSchedule->surgeryRequest->update(['status' => 'Accepted']);
                    }
                }
                $this->releaseRoomIfNoActiveCase($lockedSchedule->operating_room_id);

                ActivityLog::create([
                    'user_id'       => Auth::id(),
                    'action'        => 'Surgery Cancelled',
                    'module'        => 'Surgery',
                    'severity'      => ActivityLog::SEVERITY_WARNING,
                    'result'        => ActivityLog::RESULT_SUCCESS,
                    'description'   => "Surgery schedule #{$lockedSchedule->id} was cancelled.",
                    'loggable_type' => SurgerySchedule::class,
                    'loggable_id'   => $lockedSchedule->id,
                    'ip_address'    => request()->ip(),
                    'logged_at'     => now(),
                ]);
            } elseif ($isRescheduled) {
                if ($newStatus === 'Scheduled' && $lockedSchedule->surgeryRequest && $lockedSchedule->surgeryRequest->status === 'Pending') {
                    $lockedSchedule->surgeryRequest->update(['status' => 'Scheduled']);
                }

                ActivityLog::create([
                    'user_id'       => Auth::id(),
                    'action'        => 'Surgery Rescheduled',
                    'module'        => 'Surgery',
                    'severity'      => ActivityLog::SEVERITY_INFO,
                    'result'        => ActivityLog::RESULT_SUCCESS,
                    'description'   => "Surgery schedule #{$lockedSchedule->id} was rescheduled to {$newScheduledAt} (OR #{$newRoomId}).",
                    'loggable_type' => SurgerySchedule::class,
                    'loggable_id'   => $lockedSchedule->id,
                    'ip_address'    => request()->ip(),
                    'logged_at'     => now(),
                ]);
            } else {
                ActivityLog::create([
                    'user_id'       => Auth::id(),
                    'action'        => 'Surgery Schedule Updated',
                    'module'        => 'Surgery',
                    'severity'      => ActivityLog::SEVERITY_INFO,
                    'result'        => ActivityLog::RESULT_SUCCESS,
                    'description'   => "Surgery schedule #{$lockedSchedule->id} was updated.",
                    'loggable_type' => SurgerySchedule::class,
                    'loggable_id'   => $lockedSchedule->id,
                    'ip_address'    => request()->ip(),
                    'logged_at'     => now(),
                ]);
            }
        });

        return redirect()->route('surgery.schedules.show', $surgerySchedule)
            ->with('success', 'Schedule updated successfully.');
    }

    public function destroy(SurgerySchedule $surgerySchedule): RedirectResponse
    {
        if (! in_array($surgerySchedule->status, ['Scheduled', 'Postponed'], true)) {
            abort(422, "Cannot remove a surgery schedule with status [{$surgerySchedule->status}].");
        }

        $this->authorize('delete', $surgerySchedule);

        DB::transaction(function () use ($surgerySchedule) {
            $lockedSchedule = SurgerySchedule::where('id', $surgerySchedule->id)->lockForUpdate()->firstOrFail();
            if (! in_array($lockedSchedule->status, ['Scheduled', 'Postponed'], true)) {
                abort(422, "Cannot remove a surgery schedule with status [{$lockedSchedule->status}].");
            }

            $scheduleId = $lockedSchedule->id;

            if ($lockedSchedule->surgeryRequest) {
                $lockedSchedule->surgeryRequest->update(['status' => 'Pending']);
            }
            $lockedSchedule->delete();

            ActivityLog::create([
                'user_id'     => Auth::id(),
                'action'      => 'Surgery Schedule Removed',
                'module'      => 'Surgery',
                'severity'    => ActivityLog::SEVERITY_WARNING,
                'result'      => ActivityLog::RESULT_SUCCESS,
                'description' => "Surgery schedule #{$scheduleId} was removed and request returned to Pending.",
                'ip_address'  => request()->ip(),
                'logged_at'   => now(),
            ]);
        });

        return redirect()->route('surgery.schedules.index')
            ->with('success', 'Schedule removed. Request returned to pending.');
    }

    /**
     * Feature B — SORS Staff cancels an active OR schedule (Scheduled / Delayed / Postponed -> Cancelled).
     * Requires a mandatory reason, records snapshot & audit trail, releases OR reservation only after recording,
     * preserves the clinical SurgeryRequest (setting it to Accepted if surgery is still needed), and notifies Doctor & Admin.
     */
    public function cancel(Request $request, SurgerySchedule $surgerySchedule, SorsNotificationService $notifier): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        if (! $actor->hasRole('or-coordinator')) {
            abort(403, 'Unauthorized. Only OR Coordinators may cancel an OR schedule.');
        }

        if (! in_array($surgerySchedule->status, ['Scheduled', 'Delayed', 'Postponed'], true)) {
            abort(422, "Only Scheduled, Delayed, or Postponed operations can be cancelled (current status: {$surgerySchedule->status}).");
        }

        $this->authorize('cancel', $surgerySchedule);

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'cancellation_reason.required' => 'A cancellation reason is required to cancel an OR schedule.',
            'cancellation_reason.min'      => 'Please provide a cancellation reason of at least 5 characters.',
            'cancellation_reason.max'      => 'Cancellation reason cannot exceed 2,000 characters.',
        ]);

        $reason = trim((string) $validated['cancellation_reason']);

        DB::transaction(function () use ($surgerySchedule, $actor, $reason) {
            $lockedSchedule = SurgerySchedule::with(['surgeryRequest', 'operatingRoom'])
                ->where('id', $surgerySchedule->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedSchedule->status, ['Scheduled', 'Delayed', 'Postponed'], true)) {
                abort(422, "Only Scheduled, Delayed, or Postponed operations can be cancelled (current status: {$lockedSchedule->status}).");
            }

            $previousStatus = $lockedSchedule->status;
            $snapshot = [
                'previous_status'      => $previousStatus,
                'approval_status'      => $lockedSchedule->effective_approval_status,
                'scheduled_at'         => $lockedSchedule->scheduled_at?->toIso8601String(),
                'operating_room_id'    => $lockedSchedule->operating_room_id,
                'operating_room_name'  => $lockedSchedule->operatingRoom?->name,
                'duration_minutes'     => $lockedSchedule->duration_minutes,
            ];

            $updateData = ['status' => 'Cancelled'];
            if (Schema::hasColumn('surgery_schedules', 'cancellation_reason')) {
                $updateData['cancellation_reason']   = $reason;
                $updateData['cancelled_by']          = $actor->id;
                $updateData['cancelled_at']          = now();
                $updateData['cancellation_snapshot'] = $snapshot;
            }
            if (
                Schema::hasColumn('surgery_schedules', 'doctor_cancellation_review_required')
                && $lockedSchedule->doctor_cancellation_review_required
            ) {
                $updateData['doctor_cancellation_review_required'] = false;
                $updateData['doctor_cancellation_reviewed_by']     = $actor->id;
                $updateData['doctor_cancellation_reviewed_at']     = now();
            }

            $lockedSchedule->update($updateData);

            // Preserve the clinical SurgeryRequest: SORS Staff NEVER cancels a Doctor's clinical request.
            // If the clinical request is already Cancelled (by the owning Doctor), leave it Cancelled.
            // Otherwise, return a Scheduled request to Accepted so SORS Staff can propose a replacement OR slot later.
            if ($lockedSchedule->surgeryRequest) {
                $req = SurgeryRequest::where('id', $lockedSchedule->surgery_request_id)->lockForUpdate()->first();
                if ($req && $req->status === 'Scheduled') {
                    $hasAnotherActive = $req->schedules()
                        ->where('id', '!=', $lockedSchedule->id)
                        ->whereIn('status', ['Scheduled', 'Delayed', 'In Progress'])
                        ->exists();
                    if (! $hasAnotherActive) {
                        $req->update(['status' => 'Accepted']);
                    }
                }
            }

            // Release OR reservation ONLY after cancellation is recorded
            $this->releaseRoomIfNoActiveCase($lockedSchedule->operating_room_id);

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'OR Schedule Cancelled',
                'module'        => 'Surgery',
                'severity'      => ActivityLog::SEVERITY_WARNING,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => sprintf(
                    'OR schedule #%d cancelled (%s -> Cancelled). Previous slot: %s (%s), Approval: [%s]. Reason: %s',
                    $lockedSchedule->id,
                    $previousStatus,
                    $lockedSchedule->scheduled_at?->format('M d, Y h:i A') ?? 'N/A',
                    $lockedSchedule->operatingRoom?->name ?? 'OR',
                    $lockedSchedule->effective_approval_status,
                    $reason
                ),
                'loggable_type' => SurgerySchedule::class,
                'loggable_id'   => $lockedSchedule->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);
        });

        $notifier->notifyScheduleCancelled($surgerySchedule->fresh(['surgeryRequest']), $actor);

        return back()->with('success', 'OR schedule cancelled and operating room reservation released.');
    }

    /**
     * Feature C — SORS Staff postpones an existing OR schedule and creates a separate replacement schedule
     * that must go through the Hospital Admin approval workflow. Original schedule and approval history are preserved.
     */
    public function postpone(Request $request, SurgerySchedule $surgerySchedule, SorsNotificationService $notifier): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        if (! $actor->hasRole('or-coordinator')) {
            abort(403, 'Unauthorized. Only OR Coordinators may postpone and reschedule an OR schedule.');
        }

        if (! in_array($surgerySchedule->status, ['Scheduled', 'Delayed'], true)) {
            abort(422, "Only Scheduled or Delayed operations can be postponed (current status: {$surgerySchedule->status}).");
        }

        $linkedRequestStatus = $surgerySchedule->surgeryRequest?->status;
        if ($linkedRequestStatus !== null && in_array($linkedRequestStatus, ['Cancelled', 'Completed', 'Rejected'], true)) {
            abort(422, "Cannot postpone or reschedule an operation whose clinical surgery request has been {$linkedRequestStatus}.");
        }

        $this->authorize('postpone', $surgerySchedule);

        $validated = $request->validate([
            'postponement_reason' => ['required', 'string', 'min:5', 'max:2000'],
            'scheduled_at'        => ['required', 'date', 'after:now'],
            'operating_room_id'   => ['required', 'exists:operating_rooms,id'],
            'surgical_team_id'    => ['nullable', 'exists:surgical_teams,id'],
            'duration_minutes'    => ['required', 'integer', 'min:15', 'max:720'],
            'notes'               => ['nullable', 'string', 'max:1000'],
        ], [
            'postponement_reason.required' => 'A postponement reason is required when rescheduling a surgery.',
            'postponement_reason.min'      => 'Please provide a postponement reason of at least 5 characters.',
            'scheduled_at.after'           => 'The replacement schedule date and time must be in the future.',
        ]);

        $reason = trim((string) $validated['postponement_reason']);
        $replacement = null;

        DB::transaction(function () use ($validated, $surgerySchedule, $actor, $reason, &$replacement) {
            $lockedOriginal = SurgerySchedule::with(['surgeryRequest', 'operatingRoom'])
                ->where('id', $surgerySchedule->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedOriginal->status, ['Scheduled', 'Delayed'], true)) {
                abort(422, "Only Scheduled or Delayed operations can be postponed (current status: {$lockedOriginal->status}).");
            }

            if ($lockedOriginal->surgeryRequest && in_array($lockedOriginal->surgeryRequest->status, ['Cancelled', 'Completed', 'Rejected'], true)) {
                abort(422, "Cannot postpone or reschedule an operation whose clinical surgery request has been {$lockedOriginal->surgeryRequest->status}.");
            }

            $newRoomId    = (int) $validated['operating_room_id'];
            $newTeamId    = isset($validated['surgical_team_id']) && $validated['surgical_team_id'] !== ''
                ? (int) $validated['surgical_team_id']
                : ($lockedOriginal->surgical_team_id ? (int) $lockedOriginal->surgical_team_id : null);
            $newDuration  = (int) $validated['duration_minutes'];
            $newStart     = Carbon::parse($validated['scheduled_at']);

            $room = OperatingRoom::where('id', $newRoomId)->lockForUpdate()->firstOrFail();
            if (! $room->is_active || $room->status === 'Under Maintenance') {
                throw ValidationException::withMessages([
                    'operating_room_id' => 'The selected Operating Room is unavailable or under maintenance.',
                ]);
            }

            $roomConflict = SurgerySchedule::findRoomConflict($newRoomId, $newStart, $newDuration, (int) $lockedOriginal->id);
            if ($roomConflict) {
                throw ValidationException::withMessages([
                    'operating_room_id' => "Operating Room conflict: {$room->name} is already booked during the proposed replacement time window.",
                ]);
            }

            $teamConflict = SurgerySchedule::findTeamConflict($newTeamId, $newStart, $newDuration, (int) $lockedOriginal->id);
            if ($teamConflict) {
                throw ValidationException::withMessages([
                    'surgical_team_id' => 'Surgical Team conflict: the selected team is already booked during the proposed replacement time window.',
                ]);
            }

            $previousStatus = $lockedOriginal->status;

            // Preserve original scheduled_at, operating_room_id, and Admin approval history untouched!
            $originalUpdate = ['status' => 'Postponed'];
            if (Schema::hasColumn('surgery_schedules', 'postponement_reason')) {
                $originalUpdate['postponement_reason'] = $reason;
                $originalUpdate['postponed_by']        = $actor->id;
                $originalUpdate['postponed_at']        = now();
            }
            $lockedOriginal->update($originalUpdate);

            // Create brand-new replacement schedule requiring Hospital Admin approval
            $replacementPayload = [
                'surgery_request_id' => $lockedOriginal->surgery_request_id,
                'operating_room_id'  => $newRoomId,
                'surgical_team_id'   => $newTeamId,
                'scheduled_by'       => $actor->id,
                'scheduled_at'       => $newStart,
                'duration_minutes'   => $newDuration,
                'status'             => 'Scheduled',
                'readiness_status'   => 'Pending Prep',
                'approval_status'    => 'Pending Approval',
                'notes'              => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                    ? trim((string) $validated['notes'])
                    : $lockedOriginal->notes,
            ];
            if (Schema::hasColumn('surgery_schedules', 'replaces_schedule_id')) {
                $replacementPayload['replaces_schedule_id'] = $lockedOriginal->id;
            }

            $replacement = SurgerySchedule::create($replacementPayload);

            // Keep Doctor's clinical SurgeryRequest active (Accepted) rather than Cancelled
            if ($lockedOriginal->surgeryRequest && ! in_array($lockedOriginal->surgeryRequest->status, ['Cancelled', 'Completed', 'In Progress'], true)) {
                $lockedOriginal->surgeryRequest->update(['status' => 'Accepted']);
            }

            $this->releaseRoomIfNoActiveCase($lockedOriginal->operating_room_id);

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'OR Schedule Postponed',
                'module'        => 'Surgery',
                'severity'      => ActivityLog::SEVERITY_WARNING,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => sprintf(
                    'OR schedule #%d postponed (%s -> Postponed). Original slot preserved: %s (%s). Replacement schedule #%d proposed for %s (%s). Reason: %s',
                    $lockedOriginal->id,
                    $previousStatus,
                    $lockedOriginal->scheduled_at?->format('M d, Y h:i A') ?? 'N/A',
                    $lockedOriginal->operatingRoom?->name ?? 'OR',
                    $replacement->id,
                    $newStart->format('M d, Y h:i A'),
                    $room->name,
                    $reason
                ),
                'loggable_type' => SurgerySchedule::class,
                'loggable_id'   => $lockedOriginal->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Replacement OR Schedule Submitted for Approval',
                'module'        => 'Surgery',
                'severity'      => ActivityLog::SEVERITY_INFO,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => sprintf(
                    'Replacement OR schedule #%d (replacing postponed #%d) submitted for Admin approval (%s, %s).',
                    $replacement->id,
                    $lockedOriginal->id,
                    $newStart->format('M d, Y h:i A'),
                    $room->name
                ),
                'loggable_type' => SurgerySchedule::class,
                'loggable_id'   => $replacement->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);
        });

        $notifier->notifySchedulePostponedAndReplaced(
            $surgerySchedule->fresh(['surgeryRequest']),
            $replacement->fresh(['surgeryRequest']),
            $actor
        );

        return redirect()->route('surgery.schedules.show', $replacement)
            ->with('success', 'Original schedule marked as Postponed and replacement schedule submitted for Admin approval.');
    }

    /**
     * Feature D — Authorized SORS Staff reports a same-day delay without overwriting original scheduled_at,
     * without changing Admin approval_status, and without prematurely recording actual_start.
     */
    public function reportDelay(Request $request, SurgerySchedule $surgerySchedule, SorsNotificationService $notifier): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        if (! $actor->hasAnyRole(['or-coordinator', 'or-staff'])) {
            abort(403, 'Unauthorized. Only authorized SORS Staff may report surgery delays.');
        }

        if (! in_array($surgerySchedule->status, ['Scheduled', 'Delayed'], true)) {
            abort(422, "Delays can only be reported for Scheduled or Delayed procedures (current status: {$surgerySchedule->status}).");
        }

        $this->authorize('reportDelay', $surgerySchedule);

        $validated = $request->validate([
            'delay_reason'           => ['required', 'string', 'min:5', 'max:2000'],
            'revised_expected_start' => ['required', 'date'],
        ], [
            'delay_reason.required'           => 'A delay reason is required when reporting a surgery delay.',
            'delay_reason.min'                => 'Please provide a delay reason of at least 5 characters.',
            'revised_expected_start.required' => 'Please provide the revised expected start date and time.',
        ]);

        $revisedStart = Carbon::parse($validated['revised_expected_start']);
        if ($surgerySchedule->scheduled_at && $revisedStart->lte($surgerySchedule->scheduled_at)) {
            throw ValidationException::withMessages([
                'revised_expected_start' => 'The revised expected start time must be later than the original scheduled start time.',
            ]);
        }

        $reason = trim((string) $validated['delay_reason']);

        DB::transaction(function () use ($surgerySchedule, $actor, $reason, $revisedStart) {
            $lockedSchedule = SurgerySchedule::where('id', $surgerySchedule->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedSchedule->status, ['Scheduled', 'Delayed'], true)) {
                abort(422, "Delays can only be reported for Scheduled or Delayed procedures (current status: {$lockedSchedule->status}).");
            }

            $previousStatus   = $lockedSchedule->status;
            $previousExpected = $lockedSchedule->latest_expected_start ?? $lockedSchedule->scheduled_at;

            if (Schema::hasTable('surgery_schedule_delays')) {
                SurgeryScheduleDelay::create([
                    'surgery_schedule_id'       => $lockedSchedule->id,
                    'reported_by'               => $actor->id,
                    'delay_reason'              => $reason,
                    'original_scheduled_at'     => $lockedSchedule->scheduled_at,
                    'previous_expected_start'   => $previousExpected,
                    'revised_expected_start'    => $revisedStart,
                    'approval_status_at_report' => $lockedSchedule->effective_approval_status,
                    'reported_at'               => now(),
                ]);
            }

            // Preserve original scheduled_at, Admin approval_status, and actual_start untouched!
            $updateData = ['status' => 'Delayed'];
            if (Schema::hasColumn('surgery_schedules', 'latest_expected_start')) {
                $updateData['latest_expected_start'] = $revisedStart;
            }
            $lockedSchedule->update($updateData);

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Surgery Delay Reported',
                'module'        => 'Surgery',
                'severity'      => ActivityLog::SEVERITY_WARNING,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => sprintf(
                    'Delay reported for OR schedule #%d (%s -> Delayed). Original start: %s; Revised expected start: %s. Reason: %s',
                    $lockedSchedule->id,
                    $previousStatus,
                    $lockedSchedule->scheduled_at?->format('M d, Y h:i A') ?? 'N/A',
                    $revisedStart->format('M d, Y h:i A'),
                    $reason
                ),
                'loggable_type' => SurgerySchedule::class,
                'loggable_id'   => $lockedSchedule->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);
        });

        $notifier->notifyDelayReported(
            $surgerySchedule->fresh(['surgeryRequest', 'surgicalTeam']),
            $actor,
            $revisedStart->format('M d, Y h:i A')
        );

        return back()->with('warning', 'Surgery delay recorded. Doctor and SORS Staff have been notified.');
    }

    /**
     * Update OR preparation / readiness status, pre-operative checklist, and operational notes (Staff – SORS).
     */
    public function updateReadiness(Request $request, SurgerySchedule $surgerySchedule): RedirectResponse
    {
        if (in_array($surgerySchedule->status, ['Completed', 'Cancelled'], true)) {
            abort(422, "Cannot update OR readiness for a [{$surgerySchedule->status}] operation.");
        }

        $this->authorize('updateReadiness', $surgerySchedule);

        $validated = $request->validate([
            'readiness_status'  => 'required|in:Pending Prep,Preparing,Ready',
            'readiness_notes'   => 'nullable|string|max:1000',
            'preop_checklist'   => 'nullable|array',
            'preop_checklist.*' => 'string|in:' . implode(',', array_keys(SurgerySchedule::PREOP_CHECKLIST_ITEMS)),
        ]);

        $checklistKeys = array_keys(SurgerySchedule::PREOP_CHECKLIST_ITEMS);
        $submittedChecklist = $validated['preop_checklist'] ?? [];
        $normalizedChecklist = [];
        foreach ($checklistKeys as $key) {
            $normalizedChecklist[$key] = in_array($key, $submittedChecklist, true);
        }

        DB::transaction(function () use ($validated, $surgerySchedule, $normalizedChecklist) {
            $lockedSchedule = SurgerySchedule::where('id', $surgerySchedule->id)->lockForUpdate()->firstOrFail();
            if (in_array($lockedSchedule->status, ['Completed', 'Cancelled'], true)) {
                abort(422, "Cannot update OR readiness for a [{$lockedSchedule->status}] operation.");
            }

            $previousStatus = $lockedSchedule->readiness_status ?? 'Pending Prep';
            $newStatus      = $validated['readiness_status'];

            $payload = [
                'previous_readiness_status' => $previousStatus,
                'readiness_status'          => $newStatus,
                'readiness_notes'           => $validated['readiness_notes'] ?? $lockedSchedule->readiness_notes,
                'readiness_updated_by'      => Auth::id(),
                'readiness_updated_at'      => now(),
            ];

            if (Schema::hasColumn('surgery_schedules', 'preop_checklist')) {
                $payload['preop_checklist'] = $normalizedChecklist;
            }

            $lockedSchedule->update($payload);

            ActivityLog::create([
                'user_id'       => Auth::id(),
                'action'        => 'OR Readiness Updated',
                'module'        => 'Surgery',
                'severity'      => ActivityLog::SEVERITY_INFO,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => "OR readiness for schedule #{$lockedSchedule->id} updated from [{$previousStatus}] to [{$newStatus}].",
                'loggable_type' => SurgerySchedule::class,
                'loggable_id'   => $lockedSchedule->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);
        });

        return back()->with('success', "OR readiness updated to {$validated['readiness_status']}.");
    }

    /**
     * Hospital administrative OR schedule approval (Admin only — separate from SORS readiness & clinical authority).
     * Supports Approved, Revision Requested (reason required), and Rejected (reason required).
     * Already rejected, completed, or cancelled schedules cannot be approved without OR Coordinator resubmission.
     */
    public function approve(Request $request, SurgerySchedule $surgerySchedule, SorsNotificationService $notifier): RedirectResponse
    {
        if (in_array($surgerySchedule->status, ['Completed', 'Cancelled', 'Postponed'], true)) {
            abort(422, "Cannot update administrative approval for a [{$surgerySchedule->status}] operation.");
        }

        if ($surgerySchedule->effective_approval_status === 'Approved') {
            abort(422, 'This OR schedule has already been approved and cannot be approved again.');
        }

        if ($surgerySchedule->effective_approval_status === 'Rejected') {
            abort(422, 'Cannot approve or modify an already rejected OR schedule until the OR Coordinator updates and resubmits it.');
        }

        $this->authorize('approve', $surgerySchedule);

        $validated = $request->validate([
            'approval_status' => 'required|in:Approved,Revision Requested,Rejected',
            'approval_notes'  => [
                'nullable',
                'string',
                'max:1000',
                'required_if:approval_status,Revision Requested,Rejected',
            ],
        ], [
            'approval_notes.required_if' => 'A reason or administrative remarks are required when requesting revision or rejecting an OR schedule.',
        ]);

        DB::transaction(function () use ($validated, $surgerySchedule) {
            $lockedSchedule = SurgerySchedule::where('id', $surgerySchedule->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedSchedule->status, ['Completed', 'Cancelled', 'Postponed'], true)) {
                abort(422, "Cannot update administrative approval for a [{$lockedSchedule->status}] operation.");
            }

            if ($lockedSchedule->effective_approval_status === 'Approved') {
                abort(422, 'This OR schedule has already been approved and cannot be approved again.');
            }

            if ($lockedSchedule->effective_approval_status === 'Rejected') {
                abort(422, 'Cannot approve or modify an already rejected OR schedule until the OR Coordinator updates and resubmits it.');
            }

            $remarks = isset($validated['approval_notes']) ? trim((string) $validated['approval_notes']) : null;

            if (Schema::hasColumn('surgery_schedules', 'approval_status')) {
                $updateData = [
                    'approval_status' => $validated['approval_status'],
                ];
                if (Schema::hasColumn('surgery_schedules', 'approved_by')) {
                    $updateData['approved_by'] = Auth::id();
                }
                if (Schema::hasColumn('surgery_schedules', 'approved_at')) {
                    $updateData['approved_at'] = now();
                }
                if (Schema::hasColumn('surgery_schedules', 'approval_notes')) {
                    $updateData['approval_notes'] = $remarks !== '' ? $remarks : null;
                }
                $lockedSchedule->update($updateData);
            }

            $action = match ($validated['approval_status']) {
                'Approved'           => 'OR Schedule Approved',
                'Revision Requested' => 'OR Schedule Revision Requested',
                'Rejected'           => 'OR Schedule Rejected',
                default              => 'OR Schedule Approval Updated',
            };

            $severity = $validated['approval_status'] === 'Approved'
                ? ActivityLog::SEVERITY_INFO
                : ActivityLog::SEVERITY_WARNING;

            $description = "Admin set OR schedule #{$lockedSchedule->id} approval status to [{$validated['approval_status']}].";
            if ($remarks !== null && $remarks !== '') {
                $description .= " Remarks: {$remarks}";
            }

            ActivityLog::create([
                'user_id'       => Auth::id(),
                'action'        => $action,
                'module'        => 'Surgery',
                'severity'      => $severity,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => $description,
                'loggable_type' => SurgerySchedule::class,
                'loggable_id'   => $lockedSchedule->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);
        });

        /** @var User $actor */
        $actor = Auth::user();
        $notifier->notifyScheduleApprovalDecision(
            $surgerySchedule->fresh(['surgeryRequest', 'surgicalTeam']),
            $actor,
            $validated['approval_status']
        );

        return back()->with('success', "OR schedule approval status updated to {$validated['approval_status']}.");
    }

    public function start(Request $request, SurgerySchedule $surgerySchedule, SorsNotificationService $notifier): RedirectResponse
    {
        $this->authorize('updateStatus', $surgerySchedule);

        if (! in_array($surgerySchedule->status, ['Scheduled', 'Delayed'], true)) {
            abort(422, "Invalid status transition: Only 'Scheduled' or 'Delayed' surgeries can be started (current status: {$surgerySchedule->status}).");
        }

        $usedEmergencyOverride = false;
        $wasDelayed = false;

        DB::transaction(function () use ($request, $surgerySchedule, &$usedEmergencyOverride, &$wasDelayed) {
            $lockedSchedule = SurgerySchedule::with(['surgeryRequest', 'operatingRoom'])
                ->where('id', $surgerySchedule->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedSchedule->status, ['Scheduled', 'Delayed'], true)) {
                abort(422, "Invalid status transition: Only 'Scheduled' or 'Delayed' surgeries can be started (current status: {$lockedSchedule->status}).");
            }

            if ($lockedSchedule->surgeryRequest && in_array($lockedSchedule->surgeryRequest->status, ['Cancelled', 'Rejected'], true)) {
                abort(422, "Cannot start procedure: the linked clinical surgery request has been {$lockedSchedule->surgeryRequest->status}.");
            }

            $wasDelayed     = $lockedSchedule->status === 'Delayed' || (Schema::hasTable('surgery_schedule_delays') && $lockedSchedule->delays()->exists());
            $approvalStatus = $lockedSchedule->effective_approval_status;
            $urgency        = $lockedSchedule->surgeryRequest?->urgency ?? 'Elective';
            $isEmergency    = $lockedSchedule->isEmergency();

            if ($approvalStatus === 'Rejected') {
                abort(422, 'Cannot start procedure: Schedule Rejected by hospital administration.');
            }

            $emergencyJustification = null;

            if ($approvalStatus !== 'Approved') {
                if (! $isEmergency) {
                    if ($approvalStatus === 'Revision Requested') {
                        abort(422, "Cannot start procedure: Schedule Revision Required for this {$urgency} surgery before starting.");
                    }

                    abort(422, "Cannot start procedure: Awaiting Admin Approval for this {$urgency} surgery before starting.");
                }

                // Emergency override without routine Admin approval requires an explicit clinical justification.
                $validated = $request->validate([
                    'emergency_justification' => ['required', 'string', 'min:5', 'max:1000'],
                ], [
                    'emergency_justification.required' => 'An emergency justification is required to start an unapproved emergency surgery.',
                    'emergency_justification.min'      => 'Please provide a clear clinical emergency justification (at least 5 characters).',
                ]);

                $emergencyJustification = trim((string) $validated['emergency_justification']);
                $usedEmergencyOverride  = true;
            }

            // Preserve approval_status, approved_by, approved_at, and approval_notes untouched!
            $updateData = [
                'status'       => 'In Progress',
                'actual_start' => now(),
            ];

            if ($usedEmergencyOverride && Schema::hasColumn('surgery_schedules', 'emergency_override_used')) {
                $updateData['emergency_override_used']            = true;
                $updateData['emergency_started_by']               = Auth::id();
                $updateData['emergency_started_at']               = now();
                $updateData['emergency_justification']            = $emergencyJustification;
                $updateData['emergency_approval_status_at_start'] = $approvalStatus;
            }

            $lockedSchedule->update($updateData);

            if ($lockedSchedule->surgeryRequest) {
                $lockedSchedule->surgeryRequest->update(['status' => 'In Progress']);
            }

            if ($lockedSchedule->operatingRoom) {
                $lockedSchedule->operatingRoom->update(['status' => 'Occupied']);
            }

            if ($usedEmergencyOverride) {
                ActivityLog::create([
                    'user_id'       => Auth::id(),
                    'action'        => 'Emergency Surgery Started Without Admin Approval',
                    'module'        => 'Surgery',
                    'severity'      => ActivityLog::SEVERITY_WARNING,
                    'result'        => ActivityLog::RESULT_SUCCESS,
                    'description'   => sprintf(
                        'Emergency start override for schedule #%d by %s. Approval status at start: [%s]. Justification: %s',
                        $lockedSchedule->id,
                        Auth::user()?->name ?? ('User #' . Auth::id()),
                        $approvalStatus,
                        $emergencyJustification
                    ),
                    'loggable_type' => SurgerySchedule::class,
                    'loggable_id'   => $lockedSchedule->id,
                    'ip_address'    => $request->ip(),
                    'logged_at'     => now(),
                ]);
            } else {
                ActivityLog::create([
                    'user_id'       => Auth::id(),
                    'action'        => 'Surgery Started',
                    'module'        => 'Surgery',
                    'severity'      => ActivityLog::SEVERITY_INFO,
                    'result'        => ActivityLog::RESULT_SUCCESS,
                    'description'   => $wasDelayed
                        ? "Delayed surgery schedule #{$lockedSchedule->id} marked as In Progress."
                        : "Surgery schedule #{$lockedSchedule->id} marked as In Progress.",
                    'loggable_type' => SurgerySchedule::class,
                    'loggable_id'   => $lockedSchedule->id,
                    'ip_address'    => $request->ip(),
                    'logged_at'     => now(),
                ]);
            }
        });

        if ($wasDelayed) {
            /** @var User $actor */
            $actor = Auth::user();
            $notifier->notifyStartedAfterDelay(
                $surgerySchedule->fresh(['surgeryRequest', 'surgicalTeam']),
                $actor
            );
        }

        $message = $usedEmergencyOverride
            ? 'Emergency surgery started under clinical exception (audit trail recorded for Admin monitoring).'
            : ($wasDelayed ? 'Delayed surgery started and marked as In Progress.' : 'Surgery marked as In Progress.');

        return back()->with('success', $message);
    }

    public function complete(SurgerySchedule $surgerySchedule): RedirectResponse
    {
        $this->authorize('updateStatus', $surgerySchedule);

        if ($surgerySchedule->status !== 'In Progress') {
            abort(422, "Invalid status transition: Only 'In Progress' surgeries can be completed (current status: {$surgerySchedule->status}).");
        }

        DB::transaction(function () use ($surgerySchedule) {
            $lockedSchedule = SurgerySchedule::where('id', $surgerySchedule->id)->lockForUpdate()->firstOrFail();
            if ($lockedSchedule->status !== 'In Progress') {
                abort(422, "Invalid status transition: Only 'In Progress' surgeries can be completed (current status: {$lockedSchedule->status}).");
            }

            $lockedSchedule->update([
                'status'     => 'Completed',
                'actual_end' => now(),
            ]);

            if ($lockedSchedule->surgeryRequest) {
                $lockedSchedule->surgeryRequest->update(['status' => 'Completed']);
            }

            $this->releaseRoomIfNoActiveCase($lockedSchedule->operating_room_id);

            ActivityLog::create([
                'user_id'       => Auth::id(),
                'action'        => 'Surgery Completed',
                'module'        => 'Surgery',
                'severity'      => ActivityLog::SEVERITY_INFO,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => "Surgery schedule #{$lockedSchedule->id} was marked as Completed.",
                'loggable_type' => SurgerySchedule::class,
                'loggable_id'   => $lockedSchedule->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);
        });

        return back()->with('success', 'Surgery marked as completed.');
    }

    /** Print-friendly view for surgery schedule. */
    public function print(SurgerySchedule $surgerySchedule): View
    {
        $this->authorize('view', $surgerySchedule);

        $surgerySchedule->load(
            'surgeryRequest.patient',
            'surgeryRequest.doctor',
            'operatingRoom',
            'surgicalTeam.surgeon',
            'surgicalTeam.members.user',
            'scheduledBy',
            'coordinator',
            'readinessUpdatedBy'
        );

        return view('surgery.schedules.print', compact('surgerySchedule'));
    }

    /** FullCalendar JSON events feed. */
    public function calendarEvents(Request $request): \Illuminate\Http\JsonResponse
    {
        $this->authorize('viewAny', SurgerySchedule::class);

        /** @var User $user */
        $user = Auth::user();

        $query = SurgerySchedule::with('surgeryRequest.patient', 'surgeryRequest.doctor', 'operatingRoom', 'surgicalTeam.surgeon')
            ->visibleTo($user)
            ->whereNotIn('status', ['Cancelled']);

        if ($request->filled('operating_room_id')) {
            $query->where('operating_room_id', $request->operating_room_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('approval_status') && Schema::hasColumn('surgery_schedules', 'approval_status')) {
            $approvalFilter = $request->approval_status;
            if ($approvalFilter === 'Pending Approval') {
                $query->where(function ($aq) {
                    $aq->where('approval_status', 'Pending Approval')
                        ->orWhereNull('approval_status');
                });
            } elseif ($approvalFilter === 'Revision Requested') {
                $query->whereIn('approval_status', ['Revision Requested', 'Needs Revision']);
            } else {
                $query->where('approval_status', $approvalFilter);
            }
        }

        $events = $query->get()->map(fn ($s) => [
            'id'    => $s->id,
            'title' => ($s->surgeryRequest->patient->last_name ?? '?') . ' — ' . ($s->surgeryRequest->procedure_name ?? 'Procedure'),
            'start' => $s->scheduled_at->toIso8601String(),
            'end'   => $s->scheduled_at->copy()->addMinutes($s->duration_minutes ?? 60)->toIso8601String(),
            'color' => match ($s->status) {
                'Scheduled'   => '#0d6efd',
                'In Progress' => '#fd7e14',
                'Completed'   => '#198754',
                'Postponed'   => '#6c757d',
                default       => '#dc3545',
            },
            'extendedProps' => [
                'or'               => $s->operatingRoom->name ?? 'OR',
                'or_id'            => $s->operating_room_id,
                'status'           => $s->status,
                'approval_status'  => $s->effective_approval_status,
                'readiness_status' => $s->readiness_status ?? 'Pending Prep',
                'patient_name'     => ($s->surgeryRequest->patient->first_name ?? '') . ' ' . ($s->surgeryRequest->patient->last_name ?? ''),
                'patient_no'       => $s->surgeryRequest->patient->patient_no ?? '',
                'surgeon'          => $s->surgicalTeam->surgeon->name ?? 'Surgeon',
                'request_by'       => $s->surgeryRequest->doctor->name ?? 'Doctor',
                'request_no'       => $s->surgeryRequest->request_no ?? '',
                'procedure'        => $s->surgeryRequest->procedure_name ?? 'Procedure',
                'urgency'          => $s->surgeryRequest->urgency ?? 'Elective',
                'anesthesia_type'  => $s->surgeryRequest->anesthesia_type ?? 'Not Yet Determined',
                'duration'         => $s->duration_minutes ?? 60,
                'scheduled_at'     => $s->scheduled_at->format('M d, Y · h:i A'),
                'scheduled_date'   => $s->scheduled_at->format('Y-m-d'),
                'start_time'       => $s->scheduled_at->format('g:i A'),
                'end_time'         => $s->scheduled_at->copy()->addMinutes($s->duration_minutes ?? 60)->format('g:i A'),
            ],
        ]);

        return response()->json($events);
    }

    /** Calendar view page. */
    public function calendar(): View
    {
        $this->authorize('viewAny', SurgerySchedule::class);

        /** @var User $user */
        $user = Auth::user();

        $operatingRooms    = OperatingRoom::where('is_active', true)->get();
        $anesthesiaTypes   = SurgeryRequest::ANESTHESIA_TYPES;
        $upcomingSchedules = SurgerySchedule::with('surgeryRequest.patient', 'operatingRoom', 'surgicalTeam.surgeon')
            ->visibleTo($user)
            ->where('scheduled_at', '>=', now()->startOfDay())
            ->whereNotIn('status', ['Cancelled', 'Completed'])
            ->orderBy('scheduled_at', 'asc')
            ->take(30)
            ->get();

        $todaySchedules = SurgerySchedule::with('surgeryRequest.patient', 'operatingRoom', 'surgicalTeam.surgeon')
            ->visibleTo($user)
            ->whereDate('scheduled_at', now()->toDateString())
            ->whereNotIn('status', ['Cancelled'])
            ->orderBy('scheduled_at', 'asc')
            ->take(10)
            ->get();

        return view('surgery.calendar', compact('operatingRooms', 'anesthesiaTypes', 'upcomingSchedules', 'todaySchedules'));
    }

    /**
     * Release operating room back to 'Available' if no other schedule is 'In Progress' in that room.
     */
    private function releaseRoomIfNoActiveCase(?int $operatingRoomId): void
    {
        if (! $operatingRoomId) {
            return;
        }

        $stillInProgress = SurgerySchedule::where('operating_room_id', $operatingRoomId)
            ->where('status', 'In Progress')
            ->exists();

        if (! $stillInProgress) {
            OperatingRoom::where('id', $operatingRoomId)
                ->where('status', 'Occupied')
                ->update(['status' => 'Available']);
        }
    }

    /** Helper to ensure sample ORs and Teams exist if database lacks them. */
    private function ensureRoomsAndTeamsExist(): void
    {
        if (OperatingRoom::count() === 0) {
            $defaultRooms = [
                ['name' => 'OR-1 (General Surgery)', 'location' => '3rd Floor, Surgical Wing', 'status' => 'Available', 'is_active' => true],
                ['name' => 'OR-2 (Orthopedics)',      'location' => '3rd Floor, Surgical Wing', 'status' => 'Available', 'is_active' => true],
                ['name' => 'OR-3 (Cardiac Center)',   'location' => '4th Floor, Cardiac Center', 'status' => 'Available', 'is_active' => true],
                ['name' => 'OR-4 (Neuro & Trauma)',   'location' => 'Ground Floor, ER Wing',   'status' => 'Available', 'is_active' => true],
            ];
            foreach ($defaultRooms as $room) {
                OperatingRoom::create($room);
            }
        }

        if (SurgicalTeam::count() === 0) {
            $doctor = User::whereHas('roles', fn ($q) => $q->where('slug', 'doctor'))->first() ?? User::first();
            if ($doctor) {
                SurgicalTeam::create([
                    'name'       => 'General Surgery Team Alpha',
                    'surgeon_id' => $doctor->id,
                    'notes'      => 'Primary General Surgery Team',
                    'is_active'  => true,
                ]);
            }
        }
    }
}
