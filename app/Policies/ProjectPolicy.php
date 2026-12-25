<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Project;

class ProjectPolicy
{
    /**
     * Determine whether the user can create projects.
     */
    public function create(User $user): bool
    {
        return $user->canCreateProjects();
    }

    /**
     * Determine whether the user can view any project.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isPm();
    }

    /**
     * Determine whether the user can view the project.
     */
    public function view(User $user, Project $project): bool
    {
        if ($user->isAdmin() || $user->isPm()) {
            return true;
        }

        return $project->users()->where('users.id', $user->id)->exists();
    }

    /**
     * Determine whether the user can update the project.
     */
    public function update(User $user, Project $project): bool
    {
        return ($user->isAdmin() || $user->isPm()) && $project->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the project.
     */
    public function delete(User $user, Project $project): bool
    {
        return $user->isAdmin() || ($user->isPm() && $project->user_id === $user->id);
    }
}
