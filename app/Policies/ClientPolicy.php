<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['clients.view', 'clients.create', 'clients.edit', 'clients.delete']);
    }

    /**
     * Determine whether the user can view the model.
     */
public function view(User $user, Client $client): bool
{
    if (! $user->hasPermissionTo('clients.view')) {
        return false;
    }

    return $this->ownsOrIsAssigned($user, $client)
        || $user->hasAnyRole([
            'Super Administrateur',
            'Administrateur',
        ]);
}

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('clients.create');
    }

    /**
     * Determine whether the user can update the model.
     */
public function update(User $user, Client $client): bool
{
    if (! $user->hasPermissionTo('clients.edit')) {
        return false;
    }

    return $this->ownsOrIsAssigned($user, $client)
        || $user->hasAnyRole([
            'Super Administrateur',
            'Administrateur',
        ]);
}

public function delete(User $user, Client $client): bool
{
    if (! $user->hasPermissionTo('clients.delete')) {
        return false;
    }

    return $this->ownsOrIsAssigned($user, $client)
        || $user->hasAnyRole([
            'Super Administrateur',
            'Administrateur',
        ]);
}

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Client $client): bool
    {
        return $user->hasPermissionTo('clients.edit');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Client $client): bool
    {
        return $user->hasPermissionTo('clients.delete');
    }
    private function ownsOrIsAssigned(User $user, Client $client): bool
{
    $userId = (int) $user->getKey();

    return (int) $client->created_by === $userId
        || (int) $client->assigned_to === $userId;
}
}
