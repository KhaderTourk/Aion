<?php

namespace App\Jobs;

use App\Models\Project;
use App\Services\AI\AuditAiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunSubmissionAuditJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $projectId,
        public int $submissionVersion,
        public string $submissionPayload,
    ) {}

    public function handle(AuditAiService $auditAi): void
    {
        $project = Project::query()->find($this->projectId);
        if ($project === null) {
            return;
        }

        $auditAi->runAudit($project, $this->submissionVersion, $this->submissionPayload);
    }
}
