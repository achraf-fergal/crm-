<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

class UserPolicy
{
    /**
     * Utilisateurs de démonstration créés par les seeders.
     * Ils ne peuvent pas être supprimés pour garantir l'accès par défaut.
     */
    public const PROTECTED_USERS = [
        'admin@crm-immobilier.test',
        'karim@crm-immobilier.test',
        'laila@crm-immobilier.test',
        'younes@crm-immobilier.test',
        'sanaa@crm-immobilier.test',
    ];

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole('Super Administrateur')
            || $user->hasPermissionTo('users.view');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, User $model): bool
    {
        return $user->hasPermissionTo('users.view');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('users.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, User $model): bool
    {
        if (! $user->hasPermissionTo('users.edit')) {
            return false;
        }

        if ($model->hasAnyRole(['Super Administrateur', 'Administrateur']) && ! $user->hasRole('Super Administrateur') && $user->id !== $model->id) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can assign a specific role.
     */
    public function assignRole(User $user, Role $role): bool
    {
        $administrativeRoles = [
            'Super Administrateur',
            'Administrateur',
        ];

        if (in_array($role->name, $administrativeRoles, true)) {
            return $user->hasRole('Super Administrateur') && $user->hasAnyPermission([
                'users.create',
                'users.edit',
            ]);
        }

        return $user->hasAnyPermission([
            'users.create',
            'users.edit',
        ]);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $model): bool
    {
        if ($user->id === $model->id) {
            return false;
        }

        if (in_array($model->email, self::PROTECTED_USERS, true)) {
            return false;
        }

        if ($model->hasAnyRole(['Super Administrateur', 'Administrateur']) && ! $user->hasRole('Super Administrateur')) {
            return false;
        }

        return $user->hasPermissionTo('users.delete');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, User $model): bool
    {
        return $user->hasPermissionTo('users.edit');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, User $model): bool
    {
        if ($user->id === $model->id) {
            return false;
        }

        if (in_array($model->email, self::PROTECTED_USERS, true)) {
            return false;
        }

        if ($model->hasAnyRole(['Super Administrateur', 'Administrateur']) && ! $user->hasRole('Super Administrateur')) {
            return false;
        }

        return $user->hasPermissionTo('users.delete');
    }
}
