<?php

namespace App\Policies;

use App\Models\MealSchedule;
use App\Models\User;

/**
 * Policy governing meal schedule visibility under the two-role clinical DNMS workflow.
 *
 * - Dietitian (`dietitian`): manages diet plans, meal schedules, and dietary coordination.
 * - Doctor (`doctor`): read-only visibility via own DietRequest / DietPlan.
 * - Admin & Super Admin (`admin`, `super_admin`): strictly read-only monitoring.
 */
class MealSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['dietitian', 'admin', 'super_admin']);
    }

    public function view(User $user, MealSchedule $mealSchedule): bool
    {
        if ($user->hasAnyRole(['dietitian', 'admin', 'super_admin'])) {
            return true;
        }

        if ($user->hasRole('doctor')) {
            $req = $mealSchedule->dietPlan?->dietRequest;

            return $req !== null && (int) $req->doctor_id === (int) $user->id;
        }

        return false;
    }

    public function operate(User $user, MealSchedule $mealSchedule): bool
    {
        return $user->hasRole('dietitian');
    }
}
