<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Document;
use App\Models\Property;
use App\Models\Transaction;
use App\Models\User;

class DocumentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission([
            'documents.view',
            'documents.create',
            'documents.edit',
            'documents.delete',
        ]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Document $document): bool
    {
        if (! $user->hasPermissionTo('documents.view')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        if ($document->uploaded_by === $user->id) {
            return true;
        }

        return $this->canAccessDocumentable($user, $document);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('documents.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Document $document): bool
    {
        if (! $user->hasPermissionTo('documents.edit')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        if ($document->uploaded_by === $user->id) {
            return true;
        }

        return $this->canAccessDocumentable($user, $document);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Document $document): bool
    {
        if (! $user->hasPermissionTo('documents.delete')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        if ($document->uploaded_by === $user->id) {
            return true;
        }

        return $this->canAccessDocumentable($user, $document);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Document $document): bool
    {
        return $user->hasPermissionTo('documents.edit');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Document $document): bool
    {
        return $user->hasPermissionTo('documents.delete');
    }

    /**
     * Vérifie si l'utilisateur peut accéder au document via sa ressource liée.
     */
    private function canAccessDocumentable(User $user, Document $document): bool
    {
        $documentable = $document->documentable;

        if ($documentable instanceof Property) {
            return $documentable->phase->project->agents()->where('users.id', $user->id)->exists();
        }

        if ($documentable instanceof Client) {
            return $documentable->assigned_to === $user->id || $documentable->created_by === $user->id;
        }

        if ($documentable instanceof Appointment) {
            if ($documentable->user_id === $user->id) {
                return true;
            }

            if ($documentable->property && $documentable->property->phase && $documentable->property->phase->project) {
                return $documentable->property->phase->project->agents()->where('users.id', $user->id)->exists();
            }
        }

        if ($documentable instanceof Transaction) {
            if ($documentable->user_id === $user->id || $documentable->created_by === $user->id) {
                return true;
            }

            if ($documentable->property && $documentable->property->phase && $documentable->property->phase->project) {
                return $documentable->property->phase->project->agents()->where('users.id', $user->id)->exists();
            }
        }

        return false;
    }
}
