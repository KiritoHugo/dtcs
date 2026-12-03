<?php

namespace App\Http\Controllers\Diet;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DietaryCoordinationLog;
use App\Models\DietPlan;
use App\Models\DietRequest;
use App\Models\Notification;
use App\Models\NutritionAssessment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * NutritionAssessmentController — Dietitian-only endpoints for:
 * 1. Recording versioned Initial & Follow-Up Nutrition Assessments (preserving all prior assessments chronologically).
 * 2. Recording Dietary Coordination logs integrated within Diet Plans & Meals.
 *
 * Doctors, Admin, and Super Admin have strictly read-only visibility and cannot submit assessments or coordination records.
 */
class NutritionAssessmentController extends Controller
{
    /**
     * Record a new versioned Nutrition Assessment from a Diet Order (Dietitian only).
     */
    public function storeForRequest(Request $request, DietRequest $dietRequest): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        if (! $actor->hasRole('dietitian')) {
            abort(403, 'Unauthorized. Only Dietitians may record clinical nutrition assessments.');
        }

        $this->authorize('assess', $dietRequest);

        $validated = $this->validateAssessment($request);
        $dietRequest->loadMissing('dietPlan', 'patient');

        $assessment = $this->persistAssessment(
            $validated,
            $dietRequest,
            $dietRequest->dietPlan,
            $actor
        );

        return redirect()->route('diet.requests.show', $dietRequest)
            ->with('success', "{$assessment->assessment_type} nutrition assessment recorded and preserved in patient history.");
    }

    /**
     * Record a new versioned Initial or Follow-Up Nutrition Assessment from a Diet Plan (Dietitian only).
     */
    public function storeForPlan(Request $request, DietPlan $dietPlan): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        if (! $actor->hasRole('dietitian')) {
            abort(403, 'Unauthorized. Only Dietitians may record clinical nutrition assessments.');
        }

        $dietPlan->syncExpiredStatusIfPastDue();
        if ($dietPlan->isExpired()) {
            throw ValidationException::withMessages([
                'assessed_at' => 'Cannot record a follow-up assessment on an expired diet plan. Please extend the plan effective dates first.',
            ]);
        }

        $this->authorize('assess', $dietPlan);

        $validated = $this->validateAssessment($request, defaultType: 'Follow-Up');
        $dietPlan->loadMissing('dietRequest.patient');

        if (! $dietPlan->dietRequest) {
            abort(422, 'Linked clinical diet order is missing.');
        }

        $assessedAt = ! empty($validated['assessed_at']) ? Carbon::parse($validated['assessed_at']) : now();
        if (! $dietPlan->isDateWithinEffectivePeriod($assessedAt)) {
            $range = ($dietPlan->start_date?->format('M d, Y') ?? 'Start')
                . ' to '
                . ($dietPlan->end_date ? $dietPlan->end_date->format('M d, Y') : 'Ongoing');

            throw ValidationException::withMessages([
                'assessed_at' => "Assessment date ({$assessedAt->format('M d, Y')}) is outside this diet plan's effective period ({$range}). Extend or revise the diet plan effective dates first.",
            ]);
        }

        $assessment = $this->persistAssessment(
            $validated,
            $dietPlan->dietRequest,
            $dietPlan,
            $actor
        );

        return redirect()->route('diet.plans.show', $dietPlan)
            ->with('success', "{$assessment->assessment_type} nutrition assessment recorded and preserved in patient history.");
    }

    /**
     * Record a Dietary Coordination entry on a Diet Plan (Dietitian only).
     * Updates the plan's latest coordination snapshot while appending to the immutable coordination history log.
     */
    public function storeCoordination(Request $request, DietPlan $dietPlan): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        if (! $actor->hasRole('dietitian')) {
            abort(403, 'Unauthorized. Only Dietitians may record dietary coordination updates.');
        }

        $dietPlan->syncExpiredStatusIfPastDue();
        if ($dietPlan->isExpired()) {
            throw ValidationException::withMessages([
                'effective_at' => 'Cannot record dietary coordination on an expired diet plan. Please extend the plan effective dates first.',
            ]);
        }

        $this->authorize('coordinate', $dietPlan);

        $validated = $request->validate([
            'coordination_status'          => ['required', 'in:' . implode(',', DietaryCoordinationLog::STATUSES)],
            'food_service_notes'           => ['required', 'string', 'min:5', 'max:2000'],
            'special_instructions_summary' => ['nullable', 'string', 'max:2000'],
            'effective_at'                 => ['nullable', 'date'],
        ], [
            'food_service_notes.required' => 'Please enter coordination details communicated to food service.',
            'food_service_notes.min'      => 'Please provide coordination notes of at least 5 characters.',
        ]);

        $dietPlan->loadMissing('dietRequest.patient');
        if (! $dietPlan->dietRequest) {
            abort(422, 'Linked clinical diet order is missing.');
        }

        $now = now();
        $effectiveAt = ! empty($validated['effective_at']) ? Carbon::parse($validated['effective_at']) : $now;

        if (! $dietPlan->isDateWithinEffectivePeriod($effectiveAt)) {
            $range = ($dietPlan->start_date?->format('M d, Y') ?? 'Start')
                . ' to '
                . ($dietPlan->end_date ? $dietPlan->end_date->format('M d, Y') : 'Ongoing');

            throw ValidationException::withMessages([
                'effective_at' => "Coordination effective date ({$effectiveAt->format('M d, Y')}) is outside this diet plan's effective period ({$range}). Extend or revise the diet plan effective dates first.",
            ]);
        }

        $logEntry = DB::transaction(function () use ($dietPlan, $validated, $actor, $now, $effectiveAt) {
            $entry = DietaryCoordinationLog::create([
                'diet_plan_id'                 => $dietPlan->id,
                'diet_request_id'              => $dietPlan->diet_request_id,
                'patient_id'                   => $dietPlan->dietRequest->patient_id,
                'dietitian_id'                 => $actor->id,
                'coordination_status'          => $validated['coordination_status'],
                'food_service_notes'           => trim((string) $validated['food_service_notes']),
                'special_instructions_summary' => ! empty($validated['special_instructions_summary'])
                    ? trim((string) $validated['special_instructions_summary'])
                    : null,
                'effective_at'                 => $effectiveAt,
                'coordinated_at'               => $now,
            ]);

            if (Schema::hasColumn('diet_plans', 'coordination_status')) {
                $dietPlan->update([
                    'coordination_status' => $entry->coordination_status,
                    'coordination_notes'  => $entry->food_service_notes,
                    'last_coordinated_at' => $now,
                    'last_coordinated_by' => $actor->id,
                    'updated_by'          => $actor->id,
                ]);
            }

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Dietary Coordination Recorded',
                'module'        => 'Diet & Nutrition',
                'severity'      => $entry->coordination_status === 'NPO Hold Communicated'
                    ? ActivityLog::SEVERITY_WARNING
                    : ActivityLog::SEVERITY_INFO,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => sprintf(
                    'Dietitian recorded [%s] for diet plan [%s] (order %s): %s',
                    $entry->coordination_status,
                    $dietPlan->plan_no,
                    $dietPlan->dietRequest->request_no,
                    $entry->food_service_notes
                ),
                'loggable_type' => DietPlan::class,
                'loggable_id'   => $dietPlan->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => $now,
            ]);

            return $entry;
        });

        return redirect()->route('diet.plans.show', $dietPlan)
            ->with('success', "Dietary coordination recorded ({$logEntry->coordination_status}).");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAssessment(Request $request, string $defaultType = 'Initial'): array
    {
        $validated = $request->validate([
            'assessment_type'          => ['nullable', 'in:' . implode(',', NutritionAssessment::TYPES)],
            'medical_dietary_history'  => ['nullable', 'string', 'max:3000'],
            'weight_kg'                => ['nullable', 'numeric', 'min:1', 'max:500'],
            'height_cm'                => ['nullable', 'numeric', 'min:30', 'max:260'],
            'nutritional_measurements' => ['nullable', 'string', 'max:2000'],
            'nutritional_requirements' => ['nullable', 'string', 'max:2000'],
            'nutrition_concerns'       => ['nullable', 'string', 'max:2000'],
            'assessment_findings'      => ['required', 'string', 'min:5', 'max:3000'],
            'recommendations'          => ['required', 'string', 'min:5', 'max:3000'],
            'assessed_at'              => ['nullable', 'date'],
        ], [
            'assessment_findings.required' => 'Clinical nutrition assessment findings are required.',
            'recommendations.required'     => 'Nutritional recommendations are required.',
        ]);

        if (empty($validated['assessment_type'])) {
            $validated['assessment_type'] = $defaultType;
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function persistAssessment(
        array $validated,
        DietRequest $dietRequest,
        ?DietPlan $dietPlan,
        User $actor
    ): NutritionAssessment {
        $weightKg = isset($validated['weight_kg']) && $validated['weight_kg'] !== '' ? (float) $validated['weight_kg'] : null;
        $heightCm = isset($validated['height_cm']) && $validated['height_cm'] !== '' ? (float) $validated['height_cm'] : null;
        $bmi      = NutritionAssessment::calculateBmi($weightKg, $heightCm);
        $assessedAt = ! empty($validated['assessed_at']) ? Carbon::parse($validated['assessed_at']) : now();

        // Automatically classify as Follow-Up if an Initial assessment already exists and user left default
        $type = $validated['assessment_type'];
        if ($type === 'Initial' && $dietRequest->nutritionAssessments()->exists()) {
            $type = 'Follow-Up';
        }

        $assessment = DB::transaction(function () use ($validated, $dietRequest, $dietPlan, $actor, $weightKg, $heightCm, $bmi, $assessedAt, $type) {
            $created = NutritionAssessment::create([
                'diet_request_id'          => $dietRequest->id,
                'diet_plan_id'             => $dietPlan?->id,
                'patient_id'               => $dietRequest->patient_id,
                'dietitian_id'             => $actor->id,
                'assessment_type'          => $type,
                'medical_dietary_history'  => ! empty($validated['medical_dietary_history']) ? trim((string) $validated['medical_dietary_history']) : null,
                'weight_kg'                => $weightKg,
                'height_cm'                => $heightCm,
                'bmi'                      => $bmi,
                'nutritional_measurements' => ! empty($validated['nutritional_measurements']) ? trim((string) $validated['nutritional_measurements']) : null,
                'nutritional_requirements' => ! empty($validated['nutritional_requirements']) ? trim((string) $validated['nutritional_requirements']) : null,
                'nutrition_concerns'       => ! empty($validated['nutrition_concerns']) ? trim((string) $validated['nutrition_concerns']) : null,
                'assessment_findings'      => trim((string) $validated['assessment_findings']),
                'recommendations'          => trim((string) $validated['recommendations']),
                'assessed_at'              => $assessedAt,
            ]);

            $action = $type === 'Follow-Up' ? 'Follow-Up Nutrition Assessment Recorded' : 'Nutrition Assessment Recorded';
            $target = $dietPlan ?? $dietRequest;
            $ref    = $dietPlan ? "diet plan [{$dietPlan->plan_no}] / order [{$dietRequest->request_no}]" : "order [{$dietRequest->request_no}]";

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => $action,
                'module'        => 'Diet & Nutrition',
                'severity'      => ActivityLog::SEVERITY_INFO,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => "Dietitian {$actor->name} recorded {$type} nutrition assessment #{$created->id} for {$ref}.",
                'loggable_type' => get_class($target),
                'loggable_id'   => $target->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $created;
        });

        // Notify ordering Doctor of new nutrition assessment progress (read-only visibility)
        if (Schema::hasTable('notifications') && $dietRequest->doctor_id) {
            Notification::create([
                'user_id'    => $dietRequest->doctor_id,
                'type'       => 'dnms_nutrition_assessment_recorded',
                'title'      => "{$assessment->assessment_type} Nutrition Assessment — {$dietRequest->request_no}",
                'message'    => "Dietitian {$actor->name} recorded a {$assessment->assessment_type} nutrition assessment for order {$dietRequest->request_no}.",
                'module'     => 'Diet & Nutrition',
                'target_url' => route('diet.requests.show', $dietRequest),
                'priority'   => 'normal',
                'is_read'    => false,
            ]);
        }

        return $assessment;
    }
}
