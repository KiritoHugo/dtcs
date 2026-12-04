<?php

namespace App\Policies;

use App\Models\RadiologyReport;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class RadiologyReportPolicy
{
    use HandlesAuthorization;

    protected function hasRadiologyPermission(User $user, string $permission): bool
    {
        if (! $user->hasRole('radiology') || $user->is_active === false) {
            return false;
        }

        return $user->hasPermission($permission);
    }

    /**
     * Determine whether the user can view any radiology reports.
     */
    public function viewAny(User $user): bool
    {
        if ($user->is_active === false) {
            return false;
        }

        return $user->hasAnyRole(['super_admin', 'admin', 'doctor', 'radiology']);
    }

    /**
     * Determine whether the user can view a specific radiology report.
     * Only Released reports are officially visible to the requesting Doctor.
     */
    public function view(User $user, RadiologyReport $radiologyReport): bool
    {
        if ($user->is_active === false) {
            return false;
        }

        if ($user->hasRole('doctor') && ! $user->hasAnyRole(['admin', 'super_admin', 'radiology'])) {
            return $radiologyReport->status === 'Released'
                && $radiologyReport->radiologyRequest?->doctor_id === $user->id;
        }

        return $user->hasAnyRole(['super_admin', 'admin', 'radiology']);
    }

    /**
     * Determine whether the user can create diagnostic radiology reports.
     */
    public function create(User $user): bool
    {
        if ($user->is_active === false) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'admin'])) {
            return true;
        }

        return $this->hasRadiologyPermission($user, 'ris.reports.prepare');
    }

    /**
     * Determine whether the user can edit/update a radiology report.
     * Allowed ONLY while in Draft status; Approved/Released reports are permanently locked.
     */
    public function update(User $user, RadiologyReport $radiologyReport): bool
    {
        if ($radiologyReport->status !== 'Draft' || $user->is_active === false) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'admin'])) {
            return true;
        }

        return $this->hasRadiologyPermission($user, 'ris.reports.prepare');
    }

    /**
     * Determine whether the user can delete an unapproved Draft report.
     */
    public function delete(User $user, RadiologyReport $radiologyReport): bool
    {
        if ($radiologyReport->status !== 'Draft' || $user->is_active === false) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'admin'])) {
            return true;
        }

        return $this->hasRadiologyPermission($user, 'ris.reports.delete');
    }

    /**
     * Determine whether the user can approve/finalize a Draft report (Radiology role only).
     */
    public function approve(User $user, RadiologyReport $radiologyReport): bool
    {
        if ($radiologyReport->status !== 'Draft') {
            return false;
        }

        return $this->hasRadiologyPermission($user, 'ris.reports.approve');
    }

    /**
     * Determine whether the user can release an Approved report (Radiology role only).
     */
    public function release(User $user, RadiologyReport $radiologyReport): bool
    {
        if ($radiologyReport->status !== 'Approved') {
            return false;
        }

        return $this->hasRadiologyPermission($user, 'ris.reports.release');
    }

    /**
     * Determine whether the user can return a Draft report for correction (Radiology role only).
     */
    public function returnForCorrection(User $user, RadiologyReport $radiologyReport): bool
    {
        if ($radiologyReport->status !== 'Draft') {
            return false;
        }

        return $this->hasRadiologyPermission($user, 'ris.reports.review');
    }
}
