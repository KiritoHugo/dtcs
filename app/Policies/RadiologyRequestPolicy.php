<?php

namespace App\Policies;

use App\Models\RadiologyRequest;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class RadiologyRequestPolicy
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
     * Determine whether the user can view any radiology requests.
     */
    public function viewAny(User $user): bool
    {
        if ($user->is_active === false) {
            return false;
        }

        return $user->hasAnyRole(['super_admin', 'admin', 'doctor', 'radiology']);
    }

    /**
     * Determine whether the user can view the specific radiology request.
     */
    public function view(User $user, RadiologyRequest $radiologyRequest): bool
    {
        if ($user->is_active === false) {
            return false;
        }

        if ($user->hasRole('doctor') && ! $user->hasAnyRole(['admin', 'super_admin', 'radiology'])) {
            return $radiologyRequest->doctor_id === $user->id;
        }

        return $user->hasAnyRole(['super_admin', 'admin', 'radiology']);
    }

    /**
     * Determine whether the user can create radiology requests (Doctors only).
     */
    public function create(User $user): bool
    {
        return $user->is_active !== false && $user->hasRole('doctor');
    }

    /**
     * Determine whether the user can update/edit the radiology request (Doctors when Pending).
     */
    public function update(User $user, RadiologyRequest $radiologyRequest): bool
    {
        if ($radiologyRequest->status !== 'Pending' || $user->is_active === false) {
            return false;
        }

        return $user->hasRole('doctor') && $radiologyRequest->doctor_id === $user->id;
    }

    /**
     * Determine whether the user can delete/cancel the radiology request (Doctors when Pending).
     */
    public function delete(User $user, RadiologyRequest $radiologyRequest): bool
    {
        if ($radiologyRequest->status !== 'Pending' || $user->is_active === false) {
            return false;
        }

        return $user->hasRole('doctor') && $radiologyRequest->doctor_id === $user->id;
    }

    /**
     * Determine whether the user can schedule the imaging examination (Radiology role when Pending).
     */
    public function schedule(User $user, RadiologyRequest $radiologyRequest): bool
    {
        if ($radiologyRequest->status !== 'Pending') {
            return false;
        }

        return $this->hasRadiologyPermission($user, 'ris.procedures.manage');
    }

    /**
     * Determine whether the user can start the imaging examination (Radiology role when Scheduled).
     */
    public function start(User $user, RadiologyRequest $radiologyRequest): bool
    {
        if ($radiologyRequest->status !== 'Scheduled') {
            return false;
        }

        return $this->hasRadiologyPermission($user, 'ris.procedures.manage');
    }

    /**
     * Determine whether the user can upload imaging files/documents (Radiology role when Scheduled or In Progress).
     */
    public function uploadImage(User $user, RadiologyRequest $radiologyRequest): bool
    {
        if (! in_array($radiologyRequest->status, ['Scheduled', 'In Progress'], true)) {
            return false;
        }

        return $this->hasRadiologyPermission($user, 'ris.images.upload');
    }

    /**
     * Determine whether the user can mark the imaging examination completed (Radiology role when Scheduled or In Progress).
     */
    public function complete(User $user, RadiologyRequest $radiologyRequest): bool
    {
        if (! in_array($radiologyRequest->status, ['Scheduled', 'In Progress'], true)) {
            return false;
        }

        return $this->hasRadiologyPermission($user, 'ris.procedures.manage');
    }
}
