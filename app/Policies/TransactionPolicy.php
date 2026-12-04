<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission([
            'transactions.view',
            'transactions.create',
            'transactions.edit',
            'transactions.delete',
        ]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Transaction $transaction): bool
    {
        if (! $user->hasPermissionTo('transactions.view')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        if ($transaction->user_id === $user->id || $transaction->created_by === $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('transactions.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Transaction $transaction): bool
    {
        if (! $user->hasPermissionTo('transactions.edit')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        if ($transaction->user_id === $user->id || $transaction->created_by === $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Transaction $transaction): bool
    {
        if (! $user->hasPermissionTo('transactions.delete')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        if ($transaction->user_id === $user->id || $transaction->created_by === $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Transaction $transaction): bool
    {
        return $user->hasPermissionTo('transactions.edit');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Transaction $transaction): bool
    {
        return $user->hasPermissionTo('transactions.delete');
    }
}
