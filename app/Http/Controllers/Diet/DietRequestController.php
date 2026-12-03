<?php

namespace App\Http\Controllers\Diet;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDietRequestRequest;
use App\Models\ActivityLog;
use App\Models\DietaryCoordinationLog;
use App\Models\DietRequest;
use App\Models\MealSchedule;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * DietRequestController — Doctors submit, update, and discontinue clinical diet & nutrition orders;
 * Staff – DNMS (Dietitians) review clinical orders (Accept / Return for Clarification / Reject)
 * without altering the Doctor's clinical instructions.
 */
class DietRequestController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', DietRequest::class);

        /** @var User $user */
        $user = Auth::user();

        $query = DietRequest::visibleTo($user)->with([
            'patient',
            'doctor',
            'dietPlan.mealSchedules',
            'reviewedBy',
            'supersedesRequest',
            'amendments',
        ]);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('request_no', 'like', "%{$search}%")
                    ->orWhere('diet_type', 'like', "%{$search}%")
                    ->orWhere('clinical_indication', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('last_name', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('patient_no', 'like', "%{$search}%"));
            });
        }

        if ($s = $request->input('status')) {
            $query->where('status', $s);
        }

        $dietRequests = $query->latest()->paginate(15)->withQueryString();
        $statuses     = DietRequest::STATUSES;

        return view('diet.requests.index', compact('dietRequests', 'statuses'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', DietRequest::class);

        /** @var User $user */
        $user = Auth::user();

        $patients = Patient::authorizedForDoctor($user)
            ->orderBy('last_name')
            ->get(['id', 'patient_no', 'first_name', 'last_name', 'middle_name', 'patient_type', 'admission_status', 'ward', 'bed_number']);

        $selectedPatientContext = null;
        $preselectedPatientId = old('patient_id', $request->query('patient_id'));
        if ($preselectedPatientId && is_numeric($preselectedPatientId)) {
            $selectedPatient = $patients->firstWhere('id', (int) $preselectedPatientId);
            if ($selectedPatient) {
                $selectedPatientContext = $this->buildPatientContextPayload($selectedPatient);
            }
        }

        return view('diet.requests.create', array_merge(
            compact('patients', 'selectedPatientContext'),
            $this->formOptionArrays()
        ));
    }

    /**
     * Doctor-only JSON endpoint returning authoritative encounter/admission info, documented allergies,
     * and read-only diagnosis suggestion for the selected patient.
     */
    public function patientContext(Patient $patient): JsonResponse
    {
        $this->authorize('create', [DietRequest::class, $patient]);

        return response()->json($this->buildPatientContextPayload($patient));
    }

    public function store(StoreDietRequestRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validated();
        $patient   = Patient::findOrFail((int) $validated['patient_id']);
        $this->authorize('create', [DietRequest::class, $patient]);

        $payload = $this->buildClinicalOrderPayload($validated, $patient);

        $dietRequest = DB::transaction(function () use ($payload, $user) {
            return DietRequest::create(array_merge($payload, [
                'request_no'   => $this->nextRequestNo(),
                'doctor_id'    => $user->id,
                'status'       => 'Pending',
                'requested_at' => now(),
            ]));
        });

        $isNpo  = $dietRequest->isNpoOrder();
        $heldCount = $isNpo ? $this->holdExistingScheduledMealsForNpo($dietRequest, $user) : 0;

        $action = $isNpo ? 'NPO Diet Order Created' : 'Diet Request Created';
        $desc   = $isNpo
            ? "NPO (Nothing by Mouth) clinical order [{$dietRequest->request_no}] submitted. Effective: {$dietRequest->effective_at?->format('M d, Y h:i A')}. Indication: {$dietRequest->clinical_indication}" . ($heldCount > 0 ? " ({$heldCount} pending scheduled meal(s) automatically flagged Held (NPO))." : '')
            : "Diet request [{$dietRequest->request_no}] ({$dietRequest->diet_type}) was submitted.";

        $this->log($action, $desc, $dietRequest, $isNpo ? ActivityLog::SEVERITY_WARNING : ActivityLog::SEVERITY_INFO);
        $this->notifyDietitiansOfOrder($dietRequest, $user, $isNpo);

        return redirect()->route('diet.requests.index')
            ->with('success', $isNpo
                ? 'NPO (Nothing by Mouth) clinical order submitted and flagged for Dietitian review.' . ($heldCount > 0 ? " {$heldCount} existing non-served scheduled meal(s) were automatically flagged Held (NPO)." : '')
                : 'Diet request submitted successfully.');
    }

    public function show(DietRequest $dietRequest): View
    {
        $this->authorize('view', $dietRequest);

        $relations = ['patient', 'doctor', 'dietPlan.dietitian', 'dietPlan.mealSchedules.delays', 'dietPlan.mealSchedules.preparedBy', 'dietPlan.mealSchedules.dispatchedBy', 'dietPlan.mealSchedules.deliveredBy'];
        if (Schema::hasColumn('diet_requests', 'patient_admission_id')) {
            $relations[] = 'admission';
            $relations[] = 'reviewedBy';
            $relations[] = 'discontinuedBy';
        }
        if (Schema::hasColumn('diet_requests', 'supersedes_request_id')) {
            $relations[] = 'supersedesRequest';
            $relations[] = 'amendments.dietPlan';
            $relations[] = 'cancelledBy';
        }
        if (Schema::hasColumn('diet_requests', 'npo_acknowledged_by')) {
            $relations[] = 'npoAcknowledgedBy';
        }
        if (Schema::hasTable('nutrition_assessments')) {
            $relations[] = 'nutritionAssessments.dietitian';
        }
        if (Schema::hasTable('dietary_coordination_logs')) {
            $relations[] = 'coordinationLogs.dietitian';
        }
        $dietRequest->load($relations);

        $heldMealsCount = 0;
        if ($dietRequest->isNpoOrder() && Schema::hasColumn('meal_schedules', 'delivery_status')) {
            $heldMealsCount = MealSchedule::where('delivery_status', 'Held (NPO)')
                ->whereHas('dietPlan.dietRequest', fn ($q) => $q->where('patient_id', $dietRequest->patient_id))
                ->count();
        }

        $auditHistory = ActivityLog::with('user')
            ->where('module', 'Diet & Nutrition')
            ->where('loggable_type', DietRequest::class)
            ->where('loggable_id', $dietRequest->id)
            ->orderBy('logged_at')
            ->orderBy('id')
            ->get();

        return view('diet.requests.show', compact('dietRequest', 'auditHistory', 'heldMealsCount'));
    }

    public function edit(DietRequest $dietRequest): View
    {
        $this->authorize('update', $dietRequest);

        /** @var User $user */
        $user = Auth::user();

        $patients = Patient::authorizedForDoctor($user)
            ->orderBy('last_name')
            ->get(['id', 'patient_no', 'first_name', 'last_name', 'middle_name', 'patient_type', 'admission_status', 'ward', 'bed_number']);

        $selectedPatientContext = $dietRequest->patient
            ? $this->buildPatientContextPayload($dietRequest->patient, $dietRequest->id)
            : null;

        return view('diet.requests.edit', array_merge(
            compact('dietRequest', 'patients', 'selectedPatientContext'),
            $this->formOptionArrays()
        ));
    }

    public function update(StoreDietRequestRequest $request, DietRequest $dietRequest): RedirectResponse
    {
        $this->authorize('update', $dietRequest);

        $validated = $request->validated();
        $patient   = Patient::findOrFail((int) $validated['patient_id']);
        $this->authorize('create', [DietRequest::class, $patient]);

        $wasReturned = $dietRequest->status === 'Returned for Clarification';
        $payload     = $this->buildClinicalOrderPayload($validated, $patient, $dietRequest->id);

        if ($wasReturned) {
            $payload['status'] = 'Pending';
        }

        $dietRequest->update($payload);

        $this->log(
            $wasReturned ? 'Diet Request Resubmitted' : 'Diet Request Updated',
            $wasReturned
                ? "Diet request [{$dietRequest->request_no}] was revised by the Doctor and resubmitted for Dietitian review."
                : "Diet request [{$dietRequest->request_no}] was updated.",
            $dietRequest
        );

        return redirect()->route('diet.requests.show', $dietRequest)
            ->with('success', $wasReturned ? 'Diet request revised and resubmitted for Dietitian review.' : 'Diet request updated.');
    }

    /**
     * Staff – DNMS (Dietitian) reviews a Pending or Returned for Clarification clinical diet order:
     * Accepted, Returned for Clarification (reason required), or Rejected (reason required).
     * Never silently alters the Doctor's clinical diet order fields.
     */
    public function review(Request $request, DietRequest $dietRequest): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        if (! $actor->hasRole('dietitian')) {
            abort(403, 'Unauthorized. Only Dietitians may review clinical diet orders.');
        }

        if (! in_array($dietRequest->status, ['Pending', 'Returned for Clarification'], true)) {
            abort(422, "Only Pending or Returned for Clarification diet orders can be reviewed (current status: {$dietRequest->status}).");
        }

        $this->authorize('review', $dietRequest);

        $validated = $request->validate([
            'decision'     => ['required', 'in:Accepted,Returned for Clarification,Rejected'],
            'review_notes' => ['nullable', 'string', 'max:2000', 'required_if:decision,Returned for Clarification,Rejected'],
        ], [
            'review_notes.required_if' => 'A clinical or operational reason is required when returning for clarification or rejecting a diet order.',
        ]);

        $decision = $validated['decision'];
        $notes    = isset($validated['review_notes']) ? trim((string) $validated['review_notes']) : null;

        DB::transaction(function () use ($dietRequest, $actor, $decision, $notes) {
            $locked = DietRequest::whereKey($dietRequest->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['Pending', 'Returned for Clarification'], true)) {
                abort(422, "Only Pending or Returned for Clarification diet orders can be reviewed (current status: {$locked->status}).");
            }

            $prevStatus = $locked->status;
            $updateData = ['status' => $decision];

            if (Schema::hasColumn('diet_requests', 'dietitian_review_notes')) {
                $updateData['dietitian_review_notes'] = $notes;
                $updateData['reviewed_by']            = $actor->id;
                $updateData['reviewed_at']            = now();
            }

            $locked->update($updateData);

            $action = match ($decision) {
                'Accepted'                   => 'Diet Request Accepted',
                'Returned for Clarification' => 'Diet Request Returned for Clarification',
                'Rejected'                   => 'Diet Request Rejected',
                default                      => 'Diet Request Reviewed',
            };

            $desc = sprintf('Dietitian reviewed [%s] (%s -> %s).', $locked->request_no, $prevStatus, $decision);
            if ($notes !== null && $notes !== '') {
                $desc .= " Remarks: {$notes}";
            }

            $this->log($action, $desc, $locked, $decision === 'Accepted' ? ActivityLog::SEVERITY_INFO : ActivityLog::SEVERITY_WARNING);
        });

        $this->notifyDoctorOfReview($dietRequest->fresh(), $actor, $decision);

        return back()->with('success', "Diet order marked as {$decision}.");
    }

    /**
     * Dietitian acknowledges and records an active NPO clinical restriction in the patient's nutrition workflow.
     * Automatically flags any existing non-served scheduled meals for the patient as Held (NPO) without touching served meals,
     * and logs an NPO Hold Communicated dietary coordination entry.
     */
    public function acknowledgeNpo(Request $request, DietRequest $dietRequest): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        if (! $actor->hasRole('dietitian')) {
            abort(403, 'Unauthorized. Only Dietitians may record NPO restrictions in the nutrition workflow.');
        }

        if (! $dietRequest->isNpoOrder()) {
            abort(422, 'Only NPO (Nothing by Mouth) clinical orders can be acknowledged via the NPO workflow.');
        }

        $this->authorize('acknowledgeNpo', $dietRequest);

        $validated = $request->validate([
            'npo_coordination_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $notes = ! empty($validated['npo_coordination_notes'])
            ? trim((string) $validated['npo_coordination_notes'])
            : 'NPO restriction recorded in nutrition workflow; oral meals held and communicated to food service.';

        $now = now();
        $heldCount = 0;

        DB::transaction(function () use ($dietRequest, $actor, $notes, $now, &$heldCount) {
            $locked = DietRequest::whereKey($dietRequest->id)->lockForUpdate()->firstOrFail();

            $update = [];
            if (in_array($locked->status, ['Pending', 'Accepted'], true)) {
                $update['status'] = 'Active';
            }
            if (Schema::hasColumn('diet_requests', 'reviewed_by') && ! $locked->reviewed_by) {
                $update['reviewed_by'] = $actor->id;
                $update['reviewed_at'] = $now;
            }
            if (Schema::hasColumn('diet_requests', 'npo_acknowledged_by')) {
                $update['npo_acknowledged_by']    = $actor->id;
                $update['npo_acknowledged_at']    = $now;
                $update['npo_coordination_notes'] = $notes;
            }
            if (! empty($update)) {
                $locked->update($update);
            }

            $heldCount = $this->holdExistingScheduledMealsForNpo($locked, $actor);

            if (Schema::hasTable('dietary_coordination_logs')) {
                DietaryCoordinationLog::create([
                    'diet_plan_id'                 => $locked->dietPlan?->id,
                    'diet_request_id'              => $locked->id,
                    'patient_id'                   => $locked->patient_id,
                    'dietitian_id'                 => $actor->id,
                    'coordination_status'          => 'NPO Hold Communicated',
                    'food_service_notes'           => $notes,
                    'special_instructions_summary' => 'NPO (Nothing by Mouth) active — hold all oral meals. IV fluids and medications remain under physician/nursing orders.',
                    'effective_at'                 => $locked->effective_at ?? $now,
                    'coordinated_at'               => $now,
                ]);
            }

            $this->log(
                'NPO Restriction Recorded in Nutrition Plan',
                sprintf(
                    'Dietitian %s acknowledged NPO order [%s] and communicated NPO hold. %d existing non-served meal(s) held. Notes: %s',
                    $actor->name,
                    $locked->request_no,
                    $heldCount,
                    $notes
                ),
                $locked,
                ActivityLog::SEVERITY_WARNING
            );
        });

        if (Schema::hasTable('notifications') && $dietRequest->doctor_id) {
            Notification::create([
                'user_id'    => $dietRequest->doctor_id,
                'type'       => 'dnms_npo_acknowledged',
                'title'      => "NPO Restriction Recorded — {$dietRequest->request_no}",
                'message'    => "Dietitian {$actor->name} recorded NPO restriction {$dietRequest->request_no} in the patient's nutrition workflow and held oral meals.",
                'module'     => 'Diet & Nutrition',
                'target_url' => route('diet.requests.show', $dietRequest),
                'priority'   => 'urgent',
                'is_read'    => false,
            ]);
        }

        return back()->with('success', 'NPO restriction recorded and communicated.' . ($heldCount > 0 ? " {$heldCount} existing non-served scheduled meal(s) flagged Held (NPO)." : ''));
    }

    /**
     * Originating Doctor discontinues an active/pending/accepted diet order (including NPO orders)
     * with a mandatory clinical reason and full audit trail.
     * Dietitian and kitchen staff can NEVER independently discontinue an NPO or clinical diet order.
     */
    public function discontinue(Request $request, DietRequest $dietRequest): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        if (! $actor->hasRole('doctor')) {
            abort(403, 'Unauthorized. Only the ordering Doctor may discontinue a clinical diet or NPO order.');
        }

        if ((int) $dietRequest->doctor_id !== (int) $actor->id) {
            abort(403, 'Unauthorized. Doctors may only discontinue their own diet orders.');
        }

        if (! in_array($dietRequest->status, ['Pending', 'Accepted', 'Returned for Clarification', 'Active'], true)) {
            abort(422, "Cannot discontinue a diet order with status [{$dietRequest->status}].");
        }

        $this->authorize('discontinue', $dietRequest);

        $validated = $request->validate([
            'discontinued_reason' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'discontinued_reason.required' => 'A clinical reason is required to discontinue this diet order.',
            'discontinued_reason.min'      => 'Please provide a discontinuation reason of at least 5 characters.',
        ]);

        $reason = trim((string) $validated['discontinued_reason']);
        $wasNpo = $dietRequest->isNpoOrder();

        DB::transaction(function () use ($dietRequest, $actor, $reason, $wasNpo) {
            $locked = DietRequest::whereKey($dietRequest->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['Pending', 'Accepted', 'Returned for Clarification', 'Active'], true)) {
                abort(422, "Cannot discontinue a diet order with status [{$locked->status}].");
            }

            $prevStatus = $locked->status;
            $updateData = ['status' => 'Discontinued'];
            if (Schema::hasColumn('diet_requests', 'discontinued_reason')) {
                $updateData['discontinued_reason'] = $reason;
                $updateData['discontinued_by']     = $actor->id;
                $updateData['discontinued_at']     = now();
            }

            $locked->update($updateData);

            $this->log(
                $wasNpo ? 'NPO Order Discontinued' : 'Diet Request Discontinued',
                sprintf(
                    'Doctor discontinued %s [%s] (%s -> Discontinued). Reason: %s',
                    $wasNpo ? 'NPO order' : 'diet order',
                    $locked->request_no,
                    $prevStatus,
                    $reason
                ),
                $locked,
                ActivityLog::SEVERITY_WARNING
            );
        });

        $this->notifyDietitiansOfDiscontinuation($dietRequest->fresh(), $actor, $wasNpo);

        return back()->with('success', $wasNpo
            ? 'NPO order discontinued and Dietitian notified. Previously held meals are NOT automatically resumed — submit an updated clinical diet order for Dietitian review before activating a new meal plan.'
            : 'Diet order discontinued and Dietitian notified.');
    }

    /**
     * Originating Doctor cancels an eligible clinical diet request with a mandatory reason.
     * Requests with active diet plans or ongoing meal preparation/dispatch trigger operational review
     * and never silently erase prepared or delivered meals.
     */
    public function cancel(Request $request, DietRequest $dietRequest): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        if (! $actor->hasRole('doctor')) {
            abort(403, 'Unauthorized. Only the ordering Doctor may cancel a clinical diet request.');
        }

        if ((int) $dietRequest->doctor_id !== (int) $actor->id) {
            abort(403, 'Unauthorized. Doctors may only cancel their own diet requests.');
        }

        $this->authorize('cancel', $dietRequest);

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'cancellation_reason.required' => 'A meaningful clinical cancellation reason is required.',
            'cancellation_reason.min'      => 'Please provide a cancellation reason of at least 5 characters.',
        ]);

        $reason = trim((string) $validated['cancellation_reason']);
        $dietRequest->loadMissing('dietPlan.mealSchedules');

        $hasActivePlan = $dietRequest->dietPlan !== null
            && in_array($dietRequest->dietPlan->status, ['Active', 'Revised'], true);
        $hasOngoingMeals = $dietRequest->hasOngoingMealPreparationOrDispatch();

        // Prevent silent cancellation when an active meal plan or ongoing meal prep/dispatch exists
        if ($hasActivePlan || $hasOngoingMeals) {
            if (Schema::hasColumn('diet_requests', 'cancellation_review_required')) {
                $dietRequest->update([
                    'cancellation_review_required' => true,
                    'cancellation_reason'          => $reason,
                ]);
            }

            $this->log(
                'Diet Request Cancellation Review Required',
                sprintf(
                    'Doctor requested cancellation of [%s] (status: %s), but an active diet plan or ongoing meal preparation/dispatch exists. Operational review triggered. Reason: %s',
                    $dietRequest->request_no,
                    $dietRequest->status,
                    $reason
                ),
                $dietRequest,
                ActivityLog::SEVERITY_WARNING
            );

            $this->notifyDietitiansOfCancellation($dietRequest->fresh(), $actor, $reason, true);

            return back()
                ->withErrors(['cancellation_reason' => 'This order has an active diet plan or scheduled meal coordination in progress. Operational review has been triggered for the Dietitian; recorded meals were preserved.'])
                ->with('warning', 'Cancellation operational review triggered. Dietitian has been alerted so active diet plans and scheduled meals are handled safely.');
        }

        $prevStatus = $dietRequest->status;
        $updateData = ['status' => 'Cancelled'];
        if (Schema::hasColumn('diet_requests', 'cancellation_reason')) {
            $updateData['cancellation_reason'] = $reason;
            $updateData['cancelled_by']        = $actor->id;
            $updateData['cancelled_at']        = now();
        }

        $dietRequest->update($updateData);

        $this->log(
            'Diet Request Cancelled',
            sprintf('Doctor cancelled diet request [%s] (%s -> Cancelled). Reason: %s', $dietRequest->request_no, $prevStatus, $reason),
            $dietRequest,
            ActivityLog::SEVERITY_WARNING
        );

        $this->notifyDietitiansOfCancellation($dietRequest->fresh(), $actor, $reason, false);

        return redirect()->route('diet.requests.show', $dietRequest)
            ->with('success', 'Clinical diet request cancelled with recorded reason. Dietitian has been notified.');
    }

    /**
     * Show the clinical diet order amendment form (creates a linked new order without overwriting history).
     */
    public function createAmendment(DietRequest $dietRequest): View
    {
        $this->authorize('amend', $dietRequest);

        /** @var User $user */
        $user = Auth::user();
        $dietRequest->loadMissing('patient', 'dietPlan.mealSchedules');

        $patients = Patient::authorizedForDoctor($user)
            ->orderBy('last_name')
            ->get(['id', 'patient_no', 'first_name', 'last_name', 'middle_name', 'patient_type', 'admission_status', 'ward', 'bed_number']);

        $selectedPatientContext = $this->buildPatientContextPayload($dietRequest->patient);

        return view('diet.requests.amend', array_merge(
            compact('dietRequest', 'patients', 'selectedPatientContext'),
            $this->formOptionArrays()
        ));
    }

    /**
     * Store an authorized updated clinical diet order linked to the original request.
     * Preserves original order, prior diet plan, and meal delivery history intact.
     */
    public function storeAmendment(StoreDietRequestRequest $request, DietRequest $dietRequest): RedirectResponse
    {
        $this->authorize('amend', $dietRequest);

        /** @var User $user */
        $user = Auth::user();
        $validated = $request->validated();
        $patient = $dietRequest->patient;
        $this->authorize('create', [DietRequest::class, $patient]);

        $amendmentReason = trim((string) ($validated['amendment_reason'] ?? ''));
        $payload = $this->buildClinicalOrderPayload($validated, $patient);

        if (Schema::hasColumn('diet_requests', 'supersedes_request_id')) {
            $payload['supersedes_request_id'] = $dietRequest->id;
            $payload['amendment_reason']      = $amendmentReason;
        }

        $newOrder = DB::transaction(function () use ($payload, $user) {
            return DietRequest::create(array_merge($payload, [
                'request_no'   => $this->nextRequestNo(),
                'doctor_id'    => $user->id,
                'status'       => 'Pending',
                'requested_at' => now(),
            ]));
        });

        $isNpo = $newOrder->isNpoOrder();
        $heldCount = $isNpo ? $this->holdExistingScheduledMealsForNpo($newOrder, $user) : 0;

        $this->log(
            'Clinical Diet Order Updated',
            sprintf(
                'Doctor submitted updated clinical order [%s] (%s) superseding [%s]. Effective: %s. Reason: %s%s',
                $newOrder->request_no,
                $newOrder->diet_type,
                $dietRequest->request_no,
                $newOrder->effective_at?->format('M d, Y h:i A') ?? 'Immediate',
                $amendmentReason,
                $heldCount > 0 ? " ({$heldCount} existing non-served scheduled meal(s) automatically flagged Held (NPO).)" : ''
            ),
            $newOrder,
            $isNpo ? ActivityLog::SEVERITY_WARNING : ActivityLog::SEVERITY_INFO
        );

        $this->log(
            'Superseded by Updated Clinical Order',
            sprintf('Order [%s] has a pending clinical update [%s]. Reason: %s', $dietRequest->request_no, $newOrder->request_no, $amendmentReason),
            $dietRequest,
            ActivityLog::SEVERITY_WARNING
        );

        $this->notifyDietitiansOfOrder($newOrder, $user, $isNpo, $dietRequest);

        return redirect()->route('diet.requests.show', $newOrder)
            ->with('success', "Updated clinical diet order [{$newOrder->request_no}] submitted for Dietitian review. Previous order [{$dietRequest->request_no}] and its meal history have been preserved." . ($heldCount > 0 ? " {$heldCount} pending scheduled meal(s) were automatically flagged Held (NPO)." : ''));
    }

    public function destroy(DietRequest $dietRequest): RedirectResponse
    {
        $this->authorize('delete', $dietRequest);

        $updateData = ['status' => 'Cancelled'];
        if (Schema::hasColumn('diet_requests', 'cancelled_by')) {
            $updateData['cancelled_by'] = Auth::id();
            $updateData['cancelled_at'] = now();
        }
        $dietRequest->update($updateData);

        $this->log('Diet Request Cancelled', "Diet request [{$dietRequest->request_no}] was cancelled.", $dietRequest, ActivityLog::SEVERITY_WARNING);

        return redirect()->route('diet.requests.index')
            ->with('success', 'Diet request cancelled.');
    }

    /**
     * Build a strictly whitelisted, server-verified clinical diet-order payload.
     * Encounter/admission details and documented allergies are always resolved authoritatively from the database.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function buildClinicalOrderPayload(array $validated, Patient $patient, ?int $excludeRequestId = null): array
    {
        $admission           = $patient->resolveAdmissionContext();
        $documentedAllergies = DietRequest::resolveDocumentedAllergiesForPatient($patient, $excludeRequestId);

        // Additional allergies from structured array or legacy string fallback
        $additionalAllergies = [];
        if (isset($validated['additional_allergies']) && is_array($validated['additional_allergies'])) {
            $additionalAllergies = DietRequest::normalizeTagList($validated['additional_allergies']);
        } elseif (! empty($validated['allergies'])) {
            $additionalAllergies = DietRequest::splitLegacyList((string) $validated['allergies']);
        }

        // Remove duplicates already in documented allergies when storing newly reported allergies
        $docLower = array_map(fn ($a) => mb_strtolower($a), $documentedAllergies);
        $newOnlyAllergies = array_values(array_filter(
            $additionalAllergies,
            fn ($a) => ! in_array(mb_strtolower($a), $docLower, true)
        ));

        $mergedAllergies = DietRequest::normalizeTagList(array_merge($documentedAllergies, $newOnlyAllergies));
        $allergiesSummary = ! empty($mergedAllergies)
            ? implode(', ', $mergedAllergies)
            : (isset($validated['allergies']) && trim((string) $validated['allergies']) !== '' ? trim((string) $validated['allergies']) : null);

        $intolerances = isset($validated['food_intolerances']) && is_array($validated['food_intolerances'])
            ? DietRequest::normalizeTagList($validated['food_intolerances'])
            : [];

        $restrictionsList = [];
        if (isset($validated['food_restrictions_list']) && is_array($validated['food_restrictions_list'])) {
            $restrictionsList = DietRequest::normalizeTagList($validated['food_restrictions_list']);
        } elseif (! empty($validated['food_restrictions'])) {
            $restrictionsList = DietRequest::splitLegacyList((string) $validated['food_restrictions']);
        }
        $restrictionsSummary = ! empty($restrictionsList)
            ? implode(', ', $restrictionsList)
            : (isset($validated['food_restrictions']) && trim((string) $validated['food_restrictions']) !== '' ? trim((string) $validated['food_restrictions']) : null);

        $isNpo = strcasecmp((string) $validated['diet_type'], DietRequest::NPO_DIET_TYPE) === 0;
        $feedingInstructions = $isNpo
            ? []
            : (isset($validated['feeding_instructions']) && is_array($validated['feeding_instructions']) ? array_values($validated['feeding_instructions']) : []);
        $feedingOther = (! $isNpo && in_array('Other Clinical Instructions', $feedingInstructions, true) && ! empty($validated['feeding_instructions_other']))
            ? trim((string) $validated['feeding_instructions_other'])
            : null;

        $payload = [
            'patient_id'        => $patient->id,
            'diet_type'         => $validated['diet_type'],
            'allergies'         => $allergiesSummary,
            'food_restrictions' => $restrictionsSummary,
            'clinical_notes'    => isset($validated['clinical_notes']) && trim((string) $validated['clinical_notes']) !== ''
                ? trim((string) $validated['clinical_notes'])
                : null,
        ];

        if (Schema::hasColumn('diet_requests', 'clinical_indication')) {
            $payload = array_merge($payload, [
                'patient_admission_id'       => $admission['is_admitted'] ? $admission['admission_id'] : null,
                'encounter_status'           => $admission['status'],
                'admission_no'               => $admission['is_admitted'] ? $admission['admission_no'] : null,
                'ward_room_bed'              => $admission['is_admitted'] ? $admission['ward_room'] : null,
                'food_texture'               => $isNpo ? null : ($validated['food_texture'] ?? null),
                'fluid_consistency'          => $isNpo ? null : ($validated['fluid_consistency'] ?? null),
                'fluid_restriction_ml'       => isset($validated['fluid_restriction_ml']) ? (int) $validated['fluid_restriction_ml'] : null,
                'feeding_instructions'       => ! empty($feedingInstructions) ? $feedingInstructions : null,
                'feeding_instructions_other' => $feedingOther,
                'documented_allergies'       => ! empty($documentedAllergies) ? $documentedAllergies : null,
                'additional_allergies'       => ! empty($newOnlyAllergies) ? $newOnlyAllergies : null,
                'food_intolerances'          => ! empty($intolerances) ? $intolerances : null,
                'food_restrictions_list'     => ! empty($restrictionsList) ? $restrictionsList : null,
                'clinical_indication'        => trim((string) $validated['clinical_indication']),
                'nutrition_considerations'   => isset($validated['nutrition_considerations']) && trim((string) $validated['nutrition_considerations']) !== ''
                    ? trim((string) $validated['nutrition_considerations'])
                    : null,
                'effective_at'               => Carbon::parse($validated['effective_at']),
                'duration_type'              => $validated['duration_type'],
                'end_date'                   => $validated['duration_type'] === 'Specify End Date' ? ($validated['end_date'] ?? null) : null,
                'review_date'                => $validated['review_date'] ?? null,
                'is_npo'                     => $isNpo,
                'npo_discontinuation_plan'   => $isNpo && ! empty($validated['npo_discontinuation_plan'])
                    ? trim((string) $validated['npo_discontinuation_plan'])
                    : null,
            ]);
        }

        return $payload;
    }

    /**
     * Build read-only clinical context payload for the selected patient.
     *
     * @return array<string, mixed>
     */
    private function buildPatientContextPayload(Patient $patient, ?int $excludeRequestId = null): array
    {
        $admission = $patient->resolveAdmissionContext();

        return [
            'patient_id'           => $patient->id,
            'patient_no'           => $patient->patient_no,
            'full_name'            => trim($patient->last_name . ', ' . $patient->first_name),
            'admission'            => $admission,
            'documented_allergies' => DietRequest::resolveDocumentedAllergiesForPatient($patient, $excludeRequestId),
            'diagnosis_suggestion' => DietRequest::resolveDiagnosisSuggestionForPatient($patient),
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function formOptionArrays(): array
    {
        return [
            'dietTypes'           => DietRequest::DIET_TYPES,
            'foodTextures'        => DietRequest::FOOD_TEXTURES,
            'fluidConsistencies'  => DietRequest::FLUID_CONSISTENCIES,
            'feedingInstructions' => DietRequest::FEEDING_INSTRUCTIONS,
            'durationTypes'       => DietRequest::DURATION_TYPES,
            'commonAllergies'     => DietRequest::COMMON_ALLERGIES,
            'commonIntolerances'  => DietRequest::COMMON_INTOLERANCES,
            'commonRestrictions'  => DietRequest::COMMON_RESTRICTIONS,
        ];
    }

    /** Collision-safe sequential request number. */
    private function nextRequestNo(): string
    {
        $prefix = 'DR-' . date('Y') . '-';
        $n = DietRequest::count() + 1;
        do {
            $no = $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
            $n++;
        } while (DietRequest::where('request_no', $no)->exists());

        return $no;
    }

    private function log(string $action, string $description, DietRequest $dietRequest, string $severity = ActivityLog::SEVERITY_INFO): void
    {
        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => $action,
            'module'        => 'Diet & Nutrition',
            'severity'      => $severity,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => $description,
            'loggable_type' => DietRequest::class,
            'loggable_id'   => $dietRequest->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);
    }

    private function notifyDietitiansOfOrder(DietRequest $dietRequest, User $doctor, bool $isNpo, ?DietRequest $superseded = null): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $dietitianIds = User::where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('slug', 'dietitian'))
            ->pluck('id');

        $type = $superseded
            ? 'dnms_clinical_order_amended'
            : ($isNpo ? 'dnms_npo_order' : 'dnms_diet_request_created');

        foreach ($dietitianIds as $uid) {
            Notification::create([
                'user_id'    => $uid,
                'type'       => $type,
                'title'      => $superseded
                    ? "Updated Clinical Diet Order — {$dietRequest->request_no}"
                    : ($isNpo ? "NPO Clinical Order — {$dietRequest->request_no}" : "New Clinical Diet Order — {$dietRequest->request_no}"),
                'message'    => $superseded
                    ? "Dr. {$doctor->name} submitted updated order {$dietRequest->request_no} ({$dietRequest->diet_type}) superseding {$superseded->request_no}."
                    : ($isNpo
                        ? "Dr. {$doctor->name} submitted an NPO (Nothing by Mouth) order ({$dietRequest->request_no}). Do not prepare oral meals."
                        : "Dr. {$doctor->name} submitted a {$dietRequest->diet_type} diet order ({$dietRequest->request_no}) for nutrition review."),
                'module'     => 'Diet & Nutrition',
                'target_url' => route('diet.requests.show', $dietRequest),
                'priority'   => ($isNpo || $superseded) ? 'urgent' : 'normal',
                'is_read'    => false,
            ]);
        }
    }

    private function notifyDietitiansOfCancellation(DietRequest $dietRequest, User $doctor, string $reason, bool $reviewRequired): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $dietitianIds = User::where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('slug', 'dietitian'))
            ->pluck('id');

        foreach ($dietitianIds as $uid) {
            Notification::create([
                'user_id'    => $uid,
                'type'       => $reviewRequired ? 'dnms_cancellation_review' : 'dnms_request_cancelled',
                'title'      => $reviewRequired
                    ? "Cancellation Review Required — {$dietRequest->request_no}"
                    : "Diet Order Cancelled — {$dietRequest->request_no}",
                'message'    => $reviewRequired
                    ? "Dr. {$doctor->name} requested cancellation of {$dietRequest->request_no} while a diet plan or meal task is active. Reason: {$reason}"
                    : "Dr. {$doctor->name} cancelled diet order {$dietRequest->request_no}. Reason: {$reason}",
                'module'     => 'Diet & Nutrition',
                'target_url' => route('diet.requests.show', $dietRequest),
                'priority'   => 'urgent',
                'is_read'    => false,
            ]);
        }
    }

    /**
     * Automatically flag existing non-served scheduled meals for a patient as Held (NPO)
     * whenever an NPO clinical order is submitted or acknowledged.
     * Previously served/delivered meals are strictly preserved untouched.
     */
    private function holdExistingScheduledMealsForNpo(DietRequest $npoOrder, User $actor): int
    {
        if (! Schema::hasColumn('meal_schedules', 'delivery_status')) {
            return 0;
        }

        $meals = MealSchedule::where('is_served', false)
            ->where(function ($q) {
                $q->whereNull('delivery_status')
                    ->orWhereNotIn('delivery_status', ['Delivered', 'Refused', 'Delivery Failed', 'Held (NPO)']);
            })
            ->whereHas('dietPlan.dietRequest', fn ($q) => $q->where('patient_id', $npoOrder->patient_id))
            ->get();

        if ($meals->isEmpty()) {
            return 0;
        }

        $holdNote = "Held due to active NPO order [{$npoOrder->request_no}]";

        foreach ($meals as $meal) {
            $existingNotes = trim((string) ($meal->delivery_notes ?? ''));
            $updatedNotes  = $existingNotes !== '' ? "{$existingNotes} | {$holdNote}" : $holdNote;

            $meal->update([
                'delivery_status' => 'Held (NPO)',
                'delivery_notes'  => $updatedNotes,
            ]);
        }

        $this->log(
            'Existing Meals Held for NPO',
            sprintf(
                'Automatically flagged %d non-served scheduled meal(s) as Held (NPO) for patient #%d due to NPO order [%s] (actor: %s).',
                $meals->count(),
                $npoOrder->patient_id,
                $npoOrder->request_no,
                $actor->name
            ),
            $npoOrder,
            ActivityLog::SEVERITY_WARNING
        );

        return $meals->count();
    }

    private function notifyDoctorOfReview(DietRequest $dietRequest, User $dietitian, string $decision): void
    {
        if (! Schema::hasTable('notifications') || ! $dietRequest->doctor_id) {
            return;
        }

        Notification::create([
            'user_id'    => $dietRequest->doctor_id,
            'type'       => 'dnms_request_' . strtolower(str_replace(' ', '_', $decision)),
            'title'      => "Diet Order {$decision} — {$dietRequest->request_no}",
            'message'    => "Dietitian {$dietitian->name} marked diet order {$dietRequest->request_no} as {$decision}.",
            'module'     => 'Diet & Nutrition',
            'target_url' => route('diet.requests.show', $dietRequest),
            'priority'   => $decision === 'Accepted' ? 'normal' : 'urgent',
            'is_read'    => false,
        ]);
    }

    private function notifyDietitiansOfDiscontinuation(DietRequest $dietRequest, User $doctor, bool $wasNpo): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $dietitianIds = User::where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('slug', 'dietitian'))
            ->pluck('id');

        foreach ($dietitianIds as $uid) {
            Notification::create([
                'user_id'    => $uid,
                'type'       => $wasNpo ? 'dnms_npo_discontinued' : 'dnms_order_discontinued',
                'title'      => ($wasNpo ? 'NPO Order Discontinued' : 'Diet Order Discontinued') . " — {$dietRequest->request_no}",
                'message'    => "Dr. {$doctor->name} discontinued {$dietRequest->request_no}. Review updated clinical instructions.",
                'module'     => 'Diet & Nutrition',
                'target_url' => route('diet.requests.show', $dietRequest),
                'priority'   => 'urgent',
                'is_read'    => false,
            ]);
        }
    }
}
