<?php

namespace App\Http\Controllers\Diet;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DietPlan;
use App\Models\DietRequest;
use App\Models\MealDeliveryDelay;
use App\Models\MealSchedule;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * MealOperationsController — Dedicated operational controller for DNMS Staff (`dnms-staff`)
 * managing kitchen meal preparation, readiness, issue reporting, dispatch, delivery confirmation,
 * patient meal refusal, delivery failure, and multi-event delay reporting.
 *
 * Role enforcement:
 *  - `dnms-staff`: full meal preparation, dispatch, and delivery execution.
 *  - `dietitian`, `admin`, `super_admin`: strictly read-only visibility on `index`.
 *  - `doctor`: blocked from kitchen/delivery operational endpoints (403).
 */
class MealOperationsController extends Controller
{
    public function index(Request $request): View
    {
        return $this->renderOperationsView($request, 'overview');
    }

    /**
     * Dedicated Meal Preparation queue (DNMS Staff executes; Dietitian/Admin/Super Admin monitor read-only).
     */
    public function preparation(Request $request): View
    {
        return $this->renderOperationsView($request, 'preparation');
    }

    /**
     * Dedicated Meal Dispatch & Delivery queue (DNMS Staff executes; Dietitian/Admin/Super Admin monitor read-only).
     */
    public function dispatchQueue(Request $request): View
    {
        return $this->renderOperationsView($request, 'dispatch');
    }

    private function renderOperationsView(Request $request, string $mode): View
    {
        $this->authorize('viewAny', MealSchedule::class);

        /** @var User $user */
        $user = Auth::user();
        $isDnmsStaff = $user->hasRole('dnms-staff');
        $today = now()->toDateString();

        $dateFilter     = $request->input('date');
        $mealType       = $request->input('meal_type');
        $prepStatus     = $request->input('prep_status');
        $deliveryStatus = $request->input('delivery_status');
        $wardFilter     = trim((string) $request->input('ward', ''));
        $search         = trim((string) $request->input('search', ''));

        // Base query: DNMS Staff NEVER sees Draft diet plans
        $baseQuery = MealSchedule::query()
            ->whereHas('dietPlan', function ($pq) use ($isDnmsStaff) {
                if ($isDnmsStaff) {
                    $pq->where('status', '!=', 'Draft');
                }
            });

        $stats = [
            'today_total'     => (clone $baseQuery)->whereDate('meal_date', $today)->count(),
            'not_started'     => (clone $baseQuery)->where('preparation_status', 'Not Started')->where('is_served', false)->count(),
            'preparing'       => (clone $baseQuery)->where('preparation_status', 'Preparing')->where('is_served', false)->count(),
            'ready'           => (clone $baseQuery)->where('preparation_status', 'Ready')
                ->where(fn ($q) => $q->whereNull('delivery_status')->orWhereIn('delivery_status', ['Not Dispatched', 'Pending', 'Ready for Delivery']))
                ->where('is_served', false)
                ->count(),
            'dispatched'      => (clone $baseQuery)->where('delivery_status', 'Dispatched')->count(),
            'delivered'       => (clone $baseQuery)->where(fn ($q) => $q->where('delivery_status', 'Delivered')->orWhere('is_served', true))->count(),
            'refused'         => (clone $baseQuery)->where('delivery_status', 'Refused')->count(),
            'failed'          => (clone $baseQuery)->where('delivery_status', 'Delivery Failed')->count(),
            'delayed'         => Schema::hasTable('meal_delivery_delays')
                ? (clone $baseQuery)->whereHas('delays')->count()
                : 0,
            'prep_issues'     => Schema::hasColumn('meal_schedules', 'preparation_issue')
                ? (clone $baseQuery)->whereNotNull('preparation_issue')->count()
                : 0,
        ];

        $query = (clone $baseQuery)->with([
            'dietPlan.dietRequest.patient',
            'dietPlan.dietRequest.doctor',
            'dietPlan.dietitian',
            'preparedBy',
            'dispatchedBy',
            'deliveredBy',
            'preparationIssueBy',
            'delays.reportedBy',
        ]);

        // Scope default view by operational focus mode while still letting filters refine
        if ($mode === 'preparation' && ! $prepStatus && ! $deliveryStatus) {
            $query->where(function ($mq) {
                $mq->whereIn('preparation_status', ['Not Started', 'Preparing', 'Ready'])
                    ->where(fn ($dq) => $dq->whereNull('delivery_status')->orWhereNotIn('delivery_status', ['Delivered', 'Refused', 'Delivery Failed']));
            });
        } elseif ($mode === 'dispatch' && ! $prepStatus && ! $deliveryStatus) {
            $query->where(function ($mq) {
                $mq->where('preparation_status', 'Ready')
                    ->orWhereIn('delivery_status', ['Dispatched', 'Delivered', 'Refused', 'Delivery Failed']);
            });
        }

        if ($dateFilter) {
            $query->whereDate('meal_date', $dateFilter);
        }
        if ($mealType && in_array($mealType, MealSchedule::MEAL_TYPES, true)) {
            $query->where('meal_type', $mealType);
        }
        if ($prepStatus && in_array($prepStatus, MealSchedule::PREPARATION_STATUSES, true)) {
            $query->where('preparation_status', $prepStatus);
        }
        if ($deliveryStatus && in_array($deliveryStatus, MealSchedule::DELIVERY_STATUSES, true)) {
            if ($deliveryStatus === 'Not Dispatched') {
                $query->where(fn ($q) => $q->whereNull('delivery_status')->orWhereIn('delivery_status', ['Not Dispatched', 'Pending', 'Preparing', 'Ready for Delivery']))
                    ->where('is_served', false);
            } else {
                $query->where('delivery_status', $deliveryStatus);
            }
        }
        if ($wardFilter !== '') {
            $query->whereHas('dietPlan.dietRequest', function ($rq) use ($wardFilter) {
                $rq->where('ward_room_bed', 'like', "%{$wardFilter}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('ward', 'like', "%{$wardFilter}%")->orWhere('ward_room', 'like', "%{$wardFilter}%"));
            });
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('menu', 'like', "%{$search}%")
                    ->orWhereHas('dietPlan.dietRequest', fn ($r) => $r->where('request_no', 'like', "%{$search}%")
                        ->orWhere('diet_type', 'like', "%{$search}%")
                        ->orWhereHas('patient', fn ($p) => $p->where('last_name', 'like', "%{$search}%")
                            ->orWhere('first_name', 'like', "%{$search}%")
                            ->orWhere('patient_no', 'like', "%{$search}%")));
            });
        }

        $meals = $query
            ->orderByDesc('meal_date')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        // Active NPO orders banner for kitchen safety awareness
        $activeNpoOrders = DietRequest::with('patient', 'doctor')
            ->where(function ($q) {
                $q->where('is_npo', true)
                    ->orWhere('diet_type', DietRequest::NPO_DIET_TYPE)
                    ->orWhere('diet_type', 'NPO');
            })
            ->whereIn('status', ['Pending', 'Accepted', 'Active'])
            ->latest('effective_at')
            ->take(10)
            ->get();

        $mealTypes        = MealSchedule::MEAL_TYPES;
        $prepStatuses     = MealSchedule::PREPARATION_STATUSES;
        $deliveryStatuses = MealSchedule::DELIVERY_STATUSES;

        return view('diet.meals.index', compact(
            'meals',
            'stats',
            'activeNpoOrders',
            'mealTypes',
            'prepStatuses',
            'deliveryStatuses',
            'isDnmsStaff',
            'mode'
        ));
    }

    /**
     * Step 1: Start meal preparation (Not Started -> Preparing).
     */
    public function startPreparation(MealSchedule $mealSchedule): RedirectResponse
    {
        $this->authorize('operate', $mealSchedule);
        $this->guardOperationalEligibility($mealSchedule, 'start meal preparation');

        $prevPrep = $mealSchedule->effective_preparation_status;
        if ($prevPrep !== 'Not Started') {
            abort(422, "Meal preparation can only be started from 'Not Started' status (current: {$prevPrep}).");
        }

        $mealSchedule->update([
            'preparation_status'     => 'Preparing',
            'preparation_started_at' => now(),
            'prepared_by'            => Auth::id(),
        ]);

        $this->logMealEvent(
            $mealSchedule,
            'Meal Preparation Started',
            sprintf('Meal #%d (%s) preparation started (%s -> Preparing).', $mealSchedule->id, $mealSchedule->meal_type, $prevPrep)
        );

        return back()->with('success', "Preparation started for {$mealSchedule->meal_type} (Meal #{$mealSchedule->id}).");
    }

    /**
     * Step 2: Mark meal Ready for Dispatch (Preparing -> Ready).
     */
    public function markReady(MealSchedule $mealSchedule): RedirectResponse
    {
        $this->authorize('operate', $mealSchedule);
        $this->guardOperationalEligibility($mealSchedule, 'mark meal ready');

        $prevPrep = $mealSchedule->effective_preparation_status;
        if ($prevPrep !== 'Preparing') {
            abort(422, "Only meals currently in 'Preparing' status can be marked Ready (current: {$prevPrep}).");
        }

        $mealSchedule->update([
            'preparation_status'   => 'Ready',
            'preparation_ready_at' => now(),
            'prepared_by'          => $mealSchedule->prepared_by ?? Auth::id(),
        ]);

        $this->logMealEvent(
            $mealSchedule,
            'Meal Preparation Completed',
            sprintf('Meal #%d (%s) marked Ready for dispatch (%s -> Ready).', $mealSchedule->id, $mealSchedule->meal_type, $prevPrep)
        );

        $this->notifyDietitians(
            $mealSchedule,
            'dnms_meal_ready',
            "Meal Ready for Dispatch — {$mealSchedule->meal_type}",
            "Meal #{$mealSchedule->id} ({$mealSchedule->meal_type} — {$mealSchedule->menu}) is Ready for dispatch.",
            'normal'
        );

        return back()->with('success', "Meal #{$mealSchedule->id} ({$mealSchedule->meal_type}) is now Ready for dispatch.");
    }

    /**
     * Report a kitchen preparation problem or unavailable ingredient (does NOT cancel clinical order).
     */
    public function reportPreparationIssue(Request $request, MealSchedule $mealSchedule): RedirectResponse
    {
        $this->authorize('operate', $mealSchedule);

        $validated = $request->validate([
            'issue_description' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'issue_description.required' => 'Please describe the preparation issue or unavailable ingredient.',
        ]);

        $issue = trim((string) $validated['issue_description']);

        $mealSchedule->update([
            'preparation_issue'    => $issue,
            'preparation_issue_by' => Auth::id(),
            'preparation_issue_at' => now(),
        ]);

        $this->logMealEvent(
            $mealSchedule,
            'Meal Preparation Issue Reported',
            sprintf('Preparation issue reported on Meal #%d (%s): %s', $mealSchedule->id, $mealSchedule->meal_type, $issue),
            ActivityLog::SEVERITY_WARNING
        );

        $this->notifyDietitians(
            $mealSchedule,
            'dnms_meal_prep_issue',
            "Meal Preparation Issue — Meal #{$mealSchedule->id}",
            "DNMS Staff reported a preparation issue on {$mealSchedule->meal_type} (Plan {$mealSchedule->dietPlan?->plan_no}): {$issue}",
            'urgent'
        );

        return back()->with('warning', 'Preparation issue recorded and Dietitian notified. Clinical diet order remains intact.');
    }

    /**
     * Step 3: Dispatch a Ready meal (Not Dispatched -> Dispatched).
     */
    public function dispatchMeal(Request $request, MealSchedule $mealSchedule): RedirectResponse
    {
        $this->authorize('operate', $mealSchedule);
        $this->guardOperationalEligibility($mealSchedule, 'dispatch meal');

        if ($mealSchedule->effective_preparation_status !== 'Ready') {
            abort(422, 'Meal must be marked Ready before dispatch.');
        }

        $prevDelivery = $mealSchedule->normalized_delivery_status;
        if ($prevDelivery !== 'Not Dispatched') {
            abort(422, "Only meals with delivery status 'Not Dispatched' can be dispatched (current: {$prevDelivery}).");
        }

        $validated = $request->validate([
            'delivery_destination' => ['nullable', 'string', 'max:180'],
        ]);

        $defaultDestination = $mealSchedule->dietPlan?->dietRequest?->ward_room_bed
            ?: ($mealSchedule->dietPlan?->dietRequest?->patient?->ward_room ?: 'Patient Care Unit');
        $destination = trim((string) ($validated['delivery_destination'] ?? '')) ?: $defaultDestination;

        $mealSchedule->update([
            'delivery_status'      => 'Dispatched',
            'dispatched_by'        => Auth::id(),
            'dispatched_at'        => now(),
            'delivery_destination' => $destination,
        ]);

        $this->logMealEvent(
            $mealSchedule,
            'Meal Dispatched',
            sprintf('Meal #%d (%s) dispatched to [%s] (%s -> Dispatched).', $mealSchedule->id, $mealSchedule->meal_type, $destination, $prevDelivery)
        );

        $this->notifyDietitians(
            $mealSchedule,
            'dnms_meal_dispatched',
            "Meal Dispatched — {$mealSchedule->meal_type}",
            "Meal #{$mealSchedule->id} ({$mealSchedule->meal_type}) dispatched to {$destination}.",
            'normal'
        );

        return back()->with('success', "Meal #{$mealSchedule->id} dispatched to {$destination}.");
    }

    /**
     * Step 4a: Confirm successful meal delivery (Dispatched -> Delivered).
     * Never allows falsifying historical timestamps or modifying an already-completed outcome.
     */
    public function confirmDelivery(Request $request, MealSchedule $mealSchedule): RedirectResponse
    {
        $this->authorize('operate', $mealSchedule);

        if ($mealSchedule->isTerminalDeliveryOutcome()) {
            abort(422, "Delivery outcome is already finalized as [{$mealSchedule->normalized_delivery_status}] and cannot be altered.");
        }

        if ($mealSchedule->normalized_delivery_status !== 'Dispatched') {
            abort(422, 'Meal must be Dispatched before confirming delivery.');
        }

        $validated = $request->validate([
            'recipient_name' => ['nullable', 'string', 'max:150'],
            'delivery_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $recipient = trim((string) ($validated['recipient_name'] ?? '')) ?: null;
        $notes     = trim((string) ($validated['delivery_notes'] ?? '')) ?: null;

        // Always record authoritative server timestamp (never accept client-supplied delivered_at)
        $mealSchedule->update([
            'delivery_status' => 'Delivered',
            'is_served'       => true,
            'delivered_by'    => Auth::id(),
            'delivered_at'    => now(),
            'recipient_name'  => $recipient,
            'delivery_notes'  => $notes ?? $mealSchedule->delivery_notes,
        ]);

        $this->logMealEvent(
            $mealSchedule,
            'Meal Delivered',
            sprintf(
                'Meal #%d (%s) delivered (Dispatched -> Delivered)%s.',
                $mealSchedule->id,
                $mealSchedule->meal_type,
                $recipient ? " to recipient [{$recipient}]" : ''
            )
        );

        $this->notifyDietitians(
            $mealSchedule,
            'dnms_meal_delivered',
            "Meal Delivered — {$mealSchedule->meal_type}",
            "Meal #{$mealSchedule->id} ({$mealSchedule->meal_type}) confirmed delivered" . ($recipient ? " (Received by: {$recipient})" : '') . '.',
            'normal'
        );

        return back()->with('success', "Meal #{$mealSchedule->id} confirmed Delivered.");
    }

    /**
     * Step 4b: Record patient meal refusal (Dispatched -> Refused; NEVER marked Delivered).
     */
    public function recordRefusal(Request $request, MealSchedule $mealSchedule): RedirectResponse
    {
        $this->authorize('operate', $mealSchedule);

        if ($mealSchedule->isTerminalDeliveryOutcome()) {
            abort(422, "Delivery outcome is already finalized as [{$mealSchedule->normalized_delivery_status}] and cannot be altered.");
        }

        if ($mealSchedule->normalized_delivery_status !== 'Dispatched') {
            abort(422, 'Meal must be Dispatched before recording patient refusal.');
        }

        $validated = $request->validate([
            'refusal_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'refusal_reason.required' => 'A documented refusal reason is required when a patient refuses a meal.',
        ]);

        $reason = trim((string) $validated['refusal_reason']);

        $mealSchedule->update([
            'delivery_status' => 'Refused',
            'is_served'       => false,
            'refusal_reason'  => $reason,
            'refused_at'      => now(),
            'delivered_by'    => Auth::id(),
            'delivered_at'    => null,
        ]);

        $this->logMealEvent(
            $mealSchedule,
            'Meal Refused by Patient',
            sprintf('Meal #%d (%s) refused by patient (Dispatched -> Refused). Reason: %s', $mealSchedule->id, $mealSchedule->meal_type, $reason),
            ActivityLog::SEVERITY_WARNING
        );

        $this->notifyDietitians(
            $mealSchedule,
            'dnms_meal_refused',
            "Patient Refused Meal — {$mealSchedule->meal_type}",
            "Patient refused Meal #{$mealSchedule->id} ({$mealSchedule->meal_type}, Plan {$mealSchedule->dietPlan?->plan_no}). Reason: {$reason}",
            'urgent'
        );

        return back()->with('warning', "Meal #{$mealSchedule->id} marked as Refused and Dietitian notified.");
    }

    /**
     * Step 4c: Record failed delivery (Dispatched -> Delivery Failed; NEVER marked Delivered).
     */
    public function recordDeliveryFailure(Request $request, MealSchedule $mealSchedule): RedirectResponse
    {
        $this->authorize('operate', $mealSchedule);

        if ($mealSchedule->isTerminalDeliveryOutcome()) {
            abort(422, "Delivery outcome is already finalized as [{$mealSchedule->normalized_delivery_status}] and cannot be altered.");
        }

        if ($mealSchedule->normalized_delivery_status !== 'Dispatched') {
            abort(422, 'Meal must be Dispatched before recording a delivery failure.');
        }

        $validated = $request->validate([
            'failure_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'failure_reason.required' => 'A documented failure reason is required when a meal delivery fails.',
        ]);

        $reason = trim((string) $validated['failure_reason']);

        $mealSchedule->update([
            'delivery_status' => 'Delivery Failed',
            'is_served'       => false,
            'failure_reason'  => $reason,
            'failed_at'       => now(),
            'delivered_by'    => Auth::id(),
            'delivered_at'    => null,
        ]);

        $this->logMealEvent(
            $mealSchedule,
            'Meal Delivery Failed',
            sprintf('Meal #%d (%s) delivery failed (Dispatched -> Delivery Failed). Reason: %s', $mealSchedule->id, $mealSchedule->meal_type, $reason),
            ActivityLog::SEVERITY_WARNING
        );

        $this->notifyDietitians(
            $mealSchedule,
            'dnms_meal_delivery_failed',
            "Meal Delivery Failed — {$mealSchedule->meal_type}",
            "Delivery failed for Meal #{$mealSchedule->id} ({$mealSchedule->meal_type}, Plan {$mealSchedule->dietPlan?->plan_no}). Reason: {$reason}",
            'urgent'
        );

        $this->notifyAdmins(
            $mealSchedule,
            'dnms_meal_delivery_failed',
            "DNMS Failed Delivery Alert — Meal #{$mealSchedule->id}",
            "Meal #{$mealSchedule->id} ({$mealSchedule->meal_type}) delivery failed. Reason: {$reason}"
        );

        return back()->with('warning', "Meal #{$mealSchedule->id} recorded as Delivery Failed. Dietitian and Admin alerted.");
    }

    /**
     * Step 4d: Report a delayed delivery as a separate chronological event (preserves original scheduled time).
     * Allows multiple delay events per meal.
     */
    public function reportDelay(Request $request, MealSchedule $mealSchedule): RedirectResponse
    {
        $this->authorize('operate', $mealSchedule);

        if ($mealSchedule->isTerminalDeliveryOutcome()) {
            abort(422, "Cannot report a delay after delivery is finalized as [{$mealSchedule->normalized_delivery_status}].");
        }

        $validated = $request->validate([
            'delay_reason'         => ['required', 'string', 'min:5', 'max:1000'],
            'expected_delivery_at' => ['required', 'date'],
            'notes'                => ['nullable', 'string', 'max:500'],
        ], [
            'delay_reason.required'         => 'A delay reason is required.',
            'expected_delivery_at.required' => 'Expected delivery date and time is required.',
        ]);

        $delay = MealDeliveryDelay::create([
            'meal_schedule_id'      => $mealSchedule->id,
            'reported_by'           => Auth::id(),
            'delay_reason'          => trim((string) $validated['delay_reason']),
            'original_scheduled_at' => $mealSchedule->scheduled_date_time,
            'expected_delivery_at'  => Carbon::parse($validated['expected_delivery_at']),
            'notes'                 => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
            'reported_at'           => now(),
        ]);

        $this->logMealEvent(
            $mealSchedule,
            'Meal Delivery Delayed',
            sprintf(
                'Delay #%d reported on Meal #%d (%s). Original scheduled: %s. Expected: %s. Reason: %s',
                $delay->id,
                $mealSchedule->id,
                $mealSchedule->meal_type,
                $delay->original_scheduled_at?->format('M d, Y h:i A') ?? 'N/A',
                $delay->expected_delivery_at?->format('M d, Y h:i A') ?? 'N/A',
                $delay->delay_reason
            ),
            ActivityLog::SEVERITY_WARNING
        );

        $this->notifyDietitians(
            $mealSchedule,
            'dnms_meal_delayed',
            "Meal Delivery Delayed — {$mealSchedule->meal_type}",
            "Meal #{$mealSchedule->id} ({$mealSchedule->meal_type}) delayed. Expected: {$delay->expected_delivery_at?->format('M d, Y h:i A')}. Reason: {$delay->delay_reason}",
            'urgent'
        );

        $this->notifyAdmins(
            $mealSchedule,
            'dnms_meal_delayed',
            "DNMS Meal Delay Alert — Meal #{$mealSchedule->id}",
            "Meal #{$mealSchedule->id} ({$mealSchedule->meal_type}) delayed. Reason: {$delay->delay_reason}"
        );

        return back()->with('warning', 'Delivery delay recorded while preserving original scheduled meal time.');
    }

    /**
     * Guard that the linked diet plan is Active/Revised (not Draft/Discontinued/Superseded/Completed),
     * the clinical order is not Cancelled/Discontinued, and NO active NPO conflict exists.
     */
    private function guardOperationalEligibility(MealSchedule $mealSchedule, string $actionLabel): void
    {
        $mealSchedule->loadMissing('dietPlan.dietRequest.patient');
        $plan = $mealSchedule->dietPlan;

        if (! $plan) {
            abort(422, 'Meal is not linked to a valid diet plan.');
        }

        if ($mealSchedule->hasActiveNpoConflict()) {
            $this->logMealEvent(
                $mealSchedule,
                'NPO Meal Conflict Blocked',
                sprintf('Attempt to %s for Meal #%d (%s) was blocked due to an active NPO clinical order.', $actionLabel, $mealSchedule->id, $mealSchedule->meal_type),
                ActivityLog::SEVERITY_CRITICAL
            );

            $this->notifyDietitians(
                $mealSchedule,
                'dnms_npo_conflict_detected',
                "NPO Conflict Detected — Meal #{$mealSchedule->id}",
                "Blocked attempt to {$actionLabel} for Meal #{$mealSchedule->id} because the patient has an active NPO (Nothing by Mouth) clinical order.",
                'urgent'
            );

            abort(422, 'NPO SAFETY BLOCK: Cannot prepare or dispatch ordinary oral meals while an active NPO (Nothing by Mouth) order is in effect.');
        }

        if (! $plan->isApprovedForPreparation()) {
            abort(422, "Cannot {$actionLabel}: diet plan [{$plan->plan_no}] is not actively approved for preparation (plan status: {$plan->status}, clinical order status: " . ($plan->dietRequest?->status ?? 'Unknown') . ').');
        }
    }

    private function logMealEvent(MealSchedule $mealSchedule, string $action, string $description, string $severity = ActivityLog::SEVERITY_INFO): void
    {
        $plan = $mealSchedule->dietPlan;
        $reqNo = $plan?->dietRequest?->request_no ?? 'N/A';
        $planNo = $plan?->plan_no ?? 'N/A';

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => $action,
            'module'        => 'Diet & Nutrition',
            'severity'      => $severity,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => "[Req: {$reqNo} | Plan: {$planNo}] {$description}",
            'loggable_type' => $plan ? DietPlan::class : MealSchedule::class,
            'loggable_id'   => $plan ? $plan->id : $mealSchedule->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);
    }

    private function notifyDietitians(MealSchedule $mealSchedule, string $type, string $title, string $message, string $priority): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $ids = User::where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('slug', 'dietitian'))
            ->pluck('id');

        $targetUrl = $mealSchedule->dietPlan
            ? route('diet.plans.show', $mealSchedule->dietPlan)
            : route('diet.meals.index');

        foreach ($ids as $uid) {
            Notification::create([
                'user_id'    => $uid,
                'type'       => $type,
                'title'      => $title,
                'message'    => $message,
                'module'     => 'Diet & Nutrition',
                'target_url' => $targetUrl,
                'priority'   => $priority,
                'is_read'    => false,
            ]);
        }
    }

    private function notifyAdmins(MealSchedule $mealSchedule, string $type, string $title, string $message): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $ids = User::where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('slug', 'admin'))
            ->pluck('id');

        foreach ($ids as $uid) {
            Notification::create([
                'user_id'    => $uid,
                'type'       => $type,
                'title'      => $title,
                'message'    => $message,
                'module'     => 'Diet & Nutrition',
                'target_url' => route('diet.monitoring', ['tab' => 'exceptions']),
                'priority'   => 'urgent',
                'is_read'    => false,
            ]);
        }
    }
}
