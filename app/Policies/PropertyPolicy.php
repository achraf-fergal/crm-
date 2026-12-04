<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\Phase;
use App\Models\User;

class PropertyPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission([
            'properties.view',
            'properties.create',
            'properties.edit',
            'properties.delete',
        ]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Property $property): bool
    {
        if (! $user->hasPermissionTo('properties.view')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        return $property->phase?->project?->agents()->where('users.id', $user->id)->exists() ?? false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, ?Phase $phase = null): bool
    {
        if (! $user->hasPermissionTo('properties.create')) {
            return false;
        }

        return $phase === null
            || ! $user->hasRole('Commercial')
            || $user->hasAnyRole(['Super Administrateur', 'Administrateur'])
            || $phase->project?->agents()->where('users.id', $user->id)->exists();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Property $property): bool
    {
        if (! $user->hasPermissionTo('properties.edit')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        return $property->phase?->project?->agents()->where('users.id', $user->id)->exists() ?? false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Property $property): bool
    {
        if (! $user->hasPermissionTo('properties.delete')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        return $property->phase?->project?->agents()->where('users.id', $user->id)->exists() ?? false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Property $property): bool
    {
        return $user->hasPermissionTo('properties.edit');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Property $property): bool
    {
        return $user->hasPermissionTo('properties.delete');
    }
}
