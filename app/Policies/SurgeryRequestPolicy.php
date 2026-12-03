<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\SurgeryRequest;
use App\Models\User;

/**
 * Policy governing SurgeryRequest access and clinical ownership in SORS.
 */
class SurgeryRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['doctor', 'or-coordinator', 'or-staff', 'admin', 'super_admin']);
    }

    public function view(User $user, SurgeryRequest $surgeryRequest): bool
    {
        if ($user->hasAnyRole(['or-coordinator', 'admin', 'super_admin'])) {
            return true;
        }

        if ($user->hasRole('or-staff')) {
            $schedule = $surgeryRequest->schedule;
            if (! $schedule || ! $schedule->surgicalTeam) {
                return false;
            }

            return $schedule->surgicalTeam->members()->where('user_id', $user->id)->exists();
        }

        if ($user->hasRole('doctor')) {
            if ((int) $surgeryRequest->doctor_id === (int) $user->id) {
                return true;
            }

            $schedule = $surgeryRequest->schedule;
            if ($schedule && $schedule->isAssignedToUser($user)) {
                return true;
            }

            return false;
        }

        return false;
    }

    /**
     * Only clinical doctors may submit surgery requests, and only for authorized patients.
     */
    public function create(User $user, ?Patient $patient = null): bool
    {
        if (! $user->hasRole('doctor')) {
            return false;
        }

        if ($patient !== null && ! $patient->isAuthorizedForDoctor($user)) {
            return false;
        }

        return true;
    }

    /**
     * Only the originating doctor may update clinical details of a Pending or Returned for Clarification request.
     */
    public function update(User $user, SurgeryRequest $surgeryRequest): bool
    {
        if (! $user->hasRole('doctor')) {
            return false;
        }

        return (int) $surgeryRequest->doctor_id === (int) $user->id
            && in_array($surgeryRequest->status, ['Pending', 'Returned for Clarification'], true);
    }

    /**
     * Only OR Coordinators may review a Pending (or Returned for Clarification) Doctor surgery request
     * to accept it for OR scheduling, return it for clarification, or reject it.
     */
    public function review(User $user, SurgeryRequest $surgeryRequest): bool
    {
        if (! $user->hasRole('or-coordinator')) {
            return false;
        }

        return in_array($surgeryRequest->status, ['Pending', 'Returned for Clarification'], true);
    }

    /**
     * Only the originating doctor may delete their own Pending unscheduled surgery request.
     */
    public function delete(User $user, SurgeryRequest $surgeryRequest): bool
    {
        if (! $user->hasRole('doctor')) {
            return false;
        }

        return (int) $surgeryRequest->doctor_id === (int) $user->id
            && $surgeryRequest->status === 'Pending'
            && ! $surgeryRequest->schedule()->exists();
    }

    /**
     * Only the originating Doctor may clinically cancel their own eligible surgery request
     * (Pending, Accepted, Returned for Clarification, or Scheduled). If an active OR schedule
     * exists, the clinical request transitions to Cancelled while the OR schedule is flagged for
     * SORS Staff operational review rather than silently released.
     * Doctors cannot cancel requests once the operation is In Progress or Completed, nor another doctor's requests.
     * SORS Staff, Admin, and Super Admin do NOT hold authority to cancel a Doctor's clinical request.
     */
    public function cancel(User $user, SurgeryRequest $surgeryRequest): bool
    {
        if (! $user->hasRole('doctor')) {
            return false;
        }

        if ((int) $surgeryRequest->doctor_id !== (int) $user->id) {
            return false;
        }

        if (in_array($surgeryRequest->status, ['In Progress', 'Completed', 'Cancelled', 'Rejected'], true)) {
            return false;
        }

        if ($surgeryRequest->schedules()->whereIn('status', ['In Progress', 'Completed'])->exists()) {
            return false;
        }

        return in_array($surgeryRequest->status, ['Pending', 'Accepted', 'Returned for Clarification', 'Scheduled'], true);
    }

    /**
     * Only the originating Doctor may raise a clinical concern or request clarification
     * regarding an existing or proposed replacement OR schedule without receiving OR operational controls.
     */
    public function raiseScheduleConcern(User $user, SurgeryRequest $surgeryRequest): bool
    {
        if (! $user->hasRole('doctor')) {
            return false;
        }

        if ((int) $surgeryRequest->doctor_id !== (int) $user->id) {
            return false;
        }

        if (in_array($surgeryRequest->status, ['Completed', 'Cancelled', 'Rejected'], true)) {
            return false;
        }

        return $surgeryRequest->schedules()->exists();
    }
}
