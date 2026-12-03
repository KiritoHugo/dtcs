<?php

namespace App\Http\Controllers\Surgery;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSurgeryRequestRequest;
use App\Models\ActivityLog;
use App\Models\Patient;
use App\Models\SurgeryRequest;
use App\Models\User;
use App\Services\Surgery\SorsLifecycleTimelineService;
use App\Services\Surgery\SorsNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * SurgeryRequestController — Doctors submit surgery requests; OR Coordinators review and manage them.
 */
class SurgeryRequestController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SurgeryRequest::class);

        /** @var User $user */
        $user = Auth::user();

        $query = SurgeryRequest::with([
            'patient',
            'doctor',
            'cancelledBy',
            'cancellationRequestedBy',
            'schedule.operatingRoom',
            'schedules',
        ])->visibleTo($user);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('request_no', 'like', "%{$search}%")
                    ->orWhere('procedure_name', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('patient_no', 'like', "%{$search}%"));
            });
        }

        if ($s = $request->input('status')) {
            $query->where('status', $s);
        }
        if ($u = $request->input('urgency')) {
            $query->where('urgency', $u);
        }
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('requested_at', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('requested_at', '<=', $dateTo);
        }

        $surgeryRequests = $query->latest()->paginate(15)->withQueryString();
        $statuses        = ['Pending', 'Accepted', 'Returned for Clarification', 'Rejected', 'Scheduled', 'In Progress', 'Completed', 'Cancelled'];
        $urgencies       = ['Elective', 'Urgent', 'Emergency'];

        return view('surgery.requests.index', compact('surgeryRequests', 'statuses', 'urgencies'));
    }

    public function create(): View
    {
        $this->authorize('create', SurgeryRequest::class);

        /** @var User $user */
        $user = Auth::user();

        $patients = Patient::authorizedForDoctor($user)
            ->orderBy('last_name')
            ->get(['id', 'patient_no', 'first_name', 'last_name']);

        $procedureCatalog = $this->getProcedureCatalogSuggestions();
        $urgencies        = SurgeryRequest::URGENCIES;
        $anesthesiaTypes  = SurgeryRequest::ANESTHESIA_TYPES;

        return view('surgery.requests.create', compact('patients', 'procedureCatalog', 'urgencies', 'anesthesiaTypes'));
    }

    public function store(StoreSurgeryRequestRequest $request): RedirectResponse
    {
        $this->authorize('create', SurgeryRequest::class);

        $validated = $request->validated();
        $patient   = Patient::findOrFail($validated['patient_id']);

        // Verify the doctor is authorized to create a request for this specific patient
        $this->authorize('create', [SurgeryRequest::class, $patient]);

        $nextSequence = ((int) SurgeryRequest::max('id')) + 1;
        $requestNo    = 'SR-' . date('Y') . '-' . str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
        while (SurgeryRequest::where('request_no', $requestNo)->exists()) {
            $nextSequence++;
            $requestNo = 'SR-' . date('Y') . '-' . str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
        }

        // Explicitly whitelist clinical request fields only; never creates an OR schedule or assigns an OR/team.
        $payload = [
            'request_no'         => $requestNo,
            'patient_id'         => (int) $validated['patient_id'],
            'doctor_id'          => Auth::id(),
            'procedure_name'     => trim($validated['procedure_name']),
            'urgency'            => $validated['urgency'],
            'anesthesia_type'    => $validated['anesthesia_type'] ?? null,
            'estimated_duration' => isset($validated['estimated_duration']) && $validated['estimated_duration'] !== ''
                ? (int) $validated['estimated_duration']
                : null,
            'diagnosis'          => trim($validated['diagnosis']),
            'notes'              => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                ? trim((string) $validated['notes'])
                : null,
            'status'             => 'Pending',
            'requested_at'       => now(),
        ];

        if (Schema::hasColumn('surgery_requests', 'clinical_indication')) {
            $payload['clinical_indication'] = trim($validated['clinical_indication']);
        }
        if (Schema::hasColumn('surgery_requests', 'requested_surgery_date')) {
            $payload['requested_surgery_date'] = $validated['requested_surgery_date'] ?? null;
        }

        $created = SurgeryRequest::create($payload);

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Surgery Request Created',
            'module'        => 'Surgery',
            'severity'      => ActivityLog::SEVERITY_INFO,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => "Surgery request [{$created->request_no}] for {$created->procedure_name} was submitted.",
            'loggable_type' => SurgeryRequest::class,
            'loggable_id'   => $created->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('surgery.requests.index')
            ->with('success', 'Surgery request submitted successfully.');
    }

    public function show(SurgeryRequest $surgeryRequest, SorsLifecycleTimelineService $timelineService): View
    {
        $this->authorize('view', $surgeryRequest);

        $relations = [
            'patient',
            'doctor',
            'cancelledBy',
            'cancellationRequestedBy',
            'schedule.operatingRoom',
            'schedule.surgicalTeam.surgeon',
            'schedule.surgicalTeam.members.user',
            'schedule.scheduledBy',
            'schedule.readinessUpdatedBy',
            'schedule.approvedBy',
            'schedule.delays.reportedBy',
            'schedules.operatingRoom',
            'schedules.surgicalTeam.surgeon',
            'schedules.approvedBy',
            'schedules.postponedBy',
            'schedules.cancelledBy',
            'schedules.emergencyStartedBy',
            'schedules.delays.reportedBy',
        ];

        $surgeryRequest->load($relations);

        $scheduleConcerns = ActivityLog::with('user')
            ->where('module', 'Surgery')
            ->where('action', 'Doctor Raised Schedule Concern')
            ->where('loggable_type', SurgeryRequest::class)
            ->where('loggable_id', $surgeryRequest->id)
            ->orderByDesc('logged_at')
            ->orderByDesc('id')
            ->get();

        $lifecycleTimeline = $timelineService->buildForRequest($surgeryRequest);

        return view('surgery.requests.show', compact('surgeryRequest', 'scheduleConcerns', 'lifecycleTimeline'));
    }

    public function edit(SurgeryRequest $surgeryRequest): View
    {
        abort_if(! in_array($surgeryRequest->status, ['Pending', 'Returned for Clarification'], true), 422, 'Only pending or clarification-requested surgery requests can be edited.');
        $this->authorize('update', $surgeryRequest);

        /** @var User $user */
        $user = Auth::user();

        $patients = Patient::authorizedForDoctor($user)
            ->orderBy('last_name')
            ->get(['id', 'patient_no', 'first_name', 'last_name']);

        $procedureCatalog = $this->getProcedureCatalogSuggestions();
        $urgencies        = SurgeryRequest::URGENCIES;
        $anesthesiaTypes  = SurgeryRequest::ANESTHESIA_TYPES;

        return view('surgery.requests.edit', compact('surgeryRequest', 'patients', 'procedureCatalog', 'urgencies', 'anesthesiaTypes'));
    }

    public function update(StoreSurgeryRequestRequest $request, SurgeryRequest $surgeryRequest): RedirectResponse
    {
        abort_if(! in_array($surgeryRequest->status, ['Pending', 'Returned for Clarification'], true), 422, 'Only pending or clarification-requested surgery requests can be edited.');
        $this->authorize('update', $surgeryRequest);

        $validated = $request->validated();
        $patient   = Patient::findOrFail($validated['patient_id']);
        $this->authorize('create', [SurgeryRequest::class, $patient]);

        $payload = [
            'patient_id'         => (int) $validated['patient_id'],
            'procedure_name'     => trim($validated['procedure_name']),
            'urgency'            => $validated['urgency'],
            'anesthesia_type'    => $validated['anesthesia_type'] ?? null,
            'estimated_duration' => isset($validated['estimated_duration']) && $validated['estimated_duration'] !== ''
                ? (int) $validated['estimated_duration']
                : null,
            'diagnosis'          => trim($validated['diagnosis']),
            'notes'              => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                ? trim((string) $validated['notes'])
                : null,
        ];

        if ($surgeryRequest->status === 'Returned for Clarification') {
            $payload['status'] = 'Pending';
        }

        if (Schema::hasColumn('surgery_requests', 'clinical_indication')) {
            $payload['clinical_indication'] = trim($validated['clinical_indication']);
        }
        if (Schema::hasColumn('surgery_requests', 'requested_surgery_date')) {
            $payload['requested_surgery_date'] = $validated['requested_surgery_date'] ?? null;
        }

        $surgeryRequest->update($payload);

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Surgery Request Updated',
            'module'        => 'Surgery',
            'severity'      => ActivityLog::SEVERITY_INFO,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => "Surgery request [{$surgeryRequest->request_no}] was updated.",
            'loggable_type' => SurgeryRequest::class,
            'loggable_id'   => $surgeryRequest->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('surgery.requests.show', $surgeryRequest)
            ->with('success', 'Surgery request updated.');
    }

    public function destroy(SurgeryRequest $surgeryRequest): RedirectResponse
    {
        abort_if($surgeryRequest->status !== 'Pending', 422, 'Only pending surgery requests can be cancelled.');
        $this->authorize('delete', $surgeryRequest);

        $surgeryRequest->update(['status' => 'Cancelled']);

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Surgery Request Cancelled',
            'module'        => 'Surgery',
            'severity'      => ActivityLog::SEVERITY_WARNING,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => "Surgery request [{$surgeryRequest->request_no}] was cancelled by requesting physician.",
            'loggable_type' => SurgeryRequest::class,
            'loggable_id'   => $surgeryRequest->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('surgery.requests.index')
            ->with('success', 'Surgery request cancelled.');
    }

    /**
     * SORS Staff (OR Coordinator) reviews a Pending clinical surgery request:
     * Accepted (eligible for OR scheduling), Returned for Clarification, or Rejected.
     * SORS Staff never modifies the Doctor's clinical fields here.
     */
    public function review(Request $request, SurgeryRequest $surgeryRequest, SorsNotificationService $notifier): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        if (! $actor->hasRole('or-coordinator')) {
            abort(403, 'Unauthorized. Only OR Coordinators may review surgery requests.');
        }

        if (! in_array($surgeryRequest->status, ['Pending', 'Returned for Clarification'], true)) {
            abort(422, "Only Pending or Returned for Clarification requests can be reviewed (current status: {$surgeryRequest->status}).");
        }

        $this->authorize('review', $surgeryRequest);

        $validated = $request->validate([
            'decision'     => ['required', 'in:Accepted,Returned for Clarification,Rejected'],
            'review_notes' => ['nullable', 'string', 'max:2000', 'required_if:decision,Returned for Clarification,Rejected'],
        ], [
            'review_notes.required_if' => 'Feedback remarks are required when returning a request for clarification or rejecting it.',
        ]);

        $decision = $validated['decision'];
        $notes    = isset($validated['review_notes']) ? trim((string) $validated['review_notes']) : null;

        DB::transaction(function () use ($surgeryRequest, $actor, $decision, $notes) {
            $locked = SurgeryRequest::where('id', $surgeryRequest->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['Pending', 'Returned for Clarification'], true)) {
                abort(422, "Only Pending or Returned for Clarification requests can be reviewed (current status: {$locked->status}).");
            }

            $previousStatus = $locked->status;
            $locked->update(['status' => $decision]);

            $action = match ($decision) {
                'Accepted'                   => 'Surgery Request Accepted',
                'Returned for Clarification' => 'Surgery Request Returned for Clarification',
                'Rejected'                   => 'Surgery Request Rejected',
                default                      => 'Surgery Request Reviewed',
            };

            $desc = sprintf('SORS Coordinator reviewed [%s] (%s -> %s).', $locked->request_no, $previousStatus, $decision);
            if ($notes !== null && $notes !== '') {
                $desc .= " Remarks: {$notes}";
            }

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => $action,
                'module'        => 'Surgery',
                'severity'      => $decision === 'Accepted' ? ActivityLog::SEVERITY_INFO : ActivityLog::SEVERITY_WARNING,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => $desc,
                'loggable_type' => SurgeryRequest::class,
                'loggable_id'   => $locked->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);
        });

        $notifier->notifyRequestReviewed($surgeryRequest->fresh(), $actor, $decision);

        return back()->with('success', "Surgery request marked as {$decision}.");
    }

    public function cancel(Request $request, SurgeryRequest $surgeryRequest, SorsNotificationService $notifier): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::user();

        if (! $actor->hasRole('doctor')) {
            abort(403, 'Unauthorized. Only the requesting Doctor may cancel a clinical surgery request.');
        }

        if ((int) $surgeryRequest->doctor_id !== (int) $actor->id) {
            abort(403, 'Unauthorized. Doctors may only cancel their own surgery requests.');
        }

        if (
            in_array($surgeryRequest->status, ['In Progress', 'Completed', 'Cancelled', 'Rejected'], true)
            || $surgeryRequest->schedules()->whereIn('status', ['In Progress', 'Completed'])->exists()
        ) {
            abort(422, "Cannot cancel a surgery request once its operation is In Progress, Completed, Rejected, or already Cancelled (current status: {$surgeryRequest->status}).");
        }

        $this->authorize('cancel', $surgeryRequest);

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'cancellation_reason.required' => 'A cancellation reason is required to cancel a surgery request.',
            'cancellation_reason.min'      => 'Please provide a cancellation reason of at least 5 characters.',
            'cancellation_reason.max'      => 'Cancellation reason cannot exceed 2,000 characters.',
        ]);

        $reason = trim((string) $validated['cancellation_reason']);
        $flaggedForScheduleReview = false;

        DB::transaction(function () use ($surgeryRequest, $actor, $reason, &$flaggedForScheduleReview) {
            $lockedRequest = SurgeryRequest::where('id', $surgeryRequest->id)->lockForUpdate()->firstOrFail();

            if (
                in_array($lockedRequest->status, ['In Progress', 'Completed', 'Cancelled', 'Rejected'], true)
                || $lockedRequest->schedules()->whereIn('status', ['In Progress', 'Completed'])->exists()
            ) {
                abort(422, "Cannot cancel a surgery request with status [{$lockedRequest->status}].");
            }

            $previousStatus = $lockedRequest->status;
            $activeSchedules = $lockedRequest->schedules()
                ->whereIn('status', ['Scheduled', 'Delayed'])
                ->lockForUpdate()
                ->get();

            // Owning Doctor cancelling a clinical surgery request always marks the clinical request Cancelled
            // so it can never be newly scheduled or rescheduled again.
            $reqUpdate = ['status' => 'Cancelled'];
            if (Schema::hasColumn('surgery_requests', 'cancellation_reason')) {
                $reqUpdate['cancellation_reason'] = $reason;
            }
            if (Schema::hasColumn('surgery_requests', 'cancelled_by')) {
                $reqUpdate['cancelled_by'] = $actor->id;
            }
            if (Schema::hasColumn('surgery_requests', 'cancelled_at')) {
                $reqUpdate['cancelled_at'] = now();
            }

            if ($activeSchedules->isNotEmpty()) {
                // Active OR schedule(s) exist: preserve them untouched for SORS operational review
                // and do NOT silently delete or release the operating room reservation.
                $flaggedForScheduleReview = true;

                if (Schema::hasColumn('surgery_requests', 'cancellation_requested_by')) {
                    $reqUpdate['cancellation_requested_by'] = $actor->id;
                }
                if (Schema::hasColumn('surgery_requests', 'cancellation_requested_at')) {
                    $reqUpdate['cancellation_requested_at'] = now();
                }

                $lockedRequest->update($reqUpdate);

                foreach ($activeSchedules as $activeSched) {
                    if (Schema::hasColumn('surgery_schedules', 'doctor_cancellation_review_required')) {
                        $activeSched->update(['doctor_cancellation_review_required' => true]);
                    }
                }

                ActivityLog::create([
                    'user_id'       => $actor->id,
                    'action'        => 'Surgery Request Cancelled',
                    'module'        => 'Surgery',
                    'severity'      => ActivityLog::SEVERITY_WARNING,
                    'result'        => ActivityLog::RESULT_SUCCESS,
                    'description'   => sprintf(
                        'Doctor cancelled clinical surgery request [%s] (%s -> Cancelled). Active OR schedule(s) preserved and flagged for SORS Staff operational review and room release. Reason: %s',
                        $lockedRequest->request_no,
                        $previousStatus,
                        $reason
                    ),
                    'loggable_type' => SurgeryRequest::class,
                    'loggable_id'   => $lockedRequest->id,
                    'ip_address'    => request()->ip(),
                    'logged_at'     => now(),
                ]);
            } else {
                $lockedRequest->update($reqUpdate);

                ActivityLog::create([
                    'user_id'       => $actor->id,
                    'action'        => 'Surgery Request Cancelled',
                    'module'        => 'Surgery',
                    'severity'      => ActivityLog::SEVERITY_WARNING,
                    'result'        => ActivityLog::RESULT_SUCCESS,
                    'description'   => sprintf(
                        'Doctor cancelled clinical surgery request [%s] (%s -> Cancelled). Reason: %s',
                        $lockedRequest->request_no,
                        $previousStatus,
                        $reason
                    ),
                    'loggable_type' => SurgeryRequest::class,
                    'loggable_id'   => $lockedRequest->id,
                    'ip_address'    => request()->ip(),
                    'logged_at'     => now(),
                ]);
            }
        });

        $freshRequest = $surgeryRequest->fresh(['schedule.surgicalTeam']);
        $notifier->notifyDoctorCancelledRequest($freshRequest, $actor, $flaggedForScheduleReview);

        if ($flaggedForScheduleReview) {
            return back()->with('warning', 'Surgery request cancelled. SORS Staff have been notified to review and release the active OR reservation.');
        }

        return back()->with('success', 'Surgery request cancelled.');
    }

    /**
     * Owning Doctor raises a clinical concern or requests clarification regarding an existing
     * or proposed replacement OR schedule without receiving OR operational scheduling controls.
     */
    public function raiseScheduleConcern(Request $request, SurgeryRequest $surgeryRequest, SorsNotificationService $notifier): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::user();

        if (! $actor->hasRole('doctor')) {
            abort(403, 'Unauthorized. Only the requesting Doctor may submit a clinical schedule concern.');
        }

        if ((int) $surgeryRequest->doctor_id !== (int) $actor->id) {
            abort(403, 'Unauthorized. Doctors may only raise schedule concerns for their own surgery requests.');
        }

        if (in_array($surgeryRequest->status, ['Completed', 'Cancelled', 'Rejected'], true)) {
            abort(422, "Cannot raise a schedule concern for a {$surgeryRequest->status} surgery request.");
        }

        if (! $surgeryRequest->schedules()->exists()) {
            abort(422, 'Cannot raise a schedule concern because no OR schedule exists for this surgery request.');
        }

        $this->authorize('raiseScheduleConcern', $surgeryRequest);

        $validated = $request->validate([
            'concern_notes' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'concern_notes.required' => 'Please describe your clinical concern or clarification request.',
            'concern_notes.min'      => 'Please provide at least 5 characters explaining your clinical concern.',
            'concern_notes.max'      => 'Concern notes cannot exceed 2,000 characters.',
        ]);

        $notes = trim((string) $validated['concern_notes']);
        $latestSchedule = $surgeryRequest->schedule;

        ActivityLog::create([
            'user_id'       => $actor->id,
            'action'        => 'Doctor Raised Schedule Concern',
            'module'        => 'Surgery',
            'severity'      => ActivityLog::SEVERITY_WARNING,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => sprintf(
                'Dr. %s raised a clinical concern regarding %s (%s): %s',
                $actor->name,
                $latestSchedule ? $latestSchedule->schedule_no : 'OR schedule',
                $surgeryRequest->request_no,
                $notes
            ),
            'loggable_type' => SurgeryRequest::class,
            'loggable_id'   => $surgeryRequest->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        $notifier->notifyDoctorRaisedScheduleConcern($surgeryRequest->fresh(['schedule.surgicalTeam']), $actor, $notes);

        return back()->with('success', 'Your clinical schedule concern has been recorded and sent to SORS Staff and Hospital Admin.');
    }

    /**
     * Reuse existing SORS entries in `catalog_services` (without creating any duplicate catalog)
     * as selectable procedure suggestions for the Doctor's Submit Surgery Request form.
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function getProcedureCatalogSuggestions()
    {
        if (! Schema::hasTable('catalog_services')) {
            return collect();
        }

        return DB::table('catalog_services')
            ->where('module', 'SORS')
            ->where('status', 'active')
            ->orderBy('name')
            ->pluck('name');
    }
}
