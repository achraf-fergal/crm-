<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    /**
     * Rôles protégés par défaut. Ils ne peuvent pas être supprimés.
     */
    public const PROTECTED_ROLES = [
        'Super Administrateur',
        'Administrateur',
        'Commercial',
        'Comptable',
    ];

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('roles.view');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->hasPermissionTo('roles.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('roles.create');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->hasPermissionTo('roles.edit');
    }

    public function delete(User $user, Role $role): bool
    {
        if (in_array($role->name, self::PROTECTED_ROLES, true)) {
            return false;
        }

        return $user->hasPermissionTo('roles.delete');
    }

    public function restore(User $user, Role $role): bool
    {
        return $user->hasPermissionTo('roles.edit');
    }

    public function forceDelete(User $user, Role $role): bool
    {
        return $this->delete($user, $role);
    }
}
