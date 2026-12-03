<?php

namespace App\Http\Controllers\Diet;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDietPlanRequest;
use App\Models\ActivityLog;
use App\Models\DietPlan;
use App\Models\DietRequest;
use App\Models\MealSchedule;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * DietPlanController — Dietitian (`dietitian`) authors Draft/Active therapeutic diet plans,
 * activates accepted clinical orders, revises/supersedes, completes, discontinues plans,
 * defines meal schedules, and manages integrated dietary coordination.
 *
 * Authorization: every action is gated by DietPlanPolicy.
 * - Doctors (`doctor`): read-only view/print of plans linked to their own patients.
 * - Admin / Super Admin: strictly read-only monitoring.
 */
class DietPlanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', DietPlan::class);

        /** @var User $user */
        $user = Auth::user();

        $search = $request->input('search');
        $status = $request->input('status');

        $hasNpoCol = Schema::hasColumn('diet_requests', 'is_npo');

        $pendingRequestsQuery = DietRequest::visibleTo($user)
            ->whereIn('status', ['Pending', 'Accepted'])
            ->when($hasNpoCol, fn ($q) => $q->where(fn ($nq) => $nq->where('is_npo', false)->orWhereNull('is_npo')))
            ->whereDoesntHave('dietPlan')
            ->with('patient', 'doctor');

        if ($search) {
            $pendingRequestsQuery->where(function ($q) use ($search) {
                $q->where('request_no', 'like', "%{$search}%")
                  ->orWhere('diet_type', 'like', "%{$search}%")
                  ->orWhereHas('patient', fn ($p) => $p->where('last_name', 'like', "%{$search}%")
                      ->orWhere('first_name', 'like', "%{$search}%")
                      ->orWhere('patient_no', 'like', "%{$search}%"));
            });
        }

        $pendingRequests = $pendingRequestsQuery->latest('requested_at')->get();
        $pendingCount = DietRequest::visibleTo($user)
            ->whereIn('status', ['Pending', 'Accepted'])
            ->when($hasNpoCol, fn ($q) => $q->where(fn ($nq) => $nq->where('is_npo', false)->orWhereNull('is_npo')))
            ->whereDoesntHave('dietPlan')
            ->count();

        $basePlansQuery = DietPlan::visibleTo($user);
        $totalPlansCount = (clone $basePlansQuery)->count();

        $tabCounts = [
            'all'          => $pendingCount + $totalPlansCount,
            'pending'      => $pendingCount,
            'Draft'        => (clone $basePlansQuery)->where('status', 'Draft')->count(),
            'Active'       => (clone $basePlansQuery)->where('status', 'Active')->count(),
            'Revised'      => (clone $basePlansQuery)->where('status', 'Revised')->count(),
            'Completed'    => (clone $basePlansQuery)->where('status', 'Completed')->count(),
            'Discontinued' => (clone $basePlansQuery)->whereIn('status', ['Discontinued', 'Superseded'])->count(),
        ];

        $hasDeliveryStatusCol = Schema::hasColumn('meal_schedules', 'delivery_status');
        $today = now()->toDateString();

        $query = DietPlan::visibleTo($user)
            ->with('dietRequest.patient', 'dietRequest.doctor', 'dietitian', 'createdBy', 'activatedBy', 'lastCoordinatedBy')
            ->withCount([
                'mealSchedules as total_meals_count',
                'mealSchedules as held_npo_meals_count' => function ($mq) use ($hasDeliveryStatusCol) {
                    if ($hasDeliveryStatusCol) {
                        $mq->where('delivery_status', 'Held (NPO)');
                    } else {
                        $mq->whereRaw('1 = 0');
                    }
                },
                'mealSchedules as historical_served_meals_count' => function ($mq) use ($hasDeliveryStatusCol) {
                    if ($hasDeliveryStatusCol) {
                        $mq->where(fn ($q) => $q->where('delivery_status', 'Delivered')->orWhere('is_served', true));
                    } else {
                        $mq->where('is_served', true);
                    }
                },
            ]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('plan_details', 'like', "%{$search}%")
                  ->orWhereHas('dietRequest', fn ($r) => $r->where('request_no', 'like', "%{$search}%")
                        ->orWhere('diet_type', 'like', "%{$search}%")
                        ->orWhereHas('patient', fn ($p) => $p->where('last_name', 'like', "%{$search}%")
                            ->orWhere('first_name', 'like', "%{$search}%")
                            ->orWhere('patient_no', 'like', "%{$search}%")));
            });
        }

        if ($status && in_array($status, DietPlan::STATUSES, true)) {
            $query->where('status', $status);
        }

        $plans = $query->latest()->paginate(15)->withQueryString();

        // Integrated Current Patient Diet List & Dietary Coordination summary (active plans + active NPO orders)
        $activeDietListPlans = DietPlan::visibleTo($user)
            ->whereIn('status', ['Active', 'Revised'])
            ->with([
                'dietRequest.patient',
                'dietRequest.doctor',
                'lastCoordinatedBy',
                'mealSchedules' => fn ($q) => $q->orderBy('meal_date')->orderBy('id'),
            ])
            ->latest('updated_at')
            ->get();

        $activeNpoOrders = DietRequest::visibleTo($user)
            ->whereIn('status', ['Pending', 'Accepted', 'Active'])
            ->where(function ($q) use ($hasNpoCol) {
                if ($hasNpoCol) {
                    $q->where('is_npo', true)->orWhere('diet_type', DietRequest::NPO_DIET_TYPE)->orWhere('diet_type', 'NPO');
                } else {
                    $q->where('diet_type', DietRequest::NPO_DIET_TYPE)->orWhere('diet_type', 'NPO');
                }
            })
            ->with(['patient', 'doctor', 'npoAcknowledgedBy'])
            ->latest('effective_at')
            ->get();

        return view('diet.plans.index', compact('plans', 'pendingRequests', 'tabCounts', 'activeDietListPlans', 'activeNpoOrders'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $this->authorize('create', DietPlan::class);

        /** @var User $user */
        $user = Auth::user();

        $selectedRequest = null;
        $isRequestLocked = false;

        if ($request->filled('diet_request_id')) {
            $preselectedId = $request->input('diet_request_id');
            if (! is_numeric($preselectedId)) {
                abort(404);
            }

            $selectedRequest = DietRequest::with(['patient', 'doctor'])->findOrFail((int) $preselectedId);
            $this->authorize('create', [DietPlan::class, $selectedRequest]);

            if ($selectedRequest->dietPlan()->exists()) {
                return redirect()->route('diet.plans.index')
                    ->with('error', 'A diet plan already exists for this request.')
                    ->withErrors(['diet_request_id' => 'A diet plan already exists for this request.']);
            }

            if ($selectedRequest->isNpoOrder() || $this->patientHasActiveNpoOrder($selectedRequest->patient_id)) {
                return redirect()->route('diet.requests.show', $selectedRequest)
                    ->with('error', 'Cannot create an ordinary meal plan while an active NPO (Nothing by Mouth) order exists for this patient.')
                    ->withErrors(['diet_request_id' => 'Cannot create an ordinary meal plan while an active NPO (Nothing by Mouth) order exists for this patient.']);
            }

            if (! in_array($selectedRequest->status, ['Pending', 'Accepted'], true)) {
                return redirect()->route('diet.plans.index')
                    ->with('error', 'Only Pending or Accepted diet requests can receive a diet plan.')
                    ->withErrors(['diet_request_id' => 'Only Pending or Accepted diet requests can receive a diet plan.']);
            }

            $isRequestLocked = true;
        }

        $hasNpoCol = Schema::hasColumn('diet_requests', 'is_npo');
        $pendingRequests = DietRequest::visibleTo($user)
            ->whereIn('status', ['Pending', 'Accepted'])
            ->when($hasNpoCol, fn ($q) => $q->where(fn ($nq) => $nq->where('is_npo', false)->orWhereNull('is_npo')))
            ->whereDoesntHave('dietPlan')
            ->with(['patient', 'doctor'])
            ->latest('requested_at')
            ->get()
            ->values();

        if (! $isRequestLocked && old('diet_request_id')) {
            $selectedRequest = $pendingRequests->firstWhere('id', (int) old('diet_request_id'));
        }

        return view('diet.plans.create', compact('pendingRequests', 'selectedRequest', 'isRequestLocked'));
    }

    public function store(StoreDietPlanRequest $request): RedirectResponse
    {
        $this->authorize('create', DietPlan::class);

        $validated = $request->validated();
        $saveMode = (string) ($validated['save_mode'] ?? 'Active');
        $isDraft  = $saveMode === 'Draft';

        $targetRequest = DietRequest::with('patient')->findOrFail($validated['diet_request_id']);
        $this->authorize('create', [DietPlan::class, $targetRequest]);

        // Allergy conflict check when activating immediately
        if (! $isDraft) {
            $conflicts = $this->detectAllergyConflicts($targetRequest, (string) ($validated['plan_details'] ?? '') . ' ' . (string) ($validated['preparation_instructions'] ?? ''));
            if (! empty($conflicts)) {
                throw ValidationException::withMessages([
                    'plan_details' => 'Allergy safety conflict detected: the diet plan mentions documented patient allergen(s) [' . implode(', ', $conflicts) . ']. Remove allergen or explicitly document avoidance.',
                ]);
            }
        }

        try {
            $plan = DB::transaction(function () use ($validated, $isDraft) {
                $dietRequest = DietRequest::with('patient', 'supersedesRequest.dietPlan')
                    ->whereKey($validated['diet_request_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->authorize('create', [DietPlan::class, $dietRequest]);

                if ($dietRequest->isNpoOrder() || $this->patientHasActiveNpoOrder($dietRequest->patient_id)) {
                    throw ValidationException::withMessages([
                        'diet_request_id' => 'Cannot create or activate an ordinary meal plan while an active NPO (Nothing by Mouth) order exists for this patient.',
                    ]);
                }
                if (! in_array($dietRequest->status, ['Pending', 'Accepted'], true)) {
                    throw ValidationException::withMessages([
                        'diet_request_id' => 'Only Pending or Accepted diet requests can receive a diet plan.',
                    ]);
                }
                if ($dietRequest->dietPlan()->lockForUpdate()->exists()) {
                    throw ValidationException::withMessages([
                        'diet_request_id' => 'A diet plan already exists for this request.',
                    ]);
                }

                $planData = collect($validated)->except(['diet_request_id', 'preselected_request_id', 'save_mode'])->all();
                $extra = [
                    'diet_request_id' => $dietRequest->id,
                    'dietitian_id'    => Auth::id(),
                    'updated_by'      => Auth::id(),
                    'status'          => $isDraft ? 'Draft' : 'Active',
                ];

                if (! $isDraft && Schema::hasColumn('diet_plans', 'activated_by')) {
                    $extra['activated_by'] = Auth::id();
                    $extra['activated_at'] = now();
                }

                $priorPlan = $dietRequest->supersedesRequest?->dietPlan;
                if ($priorPlan && in_array($priorPlan->status, ['Active', 'Revised'], true) && Schema::hasColumn('diet_plans', 'supersedes_plan_id')) {
                    $extra['supersedes_plan_id'] = $priorPlan->id;
                }

                $plan = DietPlan::create(array_merge($planData, $extra));

                if (! $isDraft) {
                    $dietRequest->update(['status' => 'Active']);

                    if ($priorPlan && in_array($priorPlan->status, ['Active', 'Revised'], true)) {
                        $priorPlan->update([
                            'status'              => 'Superseded',
                            'discontinued_reason' => "Superseded by updated diet plan [{$plan->plan_no}] from clinical order [{$dietRequest->request_no}].",
                            'discontinued_by'     => Auth::id(),
                            'discontinued_at'     => now(),
                            'updated_by'          => Auth::id(),
                        ]);
                        $this->log('Diet Plan Superseded', "Diet plan [{$priorPlan->plan_no}] was superseded by [{$plan->plan_no}].", $priorPlan);
                    }
                }

                return $plan;
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'diet_request_id' => 'A diet plan already exists for this request.',
            ]);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000' || str_contains($e->getMessage(), 'diet_plans_diet_request_id_unique')) {
                throw ValidationException::withMessages([
                    'diet_request_id' => 'A diet plan already exists for this request.',
                ]);
            }
            throw $e;
        }

        $plan->load('dietRequest.patient');
        $action = $isDraft ? 'Diet Plan Draft Created' : 'Diet Plan Created';
        $this->log($action, "Diet plan [{$plan->plan_no}] ({$plan->status}) was created for request [{$plan->dietRequest->request_no}].", $plan);

        if (filled($plan->assessment_notes)) {
            $this->log('Nutrition Assessment Recorded', "Nutrition assessment recorded on diet plan [{$plan->plan_no}].", $plan);
        }

        if (! $isDraft) {
            $this->notifyPlanActivated($plan);
        }

        return redirect()->route('diet.plans.show', $plan)
            ->with('success', $isDraft
                ? 'Diet plan saved as Draft. Activate it after clinical review.'
                : 'Diet plan created and activated successfully.');
    }

    /**
     * Activate a Draft diet plan (Dietitian only) after verifying clinical acceptance, NPO safety, and allergy safety.
     */
    public function activate(DietPlan $dietPlan): RedirectResponse
    {
        $this->authorize('activate', $dietPlan);

        $dietPlan->load(['dietRequest.patient', 'dietRequest.supersedesRequest.dietPlan', 'mealSchedules']);
        $dietRequest = $dietPlan->dietRequest;

        if (! $dietRequest) {
            abort(422, 'Linked clinical diet request is missing.');
        }

        if ($dietRequest->isNpoOrder() || $this->patientHasActiveNpoOrder($dietRequest->patient_id)) {
            throw ValidationException::withMessages([
                'activation' => 'Cannot activate an ordinary meal plan while an active NPO (Nothing by Mouth) clinical order exists for this patient.',
            ]);
        }

        if ($dietRequest->status !== 'Accepted') {
            throw ValidationException::withMessages([
                'activation' => "The linked clinical diet request [{$dietRequest->request_no}] must be Accepted before activating this draft diet plan (current status: {$dietRequest->status}).",
            ]);
        }

        $combinedText = trim(
            (string) $dietPlan->plan_details . ' '
            . (string) $dietPlan->preparation_instructions . ' '
            . $dietPlan->mealSchedules->pluck('menu')->implode(' ')
        );
        $conflicts = $this->detectAllergyConflicts($dietRequest, $combinedText);
        if (! empty($conflicts)) {
            throw ValidationException::withMessages([
                'activation' => 'Allergy safety conflict detected: plan or menu contains documented patient allergen(s) [' . implode(', ', $conflicts) . '].',
            ]);
        }

        DB::transaction(function () use ($dietPlan, $dietRequest) {
            $lockedPlan = DietPlan::whereKey($dietPlan->id)->lockForUpdate()->firstOrFail();
            if ($lockedPlan->status !== 'Draft') {
                abort(422, 'Only Draft diet plans can be activated.');
            }

            $priorPlan = $dietRequest->supersedesRequest?->dietPlan;
            $update = [
                'status'     => 'Active',
                'updated_by' => Auth::id(),
            ];
            if (Schema::hasColumn('diet_plans', 'activated_by')) {
                $update['activated_by'] = Auth::id();
                $update['activated_at'] = now();
            }
            if ($priorPlan && in_array($priorPlan->status, ['Active', 'Revised'], true) && Schema::hasColumn('diet_plans', 'supersedes_plan_id')) {
                $update['supersedes_plan_id'] = $priorPlan->id;
            }

            $lockedPlan->update($update);
            $dietRequest->update(['status' => 'Active']);

            if ($priorPlan && in_array($priorPlan->status, ['Active', 'Revised'], true)) {
                $priorPlan->update([
                    'status'              => 'Superseded',
                    'discontinued_reason' => "Superseded by activated diet plan [{$lockedPlan->plan_no}] from updated clinical order [{$dietRequest->request_no}].",
                    'discontinued_by'     => Auth::id(),
                    'discontinued_at'     => now(),
                    'updated_by'          => Auth::id(),
                ]);
                $this->log('Diet Plan Superseded', "Diet plan [{$priorPlan->plan_no}] (Active -> Superseded) replaced by [{$lockedPlan->plan_no}].", $priorPlan);
            }
        });

        $dietPlan->refresh();
        $this->log('Diet Plan Activated', "Diet plan [{$dietPlan->plan_no}] activated (Draft -> Active) for request [{$dietRequest->request_no}]. Ready for dietary coordination.", $dietPlan);
        $this->notifyPlanActivated($dietPlan);

        return redirect()->route('diet.plans.show', $dietPlan)
            ->with('success', "Diet plan [{$dietPlan->plan_no}] is now Active and ready for dietary coordination.");
    }

    /**
     * Discontinue a diet plan (Dietitian only, supported by authorized clinical workflow).
     * Never independently discontinues an active NPO clinical order.
     */
    public function discontinue(Request $request, DietPlan $dietPlan): RedirectResponse
    {
        $this->authorize('discontinue', $dietPlan);

        $validated = $request->validate([
            'discontinued_reason' => ['required', 'string', 'min:5', 'max:2000'],
            'clinical_authorization_reference' => ['nullable', 'string', 'max:255'],
        ], [
            'discontinued_reason.required' => 'A documented reason is required to discontinue this diet plan.',
            'discontinued_reason.min'      => 'Please provide a discontinuation reason of at least 5 characters.',
        ]);

        $dietPlan->load('dietRequest.amendments');
        $dietRequest = $dietPlan->dietRequest;

        if ($dietRequest && $dietRequest->isNpoOrder()) {
            abort(403, 'Dietitians cannot independently discontinue an NPO clinical order.');
        }

        $hasClinicalTrigger = $dietRequest && (
            in_array($dietRequest->status, ['Cancelled', 'Discontinued', 'Rejected'], true)
            || $dietRequest->cancellation_review_required
            || $dietRequest->amendments->isNotEmpty()
            || filled($validated['clinical_authorization_reference'] ?? null)
        );

        if (! $hasClinicalTrigger) {
            throw ValidationException::withMessages([
                'clinical_authorization_reference' => 'Discontinuing an active diet plan requires an authorized clinical order change, cancellation review, or documented physician instruction reference.',
            ]);
        }

        $prevStatus = $dietPlan->status;
        $reason = trim((string) $validated['discontinued_reason']);
        $ref = trim((string) ($validated['clinical_authorization_reference'] ?? ''));
        $fullReason = $ref !== '' ? "{$reason} (Clinical Ref: {$ref})" : $reason;

        $update = [
            'status'     => 'Discontinued',
            'updated_by' => Auth::id(),
        ];
        if (Schema::hasColumn('diet_plans', 'discontinued_reason')) {
            $update['discontinued_reason'] = $fullReason;
            $update['discontinued_by']     = Auth::id();
            $update['discontinued_at']     = now();
        }
        $dietPlan->update($update);

        $this->log(
            'Diet Plan Discontinued',
            sprintf('Diet plan [%s] discontinued (%s -> Discontinued). Reason: %s', $dietPlan->plan_no, $prevStatus, $fullReason),
            $dietPlan,
            ActivityLog::SEVERITY_WARNING
        );

        $this->notifyPlanDiscontinued($dietPlan, $fullReason);

        return redirect()->route('diet.plans.show', $dietPlan)
            ->with('success', "Diet plan [{$dietPlan->plan_no}] has been discontinued. Ordering Doctor has been notified.");
    }

    public function show(DietPlan $dietPlan): View
    {
        $this->authorize('view', $dietPlan);

        // Ensure an Active/Revised plan whose end_date has passed is accurately marked Expired
        $dietPlan->syncExpiredStatusIfPastDue();

        $relations = [
            'dietRequest.patient',
            'dietRequest.doctor',
            'dietRequest.supersedesRequest',
            'dietRequest.amendments',
            'dietitian',
            'createdBy',
            'updatedBy',
            'activatedBy',
            'extendedBy',
            'completedBy',
            'discontinuedBy',
            'lastCoordinatedBy',
            'supersedesPlan',
            'supersededBy',
            'mealSchedules' => fn ($q) => $q->with(['preparedBy', 'dispatchedBy', 'deliveredBy', 'delays.reportedBy'])->orderBy('meal_date')->orderBy('id'),
        ];

        if (Schema::hasTable('nutrition_assessments')) {
            $relations[] = 'nutritionAssessments.dietitian';
            $relations[] = 'dietRequest.nutritionAssessments.dietitian';
        }
        if (Schema::hasTable('dietary_coordination_logs')) {
            $relations[] = 'coordinationLogs.dietitian';
            $relations[] = 'dietRequest.coordinationLogs.dietitian';
        }

        $dietPlan->load($relations);

        $patientHasActiveNpo = $dietPlan->dietRequest
            ? $this->patientHasActiveNpoOrder($dietPlan->dietRequest->patient_id)
            : false;

        $nutritionalAnalysis = $dietPlan->nutritional_analysis;
        $mealFrequencyCheck  = $dietPlan->analyzeMealFrequencyConsistency();

        $auditHistory = ActivityLog::with('user')
            ->where('module', 'Diet & Nutrition')
            ->where('loggable_type', DietPlan::class)
            ->where('loggable_id', $dietPlan->id)
            ->orderBy('logged_at')
            ->orderBy('id')
            ->get();

        return view('diet.plans.show', compact(
            'dietPlan',
            'auditHistory',
            'patientHasActiveNpo',
            'nutritionalAnalysis',
            'mealFrequencyCheck'
        ));
    }

    public function edit(DietPlan $dietPlan): View
    {
        $this->authorize('update', $dietPlan);

        return view('diet.plans.edit', compact('dietPlan'));
    }

    public function update(StoreDietPlanRequest $request, DietPlan $dietPlan): RedirectResponse
    {
        $this->authorize('update', $dietPlan);

        $data = collect($request->validated())->except(['diet_request_id', 'preselected_request_id', 'save_mode'])->all();
        $assessmentChanged = ($data['assessment_notes'] ?? null) !== $dietPlan->assessment_notes;

        $oldStart = $dietPlan->start_date?->format('Y-m-d');
        $oldEnd   = $dietPlan->end_date?->format('Y-m-d');
        $newStart = isset($data['start_date']) ? Carbon::parse($data['start_date'])->format('Y-m-d') : $oldStart;
        $newEnd   = ! empty($data['end_date']) ? Carbon::parse($data['end_date'])->format('Y-m-d') : null;
        $datesChanged = ($oldStart !== $newStart) || ($oldEnd !== $newEnd);

        // Determine post-update status without leaving a past-due plan misleadingly Active
        $isStillPastDue = $newEnd !== null && Carbon::parse($newEnd)->endOfDay()->lt(now()->startOfDay());
        $newStatus = $dietPlan->status === 'Draft'
            ? 'Draft'
            : ($isStillPastDue ? 'Expired' : 'Revised');

        $extra = [
            'updated_by' => Auth::id(),
            'status'     => $newStatus,
        ];

        // Preserve original effective dates when a plan's effective period is revised
        if ($datesChanged && Schema::hasColumn('diet_plans', 'original_start_date')) {
            if ($dietPlan->original_start_date === null && $dietPlan->start_date !== null) {
                $extra['original_start_date'] = $dietPlan->start_date;
            }
            if ($dietPlan->original_end_date === null && $dietPlan->end_date !== null) {
                $extra['original_end_date'] = $dietPlan->end_date;
            }
        }

        $dietPlan->update(array_merge($data, $extra));

        $desc = "Diet plan [{$dietPlan->plan_no}] was revised (status: {$newStatus}).";
        if ($datesChanged) {
            $desc .= sprintf(' Effective dates updated: %s to %s (was %s to %s).', $newStart ?? '—', $newEnd ?? 'Ongoing', $oldStart ?? '—', $oldEnd ?? 'Ongoing');
        }
        $this->log('Diet Plan Updated', $desc, $dietPlan);

        if ($assessmentChanged) {
            $this->log('Nutrition Assessment Updated', "Nutrition assessment updated on diet plan [{$dietPlan->plan_no}].", $dietPlan);
        }

        return redirect()->route('diet.plans.show', $dietPlan)
            ->with('success', 'Diet plan updated.');
    }

    /**
     * Authorize Dietitian to extend an Active, Revised, On Hold, or Expired diet plan's effective end date
     * while preserving the original effective dates and logging a full audit trail.
     */
    public function extend(Request $request, DietPlan $dietPlan): RedirectResponse
    {
        $this->authorize('extend', $dietPlan);

        $validated = $request->validate([
            'new_end_date'     => ['required', 'date', 'after_or_equal:today'],
            'extension_reason' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'new_end_date.after_or_equal' => 'The extended end date must be today or a future date.',
            'extension_reason.required'   => 'A clinical/nutritional reason is required to extend a diet plan.',
            'extension_reason.min'        => 'Please provide an extension reason of at least 5 characters.',
        ]);

        $newEnd = Carbon::parse($validated['new_end_date']);
        if ($dietPlan->start_date && $newEnd->lt($dietPlan->start_date)) {
            throw ValidationException::withMessages([
                'new_end_date' => 'Extended end date cannot be earlier than the plan start date (' . $dietPlan->start_date->format('M d, Y') . ').',
            ]);
        }

        if ($dietPlan->end_date && $newEnd->lte($dietPlan->end_date)) {
            throw ValidationException::withMessages([
                'new_end_date' => 'Extended end date must be later than the current end date (' . $dietPlan->end_date->format('M d, Y') . ').',
            ]);
        }

        $prevEnd    = $dietPlan->end_date?->format('M d, Y') ?? 'Ongoing';
        $prevStatus = $dietPlan->status;
        $reason     = trim((string) $validated['extension_reason']);

        $update = [
            'end_date'   => $newEnd->toDateString(),
            'status'     => 'Revised',
            'updated_by' => Auth::id(),
        ];

        if (Schema::hasColumn('diet_plans', 'original_end_date')) {
            if ($dietPlan->original_start_date === null && $dietPlan->start_date !== null) {
                $update['original_start_date'] = $dietPlan->start_date;
            }
            if ($dietPlan->original_end_date === null && $dietPlan->end_date !== null) {
                $update['original_end_date'] = $dietPlan->end_date;
            }
            $update['extension_reason'] = $reason;
            $update['extended_by']      = Auth::id();
            $update['extended_at']      = now();
        }

        $dietPlan->update($update);

        $this->log(
            'Diet Plan Extended',
            sprintf(
                'Diet plan [%s] effective end date extended (%s -> %s; status %s -> Revised). Reason: %s',
                $dietPlan->plan_no,
                $prevEnd,
                $newEnd->format('M d, Y'),
                $prevStatus,
                $reason
            ),
            $dietPlan
        );

        return redirect()->route('diet.plans.show', $dietPlan)
            ->with('success', "Diet plan [{$dietPlan->plan_no}] extended through {$newEnd->format('M d, Y')} with original dates preserved.");
    }

    public function destroy(DietPlan $dietPlan): RedirectResponse
    {
        $this->authorize('delete', $dietPlan);

        $planNo = $dietPlan->plan_no;
        $reqNo  = $dietPlan->dietRequest?->request_no ?? 'N/A';

        $this->log('Diet Plan Removed', "Diet plan [{$planNo}] for request [{$reqNo}] was removed and request returned to Pending.", $dietPlan);

        DB::transaction(function () use ($dietPlan) {
            $dietRequest = $dietPlan->dietRequest;
            $dietPlan->delete();
            if ($dietRequest && $dietRequest->status === 'Active') {
                $dietRequest->update(['status' => 'Pending']);
            }
        });

        return redirect()->route('diet.plans.index')
            ->with('success', 'Diet plan removed and request returned to Pending.');
    }

    public function complete(DietPlan $dietPlan): RedirectResponse
    {
        $this->authorize('complete', $dietPlan);

        DB::transaction(function () use ($dietPlan) {
            $dietPlan->update([
                'status'       => 'Completed',
                'completed_by' => Auth::id(),
                'completed_at' => now(),
                'updated_by'   => Auth::id(),
            ]);
            $dietPlan->dietRequest->update(['status' => 'Completed']);
        });

        $this->log('Diet Plan Completed', "Diet plan [{$dietPlan->plan_no}] was marked as completed.", $dietPlan);

        return back()->with('success', 'Diet plan marked as completed.');
    }

    /**
     * Define / schedule a meal under a diet plan (Dietitian only).
     */
    public function storeMeal(Request $request, DietPlan $dietPlan): RedirectResponse
    {
        $dietPlan->syncExpiredStatusIfPastDue();

        if ($dietPlan->isExpired()) {
            throw ValidationException::withMessages([
                'meal_date' => 'Cannot add scheduled meals to an expired diet plan. Please extend the plan effective dates first.',
            ]);
        }

        $this->authorize('scheduleMeals', $dietPlan);

        $dietPlan->loadMissing('dietRequest');

        if ($dietPlan->dietRequest && ($dietPlan->dietRequest->isNpoOrder() || $this->patientHasActiveNpoOrder($dietPlan->dietRequest->patient_id))) {
            abort(422, 'Cannot schedule ordinary oral meals while an active NPO (Nothing by Mouth) order exists for this patient.');
        }

        if ($dietPlan->dietRequest && in_array($dietPlan->dietRequest->status, ['Cancelled', 'Discontinued', 'Rejected'], true)) {
            abort(422, 'Cannot schedule new ordinary meals for a cancelled or discontinued clinical diet order.');
        }

        $validated = $request->validate([
            'meal_type'                => 'required|in:' . implode(',', MealSchedule::MEAL_TYPES),
            'meal_date'                => 'required|date',
            'scheduled_time'           => 'nullable|string|max:16',
            'menu'                     => 'required|string|max:500',
            'portion_size'             => 'nullable|string|max:150',
            'preparation_instructions' => 'nullable|string|max:1000',
            'calories'                 => 'nullable|integer|min:0|max:5000',
            'notes'                    => 'nullable|string|max:500',
        ]);

        // Enforce meal date within the diet plan's effective period [start_date, end_date]
        $mealDate = Carbon::parse($validated['meal_date']);
        if (! $dietPlan->isDateWithinEffectivePeriod($mealDate)) {
            $range = ($dietPlan->start_date?->format('M d, Y') ?? 'Start')
                . ' to '
                . ($dietPlan->end_date ? $dietPlan->end_date->format('M d, Y') : 'Ongoing');

            throw ValidationException::withMessages([
                'meal_date' => "Meal date ({$mealDate->format('M d, Y')}) is outside this diet plan's effective period ({$range}). Extend or revise the diet plan effective dates first.",
            ]);
        }

        // Check documented allergies against meal menu
        if ($dietPlan->dietRequest) {
            $conflicts = $this->detectAllergyConflicts($dietPlan->dietRequest, (string) $validated['menu']);
            if (! empty($conflicts)) {
                throw ValidationException::withMessages([
                    'menu' => 'Allergy conflict: menu contains documented patient allergen(s) [' . implode(', ', $conflicts) . '].',
                ]);
            }
        }

        $payload = [
            'diet_plan_id' => $dietPlan->id,
            'meal_type'    => $validated['meal_type'],
            'meal_date'    => $validated['meal_date'],
            'menu'         => $validated['menu'],
            'calories'     => $validated['calories'] ?? null,
            'is_served'    => false,
            'notes'        => $validated['notes'] ?? null,
        ];

        if (Schema::hasColumn('meal_schedules', 'scheduled_time')) {
            $payload['scheduled_time']           = $validated['scheduled_time'] ?? null;
            $payload['portion_size']             = $validated['portion_size'] ?? null;
            $payload['preparation_instructions'] = $validated['preparation_instructions'] ?? null;
            $payload['preparation_status']       = 'Not Started';
        }

        if (Schema::hasColumn('meal_schedules', 'delivery_status')) {
            $payload['delivery_status'] = 'Not Dispatched';
        }

        $meal = MealSchedule::create($payload);

        $this->log(
            'Meal Schedule Added',
            "Scheduled {$meal->meal_type} ({$meal->menu}) on {$meal->meal_date?->format('Y-m-d')} for diet plan [{$dietPlan->plan_no}].",
            $dietPlan
        );

        return back()->with('success', 'Meal added to diet plan schedule.');
    }

    /**
     * Legacy meal delivery status update endpoint (preserved for backward compatibility).
     * Enforces NPO safety and prevents tampering with already-completed delivery outcomes.
     */
    public function updateMealDelivery(Request $request, DietPlan $dietPlan, MealSchedule $mealSchedule): RedirectResponse
    {
        if ((int) $mealSchedule->diet_plan_id !== (int) $dietPlan->id) {
            abort(404);
        }

        $this->authorize('manageMeals', $dietPlan);

        if (! $dietPlan->isApprovedForPreparation() || $mealSchedule->hasActiveNpoConflict()) {
            abort(422, 'Cannot prepare or dispatch meals for an unapproved, discontinued, or NPO-restricted diet plan.');
        }

        $validated = $request->validate([
            'delivery_status' => 'required|in:' . implode(',', MealSchedule::LEGACY_DELIVERY_STATUSES),
            'delivery_notes'  => 'nullable|string|max:500',
        ]);

        $status = $validated['delivery_status'];
        $payload = [
            'is_served' => $status === 'Delivered',
        ];

        if (Schema::hasColumn('meal_schedules', 'delivery_status')) {
            $payload['delivery_status'] = $status;
        }
        if (Schema::hasColumn('meal_schedules', 'preparation_status')) {
            if ($status === 'Preparing') {
                $payload['preparation_status'] = 'Preparing';
            } elseif (in_array($status, ['Ready for Delivery', 'Dispatched', 'Delivered', 'Refused', 'Delivery Failed'], true)) {
                $payload['preparation_status'] = 'Ready';
            }
        }
        if (Schema::hasColumn('meal_schedules', 'prepared_by') && in_array($status, ['Preparing', 'Ready for Delivery', 'Dispatched', 'Delivered'], true)) {
            $payload['prepared_by'] = $mealSchedule->prepared_by ?? Auth::id();
        }
        if (Schema::hasColumn('meal_schedules', 'delivered_by')) {
            $payload['delivered_by'] = $status === 'Delivered' ? Auth::id() : null;
        }
        if (Schema::hasColumn('meal_schedules', 'delivered_at')) {
            $payload['delivered_at'] = $status === 'Delivered' ? ($mealSchedule->delivered_at ?? now()) : null;
        }
        if (Schema::hasColumn('meal_schedules', 'delivery_notes') && array_key_exists('delivery_notes', $validated)) {
            $payload['delivery_notes'] = $validated['delivery_notes'];
        } elseif (! empty($validated['delivery_notes'])) {
            $payload['notes'] = $validated['delivery_notes'];
        }

        $mealSchedule->update($payload);

        $this->log(
            'Meal Delivery Status Updated',
            "Meal #{$mealSchedule->id} ({$mealSchedule->meal_type}) for diet plan [{$dietPlan->plan_no}] updated to [{$status}].",
            $dietPlan
        );

        return back()->with('success', "Meal status updated to {$status}.");
    }

    public function print(DietPlan $dietPlan): View
    {
        $this->authorize('view', $dietPlan);

        $dietPlan->load('dietRequest.patient', 'dietRequest.doctor', 'dietitian', 'createdBy', 'updatedBy', 'activatedBy', 'completedBy', 'mealSchedules');

        return view('diet.plans.print', compact('dietPlan'));
    }

    /**
     * Check whether proposed diet plan text or menu explicitly includes any documented food allergen
     * without an avoidance qualifier ("no/without/avoid/free").
     *
     * @return array<int, string>
     */
    private function detectAllergyConflicts(DietRequest $dietRequest, string $text): array
    {
        $allergies = $dietRequest->all_allergies;
        if (empty($allergies) || trim($text) === '') {
            return [];
        }

        $lowerText = mb_strtolower($text);
        $conflicts = [];

        foreach ($allergies as $allergen) {
            $needle = mb_strtolower(trim($allergen));
            if ($needle === '' || mb_strlen($needle) < 3) {
                continue;
            }
            $pattern = '/\b' . preg_quote($needle, '/') . '\b/iu';
            if (preg_match($pattern, $lowerText)) {
                $safePattern = '/\b(?:no|without|avoid|free\s+of|allerg(?:y|ic)\s+to|exclude|omit)\s+(?:all\s+)?' . preg_quote($needle, '/') . '\b|\b' . preg_quote($needle, '/') . '[\s\-]+free\b/iu';
                if (! preg_match($safePattern, $lowerText)) {
                    $conflicts[] = $allergen;
                }
            }
        }

        return array_values(array_unique($conflicts));
    }

    private function patientHasActiveNpoOrder(?int $patientId): bool
    {
        if (! $patientId) {
            return false;
        }

        $hasNpoCol = Schema::hasColumn('diet_requests', 'is_npo');

        return DietRequest::where('patient_id', $patientId)
            ->whereIn('status', ['Pending', 'Accepted', 'Active'])
            ->where(function ($q) use ($hasNpoCol) {
                if ($hasNpoCol) {
                    $q->where('is_npo', true)
                        ->orWhere('diet_type', DietRequest::NPO_DIET_TYPE)
                        ->orWhere('diet_type', 'NPO');
                } else {
                    $q->where('diet_type', DietRequest::NPO_DIET_TYPE)
                        ->orWhere('diet_type', 'NPO');
                }
            })
            ->exists();
    }

    private function notifyPlanActivated(DietPlan $plan): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $plan->loadMissing('dietRequest.patient');
        $reqNo = $plan->dietRequest?->request_no ?? 'N/A';

        // Notify ordering Doctor
        if ($plan->dietRequest?->doctor_id) {
            Notification::create([
                'user_id'    => $plan->dietRequest->doctor_id,
                'type'       => 'dnms_plan_activated',
                'title'      => "Diet Plan Activated — {$plan->plan_no}",
                'message'    => "Therapeutic diet plan {$plan->plan_no} is now active for your clinical order {$reqNo}.",
                'module'     => 'Diet & Nutrition',
                'target_url' => route('diet.plans.show', $plan),
                'priority'   => 'normal',
                'is_read'    => false,
            ]);
        }
    }

    private function notifyPlanDiscontinued(DietPlan $plan, string $reason): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        if ($plan->dietRequest?->doctor_id) {
            Notification::create([
                'user_id'    => $plan->dietRequest->doctor_id,
                'type'       => 'dnms_plan_discontinued',
                'title'      => "Diet Plan Discontinued — {$plan->plan_no}",
                'message'    => "Diet plan {$plan->plan_no} was discontinued by Dietitian. Reason: {$reason}",
                'module'     => 'Diet & Nutrition',
                'target_url' => route('diet.plans.show', $plan),
                'priority'   => 'normal',
                'is_read'    => false,
            ]);
        }
    }

    private function log(string $action, string $description, DietPlan $plan, string $severity = ActivityLog::SEVERITY_INFO): void
    {
        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => $action,
            'module'        => 'Diet & Nutrition',
            'severity'      => $severity,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => $description,
            'loggable_type' => DietPlan::class,
            'loggable_id'   => $plan->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);
    }
}
