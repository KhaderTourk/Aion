<?php

namespace App\Jobs;

use App\Models\Project;
use App\Services\AI\BlueprintAiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunBlueprintChatJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $projectId,
        public string $userMessage,
    ) {}

    public function handle(BlueprintAiService $blueprintAi): void
    {
        $project = Project::query()->find($this->projectId);
        if ($project === null) {
            return;
        }

        $blueprintAi->appendAssistantReply($project, $this->userMessage);
    }
}
