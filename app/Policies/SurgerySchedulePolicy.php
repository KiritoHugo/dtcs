<?php

namespace App\Policies;

use App\Models\SurgerySchedule;
use App\Models\User;

/**
 * Policy governing Operating Room Schedule (SurgerySchedule) access, readiness, and status transitions.
 */
class SurgerySchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['or-coordinator', 'or-staff', 'admin', 'super_admin']);
    }

    public function view(User $user, SurgerySchedule $surgerySchedule): bool
    {
        if ($user->hasAnyRole(['or-coordinator', 'admin', 'super_admin'])) {
            return true;
        }

        if ($user->hasRole('or-staff')) {
            $team = $surgerySchedule->surgicalTeam;
            if (! $team) {
                return false;
            }

            return $team->members()->where('user_id', $user->id)->exists();
        }

        return false;
    }

    /**
     * Only OR Coordinators may schedule operations and assign operating rooms.
     * Admin and Super Admin administrative privileges do not automatically grant OR scheduling authority.
     */
    public function create(User $user): bool
    {
        return $user->hasRole('or-coordinator');
    }

    /**
     * Only OR Coordinators may modify or reschedule active OR schedules.
     * Completed or Cancelled schedules are immutable to preserve audit history.
     */
    public function update(User $user, SurgerySchedule $surgerySchedule): bool
    {
        if (in_array($surgerySchedule->status, ['Completed', 'Cancelled'], true)) {
            return false;
        }

        return $user->hasRole('or-coordinator');
    }

    /**
     * Only OR Coordinators may remove an unstarted schedule.
     * Completed, Cancelled, and In Progress schedules cannot be deleted.
     */
    public function delete(User $user, SurgerySchedule $surgerySchedule): bool
    {
        if (! in_array($surgerySchedule->status, ['Scheduled', 'Postponed'], true)) {
            return false;
        }

        return $user->hasRole('or-coordinator');
    }

    /**
     * OR Coordinators and assigned OR Staff may update OR preparation/readiness status.
     * Doctors, Admin, and Super Admin must not update OR preparation or readiness on behalf of OR staff.
     */
    public function updateReadiness(User $user, SurgerySchedule $surgerySchedule): bool
    {
        if (in_array($surgerySchedule->status, ['Completed', 'Cancelled'], true)) {
            return false;
        }

        if ($user->hasRole('or-coordinator')) {
            return true;
        }

        if ($user->hasRole('or-staff')) {
            $team = $surgerySchedule->surgicalTeam;
            return $team !== null && $team->members()->where('user_id', $user->id)->exists();
        }

        return false;
    }

    /**
     * Record operational status transitions (start / complete).
     * Reserved for OR Coordinators by default; assigned OR Staff may execute only if explicitly granted
     * the 'sors.procedures.execute' permission by hospital governance.
     */
    public function updateStatus(User $user, SurgerySchedule $surgerySchedule): bool
    {
        if (in_array($surgerySchedule->status, ['Completed', 'Cancelled'], true)) {
            return false;
        }

        if ($user->hasRole('or-coordinator')) {
            return true;
        }

        if ($user->hasRole('or-staff') && $user->hasPermission('sors.procedures.execute')) {
            $team = $surgerySchedule->surgicalTeam;
            return $team !== null && $team->members()->where('user_id', $user->id)->exists();
        }

        return false;
    }

    /**
     * Only OR Coordinators may cancel an unstarted OR schedule (Scheduled, Delayed, or Postponed).
     */
    public function cancel(User $user, SurgerySchedule $surgerySchedule): bool
    {
        if (! in_array($surgerySchedule->status, ['Scheduled', 'Delayed', 'Postponed'], true)) {
            return false;
        }

        return $user->hasRole('or-coordinator');
    }

    /**
     * Only OR Coordinators may postpone and propose a replacement schedule for a Scheduled or Delayed surgery
     * whose linked clinical SurgeryRequest has not been Cancelled, Rejected, or Completed.
     */
    public function postpone(User $user, SurgerySchedule $surgerySchedule): bool
    {
        if (! in_array($surgerySchedule->status, ['Scheduled', 'Delayed'], true)) {
            return false;
        }

        $reqStatus = $surgerySchedule->surgeryRequest?->status;
        if ($reqStatus !== null && in_array($reqStatus, ['Cancelled', 'Completed', 'Rejected'], true)) {
            return false;
        }

        return $user->hasRole('or-coordinator');
    }

    /**
     * Authorized SORS Staff (OR Coordinators and assigned OR Staff) may report same-day delays
     * on active unstarted schedules (Scheduled or Delayed).
     */
    public function reportDelay(User $user, SurgerySchedule $surgerySchedule): bool
    {
        if (! in_array($surgerySchedule->status, ['Scheduled', 'Delayed'], true)) {
            return false;
        }

        if ($user->hasRole('or-coordinator')) {
            return true;
        }

        if ($user->hasRole('or-staff')) {
            $team = $surgerySchedule->surgicalTeam;
            return $team !== null && $team->members()->where('user_id', $user->id)->exists();
        }

        return false;
    }

    /**
     * Hospital administrative approval of OR schedules is reserved for Admin with sors.schedules.approve only,
     * strictly separate from SORS operational readiness/preparation and clinical authority.
     * Already Approved, Rejected, Postponed, Completed, and Cancelled schedules cannot be approved again
     * without explicit OR Coordinator resubmission (where applicable).
     */
    public function approve(User $user, SurgerySchedule $surgerySchedule): bool
    {
        if (in_array($surgerySchedule->status, ['Completed', 'Cancelled', 'Postponed'], true)) {
            return false;
        }

        if (in_array($surgerySchedule->effective_approval_status, ['Approved', 'Rejected'], true)) {
            return false;
        }

        return $user->hasRole('admin') && $user->hasPermission('sors.schedules.approve');
    }
}
