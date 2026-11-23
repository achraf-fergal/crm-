<?php

namespace App\Policies;

use App\Models\Phase;
use App\Models\Project;
use App\Models\User;

class PhasePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission([
            'phases.view',
            'phases.create',
            'phases.edit',
            'phases.delete',
        ]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Phase $phase): bool
    {
        if (! $user->hasPermissionTo('phases.view')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        return $phase->project?->agents()->where('users.id', $user->id)->exists() ?? false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, ?Project $project = null): bool
    {
        if (! $user->hasPermissionTo('phases.create')) {
            return false;
        }

        return $project === null
            || ! $user->hasRole('Commercial')
            || $user->hasAnyRole(['Super Administrateur', 'Administrateur'])
            || $project->agents()->where('users.id', $user->id)->exists();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Phase $phase): bool
    {
        if (! $user->hasPermissionTo('phases.edit')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        return $phase->project?->agents()->where('users.id', $user->id)->exists() ?? false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Phase $phase): bool
    {
        if (! $user->hasPermissionTo('phases.delete')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        return $phase->project?->agents()->where('users.id', $user->id)->exists() ?? false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Phase $phase): bool
    {
        return $user->hasPermissionTo('phases.edit');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Phase $phase): bool
    {
        return $user->hasPermissionTo('phases.delete');
    }
}
