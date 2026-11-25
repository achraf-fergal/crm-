<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\ProjectApiConnection;
use App\Models\User;

class ProjectApiConnectionPolicy
{
    public function manageAll(User $user): bool
    {
        return $user->hasPermissionTo('project-api-connections.manage-all')
            || $user->hasAnyRole(['Super Administrateur', 'Administrateur']);
    }

    public function viewAny(User $user, ?Project $project = null): bool
    {
        if ($project === null) {
            return $this->manageAll($user);
        }

        return $this->allowsForProject($user, $project, 'project-api-connections.view');
    }

    public function create(User $user, ?Project $project = null): bool
    {
        if ($project === null) {
            return $this->manageAll($user);
        }

        return $this->allowsForProject($user, $project, 'project-api-connections.create');
    }

    public function view(User $user, ProjectApiConnection $connection): bool
    {
        if ($this->manageAll($user) || (int) $connection->created_by === (int) $user->id) {
            return true;
        }

        return $this->allowsForProject($user, $connection->project, 'project-api-connections.view');
    }

    public function update(User $user, ProjectApiConnection $connection): bool
    {
        if ($this->manageAll($user) || (int) $connection->created_by === (int) $user->id) {
            return true;
        }

        return $this->allowsForProject($user, $connection->project, 'project-api-connections.edit');
    }

    public function import(User $user, ProjectApiConnection $connection): bool
    {
        return $this->update($user, $connection);
    }

    public function test(User $user, ProjectApiConnection $connection): bool
    {
        if ($this->manageAll($user) || (int) $connection->created_by === (int) $user->id) {
            return true;
        }

        return $this->allowsForProject($user, $connection->project, 'project-api-connections.test');
    }

    public function publish(User $user, ProjectApiConnection $connection): bool
    {
        if ($this->manageAll($user) || (int) $connection->created_by === (int) $user->id) {
            return true;
        }

        return $this->allowsForProject($user, $connection->project, 'project-api-connections.publish');
    }

    public function pause(User $user, ProjectApiConnection $connection): bool
    {
        if ($this->manageAll($user) || (int) $connection->created_by === (int) $user->id) {
            return true;
        }

        return $this->allowsForProject($user, $connection->project, 'project-api-connections.pause');
    }

    public function archive(User $user, ProjectApiConnection $connection): bool
    {
        if ($this->manageAll($user) || (int) $connection->created_by === (int) $user->id) {
            return true;
        }

        return $this->allowsForProject($user, $connection->project, 'project-api-connections.archive');
    }

    private function allowsForProject(User $user, ?Project $project, string $permission): bool
    {
        if ($this->manageAll($user)) {
            return true;
        }

        if (! $project) {
            return false;
        }

        return $user->hasRole('Commercial')
            && $user->hasPermissionTo($permission)
            && $project->agents()->where('users.id', $user->id)->exists();
    }
}
