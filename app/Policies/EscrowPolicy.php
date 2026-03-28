<?php

namespace App\Policies;

use App\Models\Escrow;
use App\Models\User;

class EscrowPolicy
{
    public function view(User $user, Escrow $escrow): bool
    {
        $project = $escrow->project;

        return $project->client_id === $user->id
            || $project->freelancer_id === $user->id
            || $user->isAdmin();
    }

    public function update(User $user, Escrow $escrow): bool
    {
        return $user->isAdmin();
    }
}
