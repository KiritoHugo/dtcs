<?php

namespace App\Policies;

use App\Models\DietRequest;
use App\Models\Patient;
use App\Models\User;

/**
 * Policy governing DietRequest access in the separated DNMS workflow.
 *
 * Doctors retain clinical authority to prescribe/order, update eligible, and discontinue therapeutic diets
 * (including NPO orders) for their authorized patients.
 * Staff – DNMS (`dietitian`) receives and reviews doctor-prescribed diet orders (Accept / Return for Clarification / Reject),
 * but cannot independently create, silently alter, cancel, or discontinue clinical diet prescriptions.
 * Admin / Super Admin have read-only monitoring access.
 */
class DietRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['doctor', 'dietitian', 'admin', 'super_admin']);
    }

    public function view(User $user, DietRequest $dietRequest): bool
    {
        if ($user->hasAnyRole(['dietitian', 'admin', 'super_admin'])) {
            return true;
        }

        if (! $user->hasRole('doctor')) {
            return false;
        }

        return (int) $dietRequest->doctor_id === (int) $user->id
            && ($dietRequest->patient === null || $dietRequest->patient->isAuthorizedForDoctor($user));
    }

    /**
     * Only doctors may order therapeutic diets, and only for patients they are authorized for.
     */
    public function create(User $user, ?Patient $patient = null): bool
    {
        if (! $user->hasRole('doctor')) {
            return false;
        }

        return $patient === null || $patient->isAuthorizedForDoctor($user);
    }

    /**
     * Only the originating doctor may edit their own Pending or Returned for Clarification request for an authorized patient.
     */
    public function update(User $user, DietRequest $dietRequest): bool
    {
        return $user->hasRole('doctor')
            && (int) $dietRequest->doctor_id === (int) $user->id
            && in_array($dietRequest->status, ['Pending', 'Returned for Clarification'], true)
            && ($dietRequest->patient === null || $dietRequest->patient->isAuthorizedForDoctor($user));
    }

    /**
     * Only Staff – DNMS (`dietitian`) may review a Pending or Returned for Clarification clinical diet order
     * (Accept, Return for Clarification, or Reject) without silently modifying clinical fields.
     */
    public function review(User $user, DietRequest $dietRequest): bool
    {
        return $user->hasRole('dietitian')
            && in_array($dietRequest->status, ['Pending', 'Returned for Clarification'], true);
    }

    /**
     * Only the Dietitian may record clinical nutrition assessments (Initial or Follow-Up) for an accepted or active diet order.
     */
    public function assess(User $user, DietRequest $dietRequest): bool
    {
        return $user->hasRole('dietitian')
            && in_array($dietRequest->status, ['Accepted', 'Active'], true);
    }

    /**
     * Only the Dietitian may acknowledge / coordinate an active NPO clinical restriction in the nutrition workflow.
     */
    public function acknowledgeNpo(User $user, DietRequest $dietRequest): bool
    {
        return $user->hasRole('dietitian')
            && $dietRequest->isNpoOrder()
            && in_array($dietRequest->status, ['Pending', 'Accepted', 'Active'], true);
    }

    /**
     * Only the originating doctor may discontinue their own active/pending/accepted diet order (including NPO).
     * Dietitians, kitchen staff, Admin, and Super Admin must NEVER independently discontinue a clinical order.
     */
    public function discontinue(User $user, DietRequest $dietRequest): bool
    {
        return $user->hasRole('doctor')
            && (int) $dietRequest->doctor_id === (int) $user->id
            && in_array($dietRequest->status, ['Pending', 'Accepted', 'Returned for Clarification', 'Active'], true)
            && ($dietRequest->patient === null || $dietRequest->patient->isAuthorizedForDoctor($user));
    }

    /**
     * Only the originating doctor may submit an updated clinical order (amendment) for their own order.
     */
    public function amend(User $user, DietRequest $dietRequest): bool
    {
        return $user->hasRole('doctor')
            && (int) $dietRequest->doctor_id === (int) $user->id
            && in_array($dietRequest->status, ['Pending', 'Accepted', 'Returned for Clarification', 'Active'], true)
            && ($dietRequest->patient === null || $dietRequest->patient->isAuthorizedForDoctor($user));
    }

    /**
     * Only the originating doctor may cancel their own non-terminal clinical diet request.
     * Controller further verifies operational meal-prep/dispatch eligibility so prepared meals are never silently erased.
     */
    public function cancel(User $user, DietRequest $dietRequest): bool
    {
        return $user->hasRole('doctor')
            && (int) $dietRequest->doctor_id === (int) $user->id
            && in_array($dietRequest->status, ['Pending', 'Accepted', 'Returned for Clarification', 'Active'], true)
            && ($dietRequest->patient === null || $dietRequest->patient->isAuthorizedForDoctor($user));
    }

    /**
     * Only the originating doctor may cancel their own Pending or Returned for Clarification request that has no diet plan yet.
     */
    public function delete(User $user, DietRequest $dietRequest): bool
    {
        return $this->update($user, $dietRequest) && ! $dietRequest->dietPlan()->exists();
    }
}
