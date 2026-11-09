<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission([
            'appointments.view',
            'appointments.create',
            'appointments.edit',
            'appointments.delete',
        ]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Appointment $appointment): bool
    {
        if (! $user->hasPermissionTo('appointments.view')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        if ($appointment->user_id === $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('appointments.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Appointment $appointment): bool
    {
        if (! $user->hasPermissionTo('appointments.edit')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        if ($appointment->user_id === $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Appointment $appointment): bool
    {
        if (! $user->hasPermissionTo('appointments.delete')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        if ($appointment->user_id === $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Appointment $appointment): bool
    {
        return $user->hasPermissionTo('appointments.edit');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Appointment $appointment): bool
    {
        return $user->hasPermissionTo('appointments.delete');
    }
}
