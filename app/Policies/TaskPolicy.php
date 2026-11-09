<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission([
            'tasks.view',
            'tasks.create',
            'tasks.edit',
            'tasks.delete',
        ]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Task $task): bool
    {
        if (! $user->hasPermissionTo('tasks.view')) {
            return false;
        }

        return $task->assigned_to === $user->id
            || $task->created_by === $user->id
            || $user->hasAnyRole(['Super Administrateur', 'Administrateur']);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('tasks.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Task $task): bool
    {
        if (! $user->hasPermissionTo('tasks.edit')) {
            return false;
        }

        return $task->assigned_to === $user->id
            || $task->created_by === $user->id
            || $user->hasAnyRole(['Super Administrateur', 'Administrateur']);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Task $task): bool
    {
        if (! $user->hasPermissionTo('tasks.delete')) {
            return false;
        }

        return $task->assigned_to === $user->id
            || $task->created_by === $user->id
            || $user->hasAnyRole(['Super Administrateur', 'Administrateur']);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Task $task): bool
    {
        return $user->hasPermissionTo('tasks.edit');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Task $task): bool
    {
        return $user->hasPermissionTo('tasks.delete');
    }
}
