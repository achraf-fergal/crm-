<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Document;
use App\Models\Property;
use App\Models\Project;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission([
            'documents.view',
            'documents.create',
            'documents.edit',
            'documents.delete',
        ]);
    }

    public function view(User $user, Document $document): bool
    {
        if (! $user->hasPermissionTo('documents.view')) {
            return false;
        }

        if ($this->isAdministrator($user)) {
            return true;
        }

        if ((int) $document->uploaded_by === (int) $user->getKey()) {
            return true;
        }

        return $this->canAccessDocumentable($user, $document);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('documents.create');
    }

    /**
     * Vérifie si l'utilisateur peut joindre un document
     * à une ressource donnée.
     */
    public function createFor(User $user, Model $documentable): bool
    {
        if (! $user->hasPermissionTo('documents.create')) {
            return false;
        }

        if ($this->isAdministrator($user)) {
            return true;
        }

        return $this->canAccessResource($user, $documentable);
    }

    public function update(User $user, Document $document): bool
    {
        if (! $user->hasPermissionTo('documents.edit')) {
            return false;
        }

        if ($this->isAdministrator($user)) {
            return true;
        }

        if ((int) $document->uploaded_by === (int) $user->getKey()) {
            return true;
        }

        return $this->canAccessDocumentable($user, $document);
    }

    public function delete(User $user, Document $document): bool
    {
        if (! $user->hasPermissionTo('documents.delete')) {
            return false;
        }

        if ($this->isAdministrator($user)) {
            return true;
        }

        if ((int) $document->uploaded_by === (int) $user->getKey()) {
            return true;
        }

        return $this->canAccessDocumentable($user, $document);
    }

    public function restore(User $user, Document $document): bool
    {
        return $user->hasPermissionTo('documents.edit');
    }

    public function forceDelete(User $user, Document $document): bool
    {
        return $user->hasPermissionTo('documents.delete');
    }

    private function isAdministrator(User $user): bool
    {
        return $user->hasAnyRole([
            'Super Administrateur',
            'Administrateur',
        ]);
    }

    private function canAccessDocumentable(
        User $user,
        Document $document
    ): bool {
        $documentable = $document->documentable;

        return $documentable !== null
            && $this->canAccessResource($user, $documentable);
    }

    /**
     * Vérifie l'accès à la ressource liée au document.
     */
    private function canAccessResource(
        User $user,
        Model $resource
    ): bool {
        $userId = (int) $user->getKey();

        if ($resource instanceof Client) {
            return (int) $resource->assigned_to === $userId
                || (int) $resource->created_by === $userId;
        }

        if ($resource instanceof Property) {
            return $this->canAccessProperty($user, $resource);
        }

        if ($resource instanceof Project) {
            return $resource->agents()->where('users.id', $userId)->exists();
        }

        if ($resource instanceof Appointment) {
            if ((int) $resource->user_id === $userId) {
                return true;
            }

            return $resource->property !== null
                && $this->canAccessProperty($user, $resource->property);
        }

        if ($resource instanceof Transaction) {
            if (
                (int) $resource->user_id === $userId
                || (int) $resource->created_by === $userId
            ) {
                return true;
            }

            return $resource->property !== null
                && $this->canAccessProperty($user, $resource->property);
        }

        return false;
    }

    /**
     * Vérifie si l'utilisateur est affecté au projet
     * auquel appartient le bien.
     */
    private function canAccessProperty(
        User $user,
        Property $property
    ): bool {
        $project = $property->phase?->project;

        if (! $project) {
            return false;
        }

        return $project->agents()
            ->where('users.id', $user->getKey())
            ->exists();
    }
}
