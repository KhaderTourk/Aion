<?php

namespace App\Policies;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        return $this->isParticipantOrAdmin($user, $project);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [UserRole::Client, UserRole::Admin], true);
    }

    public function update(User $user, Project $project): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $project->client_id === $user->id
            || $project->freelancer_id === $user->id;
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->role === UserRole::Admin
            || ($project->client_id === $user->id && $project->status === ProjectStatus::Draft);
    }

    private function isParticipantOrAdmin(User $user, Project $project): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $project->client_id === $user->id
            || $project->freelancer_id === $user->id;
    }
}
