<?php

namespace App\Policies;

use App\Models\DietPlan;
use App\Models\DietRequest;
use App\Models\User;

/**
 * Policy governing DietPlan lifecycle in the two-role clinical DNMS workflow (Doctor + Dietitian).
 *
 * - Dietitian (`dietitian`): conducts nutrition assessments, authors Draft/Active diet plans, activates Draft plans,
 *   revises/supersedes, completes, discontinues plans, defines meal schedules, and records dietary coordination.
 * - Doctor (`doctor`): read-only clinical visibility of plans linked to their own patients' diet orders.
 * - Admin & Super Admin (`admin`, `super_admin`): strictly read-only monitoring.
 */
class DietPlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['dietitian', 'admin', 'super_admin']);
    }

    public function view(User $user, DietPlan $dietPlan): bool
    {
        if ($user->hasAnyRole(['dietitian', 'admin', 'super_admin'])) {
            return true;
        }

        return $user->hasRole('doctor') && $this->isOwnedByDoctor($user, $dietPlan);
    }

    public function create(User $user, ?DietRequest $dietRequest = null): bool
    {
        return $user->hasRole('dietitian');
    }

    public function update(User $user, DietPlan $dietPlan): bool
    {
        return $user->hasRole('dietitian')
            && ! $dietPlan->isTerminal();
    }

    public function activate(User $user, DietPlan $dietPlan): bool
    {
        return $user->hasRole('dietitian')
            && $dietPlan->status === 'Draft';
    }

    /**
     * Authorize Dietitian to extend an Active, Revised, On Hold, or Expired diet plan's effective dates
     * while preserving original effective dates and audit history.
     */
    public function extend(User $user, DietPlan $dietPlan): bool
    {
        return $user->hasRole('dietitian')
            && in_array($dietPlan->status, ['Active', 'Revised', 'On Hold', 'Expired'], true);
    }

    public function complete(User $user, DietPlan $dietPlan): bool
    {
        return $user->hasRole('dietitian')
            && in_array($dietPlan->status, ['Active', 'Revised'], true)
            && ! $dietPlan->isExpired();
    }

    public function discontinue(User $user, DietPlan $dietPlan): bool
    {
        return $user->hasRole('dietitian')
            && in_array($dietPlan->status, ['Draft', 'Active', 'Revised', 'On Hold', 'Expired'], true);
    }

    public function delete(User $user, DietPlan $dietPlan): bool
    {
        return $user->hasRole('dietitian')
            && ! $dietPlan->isTerminal()
            && ! $dietPlan->isExpired();
    }

    /**
     * Define / schedule meals under a Diet Plan (Dietitian only, non-terminal and non-expired plans).
     */
    public function scheduleMeals(User $user, DietPlan $dietPlan): bool
    {
        return $user->hasRole('dietitian')
            && ! $dietPlan->isTerminal()
            && ! $dietPlan->isExpired();
    }

    /**
     * Record a versioned Follow-Up or Initial Nutrition Assessment linked to a Diet Plan (Dietitian only, active/non-expired).
     */
    public function assess(User $user, DietPlan $dietPlan): bool
    {
        return $user->hasRole('dietitian')
            && ! $dietPlan->isTerminal()
            && ! $dietPlan->isExpired();
    }

    /**
     * Record dietary coordination with the hospital's food service process (Dietitian only, non-terminal and non-expired).
     */
    public function coordinate(User $user, DietPlan $dietPlan): bool
    {
        return $user->hasRole('dietitian')
            && ! $dietPlan->isTerminal()
            && ! $dietPlan->isExpired();
    }

    /**
     * Meal status updates within a Diet Plan (Dietitian only, non-terminal and non-expired plans).
     */
    public function manageMeals(User $user, DietPlan $dietPlan): bool
    {
        return $user->hasRole('dietitian')
            && ! $dietPlan->isTerminal()
            && ! $dietPlan->isExpired();
    }

    private function isOwnedByDoctor(User $user, DietPlan $dietPlan): bool
    {
        $request = $dietPlan->dietRequest;
        if ($request === null || (int) $request->doctor_id !== (int) $user->id) {
            return false;
        }

        return $request->patient === null || $request->patient->isAuthorizedForDoctor($user);
    }
}
