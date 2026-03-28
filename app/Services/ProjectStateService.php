<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EscrowStatus;
use App\Enums\ProjectStatus;
use App\Models\AiAudit;
use App\Models\Project;
use App\Models\User;
use InvalidArgumentException;

final class ProjectStateService
{
    /**
     * @return array<string, list<ProjectStatus>>
     */
    private function allowedTransitions(): array
    {
        return [
            ProjectStatus::Draft->value => [ProjectStatus::BlueprintPhase],
            ProjectStatus::BlueprintPhase->value => [ProjectStatus::Hiring, ProjectStatus::Draft],
            ProjectStatus::Hiring->value => [ProjectStatus::InProgress, ProjectStatus::BlueprintPhase],
            ProjectStatus::InProgress->value => [ProjectStatus::Auditing, ProjectStatus::Disputed],
            ProjectStatus::Auditing->value => [
                ProjectStatus::Completed,
                ProjectStatus::InProgress,
                ProjectStatus::Disputed,
            ],
            ProjectStatus::Completed->value => [],
            ProjectStatus::Disputed->value => [
                ProjectStatus::InProgress,
                ProjectStatus::Auditing,
                ProjectStatus::Completed,
            ],
        ];
    }

    public function assertCanTransition(Project $project, ProjectStatus $to, ?User $actor = null): void
    {
        $from = $project->status;
        $allowed = $this->allowedTransitions()[$from->value] ?? [];

        if (! in_array($to, $allowed, true)) {
            throw new InvalidArgumentException(
                "Invalid project transition from {$from->value} to {$to->value}."
            );
        }

        $this->assertTransitionGuards($project, $from, $to, $actor);
    }

    public function transition(Project $project, ProjectStatus $to, ?User $actor = null): Project
    {
        $this->assertCanTransition($project, $to, $actor);

        $project->status = $to;
        $project->save();

        return $project->fresh();
    }

    private function assertTransitionGuards(
        Project $project,
        ProjectStatus $from,
        ProjectStatus $to,
        ?User $actor,
    ): void {
        if ($to === ProjectStatus::InProgress && $project->freelancer_id === null) {
            throw new InvalidArgumentException('A freelancer must be assigned before work starts.');
        }

        if ($to === ProjectStatus::Completed) {
            $passed = AiAudit::query()
                ->where('project_id', $project->id)
                ->where('is_passed', true)
                ->exists();

            if (! $passed) {
                throw new InvalidArgumentException('Cannot complete without a passed AI audit.');
            }

            $escrow = $project->escrow;
            $escrowOk = $escrow !== null && $escrow->escrow_status === EscrowStatus::Released;
            if (! $escrowOk && ! config('aion.escrow.allow_complete_without_escrow')) {
                throw new InvalidArgumentException('Escrow must be released before completing the project.');
            }
        }

        if ($to === ProjectStatus::Disputed) {
            if ($actor === null || (! $actor->isAdmin() && $project->client_id !== $actor->id)) {
                throw new InvalidArgumentException('Only the client or an admin can open a dispute.');
            }
        }

        if ($from === ProjectStatus::Disputed) {
            if ($actor === null || ! $actor->isAdmin()) {
                throw new InvalidArgumentException('Only an admin can resolve a dispute.');
            }
        }
    }
}
