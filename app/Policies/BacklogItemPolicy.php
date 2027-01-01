<?php

namespace App\Policies;

use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\User;

class BacklogItemPolicy
{
    private function canAccessProject(User $user, Project $project): bool
    {
        if ($user->isAdmin() || $user->isPm()) {
            return true;
        }

        return $project->users()->whereKey($user->id)->exists();
    }

    public function viewAny(User $user, Project $project): bool
    {
        return $this->canAccessProject($user, $project);
    }

    public function view(User $user, BacklogItem $backlogItem): bool
    {
        return $this->canAccessProject($user, $backlogItem->project);
    }

    public function create(User $user, Project $project): bool
    {
        return $user->canManageBacklog() && $this->canAccessProject($user, $project);
    }

    public function update(User $user, BacklogItem $backlogItem): bool
    {
        return $user->canManageBacklog() && $this->canAccessProject($user, $backlogItem->project);
    }

    public function delete(User $user, BacklogItem $backlogItem): bool
    {
        return $user->canManageBacklog() && $this->canAccessProject($user, $backlogItem->project);
    }

    public function reorderBacklog(User $user, Project $project): bool
    {
        return $user->canManageBacklog() && $this->canAccessProject($user, $project);
    }

    public function moveOnBoard(User $user, Project $project): bool
    {
        return $this->canAccessProject($user, $project);
    }

    public function block(User $user, BacklogItem $backlogItem): bool
    {
        return $this->canAccessProject($user, $backlogItem->project);
    }

    public function unblock(User $user, BacklogItem $backlogItem): bool
    {
        return $this->canAccessProject($user, $backlogItem->project);
    }

    public function configureWipLimits(User $user, Project $project): bool
    {
        return $user->isAdmin() || $user->isPm();
    }
}
